# Nhóm 05: Quản lý Thực tập Doanh nghiệp

Tài liệu này phân tích đặc tả chức năng dựa trên khảo sát trực tiếp mã nguồn hệ thống Smart-Thesis đối với phân hệ quản lý thực tập doanh nghiệp (Business-to-Business — B2B), bao gồm các chức năng từ `FN-G05-01` đến `FN-G05-08`.

---

### 8.1. Quản trị, xác thực doanh nghiệp và gán nhân sự đại diện

**a. Mã chức năng**
`FN-G05-01` (Liên kết: `UC-ENT-01`, `UC-ENT-09`, `CAP-06`)
- **Chức năng con:** `FN-G05-01.1` (Quản lý danh mục doanh nghiệp đối tác); `FN-G05-01.2` (Xác minh tư cách pháp nhân đối tác); `FN-G05-01.3` (Gán nhân sự đại diện doanh nghiệp theo quan hệ một-một); `FN-G05-01.4` (Tự cập nhật hồ sơ doanh nghiệp và mật khẩu)

**b. Mô tả chức năng**
Chức năng này thực hiện quản trị vòng đời hồ sơ pháp lý của các doanh nghiệp đối tác trong hệ thống, bao gồm: đăng ký và cập nhật thông tin định danh doanh nghiệp (tên công ty, mã số thuế, địa chỉ trụ sở, giấy phép kinh doanh); phê duyệt hoặc thu hồi trạng thái xác minh của doanh nghiệp bởi cán bộ quản trị nhà trường; thiết lập ánh xạ nhân sự đại diện tường minh giữa tài khoản người dùng với thực thể doanh nghiệp theo quan hệ một-một; và cho phép tài khoản doanh nghiệp tự cập nhật hồ sơ năng lực cũng như mật khẩu đăng nhập.

**c. Mục đích**
Đảm bảo chỉ các doanh nghiệp hợp pháp, đã được nhà trường xác minh và gán quyền đại diện tường minh mới được phép tham gia tiếp nhận sinh viên thực tập, đăng tin tuyển dụng và xử lý dữ liệu học vụ thực tập, đồng thời cô lập hoàn toàn quyền truy cập tài nguyên theo từng doanh nghiệp.

**d. Tác nhân tham gia**
- Tác nhân chính: Quản trị viên (`admin`), Trưởng khoa (`dean`), Tài khoản doanh nghiệp (`enterprise`).
- Tác nhân phụ: Giáo vụ (`secretary`), Quản trị công nghệ thông tin (`it_admin`), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Tác nhân đã đăng nhập phiên hợp lệ và sở hữu một trong các vai trò được phân quyền (`admin`, `dean` cho tác vụ quản trị danh mục và gán đại diện; `enterprise` cho tác vụ tự quản lý hồ sơ).
- Đối với tài khoản doanh nghiệp, bắt buộc phải tồn tại bản ghi gán đại diện đang hoạt động trong bảng liên kết thành viên doanh nghiệp trước khi truy cập bất kỳ tài nguyên doanh nghiệp nào.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã doanh nghiệp | Số nguyên dương | Tùy thao tác | Tham số yêu cầu | Tồn tại trong danh mục doanh nghiệp | Định danh duy nhất hồ sơ doanh nghiệp |
| Tên doanh nghiệp | Chuỗi ký tự | Có | Biểu mẫu nhập liệu | Không rỗng, tối đa 255 ký tự | Tên pháp lý hiển thị trên hệ thống và giấy giới thiệu |
| Mã số thuế | Chuỗi ký tự | Có | Biểu mẫu nhập liệu | Chuỗi định danh thuế hợp lệ | Căn cứ xác minh tư cách pháp nhân doanh nghiệp |
| Địa chỉ trụ sở | Văn bản | Không | Biểu mẫu nhập liệu | Chuỗi văn bản tự do | Địa điểm thực tập của sinh viên |
| Tệp giấy phép kinh doanh | Tệp nhị phân | Không | Tải lên từ thiết bị | Chưa áp kiểm định kiểu tệp chặt chẽ ở cổng tự cập nhật | Minh chứng pháp lý của doanh nghiệp |
| Mã tài khoản đại diện | Số nguyên dương | Khi gán nhân sự | Danh sách tài khoản vai trò doanh nghiệp | Tồn tại người dùng hợp lệ, ánh xạ một-một | Tài khoản được ủy quyền thay mặt doanh nghiệp |
| Ghi chú xác minh / thao tác | Chuỗi ký tự | Không | Biểu mẫu quản trị | Văn bản mô tả | Lý do xác minh, thu hồi hoặc thay đổi trạng thái |
| Mật khẩu mới | Chuỗi ký tự | Khi đổi mật khẩu | Biểu mẫu bảo mật tài khoản | Tối thiểu 6 ký tự (thiếu kiểm tra mật khẩu cũ) | Cập nhật thông tin đăng nhập tài khoản doanh nghiệp |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc người dùng | Khớp mã thông báo chống giả mạo yêu cầu liên trang (CSRF) | Bảo vệ toàn bộ thao tác thay đổi trạng thái |

**g. Quy trình nghiệp vụ**
Quản trị viên hoặc Trưởng khoa quản lý danh sách doanh nghiệp đối tác tại giao diện điều hành hợp nhất; khi doanh nghiệp nộp thông tin và giấy phép kinh doanh, cán bộ nhà trường kiểm tra và kích hoạt cờ xác minh. Song song đó, cán bộ quản trị thực hiện gán tường minh tài khoản đăng nhập cho từng doanh nghiệp thông qua giao diện quản lý thành viên nhằm loại bỏ hoàn toàn cơ chế suy diễn tự động theo thư điện tử hoặc trùng mã số định danh. Về phía doanh nghiệp, sau khi được gán đại diện, tài khoản doanh nghiệp có thể tự chỉnh sửa tên, mã số thuế, địa chỉ, tải lên giấy phép kinh doanh và đổi mật khẩu.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Trưởng khoa | Mở màn hình quản trị doanh nghiệp và gửi yêu cầu tạo mới, chỉnh sửa hoặc thay đổi trạng thái xác minh | Hệ thống kiểm tra quyền truy cập và mã thông báo chống giả mạo |
| 2 | Hệ thống | Thực thi truy vấn cập nhật thông tin hoặc cờ xác minh doanh nghiệp trong cơ sở dữ liệu | Ghi nhận trạng thái xác minh mới và khởi tạo bản ghi thông báo |
| 3 | Quản trị viên / Trưởng khoa | Truy cập giao diện quản lý thành viên doanh nghiệp để gán hoặc thu hồi tài khoản đại diện | Kiểm tra tính duy nhất của ánh xạ đại diện trong giao dịch khóa hàng |
| 4 | Hệ thống | Lưu liên kết thành viên hoạt động vào cơ sở dữ liệu và ghi nhật ký kiểm toán | Phản hồi thành công và kích hoạt quyền truy cập cổng doanh nghiệp |
| 5 | Doanh nghiệp | Truy cập trang hồ sơ công ty, chỉnh sửa thông tin pháp lý và tải tệp giấy phép kinh doanh | Kiểm tra ngữ cảnh đại diện, tải tệp lên kho lưu trữ đám mây và cập nhật bản ghi doanh nghiệp |

**i. Luồng thay thế**
- Trường hợp cán bộ quản trị khóa hoặc xóa mềm doanh nghiệp: hệ thống cập nhật trạng thái doanh nghiệp sang không hoạt động thay vì xóa vật lý bản ghi.
- Trường hợp doanh nghiệp chưa cập nhật hồ sơ trong bảng doanh nghiệp nhưng đã được cấp phiên: giao diện hiển thị giá trị mặc định tạm thời cho tên và trạng thái chờ xác minh.
- Trường hợp tài khoản quản trị truy cập đường dẫn xác minh cũ tách rời: hệ thống tự động chuyển hướng về giao diện quản trị doanh nghiệp hợp nhất.

**j. Luồng ngoại lệ**
- Nếu tài khoản đăng nhập vai trò doanh nghiệp không có bản ghi liên kết hợp lệ hoặc bị gắn nhiều hơn một doanh nghiệp cùng lúc, bộ kiểm soát quyền tài nguyên doanh nghiệp từ chối truy cập ngay lập tức với lỗi không xác định được tư cách đại diện.
- Nếu gửi yêu cầu thay đổi hồ sơ sai phương thức HTTP hoặc thiếu mã thông báo chống giả mạo, hệ thống trả mã lỗi từ chối và không cập nhật cơ sở dữ liệu.
- Nếu tải lên giấy phép kinh doanh lên dịch vụ lưu trữ đám mây thất bại khi thiếu cấu hình xác thực ngoài, giao dịch trả về thông báo lỗi ngoại lệ kỹ thuật.

**k. Quy tắc nghiệp vụ**
- `BR-G05-01`: Một tài khoản người dùng đại diện doanh nghiệp chỉ được phép liên kết hoạt động với tối đa một doanh nghiệp tại một thời điểm (chặn trạng thái đại diện mơ hồ).
- `BR-G05-02`: Không tự động suy diễn quyền sở hữu doanh nghiệp dựa trên trùng mã số định danh người dùng hay trùng thư điện tử.
- `BR-G05-03`: Mọi thao tác đọc hoặc ghi trên cổng doanh nghiệp đều phải giải quyết ngữ cảnh doanh nghiệp đã được ủy quyền từ máy chủ trước khi thực thi truy vấn nghiệp vụ.
- `BR-G05-04`: Tài khoản thuộc vai trò doanh nghiệp đã xác minh mới đủ tư cách phát hành tin tuyển dụng chính thức và tiếp nhận sinh viên.

**l. Dữ liệu đầu ra**
- Danh sách doanh nghiệp đối tác kèm trạng thái xác minh, số lượng đề tài và số sinh viên thực tập.
- Trạng thái liên kết đại diện giữa tài khoản người dùng và doanh nghiệp cùng nhật ký kiểm toán tương ứng.
- Hồ sơ doanh nghiệp đã cập nhật và liên kết tải xuống giấy phép kinh doanh được mã hóa định danh tệp.

**m. Điều kiện sau**
- Thông tin doanh nghiệp và trạng thái xác minh được lưu bền vững trong bảng doanh nghiệp.
- Khi xác minh qua luồng chuẩn hóa thành viên, nhật ký kiểm toán lưu dấu vết người thực hiện và thời điểm thao tác; khi gán thành viên, bản ghi liên kết duy nhất có hiệu lực ngay lập tức cho lần kiểm tra phân quyền kế tiếp.

**n. Dữ liệu liên quan**
- Bảng `enterprises`: khóa chính `id`, lưu `name`, `tax_code`, `address`, `license_path`, `is_verified`, `status`, `verified_by`, `verified_at`, `created_at`.
- Bảng `enterprise_memberships`: khóa chính `id`, khóa ngoại `account_id` tham chiếu `users(id)` và `enterprise_id` tham chiếu `enterprises(id)`, lưu `member_role`, `status`, `assigned_by`, `assigned_at`, `revoked_at`, kèm ràng buộc duy nhất `uq_membership_account_enterprise`.
- Bảng `audit_logs`: lưu vết thao tác kiểm toán (`user_id`, `action`, `target_table`, `target_id`, `new_values`).
- Bảng `notifications`: lưu thông báo gửi tới người dùng (`user_id` tham chiếu `users(id)`).

**o. Mối liên hệ với các chức năng khác**
- Là điều kiện tiên quyết trực tiếp cho chức năng đăng và duyệt tin thực tập (`FN-G05-02`), xét duyệt hồ sơ (`FN-G05-03`), cấp giấy giới thiệu (`FN-G05-04`) và đánh giá thực tập (`FN-G05-07`).
- Sử dụng hạ tầng phân quyền dùng chung của phân hệ định danh (`Identity`) và dịch vụ lưu trữ đám mây thuộc nhóm quản lý tệp (`FN-G08-03`).

**p. Kỹ thuật triển khai**
Chức năng kết hợp hai mẫu kiến trúc song song: phần giải quyết tư cách đại diện doanh nghiệp và gán thành viên áp dụng kiến trúc mô-đun phân tầng với kho lưu trữ khóa hàng dữ liệu trong giao dịch cơ sở dữ liệu; phần giao diện quản trị danh mục và tự cập nhật hồ sơ doanh nghiệp vẫn triển khai theo mô hình kịch bản truyền thống xử lý truy vấn trực tiếp kết hợp bảo vệ phiên và mã thông báo chống giả mạo. Giao diện tự quản lý hồ sơ còn tồn tại các hạn chế như truyền tên doanh nghiệp ra dịch vụ tạo ảnh đại diện bên thứ ba, bỏ qua kiểm tra mật khẩu hiện tại khi đổi mật khẩu, thiếu kiểm định chữ ký nhị phân tệp giấy phép tải lên và trả trực tiếp thông báo lỗi ngoại lệ ra đầu ra giao diện lập trình ứng dụng; đồng thời điểm cuối đổi trạng thái xác minh truyền nhầm mã doanh nghiệp thay vì mã tài khoản thành viên vào dịch vụ gửi thông báo.

**q. Ý nghĩa thực tiễn**
Ngăn chặn lỗ hổng chiếm quyền doanh nghiệp do suy diễn định danh lỏng lẻo, chuẩn hóa nguồn dữ liệu pháp lý đối tác phục vụ quy trình thực tập chính quy tại khoa và nhà trường.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Chức năng cốt lõi gồm quản trị danh mục doanh nghiệp, xác minh đối tác, gán thành viên đại diện một-một và tự cập nhật hồ sơ đã vận hành với kiểm thử phân quyền tự động, nhưng vẫn tồn tại một số hạn chế đã xác minh trực tiếp trong mã nguồn: điểm cuối đổi trạng thái xác minh truyền mã doanh nghiệp làm mã người nhận thông báo; giao diện quản trị thiếu hộp thoại chỉnh sửa dù máy chủ có nhánh xử lý; thao tác sửa và xóa doanh nghiệp ở máy chủ ghi trực tiếp không qua nhật ký kiểm toán; tệp trang xác minh cũ chỉ giữ mã chết phía sau lệnh chuyển hướng; cổng tự cập nhật hồ sơ doanh nghiệp thiếu kiểm tra mật khẩu cũ, thiếu kiểm định kiểu tệp giấy phép tải lên, gửi tên doanh nghiệp ra dịch vụ ảnh đại diện bên ngoài và trả thông báo ngoại lệ thô.

**s. Bằng chứng mã nguồn**
- Giao diện quản trị và chuyển hướng: `src/admin/enterprises.php` (dòng 1–553), `src/admin/enterprise-memberships.php` (dòng 1–588), `src/admin/verify_enterprises.php` (dòng 5–6 chuyển hướng cứng; dòng 8–131 mã thừa cũ gọi `ui-avatars.com`), `src/dean/enterprises.php` (dòng 1–6 chuyển hướng về trang quản trị).
- Giao diện doanh nghiệp tự quản lý: `src/enterprise/profile.php` (dòng 1–204; dòng 42 gửi tên sang `ui-avatars.com`).
- Giao diện lập trình ứng dụng (API): `src/api/admin/enterprises.php` (dòng 1–111; dòng 58–63 gọi `NotificationService::send($id, ...)` với `$id` là `enterprises.id`), `src/api/admin/verify_enterprise.php` (dòng 1–40 gọi `SqlEnterpriseAuthority`), `src/api/enterprise/profile.php` (dòng 1–84; dòng 31–46 đổi mật khẩu không kiểm tra mật khẩu cũ, dòng 54–65 thiếu `UploadValidator`, dòng 83 trả `$e->getMessage()`).
- Lớp ủy quyền và hạ tầng định danh: `src/modules/Identity/Infrastructure/SqlEnterpriseAuthority.php` (dòng 1–93, các phương thức `resolve()`, `verifyEnterprise()`, `bind()`), `src/services/EnterpriseResourceAuthorization.php` (dòng 1–45), `src/modules/Identity/Domain/AuthorizedEnterpriseContext.php` (dòng 1–9).
- Kiểm thử liên quan: `src/tests/test_enterprise_authorization_integrity.php` (dòng 1–67), `src/tests/test_enterprise_routes_activation.php` (dòng 1–150).

---

### 8.2. Quản lý tin tuyển dụng và vị trí thực tập doanh nghiệp

**a. Mã chức năng**
`FN-G05-02` (Liên kết: `UC-ENT-02`, `CAP-06`)
- **Chức năng con:** `FN-G05-02.1` (Đăng và chỉnh sửa vị trí thực tập doanh nghiệp); `FN-G05-02.2` (Thay đổi trạng thái và đóng vị trí thực tập); `FN-G05-02.3` (Kiểm duyệt đề tài thực tập từ phía nhà trường)

**b. Mô tả chức năng**
Chức năng cho phép doanh nghiệp đã xác minh tạo mới, cập nhật, chuyển đổi trạng thái hiển thị hoặc xóa các vị trí thực tập riêng của doanh nghiệp, đồng thời cho phép cán bộ quản trị hoặc Trưởng khoa thẩm định, phê duyệt hoặc ẩn các vị trí thực tập này trước khi sinh viên nhìn thấy để ứng tuyển.

**c. Mục đích**
Cung cấp kênh công bố nhu cầu tiếp nhận sinh viên thực tập có kiểm soát chuyên môn từ phía nhà trường, quản lý chỉ tiêu tuyển dụng từng vị trí và làm cơ sở để sinh viên đăng ký thực tập doanh nghiệp.

**d. Tác nhân tham gia**
- Tác nhân chính: Tài khoản doanh nghiệp (`enterprise`), Quản trị viên (`admin`), Trưởng khoa (`dean`).
- Tác nhân phụ: Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Tài khoản doanh nghiệp đã đăng nhập hợp lệ và đã được gán quyền đại diện trong bảng thành viên doanh nghiệp.
- Đối với thao tác tạo vị trí thực tập mới, trạng thái tài khoản doanh nghiệp được ghi nhận xác minh trên màn hình; đối với thao tác thẩm định tin tuyển dụng, tác nhân phải có vai trò quản trị hoặc Trưởng khoa.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã vị trí thực tập | Số nguyên dương | Khi sửa, đổi trạng thái, xóa hoặc duyệt | Tham số yêu cầu | Thuộc quyền sở hữu của doanh nghiệp gửi yêu cầu | Định danh duy nhất đề tài thực tập doanh nghiệp |
| Tiêu đề vị trí | Chuỗi ký tự | Có khi tạo/sửa | Biểu mẫu nhập liệu | Không rỗng | Tên vị trí hoặc đề tài thực tập |
| Mô tả công việc và yêu cầu kỹ năng | Văn bản | Không | Biểu mẫu nhập liệu | Văn bản tự do | Yêu cầu chuyên môn cho ứng viên |
| Số lượng tuyển (chỉ tiêu) | Số nguyên dương | Có | Biểu mẫu nhập liệu | Giá trị từ 1 đến 20 | Số lượng sinh viên tối đa doanh nghiệp tiếp nhận |
| Chuyên ngành mục tiêu | Chuỗi ký tự | Không | Danh sách chọn | Mặc định chuyên ngành chung nếu bỏ trống | Nhóm ngành đào tạo phù hợp |
| Trạng thái đề tài | Chuỗi liệt kê | Khi chuyển trạng thái | Tương tác giao diện | Lược đồ cho phép chờ duyệt, hoạt động hoặc đóng | Điều khiển khả năng hiển thị ứng tuyển |
| Quyết định kiểm duyệt | Chuỗi liệt kê | Khi khoa thẩm định | Giao diện lập trình kiểm duyệt | Phê duyệt hoặc từ chối (giao diện điều khiển quản trị) | Xác nhận tin tuyển dụng hợp lệ |
| Mã băm cam kết phía trình duyệt | Chuỗi ký tự | Không | Sinh tự động trên trình duyệt | Giá trị mã hóa cơ sở 64 giả lập trên máy khách | Trường tham số hình thức không mang giá trị mật mã |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã thông báo bảo vệ phiên | Bảo vệ mọi thao tác ghi |

**g. Quy trình nghiệp vụ**
Doanh nghiệp mở cổng quản lý đề tài thực tập, kiểm tra hạn nộp đề xuất từ cài đặt hệ thống và điền biểu mẫu tạo mới hoặc chỉnh sửa vị trí thực tập. Khi gửi biểu mẫu, dữ liệu được gửi kèm mã thông báo chống giả mạo tới giao diện lập trình xử lý; nếu hợp lệ, bản ghi được lưu với trạng thái khởi tạo chờ duyệt. Doanh nghiệp có thể chỉnh sửa đề tài, chuyển trạng thái đóng hoặc mở (nhưng giao diện còn tùy chọn trạng thái ẩn không có trong định nghĩa bảng), hoặc xóa vị trí nếu chưa phát sinh đơn ứng tuyển đang hiệu lực. Cán bộ khoa có thẩm quyền gọi giao diện kiểm duyệt để chuyển vị trí sang trạng thái hoạt động hoặc từ chối.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Doanh nghiệp | Mở màn hình quản lý vị trí thực tập và nhập thông tin tiêu đề, mô tả, chuyên ngành, số lượng | Kiểm tra ngữ cảnh doanh nghiệp, hiển thị danh sách đề tài hiện có và trạng thái hạn nộp trên giao diện |
| 2 | Doanh nghiệp | Nhấn lưu vị trí thực tập mới hoặc chỉnh sửa | Trình duyệt gắn mã băm giả lập phía khách và gửi yêu cầu chứa mã thông báo chống giả mạo |
| 3 | Hệ thống | Xác thực vai trò, mã thông báo bảo vệ và ràng buộc chỉ tiêu tuyển | Kiểm tra số lượng từ 1 đến 20, thêm hoặc cập nhật bản ghi đề tài gắn với mã doanh nghiệp |
| 4 | Hệ thống | Hoàn tất lưu dữ liệu vào cơ sở dữ liệu | Trả phản hồi thành công dạng đối tượng dữ liệu cấu trúc |
| 5 | Quản trị viên / Trưởng khoa | Thực hiện thao tác kiểm duyệt tin thực tập của doanh nghiệp | Cập nhật trạng thái phê duyệt đề tài và gửi thông báo tới doanh nghiệp |

**i. Luồng thay thế**
- Doanh nghiệp chuyển đổi trạng thái vị trí thực tập giữa hoạt động và đóng hoặc ẩn thông qua thao tác cập nhật nhanh.
- Doanh nghiệp xóa vị trí thực tập: máy chủ kiểm tra nếu còn hồ sơ ứng tuyển chưa ở trạng thái từ chối thì từ chối xóa; ngược lại xóa bản ghi khỏi cơ sở dữ liệu.

**j. Luồng ngoại lệ**
- Nếu chỉ tiêu tuyển nhỏ hơn 1 hoặc lớn hơn 20, máy chủ từ chối với thông báo lỗi quy tắc chỉ tiêu.
- Nếu doanh nghiệp cố tình sửa, chuyển trạng thái hoặc xóa vị trí không thuộc doanh nghiệp mình, truy vấn kiểm tra đồng thời mã vị trí và mã doanh nghiệp trả về lỗi không tìm thấy hoặc không có quyền.
- Nếu phát sinh ngoại lệ ở bước lưu dữ liệu trên giao diện lập trình quản lý vị trí, điểm cuối ghi nhật ký nhưng vẫn trả mã trạng thái HTTP 200 kèm thông điệp lỗi.

**k. Quy tắc nghiệp vụ**
- `BR-G05-05`: Mỗi vị trí thực tập của doanh nghiệp có số lượng tiếp nhận tối đa không vượt quá 20 sinh viên.
- `BR-G05-06`: Không cho phép xóa vị trí thực tập khi đang có đơn ứng tuyển chưa bị từ chối gắn với vị trí đó.
- `BR-G05-07`: Doanh nghiệp chỉ được phép thao tác trên các đề tài thuộc chính mã doanh nghiệp đã được ủy quyền.
- `BR-G05-08` (**Thiếu chốt máy chủ**): Thời hạn đề xuất vị trí B2B được cấu hình bằng tham số hệ thống, tuy nhiên hiện tại mới hiển thị khóa giao diện chứ chưa được áp đặt lại ở tầng giao diện lập trình máy chủ.

**l. Dữ liệu đầu ra**
- Danh sách vị trí thực tập kèm số đơn ứng tuyển đã duyệt, số đang chờ và trạng thái kiểm duyệt.
- Phản hồi JSON xác nhận thao tác tạo, sửa, đổi trạng thái, xóa hoặc kiểm duyệt.

**m. Điều kiện sau**
- Bản ghi vị trí thực tập được lưu hoặc cập nhật trạng thái trong bảng đề tài doanh nghiệp; khi quản trị viên kiểm duyệt, trạng thái được cập nhật và kích hoạt ghi nhận thông báo.

**n. Dữ liệu liên quan**
- Bảng `enterprise_topics`: khóa chính `id`, khóa ngoại `enterprise_id` tham chiếu `enterprises(id)`, gồm `title`, `description`, `target_major`, `max_slots`, `skills_vector`, `status` (kiểu liệt kê `pending`, `active`, `closed`), `created_at`.
- Bảng `enterprise_internships`: khóa ngoại `topic_id` tham chiếu `enterprise_topics(id)` được kiểm đếm khi xóa vị trí.
- Bảng `system_settings`: lưu khóa thiết lập thời hạn đề xuất B2B.
- Bảng `notifications`: nhận bản ghi thông báo khi kiểm duyệt đề tài.

**o. Mối liên hệ với các chức năng khác**
- Tạo nguồn cung vị trí thực tập cho chức năng ứng tuyển (`FN-G05-03`) và nguồn dữ liệu đối sánh ứng viên cho trợ lý tuyển dụng thông minh (`FN-G05-08`).
- Phụ thuộc kết quả gán quyền đại diện doanh nghiệp tại `FN-G05-01`.

**p. Kỹ thuật triển khai**
Giao diện và điểm cuối quản lý vị trí thực tập sử dụng mô hình truy vấn trực tiếp qua kết nối cơ sở dữ liệu dùng chung, tích hợp kiểm tra quyền đại diện doanh nghiệp và mã thông báo chống giả mạo. Tồn tại sự phân mảnh mã nguồn giữa điểm cuối giao diện lập trình thực tế đang chạy (không tạo vector kỹ năng cho vị trí mới) với bộ điều khiển cũ chưa được nối tuyến đường (có sinh vector kỹ năng giả lập dạng từ điển không tương thích chiều 768 của mô hình nhúng). Đồng thời phát hiện sai lệch giữa giao diện và lược đồ cơ sở dữ liệu: giao diện cho phép chọn trạng thái ẩn và bộ điều khiển cũ ghi trạng thái từ chối dù kiểu liệt kê trong cơ sở dữ liệu không hỗ trợ hai giá trị này; thời hạn đề xuất chỉ kiểm tra ở lớp trình bày; hàm tạo mã băm cam kết trên trình duyệt chỉ là chuỗi mã hóa Base64 giả; và điểm cuối kiểm duyệt phía quản trị truyền nhầm mã doanh nghiệp làm mã người nhận thông báo.

**q. Ý nghĩa thực tiễn**
Cho phép doanh nghiệp chủ động khai báo và điều tiết chỉ tiêu tuyển dụng thực tập trên một cổng tập trung, làm đầu vào cho quy trình ghép nối sinh viên với doanh nghiệp.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Các thao tác thêm, sửa, xóa và đổi trạng thái vị trí thực tập của doanh nghiệp hoạt động đầy đủ với kiểm tra quyền sở hữu doanh nghiệp và mã thông báo chống giả mạo, nhưng tồn tại các hạn chế kỹ thuật nghiêm trọng: tùy chọn trạng thái ẩn trên giao diện và trạng thái từ chối ở bộ điều khiển cũ không nằm trong kiểu liệt kê của cơ sở dữ liệu; hạn nộp đề xuất chỉ khóa ở giao diện chứ không chặn ở điểm cuối máy chủ; hàm băm cam kết trên trình duyệt là giả lập; điểm cuối thực tế bỏ qua bước khởi tạo vector kỹ năng cho tìm kiếm ứng viên; điểm cuối kiểm duyệt của quản trị truyền nhầm mã doanh nghiệp làm mã người nhận thông báo; và điểm cuối vẫn trả HTTP 200 khi xảy ra ngoại lệ.

**s. Bằng chứng mã nguồn**
- Giao diện doanh nghiệp: `src/enterprise/topics.php` (dòng 1–296; dòng 43 kiểm tra hạn nộp chỉ ở giao diện, dòng 163 tùy chọn `status = 'hidden'`, dòng 231–234 tạo chuỗi giả `SHA256-` bằng `btoa()`).
- Giao diện lập trình ứng dụng đang hoạt động: `src/api/enterprise/topics.php` (dòng 1–103; không kiểm tra `deadline_b2b_proposal`, không sinh `skills_vector`, dòng 102 trả HTTP 200 khi lỗi).
- Giao diện lập trình kiểm duyệt phía quản trị: `src/api/admin/audit_topic.php` (dòng 1–50; dòng 39, 41 truyền `$topic['enterprise_id']` làm `user_id` cho `NotificationService::send()`).
- Bộ điều khiển kế thừa / không dùng ở luồng chính: `src/controllers/EnterpriseTopicController.php` (dòng 1–337; dòng 333 gán `$topicStatus = 'rejected'` sai enum).
- Lược đồ dữ liệu đối chiếu: `database/schema_canon_v3.sql` (dòng 493–509, `enterprise_topics.status` là `enum('pending','active','closed')`).

---

### 8.3. Sinh viên ứng tuyển thực tập và doanh nghiệp xét duyệt hồ sơ

**a. Mã chức năng**
`FN-G05-03` (Liên kết: `UC-ENT-03`, `CAP-06`)
- **Chức năng con:** `FN-G05-03.1` (Sinh viên ứng tuyển vị trí thực tập B2B); `FN-G05-03.2` (Doanh nghiệp duyệt hoặc từ chối hồ sơ ứng tuyển); `FN-G05-03.3` (Xác nhận học vụ hai pha)

**b. Mô tả chức năng**
Chức năng phục vụ quy trình hai giai đoạn: sinh viên chọn vị trí thực tập doanh nghiệp đang hoạt động để nộp đơn ứng tuyển trực tuyến; doanh nghiệp tiếp nhận danh sách ứng viên, xem thông tin hồ sơ sinh viên và đưa ra quyết định chấp nhận hoặc từ chối đề xuất tiếp nhận; sau cùng giảng viên hướng dẫn hoặc cố vấn học vụ xác nhận để chính thức kích hoạt kỳ thực tập.

**c. Mục đích**
Thiết lập quy trình tuyển chọn thực tập minh bạch có sự phối hợp giữa sinh viên, doanh nghiệp và nhà trường, bảo vệ tính toàn vẹn chỉ tiêu tuyển dụng và ngăn chặn tình trạng một sinh viên đăng ký trùng lặp nhiều doanh nghiệp.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`), Tài khoản doanh nghiệp (`enterprise`).
- Tác nhân phụ: Giảng viên hướng dẫn (`lecturer`), Trưởng khoa (`dean`), Quản trị viên (`admin`), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Sinh viên phải ở trạng thái hoạt động, chưa có bản ghi thực tập doanh nghiệp đang chờ, đã duyệt hoặc đang diễn ra.
- Vị trí thực tập mục tiêu phải đang hoạt động và thuộc doanh nghiệp đã được xác minh và gán đại diện hợp lệ.
- Doanh nghiệp xét duyệt phải vượt qua kiểm tra ngữ cảnh đại diện hợp lệ.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã vị trí thực tập | Số nguyên dương | Khi ứng tuyển | Yêu cầu từ cổng sinh viên | Thuộc doanh nghiệp đã xác minh, trạng thái hoạt động | Đề tài mà sinh viên nộp đơn |
| Mã đơn thực tập doanh nghiệp | Số nguyên dương | Khi xét duyệt | Giao diện danh sách ứng viên | Thuộc về doanh nghiệp đang thao tác | Hồ sơ ứng tuyển đang xử lý |
| Hành động xét duyệt | Chuỗi liệt kê | Khi xét duyệt | Nút chọn trên giao diện doanh nghiệp | Chấp nhận hoặc từ chối | Quyết định sơ bộ của doanh nghiệp |
| Ghi chú doanh nghiệp | Văn bản | Không | Biểu mẫu xét duyệt | Chuỗi văn bản tự do | Nhận xét hoặc hướng dẫn cho sinh viên |
| Trạng thái lọc danh sách | Chuỗi liệt kê | Không | Tham số truy vấn giao diện | Tất cả, chờ duyệt, đã duyệt, từ chối | Lọc danh sách ứng tuyển trên giao diện |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã thông báo bảo vệ phiên | Chống giả mạo yêu cầu ứng tuyển và xét duyệt |

**g. Quy trình nghiệp vụ**
Sinh viên gửi yêu cầu ứng tuyển vào một vị trí thực tập doanh nghiệp đang mở. Hệ thống mở giao dịch cơ sở dữ liệu khóa hàng đề tài và người dùng để xác minh sinh viên chưa đăng ký nơi khác và đề tài còn chỉ tiêu, sau đó tạo hồ sơ thực tập doanh nghiệp với trạng thái chờ xử lý và trạng thái phía doanh nghiệp chờ duyệt. Trên cổng doanh nghiệp, cán bộ nhân sự xem danh sách hồ sơ, thực hiện phê duyệt hoặc từ chối. Khi doanh nghiệp chấp nhận, trạng thái phía doanh nghiệp chuyển sang đã duyệt nhưng trạng thái học vụ chung vẫn giữ ở mức chờ xác nhận cho tới khi giảng viên hướng dẫn hoặc cố vấn học vụ phê duyệt tiếp theo trong luồng đăng ký học thuật; nếu doanh nghiệp từ chối, cả trạng thái doanh nghiệp và trạng thái chung đều chuyển sang từ chối để giải phóng cơ hội ứng tuyển cho sinh viên.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Chọn vị trí thực tập doanh nghiệp đang mở và gửi yêu cầu ứng tuyển | Kiểm tra vai trò sinh viên và mã thông báo chống giả mạo |
| 2 | Hệ thống | Thực thi khóa giao dịch trên đề tài, doanh nghiệp và danh sách hồ sơ của sinh viên | Kiểm tra còn chỉ tiêu, không trùng ứng tuyển và chèn bản ghi ứng tuyển mới |
| 3 | Doanh nghiệp | Mở giao diện quản lý đơn ứng tuyển để xem danh sách ứng viên và nhấn chấp nhận hoặc từ chối | Tải ngữ cảnh doanh nghiệp hợp lệ và hiển thị danh sách ứng viên (hiện đang lộ điểm trung bình tích lũy) |
| 4 | Doanh nghiệp | Gửi quyết định xét duyệt kèm mã thông báo bảo vệ phiên | Gọi luồng xử lý ứng tuyển doanh nghiệp cập nhật trạng thái xét duyệt của doanh nghiệp trong giao dịch |
| 5 | Hệ thống | Lưu quyết định phía doanh nghiệp, giữ chờ xác nhận học vụ nếu duyệt hoặc mở khóa cho sinh viên nếu từ chối | Cập nhật giao diện danh sách và gửi thông báo tới các bên liên quan |

**i. Luồng thay thế**
- Sinh viên xem danh sách các lời mời hoặc đề nghị thực tập từ doanh nghiệp thông qua phương thức truy xuất danh sách đề nghị của luồng nghiệp vụ thực tập doanh nghiệp.
- Khi doanh nghiệp gửi yêu cầu qua giao diện lập trình ứng dụng xét duyệt cũ đã ngừng phục vụ, hệ thống từ chối ngay với mã lỗi không tìm thấy tài nguyên.

**j. Luồng ngoại lệ**
- Nếu vị trí thực tập đã đủ chỉ tiêu, chưa mở hoặc thuộc doanh nghiệp chưa xác minh, giao dịch ứng tuyển bị hủy bỏ và trả mã lỗi tương ứng.
- Nếu sinh viên đã có hồ sơ thực tập đang chờ hoặc đang thực tập tại doanh nghiệp khác, hệ thống từ chối tạo đơn mới.
- Nếu doanh nghiệp cố tình xét duyệt đơn của doanh nghiệp khác, kiểm tra quyền sở hữu trong giao dịch từ chối cập nhật.

**k. Quy tắc nghiệp vụ**
- `BR-G05-09`: Một sinh viên không thể có nhiều hồ sơ thực tập doanh nghiệp đồng thời đang ở trạng thái chờ, đã duyệt hoặc đang diễn ra.
- `BR-G05-10`: Tổng số hồ sơ đã duyệt hoặc đang thực tập của một vị trí không được vượt quá chỉ tiêu tối đa của vị trí đó (kiểm tra dưới khóa hàng giao dịch).
- `BR-G05-11`: Phê duyệt của doanh nghiệp mới là điều kiện cần phía đối tác, chưa tự động chuyển kỳ thực tập sang trạng thái chính thức nếu chưa có xác nhận học vụ theo phân quyền vai trò.
- `BR-G05-12` (**Đang bị vi phạm**): Tuyệt đối không được rò rỉ dữ liệu điểm trung bình tích lũy nội bộ của sinh viên ra cho tài khoản doanh nghiệp bên ngoài (quy tắc đang bị vi phạm trong giao diện xét duyệt hiện hành).

**l. Dữ liệu đầu ra**
- Bản ghi ứng tuyển và thực tập doanh nghiệp phản ánh đúng trạng thái xét duyệt hai chiều (phía doanh nghiệp và học vụ).
- Danh sách ứng viên hiển thị theo từng bộ lọc trên cổng doanh nghiệp cùng phản hồi xác nhận kết quả xét duyệt.

**m. Điều kiện sau**
- Trạng thái quyết định phía doanh nghiệp được cập nhật trong bảng thực tập doanh nghiệp; nếu từ chối, sinh viên có thể tiếp tục ứng tuyển vị trí khác; nếu chấp nhận, hồ sơ sẵn sàng cho bước xác nhận học vụ hoặc cấp giấy giới thiệu thực tập.

**n. Dữ liệu liên quan**
- Bảng `enterprise_internships`: khóa chính `id`, các khóa ngoại `student_id`, `enterprise_id`, `topic_id`, `lecturer_id`, `registration_id`; cột `enterprise_status` (`pending`, `approved`, `rejected`), `status` (`ongoing`, `completed`, `revoked`, `suspended`, `approved`), `applied_at`.
- Bảng `enterprise_topics`: kiểm tra chỉ tiêu `max_slots` và trạng thái `active`.
- Bảng `enterprises`: kiểm tra trạng thái xác minh `is_verified` và `status`.
- Bảng `users`: lưu thông tin sinh viên ứng tuyển, trong đó có cột nhạy cảm `gpa` đang bị truy vấn và hiển thị sang giao diện doanh nghiệp.

**o. Mối liên hệ với các chức năng khác**
- Nhận vị trí thực tập từ chức năng quản lý đề tài doanh nghiệp (`FN-G05-02`).
- Là tiền điều kiện để sinh viên đề nghị cấp giấy giới thiệu thực tập (`FN-G05-04`), tiếp nhận trực tiếp tại doanh nghiệp (`FN-G05-05`) và theo dõi nhật ký tuần (`FN-G07-01`).

**p. Kỹ thuật triển khai**
Luồng xử lý nghiệp vụ cốt lõi đã được chuyển sang lớp hạ tầng điều phối quy trình thực tập doanh nghiệp dùng giao dịch cơ sở dữ liệu với khóa đọc cập nhật nhằm chống tranh chấp chỉ tiêu đồng thời; các điểm cuối và dịch vụ kế thừa trùng lặp trước đây đã được đóng cứng. Tuy nhiên, giao diện quản lý đơn ứng tuyển phía doanh nghiệp vẫn truy vấn SQL trực tiếp và còn ba khiếm khuyết nghiêm trọng về quyền riêng tư và kiến trúc: truy vấn và hiển thị trực tiếp điểm trung bình tích lũy của sinh viên cho tài khoản doanh nghiệp; gửi họ tên sinh viên sang dịch vụ tạo ảnh đại diện bên thứ ba; và giữ mã nguồn bộ điều khiển kế thừa chưa được loại bỏ khỏi cây mã nguồn.

**q. Ý nghĩa thực tiễn**
Số hóa toàn bộ quy trình tuyển dụng thực tập giữa sinh viên và doanh nghiệp đối tác, giúp khoa kiểm soát được tỷ lệ tiếp nhận thực tế và tránh xung đột chỉ tiêu.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Luồng nghiệp vụ ứng tuyển và xét duyệt hai pha qua lớp điều phối quy trình thực tập doanh nghiệp đã vận hành an toàn giao dịch và được bao phủ bởi kiểm thử luồng thực tập tự động, nhưng giao diện xét duyệt của doanh nghiệp hiện tại còn vi phạm nghiêm trọng nguyên tắc bảo mật dữ liệu khi hiển thị điểm trung bình tích lũy của sinh viên cho tài khoản ngoài trường và truyền tên sinh viên ra dịch vụ tạo ảnh đại diện bên thứ ba.

**s. Bằng chứng mã nguồn**
- Điểm cuối sinh viên ứng tuyển: `src/api/student/apply_b2b.php` (dòng 1–30).
- Giao diện doanh nghiệp xét duyệt đơn: `src/enterprise/applications.php` (dòng 1–408; dòng 29 gọi `SqlEnterpriseInternshipWorkflow::decide()`; dòng 60 `SELECT u.gpa as student_gpa`; dòng 142, 267, 354 hiển thị GPA sang tài khoản doanh nghiệp; dòng 137, 356 gửi tên sinh viên sang `https://ui-avatars.com/api/`).
- Hạ tầng điều phối quy trình thực tập doanh nghiệp: `src/modules/Registration/Infrastructure/SqlEnterpriseInternshipWorkflow.php` (dòng 1–150, các phương thức `apply()`, `decide()`, `confirm()`, `offers()`).
- Điểm cuối và dịch vụ cũ đã ngừng sử dụng: `src/api/b2b/approve_internship.php` (dòng 2–5 fail-closed trả 404 với HTTP), `src/services/B2BPortalService.php` (dòng 1–20 ném `LogicException`), `src/controllers/EnterpriseController.php` (dòng 1–159).
- Kiểm thử liên quan: `src/tests/test_b2b_portal.php` (dòng 1–36), `src/tests/test_internship_full_flow.php` (dòng 1–97), `src/tests/test_qa0_internship_e2e.php` (dòng 1–150).

---

### 8.4. Quản lý, cấp phát và xác minh giấy giới thiệu thực tập

**a. Mã chức năng**
`FN-G05-04` (Liên kết: `UC-REG-08`, `UC-OPS-09`, `CAP-06`)
- **Chức năng con:** `FN-G05-04.1` (Yêu cầu, hủy và báo mất giấy giới thiệu thực tập); `FN-G05-04.2` (Phê duyệt và cấp số hiệu giấy giới thiệu); `FN-G05-04.3` (Tạo bản in PDF kèm mã QR ngoại tuyến); `FN-G05-04.4` (Xác minh công khai hiệu lực giấy giới thiệu theo mã băm)

**b. Mô tả chức năng**
Chức năng quản lý trọn vòng đời giấy giới thiệu thực tập chính thức của sinh viên: sinh viên gửi yêu cầu cấp mới trong thời hạn đợt thực tập, báo mất hoặc hủy giấy khi chưa hoàn tất; cán bộ quản trị hoặc Giáo vụ phê duyệt cấp số hiệu văn bản, sinh tệp tài liệu PDF kèm mã QR xác minh và mã kiểm tra băm có muối; doanh nghiệp xem hoặc in giấy giới thiệu tiếp nhận; và công chúng hoặc đơn vị tiếp nhận quét mã hoặc tra cứu mã văn bản trên cổng xác minh công khai không chứa dữ liệu cá nhân nhạy cảm.

**c. Mục đích**
Cung cấp giấy giới thiệu điện tử có tính xác thực chống làm giả để sinh viên nộp cho đơn vị thực tập, kiểm soát số lượng và thời hạn cấp phát theo từng đợt học vụ, đồng thời hỗ trợ kiểm tra tính hợp lệ công khai nhanh chóng.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`), Quản trị viên (`admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`).
- Tác nhân phụ: Tài khoản doanh nghiệp (`enterprise`), Người tra cứu công khai (`public`).

**e. Điều kiện trước**
- Sinh viên có tên doanh nghiệp đích và địa chỉ (hoặc chọn từ doanh nghiệp đối tác đã liên kết) và nằm trong khung thời hạn cấp giấy giới thiệu của đợt đăng ký đang mở hoặc được phép.
- Cán bộ cấp phát có vai trò phù hợp trong hệ thống; người tra cứu công khai chỉ cần sở hữu mã tra cứu văn bản hoặc đường dẫn mã băm hợp lệ.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Tên đơn vị tiếp nhận | Chuỗi ký tự | Khi xin cấp giấy | Biểu mẫu sinh viên | Không rỗng | Tên doanh nghiệp ghi trên giấy giới thiệu |
| Địa chỉ doanh nghiệp | Văn bản | Không | Biểu mẫu sinh viên | Văn bản tự do | Địa chỉ cơ quan tiếp nhận |
| Mã doanh nghiệp đối tác | Số nguyên dương | Không | Danh sách chọn doanh nghiệp | Tồn tại trong bảng doanh nghiệp nếu chọn B2B | Liên kết tùy chọn tới hồ sơ doanh nghiệp |
| Mã giấy giới thiệu | Số nguyên dương | Khi duyệt, hủy, báo mất, tải hoặc in | Tham số yêu cầu | Lỗ hổng hiện tại không kiểm tra khớp chủ sở hữu sinh viên khi hủy/báo mất | Định danh đơn xin cấp giấy giới thiệu |
| Hành động xử lý | Chuỗi liệt kê | Khi gửi biểu mẫu | Yêu cầu gửi từ giao diện | Xin cấp, báo mất, hủy đơn, phê duyệt, từ chối | Điều hướng trạng thái giấy giới thiệu |
| Lý do hoặc mã văn bản | Chuỗi ký tự | Khi từ chối / cấp phát | Biểu mẫu quản trị hoặc tự động sinh | Chuỗi duy nhất theo định dạng số hiệu hành chính | Số hiệu giấy giới thiệu hoặc lý do từ chối |
| Mã tra cứu công khai / tham chiếu băm | Chuỗi ký tự | Khi xác minh công khai | Đường dẫn QR hoặc biểu mẫu tra cứu | Khớp bảng băm có muối SHA-256 hoặc mã số văn bản | Căn cứ trả kết quả xác minh công khai |

**g. Quy trình nghiệp vụ**
Sinh viên truy cập cổng giấy giới thiệu để gửi đơn đề nghị cấp giấy giới thiệu mới. Hệ thống áp đặt chính sách kiểm tra thời hạn đợt thực tập trước khi tạo bản ghi trạng thái chờ duyệt. Cán bộ quản trị hoặc Giáo vụ mở danh sách quản lý đơn để kiểm tra chi tiết từng hồ sơ, phê duyệt cấp số văn bản (hoặc từ chối kèm lý do). Sau khi được cấp, hệ thống cho phép sinh viên hoặc doanh nghiệp tải tệp PDF giấy giới thiệu được tạo tự động kèm mã QR tích hợp liên kết tới cổng xác minh công khai. Tại cổng công khai, bất kỳ người kiểm tra nào quét mã QR đều xem được trạng thái hiệu lực của giấy giới thiệu dựa trên giá trị băm xác thực mà không cần đăng nhập và không làm lộ thông tin nhận dạng cá nhân nhạy cảm.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Điền thông tin doanh nghiệp và gửi yêu cầu cấp giấy giới thiệu | Kiểm tra vai trò, mã bảo vệ phiên và quy tắc thời hạn đợt đăng ký |
| 2 | Hệ thống | Lưu yêu cầu vào bảng giấy giới thiệu với trạng thái chờ cấp | Hiển thị trạng thái đang chờ trên trang quản lý của sinh viên |
| 3 | Quản trị viên / Giáo vụ | Xem chi tiết yêu cầu trên giao diện quản trị và bấm phê duyệt cấp phát | Sinh số hiệu văn bản và mã token QR duy nhất, cập nhật trạng thái đã phát hành |
| 4 | Sinh viên / Doanh nghiệp | Gửi yêu cầu tải xuống hoặc in giấy giới thiệu đã cấp | Sinh tệp PDF động kèm mã QR nội bộ hoặc trang in định dạng hành chính |
| 5 | Người tra cứu công khai | Quét mã QR hoặc truy cập trang xác minh kèm mã băm tham chiếu | Đối chiếu băm SHA-256 có muối và hiển thị trạng thái hợp lệ (không lưu hay xác nhận chuỗi khối) |

**i. Luồng thay thế**
- Sinh viên thực hiện thao tác báo mất hoặc hủy yêu cầu cấp giấy giới thiệu từ giao diện cá nhân để chuyển trạng thái văn bản tương ứng.
- Doanh nghiệp liên kết thực tập xem và in bản giấy giới thiệu trực tiếp từ cổng doanh nghiệp sau khi xác thực ngữ cảnh đại diện.
- Khi có yêu cầu tải xuống chi tiết hoặc tải tệp giấy giới thiệu, điểm cuối chuyên biệt trả JSON chi tiết hoặc luồng tệp PDF.

**j. Luồng ngoại lệ**
- Lỗ hổng bảo mật nghiêm trọng đã xác minh: khi sinh viên gửi yêu cầu hủy hoặc báo mất kèm mã định danh giấy giới thiệu bất kỳ, cả trình điều khiển giao diện lẫn ca sử dụng nghiệp vụ và kho dữ liệu đều không kiểm tra điều kiện mã sinh viên sở hữu, cho phép một sinh viên hủy hoặc báo mất giấy giới thiệu của sinh viên khác (lỗi IDOR ngang).
- Nếu yêu cầu xin cấp giấy vượt ngoài thời hạn cấu hình của đợt đăng ký hoặc sinh viên đã có giấy hợp lệ chưa hủy, chính sách nghiệp vụ từ chối cấp mới.
- Nếu mã tra cứu công khai không khớp với bất kỳ bản ghi hợp lệ nào, cổng xác minh trả thông báo không hợp lệ hoặc không tìm thấy dưới chính sách bảo mật nội dung nghiêm ngặt.

**k. Quy tắc nghiệp vụ**
- `BR-G05-13`: Phải tuân thủ giới hạn thời gian đợt cấp giấy giới thiệu do nhà trường thiết lập theo chính sách kỳ hạn văn bản.
- `BR-G05-14`: Cổng xác minh công khai tuyệt đối không trả về dữ liệu cá nhân thô và phải tuyên bố trung thực không sử dụng xác thực chuỗi khối cho giấy giới thiệu.
- `BR-G05-15`: Mã QR nhúng trong tài liệu PDF phải được tạo hoàn toàn ngoại tuyến tại máy chủ, tuyệt đối không gửi nội dung hoặc liên kết sang dịch vụ tạo ảnh QR bên ngoài.
- `BR-G05-16` (**Thiếu kiểm tra sở hữu**): Mọi thao tác chuyển trạng thái (hủy, báo mất) bắt buộc phải xác minh quyền sở hữu chính chủ của sinh viên đối với bản ghi văn bản (quy tắc đang bị thiếu ở tầng ứng dụng và tầng hạ tầng hiện hành).

**l. Dữ liệu đầu ra**
- Bản ghi giấy giới thiệu kèm số văn bản, trạng thái vòng đời, thời điểm cấp và mã token QR.
- Tệp tài liệu PDF giấy giới thiệu hoặc giấy tiếp nhận thực tập kết xuất đầy đủ mã QR.
- Trang kết quả xác minh công khai hiển thị tính hiệu lực văn bản và phương pháp xác thực (hàm băm mật mã truyền thống).

**m. Điều kiện sau**
- Trạng thái giấy giới thiệu được cập nhật trong bảng cơ sở dữ liệu; khi phát hành, mã kiểm tra và số hiệu trở thành duy nhất cho đợt xác minh công khai.

**n. Dữ liệu liên quan**
- Bảng `introduction_letters`: khóa chính `id`, khóa ngoại `student_id` tham chiếu `users(id)` và `enterprise_id` tham chiếu `enterprises(id)`, lưu `enterprise_name`, `enterprise_address`, `letter_number`, `qr_token`, `status` (gồm trạng thái chờ duyệt, đã cấp, thu hồi, mất, hủy), `onboarded_status`, `onboarded_at`, `issued_at`.
- Bảng `registration_rounds`: lưu ngày mở và ngày kết thúc phục vụ kiểm tra kỳ hạn cấp giấy giới thiệu.
- Bảng `enterprises`, `users`: nguồn thông tin pháp nhân và sinh viên.

**o. Mối liên hệ với các chức năng khác**
- Tạo tài liệu mang mã QR đầu vào trực tiếp cho chức năng tiếp nhận sinh viên bằng mã QR (`FN-G05-05`).
- Liên kết ngữ cảnh với quy trình duyệt đơn B2B (`FN-G05-03`) và quản lý đợt đăng ký học thuật.

**p. Kỹ thuật triển khai**
Nghiệp vụ cấp phát và quản lý kỳ hạn đã được bóc tách qua cầu nối và các lớp ca sử dụng, chính sách, kho lưu trữ chuyên biệt trong mô-đun Đăng ký (`Registration`); việc kết xuất PDF sử dụng thư viện tạo PDF tại máy chủ kết hợp bộ sinh mã QR cục bộ hoàn toàn ngoại tuyến, còn trang xác minh công khai sử dụng thuật toán băm SHA-256 kết hợp muối bí mật môi trường (`[REDACTED]`) cùng chính sách bảo mật nội dung (CSP) nghiêm ngặt. Tuy nhiên, còn bốn vấn đề cần lưu ý: thiếu kiểm tra sở hữu sinh viên tại thao tác hủy và báo mất (lỗ hổng IDOR ngang); giao diện quản trị nội suy chuỗi chưa thoát ký tự đặc biệt vào DOM gây nguy cơ XSS và dán nhãn đánh lừa kiểm tra hợp lệ bằng trí tuệ nhân tạo dù thực chất chỉ đối chiếu trạng thái SQL; điểm cuối lấy chi tiết và tải tệp vẫn tồn tại truy vấn trực tiếp; và trang giao diện sinh viên nhúng nhầm tệp chân trang của cổng quản trị làm sai lệch cấu trúc HTML.

**q. Ý nghĩa thực tiễn**
Số hóa thủ tục hành chính xin và cấp giấy giới thiệu thực tập vốn tiêu tốn nhiều thời gian xử lý thủ công tại văn phòng khoa, đồng thời cung cấp công cụ cho doanh nghiệp tự kiểm chứng tính chân thực của giấy giới thiệu sinh viên mang tới.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Quy trình xin cấp, kiểm tra hạn đợt, phê duyệt, kết xuất PDF kèm mã QR ngoại tuyến và trang xác minh công khai đã vận hành thực tế và vượt qua các bộ kiểm thử đợt cấp giấy và QR; tuy nhiên vẫn còn lỗ hổng phân quyền ngang IDOR nghiêm trọng cho phép sinh viên hủy hoặc báo mất giấy giới thiệu của người khác, lỗi chèn mã kịch bản DOM XSS và nhãn trí tuệ nhân tạo gây hiểu nhầm ở giao diện quản trị, cũng như lỗi nhúng sai tệp chân trang ở giao diện sinh viên.

**s. Bằng chứng mã nguồn**
- Giao diện sinh viên và quản trị/doanh nghiệp: `src/student/internship-letter.php` (dòng 1–323; dòng 73–87 truyền `$_POST['letter_id']` sang `reportLost`/`cancelLetter` thiếu kiểm tra sở hữu; dòng 321 nhúng nhầm Admin `../includes/footer.php`), `src/admin/manage-letters.php` (dòng 1–381; dòng 349–355 DOM XSS trong `innerHTML`; dòng 359 hiển thị nhãn `"AI Eligibility Check"`), `src/enterprise/print-letter.php` (dòng 1–83).
- Điểm cuối tải, chi tiết và xác minh công khai: `src/api/download-letter.php` (dòng 1–33), `src/api/get_letter_detail.php` (dòng 1–24), `src/verify-letter.php` (dòng 1–38 áp dụng CSP, băm SHA-256 có muối và ghi rõ không dùng chuỗi khối).
- Mô-đun nghiệp vụ và dịch vụ tạo tài liệu: `src/modules/Registration/Application/ManageIntroductionLetters.php` (dòng 1–67; dòng 41–59 `cancel()` và `reportLost()` không kiểm `student_id`), `src/modules/Registration/Domain/IntroductionLetterPolicy.php` (dòng 1–27), `src/modules/Registration/Infrastructure/SqlIntroductionLetterRepository.php` (dòng 1–80; dòng 47–53 `transition()` không ràng buộc `student_id`), `src/services/LetterService.php` (dòng 1–29), `src/services/DocumentGeneratorService.php` (dòng 1–240).
- Kiểm thử liên quan: `src/tests/test_introduction_letter_period.php` (dòng 1–58), `src/tests/test_document_qr.php` (dòng 1–117), `src/tests/test_advanced_features.php` (dòng 1–98; cảnh báo thao tác xóa trên dữ liệu thật).

---

### 8.5. Tiếp nhận sinh viên qua mã QR, điểm danh và giám sát thực tập

**a. Mã chức năng**
`FN-G05-05` (Liên kết: `UC-ENT-04`, `UC-OPS-09`, `CAP-06`)
- **Chức năng con:** `FN-G05-05.1` (Xác nhận tiếp nhận sinh viên qua mã QR); `FN-G05-05.2` (Điểm danh QR/GPS tại doanh nghiệp (hiện đã khóa đường dẫn di sản)); `FN-G05-05.3` (Bảng giám sát tiến độ thực tập toàn đợt)

**b. Mô tả chức năng**
Chức năng gồm ba nhánh nghiệp vụ liên thông: xác nhận tiếp nhận sinh viên khi trình diện tại doanh nghiệp thông qua quét mã QR trên giấy giới thiệu để chuyển trạng thái thực tập sang đang thực hiện; ghi nhận điểm danh định kỳ bằng mã QR kết hợp tọa độ định vị địa lý GPS tại cổng doanh nghiệp (hiện đang bị vô hiệu hóa ở mức cổng truy cập); và bảng điều khiển giám sát toàn bộ sinh viên thực tập dành cho quản trị viên hoặc Trưởng khoa theo dõi tiến độ báo cáo và thông tin người hướng dẫn doanh nghiệp.

**c. Mục đích**
Xác thực thời điểm sinh viên chính thức có mặt tại doanh nghiệp để làm mốc bắt đầu theo dõi thực tập, phát hiện kịp thời sinh viên bỏ thực tập hoặc chậm tiến độ và cung cấp bức tranh tổng hợp cho công tác điều hành của khoa.

**d. Tác nhân tham gia**
- Tác nhân chính: Người quét mã tiếp nhận / Doanh nghiệp (`enterprise`, hiện cổng tiếp nhận cho phép truy cập công khai chưa khóa đăng nhập), Quản trị viên (`admin`), Trưởng khoa (`dean`).
- Tác nhân phụ: Sinh viên (`student`).

**e. Điều kiện trước**
- Sinh viên đã được cấp giấy giới thiệu thực tập có mã token QR duy nhất.
- Đối với bảng điều khiển giám sát thực tập, cán bộ nhà trường phải đăng nhập hợp lệ với vai trò quản trị, Giáo vụ hoặc Trưởng khoa.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã token QR | Chuỗi ký tự | Khi quét tiếp nhận | Tham số đường dẫn QR hoặc quét mã | Chuỗi thập lục phân 32 ký tự | Định danh giấy giới thiệu để xác nhận tiếp nhận |
| Dữ liệu điểm danh QR & tọa độ GPS | JSON (token, vĩ độ, kinh độ) | Khi dùng tính năng điểm danh | Trình duyệt cổng doanh nghiệp | Điểm cuối điểm danh hiện đang khóa cứng HTTP 403 | Định danh sinh viên và vị trí điểm danh thực tập |
| Mã hồ sơ thực tập hoặc mã sinh viên | Số nguyên dương | Khi xem chi tiết giám sát | Yêu cầu bất đồng bộ từ giao diện quản trị | Tồn tại bản ghi thực tập | Truy xuất thông tin đồng hướng dẫn và nhật ký tuần |
| Bộ lọc tiến độ / tìm kiếm | Chuỗi ký tự | Không | Thanh công cụ giao diện giám sát | Lọc phía máy khách theo tên, doanh nghiệp | Hỗ trợ tra cứu nhanh trên bảng tổng hợp |

**g. Quy trình nghiệp vụ**
Khi sinh viên đến doanh nghiệp nộp giấy giới thiệu, cán bộ tiếp nhận quét mã QR dẫn tới trang xác minh QR hoặc gửi yêu cầu xác nhận tiếp nhận. Hệ thống tra cứu giấy giới thiệu qua token, cập nhật trạng thái tiếp nhận và chuyển bản ghi đăng ký học vụ liên quan sang trạng thái đang thực hiện. Đối với quy trình điểm danh hằng ngày qua trang quét QR của doanh nghiệp, hệ thống hiện đã khóa cứng toàn bộ cổng quét và API xử lý với thông báo tuyến tài nguyên kế thừa không khả dụng. Ở chiều quản lý của nhà trường, quản trị viên và Trưởng khoa mở trang giám sát thực tập để xem thống kê tổng quan, mở hộp thoại chi tiết nhật ký tuần và kích hoạt thao tác nhắc nhở (hiện chỉ là hộp thoại giả lập chưa nối với máy chủ).

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người kiểm tra / Doanh nghiệp | Quét mã QR trên giấy giới thiệu để mở trang xác minh tiếp nhận | Truy xuất thông tin giấy giới thiệu theo mã token và hiển thị nút xác nhận tiếp nhận |
| 2 | Người kiểm tra / Doanh nghiệp | Nhấn nút xác nhận sinh viên đã tới doanh nghiệp | Gọi điểm cuối xác nhận tiếp nhận và ủy quyền cầu nối đăng ký cập nhật trạng thái tiếp nhận và trạng thái đăng ký đang thực hiện |
| 3 | Doanh nghiệp | Truy cập trang điểm danh QR/GPS kế thừa hoặc API xử lý điểm danh | Hệ thống từ chối truy cập ngay lập tức (HTTP 403) do tuyến tài nguyên kế thừa đã bị đóng |
| 4 | Quản trị viên / Trưởng khoa | Mở màn hình giám sát thực tập và nhấn xem chi tiết một sinh viên | Gọi API lấy thông tin thực tập và nhật ký tuần, kết xuất hộp thoại tiến độ trên trình duyệt |
| 5 | Quản trị viên / Trưởng khoa | Nhấn nút gửi nhắc nhở trên giao diện giám sát | Hiển thị thông báo hoàn tất giả lập ngay trên trình duyệt mà không phát sinh yêu cầu máy chủ |

**i. Luồng thay thế**
- Trường hợp doanh nghiệp dùng lại đường dẫn quét QR được sinh trên trang nhật ký sinh viên: người dùng vẫn bị chặn ở trang quét QR doanh nghiệp do cổng này đã bị vô hiệu hóa ở mức kiểm soát tài nguyên.
- Trường hợp quản trị viên lọc danh sách theo trạng thái hoạt động, hoàn thành hoặc đình chỉ trên bảng giám sát.

**j. Luồng ngoại lệ**
- Do hai điểm cuối tiếp nhận QR công khai không yêu cầu đăng nhập phiên doanh nghiệp, không kiểm tra quyền đại diện và thiếu mã thông báo chống giả mạo CSRF, bất kỳ đối tượng nào có được mã token QR đều có thể tự ý kích hoạt xác nhận tiếp nhận sinh viên hoặc gây rò rỉ token qua header giới thiệu.
- Trong màn hình giám sát thực tập: truy vấn danh sách lọc loại trừ một giá trị trạng thái hủy không tồn tại trong định nghĩa lược đồ; API trả về dữ liệu nhật ký dưới tên cột nội dung báo cáo giấy và báo cáo sản phẩm nhưng giao diện JavaScript lại đọc thuộc tính nội dung không tồn tại nên hiển thị chuỗi không xác định; đồng thời giao diện nội suy thô tên người đồng hướng dẫn và nội dung nhật ký gây nguy cơ XSS, còn nút xem tệp đính kèm chỉ là liên kết rỗng.
- Mã nguồn cũ bên dưới lớp chặn 403 của điểm danh QR còn mắc hai lỗi nghiêm trọng chưa sửa: nhầm mã tài khoản người dùng làm mã doanh nghiệp và chèn dữ liệu vào bảng điểm danh không tồn tại trong lược đồ cơ sở dữ liệu chuẩn.

**k. Quy tắc nghiệp vụ**
- `BR-G05-17`: Thao tác tiếp nhận sinh viên qua QR chỉ hợp lệ đối với giấy giới thiệu đã cấp phát và về nguyên tắc phải do tài khoản đại diện doanh nghiệp xác nhận trong phiên bảo mật kèm chính sách chặn lộ đường dẫn giới thiệu.
- `BR-G05-18`: Các tuyến điểm danh QR cũ dùng sai cơ chế định danh doanh nghiệp hoặc bảng dữ liệu không chuẩn hóa phải được đóng chặn cho đến khi thiết kế lại trên bảng thực tập hợp lệ.
- `BR-G05-19`: Chức năng nhắc nhở tiến độ phải phát sinh thông báo thực vào hệ thống hàng đợi hoặc bảng thông báo thay vì phản hồi giả tại trình duyệt.

**l. Dữ liệu đầu ra**
- Trạng thái đã tiếp nhận trên giấy giới thiệu kèm thời điểm tiếp nhận và trạng thái đang thực hiện trên hồ sơ đăng ký học vụ.
- Bảng danh sách giám sát sinh viên thực tập và hộp thoại tiến độ tuần.
- Mã từ chối truy cập HTTP 403 đối với cổng điểm danh QR/GPS cũ.

**m. Điều kiện sau**
- Khi xác nhận tiếp nhận qua QR thành công, hồ sơ giấy giới thiệu và đăng ký thực tập phản ánh trạng thái sinh viên đã nhập cuộc tại doanh nghiệp.
- Khi gọi chức năng gửi nhắc nhở từ giao diện giám sát, trạng thái cơ sở dữ liệu không thay đổi do nút bấm chỉ hiển thị thông báo giả lập.

**n. Dữ liệu liên quan**
- Bảng `introduction_letters`: cập nhật `onboarded_status`, `onboarded_at` khi tiếp nhận qua QR.
- Bảng `registrations`: cập nhật `status` thành `in_progress` qua cầu nối đăng ký.
- Bảng `enterprise_internships`: nguồn dữ liệu cho màn hình giám sát (lưu ý `status` chỉ gồm `ongoing`, `completed`, `revoked`, `suspended`, `approved`, không có `cancelled`).
- Bảng `enterprise_weekly_reports` / `weekly_reports`: lưu cột `report_paper`, `report_product` (không có cột `content` như giao diện đọc).
- Bảng `internship_checkins`: bảng được mã cũ của API điểm danh tham chiếu tới nhưng không tồn tại trong lược đồ cơ sở dữ liệu chính thức `SCHEMA-CANON-V3`.

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ mã QR được phát hành từ chức năng giấy giới thiệu thực tập (`FN-G05-04`) và liên kết với mã QR ngoại tuyến mới sửa trên trang nhật ký sinh viên (`FN-G07-01`).
- Cung cấp thông tin theo dõi nhật ký tuần cho cụm chức năng quản lý tiến độ (`FN-G07-01`, `FN-G07-02`).

**p. Kỹ thuật triển khai**
Luồng tiếp nhận QR ủy quyền cập nhật qua cầu nối đăng ký gọi trực tiếp kết nối cơ sở dữ liệu; luồng điểm danh doanh nghiệp bị chặn fail-closed ở đầu kịch bản bằng lớp kiểm soát tài nguyên doanh nghiệp trả mã 403; màn hình giám sát tải danh sách đồng bộ và tải chi tiết bất đồng bộ qua điểm cuối JSON rồi tự lắp ghép DOM trên trình duyệt. Khảo sát phát hiện hàng loạt thiếu sót triển khai: API tiếp nhận QR thiếu kiểm tra đăng nhập, thiếu phân quyền doanh nghiệp và thiếu CSRF; màn hình giám sát dính DOM XSS, đọc sai tên trường JSON làm hiển thị giá trị không xác định, dùng nút nhắc nhở giả và liên kết tệp chết.

**q. Ý nghĩa thực tiễn**
Trong thiết kế tổng thể, chức năng đóng vai trò điểm kiểm chứng thực tế việc sinh viên có mặt tại doanh nghiệp và theo dõi tập trung toàn khoa; tuy nhiên ở trạng thái hiện tại, nhánh điểm danh GPS đã tạm đóng và nhánh tiếp nhận cần siết chặt xác thực trước khi đưa vào vận hành rộng rãi.

**r. Trạng thái triển khai**
Đang triển khai hoặc chưa hoàn chỉnh

Quy trình tiếp nhận sinh viên qua mã QR và bảng thống kê giám sát thực tập đã tồn tại dữ liệu chạy thật, nhưng hai nhánh trọng yếu của chức năng này đang ở trạng thái dở dang hoặc đóng chặn: toàn bộ cổng điểm danh QR/GPS của doanh nghiệp đã bị khóa cứng trả HTTP 403 (và mã bên dưới còn tham chiếu sai định danh cùng bảng điểm danh không tồn tại trong lược đồ); quy trình xác nhận tiếp nhận QR công khai thiếu hoàn toàn xác thực tài khoản doanh nghiệp và CSRF; còn giao diện giám sát thực tập có nút gửi nhắc nhở giả lập không gọi máy chủ, đọc sai trường nội dung nhật ký gây hiển thị giá trị không xác định, dính lỗi DOM XSS và liên kết xem tệp rỗng.

**s. Bằng chứng mã nguồn**
- Tiếp nhận qua QR: `src/verify_qr.php` (dòng 1–106; trả HTTP 200 khi `die()` lỗi, thiếu `Referrer-Policy: no-referrer`), `src/api/onboard_student.php` (dòng 1–39; thiếu `checkLogin()`, `checkRole()`, CSRF), `src/modules/Registration/Presentation/RegistrationBridge.php` (phương thức `onboardInternshipStudentViaQr()`).
- Điểm danh QR/GPS doanh nghiệp bị khóa: `src/enterprise/scan_qr.php` (dòng 1–227; dòng 12 bị `EnterpriseResourceAuthorization::enforceRequest($conn)` chặn `LEGACY_RESOURCE_ROUTE_UNAVAILABLE` HTTP 403), `src/enterprise/api_process_checkin.php` (dòng 1–145; dòng 11 bị chặn HTTP 403; dòng 13, 26 dùng `currentUser()` làm `$enterprise_id`; dòng 125 `INSERT INTO internship_checkins`).
- Giám sát thực tập phía quản trị: `src/admin/internship_monitor.php` (dòng 1–391; dòng 26 lọc `i.status != 'cancelled'`; dòng 283, 307 DOM XSS; dòng 307 đọc `log.content` bị `undefined`; dòng 310 `<a href="#">`; dòng 359–375 `sendReminder()` giả lập bằng toast), `src/api/admin/get_student_progress.php` (dòng 1–46 trả `report_paper`/`report_product`).
- Kiểm thử liên quan: `src/tests/test_domain_capability_repair.php` (dòng 1–150).

---

### 8.6. Chuyển đơn vị thực tập, phỏng vấn thôi việc và đình chỉ thực tập

**a. Mã chức năng**
`FN-G05-06` (Liên kết: `UC-REG-07`, `CAP-06`)
- **Chức năng con:** `FN-G05-06.1` (Chuyển đơn vị thực tập kèm khảo sát phỏng vấn rời đơn vị); `FN-G05-06.2` (Đình chỉ kỷ luật thực tập)

**b. Mô tả chức năng**
Chức năng xử lý các tình huống chuyển tiếp hoặc chấm dứt bất thường của kỳ thực tập, bao gồm hai luồng: sinh viên chủ động xin chuyển sang doanh nghiệp tiếp nhận mới kèm bắt buộc điền biểu mẫu khảo sát lý do rời đơn vị cũ; và giảng viên hướng dẫn hoặc nhà trường ra quyết định đình chỉ thực tập do sinh viên vi phạm kỷ luật học vụ.

**c. Mục đích**
Cho phép linh hoạt xử lý biến động nơi thực tập của sinh viên mà vẫn bảo toàn dữ liệu đánh giá cũ, thu thập nguyên nhân chuyển đơn vị phục vụ đánh giá chất lượng đối tác, và thực thi chế tài kỷ luật khi sinh viên vi phạm quy định thực tập.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`), Giảng viên hướng dẫn (`lecturer`).
- Tác nhân phụ: Quản trị viên (`admin`), Trưởng khoa (`dean`), Doanh nghiệp (`enterprise`), Hệ thống thông báo.

**e. Điều kiện trước**
- Sinh viên phải có hồ sơ thực tập doanh nghiệp đang hoạt động (đã duyệt hoặc đang diễn ra).
- Doanh nghiệp đích khi chuyển đơn vị phải ở trạng thái đã xác minh.
- Khi đình chỉ thực tập, giảng viên phải có quyền đối với sinh viên liên quan và nhập lý do kỷ luật.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã doanh nghiệp mới | Số nguyên dương | Khi chuyển đơn vị | Danh sách chọn doanh nghiệp | Doanh nghiệp đã xác minh, khác doanh nghiệp hiện tại | Đơn vị tiếp nhận thực tập mới |
| Nhóm lý do rời đơn vị | Chuỗi liệt kê | Khi chuyển đơn vị | Danh sách chọn trên giao diện | Lược đồ chỉ nhận 3 giá trị, nhưng giao diện gửi 5 tùy chọn (3 trong 5 làm sập SQL) | Phân loại nguyên nhân chấm dứt ở đơn vị cũ |
| Đánh giá sao môi trường cũ | Số nguyên | Khi chuyển đơn vị | Biểu mẫu khảo sát rời đơn vị | Giá trị từ 1 đến 5 | Chấm điểm doanh nghiệp cũ |
| Mô tả chi tiết lý do rời đơn vị | Văn bản | Có | Biểu mẫu sinh viên | Chuỗi văn bản không rỗng | Ghi chú định tính trong khảo sát thôi việc |
| Mã sinh viên bị đình chỉ | Số nguyên dương | Khi đình chỉ | Hộp thoại trên màn hình sinh viên giảng viên | Đang có hồ sơ thực tập | Xác định sinh viên chịu kỷ luật |
| Lý do đình chỉ | Văn bản | Khi đình chỉ | Hộp thoại giảng viên nhập | Chuỗi văn bản không rỗng | Căn cứ ghi nhận kỷ luật |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã thông báo bảo vệ phiên | Chống giả mạo yêu cầu |

**g. Quy trình nghiệp vụ**
Ở luồng chuyển đơn vị, sinh viên chọn doanh nghiệp mới, nhập nhóm lý do rời đơn vị cũ, đánh giá và gửi biểu mẫu; hệ thống tạo bản ghi khảo sát rời đơn vị, đóng hồ sơ thực tập tại doanh nghiệp cũ sang trạng thái thu hồi và tạo bản ghi thực tập mới cho doanh nghiệp đích (tuy nhiên hiện có nhiều lỗi xung đột dữ liệu). Ở luồng đình chỉ thực tập, giảng viên mở hộp thoại kỷ luật từ danh sách sinh viên hướng dẫn, nhập lý do và gửi tới điểm cuối xử lý đình chỉ; theo thiết kế, ca sử dụng đình chỉ vừa hủy hồ sơ thực tập vừa gọi cầu nối đánh giá áp dụng điểm kỷ luật không đạt, nhưng do cầu nối đánh giá đã ngừng áp dụng đường ghi điểm kỷ luật trực tiếp nên toàn bộ giao dịch đình chỉ thực tập bị ngắt lỗi ngay từ bước đầu.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Chọn doanh nghiệp mới và điền khảo sát rời đơn vị cũ rồi gửi biểu mẫu chuyển | Kiểm tra vai trò sinh viên, trạng thái khóa giai đoạn bảo vệ và mã bảo vệ phiên |
| 2 | Hệ thống | Thực thi ca sử dụng chuyển doanh nghiệp trong giao dịch cơ sở dữ liệu | Lưu khảo sát rời đơn vị, cập nhật hồ sơ cũ thành thu hồi và chèn hồ sơ thực tập mới (sẽ gặp lỗi SQL nếu chọn sai 3/5 tùy chọn lý do) |
| 3 | Giảng viên | Mở hộp thoại đình chỉ sinh viên, nhập lý do kỷ luật và xác nhận | Kiểm tra vai trò giảng viên và mã thông báo chống giả mạo rồi chuyển sang dịch vụ chuyển tiếp |
| 4 | Hệ thống | Khởi chạy ca sử dụng đình chỉ thực tập với mã tác nhân bị truyền nhầm là mã sinh viên | Gọi bộ tiếp hợp kỷ luật đánh giá trả về thất bại cứng và hủy bỏ toàn bộ thao tác đình chỉ |

**i. Luồng thay thế**
- Trường hợp sinh viên hoặc tác nhân gửi yêu cầu chuyển đơn vị qua điểm cuối AJAX cũ: hệ thống trả mã lỗi 404 do điểm cuối này đã bị đóng ngừng phục vụ.
- Trường hợp sinh viên không có bản ghi đăng ký học thuật đã duyệt mà chỉ có hồ sơ thực tập doanh nghiệp thuần túy khi đình chỉ: ca sử dụng bỏ qua bước áp điểm kỷ luật và thực hiện thu hồi trạng thái thực tập doanh nghiệp.

**j. Luồng ngoại lệ**
- Lỗi gãy luồng đình chỉ 100% đối với sinh viên có đăng ký học thuật: lớp dịch vụ chuyển tiếp truyền nhầm mã sinh viên làm mã người thực hiện vào cầu nối đăng ký; ca sử dụng đình chỉ lại gọi bộ tiếp hợp kỷ luật trước khi mở giao dịch; bộ tiếp hợp ép quyền quản trị giả định rồi gọi vào cầu nối đánh giá vốn đã trả lỗi thất bại cố định (`Đường ghi điểm kỷ luật trực tiếp đã ngừng áp dụng`), dẫn tới giảng viên không bao giờ đình chỉ được thực tập sinh có đăng ký hợp lệ.
- Lỗi sập cơ sở dữ liệu khi chuyển đơn vị: giao diện đưa ra 5 lựa chọn lý do nhưng cột kiểu liệt kê trong bảng khảo sát chỉ cho phép 3 giá trị, khiến 3 trên 5 lựa chọn sinh lỗi SQL khi chèn dữ liệu; đồng thời kho lưu trữ sao chép nguyên mã đề tài của doanh nghiệp cũ sang bản ghi doanh nghiệp mới gây lệch quan hệ đề tài-doanh nghiệp và không nối mã đăng ký học thuật.
- Điểm cuối đình chỉ thực hiện chuyển hướng dựa trên tiêu đề đường dẫn giới thiệu HTTP chưa kiểm chứng (nguy cơ chuyển hướng mở) và trang chuyển đơn vị của sinh viên nhúng nhầm tệp chân trang quản trị.

**k. Quy tắc nghiệp vụ**
- `BR-G05-20`: Sinh viên không được chuyển sang cùng doanh nghiệp đang thực tập hiện tại và doanh nghiệp mới phải được nhà trường xác minh.
- `BR-G05-21`: Khi chuyển đơn vị, trạng thái tại đơn vị cũ chuyển sang thu hồi để bảo toàn lịch sử, không xóa vật lý.
- `BR-G05-22`: Hành động đình chỉ thực tập phải sử dụng đúng mã định danh và vai trò của giảng viên hoặc cán bộ có thẩm quyền, và mọi thay đổi trạng thái thực tập cùng hậu quả đánh giá phải tuân theo biên giới thẩm quyền giữa đăng ký và đánh giá.

**l. Dữ liệu đầu ra**
- Thông báo thành công hoặc lỗi chuyển hướng về cổng sinh viên hoặc danh sách sinh viên của giảng viên.
- Bản ghi khảo sát rời đơn vị mới và hồ sơ thực tập mới (khi chọn trúng 2 giá trị hợp lệ).

**m. Điều kiện sau**
- Nếu chuyển đơn vị thành công với 2 lý do khớp lược đồ: bản ghi thực tập cũ nhận trạng thái thu hồi, bảng khảo sát rời đơn vị có thêm bản ghi mới, và bản ghi thực tập mới được khởi tạo ở trạng thái chờ/hoạt động (nhưng giữ mã đề tài cũ).
- Nếu thực hiện đình chỉ đối với sinh viên đã có đăng ký học thuật: cơ sở dữ liệu hoàn toàn không thay đổi do giao dịch thất bại ở bước gọi cầu nối đánh giá.

**n. Dữ liệu liên quan**
- Bảng `enterprise_internships`: cập nhật trạng thái `revoked` / `suspended` và chèn dòng mới (`enterprise_id`, `topic_id`, `registration_id`, `status`).
- Bảng `exit_interviews`: cột `reason_type` có kiểu liệt kê `enum('NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL')`, khóa ngoại `internship_id` và `student_id`.
- Bảng `registrations`: đọc để kiểm tra sự tồn tại hồ sơ học thuật trước khi gọi cầu nối đánh giá kỷ luật.

**o. Mối liên hệ với các chức năng khác**
- Tác động trực tiếp đến vòng đời hồ sơ thực tập đã tạo tại `FN-G05-03` và ảnh hưởng đến dữ liệu nhật ký tại `FN-G07-01`.
- Phụ thuộc chặt chẽ vào chính sách kỷ luật của phân hệ Đánh giá (`Evaluation`) — chính điểm cắt ghép chưa hoàn tất ở phân hệ này đã làm gãy luồng đình chỉ.

**p. Kỹ thuật triển khai**
Chức năng đã bước đầu đưa logic chuyển đơn vị và đình chỉ vào các lớp ca sử dụng và chính sách của mô-đun Đăng ký, nhưng kết nối giữa mô-đun Đăng ký và mô-đun Đánh giá vẫn đang trong trạng thái dở dang khi đường ghi điểm kỷ luật trực tiếp bị vô hiệu hóa mà chưa có luồng sự kiện hoặc trạng thái trung gian thay thế. Giao diện sinh viên và tệp xử lý giảng viên còn mang tính thủ công khi nhúng nhầm giao diện chân trang và chuyển hướng theo biến môi trường trình duyệt.

**q. Ý nghĩa thực tiễn**
Đáp ứng nhu cầu xử lý biến cố thực tập trong thực tế đào tạo (sinh viên gặp môi trường không phù hợp hoặc vi phạm kỷ luật), nhưng các khiếm khuyết về liệt kê dữ liệu và đứt gãy luồng đình chỉ cần được khắc phục trước khi áp dụng cho toàn khóa.

**r. Trạng thái triển khai**
Đang triển khai hoặc chưa hoàn chỉnh

Mặc dù các lớp ca sử dụng chuyển đổi và đình chỉ thực tập đã được tách lớp, chức năng vẫn chưa thể vận hành ổn định trong thực tế: luồng đình chỉ thực tập thất bại hoàn toàn với mọi sinh viên đã có đăng ký học vụ do phụ thuộc vào phương thức kỷ luật đánh giá đã bị ngừng vĩnh viễn và truyền sai mã người thực hiện; luồng chuyển đơn vị gặp lỗi sập SQL ở ba trên năm lựa chọn lý do vì lệch kiểu liệt kê cơ sở dữ liệu, sao chép nhầm mã đề tài cũ sang doanh nghiệp mới và bỏ sót mã đăng ký; điểm cuối AJAX chuyển đơn vị cũ đã bị vô hiệu hóa; và điểm cuối đình chỉ tồn tại lỗ hổng chuyển hướng mở.

**s. Bằng chứng mã nguồn**
- Giao diện và điểm cuối sinh viên chuyển công ty: `src/student/change_company.php` (dòng 1–225; dòng 186–190 gửi 5 giá trị `exit_reason_type` gồm `NO_SUPPORT`, `PERSONAL_REASON`, `FOUND_BETTER_PLACE` không có trong enum; dòng 223 nhúng Admin `../includes/footer.php`), `src/ajax/request_change_unit.php` (dòng 1–74 bị chặn trả HTTP 404 với non-CLI).
- Điểm cuối giảng viên đình chỉ: `src/lecturer/suspend.php` (dòng 1–57; dòng 16, 57 chuyển hướng theo `$_SERVER['HTTP_REFERER']`; dòng 39 gọi `InternshipTransitionService::suspendStudent()`).
- Ca sử dụng, chính sách, kho dữ liệu và cầu nối: `src/modules/Registration/Application/ChangeInternshipEnterprise.php` (dòng 1–39), `src/modules/Registration/Application/SuspendInternship.php` (dòng 1–36; dòng 22–25 gọi bộ tiếp hợp kỷ luật trước TX), `src/modules/Registration/Domain/InternshipTransitionPolicy.php` (dòng 1–22), `src/modules/Registration/Infrastructure/SqlInternshipTransitionRepository.php` (dòng 1–35; hàm `createInternship()` giữ nguyên `topic_id` cũ), `src/services/InternshipTransitionService.php` (dòng 1–33; dòng 30 truyền nhầm `($studentId, $studentId)`), `src/modules/Registration/Infrastructure/EvaluationDisciplinaryFailureAdapter.php` (dòng 1–17 truyền cứng vai trò `['admin']`), `src/modules/Evaluation/Presentation/EvaluationBridge.php` (dòng 258–261 luôn trả `Result::failure`).
- Lược đồ đối chiếu: `database/schema_canon_v3.sql` (dòng 582–597, `exit_interviews.reason_type` chỉ có `'NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL'`).

---

### 8.7. Đánh giá kết quả thực tập từ doanh nghiệp, con dấu và phản hồi chiều ngược

**a. Mã chức năng**
`FN-G05-07` (Liên kết: `UC-ENT-06`, `UC-ENT-07`, `UC-ENT-08`, `CAP-06`)
- **Chức năng con:** `FN-G05-07.1` (Chấm điểm và in phiếu đánh giá thực tập từ doanh nghiệp); `FN-G05-07.2` (Tải con dấu doanh nghiệp (đã đóng đường dẫn di sản)); `FN-G05-07.3` (Sinh viên đánh giá ẩn danh đơn vị thực tập)

**b. Mô tả chức năng**
Chức năng bao gồm hai chiều đánh giá thực tập: chiều doanh nghiệp đánh giá sinh viên thông qua ba thành phần điểm (thái độ, kỹ năng, hiệu quả công việc) cùng nhận xét và hỗ trợ xem/in phiếu đánh giá hành chính; và chiều ngược lại cho phép sinh viên đã có trải nghiệm thực tập tại doanh nghiệp gửi đánh giá sao và nhận xét ẩn danh để hệ thống tổng hợp điểm uy tín đối tác hiển thị ở cổng doanh nghiệp. Riêng điểm cuối tải lên chữ ký/con dấu ảnh của doanh nghiệp hiện đã bị vô hiệu hóa.

**c. Mục đích**
Thu thập minh chứng đánh giá thực chất từ người hướng dẫn doanh nghiệp để làm tài liệu tham khảo cho giảng viên chấm điểm học phần thực tập, đồng thời tạo cơ chế phản hồi hai chiều giúp nhà trường giám sát chất lượng môi trường làm việc tại doanh nghiệp đối tác.

**d. Tác nhân tham gia**
- Tác nhân chính: Tài khoản doanh nghiệp (`enterprise`), Sinh viên (`student`).
- Tác nhân phụ: Hệ thống tính điểm uy tín doanh nghiệp, Giảng viên hướng dẫn (`lecturer` — xem kết quả đánh giá).

**e. Điều kiện trước**
- Tài khoản doanh nghiệp phải có ngữ cảnh đại diện hợp lệ và chỉ được đánh giá sinh viên thuộc hồ sơ thực tập của doanh nghiệp mình.
- Sinh viên chỉ được gửi đánh giá chiều ngược nếu tồn tại hồ sơ thực tập với doanh nghiệp đó (kèm điều kiện tối thiểu thời gian hoặc trạng thái hoàn thành).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ thực tập | Số nguyên dương | Khi DN đánh giá | Biểu mẫu doanh nghiệp | Thuộc về doanh nghiệp đang thao tác | Xác định sinh viên được đánh giá |
| Điểm thái độ, kỹ năng, công việc | Số thực | Khi DN đánh giá | Biểu mẫu chấm điểm | Giá trị từ 0 đến 10 cho mỗi tiêu chí | Ba thành phần cấu thành điểm đánh giá thực tập |
| Nhận xét của doanh nghiệp | Văn bản | Không | Giao diện chấm điểm chi tiết | Giao diện danh sách rút gọn không có ô nhập nhận xét | Đánh giá định tính năng lực sinh viên |
| Số sao đánh giá doanh nghiệp | Số nguyên | Khi SV đánh giá | Biểu mẫu sinh viên | Từ 1 đến 5 sao | Đánh giá chất lượng môi trường thực tập |
| Nhóm nhận xét chiều ngược | Chuỗi liệt kê | Khi SV đánh giá | Danh sách chọn của sinh viên | Lược đồ cho phép 4 giá trị, giao diện gửi 6 tùy chọn (5 tùy chọn sai) | Phân loại trải nghiệm thực tập tại doanh nghiệp |
| Nội dung nhận xét ẩn danh | Văn bản | Có | Biểu mẫu sinh viên | Chuỗi văn bản không rỗng | Phản hồi chi tiết từ sinh viên |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên | Chống giả mạo yêu cầu |

**g. Quy trình nghiệp vụ**
Cán bộ doanh nghiệp mở giao diện danh sách hoặc giao diện chấm điểm để nhập ba thành phần điểm cho từng sinh viên thực tập và gửi về điểm cuối lưu đánh giá. Hệ thống thực hiện kiểm tra quyền đại diện, giới hạn điểm từ 0 đến 10, tính điểm trung bình và lưu biên nhận hành chính vào bảng đánh giá doanh nghiệp (có ghi nhận mã kiểm chứng không mang tính chữ ký số PKI và không tự động nâng thành điểm học vụ chính thức). Doanh nghiệp có thể mở trang in phiếu đánh giá để xem hoặc in biên bản ghi rõ chưa xác minh chữ ký PKI. Ở chiều ngược lại, sinh viên gửi đánh giá sao và nhận xét ẩn danh về doanh nghiệp thông qua bộ quản lý điểm uy tín; doanh nghiệp sau đó xem điểm uy tín tổng hợp và các phản hồi trên cổng doanh nghiệp.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Doanh nghiệp | Truy cập danh sách đánh giá hoặc phiếu chấm điểm sinh viên thực tập và nhập ba điểm thành phần | Hiển thị danh sách sinh viên đủ điều kiện và điểm số đã ghi (nếu có) |
| 2 | Doanh nghiệp | Nhấn lưu đánh giá kèm mã thông báo chống giả mạo | Điểm cuối đánh giá kiểm tra ngữ cảnh đại diện, gọi luồng lưu đánh giá tính trung bình và lưu bảng đánh giá |
| 3 | Doanh nghiệp | Mở trang in phiếu đánh giá của một hồ sơ thực tập | Kết xuất mẫu phiếu đánh giá chuẩn kèm dòng xác nhận đánh giá doanh nghiệp chưa xác minh chữ ký PKI |
| 4 | Sinh viên | Chọn doanh nghiệp đã thực tập, chấm sao, chọn lý do và nhập nhận xét ẩn danh rồi gửi | Gọi dịch vụ quản lý điểm uy tín lưu phản hồi và tính lại điểm trung bình uy tín doanh nghiệp |
| 5 | Doanh nghiệp | Mở màn hình xem phản hồi và điểm uy tín đối tác | Truy vấn danh sách đánh giá ẩn danh và kết xuất giao diện tổng hợp |

**i. Luồng thay thế**
- Trường hợp sinh viên gửi lại đánh giá cho cùng doanh nghiệp hoặc nhiều sinh viên cùng đánh giá: hệ thống cập nhật giá trị tổng hợp điểm uy tín trong bảng doanh nghiệp.
- Trường hợp yêu cầu tải ảnh con dấu doanh nghiệp gửi lên điểm cuối tải con dấu cũ: hệ thống từ chối ngay với mã HTTP 404 do tính năng này đã được đóng ngừng sử dụng.

**j. Luồng ngoại lệ**
- Mâu thuẫn nghiêm trọng ở đánh giá chiều ngược: giao diện sinh viên cung cấp 6 lựa chọn lý do nhưng cột kiểu liệt kê trong bảng cơ sở dữ liệu chỉ chấp nhận 4 giá trị (`NOT_MATCH_MAJOR`, `TOXIC_ENVIRONMENT`, `PERSONAL`, `GOOD_EXPERIENCE`), khiến 5 trong 6 lựa chọn trên giao diện gây lỗi khi chèn dữ liệu; điểm cuối gửi đánh giá cũng thiếu danh sách cho phép trước khi gọi hàm lưu; còn giao diện xem phản hồi của doanh nghiệp xuất thô giá trị lý do không thoát ký tự HTML gây nguy cơ Stored XSS nếu có dữ liệu lạ trong cơ sở dữ liệu.
- Tồn tại sự phân mảnh ở hai giao diện đánh giá phía doanh nghiệp: trang phiếu đánh giá chi tiết sử dụng class Bootstrap dù không nạp thư viện CSS Bootstrap và nối sai vào bảng đề tài giảng viên thay vì đề tài doanh nghiệp; trong khi trang danh sách đánh giá không nhập khẩu trực tiếp lớp quản lý CSRF (nhờ nạp gián tiếp từ tiêu đề trang), thiếu ô nhập nhận xét và dán nhãn gây hiểu nhầm đã kích hoạt chữ ký số PKI SHA-256 dù bản chất chỉ là lưu cơ sở dữ liệu thông thường.
- Giao diện xem phản hồi của doanh nghiệp gán cứng hai chỉ số thống kê phần trăm giả lập (`85%` và `92%`) trên biểu đồ trực quan thay vì tính từ dữ liệu thật.

**k. Quy tắc nghiệp vụ**
- `BR-G05-23`: Ba điểm thành phần từ doanh nghiệp phải nằm trong đoạn `[0.0, 10.0]` và kết quả đánh giá từ doanh nghiệp chỉ mang tính biên nhận hành chính tham khảo, không phải chữ ký mật mã PKI và không tự động quyết định điểm học phần của nhà trường.
- `BR-G05-24`: Chỉ sinh viên có quan hệ thực tập thực tế với doanh nghiệp mới được gửi phản hồi chiều ngược; danh tính sinh viên phải được ẩn khi hiển thị trên cổng doanh nghiệp.
- `BR-G05-25`: Mọi giá trị danh mục khi lưu vào cơ sở dữ liệu phải nằm trong danh sách cho phép khớp lược đồ và phải được thoát ký tự HTML khi kết xuất.

**l. Dữ liệu đầu ra**
- Bản ghi đánh giá doanh nghiệp gồm 3 điểm thành phần, điểm trung bình, nhận xét và thời điểm đánh giá.
- Bản in phiếu đánh giá thực tập doanh nghiệp phục vụ nộp hồ sơ hành chính.
- Bản ghi đánh giá ẩn danh và điểm uy tín trung bình của doanh nghiệp.

**m. Điều kiện sau**
- Điểm đánh giá và nhận xét được lưu vào bảng đánh giá doanh nghiệp (có thể khóa cập nhật tiếp sau khi đã đánh giá tùy luồng giao diện).
- Khi sinh viên đánh giá hợp lệ, bảng đánh giá doanh nghiệp ghi thêm một dòng phản hồi và bảng doanh nghiệp cập nhật lại điểm uy tín trung bình.

**n. Dữ liệu liên quan**
- Bảng `enterprise_evaluations`: khóa chính `id`, khóa ngoại `internship_id` tham chiếu `enterprise_internships(id)`, lưu `attitude_score`, `skill_score`, `work_score`, `average_score`, `comment`, `evaluated_by`, `is_locked`, `signature_hash`, `evaluated_at`.
- Bảng `enterprise_reviews`: khóa chính `id`, khóa ngoại `enterprise_id` và `student_id`, cột `reason_type` (`enum('NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL','GOOD_EXPERIENCE')`), `rating`, `comment`, `is_anonymous`.
- Bảng `enterprises`: cập nhật điểm tổng hợp đánh giá từ sinh viên.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc vào hồ sơ thực tập đã hình thành từ `FN-G05-03` và liên thông với luồng chấm điểm học vụ của giảng viên (làm dữ liệu tham khảo).
- Dữ liệu điểm uy tín hỗ trợ đánh giá chất lượng đối tác trong công tác điều hành khoa.

**p. Kỹ thuật triển khai**
Chức năng kết hợp lớp điều phối quy trình thực tập doanh nghiệp cho nghiệp vụ đánh giá sinh viên (ghi rõ bản chất biên nhận hành chính, không giả mạo PKI ở tầng hạ tầng) cùng dịch vụ quản lý điểm uy tín tính toán lại điểm trung bình bằng SQL khi nhận phản hồi chiều ngược. Tuy nhiên tầng trình bày còn nhiều lỗi tích hợp: tồn tại hai màn hình đánh giá doanh nghiệp không đồng nhất thư viện CSS và tên bảng nối kết; giao diện danh sách đánh giá dán nhãn PKI không đúng bản chất; điểm cuối tải con dấu bị đóng HTTP 404; giao diện đánh giá chiều ngược lệch giá trị liệt kê cơ sở dữ liệu và trang xem đánh giá chứa lỗi Stored XSS kèm chỉ số biểu đồ cứng.

**q. Ý nghĩa thực tiễn**
Tạo kênh thu thập nhận xét thực tế từ doanh nghiệp đối với sinh viên và cơ chế giám sát ngược từ sinh viên đối với doanh nghiệp, giúp nâng cao chất lượng hợp tác đào tạo giữa nhà trường và doanh nghiệp.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cả hai luồng doanh nghiệp đánh giá sinh viên (kèm trang in phiếu) và sinh viên phản hồi ẩn danh cho doanh nghiệp đều có mã nguồn lưu trữ và xử lý chạy thật; tuy nhiên chức năng tồn tại nhiều hạn chế đáng kể gồm: 5 trong 6 giá trị lý do ở biểu mẫu sinh viên sai khác so với định nghĩa kiểu liệt kê cơ sở dữ liệu; điểm cuối tải con dấu bị vô hiệu hóa; tồn tại song song hai trang đánh giá phía doanh nghiệp không đồng bộ (một trang vỡ giao diện vì thiếu Bootstrap và nối sai bảng, một trang thiếu trường nhận xét và tuyên bố sai về chữ ký PKI); trang xem phản hồi phía doanh nghiệp có lỗ hổng Stored XSS ở trường loại lý do và gắn cứng số liệu thống kê giả (`85%`, `92%`).

**s. Bằng chứng mã nguồn**
- Giao diện và điểm cuối doanh nghiệp đánh giá: `src/enterprise/evaluate.php` (dòng 1–145; dùng class Bootstrap thiếu CSS và `JOIN topics t ON r.topic_id = t.id`), `src/enterprise/evaluations.php` (dòng 1–182; `JOIN enterprise_topics`, thiếu nhập khẩu `CsrfManager`, thiếu ô `comment`, hiển thị nhãn `"PKI SHA-256 Enabled"`), `src/enterprise/print-evaluation.php` (dòng 1–177; dòng 167 ghi rõ `"chưa xác minh chữ ký PKI"`), `src/api/enterprise/evaluate.php` (dòng 1–19 gọi `SqlEnterpriseInternshipWorkflow::evaluate()`), `src/modules/Registration/Infrastructure/SqlEnterpriseInternshipWorkflow.php` (phương thức `evaluate()` ghi chú biên nhận hành chính), `src/ajax/upload_seal.php` (dòng 1–73 trả HTTP 404 với non-CLI).
- Giao diện và điểm cuối đánh giá chiều ngược: `src/student/review-company.php` (dòng 1–171; dòng 79–86 gửi 6 tùy chọn `reason_type` lệch enum), `src/api/student/submit_review.php` (dòng 1–57 thiếu allowlist enum trước khi lưu), `src/services/TrustScoreManager.php` (dòng 1–110), `src/enterprise/reviews.php` (dòng 1–139; dòng 127 xuất thô `$review['reason_type']` không qua `htmlE()`, dòng 77, 86 gán cứng `85%`, `92%`).
- Lược đồ đối chiếu: `database/schema_canon_v3.sql` (dòng 389–410 `enterprise_evaluations`, dòng 477–490 `enterprise_reviews.reason_type`).

---

### 8.8. Gợi ý ứng viên thông minh cho doanh nghiệp (AI Talent Hunter)

**a. Mã chức năng**
`FN-G05-08` (Liên kết: `CAP-06`, `CAP-09`)
- **Chức năng con:** `FN-G05-08.1` (Đối sánh độ tương đồng ứng viên tự nguyện); `FN-G05-08.2` (Gửi lời mời ứng tuyển tới sinh viên phù hợp)

**b. Mô tả chức năng**
Chức năng cho phép doanh nghiệp chọn một vị trí thực tập của mình để hệ thống tìm kiếm và xếp hạng các sinh viên phù hợp dựa trên độ tương đồng vector kỹ năng (hoặc kỹ năng tự khai báo của sinh viên chỉ áp dụng cho những sinh viên đã chủ động bật tùy chọn đồng ý giới thiệu cho doanh nghiệp), đồng thời cho phép doanh nghiệp gửi thông báo lời mời ứng tuyển tới sinh viên đó.

**c. Mục đích**
Hỗ trợ doanh nghiệp chủ động tiếp cận sinh viên có hồ sơ kỹ năng tương thích với yêu cầu vị trí thực tập, đồng thời tôn trọng quyền riêng tư thông qua cơ chế đồng thuận tự nguyện của sinh viên.

**d. Tác nhân tham gia**
- Tác nhân chính: Tài khoản doanh nghiệp (`enterprise`).
- Tác nhân phụ: Sinh viên (`student` — đối tượng bật tùy chọn tham gia và nhận thông báo), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Tài khoản doanh nghiệp có tư cách đại diện hợp lệ và chọn một vị trí thực tập thuộc quyền sở hữu doanh nghiệp mình.
- Sinh viên chỉ được xuất hiện trong kết quả đối sánh khi có cấu hình cho phép tìm kiếm B2B trong bảng cài đặt hệ thống và đã có vector kỹ năng.
- Vị trí thực tập được chọn phải sở hữu vector kỹ năng dạng mảng số thực (tuy nhiên điểm cuối tạo đề tài đang hoạt động lại không tạo vector này).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã vị trí thực tập | Số nguyên dương | Khi tìm hoặc mời | Danh sách vị trí của doanh nghiệp | Thuộc doanh nghiệp đang thao tác | Nguồn yêu cầu kỹ năng để đối sánh |
| Mã sinh viên được mời | Số nguyên dương | Khi gửi lời mời | Nút mời ứng tuyển từ danh sách | Thiếu kiểm tra lại trạng thái đồng thuận của sinh viên đích | Người nhận thông báo mời thực tập |
| Lời nhắn mời ứng tuyển | Văn bản | Không | Hộp thoại trên trình duyệt | Văn bản tự do | Nội dung thông báo gửi cho sinh viên |
| Giới hạn số lượng gợi ý | Số nguyên | Không | Mặc định máy chủ | Mặc định 10 ứng viên | Số ứng viên xếp hạng tối đa |

**g. Quy trình nghiệp vụ**
Doanh nghiệp truy cập giao diện tìm kiếm nhân tài và chọn một vị trí thực tập của công ty. Dịch vụ tìm kiếm xác thực quyền sở hữu vị trí, kiểm tra trạng thái đồng thuận B2B của sinh viên, giải mã vector kỹ năng của vị trí và vector kỹ năng của từng sinh viên để tính độ tương đồng Cosine và trả về danh sách ứng viên phù hợp (không bao gồm điểm trung bình tích lũy). Nếu vị trí thiếu vector hoặc không có sinh viên đủ điều kiện, giao diện trả danh sách rỗng hoặc thông báo dữ liệu chưa sẵn sàng. Khi doanh nghiệp nhấn mời một sinh viên, giao diện gửi yêu cầu POST tới cùng trang để đẩy thông báo mời ứng tuyển tới sinh viên.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Doanh nghiệp | Mở màn hình AI Talent Hunter và chọn một đề tài thực tập thuộc công ty | Kiểm tra ngữ cảnh đại diện doanh nghiệp và nạp danh sách vị trí thực tập của doanh nghiệp |
| 2 | Hệ thống | Gọi dịch vụ đối sánh ứng viên cho mã đề tài và mã doanh nghiệp | Kiểm tra vector kỹ năng đề tài, lọc sinh viên có cài đặt đồng thuận B2B, tính tương đồng Cosine và loại bỏ thông tin điểm GPA |
| 3 | Hệ thống | Kết xuất danh sách ứng viên phù hợp hoặc màn hình rỗng | Hiển thị thẻ ứng viên (hiện chứa thông tin nhãn giả lập thuật toán và lỗ hổng XSS) |
| 4 | Doanh nghiệp | Nhấn mời sinh viên ứng tuyển và nhập lời nhắn | Gửi yêu cầu gửi lời mời tới điểm xử lý trên trang |
| 5 | Hệ thống | Tạo thông báo mời thực tập cho mã sinh viên | Đẩy thông báo vào bảng thông báo (nhưng bị đảo vị trí tham số tiêu đề/loại và gán đường dẫn đích không tồn tại) |

**i. Luồng thay thế**
- Trường hợp doanh nghiệp chưa chọn vị trí thực tập hoặc vị trí thực tập chưa có vector kỹ năng: dịch vụ trả danh sách rỗng một cách an toàn.

**j. Luồng ngoại lệ**
- Đứt gãy đường sinh vector: điểm cuối tạo đề tài thực tập đang hoạt động hoàn toàn không tạo giá trị vector kỹ năng, còn bộ điều khiển cũ chưa kích hoạt lại tạo từ điển tên kỹ năng giả lập khiến kiểm tra vector mảng số thực của dịch vụ tìm kiếm luôn trả false. Hệ quả là trên thực tế các vị trí mới tạo không đối sánh được ứng viên.
- Lỗi logic và bảo mật ở luồng gửi lời mời: trình xử lý gửi lời mời chỉ kiểm tra đề tài thuộc doanh nghiệp nhưng không xác minh sinh viên đích có bật tùy chọn đồng thuận B2B hay không (mở kẽ hở gửi mời tới bất kỳ mã sinh viên nào); truyền ngược thứ tự tham số tiêu đề và loại thông báo khi gọi dịch vụ thông báo; và trỏ liên kết thông báo tới trang chi tiết đề tài phía sinh viên không tồn tại trên hệ thống.
- Lỗ hổng giao diện và quyền riêng tư: hiển thị nhãn thông số bịa cứng (`Cosine Similarity v4.0`, `500+ Students`), nội suy thô biến kỹ năng ở PHP và dữ liệu tên, mã sinh viên, chuyên môn vào HTML của hộp thoại JavaScript gây lỗi DOM/Stored XSS, đồng thời gửi họ tên sinh viên sang dịch vụ tạo ảnh đại diện bên thứ ba.

**k. Quy tắc nghiệp vụ**
- `BR-G05-26`: Chỉ sinh viên chủ động bật cài đặt đồng thuận cho doanh nghiệp xem hồ sơ kỹ năng mới được tìm thấy và nhận lời mời từ doanh nghiệp.
- `BR-G05-27`: Không tiết lộ điểm trung bình tích lũy hay hồ sơ học vụ mật của sinh viên qua chức năng gợi ý tuyển dụng.
- `BR-G05-28`: Mọi kết quả ghép cặp từ trí tuệ nhân tạo phải mang tính gợi ý tham khảo thuần túy, không được gán nhãn thuật toán hay số lượng dữ liệu bịa đặt.

**l. Dữ liệu đầu ra**
- Danh sách ứng viên gợi ý kèm phần trăm tương đồng và kỹ năng tự khai báo (khi có vector hợp lệ), tuyệt đối không kèm GPA.
- Bản ghi thông báo mời ứng tuyển trong bảng thông báo.

**m. Điều kiện sau**
- Nếu gửi lời mời thành công, bảng thông báo phát sinh một bản ghi mới với tham số loại và tiêu đề bị hoán đổi và liên kết không tồn tại.

**n. Dữ liệu liên quan**
- Bảng `enterprise_topics`: đọc cột `skills_vector`, `enterprise_id`.
- Bảng `system_settings`: đọc khóa đồng thuận B2B theo từng sinh viên (`optin_b2b_candidate_{id}`).
- Bảng `users`, `user_skills`, `skills`: truy xuất thông tin hiển thị cơ bản và hồ sơ kỹ năng sinh viên.
- Bảng `notifications`: ghi thông báo lời mời ứng tuyển cho sinh viên.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc trực tiếp vào dữ liệu vị trí thực tập và vector kỹ năng sinh ra từ `FN-G05-02` (vốn đang thiếu ở điểm cuối chính thức).
- Liên kết tới trang hồ sơ cá nhân của sinh viên nơi sinh viên tự khai báo kỹ năng và cấu hình đồng thuận tuyển dụng.

**p. Kỹ thuật triển khai**
Dịch vụ tìm kiếm ứng viên đã được nâng cấp kiểm tra ngữ cảnh đại diện doanh nghiệp và chính sách đồng thuận ứng viên trước khi tính tương đồng Cosine trong PHP; tuy nhiên phần giao diện hiển thị vẫn sử dụng kịch bản truyền thống, thiếu cơ chế thoát ký tự an toàn, chưa tách biệt khỏi cấu trúc lỗi từ các giai đoạn phát triển trước và chưa được đồng bộ định dạng vector với luồng tạo đề tài thực tế.

**q. Ý nghĩa thực tiễn**
Trong ý tưởng thiết kế, chức năng giúp tự động hóa bước sàng lọc ứng viên ban đầu cho doanh nghiệp đối tác; nhưng ở trạng thái mã nguồn hiện hành, chuỗi sinh dữ liệu vector đầu vào bị đứt và nhiều lỗi giao diện cần xử lý trước khi công bố sử dụng chính thức.

**r. Trạng thái triển khai**
Đang triển khai hoặc chưa hoàn chỉnh

Mặc dù dịch vụ lõi tính tương đồng Cosine và chính sách kiểm tra đồng thuận ứng viên đã được viết và có kiểm thử đơn vị dành cho cơ chế đồng thuận, toàn bộ luồng vận hành thực tế vẫn chưa hoàn chỉnh: các vị trí thực tập tạo mới qua điểm cuối hoạt động không sinh vector kỹ năng nên dịch vụ tìm kiếm không khớp được dữ liệu; bộ điều khiển cũ tạo vector dạng từ điển không tương thích; trình xử lý gửi lời mời bỏ qua bước kiểm tra đồng thuận trên mã sinh viên mục tiêu, truyền ngược tham số dịch vụ thông báo và gán liên kết đích không tồn tại; đồng thời giao diện gắn nhãn mô hình và thống kê bịa (`Cosine Similarity v4.0`, `500+ Students`), gửi tên sinh viên ra ngoài và dính lỗi XSS.

**s. Bằng chứng mã nguồn**
- Giao diện tìm kiếm và gửi lời mời: `src/enterprise/talent-hunter.php` (dòng 1–308; dòng 33–57 xử lý `invite` không check `optin_b2b_candidate_{$studentId}`, đảo tham số `NotificationService::send()`, trỏ tới `student/topic_details.php` không tồn tại; dòng 103 bịa `"Cosine Similarity v4.0"` và `"500+ Students"`; dòng 143, 258–282 XSS ở PHP và Swal HTML; dòng 187, 266 gửi tên sang `ui-avatars.com`).
- Dịch vụ đối sánh: `src/services/AITalentHunterService.php` (dòng 1–125; dòng 50 đọc `skills_vector` yêu cầu vector mảng số thực và kiểm tra `optin_b2b_candidate_*`).
- Nguồn lệch vector đầu vào: `src/api/enterprise/topics.php` (không sinh `skills_vector`), `src/controllers/EnterpriseTopicController.php` (sinh vector giả lập cấu trúc khác).
- Kiểm thử liên quan: `src/tests/test_candidate_discovery_optin.php` (dòng 1–184).

---

## Tổng kết Nhóm 05 và Sai lệch Tài liệu ↔ Mã nguồn

### 1. Bảng tổng kết trạng thái triển khai Nhóm 05

| STT | Mã chức năng | Tên chức năng | Trạng thái triển khai | Tỷ trọng mức độ hoàn thiện |
| --- | --- | --- | --- | --- |
| 1 | `FN-G05-01` | Quản trị, xác thực doanh nghiệp và gán nhân sự đại diện | Đã triển khai nhưng còn hạn chế | Chạy được lõi phân quyền & quản lý; lỗi thông báo sai ID, thiếu kiểm tra tệp/mật khẩu cũ |
| 2 | `FN-G05-02` | Quản lý tin tuyển dụng và vị trí thực tập doanh nghiệp | Đã triển khai nhưng còn hạn chế | CRUD hoạt động; lệch enum `hidden`/`rejected`, thiếu khóa hạn nộp ở API, băm giả lập |
| 3 | `FN-G05-03` | Sinh viên ứng tuyển thực tập và doanh nghiệp xét duyệt hồ sơ | Đã triển khai nhưng còn hạn chế | Luồng `SqlEnterpriseInternshipWorkflow` ổn định nhưng giao diện DN lộ `gpa` và gọi `ui-avatars` |
| 4 | `FN-G05-04` | Quản lý, cấp phát và xác minh giấy giới thiệu thực tập | Đã triển khai nhưng còn hạn chế | PDF + QR offline + xác minh hash tốt; còn IDOR hủy/báo mất giấy người khác và DOM XSS |
| 5 | `FN-G05-05` | Tiếp nhận sinh viên qua mã QR, điểm danh và giám sát thực tập | Đang triển khai hoặc chưa hoàn chỉnh | QR onboarding thiếu auth/CSRF; cổng `scan_qr` đóng HTTP 403; modal nhắc nhở giả lập, đọc sai field |
| 6 | `FN-G05-06` | Chuyển đơn vị thực tập, phỏng vấn thôi việc và đình chỉ thực tập | Đang triển khai hoặc chưa hoàn chỉnh | `SuspendInternship` hỏng 100% do phụ thuộc đường kỷ luật đã ngắt; `change_company` sập enum 3/5 lý do |
| 7 | `FN-G05-07` | Đánh giá kết quả thực tập từ doanh nghiệp, con dấu và phản hồi chiều ngược | Đã triển khai nhưng còn hạn chế | Đánh giá DN và phản hồi chạy thật nhưng 5/6 lý do chiều ngược sai enum, XSS ở bảng phản hồi, 2 UI lệch nhau |
| 8 | `FN-G05-08` | Gợi ý ứng viên thông minh cho doanh nghiệp (AI Talent Hunter) | Đang triển khai hoặc chưa hoàn chỉnh | Đứt luồng tạo `skills_vector`, gửi lời mời bỏ qua check opt-in, trỏ trang 404 và bịa nhãn phiên bản |

Tổng số chức năng Nhóm 05: **8 chức năng** (`0` Đã triển khai và có bằng chứng hoạt động; `5` Đã triển khai nhưng còn hạn chế; `3` Đang triển khai hoặc chưa hoàn chỉnh).

### 2. Bảng sai lệch giữa Tài liệu hiện có và Mã nguồn thực tế

| Hạng mục đối chiếu | Khẳng định trong Tài liệu báo cáo / kiểm toán | Thực tế quan sát trực tiếp trong Mã nguồn | Phân loại sai lệch |
| --- | --- | --- | --- |
| `UC-ENT-04` (`USE_CASE_REGISTRY.md`) | Đánh dấu `IMPLEMENTED` tại `enterprise/scan_qr.php` | `src/enterprise/scan_qr.php:12` và `src/enterprise/api_process_checkin.php:11` bị chặn cứng HTTP 403 (`LEGACY_RESOURCE_ROUTE_UNAVAILABLE`); bảng `internship_checkins` không tồn tại trong `schema_canon_v3.sql` | Tài liệu đánh giá quá cao |
| `UC-ENT-07` (`USE_CASE_REGISTRY.md`) | Ghi tác nhân chính là `Student` trên `enterprise/evaluations.php` | `src/enterprise/evaluations.php` yêu cầu `checkRole(['enterprise'])` và `EnterpriseResourceAuthorization::context()` | Sai tác nhân sử dụng |
| `UC-ENT-09` (`USE_CASE_REGISTRY.md`) | Trỏ điểm vào chính tới `admin/verify_enterprises.php` | `src/admin/verify_enterprises.php:5-6` chuyển hướng ngay sang `admin/enterprises.php` (124 dòng còn lại là mã chết) | Lỗi định danh màn hình chính |
| `UC-ENT-01..09` (`USE_CASE_REGISTRY.md`) | Toàn bộ 9 ca sử dụng đều ghi `IMPLEMENTED` | Không tồn tại `src/modules/Enterprise/`; `SuspendInternship` hỏng 100%, nhiều trang còn vi phạm bảo mật/lệch enum như đã chỉ ra trong `11-ISSUE-REGISTRY.md` | Thiếu phân tầng trạng thái trung thực |
| `AUD-BE-04` (`11-ISSUE-REGISTRY.md`) | Xác định lỗi lệch `users.id` và `enterprises.id` tại `api_process_checkin.php` và thông báo admin | `api_process_checkin.php` đã được đóng chặn HTTP 403, nhưng mã nền bên dưới và `api/admin/enterprises.php:58-63`, `api/admin/audit_topic.php:39,41` vẫn chưa sửa | Đã chặn cổng nhưng lỗi gốc vẫn tồn tại |
| `AUD-ARCH-01`, `AUD-SEC-05..07`, `AUD-FE-12` (`11-ISSUE-REGISTRY.md`) | Liệt kê lỗi lộ GPA tại `applications.php`, IDOR `internship-letter.php`, thiếu auth `onboard_student.php`, Stored XSS `reviews.php`, gọi `ui-avatars.com` | Toàn bộ 5 nhóm vấn đề trên vẫn hiện hữu nguyên vẹn trong mã nguồn tại thời điểm khảo sát | Vấn đề đã xác nhận chưa được khắc phục |
