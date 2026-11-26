# Smart-Thesis — bộ demo và kiểm thử thủ công

DEMO_TEST_FIXTURES_ONLY. Chuẩn bị từ source `aac5db7a1c4c66d42987c2fdcb65045bdf5427f6`, DB đọc ngày 2026-10-06. Đây không phải DATA-R, qrels hoặc chứng nhận production.

## Runtime và dữ liệu

Dùng `http://localhost:8091`, container `st-today-product-01`, worktree `/home/ducph/Projects/Smart-Thesis-today-product-completion-01`, DB local disposable `smart_thesis` trên `mysql:3306`. Không dùng runtime main :8080 cho bộ này. Không truy cập hệ thống ngoài khi test authorization.

TD01 E3 hiện có: 3000 student, 90 lecturer, 40 enterprise, 2340 topics, 1800 registrations, 22627 weekly_reports. Tất cả username/title được kiểm tra có tiền tố SYN. Chỉ dùng tài khoản trong [matrix](DEMO_DATA_MATRIX.md); tài khoản chính `SYN-STU-000001` user_id=95.

## Mật khẩu riêng

`password_location=/home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo/private/demo_accounts.txt`. File ngoài repository, mode 600, directory private 700; chỉ có 9 credential tối thiểu. Đã kiểm tra password_verify 9/9, không đăng nhập hoặc đổi mật khẩu để chuẩn bị dữ liệu. Không chụp file này vào ảnh, không copy vào Markdown/Git. Không đưa key/API wallet vào demo.

## Điều kiện và giới hạn

- Gemini: key server runtime riêng; model `models/gemini-embedding-2`, 768 chiều; dữ liệu synthetic đã lọc PII. Không gửi toàn bộ user row. Checkpoint gần nhất 994/2340 vector; 1346 còn thiếu. Live demo hiện BLOCKED: lần resume trước trả 429, retryDelay 42482s; chưa xác minh quota đã hồi phục. Không tự gọi lại để chuẩn bị tài liệu, không đổi key/account nhằm né quota.
- Trang search có mode LEXICAL/SEMANTIC/HYBRID. Khi Gemini thiếu, semantic UNAVAILABLE và hybrid LEXICAL fallback; chỉ actual_mode=HYBRID với tín hiệu thật mới được demo Hybrid. Không chạy tìm kiếm semantic toàn corpus chưa rebuild hoàn chỉnh, tránh phát sinh batch document calls trong buổi demo.
- AI03 tư vấn, kỹ năng SELF_DECLARED. UI recommendation mặc định HYBRID; chưa có nút chọn mode riêng ở trang này. Khi thiếu provider, nói rõ fallback; muốn test LEXICAL qua UI dùng `/student/topics.php?source=ai&mode=LEXICAL&q=PHP+SQL`.
- E-Profile live chỉ BUILDING; tốt nghiệp/ISSUED/ACTIVE chưa có nguồn vòng đời. Bốn trạng thái còn lại chỉ có fixture renderer, không gắn vào học sinh thật hay fake bằng DB. Public route là kiểm tra proof, không công bố credential hay danh bạ.
- TR03 local proof không chứng minh nguồn root/cấp chứng thư; profile hiển thị NOT_AVAILABLE cho Merkle liên kết và blockchain. TR04 Sepolia BLOCKED_BY_EXTERNAL_RUNTIME, không transaction/contract giả.
- Account→enterprise authoritative mapping NOT_REPRESENTABLE_WITH_CURRENT_SCHEMA; enterprise/profile và print-evaluation fail-closed. Không suy từ ID/email.
- Đề tài E3 có nội dung PHP/SQL đồng nhất: chưa có bộ khác domain/method/skill-negative có ý nghĩa. Không claim semantic paraphrase hiệu quả hoặc unrelated-topic fixture đã được tạo. Query pack là tình huống kiểm tra, không nhãn nghiên cứu.
- Student header dùng Tailwind CDN, Google Fonts/icons; SweetAlert CDN ở topics/recommendations. Local theme/e-profile CSS không thay thế toàn bộ CDN. Cần preload kiểm tra, screenshot dự phòng; offline hoàn toàn có thể mất layout/icons.

## Thứ tự

Đọc [checklist](DEMO_CHECKLIST.md), [route](DEMO_ROUTE_MATRIX.md), [script 12 phút / 5 phút](PRODUCT_DEMO_SCRIPT.md), rồi [manual cases](MANUAL_TEST_CASES.md). Trạng thái manual ban đầu NOT_RUN; kết quả chuẩn bị SQL/HTTP ghi riêng trong [snapshot](EXPECTED_DEMO_RESULTS.md).

## Reset/rebuild

Task này không sửa DB. Khi dữ liệu bị chỉnh trong manual test, dừng demo và dùng workflow TD01 deterministic đã phê duyệt, seed/as-of/profile trong `/home/ducph/Projects/evidence_TD01/operator_inputs.json` cùng toolkit canonical. Đối chiếu manifest full2, guard DB disposable và backup trước khi restore. Không chạy schema.sql, không patch row ngẫu nhiên; không tự reset DB dùng chung. Nguồn reset là bundle `/home/ducph/Projects/evidence_TD01/dataset/full2/` và operator_inputs hiện hành; không có TD01 guide riêng trong lane này. Vector rebuild là tác vụ riêng sau quota/key readiness; giữ cache hợp lệ, không xóa 994 vector. Đổi dữ liệu topic có thể làm content_hash cũ và cần regen riêng.

## Phạm vi chất lượng

Package chưa chứng nhận Gemini live/full-workload hoặc UI. Có fresh SQL/application lexical và AI03 lexical snapshots, HTTP proof2/2, renderer fixture12/12; không manual/browser PASS. Production Ready NO; research effectiveness NOT_MEASURED. Không thay source, schema, Core, Trust, research runner hoặc DATA-R.

Primary completed registration không thỏa approved-only defense lock. Báo cáo thesis dùng submissions.php (hỗ trợ completed); logbook chỉ internship active và redirect primary tới submissions.
