# Nhóm 04: Đăng ký và phân bổ đề tài

Tài liệu này phân tích đầy đủ đặc tả nghiệp vụ, quy trình xử lý, quy tắc ràng buộc, mô hình dữ liệu và thực trạng triển khai của 5 chức năng thuộc **Nhóm 04: Đăng ký và phân bổ đề tài** trên hệ thống **Smart-Thesis**, đối chiếu trực tiếp từ mã nguồn hiện hành và lược đồ cơ sở dữ liệu chuẩn hóa phiên bản 3.

---

### 8.1. Đăng ký nguyện vọng và theo dõi trạng thái hồ sơ

**a. Mã chức năng**
- `FN-G04-01`: Đăng ký nguyện vọng và theo dõi trạng thái hồ sơ
  - `FN-G04-01.1`: Sinh viên gửi đăng ký đề tài nội bộ với kiểm soát tranh chấp đồng thời
  - `FN-G04-01.2`: Theo dõi trạng thái hồ sơ đăng ký theo quy trình 3 giai đoạn và tiến độ 10 tuần
  - `FN-G04-01.3`: Đối chiếu thực tế mô hình đăng ký đơn lẻ so với thiết kế bảng nguyện vọng đa thứ tự

**b. Mô tả chức năng**
Chức năng cho phép sinh viên chọn và gửi hồ sơ đăng ký tham gia một đề tài nội bộ đang mở từ danh mục đề tài, đồng thời theo dõi toàn bộ trạng thái hồ sơ cá nhân tại một bảng điều khiển trung tâm (trạng thái xét duyệt giảng viên, trạng thái đề cương, trạng thái sản phẩm cuối kỳ, thông tin thực tập doanh nghiệp nếu có, tiến độ 10 tuần và các nút dẫn hướng đổi tên đề tài, chuyển giảng viên hoặc xin rút đăng ký).

**c. Mục đích**
- Bảo đảm phân phối công bằng số chỗ trống của từng đề tài và định mức giảng viên trong môi trường nhiều sinh viên đăng ký đồng thời.
- Giúp sinh viên nắm rõ tình trạng hiện tại của hồ sơ khóa luận hoặc thực tập tại từng mốc giai đoạn.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (`student`).
- **Tác nhân phụ**: Phân hệ Học vụ (kiểm tra đợt mở và điều kiện làm khóa luận), Phân hệ Đề tài (cung cấp thông tin đề tài, sức chứa và màu bìa).
- **Trách nhiệm từng bên**:
  - Sinh viên chọn đề tài phù hợp năng lực từ danh mục để gửi yêu cầu đăng ký và theo dõi phản hồi.
  - Hệ thống kiểm tra cửa sổ đợt đăng ký, điều kiện học vụ, tình trạng đăng ký hiện tại, khóa tranh chấp đồng thời trên sức chứa đề tài và hạn mức giảng viên trước khi lưu đăng ký chờ duyệt.

**e. Điều kiện trước**
- Sinh viên đã đăng nhập hợp lệ.
- Hiện đang có ít nhất một đợt đăng ký học vụ ở trạng thái mở (`open`).
- Đề tài được chọn đang mở nhận đăng ký (`open`), đã được phê duyệt (`approved`) và chưa bị xóa mềm.
- Sinh viên chưa có bất kỳ hồ sơ đăng ký nào đang ở trạng thái chờ duyệt (`pending`) hoặc đã được phê duyệt (`approved`).
- Nếu đề tài thuộc loại Khóa luận tốt nghiệp, sinh viên phải đạt điều kiện làm khóa luận từ phân hệ Học vụ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `topic_id` | Số nguyên dương | Có (khi đăng ký mới) | Biểu mẫu POST gửi từ danh mục hoặc trang đăng ký | Tồn tại đề tài mở và đã duyệt | Mã đề tài sinh viên đăng ký thực hiện |
| `student_id` | Số nguyên dương | Có | Phiên đăng nhập máy chủ | Sinh viên hợp lệ, chưa có đăng ký hoạt động | Định danh sinh viên thực hiện đăng ký |
| `csrf_token` | Chuỗi ký tự | Có | Phiên làm việc và trường ẩn POST | Bắt buộc kiểm tra tập trung trước khi xử lý POST | Bảo vệ chống giả mạo gửi đăng ký |

**g. Quy trình nghiệp vụ**
1. Khi sinh viên gửi yêu cầu đăng ký một đề tài (qua phương thức POST), hệ thống kiểm tra phiên đăng nhập sinh viên, xác thực `csrf_token` qua trình quản lý CSRF tập trung và gọi Use Case đăng ký đề tài qua cầu nối Đăng ký.
2. Ở tầng ứng dụng, Use Case lần lượt kiểm tra: (a) đợt đăng ký học vụ đang mở qua cổng Học vụ; (b) đề tài tồn tại, đang ở trạng thái mở và đã phê duyệt qua cổng Đề tài; (c) nếu là đề tài Khóa luận tốt nghiệp thì sinh viên phải đạt điều kiện khóa luận; (d) sinh viên chưa có đăng ký nào đang hoạt động.
3. Để chống điều kiện tranh chấp đồng thời (race condition) khi hai sinh viên cùng đăng ký slot cuối cùng, hệ thống mở giao dịch cơ sở dữ liệu và thực hiện khóa đọc ghi mức hàng (`FOR UPDATE`): khóa kiểm tra hồ sơ hoạt động của sinh viên, khóa đếm số lượng slot đã chiếm (`pending` và `approved`) trên đề tài đích so với số chỗ tối đa, và khóa đếm tổng sinh viên hiện có của giảng viên so với định mức tối đa của giảng viên.
4. Nếu mọi giới hạn đều thỏa mãn, hệ thống khởi tạo thực thể đăng ký ở trạng thái chờ duyệt (`pending`), tự động gắn màu bìa theo loại đề tài (`green` hoặc `blue`) và lưu vào bảng đăng ký (quản lý chặt 10 cột lõi đăng ký, không chạm vào 19 cột hạ lưu thuộc đề cương/bảo vệ). **Lưu ý**: Lệnh lưu đăng ký hiện bỏ qua mã đợt (`round_id = NULL`).
5. Ở giao diện theo dõi trạng thái hồ sơ, hệ thống tải bản ghi đăng ký mới nhất kèm thông tin giảng viên, đề tài và hợp đồng thực tập (nếu là thực tập). Nếu chưa có đăng ký, hiển thị nút quay lại danh mục đề tài. Nếu có đăng ký, hiển thị thẻ tổng quan 3 giai đoạn (Sàng lọc & Duyệt, Nội dung & Đề cương, Sản phẩm & Bảo vệ), thanh tiến độ 10 tuần, liên kết đổi tên/chuyển giảng viên (cho phép mở nếu ngày bắt đầu trống hoặc trong vòng 28 ngày từ ngày bắt đầu) và cổng nộp đề cương.
6. **Sai lệch mô hình dữ liệu với thiết kế nguyện vọng**: Lược đồ cơ sở dữ liệu có bảng riêng cho danh sách nguyện vọng ưu tiên theo thứ tự (`preferences`), nhưng khảo sát toàn bộ mã nguồn khẳng định bảng này hoàn toàn không được bất kỳ màn hình hay API nào đọc hoặc ghi ở runtime; sinh viên thực tế chỉ gửi đơn trực tiếp vào bảng đăng ký.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Chọn đề tài trên danh mục và gửi yêu cầu POST đăng ký | Kiểm tra mã CSRF bắt buộc và tiếp nhận `topic_id` tại điểm vào hồ sơ đăng ký |
| 2 | Hệ thống | Kiểm tra đợt đăng ký đang mở, trạng thái mở của đề tài và điều kiện khóa luận | Xác thực các điều kiện nghiệp vụ đầu vào qua cổng Học vụ và Đề tài |
| 3 | Hệ thống | Mở giao dịch kèm khóa mức hàng (`FOR UPDATE`) kiểm tra trùng đăng ký, chỗ trống đề tài và hạn mức giảng viên | Nếu hợp lệ, ghi bản ghi đăng ký ở trạng thái `pending` vào bảng đăng ký |
| 4 | Sinh viên | Mở trang hồ sơ đăng ký cá nhân để theo dõi tiến trình | Hiển thị trạng thái phê duyệt, giai đoạn đề cương, sản phẩm, nút đổi/chuyển đề tài hoặc xin hủy |

**i. Luồng thay thế**
- **A1 — Truy cập trực tiếp xem hồ sơ khi chưa có đăng ký**: Hiển thị trạng thái trống kèm nút dẫn hướng tới trang tra cứu danh mục đề tài.
- **A2 — Tra cứu trạng thái qua Use Case đọc có chống IDOR**: Use Case đọc trạng thái đăng ký chỉ cho phép chính sinh viên sở hữu hoặc cán bộ có thẩm quyền truy xuất thông tin đăng ký.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Đợt đóng, hết chỗ đề tài hoặc đầy định mức giảng viên)**: Từ chối đăng ký ngay trong giao dịch khóa hàng và hoàn tác an toàn không cho vượt sức chứa.
- **E2 (Có bằng chứng mã nguồn — Tranh chấp đồng thời ở slot cuối)**: Với hai yêu cầu đồng thời trên đề tài có tối đa 1 chỗ trống, khóa mức hàng đảm bảo chỉ duy nhất một sinh viên đăng ký thành công, yêu cầu còn lại bị từ chối.
- **E3 (Đã khắc phục P0 — Từ chối POST thiếu/sai CSRF)**: Nhánh POST đăng ký đề tài của sinh viên đã áp dụng xác thực CSRF tập trung; mọi yêu cầu thiếu hoặc sai token bị chặn ở HTTP 403.
- **E4 (Khoảng trống chức năng — Bảng `preferences` không được sử dụng)**: Hệ thống chưa triển khai giao diện xếp thứ tự nhiều nguyện vọng `1, 2, 3...` vào bảng `preferences` dù bảng này tồn tại trong lược đồ V3.

**k. Quy tắc nghiệp vụ**
- `BR-G04-01`: Chỉ được đăng ký đề tài khi có đợt đăng ký học vụ đang mở (`open`) và đề tài ở trạng thái mở nhận đăng ký và đã phê duyệt.
- `BR-G04-02`: Sinh viên chỉ được giữ tối đa một bản ghi đăng ký đang hoạt động (`pending` hoặc `approved`) tại một thời điểm; tuy nhiên việc chưa có giao diện bảng nguyện vọng làm mất khả năng xếp nhiều nguyện vọng song song cho sinh viên trước giờ chốt đợt.
- `BR-G04-03`: Kiểm tra số chỗ trống đề tài và định mức hướng dẫn giảng viên phải đặt trong giao dịch sử dụng khóa bi quan mức hàng (`FOR UPDATE`).
- `BR-G04-04` (**Còn hạn chế gán mã đợt**): Kiểm tra CSRF cho yêu cầu POST đăng ký đã được hoàn thiện (P0); vẫn cần gán mã đợt hiện hành vào trường `round_id` của bản ghi đăng ký.

**l. Dữ liệu đầu ra**
- Bản ghi đăng ký mới ở trạng thái `pending` trong bảng đăng ký kèm màu bìa được gán tự động.
- Thông báo kết quả thành công/thất bại qua flash message và giao diện tổng quan trạng thái hồ sơ.

**m. Điều kiện sau**
- **Khi thành công**: Đơn đăng ký mới xuất hiện trong hàng chờ duyệt của giảng viên hướng dẫn (`FN-G04-02`) và giao diện theo dõi của sinh viên.
- **Khi thất bại**: Không có thay đổi nào được ghi vào bảng đăng ký; giao dịch được hoàn tác nếu khóa kiểm tra slot hoặc hạn mức thất bại.

**n. Dữ liệu liên quan**
- Bảng `registrations`: khóa chính `id`; khóa ngoại `student_id` -> `users(id)`, `topic_id` -> `topics(id)`, `lecturer_id` -> `users(id)`, `round_id` -> `registration_rounds(id)` (hiện ghi `NULL`), tổ hợp `(topic_id, round_id)` -> `topic_offerings(topic_id, round_id)`.
- Bảng `preferences`: khóa chính `id`; khóa ngoại `user_id` -> `users(id)` — tồn tại trong lược đồ V3 nhưng hoàn toàn chưa sử dụng trong ứng dụng.
- Bảng `topics`, `users`, `registration_rounds`, `submissions`: phục vụ kiểm tra trạng thái, điều kiện và hiển thị tiến độ.

**o. Mối liên hệ với các chức năng khác**
- Nhận lựa chọn đề tài từ `FN-G03-03` và ràng buộc điều kiện từ `FN-G02-01`, `FN-G02-02`, `FN-G02-03`.
- Khởi đầu chuỗi nghiệp vụ cho `FN-G04-02` (Giảng viên duyệt), `FN-G04-04` (Phân bổ cuối đợt), `FN-G03-06` (Đổi/chuyển đề tài), `FN-G04-05` (Hủy đăng ký) và các phân hệ nộp đề cương/báo cáo ở Nhóm 06–08.

**p. Kỹ thuật triển khai**
- Tầng ứng dụng sử dụng kiểm tra điều kiện qua các cổng Gateway tách biệt (Học vụ, Đề tài) và thực thi khóa bi quan `FOR UPDATE` trong giao dịch cơ sở dữ liệu nhằm loại bỏ hoàn toàn race condition.
- Thực thể miền đăng ký kiểm soát chặt phạm vi 10 cột lõi thuộc phân hệ Đăng ký, ngăn ghi đè vô ý lên dữ liệu đề cương và bảo vệ.

**q. Ý nghĩa thực tiễn**
- Đảm bảo tính nhất quán dữ liệu và chống quá tải đề tài ngay cả khi hàng loạt sinh viên cùng bấm đăng ký vào thời điểm cao điểm (đã kiểm chứng bằng kiểm thử đa tiến trình).
- Sau khi đã vá bảo vệ CSRF ở cổng đăng ký sinh viên, hai vấn đề còn cần hoàn thiện là điền `round_id` của đợt hiện hành và triển khai luồng xếp nhiều nguyện vọng thực thụ vào bảng `preferences` nếu muốn tận dụng đầy đủ sức mạnh của thuật toán Gale–Shapley.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Lõi nghiệp vụ đăng ký đề tài có khóa giao dịch `FOR UPDATE` chống tranh chấp slot/định mức đã hoạt động vững chắc, đồng thời điểm vào POST đăng ký của sinh viên đã được bổ sung xác thực CSRF chuẩn và đọc ghi đè hạn nộp đề cương cá nhân từ bảng cấu hình hệ thống. Hạn chế còn lại: (1) bảng nguyện vọng đa thứ tự (`preferences`) tồn tại trong CSDL nhưng chưa được cài đặt sử dụng ở tầng trình diễn hay ứng dụng; (2) bản ghi đăng ký mới bỏ trống trường mã đợt (`round_id = NULL`).

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/my-registration.php` (bắt buộc `CsrfManager::validateToken()` trước xử lý POST, tra cứu `outline_deadline_reg_<id>` tại `system_settings`, giao diện theo dõi 3 giai đoạn).
- Cầu nối, Ứng dụng, Miền & Hạ tầng: `src/modules/Registration/Presentation/RegistrationBridge.php`, `src/modules/Registration/Application/RegisterTopic.php` (dòng 1–139), `src/modules/Registration/Application/GetStudentRegistration.php` (dòng 1–66), `src/modules/Registration/Domain/Registration.php` (dòng 1–200), `src/modules/Registration/Infrastructure/SqlRegistrationRepository.php` (dòng 1–263 với các hàm `FOR UPDATE`).
- Bảng dữ liệu: `registrations`, `preferences` (không có call site runtime), `topics`, `users`, `registration_rounds`, `system_settings`.
- Kiểm thử liên quan: `src/tests/test_registration_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS), `src/tests/test_qa0_concurrency_race.php` (Case 1 Topic Capacity Limit Race PASS), `src/tests/test_qa0_thesis_e2e.php` (FAIL ở bước chấm điểm sau cùng do `POLICY_PENDING`).

---

### 8.2. Giảng viên xét duyệt/từ chối hồ sơ đăng ký trực tiếp

**a. Mã chức năng**
- `FN-G04-02`: Giảng viên xét duyệt/từ chối hồ sơ đăng ký trực tiếp
  - `FN-G04-02.1`: Giảng viên phê duyệt hồ sơ đăng ký kèm kiểm tra lại slot/hạn mức và triệt tiêu đơn trùng
  - `FN-G04-02.2`: Giảng viên từ chối hồ sơ đăng ký kèm lý do bắt buộc

**b. Mô tả chức năng**
Chức năng cho phép giảng viên xem danh sách các hồ sơ sinh viên đăng ký trực tiếp vào đề tài của mình (và đơn thực tập doanh nghiệp liên kết cần giảng viên xác nhận hướng dẫn), tiến hành phê duyệt tiếp nhận hướng dẫn hoặc từ chối kèm lý do giải trình rõ ràng.

**c. Mục đích**
- Trao quyền chủ động chuyên môn cho giảng viên trong việc lựa chọn, chấp thuận sinh viên phù hợp cho đề tài của mình.
- Tự động làm sạch các nguyện vọng chờ khác của sinh viên ngay khi giảng viên phê duyệt nhằm giữ chặt bất biến mỗi sinh viên chỉ thuộc về một đề tài duy nhất (`INV-REG-07`).

**d. Tác nhân tham gia**
- **Tác nhân chính**: Giảng viên (`lecturer`).
- **Tác nhân phụ**: Sinh viên (nhận thông báo trong ứng dụng và email kết quả duyệt), Phân hệ Nộp bài (tự động khởi tạo sẵn khung báo cáo tuần khi đơn được duyệt).
- **Trách nhiệm từng bên**:
  - Giảng viên rà soát thông tin sinh viên đăng ký và thực hiện phê duyệt hoặc nhập lý do từ chối.
  - Hệ thống kiểm tra CSRF, quyền sở hữu giảng viên, khóa hàng `FOR UPDATE` xác minh sức chứa đề tài và định mức giảng viên tại thời điểm duyệt, triệt tiêu các đơn chờ khác của sinh viên, khởi tạo báo cáo tuần và thông báo tới sinh viên.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập với vai trò giảng viên và là giảng viên hướng dẫn được gán trên bản ghi đăng ký (hoặc có cờ quyền quản trị tương ứng).
- Hồ sơ đăng ký đang ở trạng thái chờ duyệt (`pending`).
- Đề tài chưa vượt quá số lượng tối đa và giảng viên chưa vượt định mức hướng dẫn tại thời điểm phê duyệt.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `reg_id` | Số nguyên dương | Có | Biểu mẫu POST cổng giảng viên | Đăng ký tồn tại ở trạng thái `pending` và thuộc giảng viên thao tác | Mã hồ sơ đăng ký cần xét duyệt |
| `action` | Chuỗi liệt kê | Có | Biểu mẫu POST cổng giảng viên | `approve` hoặc `reject` | Quyết định chấp thuận hoặc từ chối hướng dẫn |
| `rejection_reason` | Văn bản (`text`) | Có (khi từ chối) | Biểu mẫu POST cổng giảng viên | Bắt buộc không rỗng khi chọn `reject` | Lý do giảng viên từ chối tiếp nhận sinh viên |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Kiểm tra bắt buộc qua trình quản lý CSRF | Bảo vệ chống giả mạo thao tác duyệt/từ chối |

**g. Quy trình nghiệp vụ**
1. Giảng viên truy cập màn hình xét duyệt đăng ký; hệ thống sinh mã CSRF an toàn và tải danh sách hồ sơ `pending` của giảng viên đó.
2. Khi giảng viên nhấn phê duyệt hoặc từ chối (có nhập lý do), máy chủ kiểm tra mã CSRF hợp lệ trước khi gọi Use Case tương ứng qua cầu nối Đăng ký.
3. **Luồng phê duyệt**:
   - Use Case tải đăng ký và kiểm tra quyền sở hữu của giảng viên (chống IDOR) cùng trạng thái `pending`.
   - Mở giao dịch cơ sở dữ liệu, khóa mức hàng (`FOR UPDATE`) để đếm lại số chỗ đang chiếm của đề tài và số sinh viên hiện tại của giảng viên nhằm ngăn vượt trần khi duyệt đồng thời hai sinh viên cuối.
   - Chuyển thực thể đăng ký sang `approved`, ghi nhận `approved_at` và `start_date`, rồi lưu vào cơ sở dữ liệu (chỉ chạm 10 cột lõi đăng ký).
   - Thực thi quy tắc bất biến `INV-REG-07`: tự động chuyển toàn bộ các bản đăng ký `pending` khác của cùng sinh viên sang `rejected` kèm lý do trúng tuyển ở đơn hiện tại.
   - Hoàn tất giao dịch; phía giao diện giảng viên tiếp tục gọi cầu nối Nộp bài để khởi tạo bộ khung báo cáo hàng tuần cho sinh viên, gửi thông báo trong hệ thống và gửi email thông báo tới sinh viên.
4. **Luồng từ chối**:
   - Use Case kiểm tra lý do từ chối không rỗng, kiểm tra quyền sở hữu và trạng thái `pending`, mở giao dịch cập nhật trạng thái `rejected` kèm lý do và gửi thông báo tới sinh viên.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giảng viên | Mở màn hình hồ sơ đăng ký chờ duyệt | Sinh mã CSRF hợp lệ và hiển thị danh sách sinh viên đăng ký vào đề tài của giảng viên |
| 2 | Giảng viên | Chọn Phê duyệt hoặc Từ chối (nhập lý do) và gửi POST | Kiểm tra vai trò giảng viên và xác thực `csrf_token` |
| 3 | Hệ thống | Kiểm tra sở hữu IDOR và mở giao dịch khóa hàng (`FOR UPDATE`) kiểm tra lại slot/định mức | Chuyển trạng thái sang `approved` (gán `approved_at`, `start_date`) hoặc `rejected` |
| 4 | Hệ thống (khi duyệt) | Triệt tiêu mọi đơn `pending` khác của sinh viên; khởi tạo khung báo cáo tuần và phát thông báo + email | Hoàn tất giao dịch và cập nhật trạng thái thành công lên giao diện giảng viên |

**i. Luồng thay thế**
- **A1 — Xét duyệt tiếp nhận thực tập doanh nghiệp B2B**: Trên cùng màn hình quản lý đăng ký, giảng viên cũng có thể xử lý hành động xác nhận đồng hành hướng dẫn học thuật cho đơn ứng tuyển doanh nghiệp (`action_b2b`) với bảo vệ CSRF đầy đủ.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Giảng viên thao tác trên đơn không thuộc quyền sở hữu**: Use Case từ chối ngay với lỗi bảo vệ IDOR.
- **E2 (Có bằng chứng mã nguồn) — Đề tài hết chỗ hoặc giảng viên hết chỉ tiêu ngay trước lúc bấm duyệt**: Giao dịch khóa mức hàng phát hiện đầy chỗ, hoàn tác giao dịch và báo lỗi rõ ràng.
- **E3 (Có bằng chứng mã nguồn) — Từ chối không nhập lý do hoặc đơn không ở trạng thái chờ**: Trả thông báo lỗi dữ liệu đầu vào hoặc sai trạng thái vòng đời.

**k. Quy tắc nghiệp vụ**
- `BR-G04-05`: Chỉ giảng viên hướng dẫn sở hữu đề tài đăng ký (hoặc quản trị viên có cờ ủy quyền hợp lệ) mới được duyệt/từ chối hồ sơ đó.
- `BR-G04-06` (`INV-REG-07`): Phê duyệt một đơn đăng ký phải tự động từ chối tất cả các đơn `pending` khác của cùng sinh viên trong cùng giao dịch nguyên tử.
- `BR-G04-07`: Khi phê duyệt thành công, kiểm tra lại slot đề tài và hạn mức giảng viên dưới khóa `FOR UPDATE`, ghi nhận dấu mốc `approved_at` và `start_date`, không ghi đè dữ liệu hạ lưu của đề cương hoặc bảo vệ.

**l. Dữ liệu đầu ra**
- Bản ghi đăng ký chuyển sang `approved` (kèm `approved_at`, `start_date`) hoặc `rejected` (kèm `rejection_reason`).
- Các bản ghi đăng ký `pending` khác của cùng sinh viên chuyển sang `rejected`.
- Các bản ghi khung báo cáo tuần khởi tạo mới, thông báo trong ứng dụng và email gửi tới sinh viên.

**m. Điều kiện sau**
- **Khi thành công**: Sinh viên chính thức bắt đầu giai đoạn làm đề tài/nộp đề cương với giảng viên đã duyệt; các slot đề tài được cập nhật chính xác.
- **Khi thất bại**: Giao dịch hoàn tác sạch; trạng thái đơn đăng ký giữ nguyên `pending`.

**n. Dữ liệu liên quan**
- Bảng `registrations`: khóa chính `id`; khóa ngoại `student_id`, `topic_id`, `lecturer_id`; cập nhật `status`, `approved_at`, `start_date`, `rejection_reason`.
- Bảng `topics` và `users`: truy vấn khóa đếm slot và `max_students_quota`.
- Bảng `weekly_reports`, `notifications`: khởi tạo khung báo cáo tuần và lưu thông báo.

**o. Mối liên hệ với các chức năng khác**
- Nhận đầu vào trực tiếp từ `FN-G04-01` và các đề tài đề xuất đã duyệt từ `FN-G03-04`.
- Mở khóa bước nộp đề cương ở Nhóm 06, báo cáo tuần ở Nhóm 07, ghi nhận bắt đầu dự án ở `FN-G04-03` và giải phóng hàng chờ cho phân bổ tự động ở `FN-G04-04`.

**p. Kỹ thuật triển khai**
- Sử dụng mẫu Use Case độc lập trong Clean Architecture với khóa bi quan `FOR UPDATE` ở mức kho lưu trữ SQL và bảo vệ giao dịch nguyên tử.
- Kiểm tra CSRF chặt chẽ qua lớp quản lý bảo mật tập trung trước khi gọi vào cầu nối trình diễn và tích hợp chuỗi sự kiện nối tiếp sang phân hệ Nộp bài qua cầu nối công khai.

**q. Ý nghĩa thực tiễn**
- Là một trong những chức năng hoàn thiện nhất của phân hệ Đăng ký, đảm bảo đồng thời an toàn bảo mật (CSRF, IDOR), tính toàn vẹn giao dịch (khóa `FOR UPDATE`, `INV-REG-07`) và liên thông quy trình sang phân hệ theo dõi tiến độ.

**r. Trạng thái triển khai**
`Đã triển khai và có bằng chứng hoạt động`
Chức năng đã hoàn thiện từ giao diện giảng viên (có kiểm tra vai trò và CSRF đầy đủ) đến tầng ứng dụng/miền/hạ tầng với giao dịch nguyên tử, khóa mức hàng `FOR UPDATE`, chống IDOR, tự động triệt tiêu nguyện vọng trùng lặp (`INV-REG-07`), khởi tạo báo cáo tuần và thông báo tới sinh viên; đã được chứng minh hoạt động qua bộ kiểm thử module Đăng ký và bộ kiểm thử đầu-cuối.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/lecturer/registrations.php` (dòng 1–220: `CsrfManager::generateToken()` và `validateToken()`, gọi `RegistrationBridge`, `SubmissionBridge::initializeWeeklyReports`, `NotificationService`, `MailService::send`).
- Cầu nối, Ứng dụng, Miền & Hạ tầng: `src/modules/Registration/Presentation/RegistrationBridge.php` (dòng 1–317), `src/modules/Registration/Application/ApproveRegistration.php` (dòng 1–120), `src/modules/Registration/Application/RejectRegistration.php` (dòng 1–78), `src/modules/Registration/Domain/Registration.php`, `src/modules/Registration/Infrastructure/SqlRegistrationRepository.php` (`FOR UPDATE`, `rejectOtherPendingRegistrations`).
- Bảng dữ liệu: `registrations`, `topics`, `users`, `weekly_reports`, `notifications`.
- Kiểm thử liên quan: `src/tests/test_registration_module.php`, `src/tests/test_qa0_thesis_e2e.php`.

---

### 8.3. Giám sát đăng ký, ghi nhận bắt đầu đề tài, chuyển người hướng dẫn và kết thúc hướng dẫn

**a. Mã chức năng**
- `FN-G04-03`: Giám sát đăng ký, ghi nhận bắt đầu đề tài, chuyển người hướng dẫn và kết thúc hướng dẫn
  - `FN-G04-03.1`: Giáo vụ/Quản trị viên theo dõi danh sách đăng ký và xác nhận bản mềm/cứng hành chính
  - `FN-G04-03.2`: Ghi nhận bắt đầu thực hiện đề tài trong giao dịch duyệt đề cương
  - `FN-G04-03.3`: Trưởng khoa điều chuyển cưỡng bức giảng viên hướng dẫn trong tình huống nhân sự khẩn cấp
  - `FN-G04-03.4`: Giảng viên chấm dứt quyền hướng dẫn an toàn (hủy mềm)

**b. Mô tả chức năng**
Chức năng tổng hợp bốn nghiệp vụ quản trị vòng đời sau khi sinh viên có hồ sơ đăng ký: (1) quản trị viên và giáo vụ giám sát toàn bộ bảng đăng ký trong học kỳ; (2) hệ thống ghi nhận dấu mốc bắt đầu dự án khi đề cương được thông qua; (3) Trưởng khoa thực hiện điều chuyển cưỡng bức nhóm sinh viên từ một giảng viên gặp sự cố (nghỉ phép dài hạn, công tác đột xuất) sang giảng viên thay thế; (4) giảng viên chủ động chấm dứt hướng dẫn một sinh viên bằng cơ chế hủy mềm bảo toàn lịch sử.

**c. Mục đích**
- Đảm bảo tính liên tục trong hướng dẫn khi có biến động nhân sự giảng viên, đồng thời thay thế hoàn toàn các thao tác xóa vật lý nguy hiểm trước đây bằng hủy mềm có ghi vết kiểm toán.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`), Giảng viên (`lecturer`).
- **Tác nhân phụ**: Sinh viên (đối tượng chịu tác động thay đổi cố vấn hoặc chấm dứt hướng dẫn), Phân hệ Nộp bài (kích hoạt ghi nhận bắt đầu dự án), Phân hệ Bảo vệ (xử lý trạng thái bản mềm/cứng).
- **Trách nhiệm từng bên**:
  - Giáo vụ giám sát tiến độ nộp bản mềm/cứng hành chính trên bảng đăng ký.
  - Trưởng khoa chọn giảng viên nguồn, chọn danh sách sinh viên cần bàn giao và chỉ định giảng viên đích.
  - Giảng viên kích hoạt chấm dứt hướng dẫn cho sinh viên mình phụ trách nếu có vi phạm hoặc rút lui.
  - Hệ thống kiểm tra phân quyền từng vai trò, thực hiện nhân bản đề tài sang giảng viên mới hoặc hủy mềm trong giao dịch và ghi nhật ký kiểm toán.

**e. Điều kiện trước**
- Người dùng đã đăng nhập đúng cổng vai trò (`admin`/`secretary` cho giám sát, `dean` cho điều chuyển khẩn cấp, `lecturer` cho chấm dứt hướng dẫn).
- Để ghi nhận bắt đầu hoặc chấm dứt hướng dẫn: hồ sơ đăng ký phải đang ở trạng thái `approved`.
- Để điều chuyển giảng viên không bật chế độ cưỡng ép vượt định mức: giảng viên đích phải còn chỉ tiêu trống.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `source_id` | Số nguyên dương | Có (bước 1 điều chuyển) | Tham số GET trên URL cổng Trưởng khoa | Giảng viên đang hoạt động | Mã giảng viên nguồn cần chuyển sinh viên đi |
| `target_lecturer_id` | Số nguyên dương | Có (khi điều chuyển) | Biểu mẫu POST cổng Trưởng khoa | Khác giảng viên nguồn; thuộc giảng viên đang hoạt động | Mã giảng viên đích tiếp nhận hướng dẫn |
| `reg_ids` | Mảng số nguyên dương | Có (khi điều chuyển) | Checkbox POST cổng Trưởng khoa | Danh sách ID đăng ký thuộc giảng viên nguồn đang `approved` | Danh sách hồ sơ sinh viên được thuyên chuyển |
| `force_quota` | Boolean (`0`/`1`) | Không | Checkbox POST cổng Trưởng khoa | Cho phép bỏ qua kiểm tra định mức giảng viên đích | Cờ cưỡng bức vượt định mức trong ca khẩn cấp |
| `reg_id`, `cancel_guidance` | Số nguyên dương / Cờ | Có (khi dừng hướng dẫn) | Biểu mẫu POST cổng giảng viên | Đăng ký thuộc chính giảng viên thao tác và đang `approved` | Định danh đăng ký cần chấm dứt hướng dẫn |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Hợp lệ theo trình quản lý CSRF (đang bị vỡ HTML trên form điều chuyển) | Bảo vệ thao tác điều chuyển và chấm dứt hướng dẫn |

**g. Quy trình nghiệp vụ**
1. **Giám sát đăng ký**: Giáo vụ/Quản trị viên mở bảng tổng hợp toàn bộ đăng ký kèm thống kê số tổng, chờ duyệt và đã duyệt, hỗ trợ bật/tắt xác nhận bản mềm và số lượng bản cứng qua AJAX có CSRF. Tuy nhiên, nút "Xuất Toàn bộ (Excel)" trên thanh tiêu đề chỉ là nút giao diện tĩnh, không gắn kịch bản xử lý tải tệp.
2. **Ghi nhận bắt đầu đề tài**: Khi phân hệ Nộp bài phê duyệt đề cương trong giao dịch, nó gọi Use Case ghi nhận bắt đầu dự án thông qua cầu nối Đăng ký để cùng tham gia giao dịch (không tự commit riêng). Use Case khóa bản ghi (`FOR UPDATE`), xác nhận đăng ký đang `approved` và đúng quyền giảng viên (hoặc quản trị/trưởng khoa), rồi ghi nhận ngày bắt đầu.
3. **Chấm dứt hướng dẫn**: Giảng viên mở màn hình quản lý sinh viên của mình, bấm nút hủy quyền hướng dẫn gửi POST kèm CSRF hợp lệ. Use Case kiểm tra quyền sở hữu (IDOR), xác nhận đăng ký đang `approved`, chuyển đăng ký sang trạng thái `cancelled` (hủy mềm thay cho lệnh xóa bản ghi trước đây), gửi thông báo cho sinh viên và ghi nhật ký kiểm toán.
4. **Điều chuyển giảng viên hướng dẫn (nhiều lỗi tích hợp nghiêm trọng đã phát hiện)**:
   - Trưởng khoa chọn giảng viên nguồn ở Bước 1 (GET), rồi ở Bước 2 chọn giảng viên đích, tích các sinh viên cần chuyển và nhấn nút thực hiện.
   - **Lỗi vỡ thẻ biểu mẫu HTML làm hỏng CSRF**: Tại giao diện Trưởng khoa, chuỗi thuộc tính đích gửi biểu mẫu (`action`) trên thẻ mở biểu mẫu quên đóng dấu ngoặc kép trước khi chèn trường ẩn CSRF, dẫn tới trường ẩn bị nuốt vào thuộc tính URL và đẩy CSRF ra ngoài biểu mẫu hợp lệ, gây lỗi bảo mật CSRF khi gửi từ trình duyệt.
   - Giao diện gọi qua dịch vụ chuyển giao cũ (adapter gán mã người thực hiện `actorId = 0`), dịch vụ này chuyển vào Use Case điều chuyển giảng viên.
   - **Sai lệch tính hạn mức và lỗi giá trị trạng thái đề tài**: Trong kho lưu trữ điều chuyển giảng viên, hàm kiểm tra sức chứa không đọc cột định mức cá nhân của giảng viên mà lại gán cứng công thức chuỗi học hàm (`PGS`/`TS` nhận 6, `GS` nhận 9, còn lại 3); khi nhân bản đề tài gốc sang giảng viên mới, câu lệnh chèn đề tài gán giá trị `'approved'` vào cột trạng thái mở/đóng vốn trong lược đồ V3 chỉ chấp nhận hai giá trị `'open'` hoặc `'closed'`, tiềm ẩn lỗi cắt dữ liệu hoặc sập truy vấn ở chế độ MySQL nghiêm ngặt; đồng thời nhật ký kiểm toán gán cứng địa chỉ IP cục bộ `127.0.0.1` và truyền `actorId = 0` không hợp lệ cho khóa ngoại người dùng.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giáo vụ / Giảng viên / Trưởng khoa | Mở trang giám sát đăng ký, danh sách sinh viên hoặc trang thuyên chuyển | Tải dữ liệu hồ sơ đăng ký thuộc phạm vi quyền hạn của từng vai trò |
| 2 | Giảng viên | Gửi POST chấm dứt quyền hướng dẫn kèm CSRF | Kiểm tra CSRF, IDOR, trạng thái `approved`; hủy mềm thành `cancelled`, thông báo và ghi vết |
| 3 | Phân hệ Nộp bài (tự động) | Gọi Use Case ghi nhận bắt đầu dự án trong khi duyệt đề cương | Khóa mức hàng `FOR UPDATE`, kiểm tra quyền và cập nhật mốc bắt đầu dự án |
| 4 | Trưởng khoa | Chọn giảng viên nguồn, chọn giảng viên đích, tích chọn sinh viên và gửi POST điều chuyển | Tiếp nhận qua adapter (dễ lỗi CSRF do vỡ HTML); khóa bản ghi, nhân bản đề tài, chuyển giảng viên và ghi vết |

**i. Luồng thay thế**
- **A1 — Điều chuyển cưỡng bức bỏ qua hạn mức (`force_quota`)**: Khi giảng viên đích đã đầy tải trong công thức hạn mức nhưng Trưởng khoa đánh dấu tùy chọn cưỡng bức, hệ thống bỏ qua kiểm tra chỉ tiêu và ghi nhận cờ cưỡng bức vào nhật ký kiểm toán.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Vỡ HTML thẻ biểu mẫu điều chuyển)**: Thuộc tính đích gửi biểu mẫu không đóng ngoặc kép trước khi nối trường ẩn CSRF, khiến biểu mẫu trên trình duyệt gửi thiếu mã CSRF.
- **E2 (Có bằng chứng mã nguồn — Chèn sai giá trị `ENUM` vào cột `topics.status`)**: Kho lưu trữ nhân bản đề tài chèn chữ `'approved'` vào cột `status` của bảng đề tài vốn chỉ cho phép `'open'` hoặc `'closed'`.
- **E3 (Có bằng chứng mã nguồn — Gán cứng công thức học hàm 3/6/9 và IP `127.0.0.1`)**: Kho điều chuyển bỏ qua định mức cá nhân trong bảng người dùng, đồng thời lớp adapter truyền `actorId = 0` và ghi IP cố định `127.0.0.1`.
- **E4 (Có bằng chứng mã nguồn — Nút xuất Excel không hoạt động)**: Nút xuất Excel tại trang giám sát đăng ký của quản trị viên là HTML tĩnh không có trình xử lý.

**k. Quy tắc nghiệp vụ**
- `BR-G04-08`: Giảng viên chấm dứt hướng dẫn tuyệt đối không được xóa vật lý bản ghi đăng ký; phải thực hiện chuyển trạng thái sang `cancelled` để bảo toàn dữ liệu học thuật.
- `BR-G04-09`: Use Case ghi nhận bắt đầu đề tài không tự mở hoặc kết thúc giao dịch độc lập mà phải tham gia giao dịch của quy trình gọi cha để đảm bảo tính nguyên tử.
- `BR-G04-10` (**Cần chỉnh sửa đồng bộ mã nguồn**): Chức năng điều chuyển giảng viên phải đọc định mức thực từ hồ sơ giảng viên, chèn đúng giá trị `status` hợp lệ (`open`/`closed`) kết hợp `approval_status = 'approved'`, truyền đúng `actorId` thật của Trưởng khoa để hợp lệ khóa ngoại nhật ký kiểm toán và sửa lỗi đóng ngoặc kép thẻ biểu mẫu HTML.

**l. Dữ liệu đầu ra**
- Bản ghi đăng ký được cập nhật mốc bắt đầu, chuyển sang trạng thái `cancelled`, hoặc cập nhật giảng viên và đề tài nhân bản mới.
- Bản ghi nhật ký kiểm toán và thông báo tới sinh viên liên quan.

**m. Điều kiện sau**
- **Khi thành công**: Trạng thái hướng dẫn được chuyển giao hoặc chấm dứt mà không mất dữ liệu lịch sử học thuật của sinh viên.
- **Khi thất bại**: Giao dịch hoàn tác toàn phần khi có lỗi SQL, vượt chỉ tiêu (nếu không bật cưỡng bức) hoặc không đủ quyền sở hữu.

**n. Dữ liệu liên quan**
- Bảng `registrations`: cập nhật `status`, `lecturer_id`, `topic_id`, `start_date`, `rejection_reason`.
- Bảng `topics`: nhân bản đề tài mới cho giảng viên tiếp nhận.
- Bảng `users`: tra cứu giảng viên nguồn/đích và học hàm/định mức.
- Bảng `audit_logs`: khóa ngoại `user_id` -> `users(id)`.

**o. Mối liên hệ với các chức năng khác**
- Tiếp nhận giao dịch từ quy trình duyệt đề cương ở Nhóm 06 (ghi nhận bắt đầu thực hiện đề tài).
- Liên kết chặt chẽ với bảng định mức giảng viên tại `FN-G02-03` và nhật ký kiểm toán tại Nhóm 19.

**p. Kỹ thuật triển khai**
- Thiết kế Use Case tham gia giao dịch dùng chung (transaction-joining) cho thao tác ghi nhận bắt đầu, Use Case hủy mềm an toàn với kiểm tra IDOR và Use Case điều chuyển nhân sự khóa bi quan đa thực thể.
- Tồn tại lớp adapter mỏng kế thừa để giữ tương thích cho giao diện Trưởng khoa trước khi chuyển thẳng sang gọi cầu nối Đăng ký truyền đầy đủ định danh tác nhân.

**q. Ý nghĩa thực tiễn**
- Đáp ứng trọn vẹn các tình huống ngoại lệ trong quản trị hướng dẫn khóa luận thực tế mà vẫn bảo toàn dữ liệu gốc.
- Việc phát hiện lỗi HTML làm gãy CSRF trên giao diện điều chuyển và lỗi SQL `topics.status = 'approved'` là phát hiện kiểm tra mã nguồn rất giá trị giúp ngăn sự cố sập khi Trưởng khoa vận hành thực tế.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Các Use Case ghi nhận bắt đầu đề tài (qua phân hệ Nộp bài), chấm dứt hướng dẫn an toàn (hủy mềm tại cổng giảng viên) và lõi điều chuyển giảng viên đã chạy và có kiểm thử xác nhận. Tuy nhiên còn các hạn chế nghiêm trọng ở luồng giám sát và điều chuyển: (1) giao diện điều chuyển Trưởng khoa gặp lỗi HTML chưa đóng ngoặc kép thuộc tính `action` trước thẻ CSRF khiến CSRF hỏng trên trình duyệt và gọi adapter truyền `actorId = 0`; (2) kho điều chuyển gán cứng định mức `3/6/9` lệch quy chế và chèn giá trị `'approved'` sai kiểu `ENUM` của cột `topics.status`; (3) nút xuất Excel ở trang giám sát đăng ký là nút tĩnh không có xử lý phía sau.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/admin/registrations.php` (dòng 1–200; dòng 75 nút Excel tĩnh không xử lý), `src/dean/transfer.php` (dòng 37 gọi `DelegationService`; dòng 175–176 lỗi thiếu ngoặc kép đóng `action` trước `CsrfManager::getFieldHtml()`), `src/lecturer/students.php` (dòng 61–87 gọi `RegistrationBridge::terminateGuidance`).
- Cầu nối, Ứng dụng, Adapter & Hạ tầng: `src/modules/Registration/Presentation/RegistrationBridge.php`, `src/modules/Registration/Application/RecordProjectStart.php` (dòng 1–25), `src/modules/Registration/Application/TerminateGuidance.php` (dòng 1–85), `src/modules/Registration/Application/TransferRegistrationSupervisor.php` (dòng 1–46), `src/modules/Registration/Infrastructure/SqlSupervisorTransferRepository.php` (dòng 27–55: dòng 32 hardcode `3/6/9`, dòng 42 chèn `status = 'approved'`, dòng 50–52 IP `127.0.0.1`), `src/services/DelegationService.php` (truyền `actorId = 0`), `src/modules/Submission/Application/ReviewOutline.php` (dòng 102 gọi `recordProjectStart`).
- Bảng dữ liệu: `registrations`, `topics`, `users`, `audit_logs`.
- Kiểm thử liên quan: `src/tests/test_registration_module.php` (Section 14 `TerminateGuidance`), `src/tests/test_submission_module.php` (kiểm tra gọi `RecordProjectStart`).

---

### 8.4. Phân bổ tự động theo thuật toán Gale–Shapley và xử lý trễ hạn

**a. Mã chức năng**
- `FN-G04-04`: Phân bổ tự động theo thuật toán Gale–Shapley và xử lý trễ hạn
  - `FN-G04-04.1`: Điều phối ghép cặp ổn định nhiều-một (Gale–Shapley) trên tập hồ sơ chờ duyệt
  - `FN-G04-04.2`: Kích hoạt điều phối từ giao diện quản trị và kịch bản xử lý tự động sau hạn chót

**b. Mô tả chức năng**
Chức năng cung cấp công cụ khớp cặp tự động giữa sinh viên có hồ sơ đăng ký đang chờ duyệt với giảng viên hướng dẫn dựa trên thuật toán ghép cặp ổn định Gale–Shapley (bài toán nhiều-một có hạn ngạch), ưu tiên sinh viên theo điểm GPA giảm dần (nếu bằng điểm xét theo thời điểm nộp sớm hơn) và tôn trọng hạn mức hướng dẫn của giảng viên. Hệ thống cung cấp cả nút kích hoạt thủ công từ bảng điều khiển quản trị lẫn kịch bản chạy tự động theo lịch sau khi quá hạn đăng ký.

**c. Mục đích**
- Tự động giải quyết bài toán ghép cặp hàng loạt các hồ sơ tồn đọng một cách minh bạch, công bằng theo năng lực học tập và hạn ngạch thay vì phân công cảm tính.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`) — kích hoạt từ giao diện; Tiến trình định kỳ hệ thống (Cron) — kích hoạt tự động khi quá hạn.
- **Tác nhân phụ**: Sinh viên có đơn chờ duyệt, Giảng viên hướng dẫn (đối tượng ghép cặp), Phân hệ Học vụ (cung cấp trạng thái đợt mở, GPA sinh viên và định mức giảng viên).
- **Trách nhiệm từng bên**:
  - Quản trị viên/Giáo vụ theo dõi hàng đợi chờ điều phối (xếp theo GPA) và kích hoạt tiến trình ghép cặp khi cần.
  - Hệ thống chuẩn bị ma trận ưu tiên hai phía, thực thi thuật toán ghép cặp, cập nhật kết quả trúng tuyển và triệt tiêu các nguyện vọng trùng lặp còn lại.

**e. Điều kiện trước**
- Đối với Use Case phân bổ tự động: bắt buộc phải có ít nhất một đợt đăng ký học vụ đang ở trạng thái mở (`open`) theo cổng Học vụ.
- Tồn tại các hồ sơ đăng ký đang ở trạng thái `pending` và tổng chỉ tiêu trống của các giảng viên liên quan phải lớn hơn `0`.
- Đối với kịch bản chạy định kỳ cuối hạn: khóa hạn đăng ký phải được cấu hình trong cài đặt hệ thống, thời gian hiện tại đã vượt qua hạn này và cờ đánh dấu đã chạy tự động phải đang tắt.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `action=run_ai` | Tham số biểu mẫu POST | Có (khi kích hoạt qua web) | Yêu cầu HTTP POST kèm `csrf_token` từ trang điều phối | Giá trị `'run_ai'` cùng CSRF hợp lệ | Kích hoạt Use Case phân bổ tự động |
| Dữ liệu `registrations` (`status='pending'`) | Tập bản ghi CSDL | Có | Bảng đăng ký | Tối thiểu 1 hồ sơ chờ duyệt | Nguồn xây dựng danh sách nguyện vọng sinh viên và ứng viên của giảng viên |
| `gpa`, `max_students_quota` | Số thực / Số nguyên | Có | Cổng Học vụ | `gpa` xếp giảm dần; hạn mức trống `>= 0` (mặc định dự phòng `5`) | Trọng số ưu tiên sinh viên và sức chứa giảng viên |
| `registration_deadline`, `auto_assignment_executed` | Ngày giờ / Cờ (`0`/`1`) | Có (khi chạy cron) | Bảng cài đặt hệ thống | Cron chỉ chạy khi `time() >= deadline` và cờ đang `0` | Tham số kiểm soát chạy một lần sau hạn chót |

**g. Quy trình nghiệp vụ**
1. **Giao diện điều phối quản trị**: Hiển thị thống kê tổng sinh viên, số đã khớp, số chờ điều phối và bảng top 15 hồ sơ chờ duyệt xếp theo GPA giảm dần. Khi người dùng bấm nút kích hoạt điều phối, biểu mẫu gửi yêu cầu HTTP POST kèm mã `csrf_token` được xác thực tập trung (đã loại bỏ cơ chế kích hoạt qua GET trước đây).
2. **Use Case phân bổ tự động**:
   - Kiểm tra điều kiện đợt học vụ đang mở qua cổng Học vụ; nếu đóng thì từ chối thực thi.
   - Đọc tất cả hồ sơ đăng ký ở trạng thái `pending` (chỉ đọc từ bảng đăng ký, hoàn toàn không dùng bảng `preferences`). Xây dựng danh sách nguyện vọng giảng viên của mỗi sinh viên theo thứ tự thời gian nộp đơn; **bất cập**: cấu trúc tra cứu gom theo cặp `[studentId][lecturerId]` nên nếu sinh viên nộp vào hai đề tài khác nhau của cùng một giảng viên thì bản ghi sau ghi đè bản ghi trước.
   - Xây dựng danh sách ưu tiên của từng giảng viên bằng cách sắp xếp các ứng viên theo GPA giảm dần, bằng GPA thì theo dấu thời gian nộp đơn tăng dần (FIFO). Lấy hạn mức tối đa của từng giảng viên từ cổng Học vụ (mặc định dự phòng là `5` nếu trống) trừ đi số sinh viên đang `approved` để ra số chỗ trống khả dụng.
   - Gọi bộ ghép cặp Gale–Shapley thuần túy (tiền tính toán ma trận thứ bậc tra cứu O(1), vòng lặp sinh viên tự do gửi đề xuất lần lượt theo thứ tự ưu tiên; giảng viên giữ danh sách tối đa bằng hạn mức và loại sinh viên kém nhất khi có ứng viên tốt hơn).
   - Mở giao dịch cơ sở dữ liệu, duyệt qua từng cặp trúng tuyển để chuyển trạng thái đăng ký sang `approved` và triệt tiêu các đơn `pending` khác của sinh viên (`INV-REG-07`). **Lỗ hổng toàn vẹn**: bước chốt giao dịch này không khóa `FOR UPDATE` và **không kiểm tra số chỗ tối đa (`max_slots`) của từng đề tài** — do đó dù giảng viên còn hạn mức tổng, thuật toán vẫn có thể duyệt vượt số chỗ quy định của một đề tài cụ thể.
3. **Kịch bản xử lý trễ hạn định kỳ (`cron`)**:
   - Đọc `registration_deadline` và `auto_assignment_executed` từ bảng cài đặt hệ thống. Khi thời điểm hiện tại vượt qua hạn chót và cờ chưa bật, kịch bản gọi hai bước tuần tự: Bước 1 chạy dịch vụ điều phối Gale–Shapley, Bước 2 gọi dịch vụ tự động phân bổ cho sinh viên trễ hạn, rồi cập nhật cờ thực thi bằng `'1'`.
   - **Bất cập lớn được xác minh trong mã nguồn**: Sau quá trình tái cấu trúc theo Strangler Fig, cả hai dịch vụ ở Bước 1 và Bước 2 thực chất đều chỉ ủy quyền về cùng một Use Case phân bổ tự động chạy trên tập đơn `pending` — tức **hoàn toàn không tồn tại logic phân bổ AI cho sinh viên trễ hạn chưa hề có đơn đăng ký nào** (Bước 2 chỉ chạy lại thuật toán trên phần dư đã rớt); nghiêm trọng hơn, nếu chạy sau khi đợt đăng ký đã đóng, điều kiện "đợt phải đang mở" trong Use Case phân bổ sẽ chặn luôn kịch bản cron cuối hạn. Ngoài ra lệnh cập nhật khóa cờ kết thúc chỉ thực thi cập nhật bản ghi có sẵn thay vì chèn mới nếu khóa chưa tồn tại trong bảng cài đặt.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Tiến trình Cron | Mở trang điều phối và gửi biểu mẫu POST kích hoạt (kèm CSRF) hoặc chạy kịch bản sau hạn | Kiểm tra CSRF và đợt mở (trên web/Use Case) hoặc kiểm tra hạn đăng ký và cờ chưa chạy (trên Cron) |
| 2 | Hệ thống | Thu thập các đơn đăng ký `pending`, đọc GPA và tính hạn mức còn trống của giảng viên | Sắp xếp danh sách ưu tiên ứng viên của giảng viên theo GPA giảm dần rồi FIFO |
| 3 | Hệ thống | Thực thi bộ ghép cặp Gale–Shapley nhiều-một thuần túy trong bộ nhớ | Sinh ánh xạ ghép cặp `[studentId => lecturerId]` thỏa hạn mức giảng viên |
| 4 | Hệ thống | Mở giao dịch phê duyệt các đơn trúng tuyển và triệt tiêu các đơn chờ khác của sinh viên | Cập nhật trạng thái `approved`/`rejected` và trả kết quả JSON số lượng khớp thành công |

**i. Luồng thay thế**
- **A1 — Không có hồ sơ chờ hoặc hết sạch chỉ tiêu toàn hệ thống**: Nếu không có hồ sơ `pending`, trả thành công với `matched = 0`; nếu tổng chỉ tiêu trống của mọi giảng viên `<= 0`, trả thông báo lỗi yêu cầu tăng định mức trước khi điều phối.

**j. Luồng ngoại lệ**
- **E1 (Đã khắc phục P0 — Từ chối kích hoạt không CSRF hoặc qua GET)**: Thao tác kích hoạt phân bổ tự động trên giao diện quản trị đã chuyển sang HTTP POST kèm kiểm tra CSRF tập trung; trường hợp thiếu/sai token hệ thống từ chối ở HTTP 403.
- **E2 (Có bằng chứng mã nguồn — Không kiểm tra `max_slots` đề tài và đè tra cứu theo giảng viên)**: Use Case phân bổ chỉ giới hạn theo tổng định mức của giảng viên mà bỏ qua `max_slots` từng đề tài và không dùng khóa `FOR UPDATE`; tra cứu cặp `[sId][lId]` làm mất lựa chọn nếu sinh viên đăng ký hai đề tài của cùng một giảng viên.
- **E3 (Có bằng chứng mã nguồn — Mâu thuẫn ở kịch bản cuối hạn và trùng lặp hai bước)**: Kịch bản cron chạy sau hạn chót nhưng gọi Use Case vốn yêu cầu đợt phải đang `open`; Bước 2 gán cho sinh viên trễ hạn chỉ là lớp bọc rỗng gọi lại Bước 1, không xử lý sinh viên chưa có đơn đăng ký.
- **E4 (Bằng chứng lý thuyết thực nghiệm)**: Bộ kiểm thử 50 thị trường ngẫu nhiên xác nhận không gán trùng sinh viên và không vượt định mức giảng viên, nhưng tự ghi nhận bản thân thuật toán chỉ là heuristic chưa chứng minh ổn định tổng quát khi có ràng buộc ghép phức tạp.

**k. Quy tắc nghiệp vụ**
- `BR-G04-11`: Thuật toán ghép cặp xây dựng thứ tự ưu tiên của giảng viên dựa trên GPA sinh viên giảm dần, hòa GPA ưu tiên sinh viên nộp đơn sớm hơn (FIFO), tuân thủ hạn mức hướng dẫn còn trống của giảng viên.
- `BR-G04-12`: Khi một sinh viên trúng tuyển qua phân bổ, toàn bộ các nguyện vọng chờ khác của sinh viên đó phải bị tự động từ chối trong cùng giao dịch (`INV-REG-07`).
- `BR-G04-13` (**Hạn chế nghiệp vụ còn cần hoàn thiện**): Điểm kích hoạt đã chuyển sang HTTP POST có kiểm tra CSRF (P0); vẫn cần bổ sung kiểm tra đầy đủ `max_slots` của từng đề tài trước khi duyệt hàng loạt, xử lý riêng sinh viên chưa đăng ký trong kịch bản trễ hạn, và đồng bộ điều kiện chạy cron sau khi đóng đợt.

**l. Dữ liệu đầu ra**
- Trạng thái các bản ghi đăng ký trúng tuyển chuyển sang `approved` và các đơn thừa của sinh viên trúng tuyển chuyển sang `rejected`.
- Phản hồi JSON gồm `success`, `matched`, `total_pending_students`, `message`.
- Khóa cờ `auto_assignment_executed = '1'` trong cài đặt hệ thống (nếu hàng đã tồn tại).

**m. Điều kiện sau**
- **Khi thành công**: Các hồ sơ chờ trong phạm vi hạn mức giảng viên được phân bổ ổn định; giao diện cập nhật giảm hàng đợi.
- **Khi thất bại**: Nếu đợt đóng hoặc hết chỉ tiêu, không thay đổi đăng ký nào; nếu lỗi trong lúc ghi giao dịch, toàn bộ thay đổi được hoàn tác.

**n. Dữ liệu liên quan**
- Bảng `registrations`: đọc `status = 'pending'`, cập nhật `status`, `approved_at`, `start_date`, `rejection_reason`.
- Bảng `users`: tra cứu `gpa` và `max_students_quota`.
- Bảng `system_settings`: đọc và cập nhật `registration_deadline`, `auto_assignment_executed`.
- Bảng `preferences`: tồn tại trong lược đồ nhưng không được đọc bởi thuật toán phân bổ thực tế.

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ dữ liệu cấu hình đợt và định mức giảng viên từ `FN-G02-01`, `FN-G02-03` và cấu hình hệ thống (Nhóm 19).
- Xử lý phần hồ sơ đăng ký còn tồn từ `FN-G04-01` chưa được giảng viên duyệt tay qua `FN-G04-02`.

**p. Kỹ thuật triển khai**
- Tách bạch hoàn toàn bộ giải thuật toán học Gale–Shapley thuần túy (không I/O, tiền tính toán ma trận thứ bậc O(1)) ở tầng Miền khỏi tầng Ứng dụng điều phối giao dịch và đọc dữ liệu qua cổng Gateway.
- Hai dịch vụ kế thừa cũ được tái cấu trúc theo mẫu Strangler Fig thành adapter mỏng trỏ về cùng một Use Case qua cầu nối Đăng ký (dẫn tới vô tình làm hai bước trong kịch bản cron trở nên trùng nhau).

**q. Ý nghĩa thực tiễn**
- Đặt nền móng thuật toán ghép cặp nhiều-một minh bạch, có bằng chứng kiểm thử định lượng qua 50 thị trường giả lập ngẫu nhiên.
- Sau khi đã bảo vệ POST + CSRF cho nút điều phối, ba vấn đề kỹ thuật còn lại cần vá trước khi chạy tự động thật cuối kỳ gồm kiểm tra `max_slots` từng đề tài, khóa `FOR UPDATE` trong giao dịch chốt cặp và xây dựng luồng xử lý riêng cho sinh viên hoàn toàn chưa đăng ký ở bước trễ hạn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Bộ giải thuật toán học Gale–Shapley thuần túy và Use Case phân bổ đã hoạt động và vượt qua bộ kiểm thử cơ bản lẫn kiểm thử dựa trên tính chất 50 thị trường ngẫu nhiên; trang điều phối quản trị đã chuyển kích hoạt thuật toán sang HTTP POST kèm kiểm tra CSRF. Tuy nhiên vẫn còn các hạn chế đã xác minh: (1) Use Case phân bổ gộp nguyện vọng theo giảng viên, không kiểm tra `max_slots` từng đề tài và không dùng khóa `FOR UPDATE` khi lưu giao dịch; (2) bảng `preferences` không được sử dụng; (3) hai bước trong kịch bản cron trễ hạn thực chất đều gọi lại cùng một Use Case phân bổ (không xử lý sinh viên chưa có đơn) và mâu thuẫn với điều kiện đợt phải đang mở.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP & Cron: `src/admin/allocation.php` (`run_ai` chuyển sang `POST` kèm `CsrfManager::validateToken()` trong khi vẫn giữ GET trang chính chỉ đọc), `src/cron/check_deadline.php` (dòng 1–64), `src/admin/settings.php` (dòng 17–51 cấu hình `registration_deadline`, `auto_assignment_executed`).
- Cầu nối, Ứng dụng, Miền & Adapter: `src/modules/Registration/Presentation/RegistrationBridge.php`, `src/modules/Registration/Application/AllocateRegistrations.php` (dòng 1–198), `src/modules/Registration/Domain/GaleShapleyMatcher.php` (dòng 1–170), `src/services/StableMarriageMatcher.php`, `src/services/AllocationService.php`, `src/services/AutoAssignmentService.php`.
- Bảng dữ liệu: `registrations`, `users`, `system_settings`, `preferences` (không sử dụng).
- Kiểm thử liên quan: `src/tests/test_matching.php` (PASS), `src/tests/test_m85_property_based_allocation.php` (PASS), `src/tests/test_m85_allocation_benchmarks.php` (PASS), `src/tests/test_registration_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS), `src/tests/test_p1_security.php` (Suite 1 `AutoAssignmentService` boundary PASS).

---

### 8.5. Yêu cầu và phê duyệt hủy đăng ký đề tài

**a. Mã chức năng**
- `FN-G04-05`: Yêu cầu và phê duyệt hủy đăng ký đề tài
  - `FN-G04-05.1`: Sinh viên gửi yêu cầu xin rút hoặc bảo lưu đề tài đã được phê duyệt
  - `FN-G04-05.2`: Quản trị viên, Giáo vụ hoặc Trưởng khoa phê duyệt hoặc từ chối yêu cầu hủy đăng ký

**b. Mô tả chức năng**
Chức năng quản lý quy trình hai bước khi sinh viên muốn xin rút hoặc bảo lưu khỏi đề tài đã được duyệt chính thức: sinh viên điền lý do nộp đơn xin hủy vào hàng chờ duyệt, và cán bộ có thẩm quyền (Quản trị viên, Giáo vụ hoặc Trưởng khoa) xem xét lý do để phê duyệt hủy mềm hồ sơ đăng ký hoặc từ chối yêu cầu để sinh viên tiếp tục thực hiện đề tài.

**c. Mục đích**
- Ngăn sinh viên tự ý bỏ hoặc xóa hồ sơ đề tài đã được chốt mà không có sự xem xét, xác nhận của Khoa/Giáo vụ.
- Chuyển trạng thái đăng ký sang hủy mềm (`cancelled`) một cách nguyên tử thay vì xóa vật lý bản ghi, bảo toàn toàn bộ dấu vết học vụ.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (`student`) — gửi yêu cầu hủy; Quản trị viên (`admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`) — phê duyệt hoặc từ chối yêu cầu hủy.
- **Tác nhân phụ**: Hệ thống thông báo gửi kết quả tới sinh viên.
- **Trách nhiệm từng bên**:
  - Sinh viên nêu lý do xin rút/bảo lưu cụ thể qua hộp thoại trên trang hồ sơ cá nhân.
  - Cán bộ Khoa/Giáo vụ đánh giá tính chính đáng của lý do, nhập ghi chú phản hồi (nếu cần) và ra quyết định đồng ý hoặc từ chối.
  - Hệ thống kiểm tra quyền sở hữu sinh viên, chống gửi trùng đơn chờ, kiểm tra phân quyền duyệt, thực thi cập nhật nguyên tử hai thực thể trong một giao dịch và thông báo kết quả cho sinh viên.

**e. Điều kiện trước**
- Sinh viên phải là chủ sở hữu của hồ sơ đăng ký và hồ sơ đó đang ở trạng thái đã phê duyệt (`approved`).
- Chưa tồn tại một yêu cầu hủy nào khác đang ở trạng thái chờ duyệt (`pending`) cho cùng mã đăng ký.
- Ở bước xét duyệt: người thao tác phải mang vai trò quản trị, giáo vụ hoặc trưởng khoa; đơn xin hủy phải đang ở trạng thái `pending`.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `cancel_reason` | Văn bản (`text`) | Có (khi sinh viên gửi) | Biểu mẫu POST hộp thoại hủy trên trang sinh viên | Không rỗng sau cắt khoảng trắng | Lý do xin rút hoặc bảo lưu đề tài |
| `cancel_request_id` | Số nguyên dương | Có (khi cán bộ xử lý) | Biểu mẫu POST trang duyệt hủy | Tồn tại bản ghi yêu cầu hủy ở trạng thái `pending` | Mã đơn xin hủy cần duyệt hoặc từ chối |
| `action` | Chuỗi liệt kê | Có | `request_cancel` (sinh viên) hoặc `approve`/`reject` (cán bộ) | Thuộc tập hành động hợp lệ tương ứng vai trò | Hành động tạo mới hoặc quyết định đơn hủy |
| `admin_note` | Văn bản (`text`) | Không | Biểu mẫu POST trang duyệt hủy | Văn bản phản hồi tùy chọn | Ghi chú phản hồi gửi thông báo cho sinh viên khi từ chối |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Cả trang sinh viên gửi hủy và trang duyệt quản trị đều kiểm tra chặt | Bảo vệ chống giả mạo gửi hoặc duyệt đơn hủy |

**g. Quy trình nghiệp vụ**
1. **Bước 1 — Sinh viên gửi yêu cầu hủy**:
   - Trên màn hình theo dõi hồ sơ đăng ký của sinh viên, khi đăng ký chưa bị hủy và chưa có yêu cầu hủy chờ duyệt, giao diện hiển thị nút mở hộp thoại xin rút/bảo lưu (lưu ý vị trí hiển thị hiện nằm trong nhánh trạng thái đề cương đã nộp của màn hình). Sinh viên nhập lý do và gửi biểu mẫu POST kèm mã `csrf_token` hợp lệ.
   - Sau khi kiểm tra CSRF tập trung, Use Case gửi yêu cầu hủy kiểm tra lý do không rỗng, kiểm tra quyền sở hữu sinh viên (chống IDOR), xác nhận trạng thái đăng ký đang `approved` và kiểm tra chưa có yêu cầu hủy nào đang `pending` (chống gửi trùng/idempotency), sau đó ghi bản ghi mới vào bảng yêu cầu hủy ở trạng thái `pending`.
2. **Bước 2 — Cán bộ Khoa/Giáo vụ xét duyệt**:
   - Quản trị viên, Giáo vụ hoặc Trưởng khoa mở trang duyệt yêu cầu hủy; hệ thống truy vấn danh sách yêu cầu `pending` kèm tên sinh viên, MSSV, tên đề tài, giảng viên hướng dẫn, ngày gửi và lý do.
   - Khi cán bộ chọn Xác nhận hủy hoặc Từ chối kèm ghi chú và gửi biểu mẫu POST, máy chủ kiểm tra **đầy đủ mã CSRF** qua trình quản lý CSRF rồi ủy quyền xuống cầu nối Đăng ký.
   - Nếu phê duyệt: Use Case kiểm tra vai trò hợp lệ, kiểm tra đơn hủy đang `pending` và đăng ký đang `approved`, rồi mở giao dịch cơ sở dữ liệu cập nhật nguyên tử: chuyển đơn hủy sang `approved` và chuyển hồ sơ đăng ký sang `cancelled` (kèm lý do tổng hợp).
   - Nếu từ chối: Use Case chuyển đơn hủy sang `rejected` và giữ nguyên trạng thái `approved` của đăng ký.
   - Cuối cùng, hệ thống gửi thông báo trong ứng dụng tới sinh viên thông báo kết quả duyệt hoặc từ chối kèm ghi chú (nếu có).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở hộp thoại xin rút/bảo lưu, nhập lý do và gửi biểu mẫu POST | Kiểm tra CSRF tập trung rồi gọi Use Case kiểm tra sở hữu (IDOR), trạng thái `approved` và chống trùng `pending` |
| 2 | Hệ thống | Lưu yêu cầu hủy trạng thái `pending` vào bảng yêu cầu hủy | Đưa yêu cầu vào hàng chờ xử lý của Khoa/Giáo vụ |
| 3 | Quản trị / Giáo vụ / Trưởng khoa | Mở danh sách yêu cầu hủy, xem chi tiết lý do và chọn Phê duyệt hoặc Từ chối | Kiểm tra phân quyền vai trò và xác thực `csrf_token` chặt chẽ |
| 4 | Hệ thống | Thực thi giao dịch cập nhật nguyên tử trạng thái đơn hủy (và chuyển đăng ký sang `cancelled` nếu duyệt) | Gửi thông báo kết quả tới sinh viên và làm mới hàng chờ xử lý |

**i. Luồng thay thế**
- **A1 — Yêu cầu bị từ chối**: Đơn hủy chuyển thành `rejected`, ghi chú phản hồi được đính kèm trong thông báo gửi sinh viên, hồ sơ đăng ký vẫn giữ nguyên trạng thái `approved` để sinh viên tiếp tục thực hiện đồ án.

**j. Luồng ngoại lệ**
- **E1 (Đã khắc phục P0 — Từ chối biểu mẫu sinh viên thiếu CSRF)**: Biểu mẫu POST gửi yêu cầu hủy trên trang đăng ký sinh viên đã bổ sung trường ẩn và kiểm tra `csrf_token` tập trung, chặn ngay yêu cầu không hợp lệ ở HTTP 403.
- **E2 (Có bằng chứng mã nguồn — Vị trí hiển thị nút xin hủy hạn chế trên giao diện)**: Nút mở hộp thoại xin rút/bảo lưu trên giao diện hiện nằm bên trong khối điều kiện đề cương đã nộp (`outline_status == 'submitted'`), gây bất tiện cho sinh viên muốn xin rút khi chưa nộp đề cương dù tầng ứng dụng cho phép mọi đăng ký `approved`.
- **E3 (Có bằng chứng mã nguồn — Gửi trùng đơn hủy, sai quyền hoặc sai trạng thái)**: Use Case chặn ngay khi đã có đơn `pending`, khi sinh viên gửi cho đăng ký người khác (IDOR) hoặc khi đăng ký không ở trạng thái `approved`.

**k. Quy tắc nghiệp vụ**
- `BR-G04-14`: Sinh viên chỉ được gửi tối đa một yêu cầu hủy ở trạng thái chờ xử lý cho một đăng ký đang được phê duyệt, không tự ý chuyển được trạng thái đăng ký.
- `BR-G04-15`: Phê duyệt yêu cầu hủy bắt buộc phải là giao dịch nguyên tử cập nhật đồng thời trạng thái yêu cầu hủy (`approved`) và trạng thái đăng ký (`cancelled`), tuyệt đối không xóa vật lý bản ghi đăng ký.
- `BR-G04-16`: Biểu mẫu gửi yêu cầu hủy ở cổng sinh viên và biểu mẫu duyệt ở cổng quản trị viên đều bắt buộc gửi kèm và kiểm tra mã CSRF hợp lệ (đã đồng bộ ở đợt khắc phục P0).

**l. Dữ liệu đầu ra**
- Bản ghi yêu cầu hủy trong bảng yêu cầu hủy với trạng thái `pending`, `approved` hoặc `rejected`.
- Bản ghi đăng ký chuyển sang trạng thái `cancelled` (nếu đơn hủy được phê duyệt).
- Thông báo kết quả gửi vào hộp thông báo của sinh viên.

**m. Điều kiện sau**
- **Khi thành công (duyệt hủy)**: Hồ sơ đăng ký của sinh viên chuyển sang `cancelled`, giải phóng ràng buộc đang hoạt động của sinh viên và bảo toàn dữ liệu lịch sử; nếu bị từ chối thì đăng ký vẫn giữ `approved`.
- **Khi thất bại**: Giao dịch hoàn tác, trạng thái đơn hủy và đăng ký giữ nguyên.

**n. Dữ liệu liên quan**
- Bảng `cancel_requests`: khóa chính `id`; khóa ngoại `registration_id` -> `registrations(id)` (`ON DELETE CASCADE`); các cột `reason`, `status`, `created_at`.
- Bảng `registrations`: cập nhật `status`, `rejection_reason` khi duyệt hủy.
- Bảng `notifications`: ghi nhận thông báo kết quả xử lý cho `student_id`.

**o. Mối liên hệ với các chức năng khác**
- Khởi phát từ màn hình hồ sơ đăng ký của sinh viên tại `FN-G04-01`.
- Khác với chức năng giảng viên chủ động chấm dứt hướng dẫn (chức năng chấm dứt hướng dẫn an toàn ở `FN-G04-03`) ở chỗ chức năng này xuất phát từ đơn đề nghị của sinh viên và cần thẩm quyền Khoa/Giáo vụ phê duyệt.

**p. Kỹ thuật triển khai**
- Đóng gói hoàn chỉnh ba Use Case tách biệt (Gửi hủy, Phê duyệt hủy, Từ chối hủy) theo mô hình Clean Architecture và giao dịch nguyên tử đa thực thể.
- Tích hợp khóa bảo vệ CSRF ở phía màn hình xét duyệt và truy vấn danh sách chi tiết chờ duyệt qua cầu nối Đăng ký.

**q. Ý nghĩa thực tiễn**
- Tạo cơ chế rút/bảo lưu đề tài có kiểm soát, chống xóa nhầm hoặc mất dấu vết dữ liệu học thuật.
- Sau khi đã bổ sung CSRF cho biểu mẫu gửi đơn hủy ở cổng sinh viên, điểm còn cần hoàn thiện trên giao diện là đưa nút xin rút ra hiển thị cho mọi hồ sơ đang `approved` (kể cả khi chưa nộp đề cương).

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Ba Use Case nghiệp vụ (gửi hủy chống IDOR/trùng lặp, duyệt hủy nguyên tử hai thực thể, từ chối hủy) cùng xác thực CSRF trên cả biểu mẫu gửi hủy của sinh viên lẫn trang duyệt của quản trị/giáo vụ/trưởng khoa đã hoạt động đầy đủ. Hạn chế còn lại: nút mở hộp thoại xin rút vẫn đặt hẹp trong khối hiển thị trạng thái đề cương đã nộp thay vì mở chung cho mọi hồ sơ đã được duyệt.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/my-registration.php` (đã bổ sung `CsrfManager::validateToken()` ở nhánh POST và `CsrfManager::getFieldHtml()` tại biểu mẫu `#cancelModal`; hộp thoại hủy vẫn đặt trong nhánh `outline_status`), `src/admin/approve_cancels.php` (dòng 1–273: kiểm `CsrfManager`, gọi `RegistrationBridge::approveCancellation`/`rejectCancellation`, `NotificationService`).
- Cầu nối, Ứng dụng, Miền & Hạ tầng: `src/modules/Registration/Presentation/RegistrationBridge.php`, `src/modules/Registration/Application/RequestCancellation.php` (dòng 1–92), `src/modules/Registration/Application/ApproveCancellation.php` (dòng 1–97), `src/modules/Registration/Application/RejectCancellation.php` (dòng 1–76), `src/modules/Registration/Infrastructure/SqlCancellationRequestRepository.php` (dòng 1–100).
- Bảng dữ liệu: `cancel_requests`, `registrations`, `notifications`.
- Kiểm thử liên quan: `src/tests/test_registration_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS).

---

## Tổng kết Nhóm 04: Đăng ký và phân bổ đề tài

- **Số lượng chức năng chính**: `5` chức năng (`FN-G04-01` đến `FN-G04-05`), gồm `14` chức năng con.
- **Phân bố trạng thái triển khai**:
  - `Đã triển khai và có bằng chứng hoạt động`: `1` (`FN-G04-02`)
  - `Đã triển khai nhưng còn hạn chế`: `4` (`FN-G04-01`, `FN-G04-03`, `FN-G04-04`, `FN-G04-05`)
  - `Đang triển khai hoặc chưa hoàn chỉnh`: `0`
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: `0`
  - `Được đề xuất nhưng chưa triển khai`: `0`
  - `Chưa đủ bằng chứng để xác định`: `0`
- **Tổng hợp sai lệch tài liệu / thiết kế với mã nguồn thực tế**:
  1. **Bảng nguyện vọng đa thứ tự hoàn toàn không được ứng dụng sử dụng**: Dù lược đồ V3 có bảng nguyện vọng theo thứ tự ưu tiên (`preferences`), không có màn hình hay API nào đọc/ghi bảng này ở runtime; sinh viên chỉ đăng ký trực tiếp từng đề tài vào bảng đăng ký và thuật toán điều phối cũng đọc từ bảng đăng ký (`FN-G04-01`, `FN-G04-04`).
  2. **Thiếu bảo vệ CSRF tại trang đăng ký sinh viên và kích hoạt điều phối qua GET (ĐÃ KHẮC PHỤC P0)**: Đã bổ sung kiểm tra `CsrfManager` cho hành động đăng ký/xin hủy tại trang sinh viên (`FN-G04-01`, `FN-G04-05`) và chuyển nút điều phối quản trị sang POST có CSRF (`FN-G04-04`).
  3. **Lỗi HTML phá vỡ CSRF và lỗi SQL `topics.status` khi Trưởng khoa điều chuyển giảng viên**: Thẻ biểu mẫu điều chuyển không đóng ngoặc kép thuộc tính đích trước thẻ ẩn CSRF; kho điều chuyển tính hạn mức cứng `3/6/9` theo chuỗi học hàm và chèn `'approved'` sai kiểu `ENUM('open','closed')` của cột trạng thái đề tài (`FN-G04-03`).
  4. **Lỗ hổng sức chứa đề tài ở Use Case phân bổ và xung đột ở kịch bản cron trễ hạn**: Use Case phân bổ gom nguyện vọng theo giảng viên, không kiểm tra `max_slots` từng đề tài và không dùng `FOR UPDATE` khi phê duyệt; kịch bản cron cuối hạn gọi lặp lại cùng một Use Case hai lần (thiếu logic cho sinh viên chưa đăng ký) và bị chặn nếu đợt đã đóng (`FN-G04-04`).
  5. **Thiếu gán `round_id` và nút xuất Excel tĩnh**: Bản ghi đăng ký mới bỏ trống `round_id = NULL` (`FN-G04-01`), còn nút xuất Excel tại màn hình giám sát đăng ký quản trị viên chưa có xử lý phía sau (`FN-G04-03`).
