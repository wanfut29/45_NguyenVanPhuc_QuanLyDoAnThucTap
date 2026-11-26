# GAP MATRIX

| ID | Gap/defect | Bằng chứng / tác động | Hành động task | Trạng thái còn lại |
|---|---|---|---|---|
| G01 | Nút minutes đọc defenses.minutes không có schema | admin/defense.php; không mở hồ sơ thực | Nối canonical assessment_document theo registration_id | FIXED |
| G02 | BM22 SQL đọc cột không tồn tại, tự điền nhận xét/chữ ký | DocumentGeneratorService old path | Dùng persisted supervisor sheet, identity, approval record | FIXED internal PDF; exact official rubric chưa có |
| G03 | Export councils trả 200 rỗng / BM21 dùng r.round_id | export_bulk; schema registrations | HTTP409 mapping blocker; bỏ nút export giả | SCHEMA_CAPABILITY_GAP — không migration |
| G04 | Council session minutes generator chỉ placeholder | generateCouncilMinutes | Throws explicit NOT_IMPLEMENTED; không fake PDF | NOT_IMPLEMENTED |
| G05 | Export grades tự suy trung bình điểm thành phần | export_results.php | Chỉ công bố persisted final nếu finalized; test XLSX thật | FIXED |
| G06 | Defense listing chết khi encode ID | Hashids yêu cầu bcmath/gmp; runtime thiếu cả hai | Add bcmath Dockerfile; compile local bundled extension và HTTP check | FIXED local; full image rebuild/deployment NOT_RUN |
| G07 | Học kỳ/năm học không nối registration authoritative | schema thiếu round_id | In “Chưa được lưu”, không chọn năm/đợt hiện tại | SCHEMA_CAPABILITY_GAP |
| G08 | topics không có title_en | schema topics | Thông báo field chưa hỗ trợ | SCHEMA_CAPABILITY_GAP |
| G09 | Hỏi đáp, kết luận, điểm danh, rubric không structured đầy đủ | MINUTES remark + quorum; ASSESSOR score/remark | In nguyên dữ liệu đã lưu; không giả trả lời/rubric | PARTIAL |
| G10 | BM1.3 authority incomplete; BM2.3/BM2.4 partial faculty rubric; BM2.5 source structure active, scoring unresolved | DOCX vs source inventory | BM25 template AVAILABLE; SOURCE_CONFLICT and FACULTY_SOURCE_REQUIRED explicit | PARTIAL |
| G11 | Phụ lục công thức khác Điều 9 | Hai DOCX source của dự án | Giữ công thức hiện hành đã chọn Điều 9 | RULE/TEMPLATE_CONFLICT |
| G12 | Chưa có biên bản tổng phiên/cấp khoa và quyết định phát hành riêng | Faculty approval lưu reference | Không tự sinh quyết định/chữ ký | NOT_IMPLEMENTED |
| G13 | Chưa frozen identity/template/địa điểm toàn bộ | Snapshot inputs/IDs, tên hiện hành | Nhãn “hiện hành” rõ, scores/time/assignment theo snapshot | PARTIAL historical document reproducibility |
| G14 | DRAFT autosave / template version / reopen request audit chưa đầy đủ | Workflow/legacy unlock source | Không suy từ nút UI hoặc record version | NOT_IMPLEMENTED/PARTIAL |
| G15 | Không full audit log export/approval | Ledger khác audit_logs | Báo cáo đúng giới hạn | PARTIAL |
| G16 | Chưa signing/Merkle/anchor cho minutes | Local content_hash only | Footer không fake Trust | NOT_IMPLEMENTED, không mở rộng Trust |
| G17 | Chưa chứng nhận dữ liệu operational/các hội đồng thực | Tests owned fixtures only | 6 hero scenarios trên disposable; không restore data | NOT_RUN operational |

Schema portion dừng tại G03/G07/G08/G09/G12; không dùng các gap này để chặn sửa route/query/render an toàn trong scope. Không yêu cầu schema mới ở task này. Không tuyên bố council forms complete hoặc Production Ready.


## COMPLETE-02 superseding implementation note

Academic period: FK-backed registration/offering/council/schedule links are now implemented by migration20261007_02. Historical NULL remains UNMAPPED; no date/latest-period inference. Explicit Dean binding requires a reason and refuses cross-period/finalized mutation. Grade/result period is frozen in instance snapshot.

Active grading: one Article9 domain formula; exports consume persisted finalized score. BM2.5 conflict remains a source gap. Internal minutes now support versioned authorized draft/autosave, CAS guard, approval, frozen version2 metadata and final result. Legacy whole-session generator remains disabled without CTUT source. Standalone decision not required by supplied source; formal faculty-approved result list remains incomplete.

Unlock: existing ledger plus durable audit_logs, actual requester/approver/reason/previous result, including approved student appeal; new minutes/faculty approval required before refinalization. Existing academic admin grant preserved, IT admin/spoofed roles denied. No new unlock table.

BM22/BM23A/BM23B/BM24 source projections available via assessor document form selector, minimum mapped period + frozen instance. Blank unsupported faculty rubric/max points; no invented weights/signatures/translations. BM21 export remains disabled for incomplete source/approval field mapping; its former claim that no period schema exists is superseded.

Operational demo dataset extension NOT_RUN: official source/field capabilities not complete; owned disposable E3 fixtures only. Full classification and fresh verification in COMPLETE_02_REPORT.md; original audit below/above retained as historical evidence.


## BM25-03 superseding gap status

BM2.5 template exists. Structure/view/narrative edit/print/PDF/version/APPROVAL_RECORD implemented. Remaining gap is **grading semantics**, not missing template: .1TP2+.1TP3+.8TP4 in appendix versus .3TP1+.1TP2+.6Professional in selected Article9. Enterprise source formula also retained as text. No alias TP4=Professional or unsupported final result. Faculty rubric and score allocation NOT_PROVIDED; no invented rows, weights, sub-scores, pass threshold or signature. No schema extension required for supported narrative; later approved rubric can extend the domain port/content contract only after actual faculty source and authorization.
