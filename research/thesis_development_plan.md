# Kế Hoạch Phát Triển Khóa Luận 12 Tháng (Thesis Development Roadmap)

Lộ trình này được thiết kế bài bản theo khung 8 bước nghiên cứu khoa học, nhằm đảm bảo tiến độ hoàn thành hệ thống "Smart-Thesis" và xuất bản bài báo khoa học.

## Giai đoạn 1: Khởi động & Nghiên cứu lý thuyết (Tháng 1-2)
*(Hoàn thành Bước 1 & Bước 2)*
- **Mục tiêu**: Hiểu rõ miền tri thức (Domain knowledge) và xác định rõ khoảng trống nghiên cứu.
- **Nhiệm vụ**:
  - Xác định bài toán thực tế và thu thập pain-points từ Khoa/Phòng đào tạo.
  - Thực hiện Lược khảo tài liệu (Literature Review): Tìm và phân tích 10-15 bài báo Q1/Q2 (IEEE, ACM) về AI RAG trong giáo dục và Blockchain trong xác thực tài liệu.
  - Định hình Rõ ràng Đóng góp Khoa học (Bước 3).
- **Đầu ra mong đợi**: Chốt được Research Questions và bản nháp Chương Tổng quan.

## Giai đoạn 2: Phân Tích, Thiết Kế & Thu Thập Dữ Liệu (Tháng 3-4)
*(Hoàn thành Bước 4 & Bắt đầu Bước 6)*
- **Mục tiêu**: Thiết kế bản vẽ kỹ thuật (Blueprint) và chuẩn bị dữ liệu.
- **Nhiệm vụ**:
  - **Thiết kế Kiến trúc (Bước 4):** Lên sơ đồ hệ thống. Cực kỳ quan trọng: Phân tách rõ ràng **Module Nghiệp vụ** (CRUD người dùng, quản lý đề tài) với **Module Lõi Nghiên cứu** (AI Pipeline, Blockchain Node/Smart Contract). Giải thích rõ lý do chọn công nghệ (Ví dụ: tại sao dùng Python/FastAPI cho AI, tại sao dùng Solidity/Polygon cho Blockchain).
  - **Thu thập dữ liệu (Bước 6):** Xin phép Khoa CNTT/Thư viện để trích xuất bộ dữ liệu khóa luận cũ (PDF, metadata) làm dữ liệu thực tế thay vì dùng dữ liệu giả lập. Việc này cần làm sớm để xử lý các vấn đề xin phép.
- **Đầu ra mong đợi**: File Thiết kế Hệ thống (System_Design_Document.pdf) và Bộ Dataset thô.

## Giai đoạn 3: Cài đặt Module Nghiệp vụ & Module Lõi (Tháng 5-8)
*(Tiếp tục Bước 6)*
- **Mục tiêu**: Xây dựng hệ thống (MVP).
- **Nhiệm vụ**:
  - *Tháng 5-6:* Lập trình tầng Base Framework (Authentication, Roles, Academic Domain CRUD) cho nhà trường và sinh viên.
  - *Tháng 7-8:* Cài đặt Module Lõi (AI RAG Chatbot & Blockchain Hashing/Verification). Xử lý và làm sạch bộ dữ liệu thực tế (Cleaning/Embedding data).
- **Đầu ra mong đợi**: Sản phẩm phần mềm chạy được luồng cơ bản.

## Giai đoạn 4: Đánh Giá Thực Nghiệm & Phân Tích (Tháng 9-10)
*(Hoàn thành Bước 5 & Bước 7)*
- **Mục tiêu**: Chạy thực nghiệm thu thập số liệu khoa học.
- **Nhiệm vụ**:
  - Dựa trên phương án thiết kế đánh giá (Bước 5), tiến hành chạy thử thuật toán và hệ thống.
  - **Thực nghiệm (Bước 7):** Chạy so sánh (AI RAG vs Keyword Search, Blockchain vs Database truyền thống). 
  - Phân tích chuyên sâu: Không chỉ báo cáo số liệu mà cần thảo luận *tại sao* kết quả như vậy, so sánh với các baseline từ các nghiên cứu trước (trong Literature Review) và chỉ ra hạn chế của giải pháp.
- **Đầu ra mong đợi**: Bảng số liệu, biểu đồ so sánh, kết quả khảo sát người dùng (SUS).

## Giai đoạn 5: Viết Báo Cáo & Chuyển Đổi Bài Báo (Tháng 11-12)
*(Hoàn thành Bước 8)*
- **Mục tiêu**: Hoàn thiện quyển Khóa luận và Bản thảo (Manuscript) gửi tạp chí/hội nghị.
- **Nhiệm vụ**:
  - Viết báo cáo khóa luận tuân thủ chặt chẽ cấu trúc bài báo khoa học chuẩn: 
    1. Giới thiệu (Introduction)
    2. Lược khảo tài liệu (Related Work)
    3. Phương pháp & Đề xuất (Methodology/Proposed System)
    4. Thực nghiệm & Kết quả (Experiments & Results)
    5. Thảo luận & Kết luận (Discussion & Conclusion)
  - Biên tập lại một phiên bản 6-8 trang (tiếng Anh) theo định dạng IEEE/ACM để submit.
- **Đầu ra mong đợi**: Cuốn báo cáo khóa luận hoàn chỉnh & Bản thảo Paper (Manuscript) sẵn sàng nộp.
