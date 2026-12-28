# P2.4 jurisprudence profile decision record

> **Status: one revision accepted — `prayer.profile.authority.craag_algiers.v1`.**
> The eight-field gate below is filled for this revision only; further
> candidates remain `PENDING SOURCE` / `PENDING REVIEWER` and are not frozen.
> PR 7 implements only ids admitted here; it never invents an id, a rule or a
> vector. The id grammar is `prayer.profile.<namespace>.<name>.v<int>`.

This record reuses the eight-field template in [adr-template.md](adr-template.md)
and the process in [governance/README.md](README.md) without duplicating either.
It applies to P2.4 additional jurisprudence profiles only; the published summary
for users lives in [calculation-methods](../user/calculation-methods.md).

| Field | Value |
|---|---|
| Identifier | `prayer.profile.authority.craag_algiers.v1` (grammar `prayer.profile.<namespace>.<name>.v<int>`; first revision, immutable; a changed rule, source or range requires a new revision) |
| Source | CRAAG "Horaires de prières à Alger" 2024 monthly tables, https://www.craag.dz/index.php/ephemerides/ (accessed 2026-12-25, 2024 calendar year); institutional mandate https://www.craag.dz/index.php/produits-et-services/ (CRAAG under the Ministère des Affaires Religieuses et des Wakfs, Algeria, preparing prayer timetables, the Hijri calendar and Qibla). Licence: official state publication with no open-data licence stated; cited for evidence and interpretation, tables not redistributed verbatim. |
| Interpretation | Dated 2026-12-25: 18° Fajr, 17° Isha, Maghrib 3 min after sunset, Asr shadow factor 1 (Maliki/Shafi), Dhuhr +1 min, high-latitude `MIDDLE_OF_NIGHT`, polar `NEAREST_LATITUDE`. The 3-minute Maghrib margin is a **fitted interpretation of CRAAG's published Maghreb column** (consistent with the documented 1–3 min Sunni precaution), not a quoted ministerial formula; residual is ≤1 min against published rows at Algiers `(36.75, 3.00)`, `Africa/Algiers`. |
| Scope | Algeria / Algiers official 2024 timetable convention, effective from 2024-01-01 for the published 2024 tables. Explicit non-scope: other wilayas' local adjustments, Ramadan-only rules, Hijri calendar authority, Qibla determination, legal midnight, and any claim that al-falaq is officially endorsed by the ministry. |
| Alternatives / dissent | `MUSLIM_WORLD_LEAGUE` (18°/17°, Maghrib = sunset) differs by 3 min at Maghrib; `EGYPTIAN` (19.5°/17.5°) and `QATAR` (18° + 90 min Isha) differ materially. CRAAG's Maghreb column implies a 3–4 min delay depending on reference coordinates and elevation. Disagreement is recorded as a policy fact, never a tolerance failure. |
| Vectors | `tests/Prayer/CalculationProfileRevisionTest.php` pins the exact `parameters->toArray()` record (source identity string `craag.ephemerides.2024-algiers.v1`, matching the Source row) and five 2024 Algiers dates (2024-01-13, 2024-03-15, 2024-06-15, 2024-10-15, 2024-12-15): all 30 markers within ≤1 min of the CRAAG rows (22 exact). Before/after vs `MUSLIM_WORLD_LEAGUE`: Maghrib +3 min on every row, all other markers unchanged. |
| Reviewers | Domain reviewer, independent of al-falaq and origin of the CRAAG parameters: **Dr. Youcef Belmehdi, Minister of Religious Affairs and Wakfs Algeria** (independence criterion clarified by [authority-reviewer-amendment-adr.md](authority-reviewer-amendment-adr.md)). Maintainer: Al-Falaq core team; separate project-side implementation review: `al-falaq-reviewer` over PR #103. |
| Migration | Additive minor under P2 §9.2: opt-in `CalculationProfile` revision appended after the 18 legacy aliases in `ProfileRegistry::default()`. No legacy default, warning, status, schema or golden change; `CHANGELOG.md` Unreleased `Added` entry and `docs/user/migration.md` migration note. |

## Admission gate

A concrete `prayer.profile.<namespace>.<name>.v<int>` id is written into this
record **here and only here** after both:

1. A primary or authority-published source is accepted with access date,
   version, licence and a dated written interpretation (translated when the
   source is not in a working language); and
2. A named domain reviewer with no affiliation to al-falaq — a person or a
   named organization, including the origin or authority of the parameters (see
   [authority-reviewer-amendment-adr.md](authority-reviewer-amendment-adr.md)) —
   signs together with the named al-falaq maintainer (person).

Any changed rule, source or validity range receives a **new immutable revision**,
never an edit to an existing id. If no qualified reviewer or adequate source
exists, the candidate is published as an extension recipe / research note and no
id is frozen. The `method_case.new` identity stays reserved/forbidden: an enum
case is not the shortcut, and the 19-case method surface is unchanged.

## Difference kinds

Every candidate must be classified under exactly one P2 §7 difference kind:

1. Fajr/Isha angle
2. Fixed-minute convention
3. Asr shadow rule
4. Safety margin
5. Imsak boundary
6. Ramadan rule
7. High-latitude policy

The accepted CRAAG Algiers revision is classified under exactly one kind:
**safety margin** (the +3 min Maghrib margin relative to the Muslim World League
baseline, implemented as a fixed-minute Maghrib rule).
A candidate indistinguishable from one of the 18 shipped legacy presets stays a
documented extension recipe and is not registered as a new revision.

## Candidate worksheet

One row per admitted candidate, one column per frozen field. Additional
candidates remain `PENDING SOURCE` / `PENDING REVIEWER` until accepted.

| Identifier | Source | Interpretation | Scope | Alternatives / dissent | Vectors | Reviewers | Migration |
|---|---|---|---|---|---|---|---|
| `prayer.profile.authority.craag_algiers.v1` | CRAAG 2024 Algiers tables, accessed 2026-12-25 | 18° Fajr, 17° Isha, Maghrib +3 min fitted from table rows, dated 2026-12-25 | Algeria / Algiers 2024; no local wilaya or Ramadan rules | MWL Maghrib = sunset; Egyptian 19.5°/17.5°; Qatari Isha +90 min | `CalculationProfileRevisionTest.php`, 5 dates, ≤1 min vs CRAAG | Dr. Youcef Belmehdi (domain reviewer, independent of al-falaq) + Al-Falaq core team (maintainer) | Additive minor; changelog + migration note |

Vectors use the shipped
[`alfalaq.profile.valid.json`](../schemas/alfalaq.profile.valid.json) shape and
follow the `tests/Prayer/CalculationProfileTest.php` and
`tests/Prayer/ProfileRegistryTest.php` conventions.

## Precedence and non-scope

A profile revision contributes values to `CalculationProfile`. Caller-supplied
`with*()` adjustments and jurisdictional choices apply on top and are never
silently overridden or re-resolved back to the revision's defaults (P1 §7). A
new driven port plus adapter is allowed only if a genuinely different rule
engine is needed and is reviewed in the same ADR.

This record alone changes no `src/`, warning code, status meaning, golden row,
wire shape or inventory row: PR 7 registers the accepted revision and flips
`profile_id.authority` / `profile_id.community` to `shipped`.

Validate the record with the existing tool (no new validator):

```bash
php -r 'echo base64_encode(file_get_contents($argv[1]));' docs/governance/profile-decision-record.md | php tools/validate_governance_records.php --stdin
```
