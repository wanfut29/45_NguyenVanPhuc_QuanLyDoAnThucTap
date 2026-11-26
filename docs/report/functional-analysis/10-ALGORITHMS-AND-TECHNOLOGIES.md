# Phân Tích Chức Năng Và Kỹ Thuật Nổi Bật (Algorithms And Technologies)

Tài liệu này trình bày phân tích chuyên sâu về hàm lượng kỹ thuật, thuật toán, mô hình toán học và chuẩn mật mã thực sự tồn tại trong mã nguồn Smart-Thesis. Toàn bộ 15 kỹ thuật trọng tâm được đối chiếu trực tiếp từ tầng Domain, Application, Infrastructure của các module kiến trúc (`Registration`, `Defense`, `Intelligence`, `Ddss`, `Evaluation`, `Trust`) và các dịch vụ nền (`services/`, `includes/`). Các giới hạn thực chứng được ghi nhận trung thực từ mã nguồn và ma trận trạng thái hiện hành (`CAPABILITY_STATE_MATRIX.md`), tuyệt đối không suy diễn hoặc tự tạo số liệu đo kiểm.

---

## Mục Lục 15 Kỹ Thuật Trọng Tâm

1. [Thuật toán Gale–Shapley trong phân bổ đề tài](#1-thuật-toán-galeshapley-trong-phân-bổ-đề-tài)
2. [Phương pháp lập lịch CSP và tối ưu hội đồng bảo vệ](#2-phương-pháp-lập-lịch-csp-và-tối-ưu-hội-đồng-bảo-vệ)
3. [Tìm kiếm ngữ nghĩa và xếp hạng lai Lexical–Semantic](#3-tìm-kiếm-ngữ-nghĩa-và-xếp-hạng-lai-lexicalsemantic)
4. [Biểu diễn văn bản Text Embedding đa mô hình](#4-biểu-diễn-văn-bản-text-embedding-đa-mô-hình)
5. [Cơ sở dữ liệu vector Qdrant](#5-cơ-sở-dữ-liệu-vector-qdrant)
6. [Tích hợp mô hình Gemini và chính sách khử định danh](#6-tích-hợp-mô-hình-gemini-và-chính-sách-khử-định-danh)
7. [Phân tích tiến độ và rủi ro học thuật](#7-phân-tích-tiến-độ-và-rủi-ro-học-thuật)
8. [Hệ hỗ trợ ra quyết định DDSS](#8-hệ-hỗ-trợ-ra-quyết-định-ddss)
9. [Chuẩn hóa dữ liệu JSON theo RFC 8785](#9-chuẩn-hóa-dữ-liệu-json-theo-rfc-8785)
10. [Hàm băm mật mã SHA-256 và HMAC-SHA256](#10-hàm-băm-mật-mã-sha-256-và-hmac-sha256)
11. [Chữ ký số Ed25519, RSA-SHA256 và ranh giới HMAC nội bộ](#11-chữ-ký-số-ed25519-rsa-sha256-và-ranh-giới-hmac-nội-bộ)
12. [Dấu thời gian tin cậy RFC 3161 TSA](#12-dấu-thời-gian-tin-cậy-rfc-3161-tsa)
13. [Cây băm Merkle Tree và chứng minh bao hàm](#13-cây-băm-merkle-tree-và-chứng-minh-bao-hàm)
14. [Blockchain AcademicAnchor và gói bằng chứng di động Portable Proof V1](#14-blockchain-academicanchor-và-gói-bằng-chứng-di-động-portable-proof-v1)
15. [Xác thực thông qua mã QR ngoại tuyến và ranh giới công khai](#15-xác-thực-thông-qua-mã-qr-ngoại-tuyến-và-ranh-giới-công-khai)

---

## 1. Thuật toán Gale–Shapley trong phân bổ đề tài

### 1.1. Bài toán cần giải quyết
Trong mỗi đợt đăng ký đồ án và khóa luận tốt nghiệp, hệ thống phải phân bổ tập hợp sinh viên đủ điều kiện vào giảng viên hướng dẫn hoặc đề tài tương ứng khi tồn tại nhiều nguyện vọng trùng lặp, đồng thời phải tôn trọng chỉ tiêu hướng dẫn (quota) theo học hàm, học vị của từng giảng viên.

### 1.2. Hạn chế của phương pháp truyền thống
Phương pháp phân bổ thủ công trên bảng tính hoặc xếp hàng theo thời điểm đăng ký sớm nhất dễ gây mất công bằng, phát sinh hiện tượng tranh chấp nguyện vọng nóng và tạo ra các cặp ghép không ổn định khi cả sinh viên và giảng viên đều có thể tìm thấy phương án tốt hơn lựa chọn hiện tại.

### 1.3. Cơ sở lý thuyết
Bài toán được mô hình hóa theo bài toán Ghép đôi ổn định nhiều-một (Many-to-One Stable Matching hay Hospital-Residents Problem), mở rộng từ thuật toán Deferred Acceptance (DA) của Gale và Shapley (1962). Với cơ chế phía sinh viên chủ động đề xuất (Student-Proposing DA), kết quả tạo ra đạt tính tối ưu cho phía sinh viên (student-optimal) trong điều kiện lý tưởng không có ràng buộc gán cứng ngoại lai.

### 1.4. Lý do lựa chọn
Mô hình DA nhiều-một cho phép xử lý danh sách ưu tiên hai chiều với chi phí tính toán thấp, kết thúc sau hữu hạn bước và dễ kiểm chứng tính ổn định cục bộ ngay tại tầng Domain thuần túy (không phụ thuộc cơ sở dữ liệu).

### 1.5. Dữ liệu đầu vào
Đầu vào của lớp miền `GaleShapleyMatcher` gồm ba cấu trúc:
- `studentPrefs`: Mảng kết hợp ánh xạ mã sinh viên tới danh sách có thứ tự các mã giảng viên ưa thích.
- `lecturerPrefs`: Mảng kết hợp ánh xạ mã giảng viên tới danh sách có thứ tự các mã sinh viên ưu tiên.
- `lecturerQuotas`: Mảng ánh xạ mã giảng viên tới hạn ngạch số lượng sinh viên tối đa được nhận.

### 1.6. Nguyên lý hoạt động
Thay vì duyệt tuyến tính danh sách ưu tiên của giảng viên mỗi khi cần so sánh hai sinh viên, thuật toán tiền xử lý bảng xếp hạng `rankMatrix` để tra cứu thứ hạng trong thời gian O(1). Mỗi giảng viên duy trì danh sách sinh viên tạm nhận và đối chiếu sinh viên kém ưu tiên nhất hiện tại trong nhóm nếu hạn ngạch đã đầy.

### 1.7. Quy trình xử lý
1. Tiền xử lý `precalculateRanks` để lập ánh xạ hạng ưu tiên từ danh sách giảng viên.
2. Đưa toàn bộ sinh viên có danh sách nguyện vọng khác rỗng vào hàng đợi tự do `freeStudents`.
3. Khởi tạo con trỏ đề xuất `nextProposalIdx` tại vị trí 0 cho từng sinh viên.
4. Lặp khi hàng đợi còn sinh viên: lấy sinh viên ở đầu hàng đợi, chọn giảng viên tiếp theo chưa từng đề xuất; nếu giảng viên chưa đầy quota thì tạm nhận; nếu đã đầy thì tìm sinh viên có hạng thấp nhất hiện tại qua `getWorstMatch` và so sánh bằng `isBetterMatch`. Nếu sinh viên mới tốt hơn thì thay thế và đẩy sinh viên bị loại trở lại hàng đợi.
5. Nếu không có sinh viên nào tốt hơn và sinh viên hiện tại vẫn còn nguyện vọng kế tiếp thì đưa sinh viên hiện tại trở lại hàng đợi.

### 1.8. Công thức hoặc mã giả
```text
Thủ tục MATCH(studentPrefs, lecturerPrefs, lecturerQuotas):
  rankMatrix <- PRECALCULATE_RANKS(lecturerPrefs)
  queue <- tất cả studentId có studentPrefs[studentId] khác rỗng
  lecturerMatches[L] <- [], nextIdx[S] <- 0
  Trong khi queue khác rỗng:
    S <- POP(queue)
    Nếu nextIdx[S] >= LENGTH(studentPrefs[S]): tiếp tục
    L <- studentPrefs[S][nextIdx[S]]; nextIdx[S] <- nextIdx[S] + 1
    quota <- lecturerQuotas[L] ?? 0
    Nếu quota <= 0:
      Nếu nextIdx[S] < LENGTH(studentPrefs[S]): PUSH(queue, S)
      tiếp tục
    Nếu LENGTH(lecturerMatches[L]) < quota:
      APPEND(lecturerMatches[L], S)
    Ngược lại:
      worst <- ARGMAX_{X in lecturerMatches[L]} (rankMatrix[L][X] ?? INF)
      Nếu rankMatrix[L][S] < rankMatrix[L][worst]:
        THAY worst bằng S trong lecturerMatches[L]
        Nếu nextIdx[worst] < LENGTH(studentPrefs[worst]): PUSH(queue, worst)
      Ngược lại nếu nextIdx[S] < LENGTH(studentPrefs[S]):
        PUSH(queue, S)
  Trả về studentMatches (cặp S -> L)
```

### 1.9. Kết quả đầu ra
Mảng ánh xạ `studentMatches` biểu diễn cặp ghép giữa từng sinh viên và giảng viên được phân bổ. Trong kiến trúc Smart-Thesis, kết quả chạy tự động chỉ đóng vai trò bản nháp hoặc đề xuất hỗ trợ điều phối cho đến khi quản trị viên hoặc trưởng khoa ghi nhận vào bảng đăng ký chính thức.

### 1.10. Cách tích hợp vào hệ thống
Lớp `GaleShapleyMatcher` nằm độc lập tại tầng Domain của module `Registration`, được bao bọc bởi `AllocationService`, giao diện `admin/allocation.php` và tác vụ `cron/check_deadline.php` (kích hoạt tự động khi đóng đợt nếu bật cờ chưa chạy `auto_assignment_executed`).

### 1.11. Ưu điểm
Mã nguồn thuật toán sạch, hoàn toàn thuần PHP có kiểu dữ liệu chặt chẽ, sử dụng bảng băm thứ hạng giúp tránh vòng lặp lồng nhau khi so sánh ứng viên và tách biệt hoàn toàn khỏi SQL.

### 1.12. Hạn chế
Theo ghi nhận tại tài liệu `BUSINESS_WORKFLOW_TRACEABILITY.md`, các kiểm thử đặc tính phân bổ hiện mới chạy trên 50 thị trường tổng hợp (synthetic markets) và chưa chứng minh được định lý ổn định tổng quát khi có sự can thiệp đồng thời của gán cứng (fixed assignments) và điều chỉnh thủ công ngoài thuật toán.

### 1.13. Phương pháp đánh giá hiệu quả
Hệ thống kiểm chứng thông qua bộ kiểm thử đặc tính phân bổ (allocation property-based tests) nhằm xác minh ràng buộc không vượt quota và không tồn tại cặp chặn trong tập dữ liệu thử nghiệm tổng hợp.

### 1.14. Bằng chứng triển khai
- Lớp miền thuần túy: `src/modules/Registration/Domain/GaleShapleyMatcher.php` (`match`, `precalculateRanks`, `getWorstMatch`, `isBetterMatch`).
- Dịch vụ và điểm kích hoạt: `src/services/AllocationService.php`, `src/services/StableMarriageMatcher.php`, `src/services/AutoAssignmentService.php`, `src/admin/allocation.php`, `src/cron/check_deadline.php`.

---

## 2. Phương pháp lập lịch CSP và tối ưu hội đồng bảo vệ

### 2.1. Bài toán cần giải quyết
Hệ thống cần giải quyết hai bài toán tổ hợp trong khâu tổ chức bảo vệ: thứ nhất là sắp lịch thời gian và phòng bảo vệ cho các đăng ký đủ điều kiện mà không trùng lịch hay vi phạm nguyên tắc giảng viên hướng dẫn không ngồi hội đồng sinh viên mình hướng dẫn; thứ hai là đề xuất phân công thành viên hội đồng (Chủ tịch, Thư ký, Phản biện, Ủy viên) thỏa quy chế và cân bằng tải.

### 2.2. Hạn chế của phương pháp truyền thống
Việc xếp hội đồng và chia ca thủ công khi số lượng sinh viên lớn dễ dẫn đến trùng phòng, trùng khung giờ của giảng viên hoặc dồn quá nhiều sinh viên vào một hội đồng.

### 2.3. Cơ sở lý thuyết
Bài toán xếp hội đồng và lập lịch được mô hình hóa dưới dạng bài toán Thỏa mãn Ràng buộc (Constraint Satisfaction Problem – CSP), kết hợp kỹ thuật kiểm tra ràng buộc tất định (Deterministic Greedy Constraint Checking) ở `CspSchedulePlanner` và tìm kiếm quay lui có cắt tỉa kèm tối ưu hóa cục bộ (Backtracking Search with Pruning + Bounded Single-Move Local Search) ở `CouncilOptimizer`.

### 2.4. Lý do lựa chọn
Việc tách lớp kiểm tra lịch thuần túy (`CspSchedulePlanner`) khỏi lớp tối ưu đề xuất hội đồng (`CouncilOptimizer` với phiên bản thuật toán `1.1.0`) cho phép lập lịch nhanh các ca 45 phút mà vẫn hỗ trợ Trưởng khoa xem xét nhiều phương án phân công có cân bằng tải.

### 2.5. Dữ liệu đầu vào
- Với `CspSchedulePlanner::plan`: danh sách mã đăng ký `registrationIds`, danh sách giảng viên hoạt động `lecturerIds`, danh sách phòng `rooms` (mặc định `701`, `702`, `Lab1`), ánh xạ người hướng dẫn `supervisorByRegistration`, và cấu hình ngày bắt đầu, số ca mỗi ngày, thời lượng ca (mặc định 45 phút), sĩ số mỗi đợt (mặc định 4 đăng ký/ca).
- Với `CouncilOptimizer::recommend`: `Snapshot` dữ liệu học vụ của khoa/đợt, `CouncilPolicy`, danh sách đăng ký cần xếp và cờ tối ưu cân bằng tải (`optimizeBalance`, `balanceTrack`).

### 2.6. Nguyên lý hoạt động
`CspSchedulePlanner` duyệt từng đăng ký theo nhóm phiên (session batch), kiểm tra điều kiện đủ ít nhất 3 giảng viên không trùng người hướng dẫn, phân chia ca Sáng (`07:30–10:30`) và Chiều (`13:30–16:30`) qua các phòng kế tiếp nhau. Trong khi đó, `CouncilOptimizer` sử dụng tìm kiếm quay lui theo giới hạn nút `searchLimit` để dựng các tổ hợp hội đồng hợp lệ, sau đó chạy tìm kiếm cục bộ hoán đổi/chuyển đơn lẻ có giới hạn để cực tiểu hóa tổng bình phương chênh lệch tải (`MIN_SUM_SQUARED`).

### 2.7. Quy trình xử lý
1. Kiểm tra tính hợp lệ tối thiểu: số giảng viên khả dụng phải ít nhất bằng 3, danh sách phòng và đăng ký khác rỗng.
2. Tại `CspSchedulePlanner`: nhóm tuần tự các đăng ký (tối đa `batchSize = 4` sinh viên/đợt), loại trừ giảng viên hướng dẫn khỏi tập ứng viên hội đồng của các sinh viên trong đợt đó; nếu có ít nhất 3 giảng viên còn lại thì phân bổ vào ca Sáng/Chiều và phòng kế tiếp, cập nhật con trỏ phòng/ngày khi hết khung giờ.
3. Tại `CouncilOptimizer`: đánh giá các gán ghép hợp lệ trong `searchLimit`, áp dụng chính sách hội đồng (`CouncilPolicy`), chấm điểm phương án bằng tiêu chí cân bằng tải (tổng bình phương tải công tác của hội đồng hoặc giảng viên), trả về khuyến nghị trạng thái tham khảo kèm metadata kiểm soát phiên bản `1.1.0`.

### 2.8. Công thức hoặc mã giả
```text
Thủ tục PLAN_SCHEDULE(registrations, lecturers, rooms, supervisors):
  Nếu COUNT(lecturers) < 3 hoặc rỗng: trả về schedules = [], unscheduled = registrations
  Khởi tạo con trỏ slot, danh sách batch gồm tối đa 4 đăng ký:
  Với mỗi đăng ký R chưa xếp:
    sup <- supervisors[R]
    Nếu số giảng viên không nằm trong (batch_supervisors U {sup}) >= 3:
      thêm R vào batch hiện tại
    Khi batch đủ 4 hoặc sang nhóm mới:
      chọn khung giờ (Sáng 07:30-10:30 hoặc Chiều 13:30-16:30) và phòng rooms[idx]
      gán giờ [start + 45p * vị trí] cho từng R trong batch
```
Tiêu chí tối ưu cân bằng tải trong `CouncilOptimizer`: cực tiểu hóa hàm mục tiêu `MIN_SUM_SQUARED = SUM(load_i^2)` trên tập các đơn vị tải thuộc hội đồng hợp lệ.

### 2.9. Kết quả đầu ra
`CspSchedulePlanner` trả về mảng `schedules`, số lượng đợt và danh sách `unscheduled` kèm lý do nếu vi phạm ràng buộc. `CouncilOptimizer` trả về phương án đề xuất hội đồng (`AI_SUGGESTED` / khuyến nghị DDSS) đòi hỏi người có thẩm quyền xem xét và Trưởng khoa phê duyệt bằng token phê duyệt lịch mới có hiệu lực chính thức.

### 2.10. Cách tích hợp vào hệ thống
Tích hợp qua `src/services/CouncilScheduler.php`, giao diện `admin/council-scheduler.php`, `dean/committees.php`, `dean/manage_schedules.php` và endpoint DDSS trong `DdssService.php`.

### 2.11. Ưu điểm
Đảm bảo nguyên tắc xung đột lợi ích (người hướng dẫn không chấm hội đồng của sinh viên mình hướng dẫn) và cơ chế tách rõ kết quả tính toán đề xuất khỏi bản ghi lịch chính thức.

### 2.12. Hạn chế
`CspSchedulePlanner` thực chất là bộ giải lập lịch tham lam theo lô có kiểm tra ràng buộc tất định chứ không thực hiện quay lui toàn cục trên biến phòng và thời gian; thuật toán tìm kiếm quay lui đầy đủ hơn nằm trong `CouncilOptimizer` nhưng lại bị chặn bởi ngưỡng `searchLimit` để kiểm soát độ phức tạp.

### 2.13. Phương pháp đánh giá hiệu quả
Đánh giá thông qua các kịch bản kiểm thử đơn vị về phát hiện trùng phòng, loại trừ người hướng dẫn và không vượt ngân sách tìm kiếm trong bộ kiểm thử Defense và DDSS.

### 2.14. Bằng chứng triển khai
- Domain Defense: `src/modules/Defense/Domain/CspSchedulePlanner.php` (`plan`, khung Sáng 07:30–10:30, Chiều 13:30–16:30, 45 phút/ca).
- Domain DDSS Optimizer: `src/modules/Ddss/Domain/CouncilOptimizer.php` (`ALGORITHM_VERSION = '1.1.0'`, `MIN_SUM_SQUARED`, tìm kiếm quay lui + tìm kiếm cục bộ).
- Service và UI: `src/services/CouncilScheduler.php`, `src/admin/council-scheduler.php`, `src/dean/manage_schedules.php`.

---

## 3. Tìm kiếm ngữ nghĩa và xếp hạng lai Lexical–Semantic

### 3.1. Bài toán cần giải quyết
Sinh viên tìm kiếm đề tài bằng ngôn ngữ tự nhiên tiếng Việt hoặc tiếng Anh thường gặp tình trạng không khớp chính xác từng từ khóa với tiêu đề hoặc mô tả đề tài trong cơ sở dữ liệu, dẫn đến bỏ sót đề tài phù hợp hoặc quá tải khi đọc danh mục thủ công.

### 3.2. Hạn chế của phương pháp truyền thống
Truy vấn SQL `LIKE %keyword%` không tính trọng số mức độ liên quan, không phân biệt độ hiếm của thuật ngữ, không nhận diện được độ tương đồng về ngữ nghĩa và dễ để lộ đề tài ngoài phạm vi nếu lọc sai thứ tự.

### 3.3. Cơ sở lý thuyết
Hệ thống kết hợp hai hướng tiếp cận truy hồi thông tin:
- Truy hồi từ vựng chuẩn (Lexical Retrieval) bằng mô hình Okapi BM25 (`k1 = 1.2`, `b = 0.75`) có tăng trọng số tiêu đề (`1.5x`) và mô hình Vector Space TF-IDF tính độ tương đồng cosin.
- Truy hồi lai (Hybrid Retrieval) kết hợp điểm chuẩn hóa min-max giữa BM25 và tương đồng cosin của vector embedding với hệ số cân bằng `alpha = 0.5`.

### 3.4. Lý do lựa chọn
Kiến trúc đa tầng cho phép giữ lại khả năng giải thích rõ ràng các từ khóa khớp (`matched_terms`, `matched_fields`) đồng thời duy trì cơ chế hạ cấp an toàn (graceful degradation) về BM25 thuần túy khi nhà cung cấp ngữ nghĩa bên ngoài gián đoạn hoặc hết ngân sách thời gian.

### 3.5. Dữ liệu đầu vào
Danh tính tác nhân đã xác thực `UserIdentity`, chuỗi truy vấn thô `queryText` (giới hạn 2.000 ký tự tại lớp `StudentTopicIntelligence`), bộ lọc học vụ (`type`, `status`), giới hạn kết quả `limit` (chặn trong `[1, 50]`), và chế độ tìm kiếm ưu tiên (`LEXICAL_BM25`, `LEXICAL_TFIDF`, `SEMANTIC_REAL`, `HYBRID_REAL`).

### 3.6. Nguyên lý hoạt động
Điểm cốt lõi mang tính bất biến của module `Intelligence` là **Ủy quyền trước, Truy hồi sau** (`Actor -> Authorization -> Candidate Scope -> Retrieval`): mọi ứng viên đề tài phải được lọc phạm vi hiển thị hợp lệ và gắn mã định danh phạm vi `AI02-AUTH-SCOPE-V1` (SHA-256 trên payload chuẩn hóa khóa) trước khi bất kỳ phép tính điểm xếp hạng hay gọi mô hình AI nào được thực thi.

### 3.7. Quy trình xử lý
1. Xác thực và giới hạn tần suất truy cập (`RateLimiter`: tối đa 10 lượt trong 60 giây cho khóa `ai_suggest` tại `StudentTopicIntelligence`, nếu vượt sẽ hạ xuống `LEXICAL_BM25`).
2. Lấy danh sách đề tài hợp lệ trong phạm vi cho phép qua `AuthorizedTopicCandidateSourceInterface` và tạo chữ ký phạm vi `deriveAuthorizationScopeId`.
3. Thực hiện phân tách từ Unicode kèm song từ (word + bigram) trên văn bản tiếng Việt/Latin tại `Bm25TopicSearchIndex::tokenize` hoặc `TfIdfTopicSearchIndex::tokenize`.
4. Tính điểm BM25 cho các đề tài được phép; nếu yêu cầu `SEMANTIC_REAL` hoặc `HYBRID_REAL`, thiết lập ngân sách tối đa `MAX_INFERENCE_TIME_MS = 5000.0` ms và tối đa `MAX_INFERENCE_CANDIDATE_CALLS = 20` lượt nhúng ứng viên.
5. Nếu vượt ngân sách (`BUDGET_EXHAUSTED`) hoặc lỗi provider (`GEMINI_UNAVAILABLE`), chế độ `HYBRID_REAL` tự động hạ cấp về `LEXICAL_BM25` và ghi rõ trạng thái `degraded = true` trong `RetrievalProvenance`; riêng `SEMANTIC_REAL` khi lỗi provider không do ngân sách sẽ trả về `UNAVAILABLE` thay vì mạo danh tìm kiếm ngữ nghĩa.

### 3.8. Công thức hoặc mã giả
Trong `Bm25TopicSearchIndex`:
- IDF làm trơn Robertson–Spärck Jones: `IDF(q) = max(0.1, ln(1 + (N - df(q) + 0.5) / (df(q) + 0.5)))`
- Trọng số từ khóa có tăng hệ số tiêu đề `titleBoost` (`1.5` nếu xuất hiện trong tiêu đề, ngược lại `1.0`):
  `s_term = IDF(q) * ((tf * (k1 + 1)) / (tf + k1 * (1 - b + b * dl / avgdl))) * titleBoost`
- Chuẩn hóa đơn điệu về khoảng `(0, 1)`: `normScore = score / (score + 2.0)`
Trong `RetrieveRelevantTopics`:
- Chuẩn hóa min-max theo truy vấn `normalizeScores`: `(v - min) / (max - min)`
- Điểm lai `HYBRID_REAL`: `Score_hybrid = 0.5 * Lex_norm + 0.5 * Sem_norm` (được gắn nhãn nguồn `'DESIGN_HEURISTIC'`).

### 3.9. Kết quả đầu ra
Mảng các `RankedTopicCandidate` kèm thứ hạng, điểm số, lời giải thích thành phần, thuật ngữ khớp và bản ghi `RetrievalProvenance` nêu rõ mô hình thực sự đã chạy (`provider`, `model`, `evidence_class`, `degraded`, `fallback_reason`).

### 3.10. Cách tích hợp vào hệ thống
`RetrieveRelevantTopics` được ghép nối bởi `SemanticSimilarityService`, `RecommendTopicsForStudent` và dịch vụ giao diện `StudentTopicIntelligence` phục vụ trang gợi ý và tìm kiếm đề tài sinh viên.

### 3.11. Ưu điểm
Ngăn chặn hoàn toàn nguy cơ rò rỉ đề tài không hợp lệ qua tìm kiếm toàn cục; đảm bảo không đánh tráo kết quả từ khóa thành kết quả AI ngữ nghĩa; tách từ bigram hỗ trợ tiếng Việt khá ổn định mà không cần mô hình tách từ nặng.

### 3.12. Hạn chế
Vòng lặp gọi `embedTopic` trên tối đa 20 ứng viên khi chạy truy hồi ngữ nghĩa trực tiếp tại `RetrieveRelevantTopics` chịu giới hạn nghiêm ngặt về độ trễ và hạn mức API; khi Qdrant hoặc vector lưu trữ sẵn ở `topics.description_vector` chưa khớp chuẩn `GEMINI_SEARCH_V1` thì hệ thống phải tái tạo vector hoặc rơi về BM25.

### 3.13. Phương pháp đánh giá hiệu quả
Mã nguồn tích hợp kiểm thử hợp đồng nguồn gốc truy hồi (`RetrievalProvenance`), kiểm thử giới hạn ngân sách thời gian, và bảng thử nghiệm ngoại tuyến `benchmark_retrieval_suite.php` (đo trên dữ liệu kiểm thử cục bộ, không công bố làm hiệu năng thực tế toàn trường).

### 3.14. Bằng chứng triển khai
- Ứng dụng truy hồi & lai: `src/modules/Intelligence/Application/RetrieveRelevantTopics.php`, `SemanticSimilarityService.php`, `RecommendTopicsForStudent.php`.
- Chỉ mục từ vựng: `src/modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php`, `TfIdfTopicSearchIndex.php`.
- Dịch vụ sản phẩm: `src/services/StudentTopicIntelligence.php`.

---

## 4. Biểu diễn văn bản Text Embedding đa mô hình

### 4.1. Bài toán cần giải quyết
Để đo lường độ tương đồng ngữ nghĩa giữa truy vấn học thuật và mô tả đề tài hoặc kiểm tra trùng lặp đề tài vượt ra ngoài phạm vi từ khóa bề mặt, hệ thống cần chuyển đổi văn bản tự do sang các vector số thực trong không gian nhiều chiều.

### 4.2. Hạn chế của phương pháp truyền thống
Các biểu diễn túi từ (Bag-of-Words) hay TF-IDF có chiều thưa rất lớn, đồng thời không biểu diễn được quan hệ đồng nghĩa hoặc ngữ cảnh giữa các cụm từ học thuật tương đương.

### 4.3. Cơ sở lý thuyết
Hệ thống sử dụng hai đường dẫn biểu diễn vector tách biệt hoàn toàn về mặt không gian vector (không trộn lẫn kích thước và chuẩn hóa):
- Nhánh đám mây sản phẩm (`GeminiEmbeddingAdapter`): gọi mô hình `models/gemini-embedding-2` tạo vector 768 chiều.
- Nhánh dịch vụ nội bộ Docker (`LocalEmbeddingAdapter` kết nối `docker/embedding/app.py`): sử dụng mô hình đa ngôn ngữ `intfloat/multilingual-e5-small` với Mean Pooling và chuẩn hóa L2 cho vector 384 chiều.

### 4.4. Lý do lựa chọn
Mô hình E5 đa ngôn ngữ kích thước nhỏ cho phép chạy ngoại tuyến trong container CPU nội bộ có khóa phiên bản cứng (`fd1525a9fd15316a2d503bf26ab031a61d056e98`), trong khi Gemini embedding cung cấp năng lực biểu diễn ngữ nghĩa quy mô lớn hơn khi có kết nối mạng và khóa API hợp lệ.

### 4.5. Dữ liệu đầu vào
- Với Gemini tài liệu: `title: <tiêu đề đã khử PII> | text: <mô tả đã khử PII>`. Với Gemini truy vấn: `task: search result | query: <truy vấn đã khử PII>`.
- Với E5 nội bộ: văn bản đầu vào cắt tối đa `MAX_TOKENS = 512`, gắn tiền tố quy chuẩn của họ E5 (`query: ` hoặc `passage: `), kiểm tra tham chiếu mô hình và hàm băm trọng số SHA-256 (`EXPECTED_MANIFEST_SHA256`, `EXPECTED_WEIGHTS_SHA256`).

### 4.6. Nguyên lý hoạt động
Cả hai bộ chuyển đổi đều xuất ra đối tượng `EmbeddingVector` bất biến có gắn kèm định danh mô hình, số chiều và tính toán độ tương đồng cosin nội tại. Lớp `DefaultSemanticProvider` tuyệt đối không so sánh hoặc cắt ghép vector chéo mô hình (ví dụ: vector E5 384 chiều hay vector 768 chiều cũ không phải `GEMINI_SEARCH_V1` sẽ bị coi là lạc hậu và từ chối so khớp).

### 4.7. Quy trình xử lý
1. Khử định danh và cắt độ dài văn bản thô tại `DefaultSemanticProvider::safeText` (tối đa 4.000 ký tự).
2. Kiểm tra bộ nhớ đệm dẫn xuất trong cột `topics.description_vector`: đối chiếu `provider`, `model`, `dimension = 768`, `format_version = 'GEMINI_SEARCH_V1'`, `content_hash = sha256(text)` và `provenance = 'REAL_REMOTE_MODEL'`.
3. Nếu đệm hợp lệ và khác vector không, trả về ngay không gọi API; nếu hết hạn hoặc sai cấu trúc, gọi adapter để nhúng mới và cập nhật có điều kiện (`WHERE id=? AND title=? AND description=?`).
4. Với dịch vụ nội bộ `docker/embedding/app.py`: nạp tokenizer và trọng số ONNX/PyTorch đã xác minh checksum, thực hiện forward pass, Mean Pooling theo attention mask và chuẩn hóa vector đơn vị L2.

### 4.8. Công thức hoặc mã giả
Phép Mean Pooling và chuẩn hóa L2 trong dịch vụ nội bộ:
$$v_{mean} = \frac{\sum_{i=1}^{L} h_i \cdot m_i}{\max\left(\sum_{i=1}^{L} m_i, 1\right)}, \qquad \hat{v} = \frac{v_{mean}}{\max(\|v_{mean}\|_2, 10^{-12})}$$
trong đó $h_i$ là hidden state tại token $i$ và $m_i \in \{0, 1\}$ là attention mask.

### 4.9. Kết quả đầu ra
Đối tượng `EmbeddingVector` chứa mảng số thực chuẩn hóa độ dài 768 (`models/gemini-embedding-2`) hoặc 384 (`intfloat/multilingual-e5-small`), hoặc ngoại lệ `EmbeddingUnavailable` nếu cấu hình sai mô hình, hết ngân sách hoặc dịch vụ ngoại tuyến.

### 4.10. Cách tích hợp vào hệ thống
`DefaultSemanticProvider` bao bọc `GeminiEmbeddingAdapter` cho luồng sản phẩm (`StudentTopicIntelligence`), còn `LocalEmbeddingAdapter` giao tiếp HTTP với microservice Python (`docker/embedding/app.py`) phục vụ đường dẫn embedding nội bộ và kiểm thử Qdrant.

### 4.11. Ưu điểm
Kiểm soát chặt nguồn gốc vector (`REAL_REMOTE_MODEL` vs `UNVERIFIED`), khóa chặt phiên bản và băm tệp trọng số cho mô hình cục bộ, và cache theo hàm băm nội dung giúp giảm trùng lặp gọi API.

### 4.12. Hạn chế
Theo `CAPABILITY_STATE_MATRIX.md`, luồng gọi Gemini thực tế từng ghi nhận lỗi `FAILED_HTTP_429` nên khả năng nhúng từ xa phụ thuộc hoàn toàn vào hạn mức khóa API bên thứ ba; đồng thời hệ thống không tự fallback từ Gemini sang E5 trong sản phẩm (`DefaultSemanticProvider` ném `PRODUCT_PROVIDER_FORBIDDEN` nếu ép đổi nhà cung cấp) nhằm bảo toàn tính đồng nhất không gian vector.

### 4.13. Phương pháp đánh giá hiệu quả
Kiểm tra tương thích định dạng vector, phát hiện vector không hoặc cache cũ trong `test_ai_code_flow01.php`, và kiểm chứng khóa SHA-256 của mô hình nội bộ E5.

### 4.14. Bằng chứng triển khai
- Adapter PHP: `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`, `LocalEmbeddingAdapter.php`, `DefaultSemanticProvider.php`.
- Dịch vụ Python nội bộ: `docker/embedding/app.py`, `docker/embedding/download_model.py`.

---

## 5. Cơ sở dữ liệu vector Qdrant

### 5.1. Bài toán cần giải quyết
Khi tập đề tài mở rộng qua nhiều đợt học kỳ, việc tính khoảng cách cosin tuần tự trên toàn bộ vector trong PHP hoặc lưu chuỗi JSON trong MySQL không đáp ứng tốt khả năng tìm kiếm lân cận gần nhất (Nearest Neighbor Search) với độ trễ thấp và lọc metadata kết hợp.

### 5.2. Hạn chế của phương pháp truyền thống
MySQL 8 tiêu chuẩn không hỗ trợ chỉ mục chỉ số vector chuyên dụng (ANN/HNSW), còn việc nạp hàng nghìn vector dạng JSON vào bộ nhớ PHP để quét tuyến tính tiêu tốn nhiều RAM và CPU trên mỗi yêu cầu HTTP.

### 5.3. Cơ sở lý thuyết
Qdrant lưu trữ các vector điểm dữ liệu kèm payload phân tầng và xây dựng chỉ mục đồ thị phân cấp HNSW (Hierarchical Navigable Small World) cho truy vấn tương đồng cosin lân cận gần đúng với độ phức tạp truy vấn cận logarit.

### 5.4. Lý do lựa chọn
Qdrant cung cấp REST API nhẹ qua JSON/HTTP tương thích trực tiếp với cURL của PHP mà không đòi hỏi extension nhị phân phức tạp, dễ đóng gói thành container phụ thuộc trong kiến trúc Docker Compose.

### 5.5. Dữ liệu đầu vào
- Vector điểm `EmbeddingVector` (gắn ID đề tài, tên collection đặt tách theo mô hình và số chiều, ví dụ `thesis-models_gemini-embedding-2-768`).
- Payload đi kèm tối thiểu (không chứa thông tin định danh cá nhân): mã đề tài, loại đề tài, trạng thái duyệt.
- Vector truy vấn và các bộ lọc metadata hợp lệ trước khi tìm kiếm.

### 5.6. Nguyên lý hoạt động
`QdrantVectorSearchAdapter` thực hiện giao tiếp REST với dịch vụ Qdrant (`createCollection`, `upsert`, `search`, kiểm tra health), luôn gắn thêm bộ lọc thuộc tính hợp lệ trong truy vấn tìm kiếm và buộc `limit` nằm trong giới hạn cho phép.

### 5.7. Quy trình xử lý
1. Kiểm tra tồn tại collection đích ứng với đúng kích thước vector (`dimension`) và độ đo `Cosine`; tạo mới nếu chưa có.
2. Khi đồng bộ chỉ mục đề tài: đẩy cặp `(id, vector, payload_minimal)` thông qua thao tác `upsert` vào Qdrant.
3. Khi truy vấn lân cận: gửi vector truy vấn kèm bộ lọc phạm vi và ngưỡng điểm `minScore` tới endpoint `/collections/{name}/points/search`.
4. Nếu dịch vụ Qdrant ngừng hoạt động hoặc quá thời gian chờ, adapter trả về trạng thái không khả dụng để tầng trên fallback hoặc thông báo an toàn mà không làm gián đoạn luồng CSDL quan hệ chính.

### 5.8. Công thức hoặc mã giả
Độ đo khoảng cách sử dụng trong Qdrant collection là Cosine Similarity trên vector chuẩn hóa:
$$\text{sim}(\mathbf{q}, \mathbf{d}) = \frac{\mathbf{q} \cdot \mathbf{d}}{\|\mathbf{q}\|_2 \|\mathbf{d}\|_2}$$

### 5.9. Kết quả đầu ra
Danh sách các điểm trả về gồm `topic_id`, điểm `score` và payload rút gọn, luôn được đối chiếu lại quyền hiển thị trên CSDL Core trước khi hiển thị cho người dùng.

### 5.10. Cách tích hợp vào hệ thống
`QdrantVectorSearchAdapter` triển khai cổng `VectorSearchPortInterface` của module `Intelligence`, kết nối vào `RetrieveRelevantTopics` và kịch bản đo thử nghiệm cục bộ.

### 5.11. Ưu điểm
Tách hoàn toàn kho chỉ mục vector dẫn xuất khỏi bảng quan hệ chuẩn `topics`, đảm bảo CSDL MySQL luôn là nguồn chân lý duy nhất và không mang gánh nặng truy vấn ANN.

### 5.12. Hạn chế
Theo `CAPABILITY_STATE_MATRIX.md` (AI-04, AI-05), Qdrant mới được kiểm chứng cục bộ trên tập thử nghiệm nhỏ (50 điểm dữ liệu trong môi trường E2, chỉ có độ trễ tìm kiếm cục bộ); các luồng UI gợi ý hiện tại qua `StudentTopicIntelligence` vẫn sử dụng chủ yếu bộ nhớ đệm vector từ `topics.description_vector` và BM25 nên đường dẫn Qdrant chủ yếu phục vụ nghiên cứu và mở rộng quy mô.

### 5.13. Phương pháp đánh giá hiệu quả
Đo kiểm tích hợp E2 trên container Qdrant cục bộ với 50 vector điểm (chỉ phản ánh năng lực thao tác upsert/search cục bộ, chưa chứng minh độ chính xác hay năng lực trên kho dữ liệu thực tế lớn).

### 5.14. Bằng chứng triển khai
- Adapter và cổng kết nối: `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php`, `src/modules/Intelligence/Domain/Port/VectorSearchPortInterface.php`.
- Kiểm thử: `src/modules/Intelligence/Tests/benchmark_telemetry_cost_suite.php`, kịch bản kiểm thử E2 được ghi nhận tại `docs/report/CAPABILITY_STATE_MATRIX.md`.

---

## 6. Tích hợp mô hình Gemini và chính sách khử định danh

### 6.1. Bài toán cần giải quyết
Khi gửi nội dung học thuật tới dịch vụ đám mây của bên thứ ba (Google Gemini API), hệ thống đối mặt với rủi ro rò rỉ thông tin định danh cá nhân (PII) của sinh viên/giảng viên và nguy cơ sử dụng mô hình sinh văn bản (LLM) vượt thẩm quyền học vụ.

### 6.2. Hạn chế của phương pháp truyền thống
Việc gọi trực tiếp các API đám mây từ controller PHP với nguyên văn dữ liệu từ CSDL làm lộ họ tên, email, mã số sinh viên, số điện thoại và số căn cước ra ngoài hạ tầng nhà trường, đồng thời dễ làm ứng dụng treo theo lỗi mạng hoặc hết hạn mức API.

### 6.3. Cơ sở lý thuyết
Hệ thống thiết lập kiến trúc cổng kiểm soát ba lớp kết hợp xử lý lỗi độc lập (Failure-Independent AI Port):
1. Kiểm soát năng lực cho phép qua danh sách trắng tĩnh (`AiExternalProcessingPolicy`).
2. Khử định danh văn bản đa pha bằng biểu thức chính quy và từ điển tên riêng (`DataRedactionService`).
3. Giới hạn ngân sách thực thi theo thời gian thực (`hrtime`) và chế độ bất biến `DefaultSemanticProvider`.

### 6.4. Lý do lựa chọn
Chính sách này cân bằng giữa nhu cầu tận dụng sức mạnh nhúng ngữ nghĩa của `models/gemini-embedding-2` và yêu cầu bảo vệ dữ liệu cá nhân, đồng thời ngăn chặn dứt điểm các tính năng sinh văn bản tự do (`topic_analysis`, `outline_analysis`, `generative_chat`) gửi dữ liệu khi chưa được cấp phép.

### 6.5. Dữ liệu đầu vào
- Chuỗi văn bản thô (tiêu đề, mô tả đề tài, truy vấn tìm kiếm của sinh viên) kèm danh sách tên giảng viên/tác giả truy xuất từ bảng `users`.
- Định danh năng lực yêu cầu xử lý ngoài (`capability` string) truyền vào `AiExternalProcessingPolicy::requireAllowed`.

### 6.6. Nguyên lý hoạt động
Theo `AiExternalProcessingPolicy.php`, chỉ có đúng hai năng lực được phép gọi xử lý ngoài là `student_topic_query` và `topic_embedding` (trạng thái `PROCESSING_ALLOWED`); các năng lực sinh chữ hoặc phân tích hồ sơ như `topic_analysis`, `outline_analysis`, `generative_chat` bị từ chối cứng (`PROCESSING_DENIED`), còn mọi năng lực khác rơi vào trạng thái chờ phê duyệt (`PROCESSING_POLICY_PENDING`). Trước khi gửi ra `GeminiEmbeddingAdapter`, văn bản đi qua `DataRedactionService` để thay thế mẫu PII và tên người cụ thể bằng token ẩn danh.

### 6.7. Quy trình xử lý
1. Kiểm tra `AiExternalProcessingPolicy::requireAllowed($capability)`; ném ngoại lệ ngay nếu không thuộc danh sách `PROCESSING_ALLOWED`.
2. Loại bỏ thẻ HTML (`strip_tags`), cắt giới hạn tối đa 2.000 hoặc 4.000 ký tự.
3. Chạy `DataRedactionService::redact()`: thay lần lượt email thành `[EMAIL_REDACTED]`, chuỗi 8–12 chữ số căn cước/mã định danh thành `[ID_CARD_REDACTED]`, số điện thoại Việt Nam (`+84`/`0...`) thành `[PHONE_REDACTED]`, mã sinh viên dạng `[A-Z]{2,4}[0-9]{4,8}` thành `[STUDENT_ID_REDACTED]`.
4. Chạy `DataRedactionService::redactNames()`: xóa chính xác họ tên của giảng viên hoặc sinh viên liên quan thành `[USER_REDACTED]`.
5. Gửi HTTP POST kèm khóa xác thực tới `https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent` với cấu trúc payload tách `title` và `text` dưới ngưỡng deadline `hrtime`.

### 6.8. Công thức hoặc mã giả
```text
Hàm SAFE_PROCESS_EXTERNAL(capability, rawText, authorNames):
  Nếu policyStatus(capability) != PROCESSING_ALLOWED:
    NÉM NGOẠI LỆ DomainException("EXTERNAL_AI_PROCESSING_DENIED")
  text <- CẮT_CHUỖI(LOẠI_HTML(rawText), maxLen)
  text <- REGEX_MASK(text, {EMAIL, ID_CARD, PHONE, STUDENT_ID})
  text <- DICT_NAME_MASK(text, authorNames -> "[USER_REDACTED]")
  GỌI GeminiEmbeddingAdapter::embedContent(text, deadline)
```

### 6.9. Kết quả đầu ra
Vector nhúng 768 chiều hợp lệ (`EmbeddingVector`) hoặc lỗi có kiểm soát để lớp ứng dụng chuyển sang tìm kiếm từ khóa BM25 mà không trả về mã lỗi HTTP 500 cho trang học vụ chính.

### 6.10. Cách tích hợp vào hệ thống
`AiExternalProcessingPolicy` và `DataRedactionService` được gọi bắt buộc bên trong `DefaultSemanticProvider` và `AiPayloadProjection`. Riêng tệp legacy `src/includes/AiService.php` vẫn còn chứa tham chiếu endpoint sinh văn bản `models/gemini-2.0-flash:generateContent` và danh sách tên mô hình nhưng không còn là cổng sản phẩm chính của module `Intelligence`.

### 6.11. Ưu điểm
Cô lập rủi ro rò rỉ dữ liệu có cấu trúc; xử lý lỗi HTTP 429/mạng hoàn toàn tách biệt khỏi CSDL Core; đóng cứng các kênh LLM sinh nội dung chưa có cơ sở an toàn.

### 6.12. Hạn chế
Bản thân chú thích trong `AiPayloadProjection.php` thừa nhận trung thực: việc khử bằng biểu thức chính quy trên văn bản tự do chỉ đạt mức giảm thiểu rủi ro, chứ chưa bảo đảm chứng chỉ ẩn danh tuyệt đối cho tên riêng lạ hoặc ngữ cảnh gián tiếp trong đoạn mô tả tự do (`FREE_TEXT_NOT_PROVEN_ANONYMOUS`).

### 6.13. Phương pháp đánh giá hiệu quả
Kiểm tra bằng test đơn vị và E2E `test_ai_code_flow01.php`, `test_ai_code_flow01_e2e.php`, `test_m82_intelligence_boundaries.php` nhằm xác minh không phát sinh yêu cầu ngoài đối với năng lực bị chặn và đảm bảo chuỗi PII bị thay thế trước khi tạo payload HTTP.

### 6.14. Bằng chứng triển khai
- Chính sách & khử định danh: `src/services/AiExternalProcessingPolicy.php`, `src/services/DataRedactionService.php`, `src/services/AiPayloadProjection.php`.
- Adapter Gemini & bao bọc: `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`, `DefaultSemanticProvider.php`, và tệp legacy `src/includes/AiService.php`.

---

## 7. Phân tích tiến độ và rủi ro học thuật

### 7.1. Bài toán cần giải quyết
Trong thời gian thực hiện đồ án kéo dài 10–12 tuần, giảng viên và khoa cần phát hiện sớm các đề tài có dấu hiệu đứt gãy tiến độ, ít tương tác báo cáo tuần hoặc chậm nộp các mốc quan trọng để có biện pháp hỗ trợ kịp thời thay vì chờ đến cận ngày bảo vệ.

### 7.2. Hạn chế của phương pháp truyền thống
Việc rà soát thủ công từng nhật ký sinh viên của hàng chục đồ án dễ bỏ sót các dấu hiệu trễ hạn dây chuyền hoặc không có thang cảnh báo đồng nhất giữa các giảng viên.

### 7.3. Cơ sở lý thuyết
Thay vì dùng mô hình học sâu hộp đen dễ suy diễn nhãn tâm lý hay kết luận cảm tính trái quy chế, Smart-Thesis triển khai cơ chế đánh giá sức khỏe tiến độ tất định dựa trên luật ngưỡng định lượng (`AnalyzeProjectHealth`), sản sinh tín hiệu tham khảo (`AI_SUGGESTED`) có khả năng giải trình tường minh từng chỉ số.

### 7.4. Lý do lựa chọn
Phương pháp tổng hợp chỉ số tất định bảo đảm tuân thủ tuyệt đối các giới hạn đạo đức nghề nghiệp của phân hệ Academic Intelligence: không chẩn đoán tâm lý hay gán nhãn tiêu cực nhân thân, mọi cảnh báo đều gắn trực tiếp với bằng chứng hoạt động và tuyệt đối không tự động thay đổi trạng thái học vụ.

### 7.5. Dữ liệu đầu vào
Đối tượng `ProjectActivityReadModel` lấy từ `SqlProjectHealthSource` gồm: số ngày từ báo cáo tuần cuối cùng (`daysSinceLastLog`), số báo cáo chờ phản hồi, tỷ lệ hoàn thành mốc, thời hạn đợt và danh sách đánh giá hiện trạng nhật ký.

### 7.6. Nguyên lý hoạt động
`AnalyzeProjectHealth` đọc danh sách hoạt động được ủy quyền theo từng đăng ký hoặc đồ án, chấm mức rủi ro tất định theo chuỗi điều kiện thời gian gián đoạn và trạng thái nộp bài, gắn kèm bộ tín hiệu chi tiết `ProjectHealthSignal` và phân loại mức (`ProjectHealthStatus`) thuần túy mang tính tư vấn cho giảng viên.

### 7.7. Quy trình xử lý
1. Kiểm tra quyền truy cập đồ án của tác nhân (`UserIdentity`).
2. Truy vấn dữ liệu hoạt động thực tế qua cổng `ProjectHealthSourceInterface`.
3. Đánh giá các ngưỡng trễ báo cáo tuần, số lượng phản hồi chậm, độ lệch so với mốc thời gian dự kiến.
4. Tính mức trạng thái tổng hợp (`ProjectHealthStatus`) và tạo đối tượng `ProjectHealthAssessment` gắn khuyến nghị hành động tham khảo (không phát sinh bất kỳ thao tác ghi nào lên bảng `registrations`, `grades` hay `submissions`).

### 7.8. Công thức hoặc mã giả
```text
Thủ tục ANALYZE_HEALTH(activityModel):
  signals <- []
  Kiểm tra khoảng cách ngày từ log gần nhất, số tuần liên tiếp thiếu báo cáo, trạng thái duyệt đề cương
  Phân loại ProjectHealthStatus theo tập luật ngưỡng tất định
  Trả về ProjectHealthAssessment(status, signals, advisoryNote = "ADVISORY_ONLY")
```

### 7.9. Kết quả đầu ra
Báo cáo tham khảo `ProjectHealthAssessment` hiển thị tín hiệu rủi ro và chuỗi sự kiện dẫn tới cảnh báo, đóng vai trò thông tin đầu vào cho chức năng hỗ trợ giảng viên chủ động liên hệ sinh viên.

### 7.10. Cách tích hợp vào hệ thống
Cài đặt tại tầng Application của module `Intelligence`, lấy dữ liệu từ `SqlProjectHealthSource`, xuất dữ liệu qua `IntelligenceBridge` cho dashboard giảng viên/trưởng khoa và phối hợp với tác vụ nhắc nhở định kỳ `cron/weekly_logbook_reminder.php`.

### 7.11. Ưu điểm
Minh bạch 100%, không phụ thuộc API bên ngoài, không chứa rủi ro bịa đặt thông tin của LLM (hallucination) và không xâm phạm quyền tự chủ ra quyết định của giảng viên.

### 7.12. Hạn chế
Phụ thuộc vào tính đầy đủ và trung thực của dữ liệu báo cáo tuần được nhập trên hệ thống; hiện chưa tích hợp mô hình học máy dự báo xác suất trượt thực nghiệm trên dữ liệu nhiều khóa do thiếu bộ nhãn kiểm chứng lịch sử.

### 7.13. Phương pháp đánh giá hiệu quả
Kiểm thử tính nhất quán trạng thái đầu ra, bảo đảm ranh giới không đột biến dữ liệu Core trong `test_m82_intelligence_boundaries.php` và các test unit của module `Intelligence`.

### 7.14. Bằng chứng triển khai
- Lớp phân tích & mô hình: `src/modules/Intelligence/Application/AnalyzeProjectHealth.php`, `Domain/Model/ProjectHealthAssessment.php`, `ProjectHealthSignal.php`, `ProjectHealthStatus.php`, `Domain/ReadModel/ProjectActivityReadModel.php`, `Infrastructure/Persistence/SqlProjectHealthSource.php`.
- Kiểm thử ranh giới: `src/tests/test_m82_intelligence_boundaries.php`.

---

## 8. Hệ hỗ trợ ra quyết định DDSS

### 8.1. Bài toán cần giải quyết
Trưởng khoa và Ban quản trị cần một hệ thống hỗ trợ điều phối quy mô toàn khoa/đợt để theo dõi phễu tiến độ sinh viên qua từng giai đoạn, giám sát tải hướng dẫn của giảng viên theo học hàm/học vị, cân đối phân bổ kỹ năng sinh viên–đề tài và đánh giá tác động trước khi điều chỉnh chính sách hạn ngạch hoặc cấu trúc hội đồng.

### 8.2. Hạn chế của phương pháp truyền thống
Các màn hình thống kê thông thường chỉ hiển thị con số đếm tĩnh rời rạc trên toàn bộ bảng mà thiếu bộ lọc ngữ cảnh theo từng đợt (round), thiếu cơ chế đọc ảnh chụp nhất quán (snapshot) và không cho phép chạy mô phỏng kịch bản giả định ("What-If") tách biệt khỏi dữ liệu giao dịch thật.

### 8.3. Cơ sở lý thuyết
Module `Ddss` áp dụng mô hình **Phân tích trên Ảnh chụp Dữ liệu Chỉ đọc theo Chính sách Phiên bản** (`Snapshot + Versioned Policy Analysis`). Toàn bộ dữ liệu đọc qua `SqlSnapshotRepository` được đóng gói thành `Snapshot` bất biến, đảm bảo mọi bộ tính toán (`FunnelCalculator`, `WorkloadCalculator`, `SkillGapCalculator`, `CouncilOptimizer`, `WhatIfSimulator`) là hàm thuần khiết không tác dụng phụ lên CSDL Core.

### 8.4. Lý do lựa chọn
Cách tiếp cận dựa trên Snapshot và chính sách tách phiên bản giúp kết quả phân tích của Trưởng khoa hoàn toàn có thể truy nguyên lại bối cảnh quy chế, tỷ lệ định mức tại thời điểm xem xét và giữ nguyên quy tắc DDSS chỉ đề xuất phương án chứ không tự động thay đổi quyết định học vụ.

### 8.5. Dữ liệu đầu vào
- `Snapshot` chứa các bảng dữ liệu chiếu đọc giới hạn trong phạm vi `(facultyId, roundId)` sau khi qua kiểm soát quyền `ScopeProvider`/`ScopeGrant`.
- Tập chính sách phiên bản: `QuotaPrecedenceResolver`, `WorkloadPolicy`, `AcademicEligibilityPolicy`, `CouncilPolicy`, `WarningPolicy`, `ReviewedSkillMap`, và yêu cầu mô phỏng `SimulationRequest` (hỗ trợ 4 kịch bản: `quota`, `eligibility`, `council_structure`, `redistribution`).

### 8.6. Nguyên lý hoạt động
1. `FunnelCalculator`: Tổng hợp chuỗi chuyển trạng thái của toàn bộ đăng ký trong đợt thành phễu các chặng học vụ liên tiếp (từ đủ điều kiện, đăng ký, duyệt, nộp báo cáo, hội đồng tới hoàn tất), chỉ ra các điểm nghẽn rơi rụng.
2. `WorkloadCalculator`: Đối chiếu số lượng sinh viên hướng dẫn của từng giảng viên với định mức theo học hàm/học vị (ví dụ tham chiếu quy tắc nội bộ từ quy chế đào tạo), phát hiện quá tải hoặc dư tải.
3. `SkillGapCalculator`: So khớp kỹ năng tự khai báo của sinh viên trong `user_skills` với yêu cầu đã chuẩn hóa của đề tài và doanh nghiệp trong `ReviewedSkillMap`, đồng thời ghi rõ ba giới hạn nhận thức (`SELF_REPORT_NOT_VERIFIED_COMPETENCE`, `PARTNER_SAMPLE_NOT_MARKET_DEMAND`, `NO_PROFICIENCY_LEVELS_IN_USER_SKILLS`) và đánh dấu rõ việc phân nhóm dựa trên khớp tập nhãn chuẩn hóa chính xác (`EXACT_CANONICAL_REQUIREMENT_SET_NOT_SEMANTIC_CLUSTERING`).
4. `WhatIfSimulator`: Tạo bản sao tính toán giả lập trong bộ nhớ khi thay đổi định mức quota, ngưỡng điều kiện học lực hoặc số hội đồng để so sánh chênh lệch chỉ số trước khi Trưởng khoa ra quyết định chính thức.

### 8.7. Quy trình xử lý
1. Kiểm tra phạm vi quyền khoa/đợt qua `ScopeProvider` (`ACCESS_DENIED` nếu chệch phạm vi).
2. Nạp `Snapshot` chỉ đọc qua `DdssReadOnlySqlReader` và `SqlSnapshotRepository`.
3. Thực thi tuần tự các bộ tính chuyên biệt qua `DdssService` hoặc `ExecuteVersionedPolicy`.
4. Trả về `ResultDto` chứa chỉ số thống kê, tỷ lệ phủ kỹ năng, khuyến nghị hội đồng hoặc kết quả mô phỏng What-If kèm tham chiếu nguồn gốc `source_ref` và các cảnh báo giới hạn dữ liệu.

### 8.8. Công thức hoặc mã giả
Trong `SkillGapCalculator`:
- Độ phủ đề tài của sinh viên $s$:
  $$\text{topic\_coverage}(s) = \frac{|\text{Canonical}(Skills_s) \cap \text{Canonical}(Req_{topic})|}{|\text{Canonical}(Req_{topic})|}$$
  chỉ tính khi sinh viên có khai báo kỹ năng và mọi nhãn yêu cầu của đề tài đã được ánh xạ vào từ điển chuẩn; nếu không trả về `null`.
- Kiểm tra toàn vẹn phạm vi `ScopeGuard`: mọi `topic_id` trong `ReviewedSkillMap` đều phải thuộc tập đề tài nằm trong `Snapshot` của `(facultyId, roundId)`.

### 8.9. Kết quả đầu ra
Đối tượng DTO chuẩn hóa JSON phục vụ giao diện `dean/dashboard.php` (`assets/js/ddss-dashboard.js`) và endpoint `DdssEndpoint.php`, gồm dữ liệu biểu đồ phễu, bảng tải giảng viên, bảng phân tích khoảng trống kỹ năng tự khai báo, phương án gợi ý hội đồng và ma trận so sánh kịch bản What-If.

### 8.10. Cách tích hợp vào hệ thống
`DdssService` được bọc qua `DdssPresentationBridge` và `DdssEndpoint.php`, gắn với giao diện trực quan hóa của Trưởng khoa tại `src/dean/dashboard.php` và đọc dữ liệu chỉ đọc từ các bảng học vụ Core.

### 8.11. Ưu điểm
Tính kỷ luật kiến trúc cao: gắn chặt kiểm tra quyền theo khoa/đợt, tự khai báo minh bạch mọi giới hạn về dữ liệu đầu vào (đặc biệt phân biệt kỹ năng tự khai báo `SELF_DECLARED` với năng lực được kiểm chứng), và cô lập hoàn toàn mô phỏng giả định khỏi dữ liệu thật.

### 8.12. Hạn chế
Khối phân tích kỹ năng sử dụng khớp nhãn chuẩn hóa chính xác (`NOT_SEMANTIC_CLUSTERING`) nên không tự đồng bộ thuật ngữ đồng nghĩa ngoài từ điển `ReviewedSkillMap`; đồng thời các mức ngưỡng định mức mặc định trong chính sách phụ thuộc vào tình trạng hiệu lực văn bản quy chế nội bộ đang lưu dưới dạng dự thảo đối chiếu.

### 8.13. Phương pháp đánh giá hiệu quả
Kiểm chứng qua bộ test đơn vị và tích hợp của module `Ddss` nhằm bảo đảm bất biến quyền truy cập theo phạm vi khoa/đợt, tính thuần khiết không ghi DB của `WhatIfSimulator` và tính chính xác phép tính `FunnelCalculator`, `WorkloadCalculator`, `SkillGapCalculator`.

### 8.14. Bằng chứng triển khai
- Application & Domain DDSS: `src/modules/Ddss/Application/DdssService.php`, `ExecuteVersionedPolicy.php`, `ResolveWorkloadPolicy.php`, `Domain/FunnelCalculator.php`, `WorkloadCalculator.php`, `CouncilOptimizer.php`, `WhatIfSimulator.php`, `SkillGapCalculator.php`.
- Presentation & UI: `src/modules/Ddss/Presentation/DdssPresentationBridge.php`, `Http/DdssEndpoint.php`, `Reader/DdssReadOnlySqlReader.php`, `src/dean/dashboard.php`, `src/assets/js/ddss-dashboard.js`.

---

## 9. Chuẩn hóa dữ liệu JSON theo RFC 8785

### 9.1. Bài toán cần giải quyết
Khi băm hoặc ký số một chứng nhận học thuật chứa nhiều trường dữ liệu lồng nhau bằng JSON, sự khác biệt nhỏ về khoảng trắng, thứ tự khóa thuộc tính hoặc định dạng số thực giữa các ngôn ngữ lập trình (PHP backend, JavaScript trên trình duyệt người kiểm tra, Node.js tương tác EVM) sẽ làm thay đổi hoàn toàn mã băm SHA-256 dù nội dung ngữ nghĩa giống hệt nhau.

### 9.2. Hạn chế của phương pháp truyền thống
Hàm `json_encode()` thông thường của PHP chỉ giữ thứ tự chèn của mảng, hoặc chỉ hỗ trợ sắp xếp một cấp nếu dùng `ksort` nông, và không tuân theo quy tắc sắp xếp theo đơn vị mã UTF-16BE hay định dạng số thực ECMAScript, khiến bên xác minh độc lập bằng JavaScript khó tái tạo lại đúng chuỗi byte gốc.

### 9.3. Cơ sở lý thuyết
Chuẩn **RFC 8785 – JSON Canonicalization Scheme (JCS)** quy định cách biểu diễn JSON tất định duy nhất cho mọi đối tượng dữ liệu JSON hợp lệ: loại bỏ toàn bộ khoảng trắng thừa, sắp xếp khóa đối tượng theo thứ tự từ điển UTF-16BE code unit (khớp `Array.prototype.sort` / `<` trên chuỗi UTF-16 của JavaScript), thoát ký tự điều khiển đúng chuẩn và chuẩn hóa số thực theo định dạng ngắn nhất giữ nguyên giá trị (ECMAScript shortest round-trip).

### 9.4. Lý do lựa chọn
Việc triển khai đúng RFC 8785 tại backend cho phép trình duyệt web của bất kỳ bên thứ ba nào (trong `verify-academic-credential.php`) dùng trực tiếp JavaScript WebCrypto API chuẩn để kiểm chứng lại mã băm của gói bằng chứng `SmartThesis-Portable-Proof-V1` mà không phụ thuộc máy chủ phát hành.

### 9.5. Dữ liệu đầu vào
Mảng kết hợp hoặc dữ liệu có cấu trúc PHP biểu diễn chứng nhận học thuật, sự kiện học vụ đã chốt (`FinalizedAcademicFact`) hoặc bản tin bảo vệ chữ ký.

### 9.6. Nguyên lý hoạt động
`Rfc8785Canonicalizer` phân biệt chính xác mảng danh sách (`array_is_list`) — giữ nguyên thứ tự phần tử — với mảng kết hợp (object JSON) — sắp xếp khóa đệ quy bằng phép so sánh chuỗi UTF-16BE (`mb_convert_encoding($k, 'UTF-16BE', 'UTF-8')`) và chặn độ sâu đệ quy tối đa `MAX_DEPTH = 512` nhằm chống tấn công tràn ngăn xếp.

### 9.7. Quy trình xử lý
1. Kiểm tra giới hạn độ sâu lồng nhau (`<= 512`) và từ chối kiểu đối tượng/resource không hỗ trợ hoặc số thực vô hạn/`NAN`.
2. Nếu là số thực: chuyển `float` bằng `-0.0 -> 0` và áp dụng định dạng chuỗi ECMAScript ngắn nhất.
3. Nếu là mảng rỗng hoặc danh sách tuần tự (`array_is_list`): duyệt từng phần tử đệ quy, nối bằng `,` không khoảng trắng và bọc `[]`.
4. Nếu là đối tượng JSON: chuyển toàn bộ khóa sang UTF-16BE để sắp xếp bằng `uksort($entries, 'strcmp')`, chuẩn hóa đệ quy giá trị và nối `"key":value` không khoảng trắng bọc `{}`.
5. Phương thức `hash(array $data)` băm trực tiếp chuỗi UTF-8 kết quả bằng SHA-256 trả về chuỗi hex 64 ký tự chữ thường.

### 9.8. Công thức hoặc mã giả
```text
Hàm CANONICALIZE(value, depth):
  Nếu depth > 512: NÉM LỖI
  Nếu value là null/bool/int: trả về literal JSON tương ứng
  Nếu value là float: trả về ECMAScript shortest round-trip string
  Nếu value là string: thoát ký tự RFC 8259 (không escape '/' nếu không cần)
  Nếu value là list: trả về '[' + JOIN(MAP(value, CANONICALIZE), ',') + ']'
  Nếu value là map:
    Sắp xếp cặp (k, v) theo strcmp(UTF16BE(k1), UTF16BE(k2))
    Trả về '{' + JOIN(["\"" + ESC(k) + "\":" + CANONICALIZE(v)], ',') + '}'
```

### 9.9. Kết quả đầu ra
Chuỗi UTF-8 JSON chuẩn tắc RFC 8785 và mã băm SHA-256 tất định duy nhất trên mọi nền tảng thực thi.

### 9.10. Cách tích hợp vào hệ thống
`Rfc8785Canonicalizer` triển khai `CanonicalizerInterface` trong module `Trust`, được tiêm vào `IssueCredential`, `VerifyCredential`, `MerkleBatchService` và `VerifyFinalizedFactProof`.

### 9.11. Ưu điểm
Đảm bảo tính nhất quán tuyệt đối giữa chữ ký Ed25519 tại máy chủ PHP, mã lá Merkle đưa lên hợp đồng Solidity và trình xác minh chạy thuần trên trình duyệt người dùng.

### 9.12. Hạn chế
Hỗ trợ kiểu dữ liệu JSON cơ bản trong PHP; nếu đầu vào chứa đối tượng PHP chưa chuyển đổi về mảng thuần trước khi truyền vào canonicalizer thì lớp sẽ ném ngoại lệ để tránh sai lệch tuần tự hóa ngầm.

### 9.13. Phương pháp đánh giá hiệu quả
Được kiểm chứng qua các ca vector chuẩn và bộ test của module `Trust` (bao gồm đối chiếu băm từ khóa Unicode tiếng Việt có dấu và thứ tự code unit UTF-16BE trong `EV-RFC8785`).

### 9.14. Bằng chứng triển khai
- Lớp chuẩn hóa: `src/modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php` (`canonicalize`, `hash`, `MAX_DEPTH = 512`).
- Hợp đồng & ứng dụng dùng: `src/modules/Trust/Domain/Port/CanonicalizerInterface.php`, `Application/IssueCredential.php`, `Application/MerkleBatchService.php`.

---

## 10. Hàm băm mật mã SHA-256 và HMAC-SHA256

### 10.1. Bài toán cần giải quyết
Hệ thống cần bảo đảm tính toàn vẹn dữ liệu hồ sơ học vụ, ngăn ngừa suy đoán token công khai của giấy giới thiệu, gắn dấu vân tay tài liệu nộp và tạo bản tóm tắt bất biến kích thước cố định 256 bit trước khi ký số hoặc xin dấu thời gian.

### 10.2. Hạn chế của phương pháp truyền thống
Lưu hoặc truyền định danh thô (`id`, `qr_token` trực tiếp) trên URL công khai gây rò rỉ dữ liệu hoặc dễ bị dò quét IDOR; còn các hàm băm yếu như MD5 hay SHA-1 không còn an toàn trước tấn công đụng độ.

### 10.3. Cơ sở lý thuyết
Hệ thống sử dụng hàm băm thuộc họ SHA-2 (`SHA-256`, đầu ra 256 bit / 64 ký tự hex) nhờ đặc tính kháng tiền ảnh và kháng đụng độ mạnh, kết hợp phân tách miền bằng tiền tố chuỗi (`domain separation`) để ngăn một giá trị băm bị tái sử dụng sai ngữ cảnh nghiệp vụ. Ngoài ra, đối với kiểm tra token xác thực hoặc chữ ký nội bộ đối xứng, hệ thống dùng `HMAC-SHA256` kèm so sánh thời gian hằng `hash_equals`.

### 10.4. Lý do lựa chọn
SHA-256 vừa được hỗ trợ nguyên bản trong PHP (`ext-hash`), OpenSSL (`sha256` imprint cho RFC 3161), chuẩn WebCrypto API của mọi trình duyệt hiện đại (`crypto.subtle.digest('SHA-256', ...)`), và tương thích kiểu `bytes32` gốc của máy ảo Ethereum (EVM).

### 10.5. Dữ liệu đầu vào
- Bản tin JSON chuẩn hóa RFC 8785 trong module `Trust`.
- Mã phát hành `qr_token` (32 ký tự hex) trong `DocumentVerificationReference` để dẫn xuất token tra cứu công khai.
- Cặp lá liên tiếp 32 byte nhị phân trong `MerkleTree`.
- Văn bản ứng viên và bộ lọc trong `RetrieveRelevantTopics::deriveAuthorizationScopeId`.

### 10.6. Nguyên lý hoạt động
1. **Phân tách miền (Domain Separation):** Khi biến token phát hành giấy giới thiệu thực tập (`qr_token`, đồng thời là bearer onboarding cho doanh nghiệp) thành token tra cứu công khai, `DocumentVerificationReference::publicToken()` nối tiền tố `'Smart-Thesis:letter-public:v1:'` trước khi băm SHA-256, bảo đảm không thể suy ngược từ link công khai để đóng giả doanh nghiệp check-in.
2. **Dấu vân tay chứng nhận & bằng chứng di động:** `IssueCredential` băm chuỗi `canonicalPayload` làm trường `payload_hash`; `VerifyFinalizedFactProof` cho phép trình duyệt tự tính lại SHA-256 trên `canonicalPayload` qua WebCrypto để tự kiểm chứng không cần tin cậy hoàn toàn vào giao diện HTML trả về.
3. **HMAC-SHA256 nội bộ:** `CryptoHelper::sign` và `DigitalSignatureService` sử dụng `hash_hmac('sha256', $payload, $secret)` kèm `hash_equals` khi xác minh chống tấn công đo thời gian (timing attack).

### 10.7. Quy trình xử lý
1. Chuẩn hóa dữ liệu nguồn (RFC 8785 hoặc `ksort` JSON hoặc gắn tiền tố miền).
2. Thực thi `hash('sha256', $input)` (hoặc `hash('sha256', $bytes, true)` khi băm nhị phân).
3. Đối chiếu chuỗi băm bằng hàm hằng thời gian `hash_equals` trong mọi kiểm tra xác thực CSRF, binding hợp đồng (`UnifiedGradingWorkflow`) và token xác minh.

### 10.8. Công thức hoặc mã giả
- Dẫn xuất token tra cứu công khai giấy giới thiệu:
  $$\text{PublicToken} = \text{SHA256}(\text{"Smart-Thesis:letter-public:v1:"} \parallel \text{qr\_token})$$
- Chữ ký khóa đối xứng nội bộ B2B:
  $$\text{HMAC}(\text{payload}) = \text{HMAC-SHA256}(K_{\text{SECRET\_SALT}}, \text{JSON}(\text{ksort}(\text{placement})))$$

### 10.9. Kết quả đầu ra
Chuỗi hex 64 ký tự (`[0-9a-f]{64}`) hoặc chuỗi nhị phân 32 byte khớp trực tiếp với kiểu `bytes32` của hợp đồng thông minh.

### 10.10. Cách tích hợp vào hệ thống
Xuất hiện xuyên suốt từ lõi bảo mật (`AuthorizeAction`, `UnifiedGradingWorkflow::view`), truy hồi an toàn (`RetrieveRelevantTopics`), xác minh công khai (`DocumentVerificationReference`, `verify-letter.php`, `verify-academic-credential.php`), dịch vụ B2B (`DigitalSignatureService`) tới toàn bộ chuỗi tin cậy module `Trust`.

### 10.11. Ưu điểm
Đồng nhất một chuẩn băm 256-bit duy nhất xuyên qua cả PHP backend, JavaScript WebCrypto client, OpenSSL TSA và hợp đồng thông minh Solidity; sử dụng phân tách miền rõ ràng để chống nhầm lẫn ngữ cảnh token.

### 10.12. Hạn chế
Một số module B2B cũ (`DigitalSignatureService`, `EvaluationPKIService`) vẫn sử dụng HMAC đối xứng dựa trên `SECRET_SALT` nội bộ (có thể fallback mặc định `'B2B_INTERNAL_SECRET'` nếu thiếu cấu hình hằng số) thay vì nâng cấp đồng loạt lên khóa bất đối xứng Ed25519 như module `Trust`.

### 10.13. Phương pháp đánh giá hiệu quả
Kiểm tra bằng các test bảo mật chuỗi băm, phát hiện giả mạo (tamper tests) trong `benchmark_tamper_suite.php` và kiểm thử phân tách token công khai/nội bộ.

### 10.14. Bằng chứng triển khai
- Tiện ích & tham chiếu: `src/includes/helpers/CryptoHelper.php`, `src/services/DocumentVerificationReference.php`, `src/services/DigitalSignatureService.php`.
- Ứng dụng trong Core & Trust: `src/verify-letter.php`, `src/verify-academic-credential.php`, `src/modules/Evaluation/Application/UnifiedGradingWorkflow.php`, `src/modules/Trust/Application/IssueCredential.php`.

---

## 11. Chữ ký số Ed25519, RSA-SHA256 và ranh giới HMAC nội bộ

### 11.1. Bài toán cần giải quyết
Chứng nhận học thuật hay bằng chứng hoàn tất khi xuất cho bên thứ ba (nhà tuyển dụng, trường khác) không thể dựa vào mã HMAC dùng khóa bí mật dùng chung để xác minh công khai, vì bên ngoài không được phép nắm khóa bí mật của nhà trường. Hệ thống cần cơ chế chữ ký số bất đối xứng (Public-Key Digital Signature) để ký bằng khóa riêng của nhà trường và cho phép bất kỳ ai dùng khóa công khai kiểm tra tính xác thực và chống chối bỏ (non-repudiation).

### 11.2. Hạn chế của phương pháp truyền thống
Nếu chỉ dùng mật mã khóa đối xứng (`HMAC-SHA256`), bất kỳ bên nào có khả năng xác minh đều phải biết khóa bí mật và do đó cũng có khả năng tự tạo chữ ký giả; ngoài ra các thuật toán RSA khóa nhỏ gây kích thước chữ ký lớn và chậm hơn đường cong Elliptic hiện đại.

### 11.3. Cơ sở lý thuyết
Module `Trust` áp dụng thuật toán chữ ký số bất đối xứng **Ed25519** (thuộc họ EdDSA trên đường cong Twisted Edwards Curve25519 qua thư viện `libsodium` nguyên bản của PHP 8.2+) làm chuẩn chính thức (`ConfiguredEd25519CredentialSigner`), đồng thời cung cấp lớp tương thích **RSA-SHA256** (`OPENSSL_ALGO_SHA256`) trong `OpenSslCredentialSigner`.
Song song đó, mã nguồn phân định rõ **ranh giới giữa PKI bất đối xứng thật và chữ ký keyed-digest nội bộ**: lớp cũ `EvaluationPKIService` trong `src/services/` tự chú thích rõ ràng trạng thái `@deprecated` vì thực chất chỉ tạo keyed digest nội bộ chứ không phải chữ ký PKI công khai.

### 11.4. Lý do lựa chọn
Ed25519 cung cấp độ bảo mật tương đương ~128 bit với khóa công khai chỉ 32 byte, chữ ký tách rời (detached signature) dài 64 byte gọn nhẹ, tốc độ ký và xác minh rất cao, và không cần bộ sinh số ngẫu nhiên khi ký (deterministic signing).

### 11.5. Dữ liệu đầu vào
- Cấu hình cặp khóa Ed25519 (khóa bí mật và khóa công khai dạng hex hoặc base64 được nạp qua biến môi trường hoặc tham số khởi tạo).
- Bản tin đầu vào chữ ký có gắn ngữ cảnh cố định tại `IssueCredential`:
  `SIGNATURE_CONTEXT = 'smart-thesis-credential-signature/v1'` ghép với chuỗi JSON chuẩn hóa RFC 8785 của khối `{payload, protected}`.

### 11.6. Nguyên lý hoạt động
1. `ConfiguredEd25519CredentialSigner` nạp khóa bí mật 64 byte (`SODIUM_CRYPTO_SIGN_SECRETKEYBYTES`) và khóa công khai 32 byte (`SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES`), tính định danh khóa xác minh `key_id = 'ed25519-sha256:' . hash('sha256', $publicKey)`.
2. Khi phát hành chứng nhận (`IssueCredential`), hệ thống ký tách rời qua `sodium_crypto_sign_detached($signatureInput, $secretKey)` tạo chữ ký 128 ký tự hex (64 byte).
3. Khối `protected` khóa chặt thuật toán, `issuer_id`, `key_id`, `payload_hash`, phiên bản cấu trúc và thời điểm ký `signed_at` vào trong chính nội dung bị ký để ngăn tấn công hạ cấp thuật toán hoặc sửa siêu dữ liệu bao bì.

### 11.7. Quy trình xử lý
1. Đọc sự kiện học vụ đã chốt (`FinalizedAcademicFact`) từ tầng lưu trữ chỉ đọc.
2. Dựng mảng `payload` và chuẩn hóa bằng RFC 8785 để tạo `payload_hash = sha256(canonicalPayload)`.
3. Dựng đối tượng `protected` và chuỗi đầu vào `SIGNATURE_CONTEXT . "\n" . JCS({payload, protected})`.
4. Ký bằng `ConfiguredEd25519CredentialSigner::sign()` và gán chữ ký vào `envelope['signature']`.
5. Bên xác minh (`ConfiguredEd25519CredentialVerifier`) giải mã hex chữ ký, đối chiếu `key_id`, tái tạo `signatureInput` và gọi `sodium_crypto_sign_verify_detached()`.

### 11.8. Công thức hoặc mã giả
```text
Sign(payload, issuer, keyPair):
  protected <- {algorithm: "Ed25519", issuer_id, key_id: "ed25519-sha256:" + SHA256(pk),
                payload_hash: SHA256(JCS(payload)), payload_version, signed_at}
  sigInput <- "smart-thesis-credential-signature/v1\n" + JCS({payload: payload, protected: protected})
  signature <- Ed25519_DetachedSign(sigInput, sk)
  Trả về {payload, envelope: protected + {signature}}
```

### 11.9. Kết quả đầu ra
Cấu trúc chứng nhận gồm `payload` và `envelope` chứa chữ ký số Ed25519 có thể xác minh độc lập bằng khóa công khai hoặc đóng gói vào tệp `SmartThesis-Portable-Proof-V1`.

### 11.10. Cách tích hợp vào hệ thống
Triển khai qua cổng `CredentialSignerInterface` và `CredentialSignatureVerifierInterface` của module `Trust`, phục vụ cấp chứng nhận sau bảo vệ qua `TrustIssuanceService` / `IssueCredential` và hiển thị xác minh tại `verify-academic-credential.php`.

### 11.11. Ưu điểm
Tính chuẩn mực mật mã cao (`libsodium` Ed25519), bảo vệ cả metadata của phong bì chữ ký thông qua ngữ cảnh ký tường minh và tách biệt tuyệt đối việc ký chứng nhận khỏi luồng ghi CSDL Core.

### 11.12. Hạn chế
Một số tác vụ legacy ngoài module `Trust` (`EvaluationPKIService`, `DigitalSignatureService`) vẫn chưa được chuyển sang Ed25519 mà giữ nguyên HMAC đối xứng; ngoài ra theo `CAPABILITY_STATE_MATRIX.md`, hệ thống hiện đạt chuẩn `SmartThesis-Portable-Proof-V1` nhưng chưa tích hợp hệ thống phân giải W3C DID/JSON-LD bên ngoài (`TRUST-04: PROTOCOL_ONLY`).

### 11.13. Phương pháp đánh giá hiệu quả
Xác minh qua bộ kiểm thử chống giả mạo (`benchmark_tamper_suite.php`) bảo đảm sai lệch 1 byte bất kỳ ở `payload` hay `protected` đều khiến `ConfiguredEd25519CredentialVerifier` từ chối chữ ký.

### 11.14. Bằng chứng triển khai
- Signer & Verifier: `src/modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php`, `ConfiguredEd25519CredentialVerifier.php`, `OpenSslCredentialSigner.php` (hỗ trợ cả `Ed25519` và `RSA-SHA256`).
- Application: `src/modules/Trust/Application/IssueCredential.php`, `VerifyCredential.php`, `VerifyFinalizedFactProof.php`.
- Dịch vụ legacy đã phân biệt rõ: `src/services/EvaluationPKIService.php`, `src/services/DigitalSignatureService.php`.

---

## 12. Dấu thời gian tin cậy RFC 3161 TSA

### 12.1. Bài toán cần giải quyết
Chữ ký số tự ký bởi máy chủ nhà trường tuy chứng minh được nguồn gốc nhưng vẫn có nhược điểm là nhà trường có thể tự lùi đồng hồ máy chủ để tạo chữ ký giả mốc thời gian quá khứ (backdating), hoặc chữ ký có thể gây nghi ngờ sau khi khóa hết hạn. Hệ thống cần bằng chứng thời gian độc lập từ bên thứ ba (Time Stamping Authority – TSA) chứng nhận một mã băm dữ liệu đã tồn tại tại một thời điểm xác định.

### 12.2. Hạn chế của phương pháp truyền thống
Việc lưu cột `created_at` trong bảng MySQL hay dùng ngày giờ hệ thống PHP rất dễ bị chỉnh sửa bởi người nắm quyền quản trị hệ điều hành hoặc CSDL.

### 12.3. Cơ sở lý thuyết
Giao thức **RFC 3161 (Internet X.509 Public Key Infrastructure Time-Stamp Protocol – TSP)** cho phép ứng dụng tạo yêu cầu dấu thời gian (`TSQ`) chứa duy nhất hàm băm SHA-256 (`messageImprint`) cùng số ngẫu nhiên `nonce` gửi lên máy chủ TSA tin cậy; TSA ký phản hồi `TimeStampResp` (`TSR`) gắn thời gian chuẩn UTC bằng chứng thư số TSA.

### 12.4. Lý do lựa chọn
Việc gửi duy nhất mã băm SHA-256 lên máy chủ TSA bên ngoài giữ nguyên 100% quyền riêng tư dữ liệu học thuật (không lộ điểm, tên sinh viên ra TSA), đồng thời kiểm chứng được toán học thông qua OpenSSL CMS/TS trên tập neo tin cậy (`trustAnchorsFile`).

### 12.5. Dữ liệu đầu vào
Chuỗi băm SHA-256 64 ký tự hex (`messageImprintHex`), đường dẫn phiên bản mục tiêu, đường dẫn tệp chứng chỉ CA tin cậy của TSA (`trustAnchorsFile`) và cấu hình máy chủ TSA qua `Rfc3161TransportInterface` (`CurlRfc3161Transport`).

### 12.6. Nguyên lý hoạt động
`OpenSslRfc3161Provider` tự sinh `nonce` ngẫu nhiên 64 bit, gọi lệnh `openssl ts` qua `proc_open` **không thông qua shell** (`proc_open` dùng mảng tham số trực tiếp để triệt tiêu Command Injection), gửi request nhị phân qua cURL với giới hạn kích thước phản hồi `MAX_RESPONSE_BYTES = 32_768`, rồi sử dụng chính `openssl ts -verify` đối chiếu phản hồi `TSR` với tệp yêu cầu gốc và chứng thư tin cậy trước khi lưu xuống bảng `tsa_records`.

### 12.7. Quy trình xử lý
1. Kiểm tra định dạng `messageImprintHex` (đúng 64 ký tự hex) và tính sẵn sàng của `trustAnchorsFile`.
2. Sinh `nonce` ngẫu nhiên và tạo tệp tạm `.tsq` bằng `openssl ts -query -digest ... -sha256 -cert`.
3. Gửi nội dung `.tsq` (`application/timestamp-query`) tới máy chủ TSA qua `CurlRfc3161Transport`; kiểm tra HTTP 200, loại nội dung và kích thước <= 32 KiB.
4. Chạy `openssl ts -reply` để trích xuất thông tin `Time stamp`, `Nonce` và `Message data`; xác minh nonce khớp yêu cầu.
5. Chạy `openssl ts -verify -in <tsr> -queryfile <tsq> -CAfile <trustAnchorsFile>` để chứng thực chữ ký của cơ quan TSA và chuyển kết quả thành đối tượng `TimestampEvidence`.

### 12.8. Công thức hoặc mã giả
```text
Timestamp(hashHex):
  nonce <- 8 bytes random (unsigned 64-bit)
  tsq <- OpenSSL_TS_Query(sha256_digest = hashHex, nonce = nonce, cert = true)
  tsr <- HTTP_POST(TSA_URL, body = tsq, maxBytes = 32768)
  Kiểm tra OpenSSL_TS_Reply(tsr).nonce == nonce
  Xác thực OpenSSL_TS_Verify(tsr, tsq, CAfile = trustAnchorsFile) == "Verification: OK"
  Trả về TimestampEvidence(tsrBase64, genTime, policyOid, status)
```

### 12.9. Kết quả đầu ra
Đối tượng `TimestampEvidence` và bản ghi lưu trong `tsa_records` chứa thông tin phản hồi TSR, thời gian phát hành chuẩn hóa và trạng thái kiểm chứng `TimestampVerificationStatus`.

### 12.10. Cách tích hợp vào hệ thống
Được điều phối bởi ca sử dụng `TimestampCredential`, lưu bằng chứng thông qua `SqlTsaRecordRepository` và đính kèm trong cấu trúc bằng chứng hoàn chỉnh của module `Trust`; cũng xuất hiện điểm tiếp nối ở `src/services/TSAProvider.php`.

### 12.11. Ưu điểm
Triển khai `openssl ts` thông qua `proc_open` dùng đối số mảng an toàn, kiểm tra chặt chẽ `nonce` chống phát lại, giới hạn kích thước gói phản hồi 32 KiB và tách lỗi mạng TSA hoàn toàn khỏi luồng nghiệp vụ học vụ chính.

### 12.12. Hạn chế
Phụ thuộc vào cấu hình nhị phân `openssl` của hệ điều hành, tính sẵn sàng của máy chủ TSA bên ngoài (như FreeTSA) và bộ neo chứng chỉ `trustAnchorsFile` hợp lệ trong môi trường triển khai container.

### 12.13. Phương pháp đánh giá hiệu quả
Đánh giá thông qua các kiểm thử xác minh phản hồi TSA hợp lệ, kiểm thử phát hiện sai khác `nonce`, sai `messageImprint` và chứng chỉ CA không tin cậy.

### 12.14. Bằng chứng triển khai
- Provider & Transport: `src/modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php` (`MAX_RESPONSE_BYTES = 32768`, `proc_open`), `CurlRfc3161Transport.php`.
- Application & Persistence: `src/modules/Trust/Application/TimestampCredential.php`, `SqlTsaRecordRepository.php`, bảng `tsa_records`, và legacy `src/services/TSAProvider.php`.

---

## 13. Cây băm Merkle Tree và chứng minh bao hàm

### 13.1. Bài toán cần giải quyết
Nếu gửi giao dịch lên Blockchain Ethereum cho từng chứng nhận học thuật riêng lẻ, chi phí giao dịch (gas) và thời gian chờ xác nhận sẽ tăng tuyến tính theo số lượng sinh viên. Hệ thống cần một cấu trúc dữ liệu cho phép gộp hàng trăm chứng nhận thành một mã gốc duy nhất 32 byte để neo lên chuỗi với chi phí gần như không đổi, nhưng vẫn chứng minh được sự tồn tại của từng chứng nhận riêng lẻ.

### 13.2. Hạn chế của phương pháp truyền thống
Lưu từng hàm băm chứng nhận lên smart contract hoặc lưu toàn bộ danh sách phẳng lên chuỗi làm tăng chi phí giao dịch gấp nhiều lần và khó mở rộng khi quy mô lên hàng nghìn sinh viên mỗi khóa.

### 13.3. Cơ sở lý thuyết
**Cây Merkle nhị phân (Binary Merkle Tree)** tổ chức các hàm băm lá (leaf hashes) thành các nút cha bằng cách băm ghép cặp nút con liên tiếp lên tới một nút gốc duy nhất (`Merkle Root`). Để chứng minh một lá thuộc về gốc đã neo, người xác minh chỉ cần $O(\log_2 N)$ hàm băm anh em dọc theo nhánh đường đi (**Merkle Proof**), thay vì phải tải toàn bộ $N$ hồ sơ khác.

### 13.4. Lý do lựa chọn
Cây Merkle cho phép tách biệt kích thước bằng chứng xác minh theo hàm logarit, hoàn toàn che giấu dữ liệu của các sinh viên khác trong cùng lô (batch privacy) và cho phép hàm `verifyProof` trên hợp đồng thông minh Ethereum chạy bằng số bước vòng lặp rất nhỏ.

### 13.5. Dữ liệu đầu vào
Tập hợp các sự kiện học vụ đã chốt (`FinalizedAcademicFact`) hoặc chứng nhận `AcademicCredential` khác rỗng, được sắp xếp khóa chuỗi theo thứ tự từ điển (`ksort(..., SORT_STRING)`) sau khi chuẩn hóa RFC 8785 để tính các mã băm lá SHA-256 64 ký tự hex.

### 13.6. Nguyên lý hoạt động
Lớp `MerkleTree` của Smart-Thesis sử dụng quy ước bất biến `SHA-256-BINARY-ODD-DUPLICATE-NO-PREFIX`:
- Nếu một tầng có số lượng nút lẻ (lớn hơn 1), nút cuối cùng được nhân đôi để ghép cặp đủ chẵn trước khi băm lên tầng trên.
- Phép băm cha sử dụng nối nhị phân thuần hai chuỗi 32 byte (`hex2bin($left) . hex2bin($right)`) không thêm byte tiền tố, rồi băm bằng SHA-256. Quy ước này phải khớp 100% theo từng bit với hàm `verifyProof` trên `AcademicAnchor.sol` (trong Solidity sử dụng `sha256(abi.encodePacked(left, right))` nếu giữ đúng hướng left/right hoặc `computedHash` theo vị trí `index % 2`).

### 13.7. Quy trình xử lý
1. Trong `MerkleBatchService::buildFinalizedFacts()`: kiểm tra tập sự kiện không rỗng và không trùng lặp, dựng payload schema `TR03-FINALIZED-FACT-V1`, chuẩn hóa JCS và tính băm lá SHA-256.
2. Sắp xếp tập lá theo tham chiếu khóa chuỗi `SORT_STRING`.
3. Khởi tạo `new MerkleTree($leafHashes)`: dựng tuần tự các tầng cây từ dưới lên cho đến khi chỉ còn đúng 1 nút gốc `root`.
4. Với mỗi chỉ số lá `index`, trích xuất mảng các nút anh em (`hash` và hướng `left`/`right`) qua `$tree->getProof($index)` tạo thành `MerkleProof`.

### 13.8. Công thức hoặc mã giả
Với cặp nút con $L, R \in \{0,1\}^{256}$ ở dạng nhị phân 32 byte:
$$P(L, R) = \text{SHA256}(\text{hex2bin}(L) \parallel \text{hex2bin}(R))$$
Nếu số nút ở tầng $k$ là số lẻ $2m+1$ ($m \ge 1$), gán $H_{2m+1} \leftarrow H_{2m}$ trước khi băm lên tầng $k+1$. Kích thước bằng chứng cho mỗi lá trong cây có $N$ lá là $\lceil \log_2 N \rceil$ phần tử.

### 13.9. Kết quả đầu ra
`Merkle Root` (64 ký tự hex / 32 byte), cấu trúc cây `MerkleTree`, danh sách `MerkleProof` cho từng hồ sơ và cờ đánh dấu thực thi cục bộ (`LOCAL_MERKLE_ONLY`) hoặc kèm bản ghi neo chuỗi (`AnchorRecord`).

### 13.10. Cách tích hợp vào hệ thống
`MerkleTree` nằm tại tầng Domain của `Trust`, được điều phối bởi `MerkleBatchService` và kết nối với cổng neo chuỗi `BlockchainAnchorPortInterface` cùng hợp đồng thông minh `AcademicAnchor.sol`.

### 13.11. Ưu điểm
Quy ước băm nhị phân được chuẩn hóa tường minh, chi phí kiểm chứng $O(\log N)$ trên cả PHP, trình duyệt JavaScript và hợp đồng Solidity, đồng thời cô lập hoàn toàn `buildFinalizedFacts()` để có thể lập cây cục bộ kể cả khi mạng blockchain tạm gián đoạn.

### 13.12. Hạn chế
Quy ước `ODD-DUPLICATE-NO-PREFIX` có tính đặc thù của thiết kế hệ thống hiện hành (cần giữ ổn định phiên bản thuật toán khi đối chiếu lại các lô lịch sử cũ); ngoài ra cần truyền đúng chỉ số `index` của lá trong cây khi xác minh hướng trái/phải trên hợp đồng Solidity.

### 13.13. Phương pháp đánh giá hiệu quả
Được kiểm chứng qua `benchmark_merkle_batch.php`, `benchmark_merkle_cpu_robust.php`, và kiểm thử đối chiếu tính khớp nhau giữa đầu ra `MerkleProof` PHP và hàm `verifyProof` trong `AcademicAnchor.sol`.

### 13.14. Bằng chứng triển khai
- Domain & Application: `src/modules/Trust/Domain/Model/MerkleTree.php`, `MerkleProof.php`, `src/modules/Trust/Application/MerkleBatchService.php`.
- Kiểm thử: `src/modules/Trust/Tests/benchmark_merkle_batch.php`, `benchmark_merkle_cpu_robust.php`.

---

## 14. Blockchain AcademicAnchor và gói bằng chứng di động Portable Proof V1

### 14.1. Bài toán cần giải quyết
Hệ thống cần một sổ cái công khai bất biến bên ngoài quyền kiểm soát của quản trị viên nội bộ nhằm bảo chứng các gốc lô chứng nhận (`Merkle Root`) không bị thay thế âm thầm sau khi phát hành, đồng thời cho phép người ngoài tải một tệp bằng chứng tự kiểm tra độc lập ngay trên trình duyệt mà không cần phụ thuộc hoàn toàn vào máy chủ nhà trường.

### 14.2. Hạn chế của phương pháp truyền thống
Cơ sở dữ liệu nội bộ truyền thống hay các máy chủ tệp đóng dấu bởi chính nhà trường vẫn có thể bị người nắm quyền cao nhất thay đổi hoặc ngừng phục vụ liên kết tra cứu sau nhiều năm.

### 14.3. Cơ sở lý thuyết
Smart-Thesis áp dụng kiến trúc **Neo Bằng Chứng Ngoài Chuỗi – Không Lưu PII Trên Chuỗi (Zero-PII Off-Chain/On-Chain Boundary)**:
- **Ngoài chuỗi (Off-chain):** Toàn bộ hồ sơ, điểm, văn bản và chữ ký Ed25519 lưu trong MySQL và xuất dưới dạng gói JSON tự chứa `SmartThesis-Portable-Proof-V1`.
- **Trên chuỗi (On-chain EVM):** Hợp đồng thông minh `AcademicAnchor.sol` chỉ lưu ánh xạ tối giản `bytes32 root -> AnchorMetadata(batchId, timestamp, recordCount, operator)` và phát sự kiện `BatchAnchored`, hoàn toàn không chứa tên, mã sinh viên, điểm số hay tên đề tài.

### 14.4. Lý do lựa chọn
Việc chỉ lưu duy nhất `bytes32 Merkle Root` trên chuỗi tương thích EVM (hỗ trợ cả mạng thử nghiệm cục bộ Ganache chain `1337` và mạng thử nghiệm công khai Ethereum Sepolia chain `11155111`) giải quyết đồng thời hai bài toán đối nghịch: bất biến công khai chống sửa đổi hồi tố và tuân thủ quyền riêng tư dữ liệu cá nhân.

### 14.5. Dữ liệu đầu vào
- Tham số cho hợp đồng `AcademicAnchor::anchorRoot`: mã gốc 32 byte `root`, số thứ tự lô `batchId`, số bản ghi `recordCount` (chỉ địa chỉ chủ sở hữu `onlyOwner` mới được quyền gọi).
- Tham số cho `VerifyFinalizedFactProof`: mã tham chiếu chứng nhận `credentialRef` hoặc gói JSON bằng chứng di động.

### 14.6. Nguyên lý hoạt động
1. Sau khi `MerkleBatchService` dựng cây Merkle, `SepoliaBlockchainAdapter` ủy quyền cho tiến trình Node.js `NodeSepoliaClient` gửi giao dịch `anchorRoot` tới hợp đồng `AcademicAnchor` đã triển khai tại địa chỉ `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da` trên mạng thử nghiệm Sepolia (chain ID `11155111`), lưu lại mã giao dịch `tx_hash` và block number.
2. Trong trường hợp bên thứ ba muốn kiểm tra từ cổng tra cứu `verify-academic-credential.php`, hệ thống hỗ trợ xuất gói bằng chứng di động (`?download=proof` hoặc `?format=json`) theo chuẩn `SmartThesis-Portable-Proof-V1` kèm liên kết kiểm tra giao dịch trực tiếp trên Etherscan Sepolia.
3. Khi mạng RPC hoặc blockchain lỗi, `Verification` không làm sập nghiệp vụ cấp hay xem chứng nhận Core mà ghi nhận rõ trạng thái `TRUST_ANCHOR_UNAVAILABLE` hoặc chế độ chỉ kiểm tra chữ ký cục bộ.

### 14.7. Quy trình xử lý
1. Kiểm tra điều kiện tiên quyết: sự kiện học vụ phải đạt trạng thái chốt (`FINALIZED`) mới được phép tham gia phát hành và gom lô.
2. Ký chứng nhận bằng Ed25519 (`IssueCredential`), tùy chọn lấy dấu thời gian RFC 3161 và gom lô tính gốc Merkle (`MerkleBatchService`).
3. Neo gốc Merkle lên `AcademicAnchor` (thông qua `SepoliaBlockchainAdapter` / `EvmBlockchainAdapter`); hợp đồng kiểm tra `root != bytes32(0)` và `!anchors[root].exists`, lưu block timestamp và phát `BatchAnchored`.
4. Khi tra cứu công khai tại `verify-academic-credential.php`: `VerifyFinalizedFactProof::verify` và `exportBundle` tái tạo băm SHA-256 trên gói JCS, xác minh chữ ký Ed25519, xác minh đường đi `MerkleProof` lên tới `root` và đối chiếu trạng thái `isAnchored(root)` trên chuỗi (hoặc chạy kiểm tra hàm `verifyProof` thuần trên trình duyệt bằng WebCrypto API).

### 14.8. Công thức hoặc mã giả
Hàm kiểm chứng `verifyProof` ngay trong hợp đồng thông minh `AcademicAnchor.sol`:
```text
verifyProof(root, leaf, proof[], index) -> bool:
  computedHash <- leaf
  Với mỗi sibling trong proof:
    Nếu index % 2 == 0:
      computedHash <- SHA256(abi.encodePacked(computedHash, sibling))
    Ngược lại:
      computedHash <- SHA256(abi.encodePacked(sibling, computedHash))
    index <- index / 2
  Trả về computedHash == root
```

### 14.9. Kết quả đầu ra
Biên lai giao dịch EVM (`AnchorRecord`: `tx_hash`, `block_number`, `network`, `contract_address`), tệp bằng chứng JSON `SmartThesis-Portable-Proof-V1`, và kết quả xác minh công khai tại `verify-academic-credential.php`.

### 14.10. Cách tích hợp vào hệ thống
Gắn vào tầng sự kiện hậu chốt kết quả (`PostFinalizationTrustAdapter`), phục vụ tra cứu công khai tại `src/verify-academic-credential.php` (kèm xuất chứng chỉ sinh viên có QR tại `src/student/completion-certificate.php`) và đóng gói qua `TrustBridge`.

### 14.11. Ưu điểm
Không lưu bất kỳ thông tin cá nhân nào lên Blockchain; chi phí gas cố định theo lô chứ không tăng theo số lượng sinh viên; người kiểm tra bên ngoài có thể xác minh bằng WebCrypto + JSON di động + đọc contract trên Sepolia mà không tin cậy mù quáng vào trang web trường.

### 14.12. Hạn chế
Theo `CAPABILITY_STATE_MATRIX.md`, triển khai công khai mới dừng ở mạng thử nghiệm **Ethereum Sepolia (chain 11155111)** chứ chưa triển khai Mainnet thương mại; gói `SmartThesis-Portable-Proof-V1` mới được kiểm chứng cục bộ, chưa kết nối sổ đăng ký W3C Verifiable Credentials / DID bên ngoài (`TRUST-04: PROTOCOL_ONLY`).

### 14.13. Phương pháp đánh giá hiệu quả
Đã ghi nhận bằng chứng đo kiểm thực tế trên Ganache chain 1337 (triển khai contract tốn 604.966 gas; gọi `anchorBatch` tốn 115.898 gas trong `EV-EVM-LOCAL`) và triển khai thử nghiệm thực tế trên Sepolia chain 11155111 (`0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da` trong `EV-EVM-SEPOLIA`).

### 14.14. Bằng chứng triển khai
- Hợp đồng thông minh & Adapter EVM: `src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol`, `SepoliaBlockchainAdapter.php`, `EvmBlockchainAdapter.php`, `NodeSepoliaClient.php`.
- Dịch vụ bằng chứng & trang xác minh: `src/modules/Trust/Application/VerifyFinalizedFactProof.php`, `VerifyAcademicProof.php`, `src/verify-academic-credential.php`, `src/student/completion-certificate.php`.

---

## 15. Xác thực thông qua mã QR ngoại tuyến và ranh giới công khai

### 15.1. Bài toán cần giải quyết
Các giấy tờ học vụ xuất ra dưới dạng HTML/PDF như giấy giới thiệu thực tập hoặc chứng nhận hoàn thành đồ án cần tích hợp mã QR để doanh nghiệp tiếp nhận hoặc đơn vị xác minh đối chiếu nhanh trạng thái hợp lệ. Đồng thời, các phiên bản trước đây từng phụ thuộc API vẽ ảnh QR bên thứ ba và biến header HTTP gây rủi ro lộ token qua URL và giả mạo nguồn gốc.

### 15.2. Hạn chế của phương pháp truyền thống
Gọi dịch vụ tạo QR trực tuyến (`api.qrserver.com`) gửi thẳng mã bearer token nhạy cảm ra bên ngoài; dùng trực tiếp `$_SERVER['HTTP_HOST']` tạo đường dẫn QR dễ bị tấn công đầu độc Host Header; và dùng chung một token cho cả tiếp nhận B2B lẫn tra cứu công khai làm lộ thông tin cá nhân sinh viên.

### 15.3. Cơ sở lý thuyết
Hệ thống tái thiết kế quy trình tạo và quét mã QR theo hai cơ chế cốt lõi được ghi nhận trong mã nguồn hiện hành:
1. **Sinh mã QR ngoại tuyến nội bộ (`LocalQRGenerator`):** Sử dụng thư viện PHP `BaconQrCode` (`GDLibRenderer` kích thước `480`, viền `4`) xuất trực tiếp chuỗi `data:image/png;base64,...` ngay trong bộ nhớ máy chủ, tuyệt đối không phát sinh yêu cầu mạng ra ngoài và kiểm soát ký tự độc hại trong payload.
2. **Tách biệt ngữ cảnh tra cứu công khai và check-in B2B (`DocumentVerificationReference`):** Dùng `safeOrigin()` đọc từ `APP_URL` đã xác thực (cấm HTTPS/Host giả mạo) và dẫn xuất token tra cứu công khai một chiều bằng SHA-256 phân tách miền.

### 15.4. Lý do lựa chọn
Chuyển hóa QR thành thành phần sinh nội bộ không mạng và đóng gói nguyên thủy ngay trong tệp HTML/PDF giúp loại bỏ rủi ro rò rỉ dữ liệu tới máy chủ vẽ QR ngoài trường, bảo toàn hoạt động trong mạng nội bộ cách ly và giảm thiểu nguy cơ khai thác đường dẫn xác minh.

### 15.5. Dữ liệu đầu vào
- Payload URL xác minh hợp lệ từ `DocumentVerificationReference::letterUrl()` hoặc `safeOrigin()`, chiều dài không vượt 1.024 byte, không chứa ký tự điều khiển (`\x00-\x1f`, `\x7f`, `<`, `>`).
- Tham số `?token=` trên các cổng tra cứu `verify-letter.php` và `verify_qr.php`.

### 15.6. Nguyên lý hoạt động
Hệ thống hiện tồn tại song song hai luồng quét mã QR có mục tiêu và mức độ phơi bày dữ liệu khác nhau rõ rệt dựa trên mã nguồn thực tế:
- **Luồng tra cứu công khai giấy giới thiệu (`verify-letter.php`):** Chỉ chấp nhận chuỗi hex 64 ký tự `publicToken = SHA256('Smart-Thesis:letter-public:v1:' . qr_token)`, từ chối ngay mã lỗi HTTP 400 nếu truyền `id` hay `hash` dư thừa, đặt `Cache-Control: no-store`, `Referrer-Policy: no-referrer` và chính sách CSP chặt (`default-src 'none'`). Trang này **chỉ trả về trạng thái `ISSUED` hoặc `NOT_VERIFIED`**, không hiển thị bất kỳ PII sinh viên nào và nêu rõ không liên quan Blockchain (`Blockchain: NOT_APPLICABLE`).
- **Luồng check-in tiếp nhận thực tập doanh nghiệp (`verify_qr.php` -> `api/onboard_student.php`):** Chấp nhận `qr_token` trực tiếp của giấy giới thiệu để doanh nghiệp xem họ tên, MSSV, khoa, tên đơn vị tiếp nhận và nhấn nút xác nhận sinh viên bắt đầu thực tập (`onboarded_status`).

### 15.7. Quy trình xử lý
1. Sinh viên hoặc quản trị viên mở giấy giới thiệu hoặc chứng nhận đã phát hành; giao diện gọi `SimpleQR::getBase64()` -> `LocalQRGenerator::generateBase64()` sinh ảnh PNG Base64 cục bộ.
2. URL nhúng trong mã QR sử dụng gốc `DocumentVerificationReference::safeOrigin()` hoặc `configuredBaseUrl()` lấy từ cấu hình tĩnh `APP_URL` thay vì `HTTP_HOST`.
3. Khi bên thứ ba quét QR công khai tại `verify-letter.php`: máy chủ kiểm tra định dạng token 64-hex, đối chiếu băm trong SQL trên bảng `introduction_letters WHERE SHA2(CONCAT(?, qr_token), 256) = ?`, chỉ trả trạng thái phát hành.
4. Khi doanh nghiệp sử dụng cổng tiếp nhận `verify_qr.php` hoặc `enterprise/scan_qr.php`: trang hiển thị thông tin tiếp nhận sinh viên và gửi JSON qua `POST api/onboard_student.php` để cập nhật trạng thái thực tập.

### 15.8. Công thức hoặc mã giả
Kiểm tra điều kiện hợp lệ payload tạo mã QR ngoại tuyến và URL nguồn gốc an toàn:
```text
GenerateQR(payload):
  Nếu payload == "" hoặc len(payload) > 1024 hoặc khớp [\x00-\x1f\x7f<>]:
    NÉM InvalidArgumentException("INVALID_QR_PAYLOAD")
  Trả về "data:image/png;base64," + base64(BaconQrCode_GDLib_480px(payload))

PublicLetterLookup(token):
  Nếu !match(/^[0-9a-f]{64}$/, token) hoặc có param id/hash: trả HTTP 400
  Tìm duy nhất bản ghi có SHA256("Smart-Thesis:letter-public:v1:" + qr_token) == token
  Trả về trạng thái "ISSUED" / "NOT_VERIFIED" không kèm PII
```

### 15.9. Kết quả đầu ra
Ảnh mã QR nhúng trực tiếp dạng Data URI an toàn trên phiếu/chứng nhận và kết quả xác minh phù hợp đúng cấp độ công khai hoặc tiếp nhận B2B.

### 15.10. Cách tích hợp vào hệ thống
`SimpleQR` làm lớp tương thích gọi `LocalQRGenerator`, phối hợp với `DocumentVerificationReference` tại các trang `student/dashboard.php`, `student/logbook.php`, `student/results.php`, `student/completion-certificate.php`, `student/internship-letter.php`, `enterprise/scan_qr.php`, `verify_qr.php` và `verify-letter.php`.

### 15.11. Ưu điểm
Triệt tiêu sự phụ thuộc mạng vào API vẽ QR ngoài trường; loại bỏ lỗ hổng Host Header Injection ở hàm sinh URL xác minh; tách biệt hoàn toàn link tra cứu công khai không PII (`verify-letter.php`) khỏi token xác nhận tiếp nhận B2B.

### 15.12. Hạn chế
Trang `verify_qr.php` sử dụng token phát hành thô trên tham số GET và cho phép bất kỳ người nào cầm đúng `qr_token` xem tên/MSSV sinh viên để nhấn check-in qua `api/onboard_student.php` (đây là thiết kế tiếp nhận trực tiếp bằng mã cầm tay của doanh nghiệp); trong khi trang `verify-letter.php` chưa ghi log truy vấn chi tiết để giữ tối giản không lưu trạng thái.

### 15.13. Phương pháp đánh giá hiệu quả
Đã được kiểm chứng trong đợt khắc phục Chặng 1 qua việc loại bỏ tham chiếu dịch vụ QR ngoài tại các trang sinh viên và kiểm tra bộ quy tắc định dạng token công khai 64-hex, header CSP và chặn `id`/`hash` tại `verify-letter.php`.

### 15.14. Bằng chứng triển khai
- Bộ tạo mã & tham chiếu: `src/includes/SimpleQR.php`, `src/services/LocalQRGenerator.php`, `src/services/DocumentVerificationReference.php`.
- Điểm quét và hiển thị QR: `src/verify-letter.php`, `src/verify_qr.php`, `src/enterprise/scan_qr.php`, `src/api/onboard_student.php`, `src/student/internship-letter.php`, `src/student/completion-certificate.php`.

---

## Tổng Hợp Đánh Giá Mức Độ Hoàn Thiện Hàm Lượng Kỹ Thuật

Bảng dưới đây đối chiếu trạng thái triển khai và mức độ kiểm chứng của toàn bộ các kỹ thuật cốt lõi trong Smart-Thesis dựa trên mã nguồn hiện hành và `CAPABILITY_STATE_MATRIX.md`:

| Kỹ thuật / Thành phần | Tầng / Module | Trạng thái mã nguồn | Bằng chứng thực thi đã ghi nhận | Giới hạn thực chứng |
|---|---|---|---|---|
| Gale–Shapley DA | `Registration\Domain` | Đã triển khai | Kiểm thử đặc tính trên 50 thị trường tổng hợp | Chưa chứng minh định lý tổng quát khi có gán cứng và chỉnh tay |
| CSP & Tối ưu hội đồng | `Defense\Domain` & `Ddss\Domain` | Đã triển khai | Kiểm thử bộ lập lịch và optimizer | `CspSchedulePlanner` xếp tham lam theo lô; `CouncilOptimizer` giới hạn nhánh |
| BM25 / TF-IDF & Lai | `Intelligence\Application` & `Lexical` | Đã triển khai | Kiểm thử hạ cấp an toàn và bất biến phạm vi | Nhánh ngữ nghĩa phụ thuộc hạn mức API ngoài |
| Text Embedding (Gemini & E5) | `Intelligence\Infrastructure` & `docker/embedding` | Đã triển khai | Khóa hash trọng số E5 và cache `GEMINI_SEARCH_V1` | Gemini từng lỗi `HTTP 429`; không fallback chéo mô hình vector |
| Qdrant Vector DB | `QdrantVectorSearchAdapter` | Đã triển khai | Kiểm thử cục bộ E2 với 50 điểm | Chưa kiểm chứng hiệu năng truy hồi quy mô lớn trên dữ liệu thật |
| Gemini Policy & Redaction | `AiExternalProcessingPolicy` & `DataRedactionService` | Đã triển khai | Test chặn năng lực ngoài allowlist và che PII | Che văn bản tự do bằng regex không bảo chứng ẩn danh tuyệt đối |
| Phân tích rủi ro tiến độ | `AnalyzeProjectHealth` | Đã triển khai | Test ranh giới không đột biến CSDL Core | Thuần dựa trên luật ngưỡng nhật ký, chưa có mô hình dự báo lịch sử |
| DDSS (Funnel, Workload, What-If, SkillGap) | `Ddss` | Đã triển khai | Test phạm vi khoa/đợt và tính thuần khiết | Khớp nhãn kỹ năng chính xác, dữ liệu kỹ năng là `SELF_DECLARED` |
| RFC 8785 Canonicalization & SHA-256 | `Trust\Canonicalization` & `DocumentVerificationReference` | Đã triển khai | Test chuẩn hóa Unicode và vector kiểm tra băm | Yêu cầu chuẩn cấu trúc mảng PHP trước khi tuần tự hóa |
| Ed25519 / RSA-SHA256 Signing | `Trust\Signing` | Đã triển khai | Test ký/kiểm tra và phát hiện giả mạo | Dịch vụ B2B cũ (`DigitalSignatureService`, `EvaluationPKIService`) vẫn dùng HMAC |
| RFC 3161 TSA | `OpenSslRfc3161Provider` | Đã triển khai | Test verify TSR với OpenSSL và `nonce` | Phụ thuộc binary OpenSSL và máy chủ TSA ngoài khi chạy thật |
| Merkle Tree | `Trust\Domain\Model\MerkleTree` | Đã triển khai | Test dựng cây/proof và benchmark CPU | Dùng quy ước riêng `ODD-DUPLICATE-NO-PREFIX` |
| Blockchain AcademicAnchor & Portable Proof V1 | `Trust\Blockchain` & `VerifyFinalizedFactProof` | Đã triển khai | Ganache 1337 + Sepolia 11155111 (`0xEBb9...8Da`) | Mới neo mạng thử nghiệm Sepolia; chưa gắn W3C DID/JSON-LD ngoài |
| Offline QR & Public Lookup | `LocalQRGenerator` & `verify-letter.php` | Đã triển khai | Xác nhận loại bỏ QR API ngoài ở Chặng 1 | Luồng `verify_qr.php` check-in B2B dùng bearer token thô |
