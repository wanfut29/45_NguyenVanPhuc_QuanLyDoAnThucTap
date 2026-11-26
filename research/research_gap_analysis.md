# Phân Tích Khoảng Trống Nghiên Cứu (Research Gap Analysis)

## 1. System Comparison (So sánh các hệ thống hiện tại)

| Tính năng cốt lõi | Moodle / LMS truyền thống | Institutional Repositories (DSpace, EPrints) | Digital Credential Platforms (Blockcerts) | **Smart-Thesis (Proposed)** |
|---|---|---|---|---|
| **Thesis Management** | Có (Nhưng thô sơ, qua Assignment) | Lưu trữ là chính | Không | **Workflow chuyên sâu** |
| **Internship Collaboration** | Rất yếu | Không | Không | **Cổng B2B Portal tích hợp** |
| **AI Assistance (RAG/NLP)** | Ít/Plugins của bên thứ 3 | Không có | Không | **Tích hợp Core (RAG, Recommendation)** |
| **Blockchain Verification** | Không | Hiếm khi | **Cốt lõi** | **Tích hợp sâu (Trust Layer)** |
| **Security & PKI** | Basic | Basic | High | **Chữ ký số nội bộ + Public Blockchain** |
| **Multi-tenancy Architecture** | Có | Có | Có | **Kiến trúc SaaS Scalable** |

## 2. Phân Tích Các Hạn Chế Hiện Tại (Existing Limitations)
1. **Academic workflow fragmentation**: Sự phân mảnh luồng công việc. Các trường dùng LMS để nộp bài, email để trao đổi với doanh nghiệp, và kho lưu trữ riêng để tra cứu.
2. **Lack of document integrity verification**: Sinh viên nộp báo cáo dưới dạng PDF. Rất khó để chứng minh sinh viên A nộp bản báo cáo X vào thời điểm T nếu database trung tâm bị hacker thay đổi hoặc quản trị viên can thiệp.
3. **Lack of AI academic assistance**: Các hệ thống hiện tại chủ yếu là nơi "Lưu trữ chết" (Dead storage). Chúng không thể "đọc hiểu" (Semantic search) tài liệu để tự động tìm ra sự trùng lặp hoặc tóm tắt ý chính.
4. **Limited enterprise collaboration**: Rất ít hệ thống đại học cung cấp một không gian số xuyên suốt cho Doanh nghiệp (HR) tham gia vào chu trình đánh giá sinh viên một cách trực tiếp.
5. **Poor scalability architecture**: Các hệ thống tự phát (in-house) của nhiều trường thường mắc nợ kỹ thuật lớn, không có khả năng Multi-tenant để bán dưới dạng SaaS.

## 3. Xác Định Khoảng Trống (Research Gap Definition)

- **Research Gap**: Trong khi công nghệ AI và Blockchain đã rất phát triển, vẫn thiếu một *Framework nền tảng tổng thể (Unified Framework)* tích hợp cả hai công nghệ này vào vòng đời quản lý học thuật (từ lúc đăng ký đề tài đến lúc ra trường), giải quyết bài toán "Hiệu năng phân tích thông minh" kết hợp với "Bảo chứng niềm tin tuyệt đối".
- **Novelty (Tính mới)**: Đề xuất mô hình kết hợp: 
  (1) Hệ thống Gợi ý (AI Recommendation) dựa trên Semantic Embedding cho học thuật.
  (2) Hệ thống cấp phép Chứng nhận (Credential Verification) thông qua mã băm tài liệu lưu trữ trên Smart Contract, không yêu cầu lưu trữ dữ liệu gốc trên chuỗi (On-chain Storage) gây tốn kém.
- **Research Opportunity**: Một công trình có thể chứng minh được bằng thực nghiệm phần mềm (Prototype) về sự cân bằng giữa Hiệu suất hệ thống tập trung (Centralized Workflow) và Tính minh bạch của phi tập trung (Decentralized Trust).
