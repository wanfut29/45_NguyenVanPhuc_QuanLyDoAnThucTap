# Nhóm 12: Quản lý sau bảo vệ

Tài liệu này phân tích đặc tả nghiệp vụ và thực trạng triển khai của Nhóm 12 (Quản lý sau bảo vệ — Post-Defense Completion) trong hệ thống Smart-Thesis dựa trên khảo sát trực tiếp mã nguồn và lược đồ cơ sở dữ liệu chuẩn.

---

### 8.1. Nộp bản chỉnh sửa luận văn sau bảo vệ và xác minh của Giảng viên/Hội đồng/Quản trị

**a. Mã chức năng**
- Mã chính: `FN-G12-01`
- Các chức năng con:
  - `FN-G12-01.1`: Sinh viên nộp tệp bản chỉnh sửa luận văn sau bảo vệ.
  - `FN-G12-01.2`: Cán bộ có thẩm quyền xác minh hoặc chuyển đổi trạng thái bản chỉnh sửa sau bảo vệ và kích hoạt hoàn tất đề tài.

**b. Mô tả chức năng**
Chức năng quản lý vòng đời chỉnh sửa luận văn theo yêu cầu góp ý của Hội đồng bảo vệ sau phiên bảo vệ: sinh viên tải lên bản hoàn chỉnh đã chỉnh sửa, và cán bộ quản trị, thư ký, giáo vụ hoặc Trưởng khoa thực hiện thẩm định xác nhận đạt để mở khóa bước xét hoàn tất toàn bộ hồ sơ khóa luận.

**c. Mục đích**
- Bảo đảm sinh viên hoàn thiện các chỉnh sửa theo nghị quyết hội đồng trước khi chính thức chốt hoàn thành chương trình tốt nghiệp.
- Ràng buộc điều kiện tiên quyết hậu bảo vệ vào quy trình hoàn tất đánh giá đề tài.

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Sinh viên (Student) — nộp tệp bản chỉnh sửa sau bảo vệ.
  - Quản trị viên / Thư ký / Giáo vụ / Trưởng khoa — thẩm định xác nhận đạt hoặc chuyển đổi trạng thái bản chỉnh sửa hậu bảo vệ.
- **Tác nhân phụ**: Giảng viên hướng dẫn / Hội đồng bảo vệ (theo thiết kế nghiệp vụ được nhắc tới nhưng hiện chưa có giao diện xác minh trực tiếp dành riêng cho giảng viên).

**e. Điều kiện trước**
- Sinh viên đăng nhập đúng tài khoản sở hữu hồ sơ; hồ sơ phải có bảng điểm đang ở trạng thái đã chốt (`finalized`), đồng thời không bị chặn bởi cơ chế khóa giai đoạn bảo vệ trên cổng nộp bài.
- Cán bộ thẩm định phải thuộc một trong bốn vai trò quản lý học vụ được phân quyền (quản trị viên, Trưởng khoa, thư ký hoặc giáo vụ).
- Mọi thao tác gửi dữ liệu phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có | Biểu mẫu giao diện sinh viên hoặc quản trị | Lớn hơn 0; sinh viên phải là chủ sở hữu | Xác định hồ sơ khóa luận cần nộp/xác minh bản sửa |
| Tệp bản chỉnh sửa sau bảo vệ | Tệp tải lên / Chuỗi đường dẫn | Có (khi SV nộp) | Thiết bị người dùng qua biểu mẫu | Không rỗng; chấp nhận tệp PDF kiểm tra hợp lệ khi tải lên | Lưu tài liệu luận văn bản hoàn thiện sau bảo vệ |
| Trạng thái hiện tại / trạng thái đích | Chuỗi ký tự | Có (khi chuyển đổi ở quản trị) | Thao tác nút chuyển trạng thái quản trị | Thuộc tập trạng thái hợp lệ (không yêu cầu, chờ nộp, đã nộp, đã xác minh) | Điều chỉnh trạng thái xử lý hậu bảo vệ của hồ sơ |

**g. Quy trình nghiệp vụ**
1. Khi sinh viên truy cập cổng nộp bài để tải lên bản chỉnh sửa sau bảo vệ (`FN-G12-01.1`), hệ thống chạy rào kiểm tra khóa giai đoạn bảo vệ ngay đầu trang. Cơ chế này sẽ **chuyển hướng cưỡng bức** sinh viên sang trang lịch bảo vệ nếu hồ sơ vẫn đang ở trạng thái được duyệt (`approved`) và đã có cờ đủ điều kiện hoặc lịch bảo vệ hoặc bản nộp cuối đã duyệt — tạo ra mâu thuẫn bế tắc vì hồ sơ chỉ thoát trạng thái đó sau khi xác minh bản chỉnh sửa và hoàn tất đề tài.
2. Nếu vượt qua được rào kiểm tra trên, ca sử dụng nộp bản sửa mở giao dịch, kiểm tra quyền sở hữu sinh viên trên bảng điểm, xác nhận điểm đã chốt và cập nhật đường dẫn tệp cùng trạng thái đã nộp (`submitted`).
3. Ở phía thẩm định (`FN-G12-01.2`), hiện chỉ có trang quản trị cấu hình/hành chính cung cấp nút chuyển đổi trạng thái hậu bảo vệ (không có màn hình dành riêng cho Giảng viên hướng dẫn hay Chủ tịch/Thư ký hội đồng tại cổng giảng viên để gọi hàm xác minh trực tiếp).
4. Khi Quản trị viên nhấn nút chuyển trạng thái, hàm cầu nối truyền tường minh trạng thái đích (`verified` hoặc `submitted`) vào ca sử dụng thẩm định. Do có tham số trạng thái đích truyền vào, ca sử dụng thực thi **nhánh cập nhật trạng thái trực tiếp**, bỏ qua phương thức kiểm tra nghiệp vụ ở thực thể miền (vốn yêu cầu hồ sơ phải đang ở trạng thái đã nộp và có tệp đính kèm hợp lệ). Nếu trạng thái chuyển thành đã xác minh (`verified`), ca sử dụng tự động gọi quy trình xét hoàn tất đề tài ngay trong cùng giao dịch và kích hoạt chuỗi tin cậy sau khi giao dịch thành công.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Mở cổng nộp bài và tải lên tệp PDF bản chỉnh sửa sau bảo vệ | Kiểm tra rào khóa giai đoạn bảo vệ (có nguy cơ chuyển hướng nếu hồ sơ chưa `completed`), kiểm tra CSRF, kiểm tra điểm đã chốt, lưu tệp và cập nhật trạng thái đã nộp (`submitted`) |
| 2 | Quản trị viên / Cán bộ học vụ | Nhấn xác minh/chuyển đổi trạng thái bản chỉnh sửa hậu bảo vệ trên trang quản trị | Kiểm tra vai trò hợp lệ, cập nhật trạng thái sang đã xác minh (`verified`) |
| 3 | Hệ thống | Tự động kích hoạt quy trình xét hoàn tất đề tài sau khi xác minh đạt | Kiểm tra điểm đã chốt, không có đơn phúc khảo chờ, hội đồng không bị hủy, cập nhật hoàn tất đề tài và gọi chuỗi tin cậy sau commit |

**i. Luồng thay thế**
- **Hồ sơ không yêu cầu chỉnh sửa sau bảo vệ**: Hồ sơ giữ mặc định trạng thái không yêu cầu, cho phép chuyển thẳng qua bước xét hoàn tất đề tài mà không cần sinh viên tải tệp bản sửa.
- **Hoàn tác trạng thái từ đã xác minh về đã nộp**: Quản trị viên nhấn chuyển đổi lần nữa trên trang quản trị để đưa trạng thái từ đã xác minh về lại đã nộp (`submitted`) mà không kích hoạt quy trình hoàn tất.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Sinh viên truy cập trang nộp bài khi hồ sơ còn ở trạng thái được duyệt trong giai đoạn bảo vệ: bị chuyển hướng tự động sang trang lịch bảo vệ, không tiếp cận được biểu mẫu nộp bản sửa sau bảo vệ.
  - Nộp bản sửa khi bảng điểm chưa ở trạng thái đã chốt: bị từ chối ở tầng ứng dụng.
  - Người dùng không có quyền hợp lệ (sinh viên hoặc giảng viên) gọi thao tác xác minh hậu bảo vệ: bị từ chối với lỗi phân quyền.
  - Xác minh đạt nhưng hồ sơ chưa thỏa điều kiện hoàn tất (ví dụ còn đơn phúc khảo đang chờ xử lý hoặc điểm chưa chốt): hoàn tác toàn bộ giao dịch và trả về lý do từ chối cụ thể.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Do trang quản trị gọi chế độ chuyển đổi truyền trạng thái đích trực tiếp nên ca sử dụng bỏ qua kiểm tra bảo vệ miền: quản trị viên có thể chuyển một hồ sơ chưa hề có tệp đính kèm từ trạng thái không yêu cầu thẳng lên đã xác minh.
  - Không có giao diện người dùng cho Giảng viên hướng dẫn hoặc Hội đồng bảo vệ trực tiếp thực hiện xác minh bản chỉnh sửa sau bảo vệ.

**k. Quy tắc nghiệp vụ**
- `BR-G12-01`: Sinh viên chỉ được nộp bản chỉnh sửa sau bảo vệ khi điểm tổng kết đã ở trạng thái chốt sổ (`finalized`) và thuộc đúng chủ sở hữu hồ sơ.
- `BR-G12-02`: Theo bất biến hoàn tất, khi bản chỉnh sửa sau bảo vệ được thẩm định đạt (`verified`), hệ thống bắt buộc phải kích hoạt quy trình xét hoàn tất đề tài trong cùng giao dịch.
- `BR-G12-03`: Theo quy tắc miền thực thể, chỉ hồ sơ đang ở trạng thái đã nộp (`submitted`) và có đường dẫn tệp khác rỗng mới hợp lệ chuyển sang đã xác minh (`verified`). (Quy tắc này bị lách khi đi qua thao tác chuyển trạng thái trên cổng quản trị).
- *Nhận xét sự không nhất quán trong mã nguồn*: Tài liệu Use Case (`UC-EVA-06`) gắn chức năng nộp bản chỉnh sửa sau bảo vệ vào trang kết quả học tập, nhưng thực tế mã nguồn đặt biểu mẫu ở trang nộp bài (nơi đang bị khóa bởi hàm kiểm tra giai đoạn bảo vệ); đồng thời không tồn tại giao diện xác minh cho giảng viên/hội đồng và luồng chuyển trạng thái ở trang quản trị bỏ qua lớp bảo vệ kiểm tra tệp đính kèm.

**l. Dữ liệu đầu ra**
- Đường dẫn tệp bản chỉnh sửa sau bảo vệ và trạng thái hậu bảo vệ cập nhật trên hồ sơ đăng ký.
- Kết quả hoàn tất đề tài (nếu thỏa toàn bộ điều kiện khi chuyển sang trạng thái đã xác minh).

**m. Điều kiện sau**
- **Khi thành công**: Hồ sơ lưu tệp bản sửa và chuyển sang đã nộp; sau khi xác minh đạt, hồ sơ tự động hoàn tất nếu đủ điều kiện kèm theo.
- **Khi thất bại**: Giao dịch hoàn tác toàn bộ, giữ nguyên trạng thái trước đó và trả thông báo lỗi.

**n. Dữ liệu liên quan**
- Bảng `registrations` (PK: `id`; FK: `student_id` -> `users.id`, `topic_id` -> `topics.id`, `lecturer_id` -> `users.id`): Lưu trực tiếp hai cột `post_defense_file` và `post_defense_status` (`enum('not_required','pending','submitted','verified')`).
- Bảng `grades` (PK: `id`; FK: `registration_id` -> `registrations.id`): Kiểm tra trạng thái điểm đã chốt trước khi nộp bản sửa và hoàn tất.
- Bảng `grade_appeals` và `defenses`: Được kiểm tra chéo khi bước xác minh kích hoạt luồng hoàn tất đề tài.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc kết quả chấm và chốt điểm từ Nhóm 11 (`FN-G11-03`).
- Trực tiếp kích hoạt `FN-G12-03` (Hoàn tất đề tài và chuỗi tin cậy) khi thẩm định chuyển sang trạng thái đã xác minh.

**p. Kỹ thuật triển khai**
- Sử dụng mẫu giao dịch nguyên tử kết hợp gọi lồng ca sử dụng hoàn tất đề tài bên trong tầng ứng dụng, tách riêng phần kích hoạt chuỗi tin cậy ra ngoài sau khi kết thúc giao dịch chính thành công.
- Thực thể miền cài đặt máy trạng thái kiểm tra tệp đính kèm trước khi xác minh, tuy nhiên lại bị nhánh rẽ truyền tham số trạng thái đích từ giao diện quản trị đi vòng qua.

**q. Ý nghĩa thực tiễn**
- Tạo cơ chế chốt hậu kiểm quan trọng giữa bảo vệ xong và cấp chứng nhận tốt nghiệp, bảo đảm khóa luận lưu trữ cuối cùng đã sửa đúng góp ý hội đồng.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Ca sử dụng nộp và xác minh bản chỉnh sửa sau bảo vệ đã được triển khai đầy đủ ở tầng ứng dụng/miền và có kết nối giao diện sinh viên cùng trang quản trị. Tuy nhiên thực tế vận hành tồn tại ba hạn chế lớn: (1) rào khóa giai đoạn bảo vệ ở đầu cổng nộp bài chặn sinh viên tiếp cận biểu mẫu nộp bản sửa trước khi hồ sơ hoàn tất; (2) nút chuyển trạng thái tại trang quản trị bỏ qua bước kiểm tra miền bắt buộc phải có tệp đính kèm đã nộp; (3) không có giao diện cho Giảng viên hay Thư ký hội đồng thực hiện thẩm định trực tiếp như tên gọi nghiệp vụ.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/student/submissions.php` (L10 gọi `checkDefensePhaseLock()`, L233 gọi `EvaluationBridge::submitPostDefenseRevision()`).
  - `src/admin/administration.php` (L43 gọi `EvaluationBridge::togglePostDefenseStatus()`).
- Cầu nối & Ứng dụng & Miền & Hạ tầng:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`submitPostDefenseRevision()` L240–L244, `verifyPostDefenseRevision()` L249–L253, `togglePostDefenseStatus()` L284–L289 truyền `$target` vào `VerifyPostDefenseRevision`).
  - `src/modules/Evaluation/Application/SubmitPostDefenseRevision.php`, `VerifyPostDefenseRevision.php` (L1–L116; L69–L72 gọi `updateStatus()` bỏ qua `PostDefenseRevision::verify()` ở L74 khi `$targetStatus !== null`; L80–L93 gọi `CompleteProjectEvaluation`; L98–L104 gọi `PostFinalizationTrustAdapter` sau commit).
  - `src/modules/Evaluation/Domain/PostDefenseRevision.php`, `PostDefenseStatus.php` (`not_required`, `pending`, `submitted`, `verified`).
  - `src/modules/Evaluation/Infrastructure/SqlPostDefenseRepository.php` (L1–L64; thao tác cột `post_defense_file`, `post_defense_status` trên `registrations` kèm `FOR UPDATE`).
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php` (L475 kiểm tra nối `togglePostDefenseStatus`), `src/tests/test_qa0_thesis_e2e.php`.

---

### 8.2. Nộp minh chứng hoàn thành sau bảo vệ TP3

**a. Mã chức năng**
- Mã chính: `FN-G12-02`
- Các chức năng con:
  - `FN-G12-02.1`: Sinh viên nộp liên kết hoặc tệp minh chứng điểm thành phần 3 (TP3 — thành tích khoa học/tiến độ/hoàn thành sau bảo vệ) cho nhánh khóa luận hoặc thực tập doanh nghiệp.
  - `FN-G12-02.2`: Hiển thị trạng thái phê duyệt minh chứng TP3 trên giao diện sinh viên.

**b. Mô tả chức năng**
Chức năng cho phép sinh viên nộp đường dẫn hoặc tệp minh chứng liên quan đến điểm thành phần TP3 (thành tích nghiên cứu khoa học, báo cáo/minh chứng hoàn thành sau bảo vệ) trên hai cổng nộp bài và nhật ký thực tập, đồng thời theo dõi trạng thái xử lý (`pending` / `approved` / `rejected`). Thực tế kiểm tra toàn bộ mã nguồn cho thấy hệ thống mới chỉ cài đặt bước sinh viên gửi minh chứng, hoàn toàn chưa có luồng xét duyệt cho Giảng viên hoặc Quản trị viên.

**c. Mục đích**
- Thu thập minh chứng bổ sung phục vụ ghi nhận điểm thành phần TP3 cho cả sinh viên làm khóa luận truyền thống lẫn sinh viên thực tập doanh nghiệp.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Sinh viên (Student) — gửi đường dẫn hoặc tệp minh chứng TP3 và xem trạng thái xử lý.
- **Tác nhân phụ**: Giảng viên / Quản trị viên (thiếu hoàn toàn trong mã nguồn hiện tại đối với thao tác duyệt/từ chối minh chứng TP3).

**e. Điều kiện trước**
- Sinh viên đã đăng nhập với vai trò hợp lệ và sở hữu hồ sơ đăng ký khóa luận truyền thống hoặc hồ sơ thực tập doanh nghiệp.
- Khi gửi qua giao diện web, người dùng không bị chặn bởi hàm khóa giai đoạn bảo vệ (vốn đang kích hoạt cả trên trang nộp bài và thao tác POST trang nhật ký).
- Yêu cầu gửi phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ (đăng ký hoặc thực tập) | Số nguyên | Có | Biểu mẫu giao diện | Lớn hơn 0; khớp với sinh viên đang đăng nhập | Xác định hồ sơ được cập nhật minh chứng TP3 |
| Đường dẫn hoặc tệp minh chứng TP3 | Chuỗi ký tự / Tệp | Có | Người dùng nhập hoặc tải lên | Không rỗng sau khi xử lý đường dẫn/tải lên | Tài liệu chứng minh hoàn thành hạng mục TP3 |
| Loại hình đề tài | Chuỗi ký tự | Có | Ngữ cảnh hồ sơ | Giá trị truyền thống hoặc thực tập doanh nghiệp | Phân định bảng dữ liệu đích cần cập nhật |

**g. Quy trình nghiệp vụ**
1. Sinh viên mở trang nộp bài hoặc trang nhật ký thực tập; giao diện hiển thị trạng thái minh chứng TP3 hiện tại (`đã duyệt`, `đang chờ duyệt` kèm liên kết minh chứng, hoặc chưa có).
2. Khi sinh viên tải lên hoặc gửi đường dẫn minh chứng TP3 (`FN-G12-02.1`), yêu cầu chạy qua kiểm tra khóa giai đoạn bảo vệ ở đầu cả hai trang web (gây chặn chuyển hướng nếu sinh viên đã vào pha bảo vệ và hồ sơ chưa hoàn tất).
3. Nếu qua được lớp web để gọi vào ca sử dụng nộp minh chứng TP3, hệ thống mở giao dịch, truy vấn siêu dữ liệu theo loại hình đề tài (truyền thống hay thực tập B2B), kiểm tra quyền sở hữu của sinh viên (chống IDOR), ghi đường dẫn minh chứng và đặt trạng thái TP3 về chờ duyệt (`pending`).
4. Ở chiều ngược lại (`FN-G12-02.2`), qua rà soát toàn bộ mã nguồn máy chủ và các giao diện quản trị/giảng viên/doanh nghiệp, **không tồn tại bất kỳ màn hình, điểm cuối API hay ca sử dụng nào cho phép phê duyệt hoặc từ chối trạng thái minh chứng TP3** (chỉ có giao diện sinh viên kiểm tra điều kiện hiển thị nếu trạng thái là đã duyệt).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Truy cập trang nộp bài hoặc nhật ký thực tập, nhập/tải minh chứng TP3 và nhấn nộp | Kiểm tra khóa giai đoạn bảo vệ và CSRF, gọi ca sử dụng kiểm tra chủ sở hữu, lưu đường dẫn minh chứng và đặt trạng thái chờ duyệt (`pending`) |
| 2 | Sinh viên | Xem lại trạng thái minh chứng TP3 sau khi tải lại trang | Hiển thị huy hiệu đang chờ duyệt kèm liên kết minh chứng đã gửi (không có bước duyệt tiếp theo từ phía cán bộ) |

**i. Luồng thay thế**
- **Phân nhánh theo loại hình thực tập doanh nghiệp**: Ca sử dụng tự động chuyển hướng cập nhật sang bảng hồ sơ thực tập doanh nghiệp thay vì bảng đăng ký khóa luận truyền thống khi loại hình là thực tập B2B.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Đường dẫn tệp rỗng hoặc mã hồ sơ không hợp lệ: trả thất bại dữ liệu yêu cầu không hợp lệ.
  - Hồ sơ không thuộc về sinh viên đang đăng nhập: hoàn tác giao dịch và từ chối quyền cập nhật.
  - Sinh viên truy cập hoặc gửi POST khi đang bị khóa giai đoạn bảo vệ: bị chuyển hướng cưỡng bức về trang lịch bảo vệ.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Không có quy trình thẩm định (approve/reject) trạng thái TP3 ở phía Giảng viên, Quản trị viên hoặc Hội đồng dẫn tới minh chứng sau khi nộp chỉ dừng vĩnh viễn ở trạng thái chờ duyệt trừ khi chỉnh sửa trực tiếp trong cơ sở dữ liệu.

**k. Quy tắc nghiệp vụ**
- `BR-G12-04`: Chỉ sinh viên sở hữu trực tiếp hồ sơ đăng ký truyền thống hoặc hồ sơ thực tập doanh nghiệp mới được phép nộp hoặc cập nhật minh chứng TP3 cho hồ sơ đó.
- `BR-G12-05`: Mọi lần nộp mới minh chứng TP3 đều đặt trạng thái xét duyệt về chờ duyệt (`pending`) để chờ cán bộ có thẩm quyền kiểm tra.
- *Nhận xét sự không nhất quán trong mã nguồn*: Giao diện sinh viên có sẵn logic hiển thị huy hiệu "đã duyệt" khi trạng thái TP3 đạt `approved`, nhưng toàn bộ mã nguồn ứng dụng và giao diện quản trị/giảng viên lại hoàn toàn thiếu chức năng phê duyệt hay từ chối trạng thái này; đồng thời cả hai cổng nộp của sinh viên đều vướng kiểm tra khóa giai đoạn bảo vệ nếu nộp sau khi đã lên lịch bảo vệ.

**l. Dữ liệu đầu ra**
- Đường dẫn minh chứng TP3 và trạng thái chờ duyệt (`pending`) được lưu trong hồ sơ tương ứng.

**m. Điều kiện sau**
- **Khi thành công**: Dữ liệu minh chứng được lưu bền vững; trạng thái hiển thị cho sinh viên là đang chờ duyệt.
- **Khi thất bại**: Giao dịch hoàn tác, đường dẫn và trạng thái TP3 không thay đổi.

**n. Dữ liệu liên quan**
- Bảng `registrations` (PK: `id`; FK: `student_id` -> `users.id`): Lưu `tp3_proof_url` và `tp3_status` (`enum('pending','approved','rejected')`, mặc định `'pending'`) cho đề tài truyền thống.
- Bảng `enterprise_internships` (PK: `id`; FK: `student_id` -> `users.id`, `registration_id` -> `registrations.id`): Lưu `tp3_proof_url` và `tp3_status` cho thực tập doanh nghiệp.
- Bảng `grades` (PK: `id`): Cũng chứa cột `tp3_proof_url` theo lược đồ chuẩn nhưng không được cập nhật bởi ca sử dụng nộp TP3 hiện tại.

**o. Mối liên hệ với các chức năng khác**
- Dùng chung hai cổng giao diện của Nhóm 07 (Nhật ký thực tập) và Nhóm 08 (Nộp bài).
- Liên quan về mặt nghiệp vụ điểm thành phần TP3 với Nhóm 11 (`FN-G11-01`).

**p. Kỹ thuật triển khai**
- Ca sử dụng ứng dụng sử dụng giao dịch cơ sở dữ liệu kết hợp cổng lưu trữ chuyên biệt hỗ trợ ánh xạ động giữa hai bảng hồ sơ (truyền thống và thực tập B2B) dựa trên tham số loại hình, kèm kiểm tra chủ sở hữu trước khi cập nhật.

**q. Ý nghĩa thực tiễn**
- Ghi nhận được minh chứng TP3 từ sinh viên theo hướng chống truy cập chéo (IDOR), nhưng do khuyết hoàn toàn khâu phê duyệt phía cán bộ và vướng rào chặn giai đoạn bảo vệ nên chu trình nghiệp vụ TP3 chưa khép kín được trong vận hành thực tế.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Phân tích hạn chế thực tế: Chỉ nửa đầu của quy trình (sinh viên nộp đường dẫn minh chứng TP3 và lưu trạng thái chờ duyệt) được triển khai ở cả tầng ứng dụng lẫn giao diện nộp bài/nhật ký; hoàn toàn không có chức năng, API hay giao diện phê duyệt hoặc từ chối minh chứng TP3 cho Giảng viên hoặc Quản trị viên, đồng thời thao tác nộp của sinh viên bị cản trở bởi hàm khóa giai đoạn bảo vệ khi hồ sơ đang ở pha bảo vệ.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/student/submissions.php` (L10 gọi `checkDefensePhaseLock()`, L190 gọi `EvaluationBridge::submitTp3Proof()`, L255–L261 và L410–L412 hiển thị `tp3_status`).
  - `src/student/logbook.php` (L11 gọi `checkDefensePhaseLock()` khi POST, L133 gọi `EvaluationBridge::submitTp3Proof()`, L159–L160 và L269 hiển thị `tp3_status`).
- Cầu nối & Ứng dụng & Hạ tầng:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`submitTp3Proof()` L266–L270).
  - `src/modules/Evaluation/Application/SubmitTp3Proof.php` (L1–L64; kiểm tra `$meta['student_id'] !== $actorStudentId` L45 và đặt `tp3_status = 'pending'` tại L51).
  - `src/modules/Evaluation/Infrastructure/SqlTp3Repository.php` (`updateTp3Status()` cập nhật bảng `registrations` hoặc `enterprise_internships`).
- Kiểm chứng thiếu luồng duyệt: tìm kiếm toàn bộ `src/` đối với `tp3_status` không tồn tại lệnh cập nhật sang `'approved'` hay `'rejected'`.
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`.

---

### 8.3. Hoàn tất đánh giá đồ án/khóa luận, kích hoạt chuỗi tin cậy hậu kiểm và cấp giấy chứng nhận hoàn thành

**a. Mã chức năng**
- Mã chính: `FN-G12-03`
- Các chức năng con:
  - `FN-G12-03.1`: Hoàn tất đánh giá đề tài và đồng bộ trạng thái hoàn thành hồ sơ khóa luận hoặc thực tập doanh nghiệp.
  - `FN-G12-03.2`: Kích hoạt chuỗi tin cậy hậu kiểm (phát hành chứng chỉ số Ed25519 và đóng dấu thời gian RFC 3161) sau khi giao dịch học vụ thành công.
  - `FN-G12-03.3`: Sinh viên xem và in Giấy chứng nhận hoàn thành song ngữ Việt–Anh mẫu CTUT kèm mã QR xác thực ngoại tuyến.

**b. Mô tả chức năng**
Chức năng là bước khép kín vòng đời quản lý khóa luận/thực tập: thực hiện thẩm định tổng hợp các điều kiện tiên quyết để chính thức chuyển hồ sơ đăng ký (cùng hồ sơ thực tập doanh nghiệp liên kết nếu có) sang trạng thái đã hoàn tất (`completed`), kích hoạt bất đồng bộ/hậu kiểm chuỗi phát hành chứng chỉ số tin cậy và dấu thời gian chuẩn quốc tế sau khi giao dịch học vụ đã chốt, và cho phép sinh viên xem hoặc in Giấy chứng nhận hoàn thành song ngữ Việt–Anh của Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT) tích hợp mã QR xác thực ngoại tuyến.

**c. Mục đích**
- Bảo đảm trạng thái hoàn thành tốt nghiệp học phần chỉ được xác lập khi mọi điều kiện học vụ (điểm chốt, không còn khiếu nại, bảo vệ hợp lệ, hậu bảo vệ hoàn tất) đều đã thỏa mãn trong một giao dịch nguyên tử.
- Gắn kết minh chứng xác thực hậu kiểm (nhưng độc lập an toàn lỗi) để bảo vệ tính toàn vẹn của kết quả tốt nghiệp mà không làm treo hoặc hỏng giao dịch học vụ lõi nếu hạ tầng tin cậy tạm thời không khả dụng.
- Cung cấp văn bản chứng nhận hoàn thành trang trọng, song ngữ và có mã QR tự kiểm tra cho sinh viên.

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Quản trị viên / Trưởng khoa / Thư ký / Giáo vụ — kích hoạt hoàn tất đánh giá (thường được gọi nối tiếp sau khi xác minh bản sửa hậu bảo vệ hoặc trực tiếp qua lớp cầu nối).
  - Sinh viên (Student) — truy cập, kiểm tra và in Giấy chứng nhận hoàn thành song ngữ.
- **Tác nhân phụ**: Phân hệ Tin cậy (Trust) và Phân hệ Đăng ký (Registration) — thực thi đồng bộ trạng thái đăng ký/thực tập và phát hành chứng chỉ số kèm dấu thời gian hậu kiểm.

**e. Điều kiện trước**
- Đối với hoàn tất đánh giá (`FN-G12-03.1`): người thao tác thuộc vai trò quản lý học vụ hợp lệ; bảng điểm đã chốt (`finalized`); không có đơn phúc khảo nào đang chờ xử lý; phiên bảo vệ (nếu có) không ở trạng thái bị hủy; hồ sơ hậu bảo vệ ở trạng thái đã xác minh (`verified`) hoặc không yêu cầu; nếu là hồ sơ thực tập B2B thì bắt buộc đã có đánh giá doanh nghiệp, trạng thái đang thực hiện, đã khóa phiếu phía doanh nghiệp và điểm tổng đạt từ 5,0 trở lên.
- Đối với chuỗi tin cậy hậu kiểm (`FN-G12-03.2`): giao dịch học vụ đã commit xong và các khóa cấu hình môi trường tin cậy (khóa tham chiếu độ dài tối thiểu 32 ký tự và cặp khóa ký Ed25519) đã được thiết lập.
- Đối với trang xem/in giấy chứng nhận (`FN-G12-03.3`): sinh viên đã đăng nhập, hồ sơ đăng ký phải đồng thời đạt trạng thái đã hoàn tất (`completed`) và trạng thái chấm điểm đã chốt (`finalized`).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có | Tham số điều phối / phiên sinh viên | Lớn hơn 0; tồn tại hồ sơ thỏa toàn bộ điều kiện hoàn tất | Xác định hồ sơ cần chốt hoàn tất hoặc xuất giấy chứng nhận |
| Danh sách vai trò người kích hoạt | Mảng chuỗi | Có (khi hoàn tất) | Phiên đăng nhập cán bộ | Thuộc tập quản trị, Trưởng khoa, thư ký hoặc giáo vụ | Xác thực thẩm quyền hoàn tất học vụ |
| Cấu hình khóa ký và tham chiếu tin cậy | Chuỗi bí mật | Không (fail-open) | Biến môi trường máy chủ | `[REDACTED]` | Dùng ký Ed25519 và tạo định danh tham chiếu cho chứng chỉ số |
| Địa chỉ cổng xác thực công khai | Chuỗi URL | Không (tự tạo cho QR) | Máy chủ ứng dụng | Gắn mã xác thực 64 ký tự hex khi chứng chỉ ở trạng thái hoạt động | Nội dung được mã hóa vào ảnh QR trên giấy chứng nhận |

**g. Quy trình nghiệp vụ**
1. Quy trình hoàn tất đánh giá (`FN-G12-03.1`) mở giao dịch cơ sở dữ liệu và tuần tự kiểm tra: (i) bảng điểm tồn tại và đang ở trạng thái đã chốt; (ii) không tồn tại đơn phúc khảo ở trạng thái chờ xử lý; (iii) phiên bảo vệ (nếu có) không bị hủy; (iv) trạng thái bản sửa hậu bảo vệ là đã xác minh hoặc không yêu cầu.
2. Sau khi vượt qua các bước kiểm tra, ca sử dụng ủy quyền qua cổng đồng bộ hoàn tất để chuyển hồ sơ đăng ký sang trạng thái hoàn tất (`completed`). Nếu hồ sơ gắn với thực tập doanh nghiệp, cổng này sử dụng khóa hàng độc quyền cấp cơ sở dữ liệu để kiểm tra sự tồn tại của phiếu đánh giá doanh nghiệp, trạng thái đang thực hiện, cờ đã khóa và điểm tổng lớn hơn hoặc bằng 5,0 rồi đồng thời cập nhật hồ sơ thực tập sang hoàn tất và đã chốt trong cùng một giao dịch.
3. Ngay sau khi giao dịch học vụ được xác nhận lưu (commit) và hệ thống xác nhận không còn nằm trong giao dịch mở (`FN-G12-03.2`), bộ điều hợp tin cậy hậu kiểm được gọi: nếu thiếu khóa bí mật cấu hình, hệ thống trả về trạng thái chưa sẵn sàng mà không báo lỗi ngược; nếu đủ cấu hình, hệ thống lần lượt chuẩn hóa sự kiện theo RFC 8785 (JCS), ký số Ed25519, cấp dấu thời gian RFC 3161 TSA và lưu vết chứng chỉ. Toàn bộ khối tin cậy này chạy theo cơ chế an toàn lỗi (fail-open): mọi ngoại lệ phát sinh tại tầng tin cậy bị bắt lại để tuyệt đối không làm hỏng trạng thái hoàn tất học vụ đã commit.
4. Khi sinh viên mở trang Giấy chứng nhận hoàn thành (`FN-G12-03.3`), hệ thống kiểm tra chặt chẽ điều kiện hồ sơ phải đồng thời ở trạng thái hoàn tất và điểm đã chốt; tính xếp loại học lực song ngữ dựa trên điểm tổng (từ 9,0: Xuất sắc / Excellent; từ 8,0: Giỏi / Very Good; từ 7,0: Khá / Good; từ 5,0: Trung bình / Average; dưới 5,0: Không đạt / Not Passed); định dạng học hàm/học vị giảng viên hướng dẫn và lãnh đạo Khoa; đọc thông tin chứng chỉ tin cậy từ cầu nối chứng chỉ; và nếu chứng chỉ đang ở trạng thái hoạt động (`ACTIVE`) cùng mã xác thực 64 ký tự thập lục phân hợp lệ thì tự sinh mã QR nội bộ hoàn toàn ngoại tuyến bằng thư viện ảnh tích hợp để chèn vào mẫu chứng nhận in khổ A4 ngang song ngữ Việt–Anh của CTUT.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên / Hệ thống | Kích hoạt hoàn tất đánh giá cho hồ sơ đã xác minh hậu bảo vệ | Mở giao dịch, kiểm tra 4 điều kiện học vụ (điểm chốt, hết phúc khảo chờ, không hủy bảo vệ, hậu bảo vệ đạt), đồng bộ khóa và hoàn tất hồ sơ đăng ký + thực tập doanh nghiệp rồi commit |
| 2 | Hệ thống (hậu kiểm) | Gọi bộ điều hợp tin cậy sau khi giao dịch học vụ đã commit | Kiểm tra khóa cấu hình (`[REDACTED]`), cấp chứng chỉ số Ed25519 và dấu thời gian RFC 3161 TSA (bỏ qua an toàn nếu thiếu cấu hình hoặc lỗi hạ tầng tin cậy) |
| 3 | Sinh viên | Truy cập trang xem/in giấy chứng nhận hoàn thành | Xác nhận hồ sơ đạt trạng thái hoàn tất + điểm chốt, tính xếp loại song ngữ, nạp trạng thái chứng chỉ số, sinh ảnh QR ngoại tuyến nếu chứng chỉ hoạt động và hiển thị mẫu chứng nhận CTUT song ngữ Việt–Anh |

**i. Luồng thay thế**
- **Hồ sơ thực tập B2B không đạt dưới 5,0 điểm**: Cổng đồng bộ hoàn tất từ chối hoàn tất tự động đối với hồ sơ thực tập có điểm tổng dưới 5,0 hoặc chưa có phiếu đánh giá doanh nghiệp bị khóa, ngăn chuyển nhầm sang trạng thái hoàn thành.
- **Môi trường chưa cấu hình khóa tin cậy hoặc chứng chỉ chưa kích hoạt (`ACTIVE`)**: Giao dịch hoàn tất học vụ vẫn thành công; trang giấy chứng nhận vẫn hiển thị đầy đủ thông tin học vụ song ngữ nhưng ẩn khối mã QR xác thực công khai cho tới khi chứng chỉ được phát hành và kích hoạt.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Điểm chưa chốt, còn đơn phúc khảo đang chờ, lịch bảo vệ bị hủy, hoặc bản sửa hậu bảo vệ đang ở trạng thái chờ/đã nộp chưa xác minh: hủy giao dịch hoàn tất và trả thông báo lỗi nghiệp vụ chi tiết.
  - Hồ sơ thực tập chưa có đánh giá doanh nghiệp, chưa bị khóa phía doanh nghiệp, hoặc điểm tổng nhỏ hơn 5,0: cổng đồng bộ từ chối hoàn tất và hoàn tác giao dịch.
  - Thiếu biến môi trường khóa bí mật ký Ed25519 hoặc lỗi kết nối máy chủ dấu thời gian TSA: bộ điều hợp tin cậy trả trạng thái chưa sẵn sàng hoặc ngoại lệ được nuốt an toàn, giữ nguyên kết quả hoàn tất học vụ đã commit.
  - Sinh viên mở trang giấy chứng nhận khi hồ sơ chưa hoàn tất hoặc điểm chưa chốt: từ chối hiển thị chứng nhận và báo chưa đủ điều kiện.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Không có nút thao tác độc lập trên giao diện web gọi thẳng ca sử dụng hoàn tất đánh giá cho những hồ sơ có trạng thái hậu bảo vệ là không yêu cầu — trên web chỉ kích hoạt gián tiếp thông qua nút chuyển đổi trạng thái hậu bảo vệ ở trang quản trị.

**k. Quy tắc nghiệp vụ**
- `BR-G12-06`: Một đề tài chỉ được chuyển sang trạng thái hoàn tất khi thỏa đồng thời: điểm đã chốt, không còn đơn phúc khảo chờ xử lý, không bị hủy bảo vệ và bản sửa hậu bảo vệ đạt hoặc không yêu cầu (`INV-EVA-05`).
- `BR-G12-07`: Đối với thực tập doanh nghiệp, việc xác nhận hoàn tất bắt buộc phải khóa và hoàn tất đồng bộ cả hai bảng đăng ký và thực tập trong cùng một giao dịch học vụ; đánh giá của doanh nghiệp đơn lẻ không bao giờ đủ quyền tự hoàn tất hồ sơ.
- `BR-G12-08`: Mọi thao tác phát hành chứng chỉ số và dấu thời gian thuộc phân hệ Tin cậy chỉ được phép chạy sau khi giao dịch học vụ đã commit và phải tuân thủ nguyên tắc an toàn lỗi (fail-open), không bao giờ làm hoàn tác sự kiện học vụ đã chốt.
- `BR-G12-09`: Giấy chứng nhận hoàn thành chỉ hiển thị cho hồ sơ đã hoàn tất và đã chốt điểm; mã QR xác thực chỉ được sinh khi chứng chỉ đạt trạng thái hoạt động (`ACTIVE`) với mã xác thực 64 ký tự hex hợp lệ và phải sinh hoàn toàn ngoại tuyến trên máy chủ nội bộ.

**l. Dữ liệu đầu ra**
- Hồ sơ đăng ký (và hồ sơ thực tập nếu có) được cập nhật trạng thái `completed` và trạng thái chấm điểm `finalized`.
- Bản ghi chứng chỉ số và dấu thời gian RFC 3161 (khi hạ tầng Tin cậy khả dụng).
- Trang in Giấy chứng nhận hoàn thành song ngữ Việt–Anh khổ A4 ngang mẫu CTUT kèm ảnh QR Base64 ngoại tuyến (nếu chứng chỉ hoạt động).

**m. Điều kiện sau**
- **Khi thành công**: Hồ sơ khép lại toàn bộ chu trình học vụ (`completed`); sinh viên có thể xem và in Giấy chứng nhận hoàn thành cùng kết quả xác thực tin cậy; bảng Hồ sơ học thuật điện tử (Nhóm 13) có đủ sự kiện hoàn tất để hiển thị.
- **Khi thất bại**: Giao dịch học vụ hoàn tác sạch sẽ, trạng thái hồ sơ giữ nguyên; nếu chỉ thất bại ở bước tin cậy hậu kiểm thì sự kiện hoàn tất học vụ vẫn được giữ nguyên vẹn và có thể phát hành bổ sung sau.

**n. Dữ liệu liên quan**
- Bảng `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`): Lưu `status` (`completed`), `grading_status` (`finalized`), `post_defense_status`.
- Bảng `enterprise_internships` (PK: `id`; FK: `registration_id` -> `registrations.id`, `enterprise_id`, `student_id`): Được đồng bộ cùng lúc sang `status = 'completed'` và `grading_status = 'finalized'`.
- Bảng `grades`, `grade_appeals`, `defenses`, `enterprise_evaluations`: Các bảng tham gia kiểm tra điều kiện tiên quyết hoàn tất.
- Bảng `academic_credentials` (PK: `id`; FK: `registration_id` -> `registrations.id`) và `tsa_records` (PK: `id`): Lưu trữ chứng chỉ số Ed25519 và dấu thời gian RFC 3161 được kích hoạt hậu kiểm.

**o. Mối liên hệ với các chức năng khác**
- Nhận đầu vào trực tiếp từ `FN-G12-01` (xác minh hậu bảo vệ), `FN-G11-02` (đánh giá doanh nghiệp đã khóa), `FN-G11-03` (điểm chốt) và `FN-G11-05` (không còn phúc khảo chờ).
- Kích hoạt cầu nối sang Nhóm 16 (Xác thực học thuật và Blockchain — phát hành chứng chỉ số và dấu thời gian RFC 3161) và cung cấp sự kiện hoàn tất chính tắc cho Nhóm 13 (Hồ sơ học thuật điện tử).

**p. Kỹ thuật triển khai**
- Áp dụng mô hình Giao dịch Đơn vị Công việc kết hợp Cổng giao tiếp giữa các mô-đun (phân hệ Đánh giá gọi cổng hoàn tất sang phân hệ Đăng ký và cổng tin cậy sang phân hệ Tin cậy), thực thi nguyên tắc fail-open bằng khối bắt ngoại lệ sau commit và kiểm tra chặt điều kiện không còn giao dịch mở trước khi gọi tầng Tin cậy.
- Trang chứng nhận sinh viên sử dụng công cụ sinh ảnh QR thuần PHP xuất chuỗi Base64 nội bộ ngay trên máy chủ (thay thế hoàn toàn dịch vụ QR trực tuyến bên thứ ba từ sau Chặng 1) và định dạng thoát XSS toàn bộ dữ liệu xuất.

**q. Ý nghĩa thực tiễn**
- Đóng vai trò điểm kết thúc chuẩn hóa, đáng tin cậy của toàn bộ quy trình khóa luận/thực tập tại CTUT: kết hợp kỷ luật hoàn tất giao dịch học vụ, tích hợp chứng thực hậu kiểm không phụ thuộc mạng và mang lại giấy chứng nhận song ngữ chuyên nghiệp cho sinh viên.

**r. Trạng thái triển khai**
`Đã triển khai và có bằng chứng hoạt động`

Phân tích kiểm chứng thực tế: Ca sử dụng hoàn tất đánh giá, cổng đồng bộ khóa hàng khóa luận/thực tập, bộ điều hợp tin cậy hậu kiểm sau commit và trang cấp giấy chứng nhận song ngữ Việt–Anh kèm mã QR sinh ngoại tuyến đều đã triển khai hoàn chỉnh, tuân thủ nguyên tắc fail-open và có bằng chứng kiểm thử tự động bao phủ cả tầng ứng dụng lẫn kiểm tra HTTP/QR thực tế (lưu ý nhỏ về vận hành: trên giao diện quản trị hiện mới gọi nối qua nút chuyển trạng thái hậu bảo vệ, chưa có nút hoàn tất độc lập riêng cho các hồ sơ không yêu cầu bản sửa hậu bảo vệ).

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint: `src/student/completion-certificate.php` (kiểm tra `r.status = 'completed' AND r.grading_status = 'finalized'`, đọc `grades.final_score`, ánh xạ xếp loại song ngữ `Xuất sắc/Excellent`..`Không đạt/Not Passed`, gọi `AcademicCredentialBridge::repository()->view()`, `TrustBridge::verifyIssuedCredential()`, sinh QR ngoại tuyến tại L191 `SimpleQR::getBase64($qrPayload)` khi `status === 'ACTIVE'` và `verification_id` khớp 64 hex), `src/admin/administration.php` (gọi `togglePostDefenseStatus()` dẫn tới hoàn tất).
- Cầu nối & Ứng dụng & Hạ tầng liên mô-đun:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`completeProjectEvaluation()` L275–L279).
  - `src/modules/Evaluation/Application/CompleteProjectEvaluation.php` (L1–L123; 4 điều kiện kiểm tra L62–L94, gọi `RegistrationCompletionGateway` L96, `commit()` L102, gọi fail-open `PostFinalizationTrustAdapter` L105–L112).
  - `src/modules/Evaluation/Application/VerifyPostDefenseRevision.php` (L80–L104 gọi lồng `CompleteProjectEvaluation` và gọi `PostFinalizationTrustAdapter` sau commit ngoài cùng).
  - `src/modules/Evaluation/Infrastructure/RegistrationCompletionGateway.php` (L1–L29; kiểm tra `inTransaction()`, `FOR UPDATE` trên `enterprise_internships`, kiểm tra `enterprise_evaluations`, `status === 'ongoing'`, `is_locked`, `final_score >= 5`, gọi `RegistrationBridge::completeRegistration()` và đồng bộ hoàn tất).
  - `src/modules/Trust/Infrastructure/Integration/PostFinalizationTrustAdapter.php` (L1–L70; kiểm tra `!$db->inTransaction()`, đọc biến môi trường `[REDACTED]`, điều phối `IssueCredential`, `TimestampCredential`, `FinalizeTrustIssuanceService`).
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`, `src/tests/test_baseline_inherited_successor.php`, `src/tests/test_domain_capability_repair.php`, `src/tests/test_mc1_http_authorization.php` (L90–L110 kiểm chứng HTTP cho `completion-certificate.php`), `src/tests/test_document_qr.php`, `src/tests/test_qa0_thesis_e2e.php`.

---

## Tổng kết Nhóm 12

### Bảng tổng hợp chức năng

| Mã chức năng | Tên chức năng | Số chức năng con | Tác nhân chính | Trạng thái triển khai |
| :--- | :--- | :---: | :--- | :--- |
| `FN-G12-01` | Nộp bản chỉnh sửa luận văn sau bảo vệ và xác minh của Giảng viên/Hội đồng/Quản trị | 2 | Sinh viên, Quản trị viên / Thư ký / Giáo vụ / Trưởng khoa | Đã triển khai nhưng còn hạn chế |
| `FN-G12-02` | Nộp minh chứng hoàn thành sau bảo vệ TP3 | 2 | Sinh viên | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G12-03` | Hoàn tất đánh giá đồ án/khóa luận, kích hoạt chuỗi tin cậy hậu kiểm và cấp giấy chứng nhận hoàn thành | 3 | Quản trị viên / Trưởng khoa / Thư ký, Sinh viên | Đã triển khai và có bằng chứng hoạt động |

- **Tổng số chức năng chính**: 3
- **Tổng số chức năng con**: 7

### Phân bố theo 6 mức trạng thái chuẩn

| Mức trạng thái | Số lượng | Các chức năng |
| :--- | :---: | :--- |
| `Đã triển khai và có bằng chứng hoạt động` | 1 | `FN-G12-03` |
| `Đã triển khai nhưng còn hạn chế` | 1 | `FN-G12-01` |
| `Đang triển khai hoặc chưa hoàn chỉnh` | 1 | `FN-G12-02` |
| `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm` | 0 | — |
| `Được đề xuất nhưng chưa triển khai` | 0 | — |
| `Chưa đủ bằng chứng để xác định` | 0 | — |

### Sai lệch giữa tài liệu, thiết kế và mã nguồn thực tế

| STT | Nội dung tài liệu / thiết kế / thông báo UI | Thực tế trong mã nguồn | Tác động |
| :--- | :--- | :--- | :--- |
| 1 | `USE_CASE_REGISTRY.md` (`UC-EVA-06`) gắn chức năng nộp và xác minh chỉnh sửa sau bảo vệ vào `student/results.php` (và ngụ ý có quy trình xác minh của giảng viên/hội đồng). | Việc nộp bản sửa nằm ở `src/student/submissions.php:233`, còn việc xác minh chỉ có tại `src/admin/administration.php:43` qua `togglePostDefenseStatus()` — không tồn tại giao diện xác minh cho giảng viên/hội đồng. | Sai lệch ánh xạ tài liệu Use Case và thiếu luồng thẩm định chuyên môn từ hội đồng. |
| 2 | Sinh viên có thể nộp bản chỉnh sửa sau bảo vệ (`submissions.php`) và minh chứng TP3 (`submissions.php`, `logbook.php`) ngay sau khi bảo vệ xong (trước khi hoàn tất đề tài). | Cả `student/submissions.php:10` và `student/logbook.php:11` (POST) đều gọi `checkDefensePhaseLock()`, chuyển hướng cưỡng bức sinh viên nếu hồ sơ vẫn là `approved` và có lịch/đủ điều kiện bảo vệ. | Tạo deadlock quy trình khiến sinh viên không mở được biểu mẫu nộp bản sửa/TP3 trước khi `registrations.status = 'completed'`. |
| 3 | Thiết kế `PostDefenseRevision::verify()` yêu cầu bản ghi phải đang ở trạng thái `submitted` và có tệp `post_defense_file` trước khi duyệt sang `verified`. | `EvaluationBridge::togglePostDefenseStatus()` truyền `$target` vào `VerifyPostDefenseRevision`, kích hoạt nhánh gọi thẳng `updateStatus()` (L69–L72) và bỏ qua kiểm tra `PostDefenseRevision::verify()`. | Quản trị viên có thể chuyển hồ sơ không có tệp bản sửa lên trạng thái `verified`. |
| 4 | Giao diện sinh viên (`submissions.php:410`, `logbook.php:269`) và lược đồ `tp3_status` thiết kế đủ 3 trạng thái `pending`, `approved`, `rejected`. | Trong toàn bộ `src/`, chỉ có `SubmitTp3Proof` đặt `tp3_status = 'pending'`; hoàn toàn không tồn tại UI, API hoặc Use Case nào để chuyển `tp3_status` sang `approved` hay `rejected`. | Chu trình xét duyệt minh chứng TP3 bị đứt gãy sau bước sinh viên nộp bài. |
| 5 | `USE_CASE_REGISTRY.md` (`UC-OPS-09` cho `student/completion-certificate.php`) và các tài liệu cũ từng ghi chú QR sinh qua API bên ngoài; một số mô tả `VerifyPostDefenseRevision` nhắc chung chung tới `defenses`. | `SqlPostDefenseRepository` thao tác trực tiếp trên bảng `registrations` (`post_defense_file`, `post_defense_status`); `student/completion-certificate.php` đã cập nhật sang dùng `SimpleQR::getBase64()` ngoại tuyến hoàn toàn và bổ sung mẫu song ngữ CTUT có kiểm chứng HTTP. | Xác thực cập nhật dương tính từ Chặng 1 về QR ngoại tuyến và làm rõ bảng lưu trữ thực tế của hậu bảo vệ. |
