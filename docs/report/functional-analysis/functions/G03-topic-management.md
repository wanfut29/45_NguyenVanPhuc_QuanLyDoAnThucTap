# Nhóm 03: Quản lý đề tài

Tài liệu này trình bày chi tiết đặc tả nghiệp vụ, quy trình xử lý, quy tắc ràng buộc, mô hình dữ liệu và hiện trạng triển khai của 6 chức năng thuộc **Nhóm 03: Quản lý đề tài** trên hệ thống **Smart-Thesis**, đối chiếu trực tiếp từ mã nguồn thực tế và lược đồ cơ sở dữ liệu chuẩn hóa phiên bản 3.

---

### 8.1. Tạo, chỉnh sửa, xóa đề tài và mở đợt đề tài

**a. Mã chức năng**
- `FN-G03-01`: Tạo, chỉnh sửa, xóa đề tài và mở đợt đề tài
  - `FN-G03-01.1`: Giảng viên tạo mới, chỉnh sửa, đóng/mở và xóa mềm đề tài hướng dẫn
  - `FN-G03-01.2`: Quản trị viên quản lý danh mục đề tài nội bộ và theo dõi đề tài doanh nghiệp
  - `FN-G03-01.3`: Dịch vụ kiểm định tiêu đề, kiểm tra trùng lặp và phân loại màu bìa đề tài
  - `FN-G03-01.4`: Hiện trạng liên kết phân đợt mở đề tài

**b. Mô tả chức năng**
Chức năng cho phép Giảng viên và Quản trị viên khởi tạo các đề tài khóa luận tốt nghiệp và thực tập tốt nghiệp, thiết lập số lượng sinh viên tối đa mỗi đề tài, chỉnh sửa nội dung mô tả, đóng hoặc mở nhận đăng ký, xóa mềm đề tài không còn sử dụng và sinh vector ngữ nghĩa phục vụ gợi ý. Theo thiết kế cơ sở dữ liệu chuẩn hóa, đề tài có thể được phân bổ vào từng đợt mở cụ thể qua bảng liên kết đợt đề tài.

**c. Mục đích**
- Xây dựng nguồn đề tài phong phú, phân loại rõ ràng giữa Khóa luận tốt nghiệp và Thực tập tốt nghiệp, giúp sinh viên tra cứu và đăng ký.
- Ngăn chặn tạo tiêu đề trùng lặp về mặt câu chữ hoặc ngữ nghĩa gần giống, đồng thời bảo toàn lịch sử bằng xóa mềm.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Giảng viên (`lecturer`), Quản trị viên (`admin`, `it_admin`, `secretary`).
- **Tác nhân phụ**: Dịch vụ AI sinh vector nhúng mô tả đề tài (sau bước khử PII và kiểm tra chính sách AI).
- **Trách nhiệm từng bên**:
  - Giảng viên biên soạn tiêu đề, mô tả chuyên sâu, loại đề tài và số sinh viên tối đa; quản lý các đề tài của chính mình.
  - Quản trị viên quản lý kho đề tài toàn trường và bổ sung đề tài khi cần.
  - Hệ thống xác thực CSRF, kiểm tra quyền sở hữu khi sửa/xóa, cập nhật vector mô tả và thực hiện xóa mềm an toàn.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò giảng viên hoặc nhóm vai trò quản trị.
- Đối với thao tác sửa hoặc xóa đề tài của giảng viên: người thao tác phải là giảng viên sở hữu đề tài (hoặc quản trị viên có quyền quản trị đề tài).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `title` | Chuỗi ký tự | Có | Biểu mẫu POST | Tối đa 255 ký tự; không rỗng | Tên đề tài khóa luận hoặc thực tập |
| `description` | Văn bản (`text`) | Có | Biểu mẫu POST | Không rỗng | Mô tả chi tiết nội dung, mục tiêu và yêu cầu công nghệ |
| `type` | Chuỗi liệt kê | Có | Biểu mẫu POST | Thuộc hai giá trị `thesis` hoặc `internship` | Phân loại đề tài (quyết định màu bìa xanh lá hoặc xanh dương) |
| `max_slots` | Số nguyên | Có | Biểu mẫu POST | Số nguyên dương (`>= 1`) | Số lượng sinh viên tối đa được nhận cho đề tài |
| `status` | Chuỗi liệt kê | Không | Biểu mẫu sửa đề tài | Thuộc `open` hoặc `closed` | Trạng thái mở hoặc đóng nhận đăng ký |
| `topic_id` | Số nguyên dương | Có (khi sửa/xóa) | Biểu mẫu POST | Đề tài tồn tại và chưa bị xóa mềm | Mã định danh đề tài cần tác động |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Hợp lệ theo trình quản lý CSRF | Chống giả mạo yêu cầu tạo/sửa/xóa |

**g. Quy trình nghiệp vụ**
1. Giảng viên hoặc Quản trị viên mở trang tạo/quản lý đề tài, điền tiêu đề, mô tả, phân loại và số lượng tối đa rồi gửi biểu mẫu POST kèm mã CSRF.
2. Hệ thống xác thực CSRF, tạo đối tượng đề tài nguồn giảng viên với trạng thái phê duyệt mặc định là đã duyệt (`approved`) và trạng thái nhận đăng ký là mở (`open`), sau đó gọi Use Case tạo đề tài qua cầu nối Đề tài.
3. **Điểm bất thường trong kiểm tra trùng lặp**: Mặc dù tầng ứng dụng có Use Case riêng kiểm tra trùng tiêu đề (so khớp chính xác và gần đúng) và cờ tùy chọn bật kiểm tra trùng khi tạo đề tài, cả ba điểm vào giao diện (trang thêm đề tài giảng viên, trang danh sách đề tài giảng viên và trang quản trị đề tài) đều truyền tham số tắt kiểm tra trùng lặp (`check_duplicate = false`), khiến chức năng kiểm tra trùng tự động khi tạo mới thực tế bị vô hiệu hóa ở giao diện.
4. Sau khi lưu đề tài thành công ở trang giảng viên, hệ thống kiểm tra chính sách xử lý AI bên ngoài, khử thông tin định danh cá nhân (PII) trên nội dung tiêu đề/mô tả và gọi dịch vụ AI tạo vector lưu vào trường vector mô tả của đề tài.
5. Khi thực hiện xóa đề tài, Use Case xóa kiểm tra quyền sở hữu (giảng viên chỉ xóa được đề tài của mình) và cập nhật đồng thời cả hai cột xóa mềm (`is_deleted = 1` và `deleted_at = thời điểm hiện tại`).
6. **Khoảng trống liên kết đợt mở đề tài**: Lược đồ CSDL có bảng liên kết đợt đề tài nhằm ánh xạ nhiều-nhiều giữa đề tài và đợt đăng ký, nhưng quá trình tạo/sửa đề tài hiện tại không chèn bất kỳ bản ghi nào vào bảng này và chưa có màn hình gán đề tài vào đợt cụ thể.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giảng viên / Quản trị viên | Truy cập giao diện quản lý hoặc thêm đề tài | Hiển thị danh sách đề tài hiện hữu và biểu mẫu nhập thông tin đề tài mới |
| 2 | Giảng viên / Quản trị viên | Nhập tiêu đề, mô tả, loại đề tài, số slot tối đa và gửi POST | Xác thực CSRF và gọi cầu nối Đề tài (với tùy chọn bỏ qua kiểm tra trùng) |
| 3 | Hệ thống | Lưu đề tài vào bảng đề tài; nếu là giảng viên thì khử PII và sinh vector mô tả | Hoàn tất lưu bản ghi đề tài và vector ngữ nghĩa (nếu AI khả dụng) |
| 4 | Giảng viên / Quản trị viên | Chọn sửa thông tin, đóng/mở hoặc xóa đề tài | Kiểm tra quyền sở hữu và CSRF; cập nhật thông tin hoặc đánh dấu xóa mềm đồng bộ hai cột |

**i. Luồng thay thế**
- **A1 — Kiểm định tên đề tài riêng qua dịch vụ/Use Case**: Khi được gọi trực tiếp với cờ kiểm tra trùng lặp bật lên (hoặc qua dịch vụ kiểm định tên đề tài), hệ thống rà soát trùng lặp chính xác/gần đúng và tự động xác định màu bìa (`green` cho Khóa luận, `blue` cho Thực tập).
- **A2 — Tạo đề tài khi AI ngoại tuyến**: Nếu dịch vụ tạo vector không khả dụng hoặc chính sách AI từ chối, đề tài vẫn được lưu vào cơ sở dữ liệu mà không làm gián đoạn nghiệp vụ lõi.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Bỏ qua kiểm tra trùng lặp từ giao diện**: Do tất cả điểm vào giao diện đều truyền tắt kiểm tra trùng lặp, người dùng vẫn có thể tạo các đề tài có tiêu đề trùng nhau hoàn toàn.
- **E2 (Có bằng chứng mã nguồn) — Thiếu quyền sở hữu khi xóa hoặc sửa**: Từ chối thao tác và trả lỗi vi phạm quyền sở hữu nếu giảng viên cố tác động lên đề tài của giảng viên khác.
- **E3 (Khoảng trống chức năng) — Bảng phân đợt mở đề tài bị bỏ ngỏ**: Không có logic tạo bản ghi liên kết đợt đề tài trong quá trình giảng viên hoặc quản trị viên mở đề tài.

**k. Quy tắc nghiệp vụ**
- `BR-G03-01`: Đề tài loại Khóa luận tốt nghiệp tương ứng quy cách đóng bìa xanh lá (`green`), Thực tập tốt nghiệp tương ứng bìa xanh dương (`blue`).
- `BR-G03-02`: Xóa đề tài phải thực hiện xóa mềm đồng bộ cả hai dấu vết (`is_deleted = 1` và `deleted_at`) để không phá vỡ lịch sử các đăng ký liên quan.
- `BR-G03-03` (**Quy tắc bị bỏ qua tại tầng trình diễn**): Kiểm tra trùng lặp tiêu đề đã có sẵn ở tầng ứng dụng/kho lưu trữ nhưng bị tắt chủ động ở tất cả giao diện tạo đề tài, làm vô hiệu hóa rào cản chống trùng tiêu đề lúc nhập liệu.

**l. Dữ liệu đầu ra**
- Bản ghi đề tài mới hoặc được cập nhật/xóa mềm trong bảng đề tài.
- Vector mô tả nhúng (chuỗi JSON) lưu cùng bản ghi đề tài.
- Thông báo thành công hoặc lỗi qua flash message trên giao diện.

**m. Điều kiện sau**
- **Khi thành công**: Đề tài ở trạng thái `open` và `approved` xuất hiện ngay trong danh mục tra cứu đề tài nội bộ của sinh viên; khi xóa mềm, đề tài ẩn khỏi các truy vấn hoạt động.
- **Khi thất bại**: Dữ liệu đề tài giữ nguyên; thông báo lỗi CSRF, thiếu trường bắt buộc hoặc không đủ quyền được hiển thị.

**n. Dữ liệu liên quan**
- Bảng `topics`: khóa chính `id`; khóa ngoại `lecturer_id` -> `users(id)`, `creator_id` -> `users(id)`; các cột `title`, `description`, `max_slots`, `source`, `status`, `approval_status`, `type`, `description_vector`, `deleted_at`, `is_deleted`.
- Bảng `topic_offerings`: khóa chính tổ hợp `(topic_id, round_id)`; khóa ngoại `topic_id` -> `topics(id)`, `round_id` -> `registration_rounds(id)` — tồn tại trong lược đồ nhưng không được ghi bởi luồng tạo đề tài.
- Bảng `enterprise_topics`: được quản trị viên xem kết hợp trong trang danh mục đề tài.

**o. Mối liên hệ với các chức năng khác**
- Tạo nguồn đề tài đầu vào cho `FN-G03-03` (Tìm kiếm danh mục đề tài), `FN-G04-01` (Đăng ký đề tài) và `FN-G04-04` (Phân bổ tự động).
- Liên quan trực tiếp đến dịch vụ kiểm tra trùng lặp và phân tích chất lượng tại `FN-G03-05`.

**p. Kỹ thuật triển khai**
- Áp dụng mô hình Clean Architecture qua cầu nối Đề tài: Use Case tạo đề tài, xóa đề tài và kiểm định tên đề tài tách biệt khỏi giao diện.
- Tích hợp lớp khử thông tin định danh cá nhân và kiểm tra chính sách AI trước khi sinh vector biểu diễn văn bản.
- Xóa mềm nhất quán cập nhật đồng thời dấu thời gian và cờ boolean.

**q. Ý nghĩa thực tiễn**
- Đảm bảo quy trình tạo và quản trị đề tài chuẩn mực, hỗ trợ tìm kiếm ngữ nghĩa AI nhờ tự động tạo vector ngay lúc đăng tải.
- Việc bật lại cờ kiểm tra trùng lặp tại giao diện và hoàn thiện giao diện gắn đề tài vào bảng phân đợt sẽ khép kín toàn bộ thiết kế ban đầu của phân hệ Đề tài.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Các Use Case tạo, sửa, xóa mềm đồng bộ hai cột, bảo vệ CSRF, kiểm soát sở hữu và sinh vector ngữ nghĩa sau khử PII đã vận hành tốt và được kiểm thử module Đề tài xác nhận. Tuy nhiên còn hai hạn chế thực tế: (1) tất cả giao diện tạo đề tài của giảng viên và quản trị viên đều chủ động tắt tham số kiểm tra trùng lặp (`check_duplicate = false`), bỏ qua bước chống trùng tiêu đề; (2) bảng liên kết phân đợt đề tài (`topic_offerings`) chưa có bất kỳ luồng ghi dữ liệu hay giao diện quản lý nào.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/lecturer/add_topic.php` (dòng 31 `'check_duplicate' => false`), `src/lecturer/topics.php` (dòng 48 `'check_duplicate' => false`), `src/admin/topics.php` (dòng 29 `'check_duplicate' => false`).
- Cầu nối, Ứng dụng, Miền, Dịch vụ & Hạ tầng: `src/modules/Topics/Presentation/TopicBridge.php`, `src/modules/Topics/Application/CreateTopic.php`, `src/modules/Topics/Application/DeleteTopic.php`, `src/modules/Topics/Application/ValidateTopicTitle.php`, `src/modules/Topics/Domain/Topic.php`, `src/modules/Topics/Infrastructure/SqlTopicRepository.php` (`checkTitleDuplication`, `softDelete`), `src/services/TopicValidationService.php`, `src/services/DataRedactionService.php`.
- Bảng dữ liệu: `topics`, `topic_offerings`, `enterprise_topics`.
- Kiểm thử liên quan: `src/tests/test_topics_module.php`.

---

### 8.2. Sinh viên đề xuất đề tài

**a. Mã chức năng**
- `FN-G03-02`: Sinh viên đề xuất đề tài
  - `FN-G03-02.1`: Kiểm tra điều kiện học vụ, đăng ký hiện hành và khởi tạo đề tài đề xuất của sinh viên
  - `FN-G03-02.2`: Tạo đồng thời bản ghi đăng ký gắn đề tài đề xuất trong một giao dịch

**b. Mô tả chức năng**
Chức năng cho phép sinh viên chủ động đề xuất một đề tài mới do chính mình tự nghiên cứu hoặc liên hệ thực tế, chỉ định giảng viên mong muốn hướng dẫn và gửi hồ sơ vào hàng chờ phê duyệt. Khi sinh viên đề xuất thành công, hệ thống tạo đồng thời đề tài mới (ở trạng thái đóng nhận đăng ký ngoài và chờ duyệt) cùng một bản ghi đăng ký đang chờ xử lý cho chính sinh viên đó.

**c. Mục đích**
- Khuyến khích tính chủ động nghiên cứu của sinh viên thay vì chỉ giới hạn trong các đề tài có sẵn của giảng viên.
- Đảm bảo đề tài sinh viên tự đề xuất không bị sinh viên khác tranh đăng ký trước khi được hội đồng/quản trị viên duyệt.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (`student`).
- **Tác nhân phụ**: Giảng viên được đề nghị hướng dẫn (xác nhận hướng dẫn sau khi đề tài được duyệt), Quản trị viên/Trưởng khoa (kiểm duyệt đề tài đề xuất ở `FN-G03-04`), phân hệ Học vụ (cung cấp kết quả kiểm tra điều kiện).
- **Trách nhiệm từng bên**:
  - Sinh viên điền tên đề tài, mô tả chi tiết, phân loại mong muốn và chọn giảng viên hướng dẫn.
  - Hệ thống kiểm tra trạng thái đăng ký hiện tại, kiểm tra điều kiện làm khóa luận, ép phân loại thực tập nếu không đủ điều kiện và lưu nguyên tử đề tài cùng bản đăng ký chờ duyệt.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với vai trò sinh viên.
- Sinh viên hiện chưa có bản ghi đăng ký nào đang ở trạng thái chờ duyệt (`pending`) hoặc đã phê duyệt (`approved`).
- Giảng viên được chọn phải tồn tại trong danh sách giảng viên đang hoạt động.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `title` | Chuỗi ký tự | Có | Biểu mẫu POST cổng sinh viên | Tối đa 255 ký tự; không rỗng | Tên đề tài do sinh viên đề xuất |
| `description` | Văn bản (`text`) | Có | Biểu mẫu POST cổng sinh viên | Không rỗng | Mô tả đề cương sơ bộ, mục tiêu và phạm vi đề tài |
| `lecturer_id` | Số nguyên dương | Có | Danh sách chọn trên biểu mẫu POST | Thuộc giảng viên hoạt động trong hệ thống | Giảng viên được sinh viên mời hướng dẫn |
| `type` | Chuỗi liệt kê | Có | Biểu mẫu POST | `thesis` hoặc `internship`; tự động ép về `internship` nếu không đủ điều kiện khóa luận | Loại hình đề tài đề xuất |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và biểu mẫu POST | Kiểm tra hợp lệ qua trình quản lý CSRF | Bảo vệ chống giả mạo gửi đề xuất |

**g. Quy trình nghiệp vụ**
1. Sinh viên truy cập trang đề xuất đề tài; hệ thống kiểm tra phiên, vai trò và điều kiện làm khóa luận qua cầu nối Học vụ để hiển thị cảnh báo nếu sinh viên chỉ được đề xuất Thực tập.
2. Sinh viên điền tiêu đề, mô tả, chọn loại đề tài, chọn giảng viên hướng dẫn và gửi biểu mẫu POST kèm mã CSRF.
3. Hệ thống xác thực CSRF và gọi Use Case đề xuất đề tài thông qua cầu nối Đề tài.
4. Use Case kiểm tra qua kho quy trình rằng sinh viên chưa có đăng ký nào ở trạng thái `pending` hoặc `approved`. Nếu đã có, từ chối ngay để giữ ràng buộc mỗi sinh viên tối đa một hồ sơ hoạt động.
5. Use Case gọi cổng Học vụ kiểm tra điều kiện làm khóa luận của sinh viên; nếu sinh viên chọn Khóa luận nhưng không đạt ngưỡng điều kiện thì hệ thống tự động hạ/ép loại đề tài về Thực tập (`internship`).
6. Trong một giao dịch cơ sở dữ liệu nguyên tử, hệ thống lưu thực thể đề tài mới với thuộc tính nguồn là sinh viên (`source = 'student'`), trạng thái đóng không cho người khác chọn (`status = 'closed'`), số slot tối đa `1`, trạng thái phê duyệt chờ duyệt (`approval_status = 'pending'`) và `creator_id` là mã sinh viên; đồng thời chèn ngay một bản ghi đăng ký cho sinh viên đó gắn với mã đề tài mới, giảng viên được chọn và trạng thái `pending`.
7. **Hạn chế ghi nhận trong mã nguồn**: Lệnh chèn đăng ký trong kho quy trình bỏ qua `round_id` (để `NULL`), không gắn vào bảng phân đợt đề tài, không kiểm tra trùng tiêu đề và chưa kiểm tra hạn mức hướng dẫn còn trống của giảng viên được chọn ngay tại thời điểm sinh viên đề xuất.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở trang đề xuất đề tài | Nạp danh sách giảng viên đang hoạt động và trạng thái đủ điều kiện khóa luận |
| 2 | Sinh viên | Điền tên đề tài, mô tả, chọn giảng viên, loại hình và gửi biểu mẫu | Kiểm tra CSRF, kiểm tra chưa có đăng ký đang hoạt động và kiểm tra điều kiện khóa luận |
| 3 | Hệ thống | Tự động điều chỉnh loại về `internship` nếu sinh viên không đủ điều kiện khóa luận | Mở giao dịch lưu đề tài mới (`source=student`, `status=closed`, `approval_status=pending`) |
| 4 | Hệ thống | Chèn bản ghi đăng ký trạng thái `pending` cho sinh viên gắn với đề tài mới tạo | Hoàn tất giao dịch và thông báo đề xuất đang chờ Quản trị/Khoa xét duyệt |

**i. Luồng thay thế**
- **A1 — Tự động hạ loại từ Khóa luận sang Thực tập**: Nếu sinh viên không đạt điều kiện làm Khóa luận nhưng vẫn gửi yêu cầu loại `thesis`, thay vì từ chối hoàn toàn, Use Case tự động chuyển loại đề tài sang `internship` để tiếp tục quy trình đề xuất thực tập.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Sinh viên đã có đăng ký hoặc đề xuất đang hoạt động**: Chặn đề xuất mới ngay ở tầng ứng dụng để tránh tồn tại nhiều hồ sơ song song.
- **E2 (Có bằng chứng mã nguồn) — Lỗi ràng buộc dữ liệu đầu vào hoặc thiếu giảng viên**: Từ chối tạo đề tài và hoàn tác giao dịch nếu thao tác lưu thất bại.
- **E3 (Hạn chế thực tế) — Thiếu kiểm tra hạn mức giảng viên và gán `round_id = NULL`**: Hệ thống cho phép đề xuất một giảng viên dù người đó đã đầy định mức, đồng thời bỏ trống `round_id` trên đăng ký được sinh tự động.

**k. Quy tắc nghiệp vụ**
- `BR-G03-04`: Mỗi sinh viên tại một thời điểm chỉ được tồn tại tối đa một đăng ký ở trạng thái `pending` hoặc `approved`, bao gồm cả đề tài tự đề xuất.
- `BR-G03-05`: Đề tài sinh viên tự đề xuất mặc định có `max_slots = 1`, `status = 'closed'`, `source = 'student'`, `approval_status = 'pending'`, chỉ dành riêng cho sinh viên khởi tạo.
- `BR-G03-06`: Ràng buộc điều kiện làm Khóa luận được kiểm chứng qua cổng Học vụ; nếu không đạt, đề tài đề xuất tự động chuyển sang loại `internship`.

**l. Dữ liệu đầu ra**
- Bản ghi đề tài mới trong bảng đề tài ở trạng thái chờ duyệt.
- Bản ghi đăng ký mới ở trạng thái `pending` gắn `student_id`, `topic_id`, `lecturer_id`.

**m. Điều kiện sau**
- **Khi thành công**: Đề tài đề xuất xuất hiện tại màn hình duyệt đề tài của Quản trị/Khoa (`FN-G03-04`) và hồ sơ đăng ký hiển thị tại màn hình theo dõi đăng ký của sinh viên (`FN-G04-01`).
- **Khi thất bại**: Không có đề tài hay đăng ký nào được ghi nhờ cơ chế hoàn tác giao dịch.

**n. Dữ liệu liên quan**
- Bảng `topics`: khóa chính `id`; khóa ngoại `lecturer_id` -> `users(id)`, `creator_id` -> `users(id)`.
- Bảng `registrations`: khóa chính `id`; khóa ngoại `student_id` -> `users(id)`, `topic_id` -> `topics(id)`, `lecturer_id` -> `users(id)`, `round_id` -> `registration_rounds(id)` (hiện để `NULL`).
- Bảng `users`: tra cứu điều kiện `thesis_eligible` và danh sách giảng viên.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc điều kiện học vụ từ `FN-G02-02`.
- Đẩy hồ sơ trực tiếp sang quy trình kiểm duyệt ở `FN-G03-04` và quy trình giảng viên duyệt đăng ký ở `FN-G04-02`.

**p. Kỹ thuật triển khai**
- Đóng gói trọn vẹn trong Use Case chuyên biệt của phân hệ Đề tài, giao tiếp với phân hệ Học vụ qua cổng chống tham nhũng (ACL Gateway Interface) thay vì truy vấn trực tiếp bảng cấu hình học vụ.
- Sử dụng giao dịch cơ sở dữ liệu nguyên tử để đảm bảo tính đồng bộ giữa tạo đề tài và tạo đăng ký đính kèm.

**q. Ý nghĩa thực tiễn**
- Tôn trọng ranh giới giữa các module nghiệp vụ (Học vụ vs Đề tài) và đảm bảo sinh viên không thể lách điều kiện làm khóa luận thông qua tự đề xuất đề tài.
- Cần bổ sung thêm bước kiểm tra hạn mức trống của giảng viên và tự động điền `round_id` của đợt đang mở để dữ liệu nhất quán hơn.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Quy trình sinh viên đề xuất đề tài kèm bảo vệ CSRF, kiểm tra trùng đăng ký đang mở, kiểm tra điều kiện qua cổng Học vụ và lưu giao dịch nguyên tử cả đề tài lẫn đăng ký đã hoạt động đầy đủ và được bộ kiểm thử module Đề tài xác nhận. Tuy nhiên còn các hạn chế thực tế: bản ghi đăng ký tạo ra chưa gắn mã đợt hiện hành (`round_id = NULL`), không kiểm tra trùng tiêu đề và không kiểm tra trước định mức còn trống của giảng viên được chọn.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/propose_topic.php` (dòng 1–206).
- Tầng Ứng dụng, Cầu nối & Hạ tầng: `src/modules/Topics/Application/ProposeTopic.php` (dòng 1–91), `src/modules/Topics/Presentation/TopicBridge.php`, `src/modules/Topics/Infrastructure/SqlTopicWorkflowRepository.php` (dòng 43–53 hàm `proposeTopic` chèn đăng ký thiếu `round_id`).
- Bảng dữ liệu: `topics`, `registrations`, `users`.
- Kiểm thử liên quan: `src/tests/test_topics_module.php`.

---

### 8.3. Tìm kiếm, lọc và xem danh mục đề tài

**a. Mã chức năng**
- `FN-G03-03`: Tìm kiếm, lọc và xem danh mục đề tài
  - `FN-G03-03.1`: Tìm kiếm, lọc đề tài nội bộ theo từ khóa, loại hình và trạng thái chỗ trống
  - `FN-G03-03.2`: Xem danh mục đề tài thực tập doanh nghiệp (B2B) và thẻ gợi ý đề tài AI lai
  - `FN-G03-03.3`: Nộp đơn xin ngoại lệ học vụ trực tiếp từ giao diện danh mục đề tài

**b. Mô tả chức năng**
Chức năng cung cấp cổng tra cứu đề tài trung tâm cho sinh viên với ba phân nhóm nội dung: đề tài nội bộ của giảng viên, tin tuyển thực tập từ doanh nghiệp liên kết B2B và danh sách gợi ý phù hợp từ hệ thống Trí tuệ nhân tạo. Sinh viên có thể tìm kiếm theo từ khóa, lọc theo loại hình phù hợp với điều kiện học tập của bản thân, xem chi tiết mô tả/giảng viên/số slot còn lại và chuyển tiếp sang đăng ký đề tài hoặc ứng tuyển thực tập.

**c. Mục đích**
- Tập trung hóa toàn bộ cơ hội đề tài học thuật và thực tập doanh nghiệp tại một màn hình duy nhất, hỗ trợ lọc thông minh theo năng lực và quyền hạn của sinh viên.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (`student`).
- **Tác nhân phụ**: Phân hệ Học vụ (kiểm tra điều kiện khóa luận), Phân hệ Trí tuệ nhân tạo (truy hồi lai ngữ nghĩa ở tab AI), Dịch vụ lưu trữ Google Drive (tải minh chứng nếu sinh viên nộp đơn ngoại lệ ngay trên trang).
- **Trách nhiệm từng bên**:
  - Sinh viên nhập từ khóa, chuyển đổi giữa 3 tab (`internal`, `b2b`, `ai`), xem chi tiết đề tài hoặc nộp minh chứng xin ngoại lệ.
  - Hệ thống kiểm tra điều kiện khóa luận (có xét trường hợp được duyệt ngoại lệ), lọc bỏ đề tài không phù hợp quyền truy cập và hiển thị số slot khả dụng.

**e. Điều kiện trước**
- Sinh viên đã đăng nhập hợp lệ.
- Để xem đề tài loại Khóa luận tốt nghiệp (`thesis`), sinh viên phải đạt điều kiện làm khóa luận hoặc đã có đơn ngoại lệ được Trưởng khoa phê duyệt.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `tab` | Chuỗi liệt kê | Không | Tham số GET trên URL | Thuộc `internal`, `b2b`, `ai` (mặc định `internal`) | Phân hệ danh mục đang hiển thị |
| `search` | Chuỗi ký tự | Không | Tham số GET | Làm sạch khoảng trắng, tìm khớp gần đúng | Từ khóa tìm kiếm theo tiêu đề, mô tả hoặc tên giảng viên |
| `type` | Chuỗi liệt kê | Không | Tham số GET | Thuộc `thesis` hoặc `internship`; ép về `internship` nếu không đủ điều kiện khóa luận | Lọc loại hình đề tài |
| `submit_exception`, `reason`, `proof_file` | Chuỗi / Tệp tải lên | Có (nếu gửi ngoại lệ) | Biểu mẫu POST trên trang | Tệp tải lên hợp lệ lên Google Drive | Hồ sơ đề nghị ngoại lệ làm khóa luận |

**g. Quy trình nghiệp vụ**
1. Sinh viên mở trang danh mục đề tài. Hệ thống kiểm tra điều kiện làm khóa luận từ thông tin sinh viên đồng thời truy vấn bảng yêu cầu ngoại lệ xem sinh viên có bản ghi ngoại lệ nào đã duyệt không để ghi đè điều kiện.
2. Nếu sinh viên không đủ điều kiện khóa luận và cũng chưa có ngoại lệ được duyệt, hệ thống tự động ép tham số lọc `type` về Thực tập (`internship`) để sinh viên chỉ chọn được các đề tài thực tập.
3. Ở tab `internal`: gọi Use Case tìm kiếm đề tài qua cầu nối Đề tài, lọc các đề tài đang mở, đã duyệt, chưa xóa mềm khớp từ khóa và hiển thị tên giảng viên, học hàm và số lượng sinh viên đã đăng ký so với số chỗ tối đa (`max_slots`).
4. Ở tab `b2b`: truy vấn các đề tài thực tập doanh nghiệp đang hoạt động (`status = 'active'` và `audit_status = 'approved'`), tuy nhiên câu truy vấn gán cứng giá trị `10 as max_slots` cho mỗi vị trí doanh nghiệp thay vì tham chiếu cột định mức riêng.
5. Ở tab `ai`: gọi dịch vụ gợi ý đề tài thông minh sử dụng phương thức kết hợp lai (`HYBRID` mặc định) kèm ranh giới minh bạch tư vấn AI.
6. Nếu sinh viên chọn nút đăng ký đề tài nội bộ, biểu mẫu gửi POST sang điểm xử lý đăng ký của sinh viên (đã bổ sung kiểm tra CSRF tập trung ở `FN-G04-01` sau khắc phục P0). Ngoài ra, nếu sinh viên nộp đơn ngoại lệ trên chính trang này (`submit_exception`), hệ thống tải minh chứng lên Google Drive và lưu bản ghi `exception_requests`.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở trang danh mục đề tài | Xác định điều kiện khóa luận (cộng kiểm tra ngoại lệ đã duyệt) và mặc định mở tab `internal` |
| 2 | Sinh viên | Nhập từ khóa tìm kiếm, chọn lọc hoặc chuyển sang tab `b2b` / `ai` | Gọi Use Case tìm kiếm nội bộ, truy vấn đề tài B2B hoặc bộ gợi ý lai AI |
| 3 | Sinh viên | Xem thông tin chi tiết một đề tài và số slot còn lại | Hiển thị thẻ đề tài kèm mô tả, giảng viên/doanh nghiệp và nút hành động tương ứng |
| 4 | Sinh viên (tùy chọn) | Nộp biểu mẫu yêu cầu ngoại lệ nếu chưa đủ điều kiện khóa luận | Tải minh chứng lên Google Drive và lưu yêu cầu vào hàng chờ Trưởng khoa |

**i. Luồng thay thế**
- **A1 — Ghi đè điều kiện bằng ngoại lệ đã duyệt**: Khi tồn tại đơn ngoại lệ trạng thái `approved`, sinh viên giữ được quyền lọc và xem đề tài Khóa luận dù GPA/tín chỉ ban đầu chưa đạt.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Gán cứng số chỗ đề tài B2B**: Danh sách đề tài doanh nghiệp gán cứng `10 as max_slots` trực tiếp trong câu SQL thay vì cấu hình thực tế từng tin tuyển dụng.
- **E2 (Đã khắc phục P0 / Còn hạn chế gán đợt) — Đã khôi phục kiểm tra CSRF đăng ký và duyệt ngoại lệ**: Các lỗi chặn trước đây gồm lỗi cột không tồn tại khi Trưởng khoa duyệt ngoại lệ (`FN-G02-04`) và thiếu kiểm tra CSRF ở biểu mẫu POST đăng ký đề tài (`FN-G04-01`) đã được khắc phục hoàn toàn ở đợt P0 (`FN-G02-04` chỉ cập nhật cột hiện hữu trên lược đồ V3; `FN-G04-01` bắt buộc xác thực CSRF). Hạn chế còn lại tại điểm nối đăng ký là chưa gán tường minh `round_id` cho bản ghi đăng ký mới.

**k. Quy tắc nghiệp vụ**
- `BR-G03-07`: Sinh viên không đạt điều kiện làm Khóa luận tốt nghiệp và chưa có ngoại lệ được duyệt bị khóa bộ lọc ở loại hình Thực tập tốt nghiệp.
- `BR-G03-08`: Đề tài nội bộ hiển thị cho sinh viên bắt buộc phải thỏa đồng thời trạng thái mở (`open`), đã phê duyệt (`approved`) và chưa bị xóa mềm.
- `BR-G03-09`: Đề tài doanh nghiệp hiển thị cho sinh viên phải đang hoạt động (`active`) và đã qua bước kiểm định (`approved`).

**l. Dữ liệu đầu ra**
- Danh sách thẻ đề tài nội bộ, doanh nghiệp hoặc danh sách gợi ý AI có xếp hạng tương hợp.
- Bản ghi yêu cầu ngoại lệ mới (nếu sinh viên thực hiện gửi đơn ngoại lệ).

**m. Điều kiện sau**
- **Khi thành công**: Sinh viên nắm được danh sách đề tài hợp lệ và chuyển sang bước đăng ký nguyện vọng hoặc ứng tuyển thực tập.
- **Khi thất bại**: Hiển thị danh sách trống khi không có đề tài khớp từ khóa; nếu tải minh chứng ngoại lệ lỗi thì không ghi đơn ngoại lệ.

**n. Dữ liệu liên quan**
- Bảng `topics`: khóa chính `id`, khóa ngoại `lecturer_id` -> `users(id)`.
- Bảng `enterprise_topics`: khóa chính `id`, khóa ngoại `enterprise_id` -> `enterprises(id)`.
- Bảng `registrations`: dùng để đếm số lượng slot đã có người chọn trên từng đề tài.
- Bảng `exception_requests`: khóa ngoại `student_id` -> `users(id)`.

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ dữ liệu đề tài do Giảng viên/Admin tạo từ `FN-G03-01` và kết quả kiểm định ở `FN-G03-05`.
- Dẫn hướng trực tiếp sang `FN-G04-01` (Đăng ký đề tài nội bộ), Nhóm 05 (Ứng tuyển thực tập B2B), `FN-G02-04` (Nộp đơn ngoại lệ) và Nhóm 14 (Gợi ý đề tài AI).

**p. Kỹ thuật triển khai**
- Tích hợp nhiều nguồn dữ liệu trên cùng một giao diện 3 tab: Use Case tìm kiếm chuẩn hóa trong module Đề tài, truy vấn SQL cho đề tài B2B và bộ điều phối gợi ý lai AI (vector Qdrant + từ vựng).
- Bảo vệ điều kiện truy cập loại hình ngay ở tầng trình diễn trước khi nạp dữ liệu danh mục.

**q. Ý nghĩa thực tiễn**
- Tạo giao diện tìm kiếm tập trung thân thiện, giúp sinh viên dễ so sánh cả đề tài nội bộ giảng viên lẫn đề tài thực tập doanh nghiệp và gợi ý AI trên một màn hình.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Ba tab tra cứu nội bộ, doanh nghiệp B2B và gợi ý AI lai cùng lọc điều kiện khóa luận và hộp thoại nộp minh chứng ngoại lệ đều đang hoạt động và được kiểm thử module Đề tài và truy hồi bảo mật xác nhận; đồng thời hai lỗi liên kết trước đây gồm bảo vệ CSRF tại điểm đăng ký (`FN-G04-01`) và luồng Trưởng khoa duyệt ngoại lệ (`FN-G02-04`) đã được khôi phục trong đợt khắc phục P0. Tuy nhiên vẫn còn hạn chế thực tế tại điểm truy vấn đề tài B2B khi vẫn gán cứng `10 as max_slots` thay vì đọc cấu hình định mức thực tế, và phía đăng ký đích chưa gán tường minh `round_id` cho đăng ký mới.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/topics.php` (dòng 1–250; dòng 29 kiểm tra `exception_requests`; dòng 34–63 xử lý `submit_exception`; gán cứng `10 as max_slots` ở phần truy vấn `enterprise_topics`).
- Tầng Ứng dụng & Dịch vụ: `src/modules/Topics/Application/SearchTopics.php` (dòng 1–39), `src/modules/Topics/Presentation/TopicBridge.php`, `src/modules/Topics/Infrastructure/SqlTopicRepository.php` (`findOpenTopics`), `src/services/StudentTopicIntelligence.php`.
- Bảng dữ liệu: `topics`, `enterprise_topics`, `registrations`, `exception_requests`, `users`.
- Kiểm thử liên quan: `src/tests/test_topics_module.php`, `src/tests/test_ai02_authorized_retrieval.php`.

---

### 8.4. Kiểm duyệt và phê duyệt/từ chối đề tài hàng loạt

**a. Mã chức năng**
- `FN-G03-04`: Kiểm duyệt và phê duyệt/từ chối đề tài hàng loạt
  - `FN-G03-04.1`: Quản trị viên/Giáo vụ thẩm định phê duyệt hoặc từ chối từng đề tài do sinh viên đề xuất
  - `FN-G03-04.2`: Trưởng khoa phê duyệt hàng loạt đề tài và hồ sơ chờ duyệt qua API

**b. Mô tả chức năng**
Chức năng cho phép Quản trị viên, Giáo vụ và Trưởng khoa xem xét danh sách các đề tài đang ở trạng thái chờ phê duyệt (chủ yếu là đề tài do sinh viên tự đề xuất), thực hiện phê duyệt mở đề tài hoặc từ chối kèm lý do cụ thể cho từng đề tài, cũng như kích hoạt phê duyệt hàng loạt toàn bộ hồ sơ đề tài và bảo vệ chờ duyệt từ bảng điều khiển Trưởng khoa.

**c. Mục đích**
- Kiểm soát chất lượng khoa học và tính hợp lệ quy chế của các đề tài tự đề xuất trước khi cho phép triển khai thực hiện.
- Giảm tải thao tác lặp lại cho Trưởng khoa vào cuối mỗi đợt bằng tính năng duyệt hàng loạt.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`), Quản trị viên CNTT (`it_admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`).
- **Tác nhân phụ**: Sinh viên đề xuất đề tài (nhận thông báo kết quả duyệt/từ chối), Dịch vụ AI (sinh vector cho đề tài khi được duyệt, phân tích hỗ trợ quyết định).
- **Trách nhiệm từng bên**:
  - Cán bộ thẩm định đọc nội dung đề xuất (có thể bấm xem phân tích gợi ý AI), ra quyết định duyệt hoặc nhập lý do từ chối.
  - Trưởng khoa kích hoạt API duyệt hàng loạt các mục tồn đọng.
  - Hệ thống cập nhật nguyên tử trạng thái đề tài và đăng ký đính kèm, sinh vector mô tả nếu duyệt và phát thông báo cho sinh viên.

**e. Điều kiện trước**
- Người thao tác đã đăng nhập đúng vai trò quản trị/giáo vụ hoặc Trưởng khoa (riêng API duyệt hàng loạt yêu cầu vai trò Trưởng khoa).
- Đề tài mục tiêu đang ở trạng thái chờ phê duyệt (`approval_status = 'pending'`).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `topic_id` | Số nguyên dương | Có (khi duyệt đơn lẻ) | Biểu mẫu POST trang duyệt | Đề tài tồn tại ở trạng thái `pending` | Mã đề tài cần phê duyệt hoặc từ chối |
| `action` | Chuỗi liệt kê | Có (khi duyệt đơn lẻ) | Biểu mẫu POST | `approve` hoặc `reject` | Quyết định thẩm định đề tài |
| `rejection_reason` | Văn bản (`text`) | Có (khi từ chối) | Biểu mẫu POST | Bắt buộc không rỗng khi từ chối (tầng ứng dụng kiểm tra) | Lý do từ chối đề tài để sinh viên nắm thông tin |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và POST / Header JSON | Bắt buộc hợp lệ theo trình quản lý CSRF | Bảo vệ thao tác duyệt đơn lẻ và duyệt hàng loạt |

**g. Quy trình nghiệp vụ**
1. Quản trị viên/Giáo vụ mở trang duyệt đề tài; hệ thống hiển thị các đề tài sinh viên đề xuất đang chờ duyệt cùng thông tin sinh viên và giảng viên dự kiến, kèm nút gọi API phân tích AI hỗ trợ đọc nhanh cấu trúc đề tài.
2. Khi cán bộ chọn phê duyệt một đề tài kèm CSRF hợp lệ: Use Case duyệt đề tài thực hiện giao dịch cập nhật thực thể đề tài sang `approved`, đồng thời cập nhật bản đăng ký đính kèm của sinh viên sang trạng thái chờ giảng viên xác nhận (`status = 'pending'`) và mở trạng thái đề cương (`outline_status = 'pending'`). Sau đó hệ thống kích hoạt sinh vector mô tả đề tài và gửi thông báo cho sinh viên.
3. Khi cán bộ chọn từ chối: Use Case kiểm tra lý do từ chối không rỗng, đổi trạng thái đề tài sang `rejected` kèm lý do và chuyển bản ghi đăng ký liên quan sang `rejected`, sau đó gửi thông báo kèm lý do cho sinh viên.
4. Khi Trưởng khoa gọi API phê duyệt hàng loạt (`batch_approve`): hệ thống kiểm tra vai trò Trưởng khoa và mã CSRF, rồi truy vấn toàn bộ đề tài đang chờ duyệt lẫn hồ sơ bảo vệ đang chờ duyệt. Hệ thống lặp tuần tự qua từng mục (không giới hạn kích thước lô) và gọi cầu nối Đề tài/Bảo vệ để duyệt từng bản ghi.
5. **Bất cập trong API duyệt hàng loạt**: Nếu có một mục con bị lỗi khi duyệt, vòng lặp chỉ ghi nhận vào mảng lỗi nhưng phản hồi JSON cuối cùng vẫn gán `success: true` kèm tổng số lượng thành công, đồng thời không giới hạn số lượng duyệt trong một yêu cầu HTTP.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Trưởng khoa | Mở màn hình duyệt đề tài hoặc kích hoạt nút duyệt hàng loạt | Hiển thị danh sách đề tài chờ duyệt (và nút phân tích AI tham khảo) |
| 2 | Quản trị viên / Trưởng khoa | Gửi yêu cầu phê duyệt/từ chối đơn lẻ hoặc gọi API duyệt hàng loạt | Kiểm tra vai trò và xác thực mã CSRF |
| 3 | Hệ thống | Thực hiện chuyển trạng thái đề tài và cập nhật trạng thái bản đăng ký liên quan trong giao dịch | Lưu trạng thái `approved`/`rejected`, sinh vector (khi duyệt) và gửi thông báo tới sinh viên |
| 4 | Hệ thống | Hoàn tất xử lý và phản hồi kết quả (chuyển hướng flash hoặc JSON) | Hiển thị danh sách cập nhật hoặc tổng kết số lượng đã duyệt trong lô |

**i. Luồng thay thế**
- **A1 — Tham khảo phân tích AI trước khi duyệt**: Trước khi bấm duyệt hoặc từ chối, cán bộ có thể bấm nút phân tích chất lượng đề tài để gọi `FN-G03-05` đọc đánh giá tham khảo từ Gemini AI.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Thiếu lý do khi từ chối**: Use Case từ chối đề tài ném lỗi nghiệp vụ nếu lý do từ chối để trống.
- **E2 (Có bằng chứng mã nguồn) — Không giới hạn kích thước lô và sai lệch cờ `success` ở API duyệt hàng loạt**: API lặp qua toàn bộ bản ghi không có ngưỡng cắt (limit), nếu số lượng lớn dễ quá thời gian xử lý HTTP, và luôn trả `success: true` dù tồn tại các bản ghi lỗi.
- **E3 (Có bằng chứng mã nguồn) — Đăng ký vẫn ở `pending` sau khi đề tài đề xuất được duyệt**: Cần phân biệt rõ duyệt đề tài đề xuất chỉ mở khóa sang bước giảng viên chấp thuận đăng ký, không tự động chuyển đăng ký thành `approved`.

**k. Quy tắc nghiệp vụ**
- `BR-G03-10`: Chỉ đề tài đang ở trạng thái chờ duyệt mới được phê duyệt hoặc từ chối; khi từ chối bắt buộc phải ghi rõ lý do.
- `BR-G03-11`: Duyệt hoặc từ chối đề tài đề xuất phải cập nhật đồng bộ trạng thái bản ghi đăng ký liên quan trong cùng giao dịch cơ sở dữ liệu.
- `BR-G03-12`: API duyệt hàng loạt bắt buộc kiểm tra vai trò Trưởng khoa và xác thực CSRF, thực thi thông qua các cầu nối nghiệp vụ chuẩn thay vì sửa SQL thô.

**l. Dữ liệu đầu ra**
- Trạng thái `approval_status` và `rejection_reason` được cập nhật trên bảng đề tài; vector mô tả được tạo nếu duyệt thành công.
- Trạng thái `registrations.status` và `outline_status` được cập nhật tương ứng.
- Thông báo gửi tới sinh viên và dữ liệu JSON thống kê lô nếu gọi API duyệt hàng loạt.

**m. Điều kiện sau**
- **Khi thành công**: Đề tài được duyệt chuyển sang chờ giảng viên xác nhận hướng dẫn (hoặc hoàn tất duyệt bảo vệ nếu đi kèm trong lô); đề tài bị từ chối kết thúc vòng đời đề xuất.
- **Khi thất bại**: Giao dịch đơn lẻ được hoàn tác; ở API duyệt hàng loạt, các mục thành công được lưu còn mục lỗi nằm trong danh sách lỗi trả về.

**n. Dữ liệu liên quan**
- Bảng `topics`: khóa chính `id`; cập nhật `approval_status`, `rejection_reason`, `description_vector`.
- Bảng `registrations`: khóa ngoại `topic_id` -> `topics(id)`; cập nhật `status`, `outline_status`.
- Bảng `notifications`: ghi thông báo kết quả cho `student_id`.

**o. Mối liên hệ với các chức năng khác**
- Xử lý trực tiếp đầu ra của `FN-G03-02` (Sinh viên đề xuất đề tài).
- Có thể gọi hỗ trợ tham khảo từ `FN-G03-05` trước khi quyết định.
- Đưa đề tài đã duyệt vào bước xét duyệt tiếp nhận sinh viên của giảng viên tại `FN-G04-02`.

**p. Kỹ thuật triển khai**
- Sử dụng Use Case phê duyệt và từ chối tách biệt trong phân hệ Đề tài, áp dụng mẫu giao dịch nguyên tử khi cập nhật đồng thời bảng đề tài và đăng ký.
- API duyệt hàng loạt được tái cấu trúc tuân thủ ranh giới module bằng cách gọi qua cầu nối trình diễn của phân hệ Đề tài và Bảo vệ kèm lớp bảo vệ CSRF.

**q. Ý nghĩa thực tiễn**
- Tạo chốt kiểm duyệt tập trung cho các đề tài tự đề xuất, đồng thời tiết kiệm công sức cho Trưởng khoa nhờ xử lý hàng loạt có kiểm soát CSRF.
- Cần bổ sung giới hạn kích thước lô xử lý (batch size limit) và chuẩn hóa cờ trạng thái khi có lỗi từng phần ở API duyệt hàng loạt.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Quy trình duyệt/từ chối đơn lẻ có sinh vector, gửi thông báo và API duyệt hàng loạt qua cầu nối chuẩn có CSRF đã hoạt động và được kiểm thử bảo mật xác nhận. Tuy nhiên còn hạn chế ở API duyệt hàng loạt: không giới hạn số lượng bản ghi xử lý mỗi lượt gọi và vẫn trả `success: true` trong phản hồi JSON ngay cả khi có bản ghi con gặp lỗi; ngoài ra việc trang duyệt đề tài gộp chung xử lý một phần hồ sơ bảo vệ tạo sự chồng lấn ranh giới chức năng.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP & API: `src/admin/approve_topics.php` (dòng 1–250), `src/api/dean/batch_approve.php` (dòng 59–115 lặp vô hạn bản ghi và luôn trả `'success' => true`).
- Tầng Ứng dụng, Cầu nối & Hạ tầng: `src/modules/Topics/Application/ApproveTopic.php` (dòng 1–57), `src/modules/Topics/Application/RejectTopic.php` (dòng 1–58), `src/modules/Topics/Presentation/TopicBridge.php`, `src/modules/Topics/Infrastructure/SqlTopicWorkflowRepository.php` (dòng 55–80).
- Bảng dữ liệu: `topics`, `registrations`, `notifications`.
- Kiểm thử liên quan: `src/tests/test_topics_module.php`, `src/tests/test_p1_security.php` (Suite 2 P1-02 Dean batch approval boundary & CSRF).

---

### 8.5. Kiểm tra trùng lặp và phân tích chất lượng đề tài

**a. Mã chức năng**
- `FN-G03-05`: Kiểm tra trùng lặp và phân tích chất lượng đề tài
  - `FN-G03-05.1`: Phân tích chất lượng nội dung đề tài bằng mô hình AI có khử PII và giới hạn tần suất
  - `FN-G03-05.2`: Kiểm định và rà soát trùng lặp đề tài thực tập doanh nghiệp B2B

**b. Mô tả chức năng**
Chức năng cung cấp công cụ hỗ trợ Quản trị viên đánh giá tính mới, cấu trúc mục tiêu, phạm vi công nghệ và nguy cơ trùng lặp của đề tài bằng hai luồng riêng biệt: API phân tích chuyên sâu văn bản đề tài sử dụng Gemini AI có bảo vệ khử PII và giới hạn tốc độ, và màn hình/API kiểm định đề tài thực tập do doanh nghiệp đăng tải.

**c. Mục đích**
- Hỗ trợ cán bộ thẩm định phát hiện nhanh đề tài sơ sài, quá sức sinh viên hoặc trùng lặp nội dung, rút ngắn thời gian duyệt đề tài.
- Đảm bảo đề tài từ doanh nghiệp bên ngoài phù hợp chương trình đào tạo trước khi công bố cho sinh viên.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Quản trị viên (`admin`, `it_admin`, `secretary`), Trưởng khoa (`dean`).
- **Tác nhân phụ**: Mô hình AI ngoài (Gemini) thông qua dịch vụ AI, bộ khử thông tin định danh cá nhân (PII), dịch vụ kiểm định doanh nghiệp.
- **Trách nhiệm từng bên**:
  - Quản trị viên kích hoạt phân tích trên ngăn kéo duyệt hoặc thực hiện phê duyệt/từ chối kiểm định đề tài doanh nghiệp.
  - Hệ thống kiểm soát giới hạn tốc độ, giới hạn độ dài văn bản, loại bỏ PII trước khi gọi AI và lưu kết quả kiểm định đề tài doanh nghiệp.

**e. Điều kiện trước**
- Người dùng đã đăng nhập với quyền quản trị hoặc trưởng khoa hợp lệ.
- Đối với API phân tích AI: chính sách xử lý AI bên ngoài phải cho phép tác vụ phân tích tài liệu; độ dài nội dung không vượt ngưỡng 12.000 ký tự và chưa vượt ngưỡng 10 lượt/phút.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `title`, `description` | Chuỗi / Văn bản | Có (API phân tích AI) | JSON payload HTTP POST | Tổng độ dài xử lý tối đa 12.000 ký tự; bắt buộc qua khử PII | Nội dung đề tài gửi sang AI phân tích chất lượng |
| `topic_id` | Số nguyên dương | Có (khi kiểm định B2B) | JSON / POST | Khớp bản ghi đề tài doanh nghiệp | Mã đề tài doanh nghiệp cần kiểm định |
| `status` | Chuỗi liệt kê | Có (khi kiểm định B2B) | JSON / POST | `approved` hoặc `rejected` | Kết quả kiểm định đề tài doanh nghiệp |
| `comment` | Văn bản | Không | JSON / POST | Chuỗi ghi chú thẩm định | Nhận xét của cán bộ kiểm định gửi cho doanh nghiệp |
| `csrf_token` | Chuỗi ký tự | Có | Header/Payload POST | Kiểm tra hợp lệ qua trình quản lý CSRF | Bảo vệ chống giả mạo yêu cầu phân tích và kiểm định |

**g. Quy trình nghiệp vụ**
1. **Luồng phân tích chất lượng bằng AI**:
   - Khi cán bộ quản trị bấm nút phân tích từ màn hình duyệt đề tài, trình duyệt gửi POST kèm mã CSRF tới API phân tích.
   - Máy chủ kiểm tra đăng nhập, phân quyền, xác thực CSRF, áp dụng giới hạn tốc độ 10 yêu cầu/phút trên phiên, kiểm tra chính sách AI bên ngoài cho phép tác vụ và cắt/chặn văn bản vượt 12.000 ký tự.
   - Hệ thống chạy dịch vụ khử PII để xóa email, số điện thoại hoặc tên định danh nhạy cảm trước khi truyền văn bản sang Gemini AI phân tích, sau đó trả báo cáo nhận xét về giao diện dưới dạng tư vấn tham khảo.
2. **Luồng kiểm định đề tài doanh nghiệp**:
   - Quản trị viên mở trang kiểm định đề tài doanh nghiệp; giao diện hiển thị danh sách đề tài B2B chờ duyệt.
   - **Điểm giả lập và sai sót nghiêm trọng được phát hiện**: Giao diện kiểm định thực thi một hàm tính điểm heuristic mô phỏng cục bộ và hiển thị tỷ lệ "Alignment Analysis" gán cứng `92%` trên ngăn kéo chi tiết thay vì tính toán từ AI hoặc kho vector thực.
   - Khi gửi kết quả kiểm định tới API kiểm định đề tài doanh nghiệp, máy chủ gọi controller doanh nghiệp để lưu trạng thái kiểm định (`audit_status`, `audit_comment`), nhưng ngay sau đó hàm gửi thông báo lại truyền thẳng `enterprise_id` của bảng doanh nghiệp vào tham số `user_id` của dịch vụ thông báo. Do khóa ngoại bảng thông báo tham chiếu `users(id)` chứ không phải `enterprises(id)`, thao tác này gửi nhầm thông báo sang tài khoản có ID trùng số hoặc gây lỗi khóa ngoại.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Quản trị viên / Trưởng khoa | Chọn phân tích AI một đề tài hoặc mở trang kiểm định đề tài doanh nghiệp | Giao diện kiểm định hiển thị danh sách đề tài B2B (kèm điểm heuristic mô phỏng và số gán cứng `92%`) |
| 2 | Quản trị viên | Gửi yêu cầu phân tích AI (POST) kèm tiêu đề và mô tả | Kiểm tra CSRF, rate limit `10 req/phút`, độ dài `<= 12.000 ký tự`, chính sách AI và khử PII |
| 3 | Hệ thống / AI | Gọi mô hình Gemini AI phân tích cấu trúc đề tài (hoặc cập nhật kiểm định B2B) | Trả kết quả phân tích dạng tư vấn tham khảo; nếu kiểm định B2B thì lưu trạng thái kiểm định |
| 4 | Hệ thống | Gửi thông báo kết quả kiểm định B2B (nhưng truyền sai `enterprise_id` làm `user_id`) | Hoàn tất phản hồi JSON cho giao diện quản trị |

**i. Luồng thay thế**
- **A1 — Chế độ AI ngoại tuyến / giả lập kiểm thử**: Khi AI bên ngoài không khả dụng hoặc tắt bởi chính sách, API phân tích từ chối an toàn hoặc trả phản hồi thay thế được gắn nhãn rõ không có kết quả phân tích AI thật, không tự nâng thành kết luận học thuật.

**j. Luồng ngoại lệ**
- **E1 (Có bằng chứng mã nguồn) — Vượt giới hạn tần suất hoặc kích thước văn bản**: API phân tích AI từ chối nếu gửi quá 10 lượt/phút hoặc vượt 12.000 ký tự, ngăn lạm dụng chi phí token AI.
- **E2 (Có bằng chứng mã nguồn) — Tỷ lệ khớp giả lập `92%` trên trang kiểm định**: Giao diện kiểm định đề tài doanh nghiệp tự tính điểm heuristic đơn giản và gán cứng `92%` trong ngăn kéo phân tích thay vì phép đo thực nghiệm.
- **E3 (Có bằng chứng mã nguồn) — Nhầm lẫn khóa ngoại `enterprise_id` với `user_id` khi gửi thông báo**: API kiểm định B2B truyền `enterprise_id` vào tham số nhận mã người dùng của dịch vụ thông báo, vi phạm tính đúng đắn định danh đại diện doanh nghiệp.

**k. Quy tắc nghiệp vụ**
- `BR-G03-13`: Kết quả phân tích chất lượng đề tài từ AI chỉ mang tính chất tư vấn tham khảo cho cán bộ thẩm định (`NON-AUTHORITATIVE`), tuyệt đối không tự động thay thế quyết định phê duyệt/từ chối.
- `BR-G03-14`: Mọi nội dung gửi sang mô hình ngôn ngữ lớn bên ngoài bắt buộc phải vượt qua chính sách cho phép AI, giới hạn 12.000 ký tự, rate-limit 10 lượt/phút và được khử PII.
- `BR-G03-15` (**Vi phạm thực thi**): Giao diện kiểm định không được hiển thị chỉ số tương hợp gán cứng giả lập (`92%`), và dịch vụ gửi thông báo cho doanh nghiệp phải tra cứu mã người dùng đại diện hợp lệ từ bảng thành viên doanh nghiệp thay vì truyền `enterprise_id`.

**l. Dữ liệu đầu ra**
- Văn bản phân tích đánh giá chất lượng đề tài từ AI (định dạng JSON).
- Cập nhật `audit_status` và `audit_comment` trên bảng đề tài doanh nghiệp.
- Bản ghi thông báo (đang bị truyền sai ID người nhận).

**m. Điều kiện sau**
- **Khi thành công**: Cán bộ nhận được đánh giá tham khảo để hỗ trợ duyệt đề tài; đề tài B2B được duyệt chuyển sang hiển thị cho sinh viên ở `FN-G03-03`.
- **Khi thất bại**: Request AI vượt ngưỡng bị chặn trả mã lỗi; dữ liệu đề tài không bị sửa đổi nếu API kiểm định thất bại.

**n. Dữ liệu liên quan**
- Bảng `enterprise_topics`: khóa chính `id`; khóa ngoại `enterprise_id` -> `enterprises(id)`; các cột `audit_status`, `audit_comment`, `status`, `skills_vector`.
- Bảng `topics`: cung cấp tiêu đề/mô tả đầu vào cho phân tích AI.
- Bảng `notifications`: khóa ngoại `user_id` -> `users(id)` (đang gặp xung đột khi truyền `enterprise_id`).

**o. Mối liên hệ với các chức năng khác**
- Bổ trợ thông tin tham khảo cho `FN-G03-04` (Phê duyệt đề tài).
- Quyết định tính hiển thị của đề tài B2B ở `FN-G03-03` và luồng ứng tuyển thực tập tại Nhóm 05.
- Tích hợp hạ tầng AI và khử PII từ Nhóm 14.

**p. Kỹ thuật triển khai**
- Lớp API phân tích AI triển khai đầy đủ lớp phòng thủ chiều sâu: CSRF token, RateLimiter theo cửa sổ thời gian (10 lượt/phút), chính sách AI bên ngoài, bộ khử PII, và giới hạn độ dài payload.
- Ngược lại, phần kiểm định B2B trên giao diện vẫn dùng logic heuristic giả lập cũ kết hợp số liệu hiển thị tĩnh.

**q. Ý nghĩa thực tiễn**
- Phần API phân tích AI là hình mẫu tốt về an toàn chi phí và bảo vệ dữ liệu riêng tư khi tích hợp LLM vào quy trình học vụ.
- Cần loại bỏ ngay số `92%` gán cứng ở giao diện kiểm định và sửa lỗi truyền `enterprise_id` sang tra cứu `account_id` qua bảng thành viên doanh nghiệp.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
API phân tích chất lượng đề tài AI hoạt động an toàn với đầy đủ cơ chế CSRF, rate-limit 10 lượt/phút, giới hạn 12.000 ký tự, kiểm tra chính sách và khử PII; quy trình cập nhật trạng thái kiểm định đề tài doanh nghiệp cũng đã chạy. Tuy nhiên còn hai hạn chế nghiêm trọng: (1) giao diện kiểm định đề tài doanh nghiệp dùng điểm heuristic mô phỏng và hiển thị con số gán cứng `92%`; (2) API kiểm định B2B truyền nhầm `enterprise_id` vào tham số `user_id` khi gọi dịch vụ thông báo.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP & API: `src/api/admin/analyze_topic.php` (dòng 1–75: CSRF, rate limit 10 req/phút, cap 12.000 ký tự, `DataRedactionService`, `AiExternalProcessingPolicy`), `src/admin/audit_topics.php` (dòng 105 điểm mô phỏng heuristic; dòng 195–199 hiển thị gán cứng `92%`), `src/api/admin/audit_topic.php` (dòng 1–50; dòng 39/41 gọi `NotificationService::send($topic['enterprise_id'], ...)`).
- Dịch vụ & Controller: `src/services/DataRedactionService.php`, `src/includes/AiService.php`.
- Bảng dữ liệu: `enterprise_topics`, `topics`, `notifications`, `enterprises`.

---

### 8.6. Yêu cầu và phê duyệt đổi đề tài / chuyển đề tài-giảng viên hướng dẫn

**a. Mã chức năng**
- `FN-G03-06`: Yêu cầu và phê duyệt đổi đề tài / chuyển đề tài-giảng viên hướng dẫn
  - `FN-G03-06.1`: Sinh viên yêu cầu đổi tên/nội dung đề tài và giảng viên duyệt phân nhánh bản sao độc lập
  - `FN-G03-06.2`: Sinh viên yêu cầu chuyển sang đề tài hoặc giảng viên khác và quy trình phê duyệt 2 pha (giảng viên cũ rời -> giảng viên mới nhận)

**b. Mô tả chức năng**
Chức năng xử lý hai nhu cầu thay đổi phổ biến sau khi sinh viên đã có đăng ký được duyệt: (1) giữ nguyên giảng viên hướng dẫn nhưng xin điều chỉnh tên đề tài thông qua cơ chế tạo đề tài nhánh mới thay vì sửa đè lên đề tài gốc dùng chung nhiều sinh viên; (2) xin chuyển hẳn sang đề tài khác và/hoặc giảng viên hướng dẫn khác thông qua quy trình bắt tay hai giai đoạn giữa giảng viên cũ và giảng viên mới.

**c. Mục đích**
- Hỗ trợ linh hoạt cho sinh viên điều chỉnh hướng nghiên cứu hoặc cố vấn khi phát sinh lý do chính đáng.
- Bảo toàn toàn vẹn đề tài gốc bằng kỹ thuật phân nhánh và bảo đảm sự đồng thuận minh bạch của cả giảng viên bàn giao lẫn giảng viên tiếp nhận.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (`student`) — người gửi yêu cầu; Giảng viên hướng dẫn hiện tại (`lecturer` cũ) và Giảng viên dự kiến tiếp nhận (`lecturer` mới) — người xét duyệt.
- **Tác nhân phụ**: Hệ thống thông báo kết quả xử lý yêu cầu.
- **Trách nhiệm từng bên**:
  - Sinh viên nêu tên đề tài mới (nếu đổi tên) hoặc chọn đề tài đích (nếu chuyển đề tài/giảng viên) kèm lý do cụ thể.
  - Giảng viên hiện tại duyệt/từ chối yêu cầu đổi tên hoặc duyệt/từ chối pha rời đi; giảng viên mới (khi chuyển sang đề tài của mình) duyệt/từ chối pha tiếp nhận.
  - Hệ thống kiểm tra điều kiện trạng thái/thời hạn, khóa trùng lặp yêu cầu chờ xử lý và cập nhật phân nhánh hoặc luân chuyển đăng ký.

**e. Điều kiện trước**
- Sinh viên phải có một hồ sơ đăng ký đang ở trạng thái đã phê duyệt (`approved`) và chưa hoàn thành.
- Không tồn tại một yêu cầu đổi tên hoặc yêu cầu chuyển đề tài khác đang ở trạng thái chờ xử lý (`pending`) trên cùng mã đăng ký.
- Đối với chuyển đề tài/giảng viên: đề tài đích phải khác đề tài hiện tại, ở trạng thái đang mở (`open`) và đã phê duyệt (`approved`).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| `new_title` | Chuỗi ký tự | Có (khi đổi tên đề tài) | Biểu mẫu POST cổng sinh viên | Tối đa 255 ký tự; không rỗng; khác tên cũ | Tên đề tài điều chỉnh mà sinh viên đề xuất |
| `new_topic_id` | Số nguyên dương | Có (khi chuyển đề tài/GV) | Biểu mẫu POST cổng sinh viên | Thuộc đề tài khác đang `open` & `approved` | Mã đề tài đích sinh viên muốn chuyển sang |
| `reason` | Văn bản (`text`) | Có | Biểu mẫu POST cổng sinh viên | Không rỗng | Lý do xin đổi tên hoặc xin chuyển đề tài/GV |
| `request_id` | Số nguyên dương | Có (khi giảng viên duyệt) | Biểu mẫu POST cổng giảng viên | Thuộc phạm vi giảng viên đang xử lý | Mã yêu cầu cần duyệt/từ chối |
| `action` | Chuỗi liệt kê | Có (khi giảng viên duyệt) | Biểu mẫu POST cổng giảng viên | `approve`/`reject` hoặc `approve_old`/`reject_old`/`approve_new`/`reject_new` | Quyết định của giảng viên ở từng pha |
| `csrf_token` | Chuỗi ký tự | Có | Phiên và POST | Bắt buộc kiểm tra tập trung trên cả cổng sinh viên và cả hai màn hình duyệt của giảng viên | Mã xác thực chống giả mạo |

**g. Quy trình nghiệp vụ**
1. **Luồng 1 — Đổi tên đề tài (Phân nhánh Clone Branching)**:
   - Sinh viên mở trang đổi tên đề tài và gửi tên đề tài mới kèm lý do (trang sinh viên có kiểm tra CSRF). Use Case kiểm tra sinh viên có đăng ký `approved` và chưa có yêu cầu đổi tên nào đang `pending`, rồi lưu yêu cầu vào bảng yêu cầu đổi đề tài. **Lưu ý**: Cả giao diện lẫn Use Case đều hoàn toàn không kiểm tra giới hạn số ngày được phép đổi.
   - Giảng viên hiện tại mở màn hình duyệt yêu cầu đổi tên đề tài và bấm phê duyệt hoặc từ chối.
   - Khi phê duyệt: Use Case khóa kiểm tra đúng giảng viên sở hữu, gọi phương thức phân nhánh trên đề tài gốc tạo ra một đề tài con riêng biệt với tên mới, số slot tối đa bằng `1`, trạng thái `closed` và kế thừa loại hình đề tài gốc; đồng thời cập nhật `registrations.topic_id` sang mã đề tài con vừa tạo và chuyển trạng thái yêu cầu sang `approved`. Nhờ vậy các sinh viên khác cùng làm đề tài gốc không bị đổi tên theo.
   - Khi từ chối: đánh dấu yêu cầu `rejected` và giữ nguyên đăng ký cũ.
2. **Luồng 2 — Chuyển đề tài / Giảng viên hướng dẫn (2-Phase Handshake)**:
   - Sinh viên mở trang chuyển đề tài; hệ thống kiểm tra cửa sổ thời gian bằng cách lấy `registrations.start_date` cộng số ngày đã trôi qua. **Sai lệch nghiêm trọng**: quy chế học vụ đặt mốc **21 ngày** kể từ lúc duyệt (`approved_at`), nhưng mã nguồn ở cả giao diện sinh viên lẫn Use Case lại đối chiếu **28 ngày tính từ `start_date`**, và đặc biệt nếu `start_date` đang là `NULL` thì điều kiện kiểm tra thời hạn bị **bỏ qua hoàn toàn**.
   - Nếu vượt qua kiểm tra thời hạn, kiểm tra chưa có yêu cầu chuyển đang chờ và đề tài đích hợp lệ (`open`, `approved`), hệ thống tạo bản ghi trong bảng yêu cầu chuyển với ba cờ trạng thái (`old_lecturer_status = 'pending'`, `new_lecturer_status = 'pending'`, `final_status = 'pending'`).
   - **Pha 1 (Giảng viên cũ duyệt rời)**: Yêu cầu hiện ở hàng đợi giảng viên cũ. Nếu giảng viên cũ từ chối (`rejectLeave`), trạng thái tổng chuyển ngay thành `rejected`. Nếu giảng viên cũ đồng ý rời (`approveLeave`), cờ `old_lecturer_status` thành `approved` và yêu cầu tự động chuyển sang hàng đợi của giảng viên mới (trường hợp cùng giảng viên thì tự động đồng ý hoặc xử lý pha kế tiếp).
   - **Pha 2 (Giảng viên mới duyệt nhận)**: Khi giảng viên mới đồng ý (`approveJoin`), `final_status` chuyển sang `approved`, và hệ thống cập nhật trực tiếp `registrations.topic_id = new_topic_id` và `registrations.lecturer_id = new_lecturer_id`. **Lỗi toàn vẹn nghiêm trọng**: ở pha tiếp nhận này, Use Case và kho lưu trữ hoàn toàn **không kiểm tra số slot còn trống (`max_slots`) của đề tài đích, không kiểm tra định mức tối đa (`max_students_quota`) của giảng viên mới và không dùng khóa hàng `FOR UPDATE`**.
3. **Kiểm soát CSRF bắt buộc ở cả hai màn hình giảng viên (đã khắc phục P0)**:
   - Cả hai trang duyệt yêu cầu đổi tên đề tài và duyệt yêu cầu chuyển đề tài của giảng viên đã bỏ cơ chế kiểm tra token điều kiện mở trước đây để áp dụng xác thực CSRF tập trung bắt buộc qua trình quản lý CSRF chuẩn ở đầu luồng xử lý POST và nhúng trường token ẩn trên toàn bộ biểu mẫu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở trang đổi tên đề tài hoặc chuyển đề tài và gửi biểu mẫu POST | Kiểm tra CSRF, kiểm tra đăng ký `approved`, kiểm tra chưa có đơn chờ; kiểm `<= 28 ngày từ start_date` (bị bỏ qua nếu `NULL`) cho luồng chuyển |
| 2 | Hệ thống | Lưu yêu cầu vào bảng đổi đề tài hoặc bảng chuyển đề tài (3 trạng thái `pending`) | Thông báo yêu cầu đã gửi đến giảng viên hướng dẫn hiện tại |
| 3 | Giảng viên cũ | Mở danh sách yêu cầu và phê duyệt hoặc từ chối (có kiểm tra CSRF bắt buộc) | Nếu đổi tên và duyệt: nhân nhánh đề tài `max_slots=1`, cập nhật `registrations.topic_id`; nếu chuyển và duyệt rời: mở hàng chờ cho giảng viên mới |
| 4 | Giảng viên mới | Mở danh sách yêu cầu chuyển đến (pha 2) và chọn phê duyệt tiếp nhận | Kiểm tra CSRF, đổi `final_status = 'approved'` và cập nhật `topic_id`/`lecturer_id` mới vào đăng ký (bỏ qua kiểm tra slot/quota và khóa `FOR UPDATE`) |

**i. Luồng thay thế**
- **A1 — Chuyển sang đề tài khác của cùng một giảng viên**: Nếu giảng viên cũ và mới là cùng một người, sau pha 1 giảng viên đó vẫn xử lý tiếp bước xác nhận nhận đề tài mới.

**j. Luồng ngoại lệ**
- **E1 (Đã khắc phục P0 — Từ chối CSRF không hợp lệ)**: Nếu thiếu hoặc sai token CSRF trên hai màn hình duyệt của giảng viên (kể cả khi phiên mới chưa mở form GET trước đó), hệ thống từ chối ngay yêu cầu POST ở mã HTTP 403.
- **E2 (Có bằng chứng mã nguồn — Xung đột 21 ngày vs 28 ngày và lỗ hổng `start_date IS NULL`)**: Luồng đổi tên không có bất kỳ giới hạn ngày nào; luồng chuyển dùng 28 ngày kể từ `start_date` thay vì 21 ngày từ `approved_at`, và bị vô hiệu hóa hoàn toàn khi `start_date` trống (`NULL`).
- **E3 (Có bằng chứng mã nguồn — Vượt slot đề tài đích và vượt định mức giảng viên mới)**: Pha phê duyệt tiếp nhận không kiểm tra lại `max_slots`, `max_students_quota` hay dùng `FOR UPDATE`, cho phép vượt trần hướng dẫn khi nhiều ca chuyển được duyệt đồng thời.
- **E4 (Có bằng chứng mã nguồn) — Đã tồn tại yêu cầu chờ duyệt hoặc đề tài đích đóng**: Từ chối tạo yêu cầu mới nếu đang có một yêu cầu `pending` trên cùng đăng ký.

**k. Quy tắc nghiệp vụ**
- `BR-G03-16`: Phê duyệt đổi tên đề tài bắt buộc phải tạo bản sao phân nhánh độc lập (`max_slots = 1`, `status = 'closed'`), không ghi đè đề tài gốc để bảo vệ các sinh viên khác cùng đề tài.
- `BR-G03-17`: Quy trình chuyển đề tài/giảng viên phải đi qua bắt tay 2 pha tuần tự: giảng viên cũ duyệt rời trước, giảng viên mới duyệt nhận sau; nếu bất kỳ pha nào từ chối thì yêu cầu kết thúc ở trạng thái `rejected`.
- `BR-G03-18` (**Sai lệch quy chế và khuyết kiểm soát toàn vẹn**): Cần thống nhất lại thời hạn nghiệp vụ chuẩn (21 ngày từ `approved_at` so với 28 ngày từ `start_date` hiện hành, không bỏ qua khi `NULL`), áp dụng kiểm tra khóa hàng `FOR UPDATE` + slot + định mức ở pha tiếp nhận (đã chuẩn hóa xong phần kiểm tra CSRF chặt trên các giao diện giảng viên).

**l. Dữ liệu đầu ra**
- Bản ghi yêu cầu trong bảng đổi đề tài hoặc bảng chuyển đề tài được tạo và cập nhật trạng thái.
- Bản ghi đề tài nhánh mới (nếu duyệt đổi tên).
- Cập nhật `topic_id` (và `lecturer_id` nếu chuyển giảng viên) trên bản ghi đăng ký tương ứng.

**m. Điều kiện sau**
- **Khi thành công**: Hồ sơ đăng ký của sinh viên trỏ sang đề tài mới (hoặc đề tài nhánh mới cùng giảng viên mới nếu chuyển), đồng thời giữ nguyên cấu trúc đề tài cũ cho các sinh viên khác.
- **Khi thất bại**: Yêu cầu bị đánh dấu `rejected` hoặc bị từ chối tạo ngay từ đầu; đăng ký ban đầu không thay đổi.

**n. Dữ liệu liên quan**
- Bảng `topic_change_requests`: khóa chính `id`; khóa ngoại `registration_id` -> `registrations(id)`; các cột `new_title`, `reason`, `status`.
- Bảng `topic_transfer_requests`: khóa chính `id`; khóa ngoại `registration_id` -> `registrations(id)`, `old_topic_id` -> `topics(id)`, `new_topic_id` -> `topics(id)`, `old_lecturer_id` -> `users(id)`, `new_lecturer_id` -> `users(id)`; các cột `old_lecturer_status`, `new_lecturer_status`, `final_status`.
- Bảng `topics` và `registrations`: cập nhật bản nhánh đề tài và thông tin tham chiếu của đăng ký.

**o. Mối liên hệ với các chức năng khác**
- Khởi phát từ màn hình hồ sơ đăng ký của sinh viên tại `FN-G04-01`.
- Khác biệt bản chất với chức năng điều chuyển giảng viên cưỡng bức bởi Trưởng khoa (`FN-G04-03`): chức năng này do sinh viên chủ động xin và đòi hỏi đồng thuận 2 chiều từ cả giảng viên cũ và mới.

**p. Kỹ thuật triển khai**
- Áp dụng kỹ thuật phân nhánh bản sao (Clone Branching) trong thực thể miền đề tài để tạo nhánh độc lập khi đổi tên.
- Áp dụng máy trạng thái hai pha trong thực thể yêu cầu chuyển đề tài bảo đảm thứ tự duyệt rời trước rồi mới duyệt nhận sau, sử dụng giao dịch cơ sở dữ liệu khi chốt di chuyển đăng ký.

**q. Ý nghĩa thực tiễn**
- Giải quyết bài toán thực tế phức tạp khi sinh viên xin đổi đề tài giữa kỳ mà không làm ảnh hưởng dữ liệu đề tài chung hay mất dấu vết lịch sử.
- Lỗ hổng kiểm tra CSRF ở hai màn hình giảng viên đã được vá; hai vấn đề rủi ro cao còn lại cần tiếp tục hoàn thiện là bổ sung kiểm tra slot/định mức + `FOR UPDATE` khi pha 2 duyệt nhận và chuẩn hóa điều kiện thời hạn 21 ngày so với 28 ngày kể cả khi `start_date` đang `NULL`.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`
Các Use Case yêu cầu và duyệt đổi tên (Clone Branching) cùng chuyển đề tài 2 pha đã được cài đặt hoàn chỉnh và kiểm chứng bằng bộ kiểm thử module Đề tài; đồng thời lỗ hổng fail-open CSRF trên cả hai trang duyệt yêu cầu của giảng viên đã được khắc phục bằng kiểm tra bắt buộc qua trình quản lý CSRF chuẩn ở đầu luồng POST. Hạn chế còn lại: (1) điều kiện thời hạn không nhất quán (luồng đổi tên không kiểm hạn; luồng chuyển kiểm 28 ngày từ ngày bắt đầu thay vì 21 ngày theo quy chế và bỏ qua khi ngày bắt đầu rỗng); (2) pha duyệt nhận chuyển đề tài thiếu kiểm tra sức chứa `max_slots`, định mức `max_students_quota` và thiếu khóa hàng `FOR UPDATE`.

**s. Bằng chứng mã nguồn**
- Điểm vào HTTP: `src/student/change_topic.php` (dòng 1–205), `src/student/transfer_topic.php` (dòng 24–37 kiểm 28 ngày từ `start_date`, bỏ qua khi `NULL`), `src/lecturer/topic_requests.php` (`CsrfManager::validateToken()` bắt buộc kèm `CsrfManager::getFieldHtml()`), `src/lecturer/topic_transfer_requests.php` (`CsrfManager::validateToken()` bắt buộc kèm `CsrfManager::getFieldHtml()` trên cả hai biểu mẫu `leave` và `join`).
- Tầng Ứng dụng, Miền & Hạ tầng: `src/modules/Topics/Application/RequestTopicChange.php` (không kiểm hạn ngày), `src/modules/Topics/Application/ApproveTopicChange.php` (`Topic::branch()`), `src/modules/Topics/Application/RejectTopicChange.php`, `src/modules/Topics/Application/RequestTopicTransfer.php` (dòng 50–59 kiểm 28 ngày từ `start_date`), `src/modules/Topics/Application/ApproveTopicTransfer.php` (dòng 46–58 không kiểm slot/quota/lock), `src/modules/Topics/Infrastructure/SqlTopicChangeRequestRepository.php`, `src/modules/Topics/Infrastructure/SqlTopicTransferRequestRepository.php`, `src/modules/Topics/Infrastructure/SqlTopicWorkflowRepository.php`.
- Bảng dữ liệu: `topic_change_requests`, `topic_transfer_requests`, `topics`, `registrations`.
- Kiểm thử liên quan: `src/tests/test_topics_module.php` (PASS), `src/tests/test_p0_p1_p2_remediation.php` (`P0-CSRF-01` PASS).

---

## Tổng kết Nhóm 03: Quản lý đề tài

- **Số lượng chức năng chính**: `6` chức năng (`FN-G03-01` đến `FN-G03-06`), gồm `16` chức năng con.
- **Phân bố trạng thái triển khai**:
  - `Đã triển khai và có bằng chứng hoạt động`: `0`
  - `Đã triển khai nhưng còn hạn chế`: `6` (`FN-G03-01`, `FN-G03-02`, `FN-G03-03`, `FN-G03-04`, `FN-G03-05`, `FN-G03-06`)
  - `Đang triển khai hoặc chưa hoàn chỉnh`: `0`
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: `0`
  - `Được đề xuất nhưng chưa triển khai`: `0`
  - `Chưa đủ bằng chứng để xác định`: `0`
- **Tổng hợp sai lệch tài liệu / thiết kế với mã nguồn thực tế**:
  1. **Kiểm tra trùng tiêu đề bị tắt chủ động ở giao diện**: Tầng ứng dụng hỗ trợ đầy đủ đối chiếu trùng tên đề tài, nhưng cả ba giao diện tạo đề tài của giảng viên và quản trị viên đều truyền tham số tắt kiểm tra trùng lặp (`FN-G03-01`).
  2. **Bảng phân đợt mở đề tài chưa có luồng sử dụng thực tế**: Chưa có giao diện hay xử lý tự động gán đề tài vào bảng phân đợt (`FN-G03-01`), kéo theo đề xuất sinh viên cũng để trống mã đợt (`FN-G03-02`).
  3. **Chấm điểm giả lập `92%` và truyền nhầm `enterprise_id` làm `user_id`**: Trang kiểm định đề tài doanh nghiệp dùng hàm mô phỏng và số gán cứng `92%`, còn API kiểm định truyền mã doanh nghiệp sang dịch vụ thông báo vốn yêu cầu mã người dùng (`FN-G03-05`).
  4. **Lỗ hổng fail-open CSRF trên hai màn hình duyệt yêu cầu của giảng viên (ĐÃ KHẮC PHỤC P0)**: Đã thay bằng kiểm tra bắt buộc `CsrfManager::validateToken()` trước xử lý POST và sinh trường ẩn chuẩn trên biểu mẫu (`FN-G03-06`).
  5. **Xung đột quy tắc 21 ngày vs 28 ngày và lỗ hổng khóa sức chứa khi chuyển đề tài**: Quy chế 21 ngày lệch với mốc 28 ngày tính từ `start_date` (và bị bỏ qua khi `start_date` trống), luồng đổi tên không có kiểm tra thời hạn, và pha nhận chuyển của giảng viên mới thiếu kiểm tra `max_slots`, định mức giảng viên và khóa `FOR UPDATE` (`FN-G03-06`).
  6. **API duyệt hàng loạt không cắt lô và luôn trả cờ `success = true`**: Dù có mục con lỗi khi lặp qua toàn bộ bản ghi chờ duyệt, phản hồi tổng vẫn báo thành công (`FN-G03-04`).
