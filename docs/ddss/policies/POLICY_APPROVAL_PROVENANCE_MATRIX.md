# Policy approval and provenance matrix

## Approval evidence distinction
`PROJECT_APPROVED_FRAMEWORK` means an attributable project decision defining implementation scope. It does not establish `INSTITUTIONALLY_VERIFIED_REGULATION`. Commit 9d96095 and its reports record a 30/10/2026 selection of 339; an independently attributable original approval artifact and authenticated issued regulation were not available in this audit. Selection is recorded as reported, not revoked or upgraded into a university act.

| Topic | Observed source | Implementation / test | Approval state / next evidence |
|---|---|---|---|
| GPA 2.8/2.2 and conduct | Draft Art 3.2 + faculty notice corroboration | AcademicEligibilityPolicy; regulatory unit tests | Source text corroborated, not full institution-wide authority. Signed applicable decision and actual GPA/conduct evidence needed. |
| Research aptitude / exceptions / student mode | Draft Art 3.2 | Necessary-condition evaluator; mode/missing-evidence tests | Missing evaluator/data or mode policy -> NOT_VERIFIABLE; no authority inferred from thesis_eligible. |
| Rank/employment quotas | Draft Art 5.2 table | QuotaPrecedenceResolver + ResolveWorkloadPolicy | Draft-only until original and applicable approval confirmed. Employment class/cohort mapping is absent from DB authority. |
| Individual overrides | Draft Art 5.2b | Identity/track/version/time/authority/bounded-exceedance tests | Requires authenticated exception evidence. A positive number or project message is not an institutional exception. |
| Legacy DB quota | users.max_students_quota | Explicit verified legacy evidence + formal fallback bound only | Bare DB default 5 has no independent track/period/approval authority. DB remains unchanged. |
| Council roles and supervisor exclusion | Draft Art 9 | CouncilPolicy.fromVersioned + optimizer tests | Exact role set and secretary faculty evidence required. Kinship verification is separate and does not receive default CLEAR. |
| Chair minimum doctoral rank | Not found in the inspected source clauses | Reviewed role eligibility required by factory | POLICY_REQUIRED; no TS/PGS/GS chair threshold was invented. |
| Council capacity 10/8/4 | No clause found | Unknown nullable quota handling | Removed from reconciled policy values; missing separate technical/operational approval. |
| Load weights 0.50/0.20/0.30 | Technical proposal, not a quoted regulation | Builder requires separate weights approval for operational advisory | Current reconciled values null. Pure what-if calculations may use explicitly hypothetical weights. |
| Seven-day early warning | Previous report inferred it from extension | WarningPolicy.fromVersioned | Inference rejected. Separate internal-warning basis, calendar-day unit and approval reference required. |
| Regulation identity/effectiveness | Draft 339 vs public 339 curriculum and 345 notice | VersionedAcademicPolicy admission + schema tests | CONFLICTING / UNRESOLVED; original documents and amendment history BLOCKED. |
| No mutation / DDSS advisory | Repository architecture/user mandate | Snapshot invariance tests, unchanged SQL isolation regression | Engineering invariant; not misclassified as a statutory provision. |

## Admission states in schema 2.0.0
| State | Simulation | Operational advisory |
|---|---|---|
| PROPOSED | Explicit SIMULATION_ONLY/appropriate scope and no unresolved conflict; hypothetical warnings | Denied |
| SOURCE_VERIFIED | Requires source hash/reference; may be a confirmed draft | Denied without separate institutional admission |
| PROJECT_APPROVED | Attributable approval reference, applicable scope/dates, no unresolved conflict | Not interchangeable with institutionally verified regulation; denied by this gate |
| INSTITUTIONALLY_APPROVED | Complete source/approval/effectivity metadata and no unresolved conflict | Only OPERATIONAL_ADVISORY scope with source_state SIGNED_SOURCE_VERIFIED and authenticated provisioning evidence |
| MISSING | Denied | Denied |
| CONFLICTING / UNRESOLVED | Denied for policy-driven baseline | Denied |

An explicit user what-if hypothesis can remain a hypothetical parameter without claiming that it is an approved baseline. Expired/future policies are denied in both lanes. Source/reference strings are structural inputs, NOT signature verification. Agent B must authenticate actual evidence before constructing an admitted policy; unit fixtures named SYNTHETIC_TEST_* simulate gate states and issue no signatures.

The retained `policy_v1.1.0_official.json` filename is historical. Its content is now CONFLICTING, version 1.1.1-reconciled, with actual local draft hash and no fabricated approval/effective date. Proposal is PROPOSED with unresolved identifier conflict. Neither is activated. Old records are recoverable from base commit 9d96095 and external original-policies copies.
