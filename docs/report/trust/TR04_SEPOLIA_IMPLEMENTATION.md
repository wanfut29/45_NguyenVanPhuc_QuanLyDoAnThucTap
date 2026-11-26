# TR04 — Ethereum Sepolia implementation

TASK: TRUST-BLOCKCHAIN-FINALIZE-04
STATUS: READY — bounded testnet implementation and measured synthetic verification complete.
BASE HEAD: `44b20637a61455fbf9b96288dfade3ac2431347c`.
BRANCH: `feature/trust-sepolia-finalize-04`.
FINAL HEAD: final response and outside-repository git-closure.json (no self-referential SHA).
Production Ready: NO. No application deployment, push, tag move or integration merge was performed.

## Source and scope

Existing Trust was extended; no second canonicalizer, Merkle algorithm or Academic Core ledger was introduced.

| Concern | Current source |
|---|---|
| Canonical payload / SHA256 / ordered TR03 tree | src/modules/Trust/Application/MerkleBatchService.php; Infrastructure/Canonicalization/Rfc8785Canonicalizer.php; Domain/Model/MerkleTree.php and MerkleProof.php |
| Issued finalized fact gate | src/modules/Trust/Infrastructure/Persistence/SqlIssuedAcademicCredentialFactReader.php; existing SqlFinalizedAcademicFactReader.php for historical typed projections |
| Credential and internship Trust | existing finalized fact readers, Application/IssueCredential.php; existing Credential domain owns issuance/eligibility |
| TSA persistence | src/modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php; unchanged |
| Existing contract | src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol |
| Real chain port | Domain/Port/ChainEvidencePortInterface.php; Infrastructure/Blockchain/SepoliaBlockchainAdapter.php and NodeSepoliaClient.php |
| Durable evidence | Domain/Port/AnchorEvidenceRepositoryInterface.php; Infrastructure/Persistence/FileAnchorEvidenceRepository.php |
| Application worker and verification | Application/AnchorFinalizedFacts.php, VerifyAcademicProof.php, VerifyFinalizedFactProof.php |
| CLI entry | src/scripts/trust/anchor_finalized.php |
| Signing/compile/local EVM tooling | tools/trust/chain-client.cjs, compile.cjs, local-test.cjs, package.json and locked dependencies |
| Existing UI/API | src/verify-e-profile.php; src/verify-academic-credential.php; minimal read-only Profile/Presentation/AcademicCredentialBridge.php and ElectronicProfileView.php |

The historical EvmBlockchainAdapter simulation now reports mock_evm explicitly. Active TrustBridge defaults to the real Sepolia adapter; missing configuration fails closed. Simulated hashes/receipts cannot become real evidence. Historical research scripts and runner remain unchanged.

The existing contract lacked uniqueness by batch ID. The minimum compatible-source extension adds batchRoots and rejects same batch/different root, zero batch and zero count. Existing anchorRoot/anchors/event/proof interfaces remain. No valid current deployment was configured; the patched existing contract was deployed, rather than substituting another institution's contract.

The contract permits owner-only append operations, rejects duplicate roots and conflicting batches, emits RootAnchored, has no payable operation, external value transfer, selfdestruct or delegatecall. Reentrancy has no external call/value-transfer surface here. This bounded review plus execution tests is not a general security certification.

## Finalized fact and privacy boundary

The worker accepts 1–5 issued/active Academic Credential IDs from the existing authoritative reader, or an explicit --synthetic engineering fixture. BUILDING/unissued records return TRUST_FACT_NOT_FINALIZED. It never creates, approves, finalizes or changes an academic fact. Issued credentials inherit their owning domain's thesis/internship finalized eligibility gates. The new worker does not accept unchecked generic DB rows or raw legacy credentials.

Real verification used three explicitly synthetic finalized projections, marked SYNTHETIC_FINALIZED_FIXTURE throughout. No real student/thesis data was used. Calldata contains only an opaque Merkle root, batch integer and record count. No names, student IDs, grades, titles, notes, documents or links were transmitted on chain. Canonical fact projection and proofs remain off-chain.

The same TR03 canonical payload is reused. Returned canonical bytes are associated with the sorted leaf order; SHA256 is computed from those exact bytes. Verification binds the current owning-domain projection to its persisted canonical leaf, local proof, root, receipt/event and current contract read-back. Public proof upload does not identify or certify the submitter; synthetic evidence is visibly labeled DEMO SYNTHETIC.

## Persistence without schema mutation

Live disposable DESCRIBE confirmed tsa_records has only timestamp evidence columns; academic_credentials has frozen issuance data, no anchor ledger. No incompatible blockchain evidence was stuffed into TSA or credential fields. Schema/migrations remain unchanged. A bounded derived file artifact journal outside web root stores batch/root, canonical commitments, proofs and real chain evidence. Individual opaque fact indexes attach each credential to its own proof. This is Trust storage, never Academic Core authority.

Artifacts use private files, atomic rename/file fsync; the signer additionally fsyncs the transaction journal and parent directory before broadcast. A worker flock excludes concurrent mutation. Signed transaction intent is stored before broadcast for same-nonce retry; private keys and RPC credentials are not persisted. The private signed-transaction journal is excluded from public reports and UI. Back up the journal as persistent runtime state; /tmp must not be used for durable deployment storage.

Owner-scoped E-Profile cards and existing public ACTIVE-token verification read their credential-specific Trust status; they do not change credential lifecycle or disclose internal IDs. One anchored credential never promotes the whole electronic profile to an anchored state. Missing proof is NOT_ANCHORED; RPC outage is CHAIN_UNAVAILABLE; mismatch is CHAIN_MISMATCH. No transaction is sent from HTTP; only bounded read-only verification occurs there.

## Measured evidence and fresh tests

Evidence root: /home/ducph/Projects/evidence_TRUST_BLOCKCHAIN_FINALIZE_04.

| Layer | Fresh actual result |
|---|---|
| TR04 application/persistence/canonical/failure/identity binding | 36/36, UNIT/INTEGRATION with mocked chain, external requests 0 |
| TR04 Profile view truth and output safety | 9/9, UNIT fixtures |
| Current TR03 bounded Merkle | 12/12; historical 1200-proof benchmark NOT rerun |
| Existing TR04 preflight | 6/6, UNIT |
| Existing legacy Merkle/EVM suite | 6/6, SIMULATION explicitly labeled |
| Compiled contract and disposable local EVM | 15/15, chain 1337, REAL_LOCAL_EVM |
| Academic failure independence | 2/2, UNIT; actual adapter transport outage |
| E-Profile existing view | 12/12 |
| Domain capability SQL/HTTP including credential/Trust | 67/67, owned synthetic DB |
| Council document completion / flow / BM2.5 | 88/88, 68/68, 154/154 |
| Public proof verification | 5/5, HTTP with actual read-only Sepolia calls |
| Mandatory runner | 37/37, 0 failed/blocked/skipped, exit 0 |
| Optional runner | 11 pass, 3 fail, 2 blocked, 0 skipped out of 16 |

All listed successful commands exited 0. Trust-focused total: 84/84 (36+9+12+6+6+15), layers remain distinct; local/mocked passes are not real network passes. Real deployment/anchor/receipt/read-back each separately PASS. Optional failures remain Intelligence boundaries, recommendation constraints and empirical assertions; two Qdrant dependencies remain blocked. No assertion was removed to obtain a pass.

Early failures were retained: owned Docker network could not resolve/reach public RPC, so real verification used the host runtime; the newly created disposable PHP container lacked the matching bcmath extension needed by Hashids, reused from the existing same-version PHP test runtime; a legacy failure-independence test passed incorrect constructor arguments and called a nonexistent method, repaired to reach the actual Trust transport and assert persisted failure. A focused fixture initially collided with an existing root and was given a distinct unused root. Final sequential reruns passed.

Mandatory runner generated a tracked allocation result; its current-run output was retained outside the repo and only that task-produced file was restored byte-for-byte from the resolved base. Historical research source/evidence and DATA-R are unchanged. Main dirty checkout NUL-delimited status is identical. Schema, grading, council formulas, enterprise/internship authority, credential lifecycle, Gemini/vector/hybrid/AI03, Community and TR02/TR02I are unchanged except the expressly bounded read-only profile display adapters above.

Skills loaded: seven mandatory core skills; trust-blockchain, academic-ip, blockchain-evm, php-backend, database-schema, electronic-profile, qa-regression. All preflight/authority/privacy gates recorded in .agent/templates/PRE_CODE_CHECKLIST.md. Academic Core remains authoritative, AI advisory, Trust post-fact; personal skills remain SELF_DECLARED and electronic profile separate.

Completion: TR03 PASS, TR04 PASS, REAL_SEPOLIA_VERIFIED YES. No remaining blocker for the bounded synthetic testnet task. Production Ready NO; no claim of mainnet operation, production hardening or research effectiveness beyond measured transaction evidence.

## Concurrent integration movement

While this dedicated feature task was running, integration/smart-thesis-final independently advanced to `800e7e1e2d1a37fdf3f5b7ec88ebb1cf36837170` (`feat(community): integrate Learning Hub MVP`). The feature remains based on the correctly resolved current tip at its creation, `44b20637a61455fbf9b96288dfade3ac2431347c`. That independent Community change was not reset, merged or modified by this task. All reported candidate tests cover this feature lineage, not certification of the newer Community integration. Exact path overlaps: NONE.
