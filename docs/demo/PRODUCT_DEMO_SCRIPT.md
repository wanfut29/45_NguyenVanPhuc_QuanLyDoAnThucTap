# Product demo script

## Kịch bản tuyến tính 12 phút

Operator đọc checklist trước. Các bước có gate được thay bằng fallback ngay, không chờ network/quota. Không đăng ký/duyệt/sửa điểm trong demo.

| Thời gian | Bước | What to click | What to say | What result should appear | What NOT to claim |
|---|---|---|---|---|---|
| 0:00–1:00 | Đăng nhập | Mở /login.php, dùng DEMO-STUDENT-01, không chiếu file password. | Đây là TD01 synthetic, tách dữ liệu thật. | Dashboard student95. | Không nói đây là tài khoản sinh viên thật. |
| 1:00–2:00 | Dashboard và Dark Mode | Bấm theme, chuyển tối/sáng, refresh một lần. | Giao diện hỗ trợ xem trên nhiều kích thước; các số là fixture synthetic. | Theme giữ; các thẻ và menu đọc được. | Chưa có browser evidence mới thì không tuyên bố mọi viewport PASS. |
| 2:00–3:30 | Topic browse + BM25 | Mở topics, nhập Q02, chọn LEXICAL. | BM25 xếp theo từ khóa, không cần API Gemini. | actualLEXICAL; đối chiếu snapshot, mở card. | Không gọi keyword search là semantic. |
| 3:30–5:00 | Semantic và Hybrid, có gate | Chỉ khi quota/cache/key sẵn: Q03 SEMANTIC rồi Q05 HYBRID. Hiện chọn fallback BM25, mở receipt cũ để giải thích giới hạn. | Thiết kế kết hợp Gemini Embedding với BM25. Hôm nay provider chưa sẵn thì tôi chỉ trình diễn chế độ lexical. | Live gate BLOCKED; fallback label rõ. Nếu live chạy phải actualSEMANTIC/HYBRID và provenance thật. | Không fake Hybrid, không lấy smoke50 làm full corpus PASS; không bấm lặp khi429. |
| 5:00–6:30 | AI03 recommendation | Mở topics?source=ai&q=PHP+SQL&mode=LEXICAL hoặc recommendations UI khi fallback sẵn; mở detail/reason. | Gợi ý là tham khảo từ relevance và constraint; không tự duyệt đề tài hoặc phân công giảng viên. | Score components, explanation deterministic; fallbackLEXICAL được chỉ rõ. | Không accuracy95%, confidence%, forcedmatch99%, RLHF hay GPAsemantic. |
| 6:30–7:30 | Personal Profile | Mở /student/profile.php, chỉ xem PHP; SQL. | Kỹ năng do sinh viên tự khai, tách hồ sơ học thuật. | SELF_DECLARED, không sửa profile trong demo. | Không verified skill. |
| 7:30–9:00 | E-Profile và provenance | Mở /student/e-profile.php, đọc từng section, chỉ các badge. | Hồ sơ chỉ đọc tổng hợp dữ liệu nhà trường; hiện BUILDING, chưa phải chứng thư đã cấp. | Topic1/supervisor19/finalized data theo quyền; Merkle/profile chainNOT_AVAILABLE. | Không suy graduation/ISSUED/ACTIVE từ grade. |
| 9:00–10:30 | Local Merkle | Bấm kiểm proof công khai; dán proof-valid ngoài repo; rồi mutated proof. | Đây là phép toán Merkle local: proof gắn với root đầu vào. Root chưa xác minh issuer hoặc Sepolia. | LOCALLY_VALID_PROOF_UNTRUSTED_ROOT; mutated INVALID_PROOF. | Không Blockchain Verified, không fake tx/block/contract. |
| 10:30–11:30 | Public / print | Quay owner; bấm print, xem preview; public verifier ở cửa sổ riêng. | Bản in là hồ sơ đang tổng hợp. Public page không cung cấp danh bạ/hồ sơ cá nhân. | Print giữ provenance; public credentialNOT_AVAILABLE. | Không gọi bản in là bằng/chứng thư đã cấp. |
| 11:30–12:00 | Giới hạn | Trở về màn E-Profile, đọc limitation ngắn. | AI hỗ trợ; hiệu quả nghiên cứu chưa đo; Sepolia chưa sẵn. Toàn bộ demo synthetic. | Kết thúc không đổi workflow. | Không product production-ready, không hybrid tốt hơn BM25/E5. |

## Bản 5 phút dự phòng

| Thời gian | What to click | What to say | What result should appear | What NOT to claim |
|---|---|---|---|---|
| 0:00–0:40 | Login DEMO-STUDENT-01 | Dữ liệu synthetic local | Student95 dashboard | Không dữ liệu thật |
| 0:40–1:30 | Topic search Q02 LEXICAL | BM25 dùng overlap; Gemini/Hybrid hiện unavailable. Chỉ bấm live khi đã đủ readiness trước buổi demo | LEXICAL và kết quả fixture | Không diễn lexical thành Hybrid |
| 1:30–2:30 | topics?source=ai&q=PHP+SQL&mode=LEXICAL; mở explanation | Recommendation dựa signals, kỹ năng tự khai; live Gemini chưa trình diễn | Gợi ý advisory/SELF_DECLARED; nếu route lỗi chuyển snapshot và nói rõ | Không accuracy hay automatic approval |
| 2:30–3:30 | e-profile.php | Chỉ đọc, SCHOOL_AUTHORITATIVE khác AI_SUGGESTED | BUILDING, provenance, NOT_AVAILABLE chain | Không issued/active |
| 3:30–4:40 | verify-e-profile.php, proof-valid + mutated | Local Merkle kiểm nội dung với root supplied | Local valid / invalid proof | Không blockchain hoặc trusted issuer |
| 4:40–5:00 | Print link nếu kịp; đọc giới hạn | Research NOT_MEASURED, Sepolia chưa active | Kết thúc rõ giới hạn | Không production readiness |

## Fallback theo lỗi

- Gemini429/missing key/timeout: dừng request, chọn LEXICAL, nói actual mode. Không đổi key/account/provider. Không dùng E5/pseudo/mock. Cache994/2340 chưa đủ cho full workload. Live receipt cũ chỉ dùng như evidence historical, không dựng ảnh live giả.
- AI03 UI/API lỗi: trình bày snapshot/source flow đã ghi, ghi demo step BLOCKED; không bịa recommendation explanation. Có thể mở lexical source=ai nếu thực chạy được.
- TR04: dùng TR03 public verifier; nói Sepolia NOT_AVAILABLE, không hiển thị fake metadata.
- Public root untrusted: nói local proof không xác nhận ai phát hành. E-Profile link Merkle chưa có thì giữ NOT_AVAILABLE.
- CDN/network lỗi: Tailwind/fonts/icons/SweetAlert còn external. Local theme/e-profile CSS hỗ trợ một phần, không bảo đảm offline toàn app. Dùng screenshot/operator đã chụp trước, ghi rõ snapshot; hoặc public proof/print có local CSS. Không sửa source để né lỗi trong buổi demo.
- DB/runtime lỗi: không restore/reset tại chỗ; dùng snapshot có ghi nguồn/ngày. Dừng giao dịch, giữ dirty state, dùng workflow TD01 có guard/backup sau buổi demo.
- Phase/route restriction: dùng primary95 completed thesis/submissions, không đổi status để mở route. Nếu scope không cho thì ghi BLOCKED.
