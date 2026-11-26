# Phân Tích Chi Tiết Hệ Thống Smart-Thesis (Nội Dung Chuẩn Hóa Cho Báo Cáo Đồ Án Tốt Nghiệp)

> Tài liệu này được biên soạn theo văn phong khoa học – học thuật chuyên ngành Công nghệ Thông tin, sẵn sàng sử dụng trực tiếp cho phần Phân tích thiết kế hệ thống và Giải pháp kỹ thuật trong báo cáo đồ án tốt nghiệp. Toàn bộ nhật ký rà soát kỹ thuật, tên tệp mã nguồn chi tiết và bằng chứng đối chiếu dòng mã đã được tách biệt sang tài liệu đối chiếu độc lập nhằm bảo đảm tính cô đọng, khách quan và chuẩn mực học thuật.

---

## Chương 1. Tổng Quan Bài Toán Và Mô Hình Nghiệp Vụ Hệ Thống

### 1.1. Bối cảnh và bài toán thực tiễn
Trong đào tạo đại học khối ngành kỹ thuật và công nghệ thông tin, hai học phần tổng kết mang tính quyết định là Đồ án/Khóa luận tốt nghiệp (ĐATN/KLTN) và Thực tập tốt nghiệp (TTTN). Khác với các học phần lý thuyết đánh giá qua một kỳ thi tập trung, ĐATN/KLTN và TTTN diễn ra theo chu kỳ kéo dài (thường từ 10 đến 12 tuần thực hiện chính thức) với sự tham gia đồng thời của nhiều tác nhân: sinh viên, giảng viên hướng dẫn, hội đồng bảo vệ, ban chủ nhiệm khoa, cán bộ giáo vụ – thư ký khoa, doanh nghiệp tiếp nhận và các bên thứ ba cần xác minh tính xác thực của chứng nhận học thuật sau tốt nghiệp.

Khi vận hành bằng quy trình thủ công hoặc các công cụ rời rạc, hoạt động quản lý học vụ đối mặt với năm nhóm bài toán trọng tâm:

1. **Phân mảnh dữ liệu xuyên vòng đời học vụ:** Thông tin điều kiện học lực (điểm trung bình tích lũy GPA, tín chỉ), đăng ký đề tài, nhật ký tiến độ tuần, sản phẩm nộp cuối kỳ, lịch bảo vệ và đơn phúc khảo thường tách rời ở nhiều biểu mẫu khác nhau, gây khó khăn cho truy nguyên trạng thái đồng bộ và dễ phát sinh sai lệch khi tổng hợp kết quả.
2. **Xung đột trong phân bổ đề tài và lập lịch hội đồng:** Cơ chế đăng ký tự do theo thứ tự thời gian thiếu khả năng tối ưu nguyện vọng hai chiều và dễ mất cân bằng tải hướng dẫn của giảng viên; tương tự, lập lịch hội đồng bảo vệ thủ công dễ vi phạm ràng buộc tránh xung đột lợi ích hoặc trùng phòng, trùng khung giờ của giảng viên.
3. **Thiếu liên thông có kiểm soát với doanh nghiệp thực tập:** Đơn vị đối tác cần được thẩm định tư cách pháp nhân, đối chiếu giấy giới thiệu chính quy chống giả mạo, xác nhận tiếp nhận thực tế và gửi đánh giá thực tập mà vẫn giữ nghiêm ranh giới bảo vệ dữ liệu học lực nội bộ của sinh viên.
4. **Hạn chế về khám phá đề tài, cảnh báo sớm và hỗ trợ điều phối cấp khoa:** Người học khó khám phá đề tài liên ngành khi chỉ tìm kiếm từ khóa rời rạc; giảng viên khó theo dõi kịp thời nguy cơ đứt gãy tiến độ nhật ký; lãnh đạo khoa thiếu công cụ phân tích phễu tiến độ và mô phỏng tác động chính sách trước khi điều chỉnh định mức hay cơ cấu hội đồng.
5. **Nhu cầu bảo chứng toàn vẹn và kiểm chứng độc lập hậu kiểm:** Kết quả học thuật và chứng nhận hoàn thành nếu chỉ lưu thuần túy trong cơ sở dữ liệu nội bộ truyền thống sẽ buộc bên ngoài phụ thuộc hoàn toàn vào xác minh thủ công khi cần kiểm tra tính nguyên vẹn chống sửa đổi hồi tố.

### 1.2. Mục tiêu và phạm vi giải quyết của Smart-Thesis
Hệ thống Smart-Thesis được xây dựng nhằm số hóa khép kín quy trình quản lý ĐATN, KLTN và TTTN trên một nền tảng hợp nhất theo **kiến trúc mô-đun phân tầng**. Toàn hệ thống bao phủ **20 nhóm chức năng (`G01`–`G20`)**, phân rã thành **97 chức năng nghiệp vụ chính**, **259 chức năng con** và chuẩn hóa thành **85 Use Case** đặc thù kèm **288 quy tắc nghiệp vụ** trên cơ sở dữ liệu quan hệ thống nhất (**57 bảng** liên kết qua **100 ràng buộc khóa ngoại**, không tồn tại bảng cô lập).

Điểm khác biệt cốt lõi về mặt kiến trúc của Smart-Thesis là việc phân tách nghiêm ngặt thẩm quyền dữ liệu thành ba lớp bất biến:

- **Lớp Dữ liệu Học vụ Cốt lõi (`SCHOOL_AUTHORITATIVE`):** Toàn bộ các quyết định chính thức gồm xét điều kiện học lực, duyệt đề tài, ghi nhận phân bổ, phê duyệt lịch bảo vệ, chốt điểm, giải quyết phúc khảo và hoàn tất sau bảo vệ thuộc độc quyền của tác nhân nhà trường theo đúng phân cấp vai trò.
- **Lớp Trí tuệ Học thuật và Hỗ trợ Ra quyết định (`AI_SUGGESTED`):** Các thành phần tìm kiếm ngữ nghĩa, gợi ý đề tài, phân tích sức khỏe tiến độ, phân tích khoảng trống kỹ năng và mô phỏng kịch bản cấp khoa chỉ thực hiện tính toán tham khảo trên phạm vi dữ liệu được ủy quyền, tuyệt đối không tự động thay đổi trạng thái học vụ chính thức.
- **Lớp Xác thực Niềm tin và Chuỗi khối (`VERIFICATION_ONLY`):** Vận hành hoàn toàn ở pha **hậu kiểm** đối với các sự kiện học vụ đã chốt; sử dụng chuẩn hóa JSON chính tắc, chữ ký số, dấu thời gian tin cậy, cây băm Merkle và neo gốc bằng chứng lên mạng chuỗi khối thử nghiệm mà không lưu bất kỳ thông tin định danh cá nhân (PII) nào lên sổ cái công khai.

---

## Chương 2. Phân Tích Tác Nhân Và Kiến Trúc Phân Quyền

### 2.1. Hệ thống 9 tác nhân nghiệp vụ và kỹ thuật
Hệ thống phục vụ bảy vai trò có tài khoản xác thực nội bộ cùng hai nhóm tác nhân ngoài phạm vi phiên đăng nhập truyền thống:

1. **Sinh viên:** Chủ thể thực hiện đề tài đồ án hoặc chương trình thực tập; tham gia tra cứu và đăng ký đề tài, nộp đề cương, báo cáo tiến độ tuần, nộp sản phẩm cuối, xem lịch bảo vệ, tra cứu kết quả, gửi đơn phúc khảo, hoàn tất bản sửa sau bảo vệ và chia sẻ Hồ sơ học thuật điện tử kèm chứng nhận hoàn tất.
2. **Giảng viên:** Chủ thể hướng dẫn chuyên môn và tham gia chấm điểm hội đồng; đề xuất đề tài, xét duyệt sinh viên đăng ký, phản hồi đề cương và báo cáo tuần, giải trình ca hỗ trợ, nhập nháp/chấm điểm và đề nghị mở khóa bảng điểm khi có căn cứ điều chỉnh hợp lệ.
3. **Trưởng khoa:** Cấp thẩm quyền chuyên môn cao nhất trong đơn vị đào tạo; điều chỉnh định mức hướng dẫn giảng viên, xét duyệt ngoại lệ điều kiện học lực, thẩm định kho đề tài toàn khoa, điều chuyển người hướng dẫn, xác nhận thành phần hội đồng, ban hành mã phê duyệt lịch bảo vệ, điều phối ca hỗ trợ leo thang và sử dụng bảng điều hành DDSS cấp khoa.
4. **Quản trị viên đào tạo:** Điều phối nghiệp vụ toàn đợt học vụ; thiết lập đợt đăng ký, chuẩn hóa hồ sơ sinh viên/giảng viên, thẩm định pháp nhân doanh nghiệp, kích hoạt phân bổ tự động, cấp phát giấy giới thiệu, lập lịch bảo vệ dự thảo, xử lý yêu cầu hủy/nộp muộn và xuất báo cáo tổng hợp.
5. **Thư ký khoa:** Cán bộ hỗ trợ hành chính cấp khoa; theo dõi tiến độ nộp hồ sơ và xác nhận bản mềm trước bảo vệ, quản lý danh mục biên bản hội đồng, phát hành thông báo chung và xuất biểu mẫu thống kê lưu trữ.
6. **Quản trị viên kỹ thuật:** Chịu trách nhiệm cấu hình biến môi trường, tra cứu nhật ký kiểm toán/vận hành, kiểm tra sức khỏe dịch vụ, vận hành đồng bộ máy-với-máy, sao lưu/phục hồi cơ sở dữ liệu qua giao diện dòng lệnh (CLI) và triển khai hạ tầng ký số – neo chuỗi hậu kiểm.
7. **Doanh nghiệp đối tác:** Tác nhân B2B ngoài trường đã qua xác minh pháp nhân và gán đại diện 1–1; thực hiện đăng tin thực tập, xét chọn ứng viên, tiếp nhận sinh viên qua mã QR, phản hồi nhật ký thực tập tuần và chấm điểm phiếu đánh giá thực tập.
8. **Người dùng tra cứu công khai:** Nhà tuyển dụng, cơ sở giáo dục hoặc bên kiểm định thực hiện kiểm chứng trực tuyến tính hợp lệ của giấy giới thiệu, bằng chứng Hồ sơ học thuật điện tử hoặc gói chứng nhận hoàn tất bằng trình duyệt mà không cần đăng nhập.
9. **Hệ thống và Dịch vụ bên ngoài:** Bao gồm hệ thống quản lý đào tạo (ERP) đồng bộ qua API máy-với-máy, các tác vụ nền nội bộ và hạ tầng dịch vụ liên kết (dịch vụ nhúng văn bản, kho vector Qdrant, máy chủ dấu thời gian RFC 3161 TSA, mạng chuỗi khối thử nghiệm Ethereum Sepolia và máy chủ gửi thư SMTP).

### 2.2. Nguyên lý kiểm soát truy cập và ranh giới bảo mật
Cơ chế phân quyền của hệ thống được tổ chức theo mô hình kiểm soát đa lớp: xác thực phiên kèm tái kiểm tra trạng thái hiệu lực tài khoản định kỳ (ngưỡng làm mới tối đa 300 giây; riêng tài khoản doanh nghiệp kiểm tra ngữ cảnh đại diện trên từng lượt truy cập), đối chiếu ma trận quyền RBAC theo 7 vai trò, bảo vệ chống giả mạo yêu cầu liên trang (CSRF) tại các điểm ghi trọng yếu và kiểm tra quyền sở hữu tài nguyên cụ thể để phòng chống lỗi truy cập chéo đối tượng (IDOR). Đối với cổng tra cứu công khai giấy giới thiệu thực tập, hệ thống sử dụng hàm băm dẫn xuất phân tách miền một chiều, không hiển thị họ tên hay mã số sinh viên thô trên trang kiểm tra trạng thái.

---

## Chương 3. Cấu Trúc Phân Rã Chức Năng Và Quy Trình Nghiệp Vụ Xuyên Suốt

### 3.1. Phân rã 20 nhóm chức năng theo 4 trụ cột
Toàn bộ 97 chức năng của Smart-Thesis được tổ chức nhất quán theo bốn trụ cột nghiệp vụ và kỹ thuật:

- **Trụ cột Học vụ Cốt lõi (Nhóm 01–13):** Bao trùm xuyên suốt từ Xác thực và Tài khoản (`G01`), Quản lý học vụ và Đồng bộ đào tạo (`G02`), Quản lý đề tài (`G03`), Đăng ký và Phân bổ đề tài (`G04`), Quản lý thực tập doanh nghiệp B2B (`G05`), Quản lý đề cương (`G06`), Theo dõi tiến độ (`G07`), Báo cáo và sản phẩm (`G08`), Hỗ trợ hướng dẫn và ca leo thang (`G09`), Hội đồng và Lịch bảo vệ (`G10`), Đánh giá, khóa điểm và phúc khảo (`G11`), Hoàn tất sau bảo vệ (`G12`), đến tổng hợp Hồ sơ học thuật điện tử ở chế độ chỉ đọc (`G13`).
- **Trụ cột Trí tuệ nhân tạo & Hỗ trợ ra quyết định (Nhóm 14–15):** Triển khai tìm kiếm ngữ nghĩa lai có khóa phạm vi quyền và khử định danh PII trước xử lý (`G14`), cùng bộ công cụ hỗ trợ điều hành cấp khoa trên ảnh chụp dữ liệu tĩnh cô lập (`G15`).
- **Trụ cột Xác thực niềm tin và Blockchain (Nhóm 16):** Thực hiện chuẩn hóa dữ liệu, ký số bất đối xứng, đóng dấu thời gian tin cậy, gom lô cây Merkle và neo gốc bằng chứng không chứa PII lên hợp đồng thông minh, kết hợp sổ cái bản quyền phi DRM.
- **Trụ cột Vận hành và Bổ trợ (Nhóm 17–20):** Gồm trung tâm thông báo và hàng đợi gửi thư SMTP bất đồng bộ (`G17`), bảng điều khiển tổng quan theo vai trò và xuất biểu mẫu học vụ (`G18`), quản trị cấu hình, kiểm toán, kiểm tra sức khỏe và sao lưu/khôi phục (`G19`), cùng các chức năng mở rộng như thành tích nghiên cứu khoa học sinh viên, lưu trữ lý do rời đơn vị thực tập và tìm kiếm toàn cục (`G20`).

### 3.2. Tám quy trình nghiệp vụ xuyên suốt
Hoạt động thực tế của Smart-Thesis liên kết chặt chẽ qua tám chuỗi quy trình xuyên suốt có điều kiện chuyển pha tường minh:

1. **Quy trình Quản lý ĐATN/KLTN toàn trình:** Khởi nguồn từ thiết lập đợt đăng ký và điều kiện học lực → hình thành và duyệt đề tài → phân bổ người hướng dẫn → nộp đề cương và báo cáo tiến độ tuần (khung 15 tuần) → nộp sản phẩm khóa luận cuối → kiểm điều kiện, lập hội đồng và phê duyệt lịch bảo vệ → nhập đánh giá hội đồng, giải quyết phúc khảo và khóa bảng điểm → xác nhận hoàn tất chỉnh sửa sau bảo vệ và phản chiếu vào Hồ sơ học thuật điện tử.
2. **Quy trình Quản lý Thực tập Tốt nghiệp B2B:** Thẩm định pháp nhân doanh nghiệp và gán nhân sự đại diện 1–1 → đăng tin tuyển dụng thực tập → sinh viên ứng tuyển và doanh nghiệp xét duyệt → cấp phát giấy giới thiệu có mã QR ngoại tuyến → doanh nghiệp xác nhận tiếp nhận sinh viên → theo dõi nhật ký thực tập 12 tuần và chấm phiếu đánh giá kết quả thực tập → xử lý chuyển đơn vị hoặc khảo sát rời đơn vị nếu phát sinh.
3. **Quy trình Quản lý Vòng đời đề tài:** Khởi tạo đề xuất bởi giảng viên hoặc sinh viên → thẩm định chất lượng/trùng lặp → công bố vào danh mục mở → tiếp nhận yêu cầu chỉnh sửa nội dung (nhân nhánh đề tài) hoặc chuyển đổi hai pha giữa giảng viên cũ và mới.
4. **Quy trình Đăng ký và Phân bổ đề tài:** Kiểm tra điều kiện tiên quyết học vụ → ghi nhận đăng ký đề tài → giảng viên xét duyệt trực tiếp hoặc kích hoạt thuật toán Gale–Shapley nhiều-một cho tập hồ sơ chờ → phê duyệt chính thức và xử lý yêu cầu hủy hoặc điều chuyển.
5. **Quy trình Quản lý và Giám sát Tiến độ:** Nộp và thẩm định đề cương có biên nhận nguyên tử và xác nhận toàn vẹn → ghi nhận báo cáo tuần định kỳ → nhắc nhở qua CLI/tác vụ định kỳ và phân tích sức khỏe tiến độ tất định → nộp gói sản phẩm cuối kỳ (hoặc gia hạn ngoại lệ nộp muộn).
6. **Quy trình Tổ chức Hội đồng và Lập lịch Bảo vệ:** Hậu kiểm điều kiện hành chính trước bảo vệ → thành lập hội đồng loại trừ giảng viên hướng dẫn khỏi ghế phản biện → xếp ca bảo vệ theo phòng và khung giờ tránh trùng lặp → Trưởng khoa phê duyệt chính thức trước khi công bố và quản lý biên bản.
7. **Quy trình Đánh giá, Khóa điểm và Hoàn thành học vụ:** Lưu nháp đánh giá có kiểm soát phiên bản đồng thời → tổng hợp trọng số khi chính sách được xác lập (kiểm soát ngưỡng chênh lệch giữa thành viên hội đồng) → khóa điểm chính thức, quản lý yêu cầu mở khóa có giải trình, xử lý phúc khảo và xác nhận hoàn tất sau bảo vệ.
8. **Quy trình Cấp phát và Xác thực Chứng nhận Học thuật:** Chiếu đọc sự kiện học vụ đã chốt → chuẩn hóa JSON chính tắc và ký số Ed25519 → gắn dấu thời gian tin cậy RFC 3161 → gom lô 1–5 sự kiện thành cây Merkle → neo gốc bằng chứng lên mạng Ethereum Sepolia → xuất gói `Portable Proof V1` để bên thứ ba tự kiểm chứng độc lập trên trình duyệt.

---

## Chương 4. Các Giải Pháp Thuật Toán Và Kỹ Thuật Trọng Tâm

Hàm lượng kỹ thuật của hệ thống tập trung vào năm cụm giải pháp tích hợp trực tiếp vào từng bài toán nghiệp vụ:

1. **Thuật toán phân bổ và tối ưu tổ hợp:** Áp dụng biến thể **Gale–Shapley (Student-Proposing Deferred Acceptance nhiều-một)** ưu tiên theo GPA giảm dần rồi FIFO nhằm phân bổ sinh viên về giảng viên tôn trọng định mức hướng dẫn tối đa; đồng thời áp dụng xếp lịch bảo vệ tất định theo lô 45 phút tránh trùng phòng/trùng giờ/xung đột hướng dẫn, kết hợp tìm kiếm quay lui tối đa 10.000 bước và tối ưu cục bộ (giảm tổng bình phương lượt tham gia) khi đề xuất phân công hội đồng trong DDSS.
2. **Truy hồi thông tin lai và Trí tuệ nhân tạo có kiểm soát:** Thực thi nghiêm nguyên tắc **Ủy quyền trước – Truy hồi sau**, khóa tập ứng viên hợp lệ theo vai trò trước khi tính điểm xếp hạng bằng **Okapi BM25** (`k1 = 1,2`, `b = 0,75`, tăng trọng số tiêu đề và hỗ trợ song từ tiếng Việt), **TF-IDF**, hoặc truy hồi lai kết hợp vector **Google Gemini (`models/gemini-embedding-2`, 768 chiều)** và mô hình **E5 đa ngôn ngữ chạy cục bộ (`intfloat/multilingual-e5-small`, 384 chiều)** trên **Qdrant**. Cơ chế khử PII và danh sách kiểm soát chính sách ngăn dữ liệu nhạy cảm rò rỉ ra ngoài, đồng thời tự động hạ cấp minh bạch về BM25 khi gặp giới hạn hạn mức hoặc vượt ngân sách thời gian 5.000 ms.
3. **Hệ hỗ trợ ra quyết định cấp khoa DDSS dựa trên Snapshot:** Toàn bộ tính toán phễu tiến độ 6 cổng, phân tích tải hướng dẫn theo chính sách có phiên bản, phân tích khoảng trống kỹ năng (gắn cảnh báo trung thực `SELF_DECLARED_ONLY` / `PARTIAL`) và mô phỏng kịch bản *What-If* đều chạy trong giao dịch `REPEATABLE READ, READ ONLY` trên ảnh chụp dữ liệu bất biến có băm SHA-256, bảo đảm không làm thay đổi dữ liệu giao dịch chính.
4. **Chuỗi xác thực mật mã chuẩn mở:** Vận hành liên hoàn từ chuẩn hóa **RFC 8785 (JCS)** tạo biểu diễn JSON bất biến đa nền tảng, băm **SHA-256**, ký số **Ed25519** đóng an toàn (`fail-closed`), chứng thực thời gian **RFC 3161 (TSA)** qua OpenSSL không dùng shell, gom lô cây **Merkle Tree**, neo gốc bằng chứng lên hợp đồng **AcademicAnchor** trên mạng **Ethereum Sepolia** (địa chỉ hợp đồng tham chiếu `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`), cho đến xuất gói di động **Portable Proof V1** tự kiểm chứng bằng WebCrypto API ngay tại máy khách.
5. **Sinh mã QR ngoại tuyến nội bộ và phân tách token xác minh:** Toàn bộ mã QR trên giấy giới thiệu, nhật ký thực tập, bảng kết quả và chứng nhận hoàn tất được tạo trực tiếp bằng thư viện nội bộ trên máy chủ mà không gọi dịch vụ tạo QR bên ngoài, gắn chính sách chống rò rỉ tiêu đề `Referrer-Policy: no-referrer` trên cổng xác thực công khai.

---

## Chương 5. Đánh Giá Toàn Vẹn Nghiệp Vụ, Hạn Chế Hiện Tại Và Hướng Phát Triển

### 5.1. Đánh giá trung thực mức độ hoàn thiện qua phân tích tĩnh và thực chứng container
Kết quả khảo sát toàn diện trên **882 tệp PHP ứng dụng**, **57 bảng cơ sở dữ liệu**, **197 điểm cuối** và đối chiếu thực thi kiểm thử trong container chuẩn (**127 kịch bản kiểm thử**, gồm **55 kịch bản** trong bộ điều phối chính thức và **72 kịch bản** độc lập) phản ánh chính xác mức độ hoàn thiện của **97 chức năng** như sau:

- **10 chức năng (10,31%)** đã hoàn thiện đầy đủ và có bằng chứng kiểm thử thực thi đạt yêu cầu trên môi trường chuẩn (gồm duyệt đăng ký trực tiếp, lõi mô hình đọc E-Profile và xác thực công khai, truy hồi lai BM25–Semantic có hạ cấp minh bạch, phân tích phễu/hội đồng DDSS, chuỗi mật mã RFC 8785/Ed25519/Merkle/Sepolia/Portable Proof và bước hoàn tất cấp chứng nhận CTUT).
- **71 chức năng (73,20%)** đã triển khai và vận hành được luồng nghiệp vụ chính nhưng còn hạn chế cục bộ cần tiếp tục gia cố (bao gồm các chức năng đã được khắc phục ở đợt P0/P1/P2 như tách ranh giới hồ sơ cá nhân sinh viên, Trưởng khoa duyệt đơn ngoại lệ, xác nhận toàn vẹn đề cương thủ công không giả lập điểm đạo văn, xử lý nộp muộn, luồng giảng viên/trưởng khoa hỗ trợ hướng dẫn và hàng đợi email/nhắc tuần CLI; bên cạnh những chức năng còn thiếu đồng bộ CSRF ở nút phụ, thiếu khóa đồng thời cron hoặc hiển thị số liệu tĩnh ở một số giao diện phụ trợ).
- **15 chức năng (15,46%)** đang triển khai hoặc bị khóa một phần theo chủ đích chính sách an toàn (nổi bật là luồng chấm/chốt điểm và giải quyết phúc khảo hợp nhất chờ xác lập tham số quy chế chính thức `POLICY_PENDING`, tác vụ tự đăng ký B2B chưa hoàn chỉnh khởi tạo, tuyến quét AI đề cương/điểm danh di sản đang đóng chặn, hoặc lớp phân tích sức khỏe tiến độ chưa gắn giao diện web).
- **1 chức năng (1,03%)** thuộc nhóm công cụ mô phỏng, gieo dữ liệu tổng hợp (`SYN-%`) và đo hiệu năng phục vụ phát triển – kiểm thử nội bộ.

Về mặt thực chứng vận hành trong container chuẩn, bộ điều phối kiểm thử chính đạt **33/39** bài kiểm thử bắt buộc và **14/16** bài kiểm thử tùy chọn (**6** bài bắt buộc và **2** bài tùy chọn không đạt do điều kiện chính sách chờ duyệt, thiếu dịch vụ ngoài như Gemini/Qdrant cục bộ hoặc kiểm chứng môi trường); riêng toàn bộ **7 nhóm kiểm thử hồi quy trọng tâm sau đợt sửa P0/P1/P2** (gồm tách ranh giới hồ sơ sinh viên, chia sẻ Opt-in, hỗ trợ hướng dẫn, ma trận CSRF 36 điểm, thoát XSS 42 điểm, ranh giới dịch vụ và kiểm thử sửa lỗi tổng hợp 8/8 ca) đều đạt tỷ lệ qua **100%**. Các phần còn lại chưa có bộ kiểm thử tự động chuyên biệt được phân loại rõ ràng ở mức kiểm chứng tĩnh.

### 5.2. Hạn chế còn tồn tại và định hướng phát triển
Trên cơ sở bằng chứng thực tế sau các đợt khắc phục trọng điểm, bốn hướng hoàn thiện ưu tiên ở pha tiếp theo gồm:

1. **Chuẩn hóa cơ sở dữ liệu vận hành và hoàn thiện giao diện phụ trợ:** Đồng nhất sự sai khác cột dấu vết giữa cơ sở dữ liệu triển khai và lược đồ chuẩn V3 trên bảng thông báo/cấu hình, sửa các liên kết chết/lệch phương thức HTTP ở thông báo sinh viên – doanh nghiệp, bổ sung luồng duyệt cho thành tích NCKH (TP2) và minh chứng TP3, đồng thời nâng cấp trường kỹ năng tự khai báo từ chuỗi văn bản sang quan hệ bảng chuẩn hóa.
2. **Thống nhất chuẩn quy chế đầu vào và mở khóa phân hệ đánh giá hợp nhất:** Khi ban hành chính thức bộ quy chế được cấp thẩm quyền phê duyệt (thay thế bản dự thảo đang đối chiếu), thống nhất một bộ ngưỡng học lực và công thức tính điểm duy nhất xuyên suốt từ khâu nhập học vụ đến khâu chấm điểm, chốt sổ và giải quyết phúc khảo.
3. **Gia cố bảo mật báo cáo, lọc dữ liệu nhạy cảm và vận hành tác vụ nền:** Bổ sung kiểm tra `csrf_token` và phòng chống tiêm công thức cho toàn bộ điểm xuất báo cáo, lọc bỏ triệt để cột mật khẩu băm khỏi JSON API học vụ, gỡ bỏ giá trị tĩnh trên giao diện DDSS/Dashboard để tuân thủ tuyệt đối hiển thị trung thực, kích hoạt tiến trình Cron độc lập kèm khóa chống gửi trùng và tách tác vụ neo chuỗi khối ra khỏi tiến trình HTTP web.
4. **Hợp nhất bộ kiểm thử hồi quy tự động và cô lập môi trường kiểm chứng:** Tích hợp dần **72 bài kiểm thử** độc lập có giá trị kiểm chứng vào bộ điều phối hồi quy chính thức, cấu hình biến môi trường kiểm chứng tách biệt cho DDSS/AI và thay thế hoàn toàn các khóa mặc định dự phòng ở những dịch vụ ký số kế thừa.
