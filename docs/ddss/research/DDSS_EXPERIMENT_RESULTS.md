# DDSS measured experiment results

Evidence: **MEASURED on SYNTHETIC in-memory projections**. Student software-engineering research prototype; not proof of effectiveness on a university population. No institutional commission or production acceptance is implied.

Measured code: `3d5eca0e5cfb6aaf49b9815b727dbc09eb9bef03`. Primary raw JSON SHA-256: `0d539a604035a9a2ca87162d43a5757a89abb45e87e7bcdb2a19239e18581e55`. Raw measurements are exported with the Windows report bundle; final-HEAD confirmation/rebuild hashes are in the external manifest.

## Main findings

- council: 9/18 known feasible paired cases; 6 proven infeasible; 3 search-limited/undetermined. Strict objective reduction in 9/9 feasible cases; no objective regressions. Same feasibility before/after optimization. These are scenario frequencies, not population feasibility estimates.
- supervision: 12/18 known feasible paired cases; 3 proven infeasible; 3 search-limited/undetermined. Strict objective reduction in 12/12 feasible cases; no objective regressions. Same feasibility before/after optimization. These are scenario frequencies, not population feasibility estimates.
- Independent hard-constraint checker found zero violations in returned proposals across all 36 paired cases. Empty infeasible/undetermined proposals are not counted as successful allocations. Maximum additional-capacity excess is zero in feasible proposals; this is not a claim about institutional quotas.
- All three small council fixtures matched the exhaustive objective oracle (gap 0). No global optimality claim for other inputs.
- Ground-truth funnel/early-warning and workload counts matched all 18 seeded profiles; the three calculator scaling fixtures also passed count checks. Repeated logical outputs and fixture hashes match; latency samples are not expected to repeat.

## Paired example — seed 1729

Both methods get the same snapshot, candidates, capacities, roles and request set. Objective J = sum of squared existing-plus-proposed assignment counts; lower is better. The existing-ledger distribution is stored separately in raw JSON and is not presented as a feasible proposal under the new request constraints.

| Track | Profile | Registrations / candidates / requests | J baseline → balanced | Variance baseline → balanced | Median ms baseline → balanced | Feasibility |
|---|---|---|---|---|---|---|
| 200 | 0.579 [0.511,0.581] | 0.103 [0.099,0.122] | 1.080 [0.944,1.395] |
| 1000 | 2.645 [2.633,2.782] | 0.208 [0.203,0.233] | 5.657 [5.299,6.097] |
| 5000 | 15.567 [15.321,18.329] | 0.769 [0.696,0.830] | 29.692 [28.361,36.200] |

These are pure calculator times, excluding database, HTTP, source hashing, network and UI. The 5000-row fixture reaches the current reader limit; this does not certify end-to-end 5000-student service capacity. Candidate requests remain ≤40 for optimizer tests; calculator-only scaling does not bypass the optimizer request bound.

Runtime: PHP 8.3.36, Linux x86_64, Intel(R) Core(TM) Ultra 5 125H; PHP memory limit 256M; whole benchmark peak 40.0 MiB. Shared local container/WSL hardware; no CPU pinning or isolated machine guarantee.

The repeated linear topic-whitelist check was replaced by a keyed set after profiling. Earlier exploratory measurements are retained externally as benchmark-before-topic-index.json. Fixed-order exploratory before/after samples are not used as a controlled speedup claim. Complete scale table: [DDSS_CALCULATOR_SCALING.csv](DDSS_CALCULATOR_SCALING.csv).

## Correctness and integration evidence

Executed targeted inventory: academic Domain93; academic Application/real HTTP12; existing Core73; regulatory97; SQL34; contract30; RC1.1 integration29; HTTP68; UI16. Final commit, actual exit codes, no-mutation checks and mandatory regression are certified in FINAL_EXECUTION_REPORT.md / final-manifest.json in the exported evidence bundle. No historical A+B totals are added together.

The Application test directly compares JSON-wire data from Core against actual authenticated HTTP for funnel, workload and eligibility simulation; the other simulation types retain existing HTTP envelope checks and Domain tests. Same-snapshot identity is checked separately from logical equivalence across new wall-clock snapshots.

See [evaluation protocol](DDSS_RESEARCH_EVALUATION.md) and [limitations](DDSS_LIMITATIONS.md).
