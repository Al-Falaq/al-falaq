#!/usr/bin/env python3
"""Offline ledger check and maintainer-only source fetch for P0.3 validation.

Usage from the repository root:
    python3 tools/reference_validation.py check   # offline, CI-safe shape check
    python3 tools/reference_validation.py fetch   # maintainer only, never in CI
    python3 tools/reference_validation.py help    # command and descriptor contract

Only the Python 3 standard library is used. `check` never calls PHP or the
network; it verifies each source's checked-in digest and projects designated CSV
vectors onto that source's columns verbatim, rejecting any designated vector
whose source lacks verifiable bytes or a known projection. `fetch` opens a
connection only when the checked-in ledger declares a verified source.
"""

from __future__ import annotations

import csv
import gzip
import hashlib
import json
import re
import sys
from datetime import date
from pathlib import Path
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parent.parent
LEDGER = ROOT / "tests" / "Goldens" / "validation-ledger.json"
GOLDENS = ROOT / "tests" / "Goldens"
FIXTURES = GOLDENS / "validation"
SCHEMA_VERSION = "1.0"
FETCH_FIELDS = ("url", "sha256", "output", "licence_checked_on")
# Header of a curated inverse fixture -> column index in a GeodTest source line.
SOURCE_COLUMNS = {"lat1": 0, "lon1": 1, "azi1": 2, "lat2": 3, "lon2": 4, "s12_m": 6}
# Source-specific column projections: only a vector's designated source is
# projected onto its fixture, never every gzip source against every CSV.
SOURCE_PROJECTIONS = {"geographiclib-geodtest-2010": SOURCE_COLUMNS}

HELP = """reference-validation: ledger checker and maintainer fetch utility

Commands:
  check   Offline. Loads tests/Goldens/validation-ledger.json, verifies the
          schema version, that every fixture and ADR path exists, that any
          present fetch descriptor is well formed, that any checked-in source
          bytes match their SHA-256 digest, and that each designated CSV vector
          matches its own source's column projection verbatim (a CSV vector
          without a known source, verifiable source bytes, or a projection fails).
          Never calls PHP or the network; safe to run in CI.
  fetch   Maintainer command. Must NOT be used in CI. Reads only source rows
          that declare a `fetch` descriptor, verifies SHA-256 before writing.
  help    Prints this text.

Fetch descriptor contract (a source row is eligible only when all four keys
are present and non-empty):
  url                  https:// URL of the reviewed source.
  sha256               Lower- or upper-case 64-character SHA-256 of the bytes.
  output               Repo-relative path under tests/Goldens/validation/.
                       The tool never writes tests/Goldens/*.csv.
  licence_checked_on   ISO date (YYYY-MM-DD) of the licence review.

A digest mismatch aborts before any file is written. Fetching is evidence
work: it never changes a calculation result, public API or golden CSV.
"""


class ValidationError(Exception):
    """A ledger or descriptor fact that fails the offline contract."""


def load_ledger() -> dict:
    """Read the checked-in ledger as JSON."""
    with LEDGER.open(encoding="utf-8") as handle:
        return json.load(handle)


def repo_path(value: str, label: str) -> Path:
    """Resolve a ledger path, rejecting absolute and escaping paths."""
    if not isinstance(value, str) or not value.strip():
        raise ValidationError(f"{label} must be a non-empty repo-relative path.")

    candidate = Path(value)
    if candidate.is_absolute():
        raise ValidationError(f"{label} must be repo-relative: {value}")

    resolved = (ROOT / candidate).resolve()
    if not resolved.is_relative_to(ROOT):
        raise ValidationError(f"{label} escapes the repository: {value}")

    return resolved


def check() -> int:
    """Verify the schema version and every fixture/ADR path without I/O beyond disk."""
    ledger = load_ledger()

    if ledger.get("schema_version") != SCHEMA_VERSION:
        raise ValidationError(
            f"unsupported schema version {ledger.get('schema_version')!r}; "
            f"expected {SCHEMA_VERSION!r}"
        )

    paths: list[tuple[str, str]] = []
    for vector in ledger.get("vectors", []):
        paths.append(("fixture_path", vector["fixture_path"]))
        if vector.get("policy_difference_adr"):
            paths.append(("policy_difference_adr", vector["policy_difference_adr"]))

    for gap in ledger.get("documented_gaps", []):
        paths.append(("adr", gap["adr"]))

    for label, value in paths:
        target = repo_path(value, label)
        if not target.is_file():
            raise ValidationError(f"{label} does not exist: {value}")

    # Every CSV vector must name a known source with a configured comparison
    # projection before the per-source loop, so no vector can silently escape
    # verbatim verification.
    source_ids = {str(s.get("id")) for s in ledger.get("sources", []) if isinstance(s, dict)}
    for vector in ledger.get("vectors", []):
        fixture = repo_path(vector["fixture_path"], "fixture_path")
        if fixture.suffix != ".csv" or not fixture.is_relative_to(FIXTURES):
            continue
        vector_id = vector.get("id", "<unnamed>")
        source_id = vector.get("source_id")
        if not isinstance(source_id, str) or source_id not in source_ids:
            raise ValidationError(
                f"vector {vector_id}: CSV vector references unknown source {source_id!r}."
            )
        if source_id not in SOURCE_PROJECTIONS:
            raise ValidationError(
                f"vector {vector_id}: no comparison projection for source {source_id!r}."
            )

    # Validate descriptors offline, re-verify the digest of an already fetched
    # source fixture, and reject a designated CSV vector without verifiable
    # source bytes + a known column projection.
    for source in ledger.get("sources", []):
        source_id = str(source.get("id", "<unnamed>"))
        designated = []
        for vector in ledger.get("vectors", []):
            if vector.get("source_id") != source_id:
                continue
            fixture = repo_path(vector["fixture_path"], "fixture_path")
            if fixture.suffix == ".csv" and fixture.is_relative_to(FIXTURES):
                designated.append((vector, fixture))

        if not isinstance(source, dict) or "fetch" not in source:
            if designated:
                raise ValidationError(
                    f"source {source_id}: {len(designated)} designated CSV vector(s) lack a fetch descriptor."
                )
            continue

        _, expected, output = fetch_descriptor(source_id, source["fetch"])
        if not output.is_file():
            raise ValidationError(f"source {source_id}: fetch.output does not exist: {source['fetch']['output']}")
        actual = hashlib.sha256(output.read_bytes()).hexdigest()
        if actual != expected:
            raise ValidationError(
                f"source {source_id}: SHA-256 mismatch (expected {expected}, got {actual})."
            )

        projection = SOURCE_PROJECTIONS.get(source_id)
        if designated and projection is None:
            raise ValidationError(
                f"source {source_id}: no column projection for {len(designated)} designated CSV vector(s)."
            )
        if not designated:
            continue
        if output.suffix != ".gz":
            raise ValidationError(
                f"source {source_id}: designated CSV vector(s) need a projection-able gzip source."
            )
        with gzip.open(output, "rt", encoding="utf-8") as handle:
            source_lines = [line.split() for line in handle if line.strip()]

        for vector, fixture in designated:
            with fixture.open(encoding="utf-8", newline="") as handle:
                reader = csv.reader(handle)
                header = next(reader, None)
                if header is None or any(name not in projection for name in header):
                    raise ValidationError(
                        f"vector {vector.get('id', '<unnamed>')}: fixture header is not a known source projection."
                    )
                indices = [projection[name] for name in header]

                for position, row in enumerate(reader):
                    if position >= len(source_lines):
                        raise ValidationError(
                            f"vector {vector.get('id', '<unnamed>')}: fixture has more rows than the source."
                        )
                    fields = source_lines[position]
                    expected = [fields[index] for index in indices]
                    if row != expected:
                        raise ValidationError(
                            f"vector {vector.get('id', '<unnamed>')}: fixture row {position + 1} is not verbatim source columns."
                        )

    print(
        "reference-validation check: schema {schema}; {sources} sources, "
        "{vectors} vectors, {gaps} documented gaps".format(
            schema=SCHEMA_VERSION,
            sources=len(ledger.get("sources", [])),
            vectors=len(ledger.get("vectors", [])),
            gaps=len(ledger.get("documented_gaps", [])),
        )
    )
    print("reference-validation check: OK")
    return 0


def fetch_descriptor(source_id: str, descriptor: object) -> tuple[str, str, Path]:
    """Validate a fetch descriptor and return its url, digest and output path."""
    if not isinstance(descriptor, dict):
        raise ValidationError(f"source {source_id}: fetch must be an object.")

    for field in FETCH_FIELDS:
        value = descriptor.get(field)
        if not isinstance(value, str) or not value.strip():
            raise ValidationError(f"source {source_id}: fetch.{field} is missing or blank.")

    url = descriptor["url"]
    if not url.startswith("https://"):
        raise ValidationError(f"source {source_id}: fetch.url must use https://.")

    digest = descriptor["sha256"]
    if re.fullmatch(r"[0-9a-fA-F]{64}", digest) is None:
        raise ValidationError(f"source {source_id}: fetch.sha256 must be 64 hex characters.")

    checked_on = descriptor["licence_checked_on"]
    if re.fullmatch(r"\d{4}-\d{2}-\d{2}", checked_on) is None:
        raise ValidationError(
            f"source {source_id}: fetch.licence_checked_on must be YYYY-MM-DD."
        )

    try:
        date.fromisoformat(checked_on)
    except ValueError as error:
        raise ValidationError(
            f"source {source_id}: fetch.licence_checked_on must be YYYY-MM-DD."
        ) from error

    output = repo_path(descriptor["output"], f"source {source_id}: fetch.output")
    if not output.is_relative_to(FIXTURES):
        raise ValidationError(
            f"source {source_id}: fetch.output must be under tests/Goldens/validation/."
        )
    if output == FIXTURES:
        raise ValidationError(
            f"source {source_id}: fetch.output must name a file, not the fixtures directory."
        )
    if output.suffix == ".csv":
        raise ValidationError(f"source {source_id}: fetch.output must not be a golden CSV.")

    return url, digest.lower(), output


def fetch() -> int:
    """Download only reviewed sources; C1 has none and stays network-free."""
    ledger = load_ledger()
    descriptors = []
    for source in ledger.get("sources", []):
        if not isinstance(source, dict) or "fetch" not in source:
            continue
        descriptors.append((str(source.get("id", "<unnamed>")), source["fetch"]))

    if not descriptors:
        print("no configured sources")
        return 0

    for source_id, descriptor in descriptors:
        url, expected, output = fetch_descriptor(source_id, descriptor)

        request = Request(url, headers={"User-Agent": "al-falaq-reference-validation/1.0 (maintainer fetch)"})
        with urlopen(request, timeout=30) as response:
            payload = response.read()

        actual = hashlib.sha256(payload).hexdigest()
        if actual != expected:
            raise ValidationError(
                f"source {source_id}: SHA-256 mismatch (expected {expected}, got {actual})."
            )

        output.parent.mkdir(parents=True, exist_ok=True)
        output.write_bytes(payload)
        print(f"fetched {source_id} -> {output.relative_to(ROOT)}")

    return 0


def main(argv: list[str]) -> int:
    """Dispatch one command and map contract failures to exit code 1."""
    if len(argv) != 1 or argv[0] not in {"check", "fetch", "help"}:
        sys.stderr.write(HELP)
        return 2

    command = argv[0]
    if command == "help":
        print(HELP, end="")
        return 0

    try:
        return check() if command == "check" else fetch()
    except (ValidationError, OSError, ValueError, KeyError, TypeError, csv.Error) as error:
        sys.stderr.write(f"reference-validation {command}: {error}\n")
        return 1


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
