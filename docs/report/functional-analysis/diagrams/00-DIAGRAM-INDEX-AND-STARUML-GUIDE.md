# Danh Mục Sơ Đồ UML/BFD Và Hướng Dẫn Dựng Lại Bằng StarUML

Tài liệu này là chỉ mục tổng thể và đặc tả kỹ thuật đầy đủ để dựng lại toàn bộ **29 sơ đồ** kiến trúc chức năng, ca sử dụng, luồng hoạt động, trình tự tương tác và máy trạng thái của hệ thống **Smart-Thesis** trong công cụ **StarUML** (chuẩn UML 2.5).

Toàn bộ danh mục đối tượng, tác nhân, quan hệ, thông điệp và điều kiện canh gác dưới đây được trích xuất và đối chiếu trực tiếp với **29 tệp mã nguồn PlantUML (`.puml`)** trong thư mục `docs/report/functional-analysis/diagrams/`, đảm bảo đồng nhất với **7 vai trò đăng nhập** (`it_admin`, `admin`, `secretary`, `dean`, `lecturer`, `student`, `enterprise`), **2 tác nhân ngoài** (`Public Verifier`, `External Systems`), **20 nhóm chức năng (`G01`–`G20`)**, lược đồ cơ sở dữ liệu `SCHEMA-CANON-V3` (`database/schema_canon_v3.sql`), và **3 nguyên tắc bất biến nghiệp vụ**:

1. **Academic Core (`<<SCHOOL_AUTHORITATIVE>>`):** Mọi quyết định học vụ (duyệt đề tài, đăng ký/phân bổ chính thức, phê duyệt đề cương, lập lịch bảo vệ có Dean Token, chốt điểm, phúc khảo, hậu bảo vệ, hồ sơ E-Profile chỉ đọc) thuộc thẩm quyền nhà trường.
2. **Academic Intelligence & DDSS (`<<AI_SUGGESTED>>`):** Các mô-đun gợi ý đề tài, phân tích sức khỏe tiến độ, săn nhân tài và hỗ trợ quyết định cấp khoa chỉ mang tính tham khảo (`NON-AUTHORITATIVE`), hoạt động trên cổng đọc cô lập hoặc ảnh chụp dữ liệu, áp dụng chính sách khử định danh PII và tuyệt đối không tự động ghi đè bảng Core.
3. **Trust & Blockchain (`<<VERIFICATION_ONLY>>`):** Mọi thao tác chuẩn hóa RFC 8785, ký số Ed25519, xin dấu thời gian RFC 3161 TSA, gom lô cây Merkle và neo gốc 32 byte lên Ethereum Sepolia (`AcademicAnchor.sol`) thực hiện hậu kiểm (`POST-FACT`), cô lập lỗi độc lập và **Zero-PII On-Chain**. Đồng thời tách biệt rạch ròi **Hồ sơ cá nhân tự khai báo (`student/profile.php`, `SELF_DECLARED`)** với **Hồ sơ học thuật điện tử (`student/e-profile.php`, `SCHOOL_AUTHORITATIVE`)**.

---

## 1. Chỉ Mục Tổng Hợp 29 Sơ Đồ

| STT | Mã sơ đồ | Tệp PlantUML | Loại sơ đồ chuẩn | Loại Diagram trong StarUML | Phạm vi nghiệp vụ | Nhãn bất biến trọng tâm |
|---|---|---|---|---|---|---|
| 1 | `BFD-00` | `BFD-00-system-decomposition.puml` | Phân rã chức năng (BFD) | Component / Package Hierarchy Diagram | Toàn hệ thống (`G01`–`G20`, 7 cụm) | Tách cụm Core / AI / Trust |
| 2 | `UC-00` | `UC-00-system-overview.puml` | Use Case tổng quát cấp 1 | Use Case Diagram | Toàn hệ thống (`G01`–`G20`, 9 tác nhân) | 3 bất biến + 2 tác nhân ngoài |
| 3 | `UC-01` | `UC-01-auth-academic-topics.puml` | Use Case chi tiết | Use Case Diagram | `G01`, `G02`, `G03` | `SCHOOL_AUTHORITATIVE`, `INV-CORE-01` |
| 4 | `UC-02` | `UC-02-registration-allocation-internship.puml` | Use Case chi tiết | Use Case Diagram | `G04`, `G05` | `SCHOOL_AUTHORITATIVE`, `AI_SUGGESTED` (`FN-G05-08`) |
| 5 | `UC-03` | `UC-03-outline-progress-submission-support.puml` | Use Case chi tiết | Use Case Diagram | `G06`, `G07`, `G08`, `G09` | `SCHOOL_AUTHORITATIVE`, `AI_SUGGESTED` (`FN-G06-02`, `G07-04`, `G08-04`) |
| 6 | `UC-04` | `UC-04-defense-evaluation-postdefense.puml` | Use Case chi tiết | Use Case Diagram | `G10`, `G11`, `G12` | `SCHOOL_AUTHORITATIVE`, `VERIFICATION_ONLY` trigger |
| 7 | `UC-05` | `UC-05-eprofile-ai-ddss-trust.puml` | Use Case chi tiết | Use Case Diagram | `G13`, `G14`, `G15`, `G16` | Toàn bộ 3 bất biến + Zero-PII |
| 8 | `UC-06` | `UC-06-notifications-reporting-ops-extra.puml` | Use Case chi tiết | Use Case Diagram | `G17`, `G18`, `G19`, `G20` | Vận hành, truyền thông & công cụ nền |
| 9 | `ACT-01` | `ACT-01-thesis-lifecycle-e2e.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-01`: Đồ án/Khóa luận toàn trình | Chuỗi chuyển pha Core -> E-Profile -> Trust |
| 10 | `ACT-02` | `ACT-02-enterprise-internship-b2b.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-02`: Thực tập B2B | Xác minh pháp nhân, QR onboarding, HMAC |
| 11 | `ACT-03` | `ACT-03-gale-shapley-allocation.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `FN-G04-04`: Gale-Shapley nhiều-một | Nháp `NON-AUTHORITATIVE` vs Commit `FOR UPDATE` |
| 12 | `ACT-04` | `ACT-04-progress-and-submission.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-05`: Đề cương, Tiến độ, Sản phẩm | Khóa pha bảo vệ & `AI_ADVISORY` không ghi Core |
| 13 | `ACT-05` | `ACT-05-defense-csp-scheduling.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-06`: Lập lịch CSP & Phê duyệt | Advisory lock, loại trừ GVHD, Dean Approval Token |
| 14 | `ACT-06` | `ACT-06-grading-lock-and-appeal.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-07`: Chấm điểm, Khóa, Phúc khảo | Ngưỡng lệch 2.0, `LOCKED`, guard `POLICY_PENDING` |
| 15 | `ACT-07` | `ACT-07-ai-rag-and-redaction.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `G14`: Truy hồi lai & Khử định danh | Ủy quyền trước, khử PII, ngân sách 5000ms, fallback |
| 16 | `ACT-08` | `ACT-08-trust-merkle-and-verify.puml` | Hoạt động (Activity) | Activity Diagram (Swimlanes) | `BP-08`: Chứng nhận, TSA, Merkle, Sepolia | Post-fact, cô lập lỗi TSA/RPC, Zero-PII |
| 17 | `SEQ-01` | `SEQ-01-auth-rbac-session.puml` | Tuần tự (Sequence) | Sequence Diagram | `G01`: Xác thực, Phiên 300s & RBAC | CSRF, Session Fixation, lưu ý bypass `admin`/`it_admin` |
| 18 | `SEQ-02` | `SEQ-02-topic-search-and-redaction.puml` | Tuần tự (Sequence) | Sequence Diagram | `G03` / `G14`: Gợi ý đề tài & Gemini | Rate limit 10/60s, phạm vi quyền, hạ cấp BM25 |
| 19 | `SEQ-03` | `SEQ-03-gale-shapley-allocation.puml` | Tuần tự (Sequence) | Sequence Diagram | `G04`: Điều phối Gale-Shapley | Preview vs Transaction `INV-REG-07` |
| 20 | `SEQ-04` | `SEQ-04-b2b-letter-qr-onboarding.puml` | Tuần tự (Sequence) | Sequence Diagram | `G05`: Giấy giới thiệu & QR Check-in | Domain separation `verify-letter.php` vs `verify_qr.php` |
| 21 | `SEQ-05` | `SEQ-05-csp-schedule-dean-approval.puml` | Tuần tự (Sequence) | Sequence Diagram | `G10`: CSP Auto-Schedule & Dean Token | Advisory Lock, Type D Token (`INV-DEF-05`) |
| 22 | `SEQ-06` | `SEQ-06-unified-grading-and-lock.puml` | Tuần tự (Sequence) | Sequence Diagram | `G11`: `UnifiedGradingWorkflow` & Khóa điểm | `Contract::fingerprint`, Idempotency, `FOR UPDATE` |
| 23 | `SEQ-07` | `SEQ-07-trust-issue-tsa-merkle-sepolia.puml` | Tuần tự (Sequence) | Sequence Diagram | `G16`: Issue, TSA, Merkle & Sepolia CLI | `PHP_SAPI === 'cli'`, cô lập lỗi TSA/Chain |
| 24 | `SEQ-08` | `SEQ-08-public-verify-portable-proof.puml` | Tuần tự (Sequence) | Sequence Diagram | `G16`: Kiểm chứng công khai & Portable Proof | Zero-PII JSON bundle, WebCrypto `SHA-256` |
| 25 | `STM-01` | `STM-01-topic-lifecycle.puml` | Máy trạng thái (State Machine) | Statechart Diagram | `topics` & `topic_change_requests` | Clone Branching bảo toàn đề tài gốc |
| 26 | `STM-02` | `STM-02-registration-and-allocation.puml` | Máy trạng thái (State Machine) | Statechart Diagram | `registrations` & `cancel_requests` | Triệt tiêu nguyện vọng (`INV-REG-07`) |
| 27 | `STM-03` | `STM-03-submission-and-review.puml` | Máy trạng thái (State Machine) | Statechart Diagram | `submissions` & `weekly_reports` | Kiểm định `checkDefensePhaseLock`, vòng lặp sửa |
| 28 | `STM-04` | `STM-04-grade-lock-and-appeal.puml` | Máy trạng thái (State Machine) | Statechart Diagram | `UnifiedGradingWorkflow`, `grade_appeals`, `post_defense` | `LOCKED` (`INV-EVA-04`), `POLICY_PENDING` |
| 29 | `STM-05` | `STM-05-credential-and-letter.puml` | Máy trạng thái (State Machine) | Statechart Diagram | `academic_credentials` & `introduction_letters` | Vòng đời 5 bước (`CredentialLifecyclePolicy`) + Anchor |

---

## 2. Quy Ước Dựng Hình Chuẩn Trong StarUML

1. **Cấu trúc Model Explorer:** Tạo 5 gói cấp 1 trong `Model`: `01_BFD`, `02_UseCases`, `03_Activities`, `04_Sequences`, `05_StateMachines`. Lưu thư viện tác nhân dùng chung trong một gói riêng `00_Actors_And_Boundaries` để tái sử dụng định danh duy nhất trên toàn bộ các sơ đồ Use Case và Sequence.
2. **Quy ước màu sắc và Stereotype (Style Editor):**
   - `<<SCHOOL_AUTHORITATIVE>>`: Nền `#EFF6FF`, viền `#1D4ED8`.
   - `<<AI_SUGGESTED>>`: Nền `#FEF3C7`, viền `#B45309`.
   - `<<VERIFICATION_ONLY>>`: Nền `#ECFDF5`, viền `#047857`.
   - Phần tử vận hành chung / truyền thông / ngoài hệ thống: Nền `#F8FAFC`, viền `#334155`.
3. **Dựng BFD trong StarUML:** StarUML không có mẫu BFD riêng; sử dụng **Component Diagram** hoặc **Package Diagram** với các khối `UMLPackage` / `UMLSubsystem` lồng hoặc nối bằng quan hệ `Dependency` / `Containment` theo bố cục cây từ trái sang phải (`Layout -> Tree / Hierarchical`).
4. **Dựng Swimlane trong Activity Diagram:** Chọn phần tử `Swimlane (Vertical)` cho mỗi tác nhân hoặc phân hệ kiến trúc; kéo `Action`, `Decision`, `Merge`, `Fork`, `Join`, `Initial`, `ActivityFinal` vào đúng làn tương ứng.
5. **Dựng Statechart cho 2 thực thể trong cùng tệp:** Sử dụng 2 vùng `Region` hoặc 2 `Submachine/Composite State` độc lập trong cùng một khung `StateMachine` (như `STM-01` đến `STM-05`) để giữ sơ đồ gọn gàng, không giao cắt nét.

---

## 3. Đặc Tả Chi Tiết Từng Sơ Đồ Để Dựng Lại Trên StarUML

---

### 3.1. Sơ đồ `BFD-00` (`BFD-00-system-decomposition.puml`)

#### a. Mục lục đối tượng / nút phân rã
| Mã phần tử | Tên hiển thị trong sơ đồ | Loại phần tử StarUML | Nhóm chức năng / Bất biến |
|---|---|---|---|
| `ROOT` | Hệ thống Smart-Thesis (Đồ án, Khóa luận & Thực tập Tốt nghiệp) | `UMLSubsystem` (Root) | Toàn bộ `G01`–`G20` |
| `C1` | Cụm 1: Nền tảng & Học vụ | `UMLPackage` (`<<SCHOOL_AUTHORITATIVE>>`) | Bao gồm `G01`, `G02` |
| `C2` | Cụm 2: Đề tài & Phân bổ | `UMLPackage` (`<<SCHOOL_AUTHORITATIVE>>`) | Bao gồm `G03`, `G04` |
| `C3` | Cụm 3: Thực tập Doanh nghiệp B2B | `UMLPackage` (`<<SCHOOL_AUTHORITATIVE>>`) | Bao gồm `G05` |
| `C4` | Cụm 4: Thực thi & Sản phẩm | `UMLPackage` (`<<SCHOOL_AUTHORITATIVE>>`) | Bao gồm `G06`, `G07`, `G08`, `G09` |
| `C5` | Cụm 5: Bảo vệ & Đánh giá | `UMLPackage` (`<<SCHOOL_AUTHORITATIVE>>`) | Bao gồm `G10`, `G11`, `G12` |
| `C6` | Cụm 6: Hồ sơ, Trí tuệ & Tin cậy | `UMLPackage` | Bao gồm `G13` (Core), `G14`–`G15` (AI), `G16` (Trust) |
| `C7` | Cụm 7: Truyền thông, Vận hành & Bổ sung | `UMLPackage` | Bao gồm `G17`, `G18`, `G19`, `G20` |
| `G01`..`G20` | 20 khối nhóm chức năng `G01` đến `G20` chứa các mã `FN-Gxx-yy` | `UMLComponent` / `UMLPackage` | Tương ứng 20 nhóm từ `G01` đến `G20` |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả phân rã |
|---|---|---|---|---|
| 1 | `ROOT` | `C1`..`C7` | `Containment` / `Association` (cây phân cấp) | Phân rã hệ thống cấp 0 xuống 7 cụm nghiệp vụ cấp 1 |
| 2 | `C1` | `G01`, `G02` | `Containment` / `Association` | Phân rã Cụm 1 xuống `FN-G01-01..06` và `FN-G02-01..06` |
| 3 | `C2` | `G03`, `G04` | `Containment` / `Association` | Phân rã Cụm 2 xuống `FN-G03-01..06` và `FN-G04-01..05` |
| 4 | `C3` | `G05` | `Containment` / `Association` | Phân rã Cụm 3 xuống `FN-G05-01..08` |
| 5 | `C4` | `G06`..`G09` | `Containment` / `Association` | Phân rã Cụm 4 xuống 4 nhóm thực thi (`FN-G06-01`..`FN-G09-03`) |
| 6 | `C5` | `G10`..`G12` | `Containment` / `Association` | Phân rã Cụm 5 xuống 3 nhóm đánh giá (`FN-G10-01`..`FN-G12-03`) |
| 7 | `C6` | `G13`..`G16` | `Containment` / `Association` | Phân rã Cụm 6 thành 3 lớp bất biến tách biệt (`G13`, `G14`–`G15`, `G16`) |
| 8 | `C7` | `G17`..`G20` | `Containment` / `Association` | Phân rã Cụm 7 xuống 4 nhóm truyền thông, thống kê, vận hành và mở rộng |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (BFD là sơ đồ phân rã chức năng tĩnh).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Phạm vi | Điều kiện / Ràng buộc | Ghi chú ranh giới bất biến |
|---|---|---|
| `C1`–`C5`, `G13` | `[Thẩm quyền nhà trường]` | Mang stereotype `<<SCHOOL_AUTHORITATIVE>>`; riêng `G13` là chế độ chỉ đọc sự kiện đã chốt (`READ-ONLY`). |
| `G14`, `G15`, `FN-G05-08` | `[Chỉ tham khảo]` | Mang stereotype `<<AI_SUGGESTED>>` / `NON-AUTHORITATIVE`; không ghi ngược vào bảng Core. |
| `G16` | `[Hậu kiểm & Zero-PII]` | Mang stereotype `<<VERIFICATION_ONLY>>`; chỉ nhận sự kiện đã hoàn tất và không đưa PII lên Blockchain. |

---

### 3.2. Sơ đồ `UC-00` (`UC-00-system-overview.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student` | Sinh viên (`student`) | `UMLActor` | Tác nhân đăng nhập chính |
| `Lecturer` | Giảng viên (`lecturer`) | `UMLActor` | Hướng dẫn, phản biện, hội đồng |
| `Dean` | Trưởng khoa (`dean`) | `UMLActor` | Phê duyệt cấp khoa và DDSS |
| `Secretary` | Thư ký khoa (`secretary`) | `UMLActor` | Giáo vụ khoa (7 quyền định danh) |
| `Admin` | Quản trị viên (`admin`) | `UMLActor` | Điều hành toàn hệ thống |
| `ITAdmin` | Quản trị kỹ thuật (`it_admin`) | `UMLActor` | Cấu hình, health, logs, CLI |
| `Enterprise` | Doanh nghiệp (`enterprise`) | `UMLActor` | Đối tác B2B thực tập |
| `PublicVerifier` | Người tra cứu công khai (`Public Verifier`) | `UMLActor` | Tác nhân ngoài ẩn danh |
| `ExternalSystems` | Hệ thống & Dịch vụ ngoài | `UMLActor` | ERP / Gemini / Qdrant / TSA / Sepolia / SMTP |
| `SystemBoundary` | Hệ thống Smart-Thesis | `UMLSystemBoundary` | Chứa 4 gói con: Core, AI & DDSS, Trust, Ops |
| `UC_G01`..`UC_G20` (`UC_SYS_01`..`12`) | 12 Use Case tổng hợp mức phân hệ cấp 1 | `UMLUseCase` | Bao trùm `G01`–`G20` |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Student` | `UC_G01`, `UC_G03`, `UC_G04`, `UC_G05`, `UC_G06_09`, `UC_G10_12`, `UC_G13`, `UC_G14`, `UC_G16`, `UC_G17_20` | `Association` | Tham gia trực tiếp các phân hệ SV |
| 2 | `Lecturer` | `UC_G01`, `UC_G03`, `UC_G04`, `UC_G06_09`, `UC_G10_12`, `UC_G13`, `UC_G14`, `UC_G17_20` | `Association` | Hướng dẫn, duyệt ĐK, chấm điểm, xem cảnh báo |
| 3 | `Dean` | `UC_G01`..`UC_G04`, `UC_G06_09`, `UC_G10_12`, `UC_G13`, `UC_G15`, `UC_G17_20` | `Association` | Phê duyệt học vụ và dùng DDSS (`UC_G15`) |
| 4 | `Secretary` | `UC_G01`, `UC_G02`, `UC_G10_12`, `UC_G13`, `UC_G17_20` | `Association` | Hành chính, hội đồng, biên bản, báo cáo |
| 5 | `Admin` | `UC_G01`..`UC_G05`, `UC_G06_09`, `UC_G10_12`, `UC_G13`, `UC_G16`, `UC_G17_20` | `Association` | Quản trị học vụ, phân bổ, doanh nghiệp, chứng nhận |
| 6 | `ITAdmin` | `UC_G01`, `UC_G14`, `UC_G16`, `UC_G17_20` | `Association` | Tài khoản, lập chỉ mục vector, CLI Trust, vận hành |
| 7 | `Enterprise` | `UC_G01`, `UC_G05`, `UC_G06_09`, `UC_G10_12`, `UC_G17_20` | `Association` | Tuyển thực tập, check-in QR, logbook, chấm điểm B2B |
| 8 | `PublicVerifier` | `UC_G05`, `UC_G13`, `UC_G16` | `Association` | Tra cứu giấy giới thiệu, E-Profile công khai, chứng nhận |
| 9 | `UC_G01`, `UC_G02`, `UC_G14`, `UC_G16`, `UC_G17_20` | `ExternalSystems` | `Association` | Tích hợp SSO/ERP/Gemini/Qdrant/TSA/Sepolia/SMTP |
| 10 | `UC_G13` | `UC_G10_12` | `Include` | `<<include>> Chỉ đọc sự kiện đã chốt` |
| 11 | `UC_G16` | `UC_G13` | `Extend` | `<<extend>> Phát hành hậu kiểm` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (Use Case tổng quát; chi tiết tương tác nằm ở `SEQ-01`..`SEQ-08`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Use Case / Quan hệ | Điều kiện canh gác `[...]` | Ranh giới bất biến |
|---|---|---|
| `UC_G13 ..> UC_G10_12` | `[Sự kiện học vụ đạt trạng thái chốt FINALIZED]` | `SCHOOL_AUTHORITATIVE`: E-Profile chỉ đọc từ các bản ghi đã xác nhận, không sửa trực tiếp. |
| `UC_G16 ..> UC_G13` | `[Hồ sơ hoàn tất điều kiện cấp chứng nhận]` | `VERIFICATION_ONLY`: Trust chạy hậu kiểm và không lưu PII lên chuỗi khối. |
| `UC_G14`, `UC_G15` | `[Chỉ truy vấn cổng đọc được ủy quyền]` | `AI_SUGGESTED`: Không có quyền ghi vào bảng Core. |

---

### 3.3. Sơ đồ `UC-01` (`UC-01-auth-academic-topics.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `AuthUser` | Người dùng xác thực | `UMLActor` (Abstract) | Tác nhân tổng quát cho 7 vai trò |
| `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `ITAdmin`, `Enterprise` | 7 vai trò đăng nhập cụ thể | `UMLActor` | Kế thừa từ `AuthUser` |
| `External` | Hệ thống ngoài (ERP/Google SSO/reCAPTCHA/SMTP/AI) | `UMLActor` | Tác nhân ngoài |
| `UC_G01_01`..`UC_G01_06` | 6 Use Case Nhóm `G01` | `UMLUseCase` | Xác thực, DN, SSO, khôi phục MK, RBAC, hồ sơ |
| `UC_G02_01`..`UC_G02_06` | 6 Use Case Nhóm `G02` | `UMLUseCase` | Đợt ĐK, điều kiện SV, quota GV, ngoại lệ, biểu mẫu, ERP |
| `UC_G03_01`..`UC_G03_06` | 6 Use Case Nhóm `G03` | `UMLUseCase` | Tạo/mở đề tài, SV đề xuất, tìm đề tài, duyệt, kiểm tra trùng, đổi/chuyển |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `ITAdmin`, `Enterprise` | `AuthUser` | `Generalization` | Kế thừa đăng nhập, quên mật khẩu và hồ sơ cá nhân |
| 2 | `AuthUser` | `UC_G01_01`, `UC_G01_04`, `UC_G01_06` | `Association` | Tương tác xác thực chung |
| 3 | `Enterprise` | `UC_G01_02` | `Association` | Đăng nhập & tự đăng ký đối tác B2B |
| 4 | `Admin`, `ITAdmin` | `UC_G01_05` | `Association` | Quản trị tài khoản và phân quyền RBAC |
| 5 | `UC_G01_03` | `UC_G01_01` | `Extend` | `<<extend>>` (Đăng nhập mở rộng bằng Google SSO & reCAPTCHA) |
| 6 | `UC_G01_03`, `UC_G01_04`, `UC_G02_06` | `External` | `Association` | Kết nối Google OAuth, SMTP, ERP M2M |
| 7 | `Admin` | `UC_G02_01`, `UC_G02_02`, `UC_G02_03`, `UC_G02_05`, `UC_G02_06` | `Association` | Quản lý học vụ và đồng bộ ERP |
| 8 | `Secretary` | `UC_G02_02`, `UC_G02_05` | `Association` | Theo dõi điều kiện SV & tài liệu học vụ |
| 9 | `Dean` | `UC_G02_03`, `UC_G02_04`, `UC_G03_04`, `UC_G03_05` | `Association` | Hạn ngạch, ngoại lệ và duyệt đề tài |
| 10 | `Lecturer` | `UC_G03_01`, `UC_G03_06` | `Association` | Tạo đề tài và xử lý đổi/chuyển đề tài |
| 11 | `Student` | `UC_G02_04`, `UC_G03_02`, `UC_G03_03`, `UC_G03_06` | `Association` | Xin ngoại lệ, đề xuất/tra cứu/đổi đề tài |
| 12 | `Admin` | `UC_G03_01`, `UC_G03_04`, `UC_G03_05` | `Association` | Quản trị và rà soát trùng lặp đề tài |
| 13 | `UC_G03_04` | `UC_G03_05` | `Include` | `<<include>>` Kiểm tra trùng lặp trước khi duyệt |
| 14 | `UC_G03_02` | `UC_G02_02` | `Include` | `<<include>>` Kiểm tra điều kiện SV |
| 15 | `UC_G03_01` | `UC_G02_03` | `Include` | `<<include>>` Kiểm tra định mức quota GV |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-01` cho luồng xác thực chi tiết).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm kiểm soát | Điều kiện canh gác `[...]` | Chú thích bất biến & sai lệch thực tế |
|---|---|---|
| `UC_G01_06` | `[Tách biệt SELF_DECLARED với E-Profile]` | **Bất biến `INV-CORE-01`:** `student/profile.php` là hồ sơ cá nhân tự khai báo; đã tách biệt khỏi `ProfileBridge::getElectronicAcademicProfile()` (được xác minh P0), tách ròi hoàn toàn với trang E-Profile chính thức. |
| `UC_G01_05` | `[Role::PERMISSIONS_MAP]` | `AuthorizeAction::hasRole()` cho phép `admin` và `it_admin` bypass kiểm tra vai trò. |

---

### 3.4. Sơ đồ `UC-02` (`UC-02-registration-allocation-internship.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `Enterprise` | 6 vai trò nội bộ tham gia đăng ký & thực tập | `UMLActor` | Không có `it_admin` ở luồng nghiệp vụ thuần |
| `PublicVerifier` | Người tra cứu công khai | `UMLActor` | Tra cứu `verify-letter.php` |
| `Cron` | Hệ thống nền (`Cron check_deadline`) | `UMLActor` | Tự động chạy khi đóng đợt |
| `UC_G04_01`..`UC_G04_05` + `UC_CHECK_ELIG` | 5 Use Case Nhóm `G04` + UC kiểm tra điều kiện | `UMLUseCase` | Đăng ký, duyệt, giám sát, Gale-Shapley, hủy |
| `UC_G05_01`..`UC_G05_08` | 8 Use Case Nhóm `G05` | `UMLUseCase` | Thẩm định DN, tin B2B, ứng tuyển, giấy GT, QR, chuyển/đình chỉ, đánh giá, Talent Hunter |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Student` | `UC_G04_01`, `UC_G04_05`, `UC_G05_03`, `UC_G05_04`, `UC_G05_06`, `UC_G05_07` | `Association` | Đăng ký/hủy đề tài, ứng tuyển, giấy GT, đổi đơn vị, đánh giá DN |
| 2 | `Lecturer` | `UC_G04_02`, `UC_G05_06` | `Association` | Duyệt đăng ký trực tiếp; đề nghị đình chỉ thực tập |
| 3 | `Admin` | `UC_G04_03`..`UC_G04_05`, `UC_G05_01`, `UC_G05_04`, `UC_G05_05` | `Association` | Phân bổ, hủy ĐK, xác minh DN, cấp giấy GT, giám sát |
| 4 | `Dean` | `UC_G04_03`, `UC_G05_01` | `Association` | Điều chuyển GVHD và phối hợp kiểm duyệt DN |
| 5 | `Secretary` | `UC_G05_04` | `Association` | Hỗ trợ cấp phát giấy giới thiệu (`checkRoles` gồm `secretary`) |
| 6 | `Enterprise` | `UC_G05_02`, `UC_G05_03`, `UC_G05_05`, `UC_G05_07`, `UC_G05_08` | `Association` | Đăng tin, duyệt ứng viên, quét QR, chấm điểm B2B, săn nhân tài |
| 7 | `Cron` | `UC_G04_04` | `Association` | Kích hoạt phân bổ khi hết hạn đăng ký |
| 8 | `PublicVerifier` | `UC_G05_04` | `Association` | Tra cứu `verify-letter.php` (không PII) |
| 9 | `UC_G04_01`, `UC_G04_02` | `UC_CHECK_ELIG` | `Include` | `<<include>>` Kiểm tra GPA/tín chỉ & quota |
| 10 | `UC_G04_04` | `UC_G04_01` | `Extend` | `<<extend>>` Xử lý đơn `pending` khi chốt đợt |
| 11 | `UC_G05_02` | `UC_G05_01` | `Include` | `<<include>>` Yêu cầu DN đã xác minh |
| 12 | `UC_G05_05` | `UC_G05_04` | `Include` | `<<include>>` Dựa trên `qr_token` hợp lệ |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-03` và `SEQ-04`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm kiểm soát | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `UC_G04_04` | `[Kết quả Gale-Shapley chỉ là nháp đến khi xác nhận Transaction]` | `SCHOOL_AUTHORITATIVE`: Không tự ý ghi bảng `registrations` ngoài giao dịch xác nhận. |
| `UC_G05_08` | `[Ứng viên opt-in = '1']` | `AI_SUGGESTED`: `AITalentHunterService` chỉ đọc ứng viên cho phép và gắn nhãn gợi ý. |
| `PublicVerifier -> UC_G05_04` | `[Token SHA-256 dẫn xuất hợp lệ, không truyền id/hash]` | Không trả PII sinh viên; `Blockchain: NOT_APPLICABLE`. |

---

### 3.5. Sơ đồ `UC-03` (`UC-03-outline-progress-submission-support.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student`, `Lecturer`, `Dean`, `Admin`, `Enterprise` | 5 tác nhân nội bộ & đối tác | `UMLActor` | Tham gia thực thi giai đoạn làm bài |
| `External` | Hệ thống nền & Dịch vụ ngoài (Cron/Drive/AI) | `UMLActor` | `weekly_logbook_reminder.php`, Google Drive |
| `UC_G06_01`..`UC_G06_03` | 3 Use Case Nhóm `G06` (Đề cương) | `UMLUseCase` | Nộp đề cương, quét trùng lặp, phê duyệt |
| `UC_G07_01`..`UC_G07_04` | 4 Use Case Nhóm `G07` (Tiến độ) | `UMLUseCase` | Nhật ký tuần, xác nhận, nhắc Cron, cảnh báo sức khỏe |
| `UC_G08_01`..`UC_G08_04` | 4 Use Case Nhóm `G08` (Sản phẩm) | `UMLUseCase` | Nộp cuối, ngoại lệ muộn, lưu trữ/tải file, quét mã nguồn |
| `UC_G09_01`..`UC_G09_03` | 3 Use Case Nhóm `G09` (Hỗ trợ hướng dẫn) | `UMLUseCase` | Gửi yêu cầu, GV phản hồi, Trưởng khoa xử lý leo thang |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Student` | `UC_G06_01`, `UC_G07_01`, `UC_G08_01`, `UC_G08_03`, `UC_G09_01` | `Association` | Nộp đề cương, nhật ký, bài cuối, tải tài liệu, gửi hỗ trợ |
| 2 | `Lecturer` | `UC_G06_03`, `UC_G07_02`, `UC_G07_04`, `UC_G08_02`, `UC_G08_03`, `UC_G09_02` | `Association` | Duyệt đề cương, nhật ký, xem cảnh báo, duyệt bài cuối, hỗ trợ |
| 3 | `Enterprise` | `UC_G07_02` | `Association` | Mentor xác nhận nhật ký thực tập B2B |
| 4 | `Admin` | `UC_G06_03`, `UC_G08_02`, `UC_G08_03` | `Association` | Duyệt đề cương/ngoại lệ nộp muộn, tải hồ sơ |
| 5 | `Dean` | `UC_G09_03` | `Association` | Điều phối ca hỗ trợ leo thang |
| 6 | `External` | `UC_G07_03` | `Association` | Cron nhắc nhở nhật ký tuần |
| 7 | `UC_G08_03` | `External` | `Association` | Đồng bộ Google Drive (nếu cấu hình) |
| 8 | `UC_G06_02` | `UC_G06_01` | `Extend` | `<<extend>>` Quét trùng lặp đề cương |
| 9 | `UC_G08_01` | `UC_G08_03` | `Include` | `<<include>>` Lưu trữ artifact và kiểm tra quyền tải |
| 10 | `UC_G08_04` | `UC_G08_01` | `Extend` | `<<extend>>` Quét mã nguồn & đạo văn cuối kỳ |
| 11 | `UC_G09_03` | `UC_G09_02` | `Extend` | `<<extend>>` Khi ca hỗ trợ vượt phạm vi GVHD |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự.

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm kiểm soát | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `UC_G06_02`, `UC_G07_04`, `UC_G08_04` | `[Chỉ đọc ReadModel / không ghi trạng thái Core]` | `AI_SUGGESTED`: Cảnh báo tiến độ hay điểm đạo văn chỉ mang tính hỗ trợ; riêng `api/proctoring/scan_code.php` còn chứa chuỗi mock thử nghiệm. |
| `UC_G09_01..03` | `[Lưu vết trong academic_assessment_records]` | `SCHOOL_AUTHORITATIVE`: Ghi nhận chú thích về việc module `SupervisionSupport` chưa tách hẳn bảng riêng mà dùng chung kho bản ghi đánh giá. |

---

### 3.6. Sơ đồ `UC-04` (`UC-04-defense-evaluation-postdefense.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `Enterprise` | 6 vai trò tham gia bảo vệ & đánh giá | `UMLActor` | Phân vai theo `Role.php` và hội đồng |
| `External` | Hệ thống Trust / Mail (Post-Fact / SMTP) | `UMLActor` | Nhận trigger sau khi hoàn tất |
| `UC_G10_01`..`UC_G10_05` | 5 Use Case Nhóm `G10` (Hội đồng & Lịch) | `UMLUseCase` | Xét điều kiện, lập hội đồng, CSP, Dean Token, biên bản |
| `UC_G11_01`..`UC_G11_05` | 5 Use Case Nhóm `G11` (Đánh giá & Phúc khảo) | `UMLUseCase` | Chấm điểm, ký đánh giá DN, khóa điểm, mở khóa, phúc khảo |
| `UC_G12_01`..`UC_G12_03` | 3 Use Case Nhóm `G12` (Sau bảo vệ) | `UMLUseCase` | Chỉnh sửa sau BV, minh chứng TP3, hoàn tất & kích hoạt Trust |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Admin`, `Secretary` | `UC_G10_01`, `UC_G10_03`, `UC_G10_05`, `UC_G11_03`, `UC_G12_03` | `Association` | Điều kiện, lập lịch, biên bản, chốt sổ, hoàn tất |
| 2 | `Dean` | `UC_G10_02`, `UC_G10_04`, `UC_G11_03`..`UC_G11_05`, `UC_G12_03` | `Association` | Duyệt hội đồng, cấp Token lịch, chốt/mở khóa, phúc khảo |
| 3 | `Lecturer` | `UC_G10_05`, `UC_G11_01`, `UC_G11_04`, `UC_G12_01` | `Association` | Xem lịch, chấm điểm, xin mở khóa, duyệt sửa sau BV |
| 4 | `Enterprise` | `UC_G11_02` | `Association` | Ký & xác minh phiếu đánh giá thực tập |
| 5 | `Student` | `UC_G10_05`, `UC_G11_05`, `UC_G12_01`..`UC_G12_03` | `Association` | Xem lịch, xem điểm/phúc khảo, nộp sửa sau BV & TP3 |
| 6 | `UC_G10_05` | `UC_G10_04` | `Include` | `<<include>>` Chỉ công bố khi đã duyệt token |
| 7 | `UC_G11_04` | `UC_G11_03` | `Extend` | `<<extend>>` Mở khóa bản ghi `LOCKED` |
| 8 | `UC_G12_03` | `UC_G11_03`, `UC_G12_01` | `Include` | `<<include>>` Cần `finalized` & `post_defense` hợp lệ |
| 9 | `UC_G10_04`, `UC_G12_03` | `External` | `Association` | Gửi thông báo lịch / kích hoạt `PostFinalizationTrustAdapter` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-05`, `SEQ-06`, `SEQ-07`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm kiểm soát | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `UC_G10_04` | `[Actor == 'dean']` | **Bất biến `INV-DEF-05`:** Lịch bảo vệ chỉ có hiệu lực chính thức khi có `dean_signature_token`. |
| `UC_G11_03`, `UC_G11_05` | `[Độ lệch <= 2.0 điểm; POLICY_PENDING]` | Chặn chốt khi lệch > 2.0; lưu ý `ResolveGradeAppeal` đang bật guard `POLICY_PENDING` chặn sửa điểm tự động. |
| `UC_G12_03 -> External` | `[registrations.status == 'completed']` | **Bất biến Trust:** Chỉ kích hoạt hậu kiểm sau khi Core commit thành công. |

---

### 3.7. Sơ đồ `UC-05` (`UC-05-eprofile-ai-ddss-trust.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `ITAdmin` | 6 vai trò nội bộ | `UMLActor` | Không bao gồm `enterprise` (chỉ gián tiếp qua `G05`) |
| `PublicVerifier` | Người tra cứu công khai | `UMLActor` | Kiểm chứng E-Profile & chứng nhận |
| `External` | Dịch vụ ngoài (Gemini/Qdrant/E5/TSA/Sepolia) | `UMLActor` | Hạ tầng phân tích và neo chuỗi |
| `UC_G13_01`..`UC_G13_04` | 4 Use Case Nhóm `G13` (`<<SCHOOL_AUTHORITATIVE>>`) | `UMLUseCase` | E-Profile đọc phân quyền, in ấn, công khai, tách biệt profile |
| `UC_G14_01`..`UC_G14_05` | 5 Use Case Nhóm `G14` (`<<AI_SUGGESTED>>`) | `UMLUseCase` | Embedding/Qdrant, tìm kiếm lai, gợi ý, sức khỏe, telemetry |
| `UC_G15_01`..`UC_G15_06` | 6 Use Case Nhóm `G15` (`<<AI_SUGGESTED>>`) | `UMLUseCase` | Snapshot, phễu, tải GV, tối ưu hội đồng, khoảng trống kỹ năng, What-If |
| `UC_G16_01`..`UC_G16_06` | 6 Use Case Nhóm `G16` (`<<VERIFICATION_ONLY>>`) | `UMLUseCase` | JCS + Ed25519, TSA, chứng chỉ số, Merkle + Sepolia, Portable Proof, SHTT |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin` | `UC_G13_02` | `Association` | Tra cứu & in E-Profile theo phạm vi quyền |
| 2 | `Student` | `UC_G13_04`, `UC_G14_02`, `UC_G14_03`, `UC_G14_05`, `UC_G16_05`, `UC_G16_06` | `Association` | Chia sẻ opt-in, tìm/gợi ý đề tài, xem Portable Proof, đăng ký bản quyền |
| 3 | `Lecturer` | `UC_G14_03`, `UC_G14_04` | `Association` | Gợi ý & cảnh báo tiến độ sinh viên hướng dẫn |
| 4 | `Dean` | `UC_G15_02`..`UC_G15_06`, `UC_G16_03` | `Association` | Sử dụng bảng điều khiển DDSS & phê duyệt chứng chỉ |
| 5 | `Admin` | `UC_G14_01`, `UC_G16_03` | `Association` | Sinh vector & quản trị vòng đời chứng chỉ |
| 6 | `ITAdmin` | `UC_G14_01`, `UC_G16_04` | `Association` | Vận hành index Qdrant & CLI neo Merkle/Sepolia |
| 7 | `Secretary` | `UC_G16_03` | `Association` | Phối hợp cấp chứng chỉ (`CredentialLifecyclePolicy::mayManage`) |
| 8 | `PublicVerifier` | `UC_G13_03`, `UC_G16_05` | `Association` | Kiểm chứng công khai qua token & trình duyệt WebCrypto |
| 9 | `UC_G13_02`, `UC_G13_03` | `UC_G13_01` | `Include` | `<<include>>` Dựng mô hình đọc E-Profile theo phân quyền |
| 10 | `UC_G15_02`..`UC_G15_06` | `UC_G15_01` | `Include` | `<<include>>` Dựa trên `Snapshot` cô lập (`REPEATABLE READ`) |
| 11 | `UC_G16_03` | `UC_G16_01` | `Include` | `<<include>>` Chuẩn hóa RFC 8785 & ký Ed25519 |
| 12 | `UC_G16_03` | `UC_G16_02` | `Extend` | `<<extend>>` Gắn thêm dấu thời gian RFC 3161 TSA |
| 13 | `UC_G16_04` | `UC_G16_03` | `Extend` | `<<extend>>` Gom lô Merkle & neo Sepolia |
| 14 | `UC_G14_01`, `UC_G14_02`, `UC_G16_02`, `UC_G16_04` | `External` | `Association` | Giao tiếp Gemini/Qdrant/E5/FreeTSA/Sepolia |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-02`, `SEQ-07`, `SEQ-08`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Phân hệ | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `G13` | `[Chỉ hiển thị dữ liệu FINALIZED; tách profile.php vs e-profile.php]` | `SCHOOL_AUTHORITATIVE / READ-ONLY`. |
| `G14`, `G15` | `[AiExternalProcessingPolicy; ScopeProvider; Snapshot READ ONLY]` | `AI_SUGGESTED`: Không thay đổi bất kỳ bảng Core nào; kỹ năng `user_skills` luôn gắn nhãn `SELF_DECLARED`. |
| `G16` | `[PHP_SAPI === 'cli' cho anchorRoot; Zero-PII]` | `VERIFICATION_ONLY / POST-FACT`: Lưu ý tách bạch phần dữ liệu thực (E-Profile/Trust) với Badge giả lập nếu có ở JS DDSS. |

---

### 3.8. Sơ đồ `UC-06` (`UC-06-notifications-reporting-ops-extra.puml`)

#### a. Mục lục đối tượng / tác nhân / ranh giới
| Mã phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `AuthUser` | Người dùng xác thực (7 vai trò nội bộ) | `UMLActor` (Abstract) | Tổng quát hóa 7 vai trò |
| `Student`, `Lecturer`, `Dean`, `Secretary`, `Admin`, `ITAdmin`, `Enterprise` | 7 vai trò cụ thể | `UMLActor` | Kế thừa từ `AuthUser` |
| `PublicUser` | Người tra cứu công khai (`Public`) | `UMLActor` | Truy cập trang chủ giới thiệu (`index.php`) |
| `External` | Hệ thống nền & Dịch vụ ngoài | `UMLActor` | Cron, SMTP, ERP Simulator, Benchmark |
| `UC_G17_01`..`UC_G17_04` | 4 Use Case Nhóm `G17` (Thông báo) | `UMLUseCase` | In-app, thông báo chung, hàng đợi mail, cron nhắc nhở |
| `UC_G18_01`..`UC_G18_04` | 4 Use Case Nhóm `G18` (Thống kê & Báo cáo) | `UMLUseCase` | Dashboard, KPI, xuất Excel/CSV, BM22 & ZIP |
| `UC_G19_01`..`UC_G19_05` | 5 Use Case Nhóm `G19` (Quản trị & Vận hành) | `UMLUseCase` | Settings/Env, Audit/Vault logs, Integrity check, Health, Backup/Restore |
| `UC_G20_01`..`UC_G20_05` | 5 Use Case Nhóm `G20` (Chức năng bổ sung) | `UMLUseCase` | NCKH SV, Exit interview, Cổng công khai, Global search/SPA, Công cụ dev |

#### b. Danh sách quan hệ
| STT | Nguồn | Đích | Loại quan hệ StarUML | Nhãn / Stereotype |
|---|---|---|---|---|
| 1 | 7 vai trò cụ thể | `AuthUser` | `Generalization` | Kế thừa thông báo, dashboard và tìm kiếm toàn cục |
| 2 | `AuthUser` | `UC_G17_01`, `UC_G18_01`, `UC_G20_04` | `Association` | Trung tâm thông báo, dashboard vai trò, tìm kiếm toàn cục |
| 3 | `Admin` | `UC_G17_02`, `UC_G18_02`..`04`, `UC_G19_01`..`03` | `Association` | Thông báo chung, báo cáo KPI/Excel/BM22, cấu hình, logs, toàn vẹn |
| 4 | `Dean` | `UC_G17_02`, `UC_G18_02` | `Association` | Thông báo cấp khoa, phân tích KPI |
| 5 | `Secretary` | `UC_G18_03`, `UC_G18_04` | `Association` | Xuất báo cáo đợt và biểu mẫu quy chế BM22 |
| 6 | `ITAdmin` | `UC_G19_01`..`05`, `UC_G20_05` | `Association` | Cấu hình env, logs, toàn vẹn, health, backup/restore, công cụ dev |
| 7 | `Student` | `UC_G20_01`, `UC_G20_02` | `Association` | Nộp thành tích NCKH, khảo sát rời đơn vị thực tập |
| 8 | `PublicUser` | `UC_G20_03` | `Association` | Truy cập trang landing công khai |
| 9 | `External` | `UC_G17_03`, `UC_G17_04`, `UC_G20_05` | `Association` | Cron mail queue, nhắc tuần, ERP Simulator |
| 10 | `UC_G17_03` | `External` | `Association` | Gửi email qua máy chủ SMTP |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự.

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm kiểm soát | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `UC_G19_05` | `[PHP_SAPI === 'cli' && cli_guard / destructive_guard]` | Bảo vệ thao tác sao lưu/khôi phục CSDL tránh kích hoạt trái phép qua HTTP. |
| `UC_G20_05` | `[Tách biệt công cụ dev/benchmark khỏi luồng nghiệp vụ chính]` | Không dùng số liệu mô phỏng/benchmark làm bằng chứng hiệu năng vận hành sản phẩm. |

---

### 3.9. Sơ đồ `ACT-01` (`ACT-01-thesis-lifecycle-e2e.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Quản trị viên (`admin`) | `UMLActivityPartition` (Swimlane) | Khởi tạo đợt, phân bổ, lập lịch CSP |
| Lane 2 | Trưởng khoa (`dean`) | `UMLActivityPartition` (Swimlane) | Quota, ngoại lệ, duyệt đề tài, Dean Token, chốt/phúc khảo |
| Lane 3 | Giảng viên (`lecturer`) | `UMLActivityPartition` (Swimlane) | Đề xuất đề tài, duyệt ĐK, duyệt đề cương/tuần/cuối, chấm điểm |
| Lane 4 | Sinh viên (`student`) | `UMLActivityPartition` (Swimlane) | Kiểm tra điều kiện, đăng ký, nộp đề cương/tuần/cuối |
| Lane 5 | Hệ thống Core / E-Profile / Trust | `UMLActivityPartition` (Swimlane) | Ghi hoàn tất, E-Profile chỉ đọc, chuỗi Trust hậu kiểm |
| Nodes chính | `InitialNode`, `ActivityFinalNode`, 16 `Action` nodes, 5 `DecisionNode` | `UMLAction` / `ControlNode` | Tương ứng 6 chặng của `BP-01` |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả chuyển pha |
|---|---|---|---|---|
| 1 | `Initial` -> `admin` | Khởi tạo đợt -> `dean` thiết lập hạn ngạch -> `lecturer` đề xuất đề tài -> `dean` duyệt đề tài | `ControlFlow` | Pha chuẩn bị và hình thành kho đề tài |
| 2 | `student` | Kiểm tra điều kiện GPA & Tín chỉ -> rẽ nhánh ngoại lệ hoặc đăng ký nguyện vọng | `ControlFlow` | Cổng vào đăng ký |
| 3 | `lecturer` / `admin` | Duyệt trực tiếp hoặc chạy phân bổ Gale-Shapley dự thảo + xác nhận CSDL | `ControlFlow` | Pha phân bổ (`INV-REG-07`) |
| 4 | `student` <-> `lecturer` | Nộp & duyệt đề cương -> Vòng lặp báo cáo tuần 10–15 tuần -> Nộp & duyệt sản phẩm cuối | `ControlFlow` | Pha thực thi và giám sát |
| 5 | `admin` -> `dean` -> `lecturer` -> `dean` | Xét điều kiện BV & CSP -> Dean cấp token -> Chấm điểm -> Chốt điểm & phúc khảo/hậu BV | `ControlFlow` | Pha hội đồng & đánh giá |
| 6 | `dean` -> `Core/E-Profile/Trust` | Ghi `completed` -> Phản chiếu E-Profile -> Ed25519/TSA/Merkle/Sepolia -> `ActivityFinal` | `ControlFlow` | Pha hoàn tất và bảo chứng |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (là sơ đồ hoạt động toàn trình; xem `SEQ-03`, `SEQ-05`, `SEQ-06`, `SEQ-07` cho các chặng tương tác chi tiết).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Kiểm tra học lực | `[Đạt điều kiện GPA & Tín chỉ?]` (`Đạt` / `Chưa đạt`) | Cổng kiểm tra bắt buộc bởi `EligibilityChecker`. |
| Ngoại lệ học vụ | `[Chấp thuận ngoại lệ?]` (`Phê duyệt` / `Từ chối`) | Chỉ `dean` mới có quyền phê duyệt `exception_requests`. |
| Duyệt đăng ký | `[Xét duyệt trực tiếp trong hạn ngạch?]` (`Chấp nhận` / `Chờ hết hạn đợt`) | Gale-Shapley chỉ chạy khi chờ chốt hoặc bổ sung, cần xác nhận `admin` mới ghi `registrations`. |
| Vòng lặp tiến độ | `[Chưa kết thúc chu kỳ 10-15 tuần?]` | `AnalyzeProjectHealth` tham gia như nguồn tư vấn `AI_SUGGESTED`. |
| Hậu bảo vệ | `[Có đơn phúc khảo / chỉnh sửa sau BV?]` | `Trust` chỉ chạy sau khi `registrations.status = 'completed'`. |

---

### 3.10. Sơ đồ `ACT-02` (`ACT-02-enterprise-internship-b2b.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Doanh nghiệp (`enterprise`) | `UMLActivityPartition` | Đăng ký, đăng tin, duyệt SV, quét QR, xác nhận tuần, chấm điểm |
| Lane 2 | Quản trị viên (`admin`) | `UMLActivityPartition` | Xác minh pháp nhân, phát hành giấy GT, đối soát kết quả |
| Lane 3 | Sinh viên (`student`) | `UMLActivityPartition` | Ứng tuyển, xin giấy GT, nộp logbook 12 tuần, nộp cuối & đánh giá DN |
| Lane 4 | Hệ thống Core & PDF | `UMLActivityPartition` | Xác thực `qr_token` & sinh PDF Acceptance Form |
| Nodes chính | `InitialNode`, `ActivityFinalNode`, 15 `Action`, 3 `DecisionNode` | `UMLAction` / `ControlNode` | Tương ứng `BP-02` |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `enterprise` -> `admin` | Đăng ký B2B -> Thẩm định pháp nhân (`verified/active`) | `ControlFlow` | Tiền điều kiện đối tác |
| 2 | `enterprise` -> `student` -> `enterprise` | Đăng tin `enterprise_topics` -> SV ứng tuyển -> DN duyệt (`accepted`) | `ControlFlow` | Tuyển chọn thực tập |
| 3 | `student` -> `admin` -> `enterprise` -> `Core & PDF` | Xin giấy GT -> Phát hành lô có `qr_token` -> Quét QR -> Onboarding & PDF | `ControlFlow` | Tiếp nhận B2B |
| 4 | `student` <-> `enterprise` | Vòng lặp nhật ký 12 tuần (`enterprise_weekly_reports`) | `ControlFlow` | Theo dõi định kỳ (có Cron nhắc) |
| 5 | `enterprise` -> `student` -> `admin` | Chấm điểm & ký HMAC + khóa -> Nộp hồ sơ cuối & đánh giá DN -> Đối soát | `ControlFlow` | Khép kín thực tập B2B |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-04` cho luồng giấy giới thiệu và check-in QR).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Thẩm định DN | `[Pháp nhân hợp lệ?]` (`Xác minh hợp lệ` / `Từ chối`) | Doanh nghiệp chưa `is_verified = 1` không thể tiếp nhận SV. |
| Xét duyệt ứng viên | `[Xét duyệt hồ sơ ứng viên?]` (`Chấp nhận` / `Từ chối`) | Tạo bản ghi `enterprise_internships` khi chấp nhận. |
| Chu kỳ 12 tuần | `[Chưa đủ kỳ thực tập?]` | Nhắc nhở tuần qua `cron/weekly_logbook_reminder.php` và `mail_queue`. |
| Khóa đánh giá DN | `[isEnterpriseEvaluationLocked]` | Chữ ký đánh giá B2B hiện dùng HMAC-SHA256 nội bộ (`DigitalSignatureService`). |

---

### 3.11. Sơ đồ `ACT-03` (`ACT-03-gale-shapley-allocation.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Quản trị viên / Cron (`admin` / `check_deadline`) | `UMLActivityPartition` | Điểm kích hoạt phân bổ |
| Lane 2 | `AllocateRegistrations` (Application) | `UMLActivityPartition` | Kiểm tra đợt mở, dựng prefs & tính `availableQuota` |
| Lane 3 | `GaleShapleyMatcher` (Domain Thuần túy) | `UMLActivityPartition` | Tiền xử lý hạng O(1) và vòng lặp Deferred Acceptance |
| Lane 4 | Core DB & Transaction (`registrations`) | `UMLActivityPartition` | Xem trước hoặc chốt giao dịch `FOR UPDATE` |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `admin/Cron` -> `AllocateRegistrations` | Kích hoạt -> Kiểm tra đợt mở & tìm đơn `pending` | `ControlFlow` | Kiểm tra tiền điều kiện |
| 2 | `AllocateRegistrations` | Xây `studentPrefs`, sắp xếp `lecturerPrefs` (GPA DESC, FIFO), tính quota | `ControlFlow` | Chuẩn hóa dữ liệu đầu vào |
| 3 | `GaleShapleyMatcher` | `precalculateRanks` -> Vòng lặp `freeStudents` xét quota, `getWorstMatch`, `isBetterMatch` | `ControlFlow` | Giải thuật ghép đôi nhiều-một |
| 4 | `GaleShapleyMatcher` -> `Core DB` | Xuất đề xuất -> Rẽ nhánh Xem thử hay Chốt giao dịch `FOR UPDATE` | `ControlFlow` | Phân tách đề xuất vs ghi chính thức |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-03`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Kiểm tra đợt | `[Đợt đang mở?]` / `[Có đơn pending?]` | Dừng an toàn nếu đợt đóng hoặc không có hồ sơ chờ. |
| Vòng lặp GS | `[S còn nguyện vọng?]` / `[lecturerQuotas[L] > 0?]` / `[Số SV < quota?]` / `[isBetterMatch(L, S, worst)?]` | Đảm bảo không vượt định mức quota và tìm ghép đôi ổn định phía SV. |
| Chốt phân bổ | `[Quản trị viên xác nhận áp dụng phương án?]` | Kết quả thuật toán là `NON-AUTHORITATIVE` cho tới khi Commit `FOR UPDATE` + triệt tiêu đơn dư (`INV-REG-07`). |

---

### 3.12. Sơ đồ `ACT-04` (`ACT-04-progress-and-submission.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Sinh viên (`student`) | `UMLActivityPartition` | Nộp đề cương, nhật ký tuần, xin nộp muộn, nộp cuối |
| Lane 2 | AI / Quét Toàn vẹn (Advisory) | `UMLActivityPartition` | Quét đề cương & quét mã nguồn cuối kỳ |
| Lane 3 | Giảng viên / Khoa (`lecturer` / `admin`) | `UMLActivityPartition` | Duyệt đề cương, nhật ký, ngoại lệ nộp muộn, sản phẩm cuối |
| Lane 4 | Hệ thống Core & Cron | `UMLActivityPartition` | Khởi tạo khung tuần (`InitializeWeeklyReports`) |
| Lane 5 | Intelligence & Cron (`AI_ADVISORY`) | `UMLActivityPartition` | `AnalyzeProjectHealth` và `weekly_logbook_reminder` |
| Control Nodes | `ForkNode` & `JoinNode` song song | `UMLForkNode` / `UMLJoinNode` | Tác vụ thẩm định song song với phân tích sức khỏe & cron |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `student` -> `AI` -> `lecturer/admin` | Nộp đề cương -> Quét toàn vẹn -> Duyệt hoặc trả về sửa | `ControlFlow` | Quy trình `G06` |
| 2 | `lecturer/admin` -> `Core` -> `student` | Duyệt đề cương -> Khởi tạo tuần -> Vòng lặp nộp nhật ký | `ControlFlow` | Khởi động chu kỳ tuần |
| 3 | `student` -> `Fork` -> (`lecturer` & `Intelligence/Cron`) -> `Join` | Phản hồi nhật ký song song với phân tích rủi ro & nhắc nhở | `ControlFlow` | Tách luồng `SCHOOL_AUTHORITATIVE` và `AI_ADVISORY` |
| 4 | `student` -> `admin` -> `lecturer` | Kiểm tra hạn nộp cuối -> Xin muộn nếu quá hạn -> Nộp & duyệt sản phẩm cuối | `ControlFlow` | Quy trình `G08` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự.

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Kiểm tra khóa pha | `[!checkDefensePhaseLock()]` | Chặn sửa/nộp đề cương khi đã vào pha bảo vệ. |
| Thẩm định đề cương | `[Đề cương đạt yêu cầu?]` (`Phê duyệt` / `Từ chối`) | Khi duyệt mới gán `start_date = CURRENT_DATE()`. |
| Nộp cuối kỳ | `[Còn trong hạn nộp cuối kỳ?]` -> `[Chấp thuận ngoại lệ nộp muộn?]` | Phải được `admin` duyệt tại `late_submissions.php` nếu quá hạn. |
| Song song AI/Cron | `[Chỉ đọc ReadModel]` | `AnalyzeProjectHealth` không được ghi ngược vào `registrations` hay `weekly_reports`. |

---

### 3.13. Sơ đồ `ACT-05` (`ACT-05-defense-csp-scheduling.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Quản trị viên / Thư ký (`admin` / `secretary`) | `UMLActivityPartition` | Lọc đủ điều kiện, cấu hình tham số lập lịch |
| Lane 2 | Defense Module (`BatchAutoSchedule` & `CspSchedulePlanner`) | `UMLActivityPartition` | Advisory lock, chia ca 45p, kiểm tra loại trừ GVHD |
| Lane 3 | Trưởng khoa (`dean`) | `UMLActivityPartition` | Rà soát dự thảo & phê duyệt/từ chối (`ApproveDefenseResolution`) |
| Lane 4 | Hệ thống Thông báo & Công bố | `UMLActivityPartition` | Gửi thông báo & công bố lịch chính thức |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `admin/secretary` -> `Defense` | Lọc điều kiện & cấu hình -> Chiếm `DEFENSE_SCHEDULE_LOCK` | `ControlFlow` | Chống tranh chấp lập lịch đồng thời |
| 2 | `Defense` | Vòng lặp `CspSchedulePlanner::plan()` -> Lưu `defenses (pending)` -> Nhả khóa | `ControlFlow` | Lập lịch dự thảo |
| 3 | `Defense` -> `dean` | Trình lịch nháp -> Trưởng khoa quyết định (`approve` / `reject`) | `ControlFlow` | Cổng thẩm quyền `INV-DEF-05` |
| 4 | `dean` -> `Notification` | Sinh `dean_signature_token` -> Gửi thông báo cô lập -> Công bố lịch | `ControlFlow` | Hoàn tất công bố |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-05`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Chiếm khóa tương tranh | `[Chiếm khóa thành công?]` | Đảm bảo chỉ một tiến trình lập lịch chạy tại một thời điểm. |
| Ràng buộc hội đồng CSP | `[Số giảng viên còn lại >= 3?]` (sau khi loại trừ GVHD) | Nếu thiếu sẽ đẩy vào `unscheduled`; tối đa `batchSize = 4` SV/ca 45 phút. |
| Phê duyệt Trưởng khoa | `[Quyết định của Trưởng khoa?]` (`Phê duyệt` / `Từ chối`) | Lịch do CSP hay `CouncilOptimizer` sinh ra chỉ là dự thảo đến khi có `dean_signature_token`. |

---

### 3.14. Sơ đồ `ACT-06` (`ACT-06-grading-lock-and-appeal.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Giảng viên / Hội đồng (`lecturer`) | `UMLActivityPartition` | Chấm nháp, kiểm độ lệch, yêu cầu mở khóa, duyệt hậu BV |
| Lane 2 | Trưởng khoa / Thư ký (`dean` / `secretary` / `admin`) | `UMLActivityPartition` | Chốt/khóa điểm, duyệt mở khóa, giải quyết phúc khảo, hoàn tất |
| Lane 3 | Sinh viên (`student`) | `UMLActivityPartition` | Xem kết quả, gửi phúc khảo, nộp bản chỉnh sửa & TP3 |
| Lane 4 | Hệ thống Core & Trust (Post-Fact) | `UMLActivityPartition` | Ghi `completed` & kích hoạt `PostFinalizationTrustAdapter` |
| Control Nodes | `ForkNode` / `JoinNode` | `UMLForkNode` / `UMLJoinNode` | Nhánh song song xử lý Mở khóa và Phúc khảo sau khi khóa điểm |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `lecturer` -> `dean` | Chấm nháp có binding -> Kiểm độ lệch <= 2.0 -> Chốt & khóa `LOCKED` | `ControlFlow` | Xác lập điểm chính thức |
| 2 | `dean` -> `Fork` -> (`lecturer` mở khóa & `student` phúc khảo) -> `Join` | Hai luồng ngoại lệ sau khóa điểm | `ControlFlow` | Xử lý sai sót và khiếu nại |
| 3 | `student` -> `lecturer` -> `dean` -> `Core & Trust` | Nộp sửa sau BV & TP3 -> Xác minh -> `CompleteProjectEvaluation` -> Trust | `ControlFlow` | Khép kín học vụ và cấp chứng nhận |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-06` và `SEQ-07`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Kiểm tra độ lệch | `[Chênh lệch điểm thành viên hội đồng > 2.0?]` | Bất biến `INV-EVA-03`: gắn cờ `flagged` và dừng chốt nếu vượt `2.0`. |
| Mở khóa & Phúc khảo | `[Phê duyệt mở khóa?]` / `[Yêu cầu phúc khảo điểm?]` | Lưu ý mã nguồn: `ResolveGradeAppeal` hiện bị chặn mặc định bởi `POLICY_PENDING`. |
| Điều kiện hoàn tất | `[finalized & appeal rỗng & post_defense verified/not_required]` | Chốt `registrations.status = 'completed'` trước khi gọi `PostFinalizationTrustAdapter`. |

---

### 3.15. Sơ đồ `ACT-07` (`ACT-07-ai-rag-and-redaction.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Sinh viên (`student`) | `UMLActivityPartition` | Gửi truy vấn (<= 2000 ký tự) & chọn chế độ |
| Lane 2 | `StudentTopicIntelligence` & Auth | `UMLActivityPartition` | CSRF, RateLimiter (10/60s), lọc phạm vi quyền, gắn nhãn |
| Lane 3 | `RetrieveRelevantTopics` & Policy | `UMLActivityPartition` | BM25, kiểm tra whitelist, khử PII, đồng hồ 5000ms, hòa trộn lai |
| Lane 4 | `DefaultSemanticProvider` & Gemini | `UMLActivityPartition` | Kiểm tra cache `description_vector`, gọi Gemini API (tối đa 20 ứng viên) |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `student` -> `Intelligence` | Gửi truy vấn -> Kiểm CSRF, RateLimit -> Lọc ứng viên được ủy quyền | `ControlFlow` | Ủy quyền trước, truy hồi sau |
| 2 | `Intelligence` -> `RetrieveRelevantTopics` | Tính điểm từ vựng BM25 -> Kiểm chế độ (`LEXICAL` vs `SEMANTIC/HYBRID`) | `ControlFlow` | Nhánh cơ sở luôn khả dụng |
| 3 | `RetrieveRelevantTopics` -> `SemanticProvider` | Whitelist & Redact PII -> Nhúng truy vấn -> Vòng lặp tối đa 20 đề tài | `ControlFlow` | Nhánh AI có kiểm soát ngân sách |
| 4 | `SemanticProvider` -> `RetrieveRelevantTopics` | Tổng hợp điểm lai hoặc hạ cấp/báo lỗi -> Gắn nhãn & Provenance | `ControlFlow` | Cô lập lỗi & không mạo danh AI |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-02`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Rate Limit | `[Vượt giới hạn Rate Limit 10/60s?]` | Tự động ép hạ xuống `LEXICAL_BM25` (`fallback_reason = RATE_LIMITED`). |
| Chính sách ngoài | `[AiExternalProcessingPolicy == PROCESSING_ALLOWED]` | Chỉ mở `student_topic_query` & `topic_embedding`; chặn `topic_analysis`, `outline_analysis`, `generative_chat`. |
| Cache & Ngân sách | `[Cache hợp lệ GEMINI_SEARCH_V1?]` / `[Còn trong ngưỡng 20 & 5000ms?]` | Lỗi 429/Timeout chỉ ảnh hưởng nhánh ngữ nghĩa, không làm hỏng giao dịch CSDL. |
| Hạ cấp an toàn | `[Chế độ yêu cầu là HYBRID_REAL hay SEMANTIC_REAL?]` | `HYBRID_REAL -> LEXICAL_BM25 (degraded=true)`; `SEMANTIC_REAL -> UNAVAILABLE (HTTP 503)`. |

---

### 3.16. Sơ đồ `ACT-08` (`ACT-08-trust-merkle-and-verify.puml`)

#### a. Mục lục đối tượng / làn bơi (Swimlanes) / nút hoạt động
| Phần tử | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| Lane 1 | Hệ thống Core / Quản trị viên | `UMLActivityPartition` | Điểm kích hoạt hậu kiểm sau khi hoàn tất |
| Lane 2 | Trust Issuance & RFC 3161 TSA | `UMLActivityPartition` | Đọc fact chốt, JCS + Ed25519, xin TSA <= 32 KiB |
| Lane 3 | CLI Worker (`anchor_finalized.php`) & Merkle | `UMLActivityPartition` | Kiểm `PHP_SAPI === 'cli'`, dựng cây Merkle, neo Sepolia |
| Lane 4 | Public Verifier (`verify-academic-credential.php`) | `UMLActivityPartition` | Kiểm chứng công khai & WebCrypto SHA-256 trên trình duyệt |

#### b. Danh sách quan hệ (Control Flow)
| STT | Nguồn | Đích | Loại quan hệ StarUML | Mô tả luồng |
|---|---|---|---|---|
| 1 | `Core` -> `Trust Issuance` | Trigger -> `SqlFinalizedAcademicFactReader` -> Ký Ed25519 -> Xin TSA | `ControlFlow` | Pha cấp chứng nhận và dấu thời gian |
| 2 | `Trust Issuance` -> `CLI Worker` | Chạy `AnchorFinalizedFacts` -> Dựng `MerkleTree` -> Lưu `LOCAL_ONLY` -> Neo Sepolia | `ControlFlow` | Pha gom lô và neo chuỗi |
| 3 | `CLI Worker` -> `Public Verifier` | Truy cập trang kiểm chứng -> Kiểm tra bằng chứng -> Tải Portable Proof V1 & WebCrypto | `ControlFlow` | Pha kiểm chứng độc lập bên thứ ba |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-07` và `SEQ-08`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điểm quyết định | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| Cổng đọc Core | `[Sự kiện học vụ đã chốt & đủ điều kiện?]` | Nếu chưa chốt -> trả `NOT_ELIGIBLE_FOR_ISSUANCE`, không chạm Core. |
| Cô lập TSA | `[Máy chủ TSA phản hồi hợp lệ <= 32 KiB & khớp nonce?]` | Lỗi TSA không rollback việc phát hành chữ ký Ed25519 hay kết quả học tập. |
| Cô lập Sepolia | `[Giao dịch Sepolia xác nhận receipt_status = 1?]` | Lỗi RPC giữ bằng chứng `LOCAL_MERKLE_ONLY`; chỉ gửi 32-byte root (`Zero-PII`). |
| Gói di động | `[Yêu cầu tải gói bằng chứng di động?]` | `?download=proof` chỉ mở khi `CHAIN_ANCHOR_VERIFIED`; WebCrypto kiểm chứng độc lập trên client. |

---

### 3.17. Sơ đồ `SEQ-01` (`SEQ-01-auth-rbac-session.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `User` | Người dùng (7 vai trò) | `UMLActor` / `UMLLifeline` | Tác nhân khởi tạo yêu cầu |
| `Endpoint` | `login.php` / Trang bảo vệ | `UMLLifeline` (`<<boundary>>`) | Điểm vào HTTP |
| `Bridge` | `IdentityBridge` (Presentation) | `UMLLifeline` (`<<control>>`) | Cầu nối legacy `includes/auth.php` |
| `AuthUC` | `AuthenticateUser` (Application) | `UMLLifeline` (`<<control>>`) | Use Case xác thực đăng nhập |
| `UserRepo` | `UserRepository` (`users`) | `UMLLifeline` (`<<entity>>`) | Truy xuất bảng `users` |
| `SessMgr` | `SessionManager` (Infrastructure) | `UMLLifeline` (`<<control>>`) | Quản lý phiên PHP & kiểm tra 300s |
| `Authz` | `AuthorizeAction` & `Role` (RBAC) | `UMLLifeline` (`<<control>>`) | Ma trận phân quyền |
| `Csrf` | `CsrfManager` | `UMLLifeline` (`<<control>>`) | Xác thực CSRF token |

#### b. Danh sách quan hệ & khung kết hợp (Combined Fragments)
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Thông điệp 3..11 | Rẽ nhánh kiểm tra CSRF (`CSRF không hợp lệ` vs `CSRF hợp lệ`) |
| 2 | `alt` (lồng) | Thông điệp 7..11 | Kiểm tra tài khoản tồn tại, không `soft-deleted`, không `suspended` và khớp `password_verify()` |
| 3 | `opt` | Thông điệp 15..17 | Làm mới trạng thái tài khoản khi quá 300 giây kể từ `last_status_check` |
| 4 | `opt` (lồng) | Thông điệp 17 | Hủy phiên (`destroySession`) nếu `account_status != 'active'` hoặc `deleted_at IS NOT NULL` |
| 5 | `alt` | Thông điệp 19..24 | Xác thực phiên & kiểm tra quyền RBAC (`hasRole` / `can`) |

#### c. Danh sách thông điệp (theo `autonumber` 1..24)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu truyền thông điệp |
|---|---|---|---|
| 1 | `User` -> `Endpoint` | `POST /login.php (username, password, csrf_token)` | Synchronous |
| 2 | `Endpoint` -> `Csrf` | `validateToken(csrf_token)` | Synchronous |
| 3 | `Csrf` --> `Endpoint` | `true / false` | Reply |
| 4 | `Endpoint` --> `User` | `HTTP 403 / Từ chối đăng nhập` (nhánh alt sai CSRF) | Reply |
| 5 | `Endpoint` -> `Bridge` | `login(username, password)` | Synchronous |
| 6 | `Bridge` -> `AuthUC` | `execute(username, password)` | Synchronous |
| 7 | `AuthUC` -> `UserRepo` | `findByUsername(username)` | Synchronous |
| 8 | `UserRepo` --> `AuthUC` | `UserIdentity (role, account_status, deleted_at, password_hash)` | Reply |
| 9 | `AuthUC` --> `Bridge` / `Endpoint` --> `User` | `Result::failure(...)` / Hiển thị lỗi (nhánh sai TK/MK) | Reply |
| 10 | `AuthUC` -> `SessMgr` | `login(userId, role, fullName)` & `session_regenerate_id(true)` | Synchronous |
| 11 | `SessMgr` --> `AuthUC` | `Session established` | Reply |
| 12 | `AuthUC` --> `Bridge` --> `Endpoint` --> `User` | `Result::success` / `HTTP 302 Dashboard` | Reply |
| 13 | `User` -> `Endpoint` | `GET/POST Endpoint bảo vệ (Cookie PHPSESSID)` | Synchronous |
| 14 | `Endpoint` -> `Bridge` | `checkRole(requiredRoles) / requirePermission(perm)` | Synchronous |
| 15 | `Bridge` -> `SessMgr` | `isLoggedIn() & refreshStatusIfExpired(300s)` | Synchronous |
| 16 | `SessMgr` -> `UserRepo` | `SELECT account_status, deleted_at FROM users WHERE id = ?` | Synchronous |
| 17 | `UserRepo` --> `SessMgr` | `status row` (tự gọi `destroySession()` nếu không hợp lệ) | Reply |
| 18 | `SessMgr` --> `Bridge` | `active session / unauthenticated` | Reply |
| 19 | `Bridge` --> `Endpoint` --> `User` | `Redirect /login.php (HTTP 302)` (nhánh chưa đăng nhập) | Reply |
| 20 | `Bridge` -> `Authz` | `hasRole(requiredRoles) / can(permission)` | Synchronous |
| 21 | `Authz` -> `Authz` | `Kiểm tra Role::PERMISSIONS_MAP` | Self-Call |
| 22 | `Authz` --> `Bridge` | `true / false` | Reply |
| 23 | `Bridge` --> `Endpoint` --> `User` | `HTTP 403 Forbidden` (nhánh thiếu quyền) | Reply |
| 24 | `Bridge` --> `Endpoint` --> `User` | `Cho phép thực thi nghiệp vụ / HTTP 200` | Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[CSRF không hợp lệ]` / `[CSRF hợp lệ]` | Thông điệp 3..5 | Bảo vệ chống giả mạo yêu cầu trên biểu mẫu đăng nhập. |
| `[account_status == 'active' && deleted_at IS NULL]` | Thông điệp 8, 17 | Kiểm tra định kỳ mỗi 300s bảo đảm thu hồi phiên tức thì nếu tài khoản bị khóa. |
| `[admin & it_admin bypass hasRole]` | Thông điệp 21 | Ghi nhận đặc thù thực tế của `AuthorizeAction::hasRole()` cần lưu ý khi tách quyền kỹ thuật khỏi quyết định học vụ. |

---

### 3.18. Sơ đồ `SEQ-02` (`SEQ-02-topic-search-and-redaction.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Student` | Sinh viên (`student`) | `UMLActor` | Người tìm kiếm / gợi ý đề tài |
| `API` | `api/ai_suggest.php` | `UMLLifeline` (`<<boundary>>`) | Điểm vào JSON API |
| `Csrf` | `CsrfManager` | `UMLLifeline` (`<<control>>`) | Kiểm tra header `X-CSRF-TOKEN` |
| `Intel` | `StudentTopicIntelligence` | `UMLLifeline` (`<<control>>`) | Điều phối gợi ý sản phẩm |
| `Guard` | `RateLimiter` & `AiProductDisclosureScope` | `UMLLifeline` (`<<control>>`) | Giới hạn 10/60s & phạm vi đề tài |
| `UseCase` | `RetrieveRelevantTopics` | `UMLLifeline` (`<<control>>`) | Truy hồi lai có ngân sách thời gian |
| `Privacy` | `AiExternalProcessingPolicy` & `DataRedactionService` | `UMLLifeline` (`<<control>>`) | Whitelist & khử PII |
| `Semantic` | `DefaultSemanticProvider` & `GeminiEmbeddingAdapter` | `UMLLifeline` (`<<control>>`) | Nhúng vector 768 chiều |
| `Lexical` | `Bm25TopicSearchIndex` | `UMLLifeline` (`<<control>>`) | Xếp hạng từ vựng Okapi BM25 |
| `DB` | `MySQL (topics)` | `UMLLifeline` (`<<database>>`) | Nguồn đề tài & cache `description_vector` |
| `Gemini` | `Google Gemini API (gemini-embedding-2)` | `UMLLifeline` (`<<external>>`) | Dịch vụ nhúng đám mây |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Nhánh chế độ | Chạy `HYBRID_REAL` / `SEMANTIC_REAL` so với `LEXICAL_BM25` |
| 2 | `alt` | Gọi Gemini query | Thành công trả `EmbeddingVector(768)` hoặc ném `EmbeddingUnavailable` |
| 3 | `opt` + `loop` | Tối đa 20 ứng viên | Kiểm tra cache `GEMINI_SEARCH_V1` hoặc gọi Gemini nhúng từng đề tài |
| 4 | `opt` | Cập nhật cache | Ghi `description_vector` có điều kiện `WHERE id=? AND title=? AND description=?` |
| 5 | `alt` (lồng) | Xử lý thất bại | `HYBRID_REAL` hạ cấp về `LEXICAL_BM25`; `SEMANTIC_REAL` trả `UNAVAILABLE` (HTTP 503) |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1 | `Student` -> `API` | `POST /api/ai_suggest.php {text, limit, type='topics', mode, X-CSRF-TOKEN}` | Synchronous |
| 2..3 | `API` <-> `Csrf` | `validateToken(X-CSRF-TOKEN)` -> `valid` | Sync / Reply |
| 4 | `API` -> `API` | Kiểm tra `role=='student'`, `mb_strlen <= 2000`, `type=='topics'` | Self-Call |
| 5 | `API` -> `Intel` | `recommend(rawInput, limit, mode)` | Synchronous |
| 6..7 | `Intel` <-> `Guard` | `attempt('ai_suggest', studentId, 10, 60)` -> `allowed / rate_limited` | Sync / Reply |
| 8..11 | `Intel` <-> `Guard` <-> `DB` | `visibleTopic(candidates)` -> `Authorized candidates + AI02-AUTH-SCOPE-V1` | Sync / Reply |
| 12 | `Intel` -> `UseCase` | `execute(actor, query, filters, limit, effectiveMode)` | Synchronous |
| 13..14 | `UseCase` <-> `Lexical` | `tokenize() & scoreBm25(...)` -> `Lexical scores` | Sync / Reply |
| 15..16 | `UseCase` <-> `Privacy` | `requireAllowed('student_topic_query')` -> `PROCESSING_ALLOWED` | Sync / Reply |
| 17..22 | `UseCase` -> `Semantic` -> `Privacy` -> `Gemini` | `generateEmbedding(query)` -> `redact()` -> `POST :embedContent(safeQuery)` -> `queryVector / Error` | Sync / Reply |
| 23..30 | `UseCase` -> `Semantic` -> `Privacy` -> `Gemini` / `DB` | `embedTopic(topic)` (kiểm cache hoặc gọi Gemini & cập nhật cache an toàn) | Sync / Reply |
| 31 | `UseCase` -> `UseCase` | Hòa trộn `0.5*Lex_norm + 0.5*Sem_norm` hoặc hạ cấp `LEXICAL_BM25` | Self-Call |
| 32..34 | `UseCase` -> `Intel` -> `API` -> `Student` | Gắn nhãn `Gợi ý tham khảo`, `SELF_DECLARED`, `RetrievalProvenance` & trả JSON | Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[type == 'topics']` | Thông điệp 4 | Từ chối gợi ý giảng viên (`SUPERVISOR_RECOMMENDATION_NOT_ENABLED`, HTTP 403). |
| `[Deadline = 5000ms, i <= 20]` | Thông điệp 17, 23 | Giới hạn độ trễ tối đa và chi phí API ngoài. |
| `[HYBRID_REAL vs SEMANTIC_REAL]` | Nhánh lỗi Gemini | Bảo đảm trung thực `AI_SUGGESTED`: không bao giờ mạo danh BM25 là kết quả AI ngữ nghĩa. |

---

### 3.19. Sơ đồ `SEQ-03` (`SEQ-03-gale-shapley-allocation.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Trigger` | Quản trị viên / `Cron check_deadline` | `UMLActor` | Nguồn kích hoạt |
| `Entry` | `admin/allocation.php` / `cron/check_deadline.php` | `UMLLifeline` (`<<boundary>>`) | Giao diện / CLI Cron |
| `Bridge` | `RegistrationBridge` | `UMLLifeline` (`<<control>>`) | Cầu nối phân hệ Registration |
| `UseCase` | `AllocateRegistrations` | `UMLLifeline` (`<<control>>`) | Điều phối dữ liệu & transaction |
| `AcadGW` | `AcademicGateway` | `UMLLifeline` (`<<control>>`) | Đọc đợt, GPA, quota từ `Academic` |
| `RegRepo` | `RegistrationRepository` | `UMLLifeline` (`<<entity>>`) | Đọc/ghi `registrations` |
| `Matcher` | `GaleShapleyMatcher` | `UMLLifeline` (`<<control>>`) | Thuật toán DA thuần PHP |
| `DB` | `MySQL (registrations / round)` | `UMLLifeline` (`<<database>>`) | Lưu trữ chuẩn tắc |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Kiểm tra đợt mở | Trả lỗi nếu không có đợt `open`, ngược lại thu thập đơn `pending` |
| 2 | `loop` | Từng đơn `pending` | Lấy GPA SV và gom vào `studentPrefs` / `lecturerCandidates` |
| 3 | `loop` | Từng giảng viên | Sắp xếp ưu tiên (GPA DESC, FIFO) và tính `availableQuota` |
| 4 | `alt` | Chốt kết quả | `Preview (Non-Authoritative)` vs `Authoritative Commit (Transaction FOR UPDATE)` |
| 5 | `loop` (lồng) | Từng cặp trúng tuyển | Duyệt đơn trúng tuyển và hủy toàn bộ đơn `pending` còn lại của SV (`INV-REG-07`) |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..3 | `Trigger` -> `Entry` -> `Bridge` -> `UseCase` | Kích hoạt -> `runAutoAllocation(confirmCommit)` -> `execute()` | Synchronous |
| 4..7 | `UseCase` <-> `AcadGW` <-> `DB` | `isRegistrationRoundOpen()` -> `true / false` | Sync / Reply |
| 8 | `UseCase` --> `Entry` --> `Trigger` | Nhánh đợt đóng: trả thông báo từ chối | Reply |
| 9..12 | `UseCase` <-> `RegRepo` <-> `DB` | `findAllPending()` -> `Registration[]` | Sync / Reply |
| 13..15 | `UseCase` <-> `AcadGW` | Vòng lặp `studentGpa(studentId)` & dựng `studentPrefs` | Sync / Reply |
| 16..20 | `UseCase` <-> `AcadGW` / `RegRepo` | Sắp xếp `lecturerPrefs`, gọi `lecturerMaxQuota()` & `countApprovedStudentsByLecturerId()` | Sync / Reply |
| 21..23 | `UseCase` <-> `Matcher` | `match(studentPrefs, lecturerPrefs, lecturerQuotas)` -> `precalculateRanks()` -> `studentMatches` | Sync / Reply |
| 24..26 | `UseCase` --> `Bridge` --> `Entry` --> `Trigger` | Nhánh Preview: trả phương án dự thảo không ghi CSDL | Reply |
| 27..34 | `UseCase` <-> `RegRepo` <-> `DB` | Nhánh Commit: `BEGIN TRANSACTION` -> cập nhật `approved` & `rejected (INV-REG-07)` -> ghi `audit_logs` & `COMMIT` | Sync / Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[registration_rounds.status == 'open']` | Thông điệp 5 | Bắt buộc đợt phải mở để chạy phân bổ. |
| `[Preview vs Authoritative Commit]` | Thông điệp 24..27 | `GaleShapleyMatcher` chỉ đề xuất (`NON-AUTHORITATIVE`); chỉ Transaction có `FOR UPDATE` mới tạo dữ liệu `SCHOOL_AUTHORITATIVE`. |

---

### 3.20. Sơ đồ `SEQ-04` (`SEQ-04-b2b-letter-qr-onboarding.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Admin` | Quản trị viên (`admin`) | `UMLActor` | Duyệt & phát hành giấy giới thiệu |
| `PublicVerifier` | Người tra cứu công khai | `UMLActor` | Tra cứu `verify-letter.php` |
| `Enterprise` | Doanh nghiệp (`enterprise`) | `UMLActor` | Quét QR tiếp nhận sinh viên |
| `LetterUI` | `admin/manage-letters.php` & `verify-letter.php` | `UMLLifeline` (`<<boundary>>`) | Giao diện phát hành & tra cứu |
| `QrUI` | `verify_qr.php` & `api/onboard_student.php` | `UMLLifeline` (`<<boundary>>`) | Giao diện & API tiếp nhận QR |
| `Csrf` | `CsrfManager` | `UMLLifeline` (`<<control>>`) | Xác thực CSRF |
| `RegBridge` | `RegistrationBridge` & `ManageIntroductionLetters` | `UMLLifeline` (`<<control>>`) | Quản lý vòng đời giấy giới thiệu |
| `CryptoRef` | `DocumentVerificationReference` & `LocalQRGenerator` | `UMLLifeline` (`<<control>>`) | Phân tách miền SHA-256 & QR offline |
| `DocGen` | `DocumentGeneratorService` | `UMLLifeline` (`<<control>>`) | Sinh PDF Acceptance Form |
| `DB` | `MySQL (introduction_letters)` | `UMLLifeline` (`<<database>>`) | Bảng lưu giấy giới thiệu |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `group Pha 1` + `loop` | Phát hành hàng loạt | Kiểm tra CSRF và cấp `qr_token` (32 hex) cho từng thư |
| 2 | `group Pha 2` + `alt` | Tra cứu công khai | Kiểm định token SHA-256 phân tách miền, cấm truyền `id`/`hash` |
| 3 | `group Pha 3` + `opt` | QR Onboarding | Xác nhận tiếp nhận và sinh PDF Acceptance Form (bọc `try-catch` cô lập lỗi PDF) |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..3 | `Admin` -> `LetterUI` <-> `Csrf` | `POST batch_issue` -> `validateToken()` -> `valid` | Sync / Reply |
| 4..7 | `LetterUI` <-> `RegBridge` <-> `DB` | `issueIntroductionLetter(letterId, batchNumber)` -> `UPDATE status='issued', qr_token` | Sync / Reply |
| 8..10 | `LetterUI` <-> `CryptoRef` -> `Admin` | Sinh QR offline & `publicToken()` -> Trả JSON `{success, batch, count}` | Sync / Reply |
| 11..13 | `PublicVerifier` -> `LetterUI` <-> `CryptoRef` | `GET /verify-letter.php?token=...` -> `validPublicToken(token)` | Sync / Reply |
| 14..17 | `LetterUI` <-> `DB` -> `PublicVerifier` | Trả 400 nếu sai/dư tham số, hoặc truy vấn `SHA2(CONCAT(DOMAIN, qr_token), 256)` trả `ISSUED / NOT_VERIFIED` | Sync / Reply |
| 18..21 | `Enterprise` -> `QrUI` <-> `DB` -> `Enterprise` | `GET /verify_qr.php?token=...` -> Hiển thị thẻ xác nhận tiếp nhận | Sync / Reply |
| 22..26 | `Enterprise` -> `QrUI` <-> `RegBridge` <-> `DB` | `POST /api/onboard_student.php` -> `onboardInternshipStudentViaQr` -> `onboarded_status='onboarded'` | Sync / Reply |
| 27..29 | `QrUI` <-> `DocGen` -> `Enterprise` | `generateAcceptanceForm(letter_id)` -> Trả JSON thành công | Sync / Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[validPublicToken(token) && !isset(id, hash)]` | Pha 2 (`verify-letter.php`) | Bảo vệ Zero-PII và chống IDOR bằng domain separation (`Smart-Thesis:letter-public:v1:`); `Blockchain: NOT_APPLICABLE`. |
| `[status == 'issued' && onboarded_status == 'pending']` | Pha 3 (`onboard_student.php`) | Ngăn onboarding trùng lặp hoặc đối với thư đã hủy/báo mất. |

---

### 3.21. Sơ đồ `SEQ-05` (`SEQ-05-csp-schedule-dean-approval.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Admin`, `Dean` | Quản trị viên (`admin`), Trưởng khoa (`dean`) | `UMLActor` | Khởi chạy CSP & phê duyệt lịch |
| `AutoAPI` | `api/defense/auto_schedule.php` | `UMLLifeline` (`<<boundary>>`) | API lập lịch tự động |
| `DeanUI` | `dean/manage_schedules.php` | `UMLLifeline` (`<<boundary>>`) | Cổng duyệt lịch của Trưởng khoa |
| `Bridge` | `DefenseBridge` | `UMLLifeline` (`<<control>>`) | Cầu nối module Defense |
| `BatchUC` | `BatchAutoSchedule` & `PersistScheduledDefenses` | `UMLLifeline` (`<<control>>`) | Điều phối lập lịch & lưu nháp |
| `Planner` | `CspSchedulePlanner` | `UMLLifeline` (`<<control>>`) | Bộ lập lịch ràng buộc CSP |
| `ApproveUC` | `ApproveDefenseResolution` & `ApprovalTokenGen` | `UMLLifeline` (`<<control>>`) | Sinh Dean Approval Token |
| `DB` | `MySQL (defenses / councils)` | `UMLLifeline` (`<<database>>`) | Lưu trữ & advisory lock |
| `Notif` | `DefenseService` | `UMLLifeline` (`<<control>>`) | Gửi thông báo đa kênh |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Pha 1 (Advisory Lock) | Trả lỗi `Hệ thống đang bận` nếu không chiếm được `DEFENSE_SCHEDULE_LOCK` |
| 2 | `opt` | Pha 2 (Thông báo) | Gửi thông báo sau khi đã commit transaction phê duyệt (cô lập lỗi mail) |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..4 | `Admin` -> `AutoAPI` -> `Bridge` -> `BatchUC` | `POST auto_schedule.php` -> Kiểm tra role/CSRF -> `batchAutoSchedule()` -> `execute()` | Synchronous |
| 5..7 | `BatchUC` <-> `DB` | `acquireLock(DEFENSE_SCHEDULE_LOCK, 15s)` -> `lockAcquired` (hoặc trả lỗi bận) | Sync / Reply |
| 8..10 | `BatchUC` <-> `Planner` | `autoSchedule(regIds, lecturerIds, rooms, config)` -> `scheduledItems[] + unscheduled[]` | Sync / Reply |
| 11..15 | `BatchUC` <-> `DB` -> `Bridge` -> `AutoAPI` -> `Admin` | Lưu `defenses (dean_approval_status='pending')`, `releaseLock()` & trả JSON | Sync / Reply |
| 16..19 | `Dean` -> `DeanUI` -> `Bridge` -> `ApproveUC` | `POST manage_schedules.php (approve)` -> `approveDefenseResolution()` -> `execute()` | Synchronous |
| 20..23 | `ApproveUC` -> `ApproveUC` <-> `DB` | Kiểm tra `role == 'dean'` -> `findSessionById()` | Sync / Reply |
| 24..26 | `ApproveUC` -> `ApproveUC` <-> `DB` | Sinh `dean_signature_token` -> `UPDATE dean_approval_status='approved'` & `COMMIT` | Sync / Reply |
| 27..30 | `ApproveUC` <-> `Notif` -> `Bridge` -> `DeanUI` -> `Dean` | `DefenseService::sendNotifications()` -> Trả kết quả phê duyệt | Sync / Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[lockAcquired == true]` | Thông điệp 6..8 | Chống xung đột lịch khi nhiều quản trị viên bấm lập lịch cùng lúc. |
| `[role == 'dean']` | Thông điệp 20 | **Bất biến `INV-DEF-05`:** Chỉ `dean` được ký duyệt `dean_signature_token`. |

---

### 3.22. Sơ đồ `SEQ-06` (`SEQ-06-unified-grading-and-lock.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Lecturer`, `Dean` | Giảng viên/Hội đồng (`lecturer`), Trưởng khoa/Quản trị (`dean/admin`) | `UMLActor` | Người chấm & người chốt/mở khóa |
| `UI` | `UnifiedGradingController` & `UnifiedGradingForm` | `UMLLifeline` (`<<boundary>>`) | Giao diện & điều khiển biểu mẫu |
| `Workflow` | `UnifiedGradingWorkflow` | `UMLLifeline` (`<<control>>`) | Quản lý `view`, `execute`, `deny`, `export` |
| `Contract` | `GradingPolicyResolver` & `UnifiedGradingContract` | `UMLLifeline` (`<<control>>`) | Băm `Contract::fingerprint` |
| `Repo` | `UnifiedGradingRepository` | `UMLLifeline` (`<<entity>>`) | Đọc lịch sử & ghi bản ghi nháp |
| `LockUC` | `FinalizeGrade` / `ApproveGradeUnlock` | `UMLLifeline` (`<<control>>`) | Chốt sổ và mở khóa điểm |
| `DB` | `MySQL (academic_assessment_records / grades / registrations)` | `UMLLifeline` (`<<database>>`) | Giao dịch `FOR UPDATE` |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` (6 nhánh kiểm tra) | Pha 2 (`execute`) | Lần lượt chặn `LOCKED_RECORD_DENIED`, `SCOPE_CHANGED`, xử lý `IDEMPOTENT_REPLAY` / `REPLAY_CONFLICT`, `VERSION_CONFLICT`, `REBIND_REQUIRED`, hoặc ghi `DRAFT_SAVED` |
| 2 | `opt` | Pha 3 (Mở khóa) | Mở khóa tạm thời có audit khi có yêu cầu hợp lệ |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..6 | `Lecturer` -> `UI` -> `Workflow` -> `DB` <-> `Repo` | `GET grading_form.php` -> `view(R, L)` -> `SELECT FOR UPDATE` | Sync / Reply |
| 7..12 | `Workflow` <-> `Contract` / `Repo` -> `UI` -> `Lecturer` | Tính `fingerprint()`, đọc `history()`, `COMMIT`, trả `ViewDTO (DRAFT/LOCKED)` | Sync / Reply |
| 13..18 | `Lecturer` -> `UI` -> `Workflow` -> `DB` <-> `Repo` | `POST save_draft` -> `execute(R, L, 'save_draft', input)` -> `context(lock=true)` | Sync / Reply |
| 19..26 | `Workflow` -> `Repo` / `DB` -> `UI` -> `Lecturer` | Kiểm tra khóa, binding, `request_hash`, `record_version`, `rebind`, `append()` & `audit()` | Sync / Reply |
| 27..30 | `Dean` -> `LockUC` <-> `DB` -> `Dean` | `FinalizeGrade::execute()` -> `UPDATE grading_status='finalized'` | Sync / Reply |
| 31..34 | `Dean` -> `LockUC` <-> `DB` -> `Dean` | `ApproveGradeUnlock::execute()` -> `GradeRecord::unlock()` | Sync / Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[ctx['locked'] == true]` | Thông điệp 19 | **Bất biến `INV-EVA-04`:** Chặn ghi đè bản ghi đã khóa (`LOCKED_RECORD_DENIED`). |
| `[hash_equals(ctx['binding'], input['binding'])]` | Nhánh kiểm tra binding | Phát hiện `SCOPE_CHANGED` hoặc `REBIND_REQUIRED` khi giảng viên/hội đồng thay đổi phân công. |
| `[request_hash & payload_hash match]` | Nhánh idempotency | Chống ghi đúp khi mạng chậm (`IDEMPOTENT_REPLAY`) hoặc phát hiện giả mạo gói gửi lại (`REPLAY_CONFLICT`). |

---

### 3.23. Sơ đồ `SEQ-07` (`SEQ-07-trust-issue-tsa-merkle-sepolia.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Admin` | Trưởng khoa / Quản trị viên | `UMLActor` | Kích hoạt hoàn tất hoặc chạy CLI |
| `CoreHook` | `CompleteProjectEvaluation` / `PostFinalizationTrustAdapter` | `UMLLifeline` (`<<control>>`) | Điểm nối sau chốt Core |
| `TrustSvc` | `TrustBridge` & `FinalizeTrustIssuanceService` | `UMLLifeline` (`<<control>>`) | Điều phối phát hành & TSA |
| `FactReader` | `SqlFinalizedAcademicFactReader` | `UMLLifeline` (`<<entity>>`) | Cổng đọc sự kiện đã chốt (`Read-Only`) |
| `IssueUC` | `IssueCredential` (RFC 8785 + Ed25519) | `UMLLifeline` (`<<control>>`) | Chuẩn hóa & ký số |
| `TsaUC` | `TimestampCredential` & `OpenSslRfc3161Provider` | `UMLLifeline` (`<<control>>`) | Đóng dấu thời gian `proc_open` |
| `TsaRepo` | `SqlTsaRecordRepository` (`tsa_records`) | `UMLLifeline` (`<<entity>>`) | Lưu chứng cứ TSA |
| `FreeTSA` | `FreeTSA Server (RFC 3161)` | `UMLLifeline` (`<<external>>`) | Máy chủ dấu thời gian ngoài |
| `CLIWorker` | `CLI: anchor_finalized.php` & `AnchorFinalizedFacts` | `UMLLifeline` (`<<control>>`) | Worker CLI (1..5 records/batch) |
| `MerkleSvc` | `MerkleBatchService` & `FileAnchorEvidenceRepo` | `UMLLifeline` (`<<control>>`) | Dựng cây Merkle & lưu cục bộ |
| `ChainAdapter` | `SepoliaBlockchainAdapter` & `NodeSepoliaClient` | `UMLLifeline` (`<<control>>`) | Giao tiếp EVM JSON-RPC |
| `Sepolia` | `AcademicAnchor.sol (Ethereum Sepolia)` | `UMLLifeline` (`<<external>>`) | Hợp đồng thông minh |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Kiểm tra Core Fact | Trả `NOT_ELIGIBLE_FOR_ISSUANCE` nếu chưa chốt, hoặc ký Ed25519 |
| 2 | `opt` + `alt` | Đóng dấu TSA | Gửi `.tsq` tới FreeTSA; cô lập lỗi timeout để không hủy chữ ký Ed25519 |
| 3 | `alt` | Pha B (Neo Sepolia) | Ghi `VERIFIED_ON_CHAIN` hoặc giữ `ANCHOR_FAILED` / `LOCAL_ONLY` |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..5 | `Admin` -> `CoreHook` -> `TrustSvc` <-> `TsaRepo` | `CompleteProjectEvaluation` -> `finalizeTrustIssuance()` -> `acquireLock()` | Sync / Reply |
| 6..12 | `TrustSvc` -> `IssueUC` <-> `FactReader` -> `TrustSvc` | `findEligibleFact()` -> `Rfc8785Canonicalizer` -> `Ed25519::sign()` -> `ISSUED` | Sync / Reply |
| 13..20 | `TrustSvc` -> `TsaUC` <-> `FreeTSA` -> `TsaRepo` -> `CoreHook` | `openssl ts -query` -> HTTP POST `.tsr` -> `openssl ts -verify` -> lưu `tsa_records` | Sync / Reply |
| 21..25 | `Admin` -> `CLIWorker` <-> `FactReader` <-> `MerkleSvc` | Chạy `anchor_finalized.php` (`PHP_SAPI === 'cli'`) -> `buildFinalizedFacts()` -> `saveBatch(LOCAL_ONLY)` | Sync / Reply |
| 26..30 | `CLIWorker` -> `ChainAdapter` <-> `Sepolia` -> `MerkleSvc` -> `Admin` | `anchorRoot(bytes32 root, batchId, count)` -> cập nhật `VERIFIED_ON_CHAIN` / `ANCHOR_FAILED` | Sync / Reply |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[fact !== null]` | Thông điệp 8 | `VERIFICATION_ONLY`: Từ chối phát hành nếu dữ liệu Core chưa hoàn tất. |
| `[PHP_SAPI === 'cli' && 1 <= count <= 5]` | Thông điệp 22 | `SepoliaBlockchainAdapter` chặn gọi ghi chuỗi trực tiếp từ Web HTTP. |
| `[Zero-PII On-Chain]` | Thông điệp 27 | Chỉ gửi `bytes32 root`, `batchId`, `recordCount` lên `AcademicAnchor.sol`. |

---

### 3.24. Sơ đồ `SEQ-08` (`SEQ-08-public-verify-portable-proof.puml`)

#### a. Mục lục đối tượng / tác nhân / đường đời (Lifelines)
| Mã Lifeline | Tên hiển thị | Loại phần tử StarUML | Ghi chú |
|---|---|---|---|
| `Verifier` | Người tra cứu công khai (`Public Verifier`) | `UMLActor` | Nhà tuyển dụng / kiểm định |
| `Browser` | Trình duyệt Web (WebCrypto SHA-256) | `UMLLifeline` (`<<boundary>>`) | Tự đối chiếu hash phía client |
| `PublicEndpoint` | `verify-academic-credential.php` | `UMLLifeline` (`<<boundary>>`) | Cổng tra cứu công khai |
| `CredBridge` | `AcademicCredentialBridge` | `UMLLifeline` (`<<control>>`) | Đọc chứng nhận theo token |
| `TrustBridge` | `TrustBridge` | `UMLLifeline` (`<<control>>`) | Điều phối xác minh & xuất JSON |
| `FactReader` | `SqlPublicCredentialFactReader` & `SqlIssuedAcademicCredentialFactReader` | `UMLLifeline` (`<<entity>>`) | Ánh xạ token -> `credentialRef` |
| `VerifyUC` | `VerifyFinalizedFactProof` & `VerifyAcademicProof` | `UMLLifeline` (`<<control>>`) | Kiểm chứng Merkle & JSON bundle |
| `EvidenceRepo` | `FileAnchorEvidenceRepository` | `UMLLifeline` (`<<entity>>`) | Tải Merkle proof & canonical payload |
| `ChainAdapter` | `SepoliaBlockchainAdapter` | `UMLLifeline` (`<<control>>`) | Đọc đối chiếu bằng chứng trên chuỗi |
| `Sepolia` | `AcademicAnchor.sol (Ethereum Sepolia)` | `UMLLifeline` (`<<external>>`) | Đọc trạng thái neo (`Read-Only`) |

#### b. Danh sách quan hệ & khung kết hợp
| STT | Khung / Quan hệ | Phạm vi | Mô tả |
|---|---|---|---|
| 1 | `alt` | Kiểm tra token | HTTP 404 nếu không tìm thấy, hoặc tiếp tục xác minh Trust |
| 2 | `opt` | Tải gói bằng chứng | Xuất `SmartThesis-Portable-Proof-V1` nếu đã `CHAIN_ANCHOR_VERIFIED` |
| 3 | `alt` | Định dạng phản hồi | Trả tệp `.json` tải về (`?download=proof`) hoặc HTML kèm WebCrypto verify |

#### c. Danh sách thông điệp (theo `autonumber`)
| STT | Nguồn -> Đích | Tên thông điệp | Kiểu |
|---|---|---|---|
| 1..4 | `Verifier` -> `Browser` -> `PublicEndpoint` <-> `CredBridge` | `GET /verify-academic-credential.php?token=...` -> `publicVerify(token)` | Sync / Reply |
| 5 | `PublicEndpoint` --> `Browser` --> `Verifier` | HTTP 404 (nếu token không hợp lệ) | Reply |
| 6..12 | `PublicEndpoint` -> `TrustBridge` <-> `FactReader` -> `VerifyUC` <-> `EvidenceRepo` | `verifyPublicCredential(token)` -> `resolve()` -> `loadFactProof()` & `MerkleProof::verify()` | Sync / Reply |
| 13..18 | `VerifyUC` -> `ChainAdapter` <-> `Sepolia` -> `TrustBridge` -> `PublicEndpoint` | `evidence(rootHash)` -> `verify(...)` -> Trả trạng thái `CHAIN_ANCHOR_VERIFIED` | Sync / Reply |
| 19..22 | `PublicEndpoint` <-> `TrustBridge` <-> `VerifyUC` | `exportPublicPortableProof(token)` -> `exportBundle(credentialRef)` | Sync / Reply |
| 23..26 | `PublicEndpoint` -> `Browser` -> `Browser` -> `Verifier` | Trả JSON hoặc HTML + thực thi `crypto.subtle.digest('SHA-256', canonical_payload_json)` | Reply / Self-Call |

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Điều kiện canh gác `[...]` | Điểm áp dụng | Chú thích ranh giới bất biến |
|---|---|---|
| `[chain == 'CHAIN_ANCHOR_VERIFIED']` | Thông điệp 19 | Chỉ xuất gói di động khi gốc Merkle đã được xác nhận neo trên Sepolia. |
| `[Zero-PII Notice]` | Thông điệp 21, 25 | `SmartThesis-Portable-Proof-V1` không chứa họ tên, MSSV hay ID nội bộ; trình duyệt tự kiểm chứng SHA-256 độc lập máy chủ. |

---

### 3.25. Sơ đồ `STM-01` (`STM-01-topic-lifecycle.puml`)

#### a. Mục lục trạng thái (States) & vùng (Regions)
| Vùng / Thực thể | Mã trạng thái | Tên & Giá trị CSDL (`schema_canon_v3.sql`) | Ghi chú |
|---|---|---|---|
| Vùng 1 (`topics`) | `PendingApproval` | Chờ thẩm định (`approval_status = 'pending'`) | Khởi tạo từ `CreateTopic` / `ProposeTopic` |
| Vùng 1 (`topics`) | `ApprovedOpen` | Đã duyệt & Mở đăng ký (`approval_status = 'approved'`, `status = 'open'`) | Sẵn sàng nhận sinh viên |
| Vùng 1 (`topics`) | `ApprovedClosed` | Đã duyệt & Đóng slots (`approval_status = 'approved'`, `status = 'closed'`) | Đủ `max_slots` hoặc đề tài nhánh Clone |
| Vùng 1 (`topics`) | `Rejected` | Bị từ chối (`approval_status = 'rejected'`) | Kèm `rejection_reason` |
| Vùng 1 (`topics`) | `SoftDeleted` | Đã xóa mềm (`is_deleted = 1`, `deleted_at != NULL`) | Chỉ xóa khi không còn ĐK hoạt động |
| Vùng 2 (`topic_change_requests`) | `ChangePending` | Chờ GVHD duyệt (`status = 'pending'`) | Khởi tạo từ `RequestTopicChange` |
| Vùng 2 (`topic_change_requests`) | `ChangeApproved` | Đã chấp thuận & Clone nhánh (`status = 'approved'`) | Sinh nhánh `topics` mới `closed` |
| Vùng 2 (`topic_change_requests`) | `ChangeRejected` | Đã từ chối (`status = 'rejected'`) | Giữ nguyên đề tài cũ |

#### b. Danh sách quan hệ chuyển trạng thái (Transitions)
| STT | Trạng thái nguồn | Trạng thái đích | Sự kiện kích hoạt |
|---|---|---|---|
| 1 | `[*]` | `PendingApproval` | `CreateTopic` / `ProposeTopic` |
| 2 | `PendingApproval` | `ApprovedOpen` | `ApproveTopic` |
| 3 | `PendingApproval` | `Rejected` | `RejectTopic` |
| 4 | `ApprovedOpen` | `ApprovedClosed` | Đủ `max_slots` hoặc hết đợt |
| 5 | `ApprovedClosed` | `ApprovedOpen` | Mở lại slots / điều chỉnh quota |
| 6 | `PendingApproval` / `ApprovedOpen` | `SoftDeleted` | `DeleteTopic` |
| 7 | `[*]` -> `ChangePending` -> `ChangeApproved` / `ChangeRejected` | `[*]` | `RequestTopicChange` -> `ApproveTopicChange` / `RejectTopicChange` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (là sơ đồ máy trạng thái).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Chuyển tiếp | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `PendingApproval -> ApprovedOpen` | `[Actor là Dean/Admin & kiểm tra hợp lệ]` | `SCHOOL_AUTHORITATIVE`: Chỉ đề tài đã duyệt mới qua được cổng `AuthorizedTopicCandidateSourceInterface`. |
| `ApprovedOpen -> SoftDeleted` | `[Chưa có registration active]` | Ngăn xóa mồ côi hồ sơ sinh viên đang thực hiện. |
| `ChangePending -> ChangeApproved` | `[Actor = registrations.lecturer_id]` | Cơ chế Clone Branching tạo đề tài mới `closed` để bảo toàn đề tài gốc. |

---

### 3.26. Sơ đồ `STM-02` (`STM-02-registration-and-allocation.puml`)

#### a. Mục lục trạng thái (States) & vùng (Regions)
| Vùng / Thực thể | Mã trạng thái | Tên & Giá trị CSDL (`registrations.status` / `cancel_requests.status`) |
|---|---|---|
| Vùng 1 (`registrations`) | `Pending` | Chờ xét duyệt / Phân bổ (`status = 'pending'`) |
| Vùng 1 (`registrations`) | `Approved` | Đã phê duyệt (`status = 'approved'`) |
| Vùng 1 (`registrations`) | `Rejected` | Từ chối / Bị triệt tiêu (`status = 'rejected'`) |
| Vùng 1 (`registrations`) | `InProgress` | Đang thực hiện đề tài (`status = 'in_progress'`) |
| Vùng 1 (`registrations`) | `Cancelled` | Đã hủy đăng ký (`status = 'cancelled'`) |
| Vùng 1 (`registrations`) | `Completed` | Đã hoàn thành (`status = 'completed'`) |
| Vùng 2 (`cancel_requests`) | `CancelPending`, `CancelApproved`, `CancelRejected` | `status IN ('pending','approved','rejected')` |

#### b. Danh sách quan hệ chuyển trạng thái
| STT | Trạng thái nguồn | Trạng thái đích | Sự kiện kích hoạt |
|---|---|---|---|
| 1 | `[*]` | `Pending` | `RegisterTopic` |
| 2 | `Pending` | `Approved` | `ApproveRegistration` hoặc `AllocateRegistrations` |
| 3 | `Pending` | `Rejected` | `RejectRegistration` hoặc tự động triệt tiêu (`INV-REG-07`) |
| 4 | `Approved` | `InProgress` | `RecordProjectStart` / `ReviewOutline(approve)` |
| 5 | `Approved` / `InProgress` | `Cancelled` | `ApproveCancellation` |
| 6 | `InProgress` | `Completed` | `CompleteProjectEvaluation` |
| 7 | `[*]` -> `CancelPending` -> `CancelApproved` / `CancelRejected` | `[*]` | `RequestCancellation` -> `ApproveCancellation` / `RejectCancellation` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-03`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Chuyển tiếp | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `[*] -> Pending` | `[Đợt mở & đạt EligibilityChecker]` | Không nhận đăng ký nếu sinh viên trượt GPA/tín chỉ mà chưa có ngoại lệ. |
| `Pending -> Approved` | `[Còn slot & quota GV; commit FOR UPDATE]` | `INV-REG-07`: Khi một đơn thành `approved`, mọi đơn `pending` khác của SV lập tức sang `rejected`. |
| `InProgress -> Completed` | `[grading_status='finalized' & appeal rỗng & post_defense_status IN ('not_required','verified')]` | Điều kiện tiên quyết để phản chiếu E-Profile và phát hành Trust. |

---

### 3.27. Sơ đồ `STM-03` (`STM-03-submission-and-review.puml`)

#### a. Mục lục trạng thái (States) & vùng (Regions)
| Vùng / Thực thể | Mã trạng thái | Tên & Giá trị CSDL |
|---|---|---|
| Vùng 1 (`submissions` & `registrations`) | `OutlineNone`, `SubPending`, `SubApproved`, `SubRejected` | `outline_status` / `final_submission_status` & `submissions.status` (`pending`, `approved`, `rejected`) |
| Vùng 1 (Composite `PlagiarismScan`) | `ScanPending`, `Scanning`, `ScanCompleted`, `ScanFailed` | `submissions.plagiarism_status` (`pending`, `scanning`, `completed`, `failed`) |
| Vùng 2 (`weekly_reports`) | `WeeklyPending`, `WeeklyRevision`, `WeeklyApproved` | `weekly_reports.status` (`pending`, `revision_required`, `approved`) |

#### b. Danh sách quan hệ chuyển trạng thái
| STT | Trạng thái nguồn | Trạng thái đích | Sự kiện kích hoạt |
|---|---|---|---|
| 1 | `OutlineNone` | `SubPending` | `SubmitOutline` / `SubmitFinalThesis` |
| 2 | `SubPending` | `PlagiarismScan` | Kích hoạt quét tùy chọn (`OutlineIntegrityScan` / `scan_code`) |
| 3 | `SubPending` | `SubApproved` | `ReviewOutline(approve)` / `ReviewFinalThesis(approve)` |
| 4 | `SubPending` | `SubRejected` | `ReviewOutline(reject)` / `ReviewFinalThesis(reject)` |
| 5 | `SubRejected` | `SubPending` | Sinh viên chỉnh sửa & nộp lại phiên bản mới |
| 6 | `[*]` -> `WeeklyPending` | `WeeklyApproved` / `WeeklyRevision` -> `WeeklyPending` | `SubmitWeeklyReport` -> `ReviewWeeklyReport` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự.

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Chuyển tiếp | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `OutlineNone -> SubPending` | `[!checkDefensePhaseLock() & tệp hợp lệ]` | Ngăn nộp/thay đổi đề cương sau khi khóa giai đoạn bảo vệ. |
| `SubPending -> SubRejected` | `[Bắt buộc rejection_reason]` | Đảm bảo minh bạch phản hồi chỉnh sửa. |
| `PlagiarismScan` | `[Cô lập lỗi scanner]` | `AI_ADVISORY`: Nếu quét đạo văn/mã lỗi (`failed`), không làm mất bài nộp hợp lệ trong `submissions`. |

---

### 3.28. Sơ đồ `STM-04` (`STM-04-grade-lock-and-appeal.puml`)

#### a. Mục lục trạng thái (States) & vùng (Regions)
| Vùng / Thực thể | Mã trạng thái | Tên & Giá trị CSDL / Domain |
|---|---|---|
| Vùng 1 (`UnifiedGradingWorkflow` & `grading_status`) | `DraftPending` (gồm `BindingMatch` & `RebindRequired`) | `workflow_state = 'DRAFT'`, `registrations.grading_status = 'pending'` |
| Vùng 1 | `Flagged` | `registrations.grading_status = 'flagged'` |
| Vùng 1 | `Locked` | `workflow_state = 'LOCKED'`, `registrations.grading_status = 'finalized'` |
| Vùng 2 (`grade_appeals`) | `AppealPending`, `AppealApproved`, `AppealRejected` | `grade_appeals.status IN ('pending','approved','rejected')` |
| Vùng 2 (`post_defense_status`) | `NotRequired`, `PostPending`, `PostSubmitted`, `PostVerified` | `registrations.post_defense_status IN ('not_required','pending','submitted','verified')` |

#### b. Danh sách quan hệ chuyển trạng thái
| STT | Trạng thái nguồn | Trạng thái đích | Sự kiện kích hoạt |
|---|---|---|---|
| 1 | `BindingMatch` | `RebindRequired` | Đổi `scope` / `assignment` / `policy` |
| 2 | `RebindRequired` | `BindingMatch` | `execute('rebind_draft', empty_draft)` |
| 3 | `DraftPending` | `Flagged` | Phát hiện độ lệch hội đồng `> 2.0` (`INV-EVA-03`) |
| 4 | `Flagged` | `DraftPending` | Hội đồng hội ý & chấm lại hợp lệ `<= 2.0` |
| 5 | `DraftPending` | `Locked` | `FinalizeGrade` (`INV-EVA-04`) |
| 6 | `Locked` | `DraftPending` | `ApproveGradeUnlock` |
| 7 | `AppealPending` | `AppealApproved` / `AppealRejected` | `ResolveGradeAppeal` |
| 8 | `PostPending` -> `PostSubmitted` | `PostVerified` | `SubmitPostDefenseRevision` -> `VerifyPostDefenseRevision` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-06`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Chuyển tiếp | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `DraftPending -> Flagged` | `[Độ lệch điểm thành viên hội đồng > 2.0]` | Chặn chốt điểm cho đến khi hội ý xử lý xong chênh lệch. |
| `DraftPending -> Locked` | `[Actor = Dean/Admin/Secretary & hợp lệ]` | Bất biến `INV-EVA-04`: đóng cứng ghi đè điểm trực tiếp. |
| `AppealPending -> AppealApproved` | `[Guard POLICY_PENDING tại ResolveGradeAppeal]` | Ghi nhận thực tế mã nguồn: cổng ghi phúc khảo hiện đang chặn mặc định để chờ adapter chính sách được phê duyệt. |

---

### 3.29. Sơ đồ `STM-05` (`STM-05-credential-and-letter.puml`)

#### a. Mục lục trạng thái (States) & vùng (Regions)
| Vùng / Thực thể | Mã trạng thái | Tên & Giá trị CSDL (`schema_canon_v3.sql`) |
|---|---|---|
| Vùng 1 (`academic_credentials.status`) | `NotEligible`, `Building`, `GradConfirmed`, `Issued`, `Active` | `enum('NOT_ELIGIBLE','BUILDING','GRADUATION_CONFIRMED','ISSUED','ACTIVE')` |
| Vùng 1 (Composite `AnchorSub`) | `LocalOnly`, `AnchorPending`, `VerifiedOnChain`, `AnchorFailed`, `AnchorConflict` | Trạng thái trong `FileAnchorEvidenceRepository` |
| Vùng 2 (`introduction_letters.status`) | `L_Pending`, `L_Issued`, `L_Lost`, `L_Canceled` | `enum('pending','issued','canceled','lost')` |
| Vùng 2 (`onboarded_status`) | `OB_Pending`, `OB_Onboarded` | `enum('pending','onboarded')` |

#### b. Danh sách quan hệ chuyển trạng thái
| STT | Trạng thái nguồn | Trạng thái đích | Sự kiện kích hoạt |
|---|---|---|---|
| 1 | `NotEligible` -> `Building` -> `GradConfirmed` -> `Issued` -> `Active` | Chuỗi 5 pha `CredentialLifecyclePolicy::transition()` | Các hành động `build` -> `confirm` -> `issue` -> `activate` |
| 2 | `Active` -> `LocalOnly` -> `AnchorPending` | `VerifiedOnChain` / `AnchorFailed` / `AnchorConflict` | CLI `anchor_finalized.php` (`buildFinalizedFacts()` -> `anchorRoot()`) |
| 3 | `L_Pending` -> `L_Issued` | `L_Lost` / `L_Canceled` | `issueLetter(batchNumber)` -> `reportLost()` / `cancelLetter()` |
| 4 | `OB_Pending` | `OB_Onboarded` | `onboardInternshipStudentViaQr(qr_token)` |

#### c. Danh sách thông điệp
Không áp dụng thông điệp tuần tự (xem `SEQ-04`, `SEQ-07`, `SEQ-08`).

#### d. Điều kiện canh gác và chú thích ranh giới bất biến
| Chuyển tiếp | Điều kiện canh gác `[...]` | Chú thích ranh giới bất biến |
|---|---|---|
| `NotEligible -> Building` | `[CredentialLifecyclePolicy::eligible() == true]` | Yêu cầu `status='completed'`, `grading_status='finalized'`, `final_score >= 5`, `final_submission_status='approved'`, `post_defense_status IN ('not_required','verified')`. |
| `Active -> AnchorSub` | `[PHP_SAPI === 'cli', Zero-PII]` | `VERIFICATION_ONLY`: Thất bại neo chuỗi (`ANCHOR_FAILED`) tuyệt đối không đảo ngược trạng thái `ACTIVE` của chứng nhận hay kết quả Core. |
| `OB_Pending -> OB_Onboarded` | `[introduction_letters.status == 'issued']` | Không thể tiếp nhận sinh viên nếu giấy giới thiệu đang chờ duyệt, đã hủy hoặc báo mất. |
