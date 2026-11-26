# Phân Rã Chức Năng Hệ Thống (Functional Decomposition)

Tài liệu này trình bày cấu trúc phân rã chức năng đa tầng (từ Mức 0 đến Mức 3) của hệ thống Smart-Thesis cùng ma trận phụ thuộc liên phân hệ, phục vụ trực tiếp cho việc dựng sơ đồ phân rã chức năng (`diagrams/BFD-00-system-decomposition.puml`) và thiết kế kiến trúc kiểm thử.

---

## 1. Cấu trúc phân rã đa tầng (Mức 0 – Mức 3)

- **Mức 0 (Hệ thống tổng thể):** Hệ thống Quản lý Đồ án, Khóa luận và Thực tập Tốt nghiệp Toàn trình Smart-Thesis.
- **Mức 1 (4 Trụ cột kiến trúc – 7 Cụm nghiệp vụ):**
  1. **Trụ cột Academic Core (`SCHOOL_AUTHORITATIVE`):**
     - Cụm I – Nền tảng định danh & Chuẩn bị học vụ (`G01`–`G02`)
     - Cụm II – Kho đề tài, Đăng ký & Phân bổ (`G03`–`G04`)
     - Cụm III – Thực tập Doanh nghiệp B2B (`G05`)
     - Cụm IV – Thực thi, Nộp bài & Hỗ trợ hướng dẫn (`G06`–`G09`)
     - Cụm V – Hội đồng, Đánh giá, Hậu bảo vệ & E-Profile (`G10`–`G13`)
  2. **Trụ cột Academic Intelligence & DDSS (`AI_SUGGESTED`):** Cụm VI (`G14`–`G15`)
  3. **Trụ cột Trust & Blockchain (`VERIFICATION_ONLY`):** Cụm VII (`G16`)
  4. **Trụ cột Vận hành, Truyền thông & Bổ trợ:** Cụm VIII (`G17`–`G20`)
- **Mức 2 (20 Nhóm chức năng – `G01` đến `G20`):** Gồm 97 chức năng chính (`FN-G01-01` đến `FN-G20-05`).
- **Mức 3 (Chức năng con nghiệp vụ):** Gồm **259 chức năng con** định danh thống nhất theo quy tắc `FN-Gxx-yy.z`, chi tiết trong `03-FUNCTION-CATALOG.md` và từng tệp trong `functions/`.

---

## 2. Sơ đồ phân rã Mức 1 -> Mức 2 (20 Nhóm, 97 Chức năng)

| Cụm phân hệ | Nhóm chức năng | Số `FN` | Số chức năng con | Tóm tắt phạm vi phân rã |
|---|---|---|---|---|
| **I. Định danh & Học vụ** | **G01.** Xác thực và Quản lý tài khoản | 6 | 15 | Đăng nhập nội bộ/SSO/B2B, quên mật khẩu, RBAC, hồ sơ cá nhân |
| **I. Định danh & Học vụ** | **G02.** Quản lý học vụ | 6 | 15 | Đợt đăng ký, điều kiện sinh viên, định mức giảng viên, ngoại lệ, biểu mẫu BM, ERP |
| **II. Đề tài & Phân bổ** | **G03.** Quản lý đề tài | 6 | 15 | Khởi tạo, sinh viên đề xuất, tìm kiếm, duyệt hàng loạt, kiểm chất lượng, đổi/chuyển |
| **II. Đề tài & Phân bổ** | **G04.** Đăng ký và Phân bổ | 5 | 13 | Nguyện vọng, duyệt trực tiếp, điều chuyển GVHD, Gale–Shapley, hủy đăng ký |
| **III. Thực tập B2B** | **G05.** Quản lý thực tập doanh nghiệp | 8 | 24 | Xác minh DN, tin thực tập, ứng tuyển, giấy giới thiệu QR, tiếp nhận/chuyển/đánh giá, Talent Hunter |
| **IV. Thực thi & Hỗ trợ** | **G06.** Quản lý đề cương | 3 | 7 | Nộp đề cương & biên nhận HMAC, quét toàn vẹn, GV/Trưởng khoa thẩm định |
| **IV. Thực thi & Hỗ trợ** | **G07.** Quản lý tiến độ thực hiện | 4 | 10 | Khung 15 tuần, nhật ký ĐA/B2B, nhắc nhở định kỳ, đánh giá sức khỏe tiến độ |
| **IV. Thực thi & Hỗ trợ** | **G08.** Quản lý báo cáo và sản phẩm | 4 | 11 | Nộp sản phẩm cuối, xử lý nộp muộn, lưu trữ Proxy AEAD, Winnowing mã nguồn |
| **IV. Thực thi & Hỗ trợ** | **G09.** Hỗ trợ hướng dẫn sinh viên | 3 | 10 | Yêu cầu liên hệ, đánh giá chất lượng hướng dẫn, phản hồi SLA, ca leo thang Trưởng khoa |
| **V. Bảo vệ, Đánh giá & Hồ sơ** | **G10.** Quản lý hội đồng và Lịch bảo vệ | 5 | 14 | Điều kiện bảo vệ, thành lập hội đồng, lập lịch kiểm tra ràng buộc, Dean Approval Token, biên bản |
| **V. Bảo vệ, Đánh giá & Hồ sơ** | **G11.** Quản lý đánh giá và Kết quả | 5 | 13 | Biểu mẫu chấm điểm, đánh giá DN, khóa điểm/kỷ luật, mở khóa điểm, xem điểm & phúc khảo |
| **V. Bảo vệ, Đánh giá & Hồ sơ** | **G12.** Quản lý sau bảo vệ | 3 | 6 | Nộp/duyệt sửa sau bảo vệ, minh chứng TP3, hoàn tất học vụ & cấp chứng nhận CTUT |
| **V. Bảo vệ, Đánh giá & Hồ sơ** | **G13.** Hồ sơ học thuật điện tử (E-Profile) | 4 | 13 | Mô hình đọc chỉ đọc, tra cứu/in đa vai trò, xác thực công khai, Opt-in ứng viên |
| **VI. Thông minh & Điều hành** | **G14.** Trí tuệ nhân tạo (Academic Intelligence) | 5 | 16 | Khử PII & Qdrant/E5, tìm kiếm lai BM25–Gemini, gợi ý đề tài, sức khỏe tiến độ, telemetry |
| **VI. Thông minh & Điều hành** | **G15.** Hệ hỗ trợ ra quyết định (DDSS) | 6 | 15 | Snapshot phạm vi, phễu tiến độ, tải hướng dẫn, tối ưu hội đồng, khoảng trống kỹ năng, What-If |
| **VII. Niềm tin & Blockchain** | **G16.** Xác thực học thuật và Blockchain | 6 | 18 | RFC 8785 & Ed25519, RFC 3161 TSA, vòng đời chứng chỉ, Merkle + Sepolia, Portable Proof V1, Sổ cái bản quyền |
| **VIII. Vận hành & Bổ trợ** | **G17.** Thông báo và Nhắc nhở | 4 | 9 | Trung tâm thông báo, phát hành thông báo chung, hàng đợi SMTP, nhắc nhở mốc thời gian |
| **VIII. Vận hành & Bổ trợ** | **G18.** Thống kê và Báo cáo | 4 | 10 | Dashboard 6 vai trò, KPI, xuất Excel/CSV/Hồ sơ, xuất BM22 & nén ZIP |
| **VIII. Vận hành & Bổ trợ** | **G19.** Quản trị và Vận hành | 5 | 13 | Cấu hình `system_settings`/`.env`, kiểm toán & log, toàn vẹn CSDL, Health Check, Backup/Restore CLI |
| **VIII. Vận hành & Bổ trợ** | **G20.** Các chức năng bổ sung phát hiện | 5 | 12 | Thành tích NCKH (TP2), `exit_interviews`, cổng công khai, tìm kiếm toàn cục & SPA, công cụ mô phỏng/seed |
| **TỔNG CỘNG** | **20 Nhóm (`G01`–`G20`)** | **97** | **259** | **Bao phủ 100% mã nguồn ứng dụng & CSDL `SCHEMA-CANON-V3`** |

---

## 3. Ma trận phụ thuộc liên nhóm (Inter-Group Dependency Matrix)

Nguyên tắc kiến trúc:
- **Luồng phụ thuộc chiều xuôi Core (`->`):** Nhóm thượng nguồn tạo trạng thái tiên quyết cho nhóm hạ nguồn.
- **Luồng đọc bất biến (`~>` Read-Only):** `G13`, `G14`, `G15` chỉ đọc dữ liệu Core đã ủy quyền; `G16` chỉ đọc sự kiện **đã chốt (`FINALIZED`)** từ Core và không được phép ghi ngược vào bảng học vụ.

| Nhóm nguồn \ Nhóm phụ thuộc | G01 | G02 | G03 | G04 | G05 | G06 | G07 | G08 | G09 | G10 | G11 | G12 | G13 | G14 | G15 | G16 | G17 | G18 | G19 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| **G01** Định danh & Tài khoản | - | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | Xác thực | `~>` | `~>` | `~>` | `~>` | Thông báo | Dashboard | Nhật ký |
| **G02** Quản lý học vụ | - | - | Đợt & Quota | Điều kiện SV | Đợt TT | Mốc ĐC | Mốc 15T | Hạn nộp | Ngữ cảnh | Hội đồng | Quy chế | - | `~>` | `~>` | `~>` | - | Nhắc hạn | Thống kê | Cấu hình |
| **G03** Quản lý đề tài | - | - | - | `registrations` | Đề tài TT | - | - | - | - | - | - | - | `~>` | `~>` Chỉ mục | `~>` | - | Duyệt ĐT | Thống kê | - |
| **G04** Đăng ký & Phân bổ | - | - | Cập nhật chỗ | - | TT nội bộ | Đề cương | Tiến độ | Nộp bài | Hỗ trợ | Bảo vệ | Điểm số | - | `~>` | `~>` | `~>` Phễu | - | Kết quả | KPI | - |
| **G05** Thực tập Doanh nghiệp | - | - | - | Gắn ĐVTT | - | - | Nhật ký TT | Báo cáo TT | Hỗ trợ TT | - | Điểm DN | Chứng nhận | `~>` | `~>` | `~>` Kỹ năng | `~>` Ký/QR | Mail B2B | Xuất TT | - |
| **G06–G09** Thực thi & Hỗ trợ | - | - | - | - | Xác nhận DN | - | Tiền đề | ĐK bảo vệ | Leo thang | Xét ĐK BV | TP1/TP3 | Sửa BV | `~>` | `~>` Rủi ro | `~>` Phễu | `~>` Vân tay | Cảnh báo | Theo dõi | - |
| **G10–G12** Bảo vệ & Đánh giá | - | - | - | - | - | - | - | - | - | - | Chấm điểm | Sau BV | `~>` Chốt | - | `~>` HĐ/Điểm | `~>` Neo chuỗi | Lịch/Điểm | Bảng điểm | - |
| **G17–G19** Hạ tầng vận hành | Audit/Mail | Cron ĐK | Mail | Cron | Audit | Lưu trữ | Cron | Proxy tải | Audit | Audit | Audit | Audit | - | Telemetry | - | Backup CLI | - | Báo cáo | - |
