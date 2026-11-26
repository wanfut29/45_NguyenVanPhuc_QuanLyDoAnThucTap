# FIELD MAPPING

CSV đồng hành: `FORM_FIELD_MAPPING.csv`. Tất cả nguồn dưới đây đã đối chiếu canonical/runtime schema; không có migration trong task. Không có mapping học kỳ/năm học authoritative cho registration; không tự nối bằng khoảng thời gian.

| Form | Field | Nguồn | Cách điền | Actor | Required | Fallback | Hardcode nghiệp vụ | Giới hạn |
|---|---|---|---|---|---|---|---|---|
| F03-F11 | student_name/student_code/class | users qua registrations.student_id | automatic | authorized viewer | YES | Chưa được lưu | NO | Identity hiện hành, không frozen identity snapshot |
| F03-F11 | topic_title VI | topics.title qua registrations.topic_id | automatic | authorized viewer | YES | Chưa được lưu | NO | Không serialize toàn DB row |
| F03-F11 | topic_title EN | NONE | unrepresentable | NONE | official template gap | Thông báo schema chưa hỗ trợ | NO | SCHEMA_CAPABILITY_GAP; không dịch bằng AI |
| F03-F11 | supervisor | registrations.lecturer_id → users | automatic | authorized viewer | YES | Chưa được lưu | NO | Assignment ID từ snapshot khi có |
| F03-F11 | council members | snapshot.assigned; defense_council_members | automatic | authorized viewer | YES | Chưa được lưu | NO | chair/secretary/examiner; tên người dùng hiện hành |
| F03-F11 | evaluation date | record.content.summary.evaluation_at / authorized workflow | automatic | authorized viewer | YES | Chưa được lưu | NO | Không lấy ngày export làm ngày bảo vệ |
| F03-F11 | council name/location | defenses.council_id → defense_councils; defenses.location | automatic | authorized viewer | YES | Chưa được lưu | NO | Thông tin hiện hành được gắn nhãn rõ |
| F03-F11 | semester/academic_year | NONE; registrations không có round_id | unrepresentable | NONE | official template gap | Chưa được lưu | NO | Không chọn đợt hiện hành hoặc suy từ ngày |
| F03-F05 | individual score/remark | ASSESSOR.content.score/remark | manual validated | assigned own lecturer role | YES | Không tạo phiếu thay người chấm | NO | Score 0..10; declaration theo workflow |
| F09 | TP1 TP2 TP3 TP4 final | selected MINUTES.summary.score; FINAL_RESULT snapshot + grades cross-check | automatic | read only | YES | Chưa có biên bản | NO | Không áp dụng component → NULL, không 0 giả |
| F09 | discussion/conclusion | MINUTES.content.remark | manual | assigned council secretary | YES | Chưa có biên bản | NO | Free text; chưa có cột hỏi đáp/kết luận riêng |
| F09 | quorum | MINUTES.content.quorum_confirmed | manual confirmed | assigned council secretary | YES | Không cho tạo nếu thiếu | NO | Không có danh sách ký điểm danh thực |
| F09 | approval identity/time | approved_by; approved_ts; content.approval_remark | automatic/manual approval | assigned chair | YES | Chưa duyệt | NO | APPROVAL_RECORD không phải chữ ký số |
| F09 | linked assessor inputs | MINUTES.summary.inputs → exact record IDs | automatic | read only | YES | Không suy từ latest sau chốt | NO | Multi-student isolation và phiên bản |
| F10 | faculty decision reference | FACULTY_APPROVAL.content | manual confirmed | Dean | YES | Chặn chốt nếu thiếu | NO | Không sinh quyết định giả |
| F11 | published status | registrations.grading_status + FINAL_RESULT | automatic | Dean/secretary finalization | YES | Chưa chốt điểm | NO | HTML/PDF đối chiếu tất cả TP với grades |
| F17 | official final result | grades.final_score iff registrations.grading_status=finalized | automatic | export guards existing | YES | Chưa chốt điểm | NO | Không tính trung bình component trong export |
| F12-F15-F18 | official rubric/session/question/signature fields | NONE for missing structured fields | unrepresentable | NONE | YES for official template | NOT_IMPLEMENTED | NO | Không thêm schema trong task |

Source evidence: `SqlAssessmentDocumentMetadataRepository.php:11`, `AssessmentDocumentQuery.php:24`, `:47`, template `views/assessment_document.php:16`. Các đường dẫn đầy đủ cùng thuộc `src/modules/Evaluation/`. Công thức Điều 9 đã chọn làm chuẩn tiếp tục do AcademicAssessmentWorkflow tính; renderer không tính lại hoặc đưa điểm AI vào kết quả.

Phụ lục BM2.5 có công thức khác Điều 9 đang được dự án áp dụng. Đây là RULE/TEMPLATE_CONFLICT, không tự thay công thức đã được phê duyệt bằng mẫu phụ lục. Cần quyết định nghiệp vụ riêng trước khi chứng nhận bộ BM chính thức.


## COMPLETE-02 superseding implementation note

Academic period: FK-backed registration/offering/council/schedule links are now implemented by migration20261007_02. Historical NULL remains UNMAPPED; no date/latest-period inference. Explicit Dean binding requires a reason and refuses cross-period/finalized mutation. Grade/result period is frozen in instance snapshot.

Active grading: one Article9 domain formula; exports consume persisted finalized score. BM2.5 conflict remains a source gap. Internal minutes now support versioned authorized draft/autosave, CAS guard, approval, frozen version2 metadata and final result. Legacy whole-session generator remains disabled without CTUT source. Standalone decision not required by supplied source; formal faculty-approved result list remains incomplete.

Unlock: existing ledger plus durable audit_logs, actual requester/approver/reason/previous result, including approved student appeal; new minutes/faculty approval required before refinalization. Existing academic admin grant preserved, IT admin/spoofed roles denied. No new unlock table.

BM22/BM23A/BM23B/BM24 source projections available via assessor document form selector, minimum mapped period + frozen instance. Blank unsupported faculty rubric/max points; no invented weights/signatures/translations. BM21 export remains disabled for incomplete source/approval field mapping; its former claim that no period schema exists is superseded.

Operational demo dataset extension NOT_RUN: official source/field capabilities not complete; owned disposable E3 fixtures only. Full classification and fresh verification in COMPLETE_02_REPORT.md; original audit below/above retained as historical evidence.


## BM25-03 current source projection

BM2.5 TEMPLATE/STRUCTURE AVAILABLE and implemented on existing `lecturer/assessment_document.php?kind=MINUTES&form=BM25` (also kind=MINUTES_DRAFT for saved draft). `grading_form.php` edits bounded `bm25_fields` narrative, reusing existing CSRF/assigned-secretary/CAS/finalized-lock gates. Draft/minutes snapshot pins CTUT_BM25 version1, source DOCX SHA and file definition SHA; old generic templates unchanged. Old documents without pinned BM25 metadata cannot acquire a fabricated retrospective BM25 instance. Current BM25 grading semantics SOURCE_CONFLICT, detailed rubric NOT_CONFIGURED_BY_FACULTY; legacy official result stays blank. Finalized Article9 result displayed separately. No schema/AI/Trust changes. See BM25_RECONCILE_03_REPORT.md for current test evidence.
