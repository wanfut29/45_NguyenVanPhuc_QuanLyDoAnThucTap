# BẢN ĐỒ DỮ LIỆU & TÍCH HỢP HỆ THỐNG (DATA & INTEGRATION MAP)
## Smart-Thesis Core System Baseline — Commit `0fcf01b`

Tài liệu này cung cấp danh mục chi tiết của **53 bảng cơ sở dữ liệu** phân theo từng Bounded Context, xác định các nguồn dữ liệu có thẩm quyền cao nhất (Authoritative Data), các biểu đồ máy trạng thái (State Machines) và ma trận tích hợp với các hệ thống/nhà cung cấp bên ngoài.

---

## 1. DANH MỤC 53 BẢNG CƠ SỞ DỮ LIỆU PHÂN THEO BOUNDED CONTEXT

Cơ sở dữ liệu của Smart-Thesis được xây dựng trên nền tảng **MySQL 8.0 (InnoDB)**, sử dụng bộ mã ký tự `utf8mb4_unicode_ci`. Tại baseline `0fcf01b`, toàn bộ 53 bảng dữ liệu được đóng băng và giữ nguyên vẹn 100%.

### 1.1 Phân hệ Định danh & Phân quyền (Identity Context — 4 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `users` | Tài khoản người dùng (SV, GV, Khoa, Admin, DN) | `id` | Không | `username` (UNIQUE), `email`, `role` |
| `password_resets` | Mã token khôi phục mật khẩu sử dụng 1 lần | `id` | Không | `token_hash` (INDEX), `expires_at` |
| `security_vault_logs` | Nhật ký bảo mật của phân hệ Privacy Vault | `id` | `user_id` -> `users.id` | Mã hóa AES-256 nội dung nhạy cảm |
| `audit_logs` | Lịch sử truy vết và kiểm toán thay đổi dữ liệu | `id` | `user_id` -> `users.id` | Chuỗi bất biến (Append-only) |

### 1.2 Phân hệ Cấu hình Học vụ (Academic Context — 2 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `registration_rounds` | Cấu hình đợt đăng ký, tiêu chí và thời hạn mốc | `id` | Không | `academic_year`, `semester`, `round_number` |
| `exception_requests` | Yêu cầu xin đặc cách học vụ (vượt chỉ tiêu, trễ hạn) | `id` | `student_id` -> `users.id` | `status` (pending/approved/rejected) |

### 1.3 Phân hệ Quản lý Đề tài (Topics Context — 7 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `topics` | Kho đề tài khóa luận và thực tập tốt nghiệp | `id` | `lecturer_id` -> `users.id` | `max_slots` >= 1, `status`, `approval_status` |
| `enterprise_topics` | Quan hệ mở rộng đề tài do doanh nghiệp đề xuất | `id` | `topic_id` -> `topics.id`, `enterprise_id` | Liên kết pháp nhân doanh nghiệp đối tác |
| `skills` | Danh mục kỹ năng / công nghệ chuẩn hóa | `id` | Không | `name` (UNIQUE) |
| `user_skills` | Kỹ năng được khai báo của người dùng | `id` | `user_id` -> `users.id`, `skill_id` | Đánh giá năng lực sinh viên |
| `preferences` | Danh sách nguyện vọng đăng ký đề tài của SV | `id` | `student_id` -> `users.id`, `topic_id` | Phục vụ thuật toán Gale-Shapley |
| `ai_suggestions` | Dữ liệu đệm kết quả gợi ý đề tài thông minh | `id` | `student_id` -> `users.id`, `topic_id` | `similarity_score`, Dữ liệu phái sinh |
| `ai_feedbacks` | Phản hồi của người dùng về độ liên quan của gợi ý | `id` | `student_id`, `topic_id` | Đánh giá chất lượng mô hình |

### 1.4 Phân hệ Đăng ký & Phân bổ (Registration Context — 8 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `registrations` | Hồ sơ đăng ký đề tài cốt lõi của sinh viên | `id` | `student_id`, `topic_id`, `lecturer_id` | Khóa hàng bi quan khi duyệt (`FOR UPDATE`) |
| `topic_applications` | Đơn xin ứng tuyển vào đề tài doanh nghiệp | `id` | `student_id`, `topic_id` | Chờ doanh nghiệp phê duyệt |
| `topic_change_requests` | Đơn yêu cầu thay đổi tên hoặc phạm vi đề tài | `id` | `registration_id` -> `registrations.id`| Phê duyệt bởi GVHD và Khoa |
| `topic_transfer_requests`| Đơn xin chuyển giao sinh viên giữa các GVHD | `id` | `registration_id`, `from_lecturer`, `to_lecturer` | Yêu cầu 2 GV xác nhận |
| `cancel_requests` | Yêu cầu xin hủy đăng ký đề tài của sinh viên | `id` | `registration_id` -> `registrations.id`| Quản trị viên/Khoa phê chuẩn |
| `introduction_letters` | Giấy giới thiệu thực tập có mã QR bảo mật | `id` | `student_id`, `enterprise_id` | `qr_token` (UNIQUE, Cryptographic Nonce) |
| `internship_placements`| Bản ghi điều phối vị trí thực tập doanh nghiệp | `id` | `student_id`, `enterprise_id` | Trạng thái tiếp nhận thực tập |
| `enterprise_internships`| Hồ sơ theo dõi toàn diện đợt thực tập B2B | `id` | `student_id`, `enterprise_id`, `topic_id` | Giám sát từ tiếp nhận đến nghiệm thu |

### 1.5 Phân hệ Nộp tài liệu & Toàn vẹn (Submission Context — 11 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `submissions` | Hồ sơ nộp bản khóa luận tốt nghiệp chính thức (ZIP)| `id` | `registration_id` -> `registrations.id`| `file_hash`, `plagiarism_score`, `status` |
| `weekly_reports` | Nhật ký báo cáo tiến độ tuần khóa luận tốt nghiệp | `id` | `registration_id` -> `registrations.id`| Khóa đơn duy nhất tuần `(reg_id, week_no)` |
| `enterprise_weekly_reports`| Nhật ký báo cáo tuần thực tập tại doanh nghiệp | `id` | `internship_id` -> `enterprise_internships.id`| Xác nhận của mentor doanh nghiệp |
| `thesis_milestones` | Cột mốc hoàn thành các giai đoạn khóa luận | `id` | `registration_id` -> `registrations.id`| Tiến độ phần trăm |
| `code_fingerprints` | Dấu vân tay mã nguồn phục vụ phát hiện sao chép | `id` | `submission_id` -> `submissions.id` | Mã băm khối cú pháp (AST Hash) |
| `plagiarism_scans` | Bản ghi chi tiết kết quả quét tương đồng tài liệu | `id` | `submission_id` -> `submissions.id` | Tỷ lệ tương đồng, đoạn trùng lặp |
| `tsa_records` | Chứng thư thời gian RFC 3161 niêm phong bản quyền | `id` | `submission_id` -> `submissions.id` | Token `.tsr` nhận từ máy chủ TSA |
| `documents` | Bảng kê khai tài liệu đính kèm hệ thống | `id` | `uploaded_by` -> `users.id` | Phân loại MIME và đường dẫn an toàn |
| `document_templates` | Mẫu tài liệu chuẩn (BM22, biểu mẫu đánh giá) | `id` | Không | Định dạng mẫu báo cáo |
| `document_signatures` | Bản ghi chữ ký số gắn với tài liệu | `id` | `document_id` -> `documents.id` | Khóa công khai, chuỗi chữ ký |
| `copyright_ledger` | Sổ bộ chứng nhận quyền tác giả khóa luận | `id` | `registration_id` -> `registrations.id`| Mã định danh chứng chỉ tốt nghiệp |

### 1.6 Phân hệ Hội đồng & Bảo vệ (Defense Context — 7 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `defenses` | Phiên bảo vệ khóa luận của từng sinh viên | `id` | `registration_id` -> `registrations.id`| `defense_date`, `location`, `status` |
| `defense_schedules` | Lịch trình tổng thể các phiên hội đồng trong đợt | `id` | `round_id` -> `registration_rounds.id`| Gắn kết **Dean Approval Token** |
| `councils` | Danh mục hội đồng chấm bảo vệ khóa luận | `id` | `round_id` -> `registration_rounds.id`| Tên hội đồng, ngành đào tạo |
| `council_members` | Thành viên tham gia hội đồng (Chủ tịch, Thư ký...)| `id` | `council_id` -> `councils.id`, `lecturer_id`| Vai trò thành viên trong hội đồng |
| `council_assignments` | Phân công sinh viên bảo vệ trước hội đồng | `id` | `council_id`, `registration_id` | Thứ tự bảo vệ trong buổi |
| `defense_councils` | Bảng ánh xạ quan hệ hội đồng bảo vệ mở rộng | `id` | `council_id`, `defense_id` | Đồng bộ dữ liệu lịch |
| `defense_council_members`| Chi tiết phân vai giảng viên trong hội đồng bảo vệ| `id` | `defense_id`, `lecturer_id` | Phục vụ kiểm tra thẩm quyền chấm điểm |

### 1.7 Phân hệ Đánh giá & Điểm số (Evaluation Context — 7 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `grades` | Bảng điểm bảo vệ chính thức (Authoritative Grade)| `id` | `registration_id` -> `registrations.id`| `final_score`, `grading_status = 'finalized'`|
| `grade_appeals` | Đơn xin phúc khảo kết quả điểm số của sinh viên | `id` | `registration_id` -> `registrations.id`| Quyết định giải quyết của Trưởng khoa |
| `reviews` | Phiếu nhận xét chi tiết của CBHD và Phản biện | `id` | `registration_id`, `reviewer_id` | Điểm thành phần và ý kiến nhận xét |
| `enterprise_reviews` | Ý kiến phản hồi của sinh viên về môi trường DN | `id` | `enterprise_id`, `student_id` | Đánh giá ẩn danh chất lượng đối tác |
| `enterprise_evaluations`| Phiếu điểm đánh giá năng lực của đối tác DN | `id` | `internship_id` -> `enterprise_internships.id`| **Ký số RSA-2048**, Con dấu điện tử |
| `exit_interviews` | Khảo sát tốt nghiệp và việc làm của sinh viên | `id` | `student_id` -> `users.id` | Dữ liệu thống kê chuẩn đầu ra |
| `research_achievements`| Thành tích nghiên cứu khoa học, bài báo, sáng chế | `id` | `student_id` -> `users.id` | Điểm thưởng khuyến khích |

### 1.8 Phân hệ Hạ tầng dùng chung & Vận hành (Shared & Operations — 7 bảng)
| Tên bảng | Mục đích lưu trữ | Khóa chính | Khóa ngoại chính | Ràng buộc quan trọng |
|---|---|---|---|---|
| `enterprises` | Hồ sơ pháp nhân đối tác doanh nghiệp | `id` | `user_id` -> `users.id` (nếu có) | `tax_code`, `status` (unverified/active) |
| `announcements` | Thông báo chung toàn trường hoặc theo nhóm vai trò | `id` | Không | Ngày hết hạn thông báo |
| `notifications` | Thông báo cá nhân tức thời gửi tới người dùng | `id` | `user_id` -> `users.id` | `is_read`, Thời gian xem |
| `mail_queue` | Hàng đợi gửi thư điện tử nền (Async Email Queue) | `id` | Không | Trạng thái gửi, số lần thử lại |
| `jobs` | Bảng quản lý tác vụ nền kế thừa | `id` | Không | Xử lý hàng đợi |
| `background_jobs` | Tác vụ xử lý ngầm (quét mã nguồn, xuất báo cáo) | `id` | Không | `status`, `attempts`, `payload` |
| `system_settings` | Cấu hình hệ thống lưu trong CSDL | `id` | Không | Cặp `setting_key` - `setting_value` |

---

## 2. NGUỒN DỮ LIỆU CÓ THẨM QUYỀN (AUTHORITATIVE DATA VS. DERIVATIVE DATA)

Hệ thống phân định ranh giới nghiêm ngặt giữa **Dữ liệu có thẩm quyền học vụ (Authoritative Data)** và **Dữ liệu phái sinh hỗ trợ (Derivative Data)**:

```mermaid
graph TD
    subgraph Authoritative Academic Source of Truth
        CoreDB[(MySQL InnoDB Master)]
        Users[users & academic_profiles]
        Regs[registrations: approved]
        Submissions[submissions: verified]
        Defenses[defenses & defense_schedules]
        Grades[grades: finalized]
        EnterpriseEval[enterprise_evaluations: signed]
    end

    subgraph Derivative & Non-Authoritative Data
        AISuggest[ai_suggestions: embeddings]
        PlagScans[plagiarism_scans: similarity index]
        Cache[Redis / Memory Cache]
        TempFiles[temporary zip extractions]
    end

    CoreDB --> Users
    CoreDB --> Regs
    CoreDB --> Submissions
    CoreDB --> Defenses
    CoreDB --> Grades
    CoreDB --> EnterpriseEval

    Users -.-> AISuggest
    Submissions -.-> PlagScans
```

### Nguyên tắc tối cao đối với dữ liệu:
1. **Toàn vẹn học thuật tuyệt đối**: Chỉ có các bản ghi nằm trong `users`, `registrations`, `grades`, `defenses`, `enterprise_evaluations` mới có giá trị pháp lý học vụ.
2. **AI không bao giờ là nguồn dữ liệu thẩm quyền**: Toàn bộ dữ liệu sinh ra từ các mô hình học máy (như điểm tương đồng văn bản, nhãn gợi ý đề tài, tóm tắt nội dung) đều là dữ liệu phái sinh (`ai_suggestions`, `plagiarism_scans`). Các dữ liệu này chỉ đóng vai trò khuyến nghị cho con người và **TUYỆT ĐỐI KHÔNG ĐƯỢC PHÉP** tự động thay đổi trạng thái học vụ thẩm quyền.

---

## 3. CÁC MÁY TRẠNG THÁI NGHIỆP VỤ (STATE MACHINES)

### 3.1 Máy trạng thái Đề tài (Topic State Machine)
```mermaid
stateDiagram-v2
    [*] --> Draft: Giảng viên khởi tạo
    Draft --> PendingApproval: Nộp thẩm định
    PendingApproval --> Rejected: Trưởng khoa từ chối
    Rejected --> Draft: Chỉnh sửa lại
    PendingApproval --> Approved: Trưởng khoa phê duyệt
    Approved --> Open: Đợt mở đăng ký
    Open --> Full: Đủ chỉ tiêu (approved = max_slots)
    Full --> Open: Có SV hủy / chuyển đề tài
    Open --> InProgress: Đóng đợt đăng ký
    Full --> InProgress: Đóng đợt đăng ký
    InProgress --> Archived: Nghiệm thu hoàn tất
```

### 3.2 Máy trạng thái Đăng ký đề tài (Registration State Machine)
```mermaid
stateDiagram-v2
    [*] --> Pending: Sinh viên nộp đơn đăng ký
    Pending --> Approved: CBHD duyệt (Khóa bi quan FOR UPDATE)
    Pending --> Rejected: CBHD từ chối
    Pending --> Cancelled: Tự động hủy khi SV được duyệt đề tài khác (INV-REG-07)
    Approved --> Cancelled: Sinh viên nộp đơn xin hủy được duyệt
    Approved --> SupervisorApproved: Nộp bản cuối được CBHD thông qua
    SupervisorApproved --> Completed: Bảo vệ đạt & nộp bản sửa sau bảo vệ
```

### 3.3 Máy trạng thái Nộp tài liệu (Submission State Machine)
```mermaid
stateDiagram-v2
    [*] --> OutlineSubmitted: SV nộp đề cương PDF
    OutlineSubmitted --> OutlineApproved: CBHD duyệt đề cương
    OutlineSubmitted --> OutlineRejected: CBHD yêu cầu nộp lại
    OutlineRejected --> OutlineSubmitted: SV nộp đề cương sửa đổi
    
    OutlineApproved --> InProgress: Nộp các báo cáo tuần
    InProgress --> FinalSubmitted: Nộp tệp khóa luận hoàn chỉnh (ZIP)
    FinalSubmitted --> FinalApproved: CBHD duyệt cho phép bảo vệ
    FinalApproved --> SoftCopyVerified: Giáo vụ thẩm tra bản mềm & bản cứng
```

### 3.4 Máy trạng thái Lập lịch Hội đồng (Defense Council State Machine)
```mermaid
stateDiagram-v2
    [*] --> Draft: Xếp lịch tự động bằng thuật toán CSP
    Draft --> TokenIssued: Trưởng khoa ký duyệt Dean Approval Token (Type D)
    TokenIssued --> Scheduled: Kích hoạt lịch chính thức & thông báo
    Scheduled --> InProgress: Diễn ra phiên bảo vệ
    InProgress --> Completed: Hội đồng chấm điểm xong
```

### 3.5 Máy trạng thái Đánh giá & Bảng điểm (Evaluation State Machine)
```mermaid
stateDiagram-v2
    [*] --> Draft: Thành viên hội đồng nhập điểm từng phần
    Draft --> Recorded: Đủ điểm của tất cả thành viên
    Recorded --> Finalized: Trưởng khoa chốt sổ (Khóa bất biến INV-EVA-04)
    Finalized --> AppealPending: Sinh viên nộp đơn phúc khảo
    AppealPending --> Finalized: Bác đơn phúc khảo
    AppealPending --> Updated: Chấp thuận sửa điểm phúc khảo
    Updated --> Finalized: Trưởng khoa chốt lại bảng điểm
```

---

## 4. MA TRẬN TÍCH HỢP HỆ THỐNG NGOÀI (EXTERNAL INTEGRATIONS)

| Nhà cung cấp / Giao thức | Mục đích tích hợp | Hướng dữ liệu | Thời gian chờ (Timeout) | Cơ chế thử lại (Retry) | Chính sách xử lý sự cố (Failure Policy) |
|---|---|:---:|:---:|:---:|---|
| **Google OAuth2** | Đăng nhập một lần (SSO) tài khoản trường và đối tác | Inbound / Outbound | 5 giây | 0 lần (Fail fast) | Chuyển hướng người dùng về trang đăng nhập cục bộ kèm thông báo lỗi an toàn. |
| **RFC 3161 TSA Client** | Đóng dấu thời gian niêm phong bản quyền tài liệu khóa luận | Outbound | 10 giây | 2 lần (Exponential backoff) | Ghi log cảnh báo; cho phép lưu tệp tin ở chế độ chờ đóng dấu (Pending TSA). |
| **Google Drive API** | Lưu trữ tệp tin phụ trợ dung lượng lớn (Đang có nợ kỹ thuật) | Outbound | 30 giây | 1 lần | Lưu trữ cục bộ an toàn (`src/storage/secure/`) làm phương án dự phòng mặc định. |
| **SMTP Server** | Gửi thông báo và mã khôi phục mật khẩu một lần | Outbound | 5 giây | 3 lần qua `mail_queue` | Đẩy thư vào bảng hàng đợi nền `mail_queue`, không làm gián đoạn yêu cầu HTTP của người dùng. |
| **Academic ERP** | Đồng bộ danh sách sinh viên, điểm trung bình và tín chỉ | Inbound (M2M) | 15 giây | Không | Xác thực qua tiêu đề bí mật `X-ERP-Secret` (`hash_equals`); từ chối toàn bộ nếu sai khóa (Fail-closed). |
| **M8 AI Gateway (Mock/Client)** | Hỗ trợ gợi ý đề tài và rà soát trùng lặp văn bản | Outbound | 8 giây | 1 lần | **Fail-safe**: Trả về danh sách rỗng hoặc thông báo dịch vụ AI không khả dụng; tuyệt đối không chặn luồng học vụ. |
