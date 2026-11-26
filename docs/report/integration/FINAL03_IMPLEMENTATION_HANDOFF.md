---
verdict: BLOCKED
blockers_open: 2
tests_total: 6
tests_passed: 6
oracle_disagreements: 0
db_checksum_unchanged: true
worktree_clean: false
determinism_identical: false
scope_violations: 0
mock_used_for_target: false
authority_sha: NONE
implementation_sha: NONE
---
# FINAL03 DOC-PERIOD runtime handoff

TASK: ST-CAN-FINAL03-DOC-PERIOD-RUNTIME-03
ROLE: impl
STATUS: DOC_PERIOD_RUNTIME_VERIFIED_AWAITING_COMMIT_APPROVAL
Function-ID: DOC-PERIOD.
Frontmatter BLOCKED means commit approval and independent certification are absent, not a failing final runtime gate. Counts6/6 refer to overlapping gate groups below, not unique assertions. Byte-identical determinism across different fixture campaigns was not assessed (frontmatter false).

## Identity and permission
Worktree: /home/ducph/Projects/Smart-Thesis-final03-candidate-integration-01
Branch: codex/final03-candidate-integration-01
BASE_HEAD / RESULT_HEAD: 64aab6366da369be1cd5fe46fbe1ecf8dfaf6c4d
HEAD tree: 04db81478933e9d8c4875e892409076e1c2b5109
Implementation commit/tree: NONE; HEAD/tree do not include unstaged source/reports.
Source candidate: e66063afdd1a47e7cabab98f39028e6562cf2a86, tree4a62740a51d11131795188542c868bae341d0c8f.
Fixture source: 7e94b4ef3902e92bac8dd45f98ca2dbb0a3423d3.
Operator approved the new sandbox/dependency/test/evidence proposal, then separately approved the exact relay (oki). No commit/staging/merge/push/deploy permission.

Three source/test/fixture files unchanged in RUNTIME-03:
- src/services/DocumentGeneratorService.php: SHA256 a038aec169547df0f13b3fcba6782d135856f64cc7fdf5772c4ecb9bdd9239d3.
- src/tests/test_introduction_letter_period.php: SHA256 be5f3b358ada8d52fa2cb6ed6bcc85622352edbd67741afff68a517ba5fab3c7.
- src/tests/fixtures/unified_grading_test_fixture.php: SHA256 76f25a0cbe9d56350e7ea7658d3e65782b7bf14d5e6a251174656c83d6a427c7.
All runtime baseline/overlay files match the current worktree product source. Only the two approved report contents were updated in this task. Original tests/oracles, schema, lockfiles, Grading/Submission/AI/Trust/research source unchanged. Existing pre-code approval/checklist remains applicable; no product implementation was repeated.

## Actual product flow
student/internship-letter.php -> api/download-letter.php -> DocumentGeneratorService::generateIntroductionLetter -> introduction_letters + enterprise_internships -> actual PDF.
Student/enterprise/exclusive-link scope, eligible status and valid ordered dates determine the period. Missing/unrelated/revoked/suspended/ambiguous links display the existing unavailable text. Issuance/signer/QR policy unchanged.
Strict DATE and existing chk_ei_period reject invalid calendar/reversed dates before persistence; constraints were not disabled. Synthetic preconditions are not evidence of an official school approval workflow.
Academic Core authoritative, AI advisory, Trust post-fact and Personal Profile/E-Profile separation are preserved.

## Authorized new environment and dependencies
Evidence: /home/ducph/Projects/evidence_ST_CAN_FINAL03_DOC_PERIOD_RUNTIME_03
Internal network: st-final03-doc-period-runtime-03, only two new containers.
MySQL container/volume: stfinal03doc-mysql; hostname/aliases st04f-mysql, st04f-db scoped to this network.
DB: st_cert_grading_20261015_final03doc; DB port not published.
HTTP: stfinal03doc-http; immutable source /var/www/html and /runtime.
Native HostConfig.PortBindings requested127.0.0.1:18062, but NetworkSettings.Ports remained80/tcp:null. Separately approved HOST_TCP_RELAY supplied127.0.0.1:18062 -> exact HTTP container192.168.128.3:80. This did not repair Docker-native publication.
Fresh private DB credentials and crypto salt outside Git; no historical DB/credential import. Compatibility accounts are newly generated sandbox rows/hashes using frozen suites' source-defined synthetic inputs.
RECAPTCHA_MODE=isolated applies only to APP_ENV=test. Real Google reCAPTCHA is not verified.

Cached images:
mysql:8.4 sha256:3466ba4a4828aa8d46fb7c3bc16b67b781c98413cf4ea0fac6feaa6e881faa26
smart-thesis-php sha256:06d42b70f8dba10cd88aa2b75f0bfc69c39df93c48ba4aef4b3f1d227805a09d
Vendor source: /home/ducph/Projects/Smart-Thesis-document-qr-fix-02/src/vendor.
All44 package versions/source/dist references match unchanged composer.lock. Dompdf3.1.5, PdfParser2.12.5, BaconQrCode3.1.1, enum1.0.7. No installs, downloads, image pulls or package changes. Original cache unchanged; private copy generated only three Dompdf font JSON caches, no PHP code changes.
Identity: raw/DEPENDENCY_PROVENANCE.json, RUNTIME_PHP_VERSION.stdout, FINAL_HTTP_IDENTITY.json.

## Current measured gate results
| Gate | Result | Evidence |
|---|---|---|
| G1 original MySQL/PDF test |42/42, exit0|TARGET02/original-period.stdout|
| G2 actual host HTTP/UI/ownership |123/123, exit0|TARGET02/http-results.json; includes G3/G4 assertions|
| G3 actual PDF extraction/render |bounded PASS|actual HTTP PDFs, Poppler text/raster; three first pages visually reviewed, dates/unavailable line legible, no date-induced clipping|
| G4 document lifecycle |bounded PASS|TARGET02 issued/pending/canceled/public references, foreign/guest/client-ID denial, missing/wrong/revoked/suspended links and PII/chain-negative checks|
| G5 original mandatory registry |37/37 PASSED; no final FAIL/BLOCK/SKIP|REGRESSION03 suite-results.json; original RunnerIntegrity|
| G6 DB/source preservation |PASS|57-table data/schema restores, immutable source and owned-resource cleanup|

Do not sum overlapping groups/assertions. Registry suites mix unit/mock/static/SQL/HTTP;37 suites are not37 independent live workflows.
Original QR suite observed79/79 exit0 in REGRESSION01/02; those parent campaigns failed elsewhere, so these are raw observations, not independently accepted E2 campaign claims. No independent QR decode.
16 optional suites NOT_RUN. No EXP-AI-01, historical E5 runner, provider inference or blockchain transaction executed.

## Failed campaigns retained
- TARGET01: original42/42, HTTP69/99; sandbox omitted isolated reCAPTCHA mode, so login failed closed. Restored DB/schema. Default verifier REJECTED exit1 (campaign exit1 and missing rasters).
- TARGET02: corrected private test mode, same predicates/new output namespace; original42/42, hostHTTP123/123; verifier exit0 --allow-dirty.
- REGRESSION01:33/37; QR79/79. Missing fresh salt/root metadata/Compose evidence; fixture semester SYNTHETIC invalid for existing domain. Verifier exit1.
- REGRESSION02:36/37; QR79/79. HK1 shared fixture collided with frozen registration cleanup and caused FK1451. Verifier exit1.
- REGRESSION03:37/37; shared fixture uses valid HK2 outside frozen cleanup key; QR not rerun. Verifier exit0 --allow-dirty.
Every campaign has separate commands/raw exits/backup/reset/restore/checksums. No product/oracle/assertion edited; no failed manifest rewritten. Existing Compose renderer ran config-only; no baseline/E5 service started.
Final submission suite retained symlink/unlink warnings because its fixture directory was absent. Original classifier PASSED, but that specific symlink-fixture branch is not proven by this run; no out-of-scope repair.
Historical05I CERT_FAIL_TECHNICAL,05J UNCERTIFIED_CAUSALITY_UNRESOLVED, RECOVERY2 and QR exclusions unchanged.

## Evidence
Accepted original-tool manifests (paths below relative to evidence root):
- EV-FINAL03-DOC-PERIOD-TARGET02, E2: manifests/TARGET02/manifest.json; maker0, verifier0.
- EV-FINAL03-DOC-PERIOD-REGRESSION03, E2: manifests/REGRESSION03/manifest.json; maker0, verifier0.
- EV-FINAL03-DOC-PERIOD-PRESERVATION, E1: manifests/PRESERVATION/manifest.json; maker0, verifier0.
Explicit --allow-dirty preserves worktree_clean=false. git_sha64aab636 alone is NOT the tested source identity; input working-tree/runtime hashes bind the uncommitted overlay. This is pre-commit implementation evidence.
Failed TARGET01/REGRESSION01/REGRESSION02 remain rejected by default verification. raw/VERIFIER_RECONCILIATION.json records actual results; no --allow-nonzero was used to obtain a passing campaign.
Raw commands/exits: raw/TARGET02/commands.json and raw/REGRESSION03/commands.json; separate stdout/stderr. Oracle/source hashes: raw/SOURCE_HASHES_BEFORE.json and manifest inputs.
Visual review: raw/PDF_VISUAL_REVIEW.json. Legacy template signer/PKI claims are not certified.
Report hashes can additionally be bound by a final handoff seal after this file is complete; inspect actual seal outputs.

## Preservation and cleanup
Original db_guard0 before first client connection and after relay; host HTTP/CLI same DB/hostname/port and service hash.
Existing pinned test-artifacts/smart-thesis-testpack-01/database/schema.sql imported into only the new DB. Actual57 tables. Every campaign restored data checksum and raw schema exactly at registered boundaries; whole campaigns do write synthetic data.
All1848 runtime baseline/overlay files unchanged and equal worktree counterparts; only separate vendor font JSON caches generated.
Relay PID/cmdline and exact two container IDs verified, relay SIGTERM and host18062 closed. Task-owned HTTP/MySQL containers stopped; volume/network/evidence retained. No unrelated resource stopped.
Main/canonical/source-candidate and refs/worktree registry match before/after. Source/test/index unchanged; only two reports updated. See raw/FINAL_SOURCE_PRESERVATION.json, raw/CLEANUP.json and BEFORE_RUNTIME report copies.

## Scoped commit request and remaining gates
Eligible to request one commit of exactly:
1. src/services/DocumentGeneratorService.php
2. src/tests/test_introduction_letter_period.php
3. src/tests/fixtures/unified_grading_test_fixture.php
4. docs/report/integration/FINAL03_IMPLEMENTATION_HANDOFF.md
5. docs/report/integration/FINAL_FUNCTIONAL_SCOPE_MATRIX.csv

No staging/commit performed; commit_scope_check.sh NOT_RUN because permission absent. A future exact committed source needs separately authorized independent certification and merge approval. Matrix remains IMPLEMENTED_NOT_INTEGRATED relative to canonical; only DOC-PERIOD updated.
Other authority18/BM2.5, Profile/E-Profile and QR decode gates remain outside this task.

PRODUCT_TEST_PASS=YES (bounded current gates)
EVIDENCE_MANIFEST_VALID=YES (accepted campaigns only)
ENVIRONMENT_PRESERVED=YES (registered DB/source boundaries; private font caches disclosed)
INDEPENDENT_CERTIFIED=NO
DEMO_READY=NOT_CERTIFIED
FINAL_FUNCTIONALLY_COMPLETE=NO
MERGE_AUTHORIZED=NO
OFFICIAL_GRADING_ENABLED=NO (no activation authorized; no global grading-runtime claim)
PRODUCTION_READY=NO

## Final unstaged status
```
 M src/services/DocumentGeneratorService.php
?? docs/report/integration/FINAL03_IMPLEMENTATION_HANDOFF.md
?? docs/report/integration/FINAL_FUNCTIONAL_SCOPE_MATRIX.csv
?? src/tests/fixtures/unified_grading_test_fixture.php
?? src/tests/test_introduction_letter_period.php
```
