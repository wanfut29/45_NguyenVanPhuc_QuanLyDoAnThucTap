# Blockchain Research Model (Mô hình Xác Thực Blockchain)

## 1. Triết lý Thiết kế (Design Philosophy)
- **Zero-Knowledge Storage**: Blockchain là một cuốn sổ cái công khai (Public Ledger). Để đảm bảo tính bảo mật và giảm chi phí Gas, hệ thống **tuyệt đối không lưu trữ file hay dữ liệu cá nhân (PII)** trên chuỗi.
- **Trust Layer**: Blockchain chỉ lưu các dấu vân tay kỹ thuật số (Cryptographic Hashes) và mốc thời gian (Timestamps).

## 2. Kiến Trúc Luồng Xác Thực (Verification Flow Architecture)

```text
[ Document (Báo cáo khóa luận/Chứng chỉ) ]
                 |
                 v
[ Sinh mã SHA-256 Hash tại Backend ] --> Hash: "e3b0c44298fc1c149afbf4c8996fb924..."
                 |
                 v
[ Blockchain Gateway (Ethers.js / Web3.php) ]
                 |
                 v
[ Smart Contract trên EVM Network (Ethereum/Polygon) ]
                 |
                 v
[ Transaction Mined -> Trả về Transaction Receipt (TX Hash) ]
                 |
                 v
[ Lưu TX Hash vào Database Cục bộ của Smart-Thesis để tra cứu ]
```

## 3. Thiết Kế Smart Contract (DocumentRegistry.sol)

Smart Contract viết bằng Solidity, cung cấp các hàm (functions) lõi:

- `registerDocument(bytes32 documentHash, string metadataURI)`: Hàm ghi mã băm của tài liệu vào chuỗi. Gắn với địa chỉ ví (wallet address) của Nhà trường.
- `verifyDocument(bytes32 documentHash) returns (bool, address, uint256)`: Hàm truy vấn xem mã băm này đã tồn tại chưa, do ai phát hành và phát hành vào thời gian nào.
- `getProof(...)`: Sinh ra bằng chứng mã hóa.

## 4. Ứng Dụng Thực Tiễn (Use Cases)

1. **Thesis Report Verification (Xác thực Báo cáo Khóa luận)**: 
   - *Vấn đề*: Một sinh viên có thể tự sửa điểm trong bản PDF hoặc tự ý chỉnh sửa nội dung sau khi đã bảo vệ.
   - *Giải pháp*: Nhà tuyển dụng tải file PDF mà sinh viên nộp lên Portal của trường. Portal băm file đó ra và gọi `verifyDocument()`. Nếu Hash trùng khớp, file là bản gốc 100%.

2. **Internship Certificate Verification (Xác thực Giấy chứng nhận thực tập)**:
   - *Vấn đề*: Sinh viên làm giả mộc đỏ của công ty.
   - *Giải pháp*: Công ty ký số và đẩy Hash của thư xác nhận lên Blockchain. Trường đại học có thể verify mà không cần gọi điện thoại xác minh với HR.

3. **Defense Result Verification (Xác thực biên bản chấm bảo vệ)**: 
   - Chặn đứng rủi ro quản trị viên can thiệp sửa điểm trong Database sau khi hội đồng đã chốt điểm, do bản Hash của biên bản đã được đóng băng trên chuỗi.

4. **Digital Academic Credential (Chứng chỉ số)**:
   - Sinh viên có thể nhúng liên kết Blockchain TX Hash vào CV để chứng minh tính xác thực của đề tài mình đã làm.
