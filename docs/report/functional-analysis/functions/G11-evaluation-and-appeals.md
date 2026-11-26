# Nhóm 11: Quản lý đánh giá và kết quả

Tài liệu này phân tích đặc tả nghiệp vụ và thực trạng triển khai của Nhóm 11 (Quản lý đánh giá và kết quả — Evaluation and Appeals) trong hệ thống Smart-Thesis dựa trên khảo sát trực tiếp mã nguồn và lược đồ cơ sở dữ liệu chuẩn.

---

### 8.1. Nhập điểm, nhận xét và biểu mẫu chấm điểm đa nguồn

**a. Mã chức năng**
- Mã chính: `FN-G11-01`
- Các chức năng con:
  - `FN-G11-01.1`: Lưu bản nháp nhận xét và tái liên kết tham chiếu minh chứng trên biểu mẫu chấm điểm hợp nhất trung lập.
  - `FN-G11-01.2`: Nhập, thẩm định và xuất phiếu đánh giá học vụ theo quy chế có phiên bản (QĐ 339 — Điều 9).
  - `FN-G11-01.3`: Nhập điểm thành phần và nhận xét theo bảng điểm truyền thống di sản.

**b. Mô tả chức năng**
Chức năng phục vụ giảng viên hướng dẫn và thành viên hội đồng bảo vệ thực hiện ghi nhận đánh giá, nhận xét chuyên môn và xuất phiếu đánh giá cho sinh viên. Qua khảo sát mã nguồn thực tế, chức năng này đang tồn tại đồng thời **ba cơ chế chấm điểm song song**: (1) mô hình bảng điểm truyền thống di sản; (2) mô hình đánh giá theo quy chế có phiên bản QĐ 339 (Điều 9); và (3) mô hình chấm điểm hợp nhất trung lập hiện đang nắm quyền điều phối tại điểm tiếp nhận web chính của giảng viên nhưng khóa toàn bộ tính năng tính điểm chính thức dưới trạng thái chờ xác lập thẩm quyền chính sách (`POLICY_PENDING`).

**c. Mục đích**
- Tập trung hóa việc thu thập nhận xét, minh chứng và điểm thành phần từ nhiều vai trò chấm (hướng dẫn, phản biện, hội đồng) theo đúng quy chế đào tạo.
- Ngăn chặn việc hợp thức hóa công thức tính điểm chưa được cấp thẩm quyền ban hành chính thức trong giai đoạn chuyển đổi kiến trúc.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Giảng viên (Lecturer — bao gồm giảng viên hướng dẫn, phản biện và thành viên hội đồng) — nhập nhận xét, liên kết minh chứng và lưu bản nháp hoặc xuất bản in nháp phiếu đánh giá.
- **Tác nhân phụ**:
  - Trưởng khoa (Dean) và Quản trị viên / Thư ký — theo quy trình mục tiêu tham gia phê duyệt biên bản và rà soát chênh lệch điểm, nhưng hiện bị chặn phạm vi truy cập tại luồng chấm điểm hợp nhất.
  - Sinh viên (Student) — đối tượng được đánh giá (chỉ xem khi kết quả được công bố).

**e. Điều kiện trước**
- Người thao tác đã đăng nhập với vai trò giảng viên và có phân công hợp lệ (là CBHD hoặc thành viên thuộc hội đồng đã được phê duyệt gắn với hồ sơ đăng ký).
- Hồ sơ đăng ký tồn tại hợp lệ và có mã tham chiếu hồ sơ truyền vào trang chấm điểm.
- Mọi thao tác gửi dữ liệu phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có | Tham số đường dẫn / biểu mẫu | Lớn hơn 0; thuộc phạm vi phân công của giảng viên | Xác định bài khóa luận hoặc thực tập được chấm |
| Mã hành động chấm điểm | Chuỗi ký tự | Có (khi lưu) | Biểu mẫu giao diện | Thực tế chạy chỉ chấp nhận lưu nháp và tái liên kết nháp; mọi hành động tính/chốt/lập biên bản đều bị chặn | Điều hướng bước xử lý nghiệp vụ trên phiếu chấm |
| Nội dung nhận xét bản nháp | Chuỗi ký tự | Không | Biểu mẫu giảng viên nhập | Dung lượng tối đa 20.000 byte trên cơ chế hợp nhất trung lập | Ghi nhận nhận xét chuyên môn của giảng viên |
| Danh sách tham chiếu minh chứng | Mảng cấu trúc | Không | Biểu mẫu giao diện | Tập khóa nguồn minh chứng cho bản nháp trung lập | Liên kết nhận xét nháp với hồ sơ minh chứng hiện có |
| Điểm thành phần (TP1, TP2, TP3, TP4 hoặc điểm thành viên hội đồng) | Số thực | Tùy mô hình | Biểu mẫu quy chế hoặc di sản | Thang điểm 0,0–10,0; hiện bị vô hiệu hóa ở giao diện web chính | Đầu vào tính điểm tổng kết khi chính sách được mở khóa |
| Loại tài liệu xuất và chế độ chính thức | Chuỗi / Boolean | Không | Tham số trang xuất tài liệu | Hiện chỉ cho phép xuất nháp dạng xem trước không chứa điểm số; từ chối xuất chính thức | Xuất bản HTML hoặc PDF của phiếu chấm nháp |

**g. Quy trình nghiệp vụ**
1. Giảng viên truy cập cổng chấm điểm từ danh sách sinh viên hướng dẫn hoặc hội đồng phân công; trang web hiện tại điều hướng toàn bộ sang giao diện chấm điểm hợp nhất trung lập (mã giao diện cũ trước đây nằm phía sau điểm thoát đã trở thành mã không thể vươn tới).
2. Khi tải giao diện (`FN-G11-01.1`), bộ giải quyết chính sách kiểm tra thẩm quyền công thức chấm điểm và mặc định trả về trạng thái chờ xác lập chính sách (`POLICY_PENDING`, lý do chặn thẩm quyền, điểm tổng để rỗng).
3. Nếu người truy cập không phải vai trò giảng viên (ví dụ Trưởng khoa hoặc Quản trị viên đi qua liên kết từ màn hình quản lý biên bản), tầng truy xuất ngữ cảnh lập tức từ chối do sai phạm vi vai trò.
4. Giảng viên nhập nhận xét (tối đa 20.000 byte) và gắn tham chiếu minh chứng rồi gửi lưu: quy trình hợp nhất chỉ cho phép hai thao tác là lưu bản nháp và tái liên kết bản nháp; nếu giảng viên hoặc mã gọi kích hoạt bất kỳ hành động nào khác (tính điểm, nộp phiếu, chốt điểm, lập biên bản, phê duyệt Khoa, mở khóa), hệ thống đều ném ngoại lệ chặn do chính sách đang chờ xác lập.
5. Khi giảng viên mở trang xuất tài liệu đánh giá, hệ thống chỉ xuất bản HTML/PDF có dấu chìm cảnh báo bản nháp không chính thức, hiển thị trạng thái chờ chính sách và bỏ trống điểm số; nếu yêu cầu chế độ chính thức (hoặc loại biên bản / phiếu người chấm độc lập), máy chủ trả lỗi 422 hoặc 403.
6. Trong khi đó, hai cơ chế song song khác vẫn tồn tại trong hệ thống: mô hình quy chế QĐ 339 (`FN-G11-01.2`) chỉ được lớp cầu nối gọi ở phạm vi hẹp (đọc danh sách thực tập được phân công và xem kết quả công bố phía sinh viên), còn mô hình bảng điểm di sản (`FN-G11-01.3`) và trình soạn thảo điểm tự động cũ đã bị vô hiệu hóa tại lớp cầu nối hoặc bị khóa ngoài môi trường dòng lệnh (trả lỗi 404 qua web).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Giảng viên | Mở trang chấm điểm của một sinh viên thuộc phạm vi hướng dẫn hoặc hội đồng | Kiểm tra vai trò giảng viên, phân công hợp lệ, gọi bộ giải quyết chính sách và hiển thị biểu mẫu nháp hợp nhất với trạng thái chờ xác lập chính sách |
| 2 | Giảng viên | Nhập nhận xét chuyên môn và tham chiếu minh chứng rồi nhấn lưu bản nháp | Kiểm tra token CSRF, kiểm tra giới hạn 20.000 byte, lưu bản nháp trung lập có phiên bản vào cơ sở dữ liệu và trả thông báo thành công |
| 3 | Giảng viên | Mở giao diện xuất phiếu đánh giá nháp (HTML hoặc PDF) | Xuất tài liệu đóng dấu chìm bản nháp không chính thức, không hiển thị điểm số tổng hợp |

**i. Luồng thay thế**
- **Tái liên kết bản nháp minh chứng**: Giảng viên thực hiện cập nhật lại danh sách tham chiếu minh chứng cho bản nháp đã tồn tại mà không thay đổi trạng thái chính sách.
- **Đọc phân công thực tập theo quy chế QĐ 339**: Phân hệ đọc riêng danh sách thực tập được giao thông qua quy trình đánh giá theo quy chế để hiển thị thông tin bối cảnh thực tập.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Kích hoạt bất kỳ hành động tính điểm, nộp điểm chính thức, lập biên bản hoặc chốt sổ trên quy trình hợp nhất: hệ thống ném ngoại lệ miền từ chối với mã chờ xác lập chính sách (`POLICY_PENDING`).
  - Trưởng khoa hoặc Quản trị viên mở trang chấm điểm hoặc xuất biên bản qua liên kết quản trị: bị từ chối với mã HTTP 403 do sai phạm vi đối tượng (chỉ cho phép vai trò giảng viên).
  - Yêu cầu xuất tài liệu chính thức hoặc loại biên bản/phiếu người chấm: máy chủ trả HTTP 422 (`POLICY_PENDING`) hoặc HTTP 403.
  - Truy cập điểm cuối lưu điểm theo mô hình di sản ở tầng cầu nối: trả thất bại với thông báo đường ghi gộp đã ngừng áp dụng.
  - Truy cập trình soạn thảo chấm điểm tự động cũ qua trình duyệt: trả lỗi HTTP 404.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Do trang web chính chặn toàn bộ nghiệp vụ nhập điểm số thực tế ở trạng thái chờ chính sách, không tồn tại luồng xử lý dự phòng trên giao diện web cho phép giảng viên nhập điểm thành phần mới theo mô hình QĐ 339 trong thời gian hiện tại.

**k. Quy tắc nghiệp vụ**
- `BR-G11-01`: (Quy chế QĐ 339 — tồn tại ở lớp chính sách Điều 9) Điểm tổng hợp được tính theo công thức làm tròn một chữ số thập phân gồm 30% TP1, 10% TP2 và 60% điểm đánh giá chuyên môn, sau đó nhân với hệ số giảm trừ kỷ luật nếu có vi phạm.
- `BR-G11-02`: (Mô hình di sản — đang ngưng sử dụng qua cổng chuẩn) Nhánh thực tập tính 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4; nhánh không thực tập tính 10% TP2 + 10% TP3 + 80% TP4; đồng thời kích hoạt cờ chênh lệch điểm khi độ lệch giữa hai người chấm vượt quá 2,0 điểm.
- `BR-G11-03`: (Trạng thái thực thi hiện tại của quy trình hợp nhất trung lập) Mọi thao tác ngoài lưu nháp và tái liên kết nháp đều phải bị chặn cho tới khi chính sách thẩm quyền hợp nhất được cấu hình giải phóng khỏi trạng thái chờ (`POLICY_PENDING`).
- *Nhận xét sự không nhất quán nghiêm trọng trong mã nguồn*: Hệ thống chứa đồng thời **3 hệ thống tính và lưu điểm mâu thuẫn nhau**: (1) hai công thức di sản (20/10/10/60 hoặc 10/10/80 ở thực thể điểm truyền thống so với 30/10/60 ở dịch vụ tính điểm cũ); (2) công thức QĐ 339 Điều 9 (30/10/60 nhân hệ số kỷ luật) lưu ở bảng bản ghi đánh giá học vụ nhưng chưa nối vào biểu mẫu web giảng viên; và (3) quy trình hợp nhất trung lập đang khóa cứng toàn bộ biểu mẫu web ở mức nháp văn bản không tính điểm.

**l. Dữ liệu đầu ra**
- Bản ghi nháp đánh giá trung lập có phiên bản, nội dung nhận xét, tham chiếu minh chứng và mã băm SHA-256.
- Bản xem trước hoặc tệp PDF phiếu đánh giá mang dấu chìm cảnh báo không chính thức.

**m. Điều kiện sau**
- **Khi thành công**: Bản nháp nhận xét của giảng viên được ghi nhận thành công mà không tạo ra điểm số hay làm thay đổi trạng thái chốt điểm của hồ sơ.
- **Khi thất bại**: Mọi yêu cầu tính điểm hoặc xuất chính thức bị chặn hoàn toàn, không ghi nhận điểm xuống cơ sở dữ liệu và trả mã lỗi tương ứng.

**n. Dữ liệu liên quan**
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`, `created_by` -> `users.id`): Lưu bản nháp đánh giá hợp nhất trung lập cũng như các bản ghi sự kiện theo mô hình QĐ 339 Điều 9 (phân biệt theo loại bản ghi và số phiên bản).
- Bảng `grades` (PK: `id`; FK: `registration_id` -> `registrations.id`, `locked_by` -> `users.id`): Bảng điểm di sản lưu `tp1_score`..`tp4_score`, `supervisor_score`, `examiner_score`, `council_score`, `final_score` (đã ngừng ghi qua cổng chấm điểm chuẩn hiện tại).
- Bảng `reviews` (PK: `id`; FK: `registration_id` -> `registrations.id`, `reviewer_id` -> `users.id`): Lưu điểm và nhận xét chi tiết của từng thành viên đánh giá theo mô hình truyền thống.
- Bảng `registrations` (PK: `id`), `defenses` (PK: `id`) và `council_members` (PK: `id`): Kiểm tra quyền giảng viên hướng dẫn và thành viên hội đồng được phân công.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc phân công hội đồng đã duyệt từ `FN-G10-02` và `FN-G10-04`.
- Là đầu vào tiên quyết (nhưng hiện đang bị nghẽn bởi `POLICY_PENDING`) cho `FN-G11-03` (Chốt điểm), `FN-G11-05` (Xem kết quả và phúc khảo) và Nhóm 12 (Hoàn tất sau bảo vệ).

**p. Kỹ thuật triển khai**
- Tầng ứng dụng sử dụng bộ điều hợp quy trình hợp nhất trung lập đóng vai trò tường chắn chính sách, ép trạng thái chờ thẩm quyền ở trình giải quyết chính sách và kiểm soát toàn bộ hành động bằng danh sách cho phép nghiêm ngặt.
- Dữ liệu nháp và quy chế được lưu dưới dạng chuỗi JSON có phiên bản tăng dần và băm toàn vẹn trong bảng bản ghi đánh giá học vụ, tách biệt với bảng điểm truyền thống.
- Bộ điều khiển biểu mẫu chấm điểm xử lý xác thực CSRF, thoát ký tự chống XSS trên giao diện đáp ứng đa thiết bị và hỗ trợ xuất PDF kèm dấu chìm.

**q. Ý nghĩa thực tiễn**
- Cho thấy nỗ lực chuyển đổi sang chuẩn đánh giá minh bạch theo QĐ 339 và kiểm soát an toàn học vụ (không để công thức sai lệch tạo ra điểm chính thức); tuy nhiên việc khóa toàn bộ thao tác nhập điểm ở mức nháp khiến giảng viên hiện không thể hoàn thành quy trình chấm điểm thực tế trên cổng web mới.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Phân tích hạn chế thực tế: Chỉ thao tác lưu nháp nhận xét văn bản và xuất bản nháp đóng dấu chìm hoạt động trên giao diện web giảng viên; toàn bộ nghiệp vụ tính điểm, nộp điểm chính thức, lập biên bản hội đồng và phân quyền xem của Trưởng khoa/Quản trị viên đều bị khóa cứng bởi trạng thái `POLICY_PENDING` hoặc từ chối phạm vi vai trò, trong khi 3 mô hình tính điểm song song vẫn chưa được thống nhất về một luồng thực thi duy nhất.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint & Trình soạn thảo cũ:
  - `src/lecturer/grading_form.php` (L18 kết thúc sớm bằng `exit;` sau khi gọi `EvaluationBridge::unifiedGradingView()` và `UnifiedGradingForm::html()`, biến phần giao diện cũ ở L20–L93 thành mã chết).
  - `src/lecturer/save_grading.php` (ủy quyền duy nhất tới `UnifiedGradingController::save()`).
  - `src/lecturer/assessment_document.php` (xuất `UNIFIED_DRAFT` HTML/PDF có watermark `DRAFT / NOT OFFICIAL`, trả HTTP 422 `POLICY_PENDING` khi `official=1` và HTTP 403 với `MINUTES` hoặc `ASSESSOR`).
  - `src/auto_grading_editor.php` (L1–L126; bị khóa HTTP 404 ngoài CLI).
- Cầu nối & Bộ điều khiển & Ứng dụng & Miền & Hạ tầng & Dịch vụ:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`assessmentView()`, `assessmentAction()`, `assessmentDocument()` gọi `unifiedWorkflow()`; `recordGrade()` L174–L188 bị khóa cứng; `assessmentWorkflow()` chỉ phục vụ `assignedInternshipAssessments()` và `publishedAssessmentForStudent()`).
  - `src/modules/Evaluation/Presentation/UnifiedGradingController.php`, `UnifiedGradingForm.php`.
  - `src/modules/Evaluation/Application/UnifiedGradingWorkflow.php` (chỉ cho phép `save_draft` và `rebind_draft`, các hành động khác ném `DomainException('POLICY_PENDING')`).
  - `src/modules/Evaluation/Domain/GradingPolicyResolver.php` (luôn trả `status => 'POLICY_PENDING'`, `reason => 'BLOCKED_AUTHORITY'`, `total => null`), `UnifiedGradingContract.php` (`VERSION = 'UNIFIED_NEUTRAL_V1'`, `KIND = 'UNIFIED_DRAFT'`).
  - `src/modules/Evaluation/Infrastructure/SqlUnifiedGradingRepository.php` (`context()` L20 bắt buộc `$role === 'lecturer'`, trả `OBJECT_SCOPE_DENIED` cho vai trò khác).
  - Mô hình 1 (Di sản): `src/modules/Evaluation/Application/RecordGrade.php`, `src/modules/Evaluation/Domain/ScoreCalculationRule.php`, `src/services/GradeCalculator.php` (`0.3*TP1 + 0.1*TP2 + 0.6*TP3`), `SqlGradeRepository.php`.
  - Mô hình 2 (QĐ 339): `src/modules/Evaluation/Application/AcademicAssessmentWorkflow.php`, `src/modules/Evaluation/Domain/RegulationAssessmentPolicy.php` (`VERSION = 'DOCX-48dc0958-ARTICLE9-2026-10-07'`), `Application/AssessmentDocumentQuery.php`, `Infrastructure/SqlAcademicAssessmentRepository.php`.
- Kiểm thử liên quan: `src/tests/test_unified_grading.php`, `src/tests/test_regulation_assessment.php`, `src/tests/test_regulation_assessment_http.php`, `src/tests/test_grading_remediation.php`, `src/tests/test_evaluation_module.php`, `src/tests/test_ux0_responsive_structure.php` (L137–L138).

---

### 8.2. Ký số và xác minh phiếu đánh giá của doanh nghiệp

**a. Mã chức năng**
- Mã chính: `FN-G11-02`
- Các chức năng con:
  - `FN-G11-02.1`: Doanh nghiệp chấm điểm 13 tiêu chí năng lực thực tập và ký xác nhận phiếu đánh giá.
  - `FN-G11-02.2`: Xác minh tính toàn vẹn chữ ký phiếu đánh giá doanh nghiệp trong phân hệ Đánh giá.

**b. Mô tả chức năng**
Chức năng cho phép đối tác doanh nghiệp tiếp nhận sinh viên thực tập thực hiện chấm điểm theo bộ tiêu chí 13 hạng mục của Nhà trường, khóa phiếu đánh giá kèm chữ ký xác nhận điện tử, đồng thời cung cấp cơ chế kiểm tra tính toàn vẹn của phiếu đánh giá doanh nghiệp trong hệ thống Đánh giá.

**c. Mục đích**
- Thu thập đánh giá khách quan từ đơn vị sử dụng lao động/doanh nghiệp đối với sinh viên thực tập.
- Ngăn chặn việc sửa đổi điểm doanh nghiệp sau khi ký xác nhận và bảo đảm doanh nghiệp chỉ đóng vai trò nguồn đánh giá ngoài, không tự quyền hoàn tất trạng thái học vụ của sinh viên.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Doanh nghiệp (Enterprise) — nhập điểm 13 tiêu chí, nhận xét và gửi xác nhận đánh giá.
- **Tác nhân phụ**:
  - Giảng viên / Quản trị viên — xem kết quả đánh giá doanh nghiệp để đối chiếu khi đánh giá cuối kỳ.
  - Sinh viên (Student) — xem thông tin phiếu đánh giá của doanh nghiệp sau khi hoàn thành.

**e. Điều kiện trước**
- Tài khoản doanh nghiệp đã đăng nhập hợp lệ với phiên làm việc được cấp quyền đối tác doanh nghiệp.
- Hồ sơ thực tập doanh nghiệp tồn tại, thuộc quyền quản lý của đúng doanh nghiệp đang đăng nhập và đang ở trạng thái đang thực tập (chưa bị khóa hoàn toàn).
- Yêu cầu gửi dữ liệu POST phải có token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ thực tập | Số nguyên | Có | Biểu mẫu / API doanh nghiệp | Lớn hơn 0; thuộc đúng doanh nghiệp đang đăng nhập | Xác định đợt thực tập của sinh viên được đánh giá |
| Điểm 13 tiêu chí đánh giá | Mảng số nguyên / số thực | Có | Biểu mẫu đánh giá 13 tiêu chí | Đủ 13 tiêu chí; mỗi tiêu chí thuộc thang điểm hợp lệ | Điểm thành phần đánh giá thái độ, kỹ năng và chuyên môn tại doanh nghiệp |
| Nhận xét của doanh nghiệp | Chuỗi ký tự | Không | Biểu mẫu doanh nghiệp nhập | Chuỗi văn bản mô tả đánh giá chung | Nhận xét định tính của cán bộ hướng dẫn doanh nghiệp |
| Khóa bí mật ký phiếu (cấu hình máy chủ) | Chuỗi bí mật | Có (nếu dùng cơ chế băm có khóa) | Biến môi trường hệ thống | `[REDACTED]` | Tham gia tạo mã băm xác thực dữ liệu phiếu đánh giá |

**g. Quy trình nghiệp vụ**
1. Doanh nghiệp mở giao diện đánh giá hoặc gửi yêu cầu qua điểm cuối API (`FN-G11-02.1`), nhập đủ điểm cho 13 tiêu chí cùng nhận xét đánh giá.
2. Điểm trung bình được tính bằng trung bình cộng 13 tiêu chí làm tròn 2 chữ số thập phân; khi xác nhận, hồ sơ thực tập được khóa chỉnh sửa từ phía doanh nghiệp và lưu chữ ký xác thực.
3. Về kiến trúc thực thi, tồn tại sự tách rời đáng kể giữa hai luồng: (a) cổng web và API doanh nghiệp hiện tại gọi trực tiếp luồng thực tập nằm trong phân hệ Đăng ký để tính điểm và khóa phiếu; trong khi (b) phân hệ Đánh giá lại sở hữu hai ca sử dụng riêng để ký và xác minh phiếu đánh giá doanh nghiệp bằng cơ chế băm SHA-256 có khóa bí mật trên chuỗi ghép mã sinh viên, điểm tổng, thời điểm ký và khóa bí mật, **không sử dụng mật mã khóa công khai bất đối xứng (PKI/RSA/Ed25519)** dù tên dịch vụ cũ mang tiền tố PKI.
4. Thêm vào đó, trang danh sách phiếu đánh giá phía doanh nghiệp khởi tạo dịch vụ PKI nhưng không dùng tới trong khối xử lý, và mã kịch bản trình duyệt khi gọi API đánh giá lại đọc trường thông báo không khớp với cấu trúc JSON thực tế do API trả về.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Doanh nghiệp | Mở trang đánh giá sinh viên thực tập và điền 13 tiêu chí cùng nhận xét | Kiểm tra quyền doanh nghiệp, nạp danh sách sinh viên thực tập thuộc doanh nghiệp |
| 2 | Doanh nghiệp | Nhấn nộp/ký phiếu đánh giá (qua biểu mẫu web hoặc API) | Kiểm tra CSRF và quyền sở hữu hồ sơ thực tập, tính điểm trung bình 13 tiêu chí, lưu bảng đánh giá doanh nghiệp và khóa phiếu phía doanh nghiệp |
| 3 | Hệ thống | Sinh dấu xác thực / băm kiểm tra toàn vẹn phiếu (tùy luồng gọi) | Lưu chuỗi chữ ký băm cùng dấu thời gian phục vụ đối chiếu xác minh về sau |

**i. Luồng thay thế**
- **Xác minh phiếu đánh giá qua ca sử dụng của phân hệ Đánh giá**: Khi kiểm tra nội bộ hoặc trong các bài kiểm thử phân hệ Đánh giá, hàm xác minh đối chiếu lại giá trị băm SHA-256 tính lại từ dữ liệu gốc của phiếu với chữ ký lưu trong cơ sở dữ liệu.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Doanh nghiệp gửi đánh giá cho hồ sơ thực tập không thuộc doanh nghiệp mình: bị từ chối nhằm ngăn truy cập trái phép giữa các đối tác.
  - Hồ sơ thực tập đã bị khóa trước đó: từ chối ghi đè điểm mới.
  - Sai lệch cấu trúc phản hồi trên giao diện danh sách đánh giá doanh nghiệp: đoạn mã trình duyệt kiểm tra khóa thông báo không có trong phản hồi JSON của API nên có thể hiển thị thông báo mặc định thiếu chính xác dù dữ liệu đã lưu hoặc bị lỗi.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Do trang web và API đánh giá doanh nghiệp gọi thẳng luồng ở phân hệ Đăng ký thay vì gọi qua cầu nối của phân hệ Đánh giá, các kiểm tra chứng thực thống nhất của phân hệ Đánh giá không được kích hoạt đồng bộ trong luồng thao tác HTTP trực tiếp của doanh nghiệp.

**k. Quy tắc nghiệp vụ**
- `BR-G11-04`: Phiếu đánh giá doanh nghiệp gồm 13 tiêu chí bắt buộc; điểm tổng là trung bình cộng 13 tiêu chí làm tròn 2 chữ số thập phân.
- `BR-G11-05`: Đánh giá của doanh nghiệp chỉ là chứng từ đầu vào ngoại vi và tuyệt đối không được phép tự động chuyển trạng thái hoàn tất học vụ cho sinh viên nếu thiếu giao dịch hoàn tất chính quy từ Nhà trường.
- *Nhận xét sự không nhất quán trong mã nguồn*: Dịch vụ mang tên PKI thực chất không triển khai hạ tầng khóa công khai bất đối xứng mà dùng hàm băm SHA-256 gắn chuỗi bí mật; đồng thời luồng đánh giá trực tiếp trên web/API của doanh nghiệp chưa hợp nhất về lớp cầu nối của phân hệ Đánh giá.

**l. Dữ liệu đầu ra**
- Bản ghi đánh giá 13 tiêu chí kèm điểm tổng kết doanh nghiệp, nhận xét, cờ khóa phiếu và chữ ký băm kèm thời điểm ký.
- Phản hồi JSON chứa điểm doanh nghiệp hoặc thông báo lỗi (ở điểm cuối API).

**m. Điều kiện sau**
- **Khi thành công**: Điểm đánh giá doanh nghiệp được lưu và khóa lại đối với đối tác; trạng thái học vụ chung của sinh viên vẫn chờ xác nhận từ Nhà trường theo đúng ranh giới thẩm quyền.
- **Khi thất bại**: Dữ liệu không thay đổi, trả thông báo lỗi xác thực hoặc quyền sở hữu.

**n. Dữ liệu liên quan**
- Bảng `enterprise_evaluations` (PK: `id`; FK: `internship_id` -> `enterprise_internships.id`): Lưu chi tiết điểm 13 tiêu chí (hoặc điểm tổng hợp theo schema), nhận xét và chữ ký băm.
- Bảng `enterprise_internships` (PK: `id`; FK: `enterprise_id` -> `users.id`, `student_id` -> `users.id`, `registration_id` -> `registrations.id`): Lưu trạng thái thực tập, cờ khóa và điểm doanh nghiệp liên kết.

**o. Mối liên hệ với các chức năng khác**
- Thuộc chuỗi nghiệp vụ thực tập B2B của doanh nghiệp (Nhóm 19) nhưng phần tính điểm và xác thực chữ ký giao thoa trực tiếp với phân hệ Đánh giá (Nhóm 11).
- Là điều kiện tiên quyết để hoàn tất hồ sơ thực tập doanh nghiệp ở `FN-G12-03` (cổng hoàn tất kiểm tra bắt buộc có đánh giá doanh nghiệp và cờ đã khóa).

**p. Kỹ thuật triển khai**
- Phân hệ Đánh giá triển khai ca sử dụng ký và xác minh dựa trên đối tượng giá trị tính hàm băm SHA-256 với bí mật cấu hình (`[REDACTED]`).
- Cổng doanh nghiệp thực tế chạy qua lớp quy trình thực tập trong phân hệ Đăng ký kèm kiểm tra CSRF, kiểm tra quyền sở hữu đối tác và khóa hồ sơ thực tập.

**q. Ý nghĩa thực tiễn**
- Chuẩn hóa đánh giá từ phía doanh nghiệp đối tác theo thang 13 tiêu chí và giữ vững ranh giới không cho đối tác bên ngoài tự xác nhận tốt nghiệp/hoàn tất học phần.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Doanh nghiệp có thể chấm điểm 13 tiêu chí, khóa phiếu và lưu cơ sở dữ liệu thành công qua cổng doanh nghiệp và API. Hạn chế thực tế gồm: (1) cơ chế gắn nhãn "PKI" thực chất dùng băm SHA-256 có chuỗi bí mật thay vì chữ ký số bất đối xứng; (2) cổng web và API đánh giá đi qua quy trình của phân hệ Đăng ký, tách rời khỏi cặp ca sử dụng ký/xác minh của phân hệ Đánh giá; (3) giao diện danh sách đánh giá khởi tạo đối tượng dịch vụ PKI nhưng không dùng và mã trình duyệt đọc sai tên khóa trong phản hồi JSON của API.

**s. Bằng chứng mã nguồn**
- Giao diện & API:
  - `src/enterprise/evaluate.php` (L28 gọi `SqlEnterpriseInternshipWorkflow->evaluate(...)`).
  - `src/api/enterprise/evaluate.php` (L16 gọi `SqlEnterpriseInternshipWorkflow->evaluate(...)`, trả khóa JSON `enterprise_score` / `error`).
  - `src/enterprise/evaluations.php` (L4 nạp và L11 khởi tạo `$pkiService = new EvaluationPKIService($conn)` không sử dụng; JavaScript gửi tới `../api/enterprise/evaluate.php` và đọc `result.message`).
- Cầu nối & Ứng dụng & Miền & Dịch vụ:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`signEnterpriseEvaluation()`, `verifyEnterpriseEvaluation()`).
  - `src/modules/Evaluation/Application/SignEnterpriseEvaluation.php`, `VerifyEnterpriseEvaluation.php`.
  - `src/modules/Evaluation/Domain/EnterpriseEvaluationSignature.php` (tính `total = round(sum/13, 2)` và `hash('sha256', "$studentCode|$total|$signedAt$secret")` với giá trị bí mật `[REDACTED]`).
  - `src/services/EvaluationPKIService.php`.
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`, `src/tests/test_enterprise_authorization_integrity.php`, `src/tests/test_enterprise_routes_activation.php`, `src/tests/test_b2b_portal.php`.

---

### 8.3. Tổng hợp điểm, chốt khóa điểm chính thức và xử lý vi phạm kỷ luật học thuật

**a. Mã chức năng**
- Mã chính: `FN-G11-03`
- Các chức năng con:
  - `FN-G11-03.1`: Chốt và khóa bảng điểm chính thức không cho phép sửa tùy tiện.
  - `FN-G11-03.2`: Xử lý kỷ luật học thuật (áp mức điểm 0 hoặc hệ số phạt kỷ luật).
  - `FN-G11-03.3`: Xuất bảng tổng hợp điểm và biểu mẫu báo cáo kết quả ra tệp Excel.

**b. Mô tả chức năng**
Chức năng hướng tới việc tổng hợp điểm từ các nguồn chấm, khóa chính thức bảng điểm để làm căn cứ xét hoàn tất đề tài và xử lý các trường hợp vi phạm kỷ luật học thuật (đình chỉ hoặc đưa về điểm 0), đồng thời hỗ trợ xuất bảng tổng hợp điểm và biểu mẫu phục vụ lưu trữ hành chính.

**c. Mục đích**
- Đảm bảo tính bất biến của kết quả học tập sau khi đã qua thẩm định và phê duyệt chính thức.
- Cung cấp cơ chế chế tài minh bạch khi sinh viên vi phạm liêm chính học thuật hoặc quy chế bảo vệ.
- Phục vụ nhu cầu xuất dữ liệu tổng hợp phục vụ báo cáo của Khoa và Phòng Đào tạo.

**d. Tác nhân tham gia**
- **Tác nhân chính**: Trưởng khoa (Dean) / Quản trị viên / Thư ký — thực hiện chốt điểm (theo thiết kế mục tiêu), áp dụng kỷ luật và xuất báo cáo điểm.
- **Tác nhân phụ**: Sinh viên (Student) — đối tượng chịu hiệu lực điểm đã chốt hoặc quyết định kỷ luật.

**e. Điều kiện trước**
- Sinh viên đã có đủ điểm thành phần hợp lệ theo quy chế áp dụng hoặc có căn cứ kỷ luật được xác lập.
- Người thao tác có vai trò quản lý học vụ phù hợp (Trưởng khoa, Quản trị viên, Thư ký).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có (chốt / kỷ luật) | Yêu cầu xử lý từ cổng quản trị / Khoa | Lớn hơn 0; bản ghi tồn tại trong cơ sở dữ liệu | Xác định hồ sơ sinh viên cần chốt điểm hoặc xử lý kỷ luật |
| Lý do áp dụng kỷ luật học thuật | Chuỗi ký tự | Có (khi kỷ luật) | Quyết định của cấp có thẩm quyền | Không rỗng | Căn cứ ghi nhận quyết định xử lý kỷ luật về điểm |
| Loại báo cáo xuất (kết quả hoặc kiểm tra đạo văn) | Chuỗi ký tự | Không | Tham số truy vấn khi xuất Excel | Mặc định là xuất kết quả tổng hợp | Xác định mẫu bảng Excel tải xuống |

**g. Quy trình nghiệp vụ**
1. Theo kiến trúc mục tiêu của hệ thống, chốt điểm (`FN-G11-03.1`) và xử lý kỷ luật (`FN-G11-03.2`) phải diễn ra trong giao dịch có khóa hàng trên hồ sơ và điểm, cập nhật trạng thái điểm sang đã chốt để làm căn cứ cho các bước phúc khảo và hoàn tất đề tài.
2. Tuy nhiên, kiểm tra mã nguồn hiện hành cho thấy **cả hai luồng ghi chính đều không thể thực thi từ lớp cầu nối của phân hệ**:
   - Lời gọi chốt điểm trên lớp cầu nối hiện chuyển hướng hoàn toàn vào quy trình chấm điểm hợp nhất trung lập và lập tức ném ngoại lệ chặn do chính sách đang ở trạng thái chờ xác lập (`POLICY_PENDING`), đồng thời từ chối vai trò Trưởng khoa/Quản trị viên do ràng buộc phạm vi giảng viên.
   - Lời gọi áp dụng điểm 0 kỷ luật trực tiếp trên lớp cầu nối đã bị **vô hiệu hóa cứng**, trả về thông báo lỗi yêu cầu thực hiện qua hồ sơ biên bản quy chế (luồng vốn cũng đang bị khóa).
3. Các lớp ca sử dụng cũ cho việc chốt điểm và xử lý kỷ luật (có sử dụng khóa hàng giao dịch) cùng mô hình quy chế QĐ 339 vẫn tồn tại trong thư mục ứng dụng nhưng không có bất kỳ giao diện web hay điểm cuối API nào kết nối thực tế tới chúng.
4. Trong khi đó, trang web được tài liệu đăng ký Use Case gán cho chức năng chốt điểm (`UC-EVA-02`) thực chất chỉ là trang xuất tệp Excel đọc dữ liệu sẵn có từ bảng điểm truyền thống (`FN-G11-03.3`), hoàn toàn không chứa nút bấm hay logic chốt khóa điểm nào.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên / Thư ký / Trưởng khoa | Kích hoạt chốt điểm hoặc xử lý kỷ luật qua cầu nối đánh giá (luồng hiện tại) | Trả thất bại tức thì do chính sách chấm điểm hợp nhất đang ở trạng thái `POLICY_PENDING` hoặc bị khóa cứng trên lớp cầu nối |
| 2 | Quản trị viên / Thư ký / Trưởng khoa | Mở trang xuất kết quả tổng hợp (`UC-EVA-02` theo tài liệu) | Truy vấn dữ liệu điểm và nhật ký kiểm tra đạo văn hiện có, sinh tệp Excel để tải về (không thực hiện chốt điểm) |

**i. Luồng thay thế**
- **Khởi tạo dữ liệu trong kịch bản kiểm thử tự động**: Các bài kiểm thử tự động tự gọi trực tiếp lớp ứng dụng chốt điểm cũ hoặc cập nhật trực tiếp trạng thái điểm đã chốt trong cơ sở dữ liệu mẫu để kiểm chứng các bước hậu kiểm (phúc khảo, hoàn tất đề tài).

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Gọi chốt điểm qua cầu nối đánh giá: ném ngoại lệ miền `POLICY_PENDING` hoặc bị từ chối quyền đối tượng nếu người gọi là Trưởng khoa/Quản trị viên.
  - Gọi áp dụng kỷ luật điểm 0 trực tiếp qua cầu nối: trả thất bại cứng ngay tại lớp cầu nối.
  - Ở lớp ca sử dụng di sản (nếu gọi trực tiếp): từ chối chốt nếu chưa có điểm tổng hoặc điểm đã chốt; từ chối nếu hồ sơ không tồn tại khi khóa hàng.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Không tồn tại bất kỳ trang web hay API nào hiện nay cho phép Trưởng khoa hoặc Quản trị viên thực hiện thao tác chốt khóa điểm chính thức trên giao diện người dùng.

**k. Quy tắc nghiệp vụ**
- `BR-G11-06`: Điểm chỉ được coi là chính thức để làm căn cứ cấp chứng nhận, khiếu nại phúc khảo và xét hoàn tất hồ sơ khi trạng thái chấm điểm chuyển sang đã chốt (`finalized`).
- `BR-G11-07`: Giao dịch chốt điểm và xử lý kỷ luật (trong các cài đặt lõi) phải thực thi dưới khóa hàng độc quyền ở cấp cơ sở dữ liệu để chống tranh chấp đồng thời.
- *Nhận xét sự không nhất quán trong mã nguồn*: Tài liệu danh sách Use Case ánh xạ mã `UC-EVA-02` ("Chốt kết quả đánh giá") tới trang xuất kết quả Excel, gây hiểu nhầm rằng hệ thống đã có màn hình chốt điểm hoạt động. Thực tế trang đó chỉ xuất bảng tính Excel, còn phương thức chốt điểm và kỷ luật trên lớp cầu nối đều bị chặn bởi `POLICY_PENDING` hoặc bị khóa cứng.

**l. Dữ liệu đầu ra**
- Ở trạng thái hiện tại: thông báo lỗi từ chối thực hiện (`POLICY_PENDING` hoặc ngừng áp dụng đường ghi trực tiếp) đối với hành động chốt/kỷ luật; tệp Excel tải xuống đối với trang xuất kết quả.
- Ở lớp ca sử dụng lõi (không nối UI): bản ghi trạng thái điểm đã chốt hoặc điểm 0 kỷ luật.

**m. Điều kiện sau**
- **Khi thành công** (chỉ đối với xuất Excel hoặc khi gọi thẳng ca sử dụng cũ trong kiểm thử): Tệp Excel được tải về máy; nếu gọi ca sử dụng cũ thì cờ trạng thái điểm chuyển sang đã chốt.
- **Khi thất bại** (tình trạng thực tế qua cầu nối mô-đun hiện tại): Trạng thái bảng điểm không thay đổi, trả thông báo từ chối theo chính sách chờ xác lập.

**n. Dữ liệu liên quan**
- Bảng `registrations` (PK: `id`) và `enterprise_internships` (PK: `id`): Lưu cột trạng thái chấm điểm `grading_status` (`pending` / `in_progress` / `finalized` / `unlocked`) và mức phạt kỷ luật `penalty_level`.
- Bảng `grades` (PK: `id`; FK: `registration_id` -> `registrations.id`): Lưu điểm tổng kết `final_score` và thông tin khóa sổ theo mô hình truyền thống.
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`): Lưu các sự kiện phê duyệt Khoa, kết quả cuối và kỷ luật trong mô hình QĐ 339.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc kết quả chấm điểm từ `FN-G11-01`.
- Là điều kiện bắt buộc để kích hoạt `FN-G11-04` (Mở khóa bảng điểm), `FN-G11-05` (Phúc khảo điểm), `FN-G12-03` (Hoàn tất đề tài và cấp chứng nhận) và Nhóm 16 (Phát hành chứng chỉ số Tin cậy).

**p. Kỹ thuật triển khai**
- Lớp ứng dụng truyền thống và quy chế đã cài đặt khóa hàng độc quyền ở cấp cơ sở dữ liệu trong giao dịch đơn vị công việc.
- Tuy nhiên tại lớp cầu nối hiện đại, lời gọi chốt điểm được định tuyến vào quy trình hợp nhất trung lập làm phát sinh rào chặn chính sách, trong khi chức năng xuất báo cáo dùng dịch vụ tạo bảng tính Excel thuần túy.

**q. Ý nghĩa thực tiễn**
- Đây là điểm nghẽn trung tâm của chuỗi đánh giá hiện tại: do chưa có điểm chốt hợp lệ từ giao diện người dùng (ngoài dữ liệu mẫu hoặc quy trình cũ), các quy trình phụ thuộc phía sau như phúc khảo, hoàn tất hồ sơ và cấp bằng số không thể vận hành trơn tru từ đầu đến cuối qua giao diện web.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Phân tích hạn chế thực tế: Ca sử dụng lõi và trang xuất Excel đã tồn tại, nhưng thao tác chốt khóa điểm chính thức và áp dụng kỷ luật học thuật không thể thực hiện trên hệ thống thực tế vì cầu nối đánh giá điều hướng chốt điểm vào trạng thái chặn `POLICY_PENDING`, khóa cứng đường áp dụng kỷ luật trực tiếp, và không có giao diện người dùng nào nối tới thao tác chốt điểm (trang được gán nhãn trong tài liệu thực chất chỉ xuất tệp Excel).

**s. Bằng chứng mã nguồn**
- Cầu nối & Ứng dụng & Hạ tầng:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`finalizeGrade()` L193–L196 ủy quyền vào `assessmentAction(..., 'finalize', [])` -> `unifiedWorkflow()`; `applyDisciplinaryFailure()` L258–L261 trả `Result::failure(...)` cố định).
  - `src/modules/Evaluation/Application/FinalizeGrade.php`, `ApplyDisciplinaryFailure.php` (tồn tại như lớp cũ/chưa nối UI, dùng `FOR UPDATE` qua `SqlGradeRepository.php`).
  - `src/modules/Evaluation/Application/UnifiedGradingWorkflow.php` (ném `DomainException('POLICY_PENDING')` đối với `finalize`).
- Giao diện xuất báo cáo (bị gán nhầm trong tài liệu): `src/admin/export_results.php` (chỉ đọc dữ liệu và tải Excel qua `ExcelService`, không gọi bất kỳ thao tác chốt điểm nào), `src/api/export_bm22.php`.
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`, `src/tests/test_unified_grading.php`, `src/tests/test_regulation_assessment.php`.

---

### 8.4. Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt

**a. Mã chức năng**
- Mã chính: `FN-G11-04`
- Các chức năng con:
  - `FN-G11-04.1`: Giảng viên gửi yêu cầu mở khóa bảng điểm đã chốt kèm lý do.
  - `FN-G11-04.2`: Giảng viên xác nhận hoặc Quản trị viên / Trưởng khoa phê duyệt mở khóa bảng điểm.

**b. Mô tả chức năng**
Chức năng thiết kế nhằm xử lý các tình huống đặc biệt khi bảng điểm đã khóa cần điều chỉnh do sai sót nhập liệu hoặc thay đổi sau phúc khảo: giảng viên gửi yêu cầu mở khóa kèm lý do, và cấp có thẩm quyền (Trưởng khoa/Quản trị viên) xem xét phê duyệt mở khóa. Trên thực tế mã nguồn hiện nay, toàn bộ hai luồng gửi và duyệt yêu cầu mở khóa điểm đều đã bị rẽ nhánh sang quy trình hợp nhất trung lập và bị chặn thực thi.

**c. Mục đích**
- Kiểm soát chặt chẽ việc sửa đổi bảng điểm sau khi đã chốt sổ, bảo đảm mọi lần mở khóa đều có yêu cầu, lý do và phê duyệt chính thức lưu vết kiểm toán.

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Giảng viên (Lecturer) — khởi tạo yêu cầu mở khóa bảng điểm (hoặc xác nhận trên cổng giảng viên).
  - Quản trị viên / Trưởng khoa — tiếp nhận và phê duyệt yêu cầu mở khóa bảng điểm.
- **Tác nhân phụ**: Sinh viên (Student) — gián tiếp chịu ảnh hưởng nếu bảng điểm được mở khóa để điều chỉnh.

**e. Điều kiện trước**
- Bảng điểm của hồ sơ đăng ký phải đang ở trạng thái đã chốt (`finalized`).
- Người gửi có vai trò hợp lệ tại từng cổng tương ứng và kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có | Biểu mẫu gửi yêu cầu hoặc duyệt | Lớn hơn 0; điểm đang ở trạng thái đã chốt | Xác định bảng điểm đề nghị mở khóa |
| Mã yêu cầu mở khóa | Số nguyên | Có (khi duyệt) | Tham số biểu mẫu quản trị | Thuộc bản ghi yêu cầu mở khóa đang chờ duyệt | Định danh yêu cầu mở khóa cần phê duyệt |
| Lý do đề nghị / ghi chú duyệt mở khóa | Chuỗi ký tự | Có (khi gửi) / Không | Người dùng nhập | Không rỗng khi gửi yêu cầu mở khóa | Giải trình nguyên nhân sửa điểm sau chốt |

**g. Quy trình nghiệp vụ**
1. Khi giảng viên gửi biểu mẫu yêu cầu mở khóa (`FN-G11-04.1`), cổng web gọi hàm yêu cầu mở khóa trên cầu nối phân hệ Đánh giá. Tuy nhiên, hàm này hiện chuyển hướng thẳng vào quy trình chấm điểm hợp nhất trung lập và ném ngoại lệ chặn do chính sách đang ở trạng thái chờ xác lập (`POLICY_PENDING`).
2. Tương tự, khi Quản trị viên hoặc Giảng viên thực hiện phê duyệt yêu cầu mở khóa (`FN-G11-04.2`), lời gọi trên cầu nối cũng bị chuyển vào quy trình hợp nhất trung lập: với vai trò Quản trị viên/Trưởng khoa thì bị từ chối ngay ở bước kiểm tra vai trò giảng viên tại lớp truy xuất ngữ cảnh; với vai trò giảng viên thì bị ném ngoại lệ `POLICY_PENDING`.
3. Về dữ liệu, lược đồ chuẩn của cơ sở dữ liệu **không có bảng riêng** cho yêu cầu mở khóa bảng điểm như tài liệu kỹ thuật cũ liệt kê; trong thiết kế mới theo QĐ 339, yêu cầu và phê duyệt mở khóa được quy hoạch lưu thành bản ghi sự kiện trong bảng đánh giá học vụ dùng chung, còn ca sử dụng di sản trước đây chỉ ghi vết kiểm toán và cập nhật trực tiếp trạng thái điểm.
4. Ngoài ra, tại màn hình xử lý của Quản trị viên, nút từ chối yêu cầu mở khóa chỉ hiển thị thông báo cố định cho biết chưa có luồng từ chối được ghi nhận theo phiên bản hiện hành.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Giảng viên | Nhập lý do và gửi yêu cầu mở khóa bảng điểm | Kiểm tra CSRF và vai trò, gọi cầu nối mở khóa nhưng bị chặn thực thi với lỗi chính sách chờ xác lập (`POLICY_PENDING`) |
| 2 | Quản trị viên / Trưởng khoa | Truy cập trang quản lý mở khóa và nhấn phê duyệt yêu cầu | Gọi cầu nối duyệt mở khóa nhưng bị từ chối phạm vi đối tượng (hoặc `POLICY_PENDING`); nếu nhấn từ chối sẽ nhận thông báo chưa hỗ trợ luồng từ chối |

**i. Luồng thay thế**
- Không có luồng thay thế khả dụng trên giao diện người dùng hiện nay do cả luồng hợp nhất lẫn cơ chế di sản đều không được nối hoạt động.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Gửi yêu cầu mở khóa hoặc phê duyệt mở khóa qua cầu nối đánh giá: luôn thất bại do `POLICY_PENDING` (đối với giảng viên) hoặc `OBJECT_SCOPE_DENIED` (đối với quản trị viên/Trưởng khoa).
  - Thao tác từ chối mở khóa tại trang quản trị: hiển thị thông báo chưa có luồng từ chối theo phiên bản.
  - Truy vấn bảng yêu cầu mở khóa riêng biệt không tồn tại trong lược đồ chuẩn: nếu gọi truy vấn trực tiếp vào bảng đó sẽ gây lỗi không tìm thấy bảng trên cơ sở dữ liệu chuẩn.
- *Khoảng trống ngoại lệ ghi nhận từ mã nguồn*:
  - Danh mục chức năng hệ thống phân loại nhầm hai điểm cuối mở khóa bảng điểm này sang nhóm "Nộp lại đề cương/báo cáo" thuộc phân hệ Nộp bài.

**k. Quy tắc nghiệp vụ**
- `BR-G11-08`: Bảng điểm chỉ có thể yêu cầu mở khóa khi đang ở trạng thái đã chốt; khi mở khóa thành công (theo thiết kế lõi), trạng thái chuyển về mở khóa và không cho phép chỉnh sửa khi chưa có phê duyệt hợp lệ của cấp có thẩm quyền.
- *Nhận xét sự không nhất quán trong mã nguồn*: Có sự mâu thuẫn trên 3 tầng: (1) tài liệu danh mục phân loại sai nhóm sang Nộp bài; (2) tên bảng yêu cầu mở khóa không tồn tại trong lược đồ chuẩn 57 bảng; (3) giao diện web vẫn giữ nguyên các tệp mở khóa nhưng lớp cầu nối phía dưới lại khóa toàn bộ luồng bằng quy trình hợp nhất trung lập (`POLICY_PENDING`).

**l. Dữ liệu đầu ra**
- Ở trạng thái hiện tại: thông báo từ chối thao tác do chính sách chờ xác lập hoặc thông báo chưa hỗ trợ luồng từ chối.

**m. Điều kiện sau**
- **Khi thành công**: Không đạt được qua giao diện web hiện tại do mọi yêu cầu đều bị chặn trước khi ghi nhận.
- **Khi thất bại**: Trạng thái chốt điểm của hồ sơ giữ nguyên, không có yêu cầu hoặc phê duyệt mở khóa mới nào được tạo.

**n. Dữ liệu liên quan**
- Bảng `academic_assessment_records` (PK: `id`; FK: `registration_id` -> `registrations.id`): Nơi quy hoạch lưu bản ghi `UNLOCK_REQUEST` và `UNLOCK_APPROVAL` theo mô hình QĐ 339.
- Bảng `registrations` (PK: `id`) và `audit_logs` (PK: `id`): Theo dõi trạng thái `grading_status` và lịch sử vết kiểm toán mở khóa của lớp cũ.
- *Ghi chú lược đồ*: Bảng `unlock_requests` **không tồn tại** trong lược đồ cơ sở dữ liệu chuẩn `SCHEMA-CANON-V3`.

**o. Mối liên hệ với các chức năng khác**
- Phụ thuộc vào kết quả đã chốt từ `FN-G11-03`.
- Liên quan mật thiết tới quy trình cập nhật lại điểm khi chấp thuận phúc khảo ở `FN-G11-05`.

**p. Kỹ thuật triển khai**
- Cả ba điểm tiếp nhận web (gửi yêu cầu của giảng viên, duyệt của giảng viên và duyệt của quản trị viên) đều gọi qua hai phương thức trên lớp cầu nối đánh giá; các phương thức này định tuyến vào quy trình hợp nhất trung lập nên bị rào chặn chính sách ngăn lại trước khi ghi dữ liệu.

**q. Ý nghĩa thực tiễn**
- Đóng vai trò cơ chế khôi phục kiểm soát sau chốt điểm trong thiết kế, nhưng hiện tại chưa thể sử dụng thực tế trên môi trường vận hành cho tới khi chính sách hợp nhất và cấu trúc lưu trữ yêu cầu mở khóa được hoàn thiện.

**r. Trạng thái triển khai**
`Đang triển khai hoặc chưa hoàn chỉnh`

Phân tích hạn chế thực tế: Giao diện người dùng và các lớp ca sử dụng cũ đã có mặt nhưng luồng chạy thực tế thông qua cầu nối đánh giá bị chặn hoàn toàn bởi ngoại lệ `POLICY_PENDING` và `OBJECT_SCOPE_DENIED`, thiếu luồng từ chối trên giao diện quản trị và không tồn tại bảng dữ liệu riêng trong lược đồ cơ sở dữ liệu chuẩn.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/lecturer/request_unlock.php`, `src/lecturer/approve_unlock.php`.
  - `src/admin/unlock_requests.php` (L34 hiển thị `'Chưa có luồng từ chối được ghi nhận theo phiên bản'`).
- Cầu nối & Ứng dụng & Hạ tầng:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`requestGradeUnlock()` L201–L204, `approveGradeUnlock()` L209–L212 gọi `assessmentAction()` -> `unifiedWorkflow()`).
  - `src/modules/Evaluation/Application/RequestGradeUnlock.php`, `ApproveGradeUnlock.php` (lớp di sản không được gọi bởi `EvaluationBridge`).
  - `src/modules/Evaluation/Infrastructure/SqlUnifiedGradingRepository.php` (`context()` L20 chỉ cho phép `$role === 'lecturer'`).
- Sai lệch lược đồ & tài liệu: bảng `unlock_requests` vắng mặt trong `database/schema_canon_v3.sql`; `docs/system/FUNCTION_CATALOG.md` (`FC-038`, `FC-052`) xếp nhầm vào nhóm `Submission`.
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`, `src/tests/test_unified_grading.php`.

---

### 8.5. Xem kết quả học tập và khiếu nại phúc khảo điểm

**a. Mã chức năng**
- Mã chính: `FN-G11-05`
- Các chức năng con:
  - `FN-G11-05.1`: Sinh viên tra cứu kết quả điểm tổng kết, nhận xét hội đồng, trạng thái chứng chỉ số và mã QR xác thực ngoại tuyến.
  - `FN-G11-05.2`: Sinh viên gửi đơn khiếu nại hoặc phúc khảo kết quả đánh giá.
  - `FN-G11-05.3`: Quản trị viên / Thư ký quản lý và theo dõi danh sách đơn phúc khảo.
  - `FN-G11-05.4`: Trưởng khoa xem xét, chấp nhận hoặc từ chối giải quyết đơn phúc khảo.

**b. Mô tả chức năng**
Chức năng cung cấp cho sinh viên cổng tra cứu kết quả học tập cuối khóa (điểm thành phần, điểm tổng kết, nhận xét hội đồng, kết quả đánh giá theo quy chế công bố nếu có, trạng thái chứng chỉ số kèm mã QR nội bộ tạo ngoại tuyến) và cho phép nộp đơn phúc khảo điểm; đồng thời cung cấp giao diện quản lý cho Quản trị viên và giao diện giải quyết đơn phúc khảo cho Trưởng khoa.

**c. Mục đích**
- Minh bạch hóa kết quả chấm bảo vệ khóa luận/thực tập và thông tin xác thực bằng cấp cho sinh viên.
- Đảm bảo quyền khiếu nại phúc khảo chính đáng của sinh viên và quy trình thẩm định lại của Trưởng khoa.

**d. Tác nhân tham gia**
- **Tác nhân chính**:
  - Sinh viên (Student) — xem kết quả điểm cá nhân và nộp đơn phúc khảo.
  - Trưởng khoa (Dean) — tiếp nhận và giải quyết (chấp nhận hoặc từ chối) đơn phúc khảo điểm.
- **Tác nhân phụ**: Quản trị viên / Thư ký — theo dõi, lọc danh sách và hỗ trợ điều phối đơn phúc khảo.

**e. Điều kiện trước**
- Sinh viên đăng nhập bằng tài khoản sinh viên; đối với nộp đơn phúc khảo, hồ sơ phải có bảng điểm đang ở trạng thái đã chốt (`finalized`), không có đơn phúc khảo đang chờ xử lý trùng lặp, và **không bị chặn bởi cơ chế khóa giai đoạn bảo vệ**.
- Quản trị viên/Thư ký hoặc Trưởng khoa đăng nhập đúng vai trò để xem hoặc giải quyết đơn phúc khảo.
- Mọi thao tác gửi đơn hoặc giải quyết đơn đều phải kèm token CSRF hợp lệ.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký | Số nguyên | Có (khi phúc khảo) | Phiên giao diện sinh viên | Thuộc chính sinh viên đang đăng nhập; đã có điểm chốt | Xác định bảng điểm sinh viên yêu cầu phúc khảo |
| Lý do khiếu nại / phúc khảo | Chuỗi ký tự | Có (khi gửi đơn) | Biểu mẫu sinh viên nhập | Không rỗng; chưa tồn tại đơn đang chờ xử lý cho cùng hồ sơ | Trình bày cơ sở đề nghị xem xét lại điểm |
| Bộ lọc trạng thái đơn | Chuỗi ký tự | Không | Tham số GET trên trang quản lý | Giá trị trạng thái đơn (chờ xử lý, đã duyệt, từ chối, tất cả) | Lọc danh sách đơn phúc khảo ở trang quản trị |
| Mã đơn phúc khảo và quyết định xử lý | Số nguyên / Chuỗi | Có (khi giải quyết) | Biểu mẫu Trưởng khoa | Trạng thái đích là chấp nhận hoặc từ chối; kèm nhận xét của Trưởng khoa | Kết quả xử lý đơn phúc khảo |

**g. Quy trình nghiệp vụ**
1. Khi sinh viên mở trang kết quả học tập (`FN-G11-05.1`), hệ thống lấy thông tin hồ sơ mới nhất của sinh viên, điểm thành phần và điểm tổng kết từ bảng điểm truyền thống, thông tin chứng nhận số (chữ ký Ed25519, bằng chứng neo blockchain Sepolia nếu đã phát hành), sinh mã QR xác thực hoàn toàn ngoại tuyến ngay trên máy chủ (đã khắc phục việc phụ thuộc dịch vụ sinh QR bên ngoài ở Chặng 1), và truy vấn thêm kết quả công bố theo quy chế QĐ 339 từ lớp cầu nối nếu có.
2. Khi sinh viên mở trang nộp đơn phúc khảo (`FN-G11-05.2`), hệ thống gọi cơ chế khóa giai đoạn bảo vệ ngay đầu trang trước cả bước kiểm tra bảng điểm đã chốt. Cơ chế này sẽ **chuyển hướng cưỡng bức** sinh viên về trang lịch bảo vệ nếu hồ sơ vẫn đang ở trạng thái đã phê duyệt (`approved`) và có bản nộp cuối đã duyệt hoặc cờ đủ điều kiện bảo vệ hoặc đã có lịch bảo vệ — chỉ duy nhất trạng thái hồ sơ đã hoàn tất (`completed`) mới vượt qua được rào chặn này. Điều này tạo ra **bế tắc quy trình (deadlock)**: sinh viên có điểm đã chốt nhưng hồ sơ chưa hoàn tất sẽ không thể mở trang nộp đơn phúc khảo.
3. Trong trường hợp vượt qua được rào chặn đầu trang, ca sử dụng nộp đơn phúc khảo hoạt động đầy đủ: xác thực quyền sở hữu sinh viên (chống IDOR), xác minh điểm đã chốt và không có đơn đang chờ xử lý trước khi lưu đơn mới.
4. Quản trị viên/Thư ký mở trang danh sách đơn (`FN-G11-05.3`) để lọc và theo dõi đơn phúc khảo. Tuy nhiên, trang này ghép trực tiếp chuỗi trích dẫn vào câu truy vấn SQL lọc trạng thái thay vì dùng truy vấn tham số hóa chuẩn mực, đồng thời giới hạn quyền truy cập không bao gồm Trưởng khoa khiến nút thao tác dành riêng cho Trưởng khoa nằm trong trang trở thành mã chết không thể truy cập.
5. Khi Trưởng khoa mở trang giải quyết đơn (`FN-G11-05.4`), giao diện gặp hai lỗi hiển thị/dữ liệu: ô hiển thị điểm số dùng lớp CSS nền chưa được định nghĩa trong cấu hình giao diện nên văn bản trắng bị chìm trên nền trắng, và lịch sử xử lý đọc cột thời gian cập nhật không tồn tại trên bảng đơn phúc khảo nên luôn hiển thị ngày mặc định `01/01/1970`. Quan trọng hơn, khi Trưởng khoa nhấn lưu quyết định xử lý đơn phúc khảo, ca sử dụng giải quyết đơn ở tầng ứng dụng **lập tức trả về thất bại chờ xác lập chính sách (`POLICY_PENDING`)** ngay từ những dòng đầu tiên trước khi chạy tới đoạn logic xử lý thật phía dưới.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Sinh viên | Mở trang xem kết quả học tập | Nạp điểm từ bảng điểm truyền thống, dữ liệu công bố quy chế (nếu có), thông tin chứng chỉ tin cậy và tự sinh mã QR ngoại tuyến nếu chứng chỉ hoạt động |
| 2 | Sinh viên | Mở trang khiếu nại phúc khảo và gửi lý do phúc khảo | Kiểm tra khóa giai đoạn bảo vệ (nguy cơ chặn chuyển hướng nếu hồ sơ chưa `completed`); nếu qua, kiểm tra sở hữu hồ sơ, điểm đã chốt, chống gửi trùng và lưu đơn chờ xử lý |
| 3 | Quản trị viên / Thư ký | Xem và lọc danh sách đơn phúc khảo | Truy vấn danh sách đơn kèm điểm thành phần liên quan để theo dõi tiến độ |
| 4 | Trưởng khoa | Mở danh sách đơn chờ và gửi quyết định chấp nhận/từ chối | Kiểm tra phân quyền và CSRF, gọi ca sử dụng giải quyết đơn nhưng hiện trả thất bại `POLICY_PENDING` và giữ nguyên trạng thái đơn |

**i. Luồng thay thế**
- **Xem kết quả khi hồ sơ ở trạng thái đã hoàn tất**: Khi hồ sơ của sinh viên đã chuyển hẳn sang trạng thái hoàn tất (`completed`), rào chặn giai đoạn bảo vệ được gỡ bỏ, cho phép sinh viên truy cập bình thường vào biểu mẫu nộp đơn phúc khảo.

**j. Luồng ngoại lệ**
- *Ngoại lệ có bằng chứng trong mã nguồn*:
  - Sinh viên còn ở trạng thái đăng ký đang duyệt và đã vào pha bảo vệ mở trang phúc khảo: bị chuyển hướng tự động về trang lịch bảo vệ trước khi kiểm tra điểm chốt.
  - Sinh viên chưa có điểm hoặc điểm chưa chốt, hoặc đã có đơn phúc khảo đang chờ xử lý: bị từ chối ở ca sử dụng nộp đơn.
  - Sinh viên cố gửi đơn phúc khảo cho hồ sơ của sinh viên khác: bị từ chối kiểm tra sở hữu (chống IDOR).
  - Trưởng khoa thực hiện chấp nhận hoặc từ chối đơn phúc khảo: bị trả lỗi `POLICY_PENDING` ngay ở đầu ca sử dụng giải quyết đơn.
  - Lỗi giao diện/dữ liệu trên trang Trưởng khoa: ô điểm dùng lớp CSS không tồn tại khiến chữ trắng khó đọc trên nền trắng; lịch sử đơn phúc khảo đọc trường cập nhật không tồn tại gây hiển thị ngày `01/01/1970`.
  - Truy cập nút dành cho Trưởng khoa trên trang quản lý phúc khảo của Quản trị viên: không thể xảy ra vì kiểm tra phân quyền ở đầu trang đã loại vai trò Trưởng khoa.

**k. Quy tắc nghiệp vụ**
- `BR-G11-09`: Sinh viên chỉ được gửi tối đa một đơn phúc khảo đang chờ xử lý cho một hồ sơ đăng ký và chỉ khi điểm đã được chốt sổ.
- `BR-G11-10`: Nếu chấp thuận phúc khảo (trong phần logic đang bị tạm khóa của ca sử dụng), bảng điểm phải tự động mở khóa để cho phép chấm lại/cập nhật điểm theo quy chế.
- `BR-G11-11`: Mã QR trên trang kết quả học tập chỉ hiển thị bằng cơ chế sinh ảnh nội bộ ngoại tuyến khi chứng chỉ số đang ở trạng thái hoạt động hợp lệ.
- *Nhận xét sự không nhất quán trong mã nguồn*: Cơ chế khóa giai đoạn bảo vệ đặt tại đầu trang phúc khảo mâu thuẫn với vòng đời nghiệp vụ (phúc khảo phải thực hiện được sau khi chốt điểm và trước khi đóng/hoàn tất hồ sơ, nhưng khóa này chỉ mở khi hồ sơ đã hoàn tất); đồng thời ca sử dụng giải quyết phúc khảo bị chặn bởi `POLICY_PENDING` khiến vòng đời phúc khảo khép kín chưa thể hoàn thành qua giao diện Trưởng khoa.

**l. Dữ liệu đầu ra**
- Màn hình kết quả học tập hiển thị điểm, xếp loại, nhận xét, trạng thái chứng chỉ tin cậy và mã QR nội bộ (ảnh Base64 PNG sinh ngoại tuyến).
- Bản ghi đơn phúc khảo trạng thái chờ xử lý (khi nộp đơn thành công).
- Thông báo lỗi `POLICY_PENDING` (khi Trưởng khoa xử lý đơn).

**m. Điều kiện sau**
- **Khi thành công** (xem kết quả hoặc nộp đơn sau khi hoàn tất hồ sơ): Trang kết quả hiển thị đầy đủ; đơn phúc khảo mới được tạo ở trạng thái chờ xử lý và thông báo thành công.
- **Khi thất bại**: Không tạo đơn phúc khảo (nếu vướng khóa giai đoạn hoặc chưa chốt điểm); đơn phúc khảo vẫn nằm ở trạng thái chờ xử lý khi Trưởng khoa nhấn giải quyết do vướng `POLICY_PENDING`.

**n. Dữ liệu liên quan**
- Bảng `grade_appeals` (PK: `id`; FK: `registration_id` -> `registrations.id`, `student_id` -> `users.id`): Lưu `reason`, `dean_comment`, `status` (`pending`/`approved`/`rejected`), `created_at` (**không có** cột `updated_at`).
- Bảng `grades` (PK: `id`; FK: `registration_id` -> `registrations.id`): Nguồn điểm tổng kết và điểm thành phần hiển thị trên trang kết quả và trang phúc khảo.
- Bảng `registrations` (PK: `id`): Kiểm tra trạng thái hồ sơ, cờ chấm điểm và điều kiện khóa giai đoạn bảo vệ.
- Bảng `academic_credentials` (PK: `id`; FK: `registration_id` -> `registrations.id`) và `academic_assessment_records`: Cung cấp dữ liệu chứng chỉ tin cậy, chữ ký số, neo chuỗi khối và kết quả QĐ 339 công bố.

**o. Mối liên hệ với các chức năng khác**
- Đọc kết quả từ `FN-G11-01` và `FN-G11-03`.
- Liên kết chặt chẽ với Nhóm 16 (Tin cậy và Blockchain) để hiển thị thông tin chữ ký Ed25519, giao dịch Sepolia và liên kết trang xác thực công khai từ mã QR trên trang kết quả.
- Ảnh hưởng trực tiếp đến `FN-G12-03` vì hồ sơ còn đơn phúc khảo đang chờ xử lý không được phép xét hoàn tất đề tài.

**p. Kỹ thuật triển khai**
- Sinh viên xem kết quả dùng truy vấn đọc kết hợp lớp cầu nối đánh giá và cầu nối tin cậy; mã QR được tạo nội bộ không phụ thuộc mạng ngoài bằng thư viện sinh QR tích hợp xuất dạng chuỗi Base64.
- Ca sử dụng nộp đơn dùng giao dịch cơ sở dữ liệu với khóa đọc và kiểm tra quyền sở hữu sinh viên; ca giải quyết đơn đang đặt câu lệnh trả về chặn chính sách sớm trước khối logic giao dịch mở khóa.

**q. Ý nghĩa thực tiễn**
- Phần xem kết quả học tập kèm QR ngoại tuyến giúp sinh viên tra cứu kết quả an toàn và minh bạch mọi lúc; tuy nhiên nút thắt chuyển hướng ở trang nộp đơn phúc khảo và khóa chính sách ở hàm giải quyết đơn của Trưởng khoa đang cản trở chu trình khiếu nại điểm thực tế.

**r. Trạng thái triển khai**
`Đã triển khai nhưng còn hạn chế`

Phân tích hạn chế thực tế: Trang xem kết quả học tập (kèm mã QR nội bộ sinh ngoại tuyến hoạt động chuẩn xác), quy trình nộp đơn phúc khảo (khi đủ trạng thái) và màn hình liệt kê đơn đều đã triển khai. Tuy nhiên chức năng còn các lỗi và giới hạn nghiêm trọng: (1) trang nộp đơn phúc khảo bị khóa chuyển hướng bởi cơ chế khóa giai đoạn bảo vệ nếu hồ sơ chưa ở trạng thái hoàn tất; (2) ca sử dụng giải quyết đơn phúc khảo của Trưởng khoa bị chặn cứng ở trạng thái `POLICY_PENDING`; (3) giao diện Trưởng khoa lỗi lớp kiểu hiển thị chưa được khai báo khiến chữ trắng bị chìm trên nền trắng và đọc trường ngày cập nhật không tồn tại nên hiển thị ngày mặc định `01/01/1970`; (4) trang quản lý phúc khảo dùng nối chuỗi trích dẫn trong câu truy vấn và chứa nút Trưởng khoa là mã chết.

**s. Bằng chứng mã nguồn**
- Giao diện/Entrypoint:
  - `src/student/results.php` (L99 gọi `SimpleQR::getBase64($qrPayloadUrl)` tạo QR ngoại tuyến; hiển thị bảng `grades`, `EvaluationBridge::publishedAssessmentForStudent()`, bằng chứng Ed25519 và Sepolia từ `academic_credentials`).
  - `src/student/appeal_grade.php` (L8 gọi `checkDefensePhaseLock()` định nghĩa tại `src/includes/auth.php` L188–L215 gây deadlock chuyển hướng về `defense-schedule.php` trước khi kiểm tra điểm chốt ở L18; gọi `EvaluationBridge::submitGradeAppeal()`).
  - `src/admin/appeals_management.php` (L7 chỉ cho `['admin', 'secretary', 'it_admin']` khiến nhánh L133 `currentRole() === 'dean'` thành mã chết; L18 nối chuỗi `$conn->quote($status_filter)` vào SQL).
  - `src/dean/appeals.php` (L154 dùng lớp CSS `bg-primary-600` và `text-primary-600` không tồn tại trong `src/includes/header.php` làm ô điểm bị trắng chữ trên nền trắng; L254 đọc `$h['updated_at']` không tồn tại trong bảng `grade_appeals` hiển thị `01/01/1970`).
- Cầu nối & Ứng dụng & Hạ tầng:
  - `src/modules/Evaluation/Presentation/EvaluationBridge.php` (`submitGradeAppeal()`, `resolveGradeAppeal()`, `publishedAssessmentForStudent()`).
  - `src/modules/Evaluation/Application/SubmitGradeAppeal.php`, `ResolveGradeAppeal.php` (L50 trả sớm `Result::failure('POLICY_PENDING')`, vô hiệu hóa logic L54–L98).
  - `src/modules/Evaluation/Infrastructure/SqlGradeAppealRepository.php` (L1–L115; bảng `grade_appeals`).
  - `src/includes/SimpleQR.php`.
- Kiểm thử liên quan: `src/tests/test_evaluation_module.php`, `src/tests/test_grading_remediation.php` (L86–L93 kiểm thử `ResolveGradeAppeal` trả `POLICY_PENDING`), `src/tests/test_document_qr.php`, `src/tests/test_m72a_presentation_boundaries.php`.

---

## Tổng kết Nhóm 11

### Bảng tổng hợp chức năng

| Mã chức năng | Tên chức năng | Số chức năng con | Tác nhân chính | Trạng thái triển khai |
| :--- | :--- | :---: | :--- | :--- |
| `FN-G11-01` | Nhập điểm, nhận xét và biểu mẫu chấm điểm đa nguồn | 3 | Giảng viên | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-02` | Ký số và xác minh phiếu đánh giá của doanh nghiệp | 2 | Doanh nghiệp | Đã triển khai nhưng còn hạn chế |
| `FN-G11-03` | Tổng hợp điểm, chốt khóa điểm chính thức và xử lý vi phạm kỷ luật học thuật | 3 | Trưởng khoa / Quản trị viên / Thư ký | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-04` | Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt | 2 | Giảng viên, Quản trị viên / Trưởng khoa | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-05` | Xem kết quả học tập và khiếu nại phúc khảo điểm | 4 | Sinh viên, Trưởng khoa | Đã triển khai nhưng còn hạn chế |

- **Tổng số chức năng chính**: 5
- **Tổng số chức năng con**: 14

### Phân bố theo 6 mức trạng thái chuẩn

| Mức trạng thái | Số lượng | Các chức năng |
| :--- | :---: | :--- |
| `Đã triển khai và có bằng chứng hoạt động` | 0 | — |
| `Đã triển khai nhưng còn hạn chế` | 2 | `FN-G11-02`, `FN-G11-05` |
| `Đang triển khai hoặc chưa hoàn chỉnh` | 3 | `FN-G11-01`, `FN-G11-03`, `FN-G11-04` |
| `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm` | 0 | — |
| `Được đề xuất nhưng chưa triển khai` | 0 | — |
| `Chưa đủ bằng chứng để xác định` | 0 | — |

### Sai lệch giữa tài liệu, thiết kế và mã nguồn thực tế

| STT | Nội dung tài liệu / thiết kế / thông báo UI | Thực tế trong mã nguồn | Tác động |
| :--- | :--- | :--- | :--- |
| 1 | `USE_CASE_REGISTRY.md` (`UC-EVA-01`, `UC-EVA-02`, `UC-EVA-05`, `UC-EVA-07`) đánh dấu toàn bộ luồng chấm điểm, chốt điểm, giải quyết phúc khảo và mở khóa điểm là `IMPLEMENTED`. | `GradingPolicyResolver` và `UnifiedGradingWorkflow` khóa cứng toàn bộ hành động chấm/chốt/lập biên bản/mở khóa bằng `POLICY_PENDING` (chỉ cho `save_draft`); `ResolveGradeAppeal::execute()` trả `POLICY_PENDING` ở dòng 50; `EvaluationBridge::recordGrade()` và `applyDisciplinaryFailure()` bị tắt hoàn toàn. | Giao diện chấm điểm hợp nhất không thể nhập/chốt điểm, và Trưởng khoa không thể giải quyết đơn phúc khảo trên thực tế. |
| 2 | `USE_CASE_REGISTRY.md` (`UC-EVA-02`) ánh xạ "Chốt kết quả đánh giá" tới `admin/export_results.php`. | `src/admin/export_results.php` chỉ xuất dữ liệu `grades` và `plagiarism_score` ra tệp Excel qua `ExcelService`, không có thao tác chốt điểm (`finalize`). | Không có màn hình chốt điểm hoạt động tương ứng như tài liệu liệt kê. |
| 3 | Tài liệu thiết kế tồn tại 1 quy chế chấm điểm thống nhất; `FUNCTION_CATALOG.md` liệt kê cả `download_evaluation.php` (`FC-167`) và `download_enterprise_evaluation.php` (`FC-168`). | Hệ thống tồn tại 3 công thức/mô hình song song (`ScoreCalculationRule`, `GradeCalculator`, `RegulationAssessmentPolicy`, cùng lớp chắn `UnifiedGradingContract`); hai tệp `download_evaluation.php` và `download_enterprise_evaluation.php` hoàn toàn **không tồn tại** trên đĩa. | Mâu thuẫn công thức tính điểm giữa các lớp cũ/mới và có tệp ma trong danh mục chức năng. |
| 4 | Tài liệu và bảng thiết kế cũ liệt kê bảng `unlock_requests`; `FUNCTION_CATALOG.md` (`FC-038`, `FC-052`) xếp `admin/unlock_requests.php` và `lecturer/approve_unlock.php` vào nhóm `Submission` (mở khóa nộp lại tài liệu). | Bảng `unlock_requests` không có trong `database/schema_canon_v3.sql`; cả hai trang trên thực chất là chức năng mở khóa bảng điểm của phân hệ Đánh giá và đều bị chặn bởi `POLICY_PENDING`/`OBJECT_SCOPE_DENIED`. | Sai lệch phân loại mô-đun trong danh mục và thiếu bảng dữ liệu chuyên biệt trong lược đồ chuẩn. |
| 5 | `enterprise/evaluate.php`, `enterprise/evaluations.php` và `EvaluationPKIService` được mô tả là ký số PKI doanh nghiệp; `student/results.php` trước đây từng phụ thuộc API QR ngoài. | `EnterpriseEvaluationSignature` chỉ dùng SHA-256 keyed string (`hash('sha256', "$studentCode\|$total\|$signedAt$secret")`), không phải PKI; `enterprise/evaluate.php` & `api/enterprise/evaluate.php` lại gọi `SqlEnterpriseInternshipWorkflow->evaluate()` thay vì `EvaluationBridge::signEnterpriseEvaluation()`. Riêng `student/results.php` hiện đã chuyển sang dùng `SimpleQR::getBase64()` ngoại tuyến đúng như cập nhật Chặng 1. | Phân tách luồng ký doanh nghiệp và xác nhận tính ngoại tuyến của mã QR trên trang kết quả. |
| 6 | Sinh viên có thể gửi đơn phúc khảo khi có điểm đã chốt (`student/appeal_grade.php`); Trưởng khoa xem lịch sử và điểm trên `dean/appeals.php`. | `student/appeal_grade.php:8` gọi `checkDefensePhaseLock()` gây deadlock chuyển hướng nếu hồ sơ vẫn là `approved` chưa `completed`; `dean/appeals.php` lỗi CSS `bg-primary-600` không tồn tại và đọc cột `updated_at` không có trên `grade_appeals` (`01/01/1970`); `admin/appeals_management.php` dùng `$conn->quote()` ghép SQL và nút `dean` là mã chết. | Sinh viên có thể bị khóa ngoài trang phúc khảo trước khi hoàn tất đề tài; giao diện Khoa bị lỗi hiển thị. |
