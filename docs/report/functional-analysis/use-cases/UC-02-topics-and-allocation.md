# Đặc Tả Use Case Chuẩn Hóa — Cụm 02: Quản lý Đề tài, Đăng ký và Phân bổ (D03–D04)

Tài liệu đặc tả chi tiết **12 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-TOP-01` | Tra cứu, lọc và xem chi tiết danh mục đề tài | Sinh viên | Độc lập | `FN-G03-03` | Đã triển khai nhưng còn hạn chế |
| 2 | `UC-TOP-02` | Đề xuất, quản lý đề tài và mở đợt đề tài | Giảng viên, Quản trị viên | Độc lập | `FN-G03-01` | Đã triển khai nhưng còn hạn chế |
| 3 | `UC-TOP-03` | Sinh viên đề xuất đề tài cá nhân mới | Sinh viên | Độc lập | `FN-G03-02` | Đã triển khai nhưng còn hạn chế |
| 4 | `UC-TOP-04` | Thẩm định và phê duyệt hoặc từ chối đề tài | Trưởng khoa | Độc lập | `FN-G03-04` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-TOP-05` | Kiểm tra trùng lặp và phân tích chất lượng đề tài | Trưởng khoa, Quản trị viên | `<<extend>>` `UC-TOP-04` (EP: Rà soát trùng lặp trước khi phê duyệt) | `FN-G03-05` | Đã triển khai nhưng còn hạn chế |
| 6 | `UC-TOP-06` | Yêu cầu và phê duyệt chỉnh sửa nội dung đề tài | Sinh viên, Giảng viên | Độc lập | `FN-G03-06` | Đã triển khai nhưng còn hạn chế |
| 7 | `UC-TOP-07` | Yêu cầu và phê duyệt chuyển đổi đề tài hoặc GVHD | Sinh viên, Giảng viên, Trưởng khoa | Độc lập | `FN-G03-06` | Đã triển khai nhưng còn hạn chế |
| 8 | `UC-REG-01` | Đăng ký nguyện vọng đề tài và theo dõi hồ sơ | Sinh viên | Độc lập | `FN-G04-01` | Đã triển khai nhưng còn hạn chế |
| 9 | `UC-REG-02` | Xét duyệt hoặc từ chối đăng ký trực tiếp | Giảng viên | Độc lập | `FN-G04-02` | Đã triển khai và có bằng chứng hoạt động |
| 10 | `UC-REG-03` | Yêu cầu và phê duyệt hủy đăng ký đề tài | Sinh viên, Quản trị viên | Độc lập | `FN-G04-05` | Đã triển khai nhưng còn hạn chế |
| 11 | `UC-REG-04` | Phân bổ đề tài tự động bằng thuật toán Gale–Shapley | Quản trị viên, Bộ lập lịch hệ thống (Cron) | Độc lập | `FN-G04-04` | Đã triển khai nhưng còn hạn chế |
| 12 | `UC-REG-05` | Giám sát đăng ký và điều chuyển người hướng dẫn | Trưởng khoa, Quản trị viên | Độc lập | `FN-G04-03` | Đã triển khai nhưng còn hạn chế |

### UC-TOP-01: Tra cứu, lọc và xem chi tiết danh mục đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-01` |
| Tên nghiệp vụ | Tra cứu, lọc và xem chi tiết danh mục đề tài |
| Mục tiêu | Cung cấp cổng tra cứu đề tài trung tâm cho sinh viên với ba nguồn dữ liệu: đề tài nội bộ giảng viên, vị trí thực tập doanh nghiệp B2B và gợi ý từ AI (có thể mở rộng tìm kiếm ngữ nghĩa AI qua `UC-AI-01`), kết hợp tự động lọc loại hình theo điều kiện học vụ hoặc đơn ngoại lệ đã duyệt. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở trang danh mục đề tài trên cổng sinh viên, nhập từ khóa tìm kiếm, chuyển tab nguồn đề tài hoặc mở biểu mẫu xin ngoại lệ. |
| Tiền điều kiện | - Sinh viên đã đăng nhập hợp lệ vào cổng sinh viên.<br>- Để xem và lọc đề tài Khóa luận tốt nghiệp (`thesis`), sinh viên phải đạt điều kiện học vụ hoặc có đơn ngoại lệ trạng thái `approved`. |
| Hậu điều kiện | - **Khi thành công**: Sinh viên xem được danh sách đề tài hợp lệ kèm thông số chỗ trống và chuyển tiếp sang đăng ký đề tài, ứng tuyển B2B hoặc nộp đơn ngoại lệ.<br>- **Khi thất bại**: Hiển thị danh sách trống khi không có đề tài khớp từ khóa; nếu tải tệp minh chứng lỗi thì không tạo đơn ngoại lệ. |
| Luồng chính | 1. [Sinh viên] Mở trang danh mục đề tài trên cổng sinh viên → Hệ thống: Xác định điều kiện khóa luận (cộng kiểm tra đơn ngoại lệ đã duyệt) và mặc định hiển thị tab `internal`.<br>2. [Sinh viên] Nhập từ khóa, chọn bộ lọc hoặc chuyển tab `b2b` / `ai` → Hệ thống: Gọi Use Case tìm kiếm đề tài nội bộ, truy vấn đề tài B2B hoặc dịch vụ gợi ý lai AI.<br>3. [Sinh viên] Chọn xem thông tin chi tiết một đề tài và số chỗ trống còn lại → Hệ thống: Hiển thị mô tả, giảng viên/doanh nghiệp phụ trách và nút đăng ký hoặc ứng tuyển.<br>4. [Sinh viên (tùy chọn)] Gửi biểu mẫu xin ngoại lệ khi chưa đủ điều kiện Khóa luận → Hệ thống: Tải minh chứng lên Google Drive và lưu đơn ngoại lệ ở hàng chờ Trưởng khoa. |
| Luồng thay thế | A1. **Ghi đè điều kiện bằng ngoại lệ đã duyệt**: Khi tồn tại đơn ngoại lệ trạng thái `approved`, sinh viên giữ được quyền lọc và xem đề tài Khóa luận dù GPA/tín chỉ ban đầu chưa đạt. |
| Luồng ngoại lệ | E1. **Gán cứng số chỗ đề tài B2B** *(bằng chứng mã nguồn)*: Truy vấn danh sách đề tài doanh nghiệp gán cứng `10 as max_slots` trực tiếp trong câu SQL thay vì đọc cấu hình định mức thực tế từng tin tuyển dụng.<br>E2. **Khôi phục liên kết CSRF đăng ký và duyệt ngoại lệ; còn hạn chế gán đợt** *(đã khắc phục P0)*: Lỗi chặn trước đây gồm Trưởng khoa duyệt ngoại lệ (`FN-G02-04`) và thiếu CSRF ở điểm đăng ký (`FN-G04-01`) đã được khắc phục ở đợt P0; điểm nối đăng ký đích chỉ còn hạn chế chưa gán tường minh `round_id` cho bản ghi mới. |
| Quy tắc nghiệp vụ | `BR-G03-07`, `BR-G03-08`, `BR-G03-09` |
| Chức năng liên quan | `FN-G03-03` |
| Bằng chứng triển khai | Mã nguồn: src/services/StudentTopicIntelligence.php, src/student/topics.php; Bảng CSDL: enterprise_topics, exception_requests, registrations; Kiểm thử: src/tests/test_ai02_authorized_retrieval.php, src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-02: Đề xuất, quản lý đề tài và mở đợt đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-02` |
| Tên nghiệp vụ | Đề xuất, quản lý đề tài và mở đợt đề tài |
| Mục tiêu | Cho phép Giảng viên và Quản trị viên khởi tạo, chỉnh sửa, đóng/mở nhận đăng ký và xóa mềm đề tài Khóa luận/Thực tập kèm số chỗ tối đa (`max_slots`) và sinh vector ngữ nghĩa phục vụ gợi ý, bảo toàn lịch sử bằng xóa mềm. |
| Tác nhân chính | Giảng viên, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên hoặc Quản trị viên mở giao diện quản lý đề tài để tạo đề tài mới, chỉnh sửa thông tin, chuyển trạng thái đóng/mở hoặc xóa mềm đề tài. |
| Tiền điều kiện | - Người thao tác đã đăng nhập với vai trò `lecturer` hoặc nhóm vai trò quản trị.<br>- Khi sửa hoặc xóa đề tài: người thao tác phải là chủ sở hữu đề tài (hoặc có quyền quản trị). |
| Hậu điều kiện | - **Khi thành công**: Đề tài ở trạng thái `open` và `approved` hiển thị trong danh mục tra cứu sinh viên; đề tài xóa mềm ẩn khỏi các truy vấn hoạt động.<br>- **Khi thất bại**: Dữ liệu đề tài giữ nguyên; trả thông báo lỗi CSRF, thiếu trường bắt buộc hoặc không đủ quyền sở hữu. |
| Luồng chính | 1. [Giảng viên / Quản trị viên] Truy cập màn hình quản lý hoặc thêm đề tài → Hệ thống: Hiển thị danh sách đề tài hiện có và biểu mẫu nhập liệu.<br>2. [Giảng viên / Quản trị viên] Nhập tiêu đề, mô tả, loại hình, số chỗ tối đa và gửi POST → Hệ thống: Xác thực CSRF và gọi cầu nối Đề tài (với tùy chọn bỏ qua kiểm tra trùng).<br>3. [Hệ thống] Lưu bản ghi đề tài; với giảng viên thì khử PII và tạo vector mô tả → Hệ thống: Hoàn tất lưu đề tài và cập nhật chỉ mục ngữ nghĩa (nếu AI khả dụng).<br>4. [Giảng viên / Quản trị viên] Thực hiện chỉnh sửa, đóng/mở hoặc xóa mềm đề tài → Hệ thống: Kiểm tra quyền sở hữu và CSRF; cập nhật dữ liệu hoặc đánh dấu xóa mềm đồng bộ hai cột. |
| Luồng thay thế | A1. **Kiểm định trùng lặp tiêu đề ở tầng Ứng dụng**: Khi Use Case hoặc dịch vụ kiểm định tên đề tài được gọi với cờ kiểm tra bật lên, hệ thống đối chiếu trùng lặp chính xác/gần đúng và tự gắn màu bìa quy chuẩn.<br>A2. **Tạo đề tài khi AI ngoại tuyến**: Nếu dịch vụ vector không khả dụng hoặc bị chính sách AI từ chối, đề tài vẫn lưu thành công vào CSDL mà không làm gián đoạn nghiệp vụ lõi. |
| Luồng ngoại lệ | E1. **Tắt kiểm tra trùng lặp từ điểm vào giao diện** *(bằng chứng mã nguồn)*: Các điểm vào giao diện tạo đề tài hiện truyền cờ tắt kiểm tra trùng lặp nên vẫn cho phép tạo đề tài trùng tên.<br>E2. **Vi phạm quyền sở hữu và bỏ ngỏ phân đợt đề tài** *(bằng chứng mã nguồn)*: Thao tác sửa/xóa đề tài của giảng viên khác bị chặn; bảng liên kết phân đợt mở đề tài chưa có luồng ghi từ giao diện. |
| Quy tắc nghiệp vụ | `BR-G03-01`, `BR-G03-02`, `BR-G03-03` |
| Chức năng liên quan | `FN-G03-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/topics.php, src/lecturer/add_topic.php, src/lecturer/topics.php, src/services/DataRedactionService.php, src/services/TopicValidationService.php; Bảng CSDL: enterprise_topics; Kiểm thử: src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-03: Sinh viên đề xuất đề tài cá nhân mới

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-03` |
| Tên nghiệp vụ | Sinh viên đề xuất đề tài cá nhân mới |
| Mục tiêu | Cho phép sinh viên chủ động đề xuất một đề tài mới do mình xây dựng, chỉ định giảng viên dự kiến hướng dẫn và gửi vào hàng chờ phê duyệt của Khoa/Quản trị, đồng thời khóa nhận đăng ký ngoài cho tới khi đề xuất được thẩm định. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Giảng viên |
| Sự kiện kích hoạt | Sinh viên truy cập trang đề xuất đề tài trên cổng sinh viên, chọn giảng viên hướng dẫn mong muốn, nhập mô tả đề tài và gửi biểu mẫu đề xuất. |
| Tiền điều kiện | - Sinh viên đã đăng nhập hợp lệ và chưa có hồ sơ đăng ký đang ở trạng thái `pending` hoặc `approved`.<br>- Giảng viên được chọn tồn tại ở trạng thái đang hoạt động. |
| Hậu điều kiện | - **Khi thành công**: Đề tài đề xuất xuất hiện tại màn hình duyệt đề tài (`FN-G03-04`) và hồ sơ đăng ký trạng thái `pending` hiển thị tại trang theo dõi của sinh viên (`FN-G04-01`).<br>- **Khi thất bại**: Giao dịch hoàn tác toàn phần; không ghi đề tài hay bản ghi đăng ký mới. |
| Luồng chính | 1. [Sinh viên] Mở trang đề xuất đề tài → Hệ thống: Nạp danh sách giảng viên đang hoạt động và kiểm tra điều kiện Khóa luận (`include UC-ACA-03`).<br>2. [Sinh viên] Điền tên đề tài, mô tả, giảng viên, loại hình và gửi POST → Hệ thống: Kiểm tra CSRF, điều kiện chưa có đăng ký hoạt động và điều kiện loại hình.<br>3. [Hệ thống] Tự hạ loại về `internship` nếu chưa đạt điều kiện Khóa luận → Hệ thống: Mở giao dịch tạo đề tài mới (`source = 'student'`, `status = 'closed'`, `approval_status = 'pending'`).<br>4. [Hệ thống] Chèn bản ghi đăng ký trạng thái `pending` gắn sinh viên với đề tài vừa tạo → Hệ thống: Hoàn tất giao dịch và thông báo đề xuất đang chờ thẩm định. |
| Luồng thay thế | A1. **Tự động điều chỉnh từ Khóa luận sang Thực tập**: Nếu sinh viên chưa đủ điều kiện Khóa luận nhưng gửi đề xuất loại `thesis`, hệ thống tự chuyển sang loại `internship` thay vì hủy toàn bộ đề xuất. |
| Luồng ngoại lệ | E1. **Đã có đăng ký hoặc đề xuất đang hoạt động** *(bằng chứng mã nguồn)*: Chặn đề xuất mới ngay ở tầng Ứng dụng để ngăn tồn tại nhiều hồ sơ song song.<br>E2. **Lỗi dữ liệu đầu vào hoặc thiếu giảng viên** *(bằng chứng mã nguồn)*: Hoàn tác giao dịch nếu thông tin đề tài hoặc mã giảng viên không hợp lệ.<br>E3. **Thiếu kiểm tra định mức giảng viên và bỏ trống `round_id`** *(hạn chế thực tế)*: Hệ thống cho phép đề xuất giảng viên đã đủ chỉ tiêu hướng dẫn và để trống `round_id` trên đăng ký sinh tự động. |
| Quy tắc nghiệp vụ | `BR-G03-04`, `BR-G03-05`, `BR-G03-06` |
| Chức năng liên quan | `FN-G03-02` |
| Bằng chứng triển khai | Mã nguồn: src/student/propose_topic.php; Bảng CSDL: registrations; Kiểm thử: src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-04: Thẩm định và phê duyệt hoặc từ chối đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-04` |
| Tên nghiệp vụ | Thẩm định và phê duyệt hoặc từ chối đề tài |
| Mục tiêu | Cho phép Trưởng khoa, Quản trị viên và Giáo vụ khoa thẩm định các đề tài chờ duyệt (chủ yếu do sinh viên đề xuất), thực hiện phê duyệt hoặc từ chối đơn lẻ kèm lý do và kích hoạt duyệt hàng loạt trên cổng Trưởng khoa kèm phát thông báo tới sinh viên. |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Giáo vụ khoa, Quản trị viên |
| Sự kiện kích hoạt | Trưởng khoa hoặc Quản trị viên mở màn hình duyệt đề tài để phê duyệt/từ chối từng đề tài hoặc bấm nút phê duyệt hàng loạt trên bảng điều hành Trưởng khoa. |
| Tiền điều kiện | - Người thao tác có vai trò quản trị/thư ký hoặc Trưởng khoa (API duyệt hàng loạt yêu cầu vai trò `dean`).<br>- Đề tài mục tiêu đang ở trạng thái chờ phê duyệt (`approval_status = 'pending'`). |
| Hậu điều kiện | - **Khi thành công**: Đề tài được duyệt mở bước xác nhận hướng dẫn (hoặc từ chối kết thúc đề xuất) và phát thông báo tới sinh viên (`include UC-OPS-02`).<br>- **Khi thất bại**: Giao dịch đơn lẻ hoàn tác; ở API duyệt hàng loạt, các mục lỗi được đưa vào danh sách lỗi trả về. |
| Luồng chính | 1. [Trưởng khoa / Quản trị viên] Mở màn hình duyệt đề tài hoặc kích hoạt nút duyệt hàng loạt → Hệ thống: Tải danh sách đề tài trạng thái `pending` kèm nút tham khảo phân tích AI.<br>2. [Trưởng khoa / Quản trị viên] Gửi yêu cầu phê duyệt/từ chối đơn lẻ hoặc gọi API duyệt hàng loạt → Hệ thống: Xác thực vai trò và mã `csrf_token`.<br>3. [Hệ thống] Cập nhật trạng thái đề tài (`approved`/`rejected`), sinh vector (khi duyệt) và ghi thông báo tới sinh viên → Hệ thống: Lưu thay đổi trong giao dịch.<br>4. [Hệ thống] Trả kết quả phản hồi (chuyển hướng flash hoặc JSON tổng kết lô) → Hệ thống: Cập nhật giao diện danh sách đề tài chờ duyệt. |
| Luồng thay thế | A1. **Tham khảo phân tích chất lượng AI trước khi duyệt**: Cán bộ thẩm định có thể kích hoạt `UC-TOP-08` để xem phân tích cấu trúc/độ trùng lặp tham khảo từ AI trước khi ra quyết định. |
| Luồng ngoại lệ | E1. **Từ chối không nhập lý do** *(bằng chứng mã nguồn)*: Use Case từ chối đề tài từ chối xử lý nếu thiếu lý do phản hồi cho sinh viên.<br>E2. **Không giới hạn kích thước lô và sai lệch cờ `success`** *(bằng chứng mã nguồn)*: API duyệt hàng loạt duyệt toàn bộ danh sách chờ không chia lô (batch limit) và luôn trả `success: true` dù có mục con thất bại.<br>E3. **Trạng thái đăng ký vẫn giữ `pending` sau duyệt đề tài đề xuất** *(bằng chứng mã nguồn)*: Duyệt đề tài đề xuất chỉ chuyển `approval_status = 'approved'` để giảng viên xem xét tiếp nhận đăng ký, không tự động duyệt đăng ký. |
| Quy tắc nghiệp vụ | `BR-G03-10`, `BR-G03-11`, `BR-G03-12` |
| Chức năng liên quan | `FN-G03-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/approve_topics.php, src/api/dean/batch_approve.php; Bảng CSDL: notifications, registrations; Kiểm thử: src/tests/test_p1_security.php, src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-05: Kiểm tra trùng lặp và phân tích chất lượng đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-05` |
| Tên nghiệp vụ | Kiểm tra trùng lặp và phân tích chất lượng đề tài |
| Mục tiêu | Hỗ trợ Trưởng khoa và Quản trị viên đánh giá cấu trúc mục tiêu, phạm vi công nghệ và mức độ trùng lặp đề tài qua hai luồng: API phân tích AI có khử PII và màn hình kiểm định đề tài thực tập doanh nghiệp, chỉ mang tính tham khảo cho quyết định duyệt. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Dịch vụ AI & Vector |
| Sự kiện kích hoạt | Cán bộ quản lý bấm nút phân tích AI trên màn hình đề tài hoặc mở giao diện kiểm định đề tài thực tập do doanh nghiệp đăng tải. |
| Tiền điều kiện | - Người thao tác có vai trò quản trị hoặc trưởng khoa.<br>- Với phân tích AI: chính sách AI cho phép tác vụ, nội dung `<= 12.000` ký tự và chưa vượt ngưỡng 10 yêu cầu/phút. |
| Hậu điều kiện | - **Khi thành công**: Trả về đánh giá tham khảo để hỗ trợ duyệt đề tài; đề tài B2B được duyệt chuyển sang hiển thị cho sinh viên ở `UC-TOP-01`.<br>- **Khi thất bại**: Yêu cầu vượt ngưỡng bị chặn trả mã lỗi; trạng thái đề tài B2B giữ nguyên nếu API kiểm định lỗi. |
| Luồng chính | 1. [Trưởng khoa / Quản trị viên] Yêu cầu phân tích AI đề tài hoặc mở màn hình kiểm định đề tài B2B → Hệ thống: Hiển thị danh sách đề tài B2B chờ duyệt (kèm số heuristic giả lập trên giao diện).<br>2. [Quản trị viên] Gửi POST phân tích AI kèm tiêu đề và mô tả đề tài → Hệ thống: Kiểm tra CSRF, giới hạn 10 lượt/phút, ngưỡng 12.000 ký tự, chính sách AI và khử PII (`include UC-AI-01`).<br>3. [Hệ thống / AI] Gọi dịch vụ AI đánh giá cấu trúc hoặc thực thi phê duyệt kiểm định B2B → Hệ thống: Trả đánh giá tham khảo hoặc cập nhật trạng thái kiểm định vào CSDL.<br>4. [Hệ thống] Phát thông báo kết quả kiểm định B2B → Hệ thống: Trả phản hồi JSON cho giao diện quản trị. |
| Luồng thay thế | A1. **Chế độ AI ngoại tuyến hoặc bị tắt chính sách**: Khi dịch vụ AI bên ngoài tắt, API trả thông báo từ chối an toàn hoặc phản hồi thay thế gắn nhãn rõ ràng, không tự tạo kết luận học thuật giả. |
| Luồng ngoại lệ | E1. **Vượt ngưỡng tần suất hoặc độ dài văn bản** *(bằng chứng mã nguồn)*: Chặn yêu cầu quá 10 lượt/phút hoặc vượt 12.000 ký tự nhằm kiểm soát chi phí AI.<br>E2. **Điểm tương hợp giả lập `92%` trên trang kiểm định B2B** *(bằng chứng mã nguồn)*: Ngăn kéo phân tích đề tài doanh nghiệp hiển thị giá trị `92%` viết cứng thay vì kết quả đo vector thực.<br>E3. **Truyền nhầm `enterprise_id` vào tham số `user_id` khi thông báo** *(bằng chứng mã nguồn)*: API kiểm định B2B truyền mã doanh nghiệp thay cho mã tài khoản đại diện khi gọi dịch vụ thông báo. |
| Quy tắc nghiệp vụ | `BR-G03-13`, `BR-G03-14`, `BR-G03-15` |
| Chức năng liên quan | `FN-G03-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/audit_topics.php, src/api/admin/analyze_topic.php, src/api/admin/audit_topic.php, src/services/DataRedactionService.php; Bảng CSDL: enterprise_topics, enterprises, notifications; Kiểm thử: src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-06: Yêu cầu và phê duyệt chỉnh sửa nội dung đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-06` |
| Tên nghiệp vụ | Yêu cầu và phê duyệt chỉnh sửa nội dung đề tài |
| Mục tiêu | Cho phép sinh viên đang thực hiện đề tài gửi yêu cầu điều chỉnh tiêu đề/nội dung đề tài mà giữ nguyên giảng viên hướng dẫn; khi giảng viên phê duyệt, hệ thống nhân nhánh một đề tài độc lập (`max_slots = 1`) để bảo toàn đề tài gốc cho các sinh viên khác. |
| Tác nhân chính | Sinh viên, Giảng viên |
| Tác nhân phụ | Trưởng khoa |
| Sự kiện kích hoạt | Sinh viên mở trang xin đổi tên đề tài từ hồ sơ đăng ký của mình và gửi yêu cầu, hoặc giảng viên mở danh sách yêu cầu đổi tên để phê duyệt/từ chối. |
| Tiền điều kiện | - Sinh viên có hồ sơ đăng ký trạng thái `approved` và chưa hoàn thành.<br>- Chưa tồn tại yêu cầu chỉnh sửa đề tài nào khác đang ở trạng thái `pending` trên cùng mã đăng ký. |
| Hậu điều kiện | - **Khi thành công**: Nếu duyệt, hệ thống tạo đề tài nhánh mới (`max_slots = 1`, `status = 'closed'`) và trỏ `registrations.topic_id` sang đề tài nhánh; đề tài gốc giữ nguyên cho sinh viên khác.<br>- **Khi thất bại**: Yêu cầu bị từ chối hoặc chuyển `rejected`, đăng ký vẫn gắn với đề tài cũ. |
| Luồng chính | 1. [Sinh viên] Mở trang yêu cầu đổi tên đề tài từ hồ sơ cá nhân, nhập tên đề tài mới cùng lý do và gửi POST → Hệ thống: Kiểm tra CSRF, xác nhận đăng ký `approved` và chưa có đơn `pending`.<br>2. [Hệ thống] Lưu bản ghi vào bảng `topic_change_requests` với trạng thái `pending` → Hệ thống: Hiển thị yêu cầu trong danh sách chờ duyệt của giảng viên hướng dẫn.<br>3. [Giảng viên hướng dẫn] Mở màn hình duyệt yêu cầu đổi đề tài và chọn Phê duyệt hoặc Từ chối → Hệ thống: Kiểm tra bắt buộc `CsrfManager::validateToken()` và quyền giảng viên sở hữu.<br>4. [Hệ thống] Mở giao dịch nhân nhánh đề tài mới (`max_slots = 1`, `status = 'closed'`), cập nhật `registrations.topic_id` (nếu duyệt) và đóng đơn → Hệ thống: Hoàn tất và thông báo kết quả cập nhật. |
| Luồng thay thế | A1. **Từ chối yêu cầu điều chỉnh**: Giảng viên chọn Từ chối; hệ thống cập nhật trạng thái đơn sang `rejected` và giữ nguyên tên đề tài hiện tại trên hồ sơ sinh viên. |
| Luồng ngoại lệ | E1. **Từ chối POST thiếu hoặc sai CSRF trên trang duyệt của giảng viên** *(đã khắc phục P0)*: Màn hình duyệt yêu cầu của giảng viên kiểm tra bắt buộc `CsrfManager::validateToken()` và trả HTTP 403 ngay nếu thiếu/sai token.<br>E2. **Đang tồn tại đơn chờ duyệt hoặc thiếu giới hạn thời gian** *(bằng chứng mã nguồn)*: Chặn gửi đơn mới khi đang có đơn `pending`; về mặt quy chế, luồng đổi tên hiện chưa áp ngưỡng thời hạn số ngày sau khi đăng ký. |
| Quy tắc nghiệp vụ | `BR-G03-16`, `BR-G03-18` |
| Chức năng liên quan | `FN-G03-06` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/topic_requests.php, src/lecturer/topic_transfer_requests.php, src/student/change_topic.php, src/student/transfer_topic.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TOP-07: Yêu cầu và phê duyệt chuyển đổi đề tài hoặc GVHD

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TOP-07` |
| Tên nghiệp vụ | Yêu cầu và phê duyệt chuyển đổi đề tài hoặc GVHD |
| Mục tiêu | Cho phép sinh viên đã được duyệt đăng ký gửi yêu cầu chuyển sang đề tài khác hoặc giảng viên hướng dẫn khác theo quy trình bắt tay 2 pha tuần tự giữa giảng viên cũ (duyệt rời) và giảng viên mới (duyệt tiếp nhận). |
| Tác nhân chính | Sinh viên, Giảng viên, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở trang xin chuyển đề tài/giảng viên hướng dẫn và gửi biểu mẫu, hoặc giảng viên cũ/mới truy cập màn hình duyệt chuyển để xử lý từng pha. |
| Tiền điều kiện | - Sinh viên có hồ sơ đăng ký trạng thái `approved` và không có yêu cầu chuyển nào đang `pending`.<br>- Đề tài đích khác đề tài hiện tại, đang ở trạng thái `open` và `approval_status = 'approved'`. |
| Hậu điều kiện | - **Khi thành công**: Sau khi cả giảng viên cũ và mới cùng duyệt, `final_status` chuyển `approved` và đăng ký cập nhật sang `topic_id`/`lecturer_id` mới.<br>- **Khi thất bại**: Bất kỳ pha nào từ chối đều đưa yêu cầu về `rejected`, giữ nguyên đề tài và giảng viên hiện tại. |
| Luồng chính | 1. [Sinh viên] Chọn đề tài đích, nhập lý do xin chuyển và gửi POST → Hệ thống: Kiểm tra CSRF, trạng thái đăng ký `approved`, điều kiện `<= 28 ngày` từ `start_date` (bỏ qua nếu `NULL`) và chống trùng đơn.<br>2. [Hệ thống] Lưu bản ghi vào `topic_transfer_requests` với bộ trạng thái ban đầu `pending` → Hệ thống: Gửi yêu cầu tới hàng chờ pha 1 của giảng viên cũ.<br>3. [Giảng viên cũ] Mở danh sách yêu cầu chuyển đi và bấm Phê duyệt rời hoặc Từ chối → Hệ thống: Kiểm tra CSRF bắt buộc; cập nhật `old_lecturer_status` (và mở pha 2 nếu duyệt).<br>4. [Giảng viên mới] Mở danh sách chuyển đến (pha 2) và xác nhận Tiếp nhận hoặc Từ chối → Hệ thống: Kiểm tra CSRF bắt buộc; chuyển `final_status = 'approved'` và cập nhật `topic_id`/`lecturer_id` trên đăng ký. |
| Luồng thay thế | A1. **Chuyển giữa hai đề tài của cùng một giảng viên**: Nếu giảng viên cũ và giảng viên mới trùng nhau, sau khi hoàn tất pha 1 giảng viên đó tiếp tục xử lý pha 2 để xác nhận tiếp nhận vào đề tài mới. |
| Luồng ngoại lệ | E1. **Từ chối POST thiếu hoặc sai CSRF ở hai pha duyệt** *(đã khắc phục P0)*: Màn hình xử lý pha rời (`leave`) và pha nhận (`join`) đều bắt buộc kiểm tra `CsrfManager::validateToken()` và chặn ở HTTP 403 nếu không hợp lệ.<br>E2. **Xung đột mốc 21 vs 28 ngày và lỗ hổng `start_date IS NULL`** *(bằng chứng mã nguồn)*: Luồng chuyển kiểm tra 28 ngày từ `start_date` thay vì 21 ngày từ `approved_at` và vô hiệu hóa kiểm tra hạn khi `start_date` là `NULL`.<br>E3. **Thiếu kiểm tra sức chứa và khóa hàng ở pha tiếp nhận** *(bằng chứng mã nguồn)*: Pha 2 duyệt nhận không kiểm tra lại `max_slots` của đề tài đích, `max_students_quota` của giảng viên mới hay khóa `FOR UPDATE`. |
| Quy tắc nghiệp vụ | `BR-G03-17`, `BR-G03-18` |
| Chức năng liên quan | `FN-G03-06` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/topic_requests.php, src/lecturer/topic_transfer_requests.php, src/student/change_topic.php, src/student/transfer_topic.php; Bảng CSDL: Xem sơ đồ dữ liệu liên quan; Kiểm thử: src/tests/test_topics_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-REG-01: Đăng ký nguyện vọng đề tài và theo dõi hồ sơ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-REG-01` |
| Tên nghiệp vụ | Đăng ký nguyện vọng đề tài và theo dõi hồ sơ |
| Mục tiêu | Cho phép sinh viên gửi hồ sơ đăng ký đề tài nội bộ dưới sự bảo vệ CSRF và khóa giao dịch hàng `FOR UPDATE` chống vượt chỉ tiêu (`max_slots` và định mức giảng viên), đồng thời cung cấp trang theo dõi xuyên suốt trạng thái hồ sơ đăng ký đến giai đoạn cuối kỳ. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên nhấn nút đăng ký từ chi tiết đề tài (`UC-TOP-01`) hoặc mở trang "Đăng ký của tôi" để theo dõi trạng thái hồ sơ hiện tại. |
| Tiền điều kiện | - Sinh viên đã đăng nhập, đang có đợt đăng ký mở (`open`) và chưa có hồ sơ nào ở trạng thái `pending` hoặc `approved`.<br>- Đề tài đích đang ở trạng thái `open`, `approved` và phù hợp điều kiện Khóa luận/Thực tập của sinh viên. |
| Hậu điều kiện | - **Khi thành công**: Bản ghi đăng ký mới ở trạng thái `pending` xuất hiện trong hàng chờ duyệt giảng viên (`UC-REG-03`) và trang theo dõi sinh viên.<br>- **Khi thất bại**: Giao dịch hoàn tác toàn phần; bảng đăng ký không bị ghi đè hay vượt quá sức chứa đề tài. |
| Luồng chính | 1. [Sinh viên] Chọn đề tài từ danh mục và gửi yêu cầu POST đăng ký → Hệ thống: Xác thực `csrf_token` bắt buộc và tiếp nhận `topic_id`.<br>2. [Hệ thống] Kiểm tra đợt đăng ký mở, trạng thái hợp lệ của đề tài và điều kiện học vụ (`include UC-ACA-03`) → Hệ thống: Xác nhận đủ điều kiện đăng ký.<br>3. [Hệ thống] Mở giao dịch khóa hàng (`FOR UPDATE`) kiểm tra chưa trùng đơn, còn chỗ trống đề tài và định mức giảng viên → Hệ thống: Ghi bản ghi đăng ký mới ở trạng thái `pending`.<br>4. [Sinh viên] Mở trang theo dõi hồ sơ đăng ký cá nhân → Hệ thống: Hiển thị trạng thái xét duyệt, tiến độ đề cương/báo cáo, các nút đổi/chuyển đề tài hoặc xin hủy (`extend UC-REG-04`). |
| Luồng thay thế | A1. **Chưa có hồ sơ đăng ký**: Trang theo dõi hiển thị trạng thái trống kèm nút dẫn hướng tới trang danh mục đề tài (`UC-TOP-01`).<br>A2. **Tra cứu hồ sơ qua Use Case đọc chống IDOR**: Lớp đọc hồ sơ chỉ trả dữ liệu cho chính sinh viên sở hữu hoặc cán bộ có thẩm quyền quản lý. |
| Luồng ngoại lệ | E1. **Đợt đóng, hết chỗ đề tài hoặc tranh chấp slot cuối đồng thời** *(bằng chứng mã nguồn)*: Khóa mức hàng `FOR UPDATE` bảo đảm chỉ 1 sinh viên nhận được slot cuối cùng; yêu cầu còn lại thất bại và hoàn tác an toàn.<br>E2. **Chặn POST thiếu hoặc sai CSRF** *(đã khắc phục P0)*: Nhánh POST đăng ký đã bật kiểm tra `CsrfManager::validateToken()` bắt buộc và trả HTTP 403 nếu sai token.<br>E3. **Chưa sử dụng bảng `preferences` xếp nhiều nguyện vọng** *(khoảng trống chức năng)*: Hệ thống chưa triển khai giao diện cho phép xếp hạng thứ tự nhiều nguyện vọng `1, 2, 3...` vào bảng `preferences` và chưa gán `round_id` cho đăng ký mới. |
| Quy tắc nghiệp vụ | `BR-G04-01`, `BR-G04-02`, `BR-G04-03`, `BR-G04-04` |
| Chức năng liên quan | `FN-G04-01` |
| Bằng chứng triển khai | Mã nguồn: src/student/my-registration.php; Bảng CSDL: preferences, registration_rounds, registrations; Kiểm thử: src/tests/test_qa0_concurrency_race.php, src/tests/test_qa0_thesis_e2e.php, src/tests/test_registration_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-REG-02: Xét duyệt hoặc từ chối đăng ký trực tiếp

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-REG-02` |
| Tên nghiệp vụ | Xét duyệt hoặc từ chối đăng ký trực tiếp |
| Mục tiêu | Cho phép giảng viên xem danh sách sinh viên đăng ký vào đề tài của mình (và xác nhận đơn thực tập B2B), phê duyệt hoặc từ chối kèm lý do trong giao dịch khóa hàng bảo toàn định mức và tự động triệt tiêu các nguyện vọng chờ khác (`INV-REG-07`). |
| Tác nhân chính | Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên mở màn hình xét duyệt đăng ký trên cổng giảng viên và bấm nút Phê duyệt hoặc Từ chối trên một hồ sơ đang chờ. |
| Tiền điều kiện | - Người thao tác đăng nhập vai trò `lecturer` và đúng là giảng viên phụ trách hồ sơ đăng ký đang ở trạng thái `pending`.<br>- Đề tài chưa hết `max_slots` và giảng viên còn chỉ tiêu trong `max_students_quota`. |
| Hậu điều kiện | - **Khi thành công**: Đơn được chuyển `approved` (cập nhật `approved_at`, `start_date`, triệt tiêu đơn `pending` khác, khởi tạo khung báo cáo tuần, gửi thông báo/email) hoặc `rejected` kèm lý do.<br>- **Khi thất bại**: Giao dịch hoàn tác nguyên trạng `pending`. |
| Luồng chính | 1. [Giảng viên] Truy cập màn hình xét duyệt đăng ký chờ xử lý → Hệ thống: Sinh `csrf_token` hợp lệ và liệt kê hồ sơ `pending` thuộc đề tài giảng viên phụ trách.<br>2. [Giảng viên] Chọn Phê duyệt hoặc Từ chối (nhập lý do) và gửi POST → Hệ thống: Kiểm tra vai trò `lecturer` và xác thực `csrf_token`.<br>3. [Hệ thống] Xác minh sở hữu chống IDOR, mở giao dịch `FOR UPDATE` kiểm tra lại slot đề tài và định mức giảng viên → Hệ thống: Cập nhật sang `approved` hoặc `rejected`.<br>4. [Hệ thống (khi duyệt)] Hủy các đơn `pending` còn lại của sinh viên, tạo sẵn khung báo cáo tuần và gửi thông báo/email (`include UC-OPS-02`) → Hệ thống: Hiển thị kết quả xác nhận trên giao diện. |
| Luồng thay thế | A1. **Xác nhận hướng dẫn thực tập doanh nghiệp B2B**: Trên cùng màn hình quản lý đăng ký, giảng viên có thể xử lý xác nhận đồng hành hướng dẫn học thuật cho đơn thực tập B2B (`action_b2b`) có bảo vệ CSRF đầy đủ. |
| Luồng ngoại lệ | E1. **Thao tác trái phép trên đơn của giảng viên khác (IDOR)** *(bằng chứng mã nguồn)*: Use Case từ chối xử lý ngay khi mã giảng viên không khớp.<br>E2. **Hết chỗ đề tài hoặc đầy định mức ngay tại thời điểm duyệt** *(bằng chứng mã nguồn)*: Khóa hàng `FOR UPDATE` phát hiện hết chỉ tiêu và hoàn tác giao dịch an toàn.<br>E3. **Từ chối không nhập lý do hoặc đơn không còn `pending`** *(bằng chứng mã nguồn)*: Trả lỗi kiểm tra dữ liệu đầu vào ở tầng Ứng dụng. |
| Quy tắc nghiệp vụ | `BR-G04-05`, `BR-G04-06`, `BR-G04-07` |
| Chức năng liên quan | `FN-G04-02` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/registrations.php; Bảng CSDL: notifications, registrations; Kiểm thử: src/tests/test_qa0_thesis_e2e.php, src/tests/test_registration_module.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-REG-03: Yêu cầu và phê duyệt hủy đăng ký đề tài

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-REG-03` |
| Tên nghiệp vụ | Yêu cầu và phê duyệt hủy đăng ký đề tài |
| Mục tiêu | Kiểm soát quy trình hai bước cho phép sinh viên đã duyệt đề tài gửi yêu cầu xin rút/bảo lưu kèm lý do để Quản trị viên, Giáo vụ khoa hoặc Trưởng khoa thẩm định, chuyển mềm đăng ký sang `cancelled` một cách nguyên tử thay vì xóa vật lý dữ liệu. |
| Tác nhân chính | Sinh viên, Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa |
| Sự kiện kích hoạt | Sinh viên mở hộp thoại xin rút/bảo lưu trên trang hồ sơ đăng ký để gửi đơn hủy, hoặc cán bộ quản trị mở danh sách đơn xin hủy để duyệt/từ chối. |
| Tiền điều kiện | - Sinh viên là chủ sở hữu hồ sơ đăng ký đang ở trạng thái `approved` và chưa có đơn xin hủy `pending`.<br>- Ở bước duyệt: người thao tác có vai trò quản trị, giáo vụ khoa hoặc trưởng khoa và đơn hủy đang ở trạng thái `pending`. |
| Hậu điều kiện | - **Khi thành công**: Nếu duyệt hủy, đơn hủy chuyển `approved`, đăng ký chuyển mềm sang `cancelled` và giải phóng sinh viên; nếu từ chối, đăng ký giữ nguyên `approved`.<br>- **Khi thất bại**: Giao dịch hoàn tác; trạng thái đơn hủy và hồ sơ đăng ký không thay đổi. |
| Luồng chính | 1. [Sinh viên] Mở hộp thoại xin rút/bảo lưu, nhập lý do và gửi POST → Hệ thống: Kiểm tra CSRF tập trung, quyền sở hữu IDOR, trạng thái `approved` và chống trùng đơn `pending`.<br>2. [Hệ thống] Tạo bản ghi yêu cầu hủy trạng thái `pending` → Hệ thống: Đưa đơn vào hàng chờ xử lý của Khoa/Quản trị.<br>3. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Xem chi tiết lý do xin hủy và chọn Phê duyệt hoặc Từ chối → Hệ thống: Kiểm tra thẩm quyền và xác thực `csrf_token`.<br>4. [Hệ thống] Cập nhật nguyên tử trạng thái đơn hủy (và chuyển đăng ký sang `cancelled` nếu duyệt) → Hệ thống: Phát thông báo tới sinh viên (`include UC-OPS-02`) và làm mới danh sách chờ. |
| Luồng thay thế | A1. **Từ chối yêu cầu hủy đăng ký**: Đơn hủy chuyển thành `rejected` kèm lý do phản hồi gửi cho sinh viên; hồ sơ đăng ký giữ nguyên trạng thái `approved`. |
| Luồng ngoại lệ | E1. **Chặn POST thiếu hoặc sai CSRF trên cả hai cổng** *(đã khắc phục P0)*: Biểu mẫu gửi yêu cầu hủy phía sinh viên và biểu mẫu duyệt phía quản trị viên đều bắt buộc kiểm tra `csrf_token` và chặn ở HTTP 403 nếu không hợp lệ.<br>E2. **Vị trí nút xin hủy trên giao diện bị bó hẹp điều kiện** *(bằng chứng mã nguồn)*: Nút xin rút trên trang sinh viên hiện đặt trong khối đã nộp đề cương (`outline_status == 'submitted'`), gây bất tiện khi sinh viên muốn xin rút trước khi nộp đề cương dù tầng Ứng dụng cho phép mọi đơn `approved`.<br>E3. **Gửi trùng đơn, sai quyền sở hữu hoặc sai trạng thái** *(bằng chứng mã nguồn)*: Use Case từ chối khi đã có đơn `pending` hoặc hồ sơ không thuộc người gửi. |
| Quy tắc nghiệp vụ | `BR-G04-14`, `BR-G04-15`, `BR-G04-16` |
| Chức năng liên quan | `FN-G04-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/approve_cancels.php, src/student/my-registration.php; Bảng CSDL: cancel_requests, notifications, preferences; Kiểm thử: src/tests/test_registration_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-REG-04: Phân bổ đề tài tự động bằng thuật toán Gale–Shapley

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-REG-04` |
| Tên nghiệp vụ | Phân bổ đề tài tự động bằng thuật toán Gale–Shapley |
| Mục tiêu | Tự động ghép cặp ổn định giữa sinh viên có đơn đăng ký đang chờ (`pending`) với giảng viên hướng dẫn dựa trên thuật toán Gale–Shapley nhiều-một (ưu tiên GPA giảm dần rồi FIFO) trong giới hạn định mức giảng viên, kích hoạt qua POST quản trị hoặc tác vụ định kỳ. |
| Tác nhân chính | Quản trị viên, Bộ lập lịch hệ thống (Cron) |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên nhấn nút chạy phân bổ tự động trên trang điều phối quản trị, hoặc tác vụ định kỳ chạy kiểm tra sau khi vượt quá thời hạn đăng ký cấu hình. |
| Tiền điều kiện | - Phải có đợt đăng ký ở trạng thái `open` (theo kiểm tra của Use Case phân bổ), có hồ sơ `pending` và tổng chỉ tiêu giảng viên còn trống `> 0`.<br>- Với kịch bản định kỳ cuối hạn: thời gian hiện tại vượt mốc hạn đăng ký và cờ đã tự động phân bổ đang tắt. |
| Hậu điều kiện | - **Khi thành công**: Các đơn trúng tuyển chuyển `approved`, các đơn `pending` dư thừa của sinh viên bị triệt tiêu và thông báo được gửi tới người liên quan.<br>- **Khi thất bại**: Giao dịch hoàn tác toàn bộ khi có lỗi; nếu tổng chỉ tiêu `<= 0` hoặc đợt đóng, không đổi dữ liệu. |
| Luồng chính | 1. [Quản trị viên / Cron] Gửi POST kích hoạt phân bổ (kèm CSRF) hoặc thực thi kiểm tra cuối hạn → Hệ thống: Kiểm tra CSRF và điều kiện đợt đang mở.<br>2. [Hệ thống] Nạp các đơn đăng ký `pending`, điểm GPA sinh viên và hạn mức trống của giảng viên (`include UC-ACA-02`) → Hệ thống: Xếp thứ tự ưu tiên theo GPA giảm dần rồi FIFO.<br>3. [Hệ thống] Chạy bộ ghép cặp ổn định Gale–Shapley nhiều-một trong bộ nhớ → Hệ thống: Tạo tập kết quả `[studentId => lecturerId]` tôn trọng hạn mức giảng viên.<br>4. [Hệ thống] Mở giao dịch duyệt đơn trúng tuyển, hủy các đơn chờ khác của sinh viên và phát thông báo (`include UC-OPS-02`) → Hệ thống: Trả báo cáo JSON số lượng ghép cặp thành công. |
| Luồng thay thế | A1. **Hàng đợi rỗng hoặc cạn chỉ tiêu toàn khoa**: Nếu không có hồ sơ `pending`, trả thành công với `matched = 0`; nếu tổng chỉ tiêu trống `<= 0`, trả thông báo dừng yêu cầu tăng định mức giảng viên. |
| Luồng ngoại lệ | E1. **Chặn kích hoạt qua GET hoặc thiếu/sai CSRF** *(đã khắc phục P0)*: Thao tác kích hoạt phân bổ trên giao diện quản trị đã chuyển sang HTTP POST kèm `CsrfManager::validateToken()` (trả HTTP 403 nếu sai token).<br>E2. **Chưa kiểm tra `max_slots` đề tài, khóa `FOR UPDATE` và va chạm cùng giảng viên** *(bằng chứng mã nguồn)*: Use Case phân bổ mới kiểm tra tổng hạn mức giảng viên mà bỏ qua sức chứa từng đề tài và khóa hàng; cấu trúc tra cứu `[sId][lId]` làm ghi đè nếu sinh viên chọn 2 đề tài cùng 1 giảng viên.<br>E3. **Mâu thuẫn điều kiện Cron sau khi đóng đợt và bản chất heuristic** *(bằng chứng mã nguồn)*: Tác vụ định kỳ chạy sau hạn chót nhưng gọi Use Case đòi hỏi đợt phải đang `open`; bước gán trễ hạn chỉ bọc lại bước 1 và kiểm thử ngẫu nhiên xác nhận giải thuật chỉ ở mức heuristic khi có ràng buộc phức tạp. |
| Quy tắc nghiệp vụ | `BR-G04-11`, `BR-G04-12`, `BR-G04-13` |
| Chức năng liên quan | `FN-G04-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/allocation.php, src/admin/settings.php, src/cron/check_deadline.php, src/services/AllocationService.php, src/services/AutoAssignmentService.php; Bảng CSDL: preferences; Kiểm thử: src/tests/test_m85_allocation_benchmarks.php, src/tests/test_m85_property_based_allocation.php, src/tests/test_matching.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-REG-05: Giám sát đăng ký và điều chuyển người hướng dẫn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-REG-05` |
| Tên nghiệp vụ | Giám sát đăng ký và điều chuyển người hướng dẫn |
| Mục tiêu | Bao quát nghiệp vụ quản trị sau đăng ký gồm giám sát danh sách đăng ký toàn khoa, ghi nhận mốc bắt đầu thực hiện khi duyệt đề cương, Trưởng khoa điều chuyển sinh viên sang giảng viên thay thế (hỗ trợ vượt quota khi cần) và giảng viên chấm dứt hướng dẫn bằng hủy mềm. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa, Giảng viên |
| Sự kiện kích hoạt | Cán bộ quản lý mở màn hình giám sát đăng ký, Trưởng khoa thực hiện điều chuyển giảng viên, giảng viên bấm chấm dứt hướng dẫn hoặc phân hệ Đề cương kích hoạt ghi mốc bắt đầu. |
| Tiền điều kiện | - Người thao tác đăng nhập đúng vai trò được phân quyền cho từng tác vụ.<br>- Ghi mốc bắt đầu hoặc chấm dứt hướng dẫn yêu cầu đăng ký đang `approved`; điều chuyển thường yêu cầu giảng viên đích còn chỉ tiêu. |
| Hậu điều kiện | - **Khi thành công**: Trạng thái hướng dẫn được cập nhật/chuyển giao mềm bảo toàn lịch sử học vụ và ghi nhận vào nhật ký kiểm toán (`include UC-OPS-03`).<br>- **Khi thất bại**: Hoàn tác giao dịch nếu lỗi SQL, thiếu quyền sở hữu hoặc giảng viên đích đã hết chỉ tiêu khi chưa bật cưỡng bức. |
| Luồng chính | 1. [Quản trị viên / Trưởng khoa / Giảng viên] Truy cập màn hình giám sát đăng ký, trang thuyên chuyển hoặc danh sách sinh viên → Hệ thống: Nạp hồ sơ đăng ký thuộc phạm vi quyền.<br>2. [Giảng viên] Gửi POST chấm dứt hướng dẫn kèm CSRF → Hệ thống: Kiểm tra CSRF, IDOR, trạng thái `approved`; hủy mềm đăng ký sang `cancelled`, gửi thông báo và ghi `audit_logs`.<br>3. [Phân hệ Đề cương (tự động)] Kích hoạt ghi nhận mốc bắt đầu dự án khi duyệt đề cương → Hệ thống: Khóa hàng `FOR UPDATE`, kiểm tra quyền và cập nhật thời điểm bắt đầu.<br>4. [Trưởng khoa] Chọn giảng viên nguồn, giảng viên đích, danh sách sinh viên và gửi POST điều chuyển → Hệ thống: Thực thi trong giao dịch khóa hàng, nhân bản đề tài, cập nhật giảng viên mới và ghi nhật ký kiểm toán. |
| Luồng thay thế | A1. **Điều chuyển cưỡng bức bỏ qua định mức (`force_quota`)**: Khi giảng viên đích đã đủ hạn mức nhưng Trưởng khoa đánh dấu tùy chọn cưỡng bức, hệ thống cho phép chuyển tiếp và ghi rõ cờ cưỡng bức vào nhật ký kiểm toán. |
| Luồng ngoại lệ | E1. **Vỡ thẻ HTML biểu mẫu điều chuyển gây gửi thiếu CSRF** *(bằng chứng mã nguồn)*: Thẻ thuộc tính đích biểu mẫu trên giao diện thuyên chuyển thiếu dấu đóng ngoặc kép trước trường ẩn CSRF khiến trình duyệt gửi thiếu mã token.<br>E2. **Chèn sai giá trị `ENUM` vào `topics.status` và gán cứng công thức học hàm** *(bằng chứng mã nguồn)*: Nhánh nhân bản đề tài khi điều chuyển chèn giá trị `'approved'` vào cột `topics.status` vốn chỉ nhận `'open'`/`'closed'`; đồng thời dùng công thức gán cứng `3/6/9` và ghi `actorId = 0`, IP `127.0.0.1`.<br>E3. **Nút xuất Excel trên trang giám sát là tĩnh** *(bằng chứng mã nguồn)*: Nút xuất Excel ở trang giám sát đăng ký quản trị chưa gắn trình xử lý tải tệp. |
| Quy tắc nghiệp vụ | `BR-G04-08`, `BR-G04-09`, `BR-G04-10` |
| Chức năng liên quan | `FN-G04-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/registrations.php, src/dean/transfer.php, src/lecturer/students.php, src/services/DelegationService.php; Bảng CSDL: audit_logs, registrations; Kiểm thử: src/tests/test_registration_module.php, src/tests/test_submission_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |
