# Regulatory source matrix

Reviewed 2026-10-30. Source identity, project adoption and institutional validity are separate questions.

| Document | Evidence actually inspected | Content / scope supported | Issuer / signatory | Effective date / amendments | Assessment |
|---|---|---|---|---|---|
| 336/QĐ-ĐHKTCN, 03/04/2025 | Local draft p18 and institutional publications citing it, including Decision 422 dated 12/05/2025 | Metadata identifies a university undergraduate training regulation; no direct GPA/quota clause from 336 was retrieved | References attribute it to the university Rector; original signed 336 not inspected | Not verified; no complete amendment/replacement register obtained | CORROBORATED_METADATA_ONLY; original institution source BLOCKED |
| 339/QĐ-ĐHKTCN, 03/04/2025 — local file | DOCX paragraphs 7-14, 24-25, 46-47; explicit draft marks at p9-11 dated 09/04/2025 | Local draft about graduation projects/theses/internships; not proof of issued regulation | Typed Rector/signatory block (Huỳnh Thanh Nhã) is not signature verification | Draft claims effect on signing and replacement of 407/2021; not independently confirmed | DRAFT_CONFIRMED; identifier/title CONFLICTING with public curriculum references |
| 339/QĐ-ĐHKTCN, 03/04/2025 — public references | [Food technology curriculum category](https://khoacntp.ctuet.edu.vn/chuyen-muc/chuong-trinh-dao-tao/) and search-indexed institutional curriculum PDF | Public references associate this identifier with 2025 curricula; this conflicts with treating the local draft title as verified promulgation | University publication; original decision and authentic signature not inspected | Applicability/effect/amendments not established by category listing | SOURCE_CONFLICT; do not substitute this curriculum for graduation policy |
| 345/QĐ-ĐHKTCN, 08/04/2025 | [Mechanical faculty notice](https://khoaktck.ctuet.edu.vn/thong-bao-ke-hoach-thuc-hien-do-an-tot-nghiep-thuc-tap-tot-nghiep-khoa-2022-2026/) | Faculty's 2022-2026 cohort notice cites Article 3 and corroborates GPA 2.8/2.2 and conduct categories for that scope | Faculty notice; original university decision/signature not inspected | Notice's plan is not proof of decision-wide effective date or current amendments | CORROBORATED_NOTICE_ONLY; full 345 source BLOCKED |

Further corroboration: [university-published Decision 422](https://phongdbcl.ctuet.edu.vn/wp-content/uploads/2025/07/422-qd-dhktcn-quyetdinh-banhanhquydinh-tochucthi-kiemtra-danhgiahocphan-20250731032059-e.pdf) cites 336 as training regulation; it does not replace the original 336 or authenticate the local 339 draft. [Curriculum PDF](https://khoakhxh.ctuet.edu.vn/wp-content/uploads/2025/07/CHUONG-TRINH-DAO-TAO-2025.pdf) was searchable but full retrieval failed due its approximately 39.5 MB size; no signature/page-level verification is claimed.

Bounded institution-domain searches for the exact 336/339/345 identifiers were performed. No absence-of-results claim establishes that a decision or amendment does not exist. Replacement/amendment status remains UNKNOWN until an authoritative register/original is supplied. No public student roster or personal data link was opened.

## Local source integrity
- Path: `src/Quy định thực hiện ĐA-KL-TT_lấy ý kiến (1).docx` (unchanged).
- Actual byte SHA-256: `48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35`.
- Previous policy JSON hash: `8d39c57102a83b4c5e6f708192a3b4c5d6e7f8a94f63b81d20e57c49a01b62f8`; it does not match the audited file. This is a detected mismatch, not proof of intent or a recovered alternative document.
- 328 body paragraphs extracted, including table text and textboxes; header/footer parts inspected. Draft labels are body text, not an inference from the filename. The DOCX was neither edited nor reissued. No page-number claim is made from XML paragraph indices.
- Source approval, date, authority and supersession statements in this DOCX are draft claims until original issuance is verified.

## Scope-sensitive clause findings from the draft
| Clause / paragraph locator | Observed meaning | Consequence for DDSS |
|---|---|---|
| Art 3.2, p64-69 | Thesis GPA 2.8 + conduct Tốt + research aptitude; internship GPA 2.2 + conduct Khá; institutional assignment/exception workflow; work-study treatment differs | Necessary registration conditions only, not autonomous eligibility/defense admission. Do not infer conduct category from numeric points without a reviewed mapping. |
| Art 5.1, p96-99 | Supervisor degree/expertise requirements and supervisor/student close-relative restriction | Does not by itself establish a Doctoral chair minimum or an all-council-member kinship rule. Missing relationship evidence is NOT_VERIFIABLE. |
| Art 5.2 table, p100-135 | Limits per supervisor per academic council; separate full-time and part-time columns | Full-time GS/GVCC 9/18; PGS/TS/GVC 6/12; ThS 3/6. Part-time corresponding values 6/12, 4/8, 2/4. Do not equate council with round automatically. |
| Art 5.2b, p135 | Changed limits/visiting or enterprise supervisors require faculty proposal and Rector decision | No unlimited individual override. Unknown employment/rank or unproven exception remains unavailable. |
| Art 6.1, p137 | 10-12 weeks from assignment decision | Not a rolling SLA threshold or automatically derived deadline. |
| Art 7, p144-150 | Defense conditions include conduct/completion/integrity/supervisor confirmation and attendance | Separate from registration GPA criteria and the DB `thesis_eligible` flag. |
| Art 8.1, p152-153 | Official submission deadline is communicated; justified extension is bounded by seven WORKING days and decided by the faculty council | Does not authorize a seven-calendar-day early warning or automatic deadline extension. |
| Art 8.2, p154 | Seven days after successful defense for corrected submission | Separate post-defense calendar-day obligation, not early warning. |
| Art 9.1, p160-165 | Thesis board has three specified roles; secretary belongs to the managing faculty; supervisor excluded from the entire board | Require role/membership evidence; do not restrict supervisor exclusion to a subset of configured roles. |
| Art 9.2, p167 | Internship is evaluated by supervisor/reviewer without a thesis board | Do not manufacture a 3/5-person board for TTTN. |
| Art 9.3, p168 | Board/reviewer list prepared before the end of the project | Another distinct seven-day rule; not a risk escalation threshold. |

These are observed draft clauses, not an institutional validity determination. The source conflict was not resolved by replacing the project's chosen framework with 345 or by guessing an effective date.
