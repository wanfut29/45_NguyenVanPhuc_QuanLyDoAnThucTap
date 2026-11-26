# Phương Pháp Nghiên Cứu (Research Methodology)

Đề tài áp dụng **Design Science Research (DSR)** làm phương pháp luận cốt lõi, kết hợp với các đánh giá thực nghiệm (Experimental Research) cho các module AI và Blockchain. Phương pháp DSR đặc biệt phù hợp cho Kỹ thuật Phần mềm (Software Engineering) vì nó tập trung vào việc tạo ra và đánh giá các "hiện vật" (artifacts) sáng tạo nhằm giải quyết các vấn đề thực tiễn.

## Khung Phương Pháp DSR (DSR Framework)

### 1. Problem Identification & Motivation (Nhận diện vấn đề)
- Khảo sát hệ thống quản lý học thuật (Legacy Smart-Thesis) và định lượng Nợ Kỹ thuật (Technical Debt).
- Phân tích sự thiếu vắng niềm tin trong xác thực tài liệu và sự phân mảnh thông tin giữa Nhà trường - Sinh viên - Doanh nghiệp.

### 2. Objective Definition (Xác định mục tiêu giải pháp)
- Đặt ra yêu cầu cho một nền tảng: (1) Architecture linh hoạt, (2) Document Integrity Verification (Blockchain), (3) Thông minh (AI Assistant).

### 3. Design & Development (Thiết kế & Xây dựng Artifact)
Đây là giai đoạn tạo ra sản phẩm lõi (Prototype) của luận văn.
- **Software Architecture Artifact**: Thiết kế kiến trúc Modular Monolith dựa trên Domain-Driven Design (DDD).
- **Blockchain Artifact**: Viết các Smart Contracts (`DocumentRegistry`) để ghi nhận mã băm (Hash) của tài liệu.
- **AI Artifact**: Xây dựng Pipeline RAG (Trích xuất văn bản -> Vector Embedding -> Semantic Search -> LLM Prompting).

### 4. Implementation (Triển khai Nguyên mẫu)
- Viết mã hệ thống sử dụng các công nghệ hiện đại (ví dụ: chuyển từ Procedural PHP sang môi trường API-first hoặc sử dụng Framework).
- Tích hợp API của các LLM (OpenAI, Gemini) và mạng Blockchain Testnet (Polygon Amoy / Ethereum Sepolia).

### 5. Evaluation (Đánh giá Hiện vật)
Quá trình kiểm chứng thông qua các thực nghiệm (Experiments) dựa trên 4 câu hỏi nghiên cứu (RQs):
- **Technical Metrics**: Đo lường sự cải thiện về SonarQube score (Complexity, Duplication). Test hệ thống bằng JMeter để chứng minh hiệu năng (Performance).
- **Blockchain Metrics**: Đánh giá độ trễ ghi dữ liệu và chi phí Gas thực tế.
- **AI Metrics**: Đánh giá chất lượng gợi ý (Precision/Recall).
- **User Acceptance**: Cho phép một nhóm người dùng (30-50 sinh viên/giảng viên) sử dụng thử và thực hiện bảng hỏi chuẩn hóa SUS (System Usability Scale).

### 6. Research Contribution (Đóng góp Khoa học)
- Công bố một Framework tổng thể cho Đại học.
- Viết bài báo khoa học (Paper) đúc kết từ mô hình thiết kế và các thông số thực nghiệm để nộp cho các hội nghị (IEEE/ACM).
