# Các Câu Hỏi Nghiên Cứu (Research Questions)

Để định hướng và đánh giá sự thành công của đề tài, 4 câu hỏi nghiên cứu (RQ) sau đây được đặt ra:

## RQ1: How can scalable software architecture improve university academic management systems?
*(Làm thế nào một kiến trúc phần mềm có khả năng mở rộng cải thiện được các hệ thống quản lý học thuật đại học?)*
- **Research Objective**: Thiết kế và so sánh kiến trúc Modular Monolith/Clean Architecture với Legacy System (Hệ thống cũ).
- **Hypothesis**: Kiến trúc mới (Domain-driven) làm giảm độ phức tạp Cyclomatic và giảm đáng kể nợ kỹ thuật so với thiết kế Script-per-page cũ.
- **Methodology**: Design Science Research (Tái thiết kế hệ thống).
- **Dataset**: Source code của hệ thống Smart-Thesis phiên bản Legacy.
- **Evaluation Metrics**: Maintainability Index, Cyclomatic Complexity, Code Duplication (%), Test Coverage (%).

## RQ2: How can blockchain-based verification improve academic document integrity?
*(Làm thế nào xác thực dựa trên Blockchain cải thiện tính toàn vẹn của tài liệu học thuật?)*
- **Research Objective**: Phát triển một mô hình tin cậy (Trust Layer) không yêu cầu lưu trữ file trên chuỗi (Off-chain storage, On-chain hashing).
- **Hypothesis**: Hệ thống sẽ phát hiện 100% các sửa đổi trái phép đối với tài liệu học thuật (chống chối bỏ) với độ trễ giao dịch chấp nhận được.
- **Methodology**: Experimental Research (Triển khai Smart Contract trên Testnet và thực hiện mô phỏng tấn công thay đổi dữ liệu).
- **Dataset**: Một bộ tài liệu PDF mô phỏng (khoảng 1000 báo cáo đồ án).
- **Evaluation Metrics**: Verification Accuracy (%), Latency (Thời gian xác thực), Transaction Cost (Chi phí Gas estimate).

## RQ3: How can AI improve thesis recommendation and academic document analysis?
*(LLM và RAG có thể cải thiện việc gợi ý đề tài và phân tích tài liệu học thuật như thế nào?)*
- **Research Objective**: Áp dụng LLM (Large Language Models) và RAG (Retrieval-Augmented Generation) vào việc gợi ý đề tài và phân tích điểm tương đồng.
- **Hypothesis**: Embedding-based recommendation mang lại độ chính xác cao hơn so với tìm kiếm theo từ khóa (Keyword-based search) truyền thống trong ngữ cảnh học thuật.
- **Methodology**: Experimental Research.
- **Dataset**: Bảng dữ liệu bao gồm hồ sơ năng lực của 500 sinh viên, danh sách 1000 đề tài nghiên cứu (có thể dùng dữ liệu giả lập).
- **Evaluation Metrics**: Precision, Recall, F1-score của kết quả gợi ý; Mean Reciprocal Rank (MRR); Tốc độ truy xuất Vector DB.

## RQ4: How does the proposed architecture improve maintainability compared with legacy systems?
*(Kiến trúc được đề xuất có cải thiện được khả năng bảo trì phần mềm và sự thỏa mãn của người dùng so với hệ thống cũ không?)*
- **Research Objective**: Đánh giá toàn diện giá trị thực tiễn (Practical Impact) của hệ thống phần mềm sau khi tích hợp.
- **Hypothesis**: Người dùng (giảng viên, sinh viên) nhận thấy hệ thống dễ sử dụng hơn và giảm thời gian hoàn thành các tác vụ học thuật; hệ thống chịu tải tốt hơn.
- **Methodology**: Case Study & Survey.
- **Dataset**: Dữ liệu từ khảo sát 50 người dùng (Sinh viên, giảng viên). Log server dưới áp lực tải giả lập.
- **Evaluation Metrics**: System Usability Scale (SUS) Score, Throughput (Requests per second), Response Time (ms).
