# Danh Mục Quy Tắc Nghiệp Vụ (Business Rules Catalog)

Tài liệu này tổng hợp và hệ thống hóa toàn bộ **288 quy tắc nghiệp vụ (`BR-*`)** được trích xuất từ khảo sát mã nguồn trên 20 nhóm chức năng `G01`–`G20`, đồng thời phân định trung thực nguồn hiệu lực giữa quy định đào tạo tham chiếu và cơ chế thực thi thực tế trong mã nguồn.

## 1. Bối cảnh pháp lý và sai lệch nguồn quy chế đào tạo

Theo ghi nhận tại `docs/ddss/policies/REGULATORY_SOURCE_MATRIX.md` và trong mã nguồn đánh giá hiện hành:

- Văn bản địa phương *Quy định thực hiện ĐA–KL–TT (số hiệu tham chiếu 339/QĐ-ĐHKTCN)* hiện được đánh dấu trạng thái nguồn **bản dự thảo lấy ý kiến và còn xung đột mã hiệu/tiêu đề với tham chiếu chương trình đào tạo công khai** (`DRAFT_CONFIRMED; CONFLICTING; approval_scope=NONE`).

- Hệ quả kỹ thuật được phản ánh trung thực trong mã nguồn: các quy tắc ngưỡng GPA (2.8/2.2 vs 2.5/120 vs 2.0/100), tỷ lệ trọng số điểm Điều 9 (TP1 0,3 / TP2 0,1 / TP3 0,6 và độ lệch tối đa 2,0 điểm), định mức hướng dẫn theo học hàm (GS/GVCC 9–18, PGS/TS/GVC 6–12, ThS 3–6) và khung thời gian thực hiện (10–12 tuần thực hiện, 7 ngày gia hạn, 21 ngày đổi đơn vị) được hiện thực hóa không đồng nhất giữa lớp quy tắc mới, lớp chính sách DDSS và các trang quản trị cũ.

## 2. Danh mục chi tiết 288 quy tắc nghiệp vụ theo 20 nhóm chức năng

### Nhóm 01: Xác thực và Quản lý tài khoản (24 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G01-01` | `FN-G01-01` | Mật khẩu lưu trữ phải sử dụng hàm băm mật khẩu một chiều chuẩn an toàn và kiểm chứng qua hàm so khớp chuẩn, không lưu hay so sánh bản rõ. |
| `BR-G01-02` | `FN-G01-01` | Khi đăng nhập thành công, mã định danh phiên bắt buộc phải được tái tạo mới và hủy phiên cũ để ngăn tấn công chiếm đoạt phiên cố định. |
| `BR-G01-03` | `FN-G01-01` | Phiên làm việc áp dụng chu kỳ kiểm tra lại trạng thái tài khoản từ cơ sở dữ liệu sau mỗi `300 giây` (tức khoảng trễ thu hồi quyền đối với tài khoản nội bộ bị khóa giữa phiên tối đa là 300 giây); riêng vai trò `enterprise` luôn được kiểm tra trạng thái xác thực doanh nghiệp ở mọi lượt nạp ngữ cảnh người dùng. |
| `BR-G01-04` | `FN-G01-01` | (**Quy tắc bị khuyết thiếu trong mã nguồn hiện tại**): Tài khoản đã bị đánh dấu xóa mềm (`is_deleted = 1` hoặc `deleted_at IS NOT NULL`) lẽ ra không được phép đăng nhập. Tuy nhiên, mã nguồn truy vấn người dùng và hàm đánh giá điều kiện đăng nhập trong miền định danh hiện tại chưa lọc hai cột xóa mềm này, dẫn đến lỗ hổng tài khoản đã xóa mềm nhưng chưa tắt `is_active` hoặc chưa chuyển `account_status = 'suspended'` vẫn có thể đăng nhập. |
| `BR-G01-05` | `FN-G01-01` | (**Chưa nhất quán giữa chính sách và thực thi**): Trình quản lý phiên chuẩn đặt thuộc tính cookie an toàn, nhưng điểm vào đăng nhập gọi khởi tạo phiên thô ngay đầu tệp khiến các tham số thiết lập cookie bị bỏ qua nếu phiên đã bắt đầu từ trước. |
| `BR-G01-06` | `FN-G01-02` | Chỉ tài khoản vai trò doanh nghiệp có đúng một liên kết thành viên đại diện đang hoạt động gắn với doanh nghiệp đã xác thực và đang hoạt động mới được phép tạo phiên doanh nghiệp. |
| `BR-G01-07` | `FN-G01-02` | Bộ bảo vệ chống spam đăng ký doanh nghiệp quy định hạn mức `5 yêu cầu / 3.600 giây` theo địa chỉ IP, `5 yêu cầu / 3.600 giây` theo định danh trình duyệt và `2 yêu cầu / 3.600 giây` theo email. |
| `BR-G01-08` | `FN-G01-02` | (**Vi phạm thực thi trong mã nguồn**): Hồ sơ doanh nghiệp mới tạo bắt buộc phải có mã số thuế duy nhất và được liên kết qua bảng trung gian tư cách thành viên thay vì đồng nhất khóa chính giữa hai bảng tài khoản và doanh nghiệp. |
| `BR-G01-09` | `FN-G01-03` | Hệ thống không tự động tạo mới người dùng từ dữ liệu Google OAuth; chỉ cho phép liên kết với tài khoản nội bộ hiện hữu có email duy nhất thuộc hai tên miền `ctuet.edu.vn` và `student.ctuet.edu.vn` đã được Google xác minh. |
| `BR-G01-10` | `FN-G01-03` | Cấu hình tích hợp Google và reCAPTCHA tuân thủ nguyên tắc đóng an toàn: không dùng giá trị khóa bí mật mặc định trong mã nguồn, luôn kiểm chứng chứng chỉ TLS cho các kết nối ra ngoài và yêu cầu đối khớp chính xác đường dẫn callback với địa chỉ gốc ứng dụng. |
| `BR-G01-11` | `FN-G01-03` | Xác thực reCAPTCHA v3 yêu cầu điểm tối thiểu `0.5`, hành động khớp `login`, tên miền khớp cấu hình và dấu thời gian kiểm định nằm trong cửa sổ `[-120 giây, +30 giây]`. |
| `BR-G01-12` | `FN-G01-03` | (**Sai lệch thực thi giữa chính sách và điều hướng**): Chính sách cho phép tài khoản có vai trò thuộc tập đầy đủ gồm cả `admin` vượt qua bước kiểm tra quyền Google, nhưng cấu trúc rẽ nhánh điều hướng cục bộ bỏ sót trường hợp `admin` dẫn tới tự hủy phiên ngay sau khi xác thực thành công. |
| `BR-G01-13` | `FN-G01-04` | Mã đặt lại mật khẩu phải có độ dài ngẫu nhiên 32 byte, chỉ lưu giá trị băm SHA-256 trong cơ sở dữ liệu (không lưu token gốc), có hiệu lực `1.800 giây` (30 phút) và chỉ được sử dụng duy nhất một lần. |
| `BR-G01-14` | `FN-G01-04` | Ngưỡng giới hạn tần suất áp dụng `10 / 5 / 3` lượt trong `900 giây` cho bước yêu cầu khôi phục (IP / trình duyệt / email) và `20 / 12 / 6` lượt trong `900 giây` cho bước đặt lại (IP / trình duyệt / token). |
| `BR-G01-15` | `FN-G01-04` | Thông báo phản hồi cho bước gửi email khôi phục phải bất biến không phụ thuộc việc email có tồn tại hay không nhằm phòng chống dò quét danh sách tài khoản. |
| `BR-G01-16` | `FN-G01-04` | Độ dài mật khẩu tối thiểu ở giao diện đặt lại là `6 ký tự` (ngắn hơn chuẩn bảo mật khuyến nghị 8+ ký tự, cần ghi nhận theo đúng thực tế mã nguồn). |
| `BR-G01-17` | `FN-G01-04` | (**Chưa tận dụng cấu trúc CSDL**): Bảng khôi phục mật khẩu có khóa ngoại `user_id` tham chiếu người dùng và bảng hàng đợi email `mail_queue` phục vụ gửi bất đồng bộ, nhưng thực tế mã nguồn hiện để `user_id = NULL` khi chèn và gửi email đồng bộ trực tiếp thay vì đưa vào hàng đợi. |
| `BR-G01-18` | `FN-G01-05` | Hệ thống phân 7 vai trò (`it_admin`, `admin`, `secretary`, `dean`, `lecturer`, `student`, `enterprise`) với phân cấp quản trị chặt chẽ: giáo vụ chỉ quản lý nhóm vai trò cơ bản; quản trị viên không can thiệp tài khoản đặc quyền cao; quản trị viên CNTT quản lý toàn hệ thống. |
| `BR-G01-19` | `FN-G01-05` | Không một tác nhân nào được phép tự vô hiệu hóa, tự hạ quyền hoặc tự xóa chính mình; hệ thống luôn phải giữ ít nhất một quản trị viên cấp cao đang hoạt động. |
| `BR-G01-20` | `FN-G01-05` | (**Không nhất quán dữ liệu**): Hai cơ chế đánh dấu xóa mềm (`is_deleted` và `deleted_at`) phải được cập nhật đồng bộ cùng lúc khi xóa tài khoản và hủy kích hoạt `is_active = 0`, nhưng trình xử lý xóa người dùng hiện chỉ ghi `is_deleted = 1`. |
| `BR-G01-21` | `FN-G01-05` | Việc cập nhật tài khoản qua trang chỉnh sửa chi tiết bỏ sót bước ghi nhật ký kiểm toán và thiếu chính sách đặt mật khẩu ban đầu an toàn khi tạo mới (vẫn dùng mật khẩu mặc định cố định `[REDACTED]`). |
| `BR-G01-22` | `FN-G01-06` | (`INV-CORE-01`): Hồ sơ cá nhân sinh viên do sinh viên tự quản lý thông tin liên hệ và kỹ năng tự khai báo phải tách biệt rạch ròi với Hồ sơ học thuật điện tử vốn chỉ hiển thị dữ liệu chính thức đã chốt của nhà trường (đã tuân thủ sau đợt khắc phục P0). |
| `BR-G01-23` | `FN-G01-06` | Dữ liệu chuyên môn giảng viên khi gửi sang bộ sinh vector AI bên ngoài phải đi qua bộ kiểm tra chính sách xử lý AI và dịch vụ khử PII trước khi truyền đi. |
| `BR-G01-24` | `FN-G01-06` | (**Còn hạn chế đồng bộ giữa các vai trò**): Mọi yêu cầu đổi mật khẩu trực tuyến bắt buộc phải xác thực mật khẩu hiện tại, đạt độ dài tối thiểu (>= 8 ký tự), có kiểm tra CSRF và tái tạo mã phiên; đã hoàn thiện phần kiểm tra mật khẩu cũ/độ dài/CSRF ở cổng sinh viên và quản trị viên, nhưng chưa áp dụng xác minh mật khẩu hiện tại cho Trưởng khoa, Giảng viên và Doanh nghiệp. |

### Nhóm 02: Quản lý học vụ (20 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G02-01` | `FN-G02-01` | Ngày kết thúc đợt đăng ký bắt buộc phải lớn hơn ngày bắt đầu đợt; học kỳ phải nằm trong danh mục chuẩn (`HK1`, `HK2`, `HK_HE`, v.v.). |
| `BR-G02-02` | `FN-G02-01` | Khi lưu đợt, hệ thống tự động đồng bộ hai mốc hạn nộp tổng thể bằng công thức `end_date + 14 ngày` vào cấu hình hệ thống. |
| `BR-G02-03` | `FN-G02-01` | Không được xóa vật lý đợt đăng ký nếu đã phát sinh đăng ký thuộc khoảng thời gian của đợt; thay vào đó chuyển sang đóng đợt. |
| `BR-G02-04` | `FN-G02-01` | (**Chưa nhất quán dữ liệu**): Các đăng ký mới từ phân hệ đăng ký hoặc đề xuất sinh viên chưa luôn gán `round_id`, dẫn đến truy vấn thống kê chi tiết đợt đang phải đếm gián tiếp theo ngày đăng ký thay vì khóa ngoại `round_id`. |
| `BR-G02-05` | `FN-G02-02` | Chỉ sinh viên đạt điều kiện học vụ mới được phép đăng ký hoặc đề xuất đề tài loại Khóa luận tốt nghiệp (`thesis`); trường hợp không đạt bị điều hướng hoặc ép về loại Thực tập tốt nghiệp (`internship`). |
| `BR-G02-06` | `FN-G02-02` | (**Xung đột quy tắc trong mã nguồn**): Chưa thống nhất một nguồn chân lý duy nhất cho ngưỡng điều kiện Khóa luận giữa Quy chế 339 (`GPA >= 2.8`, `điểm rèn luyện >= 80`), logic nhập Excel (`GPA >= 2.5`, `tín chỉ >= 120`) và Use Case kiểm tra điều kiện (`thesis_eligible = 1` hoặc cài đặt hệ thống mặc định `GPA >= 2.0`, `tín chỉ >= 100`). |
| `BR-G02-07` | `FN-G02-02` | (**Vi phạm bảo mật tối thiểu hóa dữ liệu**): Mọi API và JSON nhúng giao diện tuyệt đối không được phép chứa chuỗi băm mật khẩu hoặc định danh liên kết OAuth; hiện quy tắc này chưa được thực thi ở hai điểm truy cập sinh viên. |
| `BR-G02-08` | `FN-G02-03` | Giá trị định mức hướng dẫn do Trưởng khoa cấp nhật phải nằm trong khoảng an toàn `[0, 50]`. |
| `BR-G02-09` | `FN-G02-03` | (**Quy tắc bị khuyết trong thực thi**): Định mức hướng dẫn theo quy chuẩn học hàm của nhà trường (ví dụ: ThS/TS/PGS/GS tương ứng các ngưỡng quy chế) hiện không được kiểm tra bắt buộc khi Trưởng khoa cập nhật định mức; hệ thống vẫn chấp nhận bất kỳ số nguyên nào trong `[0, 50]` bất kể học hàm. |
| `BR-G02-10` | `FN-G02-03` | (**Không nhất quán cách tính tải hướng dẫn**): Kho hồ sơ giảng viên chuẩn tính tải hiện có bằng tổng hồ sơ `pending` và `approved`, trong khi trang danh sách giảng viên cổng Trưởng khoa chỉ đếm `approved` và so với trần gán cứng `5`. |
| `BR-G02-11` | `FN-G02-04` | Mọi yêu cầu ngoại lệ học vụ phải có lý do cụ thể và tệp minh chứng kèm theo trước khi gửi tới Trưởng khoa. |
| `BR-G02-12` | `FN-G02-04` | Chỉ vai trò Trưởng khoa mới có thẩm quyền phê duyệt hoặc từ chối yêu cầu ngoại lệ. |
| `BR-G02-13` | `FN-G02-04` | Trình xử lý phê duyệt sử dụng khóa hàng bi quan (`FOR UPDATE`), chỉ cập nhật cột hiện hữu (`status`), đồng bộ cờ đủ điều kiện khóa luận (`thesis_eligible`) của sinh viên khi duyệt và ghi dấu vết vào bảng kiểm toán, không tham chiếu cột không tồn tại trên lược đồ V3. |
| `BR-G02-14` | `FN-G02-05` | Mọi biểu mẫu học vụ tạo trong phân hệ soạn thảo không được phép làm thay đổi điểm số chính thức hoặc chèn trường điểm giả lập (`grades` không bị tác động); payload chứa trường điểm bị từ chối ở mã HTTP 422. |
| `BR-G02-15` | `FN-G02-05` | Chỉnh sửa tài liệu phải tuân thủ khóa lạc quan theo số phiên bản (`revision`) và cơ chế chống trùng lặp lượt tạo (`request_id`). |
| `BR-G02-16` | `FN-G02-05` | Chữ ký điện tử gắn vào biểu mẫu học vụ hoàn tất chỉ chứng thực tính toàn vẹn ở tầng ứng dụng nội bộ (`LOCAL_APPLICATION_SIGNATURE_VALID`), không đồng nhất với xác nhận blockchain hay quyết định hội đồng chính thức. |
| `BR-G02-17` | `FN-G02-05` | Biểu mẫu `BM13` bị khóa cho đến khi tích hợp nguồn dữ liệu hội đồng khoa chính thức. |
| `BR-G02-18` | `FN-G02-06` | API đồng bộ M2M bắt buộc áp dụng chính sách đóng an toàn (fail-closed) khi thiếu khóa bí mật máy chủ, so khớp khóa theo thời gian hằng và giới hạn danh sách tác vụ hợp lệ. |
| `BR-G02-19` | `FN-G02-06` | Hạn mức hướng dẫn giảng viên đồng bộ qua M2M được kẹp an toàn trong đoạn `[1, 50]`. |
| `BR-G02-20` | `FN-G02-06` | (**Quy tắc bị khuyết thiếu trong thực thi**): Giao tiếp kết nối ngoài phải bật xác minh chứng chỉ TLS, đường dẫn cổng kết nối phải đọc động từ cấu hình môi trường thay vì gán cứng thư mục con, thao tác đồng bộ đề tài phải có khóa chống trùng lặp idempotent và phản hồi tổng hợp phải phản ánh chính xác trường hợp lỗi một phần. |

### Nhóm 03: Quản lý đề tài (18 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G03-01` | `FN-G03-01` | Đề tài loại Khóa luận tốt nghiệp tương ứng quy cách đóng bìa xanh lá (`green`), Thực tập tốt nghiệp tương ứng bìa xanh dương (`blue`). |
| `BR-G03-02` | `FN-G03-01` | Xóa đề tài phải thực hiện xóa mềm đồng bộ cả hai dấu vết (`is_deleted = 1` và `deleted_at`) để không phá vỡ lịch sử các đăng ký liên quan. |
| `BR-G03-03` | `FN-G03-01` | (**Quy tắc bị bỏ qua tại tầng trình diễn**): Kiểm tra trùng lặp tiêu đề đã có sẵn ở tầng ứng dụng/kho lưu trữ nhưng bị tắt chủ động ở tất cả giao diện tạo đề tài, làm vô hiệu hóa rào cản chống trùng tiêu đề lúc nhập liệu. |
| `BR-G03-04` | `FN-G03-02` | Mỗi sinh viên tại một thời điểm chỉ được tồn tại tối đa một đăng ký ở trạng thái `pending` hoặc `approved`, bao gồm cả đề tài tự đề xuất. |
| `BR-G03-05` | `FN-G03-02` | Đề tài sinh viên tự đề xuất mặc định có `max_slots = 1`, `status = 'closed'`, `source = 'student'`, `approval_status = 'pending'`, chỉ dành riêng cho sinh viên khởi tạo. |
| `BR-G03-06` | `FN-G03-02` | Ràng buộc điều kiện làm Khóa luận được kiểm chứng qua cổng Học vụ; nếu không đạt, đề tài đề xuất tự động chuyển sang loại `internship`. |
| `BR-G03-07` | `FN-G03-03` | Sinh viên không đạt điều kiện làm Khóa luận tốt nghiệp và chưa có ngoại lệ được duyệt bị khóa bộ lọc ở loại hình Thực tập tốt nghiệp. |
| `BR-G03-08` | `FN-G03-03` | Đề tài nội bộ hiển thị cho sinh viên bắt buộc phải thỏa đồng thời trạng thái mở (`open`), đã phê duyệt (`approved`) và chưa bị xóa mềm. |
| `BR-G03-09` | `FN-G03-03` | Đề tài doanh nghiệp hiển thị cho sinh viên phải đang hoạt động (`active`) và đã qua bước kiểm định (`approved`). |
| `BR-G03-10` | `FN-G03-04` | Chỉ đề tài đang ở trạng thái chờ duyệt mới được phê duyệt hoặc từ chối; khi từ chối bắt buộc phải ghi rõ lý do. |
| `BR-G03-11` | `FN-G03-04` | Duyệt hoặc từ chối đề tài đề xuất phải cập nhật đồng bộ trạng thái bản ghi đăng ký liên quan trong cùng giao dịch cơ sở dữ liệu. |
| `BR-G03-12` | `FN-G03-04` | API duyệt hàng loạt bắt buộc kiểm tra vai trò Trưởng khoa và xác thực CSRF, thực thi thông qua các cầu nối nghiệp vụ chuẩn thay vì sửa SQL thô. |
| `BR-G03-13` | `FN-G03-05` | Kết quả phân tích chất lượng đề tài từ AI chỉ mang tính chất tư vấn tham khảo cho cán bộ thẩm định (`NON-AUTHORITATIVE`), tuyệt đối không tự động thay thế quyết định phê duyệt/từ chối. |
| `BR-G03-14` | `FN-G03-05` | Mọi nội dung gửi sang mô hình ngôn ngữ lớn bên ngoài bắt buộc phải vượt qua chính sách cho phép AI, giới hạn 12.000 ký tự, rate-limit 10 lượt/phút và được khử PII. |
| `BR-G03-15` | `FN-G03-05` | (**Vi phạm thực thi**): Giao diện kiểm định không được hiển thị chỉ số tương hợp gán cứng giả lập (`92%`), và dịch vụ gửi thông báo cho doanh nghiệp phải tra cứu mã người dùng đại diện hợp lệ từ bảng thành viên doanh nghiệp thay vì truyền `enterprise_id`. |
| `BR-G03-16` | `FN-G03-06` | Phê duyệt đổi tên đề tài bắt buộc phải tạo bản sao phân nhánh độc lập (`max_slots = 1`, `status = 'closed'`), không ghi đè đề tài gốc để bảo vệ các sinh viên khác cùng đề tài. |
| `BR-G03-17` | `FN-G03-06` | Quy trình chuyển đề tài/giảng viên phải đi qua bắt tay 2 pha tuần tự: giảng viên cũ duyệt rời trước, giảng viên mới duyệt nhận sau; nếu bất kỳ pha nào từ chối thì yêu cầu kết thúc ở trạng thái `rejected`. |
| `BR-G03-18` | `FN-G03-06` | (**Sai lệch quy chế và khuyết kiểm soát toàn vẹn**): Cần thống nhất lại thời hạn nghiệp vụ chuẩn (21 ngày từ `approved_at` so với 28 ngày từ `start_date` hiện hành, không bỏ qua khi `NULL`), áp dụng kiểm tra khóa hàng `FOR UPDATE` + slot + định mức ở pha tiếp nhận (đã chuẩn hóa xong phần kiểm tra CSRF chặt trên các giao diện giảng viên). |

### Nhóm 04: Đăng ký và phân bổ đề tài (16 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G04-01` | `FN-G04-01` | Chỉ được đăng ký đề tài khi có đợt đăng ký học vụ đang mở (`open`) và đề tài ở trạng thái mở nhận đăng ký và đã phê duyệt. |
| `BR-G04-02` | `FN-G04-01` | Sinh viên chỉ được giữ tối đa một bản ghi đăng ký đang hoạt động (`pending` hoặc `approved`) tại một thời điểm; tuy nhiên việc chưa có giao diện bảng nguyện vọng làm mất khả năng xếp nhiều nguyện vọng song song cho sinh viên trước giờ chốt đợt. |
| `BR-G04-03` | `FN-G04-01` | Kiểm tra số chỗ trống đề tài và định mức hướng dẫn giảng viên phải đặt trong giao dịch sử dụng khóa bi quan mức hàng (`FOR UPDATE`). |
| `BR-G04-04` | `FN-G04-01` | (**Còn hạn chế gán mã đợt**): Kiểm tra CSRF cho yêu cầu POST đăng ký đã được hoàn thiện (P0); vẫn cần gán mã đợt hiện hành vào trường `round_id` của bản ghi đăng ký. |
| `BR-G04-05` | `FN-G04-02` | Chỉ giảng viên hướng dẫn sở hữu đề tài đăng ký (hoặc quản trị viên có cờ ủy quyền hợp lệ) mới được duyệt/từ chối hồ sơ đó. |
| `BR-G04-06` | `FN-G04-02` | (`INV-REG-07`): Phê duyệt một đơn đăng ký phải tự động từ chối tất cả các đơn `pending` khác của cùng sinh viên trong cùng giao dịch nguyên tử. |
| `BR-G04-07` | `FN-G04-02` | Khi phê duyệt thành công, kiểm tra lại slot đề tài và hạn mức giảng viên dưới khóa `FOR UPDATE`, ghi nhận dấu mốc `approved_at` và `start_date`, không ghi đè dữ liệu hạ lưu của đề cương hoặc bảo vệ. |
| `BR-G04-08` | `FN-G04-03` | Giảng viên chấm dứt hướng dẫn tuyệt đối không được xóa vật lý bản ghi đăng ký; phải thực hiện chuyển trạng thái sang `cancelled` để bảo toàn dữ liệu học thuật. |
| `BR-G04-09` | `FN-G04-03` | Use Case ghi nhận bắt đầu đề tài không tự mở hoặc kết thúc giao dịch độc lập mà phải tham gia giao dịch của quy trình gọi cha để đảm bảo tính nguyên tử. |
| `BR-G04-10` | `FN-G04-03` | (**Cần chỉnh sửa đồng bộ mã nguồn**): Chức năng điều chuyển giảng viên phải đọc định mức thực từ hồ sơ giảng viên, chèn đúng giá trị `status` hợp lệ (`open`/`closed`) kết hợp `approval_status = 'approved'`, truyền đúng `actorId` thật của Trưởng khoa để hợp lệ khóa ngoại nhật ký kiểm toán và sửa lỗi đóng ngoặc kép thẻ biểu mẫu HTML. |
| `BR-G04-11` | `FN-G04-04` | Thuật toán ghép cặp xây dựng thứ tự ưu tiên của giảng viên dựa trên GPA sinh viên giảm dần, hòa GPA ưu tiên sinh viên nộp đơn sớm hơn (FIFO), tuân thủ hạn mức hướng dẫn còn trống của giảng viên. |
| `BR-G04-12` | `FN-G04-04` | Khi một sinh viên trúng tuyển qua phân bổ, toàn bộ các nguyện vọng chờ khác của sinh viên đó phải bị tự động từ chối trong cùng giao dịch (`INV-REG-07`). |
| `BR-G04-13` | `FN-G04-04` | (**Hạn chế nghiệp vụ còn cần hoàn thiện**): Điểm kích hoạt đã chuyển sang HTTP POST có kiểm tra CSRF (P0); vẫn cần bổ sung kiểm tra đầy đủ `max_slots` của từng đề tài trước khi duyệt hàng loạt, xử lý riêng sinh viên chưa đăng ký trong kịch bản trễ hạn, và đồng bộ điều kiện chạy cron sau khi đóng đợt. |
| `BR-G04-14` | `FN-G04-05` | Sinh viên chỉ được gửi tối đa một yêu cầu hủy ở trạng thái chờ xử lý cho một đăng ký đang được phê duyệt, không tự ý chuyển được trạng thái đăng ký. |
| `BR-G04-15` | `FN-G04-05` | Phê duyệt yêu cầu hủy bắt buộc phải là giao dịch nguyên tử cập nhật đồng thời trạng thái yêu cầu hủy (`approved`) và trạng thái đăng ký (`cancelled`), tuyệt đối không xóa vật lý bản ghi đăng ký. |
| `BR-G04-16` | `FN-G04-05` | Biểu mẫu gửi yêu cầu hủy ở cổng sinh viên và biểu mẫu duyệt ở cổng quản trị viên đều bắt buộc gửi kèm và kiểm tra mã CSRF hợp lệ (đã đồng bộ ở đợt khắc phục P0). |

### Nhóm 05: Quản lý Thực tập Doanh nghiệp (28 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G05-01` | `FN-G05-01` | Một tài khoản người dùng đại diện doanh nghiệp chỉ được phép liên kết hoạt động với tối đa một doanh nghiệp tại một thời điểm (chặn trạng thái đại diện mơ hồ). |
| `BR-G05-02` | `FN-G05-01` | Không tự động suy diễn quyền sở hữu doanh nghiệp dựa trên trùng mã số định danh người dùng hay trùng thư điện tử. |
| `BR-G05-03` | `FN-G05-01` | Mọi thao tác đọc hoặc ghi trên cổng doanh nghiệp đều phải giải quyết ngữ cảnh doanh nghiệp đã được ủy quyền từ máy chủ trước khi thực thi truy vấn nghiệp vụ. |
| `BR-G05-04` | `FN-G05-01` | Tài khoản thuộc vai trò doanh nghiệp đã xác minh mới đủ tư cách phát hành tin tuyển dụng chính thức và tiếp nhận sinh viên. |
| `BR-G05-05` | `FN-G05-02` | Mỗi vị trí thực tập của doanh nghiệp có số lượng tiếp nhận tối đa không vượt quá 20 sinh viên. |
| `BR-G05-06` | `FN-G05-02` | Không cho phép xóa vị trí thực tập khi đang có đơn ứng tuyển chưa bị từ chối gắn với vị trí đó. |
| `BR-G05-07` | `FN-G05-02` | Doanh nghiệp chỉ được phép thao tác trên các đề tài thuộc chính mã doanh nghiệp đã được ủy quyền. |
| `BR-G05-08` | `FN-G05-02` | (**Thiếu chốt máy chủ**): Thời hạn đề xuất vị trí B2B được cấu hình bằng tham số hệ thống, tuy nhiên hiện tại mới hiển thị khóa giao diện chứ chưa được áp đặt lại ở tầng giao diện lập trình máy chủ. |
| `BR-G05-09` | `FN-G05-03` | Một sinh viên không thể có nhiều hồ sơ thực tập doanh nghiệp đồng thời đang ở trạng thái chờ, đã duyệt hoặc đang diễn ra. |
| `BR-G05-10` | `FN-G05-03` | Tổng số hồ sơ đã duyệt hoặc đang thực tập của một vị trí không được vượt quá chỉ tiêu tối đa của vị trí đó (kiểm tra dưới khóa hàng giao dịch). |
| `BR-G05-11` | `FN-G05-03` | Phê duyệt của doanh nghiệp mới là điều kiện cần phía đối tác, chưa tự động chuyển kỳ thực tập sang trạng thái chính thức nếu chưa có xác nhận học vụ theo phân quyền vai trò. |
| `BR-G05-12` | `FN-G05-03` | (**Đang bị vi phạm**): Tuyệt đối không được rò rỉ dữ liệu điểm trung bình tích lũy nội bộ của sinh viên ra cho tài khoản doanh nghiệp bên ngoài (quy tắc đang bị vi phạm trong giao diện xét duyệt hiện hành). |
| `BR-G05-13` | `FN-G05-04` | Phải tuân thủ giới hạn thời gian đợt cấp giấy giới thiệu do nhà trường thiết lập theo chính sách kỳ hạn văn bản. |
| `BR-G05-14` | `FN-G05-04` | Cổng xác minh công khai tuyệt đối không trả về dữ liệu cá nhân thô và phải tuyên bố trung thực không sử dụng xác thực chuỗi khối cho giấy giới thiệu. |
| `BR-G05-15` | `FN-G05-04` | Mã QR nhúng trong tài liệu PDF phải được tạo hoàn toàn ngoại tuyến tại máy chủ, tuyệt đối không gửi nội dung hoặc liên kết sang dịch vụ tạo ảnh QR bên ngoài. |
| `BR-G05-16` | `FN-G05-04` | (**Thiếu kiểm tra sở hữu**): Mọi thao tác chuyển trạng thái (hủy, báo mất) bắt buộc phải xác minh quyền sở hữu chính chủ của sinh viên đối với bản ghi văn bản (quy tắc đang bị thiếu ở tầng ứng dụng và tầng hạ tầng hiện hành). |
| `BR-G05-17` | `FN-G05-05` | Thao tác tiếp nhận sinh viên qua QR chỉ hợp lệ đối với giấy giới thiệu đã cấp phát và về nguyên tắc phải do tài khoản đại diện doanh nghiệp xác nhận trong phiên bảo mật kèm chính sách chặn lộ đường dẫn giới thiệu. |
| `BR-G05-18` | `FN-G05-05` | Các tuyến điểm danh QR cũ dùng sai cơ chế định danh doanh nghiệp hoặc bảng dữ liệu không chuẩn hóa phải được đóng chặn cho đến khi thiết kế lại trên bảng thực tập hợp lệ. |
| `BR-G05-19` | `FN-G05-05` | Chức năng nhắc nhở tiến độ phải phát sinh thông báo thực vào hệ thống hàng đợi hoặc bảng thông báo thay vì phản hồi giả tại trình duyệt. |
| `BR-G05-20` | `FN-G05-06` | Sinh viên không được chuyển sang cùng doanh nghiệp đang thực tập hiện tại và doanh nghiệp mới phải được nhà trường xác minh. |
| `BR-G05-21` | `FN-G05-06` | Khi chuyển đơn vị, trạng thái tại đơn vị cũ chuyển sang thu hồi để bảo toàn lịch sử, không xóa vật lý. |
| `BR-G05-22` | `FN-G05-06` | Hành động đình chỉ thực tập phải sử dụng đúng mã định danh và vai trò của giảng viên hoặc cán bộ có thẩm quyền, và mọi thay đổi trạng thái thực tập cùng hậu quả đánh giá phải tuân theo biên giới thẩm quyền giữa đăng ký và đánh giá. |
| `BR-G05-23` | `FN-G05-07` | Ba điểm thành phần từ doanh nghiệp phải nằm trong đoạn `[0.0, 10.0]` và kết quả đánh giá từ doanh nghiệp chỉ mang tính biên nhận hành chính tham khảo, không phải chữ ký mật mã PKI và không tự động quyết định điểm học phần của nhà trường. |
| `BR-G05-24` | `FN-G05-07` | Chỉ sinh viên có quan hệ thực tập thực tế với doanh nghiệp mới được gửi phản hồi chiều ngược; danh tính sinh viên phải được ẩn khi hiển thị trên cổng doanh nghiệp. |
| `BR-G05-25` | `FN-G05-07` | Mọi giá trị danh mục khi lưu vào cơ sở dữ liệu phải nằm trong danh sách cho phép khớp lược đồ và phải được thoát ký tự HTML khi kết xuất. |
| `BR-G05-26` | `FN-G05-08` | Chỉ sinh viên chủ động bật cài đặt đồng thuận cho doanh nghiệp xem hồ sơ kỹ năng mới được tìm thấy và nhận lời mời từ doanh nghiệp. |
| `BR-G05-27` | `FN-G05-08` | Không tiết lộ điểm trung bình tích lũy hay hồ sơ học vụ mật của sinh viên qua chức năng gợi ý tuyển dụng. |
| `BR-G05-28` | `FN-G05-08` | Mọi kết quả ghép cặp từ trí tuệ nhân tạo phải mang tính gợi ý tham khảo thuần túy, không được gán nhãn thuật toán hay số lượng dữ liệu bịa đặt. |

### Nhóm 06: Quản lý Đề cương (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G06-01` | `FN-G06-01` | Chỉ sinh viên sở hữu hồ sơ đăng ký mới được quyền nộp đề cương cho hồ sơ đó. |
| `BR-G06-02` | `FN-G06-01` | Không cho phép nộp lại đề cương mới một khi đề cương hiện tại đã được phê duyệt chính thức. |
| `BR-G06-03` | `FN-G06-01` | Tệp đề cương phải được lưu bền vững trước khi cam kết giao dịch cơ sở dữ liệu và phải được xóa bù trừ nếu giao dịch gặp sự cố. |
| `BR-G06-04` | `FN-G06-01` | Mọi biên nhận hợp lệ phải gắn mã băm SHA-256 tệp và dữ liệu kiểm toán đồng bộ. |
| `BR-G06-05` | `FN-G06-02` | Lỗi kỹ thuật của trình quét hoặc dịch vụ AI không bao giờ được tự động quy đổi thành trạng thái đạt tính toàn vẹn. |
| `BR-G06-06` | `FN-G06-02` | Ngưỡng phân loại vi phạm trùng lặp áp dụng trong miền giá trị là từ 30 phần trăm trở lên (đối với trường hợp có điểm số định lượng xác thực). |
| `BR-G06-07` | `FN-G06-02` | Không gửi dữ liệu đề cương hoặc thông tin nhận dạng cá nhân ra API trí tuệ nhân tạo bên ngoài khi chính sách chưa cho phép năng lực nhúng đề cương. |
| `BR-G06-08` | `FN-G06-02` | Chỉ kết xuất trạng thái chờ kiểm định đối với đề cương không trùng băm toàn văn khi chưa có lớp đối chiếu ngữ nghĩa được cấp phép. |
| `BR-G06-09` | `FN-G06-03` | Giảng viên chỉ được phép xác nhận toàn vẹn thủ công và thẩm định đề cương của các sinh viên thuộc danh sách mình trực tiếp hướng dẫn (chống IDOR). |
| `BR-G06-10` | `FN-G06-03` | Từ chối đề cương bắt buộc phải đi kèm lý do cụ thể. |
| `BR-G06-11` | `FN-G06-03` | Theo bất biến miền hiện hành, không cho phép phê duyệt đề cương khi quá trình kiểm định tính toàn vẹn (tự động hoặc xác nhận thủ công hợp lệ) chưa ở trạng thái đạt hoặc đang báo vi phạm trùng lặp. |
| `BR-G06-12` | `FN-G06-03` | Trưởng khoa có thẩm quyền xác nhận toàn vẹn và duyệt thay thế ở cấp khoa nhưng vẫn bị ràng buộc bởi điều kiện khớp mã băm toàn vẹn (không bịa đặt điểm số đạo văn). |

### Nhóm 07: Quản lý Tiến độ Thực hiện (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G07-01` | `FN-G07-01` | Mỗi đồ án được thiết lập tối đa 15 tuần báo cáo theo khung học kỳ chuẩn. |
| `BR-G07-02` | `FN-G07-01` | Sinh viên đồ án không được nộp nhật ký thực tập doanh nghiệp và ngược lại, hệ thống tự động điều hướng chéo về đúng màn hình theo loại hình đề tài. |
| `BR-G07-03` | `FN-G07-01` | Với thực tập B2B, chỉ cho phép nộp nhật ký cho tuần không vượt quá số tuần đã diễn ra tính từ ngày bắt đầu kỳ thực tập, trong phạm vi trước ngày kết thúc và khi kỳ thực tập chưa bị khóa sổ; mỗi tuần chỉ được nộp một lần. |
| `BR-G07-04` | `FN-G07-01` | Mã QR hiển thị trên trang nhật ký phải được kết xuất hoàn toàn nội bộ tại máy chủ, tuyệt đối không gửi token hay định danh qua dịch vụ tạo ảnh bên ngoài. |
| `BR-G07-05` | `FN-G07-02` | Giảng viên chỉ được phép xem và phản hồi báo cáo tuần của sinh viên mà mình được phân công hướng dẫn. |
| `BR-G07-06` | `FN-G07-02` | Doanh nghiệp chỉ được phép phản hồi nhật ký tuần của thực tập sinh đang thuộc doanh nghiệp đã ủy quyền cho tài khoản đại diện. |
| `BR-G07-07` | `FN-G07-02` | Nhận xét của doanh nghiệp và trạng thái duyệt của giảng viên là hai chiều độc lập trên cùng một tuần báo cáo B2B. |
| `BR-G07-08` | `FN-G07-03` | Cảnh báo mức nhắc nhở sinh viên kích hoạt khi khoảng trống giữa lần nộp gần nhất và hiện tại đạt từ ngưỡng quy định trở lên; cảnh báo mức rủi ro cho sinh viên và giảng viên kích hoạt từ 21 ngày trở lên hoặc trước hạn nộp 3 ngày. |
| `BR-G07-09` | `FN-G07-03` | (**Còn hạn chế thực thi**): Mọi tác vụ định kỳ hệ thống phải cô lập khỏi HTTP công khai, có khóa chống chạy song song và ghi dấu chống gửi lặp; tác vụ nhắc báo cáo tuần đã bật rào chặn CLI (P1) và sửa tên cột truy vấn, nhưng vẫn thiếu khóa mutex chống gửi trùng và thiếu quy tắc chặn thư mục nền trên cấu hình web. |
| `BR-G07-10` | `FN-G07-04` | Mọi kết quả phân tích chỉ mang tính tư vấn hỗ trợ ra quyết định (tuyệt đối không tự động thay đổi điểm số, khóa tài khoản hay gán trạng thái học vụ chính thức). |
| `BR-G07-11` | `FN-G07-04` | Cấm tuyệt đối việc xuất hiện các khái niệm chẩn đoán tâm lý hay suy diễn trạng thái cảm xúc con người trong văn bản đầu ra (được bảo vệ bằng danh sách từ khóa cấm kiểm tra tự động). |
| `BR-G07-12` | `FN-G07-04` | Khi thiếu dữ liệu đầu vào đáng tin cậy, hệ thống phải trung thực kết luận chưa đủ dữ liệu chứ không được phép bịa đặt chỉ số hay giả vờ phân tích hoàn chỉnh. |

### Nhóm 08: Quản lý Báo cáo và Sản phẩm (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G08-01` | `FN-G08-01` | Tệp nộp cuối kỳ bắt buộc phải ở định dạng nén ZIP hợp lệ, vượt qua giới hạn chống bom nén (50 MB, 1.000 mục, tỷ lệ nén 100) và có chứa báo cáo PDF thật; riêng đồ án tốt nghiệp bắt buộc kèm tối thiểu một tệp mã nguồn văn bản hợp lệ. |
| `BR-G08-02` | `FN-G08-01` | Chứng thực bản quyền và quét liêm chính phải nằm trong ranh giới giao dịch nguyên tử cùng với bản ghi nộp bài; lỗi quét hoặc lỗi lưu sổ cái không được phép tạo bản ghi nộp cuối hợp lệ giả mạo. |
| `BR-G08-03` | `FN-G08-01` | Sinh viên chỉ được nộp sản phẩm cuối đồ án khi đã qua giai đoạn duyệt đề cương và trước khi bị khóa bảo vệ. |
| `BR-G08-04` | `FN-G08-02` | Giảng viên chỉ được phép phê duyệt hoặc yêu cầu nộp lại sản phẩm cuối của sinh viên do mình trực tiếp hướng dẫn. |
| `BR-G08-05` | `FN-G08-02` | Chỉ được thẩm định sản phẩm cuối đang ở trạng thái chờ xử lý (không được duyệt lại bài đã chốt nếu không có luồng nộp lại). |
| `BR-G08-06` | `FN-G08-02` | (**Đang bị vi phạm**): Không được hiển thị giá trị `0.0%` cho điểm kiểm định khi chưa có kết quả quét thực tế (quy tắc chống số 0 giả). |
| `BR-G08-07` | `FN-G08-03` | Áp dụng nguyên tắc từ chối mặc định (fail-closed): mọi tệp không tra cứu được chủ sở hữu xác thực trong cơ sở dữ liệu hoặc bị khớp nhập nhằng mà người dùng không thỏa mãn tất cả mối liên kết đều bị từ chối truy cập HTTP 403. |
| `BR-G08-08` | `FN-G08-03` | Việc kiểm tra phân quyền bắt buộc phải hoàn tất trước khi thực hiện bất kỳ lệnh chuyển hướng xem trước Google Drive hay xuất byte tệp nào. |
| `BR-G08-09` | `FN-G08-03` | Tuyệt đối không dùng phép so sánh chuỗi con (`LIKE`) hoặc chỉ so tên tệp để suy diễn quyền truy cập; bắt buộc chuẩn hóa định danh và so khớp tuyệt đối, đồng thời chặn mọi liên kết mềm trỏ ra ngoài thư mục lưu trữ gốc. |
| `BR-G08-10` | `FN-G08-04` | Tỷ lệ tương đồng mã nguồn từ 30 phần trăm trở lên bị phân loại thất bại kiểm định liêm chính (ngưỡng kế thừa theo quy chế). |
| `BR-G08-11` | `FN-G08-04` | Mọi kết quả phân tích tự động chỉ được đóng vai trò bằng chứng tham khảo để giảng viên hoặc hội đồng xem xét; phần mềm kiểm tra tự động không được tự ý hủy bỏ hay từ chối hồ sơ học vụ bỏ qua quyết định của người có thẩm quyền. |
| `BR-G08-12` | `FN-G08-04` | Lỗi kỹ thuật trong bộ quét hoặc dịch vụ chứng thực phải dẫn đến thất bại giao dịch, tuyệt đối không sinh kết quả sạch giả tạo. |

### Nhóm 09: Hỗ trợ hướng dẫn sinh viên (8 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G09-01` | `FN-G09-01` | Mọi yêu cầu liên hệ và ca hỗ trợ mặc định áp dụng thời hạn cam kết xử lý là 3 ngày làm việc, tự động bỏ qua thứ Bảy và Chủ nhật khi tính mốc quá hạn. |
| `BR-G09-02` | `FN-G09-01` | Đánh giá chất lượng hướng dẫn bắt buộc chấm đủ 5 tiêu chí thang điểm nguyên 1–5; điểm trung bình là trung bình cộng làm tròn 2 chữ số thập phân. |
| `BR-G09-03` | `FN-G09-01` | Ca hỗ trợ chỉ được phép bỏ qua bước liên hệ trước đó khi có lý do vượt cấp hợp lệ thuộc danh mục quy định. |
| `BR-G09-04` | `FN-G09-01` | Đánh giá và ca hỗ trợ lưu kèm tùy chọn ẩn danh danh tính người gửi; tên và mã sinh viên bị che giấu trên lớp trình bày đối với người xem không có thẩm quyền giải quyết nếu cờ ẩn danh đang bật. |
| `BR-G09-05` | `FN-G09-02` | Thông tin sinh viên trên ca hỗ trợ leo thang có bật cờ bảo mật danh tính phải được ẩn tên và mã số sinh viên khi hiển thị cho giảng viên để hạn chế định kiến trong quá trình giải trình. |
| `BR-G09-06` | `FN-G09-02` | Chỉ giảng viên hướng dẫn sở hữu đăng ký hoặc giảng viên bị phản ánh trong ca hỗ trợ đang ở trạng thái hợp lệ mới được phép phản hồi hoặc nộp bản giải trình. |
| `BR-G09-07` | `FN-G09-03` | Cán bộ được phân công xử lý ca hỗ trợ tuyệt đối không được trùng với giảng viên hướng dẫn đang bị phản ánh trong ca đó nhằm bảo đảm nguyên tắc không xung đột lợi ích (COI). |
| `BR-G09-08` | `FN-G09-03` | Mọi quyết định giải quyết ca hỗ trợ bắt buộc phải có nội dung tóm tắt quyết định chính thức và phân loại hành động xử lý. |

### Nhóm 10: Quản lý hội đồng và lịch bảo vệ (14 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G10-01` | `FN-G10-01` | Điều kiện tiên quyết bất biến để sinh viên đủ điều kiện bảo vệ là đồng thời đáp ứng 3 yếu tố: bài nộp cuối kỳ đã được phê duyệt, bản mềm đã xác nhận và số lượng bản cứng lớn hơn hoặc bằng 2. |
| `BR-G10-02` | `FN-G10-01` | Giao dịch cập nhật điều kiện hành chính phải sử dụng khóa ghi trên bản ghi đăng ký để tránh xung đột dữ liệu khi nhiều cán bộ cùng thao tác. |
| `BR-G10-03` | `FN-G10-02` | Mỗi hội đồng bảo vệ hợp lệ bắt buộc phải có ít nhất 3 thành viên giữ 3 vai trò khác nhau là Chủ tịch, Thư ký và Phản biện; không một giảng viên nào được kiêm nhiệm hai vai trò trong cùng một phiên. |
| `BR-G10-04` | `FN-G10-02` | Giảng viên hướng dẫn không được đảm nhiệm vai trò Phản biện (hoặc chấm phản biện độc lập) cho sinh viên do mình hướng dẫn. |
| `BR-G10-05` | `FN-G10-02` | Chỉ các phiên bảo vệ gắn với hội đồng đã được Trưởng khoa phê duyệt mới được hiển thị trên cổng làm việc của Giảng viên. |
| `BR-G10-06` | `FN-G10-03` | Một ca bảo vệ tự động theo buổi chứa tối đa 4 sinh viên trong cùng phòng với thời lượng mỗi sinh viên là 45 phút. |
| `BR-G10-07` | `FN-G10-03` | Trong mỗi lô 4 sinh viên, 3 thành viên hội đồng (Chủ tịch, Thư ký, Phản biện) không được là giảng viên hướng dẫn của bất kỳ sinh viên nào trong lô đó và không được bận ở hội đồng khác trong cùng ngày và buổi (Sáng hoặc Chiều). |
| `BR-G10-08` | `FN-G10-03` | Mọi lịch bảo vệ mới lập ra phải mang trạng thái phê duyệt ban đầu là chờ duyệt (`pending`), chưa có hiệu lực công bố chính thức cho tới khi Trưởng khoa thông qua. |
| `BR-G10-09` | `FN-G10-03` | Tiến trình chạy lập lịch tự động bắt buộc tuần tự hóa thông qua khóa tư vấn cấp cơ sở dữ liệu. |
| `BR-G10-10` | `FN-G10-04` | Chỉ vai trò Trưởng khoa (và quyền điều hành tương ứng theo quy định cài đặt) mới được phép phát hành mã phê duyệt và chuyển trạng thái lịch từ chờ duyệt sang đã duyệt. |
| `BR-G10-11` | `FN-G10-04` | Mã phê duyệt lịch bảo vệ là mã token mờ định danh giao dịch phê duyệt tại thời điểm xác nhận, không thay thế chứng chỉ chữ ký số hay dấu thời gian TSA của phân hệ Tin cậy. |
| `BR-G10-12` | `FN-G10-04` | Thất bại ở bước gửi thông báo hậu phê duyệt không được phép làm hoàn tác trạng thái lịch đã phê duyệt. |
| `BR-G10-13` | `FN-G10-05` | Lịch bảo vệ chỉ được công bố chính thức cho sinh viên khi trạng thái phê duyệt của Trưởng khoa là đã duyệt (`INV-DEF-05`). (Quy tắc này đang bị vi phạm ở trang sinh viên). |
| `BR-G10-14` | `FN-G10-05` | Tải tệp nghị quyết bảo vệ phải tuân thủ kiểm tra phân quyền nghiêm ngặt (fail-closed) và đối chiếu khớp chính xác định danh tệp gắn trên hồ sơ. |

### Nhóm 11: Quản lý đánh giá và kết quả (11 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G11-01` | `FN-G11-01` | (Quy chế QĐ 339 — tồn tại ở lớp chính sách Điều 9) Điểm tổng hợp được tính theo công thức làm tròn một chữ số thập phân gồm 30% TP1, 10% TP2 và 60% điểm đánh giá chuyên môn, sau đó nhân với hệ số giảm trừ kỷ luật nếu có vi phạm. |
| `BR-G11-02` | `FN-G11-01` | (Mô hình di sản — đang ngưng sử dụng qua cổng chuẩn) Nhánh thực tập tính 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4; nhánh không thực tập tính 10% TP2 + 10% TP3 + 80% TP4; đồng thời kích hoạt cờ chênh lệch điểm khi độ lệch giữa hai người chấm vượt quá 2,0 điểm. |
| `BR-G11-03` | `FN-G11-01` | (Trạng thái thực thi hiện tại của quy trình hợp nhất trung lập) Mọi thao tác ngoài lưu nháp và tái liên kết nháp đều phải bị chặn cho tới khi chính sách thẩm quyền hợp nhất được cấu hình giải phóng khỏi trạng thái chờ (`POLICY_PENDING`). |
| `BR-G11-04` | `FN-G11-02` | Phiếu đánh giá doanh nghiệp gồm 13 tiêu chí bắt buộc; điểm tổng là trung bình cộng 13 tiêu chí làm tròn 2 chữ số thập phân. |
| `BR-G11-05` | `FN-G11-02` | Đánh giá của doanh nghiệp chỉ là chứng từ đầu vào ngoại vi và tuyệt đối không được phép tự động chuyển trạng thái hoàn tất học vụ cho sinh viên nếu thiếu giao dịch hoàn tất chính quy từ Nhà trường. |
| `BR-G11-06` | `FN-G11-03` | Điểm chỉ được coi là chính thức để làm căn cứ cấp chứng nhận, khiếu nại phúc khảo và xét hoàn tất hồ sơ khi trạng thái chấm điểm chuyển sang đã chốt (`finalized`). |
| `BR-G11-07` | `FN-G11-03` | Giao dịch chốt điểm và xử lý kỷ luật (trong các cài đặt lõi) phải thực thi dưới khóa hàng độc quyền ở cấp cơ sở dữ liệu để chống tranh chấp đồng thời. |
| `BR-G11-08` | `FN-G11-04` | Bảng điểm chỉ có thể yêu cầu mở khóa khi đang ở trạng thái đã chốt; khi mở khóa thành công (theo thiết kế lõi), trạng thái chuyển về mở khóa và không cho phép chỉnh sửa khi chưa có phê duyệt hợp lệ của cấp có thẩm quyền. |
| `BR-G11-09` | `FN-G11-05` | Sinh viên chỉ được gửi tối đa một đơn phúc khảo đang chờ xử lý cho một hồ sơ đăng ký và chỉ khi điểm đã được chốt sổ. |
| `BR-G11-10` | `FN-G11-05` | Nếu chấp thuận phúc khảo (trong phần logic đang bị tạm khóa của ca sử dụng), bảng điểm phải tự động mở khóa để cho phép chấm lại/cập nhật điểm theo quy chế. |
| `BR-G11-11` | `FN-G11-05` | Mã QR trên trang kết quả học tập chỉ hiển thị bằng cơ chế sinh ảnh nội bộ ngoại tuyến khi chứng chỉ số đang ở trạng thái hoạt động hợp lệ. |

### Nhóm 12: Quản lý sau bảo vệ (9 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G12-01` | `FN-G12-01` | Sinh viên chỉ được nộp bản chỉnh sửa sau bảo vệ khi điểm tổng kết đã ở trạng thái chốt sổ (`finalized`) và thuộc đúng chủ sở hữu hồ sơ. |
| `BR-G12-02` | `FN-G12-01` | Theo bất biến hoàn tất, khi bản chỉnh sửa sau bảo vệ được thẩm định đạt (`verified`), hệ thống bắt buộc phải kích hoạt quy trình xét hoàn tất đề tài trong cùng giao dịch. |
| `BR-G12-03` | `FN-G12-01` | Theo quy tắc miền thực thể, chỉ hồ sơ đang ở trạng thái đã nộp (`submitted`) và có đường dẫn tệp khác rỗng mới hợp lệ chuyển sang đã xác minh (`verified`). (Quy tắc này bị lách khi đi qua thao tác chuyển trạng thái trên cổng quản trị). |
| `BR-G12-04` | `FN-G12-02` | Chỉ sinh viên sở hữu trực tiếp hồ sơ đăng ký truyền thống hoặc hồ sơ thực tập doanh nghiệp mới được phép nộp hoặc cập nhật minh chứng TP3 cho hồ sơ đó. |
| `BR-G12-05` | `FN-G12-02` | Mọi lần nộp mới minh chứng TP3 đều đặt trạng thái xét duyệt về chờ duyệt (`pending`) để chờ cán bộ có thẩm quyền kiểm tra. |
| `BR-G12-06` | `FN-G12-03` | Một đề tài chỉ được chuyển sang trạng thái hoàn tất khi thỏa đồng thời: điểm đã chốt, không còn đơn phúc khảo chờ xử lý, không bị hủy bảo vệ và bản sửa hậu bảo vệ đạt hoặc không yêu cầu (`INV-EVA-05`). |
| `BR-G12-07` | `FN-G12-03` | Đối với thực tập doanh nghiệp, việc xác nhận hoàn tất bắt buộc phải khóa và hoàn tất đồng bộ cả hai bảng đăng ký và thực tập trong cùng một giao dịch học vụ; đánh giá của doanh nghiệp đơn lẻ không bao giờ đủ quyền tự hoàn tất hồ sơ. |
| `BR-G12-08` | `FN-G12-03` | Mọi thao tác phát hành chứng chỉ số và dấu thời gian thuộc phân hệ Tin cậy chỉ được phép chạy sau khi giao dịch học vụ đã commit và phải tuân thủ nguyên tắc an toàn lỗi (fail-open), không bao giờ làm hoàn tác sự kiện học vụ đã chốt. |
| `BR-G12-09` | `FN-G12-03` | Giấy chứng nhận hoàn thành chỉ hiển thị cho hồ sơ đã hoàn tất và đã chốt điểm; mã QR xác thực chỉ được sinh khi chứng chỉ đạt trạng thái hoạt động (`ACTIVE`) với mã xác thực 64 ký tự hex hợp lệ và phải sinh hoàn toàn ngoại tuyến trên máy chủ nội bộ. |

### Nhóm 13: Hồ sơ học thuật điện tử (E-Profile) (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G13-01` | `FN-G13-01` | Tách biệt thẩm quyền đọc – chỉ sinh viên (chính chủ), giảng viên (được phân công hướng dẫn/giám sát) và quản lý học vụ mới có quyền đọc; giảng viên không được xem điểm GPA và số tín chỉ tích lũy của sinh viên. |
| `BR-G13-02` | `FN-G13-01` | Quy tắc phát hành điểm chính thức – kết quả đánh giá cuối cùng của khóa luận và điểm đánh giá thực tập doanh nghiệp chỉ được đưa vào bản chiếu khi trạng thái chấm điểm đạt mức đã chốt chính thức (`finalized`); trường hợp đang chờ chấm hoặc bị gắn cờ sẽ trả về trạng thái chưa phát hành. |
| `BR-G13-03` | `FN-G13-01` | Phân định nguồn gốc chứng cứ – thành phần đồ án môn học được đánh dấu cố định là chưa triển khai theo thiết kế (`NOT_IMPLEMENTED_BY_DESIGN`); thành phần kỹ năng và năng lực được gắn nhãn không mang tính thẩm quyền (`NOT_AUTHORITATIVE`); thành phần kết quả cuối cùng mang nhãn nguồn nghiệp vụ chính thức (`EXISTING_OPERATIONAL_SOURCES`). |
| `BR-G13-04` | `FN-G13-01` | Tính bất biến chỉ đọc – mô hình đọc luôn mang nhãn chỉ đọc (`read_only`) và không thực hiện bất kỳ thao tác ghi hoặc cập nhật trạng thái nào lên dữ liệu học vụ gốc. |
| `BR-G13-05` | `FN-G13-02` | Chống rò rỉ chứng thực giả trên giao diện – giao diện chỉ được hiển thị nhãn xác nhận neo chuỗi khối hợp lệ khi toàn bộ bộ tiêu chí đối soát đồng thời đúng (trạng thái chuỗi đã xác minh, mã mạng trùng khớp mạng thử nghiệm Sepolia, mã trạng thái biên nhận bằng 1, gốc Merkle khớp và định dạng mã băm giao dịch hợp lệ). |
| `BR-G13-06` | `FN-G13-02` | An toàn hiển thị đầu ra – mọi trường văn bản do người dùng hoặc hệ thống cung cấp đều phải đi qua hàm thoát ký tự đặc biệt HTML trước khi dựng giao diện. |
| `BR-G13-07` | `FN-G13-03` | Điều kiện tiên quyết để đủ tư cách cấp chứng nhận – đăng ký phải thuộc loại khóa luận hoặc thực tập, trạng thái hoàn thành (`completed`), trạng thái chốt điểm chính thức (`finalized`), điểm tổng kết >= 5.0, bài nộp cuối đã duyệt (`approved`), trạng thái hậu bảo vệ không yêu cầu hoặc đã xác minh (`not_required` hoặc `verified`), không có khiếu nại điểm đang chờ duyệt (`pending`), và nếu có bản ghi thực tập doanh nghiệp thì phải hoàn thành và đã được khóa. |
| `BR-G13-08` | `FN-G13-03` | Máy trạng thái vòng đời chứng nhận – chuyển đổi tuần tự theo năm nấc một chiều: `NOT_ELIGIBLE` → `BUILDING` → `GRADUATION_CONFIRMED` → `ISSUED` → `ACTIVE`. |
| `BR-G13-09` | `FN-G13-03` | Nguyên tắc trung thực khi xác thực công khai – không được đồng nhất việc kiểm tra toán học Merkle đúng cục bộ với việc bằng chứng đã được neo chuỗi khối; cổng công khai của E-Profile công bố rõ tình trạng chưa hỗ trợ chứng thư công khai trực tiếp (`Chứng thư công khai: NOT_AVAILABLE`) để tránh hiểu nhầm thành danh bạ tra cứu thông tin cá nhân sinh viên. |
| `BR-G13-10` | `FN-G13-04` | Nguyên tắc bất biến tách biệt hồ sơ (`INV-CORE-01` & `INV-CORE-03`) – Hồ sơ cá nhân là không gian do người học tự quản trị, còn Hồ sơ học thuật điện tử là hồ sơ chính thức chỉ đọc của nhà trường; hai trang không được đồng nhất hay sao chép nội dung của nhau. **Trạng thái thực tế trên mã nguồn**: ĐÃ TUÂN THỦ trên trang hồ sơ cá nhân sinh viên sau đợt khắc phục P0. |
| `BR-G13-11` | `FN-G13-04` | Nguyên tắc quyền riêng tư Opt-in mặc định đóng – sinh viên chỉ xuất hiện trong kết quả gợi ý ứng viên cho giảng viên hoặc cổng tìm kiếm nhân tài của doanh nghiệp khi có bản ghi cấu hình opt-in tương ứng mang giá trị bật (`'1'`). |
| `BR-G13-12` | `FN-G13-04` | Ranh giới kỹ năng tự khai báo – kỹ năng do sinh viên nhập hoặc tự gán thuộc loại tự khai báo (`SELF_DECLARED`) và không được nâng cấp thành chứng nhận năng lực chính thức của nhà trường. |

### Nhóm 14: Trí tuệ nhân tạo – Academic Intelligence (13 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G14-01` | `FN-G14-01` | Quy tắc khử PII bắt buộc – không một trường định danh cá nhân (mã sinh viên, họ tên, email, điện thoại, điểm GPA, tên lớp) nào được xuất hiện trong tải trọng gửi sang API AI bên ngoài. |
| `BR-G14-02` | `FN-G14-01` | Quy tắc cổng chính sách mục đích – chỉ `student_topic_query` và `topic_embedding` được phép xử lý; mọi tác vụ phân tích sinh văn bản (`topic_analysis`, `outline_analysis`, `generative_chat`) bị cấm hoàn toàn; các tác vụ lập chỉ mục hàng loạt và nhúng hồ sơ bị giữ trạng thái chờ phê duyệt. |
| `BR-G14-03` | `FN-G14-01` | Quy tắc tách bạch không gian vector và cấm giả lập âm thầm – vector sản phẩm (768 chiều) và vector thử nghiệm cục bộ (384 chiều) không được phép ghi chung một tập hợp Qdrant; khi thiếu dịch vụ thật, hệ thống trả về trạng thái không khả dụng thay vì tạo vector giả lập. |
| `BR-G14-04` | `FN-G14-02` | Bất biến thứ tự phân quyền trước truy hồi – phạm vi ứng viên hợp lệ phải được lọc và đóng dấu mã băm SHA-256 trước khi bất kỳ phép tính điểm xếp hạng từ vựng hay ngữ nghĩa nào diễn ra. |
| `BR-G14-05` | `FN-G14-02` | Ngưỡng bảo vệ ngân sách suy luận – tổng thời gian suy luận ngữ nghĩa cho một yêu cầu không được vượt quá 5.000 ms và số lần gọi mô hình cho ứng viên không vượt quá 20 lượt. |
| `BR-G14-06` | `FN-G14-02` | Công thức xếp hạng lai thiết kế – điểm lai kết hợp cân bằng 50% điểm từ vựng chuẩn hóa và 50% điểm ngữ nghĩa chuẩn hóa (`DESIGN_HEURISTIC`), kèm công bố minh bạch phương thức thực thi cuối cùng. |
| `BR-G14-07` | `FN-G14-03` | Tính tư vấn không thẩm quyền – mọi điểm phù hợp và lý do gợi ý đều mang nhãn `AI_SUGGESTED`, không tự động đăng ký đề tài và không thay đổi điều kiện học vụ cứng của nhà trường. |
| `BR-G14-08` | `FN-G14-03` | Ưu tiên ràng buộc học vụ cứng trên điểm AI – đề tài dù có điểm ngữ nghĩa cao nhất vẫn bị gắn nhãn chặn khả năng đăng ký (`INELIGIBLE`, `SLOTS_FULL`, `ALREADY_REGISTERED`) nếu vi phạm quy chế khóa luận. |
| `BR-G14-09` | `FN-G14-03` | Bảo vệ ngưỡng tốc độ API – giới hạn 10 lượt gọi gợi ý AI trong mỗi cửa sổ 60 giây. |
| `BR-G14-10` | `FN-G14-04` | Cấm chẩn đoán tâm lý và phán xét nhân cách – mọi thông điệp đầu ra tuyệt đối không được chứa 14 từ/cụm từ nhạy cảm về tâm lý học lâm sàng hoặc tính cách cá nhân (tiếng Anh và tiếng Việt). |
| `BR-G14-11` | `FN-G14-04` | Truy nguyên bằng chứng quan sát được – mỗi mức cảnh báo sức khỏe tiến độ phải dẫn chứng từ sự kiện cụ thể (số tuần thiếu, số ngày trễ, trạng thái cột mốc) chứ không đưa kết luận điểm rủi ro mờ đục. |
| `BR-G14-12` | `FN-G14-05` | Chặn phản hồi ngoài phạm vi công bố – sinh viên chỉ có thể gửi phản hồi cho các đề tài hợp lệ và được phép hiển thị công khai trong sản phẩm AI. |
| `BR-G14-13` | `FN-G14-05` | Không làm sập luồng chính khi lỗi telemetry – ghi nhận số liệu giám sát luôn dùng cơ chế chịu lỗi an toàn, không được làm lỗi tác vụ tìm kiếm hoặc gợi ý. |

### Nhóm 15: Hệ hỗ trợ ra quyết định – DDSS (17 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G15-01` | `FN-G15-01` | Cô lập giao dịch chỉ đọc – mọi ảnh chụp dữ liệu phục vụ DDSS bắt buộc lấy trong giao dịch `REPEATABLE READ, READ ONLY`, không được phép chỉnh sửa bất kỳ bản ghi nghiệp vụ nào. |
| `BR-G15-02` | `FN-G15-01` | An toàn sổ đăng bộ cấu hình – sổ đăng bộ ngữ cảnh phải nằm ngoài thư mục gốc web, không vượt 1 MB, bị khóa quyền hệ thống an toàn và phải xác thực chữ ký trong môi trường sản xuất; cấm tuyệt đối dữ liệu giả lập. |
| `BR-G15-03` | `FN-G15-01` | Giới hạn quy mô ảnh chụp – số lượng bản ghi nạp vào một ảnh chụp không đạt hoặc vượt ngưỡng 5.000 dòng để bảo vệ tài nguyên máy chủ. |
| `BR-G15-04` | `FN-G15-02` | Cổng hoàn tất bảo vệ kép – hồ sơ chỉ được tính hoàn tất ở cổng 6 khi đồng thời đạt trạng thái hoàn thành và trạng thái điểm đã chốt chính thức (`finalized`). |
| `BR-G15-05` | `FN-G15-02` | Giới hạn phạm vi SLA giai đoạn đề cương – cảnh báo trễ hạn chi tiết của bộ máy DDSS hiện chỉ áp dụng đối với nhánh khóa luận ở trạm giai đoạn 1 (`phase_order = 1`); cổng thực tập tách biệt rõ là chỉ tính cho tuyến thực tập. |
| `BR-G15-06` | `FN-G15-02` | Ràng buộc chính sách cảnh báo sớm – ngưỡng cảnh báo sớm chỉ mang tính vận hành đầy đủ khi có chính sách nội bộ tính theo ngày lịch kèm tham chiếu phê duyệt hợp lệ. |
| `BR-G15-07` | `FN-G15-03` | Thứ tự ưu tiên định mức cứng – đặc cách cá nhân có ủy quyền luôn ưu tiên hơn định mức theo học hàm/ngạch, và định mức học hàm ưu tiên hơn định mức kế thừa cũ. |
| `BR-G15-08` | `FN-G15-03` | Điều kiện gán nhãn tư vấn vận hành – tuyệt đối không gán nhãn `OPERATIONAL_ADVISORY` nếu chính sách chưa đạt `INSTITUTIONALLY_APPROVED`, chưa ký xác minh nguồn `SIGNED_SOURCE_VERIFIED`, hoặc thiếu tham chiếu phê duyệt trọng số và phạm vi hội đồng khoa học. |
| `BR-G15-09` | `FN-G15-04` | Loại trừ giảng viên hướng dẫn – người hướng dẫn đề tài không được giữ bất kỳ vai trò nào (Chủ tịch, Thư ký, Phản biện) trong hội đồng đánh giá sinh viên do mình hướng dẫn. |
| `BR-G15-10` | `FN-G15-04` | Tiêu chuẩn thư ký hội đồng – vị trí Thư ký bắt buộc phải là giảng viên thuộc biên chế/thành viên khoa. |
| `BR-G15-11` | `FN-G15-04` | Kiểm soát xung đột lợi ích (COI) và giới hạn lô – không xếp hai người có quan hệ xung đột vào chấm cùng hồ sơ; mỗi lượt chạy giới hạn 1..50 hồ sơ cùng loại hình và tối đa 10.000 bước duyệt. |
| `BR-G15-12` | `FN-G15-04` | Bất biến không tự ghi hội đồng – kết quả phân công chỉ là gợi ý hỗ trợ quyết định, không tự động lưu vào bảng hội đồng chính thức. |
| `BR-G15-13` | `FN-G15-05` | Trung thực nguồn gốc kỹ năng – phân tích khoảng trống kỹ năng bắt buộc gắn nhãn bán phần (`PARTIAL`), nêu rõ nguồn là kỹ năng tự khai báo (`SELF_DECLARED_ONLY`) và ghi nhận không có bằng chứng kỹ năng đã xác thực (`NOT_AVAILABLE`). |
| `BR-G15-14` | `FN-G15-05` | Chuẩn hóa từ vựng có rà soát – chỉ ghép nhóm các kỹ năng dựa trên bảng ánh xạ đồng nghĩa đã được rà soát tường minh, không suy diễn ghép tự động thiếu kiểm soát. |
| `BR-G15-15` | `FN-G15-06` | Bất biến phi xâm lấn của mô phỏng – mọi phép chạy What-If chỉ tính toán trên cấu trúc tạm trong bộ nhớ, trả cờ `official_data_modified = false` và không bao giờ phát lệnh ghi SQL. |
| `BR-G15-16` | `FN-G15-06` | Ranh giới xuất dữ liệu DDSS – dữ liệu xuất của DDSS tuyệt đối không được nhận vơ là chứng chỉ đã xác thực hay đã neo chuỗi khối (`blockchain = NOT_ASSERTED`). |
| `BR-G15-17` | `FN-G15-06` | Quy tắc hiển thị trung thực trên giao diện – giao diện không được tự bịa ra con số tổng hợp hoặc gắn nhãn xác thực chuỗi khối giả nếu API không cung cấp bằng chứng xác thực tương ứng. **Trạng thái thực tế trên mã nguồn**: VI PHẠM NGHIÊM TRỌNG trên tệp JavaScript giao diện DDSS hiện tại khi vẫn chứa các con số và huy hiệu `On-Chain Verified` viết cứng. |

### Nhóm 16: Xác thực học thuật và Blockchain (18 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G16-01` | `FN-G16-01` | Tuân thủ RFC 8785 JCS tuyệt đối – mọi chữ ký số và mã băm sự kiện học thuật phải tính trên chuỗi chuẩn hóa sắp xếp khóa theo thứ tự UTF-16BE, không phụ thuộc khoảng trắng hay thứ tự thuộc tính đầu vào. |
| `BR-G16-02` | `FN-G16-01` | Bất biến đóng an toàn của khóa Ed25519 – tuyệt đối không chấp nhận khóa trống hoặc tự suy diễn khóa mặc định đối với chứng chỉ học thuật số chính thức. |
| `BR-G16-03` | `FN-G16-02` | Chống thực thi lệnh shell tùy ý – mọi thao tác gọi OpenSSL cho TSQ/TSR phải dùng đường dẫn tiến trình trực tiếp truyền tham số mảng, tuyệt đối không ghép chuỗi lệnh shell. |
| `BR-G16-04` | `FN-G16-02` | Tuần tự hóa đồng thời – mỗi cặp hồ sơ đăng ký và mã băm chỉ được phép xin cấp dấu thời gian tuần tự dưới sự bảo vệ của khóa cố vấn cơ sở dữ liệu để tránh phát sinh bản ghi trùng lặp hoặc race condition. |
| `BR-G16-05` | `FN-G16-02` | Bắt buộc xác minh HTTPS và chuỗi chứng thư – không chấp nhận kết nối TSA không mã hóa hoặc bỏ qua xác minh chứng thư của cơ quan cấp dấu thời gian. |
| `BR-G16-06` | `FN-G16-03` | Ràng buộc bất biến tầng cơ sở dữ liệu – không bản ghi chứng chỉ nào được phép ở trạng thái `ISSUED` nếu thiếu ảnh chụp, mã băm ảnh chụp, chữ ký số, mã xác minh công khai, người/thời gian xác nhận và phát hành; không bản ghi nào được ở trạng thái `ACTIVE` nếu thiếu người và thời điểm kích hoạt. |
| `BR-G16-07` | `FN-G16-03` | Khóa giao dịch chống tranh chấp – mọi bước chuyển đổi vòng đời chứng chỉ phải thực hiện dưới khóa bi quan mức dòng trong giao dịch và ghi nhật ký kiểm toán đầy đủ. |
| `BR-G16-08` | `FN-G16-03` | Quy tắc tách biệt luồng web và thực thi neo chuỗi khối – thao tác ký giao dịch và phát sóng lên chuỗi khối không được thực hiện đồng bộ từ HTTP request của người dùng. **Trạng thái thực tế trên mã nguồn**: VI PHẠM tại trang quản trị chứng chỉ số do vẫn gọi thực thi lệnh shell đồng bộ trong xử lý POST. |
| `BR-G16-09` | `FN-G16-04` | Nguyên tắc Zero-PII trên chuỗi khối – tuyệt đối không ghi tên, mã sinh viên, điểm số hay dữ liệu đọc được về con người lên chuỗi khối; ngay cả định danh tham chiếu lá cũng phải qua băm HMAC ẩn danh. |
| `BR-G16-10` | `FN-G16-04` | Đồng nhất thuật toán Merkle giữa PHP và Solidity – không thêm byte tiền tố miền khi băm nút trong/lá và nhân bản nút lẻ ở cuối tầng để kết quả băm tại hợp đồng thông minh khớp tuyệt đối. |
| `BR-G16-11` | `FN-G16-04` | Quy mô lô kiểm soát và điều kiện xác minh đa yếu tố – giới hạn 1..5 sự kiện mỗi lô và chỉ công nhận neo Sepolia thành công khi khớp đồng thời 5 tiêu chí (mã mạng 11155111, trạng thái biên nhận = 1, khớp gốc Merkle, khớp mã lô và xác minh sự kiện phát ra từ hợp đồng). |
| `BR-G16-12` | `FN-G16-05` | Chỉ công bố trạng thái `ACTIVE` – cổng xác thực công khai không bao giờ hiển thị các chứng chỉ đang ở trạng thái nội bộ (`NOT_ELIGIBLE`, `BUILDING`, `GRADUATION_CONFIRMED`, `ISSUED`). |
| `BR-G16-13` | `FN-G16-05` | Tối thiểu hóa dữ liệu và bảo vệ tiêu đề tham chiếu – không hiển thị mã định danh nội bộ của cơ sở dữ liệu hay dữ liệu cá nhân thừa trên cổng công khai; bắt buộc gắn `Referrer-Policy: no-referrer`. |
| `BR-G16-14` | `FN-G16-05` | Kiểm chứng không cần tin tưởng mù quáng – người xem phải tải được gói bằng chứng di động chuẩn Portable Proof V1 và tự kiểm chứng toán học băm SHA-256/Merkle trực tiếp tại trình duyệt thông qua WebCrypto API. |
| `BR-G16-15` | `FN-G16-05` | Sinh mã QR hoàn toàn ngoại tuyến – không gửi token xác thực nội bộ sang API sinh QR của bên thứ ba. |
| `BR-G16-16` | `FN-G16-06` | Nguyên tắc phi DRM (Non-DRM Boundary) – hệ thống chỉ ghi nhận dấu vân tay Proof of Existence phục vụ kiểm chứng toàn vẹn và đối soát tranh chấp, không áp đặt khóa mã hóa file hay biện pháp kiểm soát quyền kỹ thuật số thương mại. |
| `BR-G16-17` | `FN-G16-06` | Kiểm soát quyền sở hữu xem chứng nhận – sinh viên chỉ xem được trang chứng nhận bản quyền của bài nộp gắn với hồ sơ đăng ký của chính mình. |
| `BR-G16-18` | `FN-G16-06` | Trung thực trạng thái không hỗ trợ QR công khai – giao diện chứng nhận không được sinh mã QR giả hướng tới trang lỗi mà phải nêu rõ trạng thái chưa hỗ trợ. |

### Nhóm 17: Thông báo và nhắc nhở (11 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G17-01` | `FN-G17-01` | Mọi thao tác làm thay đổi trạng thái hoặc xóa thông báo qua API trung tâm bắt buộc sử dụng phương thức POST, kèm mã CSRF hợp lệ và chỉ được tác động lên bản ghi có mã người dùng trùng khớp với người dùng đang đăng nhập (chống lỗi IDOR — Insecure Direct Object Reference / Tham chiếu đối tượng trực tiếp không an toàn). |
| `BR-G17-02` | `FN-G17-01` | Danh sách trả về qua API trung tâm giới hạn tối đa 25 thông báo mới nhất mỗi lần đồng bộ; phía máy khách tự động gộp nhóm các thông báo trùng bộ ba thuộc tính tiêu đề, loại và đường dẫn đích. |
| `BR-G17-03` | `FN-G17-01` | Bộ thăm dò thời gian thực chỉ chạy khi trạng thái hiển thị của tài liệu trình duyệt đang ở chế độ hiện hành với chu kỳ 25 giây, và tự đồng bộ lại khi người dùng quay lại tab nếu lần đồng bộ gần nhất cách hiện tại trên 20 giây. |
| `BR-G17-04` | `FN-G17-01` | Các thông báo thủ công do Quản trị viên phát hành chỉ gửi tới các tài khoản chưa bị xóa mềm (`deleted_at` rỗng). |
| `BR-G17-05` | `FN-G17-02` | Thông báo chung chỉ được phát hành tự động xuống hộp thông báo cá nhân của các tài khoản có vai trò Sinh viên hoặc Giảng viên đang ở trạng thái kích hoạt (`account_status = 'active'`) và chưa bị xóa mềm (`deleted_at IS NULL`); vai trò Doanh nghiệp hiện không nằm trong đối tượng nhận tự động của luồng này. |
| `BR-G17-06` | `FN-G17-02` | Đường dẫn điều hướng gắn kèm trong hộp chuông cá nhân trỏ mặc định về bảng điều khiển chính tương ứng theo vai trò của từng người nhận. |
| `BR-G17-07` | `FN-G17-03` | Mỗi bản ghi trong hàng đợi thư điện tử được phép thử lại tối đa 3 lần (`attempts < 3`) trước khi ngừng thử tự động. |
| `BR-G17-08` | `FN-G17-03` | Kích thước lô mỗi lần quét hàng đợi giới hạn tối đa 50 thư, ưu tiên theo trường độ ưu tiên giảm dần và thứ tự thời gian tạo tăng dần. |
| `BR-G17-09` | `FN-G17-03` | Kết nối SMTP bắt buộc bật xác minh chứng chỉ ngang hàng và tên máy chủ (`verify_peer`, `verify_peer_name`), áp dụng thời gian chờ socket 5 giây và chặn mọi ký tự điều khiển xuống dòng trong địa chỉ nhận và tiêu đề để ngăn tấn công chèn tiêu đề SMTP. |
| `BR-G17-10` | `FN-G17-04` | Tác vụ nhắc hạn đề cương chạy theo chu kỳ tối thiểu 12 giờ (43.200 giây) một lần và chỉ phát cảnh báo khi thời gian đến hạn còn trong khoảng từ 0 đến 3 ngày (`0 <= days_left <= 3`), với khoảng giãn cách tối thiểu 24 giờ giữa hai lần nhắc liên tiếp cho cùng một Sinh viên. |
| `BR-G17-11` | `FN-G17-04` | Nhắc nhở báo cáo tuần áp dụng cho Sinh viên thực tập doanh nghiệp đang diễn ra trong khung tối đa 12 tuần (84 ngày) và Sinh viên khóa luận đã duyệt đề cương trong khung tối đa 15 tuần (105 ngày) nếu chưa có bản ghi báo cáo tuần nào trong 7 ngày gần nhất. |

### Nhóm 18: Thống kê và báo cáo (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G18-01` | `FN-G18-01` | Điểm số và kết quả đánh giá trên bảng điều khiển Sinh viên chỉ được phép truy xuất và hiển thị khi trạng thái chấm điểm đã được chốt chính thức (`finalized`) và hồ sơ ở trạng thái hoàn tất (`completed`), tuyệt đối không tự suy diễn hay tính tạm từ điểm thành phần chưa chốt. |
| `BR-G18-02` | `FN-G18-01` | Mã QR xác nhận danh tính thực tập tại doanh nghiệp phải được sinh cục bộ hoàn toàn ngoại tuyến trên máy chủ cùng tham chiếu xác minh chuẩn hóa, không gửi dữ liệu sinh viên ra dịch vụ sinh QR bên thứ ba. |
| `BR-G18-03` | `FN-G18-01` | Cảnh báo trễ báo cáo tuần tại bảng điều khiển Giảng viên tính theo điều kiện sinh viên đang thực hiện/thực tập chưa có báo cáo mới trong vòng 7 ngày gần nhất. |
| `BR-G18-04` | `FN-G18-01` | Tiện ích tự động gợi ý ứng viên trên bảng điều khiển Doanh nghiệp mang tính hỗ trợ tham khảo (advisory), không thay thế quyết định tiếp nhận chính thức. |
| `BR-G18-05` | `FN-G18-02` | Thống kê thời gian xử lý dịch vụ (SLA) cấp giấy giới thiệu được tính bằng độ chênh lệch theo giờ giữa thời điểm tạo yêu cầu và thời điểm phát hành giấy đối với các giấy đã phát hành. |
| `BR-G18-06` | `FN-G18-02` | Chỉ ba vai trò Thư ký khoa, Quản trị viên và Trưởng khoa được phép truy cập trang phân tích thống kê cấp khoa. |
| `BR-G18-07` | `FN-G18-03` | Điểm cuối cùng trên tệp xuất kết quả chỉ được điền khi hồ sơ thỏa mãn đồng thời trạng thái chấm điểm đã chốt (`finalized`) và giá trị điểm cuối đã có trong cơ sở dữ liệu; tuyệt đối không tự tính trung bình từ điểm thành phần khi chưa chốt. |
| `BR-G18-08` | `FN-G18-03` | Đánh giá mức độ tuân thủ nộp nhật ký thực tập tính theo số ngày kể từ lần nộp gần nhất: từ 8 đến 10 ngày xếp mức cảnh báo (`WARNING`), trên 10 ngày xếp mức nghiêm trọng (`CRITICAL`). |
| `BR-G18-09` | `FN-G18-03` | Mẫu danh sách hội đồng BM 2.1 chưa cho phép xuất chính thức nếu thiếu đủ trường dữ liệu và căn cứ phê duyệt theo quy chế nguồn. |
| `BR-G18-10` | `FN-G18-04` | Bộ kết xuất PDF phải tắt hoàn toàn tùy chọn tải tài nguyên mạng từ xa, sử dụng phông chữ hỗ trợ Unicode tiếng Việt và bật chế độ tối ưu tập con phông để tránh lỗi hiển thị chữ và lỗ hổng SSRF (Server-Side Request Forgery). |
| `BR-G18-11` | `FN-G18-04` | Các tài liệu quy chế chưa có mẫu trường dữ liệu đầy đủ hoặc căn cứ pháp lý xác nhận (danh sách hội đồng BM 2.1, biên bản hội đồng) bắt buộc chặn xuất thay vì tự bịa nội dung. |
| `BR-G18-12` | `FN-G18-04` | Xuất phiếu đánh giá BM 2.2 phải truy xuất dữ liệu đã lưu trong mô-đun Đánh giá học vụ cho vai trò phản biện (Assessor), không sử dụng công thức tự suy diễn bên ngoài. |

### Nhóm 19: Quản trị và vận hành (12 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G19-01` | `FN-G19-01` | Việc thay đổi hạn chót đăng ký (`registration_deadline`) phải đồng bộ sang ngày kết thúc của đợt đăng ký mới nhất; nếu hạn mới nằm ở tương lai, hệ thống cho phép kích hoạt lại quy trình tự động phân công bằng cách đặt lại cờ `auto_assignment_executed = '0'`. |
| `BR-G19-02` | `FN-G19-01` | Xác nhận bàn giao hồ sơ bản mềm/bản cứng ở trung tâm hành chính phải chạy qua cầu nối nghiệp vụ của mô-đun Bảo vệ để đồng thời kích hoạt kiểm tra nâng cấp điều kiện bảo vệ, không được sửa tay trạng thái thiếu kiểm soát. |
| `BR-G19-03` | `FN-G19-02` | Bản ghi nhật ký kiểm toán không được gây lỗi ràng buộc khóa ngoại khi tài khoản bị xóa hoặc khi sự kiện phát sinh từ tác vụ hệ thống (`user_id` được phép và phải chuẩn hóa về `NULL` nếu không tồn tại người dùng hợp lệ). |
| `BR-G19-04` | `FN-G19-02` | Nhật ký kiểm toán chỉ phục vụ tra cứu cho Quản trị kỹ thuật và Quản trị viên (không cho phép sửa hoặc xóa qua giao diện); nội dung thay đổi cũ/mới phải được thoát mã HTML đầy đủ trước khi hiển thị. |
| `BR-G19-05` | `FN-G19-02` | Mọi dòng log vận hành và phản hồi ngoại lệ không được phép làm lộ mật khẩu, mã xác thực, chuỗi kết nối hay thông tin PII thô của sinh viên/giảng viên. |
| `BR-G19-06` | `FN-G19-03` | Kiểm tra bản ghi mồ côi ở tiện ích dòng lệnh hiện tại chỉ đánh giá tính nhất quán tham chiếu của đăng ký chờ duyệt tới sinh viên, giảng viên và đề tài. |
| `BR-G19-07` | `FN-G19-03` | Kết quả rà soát tương đồng đề cương trên bảng điều khiển mang tính tham khảo hỗ trợ quyết định duyệt đề cương, không tự động từ chối hồ sơ. |
| `BR-G19-08` | `FN-G19-04` | Điểm cuối kiểm tra sức sống (`live`) không được phép phụ thuộc vào cơ sở dữ liệu để tránh khởi động lại container dây chuyền khi CSDL bảo trì ngắn. |
| `BR-G19-09` | `FN-G19-04` | Điểm cuối sẵn sàng (`ready`) tuyệt đối không được xuất chi tiết lỗi ngoại lệ, chuỗi kết nối hay đường dẫn vật lý máy chủ trong thân JSON trả ra công khai; chi tiết kỹ thuật chỉ ghi vào log nội bộ gắn kèm mã truy vết. |
| `BR-G19-10` | `FN-G19-05` | Tuyệt đối không truyền mật khẩu cơ sở dữ liệu trực tiếp trên dòng tham số câu lệnh (`-p...`) để tránh lộ mật khẩu trong bảng tiến trình hệ điều hành; bắt buộc truyền qua biến môi trường riêng của tiến trình con. |
| `BR-G19-11` | `FN-G19-05` | Mọi tệp sao lưu phải lưu bên ngoài thư mục phục vụ web công khai và không được chấp nhận bản sao lưu có dung lượng 0 byte. |
| `BR-G19-12` | `FN-G19-05` | Thao tác xóa/làm sạch dữ liệu phục vụ kiểm thử bị cấm chạy trên cơ sở dữ liệu chính `smart_thesis` hoặc trên máy chủ có định danh trùng máy chủ sản xuất. |

### Nhóm 20: Các chức năng bổ sung được phát hiện (9 quy tắc)

| Mã BR | Chức năng phát sinh | Mô tả quy tắc và điều kiện áp dụng từ mã nguồn |
|---|---|---|
| `BR-G20-01` | `FN-G20-01` | Bậc điểm thành tích nghiên cứu khoa học tuân thủ bốn mức cố định theo loại: Loại 1 = 10,0 điểm; Loại 2 = 7,5 điểm; Loại 3 = 5,0 điểm; Loại 4 = 2,5 điểm. |
| `BR-G20-02` | `FN-G20-01` | Không cho phép Sinh viên nộp bổ sung thành tích vào hồ sơ đăng ký đã chốt điểm chính thức (`finalized`); điều kiện này phải được kiểm tra lại bên trong giao dịch khóa hàng để tránh xung đột với thao tác chốt điểm của thư ký/hội đồng. |
| `BR-G20-03` | `FN-G20-01` | Khi tổng hợp điểm thành phần hai (TP2), mô-đun Đánh giá lọc bỏ các bản ghi bị đánh dấu từ chối (`rejected`) và áp dụng mức điểm lớn nhất trong các thành tích hợp lệ. |
| `BR-G20-04` | `FN-G20-02` | Lý do rời đơn vị thực tập phải được phân loại theo một trong ba nhóm chuẩn hóa (`NOT_MATCH_MAJOR`, `TOXIC_ENVIRONMENT`, `PERSONAL`) gắn với đủ ba khóa ngoại sinh viên, doanh nghiệp và hồ sơ thực tập. |
| `BR-G20-05` | `FN-G20-03` | Trang chủ công khai không được hiển thị dữ liệu học vụ nội bộ hoặc thông tin cá nhân người dùng khi chưa đăng nhập, và phải phản ánh đúng định vị AI chỉ mang tính hỗ trợ tham khảo. |
| `BR-G20-06` | `FN-G20-04` | Tìm kiếm toàn cục phải tuân thủ kiểm soát truy cập đa tầng: từ khóa hợp lệ từ 2 đến 256 ký tự UTF-8; vai trò doanh nghiệp không được tìm kiếm đề tài khóa luận chung; danh sách người dùng chỉ hiển thị cho người có quyền quản lý người dùng và chỉ trả về các đối tượng được phép quản lý. |
| `BR-G20-07` | `FN-G20-04` | Phía trình duyệt tuyệt đối không chèn thô chuỗi từ khóa hay tên thực thể bằng phân tích HTML trực tiếp và phải xác minh URL đích cùng nguồn gốc để ngăn XSS phản chiếu/lưu trữ. |
| `BR-G20-08` | `FN-G20-05` | Mọi công cụ gieo dữ liệu, đo hiệu năng nội bộ và mô phỏng phát triển tuyệt đối không được phép truy cập qua giao thức HTTP công khai hoặc chạy làm hỏng dữ liệu trên cơ sở dữ liệu sản xuất. |
| `BR-G20-09` | `FN-G20-05` | Mọi tệp dữ liệu tổng hợp phục vụ kiểm thử vận hành AI phải được đánh dấu nhận diện rõ ràng (tiền tố `SYN-%`) và tách biệt khỏi dữ liệu sinh viên thật. |
