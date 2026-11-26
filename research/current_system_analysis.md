# Phân Tích Hệ Thống Hiện Tại (Current System Analysis)

## 1. Software Analysis
- **Kiến trúc hiện tại**: Hệ thống là một Monolith lai (Transitional Hybrid). Giao diện và các xử lý cơ bản được viết theo dạng Script-per-page (Legacy Procedural PHP), trong khi phần logic lõi và AI được tách thành các module hướng dịch vụ (Service Layer) khá hiện đại.
- **Công nghệ sử dụng**: Vanilla PHP, MySQL 8.4, Redis, HTML5, TailwindCSS, Docker Compose.
- **Database design**: CSDL quan hệ (MySQL). Mức độ chuẩn hóa ở mức khá (chia bảng user, topic, registration) nhưng thiếu cấu trúc Multi-tenant, thiếu bảng Audit Log, và chưa có Version Control cho tài liệu.
- **Source code organization**: Tồn tại sự phân rã module tốt ở tầng `src/services` và `src/ai`. Tuy nhiên, tầng giao diện (như thư mục `src/student`) vi phạm nghiêm trọng nguyên tắc Separation of Concerns khi trộn lẫn HTML, logic và raw SQL.
- **Security issues**: Lỗ hổng tiềm ẩn về IDOR do thiếu phân quyền chi tiết tới từng bản ghi. Phụ thuộc lớn vào Session truyền thống và chưa có cơ chế JWT/OAuth2 bảo vệ API. Lưu trữ file cục bộ (`src/uploads`) mang rủi ro bị tấn công RCE.
- **Scalability issues**: Nút thắt cổ chai ở các truy vấn N+1 (N+1 queries problem). Không sử dụng Queue cho các tác vụ nặng (như tạo PDF, gọi AI) làm tăng độ trễ (Latency).

## 2. Business Analysis
- **Quy trình quản lý khóa luận**: Bao trùm vòng đời từ đề xuất đề tài, sinh viên đăng ký, giảng viên hướng dẫn, nộp báo cáo, đánh giá.
- **Quy trình thực tập**: Liên kết công ty, ứng tuyển, đánh giá của doanh nghiệp.
- **Vai trò sinh viên**: Đăng ký, làm việc, nộp báo cáo, nhận nhận xét.
- **Vai trò giảng viên**: Quản lý nhóm sinh viên, xem xét tài liệu, chấm điểm, kiểm tra tính trung thực học thuật.
- **Vai trò khoa (Admin/Đào tạo)**: Điều phối tổng thể, gán đề tài, lên lịch hội đồng bảo vệ.
- **Vai trò doanh nghiệp**: Cung cấp vị trí, quản lý thực tập sinh, cấp chứng nhận.

## 3. Technical Debt
- **Architectural debt**: Không có Front Controller, thiếu Router và Middleware. Phụ thuộc chặt chẽ vào cấu trúc đường dẫn vật lý của máy chủ web.
- **Code duplication**: Lặp lại các đoạn mã kết nối PDO và query CSDL khắp mọi nơi ở tầng View.
- **Tight coupling**: Logic hiển thị bị gắn chặt với Data Access Layer.
- **Security weakness**: Xác thực và phân quyền (Auth) được chèn thủ công (manual includes), dễ sinh ra lỗi do con người (Human Error).
- **Maintainability issues**: Việc refactoring CSDL (như đổi tên cột) đòi hỏi thao tác tìm kiếm-thay thế trên toàn bộ hàng trăm file giao diện, gây rủi ro đứt gãy hệ thống rất lớn.
