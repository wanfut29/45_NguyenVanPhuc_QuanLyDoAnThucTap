# SMART-THESIS-AUX-QR-INTEGRATION-CLOSEOUT-03

**PASS — exact source verified for local canonical integration. Production ready: NO.**

Canonical start: 4585d777a92fb38cdc7cc4652e0843ef842b8227
AUX HEAD: 828bae370a619182e9fce79f2d2df586dd2f1824
QR feature HEAD: d6ecf333daddaa53897d170b57d33f15bf1a3b97
Merge base: 4585d777a92fb38cdc7cc4652e0843ef842b8227
Verified merge commit: 8ae9b118009edd64b3d50e2d192842976dafa6f9
Tested complete merge tree: 3cc60d58dd2313e84bfbf07531e253d90d4cde38
Tested application source subtree: 527c354daa30f07d4389b1dd32dcbd9eee2992fb

QR is a descendant of AUX; only QR was merged. No conflicts. Entire merge tree equals QR feature tree. No implementation modifications or duplicate AUX merge.

## Scope and dependencies

The 34 changed paths are precisely the existing AUX restoration, QR implementation, their Composer files, focused tests and documentation. Protected schema, Academic authority, Council grading, credential issuance, Trust anchoring, Gemini contract, research runner and DATA-R have no unexpected diff.

Composer validate and check-platform-reqs both exit 0. Existing missing-license metadata warning remains. BaconQrCode available; GD, DOM, mbstring, OpenSSL, PDO MySQL, zip and XMLWriter verified. Application bootstrap runs successfully. New dependency versions are locked; existing dependency versions were not upgraded.

APP_URL is server-configured in the isolated runtime. QR validates HTTPS except loopback HTTP, rejects poisoned Host and malformed origins, and fails explicitly when no valid origin exists. TLS test accepts local trusted certificate and rejects untrusted or wrong hostname (3/3). No real Google API or external provider call.

Plain whitespace check reports inherited CRLF in AUX source. A CRLF-aware whitespace check passes; source was not normalized or edited.

## Fresh regression on exact merged source

| Gate | Actual |
|---|---|
| OAuth/reCAPTCHA/Drive/Smtp local contracts | 45/45 |
| TLS security local fixtures | 3/3 |
| LocalStorage/login/reset/local SMTP/QR/PDF integration | 27/27 |
| Document QR, lifecycle, privacy, public identifiers and cross-user PDF guards | 79/79 |
| Independent QR decode: PNG and two actual exported PDFs | 3/3 |
| Actual PDF render / visual inspection | 7/7 |
| Existing issued-token onboarding | 7/7 |
| Submission | 172/172 |
| Credential foundation | 33/33 |
| E-Profile read model | 19/19 |
| Council document flow / completion | 68/68; 88/88 (156/156 combined) |
| TR03 local Merkle | 12/12 |
| TR04 profile views / anchor application | 9/9; 36/36 |
| Mandatory canonical suites | 37/37; failures/blockers/skips 0; exit 0 |

Runtime: fresh internal Docker network st-aux-qr-closeout-03, PHP st-aux-qr-php03, tmpfs MySQL st-aux-qr-mysql03. Schema-only clone, synthetic fixtures, 57 tables / 76 FKs. No operational data, schema mutation or external application requests. Loopback SMTP/TLS endpoints only. Test-only bcmath build and isolated reCAPTCHA do not change source.

All final PDF pages visually inspected. Independent decoder compares exact manifest payloads and includes actual owned HTTP download. Invalid, pending, canceled, lost, absent-token and absent-issuance-date cases cannot verify or expose a functional QR. Old id/hash references fail closed. Public route exposes no student name, MSSV, enterprise-private data, grade or academic records.

No raw onboarding bearer is exported by the new document/public-verification path. Domain-separated public digest cannot onboard and leaves state unchanged. A valid private invitation generated through the unchanged canonical issuance use case still onboards through the existing route and updates only owned synthetic registration. This preserves the existing bearer-invitation model; it is **not a new certification of account-to-enterprise ownership**. Legacy check-in/dashboard code remains unchanged.

Public letter state is distinct from academic credential issuance, acceptance, signatures and blockchain. Unissued credential remains unpublished. RPC outage tests cannot produce on-chain verified state. No Gemini call or Sepolia transaction.

## Optional results retained

16 optional suites: 11 passed, 3 failed, 2 blocked, 0 skipped.
- Failed: test_m82_intelligence_boundaries.php; test_m84_recommendation_constraints.php; test_m84_empirical.php without research artifacts.
- Blocked: test_m8_qdrant_e2.php; test_m82_qdrant_integration.php in isolated runtime.
These are not counted as PASS; source and historical research artifacts were not modified to hide them.

## Remaining operational risks

Credential rotation: REQUIRED.
Real Google OAuth: NOT_CONFIGURED in verified runtime.
Real Google Drive: NOT_CONFIGURED in verified runtime.
SMTP external delivery: NOT_VERIFIED (local sink only).
Legacy PKI/template claims: UNRESOLVED, including inherited introduction-letter dates/signatory and internship evaluation PKI-style printed claim.
Legacy onboarding remains bearer-based; account ownership guarantees are outside this integration verification.
Canonical runtime must install dependencies from updated Composer lock and configure trusted APP_URL before enabling real document QR. No runtime deployment or dependency installation in operational environments was performed.

No blocker for local source integration. These operational/security configuration limitations and inherited optional failures prevent a production-ready claim.

## Evidence

Private evidence: /home/ducph/Projects/evidence_AUX_QR_INTEGRATION_CLOSEOUT_03/
Includes preflight, source/tree certification, fresh regression logs, TLS results, Composer validation/platform output, onboarding harness/results and PDF manifest/decoder results. Synthetic row-level data and mail/TLS material remain outside Git.

Final rendered review image: Codex visualization directory / aux-qr-closeout-pdf-review.png.
Only this report and machine-readable summary are added after source certification; application subtree remains exactly 527c354daa30f07d4389b1dd32dcbd9eee2992fb. Canonical is advanced from its guarded original HEAD through the verified merge and documentation commit, using a clean dedicated canonical worktree. No push, tag movement, dirty main mutation or production deployment.
