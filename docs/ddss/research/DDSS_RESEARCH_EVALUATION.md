# DDSS reproducible research evaluation

## Scope and research questions

Smart-Thesis is a student software-engineering project with research-extension potential, not an institution-commissioned production system. Evidence here is measured execution on controlled synthetic projections. It supports algorithm verification and a demonstrable prototype; it does not establish benefit to real student populations.

| RQ | Method / ground truth | Interpretation |
|---|---|---|
| RQ1: correct academic metrics? | Generator-maintained counters for matching, proposal approval, recorded Core flags, internship completion, overdue deadlines and supervision per lecturer; compare actual calculators | Agreement on specified controlled rules, not predictive accuracy or official eligibility |
| RQ2: improve stated assignment objectives without breaking constraints? | Same immutable input, roles, capacities and requested slots; feasible DFS baseline versus opt-in bounded local balancing; independent output constraint checker; exhaustive oracle on tiny council cases | Measured count-distribution objective; not a general fairness/global-optimality claim |
| RQ3: deterministic, explainable and consistent across Core/API? | Repeat same snapshot/policy/parameters; rebuild fixtures twice; compare result hashes; actual authenticated HTTP versus direct Core wire data for funnel/workload/eligibility scenario | Snapshot IDs include as-of; different wall-clock snapshots may have different scenario IDs even if numeric outcomes agree |
| RQ4: performance across input sizes? | Seven repeats per method on small/medium/constrained/infeasible/truncated/large profiles; calculator-only projections of 200/1000/5000 registrations | Local in-memory measurements, excluding SQL/network/HTTP latency; no throughput or asymptotic fit inferred |

## Dataset construction

Implementation: `src/tests/fixtures/ddss_benchmark_fixture.php`, version `ddss-benchmark-v1`.

- Seeds: 1729, 1730, 1731. A local multiplicative integer generator uses state = (state * 48271) mod 2147483647; it changes synthetic load skew, not real identities or cryptographic data.
- Freeze as-of: 2026-10-30T12:00:00+07:00. Sequential fictional registration/student/topic/lecturer identifiers; no external records, emails, credentials, embeddings or signatures.
- Six assignment profiles × three seeds = 18 fixtures; two tracks per fixture = 36 paired comparisons. Both methods share the exact input/hash. Target requests 2/12/8/6/12/40 and candidate counts 5/12/6/5/12/32 respectively.
- Baseline ledgers contain skewed current council/supervision counts plus pending request sets. Synthetic relations are explicitly reviewed fixture facts for constraint tests, not actual institutional attestations.
- Council roles are engineering scenarios, not activation of any draft regulation. The constrained council has a role-pool shortage; the infeasible profile has a shared/zero-capacity deficiency; the one-node budget profile must be UNDETERMINED.
- Scaling uses the same generator with an explicit total row target, never exceeding the canonical reader's 5000-row limit. These fixtures are in-memory and do not insert Academic Core records.
- Hash covers rows, scope, policy, seed and generator version. [Dataset metadata](DDSS_BENCHMARK_METADATA.json) records hashes and exact code/script identities. A separate generated tree is not needed to reconstruct fixtures.

## Baselines, objectives and metrics

The existing feasible baseline is deterministic candidate-order DFS, with the new descriptive metadata enabled in both methods. The proposed method starts from that exact feasible proposal and performs strictly improving, hard-constraint-preserving single-slot moves. This is not a comparison against a weakened/random baseline and not an exact historical runtime comparison against the old commit without metadata.

Let b_l be existing scoped count (excluding requests being reassigned for supervision), x_l proposed assignments, L number of scoped lecturers. Minimize J = sum_l (b_l + x_l)^2. With fixed total slots and L, reducing J also reduces population variance V = J/L - mean(b+x)^2. This balances COUNTS, not working hours, rank-normalized FTE or educational fairness. Expertise and scheduling are not scored when inputs are absent.

Record feasibility true/false/null separately, current ledger distribution, proposal variance, maximum final count, additional-capacity excess, unassigned proposal requests, hard-constraint violations, objective and tiny-case oracle gap. Unassigned proposal requests describe a returned hypothetical plan, not actual unassigned official students. Null metrics for no proposal are not zero.

Timing: monotonic hrtime, milliseconds; one untimed warm-up per assignment method; seven timed samples; median, Q1 and Q3 by linear interpolation of sorted samples. Calculator-only scaling has seven samples and no claimed independent latency baseline. Methods execute in a fixed order on shared hardware; no p-value, confidence interval, population success rate or statistical significance is claimed.

## Reproduction

From the worktree source (PHP 8.3 plus existing extensions; no new solver/embedding dependency):

```sh
APP_ENV=test php src/tests/test_ddss_academic_intelligence.php
APP_ENV=test php src/tests/benchmark_ddss_academic.php /tmp/ddss-benchmark.json
```

Actual isolated runtime commands:

```sh
docker exec -w /var/www/html ddss-academic-a-php php tests/test_ddss_academic_intelligence.php
docker exec -w /var/www/html ddss-academic-a-php php tests/test_ddss_academic_application.php
docker exec -w /var/www/html ddss-academic-a-php php tests/benchmark_ddss_academic.php /task-evidence/benchmark-results.json
docker exec -w /var/www/html ddss-academic-a-reg-php php tests/run_all.php
```

The Application/HTTP and inherited SQL/contract suites require the already verified isolated synthetic DB, private test scope registry and accounts. No credential bundle is committed or exported as a report. `run-final-checks.py` in the evidence bundle contains the exact commands, SQL reader environment source and strict summary validation; a PHP bootstrap dying with code0 without a test summary is NOT accepted as PASS. Containers are stopped after verification; restarting requires their synthetic DB dependencies too.

Full regression runs in a separate MySQL instance/network because it intentionally mutates disposable fixtures. DDSS request tests use strict full-row digests AFTER authentication. Whole-run raw digests may differ only at users.last_login_at; the runner verifies every changed field, preserves raw digests, and compares an explicitly named academic-content projection excluding that exact nonacademic timestamp. No schema or official academic fact is changed.

## Evidence and threats

Primary raw artifact: external `benchmark-results.json`, identified in [metadata](DDSS_BENCHMARK_METADATA.json). Complete result tables: [experiment report](DDSS_EXPERIMENT_RESULTS.md), [36 paired comparisons](DDSS_BENCHMARK_COMPARISONS.csv), [scaling](DDSS_CALCULATOR_SCALING.csv). Final code SHA, exact commands/exits, raw/logical rebuild evidence and file hashes are exported in final-manifest.json / FINAL_EXECUTION_REPORT.md.

Threats: synthetic regular structure and small seed set; shared single-host timing/order/cache effects; no real labeled embedding/risk-prediction data; incomplete institutional/source approval; absent transition/scheduling/verified-competence history; bounded local optimization; current-ledger and new-request comparisons can have different decision contexts. See [limitations](DDSS_LIMITATIONS.md). No inherited M8 accuracy/provider/empirical claims are reused.
