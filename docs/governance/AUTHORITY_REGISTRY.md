# Smart-Thesis Authority Registry

This registry tracks the formal authority and evidence boundary of each component in the Smart-Thesis repository.

---

## 1. Governance Semantics & Core Distinctions

This registry enforces a strict distinction between four core governance concepts:

1. **Implementation**: Code and architecture changes committed to the repository that realize a capability.
2. **Evidence**: Concrete, verifiable artifacts (test logs, conformance reports, forensic inventory, benchmark runs) validating implementation claims.
3. **Certification**: Independent adversarial verification confirming that the implementation satisfies formal governance gates without self-certification.
4. **Authority**: Formal freeze approval by the operator/governance assigning an immutable SHA and locking the lane boundary.

### Semantic Definition of "UNVERIFIED"

- **UNVERIFIED** means that authority cannot currently be supported from recovered evidence within the declared repository and archive search scopes.
- **UNVERIFIED** does **NOT** mean that certification historically never occurred; it designates that verifiable independent evidence is not currently recoverable to support a FROZEN or CERTIFIED authority state.

---

## 2. Components Registry

| Lane | Component | Status | Implementation SHA | Authority SHA | Evidence | Allowed Claims | Forbidden Claims | Next Gate |
|---|---|---|---|---|---|---|---|---|
| Core | MC0 | FROZEN | a12c2403cf5699d5357ef2feddf9d52af745be63 | a12c2403cf5699d5357ef2feddf9d52af745be63 | docs/planning/BASE_001C_CHECKPOINT_MANIFEST.md | Core architecture boundary | Production completeness | MC1 |
| Core | MC1 Authorization | UNVERIFIED | 1dfe774e384ba509acf11fcfd227f6109b612145 | NONE | docs/planning/MC1_AUTHORIZATION_CLOSURE.md (certification independence NOT_PROVEN) | Candidate implementation exists | Broad authorization claims, certified authority | MC1 Independent Cert |
| Profile | P01-P02 | IMPLEMENTED_NOT_CERTIFIED | UNKNOWN | NONE | NONE | Self-declared skills | Verified E-Profile claims | P02 hardening |
| Profile | Personal Profile | IMPLEMENTED_NOT_CERTIFIED | UNKNOWN | NONE | NONE | Student-editable content | Official academic record | Profile freeze |
| Profile | Electronic Academic Profile | HOLD | UNKNOWN | NONE | NONE | NONE | Verified achievements | E-Profile design |
| AI | AI01 Provider Provenance | IMPLEMENTED_NOT_CERTIFIED | UNKNOWN | NONE | NONE | Provenance tracking | AI as fact | AI01 audit |
| AI | AI02 Authorized Retrieval | IMPLEMENTED_NOT_CERTIFIED | UNKNOWN | NONE | NONE | RBAC-filtered retrieval | Unrestricted retrieval | AI02 audit |
| AI | AI03 Constraint-Aware Recommendation | IMPLEMENTED_NOT_CERTIFIED | UNKNOWN | NONE | NONE | Constraint mapping | Perfect stability | AI03 audit |
| AI | AI04 Project Health | UNVERIFIED | 7d00e64972c00ae2bd6225cdff127111e2e1869b | NONE | AI04H_PROJECT_HEALTH_HARDENING.md (hardening only) | Implementation/hardening exists (deterministic health rules, sparse data behavior, tested management scopes) | Independently certified, FROZEN authority, empirical predictive accuracy | AI04 independent certification |
| AI | AI05 Faculty Strategic Intelligence | IMPLEMENTED_NOT_CERTIFIED | c1cb40149ad8d7bb4ab55624a444aba3bce44404 | NONE | NONE | Period metric bounds | AI as human manager | AI05H3 / AI05F2 |
| Period | ADR-PERIOD-001 | UNVERIFIED | NONE | NONE | NONE | NONE | Any schema change | P01 ADR authority verification |
| Period | PERIOD-SCHEMA-01 | HOLD | NONE | NONE | NONE | NONE | Period deployment | P02 / P03 |
| DB | DB Recovery | CLOSED | NONE | NONE | DB_RECOVERY_FINAL_REPORT.md | Restore drills pass, incident closure | NONE | DB-REC-1 |
| DB | DB Safety G1 | UNVERIFIED | b17faa7cc601b8372346e751177a6b4e2b37fd67 | NONE | NONE | Historical candidate implementation exists | G1 certified/frozen | DB-SAFETY |
| Trust | TR01 Credential Foundation | PARTIAL_EVIDENCE | 5875878e45e7a0f85b32b47409a7c97a05d34e14 | NONE | RFC8785_CONFORMANCE_REPORT.md (RFC8785 only) | RFC8785 conformance evidence exists (deterministic canonicalization) | Full TR01 foundation certified, RFC3161 certified, production trust integration | TR01 full certification |
| Trust | TR02 RFC3161 Foundation | FROZEN | 6788e4350c26991d2fae67b5e2729cdea158fa96 | 6788e4350c26991d2fae67b5e2729cdea158fa96 | TR02F2_CERTIFICATION_REPORT.md, TR02F2_D1_ORACLE_CLOSURE.md | TR02 RFC3161 Foundation certified and governance-frozen, target_version cryptographically bound, timestamp evidence externalized, RFC3161 foundation verification certified | TR02I complete, persistence complete, TR03 complete, TR04 complete, production TSA certified, production ready | TR02I |
| Trust | TR02I Integration | FROZEN | 8415292e1dfe6f31888a99d22e3b3acd33b251c4 | 8415292e1dfe6f31888a99d22e3b3acd33b251c4 | TR02I_F4_D1_CLOSURE_REPORT.md | Integration of frozen TR02, sequential/concurrent idempotency, failure isolation | TR03, TR04, production TSA, exactly-once issuance | TR03 |
| Trust | TR03 Merkle | HOLD | UNKNOWN | NONE | NONE | Local Merkle construction | Authoritative anchoring | TR03 freeze |
| Trust | TR04 Blockchain | HOLD | UNKNOWN | NONE | NONE | Local EVM tests | Public chain evidence | TR04 freeze |
| Research | DATA-R | INCOMPLETE | NONE | NONE | NONE | NONE | Real-world empirical AI effectiveness | DATA-R0 |
| Deployment | Deployment | DEFERRED | NONE | NONE | NONE | NONE | Live production readiness | Operator deploy gate |
| Operations | AI Coding Team | HISTORICALLY_CERTIFIED | UNKNOWN | NONE | AI_CODING_TEAM.md | Historical configuration | Current health verified | Team health check |
| Governance | MASTER_PLAN itself | CURRENT_GOVERNANCE_DOCUMENT | NONE | NONE | NONE | Normalized current planning document | Formal frozen authority | Document consistency |

---

## 3. Lane Reconciliation & Candidate Details

### MC0 — Architecture Baseline
- **Status**: `FROZEN`
- **Authority SHA**: `a12c2403cf5699d5357ef2feddf9d52af745be63`
- **Evidence Path**: `docs/planning/BASE_001C_CHECKPOINT_MANIFEST.md`
- **Scope**: Core architecture baseline and initial governance freeze.

### MC1 — Authorization Layer
- **Status**: `UNVERIFIED`
- **Authority SHA**: `NONE`
- **Implementation / Certified-Source Candidate**: `1dfe774e384ba509acf11fcfd227f6109b612145`
- **Evidence Candidate**: `f5bf6c76a8f542d1d9d7695ba3880a2902500bfe`
- **Post-Cert Source Changed**: `YES`
- **Certification Independence**: `NOT_PROVEN`
- **Claim Boundaries**:
  - *Allowed*: Candidate implementation exists.
  - *Forbidden*: Broad authorization claims, certified authority status.

### DB Recovery — Incident Remediation
- **Status**: `CLOSED`
- **Authority SHA**: `NONE` (Incident-closure semantics applied; no commit authority SHA assigned).
- **Closure Basis**: Forensic verification and successful restore drill validation documented in forensic logs.
- **Evidence Artifacts**:
  - `DB_RECOVERY_FINAL_REPORT.md` (SHA256: `bd56f7104578f7e99aeed8bd93f3c8f5f6437ec73f2b2f60a127f58362d34686`)
  - `POST_INCIDENT_CHANGE_INVENTORY.md` (SHA256: `0e43fc880ddc7eafd16c78d589811e840faf705db8614ccd8b1f857728f82859`)
  - `preincident_recovery_candidate_FINAL_smart_thesis.sql.gz` (SHA256: `f60ef3ba653baf380006241b2cd2a25bdbc1f5d6086ad188ef3865fefe326645`)

### DB Safety G1 — Isolation Gate
- **Status**: `UNVERIFIED`
- **Authority SHA**: `NONE`
- **Claimed Historical Candidate**: `b17faa7cc601b8372346e751177a6b4e2b37fd67`
- **Reason**: Certification evidence artifact (G1F-R) not recovered within declared search scope.
- **Claim Boundaries**:
  - *Allowed*: Historical candidate implementation exists.
  - *Forbidden*: G1 certified or frozen until independent evidence is recovered.

### AI04 — Project Health & Student Development Intelligence
- **Status**: `UNVERIFIED`
- **Authority SHA**: `NONE`
- **Implementation / Hardening Candidate**: `7d00e64972c00ae2bd6225cdff127111e2e1869b`
- **Reason**: Hardening evidence found (`AI04H_PROJECT_HEALTH_HARDENING.md`); independent certification artifact not found in declared search scope (T00F-D1 / T00F-D2 audit).
- **Claim Boundaries**:
  - *Allowed*: Implementation and hardening exist (deterministic health rules, sparse data behavior, tested management scopes).
  - *Forbidden*: Independently certified, FROZEN authority, empirical predictive accuracy.

### TR01 — Credential Foundation
- **Status**: `PARTIAL_EVIDENCE`
- **Authority SHA**: `NONE`
- **Source Candidate**: `5875878e45e7a0f85b32b47409a7c97a05d34e14`
- **Proven Evidence**: RFC8785 canonicalization conformance verified via test vectors (`RFC8785_CONFORMANCE_REPORT.md`).
- **Missing Current Evidence**: Full TR01 foundation certification (Ed25519 signature verification, issuer/key binding, finalized-fact issuance gate).
- **Claim Boundaries**:
  - *Allowed*: RFC8785 conformance evidence exists.
  - *Forbidden*: Full TR01 foundation certified, RFC3161 certified, production trust integration.

### AI05 — Faculty Strategic Intelligence
- **Status**: `IMPLEMENTED_NOT_CERTIFIED`
- **Authority SHA**: `NONE`
- **Source Candidate**: `c1cb40149ad8d7bb4ab55624a444aba3bce44404`

### TR02 — RFC3161 Foundation
- **Status**: `FROZEN`
- **Authority SHA**: `6788e4350c26991d2fae67b5e2729cdea158fa96`
- **Implementation SHA**: `6788e4350c26991d2fae67b5e2729cdea158fa96`
- **Remediation / Implementation**: TR02H (`docs/planning/TR02H_TARGET_BINDING_REMEDIATION.md` in candidate tree; closed B1 & B2)
- **Independent Certification**: TR02F2 (`/home/ducph/Projects/evidence_TR02F2/TR02F2_CERTIFICATION_REPORT.md`, SHA256: `e408190bc22652546ccf75f19e3d39479028ba549a51f3cc222a32974d2ee5bd`) — PASS
- **Oracle Closure**: TR02F2-D1 (`/home/ducph/Projects/evidence_TR02F2/TR02F2_D1_ORACLE_CLOSURE.md`, SHA256: `96939779411933291957b39950ba9aec2ccac014bd3823b909acc8c89e6a3bfb`) — PASS
- **Operator Governance Freeze Approval**: Proven in session for candidate `6788e4350c26991d2fae67b5e2729cdea158fa96`
- **Claim Boundaries**:
  - *Allowed*: TR02 RFC3161 Foundation certified and governance-frozen; target_version cryptographically bound; timestamp evidence externalized; RFC3161 foundation verification certified.
  - *Forbidden*: TR02I complete, persistence complete, TR03 complete, TR04 complete, production TSA certified, production ready.
- **Next Gate**: TR02I

### TR02I — Application Integration
- **Status**: `FROZEN`
- **Implementation SHA**: `8415292e1dfe6f31888a99d22e3b3acd33b251c4`
- **Authority SHA**: `8415292e1dfe6f31888a99d22e3b3acd33b251c4`
- **Certification**: TR02I-F4 / TR02I-F4-D1 PASS
- **Evidence**: `TR02I_F4_D1_CLOSURE_REPORT.md`
- **Operator Governance Freeze Approval**: Proven in session for candidate `8415292e1dfe6f31888a99d22e3b3acd33b251c4`
- **Claim Boundaries**:
  - *Allowed*: Integration of frozen TR02 Foundation into finalized Academic Core flow; post-Core-commit Trust issuance; Core-preserving Trust failure isolation; persistence into supported existing trust storage; sequential idempotency; concurrent idempotency via namespaced advisory lock; cross-database advisory-lock namespace isolation; stored evidence verification path; authorization/finalized-fact integration boundary.
  - *Forbidden*: TR03 Merkle implementation; TR04 blockchain anchoring; production TSA availability; production infrastructure readiness; exactly-once external TSA issuance; entire Trust subsystem completion.
- **Residual Risk**: EXTERNAL_TSA_DUPLICATE_AFTER_CRASH = POSSIBLE. Canonical DB duplicate = PREVENTED under certified TR02I concurrency contract.

### ADR-PERIOD-001
- **Status**: `UNVERIFIED`
- **Authority SHA**: `NONE`

### PERIOD-SCHEMA-01
- **Status**: `HOLD`
- **Authority SHA**: `NONE`

### DATA-R — Empirical Evaluation
- **Status**: `INCOMPLETE`
- **Authority SHA**: `NONE`

### Deployment
- **Status**: `DEFERRED`
- **Authority SHA**: `NONE`

### Governance — MASTER_PLAN Itself
- **Status**: `CURRENT_GOVERNANCE_DOCUMENT`
- **Authority SHA**: `NONE`
- **Claim Boundaries**:
  - *Allowed*: Normalized current planning document.
  - *Forbidden*: Formal frozen authority.

---

## 4. Evidence Provenance & Artifact Integrity

| Lane / Target | Evidence Path | SHA256 Hash | Provenance & Scope |
|---|---|---|---|
| MC0 Baseline | `docs/planning/BASE_001C_CHECKPOINT_MANIFEST.md` | Commit: `a12c2403cf5699d5357ef2feddf9d52af745be63` | Core baseline checkpoint manifest |
| MC1 Authorization | `docs/planning/MC1_AUTHORIZATION_CLOSURE.md` | Commit: `f5bf6c76a8f542d1d9d7695ba3880a2902500bfe` | Authorization closure report (certification independence NOT_PROVEN) |
| DB Recovery (R2F) | `/home/ducph/recovery_workdir/db-recovery-final-20260929/DB_RECOVERY_FINAL_REPORT.md` | `bd56f7104578f7e99aeed8bd93f3c8f5f6437ec73f2b2f60a127f58362d34686` | Recovery final report; restore drills passed |
| DB Recovery (R2A) | `/home/ducph/recovery_workdir/db-recovery-final-20260929/POST_INCIDENT_CHANGE_INVENTORY.md` | `0e43fc880ddc7eafd16c78d589811e840faf705db8614ccd8b1f857728f82859` | Inventory of post-incident modifications |
| DB Recovery (Candidate) | `/home/ducph/secure-backups/forensics/preincident_recovery_candidate_FINAL_smart_thesis.sql.gz` | `f60ef3ba653baf380006241b2cd2a25bdbc1f5d6086ad188ef3865fefe326645` | Clean pre-incident recovery candidate dump |
| AI04 Hardening | `docs/planning/AI04H_PROJECT_HEALTH_HARDENING.md` | `9b6640df3b63806fa7367ac41e629696031970ab2bda85e8b27f96409f8e9671` | Hardening report: fail-closed scopes, deterministic health rules |
| TR01 Conformance | `research/trust/RFC8785_CONFORMANCE_REPORT.md` | `8190c003b5b59a81f6417eaed119c7c3ed0ce0595eba0117d74f3deeea591e86` | RFC8785 canonicalization conformance only |
| TR01 Remediation | `docs/planning/TR01C_RFC8785_REMEDIATION.md` | `8b7f01f84c12cccd38716c8c538d1128e2948fd61725fee3cb20888339967c95` | RFC8785 remediation planning document |
| T00F Evidence Search | `/home/ducph/Projects/evidence_T00F/T00F_D2_CERT_SEARCH.csv` | `a8c0a7639bcf125f080ad5c15bc2685c9f1e79d8dab96962694705930ea90b3b` | Exhaustive search log across historical worktrees/refs |
| TR02H Implementation | `docs/planning/TR02H_TARGET_BINDING_REMEDIATION.md` | Commit: `6788e4350c26991d2fae67b5e2729cdea158fa96` (`2e3a30fd05b9de12b2d85b375730381a0a79532df2b3ff2ebca8c0e7266e5b55`) | Cryptographic target version binding & timestamp evidence separation |
| TR02F2 Certification | `/home/ducph/Projects/evidence_TR02F2/TR02F2_CERTIFICATION_REPORT.md` | `e408190bc22652546ccf75f19e3d39479028ba549a51f3cc222a32974d2ee5bd` | Independent certification report for candidate `6788e4350c26991d2fae67b5e2729cdea158fa96` (PASS) |
| TR02F2-D1 Oracle Closure | `/home/ducph/Projects/evidence_TR02F2/TR02F2_D1_ORACLE_CLOSURE.md` | `96939779411933291957b39950ba9aec2ccac014bd3823b909acc8c89e6a3bfb` | Non-vacuous assertion proof, R1-R10 negative controls, nonce proof, dependency audit (PASS) |
| TR02I Integration | `/home/ducph/Projects/evidence_TR02I_F4/TR02I_F4_D1_CLOSURE_REPORT.md` | `a0dadd42c97f79e4b22ea5831bb0062a69a5f5bc982ca94207b7058b4b568f61` | TR02I-F4-D1 Independent Certification Closure (PASS) for `8415292e1dfe6f31888a99d22e3b3acd33b251c4` |

---

## 5. DECISION REGISTER

| ID | Decision | Status | Evidence |
|---|---|---|---|
| D1 | Is AI05 mandatory for thesis acceptance? | OPEN | None |
| D2 | Official submission/defense deadline? | OPEN | None |
| D3 | Primary paper research question / contribution? | PROPOSED_PRIMARY_RESEARCH_SCOPE | `MASTER_PLAN.md` text |
| D4 | ADR-PERIOD-001 authority status? | UNVERIFIED | Document not found |
