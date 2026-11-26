# Nhóm 01: Xác thực và Quản lý tài khoản

Tài liệu này phân tích đặc tả nghiệp vụ, luồng xử lý, quy tắc ràng buộc, mô hình dữ liệu và trạng thái triển khai thực tế của các chức năng thuộc **Nhóm 01: Xác thực và Quản lý tài khoản** trên hệ thống **Smart-Thesis**, đối chiếu trực tiếp với mã nguồn tầng trình diễn, tầng ứng dụng, tầng miền, tầng hạ tầng và lược đồ cơ sở dữ liệu chuẩn hóa phiên bản 3.

---

### 8.1. Đăng nhập nội bộ và quản lý phiên làm việc

**a. Mã chức năng**
- `FN-G01-01`: Đăng nhập nội bộ và quản lý phiên làm việc
  - `FN-G01-01.1`: Xác thực thông tin đăng nhập nội bộ (tên đăng nhập hoặc email và mật khẩu)
  - `FN-G01-01.2`: Kiểm tra tính hợp lệ của phiên làm việc định kỳ và tự động chấm dứt phiên khi tài khoản bị đình chỉ
  - `FN-G01-01.3`: Đăng xuất và hủy hoàn toàn phiên làm việc trên máy chủ và cookie trình duyệt

**b. Mô tả chức năng**
Chức năng cho phép người dùng nội bộ (Sinh viên, Giảng viên, Quản trị viên, Quản trị viên CNTT, Giáo vụ, Trưởng khoa) và người dùng Doanh nghiệp xác thực danh tính bằng tài khoản được cấp trong hệ thống, khởi tạo phiên làm việc an toàn trên máy chủ, kiểm soát trạng thái hoạt động của tài khoản trong suốt thời gian tương tác, điều hướng đến bảng điều khiển tương ứng theo vai trò và cho phép đăng xuất chủ động.

**c. Mục đích**
- Thiết lập cổng kiểm soát truy cập tập trung trước khi người dùng sử dụng bất kỳ nghiệp vụ học vụ, doanh nghiệp hoặc quản trị nào.
- Bảo vệ định danh phiên bằng cơ chế sinh lại mã định danh phiên khi đăng nhập, thiết lập thuộc tính bảo mật cookie và ngăn trình duyệt lưu đệm trang nội bộ.
- Đảm bảo tài khoản bị khóa hoặc ngừng hoạt động không thể tiếp tục duy trì quyền truy cập vượt quá ngưỡng kiểm tra lại cho phép.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Người dùng chưa xác thực (Public / Khách), Người dùng đã đăng nhập (Sinh viên, Giảng viên, Quản trị viên, Quản trị viên CNTT, Giáo vụ, Trưởng khoa, Doanh nghiệp).
- **Tác nhân phụ**:
  - Dịch vụ xác thực chống máy tự động (tùy cấu hình môi trường vận hành).
  - Hệ thống cơ sở dữ liệu lưu trữ thông tin tài khoản và trạng thái xác thực doanh nghiệp.
- **Trách nhiệm từng bên**:
  - Người dùng cung cấp tên đăng nhập hoặc email cùng mật khẩu chính xác và kích hoạt đăng xuất khi kết thúc làm việc.
  - Hệ thống xác minh băm mật khẩu, kiểm tra cờ kích hoạt và trạng thái tài khoản, kiểm tra trạng thái xác thực doanh nghiệp (nếu thuộc vai trò doanh nghiệp), tái tạo định danh phiên và cấp quyền điều hướng theo vai trò.

**e. Điều kiện trước**
- Tài khoản người dùng đã tồn tại trong cơ sở dữ liệu với giá trị băm mật khẩu hợp lệ.
- Tài khoản chưa bị khóa (`is_active = 1`) và trạng thái tài khoản ở mức `active` hoặc `graduated` (không ở trạng thái `suspended`). Lưu ý về khuyết thiếu kiểm tra cờ xóa mềm sẽ được nêu ở mục quy tắc nghiệp vụ và trạng thái triển khai.
- Nếu là tài khoản vai trò doanh nghiệp, tài khoản phải gắn với một tư cách đại diện đang hoạt động và doanh nghiệp chủ quản đã được xác thực hợp lệ.
- Trong môi trường triển khai có bật bảo vệ chống tự động hóa, phiên gửi biểu mẫu phải vượt qua bước xác minh mã thông báo chống bot.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `username` | Chuỗi ký tự | Có | Biểu mẫu đăng nhập (HTTP POST) | Loại bỏ khoảng trắng đầu cuối; không rỗng; đối khớp tên đăng nhập hoặc địa chỉ email | Định danh tài khoản hoặc email dùng để tra cứu người dùng |
| `password` | Chuỗi ký tự | Có | Biểu mẫu đăng nhập (HTTP POST) | Không rỗng; giá trị nhạy cảm (`[REDACTED]`) đối khớp với giá trị băm lưu trữ | Mật khẩu xác thực của người dùng |
| `g-recaptcha-response` | Chuỗi ký tự | Có (khi bật chế độ chống tự động hóa) | Widget trình duyệt gửi kèm HTTP POST | Phải vượt qua kiểm tra điểm tối thiểu và tên hành động hợp lệ theo dịch vụ xác minh | Mã chứng thực tương tác người thật |
| Định danh phiên (`PHPSESSID`) | Chuỗi ký tự | Có (khi kiểm tra phiên hoặc đăng xuất) | Cookie HTTP của trình duyệt | Cookie chỉ truyền qua giao thức HTTP (`HttpOnly`), chính sách `SameSite=Lax` | Khóa ánh xạ tới phiên làm việc trên máy chủ |

**g. Quy trình nghiệp vụ**
1. Khi người dùng truy cập trang đăng nhập, hệ thống kiểm tra phiên hiện tại; nếu đã có phiên hợp lệ còn hiệu lực thì tự động chuyển hướng vào trang chủ theo vai trò.
2. Người dùng nhập tên đăng nhập (hoặc email) và mật khẩu, gửi biểu mẫu qua phương thức POST.
3. Hệ thống gọi kiểm tra chống bot đối với hành động đăng nhập; nếu thất bại thì dừng xử lý và trả về thông báo lỗi.
4. Hệ thống tra cứu tài khoản theo tên đăng nhập trước; nếu không tìm thấy thì tiếp tục tra cứu theo địa chỉ email.
5. Nếu tìm thấy tài khoản, hệ thống kiểm tra mật khẩu nhập vào với chuỗi băm mật khẩu lưu trữ.
6. Hệ thống kiểm tra trạng thái hoạt động: tài khoản phải đang bật kích hoạt và không bị đình chỉ; riêng vai trò doanh nghiệp phải vượt qua bước xác minh liên kết doanh nghiệp đang hoạt động và đã được duyệt.
7. Nếu cấu hình yêu cầu giới hạn vai trò cho phép (như cổng đăng nhập riêng), hệ thống đối chiếu vai trò tài khoản với danh sách được phép.
8. Khi mọi điều kiện đều đạt, hệ thống cập nhật thời điểm đăng nhập gần nhất, tái tạo mã định danh phiên mới để chống tấn công cố định phiên, lưu các thông tin cốt lõi vào phiên (`user_id`, `username`, `role`, `full_name`, `auth_method`, dấu thời gian kiểm tra trạng thái) và điều hướng về bảng điều khiển tương ứng theo vai trò.
9. Trên các trang yêu cầu đăng nhập, hệ thống thiết lập tiêu đề phản hồi chống lưu đệm trình duyệt (`Cache-Control: no-store`), đọc phiên làm việc và kiểm tra lại dữ liệu tài khoản trong cơ sở dữ liệu theo chu kỳ mỗi 300 giây (hoặc ngay lập tức đối với tài khoản doanh nghiệp). Nếu tài khoản bị khóa, hết hiệu lực hoặc không tồn tại, hệ thống tự động hủy phiên và đẩy người dùng về trang đăng nhập.
10. Khi người dùng kích hoạt đăng xuất, hệ thống xóa sạch dữ liệu phiên trong bộ nhớ, hết hạn cookie phiên trên trình duyệt và hủy tệp phiên trên máy chủ rồi chuyển về trang chủ công khai.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng chưa xác thực | Truy cập màn hình đăng nhập hệ thống | Hiển thị giao diện đăng nhập cùng kịch bản lấy mã chống tự động hóa nếu được cấu hình |
| 2 | Người dùng chưa xác thực | Nhập tên đăng nhập hoặc email, mật khẩu và nhấn nút đăng nhập | Tiếp nhận yêu cầu HTTP POST và kiểm tra tính hợp lệ của mã chống bot |
| 3 | Hệ thống | Tra cứu hồ sơ người dùng theo tên đăng nhập hoặc email và đối chiếu băm mật khẩu | Xác nhận thông tin đăng nhập khớp với bản ghi tài khoản |
| 4 | Hệ thống | Kiểm tra điều kiện hoạt động tài khoản và quyền đại diện doanh nghiệp (nếu có) | Cho phép xác thực, cập nhật thời điểm đăng nhập cuối |
| 5 | Hệ thống | Tái tạo mã định danh phiên mới, nạp thông tin định danh và dấu thời gian kiểm tra | Chuyển hướng người dùng đến cổng làm việc tương ứng với vai trò |
| 6 | Người dùng đã đăng nhập | Thao tác trên các trang chức năng hoặc chọn chức năng đăng xuất | Kiểm tra định kỳ trạng thái tài khoản mỗi 300 giây; khi đăng xuất thì xóa sạch phiên, thu hồi cookie và chuyển về trang chủ |

**i. Luồng thay thế**
- **A1 — Đăng nhập bằng địa chỉ email thay cho tên đăng nhập**: Ở bước 3, nếu tra cứu theo tên đăng nhập không có kết quả, hệ thống tự động tra cứu tiếp theo trường địa chỉ email.
- **A2 — Đã đăng nhập trước đó**: Khi người dùng mở lại trang đăng nhập trong lúc phiên làm việc còn hợp lệ, hệ thống bỏ qua biểu mẫu và điều hướng thẳng vào trang tổng quan của vai trò tương ứng.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Thiếu dữ liệu bắt buộc hoặc sai thông tin đăng nhập**: Trả về thông báo lỗi chung về sai tài khoản/mật khẩu nhằm hạn chế dò quét định danh.
- **E2 (Có bằng chứng mã nguồn) — Tài khoản bị vô hiệu hóa hoặc đình chỉ**: Từ chối đăng nhập và trả thông báo yêu cầu liên hệ quản trị viên. Nếu tài khoản bị đình chỉ trong lúc đang mở phiên, lần kiểm tra lại sau khoảng trễ tối đa 300 giây sẽ ép đăng xuất và chuyển về trang đăng nhập.
- **E3 (Có bằng chứng mã nguồn) — Tài khoản doanh nghiệp chưa được xác thực hoặc không còn tư cách đại diện hợp lệ**: Từ chối tạo phiên và thông báo hồ sơ doanh nghiệp đang chờ hoặc không đủ điều kiện.
- **E4 (Có bằng chứng mã nguồn) — Lỗi xác minh chống bot**: Từ chối xác thực trước khi kiểm tra tài khoản.
- **E5 (Ngoại lệ còn bỏ ngỏ trong mã nguồn) — Thiếu bảo vệ CSRF tại biểu mẫu đăng nhập nội bộ**: Biểu mẫu đăng nhập chưa kiểm tra mã chống giả mạo yêu cầu chéo trang, cho phép nguy cơ ép đăng nhập chéo trang (Login CSRF).
- **E6 (Ngoại lệ còn bỏ ngỏ trong mã nguồn) — Phiên được khởi tạo thô trước tầng quản lý phiên**: Cổng đăng nhập nội bộ gọi khởi tạo phiên mặc định trước khi tầng quản lý phiên kịp áp dụng cấu hình bảo mật cookie (`HttpOnly`, `SameSite`).

**k. Quy tắc nghiệp vụ**
- `BR-G01-01`: Mật khẩu lưu trữ phải sử dụng hàm băm mật khẩu một chiều chuẩn an toàn và kiểm chứng qua hàm so khớp chuẩn, không lưu hay so sánh bản rõ.
- `BR-G01-02`: Khi đăng nhập thành công, mã định danh phiên bắt buộc phải được tái tạo mới và hủy phiên cũ để ngăn tấn công chiếm đoạt phiên cố định.
- `BR-G01-03`: Phiên làm việc áp dụng chu kỳ kiểm tra lại trạng thái tài khoản từ cơ sở dữ liệu sau mỗi `300 giây` (tức khoảng trễ thu hồi quyền đối với tài khoản nội bộ bị khóa giữa phiên tối đa là 300 giây); riêng vai trò `enterprise` luôn được kiểm tra trạng thái xác thực doanh nghiệp ở mọi lượt nạp ngữ cảnh người dùng.
- `BR-G01-04` (**Quy tắc bị khuyết thiếu trong mã nguồn hiện tại**): Tài khoản đã bị đánh dấu xóa mềm (`is_deleted = 1` hoặc `deleted_at IS NOT NULL`) lẽ ra không được phép đăng nhập. Tuy nhiên, mã nguồn truy vấn người dùng và hàm đánh giá điều kiện đăng nhập trong miền định danh hiện tại chưa lọc hai cột xóa mềm này, dẫn đến lỗ hổng tài khoản đã xóa mềm nhưng chưa tắt `is_active` hoặc chưa chuyển `account_status = 'suspended'` vẫn có thể đăng nhập.
- `BR-G01-05` (**Chưa nhất quán giữa chính sách và thực thi**): Trình quản lý phiên chuẩn đặt thuộc tính cookie an toàn, nhưng điểm vào đăng nhập gọi khởi tạo phiên thô ngay đầu tệp khiến các tham số thiết lập cookie bị bỏ qua nếu phiên đã bắt đầu từ trước.

**l. Dữ liệu đầu ra**
- Trạng thái phiên làm việc máy chủ chứa định danh người dùng, tên đăng nhập, vai trò, họ tên, phương thức xác thực và mốc thời gian kiểm tra trạng thái.
- Giá trị thời điểm đăng nhập cuối được cập nhật trong hồ sơ người dùng.
- Phản hồi chuyển hướng HTTP tới bảng điều khiển theo vai trò hoặc thông báo lỗi xác thực hiển thị trên biểu mẫu; riêng khi yêu cầu dưới dạng API không hợp lệ thì trả về thông điệp từ chối định dạng JSON kèm mã trạng thái HTTP 403.

**m. Điều kiện sau**
- **Khi thành công**: Người dùng sở hữu phiên làm việc hợp lệ gắn cookie trình duyệt và được đưa vào giao diện làm việc của đúng vai trò được phân quyền; khi đăng xuất, toàn bộ dữ liệu phiên và cookie bị xóa bỏ.
- **Khi thất bại**: Không có biến phiên định danh nào được cấp; thông báo lỗi được trả lại và trình duyệt vẫn ở trang đăng nhập.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`; khóa duy nhất `username`, `google_id`; các cột liên quan xác thực gồm `password`, `email`, `full_name`, `role`, `is_active`, `account_status`, `last_login_at`, `is_deleted`, `deleted_at`.
- Bảng `enterprises`: khóa chính `id`; các cột liên quan gồm `status`, `is_verified`.
- Bảng `enterprise_memberships`: khóa chính `id`; khóa ngoại `account_id` tham chiếu `users(id)`, `enterprise_id` tham chiếu `enterprises(id)`, `created_by` tham chiếu `users(id)`; cặp duy nhất `(account_id, enterprise_id)`.

**o. Mối liên hệ với các chức năng khác**
- Là điều kiện tiên quyết cho toàn bộ các chức năng bảo vệ bởi phiên và phân quyền RBAC (`FN-G01-05`, `FN-G01-06` và toàn bộ các nhóm `G02` đến `G19`).
- Liên kết song song với luồng đăng nhập doanh nghiệp (`FN-G01-02`) và Google SSO (`FN-G01-03`).

**p. Kỹ thuật triển khai**
- Áp dụng kiến trúc sạch nhiều tầng kết hợp mẫu cầu nối (Facade/Bridge) nhằm thay thế dần hàm phiên thủ tục cũ sang tầng ứng dụng quản lý phiên tập trung.
- Kiểm soát vòng đời phiên bằng cơ chế ghi nhận dấu thời gian kiểm tra trạng thái định kỳ và giải phóng cookie hết hạn theo chuẩn.
- Hỗ trợ cơ chế kiểm tra lại quyền doanh nghiệp thời gian thực tách biệt với kiểm tra định kỳ của tài khoản nội bộ.

**q. Ý nghĩa thực tiễn**
- Đảm bảo tính nhất quán trong quản lý phiên cho 7 vai trò khác nhau trên cùng một hệ thống, giảm trùng lặp mã xác thực ở từng phân hệ.
- Ghi nhận rõ hai rủi ro bảo mật cần khắc phục trước vận hành rộng rãi: lỗ hổng xóa mềm vẫn đăng nhập được và khởi tạo phiên thô trước tầng thiết lập bảo mật cookie.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Chức năng cốt lõi và tầng miền định danh đã hoạt động đầy đủ và có bộ kiểm thử tự động xác nhận. Tuy nhiên còn các hạn chế thực tế đã xác minh trong mã nguồn hiện tại: (1) trang đăng nhập gọi khởi tạo phiên thô ngay đầu tệp trước khi bộ quản lý phiên kịp thiết lập cookie an toàn; (2) cơ chế nạp phiên lưu bộ đệm 300 giây dẫn tới độ trễ tối đa 5 phút trước khi thu hồi phiên tài khoản nội bộ bị đình chỉ; (3) truy vấn nạp tài khoản và quy tắc đánh giá điều kiện đăng nhập không kiểm tra `is_deleted = 0` và `deleted_at IS NULL`, khiến tài khoản bị xóa mềm nhưng chưa tắt `is_active` vẫn đăng nhập được; (4) biểu mẫu đăng nhập chưa có mã chống giả mạo CSRF.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/login.php` (dòng 3 gọi `session_start()` thô trước kiểm tra đăng nhập; dòng 64–86 xử lý POST), `src/logout.php` (dòng 1–11).
- Cầu nối tương thích & Cổng trình diễn: `src/includes/auth.php` (dòng 52 gọi `SessionManager::start()`, ủy quyền sang `IdentityBridge`), `src/modules/Identity/Presentation/IdentityBridge.php` (dòng 48–244: `authenticate`, `logout`, `checkLogin`, `checkRole`, `requirePermission`, `redirectBasedOnRole`).
- Tầng Ứng dụng & Miền: `src/modules/Identity/Application/AuthenticateUser.php` (dòng 26–77), `src/modules/Identity/Application/LogoutUser.php` (dòng 14–19), `src/modules/Identity/Application/GetCurrentUser.php` (dòng 29–81, ngưỡng 300s tại dòng 44–52), `src/modules/Identity/Domain/User.php`, `src/modules/Identity/Domain/UserIdentity.php` (dòng 83–86 hàm `isEligibleForLogin()` thiếu kiểm tra cờ xóa mềm).
- Tầng Hạ tầng & CSDL: `src/modules/Identity/Infrastructure/SessionManager.php` (dòng 15–116), `src/modules/Identity/Infrastructure/SessionAdapter.php`, `src/modules/Identity/Infrastructure/SqlUserRepository.php` (dòng 61–101 không lọc `is_deleted`/`deleted_at`), `src/services/RecaptchaService.php`, bảng `users`, `enterprises`, `enterprise_memberships`.
- Kiểm thử liên quan: `src/tests/test_identity_module.php`, `src/tests/test_auth_hardening.php`, `src/tests/test_security_integrity.php`.

---

### 8.2. Đăng nhập và tự đăng ký tài khoản doanh nghiệp

**a. Mã chức năng**
- `FN-G01-02`: Đăng nhập và tự đăng ký tài khoản doanh nghiệp
  - `FN-G01-02.1`: Cổng đăng nhập riêng cho tài khoản doanh nghiệp
  - `FN-G01-02.2`: Tự đăng ký đối tác doanh nghiệp công khai

**b. Mô tả chức năng**
Chức năng cung cấp cổng đăng nhập chuyên biệt chỉ chấp nhận người dùng mang vai trò doanh nghiệp và trang đăng ký trực tuyến cho doanh nghiệp đối tác mới muốn tham gia đăng tải vị trí thực tập và tiếp nhận sinh viên. Khi đăng ký, doanh nghiệp khai báo thông tin đơn vị (tên công ty, email, website, mã số thuế, thông tin người liên hệ) cùng tài khoản đăng nhập để chờ quản trị viên xác thực trước khi được cấp quyền hoạt động.

**c. Mục đích**
- Tách biệt luồng đăng nhập của đối tác doanh nghiệp bên ngoài với giao diện người dùng học thuật nội bộ.
- Tạo kênh tự phục vụ giúp doanh nghiệp mới gửi hồ sơ đối tác vào hệ thống thay vì phụ thuộc hoàn toàn vào thao tác nhập tay của giáo vụ.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Đại diện doanh nghiệp chưa có tài khoản hoặc đã có tài khoản doanh nghiệp được cấp.
- **Tác nhân phụ**: Quản trị viên / Giáo vụ (phê duyệt hồ sơ doanh nghiệp ở chức năng nhóm G05).
- **Trách nhiệm từng bên**:
  - Đại diện doanh nghiệp khai báo chính xác thông tin pháp nhân doanh nghiệp, thông tin liên hệ và thông tin đăng nhập; khi đã được duyệt thì sử dụng cổng đăng nhập doanh nghiệp.
  - Hệ thống kiểm soát giới hạn tần suất gửi yêu cầu, kiểm tra tính duy nhất của email/tên đăng nhập, lưu hồ sơ doanh nghiệp ở trạng thái chờ xác thực và ràng buộc chặt quyền đại diện khi đăng nhập.

**e. Điều kiện trước**
- Đối với đăng nhập doanh nghiệp: tài khoản phải mang vai trò doanh nghiệp, đang hoạt động, doanh nghiệp liên kết có trạng thái hoạt động và đã được xác thực chính thức (`is_verified = 1`), đồng thời tồn tại bản ghi tư cách thành viên đại diện hợp lệ giữa tài khoản và doanh nghiệp.
- Đối với tự đăng ký: hệ thống giới hạn số lượt đăng ký theo địa chỉ IP, trình duyệt và email trong cửa sổ thời gian 1 giờ chưa bị vượt quá.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `username` | Chuỗi ký tự | Có | Biểu mẫu đăng nhập / tự đăng ký | Khớp tên đăng nhập duy nhất; loại bỏ khoảng trắng thừa | Tên đăng nhập của tài khoản đại diện doanh nghiệp |
| `password` | Chuỗi ký tự | Có | Biểu mẫu đăng nhập / tự đăng ký | Chuỗi nhạy cảm (`[REDACTED]`); lưu ở dạng băm khi tạo tài khoản | Mật khẩu xác thực tài khoản đại diện doanh nghiệp |
| `company_name` | Chuỗi ký tự | Có (khi đăng ký) | Biểu mẫu tự đăng ký | Không rỗng | Tên thương hiệu hoặc tên viết tắt của doanh nghiệp |
| `full_name_vn` | Chuỗi ký tự | Không | Biểu mẫu tự đăng ký | Chuỗi mô tả tên đầy đủ | Tên pháp lý tiếng Việt đầy đủ của doanh nghiệp |
| `email` | Chuỗi ký tự (Email) | Có (khi đăng ký) | Biểu mẫu tự đăng ký | Định dạng email hợp lệ; duy nhất trong hệ thống tài khoản và hồ sơ doanh nghiệp | Email giao dịch chính thức và dùng đăng nhập |
| `website` | URL | Không | Biểu mẫu tự đăng ký | Chuỗi đường dẫn hợp lệ nếu cung cấp | Địa chỉ trang web chính thức của doanh nghiệp |
| `representative_name` | Chuỗi ký tự | Có (khi đăng ký) | Biểu mẫu tự đăng ký | Không rỗng | Họ tên người đại diện làm việc |
| `rep_position` | Chuỗi ký tự | Không | Biểu mẫu tự đăng ký | Chuỗi văn bản | Chức vụ người đại diện |
| `rep_phone` | Chuỗi ký tự | Không | Biểu mẫu tự đăng ký | Chuỗi số liên lạc | Số điện thoại liên hệ trực tiếp |

**g. Quy trình nghiệp vụ**
1. **Luồng đăng nhập doanh nghiệp**: Đại diện doanh nghiệp gửi tên đăng nhập/email và mật khẩu tại cổng riêng. Hệ thống truyền danh sách vai trò cho phép chỉ gồm vai trò doanh nghiệp vào bộ xử lý xác thực. Bộ xử lý thực hiện kiểm tra băm mật khẩu, kiểm tra tài khoản hoạt động, kiểm tra quan hệ đại diện hợp lệ với một doanh nghiệp đã xác thực và đang hoạt động. Nếu hợp lệ, cấp phiên và chuyển hướng vào bảng điều khiển doanh nghiệp.
2. **Luồng tự đăng ký doanh nghiệp (theo thiết kế mục tiêu so với thực tế mã nguồn)**:
   - Theo ý đồ thiết kế, trang tự đăng ký khởi tạo bộ bảo vệ giới hạn tần suất (tối đa 5 lượt theo địa chỉ mạng, 5 lượt theo khóa trình duyệt, 2 lượt theo email trong 3.600 giây), thu thập thông tin doanh nghiệp và người đại diện, mở giao dịch cơ sở dữ liệu tạo tài khoản vai trò doanh nghiệp ở trạng thái bị khóa chờ duyệt (`is_active = 0`), tạo hồ sơ doanh nghiệp ở trạng thái chưa xác thực (`is_verified = 0`) và thiết lập liên kết đại diện doanh nghiệp.
   - **Thực tế thực thi khi kiểm tra mã nguồn**: Quá trình khởi tạo bộ bảo vệ giới hạn tần suất gặp lỗi nghiêm trọng do gọi hàm khởi tạo không truyền tham số phụ thuộc bắt buộc; câu lệnh chèn bảng doanh nghiệp cố ép khóa chính bằng mã người dùng, thiếu cột bắt buộc không cho phép rỗng (`tax_code`), và không tạo bản ghi tư cách đại diện doanh nghiệp khiến người dùng dù đăng ký được cũng không thể đăng nhập sau khi duyệt nếu không sửa tay dữ liệu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Đại diện doanh nghiệp | Truy cập cổng đăng nhập doanh nghiệp và gửi thông tin tài khoản | Xác thực thông tin, kiểm tra vai trò doanh nghiệp và quyền đại diện doanh nghiệp đã xác thực |
| 2 | Hệ thống | Đánh dấu phiên làm việc cho đại diện doanh nghiệp | Điều hướng vào cổng doanh nghiệp hoặc báo lỗi nếu hồ sơ chưa xác thực |
| 3 | Đối tác doanh nghiệp mới | Truy cập trang tự đăng ký, điền thông tin công ty, người đại diện và gửi biểu mẫu | Tiếp nhận dữ liệu HTTP POST tại điểm vào tự đăng ký |
| 4 | Hệ thống (hành vi thực tế) | Cố khởi tạo bộ bảo vệ giới hạn tần suất đăng ký trước khối bắt ngoại lệ | Phát sinh lỗi nghiêm trọng thiếu tham số khởi tạo bộ giới hạn tần suất ngay ở bước tiếp nhận POST, làm gián đoạn hoàn toàn luồng tự đăng ký |

**i. Luồng thay thế**
- Không có luồng thay thế hoạt động đầy đủ cho chức năng tự đăng ký; quản trị viên phải tạo hoặc gán tài khoản đại diện và liên kết thành viên doanh nghiệp trực tiếp từ phân hệ quản trị doanh nghiệp.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Cổng đăng nhập)**: Tài khoản thuộc vai trò khác (như sinh viên, giảng viên) đăng nhập qua cổng doanh nghiệp bị từ chối với lỗi không có quyền truy cập.
- **E2 (Có bằng chứng mã nguồn — Cổng đăng nhập)**: Tài khoản doanh nghiệp chưa được xác thực hoặc thiếu liên kết đại diện hợp lệ bị chặn với thông báo doanh nghiệp chưa được kích hoạt.
- **E3 (Có bằng chứng mã nguồn — Liên kết chết)**: Liên kết "Quên mật khẩu" trên giao diện đăng nhập doanh nghiệp trỏ tới dấu neo tĩnh, không điều hướng sang quy trình đặt lại mật khẩu.
- **E4 (Có bằng chứng mã nguồn — Lỗi sập nghiêm trọng khi tự đăng ký)**: Trang tự đăng ký khởi tạo lớp bảo vệ tốc độ bằng 0 đối số dù hàm tạo yêu cầu bộ giới hạn tần suất, gây lỗi nghiêm trọng hệ thống ngay khi nhận biểu mẫu POST (hoặc ngay tại dòng xử lý POST).
- **E5 (Có bằng chứng mã nguồn — Lỗi lược đồ khi tự đăng ký)**: Câu lệnh tạo bản ghi doanh nghiệp bỏ qua cột mã số thuế bắt buộc (`tax_code`), cố gán khóa chính trùng với mã tài khoản người dùng và bỏ qua bảng liên kết đại diện doanh nghiệp.
- **E6 (Có bằng chứng mã nguồn — Thiếu bảo vệ CSRF)**: Cả cổng đăng nhập doanh nghiệp và trang tự đăng ký doanh nghiệp đều không kiểm tra mã chống giả mạo CSRF trên yêu cầu POST.

**k. Quy tắc nghiệp vụ**
- `BR-G01-06`: Chỉ tài khoản vai trò doanh nghiệp có đúng một liên kết thành viên đại diện đang hoạt động gắn với doanh nghiệp đã xác thực và đang hoạt động mới được phép tạo phiên doanh nghiệp.
- `BR-G01-07`: Bộ bảo vệ chống spam đăng ký doanh nghiệp quy định hạn mức `5 yêu cầu / 3.600 giây` theo địa chỉ IP, `5 yêu cầu / 3.600 giây` theo định danh trình duyệt và `2 yêu cầu / 3.600 giây` theo email.
- `BR-G01-08` (**Vi phạm thực thi trong mã nguồn**): Hồ sơ doanh nghiệp mới tạo bắt buộc phải có mã số thuế duy nhất và được liên kết qua bảng trung gian tư cách thành viên thay vì đồng nhất khóa chính giữa hai bảng tài khoản và doanh nghiệp.

**l. Dữ liệu đầu ra**
- Khi đăng nhập doanh nghiệp thành công: phiên người dùng vai trò `enterprise` kèm chuyển hướng vào cổng doanh nghiệp.
- Khi tự đăng ký: theo thiết kế trả thông báo đăng ký thành công chờ duyệt, nhưng ở trạng thái mã nguồn hiện tại phát sinh lỗi thực thi phía máy chủ trước khi hoàn tất giao dịch.

**m. Điều kiện sau**
- **Khi thành công (cổng đăng nhập)**: Đại diện doanh nghiệp truy cập được các chức năng quản lý thực tập của đúng doanh nghiệp gắn kết.
- **Khi thất bại**: Cổng đăng nhập giữ nguyên màn hình kèm thông báo lỗi; trang tự đăng ký không hoàn tất tạo hồ sơ và giao dịch không ghi được cặp bản ghi hợp lệ.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`, khóa duy nhất `username`, trường `role`, `is_active`, `account_status`, `email`, `full_name`, `phone`.
- Bảng `enterprises`: khóa chính `id`, các khóa duy nhất `tax_code`, `email`, các trường `name`, `full_name_vn`, `website_url`, `representative_name`, `rep_position`, `rep_phone`, `status`, `is_verified`.
- Bảng `enterprise_memberships`: khóa chính `id`; khóa ngoại `account_id` -> `users(id)`, `enterprise_id` -> `enterprises(id)`, `created_by` -> `users(id)`; khóa duy nhất `(account_id, enterprise_id)`.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc chặt chẽ vào luồng xác thực cốt lõi `FN-G01-01` và luồng quản trị, xác thực, cấp quyền đại diện doanh nghiệp ở Nhóm 05.

**p. Kỹ thuật triển khai**
- Cổng đăng nhập doanh nghiệp tái sử dụng bộ xử lý xác thực chuẩn của phân hệ định danh với bộ lọc vai trò chặt chẽ và lớp phân giải quyền đại diện doanh nghiệp qua bảng trung gian đa-nhiều.
- Bộ bảo vệ đăng ký doanh nghiệp sử dụng bộ giới hạn tần suất theo cửa sổ trượt trên cơ sở dữ liệu, nhưng điểm vào giao diện chưa tiêm phụ thuộc đúng cách nên tách rời giữa lớp bảo vệ và trang web.

**q. Ý nghĩa thực tiễn**
- Ngăn chặn rò rỉ dữ liệu liên doanh nghiệp nhờ ràng buộc chặt tư cách đại diện trên bảng thành viên khi đăng nhập.
- Phát hiện điểm nghẽn triển khai nghiêm trọng ở trang tự đăng ký giúp đội phát triển biết cần tiêm đúng bộ giới hạn tần suất, bổ sung trường mã số thuế, bổ sung CSRF và ghi bảng liên kết đại diện trước khi mở cổng tự đăng ký cho doanh nghiệp ngoài.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`
Phần cổng đăng nhập doanh nghiệp đã chạy thông qua lõi xác thực định danh và lớp phân giải thành viên doanh nghiệp (còn thiếu CSRF và liên kết quên mật khẩu trỏ `#`), nhưng luồng tự đăng ký doanh nghiệp hiện bị hỏng ở runtime: gọi hàm tạo lớp bảo vệ giới hạn tần suất thiếu tham số bắt buộc dẫn đến lỗi nghiêm trọng, câu lệnh chèn bảng doanh nghiệp thiếu cột `tax_code` bắt buộc và cố đặt khóa chính trùng mã tài khoản, đồng thời không tạo bản ghi tư cách đại diện doanh nghiệp khiến hồ sơ tự đăng ký không tương thích với mô hình dữ liệu chuẩn.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/enterprise_login.php` (dòng 3 `session_start()` thô; dòng 19 gọi `IdentityBridge::authenticate(..., ['enterprise'])`; dòng 128 liên kết `<a href="#">Quên mật khẩu?</a>`), `src/register_enterprise.php` (dòng 3 `session_start()` thô; dòng 20 `new EnterpriseRegistrationGuard()` thiếu tham số; dòng 40 câu lệnh `INSERT INTO enterprises (id, ...)` thiếu `tax_code`, không tạo `enterprise_memberships`).
- Lớp ứng dụng & hạ tầng: `src/modules/Identity/Application/EnterpriseRegistrationGuard.php` (dòng 1–24), `src/modules/Identity/Infrastructure/SqlUserRepository.php` (`isEnterpriseVerified`), `src/modules/Identity/Infrastructure/SqlEnterpriseAuthority.php` (dòng 1–93), `src/modules/Identity/Domain/AuthorizedEnterpriseContext.php`.
- Bảng dữ liệu: `users`, `enterprises`, `enterprise_memberships`.
- Kiểm thử liên quan: `src/tests/test_enterprise_authorization_integrity.php`, `src/tests/test_b2b_portal.php`.

---

### 8.3. Đăng nhập liên kết Google SSO và xác thực reCAPTCHA

**a. Mã chức năng**
- `FN-G01-03`: Đăng nhập liên kết Google SSO và xác thực reCAPTCHA
  - `FN-G01-03.1`: Tạo đường dẫn ủy quyền OAuth 2.0 và kiểm tra tính toàn vẹn `state`
  - `FN-G01-03.2`: Xử lý callback từ Google, kiểm tra miền email nhà trường và liên kết tài khoản nội bộ
  - `FN-G01-03.3`: Xác thực chống tự động hóa reCAPTCHA v3 gắn với trang đăng nhập

**b. Mô tả chức năng**
Chức năng cho phép người dùng nội bộ thuộc hai tên miền email chính thức của Trường Đại học Kỹ thuật - Công nghệ Cần Thơ đăng nhập một lần (SSO) thông qua tài khoản Google theo chuẩn OAuth 2.0, liên kết định danh Google với hồ sơ tài khoản đã tồn tại trong hệ thống và tích hợp lớp kiểm tra tương tác người dùng thật reCAPTCHA v3 theo cơ chế đóng an toàn khi thiếu cấu hình.

**c. Mục đích**
- Tạo phương thức đăng nhập thuận tiện bằng email trường cho sinh viên và cán bộ giảng viên mà không cần nhớ mật khẩu riêng.
- Đảm bảo an toàn tích hợp ngoài nhờ chống giả mạo trạng thái OAuth (`state`), kiểm tra chứng chỉ TLS, đối khớp URL callback và chặn email ngoài miền học thuật.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Người dùng có tài khoản nội bộ gắn email miền trường (`@ctuet.edu.vn` hoặc `@student.ctuet.edu.vn`).
- **Tác nhân phụ**: Dịch vụ xác thực Google OAuth 2.0, dịch vụ Google reCAPTCHA v3.
- **Trách nhiệm từng bên**:
  - Người dùng khởi tạo đăng nhập Google tại trang đăng nhập, xác nhận ủy quyền trên giao diện Google và chuyển hướng về lại hệ thống.
  - Dịch vụ Google OAuth 2.0 cấp mã ủy quyền, mã thông báo truy cập và thông tin định danh email đã xác minh.
  - Hệ thống xác minh trạng thái chống CSRF OAuth, xác thực email theo danh sách tên miền cho phép, gán liên kết định danh Google nếu tài khoản hợp lệ và thiết lập phiên làm việc.

**e. Điều kiện trước**
- Các biến môi trường cấu hình tích hợp Google OAuth (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `APP_URL`) phải được nạp đầy đủ; hệ thống tự động vô hiệu hóa tính năng nếu cấu hình trống.
- Tài khoản người dùng đã được khởi tạo trước trong cơ sở dữ liệu nội bộ với đúng địa chỉ email trường; hệ thống không tự tạo mới tài khoản vãng lai từ Google.
- Email trả về từ Google phải ở trạng thái đã xác minh và thuộc miền cho phép.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `code` | Chuỗi ký tự | Có (khi callback) | Tham số truy vấn URL từ Google | Chuỗi mã ủy quyền sử dụng một lần | Mã trao đổi lấy token truy cập Google OAuth |
| `state` | Chuỗi ký tự hex | Có (khi callback) | Tham số truy vấn URL đối chiếu với phiên cục bộ | So khớp theo thời gian hằng (`hash_equals`) và hủy ngay sau khi dùng | Bảo vệ chống tấn công CSRF trên luồng callback OAuth |
| `google_id`, `email`, `verified_email`, `picture` | Chuỗi / Boolean | Có | Phản hồi JSON từ API thông tin người dùng Google | `verified_email = true`; đuôi email thuộc `ctuet.edu.vn` hoặc `student.ctuet.edu.vn` | Hồ sơ định danh được Google xác thực |
| `g-recaptcha-response` | Chuỗi ký tự | Có (khi bật reCAPTCHA) | Biểu mẫu POST đăng nhập | Điểm số tối thiểu 0,5; action `login`; khớp tên miền máy chủ; thời gian hiệu lực `[-120s, +30s]` | Chứng thực người thật khi gửi biểu mẫu đăng nhập |

**g. Quy trình nghiệp vụ**
1. Trên trang đăng nhập, hệ thống kiểm tra trạng thái sẵn sàng cấu hình Google OAuth và sinh liên kết ủy quyền kèm mã `state` ngẫu nhiên 64 ký tự hex lưu trong phiên làm việc.
2. Khi người dùng chọn đăng nhập Google và quay lại điểm tiếp nhận callback, hệ thống xác nhận đã cấu hình đủ định danh khách hàng và khóa bí mật, kiểm tra đường dẫn callback trùng khớp hoàn toàn với `APP_URL` cấu hình và kiểm tra sự tồn tại của tham số `code` và `state`.
3. Hệ thống so khớp `state` nhận được với giá trị lưu trong phiên theo thời gian hằng rồi hủy giá trị `state` trong phiên ngay lập tức (tiêu thụ một lần).
4. Hệ thống trao đổi `code` qua kênh HTTPS có bật kiểm tra chứng chỉ TLS để lấy token truy cập, sau đó truy vấn thông tin hồ sơ Google của người dùng.
5. Hệ thống kiểm tra email đã được Google xác minh và kiểm tra phần tên miền sau ký tự `@` phải khớp chính xác hai tên miền cho phép (`ctuet.edu.vn`, `student.ctuet.edu.vn`).
6. Hệ thống tra cứu hồ sơ trong bảng người dùng theo email, đảm bảo chỉ tồn tại duy nhất một bản ghi khớp (nếu phát hiện trùng lặp nhiều bản ghi cùng email thì từ chối ngay), đồng thời kiểm tra chính sách cho phép tài khoản (`is_active = 1`, `is_deleted = 0`, `account_status` thuộc `active` hoặc `graduated`).
7. Nếu tài khoản hợp lệ, hệ thống lưu `google_id` và cập nhật đường dẫn ảnh đại diện nếu chưa có ảnh nội bộ, tái tạo mã định danh phiên, ghi trực tiếp các khóa phiên người dùng và chuyển hướng theo vai trò.
8. Song song tại bước gửi biểu mẫu đăng nhập thông thường, dịch vụ reCAPTCHA xác minh token với API của Google qua TLS; hệ thống chỉ bỏ qua bước này khi biến môi trường chỉ định rõ chế độ cô lập trong môi trường nội bộ/phát triển/kiểm thử.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng nội bộ | Nhấn nút đăng nhập bằng tài khoản Google trên màn hình đăng nhập | Sinh tham số trạng thái ngẫu nhiên lưu vào phiên và chuyển hướng sang cổng xác thực Google |
| 2 | Google OAuth 2.0 | Xác nhận danh tính người dùng và chuyển hướng về URL callback kèm `code` và `state` | Tiếp nhận callback, kiểm tra cấu hình bí mật, URL khớp chuẩn và đối chiếu tham số `state` một lần |
| 3 | Hệ thống | Trao đổi `code` lấy token truy cập và gọi API lấy thông tin email Google | Xác minh `verified_email = true` và kiểm tra đuôi email thuộc hai miền học thuật |
| 4 | Hệ thống | Truy vấn duy nhất một tài khoản nội bộ theo email và áp dụng chính sách tài khoản hợp lệ | Cập nhật `google_id`, ảnh đại diện, tái tạo ID phiên và nạp khóa phiên đăng nhập |
| 5 | Hệ thống | Điều hướng vào cổng chức năng tương ứng theo vai trò tài khoản | Chuyển hướng người dùng sang trang chủ theo vai trò (trừ trường hợp lỗi vai trò quản trị được nêu ở ngoại lệ) |

**i. Luồng thay thế**
- **A1 — Chế độ cô lập kiểm thử reCAPTCHA**: Trong môi trường phát triển, cục bộ hoặc kiểm thử, nếu cấu hình chế độ reCAPTCHA cô lập được bật, hệ thống cho phép bỏ qua gọi API Google reCAPTCHA để chạy kiểm thử ngoại tuyến; ngược lại trong môi trường sản xuất luôn áp dụng kiểm tra nghiêm ngặt.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Thiếu khóa cấu hình hoặc sai lệch URL callback**: Hệ thống đóng an toàn (fail-closed), không cho phép đăng nhập Google và quay về trang đăng nhập kèm thông báo lỗi cấu hình.
- **E2 (Có bằng chứng mã nguồn) — Sai lệch hoặc thiếu tham số `state` OAuth**: Hủy xử lý callback và báo lỗi bảo mật chống giả mạo yêu cầu.
- **E3 (Có bằng chứng mã nguồn) — Email ngoài tên miền học thuật hoặc chưa xác minh**: Từ chối đăng nhập và hướng dẫn sử dụng email trường.
- **E4 (Có bằng chứng mã nguồn) — Email không tồn tại trong hệ thống hoặc trùng nhiều tài khoản**: Không tự cấp tài khoản mới; nếu phát hiện nhiều bản ghi trùng email thì từ chối để tránh chiếm dụng chéo tài khoản.
- **E5 (Có bằng chứng mã nguồn) — Rủi ro chuyển hướng cho vai trò quản trị viên (`admin`)**: Hàm điều hướng cục bộ của bộ xử lý Google SSO xử lý các vai trò quản trị CNTT, giáo vụ, trưởng khoa, giảng viên và sinh viên nhưng thiếu nhánh cho vai trò `admin`; khi tài khoản mang vai trò `admin` đăng nhập Google thành công ở bước chính sách, bộ xử lý nhảy vào nhánh mặc định và lập tức hủy phiên vừa tạo.
- **E6 (Có bằng chứng mã nguồn) — Bỏ qua tầng quản lý phiên chuẩn và thiếu kiểm tra `deleted_at`**: Bộ xử lý Google gọi khởi tạo phiên thô, ghi trực tiếp biến phiên mà không gán mốc thời gian kiểm tra trạng thái (`account_status_checked`), và hàm kiểm tra chính sách tài khoản chỉ kiểm tra `is_deleted = 0` mà không kiểm tra `deleted_at IS NULL`.

**k. Quy tắc nghiệp vụ**
- `BR-G01-09`: Hệ thống không tự động tạo mới người dùng từ dữ liệu Google OAuth; chỉ cho phép liên kết với tài khoản nội bộ hiện hữu có email duy nhất thuộc hai tên miền `ctuet.edu.vn` và `student.ctuet.edu.vn` đã được Google xác minh.
- `BR-G01-10`: Cấu hình tích hợp Google và reCAPTCHA tuân thủ nguyên tắc đóng an toàn: không dùng giá trị khóa bí mật mặc định trong mã nguồn, luôn kiểm chứng chứng chỉ TLS cho các kết nối ra ngoài và yêu cầu đối khớp chính xác đường dẫn callback với địa chỉ gốc ứng dụng.
- `BR-G01-11`: Xác thực reCAPTCHA v3 yêu cầu điểm tối thiểu `0.5`, hành động khớp `login`, tên miền khớp cấu hình và dấu thời gian kiểm định nằm trong cửa sổ `[-120 giây, +30 giây]`.
- `BR-G01-12` (**Sai lệch thực thi giữa chính sách và điều hướng**): Chính sách cho phép tài khoản có vai trò thuộc tập đầy đủ gồm cả `admin` vượt qua bước kiểm tra quyền Google, nhưng cấu trúc rẽ nhánh điều hướng cục bộ bỏ sót trường hợp `admin` dẫn tới tự hủy phiên ngay sau khi xác thực thành công.

**l. Dữ liệu đầu ra**
- Thông tin cập nhật `google_id` và `avatar_url` vào bản ghi người dùng (nếu có thay đổi).
- Phiên đăng nhập trình duyệt và lệnh chuyển hướng về bảng điều khiển hoặc trang đăng nhập kèm thông báo lỗi.

**m. Điều kiện sau**
- **Khi thành công**: Người dùng (trừ vai trò `admin` do thiếu nhánh rẽ vai trò) đăng nhập thành công bằng tài khoản Google và giữ được mối liên kết `google_id` cho các lần sau.
- **Khi thất bại**: Phiên làm việc không được thiết lập (hoặc bị hủy nếu rơi vào vai trò không được nhánh điều hướng hỗ trợ) và người dùng quay lại màn hình đăng nhập.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`, khóa duy nhất `google_id`, các cột `email`, `avatar_url`, `role`, `is_active`, `account_status`, `is_deleted`, `deleted_at`.

**o. Mối liên hệ với các chức năng khác**
- Là phương thức xác thực thay thế song song với `FN-G01-01` trên cùng màn hình đăng nhập.
- Sử dụng kết quả điều hướng tới các cổng chức năng sau khi có phiên làm việc hợp lệ.

**p. Kỹ thuật triển khai**
- Cài đặt giao thức OAuth 2.0 Authorization Code kết hợp kiểm tra tính duy nhất của bản ghi theo email, sinh và tiêu thụ một lần mã `state` bằng hàm so sánh chống tấn công đo thời gian.
- Mọi giao tiếp HTTP ra ngoài tới điểm cuối Google đều bắt buộc bật xác minh chứng chỉ ngang hàng TLS và ép danh sách điểm cuối cố định, loại bỏ hoàn toàn cấu hình bí mật nhúng sẵn trong mã nguồn.

**q. Ý nghĩa thực tiễn**
- Tạo trải nghiệm đăng nhập một chạm an toàn cho sinh viên và giảng viên bằng email nhà trường.
- Chỉ ra hai lỗi cần sửa gấp để đồng bộ hành vi với lõi định danh chuẩn: bổ sung nhánh điều hướng cho vai trò `admin` và thay thế việc gán phiên thủ công bằng dịch vụ quản lý phiên chuẩn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Cơ chế OAuth 2.0 fail-closed, lọc hai tên miền trường, kiểm tra TLS/URL/state một lần và reCAPTCHA v3 đã hoạt động và được kiểm thử bảo mật xác nhận. Tuy nhiên còn các hạn chế thực tế đã xác minh: (1) hàm điều hướng cục bộ bỏ sót trường hợp vai trò `admin`, khiến tài khoản `admin` dù được chính sách cho phép vẫn bị hủy phiên ngay sau khi đăng nhập Google; (2) khởi tạo phiên thô và tự ghi khóa phiên trực tiếp bỏ qua tầng quản lý phiên chuẩn nên thiếu mốc kiểm tra trạng thái `account_status_checked`; (3) hàm chính sách tài khoản chỉ kiểm tra `is_deleted = 0` mà chưa kiểm tra `deleted_at IS NULL`.

**s. Bằng chứng mã nguồn**
- Điểm vào & dịch vụ Google SSO: `src/login.php`, `src/config/google_oauth.php`, `src/services/GoogleAuth.php` (dòng 9 `session_start()` thô; dòng 139–141 cập nhật `google_id`; dòng 175–181 tự ghi `$_SESSION` bỏ qua `account_status_checked`; dòng 237–255 `redirectBasedOnRole` thiếu `case 'admin':`), `src/services/GoogleOAuthPolicy.php` (dòng 1–33: `accountAllowed` cho phép `admin`, kiểm tra `is_deleted = 0`), `src/services/GoogleIntegrationHttp.php` (TLS verify), `src/services/RecaptchaService.php` (dòng 1–59).
- Bảng dữ liệu: `users`.
- Kiểm thử liên quan: `src/tests/test_p0_security.php` (Suite 2 P0-02 loại bỏ secret hardcode & fail-closed), `src/tests/test_auth_hardening.php` (kiểm tra reCAPTCHA và OAuth).

---

### 8.4. Khôi phục và đặt lại mật khẩu

**a. Mã chức năng**
- `FN-G01-04`: Khôi phục và đặt lại mật khẩu
  - `FN-G01-04.1`: Gửi yêu cầu khôi phục mật khẩu và phát hành mã thông báo có thời hạn
  - `FN-G01-04.2`: Xác thực mã thông báo một lần và đặt lại mật khẩu mới

**b. Mô tả chức năng**
Chức năng hỗ trợ người dùng bị quên mật khẩu khởi tạo yêu cầu khôi phục qua địa chỉ email đã đăng ký trong hệ thống. Hệ thống sinh mã bí mật một lần, lưu giá trị băm của mã với thời hạn hiệu lực giới hạn, gửi liên kết đặt lại qua thư điện tử và cho phép người dùng thiết lập mật khẩu mới an toàn sau khi xác thực thành công mã thông báo.

**c. Mục đích**
- Giúp người dùng tự khôi phục quyền truy cập mà không cần can thiệp thủ công từ quản trị viên.
- Đảm bảo chống dò quét email (email enumeration), chống tấn công bạo lực (brute-force), chống dùng lại mã đặt lại mật khẩu (replay/race condition) bằng cơ chế khóa hàng nguyên tử.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Người dùng có tài khoản nội bộ đã gắn địa chỉ email (Public / chưa đăng nhập).
- **Tác nhân phụ**: Dịch vụ gửi thư điện tử SMTP.
- **Trách nhiệm từng bên**:
  - Người dùng nhập địa chỉ email đã đăng ký, mở liên kết trong hộp thư và nhập mật khẩu mới hai lần khớp nhau.
  - Hệ thống kiểm soát giới hạn tần suất gửi yêu cầu, phát hành mã ngẫu nhiên mật mã an toàn, gửi email qua SMTP, kiểm tra và tiêu thụ nguyên tử mã khi đặt lại mật khẩu.

**e. Điều kiện trước**
- Email khôi phục phải thuộc một tài khoản hiện hữu, đang hoạt động và chưa bị đánh dấu xóa (`is_deleted = 0`).
- Người dùng chưa vượt quá ngưỡng giới hạn tần suất của bộ bảo vệ tốc độ cho phép gửi yêu cầu quên mật khẩu hoặc gửi yêu cầu đặt lại mật khẩu.
- Mã thông báo dùng để đặt lại mật khẩu phải chưa hết hạn (trong vòng 1.800 giây kể từ lúc tạo).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `email` | Chuỗi ký tự (Email) | Có (bước yêu cầu) | Biểu mẫu quên mật khẩu (HTTP POST) | Định dạng email hợp lệ; chuẩn hóa chữ thường | Địa chỉ email nhận liên kết khôi phục |
| `token` | Chuỗi ký tự Base64URL | Có (bước đặt lại) | Tham số GET trên URL và input ẩn khi POST | Độ dài 43 ký tự sinh từ 32 byte ngẫu nhiên; kiểm tra băm SHA-256 | Mã thông báo xác nhận quyền đặt lại mật khẩu |
| `new_password` | Chuỗi ký tự | Có (bước đặt lại) | Biểu mẫu đặt lại mật khẩu (HTTP POST) | Độ dài tối thiểu 6 ký tự trên giao diện; giá trị nhạy cảm (`[REDACTED]`) | Mật khẩu mới người dùng muốn thiết lập |
| `confirm_password` | Chuỗi ký tự | Có (bước đặt lại) | Biểu mẫu đặt lại mật khẩu (HTTP POST) | Phải trùng khớp hoàn toàn với `new_password` | Xác nhận tránh nhập sai mật khẩu |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và trường ẩn biểu mẫu POST | Kiểm tra theo phiên làm việc | Bảo vệ biểu mẫu khôi phục và đặt lại mật khẩu khỏi giả mạo CSRF |

**g. Quy trình nghiệp vụ**
1. Ở màn hình quên mật khẩu, người dùng nhập email và gửi yêu cầu POST kèm mã bảo vệ CSRF.
2. Hệ thống kiểm tra giới hạn tần suất yêu cầu khôi phục (tối đa 10 lượt/900 giây theo IP, 5 lượt/900 giây theo trình duyệt, 3 lượt/900 giây theo email). Nếu vượt quá, hệ thống từ chối xử lý.
3. Hệ thống tra cứu người dùng đang hoạt động theo email. Dù email có tồn tại hay không, giao diện đều trả về một thông điệp chung để chống kẻ tấn công dò xem email nào đã đăng ký.
4. Nếu tài khoản tồn tại, hệ thống xóa các mã đặt lại cũ còn tồn đọng của cùng email, sinh 32 byte ngẫu nhiên mã hóa URL-an toàn (43 ký tự), tính giá trị băm SHA-256 lưu vào bảng đặt lại mật khẩu với thời hạn 1.800 giây (30 phút) và gửi email chứa đường dẫn đặt lại đồng bộ qua dịch vụ SMTP.
5. Khi người dùng mở liên kết đặt lại mật khẩu, hệ thống kiểm tra tính hợp lệ của mã bằng cách tra cứu bản ghi chưa hết hạn ứng với băm SHA-256 của mã thông báo.
6. Người dùng nhập mật khẩu mới và xác nhận mật khẩu rồi gửi POST kèm mã CSRF.
7. Hệ thống kiểm tra giới hạn tần suất cho bước đặt lại mật khẩu (tối đa 20 lượt/900 giây theo IP, 12 lượt/900 giây theo trình duyệt, 6 lượt/900 giây theo băm mã thông báo).
8. Hệ thống mở giao dịch cơ sở dữ liệu kèm khóa đọc ghi mức hàng (`FOR UPDATE`) trên dòng mã đặt lại mật khẩu khớp băm SHA-256 và chưa hết hạn, sau đó xóa ngay toàn bộ bản ghi đặt lại của email đó (tiêu thụ một lần nguyên tử), băm mật khẩu mới và cập nhật mật khẩu vào bảng người dùng trước khi xác nhận giao dịch.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng | Truy cập trang quên mật khẩu, nhập địa chỉ email và gửi biểu mẫu | Kiểm tra CSRF và giới hạn tần suất theo IP, trình duyệt, email |
| 2 | Hệ thống | Tra cứu tài khoản đang hoạt động theo email (trả thông báo chung bất kể kết quả) | Nếu có tài khoản hợp lệ: tạo token ngẫu nhiên 32 byte, lưu băm SHA-256 hết hạn sau 1.800 giây |
| 3 | Hệ thống | Gửi liên kết đặt lại mật khẩu đồng bộ tới email người dùng qua SMTP | Thông báo người dùng kiểm tra hộp thư điện tử |
| 4 | Người dùng | Mở đường dẫn kèm token, nhập mật khẩu mới, xác nhận lại và gửi biểu mẫu | Kiểm tra CSRF, giới hạn tần suất và độ khớp hai lần nhập mật khẩu |
| 5 | Hệ thống | Khóa bản ghi token trong giao dịch, xóa token đã dùng và cập nhật mật khẩu mới đã băm | Hoàn tất giao dịch và thông báo đặt lại mật khẩu thành công để chuyển sang đăng nhập |

**i. Luồng thay thế**
- **A1 — Chế độ môi trường có hỗ trợ gửi thư qua hàng đợi**: Dịch vụ thư điện tử có phương thức xếp hàng bất đồng bộ vào bảng hàng đợi thư (`mail_queue`), tuy nhiên quy trình quên mật khẩu hiện gọi trực tiếp phương thức gửi đồng bộ mà chưa dùng hàng đợi.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Vượt ngưỡng giới hạn tần suất (Rate Limit)**: Từ chối sinh token mới hoặc xử lý đặt lại mật khẩu và yêu cầu đợi hết cửa sổ 900 giây.
- **E2 (Có bằng chứng mã nguồn) — Token không hợp lệ, đã sử dụng hoặc hết hạn sau 1.800 giây**: Hiển thị cảnh báo liên kết không hợp lệ/đã hết hạn ngay khi truy cập hoặc khi gửi biểu mẫu đặt lại.
- **E3 (Có bằng chứng mã nguồn) — Truy vấn đua tranh (Race condition) dùng lại token đồng thời**: Lệnh khóa hàng mức giao dịch đảm bảo chỉ một luồng duy nhất tiêu thụ và xóa được bản ghi token; luồng còn lại thất bại an toàn.
- **E4 (Có bằng chứng mã nguồn) — Khởi tạo phiên thô và thiếu kiểm tra `deleted_at`**: Cả hai trang giao diện đều gọi `session_start()` thô ở đầu tệp trước bộ quản lý phiên; lớp hạ tầng kho lưu trữ đặt lại mật khẩu để trống cột `user_id` trong bảng `password_resets` và chỉ lọc `is_deleted = 0` mà chưa lọc `deleted_at IS NULL`.

**k. Quy tắc nghiệp vụ**
- `BR-G01-13`: Mã đặt lại mật khẩu phải có độ dài ngẫu nhiên 32 byte, chỉ lưu giá trị băm SHA-256 trong cơ sở dữ liệu (không lưu token gốc), có hiệu lực `1.800 giây` (30 phút) và chỉ được sử dụng duy nhất một lần.
- `BR-G01-14`: Ngưỡng giới hạn tần suất áp dụng `10 / 5 / 3` lượt trong `900 giây` cho bước yêu cầu khôi phục (IP / trình duyệt / email) và `20 / 12 / 6` lượt trong `900 giây` cho bước đặt lại (IP / trình duyệt / token).
- `BR-G01-15`: Thông báo phản hồi cho bước gửi email khôi phục phải bất biến không phụ thuộc việc email có tồn tại hay không nhằm phòng chống dò quét danh sách tài khoản.
- `BR-G01-16`: Độ dài mật khẩu tối thiểu ở giao diện đặt lại là `6 ký tự` (ngắn hơn chuẩn bảo mật khuyến nghị 8+ ký tự, cần ghi nhận theo đúng thực tế mã nguồn).
- `BR-G01-17` (**Chưa tận dụng cấu trúc CSDL**): Bảng khôi phục mật khẩu có khóa ngoại `user_id` tham chiếu người dùng và bảng hàng đợi email `mail_queue` phục vụ gửi bất đồng bộ, nhưng thực tế mã nguồn hiện để `user_id = NULL` khi chèn và gửi email đồng bộ trực tiếp thay vì đưa vào hàng đợi.

**l. Dữ liệu đầu ra**
- Bản ghi token băm SHA-256 tạm thời (và bị xóa ngay sau khi tiêu thụ).
- Email chứa đường dẫn khôi phục gửi qua giao thức SMTP.
- Giá trị băm mật khẩu mới lưu vào hồ sơ người dùng.

**m. Điều kiện sau**
- **Khi thành công**: Token khôi phục bị xóa vĩnh viễn khỏi cơ sở dữ liệu; mật khẩu mới có hiệu lực ngay lập tức cho các lần đăng nhập tiếp theo.
- **Khi thất bại**: Mật khẩu cũ giữ nguyên; token không bị tiêu thụ nếu mới chỉ gặp lỗi xác nhận nhập sai, hoặc bị loại bỏ nếu đã hết hạn.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`, các cột `email`, `password`, `is_active`, `is_deleted`, `deleted_at`.
- Bảng `password_resets`: khóa chính `id`; khóa ngoại `user_id` tham chiếu `users(id)` (`ON DELETE CASCADE`); các trường `email`, `token`, `expires_at`, `created_at`.
- Bảng `mail_queue`: khóa chính `id`; khóa ngoại `user_id` tham chiếu `users(id)` (`ON DELETE SET NULL`) — tồn tại trong lược đồ nhưng không được luồng quên mật khẩu ghi vào.

**o. Mối liên hệ với các chức năng khác**
- Bổ trợ trực tiếp cho `FN-G01-01` (khôi phục khả năng đăng nhập).
- Có sự đứt gãy điều hướng từ `FN-G01-02` vì cổng đăng nhập doanh nghiệp đặt liên kết quên mật khẩu trỏ `#` thay vì trỏ về chức năng này.

**p. Kỹ thuật triển khai**
- Ứng dụng thuật toán băm SHA-256 cho mã thông báo sử dụng một lần kết hợp biến ngẫu nhiên mật mã an toàn (`random_bytes`).
- Áp dụng mô hình giao dịch khóa bi quan mức hàng (`FOR UPDATE`) để ngăn lỗi hai tiến trình dùng cùng một token tại một thời điểm.
- Tích hợp bộ giới hạn tần suất đa chiều trên cơ sở dữ liệu và gửi thư đồng bộ qua thư viện SMTP.

**q. Ý nghĩa thực tiễn**
- Đáp ứng nhu cầu tự lấy lại mật khẩu có kiểm soát bảo mật chặt chẽ ở tầng ứng dụng (đã được kiểm chứng race condition).
- Việc chuyển sang gửi qua hàng đợi email bất đồng bộ, gắn `user_id` và thống nhất sử dụng bộ quản lý phiên chuẩn sẽ hoàn thiện độ tin cậy khi máy chủ SMTP chậm hoặc khi người dùng bị xóa mềm qua `deleted_at`.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Lõi nghiệp vụ phát hành token 32 byte băm SHA-256, giới hạn tần suất đa chiều và tiêu thụ token nguyên tử chống tranh chấp đồng thời đã triển khai hoàn chỉnh và được kiểm thử đa tiến trình xác nhận. Tuy nhiên còn các hạn chế thực tế: (1) cả hai điểm vào giao diện đều gọi `session_start()` thô ngay đầu tệp; (2) truy vấn người dùng chỉ kiểm tra `is_deleted = 0` mà thiếu `deleted_at IS NULL` và để trống cột `user_id` trong bảng `password_resets`; (3) quy trình gửi email thực hiện đồng bộ trực tiếp qua SMTP thay vì tận dụng bảng `mail_queue`; (4) mật khẩu mới chỉ yêu cầu tối thiểu 6 ký tự.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/forgot-password.php` (dòng 3 `session_start()` thô), `src/reset-password.php` (dòng 3 `session_start()` thô; kiểm tra độ dài tối thiểu 6 ký tự).
- Tầng Ứng dụng & Hạ tầng: `src/modules/Identity/Application/PasswordRecoveryService.php` (dòng 1–164), `src/modules/Identity/Infrastructure/SqlPasswordResetRepository.php` (dòng 1–83: khóa `FOR UPDATE`, thiếu `deleted_at IS NULL` và bỏ trống `user_id`), `src/services/MailService.php` (`send()` đồng bộ vs `queue()` vào `mail_queue`).
- Bảng dữ liệu: `users`, `password_resets`, `mail_queue`.
- Kiểm thử liên quan: `src/tests/test_qa0_concurrency_race.php` (Case 5: Password Reset Token Single-Use Race `FOR UPDATE`), `src/tests/test_auth_hardening.php`.

---

### 8.5. Quản trị tài khoản người dùng và phân quyền RBAC

**a. Mã chức năng**
- `FN-G01-05`: Quản trị tài khoản người dùng và phân quyền RBAC
  - `FN-G01-05.1`: Kiểm soát truy cập dựa trên vai trò (RBAC) và phân cấp quyền thao tác
  - `FN-G01-05.2`: Tạo, chỉnh sửa, kích hoạt/khóa, đặt lại mật khẩu và xóa mềm tài khoản người dùng
  - `FN-G01-05.3`: Bảo toàn quyền quản trị tối thiểu (chống tự khóa và chống hạ quyền quản trị viên cuối cùng)

**b. Mô tả chức năng**
Chức năng cung cấp hệ thống phân quyền RBAC trên 7 vai trò của Smart-Thesis và giao diện quản trị tập trung cho phép Quản trị viên CNTT, Quản trị viên và Giáo vụ tạo tài khoản mới, lọc và tra cứu danh sách tài khoản, cập nhật thông tin hoặc vai trò, bật/tắt trạng thái hoạt động, đặt lại mật khẩu và xóa mềm tài khoản không còn sử dụng với cơ chế ghi nhận nhật ký kiểm toán.

**c. Mục đích**
- Ngăn chặn leo thang đặc quyền (Privilege Escalation), bảo đảm giáo vụ chỉ quản lý nhóm tài khoản cơ bản, quản trị viên thông thường không can thiệp được vào tài khoản đặc quyền và không ai có thể tự xóa/tự khóa hoặc làm hệ thống mất toàn bộ quản trị viên hoạt động.
- Tập trung hóa ma trận quyền vào một điểm kiểm chứng thống nhất trên toàn bộ ứng dụng.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên CNTT (`it_admin`), Quản trị viên (`admin`), Giáo vụ (`secretary`).
- **Tác nhân phụ**: Hệ thống kiểm toán nhật ký và toàn bộ 7 vai trò người dùng chịu tác động của luật RBAC.
- **Trách nhiệm từng bên**:
  - Người quản trị thực hiện tạo mới, điều chỉnh trạng thái hoặc phân vai trò người dùng trong phạm vi được phép.
  - Hệ thống kiểm tra quyền thực thi tại máy chủ theo ma trận phân quyền, tải trạng thái thực từ cơ sở dữ liệu của người thực hiện, khóa bản ghi mục tiêu trong giao dịch, áp đặt quy tắc phân cấp và ghi nhận vết thay đổi.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập và được xác nhận quyền quản lý người dùng từ trạng thái cơ sở dữ liệu hiện hành (không chỉ tin vào phiên lưu tạm).
- Đối với thao tác sửa đổi/khóa/xóa tài khoản có sẵn: tài khoản đích phải tồn tại và không vi phạm luật bảo vệ tài khoản quản trị tối thiểu.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `ajax_action` | Chuỗi ký tự | Có (khi gọi AJAX) | Yêu cầu HTTP POST | Thuộc danh sách `add`, `toggle_active`, `reset_pass`, `delete` | Hành động quản trị tài khoản cần thực thi |
| `id` | Số nguyên hoặc mã hóa ID | Có (khi sửa/khóa/xóa) | Yêu cầu POST hoặc tham số GET đã mã hóa | Phải giải mã hoặc ép kiểu số nguyên dương hợp lệ | Định danh tài khoản mục tiêu chịu tác động |
| `username`, `full_name`, `email`, `phone`, `role` | Chuỗi ký tự | Có (khi tạo/sửa) | Biểu mẫu ngăn kéo hoặc trang sửa | `username` duy nhất; `role` nằm trong 7 vai trò hợp lệ và thỏa phân cấp quyền của tác nhân | Thông tin định danh và vai trò của tài khoản |
| `account_status`, `gpa`, `credits_accumulated`, `academic_rank`, `department` | Chuỗi / Số | Không | Biểu mẫu chỉnh sửa chi tiết tài khoản | `account_status` thuộc tập hợp hợp lệ; số không âm | Thông tin bổ sung theo vai trò sinh viên/giảng viên |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và payload POST | Bắt buộc khớp mã CSRF phiên hiện tại | Chống tấn công giả mạo thao tác quản trị |

**g. Quy trình nghiệp vụ**
1. Hệ thống định nghĩa 7 vai trò chuẩn và ánh xạ quyền chi tiết cho từng vai trò (`USER_MANAGE`, quản trị học vụ, đề tài, hội đồng, điểm, doanh nghiệp, kiểm toán, v.v.). Bộ kiểm tra phân quyền coi `admin` và `it_admin` là hai vai trò đặc quyền vượt kiểm tra vai trò hẹp ở tầng kiểm tra vai trò chung, đồng thời kiểm tra quyền chi tiết theo bảng ánh xạ.
2. Khi Quản trị viên CNTT, Quản trị viên hoặc Giáo vụ mở trang quản trị người dùng, hệ thống yêu cầu quyền quản lý người dùng và tải danh sách tài khoản theo bộ lọc vai trò, từ khóa, phân trang (kèm thống kê tổng theo vai trò).
3. Khi nhận thao tác thay đổi qua HTTP POST (tạo mới, khóa/mở khóa, đặt lại mật khẩu, xóa), máy chủ kiểm tra mã CSRF, truy vấn lại chính tài khoản người thao tác từ cơ sở dữ liệu để chắc chắn người đó đang hoạt động và có quyền thực sự.
4. Hệ thống khóa bản ghi tài khoản đích bằng khóa ghi mức hàng (`FOR UPDATE`) trong giao dịch cơ sở dữ liệu và gọi bộ chính sách quản trị người dùng để kiểm tra:
   - Chặn tự vô hiệu hóa hoặc tự xóa chính tài khoản của người đang thao tác.
   - Chặn hạ quyền, khóa hoặc xóa quản trị viên đang hoạt động cuối cùng của hệ thống.
   - Phân tầng quản trị: giáo vụ chỉ được thao tác với các vai trò sinh viên, giảng viên, doanh nghiệp; quản trị viên thông thường không được thao tác với nhóm đặc quyền cao; chỉ quản trị viên CNTT có toàn quyền quản lý tất cả vai trò.
5. Nếu hợp lệ, máy chủ cập nhật cơ sở dữ liệu, ghi nhật ký kiểm toán và trả kết quả JSON hoặc chuyển hướng về trang danh sách.
6. **Các khiếm khuyết tích hợp phát hiện trực tiếp giữa giao diện và máy chủ**:
   - Giao diện JavaScript của các nút thao tác nhanh (khóa/mở khóa, đặt lại mật khẩu, xóa) không gửi kèm `csrf_token` trong payload POST, dẫn đến bị máy chủ chặn bằng mã HTTP 403.
   - Ở thao tác đặt lại mật khẩu, JavaScript phía trình duyệt cố đọc khóa mật khẩu từ JSON trả về nhưng máy chủ chỉ trả thông báo thành công tổng quát đã gửi mật khẩu tới email mà không xuất mật khẩu qua JSON, làm giao diện hiển thị thiếu giá trị.
   - Thao tác xóa mềm ở trình xử lý AJAX chỉ cập nhật cờ `is_deleted = 1` mà bỏ qua cập nhật `deleted_at = NOW()` và `is_active = 0` (tạo trạng thái không đồng nhất hai cờ xóa mềm — split-brain).
   - Cửa sổ "Nhập từ Excel" trên giao diện chỉ là HTML tĩnh, chưa có kịch bản xử lý tệp hay endpoint máy chủ tiếp nhận.
   - Danh sách chọn vai trò trong ngăn kéo tạo mới thiếu lựa chọn `admin`, và tài khoản tạo mới qua biểu mẫu này bị gán một mật khẩu mặc định cố định (`[REDACTED]`).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Giáo vụ | Truy cập danh sách quản lý người dùng theo bộ lọc tìm kiếm và vai trò | Kiểm tra quyền quản lý người dùng từ phiên và hiển thị bảng danh sách phân trang |
| 2 | Quản trị viên / Giáo vụ | Gửi biểu mẫu tạo tài khoản mới hoặc mở trang chỉnh sửa thông tin tài khoản | Kiểm tra CSRF, kiểm tra quyền người thao tác thực tế và chính sách phân cấp vai trò |
| 3 | Hệ thống | Khóa bản ghi mục tiêu (khi sửa/khóa/xóa) và xác minh luật bảo toàn quản trị tối thiểu | Thực thi câu lệnh cập nhật/chèn vào bảng người dùng và ghi nhận nhật ký kiểm toán |
| 4 | Hệ thống | Trả kết quả JSON (hoặc flash message chuyển hướng đối với trang sửa chi tiết) | Cập nhật giao diện danh sách; riêng các nút AJAX nhanh trên trình duyệt hiện bị chặn HTTP 403 do JS thiếu `csrf_token` |

**i. Luồng thay thế**
- **A1 — Chỉnh sửa chi tiết trên trang riêng**: Quản trị viên mở trang chỉnh sửa người dùng qua định danh đã mã hóa trên URL để cập nhật email, họ tên, trạng thái học vụ (`account_status`), GPA, tín chỉ hoặc học hàm giảng viên; luồng này có khởi tạo và kiểm tra CSRF hợp lệ, nhưng không ghi nhật ký kiểm toán.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Thao tác vi phạm phân cấp đặc quyền hoặc tự khóa/xóa quản trị viên cuối cùng**: Máy chủ từ chối với mã HTTP 403 và thông báo vi phạm chính sách quản trị.
- **E2 (Có bằng chứng mã nguồn) — Lỗi đồng bộ CSRF phía trình duyệt ở các nút thao tác nhanh**: Các hàm kích hoạt khóa/mở khóa, đặt lại mật khẩu và xóa không đính kèm `csrf_token` vào dữ liệu POST, gây lỗi HTTP 403 liên tục khi bấm trên trình duyệt.
- **E3 (Có bằng chứng mã nguồn) — Đặt lại mật khẩu lệch định dạng phản hồi JSON**: Trình duyệt kỳ vọng trường mật khẩu hoặc chuỗi tách dấu hai chấm từ phản hồi nhưng máy chủ không trả mật khẩu qua JSON.
- **E4 (Có bằng chứng mã nguồn) — Xóa mềm lệch pha hai cột**: Thao tác xóa chỉ cập nhật `is_deleted = 1`, để nguyên `deleted_at = NULL` và `is_active = 1`, gây sai lệch với các truy vấn lọc theo `deleted_at IS NULL` ở nơi khác.
- **E5 (Có bằng chứng mã nguồn) — Tính năng nhập Excel chưa triển khai**: Nút mở hộp thoại nhập hàng loạt tài khoản bằng tệp Excel chỉ tồn tại phần khung giao diện HTML tĩnh, chưa có xử lý tải lên.

**k. Quy tắc nghiệp vụ**
- `BR-G01-18`: Hệ thống phân 7 vai trò (`it_admin`, `admin`, `secretary`, `dean`, `lecturer`, `student`, `enterprise`) với phân cấp quản trị chặt chẽ: giáo vụ chỉ quản lý nhóm vai trò cơ bản; quản trị viên không can thiệp tài khoản đặc quyền cao; quản trị viên CNTT quản lý toàn hệ thống.
- `BR-G01-19`: Không một tác nhân nào được phép tự vô hiệu hóa, tự hạ quyền hoặc tự xóa chính mình; hệ thống luôn phải giữ ít nhất một quản trị viên cấp cao đang hoạt động.
- `BR-G01-20` (**Không nhất quán dữ liệu**): Hai cơ chế đánh dấu xóa mềm (`is_deleted` và `deleted_at`) phải được cập nhật đồng bộ cùng lúc khi xóa tài khoản và hủy kích hoạt `is_active = 0`, nhưng trình xử lý xóa người dùng hiện chỉ ghi `is_deleted = 1`.
- `BR-G01-21`: Việc cập nhật tài khoản qua trang chỉnh sửa chi tiết bỏ sót bước ghi nhật ký kiểm toán và thiếu chính sách đặt mật khẩu ban đầu an toàn khi tạo mới (vẫn dùng mật khẩu mặc định cố định `[REDACTED]`).

**l. Dữ liệu đầu ra**
- Bản ghi người dùng được tạo mới hoặc cập nhật trong cơ sở dữ liệu.
- Bản ghi vết kiểm toán ghi nhận hành động, giá trị cũ và mới khi thao tác qua bảng quản trị chính.
- Chuỗi phản hồi JSON báo kết quả hoặc thông báo phiên khi chỉnh sửa qua trang riêng.

**m. Điều kiện sau**
- **Khi thành công**: Tài khoản được thêm/cập nhật/đổi trạng thái đúng theo phân cấp đặc quyền; bản ghi kiểm toán được lưu nếu đi qua luồng bảng quản trị chính.
- **Khi thất bại**: Giao dịch bị hoàn tác hoặc từ chối ngay từ lớp kiểm soát bảo mật; quyền quản trị cốt lõi không bị mất.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`; khóa duy nhất `username`, `google_id`; các cột `role`, `is_active`, `account_status`, `is_deleted`, `deleted_at`, `gpa`, `credits_accumulated`, `academic_rank`, `department`, `password`.
- Bảng `audit_logs`: khóa chính `id`; khóa ngoại `user_id` tham chiếu `users(id)` (`ON DELETE SET NULL`); các cột `action`, `entity_type`, `entity_id`, `old_value`, `new_value`, `ip_address`.

**o. Mối liên hệ với các chức năng khác**
- Quyết định trực tiếp danh sách tài khoản và quyền tham gia của mọi vai trò ở `FN-G01-01`, `FN-G01-06` và toàn bộ các nhóm nghiệp vụ `G02`–`G19`.
- Bổ sung hoặc chồng lấn với các màn hình quản lý danh sách theo từng đối tượng ở `FN-G02-02` (sinh viên) và `FN-G02-03` (giảng viên).

**p. Kỹ thuật triển khai**
- Áp dụng lớp chính sách thuần miền độc lập để quyết định phạm vi quản trị và lớp bảo vệ khóa bi quan mức hàng (`FOR UPDATE`) trên giao dịch cơ sở dữ liệu.
- Phân quyền dùng ma trận tĩnh ánh xạ vai trò sang danh sách quyền, áp dụng kiểm tra kép giữa phiên làm việc và truy vấn lại trạng thái tài khoản người thực thi trong cơ sở dữ liệu.
- Mã hóa tham số định danh trên URL trang sửa chi tiết để làm mờ ID tuần tự, kết hợp kiểm tra quyền mục tiêu chống leo thang quyền.

**q. Ý nghĩa thực tiễn**
- Đảm bảo an toàn cấu trúc quản trị tối thượng và bảo vệ phân quyền RBAC trên toàn hệ thống ở tầng miền và tầng dữ liệu.
- Việc khắc phục thiếu `csrf_token` trong mã JavaScript của ba nút thao tác nhanh và đồng bộ cập nhật `deleted_at` + `is_active` sẽ giúp giao diện quản trị người dùng vận hành trọn vẹn trên trình duyệt.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Lớp kiểm soát phân quyền RBAC, chính sách phân cấp quản trị, khóa bi quan `FOR UPDATE` chống xóa/hạ quyền quản trị viên cuối cùng và ghi vết kiểm toán đã triển khai vững chắc ở tầng ứng dụng/miền và có bộ kiểm thử chuyên sâu xác nhận. Tuy nhiên ở lớp giao diện quản trị vẫn tồn tại các hạn chế nghiêm trọng: (1) ba hàm JavaScript thao tác nhanh (`toggleActive`, `resetPassMail`, `deleteUser`) không gửi kèm `csrf_token` khiến thao tác trên trình duyệt gặp lỗi HTTP 403; (2) JS đọc trường mật khẩu không tồn tại trong phản hồi đặt lại mật khẩu của máy chủ; (3) lệnh xóa mềm chỉ bật `is_deleted = 1` mà bỏ qua `deleted_at` và `is_active = 0`; (4) hộp thoại nhập Excel chỉ là HTML tĩnh; (5) thiếu lựa chọn vai trò `admin` trong ngăn kéo tạo mới và gán mật khẩu mặc định cố định `[REDACTED]`; (6) trang sửa chi tiết bỏ qua ghi vết kiểm toán.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/admin/users.php` (dòng 29–35 kiểm tra `CsrfManager::validateToken`; dòng 75 xóa mềm chỉ set `is_deleted = 1`; dòng 329–358 modal Excel tĩnh; dòng 513–604 các hàm JS `toggleActive`, `resetPassMail`, `deleteUser` thiếu `csrf_token`, dòng 560–568 JS kỳ vọng `d.password`/`d.message.split(': ')[1]`), `src/admin/edit_user.php` (dòng 1–219).
- Tầng Miền, Ứng dụng & Hạ tầng: `src/modules/Identity/Domain/Role.php` (dòng 1–137), `src/modules/Identity/Application/AuthorizeAction.php` (dòng 1–67), `src/modules/Identity/Domain/UserManagementPolicy.php` (dòng 1–71), `src/modules/Identity/Infrastructure/UserManagementGuard.php` (dòng 1–80), `src/shared/Infrastructure/Security/CsrfManager.php`.
- Bảng dữ liệu: `users`, `audit_logs`.
- Kiểm thử liên quan: `src/tests/test_mc1_user_management.php`, `src/tests/test_mc1_http_authorization.php`, `src/tests/test_p1_csrf_matrix.php`, `src/tests/test_identity_module.php`.

---

### 8.6. Quản lý hồ sơ cá nhân và đổi mật khẩu

**a. Mã chức năng**
- `FN-G01-06`: Quản lý hồ sơ cá nhân và đổi mật khẩu
  - `FN-G01-06.1`: Cập nhật thông tin hồ sơ cá nhân và đổi mật khẩu cho quản trị viên, trưởng khoa, giảng viên và doanh nghiệp
  - `FN-G01-06.2`: Cập nhật thông tin liên kết hồ sơ cá nhân sinh viên, tùy chọn sẵn sàng ứng tuyển và hiện trạng kỹ năng tự khai báo

**b. Mô tả chức năng**
Chức năng cho phép người dùng thuộc từng nhóm vai trò xem và điều chỉnh thông tin cá nhân tương ứng với phạm vi được phép (họ tên, email, điện thoại, học hàm, đơn vị công tác, chuyên môn nghiên cứu đối với giảng viên; thông tin pháp nhân và giấy phép kinh doanh đối với doanh nghiệp) cũng như đổi mật khẩu đăng nhập. Riêng đối với sinh viên, theo thiết kế kiến trúc chuẩn hệ thống phải tách biệt giữa Hồ sơ cá nhân do sinh viên tự quản lý (kèm kỹ năng tự khai báo và cấu hình cho phép tìm kiếm ứng viên) với Hồ sơ học thuật điện tử chỉ đọc của nhà trường.

**c. Mục đích**
- Giữ thông tin liên hệ và năng lực chuyên môn cập nhật phục vụ phân công hướng dẫn, tìm kiếm chuyên gia và kết nối thực tập doanh nghiệp.
- Đảm bảo ranh giới bất biến giữa dữ liệu do người dùng tự khai báo với dữ liệu học thuật chính thức do nhà trường xác nhận (`INV-CORE-01`).

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên, Quản trị viên CNTT, Giáo vụ, Trưởng khoa, Giảng viên, Doanh nghiệp, Sinh viên.
- **Tác nhân phụ**: Dịch vụ lưu trữ tài liệu (lưu giấy phép doanh nghiệp), dịch vụ tạo vector ngữ nghĩa AI (lập chỉ mục chuyên môn giảng viên sau khi khử thông tin định danh cá nhân).
- **Trách nhiệm từng bên**:
  - Người dùng chỉnh sửa thông tin trong phạm vi được phép và đổi mật khẩu khi cần.
  - Hệ thống kiểm tra xác thực CSRF, lưu thay đổi vào hồ sơ tương ứng, kiểm tra chính sách AI và khử định danh trước khi tạo vector chuyên môn giảng viên, đồng thời bảo toàn tính tách biệt giữa hồ sơ cá nhân sinh viên và hồ sơ học thuật điện tử.

**e. Điều kiện trước**
- Người dùng đã đăng nhập hợp lệ vào đúng cổng vai trò tương ứng.
- Nếu giảng viên bật phân tích tạo vector chuyên môn, chính sách xử lý AI bên ngoài phải cho phép tác vụ tương ứng.
- Nếu doanh nghiệp cập nhật hồ sơ, tài khoản phải gắn với bối cảnh quyền đại diện doanh nghiệp hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `email`, `phone`, `full_name` | Chuỗi ký tự | Tùy vai trò | Biểu mẫu POST hồ sơ từng vai trò | Chuẩn hóa khoảng trắng; định dạng email hợp lệ nếu nhập | Thông tin liên lạc cá nhân của người dùng |
| `academic_rank`, `department`, `expertise` | Chuỗi ký tự | Không | Biểu mẫu hồ sơ giảng viên | Văn bản mô tả chuyên môn | Học hàm, khoa/bộ môn và định hướng chuyên môn phục vụ nhúng vector gợi ý |
| `name`, `tax_code`, `address`, `license_file` | Chuỗi / Tệp tải lên | Có (khi sửa thông tin doanh nghiệp) | Biểu mẫu hồ sơ doanh nghiệp | Tệp giấy phép hợp lệ theo dịch vụ tải tệp | Thông tin pháp nhân và giấy phép kinh doanh của doanh nghiệp |
| `new_password`, `current_password` | Chuỗi ký tự | Có (khi đổi mật khẩu) | Biểu mẫu đổi mật khẩu | Giá trị nhạy cảm (`[REDACTED]`); cổng sinh viên và quản trị bắt buộc xác minh mật khẩu hiện tại và tối thiểu 8 ký tự; cổng doanh nghiệp tối thiểu 6 ký tự; cổng trưởng khoa/giảng viên chưa kiểm tối thiểu và mật khẩu hiện tại | Mật khẩu mới và mật khẩu hiện tại (tùy cổng) |
| `optin_candidate`, `optin_b2b_candidate` | Boolean (`0`/`1`) | Không | Cổng hồ sơ sinh viên (HTTP POST) | Thuộc khóa cài đặt của chính sinh viên đang đăng nhập | Tùy chọn đồng ý xuất hiện trong danh sách tìm kiếm ứng viên |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Kiểm tra tập trung qua trình quản lý CSRF tại cổng quản trị và sinh viên; kiểm tra phiên trên các cổng còn lại | Mã bảo vệ chống giả mạo yêu cầu |

**g. Quy trình nghiệp vụ**
1. **Cổng Quản trị viên / Giáo vụ**: Cho phép cập nhật họ tên, email, điện thoại và đổi mật khẩu. Đã bổ sung kiểm tra `csrf_token` tập trung, xác minh mật khẩu hiện tại và độ dài tối thiểu 8 ký tự trước khi cập nhật; vẫn chưa tái tạo định danh phiên sau khi đổi mật khẩu.
2. **Cổng Trưởng khoa**: Kiểm tra mã CSRF chặt chẽ khi cập nhật thông tin cá nhân hoặc đổi mật khẩu, nhưng chưa yêu cầu nhập và xác minh mật khẩu hiện tại, chưa ép độ dài mật khẩu tối thiểu và chưa tái tạo định danh phiên.
3. **Cổng Giảng viên**: Kiểm tra xác thực CSRF bằng so khớp thời gian hằng, cho phép cập nhật email, điện thoại, học hàm, bộ môn và chuyên môn (`expertise`). Khi lưu chuyên môn, hệ thống kiểm tra chính sách AI bên ngoài, loại bỏ thông tin định danh cá nhân (PII) khỏi văn bản chuyên môn rồi gọi dịch vụ AI tạo vector lưu vào trường `expertise_vector`. Khi đổi mật khẩu vẫn bỏ qua xác minh mật khẩu cũ và kiểm tra độ dài.
4. **Cổng Doanh nghiệp**: Kiểm tra xác thực vai trò, xác nhận tư cách đại diện doanh nghiệp và kiểm tra CSRF, cập nhật thông tin doanh nghiệp kèm tệp giấy phép kinh doanh hoặc cập nhật mật khẩu mới (kiểm tra tối thiểu 6 ký tự, không kiểm tra mật khẩu hiện tại).
5. **Cổng Hồ sơ Cá nhân Sinh viên (đã tách biệt theo `INV-CORE-01`)**:
   - Đã loại bỏ hoàn toàn lệnh gọi sang mô hình đọc Hồ sơ học thuật điện tử (E-Profile) và khôi phục chức năng hồ sơ cá nhân tự quản lý gồm ba nhóm thao tác POST có kiểm tra CSRF tập trung: (a) cập nhật họ tên, email, điện thoại, định hướng chuyên môn và danh sách kỹ năng tự khai báo gắn nhãn `SELF_DECLARED` (chuẩn hóa thành chuỗi phân tách dấu phẩy trên hồ sơ người dùng); (b) đổi mật khẩu bắt buộc xác minh mật khẩu hiện tại và đạt tối thiểu 8 ký tự; (c) cấu hình hai cờ tự nguyện chia sẻ ứng viên (`optin_candidate`, `optin_b2b_candidate`) trong bảng cấu hình hệ thống.
   - Đồng thời trang vẫn cung cấp liên kết tường minh chuyển sang Hồ sơ học thuật điện tử chính thức khi người học cần tra cứu điểm số và chứng nhận. Hạn chế còn lại là hai bảng danh mục kỹ năng chuẩn hóa trong cơ sở dữ liệu vẫn chưa có API/giao diện gắn kết trực tiếp từ hồ sơ cá nhân.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng đã đăng nhập | Mở trang hồ sơ cá nhân thuộc cổng vai trò của mình | Nạp thông tin cá nhân/pháp nhân hiện có từ bảng tài khoản người dùng (sinh viên xem đúng hồ sơ tự khai báo và cờ Opt-in, tách biệt với E-Profile) |
| 2 | Mọi vai trò (kể cả Quản trị và Sinh viên) | Chỉnh sửa thông tin liên hệ/chuyên môn/kỹ năng tự khai báo hoặc pháp nhân rồi gửi POST | Kiểm tra CSRF bắt buộc, xác thực dữ liệu hợp lệ, cập nhật hồ sơ và tạo lại vector chuyên môn (nếu là giảng viên) |
| 3 | Quản trị viên / Sinh viên / Vai trò khác | Gửi biểu mẫu đổi mật khẩu mới | Cổng quản trị và sinh viên xác minh mật khẩu hiện tại và kiểm tối thiểu 8 ký tự trước khi băm lưu; cổng trưởng khoa/giảng viên/doanh nghiệp còn bỏ qua xác minh mật khẩu cũ |
| 4 | Sinh viên | Thay đổi tùy chọn đồng ý tham gia tuyển dụng ứng viên | Kiểm tra CSRF và cập nhật hai khóa tùy chọn cho chính tài khoản đang đăng nhập trong bảng cấu hình hệ thống |

**i. Luồng thay thế**
- **A1 — Bỏ qua tạo vector khi AI ngoại tuyến hoặc bị tắt chính sách**: Khi cập nhật hồ sơ giảng viên mà dịch vụ AI không khả dụng hoặc chính sách không cho phép, thông tin chữ vẫn được cập nhật bình thường trong bảng người dùng.

**j. Luồng ngoại lệ**
- **E1 (Đã khắc phục P0 cho Quản trị và Sinh viên; các cổng khác còn hạn chế)**: Cổng quản trị và cổng sinh viên đã áp dụng kiểm tra CSRF tập trung và bắt buộc xác minh mật khẩu hiện tại (>= 8 ký tự); khi sai CSRF trả HTTP 403, khi sai mật khẩu cũ trả thông báo lỗi và giữ nguyên mật khẩu.
- **E2 (Có bằng chứng mã nguồn — Thiếu xác minh mật khẩu hiện tại ở cổng Trưởng khoa, Giảng viên và Doanh nghiệp)**: Ba cổng này vẫn cho phép đổi mật khẩu mới mà không đối chiếu mật khẩu hiện tại đang dùng và chưa hủy/tái tạo phiên làm việc.
- **E3 (Hạn chế tồn đọng về chuẩn hóa danh mục kỹ năng)**: Bảng kỹ năng chuẩn hóa và bảng liên kết kỹ năng người dùng chưa được nối luồng ghi trực tiếp từ giao diện (hồ sơ sinh viên đang lưu dạng chuỗi văn bản phân tách dấu phẩy); ngoài ra một kho lưu trữ gợi ý AI còn truy vấn nhầm tên cột danh mục kỹ năng.

**k. Quy tắc nghiệp vụ**
- `BR-G01-22` (`INV-CORE-01`): Hồ sơ cá nhân sinh viên do sinh viên tự quản lý thông tin liên hệ và kỹ năng tự khai báo phải tách biệt rạch ròi với Hồ sơ học thuật điện tử vốn chỉ hiển thị dữ liệu chính thức đã chốt của nhà trường (đã tuân thủ sau đợt khắc phục P0).
- `BR-G01-23`: Dữ liệu chuyên môn giảng viên khi gửi sang bộ sinh vector AI bên ngoài phải đi qua bộ kiểm tra chính sách xử lý AI và dịch vụ khử PII trước khi truyền đi.
- `BR-G01-24` (**Còn hạn chế đồng bộ giữa các vai trò**): Mọi yêu cầu đổi mật khẩu trực tuyến bắt buộc phải xác thực mật khẩu hiện tại, đạt độ dài tối thiểu (>= 8 ký tự), có kiểm tra CSRF và tái tạo mã phiên; đã hoàn thiện phần kiểm tra mật khẩu cũ/độ dài/CSRF ở cổng sinh viên và quản trị viên, nhưng chưa áp dụng xác minh mật khẩu hiện tại cho Trưởng khoa, Giảng viên và Doanh nghiệp.

**l. Dữ liệu đầu ra**
- Thông tin cá nhân/pháp nhân, vector chuyên môn giảng viên hoặc băm mật khẩu mới được lưu trong cơ sở dữ liệu.
- Thông báo thành công hoặc lỗi qua flash message hoặc JSON.

**m. Điều kiện sau**
- **Khi thành công**: Hồ sơ hoặc mật khẩu được cập nhật tương ứng với cổng truy cập; riêng tùy chọn tuyển dụng sinh viên được lưu dưới dạng khóa cấu hình hệ thống.
- **Khi thất bại**: Thay đổi bị từ chối (lỗi tải tệp, lỗi CSRF ở các cổng có kiểm tra) và dữ liệu gốc được giữ nguyên.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`; các cột `email`, `phone`, `full_name`, `academic_rank`, `department`, `expertise`, `expertise_vector`, `skills`, `password`.
- Bảng `enterprises`: khóa chính `id`; các cột `name`, `tax_code`, `address`, `license_path`.
- Bảng `skills`: khóa chính `id`, khóa duy nhất `skill_name`.
- Bảng `user_skills`: khóa chính tổ hợp `(user_id, skill_id)`; khóa ngoại `user_id` -> `users(id)`, `skill_id` -> `skills(id)` (chưa có chức năng CRUD giao diện).
- Bảng `system_settings`: khóa chính `id`, khóa duy nhất `setting_key`; lưu khóa trạng thái `optin_candidate_{id}` và `optin_b2b_candidate_{id}`.

**o. Mối liên hệ với các chức năng khác**
- Hồ sơ chuyên môn giảng viên và `expertise_vector` cung cấp dữ liệu đầu vào cho nhóm gợi ý AI ở `G14`.
- Cờ tùy chọn tuyển dụng sinh viên liên kết trực tiếp với chức năng săn tìm nhân tài doanh nghiệp ở `G05`.
- Hồ sơ cá nhân sinh viên hiện đã tách biệt rạch ròi với phân hệ Hồ sơ học thuật điện tử ở `G13`.

**p. Kỹ thuật triển khai**
- Cổng giảng viên kết hợp lớp kiểm soát chính sách AI, dịch vụ khử PII trước khi tạo embedding và lưu chuỗi JSON vector vào bảng người dùng.
- Cổng doanh nghiệp sử dụng tầng phân giải ngữ cảnh quyền đại diện doanh nghiệp và dịch vụ lưu trữ tài liệu cho tệp giấy phép kinh doanh.
- Trang sinh viên sử dụng kiểm tra quyền sở hữu tài khoản phiên hiện hành và lớp quản lý CSRF tập trung, tách biệt độc lập khỏi cầu nối E-Profile.

**q. Ý nghĩa thực tiễn**
- Duy trì thông tin hồ sơ vận hành cho sinh viên, giảng viên, doanh nghiệp và cán bộ quản lý trên nhiều cổng vai trò mà vẫn giữ ranh giới dữ liệu tự khai báo `SELF_DECLARED`.
- Các hạn chế còn lại cần chuẩn hóa tiếp gồm bắt buộc xác minh mật khẩu hiện tại ở cổng Trưởng khoa/Giảng viên/Doanh nghiệp và xây dựng giao diện gán trực tiếp danh mục kỹ năng chuẩn hóa cho bảng liên kết kỹ năng người dùng.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Chức năng xem/cập nhật hồ sơ và đổi mật khẩu đã vận hành trên các cổng. Sau đợt khắc phục P0, hai khuyết điểm nghiêm trọng đã được xử lý và kiểm chứng trong container: (1) trang hồ sơ cá nhân sinh viên đã tách hoàn toàn khỏi Hồ sơ học thuật điện tử (khôi phục bất biến `INV-CORE-01`), hỗ trợ cập nhật thông tin liên hệ, định hướng, kỹ năng tự khai báo `SELF_DECLARED`, đổi mật khẩu có kiểm tra mật khẩu hiện tại (tối thiểu 8 ký tự), bảo vệ CSRF và liên kết sang trang hồ sơ học thuật điện tử; (2) cổng quản trị đã bật xác thực CSRF chuẩn và yêu cầu mật khẩu hiện tại khi đổi mật khẩu. Hạn chế còn lại: cổng trưởng khoa, giảng viên và doanh nghiệp vẫn chưa áp dụng đồng bộ xác minh mật khẩu hiện tại, và hai bảng danh mục kỹ năng chuẩn hóa trong CSDL hiện chưa có màn hình/API gán trực tiếp từ hồ sơ cá nhân.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/profile.php` (đã tách khỏi `ProfileBridge::getElectronicAcademicProfile()`, sử dụng `CsrfManager`, `password_verify`, cập nhật `users.expertise`/`users.skills` nhãn `SELF_DECLARED`, giữ thẻ `Quyền riêng tư & Tìm kiếm Ứng viên` gắn `optin_candidate_` trong `system_settings` không cột `updated_by` trên DB live), `src/admin/profile.php` (`CsrfManager::validateToken()`, kiểm tra `current_password` và xác nhận mật khẩu >= 8 ký tự), `src/dean/profile.php` (dòng 1–233), `src/lecturer/profile.php` (dòng 1–258), `src/enterprise/profile.php` (dòng 1–204), `src/api/enterprise/profile.php` (dòng 1–84).
- Dịch vụ & Chính sách liên quan: `src/modules/Identity/Presentation/IdentityBridge.php`, `src/modules/Profile/Presentation/ProfileBridge.php`, `src/modules/Intelligence/Infrastructure/Persistence/SqlRecommendationRepository.php` (dòng 50 truy vấn sai tên cột `s.name` thay vì `s.skill_name`), `src/services/DataRedactionService.php`, `src/includes/AiService.php`.
- Bảng dữ liệu: `users`, `enterprises`, `skills`, `user_skills`, `system_settings`.
- Kiểm thử liên quan: `src/tests/test_ui01_student_profile.php` (3/3 PASS), `src/tests/test_candidate_discovery_optin.php` (7/7 PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-PROFILE-01`, `P0-CSRF-01` PASS), `src/tests/test_ep02_profile_read_model.php` (PASS).

---

## Tổng kết Nhóm 01: Xác thực và Quản lý tài khoản

- **Số lượng chức năng chính**: `6` chức năng (`FN-G01-01` đến `FN-G01-06`), gồm `15` chức năng con.
- **Phân bố trạng thái triển khai**:
  - `Đã triển khai và có bằng chứng hoạt động`: `0`
  - `Đã triển khai nhưng còn hạn chế`: `5` (`FN-G01-01`, `FN-G01-03`, `FN-G01-04`, `FN-G01-05`, `FN-G01-06`)
  - `Đang triển khai hoặc chưa hoàn chỉnh`: `1` (`FN-G01-02`)
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: `0`
  - `Được đề xuất nhưng chưa triển khai`: `0`
  - `Chưa đủ bằng chứng để xác định`: `0`
- **Tổng hợp sai lệch tài liệu / thiết kế với mã nguồn thực tế**:
  1. **Xóa mềm lệch pha hai cột và bỏ sót khi đăng nhập (`FN-G01-01`, `FN-G01-03`, `FN-G01-05`)**: Hệ thống tồn tại cả hai dấu vết xóa mềm là cờ boolean và dấu thời gian xóa, nhưng trình đăng nhập/lấy phiên không lọc cả hai, Google SSO chỉ lọc cờ boolean, và thao tác xóa ở bảng quản trị người dùng chỉ bật cờ boolean mà để trống dấu thời gian xóa và giữ nguyên trạng thái kích hoạt.
  2. **Khởi tạo phiên thô trước tầng bảo mật phiên (`FN-G01-01`, `FN-G01-02`, `FN-G01-03`, `FN-G01-04`)**: Nhiều điểm vào xác thực và khôi phục mật khẩu gọi khởi tạo phiên thô ở đầu tệp trước khi lớp quản lý phiên kịp thiết lập cờ cookie an toàn.
  3. **Tự đăng ký doanh nghiệp hỏng ở runtime (`FN-G01-02`)**: Trang tự đăng ký khởi tạo lớp bảo vệ thiếu tham số bắt buộc, chèn hồ sơ doanh nghiệp thiếu mã số thuế bắt buộc, cố đồng nhất khóa chính doanh nghiệp theo mã người dùng và không tạo bản ghi tư cách thành viên đại diện.
  4. **Google SSO bỏ sót vai trò `admin` khi chuyển hướng (`FN-G01-03`)**: Dù chính sách cho phép vai trò quản trị viên, hàm điều hướng lại thiếu nhánh xử lý tương ứng khiến phiên vừa đăng nhập bị hủy ngay lập tức.
  5. **Thiếu CSRF và sai lệch giao diện ở quản trị người dùng & hồ sơ (`FN-G01-05`, `FN-G01-06`)**: Nút thao tác nhanh trên giao diện quản trị người dùng thiếu `csrf_token` trong kịch bản trình duyệt (gây HTTP 403), modal nhập Excel chỉ là HTML tĩnh, cổng hồ sơ quản trị thiếu kiểm tra CSRF trên POST, và tất cả trang đổi mật khẩu đều bỏ qua bước đối chiếu mật khẩu hiện tại.
  6. **Xung đột bất biến `INV-CORE-01` ở hồ sơ sinh viên (`FN-G01-06`)**: Trang hồ sơ cá nhân sinh viên nạp dữ liệu và gắn nhãn là Hồ sơ học thuật điện tử thay vì hồ sơ cá nhân tự quản; hệ thống bảng kỹ năng hiện chưa có bất kỳ chức năng ghi dữ liệu nào từ giao diện.
