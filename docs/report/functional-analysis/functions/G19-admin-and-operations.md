# Nhóm 19: Quản trị và vận hành

## Tổng quan nhóm chức năng

Nhóm chức năng Quản trị và vận hành cung cấp hạ tầng điều hành kỹ thuật, cấu hình tham số học vụ, xử lý hồ sơ hành chính, theo dõi nhật ký kiểm toán và khả năng quan sát hệ thống (Observability), chẩn đoán sức khỏe dịch vụ, kiểm tra toàn vẹn dữ liệu và tiện ích sao lưu/khôi phục cơ sở dữ liệu an toàn. Nhóm bao gồm năm chức năng chính: (1) Quản trị cấu hình hệ thống, biến môi trường và bàn giao hồ sơ hành chính; (2) Nhật ký kiểm toán hệ thống, ghi log vận hành và nhật ký két bảo mật; (3) Chẩn đoán toàn vẹn cơ sở dữ liệu, dữ liệu mồ côi và bảng điều khiển rà soát đạo văn bị gán nhầm đường dẫn; (4) Giám sát sức khỏe hệ thống (Health Check); và (5) Tiện ích sao lưu, khôi phục cơ sở dữ liệu cùng cơ chế bảo vệ thao tác phá hủy.

Khảo sát trực tiếp mã nguồn cho thấy tầng vận hành kỹ thuật (đặc biệt là bộ định danh truy vết yêu cầu, xử lý ngoại lệ an toàn, điểm cuối kiểm tra sức khỏe và bộ bảo vệ CLI/môi trường thử nghiệm) đã được đầu tư bài bản kèm bộ kiểm thử sẵn sàng vận hành. Đáng chú ý, dịch vụ ghi nhật ký kiểm toán đã được cập nhật xử lý giá trị mã người dùng không hợp lệ thành `NULL` nhằm tuân thủ khóa ngoại xóa mềm của bảng nhật ký kiểm toán. Ngược lại, vẫn tồn tại một số sai lệch nghiêm trọng như tình trạng gán hàng loạt tham số POST không lọc danh sách cho phép tại trang cài đặt, đường dẫn kiểm tra sức khỏe thư mục tải lên gây dương tính giả trong container, bảng nhật ký két bảo mật không có bất kỳ luồng ghi nào, và sự tách rời giữa mô tả danh mục chức năng toàn vẹn CSDL với màn hình thực tế đang phục vụ quét đạo văn bằng trí tuệ nhân tạo.

---

## Đặc tả chi tiết các chức năng

### 8.1. Quản trị cấu hình hệ thống, biến môi trường và bàn giao hồ sơ hành chính

**a. Mã chức năng**
- `FN-G19-01`: Quản trị cấu hình hệ thống, biến môi trường và bàn giao hồ sơ hành chính
  - `FN-G19-01.1`: Cấu hình tham số vận hành học vụ và đồng bộ hạn đợt đăng ký
  - `FN-G19-01.2`: Nạp và phân giải cấu hình biến môi trường hệ thống đa tầng
  - `FN-G19-01.3`: Trung tâm quản trị hành chính tiếp nhận bản mềm, bản cứng và nâng điều kiện bảo vệ

**b. Mô tả chức năng**
Chức năng bao gồm ba phần liên quan tới quản trị vận hành: (1) màn hình cài đặt hệ thống cho phép Quản trị viên hoặc Thư ký khoa cập nhật hạn đăng ký, hạn nộp đề cương, hạn nộp mã nguồn cuối, giới hạn sĩ số giảng viên mặc định và tham số vận hành trong bảng cấu hình hệ thống đồng thời đồng bộ hạn đợt hiện hành; (2) lớp nạp biến môi trường từ tệp cấu hình ẩn sang không gian cấu hình ứng dụng; và (3) trung tâm hành chính hỗ trợ Thư ký, Quản trị viên và Trưởng khoa đánh dấu đã nhận bản mềm/bản cứng trước và sau bảo vệ cũng như duyệt hàng loạt bản mềm, tự động kiểm tra đủ điều kiện đưa ra hội đồng bảo vệ.

**c. Mục đích**
- Tập trung hóa việc điều chỉnh các mốc thời gian và hạn mức quy chế của từng kỳ khóa luận mà không cần sửa đổi mã nguồn.
- Đảm bảo quy trình tiếp nhận hồ sơ hành chính (bản mềm, bản cứng, hồ sơ sau bảo vệ) gắn kết chặt chẽ với trạng thái đủ điều kiện bảo vệ của mô-đun Bảo vệ và Đánh giá.
- Tách biệt thông số bí mật và cấu hình môi trường khỏi mã nguồn triển khai.

**d. Tác nhân tham gia**
- **Quản trị viên hệ thống, Thư ký khoa**: Cấu hình tham số vận hành và hạn nộp học vụ; xác nhận nhận bản mềm, bản cứng.
- **Trưởng khoa**: Tham gia kiểm tra, xác nhận bàn giao hồ sơ hành chính tại trung tâm hành chính.
- **Hệ thống**: Đồng bộ hạn đợt đăng ký, đặt lại cờ tự động phân công khi gia hạn đợt, nạp biến môi trường khi khởi động ứng dụng và nâng cấp trạng thái đủ điều kiện bảo vệ.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập và có quyền thuộc nhóm Quản trị viên hoặc Thư ký khoa (thêm Trưởng khoa ở màn hình hành chính).
- Mọi thao tác cập nhật trên biểu mẫu hoặc AJAX phải có mã chống giả mạo CSRF hợp lệ.
- Khi hệ thống khởi động, tệp biến môi trường (nếu dùng) phải đặt đúng thư mục gốc để trình nạp đọc được.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Các cặp khóa-giá trị cấu hình (dữ liệu biểu mẫu POST) | Chuỗi / Số / Ngày | Có (khi lưu cài đặt) | Biểu mẫu cài đặt quản trị | Hiện không giới hạn danh sách khóa cho phép ở máy chủ (trừ loại bỏ khóa chứa mã CSRF) | Lưu vào bảng cài đặt hệ thống và đồng bộ hạn đợt nếu có hạn đăng ký |
| Mã chống giả mạo (`csrf_token`) | Chuỗi ký tự | Có | Biểu mẫu POST hoặc header/payload AJAX | Khớp mã CSRF lưu trong phiên | Xác thực tính hợp lệ của thao tác cấu hình và bàn giao hồ sơ |
| Hành động bàn giao hành chính (`action`) | Chuỗi ký tự | Có (khi thao tác hành chính) | Yêu cầu AJAX POST | Thuộc tập `toggle_soft`, `toggle_hard`, `toggle_post_defense`, `batch_verify_soft` | Đánh dấu trạng thái nộp bản mềm, bản cứng, hồ sơ sau bảo vệ hoặc duyệt lô |
| Mã hồ sơ đăng ký (`registration_id` / `ids[]`) | Số nguyên dương / Mảng | Có (khi thao tác hành chính) | Payload AJAX POST | Thuộc các hồ sơ đăng ký khóa luận hợp lệ | Xác định sinh viên được cập nhật trạng thái nộp hồ sơ |
| Tệp cấu hình `.env` | Văn bản cặp khóa=giá trị | Không | Hệ thống tệp máy chủ | Có hỗ trợ biến mặc định kiểu hệ điều hành và giữ biến đã có trong môi trường | Nạp thông số kết nối CSDL, SMTP, AI và khóa bí mật |

**g. Quy trình nghiệp vụ**
1. **Nạp cấu hình môi trường**: Khi ứng dụng khởi tạo, trình khởi động nạp tệp biến môi trường cục bộ (nếu tồn tại) vào biến môi trường tiến trình mà không ghi đè biến đã cấp sẵn từ cấu hình container.
2. **Cập nhật cài đặt hệ thống**: Quản trị viên/Thư ký mở trang cài đặt, sửa các mốc hạn, giới hạn hướng dẫn và nhấn lưu; máy chủ kiểm tra CSRF rồi duyệt các trường gửi lên để thêm mới hoặc cập nhật bảng cài đặt hệ thống. Nếu khóa `registration_deadline` được cập nhật, máy chủ đồng bộ ngày kết thúc cho đợt đăng ký mới nhất; nếu mốc thời gian này ở tương lai, hệ thống tự đặt lại cờ tự động phân công về 0.
3. **Bàn giao hồ sơ hành chính**: Tại trung tâm hành chính, cán bộ mở danh sách sinh viên khóa luận, dùng thẻ lọc nhanh hoặc chọn từng sinh viên/nhiều sinh viên cùng lúc để đánh dấu xác nhận nộp bản mềm, bản cứng trước bảo vệ hoặc hồ sơ chỉnh sửa sau bảo vệ; hệ thống ủy quyền xử lý qua cầu nối mô-đun Bảo vệ và Đánh giá, đồng thời chạy hàm kiểm tra nâng trạng thái đủ điều kiện bảo vệ nếu sinh viên đạt đủ các điều kiện tiên quyết.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Hệ thống | Khởi tạo biến môi trường ứng dụng từ cấu hình container và tệp cấu hình ẩn | Nạp các tham số môi trường không rỗng vào bộ nhớ vận hành |
| 2 | Quản trị viên / Thư ký | Truy cập trang cài đặt hệ thống, điều chỉnh các tham số và gửi biểu mẫu POST kèm CSRF | Xác thực quyền và CSRF; cập nhật hàng loạt khóa vào bảng cấu hình; đồng bộ hạn đợt mới nhất nếu có hạn đăng ký |
| 3 | Thư ký / Quản trị / Trưởng khoa | Mở trung tâm hành chính và kích hoạt đánh dấu bản mềm/bản cứng đơn lẻ hoặc theo lô | Gửi yêu cầu AJAX POST kèm mã CSRF tới máy chủ |
| 4 | Hệ thống | Xác thực CSRF, chuyển tiếp sang cầu nối Bảo vệ/Đánh giá để cập nhật trạng thái hồ sơ | Kiểm tra tự động nâng trạng thái đủ điều kiện bảo vệ và trả về JSON xác nhận thành công |

**i. Luồng thay thế**
- **Duyệt hàng loạt bản mềm**: Cán bộ chọn nhiều hồ sơ sinh viên cùng lúc trên bảng hành chính và bấm nút xác nhận hàng loạt, hệ thống cập nhật lô thông qua cầu nối Bảo vệ.
- **Lọc theo đợt và tìm kiếm trên trung tâm hành chính**: Giao diện hỗ trợ thu hẹp danh sách sinh viên khóa luận đang theo dõi trước khi đánh dấu bàn giao.

**j. Luồng ngoại lệ**
- **Lỗ hổng gán hàng loạt không kiểm soát danh sách cho phép tại trang cài đặt** *(lỗi bảo mật ghi nhận trong mã nguồn)*: Khi lưu cài đặt, vòng lặp duyệt toàn bộ dữ liệu POST và ghi thẳng mọi tên khóa bất kỳ vào bảng cấu hình hệ thống mà không đối chiếu danh sách cho phép (`allowlist`), đồng thời bỏ qua việc lưu khóa ngoại người cập nhật (`updated_by`).
- **Rủi ro chèn mã XSS lưu trữ tại giao diện cài đặt** *(lỗi bảo mật ghi nhận trong mã nguồn)*: Trang cài đặt xuất thẳng giá trị cấu hình lấy từ cơ sở dữ liệu vào thuộc tính ô nhập HTML mà không qua hàm thoát ký tự HTML.
- **Lệch tên khóa hạn nộp và thẻ thông tin tĩnh**: Trang cài đặt chỉnh sửa `deadline_proposal` và `deadline_final_code`, khác với khóa mà bộ nhắc hạn đọc (`deadline_thesis`, `deadline_internship`), đồng thời hiển thị một thẻ `"Gợi ý AI"` nội dung tĩnh cứng.
- **Lỗi đường dẫn bộ nạp biến môi trường và cắt nhầm dấu `#`** *(lỗi thực tế ghi nhận trong mã nguồn)*: Lớp nạp môi trường dạng hướng đối tượng tìm tệp ở thư mục con không khớp cấu trúc container triển khai nên phụ thuộc hoàn toàn vào tệp nạp thủ tục ở bước khởi động; cả hai bộ phân tích chuỗi đều tìm và cắt bỏ mọi phần sau ký tự `#` ngay cả khi không có khoảng trắng trước dấu thăng, khiến mật khẩu hoặc khóa chứa ký tự `#` bị cắt cụt âm thầm.
- **Khiếm khuyết nhỏ tại trung tâm hành chính**: Bộ lọc học kỳ trên giao diện hành chính chưa được gắn vào câu lệnh truy vấn; cắt chuỗi đơn byte tiếng Việt; thông báo lỗi hộp thoại dùng cửa sổ cảnh báo trình duyệt làm phương án dự phòng.

**k. Quy tắc nghiệp vụ**
- `BR-G19-01`: Việc thay đổi hạn chót đăng ký (`registration_deadline`) phải đồng bộ sang ngày kết thúc của đợt đăng ký mới nhất; nếu hạn mới nằm ở tương lai, hệ thống cho phép kích hoạt lại quy trình tự động phân công bằng cách đặt lại cờ `auto_assignment_executed = '0'`.
- `BR-G19-02`: Xác nhận bàn giao hồ sơ bản mềm/bản cứng ở trung tâm hành chính phải chạy qua cầu nối nghiệp vụ của mô-đun Bảo vệ để đồng thời kích hoạt kiểm tra nâng cấp điều kiện bảo vệ, không được sửa tay trạng thái thiếu kiểm soát.
- *Khoảng trống quy tắc*: Trang cài đặt cần bổ sung danh sách trắng các khóa cấu hình được phép ghi và lưu người cập nhật cuối cùng.

**l. Dữ liệu đầu ra**
- Các bản ghi cấu hình được cập nhật trong bảng cài đặt hệ thống và ngày kết thúc đợt đăng ký mới nhất.
- Trạng thái nộp bản mềm, bản cứng, hồ sơ sau bảo vệ và trạng thái đủ điều kiện bảo vệ được cập nhật trong hồ sơ khóa luận; phản hồi JSON cho thao tác hành chính.

**m. Điều kiện sau**
- **Thành công**: Tham số hệ thống có hiệu lực ngay cho các lần tải tiếp theo; trạng thái bàn giao hồ sơ hành chính được lưu bền vững.
- **Thất bại**: Nếu thiếu mã CSRF, cả hai màn hình từ chối cập nhật dữ liệu; nếu mật khẩu cấu hình trong tệp biến môi trường chứa dấu `#`, ứng dụng có thể kết nối thất bại do bị cắt chuỗi giá trị.

**n. Dữ liệu liên quan**
- Bảng `system_settings`: Khóa chính `id`; khóa duy nhất `setting_key`; cột `setting_value`, `updated_at`, khóa ngoại `updated_by` tham chiếu `users.id` (`ON DELETE SET NULL`).
- Bảng `registration_rounds`: Đồng bộ `end_date` và `auto_assignment_executed` khi lưu hạn đăng ký.
- Bảng `registrations` và `defense_sessions` (qua mô-đun Bảo vệ/Đánh giá): Lưu trạng thái nộp bản mềm, bản cứng và hồ sơ sau bảo vệ.

**o. Mối liên hệ với các chức năng khác**
- Cung cấp giá trị cấu hình hạn mốc cho phân hệ nhắc hạn (`FN-G17-04`) (hiện đang lệch tên khóa) và hạn mức phân công tự động (Nhóm 4).
- Gắn chặt với mô-đun Bảo vệ khóa luận và Đánh giá học vụ (Nhóm 8–10) tại trung tâm hành chính.

**p. Kỹ thuật triển khai**
- Trang cài đặt sử dụng truy vấn upsert (`INSERT ... ON DUPLICATE KEY UPDATE`) theo khóa cài đặt duy nhất.
- Trình nạp môi trường đọc tệp theo từng dòng, phân tách khóa và giá trị vào biến môi trường tiến trình PHP.
- Trung tâm hành chính sử dụng kiến trúc cầu nối (Bridge) tách giao diện hành chính khỏi logic nghiệp vụ của hai mô-đun Bảo vệ và Đánh giá.

**q. Ý nghĩa thực tiễn**
Tách riêng phần cấu hình tham số và trung tâm bàn giao hồ sơ giúp văn phòng khoa kiểm soát đầu vào hồ sơ giấy/số trước ngày bảo vệ rất hiệu quả. Tuy vậy, cần khẩn trương vá lỗ hổng gán hàng loạt khóa cấu hình, bổ sung thoát HTML trên trang cài đặt và sửa trình phân tích dấu `#` trong tệp môi trường để bảo đảm an toàn cấu hình ở môi trường sản xuất.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Các tính năng cài đặt tham số, nạp cấu hình môi trường và bàn giao hồ sơ hành chính trước/sau bảo vệ đã hoạt động và được bao phủ một phần bởi kiểm thử HTTP và kiểm thử mô-đun Bảo vệ/Đánh giá. Tuy nhiên, chức năng còn các hạn chế đáng kể về bảo mật và đồng bộ: (1) trang cài đặt cho phép ghi bất kỳ khóa POST nào vào bảng cấu hình mà không có danh sách trắng khóa hợp lệ, bỏ qua trường người cập nhật, và xuất giá trị cấu hình không qua bước thoát ký tự chống XSS; (2) tên khóa hạn nộp giữa trang cài đặt và tác vụ nhắc hạn chưa khớp nhau, kèm một thẻ gợi ý AI tĩnh; (3) lớp nạp biến môi trường hướng đối tượng tính sai đường dẫn gốc trong cấu trúc thư mục container, và cả hai bộ phân tích môi trường đều cắt cụt giá trị chứa dấu `#`; và (4) bộ lọc học kỳ trên giao diện trung tâm hành chính chưa nối vào câu lệnh truy vấn.

**s. Bằng chứng mã nguồn**
- Trang cài đặt hệ thống: `src/admin/settings.php` (dòng 1–177):
  - `checkRoles(['admin', 'secretary'])`, kiểm tra CSRF qua `CsrfManager::validateToken()`.
  - Vòng lặp gán hàng loạt không lọc allowlist tại dòng 34–40 (`foreach ($_POST as $key => $value)`), bỏ qua `updated_by`.
  - Đồng bộ `registration_deadline` sang `registration_rounds.end_date` và đặt `auto_assignment_executed = '0'`.
  - Xuất không qua `htmlE()` tại dòng 121, 142, 146, 150; thẻ `"Gợi ý AI"` tĩnh; khóa `deadline_proposal`, `deadline_final_code` lệch với `NotificationService`.
- Trung tâm hành chính bàn giao hồ sơ: `src/admin/administration.php` (dòng 1–420):
  - `checkRoles(['secretary', 'admin', 'dean'])`; AJAX POST `toggle_soft`, `toggle_hard`, `toggle_post_defense`, `batch_verify_soft` ủy quyền cho `DefenseBridge` và `EvaluationBridge`, gọi `checkAndElevateEligibility()`.
  - Bộ lọc `semester` không tham gia truy vấn; `substr()` UTF-8; `alert()` dự phòng trong `showToast()`.
- Nạp biến môi trường: `src/shared/Infrastructure/Configuration/Env.php` (dòng 1–118: dòng 22–25 dò `dirname(__DIR__, 4) . '/src/.env'` lỗi trong Docker; cắt `#` làm hỏng secret) và `src/config/env.php` (dòng 1–68: chạy từ `src/bootstrap.php`, cũng cắt `#` thiếu điều kiện khoảng trắng).
- Kiểm thử liên quan: `src/tests/test_http_smoke.php` (dòng 153–183), `src/tests/test_p1_csrf_matrix.php`, `src/tests/test_defense_module.php` (dòng 606–608), `src/tests/test_evaluation_module.php` (dòng 474–475), `src/tests/test_ux0_responsive_structure.php` (dòng 107).

---

### 8.2. Nhật ký kiểm toán hệ thống, log vận hành và nhật ký két bảo mật

**a. Mã chức năng**
- `FN-G19-02`: Nhật ký kiểm toán hệ thống, log vận hành và nhật ký két bảo mật
  - `FN-G19-02.1`: Ghi nhận và tra cứu nhật ký kiểm toán thao tác nghiệp vụ
  - `FN-G19-02.2`: Hệ thống log vận hành JSON Lines, mã truy vết yêu cầu và xử lý lỗi an toàn
  - `FN-G19-02.3`: Nhật ký két bảo mật (`security_vault_logs`)

**b. Mô tả chức năng**
Chức năng bao gồm hệ thống ghi nhận dấu vết thao tác dữ liệu quan trọng (tạo, sửa, xóa, duyệt, chốt điểm) vào bảng nhật ký kiểm toán kèm giá trị trước và sau thay đổi; giao diện tra cứu và lọc nhật ký cho Quản trị viên/Quản trị kỹ thuật; hạ tầng log vận hành định dạng JSON Lines có tự động che thông tin nhạy cảm/PII (Personally Identifiable Information — Thông tin định danh cá nhân) kèm mã định danh truy vết yêu cầu xuyên suốt; và bộ xử lý lỗi/ngoại lệ tập trung ngăn rò rỉ dấu vết ngăn xếp trên môi trường vận hành.

**c. Mục đích**
- Bảo đảm khả năng truy cứu trách nhiệm hành vi người dùng trên các dữ liệu học vụ trọng yếu (chống chối bỏ thao tác nội bộ).
- Cung cấp dữ liệu chuẩn cấu trúc để giám sát sự cố kỹ thuật theo từng yêu cầu HTTP mà không để lọt thông tin định danh cá nhân, mật khẩu hay khóa API ra tệp nhật ký hay màn hình người dùng cuối.

**d. Tác nhân tham gia**
- **Quản trị kỹ thuật (IT Admin), Quản trị viên**: Tra cứu, lọc theo loại thực thể, người thực hiện và khoảng thời gian trên giao diện nhật ký kiểm toán.
- **Hệ thống (tác nhân tự động)**: Dịch vụ kiểm toán, trình ghi log vận hành, trình sinh/truyền mã truy vết yêu cầu và bộ xử lý ngoại lệ toàn cục.

**e. Điều kiện trước**
- Trang xem nhật ký kiểm toán yêu cầu người dùng đăng nhập với vai trò Quản trị kỹ thuật hoặc Quản trị viên.
- Tệp khởi động ứng dụng đã đăng ký trình xử lý lỗi toàn cục và khởi tạo mã truy vết yêu cầu.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Thông số sự kiện kiểm toán (`action`, `entity_type`, `entity_id`, `old_value`, `new_value`) | Chuỗi / Số nguyên / Mảng | Có (khi ghi kiểm toán) | Các điểm xử lý nghiệp vụ toàn hệ thống | Giá trị mảng tự động chuyển sang JSON; mã người dùng tự kiểm tra tồn tại trước khi lưu | Ghi nhận dấu vết thay đổi dữ liệu vào bảng `audit_logs` |
| Tiêu chí lọc nhật ký (`entity_type`, `user_id`, `date_from`, `date_to`, `limit`, `page`) | Chuỗi / Số nguyên / Ngày | Không | Tham số truy vấn GET trang nhật ký hệ thống | Trang đọc cần `limit` dương (hiện mã nguồn chưa kẹp giá trị bằng 0 hoặc âm) | Thu hẹp phạm vi tìm kiếm lịch sử kiểm toán |
| Header `X-Request-ID` | Chuỗi ký tự | Không | Tiêu đề yêu cầu HTTP đến | Độ dài 8–64 ký tự thuộc tập `[a-zA-Z0-9\-_]`, chặn ký tự xuống dòng/null; tự sinh 32 hex nếu không hợp lệ | Liên kết các dòng log vận hành và phản hồi lỗi trong cùng một yêu cầu |
| Ngữ cảnh log vận hành (`level`, `message`, `context`) | Chuỗi / Mảng | Có (khi ghi log vận hành) | Lớp ứng dụng và bộ xử lý ngoại lệ | Tự động ẩn khóa nhạy cảm và chuỗi PII theo biểu thức chính quy | Ghi nhật ký vận hành JSON Lines ra luồng lỗi máy chủ |

**g. Quy trình nghiệp vụ**
1. **Ghi kiểm toán nghiệp vụ**: Khi một nghiệp vụ thực hiện hành động cần lưu vết, dịch vụ kiểm toán lấy mã người dùng hiện hành, truy vấn xác nhận mã này thực sự tồn tại trong bảng người dùng (nếu không tồn tại hoặc là tiến trình nền thì gán giá trị rỗng `NULL` để không vi phạm ràng buộc khóa ngoại), mã hóa JSON cho dữ liệu cũ/mới rồi chèn vào bảng nhật ký kiểm toán; nếu có sự cố CSDL lúc ghi log, lỗi được bắt gọn để không làm hỏng giao dịch nghiệp vụ chính.
2. **Tra cứu nhật ký kiểm toán**: Quản trị viên chọn bộ lọc trên màn hình nhật ký hệ thống; máy chủ truy vấn kết hợp bảng nhật ký với bảng người dùng để lấy họ tên người thao tác và hiển thị chuỗi JSON thay đổi sau khi đã thoát HTML an toàn.
3. **Log vận hành và xử lý lỗi toàn cục**: Ngay đầu yêu cầu, hệ thống xác thực hoặc sinh mã truy vết yêu cầu và gán vào tiêu đề phản hồi HTTP; mọi thông điệp log vận hành đều qua bộ lọc che thông tin nhạy cảm/PII (email, số điện thoại Việt Nam, mã số sinh viên, căn cước công dân, token xác thực) rồi xuất dạng JSON Lines; nếu phát sinh ngoại lệ chưa bắt, bộ xử lý lỗi ghi log chi tiết đã ẩn dữ liệu nhạy cảm và trả về trang lỗi thân thiện hoặc JSON an toàn kèm mã truy vết.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Hệ thống | Tiếp nhận yêu cầu HTTP và khởi tạo mã truy vết + bộ xử lý ngoại lệ | Xác nhận hoặc sinh mã `X-Request-ID` 32 ký tự hex và gắn vào tiêu đề phản hồi |
| 2 | Nghiệp vụ nguồn | Gọi dịch vụ kiểm toán để ghi nhận thay đổi dữ liệu | Kiểm chứng tồn tại của `user_id` trong bảng người dùng (quy về `NULL` nếu không có), chuyển đổi JSON và lưu `audit_logs` |
| 3 | Quản trị viên / IT Admin | Truy cập trang nhật ký hệ thống và áp dụng bộ lọc thực thể, tài khoản, ngày tháng | Máy chủ truy vấn phân trang bảng `audit_logs` nối với `users` và kết xuất bảng nhật ký đã thoát HTML an toàn |
| 4 | Hệ thống (khi có lỗi/sự kiện kỹ thuật) | Gọi trình ghi log vận hành hoặc kích hoạt trình xử lý ngoại lệ | Ẩn các trường bí mật và PII, ghi một dòng JSON Lines kèm `request_id`, đồng thời hiển thị phản hồi lỗi an toàn ở môi trường sản xuất |

**i. Luồng thay thế**
- **Ghi log ở chế độ dòng lệnh (CLI)**: Không phát tiêu đề HTTP nhưng vẫn sinh mã truy vết và che dữ liệu nhạy cảm khi ghi nhật ký vận hành; dịch vụ kiểm toán chuyển mã người dùng về `NULL` khi chạy từ tác vụ CLI không có người dùng đăng nhập.

**j. Luồng ngoại lệ**
- **Lỗi chia cho 0 hoặc SQL khi tham số giới hạn nhỏ hơn hoặc bằng 0** *(lỗi thực tế ghi nhận trong mã nguồn)*: Trang xem nhật ký hệ thống ép kiểu tham số giới hạn mỗi trang sang số nguyên nhưng không chặn giá trị bằng 0 hoặc số âm, dẫn đến lỗi chia cho không khi tính tổng số trang nếu truyền giá trị 0, hoặc lỗi cú pháp SQL nếu truyền số âm.
- **Mất thông tin người thao tác trên log vận hành JSON Lines** *(lỗi thực tế ghi nhận trong mã nguồn)*: Trình ghi log vận hành đọc định danh người dùng từ khóa phiên lồng nhau kiểu cũ thay vì khóa phiên cấp một chuẩn của toàn hệ thống, làm trường người thao tác trong log vận hành luôn bị ghi giá trị rỗng đối với phiên đăng nhập web.
- **Bộ đệm log trong bộ nhớ tăng không giới hạn và bộ lọc UI thiếu loại thực thể**: Trình ghi log vận hành giữ một mảng đệm trong bộ nhớ không giới hạn kích thước trong tiến trình dài hạn; giao diện xem nhật ký chỉ cung cấp sẵn ba lựa chọn lọc loại thực thể trong danh sách thả xuống (`users`, `registrations`, `topics`), dù bảng nhật ký thực tế lưu thêm nhiều thực thể khác như hội đồng, điểm, đợt, cài đặt.
- **Bảng nhật ký két bảo mật không hoạt động ở thời gian chạy** *(khoảng trống thực tế ghi nhận trong mã nguồn)*: Bảng `security_vault_logs` tồn tại trong lược đồ cơ sở dữ liệu nhưng hoàn toàn không có đoạn mã ứng dụng hay dịch vụ giảm thiểu dữ liệu nào thực hiện ghi hoặc đọc bản ghi từ bảng này.

**k. Quy tắc nghiệp vụ**
- `BR-G19-03`: Bản ghi nhật ký kiểm toán không được gây lỗi ràng buộc khóa ngoại khi tài khoản bị xóa hoặc khi sự kiện phát sinh từ tác vụ hệ thống (`user_id` được phép và phải chuẩn hóa về `NULL` nếu không tồn tại người dùng hợp lệ).
- `BR-G19-04`: Nhật ký kiểm toán chỉ phục vụ tra cứu cho Quản trị kỹ thuật và Quản trị viên (không cho phép sửa hoặc xóa qua giao diện); nội dung thay đổi cũ/mới phải được thoát mã HTML đầy đủ trước khi hiển thị.
- `BR-G19-05`: Mọi dòng log vận hành và phản hồi ngoại lệ không được phép làm lộ mật khẩu, mã xác thực, chuỗi kết nối hay thông tin PII thô của sinh viên/giảng viên.

**l. Dữ liệu đầu ra**
- Bản ghi trong bảng `audit_logs` (chứa hành động, thực thể, mã người thực hiện, dữ liệu cũ/mới dạng JSON).
- Dữ liệu giao diện bảng tra cứu nhật ký hệ thống có phân trang.
- Các dòng JSON Lines trong luồng nhật ký lỗi máy chủ web/PHP kèm header HTTP `X-Request-ID`.

**m. Điều kiện sau**
- **Thành công**: Mọi thay đổi nghiệp vụ được lưu vết đầy đủ, nhất quán với khóa ngoại CSDL; các sự cố kỹ thuật có mã truy vết để đối chiếu mà không rò rỉ thông tin nhạy cảm.
- **Thất bại**: Nếu truyền `limit <= 0` vào trang nhật ký hệ thống, màn hình tra cứu gặp lỗi; thông tin tác nhân trong log vận hành bị trống do đọc sai khóa phiên.

**n. Dữ liệu liên quan**
- Bảng `audit_logs`: Khóa chính `id`; khóa ngoại `user_id` tham chiếu `users.id` (`ON DELETE SET NULL`); các cột `action`, `entity_type`, `entity_id`, `old_value`, `new_value`, `created_at`.
- Bảng `users`: Tham chiếu kiểm tra tồn tại trước khi ghi `audit_logs` và nối bảng lấy họ tên hiển thị.
- Bảng `security_vault_logs`: Khóa chính `id`; khóa ngoại `user_id` tham chiếu `users.id`; chưa có tiến trình ứng dụng ghi dữ liệu.

**o. Mối liên hệ với các chức năng khác**
- Nhận dữ liệu từ tất cả các chức năng tạo/sửa/xóa ở các nhóm trước cũng như các thao tác quản trị tại Nhóm 17–19.
- Chia sẻ luồng hiển thị tóm tắt gần nhất lên bảng điều khiển Quản trị (`FN-G18-01`) và thẻ theo dõi hệ thống tại trung tâm thông báo Quản trị (`FN-G17-01`).
- Hạ tầng truy vết `X-Request-ID` và ẩn lỗi dùng chung cho điểm cuối sức khỏe (`FN-G19-04`) và toàn hệ thống.

**p. Kỹ thuật triển khai**
- Dịch vụ kiểm toán chuẩn hóa bằng lớp tĩnh độc lập có bước xác minh khóa ngoại trước khi chèn.
- Hạ tầng khả năng quan sát xây dựng theo chuẩn PSR-style nội bộ gồm bộ sinh định danh truy vết CSPRNG, bộ ghi log JSON Lines lọc bằng biểu thức chính quy PII, và trình bắt lỗi/ngoại lệ kèm cơ chế chống đệ quy.

**q. Ý nghĩa thực tiễn**
Đây là nền tảng cốt lõi cho tính giải trình học thuật (Non-repudiation) và bảo mật thông tin vận hành. Việc cập nhật chuẩn hóa khóa ngoại `user_id` về `NULL` ở dịch vụ kiểm toán và hệ thống lọc PII tự động trong log vận hành cho thấy mức độ chú trọng cao tới tính ổn định và riêng tư; chỉ cần sửa sai khóa phiên ở trình ghi log và kẹp biên giá trị phân trang ở trang xem nhật ký là hệ thống hoàn chỉnh ở tầng quan sát.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Dịch vụ ghi nhật ký kiểm toán (đã được cập nhật xử lý an toàn khóa ngoại `user_id`), trang tra cứu nhật ký hệ thống, bộ sinh mã truy vết yêu cầu, trình xử lý ngoại lệ an toàn và trình ghi log vận hành lọc PII đều đã hoạt động và được kiểm chứng qua các bộ kiểm thử sẵn sàng vận hành. Tuy nhiên, vẫn tồn tại bốn hạn chế rõ rệt: (1) trình ghi log vận hành đọc sai khóa phiên lưu người dùng nên trường tác nhân luôn rỗng khi chạy qua giao diện web; (2) trang tra cứu nhật ký hệ thống thiếu kiểm tra biên cho tham số số dòng mỗi trang nên lỗi khi giá trị bằng 0 hoặc âm, và danh sách lọc loại thực thể còn quá hẹp; (3) bộ đệm log nội bộ không giới hạn kích thước; và (4) bảng nhật ký két bảo mật dù tồn tại trong cơ sở dữ liệu nhưng hoàn toàn chưa được kết nối ghi hoặc đọc trong mã nguồn vận hành.

**s. Bằng chứng mã nguồn**
- Dịch vụ kiểm toán: `src/services/AuditService.php` (dòng 1–53: kiểm tra `currentUser()`, truy vấn `SELECT id FROM users WHERE id = ? LIMIT 1`, gán `$resolvedUserId = null` nếu không tồn tại tương thích `fk_audit_logs_user` `ON DELETE SET NULL`, `json_encode` cho mảng, bắt ngoại lệ ra `error_log()`).
- Trang tra cứu nhật ký hệ thống: `src/admin/system_logs.php` (dòng 1–208: `checkRoles(['it_admin', 'admin'])`, thoát HTML bằng `htmlE()`, lỗi không kẹp `$limit` tại dòng 17 và 21 gây `DivisionByZeroError` nếu `limit=0`; danh sách chọn `entity_type` chỉ có 3 giá trị `users`, `registrations`, `topics`).
- Hạ tầng quan sát và xử lý lỗi:
  - `src/shared/Infrastructure/Observability/RequestId.php` (dòng 1–100: xác thực `X-Request-ID` 8–64 ký tự `[a-zA-Z0-9\-_]` hoặc sinh CSPRNG 32 hex).
  - `src/shared/Infrastructure/Observability/AppLogger.php` (dòng 1–261: JSON Lines `[OPERATIONAL]`, che secret và PII; lỗi đọc sai `$_SESSION['user']` tại dòng 93–96; `$memoryBuffer` không giới hạn tại dòng 148).
  - `src/shared/Infrastructure/Observability/ErrorHandler.php` (dòng 1–265) và `src/bootstrap.php` (dòng 1–32).
- Ghi nhận không sử dụng `security_vault_logs`: `database/schema_canon_v3.sql` định nghĩa bảng `security_vault_logs`, nhưng `src/services/DataRedactionService.php` (dòng 1–127) và phần còn lại của `src/` không có lệnh ghi/đọc bảng này.
- Kiểm thử liên quan: `src/tests/test_m73_operational_readiness.php` (các ca `REQ-01..05`, `LOG-01..06`, `BOOTSTRAP-01..03`), `src/tests/test_d11_db_bootstrap_exit.php`, `src/tests/test_p1_csrf_matrix.php`.

---

### 8.3. Chẩn đoán toàn vẹn cơ sở dữ liệu, dữ liệu mồ côi và bảng điều khiển rà soát đạo văn

**a. Mã chức năng**
- `FN-G19-03`: Chẩn đoán toàn vẹn cơ sở dữ liệu, dữ liệu mồ côi và bảng điều khiển rà soát đạo văn
  - `FN-G19-03.1`: Tác vụ dòng lệnh kiểm tra bản ghi đăng ký mồ côi và toàn vẹn lược đồ
  - `FN-G19-03.2`: Bảng điều khiển quản trị rà soát đạo văn đề cương AI (được đặt tại tệp `integrity_check`)

**b. Mô tả chức năng**
Chức năng này tồn tại sự tách đôi rõ rệt trong hiện trạng hệ thống: theo danh mục thiết kế gốc (`FC-023`), điểm cuối `integrity_check` là công cụ quét toàn vẹn cơ sở dữ liệu và dữ liệu mồ côi; nhưng trên mã nguồn thực tế, giao diện quản trị tại đường dẫn đó lại là **Trung tâm điều hành kiểm tra đạo văn đề cương bằng trí tuệ nhân tạo** (hiển thị danh sách đề cương đã nộp, điểm tương đồng AI và kích hoạt quét đơn lẻ hoặc hàng loạt qua API AI), trong khi công việc chẩn đoán dữ liệu mồ côi thực chất được tách thành một tiện ích dòng lệnh tối giản chỉ quét bảng đăng ký ở trạng thái chờ duyệt.

**c. Mục đích**
- Hỗ trợ Quản trị viên/Quản trị kỹ thuật kiểm tra sự thiếu hụt tham chiếu khóa ngoại (bản ghi mồ côi) và độ khớp cấu trúc lược đồ CSDL qua dòng lệnh.
- Cung cấp màn hình điều phối rà soát tính nguyên bản đề cương bằng mô hình nhúng vector AI ở cấp quản trị.

**d. Tác nhân tham gia**
- **Quản trị kỹ thuật / Quản trị viên (vận hành dòng lệnh)**: Chạy tiện ích kiểm tra bản ghi mồ côi và chẩn đoán cấu trúc lược đồ trên máy chủ.
- **Quản trị viên, Thư ký khoa, Trưởng khoa**: Theo dõi tình trạng đạo văn đề cương và khởi chạy quét kiểm tra trên giao diện trung tâm kiểm tra tính toàn vẹn.

**e. Điều kiện trước**
- Công cụ dòng lệnh yêu cầu chạy trực tiếp trong môi trường máy chủ có kết nối CSDL.
- Giao diện trung tâm kiểm tra toàn vẹn yêu cầu đăng nhập thuộc vai trò Quản trị viên, Thư ký khoa, Trưởng khoa hoặc Quản trị kỹ thuật và có các hồ sơ đã nộp tệp đề cương.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Lệnh thực thi kiểm tra mồ côi / lược đồ | Tham số dòng lệnh | Có (ở nhánh CLI) | Cửa sổ dòng lệnh máy chủ | Chạy trực tiếp với kết nối CSDL hiện hành | Kích hoạt quét khóa ngoại bị gãy trong bảng đăng ký chờ |
| Danh sách hồ sơ đề cương (`outline_file`) | Bản ghi SQL | Có (ở nhánh giao diện) | Bảng `registrations` | Lọc các bản ghi có đường dẫn tệp đề cương khác rỗng | Đối tượng hiển thị điểm tương đồng và kích hoạt quét AI |
| Mã đăng ký cần quét lại (`registration_id`) | Số nguyên dương | Có (khi quét đơn lẻ/lô) | Thao tác người dùng gửi AJAX | Gọi sang API quét đạo văn trí tuệ nhân tạo | Tính toán lại chỉ số trùng lặp nội dung đề cương |

**g. Quy trình nghiệp vụ**
1. **Nhánh kiểm tra dữ liệu mồ côi qua dòng lệnh**: Quản trị viên kỹ thuật thực thi tập lệnh trên máy chủ; tập lệnh truy vấn bảng đăng ký ở trạng thái chờ duyệt (`pending`) bằng phép nối trái với bảng người dùng (sinh viên, giảng viên) và bảng đề tài để phát hiện bản ghi mất liên kết và in ra màn hình console. Các tập lệnh phụ trợ khác kiểm tra sự hiện diện bảng/cột so với kỳ vọng lược đồ.
2. **Nhánh giao diện trung tâm kiểm tra toàn vẹn đề cương AI**: Khi cán bộ quản trị mở trang, máy chủ nạp danh sách các hồ sơ đã nộp đề cương cùng điểm đạo văn và báo cáo chi tiết đã lưu; cán bộ có thể bấm quét đơn lẻ hoặc quét hàng loạt (gọi bất đồng bộ sang API quét đạo văn AI), xem cửa sổ chi tiết báo cáo đạo văn hoặc bấm các nút cài đặt/làm sạch bộ nhớ đệm vector trên giao diện.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1a | Quản trị kỹ thuật | Chạy tập lệnh kiểm tra bản ghi mồ côi trên dòng lệnh | Truy vấn `registrations` có `status = 'pending'` không khớp `users`/`topics` và in tổng số bản ghi mồ côi ra console |
| 1b | Quản trị / Thư ký / Trưởng khoa | Mở màn hình trung tâm kiểm tra toàn vẹn (thực chất là quản lý quét đạo văn đề cương) | Hệ thống nạp danh sách đề cương, trạng thái đã quét, điểm phần trăm tương đồng và nút thao tác quét |
| 2 | Cán bộ quản trị | Nhấn nút quét đơn lẻ hoặc quét hàng loạt cho các đề cương chưa quét | Trình duyệt gửi yêu cầu tới API quét đạo văn AI và cập nhật trạng thái xử lý trên bảng |
| 3 | Cán bộ quản trị | Nhấn xem chi tiết báo cáo AI của một hồ sơ | Mở hộp thoại hiển thị nội dung báo cáo tương đồng đã lưu trong hồ sơ |

**i. Luồng thay thế**
- Không có giao diện web nào cho phép Quản trị kỹ thuật bấm nút quét dữ liệu mồ côi hoặc kiểm tra toàn vẹn khóa ngoại CSDL từ trình duyệt; toàn bộ việc chẩn đoán CSDL chỉ thực hiện qua dòng lệnh.

**j. Luồng ngoại lệ**
- **Lệch hoàn toàn mục đích nghiệp vụ giữa tài liệu danh mục và mã nguồn thực tế** *(sai lệch kiến trúc lớn)*: Danh mục hệ thống gán màn hình này cho nhiệm vụ kiểm tra toàn vẹn CSDL và dữ liệu mồ côi, nhưng toàn bộ giao diện web thực tế lại xử lý rà soát đạo văn đề cương AI; trong khi công cụ kiểm tra mồ côi thực thụ chỉ rà soát duy nhất một trạng thái (`pending`) của bảng `registrations` và bỏ qua 56 bảng còn lại của hệ thống.
- **Hai nút quản trị cài đặt và xóa bộ nhớ đệm vector trên giao diện là mã giả lập** *(lỗi thực tế ghi nhận trong mã nguồn)*: Thao tác lưu cấu hình ngưỡng và nút `"Reset Toàn bộ Vector Cache"` chỉ chạy hàm chờ thời gian giả (`setTimeout`) phía trình duyệt rồi báo thành công ảo mà không gửi bất kỳ yêu cầu nào về máy chủ.
- **Rủi ro Stored XSS và bỏ qua cổng tải tệp an toàn** *(lỗi bảo mật ghi nhận trong mã nguồn)*: Hộp thoại xem báo cáo AI gán trực tiếp nội dung báo cáo vào thuộc tính `innerHTML` mà không làm sạch mã HTML; liên kết tải/xem tệp đề cương trỏ thẳng vào đường dẫn thư mục tải lên thay vì đi qua cổng kiểm tra quyền tải tệp.

**k. Quy tắc nghiệp vụ**
- `BR-G19-06`: Kiểm tra bản ghi mồ côi ở tiện ích dòng lệnh hiện tại chỉ đánh giá tính nhất quán tham chiếu của đăng ký chờ duyệt tới sinh viên, giảng viên và đề tài.
- `BR-G19-07`: Kết quả rà soát tương đồng đề cương trên bảng điều khiển mang tính tham khảo hỗ trợ quyết định duyệt đề cương, không tự động từ chối hồ sơ.
- *Khoảng trống quy tắc*: Thiếu quy tắc đồng bộ và cảnh báo toàn vẹn CSDL toàn diện cho toàn bộ 57 bảng; các nút thao tác hệ thống vector giả lập cần được nối thật hoặc gỡ bỏ khỏi giao diện.

**l. Dữ liệu đầu ra**
- Thông báo console liệt kê số lượng và mã đăng ký mồ côi (khi chạy tiện ích dòng lệnh).
- Bảng danh sách đề cương kèm điểm phần trăm đạo văn và hộp thoại báo cáo chi tiết trên trình duyệt.

**m. Điều kiện sau**
- **Thành công**: Cán bộ xem được trạng thái rà soát đạo văn đề cương; quản trị viên biết có tồn tại đăng ký chờ bị gãy liên kết hay không.
- **Thất bại**: Người dùng bấm lưu cài đặt hoặc xóa bộ nhớ đệm vector trên giao diện tưởng rằng hệ thống đã thay đổi cấu hình/xóa dữ liệu, nhưng trạng thái thực tế trên máy chủ và kho vector Qdrant hoàn toàn không thay đổi.

**n. Dữ liệu liên quan**
- Bảng `registrations`: Lưu `outline_file`, kết quả điểm tương đồng và báo cáo đạo văn `plagiarism_report` (cùng kiểm tra mồ côi `student_id`, `lecturer_id`, `topic_id`).
- Bảng `users`, `topics`: Tham chiếu kiểm tra mồ côi ở tiện ích dòng lệnh.

**o. Mối liên hệ với các chức năng khác**
- Giao diện web thực chất liên kết chặt với phân hệ kiểm tra liêm chính đề cương và AI (Nhóm 5 và Nhóm 14), trùng lặp một phần chức năng với cổng quét đạo văn chuyên biệt.
- Tập lệnh kiểm tra mồ côi dòng lệnh hỗ trợ gián tiếp công tác vận hành cùng các tiện ích bảo trì (`FN-G19-05`).

**p. Kỹ thuật triển khai**
- Công cụ CLI sử dụng truy vấn `LEFT JOIN ... WHERE ... IS NULL` đơn giản trên một bảng duy nhất.
- Giao diện web dùng các lệnh gọi bất đồng bộ AJAX tới API phân tích AI đơn lẻ hoặc chạy vòng lặp tuần tự theo lô ở phía trình duyệt.

**q. Ý nghĩa thực tiễn**
Việc tồn tại nút xóa cache giả lập và sự lệch pha hoàn toàn giữa tên tệp/danh mục chức năng kiểm tra toàn vẹn CSDL với giao diện quét đạo văn AI gây nhầm lẫn lớn cho người vận hành kỹ thuật. Đồng thời, công cụ kiểm tra mồ côi cần được mở rộng bao phủ toàn bộ lược đồ thay vì chỉ kiểm tra một điều kiện trên bảng đăng ký.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Chức năng kiểm tra toàn vẹn CSDL và dữ liệu mồ côi chưa hoàn thiện và đang bị phân mảnh nghiêm trọng: (1) trang giao diện quản trị mang tên kiểm tra toàn vẹn thực chất đã bị chuyển mục đích sang bảng điều khiển rà soát đạo văn đề cương AI (sai lệch hoàn toàn so với định nghĩa danh mục chức năng toàn vẹn CSDL); (2) trên chính giao diện đó, nút lưu cài đặt và nút đặt lại toàn bộ bộ nhớ đệm vector chỉ là hộp thoại chờ giả lập không có API máy chủ, cửa sổ xem báo cáo chèn HTML thô gây rủi ro XSS và liên kết tệp bỏ qua cổng phân quyền tải xuống; (3) tập lệnh kiểm tra dữ liệu mồ côi thực thụ chỉ chạy qua dòng lệnh, không quét quá 1 bảng (`registrations` ở trạng thái `pending`) trong tổng số 57 bảng và thiếu cơ chế lập lịch hay giao diện quản trị; và (4) không có kiểm thử tự động nào xác minh luồng này.

**s. Bằng chứng mã nguồn**
- Giao diện quản trị bị lệch mục đích và có mã giả lập: `src/admin/integrity_check.php` (dòng 1–528):
  - Thực chất là "Integrity Command Center — AI Outline Plagiarism Scanning", gọi `api/ai_integrity_scan.php`.
  - Hai hàm giả lập dùng `setTimeout()` không gọi API tại dòng 515–525: `saveSettings()` và `clearSystemCache()`.
  - Lỗ hổng `innerHTML` trong `showAiReport()` tại dòng 489–493.
  - Liên kết trực tiếp `../uploads/outlines/...` tại dòng 248 thay vì `download.php`.
- Công cụ kiểm tra dữ liệu mồ côi thực thụ (chỉ chạy CLI): `src/scripts/check_orphans.php` (dòng 1–24: chỉ kiểm tra `registrations WHERE status = 'pending'` thiếu `student_id`, `lecturer_id` hoặc `topic_id`); các tập lệnh chẩn đoán CSDL bổ sung: `src/scripts/check_schema.php`, `src/scripts/check_relational_schema.php`.
- Kiểm thử liên quan: chưa có bài kiểm thử hành vi tự động cho `admin/integrity_check.php` hoặc `scripts/check_orphans.php`.

---

### 8.4. Giám sát sức khỏe hệ thống Health Check

**a. Mã chức năng**
- `FN-G19-04`: Giám sát sức khỏe hệ thống Health Check
  - `FN-G19-04.1`: Điểm cuối kiểm tra sức sống (Liveness) và độ sẵn sàng (Readiness) qua HTTP
  - `FN-G19-04.2`: Tập lệnh chẩn đoán sức khỏe hệ thống nâng cao qua dòng lệnh

**b. Mô tả chức năng**
Chức năng cung cấp điểm cuối HTTP công khai nhẹ nhàng phục vụ bộ cân bằng tải và container Docker kiểm tra hai chế độ: khả năng phản hồi sống của tiến trình ứng dụng (`live`) và độ sẵn sàng kết nối cơ sở dữ liệu cùng không gian lưu trữ (`ready`), kèm tập lệnh chẩn đoán sâu trên dòng lệnh kiểm tra cơ sở dữ liệu, dịch vụ nhúng trí tuệ nhân tạo, số lượng vector và cấu hình tài khoản quản trị.

**c. Mục đích**
- Cho phép hệ thống điều phối container (Docker Healthcheck) tự động phát hiện tiến trình web bị treo để khởi động lại kịp thời.
- Đảm bảo điểm cuối giám sát an toàn tuyệt đối, phản hồi chuẩn mã trạng thái HTTP 200 hoặc 503 kèm mã truy vết yêu cầu mà không tiết lộ bất kỳ thông tin kết nối nội bộ nào.

**d. Tác nhân tham gia**
- **Hệ thống điều phối hạ tầng (Docker Engine / Load Balancer)**: Định kỳ thăm dò điểm cuối sức khỏe qua HTTP GET.
- **Quản trị kỹ thuật**: Gọi điểm cuối kiểm tra hoặc chạy tập lệnh chẩn đoán dòng lệnh khi kiểm tra sau triển khai.

**e. Điều kiện trước**
- Dịch vụ web PHP/Apache đang khởi chạy (đối với chế độ `live`).
- Để vượt qua kiểm tra `ready`, máy chủ cơ sở dữ liệu MySQL phải sẵn sàng tiếp nhận kết nối và thực thi được truy vấn `SELECT 1`.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Loại kiểm tra (`check`) | Chuỗi ký tự | Không | Tham số truy vấn GET trên điểm cuối sức khỏe | Giá trị `live` (mặc định nếu bỏ trống một số nhánh hoặc tùy chọn kiểm tra sẵn sàng `ready`) | Chọn chế độ kiểm tra sống tiến trình hoặc kiểm tra sẵn sàng kết nối hạ tầng |

**g. Quy trình nghiệp vụ**
1. Khi bộ giám sát hạ tầng gọi điểm cuối với chế độ `live`, dịch vụ sức khỏe trả về ngay lập tức trạng thái hợp lệ (mã HTTP 200) mà không chạm vào cơ sở dữ liệu hay dịch vụ ngoài.
2. Khi gọi với chế độ `ready`, dịch vụ sức khỏe thực thi truy vấn nhẹ `SELECT 1` trên kết nối cơ sở dữ liệu hiện hành và kiểm tra khả năng ghi vào thư mục lưu tệp tải lên; nếu cả hai đạt, trả mã HTTP 200, ngược lại bắt mọi ngoại lệ không lộ chi tiết và trả mã HTTP 503.
3. Trong mọi phản hồi, hệ thống phát tiêu đề định danh truy vết yêu cầu `X-Request-ID` và ẩn toàn bộ thông tin cấu hình nhạy cảm.
4. Khi Quản trị viên kỹ thuật chạy tập lệnh chẩn đoán dòng lệnh, công cụ kiểm tra lần lượt DB, khả năng gọi mô hình nhúng AI, mật độ vector đã lập chỉ mục và trạng thái nhóm tài khoản quản trị.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Hạ tầng Docker / Người vận hành | Gửi yêu cầu HTTP GET kèm tham số `check=live` hoặc `check=ready` | Định tuyến tới điểm cuối sức khỏe và khởi tạo ngữ cảnh truy vết yêu cầu |
| 2 | Hệ thống | Phân nhánh kiểm tra sức sống (không CSDL) hoặc kiểm tra độ sẵn sàng (kiểm tra CSDL và thư mục lưu trữ) | Tổng hợp trạng thái nhị phân sẵn sàng hay không sẵn sàng |
| 3 | Hệ thống | Đóng gói JSON trạng thái tối giản, gắn header `X-Request-ID` | Trả về mã HTTP 200 (`status: ok`) hoặc HTTP 503 (`status: unavailable`) mà không lộ thông điệp lỗi gốc |

**i. Luồng thay thế**
- **Kiểm tra chẩn đoán đầy đủ qua dòng lệnh**: Quản trị viên thực thi tập lệnh kiểm tra trên máy chủ để xem báo cáo chi tiết về CSDL, AI embedding và quyền quản trị viên mà không phụ thuộc điểm cuối công khai.

**j. Luồng ngoại lệ**
- **Dương tính giả khi kiểm tra quyền ghi thư mục tải lên trong container** *(lỗi thực tế ghi nhận trong mã nguồn)*: Trong chế độ kiểm tra sẵn sàng, hàm kiểm tra thư mục tải lên tính đường dẫn tương đối đi lên nhiều cấp thư mục gốc rồi nối tên thư mục nguồn; bên trong môi trường container triển khai, đường dẫn tính ra trỏ tới một thư mục không tồn tại, và vì bước kiểm tra quyền ghi chỉ chạy khi thư mục tồn tại nên kết quả lưu trữ luôn giữ mặc định khỏe mạnh ngay cả khi thư mục tải lên thật bị mất quyền ghi.

**k. Quy tắc nghiệp vụ**
- `BR-G19-08`: Điểm cuối kiểm tra sức sống (`live`) không được phép phụ thuộc vào cơ sở dữ liệu để tránh khởi động lại container dây chuyền khi CSDL bảo trì ngắn.
- `BR-G19-09`: Điểm cuối sẵn sàng (`ready`) tuyệt đối không được xuất chi tiết lỗi ngoại lệ, chuỗi kết nối hay đường dẫn vật lý máy chủ trong thân JSON trả ra công khai; chi tiết kỹ thuật chỉ ghi vào log nội bộ gắn kèm mã truy vết.

**l. Dữ liệu đầu ra**
- Phản hồi JSON chuẩn hóa có các trường `status` (`ok` hoặc `unavailable`), `check` (`live` hoặc `ready`) và header `X-Request-ID`.
- Báo cáo dòng lệnh trạng thái từng thành phần (khi chạy công cụ chẩn đoán CLI).

**m. Điều kiện sau**
- **Thành công**: Container điều phối nhận mã HTTP 200 ổn định; khi ngắt CSDL, chế độ `ready` trả chính xác HTTP 503.
- **Thất bại**: Do sai đường dẫn kiểm tra thư mục tải lên trong môi trường container, sự cố thiếu quyền ghi thư mục lưu trữ sẽ không bị phát hiện bởi `check=ready`.

**n. Dữ liệu liên quan**
- Kiểm tra kết nối trực tiếp tới kết nối PDO MySQL hiện hành bằng câu lệnh `SELECT 1` (không đọc/ghi dữ liệu nghiệp vụ).

**o. Mối liên hệ với các chức năng khác**
- Dùng chung thành phần sinh mã truy vết yêu cầu và ghi log vận hành với chức năng giám sát vận hành (`FN-G19-02`).
- Cấu hình trực tiếp vào quy tắc kiểm tra sức khỏe của hạ tầng container triển khai.

**p. Kỹ thuật triển khai**
- Tách điểm cuối HTTP thành lớp dịch vụ tách biệt cho phép kiểm thử đơn vị độc lập với kết nối cơ sở dữ liệu giả lập hoặc thất bại chủ động.
- Tích hợp khai báo kiểm tra định kỳ trực tiếp trong tệp cấu hình dịch vụ Docker Compose.

**q. Ý nghĩa thực tiễn**
Là một điểm sáng trong kiến trúc vận hành: phân định rõ ranh giới `liveness` và `readiness`, tuân thủ nghiêm nguyên tắc không rò rỉ thông tin nhạy cảm và có bộ kiểm thử tự động xác nhận. Chỉ cần chỉnh lại cách dò đường dẫn thư mục tải lên cho khớp với cấu trúc gắn thư mục của container là cơ chế sẵn sàng sẽ phản ánh trung thực hoàn toàn tình trạng hạ tầng lưu trữ.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Điểm cuối HTTP kiểm tra sức khỏe và dịch vụ nền đã triển khai chuẩn mực theo hai chế độ `live` và `ready`, gắn vào cấu hình kiểm tra container thực tế và vượt qua đầy đủ các ca kiểm thử sẵn sàng vận hành. Hạn chế duy nhất đã xác minh trong mã nguồn là lỗi tính toán sai đường dẫn thư mục tải lên bên trong môi trường Docker container khiến bước kiểm tra quyền ghi lưu trữ ở chế độ `ready` bỏ qua và mặc định trả về trạng thái khỏe mạnh (dương tính giả).

**s. Bằng chứng mã nguồn**
- Điểm cuối HTTP và dịch vụ: `src/api/health.php` (dòng 1–45) và `src/shared/Infrastructure/Observability/HealthService.php` (dòng 1–108):
  - `checkLiveness()` trả JSON `{"status":"ok","check":"live"}` với mã 200.
  - `checkReadiness()` chạy `SELECT 1`, trả 200 hoặc 503 `{"status":"unavailable","check":"ready"}`, gắn `X-Request-ID`.
  - Lỗi đường dẫn tại dòng 78–81 của `HealthService.php`: kiểm tra `dirname(__DIR__, 4) . '/src/uploads'` trong khối `if (is_dir($uploadsDir))`, không khớp thư mục `/var/www/html/uploads` trong Docker nên giữ `$storageHealthy = true` (dương tính giả).
- Khai báo hạ tầng container: `docker-compose.yml` (dòng 22–26: healthcheck trỏ `/api/health.php?check=live`).
- Công cụ chẩn đoán CLI bổ sung: `src/scripts/defense_healthcheck.php` (dòng 1–83).
- Kiểm thử liên quan: `src/tests/test_m73_operational_readiness.php` (ca `HEALTH-01..04`), `src/tests/test_m74_deployment_performance.php` (dòng 102), `src/tests/test_m75_final_readiness.php` (dòng 206), `src/tests/test_d11_db_bootstrap_exit.php`.

---

### 8.5. Tiện ích sao lưu, khôi phục cơ sở dữ liệu và cơ chế bảo vệ thao tác phá hủy

**a. Mã chức năng**
- `FN-G19-05`: Tiện ích sao lưu, khôi phục cơ sở dữ liệu và cơ chế bảo vệ thao tác phá hủy
  - `FN-G19-05.1`: Sao lưu cơ sở dữ liệu nén ngoại vi qua dòng lệnh CLI
  - `FN-G19-05.2`: Khôi phục cơ sở dữ liệu có xác nhận hai lớp qua dòng lệnh CLI
  - `FN-G19-05.3`: Lớp chắn truy cập CLI và cơ chế bảo vệ chống xóa nhầm cơ sở dữ liệu sản xuất

**b. Mô tả chức năng**
Chức năng cung cấp bộ công cụ quản trị dữ liệu ở tầng hệ thống gồm tập lệnh sao lưu toàn bộ cơ sở dữ liệu sang tệp SQL nén Gzip đặt ngoài thư mục web kèm tệp chặn truy cập Apache, tập lệnh khôi phục dữ liệu từ bản sao lưu có rào cản an toàn nghiêm ngặt, trình chắn dùng chung từ chối mọi yêu cầu truy cập từ trình duyệt bằng mã HTTP 404, và cơ chế bảo vệ chống thực thi các kịch bản kiểm thử phá hủy trên cơ sở dữ liệu sản xuất.

**c. Mục đích**
- Bảo toàn dữ liệu học vụ trước các đợt nâng cấp, thay đổi cấu trúc hoặc sự cố dữ liệu nghiêm trọng.
- Loại trừ hoàn toàn nguy cơ lộ tệp sao lưu qua giao thức HTTP hoặc bị người lạ kích hoạt xóa/ghi đè cơ sở dữ liệu sản xuất từ web hay khi chạy nhầm bộ dữ liệu kiểm thử.

**d. Tác nhân tham gia**
- **Quản trị kỹ thuật (IT Admin)**: Thực thi lệnh sao lưu và khôi phục trực tiếp qua cửa sổ dòng lệnh máy chủ.
- **Nhà phát triển / Bộ chạy kiểm thử**: Chịu sự kiểm soát của rào chắn bảo vệ thao tác phá hủy khi chạy kịch bản gieo dữ liệu hoặc dọn dẹp môi trường kiểm thử.

**e. Điều kiện trước**
- Bắt buộc thực thi qua môi trường dòng lệnh CLI; mọi truy cập qua trình duyệt HTTP bị trả về 404 ngay lập tức.
- Trên môi trường thực thi cần cài sẵn công cụ dòng lệnh của máy khách MySQL và trình nén Gzip.
- Thao tác khôi phục yêu cầu bật biến môi trường cho phép khôi phục sản xuất và truyền đủ tham số tệp nguồn cùng cờ xác nhận tường minh.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Thông số kết nối CSDL | Chuỗi / Số | Có | Cấu hình môi trường (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT`) | Mật khẩu truyền qua biến môi trường tiến trình cô lập (không hiện trên danh sách tiến trình OS) | Kết nối trích xuất hoặc nạp lại cơ sở dữ liệu |
| Tham số đường dẫn tệp sao lưu (`--file=`) | Chuỗi đường dẫn | Có (khi khôi phục) | Đối số CLI | Tệp phải tồn tại và có dung lượng lớn hơn 0 byte; hỗ trợ tệp SQL thuần hoặc bản nén Gzip | Nguồn dữ liệu để phục hồi cơ sở dữ liệu |
| Cờ cho phép khôi phục và xác nhận (`ALLOW_PRODUCTION_RESTORE=1`, `--confirm`) | Cờ môi trường & Đối số CLI | Có (khi khôi phục) | Môi trường + Đối số CLI | Phải thỏa mãn đồng thời cả hai điều kiện mới cho chạy lệnh nạp | Ngăn khôi phục đè dữ liệu ngoài ý muốn |
| Cờ cho phép xóa dữ liệu thử nghiệm (`ALLOW_DESTRUCTIVE_TEST_DB=1`) | Biến môi trường | Có (khi chạy thao tác phá hủy) | Môi trường chạy kiểm thử | Tên CSDL không được là CSDL sản xuất, phải mang hậu tố kiểm thử hợp lệ, không trùng host hay UUID máy chủ sản xuất | Ngăn kịch bản phá hủy xóa nhầm dữ liệu thật |

**g. Quy trình nghiệp vụ**
1. **Lớp chắn truy cập web**: Mọi tập lệnh bảo trì, sao lưu, khôi phục đều kiểm tra giao diện thực thi ngay dòng đầu tiên; nếu không phải CLI thì lập tức dừng với mã HTTP 404; ngoài ra tệp cấu hình máy chủ web chặn truy cập toàn bộ thư mục chứa tập lệnh.
2. **Quy trình sao lưu**: Tập lệnh tạo thư mục lưu bản sao lưu nằm ngoài thư mục gốc web công khai và ghi kèm tệp chặn truy cập HTTP; khởi chạy tiến trình con trích xuất toàn bộ cơ sở dữ liệu truyền mật khẩu qua biến môi trường bảo mật, dẫn luồng qua bộ nén Gzip, kiểm tra tệp kết quả khác rỗng rồi ghi log vận hành hoàn tất.
3. **Quy trình khôi phục**: Tập lệnh kiểm tra hai lớp khóa an toàn (biến môi trường cho phép và cờ xác nhận), xác minh tệp đầu vào tồn tại và không rỗng, giải nén (nếu là bản nén Gzip) và dẫn luồng vào trình nạp MySQL qua giao thức an toàn rồi ghi nhận trạng thái.
4. **Quy trình bảo vệ thao tác phá hủy**: Trước khi thực hiện cắt bảng hoặc chèn lại dữ liệu thử nghiệm hàng loạt, hệ thống kiểm tra đa tầng gồm tên CSDL hiện tại, hậu tố tên CSDL hợp lệ, biến môi trường cho phép, tên máy chủ CSDL không thuộc cụm sản xuất và mã định danh máy chủ cơ sở dữ liệu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị kỹ thuật | Thực thi lệnh sao lưu CSDL qua cửa sổ dòng lệnh trên máy chủ | Xác minh môi trường dòng lệnh CLI, chuẩn bị thư mục ngoài webroot và sinh tệp cấu hình chặn web |
| 2 | Hệ thống | Truyền mật khẩu qua biến môi trường tiến trình con và gọi trích xuất nén Gzip | Ghi tệp sao lưu nén Gzip, kiểm tra kích thước > 0 và ghi log vận hành thành công |
| 3 | Quản trị kỹ thuật (khi cần khôi phục) | Chạy lệnh khôi phục kèm biến môi trường cho phép, đường dẫn tệp và cờ xác nhận | Kiểm tra đầy đủ điều kiện an toàn và tệp nguồn hợp lệ |
| 4 | Hệ thống | Đọc hoặc giải nén luồng SQL nạp lại vào cơ sở dữ liệu mục tiêu | Cập nhật dữ liệu và xuất mã thoát kết quả |

**i. Luồng thay thế**
- **Khôi phục từ tệp SQL không nén**: Nếu đường dẫn chỉ định là tệp sao lưu SQL thuần chưa nén Gzip, tập lệnh khôi phục bỏ qua bước giải nén và nạp trực tiếp luồng văn bản vào máy khách MySQL.

**j. Luồng ngoại lệ**
- **Truy cập từ trình duyệt HTTP**: Bị chặn ở hai lớp (cấu hình chặn thư mục máy chủ web và lớp chắn CLI trả về mã HTTP 404).
- **Thiếu công cụ nhị phân máy khách MySQL trong container PHP** *(nguy cơ môi trường thực tế)*: Vì tập lệnh gọi tiến trình hệ điều hành bên ngoài (`mysqldump`, `mysql`), việc chạy trực tiếp bên trong container PHP tối giản nếu chưa cài gói máy khách MySQL sẽ báo lỗi không tìm thấy lệnh thực thi; đồng thời cấu hình hệ thống chưa có tác vụ tự động lập lịch sao lưu định kỳ hay chính sách xóa xoay vòng bản sao lưu cũ.
- **Thiếu ca kiểm thử gọi trực tiếp bộ bảo vệ phá hủy** *(ghi nhận kiểm toán)*: Dù bộ kiểm thử sẵn sàng vận hành đã kiểm tra tốt phần sao lưu và chống lộ đường dẫn web, không có bài kiểm thử đơn vị nào trong bộ kiểm thử gọi trực tiếp hàm bảo vệ thao tác phá hủy để xác nhận mọi nhánh chặn, và một số tập lệnh gieo dữ liệu ngoài luồng (như tập lệnh bổ sung hồ sơ điện tử) chưa gọi bộ bảo vệ này.

**k. Quy tắc nghiệp vụ**
- `BR-G19-10`: Tuyệt đối không truyền mật khẩu cơ sở dữ liệu trực tiếp trên dòng tham số câu lệnh (`-p...`) để tránh lộ mật khẩu trong bảng tiến trình hệ điều hành; bắt buộc truyền qua biến môi trường riêng của tiến trình con.
- `BR-G19-11`: Mọi tệp sao lưu phải lưu bên ngoài thư mục phục vụ web công khai và không được chấp nhận bản sao lưu có dung lượng 0 byte.
- `BR-G19-12`: Thao tác xóa/làm sạch dữ liệu phục vụ kiểm thử bị cấm chạy trên cơ sở dữ liệu chính `smart_thesis` hoặc trên máy chủ có định danh trùng máy chủ sản xuất.

**l. Dữ liệu đầu ra**
- Tệp sao lưu nén Gzip trong thư mục ngoại vi kèm tệp cấu hình chặn web.
- Bản ghi nhật ký vận hành JSON Lines ghi nhận sự kiện sao lưu/khôi phục và mã thoát tiến trình CLI (`0` thành công, khác `0` thất bại).

**m. Điều kiện sau**
- **Thành công**: Có bản sao lưu nén nguyên vẹn ngoài vùng truy cập HTTP hoặc dữ liệu được khôi phục an toàn theo yêu cầu có chủ đích.
- **Thất bại**: Nếu thiếu điều kiện xác nhận hoặc vi phạm rào cản bảo vệ cơ sở dữ liệu sản xuất, tiến trình dừng ngay trước khi đọc hoặc thay đổi dữ liệu.

**n. Dữ liệu liên quan**
- Bao quát toàn bộ 57 bảng của lược đồ cơ sở dữ liệu chuẩn khi sao lưu/khôi phục vật lý, và kiểm tra biến định danh máy chủ cơ sở dữ liệu cùng tên cơ sở dữ liệu hiện hành tại hàm bảo vệ phá hủy.

**o. Mối liên hệ với các chức năng khác**
- Ghi nhật ký qua hạ tầng log vận hành của `FN-G19-02`.
- Cung cấp lớp chắn bảo vệ cho các tập lệnh gieo dữ liệu và công cụ thử nghiệm thuộc Nhóm 20 (`FN-G20-05`).

**p. Kỹ thuật triển khai**
- Sử dụng tiến trình con với ống dẫn luồng chuẩn và truyền biến môi trường cô lập để thực thi trích xuất, giải nén và nạp dữ liệu mà không lộ mật khẩu trên danh sách tiến trình hệ điều hành.
- Áp dụng lớp bảo vệ nhiều tầng gồm cấu hình chặn truy cập thư mục web, kiểm tra giao diện dòng lệnh, cờ biến môi trường và định danh máy chủ.

**q. Ý nghĩa thực tiễn**
Thiết kế bảo mật của bộ công cụ sao lưu, khôi phục và bảo vệ dữ liệu phá hủy đạt mức độ kỷ luật kỹ thuật cao, giải quyết triệt để các rủi ro lộ dữ liệu sao lưu qua web, lộ mật khẩu qua tham số dòng lệnh và xóa nhầm CSDL thật trong quá trình phát triển hay kiểm thử.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Toàn bộ mã nguồn sao lưu, khôi phục, lớp chắn truy cập CLI, tệp chặn truy cập thư mục web và hàm bảo vệ cơ sở dữ liệu sản xuất đã được cài đặt hoàn chỉnh với các kiểm soát bảo mật chặt chẽ, đồng thời lớp chặn truy cập web và kịch bản sao lưu đã có các ca kiểm thử xác minh trong bộ kiểm thử sẵn sàng vận hành. Tuy nhiên, chức năng vẫn còn hạn chế về mặt vận hành thực tế: (1) chưa tích hợp lịch chạy tự động định kỳ và cơ chế tự động dọn dẹp các bản sao lưu quá cũ; (2) phụ thuộc công cụ nhị phân dòng lệnh MySQL/Gzip tại container thực thi vốn chưa được xác nhận cài đặt mặc định trong cấu hình dựng ảnh PHP; và (3) bản thân hàm bảo vệ thao tác phá hủy chưa có bộ kiểm thử đơn vị chuyên biệt trực tiếp kích hoạt từng điều kiện từ chối, đồng thời chưa được nhúng bắt buộc vào toàn bộ các tập lệnh tạo dữ liệu giả ở nhóm công cụ phụ trợ.

**s. Bằng chứng mã nguồn**
- Tập lệnh sao lưu CSDL: `src/scripts/backup_db.php` (dòng 1–131: chặn `PHP_SAPI !== 'cli'` trả 404; lưu tại `dirname(__DIR__, 2) . '/backups'` kèm `.htaccess` `Require all denied`; dùng `MYSQL_PWD` với `proc_open()` chạy `mysqldump | gzip`; kiểm tra kích thước > 0; ghi `AppLogger`).
- Tập lệnh khôi phục CSDL: `src/scripts/restore_db.php` (dòng 1–159: chặn `PHP_SAPI !== 'cli'` trả 404; đòi `Env::getInt('ALLOW_PRODUCTION_RESTORE', 0) === 1`, `--file=`, `--confirm`; hỗ trợ `.sql` và `gunzip -c .sql.gz` qua `MYSQL_PWD` vào `mysql`).
- Lớp chắn CLI và chặn truy cập web: `src/scripts/cli_guard.php` (dòng 1–13), `src/scripts/.htaccess` (`Require all denied`), `src/.htaccess` (dòng 6 chặn `scripts/`).
- Bảo vệ thao tác phá hủy: `src/config/destructive_guard.php` (dòng 1–44: `require_destructive_db_guard()` chặn tên DB `smart_thesis`, yêu cầu hậu tố `_test`, `_cert`, `_ci`, `_recovery_smoke`, đòi `ALLOW_DESTRUCTIVE_TEST_DB=1`, chặn host `smart_mysql*` và `@@server_uuid` sản xuất).
- Kiểm thử liên quan: `src/tests/test_m73_operational_readiness.php` (ca `BACKUP-01..05`, `WEB-EXPOSURE-01`), `src/tests/test_m75_final_readiness.php` (dòng 191–195).

---

## Tổng kết nhóm 19

### Bảng tổng kết trạng thái triển khai

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai |
| :--- | :--- | :---: | :--- |
| `FN-G19-01` | Quản trị cấu hình hệ thống, biến môi trường và bàn giao hồ sơ hành chính | 3 | Đã triển khai nhưng còn hạn chế |
| `FN-G19-02` | Nhật ký kiểm toán hệ thống, log vận hành và nhật ký két bảo mật | 3 | Đã triển khai nhưng còn hạn chế |
| `FN-G19-03` | Chẩn đoán toàn vẹn cơ sở dữ liệu, dữ liệu mồ côi và bảng điều khiển rà soát đạo văn | 2 | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G19-04` | Giám sát sức khỏe hệ thống Health Check | 2 | Đã triển khai nhưng còn hạn chế |
| `FN-G19-05` | Tiện ích sao lưu, khôi phục cơ sở dữ liệu và cơ chế bảo vệ thao tác phá hủy | 3 | Đã triển khai nhưng còn hạn chế |
| **Tổng cộng** | **5 chức năng** | **13** | **4 Đã triển khai nhưng còn hạn chế; 1 Đang triển khai hoặc chưa hoàn chỉnh** |

### Danh sách sai lệch thực tế giữa tài liệu, giao diện và mã nguồn/CSDL

1. **Sai lệch hoàn toàn chức năng tại đường dẫn kiểm tra toàn vẹn CSDL (`FN-G19-03`)**: Tài liệu danh mục (`FC-023`) mô tả `src/admin/integrity_check.php` là công cụ kiểm tra toàn vẹn CSDL và dữ liệu mồ côi, nhưng mã nguồn thực tế là giao diện quét đạo văn đề cương bằng trí tuệ nhân tạo có nút cài đặt/xóa cache vector giả lập `setTimeout()` và lỗ hổng `innerHTML`; công cụ kiểm tra mồ côi thực thụ chỉ là tập lệnh dòng lệnh `src/scripts/check_orphans.php` chỉ quét bảng `registrations` trạng thái `pending`.
2. **Gán hàng loạt khóa POST không kiểm soát và rủi ro XSS tại trang cài đặt (`FN-G19-01`)**: `src/admin/settings.php` (dòng 34–40) lặp ghi mọi trường POST vào bảng `system_settings` không lọc allowlist, bỏ qua `updated_by`, xuất giá trị ra HTML không gọi `htmlE()` (dòng 121, 142, 146, 150), đồng thời khóa hạn nộp ở đây lệch với tên khóa được `NotificationService` đọc.
3. **Lỗi nạp môi trường trong Docker và cắt chuỗi mật khẩu tại ký tự `#` (`FN-G19-01`)**: `src/shared/Infrastructure/Configuration/Env.php` (dòng 22–25) dò sai đường dẫn `/src/.env` trong container, và cả `Env.php` lẫn `src/config/env.php` đều cắt chuỗi từ dấu `#` đầu tiên mà không kiểm tra bối cảnh chú thích.
4. **Trình ghi log vận hành đọc sai khóa phiên người dùng và thiếu ghi nhận `security_vault_logs` (`FN-G19-02`)**: `AppLogger.php` (dòng 93–96) đọc `$_SESSION['user']['id']`/`['role']` không khớp cấu trúc thực `$_SESSION['user_id']`/`['role']`; `src/admin/system_logs.php` thiếu kẹp biên `$limit >= 1`; bảng `security_vault_logs` tồn tại trong `database/schema_canon_v3.sql` nhưng không có luồng đọc/ghi nào trong `src/`.
5. **Kiểm tra sức khỏe thư mục tải lên gây dương tính giả (`FN-G19-04`)**: `HealthService.php` (dòng 78–81) kiểm tra đường dẫn `dirname(__DIR__, 4) . '/src/uploads'` không tồn tại bên trong container `/var/www/html`, dẫn đến luồng `check=ready` luôn báo trạng thái lưu trữ khỏe mạnh dù đường dẫn thực bị lỗi.
6. **Lịch trình sao lưu và kiểm chứng hàm bảo vệ phá hủy chưa khép kín (`FN-G19-05`)**: `src/scripts/backup_db.php` chưa có lịch chạy tự động hay cơ chế xoay vòng bản sao cũ, và chưa có kiểm thử tự động nào gọi trực tiếp `require_destructive_db_guard()` trong `src/config/destructive_guard.php`.
