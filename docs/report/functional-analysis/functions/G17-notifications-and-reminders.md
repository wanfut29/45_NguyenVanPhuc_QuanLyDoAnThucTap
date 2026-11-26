# Nhóm 17: Thông báo và nhắc nhở

## Tổng quan nhóm chức năng

Nhóm chức năng Thông báo và nhắc nhở đảm bảo luồng truyền đạt thông tin học vụ, cảnh báo tiến độ, phân phối thông báo hành chính và nhắc hạn định kỳ xuyên suốt vòng đời khóa luận tốt nghiệp và thực tập doanh nghiệp cho toàn bộ tác nhân trong hệ thống Smart-Thesis (Sinh viên, Giảng viên, Quản trị viên/Thư ký khoa, Trưởng khoa và Doanh nghiệp). Kiến trúc thực tế của nhóm này bao gồm bốn trụ cột chính: (1) Trung tâm thông báo trong ứng dụng kèm cơ chế đồng bộ thời gian thực phía máy khách; (2) Phân hệ phát hành thông báo chung toàn khoa hoặc theo đợt; (3) Cơ chế xếp hàng đợi và gửi thư điện tử bất đồng bộ qua giao thức SMTP (Simple Mail Transfer Protocol — Giao thức truyền tải thư điện tử đơn giản); và (4) Tác vụ nhắc nhở hạn mốc học vụ và báo cáo tuần định kỳ.

Khảo sát trực tiếp mã nguồn và lược đồ cơ sở dữ liệu cho thấy sự phân hóa rõ rệt về mức độ hoàn thiện giữa các cổng thông tin và giữa tầng giao tiếp ứng dụng với tầng tác vụ nền. Trong khi điểm cuối API (Application Programming Interface — Giao diện lập trình ứng dụng) thông báo trung tâm và cổng Giảng viên đã được chuẩn hóa kiểm soát truy cập, chống giả mạo yêu cầu liên trang CSRF (Cross-Site Request Forgery) và kiểm tra quyền sở hữu đối tượng, thì cổng Sinh viên và Doanh nghiệp vẫn tồn tại lỗi lệch phương thức HTTP (Hypertext Transfer Protocol) giữa máy khách và máy chủ gây mã lỗi 405, liên kết lịch sử thông báo của Trưởng khoa trỏ tới đường dẫn không tồn tại, và các tác vụ nền xử lý hàng đợi thư điện tử cũng như nhắc nhở nhật ký tuần chưa được gắn lịch chạy tự động và còn lỗi tham chiếu cấu trúc mã nguồn hoặc cột cơ sở dữ liệu.

---

## Đặc tả chi tiết các chức năng

### 8.1. Trung tâm thông báo trong ứng dụng và đồng bộ thời gian thực

**a. Mã chức năng**
- `FN-G17-01`: Trung tâm thông báo trong ứng dụng và đồng bộ thời gian thực
  - `FN-G17-01.1`: Đồng bộ hộp chuông thông báo và phát âm báo cục bộ phía trình duyệt
  - `FN-G17-01.2`: Quản lý hộp thư thông báo cá nhân theo vai trò (Sinh viên, Giảng viên, Doanh nghiệp, Quản trị viên/Thư ký)
  - `FN-G17-01.3`: Phát thông báo thủ công hàng loạt và giám sát luồng nhật ký kiểm toán tại cổng Quản trị

**b. Mô tả chức năng**
Chức năng cung cấp giao diện hộp chuông thông báo gắn trên thanh điều hướng của các vai trò và trang quản lý lịch sử thông báo chi tiết, cho phép người dùng tiếp nhận thông báo học vụ, lọc theo trạng thái đọc hoặc phân loại ngữ nghĩa, đánh dấu đã đọc từng mục hoặc toàn bộ, xóa thông báo thuộc sở hữu cá nhân, đồng thời cho phép Quản trị viên/Thư ký khoa gửi thông báo thủ công đến toàn bộ người dùng hoặc nhóm vai trò cụ thể.

**c. Mục đích**
- Tập trung hóa kênh truyền tin nội bộ cho mọi sự kiện phát sinh trong quy trình xét duyệt đề tài, đề cương, thực tập, bảo vệ và chấm điểm.
- Giảm độ trễ tiếp nhận thông tin quan trọng của người dùng thông qua cơ chế thăm dò định kỳ nhẹ nhàng khi tab trình duyệt đang hiển thị.
- Đảm bảo tính an toàn truy cập dữ liệu cá nhân thông qua xác thực phiên làm việc, mã kiểm tra CSRF và ràng buộc quyền sở hữu từng bản ghi thông báo.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên, Giảng viên, Doanh nghiệp, Quản trị viên hệ thống, Thư ký khoa, Trưởng khoa.
  - Tiếp nhận, xem danh sách, tìm kiếm, đánh dấu đã đọc hoặc xóa thông báo cá nhân.
- **Tác nhân quản trị vận hành**: Quản trị viên, Quản trị kỹ thuật (IT Admin), Thư ký khoa.
  - Soạn và phát thông báo thủ công hàng loạt theo phạm vi đối tượng; theo dõi dòng sự kiện kiểm toán hệ thống kết hợp tại trung tâm thông báo quản trị.
- **Tác nhân hệ thống**: Bộ lập lịch trình duyệt phía máy khách và dịch vụ ghi nhận thông báo nội bộ tự động tạo bản ghi khi các nghiệp vụ học vụ khác kích hoạt.

**e. Điều kiện trước**
- Người dùng đã đăng nhập thành công và có phiên làm việc hợp lệ với mã định danh người dùng xác định.
- Đối với tính năng phát thông báo thủ công và xem nhật ký kiểm toán kết hợp, người dùng phải thuộc nhóm vai trò được cấp quyền quản trị phù hợp.
- Đối với các thao tác thay đổi trạng thái dữ liệu, mã phiên CSRF hợp lệ phải được cung cấp kèm yêu cầu HTTP phương thức POST.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Hành động xử lý (`action`) | Chuỗi ký tự | Có | Tham số truy vấn hoặc thân yêu cầu POST | Thuộc tập hợp `list`, `mark_read`, `mark_all_read`, `delete` | Xác định thao tác đọc hoặc cập nhật thông báo |
| Thẻ bộ lọc (`tab`) | Chuỗi ký tự | Không | Tham số truy vấn GET khi `action=list` | Giá trị `unread` hoặc `all` (mặc định `unread`) | Lọc hiển thị thông báo chưa đọc hoặc toàn bộ |
| Mã thông báo (`id`) | Số nguyên dương | Có (khi `mark_read` hoặc `delete`) | Dữ liệu biểu mẫu POST | Số nguyên dương lớn hơn 0, thuộc quyền sở hữu của người dùng hiện tại | Định danh duy nhất bản ghi thông báo cần thao tác |
| Mã chống giả mạo (`csrf_token`) | Chuỗi ký tự | Có (với mọi thao tác ghi) | Phiên làm việc / header hoặc thân POST | Khớp với mã CSRF lưu trong phiên người dùng | Ngăn chặn giả mạo yêu cầu liên trang |
| Số trang phân trang (`page`) | Số nguyên | Không | Tham số truy vấn GET tại trang lịch sử | Phải là số nguyên dương từ 1 trở lên (thực tế mã nguồn ở một số cổng chưa chặn giá trị nhỏ hơn 1) | Điều hướng trang danh sách lịch sử thông báo |
| Tiêu đề, nội dung, mức độ, liên kết, nhóm nhận | Chuỗi ký tự | Có (khi phát thông báo thủ công) | Biểu mẫu phát thông báo quản trị | Tiêu đề và nội dung không rỗng; nhóm nhận thuộc nhóm cho phép; mức độ thuộc `info`, `success`, `warning`, `error` | Nội dung và phạm vi phân phối thông báo thủ công |

**g. Quy trình nghiệp vụ**
1. Khi các nghiệp vụ nguồn (phân công, duyệt đề tài, duyệt đề cương, duyệt thực tập) kích hoạt hoặc Quản trị viên phát thông báo thủ công, dịch vụ thông báo nội bộ ghi bản ghi vào bảng thông báo kèm loại cảnh báo và đường dẫn đích.
2. Khi người dùng mở các cổng có tích hợp hộp chuông thông báo, trình duyệt tự động gửi yêu cầu lấy danh sách thông báo chưa đọc và lưu mã CSRF để phục vụ các thao tác sau đó.
3. Khi tab trình duyệt đang mở, bộ định thời phía máy khách định kỳ thăm dò bản cập nhật mới; nếu phát hiện số lượng chưa đọc tăng lên, hệ thống phát âm thanh thông báo tổng hợp ngoại tuyến và gộp các thông báo trùng lặp tiêu đề, loại và liên kết để hiển thị gọn gàng.
4. Người dùng có thể nhấn chọn từng thông báo để đánh dấu đã đọc và điều hướng tới liên kết nghiệp vụ tương ứng, đánh dấu đã đọc toàn bộ hoặc xóa thông báo khỏi hộp thư cá nhân.
5. Tại cổng Quản trị, người vận hành có thể chuyển đổi thẻ xem giữa hộp thư cá nhân, biểu mẫu phát thông báo hàng loạt và bảng theo dõi sự kiện kiểm toán phân trang.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng | Truy cập giao diện cổng thông tin hoặc mở bảng điều khiển hộp chuông | Trình duyệt tải giao diện; máy khách gửi yêu cầu GET lấy danh sách thông báo chưa đọc kèm tổng số bản ghi |
| 2 | Hệ thống | Xác thực phiên đăng nhập và truy vấn cơ sở dữ liệu theo mã người dùng | Trả về JSON gồm danh sách thông báo mới nhất (giới hạn tối đa 25 mục), số lượng chưa đọc, tổng số thông báo và mã CSRF hiện hành |
| 3 | Máy khách trình duyệt | Phân tích dữ liệu và cập nhật huy hiệu số lượng trên biểu tượng chuông | Gộp các thông báo cùng tiêu đề, loại và liên kết; phát âm báo cục bộ nếu có thông báo mới so với lần kiểm tra trước |
| 4 | Người dùng | Thực hiện thao tác đánh dấu đã đọc một mục, đánh dấu tất cả hoặc xóa | Gửi yêu cầu HTTP POST kèm hành động, mã thông báo (nếu có) và mã CSRF đến máy chủ |
| 5 | Hệ thống | Kiểm tra phương thức POST, xác thực CSRF, kiểm tra định dạng số nguyên và quyền sở hữu theo mã người dùng | Cập nhật trạng thái đã đọc hoặc xóa bản ghi khỏi bảng thông báo và trả về kết quả JSON thành công |
| 6 | Quản trị viên (tùy chọn) | Chọn nhóm người nhận, nhập tiêu đề, nội dung và gửi thông báo thủ công | Hệ thống kiểm tra CSRF, lặp tạo bản ghi thông báo cho danh sách người dùng đang hoạt động và hiển thị kết quả tổng số người nhận |

**i. Luồng thay thế**
- **Lọc và tìm kiếm tức thời không tải lại trang tại cổng Giảng viên**: Hệ thống tải trước tối đa 150 thông báo gần nhất khi mở trang; khi Giảng viên chọn bộ lọc trạng thái đọc, nhóm phân loại ngữ nghĩa (đăng ký hướng dẫn, đề cương/khóa luận, báo cáo tiến độ, hội đồng/chấm điểm) hoặc gõ từ khóa tìm kiếm, giao diện thực hiện lọc ngay tại máy khách với độ trễ 0 mili-giây và cập nhật chỉ số đếm trực tiếp.
- **Mở bảng điều khiển thông báo tại cổng Quản trị có tích hợp nhật ký kiểm toán**: Khi Quản trị viên chuyển sang thẻ theo dõi hệ thống, giao diện gọi API phân trang nhật ký kiểm toán để hiển thị chi tiết tác nhân, hành động và thực thể tác động theo thời gian thực.
- **Kích hoạt thông báo tại cổng Sinh viên**: Do giao diện thanh điều hướng cổng Sinh viên không nạp bộ đồng bộ thời gian thực, số lượng thông báo chưa đọc chỉ được truy vấn một lần ở phía máy chủ mỗi khi người dùng tải lại hoặc chuyển trang.

**j. Luồng ngoại lệ**
- **Yêu cầu không hợp lệ hoặc chưa đăng nhập** *(đã kiểm chứng trong mã nguồn API trung tâm)*: Trả về mã HTTP 401 nếu chưa đăng nhập, HTTP 405 nếu gọi các thao tác ghi bằng phương thức GET, HTTP 403 nếu thiếu hoặc sai mã CSRF, HTTP 422 nếu hành động không hợp lệ hoặc mã thông báo không phải số nguyên dương, và HTTP 404 nếu bản ghi không tồn tại hoặc thuộc về người dùng khác.
- **Lệch phương thức HTTP tại cổng Sinh viên và Doanh nghiệp** *(lỗi thực tế ghi nhận trong mã nguồn)*: Khi Sinh viên hoặc Doanh nghiệp bấm nút đánh dấu đã đọc, đánh dấu tất cả hoặc xóa trên trang lịch sử thông báo, mã nguồn phía trình duyệt vẫn gửi yêu cầu bằng phương thức GET không kèm mã CSRF; API trung tâm từ chối bằng mã HTTP 405 và lỗi bị khối xử lý ngoại lệ phía máy khách nuốt im lặng khiến thao tác không có tác dụng trên dữ liệu thật.
- **Lỗi tham số trang nhỏ hơn hoặc bằng 0** *(lỗi thực tế ghi nhận trong mã nguồn)*: Khi tham số `page` trên URL (Uniform Resource Locator) của trang thông báo Sinh viên, Doanh nghiệp hoặc API nhật ký kiểm toán có giá trị bằng 0 hoặc số âm, phép tính vị trí bắt đầu truy vấn cho kết quả âm gây ngoại lệ SQL (Structured Query Language); riêng API nhật ký kiểm toán còn trả nguyên văn thông báo ngoại lệ kỹ thuật trong phản hồi JSON với mã HTTP 200.
- **Liên kết lịch sử thông báo của Trưởng khoa bị lỗi 404** *(lỗi thực tế ghi nhận trong mã nguồn)*: Thanh bên dựng đường dẫn lịch sử theo tên vai trò cho mọi vai trò không thuộc nhóm thư ký hoặc quản trị viên, dẫn đến nút xem tất cả thông báo của Trưởng khoa trỏ tới tệp không tồn tại.
- **Lời gọi thông báo bị gãy khi phê duyệt nghị quyết bảo vệ** *(lỗi thực tế ghi nhận trong mã nguồn)*: Dịch vụ xử lý bảo vệ gọi hàm gửi thông báo chưa được định nghĩa bên trong khối bắt ngoại lệ, làm thông báo duyệt đề cương/bảo vệ ở luồng này không được phát hành dù giao dịch nghiệp vụ chính vẫn hoàn tất.

**k. Quy tắc nghiệp vụ**
- `BR-G17-01`: Mọi thao tác làm thay đổi trạng thái hoặc xóa thông báo qua API trung tâm bắt buộc sử dụng phương thức POST, kèm mã CSRF hợp lệ và chỉ được tác động lên bản ghi có mã người dùng trùng khớp với người dùng đang đăng nhập (chống lỗi IDOR — Insecure Direct Object Reference / Tham chiếu đối tượng trực tiếp không an toàn).
- `BR-G17-02`: Danh sách trả về qua API trung tâm giới hạn tối đa 25 thông báo mới nhất mỗi lần đồng bộ; phía máy khách tự động gộp nhóm các thông báo trùng bộ ba thuộc tính tiêu đề, loại và đường dẫn đích.
- `BR-G17-03`: Bộ thăm dò thời gian thực chỉ chạy khi trạng thái hiển thị của tài liệu trình duyệt đang ở chế độ hiện hành với chu kỳ 25 giây, và tự đồng bộ lại khi người dùng quay lại tab nếu lần đồng bộ gần nhất cách hiện tại trên 20 giây.
- `BR-G17-04`: Các thông báo thủ công do Quản trị viên phát hành chỉ gửi tới các tài khoản chưa bị xóa mềm (`deleted_at` rỗng).
- *Ghi nhận thiếu sót thực thi quy tắc*: Cổng Sinh viên và Doanh nghiệp chưa tuân thủ `BR-G17-01` ở mã gọi phía trình duyệt; hệ thống còn tồn tại các điểm cuối API thông báo thế hệ cũ song song với API trung tâm khiến bề mặt bảo mật chưa đồng nhất hoàn toàn.

**l. Dữ liệu đầu ra**
- Phản hồi JSON chuẩn hóa chứa trạng thái thực thi, số lượng thông báo chưa đọc, tổng số thông báo, danh sách đối tượng thông báo và mã CSRF hiện hành (hoặc mã lỗi HTTP 401/403/404/405/422).
- Giao diện danh sách hộp thư thông báo phân trang hoặc lọc ngữ nghĩa, hộp chuông nổi trên thanh công cụ kèm âm báo cục bộ.
- Danh sách nhật ký kiểm toán phân trang cho Quản trị viên tại thẻ giám sát.

**m. Điều kiện sau**
- **Thành công**: Trạng thái `is_read` của bản ghi thông báo được cập nhật thành đã đọc hoặc bản ghi bị xóa khỏi cơ sở dữ liệu; chỉ số chưa đọc trên huy hiệu chuông được tính toán lại chính xác; thao tác phát thông báo thủ công tạo đầy đủ bản ghi cho các tài khoản mục tiêu.
- **Thất bại**: Cơ sở dữ liệu không thay đổi trạng thái; tại cổng Sinh viên và Doanh nghiệp khi gặp lỗi 405, trạng thái chưa đọc vẫn giữ nguyên trên máy chủ dù giao diện có thể không cảnh báo lỗi rõ ràng cho người dùng.

**n. Dữ liệu liên quan**
- Bảng `notifications`: Khóa chính `id`; khóa ngoại `user_id` tham chiếu `users.id` (ràng buộc `ON DELETE CASCADE`); các cột `title`, `message`, `type` (`enum('success','warning','info','error')`), `link`, `is_read`, `created_at`.
- Bảng `users`: Cung cấp danh sách người dùng hợp lệ đang hoạt động (`id`, `role`, `deleted_at`) khi phát thông báo thủ công và kiểm tra xác thực.
- Bảng `audit_logs`: Đọc kết hợp tại trung tâm thông báo Quản trị viên để hiển thị luồng sự kiện vận hành hệ thống.

**o. Mối liên hệ với các chức năng khác**
- Nhận sự kiện kích hoạt từ hầu hết các nhóm nghiệp vụ học vụ: đăng ký và phân công đề tài (Nhóm 3–4), xét duyệt đề cương và nộp bài (Nhóm 5–6), quản lý thực tập doanh nghiệp (Nhóm 7), hội đồng và công bố điểm (Nhóm 8–10).
- Kết hợp chặt chẽ với chức năng phát hành thông báo chung (`FN-G17-02`) và nhắc hạn tự động (`FN-G17-04`) làm đầu vào dữ liệu cho hộp chuông.
- Liên kết hiển thị luồng giám sát từ nhật ký kiểm toán (`FN-G19-02`).

**p. Kỹ thuật triển khai**
- Tầng ứng dụng sử dụng dịch vụ thông báo tập trung làm đầu mối chèn bản ghi đơn lẻ hoặc kèm xếp hàng thư điện tử, kết hợp một điểm cuối API RESTful chuẩn hóa để phục vụ đọc và biến đổi trạng thái.
- Tầng trình duyệt triển khai lớp quản lý đồng bộ bất đồng bộ dùng giao diện lập trình Fetch API kèm quản lý chu kỳ hiển thị trang và sinh âm thanh cảnh báo bằng giao diện Web Audio API hoàn toàn ngoại tuyến mà không cần tệp âm thanh ngoài.
- Giao diện lịch sử cổng Giảng viên ứng dụng kỹ thuật kết xuất và lọc tức thời hoàn toàn tại máy khách trên tập dữ liệu nạp sẵn.

**q. Ý nghĩa thực tiễn**
Chức năng đóng vai trò hệ thần kinh giao tiếp nội bộ giúp Giảng viên, Quản trị viên và Sinh viên phản ứng kịp thời với các mốc kiểm duyệt khóa luận và thực tập mà không cần phụ thuộc hoàn toàn vào thư điện tử ngoài hay kiểm tra thủ công. Tuy nhiên, việc tồn tại lỗi 405 ở cổng Sinh viên và Doanh nghiệp làm giảm đáng kể trải nghiệm người dùng cuối ở hai vai trò có tần suất tương tác cao nhất.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Cốt lõi API trung tâm, dịch vụ chèn thông báo, bộ đồng bộ chuông phía trình duyệt và giao diện lịch sử tại cổng Giảng viên và Quản trị viên đã hoạt động ổn định và có kiểm thử tự động xác nhận. Tuy nhiên, chức năng còn nhiều hạn chế kỹ thuật cần khắc phục ngay: (1) cổng Sinh viên và Doanh nghiệp gọi thao tác cập nhật/xóa thông báo bằng phương thức GET không kèm mã CSRF nên bị máy chủ từ chối với mã HTTP 405; (2) nút chuyển đến lịch sử thông báo của Trưởng khoa trên thanh điều hướng trỏ vào đường dẫn 404 không tồn tại; (3) cổng Sinh viên thiếu bộ đồng bộ thời gian thực trên thanh điều hướng và nhúng sai mẫu chân trang quản trị vào bố cục trang; (4) tham số phân trang nhỏ hơn 1 tại trang Sinh viên, Doanh nghiệp và API nhật ký kiểm toán gây lỗi truy vấn offset âm, đồng thời API nhật ký kiểm toán để lọt thông báo ngoại lệ thô trong JSON; (5) thao tác phát thông báo hàng loạt ở Quản trị thực hiện lặp truy vấn chèn đơn lẻ (N+1) và còn nút xóa giả ở giao diện Quản trị; (6) các điểm cuối API thông báo cũ chưa được hợp nhất hoàn toàn; và (7) luồng gọi gửi thông báo trong dịch vụ xử lý nghị quyết bảo vệ đang gọi hàm không tồn tại.

**s. Bằng chứng mã nguồn**
- Điểm cuối API trung tâm: `src/api/notifications.php` (dòng 10–51: kiểm tra `isLoggedIn()`, tách nhánh `GET` cho `action=list`, bắt buộc `POST` + `CsrfManager::validateToken()` + `filter_var(..., FILTER_VALIDATE_INT)` + `WHERE id = ? AND user_id = ?` cho `mark_read`, `mark_all_read`, `delete`).
- Các điểm cuối API phụ và kế thừa: `src/api/notifications_audit.php` (dòng 5–38: `checkRoles(['admin', 'it_admin', 'secretary'])`, lỗi tính `$offset = ($page - 1) * $limit` khi `$page <= 0` và rò rỉ `$e->getMessage()` tại dòng 37); `src/api/get_notifications.php` (dòng 1–20); `src/api/get_unread_notifications.php` (dòng 1–35); `src/api/read_notifications.php` (dòng 1–46, dùng `classes/CsrfManager` đọc JSON thô).
- Lớp dịch vụ thông báo và điểm gọi bị lỗi: `src/services/NotificationService.php` (dòng 1–93: phương thức `NotificationService::send()`); `src/services/DefenseService.php` (dòng 66, 87, 111 gọi hàm chưa định nghĩa `sendNotification(...)` trong `try/catch`, được gọi từ `src/modules/Defense/Application/ApproveDefenseResolution.php:83`).
- Giao diện đồng bộ máy khách và thanh điều hướng: `src/assets/js/notification-center.js` (dòng 11–559: lớp `NotificationManager`, chu kỳ 25.000 ms, ngưỡng đồng bộ 20.000 ms khi `visibilitychange`, phương thức `playChime()` dùng `AudioContext`, phương thức `mutate()` dùng `POST` với `URLSearchParams`); `src/includes/sidebar.php` (dòng 622–684: dựng chuông `#notiPanel`, dòng 674–676 tạo `$history_url = BASE_URL . "/$role/notifications.php"` dẫn tới `/dean/notifications.php` 404 cho vai trò `dean`); `src/includes/student_navbar.php` (dòng 365–373: truy vấn trực tiếp `COUNT(*)` không nạp `notification-center.js`).
- Giao diện quản lý thông báo theo cổng:
  - `src/lecturer/notifications.php` (dòng 1–564: `checkRole('lecturer')`, nạp 150 bản ghi, hàm `applyNotificationFilters()`, gọi `window.notiManager.mutate(...)` chuẩn POST + CSRF).
  - `src/admin/notifications.php` (dòng 1–401: `checkRoles(['it_admin', 'admin', 'secretary'])`, phát thông báo hàng loạt N+1 qua `NotificationService::send()`, hàm JS rỗng `deleteNoti()` tại dòng 395–398, gọi `api/notifications_audit.php`).
  - `src/student/notifications.php` (dòng 1–245: lỗi `offset` âm tại dòng 32–33; mã JS dòng 197–240 gửi `fetch('../api/notifications.php?action=...')` bằng GET không có CSRF; dòng 242 nhúng sai `../includes/footer.php`).
  - `src/enterprise/notifications.php` (dòng 1–196: lỗi `offset` âm tại dòng 28–29; mã JS dòng 133–193 gửi GET không có CSRF tới `../api/notifications.php`).
- Kiểm thử tự động liên quan: `src/tests/test_defense_notifications_contract.php` (16 ca kiểm thử HTTP và MySQL xác minh hợp đồng bảo mật của `api/notifications.php`), `src/tests/test_ai_up_sec_h2.php` (dòng 113–139), `src/tests/test_aux_local_runtime.php` (dòng 55–62), `src/tests/test_p1_csrf_matrix.php`.

---

### 8.2. Phát hành thông báo chung toàn khoa và theo đợt

**a. Mã chức năng**
- `FN-G17-02`: Phát hành thông báo chung toàn khoa và theo đợt

**b. Mô tả chức năng**
Chức năng cho phép các cán bộ quản lý đào tạo (Thư ký khoa, Quản trị viên, Quản trị kỹ thuật, Trưởng khoa) đăng tải thông báo chính thức mang tính thông tư, điều hành hoặc khẩn cấp kèm phân loại danh mục, đồng thời tự động nhân bản thông báo đó vào hộp chuông cá nhân và tùy chọn xếp hàng đợi gửi thư điện tử hàng loạt đến toàn bộ Sinh viên và Giảng viên đang hoạt động, cũng như xem danh sách lịch sử và thu hồi thông báo đã đăng.

**c. Mục đích**
- Tạo kênh phát ngôn chính thống ở cấp độ toàn khoa để phổ biến lịch trình, quy chế, thay đổi đột xuất hoặc thông báo khẩn.
- Đảm bảo tính lan tỏa đa kênh (bảng tin thông báo chung, hộp thông báo cá nhân và thư điện tử) chỉ trong một thao tác phát hành duy nhất.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Thư ký khoa, Quản trị viên, Quản trị kỹ thuật, Trưởng khoa.
  - Soạn thảo, phân loại, đánh dấu khẩn cấp, lựa chọn gửi kèm thư điện tử, đăng tải và xóa thông báo chung.
- **Tác nhân thụ hưởng** *(theo thiết kế nghiệp vụ nhưng chưa có giao diện đọc bảng tin riêng)*: Sinh viên, Giảng viên đang hoạt động (`account_status` đang kích hoạt).

**e. Điều kiện trước**
- Người thao tác đã đăng nhập và có một trong bốn vai trò: Thư ký khoa, Quản trị viên, Quản trị kỹ thuật hoặc Trưởng khoa.
- Phiên làm việc có sẵn mã CSRF phục vụ thao tác thêm mới thông báo.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Tiêu đề thông báo (`title`) | Chuỗi ký tự | Có | Biểu mẫu phát hành trên trang quản trị | Không được rỗng sau khi loại bỏ khoảng trắng đầu cuối | Tiêu đề ngắn gọn của thông báo chung |
| Nội dung thông báo (`content`) | Chuỗi văn bản dài | Có | Biểu mẫu phát hành trên trang quản trị | Không được rỗng | Nội dung chi tiết thông tư hoặc thông báo |
| Danh mục (`category`) | Chuỗi ký tự | Không | Danh sách chọn trên biểu mẫu | Thuộc tập giá trị cấu hình sẵn (Chung, Học vụ, Thực tập, Hội đồng) | Phân nhóm ngữ cảnh của thông báo |
| Cờ khẩn cấp (`is_urgent`) | Boolean / Hộp kiểm | Không | Hộp kiểm trên biểu mẫu | Giá trị nhị phân bật/tắt | Gắn tiền tố `[KHẨN]` vào tiêu đề và đổi loại cảnh báo |
| Tùy chọn gửi thư điện tử (`send_email`) | Boolean / Hộp kiểm | Không | Hộp kiểm trên biểu mẫu | Giá trị nhị phân bật/tắt | Kích hoạt xếp hàng gửi email đồng loạt cho người nhận |
| Mã chống giả mạo (`csrf_token`) | Chuỗi ký tự | Có (cho cả đăng mới và xóa) | Trường ẩn trong biểu mẫu POST | Khớp mã CSRF tập trung (`CsrfManager::validateToken`) | Chống tấn công giả mạo khi tạo hoặc gỡ thông báo |
| Mã thông báo cần gỡ (`delete_id`) | Chuỗi định danh đã mã hóa | Có (khi gỡ) | Trường ẩn trong biểu mẫu POST | Gửi qua POST kèm CSRF và xóa mềm (`deleted_at`) | Xác định thông báo chung cần gỡ khỏi danh sách hiển thị |

**g. Quy trình nghiệp vụ**
1. Cán bộ quản lý truy cập trang quản lý thông báo chung, nhập tiêu đề, nội dung, chọn danh mục, bật tùy chọn khẩn cấp và/hoặc gửi kèm email rồi nhấn phát hành qua biểu mẫu POST kèm CSRF tập trung.
2. Hệ thống gắn nhãn danh mục (và tiền tố `[KHẨN]` nếu được chọn) vào tiêu đề cuối cùng và lưu bản ghi `(title, content)` vào bảng lưu trữ thông báo chung.
3. Ngay sau khi lưu bản ghi chính, hệ thống truy vấn toàn bộ Sinh viên và Giảng viên có trạng thái tài khoản hoạt động và chưa bị xóa mềm, thực hiện chèn hàng loạt bản ghi vào hộp thông báo cá nhân với loại hợp lệ (`warning` nếu khẩn cấp, `info` nếu thông thường) kèm đường dẫn mặc định về bảng điều khiển theo vai trò.
4. Nếu tùy chọn gửi thư điện tử được kích hoạt, hệ thống thoát mã HTML cho tiêu đề/nội dung rồi đưa thông điệp vào hàng đợi gửi thư điện tử cho mọi người nhận có địa chỉ email hợp lệ.
5. Khi cần thu hồi, cán bộ quản lý gửi biểu mẫu POST kèm mã CSRF và định danh mã hóa để hệ thống cập nhật dấu thời gian xóa mềm (`deleted_at`) cho thông báo chung.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Mở trang phát hành thông báo chung | Hệ thống kiểm tra vai trò hợp lệ và truy vấn danh sách các thông báo chung chưa xóa mềm theo thứ tự mới nhất |
| 2 | Cán bộ quản lý | Nhập tiêu đề, nội dung, chọn danh mục, cờ khẩn cấp, tùy chọn gửi email và gửi biểu mẫu POST | Hệ thống kiểm tra mã CSRF tập trung và kiểm tra tiêu đề, nội dung không rỗng |
| 3 | Hệ thống | Định dạng tiêu đề ghép danh mục/khẩn cấp và lưu bản ghi thông báo chung | Ghi nhận bản ghi mới vào bảng lưu trữ thông báo chung (`title`, `content`; không ghi cột người tạo do DB thực tế thiếu cột này) |
| 4 | Hệ thống | Truy vấn danh sách Sinh viên và Giảng viên đang hoạt động để phân phối hộp chuông | Thực hiện chèn hàng loạt bản ghi thông báo cá nhân với loại `warning` hoặc `info` |
| 5 | Hệ thống (nếu chọn gửi email) | Thoát HTML nội dung, duyệt từng tài khoản có email và xếp hàng đợi thư điện tử | Chèn các bản ghi vào bảng hàng đợi thư điện tử với trạng thái chờ xử lý và hiển thị thông báo thành công |

**i. Luồng thay thế**
- **Gỡ thông báo chung đã phát hành**: Khi cán bộ quản lý bấm gỡ một bản ghi trên giao diện danh sách lịch sử, biểu mẫu gửi qua phương thức POST kèm kiểm tra CSRF tập trung và giải mã định danh để cập nhật dấu thời gian xóa mềm (`deleted_at`); các bản ghi đã phát sang hộp chuông cá nhân và hàng đợi email không bị xóa theo.

**j. Luồng ngoại lệ**
- **Từ chối phân quyền**: Nếu người dùng không thuộc bốn vai trò quản trị được cấp phép, hệ thống chặn truy cập trước khi hiển thị biểu mẫu.
- **Sai hoặc thiếu mã CSRF khi tạo mới hoặc gỡ tin**: Hệ thống ngắt xử lý và trả mã lỗi bảo mật HTTP 403.
- **Các lỗi bảo mật và lược đồ cũ đã khắc phục (P0)**: Đã thay giá trị loại không hợp lệ (`warning`/`info`), chuyển thao tác gỡ bỏ từ GET sang POST + CSRF + xóa mềm, dùng hàm thoát HTML trong nội dung email và cắt đoạn tóm tắt đa byte an toàn cho tiếng Việt.
- **Hạn chế còn tồn tại**: Nhãn danh mục hiển thị trên thẻ bài viết vẫn lấy chữ cái đầu theo từng byte (hiện an toàn với các mã chuyên mục tiếng Anh không dấu) và chưa có giao diện đọc bảng thông báo chung tại cổng Sinh viên/Giảng viên/Doanh nghiệp.

**k. Quy tắc nghiệp vụ**
- `BR-G17-05`: Thông báo chung chỉ được phát hành tự động xuống hộp thông báo cá nhân của các tài khoản có vai trò Sinh viên hoặc Giảng viên đang ở trạng thái kích hoạt (`account_status = 'active'`) và chưa bị xóa mềm (`deleted_at IS NULL`); vai trò Doanh nghiệp hiện không nằm trong đối tượng nhận tự động của luồng này.
- `BR-G17-06`: Đường dẫn điều hướng gắn kèm trong hộp chuông cá nhân trỏ mặc định về bảng điều khiển chính tương ứng theo vai trò của từng người nhận.
- *Khoảng trống quy tắc*: Hệ thống thiếu hoàn toàn giao diện hiển thị bảng tin thông báo chung ở phía Sinh viên, Giảng viên và Doanh nghiệp, khiến dữ liệu lưu tại bảng thông báo chung thực chất chỉ xem được ở chính trang quản trị sau khi phát hành.

**l. Dữ liệu đầu ra**
- Bản ghi mới (hoặc cập nhật `deleted_at`) trong bảng thông báo chung (`announcements`).
- Tập bản ghi hộp chuông cá nhân (`notifications`) với `type` là `'warning'` hoặc `'info'` cho Sinh viên và Giảng viên đang hoạt động.
- Tập bản ghi trong hàng đợi thư điện tử (`mail_queue`) nếu tùy chọn gửi email được kích hoạt.
- Bảng danh sách lịch sử các thông báo chung đã phát hành kèm thông báo trạng thái thao tác trên giao diện quản trị.

**m. Điều kiện sau**
- **Thành công**: Thông báo chung được lưu (hoặc ẩn mềm khi gỡ) trên lịch sử trang quản trị; Sinh viên và Giảng viên nhận được bản sao hợp lệ trong hộp chuông và/hoặc bản ghi chờ gửi email.
- **Thất bại**: Nếu thiếu tiêu đề/nội dung hoặc sai CSRF ở bất kỳ thao tác POST nào, hệ thống từ chối và giữ nguyên dữ liệu.

**n. Dữ liệu liên quan**
- Bảng `announcements`: Khóa chính `id`; các cột `title`, `content`, `created_at`, `deleted_at` (theo thiết kế lược đồ chuẩn V3 có thêm `created_by` tham chiếu `users.id`, nhưng CSDL vận hành thực tế trong container không có cột `created_by`).
- Bảng `notifications`: Lưu bản sao thông báo cá nhân kèm `type` (`enum('success','warning','info','error')`).
- Bảng `mail_queue`: Lưu hàng đợi thư điện tử khi người phát hành bật tùy chọn gửi email.
- Bảng `users`: Lọc danh sách người nhận (`id`, `email`, `role`, `account_status`, `deleted_at`).

**o. Mối liên hệ với các chức năng khác**
- Đẩy dữ liệu trực tiếp sang trung tâm thông báo trong ứng dụng (`FN-G17-01`) thông qua bảng thông báo cá nhân.
- Tái sử dụng kênh xếp hàng gửi thư bất đồng bộ (`FN-G17-03`) khi phát hành đồng loạt qua email.

**p. Kỹ thuật triển khai**
- Biểu mẫu quản trị dựng trên trang PHP hợp nhất xử lý biểu mẫu và hiển thị lịch sử, kết hợp truy vấn chèn chọn lọc (`INSERT ... SELECT`) để phát tán thông báo hộp chuông trong một câu lệnh đơn, trong khi phần xếp hàng email thực hiện lặp tuần tự qua dịch vụ thư điện tử.
- Đã chuẩn hóa kiểm tra CSRF tập trung qua `CsrfManager::validateToken()` / `CsrfManager::getFieldHtml()` cho cả thao tác đăng tin và xóa mềm qua POST, kết hợp thoát mã XSS khi dựng nội dung email và danh sách hiển thị.

**q. Ý nghĩa thực tiễn**
Chức năng giúp giảm thiểu thao tác lặp lại cho Thư ký khoa khi cần ban hành các thông báo học vụ diện rộng. Các lỗi bảo mật xóa qua GET không CSRF, truyền sai giá trị liệt kê thông báo và nhúng thô tiêu đề chưa thoát HTML vào email đã được khắc phục; tuy vậy, hệ thống vẫn cần bổ sung màn hình bảng tin chung cho Sinh viên và Giảng viên đọc trực tiếp thông báo cũng như đồng bộ cột người tạo trên lược đồ CSDL thực tế.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Trang phát hành và quản lý thông báo chung cho phép nhập liệu, lưu trữ, xóa mềm qua POST được bảo vệ CSRF tập trung và phát tán thông báo hộp chuông hợp kiểu liệt kê (`warning`/`info`) kèm thoát mã XSS trong nội dung thư điện tử (đã được xác minh bởi bộ kiểm thử tự động trong container). Tuy nhiên, chức năng vẫn còn các hạn chế thực tế: (1) chưa có trang giao diện nào của Sinh viên, Giảng viên hay Doanh nghiệp truy vấn hiển thị dữ liệu từ bảng thông báo chung ngoài chính trang quản trị; (2) lệnh chèn thông báo vẫn chưa ghi cột người tạo do bảng thông báo trên CSDL vận hành thực tế chưa có cột này so với lược đồ chuẩn; và (3) nhãn danh mục vẫn cắt ký tự đầu theo đơn byte.

**s. Bằng chứng mã nguồn**
- Giao diện và xử lý nghiệp vụ: `src/admin/announcements.php` (dòng 1–210):
  - Phân quyền `checkRoles(['secretary', 'admin', 'it_admin', 'dean'])` (dòng 4).
  - Kiểm tra CSRF tập trung qua `CsrfManager::validateToken()` khi POST (dòng 12–15) và chèn `CsrfManager::getFieldHtml()` vào biểu mẫu đăng tin và gỡ tin (dòng 117, 138).
  - Chèn bảng `announcements (title, content)` bỏ qua cột `created_by` (dòng 26; phù hợp cấu trúc bảng `announcements` thực tế trong container thiếu cột `created_by` dù `database/schema_canon_v3.sql` có khai báo).
  - Chèn `notifications` dùng `$notiType = $is_urgent ? 'warning' : 'info'` (dòng 28), hợp lệ với `enum('success','warning','info','error')`.
  - Thoát mã HTML bằng `htmlE($title)` và `nl2br(htmlE($content))` trước khi đưa vào `MailService::queue()` (dòng 39–40).
  - Xóa mềm qua POST + CSRF (`UPDATE announcements SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?`, dòng 50–57) thay cho xóa vật lý qua GET.
  - Cắt chuỗi đơn byte `substr($category, 0, 1)` tại dòng 125 (dù giá trị `<option>` là ASCII `General/Academic/Exam/System/Urgent`).
- Kiểm chứng không có người đọc bảng `announcements` ở cổng ngoài: truy vấn toàn bộ mã nguồn `src/` cho thấy chỉ có `src/admin/announcements.php` truy xuất bảng `announcements`.
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS: xác nhận bảo vệ CSRF tập trung, không xóa GET và không dùng `'danger'`), `src/tests/test_p1_csrf_matrix.php` (36/36 PASS), `src/tests/test_m75_final_readiness.php`.

---

### 8.3. Hàng đợi email bất đồng bộ và gửi thư điện tử SMTP

**a. Mã chức năng**
- `FN-G17-03`: Hàng đợi email bất đồng bộ và gửi thư điện tử SMTP
  - `FN-G17-03.1`: Đóng gói mẫu HTML và đưa thư vào hàng đợi hoặc gửi đồng bộ
  - `FN-G17-03.2`: Giao tiếp tầng truyền tải SMTP thô qua socket có TLS/SSL và chế độ kiểm thử cục bộ
  - `FN-G17-03.3`: Tác vụ nền xử lý theo lô hàng đợi thư điện tử và thử lại khi lỗi

**b. Mô tả chức năng**
Chức năng đảm bảo việc gửi thư điện tử thông báo học vụ, xác nhận đăng ký, cấp lại mật khẩu và nhắc nhở tiến độ diễn ra tách biệt khỏi luồng phản hồi HTTP chính thông qua một bảng hàng đợi trung gian trong cơ sở dữ liệu, kết hợp bộ gửi SMTP viết thuần bằng socket mạng có hỗ trợ mã hóa TLS/SSL (Transport Layer Security / Secure Sockets Layer), xác thực tài khoản gửi, cơ chế chặn chạy không mã hóa trên môi trường sản xuất và tác vụ nền quét gửi theo lô.

**c. Mục đích**
- Ngăn tình trạng treo hoặc chậm giao diện người dùng khi máy chủ thư điện tử phản hồi chậm hoặc khi phát hành thông báo hàng loạt.
- Loại bỏ phụ thuộc vào gói thư viện gửi thư bên ngoài bằng máy khách SMTP nội sinh an toàn, có kiểm soát chứng chỉ máy chủ và cơ chế ngắt an toàn khi thiếu cấu hình bảo mật.

**d. Tác nhân tham gia**
- **Tác nhân kích hoạt**: Các dịch vụ nghiệp vụ học vụ (phát thông báo, quên mật khẩu, thông báo nhắc hạn, bảng tin quản trị).
  - Yêu cầu đưa thư vào hàng đợi hoặc gọi gửi đồng bộ đối với thư khẩn (như mã OTP đặt lại mật khẩu).
- **Tác nhân xử lý nền**: Tiến trình tác vụ hàng đợi chạy qua giao diện dòng lệnh CLI (Command-Line Interface) hoặc bộ lập lịch hệ thống (hiện chưa được cấu hình lịch chạy tự động trong hạ tầng đóng gói).
- **Tác nhân ngoài**: Máy chủ chuyển tiếp thư điện tử SMTP bên ngoài (hoặc bộ thu thư thử nghiệm cục bộ khi chạy kiểm thử).

**e. Điều kiện trước**
- Các biến môi trường cấu hình SMTP (`SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ENCRYPTION`) đã được nạp hợp lệ.
- Ở môi trường khác môi trường phát triển cục bộ, bắt buộc cấu hình giao thức mã hóa (`tls` hoặc `ssl`), tên người dùng định dạng email hợp lệ và mật khẩu không rỗng; nếu không thỏa mãn, dịch vụ từ chối kết nối theo nguyên tắc đóng an toàn (`fail-closed`).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Địa chỉ nhận (`to`) | Chuỗi email | Có | Hàm gọi từ dịch vụ nghiệp vụ hoặc bảng hàng đợi | Định dạng email hợp lệ, không chứa ký tự xuống dòng `\r`, `\n` (chống chèn tiêu đề giả mạo) | Địa chỉ hộp thư người nhận |
| Tiêu đề thư (`subject`) | Chuỗi ký tự | Có | Hàm gọi từ dịch vụ nghiệp vụ | Không chứa ký tự xuống dòng `\r`, `\n` | Chủ đề thư điện tử (được mã hóa chuẩn Base64 UTF-8) |
| Nội dung thư (`body`) | Chuỗi HTML | Có | Hàm gọi từ dịch vụ nghiệp vụ | Được bọc tự động vào khung mẫu HTML chuẩn trước khi lưu/gửi | Nội dung thông báo gửi cho người dùng |
| Độ ưu tiên (`priority`) | Số nguyên | Không | Tham số hàm xếp hàng (mặc định `0`) | Số nguyên dùng để sắp xếp thứ tự lấy lô | Đẩy thư quan trọng lên xử lý trước |
| Tham số cấu hình SMTP | Chuỗi / Số nguyên | Có | Biến môi trường cấu hình hệ thống | Cổng trong dải 1–65535; kiểu mã hóa `tls`, `ssl` hoặc `none` (chỉ ở môi trường cục bộ) | Thông số kết nối và xác thực máy chủ gửi thư |

**g. Quy trình nghiệp vụ**
1. Dịch vụ nghiệp vụ gọi thao tác xếp hàng; hệ thống bọc nội dung thông báo vào khung mẫu giao diện HTML có thương hiệu học vụ rồi ghi một bản ghi trạng thái chờ xử lý vào bảng hàng đợi thư điện tử.
2. Đối với luồng gửi đồng bộ (khi cần phản hồi tức thì), hệ thống chuyển thẳng yêu cầu qua máy khách SMTP mà không qua bảng hàng đợi.
3. Theo thiết kế tác vụ nền, tiến trình xử lý hàng đợi lấy tối đa 50 bản ghi có trạng thái chờ hoặc đã lỗi nhưng số lần thử dưới 3, sắp xếp theo độ ưu tiên giảm dần và thời gian tạo tăng dần.
4. Tiến trình chuyển các bản ghi đã chọn sang trạng thái đang gửi, thiết lập kết nối socket bảo mật với máy chủ SMTP (xác thực chứng chỉ máy chủ, thực hiện `STARTTLS` hoặc SSL, xác thực tài khoản), gửi từng thư một (có áp dụng kỹ thuật chấm đầu dòng `dot-stuffing` và giới hạn thời gian chờ 5 giây), rồi cập nhật trạng thái thành công hoặc lỗi kèm tăng bộ đếm số lần thử.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Dịch vụ nghiệp vụ | Gọi chức năng xếp hàng đợi thư điện tử kèm địa chỉ nhận, tiêu đề, nội dung và độ ưu tiên | Hệ thống bọc nội dung vào mẫu HTML chuẩn và chèn bản ghi với trạng thái `pending` (chờ xử lý), `attempts = 0` |
| 2 | Tác vụ xử lý hàng đợi | Khởi chạy truy vấn lấy tối đa 50 bản ghi `pending` hoặc `failed` có `attempts < 3` | Khóa lô xử lý logic bằng cách cập nhật các bản ghi tìm được sang trạng thái `sending` |
| 3 | Tác vụ xử lý hàng đợi | Mở kết nối socket SMTP tới máy chủ thư thông qua lớp dịch vụ truyền tải | Thực hiện bắt tay `EHLO`, nâng cấp kênh mã hóa `STARTTLS`/`SSL`, xác thực `AUTH LOGIN` với tài khoản gửi đã cấu hình |
| 4 | Tác vụ xử lý hàng đợi | Truyền lần lượt thông tin phong bì `MAIL FROM`, `RCPT TO`, tiêu đề mã hóa UTF-8 và thân thư HTML | Nếu máy chủ SMTP phản hồi mã 250, cập nhật bản ghi sang `sent` kèm thời điểm gửi; nếu lỗi, ghi nhận `failed` và tăng `attempts` thêm 1 |
| 5 | Tác vụ xử lý hàng đợi | Đóng kết nối SMTP sau khi duyệt hết lô | Giải phóng tài nguyên socket và xuất thống kê số lượng thành công/thất bại |

**i. Luồng thay thế**
- **Gửi đồng bộ trực tiếp**: Khi nghiệp vụ cần gửi ngay (không chờ hàng đợi), dịch vụ thư gọi trực tiếp bộ gửi SMTP với nội dung đã bọc mẫu HTML và trả về giá trị đúng/sai cho hàm gọi.
- **Chế độ thu thư cục bộ khi kiểm thử**: Trong kịch bản kiểm thử tích hợp cục bộ có khai báo đường dẫn tệp thu thư thử nghiệm, lớp dịch vụ truyền tải có thể ghi nội dung thư ra tệp văn bản thay vì mở kết nối ra mạng ngoài.

**j. Luồng ngoại lệ**
- **Lỗi cấu hình thiếu an toàn ở môi trường không phải cục bộ**: Nếu thiếu máy chủ, cổng, email người gửi, hoặc cố chạy không mã hóa hay mật khẩu rỗng ngoài máy chủ cục bộ, dịch vụ SMTP ngắt ngay và trả về lỗi cấu hình không sẵn sàng (`EMAIL_NOT_CONFIGURED`).
- **Các lỗi chặn thực thi ở tác vụ hàng đợi và đóng kết nối SMTP đã khắc phục (P2)**: Đã sửa tác vụ hàng đợi lấy địa chỉ gửi từ cấu hình dịch vụ SMTP hợp lệ thay cho hằng số chưa định nghĩa trước đây, bổ sung chặn chỉ chạy dòng lệnh CLI ở cấp mã nguồn và sửa hàm đóng kết nối gửi chuẩn ký tự ngắt dòng thực tế `CRLF`.
- **Hạn chế vận hành còn tồn đọng**: Thư mục chứa tác vụ nền vẫn chưa được chặn bổ sung trong cấu hình máy chủ web Apache; tác vụ hàng đợi chưa dùng khóa giao dịch/tiến trình đồng thời nên vẫn tiềm ẩn rủi ro trùng lô và thiếu cơ chế thu hồi các bản ghi bị kẹt ở trạng thái đang gửi (`sending`) nếu tiến trình dừng đột ngột; đồng thời chưa cấu hình tiến trình lập lịch định kỳ chạy sẵn trong cụm container.

**k. Quy tắc nghiệp vụ**
- `BR-G17-07`: Mỗi bản ghi trong hàng đợi thư điện tử được phép thử lại tối đa 3 lần (`attempts < 3`) trước khi ngừng thử tự động.
- `BR-G17-08`: Kích thước lô mỗi lần quét hàng đợi giới hạn tối đa 50 thư, ưu tiên theo trường độ ưu tiên giảm dần và thứ tự thời gian tạo tăng dần.
- `BR-G17-09`: Kết nối SMTP bắt buộc bật xác minh chứng chỉ ngang hàng và tên máy chủ (`verify_peer`, `verify_peer_name`), áp dụng thời gian chờ socket 5 giây và chặn mọi ký tự điều khiển xuống dòng trong địa chỉ nhận và tiêu đề để ngăn tấn công chèn tiêu đề SMTP.

**l. Dữ liệu đầu ra**
- Bản ghi hàng đợi mới được tạo hoặc được cập nhật trạng thái (`pending` chuyển sang `sending`, rồi `sent` hoặc `failed`), số lần thử `attempts`, thông điệp lỗi `error_message` và mốc thời gian `sent_at`.
- Thư điện tử định dạng HTML gửi đến hộp thư người nhận (hoặc tệp nhật ký thư trong kiểm thử cục bộ).

**m. Điều kiện sau**
- **Thành công**: Bản ghi mang trạng thái `sent` và lưu thời điểm gửi hoàn tất.
- **Thất bại**: Bản ghi mang trạng thái `failed`, tăng bộ đếm `attempts`, lưu thông báo lỗi kỹ thuật; riêng trường hợp tiến trình bị ngắt giữa chừng vẫn còn nguy cơ để kẹt bản ghi ở trạng thái `sending` do chưa có bộ thu hồi tự động.

**n. Dữ liệu liên quan**
- Bảng `mail_queue`: Khóa chính `id`; khóa ngoại `user_id` tham chiếu `users.id` (`ON DELETE SET NULL`); các cột `recipient_email`, `subject`, `body`, `priority`, `status` (`enum('pending','sending','sent','failed')`), `attempts`, `error_message`, `created_at`, `sent_at`.

**o. Mối liên hệ với các chức năng khác**
- Được sử dụng làm tầng truyền tải email cho chức năng phát hành thông báo chung (`FN-G17-02`), dịch vụ thông báo trung tâm khi bật cờ gửi email (`FN-G17-01`), và tác vụ nhắc hạn báo cáo tuần (`FN-G17-04`).
- Phục vụ các quy trình xác thực tài khoản và khôi phục mật khẩu ở nhóm quản lý danh tính.

**p. Kỹ thuật triển khai**
- Lớp dịch vụ thư đóng vai trò mặt tiền (Facade) cung cấp giao diện xếp hàng vào cơ sở dữ liệu và gửi trực tiếp.
- Lớp vận chuyển SMTP xây dựng bằng hàm mở luồng socket mạng thuần của PHP hỗ trợ nâng cấp mã hóa TLS tường minh (`STARTTLS`) hoặc ngầm định (`SSL`), mã hóa tiêu đề UTF-8 dạng Base64 và chuẩn hóa dấu chấm đầu dòng RFC 5321.

**q. Ý nghĩa thực tiễn**
Việc xây dựng máy khách SMTP thuần có cơ chế kiểm soát TLS chặt chẽ giúp hệ thống không phụ thuộc bên thứ ba và phòng ngừa lộ thông tin xác thực qua kênh truyền không mã hóa. Lỗi tham chiếu hằng số khi gửi thư và lỗi đóng phiên SMTP đã được khắc phục kèm bảo vệ chạy dòng lệnh; tuy vậy, do cụm container triển khai chưa cấu hình bộ lập lịch tự động và hàng đợi chưa có khóa chống xử lý trùng bản ghi, cơ chế gửi email bất đồng bộ vẫn cần bổ sung lớp điều phối vận hành để chạy tự động hoàn toàn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Tầng đóng gói mẫu thư, xếp hàng vào cơ sở dữ liệu, giao diện gửi SMTP trực tiếp và tác vụ quét hàng đợi đã hoạt động và vượt qua các kiểm thử cấu hình SMTP, ngắt phiên chuẩn RFC và bảo vệ thực thi dòng lệnh (CLI) trong container. Tuy vậy, luồng xử lý hàng đợi vẫn còn hạn chế vận hành: (1) chưa dùng khóa giao dịch chống tranh chấp trước khi đổi trạng thái lô thư và chưa có cơ chế khôi phục bản ghi kẹt trạng thái đang gửi; (2) thư mục chứa tác vụ nền chưa được chặn trong quy tắc máy chủ web bên cạnh lớp kiểm tra CLI trong mã; và (3) cấu hình cụm máy chủ triển khai không chạy sẵn bộ lập lịch định kỳ nên phải kích hoạt thủ công từ dòng lệnh.

**s. Bằng chứng mã nguồn**
- Lớp đóng gói và xếp hàng thư: `src/services/MailService.php` (dòng 4–81: phương thức `queue()`, `send()`, `wrapTemplate()`).
- Lớp máy khách SMTP socket thuần: `src/services/SmtpService.php` (dòng 4–129: `configuration()` kiểm tra cấu hình bắt buộc và chặn gửi không mã hóa ngoài cục bộ; `send()`, `openConnection()`, `authenticate()`, `sendPayload()`; `closeConnection()` đã sửa gửi chuẩn `QUIT\r\n` thay cho chuỗi thoát literal).
- Tác vụ nền xử lý hàng đợi: `src/cron/process_mail_queue.php`:
  - Đã bổ sung chặn truy cập web (`PHP_SAPI !== 'cli'`) và lấy địa chỉ gửi từ `SmtpService::configuration()['username']` thay cho hằng số `SMTP_USER` chưa định nghĩa.
  - Vẫn chưa dùng khóa `FOR UPDATE` trước khi chuyển trạng thái lô tối đa 50 thư sang `'sending'`; `src/.htaccess` (dòng 6) vẫn chưa liệt kê `cron`.
- Hạ tầng triển khai thiếu bộ lập lịch: `docker-compose.yml` (dòng 1–129) và `docker/php/Dockerfile` (dòng 1–55) không khai báo tiến trình `cron`, worker hay dịch vụ lập lịch nào.
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P2-SMTP-01` PASS trong container: xác nhận chặn CLI, lấy cấu hình từ `SmtpService::configuration()` và bắt chính xác khung `QUIT\r\n` qua `stream_socket_pair`), `src/tests/test_aux_integrations_restore.php` (45/45 PASS trong container), `src/tests/test_aux_local_runtime.php` (bị chặn khi chạy container thông thường do yêu cầu `DISPOSABLE_ONLY`).

---

### 8.4. Nhắc nhở hạn mốc học vụ và báo cáo tuần định kỳ

**a. Mã chức năng**
- `FN-G17-04`: Nhắc nhở hạn mốc học vụ và báo cáo tuần định kỳ
  - `FN-G17-04.1`: Giả lập tác vụ nhắc hạn nộp đề cương khóa luận theo chu kỳ tải trang
  - `FN-G17-04.2`: Tác vụ nền nhắc nộp nhật ký thực tập doanh nghiệp và báo cáo tuần khóa luận định kỳ
  - `FN-G17-04.3`: Kiểm tra quá hạn phân công giảng viên hướng dẫn

**b. Mô tả chức năng**
Chức năng tự động rà soát các mốc thời gian học vụ quan trọng và tiến độ nộp báo cáo hàng tuần của Sinh viên để phát hành cảnh báo kịp thời: (1) phát thông báo trong ứng dụng khi hạn nộp đề cương khóa luận hoặc thực tập còn từ 0 đến 3 ngày đối với các hồ sơ đăng ký đang chờ duyệt đề cương; (2) quét danh sách thực tập doanh nghiệp đang diễn ra và khóa luận đang thực hiện chưa có báo cáo trong 7 ngày gần nhất để gửi thông báo hộp chuông kèm thư điện tử nhắc nhở; và (3) ghi nhận sự kiện quá hạn phân công theo cấu hình đợt.

**c. Mục đích**
- Giảm tỷ lệ Sinh viên trễ hạn nộp đề cương và nhật ký thực tập tuần, giúp Giảng viên hướng dẫn và bộ phận quản trị đào tạo theo sát tiến độ thực tế.
- Tự động hóa quy trình đôn đốc tiến độ thay cho thao tác rà soát và nhắc nhở thủ công của Thư ký khoa.

**d. Tác nhân tham gia**
- **Tác nhân kích hoạt**: Bộ giả lập lịch trình gắn vào quá trình nạp giao diện web (cho luồng nhắc hạn nộp đề cương) và tiến trình CLI hoặc bộ lập lịch hệ thống (cho luồng nhắc báo cáo tuần và kiểm tra hạn phân công).
- **Tác nhân thụ hưởng**: Sinh viên đang thực hiện khóa luận tốt nghiệp hoặc thực tập doanh nghiệp; Quản trị viên theo dõi tổng kết quá hạn.

**e. Điều kiện trước**
- Bảng cài đặt hệ thống có chứa giá trị ngày hạn mốc hợp lệ tương ứng với loại hình đăng ký.
- Hồ sơ đăng ký khóa luận hoặc thực tập doanh nghiệp đang ở trạng thái được duyệt và đang trong khung thời gian hiệu lực (trong 12 tuần đầu đối với thực tập hoặc 15 tuần đầu đối với khóa luận).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mốc hạn nộp (`deadline_thesis`, `deadline_internship`) | Chuỗi ngày | Có | Bảng cài đặt hệ thống | Định dạng ngày tháng hợp lệ để tính khoảng chênh lệch ngày | Mốc hạn cuối để tính số ngày còn lại trước khi cảnh báo |
| Tệp đánh dấu lần chạy gần nhất | Số nguyên timestamp | Không | Tệp tạm hệ thống | Khoảng cách tối thiểu 43.200 giây (12 giờ) giữa hai lần chạy | Hạn chế tần suất chạy tác vụ giả lập khi người dùng nạp trang |
| Hồ sơ đăng ký và tiến độ báo cáo tuần | Bản ghi SQL | Có | Bảng đăng ký, bảng thực tập và bảng báo cáo tuần | Phải có trạng thái được duyệt/đang diễn ra và chưa nộp báo cáo trong 7 ngày gần nhất | Tập đối tượng cần nhận nhắc nhở định kỳ |

**g. Quy trình nghiệp vụ**
1. **Nhánh nhắc hạn đề cương theo chu kỳ tải trang**: Mỗi khi một trang dùng khung đầu trang hoặc thanh bên được nạp, hệ thống kiểm tra tệp đánh dấu thời gian chạy gần nhất trong thư mục tạm; nếu đã quá 12 giờ, hệ thống cập nhật dấu thời gian rồi đọc mốc hạn khóa luận và thực tập trong bảng cài đặt hệ thống.
2. Hệ thống tính số ngày còn lại đến hạn; nếu nằm trong khoảng 0 đến 3 ngày, hệ thống lọc danh sách Sinh viên đã được duyệt đăng ký nhưng trạng thái đề cương vẫn đang chờ, kiểm tra xem trong 24 giờ qua Sinh viên đó đã nhận thông báo nhắc hạn hay chưa rồi mới chèn thông báo mới.
3. **Nhánh nhắc báo cáo tuần (tác vụ nền)**: Tác vụ quét các đợt thực tập doanh nghiệp đang diễn ra có ngày bắt đầu trong vòng 12 tuần và không có báo cáo tuần doanh nghiệp nào trong 7 ngày gần nhất; sau đó quét các khóa luận đã duyệt đề cương trong vòng 15 tuần và không có báo cáo tuần khóa luận nào trong 7 ngày gần nhất, gọi dịch vụ thông báo kèm tùy chọn xếp hàng gửi thư điện tử nhắc nhở.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng bất kỳ | Nạp trang web sử dụng phần đầu trang hoặc thanh bên chung | Hệ thống kích hoạt kiểm tra bộ nhớ đệm thời gian chạy tác vụ nhắc hạn (ngưỡng khóa 12 giờ) |
| 2 | Hệ thống | Đọc cài đặt hạn mốc từ bảng cấu hình hệ thống | Kiểm tra điều kiện còn 0 đến 3 ngày trước hạn; nếu thỏa mãn, truy vấn các đăng ký có đề cương đang chờ |
| 3 | Hệ thống | Kiểm tra trùng lặp thông báo cùng tiêu đề trong 24 giờ gần nhất cho từng Sinh viên | Chèn thông báo cảnh báo vào hộp chuông của các Sinh viên chưa được nhắc trong 24 giờ |
| 4 | Bộ lập lịch (thiết kế dự kiến) | Thực thi tác vụ nhắc nhở báo cáo tuần định kỳ | Rà soát nhóm thực tập (tối đa 12 tuần) và nhóm khóa luận (tối đa 15 tuần) bị trống báo cáo quá 7 ngày |
| 5 | Hệ thống | Phát hành thông báo kèm cờ xếp hàng thư điện tử nhắc Sinh viên nộp nhật ký tuần | Tạo bản ghi thông báo hộp chuông và đưa thư nhắc nhở vào hàng đợi gửi email |

**i. Luồng thay thế**
- **Quá hạn phân công**: Tác vụ kiểm tra hạn phân công rà soát các đợt đăng ký và điều kiện tự động phân công sau khi hết hạn đăng ký theo thiết lập hệ thống.

**j. Luồng ngoại lệ**
- **Sai lệch tên khóa cấu hình hạn mốc giữa trang cài đặt và dịch vụ nhắc hạn** *(lỗi thực tế ghi nhận trong mã nguồn)*: Giao diện cài đặt quản trị cho phép cập nhật các khóa hạn nộp đề cương và mã nguồn cuối (`deadline_proposal`, `deadline_final_code`), trong khi tác vụ nhắc hạn lại truy vấn hai khóa khác (`deadline_thesis`, `deadline_internship`), dẫn đến tác vụ nhắc hạn không nhận được cập nhật từ giao diện quản trị nếu hai khóa cũ chưa được gieo sẵn.
- **Đã khắc phục truy vấn cột ngày đăng ký và chặn CLI ở tác vụ nhắc báo cáo tuần (P1)**: Nhánh khóa luận đã sử dụng đúng cột `registration_date` khớp lược đồ V3 và chặn truy cập qua HTTP trực tiếp vào tệp tác vụ tuần.
- **Chạy nhắc hạn dư thừa hai lần mỗi trang và liên kết đích sai** *(lỗi thực tế trong mã nguồn)*: Hàm nhắc hạn được gọi ở cả tệp phần đầu trang lẫn tệp thanh bên trong cùng một yêu cầu HTTP; thông báo được tạo chứa đường dẫn tương đối không có tiền tố vai trò sinh viên dễ gây lỗi 404 khi nhấn từ trang khác; và tệp thời gian chạy nằm trong thư mục tạm không có khóa nguyên tử (`flock`) nên dễ chạy trùng khi nhiều yêu cầu đến đồng thời lúc hết chu kỳ 12 giờ.
- **Các hạn chế còn tồn tại về bảo vệ web và lịch trình**: Tác vụ kiểm tra hạn phân công liên quan vẫn thiếu lớp chặn CLI, cấu hình máy chủ web Apache chưa liệt kê chặn thư mục chứa tác vụ nền, tác vụ nhắc tuần vẫn thiếu khóa/cờ chống gửi nhắc trùng trong tuần và chạy truy vấn N+1, đồng thời cụm container chưa cấu hình tiến trình lập lịch hệ thống chạy định kỳ.

**k. Quy tắc nghiệp vụ**
- `BR-G17-10`: Tác vụ nhắc hạn đề cương chạy theo chu kỳ tối thiểu 12 giờ (43.200 giây) một lần và chỉ phát cảnh báo khi thời gian đến hạn còn trong khoảng từ 0 đến 3 ngày (`0 <= days_left <= 3`), với khoảng giãn cách tối thiểu 24 giờ giữa hai lần nhắc liên tiếp cho cùng một Sinh viên.
- `BR-G17-11`: Nhắc nhở báo cáo tuần áp dụng cho Sinh viên thực tập doanh nghiệp đang diễn ra trong khung tối đa 12 tuần (84 ngày) và Sinh viên khóa luận đã duyệt đề cương trong khung tối đa 15 tuần (105 ngày) nếu chưa có bản ghi báo cáo tuần nào trong 7 ngày gần nhất.
- *Lưu ý vận hành*: Sau khi sửa cột ngày đăng ký (`registration_date`) và bật chặn CLI (P1), tác vụ nhắc tuần vẫn thiếu kiểm tra chống gửi trùng trong tuần và chưa có tiến trình lập lịch chạy tự động trong container.

**l. Dữ liệu đầu ra**
- Bản ghi thông báo nhắc hạn trong bảng thông báo cá nhân kèm tiêu đề cảnh báo và đường dẫn tương đối.
- Bản ghi hàng đợi thư điện tử nhắc nộp nhật ký tuần (khi tác vụ tuần được thực thi từ dòng lệnh hoặc có bộ lập lịch).
- Tệp lưu mốc thời gian thực thi giả lập tác vụ định kỳ trong thư mục tạm của hệ điều hành.

**m. Điều kiện sau**
- **Thành công**: Nhánh nhắc hạn đề cương phát thông báo trong hộp chuông tối đa mỗi 24 giờ một lần (khi cài đặt có khóa `deadline_thesis`/`deadline_internship`); tác vụ nhắc báo cáo tuần chạy hợp lệ qua CLI với cột `registration_date` đúng lược đồ.
- **Hạn chế khi vận hành**: Do sai lệch khóa cấu hình hạn mốc, thiếu cờ chống gửi trùng trong tuần và chưa có bộ lập lịch Docker tự động, quy trình nhắc nhở hàng tuần hiện phải kích hoạt qua dòng lệnh thay vì chạy nền tự động.

**n. Dữ liệu liên quan**
- Bảng `system_settings`: Lưu khóa và giá trị hạn mốc (`setting_key`, `setting_value`).
- Bảng `registrations`: Lưu thông tin đăng ký khóa luận/thực tập (`id`, `student_id`, `type` không tồn tại nhưng có `topic_id`, `status`, `outline_status`, `registration_date`).
- Bảng `enterprise_internships`: Lưu thông tin thực tập doanh nghiệp (`id`, `student_id`, `start_date`, `status`).
- Bảng `weekly_reports` và `enterprise_weekly_reports`: Kiểm tra ngày báo cáo gần nhất theo khóa ngoại liên kết đợt thực tập/đăng ký.
- Bảng `notifications` và `mail_queue`: Lưu kết quả thông báo phát sinh.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc vào cấu hình hệ thống tại chức năng quản trị tham số (`FN-G19-01`) để xác định ngày hạn mốc.
- Gửi đầu ra thông qua chức năng trung tâm thông báo (`FN-G17-01`) và hàng đợi email (`FN-G17-03`).
- Giám sát dữ liệu đầu vào từ quy trình nộp đề cương (Nhóm 5) và nhật ký thực tập/báo cáo tuần (Nhóm 6–7).

**p. Kỹ thuật triển khai**
- Sử dụng mẫu thiết kế giả lập tác vụ định kỳ (`pseudo-cron`) gắn vào vòng đời hiển thị giao diện web, điều tiết tần suất bằng tệp lưu mốc dấu thời gian trong thư mục tạm hệ thống.
- Tác vụ nhắc tuần sử dụng câu lệnh truy vấn gộp theo nhóm lấy mốc thời gian nộp báo cáo lớn nhất để xác định bản ghi chậm nộp, lặp tuần tự phát thông báo.

**q. Ý nghĩa thực tiễn**
Trong bối cảnh môi trường triển khai container không chạy sẵn dịch vụ lập lịch nền, cơ chế giả lập nhắc hạn theo chu kỳ tải trang là giải pháp tạm thời giúp hệ thống vẫn kích hoạt cảnh báo hạn đề cương. Tuy nhiên, về lâu dài cần thay thế bằng dịch vụ lập lịch chuẩn có khóa chống trùng lặp và đồng nhất các khóa cấu hình hạn nộp để tránh bỏ sót thông báo nhắc nhở cho Sinh viên.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Cả hai nhánh nhắc hạn đề cương theo chu kỳ tải trang và tác vụ nhắc nhở báo cáo tuần định kỳ đã có mã thực thi khớp lược đồ CSDL hiện hành (tác vụ tuần đã sửa dùng đúng cột ngày đăng ký thay cho cột không tồn tại và bổ sung lớp bảo vệ chỉ chạy CLI, được xác nhận qua kiểm thử tự động trong container). Tuy nhiên, chức năng vẫn còn nhiều hạn chế vận hành: (1) bộ nhắc giả lập đọc sai tên khóa cấu hình hạn nộp so với màn hình cài đặt quản trị, sinh đường dẫn đích thiếu tiền tố cổng sinh viên và được gọi lặp ở hai tệp giao diện; (2) tác vụ nhắc tuần vẫn thực hiện truy vấn N+1 và chưa có cờ chống gửi trùng nhiều lần trong tuần; (3) tác vụ kiểm tra hạn phân công vẫn thiếu lớp chặn truy cập web qua HTTP và thư mục nền chưa có quy tắc chặn trong tệp cấu hình web; và (4) không có tiến trình lập lịch định kỳ chạy sẵn trong cụm container triển khai.

**s. Bằng chứng mã nguồn**
- Bộ nhắc hạn giả lập theo chu kỳ tải trang: `src/services/NotificationService.php` (dòng 94–143: phương thức `triggerDeadlineCronjob()`, sử dụng `sys_get_temp_dir() . '/ctut_cron_last_run.txt'` với ngưỡng `43200` giây, truy vấn `system_settings` khóa `deadline_thesis` và `deadline_internship`, kiểm tra lặp trong 24 giờ bằng truy vấn N+1, gắn đường dẫn tương đối `'submissions.php'`).
- Điểm gọi trùng lặp trên giao diện: `src/includes/header.php` (dòng 3) và `src/includes/sidebar.php` (dòng 6) cùng gọi `NotificationService::triggerDeadlineCronjob($pdo)`.
- Tác vụ nhắc nhở báo cáo tuần: `src/cron/weekly_logbook_reminder.php`:
  - Đã bổ sung chặn truy cập HTTP (`PHP_SAPI !== 'cli'`) và chuẩn hóa nhánh khóa luận dùng `r.registration_date` thay cho `$r['created_at']`.
  - Vẫn còn truy vấn `fetchOne()` N+1 trong vòng lặp, thiếu chặn gửi trùng theo tuần và `src/.htaccess` (dòng 6) vẫn bỏ sót thư mục `cron/`.
- Tác vụ kiểm tra hạn phân công liên quan: `src/cron/check_deadline.php` (dòng 1–64, vẫn thiếu chặn `PHP_SAPI !== 'cli'`).
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P1-SCHEMA-01` PASS: xác nhận chặn CLI và thay thế `$r['created_at']` bằng `r.registration_date`), `src/tests/test_aux_local_runtime.php` (yêu cầu môi trường dùng một lần `DISPOSABLE_ONLY`).

---

## Tổng kết nhóm 17

### Bảng tổng kết trạng thái triển khai

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai |
| :--- | :--- | :---: | :--- |
| `FN-G17-01` | Trung tâm thông báo trong ứng dụng và đồng bộ thời gian thực | 3 | Đã triển khai nhưng còn hạn chế |
| `FN-G17-02` | Phát hành thông báo chung toàn khoa và theo đợt | 0 | Đã triển khai nhưng còn hạn chế |
| `FN-G17-03` | Hàng đợi email bất đồng bộ và gửi thư điện tử SMTP | 3 | Đã triển khai nhưng còn hạn chế |
| `FN-G17-04` | Nhắc nhở hạn mốc học vụ và báo cáo tuần định kỳ | 3 | Đã triển khai nhưng còn hạn chế |
| **Tổng cộng** | **4 chức năng** | **9** | **4 Đã triển khai nhưng còn hạn chế; 0 Đang triển khai hoặc chưa hoàn chỉnh** |

### Danh sách sai lệch thực tế giữa tài liệu, giao diện và mã nguồn/CSDL

1. **Lệch phương thức HTTP giữa giao diện và API trung tâm gây lỗi 405 ở cổng Sinh viên và Doanh nghiệp (`FN-G17-01`)**: `src/student/notifications.php` (dòng 197–240) và `src/enterprise/notifications.php` (dòng 133–193) vẫn gọi `fetch('../api/notifications.php?action=...')` bằng phương thức HTTP GET không kèm CSRF, trong khi `src/api/notifications.php` (dòng 16–18) bắt buộc phương thức POST và mã CSRF cho `mark_read`, `mark_all_read`, `delete`, dẫn đến toàn bộ thao tác trên hai trang này bị từ chối với HTTP 405 và nuốt lỗi ở phía máy khách.
2. **Liên kết lịch sử thông báo của Trưởng khoa dẫn tới trang 404 (`FN-G17-01`)**: `src/includes/sidebar.php` (dòng 674–676) tạo đường dẫn `$history_url = BASE_URL . "/$role/notifications.php"` cho mọi vai trò ngoài `['secretary', 'it_admin', 'admin']`, làm tài khoản vai trò `dean` bị trỏ tới `/dean/notifications.php` không tồn tại.
3. **Lỗi tính offset phân trang âm và lộ chi tiết ngoại lệ (`FN-G17-01`)**: `src/student/notifications.php` (dòng 32–33), `src/enterprise/notifications.php` (dòng 28–29) và `src/api/notifications_audit.php` (dòng 9–10) không giới hạn `$page = max(1, ...)`, gây giá trị `OFFSET` âm khi `page <= 0`; đồng thời `src/api/notifications_audit.php` (dòng 37) trả trực tiếp `$e->getMessage()` trong JSON ở HTTP 200.
4. **Hàm thông báo bị gãy khi duyệt nghị quyết bảo vệ (`FN-G17-01`)**: `src/services/DefenseService.php` (dòng 66, 87, 111) gọi hàm chưa từng định nghĩa `sendNotification(...)` bên trong khối `try/catch`, khiến thông báo sau khi phê duyệt nghị quyết không được tạo.
5. **Thông báo chung chỉ ghi một chiều dù đã vá CSRF/enum xóa (`FN-G17-02`)**: Đã sửa `src/admin/announcements.php` dùng `CsrfManager::validateToken()`, truyền `$notiType = 'warning'/'info'`, thoát XSS email bằng `htmlE()` và xóa mềm qua POST; tuy nhiên vẫn chưa có màn hình ở cổng Sinh viên/Giảng viên/Doanh nghiệp đọc bảng `announcements`, và bảng `announcements` trên CSDL container thiếu cột `created_by` dù `database/schema_canon_v3.sql` có khai báo.
6. **Hàng đợi email đã vá lỗi SMTP_USER/QUIT/CLI nhưng vẫn thiếu khóa lô và bộ lập lịch container (`FN-G17-03`)**: `src/cron/process_mail_queue.php` đã thêm chặn `PHP_SAPI !== 'cli'` và đọc địa chỉ gửi từ `SmtpService::configuration()`, còn `SmtpService::closeConnection()` đã gửi chuẩn `QUIT\r\n` (xác minh bởi `test_p0_p1_p2_remediation.php`); vẫn còn thiếu `FOR UPDATE`, thiếu `cron/` trong `src/.htaccess` và chưa có tiến trình cron chạy trong `docker-compose.yml` hay `docker/php/Dockerfile`.
7. **Tác vụ nhắc tuần đã sửa `registration_date` và chặn CLI, còn hạn chế khóa cấu hình và `check_deadline.php` (`FN-G17-04`)**: `src/cron/weekly_logbook_reminder.php` đã thêm `PHP_SAPI !== 'cli'` và đổi sang `r.registration_date`, nhưng `NotificationService::triggerDeadlineCronjob()` vẫn đọc sai khóa `deadline_thesis`/`deadline_internship` so với `src/admin/settings.php` (`deadline_proposal`/`deadline_final_code`) và `src/cron/check_deadline.php` vẫn chưa có chặn CLI.
