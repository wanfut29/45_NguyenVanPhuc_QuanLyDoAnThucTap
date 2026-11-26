# ỨNG DỤNG CÂY MERKLE VÀ HỢP ĐỒNG THÔNG MINH TRONG XÁC THỰC HỒ SƠ KHÓA LUẬN VÀ THỰC TẬP

**[Tác giả 1]¹*, [Tác giả 2]¹, [Tác giả 3]²**
¹ Sinh viên Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ
² Giảng viên Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ
*Tác giả liên hệ: [Email tác giả chịu trách nhiệm bài viết]

**Thông tin chung:** Ngày nhận bài: .......... | Ngày nhận bài sửa: .......... | Ngày duyệt đăng: ..........

**Từ khóa:** *Bảo vệ dữ liệu cá nhân, cây Merkle, hợp đồng thông minh, khóa luận tốt nghiệp, xác thực số.*

## TÓM TẮT
*Quản lý hồ sơ khóa luận và thực tập tại trường đại học thường gặp rủi ro làm giả chứng nhận, chỉnh sửa điểm và phụ thuộc máy chủ nội bộ khi kiểm chứng. Tuy nhiên, lưu trực tiếp dữ liệu lên chuỗi khối gây tốn kém chi phí và vi phạm quy định bảo vệ dữ liệu cá nhân. Nghiên cứu này đề xuất mô hình xác thực đa tầng kết hợp xử lý ngoài chuỗi và neo mật mã trên chuỗi. Hồ sơ sau phê duyệt được chuẩn hóa dữ liệu, ký số bất đối xứng, băm mật mã và gom vào cây Merkle nhị phân, chỉ neo mã băm gốc lên hợp đồng thông minh mà không lưu thông tin định danh cá nhân. Thực nghiệm cho thấy gom lô giúp giảm 99,0% chi phí gas mô hình hóa tại kích thước lô 100 hồ sơ, bằng chứng bao hàm đạt 224 byte và thời gian xác minh dưới 0,01 mili giây. Hệ thống đã vận hành thử nghiệm thành công trên Ethereum Sepolia, khẳng định tính khả thi cho chuyển đổi số giáo dục đại học.*

## 1. ĐẶT VẤN ĐỀ
Trong tiến trình chuyển đổi số giáo dục đại học, quy trình quản lý khóa luận tốt nghiệp và thực tập đóng vai trò cốt lõi để đánh giá năng lực chuẩn đầu ra của sinh viên. Tuy vậy, tại nhiều cơ sở đào tạo, việc xác nhận giấy giới thiệu thực tập, biên bản chấm điểm hội đồng và chứng nhận hoàn thành khóa luận vẫn phụ thuộc vào hồ sơ giấy hoặc cơ sở dữ liệu tập trung nội bộ. Mô hình tập trung này tồn tại hai hạn chế lớn: bên thứ ba như doanh nghiệp tuyển dụng không thể tự kiểm chứng tính xác thực nếu máy chủ của nhà trường ngừng hoạt động, và nguy cơ chỉnh sửa điểm số hoặc làm giả chứng nhận sau khi hội đồng kết thúc khó được phát hiện kịp thời [1], [2]. [claim:C001] [evidence:E001,E002]
Công nghệ chuỗi khối (Blockchain) nổi lên như một giải pháp tiềm năng nhờ tính bất biến, phi tập trung và khả năng kiểm chứng công khai không qua trung gian [1]. Nhiều hệ thống học thuật như EduCTX [2], khung xác thực văn bằng tại Việt Nam [3], kiến trúc truy vết văn bằng cho Ủy ban Giáo dục Đại học [4] hay Cerberus [5] và BlockMEDC [6] đã được đề xuất để quản lý tín chỉ và bằng cấp số. Một số nghiên cứu khác kết hợp chuỗi khối với hệ thống tệp liên hành tinh (IPFS) nhằm phân tán lưu trữ minh chứng học tập [7]. [claim:C002] [evidence:E001,E002,E003,E004,E005,E006,E016]
Tuy nhiên, việc đưa trực tiếp hồ sơ khóa luận và thực tập lên chuỗi khối công khai gặp phải hai rào cản nghiêm trọng. Thứ nhất là bài toán bảo vệ quyền riêng tư: dữ liệu trên chuỗi khối không thể bị xóa bỏ, trong khi hồ sơ sinh viên chứa nhiều thông tin định danh cá nhân (Personally Identifiable Information - PII) chịu sự điều chỉnh của các quy định pháp lý như Nghị định số 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân [8], [9]. Thứ hai là gánh nặng kinh tế: phí giao dịch trên mạng tương thích máy ảo Ethereum (EVM) biến động mạnh theo mức độ tắc nghẽn mạng và giá gas, khiến việc ghi nhận từng hồ sơ đơn lẻ trở nên thiếu khả thi về mặt chi phí cho các trường đại học [10]. [claim:C003] [evidence:E007,E008,E013]
Để khắc phục khoảng trống nêu trên, nghiên cứu này đề xuất và đánh giá mô hình xác thực hồ sơ khóa luận và thực tập theo kiến trúc lai ngoài chuỗi và trên chuỗi (Hybrid Off-chain/On-chain) trong hệ thống Smart-Thesis. Đóng góp chính của bài báo gồm: (1) Thiết kế quy trình xác thực hậu kiểm (post-fact) bảo đảm không lưu PII trên chuỗi khối thông qua chuẩn hóa dữ liệu định danh mù và cây Merkle nhị phân; (2) Hiện thực hợp đồng thông minh tối giản chỉ lưu mã băm gốc 32 byte cho mỗi lô hồ sơ; và (3) Đánh giá định lượng khả năng mở rộng chi phí gas, độ trễ xác minh và kiểm chứng triển khai thực tế trên mạng thử nghiệm Ethereum Sepolia. [claim:C004] [evidence:E018]

## 2. CƠ SỞ LÝ THUYẾT VÀ PHƯƠNG PHÁP NGHIÊN CỨU
### 2.1. Cơ sở lý thuyết về chuỗi khối và cây Merkle
Chuỗi khối là một sổ cái phân tán lưu trữ các giao dịch theo chuỗi khối liên kết mật mã, bảo đảm tính toàn vẹn dữ liệu và khả năng chống chối bỏ thông qua cơ chế đồng thuận [11]. Để giải quyết bài toán gom nhiều bản ghi thành một cam kết mật mã duy nhất, Ralph Merkle đã đề xuất cấu trúc cây băm nhị phân (cây Merkle) [12]. Mỗi nút lá là giá trị băm của một tài liệu gốc, còn mỗi nút cha được tính bằng cách băm ghép nối hai nút con trực tiếp theo công thức (1): [claim:C005] [evidence:E009,E014]
$$H_{\text{parent}} = \text{SHA-256}(H_{\text{left}} \parallel H_{\text{right}}) \qquad (1)$$
Cấu trúc cây Merkle cho phép bên kiểm chứng xác nhận một hồ sơ $x_i$ thuộc về lô $N$ hồ sơ thông qua bằng chứng bao hàm (inclusion proof) chỉ gồm $\lceil \log_2 N \rceil$ mã băm anh em dọc đường đi từ lá lên gốc, với độ phức tạp kiểm chứng là $O(\log_2 N)$ và dung lượng bằng chứng $32 \times \lceil \log_2 N \rceil$ byte đối với hàm băm SHA-256 [12], [15]. [claim:C006] [evidence:E009,E012]
### 2.2. Kiến trúc xác thực đa tầng bảo tồn quyền riêng tư
Mô hình xác thực trong hệ thống Smart-Thesis được xây dựng theo kiến trúc bốn lớp nhằm tách biệt hoàn toàn thẩm quyền quyết định học vụ nội bộ với tầng neo bằng chứng công khai (Hình 1). Chuỗi khối chỉ đóng vai trò điểm neo tin cậy sau khi kết quả học thuật đã được chốt chính thức (post-fact trust anchor), tuyệt đối không thay thế cơ sở dữ liệu nghiệp vụ của nhà trường. [claim:C007] [evidence:E018]
*Hình 1. Kiến trúc xác thực hồ sơ học thuật đa tầng theo nguyên tắc không lưu dữ liệu cá nhân trên chuỗi khối*
#### *2.2.1. Lớp chuẩn hóa dữ liệu và làm mù định danh*
Trước khi tính toán mã băm, dữ liệu hồ sơ khóa luận hoặc thực tập đã phê duyệt được trích xuất thành cấu trúc JSON xác định và chuẩn hóa theo chuẩn RFC 8785 (JSON Canonicalization Scheme) nhằm loại bỏ sai lệch do thứ tự khóa hoặc khoảng trắng giữa các nền tảng phần mềm [13]. Để tuân thủ nguyên tắc không lộ lọt thông tin định danh cá nhân [8], [9], mã sinh viên được làm mù một chiều bằng muối mật mã của nhà trường trước khi đưa vào tải trọng chuẩn hóa theo công thức (2): [claim:C008] [evidence:E007,E010,E013,E018]
$$\text{studentIdentifierHash} = \text{SHA-256}(\text{student\_id} \parallel \text{institutional\_salt}) \qquad (2)$$
#### *2.2.2. Lớp ký số hội đồng, đóng dấu thời gian và gom lô Merkle*
Tải trọng đã chuẩn hóa được ký số bất đối xứng bằng thuật toán Ed25519 của đơn vị phát hành và có thể kết hợp giao thức đóng dấu thời gian tin cậy RFC 3161 (Time-Stamp Protocol) để ghi nhận bằng chứng tồn tại tại thời điểm phát hành [14]. Tiếp đó, dịch vụ gom lô `MerkleBatchService` tập hợp danh sách $N$ hồ sơ theo thứ tự xác định, băm từng hồ sơ thành lá 64 ký tự thập lục phân (32 byte), nhân đôi nút cuối cùng nếu số lượng nút ở một tầng là số lẻ, và tính ra mã băm gốc 32 byte (`merkleRoot`) cùng các bằng chứng bao hàm tương ứng cho từng sinh viên (Hình 2). [claim:C009] [evidence:E011,E018]
*Hình 2. Quy trình chuẩn hóa dữ liệu, dựng cây Merkle nhị phân và sinh bằng chứng bao hàm cho từng hồ sơ*
#### *2.2.3. Hợp đồng thông minh AcademicAnchor và cổng xác minh công khai*
Hợp đồng thông minh `AcademicAnchor` viết bằng ngôn ngữ Solidity (`^0.8.20`) chỉ tiếp nhận ba tham số tối giản trong hàm `anchorRoot(bytes32 root, uint256 batchId, uint256 recordCount)` dưới quyền kiểm soát `onlyOwner`. Hợp đồng kiểm tra chống ghi đè xung đột (`AnchorConflict`) và chống neo lặp lại (`AlreadyAnchored`), sau đó lưu siêu dữ liệu vào ánh xạ trạng thái và phát sự kiện `RootAnchored` mà không lưu bất kỳ nút lá hay thông tin cá nhân nào. Khi doanh nghiệp hoặc bên thứ ba quét mã QR trên giấy chứng nhận hoặc hồ sơ học thuật điện tử, hàm `verifyProof` thực hiện lại $\lceil \log_2 N \rceil$ phép băm SHA-256 đối chiếu trực tiếp với gốc đã neo trên chuỗi khối mà không phụ thuộc máy chủ nội bộ của trường. [claim:C010] [evidence:E018]
### 2.3. Thiết kế kịch bản thực nghiệm và tiêu chí đánh giá
Nghiên cứu triển khai hai kịch bản thực nghiệm tách biệt để bảo đảm tính minh bạch giữa mô hình hóa hiệu năng và đo đạc mạng thử nghiệm công khai:
- **Kịch bản 1 (EXP-TRUST-001 & EXP-TRUST-002):** Đánh giá mở rộng theo kích thước lô $N \in \{1, 10, 25, 50, 100, 250\}$ trên bộ sinh chứng chỉ chuẩn hóa PHP 8.5 kết hợp mô hình ước tính chi phí gas EVM xác định (`45.437` gas cho một giao dịch ghi nhận một mã gốc 32 byte, sự kiện LOG3 và chi phí thực thi cơ bản), đồng thời đối chuẩn bốn mô hình lòng tin gồm: PKI tập trung kết hợp RFC 3161 TSA (`TRUST-A`), chứng chỉ ký số Ed25519 không neo chuỗi (`TRUST-B`), neo chuỗi khối đơn lẻ $N=1$ (`TRUST-C`), và neo chuỗi khối gom lô cây Merkle $N=100$ (`TRUST-D`). [claim:C011] [evidence:E015,E018]
- **Kịch bản 2 (TR04 Real Testnet Execution):** Biên dịch hợp đồng `AcademicAnchor.sol` bằng `solc-js 0.8.30` (tối ưu hóa tắt, mục tiêu EVM Shanghai), kiểm thử xác thực 15/15 ca trên EVM cục bộ Ganache 7.9.2 và triển khai thực tế lên mạng thử nghiệm Ethereum Sepolia (Chain ID `11155111`) với lô dữ liệu tổng hợp `2026100704` gồm 3 bản ghi đã chốt kết quả nhằm đo chi phí gas thực tế và kiểm chứng đọc lại trạng thái trên chuỗi. [claim:C012] [evidence:E017]

## 3. KẾT QUẢ NGHIÊN CỨU VÀ THẢO LUẬN
### 3.1. Kết quả đánh giá hiệu năng và chi phí gom lô cây Merkle
Kết quả chạy thực nghiệm kịch bản EXP-TRUST-001 qua các kích thước lô từ 1 đến 250 hồ sơ được trình bày trong Bảng 1.
**Bảng 1. Kết quả đo lường hiệu năng dựng cây, kích thước bằng chứng và chi phí gas mô hình hóa theo kích thước lô**
| Kích thước lô ($N$) | Độ sâu cây | Thời gian dựng cây (ms) | Tổng gas mô hình (gas) | Gas phân bổ / hồ sơ (gas) | Kích thước bằng chứng (byte) | Thời gian xác minh (ms) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 1 | 0 | 0,360 | 45.437 | 45.437,00 | 0 | 0,0027 | [claim:C013] [evidence:E015]
| 10 | 4 | 0,230 | 45.437 | 4.543,70 | 128 | 0,0032 | [claim:C014] [evidence:E015]
| 25 | 5 | 0,569 | 45.437 | 1.817,48 | 160 | 0,0036 | [claim:C015] [evidence:E015]
| 50 | 6 | 1,167 | 45.437 | 908,74 | 192 | 0,0041 | [claim:C016] [evidence:E015]
| 100 | 7 | 2,453 | 45.437 | 454,37 | 224 | 0,0048 | [claim:C017] [evidence:E015]
| 250 | 8 | 6,258 | 45.437 | 181,75 | 256 | 0,0057 | [claim:C018] [evidence:E015]
*Ghi chú: Tỷ lệ xác minh thành công các bằng chứng bao hàm đạt 100% ở tất cả các mức $N$; tổng gas mô hình giữ ở mức hằng số 45.437 gas cho mỗi lần gọi neo gốc trên chuỗi.*
Dữ liệu từ Bảng 1 cho thấy chi phí gas phân bổ trên mỗi hồ sơ giảm theo hàm nghịch đảo $1/N$, từ 45.437,00 gas tại $N=1$ xuống còn 454,37 gas tại $N=100$ (giảm 99,0%) và 181,75 gas tại $N=250$ (giảm 99,6%). Trong khi đó, kích thước bằng chứng chỉ tăng theo quy luật logarit từ 128 byte ($N=10$) lên 224 byte ($N=100$) và 256 byte ($N=250$), dễ dàng tích hợp vào mã QR tiêu chuẩn. Thời gian dựng cây tăng tuyến tính nhưng chỉ mất 2,453 ms cho 100 hồ sơ và 6,258 ms cho 250 hồ sơ, còn độ trễ kiểm chứng bằng chứng duy trì dưới 0,01 ms (Hình 3). [claim:C019] [evidence:E015]
*Hình 3. Biểu đồ tương quan giữa kích thước lô N với chi phí gas phân bổ trên mô hình và kích thước bằng chứng Merkle*
### 3.2. Kết quả đối chuẩn kiến trúc lòng tin và triển khai trên Ethereum Sepolia
Bảng 2 tổng hợp kết quả so sánh giữa bốn phương án kiến trúc lòng tin trong kịch bản EXP-TRUST-002.
**Bảng 2. Đối chuẩn bốn kiến trúc xác thực hồ sơ học thuật**
| Mã mô hình | Kiến trúc xác thực | Độ trễ phát hành (ms) | Độ trễ xác minh (ms) | Dung lượng bổ sung (byte) | Gas mô hình / hồ sơ | Phụ thuộc hạ tầng |
| :---: | :--- | :---: | :---: | :---: | :---: | :--- |
| TRUST-A | PKI tập trung + RFC 3161 TSA | 120,02 | 80,0442 | 768 | 0 | Máy chủ TSA & CA tập trung | [claim:C020] [evidence:E015]
| TRUST-B | Chứng chỉ ký số Ed25519 | 0,0158 | 0,0379 | 64 | 0 | Khóa công khai đơn vị phát hành | [claim:C021] [evidence:E015]
| TRUST-C | Neo chuỗi khối đơn lẻ (N = 1) | 0,36 | 0,0027 | 96 | 45.437,00 | Nút mạng Ethereum | [claim:C022] [evidence:E015]
| TRUST-D | Neo chuỗi khối gom lô Merkle (N = 100) | 0,025 | 0,0048 | 288 | 454,37 | Tra cứu gốc trên Ethereum | [claim:C023] [evidence:E015]
*Ghi chú: Độ trễ của TRUST-A phản ánh ước lượng khứ hồi HTTP tới dịch vụ TSA bên ngoài; TRUST-D tính trên chi phí phân bổ cho một hồ sơ trong lô N=100.*
Tiếp theo, quá trình triển khai hợp đồng biên dịch đầy đủ `AcademicAnchor.sol` trên EVM cục bộ Ganache và mạng thử nghiệm Ethereum Sepolia ghi nhận các thông số thực tế như trình bày tại Bảng 3.
**Bảng 3. Thông số thực nghiệm hợp đồng AcademicAnchor trên Ganache cục bộ và Ethereum Sepolia**
| Môi trường / Giao dịch | Khối xác nhận | Gas tiêu thụ thực tế (gas) | Giá gas hiệu dụng (wei) | Phí giao dịch thực trả (ETH) | Kết quả kiểm chứng |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Ganache 7.9.2 (neo 1 lô thử nghiệm) | Cục bộ | 138.291 | - | - | Đạt 15/15 ca kiểm thử | [claim:C024] [evidence:E017]
| Sepolia: Triển khai hợp đồng (Deployment) | 11863859 | 4.699.280 | 1.000.017 | 0,00000469935988776 | Thành công (status = 1) | [claim:C025] [evidence:E017]
| Sepolia: Neo lô 2026100704 (3 bản ghi) | 11863866 | 572.127 | 1.000.017 | 0,000000572136726159 | Khớp mã gốc 100%, 0 PII | [claim:C026] [evidence:E017]
*Ghi chú: Hợp đồng được triển khai tại địa chỉ 0xCE95aF32C0fc091aC637eB55b82839aA17733981 trên mạng Ethereum Sepolia (Chain ID 11155111) với lô dữ liệu tổng hợp gồm 3 bản ghi.*
### 3.3. Thảo luận và giới hạn của nghiên cứu
Qua đối chiếu Bảng 1 và Bảng 2, mô hình gom lô cây Merkle (`TRUST-D`) khắc phục được nhược điểm độ trễ mạng phụ thuộc máy chủ TSA của `TRUST-A` (giảm độ trễ xác minh từ 80,0442 ms xuống 0,0048 ms) và giải quyết triệt để chi phí cao của phương án neo từng hồ sơ đơn lẻ (`TRUST-C`). Trong trường hợp máy chủ cổng thông tin nhà trường tạm ngưng hoạt động, doanh nghiệp tuyển dụng vẫn có thể tự tính toán lại hàm băm đường dẫn Merkle để đối chiếu với gốc lưu trên chuỗi khối, khắc phục tình trạng phụ thuộc điểm lỗi đơn của cơ sở dữ liệu tập trung và tiếp nối hướng tiếp cận phi tập trung như Cerberus [5] hay BlockMEDC [6] nhưng tối ưu chi phí nhờ gom lô Merkle. [claim:C027] [evidence:E004,E006,E015]
Một điểm cần phân tích trung thực là sự khác biệt giữa mức gas mô hình hóa (`45.437` gas), gas chạy hợp đồng biên dịch trên Ganache (`138.291` gas) và giao dịch thực tế đầu tiên trên Sepolia (`572.127` gas). Sự chênh lệch này xuất phát từ việc trình biên dịch `solc 0.8.30` được cấu hình tắt bộ tối ưu hóa (optimizer disabled), hợp đồng `AcademicAnchor` thực hiện ghi đồng thời nhiều khe lưu trữ (`batchRoots` và cấu trúc `Anchor`) cùng chi phí cấp phát khe nhớ mới lần đầu (cold SSTORE). Tuy nhiên, do hàm `anchorRoot` chỉ nhận tham số đầu vào có kích thước cố định (`bytes32 root, uint256 batchId, uint256 recordCount`), chi phí giao dịch thực tế giữ ở độ phức tạp $O(1)$ theo số lượng hồ sơ $N$ trong lô, qua đó duy trì lợi thế kinh tế khi gom nhiều hồ sơ cùng đợt xét tốt nghiệp và giảm thiểu tác động từ biến động phí mạng Ethereum [10]. [claim:C028] [evidence:E008,E017,E018]
Nghiên cứu hiện tại còn một số giới hạn cần ghi nhận rõ: (1) Giao dịch trên mạng Sepolia mới kiểm chứng trên lô dữ liệu tổng hợp có kích thước $N=3$, chưa thực hiện giao dịch trả phí công khai trên mạng chính Ethereum Mainnet; (2) Nghiên cứu mới đánh giá khía cạnh chi phí kỹ thuật và thời gian mật mã, chưa thực hiện khảo sát định lượng mức độ hài lòng của cán bộ đào tạo và doanh nghiệp trong quy trình thực tế; và (3) Quy trình thu hồi hoặc thay thế chứng chỉ khi có sai sót học vụ mới được mô hình hóa ở mức trạng thái hợp đồng, cần cơ chế quản trị khóa chặt chẽ khi đưa vào vận hành chính thức. [claim:C029] [evidence:E017,E018]

## 4. KẾT LUẬN VÀ KIẾN NGHỊ
Bài báo đã đề xuất và chứng minh tính khả thi của mô hình xác thực hồ sơ khóa luận và thực tập dựa trên kiến trúc lai ngoài chuỗi và trên chuỗi, kết hợp chuẩn hóa dữ liệu RFC 8785, ký số bất đối xứng, cây Merkle nhị phân và hợp đồng thông minh EVM. Giải pháp bảo đảm nguyên tắc không đưa thông tin định danh cá nhân lên chuỗi khối, đồng thời giữ chi phí giao dịch ở mức hằng số cho mỗi đợt gom lô và cho phép bên thứ ba xác minh độc lập qua mã QR với bằng chứng kích thước nhỏ gọn. [claim:C030] [evidence:E015,E017,E018]
Trong thời gian tới, nhóm nghiên cứu kiến nghị ba hướng phát triển tiếp theo: (1) Bật tối ưu hóa trình biên dịch và triển khai trên các mạng Ethereum Layer 2 (như Rollup) nhằm hạ thấp hơn nữa chi phí giao dịch thực tế; (2) Mở rộng định dạng tải trọng theo chuẩn W3C Verifiable Credentials để liên thông chứng chỉ học thuật giữa các trường đại học; và (3) Tiến hành đánh giá thí điểm trên dữ liệu thực tế của một kỳ bảo vệ khóa luận tốt nghiệp tại Trường Đại học Kỹ thuật - Công nghệ Cần Thơ nhằm thu thập thêm số liệu vận hành thực tiễn. [claim:C031] [evidence:E018]

## LỜI CẢM ƠN
Nghiên cứu này được thực hiện trong khuôn khổ đề tài nghiên cứu/đồ án tại Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ. Các tác giả xin chân thành cảm ơn Khoa và Nhà trường đã tạo điều kiện về hạ tầng thử nghiệm. Nhóm tác giả cam kết không có bất kỳ xung đột lợi ích nào liên quan đến kết quả công bố trong bài báo này.

## TÀI LIỆU THAM KHẢO
[1] Alammary A, Alhazmi S, Almasri M, et al. Blockchain-Based Applications in Education: A Systematic Review. *Appl. Sci.* 2019; 9(12): 2400.
[2] Turkanovic M, Holbl M, Kosic K, et al. EduCTX: A Blockchain-Based Higher Education Credit Platform. *IEEE Access*. 2018; 6: 5112-5127.
[3] Nguyen BM, Dao T, Do B. Towards a blockchain-based certificate authentication system in Vietnam. *PeerJ Comput. Sci.* 2020; 6: e266.
[4] Ayub Khan A, Laghari AA, Shaikh AA, et al. Educational Blockchain: A Secure Degree Attestation and Verification Traceability Architecture for Higher Education Commission. *Appl. Sci.* 2021; 11(22): 10917.
[5] Tariq A, Binte Haq H, Ali ST. Cerberus: A Blockchain-Based Accreditation and Degree Verification System. *IEEE Trans. Comput. Soc. Syst.* 2023; 10(4): 1503-1514.
[6] Fartitchou M, Lamaakal I, Makkaoui KE, et al. BlockMEDC: Blockchain Smart Contracts System for Securing Moroccan Higher Education Digital Certificates. *IEEE Access*. 2025; 13: 39152-39175.
[7] Rahman T, Mouno SI, Raatul AM, et al. Verifi-Chain: A Credentials Verifier Using Blockchain and IPFS. *Inventive Communication and Computational Technologies (Lecture Notes in Networks and Systems)*. Singapore: Springer; 2023. 361-371.
[8] Zyskind G, Nathan O, Pentland A. Decentralizing Privacy: Using Blockchain to Protect Personal Data. *2015 IEEE Security and Privacy Workshops (SPW)*, May 21-22, San Jose, CA. IEEE; 2015. 180-184.
[9] Chính phủ nước Cộng hòa xã hội chủ nghĩa Việt Nam. Nghị định số 13/2023/NĐ-CP ngày 17 tháng 4 năm 2023 về bảo vệ dữ liệu cá nhân. Hà Nội; 2023.
[10] Pierro GA, Rocha H. The Influence Factors on Ethereum Transaction Fees. *2019 IEEE/ACM 2nd International Workshop on Emerging Trends in Software Engineering for Blockchain (WETSEB)*, May 27, Montreal, QC. IEEE; 2019. 24-31.
[11] Guo H, Yu X. A survey on blockchain technology and its security. *Blockchain Res. Appl.* 2022; 3(2): 100067.
[12] Merkle RC. A Digital Signature Based on a Conventional Encryption Function. *Advances in Cryptology — CRYPTO ’87 (Lecture Notes in Computer Science)*. Berlin: Springer; 1988. 369-378.
[13] Rundgren A, Jordan B, Erdtman S. JSON Canonicalization Scheme (JCS). *RFC 8785*. RFC Editor; 2020.
[14] Adams C, Cain P, Pinkas D, et al. Internet X.509 Public Key Infrastructure Time-Stamp Protocol (TSP). *RFC 3161*. RFC Editor; 2001.
[15] Laurie B, Messeri E, Stradling R. Certificate Transparency Version 2.0. *RFC 9162*. RFC Editor; 2021.

---

**Title:** *Applying Merkle trees and smart contracts for authenticating graduation thesis and internship records*
**Keywords:** *Digital verification, graduation thesis, Merkle tree, personal data protection, smart contracts.*

## ABSTRACT
*Managing graduation thesis and internship records in higher education institutions often faces risks of certificate forgery, post-defense score tampering, and complete dependence on internal university servers during third-party verification. However, storing academic information directly on public blockchains incurs prohibitive transaction fees and violates personal data protection regulations. This study proposes a privacy-preserving multi-tier verification model based on a hybrid off-chain and on-chain architecture. Approved academic records are normalized using the JSON Canonicalization Scheme, signed with Ed25519 digital signatures, hashed via SHA-256, and aggregated into a binary Merkle tree. Only the 32-byte Merkle root is anchored onto an Ethereum Virtual Machine smart contract, storing zero personally identifiable information on-chain. Experimental results indicate that Merkle batching reduces modeled amortized gas cost by 99.0% at a batch size of 100 records, yields a compact 224-byte inclusion proof, and achieves sub-millisecond verification latency under 0.01 ms, while demonstrating practical feasibility through successful deployment and root read-back on the Ethereum Sepolia testnet.*
