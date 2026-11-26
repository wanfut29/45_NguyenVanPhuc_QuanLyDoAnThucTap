# Trust failure and retry

Academic Core is committed independently. The CLI worker never updates grades, council decisions, internship approval, graduation or credential lifecycle. Failure changes only derived Trust evidence.

States: LOCAL_ONLY → ANCHOR_PENDING → VERIFIED_ON_CHAIN. Transport/receipt failure is ANCHOR_FAILED; conflicting batch/root is ANCHOR_CONFLICT. Public read-only verification distinguishes LOCAL_PROOF_VALID, NOT_ANCHORED, CHAIN_ANCHOR_VERIFIED, CHAIN_UNAVAILABLE and CHAIN_MISMATCH.

Before submission, the worker freezes the batch root/count/proofs and validates finalized source facts. It checks batch/root uniqueness locally and on the contract, chain 11155111, bytecode, owner, estimate, fee bound and balance. A process-wide flock prevents simultaneous local writers. Contract owner-only batch uniqueness protects independently against concurrent conflicting transactions.

The signer persists and fsyncs the signed transaction hash/nonce/raw intent before broadcast. On retry it first asks for receipt, pending transaction and root/batch state; it reuses the exact signed transaction on ambiguous failure. It never silently allocates another nonce. A receipt timeout remains pending. A mined failed receipt remains failed; changing a finalized batch or silently overwriting a journal is forbidden. Corrupted/conflicting journals fail closed and require operator recovery; no reset/clean operation is provided.

A same batch/root already on chain returns ALREADY_ANCHORED only after fresh receipt/event/state verification. Same batch/different root fails ANCHOR_CONFLICT. A root indexed to a different batch is also rejected locally to preserve the original proof evidence. Read-back verifies canonical block hash, sender, decoded anchor calldata, root/batch/count event and commitment equality before persisting VERIFIED_ON_CHAIN.

Persisted evidence alone does not make a green UI: verification repeats read-only contract checks and associates the current finalized fact with its canonical leaf/proof. On RPC outage local proof validity remains independent, with CHAIN_UNAVAILABLE. Unanchored proofs and simulated adapters cannot become Sepolia evidence.

Back up the private journal and opaque fact index; do not discard pending transaction state after a crash. Recovery must preserve evidence and verify chain state before any resubmission. Ethereum BLOCKCHAIN_TIMESTAMP is separate from unchanged RFC3161 TSA verification. No rollback of Academic Core and no default paid retry loop is introduced.
