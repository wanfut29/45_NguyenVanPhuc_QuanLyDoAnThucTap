# Khung Nghiên Cứu (Research Framework)

## 1. Introduction of Research Framework (Giới thiệu Khung Nghiên Cứu)

### Bối cảnh nghiên cứu
Sự phát triển mạnh mẽ của công nghệ giáo dục (EdTech) đang thúc đẩy các cơ sở giáo dục đại học chuyển đổi số toàn diện. Tuy nhiên, các hệ thống quản lý học thuật hiện tại phần lớn vẫn hoạt động như những kho lưu trữ dữ liệu thụ động, thiếu đi sự kết nối thông minh và cơ chế xác thực độ tin cậy. 

### Vấn đề framework giải quyết
Sự phân mảnh trong quản lý, thiếu khả năng hỗ trợ ra quyết định từ Trí tuệ nhân tạo (AI), và lỗ hổng trong việc chứng minh tính toàn vẹn của tài liệu học thuật (khóa luận, báo cáo) là những bài toán cấp bách chưa được giải quyết triệt để.

### Lý do cần tích hợp
Việc tích hợp **Academic Management** (Quản lý học thuật), **AI Intelligence** (Trí tuệ nhân tạo) và **Blockchain Trust** (Niềm tin chuỗi khối) vào chung một nền tảng tạo ra một vòng đời học thuật khép kín: nơi dữ liệu được quản lý tập trung, được xử lý thông minh để tạo ra giá trị, và được bảo chứng tính xác thực vĩnh viễn.

Smart-Thesis không chỉ đơn thuần là một hệ thống quản lý khóa luận (Thesis Management System - TMS), mà là: 
> *"A secure intelligent academic management framework combining centralized academic workflow management, AI-driven knowledge processing, and blockchain-based trust verification."*

---

## 2. Conceptual Research Framework (Khung Nghiên Cứu Khái Niệm)

Mô hình nghiên cứu được xây dựng dựa trên sự ánh xạ tuyến tính từ Vấn đề (Problem) đến Đóng góp (Contribution):

```text
[ Research Problems ] -> [ Proposed Framework ] -> [ Technical Implementation ] -> [ Evaluation ] -> [ Research Contributions ]
```

**Các vấn đề nghiên cứu cốt lõi (Research Problems):**
- **Problem 1: Academic Workflow Fragmentation**: Sự phân mảnh luồng công việc học thuật giữa nhà trường, sinh viên và doanh nghiệp thực tập, dẫn đến sự thiếu đồng bộ trong theo dõi tiến độ và đánh giá.
- **Problem 2: Lack of Intelligent Academic Support**: Sự thiếu hụt các công cụ hỗ trợ học thuật thông minh, khiến sinh viên gặp khó khăn trong việc định hướng nghiên cứu và kiểm định chất lượng tài liệu.
- **Problem 3: Lack of Trustworthy Document Verification**: Thiếu một cơ chế chống chối bỏ (non-repudiation) minh bạch để chứng minh tính gốc và tính toàn vẹn của các tài liệu học thuật mà không phụ thuộc hoàn toàn vào một máy chủ tập trung dễ bị tổn thương.
- **Problem 4: Legacy Architecture Scalability Issues**: Các kiến trúc hệ thống cũ (Legacy) gặp vấn đề nghiêm trọng về khả năng mở rộng, nợ kỹ thuật lớn và không thể đáp ứng môi trường đa người thuê (Multi-tenancy).

---

## 3. Research Framework Diagram (Sơ Đồ Khung Nghiên Cứu)

```text
                    Smart-Thesis Research Framework

[ Research Problems ]
(Fragmentation, Lack of Intelligence, Lack of Trust, Poor Scalability)
        |
        ↓
+------------------------------------------------+
|             Smart-Thesis Framework             |
|                                                |
| 1. Academic Domain                             |
| 2. AI Intelligence Layer                       |
| 3. Secure Document Layer                       |
| 4. Blockchain Trust Layer                      |
| 5. Enterprise Collaboration Layer              |
+------------------------------------------------+
        |
        ↓
[ Prototype Implementation ]
(Modular Monolith, RAG AI Pipeline, Smart Contracts)
        |
        ↓
[ Evaluation Metrics ]
(Maintainability, Precision/Recall, Latency, SUS Score)
```

**Giải thích thành phần:** Khung nghiên cứu sử dụng các Domain nghiệp vụ làm nền móng (Academic & Enterprise), sau đó áp dụng hai lớp công nghệ lõi là AI (để xử lý dữ liệu) và Blockchain (để bảo chứng dữ liệu) nhằm giải quyết toàn diện 4 nhóm vấn đề nghiên cứu đã nêu.

---

## 4. Software Architecture Research Model (Mô Hình Kiến Trúc Phần Mềm)

Đề xuất giải pháp kiến trúc: **Modular Monolith kết hợp Domain-Driven Design (DDD)**.

### Tại sao chọn Modular Monolith?
- **Maintainability (Khả năng bảo trì)**: Cho phép phân tách mã nguồn thành các module độc lập theo miền nghiệp vụ, giảm thiểu sự phụ thuộc chéo (tight coupling), từ đó giải quyết triệt để Nợ kỹ thuật.
- **Domain Isolation (Cô lập miền)**: Lỗi ở phân hệ này không lây lan trực tiếp sang phân hệ khác trong tư duy phát triển.
- **Deployment Simplicity (Triển khai đơn giản)**: Giữ được lợi thế của kiến trúc monolith là chỉ cần một pipeline triển khai duy nhất.
- **Development Resource Limitation**: Hoàn toàn phù hợp với giới hạn nguồn lực của các dự án đại học/nhóm nghiên cứu nhỏ, không đòi hỏi đội ngũ DevOps chuyên trách.

### Tại sao không dùng Microservices?
- **Operational Complexity (Độ phức tạp vận hành)**: Việc quản lý hàng chục service độc lập vượt quá yêu cầu thực tế của một hệ thống trường đại học đơn lẻ.
- **Distributed Transaction (Giao dịch phân tán)**: Bài toán tính điểm hay duyệt đề tài cần tính nhất quán cao (ACID), Microservices sẽ làm phức tạp hóa vấn đề này qua Eventual Consistency.
- **Infrastructure Overhead (Gánh nặng hạ tầng)**: Lãng phí tài nguyên máy chủ cho giao tiếp mạng (Network Latency) và các API Gateway nội bộ.

### Migration Strategy (Chiến lược Chuyển đổi)
Áp dụng mẫu **Strangler Fig Pattern** để chuyển đổi từ hệ thống cũ sang kiến trúc mới mà không gây gián đoạn:
`Legacy System` -> `New Core Architecture (APIs)` -> `Gradual Migration (Chuyển dần từng chức năng)`

---

## 5. Domain-Driven Design Model (Mô Hình DDD)

Hệ thống được chia thành các Bounded Context (Giới hạn Ngữ cảnh) độc lập với Loose Coupling (Khớp nối lỏng):

```text
Smart-Thesis Platform
├── Identity Domain (Xác thực, phân quyền RBAC)
├── Academic Management Domain (Đề tài, điểm số, giảng viên)
├── Internship Domain (Thực tập, đánh giá từ doanh nghiệp)
├── Document Security Domain (Lưu trữ, phiên bản hóa tài liệu)
├── AI Intelligence Domain (Xử lý ngữ nghĩa, RAG)
└── Blockchain Trust Domain (Xác thực băm, Smart contract)
```

**Đặc điểm của từng Domain:**
- **Responsibility**: Mỗi Domain chỉ chịu trách nhiệm giải quyết một bài toán duy nhất (Ví dụ: Academic Domain không quan tâm file PDF được mã hóa thế nào).
- **Business Rules**: Các quy tắc nghiệp vụ được gói gọn bên trong (Ví dụ: Quy tắc duyệt đề tài chỉ nằm ở Academic).
- **Interaction**: Giao tiếp giữa các domain diễn ra thông qua các Interface hoặc Domain Events rõ ràng, đảm bảo ranh giới (Domain Boundary) không bị vi phạm.

---

## 6. AI Intelligence Research Model (Mô Hình Nghiên Cứu Trí Tuệ Nhân Tạo)

AI không phải là một hộp đen gọi API bên ngoài, mà được mô hình hóa thành một luồng (Pipeline) xử lý tri thức học thuật:

```text
Academic Data -> Document Processing -> Embedding Generation -> Vector Database -> Semantic Retrieval -> LLM / AI Model -> Academic Assistance
```

### AI Use Case 1: Thesis Topic Recommendation
- **Input**: Student profile (hồ sơ, kỹ năng), Research interest (mối quan tâm), Previous topics (các đề tài quá khứ).
- **Algorithm**: Tạo Text Embeddings cho hồ sơ sinh viên và danh sách đề tài. Tính toán **Cosine Similarity** giữa các vector. Xếp hạng (Ranking) kết quả.
- **Evaluation**: Đánh giá dựa trên độ chính xác của gợi ý (Precision), độ bao phủ (Recall), và điểm F1-score so với dữ liệu lịch sử thực tế.

### AI Use Case 2: Academic Document Analysis
- **Input**: Tài liệu PDF (Báo cáo khóa luận).
- **Output**: Summary (Tóm tắt tự động), Structure Analysis (Phân tích cấu trúc chuẩn học thuật), Similarity Detection (Phát hiện tương đồng ngữ nghĩa).

### AI Use Case 3: Academic RAG Assistant
- **Mô tả luồng**: `Knowledge Base (Quy chế học vụ)` -> `Retriever (Tìm kiếm Vector)` -> `Context (Ngữ cảnh)` -> `LLM Response (Trả lời câu hỏi)`. Giải quyết triệt để vấn đề "ảo giác" (hallucination) của LLM trong tư vấn học vụ.

---

## 7. Blockchain Trust Research Model (Mô Hình Niềm Tin Chuỗi Khối)

Áp dụng phương pháp Zero-Knowledge Storage. Không lưu trữ tài liệu lên Blockchain để bảo vệ quyền riêng tư và giảm thiểu chi phí Gas.

**Thiết kế luồng dữ liệu:**
```text
Document (PDF) -> SHA-256 Hash -> Blockchain Gateway -> Smart Contract (DocumentRegistry) -> Verification
```

**Nguyên tắc lưu trữ:**
- **Blockchain chỉ lưu**: Mã băm (Hash), Mốc thời gian (Timestamp), Chữ ký số (Digital Signature), Bằng chứng giao dịch (Transaction Proof).
- **Không bao giờ lưu**: File PDF, Thông tin cá nhân (PII), Nội dung học thuật.

---

## 8. Digital Credential Model (Mô Hình Chứng Chỉ Số)

Mô hình hóa khái niệm **Verifiable Academic Credential (Chứng chỉ Học thuật Có thể Xác thực)**:

**Các tác nhân (Actors):**
1. **Issuer (Nhà phát hành)**: University (Trường đại học cấp chứng nhận khóa luận).
2. **Holder (Người sở hữu)**: Student (Sinh viên giữ chứng nhận số).
3. **Verifier (Người xác thực)**: Enterprise (Doanh nghiệp tuyển dụng kiểm tra bằng cấp).

**Use Cases**:
- Thesis Certificate (Chứng nhận đề tài khóa luận).
- Internship Certificate (Chứng nhận thực tập).
- Academic Achievement Verification (Xác thực điểm số chống sửa đổi).

---

## 9. Research Hypothesis (Giả Thuyết Nghiên Cứu)

Đề tài đặt ra 4 giả thuyết (H) cần được kiểm chứng thông qua thực nghiệm:

- **H1: Modular architecture improves maintainability compared with legacy architecture.**
  - *Biến độc lập (IV)*: Loại kiến trúc phần mềm (Modular Monolith vs Legacy Script).
  - *Biến phụ thuộc (DV)*: Chỉ số khả năng bảo trì (Maintainability Index), Code Duplication.
  - *Phương pháp*: Static Code Analysis (SonarQube).

- **H2: Blockchain-based verification improves academic document integrity detection.**
  - *Biến độc lập (IV)*: Sự hiện diện của cơ chế kiểm tra Hash trên chuỗi.
  - *Biến phụ thuộc (DV)*: Tỷ lệ phát hiện (Accuracy) dữ liệu bị chỉnh sửa trái phép.
  - *Phương pháp*: Mô phỏng tấn công thay đổi nội dung file và đo tỷ lệ bắt lỗi (Detection Rate).

- **H3: Semantic embedding improves thesis recommendation quality compared with keyword matching.**
  - *Biến độc lập (IV)*: Thuật toán gợi ý (Semantic Embedding vs Keyword-based TF-IDF).
  - *Biến phụ thuộc (DV)*: Precision, Recall.
  - *Phương pháp*: Cross-validation trên tập dữ liệu lịch sử đăng ký đề tài của 500 sinh viên.

- **H4: Integrated framework improves user satisfaction in academic workflow management.**
  - *Biến độc lập (IV)*: Hệ thống quản lý học thuật (Smart-Thesis mới vs Hệ thống cũ).
  - *Biến phụ thuộc (DV)*: Điểm mức độ hài lòng của người dùng.
  - *Phương pháp*: Khảo sát System Usability Scale (SUS Score) trên tập mẫu người dùng thực tế.

---

## 10. Evaluation Framework (Khung Đánh Giá)

| Research Component (Thành phần nghiên cứu) | Metrics (Thước đo) |
|---|---|
| **Software Architecture** | Maintainability Index, Cyclomatic Complexity, Code Coverage |
| **AI Recommendation** | Precision, Recall, F1-score |
| **Blockchain Verification** | Verification Accuracy (%), Latency (ms), Transaction Cost (USD) |
| **System Performance** | Response Time (ms), Throughput (Requests/sec) |
| **User Experience** | SUS Score (0-100) |

- **Thu thập dữ liệu**: Thông qua công cụ phân tích mã nguồn, log máy chủ dưới áp lực tải (JMeter), script đánh giá AI tự động, và bảng hỏi Google Forms (cho SUS).
- **Phân tích kết quả**: Sử dụng thống kê mô tả (Descriptive statistics) và đối sánh (Benchmarking) để kết luận việc chấp nhận hay bác bỏ các giả thuyết H1-H4.

---

## 11. Research Contributions (Đóng Góp Khoa Học)

Nghiên cứu mang lại 4 đóng góp chính, phân biệt rõ giữa giá trị học thuật và giá trị thực tiễn kỹ thuật.

- **Contribution 1 (Scientific)**: Đề xuất một mô hình khung kiến trúc (Modular Framework) tiêu chuẩn cho hệ thống quản lý học thuật đại học, tối ưu hóa giữa khả năng bảo trì và giới hạn nguồn lực triển khai.
- **Contribution 2 (Scientific)**: Đề xuất một mô hình xác thực tính toàn vẹn của tài liệu học thuật dựa trên Blockchain (Off-chain storage, On-chain verification), giải quyết bài toán niềm tin trong chứng nhận số.
- **Contribution 3 (Scientific)**: Thiết kế một quy trình xử lý tri thức học thuật (knowledge processing pipeline) ứng dụng Trí tuệ nhân tạo (AI RAG và Embeddings), chứng minh hiệu quả vượt trội trong việc gợi ý đề tài cá nhân hóa.
- **Contribution 4 (Engineering)**: Phát triển thành công một nguyên mẫu (Prototype Implementation - Smart-Thesis) được đánh giá thực nghiệm toàn diện, sẵn sàng chuyển giao công nghệ cho môi trường giáo dục thực tế.

---

## 12. Final Research Framework Summary (Tổng Kết)

```text
[ Problem ] (Sự phân mảnh, Thiếu thông minh, Thiếu niềm tin)
        ↓
[ Research Framework ] (Sự kết hợp giữa DDD, AI RAG, và Blockchain Trust)
        ↓
[ Prototype ] (Smart-Thesis System)
        ↓
[ Evaluation ] (Đánh giá hiệu suất, chính xác và sự hài lòng)
        ↓
[ Contribution ] (Framework học thuật, Mô hình AI & Blockchain)
```
