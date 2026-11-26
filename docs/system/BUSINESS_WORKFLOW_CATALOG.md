# DANH MỤC QUY TRÌNH NGHIỆP VỤ (BUSINESS WORKFLOW CATALOG)
## Smart-Thesis Core System Baseline — Commit `0fcf01b`

Tài liệu này mô tả chi tiết toàn bộ các quy trình nghiệp vụ cốt lõi đang vận hành trên nền tảng **Smart-Thesis**, bao gồm các bước tuần tự, tác tử thực hiện, dữ liệu đầu vào, kết quả đầu ra, các điều kiện tiên quyết và các bất biến nghiệp vụ bắt buộc phải thỏa mãn.

---

## 1. QUY TRÌNH THIẾT LẬP CẤU HÌNH ĐÀO TẠO & ĐỢT ĐĂNG KÝ (ACADEMIC SETUP)

### 1.1 Mục đích
Khởi tạo niên khóa, học kỳ và mở các đợt đăng ký khóa luận tốt nghiệp hoặc thực tập tốt nghiệp, thiết lập các tiêu chí sàng lọc sinh viên và định mức tải của cán bộ hướng dẫn.

### 1.2 Tác tử tham gia
- **Quản trị viên (Admin)**: Khởi tạo và thiết lập thông số.
- **Trưởng khoa (Dean)**: Phê duyệt định mức giảng viên và phê chuẩn đợt.
- **Hệ thống ERP**: Đồng bộ dữ liệu sinh viên, điểm trung bình tích lũy (GPA) và số tín chỉ hoàn thành.

### 1.3 Quy trình thực hiện chi tiết
```mermaid
sequenceDiagram
    autonumber
    actor Admin as Quản trị viên
    actor Dean as Trưởng khoa
    participant Sys as Smart-Thesis Core
    participant ERP as Hệ thống Đào tạo (ERP)

    Admin->>Sys: Khởi tạo Năm học & Học kỳ (academic_years, semesters)
    Admin->>Sys: Đồng bộ danh sách sinh viên & GPA/Tín chỉ từ ERP
    Sys->>Sys: Tính toán điều kiện làm khóa luận (GPA >= 2.5, Tín chỉ >= 120)
    Dean->>Sys: Thiết lập định mức hướng dẫn theo học hàm (TS: 5, PGS: 8, GS: 10)
    Admin->>Sys: Khởi tạo Đợt đăng ký (registration_rounds)
    Note over Admin,Sys: Thiết lập mốc: Mở ĐK, Đóng ĐK, Nộp đề cương, Nộp bản cuối, Đợt bảo vệ
    Sys->>Sys: Kích hoạt trạng thái đợt = 'open'
    Sys-->>Admin: Phát thông báo đợt đăng ký mới cho toàn thể Sinh viên & Giảng viên
```

### 1.4 Bất biến nghiệp vụ & Ràng buộc an toàn
- `INV-ACA-01`: Một đợt đăng ký hợp lệ bắt buộc phải có ngày bắt đầu trước ngày kết thúc và thời hạn nộp đề cương phải trước thời hạn nộp bản cuối.
- `INV-ACA-02`: Sinh viên không đạt chuẩn điều kiện làm khóa luận (`thesis_eligible = 0`) bị hệ thống chặn ở mức Domain, không thể tạo đơn đăng ký đề tài khóa luận.
- `INV-ACA-03`: Định mức hướng dẫn của giảng viên trong một đợt không được vượt quá trần quy định theo học hàm / học vị.

---

## 2. QUY TRÌNH QUẢN LÝ ĐỀ TÀI (TOPIC MANAGEMENT LIFECYCLE)

### 2.1 Mục đích
Quản lý vòng đời của đề tài từ khi được đề xuất, qua khâu thẩm định của Trưởng bộ môn/Trưởng khoa, đến khi được công bố mở cho sinh viên đăng ký.

### 2.2 Tác tử tham gia
- **Giảng viên (Lecturer)**: Đề xuất đề tài khóa luận mới.
- **Doanh nghiệp (Enterprise)**: Đề xuất đề tài thực tập doanh nghiệp.
- **Trưởng khoa / Quản trị viên (Dean/Admin)**: Thẩm định, duyệt hoặc từ chối đề tài.
- **Sinh viên (Student)**: Tra cứu đề tài đã duyệt, đề xuất đề tài nguyện vọng cá nhân.

### 2.3 Quy trình thực hiện chi tiết
```mermaid
stateDiagram-v2
    [*] --> Draft: Giảng viên / DN khởi tạo đề tài
    Draft --> PendingApproval: Nộp phê duyệt
    PendingApproval --> Approved: Trưởng khoa thẩm định & duyệt
    PendingApproval --> Rejected: Trưởng khoa từ chối (nêu rõ lý do)
    Rejected --> Draft: Giảng viên chỉnh sửa nội dung
    Approved --> Open: Đợt đăng ký mở -> Mở tiếp nhận sinh viên
    Open --> Full: Số lượng sinh viên được duyệt = max_slots
    Full --> Open: Sinh viên hủy đăng ký / Chuyển đề tài
    Open --> InProgress: Kết thúc đợt đăng ký -> Thực hiện
    Full --> InProgress: Kết thúc đợt đăng ký -> Thực hiện
    InProgress --> Archived: Nghiệm thu & Lưu trữ
```

### 2.4 Bất biến nghiệp vụ & Ràng buộc an toàn
- `INV-TOP-01`: Chỉ các đề tài có trạng thái `status = 'open'` và `approval_status = 'approved'` mới được hiển thị trong danh mục cho sinh viên đăng ký.
- `INV-TOP-02`: Đề tài do đối tác doanh nghiệp đề xuất chỉ được duyệt khi doanh nghiệp đó đã được Quản trị viên xác thực hồ sơ pháp nhân (`enterprises.status = 'active'`).
- `INV-TOP-03`: Giới hạn sinh viên tối đa (`max_slots`) của đề tài phải là số nguyên dương $\ge 1$.

---

## 3. QUY TRÌNH ĐĂNG KÝ ĐỀ TÀI & PHÂN CÔNG HƯỚNG DẪN (REGISTRATION & ALLOCATION)

### 3.1 Hai cơ chế đăng ký được hệ thống hỗ trợ
1. **Cơ chế Đăng ký trực tiếp (Direct Registration & Supervisor Approval)**: Sinh viên chọn đề tài và Giảng viên hướng dẫn trực tiếp xem xét phê duyệt đơn.
2. **Cơ chế Nguyện vọng & Phân bổ tự động (Gale-Shapley Stable Matching)**: Sinh viên nộp danh sách nguyện vọng (nguyện vọng 1, 2, 3) và giảng viên nộp danh sách ưu tiên sinh viên; Quản trị viên kích hoạt thuật toán ghép cặp ổn định Gale-Shapley.

### 3.2 Quy trình Đăng ký trực tiếp & Bảo vệ tranh chấp (Race Condition Protection)
Khi một đề tài chỉ còn lại đúng 1 chỉ tiêu cuối cùng (`max_slots = 1`), nếu có 2 sinh viên cùng nộp đơn và 2 tiến trình đồng thời cố gắng duyệt, hệ thống áp dụng cơ chế khóa bi quan (`SELECT ... FOR UPDATE`) để triệt tiêu lỗi tranh chấp tài nguyên (TOCTOU).

```mermaid
sequenceDiagram
    autonumber
    actor SV as Sinh viên
    actor GV as Giảng viên
    participant Bridge as RegistrationBridge
    participant App as ApproveRegistration Use Case
    participant Repo as SqlRegistrationRepository
    participant DB as MySQL (InnoDB)

    SV->>Bridge: registerTopic(student_id, topic_id)
    Bridge->>DB: INSERT INTO registrations (status = 'pending')
    
    GV->>Bridge: approveRegistration(registration_id, lecturer_id)
    Bridge->>App: execute(registration_id, lecturer_id)
    App->>DB: Bắt đầu giao dịch (BEGIN TRANSACTION)
    App->>Repo: lockTopicForUpdate(topic_id)
    Repo->>DB: SELECT id, max_slots FROM topics WHERE id = ? FOR UPDATE
    App->>Repo: lockLecturerQuotaForUpdate(lecturer_id)
    Repo->>DB: SELECT * FROM lecturer_quotas WHERE lecturer_id = ? FOR UPDATE
    
    App->>Repo: countApprovedByTopicId(topic_id)
    Note over App,Repo: Tính toán lại chính xác số lượng đã duyệt BÊN TRONG giao dịch
    alt Số lượng đã duyệt < max_slots và Giảng viên chưa vượt quota
        App->>Repo: updateStatus(registration_id, 'approved')
        App->>Repo: autoCancelOtherPendingRegistrations(student_id)
        Note over App,Repo: Tự động hủy toàn bộ đơn chờ duyệt khác của sinh viên (INV-REG-07)
        App->>DB: Xác nhận giao dịch (COMMIT)
        Bridge-->>GV: Phê duyệt thành công
    else Hết chỉ tiêu đề tài hoặc Vượt quota giảng viên
        App->>DB: Hủy bỏ giao dịch (ROLLBACK)
        Bridge-->>GV: Báo lỗi: Đề tài đã hết slot hoặc vượt quota giảng viên
    end
```

### 3.3 Bất biến nghiệp vụ & Ràng buộc an toàn
- `INV-REG-05`: Giảng viên không được phép duyệt số lượng sinh viên vượt quá hạn ngạch (quota) đã cấp trong đợt.
- `INV-REG-06`: Số lượng đăng ký được duyệt (`approved`) không bao giờ được vượt quá `max_slots` của đề tài trong mọi điều kiện đồng thời.
- `INV-REG-07`: Khi một đơn đăng ký của sinh viên được chuyển sang trạng thái `approved`, tất cả các đơn đăng ký khác ở trạng thái `pending` của sinh viên đó trong cùng đợt sẽ tự động bị hủy (`cancelled`).

---

## 4. QUY TRÌNH NỘP BÁO CÁO & THEO DÕI TIẾN ĐỘ (SUBMISSION WORKFLOW)

### 4.1 Phân cấp tài liệu nộp
Vòng đời nghiên cứu khóa luận yêu cầu sinh viên phải hoàn thành 4 mốc nộp tài liệu bắt buộc:
1. **Đề cương chi tiết (Outline Submission)**: Tệp PDF mô tả mục tiêu, bài toán, phương pháp và kế hoạch thực hiện.
2. **Nhật ký tiến độ tuần (Weekly Progress Reports)**: Tối thiểu các tuần theo quy định, kèm liên kết mã nguồn (GitHub/GitLab) và sản phẩm.
3. **Bản nộp toàn văn chính thức (Final Thesis Dossier)**: Tệp nén ZIP chứa báo cáo hoàn chỉnh (PDF), mã nguồn, tập dữ liệu và video minh họa.
4. **Hồ sơ thực tập tốt nghiệp (Internship Final Dossier)**: Báo cáo thực tập, nhật ký công việc tại doanh nghiệp và phiếu xác nhận của đơn vị tiếp nhận.

### 4.2 Quy trình nộp và kiểm soát toàn vẹn
```mermaid
sequenceDiagram
    autonumber
    actor SV as Sinh viên
    actor GV as Giảng viên hướng dẫn
    participant Bridge as SubmissionBridge
    participant Scanner as Plagiarism / Integrity Scanner
    participant TSA as RFC 3161 TSA Service
    participant Storage as File Storage (Outside WebRoot)
    participant DB as Database

    SV->>Bridge: submitOutline(registration_id, outline_pdf)
    Bridge->>Bridge: Xác thực loại tệp PDF & Giới hạn dung lượng (<= 50 MiB)
    Bridge->>Storage: Lưu trữ tệp với mã băm ngẫu nhiên
    Bridge->>DB: Cập nhật outline_status = 'submitted'
    GV->>Bridge: approveOutline(registration_id, lecturer_id)
    Bridge->>DB: Cập nhật outline_status = 'approved'
    
    loop Tiến độ các tuần (Tuần 1 -> Tuần n)
        SV->>Bridge: submitWeeklyReport(registration_id, week_number, report_content, product_url)
        Bridge->>DB: Lưu nhật ký tiến độ (Khóa bi quan ngăn trùng lặp tuần)
        GV->>Bridge: reviewWeeklyReport(report_id, lecturer_id, feedback, is_approved)
    end
    
    SV->>Bridge: submitFinalThesis(registration_id, final_zip, abstract)
    Note over Bridge,Scanner: Kiểm tra điều kiện: Outline duyệt + Đạt số tuần quy định
    Bridge->>Storage: Giải nén kiểm tra cấu trúc ZIP, chặn Path Traversal (../)
    Bridge->>Scanner: Quét độ tương đồng mã nguồn & kiểm tra vi phạm
    Scanner-->>Bridge: Trả về chỉ số tương đồng (Similarity Index)
    Bridge->>TSA: Gửi mã băm SHA-256 yêu cầu đóng dấu thời gian RFC 3161
    TSA-->>Bridge: Trả về Token chứng thực thời gian (.tsr)
    Bridge->>DB: Lưu trữ hồ sơ nộp, liên kết TSA token và chỉ số tương đồng
    GV->>Bridge: approveFinalThesis(registration_id, lecturer_id)
    Bridge->>DB: Cập nhật status = 'supervisor_approved'
```

### 4.3 Ràng buộc an toàn & Kiểm soát tệp tin
- `INV-SUB-01`: Sinh viên chỉ được nộp đề cương khi đăng ký đề tài đã ở trạng thái `approved`.
- `INV-SUB-02`: Sinh viên chỉ được nộp bản khóa luận cuối cùng khi đề cương đã được giảng viên duyệt và đã hoàn thành đầy đủ báo cáo tiến độ tuần theo yêu cầu.
- `INV-SUB-03`: Toàn bộ tệp nén ZIP phải được giải nén trong môi trường cách ly; hệ thống từ chối ngay lập tức bất kỳ tệp tin nào chứa đường dẫn tương đối nguy hiểm (`../`) hoặc chứa tệp thực thi độc hại (`.exe`, `.sh`, `.bat`).

---

## 5. QUY TRÌNH HỘI ĐỒNG BẢO VỆ & XẾP LỊCH (DEFENSE & COUNCILS)

### 5.1 Thẩm định điều kiện hành chính
Trước khi được đưa vào danh sách xếp lịch bảo vệ, sinh viên phải nộp bản cứng (Hard Copy) cho Giáo vụ khoa để kiểm tra tính hợp lệ về định dạng bìa, chữ ký của CBHD, bản giải trình chỉnh sửa và xác nhận không nợ học phí / tài liệu thư viện.

### 5.2 Xếp lịch tự động bằng thuật toán CSP (Constraint Satisfaction Problem)
Hệ thống sử dụng bộ giải CSP để phân bổ đồng thời hàng trăm sinh viên vào các hội đồng với các ràng buộc cứng:
- Mỗi hội đồng gồm tối thiểu 3 thành viên: **Chủ tịch (President)**, **Thư ký (Secretary)**, **Ủy viên / Phản biện (Reviewer/Member)**.
- **Ràng buộc loại trừ giảng viên hướng dẫn**: Giảng viên hướng dẫn không được làm Chủ tịch hoặc Phản biện của sinh viên do mình trực tiếp hướng dẫn.
- **Ràng buộc không xung đột phòng**: Không bao giờ có 2 hội đồng diễn ra tại cùng một phòng vào cùng một khung giờ (`INV-DEF-04`).
- **Ràng buộc không xung đột giảng viên**: Một giảng viên không thể tham gia 2 hội đồng khác nhau tại cùng một thời điểm.

### 5.3 Ban hành Dean Approval Token (Phê duyệt của Trưởng khoa)
Lịch hội đồng sau khi xếp xong ở trạng thái dự thảo (`draft`). Trưởng khoa thực hiện thẩm tra và ban hành **Dean Approval Token (Type D Opaque Approval Token)** để chính thức kích hoạt đợt bảo vệ.

> [!IMPORTANT]
> **Quy ước thuật ngữ chuẩn hóa:**  
> **Dean Approval Token** là một mã định danh phê chuẩn bảo mật loại D (Type D Opaque Approval Token) được sinh từ hàm băm ngẫu nhiên có độ dài chuẩn cryptographic, gắn với quyết định hành chính của Trưởng khoa.  
> Đây **KHÔNG PHẢI** là chữ ký số mật mã bất đối xứng (Cryptographic Asymmetric Digital Signature) và tuyệt đối không được gọi là "Dean Digital Signature".

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Giáo vụ / Admin
    actor Dean as Trưởng khoa
    participant CSP as Bộ giải thuật CSP
    participant Bridge as DefenseBridge
    participant DB as Database

    Admin->>Bridge: reviewAdministrativeEligibility(registration_id, hard_copy_verified, secretary_id)
    Bridge->>DB: Đánh dấu eligible_for_defense = 1
    Admin->>CSP: Yêu cầu tạo lịch tự động cho đợt bảo vệ
    CSP->>CSP: Giải bài toán thỏa mãn ràng buộc (Phòng, Giờ, Thành viên, Trừ CBHD)
    CSP-->>Admin: Danh sách dự thảo các phiên hội đồng (draft schedules)
    Admin->>Bridge: Lưu lịch dự thảo
    Dean->>Bridge: Thẩm định danh sách hội đồng và lịch bảo vệ
    Dean->>Bridge: Ban hành Dean Approval Token (approveSchedule)
    Bridge->>DB: Lưu Token, chuyển trạng thái lịch bảo vệ = 'approved' / 'active'
    Bridge-->>Admin: Thông báo lịch chính thức tới Sinh viên và Hội đồng
```

---

## 6. QUY TRÌNH ĐÁNH GIÁ, CHẤM ĐIỂM & HOÀN TẤT KẾT QUẢ (EVALUATION & GRADING)

### 6.1 Cơ cấu điểm và công thức tính toán
Bảng điểm bảo vệ khóa luận là điểm tổng hợp có trọng số bao gồm:
1. **Điểm của Cán bộ hướng dẫn (Supervisor Score)**: Trọng số 30% - 40%.
2. **Điểm của Cán bộ phản biện (Reviewer Score)**: Trọng số 20% - 30%.
3. **Điểm đánh giá tại Hội đồng (Council Presentation Score)**: Trọng số 40% - 50%.
4. **Mức trừ điểm nộp muộn (Penalty Level)**: Khấu trừ 0%, 25% hoặc 50% nếu vi phạm hạn nộp có lý do được duyệt.

Điểm tổng kết thang 10 được tính toán tự động:
$$\text{Final Score} = \left( \sum w_i \cdot S_i \right) \times (1 - \text{Penalty})$$

### 6.2 Chốt sổ điểm (Grade Finalization) & Cơ chế bất biến
Sau khi phiên hội đồng kết thúc và Thư ký/Trưởng khoa nhập đầy đủ điểm của các thành viên, Trưởng khoa thực hiện thao tác **Chốt sổ bảng điểm (Finalize Grade)**.

```mermaid
sequenceDiagram
    autonumber
    actor Lecturer as Thành viên Hội đồng
    actor Dean as Trưởng khoa / Thư ký
    participant Bridge as EvaluationBridge
    participant Finalize as FinalizeGrade Use Case
    participant Repo as SqlGradeRepository
    participant DB as Database

    loop Mỗi thành viên hội đồng
        Lecturer->>Bridge: recordGrade(registration_id, scores, remarks)
        Bridge->>DB: Lưu điểm từng tiêu chuẩn rubric
    end

    Dean->>Bridge: finalizeGrade(registration_id, dean_id, ['dean'])
    Bridge->>Finalize: execute(registration_id, actor_id, actor_roles)
    Finalize->>DB: Bắt đầu giao dịch (BEGIN TRANSACTION)
    Finalize->>Repo: findByRegistrationIdForUpdate(registration_id)
    Repo->>DB: SELECT * FROM grades WHERE registration_id = ? FOR UPDATE
    Finalize->>Finalize: Kiểm tra tính hợp lệ & Tính điểm tổng kết
    Finalize->>Finalize: grade->finalize() -> Chuyển trạng thái = 'finalized'
    Finalize->>Repo: save(grade)
    Finalize->>DB: Xác nhận giao dịch (COMMIT)
    Note over Finalize,DB: Bảng điểm chính thức khóa bất biến (INV-EVA-04)
    
    opt Yêu cầu sửa đổi sau chốt sổ
        Lecturer->>Bridge: requestGradeUnlock(registration_id, lecturer_id, reason)
        Dean->>Bridge: approveGradeUnlock(registration_id, dean_id, roles)
        Note over Dean,Bridge: Chỉ có Trưởng khoa mới có thẩm quyền phê duyệt mở khóa điểm
    end
```

### 6.3 Chỉnh sửa sau bảo vệ (Post-Defense Revision) & Hoàn thành
- Sinh viên có điểm $\ge 5.0$ phải tiếp thu ý kiến của Hội đồng, chỉnh sửa cuốn báo cáo khóa luận trong thời hạn quy định (thường là 7 - 14 ngày).
- Sau khi CBHD và Thư ký hội đồng xác nhận bản nộp sửa đổi hợp lệ, trạng thái hồ sơ của sinh viên được chuyển sang `completed` (Hoàn thành chương trình khóa luận).

---

## 7. QUY TRÌNH THỰC TẬP DOANH NGHIỆP TOÀN DIỆN (ENTERPRISE / B2B WORKFLOW)

### 7.1 Mục đích
Quản lý khép kín kênh đào tạo gắn kết với doanh nghiệp: từ khâu thẩm định tư cách pháp nhân đối tác, cấp Giấy giới thiệu có mã QR bảo mật, tiếp nhận sinh viên tại doanh nghiệp, giám sát nhật ký làm việc, đến việc đánh giá năng lực thực tập bằng **Chữ ký số RSA-2048**.

### 7.2 Quy trình thực hiện chi tiết
```mermaid
sequenceDiagram
    autonumber
    actor DN as Doanh nghiệp đối tác
    actor Admin as Quản trị viên
    actor SV as Sinh viên
    participant Core as Smart-Thesis B2B Engine
    participant Crypto as DigitalSignatureService (RSA-2048)
    participant DB as Database

    DN->>Core: Tự đăng ký tài khoản doanh nghiệp (register_enterprise.php)
    Core->>DB: Lưu hồ sơ trạng thái enterprises.status = 'unverified'
    Admin->>Core: Thẩm định pháp nhân (MST, Giấy phép, Người liên hệ)
    Admin->>Core: Kích hoạt đối tác (status = 'active')
    
    DN->>Core: Đăng tải đề tài thực tập doanh nghiệp (topics)
    SV->>Core: Nộp đơn ứng tuyển thực tập (topic_applications)
    DN->>Core: Xem xét hồ sơ & Chấp thuận sinh viên
    Core->>DB: Thiết lập hồ sơ thực tập (enterprise_internships)
    
    SV->>Core: Đăng ký cấp Giấy giới thiệu thực tập (internship-letter.php)
    Admin->>Core: Ban hành Giấy giới thiệu chính thức
    Core->>Core: Tạo chuỗi định danh bí mật & Sinh mã QR Token bảo mật
    SV->>DN: Mang Giấy giới thiệu đến doanh nghiệp nhận việc
    DN->>Core: Quét mã QR trên giấy giới thiệu (enterprise/scan_qr.php)
    Core->>DB: Xác thực token hợp lệ -> Đánh dấu sinh viên ONBOARDED
    
    loop Tiến độ thực tập hàng tuần
        SV->>Core: Nộp nhật ký công việc tuần tại doanh nghiệp
        DN->>Core: Cán bộ hướng dẫn tại DN xác nhận nhật ký
    end
    
    DN->>Core: Chấm điểm thực tập theo Rubric 13 tiêu chí
    DN->>Crypto: Ký số điện tử bằng khóa riêng RSA-2048 (Private Key)
    Crypto->>Core: Bản băm dữ liệu đính kèm chữ ký số và con dấu điện tử
    Core->>DB: Lưu phiếu điểm, khóa bất biến chống chỉnh sửa (INV-EVA-03)
    
    SV->>Core: Nộp báo cáo thực tập tốt nghiệp cuối cùng (ZIP Dossier)
    Core->>Core: Đối chiếu kết quả xác minh chữ ký số của doanh nghiệp
    Core->>DB: Chuyển trạng thái thực tập = 'completed'
```

### 7.3 Bản chất kỹ thuật của Chữ ký số doanh nghiệp & Dấu thời gian TSA
- **Chữ ký số RSA-2048**: Sử dụng cặp khóa công khai / khóa riêng chuẩn PKCS#1 v1.5 kèm hàm băm SHA-256 để đảm bảo tính toàn vẹn và chống chối bỏ của phiếu điểm thực tập doanh nghiệp. Mọi hành vi sửa đổi giá trị điểm sau khi ký sẽ làm chữ ký mất hiệu lực ngay lập tức khi hệ thống kiểm chứng.
- **Chứng thư thời gian RFC 3161 (TSA)**: Tệp nộp của sinh viên được gửi mã băm sang máy chủ cấp dấu thời gian độc lập để nhận token `.tsr`, chứng minh tài liệu tồn tại chính xác tại thời điểm nộp.
- **Tuyên bố ranh giới công nghệ**: Cơ chế ký số RSA-2048 và chứng thực thời gian RFC 3161 là các công nghệ mật mã học truyền thống (Public Key Infrastructure - PKI). **Đây hoàn toàn KHÔNG PHẢI là công nghệ Blockchain**. Hệ thống hiện tại chưa tích hợp bất kỳ mạng lưới sổ cái phân tán hay hợp đồng thông minh nào.
