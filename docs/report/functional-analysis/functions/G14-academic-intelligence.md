# Nhóm 14: Trí tuệ nhân tạo – Academic Intelligence

Nhóm chức năng này cung cấp các năng lực hỗ trợ quyết định dựa trên trí tuệ nhân tạo (AI – Artificial Intelligence) phục vụ truy hồi ngữ nghĩa đề tài, gợi ý đề tài phù hợp năng lực, khuyến nghị ghép cặp hướng dẫn tự nguyện, đánh giá sức khỏe tiến độ học vụ và ghi nhận phản hồi, đo lường hiệu năng. Mọi đầu ra của phân hệ đều tuân thủ nguyên tắc bất biến chỉ mang tính tham khảo tư vấn (`AI_SUGGESTED` / `ADVISORY_ONLY`), tuyệt đối không thay thế phán quyết chính thức của nhà trường, phải khử thông tin định danh cá nhân (PII – Personally Identifiable Information) trước khi xử lý bên ngoài và nghiêm cấm suy diễn hoặc chẩn đoán tâm lý người học.

---

### 8.1. Khử thông tin định danh cá nhân (PII), tạo Text Embedding và lập chỉ mục kho vector Qdrant

**a. Mã chức năng**

- Mã chức năng chính: `FN-G14-01`
- Các chức năng con:
  - `FN-G14-01.1`: Kiểm duyệt chính sách xử lý AI bên ngoài và khử thông tin định danh cá nhân (PII)
  - `FN-G14-01.2`: Tạo vector biểu diễn ngữ nghĩa (Text Embedding) qua mô hình từ xa (Gemini) hoặc mô hình cục bộ (E5)
  - `FN-G14-01.3`: Quản lý tập hợp và lập chỉ mục tìm kiếm lân cận trong cơ sở dữ liệu vector Qdrant
  - `FN-G14-01.4`: Cổng tái lập chỉ mục hàng loạt và bộ điều hợp AI kế thừa (đang bị khóa bởi cổng chính sách)

**b. Mô tả chức năng**

Chức năng chuyển hóa truy vấn của người dùng và văn bản mô tả đề tài học thuật thành các vector số thực nhiều chiều (Text Embedding) để phục vụ lưu trữ, so khớp và tìm kiếm tương đồng ngữ nghĩa. Trước khi bất kỳ dữ liệu nào có khả năng đi ra ngoài hạ tầng trường, dữ liệu phải trải qua cổng kiểm duyệt chính sách mục đích xử lý và bộ lọc khử PII. Hệ thống phân tách nghiêm ngặt giữa luồng sản phẩm sử dụng vector 768 chiều (từ mô hình Gemini) với không gian kiểm chứng cục bộ dùng vector 384 chiều (từ dịch vụ E5 đa ngôn ngữ chạy ngoại tuyến) và lưu trữ chỉ mục vào cơ sở dữ liệu vector Qdrant.

**c. Mục đích**

- Ngăn chặn rò rỉ dữ liệu cá nhân của sinh viên và giảng viên sang dịch vụ trí tuệ nhân tạo bên ngoài thông qua khử PII tự động và chính sách chặn theo mục đích.
- Chuẩn hóa nguồn gốc mô hình sinh vector, loại bỏ hiện tượng giả lập âm thầm (silent mock fallback) khi dịch vụ mô hình từ xa gặp sự cố.
- Đảm bảo tính nhất quán không gian vector trong Qdrant theo cặp mô hình và số chiều, tránh lỗi trộn lẫn hai không gian vector khác chiều.

**d. Tác nhân tham gia**

- Tác nhân chính: Hệ thống quản trị AI, Quản trị viên học vụ (khi gọi tái lập chỉ mục), Hệ thống truy hồi và gợi ý đề tài (gọi tạo vector truy vấn).
- Tác nhân phụ:
  - Dịch vụ tạo vector từ xa (Google Gemini Embedding API).
  - Dịch vụ tạo vector cục bộ ngoại tuyến (Sidecar E5 trên Docker).
  - Cơ sở dữ liệu vector Qdrant.

**e. Điều kiện trước**

- Tác nhân gọi lập chỉ mục thủ công qua giao diện web phải có vai trò quản trị viên học vụ.
- Tác vụ gọi dịch vụ mô hình bên ngoài chỉ được phép thực thi khi tên tính năng nằm trong danh sách cho phép của chính sách xử lý AI.
- Dịch vụ Qdrant hoặc cơ sở dữ liệu quan hệ (lưu bộ nhớ đệm vector đề tài) phải sẵn sàng kết nối khi thực hiện lập chỉ mục hoặc tìm kiếm.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Tên tác vụ xử lý AI | Chuỗi ký tự | Có | Lớp điều phối tính năng gọi AI | Phải thuộc danh mục chính sách (`student_topic_query`, `topic_embedding`, `batch_embedding`...) | Xác định quyền được phép hay bị chặn gửi dữ liệu ra mô hình ngoài |
| Văn bản nguồn hoặc truy vấn | Chuỗi ký tự | Có | Mô tả đề tài hoặc từ khóa tìm kiếm đã qua lọc | Không rỗng; được khử PII và giới hạn độ dài token trước khi mã hóa | Nội dung cần chuyển đổi thành vector ngữ nghĩa |
| Loại văn bản nhúng | Chuỗi ký tự | Có | Bộ điều hợp ngữ nghĩa | Phân biệt truy vấn tìm kiếm (`query`) và tài liệu kho (`passage`) với mô hình cục bộ | Đảm bảo tiền tố đúng chuẩn cho mô hình E5 |
| Khóa cấu hình kết nối dịch vụ | Chuỗi cấu hình | Không | Biến môi trường máy chủ | Bắt buộc có khóa hợp lệ (`[REDACTED]`) nếu dùng dịch vụ từ xa; khóa bị kiểm tra chống rỗng | Xác thực quyền gọi API mô hình từ xa và kết nối Qdrant |
| Chuỗi băm nội dung SHA-256 | Chuỗi Hex 64 ký tự | Không | Tính toán từ tiêu đề và mô tả đề tài | Khớp chính xác 64 ký tự hex | Kiểm tra bộ nhớ đệm vector đề tài để tránh tính lại khi nội dung không đổi |

**g. Quy trình nghiệp vụ**

1. Tiếp nhận yêu cầu sinh vector cho một truy vấn người dùng hoặc một tài liệu đề tài.
2. Kiểm tra chính sách xử lý AI bên ngoài: chỉ chấp nhận hai mục đích `student_topic_query` và `topic_embedding`; từ chối hoặc giữ ở trạng thái chờ phê duyệt (`PROCESSING_POLICY_PENDING`) đối với các mục đích như lập chỉ mục hàng loạt (`batch_embedding`), nhúng đề cương, nhúng hồ sơ giảng viên hay trò chuyện sinh nội dung (`PROCESSING_DENIED`).
3. Thực thi bộ khử PII trên dữ liệu đầu vào: loại bỏ hoặc thay thế định danh sinh viên, họ tên, thư điện tử, số điện thoại, đường dẫn web, dãy số dài, mã lớp và điểm trung bình tích lũy trước khi chiếu dữ liệu gửi đi.
4. Nếu là luồng sản phẩm chuẩn: kiểm tra bộ nhớ đệm vector theo mã băm SHA-256 trên đề tài; nếu chưa có và được cấp phép, gửi yêu cầu có khóa xác thực qua tiêu đề HTTP bảo mật tới mô hình Gemini 768 chiều (giới hạn thời gian chờ tối đa 10 giây, thử lại tối đa 2 lần).
5. Nếu là luồng kiểm chứng cục bộ ngoại tuyến: gắn tiền tố phù hợp (`query:` hoặc `passage:`), gọi dịch vụ FastAPI nội bộ sử dụng mô hình E5 đa ngôn ngữ (384 chiều, chuẩn hóa L2) để nhận vector.
6. Khi lập chỉ mục Qdrant: xác định tên tập hợp theo mẫu chuẩn gắn với tên mô hình và số chiều, đảm bảo nhất quán kích thước vector (từ chối trộn 384 chiều và 768 chiều), sau đó ghi điểm vector kèm siêu dữ liệu nguồn gốc vào Qdrant.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Tác nhân / Mô-đun gọi AI | Gửi yêu cầu mã hóa văn bản kèm tên tác vụ | Kiểm tra trạng thái cho phép của tác vụ trong bảng chính sách xử lý AI |
| 2 | Bộ lọc PII | Tiếp nhận cấu trúc văn bản thô từ đề tài hoặc truy vấn | Loại bỏ thông tin định danh cá nhân và chuẩn hóa chuỗi chiếu dữ liệu |
| 3 | Nhà cung cấp vector | Xác định mục tiêu mô hình (Gemini 768 chiều hoặc E5 cục bộ 384 chiều) | Kiểm tra bộ nhớ đệm mã băm (nếu là đề tài) trước khi gọi mô hình |
| 4 | Dịch vụ Embedding | Thực thi gọi HTTP tới dịch vụ mô hình từ xa hoặc sidecar cục bộ | Trả về mảng vector số thực cùng nhãn nguồn gốc mô hình thực tế |
| 5 | Bộ quản lý Qdrant | Tạo hoặc kiểm tra tập hợp vector khớp số chiều mô hình | Ghi nhận điểm vector đề tài vào Qdrant hoặc thực hiện tìm kiếm lân cận gần nhất |
| 6 | Hệ thống giám sát nguồn gốc | Đính kèm siêu dữ liệu mô hình, số chiều, độ trễ và trạng thái khả dụng | Trả kết quả về lớp gọi hoặc ghi nhận lỗi minh bạch nếu dịch vụ quá tải |

**i. Luồng thay thế**

- **Đọc vector từ bộ nhớ đệm cơ sở dữ liệu**: Khi tạo vector cho một đề tài mà chuỗi băm nội dung không thay đổi và đã có vector lưu sẵn, hệ thống sử dụng lại vector lưu trữ mà không gọi ra API bên ngoài.
- **Chạy mô hình E5 cục bộ cho kiểm thử và đánh giá ngoại tuyến**: Dịch vụ FastAPI cục bộ chạy mô hình PyTorch `intfloat/multilingual-e5-small` với tệp trọng số đã ghim mã băm SHA-256 cho phép tạo vector 384 chiều và tìm kiếm trên Qdrant hoàn toàn không phụ thuộc Internet.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Tác vụ bị chặn bởi chính sách xử lý bên ngoài**: Khi gọi điểm cuối tái lập chỉ mục hàng loạt trên web hoặc CLI, tác vụ `batch_embedding` rơi vào trạng thái chờ phê duyệt chính sách, trả về mã HTTP 403 trên web hoặc mã thoát 77 trên CLI và không gửi bất kỳ dữ liệu nào ra ngoài.
- **Vượt hạn mức API từ xa (HTTP 429)**: Thực tế kiểm thử gọi Gemini API ghi nhận lỗi HTTP 429 hết hạn mức miễn phí (`RESOURCE_EXHAUSTED`), hệ thống không tự tạo vector giả lập ngẫu nhiên mà báo trạng thái không khả dụng để tầng trên hạ cấp sang tìm kiếm từ vựng.
- **Lệch số chiều vector hoặc thiếu khóa API**: Nếu cấu hình không khớp số chiều giữa vector và tập hợp Qdrant hoặc thiếu khóa API trong luồng sản phẩm thực, hệ thống dừng xử lý với thông báo lỗi rõ ràng.

*Ngoại lệ đề xuất:*

- Loại bỏ hoàn toàn cơ chế truyền khóa API trên tham số URL ở bộ điều hợp kế thừa, chuyển sang tiêu đề HTTP thống nhất như bộ điều hợp mới.

**k. Quy tắc nghiệp vụ**

- `BR-G14-01`: Quy tắc khử PII bắt buộc – không một trường định danh cá nhân (mã sinh viên, họ tên, email, điện thoại, điểm GPA, tên lớp) nào được xuất hiện trong tải trọng gửi sang API AI bên ngoài.
- `BR-G14-02`: Quy tắc cổng chính sách mục đích – chỉ `student_topic_query` và `topic_embedding` được phép xử lý; mọi tác vụ phân tích sinh văn bản (`topic_analysis`, `outline_analysis`, `generative_chat`) bị cấm hoàn toàn; các tác vụ lập chỉ mục hàng loạt và nhúng hồ sơ bị giữ trạng thái chờ phê duyệt.
- `BR-G14-03`: Quy tắc tách bạch không gian vector và cấm giả lập âm thầm – vector sản phẩm (768 chiều) và vector thử nghiệm cục bộ (384 chiều) không được phép ghi chung một tập hợp Qdrant; khi thiếu dịch vụ thật, hệ thống trả về trạng thái không khả dụng thay vì tạo vector giả lập.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Bộ điều hợp AI kế thừa vẫn ghép khóa xác thực Gemini vào chuỗi truy vấn URL thay vì gửi qua tiêu đề HTTP bảo mật và cài đặt thời gian chờ thử lại tới 60 giây x 3 lần; (2) Tính năng tái lập chỉ mục hàng loạt trên cổng quản trị và dòng lệnh đang bị khóa bởi cổng chính sách (`PROCESSING_POLICY_PENDING`); (3) Dịch vụ Gemini thực tế trả về lỗi hạn mức 429 khi thử nghiệm trực tiếp.

**l. Dữ liệu đầu ra**

- Mảng vector số thực (768 chiều cho Gemini sản phẩm; 384 chiều chuẩn hóa L2 cho E5 cục bộ) kèm mã băm nội dung SHA-256 và siêu dữ liệu nguồn gốc (`REAL_REMOTE_MODEL` hoặc mô hình cục bộ).
- Kết quả tìm kiếm lân cận từ Qdrant gồm mã định danh đề tài và điểm tương đồng cosine.
- Mã phản hồi chặn chính sách (HTTP 403 / mã thoát 77) nếu gọi tác vụ chưa được phép.

**m. Điều kiện sau**

- **Khi thành công**: Vector biểu diễn văn bản được lưu đệm (đối với đề tài) hoặc ghi vào tập hợp Qdrant tương ứng mà không để lộ dữ liệu nhạy cảm.
- **Khi thất bại**: Hệ thống báo rõ nguyên nhân (bị cổng chính sách chặn, quá tải HTTP 429, lệch số chiều, hoặc Qdrant không khả dụng) và không lưu dữ liệu sai lệch.

**n. Dữ liệu liên quan**

- `topics` (PK: `id`; FK: `lecturer_id`, `creator_id`): cột `description_vector` lưu bộ nhớ đệm chuỗi JSON vector của mô tả đề tài kèm mã băm nội dung.
- `registrations` (PK: `id`): chứa cột `outline_vector` và `outline_content_hash` trong lược đồ cơ sở dữ liệu (nhưng tác vụ `outline_embedding` đang bị chặn bởi chính sách).
- `users` (PK: `id`): chứa cột `expertise_vector` và `capability_vector` (tác vụ nhúng hồ sơ giảng viên/sinh viên hiện đang ở trạng thái chờ chính sách).
- `enterprise_topics` (PK: `id`; FK: `enterprise_id`): chứa cột `skills_vector` (truy vấn nhúng hiện chưa kích hoạt qua cổng chính sách).
- Tập hợp vector trên kho Qdrant (tách biệt ngoài MySQL theo quy ước đặt tên gắn với mô hình và số chiều).

**o. Mối liên hệ với các chức năng khác**

- Cung cấp khả năng chuyển đổi văn bản thành vector và tìm kiếm Qdrant cho chức năng truy hồi lai (`FN-G14-02`) và gợi ý đề tài (`FN-G14-03`).
- Chịu sự chi phối của ranh giới kỹ năng tự khai báo và hồ sơ cá nhân (`FN-G13-04`) khi lọc thông tin không đưa vào tải trọng bên ngoài.

**p. Kỹ thuật triển khai**

Kiến trúc chia làm ba lớp rõ ràng: lớp chính sách kiểm soát tải trọng và khử PII bằng biểu thức chính quy; lớp nhà cung cấp vector tách biệt giữa máy khách HTTP gọi Gemini qua tiêu đề bảo mật (cơ chế thử lại giới hạn thời gian) với máy khách gọi dịch vụ FastAPI Python/PyTorch cục bộ dùng mô hình E5 đã khóa phiên bản và mã băm SHA-256; lớp tìm kiếm Qdrant thao tác qua HTTP REST API để quản lý tập hợp và tìm lân cận theo khoảng cách cosine với cơ chế chính sách dự phòng mặc định bằng không (tắt giả lập).

**q. Ý nghĩa thực tiễn**

Việc cô lập và kiểm soát chặt khâu trích xuất vector giúp nhà trường vừa tận dụng được công nghệ tìm kiếm ngữ nghĩa hiện đại bằng tiếng Việt, vừa đáp ứng yêu cầu bảo mật dữ liệu sinh viên trước các nhà cung cấp AI thương mại. Việc duy trì sidecar E5 cục bộ và Qdrant chạy trên hạ tầng riêng cho phép kiểm chứng thực nghiệm tốc độ và chất lượng truy hồi ngay cả khi không có hạn mức API đám mây.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Lớp khử PII, cổng kiểm duyệt chính sách, sidecar E5 đa ngôn ngữ cục bộ (384 chiều) và tích hợp cơ sở dữ liệu vector Qdrant (đo thực tế 50 điểm trên Qdrant v1.19.1 với độ trễ trung vị 1,811 ms, P95 2,398 ms) đã hoạt động và có bằng chứng kiểm thử thực tế. Tuy nhiên luồng sử dụng thực tế trong sản phẩm vẫn còn hạn chế lớn: luồng API Gemini từ xa gặp lỗi hạn mức HTTP 429 khi kiểm thử trực tiếp; chức năng tái lập chỉ mục hàng loạt trên trang quản trị và CLI bị khóa bởi trạng thái chính sách chờ phê duyệt; và lớp dịch vụ AI kế thừa vẫn còn tồn tại lỗ hổng ghép khóa API vào URL truy vấn.

**s. Bằng chứng mã nguồn**

- Chính sách, chiếu dữ liệu và khử PII: `src/services/DataRedactionService.php`, `src/services/AiExternalProcessingPolicy.php`, `src/services/AiPayloadProjection.php`.
- Dịch vụ tạo vector & Qdrant: `src/modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php`, `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`, `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php`, `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php`, `docker/embedding/app.py`.
- Điểm cuối quản trị / CLI & dịch vụ kế thừa: `src/admin/generate_vectors.php` (dòng 14), `src/scripts/reindex_vectors.php` (dòng 11), `src/scripts/ai/product_runtime.php`, `src/includes/AiService.php`.
- Bằng chứng thực nghiệm và kiểm thử: `docs/research/GEMINI_LIVE_EVIDENCE.json`, `docs/research/QDRANT_E2_EVIDENCE.json`, `src/tests/test_ai01_provider_provenance.php`, `src/tests/test_ai_emb_01_real_local.php`, `src/tests/test_ai_service_connector.php`.

---

### 8.2. Tìm kiếm ngữ nghĩa và truy hồi lai (Hybrid Lexical-Semantic) đề tài có kiểm soát phạm vi quyền

**a. Mã chức năng**

- Mã chức năng chính: `FN-G14-02`
- Các chức năng con:
  - `FN-G14-02.1`: Xác định phạm vi ứng viên được phép xem theo vai trò trước bước xếp hạng (`Actor -> Authorization -> Candidate Scope -> Retrieval`)
  - `FN-G14-02.2`: Truy hồi từ vựng chuẩn hóa theo thuật toán BM25 / TF-IDF hỗ trợ tiếng Việt
  - `FN-G14-02.3`: Hợp nhất điểm xếp hạng lai Từ vựng – Ngữ nghĩa và hạ cấp minh bạch
  - `FN-G14-02.4`: Sàng lọc tương đồng ngữ nghĩa cho đề tài (đang ở trạng thái chờ chính sách)

**b. Mô tả chức năng**

Chức năng thực hiện tìm kiếm và xếp hạng các đề tài nghiên cứu phù hợp với từ khóa hoặc mô tả nhu cầu của người dùng. Điểm đặc trưng kiến trúc là mọi truy vấn tìm kiếm phải đi qua bước khóa phạm vi ứng viên theo thẩm quyền của người dùng trước khi áp dụng các chỉ mục tính điểm từ vựng (BM25/TF-IDF) và tìm kiếm vector ngữ nghĩa. Kết quả trả về luôn công bố rõ chế độ truy hồi thực tế đã sử dụng (lai, chỉ từ vựng, hoặc không khả dụng) và ngân sách thời gian/số lượng gọi suy luận.

**c. Mục đích**

- Bảo đảm người dùng không bao giờ nhìn thấy hoặc nhận gợi ý từ những đề tài không thuộc phạm vi quyền hạn của họ (như đề tài chưa duyệt, đề tài đã xóa hoặc đề tài ngoài phân vùng cho phép).
- Kết hợp ưu thế bắt chính xác từ khóa chuyên ngành của thuật toán từ vựng với khả năng hiểu ngữ nghĩa đồng nghĩa của embedding.
- Đảm bảo hệ thống tìm kiếm vẫn hoạt động ổn định với độ trễ kiểm soát được ngay cả khi dịch vụ vector từ xa bị gián đoạn hoặc vượt ngân sách thời gian.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên, Giảng viên, Quản lý học vụ (gửi truy vấn tìm kiếm thông qua các mô-đun gợi ý hoặc dịch vụ truy hồi).
- Tác nhân phụ: Bộ phân giải phạm vi ứng viên, Bộ chỉ mục từ vựng BM25/TF-IDF, Nhà cung cấp vector ngữ nghĩa (`FN-G14-01`).

**e. Điều kiện trước**

- Tác nhân yêu cầu có ngữ cảnh vai trò và mã định danh hợp lệ; các vai trò không được công bố tập đề tài (quản trị viên kỹ thuật, doanh nghiệp) sẽ nhận tập ứng viên rỗng theo nguyên tắc đóng mặc định.
- Chuỗi truy vấn tìm kiếm hợp lệ và không vượt giới hạn kích thước xử lý.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Ngữ cảnh tác nhân và vai trò | Cấu trúc đối tượng | Có | Phiên đăng nhập xác thực | Vai trò quản trị kỹ thuật và doanh nghiệp bị đóng phạm vi về rỗng | Quy định tập đề tài nguồn hợp lệ cho truy vấn |
| Chuỗi truy vấn tìm kiếm | Chuỗi văn bản | Có | Nhập liệu người dùng hoặc hồ sơ ngữ cảnh | Phải có ít nhất một từ khóa có nghĩa sau chuẩn hóa | Xác định nhu cầu tìm kiếm đề tài |
| Chế độ truy hồi yêu cầu | Chuỗi cấu hình | Không | Tham số nội bộ của dịch vụ | Tự động lai, chỉ từ vựng hoặc bắt buộc ngữ nghĩa | Điều khiển chiến lược kết hợp hay yêu cầu bắt buộc ngữ nghĩa |
| Giới hạn số lượng kết quả | Số nguyên | Không | Tham số truy vấn | Dương, có ngưỡng chặn trên hợp lý | Số lượng đề tài đứng đầu trả về |

**g. Quy trình nghiệp vụ**

1. Xác thực vai trò người yêu cầu và tính toán tập đề tài ứng viên hợp lệ từ nguồn cơ sở dữ liệu quan hệ (lọc bỏ đề tài chưa duyệt, đã đóng hoặc đã xóa, gắn chuỗi băm phạm vi `AI02-AUTH-SCOPE-V1`).
2. Nếu người yêu cầu thuộc vai trò bị cấm hoặc tập ứng viên hợp lệ rỗng thì kết thúc ngay với danh sách rỗng mà không thực hiện bước tính điểm.
3. Chạy bộ máy tách từ Unicode kết hợp khử dấu tiếng Việt và sinh từ ghép đôi (bigram) trên truy vấn và từng đề tài hợp lệ; tính điểm BM25 (tham số `k1 = 1.2`, `b = 0.75`, trọng số tiêu đề `1.5`) và chuẩn hóa điểm từ vựng về đoạn `[0, 1]`.
4. Kiểm tra chế độ truy hồi và ngân sách bảo vệ (tối đa 20 lần gọi mô hình ứng viên và tổng thời gian suy luận tối đa 5.000 ms). Nếu được phép và nhà cung cấp vector khả dụng, thực hiện truy vấn tương đồng ngữ nghĩa và tính điểm lai theo công thức cân bằng `0.5 * điểm_từ_vựng + 0.5 * điểm_ngữ_nghĩa`.
5. Nếu dịch vụ ngữ nghĩa lỗi hoặc vượt ngân sách thời gian ở chế độ lai, hệ thống tự động hạ cấp sang kết quả BM25 thuần túy và gắn nhãn `LEXICAL_BM25`; nếu chế độ yêu cầu bắt buộc ngữ nghĩa thực (`SEMANTIC_REAL`), hệ thống trả trạng thái không khả dụng (`UNAVAILABLE`) thay vì giả mạo điểm.
6. Với chức năng con sàng lọc tương đồng đề tài (semantic screening), kiểm tra chính sách xử lý AI trước khi cho phép so khớp ngữ nghĩa.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng / Mô-đun gọi | Gửi truy vấn tìm kiếm kèm ngữ cảnh vai trò | Khởi tạo quy trình khóa phạm vi ứng viên theo phiên bản quy tắc quyền |
| 2 | Nguồn ứng viên SQL | Truy vấn tập đề tài được phép xem theo vai trò tác nhân | Trả về tập đề tài hợp lệ kèm mã băm kiểm chứng phạm vi (hoặc rỗng nếu bị cấm) |
| 3 | Chỉ mục từ vựng BM25 | Phân tách từ vựng tiếng Việt có dấu/không dấu và bigram | Tính điểm xếp hạng từ vựng cho từng đề tài trong phạm vi được phép |
| 4 | Bộ kiểm soát ngân sách | Kiểm tra chế độ truy hồi, giới hạn 20 lượt gọi và mốc 5.000 ms | Quyết định kích hoạt bước đối chiếu vector ngữ nghĩa hoặc hạ cấp về từ vựng |
| 5 | Bộ tổng hợp xếp hạng | Chuẩn hóa điểm từ vựng và ngữ nghĩa (trọng số 50/50) | Sắp xếp giảm dần theo điểm tổng hợp và gắn nhãn phương thức xếp hạng |
| 6 | Hệ thống phản hồi | Đóng gói danh sách đề tài kèm thông tin minh bạch về phương pháp | Trả về kết quả truy hồi kèm bằng chứng nguồn gốc và phạm vi quyền |

**i. Luồng thay thế**

- **Hạ cấp minh bạch sang truy hồi từ vựng BM25**: Khi API Gemini gặp lỗi hạn mức hoặc vượt ngân sách thời gian 5.000 ms trong khi chạy chế độ lai, hệ thống giữ nguyên thứ hạng BM25, đồng thời cập nhật nhãn phương pháp thực tế là chỉ dùng từ vựng để không đánh lừa người dùng.
- **Khớp từ vựng khi dùng chỉ mục TF-IDF**: Khi chọn thuật toán từ vựng thay thế TF-IDF (cho cấu hình so sánh), hệ thống sử dụng vectơ tần suất từ - nghịch đảo tần suất tài liệu và độ tương đồng cosine trên tập ứng viên hợp lệ.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Vai trò bị từ chối mặc định (Fail-closed)**: Các vai trò `it_admin` hoặc `enterprise` bị ép phạm vi rỗng ngay tại nguồn truy vấn, trả về danh sách rỗng bất kể chuỗi tìm kiếm là gì.
- **Dịch vụ ngữ nghĩa không khả dụng khi yêu cầu chế độ ngữ nghĩa bắt buộc**: Hệ thống trả về trạng thái không khả dụng thay vì ngầm chuyển sang kết quả ngẫu nhiên hoặc giả lập.
- **Chức năng sàng lọc tương đồng ngữ nghĩa bị cổng chính sách giữ lại**: Khi gọi điểm sàng lọc tương đồng đề tài, chính sách xử lý AI trả về trạng thái chờ phê duyệt (`PROCESSING_POLICY_PENDING`) và không gọi ra mô hình ngoài.

*Ngoại lệ đề xuất:*

- Bổ sung cảnh báo tường minh trên giao diện khi truy vấn chỉ chứa các từ dừng tiếng Việt khiến điểm BM25 của tất cả đề tài đều bằng 0.

**k. Quy tắc nghiệp vụ**

- `BR-G14-04`: Bất biến thứ tự phân quyền trước truy hồi – phạm vi ứng viên hợp lệ phải được lọc và đóng dấu mã băm SHA-256 trước khi bất kỳ phép tính điểm xếp hạng từ vựng hay ngữ nghĩa nào diễn ra.
- `BR-G14-05`: Ngưỡng bảo vệ ngân sách suy luận – tổng thời gian suy luận ngữ nghĩa cho một yêu cầu không được vượt quá 5.000 ms và số lần gọi mô hình cho ứng viên không vượt quá 20 lượt.
- `BR-G14-06`: Công thức xếp hạng lai thiết kế – điểm lai kết hợp cân bằng 50% điểm từ vựng chuẩn hóa và 50% điểm ngữ nghĩa chuẩn hóa (`DESIGN_HEURISTIC`), kèm công bố minh bạch phương thức thực thi cuối cùng.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Tính năng con sàng lọc tương đồng ngữ nghĩa đề tài chưa được kích hoạt trong sản phẩm do mục đích `semantic_screening` đang bị cổng chính sách AI giữ ở trạng thái chờ phê duyệt.

**l. Dữ liệu đầu ra**

- Danh sách đề tài đã xếp hạng kèm điểm thành phần (từ vựng, ngữ nghĩa, tổng hợp), nhãn phương pháp thực thi (`HYBRID_REAL`, `LEXICAL_BM25`, hoặc `UNAVAILABLE`), mã phiên bản phạm vi quyền và thông số ngân sách tiêu thụ.

**m. Điều kiện sau**

- **Khi thành công**: Người dùng nhận được danh sách đề tài phù hợp nằm hoàn toàn trong phạm vi được phép xem, có giải thích rõ phương thức tính điểm.
- **Khi thất bại**: Trả về tập rỗng đối với vai trò bị chặn hoặc trạng thái không khả dụng rõ ràng nếu dịch vụ ngữ nghĩa bắt buộc không hoạt động.

**n. Dữ liệu liên quan**

- `topics` (PK: `id`; FK: `lecturer_id`, `creator_id`): tiêu đề, mô tả, loại hình, trạng thái mở (`open`), trạng thái phê duyệt (`approved`), số lượng tối đa và dấu xóa mềm.
- `users` (PK: `id`): thông tin giảng viên chủ nhiệm đề tài (họ tên, khoa, học hàm/học vị) dùng khi tổng hợp thông tin ứng viên được phép hiển thị.
- `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`): đếm số lượt đăng ký đã duyệt để phục vụ lọc khả dụng ở lớp gợi ý.

**o. Mối liên hệ với các chức năng khác**

- Là động cơ tìm kiếm cốt lõi được gọi trực tiếp bởi chức năng gợi ý đề tài cho sinh viên (`FN-G14-03`).
- Tiêu thụ dịch vụ tạo vector và kho Qdrant từ `FN-G14-01`.

**p. Kỹ thuật triển khai**

Thuật toán truy hồi từ vựng cài đặt bộ tách từ Unicode hỗ trợ cả văn bản có dấu và phiên bản bỏ dấu tiếng Việt kết hợp sinh từ ghép đôi (bigram), chấm điểm theo mô hình xác suất BM25 (`k1 = 1.2`, `b = 0.75`) với hệ số tăng cường 1.5 cho tiêu đề. Điểm số từ hai kênh được chuẩn hóa min-max độc lập trước khi tổ hợp tuyến tính, đồng thời bọc trong lớp kiểm soát thời gian thực và đếm lượt gọi để tránh suy giảm hiệu năng toàn cục.

**q. Ý nghĩa thực tiễn**

Đảm bảo sinh viên tìm kiếm đề tài bằng tiếng Việt tự nhiên đạt độ chính xác cao kể cả khi gõ thiếu dấu hoặc dùng từ đồng nghĩa (khi vector khả dụng), mà vẫn tuyệt đối tuân thủ quyền bảo mật dữ liệu đề tài nội bộ và không bị sập trang khi API đám mây quá tải.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Luồng khóa phạm vi quyền (`AI02-AUTH-SCOPE-V1`), chỉ mục BM25/TF-IDF tiếng Việt, cơ chế tổng hợp lai có giới hạn ngân sách và hạ cấp minh bạch về BM25 đã được triển khai đầy đủ và kiểm chứng qua bộ kiểm thử tự động về truy hồi có phân quyền. Riêng chức năng con sàng lọc tương đồng ngữ nghĩa hiện bị giữ ở trạng thái chờ chính sách theo đúng thiết kế kiểm soát rủi ro.

**s. Bằng chứng mã nguồn**

- Lớp ứng dụng truy hồi & sàng lọc: `src/modules/Intelligence/Application/RetrieveRelevantTopics.php`, `src/modules/Intelligence/Application/SemanticSimilarityService.php`.
- Chỉ mục từ vựng & phạm vi SQL: `src/modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php`, `src/modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php`, `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php`, `src/services/AiProductDisclosureScope.php`.
- Cầu nối trình bày: `src/modules/Intelligence/Presentation/TopicRetrievalBridge.php`, `src/modules/Intelligence/Presentation/IntelligenceBridge.php`.
- Kiểm thử xác minh: `src/tests/test_ai02_authorized_retrieval.php`, `src/tests/test_ai_up_sec01.php`.

---

### 8.3. Gợi ý đề tài, phân tích độ phù hợp năng lực và khuyến nghị ghép cặp hướng dẫn

**a. Mã chức năng**

- Mã chức năng chính: `FN-G14-03`
- Các chức năng con:
  - `FN-G14-03.1`: Gợi ý và giải thích mức độ phù hợp đề tài cho sinh viên kết hợp kiểm tra điều kiện học vụ cứng
  - `FN-G14-03.2`: Gợi ý sinh viên ứng viên tự nguyện (Opt-in) cho giảng viên hướng dẫn và gửi lời mời thực hiện
  - `FN-G14-03.3`: Khuyến nghị giảng viên hướng dẫn cho sinh viên (hiện đang bị vô hiệu hóa tại điểm cuối sản phẩm)

**b. Mô tả chức năng**

Chức năng hỗ trợ hai chiều ghép cặp học thuật dưới dạng tư vấn (`AI_SUGGESTED`): (1) giúp sinh viên tìm và đánh giá mức độ phù hợp của các đề tài nghiên cứu dựa trên sở thích mô tả, kỹ năng tự khai báo, chuyên môn giảng viên và các ràng buộc học vụ cứng (đủ điều kiện làm khóa luận, số chỗ trống còn lại của đề tài, xung đột đăng ký hiện tại); và (2) giúp giảng viên tìm kiếm sinh viên cùng khoa đã tự nguyện mở hồ sơ ứng viên để gửi lời mời hướng dẫn. Tính năng khuyến nghị giảng viên cho sinh viên đã được tách mô hình miền nhưng hiện bị vô hiệu hóa ở cổng API công khai.

**c. Mục đích**

- Giảm thời gian sinh viên tìm đọc hàng trăm đề tài rời rạc và tránh trường hợp AI gợi ý các đề tài mà sinh viên không thể đăng ký được (hết chỗ, không đủ điều kiện làm khóa luận, hoặc đã có đăng ký đang hoạt động).
- Giúp giảng viên tiếp cận đúng sinh viên có định hướng kỹ năng phù hợp trong khoa mà vẫn tôn trọng quyền riêng tư tự nguyện (Opt-in) của sinh viên.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên (tìm gợi ý đề tài); Giảng viên (tìm sinh viên phù hợp và gửi lời mời).
- Tác nhân phụ: Hệ thống kiểm soát giới hạn tần suất (Rate Limiter), Hệ thống truy hồi (`FN-G14-02`), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**

- Với gợi ý cho sinh viên: đăng nhập với vai trò sinh viên; tuân thủ giới hạn tần suất tối đa 10 yêu cầu trong 60 giây trên mỗi phiên/tác nhân; phải vượt qua kiểm tra mã CSRF tại điểm cuối POST.
- Với gợi ý ứng viên cho giảng viên: đăng nhập với vai trò giảng viên; sinh viên ứng viên phải cùng khoa, đang hoạt động, đủ điều kiện làm khóa luận và có bản ghi bật tùy chọn Opt-in tìm kiếm từ giảng viên.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mô tả định hướng / sở thích | Chuỗi văn bản | Có (với luồng sinh viên) | Biểu mẫu giao diện gợi ý | Không rỗng; bị kiểm duyệt giới hạn tần suất 10 lượt/60 giây | Đầu vào chính để truy hồi đề tài phù hợp |
| Loại yêu cầu gợi ý | Chuỗi lựa chọn | Không | Tham số yêu cầu API | Giá trị đề tài được hỗ trợ; giá trị giảng viên trả mã chặn 403 | Phân luồng gợi ý đề tài hoặc chặn tính năng chưa bật |
| Hồ sơ ràng buộc sinh viên | Bản ghi dữ liệu học vụ | Có | Nguồn dữ liệu ràng buộc SQL | Đọc từ tài khoản và bảng đăng ký hiện thời | Cung cấp điểm số điều kiện khóa luận, kỹ năng và trạng thái đăng ký |
| Mã bảo mật CSRF | Chuỗi ký tự | Có (khi POST) | Phiên làm việc người dùng | Phải khớp mã phiên hiện hành | Bảo vệ điểm cuối gợi ý và gửi lời mời hướng dẫn |
| Mã sinh viên được mời | Số nguyên | Có (khi giảng viên gửi lời mời) | Biểu mẫu chọn trên trang gợi ý của giảng viên | Sinh viên phải tồn tại và thuộc đối tượng hợp lệ | Tạo thông báo lời mời hướng dẫn gửi tới sinh viên |

**g. Quy trình nghiệp vụ**

1. **Luồng gợi ý đề tài cho sinh viên**:
   - Kiểm tra phiên đăng nhập sinh viên, mã CSRF (với API POST) và bộ đếm giới hạn tần suất (tối đa 10 lần/60 giây). Nếu người dùng yêu cầu loại gợi ý giảng viên (`lecturers`), hệ thống từ chối ngay với mã HTTP 403 (`SUPERVISOR_RECOMMENDATION_NOT_ENABLED`).
   - Đọc ràng buộc cứng của sinh viên: cờ đủ điều kiện làm khóa luận, danh sách kỹ năng tự khai báo (từ trường kỹ năng tài khoản và bảng liên kết kỹ năng) và các đăng ký đang chờ/đã duyệt/đang thực hiện.
   - Kích hoạt `FN-G14-02` để lấy các đề tài ứng viên cùng điểm truy hồi `sRetrieval`.
   - Tính điểm tương đồng kỹ năng (`sSkill`) và chuyên môn (`sExpertise`), sau đó tính điểm tổng hợp theo công thức heuristic thiết kế: `0.50 * sRetrieval + 0.35 * sSkill + 0.15 * sExpertise` (`AI03-DESIGN-HEURISTIC-V1`).
   - Gắn nhãn ràng buộc học vụ cứng cho từng đề tài: `ACTIONABLE` (có thể đăng ký ngay), `INELIGIBLE` (chưa đủ điều kiện làm khóa luận), `SLOTS_FULL` (đã hết chỗ dựa trên hiệu số chỉ tiêu tối đa và số đã duyệt), `ALREADY_REGISTERED` (đang có đăng ký hiệu lực), `INSUFFICIENT_DATA` hoặc `RESTRICTED_SCOPE`.
   - Đính kèm lý do giải thích và nhãn `AI_SUGGESTED` để sinh viên tự quyết định.
2. **Luồng gợi ý ứng viên cho giảng viên**:
   - Đọc chuyên môn của giảng viên hiện tại và truy vấn danh sách sinh viên cùng khoa thỏa điều kiện kích hoạt, đủ điều kiện khóa luận và đã bật cờ Opt-in cho phép giảng viên tìm kiếm.
   - Tính điểm phù hợp bằng độ tương đồng cosine qua dịch vụ AI kế thừa (hoặc rơi về điểm học lực quy đổi `(GPA / 4.0) * 85` nếu không có vector).
   - Khi giảng viên nhấn gửi lời mời, xác thực CSRF và phát thông báo mời thực hiện đề tài tới sinh viên mục tiêu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Nhập định hướng quan tâm trên trang gợi ý và nhấn tìm đề tài | Kiểm tra phiên, mã CSRF và giới hạn 10 lượt / 60 giây |
| 2 | Bộ phân tích ràng buộc | Truy xuất trạng thái đủ điều kiện khóa luận, kỹ năng và đăng ký hiện tại của sinh viên | Ghi nhận các ràng buộc cứng của người học |
| 3 | Hệ thống truy hồi & xếp hạng | Gọi tìm kiếm ứng viên và tính điểm tổ hợp `0.50*Truy hồi + 0.35*Kỹ năng + 0.15*Chuyên môn` | Sắp xếp danh sách đề tài kèm phân tách 3 điểm thành phần |
| 4 | Bộ gắn nhãn khả dụng | So sánh chỗ trống của từng đề tài và điều kiện sinh viên | Phân loại `ACTIONABLE`, `SLOTS_FULL`, `INELIGIBLE` hoặc `ALREADY_REGISTERED` |
| 5 | Giao diện sinh viên | Hiển thị thẻ đề tài kèm lý do gợi ý và cảnh báo tư vấn tham khảo | Cho phép sinh viên điều hướng sang luồng đăng ký nếu ở trạng thái khả dụng |
| 6 | Giảng viên | Mở trang gợi ý ứng viên và chọn mời sinh viên đã bật Opt-in | Hiển thị danh sách ứng viên đạt điểm tương đồng và gửi thông báo mời khi có yêu cầu POST |

**i. Luồng thay thế**

- **Gợi ý đề tài qua giao diện GET đồng bộ hoặc AJAX bất đồng bộ**: Hệ thống cung cấp cả điểm cuối API chuẩn trả JSON lẫn trang giao diện tích hợp gọi bộ máy gợi ý thống nhất cho sinh viên.
- **Dự phòng điểm học lực ở trang giảng viên**: Khi thiếu vector biểu diễn kỹ năng/chuyên môn ở trang giảng viên, thuật toán chuyển sang tính điểm tham khảo theo GPA trên thang 4.0 nhân hệ số 85.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Yêu cầu gợi ý giảng viên hướng dẫn**: Điểm cuối gợi ý trả về HTTP 403 với mã `SUPERVISOR_RECOMMENDATION_NOT_ENABLED`; trên giao diện sinh viên nút chọn gợi ý giảng viên bị khóa vô hiệu hóa.
- **Vượt giới hạn tần suất gọi AI**: Vượt quá 10 lượt trong 60 giây trả mã từ chối chống lạm dụng.
- **Lỗi cấu trúc bảng ở kho lưu trữ khuyến nghị không dùng tới & lỗi cột ở trang giảng viên**: (1) Trong trang gợi ý dành cho giảng viên, câu truy vấn chọn nhầm cột chuyên môn thay cho cột kỹ năng, bỏ sót điều kiện lọc tài khoản đã xóa mềm và khởi tạo dịch vụ AI kế thừa có thể văng ngoại lệ nếu thiếu khóa cấu hình; (2) Kho lưu trữ khuyến nghị cũ còn chứa các tham chiếu cột không tồn tại trong lược đồ cơ sở dữ liệu chuẩn.

*Ngoại lệ đề xuất:*

- Sửa truy vấn ở trang giảng viên để đọc đúng cột kỹ năng của người học và kiểm tra điều kiện xóa mềm đầy đủ, đồng thời bổ sung xử lý ngoại lệ an toàn khi khởi tạo dịch vụ AI.

**k. Quy tắc nghiệp vụ**

- `BR-G14-07`: Tính tư vấn không thẩm quyền – mọi điểm phù hợp và lý do gợi ý đều mang nhãn `AI_SUGGESTED`, không tự động đăng ký đề tài và không thay đổi điều kiện học vụ cứng của nhà trường.
- `BR-G14-08`: Ưu tiên ràng buộc học vụ cứng trên điểm AI – đề tài dù có điểm ngữ nghĩa cao nhất vẫn bị gắn nhãn chặn khả năng đăng ký (`INELIGIBLE`, `SLOTS_FULL`, `ALREADY_REGISTERED`) nếu vi phạm quy chế khóa luận.
- `BR-G14-09`: Bảo vệ ngưỡng tốc độ API – giới hạn 10 lượt gọi gợi ý AI trong mỗi cửa sổ 60 giây.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Tính năng khuyến nghị giảng viên hướng dẫn bị vô hiệu hóa ở API công khai (HTTP 403); (2) Trang gợi ý ứng viên cho giảng viên chọn nhầm cột chuyên môn thay vì cột kỹ năng, bỏ sót điều kiện kiểm tra bản ghi đã xóa và phụ thuộc khởi tạo dịch vụ AI kế thừa; (3) Lớp dịch vụ ghép cặp cũ không được luồng chính sử dụng mà chỉ chạy trong kịch bản đo benchmark; (4) Kho lưu trữ khuyến nghị cũ chứa truy vấn SQL tham chiếu cột không tồn tại trong lược đồ chuẩn V3.

**l. Dữ liệu đầu ra**

- Danh sách đề tài gợi ý kèm điểm phù hợp chuẩn hóa, phân rã 3 thành phần điểm, lý do giải thích, trạng thái khả dụng hành động (`ACTIONABLE`, `INELIGIBLE`, `SLOTS_FULL`...) và nhãn cảnh báo tư vấn.
- Danh sách sinh viên ứng viên kèm điểm tương đồng và trạng thái gửi lời mời (trên trang giảng viên).

**m. Điều kiện sau**

- **Khi thành công**: Người dùng xem được danh sách gợi ý trực quan; riêng giảng viên gửi lời mời sẽ tạo thêm bản ghi thông báo cho sinh viên.
- **Khi thất bại**: Trả mã HTTP 403 (nếu chọn loại giảng viên hoặc sai CSRF), 429 (nếu vượt giới hạn tốc độ) hoặc danh sách rỗng có chú thích lý do thiếu dữ liệu.

**n. Dữ liệu liên quan**

- `topics` (PK: `id`; FK: `lecturer_id`), `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`): xác định đề tài mở, số chỗ đã đăng ký duyệt và xung đột đăng ký hiện hành của sinh viên.
- `users` (PK: `id`): thông tin `thesis_eligible`, `gpa`, `department`, `skills`, `expertise`, `max_students_quota`, `expertise_vector`.
- `skills` (PK: `id`) và `user_skills` (PK: `user_id`, `skill_id`): tập kỹ năng chuẩn hóa của sinh viên.
- `system_settings` (PK: `id`): khóa `optin_candidate_<student_id>` lọc sinh viên đồng ý cho giảng viên tìm kiếm.
- `notifications` (PK: `id`; FK: `user_id`): lưu thông báo lời mời hướng dẫn từ giảng viên gửi tới sinh viên.
- `ai_suggestions` (PK: `id`; FK: `student_id`, `topic_id`): bảng lưu gợi ý AI trong lược đồ chuẩn (lưu ý luồng mới trả kết quả động theo phiên thay vì phụ thuộc ghi tĩnh toàn bộ vào bảng này).

**o. Mối liên hệ với các chức năng khác**

- Gọi trực tiếp bộ máy tìm kiếm lai và kiểm soát phạm vi từ `FN-G14-02`.
- Phụ thuộc cấu hình quyền riêng tư Opt-in từ `FN-G13-04` để lọc sinh viên trong danh sách gợi ý giảng viên.
- Liên kết sang chức năng gửi đánh giá phản hồi gợi ý AI (`FN-G14-05`).

**p. Kỹ thuật triển khai**

Luồng gợi ý sinh viên sử dụng cấu trúc phân lớp sạch gồm bộ điều phối kiểm tra ràng buộc cứng trước khi chấm điểm tổ hợp tuyến tính có trọng số cố định (`0.50 / 0.35 / 0.15`), tách bạch hoàn toàn khỏi điểm cuối web bằng lớp cầu nối trình bày và bộ điều hợp đọc ràng buộc SQL. Phía trang giảng viên vẫn đang thực thi truy vấn trực tiếp trên giao diện kết hợp dịch vụ tính toán tương đồng cosine kế thừa.

**q. Ý nghĩa thực tiễn**

Giúp sinh viên tiết kiệm đáng kể công sức rà soát danh mục đề tài đa dạng, đồng thời ngăn ngừa tình huống chọn nhầm đề tài hết chỉ tiêu hoặc không đủ điều kiện học vụ.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Luồng gợi ý đề tài cho sinh viên hoạt động hoàn chỉnh, bảo đảm phân tách ràng buộc học vụ cứng và vượt qua kiểm thử tích hợp. Tuy nhiên chức năng chung vẫn còn bốn hạn chế xác minh trên mã nguồn: (1) nhánh khuyến nghị giảng viên bị khóa chặn ở API (403); (2) trang gợi ý sinh viên cho giảng viên chọn nhầm cột `u.expertise as skills`, thiếu lọc xóa mềm và dễ lỗi khởi tạo khi thiếu biến môi trường AI; (3) lớp ghép cặp cũ chỉ còn tồn tại phục vụ tập lệnh benchmark; (4) một tệp kho lưu trữ khuyến nghị còn câu lệnh SQL sai tên cột so với lược đồ V3.

**s. Bằng chứng mã nguồn**

- Điểm cuối & giao diện: `src/student/recommendations.php` (dòng 127 khóa nút giảng viên), `src/lecturer/recommendations.php` (dòng 100 dùng `u.expertise as skills` thay vì `u.skills`, thiếu lọc `deleted_at IS NULL AND is_deleted = 0`), `src/api/ai_suggest.php` (dòng 67–70 trả 403 `SUPERVISOR_RECOMMENDATION_NOT_ENABLED`), `src/ajax/get_ai_suggestions.php`.
- Dịch vụ & lớp ứng dụng: `src/services/StudentTopicIntelligence.php`, `src/modules/Intelligence/Application/RecommendTopicsForStudent.php`, `src/modules/Intelligence/Application/SupervisorRecommendationService.php`, `src/modules/Intelligence/Presentation/TopicRecommendationBridge.php`.
- Hạ tầng & tệp cũ/lệch chuẩn: `src/modules/Intelligence/Infrastructure/Persistence/SqlStudentConstraintSource.php`, `src/modules/Intelligence/Infrastructure/Adapter/SqlRecommendationRepository.php` (tham chiếu cột sai `u.max_thesis_slots`, `s.name`, `topics.skill_requirements`), `src/services/AIMatchMaker.php`, `src/api/ai_suggest_bench.php`, `src/api/bench_endpoint.php`.
- Kiểm thử xác minh: `src/tests/test_ai03_recommendation_constraints.php`, `src/tests/test_m84_recommendation_constraints.php`, `src/tests/test_ai_code_flow01.php`, `src/tests/test_ai_code_flow01_e2e.php`.

---

### 8.4. Phân tích sức khỏe tiến độ thực hiện và nhận diện tín hiệu rủi ro học thuật

**a. Mã chức năng**

- Mã chức năng chính: `FN-G14-04`
- Các chức năng con:
  - `FN-G14-04.1`: Xác thực phạm vi truy cập theo tuyến Khóa luận và Thực tập doanh nghiệp
  - `FN-G14-04.2`: Tổng hợp 6 nhóm tín hiệu hành vi học vụ quan sát được và chuỗi tín hiệu phát triển sinh viên
  - `FN-G14-04.3`: Kiểm soát đạo đức AI chống suy diễn hoặc chẩn đoán tâm lý người học

**b. Mô tả chức năng**

Chức năng đọc các dữ liệu sự kiện thực tế phát sinh trong quá trình thực hiện đề tài hoặc thực tập (tần suất nộp báo cáo tuần, tỷ lệ trễ hạn so với mốc đề ra, tiến độ nộp sản phẩm, tần suất phản hồi nhận xét, tiến độ cột mốc và mức độ đầy đủ dữ liệu) để tổng hợp thành báo cáo sức khỏe tiến độ mang tính mô tả khách quan. Mọi kết luận phải dựa trên bằng chứng định lượng quan sát được từ hệ thống, tuyệt đối cấm gán nhãn tâm lý, tính cách hay đánh giá động lực cá nhân của sinh viên.

**c. Mục đích**

- Cảnh báo sớm nguy cơ chậm tiến độ thực hiện đồ án hoặc thực tập dựa trên các sự kiện học vụ có thật thay vì cảm tính chủ quan.
- Bảo vệ quyền con người và đạo đức ứng dụng AI trong giáo dục bằng rào chắn kỹ thuật nghiêm cấm mọi phát ngôn chẩn đoán tâm lý hay xúc phạm nhân cách người học.

**d. Tác nhân tham gia**

- Tác nhân chính (theo thiết kế lớp ứng dụng): Sinh viên (xem tiến độ bản thân), Giảng viên (xem tiến độ sinh viên mình hướng dẫn), Doanh nghiệp (xem tiến độ thực tập viên được phân công).
- Tác nhân bị giới hạn/từ chối: Trưởng khoa, Thư ký, Quản trị viên (hiện ném lỗi phạm vi quản lý chưa triển khai); Quản trị kỹ thuật (bị từ chối quyền).

**e. Điều kiện trước**

- Tác nhân gọi có mã người dùng và vai trò hợp lệ, xác định đúng tuyến thực hiện (khóa luận hoặc thực tập) và mã hồ sơ tương ứng.
- Hiện trạng chưa có trang web hay API công khai nào kết nối vào cầu nối phân tích sức khỏe tiến độ; chức năng mới vận hành qua lớp ứng dụng và kiểm thử.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã và vai trò tác nhân | Số nguyên + Chuỗi | Có | Ngữ cảnh gọi lớp ứng dụng | Hỗ trợ `STUDENT`, `LECTURER`, `ENTERPRISE`; từ chối `IT_ADMIN`; chặn `DEAN/SECRETARY/ADMIN` | Xác định quyền đọc dữ liệu hồ sơ |
| Mã bản ghi mục tiêu và tuyến | Số nguyên + Chuỗi | Có | Tham số đánh giá | Tuyến phải là khóa luận (`THESIS_TRACK`) hoặc thực tập (`INTERNSHIP_TRACK`) | Xác định đăng ký đề tài hoặc thực tập cần phân tích |
| Sự kiện báo cáo tuần và cột mốc | Tập bản ghi lịch sử | Có | Nguồn dữ liệu SQL sức khỏe tiến độ | Chỉ đọc sự kiện có thật gắn với hồ sơ hợp lệ | Đầu vào tính 6 nhóm tín hiệu tiến độ |

**g. Quy trình nghiệp vụ**

1. Kiểm tra vai trò và phạm vi truy cập: sinh viên chỉ xem được đăng ký hoặc thực tập của chính mình; giảng viên xem được sinh viên mình hướng dẫn/giám sát; doanh nghiệp xem được sinh viên thực tập tại doanh nghiệp mình; các vai trò quản lý học vụ ném lỗi chưa triển khai phạm vi quản lý; quản trị kỹ thuật bị từ chối.
2. Truy xuất dữ liệu lịch sử báo cáo tuần, cột mốc khóa luận, bài nộp, đánh giá và nhận xét phản hồi theo tuyến tương ứng.
3. Tính toán 6 tín hiệu tiến độ quan sát được: mức độ đều đặn nộp báo cáo (`REPORT_REGULARITY`), tuân thủ hạn chót (`DEADLINE_ADHERENCE`), tiến độ nộp bài (`SUBMISSION_PROGRESS`), tương tác phản hồi (`FEEDBACK_RESPONSE`), tiến độ cột mốc (`PROJECT_MILESTONE_PROGRESS`) và độ đầy đủ dữ liệu (`DATA_COMPLETENESS`).
4. Tổng hợp thành trạng thái sức khỏe tổng quan và tín hiệu phát triển sinh viên theo chuỗi thời gian kèm khuyến nghị hành động học vụ mang tính hỗ trợ.
5. Chạy bộ kiểm tra đạo đức bắt buộc nhằm quét toàn bộ chuỗi giải thích và khuyến nghị đầu ra để chắc chắn không chứa 14 nhóm từ khóa tâm lý/nhân cách bị cấm (như trầm cảm, lười biếng, thiếu động lực, lo âu, rối loạn tâm lý, tính cách).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Lớp ứng dụng / Kịch bản kiểm thử | Gửi yêu cầu phân tích sức khỏe tiến độ kèm ngữ cảnh tác nhân và mã hồ sơ | Kiểm tra quyền truy cập theo tuyến khóa luận hoặc thực tập |
| 2 | Nguồn dữ liệu SQL | Đọc chuỗi báo cáo tuần, cột mốc, hạn nộp và bài nộp của hồ sơ | Trả về tập sự kiện tiến độ thực tế và cờ thiếu dữ liệu |
| 3 | Bộ phân tích tín hiệu | Đánh giá từng tín hiệu trong 6 nhóm chỉ báo quan sát được | Sinh danh sách tín hiệu kèm bằng chứng định lượng cụ thể |
| 4 | Bộ đánh giá phát triển | Tổng hợp mức trạng thái sức khỏe tiến độ và xu hướng phát triển | Tạo khuyến nghị hỗ trợ học vụ theo quy tắc nghiệp vụ |
| 5 | Bộ lọc đạo đức ngôn từ | Quét toàn bộ văn bản đầu ra đối chiếu danh mục 14 cụm từ chẩn đoán tâm lý bị cấm | Chặn và ném ngoại lệ nếu phát hiện thuật ngữ vi phạm |
| 6 | Cầu nối trình bày | Đóng gói kết quả đánh giá sức khỏe tiến độ dạng mảng chuẩn hóa | Trả về đối tượng đầu ra (hiện chưa gắn với giao diện web) |

**i. Luồng thay thế**

- **Phân tích trên tuyến thực tập doanh nghiệp**: Thay vì đọc cột mốc đồ án và báo cáo tuần truyền thống, bộ nguồn đọc lịch sử báo cáo tuần thực tập và xác nhận từ người hướng dẫn doanh nghiệp để tính các tín hiệu tương ứng.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Yêu cầu từ Ban chủ nhiệm khoa / Thư ký / Quản trị viên**: Ném ngoại lệ phạm vi quản lý chưa được triển khai (`MANAGEMENT_SCOPE_NOT_IMPLEMENTED`).
- **Yêu cầu từ quản trị kỹ thuật**: Từ chối quyền truy cập ngay tại lớp phân tích.
- **Phát hiện ngôn từ chẩn đoán tâm lý trong đầu ra**: Bộ kiểm tra nội bộ ném ngoại lệ vi phạm chính sách không chẩn đoán tâm lý.
- **Lỗi lệch mô hình định danh doanh nghiệp**: Truy vấn quyền cho tác nhân doanh nghiệp trong nguồn dữ liệu SQL hiện còn đối chiếu trực tiếp qua định danh trùng hoặc trùng địa chỉ thư điện tử thay vì đi qua bảng quan hệ thành viên doanh nghiệp chuẩn hóa.

*Ngoại lệ đề xuất:*

- Xây dựng điểm cuối API và giao diện hiển thị trên bảng điều khiển sinh viên/giảng viên kèm quyền xem tổng hợp ở phạm vi quản lý khoa.

**k. Quy tắc nghiệp vụ**

- `BR-G14-10`: Cấm chẩn đoán tâm lý và phán xét nhân cách – mọi thông điệp đầu ra tuyệt đối không được chứa 14 từ/cụm từ nhạy cảm về tâm lý học lâm sàng hoặc tính cách cá nhân (tiếng Anh và tiếng Việt).
- `BR-G14-11`: Truy nguyên bằng chứng quan sát được – mỗi mức cảnh báo sức khỏe tiến độ phải dẫn chứng từ sự kiện cụ thể (số tuần thiếu, số ngày trễ, trạng thái cột mốc) chứ không đưa kết luận điểm rủi ro mờ đục.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Toàn bộ lớp ứng dụng, miền và cầu nối trình bày đã được viết và kiểm thử đơn vị, nhưng chưa có bất kỳ trang web PHP hay API HTTP nào gọi tới cầu nối này để phục vụ người dùng thực tế; (2) Phạm vi cho vai trò lãnh đạo khoa, thư ký và quản trị viên chưa được triển khai; (3) Câu truy vấn quyền của doanh nghiệp chưa chuyển sang sử dụng bảng quan hệ thành viên doanh nghiệp chuẩn hóa.

**l. Dữ liệu đầu ra**

- Báo cáo sức khỏe tiến độ gồm trạng thái tổng thể, 6 đối tượng tín hiệu chi tiết, tín hiệu phát triển sinh viên, nhãn nguồn gốc và thông điệp khuyến nghị đã qua kiểm duyệt ngôn từ.

**m. Điều kiện sau**

- **Khi thành công**: Trả về đánh giá sức khỏe tiến độ trung thực ở chế độ chỉ đọc mà không làm thay đổi trạng thái cơ sở dữ liệu.
- **Khi thất bại**: Ném ngoại lệ từ chối quyền, chưa hỗ trợ phạm vi quản lý, hoặc vi phạm bộ lọc chống chẩn đoán tâm lý.

**n. Dữ liệu liên quan**

- `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`) và `weekly_reports` (PK: `id`; FK: `registration_id`): tiến độ báo cáo tuần tuyến khóa luận.
- `thesis_milestones` (PK: `id`; FK: `student_id`, `reg_id`): 4 trạm cột mốc bắt buộc (đề cương, chương 1–2, mã nguồn, bản hoàn chỉnh) kèm ngày hạn chót và thời điểm nộp.
- `submissions` (PK: `id`; FK: `registration_id`, `internship_id`): hồ sơ nộp sản phẩm.
- `enterprise_internships` (PK: `id`; FK: `enterprise_id`, `student_id`) và `enterprise_weekly_reports` (PK: `id`; FK: `internship_id`): dữ liệu tiến độ tuyến thực tập doanh nghiệp.
- `enterprises` (PK: `id`) và `enterprise_memberships` (PK: `id`; FK: `account_id`, `enterprise_id`): quản lý liên kết tài khoản doanh nghiệp.

**o. Mối liên hệ với các chức năng khác**

- Bổ trợ góc nhìn định tính cho chức năng phân tích phễu tiến độ và cảnh báo sớm cấp khoa của phân hệ DDSS (`FN-G15-02`).
- Khai thác cùng nguồn dữ liệu sự kiện học vụ với Hồ sơ học thuật điện tử (`FN-G13-01`).

**p. Kỹ thuật triển khai**

Thiết kế áp dụng kiến trúc phân lớp rõ nét với mô hình đánh giá dựa trên quy tắc tất định (deterministic rule-based signals) thay vì hộp đen AI để bảo đảm tính giải thích được. Tầng kiểm soát đạo đức cài đặt hàm khẳng định bất biến quét từ khóa bị cấm trên mọi chuỗi trả về trước khi đóng gói đầu ra. Tuy nhiên tầng giao diện HTTP chưa kết nối vào cầu nối trình bày của phân hệ này.

**q. Ý nghĩa thực tiễn**

Khi được kết nối hoàn chỉnh lên giao diện người dùng, tính năng này sẽ giúp giảng viên hướng dẫn và sinh viên chủ động phát hiện sớm nguy cơ đứt gãy tiến độ qua các tuần thực hiện đồ án mà không rơi vào rủi ro kỳ thị hay suy diễn tâm lý sai lệch đối với người học.

**r. Trạng thái triển khai**

**Đang triển khai hoặc chưa hoàn chỉnh**

Lớp ứng dụng, mô hình tín hiệu miền, bộ truy xuất SQL và cầu nối trình bày của tính năng phân tích sức khỏe tiến độ đã được xây dựng và kiểm chứng thành công trong bộ kiểm thử tích hợp nội bộ. Tuy nhiên chức năng vẫn ở trạng thái chưa hoàn chỉnh cho người dùng cuối vì: (1) chưa có bất kỳ trang web hay điểm cuối API nào đấu nối tới cầu nối này; (2) phạm vi truy cập cho Ban chủ nhiệm khoa, Thư ký và Quản trị viên bị chặn với thông báo chưa triển khai; (3) truy vấn phân quyền cho doanh nghiệp vẫn đối chiếu trực tiếp qua cột ID/email thay vì bảng quan hệ thành viên doanh nghiệp chuẩn hóa.

**s. Bằng chứng mã nguồn**

- Lớp ứng dụng, cầu nối và kiểm tra đạo đức: `src/modules/Intelligence/Application/AnalyzeProjectHealth.php` (`StudentDevelopmentSignal`, `assertNoPsychologyClaims()`), `src/modules/Intelligence/Presentation/ProjectHealthBridge.php`.
- Nguồn dữ liệu SQL: `src/modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php` (dòng 237 đối chiếu `e.id = u.id OR e.email = u.email`).
- Kiểm thử xác minh: `src/tests/test_ai04_project_health.php`.

---

### 8.5. Thu thập phản hồi người dùng đối với gợi ý AI và ghi nhận telemetry hiệu năng – chi phí

**a. Mã chức năng**

- Mã chức năng chính: `FN-G14-05`
- Các chức năng con:
  - `FN-G14-05.1`: Thu thập đánh giá mức độ phù hợp từ sinh viên đối với đề tài được AI gợi ý
  - `FN-G14-05.2`: Ghi nhận nhật ký telemetry về nhà cung cấp, mô hình, số token, độ trễ và chi phí ước tính

**b. Mô tả chức năng**

Chức năng ghi nhận hai luồng dữ liệu vận hành cho hệ thống trí tuệ nhân tạo: (1) điểm cuối API cho phép sinh viên phản hồi đánh giá nhị phân (phù hợp hoặc không phù hợp) kèm nội dung truy vấn gốc cho một đề tài được gợi ý; và (2) bộ điều hợp ghi log telemetry cho các tác vụ gọi mô hình (mã yêu cầu, tính năng, nhà cung cấp, mô hình, số chiều, lượng token đầu vào, độ trễ và chi phí ước tính) phục vụ theo dõi vận hành.

**c. Mục đích**

- Tạo kênh thu thập phản hồi thực tế của sinh viên để phục vụ đánh giá chất lượng mô hình gợi ý theo thời gian.
- Theo dõi lượng tiêu thụ tài nguyên, độ trễ và chi phí gọi API AI nhằm kiểm soát ngân sách và phát hiện suy giảm dịch vụ.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên (gửi phản hồi về gợi ý đề tài); Hệ thống xử lý AI nội bộ (phát sinh sự kiện telemetry).
- Tác nhân phụ: Hệ thống kiểm soát công bố đề tài, Hệ thống lưu trữ log hệ thống và cơ sở dữ liệu quan hệ.

**e. Điều kiện trước**

- Với phản hồi từ sinh viên: phải là yêu cầu HTTP POST, đăng nhập vai trò sinh viên, vượt qua xác thực CSRF, mã đề tài dương thuộc phạm vi công bố hợp lệ và chuỗi truy vấn không rỗng.
- Với telemetry AI: quá trình gọi dịch vụ phải phát sinh cấu trúc bản ghi thông số đo lường.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã đề tài được đánh giá | Số nguyên | Có | Biểu mẫu / yêu cầu POST | Lớn hơn 0 và phải nằm trong danh sách đề tài được phép công bố | Xác định đề tài nhận đánh giá từ sinh viên |
| Chuỗi truy vấn ngữ cảnh | Chuỗi văn bản | Có | Phiên gợi ý của sinh viên | Không được rỗng sau khi cắt khoảng trắng | Ghi lại câu truy vấn dẫn đến gợi ý đó |
| Giá trị phản hồi phù hợp | Số nguyên | Có | Lựa chọn người dùng | Chỉ chấp nhận `0` (không phù hợp) hoặc `1` (phù hợp) | Đánh dấu chất lượng gợi ý |
| Mã bảo mật CSRF | Chuỗi ký tự | Có | Biểu mẫu / tiêu đề yêu cầu | Khớp với mã phiên hiện hành | Chống giả mạo gửi phản hồi hàng loạt |
| Bản ghi sự kiện telemetry AI | Cấu trúc thông số | Có (với luồng log) | Bộ đo hiệu năng gọi AI | Gồm mã yêu cầu, tính năng, nhà cung cấp, mô hình, độ trễ, chi phí, mã băm nội dung | Dữ liệu giám sát hiệu năng và chi phí gọi AI |

**g. Quy trình nghiệp vụ**

1. **Luồng ghi nhận phản hồi gợi ý của sinh viên**:
   - Kiểm tra phương thức POST, phiên đăng nhập sinh viên và mã CSRF.
   - Đọc dữ liệu đầu vào (`topic_id`, `prompt_text`, `is_relevant`), kiểm tra tính hợp lệ (`is_relevant` thuộc `{0, 1}`, đề tài tồn tại và đủ điều kiện công bố qua kiểm tra phạm vi công bố sản phẩm AI).
   - Chèn bản ghi mới vào bảng lưu phản hồi AI trong cơ sở dữ liệu và trả phản hồi JSON xác nhận thành công.
2. **Luồng ghi telemetry hiệu năng – chi phí AI**:
   - Bộ điều hợp telemetry tiếp nhận thông tin thực thi của yêu cầu AI và lưu vào bộ nhớ trong phiên đồng thời ghi ra kênh nhật ký hệ thống dưới dạng chuỗi JSON chuẩn hóa.
   - Hệ thống kiểm tra sự tồn tại của bảng nhật ký telemetry chuyên dụng trong cơ sở dữ liệu; hiện trạng bảng này không tồn tại trong lược đồ cơ sở dữ liệu chuẩn, và các dịch vụ gợi ý/truy hồi sản phẩm hiện hành cũng chưa đấu nối bộ điều hợp telemetry vào luồng thực thi chính.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Nhấn nút đánh giá phù hợp hoặc không phù hợp tại một đề tài gợi ý | Gửi yêu cầu POST kèm mã đề tài, nội dung truy vấn và mã CSRF |
| 2 | Điểm cuối API phản hồi | Kiểm tra phương thức POST, vai trò sinh viên, CSRF và tính hợp lệ của đề tài | Từ chối với mã HTTP tương ứng nếu không hợp lệ hoặc ngoài phạm vi công bố |
| 3 | Cơ sở dữ liệu | Lưu phản hồi của sinh viên vào bảng lưu trữ phản hồi AI | Trả về JSON xác nhận lưu thành công |
| 4 | Bộ điều hợp telemetry | Ghi nhận thông số yêu cầu AI (nhà cung cấp, mô hình, token, độ trễ, chi phí) | Lưu vào mảng bộ nhớ nội bộ và xuất JSON ra nhật ký hệ thống |

**i. Luồng thay thế**

- **Truy xuất log qua tệp nhật ký máy chủ**: Khi bảng lưu trữ chuyên biệt trong cơ sở dữ liệu vắng mặt, bộ điều hợp telemetry chuyển hoàn toàn về ghi JSON vào luồng log chuẩn của máy chủ PHP mà không làm gián đoạn luồng nghiệp vụ gọi AI.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Gửi phản hồi bằng phương thức không phải POST hoặc sai CSRF**: Bị chặn ở cổng API với mã lỗi bảo mật.
- **Đánh giá đề tài không tồn tại hoặc chưa được công bố**: Bộ kiểm tra phạm vi công bố chặn đánh giá đối với đề tài ẩn, đã đóng hoặc không hợp lệ.
- **Thiếu bảng lưu telemetry trong lược đồ chuẩn**: Bộ điều hợp telemetry kiểm tra bằng truy vấn kiểm bảng trước khi ghi và phát hiện bảng lưu telemetry chuyên dụng không tồn tại trong lược đồ CSDL V3 nên không thể lưu vết bền vững vào bảng quan hệ.

*Ngoại lệ đề xuất:*

- Tích hợp đọc tổng hợp phản hồi từ bảng phản hồi AI vào thống kê chất lượng nội bộ cho quản trị viên và đấu nối bộ ghi telemetry vào luồng truy hồi và gợi ý đề tài hiện hành (ghi chú: chỉ thực hiện khi bổ sung bảng theo quy trình thay đổi lược đồ được phê duyệt).

**k. Quy tắc nghiệp vụ**

- `BR-G14-12`: Chặn phản hồi ngoài phạm vi công bố – sinh viên chỉ có thể gửi phản hồi cho các đề tài hợp lệ và được phép hiển thị công khai trong sản phẩm AI.
- `BR-G14-13`: Không làm sập luồng chính khi lỗi telemetry – ghi nhận số liệu giám sát luôn dùng cơ chế chịu lỗi an toàn, không được làm lỗi tác vụ tìm kiếm hoặc gợi ý.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Luồng gợi ý sản phẩm hiện hành không đọc lại bảng phản hồi gợi ý AI để tự điều chỉnh xếp hạng (chỉ còn lớp ghép cặp cũ sử dụng trong kịch bản đo benchmark); (2) Hai bảng lưu telemetry và siêu dữ liệu embedding được tham chiếu trong tầng hạ tầng nhưng không tồn tại trong lược đồ CSDL chuẩn V3; (3) Các lớp ứng dụng truy hồi và gợi ý chính hiện chưa tiêm và gọi bộ điều hợp telemetry.

**l. Dữ liệu đầu ra**

- Phản hồi JSON xác nhận ghi nhận đánh giá của sinh viên vào cơ sở dữ liệu.
- Chuỗi JSON telemetry chứa thông số chi phí và độ trễ xuất ra luồng log hệ thống (khi bộ điều hợp được gọi trực tiếp hoặc trong kiểm thử).

**m. Điều kiện sau**

- **Khi thành công**: Một bản ghi mới được tạo trong bảng phản hồi AI của sinh viên; dữ liệu đề tài không bị sửa đổi.
- **Khi thất bại**: Trả về mã lỗi HTTP phù hợp (400/403/405), không phát sinh bản ghi rác trong cơ sở dữ liệu.

**n. Dữ liệu liên quan**

- `ai_feedbacks` (PK: `id`; FK: `student_id` -> `users.id`, `topic_id` -> `topics.id`): lưu `prompt_text`, `is_relevant` (`0` hoặc `1`) và `created_at`.
- `topics` (PK: `id`) và `users` (PK: `id`): kiểm tra tồn tại và tư cách công bố đề tài.
- Lược đồ CSDL V3 hiện **không có** bảng `ai_telemetry_logs` hay `ai_embedding_metadata`.

**o. Mối liên hệ với các chức năng khác**

- Tiếp nhận thao tác phản hồi từ giao diện gợi ý đề tài của sinh viên (`FN-G14-03`).
- Ghi nhận thông số độ trễ và token cho dịch vụ nhúng văn bản (`FN-G14-01`) và truy hồi đề tài (`FN-G14-02`) khi được đấu nối.

**p. Kỹ thuật triển khai**

Điểm cuối thu thập phản hồi cài đặt mô hình điều khiển bảo vệ đa tầng (phương thức HTTP, phiên đăng nhập theo vai trò, kiểm tra CSRF, kiểm tra phạm vi công bố đề tài và ràng buộc giá trị nhị phân `0`/`1`) trước khi chèn dữ liệu qua truy vấn tham số hóa. Bộ điều hợp telemetry kiểm tra động sự tồn tại của bảng lưu trữ trước khi thực thi và dùng kênh nhật ký JSON của PHP làm nơi lưu dự phòng không gây nghẽn.

**q. Ý nghĩa thực tiễn**

Tạo nền tảng dữ liệu định lượng để đánh giá độ hài lòng thực tế của sinh viên đối với kết quả gợi ý AI và đặt khung chuẩn đo lường chi phí API khi nhà trường vận hành dịch vụ trí tuệ nhân tạo ở quy mô lớn.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

API thu thập phản hồi đánh giá từ sinh viên hoạt động đầy đủ và lưu trữ chính xác vào cơ sở dữ liệu. Tuy nhiên chức năng vẫn còn hạn chế lớn về vòng khép kín và lưu trữ telemetry: phản hồi đã lưu chưa được sử dụng lại trong thuật toán gợi ý hiện hành; bảng lưu telemetry không có mặt trong lược đồ cơ sở dữ liệu chuẩn V3; và bộ điều hợp telemetry hiện chưa được đấu nối vào các lớp ứng dụng truy hồi hay gợi ý đang chạy ở môi trường sản phẩm.

**s. Bằng chứng mã nguồn**

- API thu thập phản hồi & kiểm soát công bố: `src/api/submit_ai_feedback.php`, `src/services/AiProductDisclosureScope.php`.
- Bộ điều hợp telemetry: `src/modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php` (kiểm tra `SHOW TABLES LIKE 'ai_telemetry_logs'` và ghi `error_log`).
- Các lớp chính chưa đấu nối telemetry/phản hồi: `src/services/StudentTopicIntelligence.php`, `src/modules/Intelligence/Application/RetrieveRelevantTopics.php`, `src/modules/Intelligence/Application/RecommendTopicsForStudent.php` (chưa đọc lại `ai_feedbacks` và chưa gọi `SqlTelemetryAdapter`).
- Lược đồ đối chứng: `database/schema_canon_v3.sql` (chỉ có `ai_feedbacks` và `ai_suggestions`; không có `ai_telemetry_logs` hay `ai_embedding_metadata`).
- Kiểm thử xác minh: `src/tests/test_ai_up_sec_h2.php`, `src/tests/test_defense_ai_status_ui.php`.

---

## Tổng kết nhóm 14: Trí tuệ nhân tạo – Academic Intelligence

- **Tổng số chức năng chính**: 5 chức năng (`FN-G14-01` đến `FN-G14-05`).
- **Tổng số chức năng con**: 16 chức năng con.
- **Thống kê theo 6 nhãn trạng thái chuẩn**:
  - `Đã triển khai và có bằng chứng hoạt động`: 1 chức năng (`FN-G14-02`).
  - `Đã triển khai nhưng còn hạn chế`: 3 chức năng (`FN-G14-01`, `FN-G14-03`, `FN-G14-05`).
  - `Đang triển khai hoặc chưa hoàn chỉnh`: 1 chức năng (`FN-G14-04`).
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: 0 chức năng.
  - `Được đề xuất nhưng chưa triển khai`: 0 chức năng.
  - `Chưa đủ bằng chứng để xác định`: 0 chức năng.

### Bảng tổng hợp chức năng nhóm 14

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai | Hạn chế / Lưu ý chính |
| :--- | :--- | :--- | :--- | :--- |
| `FN-G14-01` | Khử PII, tạo Text Embedding và lập chỉ mục kho vector Qdrant | 4 | `Đã triển khai nhưng còn hạn chế` | Sidecar E5 cục bộ và Qdrant hoạt động tốt, nhưng Gemini live lỗi HTTP 429; `batch_embedding` bị khóa chính sách; `AiService` cũ ghép khóa vào URL |
| `FN-G14-02` | Tìm kiếm ngữ nghĩa và truy hồi lai đề tài có kiểm soát phạm vi quyền | 4 | `Đã triển khai và có bằng chứng hoạt động` | Lọc quyền trước truy hồi, BM25 và hạ cấp minh bạch hoạt động tốt; `semantic_screening` đang chờ chính sách |
| `FN-G14-03` | Gợi ý đề tài, phân tích độ phù hợp năng lực và khuyến nghị ghép cặp hướng dẫn | 3 | `Đã triển khai nhưng còn hạn chế` | Gợi ý đề tài sinh viên tốt, nhưng gợi ý giảng viên bị chặn 403; `lecturer/recommendations.php` dùng nhầm cột `u.expertise as skills`; `SqlRecommendationRepository` sai cột |
| `FN-G14-04` | Phân tích sức khỏe tiến độ thực hiện và nhận diện tín hiệu rủi ro học thuật | 3 | `Đang triển khai hoặc chưa hoàn chỉnh` | Lớp ứng dụng và kiểm thử đạo đức chống chẩn đoán tâm lý chạy tốt, nhưng chưa đấu nối UI/API và chưa làm phạm vi quản lý khoa |
| `FN-G14-05` | Thu thập phản hồi người dùng đối với gợi ý AI và ghi nhận telemetry hiệu năng – chi phí | 2 | `Đã triển khai nhưng còn hạn chế` | Thu nhận `ai_feedbacks` hoạt động, nhưng `ai_telemetry_logs` vắng mặt trong lược đồ V3 và chưa đấu nối telemetry vào luồng chính |

### Sai lệch giữa tài liệu thiết kế / hợp đồng nghiệp vụ và mã nguồn hiện trạng

| Hạng mục đối chiếu | Quy định thiết kế / Hợp đồng nghiệp vụ | Hiện trạng xác minh trong mã nguồn | Mức độ ảnh hưởng |
| :--- | :--- | :--- | :--- |
| Gemini Embedding 768 chiều trực tiếp vs Hạn mức | Hệ thống sản phẩm sử dụng mô hình Gemini 768 chiều khi khả dụng để truy hồi lai. | Bằng chứng kiểm thử trực tiếp (`GEMINI_LIVE_EVIDENCE.json`) ghi nhận HTTP 429 `RESOURCE_EXHAUSTED`; luồng sản phẩm hạ cấp trung thực về `LEXICAL_BM25`, còn thử nghiệm thực tế vector chạy qua sidecar E5 384 chiều (`docker/embedding/app.py`) trên Qdrant cục bộ. | Trung bình |
| Bảo mật khóa API trong dịch vụ AI kế thừa (`AUD-SEC-12`, `AUD-PERF-02`) | Khóa API phải truyền qua tiêu đề HTTP bảo mật (`x-goog-api-key`) và giới hạn thời gian thử lại hợp lý. | `DefaultSemanticProvider` / `GeminiEmbeddingAdapter` đã dùng tiêu đề bảo mật; tuy nhiên `src/includes/AiService.php` vẫn còn hàm ghép khóa vào tham số truy vấn URL (`buildAuthenticatedUrl`) và thử lại 3 lần x 60 giây. | Cao |
| Lệch cột trong kho lưu trữ khuyến nghị và trang giảng viên | Truy vấn SQL phải tuân thủ tuyệt đối lược đồ chuẩn `schema_canon_v3.sql` (`u.skills`, `max_students_quota`). | `src/lecturer/recommendations.php` (dòng 100) chọn `u.expertise as skills` và thiếu lọc `deleted_at`/`is_deleted`; `SqlRecommendationRepository.php` tham chiếu các cột không tồn tại (`u.max_thesis_slots`, `s.name`, `topics.skill_requirements`). | Cao |
| Đấu nối chức năng phân tích sức khỏe tiến độ (`FN-G14-04`) | Cảnh báo sớm sức khỏe tiến độ phục vụ sinh viên, giảng viên và doanh nghiệp qua cổng hệ thống. | `ProjectHealthBridge.php` và `AnalyzeProjectHealth.php` chỉ mới được gọi trong kiểm thử (`test_ai04_project_health.php`), chưa có bất kỳ trang web hay API nào đấu nối; `DEAN/SECRETARY/ADMIN` bị ném `MANAGEMENT_SCOPE_NOT_IMPLEMENTED`; `SqlProjectHealthSource` (dòng 237) vẫn nối doanh nghiệp bằng `e.id = u.id OR e.email = u.email` thay vì `enterprise_memberships`. | Trung bình |
| Lưu trữ telemetry AI & tái sử dụng phản hồi | Mọi lượt gọi AI cần lưu vết chi phí/token/độ trễ và tận dụng phản hồi sinh viên để cải thiện gợi ý. | `database/schema_canon_v3.sql` không có bảng `ai_telemetry_logs` hay `ai_embedding_metadata`; `SqlTelemetryAdapter.php` chưa được đấu nối vào `StudentTopicIntelligence`, `RetrieveRelevantTopics`, `RecommendTopicsForStudent`; `ai_feedbacks` chưa được `RecommendTopicsForStudent` đọc lại. | Trung bình |
