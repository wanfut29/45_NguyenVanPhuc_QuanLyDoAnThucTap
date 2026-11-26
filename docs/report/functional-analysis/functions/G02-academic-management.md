# Nhóm 02: Quản lý học vụ

Tài liệu này phân tích đặc tả nghiệp vụ, quy trình, ràng buộc, mô hình dữ liệu và thực trạng triển khai của 6 chức năng thuộc **Nhóm 02: Quản lý học vụ** trên hệ thống **Smart-Thesis**, đối chiếu trực tiếp từ mã nguồn thực tế và lược đồ cơ sở dữ liệu chuẩn hóa phiên bản 3.

---

### 8.1. Thiết lập đợt đăng ký, học kỳ và mốc thời gian

**a. Mã chức năng**
- `FN-G02-01`: Thiết lập đợt đăng ký, học kỳ và mốc thời gian
  - `FN-G02-01.1`: Tạo mới, cập nhật, đóng/mở và xóa an toàn đợt đăng ký học vụ
  - `FN-G02-01.2`: Truy xuất đợt đăng ký hiện hành và thống kê chi tiết theo đợt
  - `FN-G02-01.3`: Phát thông báo mở đợt và hiện trạng quản lý các mốc thời gian tiến độ khóa luận

**b. Mô tả chức năng**
Chức năng cho phép bộ phận quản trị và giáo vụ thiết lập các kỳ đăng ký đồ án/khóa luận tốt nghiệp và thực tập tốt nghiệp theo từng học kỳ và năm học, định nghĩa khoảng thời gian hiệu lực, hướng nghiên cứu, thông tin chỉ tiêu dự kiến, trạng thái đóng/mở đợt và phát thông báo tới giảng viên và sinh viên. Đồng thời, hệ thống quản lý bảng mốc thời gian bốn giai đoạn dành riêng cho sinh viên làm đồ án.

**c. Mục đích**
- Kiểm soát cửa sổ thời gian hợp lệ cho phép sinh viên đăng ký đề tài, giảng viên tạo đề tài theo đợt và chạy phân bổ tự động.
- Bảo toàn lịch sử dữ liệu đăng ký cũ bằng cách chuyển sang trạng thái đóng thay vì xóa vật lý khi đợt đã phát sinh đăng ký.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Quản trị viên CNTT (`it_admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`).
- **Tác nhân phụ**: Sinh viên và Giảng viên (nhận thông báo mở đợt và chịu sự chi phối của cửa sổ thời gian đợt).
- **Trách nhiệm từng bên**:
  - Quản trị viên/Giáo vụ khởi tạo thông tin đợt, điều chỉnh thời hạn, đóng hoặc xóa đợt hết hiệu lực.
  - Hệ thống xác thực dữ liệu học kỳ/năm học, đồng bộ hạn nộp cuối kỳ vào cấu hình chung và bảo vệ toàn vẹn dữ liệu khi xóa đợt.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập và thuộc nhóm vai trò quản trị, giáo vụ hoặc trưởng khoa.
- Thời gian kết thúc đợt phải lớn hơn thời gian bắt đầu đợt; học kỳ và năm học phải hợp lệ theo quy chuẩn danh mục.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `semester` | Chuỗi ký tự | Có | Biểu mẫu POST hoặc payload API | Thuộc tập giá trị học kỳ chuẩn (như `HK1`, `HK2`, `HK_HE`) | Học kỳ tổ chức đợt đăng ký |
| `academic_year` | Chuỗi ký tự | Có | Biểu mẫu POST hoặc payload API | Không rỗng; theo định dạng năm học (ví dụ `2025-2026`) | Năm học áp dụng |
| `start_date`, `end_date` | Ngày giờ (`datetime`) | Có | Biểu mẫu POST | `end_date` phải sau `start_date` | Mốc bắt đầu và kết thúc của đợt đăng ký |
| `status` | Chuỗi liệt kê | Có | Biểu mẫu POST | Thuộc hai giá trị `open` hoặc `closed` | Trạng thái hoạt động của đợt |
| `research_directions`, `quotas`, `supervisors`, `supplemental_info` | Văn bản (`text`) | Không | Biểu mẫu POST | Chuỗi mô tả bổ sung | Định hướng nghiên cứu, chỉ tiêu dự kiến, danh sách GV và thông tin phụ |
| `round_id` / `notify_id` | Số nguyên dương | Tùy thao tác | Tham số GET (xem chi tiết) hoặc POST kèm CSRF (sửa, xóa, phát thông báo) | Số nguyên > 0 | Định danh đợt khi xem chi tiết, sửa, đóng/xóa hoặc phát thông báo |
| `csrf_token` | Chuỗi ký tự | Có (cho mọi POST) | Phiên và trường ẩn biểu mẫu | Bắt buộc hợp lệ cho toàn bộ thao tác tạo/sửa/xóa và phát thông báo | Bảo vệ toàn bộ thao tác thay đổi dữ liệu đợt |

**g. Quy trình nghiệp vụ**
1. Quản trị viên hoặc giáo vụ mở trang quản lý đợt đăng ký; hệ thống hiển thị danh sách đợt sắp xếp theo thời gian và hỗ trợ xem chi tiết qua API chuyên biệt.
2. Khi tạo mới hoặc cập nhật đợt, hệ thống kiểm tra tính hợp lệ của học kỳ, năm học và đảm bảo ngày kết thúc lớn hơn ngày bắt đầu thông qua tầng ứng dụng quản lý đợt học vụ.
3. Sau khi lưu đợt vào cơ sở dữ liệu, hệ thống tự động tính mốc hạn nộp đồ án và thực tập bằng cách cộng thêm 14 ngày vào ngày kết thúc đợt rồi cập nhật hai khóa hạn nộp tương ứng trong bảng cấu hình hệ thống. Tuy nhiên, bước này không cập nhật khóa hạn đăng ký riêng dùng bởi bộ lịch tự động cuối hạn, và cũng không tự động tạo bản ghi trong bảng các mốc thời gian tiến độ bốn chặng của khóa luận.
4. Khi thực hiện xóa đợt, hệ thống kiểm tra xem trong khoảng ngày bắt đầu đến ngày kết thúc của đợt đó có tồn tại hồ sơ đăng ký nào không; nếu có, hệ thống không xóa dòng dữ liệu mà chuyển trạng thái đợt sang đóng để bảo toàn lịch sử; nếu không có hồ sơ nào liên quan thì mới xóa bản ghi đợt.
5. Khi xem chi tiết một đợt qua API chi tiết, hệ thống đếm số lượng đăng ký phát sinh trong khoảng thời gian giữa ngày bắt đầu và ngày kết thúc của đợt thay vì truy vấn theo khóa ngoại mã đợt.
6. Khi bấm nút phát thông báo cho một đợt, trang quản trị gửi biểu mẫu qua phương thức HTTP POST kèm mã xác thực CSRF và thực hiện tạo thông báo hàng loạt tới giảng viên và sinh viên đang hoạt động (đã gỡ bỏ cơ chế kích hoạt qua GET trước đây).
7. Khảo sát toàn bộ hệ thống cho thấy bảng mốc thời gian bốn chặng khóa luận chỉ được nạp từ dữ liệu khởi tạo mẫu và được đọc bởi các phân hệ phân tích thông minh/hỗ trợ quyết định, hiện chưa tồn tại giao diện hay API nghiệp vụ nào cho phép quản trị viên khởi tạo hoặc chỉnh sửa các mốc này lúc vận hành.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Giáo vụ | Mở giao diện quản lý đợt đăng ký | Tải danh sách các đợt đăng ký hiện có và trạng thái đang mở hoặc đã đóng |
| 2 | Quản trị viên / Giáo vụ | Nhập thông tin học kỳ, năm học, ngày bắt đầu, ngày kết thúc và gửi biểu mẫu | Kiểm tra CSRF và xác thực dữ liệu học kỳ, năm học, quan hệ thời gian |
| 3 | Hệ thống | Lưu đợt đăng ký và tính toán đồng bộ hạn nộp khóa luận/thực tập (`+14 ngày`) | Ghi nhận bản ghi đợt và cập nhật bảng cấu hình hệ thống |
| 4 | Quản trị viên / Giáo vụ | Thực hiện xóa đợt hoặc gửi yêu cầu thông báo mở đợt | Kiểm tra ràng buộc hồ sơ trước khi xóa/đóng; phát thông báo (nếu bấm gửi) |
| 5 | Hệ thống | Trả kết quả cập nhật hoặc dữ liệu JSON chi tiết đợt | Hiển thị lại danh sách đợt hoặc hộp thoại thống kê chi tiết |

**i. Luồng thay thế**
- **A1 — Chuyển trạng thái đợt sang đóng khi đã có đăng ký**: Ở bước 4, nếu đợt cần xóa đã có sinh viên đăng ký trong khoảng thời gian hiệu lực, hệ thống tự động đổi trạng thái sang `closed` thay vì xóa bản ghi.
- **A2 — Tạo hoặc cập nhật qua API JSON**: API quản lý đợt cho phép tạo/cập nhật đợt với phản hồi JSON cho các luồng gọi bất đồng bộ.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Học kỳ hoặc khoảng thời gian không hợp lệ**: Từ chối lưu và trả thông báo lỗi dữ liệu đầu vào ở tầng miền.
- **E2 (Đã khắc phục P0 — Chuyển phát thông báo sang POST + CSRF)**: Thao tác gửi thông báo mở đợt qua tham số GET trước đây đã được chuyển sang yêu cầu HTTP POST kèm kiểm tra CSRF tập trung; trường hợp thiếu/sai token hệ thống chặn ngay ở mã HTTP 403.
- **E3 (Có bằng chứng mã nguồn) — Đếm nhầm phạm vi đăng ký và làm sạch chuỗi sai ngữ nghĩa**: API chi tiết đợt thống kê theo mốc thời gian đăng ký thay vì khóa ngoại mã đợt, đồng thời lọc trường chỉ tiêu văn bản bằng bộ lọc giữ nguyên ký tự số thuần.
- **E4 (Khoảng trống chức năng) — Mốc tiến độ khóa luận thiếu giao diện quản trị**: Bảng mốc tiến độ 4 trạm không được tạo tự động khi mở đợt và chưa có chức năng thêm/sửa trên giao diện quản trị.

**k. Quy tắc nghiệp vụ**
- `BR-G02-01`: Ngày kết thúc đợt đăng ký bắt buộc phải lớn hơn ngày bắt đầu đợt; học kỳ phải nằm trong danh mục chuẩn (`HK1`, `HK2`, `HK_HE`, v.v.).
- `BR-G02-02`: Khi lưu đợt, hệ thống tự động đồng bộ hai mốc hạn nộp tổng thể bằng công thức `end_date + 14 ngày` vào cấu hình hệ thống.
- `BR-G02-03`: Không được xóa vật lý đợt đăng ký nếu đã phát sinh đăng ký thuộc khoảng thời gian của đợt; thay vào đó chuyển sang đóng đợt.
- `BR-G02-04` (**Chưa nhất quán dữ liệu**): Các đăng ký mới từ phân hệ đăng ký hoặc đề xuất sinh viên chưa luôn gán `round_id`, dẫn đến truy vấn thống kê chi tiết đợt đang phải đếm gián tiếp theo ngày đăng ký thay vì khóa ngoại `round_id`.

**l. Dữ liệu đầu ra**
- Bản ghi đợt đăng ký được tạo/cập nhật hoặc chuyển trạng thái trong cơ sở dữ liệu.
- Hai khóa cấu hình hạn nộp khóa luận và thực tập được cập nhật theo đợt.
- Các bản ghi thông báo cho giảng viên và sinh viên khi kích hoạt thông báo đợt.
- Phản hồi JSON thống kê chi tiết đợt qua API.

**m. Điều kiện sau**
- **Khi thành công**: Trạng thái đợt hiện hành được cập nhật đúng, các phân hệ đăng ký và tạo đề tài nhận biết được cửa sổ đợt đang mở.
- **Khi thất bại**: Đợt không được lưu hoặc giữ nguyên trạng thái trước khi sửa đổi; thông báo lỗi chi tiết được trả về.

**n. Dữ liệu liên quan**
- Bảng `registration_rounds`: khóa chính `id`; khóa ngoại `created_by` -> `users(id)`; các cột `semester`, `academic_year`, `start_date`, `end_date`, `status`, `research_directions`, `quotas`, `supervisors`, `supplemental_info`.
- Bảng `system_settings`: khóa chính `id`, khóa duy nhất `setting_key`; cập nhật hai khóa `deadline_thesis` và `deadline_internship`.
- Bảng `thesis_milestones`: khóa chính `id`; khóa ngoại `student_id` -> `users(id)`, `reg_id` -> `registrations(id)`; khóa duy nhất `(reg_id, phase_order)` — hiện chỉ dùng cho seed/đọc phân tích, chưa có luồng tạo từ giao diện.
- Bảng `registrations` và `notifications`: phục vụ kiểm tra ràng buộc xóa, đếm thống kê và phát thông báo.

**o. Mối liên hệ với các chức năng khác**
- Là điều kiện tiên quyết để sinh viên được phép đăng ký đề tài (`FN-G04-01`) và chạy thuật toán phân bổ tự động (`FN-G04-04`).
- Có mối liên hệ cấu hình song song với màn hình cấu hình luật chơi hệ thống (Nhóm 19) và bảng phân đợt đề tài (`topic_offerings`) ở `FN-G03-01`.

**p. Kỹ thuật triển khai**
- Phân tách tầng ứng dụng và tầng miền trong phân hệ Học vụ, sử dụng đối tượng giá trị học kỳ/năm học bất biến và giao diện kho lưu trữ trừu tượng.
- Kiểm tra toàn vẹn khoảng thời gian và áp dụng xóa mềm đóng trạng thái khi có dữ liệu phụ thuộc phát sinh.
- Tự động tính cộng ngày chuẩn hóa bằng đối tượng thời gian bất biến để cập nhật khóa cấu hình chung.

**q. Ý nghĩa thực tiễn**
- Chuẩn hóa vòng đời đóng/mở đợt đăng ký học vụ theo từng học kỳ thay vì sửa tay cấu hình rời rạc.
- Xác định rõ hai điểm cần chỉnh sửa tiếp để đồng bộ toàn hệ thống: thống kê đúng theo `round_id` và xây dựng trình tạo/quản lý các mốc 4 trạm của bảng mốc khóa luận (thao tác phát thông báo mở đợt đã được chuyển sang POST kèm CSRF).

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Các Use Case tạo, cập nhật, đóng/mở, xóa an toàn đợt đăng ký, lấy đợt hiện hành và phát thông báo đợt (đã được chuyển sang phương thức POST có bảo vệ CSRF sau khắc phục P0) đã hoạt động ổn định và vượt qua kiểm thử tích hợp. Tuy nhiên vẫn còn một số hạn chế đã xác minh: (1) API chi tiết đợt đếm đăng ký theo khoảng ngày thay vì mã đợt và lọc trường chỉ tiêu chỉ giữ ký tự số; (2) bảng mốc thời gian `thesis_milestones` chưa có giao diện hay luồng tự động khởi tạo ở runtime; (3) khóa hạn đăng ký dùng bởi cron cuối hạn không được đồng bộ từ màn hình đợt mà phải chỉnh ở cấu hình chung; (4) bộ kiểm thử toàn vẹn đợt chạy độc lập bị chặn bởi rào môi trường kiểm thử chấm điểm riêng biệt.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/admin/registration_rounds.php` (đã chuyển phát thông báo `notify_id` sang POST kèm `CsrfManager::validateToken()`), `src/api/manage_rounds.php` (dòng 1–87), `src/api/round_details.php` (dòng 1–67: dòng 33 `filter_var(..., FILTER_SANITIZE_NUMBER_INT)`, dòng 46/54 đếm theo `registration_date BETWEEN`).
- Cầu nối & Tầng Ứng dụng/Miền/Hạ tầng: `src/modules/Academic/Presentation/AcademicBridge.php`, `src/modules/Academic/Application/ManageAcademicRound.php` (dòng 1–140), `src/modules/Academic/Application/GetCurrentRound.php` (dòng 1–26), `src/modules/Academic/Domain/AcademicRound.php`, `src/modules/Academic/Infrastructure/SqlAcademicRoundRepository.php` (dòng 73–77 sync `deadline_thesis`/`deadline_internship`), `src/includes/helpers/RoundHelper.php`.
- Bảng dữ liệu: `registration_rounds`, `system_settings`, `thesis_milestones`, `registrations`, `notifications`.
- Kiểm thử liên quan: `src/tests/test_academic_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS), `src/tests/test_academic_round_integrity.php` (`NEEDS_ST04_ISOLATED_ENV`).

---

### 8.2. Quản lý hồ sơ sinh viên và điều kiện tham gia khóa luận/thực tập

**a. Mã chức năng**
- `FN-G02-02`: Quản lý hồ sơ sinh viên và điều kiện tham gia khóa luận/thực tập
  - `FN-G02-02.1`: Quản lý danh sách, thêm/sửa/xóa mềm và nhập hàng loạt sinh viên từ Excel
  - `FN-G02-02.2`: Tra cứu lịch sử học vụ và tiến độ thực hiện của sinh viên
  - `FN-G02-02.3`: Kiểm tra và phân loại điều kiện làm Khóa luận tốt nghiệp so với Thực tập tốt nghiệp

**b. Mô tả chức năng**
Chức năng cho phép quản trị viên và giáo vụ quản lý danh mục hồ sơ sinh viên (mã sinh viên, lớp, điểm trung bình tích lũy GPA, tín chỉ tích lũy, điểm rèn luyện, cờ đủ điều kiện khóa luận), nhập hàng loạt từ tệp Excel, theo dõi lịch sử đăng ký và tiến độ báo cáo của từng sinh viên, đồng thời cung cấp dịch vụ đánh giá điều kiện làm Khóa luận tốt nghiệp cho các phân hệ khác tiêu thụ.

**c. Mục đích**
- Quản lý tập trung chỉ số học tập đầu vào để phân luồng chính xác sinh viên đủ điều kiện làm Khóa luận tốt nghiệp hay phải thực hiện Thực tập tốt nghiệp.
- Cung cấp bức tranh lịch sử và tiến độ đồ án theo thời gian thực cho cán bộ quản lý đào tạo.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Quản trị viên CNTT (`it_admin`), Giáo vụ (`secretary`).
- **Tác nhân phụ**: Sinh viên (chủ thể hồ sơ), Giảng viên và Trưởng khoa (quyền xem hồ sơ/tiến độ sinh viên).
- **Trách nhiệm từng bên**:
  - Quản trị viên/Giáo vụ cập nhật điểm GPA, tín chỉ, trạng thái học vụ hoặc nhập tệp danh sách sinh viên.
  - Hệ thống tính toán trạng thái đủ điều kiện, trả dữ liệu hồ sơ/lịch sử/tiến độ và bảo vệ kiểm soát truy cập theo vai trò.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập và có quyền quản trị/giáo vụ (hoặc quyền xem hồ sơ sinh viên hợp lệ).
- Tệp Excel nhập sinh viên phải đọc được các cột chuẩn mã sinh viên, họ tên, lớp, GPA, tín chỉ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `student_id` | Số nguyên dương | Có (khi xem/sửa/xóa) | Tham số GET hoặc POST | Tồn tại người dùng mang vai trò `student` | Mã định danh nội bộ của sinh viên |
| `username`, `full_name`, `email`, `class_name` | Chuỗi ký tự | Có (khi thêm/nhập Excel) | Biểu mẫu POST hoặc dòng Excel | `username` duy nhất (MSSV) | Thông tin định danh cơ bản và lớp sinh hoạt |
| `gpa` | Số thực (`decimal(3,2)`) | Có (khi cập nhật/nhập) | Biểu mẫu POST hoặc tệp Excel | Giá trị hợp lệ thang điểm 4 (thực tế nhập Excel so với ngưỡng `2.5`) | Điểm trung bình tích lũy |
| `credits_accumulated` | Số nguyên | Có (khi cập nhật/nhập) | Biểu mẫu POST hoặc tệp Excel | Số nguyên không âm (thực tế nhập Excel so với ngưỡng `120`) | Số tín chỉ đã tích lũy |
| `conduct_points` | Số nguyên | Không | Hồ sơ người dùng / Quy chế 339 | Ngưỡng quy chế `80` (khóa luận) hoặc `65` (thực tập) | Điểm rèn luyện học kỳ |
| `excel_file` | Tệp bảng tính | Có (khi nhập Excel) | Tải lên HTTP POST | Định dạng Excel được hỗ trợ bởi thư viện bảng tính | Tệp danh sách sinh viên cần đồng bộ nhanh |

**g. Quy trình nghiệp vụ**
1. Khi truy cập trang quản lý sinh viên, hệ thống truy vấn danh sách sinh viên (với câu truy vấn chọn tất cả cột của bảng người dùng) và xuất toàn bộ cấu trúc dữ liệu dòng sinh viên vào thuộc tính/JSON trên trang để phục vụ mở hộp thoại xem/sửa. Do không lọc cột nhạy cảm, giá trị băm mật khẩu và các khóa nội bộ bị lộ trong phản hồi HTML/JSON.
2. Khi nhập sinh viên từ tệp Excel, hệ thống duyệt từng dòng, thiết lập mật khẩu mặc định đúng bằng mã số sinh viên (`[REDACTED]`) và tự động gán cờ đủ điều kiện khóa luận nếu `GPA >= 2.5` và số tín chỉ tích lũy `>= 120`.
3. Khi xóa mềm một sinh viên ở màn hình quản trị sinh viên, hệ thống chỉ cập nhật dấu thời gian xóa `deleted_at` mà bỏ qua cờ xóa mềm dạng boolean và trạng thái kích hoạt tài khoản.
4. Khi gọi API xem lịch sử sinh viên, hệ thống kiểm tra quyền quản trị/giáo vụ và chạy truy vấn lấy toàn bộ các cột từ bảng người dùng rồi trả nguyên bản vào khóa JSON trả về, tiếp tục làm lộ chuỗi băm mật khẩu người dùng.
5. Khi gọi API xem tiến độ sinh viên, hệ thống trả các cột tiến độ đề cương, tuần báo cáo, trạng thái sản phẩm cuối kỳ và điểm số.
6. Đối với việc xét điều kiện khóa luận (`FN-G02-02.3`), hệ thống hiện tồn tại **ba bộ ngưỡng khác nhau không đồng nhất**:
   - Màn hình nhập Excel quản trị viên dùng ngưỡng `GPA >= 2.5` và `tín chỉ >= 120`.
   - Dịch vụ kiểm tra điều kiện theo Quy chế 339 quy định ngưỡng làm Khóa luận là `GPA >= 2.8` và `điểm rèn luyện >= 80`, ngưỡng Thực tập là `GPA >= 2.2` và `điểm rèn luyện >= 65`.
   - Tuy nhiên, Use Case chuẩn của phân hệ Học vụ khi được các phân hệ Đề tài và Đăng ký gọi qua cầu nối lại ưu tiên kiểm tra cờ `thesis_eligible == 1`; nếu cờ này chưa bật thì đối chiếu với hai khóa cài đặt chung trong bảng cấu hình hệ thống với giá trị mặc định dự phòng là `GPA >= 2.0` và `tín chỉ >= 100` — hoàn toàn không gọi đến dịch vụ Quy chế 339 và bỏ qua điểm rèn luyện.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Giáo vụ | Mở giao diện quản lý danh sách sinh viên hoặc gọi API tra cứu | Truy vấn danh sách sinh viên và trả dữ liệu (kèm lỗi rò băm mật khẩu nếu chưa lọc cột) |
| 2 | Quản trị viên / Giáo vụ | Nhập mới, chỉnh sửa chỉ số học tập hoặc tải lên tệp Excel danh sách sinh viên | Đối chiếu GPA, tín chỉ theo logic tại điểm xử lý và cập nhật vào hồ sơ sinh viên |
| 3 | Phân hệ Đề tài / Đăng ký | Gọi Use Case kiểm tra điều kiện sinh viên qua cầu nối Học vụ | Đánh giá cờ đủ điều kiện hoặc ngưỡng cấu hình hệ thống để trả kết quả cho phép làm Khóa luận hay Thực tập |
| 4 | Quản trị viên / Giáo vụ | Kích hoạt xem lịch sử hoặc tiến độ chi tiết của một sinh viên | Gọi API lịch sử và tiến độ để hiển thị chuỗi đăng ký và trạng thái nộp bài |

**i. Luồng thay thế**
- **A1 — Ghi đè bằng yêu cầu ngoại lệ**: Dù sinh viên không đạt ngưỡng điều kiện làm khóa luận thông thường, nếu có đơn ngoại lệ đã được duyệt (xem `FN-G02-04`) ở phân hệ duyệt đề tài/duyệt chọn đề tài, hệ thống cho phép bỏ qua rào cản chỉ số.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Rò rỉ chuỗi băm mật khẩu)**: Trang quản trị sinh viên và API lịch sử sinh viên truy vấn toàn bộ cột bảng người dùng (không lọc trường nhạy cảm) và xuất thẳng ra JSON phía client, để lộ chuỗi băm mật khẩu (`password`), `google_id` và `capability_vector`.
- **E2 (Có bằng chứng mã nguồn — Xung đột 3 bộ ngưỡng xét điều kiện)**: Ba nơi trong mã nguồn áp dụng ba quy chuẩn hoàn toàn lệch nhau (`2.5 / 120` khi nhập Excel; `2.8 / 80` theo Quy chế 339; `thesis_eligible == 1` hoặc `2.0 / 100` tại Use Case chuẩn).
- **E3 (Có bằng chứng mã nguồn — Xóa mềm thiếu đồng bộ)**: Thao tác xóa mềm sinh viên chỉ cập nhật `deleted_at` mà không cập nhật `is_deleted = 1` và `is_active = 0`.

**k. Quy tắc nghiệp vụ**
- `BR-G02-05`: Chỉ sinh viên đạt điều kiện học vụ mới được phép đăng ký hoặc đề xuất đề tài loại Khóa luận tốt nghiệp (`thesis`); trường hợp không đạt bị điều hướng hoặc ép về loại Thực tập tốt nghiệp (`internship`).
- `BR-G02-06` (**Xung đột quy tắc trong mã nguồn**): Chưa thống nhất một nguồn chân lý duy nhất cho ngưỡng điều kiện Khóa luận giữa Quy chế 339 (`GPA >= 2.8`, `điểm rèn luyện >= 80`), logic nhập Excel (`GPA >= 2.5`, `tín chỉ >= 120`) và Use Case kiểm tra điều kiện (`thesis_eligible = 1` hoặc cài đặt hệ thống mặc định `GPA >= 2.0`, `tín chỉ >= 100`).
- `BR-G02-07` (**Vi phạm bảo mật tối thiểu hóa dữ liệu**): Mọi API và JSON nhúng giao diện tuyệt đối không được phép chứa chuỗi băm mật khẩu hoặc định danh liên kết OAuth; hiện quy tắc này chưa được thực thi ở hai điểm truy cập sinh viên.

**l. Dữ liệu đầu ra**
- Bản ghi hồ sơ sinh viên được tạo, cập nhật hoặc gắn dấu thời gian xóa.
- Kết quả boolean và lý do xét điều kiện làm Khóa luận tốt nghiệp.
- Phản hồi JSON hồ sơ, lịch sử đăng ký và tiến độ đồ án của sinh viên.

**m. Điều kiện sau**
- **Khi thành công**: Dữ liệu GPA, tín chỉ và cờ đủ điều kiện phản ánh lên các màn hình tìm đề tài, đề xuất đề tài và đăng ký của sinh viên.
- **Khi thất bại**: Bản ghi Excel sai định dạng bị bỏ qua hoặc báo lỗi; nếu thiếu quyền, API trả về mã từ chối truy cập.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`; khóa duy nhất `username`; các trường `class_name`, `gpa`, `credits_accumulated`, `conduct_points`, `training_points`, `thesis_eligible`, `total_credits_required`, `deleted_at`, `is_deleted`, `is_active`, `password`, `google_id`, `capability_vector`.
- Bảng `registrations`: khóa ngoại `student_id` -> `users(id)`, `topic_id` -> `topics(id)`.
- Bảng `system_settings`: lưu các khóa cấu hình `thesis_min_gpa`, `thesis_min_credits`.

**o. Mối liên hệ với các chức năng khác**
- Quyết định đầu vào phân loại đề tài cho `FN-G03-02` (Sinh viên đề xuất đề tài), `FN-G03-03` (Tìm kiếm danh mục đề tài) và `FN-G04-01` (Đăng ký đề tài).
- Có sự chồng lấn một phần thao tác quản lý tài khoản sinh viên với `FN-G01-05`.

**p. Kỹ thuật triển khai**
- Đọc bảng tính Excel qua dịch vụ xử lý bảng tính chuẩn, duyệt hàng loạt và cập nhật theo từng dòng tài khoản.
- Cô lập logic lấy hồ sơ và đánh giá điều kiện sinh viên qua đối tượng miền và cổng cầu nối Học vụ để các module khác gọi thông qua giao diện cổng sạch.

**q. Ý nghĩa thực tiễn**
- Là nền tảng dữ liệu đầu vào bắt buộc cho phân luồng Khóa luận/Thực tập và thuật toán ghép cặp theo thứ tự ưu tiên GPA.
- Việc phát hiện tình trạng rò chuỗi băm mật khẩu qua JSON và 3 bộ ngưỡng điều kiện vênh nhau là cơ sở quan trọng để chuẩn hóa trước khi vận hành chính thức.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Các luồng quản lý sinh viên, nhập Excel, tra cứu lịch sử/tiến độ và kiểm tra điều kiện qua Use Case chuẩn đều đang hoạt động. Tuy nhiên còn các hạn chế đã xác minh trực tiếp trong mã nguồn: (1) trang quản trị sinh viên và API lịch sử sinh viên trả về toàn bộ cột bảng tài khoản làm rò rỉ chuỗi băm mật khẩu; (2) tồn tại 3 bộ ngưỡng xét điều kiện khóa luận khác nhau giữa phần nhập Excel (`2.5 / 120`), dịch vụ Quy chế 339 (`2.8 / 80`) và Use Case chuẩn (`thesis_eligible = 1` hoặc mặc định `2.0 / 100`); (3) xóa mềm sinh viên chỉ cập nhật `deleted_at`, bỏ qua `is_deleted` và `is_active`.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/admin/students.php` (dòng 19–20 ngưỡng Excel `2.5` & `120`, mật khẩu mặc định MSSV `[REDACTED]`; dòng 55 `SELECT u.*` rò băm mật khẩu; dòng 163 xóa mềm chỉ cập nhật `deleted_at`), `src/api/admin/get_student_history.php` (dòng 23 `SELECT *` rò băm mật khẩu), `src/api/admin/get_student_progress.php` (dòng 1–46).
- Dịch vụ, Bridge & Use Case: `src/services/EligibilityChecker.php` (dòng 15–24 ngưỡng QĐ 339: `GPA_THESIS_MIN=2.8`, `CONDUCT_GOOD=80`, `GPA_INTERN_MIN=2.2`, `CONDUCT_FAIR=65`), `src/modules/Academic/Application/CheckStudentEligibility.php` (dòng 1–77), `src/modules/Academic/Application/GetStudentProfile.php`, `src/modules/Academic/Domain/StudentProfile.php`, `src/modules/Academic/Infrastructure/SqlStudentProfileRepository.php`, `src/modules/Academic/Domain/AcademicSettings.php`, `src/modules/Academic/Infrastructure/SqlAcademicSettingsRepository.php`.
- Bảng dữ liệu: `users`, `registrations`, `system_settings`.
- Kiểm thử liên quan: `src/tests/test_academic_module.php`, `src/tests/test_compliance_rules.php`.

---

### 8.3. Quản lý giảng viên và định mức hướng dẫn

**a. Mã chức năng**
- `FN-G02-03`: Quản lý giảng viên và định mức hướng dẫn
  - `FN-G02-03.1`: Quản lý danh sách, học hàm, chuyên môn giảng viên và tra cứu tải hướng dẫn
  - `FN-G02-03.2`: Thiết lập và điều chỉnh định mức số sinh viên tối đa hướng dẫn

**b. Mô tả chức năng**
Chức năng hỗ trợ Quản trị viên quản lý danh sách giảng viên (học hàm, bộ môn, lĩnh vực chuyên môn, định mức mặc định), xem thông tin chi tiết giảng viên qua API, đồng thời cho phép Trưởng khoa điều chỉnh hạn ngạch số lượng sinh viên hướng dẫn cho từng giảng viên và theo dõi phân bố tải trên toàn khoa.

**c. Mục đích**
- Kiểm soát cân bằng tải hướng dẫn của giảng viên giữa các đợt khóa luận và thực tập.
- Cung cấp giá trị định mức chính thức để phân hệ Đăng ký và Phân bổ tự động giới hạn số sinh viên được nhận của mỗi giảng viên.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Quản trị viên CNTT (`it_admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`).
- **Tác nhân phụ**: Giảng viên (đối tượng chịu quản lý định mức và tải).
- **Trách nhiệm từng bên**:
  - Quản trị viên/Giáo vụ cập nhật danh sách giảng viên và thông tin nhân sự cơ bản.
  - Trưởng khoa xem bảng điều phối tải và cập nhật định mức tối đa của từng giảng viên.
  - Hệ thống kiểm tra phân quyền, xác nhận giới hạn trị số hợp lệ và lưu hạn mức mới.

**e. Điều kiện trước**
- Người dùng thực hiện cập nhật hạn mức phải có vai trò Trưởng khoa (hoặc thuộc quyền quản trị học vụ tương ứng).
- Giảng viên được chọn phải tồn tại trong cơ sở dữ liệu với vai trò `lecturer`.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `lecturer_id` | Số nguyên dương | Có | Tham số GET hoặc POST | Tồn tại bản ghi người dùng vai trò `lecturer` | Định danh giảng viên |
| `max_students_quota` | Số nguyên | Có (khi sửa định mức) | Biểu mẫu POST cổng Trưởng khoa / Quản trị | Tầng ứng dụng chỉ kiểm `0 <= quota <= 50`; không kiểm theo học hàm | Hạn mức số sinh viên tối đa giảng viên được hướng dẫn |
| `academic_rank`, `department`, `expertise` | Chuỗi ký tự | Không | Biểu mẫu quản trị giảng viên | Chuỗi văn bản mô tả | Học hàm (`ThS`, `TS`, `PGS`, `GS`), bộ môn và chuyên môn |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Kiểm tra theo phiên khi cập nhật | Bảo vệ chống giả mạo yêu cầu |

**g. Quy trình nghiệp vụ**
1. Ở cổng Quản trị viên, hệ thống tải danh sách giảng viên (truy vấn tất cả cột của bảng người dùng) cùng số lượng sinh viên đang hướng dẫn; giao diện cũng hỗ trợ gọi API thông tin giảng viên (`get_lecturer_info`) và danh sách giảng viên công khai nội bộ.
2. Tại API thông tin giảng viên và màn hình quản trị giảng viên, truy vấn lấy tất cả cột bảng người dùng trả thẳng về phản hồi JSON, gây rò rỉ chuỗi băm mật khẩu tương tự phần quản lý sinh viên.
3. Ở cổng Trưởng khoa phân hệ điều chỉnh hạn mức, Trưởng khoa nhập giá trị định mức mới cho giảng viên và gửi biểu mẫu POST kèm mã CSRF; hệ thống gọi Use Case cập nhật định mức qua cầu nối Học vụ. Use Case chỉ kiểm tra giá trị nằm trong đoạn `[0, 50]` và lưu thẳng vào trường hạn mức của giảng viên mà không áp dụng khung ràng buộc học hàm (ví dụ Tiến sĩ 5–8, Phó Giáo sư 8–10, Giáo sư 10–12).
4. Ở cổng Trưởng khoa trang xem danh sách giảng viên:
   - Hệ thống gán cứng định mức trần là `5` cho mọi giảng viên thay vì đọc từ cột định mức hoặc theo học hàm.
   - Truy vấn tải hiện tại chỉ đếm các đăng ký có trạng thái đã duyệt (`approved`), không nhất quán với kho hồ sơ giảng viên chuẩn vốn đếm cả chờ duyệt và đã duyệt (`pending` và `approved`).
   - Giao diện hiển thị các chỉ số chất lượng tĩnh giả lập (`92%` tỷ lệ đúng hạn, `4.9/5` đánh giá), đọc hai cột `degree` và `major` vốn không tồn tại trong bảng người dùng chuẩn V3, và nút mở cửa sổ xem chi tiết chỉ kích hoạt hàm giữ chỗ.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Trưởng khoa | Truy cập giao diện quản lý giảng viên hoặc quản lý hạn ngạch | Nạp danh sách giảng viên và thống kê số lượng sinh viên đang hướng dẫn |
| 2 | Trưởng khoa | Nhập số lượng định mức tối đa mới cho một giảng viên và lưu thay đổi | Kiểm tra quyền, CSRF và gọi Use Case kiểm tra phạm vi số nguyên `0..50` |
| 3 | Hệ thống | Cập nhật giá trị định mức vào hồ sơ người dùng giảng viên | Trả thông báo thành công và cập nhật lại hạn ngạch dùng cho đăng ký/phân bổ |

**i. Luồng thay thế**
- **A1 — Tra cứu danh sách giảng viên qua API đơn giản**: Một API chỉ đọc cung cấp nhanh danh sách giảng viên đang hoạt động (mã, họ tên, học hàm) cho các bộ lọc giao diện khác.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Rò rỉ chuỗi băm mật khẩu)**: Màn hình quản trị giảng viên và API lấy chi tiết giảng viên dùng truy vấn lấy toàn bộ cột trên bảng người dùng và xuất trực tiếp ra JSON, làm lộ chuỗi băm mật khẩu và khóa nhạy cảm.
- **E2 (Có bằng chứng mã nguồn — Bỏ qua quy định học hàm khi xét định mức)**: Use Case cập nhật hạn ngạch chỉ kiểm tra khoảng `0..50`, không đối chiếu với học hàm của giảng viên, đồng thời một bộ phận khác (như phân hệ chuyển giảng viên nhóm G04) lại gán cứng công thức khác (`3/6/9`).
- **E3 (Có bằng chứng mã nguồn — Sai lệch dữ liệu trên trang danh sách giảng viên Trưởng khoa)**: Trang danh sách giảng viên cổng Trưởng khoa gán cứng hạn mức `5`, dùng dữ liệu giả lập tĩnh (`92%`, `4.9/5`), tham chiếu trường không tồn tại (`degree`, `major`), thiếu nút xem chi tiết thật và lệch công thức đếm tải.

**k. Quy tắc nghiệp vụ**
- `BR-G02-08`: Giá trị định mức hướng dẫn do Trưởng khoa cấp nhật phải nằm trong khoảng an toàn `[0, 50]`.
- `BR-G02-09` (**Quy tắc bị khuyết trong thực thi**): Định mức hướng dẫn theo quy chuẩn học hàm của nhà trường (ví dụ: ThS/TS/PGS/GS tương ứng các ngưỡng quy chế) hiện không được kiểm tra bắt buộc khi Trưởng khoa cập nhật định mức; hệ thống vẫn chấp nhận bất kỳ số nguyên nào trong `[0, 50]` bất kể học hàm.
- `BR-G02-10` (**Không nhất quán cách tính tải hướng dẫn**): Kho hồ sơ giảng viên chuẩn tính tải hiện có bằng tổng hồ sơ `pending` và `approved`, trong khi trang danh sách giảng viên cổng Trưởng khoa chỉ đếm `approved` và so với trần gán cứng `5`.

**l. Dữ liệu đầu ra**
- Giá trị định mức hướng dẫn mới được lưu trong bảng người dùng.
- Phản hồi JSON thông tin giảng viên (đang dính lỗi lộ cột nhạy cảm ở hai điểm truy cập quản trị) hoặc giao diện thống kê tải.

**m. Điều kiện sau**
- **Khi thành công**: Giá trị định mức mới có hiệu lực ngay lập tức đối với kiểm tra đăng ký trực tiếp và thuật toán phân bổ Gale–Shapley.
- **Khi thất bại**: Giữ nguyên định mức cũ và trả thông báo lỗi vượt phạm vi `0..50` hoặc thiếu quyền.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`; các trường `role`, `academic_rank`, `department`, `expertise`, `max_students_quota`, `is_active`, `account_status`, `deleted_at`.
- Bảng `registrations`: khóa ngoại `lecturer_id` -> `users(id)`, `status`.

**o. Mối liên hệ với các chức năng khác**
- Cung cấp thông số định mức tối đa trực tiếp cho `FN-G04-01` (Đăng ký), `FN-G04-02` (Duyệt đăng ký), `FN-G04-03` (Điều chuyển giảng viên) và `FN-G04-04` (Thuật toán phân bổ Gale–Shapley).

**p. Kỹ thuật triển khai**
- Đóng gói nghiệp vụ cập nhật định mức và đọc tải giảng viên vào tầng ứng dụng phân hệ Học vụ thông qua đối tượng thực thể giảng viên và cầu nối trình diễn.
- Các giao diện cũ ở cổng quản trị và cổng trưởng khoa vẫn còn sử dụng truy vấn SQL trực tiếp song song với lớp cầu nối mới.

**q. Ý nghĩa thực tiễn**
- Cho phép Trưởng khoa chủ động điều tiết số lượng sinh viên hướng dẫn sát tình hình nhân sự từng học kỳ.
- Nêu bật các lỗi cần khắc phục ngay: bỏ truy vấn lấy toàn bộ cột để chặn rò băm mật khẩu, đồng nhất logic đếm tải, thay các chỉ số tĩnh `92%`/`4.9/5` bằng dữ liệu thật và bổ sung kiểm tra biên định mức theo học hàm.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Chức năng quản lý giảng viên và điều chỉnh định mức qua trang hạn ngạch Trưởng khoa đã chạy thực tế qua tầng ứng dụng Học vụ. Tuy nhiên tồn tại nhiều hạn chế đã xác minh: (1) trang quản trị giảng viên và API chi tiết giảng viên làm rò rỉ chuỗi băm mật khẩu trong phản hồi JSON; (2) Use Case cập nhật định mức chỉ chặn khoảng `0..50` mà chưa ràng buộc theo học hàm; (3) trang danh sách giảng viên cổng Trưởng khoa chứa các số liệu tĩnh giả lập (`92%`, `4.9/5`), gán cứng trần `5`, tham chiếu sai cột `degree`/`major`, đếm tải lệch chuẩn và nút xem chi tiết là hàm rỗng.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/admin/lecturers.php` (dòng 51 `SELECT u.*` rò băm mật khẩu), `src/dean/quotas.php` (dòng 1–250), `src/dean/lecturers.php` (dòng 12–155: dòng 12/18 đếm tải sai và trần cứng `5`; dòng 62/143–152 modal rỗng `viewDetails`; dòng 98–100, 115–119 số giả lập `92%`, `4.9/5` và cột không tồn tại `degree`, `major`), `src/api/lecturers.php`, `src/api/admin/get_lecturer_info.php` (dòng 22 `SELECT *` rò băm mật khẩu).
- Tầng Ứng dụng, Miền & Hạ tầng: `src/modules/Academic/Presentation/AcademicBridge.php`, `src/modules/Academic/Application/UpdateLecturerQuota.php` (dòng 24–30 kiểm `0..50`), `src/modules/Academic/Application/GetLecturerProfile.php`, `src/modules/Academic/Domain/LecturerProfile.php`, `src/modules/Academic/Infrastructure/SqlLecturerProfileRepository.php` (dòng 1–104).
- Bảng dữ liệu: `users`, `registrations`.
- Kiểm thử liên quan: `src/tests/test_academic_module.php`.

---

### 8.4. Xử lý yêu cầu ngoại lệ học vụ

**a. Mã chức năng**
- `FN-G02-04`: Xử lý yêu cầu ngoại lệ học vụ
  - `FN-G02-04.1`: Sinh viên nộp đơn xin xét ngoại lệ học vụ kèm tệp minh chứng
  - `FN-G02-04.2`: Trưởng khoa xem xét, phê duyệt hoặc từ chối đơn ngoại lệ

**b. Mô tả chức năng**
Chức năng cho phép sinh viên không đạt điều kiện làm khóa luận (hoặc gặp trường hợp đặc cách) nộp đơn yêu cầu ngoại lệ kèm lý do và tệp minh chứng để Trưởng khoa xem xét phê duyệt đặc cách hoặc từ chối.

**c. Mục đích**
- Tạo kênh xử lý linh hoạt nhưng có kiểm chứng minh chứng rõ ràng cho các ca đặc biệt ngoài quy tắc tự động (ví dụ sinh viên nợ ít tín chỉ sắp hoàn tất, có giải thưởng hoặc bảo lưu chuyển đổi).

**d. Tác nhân tham gia**
- **Tác nhân chính**: Trưởng khoa (`dean`) — phê duyệt/từ chối; Sinh viên (`student`) — người nộp đơn ngoại lệ.
- **Tác nhân phụ**: Dịch vụ lưu trữ tệp minh chứng (Google Drive).
- **Trách nhiệm từng bên**:
  - Sinh viên điền lý do giải trình và tải lên tệp minh chứng hợp lệ.
  - Trưởng khoa xem xét tệp minh chứng, đối chiếu tình trạng học tập và ra quyết định duyệt hoặc từ chối.

**e. Điều kiện trước**
- Đối với nộp đơn: sinh viên đã đăng nhập và đính kèm tệp minh chứng tải lên thành công.
- Đối với xét duyệt: người thao tác phải mang vai trò Trưởng khoa; đơn ngoại lệ tồn tại ở trạng thái chờ xử lý.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `reason` | Văn bản (`text`) | Có (khi sinh viên nộp) | Biểu mẫu nộp ngoại lệ cổng sinh viên | Không rỗng | Lý do đề nghị xét duyệt ngoại lệ |
| `proof_file` | Tệp tải lên | Có (khi sinh viên nộp) | Biểu mẫu multipart cổng sinh viên | Tải qua dịch vụ lưu trữ lên Google Drive | Minh chứng đính kèm làm cơ sở xét duyệt |
| `request_id` | Số nguyên dương | Có (khi Trưởng khoa duyệt) | Biểu mẫu POST cổng Trưởng khoa | Khớp khóa chính bản ghi yêu cầu ngoại lệ | Mã yêu cầu cần xử lý |
| `action` | Chuỗi liệt kê | Có (khi Trưởng khoa duyệt) | Biểu mẫu POST cổng Trưởng khoa | Phê duyệt (`approve`) hoặc từ chối (`reject`) | Quyết định của Trưởng khoa |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Kiểm tra theo phiên | Chống giả mạo yêu cầu phê duyệt |

**g. Quy trình nghiệp vụ**
1. Sinh viên truy cập màn hình đề tài, mở hộp thoại gửi đơn ngoại lệ khi chưa đủ điều kiện làm khóa luận, nhập lý do và đính kèm tệp minh chứng. Hệ thống tải tệp lên dịch vụ lưu trữ đám mây và tạo bản ghi trong bảng yêu cầu ngoại lệ với trạng thái chờ duyệt (`pending`).
2. Trưởng khoa mở trang xử lý yêu cầu ngoại lệ, hệ thống truy vấn danh sách yêu cầu kèm thông tin sinh viên và liên kết xem minh chứng.
3. Khi Trưởng khoa chọn phê duyệt hoặc từ chối kèm mã CSRF hợp lệ, giao diện gọi hàm giải quyết yêu cầu ngoại lệ qua cầu nối Học vụ.
4. Hàm giải quyết ở cầu nối Học vụ mở giao dịch cơ sở dữ liệu, khóa bản ghi bằng cơ chế khóa hàng bi quan, chỉ cập nhật các cột hợp lệ (`status` trên bảng yêu cầu ngoại lệ và `thesis_eligible` trên bảng người dùng nếu phê duyệt, loại bỏ tham chiếu cột không tồn tại `updated_at`) đồng thời ghi nhật ký kiểm toán.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Nộp biểu mẫu yêu cầu ngoại lệ kèm tệp minh chứng trên cổng sinh viên | Tải tệp minh chứng lên lưu trữ và chèn bản ghi đơn trạng thái chờ duyệt |
| 2 | Trưởng khoa | Mở màn hình quản lý yêu cầu ngoại lệ để xem lý do và minh chứng | Hiển thị danh sách yêu cầu ngoại lệ đang chờ xử lý |
| 3 | Trưởng khoa | Nhấn phê duyệt hoặc từ chối một đơn ngoại lệ | Kiểm tra quyền Trưởng khoa, kiểm tra CSRF và gọi hàm xử lý qua cầu nối Học vụ |
| 4 | Hệ thống | Thực thi giao dịch khóa hàng, cập nhật trạng thái đơn (`approved`/`rejected`) và cập nhật cờ đủ điều kiện khóa luận nếu phê duyệt | Trả kết quả thành công và cập nhật trạng thái hiển thị trên giao diện Trưởng khoa |

**i. Luồng thay thế**
- Không có luồng thay thế tách biệt qua API JSON riêng; toàn bộ thao tác phê duyệt/từ chối của Trưởng khoa đi qua luồng biểu mẫu POST chuẩn kèm kiểm tra CSRF.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng kiểm thử P1)**: Từ chối thao tác khi không đủ quyền Trưởng khoa, mã CSRF không hợp lệ, bản ghi không tồn tại hoặc không ở trạng thái chờ duyệt (`pending`).
- **E2 (Hạn chế kiến trúc còn tồn tại)**: Một số màn hình (như danh sách đề tài sinh viên) tự kiểm tra bảng yêu cầu ngoại lệ trạng thái `approved` song song với cờ đủ điều kiện khóa luận trên hồ sơ người dùng, và phần logic xử lý vẫn đặt tại cầu nối trình bày thay vì tách ca sử dụng riêng trong tầng Ứng dụng.

**k. Quy tắc nghiệp vụ**
- `BR-G02-11`: Mọi yêu cầu ngoại lệ học vụ phải có lý do cụ thể và tệp minh chứng kèm theo trước khi gửi tới Trưởng khoa.
- `BR-G02-12`: Chỉ vai trò Trưởng khoa mới có thẩm quyền phê duyệt hoặc từ chối yêu cầu ngoại lệ.
- `BR-G02-13`: Trình xử lý phê duyệt sử dụng khóa hàng bi quan (`FOR UPDATE`), chỉ cập nhật cột hiện hữu (`status`), đồng bộ cờ đủ điều kiện khóa luận (`thesis_eligible`) của sinh viên khi duyệt và ghi dấu vết vào bảng kiểm toán, không tham chiếu cột không tồn tại trên lược đồ V3.

**l. Dữ liệu đầu ra**
- Bản ghi yêu cầu ngoại lệ ở trạng thái chờ duyệt (khi sinh viên gửi) hoặc chuyển sang đã duyệt/từ chối kèm trạng thái đủ điều kiện khóa luận (khi Trưởng khoa xử lý).
- Thông báo kết quả thành công/thất bại qua flash message cho Trưởng khoa.

**m. Điều kiện sau**
- **Khi thành công**: Đơn ngoại lệ lưu ở trạng thái `pending` sau khi sinh viên nộp, hoặc chuyển sang `approved`/`rejected` đồng bộ với điều kiện khóa luận sau khi Trưởng khoa xác nhận.
- **Khi thất bại**: Giao dịch hoàn tác và giữ nguyên trạng thái trước khi thao tác; trả về thông báo lỗi tương ứng.

**n. Dữ liệu liên quan**
- Bảng `exception_requests`: khóa chính `id`; khóa ngoại `student_id` -> `users(id)` (`ON DELETE CASCADE`); các cột `reason`, `proof_file`, `status`, `created_at` (lưu ý không có cột `updated_at`).
- Bảng `users`: khóa chính `id`; cột `thesis_eligible` và thông tin sinh viên gắn đơn ngoại lệ.

**o. Mối liên hệ với các chức năng khác**
- Nhận dữ liệu đầu vào từ cổng tra cứu đề tài của sinh viên (`FN-G03-03`) và bổ trợ ngoại lệ cho bước xét điều kiện khóa luận (`FN-G02-02`).

**p. Kỹ thuật triển khai**
- Nộp minh chứng sử dụng dịch vụ lưu trữ đám mây (Google Drive); giao diện Trưởng khoa sử dụng bảo vệ CSRF và gọi qua cầu nối trình diễn của phân hệ Học vụ.
- Giao dịch sử dụng khóa hàng bi quan và đã loại bỏ tham chiếu cột không tồn tại để khớp hoàn toàn với lược đồ V3, song phần xử lý vẫn đặt trực tiếp tại cầu nối trình bày thay vì tách ca sử dụng riêng ở tầng Application/Domain.

**q. Ý nghĩa thực tiễn**
- Giúp quy trình đặc cách đào tạo vận hành thông suốt từ khâu sinh viên nộp minh chứng tới bước Trưởng khoa xét duyệt và mở điều kiện khóa luận.
- Cần tiếp tục tái cấu trúc đưa hàm xử lý vào ca sử dụng chuyên biệt của tầng Ứng dụng và bổ sung kiểm thử đầu cuối qua giao diện web.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Chức năng nộp đơn ngoại lệ của sinh viên và quy trình xét duyệt phê duyệt/từ chối của Trưởng khoa đều đã hoạt động và được kiểm chứng trực tiếp trên cơ sở dữ liệu thật trong container sau khi loại bỏ tham chiếu cột không tồn tại ở cầu nối Học vụ và bọc giao dịch khóa hàng bản ghi ngoại lệ. Hạn chế còn lại: logic xử lý đơn ngoại lệ vẫn nằm trực tiếp tại cầu nối trình bày thay vì tách ca sử dụng riêng trong tầng Ứng dụng, và chưa có kiểm thử đầu cuối qua HTTP cho bước duyệt trên cổng Trưởng khoa.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/topics.php` (dòng 34–63 nộp đơn ngoại lệ và tải tệp qua `GoogleDriveService`), `src/dean/exception_requests.php` (dòng 1–250; dòng 53 gọi `$result->getMessage()`).
- Cầu nối & Dữ liệu: `src/modules/Academic/Presentation/AcademicBridge.php` (`resolveExceptionRequest()` bọc giao dịch với `SELECT ... FOR UPDATE`, bỏ `updated_at = NOW()` để khớp `exception_requests` chuẩn), bảng `exception_requests`, `users`.
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P1-SCHEMA-DB`, `P1-SCHEMA-01` PASS), `src/tests/test_academic_module.php` (PASS).

---

### 8.5. Quản lý tài liệu, biểu mẫu và trình soạn thảo học vụ

**a. Mã chức năng**
- `FN-G02-05`: Quản lý tài liệu, biểu mẫu và trình soạn thảo học vụ
  - `FN-G02-05.1`: Khởi tạo, chỉnh sửa bản nháp với khóa lạc quan và kiểm soát phạm vi theo 18 biểu mẫu Quy chế 339
  - `FN-G02-05.2`: Hoàn tất biểu mẫu, gắn chữ ký số ứng dụng Ed25519 chuẩn hóa RFC 8785, xuất PDF và gói chứng thực JSON
  - `FN-G02-05.3`: Hiện trạng các tệp trình soạn thảo và API nạp mẫu cũ kế thừa

**b. Mô tả chức năng**
Chức năng cung cấp hệ thống tạo, điền dữ liệu, lưu trữ và xuất bản các biểu mẫu hành chính học vụ chính quy theo Quyết định 339 của nhà trường (`BM11` đến `BM32`), hỗ trợ phân quyền theo vai trò, lưu nháp chống trùng lặp bằng định danh yêu cầu (`request_id`), kiểm soát xung đột ghi bằng khóa lạc quan (`revision`), ký số nội bộ ở tầng ứng dụng bằng khóa Ed25519 trên chuẩn chính tắc RFC 8785, và xuất tài liệu PDF để in ấn hoặc lưu hồ sơ. Bên cạnh luồng mới chuẩn hóa còn tồn tại một số điểm cuối soạn thảo mẫu cũ.

**c. Mục đích**
- Số hóa toàn bộ biểu mẫu quy chế chuẩn hóa (phiếu đăng ký, đơn chuyển đề tài, biên bản, phiếu nhận xét, đề nghị mở khóa/bảo vệ) với định dạng nhất quán và dấu vết chỉnh sửa minh bạch.
- Ngăn chặn gian lận giả mạo trường điểm số qua biểu mẫu văn bản hành chính và gắn bằng chứng toàn vẹn nội dung mật mã học ở tầng ứng dụng.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên, Giảng viên, Quản trị viên, Giáo vụ, Trưởng khoa, Quản trị viên CNTT (theo ma trận quyền cho phép trên từng mã biểu mẫu).
- **Tác nhân phụ**: Thư viện kết xuất PDF, bộ khóa mật mã Ed25519 ứng dụng.
- **Trách nhiệm từng bên**:
  - Người dùng chọn đúng mã biểu mẫu thuộc phạm vi quyền và hồ sơ đăng ký của mình, điền nội dung các trường được khai báo và thực hiện lưu nháp hoặc hoàn tất.
  - Hệ thống kiểm tra quyền sở hữu hồ sơ, loại bỏ các trường cấm như trường điểm số, thực thi khóa phiên bản chỉnh sửa, sinh mã băm chính tắc, ký số Ed25519 khi hoàn tất và tạo tệp PDF.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò hợp lệ cho mã biểu mẫu được yêu cầu.
- Tồn tại bản ghi đăng ký đề tài thuộc phạm vi truy cập của người dùng (sinh viên chỉ truy cập hồ sơ của mình; giảng viên chỉ truy cập sinh viên mình hướng dẫn hoặc thuộc bộ môn phụ trách; giáo vụ/quản trị/trưởng khoa theo phạm vi quản lý).
- Riêng biểu mẫu `BM13` hiện đang ở trạng thái tạm khóa do chưa tích hợp nguồn dữ liệu hội đồng khoa chính thức.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `action` | Chuỗi ký tự | Có | Tham số GET hoặc POST | Thuộc `create`, `save`, `finalize`, `view`, `pdf`, `proof` | Hành động trên tài liệu biểu mẫu |
| `template` | Chuỗi ký tự | Có (khi tạo) | Biểu mẫu POST | Thuộc danh mục 18 biểu mẫu QĐ 339 (`BM11..BM32`), trừ `BM13` bị khóa | Mã mẫu biểu mẫu hành chính |
| `registration_id` | Số nguyên dương | Có | Tham số GET hoặc POST | Khớp đăng ký hợp lệ và qua kiểm tra phạm vi sở hữu | Hồ sơ khóa luận/thực tập gắn với biểu mẫu |
| `request_id` | Chuỗi hex (32 ký tự) | Có (khi tạo) | Trường ẩn sinh ngẫu nhiên phía giao diện | Bảo đảm idempotency chống tạo trùng khi bấm gửi lại | Mã định danh duy nhất cho lượt tạo tài liệu |
| `revision` | Số nguyên | Có (khi lưu/hoàn tất) | Biểu mẫu POST | Khớp đúng phiên bản hiện tại trong cơ sở dữ liệu (khóa lạc quan) | Phiên bản tài liệu chống ghi đè đồng thời |
| `fields` | Mảng kết hợp JSON | Có (khi tạo/lưu) | Biểu mẫu POST | Tuyệt đối cấm các trường điểm số kế thừa (bị chặn HTTP 422); kiểm tra danh sách trường theo từng mẫu | Dữ liệu người dùng điền vào biểu mẫu |
| `csrf_token` | Chuỗi ký tự | Có (khi POST) | Phiên và biểu mẫu POST | Bắt buộc hợp lệ (64 ký tự hex) | Bảo vệ CSRF cho mọi thao tác thay đổi tài liệu |

**g. Quy trình nghiệp vụ**
1. **Luồng chuẩn mới (18 biểu mẫu QĐ 339)**:
   - Người dùng mở trình quản lý tài liệu học vụ kèm định danh đăng ký; hệ thống kiểm tra đăng nhập (trả HTTP 401 nếu ẩn danh) và kiểm tra phạm vi truy cập (trả HTTP 403 nếu truy cập hồ sơ người khác).
   - Giao diện liệt kê các biểu mẫu khả dụng theo vai trò; riêng `BM13` bị đánh dấu chưa khả dụng do thiếu nguồn dữ liệu hội đồng khoa.
   - Khi người dùng tạo mới (`action=create`) kèm `csrf_token` và `request_id`, hệ thống xác nhận biểu mẫu không chứa khóa trường điểm bị cấm (trả HTTP 422 nếu phát hiện giả mạo trường `score`), bảo đảm idempotent nếu gửi lại cùng `request_id` và lưu bản nháp ở phiên bản `revision = 1` vào bảng tài liệu, sau đó chuyển hướng HTTP 303 sang màn hình xem tài liệu.
   - Khi lưu sửa đổi (`action=save`), hệ thống yêu cầu phương thức POST (GET bị từ chối HTTP 405) và kiểm tra `revision` hiện tại khớp chính xác; nếu xung đột phiên bản thì từ chối ghi đè.
   - Khi hoàn tất (`action=finalize`), hệ thống chuyển trạng thái sang `finalized`, chuẩn hóa payload theo RFC 8785, tạo chữ ký số bằng khóa riêng Ed25519 của ứng dụng và gắn rõ siêu dữ liệu tuyên bố đây chỉ là chữ ký ứng dụng nội bộ (`LOCAL_APPLICATION_SIGNATURE_VALID`), không tự khẳng định đã neo blockchain hay là quyết định hội đồng học thuật.
   - Người dùng hợp lệ có thể tải tệp PDF kết xuất qua thư viện Dompdf hoặc xem gói bằng chứng JSON; người dùng khác vai trò không liên quan bị từ chối HTTP 403 và không lộ nội dung tài liệu.
2. **Luồng trình soạn thảo/nạp mẫu cũ kế thừa**:
   - Ba điểm cuối trình soạn thảo và lưu mẫu cũ hiện đã bị khóa bằng mã HTTP 404 khi truy cập qua web (chỉ cho phép chạy qua giao diện dòng lệnh CLI để giữ phục vụ kiểm thử cũ).
   - Hai API cũ còn lại (`nạp mẫu` và `khởi tạo trình soạn thảo`) vẫn mở qua HTTP, sử dụng `session_start()` thô và tồn tại lỗi trượt lược đồ (truy vấn cột không tồn tại ở bảng điểm hoặc tên đợt không còn dùng).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng có quyền | Mở trình tạo/quản lý biểu mẫu học vụ gắn với mã đăng ký hợp lệ | Xác thực phiên (HTTP 401 nếu chưa đăng nhập), kiểm tra phạm vi sở hữu hồ sơ và hiển thị danh sách mẫu |
| 2 | Người dùng có quyền | Chọn mẫu (trừ `BM13`), điền các trường nội dung và gửi POST tạo bản nháp | Kiểm tra CSRF, lọc từ chối trường điểm cấm (HTTP 422), kiểm tra idempotent `request_id` và lưu bản nháp |
| 3 | Người dùng có quyền | Chỉnh sửa thêm hoặc gửi POST yêu cầu hoàn tất biểu mẫu | Kiểm tra khóa lạc quan `revision`, đổi trạng thái hoàn tất, chuẩn hóa RFC 8785 và ký số Ed25519 nội bộ |
| 4 | Người dùng có quyền | Yêu cầu xem, tải PDF hoặc tải gói bằng chứng JSON của tài liệu | Kiểm tra phân quyền (HTTP 403 nếu trái phép), kết xuất tệp PDF hoặc JSON bằng chứng xác thực |

**i. Luồng thay thế**
- **A1 — Gửi lại yêu cầu tạo trùng `request_id`**: Khi trình duyệt gửi lại cùng payload tạo mới có trùng `request_id`, hệ thống nhận diện trùng lặp an toàn và chuyển hướng tới bản ghi đã tạo trước đó thay vì sinh bản sao trùng.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Truy cập ẩn danh hoặc sai phạm vi hồ sơ)**: Trả HTTP 401 cho khách chưa đăng nhập và HTTP 403 nếu sinh viên/giảng viên truy cập hồ sơ đăng ký không thuộc quyền quản lý của mình (bao gồm chặn tải PDF chéo người dùng).
- **E2 (Có bằng chứng mã nguồn — Chèn trường điểm cấm hoặc gửi sửa qua GET)**: Từ chối với mã HTTP 422 nếu payload chứa trường điểm legacy bị cấm và từ chối HTTP 405 nếu gọi chỉnh sửa bằng phương thức GET.
- **E3 (Có bằng chứng mã nguồn — Biểu mẫu `BM13` bị vô hiệu hóa)**: Từ chối tạo `BM13` do nguồn dữ liệu hội đồng khoa đang không khả dụng.
- **E4 (Có bằng chứng mã nguồn — Xung đột phiên bản ghi đồng thời)**: Từ chối cập nhật nếu `revision` gửi lên không khớp phiên bản mới nhất trên máy chủ.
- **E5 (Có bằng chứng mã nguồn — Các tệp soạn thảo cũ còn tồn tại)**: Ba tệp soạn thảo cũ chặn HTTP 404 (chỉ chạy CLI), trong khi hai API nạp/khởi tạo mẫu cũ vẫn chạy trên nền mã cũ gọi `session_start()` thô và tham chiếu cột không khớp lược đồ.

**k. Quy tắc nghiệp vụ**
- `BR-G02-14`: Mọi biểu mẫu học vụ tạo trong phân hệ soạn thảo không được phép làm thay đổi điểm số chính thức hoặc chèn trường điểm giả lập (`grades` không bị tác động); payload chứa trường điểm bị từ chối ở mã HTTP 422.
- `BR-G02-15`: Chỉnh sửa tài liệu phải tuân thủ khóa lạc quan theo số phiên bản (`revision`) và cơ chế chống trùng lặp lượt tạo (`request_id`).
- `BR-G02-16`: Chữ ký điện tử gắn vào biểu mẫu học vụ hoàn tất chỉ chứng thực tính toàn vẹn ở tầng ứng dụng nội bộ (`LOCAL_APPLICATION_SIGNATURE_VALID`), không đồng nhất với xác nhận blockchain hay quyết định hội đồng chính thức.
- `BR-G02-17`: Biểu mẫu `BM13` bị khóa cho đến khi tích hợp nguồn dữ liệu hội đồng khoa chính thức.

**l. Dữ liệu đầu ra**
- Bản ghi tài liệu biểu mẫu lưu dưới dạng nội dung có cấu trúc và siêu dữ liệu chữ ký Ed25519 + phiên bản.
- Tệp PDF kết xuất chuẩn định dạng quy chế QĐ 339 (header `%PDF-`) và gói bằng chứng JSON.

**m. Điều kiện sau**
- **Khi thành công**: Biểu mẫu được lưu an toàn theo đúng phiên bản, tải được bản in PDF và kiểm chứng được tính toàn vẹn chữ ký nội bộ; bảng điểm học vụ hoàn toàn không bị sửa đổi.
- **Khi thất bại**: Trả về mã HTTP 401/403/405/422 tương ứng mà không làm lộ nội dung tài liệu hoặc ghi sai dữ liệu.

**n. Dữ liệu liên quan**
- Bảng `document_templates`: khóa chính `id`; khóa ngoại `created_by` -> `users(id)`.
- Bảng `documents`: khóa chính `id`; khóa ngoại `template_id` -> `document_templates(id)`, `created_by` -> `users(id)`; các trường `title`, `content`, `html_content`, `status`.
- Bảng `document_signatures`: lưu thông tin chữ ký tài liệu liên quan.
- Bảng `registrations` và `users`: phục vụ kiểm tra phạm vi sở hữu và điền thông tin ngữ cảnh cho biểu mẫu.

**o. Mối liên hệ với các chức năng khác**
- Đọc dữ liệu ngữ cảnh từ đăng ký (`FN-G04-01`), thông tin sinh viên/giảng viên (`FN-G02-02`, `FN-G02-03`), đề tài (`G03`) để tự động điền vào 18 mẫu QĐ 339.
- Tích hợp dịch vụ chuẩn hóa RFC 8785 và ký số Ed25519 chia sẻ kiến trúc bảo toàn chứng thực với Nhóm 16 (nhưng phân định rõ ranh giới không neo on-chain mặc định).

**p. Kỹ thuật triển khai**
- Áp dụng Clean Architecture đầy đủ cho quy trình tài liệu học vụ: bộ chính sách kiểm soát quyền theo biểu mẫu/vai trò, danh mục 18 mẫu quy chế chuẩn hóa, kho lưu trữ giao dịch với khóa lạc quan và idempotency key.
- Sử dụng thư viện kết xuất PDF từ HTML, thuật toán chuẩn hóa JSON RFC 8785 và vòng khóa Ed25519 cấu hình qua hệ thống quản lý khóa ứng dụng.

**q. Ý nghĩa thực tiễn**
- Thay thế hoàn toàn trình soạn thảo mẫu cũ dễ lỗi và rời rạc bằng hệ thống biểu mẫu chuẩn hóa Quy chế 339 an toàn, chống giả mạo trường điểm và sẵn sàng kiểm thử HTTP đầu-cuối.
- Cần dọn dẹp nốt hai API cũ nạp/khởi tạo mẫu còn tham chiếu sai cột để loại bỏ mã chết gây nhiễu bảo trì.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Quy trình tạo, sửa, khóa lạc quan, ký số nội bộ Ed25519, xuất PDF và kiểm soát quyền truy cập cho 17/18 biểu mẫu QĐ 339 ở luồng mới đã hoàn chỉnh và vượt qua cả kiểm thử đơn vị lẫn kiểm thử HTTP thực tế. Tuy nhiên còn các hạn chế thực tế: (1) biểu mẫu `BM13` đang bị vô hiệu hóa do thiếu nguồn dữ liệu hội đồng khoa chính thức; (2) vẫn tồn tại song song ba trình soạn thảo cũ đã khóa HTTP 404 (chỉ chạy CLI) và hai API nạp/khởi tạo mẫu cũ còn mở qua HTTP nhưng gọi `session_start()` thô và tham chiếu sai cột lược đồ.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP mới: `src/academic-documents.php` (dòng 1–693).
- Cầu nối, Ứng dụng, Chính sách & Hạ tầng: `src/modules/Academic/Presentation/AcademicDocumentBridge.php`, `src/modules/Academic/Application/AcademicDocumentWorkflow.php` (dòng 1–177), `src/modules/Academic/Domain/AcademicDocumentPolicy.php`, `src/modules/Academic/Domain/AcademicDocumentTemplateCatalog.php` (`BM11..BM32`, `BM13` `UNAVAILABLE`), `src/modules/Academic/Infrastructure/SqlAcademicDocumentRepository.php` (dòng 1–192), `src/services/DocumentGeneratorService.php`.
- Điểm vào/API cũ kế thừa: `src/save_document.php` (dòng 2–5 khóa CLI 404), `src/template_editor.php` (dòng 2–5 khóa CLI 404), `src/create_editor.php` (dòng 2–5 khóa CLI 404), `src/get_template.php` (dòng 9 `session_start()` thô; dòng 125–154 sai cột lược đồ), `src/init_editor.php` (dòng 9 `session_start()` thô).
- Bảng dữ liệu: `document_templates`, `documents`, `document_signatures`, `registrations`, `users`.
- Kiểm thử liên quan: `src/tests/test_academic_document_workflow.php`, `src/tests/test_academic_document_http.php`, `src/tests/test_academic_document_templates.php`, `src/tests/test_academic_document_department_scope.php`.

---

### 8.6. Đồng bộ dữ liệu đào tạo từ hệ thống ERP

**a. Mã chức năng**
- `FN-G02-06`: Đồng bộ dữ liệu đào tạo từ hệ thống ERP
  - `FN-G02-06.1`: Đồng bộ kéo theo lô từ giao diện quản trị qua cổng API lõi và nguồn giả lập ERP
  - `FN-G02-06.2`: Tiếp nhận đẩy dữ liệu đồng bộ máy-tới-máy (M2M) xác thực bằng khóa bí mật

**b. Mô tả chức năng**
Chức năng cung cấp cơ chế nhập và cập nhật dữ liệu đào tạo (danh sách giảng viên, định mức, sinh viên, điểm GPA, tín chỉ tích lũy, điều kiện khóa luận và đề tài gợi ý) từ hệ thống quản lý đào tạo (ERP) của nhà trường vào Smart-Thesis thông qua hai mô hình tích hợp song song: mô hình kéo từng lô nhỏ (chunked pull) từ trang quản trị và mô hình API đẩy máy-tới-máy (M2M webhook/REST).

**c. Mục đích**
- Giảm thiểu thao tác nhập liệu thủ công các chỉ số học vụ đầu vào và danh mục nhân sự đầu mỗi học kỳ.
- Bảo vệ điểm cuối tiếp nhận dữ liệu tự động khỏi truy cập trái phép bằng xác thực khóa bí mật chia sẻ.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`, `it_admin`, `secretary`) đối với luồng kéo từ giao diện; Hệ thống ERP nhà trường đối với luồng M2M API.
- **Tác nhân phụ**: Nhà cung cấp giả lập ERP cục bộ phục vụ kiểm thử/mô phỏng ngoại tuyến.
- **Trách nhiệm từng bên**:
  - Quản trị viên kích hoạt đồng bộ từ trang quản trị; hệ thống ERP bên ngoài gửi gói JSON kèm khóa bí mật đúng chuẩn giao thức.
  - Hệ thống xác thực quyền/khóa bí mật, kiểm tra whitelist loại tác vụ, phân giải dữ liệu và cập nhật vào bảng người dùng hoặc đề tài.

**e. Điều kiện trước**
- Đối với luồng M2M v1: biến môi trường chứa khóa bí mật đồng bộ (`ERP_SYNC_SECRET`) phải được cấu hình không rỗng; nếu trống, API tự động đóng an toàn (fail-closed) và từ chối mọi yêu cầu.
- Đối với luồng kéo từ giao diện quản trị: người dùng phải đăng nhập với vai trò quản trị; nguồn API đích phải truy cập được qua đường dẫn cấu hình hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `X-ERP-SECRET` / Header xác thực | Chuỗi ký tự | Có (luồng M2M v1) | HTTP Header từ ERP | So khớp thời gian hằng với biến môi trường `ERP_SYNC_SECRET` | Chứng thực máy-tới-máy chống giả mạo nguồn ERP |
| `action` | Chuỗi liệt kê | Có (luồng M2M v1) | JSON body HTTP POST | Chỉ chấp nhận whitelist: `sync_lecturers`, `sync_students`, `sync_topics` | Thao tác đồng bộ cần thực hiện |
| `data` | Mảng đối tượng JSON | Có (luồng M2M v1) | JSON body HTTP POST | Danh sách đối tượng đúng cấu trúc theo từng `action` | Tập bản ghi giảng viên/sinh viên/đề tài cần đồng bộ |
| `type`, `page`, `limit` | Chuỗi / Số nguyên | Có (luồng kéo chunk) | Tham số POST/GET từ trang quản trị | `page >= 1`; phân trang theo lô | Tham số điều khiển đồng bộ kéo từng phân đoạn |

**g. Quy trình nghiệp vụ**
1. **Luồng A — Đồng bộ kéo theo lô từ trang quản trị**:
   - Giao diện quản trị gọi API đồng bộ theo lô gửi sang lớp cổng kết nối API lõi.
   - Cổng API lõi hiện gán cứng đường dẫn nguồn mặc định trỏ tới một thư mục con không khớp với môi trường gốc và tắt kiểm tra chứng chỉ SSL (`sslVerify = false`). Trong môi trường triển khai Docker phục vụ ở đường dẫn gốc `/`, lời gọi HTTP bị lỗi không tìm thấy tài nguyên (404), chỉ chạy được khi kích hoạt chế độ giả lập nội bộ cục bộ ở dòng lệnh.
   - Bản thân điểm cuối giả lập ERP không có lớp xác thực khi gọi trực tiếp, và gói dữ liệu trả về từ nhà cung cấp giả lập không bao gồm trường tổng số bản ghi (`total`), khiến trình lặp phân trang gán cứng giới hạn mặc định `10.000`.
   - Khi ghi nhận người dùng mới từ đồng bộ chunk, hệ thống gán mật khẩu mặc định cố định (`[REDACTED]`). Ngoài ra vẫn còn tồn tại một tệp dịch vụ đồng bộ cũ kiểm tra chuỗi trạng thái `'success'` không tương thích với giá trị boolean `true` của nguồn giả lập.
2. **Luồng B — API đồng bộ M2M phiên bản 1 (`sync_erp`)**:
   - Kiểm tra biến môi trường khóa bí mật: nếu rỗng thì dừng và trả lỗi không sẵn sàng (fail-closed); đối chiếu khóa gửi lên bằng so khớp thời gian hằng (trả HTTP 401 nếu sai hoặc thiếu).
   - Xác thực danh sách loại tác vụ cho phép (`sync_lecturers`, `sync_students`, `sync_topics`), từ chối tác vụ lạ.
   - Khi đồng bộ giảng viên và sinh viên: thực hiện chèn hoặc cập nhật theo mã định danh/username, giới hạn định mức giảng viên trong khoảng `1..50`.
   - Khi đồng bộ đề tài (`sync_topics`): thực hiện chèn thẳng bản ghi đề tài mới mà không kiểm tra tồn tại/idempotency theo mã ngoài hoặc tiêu đề, gây nguy cơ nhân bản đề tài trùng lặp nếu ERP gửi lại cùng gói dữ liệu.
   - Cuối quy trình, API vẫn trả phản hồi trạng thái `success = true` ngay cả khi một số bản ghi trong lô gặp lỗi và được ghi vào mảng `$errors`.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / ERP Client | Kích hoạt đồng bộ theo lô trên web (Luồng A) hoặc gửi POST JSON kèm khóa bí mật tới API v1 (Luồng B) | Luồng B kiểm tra biến bí mật fail-closed, so khớp thời gian hằng và whitelist tác vụ |
| 2 | Hệ thống | Phân giải từng bản ghi giảng viên, sinh viên hoặc đề tài từ nguồn đầu vào | Ràng buộc định mức giảng viên `1..50`; chuẩn hóa thông tin người dùng |
| 3 | Hệ thống | Thực hiện chèn/cập nhật vào bảng người dùng hoặc chèn mới vào bảng đề tài | Ghi nhận số lượng thành công và danh sách lỗi chi tiết từng mục (nếu có) |
| 4 | Hệ thống | Trả về kết quả JSON kết thúc lô đồng bộ | Hiển thị tiến trình trên giao diện quản trị hoặc trả JSON phản hồi cho ERP |

**i. Luồng thay thế**
- **A1 — Chạy giả lập nội bộ qua CLI**: Khi gọi hàm lấy dữ liệu trong môi trường kiểm thử nội bộ với cờ giả lập cục bộ, cổng API lõi bỏ qua gọi HTTP tới đường dẫn thư mục con cố định và nạp thẳng nguồn dữ liệu giả lập trong bộ nhớ.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn — Gãy đường dẫn trên Docker và giả lập không xác thực)**: Đường dẫn thư mục con cố định bị gãy trên máy chủ chạy ở đường dẫn gốc `/`; cấu hình tắt xác minh SSL tiềm ẩn rủi ro trung gian khi kết nối ngoài; bản thân điểm cuối giả lập mở công khai không có kiểm soát xác thực.
- **E2 (Có bằng chứng mã nguồn — Sai lệch giao ước dữ liệu và gán mật khẩu yếu)**: Trình giả lập không trả `total` làm luồng chunk lặp quá mức; dịch vụ đồng bộ cũ so sánh sai kiểu dữ liệu trạng thái; tài khoản tạo qua đồng bộ chunk nhận mật khẩu mặc định cố định (`[REDACTED]`).
- **E3 (Có bằng chứng mã nguồn — Thiếu idempotency ở API v1 cho đề tài và sai ngữ nghĩa cờ `success`)**: Gọi lại `sync_topics` nhiều lần sinh ra nhiều bản ghi đề tài trùng nhau; nếu có bản ghi lỗi một phần, trường `success` tổng thể vẫn trả về `true`.
- **E4 (Có bằng chứng mã nguồn — Từ chối an toàn M2M)**: Khi thiếu cấu hình `ERP_SYNC_SECRET` hoặc sai khóa, API v1 từ chối xử lý và không làm thay đổi cơ sở dữ liệu.

**k. Quy tắc nghiệp vụ**
- `BR-G02-18`: API đồng bộ M2M bắt buộc áp dụng chính sách đóng an toàn (fail-closed) khi thiếu khóa bí mật máy chủ, so khớp khóa theo thời gian hằng và giới hạn danh sách tác vụ hợp lệ.
- `BR-G02-19`: Hạn mức hướng dẫn giảng viên đồng bộ qua M2M được kẹp an toàn trong đoạn `[1, 50]`.
- `BR-G02-20` (**Quy tắc bị khuyết thiếu trong thực thi**): Giao tiếp kết nối ngoài phải bật xác minh chứng chỉ TLS, đường dẫn cổng kết nối phải đọc động từ cấu hình môi trường thay vì gán cứng thư mục con, thao tác đồng bộ đề tài phải có khóa chống trùng lặp idempotent và phản hồi tổng hợp phải phản ánh chính xác trường hợp lỗi một phần.

**l. Dữ liệu đầu ra**
- Bản ghi người dùng (giảng viên, sinh viên) được tạo mới hoặc cập nhật thông tin học vụ.
- Bản ghi đề tài được chèn mới (khi dùng `sync_topics`).
- Phản hồi JSON chứa thống kê số lượng đồng bộ và mảng lỗi chi tiết (nếu có).

**m. Điều kiện sau**
- **Khi thành công**: Dữ liệu sinh viên và giảng viên mới nhất sẵn sàng cho các chức năng học vụ khác trong học kỳ.
- **Khi thất bại**: Luồng M2M trả HTTP 401/403/400/503 tùy lỗi mà không thay đổi CSDL; luồng chunk giao diện quản trị thất bại kết nối trên môi trường gốc `/` do sai đường dẫn URL gán cứng.

**n. Dữ liệu liên quan**
- Bảng `users`: khóa chính `id`, khóa duy nhất `username`; cập nhật `full_name`, `email`, `department`, `academic_rank`, `max_students_quota`, `gpa`, `credits_accumulated`, `class_name`.
- Bảng `topics`: khóa chính `id`, khóa ngoại `lecturer_id` -> `users(id)`.

**o. Mối liên hệ với các chức năng khác**
- Cung cấp dữ liệu đầu vào sinh viên và giảng viên song song với chức năng nhập tay ở `FN-G02-02` và `FN-G02-03`.
- Cung cấp đề tài đồng bộ vào kho dữ liệu của Nhóm 03 (`FN-G03-01`).

**p. Kỹ thuật triển khai**
- Thiết kế hai kênh: cổng giao tiếp HTTP cURL (đang tắt xác minh TLS ở bản cũ) và endpoint REST JSON dùng xác thực Header khóa chia sẻ với hàm so khớp thời gian hằng chống dò từng byte.
- Tích hợp trình giả lập dữ liệu nội bộ để phục vụ phát triển và kiểm thử tích hợp không phụ thuộc hệ thống ERP thật của trường.

**q. Ý nghĩa thực tiễn**
- Đặt nền móng kỹ thuật an toàn cho kênh tích hợp M2M từ ERP nhà trường (đã được kiểm chứng 6 kịch bản bảo mật P0).
- Làm rõ các điểm còn dang dở khiến đồng bộ từ giao diện quản trị không hoạt động trên Docker và cần bổ sung khóa chống trùng cho đồng bộ đề tài qua M2M trước khi đấu nối thực tế với ERP trường.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`
Kênh đồng bộ M2M phiên bản 1 đã có cơ chế bảo mật khóa bí mật đóng an toàn và lọc tác vụ hợp lệ được kiểm thử xác nhận, nhưng thiếu cơ chế chống trùng lặp idempotent khi đồng bộ đề tài và trả cờ `success = true` ngay cả khi có mục con lỗi. Trong khi đó, luồng đồng bộ từ giao diện quản trị qua cổng API lõi hoàn toàn chưa thể vận hành thực tế trên Docker vì gán cứng đường dẫn thư mục con sai môi trường gốc, tắt xác minh SSL, phụ thuộc endpoint giả lập không xác thực và gán mật khẩu mặc định yếu `[REDACTED]`.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP & API: `src/admin/sync_erp.php` (dòng 1–218), `src/api/sync_erp_chunk.php` (dòng 100 gán tổng mặc định `10000`; dòng 116 gán mật khẩu mặc định `[REDACTED]`), `src/api/v1/sync_erp.php` (dòng 1–236; dòng 182–224 xử lý sync thiếu idempotency cho topics và trả `success => true` kèm `$errors`).
- Dịch vụ, Cổng kết nối & Giả lập: `src/services/CoreApiGateway.php` (dòng 24 hardcode `/ThesisWeb/api_mock/erp_api.php`; dòng 28 `sslVerify = false`), `src/includes/sync_service.php` (dòng 58 kiểm `$result['status'] !== 'success'`), `src/api_mock/erp_api.php` (không xác thực), `src/api_mock/ErpMockProvider.php` (dòng 1–63 không trả `total`).
- Bảng dữ liệu: `users`, `topics`.
- Kiểm thử liên quan: `src/tests/test_p0_security.php` (Suite 1 ERP-01..ERP-06), `src/tests/test_aux_integrations_restore.php`.

---

## Tổng kết Nhóm 02: Quản lý học vụ

- **Số lượng chức năng chính**: `6` chức năng (`FN-G02-01` đến `FN-G02-06`), gồm `16` chức năng con.
- **Phân bố trạng thái triển khai**:
  - `Đã triển khai và có bằng chứng hoạt động`: `0`
  - `Đã triển khai nhưng còn hạn chế`: `5` (`FN-G02-01`, `FN-G02-02`, `FN-G02-03`, `FN-G02-04`, `FN-G02-05`)
  - `Đang triển khai hoặc chưa hoàn chỉnh`: `1` (`FN-G02-06`)
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: `0`
  - `Được đề xuất nhưng chưa triển khai`: `0`
  - `Chưa đủ bằng chứng để xác định`: `0`
- **Tổng hợp sai lệch tài liệu / thiết kế với mã nguồn thực tế**:
  1. **Rò rỉ chuỗi băm mật khẩu trong phản hồi JSON của sinh viên và giảng viên**: Hai màn hình quản trị và hai API chi tiết sinh viên/giảng viên thực hiện truy vấn toàn bộ cột bảng tài khoản và xuất thẳng ra JSON phía máy khách (`FN-G02-02`, `FN-G02-03`).
  2. **Ba ngưỡng xét điều kiện khóa luận vênh nhau giữa các tầng**: Logic nhập Excel quản trị (`2.5 / 120`), dịch vụ Quy chế 339 (`2.8 / 80`) và Use Case kiểm tra điều kiện chuẩn (`thesis_eligible = 1` hoặc mặc định `2.0 / 100`) không thống nhất (`FN-G02-02`).
  3. **Xử lý đơn ngoại lệ học vụ (ĐÃ KHẮC PHỤC P1, còn tồn đọng lớp kiến trúc)**: Đã bỏ cột không tồn tại `updated_at`, bổ sung `FOR UPDATE` và xác minh cập nhật trạng thái đơn ngoại lệ thành công trên CSDL container; phần xử lý vẫn đặt tại cầu nối Học vụ chưa tách xuống tầng Ứng dụng (`FN-G02-04`).
  4. **Sai lệch bảng giảng viên cổng Trưởng khoa và thiếu ràng buộc học hàm**: Bảng giảng viên gán cứng trần `5`, dùng số liệu tĩnh giả lập (`92%`, `4.9/5`), tham chiếu sai tên cột, và Use Case cập nhật định mức chỉ kiểm `0..50` mà không ràng buộc học hàm (`FN-G02-03`).
  5. **Đứt gãy móc nối đợt – mốc tiến độ (đã vá POST/CSRF phát thông báo)**: Nút phát thông báo đợt đã chuyển sang POST có bảo vệ CSRF; tuy nhiên API chi tiết đợt vẫn đếm theo ngày thay vì khóa ngoại mã đợt và bảng mốc tiến độ khóa luận thiếu giao diện tạo/quản lý (`FN-G02-01`).
  6. **Biểu mẫu tài liệu học vụ tốt ở luồng mới nhưng còn tàn dư cũ**: Luồng mới hỗ trợ 17/18 biểu mẫu QĐ 339 kèm Ed25519/PDF hoàn chỉnh (`BM13` khóa tạm), nhưng hai API nạp/khởi tạo mẫu cũ vẫn chạy HTTP với lỗi lược đồ (`FN-G02-05`).
  7. **Đồng bộ ERP gãy URL gốc trên giao diện và thiếu idempotency cho đề tài qua M2M**: Cổng API lõi gán cứng đường dẫn thư mục con và tắt SSL, trong khi API M2M chưa chống trùng đề tài khi gọi lặp lại (`FN-G02-06`).
