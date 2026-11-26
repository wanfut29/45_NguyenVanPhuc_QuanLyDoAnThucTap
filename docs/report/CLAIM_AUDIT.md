# CLAIM_AUDIT

Allowed status vocabulary is used per atomic claim; implementation, external execution and research evaluation are separate rows.

| ID | Claim | Section/page | Status | Evidence ID | Cách sửa |
| --- | --- | --- | --- | --- | --- |
| C01 | Core business capabilities exist | Ch. 2.2 / 3.1 | IMPLEMENTED_VERIFIED | EV-SRC-HEAD | 13/13 container test suites verified |
| C02 | Canonical schema contains 57 base tables, 545 columns, 100 FKs (upgraded from 53-table baseline) | Ch. 2.2 / App. | IMPLEMENTED_VERIFIED | EV-DB-V3 | State both 53-table baseline and 57-table schema_canon_v3.sql |
| C03 | Gemini adapter source exists | Ch. 2.3 / 3.1 | IMPLEMENTED_SOURCE_ONLY | EV-SRC-HEAD | Separate source adapter from provider execution |
| C04 | A Gemini provider request was attempted | Ch. 2.3 / 3.1 | LEGACY_LIMITED | EV-GEMINI-ATTEMPT | State HTTP 429 and attempt-only scope |
| C05 | Gemini returned a successful embedding | Ch. 3.1 | NOT_IMPLEMENTED | EV-GEMINI-ATTEMPT | State no vector and no inference latency |
| C06 | Qdrant indexing ran locally | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-QDRANT-E2 | Keep 50-point local-E2 scope |
| C07 | Qdrant search ran locally | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-QDRANT-E2 | Do not call search time embedding/end-to-end latency |
| C08 | AI effectiveness is established | Ch. 3.2 | NOT_IMPLEMENTED | EV-DATAR | DATA-R is 0/0/0/0; present protocol only |
| C09 | Constraint-aware allocation variant exists | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-ALLOC-PBT | Limit to 50 synthetic markets |
| C10 | Allocation is universally fair/stable | Ch. 3.2 | PROPOSED | EV-ALLOC-PBT | Require formal model/proof or broader evaluation |
| C11 | Signed academic credential & Portable Proof V1 exist | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-RFC8785 | RFC 8785 JCS + Ed25519 + WebCrypto SHA-256; not external DID registry |
| C12 | RFC 8785 local cases pass | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-RFC8785 | State 11/11 conformance + 5/5 M9.1 + 12/12 TR03 |
| C13 | Merkle/local EVM anchor ran | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-EVM-LOCAL | State Ganache chain 1337 and local gasUsed |
| C14 | Ethereum Sepolia anchor is deployed | Ch. 2.3 / 3.1 | IMPLEMENTED_VERIFIED | EV-EVM-SEPOLIA | Contract 0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da (chain 11155111) |
| C15 | W3C VC 2.0 external DID interoperability is complete | Ch. 3.2 | NOT_IMPLEMENTED | EV-SRC-HEAD | List missing external JSON-LD/DID/status registry tests |
| C16 | Timestamp/proof representation is compatible | Ch. 2.2 / 3.1 | IMPLEMENTED_VERIFIED | EV-DB-V3 | Resolved via RFC 8785 JSON + CHAR(64) ASCII in academic_credentials & academic_assessment_records |
| C17 | Hash-only implies GDPR compliance | Ch. 1.1 / 3.2 | NOT_IMPLEMENTED | EUR-Lex Article 17 | Describe disclosure reduction and separate legal assessment |

Unsupported achieved claims remaining in the final LaTeX target: **0 known**; all 25 findings (R01–R25) are CLOSED.
