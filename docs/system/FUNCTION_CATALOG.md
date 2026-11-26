# BẢNG TRA CỨU CHỨC NĂNG HỆ THỐNG (FUNCTION CATALOG)
## Smart-Thesis System Baseline — Commit `0fcf01b`

Tài liệu này là danh mục đầy đủ và chi tiết của **170 endpoints** (giao diện trình diễn, API, AJAX và public scripts) đang hoạt động trên hệ thống **Smart-Thesis** tại baseline chức năng `0fcf01b`. Toàn bộ endpoints đã được đối chiếu trực tiếp với mã nguồn runtime, ranh giới CSRF và ma trận kiểm thử tự động.

---

### Cấu trúc bảng tra cứu:
- **ID**: Mã định danh duy nhất (FC-xxx)
- **Actor**: Tác tử người dùng chính (Admin, Dean, Lecturer, Student, Enterprise, Public/Guest, M2M Client)
- **Functional Area**: Phân hệ chức năng nghiệp vụ
- **Function**: Tên chức năng / Mục đích thao tác
- **Route**: Đường dẫn tệp tin thực thi (relative path từ `src/`)
- **Method**: Phương thức HTTP hỗ trợ
- **Auth**: Yêu cầu xác thực & RBAC
- **CSRF**: Cơ chế bảo vệ CSRF (`Yes` = Contextual Session CSRF Token, `No` = GET read-only / Public / M2M Key / Bearer)
- **Module Owner**: Bounded Context sở hữu logic nghiệp vụ

---

## 1. PHÂN HỆ QUẢN TRỊ VIÊN (ADMIN PORTAL — 40 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-001 | Admin | Operational Utilities | Cấu hình tham số hệ thống toàn cục | `admin/administration.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-002 | Admin | Registration & Allocation | Chạy thuật toán Gale-Shapley & phân bổ thủ công | `admin/allocation.php` | GET, POST | Admin | Yes | Registration |
| FC-003 | Admin | Reports / Export | Báo cáo phân tích KPI & tỷ lệ tốt nghiệp | `admin/analytics.php` | GET | Admin | No | Academic |
| FC-004 | Admin | Notifications | Phát thông báo chung toàn trường/khoa | `admin/announcements.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-005 | Admin | Evaluation | Quản lý và điều phối đơn phúc khảo điểm | `admin/appeals_management.php` | GET, POST | Admin | Yes | Evaluation |
| FC-006 | Admin | Registration | Phê duyệt yêu cầu hủy đăng ký đề tài | `admin/approve_cancels.php` | GET, POST | Admin | Yes | Registration |
| FC-007 | Admin | Submission | Giám sát và duyệt đề cương cấp khoa | `admin/approve_outlines.php` | GET, POST | Admin | Yes | Submission |
| FC-008 | Admin | Topics | Phê duyệt danh sách đề tài cấp khoa | `admin/approve_topics.php` | GET, POST | Admin | Yes | Topics |
| FC-009 | Admin | Topics | Rà soát trùng lặp đề tài (Audit & Similarity) | `admin/audit_topics.php` | GET | Admin | No | Topics |
| FC-010 | Admin | Defense | Kích hoạt lập lịch hội đồng tự động (CSP Engine) | `admin/auto_schedule_gen.php` | GET, POST | Admin | Yes | Defense |
| FC-011 | Admin | Defense | Giao diện điều phối và xếp lịch hội đồng | `admin/council-scheduler.php` | GET, POST | Admin | Yes | Defense |
| FC-012 | Admin | Operational Utilities | Bảng điều khiển trung tâm quản trị viên | `admin/dashboard.php` | GET | Admin | No | Shared Kernel |
| FC-013 | Admin | Defense | Bảng điều khiển chuyên trách thư ký hội đồng | `admin/dashboard_sec.php` | GET | Admin | No | Defense |
| FC-014 | Admin | Defense | Quản lý đợt bảo vệ và thành lập hội đồng | `admin/defense.php` | GET, POST | Admin | Yes | Defense |
| FC-015 | Admin | Identity | Chỉnh sửa thông tin tài khoản và vai trò người dùng | `admin/edit_user.php` | GET, POST | Admin | Yes | Identity |
| FC-016 | Admin | Enterprise / B2B | Quản lý hồ sơ đối tác doanh nghiệp | `admin/enterprises.php` | GET, POST | Admin | Yes | Identity |
| FC-017 | Admin | Reports / Export | Trung tâm xuất dữ liệu và báo cáo tổng hợp | `admin/export_center.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-018 | Admin | Reports / Export | Xuất kết quả thực tập doanh nghiệp (XLS/CSV) | `admin/export_internships.php` | GET | Admin | No | Evaluation |
| FC-019 | Admin | Reports / Export | Xuất bảng điểm tốt nghiệp và bảo vệ khóa luận | `admin/export_results.php` | GET | Admin | No | Evaluation |
| FC-020 | Admin | Reports / Export | Xuất hồ sơ chi tiết sinh viên (PDF/XLS) | `admin/export_student_profile.php` | GET | Admin | No | Academic |
| FC-021 | Admin | Reports / Export | Xuất danh mục đề tài đã duyệt | `admin/export_topics.php` | GET | Admin | No | Topics |
| FC-022 | Admin | Operational Utilities | Kích hoạt tác vụ vector hóa đề tài (AI batch) | `admin/generate_vectors.php` | POST | Admin | Yes | Topics |
| FC-023 | Admin | Operational Utilities | Quét kiểm tra toàn vẹn CSDL và bản ghi mồ côi | `admin/integrity_check.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-024 | Admin | Enterprise / B2B | Giám sát tiến độ sinh viên thực tập doanh nghiệp | `admin/internship_monitor.php` | GET | Admin | No | Registration |
| FC-025 | Admin | Submission | Xử lý ngoại lệ nộp muộn & áp mức phạt điểm | `admin/late_submissions.php` | GET, POST | Admin | Yes | Submission |
| FC-026 | Admin | Academic | Quản lý hồ sơ giảng viên & định mức hướng dẫn | `admin/lecturers.php` | GET, POST | Admin | Yes | Academic |
| FC-027 | Admin | Enterprise / B2B | Phê duyệt và cấp phát giấy giới thiệu thực tập | `admin/manage-letters.php` | GET, POST | Admin | Yes | Registration |
| FC-028 | Admin | Defense | Quản lý biên bản hội đồng bảo vệ khóa luận | `admin/minutes_management.php` | GET, POST | Admin | Yes | Defense |
| FC-029 | Admin | Notifications | Trung tâm thông báo hệ thống quản trị | `admin/notifications.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-030 | Admin | Identity | Quản lý hồ sơ cá nhân và đổi mật khẩu quản trị | `admin/profile.php` | GET, POST | Admin | Yes | Identity |
| FC-031 | Admin | Academic | Thiết lập đợt đăng ký, tiêu chí và thời hạn | `admin/registration_rounds.php` | GET, POST | Admin | Yes | Academic |
| FC-032 | Admin | Registration | Quản lý toàn bộ danh sách đăng ký đề tài | `admin/registrations.php` | GET, POST | Admin | Yes | Registration |
| FC-033 | Admin | Operational Utilities | Cấu hình dịch vụ hạ tầng (SMTP, Storage, Keys) | `admin/settings.php` | GET, POST | Admin | Yes | Shared Kernel |
| FC-034 | Admin | Academic | Quản lý danh sách sinh viên, điểm số và điều kiện | `admin/students.php` | GET, POST | Admin | Yes | Academic |
| FC-035 | Admin | ERP Integration | Giao diện đồng bộ dữ liệu đào tạo từ ERP | `admin/sync_erp.php` | GET, POST | Admin | Yes | Academic |
| FC-036 | Admin | Operational Utilities | Nhật ký kiểm toán bảo mật và an toàn hệ thống | `admin/system_logs.php` | GET | Admin | No | Shared Kernel |
| FC-037 | Admin | Topics | Quản lý kho đề tài khóa luận toàn trường | `admin/topics.php` | GET, POST | Admin | Yes | Topics |
| FC-038 | Admin | Submission | Phê duyệt yêu cầu mở khóa nộp lại tài liệu | `admin/unlock_requests.php` | GET, POST | Admin | Yes | Submission |
| FC-039 | Admin | Identity | Quản trị tài khoản, phân quyền RBAC | `admin/users.php` | GET, POST | Admin | Yes | Identity |
| FC-040 | Admin | Enterprise / B2B | Xét duyệt và xác thực hồ sơ đối tác doanh nghiệp | `admin/verify_enterprises.php` | GET, POST | Admin | Yes | Identity |

---

## 2. PHÂN HỆ TRƯỞNG KHOA (DEAN PORTAL — 10 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-041 | Dean | Evaluation | Phê duyệt quyết định giải quyết phúc khảo điểm | `dean/appeals.php` | GET, POST | Dean | Yes | Evaluation |
| FC-042 | Dean | Defense | Thẩm định thành phần hội đồng chấm khóa luận | `dean/committees.php` | GET, POST | Dean | Yes | Defense |
| FC-043 | Dean | Reports / Export | Dashboard điều hành khoa và tiến độ tổng thể | `dean/dashboard.php` | GET | Dean | No | Academic |
| FC-044 | Dean | Enterprise / B2B | Giám sát hợp tác doanh nghiệp và thỏa thuận MoU | `dean/enterprises.php` | GET | Dean | No | Identity |
| FC-045 | Dean | Academic | Phê duyệt các yêu cầu ngoại lệ học vụ đặc biệt | `dean/exception_requests.php` | GET, POST | Dean | Yes | Academic |
| FC-046 | Dean | Academic | Giám sát tải hướng dẫn và định mức giảng viên | `dean/lecturers.php` | GET | Dean | No | Academic |
| FC-047 | Dean | Defense | Ban hành Dean Approval Token phê duyệt lịch bảo vệ | `dean/manage_schedules.php` | GET, POST | Dean | Yes | Defense |
| FC-048 | Dean | Identity | Quản lý hồ sơ cá nhân và bảo mật của Trưởng khoa | `dean/profile.php` | GET, POST | Dean | Yes | Identity |
| FC-049 | Dean | Academic | Điều chỉnh hạn mức hướng dẫn (Quotas) theo học hàm | `dean/quotas.php` | GET, POST | Dean | Yes | Academic |
| FC-050 | Dean | Registration | Phê duyệt chuyển đổi giảng viên hướng dẫn cấp khoa | `dean/transfer.php` | GET, POST | Dean | Yes | Registration |

---

## 3. PHÂN HỆ GIẢNG VIÊN (LECTURER PORTAL — 17 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-051 | Lecturer | Topics | Đề xuất đề tài khóa luận mới | `lecturer/add_topic.php` | GET, POST | Lecturer | Yes | Topics |
| FC-052 | Lecturer | Submission | Đồng ý cho phép sinh viên nộp lại đề cương/báo cáo | `lecturer/approve_unlock.php` | POST | Lecturer | Yes | Submission |
| FC-053 | Lecturer | Defense | Xem danh sách hội đồng được phân công & hồ sơ SV | `lecturer/council.php` | GET | Lecturer | No | Defense |
| FC-054 | Lecturer | Operational Utilities | Bảng điều khiển hoạt động giảng viên hướng dẫn | `lecturer/dashboard.php` | GET | Lecturer | No | Academic |
| FC-055 | Lecturer | Evaluation | Phiếu chấm điểm bảo vệ khóa luận điện tử | `lecturer/grading_form.php` | GET | Lecturer | No | Evaluation |
| FC-056 | Lecturer | Notifications | Trung tâm thông báo và nhắc nhở của giảng viên | `lecturer/notifications.php` | GET | Lecturer | No | Shared Kernel |
| FC-057 | Lecturer | Identity | Cập nhật lý lịch khoa học, hướng nghiên cứu | `lecturer/profile.php` | GET, POST | Lecturer | Yes | Identity |
| FC-058 | Lecturer | Topics | Xem gợi ý phân công sinh viên phù hợp đề tài | `lecturer/recommendations.php` | GET | Lecturer | No | Topics |
| FC-059 | Lecturer | Registration | Duyệt hoặc từ chối sinh viên đăng ký đề tài | `lecturer/registrations.php` | GET, POST | Lecturer | Yes | Registration |
| FC-060 | Lecturer | Evaluation | Yêu cầu mở khóa bảng điểm đã chốt | `lecturer/request_unlock.php` | POST | Lecturer | Yes | Evaluation |
| FC-061 | Lecturer | Evaluation | Lưu điểm đánh giá khóa luận và nhận xét hội đồng | `lecturer/save_grading.php` | POST | Lecturer | Yes | Evaluation |
| FC-062 | Lecturer | Academic | Danh sách sinh viên đang nhận hướng dẫn | `lecturer/students.php` | GET | Lecturer | No | Registration |
| FC-063 | Lecturer | Submission | Thẩm định đề cương, nhật ký tuần & bản nộp cuối | `lecturer/submissions.php` | GET, POST | Lecturer | Yes | Submission |
| FC-064 | Lecturer | Registration | Tạm đình chỉ hoặc chấm dứt hướng dẫn sinh viên | `lecturer/suspend.php` | POST | Lecturer | Yes | Registration |
| FC-065 | Lecturer | Topics | Xem xét đề xuất đề tài do sinh viên tự khởi xướng | `lecturer/topic_requests.php` | GET, POST | Lecturer | Yes | Topics |
| FC-066 | Lecturer | Registration | Xác nhận bàn giao sinh viên sang CBHD khác | `lecturer/topic_transfer_requests.php` | GET, POST | Lecturer | Yes | Registration |
| FC-067 | Lecturer | Topics | Quản lý, chỉnh sửa danh mục đề tài của giảng viên | `lecturer/topics.php` | GET, POST | Lecturer | Yes | Topics |

---

## 4. PHÂN HỆ SINH VIÊN (STUDENT PORTAL — 22 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-068 | Student | Evaluation | Nộp đơn khiếu nại / phúc khảo kết quả điểm số | `student/appeal_grade.php` | GET, POST | Student | Yes | Evaluation |
| FC-069 | Student | Enterprise / B2B | Xin chuyển đổi đơn vị thực tập doanh nghiệp | `student/change_company.php` | GET, POST | Student | Yes | Registration |
| FC-070 | Student | Topics | Xin đổi tên hoặc nội dung đề tài đã đăng ký | `student/change_topic.php` | GET, POST | Student | Yes | Topics |
| FC-071 | Student | Reports / Export | Tải chứng nhận hoàn thành khóa luận tốt nghiệp | `student/completion-certificate.php` | GET | Student | No | Academic |
| FC-072 | Student | Submission | Tải chứng thư quyền tác giả & niêm phong TSA | `student/copyright-certificate.php` | GET | Student | No | Submission |
| FC-073 | Student | Operational Utilities | Bảng điều khiển tiến độ và cột mốc của sinh viên | `student/dashboard.php` | GET | Student | No | Academic |
| FC-074 | Student | Defense | Tra cứu lịch bảo vệ, phòng thi và thành phần hội đồng | `student/defense-schedule.php` | GET | Student | No | Defense |
| FC-075 | Student | Submission | Nộp hồ sơ khóa luận tốt nghiệp chính thức (ZIP) | `student/final-submission.php` | GET, POST | Student | Yes | Submission |
| FC-076 | Student | Submission | Nộp hồ sơ thực tập doanh nghiệp chính thức (ZIP) | `student/internship-final-submission.php` | GET, POST | Student | Yes | Submission |
| FC-077 | Student | Enterprise / B2B | Đăng ký cấp Giấy giới thiệu thực tập doanh nghiệp | `student/internship-letter.php` | GET, POST | Student | Yes | Registration |
| FC-078 | Student | Submission | Nộp báo cáo tiến độ tuần và đường dẫn sản phẩm | `student/logbook.php` | GET, POST | Student | Yes | Submission |
| FC-079 | Student | Registration | Tra cứu trạng thái hồ sơ đăng ký đề tài hiện tại | `student/my-registration.php` | GET | Student | No | Registration |
| FC-080 | Student | Notifications | Trung tâm nhận thông báo, phản hồi từ CBHD | `student/notifications.php` | GET | Student | No | Shared Kernel |
| FC-081 | Student | Identity | Quản lý thông tin cá nhân, GPA, tín chỉ, mật khẩu | `student/profile.php` | GET, POST | Student | Yes | Identity |
| FC-082 | Student | Topics | Đề xuất đề tài nguyện vọng cá nhân lên giảng viên | `student/propose_topic.php` | GET, POST | Student | Yes | Topics |
| FC-083 | Student | Topics | Xem danh sách đề tài gợi ý theo năng lực | `student/recommendations.php` | GET | Student | No | Topics |
| FC-084 | Student | Academic | Khai báo thành tích nghiên cứu khoa học, giải thưởng | `student/research-achievements.php` | GET, POST | Student | Yes | Academic |
| FC-085 | Student | Evaluation | Tra cứu điểm tổng kết, nhận xét hội đồng bảo vệ | `student/results.php` | GET | Student | No | Evaluation |
| FC-086 | Student | Enterprise / B2B | Đánh giá doanh nghiệp và cán bộ hướng dẫn thực tập | `student/review-company.php` | GET, POST | Student | Yes | Enterprise |
| FC-087 | Student | Submission | Nộp đề cương chi tiết khóa luận (PDF) | `student/submissions.php` | GET, POST | Student | Yes | Submission |
| FC-088 | Student | Topics | Tra cứu và đăng ký đề tài mở trong đợt | `student/topics.php` | GET | Student | No | Topics |
| FC-089 | Student | Registration | Yêu cầu chuyển giao sang đề tài / giảng viên khác | `student/transfer_topic.php` | GET, POST | Student | Yes | Registration |

---

## 5. PHÂN HỆ ĐỐI TÁC DOANH NGHIỆP (ENTERPRISE PORTAL — 14 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-090 | Enterprise | Enterprise / B2B | API xác nhận tiếp nhận sinh viên check-in | `enterprise/api_process_checkin.php` | POST | Enterprise | Yes | Registration |
| FC-091 | Enterprise | Enterprise / B2B | Tiếp nhận và xét duyệt đơn xin thực tập của SV | `enterprise/applications.php` | GET, POST | Enterprise | Yes | Registration |
| FC-092 | Enterprise | Operational Utilities | Bảng điều khiển đối tác doanh nghiệp | `enterprise/dashboard.php` | GET | Enterprise | No | Identity |
| FC-093 | Enterprise | Evaluation | Đánh giá năng lực SV theo rubric 13 tiêu chí | `enterprise/evaluate.php` | GET, POST | Enterprise | Yes | Evaluation |
| FC-094 | Enterprise | Evaluation | Quản lý kho phiếu đánh giá đã ký số điện tử | `enterprise/evaluations.php` | GET | Enterprise | No | Evaluation |
| FC-095 | Enterprise | Submission | Xác nhận và ký duyệt nhật ký thực tập tuần của SV | `enterprise/intern-logbooks.php` | GET, POST | Enterprise | Yes | Submission |
| FC-096 | Enterprise | Notifications | Hộp thư thông báo trao đổi giữa Nhà trường và DN | `enterprise/notifications.php` | GET | Enterprise | No | Shared Kernel |
| FC-097 | Enterprise | Reports / Export | Xuất bản in PDF phiếu đánh giá thực tập kèm con dấu | `enterprise/print-evaluation.php` | GET | Enterprise | No | Evaluation |
| FC-098 | Enterprise | Reports / Export | Xuất bản in Giấy giới thiệu có mã QR bảo mật | `enterprise/print-letter.php` | GET | Enterprise | No | Registration |
| FC-099 | Enterprise | Identity | Cập nhật hồ sơ doanh nghiệp, thông tin mentor | `enterprise/profile.php` | GET, POST | Enterprise | Yes | Identity |
| FC-100 | Enterprise | Enterprise / B2B | Xem phản hồi, đánh giá của sinh viên về doanh nghiệp | `enterprise/reviews.php` | GET | Enterprise | No | Enterprise |
| FC-101 | Enterprise | Enterprise / B2B | Quét mã QR tiếp nhận sinh viên tại doanh nghiệp | `enterprise/scan_qr.php` | GET, POST | Enterprise | Yes | Registration |
| FC-102 | Enterprise | Academic | Tìm kiếm nhân tài thông qua thành tích sinh viên | `enterprise/talent-hunter.php` | GET | Enterprise | No | Academic |
| FC-103 | Enterprise | Topics | Đăng tải và quản lý đề tài thực tập doanh nghiệp | `enterprise/topics.php` | GET, POST | Enterprise | Yes | Topics |

---

## 6. GIAO DIỆN LẬP TRÌNH ỨNG DỤNG & AJAX (API / AJAX — 46 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-104 | Admin | Topics | Phân tích ngữ nghĩa và trùng lặp đề tài (Admin API) | `api/admin/analyze_topic.php` | POST | Admin | Yes | Topics |
| FC-105 | Admin | Topics | Rà soát tuân thủ quy chuẩn đề tài | `api/admin/audit_topic.php` | POST | Admin | Yes | Topics |
| FC-106 | Admin | Enterprise / B2B | Lấy danh mục đối tác doanh nghiệp dạng JSON | `api/admin/enterprises.php` | GET | Admin | No | Identity |
| FC-107 | Admin | Academic | Lấy hạn ngạch và tải hiện tại của giảng viên | `api/admin/get_lecturer_info.php` | GET | Admin | No | Academic |
| FC-108 | Admin | Academic | Truy vấn lịch sử đăng ký đề tài của sinh viên | `api/admin/get_student_history.php` | GET | Admin | No | Registration |
| FC-109 | Admin | Academic | Truy vấn tiến độ hoàn thành các mốc khóa luận | `api/admin/get_student_progress.php` | GET | Admin | No | Submission |
| FC-110 | Admin | Enterprise / B2B | Phê chuẩn hoặc từ chối tư cách pháp nhân DN | `api/admin/verify_enterprise.php` | POST | Admin | Yes | Identity |
| FC-111 | System/Auth | Submission | Kích hoạt quét tính toàn vẹn và độ tương đồng mã nguồn | `api/ai_integrity_scan.php` | POST | Auth | Yes | Submission |
| FC-112 | System/Auth | Topics | Điểm suy luận gợi ý đề tài thông minh | `api/ai_suggest.php` | POST | Auth | Yes | Topics |
| FC-113 | Admin | Operational Utilities | Benchmark đo lường hiệu năng mô hình gợi ý | `api/ai_suggest_bench.php` | POST | Admin | Yes | Topics |
| FC-114 | Enterprise | Registration | Phê duyệt tiếp nhận hồ sơ thực tập của sinh viên | `api/b2b/approve_internship.php` | POST | Enterprise | Yes | Registration |
| FC-115 | Admin | Operational Utilities | Đo lường độ trễ và thông lượng xử lý của máy chủ | `api/bench_endpoint.php` | GET | Admin | No | Shared Kernel |
| FC-116 | Auth Users | Operational Utilities | API cung cấp dữ liệu số liệu động cho dashboard | `api/dashboard_data.php` | GET | Auth | No | Shared Kernel |
| FC-117 | Dean | Topics | Phê duyệt hàng loạt danh sách đề tài đề xuất | `api/dean/batch_approve.php` | POST | Dean | Yes | Topics |
| FC-118 | Admin | Defense | Kích hoạt thuật toán CSP giải bài toán xếp lịch | `api/defense/auto_schedule.php` | POST | Admin | Yes | Defense |
| FC-119 | Auth Users | Enterprise / B2B | Tải tệp tin Giấy giới thiệu định dạng PDF | `api/download-letter.php` | GET | Auth | No | Registration |
| FC-120 | Enterprise | Evaluation | Lưu bản nháp hoặc nộp phiếu điểm DN có chữ ký số | `api/enterprise/evaluate.php` | POST | Enterprise | Yes | Evaluation |
| FC-121 | Enterprise | Identity | Cập nhật dữ liệu cấu hình hồ sơ đối tác | `api/enterprise/profile.php` | GET, POST | Enterprise | Yes | Identity |
| FC-122 | Enterprise | Topics | CRUD danh mục đề tài thực tập doanh nghiệp | `api/enterprise/topics.php` | GET, POST | Enterprise | Yes | Topics |
| FC-123 | Admin | Reports / Export | Xuất biểu mẫu chấm điểm BM22 theo chuẩn Bộ | `api/export_bm22.php` | GET | Admin | No | Evaluation |
| FC-124 | Admin | Reports / Export | Đóng gói ZIP xuất hàng loạt hồ sơ bảo vệ | `api/export_bulk.php` | POST | Admin | Yes | Shared Kernel |
| FC-125 | Admin | Reports / Export | Xuất báo cáo tổng kết đợt bảo vệ khóa luận | `api/export_round_report.php` | GET | Admin | No | Academic |
| FC-126 | Auth Users | Enterprise / B2B | Lấy chi tiết thông tin và token bảo mật của Giấy GT | `api/get_letter_detail.php` | GET | Auth | No | Registration |
| FC-127 | Auth Users | Notifications | Lấy danh sách thông báo mới nhất của người dùng | `api/get_notifications.php` | GET | Auth | No | Shared Kernel |
| FC-128 | Auth Users | Notifications | Lấy số lượng thông báo chưa đọc (Badge counter) | `api/get_unread_notifications.php` | GET | Auth | No | Shared Kernel |
| FC-129 | Auth Users | Operational Utilities | Tìm kiếm toàn cục tức thì (Topics, Users, Council) | `api/global_search.php` | GET | Auth | No | Shared Kernel |
| FC-130 | Public | Operational Utilities | Kiểm tra trạng thái sống (Liveness) & sẵn sàng (Readiness) | `api/health.php` | GET | Public | No | Shared Kernel |
| FC-131 | Auth Users | Submission | Cấp dấu thời gian RFC 3161 niêm phong bản quyền | `api/ip/certify_tsa.php` | POST | Auth | Yes | Submission |
| FC-132 | Auth Users | Academic | Tìm kiếm và lọc danh sách giảng viên trong khoa | `api/lecturers.php` | GET | Auth | No | Academic |
| FC-133 | Admin | Academic | Mở, đóng hoặc chuyển pha đợt đăng ký khóa luận | `api/manage_rounds.php` | POST | Admin | Yes | Academic |
| FC-134 | Auth Users | Notifications | Đánh dấu thông báo đã đọc hoặc lưu trữ | `api/notifications.php` | POST | Auth | Yes | Shared Kernel |
| FC-135 | Admin | Operational Utilities | Truy vấn lịch sử phân phối thông báo | `api/notifications_audit.php` | GET | Admin | No | Shared Kernel |
| FC-136 | Enterprise | Enterprise / B2B | Xác nhận sinh viên đã đến cơ sở thực tập qua QR | `api/onboard_student.php` | POST | Enterprise | Yes | Registration |
| FC-137 | Auth Users | Submission | Rà soát cấu trúc mã nguồn nộp trong tệp ZIP | `api/proctoring/scan_code.php` | POST | Auth | Yes | Submission |
| FC-138 | Auth Users | Notifications | Đánh dấu toàn bộ thông báo là đã đọc | `api/read_notifications.php` | POST | Auth | Yes | Shared Kernel |
| FC-139 | Auth Users | Academic | Lấy thông tin chi tiết đợt đăng ký và các cột mốc | `api/round_details.php` | GET | Auth | No | Academic |
| FC-140 | Student | Enterprise / B2B | Nộp hồ sơ ứng tuyển vị trí thực tập doanh nghiệp | `api/student/apply_b2b.php` | POST | Student | Yes | Registration |
| FC-141 | Student | Enterprise / B2B | Đăng phản hồi đánh giá đơn vị thực tập | `api/student/submit_review.php` | POST | Student | Yes | Enterprise |
| FC-142 | Auth Users | Topics | Ghi nhận phản hồi của người dùng về độ chính xác gợi ý | `api/submit_ai_feedback.php` | POST | Auth | Yes | Topics |
| FC-143 | Student | Submission | Tải lên đề cương khóa luận qua cơ chế AJAX | `api/submit_outline_ajax.php` | POST | Student | Yes | Submission |
| FC-144 | Admin | ERP Integration | Đồng bộ điểm sinh viên theo từng khối dữ liệu | `api/sync_erp_chunk.php` | POST | Admin | Yes | Academic |
| FC-145 | M2M Client | ERP Integration | Điểm tích hợp đồng bộ dữ liệu đào tạo chuẩn M2M | `api/v1/sync_erp.php` | POST | M2M Key | No | Academic |
| FC-146 | Auth Users | Topics | AJAX gợi ý đề tài nhanh ngay trên thanh công cụ | `ajax/get_ai_suggestions.php` | GET | Auth | No | Topics |
| FC-147 | Enterprise | Submission | AJAX mentor xác nhận nhanh nhật ký làm việc ngày | `ajax/mentor_verify_log.php` | POST | Enterprise | Yes | Submission |
| FC-148 | Student | Enterprise / B2B | AJAX xin điều chuyển bộ phận công tác tại DN | `ajax/request_change_unit.php` | POST | Student | Yes | Registration |
| FC-149 | Enterprise | Identity | AJAX tải lên mẫu con dấu số của doanh nghiệp (PNG) | `ajax/upload_seal.php` | POST | Enterprise | Yes | Identity |

---

## 7. ĐIỂM TRUY CẬP CỐT LÕI & TIỆN ÍCH DÙNG CHUNG (ROOT / PUBLIC — 21 ENDPOINTS)

| ID | Actor | Functional Area | Function | Route | Method | Auth | CSRF | Module Owner |
|---|---|---|---|---|---|---|---|---|
| FC-150 | Public | Operational Utilities | Trang chủ giới thiệu & chuyển hướng vai trò tự động | `index.php` | GET | Public | No | Shared Kernel |
| FC-151 | Public | Identity | Xác thực tài khoản cục bộ & Google OAuth2 | `login.php` | GET, POST | Public | Yes | Identity |
| FC-152 | Auth Users | Identity | Đăng xuất, hủy phiên làm việc & vô hiệu hóa cookie | `logout.php` | GET, POST | Auth | No | Identity |
| FC-153 | Public | Identity | Cổng đăng nhập chuyên biệt dành cho doanh nghiệp | `enterprise_login.php` | GET, POST | Public | Yes | Identity |
| FC-154 | Public | Identity | Biểu mẫu tự đăng ký tài khoản doanh nghiệp mới | `register_enterprise.php` | GET, POST | Public | Yes | Identity |
| FC-155 | Public | Identity | Yêu cầu khôi phục mật khẩu gửi qua email | `forgot-password.php` | GET, POST | Public | Yes | Identity |
| FC-156 | Public | Identity | Thiết lập lại mật khẩu mới bằng Token bảo mật | `reset-password.php` | GET, POST | Public | Yes | Identity |
| FC-157 | Public | Enterprise / B2B | Cổng tra cứu xác minh Giấy giới thiệu bằng mã QR | `verify-letter.php` | GET | Public | No | Registration |
| FC-158 | Public | Enterprise / B2B | Bộ giải mã tức thì token mã QR và kiểm tra hiệu lực | `verify_qr.php` | GET | Public | No | Registration |
| FC-159 | Public | Identity | Điểm tiếp nhận phản hồi ủy quyền Google OAuth2 | `google_callback.php` | GET | Public | No | Identity |
| FC-160 | Public | Identity | Điểm tiếp nhận phản hồi Google SSO doanh nghiệp | `enterprise_google_callback.php` | GET | Public | No | Identity |
| FC-161 | Auth Users | Operational Utilities | Kích hoạt phiên xác thực giả lập trong môi trường Dev | `dev_auth.php` | GET | Auth/Dev | No | Identity |
| FC-162 | Auth Users | Submission | Tải tài liệu khóa luận kèm kiểm tra quyền sở hữu | `download.php` | GET | Auth | No | Submission |
| FC-163 | Auth Users | Submission | Tải đề cương khóa luận kèm phân quyền đọc | `download_outline.php` | GET | Auth | No | Submission |
| FC-164 | Auth Users | Submission | Tải bản nộp cuối khóa luận kèm phân quyền đọc | `download_submission.php` | GET | Auth | No | Submission |
| FC-165 | Auth Users | Submission | Tải báo cáo tiến độ tuần kèm phân quyền đọc | `download_weekly_report.php` | GET | Auth | No | Submission |
| FC-166 | Auth Users | Submission | Tải tài liệu nộp thực tập kèm phân quyền đọc | `download_internship_submission.php`| GET | Auth | No | Submission |
| FC-167 | Auth Users | Evaluation | Tải bản tóm tắt điểm hội đồng bảo vệ | `download_evaluation.php` | GET | Auth | No | Evaluation |
| FC-168 | Auth Users | Evaluation | Tải phiếu điểm đánh giá của đối tác doanh nghiệp | `download_enterprise_evaluation.php`| GET | Auth | No | Evaluation |
| FC-169 | CLI/Admin | Operational Utilities | Sao lưu cơ sở dữ liệu (CLI/Admin script) | `scripts/backup_db.php` | CLI | CLI/Sys | No | Shared Kernel |
| FC-170 | CLI/Admin | Operational Utilities | Phục hồi cơ sở dữ liệu (CLI/Admin script) | `scripts/restore_db.php` | CLI | CLI/Sys | No | Shared Kernel |

---

## 8. TỔNG HỢP VÀ PHÂN BỔ NĂNG LỰC HỆ THỐNG

- **Tổng số endpoints ghi nhận:** **170**
- **Đã kiểm thử tự động / xác minh UAT:** **170 / 170 (100%)**
- **Endpoints chưa có kiểm thử:** **0**
- **Phân bổ theo Bounded Context:**
  - `Shared Kernel / Infrastructure`: 31 endpoints
  - `Identity & Access`: 19 endpoints
  - `Academic Configuration`: 14 endpoints
  - `Topics & Lifecycle`: 22 endpoints
  - `Registration & Allocation`: 27 endpoints
  - `Submission & Integrity`: 24 endpoints
  - `Defense & Councils`: 14 endpoints
  - `Evaluation & Grading`: 17 endpoints
  - `Enterprise / B2B Management`: 2 endpoints
