# TD01-R3 — Operational Faculty V3

**TD01_R3_OPERATIONAL_FACULTY = PARTIAL**. Local development DB was rebuilt completely. Supported academic scenarios and frozen-input checks pass; complete enterprise and credential-issuance flows are not representable without source/schema changes, forbidden by this task.

## Identity and frozen authority

- Dataset: OPERATIONAL_FACULTY_V3 / E3_SYNTHETIC_OPERATIONAL.
- Base: 2a8acf6ddb4566189a20d37826e03056fa57c288; branch codex/td01-r3.
- Generation implementation: a6a003e6ea7443c6b5c4f68bbd8c7afb729f9a1d.
- Local target: smart_mysql / mysql:3306 / smart_thesis, development, exact operator override. Remote/production/shared DBs untouched.
- Seed 20261006; as-of 2026-10-06. Input ID `41c936ce171eddc535e50dcc4a21d5da0cb97700ba51df9653dae5907417237c`.
- Schema-only snapshot SHA256 `1bd30f8eebfaf8311f70d69310f61a6988ce397a52f20496ec5de482d6feed0a`. 53 tables and 57 FK definitions unchanged. No columns, indexes, FKs or schema migration. Empty defenses/audit_logs/introduction_letters AUTO_INCREMENT counters were normalized during authorized reset; this is recorded, not hidden as data generation.
- Explicit frozen role-secret bundle, real opaque Type-D tokens and synthetic QR entropy stay private outside Git. Test-only namespace clock/entropy replay is confined to tools/testdata; application code unchanged.

## Population and operational scale

|Measure|Actual|
|---|---:|
|Students|2800|
|Lecturers|70|
|Enterprises / enterprise accounts|35 / 35|
|Admin / dean / secretary / IT admin|1 / 1 / 1 / 1|
|Total users|2909|
|Department string values|5|
|Cohort distribution|680 / 710 / 700 / 710|
|Academic-year registrations|400 / 400 / 398|
|Current active/pending registrations|356|
|Topics / enterprise topics|1360 / 70|

Historical periods are completed snapshots; current active/late cases start 2026-08-10, last report 2026-10-05. No actual start is persisted before approved outline. Topic change/transfer timestamps stay inside the approval window. Missing week 5 and delayed/revision week 4 are intentional edge stories.

## Thesis and academic internship metrics

Counts overlap; eligibility counts apply academic GPA/conduct/credit thresholds, not available slots or lack of another active record. ACTIVE/LATE/START are scenario classifications built from existing states, not invented DB enum values.

|Measure|Thesis|Academic internship|
|---|---:|---:|
|Academically eligible students|907|1407|
|Registrations|719|479|
|Starting before outline|23|15|
|Pending registration|1|1|
|Proposal pending/submitted|2|1|
|Outline revision required|22|15|
|Approved/assigned active registration|213|141|
|Active execution scenario|91|59|
|Late/missing report scenario|24|16|
|Final-submitted awaiting review|23|16|
|Awaiting defense approval / academic final review|22|16|
|Defended|506|Not required as a separate internship defense fixture|
|Full grade awaiting finalization|1|1|
|Flagged grade / incomplete grade|1 / 1|1 / 1|
|Finalized and locked grade|503|335|
|Completed|503|335|
|Periodic report rows|7544|5024|
|Final ZIP dossiers|554|370|

3 enterprise applications await decisions; 0 authorized B2B placements, 0 enterprise diary rows and 0 enterprise evaluations. Do not call the 5024 academic internship reports enterprise-verified logbook records. Finalized and locked are the same supported state; distinct finalization/locking timestamps are absent.

## Artifacts, stories and production gates

24 heroes: 12 thesis + 12 internship. Story cards include profile/context, topic objective/method/technology, ownership, exact dates, weekly narrative, artifacts, grade components and next actor. Stage snapshots do not fabricate a historical event ledger.

8522 physical files: 924 final ZIPs and 7598 PDFs. Document-role references: Counter({'milestone': 4076, 'progress_report': 3152, 'outline': 1483, 'final_dossier': 924, 'exception_proof': 1}); outline/milestone reuse means these are not disjoint file counts. 9307 persisted-file references have no missing artifact. 1154 current outline hashes match exact PDF bytes. ZIPs contain a report and illustrative self-authored PHP/JS/Java/C# source fixtures; they are not real institutional projects.

Production methods executed: administrative eligibility, schedule, approve, reject, cancel, complete defense; production grade calculation/finalization and registration completion; introduction-letter request/issue/lost/cancel. Counts: 530 schedules, 506 approvals/completed defenses, 1 rejected defense, 1 cancelled defense, 838 finalized/completed registrations, 4 introduction letters (pending/issued/lost/canceled). No generative output, plagiarism percentage, AI confidence, pseudo-vector or invented institutional signature.

## Verification and determinism

- Fresh pure invariant checks: 687/687; mutation regression tests: 12/12.
- Canonical toolkit selftests: 73/73.
- Profile SQL scope regression: 3/3, disposable transaction rolled back.
- E-Profile presentation: 12/12, including fixture-only lifecycle labels; these labels do not prove live issuance.
- Local HTTP smoke: 96/96 for 24 authenticated students, 3 pages each, expected defense redirect followed. These are read-page engineering checks; full manual write workflows are NOT_RUN.
- Final production read-only checks: 18414/18414 (files/ZIPs, actual outline hashes, 7 actor policy boundaries, finalized-grade immutability).
- Table classification 53/53: Tier A 30, B 6, C 17; nonempty tables 36/53. FK 57/57, orphans 0. SQL domain invariants 16/16.
- Tracked source-supported state values: 42/42; schema-only unsupported in_progress excluded. This is the defined state catalog in final-r5/state_coverage.csv, not every enum in the whole application.
- Temporal checks: 6/6 applicable; 4 NOT_REPRESENTABLE timestamps; 1 enterprise temporal case NOT_APPLICABLE, not a pass.
- 28 workflow inventory entries; 22 have snapshot storage for their scoped data, 6 remain partial. 12 selected production transition kinds executed; whole-system transition replay NOT_RUN.
- Full8/full9 use identical generation commit, schema/profile/harness hashes, seed/as-of and frozen secret/opaque/QR bundles. SQL bytes, prepared rows, artifact hashes, input identity and all 53 table checksums match. Read-only certification leaves DB checksum unchanged.
- Prior unsuccessful HTTP expectation evidence is retained; it is not counted as pass. No ad hoc SQL fixes were applied after generation; generator corrections always caused fresh rebuild.

## Trust and AI boundaries

**Accepted local Merkle scope is finalized thesis only: 503 proofs.** The production reader defines THESIS_COMPLETION and does not itself inspect topic type, so the fixture harness explicitly scopes SQL candidates to thesis before calling it. Earlier raw 838-leaf local batches are historical diagnostic output, not accepted internship credential evidence. Internship credential type = NOT_REPRESENTABLE_WITH_CURRENT_SYSTEM. All final proofs verified locally; no TSA/Sepolia/chain publication, no issuer credential lifecycle, no Core writes.

Gemini calls 0; vectors 0; no DATA-R or EXP-AI-01. Topic descriptions provide meaningful Vietnamese titles and English structured objectives/method/technology/outcome; this supplies synthetic retrieval inputs, not research ground truth. Skills SELF_DECLARED, AI advisory. Research effectiveness NOT_MEASURED.

## Tier C review and capability gaps

Previous 19 Tier-C tables were reviewed: defenses, defense_council_members, defense_schedules and council_assignments now have supported fixtures; introduction_letters now uses the production offline workflow. enterprise_internships, enterprise_weekly_reports and exit_interviews are deliberately moved to Tier C because their prerequisite enterprise acceptance cannot be established. Remaining per-table reasons:

- `ai_suggestions`: Gemini relevance requires external inference; no mock or pseudo score is permitted.
- `background_jobs`: Production async handler can dispatch external inference/mail; no offline completed-job oracle is provided.
- `jobs`: Production queue payload/handler execution is not frozen offline; pending jobs must not trigger external workers.
- `mail_queue`: Sending pipeline requires email transport; no synthetic sent-message evidence is fabricated.
- `code_fingerprints`: CodePlagiarismScanner compare reads fingerprints but has no canonical offline persistence path for submission_id fingerprints.
- `copyright_ledger`: CopyrightService.notarize incorporates PHP time() into signature; no clock injection exists, so offline signing is not reproducible.
- `document_signatures`: Signature workflow requires actual signer image/artifact and chained hashes; no canonical reproducible offline signed-artifact path is supplied.
- `enterprise_evaluations`: Authoritative account-to-enterprise mapping absent. No enterprise acceptance/evaluation/signature forged; documented business gap.
- `internship_placements`: Authoritative account-to-enterprise mapping absent. No enterprise acceptance/evaluation/signature forged; documented business gap.
- `password_resets`: Production recovery token issuance and email dispatch are not an offline fixture pipeline; no fabricated token.
- `plagiarism_scans`: Similarity/report requires actual analysis; generation must not invoke providers or invent a plagiarism score.
- `security_vault_logs`: Must derive from an actual redaction/audit hash pipeline; no real student content or fabricated hash is used.
- `tsa_records`: Production TSAProof requires external timestamp authority; no TSA token/proof is fabricated.
- `research_achievements`: Approval points require finalized supported achievement evidence/type relationship; dataset supplies no verified research achievement.
- `enterprise_internships`: No authoritative enterprise acceptance can be produced by the current account-to-enterprise authorization contract. Do not seed ongoing placements/reports/exit history while their application is pending.
- `enterprise_weekly_reports`: No authoritative enterprise acceptance can be produced by the current account-to-enterprise authorization contract. Do not seed ongoing placements/reports/exit history while their application is pending.
- `exit_interviews`: No authoritative enterprise acceptance can be produced by the current account-to-enterprise authorization contract. Do not seed ongoing placements/reports/exit history while their application is pending.

Essential unrepresentable workflow groups (6): enterprise confirmation, enterprise diary, enterprise evaluation, complete B2B internship, issued/active/graduation E-Profile, external/typed Trust credential completion. Additional limitations: current outline pointer only (no full persisted revision ledger), gdrive-only legacy preview interoperability, absent finalization/lock/internship-end/evaluation timestamps, generic internship defense-phase redirect, academic context stored as existing strings rather than invented FKs.

AUTHORIZED_ENTERPRISE_PROFILE_CASE = NOT_REPRESENTABLE_WITH_CURRENT_SCHEMA. No ID/email/username mapping, consent table or schema was invented.

## Operator handoff and preservation

Local product http://localhost:8091. Use docs/demo/README.md and 24 story cards. Private role/account bundle: /home/ducph/Projects/evidence_TD01_R3/private/demo_accounts.json (600); 24 student heroes, 24 assigned lecturers, admin/dean/secretary/IT and 2 enterprise accounts, 54 total. Passwords intentionally absent from this report/Git. Enterprise resource functionality is NOT_READY/fail-closed; academic read/demo subset is ready.

All evidence is outside Git: /home/ducph/Projects/evidence_TD01_R3. Final runtime build dataset/full9; independent comparison dataset/full8; read-only certification final-r5; canonical manifests EV-TD01-R3-full8/full9/certified-product/http-final. Historical evidence preserved.

Main checkout's 423 dirty entries remain byte-identical in porcelain status. Application source, schema definitions, Trust, AUTHZ-1, research runner, DATA-R, AI scoring and Gemini/provider configuration unchanged. No real PII, committed secrets or external requests. FK checks enabled during data loading. Every old table row was deleted then regenerated; historical evidence remains outside runtime.

Operational dataset complete across all requested workflows: **NO**. Supported thesis and internal academic-internship stories are available; full enterprise flow and issued academic credentials are capability blockers. Supported hero data holes: 0. Suitable for scoped manual academic testing/demo: YES; all-workflow production demo: NO. Production Ready: NO.

Runtime identity: PHP 8.3.35, Python 3.14.4, MySQL 8.4.11; immutable container image ID is recorded in runtime-identity.json. HTTP evidence used the final timeline on full6; later changes only bound hashes to the same artifact bytes and narrowed offline Trust evidence, with application source unchanged.
