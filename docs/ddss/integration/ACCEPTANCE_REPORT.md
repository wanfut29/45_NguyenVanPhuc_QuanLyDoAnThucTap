# DDSS A+B integration and acceptance — 2026-10-30

Status: PARTIAL. Recommendation: CONDITIONAL GO for an isolated synthetic local pilot;
NO-GO for production or official institutional decisions until configuration and policy review.

## Source provenance and topology
- Baseline: `3f545f2cbf44e21a325585dda065b5c21ede60bc`.
- Agent A: `64d876c9937419fd9d46fd777bbeb5ab634fc99d`, descendant of baseline.
- Agent B branch `feature/ddss-presentation-b1` was still at baseline, with 13 relevant uncommitted files. There was NO discovered final B commit.
- Audited B handoff captured as `2cc299849ada25919f43c3788aa50cb3a27752e5` using a separate temporary Git index and byte copies with SHA-256 manifests. This is an integration-created snapshot commit, not an invented Agent B final commit.
- Snapshot parent and A/B merge-base both equal baseline. B source files, branch and index were preserved. Its unrelated `.agent/templates/PRE_CODE_CHECKLIST.md` change was not imported.
- Integration branch: `codex/ddss-ab-integration`, isolated worktree. No main merge, push or deployment.

## Canonical execution path
Dean Dashboard -> authenticated PHP endpoint -> DdssEndpoint -> DdssPresentationBridge ->
DdssService -> Domain policies -> SqlSnapshotRepository -> Academic Core (read-only transaction).
No controller/presentation SQL remains in the canonical DDSS path. Retired legacy
reader throws explicitly. Fixture adapter is CLI/test/explicit-flag only and never
selected by Bridge; web fixture flags fail closed. No provider dependency was added.

## Contract compatibility matrix
| Concern | B handoff | Integrated behavior |
|---|---|---|
| Service API | Guessed GetFacultyFunnelMetrics/RunWhatIfSimulation classes | Actual A DdssService/ResultDto v1 |
| Scope | Actor ID accepted but global SELECT counts | Server registry + fresh actor checks + round FK filtering |
| Filters | academic_year/semester without SQL enforcement | Required faculty_id and round_id; authorized contexts selector |
| Missing scope | Global aggregate fallback | 422 invalid request / 403 denial / 503 missing registry |
| Funnel DTO | Custom kpis/funnel arrays, hardcoded durations | Six A gates; denominator/missingness preserved |
| Workload | Topic counts presented as thesis load | A counts, configured quotas/weights; unknown score null |
| Council | Candidate slice and hardcoded official constraints | A bounded feasibility search with reviewed role/COI/capacity policy |
| Skills | Fixed cluster categories and unsupported proficiency | A reviewed taxonomy and SELF_DECLARED set coverage |
| Simulation | Uppercase custom scenario enums | A quota/eligibility/council_structure/redistribution contracts |
| Source/freshness | REAL_TIME label and global counts | Per-snapshot data_class/source_ref/as_of; no temporal-history claim |
| Export | Hash-looking output could suggest chain verification | Aggregate JSON; NOT_PERFORMED/NOT_ASSERTED/NOT_CLAIMED |
| Fixtures | Web env/constant switched Bridge to synthetic adapter | No web fixture route; explicit CLI test-only construction |
| XSS | Dynamic string templates | DOM textContent; malicious source label tested in browser |
| Cross-period UI | Reused prior values | Clear old values on context change; generation guards for late loads |

## Endpoint-to-use-case mapping
| Route | Method | Canonical operation | Principal inputs / gate |
|---|---|---|---|
| /api/dean/ddss_contexts.php | GET | ScopeProvider contexts + service.provenance | Authenticated actor, no client identity |
| /api/dean/ddss_funnel.php | GET | service.funnel | faculty_id, round_id; optional server WarningPolicy |
| /api/dean/ddss_workload.php | GET | service.workload | scope; server WorkloadPolicy or explicit PARTIAL counts |
| /api/dean/ddss_council.php | GET | service.council | scope, registration_ids[]; reviewed CouncilPolicy |
| /api/dean/ddss_skill_gap.php | GET | service.skillGap | scope; ReviewedSkillMap required |
| /api/dean/ddss_simulate.php | POST | service.simulate | JSON + session CSRF; typed hypothetical parameters |
| /api/dean/ddss_export.php | GET | service.funnel, minimized DTO | scoped aggregate JSON; no individual warnings or credentials |

Read roles: dean/admin/secretary. Simulation/export: dean/admin. Actor comes only
from existing authenticated session; server SQL rechecks activity/status/role.
Unknown request keys and malformed IDs are rejected. Error responses contain codes,
not SQL/provider exception text. Private responses use no-store. Export is a report,
not an accreditation certificate or legal signature.

## Private scope/policy configuration
`DDSS_REGISTRY_PATH` points outside webroot to the reviewed JSON scope registry.
JsonScopeProvider now exposes availableContexts and configuration, preserving the
existing ScopeProvider contract. Each grant may have a `policy` object:
- status: APPROVED for independently approved policy; TEST_ONLY permitted only when APP_ENV=test and scope data_class=VERIFIED_SYNTHETIC.
- source_ref: review/version evidence, not generated by the client.
- warning_days; workload={quotas,weights}; council and council_alternative={roles,forbidden_supervisor_roles,max_additional}; skill_map={aliases,topic_requirements,enterprise_requirements}; reviewed_gpa; replacement_candidates.
All are server inputs. Hypothetical parameters never supply GPA evidence, candidate
eligibility, authority or policy approval. A missing workload/SLA policy leaves safe
counts operational with PARTIAL status; missing required scenario/skill/council
policy yields POLICY_REQUIRED. New roles and unverified faculty ownership are not
inferred. Data of unknown/unreviewed origin is excluded at scope admission, never
relabeled institutional. Core academic state and Trust verification remain distinct.

Test registry is synthetic and lives only in private evidence, not Git. No approved
institution registry or official thresholds were created by this task.

## Executed tests
| Suite | Evidence | Final result |
|---|---|---|
| A Core | UNIT / INTEGRATION synthetic | 73/73, exit 0 |
| A repository | Actual MySQL 8.4, SELECT-only ddss_reader | 34/34, exit 0 |
| B original API contract before integration | Original captured test, isolated SQL | 39/39, exit 0 |
| B original UI before integration | Original captured test, HTTP/static | 16/16, exit 0 |
| Integrated API contract | Canonical source, fixture isolation, policy admission | 12/12, exit 0 |
| Integrated UI suite | Retained static/auth tests, DOM-safety assertion updated | 16/16, exit 0 |
| HTTP integration | Real session login, canonical APIs, scoped MySQL | 59/59, exit 0 |
| Playwright Chromium | Real dashboard/auth/API/SQL journeys | 22/22, exit 0 |
| Mandatory application regression | Unchanged run_all.php | 37/37, exit 0 |
| Optional regression | Same runner | PASS 9, FAIL 0, BLOCKED 2, SKIPPED 5 |

The original B tests remain in the source snapshot commit and external source
archive. Their synthetic fixed-value/legacy-reader/fixture-fallback expectations
were intentionally replaced by canonical contract assertions, not counted as 55
current integration passes. No inherited application regression assertion changed.
DDSS suites are run explicitly; they have not been registered in shared run_all.php.

HTTP covers anonymous/wrong-role requests, faculty/period isolation, credential-free
context selection, IDOR, injection, unknown keys, wrong methods, CSRF, malformed/
oversized JSON, all four scenarios, determinism, missing registry/policy, private
cache headers and accurate export. SQL API values match actual scoped fixture rows.

No-mutation evidence hashes sorted full serialized row contents for every table,
not just row counts. Baselines are captured AFTER login to exclude expected auth
last_login_at updates. Both HTTP and browser workflows have matching before/after
digests. Fixture/account preparation and regression mutations occur only in isolated
test databases, never operational Academic Core.

Browser evidence: authenticated Dean login -> context -> funnel -> workload ->
COI recommendation -> skills -> what-if baseline/simulated/delta -> report download;
then period switch and unavailable policy. Core and HTTP data are compared directly.
Viewports 360, 768 and 1366 pass document-overflow checks. Screenshots inspected.
Browser runtime errors: zero. The successful report navigation download produces
one Chromium net::ERR_ABORTED event; preserved in failedRequests and classified
as expected only after the downloaded JSON was validated. One expected 503 for
missing skill policy is retained. No unexpected application transport/HTTP errors.

## Tested failures and remediation
- Initial browser test failed mobile horizontal overflow. Fixed nested main landmark,
  shrinking filter labels and tab flex sizing; final 360/768/1366 checks pass.
- First HTTP test could not read the private registry because its parent directory
  was not traversable by Apache. Fixed test mount permissions; registry itself is
  0600 owned by the application user, all credential/env files remain 0600.
- Docker internal network did not expose loopback HTTP. A separate frontend bridge
  was attached to the test PHP container; DB remains on the isolated internal network.
Earlier failure logs/screenshots are retained. No assertion was weakened to accept
scope leakage, SQL mutations, XSS, missing CSRF or invented policy.

## Security findings and disposition
| Finding | Severity | Disposition |
|---|---|---|
| Global SQL fallback ignored faculty and period | High | Removed from canonical path; cross-scope HTTP tests |
| Fixture flag could select fabricated web data | High | Bridge forbids; adapter CLI/test-only |
| Client DTO contract mismatched actual Core | High | Canonical service + typed DTO serialization |
| Fixed SLA values / unsupported clusters | Medium | Removed; missing states and taxonomy provenance |
| Hash-looking report implied chain assurance | Medium | No hash-to-chain promotion; explicit not verified |
| Cross-period stale UI / mobile overflow | Medium | Cleared cached values, guarded responses, responsive test |

## Blocked / not tested / readiness
- Requires configuration/approval: real faculty membership registry, quotas/weights,
  COI composition/eligibility, SLA thresholds, reviewed GPA/taxonomy/partner sources.
- Unavailable: semantic similarity without reviewed embeddings. No external AI call.
- Not tested in this integration: actual public-chain verification, real institutional
  dataset effectiveness, Safari/iOS, production hardening/deployment or accreditation.
- No ABET/AUN-QA certification, scientific effectiveness or production-ready claim.
- Production-ready: NO. Only a synthetic SQL-backed local pilot is recommended.
- Mainline integration requires a separate reviewed release action; not performed.

## Evidence and reproduction
External evidence directory: /home/wann/Projects/evidence_DDSS_AB_INTEGRATION_20261030.
Contains source-audit.json, original B source snapshot/status/logs, HTTP hashes,
browser screenshots/results, mandatory runner JSON/logs and final source manifest.
Secrets and session cookies are excluded from reports. Private test credentials are
not in Git. Task-created Docker services are stopped at handoff; original demo
services and B working tree remain untouched.

Browser runner: tests/ui/ddss-integration.spec.mjs, uses the existing cached
Playwright/Chromium. Requires explicit synthetic guard, account file and output
path. PHP suites refuse wrong test database/environment. A new testpack DB is
created from the existing verified schema; inherited regression fixture uses
2090-2091 to avoid the broad existing 2026-2027 cleanup. No Core migration.
