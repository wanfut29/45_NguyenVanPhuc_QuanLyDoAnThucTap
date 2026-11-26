# Đặc Tả Use Case Chuẩn Hóa — Cụm 03: Hợp tác Doanh nghiệp và Thực tập B2B (D05)

Tài liệu đặc tả chi tiết **11 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-ENT-01` | Quản lý hồ sơ đơn vị doanh nghiệp đối tác | Doanh nghiệp | Độc lập | `FN-G05-01` | Đã triển khai nhưng còn hạn chế |
| 2 | `UC-ENT-02` | Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện | Quản trị viên, Trưởng khoa | Độc lập | `FN-G05-01` | Đã triển khai nhưng còn hạn chế |
| 3 | `UC-ENT-03` | Đăng và quản lý vị trí thực tập doanh nghiệp | Doanh nghiệp | Độc lập | `FN-G05-02` | Đã triển khai nhưng còn hạn chế |
| 4 | `UC-ENT-04` | Ứng tuyển và xét duyệt hồ sơ thực tập | Sinh viên, Doanh nghiệp | Độc lập | `FN-G05-03` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-ENT-05` | Cấp phát và quản lý giấy giới thiệu thực tập (QR) | Quản trị viên, Giáo vụ khoa, Sinh viên | Độc lập | `FN-G05-04` | Đã triển khai nhưng còn hạn chế |
| 6 | `UC-ENT-06` | Xác minh giấy giới thiệu thực tập công khai (Zero-PII) | Người tra cứu công khai | Độc lập | `FN-G05-04` | Đã triển khai nhưng còn hạn chế |
| 7 | `UC-ENT-07` | Tiếp nhận sinh viên qua mã QR và giám sát thực tập | Doanh nghiệp, Quản trị viên | Độc lập | `FN-G05-05` | Đang triển khai hoặc chưa hoàn chỉnh |
| 8 | `UC-ENT-08` | Chuyển đổi hoặc đình chỉ đơn vị thực tập | Sinh viên, Giảng viên | Độc lập | `FN-G05-06`, `FN-G20-02` | Đang triển khai hoặc chưa hoàn chỉnh |
| 9 | `UC-ENT-09` | Đánh giá và ký xác nhận kết quả thực tập | Doanh nghiệp | Độc lập | `FN-G05-07`, `FN-G11-02` | Đã triển khai nhưng còn hạn chế |
| 10 | `UC-ENT-10` | Đánh giá phản hồi chất lượng đơn vị thực tập | Sinh viên | Độc lập | `FN-G05-07` | Đã triển khai nhưng còn hạn chế |
| 11 | `UC-ENT-11` | Gợi ý ứng viên thực tập phù hợp (AI Talent Hunter) | Doanh nghiệp | `<<extend>>` `UC-ENT-04` (EP: Gợi ý ứng viên Opt-in) | `FN-G05-08` | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-ENT-01: Quản lý hồ sơ đơn vị doanh nghiệp đối tác

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-01` |
| Tên nghiệp vụ | Quản lý hồ sơ đơn vị doanh nghiệp đối tác |
| Mục tiêu | Cho phép đại diện doanh nghiệp chủ động cập nhật thông tin hồ sơ pháp nhân, mô tả đơn vị, địa chỉ liên hệ và tài nguyên thương hiệu của chính doanh nghiệp mình trên cổng B2B. |
| Tác nhân chính | Doanh nghiệp |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Tài khoản doanh nghiệp đã đăng nhập mở trang Quản lý hồ sơ đơn vị (`src/enterprise/profile.php`). |
| Tiền điều kiện | - Tài khoản có vai trò `enterprise` gắn liên kết thành viên hợp lệ trong `enterprise_memberships`.
- Yêu cầu cập nhật POST kèm `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Thành công**: Thông tin hồ sơ doanh nghiệp của chính đơn vị được cập nhật trong bảng `enterprises`.
- **Thất bại**: Từ chối HTTP 403 khi sai CSRF hoặc cố ghi chéo hồ sơ doanh nghiệp khác. |
| Luồng chính | 1. [Doanh nghiệp] Truy cập `enterprise/profile.php` -> Hệ thống: Nạp dữ liệu hồ sơ đơn vị thuộc phạm vi `enterprise_memberships`.
2. [Doanh nghiệp] Chỉnh sửa địa chỉ, điện thoại, lĩnh vực, mô tả đơn vị và gửi POST kèm CSRF -> Hệ thống: Kiểm tra quyền sở hữu đơn vị và hợp lệ định dạng.
3. [Hệ thống] Cập nhật bảng `enterprises` trong phạm vi `enterprise_id` hiện tại -> Hệ thống: Trả thông báo cập nhật thành công. |
| Luồng thay thế | A1. **Đổi mật khẩu tài khoản đại diện**: Đại diện doanh nghiệp thay đổi mật khẩu đăng nhập riêng mà không ảnh hưởng dữ liệu pháp nhân chung của doanh nghiệp. |
| Luồng ngoại lệ | E1. **Truy cập chéo IDOR hoặc thiếu CSRF**: `EnterpriseResourceAuthorization` chặn truy cập hồ sơ doanh nghiệp không thuộc quyền quản lý. |
| Quy tắc nghiệp vụ | `BR-G05-01`, `BR-G05-02`, `BR-G05-03`, `BR-G05-04` |
| Chức năng liên quan | `FN-G05-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/enterprise-memberships.php, src/admin/enterprises.php, src/admin/verify_enterprises.php, src/api/admin/enterprises.php, src/api/admin/verify_enterprise.php; Bảng CSDL: audit_logs; Kiểm thử: src/tests/test_enterprise_authorization_integrity.php, src/tests/test_enterprise_routes_activation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-02: Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-02` |
| Tên nghiệp vụ | Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện |
| Mục tiêu | Cho phép Quản trị viên và Trưởng khoa thẩm định pháp nhân doanh nghiệp mới đăng ký, phê duyệt hoặc từ chối tư cách đối tác và gán/thu hồi nhân sự đại diện doanh nghiệp. |
| Tác nhân chính | Quản trị viên, Trưởng khoa |
| Tác nhân phụ | Giáo vụ khoa |
| Sự kiện kích hoạt | Quản trị viên hoặc Trưởng khoa mở danh sách doanh nghiệp chờ xác minh (`admin/verify_enterprises.php`, `admin/enterprise-memberships.php`). |
| Tiền điều kiện | - Người dùng có vai trò `admin` hoặc `dean` với phiên hợp lệ và CSRF token.
- Bản ghi doanh nghiệp đối tác tồn tại trong bảng `enterprises`. |
| Hậu điều kiện | - **Thành công**: Trạng thái `is_verified` của doanh nghiệp và liên kết nhân sự trong `enterprise_memberships` được cập nhật kèm nhật ký kiểm toán.
- **Thất bại**: Giữ nguyên trạng thái chờ xác minh nếu thiếu lý do từ chối hoặc trùng liên kết thành viên. |
| Luồng chính | 1. [Quản trị viên / Trưởng khoa] Mở danh sách doanh nghiệp chờ duyệt -> Hệ thống: Hiển thị mã số thuế, thông tin pháp nhân và người liên hệ.
2. [Quản trị viên / Trưởng khoa] Thực hiện phê duyệt (`verify`) hoặc từ chối doanh nghiệp kèm lý do -> Hệ thống: Cập nhật `enterprises.is_verified` và ghi nhật ký kiểm toán.
3. [Quản trị viên] Gán hoặc thu hồi tài khoản đại diện/mentor trong `enterprise_memberships` -> Hệ thống: Kích hoạt phạm vi truy cập cổng B2B cho tài khoản liên kết. |
| Luồng thay thế | A1. **Thu hồi xác minh tạm thời**: Khi doanh nghiệp vi phạm quy chế thực tập, Quản trị viên chuyển trạng thái đình chỉ tiếp nhận sinh viên mới. |
| Luồng ngoại lệ | E1. **Doanh nghiệp chưa xác minh cố đăng tin**: Bị chặn ở lớp kiểm tra điều kiện cho tới khi hoàn tất `UC-ENT-02`. |
| Quy tắc nghiệp vụ | `BR-G05-01`, `BR-G05-02`, `BR-G05-03`, `BR-G05-04` |
| Chức năng liên quan | `FN-G05-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/enterprise-memberships.php, src/admin/enterprises.php, src/admin/verify_enterprises.php, src/api/admin/enterprises.php, src/api/admin/verify_enterprise.php; Bảng CSDL: audit_logs; Kiểm thử: src/tests/test_enterprise_authorization_integrity.php, src/tests/test_enterprise_routes_activation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-03: Đăng và quản lý vị trí thực tập doanh nghiệp

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-03` |
| Tên nghiệp vụ | Đăng và quản lý vị trí thực tập doanh nghiệp |
| Mục tiêu | Cho phép doanh nghiệp đã xác minh đăng tải, chỉnh sửa, đóng/mở và xóa vị trí thực tập (giới hạn `1..20` chỉ tiêu) theo phạm vi doanh nghiệp sở hữu, đồng thời cho phép Quản trị viên hoặc Trưởng khoa thẩm định trước khi công bố cho sinh viên ứng tuyển. |
| Tác nhân chính | Doanh nghiệp |
| Tác nhân phụ | Quản trị viên, Trưởng khoa |
| Sự kiện kích hoạt | Đại diện doanh nghiệp mở màn hình quản lý vị trí thực tập để tạo/sửa tin tuyển dụng, hoặc Quản trị viên/Trưởng khoa mở hàng chờ kiểm duyệt đề tài doanh nghiệp. |
| Tiền điều kiện | - Doanh nghiệp đã đăng nhập hợp lệ với liên kết đại diện `active` và doanh nghiệp đã xác minh.<br>- Thao tác kiểm duyệt tin tuyển dụng yêu cầu vai trò `admin` hoặc `dean`. |
| Hậu điều kiện | - **Khi thành công**: Vị trí thực tập lưu vào `enterprise_topics` (chờ duyệt hoặc công bố `approved`); khi xóa thành công sẽ loại bỏ bản ghi không có ứng tuyển.<br>- **Khi thất bại**: Từ chối nếu chỉ tiêu ngoài đoạn `[1, 20]`, còn ứng tuyển hợp lệ hoặc sửa chéo doanh nghiệp khác. |
| Luồng chính | 1. [Doanh nghiệp] Truy cập quản lý vị trí thực tập và nhập tiêu đề, mô tả, chuyên ngành, số lượng tuyển → Hệ thống: Kiểm tra ngữ cảnh đại diện và hiển thị danh sách đề tài kèm trạng thái hạn nộp.<br>2. [Doanh nghiệp] Gửi biểu mẫu tạo hoặc cập nhật vị trí thực tập → Hệ thống: Đính kèm `csrf_token` và gửi yêu cầu tới API vị trí doanh nghiệp.<br>3. [Hệ thống] Xác thực quyền đại diện, CSRF và kiểm tra số lượng trong khoảng `[1, 20]` → Hệ thống: Lưu hoặc cập nhật bản ghi trong `enterprise_topics`.<br>4. [Hệ thống] Trả phản hồi JSON xác nhận hoàn tất → Hệ thống: Cập nhật danh sách vị trí của doanh nghiệp.<br>5. [Quản trị viên / Trưởng khoa] Thực hiện phê duyệt hoặc ẩn tin tuyển dụng doanh nghiệp → Hệ thống: Cập nhật trạng thái kiểm định và thông báo tới doanh nghiệp. |
| Luồng thay thế | A1. **Chuyển nhanh trạng thái đóng/mở vị trí**: Doanh nghiệp đổi nhanh trạng thái hiển thị vị trí giữa hoạt động và đóng/ẩn.<br>A2. **Xóa vị trí thực tập**: Hệ thống kiểm tra nếu không còn hồ sơ ứng tuyển chưa bị từ chối thì cho phép xóa vị trí khỏi CSDL. |
| Luồng ngoại lệ | E1. **Vượt ngưỡng chỉ tiêu tuyển `[1, 20]` hoặc còn ứng viên đang xử lý** *(bằng chứng mã nguồn)*: Từ chối lưu khi chỉ tiêu nhỏ hơn 1/lớn hơn 20 hoặc từ chối xóa khi còn hồ sơ ứng tuyển hợp lệ.<br>E2. **Truy cập trái phép vị trí của doanh nghiệp khác (IDOR)** *(bằng chứng mã nguồn)*: Truy vấn kiểm tra đồng thời `topic_id` và `enterprise_id` trả lỗi không tìm thấy/không có quyền.<br>E3. **Phản hồi HTTP 200 khi lỗi ở API quản lý vị trí** *(bằng chứng mã nguồn)*: Khi gặp ngoại lệ khi lưu, điểm cuối API ghi log nhưng vẫn trả HTTP 200 kèm thông điệp lỗi trong JSON. |
| Quy tắc nghiệp vụ | `BR-G05-05`, `BR-G05-06`, `BR-G05-07`, `BR-G05-08` |
| Chức năng liên quan | `FN-G05-02` |
| Bằng chứng triển khai | Mã nguồn: src/api/admin/audit_topic.php, src/api/enterprise/topics.php, src/enterprise/topics.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_enterprise_authorization_integrity.php, src/tests/test_enterprise_routes_activation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-04: Ứng tuyển và xét duyệt hồ sơ thực tập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-04` |
| Tên nghiệp vụ | Ứng tuyển và xét duyệt hồ sơ thực tập |
| Mục tiêu | Thực thi quy trình tuyển chọn thực tập hai giai đoạn: sinh viên ứng tuyển vị trí thực tập B2B còn chỉ tiêu và chưa trùng hồ sơ; doanh nghiệp xem danh sách ứng viên và phê duyệt/từ chối trong giao dịch khóa hàng để chuẩn bị xác nhận học vụ. |
| Tác nhân chính | Sinh viên, Doanh nghiệp |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên chọn vị trí thực tập doanh nghiệp để gửi đơn ứng tuyển, hoặc doanh nghiệp mở danh sách ứng viên để duyệt/từ chối hồ sơ. |
| Tiền điều kiện | - Sinh viên đang hoạt động và chưa có hồ sơ thực tập nào đang chờ, đã duyệt hoặc đang diễn ra.<br>- Vị trí thực tập đích đang mở (`active`), đã kiểm định và doanh nghiệp chủ quản đã xác minh. |
| Hậu điều kiện | - **Khi thành công**: Đơn ứng tuyển lưu vào `enterprise_internships`; nếu doanh nghiệp chấp nhận thì chuyển chờ xác nhận học vụ/cấp giấy giới thiệu; nếu từ chối thì mở khóa cho sinh viên ứng tuyển lại.<br>- **Khi thất bại**: Giao dịch hoàn tác nếu hết chỗ, trùng đơn hoặc sai doanh nghiệp sở hữu. |
| Luồng chính | 1. [Sinh viên] Chọn vị trí thực tập B2B đang mở (`include UC-ENT-02`) và gửi yêu cầu ứng tuyển → Hệ thống: Xác thực vai trò sinh viên và `csrf_token`.<br>2. [Hệ thống] Mở giao dịch khóa đề tài, doanh nghiệp và danh sách hồ sơ sinh viên → Hệ thống: Kiểm tra còn chỉ tiêu, chưa trùng hồ sơ và tạo đơn ứng tuyển mới.<br>3. [Doanh nghiệp] Mở trang quản lý đơn ứng tuyển để xem hồ sơ ứng viên → Hệ thống: Xác thực ngữ cảnh đại diện và hiển thị danh sách ứng viên.<br>4. [Doanh nghiệp] Chọn Chấp nhận hoặc Từ chối ứng viên kèm `csrf_token` → Hệ thống: Xác minh quyền sở hữu và cập nhật quyết định của doanh nghiệp trong giao dịch.<br>5. [Hệ thống] Lưu trạng thái mới (chờ xác nhận học vụ nếu duyệt hoặc mở khóa cho sinh viên nếu từ chối) → Hệ thống: Cập nhật giao diện và phát thông báo liên quan. |
| Luồng thay thế | A1. **Xem lời mời thực tập từ doanh nghiệp**: Sinh viên xem danh sách đề nghị thực tập nhận được từ luồng doanh nghiệp.<br>A2. **Tuyến API xét duyệt cũ ngừng phục vụ**: Yêu cầu gửi vào điểm cuối API xét duyệt cũ bị từ chối với HTTP 404. |
| Luồng ngoại lệ | E1. **Vị trí hết chỉ tiêu, đóng hoặc sinh viên đã có hồ sơ thực tập** *(bằng chứng mã nguồn)*: Giao dịch hoàn tác và trả mã lỗi tương ứng.<br>E2. **Doanh nghiệp xét duyệt hồ sơ của đơn vị khác (IDOR)** *(bằng chứng mã nguồn)*: Kiểm tra đồng thời `enterprise_id` trong giao dịch từ chối cập nhật.<br>E3. **Lộ điểm GPA ứng viên ở danh sách doanh nghiệp** *(bằng chứng mã nguồn)*: Màn hình ứng viên phía doanh nghiệp hiện vẫn hiển thị thông tin GPA sinh viên không cần thiết cho đánh giá ban đầu. |
| Quy tắc nghiệp vụ | `BR-G05-09`, `BR-G05-10`, `BR-G05-11`, `BR-G05-12` |
| Chức năng liên quan | `FN-G05-03` |
| Bằng chứng triển khai | Mã nguồn: src/api/b2b/approve_internship.php, src/api/student/apply_b2b.php, src/enterprise/applications.php, src/services/B2BPortalService.php; Bảng CSDL: enterprise_internships; Kiểm thử: src/tests/test_b2b_portal.php, src/tests/test_internship_full_flow.php, src/tests/test_qa0_internship_e2e.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-05: Cấp phát và quản lý giấy giới thiệu thực tập (QR)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-05` |
| Tên nghiệp vụ | Cấp phát và quản lý giấy giới thiệu thực tập (QR) |
| Mục tiêu | Quản lý vòng đời cấp phát giấy giới thiệu thực tập điện tử: sinh viên gửi đơn xin cấp trong hạn đợt thực tập, báo mất hoặc hủy đơn; Quản trị viên/Giáo vụ khoa duyệt cấp số hiệu văn bản và tạo PDF kèm mã QR ngoại tuyến cho sinh viên và doanh nghiệp tải/in. |
| Tác nhân chính | Quản trị viên, Giáo vụ khoa, Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở cổng giấy giới thiệu thực tập để xin cấp/hủy/báo mất/tải PDF, hoặc Quản trị viên mở màn hình quản lý đơn xin cấp để phê duyệt cấp số văn bản. |
| Tiền điều kiện | - Sinh viên nhập đủ tên, địa chỉ doanh nghiệp đích và nằm trong khung thời hạn cấp giấy của đợt đang mở.<br>- Cán bộ cấp phát có vai trò quản trị, giáo vụ khoa hoặc trưởng khoa hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Đơn lưu trạng thái chờ cấp hoặc chuyển đã phát hành kèm `letter_number`, `qr_token` duy nhất và cho phép kết xuất tệp PDF có mã QR ngoại tuyến.<br>- **Khi thất bại**: Từ chối cấp mới nếu quá hạn đợt hoặc sinh viên đang có giấy hợp lệ chưa hủy. |
| Luồng chính | 1. [Sinh viên] Nhập thông tin doanh nghiệp tiếp nhận và gửi yêu cầu cấp giấy giới thiệu → Hệ thống: Kiểm tra vai trò, `csrf_token` và thời hạn cấp giấy của đợt.<br>2. [Hệ thống] Lưu bản ghi yêu cầu vào `introduction_letters` với trạng thái chờ cấp → Hệ thống: Hiển thị đơn chờ trên cổng sinh viên.<br>3. [Quản trị viên / Giáo vụ khoa] Kiểm tra chi tiết đơn và bấm phê duyệt cấp phát → Hệ thống: Sinh số hiệu văn bản và `qr_token` duy nhất, chuyển trạng thái đã phát hành.<br>4. [Sinh viên / Doanh nghiệp] Chọn tải PDF hoặc in giấy giới thiệu đã cấp → Hệ thống: Sinh tệp PDF động nhúng mã QR ngoại tuyến từ máy chủ (không gọi dịch vụ QR ngoài) dẫn tới cổng xác minh công khai (`extend UC-OPS-09`). |
| Luồng thay thế | A1. **Sinh viên báo mất hoặc hủy đơn xin cấp**: Sinh viên chọn báo mất hoặc hủy giấy giới thiệu để cập nhật trạng thái văn bản tương ứng.<br>A2. **Doanh nghiệp xem/in bản giấy giới thiệu**: Doanh nghiệp đối tác có ngữ cảnh đại diện hợp lệ xem và in bản giấy giới thiệu của sinh viên thực tập tại đơn vị.<br>A3. **API lấy chi tiết/tải tệp**: Điểm cuối chuyên biệt trả JSON chi tiết văn bản hoặc luồng PDF tải xuống. |
| Luồng ngoại lệ | E1. **Lỗ hổng IDOR ngang ở thao tác hủy và báo mất** *(bằng chứng mã nguồn)*: Điểm xử lý hủy hoặc báo mất hiện chưa kiểm tra điều kiện `student_id` chính chủ, cho phép truyền `letter_id` tùy ý để đổi trạng thái giấy của sinh viên khác.<br>E2. **Vượt quá hạn đợt cấp hoặc đã có giấy hiệu lực** *(bằng chứng mã nguồn)*: Chính sách nghiệp vụ từ chối cấp mới khi quá hạn đợt hoặc sinh viên còn giấy hợp lệ.<br>E3. **Lỗi XSS DOM, nhãn AI gây hiểu nhầm và nhúng sai footer** *(bằng chứng mã nguồn)*: Giao diện quản trị nội suy chuỗi chưa thoát HTML trong `innerHTML` và dán nhãn giả `"AI Eligibility Check"`; trang sinh viên nhúng nhầm tệp footer quản trị. |
| Quy tắc nghiệp vụ | `BR-G05-13`, `BR-G05-15`, `BR-G05-16` |
| Chức năng liên quan | `FN-G05-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/manage-letters.php, src/api/download-letter.php, src/api/get_letter_detail.php, src/enterprise/print-letter.php, src/services/DocumentGeneratorService.php; Bảng CSDL: enterprises, introduction_letters; Kiểm thử: src/tests/test_advanced_features.php, src/tests/test_document_qr.php, src/tests/test_introduction_letter_period.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-06: Xác minh giấy giới thiệu thực tập công khai (Zero-PII)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-06` |
| Tên nghiệp vụ | Xác minh giấy giới thiệu thực tập công khai (Zero-PII) |
| Mục tiêu | Cho phép doanh nghiệp tiếp nhận hoặc bên thứ ba không cần đăng nhập quét mã QR trên giấy giới thiệu (hoặc nhập mã văn bản/tham chiếu băm) để kiểm tra tính hợp lệ qua băm SHA-256 có muối và CSP nghiêm ngặt, tuyệt đối không lộ PII và tuyên bố rõ không dùng Blockchain. |
| Tác nhân chính | Người tra cứu công khai |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Cán bộ doanh nghiệp hoặc người tra cứu công khai quét mã QR ngoại tuyến trên giấy giới thiệu thực tập hoặc truy cập cổng xác minh công khai nhập mã tra cứu văn bản. |
| Tiền điều kiện | - Không yêu cầu đăng nhập phiên.<br>- Người tra cứu sở hữu đường dẫn mã QR hoặc mã số hiệu giấy giới thiệu cần đối chiếu; cổng xác minh thiết lập chính sách bảo mật nội dung (CSP). |
| Hậu điều kiện | - **Khi thành công**: Hiển thị rõ ràng trạng thái hiệu lực của giấy giới thiệu (đã phát hành, thu hồi, mất, hủy), tên doanh nghiệp tiếp nhận và phương thức băm truyền thống SHA-256 có muối (không công bố dữ liệu PII nhạy cảm).<br>- **Khi thất bại**: Hiển thị thông báo không hợp lệ/không tìm thấy dưới chính sách bảo vệ CSP. |
| Luồng chính | 1. [Người tra cứu công khai] Quét mã QR ngoại tuyến trên giấy giới thiệu hoặc mở trang xác minh công khai nhập mã tham chiếu → Hệ thống: Tiếp nhận yêu cầu HTTP GET và gắn header bảo mật CSP.<br>2. [Hệ thống] Tính toán và đối chiếu mã tra cứu với hàm băm SHA-256 có muối (`[REDACTED]`) hoặc số văn bản trong `introduction_letters` → Hệ thống: Xác định bản ghi tương ứng.<br>3. [Hệ thống] Kiểm tra trạng thái vòng đời giấy giới thiệu và loại bỏ toàn bộ dữ liệu cá nhân thô (chỉ giữ thông tin xác thực tối thiểu) → Hệ thống: Đính kèm tuyên bố trung thực không dùng chuỗi khối.<br>4. [Hệ thống] Kết xuất kết quả xác minh công khai lên trình duyệt → Hệ thống: Hiển thị trạng thái hợp lệ hoặc thông báo văn bản đã bị hủy/báo mất/không tồn tại. |
| Luồng thay thế | A1. **Giấy giới thiệu đã bị báo mất hoặc thu hồi/hủy**: Thay vì xác nhận hiệu lực, cổng xác minh công khai hiển thị chính xác trạng thái văn bản không còn giá trị sử dụng để doanh nghiệp đối chiếu kịp thời. |
| Luồng ngoại lệ | E1. **Mã tham chiếu không khớp hoặc bị giả mạo** *(bằng chứng mã nguồn)*: Cổng xác minh từ chối xác nhận và trả thông báo không tìm thấy giấy giới thiệu hợp lệ.<br>E2. **Rủi ro IDOR từ luồng hủy/báo mất gián tiếp** *(bằng chứng mã nguồn tại `UC-REG-08`)*: Nếu sinh viên khác lợi dụng lỗ hổng IDOR ngang ở `UC-REG-08` hủy trái phép giấy giới thiệu, cổng xác minh công khai sẽ phản ánh trạng thái đã hủy đúng với bản ghi CSDL hiện tại. |
| Quy tắc nghiệp vụ | `BR-G05-14`, `BR-G05-16` |
| Chức năng liên quan | `FN-G05-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/manage-letters.php, src/api/download-letter.php, src/api/get_letter_detail.php, src/enterprise/print-letter.php, src/services/DocumentGeneratorService.php; Bảng CSDL: enterprises, introduction_letters; Kiểm thử: src/tests/test_advanced_features.php, src/tests/test_document_qr.php, src/tests/test_introduction_letter_period.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-07: Tiếp nhận sinh viên qua mã QR và giám sát thực tập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-07` |
| Tên nghiệp vụ | Tiếp nhận sinh viên qua mã QR và giám sát thực tập |
| Mục tiêu | Hỗ trợ xác nhận sinh viên đã trình diện tiếp nhận tại doanh nghiệp bằng quét mã QR trên giấy giới thiệu và cung cấp bảng giám sát tình hình thực tập cho Quản trị viên/Trưởng khoa, đồng thời ghi nhận việc khóa tuyến điểm danh GPS kế thừa. |
| Tác nhân chính | Doanh nghiệp, Quản trị viên |
| Tác nhân phụ | Sinh viên |
| Sự kiện kích hoạt | Người tiếp nhận tại doanh nghiệp quét mã QR trên giấy giới thiệu để mở trang tiếp nhận, hoặc Quản trị viên/Trưởng khoa mở màn hình giám sát thực tập. |
| Tiền điều kiện | - Sinh viên đã được cấp giấy giới thiệu hợp lệ có `qr_token`.<br>- Đối với bảng giám sát thực tập: cán bộ nhà trường đăng nhập đúng vai trò quản trị, giáo vụ khoa hoặc trưởng khoa. |
| Hậu điều kiện | - **Khi thành công**: Hồ sơ giấy giới thiệu và đăng ký thực tập cập nhật trạng thái đã tiếp nhận (`onboarded_status`).<br>- **Khi dùng nút nhắc nhở trên bảng giám sát**: Không thay đổi CSDL do nút hiện chỉ hiển thị thông báo giả lập phía trình duyệt. |
| Luồng chính | 1. [Doanh nghiệp / Người tiếp nhận] Quét mã QR trên giấy giới thiệu mở trang xác minh tiếp nhận → Hệ thống: Truy xuất thông tin giấy giới thiệu theo `qr_token` và hiển thị nút xác nhận.<br>2. [Doanh nghiệp / Người tiếp nhận] Bấm xác nhận sinh viên đã đến thực tập → Hệ thống: Gọi cầu nối đăng ký cập nhật trạng thái đã tiếp nhận và chuyển hồ sơ sang đang thực tập.<br>3. [Doanh nghiệp] Truy cập tuyến điểm danh QR/GPS cũ → Hệ thống: Chặn truy cập tức thì với mã HTTP 403 do tuyến kế thừa đã đóng.<br>4. [Quản trị viên / Trưởng khoa] Mở màn hình giám sát thực tập và xem chi tiết nhật ký một sinh viên → Hệ thống: Truy vấn tiến độ và nhật ký tuần hiển thị trong hộp thoại.<br>5. [Quản trị viên / Trưởng khoa] Bấm nút gửi nhắc nhở trên bảng giám sát → Hệ thống: Chỉ bật thông báo ảo phía trình duyệt mà không gọi API gửi thông báo thực tế. |
| Luồng thay thế | A1. **Lọc danh sách trên bảng giám sát**: Cán bộ quản trị lọc danh sách sinh viên thực tập theo các trạng thái hoạt động, hoàn thành hoặc đình chỉ.<br>A2. **Quét mã QR từ nhật ký sinh viên**: Liên kết dẫn tới điểm điểm danh cũ đều bị chặn tập trung ở lớp HTTP 403. |
| Luồng ngoại lệ | E1. **Điểm cuối tiếp nhận QR công khai thiếu đăng nhập doanh nghiệp và thiếu CSRF** *(bằng chứng mã nguồn)*: Bất kỳ ai có `qr_token` đều có thể kích hoạt xác nhận tiếp nhận không cần phiên doanh nghiệp hay `csrf_token`, kèm nguy cơ lộ token qua header `Referer`.<br>E2. **Lỗi đọc sai tên thuộc tính nhật ký, XSS và nút nhắc nhở giả trên màn hình giám sát** *(bằng chứng mã nguồn)*: Giao diện giám sát đọc sai tên trường JSON nên báo `undefined`, nội suy thô biến gây XSS và nút gửi nhắc nhở không nối máy chủ.<br>E3. **Mã nguồn cũ sau lớp chặn 403 chưa hoàn chỉnh** *(bằng chứng mã nguồn)*: Điểm danh QR kế thừa nhầm `user_id` thành `enterprise_id` và tham chiếu bảng điểm danh không tồn tại trên lược đồ chuẩn. |
| Quy tắc nghiệp vụ | `BR-G05-17`, `BR-G05-18`, `BR-G05-19` |
| Chức năng liên quan | `FN-G05-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/internship_monitor.php, src/api/admin/get_student_progress.php, src/api/onboard_student.php, src/enterprise/api_process_checkin.php, src/enterprise/scan_qr.php; Bảng CSDL: enterprise_internships, enterprise_weekly_reports; Kiểm thử: src/tests/test_domain_capability_repair.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-ENT-08: Chuyển đổi hoặc đình chỉ đơn vị thực tập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-08` |
| Tên nghiệp vụ | Chuyển đổi hoặc đình chỉ đơn vị thực tập |
| Mục tiêu | Xử lý chuyển đổi hoặc chấm dứt bất thường kỳ thực tập: sinh viên gửi yêu cầu chuyển doanh nghiệp kèm khảo sát lý do rời đơn vị , và giảng viên ra quyết định đình chỉ thực tập khi có vi phạm kỷ luật. |
| Tác nhân chính | Sinh viên, Giảng viên |
| Tác nhân phụ | Quản trị viên |
| Sự kiện kích hoạt | Sinh viên mở trang chuyển doanh nghiệp để nộp đơn và khảo sát rời đơn vị, hoặc giảng viên mở hộp thoại đình chỉ thực tập để gửi quyết định kỷ luật. |
| Tiền điều kiện | - Sinh viên có hồ sơ thực tập doanh nghiệp đang hoạt động; doanh nghiệp đích chuyển sang phải đã xác minh.<br>- Khi đình chỉ: giảng viên có quyền phụ trách sinh viên và cung cấp lý do kỷ luật. |
| Hậu điều kiện | - **Khi thành công (chuyển đơn vị với 2 nhóm lý do khớp lược đồ)**: Hồ sơ cũ chuyển trạng thái thu hồi, lưu bản ghi `exit_interviews` và tạo hồ sơ thực tập mới.<br>- **Khi thất bại (đình chỉ sinh viên có đăng ký học thuật)**: Giao dịch thất bại hoàn toàn tại bước gọi cầu nối đánh giá nên trạng thái CSDL giữ nguyên. |
| Luồng chính | 1. [Sinh viên] Chọn doanh nghiệp mới, điền nhóm lý do rời đơn vị cũ và gửi POST → Hệ thống: Kiểm tra vai trò sinh viên, khóa giai đoạn bảo vệ và `csrf_token`.<br>2. [Hệ thống] Thực thi giao dịch chuyển đơn vị (`include UC-EXT-02`) → Hệ thống: Lưu khảo sát rời đơn vị, thu hồi hồ sơ cũ và tạo hồ sơ thực tập mới tại đơn vị đích.<br>3. [Giảng viên] Nhập lý do kỷ luật và gửi yêu cầu đình chỉ thực tập sinh → Hệ thống: Kiểm tra vai trò `lecturer` và `csrf_token`, chuyển tiếp tới dịch vụ chuyển tiếp.<br>4. [Hệ thống (hành vi thực tế)] Gọi Use Case đình chỉ với mã tác nhân bị truyền nhầm và gọi bộ tiếp hợp kỷ luật đã ngừng áp dụng → Hệ thống: Trả thất bại cứng ở cầu nối đánh giá và hủy thao tác đình chỉ. |
| Luồng thay thế | A1. **Đình chỉ thực tập sinh chưa có bản ghi đăng ký học thuật**: Nếu sinh viên chỉ có bản ghi `enterprise_internships` thuần túy, ca sử dụng bỏ qua bước áp điểm kỷ luật và thu hồi trạng thái thực tập doanh nghiệp.<br>A2. **Tuyến AJAX chuyển đơn vị cũ ngừng phục vụ**: Yêu cầu vào điểm cuối AJAX kế thừa bị từ chối với mã HTTP 404. |
| Luồng ngoại lệ | E1. **Đứt gãy 100% luồng đình chỉ đối với sinh viên có đăng ký học thuật** *(bằng chứng mã nguồn)*: Dịch vụ chuyển tiếp truyền nhầm `studentId` làm `actorId`; bộ tiếp hợp kỷ luật ép quyền và gọi cầu nối đánh giá vốn luôn trả `Result::failure` (`Đường ghi điểm kỷ luật trực tiếp đã ngừng áp dụng`).<br>E2. **Lỗi xung đột `ENUM` 3 vs 5 tùy chọn lý do và giữ nguyên `topic_id` cũ** *(bằng chứng mã nguồn)*: Giao diện đưa ra 5 lựa chọn lý do trong khi `exit_interviews.reason_type` chỉ nhận 3 giá trị (`3/5` lựa chọn lỗi SQL); bản ghi thực tập mới giữ nguyên `topic_id` của doanh nghiệp cũ.<br>E3. **Nguy cơ chuyển hướng mở và sai footer giao diện** *(bằng chứng mã nguồn)*: Điểm cuối đình chỉ chuyển hướng theo `HTTP_REFERER` chưa kiểm chứng và trang chuyển doanh nghiệp sinh viên nhúng sai footer quản trị. |
| Quy tắc nghiệp vụ | `BR-G05-20`, `BR-G05-21`, `BR-G05-22` |
| Chức năng liên quan | `FN-G05-06`, `FN-G20-02` |
| Bằng chứng triển khai | Mã nguồn: database/schema_canon_v3.sql, src/ajax/request_change_unit.php, src/lecturer/suspend.php, src/modules/Registration/Infrastructure/SqlInternshipTransitionRepository.php, src/services/InternshipTransitionService.php (+1); Bảng CSDL: enterprise_internships, exit_interviews; Kiểm thử: Chưa có kiểm thử tự động chuyên biệt (Kiểm chứng tĩnh) |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-ENT-09: Đánh giá và ký xác nhận kết quả thực tập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-09` |
| Tên nghiệp vụ | Đánh giá và ký xác nhận kết quả thực tập |
| Mục tiêu | Cho phép doanh nghiệp tiếp nhận sinh viên chấm điểm thực tập (theo 3 thành phần hoặc bộ 13 tiêu chí), khóa và gắn mã kiểm chứng toàn vẹn cho phiếu đánh giá, xem/in phiếu hành chính (ghi rõ ranh giới phi PKI và chỉ mang tính tham khảo học vụ) và cho phép khoa kiểm tra lại băm SHA-256 của phiếu. |
| Tác nhân chính | Doanh nghiệp |
| Tác nhân phụ | Sinh viên, Trưởng khoa |
| Sự kiện kích hoạt | Đại diện doanh nghiệp mở danh sách đánh giá hoặc trang chấm điểm chi tiết để nhập điểm sinh viên thực tập, nộp khóa phiếu hoặc mở bản in phiếu đánh giá. |
| Tiền điều kiện | - Tài khoản doanh nghiệp có ngữ cảnh đại diện hợp lệ và hồ sơ thực tập thuộc đúng doanh nghiệp đang quản lý.<br>- Phiếu đánh giá chưa bị khóa; yêu cầu POST phải kèm `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Điểm thành phần (`[0.0, 10.0]`), điểm trung bình, nhận xét và dấu băm kiểm chứng SHA-256 được lưu trong `enterprise_evaluations`; phiếu có thể in hành chính và kiểm tra toàn vẹn trong phân hệ Đánh giá.<br>- **Khi thất bại**: Từ chối ghi đè nếu phiếu đã khóa, điểm ngoài ngưỡng `[0, 10]` hoặc thực tập sinh không thuộc doanh nghiệp. |
| Luồng chính | 1. [Doanh nghiệp] Mở trang danh sách đánh giá hoặc phiếu chấm điểm sinh viên thực tập → Hệ thống: Xác thực ngữ cảnh đại diện doanh nghiệp và nạp danh sách sinh viên đủ điều kiện.<br>2. [Doanh nghiệp] Nhập điểm các thành phần (thái độ, kỹ năng, hiệu quả hoặc 13 tiêu chí), nhận xét và gửi POST kèm `csrf_token` → Hệ thống: Kiểm tra CSRF, quyền sở hữu hồ sơ và dải điểm `[0.0, 10.0]`.<br>3. [Hệ thống] Tính điểm trung bình, sinh băm kiểm chứng SHA-256 và lưu vào `enterprise_evaluations` → Hệ thống: Khóa cập nhật phía doanh nghiệp (nếu nộp khóa phiếu) và giữ nguyên trạng thái điểm học phần chờ Nhà trường quyết định.<br>4. [Doanh nghiệp] Mở trang in phiếu đánh giá hành chính → Hệ thống: Kết xuất mẫu phiếu chuẩn kèm thông tin doanh nghiệp, điểm và dòng xác nhận chưa qua chữ ký số PKI.<br>5. [Giảng viên / Khoa] Kiểm tra đối chiếu phiếu đánh giá doanh nghiệp trong phân hệ Đánh giá → Hệ thống: Tính lại hàm băm SHA-256 từ dữ liệu gốc của phiếu để xác minh tính toàn vẹn trước khi dùng tham khảo. |
| Luồng thay thế | A1. **Đóng đường dẫn tải con dấu ảnh cũ**: Mọi yêu cầu gửi lên tuyến tải ảnh con dấu kế thừa đều bị từ chối ở mã HTTP 404. |
| Luồng ngoại lệ | E1. **Chấm điểm chéo doanh nghiệp hoặc ghi đè phiếu đã khóa** *(bằng chứng mã nguồn)*: Hệ thống từ chối truy cập nếu `enterprise_id` không khớp hoặc phiếu đã chuyển trạng thái khóa.<br>E2. **Phân mảnh hai giao diện chấm điểm và nhãn PKI gây hiểu nhầm** *(bằng chứng mã nguồn)*: Trang chấm chi tiết dùng class CSS Bootstrap không nạp thư viện và JOIN sai sang bảng `topics` giảng viên; trang danh sách đánh giá thiếu ô nhập nhận xét, ghi nhãn dễ hiểu lầm sang PKI và lệch tên khóa JSON thông báo phản hồi. |
| Quy tắc nghiệp vụ | `BR-G05-23`, `BR-G11-04`, `BR-G11-05` |
| Chức năng liên quan | `FN-G05-07`, `FN-G11-02` |
| Bằng chứng triển khai | Mã nguồn: src/ajax/upload_seal.php, src/api/enterprise/evaluate.php, src/api/student/submit_review.php, src/enterprise/evaluate.php, src/enterprise/evaluations.php (+1); Bảng CSDL: enterprise_evaluations, enterprise_internships, enterprise_reviews; Kiểm thử: src/tests/test_b2b_portal.php, src/tests/test_enterprise_authorization_integrity.php, src/tests/test_enterprise_routes_activation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-10: Đánh giá phản hồi chất lượng đơn vị thực tập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-10` |
| Tên nghiệp vụ | Đánh giá phản hồi chất lượng đơn vị thực tập |
| Mục tiêu | Cho phép sinh viên đã hoặc đang thực tập tại doanh nghiệp gửi đánh giá số sao (1–5 sao), chọn nhóm lý do trải nghiệm và nhận xét ẩn danh nhằm tính toán điểm uy tín tổng hợp của doanh nghiệp đối tác hiển thị trên cổng doanh nghiệp. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở màn hình đánh giá doanh nghiệp sau trải nghiệm thực tập để chấm sao, chọn nhóm trải nghiệm và gửi nhận xét ẩn danh, hoặc Doanh nghiệp mở màn hình xem phản hồi tổng hợp. |
| Tiền điều kiện | - Sinh viên đã đăng nhập và có quan hệ thực tập thực tế với doanh nghiệp được đánh giá.<br>- Yêu cầu gửi đánh giá phải có `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Ghi nhận bản ghi ẩn danh trong `enterprise_reviews` (khi lý do khớp `ENUM` lược đồ) và cập nhật lại điểm uy tín trung bình của doanh nghiệp.<br>- **Khi thất bại**: Giao dịch lỗi SQL nếu lý do từ giao diện rơi vào nhóm chưa khớp lược đồ. |
| Luồng chính | 1. [Sinh viên] Mở trang đánh giá chất lượng doanh nghiệp tiếp nhận thực tập → Hệ thống: Hiển thị biểu mẫu chấm sao (1–5), danh sách nhóm trải nghiệm và ô nhận xét ẩn danh.<br>2. [Sinh viên] Chọn số sao, nhóm nhận xét, nhập nội dung phản hồi và gửi POST → Hệ thống: Kiểm tra vai trò sinh viên, `csrf_token` và quan hệ thực tập với doanh nghiệp.<br>3. [Hệ thống] Gọi dịch vụ quản lý uy tín lưu bản ghi ẩn danh vào `enterprise_reviews` và tính lại điểm trung bình uy tín trong `enterprises` → Hệ thống: Trả kết quả lưu thành công.<br>4. [Doanh nghiệp] Mở trang xem điểm uy tín và phản hồi ẩn danh trên cổng doanh nghiệp → Hệ thống: Truy vấn danh sách đánh giá đã ẩn danh sinh viên và hiển thị biểu đồ tổng hợp. |
| Luồng thay thế | A1. **Cập nhật lại điểm uy tín khi có nhiều phản hồi**: Mỗi phản hồi mới hoặc cập nhật từ các sinh viên thực tập tự động kích hoạt tính lại trung bình điểm uy tín cho doanh nghiệp đó. |
| Luồng ngoại lệ | E1. **Sai lệch `ENUM` 4 giá trị CSDL vs 6 lựa chọn giao diện (5/6 lựa chọn lỗi)** *(bằng chứng mã nguồn)*: Giao diện sinh viên gửi 6 mã lý do nhưng cột `enterprise_reviews.reason_type` chỉ cho phép 4 giá trị (`NOT_MATCH_MAJOR`, `TOXIC_ENVIRONMENT`, `PERSONAL`, `GOOD_EXPERIENCE`) và điểm cuối API thiếu kiểm tra whitelist, khiến 5/6 lựa chọn gây lỗi SQL.<br>E2. **Nguy cơ Stored XSS và số liệu thống kê giả lập tại màn hình xem phản hồi doanh nghiệp** *(bằng chứng mã nguồn)*: Màn hình doanh nghiệp xuất thô trường `reason_type` không thoát ký tự HTML và gán cứng hai chỉ số giả lập `85%`, `92%` trên biểu đồ trực quan. |
| Quy tắc nghiệp vụ | `BR-G05-24`, `BR-G05-25` |
| Chức năng liên quan | `FN-G05-07` |
| Bằng chứng triển khai | Mã nguồn: src/ajax/upload_seal.php, src/api/enterprise/evaluate.php, src/api/student/submit_review.php, src/enterprise/evaluate.php, src/enterprise/evaluations.php; Bảng CSDL: enterprise_evaluations, enterprise_reviews; Kiểm thử: src/tests/test_enterprise_authorization_integrity.php, src/tests/test_enterprise_routes_activation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-ENT-11: Gợi ý ứng viên thực tập phù hợp (AI Talent Hunter)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-ENT-11` |
| Tên nghiệp vụ | Gợi ý ứng viên thực tập phù hợp (AI Talent Hunter) |
| Mục tiêu | Hỗ trợ doanh nghiệp tìm kiếm và xếp hạng ứng viên sinh viên phù hợp với vị trí thực tập dựa trên độ tương đồng Cosine từ vector kỹ năng tự khai báo — chỉ đối với các sinh viên đã chủ động bật tùy chọn đồng thuận tuyển dụng (Opt-in) và tuyệt đối loại bỏ điểm GPA. |
| Tác nhân chính | Doanh nghiệp |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Đại diện doanh nghiệp mở tính năng AI Talent Hunter trên cổng doanh nghiệp, chọn một vị trí thực tập của công ty để xem danh sách ứng viên gợi ý hoặc gửi lời mời ứng tuyển. |
| Tiền điều kiện | - Tài khoản doanh nghiệp có tư cách đại diện hợp lệ và chọn vị trí thực tập thuộc quyền sở hữu.<br>- Chỉ sinh viên đã bật cấu hình đồng thuận Opt-in B2B và có vector kỹ năng mới thuộc phạm vi xét gợi ý; vị trí thực tập cần có vector kỹ năng số thực. |
| Hậu điều kiện | - **Khi thành công**: Trả về danh sách xếp hạng tham khảo (loại bỏ GPA) hoặc trạng thái rỗng an toàn nếu vị trí chưa có vector; gửi lời mời tạo bản ghi thông báo.<br>- **Khi thất bại / Hạn chế**: Khi gửi lời mời qua mã nguồn hiện hành, bản ghi thông báo bị đảo ngược tham số tiêu đề/loại và chứa liên kết lỗi. |
| Luồng chính | 1. [Doanh nghiệp] Mở trang AI Talent Hunter và chọn một vị trí thực tập của doanh nghiệp → Hệ thống: Xác thực ngữ cảnh đại diện và nạp các vị trí thuộc công ty.<br>2. [Hệ thống] Gọi dịch vụ đối sánh ứng viên cho `topic_id` và `enterprise_id` → Hệ thống: Kiểm tra vector kỹ năng của vị trí, lọc sinh viên bật Opt-in B2B, tính tương đồng Cosine và loại bỏ trường GPA.<br>3. [Hệ thống] Kết xuất danh sách ứng viên gợi ý hoặc trạng thái trống an toàn → Hệ thống: Hiển thị các thẻ ứng viên kèm điểm tương hợp tham khảo.<br>4. [Doanh nghiệp] Chọn một sinh viên gợi ý, nhập lời nhắn mời ứng tuyển và gửi POST → Hệ thống: Kiểm tra vị trí thuộc doanh nghiệp và lưu thông báo mời thực tập gửi tới sinh viên. |
| Luồng thay thế | A1. **Vị trí thực tập chưa có vector kỹ năng**: Dịch vụ đối sánh phát hiện vị trí chưa có mảng vector số thực hợp lệ và trả về danh sách rỗng an toàn (đã có bằng chứng kiểm thử tách biệt). |
| Luồng ngoại lệ | E1. **Đứt gãy luồng sinh vector kỹ năng cho vị trí thực tập mới** *(bằng chứng mã nguồn)*: Điểm cuối tạo đề tài B2B đang chạy không sinh vector kỹ năng nên phần lớn tin tuyển mới chưa đối sánh được ứng viên.<br>E2. **Thiếu kiểm tra lại Opt-in khi gửi lời mời và đảo tham số thông báo** *(bằng chứng mã nguồn)*: Trình xử lý gửi lời mời chưa xác minh lại cờ Opt-in của sinh viên nhận, truyền ngược hai tham số tiêu đề/loại của dịch vụ thông báo và gắn đường dẫn đích không tồn tại.<br>E3. **Thông số giả lập và lỗ hổng XSS trên giao diện** *(bằng chứng mã nguồn)*: Giao diện hiển thị nhãn marketing bịa cứng (`Cosine Similarity v4.0`, `500+ Students`), nội suy thô biến kỹ năng và họ tên gây XSS DOM/Stored và gửi tên sinh viên sang dịch vụ avatar bên ngoài. |
| Quy tắc nghiệp vụ | `BR-G05-26`, `BR-G05-27`, `BR-G05-28` |
| Chức năng liên quan | `FN-G05-08` |
| Bằng chứng triển khai | Mã nguồn: src/admin/verify_enterprises.php, src/api/enterprise/topics.php, src/enterprise/api_process_checkin.php, src/enterprise/evaluations.php, src/enterprise/scan_qr.php; Bảng CSDL: enterprise_topics; Kiểm thử: src/tests/test_candidate_discovery_optin.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |
