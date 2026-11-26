# Hệ Thống Yêu Cầu Chức Năng (Functional Requirements)

Tài liệu này chuẩn hóa toàn bộ **97 yêu cầu chức năng (`FR-G01-01` đến `FR-G20-05`)** tương ứng 1-đối-1 với 97 chức năng đã khảo sát, gắn kết đầy đủ tới Use Case chuẩn hóa, quy tắc nghiệp vụ `BR-*`, phân loại kiến trúc và trạng thái đáp ứng thực chứng trong hệ thống.

## 1. Quy ước đánh mã, phân loại và mức ưu tiên

- **Cấu trúc mã:** `FR-Gxx-yy`, ánh xạ trực tiếp tới chức năng `FN-Gxx-yy`.
- **Mức ưu tiên (MoSCoW học thuật):** `Cốt lõi (Bắt buộc)` đối với các quy trình Academic Core (`SCHOOL_AUTHORITATIVE`); `Hỗ trợ ra quyết định` đối với AI/DDSS (`AI_SUGGESTED`, chỉ mang tính tham khảo và không thay thế thẩm quyền quyết định học vụ); `Xác thực hậu kiểm` đối với phân hệ Trust/Blockchain (`VERIFICATION_ONLY`); `Vận hành` đối với tác vụ hạ tầng, thông báo, thống kê và phụ trợ (`Vận hành / Truyền thông`).

## 2.1. Nhóm 01: Xác thực và Quản lý tài khoản

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G01-01` | Hệ thống phải cho phép người dùng nội bộ và đối tác xác thực danh tính bằng tài khoản được cấp, tái tạo mã phiên an toàn và định kỳ kiểm tra lại trạng thái tài khoản mỗi 300 giây cho tới khi đăng xuất. | `FN-G01-01` | `UC-ID-01`, `UC-ID-02` | `BR-G01-01`, `BR-G01-02`, `BR-G01-03`, `BR-G01-04`, `BR-G01-05` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G01-02` | Hệ thống phải cho phép doanh nghiệp tự đăng ký tài khoản đối tác với mã số thuế duy nhất qua cơ chế giới hạn tần suất và chỉ cho phép đăng nhập khi liên kết thành viên và hồ sơ doanh nghiệp đã được xác thực hoạt động. | `FN-G01-02` | `UC-ID-06` | `BR-G01-06`, `BR-G01-07`, `BR-G01-08` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G01-03` | Hệ thống phải cho phép người dùng có tài khoản nội bộ thuộc hai tên miền email trường xác thực một lần qua Google SSO (OAuth 2.0) kết hợp kiểm tra reCAPTCHA v3 theo cơ chế đóng an toàn (`fail-closed`). | `FN-G01-03` | `UC-ID-01` | `BR-G01-09`, `BR-G01-10`, `BR-G01-11`, `BR-G01-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G01-04` | Hệ thống phải cho phép người dùng chưa đăng nhập yêu cầu khôi phục và đặt lại mật khẩu qua mã xác thực ngẫu nhiên dùng một lần (lưu băm SHA-256, hiệu lực 1.800 giây) dưới sự bảo vệ của giới hạn tần suất và thông báo chống dò quét email. | `FN-G01-04` | `UC-ID-03` | `BR-G01-13`, `BR-G01-14`, `BR-G01-15`, `BR-G01-16`, `BR-G01-17` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G01-05` | Hệ thống phải cho phép quản trị viên kỹ thuật, quản trị viên và thư ký khoa quản trị tài khoản và phân quyền RBAC 7 vai trò theo đúng phân cấp thẩm quyền, ngăn tự vô hiệu hóa và bảo toàn ít nhất một quản trị viên cấp cao hoạt động. | `FN-G01-05` | `UC-ID-07` | `BR-G01-18`, `BR-G01-19`, `BR-G01-20`, `BR-G01-21` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G01-06` | Hệ thống phải cho phép người dùng đã đăng nhập cập nhật thông tin liên hệ, đổi mật khẩu theo kiểm tra bảo mật và bảo đảm hồ sơ cá nhân sinh viên (`SELF_DECLARED`) tách biệt hoàn toàn với Hồ sơ học thuật điện tử (E-Profile). | `FN-G01-06` | `UC-ID-05` | `BR-G01-22`, `BR-G01-23`, `BR-G01-24` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.2. Nhóm 02: Quản lý học vụ

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G02-01` | Hệ thống phải cho phép quản trị viên và thư ký khoa thiết lập, đóng/mở đợt đăng ký theo học kỳ chuẩn (`end_date > start_date`), đồng bộ mốc hạn nộp mặc định và ngăn xóa vật lý đợt đã phát sinh đăng ký. | `FN-G02-01` | `UC-ACA-01` | `BR-G02-01`, `BR-G02-02`, `BR-G02-03`, `BR-G02-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G02-02` | Hệ thống phải cho phép cán bộ quản lý học vụ quản trị danh sách sinh viên, nhập dữ liệu đầu vào và thẩm định điều kiện tham gia Khóa luận tốt nghiệp hoặc Thực tập tốt nghiệp theo ngưỡng quy định. | `FN-G02-02` | `UC-ACA-03` | `BR-G02-05`, `BR-G02-06`, `BR-G02-07` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G02-03` | Hệ thống phải cho phép trưởng khoa và quản trị viên quản lý hồ sơ giảng viên, cập nhật định mức hướng dẫn trong ngưỡng `[0, 50]` và theo dõi tải hướng dẫn hiện tại của từng giảng viên. | `FN-G02-03` | `UC-ACA-02` | `BR-G02-08`, `BR-G02-09`, `BR-G02-10` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G02-04` | Hệ thống phải cho phép sinh viên gửi yêu cầu ngoại lệ kèm lý do, minh chứng và cho phép trưởng khoa phê duyệt hoặc từ chối nguyên tử (khóa hàng `FOR UPDATE`, đồng bộ `thesis_eligible` và ghi nhật ký kiểm toán). | `FN-G02-04` | `UC-ACA-04` | `BR-G02-11`, `BR-G02-12`, `BR-G02-13` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G02-05` | Hệ thống phải cho phép quản trị viên phát hành biểu mẫu, tài liệu hành chính theo mẫu chuẩn và hỗ trợ giảng viên, sinh viên tra cứu, soạn thảo và ký xác nhận tài liệu học vụ hợp lệ. | `FN-G02-05` | `UC-ACA-06` | `BR-G02-14`, `BR-G02-15`, `BR-G02-16`, `BR-G02-17` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G02-06` | Hệ thống phải hỗ trợ đồng bộ dữ liệu sinh viên, giảng viên và đề tài từ hệ thống ERP theo lô qua giao diện quản trị và API có khóa chống trùng lặp (`idempotency`) và xác thực hợp lệ. | `FN-G02-06` | `UC-ACA-05` | `BR-G02-18`, `BR-G02-19`, `BR-G02-20` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |

## 2.3. Nhóm 03: Quản lý đề tài

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G03-01` | Hệ thống phải cho phép giảng viên và quản trị viên khởi tạo, chỉnh sửa, đóng/mở và xóa mềm đề tài theo phạm vi sở hữu hợp lệ gắn với thông tin chi tiết và chỉ tiêu tiếp nhận. | `FN-G03-01` | `UC-TOP-03` | `BR-G03-01`, `BR-G03-02`, `BR-G03-03` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G03-02` | Hệ thống phải cho phép sinh viên đủ điều kiện đề xuất đề tài cá nhân mới gắn với giảng viên hướng dẫn dự kiến trong thời hạn đợt đăng ký để chờ xét duyệt học vụ. | `FN-G03-02` | `UC-TOP-04` | `BR-G03-04`, `BR-G03-05`, `BR-G03-06` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G03-03` | Hệ thống phải cho phép sinh viên tìm kiếm, lọc và xem chi tiết danh mục đề tài nội bộ và doanh nghiệp đang mở, đã duyệt đồng thời tự động giới hạn loại hình theo điều kiện học vụ hoặc ngoại lệ đã duyệt. | `FN-G03-03` | `UC-TOP-01` | `BR-G03-07`, `BR-G03-08`, `BR-G03-09` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G03-04` | Hệ thống phải cho phép trưởng khoa và cán bộ quản lý thẩm định, phê duyệt hoặc từ chối đơn lẻ và hàng loạt các đề tài đang chờ duyệt kèm lý do phản hồi rõ ràng. | `FN-G03-04` | `UC-TOP-05` | `BR-G03-10`, `BR-G03-11`, `BR-G03-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G03-05` | Hệ thống phải cho phép trưởng khoa và quản trị viên kiểm tra độ trùng lặp ngữ nghĩa và đánh giá chất lượng mô tả đề tài nhằm hỗ trợ quyết định kiểm duyệt chuyên môn. | `FN-G03-05` | `UC-TOP-08` | `BR-G03-13`, `BR-G03-14`, `BR-G03-15` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G03-06` | Hệ thống phải cho phép sinh viên gửi yêu cầu chỉnh sửa nội dung đề tài hoặc xin chuyển đổi đề tài/giảng viên hướng dẫn để giảng viên liên quan và trưởng khoa xét duyệt theo quy trình kiểm soát chỉ tiêu. | `FN-G03-06` | `UC-TOP-06`, `UC-TOP-07` | `BR-G03-16`, `BR-G03-17`, `BR-G03-18` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.4. Nhóm 04: Đăng ký và phân bổ đề tài

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G04-01` | Hệ thống phải cho phép sinh viên đăng ký nguyện vọng đề tài với cơ chế bảo vệ CSRF và khóa giao dịch chống vượt chỉ tiêu đề tài (`max_slots`), đồng thời theo dõi trạng thái hồ sơ đăng ký. | `FN-G04-01` | `UC-REG-01` | `BR-G04-01`, `BR-G04-02`, `BR-G04-03`, `BR-G04-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G04-02` | Hệ thống phải cho phép giảng viên hướng dẫn xét duyệt hoặc từ chối trực tiếp hồ sơ đăng ký của sinh viên qua POST có kiểm tra CSRF, ràng buộc khóa hàng chống vượt định mức hướng dẫn và ghi nhận thời điểm duyệt. | `FN-G04-02` | `UC-REG-03` | `BR-G04-05`, `BR-G04-06`, `BR-G04-07` | SCHOOL_AUTHORITATIVE | Đã triển khai và có bằng chứng hoạt động |
| `FR-G04-03` | Hệ thống phải cho phép quản trị viên và trưởng khoa giám sát danh sách đăng ký toàn khoa, ghi nhận thời điểm bắt đầu thực hiện, điều chuyển người hướng dẫn và kết thúc hướng dẫn kèm nhật ký kiểm toán. | `FN-G04-03` | `UC-REG-06` | `BR-G04-08`, `BR-G04-09`, `BR-G04-10` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G04-04` | Hệ thống phải cho phép quản trị viên hoặc tác vụ định kỳ chạy phân bổ tự động ổn định theo thuật toán Gale–Shapley và cơ chế xử lý trễ hạn sau khi đóng đợt đăng ký dưới sự kiểm soát chỉ tiêu. | `FN-G04-04` | `UC-REG-05` | `BR-G04-11`, `BR-G04-12`, `BR-G04-13` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G04-05` | Hệ thống phải cho phép sinh viên gửi yêu cầu hủy đăng ký đề tài và cho phép quản trị viên phê duyệt hoặc từ chối hủy với xác thực CSRF ở cả hai đầu và giải phóng chỉ tiêu đề tài khi duyệt. | `FN-G04-05` | `UC-REG-04` | `BR-G04-14`, `BR-G04-15`, `BR-G04-16` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.5. Nhóm 05: Quản lý Thực tập Doanh nghiệp

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G05-01` | Hệ thống phải cho phép quản trị viên và trưởng khoa quản trị, xác thực pháp nhân doanh nghiệp, gán nhân sự đại diện hợp lệ và cho phép doanh nghiệp cập nhật hồ sơ đơn vị kèm nhật ký kiểm toán. | `FN-G05-01` | `UC-ENT-01` | `BR-G05-01`, `BR-G05-02`, `BR-G05-03`, `BR-G05-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G05-02` | Hệ thống phải cho phép doanh nghiệp đã xác thực đăng, chỉnh sửa, đóng/mở tin tuyển dụng vị trí thực tập và hỗ trợ khoa kiểm duyệt nội dung tin tuyển dụng trước khi công bố. | `FN-G05-02` | `UC-ENT-02` | `BR-G05-05`, `BR-G05-06`, `BR-G05-07`, `BR-G05-08` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G05-03` | Hệ thống phải cho phép sinh viên ứng tuyển vị trí thực tập doanh nghiệp theo quy trình kiểm tra điều kiện và cho phép doanh nghiệp xem xét, chấp nhận hoặc từ chối hồ sơ ứng viên. | `FN-G05-03` | `UC-ENT-03` | `BR-G05-09`, `BR-G05-10`, `BR-G05-11`, `BR-G05-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G05-04` | Hệ thống phải cho phép cấp phát, quản lý, in giấy giới thiệu thực tập có hiệu lực theo đợt kèm mã QR ngoại tuyến và cho phép bên thứ ba xác minh tính hợp lệ qua mã băm không PII. | `FN-G05-04` | `UC-REG-08`, `UC-OPS-09` | `BR-G05-13`, `BR-G05-14`, `BR-G05-15`, `BR-G05-16` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G05-05` | Hệ thống phải hỗ trợ doanh nghiệp quét mã QR xác nhận tiếp nhận sinh viên, ghi nhận điểm danh định kỳ tại đơn vị và cho phép nhà trường giám sát trạng thái thực tập thực tế. | `FN-G05-05` | `UC-ENT-04` | `BR-G05-17`, `BR-G05-18`, `BR-G05-19` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G05-06` | Hệ thống phải cho phép sinh viên gửi yêu cầu chuyển đơn vị thực tập kèm khảo sát thôi việc trong thời hạn cho phép và cho phép giảng viên thực hiện đình chỉ thực tập khi có vi phạm. | `FN-G05-06` | `UC-REG-07` | `BR-G05-20`, `BR-G05-21`, `BR-G05-22` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G05-07` | Hệ thống phải cho phép doanh nghiệp chấm điểm và ký xác nhận kết quả thực tập (kèm tải con dấu), đồng thời cho phép sinh viên gửi đánh giá phản hồi chiều ngược về đơn vị thực tập. | `FN-G05-07` | `UC-ENT-06`, `UC-ENT-08` | `BR-G05-23`, `BR-G05-24`, `BR-G05-25` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G05-08` | Hệ thống phải hỗ trợ gợi ý danh sách sinh viên tự nguyện mở hồ sơ (Opt-in) phù hợp với nhu cầu tuyển dụng của doanh nghiệp (AI Talent Hunter) với vai trò tham khảo, không cấu thành đánh giá học thuật. | `FN-G05-08` | `UC-ENT-10` | `BR-G05-26`, `BR-G05-27`, `BR-G05-28` | AI_SUGGESTED | Đang triển khai hoặc chưa hoàn chỉnh |

## 2.6. Nhóm 06: Quản lý Đề cương

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G06-01` | Hệ thống phải cho phép sinh viên có đăng ký hợp lệ nộp tệp đề cương chi tiết, đồng thời cấp biên nhận nguyên tử gắn mã băm toàn vẹn (`SHA-256`) và nhật ký nộp bài. | `FN-G06-01` | `UC-SUB-01` | `BR-G06-01`, `BR-G06-02`, `BR-G06-03`, `BR-G06-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G06-02` | Hệ thống phải tự động quét tính toàn vẹn nội dung đề cương khi nộp và cho phép cán bộ quản lý hoặc giảng viên kích hoạt tái quét trùng lặp đối chiếu với kho đề cương hiện hữu. | `FN-G06-02` | `UC-SUB-01` | `BR-G06-05`, `BR-G06-06`, `BR-G06-07`, `BR-G06-08` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G06-03` | Hệ thống phải cho phép giảng viên hướng dẫn trực tiếp (hoặc trưởng khoa thẩm định thay thế) xác nhận toàn vẹn thủ công khi cần và phê duyệt hoặc yêu cầu chỉnh sửa đề cương không vượt giới hạn quyền. | `FN-G06-03` | `UC-SUB-03` | `BR-G06-09`, `BR-G06-10`, `BR-G06-11`, `BR-G06-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.7. Nhóm 07: Quản lý Tiến độ Thực hiện

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G07-01` | Hệ thống phải tự động khởi tạo khung tuần tiến độ khi duyệt đăng ký và cho phép sinh viên nộp nhật ký, báo cáo tiến độ hàng tuần kèm tệp minh chứng tương ứng với loại hình khóa luận hoặc thực tập. | `FN-G07-01` | `UC-SUB-02` | `BR-G07-01`, `BR-G07-02`, `BR-G07-03`, `BR-G07-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G07-02` | Hệ thống phải cho phép giảng viên hướng dẫn và mentor doanh nghiệp xem chi tiết nhật ký tuần, gửi nhận xét phản hồi chuyên môn và xác nhận hoàn thành tuần thực hiện cho sinh viên thuộc phạm vi phụ trách. | `FN-G07-02` | `UC-SUB-04` | `BR-G07-05`, `BR-G07-06`, `BR-G07-07` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G07-03` | Hệ thống phải hỗ trợ tác vụ định kỳ qua CLI rà soát sinh viên trễ hạn nộp báo cáo tuần quá 7 ngày để phát hành thông báo nhắc nhở, đồng thời tự động tổng hợp dữ liệu nhật ký theo đợt. | `FN-G07-03` | `UC-SUB-08` | `BR-G07-08`, `BR-G07-09` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G07-04` | Hệ thống phải hỗ trợ tính toán chỉ số sức khỏe tiến độ đồ án dựa trên lịch sử nộp báo cáo và nhận diện sớm tín hiệu rủi ro chậm tiến độ ở mức tư vấn tham khảo, không kết luận hay chẩn đoán tâm lý. | `FN-G07-04` | `UC-AI-04` | `BR-G07-10`, `BR-G07-11`, `BR-G07-12` | AI_SUGGESTED | Đang triển khai hoặc chưa hoàn chỉnh |

## 2.8. Nhóm 08: Quản lý Báo cáo và Sản phẩm

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G08-01` | Hệ thống phải cho phép sinh viên nộp báo cáo tổng kết và tệp sản phẩm cuối kỳ trước thời hạn quy định kèm kiểm tra định dạng, mã băm toàn vẹn và ghi nhận phiên bản nộp cuối cùng. | `FN-G08-01` | `UC-SUB-05` | `BR-G08-01`, `BR-G08-02`, `BR-G08-03` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G08-02` | Hệ thống phải cho phép giảng viên thẩm định báo cáo sản phẩm cuối kỳ và cho phép quản trị viên xử lý ngoại lệ nộp muộn hoặc gia hạn hạn nộp trên đúng cấu trúc dữ liệu hợp lệ. | `FN-G08-02` | `UC-SUB-07` | `BR-G08-04`, `BR-G08-05`, `BR-G08-06` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G08-03` | Hệ thống phải lưu trữ tập trung tệp học thuật ngoài vùng truy cập trực tiếp và chỉ cho phép tải xuống thông qua cổng proxy trung gian có kiểm tra quyền sở hữu tài liệu theo từng vai trò. | `FN-G08-03` | `UC-SUB-09` | `BR-G08-07`, `BR-G08-08`, `BR-G08-09` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G08-04` | Hệ thống phải tự động kiểm tra liêm chính mã nguồn nộp cuối kỳ và đối chiếu bộ tiêu chí tuân thủ hoàn tất quy trình học vụ nhằm cung cấp dữ liệu tham chiếu cho bước thẩm định bảo vệ. | `FN-G08-04` | `UC-SUB-05` | `BR-G08-10`, `BR-G08-11`, `BR-G08-12` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |

## 2.9. Nhóm 09: Hỗ trợ hướng dẫn sinh viên

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G09-01` | Hệ thống phải cho phép sinh viên gửi yêu cầu liên hệ hỗ trợ giảng viên, đánh giá mức độ hữu ích sau trao đổi và kích hoạt ca leo thang lên cấp khoa khi yêu cầu quá hạn hoặc không được phản hồi thỏa đáng. | `FN-G09-01` | `UC-SUP-01` | `BR-G09-01`, `BR-G09-02`, `BR-G09-03`, `BR-G09-04` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G09-02` | Hệ thống phải cho phép giảng viên tiếp nhận danh sách yêu cầu hỗ trợ thuộc sinh viên mình hướng dẫn, phản hồi đúng hạn SLA và gửi bản giải trình chuyên môn cho các ca leo thang liên quan. | `FN-G09-02` | `UC-SUP-02` | `BR-G09-05`, `BR-G09-06` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G09-03` | Hệ thống phải cho phép trưởng khoa theo dõi tổng quan các ca hỗ trợ leo thang, phân công cán bộ xử lý hoặc thay đổi giảng viên điều phối và ban hành quyết định đóng ca kèm bảo vệ CSRF và kiểm soát IDOR. | `FN-G09-03` | `UC-SUP-03` | `BR-G09-07`, `BR-G09-08` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.10. Nhóm 10: Quản lý hội đồng và lịch bảo vệ

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G10-01` | Hệ thống phải cho phép quản trị viên và thư ký khoa rà soát điều kiện bảo vệ hành chính, xác nhận tiếp nhận bản mềm/bản cứng đơn lẻ hoặc hàng loạt và ghi nhận trạng thái đủ điều kiện ra hội đồng. | `FN-G10-01` | `UC-DEF-01` | `BR-G10-01`, `BR-G10-02` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G10-02` | Hệ thống phải cho phép quản trị viên hoặc thư ký khoa thành lập hội đồng bảo vệ đủ cơ cấu vai trò quy định (không trùng xung đột hướng dẫn) để trưởng khoa thẩm định thành phần trước khi xếp lịch. | `FN-G10-02` | `UC-DEF-02` | `BR-G10-03`, `BR-G10-04`, `BR-G10-05` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G10-03` | Hệ thống phải cho phép lập lịch bảo vệ tự động kiểm tra ràng buộc (chống trùng giảng viên, phòng thi, khung giờ) kết hợp điều phối thủ công trong giao dịch khóa hàng để tránh xung đột lịch. | `FN-G10-03` | `UC-DEF-04` | `BR-G10-06`, `BR-G10-07`, `BR-G10-08`, `BR-G10-09` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G10-04` | Hệ thống phải cho phép trưởng khoa phê duyệt nghị quyết lịch bảo vệ và phát hành mã phê duyệt chính thức làm điều kiện mở khóa công bố lịch cho hội đồng và sinh viên. | `FN-G10-04` | `UC-DEF-05` | `BR-G10-10`, `BR-G10-11`, `BR-G10-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G10-05` | Hệ thống phải cho phép công bố lịch bảo vệ đã phê duyệt cho sinh viên và thành viên hội đồng tra cứu, đồng thời cho phép thư ký hội đồng tạo, lưu trữ và tải xuống biên bản bảo vệ có kiểm soát quyền. | `FN-G10-05` | `UC-DEF-06` | `BR-G10-13`, `BR-G10-14` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.11. Nhóm 11: Quản lý đánh giá và kết quả

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G11-01` | Hệ thống phải cho phép giảng viên hướng dẫn, phản biện và thành viên hội đồng nhập, lưu nháp và gửi điểm kèm nhận xét theo rubric đa nguồn và quy tắc kiểm tra độ lệch điểm giữa các người chấm. | `FN-G11-01` | `UC-EVA-01` | `BR-G11-01`, `BR-G11-02`, `BR-G11-03` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G11-02` | Hệ thống phải cho phép doanh nghiệp ký xác nhận phiếu đánh giá thực tập bằng chữ ký số và hỗ trợ khoa xác minh tính toàn vẹn của phiếu đánh giá doanh nghiệp trước khi đưa vào tổng hợp điểm. | `FN-G11-02` | `UC-ENT-06` | `BR-G11-04`, `BR-G11-05` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G11-03` | Hệ thống phải cho phép trưởng khoa và quản trị viên tổng hợp điểm thành phần theo trọng số, xử lý đánh dấu kỷ luật học thuật và chốt khóa bảng điểm chính thức ngăn sửa đổi trái phép. | `FN-G11-03` | `UC-EVA-02` | `BR-G11-06`, `BR-G11-07` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G11-04` | Hệ thống phải cho phép giảng viên gửi yêu cầu mở khóa bảng điểm sau khi chốt kèm lý do hợp lệ và chỉ cho phép quản trị viên hoặc trưởng khoa phê duyệt mở khóa kèm dấu vết kiểm toán. | `FN-G11-04` | `UC-EVA-07` | `BR-G11-08` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G11-05` | Hệ thống phải cho phép sinh viên tra cứu bảng điểm thành phần, điểm tổng kết, nhận xét hội đồng sau khi công bố và gửi đơn khiếu nại, phúc khảo kết quả đánh giá tới cấp có thẩm quyền giải quyết. | `FN-G11-05` | `UC-EVA-03`, `UC-EVA-04` | `BR-G11-09`, `BR-G11-10`, `BR-G11-11` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.12. Nhóm 12: Quản lý sau bảo vệ

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G12-01` | Hệ thống phải cho phép sinh viên nộp bản chỉnh sửa luận văn sau bảo vệ và hỗ trợ giảng viên, hội đồng hoặc quản trị viên thẩm định xác nhận hoàn thành yêu cầu chỉnh sửa. | `FN-G12-01` | `UC-EVA-06` | `BR-G12-01`, `BR-G12-02`, `BR-G12-03` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G12-02` | Hệ thống phải cho phép sinh viên nộp minh chứng hoàn thành nghĩa vụ sau bảo vệ (thành phần TP3) và theo dõi trạng thái xác nhận tiếp nhận hồ sơ lưu trữ. | `FN-G12-02` | `UC-EVA-08` | `BR-G12-04`, `BR-G12-05` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G12-03` | Hệ thống phải cho phép cán bộ có thẩm quyền chốt hoàn tất đánh giá đồ án/khóa luận, qua đó kích hoạt hậu kiểm chuỗi tin cậy (ký số, dấu thời gian) và cấp chứng nhận hoàn thành chính thức. | `FN-G12-03` | `UC-EVA-09` | `BR-G12-06`, `BR-G12-07`, `BR-G12-08`, `BR-G12-09` | SCHOOL_AUTHORITATIVE | Đã triển khai và có bằng chứng hoạt động |

## 2.13. Nhóm 13: Hồ sơ học thuật điện tử (E-Profile)

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G13-01` | Hệ thống phải tổng hợp mô hình đọc Hồ sơ học thuật điện tử (`E-Profile`) chỉ từ các sự kiện và kết quả học thuật đã chốt chính thức của nhà trường, áp dụng nghiêm ngặt phạm vi phân quyền theo vai trò. | `FN-G13-01` | `UC-EPR-01` | `BR-G13-01`, `BR-G13-02`, `BR-G13-03`, `BR-G13-04` | SCHOOL_AUTHORITATIVE | Đã triển khai và có bằng chứng hoạt động |
| `FR-G13-02` | Hệ thống phải cho phép sinh viên, giảng viên, trưởng khoa và quản trị viên tra cứu, hiển thị giao diện phân tầng và xuất bản in Hồ sơ học thuật điện tử với nhãn nguồn gốc dữ liệu minh bạch. | `FN-G13-02` | `UC-EPR-01` | `BR-G13-05`, `BR-G13-06` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G13-03` | Hệ thống phải cho phép người dùng công khai xác thực Hồ sơ học thuật điện tử và chứng nhận hoàn tất học thuật theo mã xác thực hợp lệ mà không lộ dữ liệu cá nhân nhạy cảm trái phép. | `FN-G13-03` | `UC-EPR-02` | `BR-G13-07`, `BR-G13-08`, `BR-G13-09` | SCHOOL_AUTHORITATIVE | Đã triển khai và có bằng chứng hoạt động |
| `FR-G13-04` | Hệ thống phải bảo đảm ranh giới cách ly giữa hồ sơ cá nhân tự khai báo với E-Profile và cho phép sinh viên chủ động bật/tắt cơ chế chia sẻ hồ sơ ứng viên tự nguyện (`Opt-in`) cho doanh nghiệp. | `FN-G13-04` | `UC-EPR-03` | `BR-G13-10`, `BR-G13-11`, `BR-G13-12` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |

## 2.14. Nhóm 14: Trí tuệ nhân tạo – Academic Intelligence

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G14-01` | Hệ thống phải thực hiện khử thông tin định danh cá nhân (PII) theo chính sách AI trước khi sinh vector biểu diễn văn bản và lập chỉ mục vào cơ sở dữ liệu vector Qdrant phục vụ truy hồi ngữ nghĩa. | `FN-G14-01` | `UC-AI-01` | `BR-G14-01`, `BR-G14-02`, `BR-G14-03` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |
| `FR-G14-02` | Hệ thống phải cho phép người dùng tìm kiếm ngữ nghĩa và truy hồi lai (`BM25`–`Semantic`) các đề tài được ủy quyền xem theo vai trò, giới hạn phạm vi dữ liệu và gắn nhãn tư vấn hỗ trợ. | `FN-G14-02` | `UC-AI-02` | `BR-G14-04`, `BR-G14-05`, `BR-G14-06` | AI_SUGGESTED | Đã triển khai và có bằng chứng hoạt động |
| `FR-G14-03` | Hệ thống phải cung cấp gợi ý đề tài phù hợp năng lực tự khai báo và điểm tương hợp tham khảo kèm giải thích lý do ở mức hỗ trợ quyết định, không tự động gán hay thay thế xét duyệt học vụ. | `FN-G14-03` | `UC-AI-03` | `BR-G14-07`, `BR-G14-08`, `BR-G14-09` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |
| `FR-G14-04` | Hệ thống phải hỗ trợ phân tích chỉ số sức khỏe tiến độ thực hiện và phát hiện sớm tín hiệu rủi ro học thuật ở mức cảnh báo tham khảo, tuyệt đối không đưa ra chẩn đoán tâm lý hay kết luận kỷ luật. | `FN-G14-04` | `UC-AI-04` | `BR-G14-10`, `BR-G14-11` | AI_SUGGESTED | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G14-05` | Hệ thống phải cho phép người dùng gửi phản hồi hữu ích/không hữu ích đối với gợi ý AI và ghi nhận telemetry hiệu năng, độ trễ và chi phí mô hình phục vụ theo dõi chất lượng gợi ý. | `FN-G14-05` | `UC-AI-03` | `BR-G14-12`, `BR-G14-13` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |

## 2.15. Nhóm 15: Hệ hỗ trợ ra quyết định – DDSS

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G15-01` | Hệ thống phải cho phép trưởng khoa và quản trị viên khởi tạo ngữ cảnh điều hành DDSS trên ảnh chụp dữ liệu (`Snapshot`) nhất quán theo từng đợt nhằm hỗ trợ phân tích chiến lược ngoại tuyến với giao dịch chính. | `FN-G15-01` | `UC-DDS-01` | `BR-G15-01`, `BR-G15-02`, `BR-G15-03` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |
| `FR-G15-02` | Hệ thống phải cung cấp phân tích phễu tiến độ thực hiện toàn khoa và cảnh báo sớm nguy cơ trễ hạn học vụ theo từng giai đoạn để trưởng khoa chủ động điều phối hỗ trợ. | `FN-G15-02` | `UC-DDS-02` | `BR-G15-04`, `BR-G15-05`, `BR-G15-06` | AI_SUGGESTED | Đã triển khai và có bằng chứng hoạt động |
| `FR-G15-03` | Hệ thống phải hỗ trợ phân tích phân bố tải hướng dẫn của giảng viên và đề xuất ưu tiên điều chỉnh định mức theo bộ chính sách có đánh số phiên bản phục vụ ra quyết định cấp khoa. | `FN-G15-03` | `UC-DDS-02` | `BR-G15-07`, `BR-G15-08` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |
| `FR-G15-04` | Hệ thống phải hỗ trợ gợi ý phương án phân công hội đồng bảo vệ tối ưu dựa trên chuyên môn và ràng buộc xung đột ở vai trò tham vấn quyết định, chờ trưởng khoa xác nhận chính thức. | `FN-G15-04` | `UC-DDS-03` | `BR-G15-09`, `BR-G15-10`, `BR-G15-11`, `BR-G15-12` | AI_SUGGESTED | Đã triển khai và có bằng chứng hoạt động |
| `FR-G15-05` | Hệ thống phải tổng hợp phân tích khoảng trống giữa kỹ năng tự khai báo của sinh viên với yêu cầu đề tài và thị trường doanh nghiệp ở mức thống kê hỗ trợ điều chỉnh đào tạo. | `FN-G15-05` | `UC-DDS-04` | `BR-G15-13`, `BR-G15-14` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |
| `FR-G15-06` | Hệ thống phải cho phép trưởng khoa chạy mô phỏng kịch bản `What-If`, hiển thị bảng điều hành quản trị trực quan không giả mạo số liệu và xuất báo cáo DDSS phục vụ họp hội đồng khoa. | `FN-G15-06` | `UC-DDS-05` | `BR-G15-15`, `BR-G15-16`, `BR-G15-17` | AI_SUGGESTED | Đã triển khai nhưng còn hạn chế |

## 2.16. Nhóm 16: Xác thực học thuật và Blockchain

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G16-01` | Hệ thống phải chuẩn hóa sự kiện và dữ liệu chứng chỉ theo JSON chính tắc chuẩn RFC 8785 (JCS) và ký số Ed25519 hoàn toàn hậu kiểm sau khi dữ liệu học thuật đã chốt chính thức. | `FN-G16-01` | `UC-TRU-01` | `BR-G16-01`, `BR-G16-02` | VERIFICATION_ONLY | Đã triển khai và có bằng chứng hoạt động |
| `FR-G16-02` | Hệ thống phải cho phép xin cấp phát và xác minh dấu thời gian tin cậy chuẩn RFC 3161 (TSA) đối với hàm băm gói sự kiện học thuật đã chốt để chứng minh mốc thời gian tồn tại không phụ thuộc máy chủ cục bộ. | `FN-G16-02` | `UC-TRU-02` | `BR-G16-03`, `BR-G16-04`, `BR-G16-05` | VERIFICATION_ONLY | Đã triển khai nhưng còn hạn chế |
| `FR-G16-03` | Hệ thống phải cho phép phát hành, kích hoạt, thu hồi và quản trị vòng đời chứng chỉ học thuật số chỉ chứa mã băm xác thực và tuyệt đối không lưu dữ liệu cá nhân (PII) lên chuỗi khối công khai. | `FN-G16-03` | `UC-TRU-03` | `BR-G16-06`, `BR-G16-07`, `BR-G16-08` | VERIFICATION_ONLY | Đã triển khai nhưng còn hạn chế |
| `FR-G16-04` | Hệ thống phải hỗ trợ gom lô chứng chỉ thành cây nhị phân Merkle và neo duy nhất gốc Merkle lên hợp đồng thông minh EVM (Ganache / Ethereum Sepolia) kèm trạng thái neo trung thực. | `FN-G16-04` | `UC-TRU-03` | `BR-G16-09`, `BR-G16-10`, `BR-G16-11` | VERIFICATION_ONLY | Đã triển khai và có bằng chứng hoạt động |
| `FR-G16-05` | Hệ thống phải cho phép xuất gói bằng chứng di động (`Portable Proof V1`) và cung cấp cổng xác thực công khai cho phép kiểm chứng chữ ký Ed25519, bằng chứng Merkle và giao dịch EVM độc lập. | `FN-G16-05` | `UC-TRU-04` | `BR-G16-12`, `BR-G16-13`, `BR-G16-14`, `BR-G16-15` | VERIFICATION_ONLY | Đã triển khai và có bằng chứng hoạt động |
| `FR-G16-06` | Hệ thống phải ghi nhận dấu vân tay bản quyền mã nguồn và sản phẩm cuối vào sổ cái sở hữu trí tuệ hậu kiểm (`Proof of Existence`), phân định rõ bản chất phi DRM và không tự động áp đặt chế tài pháp lý. | `FN-G16-06` | `UC-TRU-05` | `BR-G16-16`, `BR-G16-17`, `BR-G16-18` | VERIFICATION_ONLY | Đã triển khai nhưng còn hạn chế |

## 2.17. Nhóm 17: Thông báo và nhắc nhở

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G17-01` | Hệ thống phải cung cấp trung tâm thông báo trong ứng dụng cho phép người dùng đã đăng nhập xem, đánh dấu đã đọc và xóa thông báo cá nhân thuộc quyền sở hữu của mình kèm kiểm soát IDOR và CSRF. | `FN-G17-01` | `UC-OPS-02` | `BR-G17-01`, `BR-G17-02`, `BR-G17-03`, `BR-G17-04` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G17-02` | Hệ thống phải cho phép quản trị viên, thư ký khoa và trưởng khoa soạn thảo và phát hành thông báo chung toàn khoa hoặc theo nhóm đối tượng đợt đăng ký kèm lưu lịch sử thông báo đã gửi. | `FN-G17-02` | `UC-OPS-02` | `BR-G17-05`, `BR-G17-06` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G17-03` | Hệ thống phải hỗ trợ xếp hàng gửi thư điện tử bất đồng bộ (`mail_queue`) và gửi qua máy chủ SMTP bảo mật TLS/SSL qua tiến trình nền CLI được cô lập khỏi giao thức HTTP công khai. | `FN-G17-03` | `UC-OPS-10` | `BR-G17-07`, `BR-G17-08`, `BR-G17-09` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G17-04` | Hệ thống phải tự động kiểm tra mốc hạn nộp đề cương và rà soát khoảng trống nhật ký tuần định kỳ để phát hành thông báo nhắc nhở kèm thư điện tử trong ngưỡng chống lặp 24 giờ. | `FN-G17-04` | `UC-OPS-10` | `BR-G17-10`, `BR-G17-11` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |

## 2.18. Nhóm 18: Thống kê và báo cáo

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G18-01` | Hệ thống phải cung cấp bảng điều khiển tổng quan cho 7 vai trò chỉ hiển thị số liệu thực truy vấn từ cơ sở dữ liệu (hoặc trạng thái chưa có dữ liệu minh bạch) cùng cơ chế làm mới dữ liệu hợp lệ. | `FN-G18-01` | `UC-OPS-01` | `BR-G18-01`, `BR-G18-02`, `BR-G18-03`, `BR-G18-04` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G18-02` | Hệ thống phải tính toán và tổng hợp các chỉ số KPI học vụ và tỷ lệ hoàn thành theo từng giai đoạn đăng ký, nộp đề cương, bảo vệ và chấm điểm phục vụ theo dõi điều hành. | `FN-G18-02` | `UC-OPS-01` | `BR-G18-05`, `BR-G18-06` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G18-03` | Hệ thống phải cho phép cán bộ quản lý học vụ xuất danh sách sinh viên, kết quả đăng ký và bảng tổng hợp theo định dạng Excel/CSV đúng phạm vi bộ lọc và bảo vệ chống lộ dữ liệu trái phép. | `FN-G18-03` | `UC-OPS-01` | `BR-G18-07`, `BR-G18-08`, `BR-G18-09` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G18-04` | Hệ thống phải hỗ trợ xuất biểu mẫu tổng hợp quy chế BM22, báo cáo tổng hợp đợt bảo vệ và đóng gói tệp tài liệu hàng loạt dạng ZIP/PDF phục vụ lưu trữ hành chính cuối kỳ. | `FN-G18-04` | `UC-OPS-01` | `BR-G18-10`, `BR-G18-11`, `BR-G18-12` | Vận hành / Truyền thông | Đang triển khai hoặc chưa hoàn chỉnh |

## 2.19. Nhóm 19: Quản trị và vận hành

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G19-01` | Hệ thống phải cho phép quản trị viên và thư ký khoa cấu hình tham số vận hành hệ thống (`system_settings`), nạp biến môi trường an toàn và quản lý bàn giao hồ sơ bản mềm/bản cứng theo quy trình bảo vệ CSRF. | `FN-G19-01` | `UC-OPS-03` | `BR-G19-01`, `BR-G19-02` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G19-02` | Hệ thống phải ghi nhận đầy đủ nhật ký kiểm toán thao tác nghiệp vụ, log vận hành JSON Lines có che PII và nhật ký két bảo mật để quản trị viên kỹ thuật tra cứu sự cố gắn mã truy vết. | `FN-G19-02` | `UC-OPS-03` | `BR-G19-03`, `BR-G19-04`, `BR-G19-05` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G19-03` | Hệ thống phải cho phép quản trị viên rà soát tình trạng toàn vẹn tham chiếu dữ liệu đăng ký qua tiện ích CLI và điều hành kiểm tra tương đồng đề cương trên giao diện quản trị ở mức tham khảo hỗ trợ duyệt. | `FN-G19-03` | `UC-OPS-03` | `BR-G19-06`, `BR-G19-07` | Vận hành / Truyền thông | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G19-04` | Hệ thống phải cung cấp điểm cuối kiểm tra trạng thái sẵn sàng (`ready`) và sức sống (`live`) theo chuẩn Health Check mà không làm rò rỉ chi tiết ngoại lệ, chuỗi kết nối hay đường dẫn nội bộ máy chủ. | `FN-G19-04` | `UC-OPS-06` | `BR-G19-08`, `BR-G19-09` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G19-05` | Hệ thống phải cho phép quản trị viên kỹ thuật sao lưu và khôi phục cơ sở dữ liệu an toàn qua CLI (không truyền mật khẩu trên dòng lệnh), đồng thời khóa cứng các thao tác xóa dữ liệu thử nghiệm trên môi trường sản xuất. | `FN-G19-05` | `UC-OPS-07` | `BR-G19-10`, `BR-G19-11`, `BR-G19-12` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |

## 2.20. Nhóm 20: Các chức năng bổ sung được phát hiện

| Mã FR | Phát biểu yêu cầu chức năng | Chức năng nguồn | Use Case | Quy tắc nghiệp vụ áp dụng | Phân loại kiến trúc | Trạng thái đáp ứng |
|---|---|---|---|---|---|---|
| `FR-G20-01` | Hệ thống phải cho phép sinh viên nộp minh chứng thành tích nghiên cứu khoa học trước khi chốt điểm chính thức và quy đổi tự động thành điểm thành phần TP2 (mức cao nhất trong 4 bậc hợp lệ). | `FN-G20-01` | `UC-EXT-01` | `BR-G20-01`, `BR-G20-02`, `BR-G20-03` | SCHOOL_AUTHORITATIVE | Đã triển khai nhưng còn hạn chế |
| `FR-G20-02` | Hệ thống phải lưu trữ dữ liệu phỏng vấn thôi việc và lý do rời đơn vị thực tập chuẩn hóa theo 3 nhóm quy định gắn đầy đủ liên kết sinh viên, doanh nghiệp và hồ sơ thực tập. | `FN-G20-02` | `UC-EXT-02` | `BR-G20-04` | SCHOOL_AUTHORITATIVE | Đang triển khai hoặc chưa hoàn chỉnh |
| `FR-G20-03` | Hệ thống phải cung cấp cổng thông tin công khai giới thiệu hệ thống khi chưa đăng nhập với nội dung minh bạch, không rò rỉ dữ liệu học vụ nội bộ hay định vị sai vai trò tư vấn của AI. | `FN-G20-03` | `UC-EXT-03` | `BR-G20-05` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G20-04` | Hệ thống phải cho phép người dùng đã đăng nhập tìm kiếm toàn cục đa thực thể theo đúng phạm vi vai trò được phép, kết hợp điều hướng SPA an toàn chống chèn mã XSS trên trình duyệt. | `FN-G20-04` | `UC-OPS-04` | `BR-G20-06`, `BR-G20-07` | Vận hành / Truyền thông | Đã triển khai nhưng còn hạn chế |
| `FR-G20-05` | Hệ thống phải cô lập hoàn toàn các công cụ mô phỏng ERP, gieo dữ liệu tổng hợp (tiền tố `SYN-%`) và đo hiệu năng nội bộ khỏi giao thức HTTP công khai và bảo vệ dữ liệu sinh viên thật. | `FN-G20-05` | `UC-EXT-03` | `BR-G20-08`, `BR-G20-09` | Vận hành / Truyền thông | Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm |
