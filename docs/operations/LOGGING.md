# Operational Runbook: Structured Logging & Observability

Tài liệu đặc tả chuẩn nhật ký vận hành và chính sách bảo vệ dữ liệu trong Smart-Thesis.

---

## 1. Mục tiêu và Nguyên tắc

1. **Phân định ranh giới (Audit Log ≠ Operational Log):**
   - **Audit Log (`audit_logs` table):** Ghi nhận *ai* đã thay đổi trạng thái nghiệp vụ (đề tài, điểm số, đăng ký).
   - **Operational Log (Structured Logs):** Ghi nhận *hệ thống vận hành ra sao* (lỗi kết nối, thời gian phản hồi, ngoại lệ, cảnh báo bảo mật).
2. **Không lưu trữ Log vào CSDL nghiệp vụ:** Tránh làm phình bảng CSDL và gây khóa hàng khi hệ thống gặp tải lớn.
3. **Liên kết truy vết (Request Correlation):** Mọi bản ghi nhật ký phát sinh trong cùng một vòng đời request đều mang chung một `request_id`.

---

## 2. Cấu trúc Bản ghi Nhật ký (JSON Lines)

Mỗi sự kiện vận hành được ghi nhận dưới dạng một dòng JSON độc lập:

```json
{
  "timestamp": "2026-09-11T10:48:33Z",
  "level": "INFO",
  "event": "auth.login.success",
  "request_id": "8441155b0c69b3f75d00fa57c9b3c2b4",
  "actor_id": 42,
  "actor_role": "lecturer",
  "route": "/login.php",
  "component": "Identity",
  "result": "success",
  "duration_ms": 14.5,
  "message": "Người dùng đăng nhập thành công",
  "context": {
    "ip": "192.168.1.100"
  }
}
```

### Chi tiết các trường:
- `timestamp`: Thời điểm ghi nhận theo chuẩn UTC ISO-8601.
- `level`: Mức độ nghiêm trọng (`DEBUG`, `INFO`, `NOTICE`, `WARNING`, `ERROR`, `CRITICAL`).
- `event`: Mã định danh sự kiện chuẩn hóa (Taxonomy).
- `request_id`: Mã nhận diện duy nhất của request (16-byte hex hoặc incoming header hợp lệ).
- `actor_id` & `actor_role`: Định danh người dùng thực hiện (lấy an toàn từ session).
- `route`: Đường dẫn URI hoặc script thực thi.
- `component`: Phân hệ phát sinh sự kiện (`Identity`, `Security`, `Health`, `Provider`, `Backup`, v.v.).
- `result`: Kết quả xử lý (`success`, `failure`, `warning`).
- `duration_ms`: Thời gian xử lý tính bằng mili-giây (nếu đo đạc).
- `message`: Thông điệp ngắn gọn đã qua làm sạch PII.
- `context`: Thông tin ngữ cảnh bổ sung (tự động lọc bỏ các trường nhạy cảm).

---

## 3. Hệ thống Danh mục Sự kiện (Event Taxonomy)

| Phân loại | Mã sự kiện (Event Name) | Ý nghĩa |
| --------- | ----------------------- | ------- |
| **Xác thực & Danh tính** | `auth.login.success` | Đăng nhập thành công |
| | `auth.login.failed` | Đăng nhập thất bại (sai mật khẩu/tài khoản) |
| | `auth.logout` | Đăng xuất người dùng |
| | `auth.password_reset.requested` | Yêu cầu khôi phục mật khẩu |
| **Bảo mật** | `security.csrf.rejected` | Từ chối yêu cầu do CSRF token không hợp lệ |
| | `security.rate_limit.exceeded` | Vượt quá giới hạn tần suất yêu cầu |
| | `security.idor.denied` | Từ chối truy cập do vi phạm quyền sở hữu tài nguyên |
| **Nhà cung cấp ngoài** | `provider.gemini.call` | Gọi API Gemini AI |
| | `provider.gemini.failed` | Gọi API Gemini AI thất bại (timeout/error) |
| | `provider.drive.call` | Gọi API Google Drive |
| | `provider.drive.failed` | Gọi API Google Drive thất bại |
| | `provider.smtp.failed` | Gửi email SMTP thất bại |
| | `provider.tsa.failed` | Lấy chứng thực mốc thời gian TSA thất bại |
| **Hệ thống & Vận hành** | `system.exception.uncaught` | Bắt giữ ngoại lệ chưa xử lý |
| | `system.error.fatal_shutdown` | Bắt giữ lỗi PHP fatal shutdown |
| | `system.database.connection_failed`| Không thể kết nối cơ sở dữ liệu |
| **Sao lưu & Khôi phục** | `backup.started` | Bắt đầu tiến trình sao lưu CSDL |
| | `backup.completed` | Sao lưu CSDL hoàn tất |
| | `backup.failed` | Sao lưu CSDL thất bại |
| | `restore.started` | Bắt đầu tiến trình phục hồi CSDL |
| | `restore.completed` | Phục hồi CSDL hoàn tất |

---

## 4. Chính sách Ẩn giấu Dữ liệu Nhạy cảm (Redaction Policy)

AppLogger áp dụng cơ chế khử dữ liệu tự động 2 lớp:
1. **Khử Secrets theo Key:** Bất kỳ key nào trong context có chứa các từ khóa sau đều bị thay thế bằng `[REDACTED]`:
   `password`, `passwd`, `token`, `reset_token`, `csrf_token`, `oauth_secret`, `secret`, `erp_secret`, `authorization`, `cookie`, `session`, `api_key`, `private_key`, `credential`, `dean_approval_token`.
2. **Khử PII theo Giá trị (Regex Matching):**
   - Email -> `[REDACTED_EMAIL]`
   - Số điện thoại -> `[REDACTED_PHONE]`
   - Mã sinh viên -> `[REDACTED_ID]`
   - CCCD/CMND -> `[REDACTED_CCCD]`
   - Bearer Token -> `Bearer [REDACTED]`

---

## 5. Phân quyền và Luân chuyển Nhật ký (Log Rotation)

- **Vị trí lưu trữ:** Output chuyển thẳng tới `error_log()` chuẩn của hệ thống và vùng đệm của container Docker (`/dev/stderr` hoặc `/var/log/apache2/error.log`).
- **Luân chuyển log:** Được quản lý ở tầng hạ tầng qua `logrotate` của máy chủ hoặc Docker logging driver (ví dụ: `max-size: "50m"`, `max-file: "5"` trong docker-compose.yml).
- **Phân quyền:** Không cho phép quyền đọc công khai (chmod 640, sở hữu bởi `www-data:adm`). Tuyệt đối không đặt tệp log trong DocumentRoot (`src/`).
