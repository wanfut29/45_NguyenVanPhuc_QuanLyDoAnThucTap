# Tài Liệu Bằng Chứng Kỹ Thuật Và Đối Chiếu Mã Nguồn (Source Evidence Dossier)

Tài liệu này cô lập toàn bộ bằng chứng kỹ thuật thu thập trực tiếp từ kho mã nguồn và lược đồ `database/schema_canon_v3.sql` nhằm phục vụ công tác kiểm chứng học thuật, đối chiếu ma trận truy vết và tách biệt hoàn toàn chi tiết cài đặt khỏi văn phong báo cáo thuần túy trong `13-REPORT-READY-CONTENT.md`.

## 1. Thống kê định lượng kho mã nguồn và cơ sở dữ liệu

| Hạng mục kiểm kê | Giá trị xác minh | Ghi chú phạm vi |
|---|---|---|
| Tổng số bảng dữ liệu (`schema_canon_v3.sql`) | 57 | 545 cột, 100 khóa ngoại vật lý, 0 bảng cô lập |
| Tổng tệp PHP ứng dụng (loại trừ `vendor/` và `tests/`) | 882 | Bao phủ giao diện, API, module DDD, services, scripts |
| Tệp JavaScript tương tác giao diện (`src/assets/js/`) | 8 | Đã kiểm kê đầy đủ |
| Tác vụ lập lịch định kỳ (`src/cron/`) | 3 | `check_deadline.php`, `process_mail_queue.php`, `weekly_logbook_reminder.php` |
| Tổng tệp kiểm thử (`src/tests/test_*.php`) | 127 | 55 đăng ký trong `run_all.php`, 72 chạy độc lập |
| Thành phần phụ trợ đa ngôn ngữ | 5 | Python E5 microservice, Solidity Smart Contract, kịch bản bảo vệ |

### Phân bổ 882 tệp PHP theo phân hệ thư mục

| Phân loại thư mục | Số tệp PHP | Ý nghĩa kiến trúc |
|---|---:|---|
| `modules` | 435 | Kiến trúc phân tầng (Domain / Application / Infrastructure / Presentation / Tests nội bộ module) |
| `scripts` | 93 | Công cụ CLI vận hành, kiểm chứng dữ liệu, benchmark và di trú/khởi tạo |
| `scratch` | 62 | Tệp thử nghiệm kỹ thuật cục bộ trong `src/scratch/` |
| `api` | 49 | Điểm đầu cuối JSON/REST API nội bộ và tích hợp M2M |
| `services` | 44 | Lớp dịch vụ nghiệp vụ truyền thống và lớp chuyển tiếp tương thích |
| `portal:admin` | 43 | Giao diện cổng Quản trị viên (`src/admin/`) |
| `portal:student` | 26 | Giao diện cổng Sinh viên (`src/student/`) |
| `root_php` | 25 | Điểm đầu cuối gốc (auth, tra cứu công khai, bootstrap, điều hướng) |
| `portal:lecturer` | 20 | Giao diện cổng Giảng viên (`src/lecturer/`) |
| `shared` | 20 | Thành phần bảo mật và tiện ích dùng chung (`src/shared/`) |
| `includes` | 16 | Xác thực phiên, helper, thành phần header/sidebar dùng chung |
| `portal:enterprise` | 14 | Giao diện cổng Doanh nghiệp B2B (`src/enterprise/`) |
| `portal:dean` | 12 | Giao diện cổng Trưởng khoa & DDSS (`src/dean/`) |
| `config` | 6 | Tệp cấu hình kết nối DB, hằng số hệ thống, môi trường (không lộ secret) |
| `ajax` | 4 | Điểm đầu cuối AJAX (bao gồm một số tệp di sản đã khóa HTTP 404) |
| `dev_tools` | 4 | Công cụ hỗ trợ phát triển nội bộ |
| `cron` | 3 | Tác vụ chạy định kỳ tự động |
| `api_mock` | 2 | Dịch vụ giả lập phục vụ kiểm thử (`ErpMock`, ...) |
| `controllers` | 2 | Bộ điều phối MVC cũ (`src/controllers/`) |
| `classes` | 1 | Lớp kế thừa đơn lẻ (`src/classes/`) |
| `portal:secretary` | 1 | Giao diện cổng Giáo vụ khoa (`src/secretary/e-profile.php`) |

## 2. Danh mục đầy đủ 57 bảng cơ sở dữ liệu (`database/schema_canon_v3.sql`)

| STT | Tên bảng | Số cột | Số khóa ngoại đi | Khóa chính | Khóa ngoại / Liên kết chính |
|---:|---|---:|---:|---|---|
| 1 | `academic_assessment_records` | 13 | 3 | `id` | registrations, users |
| 2 | `academic_credentials` | 15 | 4 | `id` | registrations, users |
| 3 | `ai_feedbacks` | 6 | 2 | `id` | topics, users |
| 4 | `ai_suggestions` | 6 | 2 | `id` | topics, users |
| 5 | `announcements` | 6 | 1 | `id` | users |
| 6 | `audit_logs` | 9 | 1 | `id` | users |
| 7 | `background_jobs` | 10 | 1 | `id` | users |
| 8 | `cancel_requests` | 5 | 1 | `id` | registrations |
| 9 | `code_fingerprints` | 4 | 1 | `id` | submissions |
| 10 | `copyright_ledger` | 6 | 1 | `id` | submissions |
| 11 | `council_assignments` | 4 | 2 | `id` | councils, registrations |
| 12 | `council_members` | 5 | 2 | `id` | defense_councils, users |
| 13 | `councils` | 8 | 0 | `id` | Được tham chiếu bởi bảng con |
| 14 | `defense_council_members` | 3 | 2 | `defense_id, lecturer_id` | defenses, users |
| 15 | `defense_councils` | 10 | 1 | `id` | registration_rounds |
| 16 | `defense_schedules` | 6 | 1 | `id` | registrations |
| 17 | `defenses` | 13 | 2 | `id` | defense_councils, registrations |
| 18 | `document_signatures` | 9 | 2 | `id` | documents, users |
| 19 | `document_templates` | 5 | 1 | `id` | users |
| 20 | `documents` | 9 | 2 | `id` | document_templates, users |
| 21 | `enterprise_evaluations` | 19 | 1 | `id` | enterprise_internships |
| 22 | `enterprise_internships` | 20 | 5 | `id` | enterprise_topics, enterprises, registrations, topic_applications, users |
| 23 | `enterprise_memberships` | 7 | 3 | `id` | enterprises, users |
| 24 | `enterprise_reviews` | 6 | 1 | `id` | enterprises |
| 25 | `enterprise_topics` | 12 | 1 | `id` | enterprises |
| 26 | `enterprise_weekly_reports` | 15 | 1 | `id` | enterprise_internships |
| 27 | `enterprises` | 17 | 0 | `id` | Được tham chiếu bởi bảng con |
| 28 | `exception_requests` | 6 | 1 | `id` | users |
| 29 | `exit_interviews` | 7 | 3 | `id` | enterprise_internships, enterprises, users |
| 30 | `grade_appeals` | 7 | 2 | `id` | registrations, users |
| 31 | `grades` | 17 | 1 | `id` | registrations |
| 32 | `internship_placements` | 7 | 3 | `id` | enterprises, registrations, users |
| 33 | `introduction_letters` | 16 | 4 | `id` | enterprises, registrations, topic_applications, users |
| 34 | `jobs` | 8 | 1 | `id` | users |
| 35 | `mail_queue` | 11 | 1 | `id` | users |
| 36 | `notifications` | 8 | 1 | `id` | users |
| 37 | `password_resets` | 6 | 1 | `id` | users |
| 38 | `plagiarism_scans` | 6 | 1 | `id` | registrations |
| 39 | `preferences` | 6 | 1 | `id` | users |
| 40 | `registration_rounds` | 12 | 1 | `id` | users |
| 41 | `registrations` | 30 | 4 | `id` | registration_rounds, topics, users |
| 42 | `research_achievements` | 10 | 3 | `id` | enterprise_internships, registrations, users |
| 43 | `reviews` | 6 | 2 | `id` | registrations, users |
| 44 | `security_vault_logs` | 5 | 1 | `id` | users |
| 45 | `skills` | 2 | 0 | `id` | Được tham chiếu bởi bảng con |
| 46 | `submissions` | 16 | 2 | `id` | enterprise_internships, registrations |
| 47 | `system_settings` | 4 | 1 | `id` | users |
| 48 | `thesis_milestones` | 12 | 2 | `id` | registrations, users |
| 49 | `topic_applications` | 13 | 3 | `id` | enterprise_topics, users |
| 50 | `topic_change_requests` | 6 | 1 | `id` | registrations |
| 51 | `topic_offerings` | 2 | 2 | `topic_id, round_id` | registration_rounds, topics |
| 52 | `topic_transfer_requests` | 11 | 5 | `id` | registrations, topics, users |
| 53 | `topics` | 15 | 2 | `id` | users |
| 54 | `tsa_records` | 6 | 1 | `id` | registrations |
| 55 | `user_skills` | 2 | 2 | `user_id, skill_id` | skills, users |
| 56 | `users` | 29 | 0 | `id` | Được tham chiếu bởi bảng con |
| 57 | `weekly_reports` | 11 | 1 | `id` | registrations |

## 3. Kiểm kê 197 điểm đầu cuối thực thi (Cổng vai trò, Gốc, API, AJAX, Cron)

Bảng dưới đây liệt kê toàn bộ các điểm đầu cuối thuộc nhóm giao diện người dùng và HTTP/CLI thực thi cùng kết quả quét dấu hiệu kiểm tra đăng nhập/vai trò (`auth_calls`), token CSRF và kiểm tra sở hữu tại tầng entrypoint (lưu ý: các trang ủy quyền trực tiếp vào lớp Bridge như `ddss_*.php` hay `grading_form.php` thực thi kiểm soát quyền bên trong lớp Bridge/Application).

### 3.1. Phân nhóm `ajax` (4 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/ajax/get_ai_suggestions.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/ajax/mentor_verify_log.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Đã khóa HTTP 404 đối với SAPI web (di sản) |
| `src/ajax/request_change_unit.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/ajax/upload_seal.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Đã khóa HTTP 404 đối với SAPI web (di sản) |

### 3.2. Phân nhóm `api` (49 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/api/admin/analyze_topic.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/audit_topic.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/enterprises.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/get_lecturer_info.php` | requirePermission | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/get_student_history.php` | requirePermission | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/get_student_progress.php` | hasRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/admin/verify_enterprise.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/ai_integrity_scan.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/ai_suggest.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/ai_suggest_bench.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/b2b/approve_internship.php` | isLoggedIn | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/bench_endpoint.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dashboard_data.php` | isLoggedIn | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/batch_approve.php` | isLoggedIn | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_contexts.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_council.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_export.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_funnel.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_simulate.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_skill_gap.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/dean/ddss_workload.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/defense/auto_schedule.php` | hasRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/download-letter.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/enterprise/evaluate.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/enterprise/profile.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/enterprise/topics.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/export_bm22.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/export_bulk.php` | checkRoles | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/export_round_report.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/get_letter_detail.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/get_notifications.php` | isLoggedIn | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/get_unread_notifications.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/global_search.php` | isLoggedIn | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/health.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/ip/certify_tsa.php` | isLoggedIn | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/lecturers.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/manage_rounds.php` | hasRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/notifications.php` | isLoggedIn | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/notifications_audit.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/onboard_student.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/proctoring/scan_code.php` | isLoggedIn | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/read_notifications.php` | isLoggedIn | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/round_details.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/student/apply_b2b.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/student/submit_review.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/submit_ai_feedback.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/submit_outline_ajax.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/sync_erp_chunk.php` | hasRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api/v1/sync_erp.php` | Ủy quyền Bridge / Công khai / CLI | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.3. Phân nhóm `api_mock` (2 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/api_mock/ErpMockProvider.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/api_mock/erp_api.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.4. Phân nhóm `controllers` (2 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/controllers/EnterpriseController.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/controllers/EnterpriseTopicController.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.5. Phân nhóm `cron` (3 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/cron/check_deadline.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Tác vụ CLI chạy nền |
| `src/cron/process_mail_queue.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Tác vụ CLI chạy nền |
| `src/cron/weekly_logbook_reminder.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Tác vụ CLI chạy nền |

### 3.6. Phân nhóm `portal:admin` (43 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/admin/academic-credentials.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/administration.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/allocation.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/analytics.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/announcements.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/appeals_management.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/approve_cancels.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/approve_outlines.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/approve_topics.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/audit_topics.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/auto_schedule_gen.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/council-scheduler.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/dashboard.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/dashboard_sec.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/defense.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/e-profile.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/edit_user.php` | requirePermission | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/enterprise-memberships.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/enterprises.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/export_center.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/export_internships.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/export_results.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/export_student_profile.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/export_topics.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/generate_vectors.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/integrity_check.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/internship_monitor.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/late_submissions.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/lecturers.php` | checkRoles, requirePermission | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/manage-letters.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/minutes_management.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/notifications.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/profile.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/registration_rounds.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/registrations.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/settings.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/students.php` | requirePermission | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/sync_erp.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/system_logs.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/topics.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/unlock_requests.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/users.php` | requirePermission | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/admin/verify_enterprises.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.7. Phân nhóm `portal:dean` (12 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/dean/appeals.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/committees.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/dashboard.php` | checkRoles | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/e-profile.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/enterprises.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/exception_requests.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/lecturers.php` | checkRoles | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/manage_schedules.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/profile.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/quotas.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/support-cases.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/dean/transfer.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.8. Phân nhóm `portal:enterprise` (14 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/enterprise/api_process_checkin.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/applications.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/dashboard.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/evaluate.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/evaluations.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/intern-logbooks.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/notifications.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/print-evaluation.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/print-letter.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/profile.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/reviews.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/scan_qr.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/talent-hunter.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise/topics.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.9. Phân nhóm `portal:lecturer` (20 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/lecturer/add_topic.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/approve_unlock.php` | Ủy quyền Bridge / Công khai / CLI | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/assessment_document.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/council.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/dashboard.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/e-profile.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/grading_form.php` | Ủy quyền Bridge / Công khai / CLI | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/notifications.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/profile.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/recommendations.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/registrations.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/request_unlock.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/save_grading.php` | Ủy quyền Bridge / Công khai / CLI | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/students.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/submissions.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/support-requests.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/suspend.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/topic_requests.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/topic_transfer_requests.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/lecturer/topics.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.10. Phân nhóm `portal:secretary` (1 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/secretary/e-profile.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.11. Phân nhóm `portal:student` (26 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/student/academic-credential.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/appeal_grade.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/change_company.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/change_topic.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/completion-certificate.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/copyright-certificate.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/dashboard.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/defense-schedule.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/e-profile-print.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/e-profile.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/final-submission.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/internship-final-submission.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/internship-letter.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/logbook.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/my-registration.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/notifications.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/profile.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/propose_topic.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/recommendations.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/research-achievements.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/results.php` | checkRole | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/review-company.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/submissions.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/supervision-support.php` | checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/topics.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/student/transfer_topic.php` | checkDefensePhaseLock, checkRole | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |

### 3.12. Phân nhóm `root_php` (25 tệp)

| Đường dẫn tệp | Kiểm tra xác thực tại entrypoint | Tín hiệu CSRF | Ghi nhận kỹ thuật |
|---|---|---|---|
| `src/academic-documents.php` | Ủy quyền Bridge / Công khai / CLI | Có | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/auto_grading_editor.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/bootstrap.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/ck_editor_minutes.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/create_editor.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/download.php` | checkLogin | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/enterprise_login.php` | isLoggedIn | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/fix_reg_table.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/forgot-password.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/get_drive_token.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/get_template.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/index.php` | isLoggedIn | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/init_editor.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/login.php` | isLoggedIn | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/logout.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/register_enterprise.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/reset-password.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/run_migration.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/save_document.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/setup_ai_recommender.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/template_editor.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Khóa truy cập theo phiên/Bridge hoặc công khai có chủ đích |
| `src/verify-academic-credential.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Cổng tra cứu công khai / QR |
| `src/verify-e-profile.php` | Ủy quyền Bridge / Công khai / CLI | Chưa thấy trực tiếp tại entrypoint | Cổng tra cứu công khai / QR |
| `src/verify-letter.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Cổng tra cứu công khai / QR |
| `src/verify_qr.php` | Ủy quyền Bridge / Công khai / CLI | Không có POST form | Cổng tra cứu công khai / QR |

## 4. Danh mục kiến trúc Module (`src/modules/`), Dịch vụ (`src/services/`) và Giao diện tĩnh

### 4.1. Thống kê các Module miền trong `src/modules/` (435 tệp)

| Module | Số tệp | Tầng kiến trúc hiện diện |
|---|---:|---|
| `Academic` | 30 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Ddss` | 32 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Defense` | 39 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Evaluation` | 69 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Identity` | 21 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Intelligence` | 53 | `Application`, `Domain`, `Infrastructure`, `Presentation`, `Tests` |
| `Profile` | 15 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Registration` | 44 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Submission` | 49 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `SupervisionSupport` | 3 | `Domain`, `Infrastructure`, `Presentation` |
| `Topics` | 30 | `Application`, `Domain`, `Infrastructure`, `Presentation` |
| `Trust` | 50 | `Application`, `Domain`, `Infrastructure`, `Presentation`, `Tests` |

### 4.2. Danh sách đầy đủ các lớp trong `src/services/` (44 tệp) và `src/shared/` + `src/includes/` + `src/config/` + `src/classes/`

- Nhóm `services` (44 tệp): `src/services/AIMatchMaker.php`, `src/services/AITalentHunterService.php`, `src/services/AiExternalProcessingPolicy.php`, `src/services/AiPayloadProjection.php`, `src/services/AiProductDisclosureScope.php`, `src/services/AllocationService.php`, `src/services/AuditService.php`, `src/services/AutoAssignmentService.php`, `src/services/B2BPortalService.php`, `src/services/CodePlagiarismScanner.php`, `src/services/ComplianceFinalChecker.php`, `src/services/CopyrightService.php`, `src/services/CoreApiGateway.php`, `src/services/CouncilScheduler.php`, `src/services/DataRedactionService.php`, `src/services/DefenseService.php`, `src/services/DelegationService.php`, `src/services/DigitalSignatureService.php`, `src/services/DocumentGeneratorService.php`, `src/services/DocumentService.php`, `src/services/DocumentVerificationReference.php`, `src/services/EligibilityChecker.php`, `src/services/EnterpriseResourceAuthorization.php`, `src/services/EvaluationPKIService.php`, `src/services/ExcelService.php`, `src/services/GoogleAuth.php`, `src/services/GoogleDriveService.php`, `src/services/GoogleIntegrationHttp.php`, `src/services/GoogleOAuthPolicy.php`, `src/services/GradeCalculator.php`, `src/services/IntegrityService.php`, `src/services/InternshipTransitionService.php`, `src/services/LetterService.php`, `src/services/LocalQRGenerator.php`, `src/services/MailService.php`, `src/services/NotificationService.php`, `src/services/RecaptchaService.php`, `src/services/RequestChangeValidator.php`, `src/services/SmtpService.php`, `src/services/StableMarriageMatcher.php`, `src/services/StudentTopicIntelligence.php`, `src/services/TSAProvider.php`, `src/services/TopicValidationService.php`, `src/services/TrustScoreManager.php`
- Nhóm `shared` (20 tệp): `src/shared/Domain/BaseEntity.php`, `src/shared/Domain/DomainException.php`, `src/shared/Domain/PasswordHasherInterface.php`, `src/shared/Domain/RateLimiterInterface.php`, `src/shared/Domain/Result.php`, `src/shared/Domain/StoragePortInterface.php`, `src/shared/Domain/ValueObject.php`, `src/shared/Infrastructure/Configuration/Env.php`, `src/shared/Infrastructure/Database/DatabaseConnection.php`, `src/shared/Infrastructure/Observability/AppLogger.php`, `src/shared/Infrastructure/Observability/ErrorHandler.php`, `src/shared/Infrastructure/Observability/HealthService.php`, `src/shared/Infrastructure/Observability/RequestId.php`, `src/shared/Infrastructure/Security/CsrfManager.php`, `src/shared/Infrastructure/Security/PasswordHasher.php`, `src/shared/Infrastructure/Security/PasswordHasherAdapter.php`, `src/shared/Infrastructure/Security/RateLimiter.php`, `src/shared/Infrastructure/Storage/GoogleDriveStorageAdapter.php`, `src/shared/Infrastructure/Storage/LocalStorageAdapter.php`, `src/shared/Infrastructure/Storage/StorageInterface.php`
- Nhóm `includes` (16 tệp): `src/includes/AiService.php`, `src/includes/SimpleQR.php`, `src/includes/auth.php`, `src/includes/footer.php`, `src/includes/header.php`, `src/includes/helpers/ASTHelper.php`, `src/includes/helpers/CryptoHelper.php`, `src/includes/helpers/PrivacyHelper.php`, `src/includes/helpers/RoundHelper.php`, `src/includes/lecturer_dashboard_data.php`, `src/includes/proxy_download.php`, `src/includes/security.php`, `src/includes/sidebar.php`, `src/includes/student_header.php`, `src/includes/student_navbar.php`, `src/includes/sync_service.php`
- Nhóm `config` (6 tệp): `src/config/db.php`, `src/config/destructive_guard.php`, `src/config/env.php`, `src/config/google_oauth.php`, `src/config/migrations.php`, `src/config/seed.php`
- Nhóm `classes` (1 tệp): `src/classes/CsrfManager.php`
- Nhóm `dev_tools` (4 tệp): `src/dev_tools/scratch/verify_final.php`, `src/dev_tools/scripts/generate_pro_demo_data.php`, `src/dev_tools/scripts/prepare_cert_demo.php`, `src/dev_tools/seed_student_data.php`

### 4.3. Danh sách đầy đủ 93 tệp `src/scripts/` và 62 tệp `src/scratch/` đã kiểm kê

- **`src/scripts/` (93 tệp):** `src/scripts/add_degree_column.php`, `src/scripts/ai/product_runtime.php`, `src/scripts/apply_fix_sql.php`, `src/scripts/automate_defense_scheduling.php`, `src/scripts/backup_db.php`, `src/scripts/bench_api.php`, `src/scripts/build_thao_demo.php`, `src/scripts/check_charset.php`, `src/scripts/check_dashboard_schema.php`, `src/scripts/check_deadlines_status.php`, `src/scripts/check_defenses.php`, `src/scripts/check_defenses_schema.php`, `src/scripts/check_ei_schema.php`, `src/scripts/check_ewr_schema.php`, `src/scripts/check_grades_schema.php`, `src/scripts/check_ip_schema.php`, `src/scripts/check_lec_defenses.php`, `src/scripts/check_lec_id.php`, `src/scripts/check_lecturer_ranks.php`, `src/scripts/check_letter_schema.php`, `src/scripts/check_letter_system.php`, `src/scripts/check_null_lecs.php`, `src/scripts/check_orphans.php`, `src/scripts/check_reg.php`, `src/scripts/check_reg_ids.php`, `src/scripts/check_relational_schema.php`, `src/scripts/check_reports_schema.php`, `src/scripts/check_roles_count.php`, `src/scripts/check_schema.php`, `src/scripts/check_settings_data.php`, `src/scripts/check_student_council.php`, `src/scripts/check_student_defense_full.php`, `src/scripts/check_student_thao.php`, `src/scripts/check_topics_schema.php`, `src/scripts/check_users.php`, `src/scripts/check_vectors.php`, `src/scripts/check_wr.php`, `src/scripts/cleanup_data.php`, `src/scripts/cli_guard.php`, `src/scripts/complete_eprofile_data.php`, `src/scripts/create_ai_table.php`, `src/scripts/create_checkins_table.php`, `src/scripts/create_demo_council.php`, `src/scripts/create_test_students.php`, `src/scripts/defense_healthcheck.php`, `src/scripts/delete_admin.php`, `src/scripts/diag_registrations.php`, `src/scripts/dump_schema.php`, `src/scripts/fix_admin.php`, `src/scripts/fix_all_vectors.php`, `src/scripts/fix_eligibility.php`, `src/scripts/fix_empty_roles.php`, `src/scripts/fix_lecturer_ranks.php`, `src/scripts/fix_roles_and_list.php`, `src/scripts/fix_thao_eligibility.php`, `src/scripts/full_schema_dump.php`, `src/scripts/get_admin_account.php`, `src/scripts/get_test_accounts.php`, `src/scripts/init_demo_vectors.php`, `src/scripts/init_integrity_demo.php`, `src/scripts/init_letter_demo.php`, `src/scripts/init_logbook_demo.php`, `src/scripts/init_thao_journal.php`, `src/scripts/list_lec_students.php`, `src/scripts/list_lecturers.php`, `src/scripts/list_remaining_users.php`, `src/scripts/list_tables.php`, `src/scripts/list_topics_fields.php`, `src/scripts/massive_seeder.php`, `src/scripts/migrations/create_mail_queue.php`, `src/scripts/patch_grades_table.php`, `src/scripts/populate_demo_data.php`, `src/scripts/reindex_vectors.php`, `src/scripts/repair_data.php`, `src/scripts/reset_and_list_accounts.php`, `src/scripts/restore_db.php`, `src/scripts/seed_demo_data.php`, `src/scripts/seed_large_b2b_data.php`, `src/scripts/seed_settings.php`, `src/scripts/set_supervisor.php`, `src/scripts/setup_dean_test.php`, `src/scripts/setup_sec_test.php`, `src/scripts/sync_erp_data.php`, `src/scripts/sync_registration_types.php`, `src/scripts/truncate_users.php`, `src/scripts/trust/anchor_finalized.php`, `src/scripts/trust/build_local_merkle.php`, `src/scripts/trust/sepolia_preflight.php`, `src/scripts/upgrade_grades_bm22.php`, `src/scripts/verify_password.php`, `src/scripts/verify_users.php`, `src/scripts/wipe_all_data.php`, `src/scripts/wipe_everything_really.php`
- **`src/scratch/` (62 tệp):** `src/scratch/add_grades_columns.php`, `src/scratch/apply_bm22_design.php`, `src/scratch/apply_bm23_design.php`, `src/scratch/apply_bm24_design.php`, `src/scratch/apply_bm25_design.php`, `src/scratch/apply_bm26a_design.php`, `src/scratch/autologin.php`, `src/scratch/batch_vectorize.php`, `src/scratch/check_65.php`, `src/scratch/check_aws_topic.php`, `src/scratch/check_cols.php`, `src/scratch/check_db.php`, `src/scratch/check_db_schema.php`, `src/scratch/check_discrepancies.php`, `src/scratch/check_grades_cols.php`, `src/scratch/check_grades_schema.php`, `src/scratch/check_latest_topics.php`, `src/scratch/check_placement.php`, `src/scratch/check_plagiarism_table.php`, `src/scratch/check_reg_65.php`, `src/scratch/check_registrations_schema.php`, `src/scratch/check_reports.php`, `src/scratch/check_scheduler_data.php`, `src/scratch/check_schema.php`, `src/scratch/check_stats.php`, `src/scratch/check_table.php`, `src/scratch/check_templates.php`, `src/scratch/check_thao.php`, `src/scratch/check_thao_reg_status.php`, `src/scratch/check_thao_reg_type.php`, `src/scratch/check_tsa_schema.php`, `src/scratch/check_users_schema.php`, `src/scratch/check_weekly_reports_schema.php`, `src/scratch/cli_guard.php`, `src/scratch/create_unlock_table.php`, `src/scratch/db_test.php`, `src/scratch/desc_table.php`, `src/scratch/dump_schema.php`, `src/scratch/final_clean.php`, `src/scratch/final_polished_bm22.php`, `src/scratch/final_redesign_bm22.php`, `src/scratch/final_standard_alignment_bm22.php`, `src/scratch/final_standard_bm22.php`, `src/scratch/find_internship.php`, `src/scratch/fix_design_errors_bm22.php`, `src/scratch/fix_inline_styles_bm22.php`, `src/scratch/get_admin.php`, `src/scratch/init_plagiarism_db.php`, `src/scratch/insert_demo_logbook.php`, `src/scratch/inspect_schema.php`, `src/scratch/install_templates.php`, `src/scratch/list_templates.php`, `src/scratch/realignment_v2_bm22.php`, `src/scratch/redesign_bm22.php`, `src/scratch/refine_bm22.php`, `src/scratch/setup_documents_table.php`, `src/scratch/setup_signing_tables.php`, `src/scratch/setup_templates_table.php`, `src/scratch/update_bm22_template.php`, `src/scratch/upgrade_grades_v2.php`, `src/scratch/verify_gs_integration.php`, `src/scratch/word_template_bm22.php`

### 4.4. Toàn bộ 435 tệp chi tiết trong `src/modules/`

- **Module `Academic` (30 tệp):** `src/modules/Academic/Application/AcademicDocumentWorkflow.php`, `src/modules/Academic/Application/CheckStudentEligibility.php`, `src/modules/Academic/Application/GetAcademicSettings.php`, `src/modules/Academic/Application/GetCurrentRound.php`, `src/modules/Academic/Application/GetLecturerProfile.php`, `src/modules/Academic/Application/GetStudentProfile.php`, `src/modules/Academic/Application/ManageAcademicRound.php`, `src/modules/Academic/Application/UpdateLecturerQuota.php`, `src/modules/Academic/Domain/AcademicDocumentPolicy.php`, `src/modules/Academic/Domain/AcademicDocumentRepositoryInterface.php`, `src/modules/Academic/Domain/AcademicDocumentTemplateCatalog.php`, `src/modules/Academic/Domain/AcademicRound.php`, `src/modules/Academic/Domain/AcademicRoundRepositoryInterface.php`, `src/modules/Academic/Domain/AcademicSettings.php`, `src/modules/Academic/Domain/AcademicSettingsRepositoryInterface.php`, `src/modules/Academic/Domain/AcademicYear.php`, `src/modules/Academic/Domain/LecturerProfile.php`, `src/modules/Academic/Domain/LecturerProfileRepositoryInterface.php`, `src/modules/Academic/Domain/Semester.php`, `src/modules/Academic/Domain/StudentProfile.php`, `src/modules/Academic/Domain/StudentProfileRepositoryInterface.php`, `src/modules/Academic/Infrastructure/SqlAcademicDocumentRepository.php`, `src/modules/Academic/Infrastructure/SqlAcademicRoundRepository.php`, `src/modules/Academic/Infrastructure/SqlAcademicSettingsRepository.php`, `src/modules/Academic/Infrastructure/SqlLecturerProfileRepository.php`, `src/modules/Academic/Infrastructure/SqlStudentProfileRepository.php`, `src/modules/Academic/Presentation/AcademicBridge.php`, `src/modules/Academic/Presentation/AcademicDocumentBridge.php`, `src/modules/Academic/Presentation/AcademicDocumentRenderer.php`, `src/modules/Academic/Presentation/views/academic_document_forms.php`
- **Module `Ddss` (32 tệp):** `src/modules/Ddss/Application/DdssService.php`, `src/modules/Ddss/Application/ExecuteVersionedPolicy.php`, `src/modules/Ddss/Application/ResolveWorkloadPolicy.php`, `src/modules/Ddss/Application/ResultDto.php`, `src/modules/Ddss/Domain/AcademicEligibilityPolicy.php`, `src/modules/Ddss/Domain/AssignmentMetrics.php`, `src/modules/Ddss/Domain/CouncilOptimizer.php`, `src/modules/Ddss/Domain/CouncilPolicy.php`, `src/modules/Ddss/Domain/DdssException.php`, `src/modules/Ddss/Domain/FunnelCalculator.php`, `src/modules/Ddss/Domain/Input.php`, `src/modules/Ddss/Domain/QuotaPrecedenceResolver.php`, `src/modules/Ddss/Domain/ReviewedSkillMap.php`, `src/modules/Ddss/Domain/ScopeGrant.php`, `src/modules/Ddss/Domain/ScopeProvider.php`, `src/modules/Ddss/Domain/SimulationRequest.php`, `src/modules/Ddss/Domain/SkillGapCalculator.php`, `src/modules/Ddss/Domain/Snapshot.php`, `src/modules/Ddss/Domain/SnapshotRepository.php`, `src/modules/Ddss/Domain/TrustProofPort.php`, `src/modules/Ddss/Domain/VersionedAcademicPolicy.php`, `src/modules/Ddss/Domain/WarningPolicy.php`, `src/modules/Ddss/Domain/WhatIfSimulator.php`, `src/modules/Ddss/Domain/WorkloadCalculator.php`, `src/modules/Ddss/Domain/WorkloadPolicy.php`, `src/modules/Ddss/Infrastructure/ExistingTrustProofAdapter.php`, `src/modules/Ddss/Infrastructure/JsonScopeProvider.php`, `src/modules/Ddss/Infrastructure/SqlSnapshotRepository.php`, `src/modules/Ddss/Presentation/DdssPresentationBridge.php`, `src/modules/Ddss/Presentation/Fixture/DdssFixtureAdapter.php`, `src/modules/Ddss/Presentation/Http/DdssEndpoint.php`, `src/modules/Ddss/Presentation/Reader/DdssReadOnlySqlReader.php`
- **Module `Defense` (39 tệp):** `src/modules/Defense/Application/ApproveDefenseResolution.php`, `src/modules/Defense/Application/AuthorizeDefenseFileDownload.php`, `src/modules/Defense/Application/BatchAutoSchedule.php`, `src/modules/Defense/Application/BatchVerifySoftCopy.php`, `src/modules/Defense/Application/CancelDefense.php`, `src/modules/Defense/Application/PersistScheduledDefenses.php`, `src/modules/Defense/Application/ReviewAdministrativeEligibility.php`, `src/modules/Defense/Application/ScheduleDefense.php`, `src/modules/Defense/Domain/AdministrativeEligibility.php`, `src/modules/Defense/Domain/AdministrativeEligibilityRepositoryInterface.php`, `src/modules/Defense/Domain/AdministrativeSoftCopyStatus.php`, `src/modules/Defense/Domain/ApprovalTokenGeneratorInterface.php`, `src/modules/Defense/Domain/CouncilMember.php`, `src/modules/Defense/Domain/CouncilRole.php`, `src/modules/Defense/Domain/CspSchedulePlanner.php`, `src/modules/Defense/Domain/CspSchedulerInterface.php`, `src/modules/Defense/Domain/DeanApprovalStatus.php`, `src/modules/Defense/Domain/DefenseArtifactRepositoryInterface.php`, `src/modules/Defense/Domain/DefenseCouncil.php`, `src/modules/Defense/Domain/DefenseCouncilRepositoryInterface.php`, `src/modules/Defense/Domain/DefenseRepositoryInterface.php`, `src/modules/Defense/Domain/DefenseSchedulingPolicy.php`, `src/modules/Defense/Domain/DefenseSession.php`, `src/modules/Defense/Domain/DefenseStatus.php`, `src/modules/Defense/Domain/DefenseTransactionInterface.php`, `src/modules/Defense/Domain/DigitalSignatureServiceInterface.php`, `src/modules/Defense/Domain/SecretaryReviewStatus.php`, `src/modules/Defense/Domain/SubmissionStatusGatewayInterface.php`, `src/modules/Defense/Infrastructure/CspSchedulerAdapter.php`, `src/modules/Defense/Infrastructure/DigitalSignatureAdapter.php`, `src/modules/Defense/Infrastructure/OpaqueApprovalTokenAdapter.php`, `src/modules/Defense/Infrastructure/SqlAcademicPeriodRepository.php`, `src/modules/Defense/Infrastructure/SqlAdministrativeEligibilityRepository.php`, `src/modules/Defense/Infrastructure/SqlDefenseArtifactRepository.php`, `src/modules/Defense/Infrastructure/SqlDefenseCouncilRepository.php`, `src/modules/Defense/Infrastructure/SqlDefenseRepository.php`, `src/modules/Defense/Infrastructure/SqlDefenseTransaction.php`, `src/modules/Defense/Infrastructure/SubmissionStatusGateway.php`, `src/modules/Defense/Presentation/DefenseBridge.php`
- **Module `Evaluation` (69 tệp):** `src/modules/Evaluation/Application/AcademicAssessmentWorkflow.php`, `src/modules/Evaluation/Application/ApplyDisciplinaryFailure.php`, `src/modules/Evaluation/Application/ApproveGradeUnlock.php`, `src/modules/Evaluation/Application/AssessmentDocumentQuery.php`, `src/modules/Evaluation/Application/AuthorizeEvaluationFileDownload.php`, `src/modules/Evaluation/Application/BindDefenseAcademicPeriod.php`, `src/modules/Evaluation/Application/CompleteProjectEvaluation.php`, `src/modules/Evaluation/Application/FinalizeGrade.php`, `src/modules/Evaluation/Application/GradeAuthorization.php`, `src/modules/Evaluation/Application/RecordGrade.php`, `src/modules/Evaluation/Application/RequestGradeUnlock.php`, `src/modules/Evaluation/Application/ResolveGradeAppeal.php`, `src/modules/Evaluation/Application/SignEnterpriseEvaluation.php`, `src/modules/Evaluation/Application/SubmitGradeAppeal.php`, `src/modules/Evaluation/Application/SubmitPostDefenseRevision.php`, `src/modules/Evaluation/Application/SubmitTp3Proof.php`, `src/modules/Evaluation/Application/UnifiedGradingWorkflow.php`, `src/modules/Evaluation/Application/VerifyEnterpriseEvaluation.php`, `src/modules/Evaluation/Application/VerifyPostDefenseRevision.php`, `src/modules/Evaluation/Domain/AcademicAssessmentRepositoryInterface.php`, `src/modules/Evaluation/Domain/AcademicPeriodRepositoryInterface.php`, `src/modules/Evaluation/Domain/AppealStatus.php`, `src/modules/Evaluation/Domain/AssessmentAppealUnlockAuditInterface.php`, `src/modules/Evaluation/Domain/AssessmentAuditRepositoryInterface.php`, `src/modules/Evaluation/Domain/AssessmentDocumentMetadataRepositoryInterface.php`, `src/modules/Evaluation/Domain/AssessmentRecordClassification.php`, `src/modules/Evaluation/Domain/Bm25SourceContract.php`, `src/modules/Evaluation/Domain/DefenseCouncilGatewayInterface.php`, `src/modules/Evaluation/Domain/EnterpriseEvaluationRepositoryInterface.php`, `src/modules/Evaluation/Domain/EnterpriseEvaluationSignature.php`, `src/modules/Evaluation/Domain/EvaluationTransactionInterface.php`, `src/modules/Evaluation/Domain/GradeActorGatewayInterface.php`, `src/modules/Evaluation/Domain/GradeAppeal.php`, `src/modules/Evaluation/Domain/GradeAppealRepositoryInterface.php`, `src/modules/Evaluation/Domain/GradeRecord.php`, `src/modules/Evaluation/Domain/GradeRepositoryInterface.php`, `src/modules/Evaluation/Domain/GradingPolicyResolver.php`, `src/modules/Evaluation/Domain/GradingStatus.php`, `src/modules/Evaluation/Domain/PenaltyLevel.php`, `src/modules/Evaluation/Domain/PostDefenseRepositoryInterface.php`, `src/modules/Evaluation/Domain/PostDefenseRevision.php`, `src/modules/Evaluation/Domain/PostDefenseStatus.php`, `src/modules/Evaluation/Domain/PostFinalizationTrustPortInterface.php`, `src/modules/Evaluation/Domain/RegistrationCompletionGatewayInterface.php`, `src/modules/Evaluation/Domain/RegulationAssessmentPolicy.php`, `src/modules/Evaluation/Domain/ScoreCalculationRule.php`, `src/modules/Evaluation/Domain/Tp3RepositoryInterface.php`, `src/modules/Evaluation/Domain/UnifiedGradingContract.php`, `src/modules/Evaluation/Domain/UnifiedGradingRepository.php`, `src/modules/Evaluation/Infrastructure/DefenseCouncilGateway.php`, `src/modules/Evaluation/Infrastructure/RegistrationCompletionGateway.php`, `src/modules/Evaluation/Infrastructure/SqlAcademicAssessmentRepository.php`, `src/modules/Evaluation/Infrastructure/SqlAssessmentDocumentMetadataRepository.php`, `src/modules/Evaluation/Infrastructure/SqlEnterpriseEvaluationRepository.php`, `src/modules/Evaluation/Infrastructure/SqlEvaluationTransaction.php`, `src/modules/Evaluation/Infrastructure/SqlGradeActorGateway.php`, `src/modules/Evaluation/Infrastructure/SqlGradeAppealRepository.php`, `src/modules/Evaluation/Infrastructure/SqlGradeRepository.php`, `src/modules/Evaluation/Infrastructure/SqlPostDefenseRepository.php`, `src/modules/Evaluation/Infrastructure/SqlTp3Repository.php`, `src/modules/Evaluation/Infrastructure/SqlUnifiedGradingRepository.php`, `src/modules/Evaluation/Presentation/AssessmentDocumentRenderer.php`, `src/modules/Evaluation/Presentation/EvaluationBridge.php`, `src/modules/Evaluation/Presentation/UnifiedGradingController.php`, `src/modules/Evaluation/Presentation/UnifiedGradingForm.php`, `src/modules/Evaluation/Presentation/views/assessment_document.php`, `src/modules/Evaluation/Presentation/views/assessment_document_v2.php`, `src/modules/Evaluation/Presentation/views/bm25_source_v1.php`, `src/modules/Evaluation/Presentation/views/source_assessor_forms_v1.php`
- **Module `Identity` (21 tệp):** `src/modules/Identity/Application/AuthenticateUser.php`, `src/modules/Identity/Application/AuthorizeAction.php`, `src/modules/Identity/Application/EnterpriseRegistrationGuard.php`, `src/modules/Identity/Application/GetCurrentUser.php`, `src/modules/Identity/Application/LogoutUser.php`, `src/modules/Identity/Application/PasswordRecoveryService.php`, `src/modules/Identity/Domain/AuthorizedEnterpriseContext.php`, `src/modules/Identity/Domain/PasswordResetRepositoryInterface.php`, `src/modules/Identity/Domain/Role.php`, `src/modules/Identity/Domain/SessionPortInterface.php`, `src/modules/Identity/Domain/User.php`, `src/modules/Identity/Domain/UserIdentity.php`, `src/modules/Identity/Domain/UserManagementPolicy.php`, `src/modules/Identity/Domain/UserRepositoryInterface.php`, `src/modules/Identity/Infrastructure/SessionAdapter.php`, `src/modules/Identity/Infrastructure/SessionManager.php`, `src/modules/Identity/Infrastructure/SqlEnterpriseAuthority.php`, `src/modules/Identity/Infrastructure/SqlPasswordResetRepository.php`, `src/modules/Identity/Infrastructure/SqlUserRepository.php`, `src/modules/Identity/Infrastructure/UserManagementGuard.php`, `src/modules/Identity/Presentation/IdentityBridge.php`
- **Module `Intelligence` (53 tệp):** `src/modules/Intelligence/Application/AnalyzeProjectHealth.php`, `src/modules/Intelligence/Application/RecommendTopicsForStudent.php`, `src/modules/Intelligence/Application/RetrieveRelevantTopics.php`, `src/modules/Intelligence/Application/SemanticSimilarityService.php`, `src/modules/Intelligence/Application/SupervisorRecommendationService.php`, `src/modules/Intelligence/Domain/Model/EmbeddingMetadata.php`, `src/modules/Intelligence/Domain/Model/EmbeddingUnavailable.php`, `src/modules/Intelligence/Domain/Model/EmbeddingVector.php`, `src/modules/Intelligence/Domain/Model/ProjectHealthAssessment.php`, `src/modules/Intelligence/Domain/Model/ProjectHealthSignal.php`, `src/modules/Intelligence/Domain/Model/ProjectHealthStatus.php`, `src/modules/Intelligence/Domain/Model/RankedTopicCandidate.php`, `src/modules/Intelligence/Domain/Model/RecommendationStatus.php`, `src/modules/Intelligence/Domain/Model/RetrievalMode.php`, `src/modules/Intelligence/Domain/Model/RetrievalProvenance.php`, `src/modules/Intelligence/Domain/Model/SimilarityResult.php`, `src/modules/Intelligence/Domain/Model/StudentDevelopmentSignal.php`, `src/modules/Intelligence/Domain/Model/SupervisorRecommendation.php`, `src/modules/Intelligence/Domain/Model/TopicRecommendation.php`, `src/modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php`, `src/modules/Intelligence/Domain/Port/DeadlineAwareSemanticProviderInterface.php`, `src/modules/Intelligence/Domain/Port/EmbeddingPortInterface.php`, `src/modules/Intelligence/Domain/Port/LexicalSearchIndexInterface.php`, `src/modules/Intelligence/Domain/Port/ProjectHealthSourceInterface.php`, `src/modules/Intelligence/Domain/Port/RecommendationRepositoryInterface.php`, `src/modules/Intelligence/Domain/Port/SemanticProviderPortInterface.php`, `src/modules/Intelligence/Domain/Port/StudentConstraintSourceInterface.php`, `src/modules/Intelligence/Domain/Port/TelemetryPortInterface.php`, `src/modules/Intelligence/Domain/Port/VectorSearchPortInterface.php`, `src/modules/Intelligence/Domain/ReadModel/LecturerIntelligenceView.php`, `src/modules/Intelligence/Domain/ReadModel/ProjectActivityReadModel.php`, `src/modules/Intelligence/Domain/ReadModel/StudentAcademicProfileView.php`, `src/modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php`, `src/modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php`, `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`, `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php`, `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php`, `src/modules/Intelligence/Infrastructure/Adapter/SqlRecommendationRepository.php`, `src/modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php`, `src/modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php`, `src/modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php`, `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php`, `src/modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php`, `src/modules/Intelligence/Infrastructure/Persistence/SqlStudentConstraintSource.php`, `src/modules/Intelligence/Presentation/IntelligenceBridge.php`, `src/modules/Intelligence/Presentation/ProjectHealthBridge.php`, `src/modules/Intelligence/Presentation/TopicRecommendationBridge.php`, `src/modules/Intelligence/Presentation/TopicRetrievalBridge.php`, `src/modules/Intelligence/Tests/benchmark_allocation_suite.php`, `src/modules/Intelligence/Tests/benchmark_gemini_live.php`, `src/modules/Intelligence/Tests/benchmark_recommendation_suite.php`, `src/modules/Intelligence/Tests/benchmark_retrieval_suite.php`, `src/modules/Intelligence/Tests/benchmark_telemetry_cost_suite.php`
- **Module `Profile` (15 tệp):** `src/modules/Profile/Application/GetElectronicAcademicProfile.php`, `src/modules/Profile/Application/ProfileProjectionPolicy.php`, `src/modules/Profile/Application/ReadModel/ElectronicAcademicProfile.php`, `src/modules/Profile/Domain/AuthorizedProfileScope.php`, `src/modules/Profile/Domain/CredentialLifecyclePolicy.php`, `src/modules/Profile/Domain/ProfileAccessQueryInterface.php`, `src/modules/Profile/Domain/ProfileOptionalEvidenceQueryInterface.php`, `src/modules/Profile/Domain/ProfileSourceQueryInterface.php`, `src/modules/Profile/Infrastructure/SqlAcademicCredentialRepository.php`, `src/modules/Profile/Infrastructure/SqlProfileAccessQuery.php`, `src/modules/Profile/Infrastructure/SqlProfileOptionalEvidenceQuery.php`, `src/modules/Profile/Infrastructure/SqlProfileSourceQuery.php`, `src/modules/Profile/Presentation/AcademicCredentialBridge.php`, `src/modules/Profile/Presentation/ElectronicProfileView.php`, `src/modules/Profile/Presentation/ProfileBridge.php`
- **Module `Registration` (44 tệp):** `src/modules/Registration/Application/AllocateRegistrations.php`, `src/modules/Registration/Application/ApproveCancellation.php`, `src/modules/Registration/Application/ApproveRegistration.php`, `src/modules/Registration/Application/ChangeInternshipEnterprise.php`, `src/modules/Registration/Application/GetStudentRegistration.php`, `src/modules/Registration/Application/ManageIntroductionLetters.php`, `src/modules/Registration/Application/RecordGuidanceFeedback.php`, `src/modules/Registration/Application/RecordProjectStart.php`, `src/modules/Registration/Application/RegisterTopic.php`, `src/modules/Registration/Application/RejectCancellation.php`, `src/modules/Registration/Application/RejectRegistration.php`, `src/modules/Registration/Application/RequestCancellation.php`, `src/modules/Registration/Application/SuspendInternship.php`, `src/modules/Registration/Application/TerminateGuidance.php`, `src/modules/Registration/Application/TransferRegistrationSupervisor.php`, `src/modules/Registration/Domain/AcademicGatewayInterface.php`, `src/modules/Registration/Domain/AllocationMatcherInterface.php`, `src/modules/Registration/Domain/CancellationRequest.php`, `src/modules/Registration/Domain/CancellationRequestRepositoryInterface.php`, `src/modules/Registration/Domain/CancellationRequestStatus.php`, `src/modules/Registration/Domain/DisciplinaryFailureGatewayInterface.php`, `src/modules/Registration/Domain/GaleShapleyMatcher.php`, `src/modules/Registration/Domain/InternshipTransitionPolicy.php`, `src/modules/Registration/Domain/InternshipTransitionRepositoryInterface.php`, `src/modules/Registration/Domain/IntroductionLetterPolicy.php`, `src/modules/Registration/Domain/IntroductionLetterRepositoryInterface.php`, `src/modules/Registration/Domain/ProjectStartRepositoryInterface.php`, `src/modules/Registration/Domain/Registration.php`, `src/modules/Registration/Domain/RegistrationRepositoryInterface.php`, `src/modules/Registration/Domain/RegistrationStatus.php`, `src/modules/Registration/Domain/RegistrationTransactionInterface.php`, `src/modules/Registration/Domain/SupervisorTransferRepositoryInterface.php`, `src/modules/Registration/Domain/TopicGatewayInterface.php`, `src/modules/Registration/Infrastructure/AcademicGateway.php`, `src/modules/Registration/Infrastructure/EvaluationDisciplinaryFailureAdapter.php`, `src/modules/Registration/Infrastructure/SqlCancellationRequestRepository.php`, `src/modules/Registration/Infrastructure/SqlEnterpriseInternshipWorkflow.php`, `src/modules/Registration/Infrastructure/SqlInternshipTransitionRepository.php`, `src/modules/Registration/Infrastructure/SqlIntroductionLetterRepository.php`, `src/modules/Registration/Infrastructure/SqlRegistrationRepository.php`, `src/modules/Registration/Infrastructure/SqlRegistrationTransaction.php`, `src/modules/Registration/Infrastructure/SqlSupervisorTransferRepository.php`, `src/modules/Registration/Infrastructure/TopicGateway.php`, `src/modules/Registration/Presentation/RegistrationBridge.php`
- **Module `Submission` (49 tệp):** `src/modules/Submission/Application/AuthorizeFileDownload.php`, `src/modules/Submission/Application/ClearOutlineIntegrity.php`, `src/modules/Submission/Application/InitializeWeeklyReports.php`, `src/modules/Submission/Application/RescanOutline.php`, `src/modules/Submission/Application/ReviewFinalThesis.php`, `src/modules/Submission/Application/ReviewOutline.php`, `src/modules/Submission/Application/ReviewWeeklyReport.php`, `src/modules/Submission/Application/RunCodeIntegrityScan.php`, `src/modules/Submission/Application/SubmitFinalThesis.php`, `src/modules/Submission/Application/SubmitInternshipFinal.php`, `src/modules/Submission/Application/SubmitOutline.php`, `src/modules/Submission/Application/SubmitWeeklyReport.php`, `src/modules/Submission/Domain/ArchiveValidatorInterface.php`, `src/modules/Submission/Domain/ArtifactReference.php`, `src/modules/Submission/Domain/ArtifactRepositoryInterface.php`, `src/modules/Submission/Domain/FinalSubmission.php`, `src/modules/Submission/Domain/FinalSubmissionStatus.php`, `src/modules/Submission/Domain/IntegrityScannerInterface.php`, `src/modules/Submission/Domain/InternshipSubmissionAuthorizationInterface.php`, `src/modules/Submission/Domain/Outline.php`, `src/modules/Submission/Domain/OutlineCheckStateRepositoryInterface.php`, `src/modules/Submission/Domain/OutlineReceiptRepositoryInterface.php`, `src/modules/Submission/Domain/OutlineReceiptVersion.php`, `src/modules/Submission/Domain/OutlineStatus.php`, `src/modules/Submission/Domain/PlagiarismAssessment.php`, `src/modules/Submission/Domain/PlagiarismStatus.php`, `src/modules/Submission/Domain/RegistrationGatewayInterface.php`, `src/modules/Submission/Domain/RegistrationSummary.php`, `src/modules/Submission/Domain/StoredArtifactReaderInterface.php`, `src/modules/Submission/Domain/SubmissionRepositoryInterface.php`, `src/modules/Submission/Domain/SubmissionTransactionInterface.php`, `src/modules/Submission/Domain/WeeklyReport.php`, `src/modules/Submission/Domain/WeeklyReportRepositoryInterface.php`, `src/modules/Submission/Domain/WeeklyReportStatus.php`, `src/modules/Submission/Infrastructure/CodeIntegrityScan.php`, `src/modules/Submission/Infrastructure/IntegrityScannerAdapter.php`, `src/modules/Submission/Infrastructure/LocalArtifactPath.php`, `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php`, `src/modules/Submission/Infrastructure/RegistrationGateway.php`, `src/modules/Submission/Infrastructure/SqlArtifactRepository.php`, `src/modules/Submission/Infrastructure/SqlCodeIntegrityRepository.php`, `src/modules/Submission/Infrastructure/SqlInternshipSubmissionAuthorization.php`, `src/modules/Submission/Infrastructure/SqlOutlineReceiptRepository.php`, `src/modules/Submission/Infrastructure/SqlSubmissionRepository.php`, `src/modules/Submission/Infrastructure/SqlSubmissionTransaction.php`, `src/modules/Submission/Infrastructure/SqlWeeklyReportRepository.php`, `src/modules/Submission/Infrastructure/StoredArtifactReader.php`, `src/modules/Submission/Infrastructure/ZipSubmissionValidator.php`, `src/modules/Submission/Presentation/SubmissionBridge.php`
- **Module `SupervisionSupport` (3 tệp):** `src/modules/SupervisionSupport/Domain/SupervisionSupportPolicy.php`, `src/modules/SupervisionSupport/Infrastructure/SqlSupervisionSupportRepository.php`, `src/modules/SupervisionSupport/Presentation/SupervisionSupportBridge.php`
- **Module `Topics` (30 tệp):** `src/modules/Topics/Application/ApproveTopic.php`, `src/modules/Topics/Application/ApproveTopicChange.php`, `src/modules/Topics/Application/ApproveTopicTransfer.php`, `src/modules/Topics/Application/CreateTopic.php`, `src/modules/Topics/Application/DeleteTopic.php`, `src/modules/Topics/Application/ProposeTopic.php`, `src/modules/Topics/Application/RejectTopic.php`, `src/modules/Topics/Application/RejectTopicChange.php`, `src/modules/Topics/Application/RequestTopicChange.php`, `src/modules/Topics/Application/RequestTopicTransfer.php`, `src/modules/Topics/Application/SearchTopics.php`, `src/modules/Topics/Application/ValidateTopicTitle.php`, `src/modules/Topics/Domain/AcademicEligibilityGatewayInterface.php`, `src/modules/Topics/Domain/Topic.php`, `src/modules/Topics/Domain/TopicApprovalStatus.php`, `src/modules/Topics/Domain/TopicChangeRequest.php`, `src/modules/Topics/Domain/TopicChangeRequestRepositoryInterface.php`, `src/modules/Topics/Domain/TopicRepositoryInterface.php`, `src/modules/Topics/Domain/TopicSource.php`, `src/modules/Topics/Domain/TopicStatus.php`, `src/modules/Topics/Domain/TopicTransferRequest.php`, `src/modules/Topics/Domain/TopicTransferRequestRepositoryInterface.php`, `src/modules/Topics/Domain/TopicType.php`, `src/modules/Topics/Domain/TopicWorkflowRepositoryInterface.php`, `src/modules/Topics/Infrastructure/AcademicEligibilityGateway.php`, `src/modules/Topics/Infrastructure/SqlTopicChangeRequestRepository.php`, `src/modules/Topics/Infrastructure/SqlTopicRepository.php`, `src/modules/Topics/Infrastructure/SqlTopicTransferRequestRepository.php`, `src/modules/Topics/Infrastructure/SqlTopicWorkflowRepository.php`, `src/modules/Topics/Presentation/TopicBridge.php`
- **Module `Trust` (50 tệp):** `src/modules/Trust/Application/AnchorFinalizedFacts.php`, `src/modules/Trust/Application/CredentialIssuanceService.php`, `src/modules/Trust/Application/CredentialVerificationService.php`, `src/modules/Trust/Application/FinalizeTrustIssuanceService.php`, `src/modules/Trust/Application/IssueCredential.php`, `src/modules/Trust/Application/MerkleBatchService.php`, `src/modules/Trust/Application/TimestampCredential.php`, `src/modules/Trust/Application/VerifyAcademicProof.php`, `src/modules/Trust/Application/VerifyCredential.php`, `src/modules/Trust/Application/VerifyFinalizedFactProof.php`, `src/modules/Trust/Domain/Exception/TimestampVerificationException.php`, `src/modules/Trust/Domain/Model/AcademicCredential.php`, `src/modules/Trust/Domain/Model/AnchorRecord.php`, `src/modules/Trust/Domain/Model/FinalizedAcademicFact.php`, `src/modules/Trust/Domain/Model/MerkleProof.php`, `src/modules/Trust/Domain/Model/MerkleTree.php`, `src/modules/Trust/Domain/Model/Rfc3161TransportResponse.php`, `src/modules/Trust/Domain/Model/TimestampEvidence.php`, `src/modules/Trust/Domain/Model/TimestampTarget.php`, `src/modules/Trust/Domain/Model/TimestampVerificationStatus.php`, `src/modules/Trust/Domain/Port/AnchorEvidenceRepositoryInterface.php`, `src/modules/Trust/Domain/Port/BlockchainAnchorPortInterface.php`, `src/modules/Trust/Domain/Port/CanonicalizerInterface.php`, `src/modules/Trust/Domain/Port/ChainEvidencePortInterface.php`, `src/modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php`, `src/modules/Trust/Domain/Port/CredentialSignerInterface.php`, `src/modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php`, `src/modules/Trust/Domain/Port/Rfc3161TransportInterface.php`, `src/modules/Trust/Domain/Port/TrustedTimestampPortInterface.php`, `src/modules/Trust/Domain/Port/TsaRecordEvidenceReaderInterface.php`, `src/modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php`, `src/modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php`, `src/modules/Trust/Infrastructure/Blockchain/NodeSepoliaClient.php`, `src/modules/Trust/Infrastructure/Blockchain/SepoliaBlockchainAdapter.php`, `src/modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php`, `src/modules/Trust/Infrastructure/Integration/PostFinalizationTrustAdapter.php`, `src/modules/Trust/Infrastructure/Persistence/FileAnchorEvidenceRepository.php`, `src/modules/Trust/Infrastructure/Persistence/SqlFinalizedAcademicFactReader.php`, `src/modules/Trust/Infrastructure/Persistence/SqlIssuedAcademicCredentialFactReader.php`, `src/modules/Trust/Infrastructure/Persistence/SqlPublicCredentialFactReader.php`, `src/modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php`, `src/modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php`, `src/modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialVerifier.php`, `src/modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php`, `src/modules/Trust/Infrastructure/Timestamp/CurlRfc3161Transport.php`, `src/modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php`, `src/modules/Trust/Presentation/TrustBridge.php`, `src/modules/Trust/Tests/benchmark_merkle_batch.php`, `src/modules/Trust/Tests/benchmark_merkle_cpu_robust.php`, `src/modules/Trust/Tests/benchmark_tamper_suite.php`

### 4.5. Tài nguyên JavaScript (`src/assets/js/`) và thành phần phụ trợ đa ngôn ngữ

- **JavaScript (8 tệp):** `src/assets/js/dashboard-refresher.js`, `src/assets/js/ddss-dashboard.js`, `src/assets/js/global-search.js`, `src/assets/js/main.js`, `src/assets/js/notification-center.js`, `src/assets/js/sidebar.js`, `src/assets/js/spa-navigation.js`, `src/assets/js/student-theme.js`
- **Thành phần phụ trợ (5 tệp):** `docker/embedding/app.py`, `docker/embedding/download_model.py`, `src/defense/scenarios.md`, `src/landing_pro.html`, `src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol`

## 5. Danh mục toàn bộ 127 tệp kiểm thử trong `src/tests/`

- **Tệp đã đăng ký trong bộ điều phối `src/tests/run_all.php` (55 tệp):** `src/tests/test_academic_module.php`, `src/tests/test_advanced_features.php`, `src/tests/test_ai02_authorized_retrieval.php`, `src/tests/test_ai03_recommendation_constraints.php`, `src/tests/test_ai04_project_health.php`, `src/tests/test_auth_hardening.php`, `src/tests/test_b2b_portal.php`, `src/tests/test_compliance_rules.php`, `src/tests/test_defense_module.php`, `src/tests/test_ep02_profile_read_model.php`, `src/tests/test_evaluation_module.php`, `src/tests/test_failure_independence.php`, `src/tests/test_http_smoke.php`, `src/tests/test_identity_module.php`, `src/tests/test_m72a_presentation_boundaries.php`, `src/tests/test_m72b_service_boundaries.php`, `src/tests/test_m73_operational_readiness.php`, `src/tests/test_m74_deployment_performance.php`, `src/tests/test_m75_final_readiness.php`, `src/tests/test_m81_dataset_lineage.php`, `src/tests/test_m82_intelligence_boundaries.php`, `src/tests/test_m82_qdrant_integration.php`, `src/tests/test_m83_retrieval_benchmarks.php`, `src/tests/test_m84_empirical.php`, `src/tests/test_m84_recommendation_constraints.php`, `src/tests/test_m85_allocation_benchmarks.php`, `src/tests/test_m85_empirical.php`, `src/tests/test_m85_property_based_allocation.php`, `src/tests/test_m86_empirical.php`, `src/tests/test_m86_telemetry_cost.php`, `src/tests/test_m8_qdrant_e2.php`, `src/tests/test_m91_canonicalization_vc.php`, `src/tests/test_m92_merkle_evm.php`, `src/tests/test_m93_batch_empirical.php`, `src/tests/test_m93_tamper_empirical.php`, `src/tests/test_m93_trust_benchmarks.php`, `src/tests/test_m9_rfc8785_conformance.php`, `src/tests/test_matching.php`, `src/tests/test_mc1_http_authorization.php`, `src/tests/test_mc1_user_management.php`, `src/tests/test_p0_security.php`, `src/tests/test_p1_csrf_matrix.php`, `src/tests/test_p1_security.php`, `src/tests/test_p1_xss_output.php`, `src/tests/test_privacy.php`, `src/tests/test_registration_module.php`, `src/tests/test_review2_remediation.php`, `src/tests/test_runner_integrity.php`, `src/tests/test_scheduler.php`, `src/tests/test_security_integrity.php`, `src/tests/test_shared_infrastructure.php`, `src/tests/test_submission_module.php`, `src/tests/test_topics_module.php`, `src/tests/test_tr01_credential_foundation.php`, `src/tests/test_tr02_rfc3161_foundation.php`

- **Tệp kiểm thử độc lập chưa nối vào `run_all.php` (72 tệp):** `src/tests/test_academic_document_department_scope.php`, `src/tests/test_academic_document_http.php`, `src/tests/test_academic_document_templates.php`, `src/tests/test_academic_document_workflow.php`, `src/tests/test_academic_round_integrity.php`, `src/tests/test_ai01_provider_provenance.php`, `src/tests/test_ai_code_flow01.php`, `src/tests/test_ai_code_flow01_e2e.php`, `src/tests/test_ai_emb_01_real_local.php`, `src/tests/test_ai_service_connector.php`, `src/tests/test_ai_up_sec01.php`, `src/tests/test_ai_up_sec_h2.php`, `src/tests/test_aux_integrations_restore.php`, `src/tests/test_aux_local_runtime.php`, `src/tests/test_aux_tls_contract.php`, `src/tests/test_baseline_inherited_successor.php`, `src/tests/test_bm25_reconcile.php`, `src/tests/test_candidate_discovery_optin.php`, `src/tests/test_council_document_complete.php`, `src/tests/test_council_document_flow.php`, `src/tests/test_council_xss_view_offline.php`, `src/tests/test_d01_d02_remediation.php`, `src/tests/test_d03_d04_d05_remediation.php`, `src/tests/test_d11_db_bootstrap_exit.php`, `src/tests/test_ddss_academic_application.php`, `src/tests/test_ddss_academic_intelligence.php`, `src/tests/test_ddss_academic_presentation.php`, `src/tests/test_ddss_api_contract.php`, `src/tests/test_ddss_core.php`, `src/tests/test_ddss_http_integration.php`, `src/tests/test_ddss_rc11_integration.php`, `src/tests/test_ddss_registry_permissions.php`, `src/tests/test_ddss_regulatory_policy.php`, `src/tests/test_ddss_repository.php`, `src/tests/test_ddss_ui.php`, `src/tests/test_defense_ai_status_ui.php`, `src/tests/test_defense_global_search_security.php`, `src/tests/test_defense_notifications_contract.php`, `src/tests/test_document_qr.php`, `src/tests/test_domain_capability_repair.php`, `src/tests/test_enterprise_authorization_integrity.php`, `src/tests/test_enterprise_routes_activation.php`, `src/tests/test_eprofile_ui_matrix.php`, `src/tests/test_grading_remediation.php`, `src/tests/test_internship_full_flow.php`, `src/tests/test_introduction_letter_period.php`, `src/tests/test_onchain_anchoring_flow.php`, `src/tests/test_outline_cleanup_audit.php`, `src/tests/test_outline_receipt_atomic.php`, `src/tests/test_p01_sql_profile_scope.php`, `src/tests/test_p0_p1_p2_remediation.php`, `src/tests/test_qa0_concurrency_race.php`, `src/tests/test_qa0_internship_e2e.php`, `src/tests/test_qa0_thesis_e2e.php`, `src/tests/test_qdrant_contract.php`, `src/tests/test_regulation_assessment.php`, `src/tests/test_regulation_assessment_http.php`, `src/tests/test_replay_verification_negative.php`, `src/tests/test_supervision_support_flow.php`, `src/tests/test_today_e_profile_view.php`, `src/tests/test_tr02i_application_integration.php`, `src/tests/test_tr02i_concurrency.php`, `src/tests/test_tr02i_setup.php`, `src/tests/test_tr02i_worker.php`, `src/tests/test_tr03_local_merkle.php`, `src/tests/test_tr04_anchor_flow.php`, `src/tests/test_tr04_preflight.php`, `src/tests/test_tr04_profile_views.php`, `src/tests/test_ui01_student_profile.php`, `src/tests/test_unified_grading.php`, `src/tests/test_ux0_responsive_structure.php`, `src/tests/test_wave1_outline_decoupling.php`
