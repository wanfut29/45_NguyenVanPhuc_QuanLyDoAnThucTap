# Demo route matrix

Base URL http://localhost:8091. Source file = src + route path; query values là fixture synthetic. Topic detail là modal hiện có, không có route detail mới. Không gắn route GET cho API POST. Scope guards vẫn có thể redirect theo phase; operator ghi Actual result.

| Module | Route | Required role | Demo account | Expected page | Expected status | Notes |
|---|---|---|---|---|---|---|
| Auth | /login.php | all | all | Đăng nhập | form | Source exists; chưa xác nhận bằng browser |
| Student | /student/dashboard.php | student | DEMO-STUDENT-01 | Dashboard | authenticated | Source exists; chưa xác nhận bằng browser |
| Topics | /student/topics.php | student | DEMO-STUDENT-01 | Browse | open non-deleted | Source exists; chưa xác nhận bằng browser |
| Topics | /student/topics.php?q=PHP+SQL&mode=LEXICAL | student | DEMO-STUDENT-01 | BM25 search | LEXICAL | Source exists; chưa xác nhận bằng browser |
| AI | /student/topics.php?q=database&mode=SEMANTIC | student | DEMO-STUDENT-01 | Semantic | BLOCKED live | Source exists; chưa xác nhận bằng browser |
| AI | /student/topics.php?q=database&mode=HYBRID | student | DEMO-STUDENT-01 | Hybrid | BLOCKED live / explicit fallback | Source exists; chưa xác nhận bằng browser |
| AI | /student/topics.php?source=ai&q=PHP+SQL&mode=LEXICAL | student | DEMO-STUDENT-01 | AI03 lexical advisory | actual LEXICAL | Source exists; chưa xác nhận bằng browser |
| AI | /student/recommendations.php | student | DEMO-STUDENT-01 | Recommendation / detail modal | HYBRID request; fallback possible | Source exists; chưa xác nhận bằng browser |
| AI | /api/ai_suggest.php | student + POST + CSRF | DEMO-STUDENT-01 | JSON recommendation | SEMANTIC unavailable =>503; GET405 | Source exists; chưa xác nhận bằng browser |
| Registration | /student/my-registration.php | student | DEMO-STUDENT-01 | Đăng ký của tôi | completed fixture | Source exists; chưa xác nhận bằng browser |
| Profile | /student/profile.php | student | DEMO-STUDENT-01 | Personal profile | SELF_DECLARED | Source exists; chưa xác nhận bằng browser |
| Student | /student/logbook.php | student | DEMO-STUDENT-01 | Weekly reports | Primary thesis redirects submissions; logbook only active internship | Source exists; chưa xác nhận bằng browser |
| E-Profile | /student/e-profile.php | student | DEMO-STUDENT-01 | Owner | BUILDING | Source exists; chưa xác nhận bằng browser |
| E-Profile | /student/e-profile-print.php | student | DEMO-STUDENT-01 | Print | read-only BUILDING | Source exists; chưa xác nhận bằng browser |
| E-Profile | /admin/e-profile.php?student_id=95 | lecturer/dean/secretary/admin + scope | DEMO-LECTURER-01 | Internal profile | supervisor scoped | Source exists; chưa xác nhận bằng browser |
| Trust | /verify-e-profile.php | public | none | Local proof verification | NOT_AVAILABLE initially | Source exists; chưa xác nhận bằng browser |
| Lecturer | /lecturer/dashboard.php | lecturer | DEMO-LECTURER-01 | Supervisor dashboard | authenticated | Source exists; chưa xác nhận bằng browser |
| Lecturer | /lecturer/topics.php | lecturer | DEMO-LECTURER-01 | Topics | ownership + public according guard | Source exists; chưa xác nhận bằng browser |
| Admin | /admin/dashboard.php | admin/secretary/it_admin/dean | DEMO-ADMIN-01 / DEMO-SECRETARY-01 / DEMO-IT_ADMIN-01 | Dashboard | own session role | Source exists; chưa xác nhận bằng browser |
| Dean | /dean/dashboard.php | dean | DEMO-DEAN-01 | Dean dashboard | authenticated | Source exists; chưa xác nhận bằng browser |
| Enterprise | /enterprise/profile.php | enterprise | DEMO-ENTERPRISE-01 | Profile | fail-closed | Source exists; chưa xác nhận bằng browser |
| Enterprise | /enterprise/print-evaluation.php?id=1 | enterprise | DEMO-ENTERPRISE-01 | Private evaluation | fail-closed | Source exists; chưa xác nhận bằng browser |
| Student | /student/submissions.php | student | DEMO-STUDENT-01 | Thesis weekly reports | completed thesis supported | Actual route, 15 records |
