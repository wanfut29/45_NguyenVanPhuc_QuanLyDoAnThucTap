# Danh Mục Chức Năng Đầy Đủ (Function Catalog)

Tài liệu này hợp nhất danh mục toàn bộ các nhóm chức năng, chức năng chính và chức năng con được xác minh trực tiếp từ mã nguồn dự án Smart-Thesis (gồm 20 nhóm `G01`–`G20`, không trùng lặp theo cổng giao diện). Toàn bộ mô tả chi tiết gồm 19 mục cho từng chức năng nằm tại thư mục `functions/`.

## 1. Bảng tổng hợp theo 20 nhóm chức năng

| Mã nhóm | Tên nhóm chức năng | Tệp chi tiết | Số chức năng chính (`FN`) | Số chức năng con | Các trạng thái hiện diện |
|---|---|---|---:|---:|---|
| **G01** | Xác thực và Quản lý tài khoản | `functions/G01-auth-and-accounts.md` | 6 | 15 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G02** | Quản lý học vụ | `functions/G02-academic-management.md` | 6 | 15 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G03** | Quản lý đề tài | `functions/G03-topic-management.md` | 6 | 15 | Đã triển khai nhưng còn hạn chế |
| **G04** | Đăng ký và phân bổ đề tài | `functions/G04-registration-and-allocation.md` | 5 | 13 | Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G05** | Quản lý Thực tập Doanh nghiệp | `functions/G05-enterprise-internship.md` | 8 | 24 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G06** | Quản lý Đề cương | `functions/G06-outline-management.md` | 3 | 7 | Đã triển khai nhưng còn hạn chế |
| **G07** | Quản lý Tiến độ Thực hiện | `functions/G07-progress-tracking.md` | 4 | 10 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G08** | Quản lý Báo cáo và Sản phẩm | `functions/G08-submissions-and-artifacts.md` | 4 | 11 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G09** | Hỗ trợ hướng dẫn sinh viên | `functions/G09-supervision-support.md` | 3 | 10 | Đã triển khai nhưng còn hạn chế |
| **G10** | Quản lý hội đồng và lịch bảo vệ | `functions/G10-defense-and-scheduling.md` | 5 | 15 | Đã triển khai nhưng còn hạn chế |
| **G11** | Quản lý đánh giá và kết quả | `functions/G11-evaluation-and-appeals.md` | 5 | 14 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G12** | Quản lý sau bảo vệ | `functions/G12-post-defense-completion.md` | 3 | 7 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G13** | Hồ sơ học thuật điện tử (E-Profile) | `functions/G13-electronic-profile.md` | 4 | 13 | Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G14** | Trí tuệ nhân tạo – Academic Intelligence | `functions/G14-academic-intelligence.md` | 5 | 16 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G15** | Hệ hỗ trợ ra quyết định – DDSS | `functions/G15-ddss.md` | 6 | 15 | Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G16** | Xác thực học thuật và Blockchain | `functions/G16-trust-and-blockchain.md` | 6 | 18 | Đã triển khai nhưng còn hạn chế; Đã triển khai và có bằng chứng hoạt động |
| **G17** | Thông báo và nhắc nhở | `functions/G17-notifications-and-reminders.md` | 4 | 9 | Đã triển khai nhưng còn hạn chế |
| **G18** | Thống kê và báo cáo | `functions/G18-analytics-and-reporting.md` | 4 | 10 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G19** | Quản trị và vận hành | `functions/G19-admin-and-operations.md` | 5 | 13 | Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **G20** | Các chức năng bổ sung được phát hiện | `functions/G20-additional-discovered-functions.md` | 5 | 9 | Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm; Đang triển khai hoặc chưa hoàn chỉnh; Đã triển khai nhưng còn hạn chế |
| **TỔNG** | **20 Nhóm chức năng** | **20 tệp** | **97** | **259** | **Chuẩn 6 mức trạng thái** |

## 2. Danh mục chi tiết 97 chức năng chính và 259 chức năng con

### Nhóm 01: Xác thực và Quản lý tài khoản

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G01-01` | Đăng nhập nội bộ và quản lý phiên làm việc | `FN-G01-01.1` (FN-G01-01.1), `FN-G01-01.2` (FN-G01-01.2), `FN-G01-01.3` (FN-G01-01.3) | `UC-ID-01`, `UC-ID-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G01-02` | Đăng nhập và tự đăng ký tài khoản doanh nghiệp | `FN-G01-02.1` (FN-G01-02.1), `FN-G01-02.2` (FN-G01-02.2) | `UC-ID-06` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G01-03` | Đăng nhập liên kết Google SSO và xác thực reCAPTCHA | `FN-G01-03.1` (FN-G01-03.1), `FN-G01-03.2` (FN-G01-03.2), `FN-G01-03.3` (FN-G01-03.3) | `UC-ID-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G01-04` | Khôi phục và đặt lại mật khẩu | `FN-G01-04.1` (FN-G01-04.1), `FN-G01-04.2` (FN-G01-04.2) | `UC-ID-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G01-05` | Quản trị tài khoản người dùng và phân quyền RBAC | `FN-G01-05.1` (FN-G01-05.1), `FN-G01-05.2` (FN-G01-05.2), `FN-G01-05.3` (FN-G01-05.3) | `UC-ID-07` | Đã triển khai nhưng còn hạn chế |
| `FN-G01-06` | Quản lý hồ sơ cá nhân và đổi mật khẩu | `FN-G01-06.1` (FN-G01-06.1), `FN-G01-06.2` (FN-G01-06.2) | `UC-ID-05` | Đã triển khai nhưng còn hạn chế |

### Nhóm 02: Quản lý học vụ

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G02-01` | Thiết lập đợt đăng ký, học kỳ và mốc thời gian | `FN-G02-01.1` (FN-G02-01.1), `FN-G02-01.2` (FN-G02-01.2), `FN-G02-01.3` (FN-G02-01.3) | `UC-ACA-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G02-02` | Quản lý hồ sơ sinh viên và điều kiện tham gia khóa luận/thực tập | `FN-G02-02.1` (FN-G02-02.1), `FN-G02-02.2` (FN-G02-02.2), `FN-G02-02.3` (FN-G02-02.3) | `UC-ACA-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G02-03` | Quản lý giảng viên và định mức hướng dẫn | `FN-G02-03.1` (FN-G02-03.1), `FN-G02-03.2` (FN-G02-03.2) | `UC-ACA-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G02-04` | Xử lý yêu cầu ngoại lệ học vụ | `FN-G02-04.1` (FN-G02-04.1), `FN-G02-04.2` (FN-G02-04.2) | `UC-ACA-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G02-05` | Quản lý tài liệu, biểu mẫu và trình soạn thảo học vụ | `FN-G02-05.1` (FN-G02-05.1), `FN-G02-05.2` (FN-G02-05.2), `FN-G02-05.3` (FN-G02-05.3) | `UC-ACA-06` | Đã triển khai nhưng còn hạn chế |
| `FN-G02-06` | Đồng bộ dữ liệu đào tạo từ hệ thống ERP | `FN-G02-06.1` (FN-G02-06.1), `FN-G02-06.2` (FN-G02-06.2) | `UC-ACA-05` | Đang triển khai hoặc chưa hoàn chỉnh |

### Nhóm 03: Quản lý đề tài

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G03-01` | Tạo, chỉnh sửa, xóa đề tài và mở đợt đề tài | `FN-G03-01.1` (FN-G03-01.1), `FN-G03-01.2` (FN-G03-01.2), `FN-G03-01.3` (FN-G03-01.3), `FN-G03-01.4` (FN-G03-01.4) | `UC-TOP-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G03-02` | Sinh viên đề xuất đề tài | `FN-G03-02.1` (FN-G03-02.1), `FN-G03-02.2` (FN-G03-02.2) | `UC-TOP-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G03-03` | Tìm kiếm, lọc và xem danh mục đề tài | `FN-G03-03.1` (FN-G03-03.1), `FN-G03-03.2` (FN-G03-03.2), `FN-G03-03.3` (FN-G03-03.3) | `UC-TOP-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G03-04` | Kiểm duyệt và phê duyệt/từ chối đề tài hàng loạt | `FN-G03-04.1` (FN-G03-04.1), `FN-G03-04.2` (FN-G03-04.2) | `UC-TOP-05` | Đã triển khai nhưng còn hạn chế |
| `FN-G03-05` | Kiểm tra trùng lặp và phân tích chất lượng đề tài | `FN-G03-05.1` (FN-G03-05.1), `FN-G03-05.2` (FN-G03-05.2) | `UC-TOP-08` | Đã triển khai nhưng còn hạn chế |
| `FN-G03-06` | Yêu cầu và phê duyệt đổi đề tài / chuyển đề tài-giảng viên hướng dẫn | `FN-G03-06.1` (FN-G03-06.1), `FN-G03-06.2` (FN-G03-06.2) | `UC-TOP-06`, `UC-TOP-07` | Đã triển khai nhưng còn hạn chế |

### Nhóm 04: Đăng ký và phân bổ đề tài

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G04-01` | Đăng ký nguyện vọng và theo dõi trạng thái hồ sơ | `FN-G04-01.1` (FN-G04-01.1), `FN-G04-01.2` (FN-G04-01.2), `FN-G04-01.3` (FN-G04-01.3) | `UC-REG-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G04-02` | Giảng viên xét duyệt/từ chối hồ sơ đăng ký trực tiếp | `FN-G04-02.1` (FN-G04-02.1), `FN-G04-02.2` (FN-G04-02.2) | `UC-REG-03` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G04-03` | Giám sát đăng ký, ghi nhận bắt đầu đề tài, chuyển người hướng dẫn và kết thúc hướng dẫn | `FN-G04-03.1` (FN-G04-03.1), `FN-G04-03.2` (FN-G04-03.2), `FN-G04-03.3` (FN-G04-03.3), `FN-G04-03.4` (FN-G04-03.4) | `UC-REG-06` | Đã triển khai nhưng còn hạn chế |
| `FN-G04-04` | Phân bổ tự động theo thuật toán Gale–Shapley và xử lý trễ hạn | `FN-G04-04.1` (FN-G04-04.1), `FN-G04-04.2` (FN-G04-04.2) | `UC-REG-05` | Đã triển khai nhưng còn hạn chế |
| `FN-G04-05` | Yêu cầu và phê duyệt hủy đăng ký đề tài | `FN-G04-05.1` (FN-G04-05.1), `FN-G04-05.2` (FN-G04-05.2) | `UC-REG-04` | Đã triển khai nhưng còn hạn chế |

### Nhóm 05: Quản lý Thực tập Doanh nghiệp

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G05-01` | Quản trị, xác thực doanh nghiệp và gán nhân sự đại diện | `FN-G05-01.1` (FN-G05-01.1), `FN-G05-01.2` (FN-G05-01.2), `FN-G05-01.3` (FN-G05-01.3), `FN-G05-01.4` (FN-G05-01.4) | `UC-ENT-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G05-02` | Quản lý tin tuyển dụng và vị trí thực tập doanh nghiệp | `FN-G05-02.1` (FN-G05-02.1), `FN-G05-02.2` (FN-G05-02.2), `FN-G05-02.3` (FN-G05-02.3) | `UC-ENT-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G05-03` | Sinh viên ứng tuyển thực tập và doanh nghiệp xét duyệt hồ sơ | `FN-G05-03.1` (FN-G05-03.1), `FN-G05-03.2` (FN-G05-03.2), `FN-G05-03.3` (FN-G05-03.3) | `UC-ENT-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G05-04` | Quản lý, cấp phát và xác minh giấy giới thiệu thực tập | `FN-G05-04.1` (FN-G05-04.1), `FN-G05-04.2` (FN-G05-04.2), `FN-G05-04.3` (FN-G05-04.3), `FN-G05-04.4` (FN-G05-04.4) | `UC-REG-08`, `UC-OPS-09` | Đã triển khai nhưng còn hạn chế |
| `FN-G05-05` | Tiếp nhận sinh viên qua mã QR, điểm danh và giám sát thực tập | `FN-G05-05.1` (FN-G05-05.1), `FN-G05-05.2` (FN-G05-05.2), `FN-G05-05.3` (FN-G05-05.3) | `UC-ENT-04` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G05-06` | Chuyển đơn vị thực tập, phỏng vấn thôi việc và đình chỉ thực tập | `FN-G05-06.1` (FN-G05-06.1), `FN-G05-06.2` (FN-G05-06.2) | `UC-REG-07` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G05-07` | Đánh giá kết quả thực tập từ doanh nghiệp, con dấu và phản hồi chiều ngược | `FN-G05-07.1` (FN-G05-07.1), `FN-G05-07.2` (FN-G05-07.2), `FN-G05-07.3` (FN-G05-07.3) | `UC-ENT-06`, `UC-ENT-08` | Đã triển khai nhưng còn hạn chế |
| `FN-G05-08` | Gợi ý ứng viên thông minh cho doanh nghiệp (AI Talent Hunter) | `FN-G05-08.1` (FN-G05-08.1), `FN-G05-08.2` (FN-G05-08.2) | `UC-ENT-10` | Đang triển khai hoặc chưa hoàn chỉnh |

### Nhóm 06: Quản lý Đề cương

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G06-01` | Nộp đề cương chi tiết và cấp biên nhận nguyên tử | `FN-G06-01.1` (FN-G06-01.1), `FN-G06-01.2` (FN-G06-01.2), `FN-G06-01.3` (FN-G06-01.3) | `UC-SUB-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G06-02` | Quét tính toàn vẹn, phát hiện trùng lặp và tái quét đề cương | `FN-G06-02.1` (FN-G06-02.1), `FN-G06-02.2` (FN-G06-02.2) | `UC-SUB-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G06-03` | Giảng viên hướng dẫn và Trưởng khoa thẩm định đề cương | `FN-G06-03.1` (FN-G06-03.1), `FN-G06-03.2` (FN-G06-03.2) | `UC-SUB-03` | Đã triển khai nhưng còn hạn chế |

### Nhóm 07: Quản lý Tiến độ Thực hiện

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G07-01` | Khởi tạo khung tuần và sinh viên nộp nhật ký, báo cáo tiến độ tuần | `FN-G07-01.1` (FN-G07-01.1), `FN-G07-01.2` (FN-G07-01.2), `FN-G07-01.3` (FN-G07-01.3) | `UC-SUB-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G07-02` | Giảng viên và Mentor doanh nghiệp phản hồi, xác nhận nhật ký tuần | `FN-G07-02.1` (FN-G07-02.1), `FN-G07-02.2` (FN-G07-02.2), `FN-G07-02.3` (FN-G07-02.3) | `UC-SUB-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G07-03` | Nhắc nhở hạn nộp báo cáo tuần và tổng hợp nhật ký tự động | `FN-G07-03.1` (FN-G07-03.1), `FN-G07-03.2` (FN-G07-03.2) | `UC-SUB-08` | Đã triển khai nhưng còn hạn chế |
| `FN-G07-04` | Phân tích sức khỏe tiến độ thực hiện đồ án theo định hướng AI | `FN-G07-04.1` (FN-G07-04.1), `FN-G07-04.2` (FN-G07-04.2) | `UC-AI-04` | Đang triển khai hoặc chưa hoàn chỉnh |

### Nhóm 08: Quản lý Báo cáo và Sản phẩm

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G08-01` | Sinh viên nộp báo cáo và sản phẩm cuối kỳ | `FN-G08-01.1` (FN-G08-01.1), `FN-G08-01.2` (FN-G08-01.2), `FN-G08-01.3` (FN-G08-01.3) | `UC-SUB-05` | Đã triển khai nhưng còn hạn chế |
| `FN-G08-02` | Giảng viên thẩm định sản phẩm cuối và Quản trị xử lý ngoại lệ nộp muộn | `FN-G08-02.1` (FN-G08-02.1), `FN-G08-02.2` (FN-G08-02.2) | `UC-SUB-07` | Đã triển khai nhưng còn hạn chế |
| `FN-G08-03` | Lưu trữ, phân quyền và tải tệp an toàn qua Proxy | `FN-G08-03.1` (FN-G08-03.1), `FN-G08-03.2` (FN-G08-03.2), `FN-G08-03.3` (FN-G08-03.3) | `UC-SUB-09` | Đã triển khai nhưng còn hạn chế |
| `FN-G08-04` | Kiểm tra liêm chính mã nguồn và kiểm định tuân thủ sản phẩm cuối | `FN-G08-04.1` (FN-G08-04.1), `FN-G08-04.2` (FN-G08-04.2), `FN-G08-04.3` (FN-G08-04.3) | `UC-SUB-05` | Đang triển khai hoặc chưa hoàn chỉnh |

### Nhóm 09: Hỗ trợ hướng dẫn sinh viên

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G09-01` | Sinh viên gửi yêu cầu hỗ trợ, phản hồi giảng viên và leo thang ca hỗ trợ | `FN-G09-01.1` (FN-G09-01.1), `FN-G09-01.2` (FN-G09-01.2), `FN-G09-01.3` (FN-G09-01.3), `FN-G09-01.4` (FN-G09-01.4) | `UC-SUP-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G09-02` | Giảng viên tiếp nhận, phản hồi và giải trình trong quá trình hướng dẫn | `FN-G09-02.1` (FN-G09-02.1), `FN-G09-02.2` (FN-G09-02.2), `FN-G09-02.3` (FN-G09-02.3) | `UC-SUP-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G09-03` | Trưởng khoa điều phối và xử lý các ca hỗ trợ leo thang hoặc đặc biệt | `FN-G09-03.1` (FN-G09-03.1), `FN-G09-03.2` (FN-G09-03.2), `FN-G09-03.3` (FN-G09-03.3) | `UC-SUP-03` | Đã triển khai nhưng còn hạn chế |

### Nhóm 10: Quản lý hội đồng và lịch bảo vệ

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G10-01` | Kiểm tra điều kiện bảo vệ hành chính và xác nhận bản mềm hàng loạt | `FN-G10-01.1` (FN-G10-01.1), `FN-G10-01.2` (FN-G10-01.2), `FN-G10-01.3` (FN-G10-01.3) | `UC-DEF-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G10-02` | Thành lập hội đồng bảo vệ và Trưởng khoa thẩm định thành phần hội đồng | `FN-G10-02.1` (FN-G10-02.1), `FN-G10-02.2` (FN-G10-02.2), `FN-G10-02.3` (FN-G10-02.3) | `UC-DEF-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G10-03` | Lập lịch bảo vệ tự động và điều phối lịch bảo vệ thủ công | `FN-G10-03.1` (FN-G10-03.1), `FN-G10-03.2` (FN-G10-03.2), `FN-G10-03.3` (FN-G10-03.3) | `UC-DEF-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G10-04` | Trưởng khoa phê duyệt nghị quyết lịch bảo vệ và phát hành mã phê duyệt | `FN-G10-04.1` (FN-G10-04.1), `FN-G10-04.2` (FN-G10-04.2), `FN-G10-04.3` (FN-G10-04.3) | `UC-DEF-05` | Đã triển khai nhưng còn hạn chế |
| `FN-G10-05` | Công bố lịch bảo vệ và quản lý biên bản hội đồng | `FN-G10-05.1` (FN-G10-05.1), `FN-G10-05.2` (FN-G10-05.2), `FN-G10-05.3` (FN-G10-05.3) | `UC-DEF-06` | Đã triển khai nhưng còn hạn chế |

### Nhóm 11: Quản lý đánh giá và kết quả

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G11-01` | Nhập điểm, nhận xét và biểu mẫu chấm điểm đa nguồn | `FN-G11-01.1` (FN-G11-01.1), `FN-G11-01.2` (FN-G11-01.2), `FN-G11-01.3` (FN-G11-01.3) | `UC-EVA-01` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-02` | Ký số và xác minh phiếu đánh giá của doanh nghiệp | `FN-G11-02.1` (FN-G11-02.1), `FN-G11-02.2` (FN-G11-02.2) | `UC-ENT-06` | Đã triển khai nhưng còn hạn chế |
| `FN-G11-03` | Tổng hợp điểm, chốt khóa điểm chính thức và xử lý vi phạm kỷ luật học thuật | `FN-G11-03.1` (FN-G11-03.1), `FN-G11-03.2` (FN-G11-03.2), `FN-G11-03.3` (FN-G11-03.3) | `UC-EVA-02` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-04` | Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt | `FN-G11-04.1` (FN-G11-04.1), `FN-G11-04.2` (FN-G11-04.2) | `UC-EVA-07` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G11-05` | Xem kết quả học tập và khiếu nại phúc khảo điểm | `FN-G11-05.1` (FN-G11-05.1), `FN-G11-05.2` (FN-G11-05.2), `FN-G11-05.3` (FN-G11-05.3), `FN-G11-05.4` (FN-G11-05.4) | `UC-EVA-03`, `UC-EVA-04` | Đã triển khai nhưng còn hạn chế |

### Nhóm 12: Quản lý sau bảo vệ

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G12-01` | Nộp bản chỉnh sửa luận văn sau bảo vệ và xác minh của Giảng viên/Hội đồng/Quản trị | `FN-G12-01.1` (FN-G12-01.1), `FN-G12-01.2` (FN-G12-01.2) | `UC-EVA-06` | Đã triển khai nhưng còn hạn chế |
| `FN-G12-02` | Nộp minh chứng hoàn thành sau bảo vệ TP3 | `FN-G12-02.1` (FN-G12-02.1), `FN-G12-02.2` (FN-G12-02.2) | `UC-EVA-08` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G12-03` | Hoàn tất đánh giá đồ án/khóa luận, kích hoạt chuỗi tin cậy hậu kiểm và cấp giấy chứng nhận hoàn thành | `FN-G12-03.1` (FN-G12-03.1), `FN-G12-03.2` (FN-G12-03.2), `FN-G12-03.3` (FN-G12-03.3) | `UC-EVA-09` | Đã triển khai và có bằng chứng hoạt động |

### Nhóm 13: Hồ sơ học thuật điện tử (E-Profile)

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G13-01` | Tổng hợp mô hình đọc Hồ sơ học thuật điện tử theo phạm vi phân quyền | `FN-G13-01.1` (FN-G13-01.1), `FN-G13-01.2` (FN-G13-01.2), `FN-G13-01.3` (FN-G13-01.3) | `UC-EPR-01` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G13-02` | Tra cứu, hiển thị và xuất bản in Hồ sơ học thuật điện tử đa vai trò | `FN-G13-02.1` (FN-G13-02.1), `FN-G13-02.2` (FN-G13-02.2), `FN-G13-02.3` (FN-G13-02.3), `FN-G13-02.4` (FN-G13-02.4) | `UC-EPR-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G13-03` | Xác thực công khai Hồ sơ học thuật điện tử và Quản lý chứng nhận hoàn tất học thuật | `FN-G13-03.1` (FN-G13-03.1), `FN-G13-03.2` (FN-G13-03.2), `FN-G13-03.3` (FN-G13-03.3) | `UC-EPR-02` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G13-04` | Quản trị ranh giới Hồ sơ cá nhân người học và Cơ chế chia sẻ ứng viên tự nguyện (Opt-in) | `FN-G13-04.1` (FN-G13-04.1), `FN-G13-04.2` (FN-G13-04.2), `FN-G13-04.3` (FN-G13-04.3) | `UC-EPR-03` | Đã triển khai nhưng còn hạn chế |

### Nhóm 14: Trí tuệ nhân tạo – Academic Intelligence

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G14-01` | Khử thông tin định danh cá nhân (PII), tạo Text Embedding và lập chỉ mục kho vector Qdrant | `FN-G14-01.1` (FN-G14-01.1), `FN-G14-01.2` (FN-G14-01.2), `FN-G14-01.3` (FN-G14-01.3), `FN-G14-01.4` (FN-G14-01.4) | `UC-AI-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G14-02` | Tìm kiếm ngữ nghĩa và truy hồi lai (Hybrid Lexical-Semantic) đề tài có kiểm soát phạm vi quyền | `FN-G14-02.1` (FN-G14-02.1), `FN-G14-02.2` (FN-G14-02.2), `FN-G14-02.3` (FN-G14-02.3), `FN-G14-02.4` (FN-G14-02.4) | `UC-AI-02` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G14-03` | Gợi ý đề tài, phân tích độ phù hợp năng lực và khuyến nghị ghép cặp hướng dẫn | `FN-G14-03.1` (FN-G14-03.1), `FN-G14-03.2` (FN-G14-03.2), `FN-G14-03.3` (FN-G14-03.3) | `UC-AI-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G14-04` | Phân tích sức khỏe tiến độ thực hiện và nhận diện tín hiệu rủi ro học thuật | `FN-G14-04.1` (FN-G14-04.1), `FN-G14-04.2` (FN-G14-04.2), `FN-G14-04.3` (FN-G14-04.3) | `UC-AI-04` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G14-05` | Thu thập phản hồi người dùng đối với gợi ý AI và ghi nhận telemetry hiệu năng – chi phí | `FN-G14-05.1` (FN-G14-05.1), `FN-G14-05.2` (FN-G14-05.2) | `UC-AI-03` | Đã triển khai nhưng còn hạn chế |

### Nhóm 15: Hệ hỗ trợ ra quyết định – DDSS

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G15-01` | Khởi tạo ngữ cảnh quản trị và đọc ảnh chụp dữ liệu (Snapshot) cô lập nhất quán | `FN-G15-01.1` (FN-G15-01.1), `FN-G15-01.2` (FN-G15-01.2), `FN-G15-01.3` (FN-G15-01.3) | `UC-DDS-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G15-02` | Phân tích phễu tiến độ thực hiện và cảnh báo sớm trễ hạn học vụ | `FN-G15-02.1` (FN-G15-02.1), `FN-G15-02.2` (FN-G15-02.2) | `UC-DDS-02` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G15-03` | Phân tích tải hướng dẫn và giải quyết ưu tiên định mức theo chính sách có phiên bản | `FN-G15-03.1` (FN-G15-03.1), `FN-G15-03.2` (FN-G15-03.2), `FN-G15-03.3` (FN-G15-03.3) | `UC-DDS-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G15-04` | Tối ưu hóa phân công hội đồng bảo vệ hỗ trợ quyết định | `FN-G15-04.1` (FN-G15-04.1), `FN-G15-04.2` (FN-G15-04.2) | `UC-DDS-03` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G15-05` | Phân tích khoảng trống kỹ năng tự khai báo và đã rà soát | `FN-G15-05.1` (FN-G15-05.1), `FN-G15-05.2` (FN-G15-05.2) | `UC-DDS-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G15-06` | Mô phỏng kịch bản What-If, xuất báo cáo DDSS và giao diện bảng điều hành quản trị | `FN-G15-06.1` (FN-G15-06.1), `FN-G15-06.2` (FN-G15-06.2), `FN-G15-06.3` (FN-G15-06.3) | `UC-DDS-05` | Đã triển khai nhưng còn hạn chế |

### Nhóm 16: Xác thực học thuật và Blockchain

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G16-01` | Chuẩn hóa JSON chính tắc (RFC 8785 JCS) và ký số sự kiện/chứng chỉ học thuật | `FN-G16-01.1` (FN-G16-01.1), `FN-G16-01.2` (FN-G16-01.2), `FN-G16-01.3` (FN-G16-01.3) | `UC-TRU-01` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G16-02` | Cấp phát và xác minh dấu thời gian tin cậy chuẩn RFC 3161 (TSA) | `FN-G16-02.1` (FN-G16-02.1), `FN-G16-02.2` (FN-G16-02.2), `FN-G16-02.3` (FN-G16-02.3) | `UC-TRU-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G16-03` | Phát hành, kích hoạt và quản trị vòng đời chứng chỉ học thuật số | `FN-G16-03.1` (FN-G16-03.1), `FN-G16-03.2` (FN-G16-03.2), `FN-G16-03.3` (FN-G16-03.3) | `UC-TRU-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G16-04` | Gộp lô cây nhị phân Merkle và neo gốc bằng chứng lên mạng EVM (Ganache / Ethereum Sepolia) | `FN-G16-04.1` (FN-G16-04.1), `FN-G16-04.2` (FN-G16-04.2), `FN-G16-04.3` (FN-G16-04.3) | `UC-TRU-03` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G16-05` | Xuất gói bằng chứng di động (Portable Proof V1) và cổng xác thực công khai độc lập qua trình duyệt | `FN-G16-05.1` (FN-G16-05.1), `FN-G16-05.2` (FN-G16-05.2), `FN-G16-05.3` (FN-G16-05.3) | `UC-TRU-04` | Đã triển khai và có bằng chứng hoạt động |
| `FN-G16-06` | Sổ cái ghi nhận dấu vân tay bản quyền và chứng nhận sở hữu trí tuệ không mang tính DRM | `FN-G16-06.1` (FN-G16-06.1), `FN-G16-06.2` (FN-G16-06.2), `FN-G16-06.3` (FN-G16-06.3) | `UC-TRU-05` | Đã triển khai nhưng còn hạn chế |

### Nhóm 17: Thông báo và nhắc nhở

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G17-01` | Trung tâm thông báo trong ứng dụng và đồng bộ thời gian thực | `FN-G17-01.1` (FN-G17-01.1), `FN-G17-01.2` (FN-G17-01.2), `FN-G17-01.3` (FN-G17-01.3) | `UC-OPS-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G17-02` | Phát hành thông báo chung toàn khoa và theo đợt | Chức năng đơn nhất (không phân rã con) | `UC-OPS-02` | Đã triển khai nhưng còn hạn chế |
| `FN-G17-03` | Hàng đợi email bất đồng bộ và gửi thư điện tử SMTP | `FN-G17-03.1` (FN-G17-03.1), `FN-G17-03.2` (FN-G17-03.2), `FN-G17-03.3` (FN-G17-03.3) | `UC-OPS-10` | Đã triển khai nhưng còn hạn chế |
| `FN-G17-04` | Nhắc nhở hạn mốc học vụ và báo cáo tuần định kỳ | `FN-G17-04.1` (FN-G17-04.1), `FN-G17-04.2` (FN-G17-04.2), `FN-G17-04.3` (FN-G17-04.3) | `UC-OPS-10` | Đã triển khai nhưng còn hạn chế |

### Nhóm 18: Thống kê và báo cáo

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G18-01` | Bảng điều khiển tổng quan theo vai trò và tự làm mới dữ liệu | `FN-G18-01.1` (FN-G18-01.1), `FN-G18-01.2` (FN-G18-01.2), `FN-G18-01.3` (FN-G18-01.3), `FN-G18-01.4` (FN-G18-01.4) | `UC-OPS-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G18-02` | Phân tích chỉ số học vụ KPI và tỷ lệ hoàn thành | Chức năng đơn nhất (không phân rã con) | `UC-OPS-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G18-03` | Trung tâm xuất báo cáo bảng biểu Excel, CSV và hồ sơ sinh viên | `FN-G18-03.1` (FN-G18-03.1), `FN-G18-03.2` (FN-G18-03.2), `FN-G18-03.3` (FN-G18-03.3) | `UC-OPS-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G18-04` | Xuất biểu mẫu quy chế BM22, báo cáo tổng hợp đợt và nén hàng loạt ZIP/PDF | `FN-G18-04.1` (FN-G18-04.1), `FN-G18-04.2` (FN-G18-04.2), `FN-G18-04.3` (FN-G18-04.3) | `UC-OPS-01` | Đang triển khai hoặc chưa hoàn chỉnh |

### Nhóm 19: Quản trị và vận hành

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G19-01` | Quản trị cấu hình hệ thống, biến môi trường và bàn giao hồ sơ hành chính | `FN-G19-01.1` (FN-G19-01.1), `FN-G19-01.2` (FN-G19-01.2), `FN-G19-01.3` (FN-G19-01.3) | `UC-OPS-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G19-02` | Nhật ký kiểm toán hệ thống, log vận hành và nhật ký két bảo mật | `FN-G19-02.1` (FN-G19-02.1), `FN-G19-02.2` (FN-G19-02.2), `FN-G19-02.3` (FN-G19-02.3) | `UC-OPS-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G19-03` | Chẩn đoán toàn vẹn cơ sở dữ liệu, dữ liệu mồ côi và bảng điều khiển rà soát đạo văn | `FN-G19-03.1` (FN-G19-03.1), `FN-G19-03.2` (FN-G19-03.2) | `UC-OPS-03` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G19-04` | Giám sát sức khỏe hệ thống Health Check | `FN-G19-04.1` (FN-G19-04.1), `FN-G19-04.2` (FN-G19-04.2) | `UC-OPS-06` | Đã triển khai nhưng còn hạn chế |
| `FN-G19-05` | Tiện ích sao lưu, khôi phục cơ sở dữ liệu và cơ chế bảo vệ thao tác phá hủy | `FN-G19-05.1` (FN-G19-05.1), `FN-G19-05.2` (FN-G19-05.2), `FN-G19-05.3` (FN-G19-05.3) | `UC-OPS-07` | Đã triển khai nhưng còn hạn chế |

### Nhóm 20: Các chức năng bổ sung được phát hiện

| Mã chức năng | Tên chức năng chính | Mã chức năng con | Use Case liên kết | Trạng thái triển khai |
|---|---|---|---|---|
| `FN-G20-01` | Quản lý thành tích nghiên cứu khoa học của sinh viên (TP2) | `FN-G20-01.1` (FN-G20-01.1), `FN-G20-01.2` (FN-G20-01.2) | `UC-EXT-01` | Đã triển khai nhưng còn hạn chế |
| `FN-G20-02` | Lưu trữ phỏng vấn và lý do rời đơn vị thực tập | Chức năng đơn nhất (không phân rã con) | `UC-EXT-02` | Đang triển khai hoặc chưa hoàn chỉnh |
| `FN-G20-03` | Cổng thông tin công khai và giới thiệu hệ thống | `FN-G20-03.1` (FN-G20-03.1), `FN-G20-03.2` (FN-G20-03.2) | `UC-EXT-03` | Đã triển khai nhưng còn hạn chế |
| `FN-G20-04` | Tìm kiếm toàn cục đa thực thể và điều hướng SPA phía máy khách | `FN-G20-04.1` (FN-G20-04.1), `FN-G20-04.2` (FN-G20-04.2) | `UC-OPS-04` | Đã triển khai nhưng còn hạn chế |
| `FN-G20-05` | Công cụ nền hỗ trợ phát triển, mô phỏng ERP, gieo dữ liệu và đánh giá hiệu năng nội bộ | `FN-G20-05.1` (FN-G20-05.1), `FN-G20-05.2` (FN-G20-05.2), `FN-G20-05.3` (FN-G20-05.3) | `UC-EXT-03` | Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm |
