# SMART-THESIS DDSS RC1.1 integration and reconciliation

Status: **PARTIAL**. Synthetic local pilot: **CONDITIONAL GO** for isolated synthetic evaluation, conditional on the final-HEAD execution manifest remaining green. Production: **NO-GO**. Mainline merge/push/deploy: not authorized and not performed.

This report supersedes institutional-339, legacy APPROVED, canonicalization and signing-key claims in older RC1 acceptance/security reports. No source decision, approval, institution signature or test result is manufactured. Detailed final HEAD, changed-file SHA-256 manifest, commands and measured test outputs are recorded outside Git under `/home/wann/Projects/evidence_DDSS_RC1_1_20261030/` to avoid a self-referential final commit.

## 1. Branch/commit provenance report

| Role | Exact audited ref | Exact HEAD |
|---|---|---|
| Integration anchor and merge base | codex/ddss-ab-integration | 9d96095271f9531b210fd5df393fcd5144688e71 |
| Agent A | codex/ddss-rc1-regulatory-a | 8a7c1a20ab6b392318e6a7e24b50689a18c24233 |
| Agent B | codex/ddss-rc1-security-b | 749e257b8e7b0be47b6f801a5a8e0e176516a1e8 |
| New integration branch | codex/ddss-rc1-1-integration | final-manifest.json / FINAL_EXECUTION_REPORT.md |

Both source branches descend from 9d96095. Earlier commits 3f545f2, c897dd7, 5d2fc92 and 2d15b03 are ancestors, not automatically current HEAD. Both sources were merged with explicit merge commits, without textual conflicts; behavioral conflicts were then resolved. B's report contains a different embedded final SHA; the actual branch ref above was used. Source worktree statuses are captured in source-worktrees.json and compared after integration. Unrelated original/B/roadmap changes and source indexes were not staged or edited. Native WSL worktree reused the established fallback for the managed service's unsupported WSL source root.

Preflight and scope: [RC1_1_PRE_CODE_CHECKLIST.md](RC1_1_PRE_CODE_CHECKLIST.md). Git merge history and changed-file hashes are in the external final manifest. Changes remain on the new branch; neither source branch nor main was updated.

## 2. Regulatory reconciliation matrix

| Evidence class | Finding | Runtime disposition |
|---|---|---|
| 336/QĐ-ĐHKTCN, 03/04/2025 | Metadata corroborated as undergraduate training regulation; original signed text/effectivity/amendment chain not retrieved | No invented clause or activation |
| Local graduation DOCX claiming 339, 03/04/2025 | Explicit draft dated 09/04/2025; actual SHA-256 48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35 differs from old JSON hash | DRAFT_CONFIRMED; current historical official record is CONFLICTING / UNRESOLVED and cannot activate |
| Public 339 references | [Faculty curriculum page](https://khoacntp.ctuet.edu.vn/chuyen-muc/chuong-trinh-dao-tao/) associates 339 with 2025 curricula | Identifier/title conflict remains open; no silent institutional graduation-law claim |
| 345/QĐ-ĐHKTCN, 08/04/2025 | [Mechanical faculty notice](https://khoaktck.ctuet.edu.vn/thong-bao-ke-hoach-thuc-hien-do-an-tot-nghiep-thuc-tap-tot-nghiep-khoa-2022-2026/) cites Article 3 for its regular 2022-2026 cohort; not the original complete decision | Corroboration, not an automatic replacement of the project framework |
| Reported project adoption, 2026-10-30 | Preserve reported framework selection; independently attributable original adoption artifact not available | PROJECT_APPROVED_FRAMEWORK and INSTITUTIONALLY_VERIFIED_REGULATION remain different states |
| Engineering parameters | Weights/council capacity/early warning need separate reviewed authority; seven working days of extension is not seven calendar days of early warning | Hypothetical parameters stay simulation-only; missing official/internal evidence remains unavailable |

Public pages were rechecked during integration; they do not replace original issued decisions or establish current amendment completeness. All detailed clause locators and academic limits remain in Agent A's [Regulatory Source Matrix](../policies/REGULATORY_SOURCE_MATRIX.md), [Approval/Provenance Matrix](../policies/POLICY_APPROVAL_PROVENANCE_MATRIX.md), and [Quota Review](../policies/QUOTA_PRECEDENCE_REVIEW.md). A's findings and quarantined policy files are preserved. Older RC1 reports now have explicit supersession banners; the current security specification and operating-contract introduction no longer present unverified 339 as legal authority.

## 3. Eight-request interface closure matrix

| ID | Required behavior / B at audited HEAD | Resolution and files | Compatibility / security | Evidence |
|---|---|---|---|---|
| ICR-A-01 | Schema 2 metadata and authenticated provisioning; B accepted bare APPROVED | JsonScopeProvider now accepts academic_policy schema 2 records; VersionedAcademicPolicy validates them; operational admission is separate from file signature; old APPROVED rejected | TEST_ONLY retained solely for APP_ENV=test + VERIFIED_SYNTHETIC. Production signature/provisioning mandatory. Real institutional provisioning BLOCKED externally | Regulatory97; Contract30; RC11 integration29; HTTP policy gates and actual quarantined record |
| ICR-A-02 | Versioned quota resolver, employment, exceptions, legacy and scope evidence; B directly constructed unversioned quotas | ExecuteVersionedPolicy delegates to ResolveWorkloadPolicy; exact version/tier/conflicts and nullable unknowns returned | Counts remain available without invented capacity; approved exception rules enforced by the existing single Domain resolver | Regulatory97; integration29; HTTP unknown quota; both browsers' versioned workload |
| ICR-A-03 | Versioned council rules/membership/relationships; B used arbitrary configured roles | ExecuteVersionedPolicy calls CouncilPolicy.fromVersioned with snapshot, faculty membership and relationship evidence | No invented chair rank; internship board not applicable; all-role supervisor exclusion; reviewed secretary membership | Regulatory97 and integration29 membership/unknown-relation tests |
| ICR-A-04 | Render unknown COI/provenance/comparability; B heading implied COI-free | Dashboard heading corrected; JS displays actual version/assurance and quota resolution status/tier/comparability; council details show relationship checks | TextContent retained; no client-side rule engine; feasibility is not a COI-free certificate | UI16; Chromium24 / Firefox24; COI integration assertions |
| ICR-A-05 | Reviewed GPA/conduct/research/mode evidence, separate Core flag | ExecuteVersionedPolicy calls AcademicEligibilityPolicy for per-student necessary_conditions on eligibility simulation; missing facts stay unassessed | official_eligible remains null; recorded_core_eligible is explicitly an observed flag, not approval | Regulatory97; integration missing-evidence check; HTTP hypothetical/official-null checks |
| ICR-A-06 | Separate approved internal early warning from legal extension | Versioned funnel calls WarningPolicy.fromVersioned; unavailable warning yields PARTIAL | Existing unversioned synthetic configuration works only in explicit test compatibility lane | Regulatory97; integration warning/version check; HTTP legacy and versioned paths |
| ICR-A-07 | Versioned hypothetical baseline, deterministic identity and no writes | SimulationRequest receives academicPolicy; same Domain simulator; necessary-condition annotations remain advisory | Exact same snapshot retains same scenario_id. New wall-clock snapshots may change ID; semantic repeat tests compare outcomes, not identity across different snapshots | Regulatory97 same-snapshot/version test; integration29; HTTP68; Chromium24 / Firefox24; before/after DB digest |
| ICR-A-08 | Supersede obsolete acceptance claims and rerun joint verification | Current acceptance, security specification and supersession banners; original source reports/history remain recoverable | No institutional approval or production flag fabricated | Source matrix, Git provenance, final commit execution manifest |

Code integration for all eight requests is implemented; source/governance/provisioning prerequisites remain BLOCKED rather than being marked closed by code. No request is treated as an actual institutional authorization. The new use case composes existing Domain policies/calculators, not a second policy engine or SQL reader.

## 4. Cryptographic conformance report

**Historical B behavior:** openssl_verify with OPENSSL_ALGO_SHA256 and RSA keys used PKCS#1 v1.5, not PSS. Its compact JSON fallback did not implement RFC 8785. An actual ephemeral RSA signing/verification probe confirmed PKCS1 success and PSS rejection; see rsa-padding-proof.json. The [PHP openssl_verify manual](https://www.php.net/manual/en/function.openssl-verify.php) describes API semantics; runtime probe and negative tests establish this environment's behavior.

**Integrated production profile:** ECDSA P-256 (prime256v1/secp256r1), SHA-256, exact pre-canonicalized RFC 8785 bytes; DER ECDSA detached signature in raw binary or Base64. Existing Trust Rfc8785Canonicalizer is reused with object-preserving decoding. No implicit re-encoding/fallback is attempted. Noncanonical bytes are rejected even if signed; duplicate-member JSON cannot equal its canonical reserialization. This implements the ECDSA alternative already specified. RSA-PSS remains UNSUPPORTED; a future institution-mandated PSS-only profile is a blocker, not a conformance claim.

**Trust selection and validity:** server-only configured public key; exact normalized-PEM SHA-256 pin; key class INSTITUTIONAL; explicit authenticated provisioning assertion; not-before/not-after validity; explicit non-revoked state. Signed registry issued_at/expires_at also required. Missing, tampered, wrong-signer, wrong-algorithm, expired, revoked or noncanonical inputs fail closed. TEST_ONLY key class and VERIFIED_SYNTHETIC scope are forbidden in production. DDSS_ALLOW_UNSIGNED cannot bypass production checks.

Non-production retains raw-byte RSA/EC verification for synthetic legacy tests only. It does not claim production trust or canonical-mode conformance. Unit tests use ephemeral synthetic keys and modeled trust metadata in isolated processes, not actual institutional keys/approvals; no test key is installed in a production trust store. Labels/pins must themselves be authenticated by institutional provisioning; cryptography cannot prove that arbitrary policy prose is legally valid.

**Provisioning boundary:** runtime needs a trusted PUBLIC verification key and authentic signed registry. The institutional PRIVATE key remains under authorized institutional control and is never needed on the application server. No actual trust anchors, institutional signatures or approvals were provisioned in this task.

Normative implementation profile: [FACULTY_REGISTRY_SECURITY_SPEC.md](../security/FACULTY_REGISTRY_SECURITY_SPEC.md). Profile-governance approval and institutional deployment remain external blockers.

## 5. Policy-to-runtime traceability matrix

| Policy / concern | Infrastructure → Application → Domain → UI |
|---|---|
| Faculty/round authority | JsonScopeProvider exact authenticated grant → SqlSnapshotRepository scoped canonical reads → Snapshot/ScopeGrant → server-authorized context selector |
| Version/status/source | Private signed configuration academic_policy → ExecuteVersionedPolicy → VersionedAcademicPolicy admission → policy status/version and source provenance |
| Quota precedence | Reviewed employment/overrides/legacy/scope inputs → ResolveWorkloadPolicy → QuotaPrecedenceResolver/WorkloadCalculator → nullable values, unknown labels and tier/comparison status |
| Council/COI | Reviewed roles/membership/relationships → versioned use case → CouncilPolicy.fromVersioned/CouncilOptimizer → NOT_VERIFIABLE / configured checks, never unconditional COI_FREE |
| GPA and other necessary conditions | Reviewed server evidence → versioned eligibility simulation orchestration → AcademicEligibilityPolicy plus WhatIfSimulator → hypothetical data with official_eligible null |
| Timeline/early warning | Versioned internal warning configuration → WarningPolicy.fromVersioned → FunnelCalculator → PARTIAL when warning unverified; no inferred extension deadline |
| What-if | Strict endpoint/CSRF validation → SimulationRequest with versioned baseline → deterministic pure simulator → baseline/simulated/delta; no official mutation |
| Signature/provisioning | JsonScopeProvider + reused Trust JCS canonicalizer → admission only after scope verification; no detached file/hash treated as legal approval |

Actual reconciled historical-official policy is exercised through HTTP and rejected POLICY_CONFLICTING. Documentation files are not loaded as an implicit fallback; an authorized provisioner must deliberately embed the exact reviewed record in the signed registry. The synthetic runtime uses explicit TEST_ONLY fixtures and a temporary synthetic schema-2 record for versioned route tests, never a production baseline.

## 6. Test execution matrix

Final commands and exit codes are in run-final-checks.py, run-browsers.py, final-execution.json, final-regression log and final-manifest.json in the external evidence directory. Counts below describe separately executed suites, not addition of the two Agents' overlapping historical totals.

| Suite / command in integrated PHP runtime | Passed checks | Classification |
|---|---:|---|
| php tests/test_ddss_regulatory_policy.php | 97 | Synthetic policy-state unit; not legal approval |
| php tests/test_ddss_core.php | 73 | Synthetic Domain/Core |
| php tests/test_ddss_repository.php | 34 | Real MySQL, SELECT-only synthetic reader |
| php tests/test_ddss_api_contract.php | 30 | Combined inherited envelope/CSRF/signature/permissions |
| php tests/test_ddss_rc11_integration.php | 29 | New actual Bridge composition and production-profile crypto negatives |
| php tests/test_ddss_http_integration.php | 68 | Real authenticated HTTP/MySQL; includes 9 added versioned checks |
| php tests/test_ddss_ui.php | 16 | Static UI + real unauthenticated HTTP |
| tests/ui/ddss-integration.spec.mjs, Chromium | 24 | Real browser, includes versioned policy and unknown quota UI |
| Same journey, Firefox | 24 | Real browser |
| JSON Schema Draft2020-12 with format checking | 7 | Two reconciled records + 5 negative cases |
| PHP lint / git diff --check | PASS | Integrated changed PHP files / whitespace |
| php tests/run_all.php | Mandatory37 PASS; optional9 PASS/2 BLOCKED/5 SKIPPED | Isolated broad engineering regression, exit0 |

Final confirmation must execute on the committed HEAD named in the manifest. No PASS is inferred solely from the Agents' reports. Earlier setup failures were corrected: initial SQL env variables missing; browser account-file permissions/module/executable/network setup; absent rendered Compose evidence caused 2 preliminary mandatory failures. These are not counted as final PASS until rerun. Chromium also exposed an overstrict repeat assertion across different wall-clock snapshots; it now checks semantic outcomes while the Domain suite still checks exact same-snapshot identity. A final whole-run raw digest assertion also exposed the normal login timestamp update; field/table diagnostics distinguish it from academic writes instead of disabling authentication or hiding the raw difference. Earlier test iterations are not a claim of zero failures throughout development.

## 7. Isolation and no-mutation evidence

DDSS tests run on isolated synthetic MySQL (hostname st04f-mysql), known fixture databases and loopback-only PHP port18084. No original/source worktree runtime was modified. The existing synthetic fixture was copied read-only from the established local pilot to a separate task database. Repository tests use the separate ddss_core_test database and SELECT-only ddss_reader.

Final full content digests are captured before targeted tests and after both browser journeys. Authentication intentionally updates users.last_login_at (Identity/Infrastructure/SqlUserRepository.php:169), so the raw whole-run digests can differ. The final verifier compares every changed users field and rejects anything except that exact authentication timestamp; all other tables must remain identical. A separately named academic-content projection excludes only this nonacademic timestamp and must match exactly. Raw digests, field names and projection hashes are preserved in auth-write-diagnostic.json/final-execution.json; no whole-run byte-for-byte immutability claim is made. HTTP68 and each browser additionally assert strict full-content equality after login, covering DDSS operations without excluding any column. Full mandatory regression intentionally creates/modifies disposable fixture data, so it runs in a DIFFERENT MySQL instance/network and PHP runtime; those legitimate regression writes are never disguised as DDSS no-mutation evidence. Its fixture year2090-2091 avoids the inherited registration cleanup colliding with copied DDSS parents. Actual Compose config was rendered from this worktree, not synthesized.

Browsers cover responsive widths360/768/1366, correct real API/Core comparison, download, textContent XSS handling, period changes, missing policy and versioned unknown quota. Chromium's successful download may emit net::ERR_ABORTED and is recorded separately from unexpected application transport failures. No real Safari/iOS hardware or WebKit certification is claimed; these are NOT_TESTED in RC1.1. Optional Qdrant2 are BLOCKED (service unavailable), empirical5 SKIPPED (artifacts absent). Neither is counted PASS.

## 8. Security findings and known blockers

| Finding | Disposition |
|---|---|
| Bare APPROVED / draft mislabeled institutionally issued | Fixed admission and documentation; source resolution still BLOCKED |
| Signature downgrade via DDSS_ALLOW_UNSIGNED in production | Fixed and negative-tested |
| RSA PKCS1 v1.5 mislabeled as PSS; false canonical fallback | Fixed by strict ECDSA/JCS production profile; RSA/PSS unsupported and rejected |
| Missing key pin/validity/revocation and registry lifetime | Added fail-closed requirements; actual institutional provisioning BLOCKED |
| Unconditional COI-free implication | Corrected title and rendered unknown assurance; verified relationship data still missing institutionally |
| Quota without rank/employment/scope evidence | Existing resolver now wired; missing data produces unknown quotas |
| Duplicate policy engines/SQL readers | None introduced; single existing Domain engine and SqlSnapshotRepository reused |
| Actual regulation and adoption authority | BLOCKED: original decisions, amendments/effectivity and attributable project approval artifact remain unavailable |
| Real institutional faculty provisioning | BLOCKED: authoritative scopes, lecturer classes, role membership, relationships and exception evidence not supplied |
| Production cryptographic/deployment governance | BLOCKED: authenticated public trust anchor, authentic signed current registry, approved profile/operating controls and key lifecycle needed |
| Browser/platform assurance | Chromium/Firefox tested locally; Safari/iOS/WebKit NOT_TESTED, no invented compatibility |

No schema, official grades, registrations, eligibility flags or quotas were changed. CSRF/RBAC/IDOR protections remain active. No private signing material or real student records were committed or sent to external AI.

## 9. Final release gate recommendation

Synthetic local pilot: **CONDITIONAL GO** only for explicit synthetic scope with green final-HEAD functional/security/browser/regression evidence and no-mutation digests. This is an engineering evaluation, not approval to deploy or issue academic decisions.

Production: **NO-GO** until verified applicable regulations and approvals, authoritative faculty provisioning, authentic public-key/signature governance and deployment controls are completed. If institutional policy mandates RSA-PSS instead of the implemented ECDSA alternative, conformance is BLOCKED until implemented and tested. Mainline merge/push/deploy remain unperformed.

## 10. Execution reporting contract

TASK: DDSS RC1.1 final A+B integration and reconciliation.
STATUS: PARTIAL — synthetic engineering gate conditional; production NO-GO.
SKILLS LOADED: mandatory seven core skills; PHP backend, QA regression, UI/schema skills; Academic/Intelligence/Trust and source/research-integrity knowledge reused from the source audit.
BRANCH: codex/ddss-rc1-1-integration.
BASE HEAD: 9d96095271f9531b210fd5df393fcd5144688e71.
FINAL HEAD: exact SHA in external final-manifest.json and FINAL_EXECUTION_REPORT.md.
FILES CHANGED: exact baseline-to-final and source-merge-to-final file/SHA lists in final-manifest.json; main changes described in matrices above.
BUSINESS WORKFLOW CHANGED: advisory policy orchestration/assurance only; no official approval workflow.
ACADEMIC AUTHORITY CHANGED: NO.
SCHEMA CHANGED: NO; SCHEMA-CANON-V2 SHA eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586 unchanged. Policy metadata retains A schema2.0.0.
SECURITY IMPACT: fail-closed policy/signature/synthetic-scope admission; existing CSRF, RBAC, IDOR and DOM escaping preserved.
PRIVACY IMPACT: synthetic fixtures only; no private institution keys, PII export or on-chain record.
TESTS / REGRESSION: per-suite executed results and final confirmation manifest above.
EVIDENCE CLASSIFICATION: UNIT/SYNTHETIC; SQL_BACKED; HTTP; BROWSER; engineering regression; no legal/institutional/real-provider certification.
KNOWN GAPS / BLOCKERS: section8; no bypass used for production.
UNRELATED DIRTY PRESERVED: YES; source-ref/status comparison recorded externally.
NEXT RECOMMENDED TASK: institutional source/provisioning/governance handoff followed by controlled staging acceptance; no automatic release.
