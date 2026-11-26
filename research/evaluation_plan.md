# Thiết Kế Thực Nghiệm (Experiment Design)

Bản kế hoạch này định nghĩa 5 thực nghiệm cụ thể để thu thập dữ liệu định lượng và định tính nhằm bảo vệ cho báo cáo Khóa luận và Bài báo khoa học.

## Experiment 1: Architecture Evaluation (Đánh giá Kiến trúc)
- **Mục đích**: Trả lời RQ1 (Tính dễ bảo trì).
- **Compare**: So sánh mã nguồn của *Legacy Smart-Thesis* và *New Proposed Architecture*.
- **Metrics**: 
  - *Maintainability Index* (Chỉ số bảo trì tính từ 0-100).
  - *Cyclomatic Complexity* (Độ phức tạp vòng).
  - *Code Duplication* (Tỷ lệ lặp mã).
- **Tools**: SonarQube hoặc PhpMetrics.

## Experiment 2: Blockchain Verification (Đánh giá Xác Thực Chuỗi Khối)
- **Mục đích**: Trả lời RQ2 (Tính toàn vẹn).
- **Setup**: Deploy Smart Contract lên Polygon Amoy Testnet. Viết script Python/JS sinh ra 1000 file PDF, băm và gửi liên tục lên chuỗi.
- **Metrics**:
  - *Verification Accuracy*: Tỷ lệ phát hiện giả mạo (Mong đợi 100%).
  - *Latency*: Thời gian hoàn thành 1 giao dịch (TX mining time).
  - *Transaction Cost*: Tính lượng Gas tiêu thụ trung bình quy đổi ra USD.

## Experiment 3: AI Recommendation (Đánh giá Gợi ý AI)
- **Mục đích**: Trả lời RQ3 (Tính thông minh của RAG/Embedding).
- **Setup**: Sử dụng tập dữ liệu (Dataset) gồm 500 sinh viên và 1000 đề tài. Sinh viên được yêu cầu chấm điểm 1-5 (Likert scale) cho độ phù hợp của 5 đề tài do AI gợi ý.
- **Metrics**:
  - *Precision@5* (Độ chính xác trong Top 5).
  - *Recall*.
  - *F1-score*.
  - *Similarity Score Threshold* (Ngưỡng tương đồng tối ưu).

## Experiment 4: Performance (Đánh giá Hiệu năng Hệ thống)
- **Mục đích**: Chứng minh khả năng chịu tải (Scalability).
- **Tools**: JMeter hoặc K6.
- **Setup**: Giả lập 100, 500, và 1000 Concurrent Users (Người dùng đồng thời) thực hiện gọi API `/api/v1/document/verify`.
- **Metrics**:
  - *Response Time* (Độ trễ phản hồi tính bằng ms).
  - *Throughput* (Requests per second - RPS).
  - *Error Rate* (Tỷ lệ request bị lỗi).

## Experiment 5: User Acceptance (Đánh giá Sự chấp nhận của Người dùng)
- **Mục đích**: Đánh giá tính thực tiễn (Practical Impact).
- **Method**: Khảo sát **System Usability Scale (SUS)** gồm 10 câu hỏi chuẩn hóa toàn cầu.
- **Participants (Người tham gia)**:
  - 30 Sinh viên (Đóng vai nộp bài và xem gợi ý).
  - 10 Giảng viên (Đóng vai chấm bài, check đạo văn).
  - 5 Nhân sự doanh nghiệp (Đóng vai xác thực CV sinh viên).
- **Target**: SUS Score > 68/100 (Mức trên trung bình, hệ thống tốt).
