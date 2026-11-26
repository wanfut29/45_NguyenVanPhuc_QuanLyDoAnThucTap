# BÁO CÁO TỔNG THỂ HỆ THỐNG SMART-THESIS
## TÀI LIỆU CƠ SỞ KỸ THUẬT VÀ NGHIỆP VỤ (CẬP NHẬT ĐỒNG BỘ FINAL `2026-10-29`)
### Certified Integration Baseline: `7b7a12157558bcd3750e036fa0b859fa52c36665` (Historical Pre-M8/M9 Baseline: `0fcf01b`) | Phiên bản tài liệu: 2.0.0

> [!IMPORTANT]
> **Bản đồ Đồng bộ Số liệu Kỹ thuật (`2026-10-29` Final Reconciliation — `MC-3` / `MC-9A`):**
> - **Schema CSDL:** Bản chụp lịch sử `base003c/current_schema.sql` gồm **53 bảng**; chuẩn schema runtime đầy đủ phục vụ kiểm thử & demo (`test-artifacts/smart-thesis-testpack-01/database/schema.sql`, `SHA-256: 1687e8669337e53bfb7704a9cbd0e2c4bb54e62064a79029ceb915be9b14d710`) gồm **57 bảng** và **76 khóa ngoại (FKs)** (bổ sung 4 bảng phụ trợ có khả năng tương thích ngược: `academic_assessment_records`, `topic_offerings`, `council_members`, `councils`).
> - **Kiểm thử Tự động (`src/tests/run_all.php` + Targeted Safety):** Tổng cộng **53 suites** đăng ký trong `run_all.php` (**37 Mandatory Suites** đạt `37/37 PASS` + **16 Optional Suites** đạt `9/16 PASS, 0 FAIL, 2 BLOCKED_OPTIONAL [Qdrant offline], 5 SKIPPED_OPTIONAL [Empirical DATA-R]`) cùng **10 Targeted Safety Suites (`TGT-01`..`TGT-10`)** đạt `10/10 PASS` (tổng cộng **47/47** bộ kiểm thử bắt buộc & an toàn riêng biệt đạt `PASS`, `exit_code = 0`).
> - **Kiểm chứng Trình duyệt & Giao diện (`D3` / `DEMO-E2E-01` / `UI-ACC-01`):** Đạt **15/15 PASS** trên 6 vai trò (`admin`, `dean`, `secretary`, `lecturer`, `student`, `enterprise`) và 3 độ phân giải (`360x800`, `768x1024`, `1280x800`).
> - **Chốt chặn Chính sách Học thuật (Fail-Closed Policy Gates):** `Unified Grading = POLICY_PENDING/POLICY_AMBIGUOUS`, `BM1.3 = COUNCIL_SOURCE_UNAVAILABLE`, `MSSV = UNKNOWN` khi thiếu nguồn chính thức, `Learning Hub = OUT_OF_APPROVED_SCOPE`, `DDSS = ARCHITECTURE_SPEC_ONLY`.


---

## BẢNG TỔNG KẾT TRẠNG THÁI HỆ THỐNG (EXECUTIVE STATUS TABLE)

| Lĩnh vực kiểm tra | Trạng thái kỹ thuật | Ghi chú & Đánh giá |
|---|:---:|---|
| **Kiến trúc cốt lõi (Core Architecture)** | **FROZEN** | Ranh giới hình lục giác (Hexagonal) đóng băng; 0 vi phạm tầng. |
| **Chức năng cốt lõi (Core Functional)** | **VERIFIED** | Toàn bộ 170 endpoints & 41 bất biến đã nghiệm thu 100%. |
| **Cơ sở an toàn bảo mật (Security Baseline)** | **VERIFIED** | Phòng thủ theo chiều sâu (CSRF, XSS, IDOR, Upload limits) đạt chuẩn. |
| **Cơ sở vận hành (Operational Baseline)** | **VERIFIED** | Giám sát X-Request-ID, Liveness/Readiness, diễn tập sao lưu 53 bảng đạt. |
| **Đảm bảo chất lượng (Quality Assurance)** | **VERIFIED** | 26/26 test suites PASS, E2E Khóa luận 23/23 PASS, E2E Thực tập 22/22 PASS, Đua tranh chấp 15/15 PASS. |
| **Năng lực AI hiện tại (Current AI State)** | **PRE-M8 / LEGACY** | Dịch vụ gợi ý cũ / Offline Mock Provider; chưa triển khai nền tảng AI chuẩn. |
| **Hiện trạng Blockchain (Blockchain State)** | **NONE** | **Chưa có Blockchain**. Hiện tại chỉ sử dụng Chữ ký số RSA-2048 & Dấu thời gian RFC 3161 TSA. |
| **Điều kiện bước vào M8 (M8 AI Entry)** | **READY** | Sẵn sàng khởi động thiết kế & hiện thực hóa nền tảng AI. |
| **Điều kiện bước vào M9 (M9 Blockchain Entry)**| **READY** | Dữ liệu học vụ đã đạt tính toàn vẹn và bất biến, sẵn sàng cho nghiên cứu sổ cái. |
| **Sẵn sàng triển khai sản xuất (Production)** | **BLOCKED** | Tạm chặn do chờ xoay vòng Google OAuth Secret và xử lý nợ Google Drive. |

---

## MÔ HÌNH SẢN PHẨM 3 TẦNG (THREE-LAYER PRODUCT MODEL)

Hệ thống **Smart-Thesis** được định vị và kiến trúc theo mô hình 3 tầng lũy tiến:

```text
+-------------------------------------------------------------------------+
|                  TẦNG 3: VERIFIABLE ACADEMIC TRUST LAYER                 |
|         (Chữ ký số RSA-2048, RFC 3161 TSA -> M9: Blockchain / VC)       |
|                 Trạng thái: RSA/TSA Verified | Blockchain: NONE         |
+-------------------------------------------------------------------------+
                                     ▲
                                     │  (Bảo chứng sau quyết định thẩm quyền)
+-------------------------------------------------------------------------+
|                TẦNG 2: EVIDENCE-BASED AI DECISION SUPPORT               |
|            (Hỗ trợ ra quyết định, phân tích ngữ nghĩa, gợi ý)            |
|                  Trạng thái: READY FOR M8 IMPLEMENTATION                |
+-------------------------------------------------------------------------+
                                     ▲
                                     │  (Khuyến nghị trước quyết định thẩm quyền)
+-------------------------------------------------------------------------+
|                     TẦNG 1: ACADEMIC WORKFLOW CORE                      |
|         (Lõi nghiệp vụ học vụ, đăng ký, nộp bài, hội đồng, điểm)        |
|               Trạng thái: 100% HOÀN TẤT, XÁC MINH & ĐÓNG BĂNG           |
+-------------------------------------------------------------------------+
```

### Nguyên tắc Ranh giới Tin cậy Cốt lõi (Trust Layer Canonical Rule)
1. **Core Database / Domain Layer = Nguồn chân lý học thuật duy nhất (Authoritative Source of Truth)**. Toàn bộ các trạng thái học vụ hợp pháp của sinh viên, đề tài, hội đồng và điểm số đều do tầng này quản lý và thực thi.
2. **AI Layer (Trí tuệ nhân tạo) = Công cụ hỗ trợ ra quyết định (Decision Support)**. AI hoạt động **trước** khi quyết định thẩm quyền được đưa ra (gợi ý đề tài, xếp hạng độ phù hợp, phát hiện tương đồng). AI **TUYỆT ĐỐI KHÔNG ĐƯỢC** tự động đưa ra phán quyết học vụ thay cho con người.
3. **Blockchain / Trust Layer = Lớp bảo chứng và công khai hóa (Verifiability & Notarization)**. Tầng này hoạt động **sau** khi quyết định thẩm quyền đã được con người chốt sổ (Finalized) trong lõi CSDL, nhằm cung cấp bằng chứng chống chối bỏ, kiểm chứng văn bằng và liên thông tin cậy xuyên tổ chức.

---

# CHƯƠNG 1: TỔNG QUAN HỆ THỐNG & BÀI TOÁN NGHIỆP VỤ

## 1.1 Smart-Thesis giải quyết bài toán gì?
Tại các trường đại học khối kỹ thuật và công nghệ, quy trình quản lý đồ án/khóa luận tốt nghiệp và thực tập tốt nghiệp doanh nghiệp thường đối mặt với các vấn đề nhức nhối:
- **Phân tán và thiếu minh bạch**: Quy trình đăng ký đề tài, duyệt sinh viên, quản lý tải giảng viên và phân chia chỉ tiêu diễn ra rời rạc trên bảng tính hoặc biểu mẫu giấy, dễ dẫn đến hiện tượng vượt định mức (quota), thiên vị hoặc tranh chấp chỉ tiêu.
- **Rủi ro rò rỉ dữ liệu và xung đột tài nguyên**: Khi hàng ngàn sinh viên cùng nộp bài hoặc nhiều hội đồng bảo vệ cùng diễn ra, hệ thống phần mềm cũ thường xuyên gặp lỗi tranh chấp phòng thi, trùng giờ giảng viên, mất mát tài liệu hoặc lỗi ghi đè dữ liệu điểm số.
- **Gian lận học thuật & thiếu toàn vẹn**: Thiếu cơ chế kiểm soát mã nguồn nộp, nguy cơ sao chép đồ án giữa các khóa và không có bằng chứng chứng minh tính nguyên gốc của sản phẩm tại thời điểm nộp.
- **Mối liên kết lỏng lẻo với Doanh nghiệp (B2B)**: Việc đánh giá sinh viên thực tập tại doanh nghiệp thường làm qua giấy tờ đóng dấu mộc gửi bưu điện, tốn thời gian, dễ làm giả phiếu điểm và không có cơ chế xác minh danh tính người hướng dẫn tại doanh nghiệp.

**Smart-Thesis ra đời như một Nền tảng Quản lý Toàn diện Vòng đời Khóa luận & Thực tập Tốt nghiệp (Academic Thesis & Internship Management Platform)**, số hóa khép kín 100% từ khâu lập cấu hình đợt đào tạo, phê duyệt đề tài, đăng ký phân bổ đề tài, theo dõi tiến độ tuần, nộp hồ sơ khóa luận, lập lịch hội đồng chống xung đột, chốt sổ điểm số bất biến, cho đến kênh hợp tác thực tập doanh nghiệp có chứng thực bằng chữ ký số.

## 1.2 Phạm vi nghiệp vụ của hệ thống
Hệ thống vận hành song song hai luồng quy trình nghiệp vụ cốt lõi:
1. **Luồng Khóa luận Tốt nghiệp (Thesis Workflow)**: Áp dụng cho sinh viên đủ điều kiện học vụ làm đồ án/khóa luận tại trường dưới sự hướng dẫn của Giảng viên biên chế, bảo vệ trước Hội đồng chấm khóa luận gồm các nhà khoa học.
2. **Luồng Thực tập Doanh nghiệp (Internship / B2B Workflow)**: Áp dụng cho sinh viên thực hiện học phần thực tập tốt nghiệp tại các doanh nghiệp đối tác, nhận Giấy giới thiệu có mã QR bảo mật, làm việc dưới sự giám sát của Mentor doanh nghiệp và được doanh nghiệp đánh giá năng lực bằng chữ ký số RSA-2048.

---

# CHƯƠNG 2: MÔ HÌNH TÁC TỬ & PHÂN QUYỀN (ACTOR MODEL)

Hệ thống thiết lập ma trận phân quyền dựa trên vai trò (RBAC) nghiêm ngặt với 8 nhóm tác tử tham gia:

| Tác tử (Actor) | Trách nhiệm chính trong hệ thống | Quyền hạn được phép thực thi | Giới hạn & Hành vi TUYỆT ĐỐI CẤM |
|---|---|---|---|
| **Khách vãng lai (Guest / Public)** | Xem thông tin công khai và thực hiện đăng nhập / khôi phục tài khoản. | Xem landing page, đăng nhập, yêu cầu reset mật khẩu, quét xác thực mã QR Giấy giới thiệu. | Không được truy cập bất kỳ khu vực nội bộ nào; không được xem dữ liệu học vụ. |
| **Sinh viên (Student)** | Chủ thể thực hiện khóa luận hoặc học phần thực tập. | Tra cứu đề tài mở, đăng ký đề tài, nộp đề cương PDF, nộp nhật ký tuần, nộp tệp ZIP khóa luận cuối, nộp đơn phúc khảo điểm. | **KHÔNG ĐƯỢC**: Tự ý sửa điểm, tự duyệt đề tài của mình, đổi lịch bảo vệ, xem bài nộp của sinh viên khác. |
| **Giảng viên (Lecturer)** | Hướng dẫn chuyên môn và tham gia đánh giá tại Hội đồng. | Đề xuất đề tài, duyệt/từ chối sinh viên đăng ký, duyệt đề cương, chấm điểm bảo vệ khóa luận, yêu cầu mở khóa điểm. | **KHÔNG ĐƯỢC**: Duyệt vượt hạn mức (quota), tự ý sửa điểm sau khi đã chốt sổ, chấm phản biện cho sinh viên do mình hướng dẫn. |
| **Trưởng khoa (Dean)** | Người đứng đầu quản lý chất lượng đào tạo và học vụ của khoa. | Thẩm định và duyệt đề tài, duyệt phân công hội đồng, ban hành Dean Approval Token phê duyệt lịch bảo vệ, duyệt mở khóa điểm, giải quyết phúc khảo. | **KHÔNG ĐƯỢC**: Can thiệp trái quy chế vào điểm số chi tiết của thành viên hội đồng khi chưa có đơn phúc khảo hợp lệ. |
| **Quản trị viên (Admin)** | Quản trị vận hành kỹ thuật và điều phối học vụ của toàn hệ thống. | Tạo đợt đăng ký, thiết lập mốc thời gian, chạy thuật toán Gale-Shapley, chạy bộ xếp lịch CSP, xác thực hồ sơ pháp nhân doanh nghiệp, xuất báo cáo. | **KHÔNG ĐƯỢC**: Thay đổi kết quả đánh giá chuyên môn của hội đồng; can thiệp trái phép vào chữ ký số của doanh nghiệp. |
| **Đối tác Doanh nghiệp (Enterprise)** | Đơn vị tiếp nhận sinh viên thực tập chuyên môn bên ngoài trường. | Tự đăng ký hồ sơ doanh nghiệp, đăng đề tài thực tập, quét QR onboard sinh viên, duyệt nhật ký làm việc, chấm điểm bằng chữ ký số RSA-2048. | **KHÔNG ĐƯỢC**: Truy cập vào điểm số nội bộ của trường; không được đánh giá sinh viên không thuộc quyền quản lý của đơn vị mình. |
| **Khách hàng M2M (ERP Client)** | Hệ thống phần mềm đào tạo của trường tích hợp máy chủ - máy chủ. | Đồng bộ danh sách sinh viên, điểm trung bình tích lũy (GPA) và số tín chỉ đạt qua cổng API bảo mật. | Bắt buộc phải có tiêu đề xác thực `X-ERP-Secret`; bị từ chối truy cập mọi tài nguyên ngoài phạm vi đồng bộ. |
| **Vận hành viên hệ thống (CLI Operator)** | Kỹ sư hạ tầng quản trị hệ thống máy chủ và cơ sở dữ liệu. | Thực thi các kịch bản bảo trì CSDL từ xa (`backup_db.php`, `restore_db.php`), giám sát liveness/readiness probes. | Chỉ thực thi qua dòng lệnh máy chủ; tuyệt đối không mở các lệnh bảo trì nhạy cảm qua giao thức Web công khai. |

---

# CHƯƠNG 3: QUY TRÌNH NGHIỆP VỤ ĐẦU CUỐI (END-TO-END WORKFLOWS)

```mermaid
graph TD
    subgraph GIAI ĐOẠN 1: KHỞI TẠO & ĐĂNG KÝ
        A[Admin tạo Đợt & Quota] --> B[GV/DN đề xuất Đề tài]
        B --> C[Khoa thẩm định & Duyệt đề tài]
        C --> D[SV đăng ký đề tài / Ghép cặp Gale-Shapley]
        D --> E[GV duyệt đơn có Row Lock FOR UPDATE]
    end

    subgraph GIAI ĐOẠN 2: THỰC HIỆN & TIẾN ĐỘ
        E --> F[SV nộp Đề cương chi tiết PDF]
        F --> G[GV duyệt đề cương]
        G --> H[SV nộp Báo cáo tiến độ các tuần]
        H --> I[SV nộp Bản khóa luận cuối cùng ZIP]
        I --> J[Quét độ tương đồng & Đóng dấu RFC 3161 TSA]
    end

    subgraph GIAI ĐOẠN 3: HỘI ĐỒNG & BẢO VỆ
        J --> K[Giáo vụ duyệt điều kiện hành chính Bản cứng]
        K --> L[Xếp lịch tự động bằng thuật toán CSP]
        L --> M[Trưởng khoa ban hành Dean Approval Token]
        M --> N[Tổ chức Phiên bảo vệ trước Hội đồng]
    end

    subgraph GIAI ĐOẠN 4: ĐÁNH GIÁ & HOÀN TẤT
        N --> O[Hội đồng chấm điểm theo Rubric]
        O --> P[Trưởng khoa chốt sổ điểm bất biến]
        P --> Q[SV nộp bản sửa sau bảo vệ -> Hoàn tất]
    end
```

## 3.1 Vòng đời Khóa luận Tốt nghiệp (Thesis Workflow)
1. **Thiết lập đợt & Hạn ngạch (Academic Setup)**: Quản trị viên khởi tạo đợt đăng ký, đồng bộ dữ liệu GPA $\ge 2.5$ và Tín chỉ $\ge 120$ từ ERP; Trưởng khoa cấu hình hạn mức tải của từng giảng viên (TS: 5, PGS: 8, GS: 10).
2. **Đề xuất và Thẩm định đề tài (Topic Lifecycle)**: Giảng viên nhập tên đề tài, mô tả, yêu cầu công nghệ và chỉ tiêu sinh viên tối đa (`max_slots`). Trưởng khoa kiểm tra tính khả thi và duyệt đề tài.
3. **Đăng ký & Phân bổ đề tài (Registration & Allocation)**:
   - Sinh viên đăng ký trực tiếp: Giảng viên duyệt đơn. Hệ thống thực thi giao dịch có khóa bi quan (`SELECT ... FOR UPDATE`), tính toán lại số lượng đã duyệt và hạn ngạch giảng viên ngay trong giao dịch, tự động hủy toàn bộ các đơn chờ khác của sinh viên (`INV-REG-07`).
   - Đăng ký qua phân bổ tự động: Quản trị viên kích hoạt thuật toán Gale-Shapley ghép cặp ổn định dựa trên danh sách nguyện vọng của sinh viên và danh sách ưu tiên của giảng viên.
4. **Nộp đề cương & Nhật ký tuần (Submission & Progress)**:
   - Sinh viên nộp đề cương PDF trong thời hạn quy định. Giảng viên phản hồi và duyệt.
   - Sinh viên nộp báo cáo tiến độ các tuần kèm liên kết sản phẩm/mã nguồn. Khóa giao dịch bảo đảm tính duy nhất hàng của từng tuần.
5. **Nộp hồ sơ cuối & Niêm phong bản quyền (Final Dossier & TSA)**:
   - Sinh viên tải lên tệp nén ZIP hoàn chỉnh. Hệ thống giải nén trong môi trường cách ly, rà soát cấu trúc chống tấn công Zip Slip (`../`), tính toán mã băm SHA-256 gửi sang máy chủ TSA để nhận dấu thời gian RFC 3161.
   - Giảng viên hướng dẫn duyệt đồng ý cho phép bảo vệ.
6. **Thẩm định hành chính & Lập lịch hội đồng (Defense & CSP)**:
   - Giáo vụ kiểm tra việc nộp bản in bìa cứng và xác nhận sinh viên đủ điều kiện bảo vệ (`eligible_for_defense = 1`).
   - Bộ giải thuật CSP tự động xếp sinh viên vào các hội đồng bảo đảm không trùng phòng, không trùng giờ và loại trừ giảng viên hướng dẫn khỏi vai trò Chủ tịch/Phản biện.
   - Trưởng khoa thẩm tra và ban hành **Dean Approval Token (Type D Opaque Approval Token)** kích hoạt lịch bảo vệ chính thức.
7. **Đánh giá, Chốt điểm & Hoàn thành (Evaluation & Completion)**:
   - Thành viên hội đồng nhập điểm từng tiêu chí rubric. Hệ thống tính điểm tổng kết có trọng số và áp dụng mức trừ điểm nộp muộn (nếu có).
   - Trưởng khoa thực hiện **Chốt sổ bảng điểm (Finalize Grade)**; bản ghi điểm chuyển sang trạng thái bất biến (`finalized`).
   - Sinh viên nộp bản giải trình và cuốn khóa luận sửa đổi theo góp ý của Hội đồng, hoàn tất toàn bộ chương trình đào tạo.

## 3.2 Vòng đời Thực tập Doanh nghiệp (Enterprise B2B Workflow)
1. **Thẩm định đối tác**: Doanh nghiệp tự đăng ký tài khoản; Quản trị viên kiểm tra mã số thuế, giấy phép kinh doanh và phê duyệt tài khoản (`status = 'active'`).
2. **Ứng tuyển & Tiếp nhận**: Doanh nghiệp đăng đề tài thực tập; sinh viên nộp đơn ứng tuyển; doanh nghiệp xem xét CV và chấp thuận.
3. **Cấp Giấy giới thiệu có mã QR**: Nhà trường ban hành Giấy giới thiệu có mã băm bảo mật (Cryptographic QR Token). Sinh viên mang giấy đến doanh nghiệp; cán bộ tại doanh nghiệp dùng điện thoại quét mã QR để xác thực tiếp nhận (Onboarding) lập tức.
4. **Nhật ký làm việc & Đánh giá năng lực**: Sinh viên ghi nhật ký thực tập hàng tuần. Kết thúc đợt, mentor doanh nghiệp chấm điểm theo 13 tiêu chuẩn năng lực và thực hiện **Ký số điện tử bằng khóa riêng RSA-2048**. Phiếu điểm ký số được khóa vĩnh viễn chống chỉnh sửa.
5. **Nghiệm thu học phần**: Sinh viên nộp báo cáo thực tập tổng hợp; Nhà trường kiểm chứng tính toàn vẹn của chữ ký số doanh nghiệp và công nhận kết quả học phần.

---

# CHƯƠNG 4: KIẾN TRÚC KỸ THUẬT & CƠ CẤU MÃ NGUỒN

Hệ thống được thiết kế theo nguyên lý Clean Architecture nghiêm ngặt:

```mermaid
graph LR
    subgraph Presentation
        Pages[Web Pages / APIs]
    end
    subgraph Boundary
        Bridge[Presentation Bridges]
    end
    subgraph Application
        UC[Use Cases]
    end
    subgraph Domain
        Core[Entities / Ports / Rules]
    end
    subgraph Infrastructure
        Adapters[MySQL / Storage / Crypto / Mail]
    end

    Pages --> Bridge
    Bridge --> UC
    UC --> Core
    Adapters -.-> Core
```

### Ranh giới kiến trúc đã đóng băng (Architectural Invariants):
1. **Tầng Presentation**: Chỉ phụ thuộc vào các lớp Bridge (`*Bridge.php`). Tuyệt đối không chứa câu lệnh truy vấn SQL thô (`query()`, `fetchOne()`) hay gọi trực tiếp PDO.
2. **Tầng Application**: Chỉ phụ thuộc vào các Port Interface thuộc tầng Domain. Tuyệt đối không tham chiếu trực tiếp tới các Adapter cụ thể của tầng Infrastructure hay biến toàn cục của Presentation (`$_SESSION`, `$_POST`).
3. **Tầng Domain**: Hoàn toàn tinh khiết, 0% phụ thuộc công nghệ bên ngoài: không PDO, không SQL, không HTTP, không Google Drive, không Gemini/AI.
4. **Tầng Infrastructure**: Triển khai các Interface của Domain; toàn bộ kết nối CSDL, tệp tin và mật mã học đều được đóng gói tại đây.
5. **Composition Root**: Việc khởi tạo và tiêm phụ thuộc (Dependency Injection) diễn ra tại tầng Bridge / Bootstrap, cho phép thay thế Adapter kiểm thử dễ dàng mà không sửa đổi mã nguồn nghiệp vụ.

---

# CHƯƠNG 5: CƠ SỞ DỮ LIỆU & NGUỒN CHÂN LÝ HỌC VỤ

Cơ sở dữ liệu của hệ thống gồm **53 bảng dữ liệu** được đóng băng nguyên trạng tại baseline `0fcf01b`:

```mermaid
erDiagram
    users ||--o{ registrations : "student/lecturer"
    users ||--o{ topics : "lecturer owns"
    topics ||--o{ registrations : "slots"
    registrations ||--o{ weekly_reports : "progress"
    registrations ||--o{ submissions : "final dossier"
    registrations ||--o{ defenses : "defends"
    defenses }o--|| councils : "evaluated by"
    registrations ||--|| grades : "authoritative grade"
    enterprises ||--o{ enterprise_topics : "offers"
    registrations ||--o{ introduction_letters : "QR letter"
    registrations ||--|| enterprise_evaluations : "RSA signed score"
```

### Phân định Dữ liệu Thẩm quyền (Authoritative Data)
Hệ thống thiết lập ranh giới pháp lý tuyệt đối:
- **Dữ liệu thẩm quyền học vụ (Authoritative)**: Chỉ bao gồm các bảng CSDL gốc lưu trữ quyết định của con người (`users`, `registrations`, `defenses`, `grades`, `enterprise_evaluations`). Mọi thay đổi trên các bảng này đều phải thông qua Use Case và được ghi vết kiểm toán.
- **Dữ liệu phái sinh hỗ trợ (Derivative)**: Bảng đệm gợi ý (`ai_suggestions`), lịch sử quét đạo văn (`plagiarism_scans`), bộ nhớ đệm cache. Các bảng này chỉ có giá trị tham khảo; nếu bị xóa bỏ hoặc tính toán sai, hệ thống học vụ vẫn vận hành bình thường và an toàn.
- **Tuyên bố bất biến**: Các thuật toán AI trong tương lai (Milestone 8) chỉ được phép ghi dữ liệu vào các bảng phái sinh hỗ trợ. **AI KHÔNG BAO GIỜ được phép trở thành nguồn dữ liệu thẩm quyền học vụ**.

---

# CHƯƠNG 6: KIẾN TRÚC AN NINH BẢO MẬT & PHÒNG THỦ CHIỀU SÂU

```mermaid
graph TD
    Req[Incoming HTTP Request] --> IP[Sliding-Window Rate Limiter]
    IP --> HTTPS[Session Security: HttpOnly, SameSite=Lax, Secure]
    HTTPS --> CSRF{CSRF Protection Matrix}
    CSRF -- M2M API --> TokenAuth[X-ERP-Secret Hash-Equals Check]
    CSRF -- Browser Mutation --> TokenCheck[Session CSRF Token Check]
    TokenCheck --> RBAC[Role-Based Authorization Gate]
    TokenAuth --> RBAC
    RBAC --> IDOR[Object Ownership Authorization]
    IDOR --> BridgeLayer[Presentation Bridge / DTO]
    BridgeLayer --> SafeExecution[Atomic Transaction & Business Logic]
    SafeExecution --> ContextEncoding[Context-Aware Output Encoding XSS Defense]
```

### Các lớp phòng thủ kỹ thuật trọng yếu:
1. **Xác thực & Phiên làm việc**: Băm mật khẩu bằng `Argon2id` / `Bcrypt`; Cookie `HttpOnly`, `SameSite=Lax`, `Secure`; tự động tái tạo ID phiên (`session_regenerate_id(true)`) ngay sau khi đăng nhập thành công.
2. **Phòng chống CSRF**: Mọi thao tác POST từ trình duyệt đều kiểm tra `csrf_token` bằng hàm chống tấn công định thời `hash_equals()`. Các API M2M được bảo vệ độc lập bằng tiêu đề `X-ERP-Secret`.
3. **Phòng chống XSS**: Mã hóa toàn bộ dữ liệu đầu ra phù hợp theo từng ngữ cảnh hiển thị (`htmlspecialchars` với cờ `ENT_QUOTES | ENT_HTML5` cho HTML; `json_encode` có cờ an toàn cho Script/JSON).
4. **Phòng chống IDOR**: Mọi thao tác tải tệp tin hoặc truy vấn dữ liệu theo ID đều kiểm tra quyền sở hữu trực tiếp giữa tài khoản đang đăng nhập và bản ghi tương ứng.
5. **An toàn Tải lên Tệp tin**: Giới hạn cấu hình máy chủ `upload_max_filesize = 50M`, `post_max_size = 64M`; kiểm tra định dạng MIME qua nội dung thực tế (Magic Bytes); chặn tuyệt đối tấn công Zip Slip (`../`); lưu trữ tệp hoàn toàn ngoài DocumentRoot (`src/storage/secure/`).
6. **Khôi phục mật khẩu 1 lần (INV-SEC-02)**: Mã token ngẫu nhiên có độ dài mật mã học cao; lưu trữ dưới dạng băm SHA-256; chỉ sử dụng đúng 1 lần duy nhất nhờ cơ chế khóa bi quan `findValidForUpdate` và xóa bản ghi ngay trong giao dịch.

---

# CHƯƠNG 7: VẬN HÀNH, GIÁM SÁT & DIỄN TẬP SAO LƯU

1. **Khả năng Giám sát & Truy vết**:
   - Tiêu đề `X-Request-ID` (UUIDv4) được gán tự động cho mỗi yêu cầu và ghi kèm trong mọi bản ghi nhật ký có cấu trúc định dạng JSON.
   - Bộ lọc tự động làm sạch các trường dữ liệu nhạy cảm (`password`, `token`, `secret`) trước khi ghi log.
   - Phân biệt độc lập giữa nhật ký vận hành kỹ thuật (Operational Log) và sổ bộ kiểm toán đào tạo bất biến (`audit_logs`).
2. **Kiểm tra Sức khỏe (Health Probes)**:
   - `GET /api/health.php?check=live`: Kiểm tra tiến trình web phản hồi, không phụ thuộc CSDL để tránh Cascading Restart.
   - `GET /api/health.php?check=ready`: Kiểm tra kết nối CSDL (`SELECT 1`) và quyền ghi tệp tin lưu trữ.
3. **Diễn tập Sao lưu & Phục hồi CSDL (Backup/Restore Operational Drill)**:
   - Kịch bản CLI an toàn: `src/scripts/backup_db.php` và `src/scripts/restore_db.php` (chặn truy cập web, yêu cầu cờ `--confirm`).
   - Kết quả diễn tập thực tế: Đã sao lưu toàn bộ dữ liệu `smart_thesis` sang `backups/smart_thesis_backup_qa.sql.gz` và phục hồi thành công vào CSDL diễn tập `smart_thesis_drill`. **Toàn bộ 53/53 bảng khớp 100% dữ liệu**, bảo đảm khả năng khắc phục thảm họa (Disaster Recovery).

---

# CHƯƠNG 8: BẰNG CHỨNG KIỂM ĐỊNH CHẤT LƯỢNG (QA BASELINE CERTIFICATION)

Hệ thống đã trải qua quá trình nghiệm thu kiểm thử tự động toàn diện tại commit `0fcf01b`:

```text
===============================================================================
                     KẾT QUẢ NGHIỆM THU KIỂM THỬ QA-0
===============================================================================
- Tổng số endpoints nghiệp vụ được lập danh mục:        170 / 170 (100%)
- Tổng số endpoints đã được kiểm thử / UAT:              170 / 170 (100%)
- Số lượng endpoints chưa có kiểm thử:                   0 (ĐẠT CHUẨN ĐÓNG BĂNG)
- Kiểm thử HTTP Smoke trình duyệt (test_http_smoke.php): 43 / 43 PASS (100%)
- Kịch bản E2E Toàn vòng đời Khóa luận (14 bước):        23 / 23 PASS (100%)
- Kịch bản E2E Toàn vòng đời Thực tập DN (12 bước):       22 / 22 PASS (100%)
- Bộ kiểm thử Đua tranh chấp tài nguyên (Concurrency):   15 / 15 PASS (100%)
- Bộ kiểm thử bảo mật & an toàn ranh giới (M7.2A - M7.5): 100% PASS
- Bộ kiểm thử hồi quy tổng thể (run_all.php):            26 / 26 SUITES PASS
- Số lỗi còn tồn đọng:                                   S0 = 0, S1 = 0, S2 = 0
===============================================================================
```

### Xử lý triệt để 7 lỗi phát hiện trong QA-0:
- `DEF-QA0-01`: Thiết lập ranh giới nghiêm ngặt cho Mock AI; hệ thống báo lỗi an toàn khi thiếu cấu hình thay vì âm thầm trả về kết quả giả.
- `DEF-QA0-02`: Đóng gói cơ chế Dependency Injection cho Plagiarism Scanner tại Bridge, loại bỏ rủi ro điều khiển từ người dùng.
- `DEF-QA0-03`: Chuẩn hóa thứ tự đối số gọi hàm trong bộ kiểm thử E2E khóa luận.
- `DEF-QA0-04`: Áp dụng khóa bi quan `SELECT ... FOR UPDATE` khi duyệt đăng ký đề tài, triệt tiêu hoàn toàn lỗi tranh chấp chỉ tiêu cuối.
- `DEF-QA0-05`: Tách biệt thư mục lưu trữ Rate Limiter trong bộ kiểm thử, tránh xung đột tần suất khi chạy kiểm thử tự động.
- `DEF-QA0-06`: Đồng bộ tên cột bảng nhật ký thực tập tuần giữa CSDL và tầng Gateway.
- `DEF-QA0-07`: Chuyển đổi khung giờ bảo vệ sang định dạng thời gian động ISO-8601 thay vì ngày cố định trong quá khứ.

---

# CHƯƠNG 9: DANH MỤC NỢ KỸ THUẬT & TRẠNG THÁI SẢN XUẤT

Hệ thống ghi nhận minh bạch 5 khoản nợ kỹ thuật được chấp nhận:
1. **PROVIDER-DEBT-DRIVE-01 (P1 / Lưu trữ)**: Tầng kết nối Google Drive còn phụ thuộc các script bao bọc kế thừa, cần tái cấu trúc sang Storage Adapter hoàn chỉnh trước khi phát hành sản xuất chính thức.
2. **DEBT-SEC-OAUTH-ROTATION (P0 / Vận hành)**: Cần thực hiện thao tác thủ công xoay vòng (Rotate) Client Secret của Google OAuth trên Google Cloud Console trước khi triển khai môi trường Internet.
3. **DEBT-PERF-PAGINATION (P2 / Hiệu năng)**: 6 màn hình quản trị danh sách lớn chưa áp dụng phân trang CSDL.
4. **DEBT-PERF-N1-BATCH (P2 / Hiệu năng)**: Hiện tượng truy vấn N+1 tại 6 điểm báo cáo danh sách giảng viên kèm quota.
5. **DEBT-MIME-CENTRAL (P3 / Chất lượng mã)**: Cần tập trung hóa hoàn toàn các hàm kiểm tra MIME phụ trợ về lớp dịch vụ trung tâm.

### Kết luận Sẵn sàng Sản xuất:
- **Lõi chức năng học vụ (Core Functional)**: **VERIFIED (XÁC MINH HOÀN TẤT)**.
- **Sẵn sàng triển khai M8 (AI Platform)**: **READY**.
- **Sẵn sàng nghiên cứu M9 (Blockchain)**: **READY**.
- **Triển khai Môi trường Sản xuất (Production Deployment)**: **BLOCKED** (Tạm hoãn cho tới khi hoàn tất xoay vòng Google OAuth Secret và xử lý nợ Google Drive).

---

# CHƯƠNG 10: HIỆN TRẠNG AI & NỀN TẢNG THIẾT KẾ CHO MILESTONE 8

## 10.1 Hiện trạng AI trước khi bắt đầu M8
Mã nguồn hiện tại chỉ tồn tại các lớp xử lý AI thử nghiệm kế thừa (`AiService.php`, `AIMatchMaker.php`, `ComplianceFinalChecker.php`). Khi chạy ở môi trường kiểm thử và phát triển nội bộ, hệ thống được cấu hình `AI_MOCK=true` để kích hoạt Offline Mock Provider trả về các vector số học và gợi ý mẫu định sẵn. Chưa có bất kỳ kiến trúc mô hình ngôn ngữ lớn (LLM), cơ sở dữ liệu vector hay pipeline nhúng (embedding) hiện đại nào được thiết lập.

## 10.2 Ranh giới can thiệp của AI trong tương lai (Milestone 8 Boundary)
Để bảo đảm tính toàn vẹn và giá trị pháp lý của quy trình đào tạo, hệ thống thiết lập nguyên tắc ranh giới bất biến cho AI:

```mermaid
graph TD
    subgraph NHỮNG ĐIỀU AI ĐƯỢC PHÉP LÀM (AI MAY)
        A1[Gợi ý đề tài phù hợp với năng lực sinh viên]
        A2[Xếp hạng sơ bộ mức độ tương thích hồ sơ]
        A3[Trích xuất từ khóa và tóm tắt đề cương]
        A4[Cảnh báo sớm các đoạn văn bản/mã nguồn trùng lặp]
        A5[Giải thích lý do gợi ý hoặc cơ sở phát hiện tương đồng]
    end

    subgraph NHỮNG ĐIỀU TUYỆT ĐỐI CẤM AI THỰC HIỆN (AI MUST NOT)
        B1[Tự ý phê duyệt hoặc từ chối đề tài]
        B2[Tự ý loại bỏ hoặc chấp thuận đơn đăng ký của SV]
        B3[Tự ý chỉ định cán bộ hướng dẫn hoặc hội đồng]
        B4[Tự ý cho điểm hoặc thay đổi điểm bảo vệ]
        B5[Tự động kết luận đạo văn và đình chỉ sinh viên]
        B6[Thay đổi bất kỳ trạng thái học vụ thẩm quyền nào]
    end
```

## 10.3 Kiến trúc dự kiến cho Phân hệ Trí tuệ Nhân tạo (Target Intelligence Module)
Khi bước vào Milestone 8, toàn bộ logic AI sẽ được đóng gói thành một Bounded Context độc lập:
```text
src/modules/Intelligence/
├── Domain/
│   ├── Ports/
│   │   ├── EmbeddingPort.php       # Hợp đồng trích xuất vector đặc trưng
│   │   ├── LlmPort.php             # Hợp đồng giao tiếp mô hình ngôn ngữ
│   │   └── VectorSearchPort.php    # Hợp đồng truy vấn cơ sở dữ liệu vector
│   └── Model/                      # Thực thể gợi ý, phân tích tương đồng
├── Application/
│   ├── MatchStudentToTopic.php     # Điều phối gợi ý đề tài
│   └── AnalyzePlagiarismReport.php # Phân tích ngữ nghĩa báo cáo
├── Infrastructure/
│   └── GeminiClientAdapter.php     # Kết nối API Google Gemini (Hạ tầng ngoài)
└── Presentation/
    └── IntelligenceBridge.php      # Cung cấp dữ liệu khuyến nghị cho UI/API
```

---

# CHƯƠNG 11: HIỆN TRẠNG MẬT MÃ & RÀNG BUỘC CHO MILESTONE 9 (BLOCKCHAIN)

## 11.1 Đính chính hiện trạng: Chưa có Blockchain trong hệ thống
Hệ thống hiện tại đang sử dụng hai công nghệ mật mã học truyền thống:
1. **Chữ ký số RSA-2048**: Sử dụng cặp khóa công khai / khóa riêng chuẩn PKCS#1 v1.5 để ký số và niêm phong phiếu điểm thực tập của đối tác doanh nghiệp.
2. **Dấu thời gian RFC 3161 (TSA)**: Sử dụng dịch vụ Time-Stamp Authority độc lập để cấp token thời gian `.tsr` niêm phong bản khóa luận cuối cùng của sinh viên.

> [!WARNING]
> **ĐÍNH CHÍNH QUAN TRỌNG:**  
> Chữ ký số RSA-2048 và Dấu thời gian RFC 3161 là các công nghệ hạ tầng khóa công khai (PKI) tập trung cổ điển.  
> **HIỆN TẠI HỆ THỐNG HOÀN TOÀN CHƯA CÓ CÔNG NGHỆ BLOCKCHAIN**.  
> Không có mạng lưới sổ cái phân tán, không có hợp đồng thông minh (Smart Contract) và không có công nghệ định danh phi tập trung (Decentralized Identity / DID) nào được triển khai trong baseline `0fcf01b`.

## 11.2 Ranh giới thiết kế cho Milestone 9 (Future Blockchain & Ledger Boundary)
Khi bước vào Milestone 9, mục tiêu là nghiên cứu và ứng dụng sổ cái phân tán để giải quyết bài toán chống làm giả văn bằng chứng chỉ và liên thông dữ liệu nghiên cứu khoa học:
- **Những điều Blockchain SẼ thực hiện**:
  - Lưu trữ mã băm (Cryptographic Hash) của bản khóa luận chính thức đã nghiệm thu.
  - Neo giữ (Anchor) bằng chứng chữ ký số của Hội đồng và Doanh nghiệp lên sổ cái bất biến.
  - Cung cấp cơ chế xác minh công khai trực tuyến (Public Verification) không phụ thuộc máy chủ trường.
  - Nghiên cứu phát hành Chứng chỉ số xác thực (Verifiable Credentials - W3C VC).
- **Những điều TUYỆT ĐỐI CẤM đưa lên Blockchain (On-Chain Prohibitions)**:
  - **CẤM đưa tệp tin toàn văn (PDF/ZIP)** lên chuỗi khối (gây phình to kích thước sổ cái, lộ lọt mã nguồn).
  - **CẤM đưa dữ liệu định danh cá nhân (PII)** của sinh viên (Họ tên, Ngày sinh, CCCD/CMND, Số điện thoại) lên chuỗi khối (vi phạm luật bảo vệ dữ liệu cá nhân).
  - **CẤM đưa điểm số chi tiết từng môn hoặc bảng điểm nội bộ** chưa hoàn tất lên chuỗi khối.

---

# CHƯƠNG 12: KẾT LUẬN & KÝ DUYỆT CƠ SỞ KỸ THUẬT

Hệ thống **Smart-Thesis** tại commit `0fcf01b` đã đạt trạng thái chuẩn mực cao nhất về kiến trúc Clean Architecture, tính toàn vẹn CSDL, tính an toàn thông tin và độ bao phủ kiểm thử tự động 100%. Toàn bộ các vi phạm ranh giới và các lỗi tranh chấp tài nguyên nghiêm trọng đều đã được xử lý triệt để.

Đây là tài liệu cơ sở kỹ thuật chính thức (Official System Baseline) đóng băng toàn bộ nghiệp vụ và hạ tầng cốt lõi, tạo tiền đề vững chắc và tin cậy tuyệt đối để bước vào giai đoạn phát triển **Milestone 8 (Nền tảng Trí tuệ Nhân tạo - AI Platform)** và **Milestone 9 (Công nghệ Sổ cái & Chứng chỉ số - Blockchain & Verifiable Credentials)**.

---
### DANH MỤC TÀI LIỆU KỸ THUẬT THAM CHIẾU CHI TIẾT:
- [Bảng tra cứu 170 chức năng hệ thống (Function Catalog)](file:///home/ducph/Projects/Smart-Thesis/docs/system/FUNCTION_CATALOG.md)
- [Danh mục chi tiết toàn bộ quy trình nghiệp vụ (Business Workflow Catalog)](file:///home/ducph/Projects/Smart-Thesis/docs/system/BUSINESS_WORKFLOW_CATALOG.md)
- [Báo cáo chi tiết kiến trúc kỹ thuật & Bounded Contexts (Technical Architecture)](file:///home/ducph/Projects/Smart-Thesis/docs/system/TECHNICAL_ARCHITECTURE.md)
- [Bản đồ 53 bảng CSDL & Tích hợp hệ thống ngoài (Data & Integration Map)](file:///home/ducph/Projects/Smart-Thesis/docs/system/DATA_AND_INTEGRATION_MAP.md)
- [Báo cáo an ninh, quy chuẩn vận hành & Diễn tập sao lưu (Security & Operations Baseline)](file:///home/ducph/Projects/Smart-Thesis/docs/system/SECURITY_AND_OPERATIONS_BASELINE.md)
- [Sổ bộ theo dõi lỗi hệ thống QA-0 (Defect Register)](file:///home/ducph/Projects/Smart-Thesis/docs/testing/DEFECT_REGISTER.md)
- [Báo cáo nghiệm thu kiểm thử QA-0 (Pre-AI Blockchain Test Report)](file:///home/ducph/Projects/Smart-Thesis/docs/testing/PRE_AI_BLOCKCHAIN_TEST_REPORT.md)
