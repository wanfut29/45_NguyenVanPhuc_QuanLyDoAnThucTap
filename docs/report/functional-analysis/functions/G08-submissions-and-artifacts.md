# Nhóm 08: Quản lý Báo cáo và Sản phẩm

Tài liệu này phân tích đặc tả chức năng dựa trên khảo sát trực tiếp mã nguồn hệ thống Smart-Thesis đối với phân hệ quản lý nộp bài cuối kỳ, lưu trữ tài liệu an toàn và kiểm định liêm chính sản phẩm (Nhóm 08), bao gồm các chức năng từ `FN-G08-01` đến `FN-G08-04`.

---

### 8.1. Sinh viên nộp báo cáo và sản phẩm cuối kỳ

**a. Mã chức năng**
`FN-G08-01` (Liên kết: `UC-SUB-05`, `UC-SUB-06`, `CAP-09`, `CAP-12`)
- **Chức năng con:** `FN-G08-01.1` (Nộp sản phẩm và báo cáo cuối đồ án dạng gói nén); `FN-G08-01.2` (Nộp báo cáo và minh chứng hoàn tất thực tập doanh nghiệp); `FN-G08-01.3` (Kiểm định an toàn gói nén và ghi nhận chứng thực bản quyền HMAC)

**b. Mô tả chức năng**
Chức năng cho phép sinh viên đóng gói và tải lên sản phẩm hoàn chỉnh cuối kỳ dạng tệp nén ZIP thông qua hai màn hình tách biệt theo loại hình thực hiện: nộp báo cáo và mã nguồn đồ án tốt nghiệp; hoặc nộp báo cáo và minh chứng hoàn thành thực tập tốt nghiệp (bao gồm cả thực tập doanh nghiệp B2B và thực tập truyền thống). Trong cùng giao dịch nộp bài, hệ thống tự động giải nén kiểm tra an toàn, lưu tệp cục bộ, ghi nhận chứng thực sở hữu mật mã và thực hiện quét tương đồng mã nguồn cục bộ đối với sản phẩm chứa mã nguồn.

**c. Mục đích**
Thu nhận đầy đủ sản phẩm nghiên cứu, mã nguồn và báo cáo tổng kết trước kỳ bảo vệ, bảo vệ hạ tầng máy chủ trước tệp nén độc hại, đồng thời tạo dấu vân tay mật mã xác thực thời điểm nộp bài và chống sao chép mã nguồn.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`).
- Tác nhân phụ: Bộ kiểm tra tệp nén, Kho lưu trữ cục bộ, Dịch vụ chứng thực bản quyền nội bộ, Bộ quét liêm chính mã nguồn.

**e. Điều kiện trước**
- Sinh viên đăng nhập phiên hợp lệ với vai trò sinh viên.
- Với luồng đồ án tốt nghiệp: tồn tại hồ sơ đăng ký hợp lệ và đề cương chi tiết đã được phê duyệt (cùng kiểm tra khóa giai đoạn bảo vệ trên giao diện đồ án).
- Với luồng thực tập: tồn tại hồ sơ thực tập doanh nghiệp đang hoạt động/đã duyệt hoặc hồ sơ đăng ký thực tập học thuật hợp lệ (lưu ý trang nộp thực tập hiện chưa gắn kiểm tra khóa giai đoạn bảo vệ).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Tệp sản phẩm nén | Tệp nhị phân | Có | Biểu mẫu tải tệp sinh viên | Định dạng ZIP; kích thước tối đa 50 MB; tối đa 1.000 mục nén; tổng giải nén <= 50 MB; tỷ lệ nén <= 100; không chứa liên kết mềm, mã hóa mật khẩu hay leo thư mục; bắt buộc có tệp PDF hợp lệ; đồ án bắt buộc có mã nguồn <= 256 KB | Gói báo cáo PDF và mã nguồn sản phẩm cuối kỳ |
| Ghi chú nộp bài | Văn bản | Không | Biểu mẫu sinh viên | Chuỗi văn bản tự do | Ghi chú mô tả phiên bản nộp của sinh viên |
| Ngữ cảnh định danh thực tập / đăng ký | Số nguyên dương | Tự động tra cứu | Hồ sơ của sinh viên | Xác thực quyền sở hữu hợp lệ | Liên kết sản phẩm vào hồ sơ đồ án hoặc thực tập |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Bảo vệ thao tác gửi sản phẩm cuối kỳ |

**g. Quy trình nghiệp vụ**
Sinh viên mở màn hình nộp sản phẩm cuối kỳ tương ứng với loại hình học phần. Khi gửi gói tệp ZIP, máy chủ thực thi bộ kiểm định gói nén để từ chối bom nén, liên kết mềm, đường dẫn leo thư mục, tệp mã hóa mật khẩu và kiểm tra chữ ký định dạng PDF thật (`%PDF-`) cũng như yêu cầu mã nguồn đối với đồ án (tùy chọn mã nguồn đối với thực tập). Tiếp theo, ca sử dụng nộp bài mở giao dịch cơ sở dữ liệu khóa hàng hồ sơ đăng ký (hoặc xác thực thực tập), lưu tệp vào kho lưu trữ cục bộ, tạo bản ghi trong bảng sản phẩm nộp, chạy chứng thực băm SHA-256 kèm chữ ký HMAC vào sổ cái bản quyền và chạy bộ quét liêm chính mã nguồn Winnowing nếu có mã nguồn. Nếu bất kỳ bước nào thất bại, giao dịch hoàn tác và xóa tệp cục bộ đã ghi. Sau khi nộp, màn hình sinh viên hiển thị trạng thái tệp, điểm kiểm định và trạng thái chứng thực (ghi nhận trung thực bản ghi dấu thời gian kế thừa chưa xác minh nếu chưa qua dấu thời gian tin cậy chuẩn RFC 3161).

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Sinh viên | Mở trang nộp sản phẩm cuối kỳ (đồ án hoặc thực tập) và chọn tệp ZIP kèm ghi chú | Kiểm tra điều kiện hợp lệ (chú ý nhánh thực tập thiếu kiểm tra khóa giai đoạn bảo vệ) |
| 2 | Sinh viên | Nhấn nút nộp sản phẩm cuối kỳ kèm mã bảo vệ phiên | Trình duyệt gửi biểu mẫu tệp nén (màn hình đồ án phát sinh lỗi thiếu hàm phụ trợ JavaScript khi chọn tệp) |
| 3 | Hệ thống | Chạy bộ kiểm định an toàn gói nén ZIP | Từ chối nếu sai định dạng, vượt quá giới hạn kích thước/số tệp/tỷ lệ nén hoặc thiếu PDF/mã nguồn |
| 4 | Hệ thống | Mở giao dịch khóa hàng, lưu tệp cục bộ, ghi bảng nộp bài, chứng thực băm và quét mã nguồn | Lưu dấu vân tay mã nguồn, ghi sổ cái bản quyền và cập nhật trạng thái nộp cuối |
| 5 | Hệ thống | Hoàn tất cam kết giao dịch | Hiển thị thông tin biên nhận, điểm tương đồng mã nguồn và trạng thái chờ duyệt |

**i. Luồng thay thế**
- Trường hợp sinh viên thực tập thuộc chương trình B2B nộp sản phẩm cuối kỳ: ca sử dụng cho phép chỉ cần tệp PDF báo cáo trong gói ZIP (không bắt buộc kèm mã nguồn) và ghi bản ghi nộp bài gắn mã thực tập doanh nghiệp thay vì mã đăng ký học thuật.
- Trường hợp sinh viên nộp lại khi bài nộp trước bị từ chối: giao dịch tạo phiên bản nộp mới và cập nhật lại trạng thái chờ thẩm định.

**j. Luồng ngoại lệ**
- Nếu tệp ZIP chứa tệp giả mạo PDF (không bắt đầu bằng chữ ký `%PDF-`), chứa liên kết mềm ra ngoài hệ thống tệp, tệp đặt mật khẩu hoặc giải nén vượt ngưỡng bom nén: bộ kiểm định chặn ngay trước khi lưu và trả lỗi chi tiết.
- Lỗi giao diện phía trình duyệt tại trang nộp cuối đồ án: sự kiện khi chọn tệp gọi hàm thoát ký tự HTML không được khai báo trong tệp đầu trang sinh viên, gây lỗi JavaScript khi hiển thị tên tệp; đồng thời trang này gắn các nhãn quảng bá sai thực tế kỹ thuật về việc sử dụng trí tuệ nhân tạo Gemini AST và dịch vụ dấu thời gian TSA dù quá trình nộp thực tế dùng thuật toán Winnowing cục bộ và chữ ký HMAC nội bộ.
- Trang nộp cuối thực tập thiếu hàng rào khóa giai đoạn bảo vệ ở cả giao diện lẫn ca sử dụng, và cả hai trang nộp của sinh viên đều nhúng nhầm tệp chân trang quản trị.
- Đối với hồ sơ thực tập B2B thuần túy lưu mã thực tập doanh nghiệp mà để rỗng mã đăng ký học thuật, bản ghi nộp cuối bị ngắt kết nối với luồng thẩm định giảng viên và truy vấn ủy quyền tải tệp hiện chỉ nối qua bảng đăng ký học thuật.

**k. Quy tắc nghiệp vụ**
- `BR-G08-01`: Tệp nộp cuối kỳ bắt buộc phải ở định dạng nén ZIP hợp lệ, vượt qua giới hạn chống bom nén (50 MB, 1.000 mục, tỷ lệ nén 100) và có chứa báo cáo PDF thật; riêng đồ án tốt nghiệp bắt buộc kèm tối thiểu một tệp mã nguồn văn bản hợp lệ.
- `BR-G08-02`: Chứng thực bản quyền và quét liêm chính phải nằm trong ranh giới giao dịch nguyên tử cùng với bản ghi nộp bài; lỗi quét hoặc lỗi lưu sổ cái không được phép tạo bản ghi nộp cuối hợp lệ giả mạo.
- `BR-G08-03`: Sinh viên chỉ được nộp sản phẩm cuối đồ án khi đã qua giai đoạn duyệt đề cương và trước khi bị khóa bảo vệ.

**l. Dữ liệu đầu ra**
- Bản ghi sản phẩm cuối kỳ kèm tên tệp, đường dẫn lưu trữ cục bộ, điểm tương đồng mã nguồn, mã băm SHA-256 và trạng thái chờ thẩm định.
- Bản ghi chứng thực HMAC trong sổ cái bản quyền và các dấu vân tay mã nguồn.

**m. Điều kiện sau**
- Hồ sơ đăng ký (hoặc thực tập) có bản ghi nộp cuối mới ở trạng thái chờ duyệt, cột trạng thái nộp cuối trên bảng đăng ký được cập nhật tương ứng đối với đồ án.

**n. Dữ liệu liên quan**
- Bảng `submissions`: khóa chính `id`, các khóa ngoại `registration_id` và `internship_id`, lưu `file_path`, `file_name`, `note`, `plagiarism_status`, `plagiarism_score`, `copyright_hash`, `tsa_serial`, `plagiarism_details`, `status`, `submitted_at`.
- Bảng `registrations`: cập nhật `final_submission_status`.
- Bảng `enterprise_internships`: xác thực ngữ cảnh thực tập B2B.
- Bảng `copyright_ledger`: lưu `submission_id`, `file_hash`, `digital_signature`.
- Bảng `code_fingerprints`: lưu dấu vân tay các đoạn mã trích xuất từ tệp ZIP đồ án.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc điều kiện duyệt đề cương từ `FN-G06-03` (đối với đồ án) và hồ sơ thực tập từ `FN-G05-03` (đối với thực tập B2B).
- Kích hoạt trực tiếp dịch vụ chứng thực và quét liêm chính mã nguồn (`FN-G08-04`), lưu trữ và phân quyền tải tệp (`FN-G08-03`), và tạo đầu vào cho bước thẩm định của giảng viên (`FN-G08-02`).

**p. Kỹ thuật triển khai**
Chức năng nộp bài cuối kỳ đã áp dụng kiến trúc mô-đun sạch trong phân hệ Nộp bài với hai ca sử dụng riêng biệt cho đồ án và thực tập, dùng chung bộ kiểm định tệp nén chống tấn công Zip Bomb/Zip Slip, khóa hàng giao dịch cơ sở dữ liệu và cơ chế hoàn tác dọn tệp lưu trữ cục bộ. Điểm yếu kỹ thuật nằm ở sự lệch pha giao diện khi nhúng sai chân trang, gọi hàm JavaScript chưa khai báo, gắn nhãn mô tả không khớp bản chất kỹ thuật (nhắc Gemini AI & TSA trong khi xử lý nội bộ), thiếu chốt kiểm tra khóa bảo vệ cho nhánh thực tập và thiếu đồng bộ mã đăng ký cho bài nộp thực tập B2B.

**q. Ý nghĩa thực tiễn**
Bảo vệ hạ tầng máy chủ khỏi các cuộc tấn công thông qua tệp nén tải lên của sinh viên, đồng thời chuẩn hóa việc lưu giữ toàn vẹn bộ mã nguồn và báo cáo cuối kỳ phục vụ hội đồng chấm điểm và lưu trữ hậu kiểm.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cả hai luồng nộp sản phẩm cuối kỳ (đồ án và thực tập) đã vận hành hoàn chỉnh với bộ kiểm định an toàn gói nén ZIP chặt chẽ, giao dịch khóa hàng, lưu trữ cục bộ, chứng thực sổ cái bản quyền và được kiểm thử tích hợp đầy đủ; tuy nhiên vẫn còn các hạn chế: trang nộp thực tập thiếu kiểm tra khóa giai đoạn bảo vệ; giao diện nộp đồ án vấp lỗi thiếu hàm JavaScript khi chọn tệp, nhúng nhầm chân trang quản trị và hiển thị nhãn sai nguồn gốc về Gemini AST/TSA; đồng thời bài nộp B2B thiếu mã đăng ký học thuật làm gián đoạn khâu duyệt và tải tệp về sau.

**s. Bằng chứng mã nguồn**
- Giao diện sinh viên: `src/student/final-submission.php` (dòng 1–378; dòng 86, 176 hiển thị nhãn `"Powered by Gemini AI & TSA"` / `"Gemini AST Verified"`; dòng 140 ghi trung thực bản ghi dấu thời gian cũ chưa xác minh; dòng 317 gọi `escapeHtml()` chưa khai báo; dòng 376 nhúng Admin `../includes/footer.php`), `src/student/internship-final-submission.php` (dòng 1–200; thiếu `checkDefensePhaseLock()`).
- Ca sử dụng, thực thể và bộ kiểm tra gói nén: `src/modules/Submission/Application/SubmitFinalThesis.php` (dòng 1–208), `src/modules/Submission/Application/SubmitInternshipFinal.php` (dòng 1–157), `src/modules/Submission/Infrastructure/ZipSubmissionValidator.php` (dòng 1–66), `src/modules/Submission/Domain/FinalSubmission.php` (dòng 1–243), `src/modules/Submission/Infrastructure/SqlInternshipSubmissionAuthorization.php` (dòng 1–25).
- Kiểm thử liên quan: `src/tests/test_submission_module.php` (Phần 5 và Phần 6).

---

### 8.2. Giảng viên thẩm định sản phẩm cuối và Quản trị xử lý ngoại lệ nộp muộn

**a. Mã chức năng**
`FN-G08-02` (Liên kết: `UC-SUB-07`, `CAP-09`)
- **Chức năng con:** `FN-G08-02.1` (Giảng viên thẩm định hoặc yêu cầu nộp lại sản phẩm cuối); `FN-G08-02.2` (Quản trị xử lý gia hạn hoặc hủy hồ sơ nộp muộn)

**b. Mô tả chức năng**
Chức năng gồm hai nhánh nghiệp vụ điều hành sau khi sinh viên nộp bài: giảng viên hướng dẫn mở hộp thoại kiểm tra sản phẩm cuối kỳ (xem điểm tương đồng mã nguồn, tải tệp ZIP sản phẩm) và ra quyết định phê duyệt cho phép bảo vệ hoặc yêu cầu nộp lại kèm nhận xét; và cán bộ quản trị, Giáo vụ hoặc Trưởng khoa xử lý các trường hợp sinh viên quá hạn nộp đề cương bằng thao tác gia hạn thời hạn nộp hoặc hủy hồ sơ đăng ký quá hạn.

**c. Mục đích**
Đảm bảo giảng viên xác nhận chất lượng sản phẩm cuối kỳ trước khi sinh viên ra hội đồng bảo vệ, đồng thời tạo cơ chế hành chính giải quyết các hồ sơ ngoại lệ quá hạn đề cương theo quy chế đào tạo.

**d. Tác nhân tham gia**
- Tác nhân chính: Giảng viên hướng dẫn (`lecturer`), Quản trị viên (`admin`), Giáo vụ (`secretary`), Trưởng khoa (`dean`).
- Tác nhân phụ: Sinh viên (`student` — nhận thông báo kết quả), Hệ thống thông báo nội bộ.

**e. Điều kiện trước**
- Đối với thẩm định sản phẩm cuối: giảng viên đăng nhập hợp lệ, là người hướng dẫn trực tiếp hồ sơ đăng ký đó và bài nộp cuối đang ở trạng thái chờ duyệt.
- Đối với xử lý ngoại lệ nộp muộn: tác nhân thuộc một trong các vai trò Giáo vụ, Quản trị viên hoặc Trưởng khoa.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã hồ sơ đăng ký | Số nguyên dương | Có | Biểu mẫu hộp thoại giảng viên hoặc danh sách quản trị | Thuộc phạm vi hướng dẫn (với giảng viên) | Xác định hồ sơ được thẩm định hoặc xử lý quá hạn |
| Hành động thẩm định sản phẩm | Chuỗi liệt kê | Khi GV duyệt | Nút chọn trên hộp thoại giảng viên | Chấp nhận hoặc từ chối | Quyết định của giảng viên đối với gói sản phẩm cuối |
| Nhận xét / lý do yêu cầu nộp lại | Văn bản | Bắt buộc khi từ chối | Ô nhập văn bản hộp thoại | Chuỗi không rỗng khi yêu cầu nộp lại | Phản hồi gửi sinh viên chỉnh sửa sản phẩm |
| Hành động xử lý nộp muộn | Chuỗi liệt kê | Khi quản trị xử lý | Biểu mẫu danh sách trễ hạn | Gia hạn hoặc hủy đăng ký | Phương án xử lý ngoại lệ đề cương |
| Ngày giờ gia hạn mới | Chuỗi ngày giờ (`Y-m-d H:i:s`) | Khi gia hạn | Biểu mẫu quản trị trễ hạn | Lưu vào bảng cấu hình hệ thống theo khóa `outline_deadline_reg_<id>` | Mốc gia hạn đề cương cho sinh viên |
| Mã thông báo chống giả mạo | Chuỗi ký tự | Có | Phiên làm việc | Khớp mã bảo vệ phiên CSRF | Bảo vệ thao tác xét duyệt và gia hạn |

**g. Quy trình nghiệp vụ**
Trong nhánh giảng viên thẩm định sản phẩm cuối: giảng viên mở danh sách sinh viên hướng dẫn, lọc các hồ sơ có sản phẩm cuối đang chờ xử lý, mở hộp thoại tải tệp ZIP qua dịch vụ tải tệp và xem điểm kiểm tra tương đồng. Khi giảng viên nhấn phê duyệt hoặc yêu cầu nộp lại, biểu mẫu gửi dữ liệu qua cầu nối nộp bài tới ca sử dụng thẩm định sản phẩm cuối; ca sử dụng xác thực quyền giảng viên, khóa hàng hồ sơ đăng ký, cập nhật trạng thái bản ghi nộp bài và hồ sơ đăng ký rồi thông báo tới sinh viên. Trong nhánh quản trị xử lý nộp muộn: cán bộ quản trị mở trang quản lý nộp muộn để xem danh sách sinh viên chưa hoàn thành đề cương quá hạn và nhấn gia hạn (lưu khóa gia hạn cá nhân vào bảng cài đặt hệ thống) hoặc hủy hồ sơ (nối bảng đề tài để lấy tên đề tài thông báo và chuyển trạng thái đăng ký sang đã hủy) thông qua cầu nối nộp bài.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Giảng viên | Mở danh sách sinh viên hướng dẫn và nhấn nút xét duyệt sản phẩm cuối kỳ | Hiển thị hộp thoại gồm tên tệp ZIP, liên kết tải về và điểm tương đồng mã nguồn |
| 2 | Giảng viên | Nhập nhận xét (nếu cần) và chọn phê duyệt hoặc yêu cầu nộp lại | Kiểm tra vai trò, mã thông báo bảo vệ phiên và chuyển vào ca sử dụng thẩm định sản phẩm cuối |
| 3 | Hệ thống | Xác thực chủ sở hữu giảng viên, khóa hàng đăng ký và kiểm tra trạng thái đang chờ | Cập nhật trạng thái sản phẩm và đăng ký trong giao dịch rồi gửi thông báo cho sinh viên |
| 4 | Quản trị viên / Giáo vụ / Trưởng khoa | Mở màn hình ngoại lệ nộp muộn và nhấn gia hạn thời hạn hoặc hủy đăng ký quá hạn | Kiểm tra phân quyền + CSRF và chuyển yêu cầu tới cầu nối nộp bài |
| 5 | Hệ thống | Ghi khóa gia hạn `outline_deadline_reg_<id>` vào bảng cấu hình hệ thống hoặc nối bảng đề tài để hủy đăng ký và phát thông báo | Trả kết quả thành công và cập nhật danh sách quá hạn trên giao diện quản trị |

**i. Luồng thay thế**
- Trường hợp giảng viên yêu cầu nộp lại sản phẩm cuối (kèm lý do): trạng thái bài nộp và hồ sơ đăng ký chuyển về bị từ chối để mở khóa cho sinh viên tải lại tệp ZIP mới.

**j. Luồng ngoại lệ**
- **Đã khắc phục sai lệch lược đồ cột ở nhánh nộp muộn (P1)**: Cầu nối nộp bài đã bỏ truy vấn hai cột không tồn tại trên bảng đăng ký; gia hạn lưu khóa riêng trong bảng cài đặt hệ thống và hủy muộn lấy tên đề tài qua phép nối bảng đề tài (xác minh bởi kiểm thử CSDL trong container).
- **Đứt kết nối duyệt sản phẩm cuối thực tập B2B**: Ca sử dụng thẩm định sản phẩm cuối chỉ làm việc thông qua bảng đăng ký học thuật; các bài nộp thực tập B2B chỉ lưu mã thực tập doanh nghiệp mà không có mã đăng ký chưa được bao phủ trực tiếp qua hộp thoại này.
- **Hiển thị số 0 giả lập trên giao diện giảng viên**: Nút mở hộp thoại trên danh sách sinh viên vẫn ép giá trị điểm kiểm tra đạo văn bị rỗng thành `0` (`0.0%`), dễ gây hiểu nhầm bài chưa quét thành bài có tỷ lệ trùng lặp 0 phần trăm.
- **Vi phạm ranh giới kiến trúc ở cầu nối nộp bài**: Nhánh xử lý nộp muộn trên cầu nối vẫn viết SQL trực tiếp và đọc biến phiên người dùng thay vì tách thành ca sử dụng thuộc tầng ứng dụng.

**k. Quy tắc nghiệp vụ**
- `BR-G08-04`: Giảng viên chỉ được phép phê duyệt hoặc yêu cầu nộp lại sản phẩm cuối của sinh viên do mình trực tiếp hướng dẫn.
- `BR-G08-05`: Chỉ được thẩm định sản phẩm cuối đang ở trạng thái chờ xử lý (không được duyệt lại bài đã chốt nếu không có luồng nộp lại).
- `BR-G08-06` (**Đang bị vi phạm**): Không được hiển thị giá trị `0.0%` cho điểm kiểm định khi chưa có kết quả quét thực tế (quy tắc chống số 0 giả).

**l. Dữ liệu đầu ra**
- Trạng thái mới của sản phẩm cuối (`approved` hoặc `rejected`), nhận xét giảng viên và thông báo cho sinh viên (ở nhánh đồ án).
- Khóa gia hạn cá nhân trong bảng cài đặt hệ thống hoặc trạng thái đăng ký bị hủy kèm thông báo cho sinh viên (ở nhánh xử lý nộp muộn).

**m. Điều kiện sau**
- Với đồ án tốt nghiệp: bản ghi nộp bài mới nhất và trạng thái nộp cuối trên bảng đăng ký đồng bộ sang đã duyệt hoặc bị từ chối, mở khóa bước xét điều kiện ra hội đồng bảo vệ nếu đã duyệt.
- Với luồng xử lý ngoại lệ nộp muộn: khóa gia hạn đề cương cá nhân được lưu bền vững vào bảng cài đặt hệ thống hoặc đăng ký quá hạn chuyển sang đã hủy đồng bộ với thông báo sinh viên.

**n. Dữ liệu liên quan**
- Bảng `submissions`: đọc và cập nhật `status`, `lecturer_comment` theo `registration_id`.
- Bảng `registrations`: đọc `outline_status`, cập nhật `final_submission_status` hoặc hủy quá hạn `status = 'cancelled'`; kết hợp bảng `topics` để lấy tên đề tài.
- Bảng `system_settings`: lưu/cập nhật khóa `outline_deadline_reg_<id>` chứa ngày giờ gia hạn đề cương cá nhân.
- Bảng `notifications`: phát thông báo cho sinh viên.

**o. Mối liên hệ với các chức năng khác**
- Tiếp nối trực tiếp dữ liệu do sinh viên nộp tại `FN-G08-01`.
- Là điều kiện tiên quyết để chuyển sinh viên sang quy trình chấm điểm và xếp lịch bảo vệ hội đồng (ở nhánh đồ án).

**p. Kỹ thuật triển khai**
Nhánh giảng viên thẩm định sản phẩm cuối của đồ án tốt nghiệp triển khai qua ca sử dụng có khóa giao dịch và bảo vệ IDOR. Nhánh quản trị xử lý nộp muộn đã đồng bộ với lược đồ chuẩn V3 bằng cách lưu mốc gia hạn cá nhân sang bảng cài đặt hệ thống và nối bảng đề tài khi hủy muộn, tuy nhiên vẫn đặt câu lệnh truy vấn tại lớp cầu nối trình bày thay vì tách thành ca sử dụng riêng ở tầng ứng dụng.

**q. Ý nghĩa thực tiễn**
Tạo chốt duyệt học thuật cuối cùng trước bảo vệ đối với giảng viên đồng thời giúp cán bộ quản trị xử lý linh hoạt các hồ sơ đề cương quá hạn; cần tiếp tục tái cấu trúc đưa nhánh nộp muộn xuống tầng ứng dụng, gỡ bỏ số `0.0%` giả trên giao diện và hỗ trợ thêm bài nộp thực tập B2B.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Nhánh giảng viên thẩm định sản phẩm cuối cho đồ án tốt nghiệp và nhánh xử lý ngoại lệ nộp muộn đề cương của quản trị viên đều đã vận hành và được kiểm chứng trên CSDL thật trong container sau khi đồng bộ lược đồ `SCHEMA-CANON-V2` (lưu gia hạn cá nhân theo khóa cấu hình hệ thống và đọc tên đề tài qua phép nối bảng đề tài thay cho các cột không tồn tại trên bảng đăng ký). Hạn chế còn lại: luồng duyệt sản phẩm cuối chưa bao phủ bài nộp thực tập doanh nghiệp không gắn mã đăng ký, giao diện giảng viên vẫn ép giá trị rỗng thành 0.0%, và ở luồng thực tập doanh nghiệp kịch bản kiểm thử cuối kỳ còn vấp lỗi khóa bản nộp trên một bước chuyển tiếp.

**s. Bằng chứng mã nguồn**
- Giao diện giảng viên và ca sử dụng thẩm định cuối: `src/lecturer/students.php` (dòng 45–58 gọi `SubmissionBridge::reviewFinalThesis()`; dòng 608 ép `$s['code_plag_score'] ?? 0`; dòng 800–831 modal duyệt sản phẩm), `src/modules/Submission/Application/ReviewFinalThesis.php` (dòng 1–133).
- Giao diện quản trị nộp muộn và cầu nối đã sửa lệch cột: `src/admin/late_submissions.php` (lọc `outline_status IN ('none', 'pending')` và `LEFT JOIN system_settings` theo khóa `outline_deadline_reg_<id>`), `src/modules/Submission/Presentation/SubmissionBridge.php` (`extendOutlineDeadline()` ghi vào `system_settings` không cột `updated_by` trên DB live và `cancelLateOutline()` nối `LEFT JOIN topics`).
- Lược đồ đối chiếu: `database/schema_canon_v3.sql` (bảng `registrations` không có cột `title` và `outline_deadline`).
- Kiểm thử liên quan: `src/tests/test_p0_p1_p2_remediation.php` (`P1-SCHEMA-DB`, `P1-SCHEMA-01` PASS), `src/tests/test_submission_module.php` (PASS), `src/tests/test_qa0_internship_e2e.php` (19/22 PASS, FAIL tại Step 11 khóa hồ sơ).

---

### 8.3. Lưu trữ, phân quyền và tải tệp an toàn qua Proxy

**a. Mã chức năng**
`FN-G08-03` (Liên kết: `CAP-12`, `CAP-13`)
- **Chức năng con:** `FN-G08-03.1` (Lưu trữ tệp cục bộ và tích hợp kho lưu trữ đám mây); `FN-G08-03.2` (Giải mã tham chiếu AEAD và tải tệp có phân quyền); `FN-G08-03.3` (Proxy tải xuống chống vượt đường dẫn và liên kết mềm)

**b. Mô tả chức năng**
Chức năng cung cấp hạ tầng lưu trữ song song (kho tệp cục bộ trên máy chủ và kho lưu trữ đám mây Google Drive) cùng hai điểm cuối trung gian tải hoặc xem trước tệp được bảo vệ chống truy cập trái phép (IDOR) và chống leo thư mục (Path Traversal). Mọi tệp học thuật (đề cương, báo cáo tuần, sản phẩm cuối kỳ, tài liệu hội đồng bảo vệ, giấy phép doanh nghiệp) đều phải được xác thực tư cách sở hữu hoặc phạm vi giám sát trước khi phát luồng dữ liệu hoặc chuyển hướng tới liên kết xem tệp.

**c. Mục đích**
Che giấu cấu trúc lưu trữ thực và không cấp quyền truy cập trực tiếp tệp trên đĩa hay tệp Google Drive công khai, bảo đảm chỉ chủ sở hữu sinh viên, giảng viên hướng dẫn trực tiếp, doanh nghiệp sở hữu hợp pháp hoặc cán bộ quản trị khoa mới tải được tài liệu.

**d. Tác nhân tham gia**
- Tác nhân chính: Sinh viên (`student`), Giảng viên (`lecturer`), Tài khoản doanh nghiệp (`enterprise`), Quản trị viên (`admin`), Trưởng khoa (`dean`), Giáo vụ (`secretary`).
- Tác nhân phụ: Hệ thống lưu trữ cục bộ máy chủ, Dịch vụ đám mây Google Drive.

**e. Điều kiện trước**
- Người yêu cầu tải tệp phải có phiên đăng nhập hợp lệ (nếu là tài khoản doanh nghiệp, luồng tải dùng token mã hóa có giải quyết ngữ cảnh thành viên doanh nghiệp trước khi kiểm tra).
- Định danh tệp truyền lên phải khớp dạng chuẩn hóa hợp lệ (`local://...`, `gdrive://...`, liên kết Drive hợp lệ hoặc token mã hóa AEAD `v2.`) và phải tồn tại ánh xạ tới tài nguyên trong cơ sở dữ liệu (nguyên tắc fail-closed).

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã token tải tệp (điểm cuối token) | Chuỗi AEAD | Khi dùng điểm cuối token | Tham số truy vấn URL | Giải mã bởi khóa bí mật phiên thành định danh hợp lệ gồm ký tự chữ, số, gạch dưới, gạch ngang dài 5–256 (loại bỏ nhầm khóa cục bộ `local://`) | Định danh tệp được che giấu và xác thực toàn vẹn |
| Định danh tệp thô (điểm cuối proxy) | Chuỗi ký tự | Khi dùng điểm cuối proxy | Tham số truy vấn URL | Không chứa ký tự mã hóa phần trăm, không ký tự điều khiển, chuẩn hóa qua bộ phân tích tham chiếu | Đường dẫn cục bộ hoặc mã tệp đám mây |
| Hành động hiển thị | Chuỗi liệt kê | Không | Tham số truy vấn URL | Tải về hoặc xem trực tuyến | Điều hướng tải tệp đính kèm hay chuyển hướng xem trước Drive |
| Ngữ cảnh phiên người dùng | Số nguyên & Mảng vai trò | Có | Phiên đăng nhập máy chủ | Phải là người dùng hợp lệ đang hoạt động | Căn cứ xác thực quyền sở hữu tài liệu |

**g. Quy trình nghiệp vụ**
Hệ thống hỗ trợ lưu trữ tệp mới thông qua hai bộ tiếp hợp tuân thủ cùng giao diện lưu trữ chung (bộ lưu trữ cục bộ tự làm sạch từng phân đoạn đường dẫn; bộ lưu trữ đám mây và dịch vụ Drive tải phân mảnh lên Google Drive theo thư mục phân cấp). Khi người dùng nhấn liên kết tải tài liệu trên giao diện:
- Với luồng sử dụng điểm cuối tải theo token (thường được sinh từ hàm dựng liên kết của dịch vụ tài liệu): điểm cuối kiểm tra đăng nhập, giải mã token AEAD AES-256-GCM lấy định danh tệp, lần lượt ủy quyền kiểm tra quyền cho phân hệ Nộp bài, phân hệ Bảo vệ và hàm kiểm tra tài liệu doanh nghiệp; nếu hợp lệ thì gọi dịch vụ Google Drive để xem trực tuyến hoặc truyền luồng byte về trình duyệt kèm header chống đoán MIME (`nosniff`).
- Với luồng sử dụng điểm cuối proxy nội bộ theo định danh: điểm cuối kiểm tra biến phiên đăng nhập, ủy quyền qua ca sử dụng cấp phép tải tệp của phân hệ Nộp bài (truy vấn các tệp đề cương, báo cáo tuần, sản phẩm cuối đồ án để xác nhận khớp sinh viên sở hữu, giảng viên hướng dẫn hoặc cán bộ quản trị); nếu là tham chiếu cục bộ thì dùng bộ phân giải đường dẫn kiểm tra `realpath` nằm trong thư mục gốc và chống symlink ra ngoài rồi đọc tệp xuất trực tiếp; nếu là tham chiếu Google Drive thì tải luồng dữ liệu qua dịch vụ Drive.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Người dùng | Nhấn vào đường dẫn tải xuống hoặc xem tài liệu trên các màn hình cổng | Gửi yêu cầu GET tới điểm cuối tải theo token hoặc điểm cuối proxy theo định danh |
| 2 | Hệ thống | Xác thực đăng nhập và giải mã/chuẩn hóa tham chiếu định danh tệp | Trả mã 400 nếu token/định danh sai định dạng hoặc chứa ký tự mã hóa bất hợp lệ |
| 3 | Hệ thống | Chạy ca sử dụng ủy quyền tải tệp hoặc kiểm tra quyền phân hệ Bảo vệ / Doanh nghiệp | Đối chiếu chặt định danh chuẩn hóa với bản ghi sở hữu trong CSDL; từ chối HTTP 403 nếu không khớp |
| 4 | Hệ thống | Phân giải vị trí lưu trữ thực tế (đĩa cục bộ chống leo thư mục/symlink hoặc Google Drive) | Kiểm tra an toàn đường dẫn thực `realpath` hoặc kết nối API Drive |
| 5 | Hệ thống | Thiết lập header HTTP an toàn và xuất luồng byte tệp (hoặc chuyển hướng xem Drive) | Trình duyệt tải về đúng tệp được ủy quyền |

**i. Luồng thay thế**
- Trường hợp người gọi nội bộ (như quy trình quét lại đề cương) cần đọc tệp từ xa hoặc cục bộ: sử dụng bộ đọc hiện vật lưu trữ an toàn để tải tạm tối đa 50 MB về tệp tạm, thực thi thao tác xong xóa ngay trong khối `finally`.

**j. Luồng ngoại lệ**
- **Không tương thích giữa dịch vụ tạo URL tải theo token và bộ lưu trữ cục bộ**: hàm sinh URL tải của dịch vụ tài liệu gắn cứng tiền tố đường dẫn gốc cũ vào liên kết điểm cuối tải tệp và chỉ hỗ trợ tham chiếu đám mây; ngay cả khi truyền token chứa tham chiếu cục bộ, điểm cuối tải theo token cũng từ chối ngay tại biểu thức kiểm tra định danh (không cho phép dấu hai chấm và gạch chéo) và chỉ khởi tạo dịch vụ Google Drive nên hoàn toàn không phục vụ được tệp lưu cục bộ.
- **Lỗi câu truy vấn sai cột trong nhánh tải tài liệu doanh nghiệp**: hàm kiểm tra quyền tài liệu doanh nghiệp ở điểm cuối tải theo token vẫn truy vấn cột mã người dùng trực tiếp trên bảng doanh nghiệp (`enterprises.user_id`) vốn không tồn tại trong lược đồ cơ sở dữ liệu chuẩn thay vì truy vấn qua bảng thành viên doanh nghiệp, gây lỗi sập truy vấn nếu gặp đúng nhánh kiểm tra giấy phép hoặc báo cáo doanh nghiệp.
- **Thiếu kiểm tra toàn diện ở điểm cuối proxy và kho tìm kiếm hiện vật**: điểm cuối proxy nội bộ chỉ kiểm tra tồn tại khóa phiên thay vì gọi hàm kiểm tra đăng nhập đầy đủ (bỏ sót kiểm tra khóa tài khoản); hàm tìm kiếm hiện vật của phân hệ Nộp bài tải toàn bộ danh sách tệp đề cương, tuần và cuối kỳ bằng `UNION ALL` trong bộ nhớ và chỉ nối bảng đăng ký nên bỏ lọt hoàn toàn các bản ghi nộp cuối thực tập B2B không có mã đăng ký; đồng thời thư mục lưu trữ cục bộ (`uploads/`) chưa được chặn truy cập trực tiếp trong tệp cấu hình chặn máy chủ Apache.
- **Hiệu năng và rò rỉ tài nguyên dịch vụ Google Drive**: dịch vụ Google Drive đổi lại mã truy cập OAuth trong từng yêu cầu mới thay vì lưu đệm phiên, và có nguy cơ rò rỉ con trỏ tệp nếu quá trình tải phân mảnh gặp sự cố giữa chừng.

**k. Quy tắc nghiệp vụ**
- `BR-G08-07`: Áp dụng nguyên tắc từ chối mặc định (fail-closed): mọi tệp không tra cứu được chủ sở hữu xác thực trong cơ sở dữ liệu hoặc bị khớp nhập nhằng mà người dùng không thỏa mãn tất cả mối liên kết đều bị từ chối truy cập HTTP 403.
- `BR-G08-08`: Việc kiểm tra phân quyền bắt buộc phải hoàn tất trước khi thực hiện bất kỳ lệnh chuyển hướng xem trước Google Drive hay xuất byte tệp nào.
- `BR-G08-09`: Tuyệt đối không dùng phép so sánh chuỗi con (`LIKE`) hoặc chỉ so tên tệp để suy diễn quyền truy cập; bắt buộc chuẩn hóa định danh và so khớp tuyệt đối, đồng thời chặn mọi liên kết mềm trỏ ra ngoài thư mục lưu trữ gốc.

**l. Dữ liệu đầu ra**
- Luồng byte tệp nhị phân kèm header HTTP bảo mật (`X-Content-Type-Options: nosniff`, `Content-Disposition`) hoặc phản hồi chuyển hướng tới liên kết xem trực tuyến của Google Drive.
- Thông báo từ chối truy cập mã 400, 403 hoặc 500 nếu tệp/quyền/dịch vụ lưu trữ gặp lỗi.

**m. Điều kiện sau**
- Không làm thay đổi trạng thái cơ sở dữ liệu (chỉ đọc và xuất luồng tệp; trừ trường hợp đọc tạm sẽ tự động xóa tệp tạm sau thao tác).

**n. Dữ liệu liên quan**
- Bảng `registrations`: cột `outline_file`, `student_id`, `lecturer_id`.
- Bảng `weekly_reports`: cột `file_path` liên kết `registration_id`.
- Bảng `submissions`: cột `file_path` liên kết `registration_id` (lưu ý `internship_id` chưa được nối trong truy vấn tìm kiếm hiện vật).
- Bảng `defenses`: tra cứu tài liệu bảo vệ qua phân hệ Bảo vệ.
- Bảng `enterprises`, `enterprise_weekly_reports`: được kiểm tra trong nhánh ủy quyền tài liệu doanh nghiệp (đang truy vấn nhầm cột không tồn tại `enterprises.user_id`).

**o. Mối liên hệ với các chức năng khác**
- Là hạ tầng phục vụ tải xuống cho tất cả chức năng có tệp đính kèm: hồ sơ doanh nghiệp (`FN-G05-01`), đề cương (`FN-G06-01`, `FN-G06-03`), báo cáo tuần (`FN-G07-01`, `FN-G07-02`), sản phẩm cuối kỳ (`FN-G08-01`, `FN-G08-02`) và hồ sơ hội đồng bảo vệ.

**p. Kỹ thuật triển khai**
Lớp ủy quyền tải tệp của mô-đun Nộp bài đã tách sạch tầng miền và tầng ứng dụng (chuẩn hóa định danh nghiêm ngặt, chống đường dẫn mã hóa, kiểm tra `realpath` chống symlink và tách rõ vai trò sở hữu/hướng dẫn/quản trị), đồng thời cơ chế che giấu token đã nâng cấp lên chuẩn mật mã xác thực AEAD AES-256-GCM phiên bản `v2.`. Tuy nhiên lớp điểm cuối HTTP và dịch vụ tài liệu tích hợp vẫn còn sự chắp vá giữa hạ tầng Google Drive cũ với lưu trữ cục bộ mới: dịch vụ dựng URL không hỗ trợ `local://` và còn cứng đường dẫn tiền tố cũ, điểm cuối tải token còn giữ truy vấn sai lược đồ cho tài liệu doanh nghiệp, và điểm cuối proxy còn dùng hàm kiểm tra phiên đơn giản chưa đồng bộ cơ chế khóa tài khoản.

**q. Ý nghĩa thực tiễn**
Bịt kín lỗ hổng tải trộm tài liệu học thuật và bài làm của sinh viên khác qua đường dẫn đoán mò, tạo hàng rào kiểm soát tài liệu nhất quán trước khi đưa hệ thống vào môi trường trường đại học.

**r. Trạng thái triển khai**
Đã triển khai nhưng còn hạn chế

Cơ chế lưu trữ kép, mã hóa token AEAD, phòng chống leo thư mục và liên kết mềm cùng logic ủy quyền tải tệp cho đề cương, báo cáo tuần, đồ án và quyết định bảo vệ đã vận hành thực tế và vượt qua các bộ kiểm thử bảo mật và mô-đun nộp bài; tuy nhiên vẫn còn các hạn chế vận hành: điểm cuối tải theo token không xử lý được tham chiếu lưu trữ cục bộ, dịch vụ dựng liên kết còn gán cứng tiền tố đường dẫn gốc cũ và truy vấn sai cột lược đồ doanh nghiệp trong nhánh tài liệu doanh nghiệp; kho tìm kiếm hiện vật bỏ sót bài nộp B2B theo mã thực tập doanh nghiệp; điểm cuối proxy dùng kiểm tra phiên thô bỏ sót trạng thái khóa tài khoản; và máy chủ web chưa chặn truy cập trực tiếp vào thư mục tải lên cục bộ.

**s. Bằng chứng mã nguồn**
- Điểm cuối HTTP và dịch vụ tài liệu: `src/download.php` (dòng 1–171; dòng 51 regex chặn `local://`; dòng 87–125 chỉ đọc Google Drive; dòng 141, 153, 161 truy vấn sai cột `enterprises.user_id`), `src/includes/proxy_download.php` (dòng 1–91; dòng 2–9 dùng `session_start()` và `$_SESSION['user_id']` thay vì `checkLogin()`, hỗ trợ cả `local://` và `gdrive://`), `src/services/DocumentService.php` (dòng 1–140; dòng 117–124 `getCdnUrl()` chỉ nhận `gdrive://` và gán cứng `/ThesisWeb/download.php?token=`), `src/services/GoogleDriveService.php` (dòng 1–326).
- Ca sử dụng, lưu trữ và phân giải an toàn: `src/modules/Submission/Application/AuthorizeFileDownload.php` (dòng 1–32), `src/modules/Submission/Infrastructure/SqlArtifactRepository.php` (dòng 1–26 không hỗ trợ `submissions.internship_id`), `src/modules/Submission/Domain/ArtifactReference.php` (dòng 1–32), `src/modules/Submission/Infrastructure/LocalArtifactPath.php` (dòng 1–20), `src/modules/Submission/Infrastructure/StoredArtifactReader.php` (dòng 1–39), `src/shared/Infrastructure/Storage/LocalStorageAdapter.php` (dòng 1–128), `src/shared/Infrastructure/Storage/GoogleDriveStorageAdapter.php` (dòng 1–148).
- Kiểm thử liên quan: `src/tests/test_p0_security.php` (Suite 4: `DL-01..DL-08`), `src/tests/test_p1_security.php` (Suite 4: `CRYPTO-01..CRYPTO-03`), `src/tests/test_submission_module.php` (Phần 7), `src/tests/test_http_smoke.php` (dòng 142).

---

### 8.4. Kiểm tra liêm chính mã nguồn và kiểm định tuân thủ sản phẩm cuối

**a. Mã chức năng**
`FN-G08-04` (Liên kết: `CAP-09`, `CAP-12`)
- **Chức năng con:** `FN-G08-04.1` (Quét dấu vân tay mã nguồn cục bộ bằng thuật toán Winnowing); `FN-G08-04.2` (Giao diện API giám sát quét mã báo cáo tuần); `FN-G08-04.3` (Kiểm định tuân thủ định dạng và đạo văn ở chế độ mô phỏng CLI)

**b. Mô tả chức năng**
Chức năng tập hợp các cơ chế kiểm định tính liêm chính mã nguồn và tuân thủ quy chuẩn trình bày sản phẩm cuối kỳ, bao gồm hai tuyến kỹ thuật khác hẳn nhau trong mã nguồn hiện hành: tuyến lõi hoạt động thực tế bên trong quá trình nộp bài cuối kỳ (trích xuất mã nguồn từ gói ZIP, loại bỏ chú thích/khoảng trắng, sinh dấu vân tay Winnowing và so sánh Jaccard giữa các bài nộp kết hợp sổ cái HMAC); và hai thành phần độc lập đang ở mức mô phỏng/chưa hoàn thiện là điểm cuối giám sát quét mã nguồn báo cáo tuần (nối từ trang nộp bài sinh viên) cùng lớp dịch vụ kiểm định tuân thủ định dạng và xử lý đạo văn cuối kỳ.

**c. Mục đích**
Phát hiện hành vi sao chép mã nguồn sản phẩm đồ án kể cả khi sinh viên thay đổi chú thích hay định danh biến, lưu bằng chứng bản quyền số không chối bỏ và hướng tới tự động kiểm tra tuân thủ quy chuẩn trình bày văn bản học thuật của nhà trường.

**d. Tác nhân tham gia**
- Tác nhân chính: Hệ thống (kích hoạt tự động khi nộp bài cuối kỳ ở `FN-G08-01`), Sinh viên (`student` — khi gọi điểm cuối quét mã giám sát từ giao diện nộp bài).
- Tác nhân phụ: Giảng viên hướng dẫn (`lecturer` — xem tỷ lệ tương đồng mã nguồn để thẩm định).

**e. Điều kiện trước**
- Với tuyến quét liêm chính mã nguồn lõi: phải đang nằm trong giao dịch cơ sở dữ liệu hợp lệ của ca sử dụng nộp sản phẩm cuối kỳ và tệp ZIP cục bộ phải chứa mã nguồn hợp lệ.
- Với điểm cuối giám sát báo cáo tuần: người gọi chỉ cần đăng nhập bất kỳ vai trò nào và cung cấp mã thông báo chống giả mạo cùng mã báo cáo tuần bất kỳ.

**f. Dữ liệu đầu vào**
| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| --- | --- | --- | --- | --- | --- |
| Mã bài nộp cuối & Đường dẫn gói ZIP cục bộ | Số nguyên dương, Chuỗi | Khi quét lõi đồ án | Giao dịch nộp bài cuối kỳ | Tồn tại tệp ZIP hợp lệ trên đĩa cục bộ | Đầu vào cho thuật toán Winnowing trích xuất dấu vân tay |
| Mã báo cáo tuần & Đường dẫn tệp | Số nguyên dương, Chuỗi | Khi gọi API giám sát | Yêu cầu JSON từ giao diện nộp bài | Điểm cuối không kiểm tra quyền sở hữu báo cáo (IDOR) | Xác định báo cáo tuần truyền thống hoặc B2B để ghi đè điểm |
| Chuỗi siêu dữ liệu định dạng | Mảng kết hợp | Khi gọi kiểm định tuân thủ | Tham số truyền vào ở kiểm thử CLI | Kiểm tra so khớp bằng tay tên phông chữ và khổ giấy A4 | Dữ liệu mô phỏng thông số trình bày tài liệu |
| Tỷ lệ sao chép | Số thực | Khi xử lý hậu quả tuân thủ | Tham số gọi hàm dịch vụ | Ngưỡng 0.30 (30 phần trăm) | Căn cứ để hàm dịch vụ từ chối thẳng hồ sơ đăng ký |

**g. Quy trình nghiệp vụ**
Trong quy trình chuẩn đang chạy khi nộp sản phẩm cuối đồ án (`FN-G08-01`): ca sử dụng chạy quét liêm chính mã nguồn kiểm tra giao dịch cơ sở dữ liệu đang mở, đối chiếu mã băm SHA-256 toàn cục xem có trùng hệt bài nộp khác không (nếu trùng báo điểm 100 và trạng thái thất bại), tiếp đó trích xuất các tệp mã nguồn phổ biến trong gói ZIP, chuẩn hóa bỏ chú thích và khoảng trắng, sinh tập dấu vân tay 32-bit theo k-gram 20 và cửa sổ trượt Winnowing 4, lưu vào bảng dấu vân tay mã nguồn và tính tỷ lệ tương đồng Jaccard theo mẫu tối đa 1.000 dấu vân tay (đạt nếu dưới 30 phần trăm, thất bại nếu từ 30 phần trăm trở lên).

Ngược lại, tại tuyến giám sát qua điểm cuối API mà giao diện nộp bài sinh viên đang gọi tới: máy chủ chỉ kiểm tra người gọi đã đăng nhập và có mã CSRF (không kiểm tra báo cáo tuần có thuộc quyền sở hữu người gọi hay không), không hề đọc nội dung tệp thực tế mà **gán cứng một chuỗi giả lập ngắn 26 ký tự**, chuyển cho bộ quét phân tích token AST (lớp này truy vấn vào bảng dữ liệu quét đạo văn tạm vốn không tồn tại trong lược đồ cơ sở dữ liệu chuẩn, nhưng chuỗi giả lập quá ngắn dưới 100 ký tự nên trả ngay điểm `0.0` trước khi chạm tới truy vấn lỗi), sau đó máy chủ ghi đè điểm này vào bảng báo cáo tuần kèm liên kết trang báo cáo chi tiết không hề tồn tại (trả lỗi 404). Đối với dịch vụ kiểm định tuân thủ cuối kỳ: hàm kiểm tra định dạng chỉ đọc mảng siêu dữ liệu truyền vào bằng tay để đối chiếu chữ `"Times New Roman"` và `"A4"` chứ không phân tích tệp PDF/DOCX thật, hàm xử lý đạo văn thì chạy lệnh SQL cập nhật thẳng trạng thái đăng ký thành từ chối, và toàn bộ lớp này không có bất kỳ điểm gọi web nào ngoài các kịch bản kiểm thử dòng lệnh.

**h. Luồng xử lý chính**
| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| --- | --- | --- | --- |
| 1 | Hệ thống | Khởi chạy ca sử dụng quét liêm chính mã nguồn trong giao dịch nộp bài cuối kỳ | Kiểm tra khóa giao dịch, tính mã băm SHA-256 toàn tệp để phát hiện trùng lặp nguyên bản 100% |
| 2 | Hệ thống | Trích xuất tệp mã nguồn trong gói ZIP, chuẩn hóa mã và sinh dấu vân tay Winnowing | Lưu dấu vân tay vào bảng cơ sở dữ liệu và đối chiếu tìm các bài nộp trùng khớp |
| 3 | Hệ thống | Tính điểm tương đồng tối đa và lưu kết quả đạt hoặc không đạt (ngưỡng 30%) | Cam kết kết quả và bằng chứng chi tiết cùng bản ghi chứng thực bản quyền HMAC |
| 4 | Sinh viên / Người dùng web | Nhấn nút quét mã trên màn hình nộp bài để gọi API giám sát proctoring | Điểm cuối dùng chuỗi giả lập cứng, tính điểm 0.0, ghi đè CSDL không kiểm quyền sở hữu và lưu URL 404 |
| 5 | Kịch bản kiểm thử CLI | Gọi lớp kiểm định tuân thủ cuối kỳ với dữ liệu mô phỏng định dạng và tỷ lệ sao chép | Kiểm tra mảng giả lập hoặc cập nhật thẳng trạng thái từ chối trên bảng đăng ký |

**i. Luồng thay thế**
- Trường hợp hệ thống phát hiện toàn bộ gói tệp ZIP nộp cuối có mã băm SHA-256 trùng khít với một bài nộp trước đó: bộ quét bỏ qua bước phân tích chi tiết từng tệp và gắn ngay kết quả tương đồng 100 phần trăm thất bại.
- Trường hợp bộ tiếp hợp không nhận được đủ tệp mã nguồn phân tích được hoặc xảy ra lỗi thực thi trong lúc quét: ca sử dụng hoàn tác toàn bộ giao dịch và tuyệt đối không đánh dấu đạt.

**j. Luồng ngoại lệ**
- **Lỗ hổng giả lập, IDOR và liên kết chết tại API giám sát mã nguồn**: điểm cuối API quét mã báo cáo tuần dùng chuỗi giả lập cố định thay cho nội dung tệp thực tế, cho phép bất kỳ người dùng đã đăng nhập nào ghi đè điểm đạo văn và URL báo cáo của báo cáo tuần thuộc người khác (IDOR), đồng thời trỏ tới trang xem báo cáo chi tiết không tồn tại và phụ thuộc bảng dữ liệu tạm không có trong lược đồ chuẩn; phía giao diện sinh viên gọi API này cũng vấp lỗi JavaScript thiếu hàm thoát HTML.
- **Dịch vụ kiểm định tuân thủ mang tính thử nghiệm và tiềm ẩn rủi ro phá vỡ bất biến học vụ**: lớp kiểm định tuân thủ định dạng tự ghi rõ là giả lập đọc siêu dữ liệu, không có bộ phân tích tài liệu thật; trong khi phương thức xử lý đạo văn lại tự ý ghi đè trạng thái hồ sơ đăng ký thành bị từ chối bỏ qua thẩm quyền giảng viên và quy trình mô-đun Nộp bài, nhưng may mắn hiện chưa bị gọi từ giao diện web nào.
- **Cảnh báo cấu hình muối bí mật dự phòng**: dịch vụ chứng thực bản quyền đọc muối bí mật từ biến môi trường (`[REDACTED]`) nhưng vẫn giữ giá trị mặc định dự phòng tĩnh khi biến môi trường bị thiếu thay vì dừng an toàn.

**k. Quy tắc nghiệp vụ**
- `BR-G08-10`: Tỷ lệ tương đồng mã nguồn từ 30 phần trăm trở lên bị phân loại thất bại kiểm định liêm chính (ngưỡng kế thừa theo quy chế).
- `BR-G08-11`: Mọi kết quả phân tích tự động chỉ được đóng vai trò bằng chứng tham khảo để giảng viên hoặc hội đồng xem xét; phần mềm kiểm tra tự động không được tự ý hủy bỏ hay từ chối hồ sơ học vụ bỏ qua quyết định của người có thẩm quyền.
- `BR-G08-12`: Lỗi kỹ thuật trong bộ quét hoặc dịch vụ chứng thực phải dẫn đến thất bại giao dịch, tuyệt đối không sinh kết quả sạch giả tạo.

**l. Dữ liệu đầu ra**
- Điểm tương đồng mã nguồn, trạng thái đạt/thất bại, danh sách mã bài nộp trùng khớp và mã băm SHA-256 (từ luồng quét Winnowing lõi).
- Bảng ghi đè điểm giả `0` và đường dẫn lỗi 404 (nếu gọi API giám sát quét mã tuần).

**m. Điều kiện sau**
- Ở tuyến lõi: bảng dấu vân tay mã nguồn lưu tập băm Winnowing của bài nộp; bảng sản phẩm cuối lưu điểm, chi tiết khớp và mã băm; bảng sổ cái bản quyền lưu phong bì chữ ký HMAC.
- Ở tuyến API giám sát tuần: cột điểm đạo văn và cột liên kết báo cáo của báo cáo tuần bất kỳ bị ghi đè dữ liệu giả và đường dẫn hỏng.

**n. Dữ liệu liên quan**
- Bảng `code_fingerprints`: khóa chính `id`, khóa ngoại `submission_id` tham chiếu `submissions(id)`, lưu `fingerprint`, `file_name`.
- Bảng `submissions`: lưu `plagiarism_score`, `plagiarism_status`, `copyright_hash`, `plagiarism_details`, `integrity_report_url`.
- Bảng `copyright_ledger`: lưu `submission_id`, `file_hash`, `digital_signature` (và cột `tsa_token` chưa dùng trong bước này).
- Bảng `weekly_reports` & `enterprise_weekly_reports`: bị điểm cuối API giám sát ghi đè `plagiarism_score` và `integrity_report_url`.
- Bảng `plagiarism_scans_data`: bảng tạm được bộ quét AST cũ tham chiếu nhưng không tồn tại trong lược đồ cơ sở dữ liệu chuẩn `SCHEMA-CANON-V3`.

**o. Mối liên hệ với các chức năng khác**
- Tuyến lõi chạy lồng bên trong quy trình nộp sản phẩm cuối kỳ (`FN-G08-01`) và cung cấp điểm tương đồng hiển thị cho giảng viên khi thẩm định (`FN-G08-02`).
- Tuyến API giám sát được nút quét trên trang nộp bài của sinh viên (`FN-G07-01`) gọi tới.

**p. Kỹ thuật triển khai**
Phân hệ bộc lộ sự chênh lệch rõ rệt giữa phần lõi đã tái cấu trúc và phần thử nghiệm kế thừa: thuật toán Winnowing lõi đã được tách khỏi dịch vụ Drive/AI bên ngoài, nằm gọn trong mô-đun Nộp bài dưới lớp giao dịch khóa và kiểm thử tự động nghiêm ngặt; trong khi tuyến API giám sát sử dụng bộ tách token PHP AST đơn giản nối với chuỗi giả lập và bảng không tồn tại, còn lớp kiểm định tuân thủ cuối kỳ mới chỉ dừng ở mức mã mẫu kiểm tra mảng tham số tĩnh để minh họa quy chế trên dòng lệnh.

**q. Ý nghĩa thực tiễn**
Phần lõi Winnowing cục bộ mang lại năng lực đối sánh mã nguồn nhanh, miễn phí, không phụ thuộc mạng hay API bên thứ ba và lưu vết bản quyền SHA-256 nhất quán; nhưng API giám sát mã nguồn ở báo cáo tuần và lớp kiểm định định dạng cần được đóng hoặc thay thế bằng tích hợp thật với kho lưu trữ và trình phân tích PDF trước khi đưa vào sử dụng.

**r. Trạng thái triển khai**
Đang triển khai hoặc chưa hoàn chỉnh

Phần lõi quét tương đồng mã nguồn Winnowing cục bộ cùng sổ cái chứng thực HMAC chạy bên trong luồng nộp bài cuối kỳ đã hoạt động thật và vượt qua kiểm thử tích hợp; tuy nhiên các thành phần mở rộng của chức năng kiểm định liêm chính và tuân thủ đang hỏng hoặc mới là mã giả lập: điểm cuối API giám sát quét mã báo cáo tuần hiện dùng chuỗi mã nguồn giả lập cố định, dính lỗ hổng IDOR cho phép ghi đè điểm của người khác, truy vấn vào bảng không tồn tại trong lược đồ chuẩn và ghi đường dẫn báo cáo lỗi 404; còn lớp kiểm định tuân thủ định dạng và tự động từ chối hồ sơ mới chỉ là mã thử nghiệm giả lập siêu dữ liệu chưa nối vào hệ thống web.

**s. Bằng chứng mã nguồn**
- Tuyến lõi quét mã và chứng thực bản quyền: `src/modules/Submission/Application/RunCodeIntegrityScan.php` (dòng 1–44), `src/modules/Submission/Infrastructure/CodeIntegrityScan.php` (dòng 1–135; Winnowing k=20, window=4), `src/modules/Submission/Infrastructure/SqlCodeIntegrityRepository.php` (dòng 1–116; lưu và so khớp trên `code_fingerprints`), `src/modules/Submission/Infrastructure/IntegrityScannerAdapter.php` (dòng 47–74), `src/services/CopyrightService.php` (dòng 1–100; dùng muối bí mật `[REDACTED]` kèm giá trị mặc định dự phòng).
- Tuyến API giám sát giả lập và bộ quét AST cũ: `src/api/proctoring/scan_code.php` (dòng 1–92; chỉ check `isLoggedIn()`, không check quyền sở hữu `report_id`; dòng 67 gán cứng `$sourceCode = "MOCK_SOURCE_CODE_FROM_FILE"`; dòng 75 ghi URL 404 `integrity_report.php?id=...`), `src/student/submissions.php` (dòng 659–672 gọi `scan_code.php` và lỗi `escapeHtml`), `src/services/CodePlagiarismScanner.php` (dòng 1–115; dòng 91 truy vấn bảng không tồn tại `plagiarism_scans_data`), `src/includes/helpers/ASTHelper.php` (dòng 1–62).
- Tuyến kiểm định tuân thủ giả lập: `src/services/ComplianceFinalChecker.php` (dòng 1–66; dòng 34–47 tự cập nhật `registrations.status = 'rejected'`; dòng 50–65 giả lập đọc siêu dữ liệu `font_name`, `page_size`), `src/tests/test_compliance_rules.php` (dòng 1–72), `src/tests/test_internship_full_flow.php` (dòng 84).
- Kiểm thử liên quan khác: `src/tests/test_submission_module.php` (Phần 5 và Phần 7), `src/tests/test_p1_security.php` (dòng 209 kiểm tra log lỗi `scan_code.php`).

---

## Tổng kết Nhóm 08 và Sai lệch Tài liệu ↔ Mã nguồn

### 1. Bảng tổng kết trạng thái triển khai Nhóm 08

| STT | Mã chức năng | Tên chức năng | Trạng thái triển khai | Tỷ trọng mức độ hoàn thiện |
| --- | --- | --- | --- | --- |
| 1 | `FN-G08-01` | Sinh viên nộp báo cáo và sản phẩm cuối kỳ | Đã triển khai nhưng còn hạn chế | Nộp đồ án/thực tập & kiểm định ZIP chạy tốt; thực tập thiếu khóa bảo vệ, đồ án lỗi JS, nhãn Gemini/TSA gây hiểu nhầm |
| 2 | `FN-G08-02` | Giảng viên thẩm định sản phẩm cuối và Quản trị xử lý ngoại lệ nộp muộn | Đã triển khai nhưng còn hạn chế | GV duyệt cuối đồ án và quản trị gia hạn/hủy muộn đã hoạt động (lưu `outline_deadline_reg_*` tại `system_settings`, xác minh `P1-SCHEMA-DB` PASS); vẫn còn hạn chế về nhánh B2B và ép hiển thị 0.0% |
| 3 | `FN-G08-03` | Lưu trữ, phân quyền và tải tệp an toàn qua Proxy | Đã triển khai nhưng còn hạn chế | `proxy_download.php` và AEAD v2 hoạt động tốt cho từng nhánh; `download.php` chặn `local://` và truy vấn sai `enterprises.user_id` |
| 4 | `FN-G08-04` | Kiểm tra liêm chính mã nguồn và kiểm định tuân thủ sản phẩm cuối | Đang triển khai hoặc chưa hoàn chỉnh | Lõi Winnowing hoạt động thật ở `FN-G08-01`; `api/proctoring/scan_code.php` dùng chuỗi mock/IDOR/404 và `ComplianceFinalChecker` mới là mã giả lập |

Tổng số chức năng Nhóm 08: **4 chức năng** (`0` Đã triển khai và có bằng chứng hoạt động; `3` Đã triển khai nhưng còn hạn chế; `1` Đang triển khai hoặc chưa hoàn chỉnh).

### 2. Bảng sai lệch giữa Tài liệu hiện có và Mã nguồn thực tế

| Hạng mục đối chiếu | Khẳng định trong Tài liệu báo cáo / kiểm toán | Thực tế quan sát trực tiếp trong Mã nguồn | Phân loại sai lệch |
| --- | --- | --- | --- |
| `UC-SUB-07` (`USE_CASE_REGISTRY.md`) | Đánh dấu `admin/late_submissions.php` ở trạng thái `IMPLEMENTED` | Đã sửa `SubmissionBridge.php`, `late_submissions.php` và `my-registration.php` để lưu/đọc `outline_deadline_reg_*` trong `system_settings` và nối `LEFT JOIN topics` (xác minh `P1-SCHEMA-DB` PASS); lưu ý vẫn còn thiếu tách hẳn thành Use Case riêng ở tầng Ứng dụng | Đã khắc phục lỗi crash SQL (P1), còn tồn đọng lớp kiến trúc |
| Nhãn UI trên `final-submission.php` vs Thực tế kỹ thuật | Giao diện hiển thị `"Gemini AST Verified"` và `"Powered by Gemini AI & TSA"` | Quá trình nộp cuối sử dụng thuật toán Winnowing cục bộ (`CodeIntegrityScan.php`) và chữ ký HMAC-SHA256 nội bộ (`CopyrightService.php`), hoàn toàn không gọi Gemini AI hay cấp phát dấu thời gian TSA | Nhãn giao diện phóng đại công nghệ |
| `AUD-BE-03`, `AUD-DB-01`, `AUD-FE-03`, `AUD-SEC-16` (`11-ISSUE-REGISTRY.md`) | Báo cáo lỗi mock `scan_code.php`, sai cột ở `download.php` & `SubmissionBridge`, thiếu `escapeHtml()` ở `final-submission.php`, thiếu `checkLogin()` ở `proxy_download.php` | Toàn bộ các lỗi đã liệt kê vẫn tồn tại nguyên vẹn trong mã nguồn tại thời điểm khảo sát; riêng `download.php:51` còn từ chối token trỏ `local://` của mô-đun Submission mới | Vấn đề kiểm toán vẫn còn hiệu lực và bổ sung bất đồng bộ lưu trữ cục bộ |
| `AUD-ARCH-14` (`11-ISSUE-REGISTRY.md`) | Đánh giá `ComplianceFinalChecker` là "loaded-gun" tự `UPDATE registrations SET status='rejected'` và giả lập đọc metadata | Xác nhận đúng `ComplianceFinalChecker.php:34-65` chưa có điểm gọi nào trên giao diện web (chỉ chạy trong `test_compliance_rules.php` và `test_internship_full_flow.php`) | Trùng khớp giữa kiểm toán và mã nguồn |
