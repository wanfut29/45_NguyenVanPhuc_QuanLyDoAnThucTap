# Smart-Thesis Thesis Requirements (`REQ-LOCK-01`)

| Requirement | Status | Evidence / Authoritative Source |
|---|---|---|
| **Canonical Engineering Baseline** | **VERIFIED_ON_7B7** | `HEAD = 7b7a12157558bcd3750e036fa0b859fa52c36665` (`tree = 4333dfb280754c62d7f339fa02a2f260a7b2ddcd`) |
| **Mandatory Functional Modules** | **VERIFIED_ON_7B7** | Identity/RBAC, Academic Core, Internship & Enterprise Portal, DOC-FORMS (`BM17`, `BM01_1`, `BM01_2`, `BM26A`), Notifications/Global Search, Advisory AI, Post-Fact Trust & E-Profile (`EP-02`) |
| **Policy Gate — Unified Grading Formula** | **POLICY_PENDING / POLICY_AMBIGUOUS** | Fail-closed in `RegulationAssessmentLifecycle` (`POLICY_UNCONFIRMED`); no automatic grade computation or finalization without approved institutional rubric |
| **Policy Gate — Council Form `BM1.3` (`BM01_3`)** | **COUNCIL_SOURCE_UNAVAILABLE** | Fail-closed (`COUNCIL_SOURCE_UNAVAILABLE`); never fabricates council member scores |
| **Policy Gate — Student Identifier (`MSSV`)** | **EXPLICIT_UNKNOWN_ON_MISSING** | Returns `UNKNOWN` when authoritative source is absent; never inferred from username or email |
| **Policy Gate — Official CA / Institutional Signing** | **NOT_CLAIMED (APP_ED25519_ONLY)** | Detached Ed25519 application signature only; never represented as PAdES/CA or legal school signature |
| **Scope Gate — `AI05` Faculty Intelligence** | **IMPLEMENTED_DISABLED_BY_DEFAULT** | Feature-flagged (`AI05_ENABLED=false` by default); purely advisory (`ADVISORY_ONLY`) |
| **Scope Gate — Learning Hub Community Module** | **OUT_OF_APPROVED_SCOPE** | Legacy embedded runtime removed (`docs/architecture/LEARNING_HUB_BOUNDARY.md`) |
| **Scope Gate — DDSS Distributed Storage** | **OUT_OF_APPROVED_SCOPE** | Architecture specification only (`docs/architecture/DDSS_ARCHITECTURE_SPEC.md`); active storage is `LocalStorageAdapter` |
| **Required Test & Regression Evidence** | **VERIFIED_COMPLETE** | `D1` (`11/11 PASS`), `D2` (`37/37 Mandatory PASS` + `9/16 Optional PASS, 0 FAIL`), `D3` Browser E2E & Responsive (`15/15 PASS`) |
| **Required Local Demo Readiness (`DEMO-SEED-01`)** | **VERIFIED_COMPLETE** | 6-role synthetic dataset (`st_final_b1_demo_20261029`, `57` tables, `76` FKs, `0` orphans) verified on `http://127.0.0.1:18082` |
| **Production Deployment (`DEPLOY-STAGE-01`)** | **DEFERRED_BY_OPERATOR** | Separate operator authorization required; `OPS-RELEASE-01` backup/restore rehearsal and `SEC-SCAN-01` (`0` live secrets) verified |

## Overall Status
**Status:** `LOCKED_FOR_FINAL_INTEGRATION` (`FINAL_ACADEMIC_READY = PASS`)
