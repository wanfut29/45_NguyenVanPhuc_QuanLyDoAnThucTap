# DDSS Academic — hướng dẫn trình diễn synthetic (7–10 phút)

Dùng hướng dẫn tương đương hiện hữu này thay vì tạo thêm DDSS_ACADEMIC_DEMO.md. Chỉ trình diễn trên local isolated synthetic joint runtime. Mọi con số lấy từ API hoặc artifact Core có phiên bản; không có dữ liệu khoa thật hoặc phê duyệt quy chế thật.

## Chuẩn bị

1. Dùng joint checkout đã nghiệm thu; đối chiếu exact HEAD với execution manifest. URL: `http://127.0.0.1:18086/dean/dashboard.php`.
2. PHP container `ddss-academic-joint-php`, DB test hostname `st04f-mysql`, database `st_cert_grading_20261017_defense01`, APP_ENV=test. Các tài khoản synthetic được lưu riêng ở `/task-evidence/accounts.json`; thông tin đăng nhập không được đóng gói vào báo cáo.
3. Chạy CLI profile rồi đăng nhập Dean synthetic. Từ Windows có thể gọi:

```powershell
wsl.exe -d Ubuntu-24.04 -- docker exec -w /var/www/html ddss-academic-joint-php php tests/ddss_academic_demo.php balanced
```

CLI chỉ cho test database/hostname đã định và registry VERIFIED_SYNTHETIC. Setup thêm test rows trong transaction, từ chối ID collision, không tạo schema. Hai lecturer synthetic có password disabled. Setup phải hoàn tất trước baseline digest. Không gọi script này trên DB thật.

## Chín điểm trình diễn

| Bước | Thao tác | Giải thích đúng |
|---|---|---|
| 1. Funnel | Tab Tiến độ và căn cứ | Hai sinh viên phân biệt, ba hồ sơ trong profile balanced; sáu stage; lịch sử thiếu không thành 0 ngày. Đọc deadline/timezone và nguồn mốc. Phần chưa hoàn thành không chứng minh nguyên nhân tắc nghẽn; cảnh báo không phải ML |
| 2. Workload | Tab Tải và hội đồng | So sánh số lượt, capacity_delta, variance và tỷ lệ quota của cùng khoa/đợt. Mở chi tiết nguồn khi cần. Dưới mức cấu hình không chứng minh còn thời gian FTE |
| 3. Feasible balance | Profile balanced, mã hồ sơ 1, Xem đề xuất | API/Core trả phương án và J trước/sau (fixture hiện tại 10 → 8). Hai J đều gồm tải có sẵn cộng phân công đề xuất. Cân bằng local, không tối ưu toàn cục |
| 4. Infeasible | CLI profile infeasible, bấm đề xuất lại | Hiển thị bất khả thi đã chứng minh, capacity deficit và danh sách đề xuất rỗng. Không gọi đây là phân công thành công |
| 5. Search limit | Tab Thực nghiệm synthetic, chọn mẫu ngân sách | Core preview truncated có budget 1, feasible=null và UNDETERMINED. Đây là artifact đã tính sẵn ngoài bộ lọc khoa, không phải một lần tìm kiếm live |
| 6. COI | CLI profile unknown_coi, tab Tải, đề xuất hồ sơ 1 | NOT_VERIFIABLE; khả thi theo ràng buộc cấu hình không có nghĩa COI_FREE. Profile conflict_coi minh họa conflict đã xác nhận |
| 7. Skills | Trả profile balanced, tab Tự khai và yêu cầu | Coverage từ tự khai; VERIFIED_UNAVAILABLE khi thiếu bằng chứng năng lực; thiếu tự khai không chứng minh thiếu năng lực. Nhóm exact taxonomy không phải semantic clustering |
| 8. What-if | Tab What-if; thử eligibility GPA 2.5, quota, council_structure hồ sơ 1, redistribution GV201 và nhập sức chứa giả định | Đọc baseline/simulated/delta, version, tham số, snapshot, constraint violations và relative delta nullable. GPA riêng lẻ không phải phê duyệt đủ điều kiện; không ghi phân công/quota chính thức |
| 9. Export | Tab Báo cáo và nguồn, tải JSON | Đọc NOT_PERFORMED / NOT_ASSERTED / NOT_CLAIMED. Thao tác không ký báo cáo hoặc chứng nhận kiểm định |

Đổi profile bằng cùng lệnh CLI ở trên với `infeasible`, `unknown_coi`, `conflict_coi`, `unknown_quota`, `missing_policy`, `expired_policy`, `conflicting_policy`. Nhấn làm mới/tab lại sau khi đổi. Không cung cấp profile selector, approval hay optimization flag qua API client.

Với unknown_quota: trạng thái chưa xác minh, không có quota-percentage bar giả hoặc giá trị unknown thành 0. Với policy thiếu/hết hiệu lực/xung đột: lỗi rõ, không giữ bảng cũ. Hồ sơ internship 2 không được dựng thesis council; lựa chọn mixed 1,2 yêu cầu policy riêng. Hồ sơ 4 ngoài scope bị 403.

Kết thúc bằng `tests/ddss_academic_demo.php baseline` để khôi phục đúng bytes registry ban đầu. Fixture rows vẫn là test rows trong DB riêng; không có tác động DB thật. Browser journeys tự restore trong finally.

## Đối chiếu và giới hạn

Lấy API/Core làm chuẩn, không thuộc số liệu screenshot. Những số ví dụ ở đây thuộc fixture cụ thể, không phải chỉ tiêu trường. Các comparison benchmark 36 dòng từ A có source CSV/hash; số đo trên synthetic, không suy ra tác động thực tế. Tab research chỉ có APP_ENV=test và không fallback cho API lỗi. Qdrant/embedding chưa cấu hình; duration lịch sử và năng lực xác minh chưa có. Policy institution/source/provisioning thật vẫn bị chặn bởi governance trước đó.

Xem [UI evidence](DDSS_ACADEMIC_UI_EVIDENCE.md), [dataset](DDSS_DEMO_DATASET.md) và [manual](../user_manual/DDSS_EXECUTIVE_MANUAL.md). Exact final SHA, từng suite, digest và ảnh cuối được ghi ở Windows delivery index; ảnh screenshot trong Git từ B trước được giữ như lịch sử.
