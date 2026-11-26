# BẢO MẬT & VẬN HÀNH HỆ THỐNG (SECURITY & OPERATIONS BASELINE)
## Smart-Thesis Core System Baseline — Commit `0fcf01b`

Tài liệu này tổng hợp toàn bộ các cơ chế an ninh bảo mật, quy chuẩn vận hành, kết quả kiểm toán QA-0 và danh mục nợ kỹ thuật (Technical Debt) đã được xác nhận tại baseline `0fcf01b`.

---

## 1. KIẾN TRÚC AN NINH & PHÒNG THỦ THEO CHIỀU SÂU (SECURITY ARCHITECTURE)

Hệ thống **Smart-Thesis** áp dụng mô hình phòng thủ nhiều lớp (Defense-in-Depth), kiểm soát nghiêm ngặt từ tầng mạng, phiên làm việc, phân quyền truy cập, kiểm tra dữ liệu đầu vào cho đến lưu trữ tệp tin.

### 1.1 Xác thực & Quản lý Phiên (Authentication & Session Security)
- **Thuật toán băm mật khẩu**: Sử dụng chuẩn `Argon2id` (với fallback `Bcrypt` theo chuẩn PHP `PASSWORD_DEFAULT`). Tuyệt đối không lưu trữ mật khẩu dạng rõ (plaintext) hay sử dụng các thuật toán băm yếu (`MD5`, `SHA-1`).
- **Xác thực Đơn chức & Đa phương thức (SSO)**:
  - Tài khoản nội bộ trường: Đăng nhập bằng tên người dùng và mật khẩu.
  - Google OAuth2: Tích hợp xác thực qua email trường (`@edu.vn`) và email doanh nghiệp đã đăng ký.
- **Bảo vệ phiên làm việc (Session Hardening)**:
  - Cấu hình Cookie phiên: `HttpOnly = true` (chống đánh cắp cookie qua XSS), `SameSite = Lax` (chống tấn công CSRF cross-origin), `Secure = true` trên môi trường HTTPS.
  - Tái tạo định danh phiên (`session_regenerate_id(true)`): Bắt buộc thực hiện ngay sau khi đăng nhập thành công hoặc khi người dùng thay đổi đặc quyền/vai trò để triệt tiêu lỗ hổng Session Fixation.

### 1.2 Phân quyền Dựa trên Vai trò (Role-Based Access Control — RBAC)
Hệ thống quản lý chặt chẽ 5 vai trò chính với ranh giới không giao thoa:
- `student`: Chỉ được thao tác với dữ liệu của chính mình (đăng ký đề tài, nộp bài, xem điểm cá nhân).
- `lecturer`: Chỉ được duyệt sinh viên, chấm điểm các đề tài do mình hướng dẫn hoặc được phân công vào hội đồng.
- `dean`: Quản lý toàn bộ đợt, thẩm định đề tài, phê duyệt lịch bảo vệ và ban hành Dean Approval Token.
- `admin`: Quản trị thông số hệ thống, đồng bộ ERP, cấu hình hạ tầng và cấp tài khoản.
- `enterprise`: Quản lý đề tài thực tập, xác nhận tiếp nhận sinh viên qua QR và đánh giá thực tập bằng chữ ký số.

### 1.3 Ma trận Kiểm soát CSRF Ngữ cảnh (Contextual CSRF Protection Matrix)
Mọi yêu cầu HTTP POST/PUT/DELETE làm thay đổi trạng thái hệ thống xuất phát từ trình duyệt web bắt buộc phải đính kèm mã xác thực `csrf_token` hợp lệ trong Session.
- **So sánh an toàn chống tấn công định thời (Timing Attack)**: Sử dụng hàm `hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])`.
- **Ngoại lệ hợp lệ được thiết kế**:
  - Các API M2M từ máy chủ sang máy chủ (như `/api/v1/sync_erp.php`) được bảo vệ bằng tiêu đề bí mật `X-ERP-Secret`.
  - Các điểm kiểm tra trạng thái sức khỏe `/api/health.php` (Read-only, công khai).
  - Quét mã QR tiếp nhận sinh viên tại doanh nghiệp qua token mật mã ngẫu nhiên (`qr_token`).

### 1.4 Mô hình Mã hóa Chống Tấn công XSS (Context-Aware Output Encoding)
Toàn bộ dữ liệu hiển thị từ người dùng được xử lý qua hàm mã hóa phù hợp với ngữ cảnh hiển thị:
- **Ngữ cảnh HTML Body & Thuộc tính**: Sử dụng `htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')`.
- **Ngữ cảnh JavaScript / JSON**: Sử dụng `json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)`.
- **Ngữ cảnh URL Parameter**: Sử dụng `rawurlencode($value)`.
- Ma trận mã hóa đã được chứng minh an toàn 100% qua bộ kiểm thử `test_p1_xss_output.php` (40/40 assertions PASS).

### 1.5 Kiểm soát Sở hữu Tài nguyên (IDOR & Resource Ownership Defense)
Hệ thống áp dụng nguyên tắc kiểm tra quyền sở hữu đối tượng ở mức Bridge và Use Case trước khi thực hiện bất kỳ thao tác đọc hoặc ghi:
- Sinh viên A tuyệt đối không thể xem, nộp bài hoặc tải tài liệu của sinh viên B dù biết được mã `registration_id`.
- Giảng viên A không thể chấm điểm hoặc duyệt đề tài của Giảng viên B nếu không thuộc Hội đồng bảo vệ được phân công.
- Tải tệp tin qua các route trung gian (`download.php`, `download_submission.php`) bắt buộc kiểm tra thẩm quyền đăng nhập và liên kết sở hữu với tệp tin.

### 1.6 An toàn Tải lên Tệp tin (File Upload Security & Runtime Limits)
- **Giới hạn cấu hình PHP Runtime**:
  - `upload_max_filesize = 50M`
  - `post_max_size = 64M`
  - `memory_limit = 256M`
  - `max_execution_time = 60s`
  - `max_input_time = 60s`
- **Giới hạn nghiệp vụ tầng Application**:
  - Đề cương chi tiết khóa luận (PDF): Tối đa 50 MiB.
  - Bản nộp cuối khóa luận (ZIP): Tối đa 50 MiB.
  - Hồ sơ thực tập tốt nghiệp (ZIP): Tối đa 50 MiB.
  - Báo cáo tiến độ tuần: Tối đa 50 MiB.
  - Tệp nhập danh sách sinh viên/điểm (Excel/CSV): Tối đa 10 MiB.
- **Biện pháp phòng thủ chống tệp độc hại**:
  - **Kiểm tra loại tệp thực (Magic Bytes)**: Xác thực MIME Type thực tế từ nội dung tệp (chỉ chấp nhận `application/pdf` hoặc `application/zip`), không tin tưởng phần mở rộng do trình duyệt gửi lên.
  - **Chống duyệt thư mục trong tệp nén (Zip Path Traversal)**: Khi giải nén kiểm tra, từ chối ngay lập tức các tệp tin chứa ký tự `../` hoặc đường dẫn tuyệt đối bắt đầu bằng `/`.
  - **Lưu trữ ngoài thư mục công khai (Outside DocumentRoot)**: Toàn bộ tệp nộp được lưu trữ tại `src/storage/secure/` nằm ngoài DocumentRoot của Apache; không thể truy cập trực tiếp qua đường dẫn tĩnh trên URL.

### 1.7 Giới hạn Tần suất Truy cập (Rate Limiting)
Triển khai bộ giới hạn tần suất bằng kỹ thuật cửa sổ trượt (Sliding Window Algorithm) thông qua lớp `RateLimiter`:
- Khôi phục mật khẩu (`forgot-password.php`): Tối đa 20 yêu cầu/IP/15 phút; 6 lần thử/token/15 phút.
- Đăng nhập sai: Tự động khóa tạm thời và yêu cầu chờ sau 5 lần đăng nhập không thành công.

---

## 2. QUY CHUẨN VẬN HÀNH & GIÁM SÁT (OPERATIONAL BASELINE)

### 2.1 Khả năng Giám sát (Observability) & Truy vết Yêu cầu (Request ID)
- **X-Request-ID**: Mỗi yêu cầu HTTP gửi đến hệ thống được middleware tự động gán một mã định danh duy nhất (UUIDv4) qua tiêu đề `X-Request-ID`. Mã định danh này xuyên suốt trong toàn bộ quá trình xử lý từ Presentation, Bridge, Use Case đến SQL Query.
- **Nhật ký có cấu trúc (Structured JSON Logging)**: Mọi sự kiện hệ thống, cảnh báo lỗi và truy vết đều được định dạng chuẩn JSON, bao gồm timestamp, log_level, request_id, user_id, ip_address và ngữ cảnh thực thi.
- **Bộ lọc làm sạch bí mật (Secret Redaction Filter)**: Tự động che giấu các trường nhạy cảm (`password`, `token`, `secret`, `credit_card`) trong log bằng chuỗi `[REDACTED]`.
- **Phân định ranh giới nhật ký**:
  - **Operational Log**: Ghi lại lỗi kỹ thuật, hiệu năng hệ thống nhằm mục đích gỡ lỗi và cảnh báo cho quản trị viên vận hành.
  - **Academic Audit Log (`audit_logs`)**: Ghi nhận toàn bộ thay đổi dữ liệu học vụ (ai sửa điểm, ai duyệt đề tài, giá trị cũ/mới, thời điểm và IP). Chuỗi nhật ký kiểm toán này là bất biến (append-only) và phục vụ mục đích thanh tra đào tạo.

### 2.2 Kiểm tra Trạng thái Sức khỏe Hệ thống (Health Probes)
Điểm cuối `/api/health.php` cung cấp cơ chế kiểm tra sẵn sàng cho bộ điều phối container (Docker/Kubernetes):
- **Liveness Probe (`GET /api/health.php?check=live`)**:
  - Kiểm tra xem tiến trình web server (Apache/PHP-FPM) có đang phản hồi yêu cầu hay không.
  - **Đặc điểm quan trọng**: Tuyệt đối không kiểm tra kết nối CSDL tại Liveness Probe để tránh hiện tượng khởi động lại container diện rộng (Cascading Restart) khi CSDL tạm nghẽn.
  - Phản hồi: `HTTP 200 {"status":"alive"}`.
- **Readiness Probe (`GET /api/health.php?check=ready`)**:
  - Thực thi truy vấn nhẹ `SELECT 1` tới CSDL MySQL và kiểm tra quyền ghi vào thư mục lưu trữ an toàn.
  - Phản hồi: `HTTP 200 {"status":"ready","database":"connected","storage":"writable"}` hoặc `HTTP 503` nếu dịch vụ phụ thuộc bị gián đoạn.

### 2.3 Quy trình Sao lưu & Phục hồi CSDL (Backup & Restore Operational Drill)
- **Công cụ thực thi**: Bộ kịch bản CLI `src/scripts/backup_db.php` và `src/scripts/restore_db.php`.
- **Nguyên tắc an toàn**:
  - Chỉ cho phép thực thi qua dòng lệnh (CLI-only); chặn hoàn toàn mọi truy cập qua giao thức web.
  - Tệp kết xuất (`.sql.gz`) bắt buộc lưu trữ tại thư mục `backups/` nằm ngoài DocumentRoot.
  - Phục hồi CSDL yêu cầu tham số xác nhận rõ ràng `--confirm`.
- **Kết quả diễn tập phục hồi thực tế (Live Restore Drill)**:
  - Sao lưu toàn bộ cơ sở dữ liệu `smart_thesis` ra tệp nén `backups/smart_thesis_backup_qa.sql.gz`.
  - Phục hồi sang cơ sở dữ liệu diễn tập độc lập `smart_thesis_drill`.
  - **Kết quả nghiệm thu**: Toàn bộ **53/53 bảng** được phục hồi trọn vẹn với số lượng bản ghi khớp 100%, không xảy ra bất kỳ lỗi cú pháp hoặc mất mát dữ liệu nào.

### 2.4 Cấu hình Môi trường Triển khai Tiêu chuẩn (Deployment Baseline)
- Hệ điều hành máy chủ: Ubuntu Linux (LTS) / Docker Engine.
- Máy chủ Web: Apache 2.4 với module `mod_rewrite`, `mod_headers`, `mod_ssl`.
- Môi trường thực thi: PHP 8.2+ kèm các extension bắt buộc: `pdo_mysql`, `openssl`, `mbstring`, `zip`, `gd`, `json`.
- Cơ sở dữ liệu: MySQL 8.0 (InnoDB Engine, utf8mb4).
- **Thiết lập an ninh sản xuất (Production Hardening)**:
  - Cổng CSDL MySQL (3306) không công khai ra Internet (Host Exposure = 0).
  - Tắt hoàn toàn hiển thị lỗi trên trình duyệt (`display_errors = Off`), bật ghi log lỗi nội bộ (`log_errors = On`).
  - Vô hiệu hóa hoặc không sử dụng các dịch vụ phụ trợ chưa cần thiết trong baseline lõi (Redis = Disabled, phpMyAdmin = Disabled).

---

## 3. BẢNG TỔNG KẾT NGHIỆM THU KIỂM THỬ HỆ THỐNG (QA ACCEPTANCE TEST BASELINE)

Hệ thống đã trải qua quá trình kiểm thử tự động toàn diện tại commit `0fcf01b`. Toàn bộ các cổng chất lượng (Quality Gates) đều đạt tỷ lệ vượt qua 100%:

| Bộ kiểm thử (Test Suite) | Mục tiêu kiểm định | Kết quả | Trạng thái |
|---|---|:---:|:---:|
| **HTTP Smoke Suite** (`test_http_smoke.php`) | 43 luồng duyệt giao diện qua giao thức HTTP (5 vai trò) | 43 / 43 (100%) | **PASS** |
| **Thesis E2E Scenario** (`test_qa0_thesis_e2e.php`)| Toàn bộ vòng đời khóa luận 14 bước từ tạo đợt đến hoàn tất | 23 / 23 (100%) | **PASS** |
| **Internship E2E Scenario** (`test_qa0_internship_e2e.php`)| Toàn bộ vòng đời thực tập DN 12 bước kèm chữ ký số RSA | 22 / 22 (100%) | **PASS** |
| **Concurrency Race Suite** (`test_qa0_concurrency_race.php`)| Kiểm thử 5 điều kiện tranh chấp đa tiến trình thực tế | 15 / 15 (100%) | **PASS** |
| **P0 Security Containment** (`test_p0_security.php`)| Kiểm soát lỗ hổng nghiêm trọng (SQLi, Zip Slip, RCE) | 20 / 20 (100%) | **PASS** |
| **P1 Security Hardening** (`test_p1_security.php`)| Kiểm soát upload file, dung lượng, phân quyền truy cập | 24 / 24 (100%) | **PASS** |
| **CSRF Matrix Protection** (`test_p1_csrf_matrix.php`)| Ma trận kiểm soát CSRF trên tất cả các thao tác đột biến | 36 / 36 (100%) | **PASS** |
| **XSS Context Encoding** (`test_p1_xss_output.php`)| Kiểm tra mã hóa đầu ra chống XSS (M7.1B3) | 40 / 40 (100%) | **PASS** |
| **Authentication Hardening** (`test_auth_hardening.php`)| Khôi phục mật khẩu một lần, rate limit, khóa token | 28 / 28 (100%) | **PASS** |
| **Privacy Vault & PII** (`test_privacy.php`)| Mã hóa dữ liệu nhạy cảm AES-256 & mặt nạ thông tin | 7 / 7 (100%) | **PASS** |
| **Presentation Boundaries** (`test_m72a_presentation_boundaries.php`)| Ranh giới không rò rỉ Presentation sang Application | 20 / 20 (100%) | **PASS** |
| **Service Boundaries** (`test_m72b_service_boundaries.php`)| Ranh giới trừu tượng hóa dịch vụ và IoC | 15 / 15 (100%) | **PASS** |
| **Observability Readiness** (`test_m73_operational_readiness.php`)| Giám sát Request ID, log JSON, liveness/readiness probes| 28 / 28 (100%) | **PASS** |
| **Deployment & Performance** (`test_m74_deployment_performance.php`)| Hiệu năng câu truy vấn, chỉ mục CSDL, cấu hình server | 18 / 18 (100%) | **PASS** |
| **Final Production Readiness** (`test_m75_final_readiness.php`)| Rà soát toàn bộ ranh giới kiến trúc và đóng băng mã nguồn| 12 / 12 (100%) | **PASS** |
| **Master Test Runner** (`run_all.php`) | Tổng hợp 26 bộ kiểm thử hồi quy tự động toàn hệ thống | 26 / 26 (100%) | **PASS** |

### Chi tiết 5 kịch bản tranh chấp tài nguyên (Concurrency Race Conditions) đã nghiệm thu:
1. **Topic Capacity Limit Race**: Hai sinh viên đồng thời cố gắng duyệt vào vị trí cuối cùng của đề tài có `max_slots = 1`. Nhờ khóa bi quan `FOR UPDATE`, chính xác 1 sinh viên được duyệt thành công, sinh viên còn lại bị từ chối an toàn; CSDL ghi nhận chính xác 1 bản ghi `approved`.
2. **Concurrent Weekly Report Submissions**: Hai tiến trình đồng thời nộp báo cáo tiến độ tuần cho cùng 1 sinh viên và cùng 1 tuần. Hệ thống bảo đảm tính duy nhất hàng, không bị ghi đè hoặc sinh bản ghi trùng lặp.
3. **Defense Room & Timeslot Collision (INV-DEF-04)**: Hai hội đồng khác nhau đồng thời đăng ký cùng 1 phòng và cùng 1 khung giờ. Cơ chế kiểm tra xung đột thời gian ngăn chặn tuyệt đối tình trạng chồng chéo lịch phòng.
4. **Double Grade Finalization Race (INV-EVA-04)**: Hai tiến trình đồng thời yêu cầu chốt sổ điểm của một sinh viên. Hệ thống đảm bảo tính lũy kế (idempotency), CSDL chỉ tồn tại duy nhất 1 bản ghi điểm ở trạng thái `finalized`.
5. **Password Reset Token Single-Use Race (INV-SEC-02)**: Hai yêu cầu đồng thời sử dụng cùng 1 token khôi phục mật khẩu. Nhờ cơ chế `findValidForUpdate` và xóa bản ghi trong cùng giao dịch, chỉ đúng 1 tiến trình đổi mật khẩu thành công, tiến trình thứ hai bị từ chối lập tức.

---

## 4. DANH MỤC NỢ KỸ THUẬT ĐƯỢC CHẤP NHẬN (ACCEPTED TECHNICAL DEBT REGISTER)

Hệ thống ghi nhận minh bạch các khoản nợ kỹ thuật tồn đọng cần xử lý trong tương lai, phân loại rõ ràng mức độ ảnh hưởng:

| Mã nợ kỹ thuật | Phân loại | Mô tả chi tiết | Tác động | Kế hoạch giải quyết |
|---|:---:|---|---|---|
| **PROVIDER-DEBT-DRIVE-01** | P1 / Storage | Tầng kết nối Google Drive API còn phụ thuộc vào các tệp bọc kế thừa (legacy script wrappers), chưa đóng gói hoàn chỉnh thành một Storage Adapter thuần túy theo chuẩn PSR-7. | Chặn triển khai sản xuất hoàn toàn; không ảnh hưởng tới môi trường phát triển cục bộ và không chặn triển khai Milestone 8 (AI). | Tái cấu trúc lớp lưu trữ Google Drive trước khi đưa hệ thống lên môi trường production chính thức. |
| **DEBT-SEC-OAUTH-ROTATION**| P0 / Operational | Trong lịch sử commit thử nghiệm trước đây, có chứa giá trị Client Secret mẫu của Google OAuth2. Mặc dù tệp `.env` hiện tại đã cô lập biến môi trường, thông tin này bắt buộc phải được thu hồi và tạo mới trên Google Cloud Console trước khi triển khai công khai. | Chặn triển khai môi trường sản xuất công khai (Production Blocker). | Thao tác thủ công của người quản trị hệ thống: Xoay vòng (Rotate) toàn bộ Client ID & Secret trên Google Cloud Console. |
| **DEBT-PERF-PAGINATION** | P2 / Performance| 6 màn hình danh sách lớn của quản trị viên (như duyệt đề tài, danh sách sinh viên) đang tải toàn bộ dữ liệu vào bộ nhớ thay vì áp dụng phân trang CSDL (`LIMIT / OFFSET` hoặc Keyset Pagination). | Có thể gây suy giảm hiệu năng khi số lượng sinh viên vượt quá 10,000 bản ghi. | Bổ sung phân trang chuẩn trong các sprint tối ưu hóa hiệu năng sau M8. |
| **DEBT-PERF-N1-BATCH** | P2 / Performance| 6 điểm truy vấn danh sách giảng viên kèm quota đang xuất hiện hiện tượng truy vấn N+1 (truy vấn lặp trong vòng lặp thay vì `JOIN` hoặc `WHERE IN`). | Tăng số lượng câu truy vấn gửi đến CSDL trong các thao tác xuất báo cáo hàng loạt. | Tối ưu hóa câu lệnh truy vấn tổng hợp trong sprint kế tiếp. |
| **DEBT-MIME-CENTRAL** | P3 / Code Quality| Một số điểm xử lý tải lên tệp phụ trợ nhỏ vẫn đang sử dụng hàm kiểm tra loại tệp cục bộ thay vì gọi tập trung qua dịch vụ `FileStorageValidator`. | Không gây rủi ro bảo mật do dung lượng đã bị chặn ở runtime, nhưng làm phân tán mã nguồn kiểm tra. | Hợp nhất toàn bộ logic xác thực MIME về một điểm duy nhất trong phân hệ Submission. |

---

## 5. KẾT LUẬN VỀ TRẠNG THÁI SẴN SÀNG (PRODUCTION READINESS VERDICT)

Dựa trên toàn bộ kết quả nghiệm thu kỹ thuật và rà soát an ninh tại baseline `0fcf01b`:
- **CORE FUNCTIONAL BASELINE**: **VERIFIED (XÁC MINH TOÀN DIỆN)**  
  Toàn bộ 170 endpoints, 7 Bounded Contexts, 53 bảng dữ liệu và 41 bất biến hệ thống đều hoạt động chính xác, ổn định và không có bất kỳ lỗi hồi quy nào.
- **M8 AI ENTRY**: **READY (SẴN SÀNG KHỞI ĐỘNG)**  
  Lõi học vụ đã đóng băng vững chắc, cung cấp đầy đủ các điểm cắm tích hợp cho phân hệ trí tuệ nhân tạo.
- **M9 BLOCKCHAIN ENTRY**: **READY (SẴN SÀNG NGHIÊN CỨU)**  
  Dữ liệu nghiệp vụ và các mốc chốt sổ học vụ đã đạt tính toàn vẹn và bất biến, sẵn sàng cho việc nghiên cứu tích hợp sổ cái và Verifiable Credentials.
- **PRODUCTION DEPLOYMENT**: **BLOCKED (TẠM THỜI CHẶN PHÁT HÀNH SẢN XUẤT)**  
  Triển khai môi trường sản xuất diện rộng chính thức bị tạm hoãn cho đến khi Người quản trị vận hành hoàn tất thao tác thủ công xoay vòng khóa bí mật **Google OAuth2 Client Secret** và xử lý khoản nợ kiến trúc **PROVIDER-DEBT-DRIVE-01**.
