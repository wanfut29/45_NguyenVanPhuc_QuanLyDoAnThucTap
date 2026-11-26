# Nhóm 15: Hệ hỗ trợ ra quyết định – DDSS

Nhóm chức năng này cấu thành phân hệ Hệ hỗ trợ ra quyết định học vụ (DDSS – Decision Support System) dành cho Ban chủ nhiệm khoa, Thư ký khoa và Quản trị viên học vụ. Kiến trúc nghiệp vụ của DDSS tuân thủ ba nguyên tắc cốt lõi: (1) chỉ đọc từ ảnh chụp dữ liệu cô lập nhất quán (Read-Only Snapshot), tuyệt đối không ghi sửa dữ liệu học vụ gốc; (2) mọi đầu ra phân tích, xếp hạng hoặc tối ưu hội đồng chỉ mang tính tham khảo hỗ trợ quyết định (`ADVISORY_ONLY`), phụ thuộc chặt chẽ vào trạng thái phê duyệt pháp lý của bộ chính sách học vụ có phiên bản; và (3) không tự nhận chứng thực chuỗi khối nếu không qua kiểm chứng độc lập từ phân hệ tin cậy.

---

### 8.1. Khởi tạo ngữ cảnh quản trị và đọc ảnh chụp dữ liệu (Snapshot) cô lập nhất quán

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-01`
- Các chức năng con:
  - `FN-G15-01.1`: Nạp sổ đăng bộ ngữ cảnh quản trị từ nguồn ngoài thư mục gốc web kèm kiểm tra quyền tệp và chữ ký số
  - `FN-G15-01.2`: Trích xuất ảnh chụp dữ liệu học vụ nhất quán trong giao dịch cơ sở dữ liệu chỉ đọc cô lập
  - `FN-G15-01.3`: Liệt kê danh mục ngữ cảnh đợt/ngành khả dụng cho giao diện điều hành DDSS

**b. Mô tả chức năng**

Chức năng tiếp nhận yêu cầu khởi tạo ngữ cảnh làm việc của DDSS (đợt đăng ký, học kỳ, đơn vị đào tạo), nạp tệp sổ đăng bộ phạm vi được cấu hình nghiêm ngặt bên ngoài thư mục gốc phục vụ web, xác minh tính toàn vẹn quyền tệp và chữ ký mật mã (bắt buộc trên môi trường sản xuất), sau đó mở giao dịch cơ sở dữ liệu ở mức cô lập lặp lại được chỉ đọc (`REPEATABLE READ, READ ONLY`) để dựng bản ảnh chụp dữ liệu bất biến có định danh băm SHA-256.

**c. Mục đích**

- Đảm bảo các phép tính toán phễu tiến độ, tải hướng dẫn, phân công hội đồng và mô phỏng What-If trong cùng một phiên phân tích nhìn vào cùng một trạng thái dữ liệu nhất quán, không bị xê dịch giữa chừng khi sinh viên hoặc giảng viên thao tác đồng thời.
- Ngăn chặn việc sử dụng dữ liệu giả lập (fixtures) trong vận hành thật hoặc nạp nhầm cấu hình quản trị không được bảo vệ quyền ghi đọc trên máy chủ.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa (Dean), Thư ký khoa, Quản trị viên học vụ.
- Tác nhân phụ: Hệ thống quản trị cấu hình sổ đăng bộ DDSS, Cơ sở dữ liệu quan hệ nguồn.

**e. Điều kiện trước**

- Người dùng đã đăng nhập với một trong các vai trò được phép đọc phân hệ DDSS (trưởng khoa, thư ký khoa, quản trị viên học vụ); đối với tác vụ mô phỏng và xuất báo cáo thì giới hạn chỉ trưởng khoa và quản trị viên học vụ.
- Biến môi trường cấu hình đường dẫn sổ đăng bộ ngữ cảnh phải trỏ ra ngoài thư mục gốc web, không bật cờ dữ liệu giả lập, tệp có dung lượng tối đa 1 MB và không bị cấp quyền truy cập công khai quá rộng.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Đường dẫn sổ đăng bộ ngữ cảnh | Chuỗi đường dẫn | Có | Biến môi trường hệ thống | Phải nằm ngoài thư mục gốc web; dung lượng <= 1 MB; từ chối quyền thực thi/ghi công khai (`0111`/`0007`/`0020`) | Định vị tệp JSON định nghĩa các ngữ cảnh, chính sách và ngưỡng tham số DDSS |
| Chữ ký số sổ đăng bộ (tệp đi kèm) | Chuỗi chữ ký mật mã | Tùy môi trường | Tệp chữ ký đi kèm sổ đăng bộ | Bắt buộc có và hợp lệ (ECDSA P-256 kết hợp chuẩn hóa RFC 8785) khi chạy ở môi trường sản xuất | Bảo đảm tệp cấu hình chính sách không bị sửa đổi trái phép |
| Cờ cấm dữ liệu giả lập | Giá trị cấu hình | Không | Biến môi trường hệ thống | Luôn bị chặn nếu kích hoạt sử dụng dữ liệu giả lập | Đảm bảo DDSS vận hành trên dữ liệu thật |
| Định danh người yêu cầu & ngữ cảnh lọc | Số nguyên / Chuỗi | Có | Phiên đăng nhập và tham số truy vấn | Người dùng phải đang hoạt động, chưa xóa mềm; chỉ định đợt/ngữ cảnh hợp lệ | Xác định phạm vi ảnh chụp dữ liệu cần đọc |

**g. Quy trình nghiệp vụ**

1. Cổng API DDSS kiểm tra phiên đăng nhập, xác nhận vai trò thuộc nhóm được phép (từ chối vai trò sinh viên, giảng viên thường, doanh nghiệp và quản trị kỹ thuật) và kiểm tra mã bảo vệ CSRF cho các yêu cầu thay đổi trạng thái (như mô phỏng POST).
2. Bộ cung cấp phạm vi kiểm tra biến môi trường đường dẫn sổ đăng bộ: từ chối nếu bật cờ giả lập, từ chối nếu tệp nằm trong thư mục web hoặc quá kích thước 1 MB, kiểm tra mặt nạ quyền tệp hệ điều hành và xác minh chữ ký số ECDSA P-256 trên nội dung JSON đã chuẩn hóa RFC 8785 (bắt buộc ở môi trường sản xuất).
3. Kho ảnh chụp dữ liệu kiểm tra tài khoản người yêu cầu còn hiệu lực hoạt động và chưa bị xóa mềm trong cơ sở dữ liệu.
4. Mở giao dịch SQL ở chế độ cô lập lặp lại được và chỉ đọc (`REPEATABLE READ, READ ONLY`), thực hiện truy vấn tập hợp bản ghi sinh viên, giảng viên, đề tài, đăng ký, cột mốc, thực tập, hội đồng và đánh giá theo ngữ cảnh.
5. Kiểm tra ngưỡng an toàn khối lượng dữ liệu: từ chối xử lý nếu tổng số dòng truy xuất vượt ngưỡng bảo vệ 5.000 dòng để tránh cạn kiệt bộ nhớ.
6. Đóng gói đối tượng ảnh chụp dữ liệu bất biến, tính mã băm SHA-256 làm định danh ảnh chụp và đóng giao dịch chỉ đọc; trả về danh mục ngữ cảnh cho điểm cuối yêu cầu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Gửi yêu cầu lấy danh sách ngữ cảnh hoặc khởi tạo phân tích DDSS | Kiểm tra phiên đăng nhập và đối chiếu vai trò hợp lệ |
| 2 | Bộ cung cấp phạm vi | Kiểm tra đường dẫn tệp sổ đăng bộ, quyền tệp hệ điều hành và chữ ký số | Giải mã tệp JSON cấu hình ngữ cảnh và chính sách có phiên bản |
| 3 | Bộ xác thực tác nhân | Kiểm tra trạng thái hoạt động và xóa mềm của tài khoản quản lý trong CSDL | Xác nhận tư cách đọc dữ liệu quản trị |
| 4 | Kho ảnh chụp dữ liệu | Mở giao dịch cô lập lặp lại được chỉ đọc và truy xuất dữ liệu học vụ gốc | Kiểm tra giới hạn tối đa < 5.000 dòng |
| 5 | Bộ tạo ảnh chụp | Khóa cấu trúc ảnh chụp bất biến và sinh định danh băm SHA-256 | Trả về ảnh chụp dữ liệu nhất quán phục vụ các bộ máy phân tích DDSS |
| 6 | Điểm cuối ngữ cảnh | Tổng hợp danh mục ngữ cảnh khả dụng và thông tin phạm vi | Phát phản hồi JSON danh sách ngữ cảnh cho giao diện bảng điều hành |

**i. Luồng thay thế**

- **Xác minh chữ ký tùy chọn ở môi trường phát triển/kiểm thử**: Khi không ở môi trường sản xuất và tệp chữ ký không bắt buộc, hệ thống vẫn thực thi đầy đủ kiểm tra vị trí ngoài thư mục web, quyền tệp an toàn và dung lượng <= 1 MB trước khi nạp sổ đăng bộ.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Bật cờ sử dụng dữ liệu giả lập**: Hệ thống từ chối ngay với mã lỗi cấm dữ liệu giả lập (`FIXTURE_FORBIDDEN`).
- **Tệp sổ đăng bộ không an toàn hoặc sai chữ ký**: Từ chối nạp nếu tệp nằm trong thư mục web, quyền truy cập tệp chứa bit cho phép thực thi/nhóm/người ngoài ghi hoặc chữ ký ECDSA P-256 không khớp.
- **Kích thước ảnh chụp vượt ngưỡng 5.000 dòng**: Giao dịch dừng và trả lỗi ảnh chụp quá lớn (`SNAPSHOT_TOO_LARGE`).
- **Bộ đọc SQL trực tiếp cũ bị loại bỏ**: Lớp đọc SQL đơn giản trước đây của DDSS đã bị ngừng sử dụng và ném ngoại lệ logic nếu có lời gọi trực tiếp.

*Ngoại lệ đề xuất:*

- Nâng cấp kiểm tra phiên tại cổng API DDSS từ kiểm tra đăng nhập cơ bản sang cơ chế tự động làm mới trạng thái khóa tài khoản mỗi 300 giây như các phân hệ chuẩn khác.

**k. Quy tắc nghiệp vụ**

- `BR-G15-01`: Cô lập giao dịch chỉ đọc – mọi ảnh chụp dữ liệu phục vụ DDSS bắt buộc lấy trong giao dịch `REPEATABLE READ, READ ONLY`, không được phép chỉnh sửa bất kỳ bản ghi nghiệp vụ nào.
- `BR-G15-02`: An toàn sổ đăng bộ cấu hình – sổ đăng bộ ngữ cảnh phải nằm ngoài thư mục gốc web, không vượt 1 MB, bị khóa quyền hệ thống an toàn và phải xác thực chữ ký trong môi trường sản xuất; cấm tuyệt đối dữ liệu giả lập.
- `BR-G15-03`: Giới hạn quy mô ảnh chụp – số lượng bản ghi nạp vào một ảnh chụp không đạt hoặc vượt ngưỡng 5.000 dòng để bảo vệ tài nguyên máy chủ.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Điểm cuối API DDSS hiện chỉ sử dụng hàm kiểm tra phiên đăng nhập cơ bản thay vì hàm kiểm tra phiên đầy đủ kèm làm mới trạng thái tài khoản sau mỗi 300 giây, dẫn tới nguy cơ tài khoản mới bị khóa vẫn giữ quyền gọi API DDSS trong thời gian phiên còn hiệu lực.

**l. Dữ liệu đầu ra**

- Danh sách ngữ cảnh quản trị DDSS dạng JSON (mã ngữ cảnh, tên đợt, bộ chính sách liên kết, phạm vi áp dụng).
- Đối tượng ảnh chụp dữ liệu bất biến kèm mã băm SHA-256 định danh trạng thái dữ liệu tại thời điểm đọc.

**m. Điều kiện sau**

- **Khi thành công**: Có được bức ảnh chụp dữ liệu đồng nhất và cấu hình ngữ cảnh an toàn làm đầu vào cho các chức năng `FN-G15-02` đến `FN-G15-06`.
- **Khi thất bại**: Đóng giao dịch chỉ đọc sạch sẽ và trả lỗi HTTP tương ứng (401/403/500) với mã lỗi rõ ràng, không làm rò rỉ dữ liệu từng phần.

**n. Dữ liệu liên quan**

- `users` (PK: `id`): danh sách sinh viên và giảng viên đang hoạt động, chưa bị xóa mềm.
- `registration_rounds` (PK: `id`): các đợt đăng ký và phạm vi thời gian học vụ.
- `topics` (PK: `id`; FK: `lecturer_id`), `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`, `round_id`), `thesis_milestones` (PK: `id`; FK: `student_id`, `reg_id`), `submissions` (PK: `id`; FK: `registration_id`, `internship_id`), `enterprise_internships` (PK: `id`), `defenses` (PK: `id`), `defense_councils` (PK: `id`), `grades` (PK: `id`): các bảng nguồn được tổng hợp vào ảnh chụp chỉ đọc.

**o. Mối liên hệ với các chức năng khác**

- Là tầng nền tảng cung cấp ảnh chụp dữ liệu và ngữ cảnh cho toàn bộ các chức năng phân tích và mô phỏng DDSS (`FN-G15-02` đến `FN-G15-06`).

**p. Kỹ thuật triển khai**

Thiết kế áp dụng mẫu kho lưu trữ ảnh chụp chỉ đọc chạy trong giao dịch SQL mức cô lập lặp lại được để ngăn đọc bẩn và đọc không lặp lại. Sổ đăng bộ cấu hình sử dụng kiểm tra thuộc tính hệ thống tệp kết hợp xác thực chữ ký đường cong elip P-256 trên tải trọng JSON chuẩn hóa theo RFC 8785 nhằm chống giả mạo chính sách từ bên ngoài.

**q. Ý nghĩa thực tiễn**

Đảm bảo tính nhất quán thống kê khi lãnh đạo khoa ra quyết định trên các biểu đồ phân tích phức tạp và bảo vệ toàn vẹn dữ liệu vận hành khỏi mọi tác động vô tình từ công cụ phân tích.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Cơ chế nạp sổ đăng bộ có kiểm tra quyền tệp và chữ ký, giao dịch SQL cô lập chỉ đọc kèm giới hạn 5.000 dòng và lớp cốt lõi của phân hệ ra quyết định đã vượt qua các bộ kiểm thử quyền tệp, lõi tổng hợp, trí tuệ học thuật và chính sách (73/73, 93/93, 97/97 kịch bản). Tuy nhiên khi kiểm chứng thực tế toàn diện trong container, chức năng phải hạ từ mức đầy đủ xuống mức còn hạn chế do: (1) bốn bộ kiểm thử hợp đồng API, ứng dụng và tích hợp bị lỗi hoặc thiếu tệp dữ liệu cấu hình JSON trong môi trường container đang chạy; (2) hai bộ kiểm thử kho dữ liệu và HTTP bị chặn do yêu cầu CSDL tách biệt riêng của DDSS; (3) cổng API đầu vào vẫn chưa kích hoạt chu kỳ làm mới trạng thái tài khoản mỗi 300 giây.

**s. Bằng chứng mã nguồn**

- Điểm cuối và điều phối HTTP: `src/api/dean/ddss_contexts.php`, `src/modules/Ddss/Presentation/Http/DdssEndpoint.php` (dòng 21 dùng `isLoggedIn()`), `src/modules/Ddss/Presentation/DdssPresentationBridge.php`.
- Hạ tầng phạm vi & ảnh chụp: `src/modules/Ddss/Infrastructure/JsonScopeProvider.php`, `src/modules/Ddss/Infrastructure/SqlSnapshotRepository.php`, `src/modules/Ddss/Domain/Snapshot.php`, `src/modules/Ddss/Presentation/Reader/DdssReadOnlySqlReader.php` (đã ngừng sử dụng).
- Kiểm thử xác minh: `src/tests/test_ddss_registry_permissions.php` (4/4 PASS), `src/tests/test_ddss_core.php` (73/73 PASS), `src/tests/test_ddss_academic_intelligence.php` (93/93 PASS), `src/tests/test_ddss_regulatory_policy.php` (97/97 PASS); các bộ `test_ddss_api_contract.php`, `test_ddss_rc11_integration.php`, `test_ddss_academic_application.php`, `test_ddss_academic_presentation.php` FAIL trên container (`JsonScopeProvider` / `json_decode(false)`); `test_ddss_repository.php`, `test_ddss_http_integration.php` bị BLOCK (`rc=78`).

---

### 8.2. Phân tích phễu tiến độ thực hiện và cảnh báo sớm trễ hạn học vụ

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-02`
- Các chức năng con:
  - `FN-G15-02.1`: Tính toán số lượng và tỷ lệ chuyển đổi qua 6 cổng tiến độ học vụ (Phễu tiến độ)
  - `FN-G15-02.2`: Đánh giá cảnh báo sớm vi phạm cam kết thời hạn (SLA) cho giai đoạn đề cương khóa luận

**b. Mô tả chức năng**

Chức năng thống kê dòng chảy sinh viên từ bước phê duyệt đề tài đến lúc hoàn tất bảo vệ và chốt điểm thông qua mô hình phễu gồm 6 cổng chuyển trạng thái rõ ràng. Song song đó, bộ phân tích đánh giá tuân thủ thời hạn đối với mốc giai đoạn 1 (bảo vệ đề cương) của nhánh khóa luận dựa trên chính sách cảnh báo sớm đã đăng ký, phân loại các trường hợp sắp đến hạn, quá hạn, nộp muộn, cần chỉnh sửa hoặc thiếu mốc thời gian.

**c. Mục đích**

- Giúp Ban chủ nhiệm khoa và Thư ký khoa nhận diện nhanh điểm nghẽn rơi rụng hồ sơ ở từng giai đoạn (đăng ký, đề cương, thực tập, đủ điều kiện bảo vệ, hoàn tất bảo vệ).
- Cảnh báo sớm nguy cơ chậm tiến độ ở bước đề cương dựa trên bằng chứng hạn nộp thực tế thay vì tổng hợp thủ công.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa, Thư ký khoa, Quản trị viên học vụ.
- Tác nhân phụ: Hệ thống nạp ảnh chụp dữ liệu (`FN-G15-01`), Chính sách cảnh báo sớm có phiên bản.

**e. Điều kiện trước**

- Đã khởi tạo thành công ảnh chụp dữ liệu hợp lệ cho ngữ cảnh phân tích (`FN-G15-01`).
- Người yêu cầu có vai trò được phép đọc phân tích DDSS.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Ảnh chụp dữ liệu học vụ | Đối tượng ảnh chụp | Có | Kết quả từ `FN-G15-01` | Nhất quán chỉ đọc trong phiên | Cung cấp tập đề tài, đăng ký, cột mốc, thực tập và bảng điểm |
| Chính sách cảnh báo sớm | Cấu trúc chính sách | Có | Sổ đăng bộ ngữ cảnh | Phải là cảnh báo nội bộ theo ngày lịch và có mã phê duyệt khi chạy chế độ chuẩn | Quy định ngưỡng ngày cảnh báo trước hạn và tiêu chuẩn phân loại |
| Mốc thời gian tham chiếu | Ngày giờ | Có | Hệ thống / ngữ cảnh | Định dạng ngày giờ chuẩn | Mốc so sánh để xác định quá hạn hay sắp đến hạn |

**g. Quy trình nghiệp vụ**

1. Đọc ảnh chụp dữ liệu và cấu hình chính sách cảnh báo sớm của ngữ cảnh được chọn.
2. Tính toán số lượng hồ sơ vượt qua lần lượt 6 cổng phễu:
   - Cổng 1: Đề tài đã được phê duyệt (`topic_approval`).
   - Cổng 2: Sinh viên đã ghép cặp đăng ký đề tài (`student_topic_matching`).
   - Cổng 3: Nộp và xử lý đề cương (`proposal_submission`).
   - Cổng 4: Thực tập doanh nghiệp (chỉ tính cho nhóm thực tập – `INTERNSHIP_ONLY`).
   - Cổng 5: Đủ điều kiện bảo vệ theo cờ hệ thống lõi (`pre_defense_eligibility`, ghi nhận trực tiếp từ cờ chính thức của hệ thống).
   - Cổng 6: Hoàn tất bảo vệ và đã chốt điểm (`defense_completion`, yêu cầu cả trạng thái hoàn tất lẫn chốt điểm).
3. Kiểm tra tính hợp lệ pháp lý của chính sách cảnh báo sớm (phải mang loại cảnh báo sớm nội bộ, tính theo ngày lịch và có tham chiếu phê duyệt). Nếu chính sách chưa được xác minh đầy đủ, hạ cấp kết quả cảnh báo về trạng thái bán phần (`PARTIAL`) kèm mã `EARLY_WARNING_POLICY_NOT_VERIFIABLE` thay vì tự suy diễn ngưỡng.
4. Nếu chính sách cảnh báo hợp lệ, chỉ kiểm tra mốc giai đoạn 1 (`phase_order = 1`) thuộc tuyến khóa luận (`thesis`) để gắn các trạng thái SLA tương ứng: `DEADLINE_UNAVAILABLE`, `PROPOSAL_REVISION_REQUIRED`, `SUBMISSION_TIMESTAMP_UNAVAILABLE`, `SUBMITTED_LATE`, `OVERDUE`, hoặc `NEAR_DEADLINE`.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Gửi yêu cầu lấy phân tích phễu tiến độ cho một ngữ cảnh | Kiểm tra quyền đọc DDSS và nạp ảnh chụp dữ liệu |
| 2 | Bộ tính phễu | Duyệt tập đề tài, đăng ký, thực tập và trạng thái chốt điểm | Tổng hợp số lượng đạt qua từng cổng trong 6 cổng tiến độ |
| 3 | Bộ kiểm tra chính sách | Xác minh cấu hình cảnh báo sớm nội bộ và tham chiếu phê duyệt | Quyết định cho phép xuất cảnh báo đầy đủ hoặc hạ cấp trạng thái bán phần |
| 4 | Bộ đánh giá SLA | So sánh hạn chót và thời điểm nộp mốc giai đoạn 1 của các đăng ký khóa luận | Gắn nhãn phân loại trạng thái trễ hạn / cần sửa / sắp đến hạn |
| 5 | Cầu nối trình bày | Đóng gói kết quả phễu, bảng cảnh báo và nhãn tình trạng dữ liệu | Trả về JSON phễu tiến độ và cảnh báo sớm cho giao diện điều hành |

**i. Luồng thay thế**

- **Hạ cấp trạng thái bán phần khi thiếu chính sách phê duyệt**: Khi ngữ cảnh chưa có chính sách cảnh báo sớm được xác minh tham chiếu phê duyệt, hệ thống vẫn trả về số liệu thống kê 6 cổng phễu thực tế nhưng đánh dấu phần cảnh báo là bán phần kèm cảnh báo thiếu xác minh chính sách.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Thiếu ngày hạn chót hoặc dấu thời gian nộp bài ở cột mốc**: Không tính sai số âm/dương giả tạo mà gắn đúng nhãn `DEADLINE_UNAVAILABLE` hoặc `SUBMISSION_TIMESTAMP_UNAVAILABLE`.
- **Chính sách cảnh báo không đáp ứng loại nội bộ / ngày lịch / thiếu tham chiếu phê duyệt**: Trả về mức tin cậy bán phần (`PARTIAL`) kèm mã `EARLY_WARNING_POLICY_NOT_VERIFIABLE`.

*Ngoại lệ đề xuất:*

- Mở rộng phạm vi SLA cho các giai đoạn 2, 3, 4 của cột mốc khóa luận khi Khoa ban hành quy định thời hạn chi tiết cho từng trạm.

**k. Quy tắc nghiệp vụ**

- `BR-G15-04`: Cổng hoàn tất bảo vệ kép – hồ sơ chỉ được tính hoàn tất ở cổng 6 khi đồng thời đạt trạng thái hoàn thành và trạng thái điểm đã chốt chính thức (`finalized`).
- `BR-G15-05`: Giới hạn phạm vi SLA giai đoạn đề cương – cảnh báo trễ hạn chi tiết của bộ máy DDSS hiện chỉ áp dụng đối với nhánh khóa luận ở trạm giai đoạn 1 (`phase_order = 1`); cổng thực tập tách biệt rõ là chỉ tính cho tuyến thực tập.
- `BR-G15-06`: Ràng buộc chính sách cảnh báo sớm – ngưỡng cảnh báo sớm chỉ mang tính vận hành đầy đủ khi có chính sách nội bộ tính theo ngày lịch kèm tham chiếu phê duyệt hợp lệ.

**l. Dữ liệu đầu ra**

- Bảng số liệu 6 cổng phễu (tên cổng, số lượng đạt, phạm vi áp dụng tuyến khóa luận/thực tập).
- Danh sách cảnh báo SLA giai đoạn 1 theo từng đăng ký khóa luận và mã trạng thái phân loại.
- Nhãn mức độ đầy đủ và danh sách cảnh báo chính sách đi kèm.

**m. Điều kiện sau**

- **Khi thành công**: Cán bộ quản lý nắm được số liệu phễu chuẩn xác từ ảnh chụp dữ liệu thật và danh sách sinh viên cần đôn đốc ở giai đoạn đề cương.
- **Khi thất bại**: Trả về lỗi phạm vi/ảnh chụp hoặc cảnh báo bán phần minh bạch nếu thiếu chính sách cảnh báo hợp lệ.

**n. Dữ liệu liên quan**

- `topics` (PK: `id`), `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `round_id`), `thesis_milestones` (PK: `id`; FK: `reg_id`, `student_id`), `enterprise_internships` (PK: `id`; FK: `registration_id`), `grades` (PK: `id`; FK: `registration_id`).

**o. Mối liên hệ với các chức năng khác**

- Tiêu thụ trực tiếp ảnh chụp dữ liệu từ `FN-G15-01`.
- Cung cấp số liệu gốc cho thẻ Phễu tiến độ trên bảng điều hành DDSS (`FN-G15-06`).
- Tham chiếu trạng thái cột mốc và trạng thái chốt điểm tương đồng với dữ liệu của Hồ sơ học thuật điện tử (`FN-G13-01`).

**p. Kỹ thuật triển khai**

Logic tính phễu và SLA được cài đặt hoàn toàn dưới dạng hàm miền thuần túy nhận vào đối tượng ảnh chụp bất biến và đối tượng chính sách cảnh báo đã kiểm định phiên bản, tách rời hoàn toàn khỏi truy vấn CSDL trực tiếp nên dễ dàng tái lập kết quả kiểm thử tất định.

**q. Ý nghĩa thực tiễn**

Phát hiện chính xác nơi xảy ra ùn tắc hồ sơ trong học kỳ (ví dụ nhiều sinh viên đã ghép đề tài nhưng chưa qua bước duyệt đề cương hoặc chưa đủ điều kiện bảo vệ) để thư ký và lãnh đạo khoa có biện pháp nhắc nhở kịp thời trước kỳ bảo vệ.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Điểm cuối API, bộ tính phễu 6 cổng, chính sách cảnh báo sớm có phiên bản và logic phân loại SLA giai đoạn 1 đã được cài đặt đầy đủ, tuân thủ nguyên tắc không suy diễn ngưỡng khi thiếu phê duyệt và được chứng minh qua các bộ kiểm thử ứng dụng DDSS và tích hợp HTTP. Lưu ý phạm vi nghiệp vụ là SLA hiện chỉ đánh giá trạm giai đoạn 1 của nhánh khóa luận.

**s. Bằng chứng mã nguồn**

- Điểm cuối API: `src/api/dean/ddss_funnel.php`.
- Bộ điều phối & miền: `src/modules/Ddss/Domain/FunnelCalculator.php`, `src/modules/Ddss/Domain/WarningPolicy.php`, `src/modules/Ddss/Application/ExecuteVersionedPolicy.php`.
- Kiểm thử xác minh: `src/tests/test_ddss_academic_application.php`, `src/tests/test_ddss_core.php`, `src/tests/test_ddss_http_integration.php`.

---

### 8.3. Phân tích tải hướng dẫn và giải quyết ưu tiên định mức theo chính sách có phiên bản

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-03`
- Các chức năng con:
  - `FN-G15-03.1`: Tính toán số lượng hồ sơ hướng dẫn quy đổi và mật độ tải của từng giảng viên
  - `FN-G15-03.2`: Giải quyết thứ tự ưu tiên áp dụng định mức hướng dẫn (đặc cách cá nhân, định mức theo chức danh, định mức kế thừa)
  - `FN-G15-03.3`: Kiểm soát tính hợp lệ pháp lý của chính sách định mức có phiên bản (`OPERATIONAL_ADVISORY` so với `NOT_VERIFIABLE`)

**b. Mô tả chức năng**

Chức năng thống kê khối lượng sinh viên mà từng giảng viên đang đảm nhận hướng dẫn từ ảnh chụp dữ liệu, đối chiếu với trần định mức tối đa được xác định theo thứ bậc ưu tiên rõ ràng. Cơ chế giải quyết chính sách kiểm tra nghiêm ngặt nguồn gốc pháp lý của bộ quy tắc định mức (phải được hội đồng chuyên môn phê duyệt và xác minh chữ ký nguồn) trước khi cho phép kết quả mang nhãn tư vấn vận hành (`OPERATIONAL_ADVISORY`).

**c. Mục đích**

- Phát hiện tình trạng giảng viên bị quá tải hướng dẫn hoặc còn trống chỉ tiêu để phân bổ cân bằng nguồn lực sư phạm của khoa.
- Bảo đảm việc tính vượt trần hay cân đối định mức dựa trên văn bản quy chế đã được ký duyệt chính thức thay vì các con số nội bộ chưa thống nhất hoặc bản dự thảo còn mâu thuẫn.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa, Thư ký khoa, Quản trị viên học vụ.
- Tác nhân phụ: Hệ thống ảnh chụp dữ liệu (`FN-G15-01`), Kho văn bản chính sách học vụ có phiên bản.

**e. Điều kiện trước**

- Đã nạp ảnh chụp dữ liệu và bộ chính sách có phiên bản trong ngữ cảnh quản trị DDSS.
- Người yêu cầu có quyền đọc DDSS.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Ảnh chụp phân công hướng dẫn | Đối tượng ảnh chụp | Có | `FN-G15-01` | Chỉ đọc, gồm giảng viên, đăng ký, chức danh học thuật | Nguồn tính số sinh viên đang hướng dẫn |
| Hồ sơ chính sách có phiên bản | Tài liệu JSON chính sách | Có | Sổ đăng bộ ngữ cảnh | Gồm trạng thái phê duyệt, trạng thái nguồn ký, hàm băm, loại phạm vi và tham chiếu phê duyệt trọng số | Xác định hệ số quy đổi và ngưỡng trần theo học hàm/ngạch |
| Danh mục định mức đặc cách / kế thừa | Bản ghi thuộc tính giảng viên | Không | Dữ liệu tài khoản và cấu hình | Nếu có phải có căn cứ hợp lệ theo thứ bậc ưu tiên | Cho phép xử lý trường hợp ngoại lệ có phê duyệt |

**g. Quy trình nghiệp vụ**

1. Đọc danh sách giảng viên và các đăng ký hướng dẫn có hiệu lực trong ảnh chụp dữ liệu.
2. Kiểm tra điều kiện hợp lệ của tài liệu chính sách có phiên bản: chính sách chỉ đạt trạng thái tư vấn vận hành (`OPERATIONAL_ADVISORY`) khi đồng thời thỏa mãn trạng thái phê duyệt cấp cơ sở (`INSTITUTIONALLY_APPROVED`), trạng thái nguồn đã ký xác minh (`SIGNED_SOURCE_VERIFIED`), đầy đủ mã băm tài liệu, loại phạm vi theo hội đồng chuyên môn (`PER_ACADEMIC_COUNCIL`) và tham chiếu phê duyệt trọng số. Nếu không đạt (ví dụ văn bản đang ở trạng thái xung đột `CONFLICTING` hoặc chưa có phạm vi phê duyệt), đánh dấu không thể xác minh (`NOT_VERIFIABLE`) hoặc bán phần.
3. Với mỗi giảng viên, bộ giải quyết ưu tiên định mức áp dụng lần lượt theo thứ tự:
   - Mức 1 (cao nhất): Định mức đặc cách cá nhân có ủy quyền hợp lệ (`INDIVIDUAL_AUTHORIZED_OVERRIDE`).
   - Mức 2: Định mức theo chức danh/ngạch và trạng thái cơ hữu hay thỉnh giảng (`RANK_POLICY`: `FULL_TIME` / `PART_TIME` + học hàm).
   - Mức 3: Định mức kế thừa cũ có giới hạn kèm điều kiện kiểm tra (`VERIFIED_LEGACY_WITH_POLICY_BOUND`).
4. Bộ tính tải hướng dẫn đối chiếu tổng tải thực tế của từng giảng viên với định mức giải quyết được để xác định trạng thái tuân thủ trần, phần còn trống hoặc số lượng vượt định mức.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Gửi yêu cầu phân tích tải hướng dẫn cho ngữ cảnh đã chọn | Kiểm tra vai trò hợp lệ và tải ảnh chụp dữ liệu |
| 2 | Bộ kiểm định chính sách | Đọc trạng thái phê duyệt, chữ ký nguồn và tham chiếu hội đồng của chính sách | Quyết định nhãn giá trị pháp lý (`OPERATIONAL_ADVISORY` hoặc hạ cấp) |
| 3 | Bộ giải quyết ưu tiên | Xác định trần định mức cho từng giảng viên theo 3 cấp ưu tiên | Ghi nhận rõ lý do và nguồn định mức đã áp dụng cho từng giảng viên |
| 4 | Bộ tính tải hướng dẫn | Đếm số lượng đăng ký hiệu lực và tính trọng số tải hướng dẫn | Đối chiếu tải hiện tại với trần định mức để gắn trạng thái cân bằng hay vượt trần |
| 5 | Điểm cuối tải hướng dẫn | Tổng hợp thống kê toàn khoa và danh sách chi tiết từng giảng viên | Phát JSON kết quả kèm trạng thái xác minh chính sách |

**i. Luồng thay thế**

- **Áp dụng quy trình hạ cấp trung thực khi văn bản quy định còn xung đột**: Khi sử dụng tệp chính sách mẫu nội bộ phản ánh dự thảo quy chế đang có mâu thuẫn (`CONFLICTING`, phạm vi phê duyệt rỗng), hệ thống từ chối gán nhãn tư vấn vận hành và phản hồi rõ yêu cầu xác minh chính sách.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Chính sách thiếu chữ ký nguồn, thiếu tham chiếu phê duyệt hoặc đang mâu thuẫn**: Hệ thống hạ cấp trạng thái về `PARTIAL` hoặc `NOT_VERIFIABLE`, ngăn không cho diễn giải số liệu tải hướng dẫn thành căn cứ hành chính chính thức.
- **Giảng viên thiếu thông tin học hàm/loại hợp đồng để áp chính sách bậc**: Rơi về mức định mức kế thừa bị chặn trần hoặc gắn cờ thiếu dữ liệu nguồn để người quản lý kiểm tra.

*Ngoại lệ đề xuất:*

- Sau khi lãnh đạo trường ban hành quyết định chính thức giải quyết mâu thuẫn của bản dự thảo 339/QĐ-ĐHKTCN (về hệ số quy đổi và khung ngưỡng), cần ký số và cập nhật tệp chính sách đã phê duyệt vào sổ đăng bộ ngoài web root để kích hoạt chế độ tư vấn vận hành đầy đủ.

**k. Quy tắc nghiệp vụ**

- `BR-G15-07`: Thứ tự ưu tiên định mức cứng – đặc cách cá nhân có ủy quyền luôn ưu tiên hơn định mức theo học hàm/ngạch, và định mức học hàm ưu tiên hơn định mức kế thừa cũ.
- `BR-G15-08`: Điều kiện gán nhãn tư vấn vận hành – tuyệt đối không gán nhãn `OPERATIONAL_ADVISORY` nếu chính sách chưa đạt `INSTITUTIONALLY_APPROVED`, chưa ký xác minh nguồn `SIGNED_SOURCE_VERIFIED`, hoặc thiếu tham chiếu phê duyệt trọng số và phạm vi hội đồng khoa học.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Tài liệu quy định đối chứng nội bộ trong kho mã nguồn (`REGULATORY_SOURCE_MATRIX` và tệp chính sách `v1.1.0`) hiện đang ghi nhận trạng thái xung đột (`CONFLICTING`, `approval_scope: NONE`) giữa các điều khoản dự thảo 339/QĐ-ĐHKTCN và chính sách vận hành, dẫn đến nếu không nạp tệp chính sách đã ký xác minh bên ngoài thì kết quả phân tích tải sẽ bị hạ cấp trạng thái xác minh.

**l. Dữ liệu đầu ra**

- Danh sách tải hướng dẫn theo từng giảng viên (tải hiện tại, định mức trần áp dụng, nguồn ưu tiên định mức, mức chênh lệch trống/vượt), bảng tổng hợp chung, và nhãn hiệu lực chính sách.

**m. Điều kiện sau**

- **Khi thành công**: Trả về bảng phân tích tải minh bạch, truy nguyên được giảng viên nào áp dụng quy tắc định mức nào và chính sách đang ở mức độ tin cậy nào.
- **Khi thất bại**: Trả về thông báo lỗi đọc ngữ cảnh hoặc trạng thái không thể xác minh khi chính sách không hợp lệ.

**n. Dữ liệu liên quan**

- `users` (PK: `id`): thông tin `academic_rank`, `role`, `department`, `max_students_quota` (cột định mức kế thừa), `is_active`.
- `registrations` (PK: `id`; FK: `lecturer_id`, `topic_id`, `round_id`): xác định các sinh viên đang hướng dẫn hiệu lực.
- `topics` (PK: `id`; FK: `lecturer_id`): loại hình đề tài (`thesis` hoặc `internship`) ảnh hưởng trọng số quy đổi.

**o. Mối liên hệ với các chức năng khác**

- Lấy dữ liệu nguồn từ `FN-G15-01`.
- Là tham số ràng buộc và nguồn dữ liệu cho tính năng mô phỏng thay đổi định mức What-If (`FN-G15-06`) và thẻ Định mức hướng dẫn trên giao diện điều hành DDSS.

**p. Kỹ thuật triển khai**

Chức năng triển khai mô hình chính sách có phiên bản (Versioned Academic Policy) tách bạch phần kiểm định tính hợp lệ pháp lý của quy chế với phần tính toán toán học tải hướng dẫn và giải quyết ưu tiên. Điều này bảo đảm bộ máy tính toán không tự ý chấp nhận tham số tùy tiện mà buộc phải có chứng cứ nguồn phê duyệt kèm theo.

**q. Ý nghĩa thực tiễn**

Giúp lãnh đạo khoa điều phối công bằng khối lượng hướng dẫn đồ án và thực tập, đồng thời nâng cao tính tuân thủ quy chế đào tạo khi buộc phải đối soát căn cứ pháp lý của định mức thay vì dùng số liệu ước lượng cảm tính.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Bộ tính tải hướng dẫn, bộ giải quyết thứ bậc ưu tiên định mức và cơ chế xác minh chính sách có phiên bản đã được triển khai và kiểm thử đầy đủ. Tuy nhiên hiệu lực vận hành thực tế còn hạn chế phụ thuộc vào dữ liệu quy chế: tài liệu quy định tham chiếu trong mã nguồn đang ở trạng thái xung đột (`CONFLICTING`, chưa có phạm vi phê duyệt) nên chưa kích hoạt được nhãn tư vấn vận hành đầy đủ nếu chưa được cung cấp tệp chính sách đã ký duyệt chính thức từ hội đồng nhà trường.

**s. Bằng chứng mã nguồn**

- Điểm cuối API: `src/api/dean/ddss_workload.php`.
- Lớp ứng dụng và miền: `src/modules/Ddss/Domain/WorkloadCalculator.php`, `src/modules/Ddss/Domain/QuotaPrecedenceResolver.php`, `src/modules/Ddss/Domain/VersionedAcademicPolicy.php`, `src/modules/Ddss/Application/ResolveWorkloadPolicy.php`.
- Tài liệu và chính sách quy chế: `docs/ddss/policies/REGULATORY_SOURCE_MATRIX.md`, `docs/ddss/policies/policy_v1.1.0_official.json`.
- Kiểm thử xác minh: `src/tests/test_ddss_regulatory_policy.php`, `src/tests/test_ddss_core.php`, `src/tests/test_ddss_academic_application.php`.

---

### 8.4. Tối ưu hóa phân công hội đồng bảo vệ hỗ trợ quyết định

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-04`
- Các chức năng con:
  - `FN-G15-04.1`: Kiểm tra tính hợp lệ tuyến đề tài, danh sách đăng ký và ràng buộc xung đột lợi ích (COI)
  - `FN-G15-04.2`: Tìm kiếm phân công khả thi bằng thuật toán quay lui có giới hạn (Backtracking) và tối ưu cục bộ cân bằng tải hội đồng

**b. Mô tả chức năng**

Chức năng hỗ trợ đề xuất phương án gán các vai trò hội đồng (Chủ tịch, Thư ký, Phản biện) cho một danh sách hồ sơ đăng ký bảo vệ (từ 1 đến 50 hồ sơ cùng một tuyến). Thuật toán kiểm tra nghiêm ngặt các quy tắc tránh xung đột lợi ích (người hướng dẫn không được tham gia bất kỳ vai trò nào trong hội đồng chấm sinh viên của mình, thư ký phải thuộc giảng viên cơ hữu trong khoa, kiểm tra bằng chứng quan hệ) và sử dụng tìm kiếm quay lui kết hợp tối ưu cục bộ để cân bằng số lượng phiên tham gia giữa các giảng viên.

**c. Mục đích**

- Giảm tải công sức xếp lịch hội đồng thủ công dễ sai sót quy chế (chồng chéo lịch hoặc để giảng viên hướng dẫn ngồi phản biện/chủ tịch cho sinh viên mình).
- Cân bằng đồng đều số lượt ngồi hội đồng giữa các giảng viên đủ điều kiện, tránh tập trung dồn vào một số ít giảng viên.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa, Thư ký khoa, Quản trị viên học vụ.
- Tác nhân phụ: Hệ thống ảnh chụp dữ liệu (`FN-G15-01`), Chính sách hội đồng có phiên bản.

**e. Điều kiện trước**

- Danh sách đầu vào gồm từ 1 đến 50 mã đăng ký hợp lệ thuộc cùng một loại hình (không trộn lẫn khóa luận và thực tập trong một lượt tối ưu).
- Các giảng viên ứng viên và thông tin chứng cứ xung đột lợi ích được cung cấp trong ảnh chụp dữ liệu và ngữ cảnh chính sách hội đồng.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Danh sách mã đăng ký cần xếp hội đồng | Mảng số nguyên | Có | Tham số yêu cầu API | Từ 1 đến 50 phần tử, không trùng lặp, thuộc cùng một tuyến | Tập hồ sơ sinh viên cần đề xuất vai trò hội đồng |
| Ảnh chụp dữ liệu & chính sách hội đồng | Cấu trúc ảnh chụp + chính sách | Có | `FN-G15-01` và sổ đăng bộ | Quy định vai trò bắt buộc, yêu cầu hội đồng thực tập và giới hạn tìm kiếm | Cung cấp ứng viên giảng viên, thông tin hướng dẫn và bộ quy tắc |
| Bằng chứng quan hệ xung đột lợi ích (COI) | Bản đồ trạng thái quan hệ | Không | Ngữ cảnh hồ sơ | Phân loại: Rõ ràng (`CLEAR`), Xung đột (`CONFLICT`) hoặc Không thể xác minh (`NOT_VERIFIABLE`) | Ngăn ghép cặp giảng viên có xung đột lợi ích |

**g. Quy trình nghiệp vụ**

1. Xác nhận danh sách mã đăng ký đầu vào có độ dài từ 1 đến 50 và cùng loại hình (khóa luận hoặc thực tập).
2. Nếu tuyến là thực tập doanh nghiệp và chính sách hội đồng quy định không bắt buộc lập hội đồng thực tập, trả về ngay thông báo không áp dụng hội đồng (`COUNCIL_NOT_APPLICABLE`).
3. Đối với tuyến khóa luận, lọc tập giảng viên đủ điều kiện cho từng vị trí (Chủ tịch, Thư ký, Phản biện) tuân thủ các ràng buộc:
   - Giảng viên hướng dẫn bị loại khỏi mọi vai trò trong hội đồng của sinh viên mình (`supervisor_excluded_from_all_roles`).
   - Vị trí Thư ký bắt buộc là giảng viên cơ hữu thuộc khoa (`secretary_faculty_membership_required`).
   - Ba vai trò cho mỗi hồ sơ phải là ba người khác nhau và không có xung đột lợi ích (`CONFLICT`). Trường hợp chưa có bằng chứng xác minh COI (`NOT_VERIFIABLE`), ghi nhận cờ cảnh báo minh bạch.
4. Chạy thuật toán tìm kiếm quay lui (Backtracking) với giới hạn tối đa 10.000 bước duyệt để tìm một phương án phân công khả thi thỏa toàn bộ ràng buộc cứng.
5. Nếu tìm được phương án khả thi, chạy tiếp bước tìm kiếm cục bộ hoán đổi đơn có giới hạn (bounded single-move local search) nhằm cực tiểu hóa tổng bình phương số lượt ngồi hội đồng của các giảng viên (cân bằng tải đều nhất).
6. Trả về phương án đề xuất kèm phiên bản thuật toán (`1.1.0`) và nhãn chỉ mang tính tham khảo (`ADVISORY_ONLY`), hoàn toàn không tự động ghi vào bảng phân công hội đồng chính thức.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Chọn từ 1 đến 50 hồ sơ đăng ký và yêu cầu đề xuất hội đồng | Kiểm tra quyền, số lượng hồ sơ và tính đồng nhất tuyến thực hiện |
| 2 | Bộ kiểm tra chính sách | Xác định yêu cầu lập hội đồng đối với tuyến đã chọn | Dừng sớm với thông báo không áp dụng nếu là tuyến thực tập không yêu cầu hội đồng |
| 3 | Bộ lọc ràng buộc | Loại trừ GV hướng dẫn, kiểm tra tư cách thành viên khoa cho Thư ký và lọc COI | Xác định tập ứng viên hợp lệ cho từng vai trò (Chủ tịch, Thư ký, Phản biện) |
| 4 | Bộ giải tối ưu | Chạy quay lui tối đa 10.000 bước tìm phương án hợp lệ, sau đó cân bằng tổng bình phương lượt tham gia | Tạo ma trận phân công 3 vai trò cho từng hồ sơ hoặc báo không tìm được nghiệm |
| 5 | Cầu nối trình bày | Gắn cảnh báo COI (nếu có trạng thái chưa xác minh) và nhãn tư vấn | Phát kết quả JSON phương án đề xuất mà không sửa bảng hội đồng chính thức |

**i. Luồng thay thế**

- **Tuyến thực tập doanh nghiệp không yêu cầu hội đồng**: Khi chính sách hội đồng đánh dấu không bắt buộc lập hội đồng thực tập, hệ thống trả về trạng thái không áp dụng thay vì cố gắng xếp hội đồng thừa thãi.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Số lượng đăng ký ngoài ngưỡng 1..50 hoặc trộn lẫn khóa luận với thực tập**: Từ chối xử lý với mã lỗi đầu vào không hợp lệ.
- **Vượt giới hạn 10.000 bước tìm kiếm hoặc không đủ giảng viên đáp ứng ràng buộc**: Thông báo rõ không tìm được phương án khả thi hoặc đạt ngưỡng giới hạn tìm kiếm, kèm thông tin thiếu ứng viên ở vị trí nào.
- **Thiếu bằng chứng quan hệ xung đột lợi ích (`NOT_VERIFIABLE`)**: Hệ thống đánh dấu rõ trạng thái cảnh báo chưa xác minh COI trên kết quả thay vì mặc nhiên coi là an toàn tuyệt đối.

*Ngoại lệ đề xuất:*

- Cung cấp tính năng chuyển phương án đề xuất đã chọn từ bước tư vấn sang biểu mẫu tạo hội đồng chính thức ở phân hệ Bảo vệ (vẫn yêu cầu thư ký/trưởng khoa xác nhận lại trước khi lưu).

**k. Quy tắc nghiệp vụ**

- `BR-G15-09`: Loại trừ giảng viên hướng dẫn – người hướng dẫn đề tài không được giữ bất kỳ vai trò nào (Chủ tịch, Thư ký, Phản biện) trong hội đồng đánh giá sinh viên do mình hướng dẫn.
- `BR-G15-10`: Tiêu chuẩn thư ký hội đồng – vị trí Thư ký bắt buộc phải là giảng viên thuộc biên chế/thành viên khoa.
- `BR-G15-11`: Kiểm soát xung đột lợi ích (COI) và giới hạn lô – không xếp hai người có quan hệ xung đột vào chấm cùng hồ sơ; mỗi lượt chạy giới hạn 1..50 hồ sơ cùng loại hình và tối đa 10.000 bước duyệt.
- `BR-G15-12`: Bất biến không tự ghi hội đồng – kết quả phân công chỉ là gợi ý hỗ trợ quyết định, không tự động lưu vào bảng hội đồng chính thức.

**l. Dữ liệu đầu ra**

- Danh sách phân công đề xuất theo từng hồ sơ (Chủ tịch, Thư ký, Phản biện), phân bố tải ngồi hội đồng theo giảng viên, trạng thái xác minh COI, số bước tìm kiếm đã dùng và phiên bản thuật toán (`1.1.0`).

**m. Điều kiện sau**

- **Khi thành công**: Cán bộ khoa có được phương án xếp hội đồng cân bằng, tuân thủ quy chế để rà soát và phê duyệt thủ công.
- **Khi thất bại**: Báo rõ lý do (không đủ giảng viên đủ chuẩn, trộn tuyến, hoặc vượt giới hạn tìm kiếm) mà không làm biến đổi lịch bảo vệ hiện có.

**n. Dữ liệu liên quan**

- `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`) và `topics` (PK: `id`): xác định loại hình đề tài và giảng viên hướng dẫn cần loại trừ.
- `users` (PK: `id`): danh sách giảng viên ứng viên, khoa công tác và học hàm.
- `defense_councils` (PK: `id`), `defense_council_members` (PK: `defense_id`, `lecturer_id`), `council_members` (PK: `id`; FK: `council_id`, `lecturer_id`), `defenses` (PK: `id`; FK: `council_id`, `registration_id`): cấu trúc dữ liệu hội đồng bảo vệ hiện có để tham chiếu tải và đối chiếu.

**o. Mối liên hệ với các chức năng khác**

- Tiêu thụ ảnh chụp dữ liệu từ `FN-G15-01`.
- Cung cấp đề xuất đầu vào cho công tác tổ chức lịch và hội đồng bảo vệ (thuộc phân hệ Học vụ lõi) và hiển thị trên thẻ Hội đồng của bảng điều hành DDSS (`FN-G15-06`).

**p. Kỹ thuật triển khai**

Bài toán thỏa mãn ràng buộc kết hợp tối ưu (CSP + Local Search) được cài đặt bằng thuật toán quay lui có giới hạn bước (`searchLimit = 10000`) để tìm nghiệm khả thi đầu tiên thỏa tất cả ràng buộc cứng, sau đó áp dụng tìm kiếm cục bộ hoán đổi đơn để cực tiểu hóa hàm mục tiêu tổng bình phương số lượt tham gia của mỗi giảng viên nhằm phân tán tải đồng đều.

**q. Ý nghĩa thực tiễn**

Giải phóng đáng kể thời gian xếp lịch thủ công cho Thư ký khoa trong mùa bảo vệ cao điểm, đồng thời ngăn chặn triệt để các lỗi vi phạm quy chế như xếp nhầm người hướng dẫn vào hội đồng hoặc dồn quá nhiều ca chấm cho một vài giảng viên.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Điểm cuối API, bộ giải tối ưu hóa hội đồng phiên bản 1.1.0 và các ràng buộc COI/loại trừ người hướng dẫn/thư ký cơ hữu đã hoàn chỉnh và được kiểm chứng qua các bộ kiểm thử lõi và tích hợp HTTP của DDSS. Cần lưu ý phạm vi hoạt động là đề xuất tư vấn độc lập, chưa có nút tự động đẩy nghiệm sang tạo bản ghi hội đồng chính thức trong cơ sở dữ liệu.

**s. Bằng chứng mã nguồn**

- Điểm cuối API: `src/api/dean/ddss_council.php`.
- Lớp miền & tối ưu: `src/modules/Ddss/Domain/CouncilOptimizer.php` (`ALGORITHM_VERSION = '1.1.0'`, `searchLimit = 10000`), `src/modules/Ddss/Domain/CouncilPolicy.php`.
- Kiểm thử xác minh: `src/tests/test_ddss_core.php`, `src/tests/test_ddss_academic_intelligence.php`, `src/tests/test_ddss_http_integration.php`.

---

### 8.5. Phân tích khoảng trống kỹ năng tự khai báo và đã rà soát

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-05`
- Các chức năng con:
  - `FN-G15-05.1`: Chuẩn hóa tập kỹ năng tự khai báo của sinh viên thông qua bảng ánh xạ đồng nghĩa đã rà soát
  - `FN-G15-05.2`: Đối chiếu cung – cầu kỹ năng giữa tập sinh viên và yêu cầu của đề tài/doanh nghiệp kèm gắn nhãn giới hạn nguồn gốc

**b. Mô tả chức năng**

Chức năng thống kê tần suất xuất hiện của các kỹ năng trong lực lượng sinh viên thông qua tập kỹ năng đã khai báo trong hồ sơ, chuẩn hóa các tên gọi đồng nghĩa hoặc biến thể bằng từ điển ánh xạ đã qua rà soát, sau đó so sánh với danh mục kỹ năng yêu cầu từ các đề tài nhà trường và đề tài doanh nghiệp để chỉ ra những nhóm kỹ năng đang thiếu hụt (Skill Gap). Hệ thống luôn gắn cảnh báo trung thực rằng dữ liệu kỹ năng đầu vào mới chỉ ở mức tự khai báo (`SELF_DECLARED_ONLY`), chưa có bằng chứng kỹ năng được xác thực chính thức và chưa tích hợp máy đối chiếu ngữ nghĩa tại bước này.

**c. Mục đích**

- Cung cấp bức tranh định hướng về độ lệch giữa năng lực tự khai báo của khóa sinh viên với nhu cầu đề tài nghiên cứu và doanh nghiệp đặt hàng.
- Ngăn chặn việc diễn giải quá mức số liệu thiếu hụt kỹ năng tự khai báo thành đánh giá năng lực học thuật chính thức.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa, Thư ký khoa, Quản trị viên học vụ.
- Tác nhân phụ: Hệ thống ảnh chụp dữ liệu (`FN-G15-01`), Từ điển ánh xạ kỹ năng đã rà soát.

**e. Điều kiện trước**

- Đã nạp ảnh chụp dữ liệu từ `FN-G15-01` chứa liên kết kỹ năng người dùng và yêu cầu kỹ năng của đề tài/doanh nghiệp.
- Người yêu cầu có vai trò được phép đọc DDSS.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Ảnh chụp liên kết kỹ năng người học | Tập bản ghi kỹ năng | Có | `FN-G15-01` (bảng liên kết kỹ năng) | Dữ liệu mang tính tự khai báo của sinh viên | Nguồn thống kê phía cung kỹ năng |
| Yêu cầu kỹ năng từ đề tài và doanh nghiệp | Tập chuỗi / danh sách | Có | Ảnh chụp đề tài & đề tài doanh nghiệp | Được chuẩn hóa qua từ điển ánh xạ trước khi đếm | Nguồn thống kê phía cầu kỹ năng |
| Từ điển ánh xạ kỹ năng đã rà soát | Bảng ánh xạ bí danh | Có | Cấu hình miền của DDSS | Gom nhóm các biến thể viết khác nhau về tên chuẩn | Tránh đếm phân mảnh cùng một kỹ năng |

**g. Quy trình nghiệp vụ**

1. Đọc danh sách kỹ năng tự khai báo của sinh viên từ bảng quan hệ kỹ năng trong ảnh chụp dữ liệu.
2. Áp dụng từ điển ánh xạ kỹ năng đã rà soát để quy đổi các tên biến thể (chữ hoa/thường, viết tắt, từ đồng nghĩa cấu hình) về tên kỹ năng chuẩn hóa.
3. Thực hiện quy trình chuẩn hóa tương tự đối với danh sách kỹ năng yêu cầu từ các đề tài nghiên cứu và đề tài thực tập doanh nghiệp.
4. Tính toán số lượng cung (sinh viên khai báo có kỹ năng), số lượng cầu (đề tài/doanh nghiệp yêu cầu) và tỷ lệ bao phủ hoặc mức độ thiếu hụt cho từng kỹ năng.
5. Bắt buộc gắn trạng thái kết quả ở mức bán phần (`PARTIAL`) cùng bộ ba cảnh báo nguồn gốc: chỉ dựa trên kỹ năng tự khai báo (`SELF_DECLARED_ONLY`), chưa cấu hình bộ đối chiếu ngữ nghĩa (`SEMANTIC_PROVIDER_NOT_CONFIGURED`) và không có bằng chứng kỹ năng đã xác thực (`verified_skill_evidence = NOT_AVAILABLE`).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Cán bộ quản lý | Gửi yêu cầu phân tích khoảng trống kỹ năng cho ngữ cảnh | Kiểm tra vai trò và nạp ảnh chụp dữ liệu từ giao dịch chỉ đọc |
| 2 | Bộ chuẩn hóa kỹ năng | Đọc kỹ năng tự khai báo của sinh viên và đối chiếu từ điển ánh xạ đã rà soát | Chuẩn hóa tên kỹ năng phía cung |
| 3 | Bộ phân tích cầu kỹ năng | Trích xuất và chuẩn hóa yêu cầu kỹ năng từ đề tài và doanh nghiệp | Tổng hợp danh mục và tần suất phía cầu |
| 4 | Bộ tính khoảng trống | Đối chiếu chênh lệch cung – cầu theo từng nhóm kỹ năng chuẩn | Xếp hạng các kỹ năng thiếu hụt lớn nhất |
| 5 | Điểm cuối phân tích | Gắn nhãn trạng thái bán phần và các cảnh báo giới hạn bằng chứng | Trả về JSON báo cáo khoảng trống kỹ năng cho giao diện DDSS |

**i. Luồng thay thế**

- Không có luồng nâng cấp lên trạng thái đầy đủ ở phiên bản hiện tại do hệ thống chưa có cơ chế xác thực kỹ năng chính thức cho sinh viên.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Chưa có bằng chứng kỹ năng được xác thực hoặc thiếu nhà cung cấp ngữ nghĩa**: Mọi kết quả đều trả về mức bán phần (`PARTIAL`) kèm ba cờ cảnh báo minh bạch thay vì che giấu giới hạn dữ liệu.
- **Kỹ năng nằm ngoài từ điển ánh xạ chuẩn**: Được giữ nguyên dạng chuẩn hóa chữ thường để không làm mất dữ liệu nhưng không ghép nhóm ngữ nghĩa sâu.

*Ngoại lệ đề xuất:*

- Tích hợp kết quả chuẩn hóa kỹ năng với phân hệ chứng nhận/đánh giá thực tế khi nhà trường bổ sung quy trình xác nhận kỹ năng chính thức từ học phần hoặc doanh nghiệp.

**k. Quy tắc nghiệp vụ**

- `BR-G15-13`: Trung thực nguồn gốc kỹ năng – phân tích khoảng trống kỹ năng bắt buộc gắn nhãn bán phần (`PARTIAL`), nêu rõ nguồn là kỹ năng tự khai báo (`SELF_DECLARED_ONLY`) và ghi nhận không có bằng chứng kỹ năng đã xác thực (`NOT_AVAILABLE`).
- `BR-G15-14`: Chuẩn hóa từ vựng có rà soát – chỉ ghép nhóm các kỹ năng dựa trên bảng ánh xạ đồng nghĩa đã được rà soát tường minh, không suy diễn ghép tự động thiếu kiểm soát.

**l. Dữ liệu đầu ra**

- Danh sách thống kê từng kỹ năng (số lượng cung từ sinh viên, số lượng cầu từ đề tài/doanh nghiệp, độ lệch/tỷ lệ đáp ứng), trạng thái `PARTIAL`, danh sách cờ cảnh báo giới hạn bằng chứng.

**m. Điều kiện sau**

- **Khi thành công**: Lãnh đạo khoa quan sát được xu hướng thiếu hụt kỹ năng tham khảo phục vụ điều chỉnh định hướng chuyên đề hoặc tuyển sinh doanh nghiệp.
- **Khi thất bại**: Báo lỗi phạm vi hoặc ảnh chụp dữ liệu; không làm sai lệch bảng kỹ năng gốc.

**n. Dữ liệu liên quan**

- `skills` (PK: `id`; khóa duy nhất: `skill_name`) và `user_skills` (PK tổng hợp: `user_id`, `skill_id`; FK: `user_id`, `skill_id`): tập kỹ năng chuẩn hóa liên kết với sinh viên.
- `enterprise_topics` (PK: `id`; FK: `enterprise_id`): chứa cột yêu cầu kỹ năng (`skill_requirements`) phía doanh nghiệp.
- `topics` (PK: `id`; FK: `lecturer_id`): dữ liệu đề tài phía khoa dùng làm tham chiếu cầu.

**o. Mối liên hệ với các chức năng khác**

- Phụ thuộc dữ liệu từ cơ chế ảnh chụp `FN-G15-01` và chịu tác động gián tiếp từ ranh giới kỹ năng tự khai báo ở `FN-G13-04` (lưu ý hiện trang cá nhân sinh viên chưa có giao diện quản lý kỹ năng tự khai báo hoàn chỉnh nên độ phủ bảng kỹ năng người dùng phụ thuộc dữ liệu có sẵn).
- Hiển thị trên giao diện điều hành DDSS (`FN-G15-06`).

**p. Kỹ thuật triển khai**

Bộ tính khoảng trống kỹ năng sử dụng phép nối SQL giữa bảng người dùng và danh mục kỹ năng trong ảnh chụp dữ liệu, áp dụng từ điển ánh xạ đồng nghĩa viết sẵn bằng mã miền để chuẩn hóa khóa đối chiếu theo thời gian tuyến tính, rồi tính hiệu số cung – cầu và đóng gói cố định bộ siêu dữ liệu cảnh báo giới hạn bằng chứng.

**q. Ý nghĩa thực tiễn**

Giúp Ban chủ nhiệm khoa nắm bắt xu hướng kỹ năng tự khai báo của sinh viên so với nhu cầu thực tế của doanh nghiệp đối tác để tổ chức hội thảo bổ trợ kỹ năng, đồng thời giữ ranh giới nghiêm ngặt không biến dữ liệu tự khai báo thành kết luận năng lực chính thức.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Điểm cuối API, bộ ánh xạ chuẩn hóa và bộ tính khoảng trống kỹ năng đã hoạt động và có kiểm thử xác minh. Tuy nhiên giá trị thực tiễn của tính năng còn nhiều hạn chế: kết quả luôn bị gắn mức bán phần (`PARTIAL`) do chỉ dựa vào kỹ năng tự khai báo (`SELF_DECLARED_ONLY`), chưa có bộ đối chiếu ngữ nghĩa, chưa có bằng chứng kỹ năng được xác thực (`NOT_AVAILABLE`), và luồng sinh viên tự cập nhật `user_skills` ở trang hồ sơ cá nhân hiện chưa hoàn thiện.

**s. Bằng chứng mã nguồn**

- Điểm cuối API: `src/api/dean/ddss_skill_gap.php`.
- Lớp miền: `src/modules/Ddss/Domain/SkillGapCalculator.php`, `src/modules/Ddss/Domain/ReviewedSkillMap.php`.
- Kiểm thử xác minh: `src/tests/test_ddss_core.php`, `src/tests/test_ddss_academic_intelligence.php`, `src/tests/test_ddss_http_integration.php`.

---

### 8.6. Mô phỏng kịch bản What-If, xuất báo cáo DDSS và giao diện bảng điều hành quản trị

**a. Mã chức năng**

- Mã chức năng chính: `FN-G15-06`
- Các chức năng con:
  - `FN-G15-06.1`: Mô phỏng tác động kịch bản giả định What-If không ghi thay đổi dữ liệu thật (hạn mức, điều kiện, cơ cấu hội đồng, phân bổ lại)
  - `FN-G15-06.2`: Xuất gói dữ liệu phân tích DDSS định dạng JSON tách bạch khỏi chứng thực chuỗi khối
  - `FN-G15-06.3`: Giao diện bảng điều hành quản trị Executive Bento đa thẻ dành cho Ban chủ nhiệm khoa

**b. Mô tả chức năng**

Chức năng cung cấp hai dịch vụ hậu cần cấp cao (mô phỏng kịch bản giả định What-If trên bộ nhớ và xuất dữ liệu phân tích) cùng toàn bộ giao diện bảng điều hành trực quan của Ban chủ nhiệm khoa (tích hợp phân tích phễu, tải hướng dẫn, hội đồng, khoảng trống kỹ năng, mô phỏng và đối chiếu benchmark). Kiểm tra mã nguồn trực tiếp cho thấy tầng backend API mô phỏng và xuất báo cáo hoạt động sạch và chỉ đọc, nhưng tầng giao diện JavaScript phía trình duyệt vẫn đang chứa nhiều số liệu giả lập và nhãn xác thực chuỗi khối viết cứng làm sai lệch nguyên tắc hiển thị trung thực dữ liệu hệ thống.

**c. Mục đích**

- Cho phép Trưởng khoa và Quản trị viên học vụ thử nghiệm trước tác động của việc điều chỉnh trần hướng dẫn, nới/siết điều kiện đủ bảo vệ, thay đổi cơ cấu hội đồng hoặc phân bổ lại sinh viên trên bản sao bộ nhớ mà không chạm vào cơ sở dữ liệu thật.
- Cung cấp màn hình điều hành tổng hợp giúp lãnh đạo khoa ra quyết định nhanh trên các thẻ điều hành thống nhất.

**d. Tác nhân tham gia**

- Tác nhân chính: Trưởng khoa (Dean), Quản trị viên học vụ (truy cập đầy đủ mô phỏng và xuất báo cáo); Thư ký khoa (truy cập xem bảng điều hành, bị hạn chế ở cổng mô phỏng và xuất nếu kiểm tra đúng quyền vai trò của nhóm hai vai trò).

**e. Điều kiện trước**

- Với cổng API mô phỏng: bắt buộc phương thức HTTP POST, vai trò trưởng khoa hoặc quản trị viên học vụ, mã CSRF hợp lệ, và kích thước phần thân JSON không vượt quá 16.384 byte.
- Với cổng xuất báo cáo: vai trò trưởng khoa hoặc quản trị viên học vụ và ngữ cảnh hợp lệ.
- Với bảng điều hành giao diện: người dùng có quyền vào phân hệ điều hành của khoa.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Loại kịch bản mô phỏng What-If | Chuỗi lựa chọn | Có (khi mô phỏng) | Biểu mẫu / JSON POST | Chỉ nhận 4 loại: `quota`, `eligibility`, `council_structure`, `redistribution` | Xác định mô hình giả định cần chạy |
| Tham số giả định theo kịch bản | Đối tượng JSON | Có (khi mô phỏng) | Biểu mẫu giao diện mô phỏng | Tổng tải trọng thân yêu cầu <= 16.384 byte | Chứa trần mới, ngưỡng điều kiện hoặc cấu hình chia lại tải |
| Mã bảo mật CSRF | Chuỗi ký tự | Có (khi POST) | Phiên làm việc người dùng | Khớp mã phiên hiện tại | Chống giả mạo yêu cầu mô phỏng |
| Bộ lọc hiển thị trên dashboard | Chuỗi lựa chọn | Không | Thanh công cụ giao diện | Gồm bộ lọc giai đoạn và bộ lọc loại hình công việc | Điều khiển lọc thẻ hiển thị trên giao diện |

**g. Quy trình nghiệp vụ**

1. **Luồng Backend mô phỏng What-If**:
   - Xác thực phương thức POST, vai trò trưởng khoa/quản trị viên, mã CSRF và giới hạn kích thước JSON 16.384 byte.
   - Đọc ảnh chụp dữ liệu thật từ `FN-G15-01`, sao chép sang mô hình giả định trong bộ nhớ RAM và chạy mô phỏng tương ứng với 1 trong 4 kịch bản (`quota`, `eligibility`, `council_structure`, `redistribution`).
   - Trả về kết quả so sánh trước – sau kèm ba cờ khẳng định bất biến: là mô phỏng (`is_simulation = true`), không sửa dữ liệu chính thức (`official_data_modified = false`) và chỉ mang tính tư vấn (`advisory_only = true`).
2. **Luồng Backend xuất dữ liệu DDSS**:
   - Đọc tổng hợp các kết quả phân tích của ngữ cảnh và đóng gói định dạng JSON kèm nhãn minh bạch không khẳng định chứng thực số hay chuỗi khối (`certification = NOT_CLAIMED`, `trust_verification = NOT_PERFORMED`, `blockchain = NOT_ASSERTED`).
3. **Thực trạng luồng giao diện Bảng điều hành DDSS**:
   - Trang điều hành hiển thị 6 thẻ điều hướng (bao gồm dữ liệu tổng hợp hỗ trợ giám sát và thẻ benchmark đối chứng).
   - Dù có kết nối các điểm cuối API DDSS thật, tệp JavaScript điều khiển giao diện hiện còn giữ lại hàng loạt chuỗi số liệu thống kê giả lập viết cứng (như số sinh viên đã ghép, tổng số giảng viên, mật độ tải trung bình, hồ sơ cụ thể, tên học kỳ) và các nhãn giả mạo xác nhận chuỗi khối (`On-Chain Verified`, `Ethereum Sepolia Verified`, dòng chú thích `VERIFIED SYNTHETIC BASELINE`) thay vì lấy hoàn toàn từ kết quả phản hồi của API hoặc phân hệ tin cậy.
   - Các nút đặt lại mô phỏng, khung lịch sử mô phỏng và một tùy chọn lọc đồ án môn học có mặt trên mã giao diện HTML nhưng không có hàm xử lý JavaScript tương ứng; bộ lọc trên thanh công cụ mới chỉ ẩn/hiện phần tử giao diện tại chỗ chứ chưa gọi lọc lại dữ liệu từ API.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Trưởng khoa / Quản trị viên | Mở bảng điều hành DDSS | Nạp khung giao diện Executive Bento cùng các thẻ và tệp dữ liệu đối chứng |
| 2 | Giao diện trình duyệt | Khởi chạy tập lệnh nạp dữ liệu từ các điểm cuối DDSS | Gửi yêu cầu lấy ngữ cảnh, phễu, tải, hội đồng, kỹ năng (nhưng vẫn xen kẽ giá trị viết cứng dự phòng/tĩnh) |
| 3 | Trưởng khoa / Quản trị viên | Điều chỉnh tham số kịch bản What-If và nhấn chạy mô phỏng | Gửi POST JSON (<= 16.384 byte) kèm CSRF tới điểm cuối mô phỏng |
| 4 | Bộ mô phỏng miền | Nạp ảnh chụp chỉ đọc và tính tác động của kịch bản trên bộ nhớ | Trả về sai khác dự kiến kèm cờ xác nhận không thay đổi dữ liệu gốc |
| 5 | Trưởng khoa / Quản trị viên | Chọn xuất báo cáo phân tích DDSS | Trả về tệp JSON báo cáo kèm khẳng định rõ không thực hiện chứng thực chuỗi khối |

**i. Luồng thay thế**

- **Chuyển đổi giữa 6 thẻ trên bảng điều hành**: Người dùng có thể chuyển qua lại giữa thẻ tổng quan điều hành, phễu, tải hướng dẫn, hội đồng, kỹ năng/mô phỏng, khung hỗ trợ giám sát và thẻ benchmark hiệu năng trên cùng giao diện.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Tải trọng mô phỏng vượt 16.384 byte hoặc sai kịch bản**: Điểm cuối mô phỏng từ chối phân tích và trả mã lỗi HTTP 400.
- **Thao tác nút đặt lại mô phỏng hoặc xem lịch sử mô phỏng trên giao diện**: Do không có hàm lắng nghe sự kiện trong JavaScript, thao tác bấm nút không tạo ra phản hồi thực thi.
- **Bộ lọc loại hình chọn đồ án môn học**: Tùy chọn lọc này trên giao diện chưa được ánh xạ xử lý trong tệp kịch bản điều khiển trình duyệt.

*Ngoại lệ đề xuất:*

- Gỡ bỏ toàn bộ số liệu và huy hiệu `On-Chain Verified` / `Ethereum Sepolia Verified` viết cứng trong JavaScript giao diện, thay bằng trạng thái tải/rỗng/bán phần trung thực theo phản hồi thật của API và nối hàm xử lý cho nút đặt lại và lịch sử mô phỏng.

**k. Quy tắc nghiệp vụ**

- `BR-G15-15`: Bất biến phi xâm lấn của mô phỏng – mọi phép chạy What-If chỉ tính toán trên cấu trúc tạm trong bộ nhớ, trả cờ `official_data_modified = false` và không bao giờ phát lệnh ghi SQL.
- `BR-G15-16`: Ranh giới xuất dữ liệu DDSS – dữ liệu xuất của DDSS tuyệt đối không được nhận vơ là chứng chỉ đã xác thực hay đã neo chuỗi khối (`blockchain = NOT_ASSERTED`).
- `BR-G15-17`: Quy tắc hiển thị trung thực trên giao diện – giao diện không được tự bịa ra con số tổng hợp hoặc gắn nhãn xác thực chuỗi khối giả nếu API không cung cấp bằng chứng xác thực tương ứng. **Trạng thái thực tế trên mã nguồn**: VI PHẠM NGHIÊM TRỌNG trên tệp JavaScript giao diện DDSS hiện tại khi vẫn chứa các con số và huy hiệu `On-Chain Verified` viết cứng.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Tệp JavaScript điều hành DDSS chứa nhiều số liệu giả lập và huy hiệu xác thực chuỗi khối viết cứng; (2) Nút đặt lại mô phỏng và vùng lịch sử mô phỏng tồn tại trong HTML nhưng bị bỏ quên chưa lập trình sự kiện; (3) Lựa chọn lọc đồ án môn học không được ánh xạ trong JavaScript, và bộ lọc chỉ ẩn/hiện phần tử giao diện chứ chưa đồng bộ truy vấn lại API backend.

**l. Dữ liệu đầu ra**

- Từ API mô phỏng: Bảng so sánh chỉ số gốc và chỉ số sau mô phỏng kèm cờ bất biến (`is_simulation`, `official_data_modified`, `advisory_only`).
- Từ API xuất: Gói JSON dữ liệu phân tích DDSS kèm khai báo miễn trừ chứng thực chuỗi khối.
- Trên giao diện web: Trang điều hành tổng hợp gồm biểu đồ, thẻ cảnh báo, khối điều khiển mô phỏng và thẻ benchmark.

**m. Điều kiện sau**

- **Khi thành công**: Lãnh đạo khoa xem được tác động giả định của kịch bản chính sách hoặc tải bản xuất JSON phân tích mà dữ liệu học vụ gốc giữ nguyên vẹn 100%.
- **Khi thất bại**: API trả về lỗi 400/403 rõ ràng; không có thay đổi nào xảy ra trong cơ sở dữ liệu.

**n. Dữ liệu liên quan**

- Sử dụng chung ảnh chụp chỉ đọc từ các bảng nguồn trong `FN-G15-01` (`users`, `topics`, `registrations`, `thesis_milestones`, `enterprise_internships`, `defenses`, `defense_councils`, `grades`). Không tạo hay cập nhật bản ghi bảng nghiệp vụ nào khi chạy mô phỏng hoặc xuất dữ liệu.

**o. Mối liên hệ với các chức năng khác**

- Tổng hợp kết quả hiển thị và tham số từ toàn bộ `FN-G15-01` đến `FN-G15-05`.
- Nhúng thêm thành phần tóm tắt từ dịch vụ hỗ trợ giám sát quản lý trên trang điều hành của Trưởng khoa.

**p. Kỹ thuật triển khai**

Phía máy chủ cài đặt trình mô phỏng thuần túy sử dụng bản sao trong bộ nhớ của đối tượng ảnh chụp bất biến, kiểm soát dung lượng JSON đầu vào tối đa 16 KB và bảo vệ POST bằng mã CSRF. Phía giao diện trình duyệt xây dựng theo phong cách Executive Bento sử dụng HTML kết hợp JavaScript thuần gọi các API JSON, nhưng còn pha trộn các đoạn dựng chuỗi DOM chứa dữ liệu mẫu viết cứng từ giai đoạn nguyên mẫu.

**q. Ý nghĩa thực tiễn**

Nếu phần giao diện được dọn sạch các giá trị giả lập viết cứng, chức năng sẽ trở thành công cụ hoạch định kịch bản điều hành hữu hiệu cho Trưởng khoa trước mỗi đợt đăng ký hoặc phân công hội đồng. Trong trạng thái hiện tại, số liệu tĩnh và huy hiệu chuỗi khối giả lập trên JavaScript có thể gây hiểu nhầm nghiêm trọng cho người điều hành nếu thiếu cảnh giác.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Lớp backend gồm API mô phỏng 4 kịch bản What-If, API xuất dữ liệu trung thực và giao diện HTML nền đã triển khai và có kiểm thử cho API/UI lõi. Tuy nhiên chức năng vẫn ở mức còn hạn chế nghiêm trọng ở tầng giao diện JavaScript: hàng loạt số liệu giả lập (408, 572, 162, 48/60, 6.8, 410, #764, #765) và nhãn giả mạo `On-Chain Verified` / `Ethereum Sepolia Verified` / `VERIFIED SYNTHETIC BASELINE` vẫn tồn tại viết cứng trong mã nguồn JavaScript; hai thành phần giao diện mô phỏng (đặt lại và lịch sử) chưa được nối sự kiện xử lý; và bộ lọc trên thanh công cụ chưa đồng bộ truy vấn lại API backend.

**s. Bằng chứng mã nguồn**

- Điểm cuối API: `src/api/dean/ddss_simulate.php` (giới hạn thân 16.384 byte), `src/api/dean/ddss_export.php`.
- Lớp ứng dụng & miền mô phỏng: `src/modules/Ddss/Domain/WhatIfSimulator.php`, `src/modules/Ddss/Application/DdssService.php`, `src/modules/Ddss/Application/ExecuteVersionedPolicy.php`.
- Giao diện & JavaScript (có sai lệch viết cứng / chưa nối): `src/dean/dashboard.php` (dòng 320 `COURSE_PROJECT`, dòng 454–499 `SupervisionSupportBridge::managementDashboard()`, dòng 659 `btnResetSimulation`, dòng 675 `simulationHistoryContainer`, dòng 700 nạp `ddss-academic-benchmark.v1.json`); `src/assets/js/ddss-dashboard.js` (các dòng viết cứng: 128 tên học kỳ, 144 `'DỮ LIỆU HỆ THỐNG THẬT • VERIFIED SYNTHETIC BASELINE'`, 221 `'Đã ghép 408 sinh viên'`, 249 fallback `572`, 287–290 `'12 GV (0 SV)'`/`'10 SV / giảng viên'`/`'162 hồ sơ vào 12 giảng viên'`, 297 & 304–312 `'48/60 giảng viên'`/`'6.8 SV/GV'`/`'0 GV (100% tuân thủ trần)'`, 332 `'410 sinh viên'`, 358–375 `'On-Chain Verified'`/`'2 hồ sơ (#764, #765)'`/`'Ethereum Sepolia Verified'`, 465–466 & 477 & 522 `'60 giảng viên'`/`'48 GV đang hướng dẫn · 12 GV trống'`/`'Trần: 10'`).
- Kiểm thử xác minh: `src/tests/test_ddss_ui.php`, `src/tests/test_ddss_academic_presentation.php`, `src/tests/test_ddss_api_contract.php`, `src/tests/test_ddss_rc11_integration.php`.

---

## Tổng kết nhóm 15: Hệ hỗ trợ ra quyết định – DDSS

- **Tổng số chức năng chính**: 6 chức năng (`FN-G15-01` đến `FN-G15-06`).
- **Tổng số chức năng con**: 15 chức năng con.
- **Thống kê theo 6 nhãn trạng thái chuẩn**:
  - `Đã triển khai và có bằng chứng hoạt động`: 2 chức năng (`FN-G15-02`, `FN-G15-04`).
  - `Đã triển khai nhưng còn hạn chế`: 4 chức năng (`FN-G15-01`, `FN-G15-03`, `FN-G15-05`, `FN-G15-06`).
  - `Đang triển khai hoặc chưa hoàn chỉnh`: 0 chức năng.
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: 0 chức năng.
  - `Được đề xuất nhưng chưa triển khai`: 0 chức năng.
  - `Chưa đủ bằng chứng để xác định`: 0 chức năng.

### Bảng tổng hợp chức năng nhóm 15

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai | Hạn chế / Lưu ý chính |
| :--- | :--- | :--- | :--- | :--- |
| `FN-G15-01` | Khởi tạo ngữ cảnh quản trị và đọc ảnh chụp dữ liệu (Snapshot) cô lập nhất quán | 3 | `Đã triển khai nhưng còn hạn chế` | Sổ đăng bộ (4/4), lõi (73/73) và chính sách (97/97) pass; nhưng 4 bộ test API/App/Presentation fail trên container do `JsonScopeProvider` và 2 bộ bị block thiếu fixture DB riêng |
| `FN-G15-02` | Phân tích phễu tiến độ thực hiện và cảnh báo sớm trễ hạn học vụ | 2 | `Đã triển khai và có bằng chứng hoạt động` | Hoạt động đúng hợp đồng phễu 6 cổng và SLA trạm 1 khóa luận; tự hạ cấp `PARTIAL` khi thiếu chính sách cảnh báo xác minh |
| `FN-G15-03` | Phân tích tải hướng dẫn và giải quyết ưu tiên định mức theo chính sách có phiên bản | 3 | `Đã triển khai nhưng còn hạn chế` | Máy tính và thứ bậc ưu tiên chạy đúng, nhưng chính sách tham chiếu `v1.1.0` đang ở trạng thái `CONFLICTING` / chưa ký duyệt phạm vi |
| `FN-G15-04` | Tối ưu hóa phân công hội đồng bảo vệ hỗ trợ quyết định | 2 | `Đã triển khai và có bằng chứng hoạt động` | Thuật toán quay lui + cân bằng tải v1.1.0 hoạt động tốt trong phạm vi 1..50 hồ sơ và kiểm tra COI |
| `FN-G15-05` | Phân tích khoảng trống kỹ năng tự khai báo và đã rà soát | 2 | `Đã triển khai nhưng còn hạn chế` | Luôn trả về `PARTIAL` với `SELF_DECLARED_ONLY` và `verified_skill_evidence = NOT_AVAILABLE` |
| `FN-G15-06` | Mô phỏng kịch bản What-If, xuất báo cáo DDSS và giao diện bảng điều hành quản trị | 3 | `Đã triển khai nhưng còn hạn chế` | Backend mô phỏng/xuất chuẩn xác, nhưng `ddss-dashboard.js` còn chứa số liệu và huy hiệu `On-Chain Verified` viết cứng; thiếu hàm cho 2 nút giao diện |

### Sai lệch giữa tài liệu thiết kế / hợp đồng nghiệp vụ và mã nguồn hiện trạng

| Hạng mục đối chiếu | Quy định thiết kế / Hợp đồng nghiệp vụ | Hiện trạng xác minh trong mã nguồn | Mức độ ảnh hưởng |
| :--- | :--- | :--- | :--- |
| Hiển thị dữ liệu thật và không khẳng định chuỗi khối giả trên giao diện (`FN-G15-06`) | Giao diện không được dùng số liệu viết cứng hay gắn nhãn `On-Chain Verified` khi không kiểm chứng qua cổng Tin cậy; dữ liệu rỗng hoặc lỗi phải hiển thị trung thực. | `src/assets/js/ddss-dashboard.js` (các dòng 128, 144, 221, 249, 287–290, 297, 304–312, 332, 358–375, 465–466, 477, 522) vẫn chứa nhiều số liệu giả lập (`408`, `572`, `162`, `48/60`, `6.8`, `410`, `#764, #765`) và chuỗi `'On-Chain Verified'`, `'Ethereum Sepolia Verified'`, `'VERIFIED SYNTHETIC BASELINE'`. | Nghiêm trọng |
| Đấu nối nút điều khiển mô phỏng và bộ lọc trên `dean/dashboard.php` | Mọi nút bấm và bộ lọc trên giao diện điều hành phải có xử lý tương tác thực tế. | `btnResetSimulation` (dòng 659) và `simulationHistoryContainer` (dòng 675) trong `src/dean/dashboard.php` chưa được gán sự kiện trong `ddss-dashboard.js`; tùy chọn `COURSE_PROJECT` (dòng 320) không có ánh xạ JavaScript; bộ lọc giai đoạn và loại công việc mới chỉ ẩn/hiện phần tử DOM thay vì truy vấn API. | Trung bình |
| Trạng thái hiệu lực của chính sách quy định (`REGULATORY_SOURCE_MATRIX`) | Cần chính sách được hội đồng chuyên môn phê duyệt và ký nguồn (`INSTITUTIONALLY_APPROVED`, `SIGNED_SOURCE_VERIFIED`) để đạt chế độ `OPERATIONAL_ADVISORY`. | `docs/ddss/policies/REGULATORY_SOURCE_MATRIX.md` và `policy_v1.1.0_official.json` vẫn ở trạng thái `CONFLICTING` và `approval_scope: NONE` do mâu thuẫn nội dung dự thảo 339/QĐ-ĐHKTCN. | Trung bình |
| Làm mới trạng thái khóa tài khoản tại cổng API DDSS (`AUD-SEC-16`) | API bảo mật cần tái kiểm tra trạng thái tài khoản mỗi 300 giây như quy chuẩn `checkLogin()`. | `src/modules/Ddss/Presentation/Http/DdssEndpoint.php` (dòng 21) chỉ gọi `isLoggedIn()` nên không kích hoạt làm mới trạng thái `account_status` định kỳ 300 giây. | Trung bình |
