# Nhóm 16: Xác thực học thuật và Blockchain

Nhóm chức năng này cấu thành tầng tin cậy (Trust Layer) và xác thực hậu kiểm của hệ thống Smart-Thesis. Nguyên tắc kiến trúc bất biến của phân hệ là: (1) mọi thao tác đóng dấu thời gian, ký số và neo chuỗi khối đều diễn ra **hậu chốt** sau khi bộ máy học vụ lõi đã khóa kết quả chính thức; (2) tuyệt đối không ghi thông tin định danh cá nhân (PII) hay dữ liệu học vụ thô lên chuỗi khối công khai mà chỉ neo giá trị băm gốc cây nhị phân Merkle; và (3) hỗ trợ cơ chế kiểm chứng độc lập không phụ thuộc vào niềm tin đơn phương vào máy chủ trường học thông qua chuẩn JSON chính tắc RFC 8785, dấu thời gian RFC 3161, hợp đồng thông minh trên máy ảo Ethereum (EVM – Ethereum Virtual Machine) và gói bằng chứng di động tự kiểm chứng trên trình duyệt.

---

### 8.1. Chuẩn hóa JSON chính tắc (RFC 8785 JCS) và ký số sự kiện/chứng chỉ học thuật

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-01`
- Các chức năng con:
  - `FN-G16-01.1`: Chuẩn hóa dữ liệu JSON chính tắc tuân thủ chuẩn RFC 8785 (I-JSON và sắp xếp khóa UTF-16BE)
  - `FN-G16-01.2`: Ký số và xác minh chữ ký Ed25519 bằng khóa cấu hình an toàn (Fail-closed) cho chứng chỉ học thuật
  - `FN-G16-01.3`: Dịch vụ ký số nội bộ kế thừa sử dụng HMAC-SHA256 và bộ ký RSA phát triển

**b. Mô tả chức năng**

Chức năng chuyển đổi mọi cấu trúc dữ liệu chứng chỉ hoặc sự kiện học thuật thành một biểu diễn chuỗi JSON duy nhất, bất biến trước khác biệt thứ tự khóa hoặc định dạng khoảng trắng (theo chuẩn RFC 8785 – JSON Canonicalization Scheme, viết tắt: JCS), làm nền tảng tính giá trị băm SHA-256 nhất quán và thực thi ký số bất đối xứng Ed25519 để chứng nhận nguồn gốc phát hành bởi cơ sở đào tạo. Ngoài bộ ký Ed25519 chính thức, hệ thống còn lưu giữ bộ ký phát triển dùng khóa tạm thời RSA-SHA256 cho kiểm thử đơn vị và một dịch vụ ký HMAC-SHA256 kế thừa cho tài liệu nghiệp vụ cũ.

**c. Mục đích**

- Đảm bảo hai hệ thống khác nhau (máy chủ PHP khi phát hành và trình duyệt hoặc hợp đồng thông minh khi kiểm chứng) luôn tạo ra cùng một chuỗi byte chính xác và cùng một giá trị băm SHA-256 cho cùng một chứng chỉ học thuật.
- Xác thực tính nguyên vẹn và chống chối bỏ đối với ảnh chụp chứng chỉ được phát hành thông qua chữ ký mật mã Ed25519 không phụ thuộc khóa mặc định yếu.

**d. Tác nhân tham gia**

- Tác nhân chính: Hệ thống cấp phát chứng chỉ học thuật, Hệ thống neo bằng chứng hậu chốt, Bộ kiểm chứng công khai.
- Tác nhân phụ: Quản trị viên cấu hình khóa ký số máy chủ (cung cấp cặp khóa Ed25519 qua biến môi trường hoặc tệp cấu hình an toàn).

**e. Điều kiện trước**

- Dữ liệu sự kiện hoặc chứng chỉ đầu vào tuân thủ quy tắc I-JSON (chuỗi UTF-8 hợp lệ, số hữu hạn, không chứa giá trị NaN hoặc vô cực).
- Ở chế độ ký chứng chỉ sản phẩm, cặp khóa Ed25519 và định danh khóa ký phải được cấu hình đầy đủ và khớp cặp khóa công khai – bí mật (nếu thiếu hoặc sai lệch, bộ ký từ chối hoạt động theo cơ chế đóng an toàn).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Cấu trúc dữ liệu sự kiện/chứng chỉ | Mảng kết hợp hoặc đối tượng JSON | Có | Lớp ứng dụng phát hành chứng chỉ hoặc sự kiện | Không chứa số vô cực, giá trị không xác định hay khóa trùng; chuỗi UTF-8 hợp lệ | Dữ liệu học vụ đã chốt cần chuẩn hóa và ký số |
| Khóa bí mật và công khai Ed25519 | Chuỗi mã hóa | Có (chế độ sản phẩm) | Cấu hình khóa môi trường máy chủ (`[REDACTED]`) | Khớp độ dài chuẩn thuật toán Ed25519 và khớp cặp; cấm khóa rỗng | Tạo và kiểm chứng chữ ký số chính thức |
| Định danh khóa ký | Chuỗi ký tự | Có | Cấu hình máy chủ | Không rỗng | Cho biết khóa công khai tương ứng dùng để đối chiếu chữ ký |
| Gói chữ ký số kèm chuỗi chuẩn hóa | Cấu trúc JSON | Có (khi xác minh) | Chứng chỉ đã lưu hoặc gói bằng chứng | Chứa thuật toán, định danh khóa, giá trị chữ ký và ảnh chụp dữ liệu | Đầu vào cho bước xác minh tính hợp lệ chữ ký |

**g. Quy trình nghiệp vụ**

1. Tiếp nhận đối tượng dữ liệu sự kiện hoặc ảnh chụp chứng chỉ cần niêm phong mật mã.
2. Áp dụng bộ chuẩn hóa RFC 8785: kiểm tra tính hợp lệ I-JSON, chuẩn hóa biểu diễn số thực theo dạng ngắn nhất khứ hồi được (shortest-roundtrip), chuyển đổi chuỗi ký tự thoát chuẩn và sắp xếp đệ quy các khóa đối tượng theo thứ tự mã điểm UTF-16BE.
3. Tính giá trị băm SHA-256 trên chuỗi JSON chính tắc thu được.
4. Gọi bộ ký Ed25519 dựa trên thư viện mật mã `libsodium`: kiểm tra tính hợp lệ và khớp cặp giữa khóa bí mật và khóa công khai cấu hình (`[REDACTED]`), sau đó ký trực tiếp lên chuỗi JSON chính tắc và đóng gói chữ ký kèm định danh khóa.
5. Khi kiểm chứng: tái chuẩn hóa dữ liệu gốc bằng thuật toán RFC 8785, đối chiếu giá trị băm và kiểm tra chữ ký Ed25519 bằng khóa công khai tương ứng.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Hệ thống phát hành chứng chỉ | Gửi ảnh chụp thông tin chứng chỉ đã chốt sang bộ chuẩn hóa | Kiểm tra ràng buộc I-JSON và khử sai khác định dạng |
| 2 | Bộ chuẩn hóa RFC 8785 | Sắp xếp đệ quy khóa theo UTF-16BE và chuẩn hóa số thực | Trả về chuỗi JSON chính tắc duy nhất và mã băm SHA-256 |
| 3 | Bộ ký Ed25519 | Nạp khóa bí mật từ cấu hình bảo mật và đối chiếu khóa công khai | Từ chối nếu thiếu khóa hoặc lệch cặp; thực hiện ký mật mã nếu hợp lệ |
| 4 | Hệ thống lưu trữ chứng chỉ | Nhận đối tượng chữ ký số gồm thuật toán, khóa và chữ ký mã hóa | Lưu chữ ký kèm ảnh chụp JSON vào bản ghi chứng chỉ |
| 5 | Bộ xác minh chữ ký | Nhận ảnh chụp JSON và chữ ký khi đối soát | Tái chuẩn hóa dữ liệu, tính lại băm và xác nhận chữ ký hợp lệ hay không |

**i. Luồng thay thế**

- **Sử dụng bộ ký tạm thời RSA-SHA256 trong môi trường phát triển hoặc kiểm thử đơn vị**: Khi chạy các bài kiểm thử độc lập không cấu hình khóa Ed25519 cố định, hệ thống hỗ trợ bộ ký OpenSSL sinh cặp khóa RSA tạm thời trong phiên để kiểm chứng luồng phát hành và xác minh mà không cần khóa sản phẩm.
- **Sử dụng dịch vụ ký nội bộ HMAC-SHA256 ở luồng tài liệu cũ**: Các tài liệu nghiệp vụ cũ sử dụng dịch vụ ký đối xứng HMAC-SHA256 nối chuỗi băm bước trước và bước hiện tại để lưu dấu vết ký nhiều bước.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Dữ liệu chứa giá trị số hoặc UTF-8 không hợp chuẩn I-JSON**: Bộ chuẩn hóa từ chối xử lý và ném ngoại lệ ngay trước khi tính băm hoặc ký.
- **Thiếu khóa Ed25519 hoặc khóa công khai không khớp khóa bí mật**: Bộ ký chính thức đóng an toàn (fail-closed) và ném ngoại lệ cấu hình khóa không hợp lệ, không tự ý rơi về khóa mặc định yếu.
- **Tồn tại khóa dự phòng mặc định trong dịch vụ ký kế thừa**: Dịch vụ ký HMAC kế thừa và một lớp phát hành chứng chỉ cũ hơn vẫn giữ chuỗi khóa dự phòng mặc định trong mã nguồn nếu biến môi trường bí mật chưa được thiết lập.

*Ngoại lệ đề xuất:*

- Loại bỏ hoàn toàn cơ chế khóa mặc định ở dịch vụ ký kế thừa và hợp nhất lớp phát hành chứng chỉ cũ về cùng bộ ký Ed25519 đóng an toàn duy nhất.

**k. Quy tắc nghiệp vụ**

- `BR-G16-01`: Tuân thủ RFC 8785 JCS tuyệt đối – mọi chữ ký số và mã băm sự kiện học thuật phải tính trên chuỗi chuẩn hóa sắp xếp khóa theo thứ tự UTF-16BE, không phụ thuộc khoảng trắng hay thứ tự thuộc tính đầu vào.
- `BR-G16-02`: Bất biến đóng an toàn của khóa Ed25519 – tuyệt đối không chấp nhận khóa trống hoặc tự suy diễn khóa mặc định đối với chứng chỉ học thuật số chính thức.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Song song với bộ ký Ed25519 chuẩn, hệ thống vẫn tồn tại song hành dịch vụ ký HMAC-SHA256 kế thừa chứa khóa dự phòng mặc định lập trình sẵn và một dịch vụ phát hành chứng chỉ cũ dùng khóa phát triển dự phòng khi thiếu biến môi trường.

**l. Dữ liệu đầu ra**

- Chuỗi JSON chính tắc chuẩn RFC 8785 và mã băm SHA-256 dài 64 ký tự hex.
- Đối tượng chữ ký số gồm tên thuật toán, định danh khóa ký, chữ ký mật mã và trạng thái xác minh hợp lệ hoặc không hợp lệ.

**m. Điều kiện sau**

- **Khi thành công**: Sự kiện hoặc chứng chỉ học thuật có chữ ký số xác thực nguồn gốc và tính toàn vẹn chính xác đến từng byte.
- **Khi thất bại**: Ném ngoại lệ chuẩn hóa hoặc cấu hình khóa; không phát hành chứng chỉ thiếu chữ ký hợp lệ.

**n. Dữ liệu liên quan**

- `academic_credentials` (PK: `id`; FK: `registration_id`): lưu ảnh chụp JSON (`snapshot`), mã băm (`snapshot_hash`) và đối tượng chữ ký (`signature`) với ràng buộc CHECK bắt buộc có đủ khi ở trạng thái `ISSUED` hoặc `ACTIVE`.
- `document_signatures` (PK: `id`; FK: `document_id`, `user_id`): lưu chuỗi chữ ký nhiều bước (`previous_hash`, `file_hash`, `step_order`) phục vụ dịch vụ ký tài liệu kế thừa.

**o. Mối liên hệ với các chức năng khác**

- Là bước nền tảng cho quy trình phát hành và kích hoạt chứng chỉ học thuật (`FN-G16-03`), quy trình gộp cây Merkle (`FN-G16-04`) và xác thực gói bằng chứng di động trên trình duyệt (`FN-G16-05`).

**p. Kỹ thuật triển khai**

Bộ chuẩn hóa JSON cài đặt thuần bằng PHP tuân thủ thuật toán RFC 8785 cho cả sắp xếp khóa UTF-16BE và chuẩn hóa số IEEE-754 (đạt 11/11 tình huống kiểm thử chuẩn hóa quốc tế). Bộ ký chứng chỉ chính thức khai thác phần mở rộng `libsodium` của PHP cho chữ ký Ed25519, xác minh độ khớp cặp khóa bằng hàm băm/trích xuất khóa công khai trước khi thực hiện ký và kiểm tra.

**q. Ý nghĩa thực tiễn**

Loại bỏ một trong những lỗi phổ biến nhất khi triển khai chứng chỉ số và chuỗi khối là khác biệt chuỗi băm do tuần tự hóa JSON khác nhau giữa các ngôn ngữ (PHP, JavaScript, Solidity). Chữ ký Ed25519 đóng an toàn đảm bảo bên thứ ba có thể kiểm chứng chứng chỉ do đúng nhà trường phát hành mà không lo rò rỉ hay giả mạo khóa.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Bộ chuẩn hóa RFC 8785 JCS (vượt qua 11/11 ca kiểm thử quy chuẩn), bộ ký Ed25519 đóng an toàn và bộ ký kiểm thử OpenSSL đã triển khai đầy đủ và chứng minh bằng kiểm thử tự động thực tế. Vẫn cần lưu ý sự tồn tại song song của dịch vụ ký HMAC kế thừa và một lớp phát hành chứng chỉ cũ còn giá trị khóa dự phòng mặc định trong mã nguồn.

**s. Bằng chứng mã nguồn**

- Chuẩn hóa và ký số mô-đun mới: `src/modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php`, `src/modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php`, `src/modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php`, `src/modules/Trust/Application/IssueCredential.php`, `src/modules/Trust/Application/VerifyCredential.php`.
- Thành phần kế thừa còn tồn dư khóa mặc định: `src/services/DigitalSignatureService.php` (dòng 21 dùng fallback mặc định), `src/modules/Trust/Application/CredentialIssuanceService.php` (dòng 48, 67 dùng fallback phát triển).
- Kiểm thử xác minh: `src/tests/test_m9_rfc8785_conformance.php` (11/11 ca chuẩn hóa), `src/tests/test_m91_canonicalization_vc.php`, `src/tests/test_tr01_credential_foundation.php`.

---

### 8.2. Cấp phát và xác minh dấu thời gian tin cậy chuẩn RFC 3161 (TSA)

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-02`
- Các chức năng con:
  - `FN-G16-02.1`: Tạo yêu cầu dấu thời gian (TSQ) bằng OpenSSL không gọi shell và giao tiếp HTTPS tới máy chủ TSA
  - `FN-G16-02.2`: Xác minh phản hồi dấu thời gian (TSR) theo chuỗi chứng thư tin cậy và lưu trữ có khóa đồng thời
  - `FN-G16-02.3`: Đóng dấu thời gian hậu chốt điểm kết quả và xử lý điểm cuối TSA kế thừa

**b. Mô tả chức năng**

Chức năng tạo bằng chứng xác nhận thời điểm tồn tại mật mã (Trusted Timestamp) theo chuẩn quốc tế RFC 3161 cho giá trị băm SHA-256 của sự kiện học thuật đã chốt hoặc tệp hồ sơ đăng ký. Mô-đun mới thực thi tạo gói yêu cầu TSQ và xác minh phản hồi TSR trực tiếp qua công cụ OpenSSL trong tiến trình ống dẫn an toàn không dùng trình bao shell, kết nối qua giao thức HTTPS có kiểm chứng chứng chỉ TLS, đồng thời dùng khóa cố vấn mức cơ sở dữ liệu để chống cấp trùng hoặc tranh chấp đồng thời khi ghi bảng dấu thời gian.

**c. Mục đích**

- Chứng minh một sự kiện học thuật hoặc tài liệu số đã tồn tại tại một thời điểm cụ thể trong quá khứ thông qua bên thứ ba tin cậy độc lập (Cơ quan cấp dấu thời gian – TSA).
- Chống tấn công lùi ngày (backdating) hoặc giả mạo thời gian ký duyệt nội bộ.

**d. Tác nhân tham gia**

- Tác nhân chính: Hệ thống cấp chứng chỉ học thuật, Bộ điều hợp tin cậy hậu chốt kết quả, Tác vụ nền đóng dấu thời gian.
- Tác nhân phụ: Cơ quan cấp dấu thời gian bên ngoài (TSA Server hỗ trợ chuẩn RFC 3161 qua HTTPS).

**e. Điều kiện trước**

- Giá trị băm SHA-256 của dữ liệu cần đóng dấu là chuỗi 64 ký tự hex hợp lệ.
- Khi cấp và xác minh dấu thời gian thật, máy chủ phải có kết nối HTTPS tới điểm cuối TSA được cấu hình và kho chứng thư tin cậy (CA certificates) để xác minh chữ ký của phản hồi TSR.
- Khi điểm cuối kế thừa cũ được gọi từ trình duyệt web, yêu cầu HTTP sẽ bị chặn nhằm tránh lạm dụng từ bên ngoài.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Giá trị băm SHA-256 cần đóng dấu | Chuỗi Hex | Có | Kết quả chuẩn hóa chứng chỉ hoặc tệp nộp | Đúng 64 ký tự thập lục phân | Dấu vân tay duy nhất gửi vào gói TSQ |
| Mã đăng ký đề tài liên kết | Số nguyên | Có (khi lưu CSDL) | Ngữ cảnh hồ sơ đã chốt | Phải tồn tại bản ghi đăng ký hợp lệ | Gắn dấu thời gian vào hồ sơ học vụ tương ứng |
| URL máy chủ TSA & kho chứng thư tin cậy | Đường dẫn HTTPS & tệp PEM | Có (chế độ TSA thật) | Cấu hình biến môi trường hệ thống | Bắt buộc giao thức HTTPS và bật xác minh TLS | Địa chỉ TSA và chứng thư gốc dùng xác minh TSR |
| Mã thông báo TSR nhị phân/Base64 | Chuỗi mã hóa | Có (khi xác minh) | Phản hồi TSA hoặc bản ghi đã lưu | Không rỗng, đúng chuẩn ASN.1 RFC 3161 | Dữ liệu dấu thời gian cần kiểm tra chữ ký và thời điểm |

**g. Quy trình nghiệp vụ**

1. Nhận giá trị băm SHA-256 (64 ký tự hex) và mã đăng ký liên kết.
2. Trong luồng chuẩn RFC 3161: khởi tạo khóa cố vấn mức cơ sở dữ liệu theo định danh đăng ký và giá trị băm để bảo đảm chỉ một tiến trình thực hiện xin dấu thời gian cho cùng một sự kiện tại một thời điểm.
3. Gọi OpenSSL qua kênh ống dẫn an toàn (không mở trình bao shell) để sinh gói truy vấn dấu thời gian (TSQ) từ giá trị băm.
4. Gửi gói TSQ bằng HTTP POST qua giao thức HTTPS có kiểm tra chứng chỉ máy chủ TLS tới điểm cuối TSA để nhận về gói phản hồi dấu thời gian (TSR).
5. Dùng OpenSSL xác minh chữ ký mật mã của gói TSR đối chiếu với chuỗi chứng thư tin cậy (CA anchors) và kiểm tra khớp giá trị băm đầu vào.
6. Lưu bản ghi dấu thời gian (giá trị băm, mã thông báo dấu thời gian, chữ ký bằng chứng) vào kho lưu trữ và giải phóng khóa cố vấn.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Bộ điều phối tin cậy | Yêu cầu cấp dấu thời gian cho mã băm 64 hex của hồ sơ đã chốt | Lấy khóa cố vấn SQL theo khóa đăng ký – mã băm để chống tranh chấp đồng thời |
| 2 | Nhà cung cấp OpenSSL RFC 3161 | Tạo gói TSQ từ mã băm qua tiến trình chuẩn không qua shell | Xuất luồng nhị phân TSQ hợp chuẩn RFC 3161 |
| 3 | Bộ truyền tải HTTPS | Gửi yêu cầu tới URL TSA qua kết nối HTTPS xác minh TLS | Nhận mã phản hồi HTTP 200 và gói TSR thô |
| 4 | Nhà cung cấp OpenSSL RFC 3161 | Xác minh TSR với chứng thư tin cậy và trích xuất thông số thời gian/băm | Khẳng định tính hợp lệ chữ ký TSA và khớp giá trị băm gốc |
| 5 | Kho lưu trữ dấu thời gian | Lưu thông tin bản ghi vào bảng dấu thời gian trong CSDL | Trả về bằng chứng dấu thời gian đã xác minh và giải phóng khóa cố vấn |

**i. Luồng thay thế**

- **Tái sử dụng dấu thời gian đã tồn tại (Idempotency)**: Nếu cùng một đăng ký và cùng giá trị băm đã có bản ghi dấu thời gian hợp lệ trong cơ sở dữ liệu, kho lưu trữ trả về bản ghi hiện có thay vì gửi yêu cầu trùng lặp ra TSA bên ngoài.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Truy cập điểm cuối chứng nhận TSA cũ qua giao thức HTTP web**: Điểm cuối cũ kiểm tra ngữ cảnh chạy, nếu không phải dòng lệnh CLI sẽ trả ngay mã HTTP 404 chặn truy cập.
- **Đường dẫn chứng thư tin cậy mặc định trỏ vào tệp kiểm thử**: Lớp cầu nối tin cậy và bộ điều hợp hậu chốt hiện đặt giá trị mặc định dự phòng cho chứng thư tin cậy trỏ về một tệp chứng thư mẫu trong thư mục kiểm thử nếu biến môi trường chính thức chưa thiết lập.
- **Dịch vụ TSA kế thừa cũ trả kết quả chưa xác minh và chứa khóa dự phòng**: Lớp dịch vụ TSA cũ sử dụng cơ chế ký nội bộ với khóa dự phòng mặc định và trả trạng thái phản hồi TSA chưa xác minh (`UNVERIFIED_TSA_RESPONSE`) khi dùng cơ chế cũ.

*Ngoại lệ đề xuất:*

- Tách hoàn toàn cấu hình chứng thư gốc TSA sản phẩm ra khỏi thư mục kiểm thử và yêu cầu thất bại rõ ràng nếu biến môi trường chứng thư TSA chưa được cấu hình ở môi trường vận hành thật.

**k. Quy tắc nghiệp vụ**

- `BR-G16-03`: Chống thực thi lệnh shell tùy ý – mọi thao tác gọi OpenSSL cho TSQ/TSR phải dùng đường dẫn tiến trình trực tiếp truyền tham số mảng, tuyệt đối không ghép chuỗi lệnh shell.
- `BR-G16-04`: Tuần tự hóa đồng thời – mỗi cặp hồ sơ đăng ký và mã băm chỉ được phép xin cấp dấu thời gian tuần tự dưới sự bảo vệ của khóa cố vấn cơ sở dữ liệu để tránh phát sinh bản ghi trùng lặp hoặc race condition.
- `BR-G16-05`: Bắt buộc xác minh HTTPS và chuỗi chứng thư – không chấp nhận kết nối TSA không mã hóa hoặc bỏ qua xác minh chứng thư của cơ quan cấp dấu thời gian.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Đường dẫn mặc định của kho chứng thư tin cậy TSA trong lớp cầu nối và bộ điều hợp hậu chốt vẫn đang trỏ tới tệp fixture kiểm thử; (2) Lớp dịch vụ TSA kế thừa vẫn chứa khóa bí mật dự phòng mặc định trong mã nguồn; (3) Điểm cuối API chứng nhận TSA đã bị chặn hoàn toàn qua HTTP (chỉ chạy CLI).

**l. Dữ liệu đầu ra**

- Bản ghi dấu thời gian gồm mã định danh bản ghi, giá trị băm tệp/dữ liệu, mã thông báo dấu thời gian chuẩn RFC 3161, chữ ký xác nhận và thời điểm cấp.

**m. Điều kiện sau**

- **Khi thành công**: Bằng chứng thời gian chuẩn RFC 3161 được lưu trữ bền vững và có thể kiểm chứng lại bất kỳ lúc nào qua OpenSSL với kho chứng thư tin cậy.
- **Khi thất bại**: Giải phóng khóa cố vấn trong mọi tình huống lỗi và giữ nguyên trạng thái trước đó của bảng dấu thời gian.

**n. Dữ liệu liên quan**

- `tsa_records` (PK: `id`; FK: `registration_id` -> `registrations.id`): lưu `file_hash`, `timestamp_token`, `proof_signature`, `created_at`.
- `registrations` (PK: `id`): đối tượng đăng ký liên kết với dấu thời gian.

**o. Mối liên hệ với các chức năng khác**

- Phục vụ trực tiếp cho bước đóng dấu thời gian hậu chốt khi phát hành chứng chỉ (`FN-G16-03`) và hiển thị trạng thái dấu thời gian trên cổng hồ sơ điện tử (`FN-G13-02`, `FN-G13-03`).

**p. Kỹ thuật triển khai**

Chức năng sử dụng cơ chế tạo tiến trình con qua ống dẫn nhị phân trực tiếp tới công cụ dòng lệnh OpenSSL bằng tham số mảng tách biệt (loại bỏ nguy cơ chèn lệnh shell), kết hợp thư viện HTTP ép dùng HTTPS kèm xác minh chứng chỉ máy chủ. Khả năng chịu tải đồng thời được bảo vệ thông qua cơ chế khóa cố vấn phiên cơ sở dữ liệu và khối xử lý giải phóng khóa an toàn.

**q. Ý nghĩa thực tiễn**

Đáp ứng yêu cầu kiểm toán pháp lý học thuật rằng văn bằng, chứng nhận hoặc báo cáo đã được chốt tại thời điểm xác thực bởi một tổ chức cấp dấu thời gian độc lập bên ngoài nhà trường, không thể bị chỉnh sửa lùi ngày trong cơ sở dữ liệu nội bộ.

**r. Trạng thái triển khai**

`Đã triển khai nhưng còn hạn chế`

Lớp ứng dụng mục tiêu V1, nhà cung cấp OpenSSL RFC 3161 không shell, lớp truyền tải HTTPS, kho lưu trữ có khóa cố vấn chống tranh chấp đồng thời và dịch vụ tích hợp hậu chốt đã được cài đặt đầy đủ và vượt qua kiểm thử tích hợp cục bộ (`4/4` PASS). Tuy nhiên, khi chạy kiểm thử thực tế trên container Docker, ba kịch bản kiểm chứng cài đặt CSDL, xử lý đồng thời đa tiến trình và worker nền đều thất bại ở tầng kết nối/lưu trữ CSDL (do tham chiếu tên máy chủ/tài khoản cố định chưa đồng bộ môi trường container và lỗi truy vấn ghi bản ghi TSA ở worker), đồng thời chứng thực thực tế với máy chủ TSA bên ngoài phụ thuộc cấu hình môi trường bên ngoài (với chứng thư gốc mặc định cần kiểm soát để không trỏ nhầm tệp mẫu kiểm thử và lớp dịch vụ TSA cũ còn khóa dự phòng mặc định).

**s. Bằng chứng mã nguồn**

- Lớp ứng dụng & hạ tầng mới: `src/modules/Trust/Application/TimestampCredential.php`, `src/modules/Trust/Application/FinalizeTrustIssuanceService.php`, `src/modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php` (dùng `proc_open`), `src/modules/Trust/Infrastructure/Timestamp/CurlRfc3161Transport.php`, `src/modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php` (khóa `GET_LOCK` với khóa `'st:tr02i:...'`).
- Cầu nối & bộ điều hợp (có mặc định đường dẫn fixture): `src/modules/Trust/Presentation/TrustBridge.php` (dòng 181 mặc định `src/tests/fixtures/freetsa/cacert.pem`), `src/modules/Trust/Infrastructure/Integration/PostFinalizationTrustAdapter.php` (dòng 49).
- Thành phần kế thừa & điểm cuối bị chặn HTTP: `src/services/TSAProvider.php` (dòng 26 fallback mặc định và `UNVERIFIED_TSA_RESPONSE`), `src/api/ip/certify_tsa.php` (dòng 2–5 chặn non-CLI).
- Kiểm thử xác minh trong container: `src/tests/test_tr02i_application_integration.php` (4/4 PASS) và bộ nền tảng RFC 3161 trong `run_all.php`; ngược lại `src/tests/test_tr02i_concurrency.php`, `src/tests/test_tr02i_setup.php` (lỗi phân giải máy chủ `smart_mysql`), `src/tests/test_tr02i_worker.php` (lỗi tại `SqlTsaRecordRepository->saveRecord()`) cùng đều thất bại (`exit 255`) trong container chuẩn.

---

### 8.3. Phát hành, kích hoạt và quản trị vòng đời chứng chỉ học thuật số

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-03`
- Các chức năng con:
  - `FN-G16-03.1`: Đánh giá điều kiện tốt nghiệp và xác nhận chuyển trạng thái chuẩn bị cấp chứng chỉ
  - `FN-G16-03.2`: Chốt ảnh chụp chính tắc đã ký Ed25519, gán mã xác minh công khai 64 hex và kích hoạt công bố (`ISSUED` -> `ACTIVE`)
  - `FN-G16-03.3`: Giao diện quản trị viên thao tác vòng đời chứng chỉ và kích hoạt tác vụ neo chuỗi khối

**b. Mô tả chức năng**

Chức năng quản trị toàn bộ chu trình cấp phát chứng chỉ học thuật số cho từng hồ sơ đăng ký khóa luận hoặc thực tập đã hoàn tất. Ở tầng dữ liệu và miền, quy trình khóa chặt bản ghi trong giao dịch cơ sở dữ liệu (`FOR UPDATE`), kiểm tra toàn diện điều kiện đủ học vụ, đóng gói ảnh chụp chính tắc phiên bản chuẩn hóa, ký Ed25519 và xác minh lại chữ ký trước khi lưu trạng thái đã phát hành (`ISSUED`) hoặc kích hoạt công khai (`ACTIVE`). Giao diện quản trị viên cho phép thực hiện các bước xác nhận, phát hành, kích hoạt và kích hoạt thao tác neo lô chứng chỉ.

**c. Mục đích**

- Đảm bảo tính nghiêm ngặt hành chính học vụ: không chứng chỉ nào được phát hành nếu chưa hoàn thành chốt điểm, duyệt bài nộp cuối, hoàn tất hậu bảo vệ và xử lý hết phúc khảo.
- Bảo vệ tính toàn vẹn của chứng chỉ bằng ràng buộc tầng cơ sở dữ liệu (CHECK constraints) kết hợp chữ ký mật mã Ed25519 và dấu vết kiểm toán đầy đủ.

**d. Tác nhân tham gia**

- Tác nhân chính: Quản trị viên học vụ, Trưởng khoa, Thư ký khoa (thực hiện xác nhận tốt nghiệp, phát hành và kích hoạt chứng chỉ).
- Tác nhân phụ: Hệ thống ký số (`FN-G16-01`), Hệ thống dấu thời gian (`FN-G16-02`), Bộ neo cây Merkle (`FN-G16-04`).

**e. Điều kiện trước**

- Tác nhân thao tác chuyển đổi trạng thái chứng chỉ phải thuộc nhóm vai trò học vụ được ủy quyền (`admin`, `dean` hoặc `secretary`).
- Thao tác thay đổi trên giao diện quản trị phải gửi qua phương thức POST kèm mã CSRF hợp lệ.
- Để chuyển tới bước phát hành và kích hoạt, đăng ký mục tiêu phải thỏa mãn toàn bộ điều kiện đủ tốt nghiệp và không có khiếu nại điểm đang chờ duyệt.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã hồ sơ đăng ký và mã tác nhân | Số nguyên dương | Có | Biểu mẫu quản trị & phiên đăng nhập | Vai trò phải là `admin`, `dean`, hoặc `secretary` | Xác định hồ sơ sinh viên được xử lý và người chịu trách nhiệm |
| Hành động chuyển trạng thái | Chuỗi lệnh | Có | Thao tác trên cổng quản trị | Thuộc tập hành động hợp lệ: tạo bản dựng, xác nhận tốt nghiệp, phát hành, kích hoạt hoặc neo lô | Điều hướng chuyển nấc vòng đời chứng chỉ |
| Mã bảo mật CSRF | Chuỗi ký tự | Có | Biểu mẫu POST quản trị | Khớp mã phiên hiện hành | Chống tấn công phát hành chứng chỉ giả mạo |
| Dữ liệu tổng hợp kết quả học tập đã chốt | Cấu trúc dữ liệu học vụ | Có (khi phát hành) | Truy vấn khóa dòng trong giao dịch | Điểm đã chốt >= 5.0, đã hoàn tất hậu bảo vệ, không có phúc khảo chờ | Nguồn dựng ảnh chụp JSON chính tắc của chứng chỉ |

**g. Quy trình nghiệp vụ**

1. Cán bộ quản lý học vụ truy cập cổng quản trị chứng chỉ số. Khi tải trang danh sách, giao diện hiển thị bảng chứng chỉ và đồng thời gọi kiểm tra xác thực lại từng chứng chỉ đang ở trạng thái đã phát hành hoặc đã kích hoạt.
2. Khi cán bộ nhấn thao tác xây dựng (`BUILDING`) hoặc xác nhận tốt nghiệp (`GRADUATION_CONFIRMED`): kho lưu trữ mở giao dịch, khóa dòng trên bảng đăng ký và bảng chứng chỉ (`FOR UPDATE`), đối chiếu điều kiện đủ, ghi nhận người xác nhận, thời điểm xác nhận và lưu nhật ký kiểm toán.
3. Khi cán bộ nhấn phát hành (`ISSUED`): hệ thống tổng hợp ảnh chụp chứng chỉ theo cấu trúc chuẩn hóa, chuẩn hóa RFC 8785, ký số bằng bộ ký Ed25519 (`FN-G16-01`), xác minh ngược lại chữ ký ngay trong giao dịch, sinh mã xác minh công khai duy nhất dài 64 ký tự hex và ghi đầy đủ vào bảng chứng chỉ (chịu ràng buộc CHECK bắt buộc có đủ ảnh chụp, mã băm, chữ ký, thông tin xác nhận và phát hành).
4. Khi cán bộ nhấn kích hoạt (`ACTIVE`): ghi nhận người kích hoạt và thời điểm kích hoạt (mở quyền tra cứu cho cổng xác thực công khai), đồng thời kích hoạt quy trình hậu chốt đóng dấu thời gian RFC 3161 nếu có cấu hình.
5. Khi quản trị viên nhấn nút neo lô chuỗi khối trên trang quản trị web hiện tại: trang web gọi thực thi tiến trình dòng lệnh bên ngoài đồng bộ ngay trong luồng HTTP POST và tìm đọc tệp biên nhận trong thư mục bằng chứng.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Quản trị viên / Trưởng khoa / Thư ký | Mở cổng quản trị chứng chỉ số | Tải danh sách hồ sơ và kiểm tra trạng thái xác thực các chứng chỉ đã phát hành |
| 2 | Cán bộ quản lý | Chọn xây dựng và xác nhận điều kiện tốt nghiệp cho hồ sơ | Khóa dòng CSDL, xác nhận đủ điều kiện (không nợ phúc khảo, điểm >= 5.0) và chuyển trạng thái `GRADUATION_CONFIRMED` |
| 3 | Hệ thống phát hành | Tạo ảnh chụp chuẩn hóa, chuẩn RFC 8785 và ký bằng khóa Ed25519 | Xác minh lại chữ ký ngay trước khi ghi nhận trạng thái `ISSUED` kèm mã công khai 64 hex |
| 4 | Cán bộ quản lý | Kích hoạt công bố chứng chỉ | Chuyển trạng thái sang `ACTIVE`, ghi dấu người kích hoạt và log kiểm toán |
| 5 | Quản trị viên (nếu bấm neo trên web) | Gửi lệnh neo lô chứng chỉ trên giao diện web | Trang web hiện tại thực thi lệnh shell đồng bộ gọi tập lệnh neo chuỗi khối CLI |

**i. Luồng thay thế**

- **Neo lô chứng chỉ qua dòng lệnh CLI chuyên dụng (khuyến nghị kiến trúc)**: Vận hành viên hoặc tác vụ lập lịch chạy trực tiếp tập lệnh CLI neo lô tách rời khỏi luồng HTTP web để tránh nghẽn trình duyệt và tuân thủ quy tắc bảo mật chỉ cho phép CLI neo chuỗi khối.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Vi phạm điều kiện đủ học vụ hoặc còn đơn phúc khảo chờ xử lý**: Giao dịch từ chối chuyển trạng thái sang xác nhận/phát hành và ném ngoại lệ nêu rõ điều kiện thiếu.
- **Lỗ hổng kiến trúc thực thi lệnh shell đồng bộ từ HTTP POST trên cổng quản trị**: Trang quản trị chứng chỉ hiện tại vẫn gọi lệnh thực thi tiến trình hệ điều hành trực tiếp từ yêu cầu POST HTTP (vượt rào cơ chế chỉ cho phép CLI kiểm soát neo lô) và dùng tìm kiếm tệp theo mẫu đại diện dễ gặp tranh chấp đồng thời.
- **Nghẽn cổ chai vòng lặp kiểm chứng đồng bộ khi tải trang**: Trang quản trị thực hiện vòng lặp kiểm chứng lại cho toàn bộ chứng chỉ đã phát hành/kích hoạt ngay khi render trang web.
- **Tồn tại song hành ba lớp phát hành chứng chỉ khác nhau**: Bên cạnh kho chứng chỉ chuẩn của hồ sơ và dịch vụ hoàn tất tin cậy mới, hệ thống vẫn còn tồn tại lớp dịch vụ phát hành chứng chỉ cũ hơn có chứa khóa dự phòng phát triển.

*Ngoại lệ đề xuất:*

- Gỡ bỏ hoàn toàn lệnh gọi tiến trình shell đồng bộ khỏi cổng web quản trị, thay bằng hàng đợi công việc nền hoặc chạy thuần qua công cụ dòng lệnh độc lập.

**k. Quy tắc nghiệp vụ**

- `BR-G16-06`: Ràng buộc bất biến tầng cơ sở dữ liệu – không bản ghi chứng chỉ nào được phép ở trạng thái `ISSUED` nếu thiếu ảnh chụp, mã băm ảnh chụp, chữ ký số, mã xác minh công khai, người/thời gian xác nhận và phát hành; không bản ghi nào được ở trạng thái `ACTIVE` nếu thiếu người và thời điểm kích hoạt.
- `BR-G16-07`: Khóa giao dịch chống tranh chấp – mọi bước chuyển đổi vòng đời chứng chỉ phải thực hiện dưới khóa bi quan mức dòng trong giao dịch và ghi nhật ký kiểm toán đầy đủ.
- `BR-G16-08`: Quy tắc tách biệt luồng web và thực thi neo chuỗi khối – thao tác ký giao dịch và phát sóng lên chuỗi khối không được thực hiện đồng bộ từ HTTP request của người dùng. **Trạng thái thực tế trên mã nguồn**: VI PHẠM tại trang quản trị chứng chỉ số do vẫn gọi thực thi lệnh shell đồng bộ trong xử lý POST.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Trang quản trị vẫn gọi lệnh thực thi shell đồng bộ qua HTTP POST để neo chuỗi khối và tra cứu tệp lô theo mẫu đại diện tiềm ẩn tranh chấp đồng thời; (2) Vòng lặp kiểm chứng chứng chỉ chạy đồng bộ trên trang quản trị mỗi lần tải; (3) Tồn tại đồng thời ba lớp dịch vụ quản lý chứng chỉ có độ trưởng thành và cấu hình khóa khác nhau.

**l. Dữ liệu đầu ra**

- Bản ghi chứng chỉ số hoàn chỉnh ở trạng thái `ISSUED` / `ACTIVE` kèm mã xác minh công khai 64 ký tự hex, ảnh chụp JSON và chữ ký Ed25519.
- Bản ghi nhật ký kiểm toán tương ứng với từng bước chuyển đổi trạng thái.

**m. Điều kiện sau**

- **Khi thành công**: Chứng chỉ sẵn sàng cho sinh viên theo dõi (`FN-G13-03`) và hợp lệ để đưa vào lô neo cây Merkle (`FN-G16-04`) cũng như tra cứu qua cổng xác thực công khai (`FN-G16-05`).
- **Khi thất bại**: Giao dịch cơ sở dữ liệu rollback hoàn toàn, không tạo chứng chỉ nửa vời vi phạm ràng buộc toàn vẹn.

**n. Dữ liệu liên quan**

- `academic_credentials` (PK: `id`; FK: `registration_id` -> `registrations.id`, `confirmed_by`/`issued_by`/`activated_by` -> `users.id`; duy nhất: `(registration_id, version)` và `verification_id`; các ràng buộc `chk_credential_issuance`, `chk_credential_active`, `chk_credential_version`).
- `registrations`, `topics`, `grades`, `grade_appeals`, `enterprise_internships`: các bảng tham gia khóa dòng và thẩm định điều kiện tốt nghiệp.
- `audit_logs` (PK: `id`; FK: `user_id`): ghi vết hành động chuyển trạng thái chứng chỉ.

**o. Mối liên hệ với các chức năng khác**

- Chia sẻ trực tiếp dữ liệu và chính sách vòng đời với cổng chứng nhận của sinh viên (`FN-G13-03`) và cổng hiển thị E-Profile (`FN-G13-02`).
- Khai thác chuẩn hóa và ký số từ `FN-G16-01`, dấu thời gian từ `FN-G16-02`, và cấp đầu vào dữ liệu đã chốt cho quy trình neo Merkle (`FN-G16-04`) và cổng xác thực công khai (`FN-G16-05`).

**p. Kỹ thuật triển khai**

Tầng lưu trữ sử dụng giao dịch ACID với cơ chế khóa bi quan mức dòng trên cả bảng đăng ký lẫn bảng chứng chỉ, kết hợp các ràng buộc kiểm tra trực tiếp trong hệ quản trị cơ sở dữ liệu để bảo đảm tính bất biến dữ liệu ở mức sâu nhất. Tuy nhiên tầng trình bày quản trị viên vẫn còn sử dụng lời gọi tiến trình hệ điều hành đồng bộ từ giao diện web thay vì đẩy việc sang hàng đợi tác vụ nền.

**q. Ý nghĩa thực tiễn**

Số hóa hoàn toàn quy trình xét duyệt, phát hành và công bố chứng nhận hoàn tất tốt nghiệp với chữ ký mật mã chặt chẽ, giảm rủi ro sai sót hành chính và ngăn chặn tuyệt đối việc phát hành chứng nhận cho sinh viên chưa hoàn thành nghĩa vụ học vụ.

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Vòng đời năm trạng thái chứng chỉ, ràng buộc toàn vẹn tầng cơ sở dữ liệu, cơ chế ký và tự kiểm tra Ed25519 cùng giao diện quản trị viên đã hoạt động và có kiểm thử xác minh. Tuy nhiên chức năng vẫn mang hạn chế kiến trúc quan trọng đã kiểm chứng trong mã nguồn: trang quản trị viên vẫn thực thi `shell_exec` đồng bộ từ HTTP POST để chạy tập lệnh neo chuỗi khối (lách rào chắn CLI-only và có nguy cơ race condition qua tìm kiếm tệp lô), thực hiện vòng lặp kiểm chứng đồng bộ khi tải trang và còn tồn tại chồng chéo ba lớp quản trị chứng chỉ song song.

**s. Bằng chứng mã nguồn**

- Giao diện quản trị (có `shell_exec` & vòng lặp kiểm chứng): `src/admin/academic-credentials.php` (dòng 57–91 gọi `shell_exec('php ... --operation=anchor ...')` và `glob()`; dòng 238–249 gọi vòng lặp `TrustBridge::verifyIssuedCredential()`).
- Kho lưu trữ & chính sách vòng đời: `src/modules/Profile/Infrastructure/SqlAcademicCredentialRepository.php`, `src/modules/Profile/Domain/CredentialLifecyclePolicy.php`, `src/modules/Profile/Presentation/AcademicCredentialBridge.php`.
- Dịch vụ phát hành song hành & cầu nối: `src/modules/Trust/Presentation/TrustBridge.php`, `src/modules/Trust/Application/FinalizeTrustIssuanceService.php`, `src/modules/Trust/Application/CredentialIssuanceService.php` (lớp cũ).
- Kiểm thử xác minh: `src/tests/test_tr01_credential_foundation.php`, `src/tests/test_tr04_anchor_flow.php`.

---

### 8.4. Gộp lô cây nhị phân Merkle và neo gốc bằng chứng lên mạng EVM (Ganache / Ethereum Sepolia)

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-04`
- Các chức năng con:
  - `FN-G16-04.1`: Xây dựng cây nhị phân Merkle SHA-256 tương thích hợp đồng thông minh (không tiền tố miền)
  - `FN-G16-04.2`: Đóng gói lô 1–5 bằng chứng sự kiện ẩn danh (Zero-PII URN HMAC-SHA256) và kiểm tra tiền điều kiện
  - `FN-G16-04.3`: Neo gốc Merkle lên hợp đồng thông minh `AcademicAnchor` trên EVM cục bộ (Ganache) và mạng thử nghiệm Ethereum Sepolia

**b. Mô tả chức năng**

Chức năng gom từ 1 đến 5 sự kiện chứng chỉ học thuật đã phát hành thành một lô (batch), chuyển đổi mỗi sự kiện thành một nút lá ẩn danh hoàn toàn không chứa thông tin định danh cá nhân (bằng URN ẩn danh sinh từ HMAC-SHA256 kết hợp mã băm ảnh chụp chuẩn RFC 8785), dựng cây nhị phân Merkle SHA-256 để rút gọn thành một giá trị gốc 32 byte duy nhất (`merkle_root`), và gửi giao dịch từ môi trường dòng lệnh CLI lên hợp đồng thông minh trên chuỗi khối tương thích EVM (mạng cục bộ Ganache phục vụ kiểm thử hoặc mạng thử nghiệm công khai Ethereum Sepolia), sau đó lưu bằng chứng biên nhận giao dịch bên ngoài thư mục gốc web.

**c. Mục đích**

- Neo cố định bằng chứng toàn vẹn của nhiều chứng chỉ học thuật lên sổ cái phân tán bất biến với chi phí giao dịch (gas) thấp nhờ gộp lô Merkle.
- Tuyệt đối không đưa PII hoặc nội dung hồ sơ sinh viên lên chuỗi khối công khai, đảm bảo tuân thủ quyền riêng tư và quy định bảo vệ dữ liệu cá nhân.

**d. Tác nhân tham gia**

- Tác nhân chính: Vận hành viên hệ thống / Tập lệnh dòng lệnh CLI neo bằng chứng.
- Tác nhân phụ: Mạng chuỗi khối EVM (Ganache hoặc Ethereum Sepolia), Hệ thống tệp lưu biên nhận neo (ngoài webroot), Kho dữ liệu chứng chỉ đã phát hành (`FN-G16-03`).

**e. Điều kiện trước**

- Chứng chỉ đưa vào lô phải là sự kiện học thuật đã được phát hành/kích hoạt hợp lệ; số lượng mỗi lô từ 1 đến 5 mục không trùng lặp.
- Thao tác phát sóng giao dịch lên chuỗi khối Sepolia chỉ được phép chạy trong môi trường dòng lệnh CLI, có khóa riêng ví tài trợ gas được cấu hình an toàn ở tầng công cụ ví điện tử (`[REDACTED]`), và nút RPC Sepolia kết nối được tới hợp đồng đã triển khai.
- Thư mục lưu tệp bằng chứng biên nhận và khóa lô phải nằm hoàn toàn bên ngoài thư mục gốc web.

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Tập mã chứng chỉ/sự kiện đã chốt | Danh sách 1..5 mã | Có | Kho chứng chỉ đã phát hành | Tối thiểu 1, tối đa 5 mục duy nhất; đều phải ở trạng thái đã chốt/phát hành | Danh sách các lá được gộp vào một lô Merkle |
| Định danh lô neo | Chuỗi duy nhất | Có | Sinh từ lệnh CLI | Không trùng với lô đã neo trước đó | Mã nhận diện lô lưu trên sự kiện hợp đồng thông minh và tên tệp bằng chứng |
| Khóa bí mật ẩn danh URN và khóa ký ví EVM | Chuỗi bí mật | Có | Biến môi trường bảo mật (`[REDACTED]`) | Nghiêm cấm xuất hiện trong tệp lô JSON đầu vào hoặc đầu ra | Sinh URN không chứa PII cho lá Merkle và ký giao dịch gửi mạng EVM |
| Địa chỉ hợp đồng & cấu hình RPC | Địa chỉ Hex & URL HTTPS | Có | Biến môi trường mạng tin cậy | Phải khớp mã mạng mục tiêu (Ganache 1337 hoặc Sepolia 11155111) | Chỉ định hợp đồng thông minh `AcademicAnchor` nhận gốc Merkle |

**g. Quy trình nghiệp vụ**

1. Chạy lệnh kiểm tra tiền điều kiện (preflight) xác nhận kết nối RPC, mã mạng, hợp đồng đã triển khai và tệp bằng chứng ngoài thư mục gốc web.
2. Đọc từ 1 đến 5 chứng chỉ đã phát hành; với mỗi chứng chỉ, tạo tham chiếu URN ẩn danh bằng HMAC-SHA256 (không chứa họ tên, MSSV hay mã đăng ký thô), kết hợp mã băm ảnh chụp chuẩn RFC 8785 để tạo dữ liệu lá và băm SHA-256 tạo thành nút lá của cây Merkle.
3. Xây dựng cây nhị phân Merkle: nếu số nút ở một tầng lẻ, nhân bản nút cuối; nối ghép hai nút con 32 byte trực tiếp và băm SHA-256 (không dùng tiền tố miền để khớp hoàn toàn logic xác minh bằng chứng trong hợp đồng thông minh) cho tới khi thu được gốc Merkle duy nhất và đường dẫn bằng chứng cho từng lá.
4. Kiểm tra ngữ cảnh thực thi bắt buộc là dòng lệnh CLI, kiểm tra tệp lô không chứa khóa bí mật hay giao dịch thô, và giữ khóa độc quyền trên thư mục bằng chứng ngoài thư mục web.
5. Gọi công cụ máy khách EVM (nền tảng Node kết hợp thư viện ethers) ký và gửi giao dịch neo gốc tới hợp đồng thông minh (thuộc quyền riêng của chủ sở hữu hợp đồng), chờ biên nhận xác nhận khối.
6. Đối chiếu toàn vẹn biên nhận: xác nhận mã mạng (11155111 cho Sepolia hoặc 1337 cho Ganache), trạng thái biên nhận thành công, khớp gốc Merkle, khớp mã lô và tồn tại sự kiện nhật ký trên hợp đồng (`MEASURED_REAL_SEPOLIA`), rồi ghi tệp bằng chứng biên nhận với quyền tệp hạn chế (`0600`).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Tập lệnh CLI / Công cụ vận hành | Chọn 1..5 chứng chỉ đã phát hành và khởi tạo lô | Sinh URN ẩn danh (Zero-PII) và chuẩn bị dữ liệu lá |
| 2 | Bộ dựng cây Merkle | Xây dựng cây nhị phân SHA-256 tương thích Solidity | Xuất gốc Merkle, chỉ số lá và đường dẫn chứng minh từng lá |
| 3 | Bộ kiểm soát bảo mật neo | Xác minh môi trường CLI, khóa độc quyền kho bằng chứng và lọc khóa bí mật | Cho phép chuyển tiếp yêu cầu neo sang bộ điều hợp EVM |
| 4 | Công cụ EVM & Hợp đồng thông minh | Gửi giao dịch neo gốc lên hợp đồng neo bằng chứng | Lưu cặp ánh xạ gốc và mã lô trên chuỗi khối, phát sự kiện neo thành công |
| 5 | Bộ xác minh biên nhận | Đối soát mã mạng, trạng thái biên nhận = 1, khớp gốc, khớp mã lô và sự kiện | Ghi tệp bằng chứng biên nhận ra ngoài thư mục web với quyền tệp `0600` |
| 6 | Hệ thống kiểm chứng | Đọc lại bằng chứng khi cần xác nhận chứng chỉ | Trả trạng thái đã xác minh trên chuỗi khối kèm thông tin giao dịch và số khối |

**i. Luồng thay thế**

- **Chạy kiểm chứng trên EVM cục bộ (Ganache, mã mạng 1337)**: Cho phép triển khai hợp đồng (đo được 604.966 gas) và thực hiện neo gốc (115.898 gas) hoàn toàn cục bộ khi kiểm thử hồi quy không cần tốn chi phí mạng thử nghiệm công khai.
- **Dựng cây Merkle cục bộ không phát sóng**: Tập lệnh dựng cây cục bộ giúp kiểm tra tính toán đường dẫn Merkle và xác minh toán học ngoại tuyến trước khi phát sóng thật.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Phát hiện dữ liệu nhạy cảm (`private_key`, `raw_transaction`, `rpc_url`) trong tệp lô**: Bộ điều hợp từ chối neo ngay để chống rò rỉ bí mật cấu hình.
- **Số lượng sự kiện ngoài khoảng 1..5 hoặc chưa chốt**: Dịch vụ gộp lô từ chối xử lý.
- **Sự tồn tại của lớp bọc PHP phụ trợ có biên nhận dự phòng mẫu**: Trong thư mục công cụ chuỗi khối, bên cạnh máy khách ethers thực tế, tồn tại tệp kịch bản PHP trung gian chứa sẵn địa chỉ hợp đồng và một biên nhận mẫu dự phòng (số khối 12082220) nếu chạy không chỉ định tệp nhật ký giao dịch thật.

*Ngoại lệ đề xuất:*

- Gỡ bỏ hoàn toàn nhánh trả về biên nhận mẫu dự phòng trong tệp kịch bản PHP trung gian của thư mục công cụ chuỗi khối để loại bỏ mọi rủi ro nhầm lẫn giữa giao dịch mô phỏng với giao dịch thật trên Sepolia.

**k. Quy tắc nghiệp vụ**

- `BR-G16-09`: Nguyên tắc Zero-PII trên chuỗi khối – tuyệt đối không ghi tên, mã sinh viên, điểm số hay dữ liệu đọc được về con người lên chuỗi khối; ngay cả định danh tham chiếu lá cũng phải qua băm HMAC ẩn danh.
- `BR-G16-10`: Đồng nhất thuật toán Merkle giữa PHP và Solidity – không thêm byte tiền tố miền khi băm nút trong/lá và nhân bản nút lẻ ở cuối tầng để kết quả băm tại hợp đồng thông minh khớp tuyệt đối.
- `BR-G16-11`: Quy mô lô kiểm soát và điều kiện xác minh đa yếu tố – giới hạn 1..5 sự kiện mỗi lô và chỉ công nhận neo Sepolia thành công khi khớp đồng thời 5 tiêu chí (mã mạng 11155111, trạng thái biên nhận = 1, khớp gốc Merkle, khớp mã lô và xác minh sự kiện phát ra từ hợp đồng).
- *Khoảng trống / chưa nhất quán trong mã nguồn*: Trong thư mục công cụ hỗ trợ neo chuỗi khối còn tồn tại một tệp trung gian PHP có khả năng rơi về biên nhận mẫu tĩnh nếu thiếu tệp nhật ký giao dịch thật, tuy nhiên luồng sản phẩm và kiểm thử chính sử dụng trực tiếp công cụ máy khách ethers kết nối mạng thật.

**l. Dữ liệu đầu ra**

- Cây nhị phân Merkle hoàn chỉnh gồm gốc Merkle 64 ký tự hex, danh sách lá ẩn danh và đường dẫn bằng chứng (`MerkleProof`) cho từng sự kiện.
- Biên nhận giao dịch EVM gồm mã băm giao dịch (`tx_hash`), số khối, địa chỉ hợp đồng thông minh, mã mạng, lượng gas tiêu thụ và trạng thái xác minh thực tế.

**m. Điều kiện sau**

- **Khi thành công**: Gốc Merkle được ghi bất biến trên sổ cái hợp đồng `AcademicAnchor` (địa chỉ đã xác minh thực tế trên Sepolia: `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`), tệp biên nhận được lưu an toàn ngoài thư mục gốc web.
- **Khi thất bại**: Mở khóa tệp kho bằng chứng sạch sẽ và trả trạng thái chưa neo hoặc chuỗi khối không khả dụng mà không tạo xác nhận giả.

**n. Dữ liệu liên quan**

- `academic_credentials` (PK: `id`; FK: `registration_id`): nguồn sự kiện chứng chỉ đã phát hành/kích hoạt cung cấp `verification_id` và `snapshot_hash`.
- Hợp đồng thông minh trên chuỗi khối EVM (trạng thái `anchors[root]`, `batchRoots[batchId]`, sự kiện `RootAnchored`).
- Tệp bằng chứng JSON lưu bên ngoài cơ sở dữ liệu và thư mục web (khóa đồng thời bằng tệp khóa chuyên dụng).

**o. Mối liên hệ với các chức năng khác**

- Lấy chứng chỉ đã chốt từ `FN-G16-03` và chữ ký/chuẩn hóa từ `FN-G16-01`.
- Cung cấp gốc Merkle, đường dẫn nhánh và biên nhận giao dịch cho cổng kiểm chứng công khai Portable Proof (`FN-G16-05`) và hiển thị trạng thái neo trên E-Profile (`FN-G13-02`, `FN-G13-03`).

**p. Kỹ thuật triển khai**

Kiến trúc phân tách ranh giới PHP (xây dựng cây Merkle, kiểm tra lô không PII và đối soát biên nhận) với tiến trình nền tảng Node/ethers chuyên trách ký và phát sóng giao dịch EVM (Ganache và Ethereum Sepolia). Cây nhị phân Merkle dùng hàm băm SHA-256 thuần không tiền tố tương thích trực tiếp với hàm kiểm chứng bằng chứng viết bằng Solidity phiên bản 0.8 của hợp đồng thông minh neo gốc. Kho lưu trữ biên nhận sử dụng khóa tệp độc quyền và phân quyền hạn chế (`0600`) ngoài thư mục web.

**q. Ý nghĩa thực tiễn**

Cho phép nhà trường công chứng bất biến hàng loạt bằng chứng hoàn tất học thuật lên mạng chuỗi khối công khai Ethereum Sepolia với chi phí tối thiểu và quyền riêng tư tuyệt đối, tạo nền tảng tin cậy vượt ra ngoài biên giới cơ sở dữ liệu nội bộ của nhà trường.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Cây Merkle tương thích Solidity, hợp đồng `AcademicAnchor`, bộ điều hợp Ganache (chain 1337) và bộ điều hợp Ethereum Sepolia (chain 11155111) cùng quy trình neo thực tế (đã triển khai và xác nhận giao dịch thật trên Sepolia tại hợp đồng `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da` cho chứng chỉ kiểm chứng thực tế) đã hoàn chỉnh và được chứng minh qua hàng loạt bộ kiểm thử thực nghiệm. Chỉ tồn tại lưu ý nhỏ về một tệp wrapper PHP trung gian trong thư mục công cụ cần dọn bỏ nhánh biên nhận dự phòng mẫu.

**s. Bằng chứng mã nguồn**

- Mô hình & ứng dụng Merkle/Neo: `src/modules/Trust/Domain/Model/MerkleTree.php`, `src/modules/Trust/Domain/Model/MerkleProof.php`, `src/modules/Trust/Domain/Model/FinalizedAcademicFact.php`, `src/modules/Trust/Application/MerkleBatchService.php`, `src/modules/Trust/Application/AnchorFinalizedFacts.php`.
- Hạ tầng EVM & Kho biên nhận: `src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol` (Solidity `^0.8.20`, `anchors[root]`, `batchRoots[batchId]`, `onlyOwner`, `anchorRoot`, `verifyProof`), `src/modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php`, `src/modules/Trust/Infrastructure/Blockchain/SepoliaBlockchainAdapter.php` (`PHP_SAPI === 'cli'`), `src/modules/Trust/Infrastructure/Blockchain/NodeSepoliaClient.php`, `src/modules/Trust/Infrastructure/Persistence/FileAnchorEvidenceRepository.php`, `src/modules/Trust/Infrastructure/Persistence/SqlIssuedAcademicCredentialFactReader.php`.
- Tập lệnh CLI & công cụ EVM: `src/scripts/trust/anchor_finalized.php`, `src/scripts/trust/build_local_merkle.php`, `src/scripts/trust/sepolia_preflight.php`, `tools/trust/chain-client.cjs`, `tools/trust/chain-runner.php` (chứa nhánh fallback biên nhận mẫu khối `12082220`), `tools/trust/chain-runner.sh`, `tools/trust/local-test.cjs`.
- Tài liệu bằng chứng & kiểm thử: `docs/trust/TR04_REAL_EVIDENCE.json`, `docs/trust/REAL_LOCAL_EVM_EVIDENCE.json`, `docs/trust/TRUST_NETWORK_CONFIGURATION.md`, `docs/trust/TRUST_INTEGRATION_CLOSEOUT_05.md`, `src/tests/test_m92_merkle_evm.php`, `src/tests/test_tr03_local_merkle.php`, `src/tests/test_tr04_anchor_flow.php`, `src/tests/test_tr04_preflight.php`, `src/tests/test_onchain_anchoring_flow.php`, `src/tests/test_m93_batch_empirical.php`, `src/tests/test_m93_tamper_empirical.php`, `src/tests/test_m93_trust_benchmarks.php`.

---

### 8.5. Xuất gói bằng chứng di động (Portable Proof V1) và cổng xác thực công khai độc lập qua trình duyệt

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-05`
- Các chức năng con:
  - `FN-G16-05.1`: Cổng xác thực công khai chứng chỉ học thuật theo mã định danh 64 ký tự hex (`ACTIVE`, ẩn PII nhạy cảm)
  - `FN-G16-05.2`: Đóng gói và tải xuống gói bằng chứng di động chuẩn JSON (`SmartThesis-Portable-Proof-V1`) kèm tham số gọi hàm hợp đồng thông minh
  - `FN-G16-05.3`: Tự động kiểm chứng SHA-256 và gốc Merkle ngay trên trình duyệt bằng WebCrypto API và sinh mã QR ngoại tuyến

**b. Mô tả chức năng**

Chức năng tạo ra giao diện xác thực công khai không cần đăng nhập cho nhà tuyển dụng hoặc đơn vị kiểm định khi nhận được mã xác minh 64 ký tự hex hoặc quét mã QR của sinh viên. Cổng xác thực chỉ công bố thông tin chứng nhận của các chứng chỉ đã kích hoạt công khai (`ACTIVE`), ẩn toàn bộ mã định danh nội bộ và dữ liệu cá nhân thừa, trình bày kết quả đối chiếu chữ ký và trạng thái neo Ethereum Sepolia. Đặc biệt, hệ thống hỗ trợ xuất gói bằng chứng di động chuẩn Portable Proof V1 (dưới dạng tệp tải xuống hoặc API JSON) và nhúng trực tiếp bộ kiểm chứng bằng JavaScript WebCrypto API ngay trên trình duyệt để người xem tự tính lại băm SHA-256 của dữ liệu chuẩn hóa và tái lập gốc cây Merkle ngay tại máy khách mà không phải tin mù quáng vào kết quả máy chủ hiển thị.

**c. Mục đích**

- Trao cho bên kiểm định khả năng tự xác minh độc lập toàn vẹn mật mã của chứng chỉ học thuật ngay trong trình duyệt hoặc ngoại tuyến bằng gói bằng chứng di động.
- Thay thế việc tạo mã QR bằng dịch vụ web bên ngoài (làm rò rỉ URL xác thực) bằng thư viện tạo mã QR nội bộ hoàn toàn ngoại tuyến.

**d. Tác nhân tham gia**

- Tác nhân chính: Bên thứ ba công khai / Nhà tuyển dụng / Đơn vị kiểm định (truy cập cổng xác thực và tải gói bằng chứng); Sinh viên (chia sẻ liên kết xác thực và mã QR).
- Tác nhân phụ: Bộ kiểm chứng bằng chứng sự kiện đã chốt, Hệ thống đối soát chuỗi khối (`FN-G16-04`), Trình duyệt web hỗ trợ WebCrypto API.

**e. Điều kiện trước**

- Chứng chỉ mục tiêu phải đạt trạng thái kích hoạt công khai (`ACTIVE`) và có mã xác minh công khai đúng 64 ký tự thập lục phân.
- Không yêu cầu phiên đăng nhập; cổng xác thực thiết lập tiêu đề HTTP `Referrer-Policy: no-referrer` nhằm không làm rò rỉ mã token xác minh qua tiêu đề tham chiếu khi người dùng nhấp liên kết ngoài (như trình duyệt khối Etherscan).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã xác minh công khai (`token`) | Chuỗi Hex 64 ký tự | Có | Tham số URL hoặc quét mã QR | Bắt buộc đúng 64 ký tự hex (`[0-9a-f]{64}`); chỉ truy vấn chứng chỉ `ACTIVE` | Định danh tra cứu công khai một chứng chỉ |
| Chế độ tải/định dạng xuất | Chuỗi lựa chọn | Không | Tham số truy vấn (`download=proof` hoặc `format=json`) | Giá trị xác định; không bắt buộc | Chuyển cổng từ xem HTML sang trả tệp JSON gói bằng chứng di động |
| Dữ liệu gói bằng chứng nhúng trình duyệt | Đối tượng JSON | Tự động | Hệ thống xuất khi render trang xác thực | Chứa `canonical_payload`, `canonical_payload_json`, mảng đường dẫn Merkle và metadata chuỗi khối | Đầu vào cho bộ tính SHA-256 WebCrypto chạy trực tiếp trên trình duyệt |

**g. Quy trình nghiệp vụ**

1. Tiếp nhận yêu cầu HTTP GET tới cổng xác thực công khai kèm mã `token`, thiết lập tiêu đề `Referrer-Policy: no-referrer`.
2. Kiểm tra định dạng 64 ký tự hex; truy vấn chứng chỉ công khai ở trạng thái `ACTIVE` (tuyệt đối không trả dữ liệu nếu chứng chỉ mới ở các trạng thái nội bộ trước `ACTIVE`).
3. Thực hiện xác minh tổng hợp phía máy chủ: kiểm chứng chữ ký chứng chỉ, đối chiếu bằng chứng lô Merkle và xác nhận biên nhận neo trên Ethereum Sepolia.
4. Xây dựng gói bằng chứng di động chuẩn `SmartThesis-Portable-Proof-V1` gồm dữ liệu chứng chỉ chuẩn hóa RFC 8785, thông số cây Merkle (nút lá, đường dẫn nhánh, gốc Merkle, bộ tham số sẵn sàng gọi hàm xác minh trên hợp đồng Solidity) và siêu dữ liệu chuỗi khối (hợp đồng, mạng, mã giao dịch, số khối).
5. Nếu người dùng yêu cầu tải gói hoặc định dạng JSON: phát tệp JSON tải về với phần mở rộng rõ ràng.
6. Nếu hiển thị giao diện web: nhúng gói bằng chứng JSON vào phần tử dữ liệu an toàn trên trang, để tập lệnh trình duyệt sử dụng hàm băm SHA-256 gốc của WebCrypto API trực tiếp băm lại chuỗi chính tắc và từng bước nối băm theo đường dẫn Merkle, so sánh kết quả tính tại trình duyệt với gốc Merkle đã neo trên chuỗi khối và hiển thị kết luận kiểm chứng phía máy khách.
7. Với các biểu mẫu giấy xác nhận, bảng điểm và nhật ký thực tập sinh viên (và thư giới thiệu): bộ sinh mã QR cục bộ tạo ảnh mã QR ngoại tuyến chuẩn SVG/PNG base64 nhúng thẳng vào tài liệu mà không gửi token sang dịch vụ bên thứ ba.

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Bên kiểm định công khai | Mở liên kết chứa mã token 64 ký tự hex hoặc quét mã QR | Thiết lập `Referrer-Policy: no-referrer` và kiểm tra định dạng token 64 hex |
| 2 | Bộ đọc chứng chỉ công khai | Truy vấn duy nhất bản ghi ở trạng thái `ACTIVE` khớp token | Từ chối (404) nếu không tìm thấy hoặc chứng chỉ chưa kích hoạt; loại bỏ PII và ID nội bộ |
| 3 | Bộ xác thực tổng hợp | Kiểm tra chữ ký số, lô Merkle và biên nhận neo Ethereum Sepolia | Tổng hợp trạng thái xác thực máy chủ và gói dữ liệu Portable Proof V1 |
| 4 | Giao diện cổng xác thực | Hiển thị thông tin chứng nhận và nhúng khối JSON gói bằng chứng di động | Cung cấp nút tải JSON gói bằng chứng và mở tham chiếu giao dịch Sepolia |
| 5 | Trình duyệt (WebCrypto JS) | Tự đọc chuỗi chính tắc và đường dẫn Merkle trong gói bằng chứng | Tự tính SHA-256 nút lá và leo cây Merkle ngay trên trình duyệt để đối chiếu khớp gốc đã neo |
| 6 | Hệ thống in tài liệu (khi xuất QR) | Gọi bộ tạo QR cục bộ cho kết quả, chứng nhận, nhật ký hoặc thư giới thiệu | Sinh ảnh mã QR ngoại tuyến không gọi API bên thứ ba |

**i. Luồng thay thế**

- **Tải trực tiếp tệp gói bằng chứng di động (`download=proof`) hoặc gọi API JSON (`format=json`)**: Hệ thống trả về thẳng cấu trúc JSON Portable Proof V1 phục vụ lưu trữ lâu dài, kiểm tra bằng công cụ ngoài hoặc đối chiếu trực tiếp với hàm kiểm chứng bằng chứng của hợp đồng thông minh trên trình duyệt khối.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Token không đủ 64 hex hoặc chứng chỉ chưa kích hoạt (`ACTIVE`)**: Cổng công khai từ chối hiển thị thông tin học vụ với mã trạng thái không tìm thấy hợp lệ.
- **Chứng chỉ đã kích hoạt nhưng chưa có bằng chứng neo Merkle hoặc lỗi đối soát chuỗi khối**: Giao diện công bố trung thực trạng thái chữ ký hợp lệ nhưng chưa neo hoặc lỗi đối soát chuỗi khối thay vì hiển thị giả mạo đã xác minh trên chuỗi khối.
- **Tải thư viện giao diện CSS từ CDN không kèm mã toàn vẹn SRI**: Giao diện HTML của cổng xác thực công khai hiện còn nạp kịch bản Tailwind từ CDN công cộng mà chưa gắn thuộc tính toàn vẹn tài nguyên phụ (`integrity` SRI).

*Ngoại lệ đề xuất:*

- Đưa tài nguyên CSS giao diện cổng xác thực về lưu trữ cục bộ nội bộ (tương tự các trang Dashboard đã được chuẩn hóa) để cổng xác thực công khai hoạt động độc lập hoàn toàn ngay cả trong môi trường mạng cô lập.

**k. Quy tắc nghiệp vụ**

- `BR-G16-12`: Chỉ công bố trạng thái `ACTIVE` – cổng xác thực công khai không bao giờ hiển thị các chứng chỉ đang ở trạng thái nội bộ (`NOT_ELIGIBLE`, `BUILDING`, `GRADUATION_CONFIRMED`, `ISSUED`).
- `BR-G16-13`: Tối thiểu hóa dữ liệu và bảo vệ tiêu đề tham chiếu – không hiển thị mã định danh nội bộ của cơ sở dữ liệu hay dữ liệu cá nhân thừa trên cổng công khai; bắt buộc gắn `Referrer-Policy: no-referrer`.
- `BR-G16-14`: Kiểm chứng không cần tin tưởng mù quáng – người xem phải tải được gói bằng chứng di động chuẩn Portable Proof V1 và tự kiểm chứng toán học băm SHA-256/Merkle trực tiếp tại trình duyệt thông qua WebCrypto API.
- `BR-G16-15`: Sinh mã QR hoàn toàn ngoại tuyến – không gửi token xác thực nội bộ sang API sinh QR của bên thứ ba.

**l. Dữ liệu đầu ra**

- Trang HTML xác thực công khai kèm kết quả đối soát máy chủ và kết quả tự kiểm chứng WebCrypto phía trình duyệt.
- Tệp JSON Portable Proof V1 (`SmartThesis-Portable-Proof-V1`) chứa tải trọng chính tắc, đường dẫn Merkle, tham số gọi hợp đồng Solidity và siêu dữ liệu chuỗi khối.
- Hình ảnh mã QR mã hóa base64 sinh ngoại tuyến cho các trang chứng nhận và giấy giới thiệu.

**m. Điều kiện sau**

- **Khi thành công**: Bên kiểm định xác nhận được tính nguyên vẹn và nguồn gốc chứng chỉ cả từ chữ ký số, bằng chứng toán học trình duyệt và đối chiếu hợp đồng thông minh; không phát sinh thay đổi trong cơ sở dữ liệu.
- **Khi thất bại**: Trả thông báo lỗi sạch sẽ mà không tiết lộ sự tồn tại của chứng chỉ chưa kích hoạt hoặc cấu trúc lỗi nội bộ.

**n. Dữ liệu liên quan**

- `academic_credentials` (PK: `id`; khóa duy nhất `verification_id`): đọc duy nhất bản ghi có `status = 'ACTIVE'` khớp `verification_id` dài 64 ký tự hex.
- `introduction_letters` (PK: `id`; khóa duy nhất `qr_token`): sử dụng kèm dịch vụ tham chiếu xác minh tài liệu và mã QR ngoại tuyến cho giấy giới thiệu thực tập.
- Tệp bằng chứng lô neo Merkle ngoài thư mục web (liên kết theo mã chứng chỉ/sự kiện).

**o. Mối liên hệ với các chức năng khác**

- Tiêu thụ chứng chỉ đã kích hoạt từ `FN-G16-03`, chuẩn hóa RFC 8785 từ `FN-G16-01`, và bằng chứng neo Merkle trên Sepolia từ `FN-G16-04`.
- Được liên kết trực tiếp từ cổng quản lý chứng nhận của sinh viên (`FN-G13-03`).

**p. Kỹ thuật triển khai**

Phía máy chủ cài đặt bộ xuất gói chứng cứ di động tổng hợp dữ liệu chính tắc và tham số mảng 32 byte cho hợp đồng thông minh, gửi tiêu đề bảo mật `Referrer-Policy: no-referrer` và tự động thoát HTML chống XSS. Phía trình duyệt khai thác chuẩn WebCrypto API gốc của trình duyệt để tính SHA-256 trực tiếp trong JavaScript trên cặp nút lá và đường dẫn Merkle mà không cần bất kỳ thư viện mã hóa nặng nề nào. Việc tạo mã QR sử dụng thư viện PHP ngoại tuyến thay thế hoàn toàn API tạo QR qua mạng.

**q. Ý nghĩa thực tiễn**

Đây là điểm sáng nổi bật nhất về minh bạch học thuật: ngay cả khi hệ thống web trường học bảo trì hoặc người kiểm định muốn xác minh ngoại tuyến sau nhiều năm, gói bằng chứng di động Portable Proof V1 kết hợp kiểm chứng WebCrypto và dữ liệu neo trên Sepolia vẫn chứng minh độc lập giá trị thật của chứng chỉ.

**r. Trạng thái triển khai**

**Đã triển khai và có bằng chứng hoạt động**

Cổng xác thực công khai chứng chỉ số, xuất gói Portable Proof V1, bộ kiểm chứng WebCrypto phía trình duyệt, bộ sinh mã QR ngoại tuyến và liên kết từ cổng chứng nhận sinh viên đã được triển khai hoàn chỉnh và kiểm chứng thành công trên chứng chỉ thật đã neo lên Sepolia. Lưu ý cải thiện nhỏ về bảo mật giao diện: trang xác thực công khai hiện còn nhúng thẻ nạp Tailwind từ CDN chưa có thuộc tính SRI và thư mục kiểm thử chưa bao phủ riêng toàn bộ kịch bản JavaScript WebCrypto phía trình duyệt một cách tự động (cần kết hợp kiểm thử trình duyệt Playwright).

**s. Bằng chứng mã nguồn**

- Cổng xác thực công khai & WebCrypto: `src/verify-academic-credential.php` (Portable Proof V1, `?download=proof`, `?format=json`, `Referrer-Policy: no-referrer`, `<script id="portable-proof-data">`, `window.crypto.subtle.digest('SHA-256', ...)`; dòng 64 Tailwind CDN chưa có SRI).
- Lớp ứng dụng, đọc công khai & cầu nối: `src/modules/Trust/Application/VerifyFinalizedFactProof.php` (`exportBundle()`, `SmartThesis-Portable-Proof-V1`), `src/modules/Trust/Presentation/TrustBridge.php` (`verifyPublicCredential()`, `exportPublicPortableProof()`), `src/modules/Trust/Infrastructure/Persistence/SqlPublicCredentialFactReader.php`.
- Mã QR ngoại tuyến & xác minh thư: `src/includes/SimpleQR.php`, `src/services/LocalQRGenerator.php` (`BaconQrCode`), `src/services/DocumentVerificationReference.php`, `src/verify-letter.php`, `src/student/results.php`, `src/student/completion-certificate.php`, `src/student/logbook.php`.
- Kiểm thử xác minh: `src/tests/test_onchain_anchoring_flow.php`, `src/tests/test_tr04_anchor_flow.php`, `src/tests/test_review2_remediation.php`.

---

### 8.6. Sổ cái ghi nhận dấu vân tay bản quyền và chứng nhận sở hữu trí tuệ không mang tính DRM

**a. Mã chức năng**

- Mã chức năng chính: `FN-G16-06`
- Các chức năng con:
  - `FN-G16-06.1`: Ghi nhận dấu vân tay SHA-256 và phong bì chữ ký HMAC vào sổ cái bản quyền bài nộp
  - `FN-G16-06.2`: Kiểm chứng tính toàn vẹn chi tiết đối với tệp nộp và chữ ký trong sổ cái
  - `FN-G16-06.3`: Giao diện chứng nhận quyền tác giả (Proof of Existence) không mang tính DRM cho sinh viên

**b. Mô tả chức năng**

Chức năng ghi nhận bằng chứng tồn tại thời điểm nộp bài (Proof of Existence) cho sản phẩm đồ án, khóa luận hoặc báo cáo của sinh viên bằng cách tính giá trị băm SHA-256 của tệp vật lý khi nộp, ký phong bì xác nhận HMAC-SHA256 nội bộ phiên bản v1 và lưu trữ vào bảng sổ cái bản quyền gắn liền với mã bài nộp. Chức năng khẳng định rõ bản chất **không mang tính quản lý quyền kỹ thuật số (Non-DRM)**: không mã hóa tệp, không khóa sao chép tài liệu và không thay thế đăng ký bản quyền pháp lý nhà nước, mà chỉ cung cấp bằng chứng sở hữu nội bộ phục vụ đối chiếu tranh chấp đạo văn hoặc xác nhận thời điểm nộp bài.

**c. Mục đích**

- Bảo vệ quyền tác giả sơ cấp của sinh viên và giảng viên đối với sản phẩm nghiên cứu, mã nguồn và báo cáo đã nộp trên hệ thống trước nguy cơ bị sao chép hoặc tráo đổi tệp sau khi nộp.
- Cung cấp trang chứng nhận trực quan ghi nhận mã băm SHA-256 và dấu vết chữ ký của bài nộp cho sinh viên chính chủ.

**d. Tác nhân tham gia**

- Tác nhân chính: Sinh viên chính chủ bài nộp (xem chứng nhận bản quyền bài nộp của mình); Hệ thống tiếp nhận bài nộp (kích hoạt đăng ký dấu vân tay vào sổ cái).
- Tác nhân phụ: Hệ thống kiểm tra đạo văn và toàn vẹn nội bộ.

**e. Điều kiện trước**

- Với thao tác đăng ký bản quyền: tồn tại bản ghi bài nộp hợp lệ và tệp tin vật lý tồn tại trên hệ thống tệp để tính băm SHA-256.
- Với giao diện chứng nhận của sinh viên: sinh viên đăng nhập đúng vai trò và là chủ sở hữu bài nộp hoặc đăng ký tương ứng (chặn truy cập chéo IDOR).

**f. Dữ liệu đầu vào**

| Tên dữ liệu | Kiểu dữ liệu | Bắt buộc | Nguồn dữ liệu | Ràng buộc | Ý nghĩa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Mã bài nộp (`submission_id`) | Số nguyên dương | Có | Tham số truy vấn hoặc luồng nộp bài | Phải tồn tại trong bảng bài nộp và thuộc quyền sở hữu của sinh viên khi xem | Xác định sản phẩm nộp bài cần cấp hoặc xem chứng nhận |
| Tệp tin sản phẩm đã nộp | Đường dẫn tệp vật lý | Có (khi đăng ký/kiểm chứng tệp) | Lưu trữ tệp trên máy chủ | Tệp phải đọc được để tính băm SHA-256 | Nguồn tính dấu vân tay mật mã bất biến |
| Khóa bí mật ký phong bì HMAC | Chuỗi bí mật | Có | Biến môi trường hệ thống (`[REDACTED]`) | Hiện mã nguồn còn chuỗi khóa mặc định dự phòng nếu thiếu biến môi trường | Tạo phong bì chữ ký v1 lưu trong sổ cái |

**g. Quy trình nghiệp vụ**

1. Khi sinh viên nộp bài cuối hoặc kích hoạt ghi nhận bản quyền, dịch vụ tính giá trị băm SHA-256 trực tiếp từ nội dung tệp vật lý trên đĩa.
2. Tạo phong bì chữ ký HMAC-SHA256 v1 trên dữ liệu dấu vân tay và thông tin định danh bài nộp, lưu bản ghi mới vào sổ cái bản quyền đồng thời cập nhật mã băm bản quyền lên bản ghi bài nộp.
3. Khi kiểm tra tính toàn vẹn chi tiết: đối chiếu sự tồn tại của tệp vật lý, so khớp SHA-256 thực tế trên đĩa với mã băm lưu trong sổ cái và kiểm tra chữ ký HMAC v1 để kết luận một trong năm trạng thái rõ ràng: hợp lệ hoàn toàn (`VERIFIED`), tệp vật lý không khả dụng (`FILE_UNAVAILABLE`), sai lệch mã băm (`HASH_MISMATCH`), khớp mã băm nhưng chữ ký chưa xác minh (`HASH_MATCH_SIGNATURE_NOT_VERIFIED`) hoặc chữ ký không hợp lệ (`SIGNATURE_INVALID`).
4. Khi sinh viên mở trang chứng nhận sở hữu trí tuệ: xác thực quyền sở hữu bài nộp (ngăn IDOR), hiển thị mã băm SHA-256, thời điểm ghi nhận và thông báo phạm vi rõ ràng rằng chức năng chỉ là bằng chứng tồn tại phi DRM; tại khu vực mã QR xác minh hiển thị trung thực trạng thái chưa hỗ trợ cổng xác minh công khai (`NOT_SUPPORTED`).

**h. Luồng xử lý chính**

| Bước | Tác nhân | Hành động | Phản hồi của hệ thống |
| :--- | :--- | :--- | :--- |
| 1 | Luồng nộp bài / Hệ thống | Gửi bài nộp có tệp vật lý tới dịch vụ bản quyền | Kiểm tra tệp tồn tại và tính mã băm SHA-256 của tệp |
| 2 | Dịch vụ bản quyền | Ký phong bì HMAC-SHA256 v1 cho dấu vân tay bài nộp | Lưu bản ghi vào sổ cái bản quyền và cập nhật mã băm trên bảng bài nộp |
| 3 | Sinh viên chính chủ | Truy cập trang chứng nhận bản quyền kèm mã bài nộp | Kiểm tra vai trò sinh viên và quyền sở hữu bài nộp (chặn IDOR) |
| 4 | Bộ kiểm chứng chi tiết | Đối chiếu tệp vật lý (nếu còn), mã băm và chữ ký HMAC v1 | Trả trạng thái toàn vẹn chi tiết (`VERIFIED` hoặc mã cảnh báo cụ thể) |
| 5 | Giao diện chứng nhận | Hiển thị chứng nhận tồn tại phi DRM kèm giá trị SHA-256 | Ghi rõ trạng thái QR xác minh công khai chưa khả dụng (`NOT_SUPPORTED`) |

**i. Luồng thay thế**

- **Tệp vật lý đã di chuyển hoặc lưu trữ lạnh khi đối chiếu**: Khi tệp trên đĩa không còn trực tuyến tại đường dẫn cũ, bộ kiểm chứng chi tiết không khẳng định bừa là hợp lệ hoặc giả mạo mà trả về trạng thái tệp không khả dụng (`FILE_UNAVAILABLE`) để bảo toàn tính trung thực.

**j. Luồng ngoại lệ**

*Ngoại lệ có bằng chứng trong mã nguồn:*

- **Tồn tại khóa bí mật mặc định lập trình sẵn**: Dịch vụ bản quyền vẫn có giá trị khóa mặc định dự phòng trong mã nguồn nếu biến môi trường bí mật chưa được cấu hình, làm giảm độ mạnh chữ ký HMAC nếu triển khai thiếu cấu hình môi trường.
- **Không có cổng xác minh công khai qua QR cho sổ cái bản quyền**: Trang chứng nhận ghi nhận rõ mã QR xác minh chưa được hỗ trợ (`NOT_SUPPORTED`), nên bên thứ ba không thể quét QR chứng nhận bản quyền này như chứng chỉ học thuật số.
- **Phụ thuộc tài nguyên CDN ngoài giao diện**: Trang chứng nhận hiện vẫn nạp thư viện giao diện Tailwind từ CDN không có SRI và hình ảnh dấu bản quyền từ nguồn Wikimedia bên ngoài.

*Ngoại lệ đề xuất:*

- Loại bỏ khóa dự phòng mặc định khỏi dịch vụ bản quyền (ép đọc từ cấu hình bí mật bắt buộc) và đưa tài nguyên giao diện về nội bộ máy chủ.

**k. Quy tắc nghiệp vụ**

- `BR-G16-16`: Nguyên tắc phi DRM (Non-DRM Boundary) – hệ thống chỉ ghi nhận dấu vân tay Proof of Existence phục vụ kiểm chứng toàn vẹn và đối soát tranh chấp, không áp đặt khóa mã hóa file hay biện pháp kiểm soát quyền kỹ thuật số thương mại.
- `BR-G16-17`: Kiểm soát quyền sở hữu xem chứng nhận – sinh viên chỉ xem được trang chứng nhận bản quyền của bài nộp gắn với hồ sơ đăng ký của chính mình.
- `BR-G16-18`: Trung thực trạng thái không hỗ trợ QR công khai – giao diện chứng nhận không được sinh mã QR giả hướng tới trang lỗi mà phải nêu rõ trạng thái chưa hỗ trợ.
- *Khoảng trống / chưa nhất quán trong mã nguồn*: (1) Dịch vụ bản quyền còn giữ khóa mặc định dự phòng trong mã nguồn khi thiếu biến môi trường; (2) Chưa có cổng xác minh công khai cho sổ cái bản quyền (QR trả trạng thái `NOT_SUPPORTED`); (3) Giao diện chứng nhận còn phụ thuộc Tailwind CDN không SRI và ảnh nền từ Wikimedia.

**l. Dữ liệu đầu ra**

- Bản ghi sổ cái bản quyền gồm mã băm SHA-256 và phong bì chữ ký HMAC v1.
- Trạng thái kiểm chứng chi tiết (`VERIFIED`, `FILE_UNAVAILABLE`, `HASH_MISMATCH`, `HASH_MATCH_SIGNATURE_NOT_VERIFIED`, `SIGNATURE_INVALID`).
- Trang chứng nhận sở hữu trí tuệ phi DRM hiển thị cho sinh viên chính chủ.

**m. Điều kiện sau**

- **Khi thành công**: Bài nộp được gắn dấu vân tay toàn vẹn bất biến để phát hiện bất kỳ thay đổi tệp nào sau thời điểm nộp.
- **Khi thất bại**: Ném ngoại lệ từ chối nếu vi phạm quyền sở hữu bài nộp (IDOR) hoặc trả mã trạng thái kiểm chứng không đạt.

**n. Dữ liệu liên quan**

- `copyright_ledger` (PK: `id`; FK: `submission_id` -> `submissions.id ON DELETE CASCADE`; chỉ mục `file_hash`): lưu `file_hash`, `digital_signature` (phong bì HMAC v1), `tsa_token`, `created_at`.
- `submissions` (PK: `id`; FK: `registration_id`, `internship_id`): lưu `copyright_hash` và `tsa_serial`.

**o. Mối liên hệ với các chức năng khác**

- Bổ trợ cho luồng nộp bài và kiểm tra đạo văn/toàn vẹn của phân hệ Nộp bài & Đánh giá.
- Tách biệt rõ ràng về cấp độ tin cậy mật mã với chứng chỉ học thuật số Ed25519 + Sepolia (`FN-G16-03` đến `FN-G16-05`).

**p. Kỹ thuật triển khai**

Dịch vụ tính dấu vân tay tệp bằng thuật toán SHA-256 chuẩn của PHP và bọc phong bì chữ ký đối xứng HMAC-SHA256 có đánh phiên bản (v1), cho phép đối chiếu cả băm tệp lẫn tính xác thực của phong bì chữ ký ở tầng chi tiết. Lớp trình bày giao diện kiểm tra quyền sở hữu thông qua khóa ngoại liên kết bài nộp tới sinh viên và áp dụng xử lý hiển thị trạng thái phân tầng trung thực.

**q. Ý nghĩa thực tiễn**

Mang lại lớp bảo vệ quyền tác giả cơ bản nhưng hiệu quả cho sinh viên trước nguy cơ trùng lặp hoặc tranh chấp sản phẩm đồ án trong nội bộ nhà trường mà không gây cản trở cho việc mở đọc và chấm điểm của giảng viên hội đồng (do không mã hóa DRM).

**r. Trạng thái triển khai**

**Đã triển khai nhưng còn hạn chế**

Sổ cái bản quyền bài nộp, bộ tính băm SHA-256 và kiểm chứng chi tiết HMAC v1 cùng trang chứng nhận của sinh viên đã hoạt động và được kiểm chứng qua kiểm thử tự động khắc phục rà soát. Tuy nhiên chức năng còn tồn tại ba hạn chế đã xác minh: (1) dịch vụ bản quyền còn giữ khóa bí mật dự phòng mặc định trong mã nguồn khi thiếu biến môi trường; (2) chưa có cổng xác minh công khai và QR xác minh vẫn ở trạng thái chưa hỗ trợ (`NOT_SUPPORTED`); (3) giao diện còn nạp CSS CDN không SRI và ảnh nền từ nguồn ngoài.

**s. Bằng chứng mã nguồn**

- Giao diện sinh viên & dịch vụ bản quyền: `src/student/copyright-certificate.php` (dòng 220 hiển thị `QR xác minh chưa khả dụng (NOT_SUPPORTED)`), `src/services/CopyrightService.php` (dòng 18 chứa khóa fallback mặc định; `verifyDetailed()`).
- Kiểm thử xác minh: `src/tests/test_review2_remediation.php`, `src/tests/test_failure_independence.php`.

---

## Tổng kết nhóm 16: Xác thực học thuật và Blockchain

- **Tổng số chức năng chính**: 6 chức năng (`FN-G16-01` đến `FN-G16-06`).
- **Tổng số chức năng con**: 18 chức năng con.
- **Thống kê theo 6 nhãn trạng thái chuẩn**:
  - `Đã triển khai và có bằng chứng hoạt động`: 3 chức năng (`FN-G16-01`, `FN-G16-04`, `FN-G16-05`).
  - `Đã triển khai nhưng còn hạn chế`: 3 chức năng (`FN-G16-02`, `FN-G16-03`, `FN-G16-06`).
  - `Đang triển khai hoặc chưa hoàn chỉnh`: 0 chức năng.
  - `Chỉ tồn tại giao diện, dữ liệu giả lập hoặc mã nguồn thử nghiệm`: 0 chức năng.
  - `Được đề xuất nhưng chưa triển khai`: 0 chức năng.
  - `Chưa đủ bằng chứng để xác định`: 0 chức năng.

### Bảng tổng hợp chức năng nhóm 16

| Mã chức năng | Tên chức năng | Số chức năng con | Trạng thái triển khai | Hạn chế / Lưu ý chính |
| :--- | :--- | :--- | :--- | :--- |
| `FN-G16-01` | Chuẩn hóa JSON chính tắc (RFC 8785 JCS) và ký số sự kiện/chứng chỉ học thuật | 3 | `Đã triển khai và có bằng chứng hoạt động` | JCS 11/11 ca chuẩn & Ed25519 đóng an toàn hoạt động tốt; lưu ý dịch vụ ký HMAC kế thừa còn khóa mặc định |
| `FN-G16-02` | Cấp phát và xác minh dấu thời gian tin cậy chuẩn RFC 3161 (TSA) | 3 | `Đã triển khai nhưng còn hạn chế` | OpenSSL RFC 3161 + tích hợp ứng dụng (4/4 PASS), nhưng `test_tr02i_setup`/`concurrency`/`worker` thất bại (`exit 255`) trong container; cần chú ý mặc định `cacert.pem` và `TSAProvider.php` cũ |
| `FN-G16-03` | Phát hành, kích hoạt và quản trị vòng đời chứng chỉ học thuật số | 3 | `Đã triển khai nhưng còn hạn chế` | Khóa giao dịch & CHECK CSDL rất chặt, nhưng `admin/academic-credentials.php` vẫn gọi `shell_exec` đồng bộ qua HTTP POST |
| `FN-G16-04` | Gộp lô cây nhị phân Merkle và neo gốc bằng chứng lên mạng EVM (Ganache / Ethereum Sepolia) | 3 | `Đã triển khai và có bằng chứng hoạt động` | Xác minh thực tế trên Ganache (1337) và Sepolia (11155111, hợp đồng `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`); lưu ý `chain-runner.php` có nhánh mẫu |
| `FN-G16-05` | Xuất gói bằng chứng di động (Portable Proof V1) và cổng xác thực công khai độc lập qua trình duyệt | 3 | `Đã triển khai và có bằng chứng hoạt động` | `verify-academic-credential.php`, tải `SmartThesis-Portable-Proof-V1`, WebCrypto SHA-256 và `SimpleQR` ngoại tuyến hoạt động tốt; còn Tailwind CDN chưa SRI |
| `FN-G16-06` | Sổ cái ghi nhận dấu vân tay bản quyền và chứng nhận sở hữu trí tuệ không mang tính DRM | 3 | `Đã triển khai nhưng còn hạn chế` | Proof of Existence phi DRM hoạt động, nhưng `CopyrightService.php` còn khóa fallback mặc định và chưa có cổng xác minh QR công khai (`NOT_SUPPORTED`) |

### Sai lệch giữa tài liệu thiết kế / hợp đồng nghiệp vụ và mã nguồn hiện trạng

| Hạng mục đối chiếu | Quy định thiết kế / Hợp đồng nghiệp vụ | Hiện trạng xác minh trong mã nguồn | Mức độ ảnh hưởng |
| :--- | :--- | :--- | :--- |
| Tách biệt web quản trị khỏi lệnh neo chuỗi khối (`AUD-ARCH-02`, `ANCHOR_CLI_ONLY`) | Neo chuỗi khối chỉ chạy qua CLI hoặc tác vụ nền bất đồng bộ; không dùng `shell_exec` từ HTTP web. | `src/admin/academic-credentials.php` (dòng 57–91) vẫn thực thi `shell_exec('php ... --operation=anchor ...')` đồng bộ từ HTTP POST và tìm tệp bằng `glob()`, đồng thời dòng 238–249 gọi vòng lặp kiểm chứng đồng bộ khi tải trang. | Nghiêm trọng |
| Loại bỏ khóa bí mật mặc định lập trình sẵn | Mọi dịch vụ ký mật mã và chứng nhận không được dùng khóa dự phòng cứng khi thiếu biến môi trường. | `ConfiguredEd25519CredentialSigner` đã đóng an toàn, nhưng ba tệp cũ vẫn giữ chuỗi dự phòng mặc định: `src/services/CopyrightService.php` (dòng 18), `src/services/DigitalSignatureService.php` (dòng 21), `src/services/TSAProvider.php` (dòng 26), cộng thêm `CredentialIssuanceService.php` (dòng 48, 67). | Cao |
| Cô lập kho chứng thư tin cậy TSA khỏi tệp kiểm thử (`AUD-ARCH-10`) | Cấu hình sản phẩm phải trỏ tới chứng thư gốc vận hành thật và lỗi rõ nếu thiếu. | `src/modules/Trust/Infrastructure/Integration/PostFinalizationTrustAdapter.php` (dòng 49) và `src/modules/Trust/Presentation/TrustBridge.php` (dòng 181) vẫn mặc định trỏ về `src/tests/fixtures/freetsa/cacert.pem` khi thiếu biến môi trường `TSA_TRUST_ANCHORS`. | Trung bình |
| Nhất quán công cụ gửi giao dịch EVM (`tools/trust`) | Công cụ neo EVM phải luôn phản ánh kết quả giao dịch thật trên RPC/hợp đồng. | Công cụ chính `tools/trust/chain-client.cjs` chạy thật qua ethers.js lên Sepolia (`0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`), nhưng tệp `tools/trust/chain-runner.php` đi kèm có nhánh dự phòng trả biên nhận mẫu tĩnh (khối `12082220`) khi không truyền tệp nhật ký giao dịch. | Trung bình |
| Độc lập tài nguyên giao diện tại cổng xác thực công khai và trang bản quyền | Giao diện kiểm chứng và chứng nhận cần hạn chế phụ thuộc CDN bên thứ ba không có SRI. | `src/verify-academic-credential.php` (dòng 64) và `src/student/copyright-certificate.php` vẫn nạp thẻ `<script>` Tailwind CDN không gắn thuộc tính `integrity` SRI (và trang bản quyền còn dùng ảnh ngoài Wikimedia). | Thấp |
