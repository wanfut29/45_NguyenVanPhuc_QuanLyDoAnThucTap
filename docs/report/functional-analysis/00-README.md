# Bộ Tài Liệu Phân Tích Chi Tiết Chức Năng Hệ Thống Smart-Thesis

Bộ tài liệu này cung cấp phân tích nghiệp vụ, kiến trúc, Use Case, thuật toán, bằng chứng mã nguồn và nội dung chuẩn báo cáo đồ án tốt nghiệp cho toàn bộ hệ thống **Smart-Thesis**, được xây dựng trực tiếp từ khảo sát mã nguồn thực tế, lược đồ cơ sở dữ liệu `database/schema_canon_v3.sql` và kiểm chứng đối chiếu với tài liệu audit/thiết kế hiện có của dự án.

---

## 1. Số Liệu Tổng Hợp Xác Minh Thực Tế

| Chỉ số kiểm kê | Giá trị xác minh | Phạm vi / Cơ sở đối chiếu |
|---|---:|---|
| Số lượng tác nhân nghiệp vụ & kỹ thuật | **9** | 7 vai trò đăng nhập (`Role.php`) + Public Verifier + External Systems/Cron |
| Số lượng nhóm chức năng | **20** | Bao phủ `G01` đến `G20` (không trùng lặp theo cổng giao diện) |
| Số lượng chức năng chính (`FN`) | **97** | Định danh duy nhất `FN-G01-01` đến `FN-G20-05` |
| Số lượng chức năng con nghiệp vụ | **259** | Định danh thống nhất dạng `FN-Gxx-yy.z` |
| Số lượng yêu cầu chức năng (`FR`) | **97** | Ánh xạ 1-đối-1 từ `FR-G01-01` đến `FR-G20-05` |
| Số lượng Use Case chuẩn hóa (deduplicated) | **85** | Trong đó **73** Use Case trọng yếu và 12 Use Case bổ trợ (bao phủ 97/97 `FN`) |
| Số lượng quy tắc nghiệp vụ (`BR`) | **288** | Trích xuất từ xử lý nghiệp vụ thực tế và đối chiếu quy chế |
| Số lượng bảng cơ sở dữ liệu (`SCHEMA-CANON-V3`) | **57** | 545 cột, 100 khóa ngoại vật lý, 0 bảng cô lập (`utf8mb4_unicode_ci`) |
| Số lượng tệp PHP ứng dụng được kiểm kê | **882** | Loại trừ `vendor/` và `tests/`, cộng thêm 8 JS, 3 Cron và 5 tệp đa ngôn ngữ |
| Số lượng kịch bản kiểm thử (`src/tests/`) | **127** | 55 tệp đăng ký trong `run_all.php` + 72 tệp kiểm thử chạy độc lập |
| Số lượng sơ đồ thiết kế UML / BFD | **30** | 29 mã nguồn PlantUML + 1 tài liệu hướng dẫn dựng đối tượng StarUML |

---

## 2. Cấu Trúc Thư Mục Và Thứ Tự Đọc Khuyến Nghị

### Tài liệu tổng hợp gốc (`docs/report/functional-analysis/`)
1. [00-README.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/00-README.md) — Chỉ mục điều hướng và số liệu tổng quan.
2. [01-SYSTEM-OVERVIEW.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/01-SYSTEM-OVERVIEW.md) — Bối cảnh, bài toán, vòng đời toàn trình và phân tích tính toàn vẹn nghiệp vụ (`SCHOOL_AUTHORITATIVE`, `AI_SUGGESTED`, `VERIFICATION_ONLY`).
3. [02-ACTOR-ANALYSIS.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/02-ACTOR-ANALYSIS.md) — Phân tích chi tiết 9 tác nhân, mục tiêu, phạm vi dữ liệu và quan hệ liên tác nhân.
4. [03-FUNCTION-CATALOG.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/03-FUNCTION-CATALOG.md) — Danh mục đầy đủ 20 nhóm, 97 chức năng chính và 259 chức năng con.
5. [04-FUNCTIONAL-DECOMPOSITION.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/04-FUNCTIONAL-DECOMPOSITION.md) — Phân rã chức năng Mức 0–3 và ma trận phụ thuộc liên nhóm.
6. [05-FUNCTIONAL-REQUIREMENTS.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/05-FUNCTIONAL-REQUIREMENTS.md) — Hệ thống hóa 97 yêu cầu chức năng `FR-G01-01`..`FR-G20-05`.
7. [06-BUSINESS-PROCESSES.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/06-BUSINESS-PROCESSES.md) — Phân tích 8 quy trình nghiệp vụ xuyên suốt (`BP-01`–`BP-08`).
8. [07-BUSINESS-RULES.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/07-BUSINESS-RULES.md) — Danh mục hợp nhất 288 quy tắc nghiệp vụ và đối chiếu tình trạng dự thảo quy chế.
9. [08-USE-CASE-CATALOG.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/08-USE-CASE-CATALOG.md) — Danh mục 85 Use Case không trùng lặp kèm quan hệ UML (`include`/`extend`/`generalization`).
10. [09-PERMISSION-MATRIX.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/09-PERMISSION-MATRIX.md) — Ma trận phân quyền Tác nhân × Chức năng và bằng chứng kiểm soát truy cập trên 197 endpoint.
11. [10-ALGORITHMS-AND-TECHNOLOGIES.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/10-ALGORITHMS-AND-TECHNOLOGIES.md) — Phân tích sâu 15 thuật toán, mô hình AI/DDSS và chuẩn mật mã/Blockchain.
12. [11-REQUIREMENT-TRACEABILITY.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/11-REQUIREMENT-TRACEABILITY.md) — Ma trận truy vết yêu cầu hai chiều đủ 9 cột.
13. [12-IMPLEMENTATION-STATUS.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/12-IMPLEMENTATION-STATUS.md) — Báo cáo trạng thái triển khai 6 mức chuẩn và sai lệch Tài liệu – Mã nguồn.
14. [13-REPORT-READY-CONTENT.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/13-REPORT-READY-CONTENT.md) — Nội dung viết sẵn theo văn phong báo cáo đồ án tốt nghiệp thuần túy.
15. [14-VALIDATION-REPORT.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/14-VALIDATION-REPORT.md) — Kết quả chạy công cụ kiểm định chéo tự động trên toàn bộ 72 tệp tài liệu.
16. [15-SOURCE-EVIDENCE.md](file:///home/wann/Projects/Smart-Thesis/docs/report/functional-analysis/15-SOURCE-EVIDENCE.md) — Hồ sơ bằng chứng kỹ thuật độc lập (57 bảng SQL, 197 endpoint, 435 tệp module, 127 bài test).

### Thư mục chuyên đề chi tiết
- **`functions/` (20 tệp `G01`–`G20`):** Đặc tả sâu từng chức năng theo đúng cấu trúc 19 mục (`a.`–`s.`), tách biệt phần bằng chứng mã nguồn sang mục `s.`.
- **`use-cases/` (6 tệp `UC-01`–`UC-06`):** Đặc tả chi tiết 85 Use Case theo bảng chuẩn 13 thuộc tính.
- **`diagrams/` (30 tệp):** Mã nguồn PlantUML phân rã theo cụm nghiệp vụ (`BFD-00`, `UC-00..06`, `ACT-01..08`, `SEQ-01..08`, `STM-01..05`) kèm `00-DIAGRAM-INDEX-AND-STARUML-GUIDE.md` để dựng lại chính xác trên StarUML.
