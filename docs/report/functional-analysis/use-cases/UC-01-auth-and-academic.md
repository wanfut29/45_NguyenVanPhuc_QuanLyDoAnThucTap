# Đặc Tả Use Case Chuẩn Hóa — Cụm 01: Định danh, Tài khoản và Quản lý Học vụ (D01–D02)

Tài liệu đặc tả chi tiết **13 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-ID-01` | Đăng nhập hệ thống | Người tra cứu công khai | Độc lập | `FN-G01-01`, `FN-G01-03` | Đã triển khai nhưng còn hạn chế |
| 2 | `UC-ID-02` | Đăng xuất và hủy phiên làm việc | Người dùng đã xác thực | Độc lập | `FN-G01-01` | Đã triển khai nhưng còn hạn chế |
| 3 | `UC-ID-03` | Khôi phục và đặt lại mật khẩu | Người tra cứu công khai | `<<extend>>` `UC-ID-01` (EP: Quên mật khẩu tại màn hình đăng nhập) | `FN-G01-04` | Đã triển khai nhưng còn hạn chế |
| 4 | `UC-ID-04` | Quản lý hồ sơ cá nhân và đổi mật khẩu | Người dùng đã xác thực | Độc lập | `FN-G01-06` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-ID-05` | Quản lý kỹ năng tự khai báo và chia sẻ ứng viên Opt-in | Sinh viên | `Generalization` của `UC-ID-04` | `FN-G13-04` | Đã triển khai nhưng còn hạn chế |
| 6 | `UC-ID-06` | Đăng ký tài khoản đối tác doanh nghiệp | Doanh nghiệp | Độc lập | `FN-G01-02` | Đang triển khai hoặc chưa hoàn chỉnh |
| 7 | `UC-ID-07` | Quản trị tài khoản người dùng và phân quyền RBAC | Quản trị viên, Quản trị kỹ thuật, Giáo vụ khoa | Độc lập | `FN-G01-05` | Đã triển khai nhưng còn hạn chế |
| 8 | `UC-ACA-01` | Quản lý đợt đăng ký, học kỳ và mốc thời gian | Quản trị viên, Trưởng khoa | Độc lập | `FN-G02-01` | Đã triển khai nhưng còn hạn chế |
| 9 | `UC-ACA-02` | Quản lý giảng viên và định mức hướng dẫn | Trưởng khoa, Quản trị viên | Độc lập | `FN-G02-03` | Đã triển khai nhưng còn hạn chế |
| 10 | `UC-ACA-03` | Quản lý hồ sơ và điều kiện học vụ sinh viên | Quản trị viên, Giáo vụ khoa | Độc lập | `FN-G02-02` | Đã triển khai nhưng còn hạn chế |
| 11 | `UC-ACA-04` | Gửi và phê duyệt yêu cầu ngoại lệ học vụ | Sinh viên, Trưởng khoa | Độc lập | `FN-G02-04` | Đã triển khai nhưng còn hạn chế |
| 12 | `UC-ACA-05` | Đồng bộ dữ liệu đào tạo từ hệ thống ERP | Quản trị viên, Quản trị kỹ thuật, Hệ thống ERP | Độc lập | `FN-G02-06` | Đang triển khai hoặc chưa hoàn chỉnh |
| 13 | `UC-ACA-06` | Quản lý biểu mẫu và văn bản hành chính học vụ | Quản trị viên, Giáo vụ khoa | Độc lập | `FN-G02-05` | Đã triển khai nhưng còn hạn chế |

### UC-ID-01: Đăng nhập hệ thống

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-01` |
| Tên nghiệp vụ | Đăng nhập hệ thống |
| Mục tiêu | Cho phép 7 vai trò người dùng xác thực danh tính bằng tài khoản nội bộ hoặc đăng nhập một lần Google SSO (OAuth 2.0 + reCAPTCHA v3), khởi tạo phiên làm việc với mã phiên tái tạo và kiểm tra định kỳ trạng thái tài khoản mỗi 300 giây nhằm thiết lập cổng kiểm soát truy cập tập trung trước khi sử dụng hệ thống. |
| Tác nhân chính | Người tra cứu công khai |
| Tác nhân phụ | Dịch vụ xác thực ngoài |
| Sự kiện kích hoạt | Người dùng chưa xác thực truy cập trang đăng nhập hệ thống để gửi thông tin tài khoản nội bộ hoặc chọn phương thức đăng nhập bằng tài khoản Google. |
| Tiền điều kiện | - Tài khoản đã tồn tại trong cơ sở dữ liệu ở trạng thái hoạt động (`is_active = 1`, `account_status` là `active` hoặc `graduated`).<br>- Nếu là vai trò doanh nghiệp, tài khoản phải gắn với một liên kết đại diện hoạt động thuộc doanh nghiệp đã xác thực (`is_verified = 1`).<br>- Với luồng Google SSO: cấu hình `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `APP_URL` đầy đủ (đóng an toàn nếu thiếu) và email thuộc miền `@ctuet.edu.vn` hoặc `@student.ctuet.edu.vn`. |
| Hậu điều kiện | - **Khi thành công**: Người dùng sở hữu phiên làm việc với ID phiên tái tạo, cookie phiên gắn trình duyệt (và cập nhật `google_id` nếu qua Google SSO) rồi được điều hướng vào cổng vai trò tương ứng.<br>- **Khi thất bại**: Không có biến phiên nào được cấp (hoặc phiên bị hủy nếu rơi vào nhánh lỗi điều hướng vai trò `admin` khi đăng nhập Google); trình duyệt quay lại trang đăng nhập kèm thông báo lỗi. |
| Luồng chính | 1. [Người dùng chưa xác thực] Truy cập trang đăng nhập và gửi tên đăng nhập/email, mật khẩu (kèm token reCAPTCHA nếu bật) → Hệ thống: Nạp trang, kiểm tra tính hợp lệ token chống tự động hóa trước khi đối chiếu thông tin.<br>2. [Hệ thống] Tra cứu hồ sơ người dùng theo tên đăng nhập hoặc email và đối chiếu hàm băm mật khẩu → Hệ thống: Xác nhận thông tin khớp với bản ghi tài khoản.<br>3. [Hệ thống] Kiểm tra trạng thái hoạt động của tài khoản và tư cách đại diện doanh nghiệp (nếu có) → Hệ thống: Chấp nhận xác thực và ghi nhận thời điểm đăng nhập cuối.<br>4. [Hệ thống] Tái tạo mã định danh phiên mới và nạp ngữ cảnh phân quyền vào phiên làm việc → Hệ thống: Thiết lập phiên làm việc an toàn trên máy chủ.<br>5. [Hệ thống] Ánh xạ vai trò người dùng tới đường dẫn cổng làm việc tương ứng → Hệ thống: Điều hướng trình duyệt vào bảng điều khiển của vai trò đó.<br>6. [Người dùng đã đăng nhập] Tương tác trên các trang chức năng trong thời gian mở phiên → Hệ thống: Kiểm tra lại trạng thái tài khoản từ CSDL theo chu kỳ tối đa 300 giây (hoặc mỗi lượt với vai trò doanh nghiệp). |
| Luồng thay thế | A1. **Đăng nhập bằng email**: Ở bước 2, nếu không tìm thấy theo tên đăng nhập, hệ thống tự động tra cứu tiếp theo địa chỉ email.<br>A2. **Phiên làm việc còn hiệu lực**: Nếu người dùng mở lại trang đăng nhập khi đã có phiên hợp lệ, hệ thống bỏ qua biểu mẫu và chuyển thẳng tới cổng làm việc tương ứng.<br>A3. **Đăng nhập qua Google SSO (OAuth 2.0)**: Người dùng nội bộ chọn nút đăng nhập Google; hệ thống sinh tham số `state` chống CSRF, chuyển hướng sang Google xác thực, tiếp nhận callback, kiểm tra chữ ký `state`, xác minh email thuộc hai tên miền trường, cập nhật `google_id`, tái tạo ID phiên và điều hướng vào cổng vai trò.<br>A4. **Chế độ reCAPTCHA cô lập cho kiểm thử**: Trong môi trường phát triển/kiểm thử bật cờ cô lập, hệ thống bỏ qua gọi API reCAPTCHA bên ngoài nhưng vẫn giữ kiểm tra nghiêm ngặt ở môi trường sản xuất. |
| Luồng ngoại lệ | E1. **Sai thông tin xác thực hoặc thiếu dữ liệu** *(bằng chứng mã nguồn)*: Trả về thông báo lỗi chung nhằm hạn chế dò quét định danh tài khoản.<br>E2. **Tài khoản bị đình chỉ hoặc doanh nghiệp chưa xác thực** *(bằng chứng mã nguồn)*: Từ chối tạo phiên ngay lập tức; nếu tài khoản bị khóa giữa chừng khi đang có phiên, hệ thống ép đăng xuất ở chu kỳ kiểm tra lại sau tối đa 300 giây.<br>E3. **Thiếu kiểm tra cờ xóa mềm và thiếu CSRF ở biểu mẫu nội bộ** *(hạn chế mã nguồn)*: Truy vấn đăng nhập chưa lọc đồng bộ `is_deleted`/`deleted_at`; biểu mẫu đăng nhập nội bộ chưa kiểm tra `csrf_token` và gọi khởi tạo phiên thô trước tầng thiết lập thuộc tính cookie.<br>E4. **Lỗi cấu hình hoặc thiếu nhánh điều hướng vai trò `admin` khi dùng Google SSO** *(bằng chứng mã nguồn)*: Thiếu cấu hình bí mật hoặc sai URL callback sẽ đóng an toàn (`fail-closed`); cấu trúc rẽ nhánh điều hướng cục bộ hiện bỏ sót trường hợp `admin` khiến phiên vừa tạo bị hủy ngay sau callback. |
| Quy tắc nghiệp vụ | `BR-G01-01`, `BR-G01-02`, `BR-G01-03`, `BR-G01-04`, `BR-G01-05`, `BR-G01-09`, `BR-G01-10`, `BR-G01-11`, `BR-G01-12` |
| Chức năng liên quan | `FN-G01-01`, `FN-G01-03` |
| Bằng chứng triển khai | Mã nguồn: src/login.php, src/logout.php, src/services/GoogleAuth.php, src/services/GoogleIntegrationHttp.php, src/services/GoogleOAuthPolicy.php (+1); Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_auth_hardening.php, src/tests/test_identity_module.php, src/tests/test_p0_security.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ID-02: Đăng xuất và hủy phiên làm việc

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-02` |
| Tên nghiệp vụ | Đăng xuất và hủy phiên làm việc |
| Mục tiêu | Cho phép người dùng đã đăng nhập ở mọi vai trò kết thúc chủ động phiên làm việc hiện tại, xóa sạch toàn bộ dữ liệu phiên trên máy chủ, thu hồi cookie phiên trên trình duyệt và chuyển hướng an toàn ra khỏi khu vực nội bộ nhằm ngăn truy cập trái phép trên thiết bị dùng chung. |
| Tác nhân chính | Người dùng đã xác thực |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Người dùng đã đăng nhập nhấn nút "Đăng xuất" trên thanh điều hướng của cổng làm việc hoặc truy cập điểm cuối đăng xuất của hệ thống. |
| Tiền điều kiện | - Người dùng đang sở hữu một phiên làm việc hợp lệ hoặc cookie phiên tồn tại trên trình duyệt. |
| Hậu điều kiện | - **Khi thành công**: Toàn bộ biến `$_SESSION` được làm rỗng, phiên máy chủ bị hủy (`session_destroy`), cookie phiên hết hạn quá khứ và trình duyệt chuyển về trang đăng nhập/trang chủ công khai.<br>- **Khi thất bại**: Người dùng vẫn bị chặn không giữ được quyền truy cập tiếp các tài nguyên yêu cầu xác thực nếu khóa phiên đã bị xóa cục bộ. |
| Luồng chính | 1. [Người dùng đã xác thực] Kích hoạt hành động đăng xuất từ giao diện cổng đang sử dụng → Hệ thống: Tiếp nhận yêu cầu tại điểm cuối đăng xuất.<br>2. [Hệ thống] Nạp ngữ cảnh phiên hiện tại thông qua bộ quản lý phiên → Hệ thống: Xác định định danh phiên cần giải phóng.<br>3. [Hệ thống] Xóa rỗng mảng dữ liệu phiên trong bộ nhớ và phát lệnh hủy tệp phiên trên máy chủ → Hệ thống: Thu hồi hoàn toàn trạng thái xác thực phía máy chủ.<br>4. [Hệ thống] Ghi đè cookie phiên với thời gian hết hạn trong quá khứ (giữ đúng tham số path/domain/HttpOnly/SameSite) → Hệ thống: Yêu cầu trình duyệt loại bỏ cookie phiên.<br>5. [Hệ thống] Thiết lập header chống lưu đệm trình duyệt và chuyển hướng → Hệ thống: Đưa người dùng về trang đăng nhập hoặc trang chủ công khai. |
| Luồng thay thế | A1. **Tự động đăng xuất khi phiên hết hạn hoặc bị khóa**: Nếu tài khoản bị khóa giữa phiên (phát hiện ở chu kỳ 300 giây) hoặc hết hạn không hoạt động, hệ thống kích hoạt hủy phiên tương tự và đẩy người dùng về màn hình đăng nhập kèm thông báo lý do. |
| Luồng ngoại lệ | E1. **Hành vi trình duyệt quay lại trang nội bộ qua cache** *(bằng chứng mã nguồn)*: Header chống lưu đệm ngăn trình duyệt tải lại trạng thái nhạy cảm bằng nút Back; mọi thao tác tiếp theo đều thất bại ở lớp kiểm tra xác thực vì phiên máy chủ đã bị hủy.<br>E2. **Hạn chế phương thức gọi đăng xuất** *(hạn chế mã nguồn)*: Một số điểm liên kết đăng xuất dùng yêu cầu HTTP `GET` thông thường không kèm `csrf_token` riêng nên về lý thuyết dễ bị kích hoạt ép đăng xuất nếu chèn ảnh/liên kết chéo trang. |
| Quy tắc nghiệp vụ | `BR-G01-02`, `BR-G01-03`, `BR-G01-05` |
| Chức năng liên quan | `FN-G01-01` |
| Bằng chứng triển khai | Mã nguồn: src/login.php, src/logout.php, src/services/RecaptchaService.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_auth_hardening.php, src/tests/test_identity_module.php, src/tests/test_security_integrity.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ID-03: Khôi phục và đặt lại mật khẩu

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-03` |
| Tên nghiệp vụ | Khôi phục và đặt lại mật khẩu |
| Mục tiêu | Cho phép người dùng bị quên mật khẩu khởi tạo yêu cầu khôi phục qua email đã đăng ký; hệ thống sinh mã bí mật một lần (lưu băm SHA-256, hiệu lực 1.800 giây), gửi liên kết qua SMTP và cho phép đặt lại mật khẩu mới trong giao dịch khóa hàng chống dùng lại mã, đồng thời chống dò quét email và giới hạn tần suất. |
| Tác nhân chính | Người tra cứu công khai |
| Tác nhân phụ | Dịch vụ Email & Lưu trữ ngoài |
| Sự kiện kích hoạt | Người dùng chưa đăng nhập chọn liên kết "Quên mật khẩu" tại màn hình đăng nhập và gửi địa chỉ email khôi phục, hoặc mở liên kết đặt lại mật khẩu nhận được từ hộp thư. |
| Tiền điều kiện | - Email khôi phục thuộc tài khoản hiện hữu, đang hoạt động (`is_deleted = 0`).<br>- Phiên gửi yêu cầu chưa vượt ngưỡng giới hạn tần suất (IP / trình duyệt / email hoặc token).<br>- Mã đặt lại mật khẩu còn trong thời hạn hiệu lực 1.800 giây kể từ lúc tạo. |
| Hậu điều kiện | - **Khi thành công**: Bản ghi token khôi phục bị tiêu thụ và xóa vĩnh viễn; hàm băm mật khẩu mới có hiệu lực ngay cho các lần đăng nhập kế tiếp.<br>- **Khi thất bại**: Mật khẩu hiện tại không đổi; token hết hạn bị loại bỏ hoặc bị giữ nguyên chưa tiêu thụ nếu chỉ sai xác nhận nhập lại. |
| Luồng chính | 1. [Người dùng] Truy cập trang quên mật khẩu, nhập email và gửi biểu mẫu → Hệ thống: Kiểm tra CSRF và bộ giới hạn tần suất theo IP, trình duyệt, email.<br>2. [Hệ thống] Tra cứu tài khoản đang hoạt động theo email (trả thông báo chung bất kể kết quả) → Hệ thống: Nếu hợp lệ, sinh token ngẫu nhiên 32 byte và lưu băm SHA-256 với hạn 1.800 giây.<br>3. [Hệ thống] Gửi liên kết đặt lại mật khẩu trực tiếp qua SMTP → Hệ thống: Hiển thị hướng dẫn người dùng kiểm tra hộp thư điện tử.<br>4. [Người dùng] Mở liên kết kèm token, nhập mật khẩu mới, xác nhận lại và gửi biểu mẫu → Hệ thống: Kiểm tra CSRF, giới hạn tần suất, định dạng và độ khớp hai lần nhập.<br>5. [Hệ thống] Mở giao dịch khóa hàng bản ghi token, xóa token đã sử dụng và cập nhật mật khẩu mới đã băm → Hệ thống: Hoàn tất giao dịch và thông báo đặt lại thành công. |
| Luồng thay thế | A1. **Xếp hàng đợi email bất đồng bộ** *(chưa kích hoạt ở luồng này)*: Dịch vụ thư điện tử có hỗ trợ phương thức đưa thư vào bảng `mail_queue`, nhưng quy trình quên mật khẩu hiện gọi trực tiếp chế độ gửi đồng bộ qua SMTP. |
| Luồng ngoại lệ | E1. **Vượt ngưỡng giới hạn tần suất (Rate Limit)** *(bằng chứng mã nguồn)*: Từ chối sinh token mới hoặc đặt lại mật khẩu và yêu cầu chờ hết cửa sổ 900 giây.<br>E2. **Token không hợp lệ, đã dùng hoặc hết hạn sau 1.800 giây** *(bằng chứng mã nguồn)*: Hiển thị cảnh báo liên kết không hợp lệ ngay khi truy cập hoặc lúc gửi biểu mẫu.<br>E3. **Truy vấn đua tranh (Race condition) dùng lại token đồng thời** *(bằng chứng mã nguồn)*: Khóa hàng mức giao dịch bảo đảm chỉ duy nhất một yêu cầu tiêu thụ thành công token; yêu cầu song song thất bại an toàn.<br>E4. **Hạn chế kỹ thuật còn tồn tại** *(bằng chứng mã nguồn)*: Hai trang giao diện gọi `session_start()` thô trước tầng quản lý phiên; mật khẩu tối thiểu giao diện mới kiểm tra 6 ký tự; lớp lưu trữ để trống `user_id` trong `password_resets` và chưa lọc `deleted_at IS NULL`. |
| Quy tắc nghiệp vụ | `BR-G01-13`, `BR-G01-14`, `BR-G01-15`, `BR-G01-16`, `BR-G01-17` |
| Chức năng liên quan | `FN-G01-04` |
| Bằng chứng triển khai | Mã nguồn: src/forgot-password.php, src/reset-password.php, src/services/MailService.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_auth_hardening.php, src/tests/test_qa0_concurrency_race.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ID-04: Quản lý hồ sơ cá nhân và đổi mật khẩu

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-04` |
| Tên nghiệp vụ | Quản lý hồ sơ cá nhân và đổi mật khẩu |
| Mục tiêu | Cho phép người dùng đã đăng nhập ở từng vai trò cập nhật thông tin liên hệ, chuyên môn hoặc thông tin pháp nhân doanh nghiệp và đổi mật khẩu tài khoản; đồng thời bảo đảm Hồ sơ cá nhân sinh viên (`SELF_DECLARED`) luôn tách biệt hoàn toàn với Hồ sơ học thuật điện tử (`E-Profile`) chỉ đọc của nhà trường (`INV-CORE-01`). |
| Tác nhân chính | Người dùng đã xác thực |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Người dùng đã đăng nhập mở mục "Hồ sơ cá nhân" trên cổng vai trò tương ứng và gửi biểu mẫu cập nhật thông tin, đổi mật khẩu hoặc cấu hình chia sẻ ứng viên. |
| Tiền điều kiện | - Người dùng đã đăng nhập hợp lệ vào đúng cổng vai trò được phân quyền.<br>- Nếu giảng viên bật tái tạo vector chuyên môn AI, chính sách xử lý AI bên ngoài phải cho phép tác vụ tương ứng.<br>- Nếu doanh nghiệp cập nhật thông tin đơn vị, tài khoản phải gắn với quyền đại diện doanh nghiệp hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Thông tin cá nhân/pháp nhân, kỹ năng tự khai báo (`users.skills`) hoặc mật khẩu mới được lưu bền vững; tùy chọn Opt-in tuyển dụng của sinh viên được cập nhật.<br>- **Khi thất bại**: Thay đổi bị từ chối khi sai CSRF, sai mật khẩu hiện tại (tại cổng đã chuẩn hóa) hoặc lỗi tệp tải lên; dữ liệu gốc được giữ nguyên. |
| Luồng chính | 1. [Người dùng đã đăng nhập] Mở trang hồ sơ cá nhân thuộc cổng vai trò của mình → Hệ thống: Nạp thông tin cá nhân/pháp nhân hiện có (cổng sinh viên chỉ hiển thị dữ liệu tự quản lý và Opt-in, tách biệt khỏi E-Profile).<br>2. [Người dùng đã đăng nhập] Chỉnh sửa thông tin liên hệ, chuyên môn hoặc kỹ năng tự khai báo và gửi POST → Hệ thống: Kiểm tra CSRF, xác thực dữ liệu hợp lệ, lưu cập nhật và kích hoạt lại vector chuyên môn (nếu là giảng viên).<br>3. [Người dùng đã đăng nhập] Gửi biểu mẫu đổi mật khẩu tài khoản → Hệ thống: Kiểm tra CSRF, đối chiếu mật khẩu hiện tại và độ dài tối thiểu `>= 8` ký tự (trên cổng sinh viên/quản trị) trước khi băm lưu mật khẩu mới.<br>4. [Sinh viên] Thay đổi tùy chọn đồng ý tham gia kết nối ứng viên doanh nghiệp (Opt-in) → Hệ thống: Kiểm tra CSRF và lưu tùy chọn riêng vào bảng cấu hình hệ thống. |
| Luồng thay thế | A1. **Bỏ qua tạo vector khi AI ngoại tuyến hoặc tắt chính sách**: Khi cập nhật hồ sơ giảng viên mà dịch vụ AI không khả dụng hoặc bị chặn bởi chính sách AI, thông tin văn bản vẫn được lưu bình thường trong bảng người dùng. |
| Luồng ngoại lệ | E1. **Từ chối CSRF hoặc mật khẩu cũ không khớp tại Quản trị và Sinh viên** *(đã xác minh sau P0)*: Cổng quản trị và sinh viên áp dụng `CsrfManager` và bắt buộc kiểm tra mật khẩu hiện tại cùng độ dài tối thiểu 8 ký tự; sai CSRF trả mã HTTP 403.<br>E2. **Chưa đồng bộ kiểm tra mật khẩu hiện tại ở 3 cổng còn lại** *(hạn chế mã nguồn)*: Cổng Trưởng khoa, Giảng viên và Doanh nghiệp vẫn cho phép đổi mật khẩu trực tiếp mà chưa đối chiếu mật khẩu hiện tại và chưa tái tạo ID phiên.<br>E3. **Chưa nối CRUD chuẩn hóa bảng `skills`/`user_skills`** *(hạn chế mã nguồn)*: Hồ sơ sinh viên đã tuân thủ ranh giới `INV-CORE-01` nhưng kỹ năng tự khai báo (`SELF_DECLARED`) vẫn lưu dạng chuỗi trên cột `users.skills` thay vì chuẩn hóa quan hệ nhiều-nhiều. |
| Quy tắc nghiệp vụ | `BR-G01-22`, `BR-G01-23`, `BR-G01-24` |
| Chức năng liên quan | `FN-G01-06` |
| Bằng chứng triển khai | Mã nguồn: src/admin/profile.php, src/api/enterprise/profile.php, src/dean/profile.php, src/enterprise/profile.php, src/lecturer/profile.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_candidate_discovery_optin.php, src/tests/test_ep02_profile_read_model.php, src/tests/test_ui01_student_profile.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ID-05: Quản lý kỹ năng tự khai báo và chia sẻ ứng viên Opt-in

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-05` |
| Tên nghiệp vụ | Quản lý kỹ năng tự khai báo và chia sẻ ứng viên Opt-in |
| Mục tiêu | Bảo đảm hồ sơ cá nhân sinh viên (`SELF_DECLARED` tại `student/profile.php`) hoàn toàn tách biệt với E-Profile chính thức (`INV-CORE-01`), cho phép sinh viên tự quản lý kỹ năng tự khai báo và chủ động bật/tắt tùy chọn chia sẻ hồ sơ ứng viên tự nguyện (`Opt-in`) cho giảng viên và doanh nghiệp. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên truy cập trang Hồ sơ cá nhân để chỉnh sửa liên hệ, kỹ năng tự khai báo, đổi mật khẩu hoặc thay đổi công tắc Opt-in chia sẻ ứng viên. |
| Tiền điều kiện | - Sinh viên đăng nhập hợp lệ với vai trò `student`.<br>- Mọi yêu cầu POST cập nhật thông tin, mật khẩu hoặc công tắc Opt-in phải kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Thông tin cá nhân tự khai báo và hai khóa cấu hình Opt-in trong `system_settings` được cập nhật, tác động tức thì tới danh sách ứng viên ở cổng gợi ý.<br>- **Khi thất bại**: Từ chối HTTP 403 khi sai CSRF hoặc giữ nguyên dữ liệu nếu sai mật khẩu cũ/dưới 8 ký tự. |
| Luồng chính | 1. [Sinh viên] Mở trang Hồ sơ cá nhân → Hệ thống: Nạp thông tin cá nhân, `users.skills` (`SELF_DECLARED`) và trạng thái hai công tắc Opt-in (tách biệt hoàn toàn khỏi E-Profile).<br>2. [Sinh viên] Chỉnh sửa liên hệ, định hướng, kỹ năng tự khai báo hoặc mật khẩu và gửi POST → Hệ thống: Xác thực CSRF, kiểm tra mật khẩu cũ/độ dài `>= 8` (khi đổi mật khẩu) và lưu cập nhật.<br>3. [Sinh viên] Bật hoặc tắt tùy chọn chia sẻ hồ sơ tới giảng viên và doanh nghiệp rồi gửi POST → Hệ thống: Kiểm tra CSRF và định danh phiên sinh viên.<br>4. [Hệ thống] Lưu hai khóa Opt-in vào `system_settings` → Hệ thống: Tải lại giao diện kèm trạng thái công tắc mới.<br>5. [Hệ thống gợi ý / tuyển dụng] Đọc trạng thái Opt-in khi truy vấn ứng viên → Hệ thống: Chỉ đưa sinh viên vào danh sách gợi ý khi khóa tương ứng bằng `'1'`. |
| Luồng thay thế | A1. **Điều hướng phân tách trên thanh menu**: Giao diện hiển thị rõ hai đường dẫn riêng biệt tới Hồ sơ cá nhân (`SELF_DECLARED`) và E-Profile chính thức (`SCHOOL_AUTHORITATIVE`), tương tự nguyên tắc tách biệt ở cổng giảng viên. |
| Luồng ngoại lệ | E1. **Từ chối khi sai CSRF, sai vai trò hoặc mật khẩu cũ không khớp** *(bằng chứng mã nguồn)*: Chặn HTTP 403 với CSRF sai, khóa cứng `student_id` theo phiên chống IDOR và từ chối mật khẩu mới `< 8` ký tự.<br>E2. **Chưa chuẩn hóa CRUD hai bảng `skills`/`user_skills` và nhúng footer quản trị** *(bằng chứng mã nguồn)*: Kỹ năng sinh viên hiện lưu dạng chuỗi trên `users.skills` và trang cá nhân vẫn dùng chân trang chung khối quản trị. |
| Quy tắc nghiệp vụ | `BR-G13-10`, `BR-G13-11`, `BR-G13-12` |
| Chức năng liên quan | `FN-G13-04` |
| Bằng chứng triển khai | Mã nguồn: src/enterprise/talent-hunter.php, src/lecturer/profile.php, src/student/dashboard.php, src/student/e-profile.php, src/student/profile.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_candidate_discovery_optin.php, src/tests/test_p0_p1_p2_remediation.php, src/tests/test_ui01_student_profile.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ID-06: Đăng ký tài khoản đối tác doanh nghiệp

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-06` |
| Tên nghiệp vụ | Đăng ký tài khoản đối tác doanh nghiệp |
| Mục tiêu | Cung cấp cổng đăng nhập riêng cho vai trò doanh nghiệp và trang tự đăng ký đối tác B2B để doanh nghiệp mới khai báo pháp nhân (tên đơn vị, mã số thuế, người liên hệ) chờ quản trị viên phê duyệt, tách biệt luồng truy cập bên ngoài khỏi khu vực học thuật nội bộ. |
| Tác nhân chính | Doanh nghiệp |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Đại diện doanh nghiệp truy cập cổng đăng nhập doanh nghiệp để xác thực, hoặc doanh nghiệp mới điền và gửi biểu mẫu đăng ký tài khoản đối tác trực tuyến. |
| Tiền điều kiện | - Đối với đăng nhập doanh nghiệp: tài khoản mang vai trò `enterprise` đang hoạt động, doanh nghiệp liên kết đã xác thực (`is_verified = 1`) và có bản ghi thành viên đại diện hợp lệ.<br>- Đối với tự đăng ký: chưa vượt ngưỡng giới hạn tần suất đăng ký theo IP, trình duyệt và email trong 3.600 giây. |
| Hậu điều kiện | - **Khi thành công (đăng nhập)**: Đại diện doanh nghiệp truy cập được các chức năng tuyển dụng và quản lý thực tập của đúng doanh nghiệp gắn kết.<br>- **Khi thất bại**: Cổng đăng nhập từ chối kèm thông báo lỗi; trang tự đăng ký hiện tại dừng ở lỗi thực thi nên chưa tạo được cặp bản ghi doanh nghiệp và tài khoản hợp lệ. |
| Luồng chính | 1. [Đại diện doanh nghiệp] Truy cập cổng đăng nhập doanh nghiệp và gửi thông tin tài khoản → Hệ thống: Xác thực mật khẩu, vai trò `enterprise` và quyền đại diện doanh nghiệp đã xác thực.<br>2. [Hệ thống] Khởi tạo phiên làm việc gắn thông tin doanh nghiệp chủ quản → Hệ thống: Điều hướng vào bảng điều khiển doanh nghiệp.<br>3. [Doanh nghiệp mới] Truy cập trang tự đăng ký, nhập thông tin công ty, mã số thuế, tài khoản và gửi POST → Hệ thống: Tiếp nhận yêu cầu đăng ký tại điểm xử lý B2B.<br>4. [Hệ thống (hiện trạng mã nguồn)] Khởi tạo lớp bảo vệ giới hạn tần suất không đủ tham số bắt buộc → Hệ thống: Phát sinh lỗi thực thi ngay ở khâu tiếp nhận POST, làm gián đoạn quá trình ghi nhận hồ sơ đăng ký tự động. |
| Luồng thay thế | A1. **Khởi tạo tài khoản đối tác qua cổng quản trị**: Do luồng tự đăng ký gặp lỗi thực thi, quản trị viên trực tiếp tạo hồ sơ doanh nghiệp, gán tài khoản và liên kết đại diện tại phân hệ quản trị doanh nghiệp (`UC-ENT-01`). |
| Luồng ngoại lệ | E1. **Sai vai trò hoặc doanh nghiệp chưa được xác thực tại cổng đăng nhập** *(bằng chứng mã nguồn)*: Tài khoản thuộc vai trò khác hoặc thiếu liên kết đại diện hợp lệ bị từ chối tạo phiên.<br>E2. **Liên kết quên mật khẩu tĩnh và thiếu bảo vệ CSRF** *(bằng chứng mã nguồn)*: Liên kết "Quên mật khẩu" trên giao diện đăng nhập doanh nghiệp trỏ tới dấu neo tĩnh; cả hai trang đăng nhập và tự đăng ký doanh nghiệp chưa kiểm tra `csrf_token`.<br>E3. **Lỗi khởi tạo hàm tạo bộ giới hạn tần suất khi tự đăng ký** *(bằng chứng mã nguồn)*: Lời gọi khởi tạo lớp giới hạn tần suất truyền 0 đối số dù hàm tạo yêu cầu tham số phụ thuộc, gây lỗi hệ thống ngay khi nhận biểu mẫu POST.<br>E4. **Lỗi thiết kế câu lệnh lược đồ doanh nghiệp khi tự đăng ký** *(bằng chứng mã nguồn)*: Nhánh tạo bản ghi doanh nghiệp bỏ qua cột mã số thuế bắt buộc (`tax_code`), cố gán khóa chính trùng mã tài khoản và thiếu bước chèn bảng liên kết thành viên đại diện. |
| Quy tắc nghiệp vụ | `BR-G01-06`, `BR-G01-07`, `BR-G01-08` |
| Chức năng liên quan | `FN-G01-02` |
| Bằng chứng triển khai | Mã nguồn: src/register_enterprise.php; Bảng CSDL: enterprise_memberships; Kiểm thử: src/tests/test_b2b_portal.php, src/tests/test_enterprise_authorization_integrity.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-ID-07: Quản trị tài khoản người dùng và phân quyền RBAC

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ID-07` |
| Tên nghiệp vụ | Quản trị tài khoản người dùng và phân quyền RBAC |
| Mục tiêu | Cung cấp cơ chế phân quyền dựa trên vai trò (RBAC) 7 cấp và giao diện quản trị tập trung cho phép Quản trị viên kỹ thuật, Quản trị viên và Giáo vụ khoa tạo mới, tìm kiếm, chỉnh sửa, khóa/mở khóa, đặt lại mật khẩu và xóa mềm tài khoản kèm nhật ký kiểm toán, bảo toàn tài khoản quản trị cuối cùng và ngăn leo thang đặc quyền. |
| Tác nhân chính | Quản trị viên, Quản trị kỹ thuật, Giáo vụ khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên kỹ thuật, Quản trị viên hoặc Giáo vụ khoa truy cập trang quản lý người dùng để lọc danh sách, tạo tài khoản mới hoặc thực hiện khóa/mở khóa, sửa, xóa tài khoản. |
| Tiền điều kiện | - Người thao tác đã đăng nhập và được xác nhận quyền quản lý người dùng từ trạng thái CSDL hiện hành.<br>- Thao tác chỉnh sửa/khóa/xóa tài khoản đích phải hợp lệ theo phân cấp vai trò và không làm hệ thống mất toàn bộ quản trị viên cấp cao đang hoạt động. |
| Hậu điều kiện | - **Khi thành công**: Tài khoản được thêm mới, cập nhật vai trò/trạng thái hoặc đánh dấu xóa mềm đúng phân cấp đặc quyền và ghi nhật ký kiểm toán ở bảng quản trị chính.<br>- **Khi thất bại**: Thao tác vi phạm phân cấp bị từ chối với HTTP 403 mà không thay đổi quyền hay trạng thái tài khoản đích. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa] Mở giao diện quản lý tài khoản và lọc theo từ khóa hoặc vai trò → Hệ thống: Xác thực quyền quản lý từ CSDL và hiển thị danh sách tài khoản phân trang.<br>2. [Quản trị viên / Giáo vụ khoa] Gửi biểu mẫu tạo tài khoản mới hoặc mở trang chỉnh sửa thông tin chi tiết → Hệ thống: Kiểm tra `csrf_token`, thẩm quyền hiện hành và luật phân cấp 7 vai trò.<br>3. [Hệ thống] Khóa hàng bản ghi mục tiêu (khi sửa/khóa/xóa) và kiểm tra quy tắc bảo toàn ít nhất một quản trị viên cấp cao → Hệ thống: Cập nhật bảng người dùng và ghi nhật ký kiểm toán (`include UC-OPS-03`).<br>4. [Hệ thống] Phản hồi kết quả thực thi → Hệ thống: Hiển thị thông báo trạng thái và làm mới danh sách tài khoản theo quyền hiện có. |
| Luồng thay thế | A1. **Chỉnh sửa chi tiết tài khoản trên trang riêng**: Quản trị viên mở trang chỉnh sửa theo mã hóa ID trên URL để cập nhật email, họ tên, trạng thái học vụ, GPA, tín chỉ hoặc học hàm; luồng này kiểm tra CSRF hợp lệ nhưng chưa ghi nhật ký kiểm toán. |
| Luồng ngoại lệ | E1. **Vi phạm phân cấp đặc quyền hoặc tự khóa/xóa quản trị viên cuối cùng** *(bằng chứng mã nguồn)*: Từ chối HTTP 403 khi thư ký thao tác vượt vai trò cơ bản, quản trị viên thường can thiệp tài khoản đặc quyền cao hoặc tự khóa chính mình.<br>E2. **Lỗi thiếu `csrf_token` ở các nút AJAX thao tác nhanh trên bảng danh sách** *(bằng chứng mã nguồn)*: Các hàm JavaScript gọi khóa/mở khóa, đặt lại mật khẩu và xóa chưa gửi kèm `csrf_token` trong payload POST nên bị máy chủ chặn HTTP 403.<br>E3. **Lệch định dạng đặt lại mật khẩu, xóa mềm thiếu đồng bộ và nút nhập Excel tĩnh** *(bằng chứng mã nguồn)*: Phản hồi đặt lại mật khẩu lệch định dạng giao diện mong đợi; xóa mềm mới cập nhật `is_deleted = 1` mà để trống `deleted_at` và `is_active`; hộp thoại nhập tài khoản Excel chỉ mới có giao diện tĩnh chưa nối xử lý tải lên. |
| Quy tắc nghiệp vụ | `BR-G01-18`, `BR-G01-19`, `BR-G01-20`, `BR-G01-21` |
| Chức năng liên quan | `FN-G01-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/edit_user.php, src/admin/users.php; Bảng CSDL: audit_logs; Kiểm thử: src/tests/test_identity_module.php, src/tests/test_mc1_http_authorization.php, src/tests/test_mc1_user_management.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ACA-01: Quản lý đợt đăng ký, học kỳ và mốc thời gian

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-01` |
| Tên nghiệp vụ | Quản lý đợt đăng ký, học kỳ và mốc thời gian |
| Mục tiêu | Cho phép Quản trị viên, Trưởng khoa và Giáo vụ khoa thiết lập các đợt đăng ký đồ án/khóa luận và thực tập theo học kỳ/năm học, tự động đồng bộ hạn nộp mặc định (+14 ngày), đóng đợt thay vì xóa vật lý khi đã phát sinh đăng ký và phát hành thông báo mở đợt. |
| Tác nhân chính | Quản trị viên, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên hoặc Giáo vụ khoa mở màn hình quản lý đợt đăng ký để tạo mới, chỉnh sửa thời hạn, đóng đợt hoặc phát thông báo mở đợt. |
| Tiền điều kiện | - Người thao tác đã đăng nhập và thuộc nhóm vai trò quản trị, giáo vụ khoa hoặc trưởng khoa.<br>- Ngày kết thúc đợt phải lớn hơn ngày bắt đầu; học kỳ phải nằm trong danh mục chuẩn (`HK1`, `HK2`, `HK_HE`,...). |
| Hậu điều kiện | - **Khi thành công**: Đợt đăng ký mới hoặc cập nhật có hiệu lực trên các cổng chọn đề tài/phân bổ; hạn nộp mặc định được đồng bộ vào cấu hình hệ thống.<br>- **Khi thất bại**: Đợt không được lưu hoặc giữ nguyên trạng thái cũ kèm thông báo lỗi xác thực dữ liệu. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa] Truy cập trang quản lý đợt đăng ký → Hệ thống: Nạp danh sách các đợt hiện có kèm trạng thái đang mở hoặc đã đóng.<br>2. [Quản trị viên / Giáo vụ khoa] Nhập học kỳ, năm học, ngày bắt đầu, ngày kết thúc và gửi biểu mẫu POST → Hệ thống: Kiểm tra CSRF và xác thực tính hợp lệ của học kỳ, năm học và khoảng thời gian.<br>3. [Hệ thống] Lưu bản ghi đợt và tự động cập nhật hai mốc hạn nộp tổng thể (`end_date + 14 ngày`) → Hệ thống: Ghi nhận vào bảng đợt đăng ký và bảng cấu hình hệ thống.<br>4. [Quản trị viên / Giáo vụ khoa] Kích hoạt đóng/xóa đợt hoặc bấm gửi thông báo mở đợt → Hệ thống: Chuyển trạng thái đóng nếu đã có đăng ký, hoặc phát thông báo qua POST kèm CSRF (`extend UC-OPS-02`).<br>5. [Hệ thống] Trả kết quả cập nhật hoặc dữ liệu thống kê chi tiết đợt → Hệ thống: Làm mới giao diện quản lý đợt. |
| Luồng thay thế | A1. **Tự động chuyển sang đóng đợt khi đã có đăng ký**: Nếu đợt dự kiến xóa đã phát sinh đăng ký trong khoảng thời gian hiệu lực, hệ thống tự động đổi trạng thái thành `closed` thay vì xóa bản ghi khỏi CSDL.<br>A2. **Tạo và cập nhật đợt qua API JSON**: Điểm cuối API quản lý đợt cho phép tạo, cập nhật và trả về thông số chi tiết đợt dạng JSON. |
| Luồng ngoại lệ | E1. **Khoảng thời gian hoặc học kỳ không hợp lệ** *(bằng chứng mã nguồn)*: Từ chối lưu ở tầng miền và trả về thông báo lỗi nhập liệu.<br>E2. **Chuyển phát thông báo mở đợt sang POST có CSRF** *(đã khắc phục P0)*: Thao tác gửi thông báo mở đợt đã bỏ tham số GET, dùng HTTP POST kèm `CsrfManager` và từ chối thiếu/sai token ở HTTP 403.<br>E3. **Đếm thống kê đợt gián tiếp và thiếu giao diện mốc 4 giai đoạn** *(bằng chứng mã nguồn)*: Do một số đăng ký chưa gán `round_id`, API chi tiết đếm gián tiếp theo khoảng ngày đăng ký và ép bộ lọc số thuần trên trường văn bản chỉ tiêu; đồng thời bảng mốc 4 giai đoạn chưa có giao diện CRUD quản trị riêng. |
| Quy tắc nghiệp vụ | `BR-G02-01`, `BR-G02-02`, `BR-G02-03`, `BR-G02-04` |
| Chức năng liên quan | `FN-G02-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/registration_rounds.php, src/api/manage_rounds.php, src/api/round_details.php; Bảng CSDL: notifications; Kiểm thử: src/tests/test_academic_module.php, src/tests/test_academic_round_integrity.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ACA-02: Quản lý giảng viên và định mức hướng dẫn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-02` |
| Tên nghiệp vụ | Quản lý giảng viên và định mức hướng dẫn |
| Mục tiêu | Cho phép Quản trị viên quản lý danh mục giảng viên (học hàm, bộ môn, chuyên môn) và cho phép Trưởng khoa điều chỉnh hạn ngạch số sinh viên hướng dẫn tối đa trong khoảng `[0, 50]` nhằm cân bằng tải hướng dẫn và làm đầu vào ràng buộc cho xét duyệt đăng ký và thuật toán Gale–Shapley. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa mở giao diện điều chỉnh định mức hướng dẫn hoặc Quản trị viên truy cập màn hình quản lý giảng viên và API thông tin giảng viên. |
| Tiền điều kiện | - Người thực hiện cập nhật hạn mức phải có vai trò Trưởng khoa (hoặc quyền quản trị học vụ hợp lệ).<br>- Giảng viên mục tiêu phải tồn tại trong CSDL với vai trò `lecturer`. |
| Hậu điều kiện | - **Khi thành công**: Giá trị định mức mới được lưu và có hiệu lực ngay với quy trình duyệt đăng ký trực tiếp và phân bổ tự động.<br>- **Khi thất bại**: Giữ nguyên định mức cũ và trả thông báo lỗi nếu giá trị vượt khoảng `[0, 50]` hoặc thiếu quyền. |
| Luồng chính | 1. [Quản trị viên / Trưởng khoa] Mở màn hình quản lý giảng viên hoặc điều chỉnh hạn ngạch → Hệ thống: Truy vấn danh sách giảng viên kèm thống kê số lượng sinh viên đang hướng dẫn.<br>2. [Trưởng khoa] Nhập định mức hướng dẫn tối đa mới cho giảng viên và gửi yêu cầu cập nhật → Hệ thống: Kiểm tra quyền Trưởng khoa, `csrf_token` và khoảng số nguyên an toàn `0..50`.<br>3. [Hệ thống] Cập nhật giá trị `max_students_quota` vào hồ sơ giảng viên → Hệ thống: Lưu thành công và phản hồi tải hướng dẫn cập nhật lên giao diện. |
| Luồng thay thế | A1. **Tra cứu nhanh danh sách giảng viên qua API chỉ đọc**: Điểm cuối API giảng viên trả về mã, họ tên và học hàm của các giảng viên đang hoạt động để nạp bộ lọc cho các phân hệ khác. |
| Luồng ngoại lệ | E1. **Rò rỉ cột nhạy cảm trên trang quản trị và API chi tiết** *(bằng chứng mã nguồn)*: Màn hình quản trị giảng viên và API lấy chi tiết giảng viên xuất thừa các cột nhạy cảm từ bảng người dùng (gồm chuỗi băm mật khẩu) ra JSON phía trình khách.<br>E2. **Chưa kiểm tra trần định mức theo học hàm và sai lệch cách đếm tải** *(bằng chứng mã nguồn)*: Lớp cập nhật định mức chỉ kiểm tra khoảng `0..50` mà chưa ràng buộc theo học hàm (`ThS/TS/PGS/GS`); màn hình danh sách giảng viên cổng Trưởng khoa vẫn gán cứng trần `5`, dùng số liệu giả lập và chỉ đếm hồ sơ `approved` (thay vì `pending + approved`). |
| Quy tắc nghiệp vụ | `BR-G02-08`, `BR-G02-09`, `BR-G02-10` |
| Chức năng liên quan | `FN-G02-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/lecturers.php, src/api/admin/get_lecturer_info.php, src/api/lecturers.php, src/dean/lecturers.php, src/dean/quotas.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_academic_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ACA-03: Quản lý hồ sơ và điều kiện học vụ sinh viên

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-03` |
| Tên nghiệp vụ | Quản lý hồ sơ và điều kiện học vụ sinh viên |
| Mục tiêu | Cho phép Quản trị viên và Giáo vụ khoa quản trị danh sách sinh viên (GPA, tín chỉ, điểm rèn luyện, cờ đủ điều kiện khóa luận), nhập dữ liệu hàng loạt từ Excel, theo dõi lịch sử/tiến độ học vụ và cung cấp dịch vụ thẩm định điều kiện tham gia Khóa luận hoặc Thực tập cho các phân hệ khác. |
| Tác nhân chính | Quản trị viên, Giáo vụ khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên hoặc Giáo vụ khoa mở màn hình quản lý sinh viên để nhập Excel/chỉnh sửa chỉ số học tập, xem tiến độ sinh viên hoặc các phân hệ khác gọi kiểm tra điều kiện. |
| Tiền điều kiện | - Người thao tác có quyền quản trị hoặc giáo vụ khoa.<br>- Tệp Excel nhập sinh viên phải đúng cấu trúc cột chuẩn gồm mã sinh viên, họ tên, lớp, GPA và số tín chỉ tích lũy. |
| Hậu điều kiện | - **Khi thành công**: Các chỉ số học tập và cờ đủ điều kiện `thesis_eligible` được cập nhật phản ánh lên phân hệ tìm và đăng ký đề tài.<br>- **Khi thất bại**: Dòng Excel sai định dạng bị bỏ qua kèm báo lỗi; API từ chối truy cập nếu thiếu quyền hợp lệ. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa] Mở danh sách quản lý sinh viên hoặc tra cứu API → Hệ thống: Truy vấn hồ sơ sinh viên theo phân trang và hiển thị các chỉ số học vụ.<br>2. [Quản trị viên / Giáo vụ khoa] Cập nhật trực tiếp chỉ số học tập hoặc tải tệp Excel nhập hàng loạt → Hệ thống: Kiểm tra định dạng, đối chiếu ngưỡng điều kiện tại điểm xử lý và cập nhật CSDL.<br>3. [Phân hệ Đề tài / Đăng ký] Gọi dịch vụ thẩm định điều kiện sinh viên qua cầu nối Học vụ → Hệ thống: Đánh giá cờ đủ điều kiện (kèm đơn ngoại lệ đã duyệt nếu có) để phân luồng Khóa luận hoặc Thực tập.<br>4. [Quản trị viên / Giáo vụ khoa] Xem lịch sử đăng ký và tiến độ báo cáo của từng sinh viên → Hệ thống: Gọi API lịch sử và tiến độ để hiển thị chuỗi hồ sơ tương ứng. |
| Luồng thay thế | A1. **Ghi đè điều kiện bằng yêu cầu ngoại lệ đã duyệt**: Khi sinh viên có đơn ngoại lệ trạng thái `approved` (`UC-ACA-04`), hệ thống cho phép truy cập và đăng ký đề tài Khóa luận dù GPA hoặc tín chỉ chưa đạt ngưỡng mặc định. |
| Luồng ngoại lệ | E1. **Rò rỉ trường nhạy cảm trên JSON và xóa mềm thiếu đồng bộ** *(bằng chứng mã nguồn)*: Trang quản trị sinh viên và API lịch sử chưa lọc cột nhạy cảm nên làm lộ băm mật khẩu, `google_id`, `capability_vector`; thao tác xóa mềm mới ghi `deleted_at` mà bỏ qua `is_deleted` và `is_active`.<br>E2. **Chưa thống nhất ngưỡng điều kiện Khóa luận giữa 3 thành phần** *(bằng chứng mã nguồn)*: Luồng nhập Excel áp ngưỡng `2.5 / 120 tín chỉ`, quy chế tham chiếu nêu `2.8 / 80 rèn luyện`, còn Use Case chuẩn áp `thesis_eligible == 1` hoặc `2.0 / 100 tín chỉ`. |
| Quy tắc nghiệp vụ | `BR-G02-05`, `BR-G02-06`, `BR-G02-07` |
| Chức năng liên quan | `FN-G02-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/students.php, src/api/admin/get_student_history.php, src/api/admin/get_student_progress.php, src/services/EligibilityChecker.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_academic_module.php, src/tests/test_compliance_rules.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ACA-04: Gửi và phê duyệt yêu cầu ngoại lệ học vụ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-04` |
| Tên nghiệp vụ | Gửi và phê duyệt yêu cầu ngoại lệ học vụ |
| Mục tiêu | Cho phép sinh viên chưa đạt ngưỡng Khóa luận gửi đơn xin ngoại lệ kèm lý do và tệp minh chứng, đồng thời cho phép Trưởng khoa thẩm định, phê duyệt hoặc từ chối trong giao dịch khóa hàng nguyên tử nhằm đồng bộ chính xác cờ đủ điều kiện khóa luận (`thesis_eligible`) và nhật ký kiểm toán. |
| Tác nhân chính | Sinh viên, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên nộp biểu mẫu yêu cầu ngoại lệ trên cổng sinh viên, hoặc Trưởng khoa mở danh sách đơn ngoại lệ chờ xử lý để thực hiện phê duyệt/từ chối. |
| Tiền điều kiện | - Khi nộp đơn: sinh viên đã đăng nhập, nhập lý do hợp lệ và tải lên tệp minh chứng thành công.<br>- Khi xét duyệt: người thao tác có vai trò `dean`, yêu cầu hợp lệ và đơn ngoại lệ đang ở trạng thái `pending`. |
| Hậu điều kiện | - **Khi thành công**: Đơn mới lưu ở trạng thái `pending`; khi Trưởng khoa duyệt/từ chối, trạng thái đơn chuyển sang `approved`/`rejected`, đồng bộ `thesis_eligible = 1` (nếu duyệt) và ghi nhật ký kiểm toán.<br>- **Khi thất bại**: Giao dịch hoàn tác và giữ nguyên trạng thái đơn cũng như điều kiện học vụ của sinh viên. |
| Luồng chính | 1. [Sinh viên] Nhập lý do xin ngoại lệ, đính kèm tệp minh chứng và gửi biểu mẫu trên cổng sinh viên → Hệ thống: Tải minh chứng lên lưu trữ và tạo bản ghi đơn ngoại lệ trạng thái `pending`.<br>2. [Trưởng khoa] Mở màn hình quản lý yêu cầu ngoại lệ → Hệ thống: Hiển thị danh sách các đơn đang chờ duyệt kèm liên kết minh chứng.<br>3. [Trưởng khoa] Chọn quyết định phê duyệt hoặc từ chối một đơn cụ thể → Hệ thống: Xác thực quyền Trưởng khoa, `csrf_token` và gọi trình xử lý qua cầu nối Học vụ.<br>4. [Hệ thống] Mở giao dịch khóa hàng `FOR UPDATE`, cập nhật cột `status`, đồng bộ `thesis_eligible` (nếu duyệt) và ghi `audit_logs` → Hệ thống: Hoàn tất giao dịch và cập nhật trạng thái mới lên màn hình Trưởng khoa. |
| Luồng thay thế | A1. **Xét duyệt qua biểu mẫu POST chuẩn**: Toàn bộ quyết định phê duyệt hoặc từ chối của Trưởng khoa hiện đi qua biểu mẫu POST đồng bộ có kiểm tra CSRF (chưa tách API JSON riêng). |
| Luồng ngoại lệ | E1. **Từ chối truy cập trái phép, sai CSRF hoặc đơn không còn `pending`** *(xác minh sau kiểm thử P0/P1)*: Máy chủ từ chối thao tác và không thay đổi dữ liệu khi thiếu quyền Trưởng khoa, sai CSRF hoặc đơn đã xử lý trước đó.<br>E2. **Hạn chế kiến trúc còn tồn tại** *(bằng chứng mã nguồn)*: Một số màn hình (như danh mục đề tài sinh viên) tự kiểm tra song song bảng `exception_requests` với cờ `thesis_eligible`, và logic duyệt vẫn đặt tại cầu nối trình diễn thay vì tách thành Use Case tầng Ứng dụng. |
| Quy tắc nghiệp vụ | `BR-G02-11`, `BR-G02-12`, `BR-G02-13` |
| Chức năng liên quan | `FN-G02-04` |
| Bằng chứng triển khai | Mã nguồn: src/dean/exception_requests.php, src/student/topics.php; Bảng CSDL: exception_requests; Kiểm thử: src/tests/test_academic_module.php, src/tests/test_compliance_rules.php, src/tests/test_p0_p1_p2_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ACA-05: Đồng bộ dữ liệu đào tạo từ hệ thống ERP

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-05` |
| Tên nghiệp vụ | Đồng bộ dữ liệu đào tạo từ hệ thống ERP |
| Mục tiêu | Cung cấp hai cơ chế đồng bộ dữ liệu đào tạo (giảng viên, định mức, sinh viên, GPA, tín chỉ, đề tài gợi ý) từ hệ thống ERP nhà trường vào Smart-Thesis gồm kéo từng lô từ cổng quản trị và API đẩy máy-tới-máy (M2M) xác thực bằng khóa bí mật `ERP_SYNC_SECRET` theo nguyên tắc đóng an toàn. |
| Tác nhân chính | Quản trị viên, Quản trị kỹ thuật, Hệ thống ERP |
| Tác nhân phụ | Hệ thống ERP |
| Sự kiện kích hoạt | Quản trị viên kích hoạt đồng bộ theo lô trên trang quản trị, hoặc hệ thống ERP bên ngoài gửi yêu cầu HTTP POST JSON kèm khóa bí mật tới API đồng bộ v1. |
| Tiền điều kiện | - Với luồng M2M: biến môi trường `ERP_SYNC_SECRET` phải được cấu hình không rỗng (nếu rỗng, API đóng an toàn và từ chối mọi yêu cầu).<br>- Với luồng quản trị web: người dùng mang vai trò quản trị và điểm cuối nguồn dữ liệu có thể kết nối hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Danh sách sinh viên, giảng viên hoặc đề tài mới nhất được cập nhật vào CSDL kèm báo cáo số lượng bản ghi xử lý và lỗi từng dòng.<br>- **Khi thất bại**: Luồng M2M trả HTTP 401/403/400/503 không thay đổi CSDL; luồng chunk giao diện gặp lỗi kết nối nếu đường dẫn gốc cấu hình sai. |
| Luồng chính | 1. [Quản trị viên / Hệ thống ERP] Kích hoạt đồng bộ theo lô trên web hoặc gửi POST JSON kèm bí mật tới API v1 → Hệ thống: Kiểm tra quyền quản trị hoặc khóa bí mật `ERP_SYNC_SECRET` bằng so khớp thời gian hằng và whitelist tác vụ.<br>2. [Hệ thống] Đọc và phân giải từng bản ghi giảng viên, sinh viên hoặc đề tài từ gói dữ liệu nguồn → Hệ thống: Ràng buộc định mức giảng viên trong khoảng `1..50` và chuẩn hóa trường dữ liệu.<br>3. [Hệ thống] Chèn mới hoặc cập nhật vào bảng người dùng/đề tài tương ứng → Hệ thống: Lưu dữ liệu và đếm số bản ghi thành công/thất bại.<br>4. [Hệ thống] Kết xuất kết quả đồng bộ dạng JSON → Hệ thống: Cập nhật thanh tiến trình giao diện quản trị hoặc trả phản hồi về hệ thống ERP (`include UC-OPS-03`). |
| Luồng thay thế | A1. **Chạy giả lập nội bộ qua CLI kiểm thử**: Khi gọi cổng API lõi trong kịch bản kiểm thử nội bộ có cờ giả lập, hệ thống nạp dữ liệu mẫu trong bộ nhớ thay vì thực hiện kết nối HTTP ra ngoài. |
| Luồng ngoại lệ | E1. **Sai lệch đường dẫn triển khai và tắt kiểm chứng SSL ở luồng kéo** *(bằng chứng mã nguồn)*: Đường dẫn thư mục con cố định gãy trên môi trường root `/`, tắt xác minh SSL tiềm ẩn rủi ro kết nối và điểm cuối giả lập ERP chưa đặt xác thực.<br>E2. **Thiếu khóa chống trùng lặp (`idempotency`) ở `sync_topics` và gán mật khẩu mặc định** *(bằng chứng mã nguồn)*: Gọi API v1 đồng bộ đề tài nhiều lần sinh bản ghi trùng; bản ghi lỗi một phần vẫn trả `success = true`; đồng bộ theo lô cũ gán mật khẩu mặc định cố định cho tài khoản mới.<br>E3. **Từ chối an toàn M2M** *(bằng chứng mã nguồn)*: Khi thiếu `ERP_SYNC_SECRET` hoặc sai chữ ký khóa, API v1 ngắt xử lý tức thì và bảo toàn nguyên vẹn CSDL. |
| Quy tắc nghiệp vụ | `BR-G02-18`, `BR-G02-19`, `BR-G02-20` |
| Chức năng liên quan | `FN-G02-06` |
| Bằng chứng triển khai | Mã nguồn: src/admin/sync_erp.php, src/api/sync_erp_chunk.php, src/api/v1/sync_erp.php, src/services/CoreApiGateway.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_aux_integrations_restore.php, src/tests/test_p0_security.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-ACA-06: Quản lý biểu mẫu và văn bản hành chính học vụ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ACA-06` |
| Tên nghiệp vụ | Quản lý biểu mẫu và văn bản hành chính học vụ |
| Mục tiêu | Cho phép Quản trị viên, Giảng viên và Sinh viên tạo, chỉnh sửa nháp, hoàn tất, ký số nội bộ (RFC 8785 + Ed25519) và xuất PDF các biểu mẫu quy chế học vụ (`BM11`–`BM32`), có chống trùng lặp bằng `request_id`, kiểm soát ghi đồng thời bằng `revision` và chặn tuyệt đối việc can thiệp điểm số qua biểu mẫu văn bản. |
| Tác nhân chính | Quản trị viên, Giáo vụ khoa |
| Tác nhân phụ | Giảng viên, Sinh viên |
| Sự kiện kích hoạt | Người dùng hợp lệ mở trang quản lý văn bản hành chính gắn với một mã đăng ký để tạo mới biểu mẫu, lưu chỉnh sửa, hoàn tất ký hoặc xuất PDF/JSON bằng chứng. |
| Tiền điều kiện | - Người dùng đã đăng nhập với vai trò được phép thao tác trên loại biểu mẫu tương ứng.<br>- Mã đăng ký thuộc phạm vi sở hữu/phụ trách hợp pháp của người dùng.<br>- Biểu mẫu không thuộc loại đang tạm khóa do thiếu nguồn dữ liệu (như `BM13`). |
| Hậu điều kiện | - **Khi thành công**: Văn bản được lưu theo phiên bản `revision`, xuất được PDF hợp lệ hoặc gói bằng chứng Ed25519 khi hoàn tất; bảng điểm học vụ hoàn toàn không bị thay đổi.<br>- **Khi thất bại**: Trả về HTTP 401/403/405/422 tương ứng mà không làm lộ hay sai lệch dữ liệu tài liệu. |
| Luồng chính | 1. [Người dùng hợp lệ] Mở trình quản lý biểu mẫu học vụ gắn với mã đăng ký → Hệ thống: Kiểm tra xác thực (401), quyền phạm vi sở hữu (403) và hiển thị các mẫu biểu khả dụng (tạm khóa `BM13`).<br>2. [Người dùng hợp lệ] Chọn mẫu biểu, điền nội dung và gửi POST lưu bản nháp → Hệ thống: Kiểm tra CSRF, chặn trường điểm số cấm (422), kiểm tra trùng `request_id` và lưu nháp.<br>3. [Người dùng hợp lệ] Cập nhật hoặc gửi POST hoàn tất biểu mẫu → Hệ thống: Kiểm tra khóa lạc quan `revision`, đổi trạng thái hoàn tất, chuẩn hóa RFC 8785 và ký số Ed25519 ở tầng ứng dụng.<br>4. [Người dùng hợp lệ] Yêu cầu tải PDF hoặc tải gói bằng chứng xác thực JSON → Hệ thống: Xác minh quyền đọc hồ sơ, kết xuất tệp PDF bản in hoặc gói JSON bằng chứng tương ứng. |
| Luồng thay thế | A1. **Chống tạo trùng bản ghi với `request_id`**: Nếu trình duyệt gửi lặp cùng payload có `request_id` đã tồn tại, hệ thống chuyển hướng về tài liệu đã tạo trước đó thay vì sinh bản ghi trùng. |
| Luồng ngoại lệ | E1. **Truy cập ẩn danh, sai phạm vi sở hữu hoặc sai phương thức HTTP** *(bằng chứng mã nguồn)*: Chặn HTTP 401 cho khách chưa đăng nhập, HTTP 403 khi đọc/tải PDF chéo người dùng và HTTP 405 nếu gọi chỉnh sửa bằng `GET`.<br>E2. **Chèn trường điểm cấm, gọi tạo `BM13` hoặc xung đột `revision`** *(bằng chứng mã nguồn)*: Chặn HTTP 422 khi payload chứa trường điểm bị cấm; từ chối `BM13` do thiếu nguồn dữ liệu hội đồng khoa; từ chối ghi đè nếu `revision` không khớp.<br>E3. **Tồn dư các tệp soạn thảo cũ** *(bằng chứng mã nguồn)*: Ba tệp soạn thảo cũ đã khóa trả HTTP 404 (chỉ chạy CLI), trong khi hai API soạn thảo mẫu cũ vẫn còn gọi `session_start()` thô và tham chiếu cột chưa khớp lược đồ. |
| Quy tắc nghiệp vụ | `BR-G02-14`, `BR-G02-15`, `BR-G02-16`, `BR-G02-17` |
| Chức năng liên quan | `FN-G02-05` |
| Bằng chứng triển khai | Mã nguồn: src/academic-documents.php, src/services/DocumentGeneratorService.php; Bảng CSDL: document_signatures, document_templates, documents; Kiểm thử: src/tests/test_academic_document_department_scope.php, src/tests/test_academic_document_http.php, src/tests/test_academic_document_templates.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |
