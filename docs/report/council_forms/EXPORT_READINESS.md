# EXPORT READINESS

## Tình trạng

- Print preview / HTML print / PDF: PASS cho hồ sơ nội bộ MINUTES và supervisor ASSESSOR đã kiểm chứng qua HTTP. Các ASSESSOR role còn lại dùng cùng projection/template; không tuyên bố đã kiểm ảnh từng role PDF.
- DOCX: NOT_IMPLEMENTED; request format=docx trả400, không trả HTML gắn đuôi .docx.
- XLSX: file thật PhpSpreadsheet, hai synthetic registrations cùng council: bản finalized có kết quả8; bản unfinalized dù cached score9 vẫn “Chưa chốt điểm”. Chưa gọi đây là bảng TP chính thức theo phụ lục.
- PDF không lấy asset remote. A4 portrait, DejaVu Sans, 18mm margin, nhiều trang; control HTML không được đưa vào PDF. Preview escape UTF-8 với ENT_QUOTES/ENT_SUBSTITUTE. Stored XSS giữ dạng text, không HTML thực thi.
- Download chứa registration + record ID + version, không dùng filename cố định chung; không lưu PDF public/static. Header private no-store và nosniff. Mỗi request vẫn authorization server-side.

## Verification evidence

Evidence ngoài repo: `/home/ducph/Projects/evidence_COUNCIL_DOCUMENT_FLOW_AUDIT_01`. Các log lỗi ban đầu của HTTP và canonical runner được giữ; không gộp fail vào pass. Log thử XLSX lần đầu bị ghi đè bởi rerun cùng tên; hai lỗi assertion đọc kiểu dữ liệu số được ghi lại từ tool output trong xlsx-first-failure-reconstruction.json, không trình bày bản dựng lại này như raw log.

- `council-http-final.log` / `council-http.json`: **68/68**, actual exit0; HERO7/7 (6 CASE-DEF + council creation); ACTOR9/9; AUTH16/16; EXPORT21/21; SECURITY3/3; còn12 login checks. Local disposable SQL + authenticated real HTTP; external requests0.
- `test_regulation_assessment.log`:112/112; `test_regulation_assessment_http.log`:56/56; `test_defense_module.log`:110/110.
- Hardened source XSS oracle41/41; không thay test oracle/allowlist.
- `full-runner-final.log`: mandatory37/37,0 skipped; optional11pass/3fail/2blocked trong16 suites. Optional mismatch legacy/mock và Qdrant dependencies không được gọi PASS; không sửa research/provider trong task.
- `finalized.html`, `submitted.html`, `finalized.pdf`, `supervisor.pdf`: generated từ owned synthetic records; không tài liệu sinh viên thật. PDF đã extract tiếng Việt và kiểm ảnh toàn bộ trang; long remarks có XSS probes và nhiều dòng.
- `bcmath-build.log`: local extension build; Dockerfile source đã thêm dependency. Không claim full Docker image build/deployment pass.

## Release boundary

Internal documents suitable for bounded engineering demo. **Whole defense-document demo readiness NO**: BM chính thức chưa đầy đủ, academic period/title EN không representable, phiên/cấp khoa chưa có tài liệu hoàn chỉnh, operational dataset flow chưa được kiểm chứng. Live operation PARTIAL cho hồ sơ nội bộ; không chứng nhận vận hành nghiệp vụ hoàn chỉnh. Production Ready NO.

Không di chuyển tag `smart-thesis-integration-2026-10`; tag đó thuộc baseline54cdf19, không chứng nhận commit audit mới.

## Final artifact / workspace checks

PDF cuối: finalized3pages và supervisor2pages; A4, tiếng Việt, không control hoặc document-level JavaScript; ảnh đã xem đủ5pages (`pdf-inspection-final.json`, `*-final-contact.png`). Browser trên captured actual-HTTP HTML:360px/1366px không horizontal overflow hoặc script payload nodes, print media giấu control, mọi network request bị chặn và count0 (`browser-layout.json`). Đây là layout test offline, không gọi là phiên E2E browser đăng nhập.

Main snapshot lúc đầu423entries; lúc chốt có thêm20entries chỉ thuộc docs/report/system_audit, không có entry ban đầu bị mất/thay trạng thái. Các tệp đó là công việc đồng thời ngoài phạm vi; không sửa/stage trong task. Integration tag cũ vẫn54cdf19. Không sửa schema, AUTHZ-1, AcademicAssessmentWorkflow, AI/provider/scoring, Trust, DATA-R hoặc certified research runner.


## COMPLETE-02 superseding implementation note

Academic period: FK-backed registration/offering/council/schedule links are now implemented by migration20261007_02. Historical NULL remains UNMAPPED; no date/latest-period inference. Explicit Dean binding requires a reason and refuses cross-period/finalized mutation. Grade/result period is frozen in instance snapshot.

Active grading: one Article9 domain formula; exports consume persisted finalized score. BM2.5 conflict remains a source gap. Internal minutes now support versioned authorized draft/autosave, CAS guard, approval, frozen version2 metadata and final result. Legacy whole-session generator remains disabled without CTUT source. Standalone decision not required by supplied source; formal faculty-approved result list remains incomplete.

Unlock: existing ledger plus durable audit_logs, actual requester/approver/reason/previous result, including approved student appeal; new minutes/faculty approval required before refinalization. Existing academic admin grant preserved, IT admin/spoofed roles denied. No new unlock table.

BM22/BM23A/BM23B/BM24 source projections available via assessor document form selector, minimum mapped period + frozen instance. Blank unsupported faculty rubric/max points; no invented weights/signatures/translations. BM21 export remains disabled for incomplete source/approval field mapping; its former claim that no period schema exists is superseded.

Operational demo dataset extension NOT_RUN: official source/field capabilities not complete; owned disposable E3 fixtures only. Full classification and fresh verification in COMPLETE_02_REPORT.md; original audit below/above retained as historical evidence.


## BM25-03 current source projection

BM2.5 TEMPLATE/STRUCTURE AVAILABLE and implemented on existing `lecturer/assessment_document.php?kind=MINUTES&form=BM25` (also kind=MINUTES_DRAFT for saved draft). `grading_form.php` edits bounded `bm25_fields` narrative, reusing existing CSRF/assigned-secretary/CAS/finalized-lock gates. Draft/minutes snapshot pins CTUT_BM25 version1, source DOCX SHA and file definition SHA; old generic templates unchanged. Old documents without pinned BM25 metadata cannot acquire a fabricated retrospective BM25 instance. Current BM25 grading semantics SOURCE_CONFLICT, detailed rubric NOT_CONFIGURED_BY_FACULTY; legacy official result stays blank. Finalized Article9 result displayed separately. No schema/AI/Trust changes. See BM25_RECONCILE_03_REPORT.md for current test evidence.
