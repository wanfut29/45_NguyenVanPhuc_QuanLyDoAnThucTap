# KIẾN TRÚC KỸ THUẬT HỆ THỐNG (TECHNICAL ARCHITECTURE)
## Smart-Thesis Core System Baseline — Commit `0fcf01b`

Tài liệu này định nghĩa toàn bộ mô hình kiến trúc, các mẫu thiết kế (design patterns), cấu trúc phân tầng, các phân hệ nghiệp vụ độc lập (Bounded Contexts) và các quy tắc bất biến kỹ thuật đã được đóng băng (frozen) tại baseline `0fcf01b`.

---

## 1. MÔ HÌNH KIẾN TRÚC TỔNG THỂ (HEXAGONAL / CLEAN ARCHITECTURE)

Hệ thống **Smart-Thesis** áp dụng triệt để kiến trúc hình lục giác (Hexagonal Architecture / Ports and Adapters) kết hợp cùng nguyên lý Clean Architecture của Robert C. Martin. Toàn bộ các phụ thuộc mã nguồn chỉ được phép hướng vào trong, bảo vệ lõi nghiệp vụ Domain khỏi sự phụ thuộc vào hạ tầng lưu trữ, giao thức mạng và giao diện người dùng.

```mermaid
graph TD
    subgraph Presentation Layer
        UI[PHP Web Pages: admin, dean, lecturer, student, enterprise]
        API[JSON API Endpoints: src/api/]
        AJAX[Asynchronous Handlers: src/ajax/]
    end

    subgraph Boundary Layer
        Bridge[Presentation Bridges / Facades: *Bridge.php]
    end

    subgraph Application Layer
        UC[Use Cases / Application Services: Command & Query Handlers]
    end

    subgraph Domain Layer
        Entities[Domain Entities: Aggregates & Models]
        VO[Value Objects & Domain Enums]
        Ports[Repository & Gateway Interfaces: Ports]
        DomainRules[Domain Invariants & Business Logic]
    end

    subgraph Infrastructure Layer
        MySQL[MySQL InnoDB Adapters: Sql*Repository.php]
        Storage[File Storage Adapters: Local / Cloud Storage]
        CryptoAdapter[Cryptographic & TSA Adapters]
        MailAdapter[SMTP / Queue Adapters]
        AIAdapter[AI Gateway Adapter: Mock / Provider Client]
    end

    UI --> Bridge
    API --> Bridge
    AJAX --> Bridge
    Bridge --> UC
    UC --> Entities
    UC --> VO
    UC --> Ports
    Ports -.-> MySQL
    Ports -.-> Storage
    Ports -.-> CryptoAdapter
    Ports -.-> MailAdapter
    Ports -.-> AIAdapter
```

---

## 2. QUY TẮC RÀNG BUỘC PHÂN TẦNG (LAYER RESPONSIBILITIES & INVARIANTS)

| Tầng kiến trúc | Trách nhiệm chính | Thành phần cho phép | Thành phần TUYỆT ĐỐI CẤM |
|---|---|---|---|
| **Presentation** | Nhận HTTP Request, trích xuất tham số, kiểm tra xác thực phiên, xác thực mã CSRF, gọi Bridge, hiển thị view hoặc trả về JSON. | Controllers, Views, HTML Templates, Session Helpers, CSRF Token Checkers. | Truy vấn CSDL trực tiếp (Raw SQL / PDO), thao tác trực tiếp logic Domain, lặp logic nghiệp vụ. |
| **Bridge (Boundary)** | Đóng vai trò Facade trung gian, cách ly Presentation khỏi Application; thực hiện kiểm tra quyền cấp module, ánh xạ DTO, xử lý ngoại lệ và trả về `Result<T>`. | Static Bridge Methods, DTO Builders, Result Objects. | Chứa câu lệnh SQL, thay đổi trạng thái entity trực tiếp, xuất HTML. |
| **Application** | Hiện thực hóa các Use Case của hệ thống; điều phối giao dịch nguyên tử, gọi Port/Repository và kích hoạt Domain Events. | Use Case Classes, Transaction Coordinators, DTOs. | Nhúng câu lệnh SQL thô, thao tác biến toàn cục `$_SESSION`, `$_GET`, `$_POST`, gọi trực tiếp thư viện bên ngoài không qua Port. |
| **Domain** | Trái tim của hệ thống; đóng gói thực thể (Entities), đối tượng giá trị (Value Objects), quy tắc bất biến nghiệp vụ và hợp đồng giao diện (Ports). | Aggregates, Entities, Value Objects, Domain Exceptions, Repository Interfaces. | **TUYỆT ĐỐI 0% PHỤ THUỘC**: Không PDO, không SQL, không HTTP, không Session, không Google Drive, không Gemini/AI, không Presentation. |
| **Infrastructure** | Triển khai cụ thể các Port Interface của Domain; tương tác với CSDL MySQL (PDO), hệ thống tệp tin, máy chủ đóng dấu thời gian TSA, máy chủ thư điện tử. | SqlRepositories, DatabaseConnection, FileSystemAdapters, NetworkClients. | Chứa logic quyết định nghiệp vụ (Business Rules), tự ý thay đổi luồng nghiệp vụ không qua Application. |

### Các chỉ số ranh giới đã được xác minh tự động (M7.2A & M7.2B):
- `Application → Presentation leakage = 0` (0 vi phạm)
- `Application → Concrete Infrastructure dependency = 0` (0 vi phạm)
- `Application Raw SQL mutations = 0` (0 vi phạm)
- `Presentation Owner-boundary bypass = 0` (0 vi phạm)
- `Domain external dependencies = 0` (Hoàn toàn cô lập)

---

## 3. CƠ CHẾ KHỞI TẠO VÀ RÁP NỐI PHỤ THUỘC (COMPOSITION ROOT & DI)

Hệ thống tuân thủ nguyên tắc **Dependency Inversion Principle (DIP)**:
- Tầng **Application** chỉ phụ thuộc vào các Interface được định nghĩa trong tầng **Domain** (ví dụ: `RegistrationRepositoryInterface`, `GradeRepositoryInterface`, `PlagiarismScannerInterface`).
- Việc ráp nối các triển khai cụ thể (Concrete Adapters) thuộc tầng **Infrastructure** được thực hiện tại **Composition Layer** nằm bên trong các lớp **Bridge** hoặc tệp tin **Bootstrap** của từng phân hệ.
- **Tính độc lập khi kiểm thử**: Nhờ mô hình Composition Root tại Bridge, các kịch bản kiểm thử tự động có thể tiêm (inject) các bộ chuyển đổi giả lập (Mock Adapters, In-Memory Repositories) mà không cần can thiệp hay sửa đổi bất kỳ dòng mã nguồn nào trong tầng Domain và Application.

---

## 4. CHI TIẾT 7 BOUNDED CONTEXTS VÀ SHARED KERNEL

Hệ thống được module hóa thành 7 Bounded Contexts độc lập và 1 hạt nhân chia sẻ (Shared Kernel):

### 4.1 Phân hệ Định danh & Truy cập (Identity & Access Context)
- **Thư mục:** `src/modules/Identity/`
- **Trách nhiệm:** Xác thực người dùng (Local DB + Google OAuth2), phân quyền RBAC đa vai trò, quản lý phiên làm việc, khôi phục mật khẩu một lần qua email, xác thực tư cách pháp nhân đối tác doanh nghiệp.
- **Use Cases chính:** `AuthenticateUser`, `RequestPasswordReset`, `ConsumePasswordResetToken`, `VerifyEnterprise`, `ChangePassword`.
- **Domain Entities & VOs:** `User`, `UserId`, `Role`, `PasswordHash`, `ResetToken`, `EnterpriseStatus`.
- **Ports & Interfaces:** `UserRepositoryInterface`, `PasswordResetRepositoryInterface`, `PasswordHasherInterface`, `RateLimiterInterface`.
- **Infrastructure Adapters:** `SqlUserRepository`, `SqlPasswordResetRepository`, `PasswordHasherAdapter`, `RateLimiter`.
- **Bridge:** `IdentityBridge` (và các điểm kiểm soát phiên `auth.php`).

### 4.2 Phân hệ Cấu hình Học vụ (Academic Configuration Context)
- **Thư mục:** `src/modules/Academic/`
- **Trách nhiệm:** Quản lý năm học, học kỳ, mở/đóng các đợt đăng ký khóa luận; thiết lập hạn mức hướng dẫn (quota) của giảng viên theo học hàm/học vị; xác định điều kiện làm khóa luận của sinh viên dựa trên tín chỉ và GPA.
- **Use Cases chính:** `CreateRegistrationRound`, `UpdateRoundMilestones`, `CheckStudentEligibility`, `ConfigureLecturerQuotas`.
- **Domain Entities & VOs:** `AcademicYear`, `Semester`, `RegistrationRound`, `RoundCriteria`, `LecturerQuota`, `EligibilityStatus`.
- **Ports & Interfaces:** `AcademicRoundRepositoryInterface`, `QuotaRepositoryInterface`, `StudentAcademicProfileGatewayInterface`.
- **Infrastructure Adapters:** `SqlAcademicRoundRepository`, `SqlQuotaRepository`, `SqlStudentProfileGateway`.
- **Bridge:** `AcademicBridge`.

### 4.3 Phân hệ Quản lý Đề tài (Topics & Lifecycle Context)
- **Thư mục:** `src/modules/Topics/`
- **Trách nhiệm:** Khởi tạo và đề xuất đề tài khóa luận (giảng viên) hoặc thực tập (doanh nghiệp); thẩm định và phê duyệt đề tài (Trưởng khoa); quản lý chỉ tiêu sinh viên tối đa (`max_slots`); rà soát trùng lặp đề tài.
- **Use Cases chính:** `ProposeTopic`, `ApproveTopic`, `RejectTopic`, `DuplicateTopic`, `TransferTopicSupervisor`.
- **Domain Entities & VOs:** `Topic`, `TopicId`, `TopicType` (thesis/internship), `TopicStatus` (draft/pending/approved/rejected/open/full/archived), `SlotCapacity`.
- **Ports & Interfaces:** `TopicRepositoryInterface`, `TopicAuditGatewayInterface`.
- **Infrastructure Adapters:** `SqlTopicRepository`, `SemanticTopicAnalyzer`.
- **Bridge:** `TopicBridge`.

### 4.4 Phân hệ Đăng ký & Phân bổ (Registration & Allocation Context)
- **Thư mục:** `src/modules/Registration/`
- **Trách nhiệm:** Quản lý đăng ký đề tài của sinh viên; phê duyệt đơn có cơ chế khóa hàng bi quan (`FOR UPDATE`); chạy thuật toán ghép cặp ổn định Gale-Shapley đa nguyện vọng; phát hành và xác thực Giấy giới thiệu thực tập bằng mã QR bảo mật.
- **Use Cases chính:** `RegisterTopic`, `ApproveRegistration` (Atomically Locked), `RejectRegistration`, `CancelRegistration`, `AllocateRegistrations`, `IssueIntroductionLetter`.
- **Domain Entities & VOs:** `Registration`, `RegistrationId`, `RegistrationStatus` (pending/approved/rejected/cancelled/completed), `IntroductionLetter`, `QrToken`.
- **Ports & Interfaces:** `RegistrationRepositoryInterface`, `TopicCapacityGatewayInterface`, `LecturerQuotaGatewayInterface`, `LetterRepositoryInterface`.
- **Infrastructure Adapters:** `SqlRegistrationRepository`, `SqlLetterRepository`, `GaleShapleyMatcher`.
- **Bridge:** `RegistrationBridge`.

### 4.5 Phân hệ Nộp tài liệu & Toàn vẹn (Submission & Integrity Context)
- **Thư mục:** `src/modules/Submission/`
- **Trách nhiệm:** Tiếp nhận và lưu trữ đề cương chi tiết (PDF), nhật ký báo cáo tiến độ tuần, tệp nén khóa luận cuối cùng (ZIP); giải nén và kiểm tra an toàn tệp tin (chống Path Traversal); rà soát độ tương đồng mã nguồn; đóng dấu thời gian RFC 3161 TSA niêm phong bản quyền.
- **Use Cases chính:** `SubmitOutline`, `ApproveOutline`, `SubmitWeeklyReport`, `SubmitFinalThesis`, `SubmitInternshipFinal`, `ScanCodeIntegrity`.
- **Domain Entities & VOs:** `SubmissionDossier`, `WeeklyReport`, `FileMetadata`, `PlagiarismScore`, `TsaToken`.
- **Ports & Interfaces:** `SubmissionRepositoryInterface`, `FileStorageInterface`, `PlagiarismScannerInterface`, `TsaClientInterface`.
- **Infrastructure Adapters:** `SqlSubmissionRepository`, `IsolatedFileSystemStorage`, `GoogleDriveStorageAdapter`, `Rfc3161TsaClient`.
- **Bridge:** `SubmissionBridge`.

### 4.6 Phân hệ Hội đồng & Bảo vệ (Defense & Councils Context)
- **Thư mục:** `src/modules/Defense/`
- **Trách nhiệm:** Thẩm định điều kiện hành chính (bản cứng, xác nhận của CBHD); lập lịch hội đồng tự động bằng thuật toán CSP tránh xung đột phòng và giờ; xử lý quyết định phê duyệt lịch của Trưởng khoa bằng **Dean Approval Token (Type D Opaque Approval Token)**.
- **Use Cases chính:** `ReviewAdministrativeEligibility`, `ScheduleDefenseCouncil` (CSP Solved), `ApproveDefenseSchedule`, `RescheduleCouncil`.
- **Domain Entities & VOs:** `DefenseSession`, `Council`, `CouncilMember`, `CouncilRole` (President/Secretary/Reviewer/Member), `TimeSlot`, `Room`, `DeanApprovalToken`.
- **Ports & Interfaces:** `DefenseRepositoryInterface`, `CouncilSchedulerInterface`, `RoomBookingGatewayInterface`.
- **Infrastructure Adapters:** `SqlDefenseRepository`, `CspCouncilScheduler`, `AdvisoryLockRoomGateway`.
- **Bridge:** `DefenseBridge`.

### 4.7 Phân hệ Đánh giá & Điểm số (Evaluation & Grading Context)
- **Thư mục:** `src/modules/Evaluation/`
- **Trách nhiệm:** Thu thập và tổng hợp điểm đánh giá từ Hội đồng và Doanh nghiệp; áp dụng mức trừ điểm nộp muộn; khóa chốt sổ điểm bất biến (`finalizeGrade`); quy trình xin mở khóa điểm và phúc khảo kết quả điểm số.
- **Use Cases chính:** `RecordGrade`, `FinalizeGrade`, `RequestGradeUnlock`, `ApproveGradeUnlock`, `SubmitGradeAppeal`, `ResolveGradeAppeal`.
- **Domain Entities & VOs:** `GradeRecord`, `ScoreCriterion`, `GradingStatus` (draft/recorded/finalized/appealed), `PenaltyLevel` (0%, 25%, 50%), `DigitalSignatureVerification`.
- **Ports & Interfaces:** `GradeRepositoryInterface`, `AppealRepositoryInterface`, `EvaluationTransactionInterface`, `DefenseCouncilGatewayInterface`.
- **Infrastructure Adapters:** `SqlGradeRepository`, `SqlAppealRepository`, `EvaluationTransactionManager`.
- **Bridge:** `EvaluationBridge`.

### 4.8 Hạt nhân chia sẻ (Shared Kernel & Infrastructure Services)
- **Thư mục:** `src/shared/`, `src/services/`
- **Trách nhiệm:** Cung cấp kết nối CSDL và quản lý Transaction đa phân hệ; Dịch vụ chữ ký số RSA-2048 (`DigitalSignatureService`); Dịch vụ mã hóa và che giấu thông tin định danh cá nhân AES-256 (`DataRedactionService`); Bộ giới hạn tần suất truy cập (`RateLimiter`); Dịch vụ kiểm toán bất biến (`AuditService`).

---

## 5. BẢNG QUY TẮC BẤT BIẾN HỆ THỐNG (SYSTEM INVARIANTS MATRIX)

Dưới đây là bảng thống kê toàn bộ **41 Bất biến nghiệp vụ và kỹ thuật cốt lõi** đã được định nghĩa, kiểm tra và bảo đảm bởi các bộ test hồi quy tự động:

| Mã Invariant | Phân hệ | Tên quy tắc bất biến | Cơ chế cưỡng chế kỹ thuật | Bộ kiểm thử xác minh |
|---|---|---|---|---|
| `INV-SEC-01` | Identity | Mật khẩu phải băm chuẩn công nghiệp (Argon2id/Bcrypt) | Domain Entity `PasswordHash` | `test_auth_hardening.php` |
| `INV-SEC-02` | Identity | Token khôi phục mật khẩu sử dụng đúng 1 lần, hủy nguyên tử | `SELECT ... FOR UPDATE` + Delete trong Tx | `test_qa0_concurrency_race.php` (Race 5) |
| `INV-SEC-03` | Identity | Doanh nghiệp chưa duyệt không được công bố đề tài / nhận SV | Pre-condition guard tại Use Case | `test_b2b_portal.php` |
| `INV-SEC-04` | Identity | Toàn bộ đột biến từ trình duyệt bắt buộc kiểm tra CSRF | Contextual CSRF Protection Filter | `test_p1_csrf_matrix.php` |
| `INV-SEC-05` | Identity | Ngăn chặn rò rỉ dữ liệu qua định danh số thực thể (IDOR) | Ownership Verification tại Bridge/Use Case | `test_p0_security.php` |
| `INV-ACA-01` | Academic | Đợt đăng ký phải có các mốc thời gian tuần tự logic | Domain Validation trong `RegistrationRound` | `test_academic_module.php` |
| `INV-ACA-02` | Academic | Sinh viên không đủ chuẩn bị chặn đăng ký khóa luận | Query Filter `thesis_eligible = 1` | `test_academic_module.php` |
| `INV-ACA-03` | Academic | Tải hướng dẫn giảng viên không vượt trần học hàm | Quota Check trong `LecturerQuota` | `test_academic_module.php` |
| `INV-ACA-04` | Academic | Điểm tích lũy và tín chỉ chỉ được sửa từ đồng bộ ERP | Read-only Student Academic Profile | `test_compliance_rules.php` |
| `INV-TOP-01` | Topics | Chỉ đề tài mở và đã duyệt mới được hiển thị cho SV | SQL Scope `status='open' AND approval='approved'` | `test_topics_module.php` |
| `INV-TOP-02` | Topics | Đề tài doanh nghiệp bắt buộc đối tác có tư cách active | Gateway Check `enterprises.status = 'active'` | `test_topics_module.php` |
| `INV-TOP-03` | Topics | Chỉ tiêu sinh viên tối đa (`max_slots`) phải $\ge 1$ | Domain Value Object `SlotCapacity` | `test_topics_module.php` |
| `INV-TOP-04` | Topics | Đề tài khóa luận không được phép trùng lặp nội dung cốt lõi | Pre-approval Similarity Audit Check | `test_advanced_features.php` |
| `INV-REG-01` | Registration | Sinh viên chỉ được nộp đơn trong thời hạn mở đợt | Round Status Guard `round.isOpen() === true` | `test_registration_module.php` |
| `INV-REG-02` | Registration | Sinh viên không được có 2 đề tài ở trạng thái approved | Domain Constraint `StudentApprovedUniqueness` | `test_registration_module.php` |
| `INV-REG-05` | Registration | Giảng viên không được duyệt số sinh viên vượt quota | In-transaction Quota Recalculation | `test_registration_module.php` |
| `INV-REG-06` | Registration | Số lượng SV duyệt không vượt `max_slots` trong môi trường race | Pessimistic Lock `SELECT ... FOR UPDATE` | `test_qa0_concurrency_race.php` (Race 1) |
| `INV-REG-07` | Registration | Duyệt 1 đề tài tự động hủy toàn bộ đơn chờ khác của SV | Atomic Batch Update `status='cancelled'` | `test_registration_module.php` |
| `INV-REG-08` | Registration | Giảng viên chỉ có quyền duyệt SV đăng ký vào đề tài của mình | Supervisor Ownership Check | `test_registration_module.php` |
| `INV-REG-09` | Registration | Sinh viên hủy đăng ký phải có xác nhận lý do hợp lệ | Application Flow `cancel_requests` | `test_registration_module.php` |
| `INV-SUB-01` | Submission | Nộp đề cương yêu cầu hồ sơ đăng ký đã được duyệt | Registration State Guard `status='approved'` | `test_submission_module.php` |
| `INV-SUB-02` | Submission | Nộp khóa luận cuối yêu cầu đề cương duyệt & đủ báo cáo tuần | Application Gatekeeper Check | `test_qa0_thesis_e2e.php` |
| `INV-SUB-03` | Submission | Tệp tin ZIP nộp không được chứa đường dẫn duyệt thư mục (`../`) | Zip Sanitizer & Canonical Path Verification | `test_p0_security.php` |
| `INV-SUB-04` | Submission | Các lần nộp báo cáo tuần cùng tuần bảo đảm tính duy nhất hàng | Unique Composite Key / In-Tx Row Lock | `test_qa0_concurrency_race.php` (Race 2) |
| `INV-SUB-05` | Submission | Tệp tin tải lên bị giới hạn dung lượng cứng (Tối đa 50 MiB) | PHP Runtime & Application Size Check | `test_p1_security.php` |
| `INV-SUB-06` | Submission | Mã nguồn nộp được gắn nhãn thời gian toàn vẹn RFC 3161 TSA | Time-Stamp Token (.tsr) Verification | `test_security_integrity.php` |
| `INV-DEF-01` | Defense | Hội đồng bảo vệ phải gồm tối thiểu 3 thành viên hợp lệ | Council Composition Validation | `test_defense_module.php` |
| `INV-DEF-02` | Defense | Cán bộ hướng dẫn không làm Chủ tịch hoặc Phản biện của SV mình | Relationship Exclusion Guard in Solver | `test_scheduler.php` |
| `INV-DEF-03` | Defense | Lịch hội đồng bắt buộc có Dean Approval Token mới kích hoạt | Token Presence & State Check | `test_defense_module.php` |
| `INV-DEF-04` | Defense | Hai hội đồng không trùng phòng và khung giờ bảo vệ | Advisory Lock & Overlap Interval Query | `test_qa0_concurrency_race.php` (Race 3) |
| `INV-DEF-05` | Defense | Sinh viên chỉ được bảo vệ khi hoàn thành kiểm tra hồ sơ bản cứng | Field `eligible_for_defense = 1` | `test_qa0_thesis_e2e.php` |
| `INV-EVA-01` | Evaluation | Toàn bộ điểm số thành phần phải nằm trong thang đo [0.0, 10.0] | Domain Value Object `ScoreCriterion` | `test_evaluation_module.php` |
| `INV-EVA-02` | Evaluation | Bảng điểm đã chốt sổ khóa bất biến chống chỉnh sửa | Mutex State `grading_status = 'finalized'` | `test_qa0_concurrency_race.php` (Race 4) |
| `INV-EVA-03` | Evaluation | Đánh giá của doanh nghiệp phải có chữ ký số RSA-2048 hợp lệ | Public Key Cryptographic Verification | `test_b2b_portal.php` |
| `INV-EVA-04` | Evaluation | Mở khóa điểm số đã chốt bắt buộc có phê duyệt của Trưởng khoa | Role Authorization `in_array('dean', roles)` | `test_evaluation_module.php` |
| `INV-EVA-05` | Evaluation | Đơn phúc khảo chỉ được nộp trong thời hạn quy định | Deadline Timestamp Comparison | `test_evaluation_module.php` |
| `INV-B2B-01` | Enterprise | Mã QR trên Giấy giới thiệu chỉ sử dụng tiếp nhận đúng 1 lần | Cryptographic Nonce Atomic Verification | `test_qa0_internship_e2e.php` |
| `INV-B2B-02` | Enterprise | Đánh giá doanh nghiệp bị khóa vĩnh viễn sau khi ký số | Signature Seal Immutability Flag | `test_qa0_internship_e2e.php` |
| `INV-ARCH-01`| Architecture | Tầng Application không phụ thuộc trực tiếp vào tầng Presentation | Namespace Dependency Static Analysis | `test_m72a_presentation_boundaries.php` |
| `INV-ARCH-02`| Architecture | Tầng Application không phụ thuộc cụ thể vào Concrete Infrastructure | Reflection Interface Type Checking | `test_m72b_service_boundaries.php` |
| `INV-ARCH-03`| Architecture | Tầng Domain hoàn toàn không chứa câu lệnh SQL hoặc kết nối DB | Code Scanner on Domain Namespaces | `test_m75_final_readiness.php` |

---

## 6. MÔ HÌNH THUẬT TOÁN XẾP LỊCH HỘI ĐỒNG CSP (CONSTRAINT SATISFACTION PROBLEM)

Hệ thống tích hợp thuật toán giải bài toán thỏa mãn ràng buộc (CSP Solver) chuyên biệt để tự động lập lịch bảo vệ khóa luận:
- **Biến (Variables)**: Tập hợp các phiên bảo vệ khóa luận cần xếp lịch $V = \{v_1, v_2, \dots, v_n\}$.
- **Miền giá trị (Domains)**: Tổ hợp không gian khả thi $D(v_i) = \{ (r, t, c) \}$ trong đó $r$ là phòng họp (Room), $t$ là khung giờ (Timeslot: Sáng 8h-11h30, Chiều 13h30-17h), và $c$ là hội đồng đủ thành phần giảng viên (Council Composition).
- **Ràng buộc cứng (Hard Constraints - Vi phạm = Lịch vô hiệu)**:
  1. $\forall i \ne j$: Nếu $r(v_i) = r(v_j)$ thì khung giờ $t(v_i) \cap t(v_j) = \emptyset$ (Không trùng phòng).
  2. $\forall i \ne j, \forall g \in c(v_i)$: Nếu $g \in c(v_j)$ thì $t(v_i) \cap t(v_j) = \emptyset$ (Một giảng viên không dự 2 hội đồng cùng giờ).
  3. Cán bộ hướng dẫn $g_{\text{guide}}(v_i) \notin \{\text{Chủ tịch}, \text{Phản biện}\}$ của phiên $v_i$.
  4. Địa điểm diễn ra phiên phải còn hoạt động và có sức chứa tối thiểu cho phiên bảo vệ.
- **Ràng buộc mềm (Soft Constraints - Tối ưu hóa điểm hàm mục tiêu)**:
  1. Gom nhóm các đề tài cùng hướng nghiên cứu (AI, Hệ thống, Mạng, Web) vào chung một hội đồng.
  2. Phân bổ đồng đều số lượng phiên bảo vệ giữa các giảng viên trong bộ môn.
  3. Hạn chế việc giảng viên phải di chuyển giữa các tòa nhà khác nhau trong cùng một buổi.

---

## 7. CƠ CẤU THƯ MỤC NGUỒN CHUẨN HÓA

```text
src/
├── admin/               # Presentation: Cổng chức năng Quản trị viên (40 endpoints)
├── ajax/                # Presentation: Các xử lý nền bất đồng bộ (4 endpoints)
├── api/                 # Presentation: Cổng API RESTful & M2M (42 endpoints)
├── config/              # Hạ tầng cấu hình (env.php, db.php)
├── dean/                # Presentation: Cổng chức năng Trưởng khoa (10 endpoints)
├── enterprise/          # Presentation: Cổng chức năng Đối tác Doanh nghiệp (14 endpoints)
├── includes/            # Cầu nối kế thừa & Dịch vụ AI hạ tầng
├── lecturer/            # Presentation: Cổng chức năng Giảng viên (17 endpoints)
├── modules/             # CỐT LÕI KIẾN TRÚC LỤC GIÁC (HEXAGONAL CORE)
│   ├── Academic/        # Bounded Context: Cấu hình đào tạo, đợt, quota
│   │   ├── Application/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Presentation/ (AcademicBridge.php)
│   ├── Defense/         # Bounded Context: Hội đồng, lập lịch CSP, phê duyệt Trưởng khoa
│   │   ├── Application/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Presentation/ (DefenseBridge.php)
│   ├── Evaluation/      # Bounded Context: Chấm điểm, khóa điểm, phúc khảo
│   │   ├── Application/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Presentation/ (EvaluationBridge.php)
│   ├── Identity/        # Bounded Context: Định danh, phân quyền, khôi phục mật khẩu
│   │   ├── Application/
│   │   ├── Domain/
│   │   └── Infrastructure/
│   ├── Registration/    # Bounded Context: Đăng ký đề tài, khóa bi quan, giấy giới thiệu
│   │   ├── Application/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Presentation/ (RegistrationBridge.php)
│   ├── Submission/      # Bounded Context: Nộp đề cương, nhật ký tuần, khóa luận ZIP, TSA
│   │   ├── Application/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Presentation/ (SubmissionBridge.php)
│   └── Topics/          # Bounded Context: Quản lý đề tài, thẩm định, nhân bản
│       ├── Application/
│       ├── Domain/
│       ├── Infrastructure/
│       └── Presentation/ (TopicBridge.php)
├── scripts/             # Tiện ích vận hành CLI (backup_db.php, restore_db.php)
├── services/            # Dịch vụ hạ tầng chia sẻ (Crypto, Redaction, Audit)
├── shared/              # Thư viện dùng chung (Database, Security, Result DTO)
├── student/             # Presentation: Cổng chức năng Sinh viên (22 endpoints)
└── tests/               # Bộ kiểm thử tự động toàn diện (26 test suites + E2E + Concurrency)
```
