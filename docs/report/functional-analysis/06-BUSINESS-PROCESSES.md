# Phân Tích Quy Trình Nghiệp Vụ Tổng Thể (End-to-End Business Processes)

Tài liệu này mô tả **8 quy trình nghiệp vụ xuyên suốt** đã được kiểm chứng từ mã nguồn thực tế, đối chiếu với `BUSINESS_WORKFLOW_TRACEABILITY.md`, `USE_CASE_REGISTRY.md` và lược đồ cơ sở dữ liệu `schema_canon_v3.sql`.

> **Phân biệt phương pháp luận giữa Quy trình nghiệp vụ tổng thể và Use Case:** Một *Use Case* mô tả tương tác mục tiêu cục bộ giữa một tác nhân với hệ thống trong một phiên làm việc cụ thể (ví dụ: sinh viên nộp đề cương hoặc giảng viên nhập điểm). Ngược lại, một *Quy trình nghiệp vụ tổng thể (End-to-End Business Process)* là chuỗi phối hợp liên thông nhiều tác nhân, nhiều chức năng và nhiều chặng thời gian dài để hoàn thành một chu kỳ giá trị hoàn chỉnh của nhà trường, kèm các cổng điều kiện chuyển pha (transition gates) và xử lý ngoại lệ liên hoàn.

---

## Tổng Hợp 8 Quy Trình Nghiệp Vụ Xuyên Suốt

| Mã quy trình | Tên quy trình nghiệp vụ tổng thể | Nhóm chức năng liên kết | Đầu vào khởi phát | Kết thúc chuẩn tắc |
|---|---|---|---|---|
| **BP-01** | Quy trình quản lý Đồ án / Khóa luận tốt nghiệp toàn trình | G01, G02, G03, G04, G06, G07, G08, G09, G10, G11, G12, G13, G16 | Mở đợt đăng ký và đồng bộ sinh viên đủ điều kiện | Hoàn tất chỉnh sửa sau bảo vệ, lưu trữ học thuật và cấp chứng nhận |
| **BP-02** | Quy trình quản lý Thực tập tốt nghiệp B2B | G01, G02, G03, G05, G07, G08, G11, G16 | Doanh nghiệp đăng ký tham gia và được thẩm định | Doanh nghiệp hoàn thành chấm điểm thực tập và sinh viên nộp hồ sơ tổng kết |
| **BP-03** | Quy trình quản lý Vòng đời đề tài | G02, G03, G14, G18 | Đợt học vụ ở trạng thái chuẩn bị/nhận đề tài | Đề tài được duyệt công bố, ghép sinh viên hoặc đóng khi hoàn tất/chuyển đổi |
| **BP-04** | Quy trình Đăng ký và Phân bổ đề tài | G02, G03, G04, G14, G15, G17 | Đề tài mở đăng ký và sinh viên đạt điều kiện học vụ | Sinh viên được gán chính thức vào bảng `registrations` |
| **BP-05** | Quy trình Quản lý và Giám sát tiến độ thực hiện | G06, G07, G08, G09, G14, G17 | Đề tài/Thực tập chuyển sang trạng thái đang thực hiện | Kết thúc giai đoạn báo cáo tuần, đủ điều kiện chốt nộp cuối kỳ |
| **BP-06** | Quy trình Tổ chức hội đồng và Lập lịch bảo vệ | G02, G08, G10, G15, G17 | Sinh viên đủ điều kiện bảo vệ và nộp sản phẩm cuối kỳ | Lịch bảo vệ được Trưởng khoa phê duyệt, công bố và lập biên bản |
| **BP-07** | Quy trình Đánh giá kết quả, Khóa điểm và Hoàn thành học vụ | G11, G12, G13, G17, G18 | Có bảng chấm điểm của hướng dẫn, doanh nghiệp và hội đồng | Khóa điểm chính thức, giải quyết xong phúc khảo và chỉnh sửa hậu bảo vệ |
| **BP-08** | Quy trình Cấp phát và Xác thực chứng nhận học thuật | G12, G13, G16, G18 | Sự kiện học vụ đạt trạng thái chốt (`FINALIZED`) | Phát hành chứng nhận ký Ed25519, neo Merkle Root và kiểm chứng công khai |

---

## Chi Tiết Từng Quy Trình Nghiệp Vụ

### BP-01: Quy trình quản lý Đồ án / Khóa luận tốt nghiệp toàn trình

- **Điểm bắt đầu:** Quản trị viên khởi tạo đợt đăng ký ĐATN/KLTN (`registration_rounds`) và đồng bộ dữ liệu sinh viên cùng điều kiện học lực từ ERP hoặc danh sách nội bộ (`users`, bảng cấu hình học vụ).
- **Điểm kết thúc:** Sinh viên hoàn tất chỉnh sửa báo cáo sau bảo vệ (`BP-07`), điểm được khóa vĩnh viễn và các kết quả chính thức được phản chiếu vào Hồ sơ học thuật điện tử (`student/e-profile.php`) cùng chứng nhận hoàn thành (`student/completion-certificate.php`).
- **Tác nhân tham gia:** Quản trị viên, Trưởng khoa, Thư ký khoa, Giảng viên, Sinh viên, Hệ thống nền (Cron, Dịch vụ AI/DDSS ở vai trò hỗ trợ, Trust ở giai đoạn hậu kiểm).
- **Các giai đoạn xử lý chính:**
  1. *Chuẩn bị học vụ (WF01):* Cấu hình đợt, kiểm tra GPA/tín chỉ, gán hạn ngạch giảng viên (`dean/quotas.php`) và xử lý ngoại lệ học vụ (`dean/exception_requests.php`).
  2. *Hình thành kho đề tài (WF02):* Giảng viên/Sinh viên tạo đề xuất -> Trưởng khoa thẩm định duyệt.
  3. *Đăng ký và Phân bổ (WF03):* Sinh viên chọn nguyện vọng -> Giảng viên duyệt hoặc hệ thống chạy Gale–Shapley dự thảo để Quản trị viên xác nhận -> Ghi nhận trạng thái đăng ký chính thức; xử lý hủy/đổi/chuyển đề tài nếu phát sinh.
  4. *Thực hiện và Giám sát (WF04):* Nộp đề cương -> Nộp báo cáo tuần (`weekly_reports`) -> Theo dõi phản hồi và cảnh báo tiến độ -> Nộp khóa luận cuối (`final-submission.php`).
  5. *Bảo vệ và Đánh giá (WF05–WF06):* Xét điều kiện ra hội đồng -> Xếp hội đồng/phê duyệt lịch -> Chấm điểm hướng dẫn + hội đồng -> Chốt, khóa điểm, giải quyết phúc khảo và xác nhận chỉnh sửa sau bảo vệ.
  6. *Lưu trữ và Bảo chứng (Trust/E-Profile):* Ghi nhận sự kiện hoàn tất vào E-Profile và cấp chứng nhận có mã kiểm chứng.
- **Điều kiện chuyển giai đoạn:** Chỉ chuyển từ giai đoạn 2 sang 3 khi đợt ở trạng thái mở đăng ký và sinh viên đạt điều kiện (hoặc có ngoại lệ duyệt); chỉ ra hội đồng bảo vệ khi có đăng ký hoạt động, đề cương được duyệt và nộp sản phẩm cuối đúng hạn (hoặc duyệt nộp muộn tại `admin/late_submissions.php`); chỉ cấp chứng nhận/neo chuỗi khi kết quả đánh giá đã chốt hoàn toàn.
- **Trạng thái nghiệp vụ tiêu biểu:** `round(draft -> open -> closed) -> registration(pending -> approved -> in_progress -> submitted -> defended -> completed)`.
- **Trường hợp ngoại lệ:** Sinh viên xin ngoại lệ học lực; hủy đăng ký hoặc đổi đề tài giữa đợt; giảng viên quá tải hoặc cần điều chuyển người hướng dẫn (`dean/transfer.php`); nộp bài trễ hạn; hội đồng lệch quá 2,0 điểm theo `GradeCalculator`; phúc khảo điểm và yêu cầu mở khóa điểm.
- **Sự phối hợp giữa các chức năng:** Liên kết khép kín từ `FN-G02` -> `FN-G03` -> `FN-G04` -> `FN-G06..G09` -> `FN-G10..G12` -> `FN-G13/G16`.

---

### BP-02: Quy trình quản lý Thực tập tốt nghiệp B2B

- **Điểm bắt đầu:** Đơn vị bên ngoài gửi hồ sơ đăng ký tài khoản doanh nghiệp tại `register_enterprise.php` hoặc Quản trị viên khởi tạo danh sách doanh nghiệp đối tác.
- **Điểm kết thúc:** Doanh nghiệp hoàn thành chấm điểm phiếu đánh giá thực tập (`enterprise/evaluate.php`), khóa kết quả B2B, sinh viên nộp hồ sơ thực tập cuối kỳ (`student/internship-final-submission.php`) và gửi phản hồi đánh giá đơn vị (`student/review-company.php`).
- **Tác nhân tham gia:** Doanh nghiệp, Quản trị viên, Sinh viên, Giảng viên hướng dẫn thực tập (nếu phân công theo dõi), Hệ thống ký số B2B và bộ sinh QR offline.
- **Các giai đoạn xử lý chính:**
  1. *Thẩm định đối tác:* Quản trị viên kiểm duyệt hồ sơ pháp nhân tại `admin/verify_enterprises.php` chuyển trạng thái doanh nghiệp sang hợp lệ (`verified`/`approved`).
  2. *Đăng tin và Ứng tuyển:* Doanh nghiệp tạo vị trí thực tập (`enterprise/topics.php`); sinh viên ứng tuyển hoặc đăng ký nơi thực tập ngoài (`student/change_company.php`).
  3. *Xét duyệt và Cấp giấy giới thiệu:* Doanh nghiệp xét duyệt ứng viên (`enterprise/applications.php`); Quản trị viên phát hành giấy giới thiệu tại `admin/manage-letters.php` chứa `qr_token` và mã QR offline qua `LocalQRGenerator`.
  4. *Tiếp nhận thực tập (Onboarding):* Doanh nghiệp quét mã QR tại `enterprise/scan_qr.php` (hoặc `verify_qr.php` -> `api/onboard_student.php`) để xác nhận sinh viên chính thức tiếp nhận thực tập.
  5. *Theo dõi 12 tuần và Đánh giá:* Sinh viên ghi nhật ký tuần B2B (`enterprise_weekly_reports`), doanh nghiệp xác nhận/thẩm định qua `enterprise/intern-logbooks.php` (và `ajax/mentor_verify_log.php`), cuối đợt doanh nghiệp nhập và ký số HMAC nội bộ phiếu đánh giá trước khi khóa bản ghi.
- **Điều kiện chuyển giai đoạn:** Doanh nghiệp chỉ đăng và duyệt ứng viên sau khi được quản trị xác minh; giấy giới thiệu chỉ có giá trị tra cứu công khai (`verify-letter.php`) khi ở trạng thái `issued`; bước tiếp nhận QR yêu cầu `onboarded_status = pending`; phiếu đánh giá doanh nghiệp không cho phép sửa khi đã khóa.
- **Trạng thái nghiệp vụ tiêu biểu:** `enterprise(pending -> verified) -> application(pending -> accepted) -> letter(pending -> issued, onboarded_status: pending -> onboarded) -> evaluation(draft -> submitted -> locked)`.
- **Trường hợp ngoại lệ:** Doanh nghiệp bị từ chối hồ sơ xác minh; sinh viên đổi nơi thực tập giữa đợt; sinh viên quên nộp nhật ký tuần (kích hoạt nhắc nhở khung 12 tuần B2B của `cron/weekly_logbook_reminder.php`); doanh nghiệp mất mã hoặc cần hủy giấy giới thiệu.
- **Sự phối hợp giữa các chức năng:** Gắn kết nhóm `G01` (đăng ký B2B), `G05` (xuyên suốt thực tập), `G07` (nhật ký thực tập), `G08` (hồ sơ thực tập cuối), `G11` (điểm doanh nghiệp) và `G15/G16` (đối chiếu kỹ năng doanh nghiệp + ký xác nhận).

---

### BP-03: Quy trình quản lý Vòng đời đề tài

- **Điểm bắt đầu:** Đợt đăng ký được thiết lập và giảng viên (`lecturer/add_topic.php`), doanh nghiệp (`enterprise/topics.php`) hoặc sinh viên (`student/propose_topic.php`) khởi tạo bản nháp/đề xuất đề tài.
- **Điểm kết thúc:** Đề tài được công bố nhận sinh viên, ghép đủ số lượng chỗ (`max_slots`), được lưu trữ kết thúc đợt hoặc đóng/chuyển đổi khi phát sinh yêu cầu điều chỉnh.
- **Tác nhân tham gia:** Giảng viên, Sinh viên, Doanh nghiệp, Trưởng khoa, Quản trị viên, Dịch vụ AI tìm kiếm/khử định danh (chỉ hỗ trợ lập chỉ mục và gợi ý).
- **Các giai đoạn xử lý chính:**
  1. *Khởi tạo đề xuất:* Nhập tiêu đề, mô tả, loại đề tài, định hướng kỹ năng, số lượng chỗ tối đa (`topics` / `enterprise_topics`).
  2. *Kiểm duyệt học vụ:* Trưởng khoa hoặc Quản trị viên thẩm định tại `admin/approve_topics.php` để chuyển từ chờ duyệt sang đã duyệt/công bố (`approved`/`published`) hoặc từ chối kèm lý do (`rejected`).
  3. *Lập chỉ mục tìm kiếm (dẫn xuất):* Nếu dùng đường dẫn nhúng văn bản có kiểm soát, `DefaultSemanticProvider` khử PII qua `DataRedactionService` và lưu bản đệm vào `topics.description_vector` (lỗi AI không chặn việc công bố đề tài).
  4. *Điều chỉnh trong quá trình thực hiện:* Xử lý các yêu cầu chỉnh sửa tên/mô tả đề tài (`topic_change_requests` từ `student/change_topic.php`) hoặc chuyển sang đề tài khác (`topic_transfer_requests` từ `student/transfer_topic.php`).
- **Điều kiện chuyển giai đoạn:** Chỉ đề tài đã duyệt và thuộc đợt đang mở mới hiển thị trong tập ứng viên cho sinh viên đăng ký (`AuthorizedTopicCandidateSourceInterface`). Yêu cầu đổi/chuyển đề tài bắt buộc phải qua xét duyệt trước khi cập nhật bản ghi đăng ký chính thức.
- **Trạng thái nghiệp vụ tiêu biểu:** `topic(pending -> approved/published | rejected -> closed)`, `change_request(pending -> approved | rejected)`.
- **Trường hợp ngoại lệ:** Đề tài trùng lặp nội dung hoặc thiếu mô tả bị trả về sửa; giảng viên vượt định mức quota nên đề tài tạm ẩn khỏi đăng ký mới; sinh viên xin đổi đề tài sát mốc nộp đề cương.
- **Sự phối hợp giữa các chức năng:** Nối trực tiếp `G02` (hạn ngạch giảng viên) -> `G03` (vòng đời đề tài) -> `G04` (đăng ký/phân bổ) -> `G14` (truy hồi BM25/ngữ nghĩa).

---

### BP-04: Quy trình Đăng ký và Phân bổ đề tài

- **Điểm bắt đầu:** Đợt đăng ký mở cổng (`registration_rounds`) và các đề tài đã duyệt mở đăng ký.
- **Điểm kết thúc:** Toàn bộ sinh viên đủ điều kiện đều được xác nhận một đăng ký hợp lệ chính thức (`registrations`) hoặc được đánh dấu chưa phân bổ để Trưởng khoa xử lý ngoại lệ.
- **Tác nhân tham gia:** Sinh viên, Giảng viên, Quản trị viên, Trưởng khoa, Tác vụ `cron/check_deadline.php` và động cơ `GaleShapleyMatcher`.
- **Các giai đoạn xử lý chính:**
  1. *Đăng ký chủ động:* Sinh viên tìm đề tài (lọc hoặc dùng `StudentTopicIntelligence` chế độ BM25/Hybrid) và nộp đăng ký/nguyện vọng tại `student/my-registration.php` (`registrations`, `preferences`).
  2. *Xét duyệt trực tiếp:* Giảng viên xem hồ sơ đăng ký tại `lecturer/registrations.php` và thực hiện chấp nhận hoặc từ chối trong giới hạn quota.
  3. *Phân bổ tự động dự thảo:* Với sinh viên đăng ký theo nguyện vọng chưa ghép đôi khi hết hạn (hoặc qua `cron/check_deadline.php` khi `auto_assignment_executed` chưa bật), Quản trị viên chạy `GaleShapleyMatcher` tại `admin/allocation.php` để sinh phương án đề xuất nhiều-một tôn trọng quota.
  4. *Chốt phân bổ và Xử lý biến động:* Quản trị viên/Trưởng khoa xác nhận ghi dữ liệu chính thức; xử lý đơn xin hủy đăng ký (`admin/approve_cancels.php`) và điều chuyển giảng viên hướng dẫn (`dean/transfer.php`) nếu cần.
- **Điều kiện chuyển giai đoạn:** Sinh viên phải qua kiểm tra điều kiện tại `EligibilityChecker`; mỗi giảng viên không vượt tổng định mức hướng dẫn của đợt; kết quả chạy Gale–Shapley không có giá trị pháp lý chính thức cho đến khi được xác nhận lưu vào bảng `registrations`.
- **Trạng thái nghiệp vụ tiêu biểu:** `registration(pending -> approved | rejected | cancelled)`, `cancel_request(pending -> approved | rejected)`.
- **Trường hợp ngoại lệ:** Sinh viên trượt điều kiện học lực (xin ngoại lệ ở `BP-01`); đề tài vượt đăng ký sinh ra nhiều nguyện vọng trùng; xung đột giữa gán cứng thủ công và kết quả ghép đôi tự động; sinh viên hủy đăng ký sau khi đã phân bổ.
- **Sự phối hợp giữa các chức năng:** Kết hợp `G02` (điều kiện & quota), `G03` (đề tài), `G04` (đăng ký & Gale–Shapley), `G15` (cân bằng tải DDSS) và `G17` (gửi thông báo kết quả phân bổ).

---

### BP-05: Quy trình Quản lý và Giám sát tiến độ thực hiện

- **Điểm bắt đầu:** Sinh viên có bản ghi đăng ký đề tài hoặc thực tập ở trạng thái đang thực hiện.
- **Điểm kết thúc:** Sinh viên hoàn tất các mốc nộp đề cương, báo cáo tuần và nộp thành công báo cáo/sản phẩm cuối kỳ để chuyển sang khâu xét điều kiện bảo vệ.
- **Tác nhân tham gia:** Sinh viên, Giảng viên hướng dẫn, Doanh nghiệp, Quản trị viên, Tác vụ `cron/weekly_logbook_reminder.php`, Bộ phân tích `AnalyzeProjectHealth`.
- **Các giai đoạn xử lý chính:**
  1. *Quản lý đề cương:* Sinh viên nộp đề cương (`student/submissions.php`); Giảng viên và/hoặc Quản trị viên thẩm định (`lecturer/submissions.php`, `admin/approve_outlines.php`), yêu cầu chỉnh sửa phiên bản mới hoặc phê duyệt.
  2. *Ghi và Thẩm định nhật ký tuần:* Sinh viên nộp báo cáo tiến độ tuần kèm minh chứng (`weekly_reports` hoặc `enterprise_weekly_reports`); Giảng viên hoặc mentor doanh nghiệp đọc, phản hồi và xác nhận.
  3. *Giám sát tự động và Cảnh báo sớm:* Hằng tuần `cron/weekly_logbook_reminder.php` kiểm tra khung thời gian thực hiện (12 tuần đối với B2B, 15 tuần đối với đồ án nội bộ) để tạo nhắc nhở vào `mail_queue`/`notifications`. Đồng thời `AnalyzeProjectHealth` cung cấp phân tích định lượng khoảng cách ngày chưa nộp logbook để giảng viên chủ động hỗ trợ.
  4. *Nộp sản phẩm cuối kỳ:* Sinh viên tải lên báo cáo đồ án (`student/final-submission.php`) hoặc hồ sơ thực tập cuối (`student/internship-final-submission.php`); nếu quá hạn phải có đơn xin phép và duyệt tại `admin/late_submissions.php`.
- **Điều kiện chuyển giai đoạn:** Đề cương chỉ được tính hoàn tất khi chuyển trạng thái duyệt cuối cùng; sinh viên chỉ qua bước nộp cuối kỳ khi tệp tải lên thỏa kiểm tra MIME/kích thước và trong hạn nộp (hoặc có bản ghi ngoại lệ nộp muộn được duyệt).
- **Trạng thái nghiệp vụ tiêu biểu:** `submission(draft -> submitted -> revision_requested -> approved)`, `weekly_report(submitted -> reviewed | flagged)`.
- **Trường hợp ngoại lệ:** Nộp sai định dạng tệp; sinh viên bỏ bẵng nhiều tuần không cập nhật nhật ký; sự cố dữ liệu truy vấn Cron khi thiếu trường `r.created_at` đã được ghi nhận trong mã nguồn `weekly_logbook_reminder.php` (hạn chế kỹ thuật cần lưu ý); sinh viên nộp muộn cần duyệt ngoại lệ.
- **Sự phối hợp giữa các chức năng:** Liên kết trực tiếp `G06` (đề cương) + `G07` (tiến độ) + `G08` (sản phẩm) + `G09` (hỗ trợ hướng dẫn) + `G14` (cảnh báo tiến độ `AI_SUGGESTED`) + `G17` (email nhắc nhở).

---

### BP-06: Quy trình Tổ chức hội đồng và Lập lịch bảo vệ

- **Điểm bắt đầu:** Kết thúc giai đoạn nộp sản phẩm cuối kỳ và Quản trị viên thực hiện lọc danh sách đăng ký đủ điều kiện ra hội đồng bảo vệ.
- **Điểm kết thúc:** Lịch bảo vệ chính thức được Trưởng khoa phê duyệt bằng token xác nhận, công bố đến giảng viên/sinh viên và biên bản hội đồng được cập nhật đầy đủ.
- **Tác nhân tham gia:** Quản trị viên, Trưởng khoa, Thư ký khoa, Giảng viên, Sinh viên, Bộ lập lịch `CspSchedulePlanner` và tối ưu hóa `CouncilOptimizer`.
- **Các giai đoạn xử lý chính:**
  1. *Thẩm định điều kiện bảo vệ:* Kiểm tra sinh viên đã duyệt đề cương, đạt tỷ lệ nhật ký và hoàn tất nộp bài cuối (`admin/registrations.php`).
  2. *Thành lập hội đồng và Phân công vai trò:* Tạo hội đồng bảo vệ (`admin/defense.php`), Trưởng khoa phân công giảng viên theo các chức danh Chủ tịch, Thư ký, Phản biện, Ủy viên (`dean/committees.php`, `council_members`, `defense_council_members`); có thể tham khảo phương án cân bằng tải từ `CouncilOptimizer` (`DDSS`).
  3. *Lập lịch kiểm tra ràng buộc:* Quản trị viên chạy `CspSchedulePlanner` tại `admin/council-scheduler.php` chia các ca 45 phút (Sáng `07:30–10:30`, Chiều `13:30–16:30`, tối đa 4 sinh viên/phiên), bảo đảm loại trừ người hướng dẫn khỏi hội đồng của chính sinh viên mình và kiểm tra trùng phòng/giờ.
  4. *Phê duyệt và Công bố:* Trưởng khoa rà soát lịch nháp và ban hành Dean Approval Token tại `dean/manage_schedules.php` chuyển lịch sang hiệu lực chính thức; Thư ký khoa/Quản trị viên quản lý biên bản phòng hội đồng tại `admin/minutes_management.php`.
- **Điều kiện chuyển giai đoạn:** Hội đồng hợp lệ tối thiểu 3 thành viên khác giảng viên hướng dẫn; lịch chạy bởi `CspSchedulePlanner` hay `CouncilOptimizer` chỉ là bản nháp cho tới khi Trưởng khoa ký/phê duyệt token lịch bảo vệ.
- **Trạng thái nghiệp vụ tiêu biểu:** `defense_schedule(draft -> pending_dean_approval -> approved -> published -> completed)`.
- **Trường hợp ngoại lệ:** Không đủ tối thiểu 3 giảng viên không phải người hướng dẫn -> sinh viên rơi vào danh sách `unscheduled` phải bổ sung nhân sự hội đồng thủ công; xung đột giờ đột xuất của giảng viên yêu cầu điều chỉnh trước ngày bảo vệ.
- **Sự phối hợp giữa các chức năng:** Gắn kết `G08` (nộp cuối đủ điều kiện) -> `G10` (hội đồng & lập lịch) -> `G15` (cân bằng tải hội đồng DDSS) -> `G17` (thông báo lịch bảo vệ) -> `G11` (mở phiên nhập điểm).

---

### BP-07: Quy trình Đánh giá kết quả, Khóa điểm và Hoàn thành học vụ

- **Điểm bắt đầu:** Hội đồng bảo vệ được kích hoạt và bảng điểm thành phần mở cho Giảng viên hướng dẫn, Thành viên hội đồng (hoặc Doanh nghiệp đối với phần thực tập).
- **Điểm kết thúc:** Bảng điểm tổng kết được tính toán chính xác, chốt/khóa toàn đợt, mọi đơn phúc khảo và yêu cầu chỉnh sửa sau bảo vệ đã được xác nhận hoàn thành.
- **Tác nhân tham gia:** Giảng viên hướng dẫn, Thành viên hội đồng bảo vệ, Doanh nghiệp, Trưởng khoa, Thư ký khoa, Quản trị viên, Sinh viên.
- **Các giai đoạn xử lý chính:**
  1. *Lưu nháp và Chấm điểm có kiểm soát:* Thành viên chấm điểm thao tác qua `lecturer/grading_form.php` hoặc luồng `UnifiedGradingWorkflow` (có băm ràng buộc phạm vi `Contract::fingerprint`, phát hiện đổi phạm vi `REBIND_REQUIRED` và chống trùng lặp idempotency `request_key`); song song tính điểm theo công thức trong `GradeCalculator` (mức trọng số tham khảo TP1 0,3 / TP2 0,1 / TP3 0,6 khi áp dụng công thức 339 trong code, đồng thời chạy `validateScoreDifference` chặn ngay nếu chênh lệch giữa các thành viên hội đồng lớn hơn `2,0` điểm).
  2. *Khóa bảng điểm và Xử lý ngoại lệ mở khóa:* Trưởng khoa/Quản trị viên chốt kết quả (`admin/export_results.php`) chuyển hồ sơ sang trạng thái khóa (`LOCKED`); nếu giảng viên cần sửa lỗi nhập liệu phải gửi đơn tại `lecturer/request_unlock.php` để Quản trị viên/Trưởng khoa phê duyệt mở khóa tạm thời (`admin/unlock_requests.php`).
  3. *Phúc khảo điểm:* Sau khi xem điểm tại `student/results.php`, sinh viên có thể nộp đơn phúc khảo (`student/appeal_grade.php`, `grade_appeals`) để Trưởng khoa và Quản trị viên thẩm định giải quyết (`dean/appeals.php`, `admin/appeals_management.php`).
  4. *Chỉnh sửa sau bảo vệ:* Sinh viên nộp bản báo cáo/sản phẩm đã chỉnh sửa theo kết luận hội đồng (`student/results.php`) chờ giảng viên/khoa xác nhận hoàn tất học vụ.
- **Điều kiện chuyển giai đoạn:** Không chốt được điểm tổng kết nếu phát hiện chênh lệch hội đồng > 2,0 điểm mà chưa hội ý xử lý; không ghi điểm mới vào bản ghi đã khóa trừ khi mở khóa có log lý do; chỉ cho phép chuyển dữ liệu sang trạng thái `FINALIZED` của E-Profile và Trust sau khi hoàn tất cả điểm và hậu bảo vệ.
- **Trạng thái nghiệp vụ tiêu biểu:** `grading(draft -> locked | unlock_requested -> unlocked -> finalized)`, `appeal(submitted -> under_review -> resolved_changed | resolved_unchanged)`.
- **Trường hợp ngoại lệ:** Chênh lệch điểm thành viên hội đồng > 2,0 điểm (`Exception`); xung đột phiên bản bản nháp (`VERSION_CONFLICT`) khi có hai thao tác đồng thời; xung đột dữ liệu giữa điểm doanh nghiệp (`enterprise_evaluations`) và điểm tổng hợp; phúc khảo làm thay đổi điểm cần khóa lại và đồng bộ chứng nhận mới.
- **Sự phối hợp giữa các chức năng:** Kết nối trực tiếp `G10` (danh sách hội đồng) -> `G11` (chấm điểm, khóa, phúc khảo) -> `G12` (chỉnh sửa sau bảo vệ) -> `G13` (cập nhật E-Profile chính thức) -> `G16` (phát hành bằng chứng Trust).

---

### BP-08: Quy trình Cấp phát và Xác thực chứng nhận học thuật

- **Điểm bắt đầu:** Bản ghi kết quả học vụ tại Core (`academic_assessment_records` / kết quả bảo vệ / hoàn thành thực tập) đạt điều kiện hợp lệ cuối cùng (`FINALIZED`) hoặc giấy giới thiệu được duyệt phát hành.
- **Điểm kết thúc:** Chứng nhận được tạo chữ ký Ed25519 (và tùy chọn dấu thời gian TSA + gốc Merkle neo lên Ethereum Sepolia), sinh viên tải được chứng nhận/gói bằng chứng di động và bên thứ ba kiểm chứng thành công tính nguyên vẹn trên cổng công khai.
- **Tác nhân tham gia:** Quản trị viên/Hệ thống tự động hậu kiểm, Sinh viên, Người dùng tra cứu công khai, Module `Trust` (JCS, Ed25519, TSA, Merkle, EVM), Mạng Ethereum Sepolia.
- **Các giai đoạn xử lý chính:**
  1. *Đọc sự kiện đã chốt (Read-Only Core Projection):* `SqlFinalizedAcademicFactReader` truy xuất dữ liệu đã hoàn tất của sinh viên; nếu chưa đủ điều kiện trả về `NOT_ELIGIBLE_FOR_ISSUANCE` và dừng ngay (không chạm dữ liệu Core).
  2. *Chuẩn hóa và Ký chứng nhận:* `IssueCredential` chuẩn hóa dữ liệu theo RFC 8785, tạo mã băm `payload_hash` SHA-256, gắn `SIGNATURE_CONTEXT` và ký bằng `ConfiguredEd25519CredentialSigner` lưu vào bảng `academic_credentials`.
  3. *Đóng dấu thời gian và Gom lô Merkle (Post-Fact Ancillary):* `OpenSslRfc3161Provider` có thể xin dấu thời gian vào `tsa_records`; `MerkleBatchService` tập hợp lô chứng nhận theo thứ tự khóa chuỗi dựng cây Merkle (`SHA-256-BINARY-ODD-DUPLICATE-NO-PREFIX`) và gọi `SepoliaBlockchainAdapter` lưu gốc 32 byte vào hợp đồng `AcademicAnchor.sol` (`0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`), tuyệt đối không gửi PII lên chuỗi.
  4. *Cấp phát và Kiểm chứng công khai:* Sinh viên xem chứng nhận kèm mã QR offline tại `student/completion-certificate.php`. Khi người ngoài truy cập `verify-academic-credential.php`, hệ thống xác minh chữ ký, bằng chứng Merkle, trạng thái neo chuỗi và hỗ trợ xuất tệp JSON `SmartThesis-Portable-Proof-V1` cho trình duyệt tự đối chiếu SHA-256 via WebCrypto.
- **Điều kiện chuyển giai đoạn:** Chứng nhận chỉ được sinh sau khi sự kiện nguồn hoàn tất (`SCHOOL_AUTHORITATIVE` có trước `VERIFICATION_ONLY`); trường hợp mất kết nối TSA hoặc Sepolia RPC chỉ làm tạm hoãn tầng neo chuỗi ngoài (`LOCAL_MERKLE_ONLY` hoặc `ANCHOR_UNAVAILABLE`), không làm mất giá trị kết quả học tập trong CSDL Core.
- **Trạng thái nghiệp vụ tiêu biểu:** `credential(pending -> issued -> timestamped -> merkle_batched -> anchored | revoked)`.
- **Trường hợp ngoại lệ:** Hồ sơ chưa hoàn tất hậu bảo vệ bị từ chối phát hành (`NOT_ELIGIBLE_FOR_ISSUANCE`); sai lệch khóa cấu hình Ed25519; máy chủ TSA từ chối hoặc lỗi mạng RPC Sepolia; tệp bằng chứng bị chỉnh sửa 1 byte dẫn tới sai chữ ký và mã băm trên cổng công khai.
- **Sự phối hợp giữa các chức năng:** Kết nối trực tiếp `G11/G12` (sự kiện học vụ chốt) -> `G13` (E-Profile chỉ đọc) -> `G16` (toàn bộ quy trình Trust và xác minh QR/Blockchain) -> `G18` (báo cáo thống kê chứng nhận).
