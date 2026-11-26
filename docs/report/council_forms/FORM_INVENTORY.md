# FORM INVENTORY — COUNCIL-DOCUMENT-FLOW-AUDIT-01

Baseline: `54cdf19b1518efb372670a1465694a987cacdf31`, integration/smart-thesis-final. Báo cáo nguồn hiện hành và kiểm thử local disposable; không chứng nhận toàn bộ vận hành thực tế.

READY trong bảng là **hồ sơ nội bộ có luồng dữ liệu/route hoạt động**, không đồng nghĩa mẫu chính thức của trường. Mã F là mã kiểm kê của audit, không phải mã biểu mẫu hành chính. Quy định DOCX đã được người dùng chọn làm chuẩn dự án; dấu “Dự thảo” không được biến thành tuyên bố ban hành chính thức.

Nguồn quy định: `src/Quy định thực hiện ĐA-KL-TT_lấy ý kiến (1).docx`; phụ lục `src/biểu mẫu đính kèm quy định thực hiện ĐA,KLTN,TTTNKNKN (1).docx`. “Bien ban cham bao cao tot nghiep (Hoi dong)” mang tên cơ sở khác, không dùng thay mẫu CTUT. Giấy giới thiệu thực tập không phải biên bản bảo vệ.

## Kiểm kê

| ID | Tài liệu/mục đích | Route | Template/service | Tables/record | Actor/edit | In/export/test | Phân loại |
|---|---|---|---|---|---|---|---|
| F01 | Danh sách/phân công hội đồng hiện hành | admin/council-scheduler.php; admin/defense.php | DefenseBridge; SqlDefenseCouncilRepository | defense_councils; defenses; defense_council_members | staff lập; Dean duyệt lịch | UI; không có bản BM chính thức | PARTIAL |
| F02 | Lịch bảo vệ của sinh viên | student/defense-schedule.php | DefenseBridge | registrations; defenses | SV chỉ xem lịch của mình | UI | PARTIAL |
| F03 | Phiếu GVHD nội bộ | lecturer/grading_form.php; lecturer/assessment_document.php?kind=ASSESSOR; api/export_bm22.php | AcademicAssessmentWorkflow; AssessmentDocumentQuery; AssessmentDocumentRenderer | academic_assessment_records ASSESSOR(supervisor) | GVHD nộp; người xem được workflow cho phép | HTML/in/PDF đã kiểm thử | READY |
| F04 | Phiếu phản biện nội bộ | lecturer/grading_form.php; assessment_document.php?kind=ASSESSOR&record_id=... | Cùng dịch vụ F03 | academic_assessment_records ASSESSOR(examiner) | Phản biện được phân công nộp | HTML/in/PDF cùng renderer; HTTP ghi phiếu đã kiểm thử | READY |
| F05 | Phiếu chủ tịch/thư ký nội bộ | lecturer/grading_form.php; assessment_document.php?kind=ASSESSOR&record_id=... | Cùng dịch vụ F03 | academic_assessment_records ASSESSOR(chair/secretary) | Thành viên đúng vai trò nộp | HTML/in/PDF cùng renderer; HTTP ghi phiếu đã kiểm thử | READY |
| F06 | TP1 và phê duyệt đề cương | lecturer/grading_form.php; lecturer/save_grading.php | AcademicAssessmentWorkflow | academic_assessment_records TP1 | GVHD nộp; Dean duyệt | Có trong bản in hồ sơ; chưa có mẫu riêng | PARTIAL |
| F07 | TP2 và phê duyệt đánh giá đề cương | lecturer/grading_form.php; lecturer/save_grading.php | AcademicAssessmentWorkflow | academic_assessment_records TP2 | Chủ tịch/đánh giá thực tập độc lập nộp; Dean duyệt | Có trong bản in hồ sơ; chưa có mẫu riêng | PARTIAL |
| F08 | Giải trình chênh lệch điểm | lecturer/grading_form.php; lecturer/save_grading.php | AcademicAssessmentWorkflow | academic_assessment_records DISCREPANCY | Vai trò theo workflow; Dean duyệt | Có trong hồ sơ; chưa có mẫu riêng | PARTIAL |
| F09 | Biên bản từng sinh viên nội bộ | admin/defense.php → lecturer/assessment_document.php; grading_form.php; save_grading.php | AssessmentDocumentQuery; AssessmentDocumentRenderer; views/assessment_document.php | academic_assessment_records MINUTES; FINAL_RESULT; grades | Thư ký hội đồng lập; Chủ tịch duyệt; Dean/cán bộ giáo vụ chốt theo workflow | HTML/in/PDF; đã kiểm thử nhiều trang | READY |
| F10 | Căn cứ phê duyệt cấp khoa | lecturer/grading_form.php; lecturer/save_grading.php | AcademicAssessmentWorkflow | academic_assessment_records FACULTY_APPROVAL | Dean ghi reference/xác nhận | Lưu căn cứ; chưa sinh quyết định/biên bản cấp khoa | PARTIAL |
| F11 | Kết quả cuối công bố | lecturer/grading_form.php; assessment_document.php | AcademicAssessmentWorkflow; AssessmentDocumentQuery | FINAL_RESULT; grades; registrations.grading_status | Dean/cán bộ giáo vụ chốt; tài liệu chỉ đọc | Snapshot kết quả có trong biên bản; chưa có quyết định chính thức riêng | PARTIAL |
| F12 | Biên bản toàn phiên/toàn hội đồng | Không có route active | DocumentGeneratorService::generateCouncilMinutes throws NOT_IMPLEMENTED | Không có bản ghi biên bản cấp phiên | Chưa xác lập luồng | Không sinh placeholder | NOT_IMPLEMENTED |
| F13 | BM2.1 PDF theo đợt/học kỳ | admin/export_center.php; api/export_bulk.php type=councils | DocumentGeneratorService::generateCouncilListBM21 chặn mapping thiếu | registrations không có round_id | Staff thấy thông báo thiếu; API 409 | Không xuất được; đã kiểm thử fail-closed | PARTIAL |
| F14 | BM1.3 danh sách đề nghị hội đồng chính thức | Phụ lục DOCX; không thấy route xuất đúng mẫu | Không có template active tương ứng | Thiếu quan hệ kỳ học cho hồ sơ | Không xác lập | Không | NOT_IMPLEMENTED |
| F15 | BM2.5 cấu trúc nguồn | assessment_document.php?kind=MINUTES&form=BM25; grading_form.php | bm25_source_v1.php; Bm25SourceContract | MINUTES_DRAFT/MINUTES JSON bm25_fields + frozen template | Thư ký được phân công sửa nội dung; Chủ tịch duyệt APPROVAL_RECORD | HTML/in/PDF; điểm BM2.5 trống SOURCE_CONFLICT; điểm hệ thống Điều9 riêng | PARTIAL |
| F16 | Prototype CKEditor biên bản | ck_editor_minutes.php: HTTP 404; save_minutes.php không tồn tại | Prototype có placeholder năm/lưu; không có luồng active | Không có persistence active | Không cho HTTP | Không coi nút browser print là PDF thực | IMPLEMENTED_NOT_WIRED |
| F17 | Bảng tổng hợp kết quả XLSX | admin/export_results.php | ExcelService / PhpSpreadsheet | grades; registrations.grading_status; users; topics | Dean/secretary/admin/it_admin theo guard hiện hữu | XLSX thật; chặn tự suy điểm chưa chốt; chưa đủ biểu mẫu/TP theo quy định | PARTIAL |
| F18 | BM2.3/BM2.4 phiếu chính thức đúng phụ lục | Phụ lục DOCX; F04/F05 là phiếu nội bộ | Không có template active đúng phụ lục | Nguồn có điểm/nhận xét tổng; thiếu rubric chi tiết | Chưa xác lập | Không tuyên bố phiếu nội bộ đúng mẫu chính thức | NOT_IMPLEMENTED |

## Trạng thái và tổng số

18 tài liệu/nhóm mẫu: READY 4; PARTIAL 9; IMPLEMENTED_NOT_WIRED 1; BROKEN 0; NOT_IMPLEMENTED 4. BROKEN 0 là trạng thái sau sửa của các route trong phạm vi; không khẳng định toàn hệ thống không lỗi. Defect ban đầu: nút minutes đọc cột không tồn tại, BM21 join round_id không tồn tại, BM22 đọc các cột/nhận xét/chữ ký không có nguồn, export councils trả rỗng, export Excel suy điểm cuối từ điểm lẻ. Các đường xuất này đã thay bằng dữ liệu có nguồn hoặc chặn rõ.

Hồ sơ ASSESSOR: SUBMITTED, có phiên bản thay thế trước khóa. MINUTES: SUBMITTED → APPROVED → gắn FINAL_RESULT; chỉ đọc sau grading_status finalized. TP1/TP2/DISCREPANCY: có bản nộp và duyệt; FACULTY_APPROVAL: căn cứ do Dean xác nhận. Các nhãn NOT_READY/HISTORICAL_RECORD/FINALIZED_AND_LOCKED là projection, không phải enum lifecycle mới. Không có DRAFT autosave bền vững hoặc workflow của tài liệu toàn phiên.

## Evidence source

- `src/modules/Evaluation/Application/AcademicAssessmentWorkflow.php:131` quyền xem; `:161` khóa sửa; `:222` căn cứ cấp khoa; `:246` FINAL_RESULT.
- `src/modules/Evaluation/Presentation/EvaluationBridge.php:68` adapter route tài liệu.
- `src/admin/defense.php:225` nút xem/in thực; `src/lecturer/grading_form.php:24` liên kết hồ sơ; `:53` liên kết từng phiên bản.
- `src/modules/Evaluation/Infrastructure/SqlAssessmentDocumentMetadataRepository.php:11` metadata không tự suy kỳ học; `:13` hội đồng theo registration.
- `src/modules/Evaluation/Application/AssessmentDocumentQuery.php:9` quyền trước metadata; `:24` đối chiếu điểm; `:36` lịch sử khác công bố; `:47` phiếu gắn snapshot.
- `src/lecturer/assessment_document.php:8` GET only; format html/pdf và cache private.

Template version chính thức chưa có; record version/policy version không được gọi là version của mẫu hành chính.


## COMPLETE-02 current addendum (2026-10-07)

The preceding audit is a historical baseline. This section supersedes its current-state claims. Counts classify the same 18 groups, not 18 separate institutional BM numbers. READY continues to mean a working internal record, never an official-template certification.

| ID | Requirement | Current status | Exact limitation/implementation |
|---|---|---|---|
| F01 | OPTIONAL | PARTIAL | Existing defense roster UI; not the institutional faculty council roster. |
| F02 | OPTIONAL | PARTIAL | Own-student schedule UI. |
| F03 | REQUIRED_BY_CURRENT_REGULATION | READY | Internal supervisor record; BM2.2 source projection partial rubric. |
| F04 | REQUIRED_BY_CURRENT_REGULATION | READY | Internal examiner record; BM2.3a source narrative supported. |
| F05 | REQUIRED_BY_CURRENT_REGULATION | READY | Internal chair/secretary records; BM2.4 partial rubric. |
| F06 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | TP1 approved facts; standalone school sheet unavailable. |
| F07 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | TP2 approved facts; standalone school sheet unavailable. |
| F08 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | Required conditionally on spread>2; documented explanation stored. |
| F09 | REQUIRED_BY_CURRENT_REGULATION | READY | Internal student minutes, draft/review/final snapshot; not BM2.5. |
| F10 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | Faculty approval reference; authoritative faculty approval instrument/identity not represented. |
| F11 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | Finalized result record; separate decision not required by supplied source, official faculty result list incomplete. |
| F12 | UNKNOWN | SOURCE_TEMPLATE_REQUIRED | No CTUT whole-session minutes structure or requirement established by supplied source. |
| F13 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | BM2.1 source available; authority/header/approval field mapping incomplete, legacy generator disabled. |
| F14 | REQUIRED_BY_CURRENT_REGULATION | NOT_IMPLEMENTED | BM1.3 faculty council nomination list; cannot substitute defense_councils for faculty authority. |
| F15 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | BM2.5 template/structure AVAILABLE and implemented; grading semantics SOURCE_CONFLICT; faculty rubric/allocation NOT_PROVIDED. |
| F16 | LEGACY | NOT_IMPLEMENTED | Old CKEditor prototype remains intentionally HTTP-disabled. |
| F17 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | Actual XLSX finalized-only results, incomplete institutional aggregate fields. |
| F18 | REQUIRED_BY_CURRENT_REGULATION | PARTIAL | BM2.3a/b and BM2.4 source projections; faculty rubric allocations not supplied. |

Current totals after BM25-03: 18 discovered; 14 required groups (F08 conditional); READY4, PARTIAL11, NOT_IMPLEMENTED2, SOURCE_TEMPLATE_REQUIRED1 (F12 only). OPTIONAL2, UNKNOWN1, LEGACY1. English title NOT_SUPPORTED and not required by supplied forms. Whole-session minutes SOURCE_TEMPLATE_REQUIRED; separate final-result decision NOT_REQUIRED by the supplied Articles9/10 (faculty-approved result list remains required and partial).

Source projections BM22/BM23A/BM23B/BM24 preserve source sections and blank unsupported fields; they are not all complete official rubric forms. Formal effective/approved institutional template identity remains unavailable. See COMPLETE_02_REPORT.md and GRADING_FORMULA_TRACE.md.


## BM25-03 classification correction

BM25_TEMPLATE=AVAILABLE; BM25_STRUCTURE=AVAILABLE/IMPLEMENTED; BM25_FORMULA=SOURCE_CONFLICT; BM25_RUBRIC=FACULTY_SOURCE_REQUIRED; FACULTY_SCORE_ALLOCATION=NOT_PROVIDED. BM2.5 itself is **not** SOURCE_TEMPLATE_REQUIRED. Source-backed sections1–6, source score tables/formula text, narrative blocks and signature areas are preserved on existing routes. Source maximum10/5 merged research-table cells are transcribed from DOCX, not an invented faculty rubric. Legacy source score fields stay blank/read-only; no cross-source TP renaming. Separate SYSTEM FINAL RESULT — ARTICLE9 consumes already finalized domain result. BM25_OFFICIAL_READY=NO.
