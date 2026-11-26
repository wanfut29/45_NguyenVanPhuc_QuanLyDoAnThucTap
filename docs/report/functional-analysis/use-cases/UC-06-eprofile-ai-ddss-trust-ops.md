# Đặc Tả Use Case Chuẩn Hóa — Cụm 06: E-Profile, AI, DDSS, Trust/Blockchain và Vận hành (D10–D14)

Tài liệu đặc tả chi tiết **25 Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).

| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |
|---:|---|---|---|---|---|---|
| 1 | `UC-EPR-01` | Xem và xuất bản in Hồ sơ học thuật điện tử (E-Profile) | Sinh viên, Giảng viên, Trưởng khoa, Giáo vụ khoa, Quản trị viên | Độc lập | `FN-G13-01`, `FN-G13-02` | Đã triển khai và có bằng chứng hoạt động; Đã triển khai nhưng còn hạn chế |
| 2 | `UC-EPR-02` | Xem chứng nhận hoàn tất và xác thực công khai E-Profile | Sinh viên, Người tra cứu công khai | Độc lập | `FN-G13-03` | Đã triển khai và có bằng chứng hoạt động |
| 3 | `UC-AI-01` | Tìm kiếm ngữ nghĩa và truy hồi lai đề tài (BM25–Semantic) | Sinh viên | `<<extend>>` `UC-TOP-01` (EP: Tìm kiếm ngữ nghĩa nâng cao) | `FN-G14-02` | Đã triển khai và có bằng chứng hoạt động |
| 4 | `UC-AI-02` | Gợi ý đề tài theo kỹ năng tự khai báo và đánh giá phản hồi AI | Sinh viên, Giảng viên | Độc lập | `FN-G14-03`, `FN-G14-05` | Đã triển khai nhưng còn hạn chế |
| 5 | `UC-AI-03` | Phân tích sức khỏe tiến độ và cảnh báo rủi ro học thuật | Giảng viên, Sinh viên | Độc lập | `FN-G14-04`, `FN-G07-04` | Đang triển khai hoặc chưa hoàn chỉnh |
| 6 | `UC-AI-04` | Khử PII, nhúng văn bản và đồng bộ chỉ mục vector Qdrant | Quản trị kỹ thuật, Quản trị viên | Độc lập | `FN-G14-01` | Đã triển khai nhưng còn hạn chế |
| 7 | `UC-DDS-01` | Khởi tạo ngữ cảnh DDSS và ảnh chụp dữ liệu nhất quán | Bao hàm bắt buộc | Độc lập | `FN-G15-01` | Đã triển khai nhưng còn hạn chế |
| 8 | `UC-DDS-02` | Phân tích phễu tiến độ và tải hướng dẫn theo chính sách | Trưởng khoa, Quản trị viên | `<<include>>` `UC-DDS-01` | `FN-G15-02`, `FN-G15-03` | Đã triển khai và có bằng chứng hoạt động; Đã triển khai nhưng còn hạn chế |
| 9 | `UC-DDS-03` | Gợi ý tối ưu hóa phân công hội đồng bảo vệ (DDSS) | Trưởng khoa | `<<include>>` `UC-DDS-01`; `<<extend>>` `UC-DEF-03` (EP: Gợi ý tối ưu hóa thành phần hội đồng) | `FN-G15-04` | Đã triển khai và có bằng chứng hoạt động |
| 10 | `UC-DDS-04` | Phân tích khoảng trống kỹ năng tự khai báo | Trưởng khoa, Quản trị viên | `<<include>>` `UC-DDS-01` | `FN-G15-05` | Đã triển khai nhưng còn hạn chế |
| 11 | `UC-DDS-05` | Mô phỏng kịch bản What-If và xuất báo cáo DDSS | Trưởng khoa | `<<include>>` `UC-DDS-01` | `FN-G15-06` | Đã triển khai nhưng còn hạn chế |
| 12 | `UC-TRU-01` | Chuẩn hóa JSON chính tắc RFC 8785 và ký số Ed25519 | Bao hàm bắt buộc | Độc lập | `FN-G16-01` | Đã triển khai và có bằng chứng hoạt động |
| 13 | `UC-TRU-02` | Phát hành và quản trị vòng đời chứng chỉ học thuật số | Quản trị viên, Trưởng khoa | `<<include>>` `UC-TRU-01`; `<<extend>>` `UC-EVA-09` (EP: Kích hoạt phát hành chứng chỉ hậu kiểm) | `FN-G16-03` | Đã triển khai nhưng còn hạn chế |
| 14 | `UC-TRU-03` | Gộp lô cây Merkle và neo gốc bằng chứng lên Blockchain EVM | Quản trị kỹ thuật | Độc lập | `FN-G16-04` | Đã triển khai và có bằng chứng hoạt động |
| 15 | `UC-TRU-04` | Cấp phát và xác minh dấu thời gian tin cậy RFC 3161 (TSA) | Quản trị kỹ thuật | `<<extend>>` `UC-TRU-02` (EP: Gắn dấu thời gian độc lập RFC 3161) | `FN-G16-02` | Đã triển khai nhưng còn hạn chế |
| 16 | `UC-TRU-05` | Xuất gói Portable Proof V1 và xác thực công khai độc lập | Sinh viên, Người tra cứu công khai | Độc lập | `FN-G16-05` | Đã triển khai và có bằng chứng hoạt động |
| 17 | `UC-TRU-06` | Ghi nhận dấu vân tay bản quyền và sổ cái SHTT phi DRM | Sinh viên, Giảng viên | `<<extend>>` `UC-SUB-05` (EP: Công chứng dấu vân tay SHTT) | `FN-G16-06` | Đã triển khai nhưng còn hạn chế |
| 18 | `UC-OPS-01` | Xem bảng điều khiển tổng quan theo vai trò | Người dùng đã xác thực | Độc lập | `FN-G18-01`, `FN-G18-02` | Đã triển khai nhưng còn hạn chế |
| 19 | `UC-OPS-02` | Xuất báo cáo tổng hợp, biểu mẫu BM22 và hồ sơ hàng loạt | Quản trị viên, Giáo vụ khoa, Trưởng khoa | Độc lập | `FN-G18-03`, `FN-G18-04` | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |
| 20 | `UC-OPS-03` | Xem và quản lý hộp thông báo cá nhân | Người dùng đã xác thực | Độc lập | `FN-G17-01` | Đã triển khai nhưng còn hạn chế |
| 21 | `UC-OPS-04` | Phát hành thông báo chung toàn khoa và theo đợt | Quản trị viên, Giáo vụ khoa, Trưởng khoa | Độc lập | `FN-G17-02` | Đã triển khai nhưng còn hạn chế |
| 22 | `UC-OPS-05` | Xử lý hàng đợi email và nhắc nhở hạn mốc định kỳ | Bộ lập lịch hệ thống (Cron) | Độc lập | `FN-G17-03`, `FN-G17-04`, `FN-G07-03` | Đã triển khai nhưng còn hạn chế |
| 23 | `UC-OPS-06` | Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn | Quản trị viên, Quản trị kỹ thuật | Độc lập | `FN-G19-01`, `FN-G19-02`, `FN-G19-03` | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |
| 24 | `UC-OPS-07` | Sao lưu và khôi phục cơ sở dữ liệu qua CLI | Quản trị kỹ thuật | Độc lập | `FN-G19-05` | Đã triển khai nhưng còn hạn chế |
| 25 | `UC-EXT-01` | Quản lý thành tích nghiên cứu khoa học sinh viên (TP2) | Sinh viên | Độc lập | `FN-G20-01` | Đã triển khai nhưng còn hạn chế |

### UC-EPR-01: Xem và xuất bản in Hồ sơ học thuật điện tử (E-Profile)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EPR-01` |
| Tên nghiệp vụ | Xem và xuất bản in Hồ sơ học thuật điện tử (E-Profile) |
| Mục tiêu | Thu thập dữ liệu học vụ gốc (đăng ký, thực tập, tiến độ, nộp bài, bảo vệ, điểm đã chốt) để dựng mô hình đọc chỉ đọc thống nhất (`E-Profile`), áp dụng kiểm soát phân quyền RBAC/chống IDOR trên 5 cổng vai trò, hỗ trợ chế độ bản in và xuất PDF nhật ký thực tập. |
| Tác nhân chính | Sinh viên, Giảng viên, Trưởng khoa, Giáo vụ khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Sinh viên, Giảng viên, Giáo vụ khoa, Trưởng khoa hoặc Quản trị viên mở trang xem/in Hồ sơ học thuật điện tử hoặc kích hoạt xuất PDF nhật ký thực tập. |
| Tiền điều kiện | - Người dùng đã đăng nhập với vai trò hợp lệ (`student`, `lecturer`, `secretary`, `dean`, `admin`; chặn `it_admin`, `enterprise`).<br>- Mã sinh viên mục tiêu nguyên dương và tồn tại chưa xóa mềm; xuất PDF thực tập yêu cầu sinh viên có bản ghi thực tập B2B. |
| Hậu điều kiện | - **Khi thành công**: Hiển thị hoặc in bản chiếu Hồ sơ học thuật điện tử chỉ đọc đúng thẩm quyền (che điểm khi chưa `finalized`, gắn trạng thái chứng chỉ ở cổng sinh viên) hoặc tải PDF nhật ký thực tập mà không đổi CSDL.<br>- **Khi thất bại**: Trả HTTP 400/403/404 gọn gàng, không rò rỉ dữ liệu người học khác. |
| Luồng chính | 1. [Người dùng có quyền] Truy cập cổng xem/in E-Profile (truyền mã sinh viên nếu là cán bộ) → Hệ thống: Xác thực vai trò, định dạng `student_id` và kiểm tra quyền truy cập đối với sinh viên mục tiêu.<br>2. [Hệ thống phân quyền] Xác định phạm vi bản ghi được phép (toàn bộ với sinh viên/quản lý; bản ghi phân công và ẩn GPA/tín chỉ với giảng viên) → Hệ thống: Khóa phạm vi truy vấn CSDL.<br>3. [Hệ thống tổng hợp] Truy xuất thông tin người học, đăng ký đề tài, thực tập, tiến độ, nộp bài, bảo vệ và bảng điểm → Hệ thống: Hợp nhất dòng thời gian học vụ.<br>4. [Hệ thống chính sách] Kiểm tra cờ `finalized` để công bố hoặc che điểm cuối cùng và xác định lộ trình tốt nghiệp → Hệ thống: Gắn nhãn nguồn gốc `SCHOOL_AUTHORITATIVE`.<br>5. [Hệ thống chứng chỉ (cổng sinh viên)] Đọc danh sách chứng chỉ số và đối soát trạng thái neo chuỗi khối → Hệ thống: Gắn thông tin vòng đời chứng chỉ vào mô hình đọc.<br>6. [Bộ kết xuất giao diện] Thoát ký tự HTML toàn bộ trường dữ liệu và dựng trang xem/in → Hệ thống: Trả giao diện HTML E-Profile hoàn chỉnh.<br>7. [Cán bộ quản lý (tùy chọn)] Chọn xuất PDF nhật ký thực tập doanh nghiệp của sinh viên → Hệ thống: Kết xuất tệp PDF nhật ký tuần và phát về trình duyệt. |
| Luồng thay thế | A1. **Truy cập từ giảng viên hướng dẫn**: Chỉ lấy các bản ghi thuộc phạm vi hướng dẫn của giảng viên và ẩn GPA, tổng tín chỉ khỏi mô hình đọc.<br>A2. **Sinh viên theo lộ trình thực tập B2B**: Chuyển nhánh trọng tâm sang hồ sơ thực tập doanh nghiệp và chỉ công bố điểm đánh giá sau khi chốt.<br>A3. **Chế độ quản lý học vụ và bản in**: Giáo vụ khoa/Trưởng khoa/Quản trị viên xem phạm vi toàn phần (quản trị viên có thêm khối chẩn đoán); sinh viên mở cổng in với bố cục tinh gọn đồng nhất dữ liệu. |
| Luồng ngoại lệ | E1. **Từ chối vai trò ngoài phạm vi hoặc truy cập chéo IDOR** *(bằng chứng mã nguồn)*: `it_admin`, `enterprise`, sinh viên xem hồ sơ người khác hoặc giảng viên không hướng dẫn bị từ chối ở HTTP 403.<br>E2. **Không tìm thấy sinh viên hoặc lỗi định dạng tham số** *(bằng chứng mã nguồn)*: Trả HTTP 400 nếu `student_id <= 0` hoặc HTTP 404 nếu tài khoản không tồn tại/đã xóa mềm.<br>E3. **Xung đột song song lộ trình Khóa luận và Thực tập** *(bằng chứng mã nguồn)*: Nếu dữ liệu tồn tại đồng thời hai lộ trình mâu thuẫn, bộ tổng hợp gắn cờ xung đột và trạng thái lộ trình chưa xác định thay vì tự suy diễn. |
| Quy tắc nghiệp vụ | `BR-G13-01`, `BR-G13-02`, `BR-G13-03`, `BR-G13-04`, `BR-G13-05`, `BR-G13-06` |
| Chức năng liên quan | `FN-G13-01`, `FN-G13-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/e-profile.php, src/admin/export_student_profile.php, src/dean/e-profile.php, src/lecturer/e-profile.php, src/modules/Profile/Application/GetElectronicAcademicProfile.php (+5); Bảng CSDL: academic_assessment_records, academic_credentials, audit_logs, defenses; Kiểm thử: src/tests/test_ep02_profile_read_model.php, src/tests/test_eprofile_ui_matrix.php, src/tests/test_p01_sql_profile_scope.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động; Đã triển khai nhưng còn hạn chế |

### UC-EPR-02: Xem chứng nhận hoàn tất và xác thực công khai E-Profile

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EPR-02` |
| Tên nghiệp vụ | Xem chứng nhận hoàn tất và xác thực công khai E-Profile |
| Mục tiêu | Gồm hai cổng gắn kết: (1) cổng chứng nhận cá nhân của sinh viên hiển thị vòng đời cấp phát chứng nhận hoàn tất (chữ ký số, TSA, bằng chứng chuỗi khối) và (2) cổng công khai không cần đăng nhập cho phép bên thứ ba dán JSON `MerkleProof` (`<= 12.000` byte) để kiểm chứng toán học và neo chuỗi khối . |
| Tác nhân chính | Sinh viên, Người tra cứu công khai |
| Tác nhân phụ | Mạng Blockchain (EVM) |
| Sự kiện kích hoạt | Sinh viên mở trang Chứng nhận hoàn tất học thuật trên cổng cá nhân, hoặc Người kiểm định bên ngoài mở cổng xác thực E-Profile công khai và gửi chuỗi JSON `MerkleProof`. |
| Tiền điều kiện | - Với cổng sinh viên: đã đăng nhập `student`, áp dụng tiêu đề HTTP `no-store`.<br>- Với cổng công khai: không cần đăng nhập; chuỗi JSON `MerkleProof` có dung lượng `<= 12.000` byte và đủ trường cấu trúc bắt buộc. |
| Hậu điều kiện | - **Khi thành công**: Hiển thị trung thực trạng thái điều kiện chứng nhận hoặc kết quả kiểm chứng toán học Merkle và tình trạng neo chuỗi khối; không thay đổi CSDL.<br>- **Khi thất bại**: Từ chối bằng chứng sai định dạng/quá cỡ và không làm lộ thông tin sinh viên. |
| Luồng chính | 1. [Sinh viên] Mở trang Chứng nhận hoàn tất học thuật → Hệ thống: Truy xuất danh sách đăng ký của sinh viên kèm header cấm lưu đệm `no-store`.<br>2. [Hệ thống chứng nhận] Đánh giá điều kiện đủ tốt nghiệp và đọc trạng thái trong 5 nấc vòng đời → Hệ thống: Chỉ rõ hạng mục còn thiếu (nếu chưa đủ điều kiện) hoặc trạng thái chứng chỉ.<br>3. [Hệ thống xác thực] Đối chiếu chữ ký số, dấu thời gian TSA và giao dịch EVM → Hệ thống: Hiển thị bằng chứng và liên kết mở gói `Portable Proof V1` (`include UC-TRU-04`).<br>4. [Bên kiểm định công khai] Mở cổng xác thực E-Profile công khai và dán chuỗi JSON `MerkleProof` → Hệ thống: Kiểm tra giới hạn 12.000 byte và phân tích JSON.<br>5. [Bộ kiểm chứng Merkle] Tái tính giá trị gốc Merkle từ nút lá và đường dẫn chứng minh → Hệ thống: Khẳng định hợp lệ toán học cục bộ hoặc báo sai lệch.<br>6. [Bộ đối soát chuỗi khối] Tra cứu biên nhận neo gốc Merkle trong kho bằng chứng tin cậy → Hệ thống: Trả kết luận trạng thái neo thực tế. |
| Luồng thay thế | A1. **Chứng nhận chưa đủ điều kiện (`NOT_ELIGIBLE`)**: Nếu chưa chốt điểm, điểm `< 5,0`, còn phúc khảo chờ hoặc chưa hoàn tất hậu bảo vệ, hệ thống liệt kê cụ thể lý do chặn và ẩn nút tải bằng chứng.<br>A2. **Chứng nhận đã kích hoạt công khai**: Sinh viên mở trang xác thực công khai của chứng chỉ hoặc tải tệp `Portable Proof V1` để gửi bên thứ ba tự kiểm tra ngoại tuyến. |
| Luồng ngoại lệ | E1. **Payload vượt 12.000 byte, lỗi JSON hoặc thiếu trường `MerkleProof`** *(bằng chứng mã nguồn)*: Cổng công khai từ chối và trả mã `INVALID_PROOF` hoặc `FACT_HASH_MISMATCH`.<br>E2. **Bằng chứng hợp lệ toán học nhưng gốc chưa neo lên chuỗi khối** *(bằng chứng mã nguồn)*: Hệ thống cảnh báo trung thực `LOCALLY_VALID_PROOF_UNTRUSTED_ROOT` kết hợp `NOT_ANCHORED` hoặc `CHAIN_UNAVAILABLE`.<br>E3. **Chưa có chỉ dẫn chuyển tiếp theo mã token 64 hex** *(đề xuất cải tiến)*: Bổ sung hướng dẫn chuyển từ cổng E-Profile công khai sang cổng xác thực chứng chỉ khi người dùng nhập mã 64 ký tự hex thay vì JSON. |
| Quy tắc nghiệp vụ | `BR-G13-07`, `BR-G13-08`, `BR-G13-09` |
| Chức năng liên quan | `FN-G13-03` |
| Bằng chứng triển khai | Mã nguồn: src/student/academic-credential.php, src/verify-e-profile.php; Bảng CSDL: academic_credentials, audit_logs, enterprise_internships, grade_appeals; Kiểm thử: src/tests/test_onchain_anchoring_flow.php, src/tests/test_tr01_credential_foundation.php, src/tests/test_tr04_anchor_flow.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-AI-01: Tìm kiếm ngữ nghĩa và truy hồi lai đề tài (BM25–Semantic)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-AI-01` |
| Tên nghiệp vụ | Tìm kiếm ngữ nghĩa và truy hồi lai đề tài (BM25–Semantic) |
| Mục tiêu | Tìm kiếm và xếp hạng đề tài theo phương pháp lai (`50%` từ vựng BM25/TF-IDF + `50%` ngữ nghĩa embedding qua chỉ mục vector Qdrant) sau khi khóa cứng tập ứng viên theo thẩm quyền vai trò, công bố minh bạch phương thức xếp hạng thực tế và ngân sách thời gian 5.000 ms. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Dịch vụ AI & Vector |
| Sự kiện kích hoạt | Sinh viên hoặc cán bộ hợp lệ nhập từ khóa trên mục tìm kiếm ngữ nghĩa/truy hồi lai đề tài, hoặc bộ gợi ý `UC-AI-03` gọi truy hồi ứng viên. |
| Tiền điều kiện | - Người yêu cầu có vai trò và mã định danh hợp lệ (`it_admin`, `enterprise` nhận tập rỗng theo nguyên tắc đóng mặc định).<br>- Chuỗi truy vấn hợp lệ không vượt giới hạn xử lý. |
| Hậu điều kiện | - **Khi thành công**: Trả về danh sách đề tài nằm hoàn toàn trong phạm vi được phép xem, kèm giải thích phương thức xếp hạng thực tế.<br>- **Khi thất bại**: Trả danh sách rỗng cho vai trò bị chặn hoặc trạng thái không khả dụng rõ ràng nếu dịch vụ ngữ nghĩa bắt buộc gặp lỗi. |
| Luồng chính | 1. [Sinh viên / Mô-đun gọi] Gửi truy vấn tìm kiếm kèm ngữ cảnh vai trò → Hệ thống: Khởi tạo khóa phạm vi ứng viên theo chính sách phân quyền.<br>2. [Nguồn ứng viên SQL] Truy xuất tập đề tài hợp lệ theo vai trò (hoặc tập rỗng với vai trò bị cấm) → Hệ thống: Sinh mã băm kiểm chứng phạm vi.<br>3. [Chỉ mục BM25] Tách từ tiếng Việt có dấu/không dấu và bigram trên tập ứng viên → Hệ thống: Tính điểm xếp hạng từ vựng BM25.<br>4. [Bộ kiểm soát ngân sách] Kiểm tra chế độ truy hồi, giới hạn 20 lượt gọi và ngưỡng 5.000 ms → Hệ thống: Gọi đối chiếu vector ngữ nghĩa (`include UC-AI-01`) hoặc hạ cấp về từ vựng.<br>5. [Bộ tổng hợp xếp hạng] Trộn điểm từ vựng và ngữ nghĩa (50/50) rồi sắp xếp giảm dần → Hệ thống: Gắn nhãn phương thức xếp hạng thực tế.<br>6. [Hệ thống phản hồi] Đóng gói danh sách đề tài kèm bằng chứng nguồn gốc và phạm vi quyền → Hệ thống: Trả kết quả về giao diện/lớp gọi. |
| Luồng thay thế | A1. **Hạ cấp minh bạch sang BM25 khi quá tải**: Nếu Gemini API trả lỗi hoặc vượt ngân sách 5.000 ms trong chế độ lai, hệ thống giữ nguyên kết quả BM25 và cập nhật nhãn phương thức thành chỉ dùng từ vựng.<br>A2. **Chỉ mục thay thế TF-IDF**: Khi cấu hình so sánh bật TF-IDF, hệ thống tính vector trọng số TF-IDF và tương đồng Cosine trên đúng tập ứng viên được ủy quyền. |
| Luồng ngoại lệ | E1. **Từ chối mặc định vai trò ngoài phạm vi (`fail-closed`)** *(bằng chứng mã nguồn)*: `it_admin` và `enterprise` nhận danh sách rỗng ngay tại nguồn truy vấn.<br>E2. **Dịch vụ ngữ nghĩa lỗi hoặc bị chính sách AI chặn** *(bằng chứng mã nguồn)*: Nếu chạy chế độ ngữ nghĩa bắt buộc hoặc sàng lọc tương đồng AI, hệ thống trả trạng thái `PROCESSING_POLICY_PENDING` / không khả dụng mà không tự bịa điểm.<br>E3. **Truy vấn chỉ gồm từ dừng tiếng Việt** *(đề xuất cải tiến)*: Bổ sung cảnh báo rõ trên giao diện khi điểm BM25 bằng 0 cho toàn bộ từ khóa dừng. |
| Quy tắc nghiệp vụ | `BR-G14-04`, `BR-G14-05`, `BR-G14-06` |
| Chức năng liên quan | `FN-G14-02` |
| Bằng chứng triển khai | Mã nguồn: src/services/AiProductDisclosureScope.php; Bảng CSDL: registrations; Kiểm thử: src/tests/test_ai02_authorized_retrieval.php, src/tests/test_ai_up_sec01.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-AI-02: Gợi ý đề tài theo kỹ năng tự khai báo và đánh giá phản hồi AI

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-AI-02` |
| Tên nghiệp vụ | Gợi ý đề tài theo kỹ năng tự khai báo và đánh giá phản hồi AI |
| Mục tiêu | Cung cấp gợi ý tư vấn tham khảo (`AI_SUGGESTED`, không thay thế xét duyệt học vụ): gợi ý đề tài cho sinh viên lọc qua ràng buộc học vụ cứng (`ACTIONABLE`, `SLOTS_FULL`, `INELIGIBLE`, `ALREADY_REGISTERED`), gợi ý ứng viên Opt-in cho giảng viên, thu thập phản hồi nhị phân của sinh viên và ghi log telemetry chi phí/độ trễ. |
| Tác nhân chính | Sinh viên, Giảng viên |
| Tác nhân phụ | Dịch vụ AI & Vector |
| Sự kiện kích hoạt | Sinh viên yêu cầu gợi ý đề tài và bấm đánh giá phù hợp/không phù hợp, hoặc Giảng viên mở trang gợi ý ứng viên cùng khoa để mời sinh viên Opt-in. |
| Tiền điều kiện | - Sinh viên gọi gợi ý: đăng nhập `student`, `<= 10` lượt/60 giây, kèm CSRF (trên POST); gửi phản hồi cần mã đề tài công bố hợp lệ và chuỗi truy vấn không rỗng.<br>- Giảng viên tìm ứng viên: đăng nhập `lecturer`, chỉ hiển thị sinh viên cùng khoa đủ điều kiện và đã bật Opt-in. |
| Hậu điều kiện | - **Khi thành công**: Hiển thị thẻ gợi ý kèm phân tách 3 điểm thành phần và nhãn khả dụng; ghi nhận phản hồi vào `ai_feedbacks` và log telemetry vào `ai_telemetry_logs`/nhật ký; lời mời giảng viên tạo thông báo.<br>- **Khi thất bại**: Trả HTTP 403 (`SUPERVISOR_RECOMMENDATION_NOT_ENABLED` hoặc sai CSRF), 429 (vượt tốc độ) hoặc 400/405. |
| Luồng chính | 1. [Sinh viên] Nhập định hướng quan tâm trên trang gợi ý và gửi yêu cầu → Hệ thống: Kiểm tra phiên, CSRF và giới hạn 10 lượt/60 giây.<br>2. [Hệ thống] Nạp điều kiện khóa luận, kỹ năng tự khai báo và trạng thái đăng ký hiện tại của sinh viên → Hệ thống: Xác lập các ràng buộc cứng.<br>3. [Hệ thống truy hồi] Gọi `UC-AI-02` và tính điểm tổ hợp (`0.50*Truy hồi + 0.35*Kỹ năng + 0.15*Chuyên môn`) → Hệ thống: Xếp hạng đề tài và gắn nhãn khả dụng (`ACTIONABLE`, `SLOTS_FULL`, `INELIGIBLE`, `ALREADY_REGISTERED`).<br>4. [Giao diện sinh viên] Hiển thị thẻ đề tài kèm lý do tham khảo và thông báo cảnh báo tư vấn → Hệ thống: Mở nút đăng ký chỉ với đề tài khả dụng.<br>5. [Giảng viên (luồng song song)] Mở trang gợi ý ứng viên và chọn mời sinh viên Opt-in cùng khoa → Hệ thống: Tính điểm tương đồng và gửi thông báo mời hướng dẫn khi POST.<br>6. [Sinh viên] Bấm phản hồi phù hợp/không phù hợp tại một đề tài gợi ý → Hệ thống: Kiểm tra POST, vai trò `student`, CSRF, đề tài hợp lệ và lưu vào `ai_feedbacks`.<br>7. [Bộ điều hợp telemetry] Thu thập thông số mô hình (nhà cung cấp, số chiều, token, độ trễ, chi phí) → Hệ thống: Ghi vào bảng telemetry hoặc xuất JSON ra nhật ký hệ thống. |
| Luồng thay thế | A1. **Hỗ trợ cả giao diện GET đồng bộ và API AJAX JSON**: Cổng sinh viên cho phép tải trang gợi ý trực tiếp hoặc truy vấn bất đồng bộ qua API.<br>A2. **Dự phòng điểm GPA ở trang giảng viên và ghi log dự phòng**: Khi thiếu vector kỹ năng/chuyên môn, trang giảng viên tính điểm tham khảo từ GPA; khi thiếu bảng DB telemetry, bộ ghi tự chuyển sang PHP error log chuẩn. |
| Luồng ngoại lệ | E1. **Vô hiệu hóa gợi ý giảng viên cho sinh viên và chặn tần suất HTTP 429** *(bằng chứng mã nguồn)*: Chọn loại gợi ý giảng viên trả HTTP 403 (`SUPERVISOR_RECOMMENDATION_NOT_ENABLED`); vượt 10 lượt/60 giây bị chặn.<br>E2. **Lỗi truy vấn cột trên trang giảng viên và kho khuyến nghị cũ** *(bằng chứng mã nguồn)*: Trang giảng viên chọn nhầm cột `expertise` thay cho `skills`, thiếu lọc xóa mềm và có thể ném ngoại lệ khi thiếu khóa AI; kho khuyến nghị cũ chưa dùng tới còn tham chiếu cột ngoài lược đồ chuẩn. |
| Quy tắc nghiệp vụ | `BR-G14-07`, `BR-G14-08`, `BR-G14-09`, `BR-G14-12`, `BR-G14-13` |
| Chức năng liên quan | `FN-G14-03`, `FN-G14-05` |
| Bằng chứng triển khai | Mã nguồn: src/ajax/get_ai_suggestions.php, src/api/ai_suggest.php, src/api/ai_suggest_bench.php, src/api/bench_endpoint.php, src/api/submit_ai_feedback.php (+3); Bảng CSDL: ai_feedbacks, ai_suggestions; Kiểm thử: src/tests/test_ai03_recommendation_constraints.php, src/tests/test_ai_code_flow01.php, src/tests/test_ai_code_flow01_e2e.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-AI-03: Phân tích sức khỏe tiến độ và cảnh báo rủi ro học thuật

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-AI-03` |
| Tên nghiệp vụ | Phân tích sức khỏe tiến độ và cảnh báo rủi ro học thuật |
| Mục tiêu | Tổng hợp khách quan các tín hiệu tiến độ thực tế (tần suất báo cáo tuần, trễ hạn, phản hồi CBHD, cột mốc, nộp bài) thành cảnh báo rủi ro tham khảo chỉ đọc (`AI_SUGGESTED`), với rào lọc kỹ thuật chặn tuyệt đối mọi chẩn đoán tâm lý hay kết luận nhân cách sinh viên. |
| Tác nhân chính | Giảng viên, Sinh viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Mô-đun gọi nội bộ hoặc kịch bản kiểm thử kích hoạt ca sử dụng/cầu nối phân tích sức khỏe tiến độ cho một hồ sơ đăng ký hoặc thực tập (chưa nối vào trang web chính thức). |
| Tiền điều kiện | - Tác nhân gọi có danh tính và phạm vi hợp lệ (sinh viên xem hồ sơ mình, giảng viên xem sinh viên hướng dẫn, doanh nghiệp xem thực tập sinh liên kết).<br>- Có dữ liệu đăng ký và mốc thời gian tối thiểu; thiếu dữ liệu phải trả trạng thái chưa đủ dữ liệu thay vì suy đoán. |
| Hậu điều kiện | - **Khi thành công**: Trả về đối tượng phân tích sức khỏe tiến độ chỉ đọc kèm bằng chứng định lượng và khuyến nghị tham khảo.<br>- **Khi thất bại**: Từ chối quyền (hoặc ném `MANAGEMENT_SCOPE_NOT_IMPLEMENTED` cho vai trò khoa/quản trị), chặn vi phạm bộ lọc ngôn từ chẩn đoán tâm lý. |
| Luồng chính | 1. [Lớp ứng dụng / Bộ gọi nội bộ] Gửi yêu cầu phân tích sức khỏe tiến độ kèm ngữ cảnh người dùng và mã hồ sơ → Hệ thống: Xác thực vai trò, phạm vi sở hữu và tuyến (khóa luận/thực tập).<br>2. [Nguồn dữ liệu SQL] Truy xuất nhật ký tuần, cột mốc, hạn nộp, phản hồi CBHD và bài nộp → Hệ thống: Trả về tập sự kiện tiến độ và cờ thiếu dữ liệu.<br>3. [Bộ phân tích tín hiệu] Đánh giá 6 nhóm chỉ báo tiến độ định lượng → Hệ thống: Sinh danh sách tín hiệu kèm bằng chứng số liệu cụ thể.<br>4. [Bộ đánh giá tất định] Phân loại mức sức khỏe tiến độ và xu hướng → Hệ thống: Soạn khuyến nghị hỗ trợ học vụ tham khảo.<br>5. [Bộ lọc đạo đức ngôn từ] Quét văn bản đầu ra đối chiếu 14 cụm từ chẩn đoán tâm lý bị cấm → Hệ thống: Chặn và ném ngoại lệ nếu phát hiện vi phạm.<br>6. [Cầu nối trình bày] Đóng gói kết quả kèm nhãn `AI_SUGGESTED` và ranh giới phi thẩm quyền → Hệ thống: Trả dữ liệu cho lớp gọi (hiện mới kiểm chứng qua kiểm thử, chưa gắn giao diện web). |
| Luồng thay thế | A1. **Phân tích trên tuyến thực tập doanh nghiệp hoặc hồ sơ mới khởi tạo**: Khi thiếu mốc ngày bắt đầu, chưa nộp đề cương hoặc thiếu tín hiệu thực tập thống nhất, bộ phân tích trả trạng thái `INSUFFICIENT_DATA` thay vì suy đoán. |
| Luồng ngoại lệ | E1. **Chưa hỗ trợ phạm vi quản lý Khoa và từ chối `it_admin`** *(bằng chứng mã nguồn)*: Yêu cầu từ Trưởng khoa/Giáo vụ khoa/Quản trị viên trả `MANAGEMENT_SCOPE_NOT_IMPLEMENTED`; quản trị kỹ thuật bị từ chối quyền.<br>E2. **Vi phạm rào chặn ngôn từ chẩn đoán tâm lý** *(bằng chứng mã nguồn)*: Bộ kiểm tra nội bộ ném ngoại lệ ngay nếu đầu ra chứa thuật ngữ chẩn đoán tâm lý.<br>E3. **Lệch mô hình định danh doanh nghiệp và chưa nối UI web** *(bằng chứng mã nguồn)*: Truy vấn quyền doanh nghiệp đối chiếu trùng email/mã trực tiếp thay vì qua `enterprise_memberships`; chưa có đường dẫn giao diện web hoặc API công khai nối vào cầu nối này. |
| Quy tắc nghiệp vụ | `BR-G07-10`, `BR-G07-11`, `BR-G07-12`, `BR-G14-10`, `BR-G14-11` |
| Chức năng liên quan | `FN-G14-04`, `FN-G07-04` |
| Bằng chứng triển khai | Mã nguồn: src/cron/weekly_logbook_reminder.php, src/modules/Intelligence/Application/AnalyzeProjectHealth.php, src/modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php, src/modules/Intelligence/Presentation/ProjectHealthBridge.php, src/student/logbook.php; Bảng CSDL: enterprise_internships, enterprise_memberships, enterprise_weekly_reports, enterprises, registrations; Kiểm thử: src/tests/test_ai04_project_health.php |
| Trạng thái hiện thực | Đang triển khai hoặc chưa hoàn chỉnh |

### UC-AI-04: Khử PII, nhúng văn bản và đồng bộ chỉ mục vector Qdrant

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-AI-04` |
| Tên nghiệp vụ | Khử PII, nhúng văn bản và đồng bộ chỉ mục vector Qdrant |
| Mục tiêu | Chuyển hóa truy vấn và mô tả đề tài thành vector ngữ nghĩa (768 chiều với Gemini hoặc 384 chiều với mô hình E5 cục bộ) sau khi kiểm tra chính sách AI và khử thông tin định danh cá nhân (PII), đồng bộ lập chỉ mục Qdrant đúng không gian chiều mà không giả lập vector khi dịch vụ lỗi. |
| Tác nhân chính | Quản trị kỹ thuật, Quản trị viên |
| Tác nhân phụ | Dịch vụ AI & Vector |
| Sự kiện kích hoạt | Quản trị viên kích hoạt tái lập chỉ mục trên trang quản trị, mô-đun Đề tài sinh vector cho đề tài mới hoặc bộ tìm kiếm ngữ nghĩa yêu cầu mã hóa câu truy vấn. |
| Tiền điều kiện | - Tác vụ tái lập chỉ mục thủ công yêu cầu vai trò quản trị; tác vụ gọi AI ngoài phải được `AiExternalProcessingPolicy` cho phép.<br>- Kết nối Qdrant hoặc bộ đệm vector trong CSDL quan hệ phải sẵn sàng. |
| Hậu điều kiện | - **Khi thành công**: Vector biểu diễn và siêu dữ liệu nguồn gốc mô hình được lưu đệm hoặc ghi vào Qdrant đúng số chiều mà không lộ PII.<br>- **Khi thất bại**: Báo rõ nguyên nhân (`PROCESSING_POLICY_PENDING`, HTTP 429, lệch số chiều, Qdrant lỗi) mà không sinh vector ngẫu nhiên giả lập. |
| Luồng chính | 1. [Tác nhân / Mô-đun gọi AI] Gửi yêu cầu nhúng văn bản kèm tên tác vụ → Hệ thống: Kiểm tra tính hợp lệ của tác vụ trong bảng chính sách xử lý AI (`AiExternalProcessingPolicy`).<br>2. [Bộ lọc PII] Tiếp nhận văn bản thô → Hệ thống: Khử PII qua `DataRedactionService` và chuẩn hóa văn bản chiếu dữ liệu.<br>3. [Bộ quản lý đệm] Kiểm tra mã băm nội dung đề tài → Hệ thống: Trả vector lưu sẵn nếu không đổi, hoặc xác định mô hình (Gemini 768 chiều / E5 cục bộ 384 chiều).<br>4. [Dịch vụ Embedding] Gọi API Gemini hoặc dịch vụ FastAPI E5 nội bộ → Hệ thống: Nhận mảng vector số thực kèm nhãn nguồn gốc mô hình.<br>5. [Bộ quản lý Qdrant] Kiểm tra tập hợp khớp số chiều mô hình và ghi điểm vector/truy vấn lân cận → Hệ thống: Trả về kết quả kèm độ trễ và trạng thái khả dụng. |
| Luồng thay thế | A1. **Dùng lại vector từ bộ đệm CSDL**: Khi mã băm mô tả đề tài không đổi, hệ thống lấy thẳng vector đã lưu để tiết kiệm lời gọi API ngoài.<br>A2. **Chạy E5 cục bộ 384 chiều cho kiểm thử ngoại tuyến**: Dịch vụ FastAPI cục bộ chạy `intfloat/multilingual-e5-small` (tệp trọng số ghim SHA-256) phục vụ tìm kiếm Qdrant không cần Internet. |
| Luồng ngoại lệ | E1. **Chặn lập chỉ mục hàng loạt (`batch_embedding`) theo chính sách AI** *(bằng chứng mã nguồn)*: Do tác vụ `batch_embedding` đang ở trạng thái chờ phê duyệt chính sách, web trả HTTP 403 và CLI thoát mã 77 để không đẩy dữ liệu ra ngoài.<br>E2. **Vượt hạn mức Gemini HTTP 429 hoặc lệch số chiều vector** *(bằng chứng mã nguồn)*: Không rơi về vector giả lập âm thầm (`no silent mock`) mà báo trạng thái không khả dụng để tầng trên hạ cấp sang BM25.<br>E3. **Truyền khóa API trên tham số URL ở bộ điều hợp kế thừa** *(đề xuất cải tiến)*: Chuyển truyền khóa API ở bộ điều hợp cũ sang HTTP header chuẩn như bộ điều hợp mới. |
| Quy tắc nghiệp vụ | `BR-G14-01`, `BR-G14-02`, `BR-G14-03` |
| Chức năng liên quan | `FN-G14-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/generate_vectors.php, src/services/AiExternalProcessingPolicy.php, src/services/AiPayloadProjection.php, src/services/DataRedactionService.php; Bảng CSDL: enterprise_topics; Kiểm thử: src/tests/test_ai01_provider_provenance.php, src/tests/test_ai_emb_01_real_local.php, src/tests/test_ai_service_connector.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DDS-01: Khởi tạo ngữ cảnh DDSS và ảnh chụp dữ liệu nhất quán

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DDS-01` |
| Tên nghiệp vụ | Khởi tạo ngữ cảnh DDSS và ảnh chụp dữ liệu nhất quán |
| Mục tiêu | Tiếp nhận yêu cầu khởi tạo ngữ cảnh DDSS (đợt, học kỳ, đơn vị), nạp tệp sổ đăng bộ bên ngoài webroot với kiểm tra quyền tệp và chữ ký ECDSA P-256 (ở sản xuất), sau đó mở giao dịch `REPEATABLE READ, READ ONLY` dựng ảnh chụp dữ liệu bất biến có định danh SHA-256 (`< 5.000` dòng). |
| Tác nhân chính | Không có tác nhân người dùng trực tiếp (được bao hàm bắt buộc qua `<<include>>`) |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa, Giáo vụ khoa hoặc Quản trị viên mở bảng điều hành Khoa hoặc gọi API ngữ cảnh DDSS trước khi chạy các bộ phân tích DDSS. |
| Tiền điều kiện | - Người dùng đăng nhập vai trò `dean`, `secretary` hoặc `admin`.<br>- Tệp sổ đăng bộ nằm ngoài thư mục gốc web, không bật cờ fixture (`FIXTURE_FORBIDDEN`), kích thước `<= 1 MB`, quyền tệp chặt chẽ. |
| Hậu điều kiện | - **Khi thành công**: Tạo ảnh chụp dữ liệu bất biến gắn băm SHA-256 làm đầu vào đồng nhất cho `FN-G15-02`..`FN-G15-06`.<br>- **Khi thất bại**: Đóng giao dịch chỉ đọc và trả mã lỗi HTTP 401/403/500 rõ ràng. |
| Luồng chính | 1. [Cán bộ quản lý] Gửi yêu cầu lấy danh sách ngữ cảnh hoặc khởi tạo DDSS → Hệ thống: Xác thực đăng nhập và vai trò thuộc nhóm đọc DDSS.<br>2. [Bộ cung cấp phạm vi] Kiểm tra đường dẫn ngoài webroot, quyền tệp hệ điều hành và chữ ký số → Hệ thống: Nạp tệp JSON ngữ cảnh và chính sách có phiên bản.<br>3. [Bộ xác thực tác nhân] Kiểm tra tài khoản đang hoạt động và chưa xóa mềm trong CSDL → Hệ thống: Xác nhận quyền đọc quản trị.<br>4. [Kho ảnh chụp] Mở giao dịch `REPEATABLE READ, READ ONLY` và truy vấn dữ liệu học vụ → Hệ thống: Kiểm tra giới hạn an toàn `< 5.000` dòng.<br>5. [Bộ tạo ảnh chụp] Đóng băng cấu trúc bất biến và tính băm SHA-256 → Hệ thống: Cung cấp bản ảnh chụp nhất quán cho các bộ phân tích DDSS.<br>6. [Điểm cuối ngữ cảnh] Tổng hợp danh mục ngữ cảnh khả dụng → Hệ thống: Trả JSON danh sách ngữ cảnh cho bảng điều hành. |
| Luồng thay thế | A1. **Xác minh chữ ký tùy chọn ở môi trường phát triển/kiểm thử**: Khi không ở môi trường sản xuất, hệ thống vẫn kiểm tra đầy đủ vị trí ngoài webroot, quyền tệp và dung lượng `<= 1 MB` trước khi nạp sổ đăng bộ. |
| Luồng ngoại lệ | E1. **Từ chối dữ liệu giả lập (`FIXTURE_FORBIDDEN`) hoặc sổ đăng bộ mất an toàn** *(bằng chứng mã nguồn)*: Chặn tức thì nếu phát hiện cờ fixture, tệp nằm trong webroot, quyền quá rộng hoặc sai chữ ký ECDSA P-256.<br>E2. **Ảnh chụp vượt 5.000 dòng (`SNAPSHOT_TOO_LARGE`) hoặc gọi bộ đọc SQL cũ** *(bằng chứng mã nguồn)*: Ngắt giao dịch nếu vượt 5.000 dòng; bộ đọc SQL trực tiếp kế thừa bị khóa ném ngoại lệ logic.<br>E3. **Nâng cấp kiểm tra lại trạng thái phiên 300 giây** *(đề xuất cải tiến)*: Đồng bộ API DDSS sang cơ chế tái kiểm tra khóa tài khoản mỗi 300 giây như cổng chuẩn. |
| Quy tắc nghiệp vụ | `BR-G15-01`, `BR-G15-02`, `BR-G15-03` |
| Chức năng liên quan | `FN-G15-01` |
| Bằng chứng triển khai | Mã nguồn: src/api/dean/ddss_contexts.php; Bảng CSDL: defense_councils, defenses, enterprise_internships, grades; Kiểm thử: src/tests/test_ddss_api_contract.php, src/tests/test_ddss_http_integration.php, src/tests/test_ddss_registry_permissions.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DDS-02: Phân tích phễu tiến độ và tải hướng dẫn theo chính sách

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DDS-02` |
| Tên nghiệp vụ | Phân tích phễu tiến độ và tải hướng dẫn theo chính sách |
| Mục tiêu | Thống kê phễu tiến độ 6 cổng chuyển trạng thái (kèm cảnh báo sớm SLA giai đoạn 1) và phân tích tải hướng dẫn từng giảng viên đối chiếu trần định mức theo thứ bậc ưu tiên 3 cấp từ ảnh chụp `UC-DDS-01`, gắn nhãn độ tin cậy pháp lý trung thực khi chính sách còn xung đột hoặc chưa phê duyệt. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa, Giáo vụ khoa hoặc Quản trị viên chọn thẻ Phễu tiến độ hoặc thẻ Tải hướng dẫn trên bảng điều hành DDSS để nạp dữ liệu từ ảnh chụp ngữ cảnh. |
| Tiền điều kiện | - Đã khởi tạo ảnh chụp dữ liệu hợp lệ và chính sách có phiên bản trong ngữ cảnh DDSS (`include UC-DDS-01`).<br>- Người yêu cầu có vai trò đọc DDSS (`dean`, `secretary`, `admin`). |
| Hậu điều kiện | - **Khi thành công**: Trả về số liệu phễu 6 cổng, danh sách cảnh báo trễ hạn và bảng tải giảng viên truy nguyên được quy tắc áp dụng kèm nhãn tin cậy chính sách.<br>- **Khi thất bại / Chính sách chưa xác minh**: Hạ cấp kết quả sang `PARTIAL` / `NOT_VERIFIABLE` thay vì tự gán nhãn tư vấn vận hành chính thức. |
| Luồng chính | 1. [Cán bộ quản lý] Gửi yêu cầu phân tích phễu tiến độ và tải hướng dẫn cho ngữ cảnh đã chọn → Hệ thống: Xác thực quyền và nạp ảnh chụp dữ liệu chỉ đọc.<br>2. [Bộ tính phễu] Tổng hợp số lượng hồ sơ đạt qua từng bước trong 6 cổng tiến độ khóa luận/thực tập → Hệ thống: Xuất cấu trúc phễu thống kê thực tế.<br>3. [Bộ kiểm định chính sách] Xác minh tham chiếu phê duyệt, chữ ký nguồn của chính sách cảnh báo sớm và bộ quy tắc định mức → Hệ thống: Xác định nhãn `OPERATIONAL_ADVISORY` hoặc hạ cấp trung thực.<br>4. [Bộ đánh giá SLA] Đối chiếu mốc giai đoạn 1 của từng hồ sơ khóa luận với chính sách cảnh báo → Hệ thống: Phân loại sắp đến hạn, quá hạn, nộp muộn hoặc thiếu mốc.<br>5. [Bộ giải quyết định mức] Áp dụng 3 bậc ưu tiên xác định trần hướng dẫn cho từng giảng viên → Hệ thống: Ghi nhận nguồn định mức áp dụng.<br>6. [Bộ tính tải hướng dẫn] Đếm tải đăng ký hiệu lực và tính trọng số tải hướng dẫn → Hệ thống: So sánh với trần để phân loại cân bằng hay vượt ngưỡng.<br>7. [Điểm cuối DDSS] Đóng gói số liệu phễu, cảnh báo, danh sách tải và nhãn tin cậy chính sách → Hệ thống: Phát phản hồi JSON cho giao diện điều hành. |
| Luồng thay thế | A1. **Hạ cấp trung thực khi thiếu phê duyệt hoặc quy chế xung đột (`CONFLICTING`)**: Hệ thống vẫn trả về số liệu đếm thực tế của 6 cổng phễu và tải giảng viên nhưng đánh dấu mức `PARTIAL` / `NOT_VERIFIABLE` kèm cảnh báo minh bạch. |
| Luồng ngoại lệ | E1. **Thiếu ngày hạn chót hoặc thời điểm nộp bài** *(bằng chứng mã nguồn)*: Không tự tính sai số giả tạo mà gắn nhãn `DEADLINE_UNAVAILABLE` hoặc `SUBMISSION_TIMESTAMP_UNAVAILABLE`.<br>E2. **Chính sách thiếu phê duyệt, thiếu chữ ký hoặc đang mâu thuẫn** *(bằng chứng mã nguồn)*: Hệ thống hạ cấp sang `PARTIAL` (`EARLY_WARNING_POLICY_NOT_VERIFIABLE`) hoặc `NOT_VERIFIABLE`, ngăn dùng kết quả làm căn cứ hành chính chính thức.<br>E3. **Mở rộng đánh giá SLA cho trạm mốc 2, 3, 4** *(đề xuất cải tiến)*: Bổ sung kiểm tra SLA ba giai đoạn còn lại khi Khoa ban hành đủ hạn mốc quy chuẩn. |
| Quy tắc nghiệp vụ | `BR-G15-04`, `BR-G15-05`, `BR-G15-06`, `BR-G15-07`, `BR-G15-08` |
| Chức năng liên quan | `FN-G15-02`, `FN-G15-03` |
| Bằng chứng triển khai | Mã nguồn: src/api/dean/ddss_funnel.php, src/api/dean/ddss_workload.php; Bảng CSDL: enterprise_internships, grades, registrations; Kiểm thử: src/tests/test_ddss_academic_application.php, src/tests/test_ddss_core.php, src/tests/test_ddss_http_integration.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động; Đã triển khai nhưng còn hạn chế |

### UC-DDS-03: Gợi ý tối ưu hóa phân công hội đồng bảo vệ (DDSS)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DDS-03` |
| Tên nghiệp vụ | Gợi ý tối ưu hóa phân công hội đồng bảo vệ (DDSS) |
| Mục tiêu | Đề xuất phương án phân công 3 vai trò hội đồng (Chủ tịch, Thư ký, Phản biện) cho 1–50 hồ sơ cùng tuyến bảo vệ bằng thuật toán quay lui tối đa 10.000 bước kết hợp tối ưu cân bằng lượt tham gia và loại trừ xung đột lợi ích (COI), chỉ mang tính tham vấn (`AI_SUGGESTED`). |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa chọn cụm từ 1 đến 50 hồ sơ cùng tuyến trên bảng điều hành DDSS và yêu cầu sinh phương án phân công hội đồng gợi ý. |
| Tiền điều kiện | - Tập đầu vào gồm 1..50 mã đăng ký thuộc cùng một tuyến (không trộn khóa luận với thực tập).<br>- Ảnh chụp dữ liệu (`include UC-DDS-01`) chứa đầy đủ ứng viên giảng viên và bằng chứng quan hệ hướng dẫn/COI. |
| Hậu điều kiện | - **Khi thành công**: Trả về phương án JSON đề xuất 3 vai trò cân bằng tải để Trưởng khoa xem xét trước khi tạo hội đồng chính thức; không thay đổi bảng hội đồng chính.<br>- **Khi thất bại**: Báo rõ lỗi trộn tuyến, vượt 1..50 hồ sơ, thiếu ứng viên hợp lệ hoặc vượt 10.000 bước quay lui. |
| Luồng chính | 1. [Trưởng khoa] Chọn 1..50 hồ sơ cùng tuyến và gửi yêu cầu đề xuất phân công hội đồng → Hệ thống: Xác thực quyền, số lượng và tính đồng nhất tuyến.<br>2. [Bộ kiểm tra chính sách] Kiểm tra quy định bắt buộc lập hội đồng cho tuyến đã chọn → Hệ thống: Dừng sớm nếu tuyến không yêu cầu hội đồng.<br>3. [Bộ lọc ràng buộc] Loại trừ CBHD khỏi mọi ghế hội đồng của sinh viên mình, kiểm tra tư cách cơ hữu cho Thư ký và lọc COI → Hệ thống: Lập tập ứng viên hợp lệ từng ghế.<br>4. [Bộ giải tối ưu] Chạy quay lui tối đa 10.000 bước và tối ưu giảm tổng bình phương số phiên tham gia → Hệ thống: Tạo ma trận phân công hoặc báo không tìm được nghiệm.<br>5. [Cầu nối DDSS] Đính kèm cảnh báo COI (nếu có) và nhãn tư vấn → Hệ thống: Trả về phương án JSON mà không sửa dữ liệu bảo vệ. |
| Luồng thay thế | A1. **Tuyến thực tập không yêu cầu hội đồng**: Hệ thống trả về trạng thái không áp dụng thay vì cố xếp hội đồng thừa. |
| Luồng ngoại lệ | E1. **Sai ngưỡng 1..50 hồ sơ hoặc trộn lẫn Khóa luận – Thực tập** *(bằng chứng mã nguồn)*: Từ chối với mã lỗi đầu vào không hợp lệ.<br>E2. **Đạt ngưỡng 10.000 bước quay lui hoặc thiếu ứng viên ở một vai trò** *(bằng chứng mã nguồn)*: Thông báo rõ không tìm được nghiệm khả thi và chỉ rõ ghế thiếu ứng viên.<br>E3. **Thiếu bằng chứng quan hệ COI (`NOT_VERIFIABLE`) và liên kết tạo hội đồng chính** *(bằng chứng mã nguồn / đề xuất)*: Gắn cờ cảnh báo chưa xác minh COI thay vì coi như an toàn; chưa có nút chuyển tự động phương án sang biểu mẫu tạo hội đồng thật ở `UC-DEF-02`. |
| Quy tắc nghiệp vụ | `BR-G15-09`, `BR-G15-10`, `BR-G15-11`, `BR-G15-12` |
| Chức năng liên quan | `FN-G15-04` |
| Bằng chứng triển khai | Mã nguồn: src/api/dean/ddss_council.php; Bảng CSDL: council_members, defense_council_members, defense_councils, defenses; Kiểm thử: src/tests/test_ddss_academic_intelligence.php, src/tests/test_ddss_core.php, src/tests/test_ddss_http_integration.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-DDS-04: Phân tích khoảng trống kỹ năng tự khai báo

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DDS-04` |
| Tên nghiệp vụ | Phân tích khoảng trống kỹ năng tự khai báo |
| Mục tiêu | Thống kê và chuẩn hóa kỹ năng tự khai báo của sinh viên qua từ điển đồng nghĩa để đối chiếu với nhu cầu từ đề tài và vị trí doanh nghiệp, xếp hạng nhóm kỹ năng thiếu hụt ở mức báo cáo bán phần (`SELF_DECLARED_ONLY` / `PARTIAL`) làm tư liệu định hướng đào tạo. |
| Tác nhân chính | Trưởng khoa, Quản trị viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Trưởng khoa hoặc Quản trị viên mở thẻ Kỹ năng hoặc gọi API phân tích khoảng trống kỹ năng cho ngữ cảnh DDSS đã khởi tạo. |
| Tiền điều kiện | - Ảnh chụp dữ liệu (`include UC-DDS-01`) chứa kỹ năng người dùng và yêu cầu kỹ năng của đề tài/doanh nghiệp.<br>- Người yêu cầu có vai trò đọc DDSS. |
| Hậu điều kiện | - **Khi thành công**: Xuất báo cáo thống kê chênh lệch cung – cầu kỹ năng dạng JSON kèm cờ `PARTIAL` và 3 cảnh báo giới hạn bằng chứng; CSDL giữ nguyên.<br>- **Khi thất bại**: Trả lỗi phạm vi hoặc thiếu ngữ cảnh ảnh chụp. |
| Luồng chính | 1. [Cán bộ quản lý] Yêu cầu phân tích khoảng trống kỹ năng cho ngữ cảnh DDSS → Hệ thống: Xác thực vai trò đọc DDSS và nạp ảnh chụp chỉ đọc.<br>2. [Bộ chuẩn hóa kỹ năng] Đọc kỹ năng tự khai báo của sinh viên và ánh xạ theo từ điển rà soát → Hệ thống: Chuẩn hóa nhóm kỹ năng phía cung.<br>3. [Bộ phân tích cầu] Trích xuất và chuẩn hóa kỹ năng yêu cầu từ đề tài nhà trường và doanh nghiệp → Hệ thống: Tổng hợp tần suất phía cầu.<br>4. [Bộ tính khoảng trống] Đối chiếu chênh lệch cung – cầu theo từng nhóm kỹ năng chuẩn → Hệ thống: Xếp hạng các kỹ năng thiếu hụt lớn nhất.<br>5. [Điểm cuối phân tích] Đính kèm cờ `SELF_DECLARED_ONLY`, `PARTIAL` và các cảnh báo giới hạn → Hệ thống: Phát JSON báo cáo cho giao diện DDSS. |
| Luồng thay thế | A1. **Báo cáo luôn ở mức bán phần**: Phiên bản hiện tại chưa có quy trình xác thực kỹ năng chính thức cho sinh viên nên kết quả không nâng cấp lên trạng thái đầy đủ. |
| Luồng ngoại lệ | E1. **Dữ liệu thiếu xác thực năng lực hoặc thiếu ánh xạ ngữ nghĩa sâu** *(bằng chứng mã nguồn)*: Mọi đầu ra đều mang cờ `PARTIAL` kèm 3 cảnh báo minh bạch thay vì che giấu.<br>E2. **Kỹ năng ngoài từ điển chuẩn** *(bằng chứng mã nguồn)*: Giữ nguyên dạng chuẩn hóa chữ thường để không mất dữ liệu nhưng không gộp nhóm ngữ nghĩa. |
| Quy tắc nghiệp vụ | `BR-G15-13`, `BR-G15-14` |
| Chức năng liên quan | `FN-G15-05` |
| Bằng chứng triển khai | Mã nguồn: src/api/dean/ddss_skill_gap.php; Bảng CSDL: enterprise_topics; Kiểm thử: src/tests/test_ddss_academic_intelligence.php, src/tests/test_ddss_core.php, src/tests/test_ddss_http_integration.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-DDS-05: Mô phỏng kịch bản What-If và xuất báo cáo DDSS

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-DDS-05` |
| Tên nghiệp vụ | Mô phỏng kịch bản What-If và xuất báo cáo DDSS |
| Mục tiêu | Cung cấp mô phỏng giả định `What-If` thuần bộ nhớ (tải tối đa `<= 16.384` byte POST JSON), xuất báo cáo phân tích DDSS (nêu rõ không chứng thực chuỗi khối) và bảng điều hành 6 thẻ của Ban chủ nhiệm khoa trên nền giao diện Executive Bento. |
| Tác nhân chính | Trưởng khoa |
| Tác nhân phụ | Quản trị viên |
| Sự kiện kích hoạt | Trưởng khoa mở bảng điều hành DDSS để chuyển thẻ tổng hợp, chỉnh tham số chạy mô phỏng `What-If` hoặc bấm xuất báo cáo phân tích DDSS. |
| Tiền điều kiện | - API mô phỏng/xuất báo cáo: vai trò `dean` hoặc `admin`; mô phỏng yêu cầu POST kèm CSRF và thân JSON `<= 16.384` byte.<br>- Đã có ảnh chụp dữ liệu ngữ cảnh (`include UC-DDS-01`). |
| Hậu điều kiện | - **Khi thành công**: Trả về kết quả tác động giả định hoặc tệp JSON xuất báo cáo DDSS sạch mà giữ nguyên vẹn 100% dữ liệu học vụ gốc.<br>- **Khi thất bại / Hạn chế**: Trả HTTP 400/403 nếu vượt 16 KB hoặc sai quyền; phần giao diện trình duyệt hiện vẫn còn dữ liệu dự phòng viết cứng. |
| Luồng chính | 1. [Trưởng khoa] Mở bảng điều hành DDSS → Hệ thống: Nạp khung Executive Bento gồm 6 thẻ phân tích và bộ điều khiển trình duyệt.<br>2. [Giao diện trình duyệt] Gọi tuần tự các API ngữ cảnh, phễu, tải, hội đồng, kỹ năng → Hệ thống: Đổ dữ liệu thật lên giao diện (hiện vẫn pha lẫn giá trị dự phòng/tĩnh trong JS).<br>3. [Trưởng khoa] Điều chỉnh tham số kịch bản giả định và bấm chạy mô phỏng → Hệ thống: Gửi POST JSON (`<= 16.384` byte) kèm CSRF tới điểm cuối mô phỏng.<br>4. [Bộ mô phỏng miền] Tính chênh lệch trên bản sao ảnh chụp trong bộ nhớ → Hệ thống: Trả kết quả `What-If` kèm xác nhận không ghi CSDL.<br>5. [Trưởng khoa] Kích hoạt xuất báo cáo DDSS → Hệ thống: Kết xuất tệp JSON phân tích kèm tuyên bố không chứng thực chuỗi khối. |
| Luồng thay thế | A1. **Chuyển đổi tức thời giữa 6 thẻ điều hành**: Trưởng khoa chuyển qua lại giữa tổng quan, phễu, tải hướng dẫn, hội đồng, kỹ năng/What-If, giám sát và benchmark trên cùng màn hình. |
| Luồng ngoại lệ | E1. **Thân JSON mô phỏng vượt 16.384 byte hoặc sai kịch bản** *(bằng chứng mã nguồn)*: API từ chối xử lý ở mã HTTP 400.<br>E2. **Vi phạm quy tắc hiển thị trung thực trên JavaScript giao diện** *(bằng chứng mã nguồn)*: Tập lệnh JS bảng điều hành vẫn chứa số liệu dự phòng tĩnh, huy hiệu `On-Chain Verified` / `Ethereum Sepolia Verified` viết cứng, hai nút đặt lại/xem lịch sử mô phỏng thiếu trình lắng nghe sự kiện và bộ lọc đồ án môn học chưa được nối. |
| Quy tắc nghiệp vụ | `BR-G15-15`, `BR-G15-16`, `BR-G15-17` |
| Chức năng liên quan | `FN-G15-06` |
| Bằng chứng triển khai | Mã nguồn: src/api/dean/ddss_export.php, src/api/dean/ddss_simulate.php, src/dean/dashboard.php; Bảng CSDL: defense_councils, defenses, enterprise_internships, grades, registrations; Kiểm thử: src/tests/test_ddss_academic_presentation.php, src/tests/test_ddss_api_contract.php, src/tests/test_ddss_rc11_integration.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TRU-01: Chuẩn hóa JSON chính tắc RFC 8785 và ký số Ed25519

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-01` |
| Tên nghiệp vụ | Chuẩn hóa JSON chính tắc RFC 8785 và ký số Ed25519 |
| Mục tiêu | Biến đổi cấu trúc chứng chỉ/sự kiện học thuật đã chốt thành chuỗi JSON chính tắc bất biến chuẩn RFC 8785 (JCS), tính băm SHA-256 thống nhất giữa máy chủ và trình duyệt, và thực thi ký/kiểm chứng mật mã bất đối xứng Ed25519 hậu kiểm theo cơ chế đóng an toàn (`fail-closed`). |
| Tác nhân chính | Không có tác nhân người dùng trực tiếp (được bao hàm bắt buộc qua `<<include>>`) |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quy trình phát hành chứng chỉ số hoặc bộ kiểm chứng chứng nhận gọi dịch vụ chuẩn hóa RFC 8785 và ký/xác minh chữ ký Ed25519 cho ảnh chụp sự kiện học thuật đã chốt. |
| Tiền điều kiện | - Dữ liệu đầu vào tuân thủ chuẩn I-JSON (UTF-8 hợp lệ, số hữu hạn không chứa `NaN`/`Infinity`).<br>- Ở luồng ký chính thức: cặp khóa Ed25519 và định danh khóa phải được cấu hình đầy đủ và khớp nhau. |
| Hậu điều kiện | - **Khi thành công**: Tạo chuỗi JCS nhất quán từng byte kèm chữ ký Ed25519 hợp lệ cho chứng chỉ, hoặc trả kết quả xác minh chữ ký đúng/sai.<br>- **Khi thất bại**: Ném ngoại lệ sai chuẩn I-JSON hoặc thiếu/lệch cặp khóa; không rơi về khóa yếu mặc định ở luồng chuẩn. |
| Luồng chính | 1. [Hệ thống phát hành] Chuyển ảnh chụp dữ liệu chứng chỉ đã chốt sang bộ chuẩn hóa → Hệ thống: Kiểm tra tính hợp lệ I-JSON.<br>2. [Bộ chuẩn hóa RFC 8785] Sắp xếp đệ quy khóa theo thứ tự UTF-16BE và chuẩn hóa biểu diễn số → Hệ thống: Xuất chuỗi JCS duy nhất và băm SHA-256.<br>3. [Bộ ký Ed25519] Nạp cặp khóa Ed25519 từ cấu hình bảo mật và kiểm khớp khóa công khai – bí mật → Hệ thống: Thực thi ký số mật mã.<br>4. [Hệ thống lưu trữ] Nhận gói chữ ký (thuật toán, định danh khóa, giá trị ký) → Hệ thống: Lưu kèm ảnh chụp JSON vào bản ghi chứng chỉ.<br>5. [Bộ xác minh chữ ký] Nhận ảnh chụp và chữ ký khi kiểm chứng → Hệ thống: Tái chuẩn hóa JCS, tính băm và đối chiếu chữ ký bằng khóa công khai. |
| Luồng thay thế | A1. **Bộ ký RSA-SHA256 tạm thời cho kiểm thử đơn vị**: Khi chạy kiểm thử độc lập không có khóa Ed25519 cố định, hệ thống hỗ trợ OpenSSL sinh cặp khóa RSA phiên tạm thời.<br>A2. **Ký nội bộ HMAC-SHA256 kế thừa cho tài liệu nghiệp vụ**: Luồng văn bản cũ sử dụng chuỗi băm nối tiếp HMAC-SHA256 để lưu dấu vết ký nhiều bước. |
| Luồng ngoại lệ | E1. **Dữ liệu vi phạm I-JSON hoặc thiếu/lệch cặp khóa Ed25519** *(bằng chứng mã nguồn)*: Bộ chuẩn hóa từ chối `NaN`/UTF-8 lỗi; bộ ký chính thức đóng an toàn (`fail-closed`), không rơi về khóa dự phòng.<br>E2. **Tồn dư khóa dự phòng mặc định trong dịch vụ ký kế thừa** *(bằng chứng mã nguồn)*: Dịch vụ ký HMAC kế thừa và lớp phát hành chứng chỉ cũ vẫn chứa chuỗi khóa dự phòng mặc định nếu thiếu biến môi trường bí mật. |
| Quy tắc nghiệp vụ | `BR-G16-01`, `BR-G16-02` |
| Chức năng liên quan | `FN-G16-01` |
| Bằng chứng triển khai | Mã nguồn: src/services/DigitalSignatureService.php; Bảng CSDL: academic_credentials, document_signatures; Kiểm thử: src/tests/test_m91_canonicalization_vc.php, src/tests/test_m9_rfc8785_conformance.php, src/tests/test_tr01_credential_foundation.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-TRU-02: Phát hành và quản trị vòng đời chứng chỉ học thuật số

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-02` |
| Tên nghiệp vụ | Phát hành và quản trị vòng đời chứng chỉ học thuật số |
| Mục tiêu | Cho phép Quản trị viên và Trưởng khoa phát hành, kích hoạt công khai hoặc thu hồi chứng chỉ học thuật số cho hồ sơ đã hoàn tất học vụ; luôn bao hàm bước chuẩn hóa RFC 8785 (JCS) và ký số Ed25519 . |
| Tác nhân chính | Quản trị viên, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên hoặc Trưởng khoa kích hoạt phát hành chứng chỉ sau khi hoàn tất học vụ (`UC-EVA-09`) hoặc quản trị vòng đời chứng chỉ đã cấp. |
| Tiền điều kiện | - Hồ sơ sinh viên đã đạt trạng thái hoàn tất học vụ (`finalized`, không còn phúc khảo chờ xử lý).
- Khóa ký số tổ chức Ed25519 được cấu hình hợp lệ trong môi trường máy chủ. |
| Hậu điều kiện | - **Thành công**: Bản ghi chứng chỉ số được tạo trong `academic_credentials` kèm `canonical_payload_json`, `payload_sha256`, chữ ký số Ed25519 và token xác thực công khai 64 ký tự hex (trạng thái `ACTIVE`).
- **Thất bại**: Lỗi hạ tầng chứng thực được cô lập hoàn toàn, không làm hoàn tác kết quả điểm học vụ đã chốt. |
| Luồng chính | 1. [Quản trị viên / Trưởng khoa] Chọn hồ sơ đủ điều kiện phát hành chứng chỉ số -> Hệ thống: Kiểm tra lại bất biến hoàn tất học vụ và trích xuất tập thuộc tính Zero-PII.
2. [Hệ thống] Thực thi bắt buộc `UC-TRU-01` để chuẩn hóa JSON chính tắc theo RFC 8785 (JCS), tính `payload_sha256` và ký số Ed25519 -> Hệ thống: Nhận cặp mã băm và chữ ký hợp lệ.
3. [Hệ thống] Lưu chứng chỉ số vào `academic_credentials` và kích hoạt mã tra cứu công khai (có thể mở rộng gắn dấu thời gian TSA qua `UC-TRU-04`). |
| Luồng thay thế | A1. **Thu hồi hoặc tái cấp chứng chỉ**: Khi có quyết định đính chính học vụ sau mở khóa điểm, Quản trị viên thu hồi phiên bản chứng chỉ cũ (`REVOKED`) và phát hành phiên bản mới có truy vết. |
| Luồng ngoại lệ | E1. **Thiếu khóa ký hoặc hồ sơ chưa đủ điều kiện**: Từ chối phát hành chứng chỉ và ghi rõ hạng mục học vụ còn thiếu (`NOT_ELIGIBLE`). |
| Quy tắc nghiệp vụ | `BR-G16-06`, `BR-G16-07`, `BR-G16-08`, `BR-G16-09`, `BR-G16-10`, `BR-G16-11` |
| Chức năng liên quan | `FN-G16-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/academic-credentials.php; Bảng CSDL: academic_credentials, audit_logs; Kiểm thử: src/tests/test_tr01_credential_foundation.php, src/tests/test_tr04_anchor_flow.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TRU-03: Gộp lô cây Merkle và neo gốc bằng chứng lên Blockchain EVM

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-03` |
| Tên nghiệp vụ | Gộp lô cây Merkle và neo gốc bằng chứng lên Blockchain EVM |
| Mục tiêu | Cho phép Quản trị kỹ thuật gộp lô các mã băm chứng chỉ số thành cây nhị phân Merkle và gửi giao dịch neo gốc Merkle (`bytes32`) lên hợp đồng thông minh `AcademicAnchor.sol` trên mạng EVM (Ethereum Sepolia / Ganache cục bộ) theo nguyên tắc hậu kiểm Zero-PII. |
| Tác nhân chính | Quản trị kỹ thuật |
| Tác nhân phụ | Mạng Blockchain (EVM) |
| Sự kiện kích hoạt | Quản trị kỹ thuật chạy lệnh gộp lô và neo gốc Merkle qua CLI hoặc công cụ quản trị vận hành (`MerkleBatchService` / `scripts/`). |
| Tiền điều kiện | - Có ít nhất một chứng chỉ số đã phát hành (`UC-TRU-02`) có `payload_sha256` chưa được neo lô.
- Điểm cuối EVM RPC (Sepolia/Ganache), địa chỉ hợp đồng `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da` và ví owner hợp lệ được cấu hình. |
| Hậu điều kiện | - **Thành công**: Gốc cây Merkle được neo bất biến on-chain với độ phức tạp $O(1)$ giao dịch mỗi lô; `merkle_root`, `merkle_proof_json` và `anchor_tx_hash` được cập nhật vào `academic_credentials`.
- **Thất bại**: Nếu mạng RPC gián đoạn hoặc hết gas, giao dịch được đánh dấu chờ thử lại mà không ảnh hưởng dữ liệu học vụ hay chữ ký Ed25519 cục bộ. |
| Luồng chính | 1. [Quản trị kỹ thuật] Khởi chạy tác vụ gom lô Merkle cho các chứng chỉ chờ neo -> Hệ thống: Tập hợp danh sách `payload_sha256` theo thứ tự xác định.
2. [Hệ thống] Xây dựng cây nhị phân Merkle tính gốc `merkleRoot` (`CHAR(64) ASCII`) và đường dẫn chứng minh `merkle_proof_json` cho từng lá -> Hệ thống: Xác minh cục bộ toàn bộ nhánh chứng minh.
3. [Hệ thống] Gửi giao dịch `anchorBatch`/`anchorRoot` chứa duy nhất gốc `bytes32` (0 byte PII) tới `Mạng Blockchain (EVM)` -> Mạng Blockchain: Khớp quyền `onlyOwner`, chống neo trùng gốc và trả về `anchor_tx_hash`.
4. [Hệ thống] Lưu `merkle_root`, `merkle_proof_json` và `anchor_tx_hash` vào `academic_credentials`. |
| Luồng thay thế | A1. **Chế độ kiểm thử EVM cục bộ (Ganache chain 1337)**: Cho phép đo chính xác chi phí gas (115.898 gas/lô) và kiểm định kịch bản giả mạo trước khi neo lên Ethereum Sepolia (chain 11155111). |
| Luồng ngoại lệ | E1. **Lỗi kết nối RPC hoặc gốc đã neo trước đó**: Hợp đồng `AcademicAnchor.sol` hoàn tác giao dịch trùng lặp; hệ thống giữ nguyên bằng chứng cục bộ và ghi nhật ký vận hành. |
| Quy tắc nghiệp vụ | `BR-G16-06`, `BR-G16-07`, `BR-G16-08`, `BR-G16-09`, `BR-G16-10`, `BR-G16-11` |
| Chức năng liên quan | `FN-G16-04` |
| Bằng chứng triển khai | Mã nguồn: src/modules/Trust/Application/AnchorFinalizedFacts.php, src/modules/Trust/Application/MerkleBatchService.php, src/modules/Trust/Domain/Model/FinalizedAcademicFact.php, src/modules/Trust/Domain/Model/MerkleProof.php, src/modules/Trust/Domain/Model/MerkleTree.php; Bảng CSDL: academic_credentials; Kiểm thử: src/tests/test_m92_merkle_evm.php, src/tests/test_m93_batch_empirical.php, src/tests/test_m93_tamper_empirical.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-TRU-04: Cấp phát và xác minh dấu thời gian tin cậy RFC 3161 (TSA)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-04` |
| Tên nghiệp vụ | Cấp phát và xác minh dấu thời gian tin cậy RFC 3161 (TSA) |
| Mục tiêu | Tạo yêu cầu TSQ và xác minh phản hồi TSR chuẩn quốc tế RFC 3161 qua ống dẫn OpenSSL (không gọi shell) kết nối HTTPS tới máy chủ TSA tin cậy bên ngoài để đóng dấu thời gian tồn tại mật mã cho mã băm SHA-256 của hồ sơ đã chốt dưới khóa cố vấn SQL chống trùng lặp. |
| Tác nhân chính | Quản trị kỹ thuật |
| Tác nhân phụ | Dịch vụ dấu thời gian (TSA) |
| Sự kiện kích hoạt | Quy trình tin cậy hậu chốt hoặc kiểm định viên gọi dịch vụ cấp phát/xác minh dấu thời gian RFC 3161 cho giá trị băm SHA-256 của sự kiện đã chốt. |
| Tiền điều kiện | - Giá trị băm SHA-256 đầu vào là chuỗi 64 ký tự hex hợp lệ.<br>- Kết nối HTTPS tới máy chủ TSA và kho chứng thư CA tin cậy hợp lệ được cấu hình; điểm cuối cũ chỉ được phép chạy CLI. |
| Hậu điều kiện | - **Khi thành công**: Bản ghi TSR xác minh bởi OpenSSL được lưu bền vững vào CSDL và giải phóng khóa cố vấn.<br>- **Khi thất bại**: Giải phóng khóa cố vấn sạch sẽ trong mọi nhánh lỗi, giữ nguyên CSDL. |
| Luồng chính | 1. [Bộ điều phối tin cậy] Yêu cầu cấp dấu thời gian cho mã băm 64 hex của đăng ký đã chốt → Hệ thống: Xin khóa cố vấn SQL (`idempotency`) chống cấp trùng.<br>2. [Nhà cung cấp OpenSSL RFC 3161] Sinh gói nhị phân yêu cầu TSQ không dùng trình bao shell → Hệ thống: Xuất gói TSQ hợp chuẩn.<br>3. [Bộ truyền tải HTTPS] Gửi TSQ tới URL TSA có xác minh TLS → Hệ thống: Nhận mã HTTP 200 cùng gói phản hồi TSR.<br>4. [Nhà cung cấp OpenSSL RFC 3161] Xác minh chữ ký phản hồi TSR theo kho chứng thư tin cậy → Hệ thống: Trích xuất dấu thời gian và xác nhận khớp mã băm gốc.<br>5. [Kho lưu trữ] Ghi nhận bằng chứng dấu thời gian vào CSDL và giải phóng khóa cố vấn → Hệ thống: Trả bằng chứng RFC 3161 đã xác minh. |
| Luồng thay thế | A1. **Tái sử dụng dấu thời gian hiện hữu (`Idempotency`)**: Nếu cặp đăng ký – mã băm đã có bản ghi TSA hợp lệ, kho lưu trữ trả thẳng bản ghi hiện hữu thay vì gọi lại máy chủ TSA ngoài. |
| Luồng ngoại lệ | E1. **Chặn truy cập điểm cuối chứng nhận TSA cũ từ web** *(bằng chứng mã nguồn)*: Điểm cuối API cũ kiểm tra SAPI và trả HTTP 404 nếu gọi từ trình duyệt thay vì CLI.<br>E2. **Đường dẫn CA mặc định trỏ vào thư mục kiểm thử và dịch vụ TSA cũ chưa xác minh** *(bằng chứng mã nguồn)*: Khi biến môi trường CA trống, cầu nối tin cậy rơi về tệp chứng thư mẫu trong thư mục kiểm thử; dịch vụ TSA cũ trả kết quả ký HMAC nội bộ (`UNVERIFIED_TSA_RESPONSE`). |
| Quy tắc nghiệp vụ | `BR-G16-03`, `BR-G16-04`, `BR-G16-05` |
| Chức năng liên quan | `FN-G16-02` |
| Bằng chứng triển khai | Mã nguồn: src/api/ip/certify_tsa.php, src/services/TSAProvider.php; Bảng CSDL: registrations; Kiểm thử: src/tests/test_tr02_rfc3161_foundation.php, src/tests/test_tr02i_application_integration.php, src/tests/test_tr02i_concurrency.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-TRU-05: Xuất gói Portable Proof V1 và xác thực công khai độc lập

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-05` |
| Tên nghiệp vụ | Xuất gói Portable Proof V1 và xác thực công khai độc lập |
| Mục tiêu | Cung cấp cổng xác thực công khai không cần đăng nhập theo mã token 64 ký tự hex (ẩn ID nội bộ và PII, đặt `Referrer-Policy: no-referrer`) cho chứng chỉ `ACTIVE`, hỗ trợ tải gói `Portable Proof V1` và tự xác minh SHA-256 + cây Merkle trực tiếp trên trình duyệt qua WebCrypto API. |
| Tác nhân chính | Sinh viên, Người tra cứu công khai |
| Tác nhân phụ | Mạng Blockchain (EVM) |
| Sự kiện kích hoạt | Nhà tuyển dụng, đơn vị kiểm định hoặc sinh viên quét mã QR ngoại tuyến hay mở URL chứa mã xác minh 64 hex công khai (hoặc gọi tải `Portable Proof V1`). |
| Tiền điều kiện | - Chứng chỉ đang ở trạng thái kích hoạt công khai (`ACTIVE`) với mã xác minh đúng 64 ký tự thập lục phân.<br>- Cổng xác thực gắn tiêu đề `Referrer-Policy: no-referrer` để tránh rò rỉ token ra liên kết Etherscan. |
| Hậu điều kiện | - **Khi thành công**: Bên kiểm định tự kiểm chứng được cả chữ ký Ed25519, bằng chứng toán học trình duyệt WebCrypto và đối soát Ethereum Sepolia; không thay đổi CSDL.<br>- **Khi thất bại**: Trả HTTP 404 sạch sẽ mà không tiết lộ chứng chỉ chưa kích hoạt. |
| Luồng chính | 1. [Bên kiểm định công khai] Mở URL chứa mã token 64 hex hoặc quét mã QR ngoại tuyến → Hệ thống: Đặt `Referrer-Policy: no-referrer` và xác thực định dạng 64 hex.<br>2. [Bộ đọc công khai] Truy vấn duy nhất bản ghi trạng thái `ACTIVE` khớp token → Hệ thống: Từ chối HTTP 404 nếu chưa kích hoạt/không tồn tại; lọc bỏ PII và ID nội bộ.<br>3. [Bộ xác thực tổng hợp] Kiểm tra chữ ký Ed25519, lô Merkle và biên nhận neo Sepolia → Hệ thống: Tổng hợp trạng thái xác thực và gói `Portable Proof V1`.<br>4. [Giao diện xác thực] Hiển thị thông tin chứng nhận kèm nút tải gói JSON và liên kết giao dịch Sepolia → Hệ thống: Cung cấp giao diện đối soát minh bạch.<br>5. [Trình duyệt (WebCrypto JS)] Đọc chuỗi JCS và đường dẫn Merkle ngay tại máy khách → Hệ thống: Tự tính lại SHA-256 nút lá và leo cây Merkle đối chiếu gốc đã neo.<br>6. [Hệ thống in tài liệu] Sinh ảnh mã QR ngoại tuyến cho chứng nhận/kết quả bằng bộ tạo QR nội bộ → Hệ thống: Không truyền URL xác thực sang API QR bên thứ ba. |
| Luồng thay thế | A1. **Tải trực tiếp tệp `Portable Proof V1` (`download=proof`) hoặc gọi JSON API (`format=json`)**: Xuất nguyên vẹn cấu trúc bằng chứng di động để lưu trữ dài hạn và đối chiếu trực tiếp với hàm kiểm chứng trên hợp đồng thông minh. |
| Luồng ngoại lệ | E1. **Token sai định dạng 64 hex hoặc chứng chỉ chưa `ACTIVE`** *(bằng chứng mã nguồn)*: Trả HTTP 404 hợp lệ mà không lộ chi tiết kỹ thuật.<br>E2. **Chứng chỉ đã `ACTIVE` nhưng chưa neo Merkle hoặc lỗi đối soát RPC** *(bằng chứng mã nguồn)*: Hiển thị trung thực trạng thái chưa neo hoặc lỗi đối soát thay vì giả mạo xác minh on-chain.<br>E3. **Phụ thuộc CDN Tailwind không có SRI** *(bằng chứng mã nguồn)*: Giao diện HTML cổng công khai vẫn nạp Tailwind từ CDN ngoài không gắn thuộc tính toàn vẹn `integrity` (SRI). |
| Quy tắc nghiệp vụ | `BR-G16-12`, `BR-G16-13`, `BR-G16-14`, `BR-G16-15` |
| Chức năng liên quan | `FN-G16-05` |
| Bằng chứng triển khai | Mã nguồn: src/services/DocumentVerificationReference.php, src/services/LocalQRGenerator.php, src/student/completion-certificate.php, src/student/logbook.php, src/student/results.php; Bảng CSDL: academic_credentials, introduction_letters; Kiểm thử: src/tests/test_onchain_anchoring_flow.php, src/tests/test_review2_remediation.php, src/tests/test_tr04_anchor_flow.php |
| Trạng thái hiện thực | Đã triển khai và có bằng chứng hoạt động |

### UC-TRU-06: Ghi nhận dấu vân tay bản quyền và sổ cái SHTT phi DRM

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-TRU-06` |
| Tên nghiệp vụ | Ghi nhận dấu vân tay bản quyền và sổ cái SHTT phi DRM |
| Mục tiêu | Ghi nhận bằng chứng tồn tại thời điểm nộp bài (`Proof of Existence` phi DRM — không khóa sao chép hay thay thế bản quyền pháp lý) bằng băm SHA-256 tệp vật lý và phong bì chữ ký HMAC-SHA256 v1 vào sổ cái bản quyền, kèm trang xem chứng nhận cho sinh viên chính chủ. |
| Tác nhân chính | Sinh viên, Giảng viên |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Luồng nộp sản phẩm cuối kỳ (`UC-SUB-05`) gửi tệp vật lý vào dịch vụ bản quyền, hoặc sinh viên chính chủ mở trang xem chứng nhận bản quyền bài nộp. |
| Tiền điều kiện | - Khi ghi nhận: bài nộp hợp lệ và tệp tin vật lý tồn tại trên đĩa để tính SHA-256.<br>- Khi xem trang chứng nhận: sinh viên đăng nhập và đúng là chủ sở hữu bài nộp (chặn IDOR). |
| Hậu điều kiện | - **Khi thành công**: Ghi nhận bản ghi `copyright_ledger` gắn mã băm bất biến và hiển thị kết quả đối soát chi tiết (`VERIFIED` hoặc trạng thái cảnh báo cụ thể).<br>- **Khi thất bại**: Từ chối truy cập chéo IDOR hoặc trả trạng thái kiểm chứng trung thực. |
| Luồng chính | 1. [Luồng nộp bài / Hệ thống] Chuyển bài nộp và tệp vật lý tới dịch vụ bản quyền → Hệ thống: Xác nhận tệp tồn tại và tính băm SHA-256.<br>2. [Dịch vụ bản quyền] Ký phong bì HMAC-SHA256 v1 cho dấu vân tay bài nộp → Hệ thống: Ghi sổ cái `copyright_ledger` và cập nhật băm trên bài nộp.<br>3. [Sinh viên chính chủ] Truy cập trang chứng nhận bản quyền theo mã bài nộp → Hệ thống: Kiểm tra vai trò `student` và quyền sở hữu (chặn IDOR).<br>4. [Bộ kiểm chứng chi tiết] Đối chiếu tệp vật lý trên đĩa, mã băm SHA-256 và chữ ký HMAC v1 → Hệ thống: Xác định trạng thái toàn vẹn (`VERIFIED` hoặc `FILE_UNAVAILABLE`).<br>5. [Giao diện chứng nhận] Hiển thị chứng nhận tồn tại phi DRM kèm SHA-256 → Hệ thống: Ghi rõ trạng thái QR xác minh công khai chưa hỗ trợ (`NOT_SUPPORTED`). |
| Luồng thay thế | A1. **Tệp vật lý không còn trực tuyến khi đối chiếu**: Bộ kiểm chứng trả đúng trạng thái `FILE_UNAVAILABLE` thay vì suy diễn hợp lệ hay giả mạo. |
| Luồng ngoại lệ | E1. **Giữ khóa bí mật mặc định dự phòng và chưa có QR công khai** *(bằng chứng mã nguồn)*: Dịch vụ bản quyền còn giữ chuỗi khóa dự phòng mặc định nếu thiếu biến môi trường; chứng nhận bản quyền ghi nhận `NOT_SUPPORTED` cho tra cứu QR công khai.<br>E2. **Phụ thuộc tài nguyên CDN và ảnh Wikimedia ngoài giao diện** *(bằng chứng mã nguồn)*: Trang chứng nhận vẫn tải Tailwind CDN thiếu SRI và hình ảnh từ nguồn ngoài. |
| Quy tắc nghiệp vụ | `BR-G16-16`, `BR-G16-17`, `BR-G16-18` |
| Chức năng liên quan | `FN-G16-06` |
| Bằng chứng triển khai | Mã nguồn: src/admin/academic-credentials.php, src/services/CopyrightService.php, src/services/DigitalSignatureService.php, src/services/TSAProvider.php, src/student/copyright-certificate.php; Bảng CSDL: copyright_ledger; Kiểm thử: src/tests/test_failure_independence.php, src/tests/test_review2_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-OPS-01: Xem bảng điều khiển tổng quan theo vai trò

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-01` |
| Tên nghiệp vụ | Xem bảng điều khiển tổng quan theo vai trò |
| Mục tiêu | Cho phép mọi người dùng đã xác thực xem bảng điều khiển tổng quan và các chỉ số KPI học vụ phù hợp với phạm vi quyền hạn của từng vai trò. |
| Tác nhân chính | Người dùng đã xác thực |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Người dùng đã đăng nhập truy cập trang chủ cổng vai trò (`student/dashboard.php`, `lecturer/dashboard.php`, `dean/dashboard.php`, `admin/dashboard.php`, `enterprise/dashboard.php`). |
| Tiền điều kiện | - Phiên làm việc hợp lệ thuộc một trong 7 vai trò hệ thống (`A00`). |
| Hậu điều kiện | - **Thành công**: Hiển thị trung thực các chỉ số tiến độ, thống kê trạng thái đăng ký/nộp bài/đánh giá thuộc phạm vi vai trò mà không làm thay đổi dữ liệu nền.
- **Thất bại**: Từ chối truy cập cổng không đúng vai trò (HTTP 403) và hiển thị trung thực trạng thái rỗng/không khả dụng thay vì bịa số `0`. |
| Luồng chính | 1. [Người dùng đã xác thực] Mở trang bảng điều khiển cổng làm việc -> Hệ thống: Xác định vai trò, mã người dùng và đợt học vụ hiện hành.
2. [Hệ thống] Tổng hợp các chỉ số KPI theo đúng phạm vi dữ liệu được phép (cá nhân với SV/GV/DN; cấp khoa/trường với Trưởng khoa/Giáo vụ/Quản trị viên) -> Hệ thống: Tính tỷ lệ hoàn thành, cảnh báo mốc sắp đến hạn.
3. [Hệ thống] Kết xuất bảng điều khiển thích ứng đa thiết bị (Executive Bento) và hỗ trợ làm mới số liệu. |
| Luồng thay thế | A1. **Lọc theo đợt học vụ**: Cán bộ quản lý chuyển đổi giữa các học kỳ/đợt đăng ký để so sánh tỷ lệ hoàn thành và phân bố trạng thái. |
| Luồng ngoại lệ | E1. **Đợt học vụ chưa có dữ liệu**: Hiển thị thông báo trạng thái chưa có bản ghi thay vì giả lập số liệu. |
| Quy tắc nghiệp vụ | `BR-G18-01`, `BR-G18-02`, `BR-G18-03`, `BR-G18-04`, `BR-G18-05`, `BR-G18-06`, `BR-G18-07`, `BR-G18-08`, `BR-G18-09`, `BR-G18-10`, `BR-G18-11`, `BR-G18-12` |
| Chức năng liên quan | `FN-G18-01`, `FN-G18-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/analytics.php, src/admin/dashboard.php, src/admin/dashboard_sec.php, src/api/dashboard_data.php, src/enterprise/dashboard.php (+1); Bảng CSDL: audit_logs, background_jobs, enterprise_internships, enterprises, grades; Kiểm thử: src/tests/test_aux_local_runtime.php, src/tests/test_ddss_ui.php, src/tests/test_document_qr.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-OPS-02: Xuất báo cáo tổng hợp, biểu mẫu BM22 và hồ sơ hàng loạt

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-02` |
| Tên nghiệp vụ | Xuất báo cáo tổng hợp, biểu mẫu BM22 và hồ sơ hàng loạt |
| Mục tiêu | Cho phép Quản trị viên, Giáo vụ khoa và Trưởng khoa xuất báo cáo tổng hợp Excel/CSV, biểu mẫu quy chế BM22, bảng điểm và gói hồ sơ nén ZIP/PDF hàng loạt phục vụ lưu trữ và báo cáo đào tạo. |
| Tác nhân chính | Quản trị viên, Giáo vụ khoa, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên, Giáo vụ khoa hoặc Trưởng khoa truy cập Trung tâm xuất báo cáo (`src/admin/export_center.php`, `src/admin/export_results.php`, `src/api/export_bm22.php`). |
| Tiền điều kiện | - Phiên đăng nhập thuộc nhóm `admin`, `secretary` hoặc `dean` có quyền `REPORT_EXPORT`.
- Tồn tại dữ liệu học vụ hợp lệ trong đợt được chọn. |
| Hậu điều kiện | - **Thành công**: Tệp Excel/CSV, biểu mẫu BM22 hoặc tệp nén ZIP/PDF được kết xuất chính xác theo bộ lọc đợt/ngành/hội đồng và tải về máy người dùng.
- **Thất bại**: Báo lỗi thân thiện khi tập lọc rỗng hoặc từ chối HTTP 403 với vai trò không được phép. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Mở `admin/export_center.php`, chọn loại báo cáo (danh sách ĐK, phân công hội đồng, bảng điểm tổng hợp, BM22, gói hồ sơ) và tiêu chí lọc -> Hệ thống: Xác thực vai trò và tham số lọc.
2. [Hệ thống] Truy vấn dữ liệu tổng hợp từ CSDL chuẩn hóa và định dạng đúng mẫu bảng biểu quy chế -> Hệ thống: Sinh luồng tệp Excel/CSV/PDF/ZIP.
3. [Hệ thống] Thiết lập header tải tệp an toàn và gửi tệp kết quả về trình duyệt người dùng. |
| Luồng thay thế | A1. **Xuất biểu mẫu BM22 riêng theo hội đồng**: Chọn mã hội đồng cụ thể để kết xuất trực tiếp bảng tổng hợp điểm chuẩn quy chế. |
| Luồng ngoại lệ | E1. **Lưu ý bảo mật CSRF trên `api/export_bulk.php`**: Báo cáo kiểm định ghi nhận biểu mẫu POST sang `api/export_bulk.php` còn cần bổ sung kiểm tra CSRF đồng nhất ở đợt nâng cấp phần mềm kế tiếp. |
| Quy tắc nghiệp vụ | `BR-G18-01`, `BR-G18-02`, `BR-G18-03`, `BR-G18-04`, `BR-G18-05`, `BR-G18-06`, `BR-G18-07`, `BR-G18-08`, `BR-G18-09`, `BR-G18-10`, `BR-G18-11`, `BR-G18-12` |
| Chức năng liên quan | `FN-G18-03`, `FN-G18-04` |
| Bằng chứng triển khai | Mã nguồn: src/admin/analytics.php, src/admin/dashboard.php, src/admin/dashboard_sec.php, src/admin/export_center.php, src/admin/export_internships.php (+3); Bảng CSDL: academic_assessment_records, audit_logs, background_jobs, enterprise_evaluations, enterprise_internships, enterprise_weekly_reports; Kiểm thử: src/tests/test_council_document_flow.php, src/tests/test_document_qr.php, src/tests/test_p0_p1_p2_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |

### UC-OPS-03: Xem và quản lý hộp thông báo cá nhân

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-03` |
| Tên nghiệp vụ | Xem và quản lý hộp thông báo cá nhân |
| Mục tiêu | Cho phép mọi người dùng đã xác thực xem danh sách thông báo cá nhân trong ứng dụng, lọc thông báo chưa đọc và đánh dấu đã đọc đối với các thông báo gửi tới chính tài khoản của mình. |
| Tác nhân chính | Người dùng đã xác thực |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Người dùng đã đăng nhập mở biểu tượng chuông thông báo hoặc trang thông báo trên cổng vai trò (`*/notifications.php`). |
| Tiền điều kiện | - Phiên làm việc hợp lệ thuộc một trong 7 vai trò hệ thống (`A00`). |
| Hậu điều kiện | - **Thành công**: Trạng thái đã đọc (`is_read`) của thông báo thuộc quyền sở hữu người dùng được cập nhật trong bảng `notifications`.
- **Thất bại**: Từ chối thao tác chéo IDOR lên thông báo của tài khoản khác. |
| Luồng chính | 1. [Người dùng đã xác thực] Mở trung tâm thông báo cá nhân -> Hệ thống: Truy vấn bảng `notifications` theo `user_id = currentUser()` sắp xếp mới nhất trước.
2. [Người dùng đã xác thực] Đọc chi tiết thông báo hoặc chọn đánh dấu đã đọc -> Hệ thống: Xác thực quyền sở hữu bản ghi và cập nhật `is_read = 1`. |
| Luồng thay thế | A1. **Đánh dấu đã đọc tất cả**: Người dùng chọn đánh dấu toàn bộ thông báo chưa đọc của riêng mình trong một thao tác. |
| Luồng ngoại lệ | E1. **Chặn truy cập chéo IDOR**: Không cho phép đọc hoặc đánh dấu thông báo thuộc `user_id` khác. |
| Quy tắc nghiệp vụ | `BR-G17-01`, `BR-G17-02`, `BR-G17-03`, `BR-G17-04`, `BR-G17-05`, `BR-G17-06` |
| Chức năng liên quan | `FN-G17-01` |
| Bằng chứng triển khai | Mã nguồn: src/admin/notifications.php, src/api/get_notifications.php, src/api/get_unread_notifications.php, src/api/notifications.php, src/api/notifications_audit.php; Bảng CSDL: audit_logs; Kiểm thử: src/tests/test_ai_up_sec_h2.php, src/tests/test_aux_local_runtime.php, src/tests/test_defense_notifications_contract.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-OPS-04: Phát hành thông báo chung toàn khoa và theo đợt

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-04` |
| Tên nghiệp vụ | Phát hành thông báo chung toàn khoa và theo đợt |
| Mục tiêu | Cho phép Quản trị viên, Giáo vụ khoa và Trưởng khoa soạn thảo, phân nhóm đối tượng nhận và phát hành thông báo học vụ chung toàn khoa hoặc theo đợt đăng ký. |
| Tác nhân chính | Quản trị viên, Giáo vụ khoa, Trưởng khoa |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên, Giáo vụ khoa hoặc Trưởng khoa truy cập trang quản lý thông báo chung (`src/admin/announcements.php`). |
| Tiền điều kiện | - Phiên đăng nhập thuộc nhóm quản lý (`admin`, `secretary`, `dean`); thao tác POST kèm `csrf_token` hợp lệ (tuyệt đối chặn `student`, `lecturer`, `enterprise`). |
| Hậu điều kiện | - **Thành công**: Bản ghi thông báo chung được lưu vào `announcements` và phát tới danh sách người nhận mục tiêu trong `notifications`.
- **Thất bại**: Từ chối HTTP 403 khi sai vai trò hoặc thiếu `csrf_token`. |
| Luồng chính | 1. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Mở `admin/announcements.php` và nhập tiêu đề, nội dung, nhóm đối tượng nhận -> Hệ thống: Kiểm tra vai trò và `csrf_token`.
2. [Hệ thống] Lưu bản ghi vào `announcements` và đồng bộ phát thông báo tới các tài khoản thuộc phạm vi đợt/nhóm nhận -> Hệ thống: Trả xác nhận phát hành thành công. |
| Luồng thay thế | A1. **Thu hồi hoặc xóa thông báo**: Cán bộ quản lý gửi yêu cầu POST kèm CSRF để gỡ thông báo đã hết hiệu lực. |
| Luồng ngoại lệ | E1. **Chặn leo thang quyền**: Sinh viên, Giảng viên và Doanh nghiệp không có quyền truy cập `admin/announcements.php`. |
| Quy tắc nghiệp vụ | `BR-G17-01`, `BR-G17-02`, `BR-G17-03`, `BR-G17-04`, `BR-G17-05`, `BR-G17-06` |
| Chức năng liên quan | `FN-G17-02` |
| Bằng chứng triển khai | Mã nguồn: src/admin/announcements.php; Bảng CSDL: announcements; Kiểm thử: src/tests/test_m75_final_readiness.php, src/tests/test_p0_p1_p2_remediation.php, src/tests/test_p1_csrf_matrix.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-OPS-05: Xử lý hàng đợi email và nhắc nhở hạn mốc định kỳ

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-05` |
| Tên nghiệp vụ | Xử lý hàng đợi email và nhắc nhở hạn mốc định kỳ |
| Mục tiêu | Tách luồng gửi thư khỏi HTTP request bằng hàng đợi `mail_queue` và bộ gửi SMTP socket thuần (bảo mật TLS/SSL, đóng an toàn `fail-closed`), kết hợp tác vụ CLI nhắc báo cáo tuần quá 7 ngày và bộ kiểm tra hạn đề cương 0–3 ngày (ngưỡng chống lặp 24 giờ). |
| Tác nhân chính | Bộ lập lịch hệ thống (Cron) |
| Tác nhân phụ | Dịch vụ Email & Lưu trữ ngoài |
| Sự kiện kích hoạt | Tiến trình nền CLI chạy xử lý lô `mail_queue` hoặc quét nhắc báo cáo tuần quá 7 ngày, hoặc người dùng tải trang web kích hoạt bộ kiểm tra hạn mốc chu kỳ 12 giờ. |
| Tiền điều kiện | - Biến cấu hình SMTP (`SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ENCRYPTION`) hợp lệ (ngoài cục bộ bắt buộc TLS/SSL và mật khẩu không rỗng).<br>- Tồn tại hồ sơ đăng ký đang trong thời hạn hiệu lực (12 tuần thực tập hoặc 15 tuần khóa luận) và khóa cấu hình hạn mốc hợp lệ. |
| Hậu điều kiện | - **Khi thành công**: Thư chuyển trạng thái `sent` kèm thời điểm gửi; nhắc hạn đề cương phát trong chu kỳ 24 giờ và nhắc tuần chạy thành công qua CLI khớp cột `registration_date`.<br>- **Khi thất bại / Hạn chế**: Dừng giữa chừng dễ kẹt trạng thái `sending`; lệch khóa hạn mốc và thiếu khóa mutex khiến dễ gửi lặp nếu gọi nhiều lần. |
| Luồng chính | 1. [Dịch vụ nghiệp vụ] Đưa yêu cầu gửi email vào `mail_queue` → Hệ thống: Bọc mẫu HTML chuẩn và ghi bản ghi với `status = 'pending'`, `attempts = 0`.<br>2. [Tác vụ CLI hàng đợi] Khóa logic tối đa 50 thư `pending`/`failed` (`attempts < 3`) sang `sending` → Hệ thống: Mở kết nối socket tới máy chủ SMTP.<br>3. [Tác vụ CLI hàng đợi] Thực hiện `EHLO`, nâng cấp `STARTTLS`/`SSL`, xác thực `AUTH LOGIN` và truyền `MAIL FROM`/`RCPT TO`/thư UTF-8 → Hệ thống: Cập nhật `sent` (nếu HTTP/SMTP 250) hoặc tăng `attempts` với trạng thái `failed`.<br>4. [Tác vụ CLI hàng đợi] Phát lệnh `QUIT\r\n` đóng kết nối chuẩn và giải phóng socket → Hệ thống: Xuất thống kê lô xử lý.<br>5. [Người dùng web] Nạp trang chung khi hết chu kỳ đệm 12 giờ → Hệ thống: Đọc cài đặt hạn mốc kiểm tra hồ sơ đề cương còn `0..3` ngày trước hạn.<br>6. [Hệ thống nhắc hạn] Kiểm tra trùng lặp thông báo cùng tiêu đề trong 24 giờ → Hệ thống: Chèn thông báo nhắc nộp đề cương vào hộp chuông sinh viên.<br>7. [Tiến trình CLI nhắc tuần] Kiểm tra `PHP_SAPI === 'cli'`, lọc thực tập (`<= 12` tuần) và khóa luận (`registration_date`, `<= 15` tuần) trống báo cáo quá 7 ngày → Hệ thống: Tạo thông báo chuông và đẩy email nhắc vào `mail_queue`. |
| Luồng thay thế | A1. **Gửi đồng bộ trực tiếp và thu thư cục bộ khi kiểm thử**: Nghiệp vụ cần gửi gấp gọi thẳng `SmtpService` đồng bộ; kiểm thử tích hợp có thể chuyển hướng ghi nội dung thư ra tệp thử nghiệm cục bộ thay vì ra mạng ngoài. |
| Luồng ngoại lệ | E1. **Đóng an toàn cấu hình SMTP thiếu bảo mật (`EMAIL_NOT_CONFIGURED`)** *(bằng chứng mã nguồn)*: Từ chối kết nối nếu chạy không mã hóa hoặc mật khẩu rỗng ở môi trường ngoài cục bộ.<br>E2. **Khắc phục lỗi chạy hàng đợi, đóng SMTP và cột `registration_date`** *(đã khắc phục P1/P2)*: Hàng đợi lấy email gửi từ cấu hình hợp lệ thay cho hằng số khuyết; lệnh đóng gửi chuẩn `QUIT\r\n`; nhánh khóa luận khớp `registration_date` và hai tác vụ nền chính đã bật rào CLI.<br>E3. **Hạn chế cấu hình web, lệch khóa hạn nộp và thiếu khóa đồng thời** *(bằng chứng mã nguồn)*: Thư mục nền thiếu chặn `.htaccess`, `check_deadline` thiếu rào CLI, hàng đợi thiếu khóa giao dịch thu hồi bản ghi `sending` kẹt, nhắc tuần thiếu cờ chống lặp, giao diện cấu hình (`deadline_proposal`) lệch khóa hàm nhắc hạn (`deadline_thesis`), và hàm nhắc 12h gọi lặp ở cả header/sidebar thiếu `flock` cùng liên kết tương đối lỗi. |
| Quy tắc nghiệp vụ | `BR-G17-07`, `BR-G17-08`, `BR-G17-09`, `BR-G17-10`, `BR-G17-11` |
| Chức năng liên quan | `FN-G17-03`, `FN-G17-04`, `FN-G07-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/announcements.php, src/admin/settings.php, src/api/notifications.php, src/api/notifications_audit.php, src/cron/check_deadline.php (+5); Bảng CSDL: announcements, mail_queue, notifications; Kiểm thử: src/tests/test_aux_integrations_restore.php, src/tests/test_aux_local_runtime.php, src/tests/test_p0_p1_p2_remediation.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-OPS-06: Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-06` |
| Tên nghiệp vụ | Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn |
| Mục tiêu | Bao gồm cấu hình tham số vận hành (`system_settings`), nạp biến môi trường, trung tâm bàn giao bản mềm/bản cứng hành chính, hệ thống `audit_logs` + log JSON Lines che PII (`X-Request-ID`), bảng điều khiển rà soát đạo văn AI và tiện ích CLI quét dữ liệu mồ côi. |
| Tác nhân chính | Quản trị viên, Quản trị kỹ thuật |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Hệ thống khởi tạo cấu hình khi chạy, Cán bộ quản lý mở màn hình cài đặt/hành chính/rà soát đạo văn/nhật ký hệ thống, hoặc Quản trị kỹ thuật chạy tập lệnh CLI kiểm tra dữ liệu mồ côi. |
| Tiền điều kiện | - Người dùng đăng nhập vai trò `admin`, `secretary` (thêm `dean` ở màn hình hành chính/đạo văn; `it_admin` ở nhật ký/CLI).<br>- Mọi thao tác POST cập nhật cấu hình/hành chính bắt buộc kèm `csrf_token`. |
| Hậu điều kiện | - **Khi thành công**: Tham số hệ thống và trạng thái bàn giao hồ sơ được lưu (nâng `eligible_for_defense` khi đủ); nhật ký kiểm toán/JSON Lines lưu vết kèm `X-Request-ID` che PII; kiểm tra mồ côi in báo cáo CLI.<br>- **Khi thất bại / Lệch thiết kế**: Lưu cài đặt thiếu `allowlist`, xóa cache vector/cài đặt Qdrant là nút giả, hoặc `limit <= 0` trên nhật ký gây lỗi trang. |
| Luồng chính | 1. [Hệ thống] Nạp biến môi trường từ cấu hình và tệp môi trường ẩn khi khởi động ứng dụng → Hệ thống: Gắn mã truy vết `X-Request-ID` 32 hex và bộ xử lý ngoại lệ tập trung không lộ stack trace.<br>2. [Quản trị viên / Giáo vụ khoa] Mở trang cài đặt hệ thống và gửi POST cập nhật tham số → Hệ thống: Xác thực quyền và CSRF, ghi hàng loạt khóa vào `system_settings` và đồng bộ hạn đợt mới.<br>3. [Giáo vụ khoa / Quản trị / Trưởng khoa] Mở trung tâm hành chính đánh dấu bản mềm/bản cứng đơn lẻ hoặc theo lô → Hệ thống: Gửi AJAX POST kèm CSRF chuyển cầu nối Bảo vệ kiểm tra tự động nâng điều kiện bảo vệ.<br>4. [Nghiệp vụ nguồn / Lỗi kỹ thuật] Gọi dịch vụ kiểm toán hoặc ghi log vận hành → Hệ thống: Xác minh `user_id` tồn tại và ghi `audit_logs`, hoặc che PII ghi một dòng JSON Lines kèm `request_id`.<br>5. [Quản trị viên / Kỹ thuật] Mở trang tra cứu nhật ký kiểm toán và áp bộ lọc thực thể/tài khoản/ngày → Hệ thống: Truy vấn phân trang `audit_logs` JOIN `users` và thoát HTML an toàn.<br>6. [Quản trị viên kỹ thuật] Chạy tiện ích CLI rà soát dữ liệu mồ côi trên máy chủ → Hệ thống: Truy vấn các bản đăng ký `pending` gãy tham chiếu tới `users`/`topics` và xuất tổng số ra console.<br>7. [Quản trị / Giáo vụ khoa / Trưởng khoa] Mở giao diện quản trị kiểm tra toàn vẹn (thực chất là trung tâm điều hành rà soát đạo văn AI) → Hệ thống: Nạp danh sách đề cương đã nộp và điểm tương đồng.<br>8. [Cán bộ quản lý] Bấm quét đơn lẻ, quét hàng loạt hoặc xem chi tiết báo cáo đạo văn đề cương → Hệ thống: Gọi API quét đạo văn AI (hiện bị chính sách khóa 403 với quét ngoài) hoặc mở hộp thoại báo cáo đã lưu. |
| Luồng thay thế | A1. **Ghi log từ CLI và duyệt hàng loạt hành chính**: Khi chạy từ dòng lệnh không có phiên web, dịch vụ kiểm toán chuyển `user_id = NULL` để hợp lệ khóa ngoại; trung tâm hành chính hỗ trợ lọc và duyệt hàng loạt bản mềm.<br>A2. **Tách đôi chức năng toàn vẹn thực tế**: Công cụ quét CSDL mồ côi chỉ tồn tại trên dòng lệnh CLI chứ không có màn hình web tương ứng. |
| Luồng ngoại lệ | E1. **Gán hàng loạt không có `allowlist` và rủi ro XSS trên trang cài đặt** *(bằng chứng mã nguồn)*: Vòng lặp lưu cài đặt ghi thẳng mọi khóa POST vào CSDL mà không kiểm danh sách cho phép, bỏ qua `updated_by` và xuất thô giá trị không thoát HTML; nút xóa đệm/cài đặt nâng cao chỉ giả lập UI.<br>E2. **Lỗi cắt nhầm dấu `#` ở trình nạp `.env`, lỗi `limit <= 0` và thiếu `actor_id` trong log JSON Lines** *(bằng chứng mã nguồn)*: Trình nạp `.env` cắt chuỗi sau `#` dù nằm giữa mật khẩu; `limit <= 0` ở trang nhật ký gây chia cho 0 hoặc lỗi SQL; trình ghi log đọc sai khóa phiên làm trống tác nhân web.<br>E3. **Chênh lệch khóa hạn mốc và khiếm khuyết lọc hành chính** *(bằng chứng mã nguồn)*: Màn hình cài đặt ghi khóa khác tên với bộ nhắc hạn, gắn thẻ AI tĩnh và trang hành chính chưa nối bộ lọc học kỳ vào SQL. |
| Quy tắc nghiệp vụ | `BR-G19-01`, `BR-G19-02`, `BR-G19-03`, `BR-G19-04`, `BR-G19-05`, `BR-G19-06`, `BR-G19-07` |
| Chức năng liên quan | `FN-G19-01`, `FN-G19-02`, `FN-G19-03` |
| Bằng chứng triển khai | Mã nguồn: src/admin/administration.php, src/admin/integrity_check.php, src/admin/settings.php, src/admin/system_logs.php, src/services/AuditService.php (+1); Bảng CSDL: audit_logs, registrations; Kiểm thử: Chưa có kiểm thử tự động chuyên biệt (Kiểm chứng tĩnh), src/tests/test_d11_db_bootstrap_exit.php, src/tests/test_defense_module.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế; Đang triển khai hoặc chưa hoàn chỉnh |

### UC-OPS-07: Sao lưu và khôi phục cơ sở dữ liệu qua CLI

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-OPS-07` |
| Tên nghiệp vụ | Sao lưu và khôi phục cơ sở dữ liệu qua CLI |
| Mục tiêu | Thực thi sao lưu toàn bộ CSDL sang tệp nén Gzip đặt ngoài webroot (truyền mật khẩu qua biến môi trường con, chặn tải từ web) và phục hồi CSDL qua CLI có hàng rào bảo vệ nghiêm ngặt chống chạy nhầm kịch bản phá hủy trên môi trường sản xuất. |
| Tác nhân chính | Quản trị kỹ thuật |
| Tác nhân phụ | Không có |
| Sự kiện kích hoạt | Quản trị viên kỹ thuật chạy tập lệnh CLI sao lưu hoặc khôi phục CSDL trên máy chủ, hoặc gọi tiện ích kiểm thử chạy qua bộ bảo vệ phá hủy. |
| Tiền điều kiện | - Chỉ chạy trong môi trường dòng lệnh CLI (truy cập qua web trả HTTP 404).<br>- Máy chủ có sẵn công cụ dòng lệnh MySQL/Gzip; khôi phục yêu cầu biến môi trường cho phép và cờ xác nhận tường minh. |
| Hậu điều kiện | - **Khi thành công**: Tạo tệp `.sql.gz` dung lượng `> 0` ngoài webroot kèm `.htaccess` chặn web, hoặc khôi phục CSDL sạch sẽ theo tham số xác nhận.<br>- **Khi thất bại**: Ngắt ngay tiến trình trước khi đọc/xóa CSDL nếu gọi từ web, thiếu xác nhận hoặc nhắm vào CSDL sản xuất. |
| Luồng chính | 1. [Quản trị kỹ thuật] Chạy lệnh CLI sao lưu cơ sở dữ liệu → Hệ thống: Xác nhận `PHP_SAPI === 'cli'`, chuẩn bị thư mục ngoài webroot kèm quy tắc chặn truy cập web.<br>2. [Hệ thống] Truyền mật khẩu MySQL qua biến môi trường riêng tiến trình con (`mysqldump`) và nén Gzip → Hệ thống: Ghi tệp sao lưu, xác minh dung lượng `> 0` và ghi log.<br>3. [Quản trị kỹ thuật (khi khôi phục)] Thực thi lệnh CLI khôi phục kèm biến cho phép môi trường, đường dẫn tệp và cờ xác nhận → Hệ thống: Kiểm tra đủ rào cản an toàn và tồn tại tệp nguồn.<br>4. [Hệ thống] Giải nén luồng SQL nạp lại vào CSDL mục tiêu qua `mysql` → Hệ thống: Hoàn tất phục hồi và xuất mã thoát kết quả. |
| Luồng thay thế | A1. **Khôi phục tệp `.sql` chưa nén**: Nếu tệp đầu vào là SQL văn bản thuần, tiến trình bỏ qua bước giải nén Gzip và nạp thẳng luồng SQL vào `mysql`. |
| Luồng ngoại lệ | E1. **Chặn truy cập HTTP và thiếu công cụ MySQL client trong container** *(bằng chứng mã nguồn)*: Mọi yêu cầu HTTP trả HTTP 404; container PHP tối giản chưa cài sẵn `mysqldump`/`mysql` sẽ lỗi không tìm thấy lệnh và chưa có lịch sao lưu xoay vòng tự động.<br>E2. **Chưa có kiểm thử đơn vị phủ hết hàm bảo vệ phá hủy và lọt script phụ** *(bằng chứng mã nguồn)*: Chưa có unit test gọi trực tiếp từng nhánh hàm chống phá hủy và một tập lệnh tạo dữ liệu E-Profile ngoài luồng chưa gắn bộ bảo vệ này (mới được chặn chung ở cấp thư mục web). |
| Quy tắc nghiệp vụ | `BR-G19-10`, `BR-G19-11`, `BR-G19-12` |
| Chức năng liên quan | `FN-G19-05` |
| Bằng chứng triển khai | Mã nguồn: src/admin/integrity_check.php, src/admin/settings.php, src/admin/system_logs.php; Bảng CSDL: registrations, security_vault_logs, system_settings; Kiểm thử: src/tests/test_m73_operational_readiness.php, src/tests/test_m75_final_readiness.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |

### UC-EXT-01: Quản lý thành tích nghiên cứu khoa học sinh viên (TP2)

| Thuộc tính | Nội dung |
|---|---|
| Mã định danh | `UC-EXT-01` |
| Tên nghiệp vụ | Quản lý thành tích nghiên cứu khoa học sinh viên (TP2) |
| Mục tiêu | Cho phép sinh viên có hồ sơ khóa luận `approved` chưa chốt điểm khai báo thành tích nghiên cứu khoa học theo 4 bậc quy đổi (10,0 / 7,5 / 5,0 / 2,5) kèm minh chứng trước khi mô-đun Đánh giá nạp mức cao nhất hợp lệ cho điểm TP2, đồng thời ghi nhận khoảng trống thiếu màn hình duyệt trạng thái. |
| Tác nhân chính | Sinh viên |
| Tác nhân phụ | Trưởng khoa |
| Sự kiện kích hoạt | Sinh viên mở trang khai báo thành tích nghiên cứu khoa học để chọn hồ sơ khóa luận, chọn loại thành tích (1–4) và tải tệp minh chứng. |
| Tiền điều kiện | - Sinh viên đăng nhập vai trò `student`, có hồ sơ khóa luận `approved` chưa `finalized`.<br>- Gửi POST đa phần kèm `csrf_token` và tệp minh chứng đính kèm. |
| Hậu điều kiện | - **Khi thành công**: Ghi nhận bản ghi mới ở trạng thái `pending` phục vụ phân hệ Đánh giá tính mức TP2 cao nhất trong các mục chưa bị từ chối.<br>- **Khi thất bại / Hạn chế**: Hoàn tác nếu hồ sơ đã chốt điểm; liên kết minh chứng `gdrive://...` bị gãy `#` trên UI và cột trạng thái mãi giữ `pending` do thiếu giao diện duyệt. |
| Luồng chính | 1. [Sinh viên] Mở trang khai báo thành tích nghiên cứu khoa học → Hệ thống: Nạp các hồ sơ khóa luận hợp lệ và lịch sử thành tích đã nộp.<br>2. [Sinh viên] Chọn hồ sơ, loại thành tích (`1..4`), nhập tiêu đề, đính kèm tệp và gửi POST → Hệ thống: Kiểm tra CSRF và tính hợp lệ `type_id`.<br>3. [Hệ thống] Tải tệp minh chứng lên lưu trữ đám mây nhận về con trỏ tài liệu → Hệ thống: Chuẩn bị lưu bản ghi.<br>4. [Hệ thống] Mở giao dịch khóa hàng đăng ký xác minh chưa chốt `finalized` → Hệ thống: Chèn bản ghi thành tích mới trạng thái `pending`.<br>5. [Phân hệ Đánh giá] Đọc danh sách thành tích hợp lệ (loại bỏ `rejected`) khi tổng hợp điểm TP2 → Hệ thống: Lấy bậc điểm cao nhất làm đầu vào TP2. |
| Luồng thay thế | A1. **Không có giao diện phê duyệt độc lập**: Quy trình ghi nhận điểm TP2 đọc gián tiếp bản ghi không bị `rejected` bên trong phân hệ Đánh giá mà không qua bước duyệt thủ công trên bảng thành tích. |
| Luồng ngoại lệ | E1. **Thiếu luồng duyệt `approved`/`rejected` và gãy liên kết minh chứng `gdrive://...`** *(bằng chứng mã nguồn)*: Trạng thái hiển thị cho sinh viên luôn kẹt ở `pending`; bảng lịch sử chỉ render liên kết `http(s)://` nên mọi tệp `gdrive://` thành liên kết chết `#`.<br>E2. **Không cho chọn hồ sơ thực tập, thiếu kiểm tra tệp MIME/size và nhúng sai footer** *(bằng chứng mã nguồn)*: Biểu mẫu bỏ qua hồ sơ thực tập B2B, không kiểm tra định dạng/kích thước trước khi tải lên đám mây, nuốt lỗi tải tệp không báo thân thiện và nhúng chân trang quản trị. |
| Quy tắc nghiệp vụ | `BR-G20-01`, `BR-G20-02`, `BR-G20-03` |
| Chức năng liên quan | `FN-G20-01` |
| Bằng chứng triển khai | Mã nguồn: src/services/DocumentService.php, src/student/research-achievements.php; Bảng CSDL: academic_assessment_records, enterprise_internships; Kiểm thử: src/tests/test_council_document_complete.php, src/tests/test_council_document_flow.php, src/tests/test_domain_capability_repair.php |
| Trạng thái hiện thực | Đã triển khai nhưng còn hạn chế |
