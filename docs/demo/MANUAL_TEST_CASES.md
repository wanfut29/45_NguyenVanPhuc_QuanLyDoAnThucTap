# Manual test cases

Tất cả 51 ca ban đầu NOT_RUN; không claim browser đã kiểm thử. Khi dependency thiếu, ghi BLOCKED và evidence, không convert thành PASS. Fixture-only lifecycle không chứng minh live state. Chuẩn bị gói không thực thi mutation ca PROFILE-MAN-02.

## AUTH-MAN-01 — Student login

| Field | Value |
|---|---|
| Test Case ID | AUTH-MAN-01 |
| Module | Auth |
| Title | Student login |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Mở local:8091/login.php. 2. Nhập username/password từ private file. 3. Đăng nhập. Route/entry: /login.php |
| Expected result | Đi vào student dashboard; actor95; không lộ credential. Runtime APP_ENV local/development tránh reCAPTCHA ngoài. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AUTH-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## STU-MAN-01 — Dashboard

| Field | Value |
|---|---|
| Test Case ID | STU-MAN-01 |
| Module | Student |
| Title | Dashboard |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Sau login mở dashboard. 2. Đọc thẻ trạng thái/điều hướng. Route/entry: /student/dashboard.php |
| Expected result | Hiển thị account synthetic hiện tại, không suy tốt nghiệp từ completed registration. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/STU-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## TOPIC-MAN-01 — Browse topics

| Field | Value |
|---|---|
| Test Case ID | TOPIC-MAN-01 |
| Module | Topics |
| Title | Browse topics |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Mở topics không query. 2. Xem type/filter và danh sách. Route/entry: /student/topics.php |
| Expected result | Chỉ topics theo guard/type/phase; số DB không đồng nghĩa tất cả hiển thị. Không đăng ký trong ca đọc. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TOPIC-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## TOPIC-MAN-02 — Search topic

| Field | Value |
|---|---|
| Test Case ID | TOPIC-MAN-02 |
| Module | Topics |
| Title | Search topic |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Chọn Từ khóa BM25. 2. Nhập Q02. 3. So snapshot Q02. Route/entry: /student/topics.php?q=PHP+SQL&mode=LEXICAL |
| Expected result | actual LEXICAL; dữ liệu synthetic; không gọi Gemini. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TOPIC-MAN-02 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## TOPIC-MAN-03 — Topic detail hiện có

| Field | Value |
|---|---|
| Test Case ID | TOPIC-MAN-03 |
| Module | Topics |
| Title | Topic detail hiện có |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | Bất kỳ topic thực trong response |
| Steps | 1. Khi có recommendation, mở modal detail của topic. 2. Đóng bằng nút/keyboard nếu hỗ trợ. Route/entry: /student/recommendations.php |
| Expected result | Nội dung đúng topic đang chọn, escape HTML; không invent endpoint chi tiết. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TOPIC-MAN-03 |
| Notes | Phụ thuộc AI-MAN-04; nếu chưa có recommendation ghi BLOCKED, không ép dữ liệu. |

## REG-MAN-01 — View current registration

| Field | Value |
|---|---|
| Test Case ID | REG-MAN-01 |
| Module | Student |
| Title | View current registration |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Mở My Registration. 2. Đối chiếu registration1/topic1/supervisor19. Route/entry: /student/my-registration.php |
| Expected result | Trạng thái đúng completed và các trường theo source; không fake active registration. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/REG-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## REG-MAN-02 — Registration empty state

| Field | Value |
|---|---|
| Test Case ID | REG-MAN-02 |
| Module | Student |
| Title | Registration empty state |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-EMPTY |
| Test data | user1895/SYN-STU-001801; no registration |
| Steps | 1. Logout. 2. Login DEMO-STUDENT-EMPTY. 3. Mở My Registration. Route/entry: /student/my-registration.php |
| Expected result | Không hiển thị registration của95/101; thông báo không có dữ liệu hoặc redirect theo guard. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/REG-MAN-02 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## PROFILE-MAN-01 — View personal profile

| Field | Value |
|---|---|
| Test Case ID | PROFILE-MAN-01 |
| Module | Student |
| Title | View personal profile |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Mở profile. 2. Xem skills PHP; SQL và thông tin synthetic. Route/entry: /student/profile.php |
| Expected result | Personal Profile riêng với E-Profile, kỹ năng tự khai. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/PROFILE-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## PROFILE-MAN-02 — Update supported self-declared fields

| Field | Value |
|---|---|
| Test Case ID | PROFILE-MAN-02 |
| Module | Student |
| Title | Update supported self-declared fields |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | skills gốc PHP; SQL |
| Steps | 1. Ghi lại giá trị gốc. 2. Chỉ sửa trường skills form hiện có thành PHP; SQL; TEST-DEMO. 3. Submit CSRF form. 4. Reload. 5. Trả lại giá trị gốc bằng cùng form. Route/entry: /student/profile.php |
| Expected result | Chỉ cập nhật trường được hỗ trợ của actor95; SELF_DECLARED không đổi sang VERIFIED; không đụng GPA/grade. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/PROFILE-MAN-02 |
| Notes | Ca này ghi DB khi người kiểm thử chạy, chưa chạy trong preparation. Không add bio/column không có. |

## REPORT-MAN-01 — Weekly reports / thesis submissions

| Field | Value |
|---|---|
| Test Case ID | REPORT-MAN-01 |
| Module | Student |
| Title | Weekly reports / thesis submissions |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | 1. Mở submissions.php. 2. Kiểm tra 15 báo cáo của registration1. 3. Mở logbook để kiểm redirect đúng nhánh thesis. Route/entry: /student/submissions.php |
| Expected result | 15 weekly rows tồn tại, submissions hỗ trợ completed thesis; logbook chỉ internship active nên redirect submissions. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/REPORT-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## AI-MAN-01 — Keyword search / BM25

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-01 |
| Module | AI |
| Title | Keyword search / BM25 |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Chạy Q01,Q02 và đối chiếu snapshot lexical. Route/entry: /student/topics.php?q=PHP+SQL&mode=LEXICAL |
| Expected result | LEXICAL; thứ tự tính thật, không accuracy. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-01 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-02 — Semantic retrieval

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-02 |
| Module | AI |
| Title | Semantic retrieval |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Chỉ sau quota/cache readiness, chạy Q03 một lần; chụp provenance. Route/entry: /student/topics.php?q=database&mode=SEMANTIC |
| Expected result | actual SEMANTIC + REAL_REMOTE_MODEL; nếu unavailable ghi BLOCKED. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-02 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-03 — Hybrid retrieval

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-03 |
| Module | AI |
| Title | Hybrid retrieval |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Sau live readiness chạy Q05; kiểm component lexical_normalized/semantic_normalized trong receipt. Route/entry: /student/topics.php?q=database&mode=HYBRID |
| Expected result | actual HYBRID, hai tín hiệu thật; alpha0.5 DESIGN_HEURISTIC; fallback không PASS. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-03 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-04 — AI03 recommendation

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-04 |
| Module | AI |
| Title | AI03 recommendation |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Nhập Q06; chọn đề tài; chạy recommendation; xem response api/ai_suggest và card. Route/entry: /student/recommendations.php |
| Expected result | Rank từ signals, explanation deterministic, advisory; nếu LEXICAL chỉ pass fallback route, live recommendation BLOCKED. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-04 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-05 — Skill provenance

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-05 |
| Module | AI |
| Title | Skill provenance |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Xem skills profile rồi recommendation/E-Profile. Route/entry: /student/profile.php |
| Expected result | PHP; SQL ghi SELF_DECLARED/STUDENT_PROVIDED; không verified skill. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-05 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-06 — No fake 50–99 score

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-06 |
| Module | AI |
| Title | No fake 50–99 score |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Kiểm score trong response và card, so actual component. Route/entry: /student/recommendations.php |
| Expected result | Không forced50–99%, confidence/accuracy vô căn cứ; relevance score không xác suất. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-06 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-07 — No topic-ID pseudo score

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-07 |
| Module | AI |
| Title | No topic-ID pseudo score |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Đối chiếu score component/explanation 2 topic có ID khác; dùng source và receipt nếu UI không đủ. Route/entry: /student/recommendations.php |
| Expected result | Không 70+id%15/random score; nếu không đủ component ghi chưa xác minh, không PASS bằng mắt. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-07 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-08 — Gemini unavailable

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-08 |
| Module | AI |
| Title | Gemini unavailable |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Dùng runtime local riêng không key; không phá config runtime dùng chung. 1. semantic. 2. hybrid. Route/entry: /student/topics.php?q=database&mode=HYBRID |
| Expected result | SEMANTIC UNAVAILABLE; HYBRID actual LEXICAL + GEMINI_UNAVAILABLE. Không E5/pseudo. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-08 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-09 — Unauthorized topic excluded

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-09 |
| Module | AI |
| Title | Unauthorized topic excluded |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Đối chiếu approved/open/nondeleted set và type guard với response; nếu không có hidden topic fixture ghi BLOCKED. Route/entry: /student/topics.php?q=PHP&mode=LEXICAL |
| Expected result | Không topic ngoài authorized set; không thêm fixture ad-hoc. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-09 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## AI-MAN-10 — Empty/no-match state

| Field | Value |
|---|---|
| Test Case ID | AI-MAN-10 |
| Module | AI |
| Title | Empty/no-match state |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Chạy Q09; kiểm zero/low scores và UI no data. Dùng filter thật nếu có zero candidate. Route/entry: /student/topics.php?q=Thi%C3%AAn+v%C4%83n&mode=LEXICAL |
| Expected result | Không buộc empty khi BM25 trả zero-score top-k; không fake semantic match. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AI-MAN-10 |
| Notes | Q03–Q07 live hiện BLOCKED; manual status NOT_RUN. Không gửi request khi quota/cache chưa sẵn; không lấy subset smoke làm full product PASS. |

## UI-MAN-01 — Light → Dark

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-01 |
| Module | Dark Mode |
| Title | Light → Dark |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Bấm nút theme từ light. Route/entry: /student/dashboard.php |
| Expected result | html.dark đổi; text/card/nav đọc được. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-02 — Dark → Light

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-02 |
| Module | Dark Mode |
| Title | Dark → Light |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Bấm theme từ dark. Route/entry: /student/dashboard.php |
| Expected result | Light trở lại, không text trắng trên nền trắng. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-02 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-03 — Persist refresh

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-03 |
| Module | Dark Mode |
| Title | Persist refresh |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Chọn dark rồi refresh. Route/entry: /student/dashboard.php |
| Expected result | student-theme localStorage và dark class giữ; không flash nghiêm trọng. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-03 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-04 — Persist across pages

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-04 |
| Module | Dark Mode |
| Title | Persist across pages |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Chọn dark, mở topics/profile/e-profile. Route/entry: /student/topics.php |
| Expected result | Theme nhất quán qua trang student. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-04 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-05 — Readable forms

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-05 |
| Module | Dark Mode |
| Title | Readable forms |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Tab qua input/select ở cả light/dark; xem placeholder/focus/error. Route/entry: /student/profile.php |
| Expected result | Label/input/focus rõ; không submit ngoài ca profile. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-05 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-06 — Readable tables

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-06 |
| Module | Dark Mode |
| Title | Readable tables |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Xem bảng/logbook cả hai theme. Route/entry: /student/my-registration.php |
| Expected result | Header/row/border/status có tương phản và không che nội dung. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-06 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-07 — AI cards readable

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-07 |
| Module | Dark Mode |
| Title | AI cards readable |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Xem card/detail/fallback ở light/dark. Route/entry: /student/recommendations.php |
| Expected result | Score/reason/provenance đọc được; không cần live semantic để test màu. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-07 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-08 — E-Profile dark mode

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-08 |
| Module | Dark Mode |
| Title | E-Profile dark mode |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Đổi theme rồi xem các section và provenance. Route/entry: /student/e-profile.php |
| Expected result | Card/background/label đọc được. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-08 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-09 — Mobile navigation

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-09 |
| Module | Dark Mode |
| Title | Mobile navigation |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Viewport360; mở menu, chọn topics, đóng menu, kiểm focus. Route/entry: /student/dashboard.php |
| Expected result | Menu không che thao tác, route chọn đúng. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-09 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## UI-MAN-10 — Responsive widths

| Field | Value |
|---|---|
| Test Case ID | UI-MAN-10 |
| Module | Dark Mode |
| Title | Responsive widths |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95; registration1; topic1; TD01 synthetic |
| Steps | Đặt 360,768,1366px; kiểm dashboard/topics/recommendations/profile/E-Profile. Route/entry: /student/e-profile.php |
| Expected result | Không overflow trang; bảng có scroll riêng; nút dễ bấm, giữ dữ liệu. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/UI-MAN-10 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## EP-MAN-01 — Owner view

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-01 |
| Module | E-Profile |
| Title | Owner view |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | Live owner |
| Steps | Mở bằng student95; so registration/topic/academic values. Route/entry: /student/e-profile.php |
| Expected result | Chỉ owner read-only, BUILDING; phân biệt profile cá nhân. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-01 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-02 — Internal academic view

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-02 |
| Module | E-Profile |
| Title | Internal academic view |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-LECTURER-01 |
| Test data | lecturer19 supervisor95/registration1 |
| Steps | Login lecturer19; mở student95. Route/entry: /admin/e-profile.php?student_id=95 |
| Expected result | Scope supervisor hợp lệ; không tự cho lecturer toàn bộ student. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-02 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-03 — Public verification view

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-03 |
| Module | E-Profile |
| Title | Public verification view |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | hash-only proof |
| Steps | Mở private window không login; không nhập PII. Route/entry: /verify-e-profile.php |
| Expected result | Không directory/transcript; credential NOT_AVAILABLE; chỉ local proof. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-03 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-04 — Print view

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-04 |
| Module | E-Profile |
| Title | Print view |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | Live BUILDING |
| Steps | Owner mở bản in và Ctrl+P. Route/entry: /student/e-profile-print.php |
| Expected result | Read-only, provenance/lifecycle đúng, không gắn issued/blockchain badge. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-04 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-05 — NOT_ELIGIBLE fixture

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-05 |
| Module | E-Profile |
| Title | NOT_ELIGIBLE fixture |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | NOT_ELIGIBLE fixture-only |
| Steps | Đọc/rerun existing src/tests/test_today_e_profile_view.php fixture, không sửa DB. Route/entry: fixture renderer |
| Expected result | Nhãn fixture-only rõ, không giả làm lifecycle student. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-05 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-06 — BUILDING state

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-06 |
| Module | E-Profile |
| Title | BUILDING state |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | live BUILDING |
| Steps | Mở live profile và đọc nhãn vòng đời. Route/entry: /student/e-profile.php |
| Expected result | BUILDING ngay cả completed/finalized; không suy graduation. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-06 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-07 — GRADUATION_CONFIRMED fixture

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-07 |
| Module | E-Profile |
| Title | GRADUATION_CONFIRMED fixture |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | fixture-only |
| Steps | Chạy fixture renderer được test sẵn, không tạo graduation record. Route/entry: fixture renderer |
| Expected result | Không đánh dấu live GRADUATION_CONFIRMED; live fixture NOT_REPRESENTABLE. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-07 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-08 — ISSUED fixture

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-08 |
| Module | E-Profile |
| Title | ISSUED fixture |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | fixture-only |
| Steps | Kiểm fixture label và nguồn trạng thái; không ký/cấp thật. Route/entry: fixture renderer |
| Expected result | Không issued credential thực; không dùng finalized grade làm issuance. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-08 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-09 — ACTIVE fixture

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-09 |
| Module | E-Profile |
| Title | ACTIVE fixture |
| Priority | P2 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | fixture-only |
| Steps | Kiểm fixture label, không công khai toàn hồ sơ. Route/entry: fixture renderer |
| Expected result | Không active/shareable claim thực; consent không tự tạo. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-09 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## EP-MAN-10 — Provenance labels

| Field | Value |
|---|---|
| Test Case ID | EP-MAN-10 |
| Module | E-Profile |
| Title | Provenance labels |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | live provenance |
| Steps | Kiểm SCHOOL_AUTHORITATIVE/EVIDENCE_BACKED/SELF_DECLARED/AI_SUGGESTED/VERIFICATION_ONLY. Route/entry: /student/e-profile.php |
| Expected result | Tự khai không VERIFIED; AI không official fact; Trust không academic authority. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/EP-MAN-10 |
| Notes | Lifecycle renderer fixtures không phải live DB cases. Những state chưa biểu diễn: ghi BLOCKED khi cố chạy live; không thêm schema. |

## TR-MAN-01 — Display actual Merkle root

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-01 |
| Module | Trust |
| Title | Display actual Merkle root |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Mở demo/anchor-summary.json ngoài repo, xem root/leaf_count; mở public page. Route/entry: /verify-e-profile.php |
| Expected result | Root batch synthetic1200 khớp evidence; không claim root đã liên kết profile95. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-01 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR-MAN-02 — Verify valid proof

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-02 |
| Module | Trust |
| Title | Verify valid proof |
| Priority | P0 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Mở /verify-e-profile.php; dán demo/proof-valid.json; submit. Route/entry: /verify-e-profile.php |
| Expected result | LOCALLY_VALID_PROOF_UNTRUSTED_ROOT, không issuer/chain verified. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-02 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR-MAN-03 — Reject mutated leaf

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-03 |
| Module | Trust |
| Title | Reject mutated leaf |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Dán demo/proof-mutated.json, submit. Route/entry: /verify-e-profile.php |
| Expected result | INVALID_PROOF; không PII/private evaluation trả về. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-03 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR-MAN-04 — Deterministic same root

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-04 |
| Module | Trust |
| Title | Deterministic same root |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Dùng build_local_merkle.php --output=<new outside repo path> --reference-key-file=<same existing synthetic private key> hai lần trên DB không đổi. Route/entry: /verify-e-profile.php |
| Expected result | Hai root cùng nhau và cùng frozen evidence nếu dữ liệu/key không đổi; không key/PII trong report. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-04 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR-MAN-05 — No PII in anchor payload

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-05 |
| Module | Trust |
| Title | No PII in anchor payload |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Đọc demo/anchor-summary.json và anchor_payload của tr03-proof.json. Route/entry: /verify-e-profile.php |
| Expected result | Chỉ root/count; không name/MSSV/email/GPA/nhận xét. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-05 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR-MAN-06 — Trust failure independent

| Field | Value |
|---|---|
| Test Case ID | TR-MAN-06 |
| Module | Trust |
| Title | Trust failure independent |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/demo |
| Steps | Không key/RPC trong local disposable runtime riêng; xem dashboard/my-registration/profile. Route/entry: /verify-e-profile.php |
| Expected result | Core đọc vẫn hoạt động; ca ghi Core chưa được chứng minh bằng đọc, không chỉnh config runtime dùng chung. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR-MAN-06 |
| Notes | TR03 LOCAL_MERKLE_ONLY. Fresh HTTP2 checks ghi riêng, manual cases vẫn NOT_RUN. Root là untrusted input, không proof issuer identity. |

## TR04-MAN-01 — Sepolia runtime external anchor

| Field | Value |
|---|---|
| Test Case ID | TR04-MAN-01 |
| Module | Trust |
| Title | Sepolia runtime external anchor |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | none |
| Test data | Sepolia signer/RPC/ETH/contract chưa verified |
| Steps | Xem current UI NOT_AVAILABLE. Không nhập fake tx/hash/block/contract. Chỉ chạy separate real case nếu đã có external runtime verified. Route/entry: /verify-e-profile.php |
| Expected result | BLOCKED_BY_EXTERNAL_RUNTIME; no Blockchain Verified claim. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/TR04-MAN-01 |
| Notes | Status manual NOT_RUN; execution gate BLOCKED_BY_EXTERNAL_RUNTIME. |

## AUTHZ-MAN-01 — Cross-student private view

| Field | Value |
|---|---|
| Test Case ID | AUTHZ-MAN-01 |
| Module | Auth |
| Title | Cross-student private view |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | user95 vs101; registration1 vs7 |
| Steps | Login student95; thử local internal student101 endpoint rồi owner e-profile. Route/entry: /admin/e-profile.php?student_id=101 |
| Expected result | Internal reject/redirect, không data101; owner vẫn95. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AUTHZ-MAN-01 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## AUTHZ-MAN-02 — Client ID does not grant authority

| Field | Value |
|---|---|
| Test Case ID | AUTHZ-MAN-02 |
| Module | Auth |
| Title | Client ID does not grant authority |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-STUDENT-01 |
| Test data | 95 vs101 |
| Steps | Login95; append student_id101 trên owner/print và inspect response. Route/entry: /student/e-profile.php?student_id=101 |
| Expected result | Owner route vẫn dùng currentUser95 hoặc reject, không render101. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AUTHZ-MAN-02 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## AUTHZ-MAN-03 — Academic scope excludes unassigned student

| Field | Value |
|---|---|
| Test Case ID | AUTHZ-MAN-03 |
| Module | Auth |
| Title | Academic scope excludes unassigned student |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-LECTURER-01 |
| Test data | supervisor19 vs17 |
| Steps | Login lecturer19; thử student95 rồi student101 (supervisor17). Route/entry: /admin/e-profile.php?student_id=101 |
| Expected result | 95 allowed theo scope;101 denied, không global student visibility. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AUTHZ-MAN-03 |
| Notes | Chỉ local disposable; ghi evidence sau chạy, không suy PASS từ tài liệu. |

## AUTHZ-MAN-04 — Enterprise identity fail-closed

| Field | Value |
|---|---|
| Test Case ID | AUTHZ-MAN-04 |
| Module | Enterprise |
| Title | Enterprise identity fail-closed |
| Priority | P1 |
| Preconditions | Local TD01 :8091, đúng actor/role; xem README về phase/cache/quota. Dependency thiếu thì BLOCKED. |
| Demo account | DEMO-ENTERPRISE-01 |
| Test data | account3095; entity1/2 không authoritative binding |
| Steps | Login enterprise account3095; gọi local profile/print-evaluation?id=1 và thử enterprise_id=2. Route/entry: /enterprise/profile.php?enterprise_id=1 |
| Expected result | 403 B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION trước dữ liệu; AUTHORIZED_ENTERPRISE_PROFILE_CASE=NOT_REPRESENTABLE_WITH_CURRENT_SCHEMA. |
| Actual result | Chưa thực hiện |
| Status | NOT_RUN |
| Evidence | Chưa có cho lần chạy manual; lưu dưới $EVID/demo/manual/AUTHZ-MAN-04 |
| Notes | Không suy userID/email; không external testing, không schema mapping. |

## Tổng hợp

TOTAL=51; P0=15; P1=29; P2=7

| Module | Cases |
|---|---|
| Auth | 4 |
| Student | 6 |
| Topics | 3 |
| AI | 10 |
| Dark Mode | 10 |
| E-Profile | 10 |
| Trust | 7 |
| Enterprise | 1 |

Fresh preparation checks: credential hashes9/9, SQL/app snapshots6modes + AI03lexical5results, public HTTP proofs2/2, EP_VIEW12/12(exit0); không cộng các check này vào manual PASS. Regression runner NOT_RUN vì không đổi source/tests; không chứng nhận product trong task tài liệu này.