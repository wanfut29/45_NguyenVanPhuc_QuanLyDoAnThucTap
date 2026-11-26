# TODAY-PRODUCT-COMPLETION-01

Status: **PARTIAL**. Student UI, scoped E-Profile presentation and local TR03 are complete. Real Gemini inference/vector rebuild and TR04 anchoring are not verified.

Base: `0909f586554657dd5f995d87e5c7502ecdbb52e2`.
Branch: `integration/today-product-completion-01`.
Worktree: `/home/ducph/Projects/Smart-Thesis-today-product-completion-01`.
Implementation head: `c18bdf93e8ddeb20d9c1c91480557c422d22fbcd`.
Review runtime: `http://127.0.0.1:8091`, isolated container `st-today-product-01`; source mounted read-only. Main remains untouched and is not deployed from this branch.

## Implemented behavior

The shared student theme applies saved preference before first paint, otherwise follows the OS; its keyboard accessible toggle persists across pages. Forms, tables, dialogs and navigation use the same palette. Print disables transitions and uses a white A4 layout. Personal profile changes are limited to its header/navigation; its PHP update logic is byte-identical to the base.

E-Profile is a separate, read-only route. Owner requests always use the authenticated student; internal requests reuse ProfileProjectionPolicy and its database-backed supervision/academic management scope. No enterprise mapping or public student directory is added. Public verification accepts mathematical Merkle proofs only, and explicitly treats their caller-supplied root as untrusted. It does not certify issuance, graduation, a signature or blockchain anchoring. Five lifecycle fixtures remain presentation-only; live presentation does not invent a graduation/issuance fact. Missing GPA/credits stay unavailable rather than becoming zero. School facts, self-declared skills, AI suggestions and verification capabilities remain separate.

TR03 reuses the finalized fact reader, RFC8785 canonicalizer and positional SHA256 Merkle tree. It sorts opaque fact references before building a batch and rejects malformed proofs, inconsistent indexes and duplicate facts. The SQL workload has 1,200 completed/finalized synthetic facts. A second build with the same private synthetic reference key produced identical root and proofs. This is a test reference key, not an institutional signing credential. No Core write, issuance, TSA or chain call occurs.

## Verified evidence

Evidence root: `/home/ducph/Projects/evidence_TODAY_PRODUCT_COMPLETION_01` (outside Git).

| Check | Actual result |
|---|---|
| Browser UI / responsive / access / print | 20/20 PASS, no skipped tests or page errors |
| E-Profile presentation/lifecycle/null/XSS | 12/12 PASS |
| Existing Profile read model/security scope | 19/19 PASS |
| Gemini product adapter/retrieval test doubles | 31/31 PASS; not real inference |
| TD01 SQL product workload | 7/7 PASS; lexical and explicit unavailable/fallback behavior |
| Local TR03 unit tests | 12/12 PASS |
| Finalized SQL Merkle proofs | 1,200/1,200 valid; repeat deterministic |
| Sepolia preflight unit fixtures | 6/6 PASS; no external requests |
| Legacy Merkle/EVM regression | 6/6 PASS; EVM adapter is a simulation, not Sepolia evidence |
| PHP syntax | 18 changed/new PHP files PASS |
| TD01 database checksum | Identical to full2 baseline |
| Schema metadata | Tables/columns/indexes/constraints/FKs/views/database unchanged |
| Dirty main status | All 423 entries preserved byte-for-byte |

The initial print transition failure and initial workload assertions are retained in versioned evidence; final tests above apply to the final implementation. Broad unrelated suites, research effectiveness experiments and production deployment are outside this task.

## Gemini runtime contract and commands

The canonical adapter remains the only client, using the [official Gemini Embedding contract](https://ai.google.dev/gemini-api/docs/embeddings). Provider: Gemini Embedding; model: `models/gemini-embedding-2`; dimension: `768` (**DESIGN_DECISION**, not an optimized dimension). No alternate or generative provider is selected. Query/document formatting and privacy policy come from the existing product implementation.

Set `GEMINI_API_KEY` through a private server environment file; do not put it in a command argument, browser, report or repository. The current isolated runtime has no key. These commands execute inside an appropriately configured local disposable runtime:

```sh
php /var/www/html/scripts/ai/product_runtime.php --command=contract
php /var/www/html/scripts/ai/product_runtime.php --command=smoke
php /var/www/html/scripts/ai/product_runtime.php --command=rebuild
php /var/www/html/scripts/ai/product_runtime.php --command=workload
# Only after successful smoke/rebuild; explicitly permits bounded real queries:
php /var/www/html/scripts/ai/product_runtime.php --command=workload --live
```

Smoke makes exactly one synthetic request through the canonical adapter with retries disabled. Rebuild first repeats that bounded smoke in its own process, then checks the disposable runtime/synthetic corpus and resolves authorized candidates through the existing source. It reuses DefaultSemanticProvider and its versioned MySQL envelope writer. Stats distinguish cached/embedded/failed vectors and record actual client attempts. Live workload requires current, compatible cached vectors before real query inference. Without a key, smoke/rebuild exit 77 and workload tests explicit lexical fallback without sending requests. Current SQL counts: 2,340 candidates, 2,340 student-visible eligible topics. Embedded/failed/invalid-dimension counts are NOT_RUN.

## TR03 / TR04 runtime contract

```sh
php /var/www/html/scripts/trust/build_local_merkle.php \
  --reference-key-file=/tmp/today-tr03-reference.key \
  --output=/tmp/new-synthetic-tr03-proof.json
php /var/www/html/scripts/trust/sepolia_preflight.php \
  --proof-file=/tmp/new-synthetic-tr03-proof.json
```

Reference key and output files must be private, outside Git; the builder refuses an existing output. The ready gate verifies every local proof and only performs read-only RPC checks when an HTTPS RPC is configured. Expected chain ID: 11155111 (`0xaa36a7`). Secrets/RPC URL are never printed. Positive balance alone does not establish adequate gas or owner authorization.

Existing contract: `src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol`; Solidity `^0.8.20`; owner-only `anchorRoot(bytes32,uint256,uint256)`, `anchors(bytes32)` and `isAnchored(bytes32)`. SHA256 positional proofs are retained. The existing EvmBlockchainAdapter is in-memory simulation; it cannot provide a real transaction receipt or chain read-back. It is not used for TR04 completion.

Current blockers: `SEPOLIA_RPC_URL`, `TEST_WALLET_ADDRESS`, `EVM_RELAYER_PRIVATE_KEY`, `ANCHOR_CONTRACT_ADDRESS`, and an existing authorized EVM signer/deployment tool are unavailable. No suitable repository wallet-generation tool, ethers/Hardhat/solc/Foundry deployment path or Ethereum Python signer was found. No new blockchain framework is installed and no wallet is invented. No testnet balance is checked. TR04 ready = NO. Preflight is complete; real signing/deployment/receipt/read-back remain unimplemented/unverified until approved tooling/runtime exists. Do not treat a read-only gate as an anchoring adapter.

On-chain payload must be root, opaque batch reference and record count only. A future real run must verify chain, owner, funds/gas, one synthetic anchor transaction, successful receipt and contract root read-back before any E-Profile blockchain badge changes. None of these chain success claims is made here.

## Boundaries

No schema, Academic Core workflow, authorization model, AI scoring, Gemini provider source, historical research runner, DATA-R, TR02/TR02I or institutional Trust signing/TSA policy changed. AI remains advisory; Trust remains post-fact. Main dirty files, other worktrees, runtime secrets and historical evidence are preserved. Production data used = NO; research effectiveness = NOT_MEASURED; Production Ready = NO.

External application requests recorded across the three actual browser verification runs: 24 attempts to existing UI CDN assets. Gemini requests = 0; Sepolia requests = 0. One official documentation fetch was also performed (25 recorded external calls total; this is a logical attempt count, not a network packet/redirect count).

## Commits

- Dark Mode: `660159f2e5b9082d6568fa6cc16ff44a98e890f2`
- E-Profile: `663a294f46d47763fd5d29531bc5afca5bafe3b2`
- TR03: `63f59d1e10e7d558495ea15a6fc7dd022f1590c7`
- Gemini runtime commands: `16115c0e4abe24acea15cfda0f39cbcd02d7dfb8`
- TR04 preflight: `c18bdf93e8ddeb20d9c1c91480557c422d22fbcd`
