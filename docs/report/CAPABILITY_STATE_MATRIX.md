# CAPABILITY_STATE_MATRIX

The inventory retains 20 business capabilities and adds 10 atomic AI/allocation/trust component rows. Implementation/source presence and runtime/evidence state are independent; a failed external request is not successful execution and local E2 is distinguished from Sepolia testnet deployment.

| Capability | Name | Area | Implementation/source status | Runtime/evidence status | Evidence IDs | UC/scope | Limitation |
| --- | --- | --- | --- | --- | --- | --- | --- |
| CAP-01 | Identity and session | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-ID-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-02 | Academic configuration | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-ACA-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-03 | Topic lifecycle | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-TOP-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-04 | Registration | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-REG-01..04 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-05 | Constraint-aware allocation | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-REG-05..06 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-06 | Progress and submission | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-SUB-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-07 | Defense councils/scheduling | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-DEF-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-08 | Evaluation and appeal | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-EVA-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-09 | Enterprise internship B2B | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-ENT-* | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-10 | Reporting/notifications | Core | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-OPS-01..04 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-11 | ERP/M2M integration | Core | SOURCE_PRESENT | SOURCE_ONLY | EV-SRC | UC-OPS-05 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-12 | Public verification | Core/Trust | SOURCE_PRESENT | SOURCE_ONLY | EV-SRC | UC-OPS-09 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-13 | RSA/TSA document integrity | Core/Trust | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-OPS-09 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-14 | Gemini embedding adapter | AI | PROTOTYPE_SOURCE | NOT_RUN | EV-SRC | research | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-15 | Qdrant vector retrieval | AI | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | research | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-16 | Semantic recommendation | AI | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | UC-TOP/REG support | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-17 | Research effectiveness evaluation | AI | PROTOCOL_ONLY | NOT_RUN | EV-SRC | RQ1/RQ2 | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-18 | Signed academic credential | Trust | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | TRUST-B | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-19 | Merkle batch and local EVM anchor | Trust | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC; EV-TEST | TRUST-C/D local | See endpoint/master traceability; verification remains version- and environment-scoped |
| CAP-20 | Sepolia public anchoring & Portable Proof V1 | Trust | SOURCE_PRESENT | EXTERNAL_VERIFIED | EV-SRC; EV-TEST | TRUST-C/D external | See endpoint/master traceability; verification remains version- and environment-scoped |
| AI-01 | Gemini adapter source | AI | SOURCE_PRESENT | SOURCE_ONLY | EV-SRC-HEAD | Research support | Provider success is a separate row |
| AI-02 | Gemini provider request | AI | SOURCE_PRESENT | FAILED_HTTP_429 | EV-GEMINI-ATTEMPT | Research support | Attempt reached provider; no vector |
| AI-03 | Gemini provider response/embedding | AI | SOURCE_PRESENT | NOT_RUN_SUCCESSFULLY | EV-GEMINI-ATTEMPT | Research support | No embedding or inference latency |
| AI-04 | Qdrant indexing | AI | SOURCE_PRESENT | LOCAL_VERIFIED | EV-QDRANT-E2 | Research support | 50 points, local E2 |
| AI-05 | Qdrant search | AI | SOURCE_PRESENT | LOCAL_VERIFIED | EV-QDRANT-E2 | Research support | Search latency only |
| ALLOC-01 | Constraint-aware allocation variant | Allocation | SOURCE_PRESENT | LOCAL_VERIFIED | EV-ALLOC-PBT | UC-REG-05 | 50 synthetic markets; no universal proof |
| TRUST-01 | Signed academic credential & Portable Proof V1 | Trust | SOURCE_PRESENT | LOCAL_VERIFIED | EV-SRC-HEAD; EV-RFC8785 | TRUST-B | RFC 8785 JCS + Ed25519 + WebCrypto SHA-256 portable bundle; not full external DID/VC registry |
| TRUST-02 | Merkle/local EVM anchor | Trust | SOURCE_PRESENT | LOCAL_VERIFIED | EV-EVM-LOCAL | TRUST-C/D | Ganache chain 1337 (deploy 604,966 gas, anchorBatch 115,898 gas) |
| TRUST-03 | Ethereum Sepolia anchor | Trust | SOURCE_PRESENT | EXTERNAL_VERIFIED | EV-EVM-SEPOLIA | TRUST-C/D external | Sepolia chain 11155111 contract 0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da |
| TRUST-04 | W3C VC external DID/JSON-LD registry | Trust | PROTOCOL_ONLY | NOT_VERIFIED | EV-SRC-HEAD | TRUST-B | Local Portable Proof V1 verified; external DID/JSON-LD status registry not claimed |
