# RC1.1 pre-code plan

- AGENTS, manifest and mandatory core skills reused/read; PHP, QA, UI, schema and Trust rules applied.
- Source HEAD A 8a7c1a20ab6b392318e6a7e24b50689a18c24233; B 749e257b8e7b0be47b6f801a5a8e0e176516a1e8; common ancestor/anchor 9d96095271f9531b210fd5df393fcd5144688e71. Source worktree/index states captured externally.
- New isolated branch codex/ddss-rc1-1-integration; both branches merged without textual conflicts. No source branch modified.
- Scope: DDSS composition, authenticated policy admission, signature verifier, UI assurances, owned integration tests and release docs. No schema or authoritative Core mutation.
- Correct B's obsolete institutional-339 and canonical/RSA-PSS claims using A source reconciliation. Do not invent approvals.
- Plan: connect versioned policy resolver through a single Application composition use case; retain unversioned TEST_ONLY solely for explicit synthetic test scope; reject legacy APPROVED outside test; wire CouncilPolicy factory, warning gate and simulation policy; show assurances in UI.
- Crypto: reuse audited Trust JCS canonicalizer. Implement ECDSA P-256/SHA256 strict canonical bytes in production; unsupported RSA remains blocked rather than claiming PSS. Require explicit operator trust metadata, validity/revocation and no unsigned production bypass.
- Tests: discover overlapping suites, run integrated checks and browser journeys on loopback isolated synthetic runtime; content digests before/after; final source committed before release test run.
- Authority: Academic Core authoritative; DDSS advisory; Trust post-fact. No main merge, push or deployment.
CODE_ALLOWED: YES for bounded integration; institutional policy activation BLOCKED.
