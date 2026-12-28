# Policy decision records

This directory holds the versioned template for decisions that change **policy
meaning** in al-falaq: a new prayer profile, an authority calendar, a twilight
rule, a Ramadan rule, or a crescent-visibility policy. The process is frozen in
[P3 §10 (P3.23)](../design/2026-12-14-p3-ecosystem-delivery-and-adoption.md#10-p323--governance-for-religious-and-regional-decisions);
this page is the contributor on-ramp, not a second copy of that policy.

Routine implementation details — code that implements an already-decided rule,
bug fixes and refactors — need only ordinary code review. A record is required
only when a decision changes what a rule *means*.

## The record

Copy [adr-template.md](adr-template.md) and fill in all eight fields:

1. **Identifier** — immutable, namespaced id; a changed rule, source or range gets a new revision.
2. **Source** — primary/authority URL with access date, version and licence.
3. **Interpretation** — dated written interpretation (and translation, if needed).
4. **Scope** — geographic + effective-date scope and explicit non-scope.
5. **Alternatives / dissent** — legitimate alternatives; disagreement is a policy fact, never a tolerance failure.
6. **Vectors** — fixture/golden ids and a before/after output comparison.
7. **Reviewers** — an independent domain reviewer (a named person or a named
   organization) plus an al-falaq reviewer (a named person), named with roles.
8. **Migration** — compatibility class, changelog entry and migration note.

The [template](adr-template.md) restates the field requirements in a copyable table.
If a field cannot be filled, the proposal is an extension recipe or marked
research — never an official core profile.

Additional prayer jurisprudence profiles (P2.4) use
[profile-decision-record.md](profile-decision-record.md), which applies this same
eight-field gate and freezes the `prayer.profile.<namespace>.<name>.v<int>` id
grammar. Concrete ids are admitted only with an accepted primary source and a
named domain reviewer (person or organization); until then the record stays
research. [authority-reviewer-amendment-adr.md](authority-reviewer-amendment-adr.md)
clarifies that "independent" means independent of al-falaq (the origin or
authority issuing the parameters may serve as domain reviewer), while
project-side implementation review stays separate.

[magnetic-model-placement-and-extension-adr.md](magnetic-model-placement-and-extension-adr.md)
records the proposed request-based Geomagnetism API, shared pure-PHP numerical
kernel, and external one-repository-per-model placement
(`magnetic-wmm2025`, `magnetic-wmmhr2025`, and `magnetic-igrf14`). The v2 design replaces
the earlier additive height/zone extension with a full field evaluation and
typed optional model assessments. It is **proposed**: a named independent domain
reviewer (person or organization) and a named al-falaq reviewer (person) are
required before acceptance, and it changes no `src/` or schema on its own.

## Review rule

A record that changes policy meaning needs an **independent domain reviewer plus
an al-falaq reviewer (core maintainer/owner)**, each named with their role;
routine code review is not a substitute. The domain reviewer may be a **named
person or a named organization** (for example the authority or standards body
publishing the parameters, per
[authority-reviewer-amendment-adr.md](authority-reviewer-amendment-adr.md)).
The al-falaq reviewer must be a **named person** and carries project-side
maintainer accountability; the separate `al-falaq-reviewer` implementation pass
is run at the implementation PR and does not replace either named role.
Governance evidence travels with the code in the same commit, and a record
alone never changes `src/`, a warning code or a status meaning.

## Validating a record

The validator rejects a record missing any required field label in a supported
structure — a `Field: value` line or a template table row. Mentioning a field
only in prose does not count:

```bash
php tools/validate_governance_records.php --stdin <base64-record>
# or, for long records (portable; avoids Windows' 8192-byte command-line limit):
php -r 'echo base64_encode(file_get_contents($argv[1]));' docs/governance/profile-decision-record.md | php tools/validate_governance_records.php --stdin
```

The token after `--stdin` is the record encoded as base64; when that argument
is omitted, the script reads the base64 from standard input. On success it
prints `governance record OK`; on failure it names the missing fields on stderr
and exits non-zero.
