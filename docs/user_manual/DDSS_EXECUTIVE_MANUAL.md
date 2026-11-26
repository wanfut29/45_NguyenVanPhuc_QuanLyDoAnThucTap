# DDSS — Hướng dẫn sử dụng bản tích hợp

DDSS hỗ trợ tham khảo. Academic Core giữ thẩm quyền học vụ; mô phỏng không cập nhật quyết định chính thức.

1. Đăng nhập tài khoản Dean và mở trang dashboard hiện có.
2. Chọn khoa/đợt trong danh sách được phép. Không có registry thì màn hình báo UNAVAILABLE.
3. Xem phễu sáu nhóm chỉ số. Đây không phải một chuỗi bắt buộc áp dụng đồng thời cho mọi loại hình. Học vụ thực tập có phạm vi riêng.
4. Xem tải giảng viên. Số lượng vẫn có thể hiện khi thiếu policy; điểm tải/quá tải chưa biết phải để trống, không coi là 0.
5. Nhập mã hồ sơ trong phạm vi để xem đề xuất hội đồng. Thiếu quy định/nguồn ứng viên sẽ có POLICY_REQUIRED. Đề xuất không phải phân công chính thức.
6. Xem skill gap khi đã có taxonomy được duyệt. Kỹ năng là SELF_DECLARED; phân bố theo taxonomy không phải semantic clustering.
7. Chọn một trong bốn mô phỏng, nhập giá trị giả định và so sánh baseline, simulated, delta cùng giải thích. Điều kiện GPA không thay thế toàn bộ điều kiện dự bảo vệ.
8. Tải báo cáo JSON có nhãn nguồn, snapshot, phạm vi và giới hạn. Báo cáo không phải chứng nhận kiểm định, chữ ký trường hay bằng chứng đã xác minh blockchain.

Nguồn VERIFIED_SYNTHETIC dùng để kiểm thử/demo, không phản ánh kết quả thật của trường.
Snapshot ghi thời điểm trích xuất/tính toán; không cam kết mọi bản ghi được cập nhật cùng thời điểm.
Các nguồn chưa được duyệt không được tự đổi thành VERIFIED_INSTITUTIONAL.

Khi chuyển khoa/đợt, dữ liệu cũ được xóa trước khi tải phạm vi mới. Lỗi dịch vụ và thiếu policy hiện rõ; không có fallback sang dữ liệu giả.
