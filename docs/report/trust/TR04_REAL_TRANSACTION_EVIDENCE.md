# TR04 — measured real Ethereum Sepolia evidence

Classification: MEASURED_REAL_SEPOLIA. Workload: 3 SYNTHETIC_FINALIZED_FIXTURE facts, batch `2026100704`. No PII on chain.

Network: Ethereum Sepolia; chain ID 11155111. Wallet: `0xD6D7B8a98b1cF4D350f5Ee9b80282109c36C89E7`.
Contract: [0xCE95aF32C0fc091aC637eB55b82839aA17733981](https://sepolia.etherscan.io/address/0xCE95aF32C0fc091aC637eB55b82839aA17733981).
Compiler: solc-js 0.8.30+commit.73712a01.Emscripten.clang, EVM target shanghai, optimizer disabled. Node 22.12.0, ethers 6.15.0; local Ganache 7.9.2. Worker PHP host 8.5.4; disposable SQL/HTTP regression PHP 8.3.33.

| Operation | Receipt/block | Actual gas | Effective gas price | Actual fee |
|---|---|---|---|---|
| [Deployment](https://sepolia.etherscan.io/tx/0xe347e63cad9a65b5ee8ef4391e22443796706b8601978f02887e073bdbb5fa45) | status 1 / 11863859 | 4699280 | 1000017 wei | 4699359887760 wei / 0.00000469935988776 ETH |
| [Anchor](https://sepolia.etherscan.io/tx/0x35bb223a497f59511b5b23b6ece4c2d53e779c38a85cde1a5a99e44157e14876) | status 1 / 11863866 | 572127 | 1000017 wei | 572136726159 wei / 0.000000572136726159 ETH |

Actual fee = receipt.gasUsed × receipt effectiveGasPrice. Estimated gas, local EVM gas and REAL_SEPOLIA_GAS are distinct. No market USD estimate or gas optimization claim is made.

Local root: `0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1`.
Read-back root: `0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1`.
ROOT_EQUALITY: PASS. BATCH_EQUALITY: PASS. EVENT_VERIFICATION: PASS.
Contract runtime bytecode, owner sender, decoded calldata, root/batch/count event, successful receipt and canonical block hash/timestamp were checked. Timestamp `2026-10-07T15:25:36.000Z` is BLOCKCHAIN_TIMESTAMP, not RFC3161/TSA.

Exactly one positive anchor was submitted initially, plus the necessary deployment. Later retries returned ALREADY_ANCHORED with the same transaction and no additional paid submissions. All three local proofs remain valid. Actual public HTTP verification reported CHAIN_ANCHOR_VERIFIED; forged/unanchored proofs do not produce a green state.

Machine-readable evidence: [TR04_REAL_EVIDENCE.json](TR04_REAL_EVIDENCE.json). Private signed transaction journals and canonical fact payloads are intentionally excluded from the public artifact. Evidence proves this bounded synthetic testnet flow, not anchoring any real student credential or council minutes.
