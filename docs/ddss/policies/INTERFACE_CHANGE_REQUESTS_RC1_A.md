# RC1 Agent A interface change requests for Agent B

These are handoff requirements; no B-owned file was edited.

| ID | Requested change | Reason / acceptance |
|---|---|---|
| ICR-A-01 | Provision and validate schema_version 2.0.0 policy records separately from scope grants. Authenticate source/approval evidence before VersionedAcademicPolicy construction. | Legacy APPROVED and filename official are insufficient. Reject unresolved/conflicting/expired/draft-claimed institutional activation. Do not fabricate signatures. |
| ICR-A-02 | Bridge uses Application.ResolveWorkloadPolicy rather than unversioned per-ID quota construction for operational regulatory claims. Supply reviewed employment, override/legacy evidence and scope comparability. | Each result exposes tier/version/conflicts; no silent above-limit T1 and no raw DB default fallback. Missing inputs keep counts, with unknown quotas. |
| ICR-A-03 | Use CouncilPolicy.fromVersioned for approved board rules. Supply exact role/candidate evidence, secretary faculty membership and separately reviewed supervisor/student kinship evidence. | TTTN board NOT_APPLICABLE; supervisor excluded from all thesis board roles. No chair rank invented. Revalidate if snapshot changes. |
| ICR-A-04 | Render coi_status, relationship_checks, policy_provenance, comparison_status and institutional_assurance. Rename unconditional COI-Free claims. | A feasible configured proposal with unavailable kinship is PARTIAL / NOT_VERIFIABLE, never a COI_FREE certificate. |
| ICR-A-05 | Populate approved GPA/conduct/research aptitude/student-mode evidence for AcademicEligibilityPolicy. Keep recorded flags separate. | Necessary registration conditions are not official assignment/defense eligibility. No conversion from default gpa=0/conduct_points to reviewed facts. |
| ICR-A-06 | For versioned early warnings call WarningPolicy.fromVersioned with separate internal-warning approval. | Extension working days must not become calendar-day pre-deadline warnings. No arbitrary default. |
| ICR-A-07 | Supply SimulationRequest.academicPolicy when a versioned baseline is claimed; preserve scenario_id and authority HYPOTHETICAL_ONLY. | Same snapshot/version/parameters deterministic; changed version changes identity; no Core mutation or automatic approval. |
| ICR-A-08 | Correct/supersede old RC1 acceptance claims and provisioned policy references using the reconciliation report; retain history. | Only Agent B/release owner should update its UI/security/acceptance artifacts. Do not restate OFFICIALLY_RESOLVED or assume signed registry alone resolves all governance blockers. |

Constructor additions are optional trailing fields, preserving existing call signatures. WorkloadPolicy admits explicit null quota components; unknown comparisons are null. DdssService.council now returns PARTIAL with COI_RELATION_NOT_VERIFIABLE when configured assignments are feasible but relationship checks are missing. Response additions are additive; no endpoint request shape is changed by A.

Security runtime, JsonScopeProvider, Dean endpoints/dashboard/JS and B tests are unchanged. New test `tests/test_ddss_regulatory_policy.php` must be invoked explicitly until a separately authorized runner-registration change. No production policy was enabled.
