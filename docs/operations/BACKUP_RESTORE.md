# Operational Runbook: Database Backup & Recovery

Quy trình chuẩn về sao lưu và phục hồi cơ sở dữ liệu cho hệ thống Smart-Thesis.

---

## 1. Quy định An toàn Vận hành

> [!CAUTION]
> 1. **Tuyệt đối không chạy phục hồi trực tiếp lên môi trường Production** mà không có bản sao lưu tức thời trước đó.
> 2. **Chỉ thực thi qua giao diện dòng lệnh (CLI):** Cả hai script `backup_db.php` và `restore_db.php` đều bị chặn truy cập từ Web (HTTP 404).
> 3. **Bảo vệ thông tin đăng nhập:** Mật khẩu kết nối CSDL được truyền an toàn qua biến môi trường ngầm định (`MYSQL_PWD`), tuyệt đối không hiển thị trong danh sách tiến trình (`ps aux`).
> 4. **Vị trí lưu trữ:** Bản sao lưu nằm tại thư mục `backups/` ở thư mục gốc của dự án, nằm hoàn toàn bên ngoài DocumentRoot (`src/`), được bảo vệ bổ sung bởi `.htaccess` (`Require all denied`).

---

## 2. Quy trình Sao lưu Cơ sở dữ liệu (Backup)

### Lệnh thực thi
```bash
# Chạy trực tiếp từ thư mục gốc dự án
php src/scripts/backup_db.php
```

### Hoạt động nội bộ
1. Nạp cấu hình từ `.env` (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`).
2. Kiểm tra tiện ích `mysqldump`.
3. Xuất toàn bộ cấu trúc bảng, dữ liệu, triggers và stored procedures với các cờ tối ưu:
   `--single-transaction --quick --routines --triggers`.
4. Nén tệp sao lưu bằng `gzip` thành:
   `backups/smart-thesis-YYYYMMDD-HHMMSS.sql.gz`
5. Kiểm tra dung lượng tệp (`filesize > 0`). Nếu thành công, ghi nhận sự kiện `backup.completed` qua AppLogger và trả về mã thoát `0`.

### Tự động hóa qua Cron Job (Gợi ý trên máy chủ)
Để tự động sao lưu hàng ngày vào lúc 02:00 sáng:
```cron
0 2 * * * /usr/bin/php /var/www/html/src/scripts/backup_db.php >> /var/log/smart_thesis_backup.log 2>&1
```

---

## 3. Quy trình Phục hồi Cơ sở dữ liệu (Restore)

### Kiểm tra an toàn trước khi phục hồi
1. Xác định tệp sao lưu hợp lệ cần phục hồi.
2. Sao lưu lại trạng thái CSDL hiện tại trước khi ghi đè:
   ```bash
   php src/scripts/backup_db.php
   ```

### Lệnh thực thi phục hồi
Script phục hồi yêu cầu bắt buộc cờ `--confirm` để tránh nhầm lẫn:
```bash
php src/scripts/restore_db.php --file=backups/smart-thesis-20260911-104833.sql.gz --confirm
```

### Các bước xác minh sau phục hồi (Post-Recovery Verification)
1. Kiểm tra trạng thái sẵn sàng của hệ thống:
   ```bash
   php src/scripts/defense_healthcheck.php
   # hoặc
   curl -i http://localhost:8080/api/health.php?check=ready
   ```
2. Chạy bộ kiểm thử kiểm định toàn diện:
   ```bash
   php src/tests/run_all.php
   ```
3. Đăng nhập kiểm tra giao diện quản trị viên và sinh viên.
