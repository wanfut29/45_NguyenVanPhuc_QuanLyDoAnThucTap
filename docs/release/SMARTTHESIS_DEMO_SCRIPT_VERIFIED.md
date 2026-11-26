# SMART-THESIS — Verified Academic Defense Demonstration Script (15 Minutes)

**Document ID:** `SMARTTHESIS_DEMO_SCRIPT_VERIFIED`  
**Date:** 2026-10-30  
**Author:** Academic Demonstration Verification Specialist & Principal Release Engineer  
**Scope:** Verified, Step-by-Step Presentation Script for Graduation Evaluation Committee.  
**Target Environment:** `http://127.0.0.1:18086`  
**Branch:** `codex/smartthesis-final-release-review`  

---

## 1. Demonstration Protocol & Ground Rules

1. **Academic Project Classification:** Smart-Thesis is a student software engineering capstone project. All demonstrated data originates from an isolated, repeatable synthetic database (`st_cert_grading_20261017_defense01`).
2. **Authority Hierarchy:**
   - **Academic Core:** Authoritative for all academic statuses, registrations, and official grading.
   - **DDSS & AI:** Advisory only; provides decision support, simulation, and matching without altering official student records.
   - **Digital Trust:** Post-fact cryptographic integrity verification via SHA-256 Merkle proofs and test digital signatures.
3. **Synthetic Credentials Notice:** Demonstration accounts (`dean1`, `lecturer1`, `student1`, `admin`, `ddss_enterprise1`) use standard local test credentials (`password`) configured in `/task-evidence/accounts.json`. Never use or enter real personal credentials.

---

## 2. 15-Minute Timeline Overview

```
┌──────────────┬──────────────────────────────────────────────────────────┬──────────┐
│ Time Window  │ Scene & Demonstration Persona                            │ Duration │
├──────────────┼──────────────────────────────────────────────────────────┼──────────┤
│ 00:00 - 02:00│ Scene 1: System Scope, Architecture & Academic Context   │ 2.0 min  │
│ 02:00 - 05:30│ Scene 2: Dean Executive Decision Support (DDSS)          │ 3.5 min  │
│ 05:30 - 08:30│ Scene 3: Lecturer Supervision & Grading Workflow         │ 3.0 min  │
│ 08:30 - 11:00│ Scene 4: Student Topic Discovery & Academic Credential   │ 2.5 min  │
│ 11:00 - 12:30│ Scene 5: Public Credential Tamper Verification           │ 1.5 min  │
│ 12:30 - 14:00│ Scene 6: Enterprise Collaboration & Tenant Isolation     │ 1.5 min  │
│ 14:00 - 15:00│ Scene 7: Committee Q&A & Engineering Verification Wrap-Up│ 1.0 min  │
└──────────────┴──────────────────────────────────────────────────────────┴──────────┘
```

---

## 3. Step-by-Step Defense Presentation Script

### Scene 1: Introduction & System Scope (00:00 – 02:00)
- **Role / Actor:** Presenter (Graduation Candidate)
- **URL:** `http://127.0.0.1:18086/index.php`
- **Action:**
  1. Open the browser at the system homepage.
  2. Point out the official project identity: CTUT Thesis Management, responsive top navigation bar, and clean typography.
  3. Address the evaluation committee:
     > *"Kính thưa Hội đồng đánh giá, Smart-Thesis là hệ thống quản lý học bổng, đề tài, khóa luận và thực tập tốt nghiệp. Kiến trúc hệ thống phân tách nghiêm ngặt: Core Học vụ giữ quyền quyết định chính thức; DDSS hỗ trợ phân tích và mô phỏng; và phân hệ Tin cậy cung cấp bằng chứng toàn vẹn dữ liệu mã hóa. Toàn bộ kịch bản hôm nay được thực thi trực tiếp trên môi trường synthetic độc lập."*

---

### Scene 2: Dean Executive Decision Support (DDSS) (02:00 – 05:30)
- **Role / Actor:** Dean / Trưởng Khoa (`dean1` / `password`)
- **URL:** `http://127.0.0.1:18086/dean/dashboard.php`
- **Action & Controls:**
  1. Log in with `dean1`.
  2. Confirm active context: **Khoa CNTT — Đợt HK1 2025-2026**.
  3. Point out the **Audited Scope Badge**: `DỮ LIỆU SYNTHETIC · DEMO` backed by POSIX `0600` isolated registry security.
  4. Walk through the **6 Executive Panes**:
     - **Tab 1 — Phễu tiến độ (`funnel`):** Displays the 6 academic gates from topic registration to defense completion with real cohort counts.
     - **Tab 2 — Tải & Cân bằng (`workload`):** Visualizes supervision quotas across lecturers based on versioned reference policies.
     - **Tab 3 — Tự khai và yêu cầu (`skill_gap`):** Demonstrates student self-declared skills matching against topic requirements without unverified ML extrapolation.
     - **Tab 4 — What-if (`simulation`):**
       - Select scenario: **"Thay đổi chỉ tiêu hướng dẫn"** (`quota`).
       - Observe that the form displays **absolute slot numeric inputs** for each lecturer (`quota-<id>-thesis`, etc.).
       - Adjust lecturer 2 thesis quota from `5` to `7`.
       - Click **"Chạy mô phỏng"** (`#btnRunSimulation`).
       - Show that the calculation is processed server-side via `POST /api/dean/ddss_simulate.php` by `DdssPresentationBridge`, rendering projected workload variance and feasibility status without altering database records.
     - **Tab 5 — Minh chứng tin cậy (`trust`):** Audit trail of decision digests and cryptographic integrity snapshots.
     - **Tab 6 — Thực nghiệm synthetic (`research`):** Empirical benchmark results documenting the 36 paired test cases (DFS baseline vs bounded local balancing; 21 improved, 9 infeasible, 6 undetermined).

---

### Scene 3: Lecturer Supervision & Grading Workflow (05:30 – 08:30)
- **Role / Actor:** Lecturer / Giảng viên (`lecturer1` / `password`)
- **URL:** `http://127.0.0.1:18086/lecturer/dashboard.php`
- **Action & Controls:**
  1. Log in as `lecturer1`.
  2. Demonstrate immediate dashboard rendering with active registration round: **HK1 2025-2026** (proving complete resolution of `DEF-ACAD-ROUND-SEMESTER-SYNTHETIC`).
  3. Navigate to student topic supervision: review assigned students and submission milestones.
  4. Open thesis evaluation form (`/lecturer/grading_form.php`):
     - Enter criterion scores according to the academic evaluation rubric.
     - Click **"Lưu bản nháp"** (Save Draft).
     - Explain to the committee:
       > *"Bản ghi điểm được kiểm tra giới hạn điểm hợp lệ theo Core Invariants (CORE-001). Bản nháp được lưu kèm định danh giảng viên (`actor_id`) và mã băm SHA-256 (`request_hash`, `payload_hash`) để chống giả mạo và chống replay; hệ thống ghi log audit vào cơ sở dữ liệu mà không cần tạo chữ ký khóa bất đối xứng cho từng bản thảo."*

---

### Scene 4: Student Topic Discovery & Academic Credential (08:30 – 11:00)
- **Role / Actor:** Student / Sinh viên (`student1` / `password`)
- **URL:** `http://127.0.0.1:18086/student/topics.php`
- **Action & Controls:**
  1. Log in as `student1`.
  2. Open topic search (`/student/topics.php`). Focus the search bar: show that it exposes an accessible name `aria-label="Tìm kiếm đề tài hoặc giảng viên"` (`DEF-A11Y-FORM-LABELS` resolved).
  3. Perform a keyword search: show BM25 local lexical results with transparent provenance (`skill_provenance: SELF_DECLARED`).
  4. Navigate to **"Chứng nhận của tôi"** (`/student/academic-credential.php`):
     - Display the Electronic Academic Credential.
     - Emphasize to the committee:
       > *"Chứng nhận hoàn tất học thuật này là bản ghi độc lập, chỉ được tạo ra khi sinh viên đã hoàn thành bảo vệ và chốt điểm chính thức. Nó hoàn toàn tách biệt với hồ sơ cá nhân tự quản lý (`profile.php`)."*
     - Note the active token and click **"Xác minh công khai"**.

---

### Scene 5: Public Credential Tamper Verification (11:00 – 12:30)
- **Role / Actor:** Public Auditor / Unauthenticated User
- **URL:** `http://127.0.0.1:18086/verify-academic-credential.php?token=<verification_id>`
- **Action & Controls:**
  1. Open an incognito browser window (zero session cookies).
  2. Load the public verification URL.
  3. Highlight the transparent security card:
     - **Trạng thái:** `ACTIVE` (Bản ghi hợp lệ từ nhà trường).
     - **Luồng:** `KLTN` (Khóa luận tốt nghiệp).
     - **Bảo chứng minh bạch:** Thông báo rõ: *"Xác minh từ bản ghi nhà trường; ACTIVE không tự khẳng định neo blockchain"*.
     - **Trạng thái chuỗi:** `Blockchain: NOT_ANCHORED` (Minh bạch rằng môi trường demo đang sử dụng Merkle tree nội bộ, không giả mạo giao dịch Ethereum Sepolia).
  4. Demonstrate tamper resistance: modifying a single token character immediately returns HTTP 404 *"Không tìm thấy chứng nhận công khai"*.

---

### Scene 6: Enterprise Collaboration & Tenant Isolation (12:30 – 14:00)
- **Role / Actor:** Enterprise Partner (`ddss_enterprise1` / `password`) & Unassigned User
- **URL:** `http://127.0.0.1:18086/enterprise/dashboard.php`
- **Action & Controls:**
  1. Log in as `ddss_enterprise1`.
  2. The enterprise dashboard opens successfully with **HTTP 200 OK**:
     - Displays corporate profile (*"FPT Software"*).
     - Lists active co-supervised internship topics and intern rosters.
  3. Demonstrate fail-closed security:
     - Attempt login or navigation with unassigned user `ddss_enterprise_unbound`.
     - System immediately blocks access with **HTTP 403 `ENTERPRISE_RESOURCE_DENIED`**.
     - Explain: *"Tài khoản doanh nghiệp chỉ được truy cập dữ liệu khi có quan hệ xác lập rõ ràng từ Giáo vụ/Khoa qua `/admin/enterprise-memberships.php`. Phân quyền này ngăn ngừa hoàn toàn rò rỉ dữ liệu chéo giữa các doanh nghiệp."*

---

### Scene 7: Committee Q&A & Wrap-Up (14:00 – 15:00)
- **Role / Actor:** Presenter
- **Action:** Conclude demonstration and open floor for committee questions.
  - Summarize that all 37 mandatory regression suites pass, multi-browser tests succeed on Chromium and Firefox, and database integrity is maintained with zero core schema alterations.

---

## 4. Offline Resilience & Fallback Matrix

| Subsystem | Online Production Mode | Local Defense Demonstration Fallback | Behavioral Truth |
| :--- | :--- | :--- | :--- |
| **Gemini AI** | Google Gemini Live API | `GEMINI_API_KEY=""` (Not configured) | Local BM25 lexical ranking; transparent provenance records `retrieval_mode: LEXICAL`. |
| **Vector DB** | Qdrant gRPC instance | Offline | Optional suite gracefully reports `BLOCKED_OPTIONAL (Exit 77)`. |
| **Blockchain** | Sepolia Smart Contract | Local RFC 6962 Merkle tree | UI displays `NOT_ANCHORED`. SHA-256 root verified locally. |
| **Database** | Remote replica | Local post-remediation dump | Restored in **6.44 seconds** via `mysql -u root -p`. |

