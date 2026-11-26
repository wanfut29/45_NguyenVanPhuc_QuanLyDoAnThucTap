# Trust network configuration

Active product target: Ethereum Sepolia, chain ID **11155111**. Base Sepolia (84532), mainnet, local EVM and other networks are rejected before signing/broadcast. HTTPS RPC uses TLS verification. Endpoint and key come only from server configuration; no browser/user request may override them.

Required server-private runtime environment:

```dotenv
SEPOLIA_RPC_URL=<operator configured HTTPS RPC>
SEPOLIA_PRIVATE_KEY=<dedicated test wallet secret; never commit>
SEPOLIA_EXPECTED_WALLET_ADDRESS=<expected public address>
SEPOLIA_CONTRACT_ADDRESS=<verified AcademicAnchor deployment>
TRUST_NODE_BINARY=<absolute Node executable>
TRUST_ANCHOR_EVIDENCE_DIR=<persistent private directory outside web root>
TRUST_CREDENTIAL_REFERENCE_KEY=<existing stable opaque-reference key for issued credentials>
TRUST_MAX_FEE_WEI=1000000000000000
```

Existing aliases EVM_RELAYER_PRIVATE_KEY / ANCHOR_CONTRACT_ADDRESS remain supported. Do not set conflicting aliases. Default maximum fee is 0.001 test ETH per transaction; estimate × bounded gas margin × fee cap and current balance are checked before signing. The setting cannot exceed that cap. No alternate network or simulated receipt fallback exists.

Use a stable reference key shared by issuance projection and verification. Credential index IDs are opaque derived references; changing this key makes old mappings unavailable rather than falsely matching them. Protect/backup the runtime evidence directory (0700, files 0600) and run worker/read-only verifier with the authorized service account. Do not place it under src, uploads or public web storage.

Tooling: `npm ci --prefix tools/trust`, then `npm run compile --prefix tools/trust`; deploy only after local test passes. One Node/ethers signer is called by the PHP port adapter; controllers never call a signer directly. CLI: `php src/scripts/trust/anchor_finalized.php --operation=preflight`; deploy uses --operation=deploy and a locked persistent deployment journal. Existing configured contracts must match expected runtime bytecode. Persisted deployment address is reused when no explicit address is configured.

Academic worker example: `php src/scripts/trust/anchor_finalized.php --operation=anchor --batch-id=<positive stable batch> --credential-ids=<1-to-5 issued credential IDs>`. This does not issue credentials. --synthetic is an explicitly marked engineering fixture mode, never a route parameter or a real student record substitute.

The measured verification used an ephemeral environment key; no key was written into source, DB, docs or committed env. The real proof endpoint used host PHP because the disposable Docker bridge lacked external DNS/connectivity. The staging app must have its own verified RPC connectivity and persistent runtime configuration before operational use; no deployment to the existing demo or production was made.

Official API/compiler references: [ethers JSON-RPC providers](https://docs.ethers.org/v6/api/providers/jsonrpc/), [ethers v6 transaction/receipt APIs](https://docs.ethers.org/v6/single-page/), [Solidity standard JSON compiler](https://docs.soliditylang.org/en/latest/using-the-compiler.html), [Ethereum Sepolia network configuration](https://github.com/ethereum-lists/chains/blob/master/_data/chains/eip155-11155111.json).
