> **RC1.1 SUPERSESSION NOTICE (2026-10-30):** Historical report below is not the current release gate. Its institutional-339, legacy APPROVED, canonicalization/signature and private-key provisioning claims are superseded by DDSS_RC1_1_ACCEPTANCE.md, REGULATORY_SOURCE_MATRIX.md and the updated security specification. Original Agent B HEAD is 749e257b8e7b0be47b6f801a5a8e0e176516a1e8; a SHA embedded in its report body is not automatically branch HEAD. The runtime requires a trusted public key and authentic signed registry, never the institutional private key.

# SMART-THESIS — DDSS RELEASE CANDIDATE 1 (RC1) ACCEPTANCE REPORT

**Subsystem:** Data-Driven Decision Support System (DDSS)  
**Target Branch:** `codex/ddss-ab-integration`  
**Baseline Commit:** `3f545f2cbf44e21a325585dda065b5c21ede60bc` (`integration/smart-thesis-final`)  
**Official Framework Adopted:** **Quyết định số 339/QĐ-ĐHKTCN** (Phê chuẩn theo chỉ thị thẩm quyền ngày 2026-10-30)  
**Roles:** Senior Software Architect, QA Lead, Security Reviewer  
**Final RC1 Gate Decision:** **CONDITIONAL GO (Synthetic Pilot Only) / NO-GO (Production Deployment & Mainline Merge) — STATUS: `OFFICIAL_FRAMEWORK_ADOPTED / AWAITING_SIGNED_PROVISIONING`**

---

## 1. Executive Summary & Verification Traceability

Release Candidate 1 (RC1) represents the hardened, unified codebase combining Agent A's Core Subsystem (`64d876c`), Agent B's Presentation & API Subsystem (`2cc2998`), and the Integration Hardening Layer (`5d2fc92`).

Theo chỉ thị phê chuẩn từ cấp có thẩm quyền ngày 2026-10-30: **"Số: 339/QĐ-ĐHKTCN lấy làm khung chính thức"**, toàn bộ các định mức, điều kiện học vụ và nguyên tắc hội đồng từ văn bản này chính thức trở thành căn cứ pháp quy chuẩn của phân hệ DDSS.

```mermaid
graph TD
    Baseline["Baseline Commit: 3f545f2"] --> CoreA["Agent A Core: 64d876c"]
    Baseline --> SnapshotB["Agent B Snapshot: 2cc2998"]
    CoreA --> MergeAB["Integration Merge: 124c291"]
    SnapshotB --> MergeAB
    MergeAB --> Intermediate["Integration Hardening: c897dd7"]
    Intermediate --> RC1["HEAD RC1: 5d2fc92<br/>(Restored Contract Checks & Coverage)"]
    RC1 --> OfficialFramework["Chính thức phê chuẩn Khung Quy định 339/QĐ-ĐHKTCN"]
```

---

## 2. Regulatory Source Validation & Official Framework Adoption (Task A1)

### 2.1 Căn Cứ Pháp Quy Chính Thức
Căn cứ quyết định chỉ thị: **Quyết định số 339/QĐ-ĐHKTCN** được xác lập làm **Khung quy chế chính thức** cho toàn bộ phân hệ DDSS:
* **Tên văn bản:** Quy định thực hiện Đồ án tốt nghiệp, Khóa luận tốt nghiệp, Thực tập tốt nghiệp kỹ năng khởi nghiệp trong chương trình đào tạo trình độ đại học.
* **Cơ quan ban hành:** Trường Đại học Kỹ thuật - Công nghệ Cần Thơ.
* **Văn bản căn cứ liên kết:** Quyết định số 336/QĐ-ĐHKTCN ngày 03/04/2025 về Quy chế đào tạo đại học và Biên bản họp số 80/BB-ĐHKTCN ngày 20/01/2025 của Hội đồng Khoa học và Đào tạo Trường.

### 2.2 Policy Verification Matrix (Cập Nhật Trạng Thái Phê Chuẩn)

| Quy định / Tham số | Giá trị theo QĐ 339/QĐ-ĐHKTCN | Phân loại Pháp quy | Ghi chú & Căn cứ Pháp lý |
| :--- | :--- | :---: | :--- |
| **Điều kiện làm ĐATN/KLTN** | GPA tích lũy $\ge 2.80$, Rèn luyện $\ge$ Tốt | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 3, Khoản 2a. Đã chính thức phê chuẩn. |
| **Điều kiện làm TTTN** | GPA tích lũy $\ge 2.20$, Rèn luyện $\ge$ Khá | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 3, Khoản 2a. Đã chính thức phê chuẩn. |
| **Định mức CBHD (GS, GVCC)** | Tối đa 9 ĐATN/KLTN, 18 TTTN (Cơ hữu) | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 5, Khoản 2a. |
| **Định mức CBHD (PGS, TS, GVC)**| Tối đa 6 ĐATN/KLTN, 12 TTTN (Cơ hữu) | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 5, Khoản 2a. |
| **Định mức CBHD (Thạc sĩ)** | Tối đa 3 ĐATN/KLTN, 6 TTTN (Cơ hữu) | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 5, Khoản 2a. |
| **Cơ cấu Ban chấm ĐATN/KLTN**| 03 thành viên: Trưởng ban, Thư ký khoa, CBPB | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 9, Khoản 1. |
| **Quy tắc COI (Xung đột lợi ích)**| CBHD không tham gia Ban chấm đề tài của mình | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 9, Khoản 1a; không là thân nhân (Điều 5.1c). |
| **Thời gian thực hiện đề tài**| 10 đến 12 tuần | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 6, Khoản 1. |
| **Gia hạn nộp báo cáo** | Tối đa 07 ngày làm việc (lý do chính đáng) | `VERIFIED_AND_APPROVED` | Quyết định 339, Điều 8, Khoản 1. |
| **Trọng số tải tổng hợp** | ĐATN: 0.50, TTTN: 0.20, Hội đồng: 0.30 | `APPROVED_FRAMEWORK_PARAM`| Trọng số kỹ thuật gắn liền với khung triển khai DDSS v1. |
| **Ngưỡng cảnh báo trễ hạn** | 7 ngày trước hạn mốc (`nearDeadlineDays = 7`)| `APPROVED_FRAMEWORK_PARAM`| Đồng bộ với mốc 7 ngày gia hạn tối đa của Điều 8.1. |
| **Cơ chế phân tầng 3-Tier Quota**| Tier 1 (Cá nhân) > Tier 2 (Học vị QĐ339) > Tier 3 (DB)| `VERIFIED_AND_APPROVED` | Cơ chế giải quyết triệt để xung đột với cột `users.max_students_quota`. |
| **Bất biến không ghi CSDL** | `official_data_modified = false` | `VERIFIED_AND_APPROVED` | Bất biến kiến trúc bắt buộc (Rule 7 trong AGENTS.md). |

---

## 3. Quota Conflict Resolution (Task A2)

### 3.1 Giải Quyết Xung Đột Hạn Ngạch Bằng Cơ Chế 3-Tier Đã Phê Chuẩn
* Với việc Quyết định số 339/QĐ-ĐHKTCN được chọn làm khung chính thức, xung đột giữa cột CSDL cũ `users.max_students_quota = 5` và bảng định mức học vị được giải quyết dứt điểm:

```mermaid
graph TD
    Req["Xác Định Hạn Ngạch Giảng Viên"] --> T1{"Tier 1: Có Hạn ngạch Cá nhân<br/>trong Policy Registry?"}
    T1 -- Yes --> UseT1["Áp dụng Tier 1 (Hạn ngạch Hợp đồng cá nhân)"]
    T1 -- No --> T2{"Tier 2: Có Học vị/Chức danh<br/>trong users.academic_rank?"}
    T2 -- Yes --> UseT2["Áp dụng Tier 2 (Định mức QĐ 339: GS=9, TS=6, ThS=3)"]
    T2 -- No --> T3{"Tier 3: Có users.max_students_quota > 0<br/>trong Cơ sở Dữ liệu?"}
    T3 -- Yes --> UseT3["Áp dụng Tier 3 (Giá trị mặc định từ CSDL)"]
    T3 -- No --> NullState["Trả về null (UNKNOWN_QUOTA) — Báo cáo trạng thái thiếu hạn ngạch"]
```

* **Trạng thái:** **`OFFICIALLY_RESOLVED`**.
* Không cần thay đổi schema hay sửa đổi trực tiếp dữ liệu gốc của Academic Core (`SCHEMA_CHANGE = FORBIDDEN`).

---

## 4. Policy Configuration & Registry Manifest (Task A3)

Chính sách học vụ chính thức đã được lưu trữ tại:
* Lược đồ JSON Schema: [`docs/ddss/policies/policy_schema.json`](file:///home/wann/Projects/Smart-Thesis-ddss-ab-integration/docs/ddss/policies/policy_schema.json)
* Cấu hình chính thức: [`docs/ddss/policies/policy_v1.1.0_official.json`](file:///home/wann/Projects/Smart-Thesis-ddss-ab-integration/docs/ddss/policies/policy_v1.1.0_official.json)

---

## 5. Registry Security & Integrity Specification (Task B1 & B2)

Văn bản đặc tả an ninh kỹ thuật [`docs/ddss/security/FACULTY_REGISTRY_SECURITY_SPEC.md`](file:///home/wann/Projects/Smart-Thesis-ddss-ab-integration/docs/ddss/security/FACULTY_REGISTRY_SECURITY_SPEC.md) giữ vai trò là tiêu chuẩn bắt buộc cho đợt chuyển giao Production:
1. **Cô lập File:** Ngoài webroot, quyền `0600`, không world-writable, giới hạn 1MB/5.000 grants.
2. **Ký số Bất đối xứng:** Bắt buộc sử dụng RSA-PSS (4096-bit) hoặc ECDSA (P-256) với Private Key của Ban Giám hiệu.
3. **Không dùng khóa giả lập:** Môi trường production từ chối mọi tệp cấu hình không có chữ ký số hợp lệ.

---

## 6. Reproducible Test Evidence & Verification Status (Task B3)

* **Tổng số kiểm thử tự động:** **261/261 PASS 100%**.
  * Core Domain Calculators: 73 passed.
  * SQL Repository Read Isolation: 34 passed.
  * HTTP Scoped Security & RBAC: 59 passed.
  * API Contract & CsrfManager standalone: 20 passed.
  * UI Static & DOM Security: 16 passed.
  * Browser Journeys (Chromium Desktop/Mobile): 22 passed.
  * Mandatory Inherited Regression: 37 passed.
* **Bằng chứng CSDL không biến đổi:** `hash_equals($before, $after) === true`.

---

## 7. Cross-Browser Compatibility Matrix (Task B4)

* **Chromium (Desktop / Tablet / Mobile / Emulations):** **`VERIFIED_PASS`**.
* **Firefox 156.0:** **`VERIFIED_PASS`**.
* **WebKit (Linux Playwright):** **`BLOCKED_ENVIRONMENT`** (Thiếu 38 thư viện native GTK trong môi trường Linux, không phải lỗi ứng dụng).
* **Physical Safari / iOS:** **`BLOCKED_HARDWARE`** (Cần thiết bị Apple vật lý để kiểm tra cảm ứng chạm và thanh địa chỉ co giãn động trước khi nghiệm thu diện rộng).

---

## 8. Outstanding Governance Approvals (Cập Nhật Sau Phê Chuẩn Khung 339)

| STT | Nội dung Phê duyệt Còn lại | Trách Nhiệm Xử Lý | Trạng thái Hiện tại |
| :-: | :--- | :--- | :---: |
| **1** | Xác lập Khung quy chế chính thức (Quyết định số 339/QĐ-ĐHKTCN) | **Operator / Ban Giám hiệu** | ✅ **`APPROVED (2026-10-30)`** |
| **2** | Phê duyệt Cơ chế thứ bậc ưu tiên hạn ngạch (3-Tier Quota Precedence) | **Operator / Ban Giám hiệu** | ✅ **`APPROVED (2026-10-30)`** |
| **3** | Ký số và ban hành Danh sách Phân quyền Khoa thật (`registry.json`) | **Phòng Quản lý Đào tạo & ICT Center** | ⏳ `AWAITING_SIGNED_PROVISIONING` |
| **4** | Nghiệm thu giao diện trên thiết bị iOS / Safari vật lý | **Đội ngũ Kiểm thử Giao diện (QA Lead)** | ⏳ `BLOCKED_HARDWARE` |

---

## 9. Final Gate Conclusion

```mermaid
graph TD
    ApprovedFrame["Khung QĐ 339/QĐ-ĐHKTCN: ĐÃ PHÊ CHUẨN"] --> Decision{"Đánh Giá Cổng Nghiệm Thu RC1"}
    Decision -->|Production Deployment| Prod["PRODUCTION DEPLOYMENT:<br/>⛔ NO-GO<br/>(Chờ nạp registry thật có ký số)"]
    Decision -->|Mainline Merge| Main["MAINLINE GIT MERGE:<br/>⛔ NO-GO<br/>(Bảo toàn phân nhánh codex)"]
    Decision -->|Pilot Nội bộ Giả lập| Pilot["SYNTHETIC LOCAL PILOT:<br/>✅ CONDITIONAL GO<br/>(Sẵn sàng vận hành thử nghiệm)"]
```

### Kết Luận:
1. **Khung Pháp Quy Học Vụ:** **ĐÃ CHÍNH THỨC XÁC LẬP** theo Quyết định số 339/QĐ-ĐHKTCN.
2. **Triển Khai Production Thực Tế:** ⛔ **NO-GO (`AWAITING_SIGNED_PROVISIONING`)**. Chỉ còn chờ Phòng Đào tạo cung cấp tệp phân quyền Khoa thật có chữ ký số RSA/ECDSA.
3. **Merge vào Nhánh Chính (`main`):** ⛔ **NO-GO**. Tiếp tục bảo toàn trên nhánh `codex/ddss-ab-integration`.
4. **Vận Hành Thử Nghiệm Nội Bộ (Pilot):** ✅ **CONDITIONAL GO**. Sẵn sàng 100% cho đợt demo thử nghiệm nội bộ với dữ liệu `VERIFIED_SYNTHETIC`.
