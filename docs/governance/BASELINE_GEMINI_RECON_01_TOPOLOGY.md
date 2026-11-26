# BASELINE-GEMINI-RECON-01 — Commit topology

Spine: `a91841ba180017f0927abfb49a6333adcdda3d20`. UI source: `58dce6c6081ba545cfe74ca3e5b8e4c5d6cb4c16`. Merge-base: `8baf8a766ad75b824a6de57d2caf80bf9f93e75d`.

Neither head contains the other. Dedicated branch `integration/gemini-baseline-recon-01`, worktree `/home/ducph/Projects/Smart-Thesis-gemini-baseline-recon-01`. Main checkout dirty work is excluded.

## Candidate-only commits (16)

- `a91841ba180017f0927abfb49a6333adcdda3d20 fix(research): correct precision at cutoff evaluation`
- `22cff3588cd1b6216e5ef28158a30b0683693db4 fix(research): enforce AUTHZ-1 runner authorization snapshots`
- `9597814e86d1151084eeb131874409eaa6c7b805 fix(platform): resolve inherited baseline architecture and runtime gates`
- `fad35409f87d96c4098903fd1a0545f21cc49b37 feat(platform): integrate frozen trust certified ai and research runner`
- `8415292e1dfe6f31888a99d22e3b3acd33b251c4 fix(trust): namespace TR02I advisory locks by database`
- `12c7a7f80c32200199411dc008eff0e58bfaa59f TR02I-H1: Remediate concurrency via DB advisory locks`
- `a1e70ba5acceff187e374fda7fc71e0de85b3279 feat(trust): TR02I application integration of frozen Foundation`
- `013232196a6d320aecc62ec94d71ac80e7169ad8 Merge commit '6788e4350c26991d2fae67b5e2729cdea158fa96' into agent/tr02i-integration`
- `6788e4350c26991d2fae67b5e2729cdea158fa96 fix(trust): bind RFC3161 target version and externalize timestamp evidence`
- `1177899eea2960286db55e8d5403260c7b76198c feat(trust): verify RFC3161 timestamp evidence for signed credentials`
- `5875878e45e7a0f85b32b47409a7c97a05d34e14 docs(trust): record TR01C conformance evidence`
- `535159f8cc2e194a02918473aa023f694ccf8054 fix(trust): make RFC8785 canonicalization conformant`
- `e9f00076cccb1aa9739e9ef8356aa6484b4fe4d9 fix(db-safety): guard destructive database entry points`
- `3cc3f7748a18ec22e1782e18e6666f0692b3b9a6 fix(db-safety): close destructive test guard gaps`
- `62fced8d33eb0e2b7507bf7ea69f08ef3da3adc1 DB-SAFETY-G1: Implement Central DB Destructive Guard and test configs`
- `ed17744cfc7ba922fd9f9a7a6303dc4c9768db8a feat(trust): add credential signing foundation`

## UI-only commits (9)

- `51ef89e4dd2b4cb401c87df8e2cba6c726f58bdf docs(governance): freeze certified TR02I integration authority`
- `dc66b32d03073d5f6bbba6f48d93e251c655a0d8 docs(research): DATA-R0 research dataset readiness report`
- `cc16fe7a568cc4ab4c44a777017a1692c7cadb9f docs(research): define minimum topic-data permission gate`
- `8825d393a82402493e74c93c1b71a0948b7eb2f1 docs(research): prepare DATA-R1 corpus and query protocol`
- `df768c9e93fe3ecbeabd8c49d8bf23789fad04da docs(planning): initialize EXP_READY core functional gap matrix and status dashboard`
- `3e7a4fd509793a2cd8cb2c7aedb8f2e5020e1a12 feat(intelligence): implement real local semantic embedding adapter`
- `2197c84fb401d18bbbb88603c4a4846719772ce7 feat(research): add reproducible retrieval experiment runner`
- `721b4794d9948a9db5e070967a36e8317c4d928a feat(ui): redesign Smart-Thesis landing page`
- `58dce6c6081ba545cfe74ca3e5b8e4c5d6cb4c16 docs(ui): clarify landing-page visual QA evidence`

Commit patches, not messages alone, were inspected; exact patches are retained in external `ui_commits.patch`, `ui_unique.patch`, `heads.patch`.

## Definitions and complete head-to-head path inventory

161 differing paths. AI/runner scope includes Intelligence code, embedding runtime, experiment tools and admitted runner fixtures: 35 paths (the earlier approximate 19 excludes 15 fixture files and the Compose renderer). Protected set is deliberately stronger than the minimum: all 1,484 inherited tracked files except the explicitly approved `src/index.php` presentation port. 153 differing paths are protected under this definition. New UI-only planning/docs and the legacy Python loader have no spine blob. All protected bytes remain from the spine. Head-to-head differences include spine-only engineering additions; they are not all UI changes.

| Path | Protected inherited file | AI/runner related | Disposition |
|---|---|---|---|
| `.agent/templates/PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `.env.test.example` | YES | NO | KEEP_SPINE / do not import UI version |
| `FROZEN_TR02_FILES.txt` | YES | NO | KEEP_SPINE / do not import UI version |
| `docker-compose.baseline.yml` | YES | NO | KEEP_SPINE / do not import UI version |
| `docker-compose.yml` | YES | NO | KEEP_SPINE / do not import UI version |
| `docker/embedding/.dockerignore` | YES | YES | KEEP_SPINE / do not import UI version |
| `docker/embedding/Dockerfile` | YES | YES | KEEP_SPINE / do not import UI version |
| `docker/embedding/app.py` | YES | YES | KEEP_SPINE / do not import UI version |
| `docker/embedding/download_model.py` | YES | YES | KEEP_SPINE / do not import UI version |
| `docker/embedding/requirements.txt` | YES | YES | KEEP_SPINE / do not import UI version |
| `docs/planning/AI01F2_PROVIDER_PROVENANCE_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI01H_PROVIDER_PROVENANCE_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI02F2_AUTHORIZED_RETRIEVAL_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI02F_AUTHORIZED_RETRIEVAL_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI02H_AUTHORIZED_RETRIEVAL_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI03F2_RECOMMENDATION_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI03F_RECOMMENDATION_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI03H_RECOMMENDATION_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_EMB_01F2_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_EMB_01F_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_EMB_01H_PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_EMB_01H_PROVENANCE_HARDENING.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_EMB_01_REAL_LOCAL_EMBEDDING.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_FLOW_01_FINAL_CERTIFICATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_FLOW_01_FINAL_CERTIFICATION_R2.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_FLOW_01_FINAL_REGRESSION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_FLOW_01_TEST_RUNTIME_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/AI_G0_CURRENT_BASELINE.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/BASELINE_INHERITED_H1.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/BASELINE_INHERITED_H1_PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/BASELINE_INTEGRATE_01.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/BASELINE_INTEGRATE_01_PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/EXP_READY_FUNCTION_GAP_MATRIX.md` | NO | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/EXP_READY_STATUS.md` | NO | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR01C_PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR01C_RFC8785_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR01_CREDENTIAL_FOUNDATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR01_PRE_CODE_CHECKLIST.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR02H_TARGET_BINDING_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR02I_APPLICATION_INTEGRATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR02I_CURRENT_FLOW.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR02I_H2_LOCK_NAMESPACE_REMEDIATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/planning/TR02_RFC3161_FOUNDATION.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/research/DATA_R0_P1_PERMISSION_GATE.md` | NO | NO | KEEP_SPINE / do not import UI version |
| `docs/research/DATA_R0_RESEARCH_DATA_READINESS.md` | NO | NO | KEEP_SPINE / do not import UI version |
| `docs/research/DATA_R1_CORPUS_PREPARATION_PROTOCOL.md` | NO | NO | KEEP_SPINE / do not import UI version |
| `docs/research/EXP_RUNNER_01H.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/research/EXP_RUNNER_AUTH_H2.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/research/EXP_RUNNER_METRIC_H1.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/research/RUNNER_AUTHORIZATION_CONTRACT_V1.md` | YES | NO | KEEP_SPINE / do not import UI version |
| `docs/ui/INDEX_REDESIGN_01.md` | NO | NO | PORT_UI_CHANGE |
| `research/ai/ai02f2_authorization_adversarial.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `research/ai/ai03f2_recommendation_adversarial.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `research/ai/fixtures/AI_FLOW_01_DATA0.sql` | YES | NO | KEEP_SPINE / do not import UI version |
| `research/ai/results/AI_EMB_01_PHP_EVIDENCE.json` | YES | NO | KEEP_SPINE / do not import UI version |
| `research/ai/results/AI_EMB_01_RUNTIME_EVIDENCE.json` | YES | NO | KEEP_SPINE / do not import UI version |
| `scripts/ai/run_ai_emb_01.sh` | YES | NO | KEEP_SPINE / do not import UI version |
| `scripts/ai/verify_real_local_embedding.py` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/config/destructive_guard.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/config/seed.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/dev_tools/scripts/generate_pro_demo_data.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/index.php` | NO | NO | PORT_UI_CHANGE |
| `src/modules/Evaluation/Application/CompleteProjectEvaluation.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Evaluation/Application/VerifyPostDefenseRevision.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Evaluation/Domain/PostFinalizationTrustPortInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Evaluation/Presentation/EvaluationBridge.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Application/RecommendTopicsForStudent.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Application/RetrieveRelevantTopics.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Domain/Port/EmbeddingPortInterface.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Application/FinalizeTrustIssuanceService.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Application/IssueCredential.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Application/TimestampCredential.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Application/VerifyCredential.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Exception/TimestampVerificationException.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Model/FinalizedAcademicFact.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Model/Rfc3161TransportResponse.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Model/TimestampEvidence.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Model/TimestampTarget.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Model/TimestampVerificationStatus.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Port/Rfc3161TransportInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Port/TrustedTimestampPortInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Integration/PostFinalizationTrustAdapter.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Persistence/SqlFinalizedAcademicFactReader.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Timestamp/CurlRfc3161Transport.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/modules/Trust/Presentation/TrustBridge.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scratch/install_templates.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/cleanup_data.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/create_test_students.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/massive_seeder.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/reset_and_list_accounts.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/restore_db.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/seed_demo_data.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/seed_large_b2b_data.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/setup_dean_test.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/setup_sec_test.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/truncate_users.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/wipe_all_data.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/scripts/wipe_everything_really.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/services/TSAProvider.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/student/final-submission.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/BaselineComposeContract.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/OptionalSuitePreflight.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/fixtures/rfc8785_official_vectors.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/run_all.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/run_integration_baseline.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_ai01_provider_provenance.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_ai02_authorized_retrieval.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_ai03_recommendation_constraints.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_ai_emb_01_real_local.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_baseline_inherited_successor.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_failure_independence.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_m74_deployment_performance.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_m75_final_readiness.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_m82_intelligence_boundaries.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_m9_rfc8785_conformance.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_security_integrity.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr01_credential_foundation.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr02_rfc3161_foundation.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr02i_application_integration.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr02i_concurrency.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr02i_setup.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `src/tests/test_tr02i_worker.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_authz_matrix/authorization_snapshot.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_authz_matrix/corpus.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_authz_matrix/dataset_manifest.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_authz_matrix/qrels.csv` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_authz_matrix/queries.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_contract_authz/authorization_snapshot.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_contract_authz/corpus.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_contract_authz/dataset_manifest.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_contract_authz/qrels.csv` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_contract_authz/queries.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_unit_authz/authorization_snapshot.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_unit_authz/corpus.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_unit_authz/dataset_manifest.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_unit_authz/qrels.csv` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/runner_unit_authz/queries.jsonl` | YES | YES | KEEP_SPINE / do not import UI version |
| `tests/fixtures/synthetic_dataset/authorization_snapshot.json` | YES | NO | KEEP_SPINE / do not import UI version |
| `tests/fixtures/synthetic_dataset/corpus.jsonl` | YES | NO | KEEP_SPINE / do not import UI version |
| `tests/fixtures/synthetic_dataset/dataset_manifest.json` | YES | NO | KEEP_SPINE / do not import UI version |
| `tests/fixtures/synthetic_dataset/queries.jsonl` | YES | NO | KEEP_SPINE / do not import UI version |
| `tests/test_guard.php` | YES | NO | KEEP_SPINE / do not import UI version |
| `tools/embed_local.py` | NO | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/CertifiedEmbeddingClient.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/RunnerAuthorization.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/authorization_admissions.json` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/render_baseline_compose.py` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/retrieval_runner.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/runner_authorization_tests.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/runner_contract_tests.php` | YES | YES | KEEP_SPINE / do not import UI version |
| `tools/experiments/runner_tests.php` | YES | YES | KEEP_SPINE / do not import UI version |

## Every UI-side change, merge-base to UI head (18 paths)

| Path | Classification | Decision and inspected reason |
|---|---|---|
| `.agent/templates/PRE_CODE_CHECKLIST.md` | J DOCUMENTATION_ONLY | DEFER: filled checklist belongs to old UI task; retain blank spine template and complete current task checklist externally. |
| `docs/governance/AUTHORITY_REGISTRY.md` | J DOCUMENTATION_ONLY | KEEP_SPINE: exact same blob at both heads already includes TR02I freeze; no registry rewrite. |
| `docs/planning/EXP_READY_FUNCTION_GAP_MATRIX.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/planning/EXP_READY_STATUS.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/research/DATA_R0_P1_PERMISSION_GATE.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/research/DATA_R0_RESEARCH_DATA_READINESS.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/research/DATA_R1_CORPUS_PREPARATION_PROTOCOL.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/research/EXP_RUNNER_01.md` | J DOCUMENTATION_ONLY | DEFER: preserve historical planning/data/runner protocols in UI branch; no current readiness/admission claim imported. |
| `docs/ui/INDEX_REDESIGN_01.md` | J DOCUMENTATION_ONLY | PORT_UI_CHANGE: retain explicitly historical UI QA and follow-up limitations; fresh successor checks are separately reported. |
| `src/index.php` | A UI_PRESENTATION_ONLY | PORT_UI_CHANGE: static landing; redirect preamble unchanged; neutral advisory/trust wording removes unsupported accuracy/security numbers. |
| `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php` | D CERTIFIED_AI_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: UI CLI lacks pinned revision, typed prefixes and strict 384-dimensional response contract. |
| `tests/fixtures/synthetic_dataset/corpus.jsonl` | F AUTHZ_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: older synthetic inputs lack admitted actor-bound AUTHZ-1 snapshot; no fixture import. |
| `tests/fixtures/synthetic_dataset/dataset_manifest.json` | F AUTHZ_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: older synthetic inputs lack admitted actor-bound AUTHZ-1 snapshot; no fixture import. |
| `tests/fixtures/synthetic_dataset/qrels.csv` | F AUTHZ_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: older synthetic inputs lack admitted actor-bound AUTHZ-1 snapshot; no fixture import. |
| `tests/fixtures/synthetic_dataset/queries.jsonl` | F AUTHZ_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: older synthetic inputs lack admitted actor-bound AUTHZ-1 snapshot; no fixture import. |
| `tools/embed_local.py` | C AI_PRODUCT_LEGACY | DEFER_TO_AI_UP_G0: unpinned E5-base loader encodes raw texts; do not introduce duplicate legacy provider. |
| `tools/experiments/retrieval_runner.php` | E RUNNER_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: UI older runner loses AUTHZ admission and literal-K precision repair; older tests do not propagate failures. |
| `tools/experiments/runner_tests.php` | E RUNNER_CONFLICT | KEEP_BASELINE_FOR_GEMINI_MIGRATION: UI older runner loses AUTHZ admission and literal-K precision repair; older tests do not propagate failures. |

No B product non-AI, I security-fix, H schema, G Trust source or K unknown UI-side change is imported. Council-minutes commits outside selected UI history remain excluded.

## AI reconciliation, each differing path

AI product use case currently runs authorized BM25, with semantic/hybrid requests explicitly degraded. Historical research E5 runner has a real independent semantic ranking path. Provider availability alone is not product semantic wiring. Gemini migration is deferred.

| Path | Spine behavior vs UI | Caller/provider/data/security difference | Future Gemini relevance / decision |
|---|---|---|---|
| `docker/embedding/.dockerignore` | Pinned real offline E5 sidecar/build requirements in spine; absent in UI. | Certified LocalEmbeddingAdapter transport depends on exact model/revision/384/mean/L2/prefix and inventory checks; removing runtime invalidates certification. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `docker/embedding/Dockerfile` | Pinned real offline E5 sidecar/build requirements in spine; absent in UI. | Certified LocalEmbeddingAdapter transport depends on exact model/revision/384/mean/L2/prefix and inventory checks; removing runtime invalidates certification. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `docker/embedding/app.py` | Pinned real offline E5 sidecar/build requirements in spine; absent in UI. | Certified LocalEmbeddingAdapter transport depends on exact model/revision/384/mean/L2/prefix and inventory checks; removing runtime invalidates certification. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `docker/embedding/download_model.py` | Pinned real offline E5 sidecar/build requirements in spine; absent in UI. | Certified LocalEmbeddingAdapter transport depends on exact model/revision/384/mean/L2/prefix and inventory checks; removing runtime invalidates certification. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `docker/embedding/requirements.txt` | Pinned real offline E5 sidecar/build requirements in spine; absent in UI. | Certified LocalEmbeddingAdapter transport depends on exact model/revision/384/mean/L2/prefix and inventory checks; removing runtime invalidates certification. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Application/RecommendTopicsForStudent.php` | Spine validates actor/filter/candidate envelope, quota data, sanitized empty student view and heuristic provenance; UI omits these checks. | AI03 calls AI02 in both; provider unchanged by this file. UI uses unbound items and unsafe empty profile projection; loses scope/slot/provenance safeguards. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Application/RetrieveRelevantTopics.php` | Spine always labels actual lexical execution and binds scope; UI can label semantic availability despite no semantic scoring implementation. | Bridge caller unchanged; candidate SQL precedes ranking. UI removes scope envelope and mode truthfulness; no actual new remote call. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Domain/Port/EmbeddingPortInterface.php` | Spine requires provider metadata; UI removes method. | Adapter callers require provenance checks; no transport itself. Removing contract allows simulation/real confusion. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php` | Spine distinguishes SIMULATION/UNVERIFIED/REAL_REMOTE_PROVIDER/UNAVAILABLE; UI mock advertises configured model and lacks metadata. | Same legacy adapter interface caller; UI loses observed-provider state/model distinction. No Gemini called in reconciliation; simulation must stay labeled. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php` | Spine pinned offline E5-small sidecar 384/mean/L2; UI E5-base Python CLI, nominal768, unpinned raw encoding. | Generate methods differ typed query/passage vs raw batch CLI; fail-closed checks of revision/weights/manifest/prefix/dimension retained. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php` | Spine denies enterprise topic SQL before execution; UI permits approved internship topics without authoritative enterprise tenant identity. | Same AI02 caller; no embedding here. UI row scope weakens tenant isolation; keep fail-closed mapping boundary. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_authz_matrix/authorization_snapshot.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_authz_matrix/corpus.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_authz_matrix/dataset_manifest.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_authz_matrix/qrels.csv` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_authz_matrix/queries.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_contract_authz/authorization_snapshot.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_contract_authz/corpus.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_contract_authz/dataset_manifest.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_contract_authz/qrels.csv` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_contract_authz/queries.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_unit_authz/authorization_snapshot.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_unit_authz/corpus.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_unit_authz/dataset_manifest.json` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_unit_authz/qrels.csv` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tests/fixtures/runner_unit_authz/queries.jsonl` | Spine admits versioned synthetic AUTHZ-1 corpus/query/snapshot/digest contract; UI lacks this file. | Maintained runner and authorization tests load these inputs; actor binding and scopes/public/grant source validated before scoring/provider; never weakened. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/embed_local.py` | Absent in spine; UI adds duplicated unpinned SentenceTransformer E5-base raw-text loader. | UI local adapter invokes CLI; ignores E5 asymmetric prefixes and does not pin revision. Never imported or invoked. | DEFER_TO_AI_UP_G0; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/CertifiedEmbeddingClient.php` | Spine calls canonical pinned LocalEmbeddingAdapter; absent in UI. | Semantic and hybrid runner client validates actual contract and local endpoint; duplicated UI CLI not used. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/RunnerAuthorization.php` | Spine AUTHZ-1 admitted snapshot/digests fail closed; absent in UI. | Runner loads trusted admission before query/candidate/ranker/provider; rejects self-grant and malformed contract. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/authorization_admissions.json` | Spine AUTHZ-1 admitted snapshot/digests fail closed; absent in UI. | Runner loads trusted admission before query/candidate/ranker/provider; rejects self-grant and malformed contract. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/render_baseline_compose.py` | Spine renders actual isolated Compose JSON with input digests; absent in UI. | BaselineComposeContract consumes proof; no provider inference or data access; safe local runtime topology retained. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/retrieval_runner.php` | Spine K-denominator metrics, admitted authorization, exact real E5 client; UI min(K,result-count) precision and caller-controlled grants. | Same CLI modes, different ranker authorization and provider integration. Spine prevents unauthorized scoring/embedding and qrel-based grants. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/runner_authorization_tests.php` | Spine certification regression harness for authorization/provider/metric contract; absent in UI. | Maintained tests execute actual runner and pinned E5; assertions and nonzero exits preserved. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/runner_contract_tests.php` | Spine certification regression harness for authorization/provider/metric contract; absent in UI. | Maintained tests execute actual runner and pinned E5; assertions and nonzero exits preserved. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |
| `tools/experiments/runner_tests.php` | Spine literal cutoff oracles/failure accounting plus nested73 AUTHZ; UI earlier tests can print failure then exit0. | Test entry point only; source gates must not be replaced to obtain green output. | KEEP_BASELINE_FOR_GEMINI_MIGRATION; migrate product only in authorized next lane, retain historical E5 evidence. |

## Bounded presentation correction after fresh UI test
Initial headless Chrome replay with blocked remote fonts: 26/28 checks; two 390px overflow failures. Material Symbols ligature words grew beyond their icon boxes. Added width/height 1em, overflow hidden and flex-shrink 0 to .icon only; current browser rerun 28/28, all five widths and both themes. This is one manual presentation adjustment, not a Git conflict or security/AI/provider change. External first-failure evidence is retained.
