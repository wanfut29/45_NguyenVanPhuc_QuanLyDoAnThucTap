# Nhóm 07: Quản lý Tiến độ Thực hiện

Tài liệu này phân tích đặc tả chức năng dựa trên khảo sát trực tiếp mã nguồn hệ thống Smart-Thesis đối với phân hệ theo dõi và giám sát tiến độ thực hiện đồ án/thực tập (Nhóm 07), bao gồm các chức năng từ `FN-G07-01` đến `FN-G07-04`.

---

### 8.1. Khởi tạo khung tuần và sinh viên nộp nhật ký, báo cáo tiến độ tuần

**a. Mã chức năng**
`FN-G07-01` (Liên kết: `UC-SUB-02`, `CAP-06`, `CAP-09`)
- **Chức năng con:** `FN-G07-01.1` (Khởi tạo khung 15 tuần báo cáo tiến độ); `FN-G07-01.2` (Sinh viên nộp báo cáo tiến độ tuần đồ án); `FN-G07-01.3` (Nộp nhật ký thực tập B2B hoặc truyền thống kèm mã QR ngoại tuyến)

**b. Mô tả chức năng**
Chức năng gồm hai giai đoạn: tự động khởi tạo sẵn khung 15 tuần báo cáo tiến độ ngay khi giảng viên phê duyệt đăng ký đề tài cho sinh viên; và cho phép sinh viên nộp báo cáo tiến độ hằng tuần tách biệt theo hai loại hình — sinh viên làm đồ án tốt nghiệp nộp tại màn hình nộp bài khóa luận kèm tùy chọn tải tệp đính kèm, còn sinh viên thực tập (doanh nghiệp B2B hoặc thực tập truyền thống) nộp tại màn hình nhật ký thực tập kèm tính năng hiển thị mã QR cá nhân phục vụ điểm danh ngoại tuyến.

**c. Mục đích**
Thiết lập nhịp độ báo cáo định kỳ bắt buộc qua từng tuần học kỳ, lưu giữ minh chứng quá trình thực hiện đề tài hoặc thực tập làm cơ sở đánh giá chuyên cần và làm điều kiện xét bảo vệ.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`), Hệ thống (tự động khởi tạo khung tuần khi duyệt đăng ký).
- Tác nhân phụ: Giảng viên hướng dẫn (`lecturer` — kích hoạt sự kiện duyệt đăng ký).

**e. Điều kiện trước**
- Sinh viên có đăng ký đề tài ở trạng thái đã duyệt hoặc đang thực hiện, hoặc có hồ sơ thực tập doanh nghiệp ở trạng thái đã duyệt hoặc đang thực tập (được khởi tạo ngày bắt đầu và ngày kết thúc).
- Sinh viên không bị khóa ở giai đoạn trước bảo vệ (kiểm tra áp dụng tại hai trang giao diện nộp bài và nhật ký của sinh viên).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ đăng ký hoặc thực tập | Số nguyên dương | Có | Phiên đăng ký của sinh viên | Thuộc quyền sở hữu của sinh viên | Liên kết nhật ký với hồ sơ đồ án hoặc thực tập |
| Số thứ tự tuần | Số nguyên dương | Có | Giao diện chọn tuần | Từ 1 đến 15; với thực tập B2B phải không vượt quá số tuần đã trôi qua từ ngày bắt đầu | Định danh tuần báo cáo |
| Nội dung công việc lý thuyết / nghiên cứu | Văn bản | Có | Biểu mẫu sinh viên | Chuỗi văn bản không rỗng | Báo cáo tiến độ phần tài liệu hoặc công việc trong tuần |
| Nội dung sản phẩm / thực hành | Văn bản | Không | Biểu mẫu sinh viên | Chuỗi văn bản tự do | Kết quả sản phẩm, mã nguồn hoặc đầu việc hoàn thành |
| Tệp minh chứng đính kèm | Tệp nhị phân | Không | Tải lên từ thiết bị | Đồ án dùng bộ lọc định dạng tài liệu/nén <= 50 MB; thực tập truyền thống bỏ qua kiểm tra định dạng/kích thước | Tệp báo cáo hoặc sản phẩm minh chứng tuần |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Chống giả mạo yêu cầu nộp báo cáo |

**g. Quy trình nghiệp vụ**
Khi giảng viên phê duyệt đơn đăng ký đề tài, ca sử dụng khởi tạo tuần tự động chèn 15 bản ghi tuần ở trạng thái chờ xử lý cho hồ sơ đó. Trong quá trình học kỳ, sinh viên đồ án truy cập màn hình nộp báo cáo tuần để chọn tuần từ 1 đến 15, điền nội dung và tải lên tệp đính kèm qua cầu nối nộp bài (lưu cục bộ bằng bộ tiếp hợp lưu trữ, cập nhật hoặc thêm bản ghi tuần và đặt lại trạng thái chờ giảng viên xem xét). Đối với sinh viên thực tập, màn hình nhật ký thực tập chặn truy cập của sinh viên đồ án; nếu sinh viên thuộc chương trình thực tập B2B, dữ liệu không cho phép đính kèm tệp và chỉ được gửi một lần mỗi tuần qua lớp điều phối quy trình thực tập doanh nghiệp (có kiểm tra thời gian hợp lệ, chưa khóa sổ và số tuần hợp lệ theo thời điểm thực tế); nếu là thực tập truyền thống, màn hình chèn hoặc cập nhật trực tiếp vào bảng báo cáo tuần và đẩy tệp lên kho lưu trữ đám mây. Trên trang nhật ký của sinh viên B2B còn hiển thị mã QR điểm danh được sinh hoàn toàn ngoại tuyến bằng thư viện nội bộ (đã khắc phục rò rỉ ra dịch vụ sinh QR bên ngoài ở đợt chỉnh sửa gần nhất).

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Hệ thống | Nhận sự kiện giảng viên phê duyệt đăng ký đề tài | Chèn sẵn 15 dòng báo cáo tuần trạng thái chờ cho hồ sơ đăng ký vừa duyệt |
| 2 | Sinh viên | Truy cập trang nộp báo cáo đồ án hoặc trang nhật ký thực tập (nếu đúng loại hình) | Kiểm tra khóa giai đoạn bảo vệ, hiển thị lịch sử các tuần và sinh mã QR ngoại tuyến (với B2B) |
| 3 | Sinh viên | Chọn tuần, nhập nội dung báo cáo và đính kèm tệp (nếu có) rồi nhấn gửi | Kiểm tra mã thông báo bảo vệ phiên CSRF và loại hình thực hiện |
| 4 | Hệ thống | Gọi ca sử dụng nộp báo cáo tuần (đồ án) hoặc luồng thực tập B2B / thực tập truyền thống | Kiểm tra ràng buộc tuần, lưu tệp (nếu hợp lệ), chèn hoặc cập nhật bản ghi nhật ký |
| 5 | Hệ thống | Hoàn tất lưu dữ liệu báo cáo tuần | Cập nhật giao diện danh sách các tuần đã nộp kèm trạng thái chờ phản hồi |

**i. Luồng thay thế**
- Trường hợp sinh viên đồ án nộp bổ sung hoặc chỉnh sửa lại báo cáo tuần chưa bị khóa: hệ thống cập nhật đè nội dung, thay đổi tệp mới nếu có và đưa trạng thái tuần về chờ duyệt để giảng viên kiểm tra lại.
- Trường hợp sinh viên thực tập truyền thống gửi báo cáo tuần kèm tệp: máy chủ tải tệp thẳng lên Google Drive qua dịch vụ tài liệu cũ thay vì bộ tiếp hợp lưu trữ cục bộ.

**j. Luồng ngoại lệ**
- Rủi ro bảo mật tải tệp ở nhánh thực tập truyền thống: trình xử lý trên trang nhật ký gọi tải thẳng tệp đính kèm lên lưu trữ đám mây mà không hề kiểm tra danh sách phần mở rộng cho phép, chữ ký kiểu MIME thật hay giới hạn dung lượng tệp.
- Mặc dù giao diện nhật ký sinh viên đã chuyển sang sinh mã QR ngoại tuyến an toàn, đường dẫn đích nhúng trong mã QR lại trỏ tới trang quét QR của doanh nghiệp vốn đang bị khóa cứng trả mã lỗi HTTP 403 (`FN-G05-05`), khiến mã QR không thể sử dụng thực tế để quét tiếp nhận hay điểm danh.
- Ca sử dụng nộp báo cáo tuần cho đồ án đọc toàn bộ nội dung tệp tối đa 50 MB vào bộ nhớ đệm chuỗi PHP trước khi ghi xuống kho lưu trữ cục bộ, tiềm ẩn nguy cơ tràn bộ nhớ khi tải đồng thời.
- Lược đồ cơ sở dữ liệu hiện thiếu ràng buộc duy nhất cặp mã đăng ký và số thứ tự tuần ở bảng báo cáo tuần truyền thống, và giao diện nhật ký sinh viên nhúng nhầm tệp chân trang quản trị gây vỡ cấu trúc HTML.

**k. Quy tắc nghiệp vụ**
- `BR-G07-01`: Mỗi đồ án được thiết lập tối đa 15 tuần báo cáo theo khung học kỳ chuẩn.
- `BR-G07-02`: Sinh viên đồ án không được nộp nhật ký thực tập doanh nghiệp và ngược lại, hệ thống tự động điều hướng chéo về đúng màn hình theo loại hình đề tài.
- `BR-G07-03`: Với thực tập B2B, chỉ cho phép nộp nhật ký cho tuần không vượt quá số tuần đã diễn ra tính từ ngày bắt đầu kỳ thực tập, trong phạm vi trước ngày kết thúc và khi kỳ thực tập chưa bị khóa sổ; mỗi tuần chỉ được nộp một lần.
- `BR-G07-04`: Mã QR hiển thị trên trang nhật ký phải được kết xuất hoàn toàn nội bộ tại máy chủ, tuyệt đối không gửi token hay định danh qua dịch vụ tạo ảnh bên ngoài.

**l. Dữ liệu đầu ra**
- 15 bản ghi khung tuần khi duyệt đăng ký và bản ghi chi tiết từng tuần (`report_paper`, `report_product`, `file_path`, `status`).
- Ảnh mã QR dạng chuỗi dữ liệu Base64 sinh ngoại tuyến hiển thị cho sinh viên B2B.

**m. Điều kiện sau**
- Bản ghi tuần tương ứng trong bảng báo cáo tuần truyền thống hoặc bảng báo cáo tuần doanh nghiệp lưu trạng thái chờ duyệt (`pending`), sẵn sàng cho giảng viên và mentor doanh nghiệp phản hồi.

**n. Dữ liệu liên quan**
- Bảng `weekly_reports`: khóa chính `id`, khóa ngoại `registration_id` tham chiếu `registrations(id)`, cột `week_number`, `report_paper`, `report_product`, `file_path`, `status`, `lecturer_comment`, `plagiarism_score`, `integrity_report_url` (thiếu ràng buộc duy nhất theo cặp đăng ký và tuần).
- Bảng `enterprise_weekly_reports`: khóa chính `id`, khóa ngoại `internship_id` tham chiếu `enterprise_internships(id)`, gồm `week_number`, `report_paper`, `report_product`, `status`, `lecturer_comment`, `company_comment`, `enterprise_verified_status`.

**o. Mối liên hệ với các chức năng khác**
- Khởi tạo khung tuần gắn chặt với sự kiện phê duyệt đăng ký đề tài (Nhóm quản lý đăng ký).
- Tạo nguồn dữ liệu cho giảng viên và mentor doanh nghiệp thẩm định (`FN-G07-02`), cho dịch vụ nhắc nhở hạn nộp (`FN-G07-03`), cho mô-đun phân tích sức khỏe tiến độ (`FN-G07-04`) và cho API quét đạo văn tuần (`FN-G08-04`).
- Mã QR sinh ra liên kết về cổng quét QR doanh nghiệp tại `FN-G05-05`.

**p. Kỹ thuật triển khai**
Chức năng vận hành song song hai kiến trúc: luồng nộp báo cáo tuần đồ án đã chuẩn hóa qua cầu nối nộp bài và ca sử dụng sử dụng kho lưu trữ cục bộ; luồng thực tập B2B dùng lớp điều phối quy trình doanh nghiệp; trong khi luồng thực tập truyền thống vẫn viết câu lệnh SQL trực tiếp ngay trong tệp giao diện trình bày và phụ thuộc dịch vụ tải lên đám mây cũ không qua kiểm định tệp. Điểm tích cực đã được xác minh là trang nhật ký sinh viên đã thay thế thành công lời gọi dịch vụ sinh QR ngoài bằng thư viện tạo ảnh QR nội bộ ngoại tuyến.

**q. Ý nghĩa thực tiễn**
Số hóa toàn bộ sổ nhật ký hướng dẫn hằng tuần thay thế sổ tay giấy, giúp theo dõi sát sao tiến độ của sinh viên và cung cấp minh chứng quá trình khi xét điều kiện bảo vệ.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cả ba luồng (khởi tạo 15 tuần tự động, nộp báo cáo tuần đồ án và nộp nhật ký thực tập B2B/truyền thống) đều hoạt động trong mã nguồn thực tế kèm cải tiến tạo QR ngoại tuyến đã được xác minh; tuy nhiên vẫn còn các hạn chế đáng kể: nhánh tải tệp của thực tập truyền thống hoàn toàn thiếu kiểm tra MIME và dung lượng; mã QR ngoại tuyến trỏ tới trang quét QR đang bị khóa HTTP 403; ca sử dụng đồ án nạp toàn bộ tệp lớn vào RAM; thiếu ràng buộc duy nhất tuần ở bảng cơ sở dữ liệu; và trang nhật ký nhúng nhầm chân trang quản trị.

**s. Bằng chứng mã nguồn**
- Giao diện sinh viên: `src/student/submissions.php` (dòng 1–685 nộp báo cáo tuần đồ án), `src/student/logbook.php` (dòng 1–451; dòng 8–9, 174–176 sử dụng `DocumentVerificationReference::safeOrigin()` và `SimpleQR::getBase64($qr_url)` sinh QR ngoại tuyến; dòng 11 kiểm tra `checkDefensePhaseLock()`; dòng 63–74 upload thực tập truyền thống thiếu kiểm tra tệp qua `DocumentService::uploadToCloudStorage`; dòng 404 nhúng nhầm `../includes/footer.php`).
- Ca sử dụng, thực thể và hạ tầng: `src/modules/Submission/Application/InitializeWeeklyReports.php` (dòng 1–42; được gọi tại `src/lecturer/registrations.php:45`), `src/modules/Submission/Application/SubmitWeeklyReport.php` (dòng 1–170; dòng 95–107 đọc file tối đa 50 MB vào RAM), `src/modules/Submission/Domain/WeeklyReport.php` (dòng 1–190), `src/modules/Submission/Domain/WeeklyReportStatus.php` (dòng 1–69), `src/modules/Submission/Infrastructure/SqlWeeklyReportRepository.php` (dòng 1–143), `src/modules/Registration/Infrastructure/SqlEnterpriseInternshipWorkflow.php` (phương thức `log()`).
- Kiểm thử liên quan: `src/tests/test_submission_module.php` (Phần 2 và Phần 4).

---

### 8.2. Giảng viên và Mentor doanh nghiệp phản hồi, xác nhận nhật ký tuần

**a. Mã chức năng**
`FN-G07-02` (Liên kết: `UC-SUB-04`, `UC-ENT-05`, `CAP-06`, `CAP-09`)
- **Chức năng con:** `FN-G07-02.1` (Giảng viên duyệt báo cáo tuần truyền thống và B2B); `FN-G07-02.2` (Doanh nghiệp bình luận và thẩm định nhật ký thực tập); `FN-G07-02.3` (Ghi nhận phản hồi hướng dẫn định kỳ)

**b. Mô tả chức năng**
Chức năng cho phép giảng viên hướng dẫn xem danh sách nhật ký và báo cáo tuần của sinh viên (bao gồm cả sinh viên đồ án truyền thống và sinh viên thực tập B2B), phê duyệt hoặc yêu cầu hoàn thiện lại kèm nhận xét chuyên môn; đồng thời cho phép cán bộ doanh nghiệp xem nhật ký tuần của thực tập sinh tại công ty mình và gửi nhận xét đồng hướng dẫn, cũng như hỗ trợ ghi nhận nhật ký phản hồi hướng dẫn qua tầng ứng dụng hỗ trợ hướng dẫn.

**c. Mục đích**
Thiết lập sự tương tác phản hồi thường xuyên giữa người hướng dẫn học thuật, người hướng dẫn tại doanh nghiệp và sinh viên; xác thực tính trung thực của công việc hằng tuần ngay trong quá trình thực tập.

**d. Tác nhân tham gia**
- Tác nhân chính: Giảng viên hướng dẫn (`lecturer`), Tài khoản doanh nghiệp (`enterprise`).
- Tác nhân phụ: Sinh viên (`student`), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Sinh viên đã nộp báo cáo tuần trong bảng báo cáo tuần truyền thống hoặc bảng báo cáo tuần doanh nghiệp.
- Giảng viên chỉ được phép phản hồi cho sinh viên thuộc đề tài mình trực tiếp hướng dẫn; tài khoản doanh nghiệp phải vượt qua kiểm tra ngữ cảnh đại diện hợp lệ và chỉ thao tác với thực tập sinh thuộc doanh nghiệp mình.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã bản ghi báo cáo tuần | Số nguyên dương | Có | Biểu mẫu giao diện giảng viên hoặc doanh nghiệp | Tồn tại bản ghi hợp lệ thuộc phạm vi hướng dẫn | Định danh tuần báo cáo cần phản hồi |
| Loại hình báo cáo | Chuỗi liệt kê | Khi GV xử lý | Tham số ẩn biểu mẫu giảng viên | Báo cáo truyền thống hoặc báo cáo B2B doanh nghiệp | Phân luồng xử lý bảng tương ứng |
| Trạng thái đánh giá của giảng viên | Chuỗi liệt kê | Khi GV duyệt | Nút chọn trạng thái trên giao diện giảng viên | Đã duyệt hoặc cần chỉnh sửa / từ chối | Kết luận của giảng viên về báo cáo tuần |
| Nhận xét của giảng viên | Văn bản | Không | Ô nhập nhận xét trên giao diện giảng viên | Chuỗi văn bản tự do | Phản hồi chuyên môn gửi cho sinh viên |
| Nhận xét của mentor doanh nghiệp | Văn bản | Khi DN góp ý | Biểu mẫu trên cổng doanh nghiệp | Chuỗi không rỗng, thuộc doanh nghiệp hợp lệ | Đánh giá của người hướng dẫn doanh nghiệp |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Chống giả mạo yêu cầu phản hồi |

**g. Quy trình nghiệp vụ**
Tại cổng giảng viên, màn hình quản lý báo cáo truy vấn tổng hợp danh sách báo cáo tuần từ cả hai nguồn (báo cáo đồ án/thực tập truyền thống và báo cáo B2B), lọc theo phạm vi giảng viên đang đăng nhập. Khi giảng viên gửi phản hồi đối với báo cáo truyền thống, cầu nối nộp bài gọi ca sử dụng thẩm định báo cáo tuần thực thi kiểm tra sở hữu và lưu trạng thái kèm nhận xét; đối với báo cáo B2B, mã xử lý trên giao diện cập nhật thẳng trạng thái và nhận xét giảng viên qua SQL trực tiếp kèm thông báo cho sinh viên. Tại cổng doanh nghiệp, cán bộ doanh nghiệp mở trang danh sách nhật ký thực tập sinh, xem nội dung báo cáo từng tuần và gửi nhận xét công ty qua lớp điều phối quy trình thực tập doanh nghiệp (riêng điểm cuối AJAX xác nhận trạng thái mentor cũ đã bị vô hiệu hóa hoàn toàn). Ngoài ra, phân hệ hỗ trợ hướng dẫn cung cấp ca sử dụng ghi nhận phản hồi hướng dẫn nhưng chỉ nối ở tầng ứng dụng.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giảng viên / Doanh nghiệp | Truy cập danh sách nhật ký tuần của sinh viên thuộc phạm vi phụ trách | Nạp dữ liệu báo cáo tuần kèm bộ lọc trạng thái và thông tin sinh viên |
| 2 | Giảng viên | Chọn trạng thái duyệt hoặc yêu cầu sửa lại, nhập nhận xét và nhấn lưu | Gọi ca sử dụng thẩm định báo cáo tuần (với báo cáo thường) hoặc cập nhật SQL trực tiếp (với B2B) và đẩy thông báo |
| 3 | Doanh nghiệp | Nhập nhận xét cho một tuần báo cáo của thực tập sinh và gửi biểu mẫu | Kiểm tra ngữ cảnh đại diện doanh nghiệp và lưu nhận xét doanh nghiệp vào bảng báo cáo tuần B2B |
| 4 | Hệ thống | Hoàn tất lưu nhận xét và trạng thái vào cơ sở dữ liệu | Hiển thị trạng thái mới và nội dung phản hồi cho sinh viên xem lại |

**i. Luồng thay thế**
- Trường hợp yêu cầu được gửi tới điểm cuối AJAX xác nhận nhật ký của mentor cũ: máy chủ trả mã lỗi HTTP 404 do điểm cuối này đã bị đóng ngừng sử dụng.

**j. Luồng ngoại lệ**
- Mất khả năng xác thực trạng thái xác nhận chính thức của mentor doanh nghiệp: trình xử lý trên trang nhật ký thực tập sinh của doanh nghiệp hiện chỉ cập nhật cột nhận xét công ty, hoàn toàn không cập nhật cột trạng thái xác nhận của doanh nghiệp hay thời điểm xác nhận, trong khi điểm cuối AJAX vốn làm nhiệm vụ xác nhận trạng thái đó đã bị tắt HTTP 404. Đồng thời danh sách lịch sử điểm danh trên trang này cố định rỗng do cổng điểm danh đã đóng.
- Tồn tại sự bất đối xứng kiến trúc tại trang báo cáo của giảng viên: báo cáo truyền thống đi qua cầu nối và ca sử dụng chuẩn mực, nhưng báo cáo B2B vẫn chạy câu lệnh cập nhật SQL trực tiếp ngay trong tệp giao diện trình bày dài hơn 1.500 dòng.
- Trên giao diện của giảng viên có nút tải/xem tệp đính kèm bằng liên kết proxy hoặc dẫn tới báo cáo quét mã nguồn chưa tồn tại khi có URL quét cũ.

**k. Quy tắc nghiệp vụ**
- `BR-G07-05`: Giảng viên chỉ được phép xem và phản hồi báo cáo tuần của sinh viên mà mình được phân công hướng dẫn.
- `BR-G07-06`: Doanh nghiệp chỉ được phép phản hồi nhật ký tuần của thực tập sinh đang thuộc doanh nghiệp đã ủy quyền cho tài khoản đại diện.
- `BR-G07-07`: Nhận xét của doanh nghiệp và trạng thái duyệt của giảng viên là hai chiều độc lập trên cùng một tuần báo cáo B2B.

**l. Dữ liệu đầu ra**
- Trạng thái duyệt tuần và nhận xét của giảng viên trên giao diện sinh viên và giảng viên.
- Nhận xét đồng hướng dẫn của doanh nghiệp trên bản ghi báo cáo tuần B2B.
- Thông báo nội bộ gửi tới sinh viên sau khi giảng viên phản hồi.

**m. Điều kiện sau**
- Nếu giảng viên phản hồi, cột trạng thái và nhận xét giảng viên được lưu bền vững; nếu doanh nghiệp phản hồi, cột nhận xét công ty được lưu nhưng cột cờ xác nhận và dấu thời gian xác nhận của doanh nghiệp vẫn giữ nguyên giá trị ban đầu chưa đổi.

**n. Dữ liệu liên quan**
- Bảng `weekly_reports`: cập nhật `status`, `lecturer_comment`.
- Bảng `enterprise_weekly_reports`: cập nhật `status`, `lecturer_comment` (từ giảng viên) và `company_comment` (từ doanh nghiệp); các cột `enterprise_verified_status`, `enterprise_comment`, `verified_at` hiện không được luồng giao diện hoạt động cập nhật.

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ dữ liệu báo cáo tuần do sinh viên nộp tại `FN-G07-01`.
- Là đầu vào tín hiệu tương tác cho chức năng phân tích sức khỏe tiến độ (`FN-G07-04`).

**p. Kỹ thuật triển khai**
Phần phản hồi báo cáo tuần truyền thống áp dụng mô hình ca sử dụng tách lớp thuộc mô-đun Nộp bài kết hợp bảo vệ IDOR dựa trên mã giảng viên; phần phản hồi của doanh nghiệp gọi qua lớp điều phối quy trình thực tập doanh nghiệp kèm kiểm soát ngữ cảnh đại diện; trong khi nhánh giảng viên phản hồi báo cáo B2B và điểm cuối AJAX cũ vẫn mang dấu tích mã kế thừa xử lý SQL trực tiếp hoặc đã bị vô hiệu hóa.

**q. Ý nghĩa thực tiễn**
Đảm bảo vòng phản hồi liên tục giữa nhà trường và doanh nghiệp trong suốt thời gian sinh viên thực tập hoặc làm đồ án, nâng cao chất lượng kèm cặp sinh viên.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cả giảng viên lẫn doanh nghiệp đều có giao diện hoạt động thật để xem và ghi nhận xét cho báo cáo tuần của sinh viên, có kiểm tra phân quyền hợp lệ và được bao phủ kiểm thử ở nhánh nộp bài đồ án; tuy nhiên chức năng còn ba hạn chế lớn: giao diện doanh nghiệp chỉ lưu được bình luận mà không cập nhật được trạng thái xác nhận chính thức của mentor do điểm cuối xác nhận chuyên biệt đã bị vô hiệu hóa HTTP 404; giao diện giảng viên vẫn cập nhật báo cáo B2B bằng SQL trực tiếp thay vì qua ca sử dụng; và dữ liệu điểm danh hiển thị cùng nhật ký luôn rỗng.

**s. Bằng chứng mã nguồn**
- Giao diện và điểm cuối giảng viên: `src/lecturer/submissions.php` (dòng 1–1502; dùng `SubmissionBridge::reviewWeeklyReport()` cho truyền thống và chạy SQL trực tiếp tại dòng 48–74 cho `enterprise_weekly_reports`).
- Giao diện và điểm cuối doanh nghiệp: `src/enterprise/intern-logbooks.php` (dòng 1–313; gọi `SqlEnterpriseInternshipWorkflow::feedback()`, dòng 64–65 gán `$checkins = []`), `src/ajax/mentor_verify_log.php` (dòng 1–65 trả HTTP 404 với non-CLI), `src/modules/Registration/Infrastructure/SqlEnterpriseInternshipWorkflow.php` (phương thức `feedback()` chỉ cập nhật `company_comment`).
- Ca sử dụng nghiệp vụ: `src/modules/Submission/Application/ReviewWeeklyReport.php` (dòng 1–100), `src/modules/Registration/Application/RecordGuidanceFeedback.php` (dòng 1–26 thuộc phân hệ hỗ trợ hướng dẫn).
- Kiểm thử liên quan: `src/tests/test_submission_module.php` (Phần 4).

---

### 8.3. Nhắc nhở hạn nộp báo cáo tuần và tổng hợp nhật ký tự động

**a. Mã chức năng**
`FN-G07-03` (Liên kết: `CAP-06`, `CAP-09`)
- **Chức năng con:** `FN-G07-03.1` (Tác vụ định kỳ nhắc nhở nộp nhật ký tuần); `FN-G07-03.2` (Cơ chế kiểm tra hạn nhắc định kỳ 12 giờ trên giao diện)

**b. Mô tả chức năng**
Chức năng tự động rà soát các sinh viên đang thực hiện đồ án hoặc thực tập có dấu hiệu chậm nộp báo cáo tuần hoặc trễ thời hạn quy định nhằm phát sinh thông báo nội bộ và đẩy thư điện tử nhắc nhở vào hàng đợi gửi thư. Trong mã nguồn tồn tại hai cơ chế: một kịch bản tác vụ định kỳ chuyên dụng nhắc nhật ký tuần, và một hàm tác vụ giả định kỳ tích hợp chạy ngầm mỗi 12 giờ khi người dùng tải thanh tiêu đề hoặc thanh điều hướng trên giao diện web.

**c. Mục đích**
Giảm thiểu tình trạng sinh viên bỏ bẵng báo cáo tiến độ quá 14 ngày hoặc 21 ngày mà không bị cảnh báo sớm, đồng thời tự động nhắc nhở trước hạn nộp đề cương và báo cáo cuối kỳ.

**d. Tác nhân tham gia**
- Tác nhân chính: Hệ thống (kích hoạt theo lịch định kỳ hoặc gián tiếp qua yêu cầu trang web).
- Tác nhân phụ: Sinh viên (`student`), Giảng viên hướng dẫn (`lecturer` — nhận thông báo cảnh báo tiến độ).

**e. Điều kiện trước**
- Tồn tại các hồ sơ đăng ký ở trạng thái đã duyệt, đang thực hiện và các đợt đăng ký đang mở có cấu hình mốc thời gian hạn nộp.
- Máy chủ web có quyền ghi tệp dấu thời gian tạm cục bộ đối với luồng giả định kỳ hoặc có tiến trình chạy lịch hệ thống đối với tệp tác vụ định kỳ độc lập.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mốc thời gian hiện tại | Ngày giờ hệ thống | Có | Đồng hồ máy chủ | Chuẩn thời gian máy chủ | Xác định khoảng trễ báo cáo (từ 14 đến 21 ngày) và chênh lệch hạn nộp |
| Tệp đánh dấu lần chạy cuối | Tệp văn bản cục bộ | Không | Hệ thống tệp tạm cục bộ | Chu kỳ giãn cách tối thiểu 12 giờ | Ngăn hàm giả định kỳ kích hoạt ở mọi lượt tải trang |
| Ngữ cảnh truy cập kịch bản định kỳ | SAPI dòng lệnh (`cli`) | Có | Môi trường thực thi | Khóa chỉ cho phép chạy trên dòng lệnh CLI ở kịch bản nhắc báo cáo tuần; tệp cấu hình chặn Apache vẫn còn bỏ sót thư mục chứa tác vụ nền | Xác định nguồn gọi kịch bản định kỳ |

**g. Quy trình nghiệp vụ**
Ở kịch bản định kỳ nhắc nhật ký tuần (đã khóa chỉ chạy từ dòng lệnh CLI), hệ thống truy vấn các hồ sơ đăng ký đang hoạt động cùng ngày nộp báo cáo gần nhất (đọc đúng ngày đăng ký `registration_date` khi cần mốc dự phòng); nếu chưa có báo cáo nào kể từ mốc bắt đầu hoặc quá 7–14 ngày chưa nộp báo cáo mới, hệ thống ghi thông báo nhắc nhở kèm đẩy email vào hàng đợi thư cho sinh viên. Ở cơ chế giả định kỳ trong dịch vụ thông báo, mỗi khi bất kỳ người dùng nào mở trang dùng thanh tiêu đề hoặc thanh bên, hệ thống kiểm tra tệp đánh dấu thời gian trong thư mục tạm: nếu đã quá 12 giờ kể từ lần chạy trước, hệ thống lần lượt kiểm tra hạn nộp đề cương, hạn nộp báo cáo cuối kỳ (cảnh báo trước 3 ngày) và tình trạng chậm báo cáo tuần quá 21 ngày để phát sinh thông báo nhắc nhở trực tiếp trong luồng xử lý yêu cầu web.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Tiến trình dòng lệnh (CLI) | Khởi chạy kịch bản nhắc nhật ký tuần | Kiểm tra bắt buộc môi trường CLI (từ chối HTTP), tải danh sách đăng ký đang mở kèm `registration_date` và tính số ngày từ báo cáo tuần cuối cùng |
| 2 | Hệ thống | Kiểm tra điều kiện chậm nộp | Ghi thông báo nội bộ và xếp hàng email nhắc nhở tới sinh viên (nhánh khóa luận đã khớp cột lược đồ V3) |
| 3 | Người dùng web | Tải bất kỳ trang nào có thanh tiêu đề hoặc thanh điều hướng | Kích hoạt hàm kiểm tra chu kỳ 12 giờ từ tệp tạm của dịch vụ thông báo |
| 4 | Hệ thống | Chạy vòng lặp truy vấn N+1 kiểm tra hạn đề cương, hạn cuối kỳ và cảnh báo quá 21 ngày | Ghi thông báo nhắc nhở cho sinh viên và giảng viên rồi cập nhật tệp dấu thời gian |

**i. Luồng thay thế**
- Trường hợp tệp đánh dấu thời gian lần chạy trước của hàm giả định kỳ chưa quá 12 giờ: hàm thoát sớm ngay tại bước đầu không truy vấn cơ sở dữ liệu.

**j. Luồng ngoại lệ**
- **Lỗ hổng cấu hình web còn tồn đọng phần phòng thủ chiều sâu**: Kịch bản nhắc nhật ký tuần đã thêm chặn chỉ chạy CLI ở cấp mã nguồn (P1), nhưng quy tắc chặn thư mục chứa tác vụ nền trong cấu hình máy chủ web Apache vẫn bị bỏ sót và kịch bản kiểm tra hạn phân công liên quan chưa có lớp chặn CLI tương ứng.
- **Lỗi thiếu khóa tiến trình và chống lặp**: Kịch bản nhắc nhở không dùng khóa mutex cơ sở dữ liệu hay khóa tệp và chưa ghi nhận cờ đã nhắc trong tuần, nên khi chạy lặp nhiều lần trong tuần vẫn có nguy cơ gửi trùng thông báo và thư điện tử cho cùng một sinh viên.
- **Lỗi liên kết đích**: Đường dẫn gắn trong thông báo của kịch bản nhắc tuần trỏ tới trang nhật ký thực tập ngay cả đối với sinh viên làm đồ án tốt nghiệp; hàm giả định kỳ trên thanh tiêu đề gắn liên kết tương đối không có tiền tố cổng vai trò.
- **Ảnh hưởng hiệu năng và thiếu bộ lập lịch thật**: Chưa có tiến trình lập lịch độc lập chạy sẵn trong hạ tầng container mà phải kích hoạt thủ công qua CLI hoặc dựa vào hàm giả định kỳ chạy vòng lặp N+1 đồng bộ trên luồng tải trang của người dùng web.

**k. Quy tắc nghiệp vụ**
- `BR-G07-08`: Cảnh báo mức nhắc nhở sinh viên kích hoạt khi khoảng trống giữa lần nộp gần nhất và hiện tại đạt từ ngưỡng quy định trở lên; cảnh báo mức rủi ro cho sinh viên và giảng viên kích hoạt từ 21 ngày trở lên hoặc trước hạn nộp 3 ngày.
- `BR-G07-09` (**Còn hạn chế thực thi**): Mọi tác vụ định kỳ hệ thống phải cô lập khỏi HTTP công khai, có khóa chống chạy song song và ghi dấu chống gửi lặp; tác vụ nhắc báo cáo tuần đã bật rào chặn CLI (P1) và sửa tên cột truy vấn, nhưng vẫn thiếu khóa mutex chống gửi trùng và thiếu quy tắc chặn thư mục nền trên cấu hình web.

**l. Dữ liệu đầu ra**
- Các bản ghi thông báo nhắc nhở trong bảng thông báo nội bộ.
- Các bản ghi thư điện tử xếp hàng trong bảng hàng đợi thư.

**m. Điều kiện sau**
- Sinh viên chậm tiến độ nhận thông báo nhắc nhở khi kịch bản chạy qua CLI (vẫn có nguy cơ lặp nếu chạy nhiều lần trong tuần và sai liên kết điều hướng với nhóm khóa luận); tệp đánh dấu chu kỳ 12 giờ được cập nhật trên hệ thống tệp tạm máy chủ.

**n. Dữ liệu liên quan**
- Bảng `registrations`: đọc `status`, `approved_at`, `registration_date`, `outline_status`, `final_submission_status` (đã đồng bộ với lược đồ V3).
- Bảng `weekly_reports` và `enterprise_weekly_reports`: truy vấn ngày nộp gần nhất (`MAX(created_at)`).
- Bảng `registration_rounds`: đọc các mốc hạn nộp của đợt đăng ký đang mở.
- Bảng `notifications`, `mail_queue`: lưu thông báo và hàng đợi gửi thư điện tử.

**o. Mối liên hệ với các chức năng khác**
- Đọc dữ liệu nộp bài tuần từ `FN-G07-01` và trạng thái nộp đề cương/cuối kỳ từ `FN-G06-01`, `FN-G08-01`.
- Chồng lấn về mặt quy tắc ngưỡng cảnh báo 21 ngày với chức năng phân tích sức khỏe tiến độ (`FN-G07-04`).

**p. Kỹ thuật triển khai**
Cơ chế nhắc nhở gồm kịch bản định kỳ đã khóa CLI tuân thủ đúng tên cột lược đồ V3 và phương thức giả định kỳ nhúng vào phần đầu/thanh bên giao diện thông qua tệp tạm cục bộ. Giải pháp giả định kỳ trên luồng tải trang vẫn tạo vòng lặp N+1 gây chậm phản hồi định kỳ cho người dùng web và phụ thuộc tệp cục bộ khi mở rộng đa nút; chưa có kiểm thử chạy trực tiếp toàn bộ kịch bản nhắc tuần trên dữ liệu mẫu lớn.

**q. Ý nghĩa thực tiễn**
Nhắc nhở tự động giúp nâng cao tỷ lệ sinh viên hoàn thành đúng tiến độ và giảm tải việc rà soát thủ công cho giảng viên; việc khóa CLI và chuẩn hóa tên cột ngày đăng ký giúp kịch bản không còn sập khi thực thi, song vẫn cần bổ sung tiến trình lập lịch thực tế trong container và khóa chống gửi trùng trước khi vận hành chính thức.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Sau khắc phục P1, kịch bản nhắc nhở báo cáo tuần đã được bổ sung rào chặn chạy qua HTTP (chỉ cho phép CLI) và sửa câu truy vấn nhánh khóa luận dùng đúng cột ngày đăng ký thay cho cột không tồn tại. Tuy vậy tính năng vẫn còn các hạn chế vận hành: chưa có tiến trình lập lịch nền tự động trong triển khai container, chưa có khóa chống chạy lặp gây nguy cơ gửi nhắc nhở trùng trong tuần, đường dẫn thông báo gắn chung về trang nhật ký thực tập, và chưa có kiểm thử tự động thực thi trực tiếp kịch bản cron này.

**s. Bằng chứng mã nguồn**
- Kịch bản định kỳ nhắc nhở: `src/cron/weekly_logbook_reminder.php` (bổ sung chặn `PHP_SAPI !== 'cli'`, nhánh khóa luận chọn `r.registration_date` thay cho `$r['created_at']`; chưa có `GET_LOCK` chống trùng lặp tuần).
- Cấu hình chặn Apache thiếu sót: `src/.htaccess` (dòng 1–10 không có quy tắc chặn `cron/`).
- Pseudo-cron nhúng giao diện: `src/services/NotificationService.php` (dòng 1–144, phương thức `triggerDeadlineCronjob()` dùng `/tmp/ctut_cron_last_run.txt`, vòng lặp N+1 và link `'submissions.php'`), được gọi tại `src/includes/header.php` (dòng 3) và `src/includes/sidebar.php` (dòng 6).
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P1-SCHEMA-01` PASS).

---

### 8.4. Phân tích sức khỏe tiến độ thực hiện đồ án theo định hướng AI

**a. Mã chức năng**
`FN-G07-04` (Liên kết: `CAP-09`, `CAP-10`)
- **Chức năng con:** `FN-G07-04.1` (Đánh giá sức khỏe tiến độ tất định theo bằng chứng nhật ký); `FN-G07-04.2` (Kiểm lọc ranh giới đạo đức và phạm vi truy cập AI)

**b. Mô tả chức năng**
Chức năng là mô-đun phân tích thông minh có vai trò tổng hợp các tín hiệu học vụ định lượng (giai đoạn thực hiện, tình trạng đề cương, số tuần báo cáo đã nộp, khoảng cách ngày kể từ báo cáo gần nhất, trạng thái duyệt báo cáo tuần, phản hồi của giảng viên hướng dẫn và tiến độ nộp sản phẩm cuối kỳ) để phân loại mức độ sức khỏe tiến độ đề tài thành các trạng thái chuẩn mực kèm giải thích bằng chứng và khuyến nghị hành động mang tính tham khảo cho sinh viên, giảng viên hoặc doanh nghiệp.

**c. Mục đích**
Cảnh báo sớm nguy cơ trễ hạn hoặc gián đoạn tiến độ đồ án dựa trên bằng chứng học vụ xác thực, hỗ trợ sinh viên tự điều chỉnh kế hoạch và giúp giảng viên ưu tiên hỗ trợ kịp thời mà tuyệt đối không đưa ra chẩn đoán tâm lý hay tự động thay thế quyết định học vụ chính thức.

**d. Tác nhân tham gia**
- Tác nhân thiết kế (chưa nối giao diện): Sinh viên (`student`), Giảng viên hướng dẫn (`lecturer`), Tài khoản doanh nghiệp (`enterprise`).
- Tác nhân hiện bị từ chối ở tầng ứng dụng: Trưởng khoa (`dean`), Giáo vụ (`secretary`), Quản trị viên (`admin`).

**e. Điều kiện trước**
- Tác nhân phải có danh tính người dùng hợp lệ trong phạm vi được hỗ trợ (sinh viên xem đề tài của chính mình, giảng viên xem sinh viên mình hướng dẫn, hoặc doanh nghiệp xem thực tập sinh liên kết).
- Có đủ dữ liệu đăng ký và mốc thời gian học vụ tối thiểu (nếu thiếu dữ liệu, hệ thống bắt buộc phân loại trạng thái không đủ dữ liệu thay vì suy đoán).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Danh tính người yêu cầu | Đối tượng định danh | Có | Lớp ngữ cảnh xác thực | Chứa mã người dùng và vai trò hợp lệ | Kiểm tra quyền sở hữu và phạm vi xem phân tích |
| Loại hình đối tượng cần phân tích | Chuỗi liệt kê | Có | Tham số gọi dịch vụ | Chỉ hỗ trợ đầy đủ đối với đồ án tốt nghiệp; luồng thực tập hiện luôn trả không đủ dữ liệu | Xác định bảng nguồn dữ liệu truy xuất |
| Mã bản ghi mục tiêu | Số nguyên dương | Có | Tham số gọi dịch vụ | Phải khớp quyền sở hữu với tác nhân yêu cầu | Định danh đăng ký đồ án hoặc thực tập cần đánh giá |
| Tín hiệu tiến độ tổng hợp từ CSDL | Mảng cấu trúc nội bộ | Tự động nạp | Nguồn dữ liệu sức khỏe tiến độ | Gồm trạng thái đề cương, số tuần, ngày báo cáo cuối, nhận xét giảng viên, trạng thái nộp cuối | Đầu vào cho bộ quy tắc tính điểm và xếp hạng sức khỏe |

**g. Quy trình nghiệp vụ**
Theo thiết kế của mô-đun Trí tuệ Học thuật, khi cầu nối phân tích sức khỏe tiến độ nhận yêu cầu từ tác nhân hợp lệ, ca sử dụng phân tích nạp các tín hiệu lịch sử tiến độ từ kho dữ liệu nguồn. Hệ thống kiểm tra phân quyền theo vai trò: từ chối dứt khoát phạm vi quản trị tổng hợp cấp khoa (chưa triển khai) và trả trạng thái không đủ dữ liệu đối với luồng thực tập. Đối với đồ án tốt nghiệp hợp lệ, bộ phân tích tính toán điểm đánh giá tất định theo mốc thời gian, tần suất báo cáo tuần và sự phản hồi của giảng viên để gán một trong bốn nhãn trạng thái (đúng tiến độ, có rủi ro, chậm tiến độ, hoặc chưa đủ dữ liệu), kiểm duyệt đầu ra chống hoàn toàn các thuật ngữ chẩn đoán tâm lý cấm kỵ, gắn nhãn nguồn gốc tư vấn AI thuần túy và trả về đối tượng kết quả có cấu trúc. Tuy nhiên ở thời điểm khảo sát toàn mã nguồn, **không tồn tại bất kỳ trang giao diện web hay điểm cuối API nào gọi vào cầu nối này**.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Bộ gọi nội bộ / Kiểm thử | Gửi yêu cầu phân tích sức khỏe tiến độ qua cầu nối kèm danh tính người dùng và mã đăng ký | Kiểm tra tính hợp lệ đầu vào và phạm vi vai trò được phép |
| 2 | Hệ thống | Truy vấn nguồn dữ liệu tiến độ từ bảng đăng ký, báo cáo tuần và nhận xét hướng dẫn | Từ chối nếu sai chủ sở hữu hoặc thuộc vai trò quản trị cấp khoa chưa hỗ trợ |
| 3 | Hệ thống | Chạy thuật toán đánh giá tất định trên các tín hiệu thời gian và nhật ký nộp bài | Phân loại trạng thái sức khỏe tiến độ kèm lý do bằng chứng định lượng |
| 4 | Hệ thống | Kiểm lọc ngôn ngữ đầu ra đảm bảo không chứa thuật ngữ chẩn đoán tâm lý | Đóng gói đối tượng kết quả mang nhãn tư vấn tham khảo và trả về cho bộ gọi |

**i. Luồng thay thế**
- Trường hợp yêu cầu phân tích cho đối tượng thực tập doanh nghiệp: ca sử dụng trả về kết quả ở trạng thái chưa đủ dữ liệu một cách an toàn thay vì suy đoán khi thiếu tín hiệu học vụ thống nhất.
- Trường hợp chưa có mốc ngày bắt đầu hoặc chưa nộp đề cương: bộ phân tích trả về trạng thái chưa đủ dữ liệu.

**j. Luồng ngoại lệ**
- **Chưa tích hợp vào giao diện và API người dùng**: hoàn toàn không có tệp giao diện trình bày hay điểm cuối API nào gọi dịch vụ cầu nối phân tích sức khỏe tiến độ, nên người dùng cuối trên ứng dụng web hiện chưa nhìn thấy tính năng này.
- **Chưa hỗ trợ vai trò điều hành và luồng thực tập**: yêu cầu từ Trưởng khoa, Giáo vụ hoặc Quản trị viên bị từ chối rõ ràng bằng mã lỗi phạm vi quản lý chưa triển khai; luồng thực tập luôn dừng ở mức không đủ dữ liệu.
- **Lỗi truy xuất danh tính doanh nghiệp trong kho nguồn SQL**: phương thức tìm mã doanh nghiệp từ mã tài khoản người dùng trong kho nguồn dữ liệu sức khỏe tiến độ vẫn sử dụng phép so sánh đoán mò cũ theo trùng mã định danh người dùng hoặc trùng địa chỉ thư điện tử thay vì tra cứu qua bảng liên kết thành viên doanh nghiệp chuẩn mực.

**k. Quy tắc nghiệp vụ**
- `BR-G07-10`: Mọi kết quả phân tích chỉ mang tính tư vấn hỗ trợ ra quyết định (tuyệt đối không tự động thay đổi điểm số, khóa tài khoản hay gán trạng thái học vụ chính thức).
- `BR-G07-11`: Cấm tuyệt đối việc xuất hiện các khái niệm chẩn đoán tâm lý hay suy diễn trạng thái cảm xúc con người trong văn bản đầu ra (được bảo vệ bằng danh sách từ khóa cấm kiểm tra tự động).
- `BR-G07-12`: Khi thiếu dữ liệu đầu vào đáng tin cậy, hệ thống phải trung thực kết luận chưa đủ dữ liệu chứ không được phép bịa đặt chỉ số hay giả vờ phân tích hoàn chỉnh.

**l. Dữ liệu đầu ra**
- Đối tượng đánh giá sức khỏe tiến độ gồm nhãn phân loại (đúng tiến độ, có rủi ro, chậm tiến độ, không đủ dữ liệu), danh sách yếu tố rủi ro có bằng chứng, khuyến nghị hành động tham khảo và siêu dữ liệu nguồn gốc tư vấn.

**m. Điều kiện sau**
- Thao tác mang tính chỉ đọc hoàn toàn, không làm thay đổi trạng thái dữ liệu học vụ trong cơ sở dữ liệu.

**n. Dữ liệu liên quan**
- Bảng `registrations`: đọc thông tin trạng thái, thời gian duyệt, đề cương, sản phẩm cuối.
- Bảng `weekly_reports`: đếm số tuần đã nộp, ngày nộp gần nhất, trạng thái duyệt tuần.
- Bảng `enterprise_internships`, `enterprises`, `users`: được kho nguồn SQL truy vấn cho luồng kiểm tra phạm vi thực tập và doanh nghiệp (cần chuyển sang dùng bảng `enterprise_memberships` để hết suy diễn theo thư điện tử).

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ dữ liệu lịch sử báo cáo tuần và phản hồi từ `FN-G07-01` và `FN-G07-02`.
- Dùng chung các ngưỡng thời gian cảnh báo nghiệp vụ với chức năng nhắc nhở tiến độ (`FN-G07-03`).

**p. Kỹ thuật triển khai**
Đây là mô-đun được thiết kế bài bản theo kiến trúc sạch trong phân hệ Trí tuệ Học thuật với các đối tượng miền bất biến, quy tắc kiểm lọc thuật ngữ đạo đức AI và bộ kiểm thử đơn vị/tích hợp độc lập quy mô lớn; tuy nhiên lớp ca sử dụng phân tích đơn khối còn rất dài (hơn 1.100 dòng) cần được tách nhỏ, kho nguồn SQL vẫn giữ truy vấn suy diễn định danh doanh nghiệp cũ, và toàn bộ lớp cầu nối hiện vẫn nằm cô lập chưa được gắn kết vào bất kỳ màn hình hay API web nào.

**q. Ý nghĩa thực tiễn**
Thể hiện định hướng ứng dụng trí tuệ học thuật có trách nhiệm (tất định, giải thích được bằng chứng, tách biệt ranh giới tư vấn với quyền quyết định học vụ), sẵn sàng tích hợp lên bảng điều khiển giảng viên và sinh viên ngay khi hoàn thiện lớp trình bày và mở rộng dữ liệu thực tập.

**r. Trạng thái triển khai**
Đang triển khai hoặc chưa hoàn chỉnh

Lõi nghiệp vụ phân tích sức khỏe tiến độ cho đồ án tốt nghiệp cùng các ràng buộc đạo đức AI, ranh giới chỉ đọc và bộ kiểm thử chuyên biệt đã được xây dựng hoàn chỉnh ở tầng miền và ứng dụng; tuy nhiên tính năng hoàn toàn chưa được nối tới bất kỳ giao diện người dùng hay điểm cuối API nào trên hệ thống web, chưa hỗ trợ xem báo cáo cấp quản lý (Trưởng khoa, Giáo vụ, Quản trị), luồng thực tập luôn trả về không đủ dữ liệu, và kho nguồn SQL vẫn dùng truy vấn suy diễn doanh nghiệp cũ không đi qua bảng thành viên doanh nghiệp.

**s. Bằng chứng mã nguồn**
- Cầu nối, ca sử dụng, miền và kho nguồn: `src/modules/Intelligence/Presentation/ProjectHealthBridge.php` (dòng 1–54; tìm kiếm toàn bộ `src/` xác nhận 0 lời gọi từ giao diện hoặc API web), `src/modules/Intelligence/Application/AnalyzeProjectHealth.php` (dòng 1–1121; dòng 70–75 từ chối `dean|secretary|admin` với `MANAGEMENT_SCOPE_NOT_IMPLEMENTED`; `INTERNSHIP_TRACK` luôn trả `INSUFFICIENT_DATA`), `src/modules/Intelligence/Domain/Model/ProjectHealthAssessment.php` (dòng 1–155 chứa danh sách từ cấm tâm lý và ranh giới `AI_ADVISORY`), `src/modules/Intelligence/Domain/Model/ProjectHealthStatus.php` (dòng 1–46), `src/modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php` (dòng 1–247; dòng 237 tìm enterprise bằng `e.id = u.id OR e.email = u.email`).
- Kiểm thử liên quan: `src/tests/test_ai04_project_health.php` (dòng 1–120+).

---

## Tổng kết Nhóm 07 và Sai lệch Tài liệu ↔ Mã nguồn

### 1. Bảng tổng kết trạng thái triển khai Nhóm 07

| STT | Mã chức năng | Tên chức năng | Trạng thái triển khai | Tỷ trọng mức độ hoàn thiện |
| --- | --- | --- | --- | --- |
| 1 | `FN-G07-01` | Khởi tạo khung tuần và sinh viên nộp nhật ký, báo cáo tiến độ tuần | Đã triển khai nhưng còn hạn chế | Khởi tạo 15 tuần, nộp tuần đồ án, B2B và QR offline chạy tốt; upload thực tập truyền thống thiếu whitelist, QR trỏ tới trang bị 403 |
| 2 | `FN-G07-02` | Giảng viên và Mentor doanh nghiệp phản hồi, xác nhận nhật ký tuần | Đã triển khai nhưng còn hạn chế | GV duyệt 2 luồng và DN bình luận được; DN không chốt được `enterprise_verified_status` do AJAX 404, nhánh B2B ở GV còn SQL thô |
| 3 | `FN-G07-03` | Nhắc nhở hạn nộp báo cáo tuần và tổng hợp nhật ký tự động | Đã triển khai nhưng còn hạn chế | Đã vá chặn HTTP (`PHP_SAPI !== 'cli'`) và cột `registration_date`; vẫn thiếu scheduler trong Docker, khóa chống lặp và kiểm thử tự động trực tiếp cho cron |
| 4 | `FN-G07-04` | Phân tích sức khỏe tiến độ thực hiện đồ án theo định hướng AI | Đang triển khai hoặc chưa hoàn chỉnh | Lõi `AnalyzeProjectHealth` và test chạy tốt cho đồ án, nhưng 0 điểm gọi từ Web UI/API, thiếu luồng thực tập và quản lý |

Tổng số chức năng Nhóm 07: **4 chức năng** (`0` Đã triển khai và có bằng chứng hoạt động; `3` Đã triển khai nhưng còn hạn chế; `1` Đang triển khai hoặc chưa hoàn chỉnh).

### 2. Bảng sai lệch giữa Tài liệu hiện có và Mã nguồn thực tế

| Hạng mục đối chiếu | Khẳng định trong Tài liệu báo cáo / kiểm toán | Thực tế quan sát trực tiếp trong Mã nguồn | Phân loại sai lệch |
| --- | --- | --- | --- |
| `CAP-09` (`CAPABILITY_STATE_MATRIX.md`) & `USE_CASE_REGISTRY.md` | Liệt kê chức năng theo dõi tiến độ (`UC-SUB-02`, `UC-SUB-04`, `UC-ENT-05`) ở trạng thái `IMPLEMENTED` không phân biệt khuyết tật từng nhánh | Chỉ nhánh đồ án truyền thống đi qua `SubmissionBridge`; `ajax/mentor_verify_log.php` trả HTTP 404 làm doanh nghiệp không thể cập nhật `enterprise_verified_status`; `ProjectHealthBridge` có 0 điểm gọi giao diện | Tài liệu gộp chung trạng thái, che khuất phần chưa hoàn thiện |
| QR trên `src/student/logbook.php` (`AUD-FE` / kiểm toán rò rỉ dịch vụ ngoài cũ) | Cảnh báo cũ về việc rò rỉ dữ liệu qua dịch vụ tạo QR ngoài (như `api.qrserver.com`) | Đã được khắc phục tại Chặng 1 trong `src/student/logbook.php:8-9,174-176` dùng `SimpleQR::getBase64()` hoàn toàn ngoại tuyến; tuy nhiên đích QR `/enterprise/scan_qr.php` hiện lại bị khóa HTTP 403 | Tài liệu kiểm toán cũ chưa cập nhật cải tiến mới, nhưng luồng đích vẫn đang đóng |
| `AUD-SEC-02`, `AUD-DB-01`, `AUD-BE-09`, `AUD-PERF-01` (`11-ISSUE-REGISTRY.md`) | Cảnh báo `cron/weekly_logbook_reminder.php` hở HTTP, sai cột `created_at`, thiếu lock và pseudo-cron trong `header.php`/`sidebar.php` | Chặn HTTP (`PHP_SAPI !== 'cli'`) và lỗi cột `created_at` -> `registration_date` đã được khắc phục tại `weekly_logbook_reminder.php`; thiếu khóa chống lặp tuần, N+1 và pseudo-cron vẫn tồn tại | Một phần đã khắc phục (P1), vận hành nền chưa hoàn chỉnh |
| `AUD-SEC-11`, `AUD-FE-10`, `AUD-DB-04` (`11-ISSUE-REGISTRY.md`) | Báo cáo thiếu kiểm tra upload tại `student/logbook.php`, nhúng nhầm Admin `footer.php` và thiếu `UNIQUE(registration_id, week_number)` | Toàn bộ vẫn hiện hữu tại `src/student/logbook.php:63-74,404` và `database/schema_canon_v3.sql:1176-1195` | Lỗi đã ghi nhận vẫn chưa khắc phục |
