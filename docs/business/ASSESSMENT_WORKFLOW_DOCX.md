# Hồ sơ chấm điểm theo DOCX được chấp thuận

## Phạm vi và chuẩn áp dụng

Ngày 07/10/2026, người vận hành chấp thuận dùng DOCX `Quy định thực hiện ĐA-KL-TT_lấy ý kiến (1).docx` làm chuẩn nghiệp vụ dự án và cho phép thêm một bảng `academic_assessment_records`. Văn bản có dấu dự thảo 09/04/2025; việc áp dụng trong dự án không xác nhận văn bản đã được ban hành. SHA-256 nguồn: `48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35`.

Tài liệu giấy giới thiệu thực tập có SHA-256 `3b4faf03be6d3070ed2a31eeda81f9d48953173a88bfecc3f809332e538ff50e`. Các ngày mẫu 2025 không được coi là lịch đang hoạt động. Hai phụ lục biểu mẫu chấm được nhắc trong quy định không có trong DOCX cung cấp. Phiếu và biên bản ở đây là mẫu nội bộ; không tự nhận là nguyên mẫu phụ lục chính thức.

## Luồng sản phẩm

Trang hiện có: `lecturer/grading_form.php?reg_id=<đăng ký>`. Giáo vụ mở từ `admin/minutes_management.php`; phản biện thực tập thấy phân công trên `lecturer/council.php`, với truy vấn chỉ lấy hồ sơ được phân công cho tài khoản đang đăng nhập. Route POST hiện có: `lecturer/save_grading.php`; dùng phiên đăng nhập, CSRF và định danh trong DB, không lấy quyền/người chấm từ client.

1. GVHD đề xuất TP1 thái độ/chuyên cần. TP2 do Ban chấm đề xuất với đồ án (Trưởng ban ghi nhận và xác nhận Ban đã rà soát) hoặc phản biện đề xuất với thực tập. Minh chứng sinh viên phải gắn đúng đăng ký chưa chốt; loại/mức khai báo chưa trở thành điểm chính thức. Trưởng khoa kiểm tra tính phù hợp và phê duyệt TP2; lấy mức cao nhất, không cộng các mức. Không có thành tích vẫn cần đề xuất và duyệt TP2=0 rõ ràng.
2. TP1 và TP2 được Trưởng khoa duyệt ít nhất ba ngày trước lịch đánh giá. Hệ thống không nhận ngày phê duyệt do client cung cấp.
3. Đồ án có đúng ba người Chủ tịch, Thư ký, Phản biện, khác nhau và khác GVHD; lịch trong Defense phải đã được duyệt. Thực tập không có hội đồng: Trưởng khoa phân công phản biện độc lập và lịch bằng hồ sơ riêng.
4. Mỗi giảng viên chỉ nộp phiếu của chính mình. Điểm 0 hợp lệ được giữ; ô trống, sai chiều dữ liệu, NaN/Inf hoặc thiếu phiếu bị từ chối. Các điểm hội đồng cách nhau quá 2 cần Chủ tịch giải trình và Trưởng khoa duyệt đúng bộ điểm hiện hành.
5. Sau thời điểm đánh giá, Thư ký lập biên bản và xác nhận đủ ba thành viên với đồ án. Thực tập do Giáo vụ lập biên bản. Chủ tịch duyệt biên bản đồ án; Trưởng khoa duyệt biên bản thực tập. Người lập không tự duyệt.
6. Trưởng khoa ghi nhận căn cứ phê duyệt của Hội đồng cấp khoa và xác nhận đã đối chiếu văn bản/quyết định với kết quả hiện hành; đây là dấu vết người ghi nhận, không tự suy Trưởng khoa chính là Chủ tịch Hội đồng, không tạo chữ ký thay người phê duyệt. Giáo vụ/Trưởng khoa chốt và công bố khi có căn cứ cấp khoa riêng và biên bản được duyệt và vẫn khớp phiên bản phiếu, phân công, lịch, minh chứng và quyết định. Thiếu/đổi dữ liệu làm bước chốt bị chặn.
7. Sinh viên chỉ xem thành phần đã công bố của chính mình; không nhận các nhận xét riêng của từng người chấm qua projection công bố. Trang kết quả không suy người duyệt từ tên vai trò, không tuyên bố xác minh chữ ký chỉ vì có một chuỗi đã lưu.

Điểm chuyên môn đồ án: `TP3 = (GVHD + Chủ tịch + Thư ký + Phản biện)/4`. Điểm chuyên môn thực tập: `TP4 = (GVHD + Phản biện)/2`. Điểm cuối: `round(0.30*TP1 + 0.10*TP2 + 0.60*điểm chuyên môn, 1)`. `grades.council_score` là trung bình ba thành viên hội đồng, không phải TP3 có GVHD. Với thực tập, `council_score` và TP3 không áp dụng.

Chế tài giảm 25%/50% đã có trong hồ sơ phải có quyết định học vụ được Trưởng khoa ghi, có căn cứ, trước khi chốt; khấu trừ trên tổng có trọng số chưa làm tròn rồi làm tròn một lần. Quyết định không đạt do kỷ luật có thể đưa điểm cuối về 0 với biên bản và phê duyệt đầy đủ. Không tự suy kỷ luật từ doanh nghiệp/AI. Đường ghi điểm kỷ luật trực tiếp cũ bị từ chối. Mức chế tài không được thay bởi form mới; quy trình đình chỉ/đuổi học đầy đủ không được bổ sung trong thay đổi này. Trưởng khoa ghi nhận quyết định có căn cứ đã có; hệ thống không ban hành thay quyết định của cấp trường.

## Dữ liệu và tính toàn vẹn

Migration duy nhất của thay đổi này: `database/migrations/20261007_01_academic_assessment_records.up.sql`, có down riêng. Canonical base SQL không đổi. DDL không tự chạy trên request và không tạo/bù hồ sơ cho điểm cũ.

Bảng lưu đăng ký, tác giả FK, loại hồ sơ, vai trò người chấm, phiên bản chính sách/phiếu, JSON nội dung, SHA-256 nội dung chuẩn hóa, giờ nộp, người/giờ duyệt FK. Timestamp mới lưu UTC; lịch Defense hiện hữu được diễn giải theo múi giờ ứng dụng Asia/Ho_Chi_Minh, cùng múi giờ hiển thị. Ứng dụng chỉ thêm phiên bản, không cập nhật/xóa phiên bản cũ. Giao dịch khóa đăng ký và đọc khóa phân công/tài khoản/minh chứng khi ghi. Hash phát hiện nội dung không khớp; không phải chữ ký số hoặc cơ chế chống quản trị DB sửa và băm lại. Phê duyệt của tài khoản là dấu vết trách nhiệm trong hệ thống, không phải PKI.

Điểm chỉ được ghi sang `grades` từ biên bản được duyệt và snapshot đủ thành phần. Khi công bố, thêm `FINAL_RESULT` gắn với phiên bản biên bản; `grading_status=finalized`. Hồ sơ finalized/completed từ chối ghi đè. Không tái tính điểm đã chốt hay cấp lại credential lịch sử trong task này. Mô hình `RecordGrade`, `FinalizeGrade`, `ScoreCalculationRule` cũ được giữ cho đối chiếu lịch sử; facade sản phẩm không mở lại đường nhập điểm gộp.

Down chỉ dành cho kiểm thử/rollback được duyệt khi bảng chưa có hồ sơ cần giữ: down xóa lịch sử. Không dùng để khôi phục điểm hay dataset.

## Kiểm thử

Các lệnh kiểm thử chạy trong runtime local được gắn `DOMAIN_TEST_DB_OWNER=TEST_DISPOSABLE`, `DB_NAME=domain_capability_fixture`:

- `php tests/test_regulation_assessment.php`: công thức, thời hạn, scope người chấm, chênh lệch, phiên bản, nội dung, công bố riêng tư, quyết định và điểm 0 qua SQL thật. Thời gian trôi qua được mô phỏng bằng decorator repository chỉ có trong test. Không có override thời gian ở sản phẩm.
- `php tests/test_regulation_assessment_http.php`: đăng nhập thật và route thật cho đồ án/thực tập, CSRF, người khác, phiếu, biên bản lưu/đọc lại, XSS, phê duyệt, chốt, UI sinh viên và bất biến. Dữ liệu duyệt sớm trong helper là fixture synthetic, không tạo hồi tố cho hồ sơ thật.
- `php tests/test_evaluation_module.php`, `php tests/test_domain_capability_repair.php`, `php tests/test_mc1_http_authorization.php`, `php tests/test_m72a_presentation_boundaries.php`.
- `php tests/run_all.php`: runner hiện có giữ nguyên danh sách và hợp đồng; không sửa runner nghiên cứu. Hai suite mới chạy riêng, không suy PASS từ suite bị bỏ qua.

## Giới hạn cần được đọc đúng

Thay đổi này triển khai hồ sơ/luồng chấm cho từng đăng ký theo công thức Điều 9. Căn cứ phê duyệt cấp khoa được cán bộ có quyền ghi nhận/đối chiếu thủ công, không xác thực chữ ký bên ngoài. Chưa tự kiểm tra mốc kết thúc toàn bộ đợt báo cáo cấp khoa, quan hệ thân nhân, hoặc hạn phúc khảo ba ngày làm việc; không tuyên bố đã chứng nhận toàn bộ Điều 9. Không chứng nhận toàn bộ Điều 3–15: quota GVHD, quyết định cấp trường, thay đổi đề tài, hạn lưu trữ, công thức xếp loại toàn chương trình, giấy giới thiệu có chữ ký/con dấu thật và phụ lục chính thức chưa được hoàn thiện ở đây. Hoàn tất hồ sơ chấm không tự tạo chứng nhận tốt nghiệp. AI và Trust tiếp tục giữ ranh giới vốn có, source của chúng không đổi.

Runtime R3.1 cũ trên 8093 và DB `st_cert_domain_r31` đã biến mất trong khi thực hiện task. Snapshot còn lại không chứa trạng thái chốt/credential, nên không được gọi là phục hồi nguyên trạng. Kiểm thử sau sự cố chạy trên MySQL disposable mới riêng `st-assessment-mysql` và PHP `st-domain-repair-01` (8092), không sửa `smart_mysql` shared hoặc dựng lại credential lịch sử.
