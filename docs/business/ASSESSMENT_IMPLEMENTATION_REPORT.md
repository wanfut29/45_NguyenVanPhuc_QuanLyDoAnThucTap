# Hoàn thiện luồng chấm điểm theo DOCX

Ngày: 07/10/2026. Base triển khai: `197547354395210d03ab81cd05cac1e9a7b9d73f`.
Người vận hành đã phê duyệt dùng DOCX làm chuẩn nghiệp vụ dự án và migration thêm một bảng `academic_assessment_records`. Văn bản quy định là bản dự thảo; báo cáo này không xác nhận văn bản đã ban hành.

## Kết quả triển khai

- Lưu phiếu chấm riêng của từng người được phân công, đề xuất/duyệt TP1 và TP2, giải trình chênh lệch, biên bản, tham chiếu phê duyệt cấp khoa và bản công bố điểm có phiên bản/hash.
- Đồ án: TP3 là trung bình điểm GV hướng dẫn và ba thành viên Ban chấm; thực tập: TP4 là trung bình GV hướng dẫn và GV phản biện, không giả lập Hội đồng.
- Điểm cuối = làm tròn một chữ số thập phân của 30% TP1 + 10% TP2 + 60% điểm chuyên môn. Điểm 0 hợp lệ được tính; thiếu điểm hiển thị chưa có dữ liệu.
- GV hướng dẫn đề xuất TP1; Trưởng ban chấm đồ án hoặc GV phản biện thực tập đề xuất TP2. Minh chứng sinh viên khai báo phải được kiểm tra, lấy một mức cao nhất, không cộng dồn.
- Công bố chỉ sau biên bản được duyệt và tham chiếu phê duyệt cấp khoa hợp lệ. Thay đổi thành phần/điểm/minh chứng làm mất hiệu lực biên bản cũ. Chốt điểm không đồng nghĩa tự động tốt nghiệp.
- Các trang giảng viên chấm điểm, quản lý biên bản, thành tích nghiên cứu, dashboard và kết quả sinh viên đã nối với luồng thực tế. Không hiển thị số 0 thay cho dữ liệu chưa có, không khẳng định ký số nếu chưa có bằng chứng.
- Kiểm tra phân công, vai trò hiện hành, CSRF và quyền trên từng hồ sơ trước thao tác. Không cho client tự khai quyền hoặc nhập điểm thay người khác.
- Giữ nguyên điểm đã chốt và credential lịch sử; không tự dựng phiếu/biên bản hồi tố. Phiếu mới là biểu mẫu nội bộ, chưa khẳng định trùng Phụ lục I/II chính thức.

Chi tiết nghiệp vụ và giới hạn: [ASSESSMENT_WORKFLOW_DOCX.md](ASSESSMENT_WORKFLOW_DOCX.md).

## Migration và kiểm thử mới chạy

Migration up/down/up chỉ trên DB disposable `st_cert_assessment_migration` thuộc container riêng `st-assessment-mysql`:
55 bảng/66 FK → 56/69 → 55/66 → 56/69. Không backfill lịch sử. Down xóa bảng hồ sơ mới; chỉ dùng trong kiểm thử hoặc rollback được duyệt khi không cần giữ dữ liệu bảng này.

| Kiểm thử | Kết quả |
|---|---:|
| Chính sách và workflow SQL | 112/112 PASS |
| Luồng HTTP có đăng nhập và quyền thực tế | 56/56 PASS |
| Evaluation module | 133/133 PASS |
| Domain capability regression | 67/67 PASS |
| Presentation boundaries | 20/20 PASS |
| Runner bắt buộc | 37/37 PASS, 0 skipped |
| Runner tùy chọn | 11 PASS / 3 FAILED / 2 BLOCKED, tổng 16 |

Các ca tùy chọn thất bại/blocked vẫn tồn tại trong các prerequisite AI/mock/Qdrant/DATA-R; không được tính là PASS. PHP lint đạt cho toàn bộ PHP thay đổi; diff whitespace sạch.
Bằng chứng nằm ngoài repo tại `/home/ducph/Projects/evidence_DOMAIN_CAPABILITY_REPAIR_01/regulation-reconciliation`: các file `test_*.php.log`, `full-runner-final.log`, `migration-verification.json`, `lint-final.json` và `implementation-evidence.json`.

## Runtime và bảo toàn

Trong quá trình thực hiện, runtime Docker cũ thay đổi: container cũ biến mất và hai DB `domain_capability_fixture`, `st_cert_domain_r31` không còn trên shared MySQL. Không tuyên bố khôi phục nguyên trạng runtime 8093 hay dữ liệu R3.1. Không tạo lại credential từ snapshot thiếu dữ liệu.

Kiểm thử cuối dùng runtime disposable tách biệt ở `http://127.0.0.1:8092`, DB mới và fixture tổng hợp DATA-0. Không sửa shared MySQL trong bước phục hồi này. Không thực hiện gọi Gemini, OmniRoute hoặc RPC ngoài hệ thống.

423 mục dirty ở main checkout được giữ nguyên theo so sánh snapshot. Không sửa AI/provider, Trust, research runner, DATA-R, AUTHZ-1 hoặc canonical schema gốc. Thay đổi schema chỉ là migration một bảng được phê duyệt.

## Giới hạn kết luận

Chưa chứng nhận tuân thủ toàn bộ quy định: kết thúc đợt cấp khoa, quan hệ thân nhân/xung đột lợi ích, lịch khiếu nại ba ngày làm việc, Phụ lục I/II chính thức và toàn bộ điều kiện các điều 3–15 cần đối chiếu riêng. Vai trò dean chỉ ghi nhận/kiểm tra tham chiếu quyết định đã có, không được suy thành chữ ký của chủ tịch cấp khoa. Chưa kết luận hệ thống Production Ready.

DOCX quy định SHA256: `48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35`.
Mẫu giới thiệu thực tập SHA256: `3b4faf03be6d3070ed2a31eeda81f9d48953173a88bfecc3f809332e538ff50e`.
