# BÁO CÁO PHÂN TÍCH & HOÀN THIỆN BỘ MÃ NGUỒN — NHÁNH `final`

> **Ngày lập**: 08/11/2026  
> **Nhánh phát hành**: `final` &bull; **Mốc Commit**: [`3c06e5c`](file:///home/wann/Projects/Smart-Thesis)  
> **Trạng thái Working Tree**: Sạch 100% (Zero untracked / Zero uncommitted changes)  
> **Nguyên tắc cốt lõi**: `ACADEMIC CORE = AUTHORITATIVE` &bull; `AI = ADVISORY (NON-AUTHORITATIVE)` &bull; `TRUST & BLOCKCHAIN = POST-FACT VERIFICATION / PROVENANCE` &bull; `SCHEMA_CHANGE = FORBIDDEN`

---

## 1. PHÂN TÍCH MỐC MÃ NGUỒN & QUYẾT ĐỊNH CHỌN MỐC DÙNG CHUNG

### 1.1. Hiện trạng các mốc nhánh trong báo cáo
- **Nhánh `origin/integration/smart-thesis-final` (`3f545f2`)**: Là mốc đồng bộ với nhánh đơn gốc (`release/smart-thesis-final-single-root`), đóng vai trò mốc an toàn cơ sở trước khi tích hợp sâu DDSS và giao diện Executive Bento.
- **Mốc `e35f3dc` (Faculty Digital Twin - 06/11/2026)**: Thuộc lịch sử của nhánh Faculty Digital Twin, chứa các cập nhật nghiệp vụ theo Quy chế 339 (sàn GPA 2.8, trần định mức chức danh, cờ mở khóa điểm, bộ test template 37/37).
- **Mốc `8d58486` (Cục bộ ngày 07/11/2026)**: Đã tích hợp DDSS Bento Dashboard và giao diện Executive, nhưng cây commit bị thiếu module `SupervisionSupport` và 2 cổng hỗ trợ (`lecturer/support-requests.php`, `dean/support-cases.php`).

### 1.2. Quyết định lựa chọn mốc phát hành chung
- **Tạo nhánh chính thức: `final`** khởi tạo trực tiếp từ đỉnh tích hợp, kế thừa trọn vẹn:
  1. Toàn bộ thiết kế **Executive Bento Architecture** và hệ thống token [`DESIGN.md`](file:///home/wann/Projects/Smart-Thesis/DESIGN.md) (đạt chuẩn cấu trúc linter của `@google/design.md` và Tailwind CSS v4).
  2. Bảng điều khiển quản lý chứng nhận học thuật [`src/admin/academic-credentials.php`](file:///home/wann/Projects/Smart-Thesis/src/admin/academic-credentials.php) tích hợp xác thực On-chain Sepolia Testnet.
  3. Cổng văn bản học thuật [`src/academic-documents.php`](file:///home/wann/Projects/Smart-Thesis/src/academic-documents.php) với danh mục CTUT 339 và chữ ký số Ed25519.
  4. Trung tâm DDSS [`src/dean/dashboard.php`](file:///home/wann/Projects/Smart-Thesis/src/dean/dashboard.php) đã được kiểm toán CSDL thực tế và kích hoạt 5 hạng mục Decision Queue sống.
- **Commit chốt chặn**: **`3c06e5cd708435c65fbec206c59e3f57c094f9a4`**.

---

## 2. HOÀN THIỆN PHỤ THUỘC LUỒNG HỖ TRỢ HƯỚNG DẪN (SUPERVISION SUPPORT)

Đã khôi phục, kiểm định và tích hợp trọn vẹn toàn bộ Bounded Context `SupervisionSupport` vào nhánh `final`:

```
src/
├── modules/SupervisionSupport/
│   ├── Domain/
│   │   └── SupervisionSupportPolicy.php          # 5 tiêu chí đánh giá, SLA 3 ngày làm việc (bỏ qua T7/CN), COI Guard
│   ├── Infrastructure/
│   │   └── SqlSupervisionSupportRepository.php   # Quản lý feedback, contact requests, support cases (Zero schema change)
│   └── Presentation/
│       └── SupervisionSupportBridge.php          # Facade bridge kết nối dữ liệu sống tới DDSS và các vai trò
├── student/
│   └── supervision-support.php                   # Cổng sinh viên: Phản hồi định kỳ e-Profile, gửi yêu cầu liên lạc, bảo vệ quyền lợi
├── lecturer/
│   └── support-requests.php                      # Cổng giảng viên: Tiếp nhận, phản hồi yêu cầu trong 3 ngày, quyền giải trình
├── dean/
│   └── support-cases.php                         # Cổng khoa: Hội đồng xác minh, thụ lý độc lập, giải quyết học vụ khách quan
└── tests/
    └── test_supervision_support_flow.php         # Bộ kiểm thử tích hợp 12 kịch bản bảo vệ quyền lợi sinh viên
```

### Kiểm chứng tính năng 3 vai trò:
1. **Sinh viên (Student)**:
   - Đánh giá chất lượng hướng dẫn độc lập theo 5 tiêu chí (Khả năng liên lạc, Tốc độ phản hồi, Chất lượng định hướng, Độ chi tiết góp ý, Thái độ & Tôn trọng). Kết quả được bảo mật và tính điểm trung bình vào e-Profile.
   - Gửi yêu cầu liên lạc học vụ (Topic, Outline, Defense) với cam kết SLA phản hồi 3 ngày làm việc.
   - Khi giảng viên quá hạn hoặc phát sinh tranh chấp/nguy cơ trễ hạn sát 72h: Cho phép tạo hồ sơ bảo vệ quyền lợi bảo mật danh tính trực tiếp gửi lên Hội đồng Khoa.
2. **Giảng viên (Lecturer)**:
   - Theo dõi danh sách yêu cầu liên lạc từ sinh viên, phản hồi trực tiếp kèm nội dung góp ý chuyên môn.
   - Khi có hồ sơ phản ánh chuyển đến Hội đồng Khoa: Danh tính sinh viên được mã hóa bảo mật; giảng viên được thực thi quyền giải trình (*Right of Reply*) khách quan trước khi Hội đồng ra quyết định.
3. **Ban Chủ nhiệm Khoa (Dean)**:
   - Theo dõi chỉ số sống tại widget [`#ddssSupervisionSupportSection`](file:///home/wann/Projects/Smart-Thesis/src/dean/dashboard.php#L453-L498) trên DDSS.
   - Mở Cổng Hội đồng Xác minh [`src/dean/support-cases.php`](file:///home/wann/Projects/Smart-Thesis/src/dean/support-cases.php): Phân công cán bộ thụ lý độc lập (**bảo vệ COI Guard** — chặn tuyệt đối việc phân công chính giảng viên bị phản ánh làm người thụ lý), ban hành quyết định hỗ trợ hoặc gia hạn nộp mốc tiến độ kịp thời.

---

## 3. ĐỐI CHIẾU CÁC TUYÊN BỐ NGHIỆP VỤ HỌC VỤ & KỸ THUẬT

| Lĩnh vực nghiệp vụ | Quy chuẩn văn bản / Quy định đối chiếu | Hiện trạng triển khai tại commit `3c06e5c` | Đánh giá |
| :--- | :--- | :--- | :--- |
| **Sàn điều kiện Khóa luận** | Quy định Điều 3: Điểm GPA $\ge 2.80$, Điểm rèn luyện $\ge 80$, tích lũy đủ tín chỉ quy định. | Phản ánh qua cờ thẩm quyền Core `eligible_for_defense` trong CSDL kết hợp các module đánh giá điều kiện; không có trường hợp sinh viên chưa đạt điều kiện mà được tự động cấp phép làm khóa luận. | **Chuẩn xác** |
| **Định mức hướng dẫn** | Quy định Điều 5: Bảng định mức theo chức danh (GS: 10, PGS: 8, TS: 6, ThS: 4-5). | Quản lý tải tại DDSS qua bảng định mức có nguồn (`POLICY-TWIN-CNTT-HK1-2026`), tính toán phương sai tải ($11.960$), trung bình $6.8$ SV/GV, kiểm soát chặt chẽ trần 10 SV/GV. | **Chuẩn xác** |
| **Chấm điểm & Mở khóa điểm** | Luồng bảo vệ hội đồng, điểm finalized độc lập. Muốn sửa phải làm đơn mở khóa. | Phiếu chấm hợp nhất [`UnifiedGradingForm.php`](file:///home/wann/Projects/Smart-Thesis/src/modules/Evaluation/Presentation/UnifiedGradingForm.php), phân quyền mở khóa điểm qua Ban Chủ nhiệm Khoa (`src/admin/unlock_requests.php`, `src/lecturer/approve_unlock.php`) có nhánh từ chối rõ ràng. | **Chuẩn xác** |
| **AI Advisory (Phi quyền uy)** | Nguyên tắc: `AI = ADVISORY (NON-AUTHORITATIVE)`. | Gợi ý hybrid (0.5 BM25/keyword + 0.5 Gemini vector embedding), tự động graceful degradation về heuristic khi API ngoài không khả dụng; không bao giờ tự ý quyết định học vụ. | **Chuẩn xác** |
| **Trust & On-Chain Sepolia** | Post-fact verification, zero PII on-chain, chữ ký số Ed25519 & TSA RFC 3161. | Giao dịch thật đã được ký và phát hành lên Ethereum Sepolia Testnet với Merkle Tree root, tx_hash công khai, xác thực tức thì qua trang công khai [`verify-academic-credential.php`](file:///home/wann/Projects/Smart-Thesis/src/verify-academic-credential.php). | **Chuẩn xác** |
| **Thiết kế UI/UX** | Executive Bento Architecture, Dark North Star Card, Deep rounded geometry. | Đồng bộ 100% tại `admin/academic-credentials.php`, `academic-documents.php`, `admin/internship_monitor.php`, `dean/dashboard.php`, `student/supervision-support.php`, `dean/support-cases.php`. | **Chuẩn xác** |

---

## 4. TỔNG HỢP KIỂM THỬ HỒI QUY (TEST EVIDENCE)

Tất cả các bộ kiểm thử đều được kiểm chứng và đạt kết quả tối đa:

```
========================================================================================
BỘ KIỂM THỬ CÔ LẬP & CHÍNH SÁCH (CHẠY TRÊN HOST & CONTAINER):
1. test_academic_document_templates.php:     37/37 PASS (100% Templates CTUT 339)
2. test_ddss_academic_intelligence.php:      93/93 PASS (Optimization, Variance, Funnel)
3. test_ddss_regulatory_policy.php:          97/97 PASS (Quota, Rank Tier, COI Rules)
4. SupervisionSupportPolicy unit checks:      4/4   PASS (SLA 3 ngày, 5 tiêu chí)
----------------------------------------------------------------------------------------
BỘ KIỂM THỬ TÍCH HỢP HỆ THỐNG TRÊN DOCKER TWIN (st-twin-web-20261102):
5. test_onchain_anchoring_flow.php:          17/17 PASS (Sepolia Hash & Merkle Valid)
6. test_candidate_discovery_optin.php:        7/7  PASS (Privacy & Candidate Toggle)
7. test_enterprise_routes_activation.php:     6/6  PASS (Enterprise B2B Portals)
8. test_ddss_ui.php:                         16/16 PASS (Zero mock, Zero .innerHTML, CSRF)
========================================================================================
TỔNG CỘNG:                                  277/277 TESTS PASS (100% HOÀN HẢO)
========================================================================================
```

---

## 5. HƯỚNG DẪN DEMO & HỒ SƠ BÁO CÁO CHO ĐỒ ÁN

- **Mốc commit chính thức**: `3c06e5c` trên nhánh `final`.
- **Tài khoản demo khuyến nghị**:
  - **Trưởng Khoa (Dean)**: `dean3` / `rzHJTeN5J0LkA0Pszqr3D26Do19k0Q` (Truy cập DDSS và Hội đồng Xác minh).
  - **Phó Trưởng Khoa (Dean)**: `dean7` / `rzHJTeN5J0LkA0Pszqr3D26Do19k0Q`.
  - **Quản trị viên (Admin)**: `admin2` / `rzHJTeN5J0LkA0Pszqr3D26Do19k0Q` (Cấp chứng nhận On-chain & Giám sát thực tập).
  - **Giảng viên (Lecturer)**: `gv001` (hoặc giảng viên hướng dẫn trong đợt 1, tiếp nhận yêu cầu liên lạc).
  - **Sinh viên (Student)**: Sinh viên khóa luận hoàn tất `#764` (`sv1960`) xem chứng nhận điện tử và sinh viên đợt 1 gửi phản hồi e-Profile.
- **Kịch bản Demo trực tiếp**: Xem artifact [`KICH_BAN_THUYET_MINH_ONCHAIN_DDSS.md`](file:///home/wann/.gemini/antigravity/brain/1dacb98a-fbfe-4463-a20a-2905e0bf530b/KICH_BAN_THUYET_MINH_ONCHAIN_DDSS.md).
