# AI Research Model (Mô hình Trí Tuệ Nhân Tạo)

AI được nhúng vào Smart-Thesis dưới dạng các Module chức năng, hỗ trợ ra quyết định và tự động hóa học thuật.

## Module 1: Thesis Recommendation (Hệ Thống Gợi Ý Đề Tài)
Thay vì sinh viên lướt qua hàng trăm đề tài một cách thủ công, hệ thống sử dụng thuật toán nhúng từ ngữ (Word Embeddings) để ghép cặp.

- **Input**:
  - *Student Profile*: Chuyên ngành, danh sách môn học điểm cao, từ khóa kỹ năng (Ví dụ: Python, Machine Learning).
  - *Research Interest*: Đoạn văn sinh viên tự mô tả định hướng của mình.
- **Algorithm**:
  1. Biến (Encode) Student Profile thành Vector A (sử dụng mô hình nhúng như Sentence-Transformers hoặc OpenAI `text-embedding-ada-002`).
  2. Biến mô tả của 1000 đề tài thành các Vector B1, B2...
  3. Tính toán **Cosine Similarity** giữa Vector A và tập Vector B.
  4. Ranking (Xếp hạng) và lọc ra Top 5 đề tài có điểm tương đồng cao nhất.
- **Evaluation**: 
  - Đánh giá bằng **Precision, Recall, F1-score** thông qua việc so sánh kết quả gợi ý của máy với lựa chọn thực tế của sinh viên trong các học kỳ trước.

## Module 2: Document Intelligence (Trí Tuệ Tài Liệu)
Phân tích tự động báo cáo học thuật (PDF) khi sinh viên nộp bài.

- **Input**: File PDF Báo cáo đồ án/khóa luận.
- **Processing Pipeline**:
  - Trích xuất văn bản (PDF parser).
  - Chunking (Chia nhỏ văn bản).
  - Phân tích ngữ nghĩa bằng LLM (như Gemini 1.5 Pro / GPT-4o).
- **Output**:
  - *Summary*: Tóm tắt 300 từ về nội dung chính của đồ án.
  - *Structure analysis*: Đánh giá xem báo cáo có đủ các chương chuẩn (Mở đầu, Cơ sở lý thuyết, Phương pháp, Kết quả, Kết luận) hay không.
  - *Improvement suggestion*: LLM đưa ra lời khuyên về văn phong học thuật (academic tone) hoặc các lỗ hổng lập luận (logical gaps).

## Module 3: Academic RAG (Trợ lý Hỏi-Đáp Quy Chế)
Cung cấp một chatbot (AI Assistant) hiểu rõ luật lệ và quy trình của từng trường.

- **Pipeline (Retrieval-Augmented Generation)**:
  1. **Document**: Admin tải lên "Sổ tay sinh viên.pdf", "Quy chế bảo vệ khóa luận.pdf".
  2. **Embedding**: Tài liệu được cắt nhỏ và biến thành Vector.
  3. **Vector Database**: Lưu trữ (Ví dụ: Pinecone, Qdrant).
  4. **Retrieval**: Khi sinh viên hỏi *"Em nộp trễ báo cáo thực tập 2 ngày thì bị trừ bao nhiêu điểm?"*, hệ thống tìm kiếm đoạn văn bản liên quan nhất trong Vector DB.
  5. **LLM Prompting**: Gắn đoạn văn bản đó làm Ngữ cảnh (Context) cho LLM để nó trả lời chính xác dựa trên quy chế, ngăn chặn triệt để hiện tượng Ảo giác AI (Hallucination).
