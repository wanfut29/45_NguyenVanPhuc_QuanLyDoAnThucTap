# DDSS — sổ tay điều hành tư vấn

Chọn khoa/đợt trong các phạm vi server đã cấp. Không so sánh quota giữa các cửa sổ hoặc policy không tương thích. Badge nguồn và status phải được đọc cùng số liệu; SYNTHETIC là dữ liệu kiểm thử. Khi lỗi/policy thiếu, bảng cũ bị xóa và giao diện không thay bằng số giả.

- **Tiến độ và căn cứ:** KPI sinh viên phân biệt tách hồ sơ đăng ký. Sáu stage cho tỷ lệ quan sát, mốc nguồn, deadline/timezone. Thiếu lịch sử là chưa có thời lượng, không phải 0 ngày; unfinished share không chứng minh nguyên nhân và cảnh báo không phải ML.
- **Tải và hội đồng:** Counts/ratios/weighted load chỉ có nghĩa trong scope/quota đã đối chiếu. Chưa xác minh không đồng nghĩa chưa quá quota. Dưới mức cấu hình không phải còn thời gian FTE. Đề xuất hội đồng do Core trả; đọc feasible/infeasible/undetermined, capacity deficit, COI, J và giới hạn local search. Không có nút phê duyệt hoặc điều chỉnh policy thực.
- **Tự khai và yêu cầu:** Coverage chỉ đối chiếu nhãn tự khai với yêu cầu; không chứng nhận năng lực. Thiếu tự khai không đủ kết luận người học thiếu kỹ năng. Exact taxonomy không phải semantic clustering.
- **What-if:** Nhập tham số giả định cho quota, eligibility, council_structure hoặc redistribution. Đọc snapshot, versions, baseline/simulated/delta, violations và dữ liệu thiếu. Điểm GPA riêng lẻ không quyết định đủ điều kiện chính thức. Kết quả chỉ tư vấn; Academic Core không bị ghi đổi.
- **Báo cáo và nguồn:** Tải JSON scoped. Export không ký báo cáo hoặc chứng nhận kiểm định; metadata NOT_PERFORMED / NOT_ASSERTED / NOT_CLAIMED. Verification ECDSA/JCS của registry production là một luồng khác.
- **Thực nghiệm synthetic:** Chỉ môi trường test có tab này. Số liệu/artifact có phiên bản được tách khỏi scope khoa; không lấy làm kết quả vận hành.

Dùng phím trái/phải hoặc Home/End để chuyển tab; focus có viền rõ. Bảng rộng cuộn trong vùng có nhãn/caption. Trên điện thoại bố cục một cột, không làm tràn trang. Source detail có thể mở để đối chiếu API. Khi đổi đợt, dữ liệu và kết quả mô phỏng cũ được xóa.

Chỉ tài khoản đã xác thực/phân quyền mới được API cho phép; mô phỏng cần CSRF. Không truyền actor/scope/approval giả vào request. Demo setup có chủ đích ghi test rows trước baseline, khác với DDSS read-only. Authentication có thể cập nhật users.last_login_at; báo cáo audit tách metadata này khỏi nội dung học vụ.

Xem [hướng dẫn demo](../demo/DDSS_DEMO_GUIDE.md), [dataset](../demo/DDSS_DEMO_DATASET.md) và [UI evidence](../demo/DDSS_ACADEMIC_UI_EVIDENCE.md). Real institutional policy/provisioning còn cần bằng chứng/phê duyệt có thẩm quyền; demo synthetic không đáp ứng điều kiện production.
