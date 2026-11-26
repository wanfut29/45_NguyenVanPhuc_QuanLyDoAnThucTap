# Tổng Quan Nghiên Cứu (Research Overview)

## Tên Đề Tài
**"Smart-Thesis: An Intelligent University Academic Management Platform with AI Assistance and Blockchain-based Academic Document Integrity Verification"**

*(Smart-Thesis: Nền tảng Quản lý Học thuật Đại học Thông minh tích hợp Trợ lý AI và Hệ thống Xác thực Tính nguyên vẹn Tài liệu Học thuật dựa trên Blockchain)*

---

## 1. Bài toán và Khảo sát hiện trạng (Introduction & Problem Statement)
*(Bước 1: Xác định bài toán và khảo sát hiện trạng)*

**Bối cảnh:** Các trường đại học đang số hóa vòng đời học thuật. Tuy nhiên, quy trình quản lý khóa luận hiện tại vẫn nặng tính thủ công và tồn tại nhiều lỗ hổng về độ tin cậy của tài liệu.

**Vấn đề thực tế (Pain points):**
- **Đối với sinh viên & giảng viên:** Khó khăn trong việc tìm kiếm, tổng hợp tài liệu tham khảo phù hợp, dẫn đến mất nhiều thời gian trong giai đoạn chọn đề tài và viết báo cáo.
- **Đối với Phòng Đào tạo & Nhà trường:** Rủi ro gian lận học thuật, làm giả văn bằng/báo cáo khóa luận ngày càng tinh vi. Việc xác minh tính toàn vẹn của một đồ án đã nộp sau nhiều năm là rất khó khăn do dữ liệu lưu trữ tập trung dễ bị can thiệp.

**Khảo sát khoảng trống (Gap Analysis):** 
Các hệ thống quản lý học thuật hiện tại (như Moodle, Blackboard) hay các nền tảng nội bộ chủ yếu tập trung vào tính năng quản trị (CRUD workflow) mà thiếu đi:
1. Trợ lý thông minh (AI) hiểu được ngữ nghĩa học thuật để hỗ trợ sinh viên tối ưu hóa quá trình tổng quan tài liệu.
2. Cơ chế lưu vết bất biến (immutable) và phân tán để xác thực tính toàn vẹn của báo cáo mà không cần phụ thuộc vào bên thứ ba trung gian.
=> *Khoảng trống:* Thiếu một hệ thống tích hợp cả **AI-driven Recommendation** và **Blockchain-based Verification** phục vụ riêng cho vòng đời khóa luận/đồ án.

---

## 2. Lược khảo Tài liệu Khoa học (Related Work)
*(Bước 2: Lược khảo tài liệu khoa học liên quan)*

Để xây dựng phần lõi nghiên cứu, dự án sẽ tiến hành lược khảo hệ thống từ 10-15 bài báo khoa học chất lượng cao (ưu tiên thuộc danh mục Scopus Q1/Q2 từ IEEE Xplore, ScienceDirect, ACM) xoay quanh hai trục chính:

**Trục 1: Trí tuệ nhân tạo (AI/RAG) trong Giáo dục:**
- Khảo sát các kỹ thuật Xử lý Ngôn ngữ Tự nhiên (NLP) và mô hình Retrieval-Augmented Generation (RAG) được ứng dụng để tra cứu tài liệu học thuật.
- *Mục tiêu:* Tìm ra phương pháp (ví dụ: Hybrid Search kết hợp Sparse/Dense retrieval) để cải thiện độ chính xác truy xuất tài liệu so với phương pháp keyword-matching truyền thống.

**Trục 2: Blockchain và Quản lý Chứng nhận:**
- Khảo sát các mô hình ứng dụng Blockchain (Ethereum, Hyperledger) và Smart Contract trong việc xác thực chứng chỉ/tài liệu giáo dục.
- *Mục tiêu:* Phân tích các mô hình lưu trữ (On-chain vs Off-chain IPFS) để tìm ra kiến trúc tối ưu chi phí (gas optimization) khi lưu trữ số lượng lớn mã băm (hash) của khóa luận.

---

## 3. Đóng góp Khoa học (Scientific Contributions)
*(Bước 3: Phát biểu rõ đóng góp khoa học)*

Vượt ra ngoài việc xây dựng một phần mềm quản lý thông thường, đề tài đóng góp 2 yếu tố khoa học kỹ thuật cụ thể:

1. **Đề xuất và đánh giá một kiến trúc Semantic-RAG tối ưu cho văn bản học thuật tiếng Việt**, giúp cải thiện độ chính xác truy xuất (Precision/Recall) lên tới X% so với các hệ thống tìm kiếm từ khóa hiện hành trên bộ dữ liệu khóa luận thực tế.
2. **Thiết kế một cơ chế lai (Hybrid Storage) kết hợp IPFS và Smart Contract** giúp xác thực tính toàn vẹn tài liệu với chi phí giao dịch (Gas fee) được tối ưu hóa, đảm bảo khả năng mở rộng (scalability) cho hàng ngàn tài liệu mỗi học kỳ.

---

## 4. Thiết kế Phương án Đánh giá Thực nghiệm (Experimental Design)
*(Bước 5: Thiết kế phương án đánh giá thực nghiệm)*

Để chứng minh các đóng góp khoa học, các thực nghiệm sau sẽ được tiến hành:

**Thực nghiệm 1: Đánh giá mô hình AI (RAG)**
- **Bộ dữ liệu (Dataset):** Thu thập tối thiểu 500 báo cáo đồ án/khóa luận thực tế (PDF/Word) từ Khoa CNTT (đã qua làm sạch và anonymize).
- **Baseline so sánh:** So sánh mô hình Semantic-RAG đề xuất với hệ thống Full-text Search truyền thống (Elasticsearch/Keyword base).
- **Thước đo định lượng:** Precision, Recall, F1-Score, và Response Time.

**Thực nghiệm 2: Đánh giá hiệu năng Blockchain**
- **Kịch bản:** Mô phỏng quá trình hash và submit hàng loạt (batching) tài liệu lên Testnet (ví dụ: Sepolia).
- **Thước đo định lượng:** Thời gian ghi (Write Latency), Thời gian xác thực (Verification Time), và Chi phí Transaction (Gas used) so với phương pháp ghi đơn lẻ.

**Thực nghiệm 3: Đánh giá tính hữu dụng (Usability)**
- **Phương pháp:** Mời 30-50 người dùng (sinh viên, giảng viên) trải nghiệm hệ thống và thực hiện khảo sát Hệ thống đo lường mức độ khả dụng (System Usability Scale - SUS).
