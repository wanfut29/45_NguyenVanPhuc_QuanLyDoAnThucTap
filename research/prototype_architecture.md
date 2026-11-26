# Kiến Trúc Nguyên Mẫu Thực Nghiệm (Prototype Architecture)

Hệ thống Prototype (nguyên mẫu) dùng để chứng minh tính khả thi của khung nghiên cứu sẽ được phân rã thành các module API cụ thể như sau:

## 1. Core Platform (Hệ Thống Lõi)
- **Authentication**: JWT-based login (loại bỏ Session truyền thống). Hỗ trợ Single Sign-On (SSO) với tài khoản email Trường (Google Workspace).
- **Authorization & RBAC**: Hệ thống phân quyền động. Middleware chặn các request API không hợp lệ.
- **Audit Logging**: Ghi nhận toàn bộ thao tác thay đổi dữ liệu của hệ thống (ai sửa điểm, ai duyệt đề tài) lưu vào Database.

## 2. Academic Domain (Phân Hệ Học Thuật)
- **Thesis Topic**: Quản lý vòng đời đề tài (Tạo -> Chờ duyệt -> Mở đăng ký -> Gán sinh viên).
- **Registration**: Luồng sinh viên đăng ký nguyện vọng.
- **Supervisor & Review**: Chức năng phân công giảng viên hướng dẫn và giảng viên phản biện.
- **Defense**: Lập lịch hội đồng bảo vệ, nhập điểm số.

## 3. Internship Domain (Phân Hệ Thực Tập - Cổng Doanh Nghiệp)
- **Enterprise Account**: Luồng đăng ký tài khoản cho công ty đối tác.
- **Internship Position**: Công ty đăng tải nhu cầu tuyển dụng thực tập sinh.
- **Evaluation**: Cung cấp Form số hóa để HR công ty chấm điểm và nhận xét sinh viên bằng chữ ký số.

## 4. Document Security (Phân Hệ Bảo Mật Tài Liệu)
- **Upload & Storage**: Chuyển từ Local Storage sang mô phỏng S3 Object Storage (MinIO hoặc AWS S3).
- **Version Control**: Lưu trữ nhiều phiên bản của một báo cáo (Draft 1, Final, Revised).
- **Encryption**: Mã hóa file tại chỗ (Encryption at rest).
- **Hash Verification**: Tính toán tự động mã SHA-256 khi file upload hoàn tất.

## 5. AI Platform (Phân Hệ Trợ Lý Trí Tuệ Nhân Tạo)
- **Topic Recommendation**: API nhận ID sinh viên, trả về danh sách 5 đề tài phù hợp nhất (dựa trên kỹ năng và lịch sử học tập).
- **Document Analysis**: API nhận file PDF, trả về bảng phân tích ngữ pháp, bố cục và tỷ lệ trùng lặp ý tưởng (Semantic Plagiarism).
- **Academic Assistant**: Chatbot tích hợp RAG để sinh viên hỏi-đáp về quy chế nhà trường.

## 6. Blockchain Platform (Phân Hệ Chuỗi Khối)
- **Document Registry**: Module kết nối (Web3.js/Ethers.php) tới Testnet để đẩy Hash lên Smart Contract.
- **Credential Verification**: Cổng (Portal) công khai, cho phép người ngoài hệ thống (Nhà tuyển dụng) upload file PDF để xác thực xem file này có khớp với bản gốc đã nộp cho trường hay không.
