# Phân Tích Tác Nhân Hệ Thống (Actor Analysis)

Hệ thống Smart-Thesis được vận hành bởi tập hợp các tác nhân nội bộ thuộc nhà trường, đối tác doanh nghiệp ngoài trường, người dùng công khai và các hệ thống tích hợp bên ngoài. Dựa trên kiểm tra trực tiếp lớp định nghĩa vai trò `src/modules/Identity/Domain/Role.php`, bộ thực thi quyền `src/modules/Identity/Application/AuthorizeAction.php`, cổng xác thực `src/includes/auth.php`, các điểm đầu cuối theo thư mục vai trò và các giao diện công khai/M2M, tài liệu này xác định đầy đủ **9 tác nhân thực tế** của hệ thống.

> **Lưu ý kiểm chứng mã nguồn về định danh vai trò trong phiên làm việc:** Tệp `Role.php` định nghĩa chính xác 7 vai trò có tài khoản đăng nhập gồm `it_admin`, `admin`, `secretary`, `dean`, `lecturer`, `student` và `enterprise`. Bên cạnh 7 vai trò nội tại này, hệ thống còn phục vụ 2 tác nhân phi tài khoản là **Người dùng tra cứu công khai** và **Hệ thống / Dịch vụ bên ngoài**. Trong `AuthorizeAction::hasRole()`, hai vai trò `admin` và `it_admin` được thiết lập quyền đi qua toàn bộ các hàm kiểm tra vai trò (`ROLE_MAP` ánh xạ toàn quyền `['*']`), đây là điểm đặc thù kiến trúc cần theo dõi trong ma trận phân quyền.

---

## 1. Sinh viên (`student`)

- **Vai trò trong hệ thống:** Tác nhân trung tâm tiếp nhận quy trình đào tạo Đồ án/Khóa luận tốt nghiệp và Thực tập tốt nghiệp; là chủ thể khởi tạo phần lớn dữ liệu hồ sơ thực hiện và sản phẩm học thuật.
- **Mục tiêu sử dụng:** Tra cứu và lựa chọn đề tài phù hợp năng lực; đăng ký nguyện vọng hoặc ứng tuyển doanh nghiệp; nộp đề cương, báo cáo tiến độ hàng tuần và sản phẩm cuối kỳ; theo dõi lịch bảo vệ, xem điểm số, thực hiện quyền phúc khảo, hoàn tất chỉnh sửa sau bảo vệ và nhận/chia sẻ Hồ sơ học thuật điện tử kèm chứng nhận xác thực.
- **Trách nhiệm nghiệp vụ:** Tuân thủ các mốc thời hạn của đợt đăng ký; cập nhật trung thực thông tin cá nhân và kỹ năng tự khai báo; nộp đầy đủ báo cáo tuần (bên đồ án lẫn doanh nghiệp nếu đi thực tập); hoàn thiện sản phẩm theo nhận xét của giảng viên hướng dẫn và hội đồng bảo vệ.
- **Phạm vi truy cập dữ liệu:** Chỉ được phép đọc và cập nhật các bản ghi thuộc quyền sở hữu của chính mã định danh sinh viên đang đăng nhập (`student_id = currentUserId()`), xem kho đề tài/đợt đã công bố công khai hoặc trong phạm vi ngành/đợt hợp lệ, xem lịch hội đồng và kết quả điểm của bản thân sau khi công bố.
- **Các chức năng được phép thực hiện:** Quản lý hồ sơ cá nhân (`student/profile.php`, có lưu ý bất nhất hiện đang hiển thị nhầm luồng E-Profile như đã ghi nhận); xem Hồ sơ học thuật điện tử (`student/e-profile.php`); tra cứu và tìm kiếm ngữ nghĩa/gợi ý đề tài (`student/topics.php`); đề xuất đề tài (`student/propose_topic.php`); đăng ký/theo dõi/hủy đăng ký đề tài (`student/my-registration.php`); xin đổi đề tài, chuyển đề tài, đổi nơi thực tập; quản lý giấy giới thiệu thực tập (`student/internship-letter.php`); nộp đề cương, nhật ký tuần, khóa luận/hồ sơ thực tập cuối kỳ; xem lịch bảo vệ, xem điểm, gửi đơn phúc khảo; đánh giá doanh nghiệp và tải chứng nhận hoàn tất có QR.
- **Những thao tác bị giới hạn:** Không được sửa hoặc duyệt đăng ký của sinh viên khác (IDOR); không được thay đổi điểm số, tự mở khóa điểm hoặc thay đổi kết luận điều kiện học vụ; không được tự sửa dữ liệu sự kiện đã chốt trong E-Profile (`SCHOOL_AUTHORITATIVE`); không được truy cập các trang quản trị khoa/hệ thống hay sửa đổi đề tài đã công bố của giảng viên.
- **Mối quan hệ với các tác nhân khác:** Nhận hướng dẫn, phản hồi tiến độ và điểm đánh giá từ `Giảng viên`; nhận phê duyệt ngoại lệ, đề tài, kết quả phúc khảo từ `Trưởng khoa`; ứng tuyển, thực hiện check-in QR và nhận đánh giá thực tập từ `Doanh nghiệp`; nhận hỗ trợ hành chính và giấy giới thiệu từ `Quản trị viên`/`Giáo vụ khoa`.

---

## 2. Giảng viên (`lecturer`)

- **Vai trò trong hệ thống:** Tác nhân chuyên môn chịu trách nhiệm trực tiếp đề xuất đề tài nghiên cứu/đồ án, xét duyệt nhận sinh viên, hướng dẫn chuyên môn hàng tuần, thẩm định đề cương/sản phẩm, tham gia hội đồng bảo vệ và thực hiện chấm điểm học thuật.
- **Mục tiêu sử dụng:** Công bố đề tài chuyên môn đúng hạn ngạch; quản lý hiệu quả danh sách sinh viên hướng dẫn; theo dõi tiến độ định kỳ và nhận cảnh báo sớm rủi ro trễ hạn; thực hiện chấm điểm, viết nhận xét và tham gia quy trình đánh giá hội đồng minh bạch.
- **Trách nhiệm nghiệp vụ:** Đảm bảo nội dung đề tài đúng chuẩn chương trình đào tạo; kiểm soát số lượng sinh viên nhận không vượt quá định mức phân công; phản hồi nhật ký hàng tuần và đề cương sinh viên; chấm điểm công tâm (bị chặn bởi quy tắc độ lệch tối đa 2,0 điểm theo `GradeCalculator`); thực hiện chỉnh sửa hậu bảo vệ khi có yêu cầu mở khóa điểm hợp lệ.
- **Phạm vi truy cập dữ liệu:** Xem và chỉnh sửa các đề tài do bản thân đề xuất (`topics.lecturer_id = actorId`); xem hồ sơ, tiến độ và bài nộp của sinh viên thuộc diện bản thân hướng dẫn hoặc thuộc hội đồng được phân công chấm; đọc khuyến nghị sức khỏe tiến độ (`AI_SUGGESTED`) trong phạm vi sinh viên được giao; đọc đánh giá và phiếu chấm trong phạm vi vai trò hội đồng (Chủ tịch, Thư ký, Phản biện, Ủy viên).
- **Các chức năng được phép thực hiện:** Tạo và quản lý đề tài (`lecturer/add_topic.php`, `lecturer/topics.php`); xét duyệt hoặc từ chối đăng ký sinh viên (`lecturer/registrations.php`); kiểm tra đề cương, phản hồi nhật ký tiến độ, xem sản phẩm cuối (`lecturer/submissions.php`); xem phân công hội đồng và lịch bảo vệ (`lecturer/council.php`); nhập và lưu điểm hướng dẫn/hội đồng (`lecturer/grading_form.php`, `UnifiedGradingWorkflow`); gửi yêu cầu mở khóa điểm (`lecturer/request_unlock.php`); theo dõi dashboard và báo cáo hướng dẫn (`lecturer/dashboard.php`).
- **Những thao tác bị giới hạn:** Bị loại trừ khỏi việc ngồi chấm hội đồng đối với chính sinh viên mình hướng dẫn (`CspSchedulePlanner`); không được chấm điểm sau khi bảng điểm đợt đã bị khóa nếu chưa có phê duyệt mở khóa; không được tự ý tăng chỉ tiêu định mức hướng dẫn; không xem hoặc sửa điểm của hội đồng mà giảng viên đó không tham gia.
- **Mối quan hệ với các tác nhân khác:** Hướng dẫn trực tiếp `Sinh viên`; chịu sự kiểm duyệt đề tài, phân công định mức và sắp xếp hội đồng của `Trưởng khoa`; phối hợp với `Quản trị viên` và `Giáo vụ khoa` trong công tác lập lịch, hoàn thiện biên bản và xuất điểm.

---

## 3. Trưởng khoa (`dean`)

- **Vai trò trong hệ thống:** Tác nhân lãnh đạo cấp đơn vị chuyên môn có thẩm quyền phê duyệt học vụ cao nhất ở cấp khoa (`SCHOOL_AUTHORITATIVE`) đối với quy hoạch đề tài, định mức giảng viên, điều chuyển hướng dẫn, phê duyệt lịch bảo vệ và giải quyết phúc khảo/ngoại lệ.
- **Mục tiêu sử dụng:** Giám sát sức khỏe tổng thể của đợt đồ án/thực tập cấp khoa; bảo đảm công bằng phân bổ tải giảng viên theo học hàm/học vị; điều phối hội đồng khoa học và giải quyết kịp thời các tình huống ngoại lệ hoặc khiếu nại điểm số.
- **Trách nhiệm nghiệp vụ:** Phê duyệt hoặc từ chối đề tài toàn khoa; cấu hình và rà soát hạn ngạch hướng dẫn theo quy định; xem xét hồ sơ xin ngoại lệ điều kiện của sinh viên; điều chuyển người hướng dẫn khi có sự cố; duyệt danh sách thành viên hội đồng và ban hành token phê duyệt chính thức cho lịch bảo vệ; giải quyết đơn phúc khảo và phê duyệt kết quả tổng hợp cuối đợt.
- **Phạm vi truy cập dữ liệu:** Truy cập toàn bộ dữ liệu đề tài, đăng ký, định mức giảng viên, hội đồng, bảng điểm, khiếu nại và các chỉ số DDSS (phễu, tải công tác, khoảng trống kỹ năng, kịch bản What-If) trong phạm vi quản lý cấp khoa và từng đợt đăng ký.
- **Các chức năng được phép thực hiện:** Truy cập dashboard điều hành DDSS (`dean/dashboard.php`, `DdssEndpoint`); quản lý hạn ngạch giảng viên (`dean/quotas.php`); thẩm định/duyệt đề tài (`admin/approve_topics.php` dùng chung quyền kiểm duyệt); giải quyết yêu cầu ngoại lệ học vụ (`dean/exception_requests.php`); điều chuyển người hướng dẫn (`dean/transfer.php`); phân công hội đồng (`dean/committees.php`); phê duyệt lịch bảo vệ bằng Dean Approval Token (`dean/manage_schedules.php`); xử lý đơn phúc khảo (`dean/appeals.php`); chốt kết quả đánh giá.
- **Những thao tác bị giới hạn:** Không trực tiếp sửa cấu hình hạ tầng kỹ thuật (máy chủ, khóa bí mật, sao lưu CSDL); không được sửa xóa lậu bản ghi nhật ký kiểm toán (`audit_logs`) hay chỉnh sửa thủ công dữ liệu đã ký Ed25519/neo chuỗi trên module `Trust`; không dùng kết quả gợi ý AI/DDSS để ghi đè tự động mà phải qua bước xác nhận có chủ đích.
- **Mối quan hệ với các tác nhân khác:** Chỉ đạo và kiểm duyệt hoạt động chuyên môn của `Giảng viên`; phê duyệt ngoại lệ và giải quyết phúc khảo cho `Sinh viên`; phối hợp chặt với `Quản trị viên` (khâu chuẩn bị đợt, chạy phân bổ, xếp lịch dự thảo) và `Giáo vụ khoa` (khâu biên bản và tổng hợp hành chính).

---

## 4. Quản trị viên (`admin`)

- **Vai trò trong hệ thống:** Tác nhân điều hành nghiệp vụ đào tạo cấp trường/phòng đào tạo, quản lý người dùng, vận hành các đợt đăng ký, chuẩn hóa dữ liệu đầu vào, kiểm duyệt doanh nghiệp và điều phối hành chính xuyên suốt chu kỳ đồ án/thực tập.
- **Mục tiêu sử dụng:** Thiết lập trơn tru lịch trình các đợt ĐATN/TTTN; quản trị tài khoản nội bộ và phân quyền; vận hành công cụ phân bổ tự động, sắp xếp lịch bảo vệ, quản lý giấy giới thiệu và xuất báo cáo tổng hợp.
- **Trách nhiệm nghiệp vụ:** Tạo mới và đóng/mở đợt đăng ký; kiểm tra điều kiện sinh viên; đồng bộ danh sách đào tạo từ ERP (thủ công qua trang quản trị); kiểm duyệt pháp nhân doanh nghiệp mới đăng ký; xử lý đơn hủy đăng ký và ngoại lệ nộp muộn; tổ chức khởi tạo phòng/đợt hội đồng, quản lý biên bản và trung tâm xuất báo cáo/bảng điểm.
- **Phạm vi truy cập dữ liệu:** Theo định nghĩa tại `Role.php`, `admin` được ánh xạ quyền toàn phần `['*']`, cho phép truy cập quản trị hầu hết dữ liệu nghiệp vụ trên các bảng học vụ, tài khoản, doanh nghiệp, chứng từ và báo cáo (trừ các giới hạn bảo vệ toàn vẹn không cho sửa hậu kiểm mật mã đã niêm phong ngoài phạm vi API quản trị).
- **Các chức năng được phép thực hiện:** Quản lý tài khoản và RBAC (`admin/users.php`, `admin/edit_user.php`); cấu hình đợt đăng ký và học vụ (`admin/registration_rounds.php`, `admin/administration.php`, `admin/settings.php`); quản lý sinh viên và kiểm tra điều kiện (`admin/students.php`); đồng bộ ERP (`admin/sync_erp.php`); duyệt hủy đăng ký, duyệt đề cương, duyệt nộp muộn; chạy phân bổ tự động Gale–Shapley (`admin/allocation.php`); kiểm duyệt doanh nghiệp (`admin/verify_enterprises.php`) và quản lý giấy giới thiệu (`admin/manage-letters.php`); cấu hình lịch và biên bản hội đồng (`admin/defense.php`, `admin/council-scheduler.php`, `admin/minutes_management.php`); quản lý mở khóa điểm và phúc khảo (`admin/unlock_requests.php`, `admin/appeals_management.php`); trung tâm xuất báo cáo (`admin/export_center.php`, `admin/export_results.php`) và xem nhật ký hệ thống (`admin/system_logs.php`).
- **Những thao tác bị giới hạn:** Không được thay đổi các bản ghi đã chốt trên Ethereum Blockchain Sepolia (tính bất biến mật mã); không được truy cập khóa riêng (private key) ngoài quyền cấu hình môi trường nếu tách quyền hạ tầng; các hành động như phê duyệt lịch hoặc xử lý khiếu nại chuyên môn có phân tách luồng xác nhận tại cổng `Trưởng khoa`.
- **Mối quan hệ với các tác nhân khác:** Hỗ trợ hạ tầng dữ liệu đợt cho `Trưởng khoa`, `Giáo vụ khoa`, `Giảng viên` và `Sinh viên`; trực tiếp thẩm định tư cách tham gia của `Doanh nghiệp`; giám sát cùng `Quản trị viên kỹ thuật`.

---

## 5. Giáo vụ khoa (`secretary`)

- **Vai trò trong hệ thống:** Tác nhân hành chính chuyên trách hỗ trợ công tác thư ký hội đồng, kiểm soát hồ sơ và điều phối tiến độ văn bản hành chính tại cấp khoa.
- **Mục tiêu sử dụng:** Theo dõi hồ sơ đăng ký, tổng hợp đề tài, hỗ trợ tổ chức hội đồng bảo vệ và ghi nhận biên bản, văn bản điều hành học vụ đúng biểu mẫu.
- **Trách nhiệm nghiệp vụ:** Rà soát tính hợp lệ hồ sơ hành chính của sinh viên trước khi trình duyệt bảo vệ; cập nhật và quản lý biên bản hội đồng bảo vệ; tiếp nhận và phân luồng yêu cầu hành chính giữa sinh viên, giảng viên và trưởng khoa.
- **Phạm vi truy cập dữ liệu:** Theo `Role.php` (`PERMISSIONS_MAP`), vai trò `secretary` sở hữu chính xác **7 quyền định danh**: quản lý/xem bảng điều khiển khoa, xem danh sách sinh viên/đăng ký, hỗ trợ quản lý đề tài, quản lý hồ sơ/biên bản hội đồng, theo dõi nộp bài, quản lý thông báo và hỗ trợ xuất biểu mẫu học vụ theo phân quyền khoa.
- **Các chức năng được phép thực hiện:** Truy cập cổng riêng `src/secretary/e-profile.php` (hiện là tệp giao diện chính duy nhất trong `src/secretary/`) và tương tác với các API/module được phân quyền cho khối văn phòng khoa như quản lý biên bản bảo vệ, rà soát danh sách nộp báo cáo và hỗ trợ điều phối thông báo.
- **Những thao tác bị giới hạn:** Không có quyền quyết định học vụ độc lập cao nhất như `Trưởng khoa` (không thay thế chữ ký/token phê duyệt lịch của Trưởng khoa hoặc tự ý nâng điểm); không có quyền quản trị tài khoản RBAC, cấu hình hệ thống hay vận hành sao lưu CSDL. Trong mã nguồn hiện tại, thư mục cổng `src/secretary/` mới triển khai 1 trang chính (`dashboard.php`), phần lớn tác vụ thư ký hội đồng thực thi thông qua các API/module dùng chung hoặc điều phối phối hợp với `admin/` và `dean/`.
- **Mối quan hệ với các tác nhân khác:** Làm việc trực tiếp dưới sự chỉ đạo của `Trưởng khoa`; phối hợp với `Quản trị viên` trong khâu biên bản và xuất danh sách; nhắc nhở hành chính đối với `Giảng viên` và `Sinh viên`.

---

## 6. Quản trị viên kỹ thuật (`it_admin`)

- **Vai trò trong hệ thống:** Tác nhân vận hành hệ thống công nghệ thông tin, chịu trách nhiệm bảo trì máy chủ, cấu hình dịch vụ tích hợp (SMTP, Google OAuth, Qdrant, Sepolia RPC, Embedding container), giám sát sức khỏe dịch vụ và sao lưu/khôi phục cơ sở dữ liệu.
- **Mục tiêu sử dụng:** Bảo đảm hệ thống vận hành ổn định 24/7, kiểm soát nhật ký an ninh (`security_vault_logs`, `audit_logs`), giám sát kết nối các dịch vụ ngoài và thực hiện sao lưu/phục hồi an toàn khi có sự cố kỹ thuật.
- **Trách nhiệm nghiệp vụ:** Cấu hình biến môi trường, khóa ký Ed25519, chứng chỉ TSA; theo dõi sức khỏe endpoint (`api/health.php`), hàng đợi email (`cron/process_mail_queue.php`), tác vụ cron tự động; chạy kiểm thử hồi quy và thực thi quy trình sao lưu/khôi phục cơ sở dữ liệu định kỳ (`scripts/backup_db.php`, `scripts/restore_db.php`).
- **Phạm vi truy cập dữ liệu:** Trong `Role.php`, `it_admin` cũng được ánh xạ tập quyền `['*']` ở lớp `AuthorizeAction`; ở khía cạnh vận hành thực tế còn sở hữu quyền truy cập hạ tầng máy chủ Docker, tệp nhật ký lỗi, cấu hình kết nối và tập lệnh CLI.
- **Các chức năng được phép thực hiện:** Truy cập trang quản trị cấu hình (`admin/settings.php`), nhật ký hệ thống (`admin/system_logs.php`), kiểm tra sức khỏe (`api/health.php`), quản lý tác vụ nền (`background_jobs`, `jobs`), đồng bộ cấu hình tích hợp và thực thi script vận hành CLI (backup/restore/verify).
- **Những thao tác bị giới hạn:** Theo nguyên tắc quản trị và toàn vẹn nghiệp vụ, vai trò kỹ thuật không được phép can thiệp làm sai lệch quyết định học vụ (chấm điểm, thay đổi kết quả phúc khảo của sinh viên) dù `AuthorizeAction::hasRole()` hiện tại vẫn cho phép bypass tương tự `admin` (một điểm cần tách biệt chặt chẽ hơn nếu triển khai thực tế quy mô lớn). Không thể thay đổi lịch sử hash đã neo lên mạng Ethereum công khai.
- **Mối quan hệ với các tác nhân khác:** Hỗ trợ hạ tầng cho `Quản trị viên` đào tạo và toàn bộ người dùng; trực tiếp giám sát kết nối với `Hệ thống và dịch vụ bên ngoài`.

---

## 7. Doanh nghiệp (`enterprise`)

- **Vai trò trong hệ thống:** Tác nhân đối tác sử dụng cổng B2B ngoài trường, tham gia trực tiếp vào quy trình cung cấp vị trí thực tập, tiếp nhận, theo dõi quá trình làm việc thực tế và đánh giá kết quả thực tập tốt nghiệp của sinh viên.
- **Mục tiêu sử dụng:** Đăng ký tham gia mạng lưới đối tác nhà trường; tuyển chọn sinh viên thực tập phù hợp; quản lý quy trình tiếp nhận chuẩn hóa bằng mã QR; xác nhận nhật ký thực tập tuần và gửi phiếu đánh giá năng lực có giá trị đối soát với nhà trường.
- **Trách nhiệm nghiệp vụ:** Cung cấp thông tin pháp nhân trung thực (mã số thuế, người liên hệ, quy mô, mô tả doanh nghiệp) để chờ thẩm định; xét duyệt minh bạch hồ sơ ứng tuyển của sinh viên; thực hiện quét/xác nhận tiếp nhận sinh viên đúng thực tế; nhận xét nhật ký tuần và đánh giá cuối kỳ thực tập công bằng trước khi khóa phiếu.
- **Phạm vi truy cập dữ liệu:** Theo `Role::PERMISSIONS_MAP` (3 quyền cơ bản) kết hợp dịch vụ `EnterpriseResourceAuthorization`, doanh nghiệp chỉ được truy cập và chỉnh sửa hồ sơ doanh nghiệp của chính đơn vị mình (`enterprise_memberships`), các đề tài thực tập do mình tạo (`enterprise_topics`), hồ sơ sinh viên đã ứng tuyển vào đơn vị mình, nhật ký và phiếu đánh giá của các sinh viên thuộc diện đang thực tập tại doanh nghiệp đó.
- **Các chức năng được phép thực hiện:** Đăng ký tài khoản doanh nghiệp mới (`register_enterprise.php`); quản lý hồ sơ đơn vị (`enterprise/profile.php`); đăng và quản lý đề tài/vị trí thực tập (`enterprise/topics.php`); xét duyệt ứng viên (`enterprise/applications.php`); quét mã QR tiếp nhận sinh viên (`enterprise/scan_qr.php`, `verify_qr.php`); thẩm định nhật ký thực tập tuần (`enterprise/intern-logbooks.php`); chấm điểm và ký xác nhận đánh giá thực tập (`enterprise/evaluate.php`, `enterprise/evaluations.php`).
- **Những thao tác bị giới hạn:** Doanh nghiệp ở trạng thái chưa xác minh (`pending` / bị từ chối) không được phép tiếp nhận sinh viên chính thức; không được xem danh sách sinh viên thực tập tại doanh nghiệp đối thủ hoặc dữ liệu điểm ĐATN lý thuyết của sinh viên tại trường; không được sửa phiếu đánh giá sau khi đã nộp chốt/khóa (`isEnterpriseEvaluationLocked`).
- **Mối quan hệ với các tác nhân khác:** Nhận sự thẩm định pháp nhân và giấy giới thiệu từ `Quản trị viên`; tiếp nhận, quản lý công việc hàng tuần và chấm điểm thực tập cho `Sinh viên`; cung cấp kết quả đánh giá đầu vào cho quy trình tổng hợp điểm của `Giảng viên` và `Trưởng khoa`.

---

## 8. Người dùng tra cứu công khai (Public / Anonymous Verifier)

- **Vai trò trong hệ thống:** Tác nhân ẩn danh (không cần tài khoản hay phiên đăng nhập) đại diện cho nhà tuyển dụng, cơ quan kiểm định, trường đối tác hoặc cá nhân quét mã QR / mở liên kết công khai để xác minh tính xác thực của chứng từ học thuật do Smart-Thesis phát hành.
- **Mục tiêu sử dụng:** Xác nhận tức thời tình trạng hợp lệ của giấy giới thiệu thực tập, Hồ sơ học thuật điện tử (phiên bản chia sẻ công khai) hoặc chứng nhận hoàn tất có chữ ký số và bằng chứng Blockchain mà không cần gửi công văn xác minh thủ công tới nhà trường.
- **Trách nhiệm nghiệp vụ:** Sở hữu mã định danh tra cứu hợp lệ hoặc gói bằng chứng `SmartThesis-Portable-Proof-V1` được người có quyền chia sẻ; không lạm dụng quét tự động quá ngưỡng cho phép.
- **Phạm vi truy cập dữ liệu:** Bị giới hạn cực kỳ nghiêm ngặt ở chế độ **Chỉ đọc tối giản và ẩn danh PII mặc định**. Tại `verify-letter.php`, chỉ xem được trạng thái `ISSUED` hoặc `NOT_VERIFIED` mà không thấy bất kỳ thông tin cá nhân nào của sinh viên. Tại `verify-academic-credential.php`, chỉ xem được kết quả xác minh chữ ký Ed25519, dấu thời gian, mã gốc Merkle, liên kết hợp đồng Sepolia hoặc tải gói chứng nhận công khai đã gắn token chia sẻ hợp lệ (`publicVerify($token)`).
- **Các chức năng được phép thực hiện:** Tra cứu hiệu lực giấy giới thiệu thực tập qua `verify-letter.php`; xác minh chứng nhận hoàn tất và tải gói bằng chứng `SmartThesis-Portable-Proof-V1` kèm tự kiểm tra SHA-256 trên trình duyệt qua `verify-academic-credential.php`; tra cứu E-Profile công khai qua `verify-e-profile.php` (theo mã token chia sẻ); riêng liên kết `verify_qr.php` phục vụ quét tiếp nhận thực tập dùng mã `qr_token` trực tiếp của giấy giới thiệu.
- **Những thao tác bị giới hạn:** Hoàn toàn không có quyền đăng nhập vào cổng nội bộ; bị chặn tham số `id`/`hash` tùy tiện trên `verify-letter.php` (trả về HTTP 400); không được phép liệt kê danh sách sinh viên toàn trường; không thể kích hoạt tính toán AI, DDSS hay chỉnh sửa bất kỳ trạng thái học vụ nào.
- **Mối quan hệ với các tác nhân khác:** Tiếp nhận token hoặc tệp bằng chứng chia sẻ từ `Sinh viên` hoặc từ giấy tờ do `Quản trị viên` cấp; kiểm chứng độc lập bằng chứng do hệ thống phát hành thông qua mạng `Ethereum Sepolia` hoặc công cụ trình duyệt cục bộ.

---

## 9. Hệ thống và dịch vụ bên ngoài (External Systems & Background Actors)

Đây là nhóm tác nhân phi con người bao gồm các bộ lập lịch nội bộ (`Cron`), hệ thống đào tạo ngoài (ERP) và 5 nhóm dịch vụ hạ tầng bên thứ ba tương tác với Smart-Thesis qua các giao thức mạng tiêu chuẩn:

1. **Hệ thống Đào tạo Nhà trường (ERP Client / M2M):** Tương tác qua `api/v1/sync_erp.php` bằng giao thức xác thực máy-với-máy (M2M) để đẩy dữ liệu sinh viên, danh mục ngành, điều kiện học lực (GPA/tín chỉ) vào bảng học vụ cốt lõi.
2. **Tác vụ định kỳ nội bộ (`Cron Jobs`):** Gồm 3 tiến trình tự động (`src/cron/check_deadline.php` kiểm tra đóng đợt đăng ký và kích hoạt phân bổ dự thảo tự động; `src/cron/process_mail_queue.php` gửi lô tối đa 50 email chờ từ bảng `mail_queue` với tối đa 3 lần thử; `src/cron/weekly_logbook_reminder.php` quét nhắc nhật ký định kỳ khung 12 tuần B2B / 15 tuần đồ án nội bộ).
3. **Cụm dịch vụ Trí tuệ nhân tạo & Vector (Google Gemini API, Local E5 Embedding HTTP Service, Qdrant Vector Database):** Tiếp nhận văn bản đã khử định danh trong phạm vi cho phép (`AiExternalProcessingPolicy`) để trả về vector embedding 768/384 chiều hoặc danh sách điểm lân cận cosin; luôn bị cô lập bằng deadline `hrtime` và cơ chế fallback.
4. **Dịch vụ Tin cậy & Mạng Blockchain (RFC 3161 TSA Server & Ethereum Sepolia RPC / NodeJS Client):** Nhận hàm băm SHA-256 (`messageImprint`) để cấp phản hồi dấu thời gian `.tsr` và tiếp nhận giao dịch `anchorRoot` từ ví owner ghi mã `bytes32 root` lên hợp đồng `AcademicAnchor.sol` tại địa chỉ `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`.
5. **Dịch vụ Xác thực, Lưu trữ & Truyền thông (SMTP Mailer, Google OAuth/Drive, reCAPTCHA):** Phục vụ đăng nhập SSO/khôi phục mật khẩu, kiểm tra chống bot, đồng bộ tài liệu lưu trữ đám mây (nếu cấu hình) và gửi thông báo điện tử qua hàng đợi bất đồng bộ.
- **Giới hạn bất biến đối với toàn bộ nhóm tác nhân thứ 9:** Không dịch vụ ngoài nào (AI, Qdrant, TSA, Blockchain, SMTP) có quyền ra quyết định thay đổi trạng thái học vụ chính thức của hệ thống Core; duy nhất kênh đồng bộ ERP được phép cập nhật dữ liệu nguồn đào tạo theo hợp đồng xác thực riêng.

---

## Bảng Tổng Hợp Phân Nhóm 9 Tác Nhân

| STT | Mã / Tên tác nhân | Định danh `Role.php` | Phạm vi tác động chính | Phân cấp thẩm quyền học vụ |
|---|---|---|---|---|
| 1 | Sinh viên | `student` | Cổng `student/`, hồ sơ cá nhân, đăng ký, nộp bài, E-Profile | Tự phục vụ bản thân; không tự xác lập kết quả học vụ |
| 2 | Giảng viên | `lecturer` | Cổng `lecturer/`, đề tài, duyệt SV, hướng dẫn, hội đồng, chấm điểm | Thẩm quyền hướng dẫn & chấm điểm trong phân công |
| 3 | Trưởng khoa | `dean` | Cổng `dean/` & DDSS, hạn ngạch, duyệt đề tài, ngoại lệ, lịch bảo vệ, phúc khảo | Thẩm quyền phê duyệt học vụ cao nhất cấp khoa |
| 4 | Quản trị viên | `admin` | Cổng `admin/`, tài khoản, đợt, phân bổ, doanh nghiệp, chứng từ, báo cáo | Điều hành hành chính & quy trình toàn hệ thống (`['*']`) |
| 5 | Giáo vụ khoa | `secretary` | Cổng `secretary/`, biên bản hội đồng, hỗ trợ hồ sơ và điều phối thông báo | Hỗ trợ hành chính cấp khoa (7 quyền trong `PERMISSIONS_MAP`) |
| 6 | Quản trị viên kỹ thuật | `it_admin` | Cấu hình hệ thống, `system_logs`, `health`, sao lưu/phục hồi, cron | Quản trị vận hành kỹ thuật (`['*']` ở `Role.php`) |
| 7 | Doanh nghiệp | `enterprise` | Cổng `enterprise/`, đề tài thực tập, ứng tuyển, QR, nhật ký & đánh giá B2B | Đánh giá & tiếp nhận thực tập trong phạm vi đơn vị |
| 8 | Người dùng tra cứu công khai | Không đăng nhập | `verify-letter.php`, `verify-academic-credential.php`, `verify-e-profile.php`, `verify_qr.php` | Chỉ đọc công khai theo token (không PII ở trang tra cứu chuẩn) |
| 9 | Hệ thống & dịch vụ bên ngoài | M2M / Cron / Dịch vụ ngoài | `api/v1/sync_erp.php`, `cron/*`, Gemini, Qdrant, E5, TSA, Sepolia, SMTP/Google | Tích hợp dữ liệu hoặc hỗ trợ/xác minh (không tự duyệt học vụ) |
