# Nhóm 13: Hồ sơ học thuật điện tử (E-Profile)

Nhóm chức năng này quản trị việc tổng hợp, chiếu dữ liệu có phân quyền, tra cứu, in ấn, xác thực công khai Hồ sơ học thuật điện tử (Electronic Academic Profile – viết tắt: E-Profile) và tách biệt ranh giới giữa hồ sơ học thuật chính thức do nhà trường xác nhận với hồ sơ cá nhân tự quản lý của người học. Toàn bộ lớp trình bày và nghiệp vụ tuân thủ nguyên tắc chỉ đọc (read-only), phân loại nguồn gốc chứng cứ theo thẩm quyền học thuật và tách bạch dữ liệu chưa chốt khỏi kết quả học tập chính thức.

---

### 8.1. Tổng hợp mô hình đọc Hồ sơ học thuật điện tử theo phạm vi phân quyền

**a. Mã chức năng**

- Mã chức năng chính: `FN-G13-01`
- Các chức năng con:
  - `FN-G13-01.1`: Kiểm tra thẩm quyền tác nhân và xác định phạm vi dữ liệu được phép truy cập
  - `FN-G13-01.2`: Xác định lộ trình tốt nghiệp (Khóa luận, Thực tập hoặc Không xác định) và giải quyết xung đột nguồn
  - `FN-G13-01.3`: Tổng hợp bản chiếu dữ liệu chỉ đọc và gắn nhãn nguồn gốc thẩm quyền cho từng thành phần

**b. Mô tả chức năng**

Chức năng này thu thập dữ liệu học vụ từ các nguồn nghiệp vụ gốc đang vận hành (tài khoản người học, đăng ký đề tài, thực tập doanh nghiệp, báo cáo tiến độ, lịch sử nộp bài, hồ sơ bảo vệ và bảng điểm) để tổng hợp thành một mô hình đọc thống nhất (Read Model) đại diện cho Hồ sơ học thuật điện tử của sinh viên. Quá trình tổng hợp áp dụng cơ chế lọc theo vai trò của người yêu cầu nhằm bảo đảm mỗi tác nhân chỉ nhận được tập trường dữ liệu tương ứng với trách nhiệm chuyên môn, đồng thời che giấu kết quả đánh giá cuối cùng cho đến khi trạng thái chấm điểm được chốt chính thức.

**c. Mục đích**

- Cung cấp nguồn sự thật hợp nhất (Single Read Projection) về hành trình thực hiện đồ án, khóa luận hoặc thực tập của sinh viên mà không làm phát sinh bảng sao chép dữ liệu trùng lặp gây sai lệch.
- Bảo vệ tính bí mật và toàn vẹn phân quyền thông qua kiểm soát truy cập dựa trên vai trò (RBAC – Role-Based Access Control) và phòng chống truy cập trái phép theo mã định danh đối tượng (IDOR – Insecure Direct Object Reference).
- Chuẩn hóa nhãn phân loại thẩm quyền dữ liệu cho người tiêu thụ dữ liệu tuyến sau, tránh nhầm lẫn giữa dữ liệu chính thức của nhà trường và dữ liệu tự khai báo hoặc gợi ý phân tích.

**d. Tác nhân tham gia**

- Tác nhân chính: Hệ thống tổng hợp hồ sơ học thuật (được kích hoạt bởi các cổng truy cập vai trò).
- Tác nhân phụ:
  - Sinh viên: Chỉ được phép yêu cầu tổng hợp hồ sơ của chính bản thân.
  - Giảng viên hướng dẫn: Được phép yêu cầu tổng hợp hồ sơ của các sinh viên thuộc phạm vi hướng dẫn đồ án hoặc giám sát thực tập.
  - Ban chủ nhiệm khoa / Thư ký khoa / Quản trị viên học vụ: Được phép yêu cầu tổng hợp toàn bộ hồ sơ học thuật của sinh viên trong phạm vi quản lý.
  - Hệ thống nguồn dữ liệu học vụ (CSDL quan hệ): Cung cấp bản ghi gốc của các hoạt động học thuật.

**e. Điều kiện trước**

- Tác nhân yêu cầu đã được xác thực phiên đăng nhập hợp lệ và có mã vai trò, mã định danh người dùng xác định.
- Mã định danh sinh viên mục tiêu là số nguyên dương hợp lệ và tài khoản sinh viên tương ứng tồn tại, chưa bị xóa mềm.
- Người dùng thuộc nhóm quản trị hệ thống thuần kỹ thuật hoặc doanh nghiệp bên ngoài không được phép kích hoạt mô hình đọc này.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã tác nhân yêu cầu | Số nguyên | Có | Phiên đăng nhập đã xác thực | Lớn hơn 0 | Định danh người dùng đang yêu cầu xem hồ sơ |
| Vai trò tác nhân | Chuỗi ký tự | Có | Phiên đăng nhập đã xác thực | Thuộc tập vai trò hợp lệ; hệ thống từ chối vai trò kỹ thuật hoặc doanh nghiệp | Quyết định loại bản chiếu và quy tắc lọc dữ liệu |
| Mã sinh viên mục tiêu | Số nguyên | Có | Tham số truy vấn hoặc mã phiên bản thân | Lớn hơn 0 | Định danh sinh viên cần tổng hợp Hồ sơ học thuật điện tử |
| Danh sách đăng ký được phép | Mảng số nguyên | Không | Truy vấn phạm vi phân công hướng dẫn | Bắt buộc tính toán khi tác nhân là giảng viên | Giới hạn các bản ghi đăng ký đề tài giảng viên được xem |
| Danh sách thực tập được phép | Mảng số nguyên | Không | Truy vấn phạm vi giám sát thực tập | Bắt buộc tính toán khi tác nhân là giảng viên | Giới hạn các bản ghi thực tập doanh nghiệp giảng viên được xem |

**g. Quy trình nghiệp vụ**

1. Tiếp nhận yêu cầu tổng hợp Hồ sơ học thuật điện tử kèm ngữ cảnh tác nhân và mã sinh viên.
2. Thực thi kiểm tra phân quyền: xác định danh sách mã đăng ký và mã thực tập hợp lệ đối với vai trò giảng viên, kiểm tra trùng khớp mã người dùng đối với vai trò sinh viên, hoặc cấp phạm vi toàn bộ đối với cấp quản lý học vụ.
3. Truy xuất thông tin định danh học vụ cơ bản của sinh viên từ nguồn tài khoản.
4. Truy xuất song song dữ liệu theo hai nhánh: đăng ký đề tài khóa luận (và báo cáo, bài nộp, lịch bảo vệ, bảng điểm, đánh giá chuẩn hóa) cùng hồ sơ thực tập doanh nghiệp (và báo cáo tuần, đánh giá doanh nghiệp).
5. Xác định lộ trình tốt nghiệp hiện hành dựa trên điều kiện đủ làm khóa luận và sự tồn tại của hồ sơ thực tập hoặc đăng ký truyền thống; đánh dấu trạng thái không xác định nếu phát hiện xung đột dữ liệu giữa hai nhánh.
6. Áp dụng chính sách chiếu dữ liệu (Projection Policy): ẩn điểm trung bình tích lũy (GPA – Grade Point Average) và tín chỉ nếu người xem là giảng viên; ẩn kết quả đánh giá cuối cùng nếu trạng thái chấm điểm chưa đạt mức chốt chính thức.
7. Đóng gói kết cấu bản chiếu kèm thông tin phiên bản lược đồ, cờ chỉ đọc và siêu dữ liệu nguồn gốc chứng cứ cho từng khối dữ liệu.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Tác nhân hợp lệ | Gửi yêu cầu lấy Hồ sơ học thuật điện tử của một sinh viên xác định | Tiếp nhận thông tin tác nhân, vai trò và mã sinh viên |
| 2 | Hệ thống phân quyền | Đối chiếu vai trò và truy vấn phạm vi giám sát của tác nhân đối với sinh viên | Trả về cấu trúc phạm vi được phép gồm loại bản chiếu và tập mã bản ghi cho phép |
| 3 | Hệ thống nguồn học vụ | Kiểm tra sự tồn tại của sinh viên mục tiêu | Trả về thông tin định danh, lớp, khoa, GPA, tổng tín chỉ và điều kiện làm khóa luận |
| 4 | Hệ thống tổng hợp | Truy xuất hồ sơ đăng ký đề tài, thực tập, báo cáo tiến độ, bài nộp, lịch bảo vệ, điểm và phản biện chuẩn hóa theo tập mã cho phép | Hợp nhất dữ liệu chi tiết theo trình tự thời gian |
| 5 | Hệ thống chính sách | Xác định lộ trình tốt nghiệp, kiểm tra điều kiện phát hành điểm chính thức và lọc bớt trường nhạy cảm theo vai trò | Gắn trạng thái không khả dụng hoặc chưa chốt cho các hạng mục chưa đủ điều kiện công bố |
| 6 | Hệ thống tổng hợp | Chuẩn hóa hành trình học tập theo thứ tự thời gian và gán nhãn nguồn gốc cho từng phần | Trả về cấu trúc Hồ sơ học thuật điện tử chỉ đọc hoàn chỉnh |

**i. Luồng thay thế**

- **Truy cập bởi giảng viên hướng dẫn**: Khi tác nhân có vai trò giảng viên và có ít nhất một đăng ký hoặc thực tập được phân công với sinh viên mục tiêu, hệ thống chỉ truy vấn những bản ghi thuộc phạm vi phân công đó và loại bỏ thông tin điểm trung bình tích lũy cùng số tín chỉ khỏi bản chiếu trả về.
- **Truy cập bởi quản lý học vụ**: Khi tác nhân là trưởng khoa, thư ký khoa hoặc quản trị viên học vụ, hệ thống cấp phạm vi toàn phần đối với sinh viên mục tiêu mà không cần kiểm tra phân công hướng dẫn, nhưng vẫn giữ nguyên quy tắc chỉ phát hành điểm cuối cùng khi đã chốt điểm.
- **Sinh viên đi theo lộ trình thực tập doanh nghiệp**: Khi sinh viên chưa đủ điều kiện làm khóa luận hoặc đã tham gia thực tập doanh nghiệp, hệ thống chuyển nhánh chính sang hồ sơ thực tập doanh nghiệp và bổ sung đánh giá từ doanh nghiệp sau khi được chốt.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Từ chối vai trò không được phép hoặc vai trò giả mạo**: Khi tác nhân là quản trị viên kỹ thuật, doanh nghiệp hoặc chuỗi vai trò không hợp lệ, hệ thống ném ngoại lệ từ chối truy cập ngay trước khi truy vấn dữ liệu chi tiết.
- **Sinh viên xem hồ sơ người khác**: Khi tác nhân là sinh viên nhưng mã sinh viên mục tiêu khác với mã phiên đăng nhập, hệ thống ném ngoại lệ từ chối truy cập.
- **Giảng viên không có quan hệ hướng dẫn**: Khi giảng viên không có bản ghi đăng ký đề tài hoặc thực tập nào gắn với sinh viên mục tiêu, hệ thống chặn truy cập.
- **Sinh viên không tồn tại**: Khi truy vấn người học không trả về bản ghi hợp lệ, hệ thống từ chối xử lý và báo lỗi không tìm thấy hồ sơ.
- **Xung đột lộ trình**: Khi tồn tại đồng thời hồ sơ thực tập doanh nghiệp và đăng ký đề tài truyền thống gây mâu thuẫn ngữ nghĩa, hệ thống đặt loại lộ trình thành không xác định và gắn cờ xung đột trong trạng thái xác định lộ trình.

*Ngoại lệ đề xuất:*

- Bổ sung cảnh báo tường minh ở mức nghiệp vụ khi phát hiện sinh viên đã bị gắn cờ xóa mềm nhưng còn bản ghi đăng ký đang hoạt động.

**k. Quy tắc nghiệp vụ**

- `BR-G13-01`: Tách biệt thẩm quyền đọc – chỉ sinh viên (chính chủ), giảng viên (được phân công hướng dẫn/giám sát) và quản lý học vụ mới có quyền đọc; giảng viên không được xem điểm GPA và số tín chỉ tích lũy của sinh viên.
- `BR-G13-02`: Quy tắc phát hành điểm chính thức – kết quả đánh giá cuối cùng của khóa luận và điểm đánh giá thực tập doanh nghiệp chỉ được đưa vào bản chiếu khi trạng thái chấm điểm đạt mức đã chốt chính thức (`finalized`); trường hợp đang chờ chấm hoặc bị gắn cờ sẽ trả về trạng thái chưa phát hành.
- `BR-G13-03`: Phân định nguồn gốc chứng cứ – thành phần đồ án môn học được đánh dấu cố định là chưa triển khai theo thiết kế (`NOT_IMPLEMENTED_BY_DESIGN`); thành phần kỹ năng và năng lực được gắn nhãn không mang tính thẩm quyền (`NOT_AUTHORITATIVE`); thành phần kết quả cuối cùng mang nhãn nguồn nghiệp vụ chính thức (`EXISTING_OPERATIONAL_SOURCES`).
- `BR-G13-04`: Tính bất biến chỉ đọc – mô hình đọc luôn mang nhãn chỉ đọc (`read_only`) và không thực hiện bất kỳ thao tác ghi hoặc cập nhật trạng thái nào lên dữ liệu học vụ gốc.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Truy vấn tìm sinh viên và đề tài hiện kiểm tra điều kiện chưa xóa dựa trên dấu thời gian xóa mềm mà chưa kết hợp kiểm tra đồng thời cờ đánh dấu bản ghi đã xóa.

**l. Dữ liệu đầu ra**

- Cấu trúc Hồ sơ học thuật điện tử ở chế độ chỉ đọc gồm:
  - Siêu dữ liệu lược đồ: phiên bản lược đồ, cờ chỉ đọc, loại bản chiếu, thời điểm tổng hợp.
  - Khối định danh sinh viên: họ tên, mã số, lớp, khoa, trạng thái học vụ, GPA và tín chỉ (bị ẩn ở bản chiếu giảng viên).
  - Khối lộ trình tốt nghiệp và thông tin khóa luận hoặc thực tập doanh nghiệp.
  - Khối báo cáo tiến độ tuần, bài nộp, lịch sử bảo vệ và kết quả cuối cùng (chỉ xuất hiện khi đã chốt điểm).
  - Chuỗi sự kiện hành trình học tập theo thứ tự thời gian kèm phân loại nguồn gốc chứng cứ và danh mục trạng thái phân vùng chưa khả dụng.

**m. Điều kiện sau**

- **Khi thành công**: Trả về đối tượng mô hình đọc hoàn chỉnh theo đúng phạm vi vai trò, sẵn sàng cho lớp hiển thị hoặc in ấn mà không làm thay đổi trạng thái cơ sở dữ liệu.
- **Khi thất bại**: Ném ngoại lệ phân quyền hoặc không tìm thấy thực thể; không rò rỉ dữ liệu một phần của sinh viên sang người yêu cầu không hợp lệ.

**n. Dữ liệu liên quan**

- `users` (PK: `id`): lưu thông tin định danh sinh viên, vai trò, khoa, lớp, GPA, tín chỉ tích lũy, tổng tín chỉ yêu cầu và điều kiện làm khóa luận.
- `registrations` (PK: `id`; FK: `student_id`, `topic_id`, `lecturer_id`, `round_id`): lưu đăng ký đề tài, trạng thái thực hiện, trạng thái đề cương, đạo văn, đủ điều kiện bảo vệ và trạng thái chốt điểm.
- `topics` (PK: `id`; FK: `lecturer_id`, `creator_id`): thông tin tên đề tài, loại hình (`thesis` hoặc `internship`).
- `weekly_reports` (PK: `id`; FK: `registration_id`) và `enterprise_weekly_reports` (PK: `id`; FK: `internship_id`): báo cáo tiến độ tuần của hai nhánh.
- `submissions` (PK: `id`; FK: `registration_id`, `internship_id`): hồ sơ nộp sản phẩm, báo cáo cuối kỳ và thông số kiểm tra đạo văn.
- `defenses` (PK: `id`; FK: `registration_id`, `council_id`, `round_id`): lịch bảo vệ và trạng thái phê duyệt bảo vệ.
- `grades` (PK: `id`; FK: `registration_id`): điểm thành phần, điểm hướng dẫn, phản biện, hội đồng và điểm tổng kết.
- `academic_assessment_records` (PK: `id`; FK: `registration_id`, `actor_id`, `approved_by`): bản ghi đánh giá phản biện và hội đồng có kiểm soát phiên bản và chữ ký phê duyệt.
- `enterprise_internships` (PK: `id`; FK: `enterprise_id`, `student_id`, `topic_id`, `registration_id`, `application_id`) và `enterprise_evaluations` (PK: `id`; FK: `internship_id`): hồ sơ và phiếu chấm 13 tiêu chí của doanh nghiệp.

**o. Mối liên hệ với các chức năng khác**

- Cung cấp đầu vào cốt lõi cho chức năng hiển thị và xuất bản in Hồ sơ học thuật điện tử đa vai trò (`FN-G13-02`).
- Liên kết dữ liệu đầu vào về trạng thái hoàn tất và điểm đã chốt sang quy trình cấp phát và quản trị vòng đời chứng chỉ học thuật (`FN-G16-03`).
- Bị vi phạm ranh giới khi bị tái sử dụng trực tiếp trong trang hồ sơ cá nhân sinh viên (`FN-G13-04`).

**p. Kỹ thuật triển khai**

Chức năng được thiết kế theo kiến trúc sạch phân lớp gồm lớp ứng dụng điều phối, lớp miền chứa chính sách chiếu dữ liệu và giao diện truy vấn trừu tượng, lớp hạ tầng thực thi các câu truy vấn SQL có tham số hóa (Prepared Statements) chống chèn mã SQL (SQL Injection). Logic lọc quyền được tách riêng khỏi giao diện trình bày nhằm bảo đảm dù điểm cuối gọi thay đổi thì quy tắc che giấu GPA và chặn IDOR vẫn bất biến. Kết quả được đóng gói thành đối tượng giá trị bất biến kèm từ điển phân loại nguồn gốc chứng cứ.

**q. Ý nghĩa thực tiễn**

Trong công tác quản lý đào tạo, chức năng giúp sinh viên, giảng viên và lãnh đạo khoa theo dõi một bức tranh nhất quán, minh bạch về toàn bộ quá trình nghiên cứu và thực tập tốt nghiệp mà không cần tổng hợp thủ công từ nhiều biểu mẫu rời rạc. Cơ chế trì hoãn công bố điểm trước khi chốt cũng ngăn chặn các khiếu nại sớm phát sinh từ điểm nháp chưa được hội đồng và khoa phê duyệt.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Mô hình đọc, quy tắc lọc theo phạm vi vai trò, phân định lộ trình khóa luận/thực tập, quy tắc trì hoãn phát hành điểm chưa chốt và gắn nhãn nguồn gốc chứng cứ đã được cài đặt đầy đủ và kiểm chứng qua các bộ kiểm thử tự động mức miền và tích hợp SQL. Hạn chế thực tế nhỏ gồm: nhánh đánh giá đồ án môn học cố định ở trạng thái không triển khai theo thiết kế, dữ liệu kỹ năng chỉ mang tính phi thẩm quyền, và câu truy vấn lọc chưa xóa mềm chỉ kiểm tra cột thời gian xóa mà chưa kiểm tra đồng thời cờ xóa số nguyên.

**s. Bằng chứng mã nguồn**

- Lớp ứng dụng và mô hình đọc: `src/modules/Profile/Application/GetElectronicAcademicProfile.php`, `src/modules/Profile/Application/ProfileProjectionPolicy.php`, `src/modules/Profile/Application/ReadModel/ElectronicAcademicProfile.php`.
- Lớp miền và giao diện truy vấn: `src/modules/Profile/Domain/AuthorizedProfileScope.php`, `src/modules/Profile/Domain/ProfileAccessQueryInterface.php`, `src/modules/Profile/Domain/ProfileSourceQueryInterface.php`, `src/modules/Profile/Domain/ProfileOptionalEvidenceQueryInterface.php`.
- Lớp hạ tầng SQL: `src/modules/Profile/Infrastructure/SqlProfileAccessQuery.php`, `src/modules/Profile/Infrastructure/SqlProfileSourceQuery.php`, `src/modules/Profile/Infrastructure/SqlProfileOptionalEvidenceQuery.php`.
- Lớp cầu nối trình bày: `src/modules/Profile/Presentation/ProfileBridge.php`.
- Kiểm thử xác minh: `src/tests/test_ep02_profile_read_model.php`, `src/tests/test_p01_sql_profile_scope.php`.

---

### 8.2. Tra cứu, hiển thị và xuất bản in Hồ sơ học thuật điện tử đa vai trò

**a. Mã chức năng**

- Mã chức năng chính: `FN-G13-02`
- Các chức năng con:
  - `FN-G13-02.1`: Cổng tra cứu và bản in Hồ sơ học thuật điện tử dành cho sinh viên chính chủ
  - `FN-G13-02.2`: Cổng tra cứu giám sát dành cho giảng viên, thư ký khoa, ban chủ nhiệm khoa và quản trị viên học vụ
  - `FN-G13-02.3`: Kết xuất giao diện tổng hợp trạng thái chứng chỉ số, neo chuỗi khối và nguồn gốc dữ liệu
  - `FN-G13-02.4`: Xuất sổ nhật ký quá trình thực tập sang định dạng PDF phục vụ lưu trữ học vụ

**b. Mô tả chức năng**

Chức năng cung cấp các trang giao diện web riêng biệt theo từng vai trò người dùng để hiển thị trực quan Hồ sơ học thuật điện tử đã tổng hợp từ `FN-G13-01`, hỗ trợ chế độ trình bày chuyên biệt cho bản in ấn trình duyệt, hiển thị thông tin đối soát vòng đời chứng chỉ học thuật và bằng chứng neo chuỗi khối (đối với cổng sinh viên), đồng thời cho phép cán bộ quản lý xuất tệp PDF nhật ký thực tập doanh nghiệp của sinh viên.

**c. Mục đích**

- Mang lại giao diện tra cứu đồng nhất, rõ ràng về trạng thái học vụ, lộ trình báo cáo, kiểm tra đạo văn và trạng thái hoàn tất tốt nghiệp cho từng nhóm đối tượng.
- Bảo đảm khả năng lưu trữ ngoại tuyến hoặc nộp hồ sơ giấy thông qua chế độ bản in chuẩn hóa và tệp PDF nhật ký thực tập.
- Thể hiện minh bạch mức độ tin cậy của từng khối dữ liệu (chính thức của nhà trường, gợi ý phân tích, bằng chứng thời gian tin cậy, neo chuỗi khối).

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên, Giảng viên, Thư ký khoa, Trưởng khoa (Dean), Quản trị viên học vụ (Admin).
- Tác nhân phụ: Hệ thống kiểm chứng chứng chỉ và xác thực neo chuỗi khối (được gọi khi hiển thị hồ sơ sinh viên); trình tạo tài liệu PDF.

**e. Điều kiện trước**

- Người dùng đã đăng nhập thành công và vượt qua kiểm tra vai trò tương ứng với cổng truy cập đang mở.
- Đối với cổng của giảng viên và các cấp quản lý học vụ, tham số mã sinh viên mục tiêu phải được truyền hợp lệ trên đường dẫn truy vấn (lớn hơn hoặc bằng 1).
- Đối với chức năng xuất PDF nhật ký thực tập, sinh viên mục tiêu phải có bản ghi thực tập doanh nghiệp tồn tại trong cơ sở dữ liệu.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã sinh viên mục tiêu | Số nguyên | Tùy cổng | Tham số truy vấn URL | Tùy chọn ở cổng sinh viên (mặc định lấy mã phiên); bắt buộc >= 1 ở cổng cán bộ/giảng viên | Xác định hồ sơ sinh viên cần hiển thị hoặc xuất PDF |
| Ngữ cảnh vai trò hiển thị | Chuỗi ký tự | Có | Cấu hình cổng truy cập theo vai trò | Thuộc tập vai trò được cấp phép | Quyết định ngữ cảnh giao diện và khối chẩn đoán quản trị |
| Cờ chế độ in | Boolean | Không | Tệp cổng in chuyên biệt | Đúng tại cổng in; sai tại cổng xem thông thường | Bật bố cục tối ưu cho in ấn trình duyệt |
| Dữ liệu chứng chỉ sở hữu | Mảng hoặc Rỗng | Không | Cổng chứng chỉ nội bộ (chỉ gọi ở cổng sinh viên) | Rỗng tại các cổng cán bộ/giảng viên | Cung cấp vòng đời chứng chỉ và trạng thái xác thực chuỗi khối để kết xuất |

**g. Quy trình nghiệp vụ**

1. Cổng truy cập xác thực phiên làm việc và kiểm tra vai trò hợp lệ.
2. Phân giải mã sinh viên mục tiêu: nếu là sinh viên truyền mã khác bản thân hoặc truyền mã không hợp lệ thì chặn bằng mã lỗi HTTP tương ứng (400 hoặc 403); nếu là cán bộ không truyền mã hợp lệ thì báo lỗi thiếu tham số.
3. Kích hoạt `FN-G13-01` để thu thập bản chiếu Hồ sơ học thuật điện tử phù hợp vai trò.
4. Tại cổng sinh viên, hệ thống gọi kiểm tra danh sách chứng chỉ học thuật của chính chủ và thực hiện đối soát xác thực trực tiếp nếu chứng chỉ đang ở trạng thái đã phát hành hoặc đã kích hoạt.
5. Chuyển bản chiếu hồ sơ, cờ in và dữ liệu chứng chỉ (nếu có) sang bộ kết xuất giao diện HTML, thực hiện mã hóa chống chèn mã độc (XSS – Cross-Site Scripting) trên toàn bộ chuỗi xuất ra màn hình.
6. Ánh xạ trạng thái sang nhãn tiếng Việt chuẩn hóa, chỉ hiển thị trạng thái xác thực chuỗi khối hợp lệ khi hội đủ tất cả điều kiện kỹ thuật về mã mạng, mã giao dịch, trạng thái biên nhận và khớp gốc Merkle.
7. Với luồng xuất PDF nhật ký thực tập, cán bộ quản lý gọi cổng xuất với mã sinh viên để tải xuống tệp PDF tổng hợp các tuần thực tập và nhận xét.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Người dùng có thẩm quyền | Truy cập trang xem hoặc trang in Hồ sơ học thuật điện tử | Kiểm tra phiên đăng nhập và vai trò |
| 2 | Cổng truy cập vai trò | Kiểm tra tính hợp lệ của mã sinh viên trên tham số URL | Trả lỗi 400 nếu sai định dạng, 403 nếu vượt quyền hoặc tiếp tục nếu hợp lệ |
| 3 | Hệ thống hồ sơ | Gọi tổng hợp bản chiếu chỉ đọc theo vai trò | Nhận mô hình đọc Hồ sơ học thuật điện tử |
| 4 | Hệ thống chứng chỉ (cổng sinh viên) | Lấy danh sách chứng chỉ của sinh viên và kiểm chứng trạng thái thực tế của chứng chỉ đã cấp | Gắn trạng thái vòng đời và kết quả đối soát neo chuỗi khối |
| 5 | Bộ kết xuất giao diện | Mã hóa an toàn toàn bộ dữ liệu và dựng HTML theo bố cục xem hoặc in | Trả về trang HTML Hồ sơ học thuật điện tử hoàn chỉnh |
| 6 | Cán bộ quản lý (tùy chọn) | Kích hoạt xuất tệp PDF nhật ký thực tập của sinh viên | Tạo tài liệu PDF từ thông tin thực tập và báo cáo tuần rồi phát về trình duyệt |

**i. Luồng thay thế**

- **Chế độ xem của giảng viên, thư ký, trưởng khoa, quản trị viên**: Hệ thống bỏ qua bước truy xuất danh sách chứng chỉ số của sinh viên và hiển thị nhãn chưa khả dụng ở khu vực chứng chỉ; riêng vai trò quản trị viên được hiển thị thêm khối chẩn đoán kỹ thuật hệ thống.
- **Mở chế độ bản in sinh viên**: Khi sinh viên mở cổng in chuyên biệt, hệ thống kết xuất giao diện tinh gọn phục vụ lệnh in của trình duyệt với dữ liệu đồng nhất như cổng xem chính.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Tham số mã sinh viên sai định dạng hoặc âm**: Hệ thống trả mã trạng thái 400 và từ chối dựng hồ sơ.
- **Vi phạm kiểm soát truy cập / IDOR**: Hệ thống bắt ngoại lệ từ chối truy cập từ lớp tổng hợp hoặc kiểm tra mã khác chủ sở hữu và trả mã trạng thái 403.
- **Không tìm thấy hồ sơ sinh viên hoặc dữ liệu thực tập**: Trả mã trạng thái 404 khi sinh viên không tồn tại hoặc khi xuất PDF cho sinh viên không có hồ sơ thực tập doanh nghiệp.
- **Lỗi kết nối kiểm chứng chuỗi khối khi mở hồ sơ sinh viên**: Nếu có chứng chỉ ở trạng thái đã phát hành nhưng nút mạng kiểm chứng ngoại tuyến hoặc không đối soát được, giao diện hạ cấp hiển thị trạng thái chưa sẵn sàng hoặc lỗi kiểm chứng thay vì khẳng định giả mạo đã neo thành công.

*Ngoại lệ đề xuất:*

- Bổ sung cơ chế bộ nhớ đệm hoặc kiểm chứng bất đồng bộ khi hiển thị chứng chỉ trên trang hồ sơ sinh viên để tránh nghẽn tải trang nếu nút mạng chuỗi khối phản hồi chậm.

**k. Quy tắc nghiệp vụ**

- `BR-G13-05`: Chống rò rỉ chứng thực giả trên giao diện – giao diện chỉ được hiển thị nhãn xác nhận neo chuỗi khối hợp lệ khi toàn bộ bộ tiêu chí đối soát đồng thời đúng (trạng thái chuỗi đã xác minh, mã mạng trùng khớp mạng thử nghiệm Sepolia, mã trạng thái biên nhận bằng 1, gốc Merkle khớp và định dạng mã băm giao dịch hợp lệ).
- `BR-G13-06`: An toàn hiển thị đầu ra – mọi trường văn bản do người dùng hoặc hệ thống cung cấp đều phải đi qua hàm thoát ký tự đặc biệt HTML trước khi dựng giao diện.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Cổng sinh viên gọi kiểm chứng chứng chỉ đồng bộ trực tiếp trong quá trình tải trang đối với mỗi chứng chỉ đã phát hành hoặc kích hoạt, tạo điểm nghẽn phụ thuộc hạ tầng bên ngoài; (2) Các cổng của quản trị viên, trưởng khoa, giảng viên và thư ký đang truyền giá trị rỗng cho khối chứng chỉ nên không xem được tình trạng chứng chỉ số của sinh viên ngay tại trang E-Profile; (3) Khối chẩn đoán của quản trị viên sử dụng hàm lấy chứng chỉ dựa trên câu lệnh SQL trực tiếp ở lớp trình bày thay vì qua giao diện kho lưu trữ chuẩn; (4) Chức năng xuất PDF riêng tại cổng quản trị hiện chỉ phục vụ nhật ký thực tập doanh nghiệp, chưa xuất PDF bản đầy đủ cho hồ sơ khóa luận.

**l. Dữ liệu đầu ra**

- Trang HTML Hồ sơ học thuật điện tử (phiên bản xem tương tác hoặc bản in).
- Tệp PDF nhật ký quá trình thực tập doanh nghiệp kèm bảng đánh giá từng tuần (khi sử dụng tính năng xuất nhật ký).

**m. Điều kiện sau**

- **Khi thành công**: Người dùng quan sát được thông tin học thuật chính xác theo quyền, có thể thực hiện in ấn hoặc tải tệp nhật ký thực tập.
- **Khi thất bại**: Trả mã lỗi HTTP rõ ràng (400, 403 hoặc 404) cùng thông báo ngắn gọn, không lộ dấu vết lỗi kỹ thuật hay dữ liệu người học khác.

**n. Dữ liệu liên quan**

- Tập bảng đọc chính của Hồ sơ học thuật điện tử (`users`, `registrations`, `topics`, `weekly_reports`, `submissions`, `defenses`, `grades`, `academic_assessment_records`, `enterprise_internships`, `enterprise_weekly_reports`, `enterprise_evaluations`).
- `academic_credentials` (PK: `id`; FK: `registration_id`, `confirmed_by`, `issued_by`, `activated_by`): cung cấp vòng đời chứng chỉ số, ảnh chụp dữ liệu đã ký và mã định danh kiểm chứng công khai để hiển thị trên cổng sinh viên.
- `audit_logs` và bảng liên kết chứng cứ xác thực liên quan khi đối soát chứng chỉ.

**o. Mối liên hệ với các chức năng khác**

- Tiêu thụ trực tiếp kết quả tổng hợp từ `FN-G13-01`.
- Gọi đồng bộ chức năng kiểm chứng chứng chỉ và đối soát neo chuỗi khối từ Nhóm 16 (`FN-G16-03`, `FN-G16-04`, `FN-G16-05`) tại cổng sinh viên.
- Cung cấp liên kết điều hướng sang trang quản lý chứng chỉ số của sinh viên (`FN-G13-03`).

**p. Kỹ thuật triển khai**

Các trang truy cập theo từng vai trò đóng vai trò bộ điều khiển mỏng: xác thực phiên, kiểm tra định dạng tham số đầu vào, ủy quyền xử lý nghiệp vụ sang cầu nối trình bày, và gọi bộ kết xuất giao diện dùng chung để dựng mã HTML chuẩn hóa. Lớp trình bày tách riêng phần định dạng chế độ in bằng tham số luận lý, áp dụng thoát ký tự đặc biệt thống nhất cho mọi chuỗi văn bản và sử dụng thư viện dựng PDF từ mẫu HTML cho sổ nhật ký thực tập.

**q. Ý nghĩa thực tiễn**

Giúp thống nhất trải nghiệm tra cứu hồ sơ tốt nghiệp trên một giao diện chuẩn hóa cho cả sáu nhóm người dùng học vụ, loại bỏ tình trạng sai lệch giữa màn hình của sinh viên, giảng viên hướng dẫn và lãnh đạo khoa. Chế độ bản in và kết xuất PDF hỗ trợ công tác lưu trữ hồ sơ giấy phục vụ kiểm định chất lượng đào tạo.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Toàn bộ các trang tra cứu cho sáu vai trò, giao diện bản in của sinh viên và công cụ xuất PDF nhật ký thực tập đã được xây dựng đầy đủ và vượt qua kiểm thử ma trận phân quyền giao diện (38/38 kịch bản); ngoài ra, lỗi xuất sai cột nội dung báo cáo và nhãn chứng thực giả trên tệp PDF thực tập đã được xử lý ở P1. Tuy nhiên chức năng vẫn còn bốn hạn chế đã xác minh trong mã nguồn và kiểm thử container: (1) bộ kiểm thử khung hiển thị hồ sơ điện tử chỉ đạt 9/12 kịch bản (trượt các khẳng định về định dạng giá trị học vụ rỗng, không tự phát hành chứng chỉ khi chỉ có điểm và nhãn trạng thái chưa khả dụng của lớp tin cậy); (2) cổng sinh viên đối soát chứng chỉ đồng bộ ngay khi tải trang; (3) cổng của giảng viên và cán bộ quản lý truyền tham số chứng chỉ rỗng; (4) tính năng xuất PDF của cổng quản trị chỉ hỗ trợ nhánh thực tập doanh nghiệp.

**s. Bằng chứng mã nguồn**

- Cổng truy cập theo vai trò: `src/student/e-profile.php`, `src/student/e-profile-print.php`, `src/admin/e-profile.php`, `src/dean/e-profile.php`, `src/lecturer/e-profile.php`, `src/secretary/e-profile.php` (và đã tách `src/student/profile.php` về Hồ sơ cá nhân độc lập).
- Bộ kết xuất giao diện và cầu nối: `src/modules/Profile/Presentation/ElectronicProfileView.php`, `src/modules/Profile/Presentation/ProfileBridge.php`, `src/modules/Profile/Presentation/AcademicCredentialBridge.php`.
- Xuất PDF nhật ký thực tập: `src/admin/export_student_profile.php` (đã sửa sang `report_paper`/`report_product` và bỏ dòng khẳng định sai `Xác thực TSA Verified`).
- Kiểm thử xác minh: `src/tests/test_eprofile_ui_matrix.php` (38/38 PASS), `src/tests/test_tr04_profile_views.php` (9/9 PASS), `src/tests/test_today_e_profile_view.php` (9/12 FAIL tại `null academic values`, `grade does not issue credential`, `trust unavailable`).

---

### 8.3. Xác thực công khai Hồ sơ học thuật điện tử và Quản lý chứng nhận hoàn tất học thuật

**a. Mã chức năng**

- Mã chức năng chính: `FN-G13-03`
- Các chức năng con:
  - `FN-G13-03.1`: Cổng xác thực công khai bằng chứng toán học của E-Profile thông qua dữ liệu Merkle Proof
  - `FN-G13-03.2`: Quản lý và theo dõi vòng đời chứng nhận hoàn tất học thuật dành cho sinh viên chính chủ
  - `FN-G13-03.3`: Kiểm tra điều kiện đủ tốt nghiệp và chuyển đổi trạng thái vòng đời chứng nhận nội bộ

**b. Mô tả chức năng**

Chức năng bao gồm hai mảng gắn kết: (1) cổng công khai không cần đăng nhập cho phép bên thứ ba dán gói bằng chứng Merkle dạng JSON để kiểm tra tính đúng đắn toán học của sự kiện học thuật và đối chiếu xem gốc Merkle đó đã được neo lên mạng chuỗi khối công khai hay chưa; và (2) cổng cá nhân của sinh viên hiển thị trạng thái xét điều kiện cấp chứng nhận hoàn tất học thuật theo từng đợt đăng ký, tình trạng chữ ký số, dấu thời gian tin cậy, bằng chứng chuỗi khối và liên kết mở gói bằng chứng di động công khai.

**c. Mục đích**

- Cho phép bất kỳ cá nhân hoặc tổ chức bên ngoài nào kiểm chứng độc lập bằng chứng Merkle của hồ sơ học thuật mà không cần truy cập cơ sở dữ liệu nội bộ hay tiết lộ danh sách sinh viên.
- Minh bạch hóa tiến trình xét duyệt chứng nhận hoàn tất cho sinh viên từ khi chưa đủ điều kiện đến khi hồ sơ được phát hành và kích hoạt công khai.
- Bảo đảm chỉ những sinh viên hoàn tất toàn diện nghĩa vụ học vụ (điểm đã chốt, nộp bản cuối đã duyệt, hoàn tất hậu bảo vệ, không còn khiếu nại điểm đang chờ) mới đủ điều kiện bước vào quy trình cấp chứng nhận.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên chính chủ (tại cổng chứng nhận cá nhân); Bên xác thực công khai / Nhà tuyển dụng / Kiểm định viên (tại cổng kiểm tra bằng chứng công khai).
- Tác nhân phụ: Hệ thống kiểm chứng bằng chứng Merkle, Bộ điều hợp đối soát chuỗi khối và Cổng quản trị chứng chỉ số.

**e. Điều kiện trước**

- Với cổng xem chứng nhận cá nhân của sinh viên: sinh viên đã đăng nhập hợp lệ với vai trò sinh viên; thiết lập bộ nhớ đệm trình duyệt ở chế độ không lưu trữ (`no-store`) để bảo vệ thông tin nhạy cảm.
- Với cổng xác thực công khai bằng chứng Merkle: không yêu cầu đăng nhập; người dùng cần có chuỗi JSON bằng chứng hợp lệ gồm các trường bắt buộc và dung lượng không vượt quá ngưỡng giới hạn an toàn (12.000 byte).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Chuỗi JSON bằng chứng Merkle | Chuỗi JSON | Có (tại cổng công khai) | Biểu mẫu nhập liệu người dùng | Dung lượng <= 12.000 byte; phải chứa đủ `leaf_hash`, `root_hash`, `path`, `leaf_index` | Gói dữ liệu bằng chứng toán học cần xác minh tính toàn vẹn và trạng thái neo |
| Chuỗi băm sự kiện gốc (tùy chọn) | Chuỗi Hex | Không | Biểu mẫu nhập liệu người dùng | Định dạng chuỗi băm SHA-256 hợp lệ nếu cung cấp | Đối chiếu khớp trực tiếp với nút lá trong bằng chứng |
| Định danh sinh viên phiên | Số nguyên | Có (tại cổng sinh viên) | Phiên đăng nhập đã xác thực | Vai trò bắt buộc là sinh viên | Truy vấn các đăng ký và chứng nhận thuộc sở hữu sinh viên |

**g. Quy trình nghiệp vụ**

1. **Luồng xác thực công khai bằng chứng E-Profile**:
   - Hiển thị giao diện giải thích rõ phạm vi giới hạn của cổng: không tra cứu danh bạ sinh viên công khai và không phát hành chứng thư công khai trực tiếp tại điểm cuối này.
   - Tiếp nhận chuỗi JSON bằng chứng Merkle, kiểm tra giới hạn kích thước và giải mã cấu trúc thành phần.
   - Gọi bộ kiểm chứng toán học Merkle cục bộ để tính lại gốc từ nút lá, chỉ số lá và đường dẫn nhánh anh em.
   - Gọi bộ đối soát bằng chứng neo chuỗi khối để kiểm tra xem gốc Merkle đã tồn tại biên nhận xác nhận hợp lệ trên mạng Sepolia hay chưa.
   - Kết luận rõ ràng trạng thái cuối (ví dụ: bằng chứng cục bộ hợp lệ nhưng gốc chưa được tin cậy nếu chưa neo, hoặc đã xác minh neo chuỗi khối).
2. **Luồng theo dõi chứng nhận hoàn tất của sinh viên**:
   - Đọc danh sách đăng ký của sinh viên và trích xuất thông tin chứng nhận tương ứng cho từng đăng ký.
   - Đánh giá điều kiện đủ dựa trên chính sách vòng đời: trạng thái hoàn tất, điểm đã chốt chính thức, điểm đạt từ 5.0 trở lên, bài nộp cuối đã duyệt, nghĩa vụ sau bảo vệ hoàn tất, không còn đơn phúc khảo chờ xử lý và thực tập doanh nghiệp (nếu có) đã khóa hoàn tất.
   - Nếu chứng nhận đã ở trạng thái phát hành hoặc kích hoạt, thực hiện kiểm chứng chữ ký số, dấu thời gian và liên kết neo chuỗi khối để hiển thị chi tiết.
   - Nếu chứng nhận đã kích hoạt công khai, cung cấp đường dẫn truy cập trang xác thực chứng chỉ công khai và đường dẫn tải về gói bằng chứng di động chuẩn JSON.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Truy cập trang Chứng nhận hoàn tất học thuật | Tải danh sách đăng ký thuộc sở hữu của sinh viên kèm tiêu đề cấm lưu đệm |
| 2 | Hệ thống chứng nhận | Đánh giá điều kiện đủ và đọc trạng thái vòng đời chứng nhận của từng đăng ký | Xác định trạng thái hiện tại trong 5 nấc vòng đời và các hạng mục còn thiếu nếu chưa đủ điều kiện |
| 3 | Hệ thống xác thực | Kiểm chứng lại các chứng nhận đã phát hành hoặc đã kích hoạt | Cung cấp trạng thái chữ ký, dấu thời gian, mã giao dịch chuỗi khối và liên kết tải gói bằng chứng di động |
| 4 | Bên kiểm định công khai | Mở cổng xác thực bằng chứng E-Profile và dán chuỗi JSON bằng chứng Merkle | Kiểm tra dung lượng <= 12.000 byte và phân tích cấu trúc JSON |
| 5 | Bộ kiểm chứng Merkle | Tính toán lại giá trị gốc Merkle từ nút lá và đường dẫn nhánh | Trả về kết quả đối chiếu toán học cục bộ và trạng thái khớp nút lá |
| 6 | Bộ đối soát chuỗi khối | Tra cứu chứng cứ biên nhận neo gốc Merkle trong kho bằng chứng tin cậy | Kết luận trạng thái hợp lệ cục bộ hoặc đã xác minh neo chuỗi khối công khai |

**i. Luồng thay thế**

- **Chứng nhận chưa đủ điều kiện**: Khi sinh viên chưa hoàn thành các điều kiện bắt buộc (chưa chốt điểm, điểm dưới 5.0, còn phúc khảo chờ duyệt, hoặc chưa hoàn tất sau bảo vệ), giao diện liệt kê cụ thể lý do chặn và trạng thái `NOT_ELIGIBLE` mà không mở tính năng tải bằng chứng.
- **Chứng nhận đã kích hoạt công khai**: Sinh viên có thể mở trực tiếp giao diện xác thực công khai của chứng chỉ tương ứng hoặc tải tệp gói bằng chứng di động mang định dạng chuẩn di động để gửi cho đơn vị tuyển dụng tự kiểm chứng ngoại tuyến.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Bằng chứng dán vào vượt quá 12.000 byte hoặc sai định dạng JSON**: Cổng công khai từ chối phân tích và báo lỗi định dạng đầu vào.
- **Sai cấu trúc trường bắt buộc của MerkleProof**: Nếu thiếu bất kỳ trường cốt lõi nào hoặc giá trị băm bị sửa đổi dẫn đến gốc tính lại không khớp, hệ thống trả về trạng thái bằng chứng không hợp lệ (`INVALID_PROOF`) hoặc sai lệch sự kiện (`FACT_HASH_MISMATCH`).
- **Bằng chứng hợp lệ toán học nhưng chưa neo lên chuỗi khối**: Hệ thống cảnh báo trung thực trạng thái hợp lệ cục bộ nhưng gốc chưa được tin cậy (`LOCALLY_VALID_PROOF_UNTRUSTED_ROOT` kết hợp trạng thái neo `NOT_ANCHORED` hoặc `CHAIN_UNAVAILABLE`).

*Ngoại lệ đề xuất:*

- Hiển thị hướng dẫn chuyển tiếp tường minh từ cổng xác thực công khai E-Profile sang cổng xác thực chứng chỉ công khai theo mã token 64 ký tự hex đối với người dùng chỉ có mã chứng chỉ thay vì JSON bằng chứng Merkle.

**k. Quy tắc nghiệp vụ**

- `BR-G13-07`: Điều kiện tiên quyết để đủ tư cách cấp chứng nhận – đăng ký phải thuộc loại khóa luận hoặc thực tập, trạng thái hoàn thành (`completed`), trạng thái chốt điểm chính thức (`finalized`), điểm tổng kết >= 5.0, bài nộp cuối đã duyệt (`approved`), trạng thái hậu bảo vệ không yêu cầu hoặc đã xác minh (`not_required` hoặc `verified`), không có khiếu nại điểm đang chờ duyệt (`pending`), và nếu có bản ghi thực tập doanh nghiệp thì phải hoàn thành và đã được khóa.
- `BR-G13-08`: Máy trạng thái vòng đời chứng nhận – chuyển đổi tuần tự theo năm nấc một chiều: `NOT_ELIGIBLE` → `BUILDING` → `GRADUATION_CONFIRMED` → `ISSUED` → `ACTIVE`.
- `BR-G13-09`: Nguyên tắc trung thực khi xác thực công khai – không được đồng nhất việc kiểm tra toán học Merkle đúng cục bộ với việc bằng chứng đã được neo chuỗi khối; cổng công khai của E-Profile công bố rõ tình trạng chưa hỗ trợ chứng thư công khai trực tiếp (`Chứng thư công khai: NOT_AVAILABLE`) để tránh hiểu nhầm thành danh bạ tra cứu thông tin cá nhân sinh viên.

**l. Dữ liệu đầu ra**

- Tại cổng công khai E-Profile: Kết luận trạng thái xác thực toán học Merkle, kết luận đối soát neo chuỗi khối Sepolia, gốc Merkle tính toán được và thông báo rõ giới hạn không cung cấp chứng thư công khai tại cổng này.
- Tại cổng chứng nhận sinh viên: Bảng tổng hợp vòng đời chứng nhận cho từng đăng ký, lý do chưa đủ điều kiện (nếu có), trạng thái chữ ký, dấu thời gian, mã giao dịch neo chuỗi khối và liên kết tải gói bằng chứng di động.

**m. Điều kiện sau**

- **Khi thành công**: Người dùng biết chính xác trạng thái pháp lý học thuật và mật mã học của chứng nhận hoàn tất hoặc gói bằng chứng đã cung cấp; dữ liệu nghiệp vụ gốc không bị thay đổi.
- **Khi thất bại**: Từ chối xác nhận gói bằng chứng lỗi, không làm lộ dữ liệu nội bộ hoặc thông tin định danh cá nhân ngoài phạm vi cho phép.

**n. Dữ liệu liên quan**

- `academic_credentials` (PK: `id`; FK: `registration_id`, `confirmed_by`, `issued_by`, `activated_by`; khóa duy nhất: `(registration_id, version)` và `verification_id`): lưu vòng đời 5 trạng thái, dấu vết phê duyệt/phát hành/kích hoạt, ảnh chụp JSON chính tắc, mã băm ảnh chụp và chữ ký số, có ràng buộc kiểm tra (CHECK) ở tầng cơ sở dữ liệu bắt buộc đầy đủ các trường này khi chuyển sang `ISSUED` hoặc `ACTIVE`.
- `registrations` (PK: `id`), `topics` (PK: `id`), `grades` (PK: `id`; FK: `registration_id`), `grade_appeals` (PK: `id`; FK: `registration_id`, `student_id`), `enterprise_internships` (PK: `id`; FK: `registration_id`): tập bảng tham gia đánh giá điều kiện đủ cấp chứng nhận.
- `audit_logs` (PK: `id`; FK: `user_id`): ghi nhận lịch sử chuyển đổi trạng thái chứng nhận.

**o. Mối liên hệ với các chức năng khác**

- Dùng chung hạ tầng vòng đời chứng nhận do quản trị viên học vụ vận hành ở Nhóm 16 (`FN-G16-03`).
- Liên kết trực tiếp sang cổng xác thực chứng chỉ công khai theo mã định danh và tải gói bằng chứng di động (`FN-G16-05`).
- Tiêu thụ dịch vụ kiểm chứng bằng chứng Merkle (`FN-G16-04`) và bằng chứng dấu thời gian (`FN-G16-02`).

**p. Kỹ thuật triển khai**

Chính sách vòng đời và điều kiện đủ tốt nghiệp được đóng gói trong đối tượng chính sách miền độc lập, kết hợp truy vấn có khóa dòng ghi (`FOR UPDATE`) ở tầng kho lưu trữ nhằm ngăn tranh chấp trạng thái đồng thời. Cổng xác thực công khai E-Profile tách rời khỏi cơ sở dữ liệu sinh viên, chỉ thao tác trên gói dữ liệu JSON do người dùng gửi kèm kiểm tra giới hạn kích thước đầu vào, gọi thuật toán tái lập gốc cây Merkle và đối soát tệp biên nhận chuỗi khối nằm ngoài thư mục gốc web. Cổng sinh viên sử dụng tiêu đề chống lưu bộ nhớ đệm `Cache-Control: no-store`.

**q. Ý nghĩa thực tiễn**

Tạo ra cầu nối rõ ràng giữa sinh viên và quy trình công nhận hoàn tất khóa luận/thực tập của nhà trường, giúp sinh viên chủ động nắm bắt những điều kiện học vụ còn thiếu trước khi tốt nghiệp và sử dụng bằng chứng số đã được xác thực khi ứng tuyển việc làm. Cổng xác thực độc lập giúp bảo vệ quyền riêng tư của sinh viên khi không công khai danh bạ hồ sơ trên mạng.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Cả hai cổng (cổng xem chứng nhận hoàn tất của sinh viên và cổng xác thực bằng chứng Merkle của E-Profile), chính sách vòng đời năm trạng thái cùng kho lưu trữ SQL đều đã hoàn thiện, được kiểm chứng bằng kiểm thử tự động thực tế và kiểm tra liên kết với trang xác thực chứng chỉ công khai. Cần lưu ý phạm vi hoạt động thiết kế: cổng xác thực E-Profile chỉ xử lý bằng chứng Merkle dạng JSON (không dùng để tra cứu hồ sơ sinh viên bằng mã sinh viên), và việc đối soát đầy đủ chứng chỉ số cho nhà tuyển dụng được định tuyến sang cổng xác thực chứng chỉ riêng theo mã 64 ký tự hex.

**s. Bằng chứng mã nguồn**

- Cổng người dùng và công khai: `src/verify-e-profile.php`, `src/student/academic-credential.php`.
- Lớp ứng dụng và miền: `src/modules/Profile/Domain/CredentialLifecyclePolicy.php`, `src/modules/Trust/Application/VerifyAcademicProof.php`.
- Kho lưu trữ và cầu nối: `src/modules/Profile/Infrastructure/SqlAcademicCredentialRepository.php`, `src/modules/Profile/Presentation/AcademicCredentialBridge.php`, `src/modules/Trust/Infrastructure/Blockchain/SepoliaBlockchainAdapter.php`.
- Kiểm thử xác minh: `src/tests/test_tr01_credential_foundation.php`, `src/tests/test_tr04_anchor_flow.php`, `src/tests/test_onchain_anchoring_flow.php`.

---

### 8.4. Quản trị ranh giới Hồ sơ cá nhân người học và Cơ chế chia sẻ ứng viên tự nguyện (Opt-in)

**a. Mã chức năng**

- Mã chức năng chính: `FN-G13-04`
- Các chức năng con:
  - `FN-G13-04.1`: Quản lý hồ sơ cá nhân tự quản trị và kỹ năng tự khai báo của sinh viên (`SELF_DECLARED`)
  - `FN-G13-04.2`: Cấu hình trạng thái cho phép tìm kiếm và giới thiệu ứng viên tự nguyện cho giảng viên và doanh nghiệp
  - `FN-G13-04.3`: Kiểm soát ranh giới tách biệt giữa hồ sơ cá nhân với Hồ sơ học thuật điện tử chính thức

**b. Mô tả chức năng**

Theo quy chuẩn thiết kế của hệ thống, người học phải có không gian Hồ sơ cá nhân riêng do chính mình quản lý (cập nhật thông tin liên hệ cá nhân, giới thiệu bản thân, kỹ năng tự khai báo mang tính phi thẩm quyền và thiết lập quyền riêng tư chia sẻ hồ sơ ứng viên), hoàn toàn tách biệt với Hồ sơ học thuật điện tử chỉ đọc của nhà trường. Chức năng này quản trị quyền tự nguyện mở hiển thị ứng viên (Opt-in) để phục vụ bài toán gợi ý tuyển chọn của giảng viên và doanh nghiệp, đồng thời kiểm tra thực trạng ranh giới triển khai giữa hai trang hồ sơ trên hệ thống hiện tại.

**c. Mục đích**

- Trao quyền cho sinh viên tự chủ thông tin cá nhân, danh mục kỹ năng tự khai báo và quyết định có cho phép hệ thống giới thiệu mình trong danh sách ứng viên gợi ý cho giảng viên hay doanh nghiệp đối tác hay không.
- Ngăn chặn việc trộn lẫn dữ liệu tự khai báo chưa kiểm chứng với dữ liệu học vụ chính thức do nhà trường xác nhận, bảo vệ tính toàn vẹn của Hồ sơ học thuật điện tử.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên (người chủ động bật/tắt tùy chọn chia sẻ hồ sơ ứng viên và kỳ vọng được quản lý hồ sơ cá nhân).
- Tác nhân phụ:
  - Giảng viên (chỉ nhìn thấy sinh viên gợi ý khi sinh viên bật tùy chọn chia sẻ với giảng viên).
  - Doanh nghiệp đối tác (chỉ nhìn thấy ứng viên trong cổng tìm kiếm nhân tài khi sinh viên bật tùy chọn chia sẻ với doanh nghiệp).

**e. Điều kiện trước**

- Người dùng đã đăng nhập với vai trò sinh viên.
- Mọi thao tác thay đổi trạng thái chia sẻ tự nguyện phải kèm mã thông báo chống giả mạo yêu cầu liên trang (CSRF – Cross-Site Request Forgery) hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Cờ cho phép giảng viên tìm kiếm | Luận lý (0 hoặc 1) | Có | Biểu mẫu cài đặt quyền riêng tư | Lưu dưới dạng `'1'` hoặc `'0'` theo khóa định danh sinh viên | Cho phép hoặc ẩn sinh viên khỏi tính năng gợi ý ứng viên cho giảng viên |
| Cờ cho phép doanh nghiệp tìm kiếm | Luận lý (0 hoặc 1) | Có | Biểu mẫu cài đặt quyền riêng tư | Lưu dưới dạng `'1'` hoặc `'0'` theo khóa định danh sinh viên | Cho phép hoặc ẩn sinh viên khỏi cổng tìm kiếm ứng viên của doanh nghiệp |
| Mã bảo mật CSRF | Chuỗi ký tự | Có | Biểu mẫu POST từ phiên người dùng | Phải khớp với mã phiên hiện hành | Ngăn chặn tấn công thay đổi quyền riêng tư trái phép |
| Thông tin cá nhân và kỹ năng tự khai báo | Chuỗi văn bản / Danh sách | Không (theo thiết kế mục tiêu) | Biểu mẫu hồ sơ cá nhân sinh viên | Chưa có luồng lưu dữ liệu tại trang hồ sơ sinh viên hiện tại | Cho phép sinh viên tự cập nhật tiểu sử, liên hệ và kỹ năng tự khai báo |

**g. Quy trình nghiệp vụ**

1. **Luồng đã triển khai (Cấu hình chia sẻ ứng viên Opt-in)**:
   - Sinh viên mở trang hồ sơ sinh viên để xem và cấu hình trạng thái cho phép hiển thị trong danh sách gợi ý của giảng viên và danh sách tìm kiếm nhân tài của doanh nghiệp.
   - Khi sinh viên gửi biểu mẫu cập nhật, hệ thống xác thực mã CSRF, chuyển đổi giá trị chọn thành `'1'` hoặc `'0'` và lưu vào bảng cấu hình hệ thống theo khóa gắn với mã định danh sinh viên.
   - Các mô-đun gợi ý ứng viên cho giảng viên và tìm kiếm nhân tài cho doanh nghiệp truy vấn khóa cấu hình này để chỉ hiển thị những sinh viên đã chủ động bật tùy chọn tương ứng.
2. **Thực trạng tách biệt và cải tiến tại trang hồ sơ cá nhân sinh viên (khắc phục P0)**:
   - Trang hồ sơ cá nhân sinh viên đã loại bỏ hoàn toàn lệnh gọi tới mô hình đọc Hồ sơ học thuật điện tử; chỉ đọc và cho phép cập nhật thông tin liên hệ cá nhân, định hướng chuyên môn, danh sách kỹ năng tự khai báo nhãn `SELF_DECLARED`, đổi mật khẩu (có xác minh mật khẩu hiện tại) và bật/tắt tùy chọn chia sẻ ứng viên Opt-in, đồng thời cung cấp liên kết chuyển riêng sang trang Hồ sơ học thuật điện tử.
   - Bảng điều khiển tổng quan của sinh viên vẫn hiển thị một thẻ kỹ năng từ trường kỹ năng người dùng ở chế độ chỉ đọc và phần chân trang của hồ sơ sinh viên vẫn dùng chung mẫu chân trang khối quản trị.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Truy cập trang hồ sơ cá nhân hiện hành | Tải thông tin cá nhân, kỹ năng tự khai báo từ tài khoản người dùng và trạng thái chia sẻ ứng viên Opt-in |
| 2 | Sinh viên | Chỉnh sửa thông tin liên hệ/định hướng/kỹ năng tự khai báo hoặc đổi mật khẩu rồi gửi POST | Kiểm tra CSRF và mật khẩu hiện tại (khi đổi mật khẩu), lưu cập nhật gắn nhãn `SELF_DECLARED` |
| 3 | Sinh viên | Bật hoặc tắt tùy chọn chia sẻ hồ sơ với giảng viên và doanh nghiệp rồi nhấn lưu | Gửi yêu cầu POST kèm mã bảo mật CSRF |
| 4 | Hệ thống cấu hình | Kiểm tra mã CSRF và định danh phiên sinh viên | Ghi hoặc cập nhật hai khóa cấu hình opt-in vào bảng thiết lập hệ thống |
| 5 | Hệ thống cấu hình | Tải lại giao diện kèm thông báo kết quả | Hiển thị thông báo cập nhật thành công và trạng thái công tắc mới |
| 6 | Hệ thống gợi ý / tuyển dụng | Đọc bảng thiết lập hệ thống khi liệt kê ứng viên | Chỉ đưa sinh viên vào danh sách kết quả khi khóa tương ứng mang giá trị `'1'` |

**i. Luồng thay thế**

- **Trang hồ sơ giảng viên làm tham chiếu đối lập**: Cũng tương tự trang hồ sơ cá nhân sinh viên sau khi tách ranh giới, trang hồ sơ giảng viên tập trung vào thông tin cá nhân, chức danh, chuyên môn và đổi mật khẩu tài khoản.
- **Điều hướng phân tách giữa hai hồ sơ**: Thanh điều hướng phía trên và liên kết nội dung trang cá nhân tách riêng rõ ràng đường dẫn tới Hồ sơ cá nhân (`SELF_DECLARED`) và Hồ sơ học thuật điện tử chính thức (`SCHOOL_AUTHORITATIVE`).

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Mã CSRF không hợp lệ**: Khi gửi bất kỳ biểu mẫu cập nhật thông tin, đổi mật khẩu hay cấu hình quyền riêng tư nào mà thiếu hoặc sai mã CSRF, hệ thống từ chối ở HTTP 403.
- **Truy cập không đúng vai trò sinh viên hoặc sai mật khẩu cũ**: Kiểm tra vai trò chặn người dùng không phải sinh viên và khóa cứng mã sinh viên theo phiên đăng nhập hiện hành (chống IDOR qua URL); đổi mật khẩu từ chối nếu mật khẩu hiện tại không khớp hoặc mật khẩu mới dưới 8 ký tự.
- **Hạn chế chuẩn hóa kỹ năng và giao diện phụ trợ**: Kỹ năng tự khai báo lưu dạng chuỗi phân tách dấu phẩy trên hồ sơ người dùng (thẻ hiển thị trên bảng điều khiển sinh viên vẫn chỉ đọc), chưa nối sang hai bảng chuẩn hóa kỹ năng/người dùng-kỹ năng, và phần chân trang vẫn nhúng tệp dùng chung khối quản trị.

**k. Quy tắc nghiệp vụ**

- `BR-G13-10`: Nguyên tắc bất biến tách biệt hồ sơ (`INV-CORE-01` & `INV-CORE-03`) – Hồ sơ cá nhân là không gian do người học tự quản trị, còn Hồ sơ học thuật điện tử là hồ sơ chính thức chỉ đọc của nhà trường; hai trang không được đồng nhất hay sao chép nội dung của nhau. **Trạng thái thực tế trên mã nguồn**: ĐÃ TUÂN THỦ trên trang hồ sơ cá nhân sinh viên sau đợt khắc phục P0.
- `BR-G13-11`: Nguyên tắc quyền riêng tư Opt-in mặc định đóng – sinh viên chỉ xuất hiện trong kết quả gợi ý ứng viên cho giảng viên hoặc cổng tìm kiếm nhân tài của doanh nghiệp khi có bản ghi cấu hình opt-in tương ứng mang giá trị bật (`'1'`).
- `BR-G13-12`: Ranh giới kỹ năng tự khai báo – kỹ năng do sinh viên nhập hoặc tự gán thuộc loại tự khai báo (`SELF_DECLARED`) và không được nâng cấp thành chứng nhận năng lực chính thức của nhà trường.
- *Hạn chế còn tồn tại trong mã nguồn*: (1) Thẻ hiển thị kỹ năng trên bảng điều khiển sinh viên còn chỉ đọc và dữ liệu kỹ năng chưa liên kết tới hai bảng danh mục kỹ năng chuẩn hóa; (2) Trang hồ sơ sinh viên vẫn nạp phần chân trang giao diện dùng chung khối quản trị thay vì mẫu chân trang riêng của sinh viên.

**l. Dữ liệu đầu ra**

- Trạng thái lưu thành công hoặc lỗi xác thực cho cả ba nhóm thao tác: cập nhật thông tin cá nhân/kỹ năng tự khai báo, đổi mật khẩu và bật/tắt chia sẻ ứng viên tự nguyện.
- Giao diện Hồ sơ cá nhân sinh viên hiển thị đúng thông tin tự khai báo (`SELF_DECLARED`), công tắc Opt-in và liên kết riêng sang Hồ sơ học thuật điện tử chính thức.

**m. Điều kiện sau**

- **Khi thành công**: Hai khóa chia sẻ ứng viên trong bảng thiết lập hệ thống phản ánh đúng lựa chọn mới của sinh viên, tác động tức thì tới khả năng hiển thị trong cổng gợi ý giảng viên và doanh nghiệp; thông tin liên hệ/kỹ năng tự khai báo hoặc mật khẩu mới được lưu an toàn.
- **Khi thất bại**: Không ghi thay đổi vào cơ sở dữ liệu và hiển thị thông báo lỗi xác thực CSRF hoặc lỗi đầu vào/mật khẩu cũ.

**n. Dữ liệu liên quan**

- `system_settings` (PK: `id`; khóa duy nhất: `setting_key`; FK trong thiết kế `updated_by` -> `users.id` nhưng DB vận hành trong container hiện không có cột `updated_by`): lưu cặp khóa cấu hình `optin_candidate_<student_id>` và `optin_b2b_candidate_<student_id>` với giá trị `'1'` hoặc `'0'`.
- `users` (PK: `id`): chứa cột `full_name`, `expertise`, `skills`, `email`, `phone`, `avatar_url`, `password` phục vụ thông tin cá nhân và kỹ năng tự khai báo.
- `skills` (PK: `id`; khóa duy nhất: `skill_name`) và `user_skills` (PK tổng hợp: `user_id`, `skill_id`; FK: `user_id`, `skill_id`): mô hình bảng quan hệ chuẩn hóa cho kỹ năng tự khai báo của người dùng (chưa nối giao diện ghi trực tiếp).

**o. Mối liên hệ với các chức năng khác**

- Chi phối điều kiện lọc ứng viên của chức năng gợi ý sinh viên cho giảng viên (`FN-G14-03`) và cổng tìm kiếm ứng viên của doanh nghiệp.
- Tách biệt rạch ròi với chức năng tổng hợp và hiển thị Hồ sơ học thuật điện tử (`FN-G13-01`, `FN-G13-02`) thông qua liên kết chuyển trang có chủ đích.

**p. Kỹ thuật triển khai**

Cả ba luồng cập nhật hồ sơ cá nhân, đổi mật khẩu xác thực mật khẩu hiện tại và thiết lập chia sẻ tự nguyện đều sử dụng POST qua lớp quản lý CSRF tập trung, khóa chống IDOR theo mã phiên hiện hành và câu lệnh chuẩn bị sẵn ghi bảng tài khoản/bảng cấu hình hệ thống, hoàn toàn độc lập khỏi mô hình đọc Hồ sơ học thuật điện tử.

**q. Ý nghĩa thực tiễn**

Cơ chế Opt-in và việc tách dứt điểm trang hồ sơ cá nhân khỏi Hồ sơ học thuật điện tử giúp bảo vệ quyền tự quyết dữ liệu của sinh viên, tuân thủ bất biến ranh giới dữ liệu tự khai báo và loại bỏ nhầm lẫn với thành tích học vụ chính thức do Nhà trường cấp.

**r. Trạng thái triển khai**

`Đã triển khai nhưng còn hạn chế`

Trang hồ sơ cá nhân người học đã được tách biệt hoàn toàn khỏi Hồ sơ học thuật điện tử (tuân thủ bất biến nghiệp vụ `INV-CORE-01` và `INV-CORE-03`), bổ sung đầy đủ luồng cập nhật thông tin liên hệ cá nhân, kỹ năng tự khai báo có nhãn `SELF_DECLARED`, đổi mật khẩu xác thực mật khẩu hiện tại, và giữ nguyên cơ chế bật/tắt chia sẻ ứng viên tự nguyện (Opt-in) cho giảng viên và doanh nghiệp có bảo vệ CSRF. Hạn chế còn lại gồm: kỹ năng tự khai báo vẫn lưu dạng chuỗi phân tách dấu phẩy trên hồ sơ người dùng (thẻ xem trên bảng điều khiển sinh viên vẫn chỉ đọc) và phần chân trang giao diện vẫn nhúng tệp dùng chung khối quản trị thay vì mẫu chân trang riêng của sinh viên.

**s. Bằng chứng mã nguồn**

- Tệp hồ sơ cá nhân người học: `src/student/profile.php` (dòng 11–16 khóa IDOR theo `currentUser()`, dòng 17–25 kiểm tra `CsrfManager::validateToken()`, dòng 28–47 xử lý `update_candidate_visibility`, dòng 50–86 cập nhật thông tin cá nhân và kỹ năng `SELF_DECLARED`, dòng 89–117 đổi mật khẩu qua `password_verify()`, dòng 121–126 chỉ truy vấn bảng `users` độc lập và dòng 401 liên kết sang `e-profile.php`; dòng 408 vẫn nạp `../includes/footer.php`).
- Thành phần liên quan: `src/student/dashboard.php` (dòng 450–505 hiển thị `users.skills` ở chế độ chỉ đọc), `src/lecturer/profile.php` (trang hồ sơ giảng viên đối chứng), `src/enterprise/talent-hunter.php` (tiêu thụ `optin_b2b_candidate_*`), `src/includes/student_navbar.php`, `src/includes/sidebar.php` (dòng 76).
- Kiểm thử xác minh: `src/tests/test_candidate_discovery_optin.php` (7/7 PASS trong container), `src/tests/test_ui01_student_profile.php` (3/3 PASS trong container), `src/tests/test_p0_p1_p2_remediation.php` (`P0-PROFILE-01` PASS: xác nhận tách biệt hoàn toàn khỏi E-Profile và tuân thủ CSRF/mật khẩu).

---

## Tổng kết nhóm 13: Hồ sơ học thuật điện tử (E-Profile)

- **Tổng số chức năng chính**: 4 chức năng (`FN-G13-01` đến `FN-G13-04`).
- **Tổng số chức năng con**: 13 chức năng con.
- **Thống kê theo 6 nhãn trạng thái chuẩn**:
  - `Đã triển khai và có bằng chứng hoạt động`: 2 chức năng (`FN-G13-01`, `FN-G13-03`).
  - `Đã triển khai nhưng còn hạn chế`: 2 chức năng (`FN-G13-02`, `FN-G13-04`).
  - `Đang triển khai hoặc chưa hoàn chỉnh`: 0 chức năng.
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: 0 chức năng.
  - `Được đề xuất nhưng chưa triển khai`: 0 chức năng.
  - `Chưa đủ bằng chứng để xác định`: 0 chức năng.

### Bảng tổng hợp chức năng nhóm 13

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai | Hạn chế / Lưu ý chính |
| :--- | :--- | :--- | :--- | :--- |
| `FN-G13-01` | Tổng hợp mô hình đọc Hồ sơ học thuật điện tử theo phạm vi phân quyền | 3 | `Đã triển khai và có bằng chứng hoạt động` | `academic_projects` giữ trạng thái không triển khai theo thiết kế; thiếu `is_deleted = 0` ở truy vấn SQL |
| `FN-G13-02` | Tra cứu, hiển thị và xuất bản in Hồ sơ học thuật điện tử đa vai trò | 4 | `Đã triển khai nhưng còn hạn chế` | Cổng sinh viên gọi kiểm chứng chứng chỉ đồng bộ (SPOF); cổng cán bộ truyền `credentials = null`; PDF chỉ hỗ trợ thực tập |
| `FN-G13-03` | Xác thực công khai Hồ sơ học thuật điện tử và Quản lý chứng nhận hoàn tất học thuật | 3 | `Đã triển khai và có bằng chứng hoạt động` | `verify-e-profile.php` chỉ xác minh JSON MerkleProof, không tra cứu danh bạ sinh viên |
| `FN-G13-04` | Quản trị ranh giới Hồ sơ cá nhân người học và Cơ chế chia sẻ ứng viên tự nguyện (Opt-in) | 3 | `Đã triển khai nhưng còn hạn chế` | Đã tách biệt khỏi E-Profile, có cập nhật thông tin/kỹ năng `SELF_DECLARED`/đổi mật khẩu và Opt-in; `dashboard.php` còn chỉ đọc `users.skills` |

### Sai lệch giữa tài liệu thiết kế / hợp đồng nghiệp vụ và mã nguồn hiện trạng

| Hạng mục đối chiếu | Quy định thiết kế / Hợp đồng nghiệp vụ | Hiện trạng xác minh trong mã nguồn | Mức độ ảnh hưởng |
| :--- | :--- | :--- | :--- |
| Tách biệt Hồ sơ cá nhân và E-Profile (`INV-CORE-01`, `INV-CORE-03`) | `src/student/profile.php` là hồ sơ cá nhân do sinh viên tự chỉnh sửa thông tin liên hệ và kỹ năng tự khai báo (`SELF_DECLARED`), tách biệt khỏi `src/student/e-profile.php`. | Đã tách biệt hoàn toàn trên `src/student/profile.php` (không còn gọi `ProfileBridge::getElectronicAcademicProfile()`, bổ sung cập nhật thông tin cá nhân/kỹ năng `SELF_DECLARED`/đổi mật khẩu và bảo vệ `CsrfManager`), xác nhận bởi `test_p0_p1_p2_remediation.php`, `test_ui01_student_profile.php` và `test_candidate_discovery_optin.php`. Chỉ còn hạn chế nhỏ: `src/student/dashboard.php` (dòng 475) vẫn đọc `users.skills` dạng chỉ đọc và `src/student/profile.php` (dòng 408) còn nạp `../includes/footer.php`. | Đã xử lý phần lõi (Còn hạn chế nhẹ ở giao diện phụ) |
| Ô nhập kỹ năng trên Dashboard sinh viên | Sinh viên tự quản lý kỹ năng tự khai báo và lưu vào `users.skills` hoặc `user_skills`. | `src/student/dashboard.php` (dòng 475) chỉ hiển thị ô đọc `users.skills` nhưng không có bộ xử lý lưu khi gửi dữ liệu. | Trung bình |
| Kiểm chứng chứng chỉ đồng bộ khi xem E-Profile (`AUD-ARCH-09`) | Tải trang hồ sơ cần nhanh, độc lập lỗi với hạ tầng bên ngoài; không truy vấn SQL thô ở lớp trình bày. | `src/modules/Profile/Presentation/AcademicCredentialBridge.php` truy vấn SQL thô (dòng 15) và gọi đồng bộ `TrustBridge::verifyIssuedCredential()` cho từng chứng chỉ `ISSUED`/`ACTIVE` mỗi lần mở `student/e-profile.php` hoặc `student/e-profile-print.php`. | Trung bình |
| Lọc trạng thái chứng chỉ trên cổng E-Profile cán bộ | Các vai trò quản lý học vụ nắm được tình trạng chứng nhận của sinh viên khi tra cứu. | `admin/e-profile.php`, `dean/e-profile.php`, `lecturer/e-profile.php`, `secretary/e-profile.php` đều truyền `credentials = null` khiến phần vòng đời chứng chỉ luôn hiển thị `NOT_AVAILABLE`. | Thấp |
| Điều kiện lọc xóa mềm trong truy vấn E-Profile | Đảm bảo lọc nhất quán cả `deleted_at IS NULL` và `is_deleted = 0`. | `SqlProfileAccessQuery.php` và `SqlProfileSourceQuery.php` mới kiểm tra `deleted_at IS NULL`, chưa kèm điều kiện `is_deleted = 0` trên bảng `users` và `topics`. | Thấp |
