# AUX_INTEGRATIONS_RESTORATION_01

## Verdict
AUX_INTEGRATIONS_RESTORE_01: PARTIAL

The three confirmed integration defects are repaired and a local disposable runtime is working. This is local engineering verification, not provider or production certification.

Base/current canonical source: 4585d777a92fb38cdc7cc4652e0843ef842b8227
Implementation commit: f2bf4024370892fb027f2c485cfb393f70491190
Branch: codex/aux-integrations-restore-01
Worktree: /home/ducph/Projects/Smart-Thesis-aux-integrations-restore-01
URL: http://127.0.0.1:8097/login.php
No merge or push. integration/smart-thesis-final is unchanged.

## Security changes
- reCAPTCHA is v3, based on the existing execute/login/score flow and the official contract at https://developers.google.com/recaptcha/docs/v3. Both client and server now use g-recaptcha-response. Required validation checks strict boolean success, finite score >=0.5, action login, configured hostname and recent timestamp. Missing settings/token, malformed result, timeout/transport failure and production bypass fail closed.
- Isolated mode is explicit and only accepted for local/development/test. It does not load the reCAPTCHA remote script. APP_ENV alone no longer bypasses checks. Private secret is never placed in HTML.
- GoogleIntegrationHttp verifies TLS peer/hostname, uses the system trust store or PHP openssl.cafile, rejects redirects, unapproved endpoints, non-200/malformed responses and header injection. Controlled local TLS: untrusted cert denied, configured trusted CA accepted, wrong hostname denied.
- OAuth callback must exactly match APP_URL plus /services/GoogleAuth.php. HTTPS is required outside explicit local/test loopback. State is single-use and type-safe. Verified school identity must select exactly one pre-provisioned active/nondeleted account; conflicting Google IDs and enterprise role are denied. Session ID is regenerated. No school role is obtained from Google response/request parameters. See official flow https://developers.google.com/identity/protocols/oauth2/web-server.
- Legacy Drive now initializes only on an operation. No credential literal, mock_gdrive_id or mock_folder_id success remains. Missing config/auth/provider failure is explicit. Existing stored references are preserved. DocumentService rejects missing/mock IDs before returning a persistable gdrive URI. New uploads no longer grant anyone-with-link permission.
- SubmissionBridge still selects LocalStorageAdapter. No default cloud migration or existing file/row deletion.
- SMTP uses existing configuration names, bounded connect/read timeouts and verified TLS; unencrypted unauthenticated SMTP is allowed only for explicitly local/test loopback or mailpit. Missing config is EMAIL_NOT_CONFIGURED. Auth/message payload debug logging is removed. MailService catches delivery failures and returns false.
- Forgot-password dependencies are now constructed correctly. The public response acknowledges a request without guaranteeing delivery or disclosing account existence. Reset tokens remain hashed, expiring and single-use. Delivery failure is logged generically.

## Configuration contract and readiness
| Capability | Exact settings | Current isolated runtime |
|---|---|---|
| OAuth | GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI, GOOGLE_ALLOWED_DOMAIN; APP_URL | Private credentials absent; callback matches 8097 |
| Drive | GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REFRESH_TOKEN | NOT_CONFIGURED |
| reCAPTCHA | APP_ENV; RECAPTCHA_MODE, RECAPTCHA_SITE_KEY, RECAPTCHA_SECRET_KEY; hostname from APP_URL | Isolated, no provider keys |
| SMTP | SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_ENCRYPTION | 127.0.0.1:1025, synthetic sender, local sink only |
| TLS CA | system trust store / PHP openssl.cafile | strict verification; synthetic trusted CA used only in test |
The RECAPTCHA_* names are an explicit new configuration contract replacing hardcoded literals; they are not claimed to have existed before. The actual OAuth key is GOOGLE_REDIRECT_URI, not GOOGLE_CALLBACK_URL. Existing SMTP constant names remain supported.

Credential rotation/revocation: REQUIRED for historical Drive refresh credential and reCAPTCHA secret. Removal from active source does not revoke credentials or erase history. No values appear in this report; no Git history rewrite or provider activation performed.

## Actual runtime
- st-aux-restore-php01: existing smart-thesis-php:latest image; source and shared vendor read-only.
- st-aux-restore-mysql01: mysql:8.4, tmpfs data; only task-created disposable schemas st_aux_restore_test and st_aux_restore_test_v2.
- Schema-only clone from the prior isolated hygiene clone, not operational rows. Actual current schema: 57 tables / 76 FKs.
- Docker internal network st-aux-restore-01 has no Internet egress. Docker does not publish ports for this internal network; a loopback-only local HTTP relay forwards requests to Apache via docker exec. The relay is a local test harness, not a production server.
- Endpoint 8097 is a new disposable runtime; no claim that stopped ports 8080/8093/8095 were restored.
- Runtime writable mounts are exclusively /home/ducph/Projects/evidence_AUX_INTEGRATIONS_RESTORE_01/runtime. A task-owned untracked root storage symlink resolves recovery throttling to the mounted isolated storage directory.
- Synthetic-only fixture guard restricts seeding to these task DB names and APP_ENV=local. Explicit test admin ID 1 satisfies the canonical suite's existing fixed-ID expectation; no production identity inference.
- Runtime private CLI env file is mode 0600. Synthetic TLS private key and local captured mail are 0600. Evidence root is 0700. No operational env file permissions changed.
- Local runtime is left running for operator inspection. No real provider credentials are configured or copied into it.

## Fresh evidence
| Class | Result | Scope |
|---|---|---|
| UNIT / MOCK_PROVIDER | 45/45, exit 0 | reCAPTCHA controlled response; OAuth state/callback/account policy; Drive unavailable; SMTP config/failure |
| INTEGRATION / SQL_BACKED / HTTP | 27/27, exit 0 | actual local login/role denial/reset/SMTP sink/DB notifications/deadline/storage/PDF; QR placeholder classification |
| LOCAL_TLS | 3/3, exit 0 | actual local TLS handshake against a disposable certificate |
| HTTP SMTP failure | 1/1, exit 0 | refused loopback connection; generic safe response; sink unchanged |
| Auth hardening | 28/28, exit 0 | authentication/recovery/enterprise guards |
| Submission | 172/172, exit 0 | authorized download, invalid upload rejection, metadata, controlled scanner/storage and failure paths |
| BROWSER_E2E | 5/5 | login page, synthetic student login/dashboard, admin denial, OAuth unavailable, generic reset response |
| MANDATORY | 37/37, exit 0 | canonical unmodified registry; zero failures/blockers/skips |
| OPTIONAL | 7 PASS / 2 FAIL / 2 BLOCKED / 5 SKIP | separate from mandatory |
| REAL_GOOGLE / real CAPTCHA / real Drive | NOT_RUN / NOT_CONFIGURED | no live account login or upload |
| REAL_EXTERNAL_EMAIL | NOT_SENT | sink only |
| PHP lint | 17/17, exit 0 | changed/new PHP files |
| Diff check | exit 0 | original CRLF treated as line endings |

Initial failures are retained in private evidence: empty fixture FK failures; old static socket-name check; incomplete first recovery dependency replacement; timezone mismatch in test expiry; inherited fixed admin ID requirement; missing runtime writable root storage. They were corrected without schema or authority changes. No failed assertion or skip was counted as pass. The socket regression assertion was updated to verify the new timeout transport and strict TLS, not removed.

Mandatory source runner and optional suites were not changed. Optional failures: test_m82_intelligence_boundaries.php and test_m84_recommendation_constraints.php. Qdrant suites blocked by isolation; five empirical artifact suites skipped. No research experiment was run.

## Related integration limits
- DB notifications and manually invoked synthetic deadline check PASS. Submission/review use cases are covered by the current Submission suite. No scheduler daemon/crontab was installed or started; NOTIFICATION_SCHEDULER=NOT_VERIFIED.
- PDF engine renders locally with remote assets disabled in the bounded smoke. Full institution-form export is not certified by that smoke alone.
- LocalQRGenerator is inherited unchanged: it attempts qrserver and falls back to a decorative SVG. Five smoke invocations attempted that request, all blocked by backend network isolation. The test explicitly labels the output a placeholder, not a scannable QR. PDF_QR=FAIL overall; successful external QR calls=0. No confidential data was used.
- Integrity adapter remains fail-closed if its inherited outline AI dependency is unavailable; no Gemini/OmniRoute inference was performed. Controlled scanner tests do not prove real-provider scanning.
- ERP=MOCK_ONLY. TSA=UNVERIFIED; no RFC3161 or external timestamp claim.
- AI scoring, Gemini/Trust code, Academic Core, Council, research runner and schema are unchanged.
- Main checkout's 443 dirty paths preserved; status hash unchanged. Operational DB received no writes or task test connections.

## Evidence storage and reproduction
Private evidence: /home/ducph/Projects/evidence_AUX_INTEGRATIONS_RESTORE_01
Includes source hashes, schema-only clone, final canonical runner JSON/log, first-failure logs, focused logs, local TLS logs, relay and runtime artifacts. Sensitive captured reset mail and TLS key stay outside Git.

From the feature worktree:
- docker exec --env-file /home/ducph/Projects/evidence_AUX_INTEGRATIONS_RESTORE_01/runtime-cli.env -w /var/www/html st-aux-restore-php01 php tests/test_aux_integrations_restore.php
- same runtime: php tests/test_aux_local_runtime.php; php tests/test_auth_hardening.php; php tests/test_submission_module.php
- same runtime with RUNNER_EVIDENCE_DIR=/var/www/html/tmp: php tests/run_all.php
The local sink and synthetic TLS server are test harnesses. Do not reuse their settings/credentials/certificates for deployment.

## Required final fields
CURRENT_SOURCE_HEAD: 4585d777a92fb38cdc7cc4652e0843ef842b8227
IMPLEMENTATION_COMMIT: f2bf4024370892fb027f2c485cfb393f70491190
LOCAL_WEB_RUNTIME: PASS
LOGIN_HTTP: PASS
RECAPTCHA_CONTRACT: PASS
RECAPTCHA_REAL_PROVIDER: NOT_CONFIGURED
OAUTH_TLS_VERIFICATION: ENABLED
GOOGLE_OAUTH_LOCAL_CONTRACT: PASS
GOOGLE_OAUTH_REAL_LOGIN: NOT_CONFIGURED
HARDCODED_SECRET_REMEDIATION: PASS (bounded active source)
CREDENTIAL_ROTATION: REQUIRED
DRIVE_FAKE_SUCCESS: REMOVED
LOCAL_STORAGE: PASS
REAL_GOOGLE_DRIVE: NOT_CONFIGURED
SMTP_LOCAL: PASS (isolated synthetic sink)
EXTERNAL_EMAIL: NOT_SENT
NOTIFICATION_SCHEDULER: NOT_VERIFIED
PDF_QR: FAIL (PDF engine PASS; inherited QR placeholder)
ERP: MOCK_ONLY
TSA: UNVERIFIED
BROWSER_E2E: 5/5
MANDATORY_REGRESSION: 37/37
ACADEMIC_AUTHORITY_CHANGED: NO
SCHEMA_CHANGED: NO
OPERATIONAL_DB_MODIFIED: NO
EXTERNAL_PAID_ACTIONS: NONE
READY_FOR_BOUNDED_PROVIDER_VERIFICATION: NO (rotation, valid private config and provider-specific authorization pending)
PRODUCTION_READY: NO

## Execution contract
TASK: SMART-THESIS-AUX-INTEGRATIONS-RESTORE-01
STATUS: PARTIAL
SKILLS: seven mandatory core skills; PHP backend; QA regression; Academic Core; database schema.
BASE HEAD: 4585d777a92fb38cdc7cc4652e0843ef842b8227
FINAL SOURCE HEAD: f2bf4024370892fb027f2c485cfb393f70491190
FILES CHANGED: exact 17 PHP paths and pre-code checklist in implementation commit; this report is documentation-only closeout.
BUSINESS WORKFLOW: authentication/provider availability/storage failure contracts corrected; academic decisions unchanged.
SECURITY/PRIVACY: strict TLS, fail-closed contracts, credential literals removed, no public Drive sharing; no real PII sent.
TESTS/REGRESSION: counts above; runner exit 0.
EVIDENCE: UNIT, MOCK_PROVIDER, INTEGRATION, SQL_BACKED, HTTP, BROWSER_E2E, LOCAL_TLS; no live Google certification.
UNRELATED DIRTY PRESERVED: YES.
NEXT: operator credential rotation/configuration and explicitly authorized bounded provider verification; QR/scheduler gaps remain separate, no automatic activation.
