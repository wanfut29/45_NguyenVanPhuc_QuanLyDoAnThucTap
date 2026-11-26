# Known Limitations & System Boundaries (Báo cáo Giới hạn & Biên kỹ thuật)

Tài liệu này công bố minh bạch các giới hạn kỹ thuật, ranh giới kiến trúc và trạng thái của các dịch vụ bên ngoài trong môi trường trình diễn Smart-Thesis.

---

## 1. Trợ lý Trí tuệ Nhân tạo (AI Intelligence Boundary)

- **Nhà cung cấp AI duy nhất**: Gemini Embedding (`models/gemini-embedding-2`, 768 chiều) là provider AI sản phẩm duy nhất được phê duyệt.
- **Không dùng AI giả lập hoặc Mock Vector**: Trong luồng sản phẩm (product path), hệ thống tuyệt đối không kích hoạt E5, OmniRoute, pseudo-vector, mock vector hay các mô hình sinh văn bản (generative AI) chưa được kiểm định.
- **Cơ chế Lexical Fallback trung thực**: Khi môi trường không được cấu hình khóa API Gemini hợp lệ, giao diện tìm kiếm tự động chuyển sang chế độ tìm kiếm từ khóa (BM25 Lexical Search) và gắn nhãn rõ ràng: `BM25 LEXICAL FALLBACK`. Hệ thống tuyệt đối không gắn nhãn "Semantic" hay "Hybrid" khi thực tế không gọi Gemini.

---

## 2. Niềm tin số & Chuỗi khối (Digital Trust & Blockchain Boundaries)

- **Cơ chế chứng thực Offline**: Hệ thống sử dụng Merkle Tree cục bộ xác định theo chuẩn RFC 8785 (JSON Canonicalization Scheme) và dấu thời gian RFC 3161 để tạo bằng chứng tính toàn vẹn cho hồ sơ học thuật E-Profile.
- **Ranh giới mạng Sepolia**: Kết nối tới mạng thử nghiệm Ethereum Sepolia được đánh dấu là `OFFLINE / UNAVAILABLE` trong môi trường demo.
  - Hệ thống không gửi giao dịch Sepolia trực tiếp trong buổi trình diễn.
  - Trạng thái RPC unavailable không được coi là xác minh thành công.
  - Không tạo các chứng chỉ học thuật giả lập trên blockchain ngoài dữ kiện đã được ký Merkle cục bộ.

---

## 3. Cổng Doanh nghiệp & Thực tập (B2B Portal Fail-Closed)

- **Nguyên tắc Fail-Closed**: Quyền truy cập vào cổng doanh nghiệp (`/enterprise/*`) chỉ được kích hoạt khi tài khoản người dùng có bản ghi liên kết thẩm quyền chính thức (authoritative mapping) trong bảng `enterprise_memberships` và được quản lý bởi `SqlEnterpriseAuthority`.
- **Nghiêm cấm suy diễn danh tính**: Hệ thống tuyệt đối không suy đoán quyền doanh nghiệp từ `user_id`, `email`, `username` hoặc tên doanh nghiệp trùng lặp. Mọi tài khoản không có bản ghi mapping hợp lệ đều bị từ chối truy cập ngay lập tức với mã lỗi HTTP 403 Forbidden.

---

## 4. Dịch vụ Tích hợp Bên thứ ba (External Services)

Trong môi trường demo cục bộ (local disposable runtime):
- **Google OAuth & Google Drive**: Tắt kích hoạt; sử dụng luồng đăng nhập tài khoản cục bộ bằng username và mật khẩu tổng hợp.
- **Google reCAPTCHA**: Bật chế độ bypass an toàn cho môi trường `APP_ENV=local` để không phụ thuộc vào kết nối mạng ngoài.
- **Email / SMTP**: Không gửi email thực tế ra Internet; các thông báo được ghi nhận vào nhật ký thông báo nội bộ trong CSDL.

---

## 5. Quy chuẩn Nghiệp vụ & Biểu mẫu Hội đồng

- **Nguồn quy chuẩn**: Hệ thống tuân thủ chặt chẽ các quy định và biểu mẫu BM2.5, BM2.6 của Nhà trường được chuẩn hóa trong repository.
- **Xử lý thiếu dữ liệu (Unresolved Source)**: Trong trường hợp một tiểu ban hoặc đề tài chưa có đầy đủ biên bản hoặc phiếu chấm BM2.5, hệ thống hiển thị rõ trạng thái `CHƯA GIẢI QUYẾT (UNRESOLVED)`. Hệ thống không tự động điền sẵn điểm số hoặc bịa đặt nội dung biên bản hội đồng.
