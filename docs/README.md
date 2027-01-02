# Documentation map

This repository has two documentation audiences. Keep each fact in the tree
that owns it, and link to the other tree instead of repeating it.

## Audiences

| Tree | Audience | Canonical for | Published? |
|---|---|---|---|
| `docs/` | contributors and maintainers | algorithm appendices, provenance, internal invariants, error-message targets | no |
| `docs/user/` | library users | installation, usage, API reference, migration, changelog, citations | yes (Astro Starlight) |
| `docs/plans/` | maintainers | historical implementation plans | no |
| `docs/design/` | maintainers and implementers | design specs frozen before multi-phase implementation | no |
| `docs/artifacts/` | maintainers and reviewers | dated point-in-time audits and strategic reports | no |
| `docs/handoffs/` | maintainers starting a new session | next-leg handoffs: state, reading order, task sequence, definitions of done | no |
| `ARCHITECTURE.md`, `RELEASING.md`, `UQ_PROVENANCE.md` | contributors | architecture, release procedure and table provenance | repo only |

## Page map

| Contributor page | Canonical for | User-facing counterpart |
|---|---|---|
| [prayer.md](prayer.md) | prayer algorithm appendix and method freeze | [user/prayer-times.md](user/prayer-times.md), [user/calculation-methods.md](user/calculation-methods.md), [user/high-latitude.md](user/high-latitude.md) |
| [qibla.md](qibla.md) | spherical and WGS84 geodesy internals | [user/qibla.md](user/qibla.md) |
| [moon.md](moon.md) | crescent geometry and criteria internals | [user/moon-sighting.md](user/moon-sighting.md) |
| [hijri.md](hijri.md) | calendar algorithms and table provenance | [user/hijri-converter.md](user/hijri-converter.md) |
| [sunnah.md](sunnah.md) | night-fraction internals | [user/sunnah-times.md](user/sunnah-times.md) |
| [provenance.md](provenance.md) | provenance vocabulary, warning/status semantics, source registry | [user/calculation-metadata.md](user/calculation-metadata.md) |
| [polar.md](polar.md) | polar fallback internals | [user/polar-regions.md](user/polar-regions.md) |
| [migration.md](migration.md) | M1-M5 architecture migration | [user/migration.md](user/migration.md) |
| [integrations.md](integrations.md) | executable plain-`new` wiring, plus first-party adapter and recipe status | [user/integration.md](user/integration.md) |
| [applicability.md](applicability.md) | applicability states, per-context ranges, assumptions and decision kinds | [user/applicability.md](user/applicability.md) |
| [validation.md](validation.md) | independent reference-validation ledger, source categories and tolerances | [user/validation.md](user/validation.md) |
| [supply-chain.md](supply-chain.md) | release manifest format, trust boundary, rollback identity and SBOM/audit ownership | [user/supply-chain.md](user/supply-chain.md) |
| [benchmarks.md](benchmarks.md) | reproducible benchmark methodology, scenario definitions and the two budget classes | [user/benchmarks.md](user/benchmarks.md) |
| [comparison.md](comparison.md) | dated, sourced "why al-falaq" dimension comparison and known limitations | [user/why-al-falaq.md](user/why-al-falaq.md) |
| [governance/](governance/) | versioned policy decision-record template and reviewer process | — |
| [governance/profile-decision-record.md](governance/profile-decision-record.md) | P2.4 jurisprudence profile research record: eight-field governance gate and frozen id grammar | [user/calculation-methods.md](user/calculation-methods.md) |
| [governance/authority-reviewer-amendment-adr.md](governance/authority-reviewer-amendment-adr.md) | P3 §10 / PR 6 decision 3 clarification: reviewer independence from al-falaq, not from the parameter-issuing authority | [user/calculation-methods.md](user/calculation-methods.md) |
| [governance/magnetic-model-placement-and-extension-adr.md](governance/magnetic-model-placement-and-extension-adr.md) | Accepted v2 ADR: request-based Geomagnetism API, shared pure-PHP numerical kernel, per-model repositories, typed optional accuracy/compass assessments, and an intentional breaking core/schema release | [user/qibla.md](user/qibla.md) |
| [schemas/](schemas/) | versioned JSON Schema documents and valid/invalid fixtures for every shipped §9 id | [user/integration.md](user/integration.md) |
| — | Al Falaq-specific astronomy glossary and on-ramps (published only) | [user/fundamentals.md](user/fundamentals.md) |
| — | P2.6 compatibility and deprecation policy (published only) | [user/compatibility.md](user/compatibility.md) |

## Design specs

Pre-implementation design decisions for work that spans phases or changes the
public vocabulary. A spec records the chosen shape and trade-offs; it is not a
task list. Implementation plans live in `docs/plans/` once the spec is accepted.

| Spec | Scope |
|---|---|
| [2026-11-15-provenance-explainability-foundation.md](design/2026-11-15-provenance-explainability-foundation.md) | P0.1 provenance/explainability vocabulary, per-context metadata, serialization, and A1–A3 sequencing. Implementation: [A1 plan](plans/2026-11-16-provenance-a1-prayer.md), [A2 plan](plans/2026-11-17-provenance-a2-qibla-moon.md), [A3 plan](plans/2026-11-24-provenance-a3-hijri.md) |
| [2026-11-28-applicability-uncertainty-status.md](design/2026-11-28-applicability-uncertainty-status.md) | P0.2 applicability matrix, calibrated/extrapolated states, assumptions and decision kinds; completes Release A as `0.4.0`. B1–B3 landed. Implementation: [B1 plan](plans/2026-11-28-applicability-b1-shared.md) (shared vocabulary and schema `1.1`); [B2 plan](plans/2026-11-28-applicability-b2-contexts.md) (per-context facts); [B3 plan](plans/2026-11-30-applicability-b3-matrix-release.md) — B3 landed (matrix and docs); released as `v0.4.0`. |
| [2026-12-01-independent-reference-validation.md](design/2026-12-01-independent-reference-validation.md) | P0.3 independent reference-validation programme: checked-in ledger, source categories, per-field tolerances and offline comparison harness. First C workstream; implementation: [C1 plan](plans/2026-12-01-reference-validation-c1-ledger.md) (ledger and offline harness, landed) and [C2 plan](plans/2026-12-01-reference-validation-c2-families.md) (independent families and honest no-source findings, landed) and [C3 plan](plans/2026-12-02-reference-validation-c3-docs.md) (published guide and closure). |
| [2026-12-04-executable-architecture-conventions.md](design/2026-12-04-executable-architecture-conventions.md) | P0.4 gap table and executable conventions: strategy finality, service/SPI placement, and public `Astro` signature leakage with exact documented exceptions. Implementation: [P0.4 plan](plans/2026-12-04-executable-architecture-conventions.md). |
| [2026-12-04-p1-global-support-and-interoperability.md](design/2026-12-04-p1-global-support-and-interoperability.md) | P1 global edge and interoperability: locale/formatting, civil-time and rollover, calendar data manifests, profile registry, facade, canonical schemas, exports/adapters, package boundaries. P1.2 civil-time types and P1.3 calendar manifest/registry have landed on the `0.6.0` line; P1.1 core contract (`LocaleId`, `FormatsLabels`) has also landed. P1.4 profile registry is recorded in the [0.6.0 changelog section](user/changelog.md#060---2026-12-13). P1.6 canonical schema core (`SchemaId`, `SerializesToSchema`, `SchemaSerializer`) has landed; its plan is [P1.6 core plan](plans/2026-12-12-release-b-pr5-canonical-schemas.md). Release B is complete as `0.6.0`; integration is recorded in [PR 9 plan](plans/2026-12-13-release-b-pr9-integration.md). Implementation: [P1.3 plan](plans/2026-12-07-release-b-pr3-calendar-manifest.md), [P1.1 core plan](plans/release-b-pr6-formatter-contract.md), [P1.4 core plan](plans/2026-12-09-release-b-pr4-profile-registry.md). §11 freezes the identifier register consumed by P2.6. Release B readiness: [civil time](plans/2026-12-05-release-b-civil-time-readiness.md), [locale/formatting](plans/2026-12-05-release-b-locale-formatting-readiness.md), [canonical schemas](plans/2026-12-05-release-b-canonical-schemas-readiness.md), [calendar data](plans/2026-12-05-release-b-calendar-data-readiness.md), [profiles](plans/2026-12-05-release-b-profile-registry-readiness.md). |
| [2026-12-04-p2-astronomical-capability-and-compatibility.md](design/2026-12-04-p2-astronomical-capability-and-compatibility.md) | P2 model options, rich Moon/Qibla outputs, jurisprudence profiles, caches/batch, and P2.6 public API inventory + compatibility policy. Design only; P2.6 has landed (generated inventory + compatibility policy) and honors the P1 §11 register; the remaining P2 workstreams are deferred. Implementation: [P2.6 plan](plans/2026-12-04-p2-6-compatibility-inventory.md). |
| [2026-12-14-p3-ecosystem-delivery-and-adoption.md](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md) | P3 — Ecosystem Delivery and Adoption: third spec in the P1/P2 series, consuming the frozen P1.5/P1.7/P2.5 identities and freezing report items 21–24 (comparison, reproducible benchmarks, governance records, supply chain). Governs Release C; delivery order in [the Release C PR plan](artifacts/2026-12-14-release-c-pr-plan.md). Implementation plans: [facade](plans/2026-12-14-release-c-pr1-facade.md), [batch/cache](plans/2026-12-14-release-c-pr2-batch-cache.md), [ICS export](plans/2026-12-14-release-c-pr3-ics-export.md), [tabular export](plans/2026-12-14-release-c-pr4-timetable-export.md), [CLI](plans/2026-12-14-release-c-pr5-cli.md), [adapters](plans/2026-12-14-release-c-pr6-ecosystem-adapters.md), [benchmark](plans/2026-12-14-release-c-pr7-benchmark-dashboard.md), [discoverability/governance](plans/2026-12-14-release-c-pr8-discoverability-governance.md), [supply chain](plans/2026-12-14-release-c-pr9-supply-chain.md), [integration](plans/2026-12-14-release-c-pr10-integration.md). PR 6 adapters are documented in [integrations.md](integrations.md) and [user/integration.md](user/integration.md). |
| [2026-12-21-release-d-advanced-astronomy.md](design/2026-12-21-release-d-advanced-astronomy.md) | Release D — Advanced Astronomy: consumes the frozen P2.1–P2.4 design in the P2 spec and the Release D roadmap, without renegotiating any P1/P2/P3 identity. Freezes the model-inventory and profile-research evidence gates, the new Moon/Qibla identifier register, the validation exit gate and the proposed `0.8.0` target. Governs Release D; delivery order in [the Release D PR plan](artifacts/2026-12-21-release-d-pr-plan.md). Implementation plans: [model inventory ADR](plans/2026-12-21-release-d-pr1-model-inventory-adr.md), [models](plans/2026-12-21-release-d-pr2-models.md), [rich Moon](plans/2026-12-21-release-d-pr3-rich-moon.md), [Qibla diagnostics + magnetic heading](plans/2026-12-21-release-d-pr4-qibla-magnetic-heading.md), [magnetic adapter](plans/2026-12-21-release-d-pr5-magnetic-adapter.md), [profile research ADR](plans/2026-12-21-release-d-pr6-profile-research-adr.md), [profile revisions](plans/2026-12-21-release-d-pr7-profile-revisions.md), [validation evidence](plans/2026-12-21-release-d-pr8-validation-evidence.md), [integration + 0.8.0 prep](plans/2026-12-21-release-d-pr9-integration.md). |
| [2026-12-28-geomagnetism-contract-and-model-placement.md](design/2026-12-28-geomagnetism-contract-and-model-placement.md) | Accepted ADR v2 converted to an implementable design: core `Geomagnetism` request/evaluation contract, Qibla integration and schemas `1.0`/`2.0`, shared pure-PHP numerical kernel, per-model repositories, and WMM2025 first with `magnetic-wmmhr2025` / `magnetic-igrf14` intentionally deferred but reserved. Implementation: [PR 1 API design review](plans/2026-12-28-magnetism-pr1-api-design-review.md), [PR 2 core contract](plans/2026-12-28-magnetism-pr2-core-contract-and-schemas.md), [PR 3 shared kernel](plans/2026-12-28-magnetism-pr3-shared-kernel.md), [PR 4 WMM2025 provider](plans/2026-12-28-magnetism-pr4-wmm2025-provider.md), [PR 5 compatibility matrix](plans/2026-12-28-magnetism-pr5-compatibility-and-preview-retirement.md). |

## Handoffs

Session-to-session handoffs for the next leg of the improvement programme.
They point at the current tree state, the frozen design spec, and the exact
task sequence; they are not design records or historical audits.

| Handoff | Next leg |
|---|---|
| [2026-11-28-p0-2-applicability-handoff.md](handoffs/2026-11-28-p0-2-applicability-handoff.md) | P0.2 applicability/uncertainty/status after the `v0.3.0` provenance release; target `0.4.0` |
| [2026-12-01-reference-validation-c2-handoff.md](handoffs/2026-12-01-reference-validation-c2-handoff.md) | C2 independent reference families after C1's ledger/harness landed in `v0.4.0`-era tree; evidence work, not vocabulary work |

## Artifacts

Dated point-in-time audits and strategy reports. They record what was true at
their own commit/date; do not rewrite their findings in place. Later
verification belongs in a new artifact or the CHANGELOG. Historical plans may
still cite the original root filenames; the links above are canonical.

| Artifact | Scope |
|---|---|
| [2026-10-22-repo-hygiene-report.md](artifacts/2026-10-22-repo-hygiene-report.md) | Repository hygiene snapshot at `ebcc3aa`, including the 2026-11-02 tier-delivery verification |
| [2026-11-11-project-improvement-report.md](artifacts/2026-11-11-project-improvement-report.md) | Strategic improvement plan, package boundaries, and release roadmap |
| [2026-11-28-provenance-a1-a3-delivery-audit.md](artifacts/2026-11-28-provenance-a1-a3-delivery-audit.md) | Read-only delivery audit of A1–A3 against the provenance design spec and the improvement report at merge commit `349ab6e` |
| [2026-12-01-validation-gaps-adr.md](artifacts/2026-12-01-validation-gaps-adr.md) | C1 record of the four honest evidence gaps before any source was accepted |
| [2026-12-01-reference-evidence-adr.md](artifacts/2026-12-01-reference-evidence-adr.md) | C2 accepted GeographicLib Qibla family evidence and explicit no-source findings for Prayer, Moon and Hijri |
| [2026-12-05-release-b-pr-plan.md](artifacts/2026-12-05-release-b-pr-plan.md) | Agreed 9-PR decomposition of Release B, dependency order, per-PR gates and count variants |
| [2026-12-05-release-b-design-gate-adr.md](artifacts/2026-12-05-release-b-design-gate-adr.md) | PR 1 readiness decisions for civil time, formatter source/license, schema ownership, calendar identity and profile aliases |
| [2026-12-14-release-c-pr-plan.md](artifacts/2026-12-14-release-c-pr-plan.md) | 10-PR Release C decomposition (facade, batch/cache, exports, CLI, adapters, benchmark, comparison/governance, supply chain, integration), dependency order, per-PR gates and named first-party repos |
| [2026-12-21-release-d-pr-plan.md](artifacts/2026-12-21-release-d-pr-plan.md) | 9-PR Release D decomposition (model-inventory ADR, configurable models, rich Moon/observation, Qibla diagnostics + magnetic heading, external magnetic adapter, profile research ADR + revisions, validation evidence, integration), dependency order, per-PR gates and count variants; no tag in the integration PR |
| [2026-12-21-release-d-model-inventory-adr.md](artifacts/2026-12-21-release-d-model-inventory-adr.md) | Release D ADR: model constants/units/validity inventory and frozen refraction, horizon-dip, radius and ΔT-revision ids; gates PR 2 |
| [2026-12-21-release-d-validation-evidence-adr.md](artifacts/2026-12-21-release-d-validation-evidence-adr.md) | Release D validation evidence ADR: three exit-gate output facts plus independent evidence/gap, and honest no-source findings for P2.1–P2.4 including per-payload Moon gaps; closes PR 8 |
| [2026-12-26-project-adoption-governance-report.md](artifacts/2026-12-26-project-adoption-governance-report.md) | Post-Release D report, amended 2026-12-28: accepted v2 geomagnetism contract and shared kernel; external per-model repositories; Release F adoption and governance; dated model research, ownership questions, and updated exit gates |
| [2026-12-28-geomagnetism-api-design-review.md](artifacts/2026-12-28-geomagnetism-api-design-review.md) | Accepted PR 1 API design review: ADR §6 six-item reviewer sign-off and the single normative copy of frozen `Geomagnetism`/Qibla public types, constructor invariants, `CalculationSource` identity rules and `alfalaq.geomagnetic_evaluation` 1.0 / `alfalaq.magnetic_heading` 2.0 payload shapes for PRs 2–5 |
| [2026-12-28-geomagnetism-compatibility-matrix.md](artifacts/2026-12-28-geomagnetism-compatibility-matrix.md) | Magnetism PR 5 dated compatibility record: actually tested core/kernel/WMM2025 commit-pinned combinations with cited CI runs, the six production siblings on the core `^0.8.0` line, the retired preview row, and dated reserved-repository observations for the intentionally deferred models; user-facing summary in [user/compatibility.md](user/compatibility.md) |
| [2027-01-02-post-1.0-maintenance-governance-report.md](artifacts/2027-01-02-post-1.0-maintenance-governance-report.md) | Post-1.0.0 maintenance audit across all twelve Al-Falaq repositories: template/security-settings gaps, branch-ruleset findings, accepted P0/P1/P2 actions, local scheduled-runner design (OpenCode V2 has no GitHub Action), and a tiered proposal for separating development artifacts from the core repository |
| [2027-01-03-development-smell-cleaning-checklist.md](artifacts/2027-01-03-development-smell-cleaning-checklist.md) | Working hit list for the post-1.0 development-smell cleaning pass: line-by-line DELETE/INLINE/PROMOTE hits in user-shipped and contributor surfaces, forward-only changelog history, and per-file summaries for frozen snapshots and development trees |
| [public-api-inventory.json](artifacts/public-api-inventory.json) | generated public class, schema and reserved-identifier register; regenerate with `php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json` |

## Editing rules

- New user-facing page: add it under `docs/user/`, wire it into
  `docs_site/astro.config.mjs`, and follow the release snapshot process.
- New contributor note: add it under `docs/` and add a row to this map.
- New design spec: add it under `docs/design/` and add a row to this map. Link
  the implementation plan to it once written.
- Never state the same fact in both trees. `docs/` links to `docs/user/` for
  usage; `docs/user/` does not link to internals.
- Error messages cite `docs/*.md`; `tests/ArchDocsTest` fails if a cited page
  disappears.
- `docs/plans/` is historical: plans record decisions at a point in time and
  are not updated after execution.
