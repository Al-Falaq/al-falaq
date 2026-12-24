# ADR — Reviewer independence from al-falaq (P3 §10 / PR 6 decision 3 clarification)

**Status: accepted by the project owner on 2026-12-25.** This ADR clarifies what
"independent domain reviewer" means in P3 §10 (P3.23) and PR 6 decision 3. It
does **not** waive source, vector, maintainer or CI gates.

| Field | Value |
|---|---|
| Identifier | `governance.adr.authority-reviewer-amendment.v1` (governance clarification; not a prayer profile id) |
| Source | Frozen criteria: P3 §10 (`../design/2026-12-14-p3-ecosystem-delivery-and-adoption.md#10-p323--governance-for-religious-and-regional-decisions`), PR 6 decision 3 (`../plans/2026-12-21-release-d-pr6-profile-research-adr.md`), and `profile-decision-record.md`; primary timetable evidence: CRAAG "Horaires de prières à Alger" 2024, https://www.craag.dz/index.php/ephemerides/ (accessed 2026-12-25). |
| Interpretation | Dated 2026-12-25: "independent domain reviewer" means **independent of al-falaq**, not independent of the authority that originates the parameters. The issuing authority owns the jurisprudential decision; al-falaq does not vet or arbitrate that policy choice. The domain reviewer's responsibility is to attest that the parameters recorded in al-falaq faithfully reproduce the authority's published values for the declared scope, with a dated interpretation and before/after vectors. Project-side maintainer review, `al-falaq-reviewer` and CI separately verify implementation, provenance and boundaries. |
| Scope | Applies to all P2.4 profile decisions whose parameters originate with a named external authority or community body (including state timetable publishers such as CRAAG). Explicit non-scope: al-falaq's own policy choices, warning/status/schema/inventory rules, and any claim that al-falaq endorses or arbitrates between competing authorities. Every admission still requires a primary source with access date/version/licence, dated interpretation, scope + non-scope, alternatives/dissent, vectors, migration note and maintainer sign-off. |
| Alternatives / dissent | Alternative reading: require a domain reviewer unaffiliated with the parameter-issuing authority. Rejected because it would make al-falaq the arbiter of a religious authority's jurisprudential decision — contradicting P3 §10 ("a disagreement is a policy fact, never a tolerance failure") and the ADR's non-scope. Dissent is recorded as a legitimate policy position: a reviewer from the originating authority cannot independently corroborate that authority's theological reasoning, only the fidelity of al-falaq's transcription, so published-row vectors and separate project-side review remain mandatory. |
| Vectors | `tests/Prayer/CalculationProfileRevisionTest.php` pins 5 CRAAG 2024 Algiers dates × 6 markers within ≤1 min of the published rows (22 exact), the +3 min Maghrib before/after difference from `MUSLIM_WORLD_LEAGUE`, caller-adjustment precedence and 19 frozen enum cases. `php tools/validate_governance_records.php` passes on `profile-decision-record.md`; `al-falaq-reviewer` and `composer ci` provide the separate project-side check. |
| Reviewers | Domain reviewer (independent of al-falaq; origin of the CRAAG parameters): **Dr. Youcef Belmehdi, Minister of Religious Affairs and Wakfs Algeria**. Project maintainer / owner: Al-Falaq core team. Independent implementation review: `al-falaq-reviewer` over PR #103. |
| Migration | Governance clarification only: no `src/`, warning code, status meaning, schema, golden row, wire shape or version change. Recorded in the `CHANGELOG.md` Unreleased entry for PR #103 and linked from `docs/README.md`, `README.md` and `profile-decision-record.md`. |

## Effect on the profile decision record

`profile-decision-record.md` continues to name Dr. Youcef Belmehdi for
domain review, now with the independence criterion stated explicitly as
**independence from al-falaq**: he is the origin of the CRAAG parameters, not
an affiliate of the library. The maintainer, `al-falaq-reviewer` and CI supply
the separate project-side verification that al-falaq transcribes those
parameters correctly. Future P2.4 admissions follow the same clarification.
