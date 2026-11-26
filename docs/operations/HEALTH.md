# Operational Runbook: Health & Readiness Probes

Tài liệu hướng dẫn giám sát và chẩn đoán trạng thái vận hành của hệ thống Smart-Thesis.

---

## 1. Tổng quan Endpoint

Smart-Thesis cung cấp endpoint chẩn đoán chuẩn hóa tại:
```text
GET /api/health.php
```

Hỗ trợ hai chế độ thăm dò (probes):
1. **Liveness Probe** (`?check=live` hoặc mặc định)
2. **Readiness Probe** (`?check=ready`)

---

## 2. Liveness Probe (Kiểm tra tiến trình sống)

### Mục đích
Xác định tiến trình PHP-FPM / Apache đang chạy và phản hồi HTTP bình thường. Không thực hiện truy vấn cơ sở dữ liệu và không gọi dịch vụ bên thứ ba để đảm bảo độ trễ thấp và tính sẵn sàng cao.

### Lệnh kiểm tra
```bash
curl -i http://localhost:8080/api/health.php
# hoặc
curl -i http://localhost:8080/api/health.php?check=live
```

### Phản hồi chuẩn (HTTP 200 OK)
```json
{
  "status": "ok",
  "check": "live"
}
```

### Cấu hình Docker Compose Healthcheck
```yaml
healthcheck:
  test: ["CMD-SHELL", "curl -f http://localhost/api/health.php || exit 1"]
  interval: 15s
  timeout: 5s
  retries: 3
  start_period: 10s
```

---

## 3. Readiness Probe (Kiểm tra sẵn sàng phục vụ)

### Mục đích
Kiểm tra xem hệ thống đã sẵn sàng xử lý các yêu cầu nghiệp vụ cốt lõi hay chưa.
Các bước kiểm tra bao gồm:
1. **Kết nối Cơ sở dữ liệu:** Thực hiện truy vấn nhẹ `SELECT 1`.
2. **Phân vùng lưu trữ:** Kiểm tra thư mục tải lên tài liệu (`src/uploads/`) có quyền ghi.

*Lưu ý:* Các dịch vụ bên ngoài không bắt buộc (như Gemini AI, Google Drive) **không** làm gián đoạn trạng thái Readiness nếu gặp sự cố tạm thời (Gate B/C).

### Lệnh kiểm tra
```bash
curl -i http://localhost:8080/api/health.php?check=ready
```

### Phản hồi khi Sẵn sàng (HTTP 200 OK)
```json
{
  "status": "ok",
  "check": "ready"
}
```

### Phản hồi khi Chưa sẵn sàng (HTTP 503 Service Unavailable - Gate C Minimal)
```json
{
  "status": "unavailable",
  "check": "ready"
}
```

---

## 4. Nguyên tắc An toàn Thông tin
1. Endpoint sức khỏe **không** để lộ thông tin nhạy cảm: địa chỉ host CSDL, tên đăng nhập, đường dẫn tệp nội bộ, mật khẩu hay chi tiết ngoại lệ.
2. Mọi phản hồi lỗi đều đi kèm `request_id` để tra cứu trong nhật ký hệ thống.
3. Header phản hồi luôn chứa `Cache-Control: no-store, no-cache, must-revalidate` và `X-Request-ID`.
