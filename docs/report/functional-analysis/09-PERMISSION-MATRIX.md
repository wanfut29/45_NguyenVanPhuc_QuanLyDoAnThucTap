# Ma Trận Phân Quyền Và Kiểm Soát Truy Cập (Permission Matrix)

Tài liệu này hệ thống hóa cơ chế phân quyền thực tế trong Smart-Thesis dựa trên 7 vai trò có phiên đăng nhập tại `src/modules/Identity/Domain/Role.php`, chính sách cấp phép `AuthorizeAction.php` và kết quả quét thực chứng trên **197 điểm đầu cuối thực thi (`route_guards.json`)** cùng kiểm tra trực tiếp mã nguồn.

---

## 1. Kiến trúc phân quyền thực tế trong mã nguồn

1. **Lớp vai trò chính thức (`Role.php`):** Định nghĩa 7 hằng số vai trò `it_admin`, `admin`, `secretary`, `dean`, `lecturer`, `student`, `enterprise`, kèm `PERMISSIONS_MAP`:
   - `it_admin`, `admin`: `['*']` (toàn quyền).
   - `secretary`: 7 quyền điều phối văn phòng khoa (bảng điều khiển, sinh viên/đăng ký, hỗ trợ đề tài, biên bản hội đồng, nộp bài, thông báo, xuất biểu mẫu).
   - `dean`: 4 quyền cấp lãnh đạo khoa (duyệt đề tài/học vụ, định mức/điều chuyển, lịch/hội đồng, DDSS & phúc khảo).
   - `lecturer`: 4 quyền giảng viên (quản lý đề tài cá nhân, duyệt đăng ký hướng dẫn, phản hồi tiến độ/đề cương, chấm điểm theo phân công).
   - `student`: 3 quyền sinh viên (hồ sơ/đề tài/đăng ký cá nhân, nộp báo cáo, xem kết quả/phúc khảo/E-Profile).
   - `enterprise`: 3 quyền B2B (hồ sơ/vị trí doanh nghiệp, xét duyệt/tiếp nhận QR, nhật ký/đánh giá thực tập).
2. **Đặc thù bypass của `AuthorizeAction::hasRole()`:** Hàm kiểm tra vai trò mặc định cho phép cả `admin` và `it_admin` đi qua mọi kiểm tra `checkRole` / `checkRoles` (trừ một số cổng kiểm tra mảng vai trò trực tiếp như `admin/appeals_management.php` chỉ liệt kê `['admin', 'secretary', 'it_admin']`, loại bỏ nút cho `dean`, hay `UnifiedGradingWorkflow` chỉ chấp nhận `'lecturer'` có phân công hợp lệ).
3. **Kiểm soát sở hữu bản ghi (IDOR Defense) và CSRF:**
   - Phần lớn cổng giao diện (`portal:dean` 12/12, `portal:enterprise` 14/14, `portal:student` 26/26, `portal:secretary` 1/1) đều thực thi `checkLogin()`/`checkRole()` và `CsrfManager`; tuy nhiên vẫn tồn tại các ngoại lệ cụ thể đã xác minh trực tiếp trong mã nguồn (ghi rõ ở Mục 3).
   - Xác thực phiên trong `GetCurrentUser` kiểm tra lại trạng thái `account_status` định kỳ tối đa **300 giây**; các endpoint dùng `isLoggedIn()` thuần túy (`DdssEndpoint.php`, `api/global_search.php`) bỏ qua bước làm mới 300 giây này.

---

## 2. Ma trận phân quyền theo 20 Nhóm chức năng × 9 Tác nhân

Ký hiệu trong ma trận:
- **F** (*Full*): Tạo, đọc, cập nhật, phê duyệt hoặc vận hành toàn diện trong phạm vi nhóm.
- **R** (*Read-Only*): Chỉ xem dữ liệu thuộc phạm vi được cấp.
- **O** (*Own-Scope*): Chỉ đọc/ghi bản ghi thuộc sở hữu cá nhân hoặc đơn vị doanh nghiệp của mình (`IDOR guarded`).
- **A** (*Approve / Authoritative*): Có thẩm quyền phê duyệt học vụ `SCHOOL_AUTHORITATIVE`.
- **X** (*Restricted / Legacy*): Chỉ có quyền qua API/CLI cụ thể hoặc tồn tại bất nhất cần lưu ý.
- **—**: Không có quyền truy cập.

| Nhóm chức năng | `student` | `lecturer` | `dean` | `admin` | `secretary` | `it_admin` | `enterprise` | `Public` | `External` |
|---|---|---|---|---|---|---|---|---|---|
| **G01.** Xác thực & Tài khoản | O (Hồ sơ) | O (Hồ sơ) | O (Hồ sơ) | F (`*`) | R/O | F (RBAC) | O (B2B) | Đăng nhập/Quên MK | Google OAuth/reCAPTCHA |
| **G02.** Quản lý học vụ | R (Đợt, xin ngoại lệ) | R (Định mức cá nhân) | A (Quota, Ngoại lệ) | F (Đợt, SV, BM, ERP) | F (Hành chính đợt) | F (Cấu hình/ERP) | — | — | ERP M2M (`X-ERP-API-KEY`) |
| **G03.** Quản lý đề tài | O (Đề xuất, Đổi/Chuyển) | O/F (Đề tài mình) | A (Duyệt hàng loạt) | F | A/F (Hỗ trợ duyệt) | X (Bypass) | R (Qua G05) | — | AI Redaction |
| **G04.** Đăng ký & Phân bổ | O (Đăng ký, Xin hủy) | A (Duyệt SV mình) | A (Điều chuyển GV) | F (Gale–Shapley, Hủy) | F (Theo dõi ĐK) | X (Bypass) | — | — | Cron `check_deadline` |
| **G05.** Thực tập doanh nghiệp | O (Ứng tuyển, Giấy GT, Review) | O (Đình chỉ SV HD) | A (Thẩm định DN) | F (DN, Giấy GT) | F (Hành chính TT) | X (Bypass) | O/F (Tin, Duyệt, QR, Chấm) | Tra cứu `verify-letter` (No-PII) | `verify_qr` Check-in |
| **G06.** Quản lý đề cương | O (Nộp đề cương) | A (Thẩm định ĐC) | A (Duyệt thay thế) | F (Duyệt thay thế) | R | X | — | — | AI Scan (403 blocked) |
| **G07.** Tiến độ thực hiện | O (Nhật ký tuần) | O/A (Phản hồi tuần) | R | R/F | R | X | O (Xác nhận log TT) | — | Cron nhắc tuần |
| **G08.** Báo cáo & Sản phẩm | O (Nộp cuối) | A (Thẩm định) | R | A (Nộp muộn*) | R | X | R (Tệp TT thuộc ĐV) | — | Google Drive |
| **G09.** Hỗ trợ hướng dẫn | O (Gửi HT/Đánh giá) | O (Trả lời SLA) | A (Xử lý ca leo thang) | — / X | — | — | — | — | — |
| **G10.** Hội đồng & Lịch bảo vệ | R (Xem lịch) | R (Hội đồng mình) | A (Thành phần & Token) | F (Lập lịch CSP) | F (Biên bản) | X | — | — | — |
| **G11.** Đánh giá & Kết quả | O (Xem điểm, Phúc khảo) | O (Chấm theo phân công, Xin mở khóa) | A (Phúc khảo, Chốt điểm) | F (Mở khóa, Xuất kết quả) | F (Tổng hợp biên bản) | X | O (Đánh giá 13 tiêu chí) | — | — |
| **G12.** Sau bảo vệ | O (Nộp sửa & TP3) | A (Theo dõi*) | A (Hoàn tất*) | A (Bật trạng thái*) | A | X | — | — | Module Trust |
| **G13.** Hồ sơ học thuật (E-Profile) | O (Chỉ đọc & Opt-in) | R (SV hướng dẫn) | R (Toàn khoa) | R | R | R | R (Khi SV Opt-in) | R (`verify-e-profile`) | — |
| **G14.** Academic Intelligence (AI) | O (Tìm & Gợi ý đề tài) | R (Sức khỏe tiến độ*) | R (Bị chặn scope*) | X | — | F (Chỉ mục E5/Qdrant) | — | — | Gemini / E5 / Qdrant |
| **G15.** DDSS | — | — | F (Phễu, Tải, What-If, HĐ) | F (Xem/Xuất DDSS) | R (Hỗ trợ) | X | — | — | Snapshot Chỉ đọc |
| **G16.** Trust & Blockchain | R (Tải chứng nhận) | O (SHTT đề tài) | R | F (Kích hoạt cấp phát) | R | F (CLI Anchor/TSA) | — | R (Portable Proof V1) | TSA / Ethereum Sepolia |
| **G17.** Thông báo & Nhắc nhở | O (Đọc hộp chuông) | O (Đọc hộp chuông) | O/F (Phát thông báo) | F (Phát toàn khoa) | F (Phát thông báo) | F (SMTP Queue) | O (Đọc hộp chuông) | — | SMTP Relay / Cron |
| **G18.** Thống kê & Báo cáo | O (Dashboard cá nhân) | O (Dashboard GV) | F (KPI & Export) | F (Export Center) | F (Export BM) | R | O (Dashboard DN) | — | — |
| **G19.** Quản trị & Vận hành | — | — | R (Cấu hình/Kiểm tra) | F (Settings, Logs) | R | F (Backup, Env, Health) | — | `api/health.php` (ready/live) | Docker Healthcheck |
| **G20.** Chức năng bổ sung | O (NCKH, `exit_interviews`, Search) | O (Global Search) | O (Global Search) | F (Global Search + User) | O (Search) | F (CLI Seed/Mock) | O (Giới hạn Search) | `index.php` / Landing | ERP Mock Simulator |

> *Ghi chú ký hiệu `*` ở bảng trên phản ánh giới hạn thực tế đã phát hiện:* `G08` nộp muộn tại `admin/late_submissions.php` đã sửa khớp lược đồ qua khóa `system_settings` (vẫn là quy trình thủ công hạn chế chưa bao phủ nhánh B2B); `G12` chỉ có `admin/administration.php` bật nút xác nhận; `G14` `ProjectHealthBridge` từ chối `dean/secretary/admin` với `MANAGEMENT_SCOPE_NOT_IMPLEMENTED`.

---

## 3. Các lỗ hổng, điểm đã khắc phục P0/P1/P2 và sai lệch kiểm soát truy cập trong mã nguồn

Tổng hợp có bằng chứng từ kiểm tra `route_guards.json`, đọc trực tiếp mã nguồn và kết quả kiểm thử P0/P1/P2:

| Nhóm / Tệp điểm đầu cuối | Cơ chế bảo vệ hiện có | Hiện trạng kiểm soát truy cập đã xác minh | Mức độ / Trạng thái |
|---|---|---|---|
| `src/student/my-registration.php` (POST đăng ký & hủy) | `checkRole('student')` + `CsrfManager::validateToken()` | Đã bổ sung kiểm tra `CsrfManager` bắt buộc cho cả nhánh POST chọn `topic_id` và POST `request_cancel`. | Đã khắc phục (P0) |
| `src/admin/allocation.php`, `announcements.php`, `registration_rounds.php`, `defense.php` | `checkRoles` + `CsrfManager::validateToken()` | Đã chuyển các thao tác `run_ai`, `delete_id`, `notify_id` từ HTTP `GET` sang `POST` kèm kiểm tra `CsrfManager::validateToken()` (xác minh `test_p1_csrf_matrix.php` 36/36 và `test_p0_p1_p2_remediation.php`). | Đã khắc phục (P0) |
| `src/lecturer/topic_requests.php` & `topic_transfer_requests.php` | `checkRole('lecturer')` + `CsrfManager::validateToken()` | Đã loại bỏ kiểm tra CSRF *fail-open* và áp dụng xác thực token bắt buộc trên mọi yêu cầu POST. | Đã khắc phục (P0) |
| `src/api/onboard_student.php` & `src/verify_qr.php` | Đối chiếu chuỗi `qr_token` | Không yêu cầu phiên đăng nhập `enterprise`, không kiểm tra CSRF và không xác minh tư cách doanh nghiệp sở hữu. | Cao (chấp nhận bearer token thô) |
| `src/student/internship-letter.php` & `ManageIntroductionLetters` | `checkRole('student')` | Còn nguy cơ IDOR khi truyền mã thư yêu cầu nếu không khóa chặt quyền sở hữu sinh viên trên mọi nhánh thao tác. | Cao |
| `src/enterprise/applications.php` | `EnterpriseResourceAuthorization` | Truy vấn trả thêm trường `u.gpa` của sinh viên sang giao diện doanh nghiệp ngoài trường. | Rò rỉ dữ liệu |
| `src/admin/users.php` & `src/admin/profile.php` | `hasPermission('USER_MANAGE')` / `checkRoles` + `CsrfManager` | `admin/profile.php` đã bật `CsrfManager` và kiểm tra `current_password` (P0); riêng `admin/users.php` vẫn còn nút trạng thái JS thiếu `csrf_token` (403) và `SqlUserRepository` chưa lọc đồng nhất `is_deleted=0`. | Đã khắc phục `profile.php`; `users.php` còn tồn đọng |
| `src/admin/export_center.php` & `src/api/export_bulk.php` | `checkRoles` theo vai trò | Các biểu mẫu POST gửi tới `api/export_bulk.php` chưa gắn kiểm tra CSRF (`CSRF-23` giữ nguyên hiện trạng chờ nâng cấp đồng bộ). | Cao |
| `src/api/v1/sync_erp.php` | M2M Secret (`ERP_SYNC_SECRET`) | Triển khai an toàn: fail-closed nếu thiếu secret (503), so sánh khóa bằng `hash_equals()`, chỉ nhận `POST`. | Tốt (Chuẩn M2M) |
| `src/api_mock/erp_api.php`, `src/cron/check_deadline.php` & `src/cron/*.php` | Hỗn hợp (CLI guard một phần) | `process_mail_queue.php` và `weekly_logbook_reminder.php` đã chặn `PHP_SAPI !== 'cli'` (P1/P2); tuy nhiên `cron/check_deadline.php`, `api_mock/erp_api.php` và `.htaccess` (bỏ sót `cron/`) vẫn mở qua HTTP. | Trung bình (còn tồn đọng một phần) |
| `src/ajax/upload_seal.php`, `mentor_verify_log.php`, `request_change_unit.php` | `PHP_SAPI !== 'cli'` -> HTTP 404 | Đã được vô hiệu hóa triệt để khỏi HTTP công khai (tồn tại như tệp di sản). | Đã kiểm soát |
| `src/verify-letter.php` | Token SHA-256 phân tách miền | Từ chối tham số `id`/`hash` (400), headers `no-store`, `CSP`, `no-referrer`, không hiển thị PII sinh viên. | Tốt (Zero-PII) |
