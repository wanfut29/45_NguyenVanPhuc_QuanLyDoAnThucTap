# AI demo query pack

DEMO_TEST_FIXTURES_ONLY. Không gửi PII. Live Q03–Q07 BLOCKED đến khi provider và cache đủ; không tự phát sinh doc rebuild. Ba truy vấn live dự kiến Q03/Q05/Q06 chỉ là representative candidates, chưa có stable-output evidence nên chưa chọn để trình diễn live.

| query_id | query_text | expected_mode | expected_behavior / expected type of result |
|---|---|---|---|
| Q01 | Tìm đề tài Academic database workflow | LEXICAL | Overlap tiêu đề database workflow; ranking theo BM25 thật, không fix vị trí |
| Q02 | Tìm đề tài dùng PHP SQL | LEXICAL | Overlap description/skills; không xem skill là đã kiểm chứng |
| Q03 | Tôi muốn xây dựng quy trình lưu trữ dữ liệu học thuật | SEMANTIC | Paraphrase tiếng Việt; kiểm actual SEMANTIC, không dự đoán ranking hay chất lượng |
| Q04 | Đề tài về phương pháp tổ chức cơ sở dữ liệu trong trường học | SEMANTIC | Same domain paraphrase; nội dung fixture đồng nhất, không test khác methodology được |
| Q05 | Tìm đề tài database kết hợp phương pháp PHP SQL | HYBRID | Kiểm cả lexical và semantic signal, alpha0.5 heuristic |
| Q06 | Tôi quan tâm xây dựng hệ thống học thuật bằng PHP và SQL | HYBRID | AI03 advisory; kỹ năng profile tự khai, explanation từ signals |
| Q07 | Tìm đề tài về quy trình học thuật | SEMANTIC | Chỉ khi provider sẵn; nếu không UNAVAILABLE, không chuyển thành PASS |
| Q08 | Gợi ý đề tài PHP SQL khi dịch vụ ngữ nghĩa không khả dụng | HYBRID | Trong runtime local không key: actual LEXICAL + fallback reason, không fake hybrid |
| Q09 | Thiên văn lỗ đen sóng hấp dẫn | LEXICAL | Không token overlap; zero/low score có thể vẫn trả top-k. Không buộc empty nếu thuật toán không threshold |
| Q10 | SYN-TOP-002340 | LEXICAL | Exact synthetic title token; dùng snapshot đã chạy thay vì tự đặt top1 |
