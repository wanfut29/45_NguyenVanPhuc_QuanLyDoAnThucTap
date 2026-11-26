# AI-UP-SEC-H2 — Enterprise fail-closed remediation

## Pre-code checklist

All checklist items satisfied before source mutation. AGENTS.md and manifest read; seven mandatory skills and academic-intelligence, academic-core, PHP, schema, QA and AI skills loaded.

Branch: `security/ai-up-sec-h2`; base: `c4960a2a7c5eed6c6b145993aa039e1ab83545bb`; initial worktree clean. Main checkout has 423 pre-existing dirty items and is preserved byte-for-byte. Explicit paths only; no destructive Git operations.

Canonical SCHEMA-CANON-V2 digest verified: `eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586`. No schema change. No authoritative account-to-enterprise relation exists. Operator expressly prohibits inferring it from IDs, email or username, and authorizes fail-closed routes.

Academic Core remains authoritative; AI advisory; Trust/blockchain post-fact; personal skills SELF_DECLARED; electronic academic profile separate. No external processing, new consent or authority changes. Existing CSRF/HMAC checks retained.

Plan: reproduce both independent F1 defects; add a shared server-session guard before tenant queries, rendering, uploads, provider/PKI work; protect shared download for enterprise callers; retain already scoped notifications and existing SEC guards; exercise disposable local HTTP/SQL fixtures; preserve student/academic AI access.

Verification: targeted H2 regression, original SEC-01 78 cases, local safe security suites, PHP lint, diff and protected-path hashes. Full legacy runner deliberately excluded because the user requires local-only disposable fixtures and it includes unrelated/external dependencies. Stop for unexpected schema/business ambiguity or unsupported evidence.

ALL CHECKS SATISFIED: YES
CODE_ALLOWED: YES

Exact writable paths:

- `src/enterprise/profile.php`
- `src/enterprise/print-evaluation.php`
- `src/enterprise/print-letter.php`
- `src/enterprise/evaluate.php`
- `src/enterprise/evaluations.php`
- `src/enterprise/intern-logbooks.php`
- `src/enterprise/reviews.php`
- `src/enterprise/scan_qr.php`
- `src/enterprise/api_process_checkin.php`
- `src/enterprise/topics.php`
- `src/api/enterprise/profile.php`
- `src/api/enterprise/evaluate.php`
- `src/download.php`
- `src/services/EnterpriseResourceAuthorization.php`
- `src/tests/test_ai_up_sec_h2.php`
- `docs/security/AI_UP_SEC_H2_REPORT.md`
- `docs/security/AI_UP_SEC_H2_BYPASS_MATRIX.md`
- `docs/security/AI_UP_SEC_H2_TEST_MATRIX.md`

Outside scope: main dirty checkout, schema, datasets, Trust, research runner/evidence, external-processing policy, student AI sources and all unrelated paths.

## Evidence before repair

Fresh network-isolated disposable fixtures reproduce cross-enterprise print disclosure and coincident-ID company profile disclosure. Independent oracle: 10/12, with precisely those two failures. Evidence stored outside repository under `/tmp/ai-up-sec-h2-evidence`.

AUTHORIZED_ENTERPRISE_PROFILE_CASE = NOT_REPRESENTABLE_WITH_CURRENT_SCHEMA

No positive company-ownership claim is made. User-owned notifications provide a representable positive access control, distinct from company-profile authority.

## Result

AI_UP_SEC_H2 = READY_FOR_INDEPENDENT_SECURITY_RETEST

12 legacy routes and enterprise download now invoke the shared fail-closed guard before tenant queries/output/uploads/provider or PKI work. Four existing SEC-01 guarded routes remain unchanged. Two notification entrypoints remain usable under server-session account ownership. Client IDs, matching PKs and email never grant company access.

H2 77/77 + SEC-01 78/78 + safe local suites 76/76 = 231 passing targeted cases. PHP lint and diff checks pass. Authoritative company access remains unavailable pending approved mapping; no production readiness claim. Schema, consent, AI external-processing policy, Trust, Core authority, datasets and research runner unchanged. Tracked paths outside allowlist and main dirty checkout verified unchanged.

Student/academic retrieval regression 20/20 still passes. Missing enterprise mapping does not prevent independent student/topic AI implementation and grants no external AI processing authority.

NEXT: AI-UP-SEC-F2 independent retest; student/topic Gemini engineering remains a separate lane.
