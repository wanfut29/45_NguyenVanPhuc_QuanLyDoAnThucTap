# DDSS Academic Presentation — Agent B handoff

Bổ sung giao diện cho sáu ACA-A request, sử dụng API/Core A thay cho các tên trường cũ. Handoff này thay thế kết luận nghiệm thu và mô tả signed-export trong bản B trước. Chỉ nghiệm thu synthetic cục bộ; không có phê duyệt học vụ, phát hành production, push hoặc merge main.

## Nguồn và phạm vi

- Shared baseline: `877b8b2750af0c5740a224a861212e3be1065217`.
- A immutable source: `6c0a73c9ca0aa218afee31256cb3ea60d5e4bb79`.
- B reused checkout: `codex/ddss-academic-product-b`; initial HEAD `d89efa004f058a12209373979388991314e5bc68`; A chưa có trong B khi bắt đầu. Lịch sử B được giữ nguyên.
- B chỉ sửa dashboard, JavaScript, Presentation adapter, test/fixture CLI synthetic và tài liệu. Không sửa Domain/Application/Infrastructure của A hoặc schema Academic Core.
- Hai sửa đổi adapter đã được mô tả trước trong [interface closure](ACADEMIC_INTERFACE_CLOSURE.md): gắn actual track từ scoped Snapshot vào factory A; từ chối lựa chọn hội đồng rỗng/quá 50. Không có SQL fallback hoặc bản sao luật hội đồng.
- Exact frozen B HEAD và joint HEAD nằm trong báo cáo thực thi ngoài Git để tránh commit tự tham chiếu. Nghiệm thu phải chạy lại trên joint checkout, không dùng development composition làm bằng chứng merge.

## Kết quả giao diện

| Request | Thay đổi |
|---|---|
| ACA-A-01 | Sáu stage, stage_evidence, null duration, deadline/timezone; KPI distinct students tách số hồ sơ; unfinished share chỉ mô tả |
| ACA-A-02 | Capacity delta, underutilized nullable, variance, quota-ratio bars và nguồn/comparability; không suy ra thời gian FTE |
| ACA-A-03 | Feasible/infeasible/undetermined; J/variance/phân bố trước-sau lấy từ Core; certificates và COI; server-only opt-in |
| ACA-A-04 | Coverage nullable, SELF_DECLARED, thiếu bằng chứng năng lực; nhóm exact canonical taxonomy; không confidence embedding |
| ACA-A-05 | Bốn scenario giữ nguyên; baseline/simulated/delta, phiên bản, tham số, snapshot và violations; không ghi học vụ |
| ACA-A-06 | Hai suite A được chỉ rõ lệnh/summary bên dưới; suite Presentation HTTP và browser bổ sung; benchmark tách riêng |

Giao diện có tab bàn phím, aria-controls/tabpanel, focus tức thì, bảng có caption/region, thông báo aria-live/busy. Dữ liệu lỗi bị xóa thay vì giữ kết quả cũ. Mọi nội dung nguồn được dựng bằng textContent. Số hiển thị có thể được làm tròn; raw payload giữ giá trị Core.

## Thực thi kiểm thử

Chạy từ `/var/www/html` trong isolated synthetic joint PHP container. Giữ nguyên runner tổng `tests/run_all.php`; hai suite A chưa được tự đăng ký vào runner đó. Chạy từng suite và kiểm tra exit code **cùng summary và số assertion**:

```sh
php tests/test_ddss_academic_intelligence.php   # expected >=93 assertions, failed 0
php tests/test_ddss_academic_application.php    # expected >=12, real HTTP/MySQL + Core
php tests/test_ddss_academic_presentation.php   # expected >=25, real HTTP, restores private fixture registry
```

Tất cả yêu cầu APP_ENV=test và cấu hình synthetic đã kiểm tra. Không xem exit 0 với thiếu summary/assertion là PASS. Các suite Core73, Regulatory97, SQL34, Contract30, RC11Integration29, HTTP68, UI16 tiếp tục chạy riêng. Hai Playwright journey `tests/ui/ddss-integration.spec.mjs` và `tests/ui/ddss-academic.spec.mjs` chạy thực tế với Chromium và Firefox. Không cộng số lịch sử A/B thành tổng giả.

Benchmark gọi riêng, không bắt buộc ordinary CI:

```sh
php tests/benchmark_ddss_academic.php
```

Đọc tham số/output của script trước khi chạy. Artifact hiển thị lấy từ CSV đã đo tại A, có SHA-256 và source HEAD; các preview được tạo bằng `tests/build_ddss_academic_artifact.php` và Core thật. Đây không phải đo trên sinh viên thật hoặc kết luận hiệu quả triển khai.

## Demo và giới hạn

[Hướng dẫn demo](../demo/DDSS_DEMO_GUIDE.md), [dataset](../demo/DDSS_DEMO_DATASET.md), [kịch bản](../demo/DDSS_DEMO_SCENARIOS.md), [UI evidence](../demo/DDSS_ACADEMIC_UI_EVIDENCE.md).

Versioned synthetic fixture dùng metadata admission của test để thực thi nhánh code, có source `SYNTHETIC_ADMISSION_FIXTURE_NOT_INSTITUTIONAL_APPROVAL`; không phải phê duyệt trường. Profile chỉ đổi qua CLI có guard, không có nút approval/optimizer từ client. Search limit một nút không được bật trong live provisioning: được trình bày bằng output Core synthetic có phiên bản ở tab research chỉ có trong APP_ENV=test.

Ordinary report export có `trust_verification=NOT_PERFORMED`, `blockchain=NOT_ASSERTED`, `certification=NOT_CLAIMED`. Việc xuất không ký báo cáo. ECDSA P-256/JCS thuộc xác minh registry production, không được nhập nhằng thành chữ ký của JSON export.

Nội dung học vụ được đối chiếu bằng digest sau login; whole-run audit phải báo riêng `users.last_login_at`. Setup fixture có chủ đích tạo test rows trước khi lấy baseline, không được kể là hoạt động read-only của DDSS. Không xuất accounts, registry, env hoặc private key vào report bundle. Kết quả nghiệm thu cuối và SHA nằm trong Windows delivery index/manifest; ảnh cũ trong Git là bằng chứng lịch sử.
