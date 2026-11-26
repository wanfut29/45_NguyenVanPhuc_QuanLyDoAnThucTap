# Nhóm 10: Quản lý hội đồng và lịch bảo vệ

Tài liệu này phân tích đặc tả nghiệp vụ và thực trạng triển khai của Nhóm 10 (Quản lý hội đồng và lịch bảo vệ — Defense and Scheduling) trong hệ thống Smart-Thesis dựa trên khảo sát trực tiếp mã nguồn và lược đồ cơ sở dữ liệu chuẩn.

---

### 8.1. Kiểm tra điều kiện bảo vệ hành chính và xác nhận bản mềm hàng loạt

**a. Mã chức năng**
- Mã chính: `FN-G10-01`
- Các chức năng con:
  - `FN-G10-01.1`: Rà soát và cập nhật trạng thái nộp bản mềm và số lượng bản cứng cho từng hồ sơ đăng ký.
  - `FN-G10-01.2`: Xác nhận đạt điều kiện bản mềm hàng loạt cho danh sách hồ sơ đã duyệt báo cáo cuối kỳ.
  - `FN-G10-01.3`: Theo dõi hồ sơ chưa hoàn thành mốc nộp bài tại bảng điều khiển thư ký hội đồng.

**b. Mô tả chức năng**
Chức năng cho phép Quản trị viên, Thư ký hội đồng và Giáo vụ thực hiện hậu kiểm các điều kiện hành chính bắt buộc trước khi sinh viên được xếp lịch bảo vệ khóa luận tốt nghiệp, bao gồm: xác nhận bản báo cáo cuối kỳ đã được giảng viên hướng dẫn duyệt, xác nhận tình trạng nộp bản mềm, ghi nhận số lượng bản cứng đã nộp và tự động tính toán trạng thái đủ điều kiện bảo vệ. Đồng thời cung cấp bảng theo dõi các hồ sơ chậm tiến độ tại góc nhìn thư ký.

**c. Mục đích**
- Bảo đảm tính nhất quán và tuân thủ quy chế trước bảo vệ: sinh viên chỉ đủ điều kiện đưa vào hội đồng khi đã đạt đồng thời cả điều kiện học thuật (bản cuối kỳ được duyệt) và điều kiện hành chính (bản mềm xác nhận và tối thiểu hai bản cứng).
- Giảm thao tác thủ công cho giáo vụ thông qua tính năng xác nhận bản mềm hàng loạt trong giao dịch an toàn.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên / Thư ký hội đồng / Giáo vụ — thực hiện rà soát, cập nhật bản mềm, số bản cứng và chạy xác nhận hàng loạt.
- **Tác nhân phụ**: Sinh viên (Student) — nộp hồ sơ bản cứng/bản mềm và nhận thông báo trạng thái đủ điều kiện bảo vệ.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập với quyền hợp lệ (quản trị viên, thư ký hội đồng, quản trị công nghệ thông tin hoặc giáo vụ).
- Hồ sơ đăng ký đề tài của sinh viên đã được khởi tạo và có thông tin trạng thái bản nộp cuối kỳ từ phân hệ Nộp bài.
- Yêu cầu cập nhật dữ liệu phải hợp lệ mã chống giả mạo CSRF.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có (đơn lẻ) | Biểu mẫu giao diện quản lý đăng ký / cấu hình | Lớn hơn 0; bản ghi tồn tại trong cơ sở dữ liệu | Xác định hồ sơ sinh viên cần xét điều kiện hành chính |
| Trạng thái bản mềm cuối kỳ | Chuỗi ký tự | Có (khi đổi bản mềm) | Tương tác giao diện quản trị | Thuộc tập giá trị: chờ kiểm tra hoặc đã xác nhận | Ghi nhận việc đã tiếp nhận và đối chiếu tệp bản mềm |
| Số lượng bản cứng | Số nguyên | Có (khi đổi bản cứng) | Biểu mẫu nhập hoặc nút tăng/giảm | Số nguyên không âm; ngưỡng đạt quy định tối thiểu là 2 bản | Ghi nhận số quyển báo cáo bản in sinh viên đã nộp |
| Danh sách mã đăng ký chọn lọc | Mảng số nguyên | Không | Lựa chọn ở màn hình thao tác hàng loạt | Nếu bỏ trống, áp dụng trên tập hồ sơ có bản cuối đã duyệt và chưa khóa điểm | Phạm vi hồ sơ được xác nhận bản mềm hàng loạt |
| Mã hồ sơ và loại cảnh báo trễ hạn | Số nguyên / Chuỗi | Có (khi cảnh báo) | Truy vấn tham số URL ở bảng điều khiển thư ký | Tồn tại bản ghi hợp lệ khi gửi yêu cầu nhắc nhở cá nhân | Ghi nhật ký nhắc nhở hồ sơ chậm nộp tại góc nhìn thư ký |

**g. Quy trình nghiệp vụ**
1. Cán bộ quản lý đăng ký truy cập giao diện rà soát danh sách sinh viên; hệ thống hiển thị trạng thái duyệt báo cáo cuối kỳ, trạng thái bản mềm và số bản cứng đã nộp.
2. Khi cán bộ cập nhật trạng thái bản mềm (`FN-G10-01.1`) hoặc thay đổi số lượng bản cứng, hệ thống mở giao dịch cơ sở dữ liệu với khóa hàng ghi độc quyền trên hồ sơ đăng ký, truy vấn cổng trạng thái nộp bài để xác minh báo cáo cuối kỳ đã được duyệt hay chưa, sau đó áp dụng công thức bất biến: hồ sơ chỉ được đánh dấu đủ điều kiện bảo vệ khi báo cáo cuối kỳ đã duyệt, bản mềm đã xác nhận và số lượng bản cứng đạt tối thiểu 2 quyển.
3. Khi cán bộ thực hiện xác nhận bản mềm hàng loạt (`FN-G10-01.2`), hệ thống cập nhật trạng thái bản mềm sang đã xác nhận cho các hồ sơ thỏa điều kiện duyệt cuối kỳ và tự động tính lại cờ đủ điều kiện bảo vệ cho từng hồ sơ trong cùng giao dịch.
4. Tại bảng điều khiển thư ký (`FN-G10-01.3`), cán bộ xem thống kê tiến độ và nhấn nút nhắc nhở hàng loạt hoặc cảnh báo sinh viên chậm nộp. Tuy nhiên, luồng nhắc nhở ở màn hình thư ký này chỉ ghi một dòng vào nhật ký kiểm toán hệ thống qua yêu cầu GET mà không thực sự gửi thư điện tử hay thông báo ứng dụng cho sinh viên.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên / Thư ký | Mở trang quản lý đăng ký hoặc quản trị hệ thống | Hiển thị danh sách sinh viên kèm trạng thái nộp cuối kỳ, bản mềm, bản cứng và cờ đủ điều kiện bảo vệ |
| 2 | Quản trị viên / Thư ký | Chuyển trạng thái bản mềm hoặc nhập số bản cứng cho hồ sơ | Kiểm tra CSRF và phân quyền, khóa hàng hồ sơ trong giao dịch, kiểm tra trạng thái bản cuối đã duyệt từ phân hệ Nộp bài, tính lại cờ đủ điều kiện và lưu cơ sở dữ liệu |
| 3 | Quản trị viên / Thư ký | Kích hoạt xác nhận bản mềm hàng loạt | Cập nhật trạng thái bản mềm cho tập hồ sơ đã duyệt bài cuối, đồng bộ cờ đủ điều kiện bảo vệ và hiển thị số lượng bản ghi xử lý thành công |

**i. Luồng thay thế**
- **Điều chỉnh giảm bản cứng hoặc hoàn tác bản mềm**: Nếu cán bộ chuyển trạng thái bản mềm về chờ kiểm tra hoặc giảm số bản cứng xuống dưới 2, hệ thống tự động hạ cờ đủ điều kiện bảo vệ về không đạt để ngăn xếp lịch nhầm lẫn.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Người dùng không thuộc nhóm vai trò hành chính hợp lệ (chỉ có vai trò sinh viên hoặc giảng viên): hệ thống từ chối truy cập với lỗi phân quyền.
  - Hồ sơ đăng ký không tồn tại khi khóa hàng: hủy giao dịch và trả thông báo lỗi không tìm thấy hồ sơ.
  - Thao tác sửa đổi số lượng bản cứng âm hoặc trạng thái bản mềm ngoài tập giá trị cho phép: bị từ chối ở tầng miền nghiệp vụ.
  - Thư ký kích hoạt nhắc nhở hoặc cảnh báo trên màn hình thư ký nhưng hệ thống không phát sinh tác vụ gửi thông báo thực tế và đồng thời không kiểm tra CSRF vì sử dụng phương thức GET.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Tại màn hình tạo lịch hội đồng thủ công của quản trị viên, truy vấn nạp danh sách sinh viên ứng viên không lọc trước điều kiện đủ bảo vệ trên giao diện (dù khi gửi lên vẫn bị chặn bởi quy tắc kiểm tra ở tầng ứng dụng).

**k. Quy tắc nghiệp vụ**
- `BR-G10-01`: Điều kiện tiên quyết bất biến để sinh viên đủ điều kiện bảo vệ là đồng thời đáp ứng 3 yếu tố: bài nộp cuối kỳ đã được phê duyệt, bản mềm đã xác nhận và số lượng bản cứng lớn hơn hoặc bằng 2.
- `BR-G10-02`: Giao dịch cập nhật điều kiện hành chính phải sử dụng khóa ghi trên bản ghi đăng ký để tránh xung đột dữ liệu khi nhiều cán bộ cùng thao tác.
- *Nhận xét sự không nhất quán trong mã nguồn*: Tài liệu đặc tả Use Case gắn chức năng thẩm định điều kiện bảo vệ vào trang đăng ký, trong khi danh mục điều hành thực tế lại phân tán thao tác sang cả trang quản trị cấu hình chung (nơi đặt nút xác nhận bản mềm hàng loạt). Riêng màn hình bảng điều khiển thư ký mang nhãn nhắc nhở nhưng không kết nối với dịch vụ gửi thông báo hoặc thư điện tử.

**l. Dữ liệu đầu ra**
- Trạng thái mới của bản mềm, số lượng bản cứng và cờ đủ điều kiện bảo vệ (giá trị 0 hoặc 1) trên hồ sơ đăng ký.
- Tổng số hồ sơ được cập nhật trong đợt xác nhận hàng loạt.

**m. Điều kiện sau**
- **Khi thành công**: Hồ sơ thỏa điều kiện mang giá trị đủ điều kiện bảo vệ bằng 1 và đủ tiêu chuẩn xuất hiện trong tập đầu vào của thuật toán lập lịch bảo vệ.
- **Khi thất bại**: Giao dịch hoàn tác toàn bộ, không thay đổi cờ đủ điều kiện bảo vệ.

**n. Dữ liệu liên quan**
- Bảng `registrations` (PK: `id`; FK: `student_id` -> `users.id`, `topic_id` -> `topics.id`, `lecturer_id` -> `users.id`): Lưu trực tiếp các cột `final_submission_status`, `final_soft_copy_status`, `final_hard_copy_count` và `eligible_for_defense`.
- Bảng `submissions` (PK: `id`; FK: `registration_id` -> `registrations.id`): Nguồn kiểm tra chéo tình trạng bản nộp cuối kỳ qua cổng liên mô-đun của phân hệ Nộp bài.
- Bảng `audit_logs` (PK: `id`; FK: `user_id` -> `users.id`): Ghi nhận vết thao tác nhắc nhở từ màn hình thư ký.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc kết quả duyệt báo cáo cuối kỳ từ Nhóm 08 (Quản lý báo cáo và sản phẩm).
- Là điều kiện đầu vào bắt buộc cho `FN-G10-02` (Thành lập hội đồng) và `FN-G10-03` (Lập lịch bảo vệ tự động/thủ công).

**p. Kỹ thuật triển khai**
- Áp dụng mô hình Kiến trúc Sạch với tầng Ứng dụng gọi qua giao diện cổng sang phân hệ Nộp bài để lấy trạng thái bài cuối mà không truy vấn chéo trực tiếp vào nội bộ phân hệ khác.
- Đảm bảo tính nguyên tử và chống tranh chấp đồng thời bằng giao dịch cơ sở dữ liệu kết hợp khóa hàng độc quyền cấp cơ sở dữ liệu.

**q. Ý nghĩa thực tiễn**
- Ngăn chặn tình trạng sinh viên chưa đủ hồ sơ giấy hoặc bản mềm hợp lệ bị đưa vào danh sách bảo vệ trước hội đồng, đồng thời giải phóng thao tác thủ công cho giáo vụ khi số lượng sinh viên tốt nghiệp lớn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Nghiệp vụ xét điều kiện hành chính và xác nhận bản mềm hàng loạt đã hoạt động đúng quy tắc bất biến với khóa hàng giao dịch ở hai màn hình quản lý đăng ký và quản trị cấu hình. Hạn chế nằm ở chỗ chức năng xác nhận hàng loạt bị đặt rời tại trang quản trị chung thay vì trang điều phối bảo vệ, danh sách ứng viên ở giao diện thành lập hội đồng chưa lọc sẵn cờ đủ điều kiện, và màn hình bảng điều khiển thư ký sử dụng GET không bảo vệ CSRF đồng thời chỉ ghi nhật ký kiểm toán mà không gửi cảnh báo thật tới sinh viên.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/admin/registrations.php` (L38, L49 gọi `DefenseBridge::toggleSoftCopyStatus()` và `DefenseBridge::toggleHardCopyCount()`).
  - `src/admin/administration.php` (L22, L33, L59 gọi `toggleSoftCopyStatus()`, `toggleHardCopyCount()`, `batchVerifySoftCopy()`).
  - `src/admin/defense.php` (L110–L116 truy vấn `$candidates` chưa lọc `eligible_for_defense = 1` ở UI).
  - `src/admin/dashboard_sec.php` (L1–L254; xử lý `log_reminders` và `warn_student` qua GET không kiểm tra CSRF và chỉ gọi `AuditService::log()`, không gửi `NotificationService` hay `MailService`).
- Cầu nối & Ứng dụng & Miền & Hạ tầng:
  - `src/modules/Defense/Presentation/DefenseBridge.php` (`toggleSoftCopyStatus()`, `toggleHardCopyCount()`, `batchVerifySoftCopy()`).
  - `src/modules/Defense/Application/ReviewAdministrativeEligibility.php` (L1–L100+; gọi `SubmissionStatusGateway` kiểm tra `isFinalSubmissionApproved()`).
  - `src/modules/Defense/Application/BatchVerifySoftCopy.php`.
  - `src/modules/Defense/Domain/AdministrativeEligibility.php` (L1–L191; hằng số `REQUIRED_HARD_COPY_MINIMUM = 2`, quy tắc `INV-DEF-01`).
  - `src/modules/Defense/Infrastructure/SqlAdministrativeEligibilityRepository.php` (`FOR UPDATE` trên `registrations`), `src/modules/Defense/Infrastructure/SubmissionStatusGateway.php`.
- Kiểm thử liên quan: `src/tests/test_defense_module.php` (kiểm thử quy tắc `AdministrativeEligibility` và `ReviewAdministrativeEligibility`), `src/tests/test_qa0_thesis_e2e.php`.

---

### 8.2. Thành lập hội đồng bảo vệ và Trưởng khoa thẩm định thành phần hội đồng

**a. Mã chức năng**
- Mã chính: `FN-G10-02`
- Các chức năng con:
  - `FN-G10-02.1`: Tạo và quản lý danh mục hội đồng bảo vệ kèm phân công thành viên từ phía quản trị.
  - `FN-G10-02.2`: Trưởng khoa thẩm định, rà soát xung đột lợi ích và xác nhận danh sách hội đồng.
  - `FN-G10-02.3`: Giảng viên tra cứu danh sách hội đồng bảo vệ được phân công.

**b. Mô tả chức năng**
Chức năng hỗ trợ Quản trị viên tạo lập các hội đồng bảo vệ khóa luận tốt nghiệp, Trưởng khoa kiểm tra tính hợp lệ của thành phần hội đồng (Chủ tịch, Thư ký, Phản biện và Ủy viên) và thực hiện phê duyệt/thẩm định thành phần hội đồng, cũng như cho phép Giảng viên xem lịch và danh sách sinh viên tại các hội đồng mà mình tham gia chấm.

**c. Mục đích**
- Tổ chức cấu trúc hội đồng bảo vệ đúng thành phần học thuật theo quy định của Khoa và Nhà trường.
- Bảo đảm tính khách quan trong phân công (không phân công giảng viên hướng dẫn ngồi ghế phản biện cho chính sinh viên của mình) và phân định rõ thẩm quyền tạo lập (Quản trị viên) với thẩm quyền thẩm định chuyên môn (Trưởng khoa).

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Quản trị viên (Admin / Secretary) — khởi tạo hội đồng, gán phòng và danh sách thành viên cơ bản.
  - Trưởng khoa (Dean) — thẩm định, điều chỉnh thành phần hội đồng và xác nhận phê duyệt hội đồng.
- **Tác nhân phụ**: Giảng viên (Lecturer) — xem phân công hội đồng đã được phê duyệt để chuẩn bị chấm bảo vệ.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò tương ứng (Quản trị viên hoặc Trưởng khoa hoặc Giảng viên).
- Hệ thống đã có danh sách tài khoản giảng viên hợp lệ đang hoạt động.
- Mọi biểu mẫu thay đổi thông tin hội đồng phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Tên hội đồng | Chuỗi ký tự | Có (khi tạo) | Biểu mẫu giao diện | Không rỗng | Định danh hội đồng bảo vệ theo đợt hoặc chuyên ngành |
| Địa điểm / Phòng bảo vệ | Chuỗi ký tự | Có | Biểu mẫu giao diện | Không rỗng | Xác định phòng thi dự kiến của hội đồng |
| Ngày và khung giờ bảo vệ | Ngày / Thời gian | Có | Biểu mẫu giao diện | Ngày hợp lệ | Khung thời gian hoạt động của hội đồng |
| Mã Chủ tịch, Thư ký, Phản biện, Ủy viên | Số nguyên | Có (3 vai trò chính) / Không (Ủy viên) | Lựa chọn giảng viên | Các mã giảng viên phải tồn tại và không trùng vai trò trong cùng hội đồng; Phản biện không trùng CBHD | Phân vai thành viên hội đồng bảo vệ |
| Ghi chú thẩm định của Trưởng khoa | Chuỗi ký tự | Không | Biểu mẫu Trưởng khoa | Văn bản tùy chọn | Ghi nhận ý kiến điều chỉnh hoặc phê duyệt của Trưởng khoa |

**g. Quy trình nghiệp vụ**
1. Quản trị viên mở cổng quản lý bảo vệ (`FN-G10-02.1`), tạo hội đồng hoặc gán thành viên qua hộp thoại xếp hội đồng (hỗ trợ tối đa 5 vị trí, trong đó vai trò Phó chủ tịch trên giao diện được ánh xạ thành Ủy viên khi lưu).
2. Trưởng khoa truy cập cổng quản lý hội đồng Khoa (`FN-G10-02.2`), xem danh sách hội đồng, danh sách sinh viên được gán và cơ cấu thành viên. Khi Trưởng khoa thẩm định và nhấn xác nhận, giao diện gắn nhãn "Ký Số Phê Duyệt" nhưng bản chất xử lý bên dưới là sinh mã token phê duyệt nội bộ (dạng chuỗi mờ có dấu thời gian) chứ không sử dụng chữ ký số mật mã học bất đối xứng (PKI).
3. Giảng viên truy cập mục hội đồng của tôi (`FN-G10-02.3`); hệ thống chỉ nạp các phiên bảo vệ đã được Trưởng khoa phê duyệt và có mặt giảng viên đó trong vai trò thành viên hội đồng hoặc cán bộ hướng dẫn để bảo đảm không lộ thông tin hội đồng nháp.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên | Khởi tạo hội đồng hoặc nhập thành viên (Chủ tịch, Thư ký, Phản biện, Ủy viên) | Kiểm tra tính duy nhất của thành viên, lưu cấu trúc hội đồng vào cơ sở dữ liệu |
| 2 | Trưởng khoa | Mở màn hình hội đồng Khoa, rà soát thành phần và xác nhận thẩm định | Kiểm tra quyền Trưởng khoa và CSRF, cập nhật trạng thái thẩm định và cấp mã xác thực phê duyệt cho phiên/hội đồng |
| 3 | Giảng viên | Truy cập trang hội đồng phân công | Truy vấn có lọc trạng thái đã được Trưởng khoa phê duyệt, hiển thị lịch trình, phòng thi, vai trò của giảng viên và danh sách sinh viên |

**i. Luồng thay thế**
- **Lập hội đồng gián tiếp qua công cụ tự động**: Quản trị viên không tạo từng hội đồng thủ công mà kích hoạt lập lịch tự động ở `FN-G10-03` để hệ thống tự ghép cụm sinh viên và 3 vai trò chính vào các hội đồng.
- **Đánh giá phân công bằng hệ hỗ trợ quyết định Khoa**: Trưởng khoa có thể tham khảo đề xuất tối ưu thành phần hội đồng ở phân hệ DDSS (Nhóm 15) trước khi điều chỉnh chính thức tại cổng này.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Trùng giảng viên ở nhiều vai trò trong cùng một hội đồng hoặc thiếu đủ 3 vai trò bắt buộc (Chủ tịch, Thư ký, Phản biện): bị từ chối ở lớp thực thể hội đồng bảo vệ.
  - Phản biện trùng với giảng viên hướng dẫn của sinh viên thuộc hội đồng: bị từ chối nhằm bảo đảm tính khách quan.
  - Giảng viên tra cứu lịch hội đồng khi hội đồng còn đang ở trạng thái chờ Trưởng khoa phê duyệt: hệ thống ẩn các phiên chưa duyệt để tuân thủ quy tắc bảo mật lịch dự thảo.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Khi Quản trị viên thực hiện xóa hoặc hủy một hội đồng/lịch từ trang bảo vệ thông qua tham số trên địa chỉ URL (HTTP GET), hệ thống không thực hiện kiểm tra CSRF, tạo lỗ hổng hủy dữ liệu qua liên kết giả mạo.
  - Cơ sở dữ liệu tồn tại song song hai cặp bảng lưu hội đồng và thành viên hội đồng (cặp bảng truyền thống và cặp bảng mới cho lịch bảo vệ), làm tăng nguy cơ phân mảnh dữ liệu nếu một số kịch bản cũ ghi vào cặp bảng khác với cổng hiển thị chính.

**k. Quy tắc nghiệp vụ**
- `BR-G10-03`: Mỗi hội đồng bảo vệ hợp lệ bắt buộc phải có ít nhất 3 thành viên giữ 3 vai trò khác nhau là Chủ tịch, Thư ký và Phản biện; không một giảng viên nào được kiêm nhiệm hai vai trò trong cùng một phiên.
- `BR-G10-04`: Giảng viên hướng dẫn không được đảm nhiệm vai trò Phản biện (hoặc chấm phản biện độc lập) cho sinh viên do mình hướng dẫn.
- `BR-G10-05`: Chỉ các phiên bảo vệ gắn với hội đồng đã được Trưởng khoa phê duyệt mới được hiển thị trên cổng làm việc của Giảng viên.
- *Nhận xét sự không nhất quán trong mã nguồn*: Nhãn nút bấm trên giao diện Trưởng khoa ghi "Ký Số Phê Duyệt" nhưng quy trình bên dưới chỉ cấp chuỗi định danh mờ gắn ngày giờ chứ không áp dụng chữ ký số PKI thực thụ; ngoài ra vai trò "Phó chủ tịch" trên biểu mẫu tạo mới của Quản trị viên được ánh xạ ngầm thành "Ủy viên" khi lưu xuống cơ sở dữ liệu.

**l. Dữ liệu đầu ra**
- Thông tin hội đồng đã thành lập (mã hội đồng, phòng, thời gian, danh sách thành viên theo vai trò).
- Trạng thái thẩm định và mã phê duyệt gắn trên hồ sơ hội đồng/phiên bảo vệ.
- Danh sách hội đồng và sinh viên phân công hiển thị cho Giảng viên.

**m. Điều kiện sau**
- **Khi thành công**: Cấu trúc hội đồng và danh sách thành viên được lưu bền vững; Giảng viên có thể theo dõi hội đồng của mình sau khi Trưởng khoa hoàn tất phê duyệt.
- **Khi thất bại**: Các thay đổi không hợp lệ bị hủy bỏ, thông báo lỗi về xung đột vai trò hoặc quyền truy cập được trả về giao diện.

**n. Dữ liệu liên quan**
- Bảng `councils` (PK: `id`; FK: `created_by` -> `users.id`), `council_members` (PK: `id`; FK: `council_id` -> `councils.id`, `lecturer_id` -> `users.id`), và `council_assignments` (PK: `id`; FK: `council_id` -> `councils.id`, `registration_id` -> `registrations.id`): Bộ bảng mô hình hội đồng chính tắc gắn lịch sử kiểm thử.
- Bảng `defense_councils` (PK: `id`), `defense_council_members` (PK: `id`; FK: `council_id` -> `defense_councils.id`, `lecturer_id` -> `users.id`), `defense_schedules` (PK: `id`; FK: `registration_id`, `council_id`), và `defenses` (PK: `id`; FK: `registration_id` -> `registrations.id`, `council_id` -> `councils.id`): Các bảng lưu trữ thông tin hội đồng và lịch bảo vệ đang tồn tại song song trong lược đồ chuẩn.

**o. Mối liên hệ với các chức năng khác**
- Nhận danh sách sinh viên đủ điều kiện từ `FN-G10-01`.
- Làm cơ sở dữ liệu để gán lịch tự động/thủ công tại `FN-G10-03` và phê duyệt lịch tại `FN-G10-04`.
- Dữ liệu thành viên hội đồng được phân hệ Đánh giá (Nhóm 11) kiểm tra quyền chấm điểm bảo vệ.

**p. Kỹ thuật triển khai**
- Tầng Miền đóng gói logic kiểm tra tập vai trò bắt buộc và loại trừ trùng lặp giảng viên trong thực thể hội đồng.
- Tầng Trình bày sử dụng hai cổng riêng cho Quản trị viên và Trưởng khoa nhưng dùng chung lớp cầu nối sang tầng Hạ tầng; cổng Giảng viên sử dụng tham số lọc chỉ lấy bản ghi đã duyệt ở tầng truy vấn.
- Lược đồ cơ sở dữ liệu duy trì song song hai nhóm bảng hội đồng do quá trình mở rộng hệ thống từ phiên bản cũ sang phiên bản mới.

**q. Ý nghĩa thực tiễn**
- Chuẩn hóa thành phần hội đồng bảo vệ khóa luận, hạn chế sai sót kiêm nhiệm vai trò và minh bạch hóa phân công nhiệm vụ cho đội ngũ giảng viên.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Việc tạo hội đồng, thẩm định và xem danh sách phân công đã được triển khai và kiểm chứng chạy thực tế qua các cổng Quản trị viên, Trưởng khoa và Giảng viên; đồng thời thao tác hủy lịch ở cổng quản trị đã được chuyển từ liên kết GET sang biểu mẫu POST kèm xác thực CSRF sau đợt khắc phục P0. Tuy nhiên vẫn tồn tại hạn chế: giao diện Trưởng khoa gán nhãn "Ký Số Phê Duyệt" cho thao tác thực chất chỉ sinh token chuỗi mờ; tồn tại song song hai cặp bảng hội đồng trong cơ sở dữ liệu; và vai trò Phó chủ tịch ở biểu mẫu tạo hội đồng bị gộp thành Ủy viên.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/admin/defense.php` (biểu mẫu `scheduleDefense` gom 4–5 thành viên ánh xạ Phó chủ tịch thành `Ủy viên`; xóa/hủy lịch đã chuyển sang POST `delete_id` kèm `CsrfManager::validateToken()` và `CsrfManager::getFieldHtml()`).
  - `src/dean/committees.php` (L1–L451; nút bấm "Ký Số Phê Duyệt" tại L151, L288).
  - `src/lecturer/council.php` (L17 truyền `$onlyApproved = true` vào truy vấn danh sách hội đồng của giảng viên).
- Cầu nối & Miền & Hạ tầng:
  - `src/modules/Defense/Presentation/DefenseBridge.php`.
  - `src/modules/Defense/Domain/DefenseCouncil.php` (L1–L106; kiểm tra 3 vai trò `Chủ tịch`, `Thư ký`, `Phản biện` và chặn trùng thành viên).
  - `src/modules/Defense/Infrastructure/SqlDefenseCouncilRepository.php`.
- Kiểm thử liên quan: `src/tests/test_defense_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS), `src/tests/test_council_document_flow.php` (`rc=77` DECLARED_SKIP trong container hiện tại), `src/tests/test_council_document_complete.php` (`rc=77`).

---

### 8.3. Lập lịch bảo vệ tự động và điều phối lịch bảo vệ thủ công

**a. Mã chức năng**
- Mã chính: `FN-G10-03`
- Các chức năng con:
  - `FN-G10-03.1`: Lập lịch bảo vệ tự động theo lô bằng bộ lập lịch tự động và lưu lịch đề xuất.
  - `FN-G10-03.2`: Lập lịch bảo vệ thủ công cho từng sinh viên vào phòng và khung giờ cụ thể.
  - `FN-G10-03.3`: Hủy lịch bảo vệ đã xếp trước khi hoàn tất.

**b. Mô tả chức năng**
Chức năng cho phép Quản trị viên hoặc Thư ký điều phối xếp lịch bảo vệ khóa luận tốt nghiệp cho các sinh viên đã đạt điều kiện hành chính bằng hai phương thức: lập lịch tự động theo lô (ghép nhóm 4 sinh viên mỗi ca theo từng ngày, buổi sáng/chiều, phòng thi và chọn 3 giảng viên không vướng lịch hướng dẫn hay trùng ca) hoặc xếp/hủy lịch thủ công từng trường hợp.

**c. Mục đích**
- Tự động hóa quá trình sắp xếp lịch bảo vệ quy mô lớn, giảm xung đột lịch cá nhân của giảng viên hướng dẫn và trùng phòng thi.
- Đảm bảo an toàn đồng thời khi nhiều cán bộ thao tác xếp lịch cùng lúc thông qua khóa tư vấn cấp cơ sở dữ liệu.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên / Thư ký hội đồng — kích hoạt thuật toán lập lịch tự động qua giao diện web hoặc API, điều chỉnh thủ công hoặc hủy lịch khi có thay đổi.
- **Tác nhân phụ**:
  - Giảng viên (Lecturer) — nhận thông báo lịch coi/chấm và bị ràng buộc tránh trùng lịch cá nhân.
  - Sinh viên (Student) — đối tượng được xếp vào phòng thi, khung giờ cụ thể và nhận thông báo lịch bảo vệ.
  - Trưởng khoa (Dean) — tiếp nhận lịch dự thảo (trạng thái chờ duyệt) để thẩm định ở `FN-G10-04`.

**e. Điều kiện trước**
- Sinh viên phải có hồ sơ đăng ký ở trạng thái được duyệt và cờ đủ điều kiện bảo vệ bằng 1.
- Hệ thống có danh sách phòng thi, khung ngày/giờ và danh sách giảng viên khả dụng.
- Người kích hoạt đăng nhập bằng tài khoản Quản trị viên/Thư ký/Giáo vụ hợp lệ và có token CSRF (đối với yêu cầu qua giao diện web và API lập lịch).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Danh sách ngày bảo vệ và phòng thi | Mảng ngày / Mảng chuỗi | Không | Cấu hình form lập lịch hoặc mặc định | Nếu bỏ trống dùng mặc định 2 ngày (+7 và +8 ngày) và 3 phòng | Không gian ngày và phòng để ghép ca bảo vệ |
| Khung giờ theo buổi (Sáng/Chiều) | Cấu trúc thời gian | Không | Cấu hình lập lịch hoặc mặc định | Mặc định buổi Sáng (4 ca 45 phút từ 07:30) và buổi Chiều (4 ca từ 13:30) | Phân định các ca bảo vệ nhỏ trong mỗi buổi |
| Mã sinh viên / Mã hội đồng / Phòng / Thời gian bắt đầu | Số nguyên / Chuỗi / Thời gian | Có (khi xếp thủ công) | Biểu mẫu xếp lịch thủ công | Hồ sơ đủ điều kiện; không trùng giờ sinh viên, phòng, giảng viên | Gán lịch bảo vệ trực tiếp cho một sinh viên |
| Mã lịch bảo vệ cần hủy | Số nguyên | Có (khi hủy) | Nút xóa trên giao diện quản lý | Lịch tồn tại và chưa ở trạng thái bị khóa không thể hủy | Thu hồi lịch đã xếp khi cần điều chỉnh |

**g. Quy trình nghiệp vụ**
1. Khi Quản trị viên kích hoạt lập lịch tự động qua giao diện điều phối, nút chạy nhanh hoặc điểm cuối API (`FN-G10-03.1`), hệ thống xin cấp khóa tư vấn đồng thời mức cơ sở dữ liệu để ngăn hai tiến trình chạy lập lịch chồng chéo lên nhau.
2. Hệ thống thu thập danh sách hồ sơ đã đạt đủ điều kiện bảo vệ và chưa có lịch hoạt động, cùng danh sách giảng viên khả dụng.
3. Thuật toán lập lịch thực tế vận hành theo chiến lược **tham lam tất định theo lô** (deterministic greedy batch heuristic) chứ không phải bộ giải thỏa mãn ràng buộc quay lui hay lan truyền cung (Backtracking CSP / AC-3) như tên gọi lớp và tài liệu mô tả: thuật toán duyệt tuần tự từng ngày, buổi (Sáng/Chiều) và phòng thi, cắt mỗi lô tối đa 4 sinh viên vào một phiên phòng-buổi, kiểm tra không chọn giảng viên đang hướng dẫn bất kỳ sinh viên nào trong 4 sinh viên đó và chưa bận trong cùng buổi/ngày để gán tuần tự 3 giảng viên đầu tiên vào 3 vai trò Chủ tịch, Thư ký, Phản biện, rồi chia đều 4 khung 45 phút. Các sinh viên vượt quá khả năng chứa của lịch hoặc thiếu giảng viên hợp lệ bị bỏ lại âm thầm trong danh sách chưa xếp lịch mà không quay lui sắp xếp lại các lô trước đó.
4. Kết quả lập lịch được lưu vào bảng lịch bảo vệ ở trạng thái chờ Trưởng khoa phê duyệt. Sau khi lưu, giao diện điều phối gửi thông báo nội bộ cho sinh viên nhưng gán sai chuỗi đường dẫn liên kết (gán chuỗi `'task'` thay vì trang lịch bảo vệ, và ngay cả biến đường dẫn định nghĩa trước đó cũng bị viết sai chính tả thiếu dấu gạch nối).
5. Với thao tác xếp lịch thủ công (`FN-G10-03.2`) hoặc hủy lịch (`FN-G10-03.3`), tầng ứng dụng kiểm tra trùng giờ phòng, trùng sinh viên và điều kiện bảo vệ trước khi ghi hoặc đổi trạng thái đã hủy. Riêng kịch bản dòng lệnh cũ vẫn tồn tại trong mã nguồn hiện chèn thiếu các cột bắt buộc theo lược đồ chuẩn và truyền định dạng khung giờ phẳng không tương thích với bộ lập lịch.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên / Thư ký | Nhập thông số ngày/phòng (hoặc dùng mặc định) và kích hoạt chạy lập lịch tự động | Kiểm tra quyền, CSRF và khóa tư vấn cơ sở dữ liệu, nạp danh sách sinh viên đủ điều kiện chưa có lịch |
| 2 | Hệ thống | Thực thi giải thuật ghép lô tham lam theo ngày, buổi, phòng và chọn 3 giảng viên không vướng hướng dẫn | Tạo các phiên hội đồng bảo vệ và khung giờ 45 phút cho từng sinh viên ghép được, trả về kết quả đã xếp và số ca chưa xếp (nếu có) |
| 3 | Hệ thống | Lưu hàng loạt lịch bảo vệ trạng thái chờ duyệt và giải phóng khóa | Lưu giao dịch thành công, gửi thông báo tới sinh viên (lưu ý lỗi chuỗi đường dẫn đích trên giao diện điều phối) |
| 4 | Quản trị viên | Thực hiện xếp lịch thủ công hoặc hủy lịch nếu cần tinh chỉnh | Xác thực xung đột phòng/giờ/thành viên, lưu lịch mới hoặc cập nhật trạng thái hủy cho phiên bảo vệ |

**i. Luồng thay thế**
- **Lập lịch hoàn toàn thủ công**: Khi số lượng sinh viên ít hoặc cần chỉ định đích danh từng giảng viên ngoài quy tắc ghép tự động, Quản trị viên bỏ qua bộ chạy tự động và nhập lịch trực tiếp từ màn hình quản lý bảo vệ.
- **Kích hoạt qua API JSON**: Công cụ điều phối hoặc script tích hợp có thể gọi trực tiếp điểm cuối API lập lịch tự động để nhận kết quả cấu trúc JSON thay vì tải lại giao diện HTML.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Tiến trình lập lịch khác đang giữ khóa tư vấn cơ sở dữ liệu: hệ thống từ chối chạy chồng lấn để tránh tạo lịch trùng lặp.
  - Không có sinh viên nào đủ điều kiện bảo vệ hoặc thiếu tối thiểu 3 giảng viên không xung đột hướng dẫn cho một lô: thuật toán dừng ghép cho lô đó và để lại sinh viên chưa có lịch.
  - Xếp lịch thủ công cho sinh viên chưa đủ điều kiện hành chính hoặc bị trùng giờ/phòng thi: bị từ chối ở tầng ứng dụng.
  - Xóa/hủy lịch trên màn hình quản lý bảo vệ không qua GET: đã chuyển sang POST kèm xác thực CSRF tập trung (`CsrfManager::validateToken()`), từ chối yêu cầu sai/thiếu token ở HTTP 403.
  - Chạy kịch bản dòng lệnh tự động hóa cũ trên hệ thống: lỗi SQL do câu lệnh chèn vào bảng lịch bỏ sót các cột bắt buộc (loại chương trình đào tạo, khung giờ bảo vệ và vai trò thành viên hội đồng) và truyền sai cấu trúc mảng khung giờ cho bộ lập lịch.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Do thuật toán không thực hiện quay lui (backtracking), khi thứ tự sinh viên đầu vào gây nghẽn ở bước chọn giảng viên không hướng dẫn, hệ thống không hoán đổi lại tổ hợp sinh viên ở các lô trước đó để tìm nghiệm tối ưu hơn, cũng không xuất cảnh báo chi tiết nguyên nhân từng sinh viên bị bỏ sót.

**k. Quy tắc nghiệp vụ**
- `BR-G10-06`: Một ca bảo vệ tự động theo buổi chứa tối đa 4 sinh viên trong cùng phòng với thời lượng mỗi sinh viên là 45 phút.
- `BR-G10-07`: Trong mỗi lô 4 sinh viên, 3 thành viên hội đồng (Chủ tịch, Thư ký, Phản biện) không được là giảng viên hướng dẫn của bất kỳ sinh viên nào trong lô đó và không được bận ở hội đồng khác trong cùng ngày và buổi (Sáng hoặc Chiều).
- `BR-G10-08`: Mọi lịch bảo vệ mới lập ra phải mang trạng thái phê duyệt ban đầu là chờ duyệt (`pending`), chưa có hiệu lực công bố chính thức cho tới khi Trưởng khoa thông qua.
- `BR-G10-09`: Tiến trình chạy lập lịch tự động bắt buộc tuần tự hóa thông qua khóa tư vấn cấp cơ sở dữ liệu.
- *Nhận xét sự không nhất quán trong mã nguồn*: Tên lớp và tài liệu mô tả đây là thuật toán CSP (Constraint Satisfaction Problem), nhưng mã thực thi chỉ là giải thuật tham lam một lượt không quay lui và không lan truyền ràng buộc. Ngoài ra, đường dẫn đính kèm trong thông báo sinh viên từ trang điều phối bị gán cứng thành chuỗi `'task'` không trỏ về màn hình lịch bảo vệ.

**l. Dữ liệu đầu ra**
- Tập bản ghi lịch bảo vệ và phân công hội đồng ở trạng thái chờ Trưởng khoa phê duyệt, gồm mã sinh viên, hội đồng, phòng thi, ngày và giờ bảo vệ.
- Tóm tắt số lượng sinh viên đã xếp được và danh sách/số lượng chưa xếp được.

**m. Điều kiện sau**
- **Khi thành công**: Các bản ghi lịch mới xuất hiện trong danh sách chờ duyệt của Trưởng khoa; khóa tư vấn cơ sở dữ liệu được giải phóng.
- **Khi thất bại**: Giao dịch hoàn tác, lịch bảo vệ không bị lưu dở dang và khóa tư vấn được giải phóng.

**n. Dữ liệu liên quan**
- Bảng `defenses` (PK: `id`; FK: `registration_id` -> `registrations.id`, `council_id` -> `councils.id`): Lưu lịch bảo vệ chuẩn kèm trường phòng, ngày giờ, trạng thái và trạng thái phê duyệt của Trưởng khoa.
- Bảng `defense_schedules` (PK: `id`; FK: `registration_id` -> `registrations.id`, `council_id` -> `defense_councils.id`) và `defense_councils` / `defense_council_members`: Bảng lịch/hội đồng song song theo thiết kế thay thế, đồng thời là đích ghi của kịch bản dòng lệnh cũ bị lệch cột bắt buộc.
- Bảng `councils`, `council_members`, `council_assignments`: Lưu cấu trúc hội đồng và phân công sinh viên tương ứng.
- Bảng `registrations` và `notifications`: Lấy danh sách đầu vào đủ điều kiện và lưu thông báo gửi sinh viên.

**o. Mối liên hệ với các chức năng khác**
- Nhận đầu vào sinh viên đạt chuẩn từ `FN-G10-01` và danh sách giảng viên/hội đồng từ `FN-G10-02`.
- Chuyển lịch dự thảo sang `FN-G10-04` để Trưởng khoa phê duyệt và công bố ở `FN-G10-05`.

**p. Kỹ thuật triển khai**
- Áp dụng bộ lập lịch miền thuần PHP thực thi giải thuật ghép lô tham lam tất định (deterministic greedy batching) đi qua bộ điều hợp hạ tầng để đọc dữ liệu khả dụng.
- Sử dụng cơ chế khóa tư vấn định danh phiên lập lịch của hệ quản trị cơ sở dữ liệu kết hợp giao dịch lưu hàng loạt nhằm tránh trùng phòng và trùng lịch giảng viên khi gửi đồng thời.
- Vẫn còn tồn tại lớp dịch vụ điều phối cũ và kịch bản dòng lệnh bị phân mảnh khỏi mô-đun chính tắc.

**q. Ý nghĩa thực tiễn**
- Rút ngắn thời gian sắp xếp lịch bảo vệ cho hàng trăm sinh viên cuối khóa, hạn chế sai sót trùng lịch giảng viên hoặc xếp nhầm CBHD làm phản biện; tuy nhiên cần hiểu đúng bản chất tham lam để kiểm tra lại các ca bị sót.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Các luồng lập lịch tự động qua cầu nối mô-đun, API và lập lịch/hủy thủ công hoạt động được với khóa tư vấn đồng thời, kiểm tra ràng buộc cơ bản và đã chuẩn hóa hủy lịch qua POST kèm CSRF (P0). Tuy nhiên chức năng vẫn còn nhiều hạn chế nghiêm trọng cần khắc phục: thuật toán thực chất là heuristic tham lam một lượt không quay lui (lệch với mô tả CSP), thông báo gửi sinh viên từ giao diện lập lịch gán sai chuỗi đường dẫn đích (`'task'`), và kịch bản dòng lệnh tự động hóa cũ không tương thích lược đồ chuẩn lẫn định dạng đầu vào.

**s. Bằng chứng mã nguồn**
- Giao diện & API & Script:
  - `src/admin/council-scheduler.php` (L1–L198; L49–L51 gọi `NotificationService::send(..., 'task')` sau khi khai báo biến không dùng `$link = "student/defense_schedule.php"`).
  - `src/admin/auto_schedule_gen.php` (L1–L29), `src/api/defense/auto_schedule.php` (L1–L67).
  - `src/admin/defense.php` (thao tác hủy lịch đã chuyển sang POST kèm `CsrfManager::validateToken()` và `CsrfManager::getFieldHtml()`, xác minh qua `test_p0_p1_p2_remediation.php` và `test_p1_csrf_matrix.php`).
  - `src/scripts/automate_defense_scheduling.php` (L1–L82; bị chặn HTTP 404 ngoài CLI; xóa và chèn `defense_councils`/`council_members`/`defense_schedules` thiếu cột NOT NULL `program_type`, `time_slot`, `council_members.role` và truyền cấu trúc `$timeSlots` không tương thích).
- Cầu nối & Ứng dụng & Miền & Hạ tầng & Dịch vụ cũ:
  - `src/modules/Defense/Presentation/DefenseBridge.php` (`batchAutoSchedule()`, `scheduleDefense()`, `cancelDefense()`).
  - `src/modules/Defense/Domain/CspSchedulePlanner.php` (L1–L103; `plan()` L19–L102 giải thuật tham lam chia lô 4 sinh viên/buổi/phòng với 2 ngày mặc định và 3 phòng mặc định).
  - `src/modules/Defense/Infrastructure/CspSchedulerAdapter.php` (khóa tư vấn `DEFENSE_SCHEDULE_LOCK`).
  - `src/modules/Defense/Application/BatchAutoSchedule.php`, `ScheduleDefense.php`, `PersistScheduledDefenses.php`, `CancelDefense.php`.
  - `src/services/CouncilScheduler.php` (L1–L87).
- Kiểm thử liên quan: `src/tests/test_scheduler.php` (L1–L56), `src/tests/test_defense_module.php` (L1–L748), `src/tests/test_qa0_concurrency_race.php`.

---

### 8.4. Trưởng khoa phê duyệt nghị quyết lịch bảo vệ và phát hành mã phê duyệt

**a. Mã chức năng**
- Mã chính: `FN-G10-04`
- Các chức năng con:
  - `FN-G10-04.1`: Rà soát danh sách lịch bảo vệ đang ở trạng thái chờ phê duyệt của Khoa.
  - `FN-G10-04.2`: Phê duyệt nghị quyết lịch bảo vệ và sinh mã phê duyệt định danh cho phiên bảo vệ.
  - `FN-G10-04.3`: Từ chối lịch bảo vệ dự thảo để Quản trị viên điều chỉnh lại.

**b. Mô tả chức năng**
Chức năng đóng vai trò cổng thẩm quyền học vụ cuối cùng trước khi lịch bảo vệ chính thức có hiệu lực: Trưởng khoa xem xét các lịch bảo vệ đang chờ duyệt (`pending`), phê duyệt để cấp mã xác thực phê duyệt nội bộ và kích hoạt phát thông báo tới các bên liên quan, hoặc từ chối lịch chưa đạt yêu cầu.

**c. Mục đích**
- Xác lập thẩm quyền của Trưởng khoa đối với nghị quyết hội đồng và lịch bảo vệ chính thức.
- Tách bạch rõ giữa lịch dự thảo do Quản trị viên/Thư ký tạo với lịch đã được lãnh đạo Khoa chuẩn y.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Trưởng khoa (Dean) — xem xét và thực hiện hành động phê duyệt hoặc từ chối lịch bảo vệ.
- **Tác nhân phụ**:
  - Quản trị viên / Thư ký hội đồng — người soạn thảo lịch bảo vệ và tiếp nhận kết quả nếu bị từ chối.
  - Sinh viên, Giảng viên hướng dẫn và Thành viên hội đồng — đối tượng nhận thông báo sau khi lịch được phê duyệt.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập với vai trò Trưởng khoa (hoặc vai trò quản lý được phép theo quy định).
- Phiên bảo vệ đang tồn tại và ở trạng thái chờ phê duyệt từ phía Khoa.
- Yêu cầu POST phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã lịch/phiên bảo vệ | Số nguyên | Có | Biểu mẫu giao diện Trưởng khoa | Lớn hơn 0; thuộc phiên bảo vệ hợp lệ | Xác định phiên bảo vệ được phê duyệt hoặc từ chối |
| Hành động phê duyệt | Chuỗi ký tự | Có | Biểu mẫu hành động | Phê duyệt hoặc từ chối | Xác định hướng chuyển trạng thái phê duyệt của Trưởng khoa |
| Ghi chú/lý do từ chối | Chuỗi ký tự | Không | Hộp thoại nhập phía trình duyệt | Có thu thập trên giao diện khi từ chối nhưng không được xử lý lưu ở máy chủ | Lý do đề nghị sửa lịch (hiện bị bỏ qua tại tầng xử lý PHP) |

**g. Quy trình nghiệp vụ**
1. Trưởng khoa mở trang quản lý phê duyệt lịch bảo vệ; hệ thống hiển thị các phiên bảo vệ kèm thông tin sinh viên, đề tài, hội đồng, phòng, giờ thi và trạng thái phê duyệt.
2. Khi Trưởng khoa chọn phê duyệt (`FN-G10-04.2`), tầng ứng dụng xác thực vai trò, kiểm tra phiên bảo vệ hợp lệ trong giao dịch và gọi bộ điều hợp phát hành mã xác thực phê duyệt.
3. Bộ điều hợp phát hành một chuỗi mã mờ (Opaque Approval Token theo định dạng cố định gồm tiền tố chữ, 8 ký tự thập lục phân ngẫu nhiên và dấu thời gian) gán vào bản ghi phiên bảo vệ, đồng thời chuyển trạng thái phê duyệt sang đã duyệt. Dù vậy, trên một số nút giao diện Khoa vẫn hiển thị cụm từ "Ký Số Phê Duyệt" khiến dễ hiểu nhầm đây là chữ ký số mật mã học.
4. Sau khi giao dịch cơ sở dữ liệu kết thúc thành công, ca sử dụng gọi dịch vụ thông báo bảo vệ trong khối bắt ngoại lệ an toàn: dịch vụ gửi email tới sinh viên trước, nhưng ngay sau đó gọi nhầm một hàm thông báo toàn cục chưa từng được định nghĩa trong hệ thống. Lỗi này bị khối bắt ngoại lệ nuốt âm thầm khiến luồng gửi email và thông báo tới Giảng viên hướng dẫn cũng như toàn bộ thành viên hội đồng phía sau bị ngắt ngang và không bao giờ chạy tới.
5. Khi Trưởng khoa nhấn từ chối (`FN-G10-04.3`), mã kịch bản trình duyệt bật hộp thoại yêu cầu nhập lý do từ chối và gửi biểu mẫu lên máy chủ, nhưng tầng xử lý phía máy chủ không đọc hoặc lưu trường ghi chú này vào cơ sở dữ liệu mà chỉ đổi trạng thái sang bị từ chối.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Trưởng khoa | Truy cập giao diện phê duyệt lịch bảo vệ | Liệt kê danh sách các phiên bảo vệ kèm trạng thái chờ duyệt, đã duyệt hoặc từ chối |
| 2 | Trưởng khoa | Nhấn phê duyệt một phiên bảo vệ | Kiểm tra phân quyền và CSRF, sinh mã token phê duyệt nội bộ dạng chuỗi mờ có dấu thời gian, cập nhật trạng thái đã duyệt |
| 3 | Hệ thống | Kích hoạt phát thông báo hậu phê duyệt | Gửi email cho sinh viên thành công, sau đó gặp lỗi gọi hàm thông báo chưa định nghĩa nên dừng sớm và bỏ sót toàn bộ email/thông báo gửi CBHD và hội đồng |
| 4 | Trưởng khoa | Nhấn từ chối lịch và nhập ghi chú lý do | Cập nhật trạng thái phiên bảo vệ sang bị từ chối (không lưu nội dung ghi chú từ chối) |

**i. Luồng thay thế**
- **Phê duyệt đồng loạt hoặc qua trang quản lý thành phần hội đồng**: Trưởng khoa có thể thao tác phê duyệt trực tiếp từ màn hình quản lý hội đồng bên cạnh màn hình quản lý lịch bảo vệ.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Lỗi thực thi hàm thông báo chưa định nghĩa ngay sau bước gửi thư cho sinh viên: khiến quá trình gửi email/thông báo cho CBHD và Chủ tịch, Thư ký, Phản biện, Ủy viên bị hủy bỏ giữa chừng; do được bọc trong cơ chế nuốt ngoại lệ để bảo toàn giao dịch phê duyệt nên người dùng không thấy báo lỗi trên giao diện.
  - Phiên bảo vệ không tồn tại hoặc không thuộc quyền xử lý của Trưởng khoa: bị từ chối cập nhật và hoàn tác giao dịch.
  - Lý do từ chối do Trưởng khoa nhập bị mất sau khi gửi biểu mẫu vì tầng máy chủ bỏ qua trường ghi chú.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Hệ thống không kiểm tra chữ ký mật mã học hay lưu vết chứng chỉ PKI đối với mã phê duyệt phát hành; nếu khóa chuỗi mờ bị thay đổi trực tiếp trong cơ sở dữ liệu thì không có cơ chế xác minh lại độc lập ở tầng Trust.

**k. Quy tắc nghiệp vụ**
- `BR-G10-10`: Chỉ vai trò Trưởng khoa (và quyền điều hành tương ứng theo quy định cài đặt) mới được phép phát hành mã phê duyệt và chuyển trạng thái lịch từ chờ duyệt sang đã duyệt.
- `BR-G10-11`: Mã phê duyệt lịch bảo vệ là mã token mờ định danh giao dịch phê duyệt tại thời điểm xác nhận, không thay thế chứng chỉ chữ ký số hay dấu thời gian TSA của phân hệ Tin cậy.
- `BR-G10-12`: Thất bại ở bước gửi thông báo hậu phê duyệt không được phép làm hoàn tác trạng thái lịch đã phê duyệt.
- *Nhận xét sự không nhất quán trong mã nguồn*: Tài liệu thiết kế và nhãn nút giao diện Khoa mô tả cơ chế này gần với "ký số", nhưng thực tế chỉ là sinh token chuỗi mờ; lỗi gọi hàm chưa định nghĩa trong dịch vụ thông báo làm đứt gãy thông báo tới toàn bộ giảng viên và hội đồng sau khi phê duyệt.

**l. Dữ liệu đầu ra**
- Trạng thái phê duyệt mới (`approved` hoặc `rejected`) và mã phê duyệt nội bộ lưu trên phiên bảo vệ.
- Thư điện tử xác nhận lịch bảo vệ gửi riêng tới sinh viên (bị thiếu email/thông báo cho CBHD và hội đồng do lỗi hàm).

**m. Điều kiện sau**
- **Khi thành công**: Lịch bảo vệ mang trạng thái đã duyệt, đủ điều kiện hiển thị chính thức trên cổng Giảng viên và xuất hiện mã phê duyệt.
- **Khi thất bại**: Trạng thái phê duyệt giữ nguyên như trước khi thao tác; các trường hợp lỗi gửi thông báo không làm hỏng trạng thái đã duyệt đã lưu.

**n. Dữ liệu liên quan**
- Bảng `defenses` (PK: `id`; FK: `registration_id` -> `registrations.id`, `council_id` -> `councils.id`): Lưu trạng thái phê duyệt của Trưởng khoa, mã phê duyệt và thời điểm phê duyệt.
- Bảng `registrations` (PK: `id`) và `users` (PK: `id`): Truy xuất thông tin email sinh viên và giảng viên phục vụ phát thông báo.
- Bảng `notifications` (PK: `id`; FK: `user_id` -> `users.id`): Bảng đích dự kiến ghi nhận thông báo nội bộ (hiện không nhận được bản ghi từ luồng này do lỗi gọi hàm).

**o. Mối liên hệ với các chức năng khác**
- Nhận dữ liệu lịch chờ duyệt từ `FN-G10-03`.
- Quyết định trạng thái hiển thị hợp lệ cho Giảng viên ở `FN-G10-02` và Sinh viên ở `FN-G10-05`.
- Liên kết ngữ cảnh với Nhóm 17 (Quản lý thông báo) tại điểm gọi gửi email/thông báo bị lỗi.

**p. Kỹ thuật triển khai**
- Tách biệt logic sinh mã phê duyệt qua cổng giao tiếp sang bộ điều hợp token mờ tạo chuỗi ngẫu nhiên mật mã học kết hợp dấu thời gian.
- Áp dụng mẫu chịu lỗi không lan truyền cho kênh thông báo hậu phê duyệt (bao bọc ngoại lệ sau khi chốt dữ liệu phê duyệt), nhưng tồn tại lỗi lập trình gọi sai tên hàm toàn cục bên trong dịch vụ gửi thông báo.

**q. Ý nghĩa thực tiễn**
- Đảm bảo quy trình kiểm soát chất lượng cấp Khoa trước khi công bố lịch bảo vệ chính thức, nhưng lỗi mất thông báo cho giảng viên và thành viên hội đồng có nguy cơ làm giảng viên không biết lịch chấm bảo vệ nếu không tự tra cứu thủ công.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Quy trình duyệt/từ chối lịch bảo vệ của Trưởng khoa và sinh mã token phê duyệt nội bộ chạy được và lưu trạng thái chính xác. Tuy nhiên tồn tại hai lỗi chức năng thực tế: (1) dịch vụ gửi thông báo hậu phê duyệt gọi hàm chưa được định nghĩa ngay sau khi gửi email cho sinh viên nên âm thầm làm rơi toàn bộ thông báo/email gửi giảng viên hướng dẫn và thành viên hội đồng; (2) thao tác từ chối thu thập ghi chú trên trình duyệt nhưng máy chủ bỏ qua không lưu; đồng thời giao diện vẫn hiển thị thuật ngữ "Ký Số Phê Duyệt" cho cơ chế token chuỗi mờ.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint: `src/dean/manage_schedules.php` (L1–L176; L159–L173 JavaScript nhắc nhập `comment` khi từ chối nhưng PHP không đọc `$_POST['comment']`), `src/dean/committees.php` (L151, L288 nhãn "Ký Số Phê Duyệt").
- Ứng dụng & Hạ tầng & Dịch vụ:
  - `src/modules/Defense/Application/ApproveDefenseResolution.php` (L81–L86 bọc lệnh gọi `DefenseService::sendNotifications()` trong khối `try/catch (\Throwable $e)`).
  - `src/modules/Defense/Infrastructure/OpaqueApprovalTokenAdapter.php` (L18–L23 sinh định dạng `SIG-<8HEX>-<YYYYMMDDHHIISS>`).
  - `src/services/DefenseService.php` (L1–L118; L63 gửi email sinh viên, L66/L87/L111 gọi hàm chưa định nghĩa `sendNotification(...)` gây ném `\Error` làm ngắt ngang trước khi tới L70 gửi email CBHD và L92 gửi email thành viên hội đồng).
- Kiểm thử liên quan: `src/tests/test_defense_module.php`, `src/tests/test_defense_notifications_contract.php`, `src/tests/test_m75_final_readiness.php` (L155 kiểm tra đọc mã nguồn `ApproveDefenseResolution`).

---

### 8.5. Công bố lịch bảo vệ và quản lý biên bản hội đồng

**a. Mã chức năng**
- Mã chính: `FN-G10-05`
- Các chức năng con:
  - `FN-G10-05.1`: Sinh viên xem lịch bảo vệ, địa điểm, danh sách thành viên hội đồng và tải tệp nghị quyết có phân quyền.
  - `FN-G10-05.2`: Quản trị viên / Thư ký quản lý danh sách biên bản hội đồng bảo vệ.
  - `FN-G10-05.3`: Trình soạn thảo biên bản hội đồng ngoại tuyến/di sản.

**b. Mô tả chức năng**
Chức năng phục vụ giai đoạn công bố thông tin bảo vệ tới sinh viên (thời gian, phòng thi, danh sách hội đồng, tài liệu nghị quyết nếu có) và cung cấp công cụ cho Thư ký/Quản trị viên theo dõi tình trạng biên bản chấm bảo vệ của các hội đồng sau khi hoặc trong khi phiên bảo vệ diễn ra.

**c. Mục đích**
- Giúp sinh viên tiếp cận đầy đủ thông tin về buổi bảo vệ và tải các tệp nghị quyết đính kèm một cách an toàn theo đúng quyền sở hữu hồ sơ.
- Cung cấp đầu mối tập trung để Thư ký hội đồng theo dõi tiến độ hoàn thiện biên bản hội đồng bảo vệ.

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Sinh viên (Student) — tra cứu lịch bảo vệ cá nhân và tải tệp nghị quyết liên quan.
  - Quản trị viên / Thư ký hội đồng — theo dõi và quản lý trạng thái biên bản hội đồng.
- **Tác nhân phụ**:
  - Giảng viên (Lecturer) — người lập hoặc nhập thông tin biên bản/đánh giá tại phân hệ Đánh giá.
  - Trưởng khoa (Dean) — xem tổng quan và phê duyệt lịch trước khi công bố.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò hợp lệ (Sinh viên tại cổng tra cứu lịch; Quản trị viên, Thư ký, Trưởng khoa tại cổng quản lý biên bản).
- Đã có dữ liệu phiên bảo vệ và phân công hội đồng trong cơ sở dữ liệu.
- Để tải tệp nghị quyết bảo vệ, người yêu cầu phải có thẩm quyền truy cập đối với hồ sơ đăng ký gắn với tệp đó.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã người dùng hiện tại | Số nguyên | Có | Phiên đăng nhập xác thực | Khớp với vai trò sinh viên hoặc cán bộ quản lý | Lọc đúng lịch bảo vệ của sinh viên hoặc xác thực quyền xem biên bản |
| Tên tệp nghị quyết cần tải | Chuỗi ký tự | Có (khi tải tệp) | Tham số truy vấn khi tải xuống | Phải khớp chính xác tệp nghị quyết lưu trên hồ sơ và người tải có quyền hợp lệ | Xác định tài liệu nghị quyết cần cấp phép tải |
| Mã đăng ký / Mã biên bản | Số nguyên | Không (tùy thao tác) | Tham số đường dẫn từ danh sách biên bản | Tồn tại hồ sơ tương ứng | Chuyển tiếp tới trang nhập/xem biên bản |

**g. Quy trình nghiệp vụ**
1. Khi sinh viên mở trang lịch bảo vệ (`FN-G10-05.1`), hệ thống truy vấn dữ liệu phiên bảo vệ, phòng thi, ngày giờ và các thành viên hội đồng tương ứng với hồ sơ của sinh viên. Tuy nhiên, truy vấn ở trang sinh viên hiện **bỏ sót điều kiện lọc trạng thái phê duyệt của Trưởng khoa**, dẫn đến nguy cơ hiển thị cả lịch nháp đang chờ duyệt trái với quy tắc nghiệp vụ; đồng thời chỉ lọc trạng thái đăng ký đang duyệt nên có thể ẩn lịch khi hồ sơ đã chuyển sang đang thực hiện hoặc đã hoàn tất.
2. Khi sinh viên hoặc cán bộ tải tệp nghị quyết bảo vệ qua điểm tải chung, tầng ứng dụng kiểm tra đối chiếu khớp chính xác tên tệp trên bản ghi đăng ký theo cơ chế mặc định từ chối (fail-closed) và kiểm tra quyền sở hữu/phạm vi hội đồng trước khi xuất tệp.
3. Khi Quản trị viên, Thư ký hoặc Trưởng khoa mở trang quản lý biên bản (`FN-G10-05.2`), hệ thống liệt kê danh sách các phiên bảo vệ và trạng thái biên bản. Tuy nhiên, liên kết thao tác trên danh sách lại trỏ thẳng sang trang biểu mẫu chấm điểm của Giảng viên — nơi kiểm tra nghiêm ngặt vai trò giảng viên sở hữu hội đồng và lập tức trả về lỗi cấm truy cập 403 đối với Quản trị viên, Thư ký và Trưởng khoa; tương tự, liên kết biên bản từ trang quản lý bảo vệ cũng trỏ sang trang tài liệu đánh giá vốn hiện đang khóa luồng biên bản ở trạng thái lỗi 403.
4. Trình soạn thảo biên bản chuyên biệt cũ (`FN-G10-05.3`) hiện đã bị khóa truy cập từ trình duyệt (trả lỗi không tìm thấy 404 ngoài môi trường dòng lệnh) và cấu hình gửi dữ liệu tới một tệp đích không hề tồn tại trên hệ thống.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Truy cập trang xem lịch bảo vệ | Truy vấn và hiển thị ngày giờ, phòng thi, hội đồng (hiện chưa lọc trạng thái Trưởng khoa đã duyệt) |
| 2 | Sinh viên / Cán bộ | Yêu cầu tải tệp nghị quyết bảo vệ | Ủy quyền kiểm tra phân quyền fail-closed và đối chiếu tên tệp chính xác, trả luồng tệp nếu hợp lệ |
| 3 | Quản trị viên / Thư ký | Mở trang quản lý biên bản hội đồng | Hiển thị bảng danh sách phiên bảo vệ và biên bản; khi nhấn vào liên kết xem/lập biên bản sẽ bị từ chối truy cập 403 do trỏ vào cổng giảng viên hoặc luồng đang bị khóa |

**i. Luồng thay thế**
- **Xem thông tin hội đồng từ phía Giảng viên**: Giảng viên xem danh sách bảo vệ qua cổng hội đồng riêng có áp dụng bộ lọc chỉ lấy các lịch đã được Trưởng khoa phê duyệt.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Tải tệp nghị quyết với tên tệp sai lệch hoặc người dùng không thuộc hồ sơ/hội đồng: hệ thống từ chối truy cập theo cơ chế fail-closed.
  - Quản trị viên, Thư ký hoặc Trưởng khoa bấm liên kết xem/sửa biên bản từ trang quản lý biên bản hoặc trang bảo vệ: bị chặn với mã lỗi HTTP 403 do lỗi phạm vi đối tượng hoặc chính sách đánh giá đang chờ xác lập.
  - Truy cập trực tiếp trình soạn thảo biên bản qua trình duyệt web: bị từ chối với mã HTTP 404 do có rào chặn chỉ cho phép dòng lệnh; nếu gửi biểu mẫu từ trình soạn thảo này sẽ trỏ vào đường dẫn đích không tồn tại.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Trang lịch bảo vệ của sinh viên không kiểm tra điều kiện lịch đã được Trưởng khoa phê duyệt trước khi hiển thị ra giao diện, vi phạm ranh giới bảo mật lịch dự thảo.

**k. Quy tắc nghiệp vụ**
- `BR-G10-13`: Lịch bảo vệ chỉ được công bố chính thức cho sinh viên khi trạng thái phê duyệt của Trưởng khoa là đã duyệt (`INV-DEF-05`). (Quy tắc này đang bị vi phạm ở trang sinh viên).
- `BR-G10-14`: Tải tệp nghị quyết bảo vệ phải tuân thủ kiểm tra phân quyền nghiêm ngặt (fail-closed) và đối chiếu khớp chính xác định danh tệp gắn trên hồ sơ.
- *Nhận xét sự không nhất quán trong mã nguồn*: Trong khi cổng Giảng viên tuân thủ lọc chỉ hiện lịch đã duyệt thì cổng Sinh viên lại bỏ sót điều kiện này. Toàn bộ các đường dẫn thao tác biên bản từ trang quản lý biên bản và trang bảo vệ đang bị gãy do trỏ vào cổng chấm điểm của giảng viên hoặc luồng biên bản đã bị khóa ở phân hệ Đánh giá, còn trình soạn thảo biên bản cũ đã bị vô hiệu hóa trên web và thiếu tệp nhận lưu.

**l. Dữ liệu đầu ra**
- Thông tin hiển thị lịch bảo vệ cho sinh viên (ngày, khung giờ, phòng, thành phần hội đồng).
- Tệp nghị quyết tải xuống hợp lệ nếu được cấp phép.
- Bảng liệt kê danh sách phiên bảo vệ ở màn hình quản lý biên bản.

**m. Điều kiện sau**
- **Khi thành công**: Sinh viên nắm được thông tin bảo vệ hoặc tải được tệp nghị quyết hợp lệ; Thư ký xem được danh sách tổng quan các phiên bảo vệ.
- **Khi thất bại**: Người dùng không có quyền tải tệp bị chặn hoàn toàn; các liên kết thao tác biên bản dẫn tới lỗi phân quyền 403 hoặc trang không tồn tại 404.

**n. Dữ liệu liên quan**
- Bảng `defenses` (PK: `id`; FK: `registration_id` -> `registrations.id`, `council_id` -> `councils.id`): Lưu thông tin ngày, giờ, phòng thi và cờ phê duyệt của Trưởng khoa.
- Bảng `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`): Lưu cột `resolution_file` phục vụ cấp quyền tải nghị quyết và trạng thái hồ sơ.
- Bảng `councils` (PK: `id`) và `council_members` (PK: `id`; FK: `council_id`, `lecturer_id`): Cung cấp danh sách thành viên hội đồng cho sinh viên.
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id`): Liên quan gián tiếp qua liên kết biên bản đang bị khóa sang phân hệ Đánh giá.

**o. Mối liên hệ với các chức năng khác**
- Công bố đầu ra lịch bảo vệ từ `FN-G10-03` và `FN-G10-04`.
- Kết nối sang `FN-G11-01` (Biểu mẫu chấm điểm và biên bản hội đồng) — nơi hiện đang gây lỗi 403 do xung đột thẩm quyền vai trò và trạng thái khóa chính sách.
- Liên quan tới phân hệ Nộp bài/Tải tệp chung (Nhóm 08) qua cổng tải xuống có kiểm soát.

**p. Kỹ thuật triển khai**
- Cổng tải tệp nghị quyết sử dụng ca sử dụng phân quyền fail-closed qua lớp cầu nối bảo vệ, đối chiếu chính xác tên tệp từ cơ sở dữ liệu trước khi đọc từ hệ thống lưu trữ.
- Giao diện sinh viên và danh sách biên bản truy vấn SQL trực tiếp thông qua hàm truy vấn toàn cục thay vì đi qua dịch vụ đọc chuyên biệt có áp dụng đầy đủ bất biến miền.

**q. Ý nghĩa thực tiễn**
- Đảm bảo tính minh bạch cho sinh viên theo dõi lịch thi và lưu trữ biên bản hội đồng, nhưng các điểm gãy liên kết biên bản và thiếu bộ lọc duyệt lịch phía sinh viên cần được vá ngay để vận hành trọn vẹn trên thực tế.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Việc phân quyền tải tệp nghị quyết và hiển thị danh sách lịch bảo vệ/danh sách quản lý biên bản đã triển khai. Tuy nhiên chức năng tồn tại các lỗi nghiêm trọng trong vận hành thực tế: (1) trang lịch bảo vệ của sinh viên chưa lọc điều kiện Trưởng khoa đã duyệt (`INV-DEF-05`) và bỏ sót hồ sơ đã chuyển sang đang thực hiện hoặc hoàn tất; (2) liên kết mở biên bản từ màn hình quản lý biên bản và màn hình bảo vệ trỏ vào đường dẫn của giảng viên hoặc luồng biên bản đang bị khóa dẫn đến lỗi 403; (3) trình soạn thảo biên bản cũ bị khóa trên HTTP (404) và trỏ lưu tới tệp không tồn tại.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/student/defense-schedule.php` (L1–L277; L22–L27 truy vấn `defenses` thiếu điều kiện `dean_approval_status = 'approved'` và chỉ lọc `r.status = 'approved'`).
  - `src/admin/minutes_management.php` (L1–L181; L152 tạo liên kết `../lecturer/grading_form.php?reg_id=...` gây lỗi 403 `OBJECT_SCOPE_DENIED` khi Quản trị viên/Thư ký/Trưởng khoa truy cập).
  - `src/admin/defense.php` (L225 liên kết tới `../lecturer/assessment_document.php?reg_id=...` mặc định loại `MINUTES` bị chặn 403 / `POLICY_PENDING`).
  - `src/ck_editor_minutes.php` (L1–L209; rào chặn chỉ cho CLI trả HTTP 404 trên web và form gửi tới `save_minutes.php` không tồn tại trên đĩa).
  - `src/download.php` (L1–L150+ gọi `DefenseBridge::authorizeFileDownload()`).
- Cầu nối & Ứng dụng & Hạ tầng:
  - `src/modules/Defense/Presentation/DefenseBridge.php` (`authorizeFileDownload()`).
  - `src/modules/Defense/Application/AuthorizeDefenseFileDownload.php`.
- Kiểm thử liên quan: `src/tests/test_defense_module.php`, `src/tests/test_council_document_flow.php`, `src/tests/test_council_document_complete.php`, `src/tests/test_council_xss_view_offline.php`.

---

## Tổng kết Nhóm 10

### Bảng tổng hợp chức năng

| Mã chức năng | Tên chức năng | Số chức năng con | Tác nhân chính | Trạng thái triển khai |
| :--- | :--- | :---: | :--- | :--- |
| `FN-G10-01` | Kiểm tra điều kiện bảo vệ hành chính và xác nhận bản mềm hàng loạt | 3 | Quản trị viên / Thư ký / Giáo vụ | Đã triển khai nhưng còn hạn chế |
| `FN-G10-02` | Thành lập hội đồng bảo vệ và Trưởng khoa thẩm định thành phần hội đồng | 3 | Quản trị viên, Trưởng khoa | Đã triển khai nhưng còn hạn chế |
| `FN-G10-03` | Lập lịch bảo vệ tự động và điều phối lịch bảo vệ thủ công | 3 | Quản trị viên / Thư ký | Đã triển khai nhưng còn hạn chế |
| `FN-G10-04` | Trưởng khoa phê duyệt nghị quyết lịch bảo vệ và phát hành mã phê duyệt | 3 | Trưởng khoa | Đã triển khai nhưng còn hạn chế |
| `FN-G10-05` | Công bố lịch bảo vệ và quản lý biên bản hội đồng | 3 | Sinh viên, Quản trị viên / Thư ký | Đã triển khai nhưng còn hạn chế |

- **Tổng số chức năng chính**: 5
- **Tổng số chức năng con**: 15

### Phân bố theo 6 mức trạng thái chuẩn

| Mức trạng thái | Số lượng | Các chức năng |
| :--- | :---: | :--- |
| `Đã triển khai và có bằng chứng hoạt động` | 0 | — |
| `Đã triển khai nhưng còn hạn chế` | 5 | `FN-G10-01`, `FN-G10-02`, `FN-G10-03`, `FN-G10-04`, `FN-G10-05` |
| `Đang triển khai hoặc chưa hoàn chỉnh` | 0 | — |
| `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm` | 0 | — |
| `Được đề xuất nhưng chưa triển khai` | 0 | — |
| `Chưa đủ bằng chứng để xác định` | 0 | — |

### Sai lệch giữa tài liệu, thiết kế và mã nguồn thực tế

| STT | Nội dung tài liệu / thiết kế / thông báo UI | Thực tế trong mã nguồn | Tác động |
| :---: | :--- | :--- | :--- |
| 1 | Tên lớp `CspSchedulePlanner` và `FUNCTION_CATALOG.md` (`FC-010`, `FC-118`) mô tả bộ giải CSP (Constraint Satisfaction Problem). | `CspSchedulePlanner::plan()` thực chất là giải thuật tham lam chia lô tất định 1 lượt (4 SV/buổi/phòng), không có quay lui hay lan truyền ràng buộc AC-3 và âm thầm bỏ lại các ca nghẽn ở cuối hàng đợi. | Có thể bỏ sót sinh viên chưa xếp lịch dù vẫn tồn tại hoán vị hợp lệ khác. |
| 2 | `ApproveDefenseResolution` phát hành "Ký Số Phê Duyệt" (nhãn trên `dean/committees.php`) và gửi thông báo tới toàn bộ các bên liên quan. | `OpaqueApprovalTokenAdapter` chỉ tạo token chuỗi mờ `SIG-...` không dùng mật mã PKI; `DefenseService::sendNotifications()` gọi hàm `sendNotification()` chưa định nghĩa ngay sau email sinh viên khiến toàn bộ email/thông báo cho CBHD và thành viên hội đồng bị nuốt lỗi và không bao giờ gửi đi. | Hiểu nhầm bản chất pháp lý/kỹ thuật của mã phê duyệt và gây mất thông báo lịch bảo vệ tới giảng viên/hội đồng. |
| 3 | Tài liệu đặc tả `INV-DEF-05` quy định chỉ công bố lịch bảo vệ sau khi Trưởng khoa phê duyệt; `admin/council-scheduler.php` dẫn hướng sinh viên tới lịch bảo vệ. | `student/defense-schedule.php` thiếu điều kiện lọc `dean_approval_status = 'approved'`; `admin/council-scheduler.php` truyền chuỗi liên kết sai là `'task'` (và biến nháp `student/defense_schedule.php` viết sai chính tả thiếu dấu gạch nối). | Sinh viên có thể thấy lịch nháp chưa duyệt và liên kết trong thông báo dẫn sai đích. |
| 4 | `admin/minutes_management.php` (`UC-DEF-07`) và `ck_editor_minutes.php` quản lý và soạn thảo biên bản hội đồng. | `minutes_management.php` trỏ liên kết sang `../lecturer/grading_form.php` (bị chặn 403); `admin/defense.php` trỏ sang `assessment_document.php` (bị chặn 403/POLICY_PENDING); `ck_editor_minutes.php` bị khóa HTTP 404 và form nộp tới `save_minutes.php` không tồn tại. | Thư ký và Quản trị viên không thể mở hoặc soạn thảo biên bản hội đồng từ cổng quản trị. |
| 5 | `admin/dashboard_sec.php` hiển thị chức năng nhắc nhở/cảnh báo sinh viên chậm nộp; `admin/defense.php` hỗ trợ hủy lịch an toàn. | `admin/dashboard_sec.php` vẫn xử lý qua GET không CSRF và chỉ ghi `AuditService::log()`, không gửi thư hoặc thông báo; riêng thao tác hủy lịch trên `admin/defense.php` đã được khắc phục chuyển sang POST kèm CSRF (P0). | Cổng quản trị bảo vệ đã vá CSRF; thao tác nhắc nhở ở bảng điều khiển thư ký vẫn còn tồn đọng |
| 6 | Lược đồ chuẩn và kịch bản `scripts/automate_defense_scheduling.php` vận hành đồng bộ. | Lược đồ duy trì song song hai bộ bảng hội đồng (`councils` vs `defense_councils`/`defense_schedules`); `automate_defense_scheduling.php` chèn thiếu cột NOT NULL `program_type`, `time_slot`, `council_members.role` và truyền sai cấu trúc `$timeSlots`. | Kịch bản tự động hóa dòng lệnh cũ bị lỗi SQL khi chạy thực tế. |
