# Tổng Quan Hệ Thống Và Tính Toàn Vẹn Nghiệp Vụ (System Overview & Business Integrity)

## 1. Bối cảnh hình thành hệ thống

Quy trình quản lý Đồ án tốt nghiệp (ĐATN), Khóa luận tốt nghiệp (KLTN) và Thực tập tốt nghiệp (TTTN) tại các cơ sở giáo dục đại học khối kỹ thuật và công nghệ thông tin đòi hỏi sự phối hợp liên tục trong thời gian dài (thường kéo dài 10–12 tuần thực hiện chính thức theo các quy chế đào tạo nội bộ đang tham chiếu) giữa nhiều bên: Sinh viên, Giảng viên hướng dẫn, Trưởng khoa, Thư ký khoa, Quản trị viên đào tạo, Doanh nghiệp tiếp nhận thực tập và các bên thứ ba cần xác minh kết quả học thuật.

Trong thực tiễn vận hành truyền thống tại nhiều khoa đào tạo, vòng đời này thường bị phân mảnh qua nhiều kênh rời rạc: đăng ký đề tài bằng biểu mẫu trực tuyến chung, trao đổi tiến độ qua email cá nhân hoặc ứng dụng nhắn tin, lưu trữ tệp báo cáo cục bộ, ghép hội đồng trên bảng tính và cấp giấy tờ chứng nhận dưới dạng văn bản giấy khó kiểm chứng lại từ xa. Smart-Thesis được xây dựng như một nền tảng quản trị tập trung toàn trình, thống nhất toàn bộ dữ liệu nghiệp vụ trên một cơ sở dữ liệu quan hệ chuẩn tắc kết hợp kiến trúc phân tầng hiện đại (Domain – Application – Infrastructure – Presentation) cùng các phân hệ hỗ trợ thông minh và xác thực mật mã hậu kiểm.

## 2. Bài toán thực tế cần giải quyết

Khảo sát thực tế cấu trúc dự án và các quy trình hiện hữu cho thấy Smart-Thesis giải quyết sáu nhóm bài toán cốt lõi sau:

1. **Chuẩn hóa vòng đời nghiệp vụ liên thông giữa ĐATN/KLTN và TTTN:** Đảm bảo sinh viên không thể bỏ qua các cổng kiểm tra điều kiện học lực (GPA, số tín chỉ tích lũy, các điều kiện ngoại lệ được phê duyệt), không vượt định mức hướng dẫn của giảng viên và duy trì chuỗi trạng thái nhất quán từ lúc lập đợt đăng ký đến khi hoàn tất chỉnh sửa sau bảo vệ.
2. **Minh bạch hóa phân bổ đề tài và tổ chức hội đồng:** Giảm xung đột nguyện vọng và tình trạng phân bổ thiên vị thông qua bài toán ghép đôi ổn định (Gale–Shapley nhiều-một) cùng cơ chế kiểm soát ràng buộc lập lịch bảo vệ và tránh xung đột lợi ích (người hướng dẫn không chấm hội đồng sinh viên mình hướng dẫn).
3. **Kết nối doanh nghiệp (B2B) trong quản lý thực tập:** Giải quyết khâu kiểm duyệt pháp nhân doanh nghiệp tiếp nhận, quản lý đề tài thực tập từ doanh nghiệp, cấp phát giấy giới thiệu có mã QR chống giả mạo, xác nhận tiếp nhận sinh viên tại đơn vị và tiếp nhận đánh giá trực tiếp từ doanh nghiệp.
4. **Hỗ trợ tìm kiếm, cảnh báo sớm và điều phối quyết định cấp khoa:** Giúp sinh viên khám phá đề tài phù hợp qua truy hồi từ vựng và ngữ nghĩa, hỗ trợ giảng viên phát hiện sớm sinh viên có dấu hiệu đứt gãy báo cáo tiến độ tuần, đồng thời cung cấp cho Trưởng khoa công cụ phân tích phễu tiến độ, tải hướng dẫn và mô phỏng kịch bản (DDSS) trước khi ban hành quyết định chính thức.
5. **Bảo chứng tính toàn vẹn và khả năng kiểm chứng độc lập sau hoàn tất:** Khắc phục tình trạng giấy tờ hoặc bảng điểm có thể bị sửa đổi hồi tố thông qua cơ chế chuẩn hóa RFC 8785, ký số bất đối xứng Ed25519, dấu thời gian RFC 3161, cây Merkle và neo bằng chứng gốc không chứa dữ liệu cá nhân lên mạng tương thích Ethereum.
6. **Cô lập lỗi dịch vụ ngoài khỏi vận hành học vụ cốt lõi:** Đảm bảo các dịch vụ phụ thuộc ngoài như API mô hình ngôn ngữ/embedding (Gemini), Qdrant vector DB, máy chủ TSA hay Blockchain RPC có thể gặp sự cố mà không làm gián đoạn hoặc làm sai lệch các giao dịch học vụ chính thức trên CSDL nhà trường.

## 3. Mục tiêu xây dựng hệ thống

- **Mục tiêu nghiệp vụ:** Số hóa khép kín quy trình ĐATN, KLTN và TTTN theo đúng thẩm quyền phân cấp của nhà trường; minh bạch dữ liệu quá trình từ lúc đăng ký đến khi khóa điểm, phúc khảo và lưu trữ hồ sơ học thuật điện tử.
- **Mục tiêu kiến trúc và bảo mật:** Áp dụng nguyên lý phân tầng rõ ràng trong từng module miền, kiểm soát chặt chẽ xác thực phiên, phân quyền theo vai trò (RBAC) và quyền sở hữu bản ghi (IDOR prevention), chống tấn công CSRF, chuẩn hóa truy vấn PDO tham số hóa và thực thi kiểm soát rò rỉ PII khi tương tác với AI bên ngoài hoặc mạng Blockchain.
- **Mục tiêu kỹ thuật hàm lượng cao:** Tích hợp các thuật toán phân bổ, tối ưu ràng buộc, truy hồi thông tin lai, hệ hỗ trợ ra quyết định dựa trên ảnh chụp dữ liệu (Snapshot DDSS) và chuỗi xác thực mật mã hiện đại tương thích với chuẩn công nghiệp mở.

## 4. Phạm vi nghiệp vụ và vòng đời quản lý xuyên suốt

Hệ thống vận hành trên cơ sở dữ liệu chuẩn hóa `SCHEMA-CANON-V3` gồm **57 bảng**, **545 cột** và **100 khóa ngoại vật lý** (100% bảng đều có liên kết quan hệ, không tồn tại bảng cô lập), tổ chức xuyên suốt vòng đời hai tuyến song hành hoặc liên kết chặt là **Đồ án/Khóa luận tốt nghiệp** và **Thực tập tốt nghiệp**:

1. **Giai đoạn Chuẩn bị Học vụ:** Quản trị viên và Trưởng khoa thiết lập đợt đăng ký (`registration_rounds`), cấu hình thông số hệ thống (`system_settings`), đồng bộ dữ liệu sinh viên/điều kiện học lực, thiết lập hạn ngạch hướng dẫn cho từng giảng viên và xử lý các đơn xin ngoại lệ học vụ (`exception_requests`).
2. **Giai đoạn Khởi tạo và Thẩm định Đề tài:** Giảng viên, Doanh nghiệp đã xác minh hoặc Sinh viên đề xuất đề tài mới; Trưởng khoa hoặc hội đồng thẩm định thực hiện kiểm duyệt công bố vào kho đề tài (`topics`, `enterprise_topics`, `topic_offerings`). Sinh viên có thể tra cứu qua từ khóa BM25/TF-IDF hoặc ngữ nghĩa có kiểm soát.
3. **Giai đoạn Đăng ký, Tiếp nhận và Phân bổ:** Sinh viên đăng ký nguyện vọng đề tài ĐATN/KLTN (`registrations`, `preferences`) hoặc ứng tuyển đề tài thực tập doanh nghiệp (`topic_applications`, `enterprise_internships`, `internship_placements`). Hệ thống hỗ trợ giảng viên xét duyệt trực tiếp, điều phối tự động bằng Gale–Shapley ở mức nháp đề xuất, xử lý hủy đăng ký, thay đổi/chuyển đề tài (`cancel_requests`, `topic_change_requests`, `topic_transfer_requests`), cấp giấy giới thiệu thực tập (`introduction_letters`) và xác nhận tiếp nhận tại doanh nghiệp qua mã QR.
4. **Giai đoạn Thực hiện, Giám sát và Nộp sản phẩm:** Sinh viên nộp đề cương (`submissions`, `documents`), ghi nhật ký báo cáo tiến độ tuần (`weekly_reports`, `enterprise_weekly_reports`), theo dõi các mốc đồ án (`thesis_milestones`). Giảng viên và doanh nghiệp phản hồi, thẩm định; hệ thống chạy nhắc nhở hàng tuần và phân tích sức khỏe tiến độ tham khảo; xử lý đơn nộp muộn có duyệt ngoại lệ trước khi sinh viên nộp báo cáo và sản phẩm cuối kỳ.
5. **Giai đoạn Hội đồng, Bảo vệ và Đánh giá:** Quản trị viên và Trưởng khoa kiểm tra điều kiện ra hội đồng, thành lập hội đồng bảo vệ (`defense_councils`, `councils`, `council_members`), phân công sinh viên và lập lịch bảo vệ kiểm tra xung đột (`defense_schedules`, phê duyệt bởi Trưởng khoa), quản lý biên bản (`defenses`). Giảng viên hướng dẫn, hội đồng và doanh nghiệp thực hiện chấm điểm (`grades`, `enterprise_evaluations`, `academic_assessment_records`) với cơ chế kiểm tra độ lệch điểm, chốt/khóa điểm, xử lý yêu cầu mở khóa điểm và giải quyết đơn phúc khảo (`grade_appeals`).
6. **Giai đoạn Sau Bảo vệ, Hồ sơ Học thuật và Xác thực Niềm tin:** Sinh viên hoàn thành chỉnh sửa sau bảo vệ và nộp bản hoàn thiện; các sự kiện học thuật đã chốt chính thức chảy sang **Hồ sơ học thuật điện tử (E-Profile)** ở chế độ chỉ đọc và có thể được phát hành chứng nhận (`academic_credentials`), ký số Ed25519, đóng dấu thời gian (`tsa_records`), gom lô Merkle và neo gốc chứng thực lên mạng Ethereum Sepolia để bất kỳ bên thứ ba nào cũng kiểm chứng được qua cổng công khai.

## 5. Đối tượng sử dụng tổng quát

Hệ thống phục vụ 9 nhóm tác nhân nghiệp vụ và kỹ thuật thực tế:
- **Nhóm tác nhân nội bộ điều hành học vụ:** Quản trị viên (`admin`), Quản trị viên kỹ thuật (`it_admin`), Trưởng khoa (`dean`), Thư ký khoa (`secretary`).
- **Nhóm tác nhân chuyên môn và học tập trực tiếp:** Giảng viên (`lecturer`), Sinh viên (`student`).
- **Nhóm tác nhân đối tác ngoài trường:** Doanh nghiệp (`enterprise`).
- **Nhóm tác nhân kiểm chứng công khai và tích hợp hệ thống:** Người dùng tra cứu công khai (ẩn danh, qua `verify-academic-credential.php`, `verify-letter.php`, `verify_qr.php`, `verify-e-profile.php`) và Hệ thống/Dịch vụ bên ngoài (ERP đồng bộ qua `api/v1/sync_erp.php`, máy chủ Gemini, dịch vụ Qdrant, máy chủ TSA RFC 3161, mạng Blockchain EVM Sepolia, máy chủ SMTP và Google OAuth/Drive).

## 6. Phân nhóm 20 khối chức năng và mối liên hệ liên nhóm

Dựa trên kết quả rà soát mã nguồn toàn dự án, hệ thống được cấu trúc thành **20 nhóm chức năng (G01–G20)**:

- **Nhóm G01 (Xác thực và Quản lý tài khoản)** và **G02 (Quản lý học vụ):** Tạo nền tảng danh tính, phiên, phân quyền, đợt đăng ký và điều kiện học lực làm đầu vào bắt buộc cho mọi nhóm nghiệp vụ khác.
- **Nhóm G03 (Quản lý đề tài)** và **G04 (Đăng ký và Phân bổ đề tài):** Thiết lập kho đề tài chính thức và xác lập mối liên kết gán sinh viên – giảng viên – đề tài.
- **Nhóm G05 (Quản lý thực tập doanh nghiệp):** Chạy nhánh nghiệp vụ B2B liên thông trực tiếp với G03 (đề tài doanh nghiệp), G04 (điều chuyển/nơi thực tập), G07 (nhật ký thực tập tại đơn vị), G11 (đánh giá của doanh nghiệp) và G16 (chữ ký số và xác nhận QR).
- **Nhóm G06 (Quản lý đề cương)**, **G07 (Quản lý tiến độ thực hiện)**, **G08 (Quản lý báo cáo và sản phẩm)** và **G09 (Hỗ trợ hướng dẫn sinh viên):** Kiểm soát chuỗi thực thi và sản phẩm trung gian tạo điều kiện đầu vào để sinh viên đủ điều kiện chuyển sang bảo vệ.
- **Nhóm G10 (Quản lý hội đồng và Lịch bảo vệ)**, **G11 (Quản lý đánh giá và Kết quả)** và **G12 (Quản lý sau bảo vệ):** Xác lập điểm số chính thức, giải quyết khiếu nại/phúc khảo và khép kín nghĩa vụ học vụ cuối khóa.
- **Nhóm G13 (Hồ sơ học thuật điện tử – E-Profile)** và **G16 (Xác thực học thuật và Blockchain):** Tiêu thụ dữ liệu **đã chốt ở chế độ chỉ đọc** từ G07, G08, G11, G12 (và thành tích nghiên cứu tại G20) để xuất hồ sơ chính thức và bảo chứng toán học chống sửa đổi.
- **Nhóm G14 (Trí tuệ nhân tạo – Academic Intelligence)** và **G15 (Hệ hỗ trợ ra quyết định – DDSS):** Đọc dữ liệu phạm vi được ủy quyền từ G02, G03, G04, G05, G07, G10, G11 để đưa ra gợi ý tham khảo, cảnh báo tiến độ và mô phỏng phân bổ/hội đồng.
- **Nhóm G17 (Thông báo và Nhắc nhở)**, **G18 (Thống kê và Báo cáo)**, **G19 (Quản trị và Vận hành)** và **G20 (Chức năng bổ sung phát hiện trong mã nguồn):** Bảo đảm truyền thông đa kênh, xuất biểu mẫu quản lý, kiểm toán bảo mật, sao lưu/khôi phục và bổ trợ các module như quản lý sở hữu trí tuệ/đạo văn mã nguồn (`code_fingerprints`, `copyright_ledger`, `plagiarism_scans`), phỏng vấn tốt nghiệp (`exit_interviews`), thành tích nghiên cứu (`research_achievements`) và ủy quyền quản trị (`delegation`).

## 7. Giá trị mang lại cho từng đối tượng sử dụng

- **Đối với Sinh viên:** Tiếp cận minh bạch kho đề tài và gợi ý tìm kiếm có giải thích; theo dõi trực quan từng trạng thái xét duyệt, lịch bảo vệ, phản hồi tiến độ, kết quả phúc khảo và sở hữu hồ sơ học thuật cùng chứng nhận điện tử có thể chia sẻ cho nhà tuyển dụng kiểm chứng tức thì.
- **Đối với Giảng viên:** Quản lý tập trung sinh viên hướng dẫn và đề tài; nhận cảnh báo sớm rủi ro trễ tiến độ dựa trên bằng chứng thực tế; nhập điểm nhanh kèm tự động kiểm tra độ lệch điểm hội đồng; theo dõi phân công hội đồng tránh trùng lịch.
- **Đối với Trưởng khoa và Thư ký khoa:** Nắm bắt toàn cảnh tiến độ qua phễu DDSS, giám sát tải hướng dẫn đúng định mức, phê duyệt các quyết định trọng yếu (đề tài, ngoại lệ, lịch bảo vệ, phúc khảo) với đầy đủ dấu vết kiểm toán.
- **Đối với Doanh nghiệp:** Tham gia trực tiếp từ khâu đề xuất đề tài thực tập, xét duyệt hồ sơ, tiếp nhận sinh viên qua QR đến xác nhận nhật ký tuần và đánh giá kết quả thực tập cuối đợt.
- **Đối với Nhà trường và Bên thứ ba:** Bảo toàn kỷ luật dữ liệu giữa hồ sơ tự khai báo và thành tích học vụ chính thức, sẵn sàng tích hợp đồng bộ dữ liệu đào tạo và cung cấp cơ chế xác minh chứng nhận không phụ thuộc hoàn toàn vào tương tác thủ công.

---

## 8. Phân Tích Tính Toàn Vẹn Nghiệp Vụ (Business Integrity Analysis)

Kiến trúc Smart-Thesis đặt ra ba nguyên tắc bất biến nhằm bảo vệ tính hợp pháp học vụ, quyền riêng tư và tính ổn định vận hành. Bảng và phân tích dưới đây đánh giá mức độ tuân thủ thực tế trong mã nguồn hiện hành:

### 8.1. Academic Core – SCHOOL_AUTHORITATIVE

Mọi quyết định có giá trị học vụ (duyệt đề tài, phân bổ chính thức, phê duyệt ngoại lệ, chốt lịch bảo vệ, nhập/khóa điểm, duyệt phúc khảo, xác nhận chỉnh sửa sau bảo vệ) thuộc độc quyền của các tác nhân có thẩm quyền được xác thực qua máy chủ và lưu vào các bảng chuẩn của Core với kiểm tra phân quyền vai trò (`Role::PERMISSIONS_MAP`), khóa bi quan trên dòng dữ liệu (`SELECT ... FOR UPDATE`) đối với các chuyển trạng thái nhạy cảm, và lưu nhật ký kiểm toán (`audit_logs`).

**Ghi nhận hiện trạng xác minh & khắc phục P0 trong mã nguồn:**
Theo quy tắc bất biến nghiệp vụ (`INV-CORE-01` trong `AGENTS.md` và `core-business-invariants`), **Hồ sơ cá nhân (`src/student/profile.php`)** phải là hồ sơ người dùng tự quản lý (`SELF_DECLARED`: thông tin liên hệ, định hướng, kỹ năng tự khai báo) và tách biệt rạch ròi với **Hồ sơ Học thuật Điện tử (`src/student/e-profile.php`)** chỉ hiển thị các sự kiện đã chốt từ nhà trường. Sau đợt khắc phục P0 (kiểm chứng bởi `test_p0_p1_p2_remediation.php`, `test_ui01_student_profile.php` và `test_candidate_discovery_optin.php`), `src/student/profile.php` đã được tách hoàn toàn khỏi `ProfileBridge::getElectronicAcademicProfile()`, chỉ truy vấn bảng `users` / `system_settings`, hỗ trợ cập nhật thông tin cá nhân, kỹ năng tự khai báo `SELF_DECLARED`, đổi mật khẩu có kiểm tra `password_verify()` và bảo vệ `CsrfManager`; phần tồn đọng nhỏ chỉ còn thẻ xem trên `src/student/dashboard.php` hiển thị `users.skills` ở chế độ chỉ đọc. Ngoài ra, hàm `AuthorizeAction::hasRole()` vẫn gán quyền mặc định vượt qua kiểm tra vai trò cho cả `admin` và `it_admin`, đòi hỏi lưu ý khi tách quyền kỹ thuật khỏi quyết định học vụ thuần túy.

### 8.2. Academic Intelligence – AI_SUGGESTED (Non-Authoritative)

Phân hệ `Intelligence` và các bộ đề xuất của `Ddss` được thiết kế nghiêm ngặt theo nguyên tắc AI chỉ mang tính tham khảo (`AI_SUGGESTED`):
1. **Cô lập tuyệt đối quyền ghi:** Toàn bộ ca sử dụng như `RetrieveRelevantTopics`, `RecommendTopicsForStudent`, `AnalyzeProjectHealth`, `CouncilOptimizer`, `WhatIfSimulator` chỉ nhận dữ liệu qua các cổng đọc (`AuthorizedTopicCandidateSourceInterface`, `ProjectHealthSourceInterface`, `SnapshotRepository`) và tuyệt đối không sở hữu phương thức ghi ngược vào `registrations`, `grades`, `defense_schedules` hay `topics.status`. Kết quả xếp hạng luôn gắn nhãn `'Gợi ý tham khảo'`, `'Kỹ năng tự khai báo'` (`SELF_DECLARED`) và xuất đối tượng `RetrievalProvenance` nêu rõ thuật toán và mô hình thực thi.
2. **Bảo vệ dữ liệu ngoài trường:** Năng lực gửi ra API Gemini bị giới hạn trong danh sách trắng của `AiExternalProcessingPolicy` (chỉ mở `student_topic_query` và `topic_embedding`; từ chối `topic_analysis`, `outline_analysis`, `generative_chat`), văn bản được khử PII bởi `DataRedactionService` trước khi đóng gói và ép thời gian tối đa (`MAX_INFERENCE_TIME_MS = 5000.0` ms, tối đa 20 ứng viên).
3. **Điểm cần lưu ý trong mã nguồn:** Một số tệp dịch vụ legacy trước tái cấu trúc như `src/includes/AiService.php` vẫn còn chứa tham chiếu mô hình sinh văn bản `gemini-2.0-flash:generateContent`; cần ghi nhận rõ ràng phân hệ sản phẩm chuẩn chỉ đi qua `DefaultSemanticProvider` + `StudentTopicIntelligence` + `AiExternalProcessingPolicy`.

### 8.3. Trust & Blockchain – VERIFICATION_ONLY (Post-Fact Provenance)

Module `Trust` tuân thủ chặt chẽ tính chất **hậu kiểm (post-fact)** và **chỉ phục vụ xác minh (verification-only)**:
1. **Chỉ tiếp nhận sự kiện đã chốt:** Cổng `FinalizedAcademicFactReaderInterface` và ca sử dụng `IssueCredential` chỉ chấp nhận cấp chứng nhận khi sự kiện nguồn tại Core đạt trạng thái hợp lệ/đã hoàn tất (`NOT_ELIGIBLE_FOR_ISSUANCE` nếu chưa chốt).
2. **Không đưa PII lên chuỗi (Zero-PII On-Chain):** Hợp đồng `AcademicAnchor.sol` chỉ lưu khóa `bytes32 root`, `batchId`, `timestamp`, `recordCount` và `operator`. Mọi thông tin học vụ nằm ngoài chuỗi trong hệ thống Core hoặc gói di động `SmartThesis-Portable-Proof-V1` và đối chiếu khớp qua chuẩn hóa RFC 8785 + SHA-256 + Ed25519.
3. **Phân tách token xác minh QR:** `verify-letter.php` sử dụng token dẫn xuất SHA-256 phân tách miền trả về trạng thái phát hành thuần túy không PII và ghi chú rõ `Blockchain: NOT_APPLICABLE`, tách biệt với luồng `verify_qr.php` phục vụ quét tiếp nhận thực tập nội bộ doanh nghiệp.

### 8.4. Cơ chế xử lý lỗi độc lập (Failure Independence)

| Thành phần phụ thuộc ngoài | Tác động nếu gặp lỗi / mất kết nối | Cơ chế cô lập và phương án dự phòng thực tế trong mã nguồn | Mức độ ảnh hưởng tới Core |
|---|---|---|---|
| **Google Gemini API** (`models/gemini-embedding-2`) | Lỗi HTTP 429 (hết hạn mức), lỗi mạng hoặc hết ngân sách 5.000 ms | `RetrieveRelevantTopics` bắt ngoại lệ, hạ cấp `HYBRID_REAL` xuống `LEXICAL_BM25` (`degraded = true`, `fallback_reason`); riêng `SEMANTIC_REAL` báo `UNAVAILABLE` chứ không mạo danh AI; lưu cache `description_vector` được bọc try/catch riêng. | **Không ảnh hưởng** (nghiệp vụ đăng ký/quản lý đề tài hoạt động bình thường). |
| **Qdrant Vector DB** | Container Qdrant dừng, timeout HTTP | `QdrantVectorSearchAdapter` trả trạng thái không khả dụng; hệ thống không chặn giao dịch tạo/sửa đề tài trên MySQL. | **Không ảnh hưởng**. |
| **E5 Local Embedding Service** (`docker/embedding/app.py`) | Dịch vụ Python sập hoặc sai checksum mô hình | `LocalEmbeddingAdapter` kiểm tra manifest/weights SHA-256 và timeout HTTP, trả về `EmbeddingUnavailable` được bắt an toàn. | **Không ảnh hưởng**. |
| **RFC 3161 TSA** (`OpenSslRfc3161Provider`) | Máy chủ TSA ngoài quá tải hoặc thiếu chứng chỉ CA | Giao dịch cấp dấu thời gian trả về lỗi có kiểm soát hoặc giữ chứng nhận ở bước chữ ký Ed25519 cục bộ; giới hạn phản hồi 32 KiB tránh tràn bộ nhớ. | **Không ảnh hưởng**. |
| **Ethereum Sepolia RPC / NodeJS Client** | Node RPC mất kết nối hoặc ví hết SepoliaETH | `MerkleBatchService::buildFinalizedFacts()` vẫn lập cây và cấp chứng minh cục bộ (`LOCAL_MERKLE_ONLY`); `SepoliaBlockchainAdapter` tách biệt lỗi neo chuỗi khỏi trạng thái học vụ Core. | **Không ảnh hưởng**. |
| **SMTP Mail Server & ERP API** | Lỗi kết nối SMTP hoặc đồng bộ M2M | Email được đẩy vào bảng hàng đợi `mail_queue` do `cron/process_mail_queue.php` thử lại tối đa 3 lần (batch 50 thư); đồng bộ ERP là tác vụ kích hoạt độc lập ghi log riêng. | **Không ảnh hưởng giao dịch tức thời** (chậm gửi thông báo email nhưng không mất trạng thái). |
