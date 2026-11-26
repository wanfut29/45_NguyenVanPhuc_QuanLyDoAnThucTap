# Operational Runbook: Incident Response Playbook

Quy trình 8 bước xử lý sự cố vận hành dựa trên Request ID và nhật ký có cấu trúc trong Smart-Thesis.

---

## Quy trình 8 bước xử lý sự cố (8-Step Incident Response Workflow)

```mermaid
graph TD
    Step1[1. Ghi nhận Request ID] --> Step2[2. Tra cứu Log sự kiện]
    Step2 --> Step3[3. Xác định Phân hệ / Nhà cung cấp]
    Step3 --> Step4[4. Đánh giá Mức độ ảnh hưởng]
    Step4 --> Step5[5. Kiểm tra Trạng thái CSDL / Ổ đĩa]
    Step5 --> Step6[6. Bảo toàn Vết kiểm toán Audit Trail]
    Step6 --> Step7[7. Khắc phục / Phục hồi an toàn]
    Step7 --> Step8[8. Lập Hồ sơ & Đóng sự cố]
```

---

### Bước 1: Ghi nhận Request ID (Capture Request ID)
- Khi người dùng hoặc hệ thống giám sát báo lỗi, tiếp nhận mã `Request ID` hiển thị trên màn hình lỗi hoặc trong header HTTP:
  ```text
  X-Request-ID: 8441155b0c69b3f75d00fa57c9b3c2b4
  ```

---

### Bước 2: Tra cứu Log sự kiện liên quan (Find Relevant Log Event)
- Tìm kiếm toàn bộ các dòng log liên quan đến `request_id` này trong nhật ký vận hành:
  ```bash
  grep "8441155b0c69b3f75d00fa57c9b3c2b4" /var/log/apache2/error.log
  ```
- Hoặc lọc theo định dạng JSON với `jq`:
  ```bash
  grep "8441155b0c69b3f75d00fa57c9b3c2b4" /var/log/apache2/error.log | jq .
  ```

---

### Bước 3: Xác định Phân hệ / Nhà cung cấp (Identify Component / Provider)
- Đọc trường `component` và `event` trong log:
  - Nếu `event` bắt đầu bằng `provider.gemini.*` -> Sự cố dịch vụ Gemini AI.
  - Nếu `event` bắt đầu bằng `provider.drive.*` -> Sự cố kết nối hoặc hạn ngạch Google Drive.
  - Nếu `event` là `system.database.connection_failed` -> Cơ sở dữ liệu MySQL bị ngắt kết nối.
  - Nếu `event` bắt đầu bằng `security.*` -> Cảnh báo hành vi tấn công (CSRF, Brute-force).

---

### Bước 4: Đánh giá Mức độ ảnh hưởng (Determine User / Business Impact)
- Phân loại mức độ nghiêm trọng:
  - **SEV-1 (Khẩn cấp):** Toàn bộ hệ thống không thể truy cập, CSDL sập, dịch vụ đăng nhập tê liệt.
  - **SEV-2 (Nghiêm trọng):** Một phân hệ nghiệp vụ cốt lõi bị lỗi (nộp bài, phân bổ hội đồng).
  - **SEV-3 (Trung bình):** Một dịch vụ hỗ trợ gặp trục trặc (gợi ý đề tài AI không phản hồi, email thông báo bị chậm). Người dùng vẫn thực hiện được các quy trình thủ công.
  - **SEV-4 (Thấp):** Cảnh báo nhỏ, lỗi giao diện hoặc warning không gây mất mát dữ liệu.

---

### Bước 5: Kiểm tra Trạng thái CSDL / Lưu trữ (Check DB / Storage State)
- Chạy kiểm tra sẵn sàng nhanh:
  ```bash
  curl -i http://localhost:8080/api/health.php?check=ready
  ```
- Kiểm tra dung lượng ổ đĩa:
  ```bash
  df -h
  ```
- Kiểm tra bảng CSDL liên quan xem có giao dịch dở dang hay khóa bảng kéo dài:
  ```bash
  mysqladmin -u root -p status
  ```

---

### Bước 6: Bảo toàn Vết kiểm toán (Preserve Audit Trail)
- Tuyệt đối không xóa bảng `audit_logs` hoặc làm biến đổi dữ liệu nhật ký trong quá trình xử lý sự cố.
- Nếu nghi ngờ sự cố an ninh mạng, sao chép nhật ký hiện tại ra vùng cách ly an toàn để phục vụ điều tra số học.

---

### Bước 7: Khắc phục / Phục hồi an toàn (Rollback / Retry Only If Safe)
- **Đối với lỗi dịch vụ ngoài tạm thời (AI, TSA):** Hệ thống được thiết kế chịu lỗi (fail-gracefully), không thử lại dồn dập tránh gây cạn kiệt tài nguyên.
- **Đối với lỗi CSDL hoặc hỏng cấu trúc:**
  - Nếu cần phục hồi, thực hiện sao lưu trạng thái hiện tại trước (`backup_db.php`).
  - Phục hồi từ bản sao lưu gần nhất theo đúng quy trình `BACKUP_RESTORE.md`.
- **Tuyệt đối không chạy lệnh sửa đổi dữ liệu tự phát trực tiếp trên Production.**

---

### Bước 8: Lập Hồ sơ & Đóng sự cố (Record Incident Resolution)
- Ghi nhận báo cáo sau sự cố (Post-Mortem):
  - Nguyên nhân gốc rễ (Root Cause Analysis - RCA).
  - Khoảng thời gian gián đoạn dịch vụ (Downtime / MTTR).
  - Các biện pháp phòng ngừa và kế hoạch cải tiến.
- Cập nhật trạng thái sự cố cho các bên liên quan.
