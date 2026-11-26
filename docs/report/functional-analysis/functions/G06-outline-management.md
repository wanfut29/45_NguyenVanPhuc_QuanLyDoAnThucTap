# Nhóm 06: Quản lý Đề cương

Tài liệu này phân tích đặc tả chức năng dựa trên khảo sát trực tiếp mã nguồn hệ thống Smart-Thesis đối với phân hệ quản lý đề cương chi tiết (Nhóm 06), bao gồm các chức năng từ `FN-G06-01` đến `FN-G06-03`.

---

### 8.1. Nộp đề cương chi tiết và cấp biên nhận nguyên tử

**a. Mã chức năng**
`FN-G06-01` (Liên kết: `UC-SUB-01`, `CAP-09`)
- **Chức năng con:** `FN-G06-01.1` (Cấp mã ý định biên nhận có ký xác thực HMAC); `FN-G06-01.2` (Tải lên tệp đề cương và lưu cục bộ kèm khóa phiên làm việc); `FN-G06-01.3` (Ghi nhận biên nhận đề cương và nhật ký kiểm toán)

**b. Mô tả chức năng**
Chức năng cho phép sinh viên đã có hồ sơ đăng ký đề tài tải lên tệp đề cương chi tiết (định dạng tài liệu PDF hoặc tài liệu văn bản Word) thông qua giao diện đăng ký cá nhân của sinh viên, đồng thời bảo đảm giao dịch cấp biên nhận điện tử mang tính nguyên tử (atomic receipt) dựa trên phiếu ý định do máy chủ cấp, cơ chế khóa tuần tự tránh xung đột ghi đồng thời, lưu trữ tệp cục bộ kèm ghi nhật ký kiểm toán đồng bộ.

**c. Mục đích**
Đảm bảo mỗi lần nộp hoặc nộp lại đề cương của sinh viên đều được kiểm soát định danh hợp lệ, tránh mất mát hoặc ghi lệch tệp khi nhiều yêu cầu gửi đồng thời, lưu giữ bằng chứng biên nhận có dấu thời gian và mã băm SHA-256 phục vụ bước thẩm định chuyên môn.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`).
- Tác nhân phụ: Hệ thống lưu trữ cục bộ nội bộ, Bộ quét tính toàn vẹn đề cương nội bộ.

**e. Điều kiện trước**
- Sinh viên đã đăng nhập phiên hợp lệ với vai trò sinh viên.
- Tồn tại hồ sơ đăng ký đề tài của chính sinh viên đó và hồ sơ chưa ở trạng thái đề cương đã được phê duyệt hoặc đang chờ xác nhận chuyển đổi trạng thái bị cấm nộp đè.
- Sinh viên chưa bước vào giai đoạn khóa chỉnh sửa trước bảo vệ (tuy nhiên kiểm tra này hiện chỉ thực hiện ở lớp trang giao diện đăng ký, chưa thực thi tại điểm cuối nhận tệp).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ đăng ký | Số nguyên dương | Có | Tham số biểu mẫu sinh viên | Phải thuộc quyền sở hữu của sinh viên đang đăng nhập | Xác định đề tài được nộp đề cương |
| Tệp đề cương tải lên | Tệp nhị phân | Có | Biểu mẫu tải tệp trình duyệt | Phần mở rộng cho phép gồm PDF, DOC, DOCX; dung lượng không vượt quá 20 MB; kiểm tra kiểu MIME thật | Tài liệu nội dung đề cương chi tiết của sinh viên |
| Phiếu ý định biên nhận (Receipt Intent) | Chuỗi JSON đã ký HMAC | Có | Máy chủ cấp sẵn vào biểu mẫu trang | Khớp định danh người dùng, hồ sơ, thời gian sống và chữ ký bí mật máy chủ | Chống giả mạo hoặc phát lại yêu cầu cấp biên nhận |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc người dùng | Khớp mã thông báo bảo vệ phiên CSRF | Ngăn chặn tấn công giả mạo yêu cầu liên trang |

**g. Quy trình nghiệp vụ**
Khi sinh viên mở màn hình đăng ký của mình, máy chủ khởi tạo sẵn một phiếu ý định biên nhận có chữ ký xác thực gắn với mã sinh viên và mã hồ sơ đăng ký. Sinh viên chọn tệp đề cương và gửi yêu cầu bất đồng bộ qua biểu mẫu tới điểm cuối nạp đề cương. Tại máy chủ, luồng xử lý biên nhận nguyên tử xác thực phiếu ý định, kiểm tra tệp tải lên (định dạng và dung lượng), trích xuất chữ và tính toán mức độ toàn vẹn cục bộ qua bộ quét đề cương, xin khóa đặt tên mức cơ sở dữ liệu kết hợp khóa hàng hồ sơ đăng ký, lưu tệp vào kho lưu trữ cục bộ, cập nhật đường dẫn tệp cùng trạng thái đề cương sang trạng thái chờ xử lý tính toàn vẹn và ghi gói biên nhận chuẩn hóa kèm nhật ký kiểm toán trong cùng giao dịch. Nếu quá trình ghi cơ sở dữ liệu thất bại, hệ thống thực hiện hoàn tác dọn dẹp tệp vừa lưu nhằm tránh tệp mồ côi.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở màn hình thông tin đăng ký cá nhân của sinh viên | Máy chủ cấp phát phiếu ý định biên nhận đã ký và kết xuất biểu mẫu tải đề cương |
| 2 | Sinh viên | Chọn tệp đề cương và nhấn nút nộp đề cương | Trình duyệt gửi yêu cầu bất đồng bộ kèm tệp, phiếu ý định và mã thông báo bảo vệ phiên (nhưng nút bấm cũ có tham chiếu hàm hiển thị chờ không tồn tại) |
| 3 | Hệ thống | Xác thực phiên sinh viên, phương thức HTTP, mã thông báo chống giả mạo và phiếu ý định | Từ chối nếu thiếu quyền, sai chủ sở hữu hoặc phiếu hết hạn |
| 4 | Hệ thống | Kiểm tra kích thước/định dạng tệp, xin khóa tuần tự và khóa hàng hồ sơ đăng ký | Lưu tệp vào kho lưu trữ cục bộ và chạy quét tính toàn vẹn cục bộ |
| 5 | Hệ thống | Ghi cập nhật đường dẫn tệp, gói dữ liệu biên nhận và nhật ký kiểm toán trong một giao dịch | Trả về JSON xác nhận biên nhận nguyên tử thành công kèm trạng thái đề cương |

**i. Luồng thay thế**
- Trường hợp sinh viên nộp lại đề cương mới khi đề cương cũ chưa được phê duyệt (chỉ ở trạng thái chưa duyệt hoặc bị từ chối): hệ thống giữ quy trình khóa hàng và thay thế đường dẫn tệp mới kèm biên nhận phiên bản mới.
- Trường hợp bản đề cương nộp vào trùng hoàn toàn mã băm chuẩn hóa với một đề cương khác đã tồn tại: bước quét tính toàn vẹn gắn cờ thất bại với tỷ lệ trùng lặp 100 phần trăm ngay trong giao dịch biên nhận.

**j. Luồng ngoại lệ**
- Nếu điểm cuối nạp đề cương bị gọi trực tiếp bằng giao thức HTTP khi sinh viên đã bước vào giai đoạn bảo vệ: do điểm cuối và ca sử dụng chưa thực thi khóa giai đoạn bảo vệ ở máy chủ, yêu cầu vẫn lọt qua hàng rào giao diện.
- Nếu sinh viên tải lên tệp định dạng nhị phân kiểu cũ có đuôi mở rộng được danh sách tải lên chấp nhận nhưng bộ trích xuất văn bản chỉ hỗ trợ PDF và DOCX hiện đại: thao tác trích xuất thất bại và toàn bộ giao dịch bị hủy hoàn tác kèm dọn sạch tệp cục bộ.
- Trên giao diện trình duyệt của sinh viên, hàm xử lý sự kiện khi chọn tệp hoặc gọi phụ trợ tham chiếu các hàm JavaScript không được khai báo trong tệp đầu trang của sinh viên gây lỗi kịch bản trình duyệt.

**k. Quy tắc nghiệp vụ**
- `BR-G06-01`: Chỉ sinh viên sở hữu hồ sơ đăng ký mới được quyền nộp đề cương cho hồ sơ đó.
- `BR-G06-02`: Không cho phép nộp lại đề cương mới một khi đề cương hiện tại đã được phê duyệt chính thức.
- `BR-G06-03`: Tệp đề cương phải được lưu bền vững trước khi cam kết giao dịch cơ sở dữ liệu và phải được xóa bù trừ nếu giao dịch gặp sự cố.
- `BR-G06-04`: Mọi biên nhận hợp lệ phải gắn mã băm SHA-256 tệp và dữ liệu kiểm toán đồng bộ.

**l. Dữ liệu đầu ra**
- Đối tượng JSON phản hồi gồm trạng thái thành công, mã biên nhận, dấu thời gian, mã băm nội dung và trạng thái kiểm định tính toàn vẹn.
- Tệp tài liệu lưu trong thư mục lưu trữ cục bộ bảo vệ.
- Gói dữ liệu biên nhận định dạng có phiên bản lưu kèm trong cột báo cáo của hồ sơ đăng ký.

**m. Điều kiện sau**
- Hồ sơ đăng ký được cập nhật đường dẫn đề cương (`local://...`), trạng thái đề cương chuyển sang chờ kiểm định (`pending`), trạng thái tính toàn vẹn đặt là đang chờ (trừ trường hợp phát hiện trùng hệt 100 phần trăm), và một bản ghi nhật ký kiểm toán được tạo tương ứng.

**n. Dữ liệu liên quan**
- Bảng `registrations`: khóa chính `id`, khóa ngoại `student_id`, `topic_id`, `lecturer_id`; cập nhật các cột `outline_file`, `outline_status`, `outline_vector`, `plagiarism_status`, `plagiarism_score`, `plagiarism_report`.
- Bảng `audit_logs`: ghi nhận sự kiện nộp biên nhận đề cương kèm thông tin phiên bản và mã băm.

**o. Mối liên hệ với các chức năng khác**
- Tạo dữ liệu đầu vào trực tiếp cho chức năng quét tính toàn vẹn (`FN-G06-02`) và chức năng thẩm định đề cương (`FN-G06-03`).
- Phát sinh điểm lệch trạng thái dây chuyền với `FN-G06-03` do thiết lập trạng thái đề cương là chờ xử lý thay vì đã nộp và trạng thái tính toàn vẹn chờ duyệt.
- Tệp được lưu trữ và phân quyền tải về qua chức năng lưu trữ và tải tệp an toàn (`FN-G08-03`).

**p. Kỹ thuật triển khai**
Chức năng đã áp dụng tương đối đầy đủ kiến trúc sạch theo mô-đun Nộp bài (`Submission`): lớp trình bày chỉ làm cầu nối nhận tệp và thông số phiên; tầng ứng dụng tách biệt luồng cấp phiếu ý định có chữ ký mật mã dùng bí mật môi trường (`[REDACTED]`), kiểm soát đồng thời bằng khóa đặt tên cơ sở dữ liệu kết hợp giao dịch khóa hàng, lưu trữ qua bộ tiếp hợp lưu trữ cục bộ chống leo thư mục và hoàn tác dọn tệp tự động khi thất bại. Tuy nhiên còn sót lỗi lập trình giao diện phía trình duyệt thiếu định nghĩa hàm phụ trợ dùng chung và thiếu chốt kiểm tra khóa giai đoạn bảo vệ ở tầng máy chủ.

**q. Ý nghĩa thực tiễn**
Giải quyết triệt để rủi ro mất biên nhận hoặc tranh chấp thời điểm nộp đề cương giữa sinh viên và giảng viên nhờ lưu vết biên nhận có mã băm và nhật ký kiểm toán bất biến.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Luồng nộp đề cương nguyên tử tại cổng đăng ký cá nhân của sinh viên đã hoạt động đầy đủ với cơ chế khóa đồng thời, lưu trữ cục bộ an toàn, hoàn tác tệp lỗi và được chứng minh qua ba bộ kiểm thử tích hợp chuyên biệt; tuy nhiên còn bốn hạn chế kỹ thuật: thiếu khóa giai đoạn bảo vệ ở điểm cuối máy chủ; tệp định dạng Word đời cũ vượt qua bộ lọc phần mở rộng nhưng bị từ chối khi trích xuất văn bản; giao diện vẫn tồn tại lời gọi hàm JavaScript chưa định nghĩa gây lỗi trình duyệt; và trạng thái ghi ra sau khi nộp (`pending`) hiện gây kẹt sang bước thẩm định đề cương (`FN-G06-03`).

**s. Bằng chứng mã nguồn**
- Giao diện chính nộp đề cương (khác với bảng ánh xạ tài liệu): `src/student/my-registration.php` (dòng 560–680; dòng 587 gọi `showLoadingOverlay()` không tồn tại; dòng 639 biểu mẫu gửi tới `api/submit_outline_ajax.php`).
- Điểm cuối và giao diện phụ trợ: `src/api/submit_outline_ajax.php` (dòng 1–62; thiếu kiểm tra `checkDefensePhaseLock()`), `src/student/submissions.php` (dòng 1–685; dòng 672 gọi `escapeHtml()` chưa định nghĩa trong `src/includes/student_header.php`).
- Ca sử dụng, thực thể miền và kho lưu trữ: `src/modules/Submission/Presentation/SubmissionBridge.php` (dòng 1–327), `src/modules/Submission/Application/SubmitOutline.php` (dòng 1–258; dòng 204 cho phép đuôi `doc`), `src/modules/Submission/Domain/Outline.php` (dòng 1–197), `src/modules/Submission/Domain/OutlineReceiptVersion.php` (dòng 1–14), `src/modules/Submission/Domain/OutlineStatus.php` (dòng 1–100), `src/modules/Submission/Infrastructure/SqlOutlineReceiptRepository.php` (dòng 1–81), `src/modules/Submission/Infrastructure/SqlSubmissionRepository.php` (dòng 1–285).
- Kiểm thử liên quan: `src/tests/test_wave1_outline_decoupling.php` (dòng 1–52), `src/tests/test_outline_receipt_atomic.php` (dòng 1–47), `src/tests/test_outline_cleanup_audit.php` (dòng 1–150), `src/tests/test_submission_module.php` (Phần 3).

---

### 8.2. Quét tính toàn vẹn, phát hiện trùng lặp và tái quét đề cương

**a. Mã chức năng**
`FN-G06-02` (Liên kết: `UC-SUB-01`, `CAP-09`)
- **Chức năng con:** `FN-G06-02.1` (Trích xuất văn bản PDF/DOCX và băm SHA-256 chuẩn hóa cục bộ); `FN-G06-02.2` (Chặn xử lý AI ngoài trường theo chính sách bảo mật dữ liệu)

**b. Mô tả chức năng**
Chức năng thực hiện hai cơ chế kiểm định tính toàn vẹn đối với tệp đề cương: chạy quét cục bộ tất định ngay trong lúc nộp đề cương để trích xuất văn bản, làm sạch thông tin cá nhân và chữ số, tính mã băm SHA-256 chuẩn hóa và đối chiếu phát hiện trùng lặp nguyên văn với các đề cương khác trong cơ sở dữ liệu; và cung cấp luồng tái quét hoặc kích hoạt phân tích ngữ nghĩa qua điểm cuối trí tuệ nhân tạo (hiện bị đóng cứng theo chính sách bảo vệ dữ liệu ngoài).

**c. Mục đích**
Phát hiện kịp thời các trường hợp sinh viên sao chép nguyên bản đề cương của khóa trước hoặc sinh viên khác, đồng thời ngăn chặn việc tự động suy diễn trạng thái "đạt liêm chính" không có căn cứ hoặc gửi dữ liệu học thuật cá nhân ra mô hình trí tuệ nhân tạo bên ngoài khi chưa được phép.

**d. Tác nhân tham gia**
- Tác nhân chính: Hệ thống (kích hoạt tự động khi sinh viên nộp đề cương), Quản trị viên / Giảng viên / Sinh viên (khi gọi điểm cuối tái quét).
- Tác nhân phụ: Bộ chính sách xử lý trí tuệ nhân tạo bên ngoài.

**e. Điều kiện trước**
- Tệp đề cương cục bộ hợp lệ ở định dạng PDF hoặc DOCX có thể trích xuất văn bản.
- Đối với yêu cầu tái quét qua điểm cuối trí tuệ nhân tạo, người gọi phải đăng nhập hợp lệ, cung cấp mã thông báo chống giả mạo và chính sách xử lý dữ liệu ngoài phải cho phép năng lực nhúng văn bản đề cương (hiện tại chính sách luôn ở trạng thái chờ phê duyệt nên luôn từ chối).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ đăng ký | Số nguyên dương | Có | Giao dịch nộp đề cương hoặc yêu cầu tái quét | Tồn tại hồ sơ đăng ký hợp lệ | Xác định đề cương cần kiểm định và loại trừ chính nó khi so khớp |
| Đường dẫn tệp cục bộ hoặc tham chiếu lưu trữ | Chuỗi ký tự | Có | Tệp tạm vừa tải lên hoặc kho lưu trữ đã xác thực | Không nhận đường dẫn trực tuyến chưa tải về ở bước quét nộp bài | Nguồn tài liệu để trích xuất văn bản |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Khi gọi qua HTTP | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Bảo vệ điểm cuối tái quét |

**g. Quy trình nghiệp vụ**
Trong luồng chính khi nộp đề cương, bộ quét tính toàn vẹn đọc tệp PDF hoặc DOCX cục bộ, loại bỏ các thẻ định dạng, thông tin định danh và chuỗi chữ số để chuẩn hóa văn bản, sau đó sinh mã băm SHA-256 trên toàn bộ nội dung chuẩn hóa. Bộ quét truy vấn kho lưu trữ tìm các hồ sơ đăng ký khác có cùng mã băm này: nếu tìm thấy hồ sơ trùng khớp, hệ thống gắn kết quả thất bại với tỷ lệ trùng lặp 100 phần trăm; nếu không tìm thấy bản trùng nguyên văn, hệ thống trả về trạng thái đang chờ kiểm định và ghi rõ trạng thái tư vấn sinh nội dung bị vô hiệu hóa (tuyệt đối không gọi mô hình sinh nội dung để tự động cho qua). Đối với điểm cuối quét lại bằng AI, chính sách xử lý dữ liệu ngoài hiện tại khóa cứng quyền gửi dữ liệu đề cương ra dịch vụ bên ngoài nên điểm cuối luôn từ chối với mã HTTP 403 trước khi chạy ca sử dụng tái quét.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Hệ thống | Nhận tệp đề cương cục bộ từ luồng nộp đề cương hoặc bộ đọc hiện vật lưu trữ | Kiểm tra loại tệp hỗ trợ (PDF hoặc DOCX) |
| 2 | Hệ thống | Trích xuất văn bản thô, loại bỏ ký tự nhiễu, số liệu và danh tính cá nhân | Chuẩn hóa nội dung văn bản và tính mã băm SHA-256 toàn văn |
| 3 | Hệ thống | Truy vấn kho đăng ký để đối chiếu trùng khớp mã băm chuẩn hóa với các hồ sơ khác | Nếu trùng khớp tuyệt đối thì trả điểm 100 phần trăm thất bại; nếu không trùng thì trả trạng thái chờ kiểm định không dùng AI |
| 4 | Tác nhân người dùng | Gửi yêu cầu tới điểm cuối quét tính toàn vẹn trí tuệ nhân tạo | Điểm cuối kiểm tra chính sách xử lý bên ngoài và trả HTTP 403 từ chối không cho phép |

**i. Luồng thay thế**
- Trường hợp gọi trực tiếp ca sử dụng tái quét trong nội bộ mã nguồn hoặc kiểm thử với bộ quét cục bộ không có nhà cung cấp AI: hệ thống đọc lại hiện vật qua bộ đọc lưu trữ an toàn và chỉ ghi nhận kết quả băm cục bộ.

**j. Luồng ngoại lệ**
- Nếu tệp đầu vào là định dạng Word đời cũ (`.doc`), tệp PDF ảnh quét không trích xuất được lớp văn bản hoặc tệp hỏng: bộ trích xuất ném ngoại lệ làm bộ tiếp hợp trả về lỗi thất bại kiểm định và tuyệt đối không đánh dấu đạt.
- Nếu bất kỳ bộ mô phỏng hay nhà cung cấp AI bên ngoài trả về vector rỗng, sai chiều hoặc chứa giá trị phi số: bộ tiếp hợp từ chối tạo đánh giá đạt chuẩn và giữ trạng thái chờ.
- Điểm cuối quét AI luôn từ chối HTTP 403 trên môi trường vận hành hiện tại do chính sách xử lý dữ liệu đề cương bên ngoài đang chờ phê duyệt.

**k. Quy tắc nghiệp vụ**
- `BR-G06-05`: Lỗi kỹ thuật của trình quét hoặc dịch vụ AI không bao giờ được tự động quy đổi thành trạng thái đạt tính toàn vẹn.
- `BR-G06-06`: Ngưỡng phân loại vi phạm trùng lặp áp dụng trong miền giá trị là từ 30 phần trăm trở lên (đối với trường hợp có điểm số định lượng xác thực).
- `BR-G06-07`: Không gửi dữ liệu đề cương hoặc thông tin nhận dạng cá nhân ra API trí tuệ nhân tạo bên ngoài khi chính sách chưa cho phép năng lực nhúng đề cương.
- `BR-G06-08`: Chỉ kết xuất trạng thái chờ kiểm định đối với đề cương không trùng băm toàn văn khi chưa có lớp đối chiếu ngữ nghĩa được cấp phép.

**l. Dữ liệu đầu ra**
- Trạng thái kiểm định tính toàn vẹn (chờ xử lý hoặc thất bại nếu trùng 100 phần trăm), mã băm SHA-256 nội dung chuẩn hóa, mã trạng thái phụ trợ và thông tin hồ sơ trùng lặp nếu có.
- Thông báo lỗi chuẩn hóa HTTP 403 khi gọi điểm cuối quét AI bên ngoài.

**m. Điều kiện sau**
- Mã băm nội dung và trạng thái kiểm định được lưu cùng hồ sơ đăng ký (chú ý trạng thái chờ kiểm định này khi không có đường nâng cấp thành đạt lại cản trở luồng duyệt tiếp theo).

**n. Dữ liệu liên quan**
- Bảng `registrations`: đọc và ghi các cột `outline_file`, `plagiarism_status`, `plagiarism_score`, `plagiarism_report`, `outline_vector`.
- Bảng `plagiarism_scans`: định nghĩa trong lược đồ cơ sở dữ liệu phục vụ lưu lịch sử quét (`target_type`, `target_id`, `max_similarity_score`, `status`), tuy nhiên luồng quét đề cương hiện tại ghi trực tiếp lên bảng `registrations`.

**o. Mối liên hệ với các chức năng khác**
- Được kích hoạt trực tiếp từ luồng nộp đề cương (`FN-G06-01`).
- Quyết định đầu ra của chức năng này là điều kiện chặn đối với quy trình duyệt đề cương tại `FN-G06-03`.

**p. Kỹ thuật triển khai**
Lớp hạ tầng tách bạch hoàn toàn bộ tiếp hợp quét đề cương khỏi các lời gọi dịch vụ trí tuệ nhân tạo sinh nội dung cũ; thuật toán trích xuất đọc trực tiếp luồng XML của tệp DOCX và thư viện phân tích PDF bằng PHP thuần kết hợp bộ lọc chính sách dữ liệu ngoài fail-closed. Thiết kế đảm bảo tính trung thực khoa học và kiểm soát rò rỉ dữ liệu nghiêm ngặt, nhưng việc tắt nhánh AI ngữ nghĩa mà chưa bổ sung cơ chế so khớp văn bản cục bộ (như TF-IDF hoặc BM25) hoặc cơ chế xác nhận thủ công đã khiến đề cương không trùng vẫn dừng ở trạng thái chờ.

**q. Ý nghĩa thực tiễn**
Loại bỏ hoàn toàn tình trạng chấm "đạt liêm chính giả tạo" bằng mô hình AI sinh văn bản không đáng tin cậy, đặt nền móng cho đối chiếu đạo văn dựa trên bằng chứng xác thực và tuân thủ bảo mật dữ liệu học thuật.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cơ chế quét tính toàn vẹn cục bộ phát hiện trùng nguyên bản qua băm SHA-256 chuẩn hóa và hàng rào chính sách fail-closed bảo vệ dữ liệu đề cương đã hoạt động đúng thiết kế và vượt qua bộ kiểm thử liêm chính; tuy nhiên năng lực so khớp ngữ nghĩa và tái quét qua điểm cuối API đang bị khóa hoàn toàn ở mức HTTP 403 bởi chính sách dữ liệu ngoài, hệ thống chưa hỗ trợ trích xuất định dạng Word nhị phân cũ, chưa có thuật toán phát hiện trùng lặp từng phần tại chỗ và chưa cung cấp cơ chế chuyển trạng thái chờ sang đạt cho bước thẩm định tiếp theo.

**s. Bằng chứng mã nguồn**
- Bộ quét, tiếp hợp và ca sử dụng tái quét: `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php` (dòng 1–95; dòng 84 chỉ hỗ trợ PDF/DOCX), `src/modules/Submission/Infrastructure/IntegrityScannerAdapter.php` (dòng 1–75), `src/modules/Submission/Application/RescanOutline.php` (dòng 1–57).
- Điểm cuối API và chính sách AI: `src/api/ai_integrity_scan.php` (dòng 1–20; dòng 13–16 chặn 403 khi `AiExternalProcessingPolicy::decision('outline_embedding') !== PROCESSING_ALLOWED`), `src/services/AiExternalProcessingPolicy.php` (dòng 1–51; `outline_embedding` trả `PROCESSING_POLICY_PENDING`).
- Kiểm thử liên quan: `src/tests/test_submission_module.php` (dòng 660–666 kiểm tra `INTEGRITY-03` biên nhận chờ không do AI tự cho đạt), `src/tests/test_ai_code_flow01.php` (dòng 61 kiểm tra `POLICY_BOUNDARY`).

---

### 8.3. Giảng viên hướng dẫn và Trưởng khoa thẩm định đề cương

**a. Mã chức năng**
`FN-G06-03` (Liên kết: `UC-SUB-03`, `CAP-09`)
- **Chức năng con:** `FN-G06-03.1` (Giảng viên hướng dẫn duyệt hoặc yêu cầu sửa đề cương); `FN-G06-03.2` (Trưởng khoa phê duyệt đề cương thay thế)

**b. Mô tả chức năng**
Chức năng cho phép giảng viên hướng dẫn (và Trưởng khoa trong vai trò phê duyệt đặc biệt hoặc xử lý tồn đọng) xem xét nội dung tệp đề cương do sinh viên nộp, sau đó quyết định phê duyệt để mở khóa giai đoạn thực hiện đề tài hoặc từ chối kèm nhận xét yêu cầu sinh viên chỉnh sửa và nộp lại.

**c. Mục đích**
Đảm bảo chất lượng chuyên môn, tính khả thi và sự tuân thủ thể thức của đề cương trước khi sinh viên bước vào giai đoạn thực tập và phát triển sản phẩm hoặc khóa luận chính thức.

**d. Tác nhân tham gia**
- Tác nhân chính: Giảng viên hướng dẫn (`lecturer`), Trưởng khoa (`dean`).
- Tác nhân phụ: Sinh viên (`student` — nhận thông báo kết quả), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Tác nhân đăng nhập hợp lệ với vai trò giảng viên (đối với sinh viên mình trực tiếp hướng dẫn) hoặc vai trò Trưởng khoa (quyền phê duyệt cấp khoa).
- Hồ sơ đăng ký phải có đề cương đã nộp và phải đáp ứng điều kiện hiển thị trên hàng đợi duyệt cùng điều kiện kiểm định tính toàn vẹn trong ca sử dụng thẩm định (điểm nghẽn hiện tại làm ách tắc các đề cương mới).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ đăng ký | Số nguyên dương | Có | Biểu mẫu hộp thoại hoặc danh sách duyệt | Thuộc quyền hướng dẫn của giảng viên (trừ trường hợp Trưởng khoa) | Định danh hồ sơ đề cương cần thẩm định |
| Quyết định thẩm định | Chuỗi liệt kê | Có | Nút phê duyệt hoặc từ chối | Chỉ chấp nhận phê duyệt hoặc từ chối | Quyết định chuyên môn của giảng viên/Trưởng khoa |
| Nhận xét / lý do từ chối | Văn bản | Bắt buộc khi từ chối | Biểu mẫu nhập liệu | Chuỗi không rỗng nếu quyết định là từ chối | Phản hồi chỉnh sửa gửi cho sinh viên |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Bảo vệ thao tác phê duyệt/từ chối |

**g. Quy trình nghiệp vụ**
Giảng viên mở trang quản lý sinh viên hướng dẫn hoặc trang báo cáo sinh viên, hoặc Trưởng khoa mở trang phê duyệt đề cương cấp khoa để tải danh sách các đề cương cần xét duyệt (hiển thị cả hồ sơ ở trạng thái chờ xử lý lẫn đã nộp). Tác nhân tải xuống hoặc xem tệp đề cương; nếu đề cương chưa vượt qua bước quét tự động do cổng AI bị tắt chính sách, giảng viên hướng dẫn sở hữu đề tài hoặc Trưởng khoa có thể thực hiện thao tác xác nhận toàn vẹn thủ công kèm kiểm tra khớp mã băm SHA-256 nội dung tệp để chuyển trạng thái sẵn sàng thẩm định (giữ trống điểm đạo văn thay vì bịa số). Sau đó tác nhân mở hộp thoại nhập nhận xét và chọn phê duyệt hoặc yêu cầu chỉnh sửa lại; ca sử dụng thẩm định khóa hàng hồ sơ đăng ký trong giao dịch, kiểm tra điều kiện toàn vẹn, cập nhật trạng thái duyệt/từ chối và phát thông báo cho sinh viên.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giảng viên / Trưởng khoa | Truy cập danh sách chờ thẩm định đề cương trên cổng tương ứng | Truy vấn các hồ sơ đăng ký đang ở trạng thái chờ xử lý hoặc đã nộp (`pending`/`submitted`) |
| 2 | Giảng viên / Trưởng khoa | Kiểm tra tệp đề cương và (nếu còn chờ quét toàn vẹn) gửi xác nhận kiểm định thủ công | Xác thực quyền sở hữu (chống IDOR), đối chiếu khớp mã băm SHA-256 của tệp đề cương và mở khóa sang `submitted` + `passed` (giữ điểm đạo văn NULL) |
| 3 | Giảng viên / Trưởng khoa | Chọn phê duyệt hoặc từ chối kèm nhận xét và gửi biểu mẫu | Kiểm tra vai trò, mã CSRF và gọi ca sử dụng thẩm định đề cương trong giao dịch khóa hàng |
| 4 | Hệ thống | Xác nhận cờ hoàn tất toàn vẹn, cập nhật trạng thái đề cương thành `approved` hoặc `rejected` và lưu nhận xét | Cam kết giao dịch cơ sở dữ liệu và gửi thông báo kết quả tới sinh viên |

**i. Luồng thay thế**
- Trường hợp từ chối đề cương (có nhập lý do): trạng thái đề cương chuyển sang bị từ chối và cho phép sinh viên nộp lại đề cương mới tại chức năng nộp đề cương.
- Trường hợp Trưởng khoa xác nhận toàn vẹn thủ công hoặc phê duyệt thay thế từ trang quản trị đề cương: ca sử dụng cho phép vượt qua kiểm tra trùng mã giảng viên hướng dẫn nhờ vai trò cấp khoa, nhưng vẫn bắt buộc đối chiếu toàn vẹn mã băm nội dung.

**j. Luồng ngoại lệ**
- **Bế tắc luồng duyệt đề cương trước đây đã được tháo gỡ (khắc phục P1)**: Ca sử dụng xác nhận toàn vẹn thủ công chặn giảng viên khác không được phân công (chống IDOR) và từ chối nếu mã băm nội dung tệp bị sai lệch hoặc thiếu tệp; ca sử dụng thẩm định tiếp tục chặn phê duyệt nếu đề cương chưa vượt qua xác nhận toàn vẹn hoặc đang ở trạng thái vi phạm trùng lặp.
- Màn hình nộp bài của giảng viên vẫn gắn liên kết tải đề cương bằng đường dẫn tệp tương đối thô thay vì đi qua điểm cuối tải tệp an toàn có phân quyền.
- Giao diện phê duyệt đề cương của Trưởng khoa vẫn còn dùng một số lớp CSS màu sắc chưa được định nghĩa trong cấu hình giao diện chung gây lỗi hiển thị trực quan.

**k. Quy tắc nghiệp vụ**
- `BR-G06-09`: Giảng viên chỉ được phép xác nhận toàn vẹn thủ công và thẩm định đề cương của các sinh viên thuộc danh sách mình trực tiếp hướng dẫn (chống IDOR).
- `BR-G06-10`: Từ chối đề cương bắt buộc phải đi kèm lý do cụ thể.
- `BR-G06-11`: Theo bất biến miền hiện hành, không cho phép phê duyệt đề cương khi quá trình kiểm định tính toàn vẹn (tự động hoặc xác nhận thủ công hợp lệ) chưa ở trạng thái đạt hoặc đang báo vi phạm trùng lặp.
- `BR-G06-12`: Trưởng khoa có thẩm quyền xác nhận toàn vẹn và duyệt thay thế ở cấp khoa nhưng vẫn bị ràng buộc bởi điều kiện khớp mã băm toàn vẹn (không bịa đặt điểm số đạo văn).

**l. Dữ liệu đầu ra**
- Trạng thái toàn vẹn (`passed` với điểm đạo văn `NULL` khi xác nhận thủ công), trạng thái đề cương mới (`approved` hoặc `rejected`), thời điểm duyệt, nhận xét của giảng viên/Trưởng khoa và thông báo gửi sinh viên.

**m. Điều kiện sau**
- Khi vượt qua bước kiểm định (tự động hoặc xác nhận toàn vẹn thủ công khớp mã băm SHA-256) và được duyệt, trạng thái đề cương chuyển sang đã duyệt (`approved`) và khóa không cho nộp đè.
- Nếu mã băm nội dung không khớp hoặc từ chối do chưa đạt yêu cầu, quá trình duyệt bị chặn hoặc trạng thái đề cương chuyển về bị từ chối để sinh viên nộp lại.

**n. Dữ liệu liên quan**
- Bảng `registrations`: đọc và cập nhật `outline_status` (`pending` -> `submitted` -> `approved`/`rejected`), `outline_content_hash`, `plagiarism_status`, `plagiarism_score` (giữ `NULL` khi xác nhận thủ công), `outline_approved_at`, `outline_comment`, `lecturer_id`.
- Bảng `notifications` và `audit_logs`: ghi thông báo kết quả thẩm định đề cương cho sinh viên và lưu vết xác nhận toàn vẹn thủ công.

**o. Mối liên hệ với các chức năng khác**
- Tiêu thụ trực tiếp đầu ra từ chức năng nộp đề cương nguyên tử (`FN-G06-01`) và quét tính toàn vẹn (`FN-G06-02`), được nối thông qua bước xác nhận toàn vẹn thủ công khi cổng AI tắt chính sách.
- Kết quả phê duyệt đề cương mở mốc bắt đầu hợp lệ để tính tiến độ báo cáo tuần (`FN-G07-01`) và điều kiện xét duyệt bảo vệ.

**p. Kỹ thuật triển khai**
Tầng nghiệp vụ thẩm định và xác nhận toàn vẹn thủ công đã được chuẩn hóa vào mô-đun Nộp bài với giao dịch khóa hàng, đối chiếu mã băm SHA-256 trước khi cho phép duyệt và kiểm soát phân quyền tách biệt giữa giảng viên hướng dẫn với Trưởng khoa (giữ nguyên nguyên tắc không giả lập điểm đạo văn). Còn lại hạn chế liên kết tải trực tiếp tệp trên một giao diện của giảng viên và lệch token CSS trên giao diện Trưởng khoa.

**q. Ý nghĩa thực tiễn**
Là chốt kiểm soát học thuật quan trọng trước khi sinh viên triển khai toàn bộ khóa luận/thực tập; việc bổ sung bước xác nhận toàn vẹn thủ công có kiểm tra mã băm giúp vòng đời đề cương vận hành thông suốt mà vẫn giữ nguyên hàng rào tách biệt dịch vụ AI bên ngoài.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Sau đợt khắc phục P1, bế tắc đồng bộ giữa bước nộp biên nhận nguyên tử và bước thẩm định đã được giải quyết hoàn chỉnh mà vẫn giữ nguyên rào tách biệt AI (không bịa điểm đạo văn): ca sử dụng xác nhận liêm chính thủ công cho phép giảng viên hướng dẫn hoặc Trưởng khoa xác thực tính hợp lệ theo mã băm SHA-256 của tệp đề cương (giữ điểm đạo văn rỗng), mở khóa chuyển sang trạng thái đã nộp để bước phê duyệt hoàn tất bình thường. Luồng này đã được chứng minh trực tiếp trên cơ sở dữ liệu thật trong container (chặn khi chưa xác nhận, chống IDOR giảng viên khác, phát hiện sửa đổi băm SHA-256 và phê duyệt thành công sau khi xác nhận). Hạn chế còn lại nằm ở liên kết tệp chưa đồng nhất qua proxy ở màn hình nộp bài giảng viên, một số lớp giao diện trên màn hình Trưởng khoa còn thiếu định nghĩa màu, và bộ kiểm thử biên nhận nguyên tử vẫn yêu cầu môi trường CSDL tách biệt chuyên dụng.

**s. Bằng chứng mã nguồn**
- Giao diện giảng viên và Trưởng khoa: `src/lecturer/students.php` (hỗ trợ lọc `outline_status IN ('pending', 'submitted')`, xử lý POST `clear_outline_integrity` -> `SubmissionBridge::clearOutlineIntegrity()` và hộp thoại phân biệt nút xác nhận liêm chính thủ công vs phê duyệt), `src/lecturer/submissions.php` (dòng 1–1502; dòng 798 gán liên kết trực tiếp `../$outline_file` không qua proxy), `src/admin/approve_outlines.php` (truy vấn `outline_status IN ('pending', 'submitted')`, bổ sung hành động `clear_integrity` gọi `SubmissionBridge::clearOutlineIntegrity(..., true)`).
- Cầu nối, ca sử dụng và miền kiểm định: `src/modules/Submission/Presentation/SubmissionBridge.php` (`clearOutlineIntegrity()`, `reviewOutline()`), `src/modules/Submission/Application/ClearOutlineIntegrity.php`, `src/modules/Submission/Application/ReviewOutline.php`, `src/modules/Submission/Domain/OutlineCheckStateRepositoryInterface.php` (`markManualIntegrityCleared()`, `getOutlineIntegrityState()`), `src/modules/Submission/Infrastructure/SqlSubmissionRepository.php` (`hasPassedOutlineCheck()` xác thực theo điểm hoặc envelope `MANUAL_FACULTY_INTEGRITY_CLEARED` khớp `outline_content_hash`).
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P1-OUTLINE-DB` PASS trên DB thật trong container), `src/tests/test_submission_module.php` (PASS), `src/tests/test_wave1_outline_decoupling.php` (`NEEDS_ST04_ISOLATED_ENV`).

---

## Tổng kết Nhóm 06 và Sai lệch Tài liệu ↔ Mã nguồn

### 1. Bảng tổng kết trạng thái triển khai Nhóm 06

| STT | Mã chức năng | Tên chức năng | Trạng thái triển khai | Tỷ trọng mức độ hoàn thiện |
| --- | --- | --- | --- | --- |
| 1 | `FN-G06-01` | Nộp đề cương chi tiết và cấp biên nhận nguyên tử | Đã triển khai nhưng còn hạn chế | Biên nhận nguyên tử HMAC + khóa tuần tự chạy tốt; thiếu khóa giai đoạn bảo vệ ở API, kẹt `.doc`, lỗi JS thiếu hàm |
| 2 | `FN-G06-02` | Quét tính toàn vẹn, phát hiện trùng lặp và tái quét đề cương | Đã triển khai nhưng còn hạn chế | Khớp trùng SHA-256 cục bộ và chính sách AI fail-closed hoạt động tốt; API AI trả 403, chưa có quét tương đồng cục bộ một phần |
| 3 | `FN-G06-03` | Giảng viên hướng dẫn và Trưởng khoa thẩm định đề cương | Đã triển khai nhưng còn hạn chế | Đã giải quyết bế tắc `pending` vs `submitted` bằng `ClearOutlineIntegrity` gắn băm SHA-256 (không bịa điểm AI) và xác minh DB thật; còn lỗi nhỏ ở UI/proxy |

Tổng số chức năng Nhóm 06: **3 chức năng** (`0` Đã triển khai và có bằng chứng hoạt động; `3` Đã triển khai nhưng còn hạn chế; `0` Đang triển khai hoặc chưa hoàn chỉnh).

### 2. Bảng sai lệch giữa Tài liệu hiện có và Mã nguồn thực tế

| Hạng mục đối chiếu | Khẳng định trong Tài liệu báo cáo / kiểm toán | Thực tế quan sát trực tiếp trong Mã nguồn | Phân loại sai lệch |
| --- | --- | --- | --- |
| `UC-SUB-01` (`USE_CASE_REGISTRY.md`) | Gắn điểm vào chính là `student/submissions.php` và đánh dấu `IMPLEMENTED` | Luồng nộp đề cương thực tế chạy tại `src/student/my-registration.php` (dòng 639) gửi tới `src/api/submit_outline_ajax.php`; `submissions.php` xử lý báo cáo tuần, TP3 và sau bảo vệ | Sai màn hình đầu vào chính |
| `UC-SUB-03` (`USE_CASE_REGISTRY.md`) | Đánh dấu `IMPLEMENTED` hoàn chỉnh cho thẩm định đề cương | Bế tắc luồng `pending` cũ đã được xử lý thông qua bước xác nhận liêm chính thủ công `ClearOutlineIntegrity` trên `approve_outlines.php` và `lecturer/students.php`; quy trình cần 2 bước (xác nhận liêm chính -> phê duyệt) khi API AI tắt | Khác biệt quy trình do vô hiệu hóa AI |
| `AUD-BE-08`, `AUD-FE-03`, `AUD-FE-05` (`11-ISSUE-REGISTRY.md`) | Báo cáo lỗi thiếu khóa bảo vệ trên `submit_outline_ajax.php`, lỗi JS thiếu `escapeHtml`/`showLoadingOverlay` và lỗi token CSS tại `approve_outlines.php` | Toàn bộ các lỗi đã nêu trong `11-ISSUE-REGISTRY.md` vẫn tồn tại y nguyên tại `api/submit_outline_ajax.php`, `submissions.php:672`, `my-registration.php:587` và `approve_outlines.php` | Vấn đề kiểm toán chưa được khắc phục |
