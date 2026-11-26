# CURRENT_REPORT_DISCREPANCY_AUDIT — R01–R25

Locations refer to sections/figures because pagination changes after remediation. `CLOSED` means the unsafe report claim was removed, qualified, or resolved with verified schema/runtime evidence.

| Finding | Current/legacy issue | Class | Priority | Remediation/evidence | Status |
| --- | --- | --- | --- | --- | --- |
| R01 | AI/blockchain described as fully run | OVERCLAIM | P0 | Capability/evidence split; local vs external | CLOSED |
| R02 | Polygon/Amoy in architecture | OUTDATED | P0 | No current figure retains Polygon | CLOSED |
| R03 | Gemini text-embedding-004/marketing ID | OUTDATED | P1 | Exact source model and unverified-provider qualifier | CLOSED |
| R04 | Merkle caption omitted batching | TERMINOLOGY_ERROR | P1 | Batch/root/proof caption | CLOSED |
| R05 | Small conceptual ERD called physical schema | SCHEMA_ERROR | P0 | Upgraded 57-table / 545-column / 100-FK canonical schema dictionary and 10 StarUML / 8 LaTeX DB diagrams | CLOSED |
| R06 | 500 DATA-R documents written as actual | FUTURE_AS_CURRENT | P0 | Actual 0; target separately stated | CLOSED |
| R07 | Conflicting UC ID families | ACTOR_ERROR | P1 | Canonical 67-UC registry and migration map | CLOSED |
| R08 | Enterprise absent/incomplete | ACTOR_ERROR | P1 | UC-A05/UC-M12/WF07 and registry | CLOSED |
| R09 | Microservices/API gateway claim | ARCHITECTURE_ERROR | P0 | Modular monolith and legacy page boundary | CLOSED |
| R10 | Turnitin integration claim | UNSUPPORTED | P1 | Removed; local screening is not Turnitin | CLOSED |
| R11 | 2FA/JWT/AES universal claims | UNSUPPORTED | P0 | Removed from achieved claims | CLOSED |
| R12 | Private-key upload workflow | ARCHITECTURE_ERROR | P0 | Removed; key handling left evidence-bound | CLOSED |
| R13 | Arbitrary SQL restore promised | UNSUPPORTED | P0 | CLI/restore classified and not endorsed | CLOSED |
| R14 | File count called endpoints | TERMINOLOGY_ERROR | P1 | Method+route inventory | CLOSED |
| R15 | Suite/case/page/viewport denominators mixed | TERMINOLOGY_ERROR | P1 | 13 re-executed suites reported with exact pass/total denominators | CLOSED |
| R16 | Perfect SQLi/XSS/CSRF safety | OVERCLAIM | P0 | Bounded test wording | CLOSED |
| R17 | DA proves absolute fairness/stability | OVERCLAIM | P0 | Variant/heuristic and empirical property status | CLOSED |
| R18 | Sepolia cost/result written as measured | FUTURE_AS_CURRENT | P0 | Both Ganache E2 (115,898 gas) and Ethereum Sepolia (0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da) documented with scope | CLOSED |
| R19 | W3C VC conformance inferred from signing | OVERCLAIM | P0 | Portable Proof V1 verified; lacks external DID/JSON-LD status registry | CLOSED |
| R20 | Hash alone claimed GDPR compliance | OVERCLAIM | P0 | Linkability/threat caveat and official GDPR source | CLOSED |
| R21 | EduCTX/BlockMEDC metadata/content mismatch | OUTDATED | P1 | Original sources rechecked; BlockMEDC corrected to 2024 | CLOSED |
| R22 | timestamp/proof representation assumed compatible | UNKNOWN | P1 | Resolved for E-Profile & Portable Proof V1 via RFC 8785 JCS JSON + CHAR(64) ASCII in academic_credentials & academic_assessment_records | CLOSED |
| R23 | Chapter names/order drifted from graduation-project template | TEMPLATE_ERROR | P0 | Restored mandatory four-chapter headings and section hierarchy | CLOSED |
| R24 | Fake council names and instructional front-matter placeholders | METADATA_ERROR | P0 | Removed fake names/instructions; retained blank administrative fields | CLOSED |
| R25 | Prose claimed nine ERDs and 48 class elements | COUNT_ERROR | P1 | Normalized to 8 LaTeX ERDs (10 StarUML ERDs) across 57 tables and 53 source-verified class diagram elements | CLOSED |
