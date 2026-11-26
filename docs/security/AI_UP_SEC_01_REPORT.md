# AI-UP-SEC-01 — Authorization, privacy and external-processing hardening

Status: READY_FOR_SEC_F1 — bounded implementation; independent certification pending.
Date: 2026-10-06 (Asia/Saigon).
Parent: 5a324fec19eb9d66ea9f4265f7aa201cca4e0fc0.
Branch: security/ai-up-sec-01; worktree /home/ducph/Projects/Smart-Thesis-ai-up-sec-01.

## Pre-code checklist

1. AGENTS and manifest version1.0.0 read.
2. All seven mandatory core skills loaded: repository-safety, source-of-truth, business-invariants, clean-architecture, security-privacy, testing-evidence, execution-reporting.
3. Domain academic-intelligence/academic-core and engineering php-backend/database-schema/qa-regression/ai-ml loaded. The operator's SEC-only, zero-inference and safe-subset instructions override legacy provider/full-runner skill examples.
4. Parent exact, clean task worktree, dedicated requested branch. Base0b is ancestor; parent modifies only nine G0 docs. Main checkout and all unrelated worktrees preserved.
5. Current caller/service/SQL guards reproduced. Canonical digest eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586 recomputed; no live/shared DB touched. Existing schema lacks enterprise user FK/approved processing grant. No invented fields.
6. EXPECTED_WRITABLE_PATHS is exactly SEC source/new-helper/test allowlist from G0 G1_PLAN. Documentation paths are the four explicitly required by SEC prompt section56. Source expansion prohibited. All protected baseline files hashed before editing.
7. Academic Core remains authoritative; AI advisory; Trust post-fact; personal/electronic profile untouched; self-declared skills not promoted. No scoring/label/SubmitOutline-fail remediation, model contract change, Gemini activation or vector migration.
8. Plan: central deny/pending processing boundary and minimum projection; server-session/resource scope; fail-closed B2B when identity/share absent; topic/cache/feedback guards; disable unapproved batch/default modular dispatch; nested benchmark HTTP isolation. Surgical source edits only after this recorded checklist.
9. Verify: exact new SEC test, mandatory IDOR/B2B/external/payload matrices, SQL-backed disposable MySQL and owned test HTTP runtime; spies and network isolation, zero external AI; source lint, safe existing regression subset, protected before/after hashes, exact-path commit. No NOT_RUN=PASS.

CODE_ALLOWED = YES for bounded SEC allowlist only. SCHEMA_CHANGE = FORBIDDEN.

## Reproduction before source mutation

SEC-R1 CONFIRMED: resource IDs accepted without complete row checks in talent/invites/feedback; roles alone are insufficient.
SEC-R2 CONFIRMED: enterprises has no account FK; enterprise UI assumes currentUser equals enterprise PK.
SEC-R3 CONFIRMED: service talent lookup by topic ID only; controller update/getApplicants/processApplication lack bound owner at method boundary.
SEC-R4 CONFIRMED: active student plus vector is the entire talent predicate, no sharing grant.
SEC-R5 CONFIRMED: alternate enterprise topic/application/candidate IDs can reach those incomplete guards.
SEC-R6 CONFIRMED: no approved external-processing authority found; provider selection is not consent.
SEC-R7 CONFIRMED: regex partial projections and raw maintenance text;14 unminimized potential flows.
SEC-R8 CONFIRMED: legacy query embedding precedes candidate SQL, while new AI02 scopes before BM25; cache hits miss current approval/open/deletion guards.

Source anchors are preserved in the exact parent G0 artifacts. SQL-01 supplies the non-vacuous parent negative control; all mandatory SQL/HTTP checks below now passed.

## Scope limits and stops

Do not modify SubmitOutline, Domain authority, global Identity/CSRF, schema, Trust, AUTHZ governance, E5/research/runner/DATA-R, model/prefix/dimension, scoring or broad UI claims. Missing enterprise binding/sharing => safe feature denial, not an invented relation. Missing external grant => no dispatch. Future domain decisions remain reported. Stop on unplanned source path, business contradiction, mandatory test DB unavailable, real provider call, or protected changes.

## Implemented boundaries

- `AiProductDisclosureScope` obtains identity through the existing server session/Identity bridge and rechecks current canonical users rows. Requests cannot grant actor ID, role, enterprise identity or processing authority. Student self-scope and positive resource IDs precede reads; topic guards check approval, status, deletion and current lecturer activity. Revoked actors/roles are rejected on reuse.
- The canonical enterprises schema has no account binding. Enterprise pages/API, all enterprise-facing controller methods and Talent Hunter deny before topic/candidate SQL, scoring or mutation. Matching enterprise PK and account ID in the fixture deliberately does not confer authority. This temporarily disables enterprise features, including otherwise legitimate own-tenant requests; it does not establish an account-enterprise relation. Human academic auditTopic authority is unchanged.
- The lecturer global candidate/invite entry point fails closed because no approved candidate visibility relation was found. No global active-student directory is exposed. Existing CSRF remains mandatory for touched POST routes.
- Student feedback binds to the server actor and a currently visible topic, validates IDs/response values and uses canonical ai_feedbacks.prompt_text. Cache reads project necessary response fields and reauthorize each topic against current rows; stale cached approval is not permission.
- AIMatchMaker establishes actor scope and retrieves the authorized candidate universe before its previous embedding block. Candidate deletion/activity filters were added. Its formulas, weights, cosine calculation and labels are unchanged.
- `AiExternalProcessingPolicy` is application-owned, independent of request/environment self-grants. Legacy facade inference methods and modular IntelligenceBridge dispatch require an allowed capability before payload/provider work. Administrative/batch/save callers and standalone benchmarks have early gates. No approved capability exists: 0 allowed, 3 denied, 10 pending. Pending is reported as EXTERNAL_PROCESSING_NOT_AUTHORIZED; denied as AI_CAPABILITY_UNAVAILABLE_BY_POLICY.
- `AiPayloadProjection` selects bounded query/topic/self-declared skill drafts after scope checks, then applies existing local redaction. Drafts contain no processing grant. SELF_DECLARED and FREE_TEXT_NOT_PROVEN_ANONYMOUS metadata prevent promotion to official facts or claims of complete anonymization. All real outbound use remains blocked.
- Nested tests paths are forbidden through Apache .htaccess case-insensitively. CLI benchmark/batch policy-unavailable exits are 77, never evidence of an executed successful AI capability. No live benchmark was run.

## Verification and evidence

DB_OWNER = TEST_DISPOSABLE. Canonical 53-table DDL was imported into ai_up_sec01_fixture in the owned MySQL 8.4 test container. Owned Apache runs the candidate source snapshot read-only and existing vendor dependencies read-only. Both containers use Docker network none and publish no ports. HTTP requests are localhost inside the owned container; shared application DB/services were never used.

Mandatory test: `src/tests/test_ai_up_sec01.php`, 78/78 PASS, exit 0. IDOR 10/10; B2B 10/10; external processing 14/14; payload 6/6; SQL 10/10; HTTP 26/26; provider port 2/2. Unauthorized provider port invocations = 0. Gemini/OmniRoute/E5/other AI requests = 0. Zero-inference evidence combines source gates, throwing recording ports and network isolation; it does not rely solely on a printed counter.

SQL-01 loads exact-parent AITalentHunterService with only its class renamed for coexistence. On synthetic cross-enterprise topic 2002 the parent returns candidate records; the repaired service denies before query. Current source was not weakened. Positive visible-topic, feedback-insert and populated-cache controls accompany negative tests. B2B own-tenant cases pass by expected fail-closed denial, not by positive activation.

Safe existing aggregate: 76/76 PASS — authorized retrieval 20/20, privacy 7/7, P0 security 20/20, P1 security 24/24, canonical VC 5/5. P0/P1 include static/simulated checks and are not substitutes for the 26 actual HTTP and 10 SQL SEC checks. Privacy test exit status alone is insufficient; PASS/FAIL markers were also counted.

First SEC attempt had six failures from the synthetic session fixture using the legacy CSRF slot instead of the existing SharedCsrfManager `_csrf` map. Only the fixture was corrected; server CSRF and assertions were not weakened. Initial P1/canonical runs correctly failed closed with missing synthetic local crypto/HMAC settings. Reruns use task-only fake SECRET_SALT/TRUST_PSEUDONYM_KEY, never real credentials. All first-failure logs remain retained.

After a context continuation the original owned test containers were absent. Four attempted regressions returned “No such container”; those are NOT_RUN, not PASS. The same isolated runtime was recreated, canonical DDL reimported and SEC rerun successfully before safe regressions. Final whitespace-only corrections on added source lines were followed by another complete 78-case SEC run.

Broad run_all, live provider provenance/outage suites, Gemini benchmarks, E5/runner/Qdrant and network TSA tests were excluded under the explicit zero-inference/safe-subset mandate. Existing MC1 HTTP suite was not executed; its academic fixture/setup is outside the selected subset. No NOT_RUN result is counted as PASS.

Raw local evidence: /tmp/ai-up-sec-01-evidence/{preflight.json,initial_hashes.json,negative_control_metadata.json,attempt1_sec_test_*,final_sec_results.json,final_sec.stdout.log,regression_final_results.json,tested_source_manifest.json,verification_precommit.json,final_verification.json}. Temporary fixture password is outside Git and never included in reports. Source snapshot hash matches every candidate src file excluding separately mounted vendor.

## Reproduction for the independent certifier

Use only a new TEST_DISPOSABLE MySQL database named ai_up_sec01_fixture, canonical DDL and a dedicated network-none Apache/PHP runtime with the candidate source read-only, existing compatible vendor dependencies read-only, a shared owned Unix socket, AllowOverride All, and a writable private session directory. Set task-only DB credentials, AI_SEC_DB_OWNER=TEST_DISPOSABLE and a synthetic provider key. Do not mount any shared DB or real credential environment.

Create /tmp/sec-parent-talent.php from `git show 5a324fec19eb9d66ea9f4265f7aa201cca4e0fc0:src/services/AITalentHunterService.php`, replacing only `class AITalentHunterService` with `class SecParentTalentHunterService`. Pass AI_SEC_PARENT_TALENT_PATH to the CLI harness. Run SEC as the HTTP runtime user so its synthetic authenticated sessions are readable by Apache. The harness rejects other DB names/ownership and seeds only the disposable DB. Run the five documented safe suites with synthetic local crypto keys. Preserve exit statuses and explicit per-case failures. Do not run a live benchmark to prove policy denial.

## Protected-area audit

All 1508 parent tracked files had initial SHA-256 hashes. Only 24 allowlisted existing source files changed; the other 1484 match byte-for-byte. Three allowlisted helpers, one test and the four explicitly required security docs are new. Canonical schema/digest, Trust, AUTHZ-1/governance, tools/experiments, research/DATA-R and model/provenance configuration remain unchanged. Main checkout status bytes are unchanged. 27 PHP files lint successfully; diff whitespace check is clean. Modified scoring services were reviewed: added gates/candidate predicates or moved unchanged blocks only; no formulas, BM25 parameters, AI03 weights, alpha, cosine interpretation or label remediation.

## Remaining decisions and readiness limits

B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION: no authoritative account-enterprise relation is represented by current canonical source. Candidate visibility needs an explicit authorized relation; active status is insufficient. Future schema/domain decisions for durable binding and revocable consent/history are reported, not implemented.

EXTERNAL_PROCESSING_POLICY_REQUIRES_OPERATOR_DECISION: authority for intended Gemini embedding use cases remains NOT_ESTABLISHED. View permission, an admin role, existing Gemini configuration or a draft projection cannot grant external processing. Free text may still contain undiscovered personal facts; no anonymity assurance is made.

SEC implementation COMPLETE; READY_FOR_SEC_F1 only. Academic Core AUTHORITATIVE; AI ADVISORY; Trust POST-FACT. Authority NONE. Production Ready NO. AI-UP-EMB-01 NOT_READY. Next AI-UP-SEC-F1; then AI-UP-FAIL-01, AI-UP-LABEL-01, G1-F1, typed Gemini provider remediation, vector isolation/provenance and approved processing authority. SubmitOutline inherited AI-failure coupling and misleading inherited score/UI labels remain for those separate lanes. STOP.
