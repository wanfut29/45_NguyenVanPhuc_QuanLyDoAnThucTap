# Đặc Tả Use Case Chuẩn Hóa — Cụm 04: Đề cương, Tiến độ, Sản phẩm và Hỗ trợ Hướng dẫn (D06–D07)

Tài liệu đặc tả chi tiết **10 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-SUB-01` | Nộp đề cương chi tiết và kiểm tra tính toàn vẹn | Sinh viên | Độc lập | `FN-G06-01`, `FN-G06-02` | Đã triển khai nhưng còn hạn chế |
| 2 | `UC-SUB-02` | Thẩm định và phê duyệt đề cương nghiên cứu | Giảng viên, Trưởng khoa | Độc lập | `FN-G06-03` | Đã triển khai nhưng còn hạn chế |
| 3 | `UC-SUB-03` | Nộp nhật ký và báo cáo tiến độ hàng tuần | Sinh viên | Độc lập | `FN-G07-01` | Đã triển khai nhưng còn hạn chế |
| 4 | `UC-SUB-04` | Phản hồi và xác nhận báo cáo tiến độ tuần | Giảng viên, Doanh nghiệp | Độc lập | `FN-G07-02` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-SUB-05` | Nộp khóa luận hoặc hồ sơ thực tập tổng kết cuối kỳ | Sinh viên | Độc lập | `FN-G08-01`, `FN-G08-04` | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |
| 6 | `UC-SUB-06` | Thẩm định sản phẩm học thuật cuối kỳ | Giảng viên | Độc lập | `FN-G08-02` | Đã triển khai nhưng còn hạn chế |
| 7 | `UC-SUB-07` | Xử lý ngoại lệ gia hạn nộp muộn | Quản trị viên | Độc lập | `FN-G08-02` | Đã triển khai nhưng còn hạn chế |
| 8 | `UC-SUP-01` | Gửi yêu cầu hỗ trợ, đánh giá hướng dẫn và leo thang | Sinh viên | Độc lập | `FN-G09-01` | Đã triển khai nhưng còn hạn chế |
| 9 | `UC-SUP-02` | Tiếp nhận yêu cầu hỗ trợ, phản hồi và giải trình SLA | Giảng viên | Độc lập | `FN-G09-02` | Đã triển khai nhưng còn hạn chế |
| 10 | `UC-SUP-03` | Điều phối và giải quyết ca hỗ trợ leo thang | Trưởng khoa | Độc lập | `FN-G09-03` | Đã triển khai nhưng còn hạn chế |

### UC-SUB-01: Nộp đề cương chi tiết và kiểm tra tính toàn vẹn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-01` |
| Tên nghiệp vụ | Nộp đề cương chi tiết và kiểm tra tính toàn vẹn |
| Mục tiêu | Cho phép sinh viên có đăng ký hợp lệ nộp tệp đề cương (PDF/DOCX), cấp biên nhận điện tử nguyên tử qua phiếu ý định có khóa tuần tự, tự động trích xuất văn bản khử PII tính mã băm SHA-256 kiểm tra trùng lặp nguyên văn và ghi nhật ký kiểm toán . |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Dịch vụ Email & Lưu trữ ngoài |
| Sự kiện kích hoạt | Sinh viên mở trang hồ sơ đăng ký cá nhân để chọn tệp đề cương chi tiết và nhấn nút nộp bài, hoặc người dùng gửi yêu cầu tái quét liêm chính đề cương. |
| Tiền điều kiện | - Sinh viên đã đăng nhập, có đăng ký hợp lệ và đề cương chưa ở trạng thái `approved`.<br>- Tệp tải lên thuộc định dạng PDF hoặc DOCX hợp lệ có thể trích xuất văn bản.<br>- Với tái quét AI qua API: phải vượt kiểm tra CSRF và được chính sách xử lý dữ liệu ngoài cho phép (hiện bị khóa chờ duyệt). |
| Hậu điều kiện | - **Khi thành công**: Cập nhật `outline_file = local://...`, trạng thái đề cương (`pending`), mã băm nội dung chuẩn hóa, gói biên nhận và bản ghi `audit_logs` trong một giao dịch.<br>- **Khi thất bại**: Hoàn tác toàn phần và dọn sạch tệp tạm nếu trích xuất thất bại hoặc phát hiện trùng 100%; từ chối HTTP 403 đối với API quét AI ngoài chính sách. |
| Luồng chính | 1. [Sinh viên] Mở trang đăng ký cá nhân và chọn tệp đề cương gửi nộp → Hệ thống: Cấp phiếu ý định ký sẵn và tiếp nhận tệp cùng `csrf_token` và phiếu ý định.<br>2. [Hệ thống] Xác thực phiên sinh viên, quyền sở hữu đăng ký, CSRF và tính hợp lệ của phiếu ý định → Hệ thống: Từ chối nếu sai quyền, phiếu hết hạn hoặc sai định dạng.<br>3. [Hệ thống] Kiểm tra kích thước/định dạng tệp, xin khóa tuần tự và khóa hàng bản ghi đăng ký → Hệ thống: Lưu tệp đề cương vào kho lưu trữ cục bộ.<br>4. [Hệ thống] Trích xuất văn bản PDF/DOCX, khử thông tin cá nhân/số liệu và tính băm SHA-256 chuẩn hóa → Hệ thống: Chuẩn bị dấu vân tay nội dung để kiểm tra trùng lặp.<br>5. [Hệ thống] Đối chiếu mã băm với kho đề cương hiện hữu → Hệ thống: Gắn kết quả trùng 100% (nếu khớp hệt) hoặc giữ trạng thái chờ thẩm định không qua AI.<br>6. [Hệ thống] Cập nhật hồ sơ đăng ký, ghi biên nhận nguyên tử và nhật ký kiểm toán trong cùng giao dịch → Hệ thống: Trả kết quả JSON xác nhận biên nhận thành công.<br>7. [Người dùng được ủy quyền] Kích hoạt API tái quét ngữ nghĩa đề cương qua AI → Hệ thống: Kiểm tra chính sách xử lý dữ liệu ngoài và trả HTTP 403 do chính sách đang chờ phê duyệt. |
| Luồng thay thế | A1. **Nộp lại phiên bản đề cương mới**: Khi đề cương trước chưa được duyệt hoặc bị từ chối, giao dịch khóa hàng cho phép thay thế đường dẫn tệp và cấp biên nhận phiên bản mới.<br>A2. **Tái quét cục bộ nội bộ không dùng AI**: Khi gọi trực tiếp Use Case tái quét trong kiểm thử hoặc nội bộ, bộ đọc hiện vật an toàn tải tệp cục bộ và cập nhật băm đối chiếu. |
| Luồng ngoại lệ | E1. **Chưa thực thi khóa giai đoạn bảo vệ ở máy chủ** *(bằng chứng mã nguồn)*: Rào chặn giai đoạn bảo vệ hiện chỉ đặt ở giao diện trang đăng ký nên lời gọi HTTP trực tiếp vẫn nộp qua điểm cuối.<br>E2. **Lỗi trích xuất văn bản, tệp `.doc` cũ hoặc vector AI không hợp lệ** *(bằng chứng mã nguồn)*: Khi tải PDF ảnh quét không có lớp chữ, `.doc` cũ hoặc nhà cung cấp AI trả vector rỗng, giao dịch bị hoàn tác, dọn tệp cục bộ và không bao giờ đánh dấu đạt.<br>E3. **Lỗi JavaScript thiếu hàm và chính sách AI đóng HTTP 403** *(bằng chứng mã nguồn)*: Giao diện sinh viên tham chiếu hàm JS chưa khai báo khi chọn tệp; điểm cuối quét AI luôn chặn HTTP 403 vì chính sách dữ liệu ngoài đang chờ phê duyệt. |
| Quy tắc nghiệp vụ | `BR-G06-01`, `BR-G06-02`, `BR-G06-03`, `BR-G06-04`, `BR-G06-05`, `BR-G06-06`, `BR-G06-07`, `BR-G06-08` |
| Chức năng liên quan | `FN-G06-01`, `FN-G06-02` |
| Bằng chứng triển khai | Mã nguồn: src/api/ai_integrity_scan.php, src/api/submit_outline_ajax.php, src/services/AiExternalProcessingPolicy.php, src/student/my-registration.php, src/student/submissions.php; Bảng CSDL: audit_logs, plagiarism_scans; Kiểm thử: src/tests/test_ai_code_flow01.php, src/tests/test_outline_cleanup_audit.php, src/tests/test_outline_receipt_atomic.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUB-02: Thẩm định và phê duyệt đề cương nghiên cứu

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-02` |
| Tên nghiệp vụ | Thẩm định và phê duyệt đề cương nghiên cứu |
| Mục tiêu | Cho phép Giảng viên hướng dẫn (và Trưởng khoa ở vai trò thẩm định cấp khoa) kiểm tra tệp đề cương, xác nhận toàn vẹn thủ công khớp mã băm SHA-256 (mà không bịa điểm đạo văn) và ra quyết định phê duyệt hoặc từ chối kèm nhận xét . |
| Tác nhân chính | Giảng viên, Trưởng khoa |
| Tác nhân phụ | Quản trị viên |
| Sự kiện kích hoạt | Giảng viên hướng dẫn hoặc Trưởng khoa truy cập danh sách đề cương chờ thẩm định để xác nhận tính toàn vẹn hoặc bấm phê duyệt/từ chối đề cương của sinh viên. |
| Tiền điều kiện | - Tác nhân đăng nhập vai trò `lecturer` (chủ sở hữu đăng ký) hoặc `dean` (thẩm định cấp khoa).<br>- Đề cương ở trạng thái `pending` hoặc `submitted` và hoàn tất kiểm tra tính toàn vẹn (tự động hoặc qua xác nhận thủ công khớp SHA-256). |
| Hậu điều kiện | - **Khi thành công**: Xác nhận thủ công chuyển `outline_status = 'submitted'`, `plagiarism_status = 'passed'` (giữ `plagiarism_score = NULL`); quyết định thẩm định chuyển đề cương sang `approved` hoặc `rejected` kèm nhận xét và thông báo sinh viên.<br>- **Khi thất bại**: Chặn thao tác nếu sai quyền sở hữu (IDOR), tệp bị biến đổi sai băm SHA-256 hoặc chưa hoàn tất xác nhận toàn vẹn. |
| Luồng chính | 1. [Giảng viên / Trưởng khoa] Truy cập danh sách đề cương chờ duyệt trên cổng tương ứng → Hệ thống: Hiển thị các hồ sơ có trạng thái `pending` hoặc `submitted`.<br>2. [Giảng viên / Trưởng khoa] Xem tệp đề cương và gửi xác nhận toàn vẹn thủ công (nếu đang chờ kiểm định) → Hệ thống: Kiểm tra sở hữu IDOR, đối chiếu khớp SHA-256 và chuyển `submitted` + `passed` (giữ điểm đạo văn NULL).<br>3. [Giảng viên / Trưởng khoa] Nhập nhận xét và chọn Phê duyệt hoặc Từ chối → Hệ thống: Kiểm tra vai trò, `csrf_token` và gọi Use Case thẩm định trong giao dịch khóa hàng.<br>4. [Hệ thống] Xác nhận điều kiện liêm chính, cập nhật `outline_status = 'approved'` hoặc `'rejected'` và phát thông báo (`include UC-OPS-02`) → Hệ thống: Hoàn tất và làm mới danh sách chờ. |
| Luồng thay thế | A1. **Từ chối yêu cầu chỉnh sửa**: Khi giảng viên từ chối kèm nhận xét, sinh viên được mở lại quyền nộp phiên bản đề cương chỉnh sửa tại `UC-SUB-01`.<br>A2. **Trưởng khoa thẩm định thay thế cấp khoa**: Trưởng khoa có thể xác nhận toàn vẹn và phê duyệt thay thế mà không cần trùng `lecturer_id`, nhưng vẫn bắt buộc khớp mã băm SHA-256. |
| Luồng ngoại lệ | E1. **Tháo gỡ bế tắc luồng duyệt và siết chặt chống IDOR** *(đã khắc phục P1)*: Ca xác nhận liêm chính thủ công chặn giảng viên không phụ trách sinh viên, từ chối nếu thiếu tệp hoặc lệch SHA-256, và ca thẩm định chặn duyệt nếu đề cương chưa vượt bước xác nhận toàn vẹn.<br>E2. **Liên kết tải đề cương thô và lỗi lớp CSS ở cổng Trưởng khoa** *(bằng chứng mã nguồn)*: Màn hình giảng viên vẫn gắn đường dẫn tải tương đối thô thay vì đi qua proxy `UC-SUB-09`; trang duyệt của Trưởng khoa còn dùng lớp CSS màu sắc chưa khai báo. |
| Quy tắc nghiệp vụ | `BR-G06-09`, `BR-G06-10`, `BR-G06-11`, `BR-G06-12` |
| Chức năng liên quan | `FN-G06-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/approve_outlines.php, src/api/submit_outline_ajax.php, src/lecturer/students.php, src/lecturer/submissions.php, src/student/my-registration.php; Bảng CSDL: notifications; Kiểm thử: src/tests/test_p0_p1_p2_remediation.php, src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUB-03: Nộp nhật ký và báo cáo tiến độ hàng tuần

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-03` |
| Tên nghiệp vụ | Nộp nhật ký và báo cáo tiến độ hàng tuần |
| Mục tiêu | Tự động khởi tạo khung 15 tuần báo cáo ngay khi giảng viên duyệt đăng ký đề tài và cho phép sinh viên nộp báo cáo tiến độ/nhật ký hàng tuần tách biệt theo hai loại hình (đồ án tốt nghiệp và thực tập doanh nghiệp/truyền thống) kèm đính kèm tệp và mã QR ngoại tuyến. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Hệ thống phát sinh sự kiện duyệt đăng ký (tự khởi tạo 15 tuần), hoặc sinh viên mở trang nộp báo cáo tuần/nhật ký thực tập để gửi nội dung báo cáo của tuần. |
| Tiền điều kiện | - Sinh viên có đăng ký đề tài hoặc thực tập đang ở trạng thái duyệt/đang thực hiện.<br>- Sinh viên không bị chặn bởi khóa giai đoạn trước bảo vệ (kiểm tra trên trang đồ án và trang nhật ký). |
| Hậu điều kiện | - **Khi thành công**: Khung 15 tuần được tạo sẵn (khi duyệt đăng ký); báo cáo tuần nộp mới được lưu ở trạng thái `pending` trong bảng tương ứng chờ phản hồi.<br>- **Khi thất bại**: Từ chối nếu bị khóa giai đoạn bảo vệ, sai CSRF hoặc vi phạm quy tắc tuần nộp. |
| Luồng chính | 1. [Hệ thống] Nhận sự kiện giảng viên duyệt đăng ký đề tài (`UC-REG-03`) → Hệ thống: Chèn sẵn 15 dòng khung báo cáo tuần trạng thái chờ.<br>2. [Sinh viên] Mở trang báo cáo tuần đồ án hoặc nhật ký thực tập đúng loại hình → Hệ thống: Kiểm tra khóa bảo vệ, nạp lịch sử các tuần và hiển thị mã QR ngoại tuyến (với B2B).<br>3. [Sinh viên] Chọn số tuần, nhập nội dung tiến độ, đính kèm tệp (nếu có) và gửi POST → Hệ thống: Xác thực `csrf_token` và điều hướng đúng nhánh đồ án hoặc thực tập.<br>4. [Hệ thống] Thực thi Use Case nộp báo cáo tuần đồ án hoặc xử lý nhật ký thực tập B2B/truyền thống → Hệ thống: Kiểm tra hợp lệ, lưu tệp và cập nhật bản ghi tuần.<br>5. [Hệ thống] Ghi nhận hoàn tất lưu trữ → Hệ thống: Cập nhật danh sách các tuần đã nộp với trạng thái chờ phản hồi. |
| Luồng thay thế | A1. **Nộp lại tuần chưa duyệt**: Sinh viên đồ án nộp bổ sung cho tuần chưa bị khóa sẽ cập nhật nội dung/tệp mới và đưa tuần về trạng thái chờ thẩm định.<br>A2. **Tải tệp nhánh thực tập truyền thống**: Hệ thống gọi dịch vụ lưu trữ tải tệp đính kèm lên Google Drive qua luồng cũ. |
| Luồng ngoại lệ | E1. **Lỗ hổng tải tệp ở nhánh thực tập truyền thống** *(bằng chứng mã nguồn)*: Trang nhật ký thực tập truyền thống tải thẳng tệp lên lưu trữ mà không kiểm tra phần mở rộng, kiểu MIME hay dung lượng tối đa.<br>E2. **Liên kết QR trỏ vào tuyến 403 và đọc tệp 50 MB vào RAM** *(bằng chứng mã nguồn)*: Mã QR trên trang nhật ký sinh viên trỏ tới tuyến quét QR đang khóa HTTP 403 (`UC-ENT-04`); Use Case nộp tuần đồ án nạp cả tệp tối đa 50 MB vào bộ nhớ PHP trước khi ghi đĩa.<br>E3. **Thiếu ràng buộc duy nhất `(registration_id, week_number)` và nhúng sai footer** *(bằng chứng mã nguồn)*: Bảng báo cáo tuần truyền thống chưa đặt khóa duy nhất chống trùng tuần và giao diện nhật ký nhúng nhầm footer quản trị. |
| Quy tắc nghiệp vụ | `BR-G07-01`, `BR-G07-02`, `BR-G07-03`, `BR-G07-04` |
| Chức năng liên quan | `FN-G07-01` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/registrations.php, src/student/logbook.php, src/student/submissions.php; Bảng CSDL: enterprise_weekly_reports; Kiểm thử: src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUB-04: Phản hồi và xác nhận báo cáo tiến độ tuần

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-04` |
| Tên nghiệp vụ | Phản hồi và xác nhận báo cáo tiến độ tuần |
| Mục tiêu | Cho phép Giảng viên hướng dẫn xem và phê duyệt/yêu cầu sửa lại báo cáo tuần của sinh viên đồ án và thực tập, đồng thời cho phép Doanh nghiệp đối tác xem nhật ký thực tập sinh và gửi nhận xét đồng hướng dẫn . |
| Tác nhân chính | Giảng viên, Doanh nghiệp |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên mở màn hình thẩm định báo cáo tuần của sinh viên hướng dẫn, hoặc Doanh nghiệp mở danh sách nhật ký thực tập sinh để nhập nhận xét tuần. |
| Tiền điều kiện | - Sinh viên đã nộp báo cáo tuần trong bảng báo cáo đồ án hoặc thực tập B2B.<br>- Giảng viên phải là người hướng dẫn trực tiếp; tài khoản doanh nghiệp phải có ngữ cảnh đại diện hợp lệ cho đúng công ty tiếp nhận. |
| Hậu điều kiện | - **Khi thành công**: Giảng viên cập nhật trạng thái duyệt và nhận xét; Doanh nghiệp cập nhật cột nhận xét công ty (nhưng cột cờ xác nhận chính thức của doanh nghiệp chưa được cập nhật ở giao diện hiện tại).<br>- **Khi thất bại**: Từ chối thao tác chéo quyền sở hữu hoặc trả HTTP 404 khi gọi API mentor kế thừa. |
| Luồng chính | 1. [Giảng viên / Doanh nghiệp] Mở trang danh sách nhật ký tuần thuộc phạm vi phụ trách → Hệ thống: Nạp lịch sử các tuần kèm bộ lọc trạng thái.<br>2. [Giảng viên] Chọn phê duyệt hoặc yêu cầu hoàn thiện lại, nhập nhận xét và gửi POST → Hệ thống: Gọi Use Case thẩm định (đồ án) hoặc xử lý B2B và gửi thông báo (`include UC-OPS-02`).<br>3. [Doanh nghiệp] Nhập nhận xét cho tuần thực tập của sinh viên và gửi biểu mẫu → Hệ thống: Kiểm tra ngữ cảnh đại diện và lưu `company_comment` vào bảng báo cáo tuần B2B.<br>4. [Hệ thống] Hoàn tất ghi dữ liệu phản hồi → Hệ thống: Hiển thị trạng thái mới và nội dung nhận xét trên giao diện sinh viên. |
| Luồng thay thế | A1. **Đóng tuyến AJAX xác nhận mentor cũ**: Mọi lời gọi tới điểm cuối AJAX xác nhận nhật ký kế thừa đều bị chặn bằng HTTP 404. |
| Luồng ngoại lệ | E1. **Đứt luồng xác nhận chính thức của mentor doanh nghiệp** *(bằng chứng mã nguồn)*: Trang nhật ký doanh nghiệp chỉ ghi cột nhận xét công ty mà không cập nhật `enterprise_verified_status` và thời điểm xác nhận, trong khi API chuyên biệt đã đóng HTTP 404 và bảng lịch sử điểm danh luôn rỗng.<br>E2. **Bất đối xứng kiến trúc tại trang giảng viên** *(bằng chứng mã nguồn)*: Nhánh đồ án dùng Use Case chuẩn, nhưng nhánh B2B viết SQL trực tiếp trong tệp giao diện dài hơn 1.500 dòng và liên kết tải tệp dẫn tới báo cáo quét chưa tồn tại. |
| Quy tắc nghiệp vụ | `BR-G07-05`, `BR-G07-06`, `BR-G07-07` |
| Chức năng liên quan | `FN-G07-02` |
| Bằng chứng triển khai | Mã nguồn: src/ajax/mentor_verify_log.php, src/enterprise/intern-logbooks.php, src/lecturer/submissions.php; Bảng CSDL: enterprise_weekly_reports; Kiểm thử: src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUB-05: Nộp khóa luận hoặc hồ sơ thực tập tổng kết cuối kỳ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-05` |
| Tên nghiệp vụ | Nộp khóa luận hoặc hồ sơ thực tập tổng kết cuối kỳ |
| Mục tiêu | Cho phép sinh viên nộp gói nén ZIP sản phẩm cuối kỳ (đồ án hoặc thực tập) kèm kiểm định an toàn nén ZIP, trích xuất mã nguồn chạy dấu vân tay Winnowing/Jaccard (ngưỡng 30%) và ghi sổ cái sở hữu HMAC . |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Dịch vụ Email & Lưu trữ ngoài |
| Sự kiện kích hoạt | Sinh viên mở trang nộp sản phẩm cuối kỳ (khóa luận hoặc thực tập) trên cổng sinh viên để tải lên gói ZIP tổng kết. |
| Tiền điều kiện | - Sinh viên đăng nhập hợp lệ.<br>- Với đồ án: đề cương đã được phê duyệt (`approved`) và không bị khóa giai đoạn bảo vệ.<br>- Với thực tập: có hồ sơ thực tập hoạt động/đã duyệt; gói ZIP không vượt ngưỡng dung lượng và chứa PDF/mã nguồn hợp lệ (tùy loại). |
| Hậu điều kiện | - **Khi thành công**: Tệp ZIP lưu cục bộ an toàn, tạo bản ghi nộp cuối trạng thái chờ duyệt, lưu tập dấu vân tay Winnowing, kết quả tương đồng và phong bì chứng thực HMAC vào sổ cái bản quyền (`UC-TRU-05`).<br>- **Khi thất bại**: Hoàn tác giao dịch sạch nếu tệp ZIP không an toàn, thiếu tài liệu bắt buộc hoặc lỗi quét tương đồng. |
| Luồng chính | 1. [Sinh viên] Mở trang nộp sản phẩm cuối kỳ (đồ án hoặc thực tập), chọn tệp ZIP kèm ghi chú và gửi POST → Hệ thống: Kiểm tra khóa giai đoạn bảo vệ (chỉ gắn ở nhánh đồ án) và xác thực `csrf_token`.<br>2. [Hệ thống] Kiểm định an toàn gói nén ZIP (tỷ lệ nén, symlink, tệp mật khẩu, chữ ký `%PDF-`) → Hệ thống: Từ chối ngay nếu phát hiện gói nén độc hại hoặc thiếu thành phần bắt buộc.<br>3. [Hệ thống] Mở giao dịch khóa hàng đăng ký và tính SHA-256 toàn gói ZIP → Hệ thống: Nếu trùng tuyệt đối bài nộp cũ thì gắn kết quả thất bại 100%; ngược lại chuẩn hóa mã nguồn và sinh dấu vân tay Winnowing.<br>4. [Hệ thống] Đối chiếu tương đồng Jaccard với kho vân tay, xác định trạng thái đạt (`< 30%`) hoặc không đạt (`>= 30%`) → Hệ thống: Chuẩn bị chi tiết bằng chứng trùng khớp.<br>5. [Hệ thống] Lưu tệp ZIP cục bộ, ghi bản ghi nộp cuối, tập vân tay Winnowing và phong bì HMAC bản quyền (`include UC-TRU-05`) → Hệ thống: Cập nhật trạng thái nộp cuối trên hồ sơ đăng ký.<br>6. [Hệ thống] Cam kết giao dịch và trả thông tin biên nhận → Hệ thống: Hiển thị kết quả nộp bài, điểm tương đồng mã nguồn và trạng thái chờ thẩm định (`extend UC-SUB-07`).<br>7. [Người dùng / Điểm cuối phụ] Kích hoạt API proctoring quét mã báo cáo tuần (tuyến tách rời) hoặc dịch vụ tuân thủ mô phỏng → Hệ thống: Tuyến proctoring ghi dữ liệu giả 0.0 và URL 404 (đang ở mức thử nghiệm chưa nối hoàn chỉnh). |
| Luồng thay thế | A1. **Nhánh thực tập B2B**: Gói ZIP thực tập doanh nghiệp chỉ bắt buộc chứa PDF báo cáo thực tập (không bắt buộc mã nguồn) và liên kết qua mã thực tập doanh nghiệp.<br>A2. **Nộp lại khi bị từ chối**: Sinh viên nộp phiên bản mới thay thế sau khi giảng viên yêu cầu chỉnh sửa/nộp lại (`UC-SUB-07`). |
| Luồng ngoại lệ | E1. **Chặn gói ZIP chứa bom nén, symlink hoặc PDF giả mạo** *(bằng chứng mã nguồn)*: Bộ kiểm định ZIP từ chối ngay trước khi mở giao dịch nếu phát hiện vi phạm định dạng.<br>E2. **Lỗi JS chọn tệp, thiếu khóa giai đoạn bảo vệ thực tập và nhãn quảng bá sai** *(bằng chứng mã nguồn)*: Trang nộp đồ án thiếu hàm JS thoát HTML; nhánh thực tập chưa khóa theo giai đoạn bảo vệ; cả hai trang nhúng nhầm footer quản trị và hiển thị nhãn Gemini AST/TSA sai với cơ chế Winnowing/HMAC thực tế.<br>E3. **Đứt nối B2B và API proctoring/tuân thủ thử nghiệm** *(bằng chứng mã nguồn)*: Bản nộp B2B không có `registration_id` bị ngắt khỏi thẩm định giảng viên và proxy tải tệp; API giám sát mã tuần dùng chuỗi giả lập và thiếu kiểm tra IDOR; lớp kiểm định tuân thủ cuối kỳ mới mô phỏng trên CLI và chưa nối giao diện web. |
| Quy tắc nghiệp vụ | `BR-G08-01`, `BR-G08-02`, `BR-G08-03`, `BR-G08-10`, `BR-G08-11`, `BR-G08-12` |
| Chức năng liên quan | `FN-G08-01`, `FN-G08-04` |
| Bằng chứng triển khai | Mã nguồn: src/api/proctoring/scan_code.php, src/services/CodePlagiarismScanner.php, src/services/ComplianceFinalChecker.php, src/services/CopyrightService.php, src/student/final-submission.php (+2); Bảng CSDL: code_fingerprints, copyright_ledger, enterprise_internships, enterprise_weekly_reports; Kiểm thử: src/tests/test_compliance_rules.php, src/tests/test_internship_full_flow.php, src/tests/test_p1_security.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |

### UC-SUB-06: Thẩm định sản phẩm học thuật cuối kỳ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-06` |
| Tên nghiệp vụ | Thẩm định sản phẩm học thuật cuối kỳ |
| Mục tiêu | Cho phép Giảng viên hướng dẫn xem, tải xuống, kiểm tra báo cáo tuân thủ và xác nhận đạt/yêu cầu chỉnh sửa đối với báo cáo khóa luận hoặc hồ sơ thực tập cuối kỳ của sinh viên mình hướng dẫn. |
| Tác nhân chính | Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên truy cập danh sách sinh viên hướng dẫn (`src/lecturer/students.php`) sau khi sinh viên nộp sản phẩm cuối kỳ. |
| Tiền điều kiện | - Giảng viên đang đăng nhập vai trò `lecturer` và là GVHD của đăng ký mục tiêu.
- Sinh viên đã hoàn tất `UC-SUB-05` (có bản nộp cuối kỳ hợp lệ). |
| Hậu điều kiện | - **Thành công**: Trạng thái thẩm định sản phẩm cuối (`final_submission_status`) và nhận xét chuyên môn được lưu vào CSDL, làm căn cứ xét điều kiện bảo vệ.
- **Thất bại**: Từ chối nếu giảng viên không phải GVHD của sinh viên đó. |
| Luồng chính | 1. [Giảng viên] Mở hồ sơ sinh viên hướng dẫn và tải tệp báo cáo cuối kỳ qua proxy phân quyền -> Hệ thống: Kiểm tra quyền sở hữu hướng dẫn và trả tệp an toàn.
2. [Giảng viên] Xem kết quả quét tuân thủ/trùng lặp đính kèm và nhập nhận xét chuyên môn -> Hệ thống: Kiểm tra CSRF và hợp lệ dữ liệu.
3. [Giảng viên] Chốt kết luận duyệt cho bảo vệ hoặc yêu cầu sinh viên chỉnh sửa bổ sung -> Hệ thống: Lưu trạng thái vào `registrations`/`submissions` và phát thông báo tới sinh viên. |
| Luồng thay thế | A1. **Yêu cầu bổ sung trước bảo vệ**: Giảng viên trả trạng thái cần chỉnh sửa kèm ghi chú cụ thể để sinh viên nộp lại bản cập nhật trong hạn. |
| Luồng ngoại lệ | E1. **Truy cập chéo IDOR**: Giảng viên không được thẩm định sản phẩm của sinh viên không do mình hướng dẫn. |
| Quy tắc nghiệp vụ | `BR-G08-04`, `BR-G08-05`, `BR-G08-06` |
| Chức năng liên quan | `FN-G08-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/late_submissions.php, src/lecturer/students.php; Bảng CSDL: notifications, registrations; Kiểm thử: src/tests/test_p0_p1_p2_remediation.php, src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUB-07: Xử lý ngoại lệ gia hạn nộp muộn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUB-07` |
| Tên nghiệp vụ | Xử lý ngoại lệ gia hạn nộp muộn |
| Mục tiêu | Cho phép Quản trị viên xét duyệt ngoại lệ gia hạn nộp muộn cho sinh viên có lý do chính đáng sau khi hết hạn nộp đề cương hoặc sản phẩm cuối kỳ. |
| Tác nhân chính | Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa, Trưởng khoa |
| Sự kiện kích hoạt | Quản trị viên mở màn hình xử lý ngoại lệ nộp muộn (`src/admin/late_submissions.php`) khi nhận yêu cầu gia hạn. |
| Tiền điều kiện | - Phiên đăng nhập thuộc quyền quản trị (`admin`), thao tác POST có `csrf_token` hợp lệ.
- Đăng ký của sinh viên đã quá hạn nộp chuẩn của đợt học vụ. |
| Hậu điều kiện | - **Thành công**: Cửa sổ ngoại lệ nộp muộn được ghi nhận vào cấu hình `system_settings` / bản ghi đăng ký, cho phép sinh viên nộp bổ sung trong thời hạn cấp phép.
- **Thất bại**: Giữ nguyên trạng thái khóa nộp bài nếu yêu cầu bị từ chối hoặc thiếu mốc thời hạn hợp lệ. |
| Luồng chính | 1. [Quản trị viên] Mở danh sách sinh viên quá hạn nộp tại `admin/late_submissions.php` -> Hệ thống: Liệt kê các hồ sơ quá hạn và lý do xin gia hạn.
2. [Quản trị viên] Nhập thời hạn gia hạn mới và xác nhận phê duyệt ngoại lệ -> Hệ thống: Xác thực CSRF và lưu khóa gia hạn tương thích lược đồ `schema_canon_v3`.
3. [Hệ thống] Mở khóa tạm thời biểu mẫu nộp bài cho sinh viên tương ứng đến hết mốc gia hạn. |
| Luồng thay thế | A1. **Từ chối gia hạn**: Quản trị viên ghi lý do từ chối; hồ sơ giữ nguyên trạng thái không đủ điều kiện bảo vệ. |
| Luồng ngoại lệ | E1. **Giới hạn phạm vi B2B**: Ngoại lệ nộp muộn hiện xử lý thủ công cho nhánh khóa luận nội bộ và chưa bao phủ tự động toàn bộ nhánh thực tập B2B (ghi nhận hạn chế mã nguồn). |
| Quy tắc nghiệp vụ | `BR-G08-04`, `BR-G08-05`, `BR-G08-06` |
| Chức năng liên quan | `FN-G08-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/late_submissions.php, src/lecturer/students.php; Bảng CSDL: notifications, registrations; Kiểm thử: src/tests/test_p0_p1_p2_remediation.php, src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUP-01: Gửi yêu cầu hỗ trợ, đánh giá hướng dẫn và leo thang

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUP-01` |
| Tên nghiệp vụ | Gửi yêu cầu hỗ trợ, đánh giá hướng dẫn và leo thang |
| Mục tiêu | Cho phép sinh viên đang thực hiện đồ án/thực tập gửi yêu cầu trao đổi chính thức gắn hạn SLA 3 ngày làm việc cho CBHD, xác nhận đã giải quyết, chấm đánh giá định kỳ 5 tiêu chí (có ẩn danh) và tạo ca leo thang lên Trưởng khoa kèm quyền đề nghị xem xét lại. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở trang hỗ trợ hướng dẫn trên cổng sinh viên để tạo yêu cầu liên hệ CBHD, xác nhận giải quyết, gửi đánh giá định kỳ hoặc mở ca leo thang cấp Khoa. |
| Tiền điều kiện | - Sinh viên đã đăng nhập hợp lệ và có đăng ký đề tài/thực tập ở trạng thái cho phép (`approved`, đang thực hiện hoặc hoàn tất).<br>- Mọi thao tác POST phải kèm `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Ghi nhận bản ghi mới hoặc cập nhật trạng thái trong `academic_assessment_records` (kèm liên kết nâng trạng thái nếu leo thang từ yêu cầu nguồn).<br>- **Khi thất bại**: Từ chối nếu sai CSRF, chưa đủ 5 điểm đánh giá, thiếu lý do vượt cấp khẩn hoặc thao tác xác nhận chéo người khác. |
| Luồng chính | 1. [Sinh viên] Mở trang hỗ trợ hướng dẫn → Hệ thống: Hiển thị danh sách đề tài đủ điều kiện, 3 biểu mẫu tác nghiệp và lịch sử các bản ghi theo phiên bản.<br>2. [Sinh viên] Gửi yêu cầu liên hệ hỗ trợ tới CBHD → Hệ thống: Kiểm tra CSRF, quyền sở hữu hồ sơ, tính hạn SLA 3 ngày làm việc và lưu trạng thái chờ phản hồi.<br>3. [Sinh viên] Xác nhận đã giải quyết sau khi nhận phản hồi → Hệ thống: Kiểm tra chủ sở hữu sinh viên và lưu trạng thái kèm dấu thời gian xác nhận.<br>4. [Sinh viên] Chấm đủ 5 tiêu chí (thang 1–5) và gửi đánh giá định kỳ → Hệ thống: Tính điểm trung bình và lưu đánh giá kèm cờ ẩn danh (nếu chọn).<br>5. [Sinh viên] Mở ca hỗ trợ leo thang lên Khoa (`extend UC-SUP-03`) → Hệ thống: Kiểm tra mô tả và lý do vượt cấp (nếu mở trực tiếp), lưu ca chờ phân công.<br>6. [Sinh viên (tùy chọn)] Gửi đề nghị xem xét lại đối với ca đã đóng/giải quyết → Hệ thống: Chuyển trạng thái ca sang chờ xem xét lại. |
| Luồng thay thế | A1. **Leo thang trực tiếp không qua yêu cầu liên hệ**: Khi gặp tình huống khẩn cấp (nguy cơ trễ hạn, bất đồng nghiêm trọng, đổi CBHD), sinh viên chọn lý do vượt cấp chuẩn để mở ca thẳng lên Khoa.<br>A2. **Gửi đánh giá công khai danh tính**: Sinh viên có thể tắt chế độ ẩn danh khi gửi đánh giá định kỳ hoặc ca hỗ trợ. |
| Luồng ngoại lệ | E1. **Sai `csrf_token` hoặc chưa có hồ sơ hợp lệ** *(bằng chứng mã nguồn)*: Từ chối thao tác ở HTTP 403 hoặc thông báo thiếu điều kiện hồ sơ thực hiện.<br>E2. **Dữ liệu đầu vào thiếu hoặc vi phạm quy tắc vượt cấp** *(bằng chứng mã nguồn)*: Từ chối nếu thiếu tiêu đề/nội dung liên hệ, thiếu điểm ở bất kỳ tiêu chí nào trong 5 tiêu chí, hoặc bỏ trống lý do vượt cấp khẩn.<br>E3. **Vi phạm quyền sở hữu hoặc sai chuyển trạng thái xem xét lại** *(bằng chứng mã nguồn)*: Chặn xác nhận giải quyết yêu cầu của sinh viên khác (IDOR) và chặn khiếu nại lại ca chưa giải quyết/chưa đóng. |
| Quy tắc nghiệp vụ | `BR-G09-01`, `BR-G09-02`, `BR-G09-03`, `BR-G09-04` |
| Chức năng liên quan | `FN-G09-01` |
| Bằng chứng triển khai | Mã nguồn: src/student/e-profile.php, src/student/supervision-support.php; Bảng CSDL: academic_assessment_records; Kiểm thử: src/tests/run_all.php, src/tests/test_supervision_support_flow.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUP-02: Tiếp nhận yêu cầu hỗ trợ, phản hồi và giải trình SLA

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUP-02` |
| Tên nghiệp vụ | Tiếp nhận yêu cầu hỗ trợ, phản hồi và giải trình SLA |
| Mục tiêu | Cho phép Giảng viên hướng dẫn xem danh sách yêu cầu hỗ trợ từ sinh viên phụ trách, theo dõi hạn phản hồi SLA, gửi phản hồi chính thức và nộp bản giải trình chuyên môn cho các ca hỗ trợ leo thang theo điều phối của Trưởng khoa. |
| Tác nhân chính | Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên truy cập trang yêu cầu hỗ trợ hướng dẫn trên cổng giảng viên để trả lời yêu cầu liên hệ của sinh viên hoặc gửi giải trình cho ca leo thang. |
| Tiền điều kiện | - Giảng viên đăng nhập hợp lệ và yêu cầu/ca hỗ trợ thuộc phạm vi sinh viên mình trực tiếp hướng dẫn (hoặc mình là chủ thể cần giải trình).<br>- Mọi biểu mẫu POST phải có `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Nội dung phản hồi hoặc giải trình được ghi vào bản ghi JSON với mã băm cập nhật và chuyển trạng thái (`RESPONDED` hoặc chờ kết luận).<br>- **Khi thất bại**: Ngoại lệ IDOR, CSRF hoặc sai trạng thái bị chặn sạch, thông báo lỗi hiển thị an toàn mà không đổi CSDL. |
| Luồng chính | 1. [Giảng viên] Truy cập màn hình yêu cầu hỗ trợ hướng dẫn → Hệ thống: Hiển thị danh sách yêu cầu liên hệ, bộ đếm cảnh báo quá hạn SLA và danh sách ca cần giải trình.<br>2. [Giảng viên] Nhập phản hồi cho một yêu cầu liên hệ và gửi POST → Hệ thống: Kiểm tra CSRF, gọi đúng `replyToContactRequest` (4 tham số), xác thực CBHD sở hữu, lưu phản hồi và chuyển trạng thái.<br>3. [Giảng viên] Nhập nội dung giải trình cho ca leo thang và gửi POST → Hệ thống: Kiểm tra CSRF, gọi đúng `submitLecturerExplanation`, xác thực đúng giảng viên/trạng thái ca và chuyển ca sang chờ kết luận. |
| Luồng thay thế | A1. **Biểu mẫu POST đồng bộ tới cầu nối SQL đã đồng bộ chữ ký (P2)**: Cả hai luồng phản hồi và giải trình đi qua biểu mẫu POST kiểm tra CSRF chặt chẽ (đã xác minh qua bộ kiểm thử P2 trên container). |
| Luồng ngoại lệ | E1. **Chặn POST thiếu hoặc sai CSRF** *(bằng chứng mã nguồn & kiểm thử P2)*: Hệ thống từ chối ngay ở mã HTTP 403.<br>E2. **Vi phạm quyền sở hữu IDOR, nội dung rỗng hoặc sai trạng thái ca** *(bằng chứng mã nguồn & kiểm thử P2)*: Tầng lưu trữ từ chối khi nội dung rỗng, giảng viên không hướng dẫn đăng ký đó hoặc ca chưa ở trạng thái cho phép giải trình.<br>E3. **Hạn chế phân tầng kiến trúc** *(bằng chứng mã nguồn)*: Phân hệ chưa tách riêng lớp Application Use Case và dùng chung bảng `academic_assessment_records` với cơ chế tăng `MAX(version) + 1`. |
| Quy tắc nghiệp vụ | `BR-G09-05`, `BR-G09-06` |
| Chức năng liên quan | `FN-G09-02` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/support-requests.php; Bảng CSDL: academic_assessment_records, registrations; Kiểm thử: src/tests/test_p0_p1_p2_remediation.php, src/tests/test_supervision_support_flow.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-SUP-03: Điều phối và giải quyết ca hỗ trợ leo thang

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-SUP-03` |
| Tên nghiệp vụ | Điều phối và giải quyết ca hỗ trợ leo thang |
| Mục tiêu | Trao quyền cho Trưởng khoa giám sát thống kê hỗ trợ toàn khoa, phân công cán bộ thụ lý độc lập (chặn xung đột lợi ích COI với giảng viên bị phản ánh) và ban hành quyết định giải quyết cuối cùng cho các ca hỗ trợ leo thang. |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Sinh viên, Giảng viên |
| Sự kiện kích hoạt | Trưởng khoa mở bảng điều khiển khoa hoặc màn hình quản lý ca hỗ trợ để phân công người xử lý hoặc ban hành kết luận đóng ca leo thang. |
| Tiền điều kiện | - Tác nhân đăng nhập với vai trò Trưởng khoa (hoặc vai trò quản lý học vụ được cổng Khoa cho phép).<br>- Tồn tại ca hỗ trợ leo thang trong hàng chờ; mọi thao tác POST phải kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Ca hỗ trợ cập nhật người xử lý độc lập hoặc quyết định giải quyết chính thức kèm dấu thời gian và băm kiểm chứng.<br>- **Khi thất bại**: Ngoại lệ CSRF, COI (`COI_VIOLATION`) hoặc tóm tắt rỗng bị từ chối và giữ nguyên trạng thái ca. |
| Luồng chính | 1. [Trưởng khoa] Mở trang điều hành Khoa hoặc danh sách ca hỗ trợ → Hệ thống: Nạp thống kê SLA, danh sách ca leo thang theo mức ưu tiên và danh sách giảng viên có thể phân công.<br>2. [Trưởng khoa] Chọn cán bộ xử lý độc lập cho ca hỗ trợ và nhấn phân công → Hệ thống: Kiểm tra CSRF, gọi `assignSupportCaseHandler($caseRecordId, $deanId, $handlerId)`, kiểm tra COI và chuyển trạng thái chờ giải trình/đang xem xét.<br>3. [Trưởng khoa] Chọn phương án xử lý, nhập tóm tắt kết luận và gửi quyết định → Hệ thống: Kiểm tra CSRF, gọi `resolveSupportCase`, ghi nhận quyết định chính thức và chuyển trạng thái đã giải quyết cho sinh viên theo dõi. |
| Luồng thay thế | A1. **Phân công thụ lý không qua bước chờ giải trình**: Khi Trưởng khoa tự nhận xử lý hoặc giao cán bộ độc lập mà tắt cờ yêu cầu giải trình, hệ thống chuyển ca thẳng sang trạng thái đang xem xét. |
| Luồng ngoại lệ | E1. **Chặn POST thiếu hoặc sai CSRF** *(bằng chứng mã nguồn)*: Máy chủ từ chối tức thì ở HTTP 403.<br>E2. **Vi phạm xung đột lợi ích (`COI_VIOLATION`) hoặc thiếu tóm tắt quyết định** *(bằng chứng mã nguồn)*: Tầng lưu trữ từ chối phân công cán bộ trùng với giảng viên bị phản ánh và từ chối đóng ca nếu thiếu nội dung kết luận.<br>E3. **Hạn chế kiến trúc và thông báo đẩy** *(bằng chứng mã nguồn)*: Thiếu lớp Application Use Case tách rời, thiếu bộ kiểm thử HTTP E2E riêng cho cổng Trưởng khoa và chưa có cơ chế đẩy thông báo tự động khi phân công hoặc quá hạn SLA. |
| Quy tắc nghiệp vụ | `BR-G09-07`, `BR-G09-08` |
| Chức năng liên quan | `FN-G09-03` |
| Bằng chứng triển khai | Mã nguồn: src/dean/dashboard.php, src/dean/support-cases.php, src/student/e-profile.php; Bảng CSDL: academic_assessment_records; Kiểm thử: src/tests/test_p0_p1_p2_remediation.php, src/tests/test_supervision_support_flow.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |
