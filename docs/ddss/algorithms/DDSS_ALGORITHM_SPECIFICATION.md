# DDSS algorithm specification — Academic Agent A

All engines consume a scoped immutable Snapshot. Academic Core remains authoritative; all proposals and scenario outputs are advisory. Existing SQL reader, authentication, policy admission, registry signatures and DTO contract1.0 are reused. No schema, endpoint, Presentation Bridge or UI was edited.

## Six-stage funnel and transparent warnings

| Stage | Observed source / counting semantics |
|---|---|
| Topic approval | Scoped offered topics; approved status count |
| Registration/matching | Registration records with approved/in_progress/completed status; not a university-wide unmatched-student denominator |
| Proposal review | Active registration outline_status=approved; thesis phase1 milestone deadline/submission evidence separately |
| Enterprise internship | Internship registration cohort plus related enterprise internship completion; not a fabricated generic thesis-progress event |
| Pre-defense | RECORDED_CORE_FLAG_ONLY; null/missing flag counted as missing, never decided by DDSS |
| Defense/completion | Registration completed AND grading finalized; no fabricated defense event timestamp |

`gates` stays compatible. Additive `stage_evidence` exposes observed complete/incomplete/no-cohort status, uncompleted count, evidence row refs, missing-data statement, deadline/milestone metadata and unavailable duration. `observed_unique_students` is distinct from registration-record counts; `population_units` prevents relabeling duplicate applications as unique students.

The matching denominator includes observed rejected/canceled applications; later active cohorts exclude them. Uncompleted observations are not an actionable queue or distinct people.

Bottleneck indicator = 1 - observed completion rate (null without denominator). It is a descriptive uncompleted share, NOT waiting time, causal process bottleneck or ML risk probability. No arbitrary alert threshold was introduced. Stage durations remain null with missing-event-history explanation: a milestone deadline or a current status is not a process start/end pair.

Warnings reuse actual thesis phase1 deadline rows. Date-only deadline ends at23:59:59 in Snapshot.asOf timezone, explicitly emitted as deadline_timezone. Parse SQL timestamp format strictly, including fractional precision1..6; reject relative strings and normalized invalid dates instead of depending on wall-clock now. Submitted/approved without submission time is NOT_VERIFIABLE for overdue; rejected proposal needs revision, with no invented current attempt history. Overdue/late/near-deadline warnings include the exact milestone evidence_ref. Warning indexing is linear in warning/milestone rows.

Near-deadline days come only from the existing explicit WarningPolicy. Versioned runtime uses its separate approved internal-warning gate; extension rules are not repurposed. ML prediction remains absent and is not claimed.

## Workload calculations

Per lecturer: active scoped thesis/internship supervision counts and distinct (council ID, lecturer ID) participation. Canceled/rejected supervision is excluded. Unknown or incomparable quota components remain null; zero quota with positive count is overload and yields no finite weighted ratio. Existing version/date/exception/rank/legacy precedence is unchanged.

For positive known quota q_k, ratio=n_k/q_k; weighted load=sum_k w_k ratio_k. WorkloadPolicy validates finite nonnegative weights summing to approximately1. New capacity_delta uses explicit TRACK KEYS, not insertion order. Underutilized is only known with comparable complete capacities and a positive-weight component below its limit while none exceeds a limit; it is not inferred from floating-point score<1, and is not an FTE/idle-time conclusion. Otherwise it is false or null when unassessable. Distribution metrics expose scoped count mean, population variance, min/max and sum of squares; integer overflow is rejected before squaring.

## Council and supervision recommendation

Entry: `CouncilOptimizer::recommend(snapshot, policy, registrationIds, optimizeBalance=false, balanceTrack='council')`. Existing four-argument call sites remain compatible. Scope boundary, active status, exact role/rank/candidate review, supervisor exclusion, unique members and shared additional capacity remain hard constraints. Confirmed relationship conflict blocks proposal; absent/wrong-pair evidence remains NOT_VERIFIABLE, never COI_FREE.

1. Filter eligible candidates per request/role, preserving original hard-rule checks.
2. Necessary capacity certificates: if union candidate capacity < all slots, or a role's union capacity < that role's demand, return proven shared/role capacity deficit. These are necessary-condition certificates, NOT a complete Hall test.
3. Original bounded deterministic DFS finds the first feasible baseline. Exhaustion proves infeasibility; reaching searchLimit returns null feasibility, not false.
4. Optional balancing starts from that feasible assignment and minimizes J=sum_l(b_l+x_l)^2. `council` counts existing distinct memberships; `supervision` counts existing active registrations excluding requests being reassigned, preventing double counting.
5. Consider only moves to another eligible lecturer for the SAME role, without a duplicate member or additional-capacity breach. For final counts C_from and C_to, deltaJ=2*(C_to-C_from+1). Apply the strictly best negative delta with stable ID/task ordering. Stop when no improving move exists or the independent move-evaluation budget reaches policy.searchLimit.
6. Preserve the last feasible solution if optimization budget ends. Report baseline/proposed metrics, evaluated moves, applied moves, local completion and GLOBAL_NOT_PROVEN. Expertise and scheduling remain NOT_CONFIGURED.

Strict descent guarantees non-worsening J and termination. It proves neither a global optimum nor social/academic fairness. Multi-slot exchanges can escape local optima but were not added without demonstrated need. Tiny-case oracle checks support only the measured tiny cases. Both search and local improvement are bounded; no solver or external service was introduced.

Application integration: DdssService.council has optional trailing optimizeBalance=false. ExecuteVersionedPolicy accepts ONLY a strict server-side boolean `optimize_council_balance===true` to opt in. Browser inputs do not supply this flag. Supervision redistribution reuses the same engine with supervision counts and reviewed replacement candidates, rather than introducing a duplicate assignment solver.

## Taxonomy and skill gap

ReviewedSkillMap normalizes case/whitespace and treats reviewed canonical targets as valid labels without requiring redundant self-aliases. Ambiguous alias chains/cycles are rejected. This is a reviewed deterministic dictionary, not an embedding model or automatic synonym discovery.

Topic requirements must be within the scoped topic whitelist; indexed membership replaces repeated linear scans. Coverage is canonical matched requirement labels / known requirement labels only when requirements are mapped AND self-declaration rows are observed. No declaration rows yields null, not measured zero competence. Missing declaration lists are observations about statements, not a verified skill deficit.

Raw user_skills remains SELF_DECLARED; VERIFIED evidence is explicitly NOT_AVAILABLE because no reviewed verified-competence projection exists here. Aggregate gaps use active REGISTRATION records with observed declarations; duplicate registrations are not silently counted as distinct people. Exact canonical requirement-set groups provide taxonomy grouping, not semantic clusters. Unknown labels stay unmapped. Enterprise sample coverage is not a labor-market estimate.

## What-if and traceability

Existing scenarios only: eligibility threshold, quota/resource shortage, council_structure, redistribution. Resource shortage is a quota/capacity scenario, not an unimplemented fifth endpoint type. Inputs are validated and never persisted. The existing DTO envelope exposes snapshot.id; no duplicate changing snapshot ID was added to data.

Simulator algorithm version1.1.0 is included in scenario identity along with snapshot, parameters, policy/version, reviewed GPA and baseline policy objects. Same snapshot + same algorithm/policy + same parameters gives identical logical output. Different as-of snapshots may change IDs. Output adds parameters, policy_version (null for unversioned configuration), algorithm_version, advisory_only, explicit capacity constraint violations and relative_delta where meaningful.

Absolute overload delta is null when baseline overload cannot be assessed; it cannot imply an improvement from unknown baseline. Relative overloaded-count delta requires a positive known baseline; council member-slot delta divides by baseline slots. Eligibility compares a hypothetical GPA condition with an explicitly recorded Core flag using different criteria, so no like-for-like relative delta is fabricated. Redistribution from zero unassigned baseline likewise has no defined relative percentage. Actual rules and full academic eligibility remain unassessed unless separate evidence exists.

Algorithm trace: envelope snapshot → policy/ref/version → formulas/hard rules → counts/assignment → hypothetical recommendation → explanation/warnings. Backend additions are non-destructive; UI usage is documented in the Agent B handoff. Reproduction and measured boundaries: [evaluation](../research/DDSS_RESEARCH_EVALUATION.md).
