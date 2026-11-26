# Nhóm 20: Các chức năng bổ sung được phát hiện

## Tổng quan nhóm chức năng

Nhóm chức năng này tổng hợp năm nhóm năng lực và thành phần thực tế đang hiện diện trong mã nguồn Smart-Thesis nhưng nằm ngoài hoặc mới được tách mở rộng từ cấu trúc danh mục ban đầu: (1) Quản lý thành tích nghiên cứu khoa học của sinh viên đóng góp vào điểm thành phần hai (TP2) theo quy chế đánh giá; (2) Lưu trữ phỏng vấn và lý do sinh viên rời đơn vị thực tập khi chuyển doanh nghiệp; (3) Cổng thông tin công khai và giới thiệu hệ thống; (4) Tìm kiếm toàn cục đa thực thể kèm cơ chế điều hướng đơn trang SPA (Single-Page Application), thanh bên thích ứng và chủ đề giao diện; và (5) Bộ công cụ nền phục vụ phát triển, mô phỏng ERP (Enterprise Resource Planning — Hoạch định nguồn lực doanh nghiệp), gieo dữ liệu mẫu và đo hiệu năng nội bộ.

Khảo sát trực tiếp mã nguồn giúp phân tách rạch ròi giữa các thành phần đã vận hành thực sự (như nộp minh chứng nghiên cứu khoa học tích hợp vào mô-đun đánh giá TP2, tìm kiếm toàn cục đã gia cố chống XSS và RBAC) với các thành phần đang viết dở một chiều (bảng phỏng vấn rời đơn vị thực tập chỉ ghi mà không có giao diện đọc), các thành phần nguyên mẫu dư thừa (tệp HTML giới thiệu mẫu thế hệ cũ) và các điểm cuối mô phỏng cần khóa chặt an ninh trước khi đưa lên môi trường sản xuất (như điểm cuối giả lập ERP chưa chặn HTTP hay tập lệnh bổ sung dữ liệu chưa gắn bảo vệ phá hủy).

---

## Đặc tả chi tiết các chức năng

### 8.1. Quản lý thành tích nghiên cứu khoa học của sinh viên (TP2)

**a. Mã chức năng**
- `FN-G20-01`: Quản lý thành tích nghiên cứu khoa học của sinh viên (TP2)
  - `FN-G20-01.1`: Đăng ký và tải minh chứng thành tích nghiên cứu khoa học tại cổng Sinh viên
  - `FN-G20-01.2`: Tích hợp quy đổi điểm thành tích nghiên cứu cao nhất vào điểm thành phần hai (TP2)

**b. Mô tả chức năng**
Chức năng cho phép Sinh viên khai báo các thành tích nghiên cứu khoa học (như bài báo khoa học, đề tài nghiên cứu sinh viên, giải thưởng cuộc thi học thuật theo các bậc quy đổi điểm 10,0 / 7,5 / 5,0 / 2,5 của Quy định 339 Điều 9), gắn với hồ sơ đăng ký khóa luận đang thực hiện và tải tệp minh chứng lên kho lưu trữ đám mây; sau đó mô-đun Đánh giá học vụ tự động nạp các bản ghi hợp lệ của sinh viên để tính điểm thành phần hai trong bảng tổng hợp đánh giá.

**c. Mục đích**
- Số hóa quy trình ghi nhận điểm cộng/điểm thành phần nghiên cứu khoa học gắn trực tiếp với hồ sơ luận văn thay vì thu bản giấy rời rạc.
- Đảm bảo tính nhất quán theo quy chế khi tổng hợp bảng điểm đánh giá học vụ trong mô-đun Đánh giá.

**d. Tác nhân tham gia**
- **Sinh viên**: Chọn hồ sơ đăng ký khóa luận đủ điều kiện, chọn loại thành tích, nhập tiêu đề, tải lên tệp minh chứng và theo dõi danh sách thành tích đã nộp.
- **Hệ thống đánh giá học vụ**: Truy xuất các thành tích không bị từ chối của sinh viên để lấy mức điểm cao nhất đưa vào tính toán điểm thành phần TP2.
- *(Thiếu tác nhân trong mã nguồn)*: Chưa có giao diện hoặc điểm cuối thao tác dành cho Giảng viên/Thư ký khoa duyệt hoặc từ chối trực tiếp trạng thái bản ghi thành tích nghiên cứu.

**e. Điều kiện trước**
- Sinh viên đã đăng nhập hợp lệ.
- Sinh viên có ít nhất một hồ sơ đăng ký khóa luận đã được duyệt (`status = 'approved'`) và chưa bị chốt điểm chính thức (`grading_status <> 'finalized'`).
- Biểu mẫu gửi kèm mã chống giả mạo CSRF hợp lệ và có tệp minh chứng đính kèm.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký (`registration_id`) | Số nguyên dương | Có | Danh sách thả xuống trên biểu mẫu Sinh viên | Thuộc sở hữu Sinh viên hiện tại, trạng thái `approved`, chưa `finalized` | Gắn thành tích nghiên cứu vào đúng đợt làm khóa luận |
| Loại thành tích (`type_id`) | Số nguyên | Có | Danh sách chọn theo quy chế | Thuộc tập `{1, 2, 3, 4}` ánh xạ tương ứng `{10.0, 7.5, 5.0, 2.5}` điểm | Xác định bậc điểm quy đổi theo Quy định 339 Điều 9 |
| Tiêu đề thành tích (`title`) | Chuỗi ký tự | Có | Trường nhập liệu trên biểu mẫu | Không rỗng sau cắt khoảng trắng | Tên bài báo, đề tài nghiên cứu hoặc giải thưởng |
| Tệp minh chứng (`evidence_file`) | Tệp tin tải lên | Có | Thiết bị người dùng qua `multipart/form-data` | Có tệp gửi lên thành công (lưu ý: hiện thiếu bước kiểm tra kiểu MIME/dung lượng trước khi đẩy đám mây) | Minh chứng xác thực thành tích nghiên cứu |
| Mã chống giả mạo (`csrf_token`) | Chuỗi ký tự | Có | Trường ẩn biểu mẫu POST | Khớp mã CSRF trong phiên làm việc | Ngăn tấn công giả mạo gửi thành tích |

**g. Quy trình nghiệp vụ**
1. Sinh viên mở trang thành tích nghiên cứu khoa học; hệ thống truy vấn các hồ sơ đăng ký khóa luận đủ điều kiện và danh sách các thành tích đã nộp trước đó của sinh viên.
2. Sinh viên điền biểu mẫu khai báo loại thành tích, tiêu đề, chọn tệp minh chứng và gửi lên máy chủ.
3. Máy chủ kiểm tra mã CSRF, xác thực lại dữ liệu loại thành tích thuộc bốn bậc hợp lệ và nạp tệp minh chứng lên dịch vụ lưu trữ đám mây để nhận con trỏ tài liệu.
4. Máy chủ mở giao dịch cơ sở dữ liệu, khóa bản ghi đăng ký tương ứng bằng khóa hàng (`FOR UPDATE`) để ngăn điều kiện tranh chấp chốt điểm đồng thời, xác nhận lại quyền sở hữu và trạng thái chưa chốt điểm, sau đó chèn bản ghi thành tích mới ở trạng thái chờ duyệt (`pending`).
5. Khi Giảng viên/Hội đồng thực hiện quy trình chấm điểm trong mô-đun Đánh giá học vụ, hệ thống đọc các thành tích của sinh viên (chấp nhận cả `pending` và `approved`, chỉ loại bỏ `rejected`) và chọn bậc điểm cao nhất làm cơ sở xét thành phần TP2.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Truy cập trang khai báo thành tích nghiên cứu khoa học | Hệ thống kiểm tra vai trò sinh viên, tải các hồ sơ đủ điều kiện và lịch sử thành tích đã khai |
| 2 | Sinh viên | Chọn hồ sơ, loại thành tích, nhập tiêu đề, đính kèm tệp minh chứng và nhấn nộp | Trình duyệt gửi POST đa phần (`multipart/form-data`) kèm mã CSRF lên máy chủ |
| 3 | Hệ thống | Xác thực CSRF, kiểm tra hợp lệ `type_id` trong `{1..4}` và tải tệp lên kho lưu trữ đám mây | Nhận về chuỗi định danh tài liệu lưu trữ đám mây |
| 4 | Hệ thống | Mở giao dịch CSDL, khóa hàng bản ghi đăng ký, xác minh chưa chốt điểm và chèn bản ghi thành tích mới | Lưu bản ghi thành tích với trạng thái mặc định `pending` và hiển thị thông báo nộp thành công |
| 5 | Mô-đun Đánh giá học vụ | Truy xuất danh sách thành tích hợp lệ khi tổng hợp đánh giá sinh viên | Lấy giá trị điểm cao nhất trong các bản ghi không bị từ chối đưa vào quy trình tính TP2 |

**i. Luồng thay thế**
- Không có luồng phê duyệt trạng thái trực tiếp trên bảng thành tích nghiên cứu; việc chấp nhận thành tích để tính TP2 diễn ra gián tiếp bên trong quy trình lập phiếu đánh giá của mô-đun Đánh giá học vụ.

**j. Luồng ngoại lệ**
- **Thiếu luồng duyệt/từ chối độc lập cho bảng thành tích nghiên cứu** *(khoảng trống nghiệp vụ ghi nhận trong mã nguồn)*: Không tồn tại bất kỳ trang giao diện hoặc API nào cập nhật trạng thái bản ghi trong bảng thành tích nghiên cứu từ chờ duyệt (`pending`) sang đã duyệt (`approved`) hoặc từ chối (`rejected`), khiến cột trạng thái ở giao diện Sinh viên luôn giữ nhãn chờ duyệt ngay cả khi điểm TP2 đã được tính xong trong bảng đánh giá học vụ.
- **Liên kết xem lại minh chứng bị gãy hoàn toàn trên giao diện Sinh viên** *(lỗi thực tế ghi nhận trong mã nguồn)*: Dịch vụ tải tệp lên đám mây trả về chuỗi con trỏ giao thức nội bộ dạng `gdrive://...`, nhưng giao diện bảng lịch sử của Sinh viên kiểm tra chỉ gắn liên kết nếu đường dẫn bắt đầu bằng `http://` hoặc `https://`; kết quả là mọi minh chứng do Sinh viên tải lên qua biểu mẫu này đều hiển thị liên kết chết `#`.
- **Thiếu lựa chọn hồ sơ thực tập và thiếu kiểm tra định dạng tệp**: Dù lược đồ cơ sở dữ liệu thiết kế thêm khóa ngoại tham chiếu hồ sơ thực tập doanh nghiệp, biểu mẫu của Sinh viên chỉ cho phép chọn hồ sơ đăng ký khóa luận; đồng thời mã xử lý tải lên không gọi bộ kiểm tra định dạng MIME và dung lượng trước khi chuyển lên đám mây, và nếu thao tác tải tệp thất bại trả về chuỗi rỗng thì giao diện âm thầm không lưu mà không hiển thị thông báo lỗi cụ thể. Ngoài ra, trang Sinh viên này còn nhúng nhầm chân trang của cổng quản trị vào trong thân trang.

**k. Quy tắc nghiệp vụ**
- `BR-G20-01`: Bậc điểm thành tích nghiên cứu khoa học tuân thủ bốn mức cố định theo loại: Loại 1 = 10,0 điểm; Loại 2 = 7,5 điểm; Loại 3 = 5,0 điểm; Loại 4 = 2,5 điểm.
- `BR-G20-02`: Không cho phép Sinh viên nộp bổ sung thành tích vào hồ sơ đăng ký đã chốt điểm chính thức (`finalized`); điều kiện này phải được kiểm tra lại bên trong giao dịch khóa hàng để tránh xung đột với thao tác chốt điểm của thư ký/hội đồng.
- `BR-G20-03`: Khi tổng hợp điểm thành phần hai (TP2), mô-đun Đánh giá lọc bỏ các bản ghi bị đánh dấu từ chối (`rejected`) và áp dụng mức điểm lớn nhất trong các thành tích hợp lệ.

**l. Dữ liệu đầu ra**
- Bản ghi mới trong bảng thành tích nghiên cứu kèm điểm quy đổi và con trỏ tệp minh chứng đám mây.
- Danh sách lịch sử thành tích đã khai báo hiển thị trên cổng Sinh viên và đầu vào tính điểm TP2 của hồ sơ đánh giá học vụ.

**m. Điều kiện sau**
- **Thành công**: Bản ghi thành tích được lưu an toàn với `status = 'pending'`; mô-đun Đánh giá đọc được ngay để xét điểm TP2.
- **Thất bại**: Nếu giao dịch phát hiện hồ sơ đã chốt điểm hoặc không thuộc quyền sở hữu, giao dịch hoàn tác không chèn bản ghi; nếu tải lên đám mây thất bại, không tạo bản ghi nhưng thiếu thông báo lỗi thân thiện.

**n. Dữ liệu liên quan**
- Bảng `research_achievements`: Khóa chính `id`; khóa ngoại `student_id` tham chiếu `users.id`, `registration_id` tham chiếu `registrations.id` (`ON DELETE SET NULL`), `internship_id` tham chiếu `enterprise_internships.id` (`ON DELETE SET NULL`); các cột `type_id`, `title`, `evidence_url`, `points`, `status`, `created_at`.
- Bảng `registrations` và `academic_assessment_records`: Đối chiếu trạng thái chốt điểm và tổng hợp thành phần TP2.

**o. Mối liên hệ với các chức năng khác**
- Cung cấp dữ liệu đầu vào trực tiếp cho quy trình đánh giá học vụ TP2 tại Nhóm 9–10.
- Sử dụng dịch vụ lưu trữ tài liệu đám mây (Nhóm 13) cho tệp minh chứng.

**p. Kỹ thuật triển khai**
- Biểu mẫu tải tệp xử lý đồng bộ phía máy chủ có kiểm soát CSRF, dùng cơ chế khóa hàng bi quan (`SELECT ... FOR UPDATE`) trong giao dịch PDO trước khi ghi nhận thành tích.
- Phía mô-đun Đánh giá sử dụng kho lưu trữ chuẩn kiến trúc sạch để nạp danh sách thành tích tách biệt khỏi tầng giao diện.

**q. Ý nghĩa thực tiễn**
Chức năng giải quyết nhu cầu thực tế trong đánh giá nghiên cứu khoa học sinh viên theo quy chế học vụ của trường và đã được tích hợp chặt chẽ vào lõi tính điểm TP2 có kiểm thử tự động bao phủ. Khắc phục liên kết xem tệp minh chứng `gdrive://`, bổ sung xác thực tệp tải lên và hoàn thiện giao diện duyệt trạng thái sẽ giúp khép kín hoàn toàn trải nghiệm cả hai chiều Sinh viên và Giảng viên.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Cổng nộp thành tích nghiên cứu của Sinh viên (có bảo vệ CSRF, kiểm tra sở hữu, khóa hàng giao dịch chống nộp sau khi chốt điểm, ánh xạ điểm Quy định 339 và tải tệp đám mây) và luồng nạp tính TP2 trong mô-đun Đánh giá đã hoạt động thực tế và được xác nhận bởi nhiều bộ kiểm thử đánh giá học vụ. Tuy nhiên, chức năng còn các hạn chế đáng kể: (1) chưa có giao diện hay API nào cho phép Giảng viên/Quản trị phê duyệt hoặc từ chối trực tiếp bản ghi thành tích khiến trạng thái ở bảng gốc luôn dừng ở chờ duyệt; (2) liên kết xem lại minh chứng trên giao diện Sinh viên bị hỏng thành `#` do chỉ chấp nhận tiền tố HTTP/HTTPS trong khi bộ lưu trữ trả về con trỏ giao thức nội bộ; (3) bỏ qua hồ sơ thực tập doanh nghiệp dù CSDL đã thiết kế khóa ngoại; (4) thiếu bước kiểm tra kiểu MIME/dung lượng tệp tải lên và im lặng khi tải tệp thất bại; và (5) nhúng sai mẫu chân trang quản trị vào trang Sinh viên.

**s. Bằng chứng mã nguồn**
- Giao diện và xử lý nộp thành tích: `src/student/research-achievements.php` (dòng 1–197):
  - `checkRole('student')`, kiểm tra `CsrfManager::validateToken()`, xác thực `type_id` trong `[1, 2, 3, 4]` ứng điểm `10.0, 7.5, 5.0, 2.5`.
  - Giao dịch `SELECT ... FOR UPDATE` kiểm tra quyền sở hữu và `grading_status <> 'finalized'`, chèn `research_achievements` với `status = 'pending'`.
  - Lỗi dòng 182 kiểm tra `preg_match('#^https?://#i', $evidenceUrl)` trong khi `DocumentService::uploadToCloudStorage()` (`src/services/DocumentService.php`, dòng 1–140) trả về chuỗi `gdrive://...` -> nút xem bị gán `href="#"`.
  - Bỏ qua `enterprise_internships` (`internship_id`), thiếu `UploadValidator`, nhúng `../includes/footer.php`.
- Tích hợp mô-đun Đánh giá TP2: `src/modules/Evaluation/Infrastructure/SqlAcademicAssessmentRepository.php` (dòng 46–49: `achievements()`) và `src/modules/Evaluation/Application/AcademicAssessmentWorkflow.php` (dòng 64–78, 89–99, 135).
- Kiểm thử liên quan: `src/tests/test_regulation_assessment.php`, `src/tests/test_regulation_assessment_http.php`, `src/tests/test_evaluation_module.php`, `src/tests/test_domain_capability_repair.php`, `src/tests/test_council_document_complete.php`, `src/tests/test_council_document_flow.php`, `src/tests/test_p1_csrf_matrix.php`.

---

### 8.2. Lưu trữ phỏng vấn và lý do rời đơn vị thực tập

**a. Mã chức năng**
- `FN-G20-02`: Lưu trữ phỏng vấn và lý do rời đơn vị thực tập

**b. Mô tả chức năng**
Chức năng đóng vai trò điểm thu thập dữ liệu phản hồi có cấu trúc khi Sinh viên thực hiện chuyển đổi doanh nghiệp thực tập giữa chừng, lưu lại phân loại nguyên nhân rời đơn vị (không phù hợp chuyên ngành, môi trường không lành mạnh hoặc lý do cá nhân) kèm bình luận chi tiết vào bảng phỏng vấn rời đơn vị trong cùng giao dịch chuyển công ty.

**c. Mục đích**
- Lưu vết nguyên nhân thực sự khiến sinh viên rời bỏ đơn vị thực tập cũ nhằm phục vụ công tác đánh giá độ tin cậy doanh nghiệp đối tác và chăm sóc sinh viên về sau.

**d. Tác nhân tham gia**
- **Sinh viên**: Cung cấp nhóm lý do và nhận xét chi tiết trong luồng yêu cầu chuyển đơn vị thực tập.
- **Hệ thống (lớp kho lưu trữ chuyển tiếp thực tập)**: Tự động ghi nhận bản ghi phỏng vấn rời đơn vị vào cơ sở dữ liệu.
- *(Thiếu tác nhân khai thác dữ liệu)*: Không có giao diện hoặc báo cáo đọc dữ liệu dành cho Quản trị viên, Thư ký khoa hay Trưởng khoa.

**e. Điều kiện trước**
- Sinh viên đang tham gia một đợt thực tập doanh nghiệp và thực hiện thao tác yêu cầu chuyển sang đơn vị thực tập khác trong mô-đun Đăng ký/Thực tập.
- Lý do rời đơn vị nằm trong ba nhóm giá trị quy định sẵn.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã sinh viên (`student_id`) | Số nguyên dương | Có | Phiên và hồ sơ chuyển thực tập | Tồn tại trong bảng `users` | Xác định sinh viên thực hiện phỏng vấn rời đơn vị |
| Mã doanh nghiệp cũ (`enterprise_id`) | Số nguyên dương | Có | Hồ sơ thực tập cũ | Tồn tại trong bảng `enterprises` | Doanh nghiệp mà sinh viên rời đi |
| Mã đợt thực tập (`internship_id`) | Số nguyên dương | Có | Hồ sơ thực tập cũ | Tồn tại trong bảng `enterprise_internships` | Đợt thực tập gắn với phản hồi |
| Nhóm lý do rời đơn vị (`reason_type`) | Chuỗi liệt kê | Có | Biểu mẫu đổi công ty | Thuộc tập `NOT_MATCH_MAJOR`, `TOXIC_ENVIRONMENT`, `PERSONAL` | Phân loại nguyên nhân chính thức |
| Nhận xét chi tiết (`detail_comment`) | Văn bản | Không | Biểu mẫu đổi công ty | Văn bản tự do | Mô tả bổ sung của sinh viên |

**g. Quy trình nghiệp vụ**
1. Trong quá trình Sinh viên yêu cầu đổi doanh nghiệp thực tập ở phân hệ Thực tập, ca sử dụng chuyển doanh nghiệp gọi phương thức ghi nhận phỏng vấn rời đơn vị của kho lưu trữ chuyển tiếp thực tập.
2. Phương thức thực thi câu lệnh chèn bản ghi vào bảng `exit_interviews` trong phạm vi giao dịch chuyển đổi.
3. Sau khi ghi vào bảng, không có bất kỳ luồng hiển thị, thống kê cảnh báo doanh nghiệp hay xuất báo cáo nào đọc lại dữ liệu từ bảng này trong toàn bộ hệ thống.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Thực hiện luồng chuyển đơn vị thực tập kèm lý do rời công ty cũ | Ca sử dụng chuyển thực tập xác thực thông tin chuyển đổi |
| 2 | Hệ thống | Gọi thao tác lưu phỏng vấn rời đơn vị trong kho lưu trữ chuyển tiếp | Chèn một bản ghi mới gồm mã sinh viên, mã doanh nghiệp, mã thực tập, nhóm lý do và nhận xét vào bảng `exit_interviews` |

**i. Luồng thay thế**
- Không tồn tại luồng tra cứu, lọc, thống kê hoặc xuất dữ liệu thay thế trong mã nguồn hiện tại.

**j. Luồng ngoại lệ**
- **Kho dữ liệu chỉ ghi một chiều (write-only)**: Không có màn hình quản trị, không có chỉ số trên bảng điều khiển/phân tích doanh nghiệp, và không có cơ chế tự động cảnh báo hoặc hạ điểm tin cậy doanh nghiệp khi nhiều sinh viên báo cáo lý do môi trường không lành mạnh (`TOXIC_ENVIRONMENT`).

**k. Quy tắc nghiệp vụ**
- `BR-G20-04`: Lý do rời đơn vị thực tập phải được phân loại theo một trong ba nhóm chuẩn hóa (`NOT_MATCH_MAJOR`, `TOXIC_ENVIRONMENT`, `PERSONAL`) gắn với đủ ba khóa ngoại sinh viên, doanh nghiệp và hồ sơ thực tập.
- *Khoảng trống quy tắc*: Thiếu quy tắc sử dụng phản hồi phỏng vấn rời đơn vị để điều chỉnh điểm tin cậy hoặc cảnh báo đối tác doanh nghiệp cho Trưởng khoa/Thư ký.

**l. Dữ liệu đầu ra**
- Bản ghi lưu trữ trong bảng `exit_interviews` trong cơ sở dữ liệu (không có giao diện hay báo cáo hiển thị ra ngoài).

**m. Điều kiện sau**
- **Thành công**: Dữ liệu phỏng vấn rời đơn vị được lưu bền vững gắn chặt toàn vẹn tham chiếu với sinh viên, doanh nghiệp và đợt thực tập.
- **Thất bại**: Nếu giao dịch chuyển đơn vị thực tập thất bại và hoàn tác, bản ghi phỏng vấn rời đơn vị cũng được hoàn tác đồng bộ.

**n. Dữ liệu liên quan**
- Bảng `exit_interviews`: Khóa chính `id`; các khóa ngoại `student_id` tham chiếu `users.id`, `enterprise_id` tham chiếu `enterprises.id`, `internship_id` tham chiếu `enterprise_internships.id`; cột `reason_type` (`enum('NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL')`), `detail_comment`, `created_at`.

**o. Mối liên hệ với các chức năng khác**
- Được kích hoạt trực tiếp từ quy trình chuyển đơn vị thực tập của Sinh viên (Nhóm 7).
- Về mặt thiết kế nghiệp vụ có liên quan tới đánh giá uy tín doanh nghiệp và phân tích quản trị (Nhóm 18), nhưng hiện chưa có dây nối đọc dữ liệu.

**p. Kỹ thuật triển khai**
- Cài đặt dưới dạng một phương thức chèn dữ liệu đơn giản trong kho lưu trữ hạ tầng thuộc mô-đun Đăng ký, tham gia vào giao dịch nghiệp vụ chuyển công ty.

**q. Ý nghĩa thực tiễn**
Đây là điểm thu thập dữ liệu quý giá để phát hiện doanh nghiệp đối tác có dấu hiệu vi phạm môi trường thực tập hoặc tuyển sai chuyên ngành. Tuy nhiên, ở trạng thái hiện tại, dữ liệu bị "chết" hoàn toàn trong cơ sở dữ liệu do chưa được khai thác trên bất kỳ báo cáo hay màn hình giám sát nào của nhà trường.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Chức năng mới hoàn thành phần ghi dữ liệu vào bảng cơ sở dữ liệu trong luồng đổi đơn vị thực tập, nhưng hoàn toàn chưa có bất kỳ truy vấn đọc, màn hình tra cứu, biểu đồ thống kê hay luồng cảnh báo quản trị nào sử dụng dữ liệu này trong toàn bộ mã nguồn ứng dụng.

**s. Bằng chứng mã nguồn**
- Kho lưu trữ ghi dữ liệu: `src/modules/Registration/Infrastructure/SqlInternshipTransitionRepository.php` (dòng 19–22: phương thức `recordExitInterview()` được gọi bởi `ChangeInternshipEnterprise`).
- Bảng dữ liệu: `exit_interviews` trong `database/schema_canon_v3.sql`.
- Kiểm chứng không có luồng đọc: tìm kiếm toàn bộ mã nguồn `src/` cho thấy chỉ có câu lệnh `INSERT INTO exit_interviews` tại `SqlInternshipTransitionRepository.php` và các kịch bản dọn dẹp dữ liệu thử nghiệm; không có câu lệnh `SELECT` nào từ `exit_interviews`.

---

### 8.3. Cổng thông tin công khai và giới thiệu hệ thống

**a. Mã chức năng**
- `FN-G20-03`: Cổng thông tin công khai và giới thiệu hệ thống
  - `FN-G20-03.1`: Trang chủ giới thiệu hệ thống và tự động điều hướng theo vai trò đã đăng nhập
  - `FN-G20-03.2`: Tệp giao diện nguyên mẫu giới thiệu tĩnh thế hệ cũ đang còn tồn lưu

**b. Mô tả chức năng**
Chức năng cung cấp điểm vào công khai đầu tiên của hệ thống Smart-Thesis dành cho khách vãng lai và người dùng chưa đăng nhập, trình bày kiến trúc tổng quan quy trình khóa luận/thực tập, phân quyền các vai trò, nguyên tắc AI hỗ trợ tham khảo, cơ chế xác thực minh bạch và nút điều hướng tới trang đăng nhập hoặc cổng xác minh công khai; đồng thời tự động chuyển hướng người dùng đã có phiên đăng nhập về bảng điều khiển tương ứng. Song song đó, thư mục gốc web hiện vẫn còn tồn lưu một trang giới thiệu nguyên mẫu tĩnh thế hệ cũ chưa được dọn bỏ.

**c. Mục đích**
- Giới thiệu mục tiêu, quy trình nghiệp vụ và các cam kết liêm chính học thuật của hệ thống trước khi người dùng đăng nhập.
- Tự động đưa người dùng đã đăng nhập quay lại đúng không gian làm việc theo vai trò khi truy cập địa chỉ gốc.

**d. Tác nhân tham gia**
- **Khách vãng lai / Người dùng chưa đăng nhập**: Xem thông tin giới thiệu hệ thống và chuyển sang trang đăng nhập hoặc tra cứu xác minh.
- **Người dùng đã đăng nhập**: Được chuyển hướng tự động tới bảng điều khiển vai trò tương ứng.

**e. Điều kiện trước**
- Không yêu cầu đăng nhập để truy cập trang giới thiệu công khai.
- Tính năng tự động điều hướng kích hoạt khi phiên làm việc hiện hành đã xác thực đăng nhập.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Trạng thái đăng nhập và vai trò phiên | Boolean / Chuỗi | Không | Biến phiên phía máy chủ | Các vai trò hệ thống hợp lệ | Quyết định hiển thị trang giới thiệu hoặc chuyển hướng thẳng vào bảng điều khiển |
| Tùy chọn giao diện sáng/tối (`student-theme`) | Chuỗi ký tự | Không | Bộ nhớ cục bộ trình duyệt `localStorage` | Giá trị sáng hoặc tối | Giữ trạng thái chủ đề màu trên trang công khai |

**g. Quy trình nghiệp vụ**
1. Khi người dùng truy cập đường dẫn gốc của ứng dụng, máy chủ kiểm tra trạng thái đăng nhập trong phiên; nếu đã đăng nhập, khối điều hướng rẽ nhánh theo vai trò để chuyển hướng về bảng điều khiển quản trị, trưởng khoa, giảng viên hoặc sinh viên.
2. Nếu chưa đăng nhập (hoặc rơi ra khỏi nhánh điều hướng), máy chủ kết xuất trang giới thiệu công khai đầy đủ kèm thanh chuyển chế độ sáng/tối, mô tả quy trình đào tạo và liên kết đăng nhập.
3. Trên cùng thư mục gốc web, tệp giao diện nguyên mẫu tĩnh cũ vẫn có thể truy cập trực tiếp bằng đường dẫn URL riêng nếu người dùng gọi thẳng tên tệp.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Khách / Người dùng | Truy cập địa chỉ trang chủ hệ thống | Máy chủ kiểm tra trạng thái phiên đăng nhập hiện tại |
| 2 | Hệ thống (nếu đã đăng nhập hợp lệ) | Đối chiếu vai trò phiên với danh sách nhánh chuyển hướng | Phát phản hồi chuyển hướng HTTP tới bảng điều khiển tương ứng của vai trò đó |
| 3 | Hệ thống (nếu chưa đăng nhập) | Kết xuất giao diện trang chủ giới thiệu công khai | Hiển thị nội dung giới thiệu quy trình, vai trò, lưu ý AI/tin cậy và nút truy cập trang đăng nhập |

**i. Luồng thay thế**
- **Chuyển đổi giao diện sáng/tối trên trang công khai**: Người dùng bấm nút đổi chủ đề, giao diện lưu lựa chọn vào bộ nhớ cục bộ của trình duyệt và áp dụng lớp CSS tương ứng.

**j. Luồng ngoại lệ**
- **Bỏ sót vai trò Doanh nghiệp trong luồng tự động điều hướng** *(lỗi thực tế ghi nhận trong mã nguồn)*: Khối điều hướng tự động trên trang chủ xử lý các vai trò quản trị/thư ký, trưởng khoa, giảng viên và sinh viên nhưng hoàn toàn thiếu nhánh cho vai trò Doanh nghiệp (`enterprise`), khiến tài khoản doanh nghiệp đã đăng nhập khi truy cập trang gốc không được đưa về bảng điều khiển doanh nghiệp mà vẫn đứng ở trang giới thiệu công khai.
- **Tồn lưu tệp giao diện nguyên mẫu tĩnh chứa thông tin sai lệch và liên kết chết** *(lỗi thực tế ghi nhận trong mã nguồn)*: Tệp giới thiệu mẫu thế hệ cũ vẫn nằm công khai tại thư mục gốc với các tuyên bố công nghệ sai thực tế (ghi sử dụng `"Laravel"` và `"Magic Link"` trong khi hệ thống chạy PHP thuần với xác thực tài khoản/OTP truyền thống), hiển thị tên giữ chỗ không phù hợp ngữ cảnh học thuật, chứa hai nút mở ứng dụng/đăng nhập trỏ tới liên kết chết `#`, nhúng khung video Google Drive và phụ thuộc CDN (Content Delivery Network) bên ngoài.

**k. Quy tắc nghiệp vụ**
- `BR-G20-05`: Trang chủ công khai không được hiển thị dữ liệu học vụ nội bộ hoặc thông tin cá nhân người dùng khi chưa đăng nhập, và phải phản ánh đúng định vị AI chỉ mang tính hỗ trợ tham khảo.
- *Khoảng trống quy tắc*: Cần bổ sung nhánh chuyển hướng cho vai trò Doanh nghiệp và loại bỏ tệp nguyên mẫu lỗi thời khỏi thư mục phục vụ công khai.

**l. Dữ liệu đầu ra**
- Phản hồi chuyển hướng HTTP tới bảng điều khiển theo vai trò hoặc trang HTML giới thiệu công khai hoàn chỉnh.

**m. Điều kiện sau**
- **Thành công**: Người dùng chưa đăng nhập tiếp cận đúng trang giới thiệu và đi tới đăng nhập; các vai trò được hỗ trợ tự động vào đúng bảng điều khiển.
- **Thất bại**: Tài khoản Doanh nghiệp đã đăng nhập bị giữ lại ở trang giới thiệu công khai khi vào địa chỉ gốc; người dùng truy cập nhầm tệp nguyên mẫu cũ sẽ gặp các nút bấm không hoạt động và thông tin công nghệ sai lệch.

**n. Dữ liệu liên quan**
- Không truy vấn dữ liệu nghiệp vụ từ CSDL; chỉ đọc thông tin phiên đăng nhập hiện hành.

**o. Mối liên hệ với các chức năng khác**
- Kết nối trực tiếp tới chức năng đăng nhập (Nhóm 1) và bảng điều khiển các vai trò (`FN-G18-01`).

**p. Kỹ thuật triển khai**
- Tệp điểm vào PHP thực hiện kiểm tra phiên phía máy chủ trước khi xuất nội dung HTML tĩnh kết hợp JavaScript chuyển đổi chủ đề qua `localStorage`.

**q. Ý nghĩa thực tiễn**
Trang chủ hiện tại trình bày rõ ràng triết lý thiết kế học thuật và phân định vai trò của hệ thống Smart-Thesis. Việc xử lý thiếu nhánh Doanh nghiệp và dọn dẹp tệp nguyên mẫu HTML cũ rất đơn giản nhưng giúp loại bỏ ngay sự mâu thuẫn thông tin kỹ thuật trước hội đồng đánh giá.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Trang chủ công khai chính thức đã hoàn chỉnh, đáp ứng đa thiết bị, hỗ trợ đổi chủ đề sáng/tối và chuyển hướng tự động cho phần lớn vai trò. Tuy nhiên, chức năng còn hai hạn chế rõ ràng: (1) thiếu nhánh chuyển hướng cho vai trò Doanh nghiệp đã đăng nhập tại điểm vào chính; và (2) vẫn lưu giữ một tệp giao diện nguyên mẫu tĩnh lỗi thời ở thư mục web công khai chứa liên kết chết, tên giữ chỗ và mô tả sai nền tảng công nghệ thực tế.

**s. Bằng chứng mã nguồn**
- Trang chủ công khai chính thức: `src/index.php` (dòng 1–1877):
  - Khối chuyển hướng `switch ($role)` tại dòng 4–22 chỉ có `it_admin`/`secretary`/`admin`, `dean`, `lecturer`, `student`, bỏ sót `enterprise`.
  - Chủ đề sáng/tối đọc ghi `localStorage.getItem('student-theme')`.
- Giao diện nguyên mẫu tồn lưu: `src/landing_pro.html` (dòng 1–314: chứa văn bản giữ chỗ `"Rất Phúc"`, huy hiệu `"Laravel"`, tuyên bố `"Magic Link"`, nút `"Mở App"` và `"Đăng nhập Hệ thống"` trỏ `href="#"`, iframe Google Drive video và CDN Tailwind).
- Kiểm thử liên quan: chỉ kiểm tra ở mức cấu trúc hiện diện trong các ca kiểm tra khói chung.

---

### 8.4. Tìm kiếm toàn cục đa thực thể và điều hướng SPA phía máy khách

**a. Mã chức năng**
- `FN-G20-04`: Tìm kiếm toàn cục đa thực thể và điều hướng SPA phía máy khách
  - `FN-G20-04.1`: API tìm kiếm toàn cục theo phân quyền và giao diện hộp tìm kiếm chống XSS
  - `FN-G20-04.2`: Bộ điều hướng đơn trang SPA phía máy khách, quản lý thanh bên thích ứng và chủ đề giao diện

**b. Mô tả chức năng**
Chức năng cung cấp cặp thành phần nâng cao trải nghiệm sử dụng toàn hệ thống: (1) thanh tìm kiếm nhanh đa thực thể kích hoạt bằng phím tắt `/` cho phép tìm kiếm đề tài mở và (nếu có quyền quản trị người dùng) tìm kiếm tài khoản người dùng kèm bộ hủy yêu cầu trùng lặp và chống chèn mã độc XSS phía trình duyệt; và (2) bộ điều hướng SPA đánh chặn thao tác nhấp liên kết nội bộ trong khu vực thanh bên để hoán đổi vùng nội dung chính không tải lại toàn trang, đi kèm điều khiển ngăn kéo thanh bên thân thiện trợ năng (ARIA) và chuyển đổi chủ đề sáng/tối cho Sinh viên.

**c. Mục đích**
- Rút ngắn thời gian tìm kiếm đề tài hoặc người dùng từ bất kỳ màn hình nào mà vẫn giữ nghiêm ngặt ranh giới phân quyền vai trò.
- Giảm độ trễ chuyển trang trong không gian quản trị/giảng viên và hỗ trợ thao tác mượt mà trên cả màn hình máy tính lẫn thiết bị di động.

**d. Tác nhân tham gia**
- **Mọi người dùng đã đăng nhập** (trừ một số giới hạn phạm vi theo vai trò): Sử dụng hộp tìm kiếm nhanh toàn cục và điều hướng giao diện.
- **Quản trị viên có quyền quản lý người dùng**: Được mở rộng kết quả tìm kiếm sang nhóm thực thể người dùng phù hợp với chính sách quản lý mục tiêu.

**e. Điều kiện trước**
- Điểm cuối tìm kiếm yêu cầu phiên đăng nhập hợp lệ và yêu cầu HTTP phương thức GET.
- Độ dài chuỗi tìm kiếm sau chuẩn hóa phải đạt từ 2 đến 256 ký tự UTF-8.
- Bộ điều hướng SPA chỉ kích hoạt trên các giao diện có vùng chứa nội dung chuẩn của bố cục thanh bên.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Chuỗi từ khóa tìm kiếm (`q`) | Chuỗi UTF-8 | Có | Ô tìm kiếm nhanh hoặc tham số truy vấn GET | Độ dài từ 2 đến 256 ký tự sau loại bỏ khoảng trắng | Từ khóa tìm đề tài mở hoặc người dùng |
| Sự kiện nhấp liên kết nội bộ (`href`) | URL cùng nguồn gốc | Có (với SPA) | Các thẻ liên kết bên trong bố cục thanh bên | Không thuộc đuôi tệp tải xuống tĩnh, không mở tab mới, không gắn cờ bỏ qua SPA | Kích hoạt nạp từng phần trang qua Fetch API |
| Cấu hình độ co giãn thanh bên và chủ đề màu | Chuỗi | Không | Tương tác người dùng lưu vào bộ nhớ trình duyệt | Giá trị chế độ gọn/đầy đủ và sáng/tối | Duy trì trạng thái bố cục cá nhân giữa các lần truy cập |

**g. Quy trình nghiệp vụ**
1. **Tìm kiếm toàn cục**: Người dùng nhấn phím tắt `/` hoặc gõ vào ô tìm kiếm toàn cục; trình duyệt chờ độ trễ khử rung 300 mili-giây và dùng cơ chế hủy yêu cầu mạng cũ chưa hoàn tất trước khi gửi GET kèm từ khóa.
2. Trên máy chủ, điểm cuối kiểm tra đăng nhập và phương thức GET, xác thực độ dài chuỗi UTF-8, gọi cầu nối mô-đun Đề tài tìm đề tài mở theo phạm vi vai trò được phép (từ chối sạch phạm vi không thuộc doanh nghiệp), đồng thời chỉ cho tìm tài khoản người dùng khi tài khoản có quyền quản lý người dùng và lọc kết quả theo chính sách từng đối tượng đích; phần thông báo chung đóng an toàn không để lọt dữ liệu ngoài phạm vi.
3. Khi nhận JSON kết quả, trình duyệt dựng thẻ kết quả hoàn toàn bằng gán văn bản thuần an toàn và kiểm tra tiền tố đường dẫn cùng nguồn gốc trước khi gán thuộc tính liên kết.
4. **Điều hướng SPA và thanh bên**: Khi người dùng nhấp liên kết điều hướng nội bộ, bộ điều hướng SPA tải HTML trang đích bất đồng bộ, trích xuất vùng nội dung chính, đồng bộ thanh địa chỉ trình duyệt thông qua API lịch sử, cập nhật mục đang chọn trên thanh bên, chạy lại các đoạn mã khởi tạo trang đích và phát sự kiện hoàn tất nạp trang.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng | Nhấn `/` và nhập từ khóa tìm kiếm từ 2 ký tự trở lên | Máy khách khử rung 300 ms, hủy yêu cầu trước đó và gửi GET tới điểm cuối tìm kiếm toàn cục |
| 2 | Hệ thống | Xác thực đăng nhập, phương thức GET, độ dài UTF-8, lọc đề tài qua cầu nối và người dùng theo chính sách RBAC | Trả về JSON kết quả phân nhóm theo thực thể với phạm vi quyền nghiêm ngặt |
| 3 | Máy khách trình duyệt | Dựng danh sách kết quả tìm kiếm bằng văn bản thuần an toàn và kiểm tra URL cùng nguồn gốc | Hiển thị gợi ý tìm kiếm nhanh an toàn chống chèn mã XSS |
| 4 | Người dùng | Nhấp vào liên kết điều hướng nội bộ trong khung thanh bên | Bộ điều hướng SPA tải HTML bất đồng bộ, thay thế khối nội dung chính, cập nhật lịch sử URL và thanh tiến độ |

**i. Luồng thay thế**
- **Sử dụng phím tắt và trợ năng di động**: Trên thiết bị màn hình nhỏ, bộ điều khiển thanh bên bật chế độ hộp thoại ARIA kèm bẫy tiêu điểm bàn phím (`focus trap`) và ghi nhớ vị trí cuộn thanh bên giữa các lần chuyển trang.
- **Bỏ qua SPA cho tài nguyên tải về hoặc ngoại vi**: Các liên kết trỏ sang tên miền ngoài, gắn cờ mở tab mới, đánh dấu bỏ qua SPA hoặc có phần mở rộng tệp tĩnh được chuyển về điều hướng trình duyệt tiêu chuẩn.

**j. Luồng ngoại lệ**
- **Từ chối yêu cầu tìm kiếm không hợp lệ**: Trả mã HTTP 401 nếu chưa đăng nhập, HTTP 405 nếu gửi ngoài phương thức GET, và HTTP 422 nếu từ khóa dưới 2 hoặc trên 256 ký tự.
- **Lỗ hổng kiểm tra trạng thái đình chỉ ở điểm cuối tìm kiếm**: Điểm cuối tìm kiếm chỉ kiểm tra cờ đã đăng nhập trong phiên thay vì kiểm tra lại trạng thái tài khoản có thể vừa bị khóa hoặc xóa mềm trong cơ sở dữ liệu.
- **Rủi ro trong cơ chế biên dịch lại kịch bản của bộ điều hướng SPA** *(lỗi kỹ thuật ghi nhận trong mã nguồn)*: Khi thực thi lại mã JavaScript của trang vừa tải qua SPA, bộ điều hướng dùng biểu thức chính quy thay thế từ khóa khai báo biến cục bộ theo khối sang biến phạm vi hàm để tránh lỗi khai báo trùng trên không gian toàn cục — thao tác thay thế chuỗi thô này có thể làm biến đổi sai nội dung chuỗi văn bản chứa từ khóa hoặc phá vỡ phạm vi khối lệnh/vòng lặp. Ngoài ra, bộ điều hướng tích lũy dần thẻ định kiểu CSS của mọi trang đã ghé thăm mà không dọn bỏ thẻ cũ, không hủy các bộ đếm định thời chạy ngầm định kỳ (như vòng lặp thăm dò 45 giây của bảng điều khiển) khi chuyển sang trang khác, và chỉ lọc bỏ tệp tải về dựa trên đuôi tệp tĩnh nên dễ chặn nhầm các điểm cuối xuất tệp động nếu liên kết thiếu thuộc tính bỏ qua SPA.

**k. Quy tắc nghiệp vụ**
- `BR-G20-06`: Tìm kiếm toàn cục phải tuân thủ kiểm soát truy cập đa tầng: từ khóa hợp lệ từ 2 đến 256 ký tự UTF-8; vai trò doanh nghiệp không được tìm kiếm đề tài khóa luận chung; danh sách người dùng chỉ hiển thị cho người có quyền quản lý người dùng và chỉ trả về các đối tượng được phép quản lý.
- `BR-G20-07`: Phía trình duyệt tuyệt đối không chèn thô chuỗi từ khóa hay tên thực thể bằng phân tích HTML trực tiếp và phải xác minh URL đích cùng nguồn gốc để ngăn XSS phản chiếu/lưu trữ.

**l. Dữ liệu đầu ra**
- Phản hồi JSON nhóm kết quả tìm kiếm toàn cục (`topics`, `users`, kèm phạm vi đóng có kiểm soát cho thông báo).
- Giao diện DOM cập nhật cục bộ kèm lịch sử URL trình duyệt đồng bộ và trạng thái bố cục lưu cục bộ.

**m. Điều kiện sau**
- **Thành công**: Người dùng nhận kết quả tìm kiếm đúng thẩm quyền trong tích tắc hoặc chuyển đổi qua lại giữa các trang quản trị mượt mà không nháy tải lại khung thanh bên.
- **Thất bại**: Nếu bộ điều hướng SPA gặp trang xuất tệp thiếu đánh dấu bỏ qua hoặc kịch bản trang đích có cú pháp nhạy cảm với phép biến đổi khai báo biến, trang có thể lỗi hiển thị hoặc rò rỉ bộ đếm nền chạy ngầm sau khi chuyển trang.

**n. Dữ liệu liên quan**
- Bảng `topics` và `users` (được truy xuất gián tiếp qua cầu nối mô-đun Đề tài và chính sách quản lý người dùng).

**o. Mối liên hệ với các chức năng khác**
- Dùng chung trên toàn bộ khung giao diện quản trị, trưởng khoa, thư ký, giảng viên và sinh viên cho tất cả các nhóm chức năng.
- Liên quan tới bộ tự làm mới dữ liệu bảng điều khiển (`FN-G18-01`) về vấn đề vòng đời bộ định thời khi chuyển trang bằng SPA.

**p. Kỹ thuật triển khai**
- Điểm cuối tìm kiếm phối hợp cầu nối liên mô-đun và lớp chính sách phân quyền để áp dụng ranh giới dữ liệu chặt chẽ, có kiểm thử bảo mật HTTP chuyên biệt.
- Lớp giao diện dùng JavaScript thuần chuẩn DOM gồm cơ chế hủy yêu cầu mạng cũ, gán văn bản thuần an toàn, API đồng bộ lịch sử trình duyệt, phân tích tài liệu HTML, bẫy tiêu điểm hộp thoại ARIA và lưu trữ cục bộ trình duyệt.

**q. Ý nghĩa thực tiễn**
Điểm cuối tìm kiếm toàn cục là hình mẫu tốt về gia cố RBAC và phòng chống XSS hai đầu máy chủ-máy khách. Tuy nhiên, cơ chế viết lại mã JavaScript bằng biểu thức chính quy và thiếu vòng đời hủy bộ đếm của bộ điều hướng SPA là điểm yếu kỹ thuật tiềm ẩn cần chuyển sang kiến trúc mô-đun ES hoặc hàm khởi tạo/hủy có kiểm soát.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Tìm kiếm toàn cục đa thực thể (đã gia cố phân quyền RBAC, kiểm tra độ dài UTF-8, chống XSS và có bài kiểm thử bảo mật xác nhận) cùng các mô-đun điều hướng SPA, điều khiển thanh bên đáp ứng và chủ đề giao diện đang hoạt động trên toàn hệ thống. Hạn chế thực tế cần lưu ý gồm: (1) điểm cuối tìm kiếm chưa kiểm tra lại trạng thái khóa/xóa tài khoản tức thời trong cơ sở dữ liệu và tạm đóng phạm vi tìm thông báo; (2) bộ điều hướng SPA dùng phép thay thế chuỗi khai báo biến cục bộ dễ gây lỗi ngữ nghĩa mã kịch bản trang con; (3) bộ điều hướng SPA tích tụ thẻ định kiểu CSS cũ, không hủy các bộ đếm định thời nền khi rời trang, và phụ thuộc phần mở rộng tệp tĩnh để nhận diện liên kết tải về; và (4) chưa có kiểm thử tự động kiểm chứng hành vi chuyển trang của các tệp JavaScript điều hướng/SPA.

**s. Bằng chứng mã nguồn**
- Tìm kiếm toàn cục:
  - `src/api/global_search.php` (dòng 1–42: dùng `isLoggedIn()` trả 401, ép GET trả 405, kiểm tra UTF-8 `2..256` trả 422, ủy quyền `TopicBridge::searchOpenTopics()`, kiểm tra `hasPermission('USER_MANAGE') && UserManagementPolicy::canManage()` và `canManageTarget()`, đóng phạm vi thông báo `VISIBILITY_SCOPE_UNAVAILABLE`).
  - `src/assets/js/global-search.js` (dòng 1–59: phím tắt `/`, debounce 300 ms, `AbortController`, dùng `textContent` và kiểm tra tiền tố URL cùng nguồn gốc).
- Điều hướng SPA, thanh bên và chủ đề:
  - `src/assets/js/spa-navigation.js` (dòng 1–298: đánh chặn nhấp liên kết trong `#sharedContent`, `pushState`, phát sự kiện `smartthesis:page-loaded`; lỗi regex `replace(/(^|[\r\n;{}])\s*(let|const)\s+/g, '$1var ')` tại dòng 124; thiếu dọn dẹp `<style>`/`<link>` và thiếu hủy `setInterval`).
  - `src/assets/js/sidebar.js` (dòng 1–151: drawer di động, ARIA focus trap, density toggle, lưu cuộn `sessionStorage`).
  - `src/assets/js/student-theme.js` (dòng 1–86: chủ đề sáng/tối `localStorage`, hiệu ứng cuộn `#studentNavbar`).
- Kiểm thử liên quan: `src/tests/test_defense_global_search_security.php` (43 dòng kiểm thử HTTP bảo mật và XSS cho `global_search.php`); chưa có kiểm thử cho `spa-navigation.js`, `sidebar.js`, `student-theme.js`.

---

### 8.5. Công cụ nền hỗ trợ phát triển, mô phỏng ERP, gieo dữ liệu và đánh giá hiệu năng nội bộ

**a. Mã chức năng**
- `FN-G20-05`: Công cụ nền hỗ trợ phát triển, mô phỏng ERP, gieo dữ liệu và đánh giá hiệu năng nội bộ
  - `FN-G20-05.1`: Điểm cuối API giả lập ERP và bộ mô phỏng đẩy dữ liệu Python
  - `FN-G20-05.2`: Tập lệnh gieo dữ liệu quy mô lớn và bổ sung dữ liệu hồ sơ điện tử
  - `FN-G20-05.3`: Tập lệnh đo hiệu năng ghép cặp AI, kiểm chứng vận hành AI cục bộ và lấy mã xác thực Google Drive

**b. Mô tả chức năng**
Chức năng tập hợp các công cụ phụ trợ phục vụ phát triển, kiểm thử tải, mô phỏng tích hợp và xác minh kỹ thuật được phát hiện trong cây mã nguồn: (1) điểm cuối giả lập máy chủ ERP sinh tới 2.000 bản ghi bằng thư viện Faker cùng tập lệnh Python đẩy lô dữ liệu; (2) hai tập lệnh gieo dữ liệu thử nghiệm cho CSDL (tạo 1.000 sinh viên/40 giảng viên/50 doanh nghiệp/400 đề tài hoặc bổ sung dữ liệu hồ sơ điện tử cho một số mã sinh viên cố định); (3) hai tập lệnh dòng lệnh đo hiệu năng dịch vụ gợi ý AI kèm dịch vụ ẩn danh dữ liệu; (4) tập lệnh CLI kiểm tra khả năng nhúng và vận hành AI trên tập dữ liệu tổng hợp; và (5) tiện ích lấy token OAuth Google Drive cho tài khoản hệ thống.

**c. Mục đích**
- Hỗ trợ kỹ sư phát triển tạo dữ liệu tổng hợp phục vụ kiểm thử tải, mô phỏng đồng bộ hệ thống ngoài (ERP) và đo thời gian đáp ứng AI.
- Kiểm tra nhanh kết nối mô hình AI Gemini trên tập ngữ liệu tổng hợp không đụng tới dữ liệu sản xuất.

**d. Tác nhân tham gia**
- **Kỹ sư phát triển / Quản trị kỹ thuật**: Chạy công cụ dòng lệnh để gieo dữ liệu trên cơ sở dữ liệu thử nghiệm, thiết lập token Drive hoặc chạy đo hiệu năng AI.
- **Hệ thống kiểm thử tự động / Môi trường giả lập**: Sinh dữ liệu đầu vào tổng hợp.

**e. Điều kiện trước**
- Các tập lệnh dòng lệnh chỉ được phép chạy trên môi trường phát triển hoặc cơ sở dữ liệu thử nghiệm được bảo vệ bởi cơ chế chống phá hủy (khi có tích hợp).
- Công cụ đánh giá AI yêu cầu khóa API và mô hình nhúng hợp lệ trên tập ngữ liệu tổng hợp mang tiền tố thử nghiệm (`SYN-%`).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Số lượng bản ghi giả lập (`count`) | Số nguyên | Không | Tham số truy vấn GET tại điểm cuối giả lập ERP | Giới hạn tối đa 2.000 bản ghi | Sinh danh sách sinh viên/nhân sự giả lập tiếng Việt |
| Cờ xác nhận môi trường thử nghiệm (`ALLOW_DESTRUCTIVE_TEST_DB=1`) | Biến môi trường | Có (với công cụ xóa/gieo lại dữ liệu chuẩn) | Biến môi trường dòng lệnh | Tên CSDL không phải `smart_thesis` và có hậu tố thử nghiệm | Chặn xóa nhầm dữ liệu thật |
| Chế độ kiểm chứng AI và cờ tập lệnh CLI | Tham số dòng lệnh | Có | Cửa sổ dòng lệnh máy chủ | Chỉ chạy ở chế độ giao diện dòng lệnh CLI; chỉ quét tiền tố tổng hợp thử nghiệm `SYN-%` | Thực thi smoke test, tái lập chỉ mục hoặc đo tải AI |

**g. Quy trình nghiệp vụ**
1. **Mô phỏng ERP**: Điểm cuối giả lập tạo mảng JSON dữ liệu sinh viên/doanh nghiệp giả lập khi nhận yêu cầu; tập lệnh mô phỏng Python đọc cấu hình cục bộ để đẩy lô sang API đồng bộ.
2. **Gieo dữ liệu**: Tập lệnh gieo dữ liệu hàng loạt kích hoạt lớp chắn CLI và bảo vệ dữ liệu phá hủy, xóa trống các bảng rồi chèn dữ liệu mẫu quy mô lớn; tập lệnh bổ sung hồ sơ điện tử chèn trực tiếp bản ghi chứng thực/bản quyền/mốc tiến độ cho các mã định danh cố định.
3. **Đo hiệu năng và lấy mã OAuth Drive**: Hai tập lệnh benchmark AI gọi dịch vụ ẩn danh dữ liệu và dịch vụ gợi ý AI cho mã sinh viên cố định rồi xuất thời gian thực thi qua console; công cụ lấy token Drive trao đổi mã xác thực OAuth để lưu tệp token; công cụ kiểm chứng AI CLI kiểm tra điều kiện môi trường tổng hợp trước khi gọi API Gemini.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Kỹ sư phát triển | Thực thi tập lệnh CLI (gieo dữ liệu, đo hiệu năng AI hoặc kiểm tra vận hành AI) | Kiểm tra giao diện thực thi là CLI (trả HTTP 404 hoặc thoát nếu gọi qua web ở các tệp đã bảo vệ) |
| 2 | Hệ thống | Kiểm tra điều kiện bảo vệ CSDL không phải môi trường sản xuất (trên các tập lệnh có gắn bảo vệ) | Cho phép tạo dữ liệu mẫu hoặc chạy kịch bản đo tải AI tổng hợp |
| 3 | Hệ thống | Thực thi sinh dữ liệu giả lập, gọi mô hình AI hoặc tính thời gian phản hồi | In báo cáo thống kê hoặc trạng thái hoàn tất ra cửa sổ dòng lệnh |

**i. Luồng thay thế**
- **Truy cập điểm cuối giả lập ERP qua HTTP**: Do không có lớp bảo vệ chặn, bất kỳ máy khách HTTP nào gửi yêu cầu tới đường dẫn giả lập ERP đều nhận ngay dữ liệu JSON giả lập mà không cần xác thực.

**j. Luồng ngoại lệ**
- **Lỗ hổng phơi nhiễm điểm cuối giả lập ERP ra mạng web** *(lỗi bảo mật ghi nhận trong mã nguồn)*: Điểm cuối giả lập ERP không kiểm tra đăng nhập, không có lớp chắn CLI và thư mục chứa tệp này không nằm trong danh sách thư mục bị chặn của cấu hình máy chủ web, cho phép khai thác tạo tải nặng hoặc nhầm lẫn với API thật trên máy chủ.
- **Tập lệnh gieo dữ liệu hàng loạt bị lỗi SQL ở bước chèn đăng ký** *(lỗi thực tế ghi nhận trong mã nguồn)*: Ở bước số 7, tập lệnh gieo dữ liệu cố chèn vào cột `type` của bảng `registrations` — cột này không tồn tại trong lược đồ cơ sở dữ liệu chính thức, làm kịch bản sập giữa chừng sau khi đã xóa sạch dữ liệu các bảng trước đó; đồng thời sử dụng mật khẩu tĩnh cố định cho các tài khoản mẫu (`[REDACTED]`).
- **Tập lệnh bổ sung hồ sơ điện tử thiếu hoàn toàn các lớp bảo vệ**: Tệp bổ sung dữ liệu hồ sơ điện tử gán cứng mã sinh viên (`1960`, `1969`), mã đăng ký (`764`, `765`) và mã thực tập (`20`), không có lệnh chặn giao diện web ngoài CLI, không kiểm tra đăng nhập và không gọi hàm bảo vệ chống xóa dữ liệu sản xuất — hiện chỉ được che chắn gián tiếp nhờ quy tắc máy chủ web chặn toàn thư mục chứa tập lệnh.
- **Mâu thuẫn cơ chế chạy ở công cụ lấy token Drive và lỗi cấu hình ở trình mô phỏng Python**: Công cụ lấy token Drive chặn truy cập qua web (trả về 404), nhưng phần mã bên trong lại dựa vào tham số truy vấn web và tên miền HTTP để hoàn tất luồng OAuth khiến đường dẫn web không hoạt động được; trình mô phỏng Python trỏ vào đường dẫn URL gốc cũ không còn khớp và bỏ qua tiêu đề xác thực khóa API.
- **Chi tiết nhỏ ở công cụ benchmark AI**: Một tập lệnh đo hiệu năng vẫn khởi tạo phiên làm việc web trong chế độ dòng lệnh dù đã khóa chặt bằng lớp chắn CLI.

**k. Quy tắc nghiệp vụ**
- `BR-G20-08`: Mọi công cụ gieo dữ liệu, đo hiệu năng nội bộ và mô phỏng phát triển tuyệt đối không được phép truy cập qua giao thức HTTP công khai hoặc chạy làm hỏng dữ liệu trên cơ sở dữ liệu sản xuất.
- `BR-G20-09`: Mọi tệp dữ liệu tổng hợp phục vụ kiểm thử vận hành AI phải được đánh dấu nhận diện rõ ràng (tiền tố `SYN-%`) và tách biệt khỏi dữ liệu sinh viên thật.

**l. Dữ liệu đầu ra**
- Phản hồi JSON tối đa 2.000 bản ghi giả lập (điểm cuối giả lập ERP).
- Các bản ghi dữ liệu mẫu trong CSDL thử nghiệm, số liệu thời gian đo hiệu năng AI trên console hoặc tệp token xác thực Google Drive.

**m. Điều kiện sau**
- **Thành công**: Môi trường phát triển có dữ liệu mẫu hoặc số liệu đo hiệu năng phục vụ đánh giá kỹ thuật mà không ảnh hưởng dữ liệu thật.
- **Thất bại**: Chạy tập lệnh gieo dữ liệu hàng loạt làm mất dữ liệu cũ và lỗi SQL ở bước tạo đăng ký; điểm cuối giả lập ERP vẫn trả dữ liệu qua HTTP nếu không chặn cấu hình máy chủ web.

**n. Dữ liệu liên quan**
- Đọc/ghi trực tiếp trên các bảng `users`, `enterprises`, `topics`, `registrations`, `enterprise_internships`, `thesis_milestones`, `trust_timestamps`, `copyright_registrations` tùy từng công cụ.

**o. Mối liên hệ với các chức năng khác**
- Sử dụng lớp bảo vệ dữ liệu phá hủy và lớp chắn CLI ở Nhóm 19 (`FN-G19-05`).
- Kiểm tra hiệu năng cho dịch vụ gợi ý AI và ẩn danh dữ liệu thuộc Nhóm 14.
- *(Ghi chú đối chiếu chéo từ rà soát mã nguồn)*: Điểm cuối tiếp nhận sinh viên doanh nghiệp thuộc Nhóm 5 (`FN-G05-05`) đã được kiểm tra thực tế và xác nhận vẫn thiếu kiểm tra vai trò Doanh nghiệp, thiếu kiểm tra CSRF và thiếu kiểm tra quyền sở hữu doanh nghiệp (đường dẫn chi tiết ghi nhận tại mục bằng chứng mã nguồn và bảng sai lệch cuối nhóm).

**p. Kỹ thuật triển khai**
- Sử dụng thư viện sinh dữ liệu giả lập tiếng Việt trên PHP, kịch bản Python gửi HTTP hàng loạt và bộ công cụ CLI độc lập chạy trực tiếp trên kết nối CSDL chuẩn.

**q. Ý nghĩa thực tiễn**
Đây là tập công cụ hỗ trợ nghiên cứu, trình diễn và đo kiểm hiệu năng nội bộ cần thiết trong giai đoạn xây dựng hệ thống. Việc phân loại rành mạch và cách ly hoặc gỡ bỏ điểm cuối giả lập khỏi môi trường triển khai chính thức là bước bắt buộc để giữ sạch bề mặt tấn công của ứng dụng.

**r. Trạng thái triển khai**
`Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`

Toàn bộ nhóm công cụ này chỉ phục vụ mục đích sinh dữ liệu giả lập, mô phỏng hệ thống ngoài, đo hiệu năng phát triển và chạy thử nghiệm nội bộ, không phải tính năng nghiệp vụ sản xuất cho người dùng cuối; đồng thời bản thân các công cụ này còn nhiều khiếm khuyết kỹ thuật như điểm cuối giả lập ERP chưa bị chặn qua HTTP, tập lệnh gieo dữ liệu hàng loạt lỗi cột không tồn tại, tập lệnh bổ sung hồ sơ điện tử thiếu kiểm tra CLI và thiếu rào cản bảo vệ dữ liệu sản xuất, công cụ lấy token Drive xung đột giữa lớp chắn CLI với luồng callback HTTP, và trình mô phỏng Python trỏ đường dẫn cũ thiếu khóa xác thực.

**s. Bằng chứng mã nguồn**
- Điểm cuối giả lập ERP mở HTTP: `src/api_mock/erp_api.php` (dòng 1–23) và `src/api_mock/ErpMockProvider.php` (dòng 1–63: dùng Faker `vi_VN`, tối đa 2.000 bản ghi; thiếu xác thực, thiếu CLI guard và không bị chặn trong `src/.htaccess`).
- Trình mô phỏng Python ERP: `src/scripts/erp_simulator/simulator.py` (dòng 1–150: trỏ `http://localhost/ThesisWeb/api/v1/sync_erp.php`, `send_batch()` thiếu `X-API-Key`).
- Tập lệnh gieo dữ liệu:
  - `src/scripts/massive_seeder.php` (dòng 1–232: có `PHP_SAPI !== 'cli'` và `require_destructive_db_guard()`, mật khẩu mẫu tĩnh `[REDACTED]`, gãy ở bước 7 do chèn cột không tồn tại `type` vào bảng `registrations`).
  - `src/scripts/complete_eprofile_data.php` (dòng 1–165: thiếu CLI guard, thiếu xác thực và thiếu `require_destructive_db_guard()`, gán cứng ID sinh viên `1960`/`1969`, đăng ký `764`/`765`, thực tập `20`; chỉ được che chắn gián tiếp qua `src/.htaccess` và `src/scripts/.htaccess`).
- Đo hiệu năng AI và tiện ích Drive/AI CLI:
  - `src/api/bench_endpoint.php` (dòng 1–49) và `src/api/ai_suggest_bench.php` (dòng 1–62): đều có `if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }`, cố định sinh viên `74`; `ai_suggest_bench.php` gọi `session_start()` trong CLI.
  - `src/get_drive_token.php` (dòng 1–56: chặn `PHP_SAPI !== 'cli'` trả 404 nhưng logic bên trong phụ thuộc `$_GET['code']` và `$_SERVER['HTTP_HOST']`).
  - `src/scripts/ai/product_runtime.php` (dòng 1–122: chặn non-CLI mã thoát 77, ép ngữ liệu `SYN-%` và chặn DB sản xuất `smart_thesis`).
- Đối chiếu chéo ngoài phạm vi nhóm: `src/api/onboard_student.php` (dòng 1–39, thuộc `FN-G05-05`: thiếu `checkRoles('enterprise')`, thiếu kiểm tra CSRF và thiếu kiểm tra quyền sở hữu doanh nghiệp).
- Kiểm thử liên quan: không có bài kiểm thử tự động riêng cho nhóm công cụ thử nghiệm này.

---

## Tổng kết nhóm 20

### Bảng tổng kết trạng thái triển khai

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai |
| :--- | :--- | :---: | :--- |
| `FN-G20-01` | Quản lý thành tích nghiên cứu khoa học của sinh viên (TP2) | 2 | Đã triển khai nhưng còn hạn chế |
| `FN-G20-02` | Lưu trữ phỏng vấn và lý do rời đơn vị thực tập | 0 | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G20-03` | Cổng thông tin công khai và giới thiệu hệ thống | 2 | Đã triển khai nhưng còn hạn chế |
| `FN-G20-04` | Tìm kiếm toàn cục đa thực thể và điều hướng SPA phía máy khách | 2 | Đã triển khai nhưng còn hạn chế |
| `FN-G20-05` | Công cụ nền hỗ trợ phát triển, mô phỏng ERP, gieo dữ liệu và đánh giá hiệu năng nội bộ | 3 | Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm |
| **Tổng cộng** | **5 chức năng** | **9** | **3 Đã triển khai nhưng còn hạn chế; 1 Đang triển khai hoặc chưa hoàn chỉnh; 1 Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm** |

### Danh sách sai lệch thực tế giữa tài liệu, giao diện và mã nguồn/CSDL

1. **Thành tích nghiên cứu khoa học thiếu luồng phê duyệt trạng thái và liên kết minh chứng bị gãy (`FN-G20-01`)**: `src/student/research-achievements.php` không có điểm cuối duyệt tương ứng ở phía Giảng viên/Quản trị nên cột `research_achievements.status` luôn dừng ở `'pending'`; đồng thời dòng 182 chỉ render liên kết `http(s)://`, làm mọi tệp tải lên nhận con trỏ `gdrive://...` từ `DocumentService` bị biến thành liên kết chết `href="#"`; ngoài ra biểu mẫu bỏ qua hồ sơ thực tập `enterprise_internships` dù bảng có khóa ngoại `internship_id`.
2. **Bảng `exit_interviews` hoàn toàn chỉ ghi một chiều (`FN-G20-02`)**: `SqlInternshipTransitionRepository::recordExitInterview()` lưu dữ liệu phỏng vấn rời doanh nghiệp khi đổi đơn vị thực tập, nhưng toàn bộ `src/` không có bất kỳ câu lệnh đọc, giao diện xem hay thống kê cảnh báo doanh nghiệp nào khai thác bảng này.
3. **Trang chủ công khai bỏ sót điều hướng vai trò Doanh nghiệp và còn tệp nguyên mẫu lỗi thời (`FN-G20-03`)**: `src/index.php` (dòng 4–22) thiếu nhánh `case 'enterprise'` trong khối tự động chuyển hướng sau đăng nhập; tệp `src/landing_pro.html` vẫn nằm công khai với thông tin sai công nghệ (`Laravel`, `Magic Link`), tên giữ chỗ `"Rất Phúc"` và nút trỏ `#`.
4. **Hạn chế kỹ thuật ở tìm kiếm toàn cục và bộ điều hướng SPA (`FN-G20-04`)**: `src/api/global_search.php` kiểm tra `isLoggedIn()` thay vì `checkLogin()` nên không phát hiện tài khoản bị đình chỉ giữa phiên; `src/assets/js/spa-navigation.js` dùng biểu thức chính quy đổi `let`/`const` thành `var` (dòng 124), không dọn CSS tích tụ và không hủy `setInterval` (như vòng làm mới 45 giây của bảng điều khiển) khi chuyển trang.
5. **Bề mặt rủi ro tại các công cụ giả lập và gieo dữ liệu (`FN-G20-05`)**: `src/api_mock/erp_api.php` cho phép gọi trực tiếp qua HTTP mà không xác thực hay bị `.htaccess` chặn; `src/scripts/complete_eprofile_data.php` thiếu cả CLI guard lẫn `require_destructive_db_guard()`; `src/scripts/massive_seeder.php` gãy ở bước 7 do chèn cột `type` không tồn tại trên bảng `registrations`; `src/get_drive_token.php` có xung đột giữa CLI guard 404 và logic đọc callback web `$_GET['code']`; `src/scripts/erp_simulator/simulator.py` gọi đường dẫn `/ThesisWeb/` không kèm `X-API-Key`.
6. **Ghi nhận đối chiếu bổ sung cho tệp ngoài phạm vi (`FN-G05-05`)**: Kiểm tra trực tiếp `src/api/onboard_student.php` (dòng 1–39, thuộc Nhóm 5) xác nhận điểm cuối tiếp nhận sinh viên B2B này vẫn thiếu `checkRoles('enterprise')`, thiếu kiểm tra CSRF và thiếu kiểm tra quyền sở hữu doanh nghiệp.
