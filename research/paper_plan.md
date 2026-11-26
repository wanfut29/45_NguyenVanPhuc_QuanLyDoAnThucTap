# Kế Hoạch Bài Báo Khoa Học (IEEE/ACM Paper Plan)

## Tiêu đề (Title)
**A Unified Framework for Intelligent Academic Management: Integrating LLM-based Recommendation and Blockchain Verification**

## Tóm tắt (Abstract)
(Tóm tắt ngắn gọn vấn đề về sự thiếu hụt niềm tin trong lưu trữ tài liệu đại học và sự phân mảnh trong quản lý. Đưa ra giải pháp đề xuất: Một hệ thống lai ghép Blockchain để xác thực và RAG AI để gợi ý. Tóm tắt kết quả thực nghiệm: Giảm X% thời gian, phát hiện 100% giả mạo).

## 1. Introduction (Mở đầu)
- **Problem**: Các hệ thống giáo dục đại học (LMS) hiện nay xử lý tốt việc lưu trữ nhưng thiếu khả năng chống chối bỏ (non-repudiation) và chưa tận dụng được AI trong xử lý ngữ nghĩa.
- **Motivation**: Nhu cầu thực tế từ việc làm giả văn bằng ngày càng tinh vi và sinh viên gặp khó khăn trong việc chọn định hướng nghiên cứu.
- **Contribution**: (1) Khung kiến trúc mới, (2) Cơ chế xác thực Off-chain storage, (3) Mô hình gợi ý AI.
- *Hình ảnh cần có*: Một sơ đồ động lực (Motivation diagram) chỉ ra các điểm nghẽn của quy trình hiện tại.

## 2. Related Work (Các nghiên cứu liên quan)
- Đánh giá các bài báo cũ về Blockchain trong giáo dục (thường chỉ tập trung vào cấp phát bằng cấp, ít chú trọng quá trình làm khóa luận).
- Các hệ thống AI trong giáo dục (thường là chatbot rời rạc, chưa nhúng sâu vào workflow).

## 3. Proposed Framework (Khung Đề Xuất)
- Trình bày toàn bộ Conceptual Framework (Sự kết nối giữa Student, University, Enterprise qua lớp AI và Blockchain).
- *Hình ảnh cần có*: Block diagram của tổng thể Framework.

## 4. System Architecture (Kiến Trúc Hệ Thống)
- Giải thích thiết kế Modular Monolith.
- Sơ đồ tương tác (Sequence diagram) của luồng nộp báo cáo: `User -> API -> Hash -> Blockchain -> DB`.
- *Hình ảnh cần có*: Architecture Diagram và Sequence Diagram cho thuật toán băm dữ liệu.

## 5. Implementation (Triển Khai Nguyên Mẫu)
- Trình bày công nghệ sử dụng (PHP, React, Solidity, OpenAI API).
- Giới thiệu giao diện (Screenshot) chứng minh hệ thống đã thực sự được xây dựng (Prototype).
- *Dữ liệu cần thu thập*: Mã nguồn Smart Contract (trích đoạn 1 vài hàm chính).

## 6. Experimental Evaluation (Đánh giá Thực nghiệm)
- Phương pháp thiết lập bài test (Môi trường Testnet, cấu hình Server test).
- Đo lường 3 yếu tố: Hiệu năng phần mềm (Software Performance), Tốc độ Blockchain, Độ chính xác của AI.

## 7. Results (Kết Quả)
- **Hình 1**: Biểu đồ so sánh thời gian phản hồi (Response time) giữa việc lưu full file lên chuỗi (trên lý thuyết) vs cách lưu Hash.
- **Hình 2**: Biểu đồ đo Precision/Recall của AI Recommendation.
- **Bảng 1**: Thống kê kết quả khảo sát sự hài lòng (SUS score) từ 30 người dùng.

## 8. Discussion (Thảo Luận)
- Điểm mạnh của mô hình: Rẻ (Gas fee thấp), nhanh, bảo mật.
- Hạn chế: Khó áp dụng nếu File PDF chứa thông tin động thay đổi liên tục. Phụ thuộc API LLM bên thứ 3.

## 9. Conclusion (Kết Luận)
- Khẳng định lại các đóng góp. Hướng phát triển tương lai (Mở rộng thành mạng lưới Blockchain liên trường - Consortium Blockchain).
