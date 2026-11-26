# Smart-Thesis — Hệ thống Quản lý Đồ án, Thực tập Đại học tích hợp AI và Blockchain

> **Học phần:** Đồ án 3 — Ngành Kỹ thuật phần mềm, Khoa Công nghệ thông tin, Trường Đại học Kỹ thuật -- Công nghệ Cần Thơ (CTUT)  
> **STT:** `45` · **Sinh viên thực hiện:** Nguyễn Văn Phúc (`KTPM2311006`) · **Giảng viên hướng dẫn:** ThS. Phạm Thị Thùy Linh  
> **Mã gói nộp bài:** `45_NguyenVanPhuc_QuanLyDoAnThucTap`

---

## 1. Giới thiệu tổng quan

**Smart-Thesis** là nền tảng Web quản lý khép kín ba luồng học vụ liên thông bậc đại học gồm **Đồ án học phần tín chỉ đa học kỳ** (Đồ án 1, 2, 3, Chuyên ngành), **Thực tập doanh nghiệp B2B** (công thức `CT2`) và **Đồ án / Khóa luận tốt nghiệp** (công thức `CT1`) trên cơ sở dữ liệu quan hệ chuẩn hóa `SCHEMA-CANON-V4` (**62 bảng**, **619 cột**, **121 khóa ngoại**), tổ chức theo kiến trúc *Modular Monolith* 4 tầng (*Domain -- Application -- Infrastructure -- Presentation*).

Các phân hệ trọng tâm:
1. **Academic Core (12 ngữ cảnh nghiệp vụ):** Quản lý đa khoa, đa đợt học vụ, danh mục học phần tiên quyết, lớp học phần tín chỉ, nhóm 1--4 sinh viên kế thừa đề tài liên kỳ, ghép cặp nguyện vọng Gale--Shapley, kiểm tra tương đồng mã nguồn Winnowing loại trừ cùng nhóm/kế thừa, chấm điểm phân hóa 1--2 giảng viên, hội đồng tốt nghiệp tách biệt GVHD theo Quyết định `369/QĐ-ĐHKTCN`, bàn giao phiếu thực tập 13 tiêu chí `BM 2.6.a/b`, văn bản hội đồng ký số `Ed25519` và *Hồ sơ học thuật điện tử* chỉ đọc (*E-Profile*).
2. **Trí tuệ nhân tạo có kiểm soát (Advisory-Only):** Xếp hạng ứng viên *AI Talent Hunter* trên nhóm sinh viên bật `B2B OPT-IN` bằng mô hình *local embedding* `intfloat/multilingual-e5-small` (384 chiều) kèm dự phòng so khớp từ khóa; tìm kiếm đề tài học thuật qua Qdrant kết hợp tầng dự phòng `Okapi BM25`; hỗ trợ phân tích sơ bộ đề tài bằng Google Gemini sau bước khử dữ liệu cá nhân (`DataRedactionService`) và làm sạch đầu ra tất định.
3. **Hỗ trợ ra quyết định cấp khoa (`M12 DDSS`):** Trung tâm Điều hành Học vụ đọc trên *read-only snapshot* nhất quán kiểm soát bằng tệp cấu hình phạm vi ký số `ECDSA P-256`, theo dõi phễu 6 chặng, tải 3 luồng giảng viên, tối ưu phân công hội đồng, khoảng trống kỹ năng, mô phỏng *What-If* và giám sát rủi ro lớp đồ án học phần.
4. **Chứng thực hậu kiểm & Blockchain (`M13 Trust`, Zero-PII):** Đóng dấu thời gian `RFC 3161 TSA` cho đồ án học phần tín chỉ; chuẩn hóa `RFC 8785 (JCS)`, ẩn danh hóa một chiều `HMAC-SHA-256`, ký số `Ed25519`, gom lô *Merkle Tree* và neo `merkleRoot` (32 byte) lên hợp đồng `AcademicAnchor.sol` (Ethereum Sepolia) cho chứng nhận tốt nghiệp/thực tập; kiểm chứng độc lập trên trình duyệt qua WebCrypto tại 3 cổng công khai không PII (`verify-academic-credential.php`, `verify-e-profile.php`, `verify-letter.php`).

---

## 2. Khởi chạy nhanh bằng một lệnh (`docker compose up -d --build`)

Gói mã nguồn tích hợp sẵn lược đồ `database/docker-init/01_schema_canon_v4.sql` (62 bảng, 121 khóa ngoại), dữ liệu đối chứng tiếng Việt đầy đủ `database/docker-init/02_seed_ctut_v4_vn.sql` (3 đợt học vụ, 4 học phần tín chỉ, 4 lớp học phần, 19 ghi danh, 4 nhóm, 157 văn bản học vụ ký số, 20 chứng nhận học thuật, bằng chứng Ethereum Sepolia Lô `#105`/`#106`) và kho hiện vật `.zip`/`.pdf` mẫu.

### Yêu cầu môi trường
- Docker Engine `>= 24.0` và Docker Compose v2 (`docker compose`).
- Kết nối Internet ở lần khởi chạy đầu tiên để tải ảnh Docker chuẩn (`mysql:8.4`, `qdrant/qdrant`, `php:8.3.36-apache-trixie`) và tự động cài đặt gói PHP qua Composer (`composer install` chạy trong container entrypoint nếu chưa có `src/vendor/`).

### Các bước chạy
```bash
cd 45_NguyenVanPhuc_QuanLyDoAnThucTap
docker compose up -d --build
```

Sau khi dịch vụ `smart_mysql` và `smart_php` khởi động hoàn tất (theo dõi tiến trình bằng `docker compose logs -f php`), mở trình duyệt tại:
- **Cổng ứng dụng chính:** <http://localhost:8080>
- **Cổng đăng nhập nội bộ (SV / GV / Giáo vụ / Trưởng khoa / Admin):** <http://localhost:8080/login.php>
- **Cổng đăng nhập Doanh nghiệp B2B:** <http://localhost:8080/enterprise_login.php>
- **Cổng xác minh chứng nhận học thuật (Zero-PII):** <http://localhost:8080/verify-academic-credential.php>
- **Cổng xác minh ảnh chụp E-Profile (Zero-PII):** <http://localhost:8080/verify-e-profile.php>
- **Cổng tra cứu giấy giới thiệu công khai (Zero-PII):** <http://localhost:8080/verify-letter.php>

Tùy chọn bật thêm dịch vụ *Local Embedding* `multilingual-e5-small` (RAM `>= 4 GB`):
```bash
docker compose --profile ai up -d --build
```

---

## 3. Tài khoản demo theo vai trò

Mật khẩu dùng chung cho tất cả tài khoản mô phỏng trong gói khởi tạo: **`SmartThesis@2026!`**

| Vai trò | Tài khoản (`username`) | Họ tên hiển thị | Chức năng kiểm chứng tiêu biểu |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `quantri01` | ThS. Nguyễn Thanh Bình | Quản lý đợt học vụ, học phần & lớp tín chỉ, cấp chứng nhận học thuật |
| **Trưởng khoa (`dean`)** | `truongkhoa` | PGS.TS. Trần Minh Hoàng | Trung tâm điều hành DDSS 6 thẻ, giám sát rủi ro đồ án học phần, chốt biên bản |
| **Giáo vụ khoa (`secretary`)** | `giaovu01` | ThS. Lê Ngọc Phương | Thẩm định hồ sơ nộp, cấp giấy giới thiệu QR & phiếu `BM12`, văn bản học vụ |
| **Giảng viên (`lecturer`)** | `GV_CNTT001` | PGS.TS. Nguyễn Quang Hải | Hướng dẫn & chấm điểm phân hóa nhóm đồ án học phần `KTPM3202-01` |
| **Giảng viên Hội đồng** | `GV_HTTT001` | TS. Lê Hoàng Châu | Thư ký hội đồng bảo vệ khóa luận tách biệt GVHD |
| **Doanh nghiệp B2B** | `DN26001` | Nguyễn Hoàng Minh (*Cửu Long Tech*) | Đăng đề tài thực tập B2B, *AI Talent Hunter*, chấm & ký số `BM 2.6.a` |
| **SV Đồ án HP + Thực tập** | `KTPM2210001` | Lê Thanh Thảo | Không gian đồ án tín chỉ đa học kỳ, nhóm `G01`, *E-Profile* TSA + Sepolia |
| **SV Khóa luận hoàn tất** | `CNTT2210001` | Trần Minh Khôi | Nộp cuối kỳ Winnowing, kết quả hội đồng `9,3`, chứng nhận Sepolia Lô `#105` |
| **SV Tiến độ tuần** | `KTPM2210004` | Quách Tuệ Tài | Báo cáo tiến độ tuần (`10/15`), thẻ cảnh báo sức khỏe tiến độ tham khảo |
| **SV Tìm đề tài BM25** | `CNTT2412004` | Phan Vĩnh Trang | Tra cứu đề tài có hạ cấp dự phòng `Okapi BM25` |

---

## 4. Kiểm thử tự động

Chạy toàn bộ 55 bộ kiểm thử hồi quy (39 bắt buộc + 16 tùy chọn) bên trong container `smart_php`:
```bash
docker exec -w /var/www/html smart_php php tests/run_all.php
```

---

## 5. Cấu trúc thư mục chính & Báo cáo

- `src/`: Mã nguồn ứng dụng PHP 8.3 (`modules/` theo *Clean Architecture*, các cổng vai trò `student/`, `lecturer/`, `enterprise/`, `dean/`, `admin/`, `services/`, `api/`, `tests/`).
- `database/schema_canon_v4.sql` & `database/docker-init/`: Lược đồ chuẩn 62 bảng và bộ SQL tự nạp cho MySQL 8.4.
- `storage/`: Hiện vật `.zip`/`.pdf` mẫu phục vụ đối chiếu `SHA-256`, Winnowing và dấu thời gian `RFC 3161 TSA`.
- `docker/`: Cấu hình Docker PHP 8.3 Apache, bootstrap demo không chứa bí mật thật và dịch vụ *local embedding*.
- `research/`: Mã nguồn và dữ liệu thực nghiệm AI, DDSS, Merkle Tree và hợp đồng thông minh `AcademicAnchor.sol`.
- `docs/report/45_NguyenVanPhuc_QuanLyDoAnThucTap_BaoCao.pdf`: **Báo cáo hoàn chỉnh Đồ án 3 (bản PDF chính thức)**.
- `docs/report/latex_studio/`: Mã nguồn LaTeX (`.tex`, `ref.bib`), sơ đồ UML/ERD vector và hình ảnh minh họa.
