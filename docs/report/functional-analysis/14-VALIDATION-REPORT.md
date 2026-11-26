# Báo Cáo Kiểm Định Chất Lượng Và Độ Bao Phủ Phân Tích Chức Năng (Validation Report)

Tài liệu này ghi nhận kết quả chạy bộ kiểm định chéo tự động trên toàn bộ **72 tệp tài liệu đầu ra** trong `docs/report/functional-analysis/` nhằm chứng thực tính đầy đủ, tính nhất quán định danh, độ bao phủ mã nguồn/cơ sở dữ liệu và tiêu chuẩn văn phong học thuật.

## 1. Tổng hợp số liệu nghiệm thu sau kiểm định

| Hạng mục nghiệm thu | Số lượng xác minh | Tỷ lệ bao phủ / Kết quả |
|---|---:|---|
| Tổng số tệp tài liệu và sơ đồ đã xuất bản | **72** | 16 tệp gốc + 20 tệp `functions/` + 6 tệp `use-cases/` + 30 tệp `diagrams/` |
| Số lượng tác nhân nghiệp vụ & hệ thống | **9** | 100% vai trò trong `Role.php` (7) + Public Verifier + External Systems |
| Số lượng nhóm chức năng (`G01`–`G20`) | **20** | 100% nhóm nghiệp vụ có tệp phân tích chuyên sâu độc lập |
| Số lượng chức năng chính (`FN-G01-01`..`FN-G20-05`) | **97** | 97/97 (100%) đạt đủ 19 mục `a.`–`s.`, bảng 6 cột `f.` và 4 cột `h.` |
| Số lượng chức năng con (`FN-Gxx-yy.z`) | **259** | 259/259 (100%) có mã định danh duy nhất và đối chiếu với `03-FUNCTION-CATALOG.md` |
| Số lượng yêu cầu chức năng (`FR-G01-01`..`FR-G20-05`) | **97** | 97/97 (100%) truy vết hai chiều trong `05` và ma trận 9 cột `11` |
| Số lượng Use Case chuẩn hóa không trùng lặp (`UC-*`) | **85** | 85/85 (100%) đặc tả đủ bảng 13 thuộc tính trong `use-cases/UC-01..UC-06.md` |
| Số lượng quy tắc nghiệp vụ (`BR-*`) | **288** | 288/288 (100%) trích xuất từ mã nguồn và tổng hợp tại `07-BUSINESS-RULES.md` |
| Số lượng bảng CSDL `SCHEMA-CANON-V3` được đối chiếu | **57 / 57** | **100,00%** (545 cột, 100 khóa ngoại vật lý, 0 bảng cô lập) |
| Số lượng điểm đầu cuối thực thi (UI/API/AJAX/Cron) | **197 / 197** | **100,00%** điểm đầu cuối được kiểm kê xác thực, CSRF và ánh xạ chức năng |
| Tổng số tệp PHP ứng dụng được kiểm kê (`15-SOURCE-EVIDENCE.md`) | **882 / 882** | **100,00%** tệp PHP ngoài `vendor/` và `tests/` + 127 tệp kiểm thử |

## 2. Kết quả 9 cổng kiểm tra tự động (Automated Quality Gates)

| STT | Hạng mục kiểm định tự động | Trạng thái | Chi tiết kết quả xác minh |
|---:|---|---|---|
| 1 | Tệp tài liệu gốc (Root Markdown) | **PASS** | 16/16 tệp hợp lệ |
| 2 | Tệp nhóm chức năng (`functions/G01..G20.md`) | **PASS** | 20/20 tệp, 97 FN, 259 chức năng con, 288 BR, 0 lỗi cấu trúc, 0 rò rỉ đường dẫn trong b..r |
| 3 | Tệp đặc tả Use Case (`use-cases/UC-01..UC-06.md`) | **PASS** | 6/6 tệp, 85/85 Use Case duy nhất, 0 lỗi bảng 13 thuộc tính |
| 4 | Tệp sơ đồ UML/BFD (`diagrams/`) | **PASS** | 29/29 tệp PlantUML hợp lệ + 1 hướng dẫn StarUML (105623 bytes) |
| 5 | Đối chiếu truy vết ID xuyên tài liệu (`FN`, `Sub-FN`, `FR`, `BR`, `UC`) | **PASS** | FN trong 03: 97/97; Sub-FN trong 03: 259/259; FR trong 05: 97/97; FR trong 11: 97/97; BR trong 07: 288/288; UC trong 08: 85/85 |
| 6 | Độ bao phủ CSDL & Điểm đầu cuối trong `15-SOURCE-EVIDENCE.md` | **PASS** | Bảng CSDL: 57/57 (100%); Điểm đầu cuối thực thi: 197/197 (100%); Tệp PHP: 882/882 (100%) |
| 7 | Kiểm tra không chứa Emoji và không lộ khóa bí mật | **PASS** | Quét 72 tệp: 0 tệp chứa emoji, 0 tệp lộ secret |
| 8 | Kiểm tra văn phong học thuật thuần túy của `13-REPORT-READY-CONTENT.md` | **PASS** | Khối mã thô: 0; Đường dẫn mã nguồn thô: 0 |
| 9 | Bảo toàn lược đồ CSDL & tài liệu LaTeX ngoài phạm vi (`Read-Only Schema & Deferred LaTeX`) | **PASS** | Đã cập nhật và đồng bộ gói sửa lỗi P0/P1/P2 trong `src/` sang container `st-twin-web-20261102`; 0 chỉnh sửa lược đồ CSDL (`SCHEMA_CHANGE = FORBIDDEN`) và 0 chỉnh sửa `docs/report/latex_studio/` |

## 3. Phân bố trạng thái triển khai của 97 chức năng hệ thống

| Nhãn trạng thái chuẩn (verbatim) | Số chức năng (`FN`) | Tỷ lệ (%) |
|---|---:|---:|
| `Đã triển khai và có bằng chứng hoạt động` | 10 | 10,31% |
| `Đã triển khai nhưng còn hạn chế` | 71 | 73,20% |
| `Đang triển khai hoặc chưa hoàn chỉnh` | 15 | 15,46% |
| `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm` | 1 | 1,03% |
| `Được đề xuất nhưng chưa triển khai` | 0 | 0,00% |
| `Chưa đủ bằng chứng để xác định` | 0 | 0,00% |
| **Tổng cộng** | **97** | **100,00%** |

## 4. Ghi nhận trung thực các giới hạn kiểm chứng và tồn đọng thực tế

1. **Giới hạn kiểm chứng môi trường dịch vụ ngoài:** Các tích hợp phụ thuộc hạ tầng mạng bên ngoài gồm Google Gemini API (`models/gemini-embedding-2`, từng ghi nhận lỗi hạn mức `HTTP 429`), máy chủ chuyển tiếp SMTP thực tế, Google OAuth/Drive và mạng Ethereum Sepolia (`0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`) được xác minh thông qua mã nguồn adapter, nhật ký bằng chứng hiện có (`CAPABILITY_STATE_MATRIX.md`) và cơ chế hạ cấp an toàn, không tự suy diễn hiệu năng thời gian thực ngoài phạm vi bằng chứng.

2. **Xung đột nguồn quy chế đào tạo:** Tệp quy chế địa phương tham chiếu QĐ 339/QĐ-ĐHKTCN hiện ở trạng thái dự thảo (`DRAFT_CONFIRMED; CONFLICTING`), dẫn tới các cổng chính sách an toàn trong `UnifiedGradingWorkflow` và `ResolveGradeAppeal` đang khóa các thao tác chấm điểm/phúc khảo chính thức ở trạng thái `POLICY_PENDING`.

3. **Các điểm tồn đọng đã xác minh còn mở sau đợt sửa P0/P1/P2:** (a) Các lỗi P0/P1/P2 cốt lõi ở `student/profile.php`, `admin/late_submissions.php`, `dean/exception_requests.php`, `cron/weekly_logbook_reminder.php`, `admin/export_student_profile.php`, `lecturer/support-requests.php`, `dean/support-cases.php`, `cron/process_mail_queue.php` và gỡ bế tắc `clearOutlineIntegrity` đã được khắc phục và chứng thực; (b) Vẫn còn tồn đọng chưa sửa ở đợt này: thiếu CSRF tại `admin/export_center.php` / `api/export_bulk.php` (đang bị khóa kiểm tra bởi `CSRF-23`), `cron/check_deadline.php` thiếu chặn `PHP_SAPI !== 'cli'`, thiếu scheduler Cron chạy sẵn trong `docker-compose.yml`, `student/dashboard.php` còn hiển thị `users.skills` chỉ đọc, và một số màn hình/lược đồ phụ vẫn lệch so với `database/schema_canon_v3.sql` (`system_settings.updated_by` và `announcements.created_by` không tồn tại trên CSDL `st_cert_faculty_twin_demo_20261102` trong container).

## 5. Kết quả thực thi kiểm thử thực tế trong container `st-twin-web-20261102`

Toàn bộ phần kiểm thử được chạy trực tiếp sau khi đồng bộ mã nguồn sang `/home/wann/Projects/Smart-Thesis-Progress-Final` và kiểm tra kết nối DB (`DB_OK=1`). Không ghi nhận kết quả "pass toàn bộ" trái thực tế:

### 5.1. Kiểm thử mục tiêu xác nhận khắc phục P0/P1/P2 (PASS)
- `src/tests/test_p0_p1_p2_remediation.php`: **8 PASSED, 0 FAILED (`exit 0`)**.
- `src/tests/test_ui01_student_profile.php`: **3/3 PASS (`exit 0`)**.
- `src/tests/test_candidate_discovery_optin.php`: **7 PASSED, 0 FAILED (`exit 0`)**.
- `src/tests/test_supervision_support_flow.php`: **16/16 PASS (`exit 0`)**.
- `src/tests/test_p1_csrf_matrix.php`: **36 PASSED, 0 FAILED**.
- `src/tests/test_p1_xss_output.php`: **42/42 passed, 0 failed**.
- `src/tests/test_m72b_service_boundaries.php`: **15 passed, 0 failed**.

### 5.2. Bộ điều phối `src/tests/run_all.php` (55 suite đăng ký, `exit_code = 1`)
- **MANDATORY (39 suite):** **33 PASSED**, **6 FAILED**, 0 BLOCKED, 0 SKIPPED:
  1. `SUITE-08` (`test_evaluation_module.php`): thất bại do yêu cầu CSDL chấm điểm cô lập (`ISOLATED_GRADING_TEST_ENV_REQUIRED`, `st_cert_grading_*` trên `st04e/st04f-mysql`).
  2. `SUITE-21` (`test_m72a_presentation_boundaries.php`): `19/20 passed, 1 failed` (`PRES-04-ENV: ISOLATED_GRADING_TEST_ENV_REQUIRED`).
  3. `SUITE-23` (`test_m73_operational_readiness.php`): `27 PASSED, 1 FAILED` (`BOOTSTRAP-03`).
  4. `SUITE-24` (`test_m74_deployment_performance.php`): `16/18 PASS, 2 FAIL` (bao gồm `PERF-06`).
  5. `SUITE-25` (`test_m75_final_readiness.php`): `10/11 PASS, 1 FAIL` (`FINAL-DEPLOY: Effective Compose evidence required; render_baseline_compose.py`).
  6. `SUITE-26` (`test_http_smoke.php`): thất bại tại `UnifiedGradingTestFixture::environmentGuard` sau khi kiểm tra `GET /login.php` trả HTTP 200.
- **OPTIONAL (16 suite):** **14 PASSED**, **2 BLOCKED_OPTIONAL** (`SUITE-36` `test_m8_qdrant_e2.php` và `SUITE-40` `test_m82_qdrant_integration.php` với lý do `QDRANT_NOT_RUNNING`), 0 FAILED.

### 5.3. Bộ kiểm thử độc lập (72 tệp ngoài `run_all.php`)
- **30 PASSED thực chứng:** gồm `test_p0_p1_p2_remediation.php`, `test_ui01_student_profile.php`, `test_candidate_discovery_optin.php`, `test_supervision_support_flow.php`, `test_aux_integrations_restore.php` (45/45), `test_eprofile_ui_matrix.php` (38/38), `test_p01_sql_profile_scope.php` (3/3), `test_ddss_core.php` (73/73), `test_ddss_academic_intelligence.php` (93/93), `test_ddss_regulatory_policy.php` (97/97), `test_ddss_ui.php` (16/16), `test_ddss_registry_permissions.php` (4/4), `test_tr02i_application_integration.php` (4/4), `test_tr03_local_merkle.php` (12/12), `test_tr04_anchor_flow.php` (36/36), `test_tr04_preflight.php` (6/6), `test_tr04_profile_views.php` (9/9), `test_onchain_anchoring_flow.php` (17/17), `test_replay_verification_negative.php`, `test_enterprise_routes_activation.php` (6/6), `test_ux0_responsive_structure.php` (7/7), `test_unified_grading.php`, `test_grading_remediation.php`, `test_academic_document_templates.php`, `test_ai01_provider_provenance.php` (21/21), `test_ai_code_flow01.php`, `test_aux_tls_contract.php`, `test_council_xss_view_offline.php` (PASS/5), `test_d11_db_bootstrap_exit.php` (8/8), `test_defense_ai_status_ui.php`.
- **1 thoát sớm mã `0` do thiếu dữ liệu mẫu demo:** `test_internship_full_flow.php` (`Không tìm thấy sinh viên student_thao`).
- **9 SKIP (`NEEDS_ST04_ISOLATED_ENV`):** `test_academic_document_department_scope.php`, `test_academic_document_http.php`, `test_academic_document_workflow.php`, `test_academic_round_integrity.php`, `test_enterprise_authorization_integrity.php`, `test_introduction_letter_period.php`, `test_outline_cleanup_audit.php`, `test_outline_receipt_atomic.php`, `test_wave1_outline_decoupling.php`.
- **9 DECLARED_SKIP (`exit 77`):** `test_ai_code_flow01_e2e.php`, `test_ai_up_sec01.php`, `test_ai_up_sec_h2.php`, `test_bm25_reconcile.php`, `test_council_document_complete.php`, `test_council_document_flow.php`, `test_domain_capability_repair.php`, `test_regulation_assessment.php`, `test_regulation_assessment_http.php`.
- **9 BLOCKED_PREREQ (`exit 78`):** `test_ai_emb_01_real_local.php`, `test_baseline_inherited_successor.php`, `test_d01_d02_remediation.php`, `test_d03_d04_d05_remediation.php`, `test_ddss_http_integration.php`, `test_ddss_repository.php`, `test_defense_global_search_security.php`, `test_defense_notifications_contract.php`, `test_qdrant_contract.php`.
- **14 FAILED (`exit 1` hoặc `255`):** `test_ai_service_connector.php` (`exit 1`, 3/4), `test_aux_local_runtime.php` (`exit 255`, `DISPOSABLE_ONLY`), `test_ddss_academic_application.php` (`exit 255`), `test_ddss_academic_presentation.php` (`exit 255`), `test_ddss_api_contract.php` (`exit 255`, `JsonScopeProvider.php:18`), `test_ddss_rc11_integration.php` (`exit 255`, `JsonScopeProvider.php:18`), `test_document_qr.php` (`exit 255`, `DISPOSABLE_SYNTHETIC_RUNTIME_REQUIRED`), `test_qa0_concurrency_race.php` (`exit 1`, `Race 4`), `test_qa0_internship_e2e.php` (`exit 1`, `Step 11`), `test_qa0_thesis_e2e.php` (`exit 255`, `SqlUnifiedGradingRepository.php:90`), `test_today_e_profile_view.php` (`exit 1`, `EP_VIEW 9/12`), `test_tr02i_concurrency.php` (`exit 255`), `test_tr02i_setup.php` (`exit 255`, `smart_mysql`), `test_tr02i_worker.php` (`exit 255`, `SqlTsaRecordRepository->saveRecord`).
