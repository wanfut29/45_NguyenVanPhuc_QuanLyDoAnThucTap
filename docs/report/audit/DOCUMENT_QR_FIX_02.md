# SMART-THESIS-DOCUMENT-QR-FIX-02

Verdict: **PASS — READY_FOR_INTEGRATION**, local feature only. No merge or push.

Base: 828bae370a619182e9fce79f2d2df586dd2f1824 (codex/aux-integrations-restore-01).
Canonical starting HEAD: 4585d777a92fb38cdc7cc4652e0843ef842b8227.
Feature: codex/document-qr-fix-02; worktree /home/ducph/Projects/Smart-Thesis-document-qr-fix-02.
Main ui/index-redesign-01 at bd59f3ae83e21f2f6005bc97d14d8d57e6320043: all 443 unrelated dirty paths preserved.

## Purpose inventory

| Existing use | Classification | Result |
|---|---|---|
| Introduction PDF top QR to verify_qr.php | INTERNAL_REFERENCE: internship onboarding | Removed from PDF; public document must not export onboarding bearer. Legacy onboarding source unchanged. |
| Introduction PDF footer verification | PUBLIC_VERIFICATION | Real offline PNG only for issued letter with existing canonical 32-hex token and issued_at. |
| Offline LocalQRGenerator fallback / unused SimpleQR mock | DECORATIVE | Both fake renderers removed. SimpleQR delegates real encoder. |
| Completion-certificate QR to nonexistent verify.php | NOT_SUPPORTED | Explicit unavailable; grades do not fabricate published credential. |
| Copyright-certificate hash passed to letter verifier | NOT_SUPPORTED | Explicit unavailable; no invented verification route. |
| Acceptance form, topic list, internship evaluation/summary, BM2.2 and Council forms | NOT_SUPPORTED for QR | No QR present; existing authority/renderers retained. Council placeholders stay disabled. |
| Student logbook HMAC QR / dashboard check-in QR | INTERNAL_REFERENCE | Outside document export scope, unchanged; not public credential verification. |
| Academic credential / E-Profile public proof routes | PUBLIC_VERIFICATION routes, no new document QR | Existing publication/Trust checks unchanged. |

## Implementation

LocalQRGenerator uses BaconQrCode v3.1.1 GD PNG, 480px, four-module quiet zone. No remote QR service or mock fallback.
[Upstream API](https://github.com/Bacon/BaconQrCode/blob/main/README.md).
Composer adds only bacon/bacon-qr-code and dasprid/enum; no existing package version changed.

Deployment requires Composer install, PHP GD (present in current image) and **server-configured APP_URL**. HTTPS except explicit loopback HTTP. Missing/invalid origin yields QR: NOT_AVAILABLE. Caller Host cannot choose origin.

Public URL: APP_URL/verify-letter.php?token=<64hex>. Reference is SHA-256 of domain Smart-Thesis:letter-public:v1: plus existing random 128-bit issuance token. It never exports onboarding token, identity, grade, path or academic content. No schema/cache table added.

Public route rejects malformed/array identifiers and legacy id/hash lookup. Bound minimal projection exposes only current issued status; invalid/unpublished/canceled/lost yields NOT_VERIFIED, with 400/404/503 as applicable. CSP/no-store/no-referrer; no reflected input or public student/enterprise fields. Reference cannot resolve legacy onboarding bearer.

Old numeric/hash public bookmarks now fail closed. Re-export an issued PDF for new reference; no operational backfill or token UPDATE. PDF read no longer invents missing token. Pending/lost/canceled have truthful watermarks, no QR. Missing issuance metadata never yields verified QR. Footer spacing keeps bounded long-name fixture on one page. Dompdf remote assets disabled; seal images remain local data-URI.

Letter ISSUED only reports existing letter issuance. Public page excludes academic credential, internship acceptance, digital-signature and blockchain claims: Blockchain NOT_APPLICABLE. Academic credential/Trust code unchanged; unknown/unissued academic credential remains 404; mocked RPC outage does not yield chain verification.

## Fresh tests

New internal Docker network st-qr-fix-02; PHP st-qr-fix-php02; tmpfs MySQL st-qr-fix-mysql02. Schema-only clone plus synthetic fixtures; no operational data copied. Test schemas: 57 tables / 76 FKs. Isolated reCAPTCHA and loopback SMTP are private test-runtime settings only. Bcmath compiled only in disposable container for Council tests.

| Check | Actual |
|---|---|
| QR/lifecycle/privacy/strict input/owned HTTP PDF/cross-student denial | 79/79 |
| Independent zxing-cpp decode: PNG + two rasterized issued PDFs | 3/3 |
| Actual PDFs rendered with Poppler at 200dpi | 7/7 |
| Combined decoder/render assertions | 10/10 |
| AUX local regression including new QR helper assertion | 27/27 |
| Credential foundation | 33/33 |
| E-Profile read model | 19/19 |
| TR04 profile views and unavailable RPC semantics | 9/9 |
| TR04 anchor application, mocked chain only | 36/36 |
| Submission | 172/172 |
| Council document flow / completion | 68/68; 88/88 |
| Mandatory canonical suites | 37/37, failures/blockers/skips 0, exit 0 |

Optional: 11 passed, 3 failed, 2 blocked, 0 skipped /16. Failures: inherited intelligence boundaries, recommendation constraints, empirical test without research artifacts. Blocked: Qdrant suites in isolated runtime. Not counted as PASS and not repaired in QR scope.

Decoder compares exact manifest payloads, including actual HTTP-downloaded PDF. Five ineligible cases contain no QR and explicit NOT_AVAILABLE. All seven final PDFs one page; every final rendered page inspected, including long name and revoked states.

First failures retained: initial runtime reCAPTCHA/SMTP configuration; pypdf incompatibility with justified UTF-16 text (Poppler/pdfplumber used); stale earlier two-page raster; initial repeat-run fixture token collision. Fixture uses independent tokens; fresh render directory prevents stale-image false results. No production authority guard weakened.

## Evidence / protected boundaries

Private evidence: /home/ducph/Projects/evidence_DOCUMENT_QR_FIX_02/
- qr-tests-final.txt; canonical-final.txt; bounded regression logs.
- tested-source-hashes.json.
- runtime/tmp/qr-evidence: manifest.json, decode-results.json, seven PDFs and rendered images.
- Final review image in Codex visualization directory: document-qr-pdf-review-final.png.

Source hashes certify exact tested bytes. Schema, Core decision rules, credential issuance, Trust engine, AI/Gemini, research runner and DATA-R unchanged against base. No operational DB modification, Gemini call, external mail, Sepolia transaction, push or merge. External application requests 0; runtime network has no Internet route.

Inherited non-QR template debt: introduction-letter dates and named signatory; internship evaluation printed PKI-style claim. This task does not certify those signatures/dates or whole-module business correctness. Legacy certificate pages are not promoted to official issued credentials by this QR patch.

## Final result

DOCUMENT_QR_FIX_02: PASS
QR_PLACEHOLDER_REMOVED: YES
QR_DECODE_TEST: 3/3
PDF_RENDER_TEST: 7/7
PUBLIC_VERIFICATION_ROUTE: PASS
PRIVATE_DATA_IN_QR: NO
CREDENTIAL_LIFECYCLE_TRUTHFUL: YES (new QR path; existing credential lifecycle unchanged)
TRUST_STATUS_TRUTHFUL: YES (new path and bounded regressions)
MANDATORY_REGRESSION: 37/37
SCHEMA_CHANGED: NO
OPERATIONAL_DB_MODIFIED: NO
READY_FOR_INTEGRATION: YES
