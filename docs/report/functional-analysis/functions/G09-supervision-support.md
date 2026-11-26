# Nhóm 09: Hỗ trợ hướng dẫn sinh viên

Tài liệu này phân tích đặc tả nghiệp vụ và thực trạng triển khai của Nhóm 09 (Hỗ trợ hướng dẫn sinh viên — Supervision Support) trong hệ thống Smart-Thesis dựa trên khảo sát trực tiếp mã nguồn và lược đồ cơ sở dữ liệu chuẩn.

---

### 8.1. Sinh viên gửi yêu cầu hỗ trợ, phản hồi giảng viên và leo thang ca hỗ trợ

**a. Mã chức năng**
- Mã chính: `FN-G09-01`
- Các chức năng con:
  - `FN-G09-01.1`: Gửi yêu cầu liên hệ và trao đổi học thuật tới giảng viên hướng dẫn.
  - `FN-G09-01.2`: Xác nhận đã giải quyết yêu cầu liên hệ từ phía sinh viên.
  - `FN-G09-01.3`: Gửi đánh giá định kỳ chất lượng hướng dẫn theo năm tiêu chí.
  - `FN-G09-01.4`: Tạo ca hỗ trợ leo thang hoặc khẩn cấp gửi lên Trưởng khoa và theo dõi xử lý hoặc yêu cầu xem xét lại quyết định.

**b. Mô tả chức năng**
Chức năng cho phép sinh viên đang thực hiện đồ án học phần, khóa luận tốt nghiệp hoặc thực tập tốt nghiệp chủ động ghi nhận các yêu cầu trao đổi với cán bộ hướng dẫn (CBHD) thông qua kênh chính thức, xác nhận hoàn tất khi nhận được phản hồi thỏa đáng, đóng góp đánh giá định kỳ năm tiêu chí về công tác hướng dẫn, và khởi tạo ca hỗ trợ leo thang lên cấp Khoa khi phát sinh vướng mắc kéo dài hoặc tình huống khẩn cấp cần can thiệp độc lập.

**c. Mục đích**
- Thiết lập kênh giao tiếp chính thức, có dấu vết kiểm toán và thời hạn cam kết phản hồi (SLA — Service Level Agreement) giữa sinh viên và giảng viên hướng dẫn.
- Thu thập phản hồi định kỳ có cấu trúc nhằm phục vụ công tác điều hành chất lượng đào tạo của Khoa.
- Cung cấp cơ chế bảo vệ quyền lợi học thuật của sinh viên thông qua quy trình leo thang lên Trưởng khoa và chế độ ẩn danh thông tin cá nhân khi cần thiết.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (Student) — tạo yêu cầu liên hệ, xác nhận đã xử lý, gửi đánh giá giảng viên, tạo ca hỗ trợ leo thang và gửi đề nghị xem xét lại nếu chưa đồng thuận với kết quả giải quyết.
- **Tác nhân phụ**:
  - Giảng viên hướng dẫn (Lecturer) — tiếp nhận yêu cầu liên hệ hoặc phản hồi giải trình khi ca hỗ trợ liên quan tới quá trình hướng dẫn.
  - Trưởng khoa (Dean) — tiếp nhận và điều phối các ca hỗ trợ leo thang.

**e. Điều kiện trước**
- Sinh viên đã đăng nhập hợp lệ với vai trò sinh viên và phiên làm việc còn hiệu lực.
- Sinh viên phải có ít nhất một hồ sơ đăng ký đề tài hoặc thực tập ở một trong các trạng thái được phép thực hiện (đã phê duyệt, đang thực hiện hoặc đã hoàn tất).
- Mọi thao tác thay đổi dữ liệu phải kèm mã chống giả mạo yêu cầu liên trang (CSRF — Cross-Site Request Forgery) hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có | Biểu mẫu giao diện sinh viên | Thuộc về đúng sinh viên đang đăng nhập; trạng thái hợp lệ | Xác định đề tài hoặc đợt thực tập gắn với yêu cầu |
| Loại học phần thực hiện | Chuỗi ký tự | Có | Lựa chọn người dùng | Thuộc tập giá trị: đồ án học phần, khóa luận tốt nghiệp, thực tập doanh nghiệp | Phân tách loại công việc học thuật khi thống kê |
| Chủ đề liên hệ | Chuỗi ký tự | Có (khi gửi liên hệ) | Danh sách lựa chọn | Thuộc 5 nhóm chủ đề quy định (tiến độ, góp ý bài viết, phương pháp, lịch hẹn, khác) | Phân loại nội dung trao đổi |
| Kênh trao đổi | Chuỗi ký tự | Có (khi gửi liên hệ) | Danh sách lựa chọn | Thuộc 4 kênh chính thức (trên hệ thống, email trường, giờ tiếp SV, họp trực tuyến) | Ghi nhận phương thức liên hệ chính thức |
| Tiêu đề và nội dung trao đổi | Chuỗi ký tự | Có (khi gửi liên hệ) | Người dùng nhập | Không rỗng sau khi cắt khoảng trắng | Mô tả chi tiết vấn đề cần CBHD hỗ trợ |
| Điểm đánh giá 5 tiêu chí | Số nguyên (1–5) | Có (khi đánh giá) | Thang chọn sao trên biểu mẫu | Giá trị nguyên từ 1 đến 5 cho cả 5 tiêu chí; nhận xét bổ sung tùy chọn | Đo lường mức độ hài lòng về chất lượng hướng dẫn |
| Tùy chọn ẩn danh | Boolean | Không | Hộp kiểm giao diện | Mặc định bật ẩn danh đối với đánh giá và ca hỗ trợ | Bảo vệ danh tính sinh viên khi gửi phản ánh/đánh giá |
| Nhóm vấn đề ca hỗ trợ | Chuỗi ký tự | Có (khi tạo ca) | Danh sách lựa chọn | Thuộc 5 nhóm vấn đề (khó liên hệ, bất đồng chuyên môn, chậm phản hồi, chuyển hướng dẫn, khẩn cấp khác) | Phân loại tính chất ca leo thang |
| Lý do vượt cấp khẩn | Chuỗi ký tự | Có điều kiện | Người dùng nhập | Thuộc 4 lý do quy định; bắt buộc nếu tạo ca không gắn yêu cầu liên hệ trước đó | Đảm bảo điều kiện mở ca trực tiếp không qua bước liên hệ |
| Mô tả chi tiết, tóm tắt bằng chứng, mốc ảnh hưởng | Chuỗi ký tự | Có (mô tả) / Không | Người dùng nhập | Mô tả không rỗng; tùy chọn gắn mã yêu cầu liên hệ nguồn | Cung cấp căn cứ để Khoa xem xét xử lý |
| Lý do yêu cầu xem xét lại | Chuỗi ký tự | Có (khi khiếu nại ca) | Người dùng nhập | Áp dụng cho ca đang ở trạng thái đã giải quyết hoặc đã đóng; không rỗng | Kích hoạt trạng thái yêu cầu xem xét lại ca hỗ trợ |

**g. Quy trình nghiệp vụ**
1. Sinh viên truy cập khu vực hỗ trợ hướng dẫn; hệ thống nạp danh sách hồ sơ đăng ký hợp lệ của sinh viên cùng lịch sử yêu cầu liên hệ, đánh giá và ca hỗ trợ đã gửi.
2. Để gửi yêu cầu liên hệ (`FN-G09-01.1`), sinh viên chọn hồ sơ, loại học phần, chủ đề, kênh liên hệ, nhập tiêu đề và nội dung. Hệ thống kiểm tra quyền sở hữu hồ sơ, tính ngày cam kết phản hồi là 3 ngày làm việc tiếp theo (bỏ qua thứ Bảy và Chủ nhật) và lưu bản ghi trạng thái chờ phản hồi.
3. Khi CBHD đã trao đổi xong (`FN-G09-01.2`), sinh viên nhấn xác nhận đã giải quyết; hệ thống xác thực quyền sở hữu của sinh viên và chuyển trạng thái yêu cầu sang đã xác nhận giải quyết.
4. Để đánh giá giảng viên (`FN-G09-01.3`), sinh viên chấm điểm từ 1 đến 5 cho đủ 5 tiêu chí (khả năng liên hệ, tốc độ phản hồi, chất lượng hướng dẫn, mức độ chi tiết nhận xét, thái độ tôn trọng), chọn ẩn danh hoặc công khai và gửi; hệ thống tính điểm trung bình làm tròn 2 chữ số thập phân và lưu bản ghi. Giao diện thông báo đã lưu phản hồi vào hồ sơ điện tử, tuy nhiên thực tế phân hệ Hồ sơ học thuật điện tử không đọc loại dữ liệu này.
5. Khi cần leo thang (`FN-G09-01.4`), sinh viên chọn nhóm vấn đề, mô tả sự việc, mốc tiến độ ảnh hưởng và tóm tắt bằng chứng; nếu không liên kết với yêu cầu liên hệ đã tồn tại, hệ thống yêu cầu chọn lý do vượt cấp khẩn. Khi lưu thành công, hệ thống gán hạn xử lý 3 ngày làm việc và cập nhật yêu cầu liên hệ liên kết (nếu có) sang trạng thái đã leo thang.
6. Nếu ca hỗ trợ đã chuyển sang trạng thái đã giải quyết hoặc đã đóng mà sinh viên chưa đồng thuận, sinh viên có thể gửi lý do đề nghị xem xét lại để chuyển ca sang trạng thái khiếu nại/xem xét lại.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Mở trang hỗ trợ hướng dẫn | Hiển thị danh sách đề tài đủ điều kiện, biểu mẫu 3 luồng tác nghiệp và lịch sử bản ghi theo phiên bản |
| 2 | Sinh viên | Điền thông tin yêu cầu liên hệ và gửi | Kiểm tra token CSRF, xác thực quyền sở hữu hồ sơ, tính hạn SLA 3 ngày làm việc, lưu trạng thái chờ phản hồi và thông báo thành công |
| 3 | Sinh viên | Nhấn xác nhận đã giải quyết sau khi nhận trả lời | Kiểm tra chủ sở hữu bản ghi, cập nhật trạng thái xác nhận giải quyết từ sinh viên và lưu thời điểm xác nhận |
| 4 | Sinh viên | Chấm đủ 5 tiêu chí đánh giá và gửi phản hồi | Kiểm tra giá trị 1–5 cho cả 5 tiêu chí, tính điểm trung bình, lưu bản ghi đánh giá với cờ bảo mật danh tính |
| 5 | Sinh viên | Khởi tạo ca hỗ trợ leo thang và nhấn gửi | Kiểm tra mô tả và điều kiện lý do vượt cấp nếu không có yêu cầu liên kết, lưu ca hỗ trợ trạng thái chờ phân công |
| 6 | Sinh viên | Gửi đề nghị xem xét lại đối với ca đã xử lý | Kiểm tra trạng thái ca cho phép khiếu nại, ghi nhận lý do và chuyển trạng thái ca sang chờ xem xét lại |

**i. Luồng thay thế**
- **Leo thang trực tiếp không qua yêu cầu liên hệ**: Khi gặp tình huống khẩn cấp (nguy cơ trễ hạn bảo vệ, bất đồng nghiêm trọng hoặc yêu cầu đổi giảng viên), sinh viên bỏ qua bước liên kết yêu cầu liên hệ trước đó và cung cấp lý do vượt cấp hợp lệ theo danh mục quy định.
- **Đánh giá công khai danh tính**: Sinh viên có thể bỏ chọn chế độ ẩn danh khi gửi đánh giá định kỳ hoặc ca hỗ trợ để giảng viên/Khoa nắm rõ người gửi.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Token CSRF không hợp lệ: hệ thống từ chối xử lý và trả thông báo phiên biểu mẫu hết hạn hoặc không hợp lệ.
  - Sinh viên chưa có hồ sơ đăng ký hoặc thực tập ở trạng thái cho phép: từ chối thao tác tạo yêu cầu, đánh giá hoặc ca hỗ trợ.
  - Thiếu tiêu đề/nội dung liên hệ, thiếu điểm 1–5 ở một trong 5 tiêu chí đánh giá, hoặc thiếu mô tả ca hỗ trợ: trả lỗi xác thực dữ liệu đầu vào.
  - Mở ca hỗ trợ không gắn yêu cầu liên hệ nhưng bỏ trống lý do vượt cấp khẩn: từ chối tạo ca do vi phạm quy tắc vượt cấp.
  - Xác nhận giải quyết yêu cầu liên hệ của sinh viên khác: từ chối do không khớp chủ sở hữu.
  - Gửi yêu cầu xem xét lại khi ca chưa ở trạng thái đã giải quyết hoặc đã đóng: từ chối chuyển trạng thái.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Khi liên kết một yêu cầu liên hệ có sẵn vào ca hỗ trợ mới hoặc khi sinh viên gửi yêu cầu xem xét lại ca hỗ trợ, tầng lưu trữ chưa kiểm tra chủ sở hữu sinh viên của mã bản ghi được truyền lên từ biểu mẫu (tiềm ẩn rủi ro tham chiếu đối tượng trực tiếp không an toàn — IDOR nếu chỉnh sửa tham số).
  - Việc sinh số phiên bản mới chưa dùng giao dịch cơ sở dữ liệu kết hợp khóa hàng nên có thể phát sinh xung đột số phiên bản nếu sinh viên gửi đồng thời hai yêu cầu trong cùng thời điểm.

**k. Quy tắc nghiệp vụ**
- `BR-G09-01`: Mọi yêu cầu liên hệ và ca hỗ trợ mặc định áp dụng thời hạn cam kết xử lý là 3 ngày làm việc, tự động bỏ qua thứ Bảy và Chủ nhật khi tính mốc quá hạn.
- `BR-G09-02`: Đánh giá chất lượng hướng dẫn bắt buộc chấm đủ 5 tiêu chí thang điểm nguyên 1–5; điểm trung bình là trung bình cộng làm tròn 2 chữ số thập phân.
- `BR-G09-03`: Ca hỗ trợ chỉ được phép bỏ qua bước liên hệ trước đó khi có lý do vượt cấp hợp lệ thuộc danh mục quy định.
- `BR-G09-04`: Đánh giá và ca hỗ trợ lưu kèm tùy chọn ẩn danh danh tính người gửi; tên và mã sinh viên bị che giấu trên lớp trình bày đối với người xem không có thẩm quyền giải quyết nếu cờ ẩn danh đang bật.
- *Nhận xét sự không nhất quán trong mã nguồn*: Cơ chế lưu trữ không có tầng dịch vụ ứng dụng hay giao diện cổng miền, lưu trực tiếp dữ liệu giao tiếp hỗ trợ vào bảng vốn thiết kế cho hồ sơ đánh giá học vụ dùng chung, đồng thời cập nhật ghi đè nội dung bản ghi khi chuyển trạng thái thay vì giữ nguyên lịch sử bất biến. Ngoài ra, thông báo giao diện khẳng định đánh giá được ghi nhận vào Hồ sơ học thuật điện tử là không đúng với thực tế vì phân hệ Hồ sơ điện tử không đọc loại bản ghi này.

**l. Dữ liệu đầu ra**
- Bản ghi yêu cầu liên hệ, đánh giá giảng viên hoặc ca hỗ trợ kèm mã định danh, số phiên bản, giá trị băm SHA-256 của nội dung, mốc hạn SLA và trạng thái hiện hành.
- Giao diện hiển thị danh sách yêu cầu liên hệ kèm trạng thái quá hạn, lịch sử đánh giá và tiến độ ca hỗ trợ cho sinh viên.

**m. Điều kiện sau**
- **Khi thành công**: Dữ liệu phản ánh trạng thái mới trong cơ sở dữ liệu; nếu leo thang từ yêu cầu liên hệ có sẵn thì yêu cầu nguồn chuyển sang trạng thái đã leo thang; giao diện hiển thị thông báo kết quả theo hành động.
- **Khi thất bại**: Không tạo bản ghi mới hoặc không cập nhật trạng thái; thông báo lỗi cụ thể được hiển thị trong phiên làm việc hiện tại.

**n. Dữ liệu liên quan**
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`, `created_by` -> `users.id`): Lưu tất cả 3 loại dữ liệu hỗ trợ hướng dẫn phân biệt qua trường loại bản ghi (`SUP_CONTACT_REQUEST`, `SUP_FEEDBACK`, `SUP_SUPPORT_CASE`), trạng thái nghiệp vụ, số phiên bản (`version`) và nội dung cấu trúc JSON kèm chuỗi băm (`content_hash`).
- Bảng `registrations` (PK: `id`; FK: `student_id` -> `users.id`, `lecturer_id` -> `users.id`, `topic_id` -> `topics.id`): Xác định hồ sơ khóa luận/đồ án hợp lệ của sinh viên.
- Bảng `enterprise_internships` (PK: `id`; FK: `student_id` -> `users.id`, `registration_id` -> `registrations.id`, `topic_id` -> `topics.id`): Tra cứu ngữ cảnh thực tập doanh nghiệp tương ứng của sinh viên.
- Bảng `topics` (PK: `id`) và `users` (PK: `id`): Truy xuất tiêu đề đề tài và thông tin sinh viên, giảng viên.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc Nhóm 04 (Đăng ký đề tài) để có hồ sơ đăng ký hoặc thực tập ở trạng thái cho phép.
- Cung cấp đầu vào trực tiếp cho `FN-G09-02` (Giảng viên phản hồi và giải trình) và `FN-G09-03` (Trưởng khoa điều phối và ra quyết định ca hỗ trợ).
- Dùng chung bảng lưu trữ vật lý với Nhóm 11 (Đánh giá học vụ) dù khác biệt về bản chất nghiệp vụ.

**p. Kỹ thuật triển khai**
- Phân hệ được xây dựng ở mức tối giản gồm tầng chính sách miền, lớp cầu nối trình bày và lớp truy xuất cơ sở dữ liệu SQL dùng hàm truy vấn toàn cục thay vì tuân theo chuẩn kiến trúc phân tầng đầy đủ của hệ thống.
- Dữ liệu nghiệp vụ chi tiết được tuần tự hóa thành JSON, tạo giá trị băm SHA-256 kiểm tra toàn vẹn và gán thời hạn ngày làm việc theo lịch tuần.
- Bảo vệ tầng web bằng xác thực phiên vai trò sinh viên, kiểm tra token CSRF trên biểu mẫu POST và định dạng thoát ký tự HTML chống XSS khi hiển thị.

**q. Ý nghĩa thực tiễn**
- Chuẩn hóa kênh tương tác và khiếu nại học thuật giữa sinh viên với CBHD và Ban chủ nhiệm Khoa thay vì trao đổi rời rạc ngoài hệ thống, giúp Khoa phát hiện sớm sinh viên bị gián đoạn hướng dẫn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Cổng sinh viên hoạt động đầy đủ cho cả 4 luồng gửi yêu cầu, xác nhận, đánh giá và tạo ca hỗ trợ; tuy nhiên phân hệ thiếu hoàn toàn tầng Ứng dụng và giao diện cổng Miền, dùng chung bảng đánh giá học vụ với cơ chế cập nhật ghi đè thay vì bất biến, thiếu kiểm tra quyền sở hữu khi gắn mã yêu cầu liên hệ lúc leo thang hoặc khi gửi đề nghị xem xét lại ca, và thông báo lưu vào Hồ sơ học thuật điện tử không phản ánh đúng khả năng đọc dữ liệu thực tế.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint: `src/student/supervision-support.php` (L1–L831; kiểm tra `checkRole('student')`, `verifyCsrfToken()`, xử lý các action `submit_feedback`, `create_contact`, `confirm_contact`, `create_case`, `appeal_case`; thông báo flash tham chiếu e-Profile tại L47).
- Lớp cầu nối & Miền & Hạ tầng:
  - `src/modules/SupervisionSupport/Presentation/SupervisionSupportBridge.php` (L1–L52; phương thức `repository()` truyền tham số PDO vào `new SqlSupervisionSupportRepository(...)` nhưng lớp này không khai báo hàm khởi tạo `__construct()`).
  - `src/modules/SupervisionSupport/Domain/SupervisionSupportPolicy.php` (L1–L140; hằng số `POLICY_VERSION = 'SUPERVISION_SUPPORT_V1'`, `KIND_CONTACT_REQUEST = 'SUP_CONTACT_REQUEST'`, `KIND_FEEDBACK = 'SUP_FEEDBACK'`, `KIND_SUPPORT_CASE = 'SUP_SUPPORT_CASE'`, `DEFAULT_SLA_BUSINESS_DAYS = 3`, `WORK_TYPES`, `FEEDBACK_CRITERIA`, `CONTACT_TOPICS`, `CONTACT_CHANNELS`, `ISSUE_CATEGORIES`, `URGENT_BYPASS_REASONS`, `addBusinessDays()`).
  - `src/modules/SupervisionSupport/Infrastructure/SqlSupervisionSupportRepository.php` (L1–L879; các phương thức `appendRecord()` L95–L116 không có giao dịch `FOR UPDATE`, `createContactRequest()` L133, `confirmContactRequestResolved()` L240, `submitSupervisorFeedback()` L262, `createSupportCase()` L325 với lỗ hổng thiếu kiểm tra `student_id` khi nâng cấp `$linkedContactRequestId` tại L400–L403, `requestCaseAppeal()` L574 thiếu kiểm tra quyền sở hữu sinh viên trên `$caseRecordId`).
- Kiểm chứng không kết nối Hồ sơ điện tử: không có tham chiếu `SUP_FEEDBACK` hoặc `academic_assessment_records` trong `src/modules/Profile/` hay `src/student/e-profile.php`.
- Kiểm thử liên quan: `src/tests/test_supervision_support_flow.php` (L1–L185; kiểm thử tích hợp trực tiếp ở tầng repository với 5 tiêu chí phản hồi, SLA 3 ngày làm việc, tạo/xác nhận yêu cầu liên hệ và tạo/khiếu nại ca hỗ trợ; không thuộc bộ `MANDATORY_CORE` của `src/tests/run_all.php`).

---

### 8.2. Giảng viên tiếp nhận, phản hồi và giải trình trong quá trình hướng dẫn

**a. Mã chức năng**
- Mã chính: `FN-G09-02`
- Các chức năng con:
  - `FN-G09-02.1`: Theo dõi danh sách yêu cầu liên hệ của sinh viên được phân công và cảnh báo quá hạn SLA.
  - `FN-G09-02.2`: Phản hồi yêu cầu liên hệ của sinh viên kèm ghi chú kênh trao đổi.
  - `FN-G09-02.3`: Tiếp nhận yêu cầu từ Trưởng khoa và gửi bản giải trình đối với ca hỗ trợ leo thang liên quan đến mình.

**b. Mô tả chức năng**
Chức năng cung cấp giao diện làm việc cho giảng viên hướng dẫn nhằm tra cứu các yêu cầu trao đổi học thuật từ sinh viên mình phụ trách, gửi phản hồi chính thức trên hệ thống, đồng thời theo dõi các ca hỗ trợ leo thang liên quan đến quá trình hướng dẫn và cung cấp giải trình chuyên môn theo điều phối của Trưởng khoa.

**c. Mục đích**
- Hỗ trợ giảng viên quản lý tập trung các yêu cầu trao đổi học thuật của sinh viên hướng dẫn theo mốc thời hạn phản hồi SLA.
- Đảm bảo tính minh bạch hai chiều bằng cách cho phép giảng viên trình bày thông tin giải trình chính thức khi có ca hỗ trợ leo thang.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Giảng viên (Lecturer) — xem danh sách yêu cầu liên hệ, gửi trả lời cho sinh viên và gửi bản giải trình cho ca hỗ trợ được Khoa yêu cầu.
- **Tác nhân phụ**:
  - Sinh viên (Student) — người khởi tạo yêu cầu liên hệ hoặc ca hỗ trợ.
  - Trưởng khoa (Dean) — người phân công xử lý ca hỗ trợ và kích hoạt yêu cầu giảng viên giải trình.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò giảng viên.
- Có ít nhất một yêu cầu liên hệ gắn với sinh viên thuộc quyền hướng dẫn hoặc một ca hỗ trợ mà giảng viên là chủ thể được phản ánh và đang ở trạng thái được yêu cầu giải trình.
- Mọi thao tác gửi biểu mẫu POST phải hợp lệ token CSRF.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã bản ghi yêu cầu hoặc ca hỗ trợ | Số nguyên | Có | Trường ẩn trên biểu mẫu | Lớn hơn 0; tồn tại trong cơ sở dữ liệu với loại bản ghi tương ứng | Xác định đúng yêu cầu liên hệ hoặc ca hỗ trợ cần xử lý |
| Nội dung phản hồi yêu cầu liên hệ | Chuỗi ký tự | Có (khi trả lời) | Giảng viên nhập | Không rỗng sau khi cắt khoảng trắng | Nội dung giải đáp học thuật gửi tới sinh viên |
| Ghi chú kênh trao đổi thực tế | Chuỗi ký tự | Không | Giảng viên nhập | Mặc định giá trị trực tiếp trên hệ thống nếu bỏ trống | Lưu dấu vết kênh giảng viên đã phản hồi |
| Nội dung giải trình ca hỗ trợ | Chuỗi ký tự | Có (khi giải trình) | Giảng viên nhập | Không rỗng; chỉ giảng viên là chủ thể ca mới được gửi | Thông tin giải trình phục vụ Trưởng khoa đánh giá ca hỗ trợ |
| Bằng chứng kênh trao đổi | Chuỗi ký tự | Không | Giảng viên nhập | Tùy chọn mô tả minh chứng liên hệ trước đó | Căn cứ bổ sung cho bản giải trình |

**g. Quy trình nghiệp vụ**
1. Giảng viên truy cập mục yêu cầu hỗ trợ; hệ thống truy vấn các yêu cầu liên hệ và ca hỗ trợ liên quan tới những hồ sơ mà giảng viên là người hướng dẫn, tính toán trạng thái quá hạn 3 ngày làm việc và ẩn danh tính sinh viên trên các ca bật chế độ bảo mật.
2. Khi giảng viên gửi phản hồi yêu cầu liên hệ (`FN-G09-02.2`), điểm tiếp nhận web kiểm tra mã CSRF rồi gọi kho lưu trữ với đủ 4 tham số (bao gồm vai trò giảng viên), kiểm tra quyền CBHD sở hữu đăng ký (chống IDOR), xác thực nội dung không rỗng và cập nhật trạng thái yêu cầu sang đã phản hồi.
3. Khi giảng viên gửi bản giải trình cho ca hỗ trợ (`FN-G09-02.3`), điểm tiếp nhận web kiểm tra CSRF rồi gọi đúng phương thức nộp giải trình trên kho lưu trữ để xác minh ca đang chờ giải trình hoặc đang xem xét, đúng giảng viên hướng dẫn bị phản ánh, lưu nội dung giải trình và chuyển trạng thái ca sang chờ Trưởng khoa kết luận.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Giảng viên | Truy cập trang yêu cầu hỗ trợ hướng dẫn | Tải và hiển thị danh sách yêu cầu liên hệ, bộ đếm quá hạn SLA và danh sách ca hỗ trợ cần giải trình |
| 2 | Giảng viên | Nhập phản hồi cho yêu cầu liên hệ và nhấn gửi | Kiểm tra CSRF, xác thực quyền CBHD sở hữu đăng ký, lưu phản hồi vào bản ghi yêu cầu và chuyển trạng thái sang đã phản hồi |
| 3 | Giảng viên | Nhập nội dung giải trình ca hỗ trợ và nhấn gửi | Kiểm tra CSRF, xác thực chủ thể ca và trạng thái hợp lệ, ghi giải trình vào ca hỗ trợ và chuyển trạng thái sang chờ kết luận |

**i. Luồng thay thế**
- Không có nhánh API JSON riêng; cả thao tác phản hồi lẫn gửi giải trình đều thực hiện qua biểu mẫu POST đồng bộ từ cổng giảng viên xuống cầu nối và kho lưu trữ SQL (đã kiểm chứng trên CSDL container ở mức kho lưu trữ và chữ ký lớp trình bày).

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn & kiểm thử P2*:
  - Từ chối ngay ở mã HTTP 403 nếu thiếu hoặc sai mã bảo vệ CSRF.
  - Từ chối thao tác ở tầng lưu trữ nếu nội dung trả lời/giải trình rỗng, bản ghi không tồn tại, ca hỗ trợ chưa ở trạng thái cho phép giải trình, giảng viên khác không phải CBHD sở hữu đăng ký phản hồi trái phép (chống IDOR), hoặc người gửi giải trình không phải là giảng viên hướng dẫn của ca đó.

**k. Quy tắc nghiệp vụ**
- `BR-G09-05`: Thông tin sinh viên trên ca hỗ trợ leo thang có bật cờ bảo mật danh tính phải được ẩn tên và mã số sinh viên khi hiển thị cho giảng viên để hạn chế định kiến trong quá trình giải trình.
- `BR-G09-06`: Chỉ giảng viên hướng dẫn sở hữu đăng ký hoặc giảng viên bị phản ánh trong ca hỗ trợ đang ở trạng thái hợp lệ mới được phép phản hồi hoặc nộp bản giải trình.
- *Nhận xét kiến trúc còn tồn đọng*: Chữ ký hàm giữa giao diện web giảng viên và kho lưu trữ đã được đồng bộ (P2), nhưng phân hệ vẫn chưa tách tầng Application Use Case làm lớp hợp đồng chuẩn hóa và vẫn chia sẻ chung bảng đánh giá học thuật với cơ chế tăng `MAX(version) + 1`.

**l. Dữ liệu đầu ra**
- Danh sách yêu cầu liên hệ và ca hỗ trợ liên quan tới giảng viên (che danh tính sinh viên đối với ca bảo mật).
- Trạng thái yêu cầu liên hệ chuyển sang đã phản hồi hoặc ca hỗ trợ chuyển sang trạng thái chờ kết luận sau khi ghi thành công.

**m. Điều kiện sau**
- **Khi thành công**: Thông tin phản hồi hoặc giải trình được ghi vào trường JSON của bản ghi tương ứng kèm mã băm nội dung mới và trạng thái cập nhật.
- **Khi thất bại**: Ngoại lệ nghiệp vụ/IDOR/CSRF được bắt gọn, hiển thị thông báo lỗi an toàn trên giao diện và không làm thay đổi dữ liệu trong CSDL.

**n. Dữ liệu liên quan**
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`, `created_by` -> `users.id`): Lưu bản ghi yêu cầu liên hệ và ca hỗ trợ cùng trường nội dung JSON chứa cấu trúc phản hồi giảng viên và giải trình.
- Bảng `registrations` (PK: `id`; FK: `lecturer_id` -> `users.id`, `student_id` -> `users.id`): Dùng để lọc yêu cầu liên hệ và ca hỗ trợ thuộc phạm vi hướng dẫn của giảng viên.
- Bảng `topics` (PK: `id`) và `users` (PK: `id`): Hiển thị tên đề tài và thông tin nhân sự liên quan.

**o. Mối liên hệ với các chức năng khác**
- Nhận yêu cầu đầu vào từ `FN-G09-01` (Sinh viên gửi yêu cầu và ca hỗ trợ).
- Chuyển tiếp kết quả giải trình cho `FN-G09-03` (Trưởng khoa xem xét và ra quyết định xử lý ca hỗ trợ).

**p. Kỹ thuật triển khai**
- Cổng giảng viên gọi qua lớp cầu nối xuống kho lưu trữ SQL (đã bổ sung `__construct(?PDO $pdo = null)` tương thích cầu nối và khớp chữ ký gọi hàm).
- Dữ liệu hiển thị che danh tính sinh viên ở tầng ánh xạ dữ liệu trước khi đưa ra mẫu HTML thoát ký tự chống XSS.

**q. Ý nghĩa thực tiễn**
- Sau khi đồng bộ chữ ký hàm ở lớp trình bày và bổ sung kiểm tra chống IDOR, chức năng giúp giảng viên phản hồi kịp thời và tham gia đối chất minh bạch trong quy trình giải quyết ca hỗ trợ; còn cần chuẩn hóa thêm tầng Application Use Case và tách bảng lưu trữ riêng.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Cổng đọc và ghi cho cả hai thao tác phản hồi yêu cầu liên hệ và gửi giải trình học vụ của giảng viên đã khớp chữ ký kho lưu trữ, bổ sung lớp kiểm tra quyền sở hữu CBHD (chống IDOR) ở tầng lưu trữ, được bảo vệ bằng CSRF tập trung và đã có bằng chứng kiểm thử chạy thành công trên môi trường container đối với luồng kho lưu trữ/nghiệp vụ. Hạn chế còn lại thuộc về thiết kế phân tầng (lớp cầu nối vẫn gọi trực tiếp kho lưu trữ do phân hệ chưa có tầng Application/Use Case và `supervision` chia sẻ chung bảng đánh giá học thuật với cơ chế tăng `MAX(version) + 1` thay vì khóa dòng và tách bảng riêng).

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint: `src/lecturer/support-requests.php` (L1–L648; L20–L23 kiểm tra `CsrfManager::validateToken()`; L30 gọi đúng 4 tham số `$repo->replyToContactRequest($recordId, $lecturerId, 'lecturer', $replyMessage)`; L36 gọi đúng `$repo->submitLecturerExplanation($caseRecordId, $lecturerId, $explanation, $evidenceNote)`).
- Cầu nối & Miền & Hạ tầng:
  - `src/modules/SupervisionSupport/Presentation/SupervisionSupportBridge.php` (L1–L52).
  - `src/modules/SupervisionSupport/Domain/SupervisionSupportPolicy.php` (L1–L140).
  - `src/modules/SupervisionSupport/Infrastructure/SqlSupervisionSupportRepository.php` (`__construct(?PDO $pdo = null)` tương thích cầu nối; `replyToContactRequest()` có kiểm tra quyền CBHD sở hữu đăng ký chống IDOR; `submitLecturerExplanation()` L484–L520; `listContactRequestsForLecturer()` và `listSupportCasesForLecturer()`).
- Kiểm thử liên quan: `src/tests/test_supervision_support_flow.php` (16/16 PASS trong container), `src/tests/test_p0_p1_p2_remediation.php` (`P2-SUPPORT-01` & `P2-SUPPORT-DB` PASS: xác nhận khớp chữ ký web và chặn phản hồi chéo giảng viên trong CSDL).

---

### 8.3. Trưởng khoa điều phối và xử lý các ca hỗ trợ leo thang hoặc đặc biệt

**a. Mã chức năng**
- Mã chính: `FN-G09-03`
- Các chức năng con:
  - `FN-G09-03.1`: Giám sát số liệu tổng hợp yêu cầu liên hệ quá hạn, ca hỗ trợ mở và mức hài lòng giảng viên trên bảng điều khiển Khoa.
  - `FN-G09-03.2`: Phân công cán bộ xử lý ca hỗ trợ leo thang kèm cơ chế chặn xung đột lợi ích.
  - `FN-G09-03.3`: Ban hành quyết định giải quyết chính thức cho ca hỗ trợ và cung cấp hướng dẫn cho sinh viên.

**b. Mô tả chức năng**
Chức năng trao quyền cho Trưởng khoa hoặc người điều hành khoa giám sát toàn cảnh công tác hỗ trợ hướng dẫn trong Khoa, thực hiện phân công nhân sự xác minh độc lập các ca hỗ trợ leo thang (đồng thời ngăn chặn việc phân công giảng viên bị phản ánh tự xử lý chính ca của mình), và ban hành quyết định giải quyết cuối cùng kèm hướng dẫn hành động cho sinh viên.

**c. Mục đích**
- Bảo đảm tính khách quan, độc lập thông qua kiểm soát xung đột lợi ích (COI — Conflict of Interest) khi xử lý các ca bất đồng hoặc khiếu nại trong hướng dẫn.
- Cung cấp số liệu giám sát sớm cho lãnh đạo Khoa về các trường hợp gián đoạn hướng dẫn hoặc quá hạn phản hồi SLA.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Trưởng khoa (Dean) — xem tổng quan điều hành, phân công cán bộ xử lý ca và ban hành kết luận giải quyết chính thức.
- **Tác nhân phụ**:
  - Sinh viên (Student) — người tạo ca hỗ trợ và nhận kết quả xử lý.
  - Giảng viên (Lecturer) — người bị phản ánh (cung cấp giải trình) hoặc cán bộ độc lập được phân công điều phối ca.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò Trưởng khoa (riêng trang điều phối ca hỗ trợ mở cho Trưởng khoa và các vai trò quản lý học vụ được cấu hình kiểm tra quyền tại cổng Khoa).
- Tồn tại ca hỗ trợ leo thang trong hệ thống để phân công hoặc ra quyết định.
- Mọi thao tác POST phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã ca hỗ trợ | Số nguyên | Có | Trường ẩn trên biểu mẫu | Lớn hơn 0; tồn tại bản ghi loại ca hỗ trợ | Xác định ca hỗ trợ cần phân công hoặc kết luận |
| Mã cán bộ được phân công xử lý | Số nguyên | Có (khi phân công) | Danh sách nhân sự Khoa | Thuộc giảng viên/lãnh đạo hợp lệ; không trùng với giảng viên bị phản ánh (chặn COI) | Chỉ định người xác minh độc lập cho ca hỗ trợ |
| Tùy chọn yêu cầu giảng viên giải trình | Boolean | Không | Tùy chọn phân công | Mặc định bật ở tầng lưu trữ nếu phân công độc lập | Quy định ca chuyển sang chờ giải trình hay xử lý ngay |
| Ghi chú phân công | Chuỗi ký tự | Không | Người điều phối nhập | Chuỗi văn bản tự do | Ghi nhận chỉ đạo khi giao việc xử lý ca |
| Loại hành động xử lý | Chuỗi ký tự | Có (khi kết luận) | Danh sách lựa chọn | Thuộc các mức biện pháp xử lý của Khoa | Phân loại hình thức can thiệp (nhắc nhở, đổi hướng dẫn, giải trình...) |
| Tóm tắt quyết định xử lý | Chuỗi ký tự | Có (khi kết luận) | Trưởng khoa nhập | Không rỗng sau khi cắt khoảng trắng | Nội dung kết luận chính thức của Khoa |
| Hướng dẫn dành cho sinh viên | Chuỗi ký tự | Không | Trưởng khoa nhập | Chuỗi văn bản định hướng bước tiếp theo | Thông báo hướng xử lý tiếp theo cho sinh viên |

**g. Quy trình nghiệp vụ**
1. Tại bảng điều khiển Khoa (`FN-G09-03.1`), Trưởng khoa xem thống kê tổng số yêu cầu liên hệ, số yêu cầu quá hạn SLA, số ca hỗ trợ đang mở/khiếu nại và điểm hài lòng trung bình từ đánh giá sinh viên.
2. Tại trang điều phối ca hỗ trợ (`FN-G09-03.2`), hệ thống hiển thị danh sách ca hỗ trợ cùng bộ đếm theo trạng thái và danh sách nhân sự có thể phân công. Khi Trưởng khoa chọn cán bộ xử lý và gửi biểu mẫu, tầng lưu trữ kiểm tra quy tắc chặn xung đột lợi ích: không cho phép phân công chính giảng viên hướng dẫn đang bị phản ánh trong ca đó làm người xử lý; nếu hợp lệ thì lưu mã người xử lý, lịch sử phân công và chuyển trạng thái sang chờ giải trình hoặc đang xem xét.
3. Khi Trưởng khoa ban hành quyết định xử lý (`FN-G09-03.3`), tầng lưu trữ yêu cầu ca không bị khóa kết thúc, lưu tóm tắt quyết định, loại biện pháp hành động, hướng dẫn cho sinh viên, thời điểm kết luận và chuyển trạng thái sang đã giải quyết.
4. Sau đợt khắc phục P2, điểm tiếp nhận web của Trưởng khoa đã gọi đúng tên phương thức và đúng thứ tự tham số cho cả thao tác phân công cán bộ thụ lý (`assignSupportCaseHandler`) lẫn ban hành kết luận giải quyết (`resolveSupportCase`).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Trưởng khoa | Mở bảng điều khiển Khoa hoặc trang quản lý ca hỗ trợ | Hiển thị khối thống kê hỗ trợ hướng dẫn, danh sách ca leo thang theo mức độ ưu tiên và danh sách nhân sự phân công |
| 2 | Trưởng khoa | Chọn cán bộ xử lý ca hỗ trợ và nhấn phân công | Kiểm tra CSRF và quy tắc chống xung đột lợi ích (COI), lưu người phụ trách theo đúng thứ tự tham số và chuyển trạng thái sang chờ giải trình/đang xem xét |
| 3 | Trưởng khoa | Chọn biện pháp xử lý, nhập kết luận và gửi quyết định | Kiểm tra CSRF, ghi nhận quyết định giải quyết chính thức, cập nhật trạng thái đã giải quyết và hiển thị cho sinh viên |

**i. Luồng thay thế**
- Trường hợp Trưởng khoa tự nhận hoặc chỉ định một giảng viên khác không liên quan đề tài tham gia xử lý mà không cần chờ bước giải trình bổ sung (cờ yêu cầu giải trình tắt), hệ thống chuyển thẳng sang trạng thái đang xem xét thay vì chờ giải trình.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Từ chối ngay ở mã HTTP 403 khi thiếu hoặc sai mã bảo vệ CSRF trên các biểu mẫu phân công và kết luận của Trưởng khoa.
  - Ở tầng lưu trữ: từ chối phân công nếu mã cán bộ được giao trùng với giảng viên bị phản ánh trong ca (lỗi vi phạm xung đột lợi ích `COI_VIOLATION`).
  - Ở tầng lưu trữ: từ chối ra quyết định nếu tóm tắt quyết định rỗng hoặc ca không tồn tại.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Chưa có quy trình tự động khóa thời gian chuyển bước hay cơ chế thông báo đẩy (email/in-app notification) khi ca quá hạn SLA hoặc khi Trưởng khoa vừa phân công cán bộ xử lý.

**k. Quy tắc nghiệp vụ**
- `BR-G09-07`: Cán bộ được phân công xử lý ca hỗ trợ tuyệt đối không được trùng với giảng viên hướng dẫn đang bị phản ánh trong ca đó nhằm bảo đảm nguyên tắc không xung đột lợi ích (COI).
- `BR-G09-08`: Mọi quyết định giải quyết ca hỗ trợ bắt buộc phải có nội dung tóm tắt quyết định chính thức và phân loại hành động xử lý.
- *Nhận xét kiến trúc còn tồn đọng*: Chữ ký hàm giữa cổng Trưởng khoa và kho lưu trữ đã được đồng bộ (P2), nhưng phân hệ vẫn thiếu tầng Application Use Case và chưa có bộ kiểm thử trình duyệt (E2E HTTP) cho cổng web của Trưởng khoa.

**l. Dữ liệu đầu ra**
- Khối thống kê điều hành gồm số yêu cầu đang chờ, số yêu cầu quá hạn SLA, số ca đang mở, ca quá hạn, ca khiếu nại và điểm đánh giá trung bình 5 tiêu chí.
- Trạng thái mới của ca hỗ trợ kèm thông tin người xử lý, mốc giải quyết và kết luận chính thức.

**m. Điều kiện sau**
- **Khi thành công**: Ca hỗ trợ lưu thông tin người được phân công hoặc kết luận giải quyết kèm dấu thời gian và mã băm cập nhật.
- **Khi thất bại**: Các ngoại lệ phân quyền, CSRF hoặc xung đột lợi ích bị từ chối và hiển thị thông báo lỗi trên giao diện mà không ghi đè trạng thái ca.

**n. Dữ liệu liên quan**
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`, `created_by` -> `users.id`): Lưu toàn bộ ca hỗ trợ, thông tin phân công, giải trình và quyết định xử lý trong trường JSON nội dung.
- Bảng `registrations` (PK: `id`; FK: `student_id`, `lecturer_id`, `topic_id`) và `users` (PK: `id`): Truy xuất thông tin sinh viên, giảng viên bị phản ánh và danh sách nhân sự có thể phân công.

**o. Mối liên hệ với các chức năng khác**
- Tiếp nhận ca hỗ trợ leo thang từ `FN-G09-01` và phản hồi giải trình từ `FN-G09-02`.
- Kết quả phân tích tổng hợp được hiển thị trực tiếp như một thành phần giám sát trên bảng điều khiển điều hành của Trưởng khoa (Nhóm 15 — DDSS / Nhóm 18 — Báo cáo).

**p. Kỹ thuật triển khai**
- Chức năng sử dụng lớp cầu nối gọi kho lưu trữ SQL (đã bổ sung `__construct(?PDO $pdo = null)`), áp dụng cơ chế lưu JSON theo loại bản ghi và khóa kiểm tra xung đột lợi ích ở lớp chính sách miền.
- Bảng điều khiển Khoa nhúng khối tổng hợp số liệu theo mô hình đọc trực tiếp từ lớp cầu nối mà không đi qua giao dịch cô lập của hệ hỗ trợ ra quyết định DDSS.

**q. Ý nghĩa thực tiễn**
- Sau khi đồng bộ chữ ký gọi hàm giữa lớp trình bày và lớp lưu trữ, chức năng giúp Khoa thực thi quy trình xử lý sự cố hướng dẫn khách quan, có kiểm soát COI và có bằng chứng giải trình lưu vết.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Cả hai thao tác điều phối trọng yếu của Trưởng khoa (phân công cán bộ thụ lý độc lập có kiểm soát xung đột lợi ích COI và ban hành quyết định xử lý ca hỗ trợ) đều đã được sửa đúng tên phương thức và thứ tự tham số khớp với tầng lưu trữ, đồng thời vượt qua kiểm thử tích hợp trên CSDL container. Hạn chế còn lại: giao diện Trưởng khoa vẫn gọi trực tiếp kho lưu trữ thay vì qua các Application Use Case chuyên biệt và chưa có kiểm thử tự động gửi biểu mẫu HTTP qua trình duyệt.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/dean/support-cases.php` (đã sửa L30 gọi `$repo->assignSupportCaseHandler($caseRecordId, $deanId, $handlerId)` và L36 gọi `$repo->resolveSupportCase($caseRecordId, $deanId, $decisionSummary, $actionTaken, ...)`).
  - `src/dean/dashboard.php` (gọi `SupervisionSupportBridge::managementDashboard()` để hiển thị widget tổng hợp hỗ trợ hướng dẫn).
- Cầu nối & Miền & Hạ tầng:
  - `src/modules/SupervisionSupport/Presentation/SupervisionSupportBridge.php` (L1–L52).
  - `src/modules/SupervisionSupport/Domain/SupervisionSupportPolicy.php` (`assertNoConflictOfInterest()`, `CASE_STATUS_LABELS`).
  - `src/modules/SupervisionSupport/Infrastructure/SqlSupervisionSupportRepository.php` (`assignSupportCaseHandler()`, `resolveSupportCase()`, `getManagementDashboardData()`).
- Kiểm thử liên quan: `src/tests/test_supervision_support_flow.php` (16/16 PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P2-SUPPORT-01`, `P2-SUPPORT-DB` PASS).

---

## Tổng kết Nhóm 09

### Bảng tổng hợp chức năng

| Mã chức năng | Tên chức năng | Số chức năng con | Tác nhân chính | Trạng thái triển khai |
| :--- | :--- | :---: | :--- | :--- |
| `FN-G09-01` | Sinh viên gửi yêu cầu hỗ trợ, phản hồi giảng viên và leo thang ca hỗ trợ | 4 | Sinh viên | Đã triển khai nhưng còn hạn chế |
| `FN-G09-02` | Giảng viên tiếp nhận, phản hồi và giải trình trong quá trình hướng dẫn | 3 | Giảng viên | Đã triển khai nhưng còn hạn chế |
| `FN-G09-03` | Trưởng khoa điều phối và xử lý các ca hỗ trợ leo thang hoặc đặc biệt | 3 | Trưởng khoa | Đã triển khai nhưng còn hạn chế |

- **Tổng số chức năng chính**: 3
- **Tổng số chức năng con**: 10

### Phân bố theo 6 mức trạng thái chuẩn

| Mức trạng thái | Số lượng | Các chức năng |
| :--- | :---: | :--- |
| `Đã triển khai và có bằng chứng hoạt động` | 0 | — |
| `Đã triển khai nhưng còn hạn chế` | 3 | `FN-G09-01`, `FN-G09-02`, `FN-G09-03` |
| `Đang triển khai hoặc chưa hoàn chỉnh` | 0 | — |
| `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm` | 0 | — |
| `Được đề xuất nhưng chưa triển khai` | 0 | — |
| `Chưa đủ bằng chứng để xác định` | 0 | — |

### Sai lệch giữa tài liệu, thiết kế và mã nguồn thực tế

| STT | Nội dung tài liệu / thiết kế / thông báo UI | Thực tế trong mã nguồn | Tác động |
| :---: | :--- | :--- | :--- |
| 1 | Các trang `student/supervision-support.php`, `lecturer/support-requests.php`, `dean/support-cases.php` không có mặt trong `FUNCTION_CATALOG.md` và `USE_CASE_REGISTRY.md`; `FUNCTION_ENDPOINT_INVENTORY.md` đánh dấu Use Case là `MISSING`. | Toàn bộ phân hệ `SupervisionSupport` đã tồn tại và gắn vào cổng điều hướng của 3 vai trò cùng widget trên `dean/dashboard.php`. | Tài liệu kiểm kê và ma trận truy vết chưa bao phủ cụm nghiệp vụ hỗ trợ hướng dẫn. |
| 2 | Cấu trúc mô-đun chuẩn của hệ thống yêu cầu đầy đủ 4 tầng (`Domain`, `Application`, `Infrastructure`, `Presentation`). | Phân hệ `SupervisionSupport` chỉ có 3 tệp (`Policy`, `SqlRepository`, `Bridge`), vẫn khuyết tầng `Application` (Use Cases) và `Domain` Ports/Interfaces; tuy nhiên hàm khởi tạo `__construct(?PDO $pdo = null)` đã được bổ sung trên `SqlSupervisionSupportRepository` để tương thích tham số `Bridge`. | Đã khắc phục lỗi tương thích `PDO` khi khởi tạo, nhưng vẫn chưa có lớp hợp đồng Use Case trung gian chuẩn 4 tầng. |
| 3 | Bản kiểm kê ban đầu ghi nhận 4 thao tác ghi của Giảng viên và Trưởng khoa bị lệch chữ ký hàm trên cổng web. | Đã đồng bộ chữ ký tại `lecturer/support-requests.php` (`replyToContactRequest` 4 tham số, `submitLecturerExplanation`) và `dean/support-cases.php` (`assignSupportCaseHandler`, `resolveSupportCase`), bổ sung chống IDOR theo CBHD và xác nhận qua `test_supervision_support_flow.php` (16/16 PASS) và `test_p0_p1_p2_remediation.php` (8/8 PASS). | Bốn thao tác ghi cốt lõi không còn lỗi Fatal Error khi gọi phương thức; còn lại giới hạn thiếu kiểm thử HTTP đầy đủ cho phiên đăng nhập giao diện. |
| 4 | Thiết kế phân hệ `Evaluation` sử dụng `academic_assessment_records` làm sổ cái bất biến theo QĐ 339. | `SqlSupervisionSupportRepository` dùng chung bảng `academic_assessment_records`, gán `MAX(version) + 1` không qua `FOR UPDATE` và dùng lệnh `UPDATE` ghi đè trực tiếp cột `content`/`content_hash` khi chuyển trạng thái. | Trộn lẫn dữ liệu hỗ trợ hướng dẫn vào bảng chấm điểm chính quy và mất tính bất biến lịch sử phiên bản. |
| 5 | Thông báo UI tại `student/supervision-support.php` ghi phản hồi được lưu vào Hồ sơ điện tử (`e-Profile`). | Không có tệp nào trong `src/modules/Profile/` hoặc `src/student/e-profile.php` truy vấn bản ghi `SUP_FEEDBACK` hay `academic_assessment_records`. | Gây hiểu nhầm cho sinh viên về nơi lưu trữ và sử dụng dữ liệu phản hồi. |
