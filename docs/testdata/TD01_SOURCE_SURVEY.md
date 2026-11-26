# TD01 source survey

Base: a7ebc13697a44dfe4bbcb03ac38e3690c0813903. Operator database override dated 2026-10-06 supersedes earlier st_cert-only, schema-commit and prompt-file gates for this execution only.

## Authority and runtime

- Source identity: `src/config/db.php:21` derives host/port/user/name through Env. `src/config/env.php:16` loads the local env; no secret values are written to reports.
- Observed exact runtime: mysql:3306 / smart_thesis / thesis_user, APP_ENV=development, local smart-thesis Docker network. Pinning in `tools/testdata/runtime.py` rejects drift/production.
- Schema authority is CURRENT_DATABASE_SCHEMA_SNAPSHOT. Schema-only export and metadata capture precede reset. Actual inventory: 53 BASE TABLEs, 57 FKs, zero views. Live rows are not copied or used to infer generator distributions.
- `src/run_migration.php:11` references missing database/schema.sql then an unrelated fallback. `src/config/migrations.php:25` is incremental. Empty migration-chain validation is waived; neither fallback nor production dump is used.
- Prompt provenance OPERATOR_SUPPLIED_ATTACHMENT, SHA256 a9120340bfcf3409a3e737019e671d18203aee7b6a0f5c17710e199f5064e4a1. AGENT_PREAMBLE_REQUIRED waived; no fabricated preamble.

## Production offline paths

- Password hashes: `src/shared/Infrastructure/Security/PasswordHasher.php:17` uses bcrypt with random salts. Generate seven synthetic role credentials once, hash through this production class, freeze private bundle mode0600; reuse unchanged. No password plaintext/hash in report manifests.
- Grade bounds and formula: `src/modules/Evaluation/Domain/ScoreCalculationRule.php:26` enforces 0..10; `:86` computes final scores. Use actual production calculator, with deterministic truncated-normal component scores. Historical finalization calls `EvaluationBridge::finalizeGrade` and actual FinalizeGrade use case, using synthetic active Dean ID2.
- Authorization: `src/modules/Evaluation/Application/GradeAuthorization.php:67` checks actual active actor role, not just caller claims. No enterprise account mapping is inferred.
- Audit: `src/services/AuditService.php:17` executes real production insert. Fixed DB session timestamp controls CURRENT_TIMESTAMP; no fabricated cryptographic audit chain.
- Weekly reports: `src/modules/Submission/Domain/WeeklyReport.php:52` requires 1..15; duplicate registration/week pairs are prohibited. Historical completed records retain reports produced during approved lifecycle. A fresh seven-day project intentionally has no 12-week history.
- Eligibility: `src/services/EligibilityChecker.php:36` thesis threshold GPA2.8/conduct80; generated registered students have credits150/150. Personal skills remain SELF_DECLARED.
- Role enum: `src/modules/Identity/Domain/Role.php:133`; metadata users.role lists admin, lecturer, student, dean, secretary, it_admin, enterprise.

## Derived data restrictions

CopyrightService.notarize uses time() in signed payload (`src/services/CopyrightService.php:46`): Tier C rather than fake reproducibility. TSA/network output, real embedding results, signed media, reset tokens and external queue/email completions remain empty. Table-specific Tier C explanations are in scale_profile.json and table coverage. No finalized AI or on-chain fact is generated. Core application source, Trust, Gemini and research runner are unchanged.

## Structure and profile

All table identities/columns/enums/FKs come from the captured metadata, not historical row data. FK dependency order is computed and checks remain enabled during loading. Unresolvable cycles fail closed. Three year labels and six rounds are represented by registration_rounds; registrations have no round FK, so no implicit per-round ownership is invented. Profile counts and timelines are design choices approved by the operator, not observed institutional distributions.
