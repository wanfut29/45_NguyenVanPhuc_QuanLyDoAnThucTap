# Smart-Thesis verified integration baseline

Task: FINAL-INTEGRATION-VERIFY-01. Status: **PASS** for the bounded integration gate.

Branch: `integration/smart-thesis-final`.
Worktree: `/home/ducph/Projects/Smart-Thesis-final-integration`.
Starting HEAD: `78a0f345857ba840ecffce727d3498b641872888`.
Product source is unchanged from this starting HEAD. The forward fixture/documentation commit is resolved with `git rev-parse smart-thesis-integration-2026-10^{commit}`; no self-referential SHA is embedded here.

## Scope and provenance

Prior consolidation remains accepted: domain commit `9fe7b7dd3a3148ce23e599b78ade13e67b5a2489`, tooling commit `16ec69a2f3fcd59cde1188cfad4f24f3ecdfd641`, documentation checkpoint `78a0f345857ba840ecffce727d3498b641872888`. [COMMIT_LINEAGE.md](COMMIT_LINEAGE.md) retains historical provenance. No inherited patch was reapplied, history rewritten or branch discarded.

This task changes only the H2 test fixture/expectations for current session revocation and authoritative membership, CLI-only synthetic UI setup, existing browser harness and verification documentation/checklist. No application authorization, Gemini provider, BM25, cosine, hybrid scoring, AI03, schema, Trust or historical research runner implementation changed. Main `ui/index-redesign-01` and all 423 initial dirty entries remain preserved. At final review an additional out-of-scope untracked `docs/report/system_audit/` directory was observed; it was not modified by this task. No push or deployment.

Academic Core remains authoritative; AI is advisory; skills are SELF_DECLARED; E-Profile represents finalized facts separately from the personal profile; Trust remains post-fact provenance verification.

## Fresh UI and HTTP verification

Existing Playwright and Chromium from the bundled local Codex runtime were reused. No package installation, new framework or dependency upgrade. The existing browser harness runs against local port 8095 with private synthetic authenticated sessions and actual product pages. Production IdentityBridge authenticates those fixture accounts; the fixture bypasses no application authorization guard. Login-form/reCAPTCHA behavior is outside this authenticated-page scope.

- Browser **20/20 PASS**, skipped 0, page errors 0, console errors 0.
- Dark/Light Mode, saved theme at observed first contentful paint, OS fallback, keyboard toggle and cross-page persistence PASS.
- Responsive widths 360/768/1280/1366 in both themes PASS.
- E-Profile Owner/Internal/Public/Print PASS; A4/light print and no controls verified. Local proof is labelled untrusted-root; mutated proof rejected. No fake public blockchain success.
- Browser made 11 requests for existing CDN UI assets; no Gemini, OmniRoute or RPC request.
- H2 HTTP **84/84 PASS**. Unbound sessions are revoked (login-only redirect/401/403); matching account/company IDs or emails confer no authority. New positive fixtures bind deliberately noncoincident IDs through the production authoritative membership service. Owner evaluation/profile succeeds, cross-resource access is explicitly 403, and client IDs do not override identity. Private cross-enterprise disclosure 0. Historical fail-closed mapping evidence is not rewritten.
- AI HTTP deterministic **17/17 PASS**, external provider requests 0; evidence class `HTTP_SQL_SYNTHETIC_TEST_DOUBLE`, not REAL_REMOTE_MODEL. AI02/UI/API and AI03 routes, authorized scope, score/explanation provenance, explicit failure/fallback, CSRF and no academic side effects remain asserted.

AI fixture isolation: the approved synthetic UI topic 9801 adds a legitimate third candidate to the AI fixture's two-topic universe. It was temporarily made pending only in the disposable DB during the unchanged AI harness and restored in finally. All original count/scope assertions remain. First failed runs and final passes are retained separately.

## Gemini runtime baseline (accepted historical state)

These values are supplied/accepted earlier runtime evidence, **not remote calls rerun by this task**:

| Item | Status |
|---|---|
| Real Gemini smoke | PASS |
| Real semantic integration | PASS |
| Real hybrid | NOT_VERIFIED due rate limit |
| Compatible product vectors | 994/2340; remaining 1346 |
| Quota blocker | GEMINI_RATE_LIMIT |
| Research effectiveness | NOT_MEASURED |

Gemini Embedding remains the only active product AI provider. Local deterministic route verification does not establish provider availability, full vector completion or comparative research effectiveness. Quota does not block this integration tag.

## Fresh schema and generator compatibility

Verified empty disposable MySQL DB `ai_up_sec01_fixture`: import the existing pre-capability 53-table/57-FK DDL, apply exactly four current approved migrations, validate inventory and run application DB read-only smoke. Result **PASS**, **56 tables / 69 foreign keys**, migration count **4** (enterprise memberships, internship authority, academic credentials, academic assessment records). No shared/production database or schema source changed. The previously accepted up/down/up replay remains separate historical evidence.

Base DDL SHA256: `076a37b1d6a1284a4b04e6cb7dbd757757648e9e346d46d5ebff42958a8338ab`. Migration hashes and metadata are recorded outside Git.

Current actual schema targeted by existing generators: generic smoke scale 0.01 repeatable; OPERATIONAL_FACULTY generated twice in memory, repeatable, **703/703 validation checks PASS**, all 56 tables represented, no unknown columns, DB rows written 0. The operational generator retains its fixed faculty scale internally; no huge DB rebuild was performed. The new assessment table was explicitly Tier C/empty in an ephemeral profile override because assigned human forms/approvals must not be fabricated. Actual assessment workflow is SQL/HTTP-tested separately. This is compatibility evidence, not full dataset certification. Previous offline QA **108/108 PASS** is accepted unchanged.

## Fresh domain and Trust checks

- Enterprise/internship/credential domain **67/67 PASS**: authoritative binding, authorized assignment, enterprise evaluation, academic finalization, credential build/confirm/issue/activate, public minimal projection and typed internship commitment.
- Regulation assessment SQL **112/112 PASS**, HTTP **56/56 PASS**.
- Public credential HTTP **2/2 PASS**: active synthetic credential 200 with minimal projection, invalid token 404, private disclosure 0.
- TR03 local Merkle **12/12 PASS**: valid proof, mutated-proof rejection, deterministic root and no PII commitment.
- TR04 preflight **6/6 UNIT_ONLY**. Real Sepolia TR04 **NOT_RUN**; no funded transaction or remote RPC verification is asserted.

## Canonical regression and optional classification

Fresh canonical runner: mandatory **37/37 PASS**, failed/blocked/skipped 0, actual exit 0. Optional: **11 PASS / 3 FAIL / 2 BLOCKED / 0 SKIPPED**, total 16. No blocked or skipped case is counted as PASS.

| Suite | Status | Classification and reason | Release blocking |
|---|---|---|---|
| test_m82_intelligence_boundaries.php | FAIL | STALE_TEST_EXPECTATION: historical mock/provider constructor violates current frozen Gemini contract | NO |
| test_m84_recommendation_constraints.php | FAIL | STALE_TEST_EXPECTATION: legacy Gemini mock constructor rejected before checks | NO |
| test_m84_empirical.php | FAIL | STALE_TEST_EXPECTATION: same historical constructor; research effectiveness also remains unmeasured | NO |
| test_m8_qdrant_e2.php | BLOCKED | EXTERNAL_PREREQUISITE: required research-runtime loopback Qdrant absent | NO |
| test_m82_qdrant_integration.php | BLOCKED | EXTERNAL_PREREQUISITE: same isolated runtime dependency | NO |

Each non-PASS suite was freshly rerun. Product behavior was not changed to satisfy obsolete mocks or introduce research Qdrant as Academic Core infrastructure. No unresolved product-breaking defect found within this targeted verification.

## Readiness and checkpoint

- **INTEGRATION_READY = YES**: required UI/H2/AI/migration/domain/mandatory gates passed.
- **DEMO_READY = NO** for the complete operational faculty manual demo: historical 8093/R3.1 data/accounts have not been restored or verified. Synthetic authenticated engineering UI demonstration at 8095 passed; it is not a full manual demo handoff.
- **RESEARCH_READY = PARTIAL**: corpus incomplete, real hybrid unverified, comparative effectiveness NOT_MEASURED.
- **PRODUCTION_READY = NO**: integration verification is not production/security/provider/chain certification.

Annotated local checkpoint: `smart-thesis-integration-2026-10`, created only after the bounded commit leaves a clean integration worktree and the gate checks pass. Never pushed by this task. Remaining integration release blocker: **NONE**. Full faculty demo restoration, Gemini quota/corpus completion and real-chain/research prerequisites remain separate limitations.

Evidence: `/home/ducph/Projects/evidence_FINAL_INTEGRATION_VERIFY_01` contains fresh logs, first failures, UI screenshots/print, migration/tool hashes, deterministic dataset compatibility, HTTP/optional summaries and final Git preservation evidence. Private credentials/sessions remain outside Git. Prior evidence remains `/home/ducph/Projects/evidence_GIT_CONSOLIDATION_01` at its original source lineage.
