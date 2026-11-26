# Đặc Tả Use Case Chuẩn Hóa — Cụm 05: Hội đồng Bảo vệ, Đánh giá, Phúc khảo và Sau Bảo vệ (D08–D09)

Tài liệu đặc tả chi tiết **16 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-DEF-01` | Thẩm định điều kiện bảo vệ và xác nhận bản mềm | Giáo vụ khoa, Quản trị viên | Độc lập | `FN-G10-01` | Đã triển khai nhưng còn hạn chế |
| 2 | `UC-DEF-02` | Thành lập đợt và hội đồng bảo vệ | Giáo vụ khoa, Quản trị viên | Độc lập | `FN-G10-02` | Đã triển khai nhưng còn hạn chế |
| 3 | `UC-DEF-03` | Phân công và thẩm định thành viên hội đồng | Trưởng khoa | Độc lập | `FN-G10-02` | Đã triển khai nhưng còn hạn chế |
| 4 | `UC-DEF-04` | Lập lịch bảo vệ tự động (CSP) và điều phối thủ công | Giáo vụ khoa, Quản trị viên | Độc lập | `FN-G10-03` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-DEF-05` | Phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token) | Trưởng khoa | Độc lập | `FN-G10-04` | Đã triển khai nhưng còn hạn chế |
| 6 | `UC-DEF-06` | Tra cứu lịch bảo vệ và phân công hội đồng | Sinh viên, Giảng viên | Độc lập | `FN-G10-05` | Đã triển khai nhưng còn hạn chế |
| 7 | `UC-DEF-07` | Quản lý biên bản và tài liệu hội đồng bảo vệ | Giáo vụ khoa, Quản trị viên, Trưởng khoa | Độc lập | `FN-G10-05` | Đã triển khai nhưng còn hạn chế |
| 8 | `UC-EVA-01` | Nhập và lưu phiếu chấm điểm đánh giá đa nguồn | Giảng viên | Độc lập | `FN-G11-01` | Đang triển khai hoặc chưa hoàn chỉnh |
| 9 | `UC-EVA-02` | Tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật | Trưởng khoa, Quản trị viên | Độc lập | `FN-G11-03` | Đang triển khai hoặc chưa hoàn chỉnh |
| 10 | `UC-EVA-03` | Tra cứu kết quả điểm tổng kết và nhận xét đánh giá | Sinh viên | Độc lập | `FN-G11-05` | Đã triển khai nhưng còn hạn chế |
| 11 | `UC-EVA-04` | Gửi đơn khiếu nại và phúc khảo kết quả đánh giá | Sinh viên | Độc lập | `FN-G11-05` | Đã triển khai nhưng còn hạn chế |
| 12 | `UC-EVA-05` | Giải quyết đơn phúc khảo kết quả đánh giá | Trưởng khoa | Độc lập | `FN-G11-05` | Đã triển khai nhưng còn hạn chế |
| 13 | `UC-EVA-06` | Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt | Giảng viên, Trưởng khoa, Quản trị viên | Độc lập | `FN-G11-04` | Đang triển khai hoặc chưa hoàn chỉnh |
| 14 | `UC-EVA-07` | Nộp và xác minh chỉnh sửa luận văn sau bảo vệ | Sinh viên, Giảng viên, Trưởng khoa, Quản trị viên | Độc lập | `FN-G12-01` | Đã triển khai nhưng còn hạn chế |
| 15 | `UC-EVA-08` | Nộp minh chứng hoàn thành sau bảo vệ (TP3) | Sinh viên | Độc lập | `FN-G12-02` | Đang triển khai hoặc chưa hoàn chỉnh |
| 16 | `UC-EVA-09` | Xác nhận hoàn tất học vụ và kích hoạt cấp chứng nhận | Trưởng khoa, Quản trị viên | Độc lập | `FN-G12-03` | Đã triển khai và có bằng chứng hoạt động |

### UC-DEF-01: Thẩm định điều kiện bảo vệ và xác nhận bản mềm

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-01` |
| Tên nghiệp vụ | Thẩm định điều kiện bảo vệ và xác nhận bản mềm |
| Mục tiêu | Cho phép Quản trị viên, Thư ký hội đồng và Giáo vụ rà soát điều kiện hành chính trước bảo vệ (bản cuối kỳ đã duyệt, xác nhận bản mềm và tối thiểu 2 bản cứng), kích hoạt xác nhận bản mềm hàng loạt và đồng bộ cờ đủ điều kiện bảo vệ (`eligible_for_defense`). |
| Tác nhân chính | Giáo vụ khoa, Quản trị viên |
| Tác nhân phụ | Trưởng khoa |
| Sự kiện kích hoạt | Quản trị viên hoặc Giáo vụ khoa mở màn hình quản trị hành chính/đăng ký để cập nhật trạng thái bản mềm, số lượng bản cứng hoặc xác nhận bản mềm hàng loạt. |
| Tiền điều kiện | - Người thao tác đăng nhập hợp lệ thuộc nhóm vai trò `admin`, `secretary`, `it_admin`.<br>- Hồ sơ đăng ký tồn tại và có thông tin trạng thái nộp cuối kỳ từ phân hệ Nộp bài; thao tác POST kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Hồ sơ đạt đủ điều kiện mang `eligible_for_defense = 1` và sẵn sàng đưa vào lập lịch bảo vệ (`include UC-OPS-03`).<br>- **Khi thất bại**: Giao dịch hoàn tác toàn phần, cờ đủ điều kiện bảo vệ không thay đổi. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa] Mở trang quản lý đăng ký hoặc quản trị hệ thống → Hệ thống: Hiển thị trạng thái nộp cuối, bản mềm, số bản cứng và cờ đủ điều kiện bảo vệ.<br>2. [Quản trị viên / Giáo vụ khoa] Cập nhật trạng thái bản mềm hoặc số lượng bản cứng đơn lẻ → Hệ thống: Kiểm tra CSRF và phân quyền, khóa hàng hồ sơ, đối chiếu bản cuối đã duyệt và tính lại `eligible_for_defense`.<br>3. [Quản trị viên / Giáo vụ khoa] Kích hoạt xác nhận bản mềm hàng loạt → Hệ thống: Cập nhật bản mềm cho tập hồ sơ đã duyệt bài cuối, đồng bộ `eligible_for_defense` và hiển thị kết quả xử lý. |
| Luồng thay thế | A1. **Hoàn tác bản mềm hoặc giảm bản cứng dưới ngưỡng**: Khi đưa bản mềm về chờ kiểm tra hoặc giảm bản cứng `< 2`, hệ thống tự động hạ `eligible_for_defense = 0`. |
| Luồng ngoại lệ | E1. **Sai vai trò hành chính hoặc hồ sơ không tồn tại** *(bằng chứng mã nguồn)*: Sinh viên hoặc giảng viên bị từ chối phân quyền; giao dịch hoàn tác nếu không tìm thấy hồ sơ khi khóa hàng.<br>E2. **Dữ liệu bản cứng âm hoặc trạng thái bản mềm không hợp lệ** *(bằng chứng mã nguồn)*: Từ chối ở tầng Miền nghiệp vụ.<br>E3. **Nút nhắc nhở thư ký dùng GET thiếu CSRF và không lọc trước ở lịch thủ công** *(bằng chứng mã nguồn)*: Thao tác nhắc nhở từ góc nhìn thư ký không phát sinh thông báo thực tế và thiếu CSRF; màn hình lập lịch thủ công không lọc trước `eligible_for_defense` trên giao diện (nhưng tầng Ứng dụng vẫn chặn khi lưu). |
| Quy tắc nghiệp vụ | `BR-G10-01`, `BR-G10-02` |
| Chức năng liên quan | `FN-G10-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/administration.php, src/admin/dashboard_sec.php, src/admin/defense.php, src/admin/registrations.php; Bảng CSDL: audit_logs; Kiểm thử: src/tests/test_defense_module.php, src/tests/test_qa0_thesis_e2e.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-02: Thành lập đợt và hội đồng bảo vệ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-02` |
| Tên nghiệp vụ | Thành lập đợt và hội đồng bảo vệ |
| Mục tiêu | Cho phép Giáo vụ khoa và Quản trị viên khởi tạo đợt bảo vệ, thiết lập danh sách hội đồng, gán phòng bảo vệ và phân bổ danh sách sinh viên đủ điều kiện vào từng hội đồng. |
| Tác nhân chính | Giáo vụ khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giáo vụ khoa hoặc Quản trị viên truy cập trang quản lý hội đồng bảo vệ (`src/admin/defense.php`) sau khi đã hoàn tất rà soát điều kiện bảo vệ. |
| Tiền điều kiện | - Phiên có vai trò `secretary` hoặc `admin` (lưu ý kiểm định: route hiện còn liệt kê `it_admin`, cần thu hẹp về đúng ranh giới hành chính học vụ).
- Đợt đăng ký đang hoạt động và có danh sách sinh viên đạt điều kiện bảo vệ (`UC-DEF-01`). |
| Hậu điều kiện | - **Thành công**: Bản ghi đợt và hội đồng bảo vệ được tạo trong `defense_councils`/`councils` với tên hội đồng, phòng, ngày dự kiến và nhóm sinh viên liên kết.
- **Thất bại**: Từ chối nếu trùng tên hội đồng trong cùng đợt hoặc thiếu thông tin phòng/đợt bắt buộc. |
| Luồng chính | 1. [Giáo vụ khoa / Quản trị viên] Truy cập `admin/defense.php` và chọn đợt học vụ -> Hệ thống: Hiển thị các hội đồng hiện có và số sinh viên đủ điều kiện chưa phân hội đồng.
2. [Giáo vụ khoa / Quản trị viên] Nhập tên hội đồng, chuyên ngành, phòng và khung ngày bảo vệ -> Hệ thống: Xác thực CSRF và tạo bản ghi hội đồng.
3. [Giáo vụ khoa / Quản trị viên] Ghép danh sách sinh viên đạt điều kiện vào hội đồng tương ứng -> Hệ thống: Lưu ánh xạ tại `council_assignments`. |
| Luồng thay thế | A1. **Cập nhật hoặc giải tán hội đồng dự thảo**: Trước khi Trưởng khoa ban hành nghị quyết lịch bảo vệ, Giáo vụ khoa có thể điều chỉnh phòng hoặc chuyển sinh viên giữa các hội đồng. |
| Luồng ngoại lệ | E1. **Xóa hội đồng đã có lịch phê duyệt hoặc điểm chấm**: Hệ thống chặn xóa để bảo vệ toàn vẹn khóa ngoại và dữ liệu đánh giá. |
| Quy tắc nghiệp vụ | `BR-G10-03`, `BR-G10-04`, `BR-G10-05` |
| Chức năng liên quan | `FN-G10-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/defense.php, src/dean/committees.php, src/lecturer/council.php; Bảng CSDL: council_assignments, council_members, councils, defense_council_members; Kiểm thử: src/tests/test_council_document_complete.php, src/tests/test_council_document_flow.php, src/tests/test_defense_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-03: Phân công và thẩm định thành viên hội đồng

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-03` |
| Tên nghiệp vụ | Phân công và thẩm định thành viên hội đồng |
| Mục tiêu | Cho phép Trưởng khoa phân công và thẩm định thành phần chuyên môn của từng hội đồng bảo vệ (Chủ tịch, Thư ký hội đồng, Phản biện, Ủy viên) bảo đảm không xung đột lợi ích với giảng viên hướng dẫn. |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Giáo vụ khoa |
| Sự kiện kích hoạt | Trưởng khoa truy cập trang phân công thành viên hội đồng (`src/dean/committees.php`). |
| Tiền điều kiện | - Phiên đăng nhập có vai trò duy nhất `dean` (`checkRole('dean')`).
- Hội đồng bảo vệ đã được khởi tạo (`UC-DEF-02`) và có danh sách sinh viên dự kiến. |
| Hậu điều kiện | - **Thành công**: Danh sách thành viên hội đồng và vai trò chuyên môn được lưu vào `council_members`/`defense_council_members` thỏa mãn ràng buộc không xung đột GVHD.
- **Thất bại**: Từ chối phân công nếu phát hiện giảng viên ngồi chấm chính sinh viên mình hướng dẫn hoặc trùng vai trò bất hợp lệ. |
| Luồng chính | 1. [Trưởng khoa] Mở `dean/committees.php` và chọn hội đồng cần phân công -> Hệ thống: Nạp danh sách giảng viên khả dụng, chuyên môn và danh sách GVHD của các sinh viên trong hội đồng.
2. [Trưởng khoa] Chỉ định Chủ tịch, Thư ký hội đồng (Giảng viên), Phản biện và Ủy viên (có thể mở rộng gọi gợi ý tối ưu DDSS `UC-DDS-03`) -> Hệ thống: Kiểm tra quy tắc chống xung đột lợi ích.
3. [Trưởng khoa] Lưu quyết định phân công thành phần hội đồng -> Hệ thống: Ghi vào `council_members` và chốt sẵn sàng cho bước lập lịch. |
| Luồng thay thế | A1. **Áp dụng gợi ý tối ưu từ DDSS (`UC-DDS-03 <<extend>> UC-DEF-03`)**: Trưởng khoa xem phương án gợi ý cân bằng tải và chuyên môn từ DDSS (nhãn `AI_SUGGESTED`) trước khi tự tay xác nhận phân công chính thức. |
| Luồng ngoại lệ | E1. **Xung đột lợi ích hướng dẫn – phản biện**: Hệ thống cảnh báo và chặn gán GVHD làm thành viên phản biện/chấm chéo trái quy chế. |
| Quy tắc nghiệp vụ | `BR-G10-03`, `BR-G10-04`, `BR-G10-05` |
| Chức năng liên quan | `FN-G10-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/defense.php, src/dean/committees.php, src/lecturer/council.php; Bảng CSDL: council_assignments, council_members, councils, defense_council_members; Kiểm thử: src/tests/test_council_document_complete.php, src/tests/test_council_document_flow.php, src/tests/test_defense_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-04: Lập lịch bảo vệ tự động (CSP) và điều phối thủ công

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-04` |
| Tên nghiệp vụ | Lập lịch bảo vệ tự động (CSP) và điều phối thủ công |
| Mục tiêu | Cho phép Quản trị viên hoặc Giáo vụ khoa chạy lập lịch bảo vệ tự động kiểm tra ràng buộc (không trùng phòng, khung giờ và tránh giảng viên xung đột hướng dẫn) dưới khóa tư vấn CSDL, hoặc điều phối xếp/hủy lịch thủ công chờ Trưởng khoa phê duyệt (chuyển Trưởng khoa phê duyệt nghị quyết ở `UC-DEF-05`). |
| Tác nhân chính | Giáo vụ khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên hoặc Giáo vụ khoa mở công cụ lập lịch bảo vệ để kích hoạt xếp lịch tự động theo ngày/phòng, gọi API lập lịch hoặc thực hiện xếp/hủy lịch thủ công. |
| Tiền điều kiện | - Sinh viên có hồ sơ đã duyệt và `eligible_for_defense = 1`; có sẵn phòng thi, khung giờ và giảng viên khả dụng.<br>- Tác nhân mang vai trò hành chính hợp lệ và gửi kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Lịch bảo vệ mới được tạo ở trạng thái chờ Trưởng khoa duyệt (`UC-DEF-05`) và giải phóng khóa tư vấn CSDL.<br>- **Khi thất bại**: Hoàn tác toàn bộ, giải phóng khóa tư vấn nếu xung đột giờ/phòng hoặc đang có tiến trình chạy chồng lấn. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa] Nhập ngày, buổi, danh sách phòng và kích hoạt lập lịch tự động → Hệ thống: Xác thực quyền, CSRF và xin khóa tư vấn CSDL, nạp sinh viên đủ điều kiện chưa có lịch.<br>2. [Hệ thống] Chạy giải thuật ghép lô tham lam 4 sinh viên/ca, kiểm tra 3 giảng viên không xung đột hướng dẫn và phòng/giờ trống → Hệ thống: Tạo phiên hội đồng và khung 45 phút cho từng sinh viên.<br>3. [Hệ thống] Lưu hàng loạt lịch chờ duyệt, phát thông báo và giải phóng khóa tư vấn → Hệ thống: Báo cáo số ca đã xếp và ca chưa xếp.<br>4. [Quản trị viên] Xếp lịch thủ công hoặc hủy ca bảo vệ khi cần tinh chỉnh → Hệ thống: Kiểm tra điều kiện bảo vệ và xung đột giờ/phòng/thành viên rồi lưu cập nhật. |
| Luồng thay thế | A1. **Lập lịch hoàn toàn thủ công**: Khi ít sinh viên hoặc cần chỉ định đích danh từng hội đồng, cán bộ nhập lịch trực tiếp từ màn hình quản lý bảo vệ.<br>A2. **Kích hoạt qua API JSON**: Công cụ điều phối gọi trực tiếp điểm cuối API lập lịch tự động để nhận kết quả cấu trúc JSON. |
| Luồng ngoại lệ | E1. **Đang có tiến trình giữ khóa tư vấn hoặc thiếu giảng viên không xung đột** *(bằng chứng mã nguồn)*: Từ chối chạy chồng lấn; dừng ghép lô khi không đủ 3 giảng viên hợp lệ và để lại sinh viên chưa có lịch.<br>E2. **Trùng giờ, trùng phòng hoặc sinh viên chưa đủ điều kiện hành chính** *(bằng chứng mã nguồn)*: Tầng Ứng dụng từ chối lưu lịch thủ công.<br>E3. **Xóa lịch qua GET thiếu CSRF và kịch bản dòng lệnh cũ lệch lược đồ** *(bằng chứng mã nguồn)*: Hủy lịch qua tham số GET trên màn hình chính thiếu CSRF; kịch bản tự động hóa dòng lệnh kế thừa thiếu các cột bắt buộc khi chèn vào bảng lịch bảo vệ mới. |
| Quy tắc nghiệp vụ | `BR-G10-06`, `BR-G10-07`, `BR-G10-08`, `BR-G10-09` |
| Chức năng liên quan | `FN-G10-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/auto_schedule_gen.php, src/admin/council-scheduler.php, src/admin/defense.php, src/api/defense/auto_schedule.php, src/services/CouncilScheduler.php; Bảng CSDL: council_assignments, council_members, councils, defense_council_members, defense_councils; Kiểm thử: src/tests/test_defense_module.php, src/tests/test_qa0_concurrency_race.php, src/tests/test_scheduler.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-05: Phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-05` |
| Tên nghiệp vụ | Phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token) |
| Mục tiêu | Đóng vai trò cổng thẩm quyền học vụ cấp Khoa để Trưởng khoa rà soát, phê duyệt nghị quyết lịch bảo vệ dự thảo (cấp mã phê duyệt nội bộ và kích hoạt công bố) hoặc từ chối lịch chưa đạt yêu cầu . |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa mở giao diện phê duyệt lịch bảo vệ hoặc quản lý hội đồng Khoa và nhấn nút Phê duyệt hoặc Từ chối đối với một phiên bảo vệ đang chờ. |
| Tiền điều kiện | - Người thao tác đăng nhập vai trò `dean` (hoặc quyền quản lý được cấu hình).<br>- Phiên bảo vệ tồn tại ở trạng thái chờ phê duyệt; thao tác POST kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Lịch chuyển sang trạng thái đã duyệt kèm chuỗi mã phê duyệt nội bộ và hiển thị chính thức cho Giảng viên.<br>- **Khi thất bại**: Giữ nguyên trạng thái chờ; lỗi gửi thông báo không làm hỏng cam kết phê duyệt đã lưu. |
| Luồng chính | 1. [Trưởng khoa] Mở trang phê duyệt lịch bảo vệ → Hệ thống: Hiển thị các phiên bảo vệ kèm trạng thái chờ duyệt, đã duyệt hoặc từ chối.<br>2. [Trưởng khoa] Nhấn Phê duyệt phiên bảo vệ kèm `csrf_token` → Hệ thống: Kiểm tra phân quyền và CSRF, sinh mã phê duyệt nội bộ có dấu thời gian và cập nhật trạng thái đã duyệt.<br>3. [Hệ thống] Kích hoạt gửi thông báo hậu phê duyệt (`include UC-OPS-02`) → Hệ thống: Gửi email tới sinh viên; nếu vướng lời gọi hàm thông báo lỗi sẽ dừng phát phần còn lại trong khối bắt ngoại lệ.<br>4. [Trưởng khoa] Chọn Từ chối lịch bảo vệ → Hệ thống: Đổi trạng thái phiên bảo vệ sang bị từ chối. |
| Luồng thay thế | A1. **Phê duyệt trực tiếp từ màn hình quản lý thành phần hội đồng**: Trưởng khoa thực hiện duyệt phiên song song ngay tại giao diện thành phần hội đồng. |
| Luồng ngoại lệ | E1. **Gãy hàm thông báo khiến bỏ sót email cho CBHD và hội đồng** *(bằng chứng mã nguồn)*: Sau khi gửi thư cho sinh viên, khối gửi tiếp cho giảng viên và thành viên hội đồng gọi hàm thông báo chưa định nghĩa và bị khối `try/catch` nuốt im lặng để giữ giao dịch chính.<br>E2. **Không lưu lý do từ chối và mã phê duyệt không gắn chữ ký PKI** *(bằng chứng mã nguồn)*: Tầng máy chủ bỏ qua trường ghi chú lý do khi Trưởng khoa từ chối lịch; mã phê duyệt phát hành là chuỗi mờ nội bộ chưa liên kết xác minh mật mã ở tầng Trust. |
| Quy tắc nghiệp vụ | `BR-G10-10`, `BR-G10-11`, `BR-G10-12` |
| Chức năng liên quan | `FN-G10-04` |
| Bằng chứng triển khai | Mã nguồn: src/dean/committees.php, src/dean/manage_schedules.php, src/services/DefenseService.php; Bảng CSDL: defenses, notifications, registrations; Kiểm thử: src/tests/test_defense_module.php, src/tests/test_defense_notifications_contract.php, src/tests/test_m75_final_readiness.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-06: Tra cứu lịch bảo vệ và phân công hội đồng

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-06` |
| Tên nghiệp vụ | Tra cứu lịch bảo vệ và phân công hội đồng |
| Mục tiêu | Cho phép Sinh viên và Giảng viên tra cứu lịch bảo vệ chính thức đã được Trưởng khoa phê duyệt (thời gian, phòng, thứ tự trình bày và danh sách thành viên hội đồng). |
| Tác nhân chính | Sinh viên, Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở `src/student/defense-schedule.php` hoặc Giảng viên mở `src/lecturer/council.php` sau khi lịch bảo vệ được công bố. |
| Tiền điều kiện | - Người dùng đăng nhập hợp lệ với vai trò `student` hoặc `lecturer`.
- Lịch bảo vệ của đợt đã được Trưởng khoa phê duyệt chính thức (`UC-DEF-05`). |
| Hậu điều kiện | - **Thành công**: Hiển thị lịch bảo vệ chính xác theo phạm vi cá nhân (sinh viên chỉ thấy ca của mình; giảng viên thấy các hội đồng được phân công), không thay đổi CSDL.
- **Thất bại**: Hiển thị trạng thái chưa công bố lịch nếu đợt chưa hoàn tất phê duyệt. |
| Luồng chính | 1. [Sinh viên / Giảng viên] Truy cập cổng xem lịch bảo vệ -> Hệ thống: Xác định mã người dùng từ phiên làm việc.
2. [Hệ thống] Truy vấn `defense_schedules`, `defense_councils` và `council_members` thuộc phạm vi người dùng và trạng thái đã công bố -> Hệ thống: Trả danh sách ca bảo vệ, phòng, giờ và vai trò hội đồng.
3. [Sinh viên / Giảng viên] Xem chi tiết thông tin hội đồng và tài liệu hướng dẫn buổi bảo vệ. |
| Luồng thay thế | A1. **Lịch chưa có Dean Approval Token**: Hệ thống hiển thị thông báo trung thực lịch đang chờ phê duyệt, không để lộ bản nháp lịch nội bộ. |
| Luồng ngoại lệ | E1. **Sinh viên chưa đủ điều kiện bảo vệ**: Hiển thị rõ lý do chưa có tên trong lịch bảo vệ. |
| Quy tắc nghiệp vụ | `BR-G10-13`, `BR-G10-14` |
| Chức năng liên quan | `FN-G10-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/defense.php, src/admin/minutes_management.php, src/download.php, src/student/defense-schedule.php; Bảng CSDL: academic_assessment_records, council_members, councils, defense_councils, defense_schedules; Kiểm thử: src/tests/test_council_document_complete.php, src/tests/test_council_document_flow.php, src/tests/test_council_xss_view_offline.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DEF-07: Quản lý biên bản và tài liệu hội đồng bảo vệ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DEF-07` |
| Tên nghiệp vụ | Quản lý biên bản và tài liệu hội đồng bảo vệ |
| Mục tiêu | Cho phép Giáo vụ khoa, Quản trị viên và Trưởng khoa khởi tạo, cập nhật, lưu trữ và kiểm soát biên bản họp hội đồng cùng bộ tài liệu tổ chức bảo vệ. |
| Tác nhân chính | Giáo vụ khoa, Quản trị viên, Trưởng khoa |
| Tác nhân phụ | Giảng viên |
| Sự kiện kích hoạt | Giáo vụ khoa, Quản trị viên hoặc Trưởng khoa truy cập `src/admin/minutes_management.php` trước, trong hoặc sau phiên bảo vệ. |
| Tiền điều kiện | - Phiên thuộc nhóm `checkRoles(['dean', 'secretary', 'admin'])` (chặn `it_admin`, `student`, `enterprise`).
- Hội đồng bảo vệ đã được thành lập và có lịch bảo vệ hợp lệ. |
| Hậu điều kiện | - **Thành công**: Biên bản hội đồng và tài liệu đính kèm được lưu trữ chuẩn hóa, thoát mã XSS an toàn và sẵn sàng phục vụ đối soát/chốt điểm.
- **Thất bại**: Từ chối tệp sai định dạng/quá dung lượng hoặc yêu cầu thiếu CSRF. |
| Luồng chính | 1. [Giáo vụ khoa / Quản trị viên / Trưởng khoa] Mở `admin/minutes_management.php` chọn hội đồng bảo vệ -> Hệ thống: Hiển thị danh sách phiên bảo vệ và tình trạng biên bản.
2. [Giáo vụ khoa / Quản trị viên] Soạn thảo nội dung biên bản hoặc tải lên bản biên bản đã ký của hội đồng -> Hệ thống: Kiểm tra CSRF, lọc XSS và lưu bản ghi tài liệu.
3. [Trưởng khoa / Giáo vụ khoa] Đối chiếu, xác nhận hoàn thiện hồ sơ biên bản và xuất bản in khi cần. |
| Luồng thay thế | A1. **Cập nhật ghi chú hỏi đáp hội đồng**: Giảng viên đảm nhiệm vai trò Thư ký hội đồng phối hợp cung cấp nội dung nhận xét để đưa vào biên bản chính thức. |
| Luồng ngoại lệ | E1. **Chặn truy cập sai vai trò**: Vai trò `it_admin`, `student` và `enterprise` bị từ chối truy cập HTTP 403 tại route. |
| Quy tắc nghiệp vụ | `BR-G10-13`, `BR-G10-14` |
| Chức năng liên quan | `FN-G10-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/defense.php, src/admin/minutes_management.php, src/download.php, src/student/defense-schedule.php; Bảng CSDL: academic_assessment_records, council_members, councils, defense_councils, defense_schedules; Kiểm thử: src/tests/test_council_document_complete.php, src/tests/test_council_document_flow.php, src/tests/test_council_xss_view_offline.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EVA-01: Nhập và lưu phiếu chấm điểm đánh giá đa nguồn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-01` |
| Tên nghiệp vụ | Nhập và lưu phiếu chấm điểm đánh giá đa nguồn |
| Mục tiêu | Hỗ trợ Giảng viên (CBHD, phản biện, thành viên hội đồng) lưu bản nháp nhận xét chuyên môn và xuất phiếu nháp không chính thức trong giai đoạn quy trình chấm điểm hợp nhất đang khóa tính điểm ở trạng thái chờ xác lập chính sách (`POLICY_PENDING`). |
| Tác nhân chính | Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Giảng viên mở biểu mẫu chấm điểm cho sinh viên thuộc phân công hướng dẫn hoặc hội đồng để nhập nhận xét, lưu bản nháp hoặc xuất phiếu nháp. |
| Tiền điều kiện | - Người thao tác đăng nhập vai trò `lecturer` và có phân công hợp lệ gắn với hồ sơ đăng ký (hoặc hội đồng đã duyệt).<br>- Thao tác lưu dữ liệu POST phải có `csrf_token` hợp lệ. |
| Hậu điều kiện | - **Khi thành công (lưu nháp / xuất nháp)**: Bản nháp nhận xét có phiên bản được lưu bền vững mà không tạo điểm số hay chốt bảng điểm; xuất được phiếu nháp đóng dấu chìm.<br>- **Khi thất bại**: Mọi hành động nộp điểm chính thức, tính điểm hoặc lập biên bản chính thức bị từ chối ở mã `POLICY_PENDING`. |
| Luồng chính | 1. [Giảng viên] Truy cập biểu mẫu chấm điểm gắn với hồ sơ sinh viên → Hệ thống: Xác thực vai trò giảng viên, quyền phân công (`include UC-DEF-04`), kiểm tra bộ giải quyết chính sách và hiển thị giao diện nháp hợp nhất (`POLICY_PENDING`).<br>2. [Giảng viên] Nhập nhận xét chuyên môn, tham chiếu minh chứng và nhấn lưu nháp → Hệ thống: Kiểm tra CSRF và giới hạn 20.000 byte, lưu bản nháp có phiên bản vào `academic_assessment_records`.<br>3. [Giảng viên] Xuất phiếu đánh giá bản nháp HTML/PDF → Hệ thống: Kết xuất tài liệu có dấu chìm bản nháp không chính thức và không chứa điểm tổng hợp. |
| Luồng thay thế | A1. **Cập nhật lại liên kết minh chứng trên bản nháp**: Giảng viên sửa đổi tham chiếu minh chứng trên bản nháp đã lưu mà không thay đổi trạng thái chính sách.<br>A2. **Đọc phân công thực tập theo QĐ 339**: Phân hệ đọc danh sách phân công thực tập liên quan để hiển thị ngữ cảnh trên màn hình chấm. |
| Luồng ngoại lệ | E1. **Khóa toàn bộ thao tác tính và nộp điểm chính thức (`POLICY_PENDING`)** *(bằng chứng mã nguồn)*: Mọi hành động nộp điểm, tính tổng hợp hoặc xuất biên bản chính thức đều ném ngoại lệ miền `POLICY_PENDING` (HTTP 422).<br>E2. **Chặn vai trò Quản trị/Trưởng khoa và tuyến ghi điểm di sản đã đóng** *(bằng chứng mã nguồn)*: Cán bộ ngoài giảng viên bị chặn HTTP 403 (`OBJECT_SCOPE_DENIED`); hàm ghi điểm cầu nối di sản trả thất bại cố định và trình soạn chấm điểm cũ khóa HTTP 404. |
| Quy tắc nghiệp vụ | `BR-G11-01`, `BR-G11-02`, `BR-G11-03` |
| Chức năng liên quan | `FN-G11-01` |
| Bằng chứng triển khai | Mã nguồn: src/lecturer/assessment_document.php, src/lecturer/grading_form.php, src/lecturer/save_grading.php, src/services/GradeCalculator.php; Bảng CSDL: academic_assessment_records, council_members, defenses; Kiểm thử: src/tests/test_evaluation_module.php, src/tests/test_grading_remediation.php, src/tests/test_regulation_assessment.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-EVA-02: Tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-02` |
| Tên nghiệp vụ | Tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật |
| Mục tiêu | Cung cấp xuất bảng tổng hợp điểm hiện có ra Excel cho Quản trị viên/Giáo vụ khoa/Trưởng khoa, đồng thời ghi nhận thực tế trạng thái chốt khóa điểm và áp điểm kỷ luật trực tiếp đang bị khóa cứng (`POLICY_PENDING`) qua cầu nối đánh giá hiện hành. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa |
| Sự kiện kích hoạt | Trưởng khoa, Giáo vụ khoa hoặc Quản trị viên mở trang xuất kết quả tổng hợp để tải Excel, hoặc một luồng tích hợp gọi thao tác chốt điểm/kỷ luật qua cầu nối đánh giá. |
| Tiền điều kiện | - Người thao tác có vai trò `dean`, `admin` hoặc `secretary`.<br>- Hồ sơ có dữ liệu điểm hợp lệ (nếu gọi trong phạm vi kiểm thử luồng chốt điểm cũ). |
| Hậu điều kiện | - **Khi xuất tổng hợp**: Trình duyệt tải xuống tệp Excel bảng điểm và kết quả kiểm tra đạo văn hiện hữu mà không thay đổi trạng thái bảng điểm.<br>- **Khi gọi chốt điểm / kỷ luật qua cầu nối**: Thao tác bị chặn hoàn toàn bởi `POLICY_PENDING` nên trạng thái điểm giữ nguyên. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Kích hoạt xuất bảng tổng hợp kết quả trên màn hình quản trị → Hệ thống: Truy vấn bảng điểm `grades` và điểm trùng lặp hiện hữu rồi xuất tệp Excel qua dịch vụ Excel.<br>2. [Hệ thống / Tác nhân gọi cầu nối] Gửi yêu cầu chốt khóa bảng điểm hoặc áp điểm kỷ luật 0 qua cầu nối đánh giá → Hệ thống: Bộ giải quyết chính sách trả từ chối cứng `POLICY_PENDING` hoặc `OBJECT_SCOPE_DENIED`, bảo toàn trạng thái bảng điểm. |
| Luồng thay thế | A1. **Gọi trực tiếp lớp chốt điểm cũ trong kiểm thử tự động**: Các kịch bản kiểm thử kiểm tra tính toàn vẹn hậu chốt (phúc khảo, hoàn tất đề tài) kích hoạt trực tiếp ca sử dụng chốt điểm kế thừa trong cơ sở dữ liệu mẫu. |
| Luồng ngoại lệ | E1. **Chặn chốt điểm và áp điểm kỷ luật 0 qua cầu nối (`POLICY_PENDING`)** *(bằng chứng mã nguồn)*: Cầu nối đánh giá hiện khóa cứng cả chốt điểm hợp nhất lẫn đường ghi điểm kỷ luật trực tiếp.<br>E2. **Không có giao diện chốt khóa bảng điểm trên web** *(khoảng trống chức năng)*: Hệ thống hiện chưa có bất kỳ màn hình hoặc API web nào cho phép Trưởng khoa/Quản trị viên thực hiện thao tác chốt khóa bảng điểm chính thức (`finalize`). |
| Quy tắc nghiệp vụ | `BR-G11-06`, `BR-G11-07` |
| Chức năng liên quan | `FN-G11-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/export_results.php, src/api/export_bm22.php; Bảng CSDL: academic_assessment_records, enterprise_internships, grades; Kiểm thử: src/tests/test_evaluation_module.php, src/tests/test_regulation_assessment.php, src/tests/test_unified_grading.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-EVA-03: Tra cứu kết quả điểm tổng kết và nhận xét đánh giá

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-03` |
| Tên nghiệp vụ | Tra cứu kết quả điểm tổng kết và nhận xét đánh giá |
| Mục tiêu | Cho phép sinh viên đăng nhập tra cứu bảng điểm thành phần, điểm tổng kết, nhận xét của hội đồng, kết quả công bố theo quy chế (nếu có) và thông tin chứng chỉ số kèm mã QR xác thực công khai được tạo hoàn toàn ngoại tuyến. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở trang "Kết quả học tập" trên cổng sinh viên để xem điểm, nhận xét hội đồng và mã QR chứng chỉ số. |
| Tiền điều kiện | - Sinh viên đã đăng nhập hợp lệ với vai trò `student` và sở hữu hồ sơ đăng ký hoặc kết quả đánh giá liên quan. |
| Hậu điều kiện | - **Khi thành công**: Hiển thị đầy đủ điểm số hiện hữu, nhận xét, trạng thái chứng chỉ tin cậy (`academic_credentials`) và ảnh mã QR ngoại tuyến nếu chứng chỉ đang ở trạng thái `ACTIVE`.<br>- **Khi thất bại**: Hiển thị trạng thái chưa công bố hoặc ẩn mã QR công khai nếu chứng chỉ chưa được phát hành/kích hoạt. |
| Luồng chính | 1. [Sinh viên] Mở trang xem kết quả học tập trên cổng sinh viên → Hệ thống: Xác thực phiên sinh viên và tải hồ sơ đăng ký thuộc quyền sở hữu.<br>2. [Hệ thống] Truy vấn điểm từ bảng `grades` kết hợp kết quả công bố quy chế (nếu có) và nhận xét hội đồng → Hệ thống: Chuẩn bị dữ liệu điểm tổng kết hiển thị (tránh tự bịa số nếu còn `NULL`).<br>3. [Hệ thống] Nạp thông tin chứng chỉ tin cậy từ `academic_credentials` và tạo ảnh mã QR xác thực hoàn toàn ngoại tuyến bằng `SimpleQR` (khi chứng chỉ `ACTIVE`) → Hệ thống: Kết xuất bảng kết quả kèm thông tin chữ ký Ed25519/EVM Sepolia và nút chuyển sang phúc khảo (`extend UC-EVA-04`). |
| Luồng thay thế | A1. **Chứng chỉ số chưa kích hoạt**: Hệ thống vẫn hiển thị bảng điểm và nhận xét đã có nhưng ẩn phần mã QR công khai cho tới khi chứng chỉ ở trạng thái `ACTIVE`. |
| Luồng ngoại lệ | E1. **Chưa có bản ghi điểm hoặc kết quả công bố** *(bằng chứng mã nguồn)*: Giao diện hiển thị trạng thái chờ công bố điểm rõ ràng thay vì giá trị giả lập.<br>E2. **Hồ sơ thực tập B2B chưa gắn kết chứng chỉ** *(bằng chứng mã nguồn)*: Khối hiển thị chứng chỉ số và giao dịch Sepolia chỉ hiện đầy đủ khi đã có bản ghi `academic_credentials` kích hoạt cho hồ sơ tương ứng. |
| Quy tắc nghiệp vụ | `BR-G11-09` |
| Chức năng liên quan | `FN-G11-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/appeals_management.php, src/admin/export_results.php, src/dean/appeals.php, src/student/appeal_grade.php, src/student/results.php; Bảng CSDL: academic_assessment_records, academic_credentials; Kiểm thử: src/tests/test_document_qr.php, src/tests/test_evaluation_module.php, src/tests/test_grading_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EVA-04: Gửi đơn khiếu nại và phúc khảo kết quả đánh giá

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-04` |
| Tên nghiệp vụ | Gửi đơn khiếu nại và phúc khảo kết quả đánh giá |
| Mục tiêu | Cho phép Sinh viên gửi đơn khiếu nại hoặc đề nghị phúc khảo điểm đánh giá khóa luận/thực tập trong thời hạn quy định sau khi công bố kết quả. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên chọn chức năng gửi đơn phúc khảo tại `src/student/appeal_grade.php` từ màn hình kết quả đánh giá. |
| Tiền điều kiện | - Sinh viên đăng nhập vai trò `student` và sở hữu đăng ký đã có kết quả điểm công bố.
- Đang trong thời hạn cho phép nộp đơn phúc khảo và chưa có đơn đang chờ xử lý trùng lặp. |
| Hậu điều kiện | - **Thành công**: Đơn phúc khảo được lưu vào bảng `grade_appeals` ở trạng thái `pending` kèm lý do và minh chứng (nếu có), đồng thời tạm chặn cấp chứng chỉ hoàn tất cho tới khi giải quyết.
- **Thất bại**: Từ chối nếu quá hạn phúc khảo, thiếu lý do hoặc vi phạm quyền sở hữu bản ghi. |
| Luồng chính | 1. [Sinh viên] Truy cập `student/appeal_grade.php` -> Hệ thống: Kiểm tra quyền sở hữu bản ghi điểm và điều kiện thời hạn phúc khảo.
2. [Sinh viên] Nhập nội dung khiếu nại, điểm thành phần cần xem xét lại và gửi biểu mẫu kèm CSRF -> Hệ thống: Xác thực dữ liệu đầu vào.
3. [Hệ thống] Ghi bản ghi mới vào `grade_appeals` với trạng thái chờ xử lý và gửi thông báo tới Trưởng khoa/Giáo vụ khoa. |
| Luồng thay thế | A1. **Theo dõi tiến độ xử lý đơn**: Sinh viên xem lại trạng thái đơn phúc khảo (`pending`, `approved`, `rejected`) và kết luận giải quyết của Trưởng khoa. |
| Luồng ngoại lệ | E1. **Gửi đơn trùng lặp hoặc giả mạo mã đăng ký**: Hệ thống chặn gửi trùng và kiểm tra chặt `student_id = currentUser()` chống IDOR. |
| Quy tắc nghiệp vụ | `BR-G11-10`, `BR-G11-11` |
| Chức năng liên quan | `FN-G11-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/appeals_management.php, src/admin/export_results.php, src/dean/appeals.php, src/student/appeal_grade.php, src/student/results.php; Bảng CSDL: academic_assessment_records, academic_credentials; Kiểm thử: src/tests/test_document_qr.php, src/tests/test_evaluation_module.php, src/tests/test_grading_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EVA-05: Giải quyết đơn phúc khảo kết quả đánh giá

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-05` |
| Tên nghiệp vụ | Giải quyết đơn phúc khảo kết quả đánh giá |
| Mục tiêu | Cho phép Trưởng khoa xem xét, thẩm định và ra quyết định chính thức (`SCHOOL_AUTHORITATIVE`) chấp thuận hoặc từ chối đơn phúc khảo điểm của sinh viên. |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Giáo vụ khoa, Quản trị viên |
| Sự kiện kích hoạt | Trưởng khoa truy cập danh sách đơn phúc khảo chờ giải quyết tại `src/dean/appeals.php`. |
| Tiền điều kiện | - Phiên đăng nhập có vai trò `dean` cho hành động ra quyết định cuối (Giáo vụ khoa và Quản trị viên chỉ được theo dõi hàng đợi tại `admin/appeals_management.php`).
- Tồn tại đơn phúc khảo ở trạng thái `pending` trong bảng `grade_appeals`. |
| Hậu điều kiện | - **Thành công**: Quyết định phúc khảo, điểm điều chỉnh (nếu chấp thuận) và biên bản giải quyết được lưu chính tắc; nhật ký kiểm toán được ghi nhận và sinh viên nhận thông báo.
- **Thất bại**: Giữ nguyên trạng thái đơn nếu thiếu nội dung kết luận hoặc vượt thẩm quyền route. |
| Luồng chính | 1. [Trưởng khoa] Mở `dean/appeals.php` xem hồ sơ bài nộp, phiếu chấm gốc và nội dung đơn phúc khảo -> Hệ thống: Tải đầy đủ ngữ cảnh đánh giá của sinh viên.
2. [Trưởng khoa] Nhập kết luận thẩm định, quyết định giữ nguyên hay điều chỉnh điểm và xác nhận kèm CSRF -> Hệ thống: Kiểm tra thẩm quyền `dean` và tính hợp lệ thang điểm.
3. [Hệ thống] Cập nhật trạng thái `grade_appeals`, đồng bộ bảng điểm trong giao dịch nguyên tử nếu có điều chỉnh và ghi nhật ký kiểm toán. |
| Luồng thay thế | A1. **Theo dõi hàng đợi hành chính**: Giáo vụ khoa và Quản trị viên theo dõi danh sách đơn phúc khảo tại `admin/appeals_management.php` nhưng bị chặn thực hiện quyết định thay Trưởng khoa. |
| Luồng ngoại lệ | E1. **Từ chối vai trò không có thẩm quyền phê duyệt**: Các yêu cầu ra quyết định phúc khảo từ `secretary`, `it_admin`, `lecturer` bị chặn ở tầng kiểm soát truy cập. |
| Quy tắc nghiệp vụ | `BR-G11-10`, `BR-G11-11` |
| Chức năng liên quan | `FN-G11-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/appeals_management.php, src/admin/export_results.php, src/dean/appeals.php, src/student/appeal_grade.php, src/student/results.php; Bảng CSDL: academic_assessment_records, academic_credentials; Kiểm thử: src/tests/test_document_qr.php, src/tests/test_evaluation_module.php, src/tests/test_grading_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EVA-06: Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-06` |
| Tên nghiệp vụ | Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt |
| Mục tiêu | Thiết kế nhằm xử lý ngoại lệ điều chỉnh bảng điểm đã khóa (giảng viên gửi yêu cầu mở khóa có lý do; Trưởng khoa/Quản trị viên phê duyệt mở khóa kèm dấu vết kiểm toán hệ thống), nhưng hiện trạng toàn bộ hai luồng đều bị chặn thực thi do chính sách `POLICY_PENDING` / `OBJECT_SCOPE_DENIED`. |
| Tác nhân chính | Giảng viên, Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa |
| Sự kiện kích hoạt | Giảng viên mở màn hình xin mở khóa điểm để gửi lý do, hoặc Quản trị viên/Trưởng khoa mở màn hình quản lý yêu cầu mở khóa bảng điểm. |
| Tiền điều kiện | - Bảng điểm của hồ sơ đăng ký đang ở trạng thái đã chốt (`finalized`).<br>- Tác nhân đăng nhập vai trò tương ứng và gửi POST kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công (mục tiêu thiết kế)**: Tạo hoặc phê duyệt mở khóa bảng điểm kèm dấu vết kiểm toán.<br>- **Khi thất bại (hiện trạng thực thi web)**: Không tạo được yêu cầu hay mở khóa bảng điểm do rào chặn chính sách hợp nhất; trạng thái chốt điểm giữ nguyên. |
| Luồng chính | 1. [Giảng viên] Nhập lý do xin mở khóa bảng điểm và gửi POST → Hệ thống: Kiểm tra CSRF và vai trò, gọi cầu nối mở khóa và trả về lỗi chặn chính sách (`POLICY_PENDING`).<br>2. [Quản trị viên / Trưởng khoa] Mở màn hình quản lý mở khóa và thực hiện phê duyệt hoặc từ chối → Hệ thống: Gọi cầu nối duyệt mở khóa và trả về từ chối phạm vi đối tượng (`OBJECT_SCOPE_DENIED`) hoặc thông báo chưa hỗ trợ từ chối. |
| Luồng thay thế | A1. **Không có luồng thay thế hoạt động trên giao diện web**: Cả hai cơ chế hợp nhất và kế thừa đều bị ngắt kích hoạt ở cầu nối cho đến khi chính sách đánh giá được phê duyệt chính thức. |
| Luồng ngoại lệ | E1. **Chặn thực thi do `POLICY_PENDING` và `OBJECT_SCOPE_DENIED`** *(bằng chứng mã nguồn)*: Yêu cầu từ giảng viên bị chặn bởi `POLICY_PENDING`; duyệt từ quản trị bị chặn phạm vi đối tượng; nút từ chối chưa có luồng xử lý.<br>E2. **Thiếu bảng `unlock_requests` chuyên biệt và phân loại nhầm mô-đun** *(bằng chứng mã nguồn)*: Lược đồ chuẩn V3 không có bảng `unlock_requests` riêng (truy vấn thẳng sẽ lỗi SQL); danh mục chức năng cũ từng xếp nhầm hai trang này sang phân hệ Nộp bài. |
| Quy tắc nghiệp vụ | `BR-G11-08` |
| Chức năng liên quan | `FN-G11-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/unlock_requests.php, src/lecturer/approve_unlock.php, src/lecturer/request_unlock.php; Bảng CSDL: academic_assessment_records, audit_logs, registrations; Kiểm thử: src/tests/test_evaluation_module.php, src/tests/test_unified_grading.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-EVA-07: Nộp và xác minh chỉnh sửa luận văn sau bảo vệ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-07` |
| Tên nghiệp vụ | Nộp và xác minh chỉnh sửa luận văn sau bảo vệ |
| Mục tiêu | Cho phép sinh viên tải lên bản PDF chỉnh sửa luận văn theo yêu cầu hội đồng sau khi bảng điểm đã chốt và cho phép Quản trị viên/Trưởng khoa/Giáo vụ khoa xác minh đạt (`verified`), qua đó tự động kích hoạt bước xét hoàn tất đề tài. |
| Tác nhân chính | Sinh viên, Giảng viên, Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên mở cổng nộp bài để tải lên PDF chỉnh sửa sau bảo vệ, hoặc Cán bộ quản lý học vụ bấm xác minh đạt bản sửa trên trang hành chính. |
| Tiền điều kiện | - Sinh viên sở hữu hồ sơ có điểm đã chốt (`finalized`) và không bị chặn bởi khóa giai đoạn bảo vệ trên cổng nộp bài.<br>- Cán bộ xác minh thuộc nhóm vai trò `admin`, `dean`, `secretary`, `it_admin`; mọi POST đều kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Bản chỉnh sửa lưu tệp và chuyển `submitted`; sau khi xác minh đạt (`verified`), tự động chuyển sang quy trình xét hoàn tất đề tài nếu đủ điều kiện kèm theo.<br>- **Khi thất bại**: Giao dịch hoàn tác toàn bộ nếu thiếu điểm chốt, còn đơn phúc khảo chờ hoặc sai phân quyền. |
| Luồng chính | 1. [Sinh viên] Mở cổng nộp bài và tải lên PDF bản chỉnh sửa sau bảo vệ → Hệ thống: Kiểm tra rào khóa giai đoạn bảo vệ, `csrf_token`, trạng thái điểm chốt, lưu tệp và chuyển trạng thái `submitted`.<br>2. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Kích hoạt xác minh bản chỉnh sửa hậu bảo vệ trên trang hành chính → Hệ thống: Xác thực vai trò quản lý, cập nhật trạng thái `verified`.<br>3. [Hệ thống] Tự động kích hoạt quy trình xét hoàn tất đánh giá đề tài (`UC-EVA-09`) → Hệ thống: Kiểm tra đủ điều kiện (điểm chốt, hết phúc khảo chờ, hội đồng không hủy), hoàn tất đề tài và kích hoạt chuỗi Trust sau commit. |
| Luồng thay thế | A1. **Hồ sơ không yêu cầu chỉnh sửa sau bảo vệ**: Hồ sơ giữ mặc định `not_required`, được xét hoàn tất đề tài mà không cần tải lên tệp sửa.<br>A2. **Chuyển ngược trạng thái từ `verified` về `submitted`**: Quản trị viên bấm chuyển trạng thái lại trên trang hành chính (không kích hoạt hoàn tất). |
| Luồng ngoại lệ | E1. **Chặn nộp bản sửa do khóa giai đoạn bảo vệ hoặc chưa chốt điểm** *(bằng chứng mã nguồn)*: Sinh viên ở trạng thái đăng ký đang duyệt vào trang nộp bài bị chuyển hướng về lịch bảo vệ; nộp khi điểm chưa chốt bị chặn ở tầng Ứng dụng.<br>E2. **Chặn phân quyền hoặc hoàn tác khi còn phúc khảo chờ** *(bằng chứng mã nguồn)*: Sinh viên/giảng viên không có quyền xác minh; nếu còn đơn phúc khảo đang chờ, giao dịch hoàn tác toàn bộ.<br>E3. **Bỏ qua kiểm tra tệp khi chuyển thẳng trạng thái ở trang quản trị** *(bằng chứng mã nguồn)*: Nút chuyển trạng thái trực tiếp trên trang quản trị cho phép đánh dấu `verified` ngay cả khi hồ sơ từ `not_required` chưa hề có tệp đính kèm. |
| Quy tắc nghiệp vụ | `BR-G12-01`, `BR-G12-02`, `BR-G12-03` |
| Chức năng liên quan | `FN-G12-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/administration.php, src/student/submissions.php; Bảng CSDL: defenses, grade_appeals, grades; Kiểm thử: src/tests/test_evaluation_module.php, src/tests/test_qa0_thesis_e2e.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EVA-08: Nộp minh chứng hoàn thành sau bảo vệ (TP3)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-08` |
| Tên nghiệp vụ | Nộp minh chứng hoàn thành sau bảo vệ (TP3) |
| Mục tiêu | Cho phép sinh viên nộp đường dẫn hoặc tệp minh chứng thành phần TP3 trên cổng nộp bài đồ án hoặc nhật ký thực tập B2B và theo dõi trạng thái (`pending`), đồng thời ghi nhận khoảng trống chưa có giao diện duyệt TP3 cho Giảng viên/Quản trị. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Giảng viên |
| Sự kiện kích hoạt | Sinh viên truy cập cổng nộp bài hoặc nhật ký thực tập để gửi minh chứng hoàn thành TP3 hoặc xem lại trạng thái xử lý của minh chứng đã gửi. |
| Tiền điều kiện | - Sinh viên đăng nhập hợp lệ, sở hữu hồ sơ khóa luận hoặc thực tập doanh nghiệp và gửi kèm `csrf_token`.<br>- Người dùng không bị chặn bởi hàm khóa giai đoạn bảo vệ trên hai trang giao diện. |
| Hậu điều kiện | - **Khi thành công**: Đường dẫn minh chứng TP3 lưu vào hồ sơ tương ứng với trạng thái `pending`.<br>- **Khi thất bại**: Giao dịch hoàn tác khi đường dẫn rỗng, sai chủ sở hữu hoặc bị chuyển hướng do khóa giai đoạn bảo vệ. |
| Luồng chính | 1. [Sinh viên] Mở trang nộp bài hoặc nhật ký thực tập, nhập/tải minh chứng TP3 và gửi POST → Hệ thống: Kiểm tra khóa giai đoạn bảo vệ, CSRF, quyền sở hữu hồ sơ, lưu đường dẫn minh chứng và đặt trạng thái `pending`.<br>2. [Sinh viên] Mở lại trang để kiểm tra tiến trình minh chứng TP3 → Hệ thống: Hiển thị huy hiệu trạng thái chờ duyệt kèm đường dẫn minh chứng đã gửi. |
| Luồng thay thế | A1. **Rẽ nhánh bảng lưu cho thực tập B2B**: Khi sinh viên thuộc loại hình thực tập doanh nghiệp, ca sử dụng tự động cập nhật sang bảng `enterprise_internships` thay vì bảng `registrations`. |
| Luồng ngoại lệ | E1. **Đường dẫn rỗng, sai chủ sở hữu hoặc bị khóa giai đoạn bảo vệ** *(bằng chứng mã nguồn)*: Từ chối dữ liệu rỗng/IDOR hoặc chuyển hướng cưỡng bức về trang lịch bảo vệ nếu vướng khóa bảo vệ.<br>E2. **Thiếu hoàn toàn quy trình xét duyệt TP3 (`approve`/`reject`)** *(khoảng trống chức năng)*: Mã nguồn hiện chưa xây dựng giao diện hay Use Case duyệt TP3 cho Giảng viên, Quản trị hoặc Hội đồng nên minh chứng sau khi nộp dừng vĩnh viễn ở trạng thái `pending`. |
| Quy tắc nghiệp vụ | `BR-G12-04`, `BR-G12-05` |
| Chức năng liên quan | `FN-G12-02` |
| Bằng chứng triển khai | Mã nguồn: src/student/logbook.php, src/student/submissions.php; Bảng CSDL: enterprise_internships, grades, registrations; Kiểm thử: src/tests/test_evaluation_module.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-EVA-09: Xác nhận hoàn tất học vụ và kích hoạt cấp chứng nhận

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EVA-09` |
| Tên nghiệp vụ | Xác nhận hoàn tất học vụ và kích hoạt cấp chứng nhận |
| Mục tiêu | Khép kín vòng đời đồ án/thực tập bằng giao dịch thẩm định đồng bộ điều kiện (điểm chốt, hết phúc khảo, bảo vệ hợp lệ, hậu bảo vệ đạt; riêng B2B có phiếu khóa và điểm >= 5,0) để chuyển trạng thái `completed`, kích hoạt chuỗi Trust hậu kiểm (mở rộng hậu kiểm phát hành chứng chỉ số qua `UC-TRU-02 <<extend>> UC-EVA-09` theo nguyên tắc cô lập lỗi) và cho phép sinh viên in Giấy chứng nhận song ngữ kèm QR ngoại tuyến. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Giáo vụ khoa, Sinh viên |
| Sự kiện kích hoạt | Hệ thống kích hoạt xét hoàn tất khi cán bộ xác minh bản sửa hậu bảo vệ (`UC-EVA-06`), hoặc Sinh viên mở trang xem/in Giấy chứng nhận hoàn thành sau khi hồ sơ chuyển `completed`. |
| Tiền điều kiện | - Để hoàn tất học vụ: Bảng điểm `finalized`, không có đơn phúc khảo `pending`, hội đồng không hủy, hậu bảo vệ `verified`/`not_required`; nếu thực tập B2B phải có phiếu doanh nghiệp khóa và điểm >= 5,0.<br>- Để xem/in giấy chứng nhận: Sinh viên sở hữu hồ sơ đồng thời đạt `completed` và `finalized`. |
| Hậu điều kiện | - **Khi thành công**: Hồ sơ chuyển `completed` (khép chu trình học vụ và nạp sự kiện cho E-Profile Nhóm 13), chuỗi Trust chạy độc lập an toàn lỗi sau commit và sinh viên xem/in được giấy chứng nhận song ngữ.<br>- **Khi thất bại / Trust lỗi**: Nếu điều kiện học vụ thiếu thì hoàn tác sạch; nếu hạ tầng Trust chưa cấu hình/lỗi TSA thì sự kiện `completed` vẫn giữ nguyên vẹn an toàn. |
| Luồng chính | 1. [Quản trị viên / Hệ thống] Kích hoạt hoàn tất đánh giá cho hồ sơ đạt thẩm định → Hệ thống: Kiểm tra đủ điều kiện học vụ (điểm chốt, hết phúc khảo, bảo vệ/hậu bảo vệ đạt, điều kiện B2B >= 5,0), đồng bộ khóa hoàn tất hồ sơ và commit giao dịch.<br>2. [Hệ thống (hậu kiểm sau commit)] Gọi bộ điều hợp Trust (`include UC-TRU-02`, `UC-TRU-03`) → Hệ thống: Kiểm tra khóa cấu hình tin cậy, phát hành chứng chỉ số Ed25519 và dấu thời gian RFC 3161 TSA (bỏ qua an toàn lỗi nếu thiếu cấu hình hoặc TSA ngoại tuyến).<br>3. [Sinh viên] Truy cập trang Giấy chứng nhận hoàn thành → Hệ thống: Xác minh `completed` + `finalized`, xếp loại song ngữ, nạp trạng thái chứng chỉ số, sinh QR ngoại tuyến (nếu chứng chỉ `ACTIVE`) và hiển thị mẫu chứng nhận CTUT song ngữ Việt–Anh. |
| Luồng thay thế | A1. **Môi trường chưa cấu hình khóa tin cậy hoặc chứng chỉ chưa `ACTIVE`**: Giao dịch hoàn tất học vụ vẫn thành công bình thường; trang giấy chứng nhận hiển thị đầy đủ kết quả song ngữ nhưng ẩn khối mã QR công khai cho tới khi chứng chỉ được kích hoạt. |
| Luồng ngoại lệ | E1. **Chưa đủ điều kiện học vụ hoặc thực tập B2B dưới 5,0 điểm** *(bằng chứng mã nguồn)*: Giao dịch hoàn tất từ chối và hoàn tác nguyên trạng nếu điểm chưa chốt, còn phúc khảo chờ, B2B chưa khóa phiếu hoặc tổng điểm `< 5,0`.<br>E2. **Lỗi cấu hình hoặc kết nối hạ tầng Trust hậu kiểm** *(bằng chứng mã nguồn)*: Lỗi thiếu khóa Ed25519 hoặc mất kết nối TSA được cô lập an toàn sau commit, không bao giờ làm hỏng trạng thái `completed` của học vụ.<br>E3. **Thiếu nút hoàn tất trực tiếp cho hồ sơ `not_required`** *(khoảng trống chức năng)*: Trên giao diện web chưa có nút riêng để gọi thẳng bước hoàn tất cho hồ sơ không yêu cầu chỉnh sửa sau bảo vệ mà mới kích hoạt gián tiếp qua nút xác minh trên trang hành chính. |
| Quy tắc nghiệp vụ | `BR-G12-06`, `BR-G12-07`, `BR-G12-08`, `BR-G12-09` |
| Chức năng liên quan | `FN-G12-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/administration.php, src/student/completion-certificate.php, src/student/submissions.php; Bảng CSDL: academic_credentials, defenses, enterprise_evaluations; Kiểm thử: src/tests/test_baseline_inherited_successor.php, src/tests/test_document_qr.php, src/tests/test_domain_capability_repair.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |
