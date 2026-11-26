# BÁO CÁO RÀ SOÁT PHẢN BIỆN NỘI BỘ & KIỂM TRA TUÂN THỦ QUY ĐỊNH ĐH KT-CN CẦN THƠ (BẢN THẢO LÀM VIỆC)

> **Cảnh báo phạm vi (`peer-review` / `scientific-writing`):** Đây là báo cáo rà soát kỹ thuật nội bộ (*working draft*) phục vụ tác giả hoàn thiện bản thảo trước khi nộp Tạp chí Khoa học và Công nghệ Cần Thơ. Các công cụ kiểm tra chạy hoàn toàn cục bộ (*local-only*), không thay thế thẩm định chuyên môn độc lập của người phản biện hay quyết định của Ban biên tập, và không xác nhận các tài liệu tham khảo ngoài hệ thống đã được mở đọc toàn văn (*full text*).

---

## 1. Tổng hợp kết quả chạy công cụ kiểm định tự động (Observed Runs)

| Công cụ / Script | Mục tiêu | Trạng thái | Tóm tắt kết quả thực tế |
| :--- | :--- | :---: | :--- |
| `validate_manifest.py` | Hồ sơ nguồn `source_manifest.json` | `PASS` | `18` nguồn (`E001`–`E018`), `0` errors, `4` warnings (`NO_SOURCE_IDENTIFIER` cho NĐ 13 & dữ liệu/mã nội bộ). |
| `check_references.py` | Định dạng & trùng lặp định danh trích dẫn | `PASS` | `18` nguồn, `0` errors, `8` warnings (không sử dụng mạng). |
| `check_consistency.py` | Nhất quán số liệu `consistency_manifest.json` | `PASS` | `2` methods, `10` numeric facts, `3` results, `0` errors, `0` warnings. |
| `audit_claims.py` | Khớp SHA-256 & chứng cứ `manuscript.md` ↔ `claims.csv` | `FAIL` (kỳ vọng) | `31/31` claim đăng ký và khớp hash; `84` errors gồm: `CLAIM_NOT_VERIFIED`/`UNVERIFIED_*` do nguồn ngoài `source_opened: false` (`E001`–`E014`, `E016`) và `UNTAGGED_NUMERIC_CONTENT` trên công thức/tiêu đề bảng/Tài liệu tham khảo. |
| `lint_manuscript.py` | Rà soát placeholder/overstatement & manifest xuất bản | `FAIL` (kỳ vọng) | `0` lỗi placeholder/overstatement trong prose; `2` errors cổng phê duyệt con người (`CONFIDENTIALITY_REVIEW_INCOMPLETE`, `POLICY_REVIEW_INCOMPLETE`); `2` warnings dương tính giả regex `\bPHI\b` từ cụm `"phi tập trung"` (dòng 17, 76). |
| `validate_review_intake.py` | Kiểm soát quy trình & xung đột `review_intake.json` | `READY_FOR_LOCAL_REVIEW` | `valid: true`, `0` errors, `2` warnings khai báo giới hạn phạm vi (`COMPETENCE_LIMITS_MUST_BE_DISCLOSED`, `SPECIALIST_REVIEW_NEEDED`). |
| `validate_claim_evidence.py` | Ma trận Claim–Evidence (`claim_evidence_matrix.csv`) | `VALID_WITH_ALIGNMENT_GAPS` | `31` claims: `24 supported`, `7 partly_supported` (`C001`, `C002`, `C003`, `C005`, `C008`, `C020`, `C027`), `0` claim thiếu `requested_action`. |
| `audit_statistics_reproducibility.py` | Bảng kiểm tái lập (`statistics_reproducibility_checklist.json`) | `VALID_WITH_REVIEW_GAPS` | `22` items: `15 verified_present`, `2 partly_documented` (`design.sample_size_precision`, `results.effect_sizes_uncertainty`), `5 not_applicable`, `0` lỗi thiếu hành động khắc phục. |
| `build_ctut_docx.py` + XML audit | Bản dựng `.docx` từ mẫu Tạp chí CTUT | `PASS` | `76` khối nội dung, `15` section breaks; Tiêu đề `19` từ ($\le 20$); Tóm tắt VI `190` từ (`0` trích dẫn); Abstract EN `157` từ (`0` trích dẫn); Mục `3.1`, `3.2` và `4` có `0` trích dẫn. |

---

## 2. Đánh giá chuyên môn về Phương pháp & Bằng chứng (Method & Evidence Review)

### 2.1. Điểm mạnh đã đạt được
1. **Tách bạch nghiêm ngặt gas mô hình hóa và gas thực tế trên chuỗi (`N001`–`N010`):** Bản thảo không gộp lẫn con số mô phỏng deterministic (`45.437` gas từ `EvmBlockchainAdapter.php`) với gas biên dịch (`138.291` gas trên Ganache 7.9.2) và gas thực thi trên Ethereum Sepolia (`572.127` gas cho giao dịch neo lô `2026100704`; `4.699.280` gas cho triển khai hợp đồng). Nguyên nhân chênh lệch (tắt optimizer `solc 0.8.30`, ghi nhiều khe lưu trữ `batchRoots` + `Anchor`, cold SSTORE) được giải trình thẳng thắn ở Mục `3.3`.
2. **Bảo tồn ranh giới nghiệp vụ & quyền riêng tư:** Tách rõ thẩm quyền học vụ nội bộ (`off-chain`) với tầng neo hậu kiểm (`post-fact`), làm mù mã sinh viên bằng `SHA-256(student_id || institutional_salt)`, không lưu PII trên `AcademicAnchor.sol` (đã đối chiếu với `AcademicCredential.php` và `TR04_REAL_EVIDENCE.json`).
3. **Khắc phục lỗi diễn đạt học thuật trong quá trình rà soát (`C027`):** Đã chỉnh lại câu ở Mục `3.3` để không gán nhầm các hệ thống blockchain học thuật như Cerberus `[5]` hay BlockMEDC `[6]` thành "hệ thống chứng thực tập trung", và đồng bộ hóa giữa `manuscript.md`, `BAI_BAO_TAP_CHI_KHCN_CT.md` và `BAI_BAO_TAP_CHI_KHCN_CT.docx`.

### 2.2. Các điểm giới hạn & khoảng trống bằng chứng cần tác giả xử lý trước khi nộp bài
1. **Chưa mở đọc toàn văn 14 nguồn ngoài (`source_opened: false`):** Toàn bộ `[1]`–`[15]` đã đối chiếu metadata (Crossref/OpenAlex/IETF/NĐ 13), nhưng các tuyên bố `C001`, `C002`, `C003`, `C005`, `C008`, `C027` được xếp loại `partly_supported` cho đến khi tác giả tự tay mở PDF/văn bản gốc (đặc biệt điều khoản cụ thể của Nghị định `13/2023/NĐ-CP` và nội dung so sánh `[5]`, `[6]`) và cập nhật `source_opened: true` trong `source_manifest.json`.
2. **Độ bất định thời gian thực thi PHP (`benchmark_merkle_batch.php`):** Các giá trị ms trong Bảng 1 và Bảng 2 (bao gồm hiện tượng `N=1` tốn `0,360 ms` cao hơn `N=10` tốn `0,230 ms` do khởi tạo/JIT PHP) là phép đo một lượt (*single sweep*), và độ trễ `TRUST-A` (`120,02 ms` / `80,0442 ms`) là mức mô phỏng khứ hồi HTTP TSA; cần giữ nguyên ghi chú giải thích hiện có hoặc bổ sung trung bình $\pm$ độ lệch chuẩn qua nhiều vòng lặp nếu Hội đồng phản biện yêu cầu.
3. **Biên bản gas Ganache (`138.291` gas, 15/15 test):** Hiện được trích xuất từ tài liệu nội bộ `GAS_OPTIMIZATION_EXPERIMENT_PLAN.md`; nếu Tạp chí yêu cầu dữ liệu thô, nên đính kèm log chạy `truffle test` gốc vào phụ lục mã nguồn.
4. **Cỡ mẫu trên mạng thử nghiệm công khai ($N=3$):** Giao dịch Sepolia mới kiểm chứng cho 1 lô tổng hợp 3 hồ sơ (`0` PII), chưa triển khai Mainnet và chưa có khảo sát người dùng — điều này đã được nêu rõ trong Mục `3.3`.

---

## 3. Bảng kiểm tuân thủ Quy định Tạp chí KH&CN Cần Thơ

| Hạng mục quy định CTUT | Yêu cầu chuẩn | Hiện trạng bản thảo `.docx` | Trạng thái |
| :--- | :--- | :--- | :---: |
| Tên bài báo tiếng Việt | IN HOA, đậm, 15pt, $\le 20$ từ | `19` từ | Đạt |
| Thông tin tác giả & email | Đầy đủ tên, cơ quan, email tác giả liên hệ | Còn placeholder `[Họ tên Tác giả ...]` | Cần điền |
| Tóm tắt tiếng Việt | $150$–$200$ từ, nghiêng 11pt, 0 trích dẫn | `190` từ, `0` trích dẫn | Đạt |
| Từ khóa tiếng Việt | $3$–$5$ từ khóa, xếp theo bảng chữ cái | `5` từ khóa xếp đúng A–Z | Đạt |
| Cấu trúc bài báo | 4 phần (Đặt vấn đề; Cơ sở LT & PP; KQ & Thảo luận; Kết luận & Kiến nghị) | Đúng cấu trúc, 2 cột nội dung chính | Đạt |
| Giới hạn Hình & Bảng | Tổng $\le 10$ Hình + Bảng; Bảng tiêu đề TRÊN + Ghi chú DƯỚI; Hình chú thích DƯỚI | `3` Bảng + `3` Hình = `6`; đúng vị trí tiêu đề/ghi chú | Đạt |
| Hình ảnh bản nộp | Định dạng `*.tiff`, $\ge 500$ dpi, chèn vào bài | Hiện có 3 file vector `.svg` và khung giữ chỗ trong `.docx` (máy Linux hiện tại thiếu bộ raster hóa/TIFF) | Cần chuyển SVG $\to$ TIFF $\ge 500$ dpi & chèn vào `.docx` |
| Trích dẫn (Phụ lục 4) | Kiểu Vancouver; ngoặc `[1], [2]` tách rời; $\ge 10$ TLTK; 0 trích dẫn ở Tóm tắt, Kết quả (`3.1`, `3.2`), Kết luận | `15` TLTK định dạng Vancouver; đúng quy tắc vị trí | Đạt |
| Phần tiếng Anh cuối bài | Title, Keywords, ABSTRACT ($150$–$200$ từ) | `157` từ, `0` trích dẫn | Đạt |
| Số trang hoàn chỉnh | Khoảng $5$–$10$ trang A4 | Cần kiểm tra lại sau khi chèn 3 ảnh TIFF thực tế trên Word | Cần kiểm tra khi chèn ảnh |

---

## 4. Các bước hoàn thiện bắt buộc trước khi gửi nộp chính thức

1. **Điền thông tin tác giả thật:** Thay thế `[Họ tên Tác giả 1]`, `[Họ tên Tác giả 2]`, `[Họ tên Tác giả 3]`, email liên hệ và ngày gửi bài trong `BAI_BAO_TAP_CHI_KHCN_CT.docx` (hoặc chỉnh trực tiếp trong `build_ctut_docx.py` rồi chạy lại).
2. **Chuyển đổi 3 hình SVG sang TIFF ($\ge 500$ dpi) và chèn vào `.docx`:** Dùng Inkscape/GIMP/Photoshop trên Windows xuất 3 file trong `docs/report/journal_paper/figures/` sang `.tiff` nén LZW $\ge 500$ dpi, thay thế 3 khung giữ chỗ `[Chèn file ảnh TIFF ...]` trong Word và kiểm tra tổng số trang nằm gọn trong `5–10` trang A4.
3. **Mở đọc toàn văn và ký xác nhận nguồn (`source_opened: true`):** Tác giả chịu trách nhiệm mở 14 tài liệu ngoài (`[1]`–`[15]`, trừ dữ liệu/mã nội bộ đã mở) để xác nhận chính xác luận điểm, điều khoản pháp lý NĐ 13/2023/NĐ-CP và điền `verified_by` / `verified_on` trong `source_manifest.json` + `manuscript_manifest.json`.
