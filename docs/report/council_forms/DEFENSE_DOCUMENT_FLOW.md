# DEFENSE DOCUMENT FLOW

## Luồng active

```mermaid
flowchart TD
 A[Staff tạo hội đồng và lịch] --> B[Dean duyệt lịch / eligibility Academic Core]
 B --> C[GVHD và ba thành viên nộp phiếu riêng]
 C --> D[TP1 TP2 đã duyệt; đủ phiếu; kiểm tra chênh lệch]
 D --> E[Thư ký hội đồng lập MINUTES theo snapshot]
 E --> F[Chủ tịch duyệt phiên bản biên bản]
 F --> G[Dean xác nhận căn cứ cấp khoa]
 G --> H[Dean hoặc giáo vụ chốt FINAL_RESULT và grades]
 H --> I[Khóa sửa phía server]
 E --> J[Tài liệu HTML chỉ đọc / in / PDF]
 I --> J
```

Entry: `admin/defense.php`, `admin/minutes_management.php`, `lecturer/council.php` → `lecturer/grading_form.php` → POST `lecturer/save_grading.php` (CSRF). Read/export: `lecturer/assessment_document.php` → EvaluationBridge → AssessmentDocumentQuery → workflow view authorization → bounded SQL metadata → renderer. `api/export_bm22.php` ủy quyền vào cùng route với ASSESSOR/PDF; không còn truy vấn/nhận xét/chữ ký riêng giả.

## Actor boundaries

| Actor | Xem tài liệu riêng | Viết/duyệt |
|---|---|---|
| Sinh viên | Không truy cập route hồ sơ chấm riêng; chỉ lịch cá nhân theo route sinh viên | Không ghi điểm/biên bản |
| GVHD được phân công | Xem hồ sơ được phân công | Phiếu của chính mình và TP1; không lập minutes |
| Phản biện được phân công | Xem đúng registration | Phiếu examiner của chính mình |
| Chủ tịch | Xem đúng registration | Phiếu chair; TP2 theo workflow; approve_minutes |
| Thư ký hội đồng (lecturer) | Xem đúng registration | Phiếu secretary; lập minutes |
| Giáo vụ khoa (role secretary) | Xem hồ sơ Academic Core | Chốt sau đủ phê duyệt; không thay thư ký hội đồng lập minutes |
| Dean | Xem; duyệt đúng thẩm quyền | TP/phân kỳ/chênh lệch; căn cứ faculty; chốt |
| Admin | Xem theo guard Academic Core | Không suy ra quyền chấm/chốt từ quyền xem |
| GV không được phân công / it_admin | Không xem tài liệu private theo assessment workflow | Không ghi/duyệt |

`admin/export_results.php` còn guard tổng hợp hiện hữu bao gồm it_admin; task không chứng nhận lại toàn bộ chính sách dashboard tổng hợp. Phân quyền private document khác guard của báo cáo aggregate; không gọi hai luồng tương đương.

## States / locks / identity

Không có DRAFT hoặc autosave persistent. Nộp tạo record version, không ghi đè. MINUTES SUBMITTED → approved version (APPROVED) → FINAL_RESULT tham chiếu đúng ID. Public-final projection đòi grading_status finalized, FINAL_RESULT và approved minutes đúng ID; final_score và TP1..TP4 phải khớp grades. Historical record không được ghi nhãn điểm công bố hiện hành. Quorum là xác nhận boolean, không phải hồ sơ chữ ký điểm danh.

Context lấy actor/role active từ server. Candidate registration authorization chạy trước đọc metadata. Cùng council không cho lecturer của sinh viên A xem/ghi hồ sơ B; record_id của A đặt vào request B bị từ chối. HTTP GET không ghi dữ liệu; POST sửa điểm/biên bản dùng CSRF và kiểm tra khóa transaction-side, không dựa nút disabled.

Sau grading_status finalized hoặc registration completed, workflow từ chối append thay đổi. Luồng reopen legacy có RequestGradeUnlock/ApproveGradeUnlock nhưng request hiện chỉ trả Result, không có hồ sơ yêu cầu/approved reason/audit đầy đủ; **không chứng nhận reopen-governance complete** và không mở khóa hồ sơ operational trong task.

## Integrity / signature / audit

MINUTES có content_hash và actor/approved_by/time do repository append; đây là SHA256 content record nội bộ. Không phải hash file PDF, Merkle inclusion hay blockchain anchor. Không gọi tên hiển thị là chữ ký số. Mechanism: APPROVAL_RECORD; chữ ký giấy vẫn cần quy trình của đơn vị.

Revision ledger hoạt động ở academic_assessment_records; không gọi nó là full audit_logs. Workflow/bridge không ghi audit event chuyên biệt cho export/approval; audit logging PARTIAL. Template versioning chưa triển khai.

Academic Core authoritative; AI advisory; Trust post-fact. Không sửa AI, Trust, blockchain, schema hoặc runner nghiên cứu. Bộ kiểm thử của task chỉ tạo synthetic users/topics/council/registrations/assessment và dọn đúng ID do test sở hữu.


## COMPLETE-02 superseding implementation note

Academic period: FK-backed registration/offering/council/schedule links are now implemented by migration20261007_02. Historical NULL remains UNMAPPED; no date/latest-period inference. Explicit Dean binding requires a reason and refuses cross-period/finalized mutation. Grade/result period is frozen in instance snapshot.

Active grading: one Article9 domain formula; exports consume persisted finalized score. BM2.5 conflict remains a source gap. Internal minutes now support versioned authorized draft/autosave, CAS guard, approval, frozen version2 metadata and final result. Legacy whole-session generator remains disabled without CTUT source. Standalone decision not required by supplied source; formal faculty-approved result list remains incomplete.

Unlock: existing ledger plus durable audit_logs, actual requester/approver/reason/previous result, including approved student appeal; new minutes/faculty approval required before refinalization. Existing academic admin grant preserved, IT admin/spoofed roles denied. No new unlock table.

BM22/BM23A/BM23B/BM24 source projections available via assessor document form selector, minimum mapped period + frozen instance. Blank unsupported faculty rubric/max points; no invented weights/signatures/translations. BM21 export remains disabled for incomplete source/approval field mapping; its former claim that no period schema exists is superseded.

Operational demo dataset extension NOT_RUN: official source/field capabilities not complete; owned disposable E3 fixtures only. Full classification and fresh verification in COMPLETE_02_REPORT.md; original audit below/above retained as historical evidence.


## BM25-03 current source projection

BM2.5 TEMPLATE/STRUCTURE AVAILABLE and implemented on existing `lecturer/assessment_document.php?kind=MINUTES&form=BM25` (also kind=MINUTES_DRAFT for saved draft). `grading_form.php` edits bounded `bm25_fields` narrative, reusing existing CSRF/assigned-secretary/CAS/finalized-lock gates. Draft/minutes snapshot pins CTUT_BM25 version1, source DOCX SHA and file definition SHA; old generic templates unchanged. Old documents without pinned BM25 metadata cannot acquire a fabricated retrospective BM25 instance. Current BM25 grading semantics SOURCE_CONFLICT, detailed rubric NOT_CONFIGURED_BY_FACULTY; legacy official result stays blank. Finalized Article9 result displayed separately. No schema/AI/Trust changes. See BM25_RECONCILE_03_REPORT.md for current test evidence.
