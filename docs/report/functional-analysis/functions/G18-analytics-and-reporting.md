# Nhóm 18: Thống kê và báo cáo

## Tổng quan nhóm chức năng

Nhóm chức năng Thống kê và báo cáo phục vụ nhu cầu theo dõi tình trạng vận hành theo thời gian thực cho từng vai trò, phân tích các chỉ số đo lường hiệu suất cốt lõi KPI (Key Performance Indicator) cấp quản trị đào tạo, và xuất dữ liệu sang các định dạng bảng tính XLSX (Office Open XML Spreadsheet), tài liệu PDF (Portable Document Format) và tệp nén hàng loạt ZIP theo quy chuẩn biểu mẫu nhà trường. Nhóm gồm bốn chức năng nghiệp vụ trọng tâm: (1) Bảng điều khiển tổng quan theo vai trò kết hợp cơ chế tự làm mới; (2) Phân tích chỉ số học vụ KPI và tỷ lệ hoàn thành; (3) Trung tâm xuất báo cáo bảng biểu và hồ sơ cá nhân; và (4) Xuất biểu mẫu quy chế đánh giá, báo cáo tổng hợp đợt và đóng gói hàng loạt.

Qua khảo sát trực tiếp mã nguồn hiện hành, hệ thống đã có cải thiện quan trọng so với các ghi nhận kiểm toán trước đây ở một số điểm chốt an toàn và vận hành ngoại tuyến: mã phản hồi nhanh QR (Quick Response) điểm danh thực tập tại bảng điều khiển Sinh viên đã chuyển sang bộ sinh nội bộ ngoại tuyến hoàn toàn không gọi dịch vụ ngoài; màn hình Sinh viên và luồng xuất kết quả đã áp dụng điều kiện chỉ hiển thị/xuất điểm khi trạng thái chấm điểm được chốt chính thức (`finalized`). Tuy nhiên, nhiều chỉ số tĩnh cứng (hardcoded), các nút nhắc nhở giả lập phía trình duyệt, lỗi bộ đếm giao diện ghi đè nhãn thiếu dữ liệu thành `0.0`, lỗi truy xuất cột không tồn tại khi xuất nhật ký PDF thực tập, tình trạng bỏ qua tham số lọc theo đợt khi nén báo cáo hàng loạt và thiếu lớp bảo vệ CSRF ở một số điểm cuối xuất vẫn đang tồn tại.

---

## Đặc tả chi tiết các chức năng

### 8.1. Bảng điều khiển tổng quan theo vai trò và tự làm mới dữ liệu

**a. Mã chức năng**
- `FN-G18-01`: Bảng điều khiển tổng quan theo vai trò và tự làm mới dữ liệu
  - `FN-G18-01.1`: Bảng điều khiển quản trị, thư ký khoa và trưởng khoa
  - `FN-G18-01.2`: Bảng điều khiển giảng viên hướng dẫn và cơ chế thăm dò làm mới 45 giây
  - `FN-G18-01.3`: Bảng điều khiển thích ứng năm trạng thái của sinh viên và mã QR điểm danh ngoại tuyến
  - `FN-G18-01.4`: Bảng điều khiển doanh nghiệp tiếp nhận thực tập và gợi ý ứng viên tham khảo

**b. Mô tả chức năng**
Chức năng cung cấp màn hình trang chủ chuyên biệt sau khi đăng nhập cho sáu vai trò trong hệ thống (Quản trị viên, Quản trị kỹ thuật, Thư ký khoa, Trưởng khoa, Giảng viên, Sinh viên và Doanh nghiệp), tổng hợp các thẻ thống kê nghiệp vụ, danh sách việc cần xử lý gấp, dòng sự kiện gần nhất, tiến độ thực hiện theo giai đoạn và bộ cập nhật số liệu tự động định kỳ qua API cho giao diện giảng viên.

**c. Mục đích**
- Cung cấp cái nhìn tổng thể tức thời về khối lượng công việc, sinh viên chưa được phân công, hồ sơ chờ duyệt và cảnh báo trễ hạn cho từng nhóm người dùng.
- Tự động điều chỉnh trải nghiệm giao diện Sinh viên theo đúng giai đoạn học vụ thực tế từ lúc chưa đăng ký cho đến khi chốt điểm chính thức.

**d. Tác nhân tham gia**
- **Quản trị viên, Quản trị kỹ thuật, Thư ký khoa, Trưởng khoa**: Theo dõi thống kê toàn khoa, danh sách sinh viên chưa có hướng dẫn, nhật ký thao tác gần đây và thông số vận hành 24 giờ gần nhất (với Quản trị kỹ thuật).
- **Giảng viên**: Theo dõi sĩ số hướng dẫn, đăng ký chờ duyệt, đề cương mới, sinh viên trễ báo cáo tuần quá 7 ngày và nhận số liệu cập nhật nền tự động.
- **Sinh viên**: Theo dõi trạng thái hồ sơ, mốc tiến độ khóa luận hoặc tuần thực tập, mã QR điểm danh trực tiếp tại doanh nghiệp và điểm tổng kết sau khi được chốt chính thức.
- **Doanh nghiệp**: Theo dõi chỉ tiêu tuyển thực tập, thực tập sinh đang tiếp nhận, báo cáo chờ nhận xét và khối gợi ý ứng viên mang tính tham khảo từ trí tuệ nhân tạo.

**e. Điều kiện trước**
- Người dùng đã đăng nhập thành công và vượt qua kiểm tra phân quyền vai trò tương ứng với từng cổng bảng điều khiển.
- Đối với Sinh viên, dữ liệu hiển thị phụ thuộc vào trạng thái bản ghi đăng ký hoặc thực tập hiện hành trong đợt mới nhất.
- Đối với Doanh nghiệp, ngữ cảnh quyền sở hữu tài nguyên doanh nghiệp đã được xác thực hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã người dùng và vai trò phiên | Số nguyên dương / Chuỗi | Có | Phiên đăng nhập hiện hành | Thuộc một trong các vai trò hợp lệ của hệ thống | Định danh phạm vi thống kê và màn hình đích |
| Tham số hành động AJAX (nếu có) | Chuỗi ký tự | Không | Tham số truy vấn GET tại bảng điều khiển quản trị/thư ký hoặc điểm cuối API làm mới | Giá trị `log_reminders`, `warn_student` hoặc yêu cầu GET lấy số liệu JSON | Kích hoạt ghi nhật ký nhắc nhở hoặc thăm dò dữ liệu nền |
| Mã sinh viên mục tiêu (`student_id`) | Số nguyên | Không | Tham số truy vấn GET khi cảnh báo tại bảng điều khiển thư ký | Ép kiểu số nguyên (lưu ý: hiện không có CSRF) | Ghi nhận nhật ký cảnh báo sinh viên cụ thể |

**g. Quy trình nghiệp vụ**
1. Ngay khi người dùng mở trang bảng điều khiển theo vai trò, máy chủ xác thực quyền truy cập và thực hiện các truy vấn tổng hợp trực tiếp trên cơ sở dữ liệu để lấy chỉ số thời gian thực.
2. Tại cổng Sinh viên, máy chủ phân loại hồ sơ vào một trong năm trạng thái học vụ (chưa đăng ký; chờ xét duyệt/phân công; đang thực tập doanh nghiệp hoặc đang thực hiện khóa luận; đã hoàn thành chờ chấm; đã chốt điểm chính thức). Khi ở trạng thái đang thực tập, hệ thống tạo chuỗi xác nhận định danh thực tập kèm mã QR ngoại tuyến ngay trên máy chủ dưới dạng ảnh nhúng. Khi hiển thị điểm, hệ thống chỉ mở dữ liệu điểm khi cả trạng thái chấm điểm và trạng thái hồ sơ đều đã hoàn tất chính thức.
3. Tại cổng Giảng viên, sau khi nạp trang lần đầu, mô-đun trình duyệt khởi chạy chu kỳ 45 giây gọi điểm cuối API lấy lại số liệu thống kê, danh sách đăng ký chờ duyệt, đề cương mới và hoạt động gần đây để cập nhật trực tiếp lên DOM (Document Object Model) mà không cần tải lại trang.
4. Tại cổng Quản trị/Thư ký, người điều hành có thể bấm thao tác nhắc nhở hàng loạt trên danh sách chậm tiến độ; hiện thao tác này gửi một yêu cầu nền để ghi nhận vào nhật ký kiểm toán hệ thống.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng | Truy cập trang chủ cổng thông tin theo vai trò sau đăng nhập | Máy chủ xác thực quyền vai trò và định tuyến vào bảng điều khiển tương ứng |
| 2 | Hệ thống | Truy vấn số liệu tổng hợp, danh sách cần xử lý, lịch sử gần đây và (nếu là Sinh viên thực tập) sinh mã QR ngoại tuyến | Kết xuất giao diện thẻ thống kê, thanh tiến độ và bảng tác vụ tương ứng |
| 3 | Máy khách trình duyệt (cổng Giảng viên) | Chờ đủ chu kỳ 45 giây khi tab trình duyệt đang hiển thị | Gửi yêu cầu GET tới API dữ liệu bảng điều khiển với bộ nhớ đệm tắt |
| 4 | Hệ thống | Kiểm tra trạng thái đăng nhập và truy vấn lại các khối dữ liệu theo vai trò giảng viên | Trả về JSON gồm thống kê, danh sách chờ duyệt, đề cương mới và hoạt động gần đây |
| 5 | Máy khách trình duyệt | Nhận phản hồi JSON và cập nhật lại nội dung các khối thống kê | Cập nhật đồng hồ đếm và danh sách trên trang hiện tại không cần tải lại toàn bộ trang |

**i. Luồng thay thế**
- **Tạm dừng làm mới khi ẩn tab trình duyệt**: Nếu Giảng viên chuyển sang cửa sổ hoặc tab khác, bộ tự làm mới bỏ qua chu kỳ thăm dò khi tài liệu trình duyệt ở trạng thái ẩn, tránh lãng phí tài nguyên máy chủ.
- **Hiển thị bảng điều khiển theo 5 pha cho Sinh viên**: Tùy tình trạng bản ghi đăng ký mới nhất và hồ sơ thực tập doanh nghiệp, giao diện chuyển đổi hoàn toàn cấu trúc thẻ từ hướng dẫn bước đầu, theo dõi thực tập kèm mã QR, theo dõi mốc khóa luận cho đến hiển thị bảng tổng kết điểm sau khi chốt chính thức.

**j. Luồng ngoại lệ**
- **Lạm dụng hoặc thiếu số liệu động dẫn tới hiển thị tĩnh cứng** *(tình trạng thực tế trong mã nguồn)*:
  - Bảng điều khiển Quản trị hiển thị chuỗi tăng trưởng cố định `"+12% vs kỳ trước"` và thanh tiến độ đợt cố định `60%` không dựa trên tính toán dữ liệu thật.
  - Bảng điều khiển Giảng viên gắn cứng mẫu số hạn mức hướng dẫn là `/ 15` thay vì đọc hạn mức cấu hình của từng giảng viên trong cơ sở dữ liệu; nút nhắc nhở một chạm thực chất chỉ bật thông báo ảo phía trình duyệt mà không gọi máy chủ gửi thông báo hay email.
  - Bảng điều khiển Sinh viên: chèn 4 mốc thời gian mẫu giả lập nếu đợt chưa có bản ghi mốc tiến độ; vẽ biểu đồ mức độ liêm chính với giá trị cố định `[100]` và nhãn chờ xử lý; tính số tuần thực tập bằng phép trừ lịch tuần hiện tại của năm trừ 1 thay vì tính từ ngày bắt đầu thực tập; hiển thị cố định tiến độ đồng hướng dẫn `80%` và `60%`; tự điền nhận xét mặc định cho hội đồng nếu trường nhận xét rỗng.
  - Bộ đếm số liệu chạy hiệu ứng phía trình duyệt ở bảng điều khiển Sinh viên làm sai lệch dữ liệu rỗng khi vẫn giữ thuộc tính đích là `0` trên phần tử điểm hướng dẫn và điểm phản biện lúc điểm còn null, khiến chữ thông báo chưa có dữ liệu bị ghi đè thành `0.0` ngay sau khi nạp trang.
  - Bảng điều khiển Doanh nghiệp hiển thị thông điệp tiếp thị cố định `"chính xác hơn 40%"` cho khối gợi ý trí tuệ nhân tạo và thiếu kiểm tra giá trị null trước khi định dạng điểm tin cậy.
- **Lệch phạm vi và thiếu bảo vệ CSRF ở điểm cuối phụ**: Điểm cuối API dữ liệu bảng điều khiển chỉ hỗ trợ luồng làm mới cho giảng viên, quản trị viên và thư ký (nhưng thực tế quản trị và thư ký không nạp script tự làm mới), đồng thời không hỗ trợ sinh viên, doanh nghiệp hoặc trưởng khoa; hai hành động nhắc nhở ở bảng điều khiển quản trị/thư ký chạy qua phương thức GET không kèm CSRF và chỉ ghi nhật ký kiểm toán mà không gửi bất kỳ thư điện tử hay thông báo nào.
- **Lỗi hiển thị khi cắt chuỗi đa byte**: Bảng điều khiển Giảng viên và Doanh nghiệp sử dụng hàm cắt chuỗi theo byte đơn cho nội dung tiếng Việt có dấu, có thể làm vỡ ký tự cuối chuỗi.

**k. Quy tắc nghiệp vụ**
- `BR-G18-01`: Điểm số và kết quả đánh giá trên bảng điều khiển Sinh viên chỉ được phép truy xuất và hiển thị khi trạng thái chấm điểm đã được chốt chính thức (`finalized`) và hồ sơ ở trạng thái hoàn tất (`completed`), tuyệt đối không tự suy diễn hay tính tạm từ điểm thành phần chưa chốt.
- `BR-G18-02`: Mã QR xác nhận danh tính thực tập tại doanh nghiệp phải được sinh cục bộ hoàn toàn ngoại tuyến trên máy chủ cùng tham chiếu xác minh chuẩn hóa, không gửi dữ liệu sinh viên ra dịch vụ sinh QR bên thứ ba.
- `BR-G18-03`: Cảnh báo trễ báo cáo tuần tại bảng điều khiển Giảng viên tính theo điều kiện sinh viên đang thực hiện/thực tập chưa có báo cáo mới trong vòng 7 ngày gần nhất.
- `BR-G18-04`: Tiện ích tự động gợi ý ứng viên trên bảng điều khiển Doanh nghiệp mang tính hỗ trợ tham khảo (advisory), không thay thế quyết định tiếp nhận chính thức.

**l. Dữ liệu đầu ra**
- Giao diện HTML bảng điều khiển theo vai trò kèm thẻ thống kê KPI nhanh, danh sách đối tượng cần xử lý, biểu đồ hoặc đường tiến độ, và ảnh mã QR mã hóa Base64 ngoại tuyến (đối với Sinh viên thực tập).
- Gói JSON cập nhật định kỳ chứa thống kê đếm, danh sách đăng ký chờ, đề cương mới và nhật ký hoạt động gần đây cho máy khách Giảng viên.

**m. Điều kiện sau**
- **Thành công**: Người dùng nắm bắt đúng trạng thái công việc hoặc học vụ hiện tại trên bảng điều khiển; bộ tự làm mới cập nhật dữ liệu định kỳ không lỗi ở cổng Giảng viên.
- **Thất bại**: Nếu điểm cuối API bị mất phiên đăng nhập, trả mã 401; nếu lỗi dữ liệu null ở điểm chưa chốt trên cổng Sinh viên, hiệu ứng bộ đếm phía trình duyệt làm hiển thị sai lệch thành `0.0` dù truy vấn phía máy chủ đã tuân thủ quy tắc ẩn điểm chưa chốt.

**n. Dữ liệu liên quan**
- Bảng `users`, `registrations`, `topics`, `enterprise_internships`, `weekly_reports`, `enterprise_weekly_reports`, `thesis_milestones`, `grades`, `audit_logs`, `enterprises`, `registration_rounds`.
- Bảng `background_jobs` tồn tại trong lược đồ cơ sở dữ liệu (với khóa ngoại `triggered_by` tham chiếu `users.id`) nhưng không có bất kỳ tiến trình vận hành hay bảng điều khiển nào đọc hoặc ghi vào bảng này trong toàn bộ mã nguồn ứng dụng.

**o. Mối liên hệ với các chức năng khác**
- Tập hợp chỉ số đầu vào từ hầu hết các phân hệ cốt lõi: đăng ký đề tài (Nhóm 3–4), nộp đề cương và báo cáo tuần (Nhóm 5–6), quản lý thực tập (Nhóm 7), hội đồng và chấm điểm (Nhóm 8–10).
- Tích hợp liên kết sang chức năng phân tích KPI chi tiết (`FN-G18-02`) và trung tâm xuất báo cáo (`FN-G18-03`).

**p. Kỹ thuật triển khai**
- Tầng hiển thị sử dụng truy vấn tổng hợp SQL kết hợp dựng giao diện thẻ thống kê theo kiến trúc lưới Bento và giao thức bất đồng bộ JSON định kỳ bằng Fetch API có kiểm tra trạng thái ẩn hiện của cửa sổ trình duyệt.
- Tạo mã QR ngoại tuyến qua thư viện sinh ảnh ma trận QR nội bộ xuất chuỗi dữ liệu Base64 nhúng trực tiếp vào thẻ hình ảnh HTML.

**q. Ý nghĩa thực tiễn**
Đây là điểm chạm đầu tiên hằng ngày của mọi vai trò trong hệ thống. Việc khắc phục thành công mã QR ngoại tuyến và cơ chế khóa ẩn điểm chưa chốt đã giải quyết những rủi ro lớn về quyền riêng tư và tính chuẩn xác quy chế học vụ. Tuy nhiên, việc dọn dẹp nốt các số liệu tĩnh còn sót lại và sửa lỗi hiệu ứng bộ đếm biến null thành `0.0` là rất cần thiết để giữ trọn tính trung thực khoa học của giao diện báo cáo.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Bảng điều khiển cho tất cả các vai trò đã hoạt động, kết nối dữ liệu thực tế từ cơ sở dữ liệu và áp dụng hai cải tiến quan trọng là mã QR điểm danh ngoại tuyến cùng khóa bảo vệ chỉ hiển thị điểm khi đã chốt chính thức. Tuy vậy, chức năng còn nhiều hạn chế tồn đọng: (1) một số chỉ số trang trí vẫn được gán cứng thay vì tính từ dữ liệu thật (`+12%`, tiến độ đợt `60%`, hạn mức giảng viên `/ 15`, mốc khóa luận giả lập khi rỗng, biểu đồ liêm chính `[100]`, tiến độ đồng hướng dẫn `80%/60%`, tuần thực tập tính bằng tuần lịch trừ 1, tỷ lệ chính xác AI `40%`); (2) hiệu ứng số chạy trên trình duyệt biến trạng thái chưa có điểm thành `0.0` ở điểm hướng dẫn và điểm phản biện của Sinh viên; (3) nút nhắc nhở ở cổng Giảng viên chỉ là thông báo giả lập phía trình duyệt, còn nút nhắc nhở ở Quản trị/Thư ký gọi qua GET không CSRF và chỉ ghi nhật ký mà không gửi nhắc nhở thực; (4) tính năng tự làm mới nền chỉ hoạt động ở cổng Giảng viên, bỏ ngỏ các nhánh quản trị đã viết ở máy chủ và không hỗ trợ Sinh viên, Doanh nghiệp hay Trưởng khoa; (5) còn tình trạng cắt chuỗi tiếng Việt theo byte đơn, thiếu kiểm tra null ở một số trường điểm/GPA và nhúng sai chân trang quản trị vào giao diện Sinh viên; và (6) bảng tác vụ nền trong lược đồ CSDL chưa hề được sử dụng.

**s. Bằng chứng mã nguồn**
- Bảng điều khiển Quản trị và Thư ký:
  - `src/admin/dashboard.php` (dòng 1–374: `checkRoles(['secretary', 'it_admin', 'admin', 'dean'])`; chuỗi tĩnh `"+12% vs kỳ trước"` tại dòng 118; thanh tiến độ cố định `width: 60%` tại dòng 101; nhánh GET `log_reminders` không kiểm tra CSRF tại dòng 9–17 và hàm JS `sendReminders()` dòng 339 chỉ gọi `AuditService::log()` không gửi email/thông báo; không nạp `dashboard-refresher.js`).
  - `src/admin/dashboard_sec.php` (dòng 1–250: tương tự với `log_reminders` và `warn_student` qua GET không CSRF chỉ ghi `audit_logs`).
- Bảng điều khiển Giảng viên và luồng tự làm mới:
  - `src/lecturer/dashboard.php` (dòng 1–403), `src/includes/lecturer_dashboard_data.php` (dòng 1–83), `src/api/dashboard_data.php` (dòng 1–81), `src/assets/js/dashboard-refresher.js` (dòng 1–278).
  - Nút giả lập `"1-Click Reminder"` dùng `Toast.fire()` tại `src/lecturer/dashboard.php:224`; gán cứng `/ 15 Giới hạn` tại `src/lecturer/dashboard.php:248` và `src/assets/js/dashboard-refresher.js:75`; cắt chuỗi `substr()` tại dòng 341, 384; `src/api/dashboard_data.php:7` dùng `isLoggedIn()` thay vì `checkLogin()`, lọc `is_deleted = 0` và bỏ qua `student`/`enterprise`/`dean`.
- Bảng điều khiển Sinh viên và mã QR ngoại tuyến:
  - `src/student/dashboard.php` (dòng 1–1105) và `src/includes/SimpleQR.php` (dòng 1–11 gọi `LocalQRGenerator::generateBase64()`).
  - Khóa chốt điểm `r.grading_status = 'finalized' AND r.status = 'completed'` tại dòng 26–30; QR ngoại tuyến tại dòng 618–636 (`SimpleQR::getBase64()`, `DocumentVerificationReference::safeOrigin()`); 4 mốc giả lập tại dòng 93–100; biểu đồ `"Radar Liêm chính"` tĩnh `[100]` tại dòng 104, 980–987, 1048–1073; tuần `date('W') - 1` tại dòng 660; tiến độ Co-Mentoring tĩnh `80%`/`60%` tại dòng 999–1015; nhận xét hội đồng giả lập tại dòng 894; lỗi JS `.js-counter` ghi đè thành `0.0` tại dòng 842, 858, 1078–1101; `gpa`/`conduct_points` thiếu kiểm tra null tại dòng 946, 950; nhúng `../includes/footer.php` vào cuối thân trang.
- Bảng điều khiển Doanh nghiệp: `src/enterprise/dashboard.php` (dòng 1–313: `EnterpriseResourceAuthorization::context()`, `SqlEnterpriseAuthority::dashboard()`, `AITalentHunterService`; lỗi `number_format($trust_score, 1)` thiếu null guard tại dòng 68; `substr()` tại dòng 260; thông điệp tĩnh `"chính xác hơn 40%"` tại dòng 300).
- Kiểm thử liên quan: `src/tests/test_http_smoke.php`, `src/tests/test_aux_local_runtime.php`, `src/tests/test_enterprise_authorization_integrity.php`, `src/tests/test_p1_xss_output.php`, `src/tests/test_document_qr.php`, `src/tests/test_ddss_ui.php`.

---

### 8.2. Phân tích chỉ số học vụ KPI và tỷ lệ hoàn thành

**a. Mã chức năng**
- `FN-G18-02`: Phân tích chỉ số học vụ KPI và tỷ lệ hoàn thành

**b. Mô tả chức năng**
Chức năng cung cấp bảng điều khiển phân tích chuyên sâu dành cho cấp quản lý học vụ (Thư ký khoa, Quản trị viên, Trưởng khoa), trực quan hóa bằng biểu đồ phân bố loại hình đăng ký (khóa luận tốt nghiệp so với thực tập doanh nghiệp), phân phối xếp loại điểm, xếp hạng doanh nghiệp tiếp nhận theo điểm tin cậy, thời gian xử lý cam kết dịch vụ SLA (Service Level Agreement) cấp giấy giới thiệu, tỷ lệ duyệt đề tài, thống kê theo lớp hành chính và hỗ trợ in ấn báo cáo trực tiếp.

**c. Mục đích**
- Hỗ trợ Trưởng khoa và bộ phận đào tạo đánh giá bức tranh chất lượng đào tạo, hiệu suất tiếp nhận của mạng lưới doanh nghiệp đối tác và tốc độ xử lý hành chính của bộ phận văn phòng khoa.
- Chuẩn bị số liệu trực quan phục vụ họp giao ban khoa và tổng kết cuối học kỳ.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Trưởng khoa, Thư ký khoa, Quản trị viên.
  - Xem bảng biểu, đồ thị phân tích, thống kê doanh nghiệp, thống kê theo lớp và thực hiện in báo cáo.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò thuộc tập hợp Thư ký khoa, Quản trị viên hoặc Trưởng khoa.
- Cơ sở dữ liệu có dữ liệu phát sinh từ các bảng đăng ký, đề tài, doanh nghiệp, điểm số và giấy giới thiệu.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Dữ liệu bảng `registrations` và `grades` | Bản ghi SQL | Có | Hệ quản trị CSDL | Tập hợp theo loại hình, lớp và khoảng điểm | Tính tỷ lệ phân bố khóa luận/thực tập và phổ điểm |
| Dữ liệu bảng `enterprises` và `enterprise_internships` | Bản ghi SQL | Có | Hệ quản trị CSDL | Sắp xếp theo điểm tin cậy doanh nghiệp | Tổng hợp xếp hạng doanh nghiệp tiếp nhận |
| Dữ liệu bảng `introduction_letters` | Bản ghi SQL | Có | Hệ quản trị CSDL | Có mốc thời gian tạo và thời gian phát hành | Tính thời gian xử lý trung bình (SLA theo giờ) |
| Dữ liệu bảng `topics` và `users` | Bản ghi SQL | Có | Hệ quản trị CSDL | Phân nhóm theo trạng thái duyệt và lớp sinh viên | Tính tỷ lệ duyệt đề tài và tỷ lệ tham gia theo lớp |

**g. Quy trình nghiệp vụ**
1. Cán bộ quản lý truy cập trang phân tích thống kê học vụ; máy chủ xác thực quyền truy cập theo vai trò.
2. Máy chủ thực hiện bảy nhóm truy vấn tổng hợp trên các bảng dữ liệu: cơ cấu loại hình, phân phối phổ điểm, xếp hạng doanh nghiệp, thời gian SLA cấp giấy giới thiệu, tình trạng duyệt đề tài, tổng số sinh viên toàn hệ thống và bảng tổng hợp tiến độ theo từng lớp sinh viên.
3. Máy chủ kết xuất các thẻ chỉ số tóm tắt, nhúng chuỗi dữ liệu biểu đồ vào mã kịch bản phía trình duyệt để dựng biểu đồ cột và biểu đồ hình tròn, kèm bảng chi tiết doanh nghiệp và bảng thống kê từng lớp có tính phần trăm hoàn thành trên tổng sinh viên.
4. Người dùng có thể nhấn chức năng in để chuyển trang sang định dạng in ấn qua CSS (Cascading Style Sheets) chuyên dụng cho trang A4/báo cáo.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Trưởng khoa / Quản trị viên / Thư ký | Mở trang phân tích KPI học vụ | Hệ thống kiểm tra vai trò hợp lệ trước khi chạy truy vấn |
| 2 | Hệ thống | Thực thi các câu lệnh SQL tổng hợp tỷ lệ đăng ký, phổ điểm, SLA giấy giới thiệu, doanh nghiệp và thống kê theo lớp | Tập hợp mảng kết quả thống kê trên bộ nhớ máy chủ |
| 3 | Hệ thống | Truyền số liệu vào mẫu giao diện HTML và mã cấu hình thư viện biểu đồ phía trình duyệt | Hiển thị 4 thẻ chỉ số chính, 2 biểu đồ trực quan, bảng xếp hạng doanh nghiệp và bảng thống kê theo lớp |
| 4 | Người dùng (tùy chọn) | Nhấn nút in báo cáo | Trình duyệt mở hộp thoại in áp dụng định dạng ẩn thanh điều hướng |

**i. Luồng thay thế**
- Không có bộ lọc chọn đợt, học kỳ hay xuất tệp trực tiếp từ trang phân tích; mọi số liệu đều tổng hợp trên toàn bộ dữ liệu hiện có trong cơ sở dữ liệu (trừ nhãn học kỳ hiển thị tĩnh).

**j. Luồng ngoại lệ**
- **Số liệu tĩnh đánh lừa kết quả học thuật** *(lỗi nghiêm trọng ghi nhận trong mã nguồn)*: Thẻ `"Điểm TB Hệ thống"` hiển thị cứng giá trị `"7.82"` kèm bốn biểu tượng ngôi sao tĩnh thay vì tính trung bình cộng từ bảng điểm thực tế; đồng thời tiêu đề thời gian hiển thị cứng nhãn `"Học kỳ 2 - 2026"` bất kể đợt thực tế đang vận hành.
- **Thống kê điểm chưa chốt chính thức**: Truy vấn phân phối phổ điểm tính trên mọi bản ghi bảng điểm có giá trị điểm cuối khác rỗng mà không lọc điều kiện trạng thái chấm điểm đã chốt (`finalized`), dẫn tới nguy cơ thống kê lẫn điểm tạm thời.
- **Lỗi chia cho 0 khi cơ sở dữ liệu chưa có sinh viên**: Phép tính tỷ lệ phần trăm từng lớp chia trực tiếp cho tổng số sinh viên mà không kiểm tra mẫu số khác 0, sẽ gây lỗi chia cho 0 trên hệ thống mới chưa gieo dữ liệu sinh viên.
- **Rủi ro null và chèn mã vào cấu hình biểu đồ**: Giá trị điểm tin cậy của doanh nghiệp khi rỗng vẫn truyền thẳng vào hàm định dạng số, và nhãn biểu đồ được nối chuỗi trực tiếp vào mã JavaScript thay vì mã hóa JSON chuẩn mực.

**k. Quy tắc nghiệp vụ**
- `BR-G18-05`: Thống kê thời gian xử lý dịch vụ (SLA) cấp giấy giới thiệu được tính bằng độ chênh lệch theo giờ giữa thời điểm tạo yêu cầu và thời điểm phát hành giấy đối với các giấy đã phát hành.
- `BR-G18-06`: Chỉ ba vai trò Thư ký khoa, Quản trị viên và Trưởng khoa được phép truy cập trang phân tích thống kê cấp khoa.
- *Khoảng trống quy tắc*: Thiếu quy tắc lọc theo đợt đăng ký (`registration_rounds`) và thiếu quy tắc lọc `finalized` khi thống kê phổ điểm.

**l. Dữ liệu đầu ra**
- Trang web phân tích tổng hợp gồm thẻ chỉ số, biểu đồ phân phối điểm và cơ cấu đề tài/thực tập, bảng top doanh nghiệp, bảng tổng hợp theo lớp kèm chế độ xem trước khi in.

**m. Điều kiện sau**
- **Thành công**: Cán bộ quản lý quan sát được các biểu đồ và bảng số liệu tổng hợp (với lưu ý thẻ điểm trung bình `7.82` và nhãn học kỳ là tĩnh).
- **Thất bại**: Nếu hệ thống có 0 sinh viên, trang gặp lỗi chia cho 0 khi kết xuất phần trăm theo lớp.

**n. Dữ liệu liên quan**
- Bảng `registrations`, `grades`, `enterprises`, `enterprise_internships`, `introduction_letters`, `topics`, `users`.

**o. Mối liên hệ với các chức năng khác**
- Nhận dữ liệu nguồn từ quá trình vận hành hồ sơ thực tập (Nhóm 7), quản lý đề tài (Nhóm 3) và chấm điểm (Nhóm 9–10).
- Bổ trợ trực quan cho chức năng xuất báo cáo chi tiết ở `FN-G18-03` và `FN-G18-04`.

**p. Kỹ thuật triển khai**
- Sử dụng các truy vấn gộp SQL trực tiếp trên máy chủ kết hợp thư viện vẽ biểu đồ tương tác phía trình duyệt và truy vấn định dạng trang in chuyên dụng.

**q. Ý nghĩa thực tiễn**
Trang phân tích đặt nền móng cho quản trị học vụ dựa trên dữ liệu, giúp phát hiện nhanh tỷ lệ tham gia theo lớp và hiệu suất SLA hành chính. Tuy nhiên, việc còn để con số điểm trung bình hệ thống tĩnh `7.82` và không lọc trạng thái điểm đã chốt làm giảm tính tin cậy học thuật nếu dùng trực tiếp cho báo cáo lãnh đạo trước khi sửa lỗi.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Giao diện và phần lớn các truy vấn thống kê thực tế (loại hình đăng ký, doanh nghiệp, SLA giấy giới thiệu, tỷ lệ duyệt đề tài, thống kê theo lớp) đã được triển khai và vận hành. Tuy nhiên, chức năng tồn tại các hạn chế nghiêm trọng: (1) giá trị điểm trung bình hệ thống `7.82` và nhãn `"Học kỳ 2 - 2026"` được gán cứng hoàn toàn thay vì truy vấn từ cơ sở dữ liệu; (2) truy vấn phân phối điểm chưa lọc trạng thái điểm đã chốt chính thức; (3) phép chia phần trăm theo lớp thiếu kiểm tra mẫu số khác không nên có nguy cơ sập trang khi chưa có sinh viên; (4) trường điểm tin cậy doanh nghiệp có thể null không được bảo vệ trước khi định dạng số; (5) thiếu bộ lọc chọn đợt đăng ký hoặc xuất số liệu; và (6) chưa có bất kỳ bài kiểm thử hành vi tự động nào kiểm chứng trang này.

**s. Bằng chứng mã nguồn**
- Giao diện và truy vấn phân tích: `src/admin/analytics.php` (dòng 1–273):
  - Phân quyền `checkRoles(['secretary', 'admin', 'dean'])` (dòng 6).
  - Các truy vấn thực: `type_stats`, `grade_dist` (chưa lọc `grading_status = 'finalized'`), `enterprise_stats`, `sla_data` (`TIMESTAMPDIFF(HOUR, created_at, issued_at)`), `topic_approval`, `total_students`, `class_stats`.
  - Dữ liệu tĩnh: `"7.82"` và 4 sao tại dòng 99–105; `"Học kỳ 2 - 2026"` tại dòng 129.
  - Lỗi chia cho 0 tại dòng 201 khi tính tỷ lệ trên `$total_students['count']`; `$es['trust_score']` thiếu kiểm tra null; nhãn biểu đồ nối chuỗi vào JS không dùng `json_encode()`.
- Kiểm thử liên quan: không có bài kiểm thử hành vi riêng (chỉ nằm trong kiểm tra tồn tại tệp chung nếu có).

---

### 8.3. Trung tâm xuất báo cáo bảng biểu Excel, CSV và hồ sơ sinh viên

**a. Mã chức năng**
- `FN-G18-03`: Trung tâm xuất báo cáo bảng biểu Excel, CSV và hồ sơ sinh viên
  - `FN-G18-03.1`: Giao diện trung tâm xuất báo cáo và dịch vụ tạo bảng tính XLSX nhiều trang tính
  - `FN-G18-03.2`: Xuất bảng tính danh sách thực tập doanh nghiệp, danh sách đề tài và bảng điểm tổng hợp cuối kỳ
  - `FN-G18-03.3`: Xuất hồ sơ nhật ký thực tập doanh nghiệp định dạng PDF cho từng sinh viên

**b. Mô tả chức năng**
Chức năng cung cấp màn hình trung tâm chọn xuất báo cáo theo đợt và các điểm xuất chuyên biệt cho cán bộ quản lý đào tạo: (1) xuất tệp bảng tính XLSX có định dạng tiêu đề, tô màu xen kẽ và đóng băng dòng đầu cho danh sách thực tập (kèm đếm số báo cáo tuần trên 12 và cảnh báo quá hạn), danh sách đề tài theo bộ lọc, bảng điểm kết quả khóa luận/thực tập/tổng hợp toàn khoa hoặc kết quả rà soát liêm chính đạo văn; và (2) xuất hồ sơ nhật ký thực tập chi tiết của một sinh viên sang PDF.

**c. Mục đích**
- Cho phép Thư ký khoa và Quản trị viên trích xuất nhanh dữ liệu sạch phục vụ lưu trữ hành chính, báo cáo phòng Đào tạo và đối soát điểm tốt nghiệp.
- Đảm bảo điểm số xuất ra phản ánh trung thực kết quả đã được hội đồng/khoa chốt chính thức.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Thư ký khoa, Quản trị viên, Trưởng khoa (tại trung tâm xuất, kết quả, đề tài); Thư ký khoa, Quản trị viên, Quản trị kỹ thuật (tại xuất hồ sơ sinh viên).
  - Chọn loại báo cáo, áp dụng bộ lọc, tải về tệp bảng tính XLSX hoặc tài liệu PDF.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò quản trị được phân quyền tương ứng từng điểm xuất.
- Đối với xuất hồ sơ sinh viên PDF, phải truyền mã định danh sinh viên hợp lệ có hồ sơ thực tập tương ứng.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Loại báo cáo xuất (`type`) | Chuỗi ký tự | Không | Tham số GET hoặc POST từ biểu mẫu | Ví dụ `integrity` khi xuất kiểm tra đạo văn, hoặc `letters`/`topics`/`councils`/`evaluations` khi gọi xuất hàng loạt | Chọn cấu trúc và tập dữ liệu đầu ra |
| Mã đợt đăng ký (`round_id`) | Số nguyên | Không | Biểu mẫu chọn đợt tại trung tâm xuất | Thuộc danh sách các đợt hiện có trong bảng đợt đăng ký | Phạm vi đợt mong muốn của báo cáo |
| Bộ lọc tìm kiếm (`q`, `type`, `status`, `source`) | Chuỗi ký tự | Không | Tham số truy vấn GET khi xuất danh sách đề tài | Khớp lọc từ khóa, loại đề tài, trạng thái duyệt hoặc nguồn đề tài | Thu hẹp tập đề tài xuất ra bảng tính |
| Mã sinh viên (`id`) | Số nguyên dương | Có (khi xuất hồ sơ PDF) | Tham số truy vấn GET | Tồn tại bản ghi sinh viên và hồ sơ thực tập doanh nghiệp | Định danh sinh viên cần kết xuất nhật ký thực tập PDF |

**g. Quy trình nghiệp vụ**
1. Cán bộ quản lý mở trung tâm xuất báo cáo hoặc đi từ các màn hình quản lý danh sách (đề tài, thực tập, điểm, hồ sơ sinh viên) để kích hoạt tải xuống tệp tương ứng.
2. Khi xuất danh sách thực tập doanh nghiệp, máy chủ truy vấn thông tin thực tập cùng số lượng báo cáo tuần đã nộp (trên định mức 12 tuần) và đánh nhãn cảnh báo quá hạn (> 7 ngày là mức cảnh báo, > 10 ngày là mức nghiêm trọng).
3. Khi xuất kết quả điểm học vụ, máy chủ tách thành ba trang tính riêng biệt (Kết quả Khóa luận, Kết quả Thực tập, Tổng hợp Toàn khoa), kiểm tra nghiêm ngặt điều kiện trạng thái chấm điểm đã chốt chính thức (`finalized`) và điểm cuối khác rỗng trước khi hiển thị điểm chữ/điểm số; những trường hợp chưa chốt sẽ hiển thị nhãn chờ xử lý thay vì tự tính trung bình từ điểm thành phần.
4. Nếu xuất ở chế độ liêm chính (`integrity`), máy chủ xuất thông số phần trăm tương đồng và trạng thái kiểm tra của từng đề cương.
5. Khi xuất hồ sơ sinh viên PDF, máy chủ nạp thông tin sinh viên, doanh nghiệp, điểm đánh giá doanh nghiệp và danh sách báo cáo tuần rồi kết xuất thành tệp PDF tải về trực tiếp.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Thư ký / Quản trị viên | Truy cập trung tâm xuất báo cáo hoặc nhấn nút xuất trên màn hình danh sách | Hệ thống kiểm tra phân quyền vai trò và chuẩn bị dữ liệu bộ lọc hoặc danh sách đợt |
| 2 | Người dùng | Chọn loại báo cáo hoặc bộ lọc và nhấn nút tải xuất | Gửi yêu cầu GET hoặc POST tới điểm cuối xử lý xuất tương ứng |
| 3 | Hệ thống | Truy vấn cơ sở dữ liệu theo tiêu chí báo cáo và quy tắc chốt điểm | Nạp dữ liệu vào dịch vụ tạo bảng tính nhiều trang tính hoặc trình kết xuất PDF |
| 4 | Hệ thống | Định dạng tiêu đề, cột, căn lề bảng tính hoặc bố cục HTML sang PDF và thiết lập HTTP header tải tệp | Trình duyệt tải xuống tệp `.xlsx` hoặc `.pdf` hoàn chỉnh |

**i. Luồng thay thế**
- **Xuất báo cáo kiểm tra liêm chính học thuật**: Khi truyền tham số chế độ liêm chính vào điểm xuất kết quả, hệ thống thay đổi bộ truy vấn để trích xuất tỷ lệ trùng lặp đề cương và chi tiết rà soát đạo văn.
- **Chặn xuất danh sách hội đồng BM 2.1 tại giao diện trung tâm**: Thẻ xuất biểu mẫu hội đồng BM 2.1 bị vô hiệu hóa có chủ đích và hiển thị thông báo giải thích chưa đủ trường dữ liệu căn cứ phê duyệt theo mẫu quy chế nguồn.

**j. Luồng ngoại lệ**
- **Thiếu khử công thức bảng tính và giới hạn cột trong dịch vụ Excel** *(lỗi thực tế trong mã nguồn)*: Dịch vụ bảng tính ghi trực tiếp chuỗi do người dùng nhập (như tên đề tài, tên sinh viên, nhận xét) vào ô Excel mà không trung hòa các ký tự đầu dòng nguy hiểm (`=`, `+`, `-`, `@`, tab), tiềm ẩn rủi ro chèn công thức Excel (CSV/Formula Injection); ngoài ra hàm cắt tiêu đề trang tính giới hạn 31 ký tự bằng hàm đơn byte gây lỗi tiếng Việt và cách chuyển chỉ số cột sang chữ cái dùng bảng mã ASCII đơn chữ nên sẽ hỏng nếu số cột vượt quá 26 (cột Z).
- **Thiếu kiểm tra bảo vệ CSRF và một số điểm thoát HTML phụ**: Các biểu mẫu POST trên trang trung tâm xuất báo cáo tới điểm cuối xuất hàng loạt vẫn chưa nhúng mã CSRF (`CSRF-23`); điểm xuất hồ sơ sinh viên PDF đã sửa đọc đúng cột báo cáo tuần `report_paper` và `report_product` kèm thoát HTML và bỏ dòng tự nhận chứng thực TSA, song vẫn đưa trực tiếp mã sinh viên, tên lớp và tên người hướng dẫn doanh nghiệp vào HTML trước khi dựng PDF và khởi tạo bộ dựng PDF mà chưa tắt cờ tải tài nguyên mạng từ xa; trang xuất điểm vẫn ép `0` khi điểm tích lũy GPA bị null.

**k. Quy tắc nghiệp vụ**
- `BR-G18-07`: Điểm cuối cùng trên tệp xuất kết quả chỉ được điền khi hồ sơ thỏa mãn đồng thời trạng thái chấm điểm đã chốt (`finalized`) và giá trị điểm cuối đã có trong cơ sở dữ liệu; tuyệt đối không tự tính trung bình từ điểm thành phần khi chưa chốt.
- `BR-G18-08`: Đánh giá mức độ tuân thủ nộp nhật ký thực tập tính theo số ngày kể từ lần nộp gần nhất: từ 8 đến 10 ngày xếp mức cảnh báo (`WARNING`), trên 10 ngày xếp mức nghiêm trọng (`CRITICAL`).
- `BR-G18-09`: Mẫu danh sách hội đồng BM 2.1 chưa cho phép xuất chính thức nếu thiếu đủ trường dữ liệu và căn cứ phê duyệt theo quy chế nguồn.

**l. Dữ liệu đầu ra**
- Tệp bảng tính `.xlsx` một hoặc nhiều trang tính (Kết quả Khóa luận, Kết quả Thực tập, Tổng hợp Toàn khoa; Danh sách Thực tập; Danh sách Đề tài; Kiểm tra Liêm chính).
- Tệp hồ sơ `.pdf` nhật ký thực tập doanh nghiệp cá nhân của sinh viên.

**m. Điều kiện sau**
- **Thành công**: Tệp `.xlsx` hoặc `.pdf` được sinh và tải về trình duyệt thành công với đầy đủ nội dung báo cáo học thuật/tiến độ sản phẩm tuần; kết quả điểm chưa chốt được bảo vệ không lộ số tạm.
- **Hạn chế nếu gặp dữ liệu biên**: Nếu tên đề tài dài hơn 31 ký tự có dấu được đặt làm tên trang tính Excel, ký tự cuối có thể bị lỗi; nếu chuỗi văn bản xuất bảng tính bắt đầu bằng `=`, `+`, `-`, `@`, tệp Excel không trung hòa ký tự công thức.

**n. Dữ liệu liên quan**
- Bảng `registration_rounds`, `registrations`, `users`, `topics`, `grades`, `enterprises`, `enterprise_internships`, `enterprise_weekly_reports` (lưu `report_paper`, `report_product`, không có cột `content`), `enterprise_evaluations`.

**o. Mối liên hệ với các chức năng khác**
- Kết nối trực tiếp với chức năng xuất biểu mẫu quy chế và đóng gói hàng loạt (`FN-G18-04`) thông qua trang trung tâm xuất báo cáo.
- Lấy dữ liệu nguồn từ phân hệ chấm điểm và khóa sổ điểm (Nhóm 9–10), quản lý thực tập (Nhóm 7) và rà soát liêm chính đề cương (Nhóm 5).

**p. Kỹ thuật triển khai**
- Tầng tạo bảng tính sử dụng thư viện xử lý bảng tính XLSX chuyên dụng đóng gói trong một lớp dịch vụ dùng chung hỗ trợ đa trang tính, kẻ viền, định dạng xen kẽ theo dòng và cố định tiêu đề cột.
- Tầng xuất hồ sơ cá nhân sử dụng thư viện dựng PDF từ HTML trên máy chủ kết hợp tải tệp trực tiếp qua luồng đầu ra HTTP.

**q. Ý nghĩa thực tiễn**
Chức năng giúp văn phòng khoa tự động hóa phần lớn công tác trích xuất danh sách và bảng điểm tổng hợp định kỳ, giảm sai sót nhập liệu thủ công và tuân thủ tốt quy tắc không công bố điểm chưa chốt. Sau khi đã sửa lỗi đọc cột nhật ký PDF, việc bổ sung cơ chế khử công thức Excel và mã CSRF cho trung tâm xuất sẽ giúp chức năng đạt mức độ an toàn vận hành chuẩn chỉnh.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Trung tâm xuất báo cáo, dịch vụ dựng bảng tính đa trang và các điểm xuất danh sách thực tập, đề tài, kết quả điểm (kèm bảo vệ trạng thái chốt điểm chính thức) đã vận hành và có kiểm thử xác nhận cho luồng xuất kết quả, khóa BM 2.1 và chuẩn hóa cột báo cáo nhật ký thực tập. Tuy nhiên, chức năng vẫn còn các hạn chế kỹ thuật: (1) biểu mẫu POST tại trang trung tâm xuất và API xuất hàng loạt vẫn thiếu kiểm tra CSRF; (2) dịch vụ Excel thiếu bước vô hiệu hóa ký tự đầu công thức (`=`, `+`, `-`, `@`), cắt tên trang tính bằng hàm đơn byte và không hỗ trợ vượt quá 26 cột; (3) xuất điểm tổng hợp vẫn hiển thị giá trị mặc định `0` cho GPA khi dữ liệu null; và (4) xuất hồ sơ PDF còn thiếu thoát HTML ở vài trường văn bản phụ (mã sinh viên, tên đồng hướng dẫn) và chưa tắt tùy chọn tải tài nguyên mạng từ xa khi gọi trực tiếp bộ dựng PDF.

**s. Bằng chứng mã nguồn**
- Giao diện trung tâm xuất: `src/admin/export_center.php` (dòng 1–130: `checkRoles(['secretary', 'admin', 'dean'])`, các biểu mẫu POST gửi sang `../api/export_bulk.php` chưa gắn mã CSRF, thẻ BM 2.1 hiển thị thông báo khóa xuất).
- Dịch vụ Excel dùng chung: `src/services/ExcelService.php` (dòng 1–197: phương thức `addSheet()`, `download()`, `save()`, `readFromFile()`, `downloadTemplate()`; lỗi cắt tiêu đề bằng `substr(..., 0, 31)`, lỗi giới hạn `chr(ord('A') + count($headers) - 1)`, chưa khử formula injection).
- Các điểm xuất chuyên biệt:
  - `src/admin/export_internships.php` (dòng 1–78: thống kê báo cáo `/12` và ngưỡng quá hạn >7 ngày, >10 ngày).
  - `src/admin/export_results.php` (dòng 1–205: xuất `integrity` hoặc 3 sheet điểm với kiểm tra `grading_status === 'finalized' && diem_cuoi !== null`; vẫn dùng `(float)($r['gpa_sv'] ?? 0)`).
  - `src/admin/export_topics.php` (dòng 1–92).
  - `src/admin/export_student_profile.php` (dòng 1–156: đã sửa đọc đúng cột `report_paper` và `report_product` trên `enterprise_weekly_reports` kèm `htmlspecialchars()` tại dòng 102–111 và thay dòng chân trang TSA chưa xác thực bằng ghi chú chưa gắn chứng thực TSA tại dòng 128; vẫn còn thiếu `htmlspecialchars()` cho `student_code`/`co_mentor_name` ở dòng 75, 82 và chưa đặt `setIsRemoteEnabled(false)`).
- Kiểm thử liên quan: `src/tests/test_council_document_flow.php` (dòng 68, 86 xác nhận `export_results.php` và thông báo khóa BM 2.1 tại `export_center.php`), `src/tests/test_p0_p1_p2_remediation.php` (`P1-SCHEMA-01` PASS: xác nhận `export_student_profile.php` dùng `report_paper`/`report_product` và không tự nhận chứng thực TSA).

---

### 8.4. Xuất biểu mẫu quy chế BM22, báo cáo tổng hợp đợt và nén hàng loạt ZIP/PDF

**a. Mã chức năng**
- `FN-G18-04`: Xuất biểu mẫu quy chế BM22, báo cáo tổng hợp đợt và nén hàng loạt ZIP/PDF
  - `FN-G18-04.1`: Xuất phiếu nhận xét/đánh giá giảng viên phản biện (BM 2.2) dạng PDF
  - `FN-G18-04.2`: Xuất báo cáo tổng hợp tiến độ theo đợt đăng ký dạng XLSX nhiều trang
  - `FN-G18-04.3`: Tạo tài liệu quy chế riêng lẻ (giấy giới thiệu, phiếu tiếp nhận, biên bản, phiếu đánh giá thực tập) và đóng gói hàng loạt ZIP

**b. Mô tả chức năng**
Chức năng cung cấp các điểm cuối API và dịch vụ sinh tài liệu chính quy để kết xuất từng biểu mẫu hành chính và học vụ của nhà trường (Phiếu phản biện BM 2.2 cho Giảng viên, Giấy giới thiệu thực tập có mã QR xác minh ngoại tuyến, Phiếu tiếp nhận doanh nghiệp có con dấu, Phiếu đánh giá thực tập), xuất bảng tổng hợp theo đợt đăng ký, và đóng gói hàng loạt tài liệu PDF/XLSX vào một tệp nén ZIP duy nhất để Thư ký khoa tải về lưu trữ.

**c. Mục đích**
- Chuẩn hóa định dạng văn bản hành chính và phiếu đánh giá quy chế thống nhất theo mẫu nhà trường.
- Gắn mã QR xác minh tham chiếu công khai vào giấy giới thiệu thực tập để doanh nghiệp hoặc bên liên quan kiểm tra tính xác thực.
- Tiết kiệm công sức khi cần tải trọn bộ hồ sơ của cả một đợt đào tạo dưới dạng tệp nén ZIP.

**d. Tác nhân tham gia**
- **Giảng viên**: Tải biểu mẫu phiếu đánh giá của giảng viên phản biện (`BM 2.2`) cho sinh viên được phân công.
- **Thư ký khoa, Quản trị viên, Trưởng khoa**: Kích hoạt xuất báo cáo tổng hợp đợt đăng ký hoặc xuất đóng gói hàng loạt từ trung tâm xuất báo cáo.
- **Hệ thống**: Dịch vụ sinh tài liệu PDF/XLSX, cầu nối mô-đun đánh giá học vụ, trình sinh mã QR ngoại tuyến và lưu trữ đám mây tùy chọn.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò hợp lệ theo từng loại tài liệu (Giảng viên cho phiếu đánh giá BM 2.2; Thư ký/Quản trị/Trưởng khoa cho xuất hàng loạt và báo cáo đợt).
- Với phiếu đánh giá BM 2.2, dữ liệu đánh giá của giảng viên phản biện tương ứng phải đã được lưu trong phân hệ đánh giá.
- Với đóng gói hàng loạt, hệ thống chạy trên môi trường có phần mở rộng nén ZIP và đủ bộ nhớ kết xuất nhiều tệp PDF.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Loại tài liệu xuất hàng loạt (`type`) | Chuỗi ký tự | Có (khi xuất hàng loạt) | Thân biểu mẫu POST tại trung tâm xuất | Thuộc các giá trị `letters`, `topics`, `councils`, `evaluations` | Quyết định tập tài liệu PDF/XLSX được đóng gói |
| Mã đợt đăng ký (`round_id`) | Số nguyên | Không | Tham số GET (báo cáo đợt) hoặc POST (xuất hàng loạt) | Thuộc bảng `registration_rounds` | Xác định đợt báo cáo (lưu ý: nhánh xuất hàng loạt hiện bỏ qua tham số này) |
| Mã hồ sơ / đăng ký (`id`, `registration_id`) | Số nguyên dương | Có (với xuất lẻ BM 2.2 / giấy giới thiệu) | Tham số GET | Thuộc phạm vi quyền xem/đánh giá của người gọi | Định danh hồ sơ sinh tài liệu quy chế cụ thể |

**g. Quy trình nghiệp vụ**
1. **Luồng xuất phiếu phản biện BM 2.2**: Giảng viên gọi điểm cuối xuất BM 2.2; điểm cuối kiểm tra quyền giảng viên và chuyển tiếp sang bộ kết xuất tài liệu đánh giá thuộc mô-đun Đánh giá để lấy dữ liệu đã lưu của vai trò phản biện và xuất ra PDF.
2. **Luồng xuất báo cáo tổng hợp đợt**: Thư ký/Quản trị truyền mã đợt; máy chủ đọc ngày bắt đầu và ngày kết thúc của đợt, truy vấn danh sách đã đăng ký và danh sách chưa đăng ký để tạo tệp XLSX gồm ba trang tính (Tổng hợp chỉ số, Danh sách đã đăng ký, Danh sách chưa đăng ký).
3. **Luồng xuất hàng loạt ZIP**: Khi nhận yêu cầu POST loại tài liệu cần đóng gói, nếu là danh sách hội đồng (`councils`), hệ thống chủ động từ chối với mã xung đột HTTP 409 vì chưa đủ căn cứ mẫu quy chế; với giấy giới thiệu (`letters`) hoặc đánh giá (`evaluations`), hệ thống lặp qua danh sách bản ghi, gọi dịch vụ sinh từng tệp PDF đưa vào tệp nén ZIP tạm rồi truyền về trình duyệt; với đề tài (`topics`), hệ thống xuất tệp XLSX.
4. **Quy tắc sinh giấy giới thiệu và phiếu tiếp nhận**: Giấy giới thiệu chèn mã QR sinh ngoại tuyến trỏ về tham chiếu xác minh công khai và sử dụng mốc ngày thực tập đã xác thực; phiếu tiếp nhận hỗ trợ nhúng ảnh con dấu doanh nghiệp và tùy chọn tải bản lưu lên kho lưu trữ đám mây.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Giảng viên / Thư ký / Quản trị | Gửi yêu cầu xuất phiếu BM 2.2, báo cáo đợt hoặc nén hàng loạt theo loại | Hệ thống kiểm tra vai trò (và điều chỉnh giới hạn bộ nhớ 512 MB / 300 giây cho luồng nén hàng loạt) |
| 2 | Hệ thống | Nạp dữ liệu hồ sơ từ mô-đun đánh giá hoặc cơ sở dữ liệu theo loại tài liệu | Chuẩn bị mẫu HTML tài liệu PDF hoặc dữ liệu 3 trang tính XLSX |
| 3 | Hệ thống | Kết xuất PDF với chế độ tắt tải tài nguyên mạng ngoài, nhúng mã QR ngoại tuyến (nếu là giấy giới thiệu) hoặc dựng bảng tính | Đóng gói tệp đơn lẻ hoặc thêm lần lượt vào tệp lưu trữ ZIP tạm trong thư mục tạm hệ thống |
| 4 | Hệ thống | Đặt HTTP header tương ứng loại tệp và gửi luồng nhị phân về máy khách | Trình duyệt tải xuống tệp PDF, XLSX hoặc ZIP hoàn chỉnh và dọn tệp tạm (nếu xử lý thành công) |

**i. Luồng thay thế**
- **Từ chối có kiểm soát đối với mẫu chưa đủ chuẩn quy chế**: Khi yêu cầu xuất danh sách hội đồng BM 2.1 hoặc sinh biên bản buổi bảo vệ qua dịch vụ sinh tài liệu, hệ thống chủ động chặn xuất bằng phản hồi HTTP 409 hoặc ném ngoại lệ nghiệp vụ để ngăn phát hành văn bản sai quy chuẩn.

**j. Luồng ngoại lệ**
- **Bỏ qua bộ lọc theo đợt khi xuất hàng loạt và dùng khoảng ngày ở báo cáo đợt** *(lỗi thực tế ghi nhận trong mã nguồn)*: Điểm cuối xuất hàng loạt hoàn toàn không truyền hoặc lọc theo mã đợt dù biểu mẫu trung tâm xuất cho người dùng chọn đợt; các hàm tạo danh sách đề tài và tổng kết thực tập trong dịch vụ sinh tài liệu cũng bỏ qua tham số mã đợt được truyền vào, khiến việc xuất luôn lấy toàn bộ dữ liệu các kỳ cộng dồn; trong khi điểm xuất báo cáo đợt lại lọc danh sách đã đăng ký theo khoảng ngày bắt đầu/kết thúc thay vì lọc trực tiếp theo khóa ngoại `round_id`.
- **Thiếu kiểm tra CSRF và phân quyền thủ công không đồng nhất**: Điểm cuối xuất hàng loạt chạy qua phương thức POST mà không xác thực mã CSRF; điểm cuối xuất báo cáo đợt tự viết kiểm tra mảng vai trò trực tiếp thay vì gọi hàm kiểm tra chuẩn của hệ thống và lọc người dùng theo `deleted_at` thay vì cờ đồng nhất.
- **Chức năng sinh biên bản và danh sách hội đồng chưa hoàn thiện, chữ ký số giả lập trên phiếu đánh giá thực tập** *(lỗi nghiêm trọng ghi nhận trong mã nguồn)*: Hàm tạo biên bản hội đồng và danh sách BM 2.1 trong dịch vụ tài liệu hiện ném ngoại lệ chưa triển khai; hàm tạo phiếu đánh giá thực tập tự băm chuỗi giả lập chữ ký điện tử PKI (Public Key Infrastructure) từ mã thực tập thay vì đọc chữ ký mật mã đã lưu và gán `0` cho các tiêu chí điểm còn thiếu.
- **Lỗi hiệu năng và dọn rác tệp tạm**: Luồng xuất hàng loạt giấy giới thiệu thực hiện truy vấn lặp hai lần cùng tập dữ liệu và không bảo đảm xóa tệp ZIP tạm khi phát sinh ngoại lệ.

**k. Quy tắc nghiệp vụ**
- `BR-G18-10`: Bộ kết xuất PDF phải tắt hoàn toàn tùy chọn tải tài nguyên mạng từ xa, sử dụng phông chữ hỗ trợ Unicode tiếng Việt và bật chế độ tối ưu tập con phông để tránh lỗi hiển thị chữ và lỗ hổng SSRF (Server-Side Request Forgery).
- `BR-G18-11`: Các tài liệu quy chế chưa có mẫu trường dữ liệu đầy đủ hoặc căn cứ pháp lý xác nhận (danh sách hội đồng BM 2.1, biên bản hội đồng) bắt buộc chặn xuất thay vì tự bịa nội dung.
- `BR-G18-12`: Xuất phiếu đánh giá BM 2.2 phải truy xuất dữ liệu đã lưu trong mô-đun Đánh giá học vụ cho vai trò phản biện (Assessor), không sử dụng công thức tự suy diễn bên ngoài.

**l. Dữ liệu đầu ra**
- Tệp PDF đơn lẻ (phiếu BM 2.2, giấy giới thiệu có mã QR, phiếu tiếp nhận, phiếu đánh giá thực tập).
- Tệp XLSX báo cáo tổng hợp đợt 3 trang tính.
- Tệp nén `.zip` chứa hàng loạt giấy giới thiệu hoặc hồ sơ đánh giá.

**m. Điều kiện sau**
- **Thành công**: Người dùng tải được tài liệu đúng mẫu quy chế tương ứng; giấy giới thiệu chứa mã QR trỏ đúng tham chiếu xác minh nội bộ.
- **Thất bại**: Nếu yêu cầu xuất danh sách hội đồng hoặc biên bản bảo vệ, hệ thống từ chối với mã xung đột hoặc ngoại lệ nghiệp vụ chưa hoàn thiện; nếu lỗi giữa chừng khi nén ZIP, tệp tạm có thể còn sót trong thư mục tạm của hệ điều hành.

**n. Dữ liệu liên quan**
- Bảng `registration_rounds`, `registrations`, `users`, `topics`, `enterprises`, `enterprise_internships`, `introduction_letters`, `enterprise_evaluations`, `academic_assessment_records`.

**o. Mối liên hệ với các chức năng khác**
- Kết nối trực tiếp từ giao diện trung tâm xuất (`FN-G18-03`) và cổng Giảng viên/Hội đồng đánh giá (Nhóm 8–10).
- Tích hợp mô-đun sinh mã QR và tham chiếu xác minh từ hạ tầng chứng thực (Nhóm 11) cùng kho lưu trữ đám mây tài liệu (Nhóm 13).

**p. Kỹ thuật triển khai**
- Điểm cuối xuất BM 2.2 đóng vai trò bộ điều phối mỏng (wrapper) ủy quyền cho điểm xuất tài liệu đánh giá thống nhất của mô-đun Đánh giá học vụ.
- Dịch vụ sinh tài liệu dùng bộ dựng PDF cục bộ cấu hình chặt chẽ chống SSRF, kết hợp thư viện nén ZIP hệ thống để đóng gói hàng loạt và thư viện bảng tính cho báo cáo đợt.

**q. Ý nghĩa thực tiễn**
Việc ủy quyền BM 2.2 về mô-đun đánh giá chuẩn, áp dụng mã QR ngoại tuyến và chủ động chặn xuất các biểu mẫu thiếu căn cứ (như BM 2.1, biên bản hội đồng) thể hiện kỷ luật cao về tính chuẩn xác học thuật và an toàn bảo mật tài liệu. Tuy nhiên, lỗi bỏ qua lọc theo đợt ở luồng xuất hàng loạt và việc tự tạo chuỗi băm giả chữ ký trên phiếu đánh giá thực tập cần sớm được hoàn thiện để toàn bộ phân hệ xuất đồng bộ với thực tế quản lý theo từng đợt.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Các luồng xuất phiếu đánh giá BM 2.2, giấy giới thiệu có QR ngoại tuyến, phiếu tiếp nhận và báo cáo tổng hợp đợt XLSX đã hoạt động và có kiểm thử tự động xác nhận cho luồng tài liệu hội đồng và QR. Tuy nhiên, nhiều thành phần trọng yếu của chức năng này vẫn chưa hoàn chỉnh hoặc còn sai sót logic: (1) hàm tạo biên bản bảo vệ và danh sách hội đồng BM 2.1 trong dịch vụ tài liệu hiện chủ động ném ngoại lệ chưa triển khai/thiếu mẫu nguồn, dẫn tới điểm xuất hàng loạt từ chối xử lý nhóm hội đồng; (2) điểm xuất hàng loạt bỏ qua hoàn toàn tham số mã đợt dù người dùng đã chọn trên giao diện, thiếu kiểm tra mã CSRF cho yêu cầu POST, truy vấn lặp đôi và không dọn dẹp tệp ZIP tạm trong khối đảm bảo luôn chạy; (3) điểm xuất báo cáo đợt lọc theo khoảng ngày đăng ký thay vì lọc trực tiếp theo khóa ngoại mã đợt; và (4) hàm xuất phiếu đánh giá thực tập tự tạo chuỗi băm giả lập thay thế chữ ký mật mã thật và ép giá trị `0` cho tiêu chí điểm chưa có.

**s. Bằng chứng mã nguồn**
- Điểm cuối xuất BM 2.2: `src/api/export_bm22.php` (dòng 1–8: `checkRole('lecturer')`, gán `kind=ASSESSOR`, `format=pdf`, ủy quyền `src/lecturer/assessment_document.php` -> `EvaluationBridge::assessmentDocument()` và `AssessmentDocumentRenderer::pdf()`).
- Điểm cuối xuất báo cáo tổng hợp đợt: `src/api/export_round_report.php` (dòng 1–85: tự kiểm tra `$_SESSION['role']`, xuất 3 sheet XLSX, lọc `registration_date BETWEEN start_date AND end_date` thay vì `round_id`, lọc `deleted_at IS NULL`).
- Điểm cuối đóng gói hàng loạt ZIP: `src/api/export_bulk.php` (dòng 1–132: `checkRoles(['secretary', 'admin', 'dean'])`, thiếu CSRF trên POST, trả HTTP `409 SOURCE_TEMPLATE_REQUIRED` khi `type=councils`, bỏ qua `$round_id` cho `topics` và `letters`, truy vấn đôi ở `letters`, không xóa file tạm trong `finally`).
- Dịch vụ sinh tài liệu: `src/services/DocumentGeneratorService.php` (dòng 1–800):
  - `renderPdf()`: bật `isRemoteEnabled = false`, font `DejaVu Sans`, bật `isFontSubsettingEnabled`.
  - `generateIntroductionLetter()`: dùng `LocalQRGenerator::generateBase64()` và `DocumentVerificationReference::letterUrl()`.
  - `generateAcceptanceForm()`: nhúng con dấu doanh nghiệp và hỗ trợ đẩy Drive.
  - `generateCouncilMinutes()`: ném `LogicException('COUNCIL_SESSION_MINUTES_NOT_IMPLEMENTED')`.
  - `generateCouncilListBM21()`: ném `LogicException('SOURCE_TEMPLATE_REQUIRED...')`.
  - `generateTopicList()` và `generateInternshipSummary()`: bỏ qua tham số `$roundId`.
  - `generateInternshipEvaluation()`: tự băm giả lập chữ ký PKI `substr(hash('sha256', $internshipId . 'SMART-THESIS'), 0, 32)` và dùng `?? 0` cho tiêu chí điểm.
  - `generateSupervisorReviewBM22()`: ủy quyền qua `EvaluationBridge::assessmentDocument()`.
- Kiểm thử liên quan: `src/tests/test_council_document_flow.php`, `src/tests/test_document_qr.php`, `src/tests/test_p1_csrf_matrix.php`.

---

## Tổng kết nhóm 18

### Bảng tổng kết trạng thái triển khai

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai |
| :--- | :--- | :---: | :--- |
| `FN-G18-01` | Bảng điều khiển tổng quan theo vai trò và tự làm mới dữ liệu | 4 | Đã triển khai nhưng còn hạn chế |
| `FN-G18-02` | Phân tích chỉ số học vụ KPI và tỷ lệ hoàn thành | 0 | Đã triển khai nhưng còn hạn chế |
| `FN-G18-03` | Trung tâm xuất báo cáo bảng biểu Excel, CSV và hồ sơ sinh viên | 3 | Đã triển khai nhưng còn hạn chế |
| `FN-G18-04` | Xuất biểu mẫu quy chế BM22, báo cáo tổng hợp đợt và nén hàng loạt ZIP/PDF | 3 | Đang triển khai hoặc chưa hoàn chỉnh |
| **Tổng cộng** | **4 chức năng** | **10** | **3 Đã triển khai nhưng còn hạn chế; 1 Đang triển khai hoặc chưa hoàn chỉnh** |

### Danh sách sai lệch thực tế giữa tài liệu, giao diện và mã nguồn/CSDL

1. **Hiệu ứng bộ đếm phía trình duyệt làm sai lệch dữ liệu điểm chưa chốt thành `0.0` (`FN-G18-01`)**: Dù `src/student/dashboard.php` (dòng 26–30) đã sửa đúng logic ẩn điểm trước khi `grading_status = 'finalized' AND status = 'completed'`, các phần tử điểm hướng dẫn và phản biện (dòng 842, 858) vẫn giữ lớp `.js-counter` với `data-target="0"`, khiến kịch bản JavaScript tại dòng 1078–1101 ghi đè chữ `"Chưa có dữ liệu"` thành `"0.0"`.
2. **Các số liệu và nhãn tĩnh vẫn tồn tại trên bảng điều khiển và trang phân tích (`FN-G18-01`, `FN-G18-02`)**: `src/admin/dashboard.php` hiển thị cứng `"+12% vs kỳ trước"` (dòng 118) và thanh tiến độ `60%` (dòng 101); `src/admin/analytics.php` hiển thị cứng `"7.82"` `"Điểm TB Hệ thống"` (dòng 99–105) và `"Học kỳ 2 - 2026"` (dòng 129), đồng thời `grade_dist` không lọc `grading_status = 'finalized'` và dòng 201 có rủi ro `DivisionByZeroError`; `src/lecturer/dashboard.php` và `src/assets/js/dashboard-refresher.js` hiển thị cứng `/ 15 Giới hạn` thay vì đọc `max_students_quota`; `src/student/dashboard.php` giữ 4 mốc giả lập, biểu đồ liêm chính `[100]`, tiến độ Co-Mentoring `80%/60%`, tuần `date('W') - 1` và fallback nhận xét hội đồng; `src/enterprise/dashboard.php` hiển thị `"chính xác hơn 40%"`.
3. **Nút nhắc nhở giả lập và cơ chế tự làm mới chỉ chạy đơn cổng (`FN-G18-01`)**: Nút `"1-Click Reminder"` ở `src/lecturer/dashboard.php` (dòng 224) chỉ bật thông báo Toast phía trình duyệt; nút `log_reminders` / `warn_student` ở `src/admin/dashboard.php` và `src/admin/dashboard_sec.php` gọi GET không CSRF và chỉ ghi `audit_logs` mà không gửi thông báo thật; `src/assets/js/dashboard-refresher.js` chỉ được nạp ở `src/lecturer/dashboard.php` khiến các nhánh admin/secretary trong `src/api/dashboard_data.php` bị bỏ trống.
4. **Lỗi đọc cột nhật ký PDF đã được xử lý, còn hạn chế CSRF và bảo vệ công thức Excel (`FN-G18-03`)**: Đã sửa `src/admin/export_student_profile.php` đọc đúng `report_paper`/`report_product` và bỏ nhãn tự nhận TSA chưa xác thực (kiểm chứng qua `test_p0_p1_p2_remediation.php`); vẫn còn hạn chế thiếu CSRF tại `src/admin/export_center.php` / `src/api/export_bulk.php` và thiếu vô hiệu hóa công thức trên `src/services/ExcelService.php`.
5. **Bỏ qua bộ lọc đợt đăng ký và thiếu bảo vệ CSRF khi xuất hàng loạt (`FN-G18-03`, `FN-G18-04`)**: Các biểu mẫu POST ở `src/admin/export_center.php` và điểm cuối `src/api/export_bulk.php` không kiểm tra CSRF; `src/api/export_bulk.php` cùng `DocumentGeneratorService::generateTopicList()` và `generateInternshipSummary()` bỏ qua hoàn toàn `$round_id`; `src/api/export_round_report.php` lọc theo `registration_date BETWEEN ...` thay vì `round_id`.
6. **Biên bản/danh sách hội đồng chưa hoàn thiện và chữ ký giả lập trên phiếu thực tập (`FN-G18-04`)**: `DocumentGeneratorService::generateCouncilMinutes()` và `generateCouncilListBM21()` ném `LogicException` chưa triển khai/thiếu mẫu nguồn; `DocumentGeneratorService::generateInternshipEvaluation()` tự tạo chuỗi băm giả lập PKI (`sha256` với hậu tố `'SMART-THESIS'`) thay vì dùng chữ ký đã lưu và ép `?? 0` vào tiêu chí điểm.
7. **Bảng `background_jobs` tồn tại trong CSDL nhưng không có tác nhân sử dụng (`FN-G18-01`)**: Lược đồ `database/schema_canon_v3.sql` định nghĩa bảng `background_jobs` với khóa ngoại tới `users.id`, nhưng không có tiến trình báo cáo hay bảng điều khiển nào trong `src/` thực hiện ghi/đọc bảng này.
