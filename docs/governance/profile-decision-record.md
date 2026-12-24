# P2.4 jurisprudence profile decision record (research)

> **Status: research — evidence gate open.** No concrete profile id is frozen by
> this record and no `CalculationProfile` revision is accepted for
> implementation. Concrete source, interpretation, scope, dissent, vector,
> reviewer and changelog values stay `PENDING SOURCE` / `PENDING REVIEWER` until
> the eight fields are filled and signed; the id grammar and additive-minor
> migration classification are already fixed by P3 §10 and P2 §9.2. PR 7 may
> implement only ids frozen here; it never invents an id, a rule or a vector.

This record reuses the eight-field template in [adr-template.md](adr-template.md)
and the process in [governance/README.md](README.md) without duplicating either.
It applies to P2.4 additional jurisprudence profiles only; the published summary
for users lives in [calculation-methods](../user/calculation-methods.md).

| Field | Value |
|---|---|
| Identifier | `prayer.profile.<namespace>.<name>.v<int>` (frozen grammar placeholder; no concrete id frozen) |
| Source | PENDING SOURCE — primary/authority URL, access date, version, licence |
| Interpretation | PENDING SOURCE — dated written interpretation (translated when needed) |
| Scope | PENDING SOURCE — geographic + effective-date scope and explicit non-scope |
| Alternatives / dissent | PENDING REVIEWER — named legitimate alternatives; disagreement is a policy fact |
| Vectors | PENDING SOURCE — fixture/golden ids and before/after output comparison |
| Reviewers | PENDING REVIEWER — named independent domain reviewer + maintainer with roles |
| Migration | Additive minor (P2 §9.2); changelog entry and migration note PENDING ACCEPTANCE |

## Admission gate

A concrete `prayer.profile.<namespace>.<name>.v<int>` id is written into this
record **here and only here** after both:

1. A primary or authority-published source is accepted with access date,
   version, licence and a dated written interpretation (translated when the
   source is not in a working language); and
2. A named independent domain reviewer signs together with the maintainer.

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

A candidate indistinguishable from one of the 18 shipped legacy presets stays a
documented extension recipe and is not registered as a new revision.

## Candidate worksheet

One row per candidate, one column per frozen field. No candidate has been
admitted yet; the row below is a blank template, not a profile proposal.

| Identifier | Source | Interpretation | Scope | Alternatives / dissent | Vectors | Reviewers | Migration |
|---|---|---|---|---|---|---|---|
| `PENDING SOURCE` | `PENDING SOURCE` | `PENDING SOURCE` | `PENDING SOURCE` | `PENDING REVIEWER` | `PENDING SOURCE` | `PENDING REVIEWER` | Additive minor; entry + migration note pending |

Vectors for a future row use the shipped
[`alfalaq.profile.valid.json`](../schemas/alfalaq.profile.valid.json) shape and
follow the `tests/Prayer/CalculationProfileTest.php` and
`tests/Prayer/ProfileRegistryTest.php` conventions, with before/after marker
vectors on representative dates and coordinates.

## Precedence and non-scope

A profile revision contributes values to `CalculationProfile`. Caller-supplied
`with*()` adjustments and jurisdictional choices apply on top and are never
silently overridden or re-resolved back to the revision's defaults (P1 §7). A
new driven port plus adapter is allowed only if a genuinely different rule
engine is needed and is reviewed in the same ADR.

This record alone changes no `src/`, warning code, status meaning, golden row,
wire shape or inventory row: `profile_id.community` and
`profile_id.authority` stay `reserved` until PR 7 registers accepted revisions.

Validate the record with the existing tool (no new validator):

```bash
php tools/validate_governance_records.php --stdin "$(base64 -w0 docs/governance/profile-decision-record.md)"
```
