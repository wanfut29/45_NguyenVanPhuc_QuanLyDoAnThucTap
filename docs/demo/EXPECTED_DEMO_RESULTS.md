# Expected demo results

SNAPSHOT_FOR_DEMO; SQL_BACKED/application service, không browser result hay research ground truth. Captured 2026-10-06 tại base aac5db7a1c4c66d42987c2fdcb65045bdf5427f6. Actor95, SqlAuthorizedTopicCandidateSource, TopicRetrievalBridge. Provider adapter được inject apiKey rỗng cho unavailable fixture: 0 external requests, không vector writes. Raw snapshots ngoài repo: /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/snapshots.json.

| Query ID | actual_mode | fallback_reason | Top topics / titles / actual scores |
|---|---|---|---|
| Q01 | LEXICAL | None | 2340: SYN-TOP-002340 Academic database workflow (score=0.2727); 2339: SYN-TOP-002339 Academic database workflow (score=0.2727); 2338: SYN-TOP-002338 Academic database workflow (score=0.2727); 2337: SYN-TOP-002337 Academic database workflow (score=0.2727); 2336: SYN-TOP-002336 Academic database workflow (score=0.2727) |
| Q02 | LEXICAL | None | 2340: SYN-TOP-002340 Academic database workflow (score=0.1304); 2339: SYN-TOP-002339 Academic database workflow (score=0.1304); 2338: SYN-TOP-002338 Academic database workflow (score=0.1304); 2337: SYN-TOP-002337 Academic database workflow (score=0.1304); 2336: SYN-TOP-002336 Academic database workflow (score=0.1304) |
| Q09 | LEXICAL | None | Không có items |
| Q10 | LEXICAL | None | 2340: SYN-TOP-002340 Academic database workflow (score=0.9184); 2339: SYN-TOP-002339 Academic database workflow (score=0.1837); 2338: SYN-TOP-002338 Academic database workflow (score=0.1837); 2337: SYN-TOP-002337 Academic database workflow (score=0.1837); 2336: SYN-TOP-002336 Academic database workflow (score=0.1837) |
| unavailable_semantic | UNAVAILABLE | GEMINI_UNAVAILABLE | Không có items |
| unavailable_hybrid | LEXICAL | GEMINI_UNAVAILABLE | 2340: SYN-TOP-002340 Academic database workflow (score=0.0698); 2339: SYN-TOP-002339 Academic database workflow (score=0.0698); 2338: SYN-TOP-002338 Academic database workflow (score=0.0698); 2337: SYN-TOP-002337 Academic database workflow (score=0.0698); 2336: SYN-TOP-002336 Academic database workflow (score=0.0698) |

AI03 live Gemini NOT_RUN. Fresh SQL/application lexical snapshot được chạy riêng, không browser validation; retrieval_mode=LEXICAL_BM25, authority=NONE, skill_provenance=SELF_DECLARED. Raw receipt: /home/ducph/Projects/evidence_DEMO_MANUAL_TEST_01/recommendation-lexical.json.

Historical REAL_PRODUCT_INTEGRATION_SMOKE (không phải fresh PASS): GEMINI-VECTOR-RESUME-02 có SEMANTIC PASS trên50 candidate cached được cấp quyền, query database topic1, latency824.717ms. Request HYBRID sau đó429 và actualLEXICAL; AI03 NOT_RUN. Không áp dụng kết quả subset này cho toàn2340topics. Raw receipt `/home/ducph/Projects/evidence_GEMINI_VECTOR_RESUME_02/integration-smoke.json`.

Fresh local HTTP: `/verify-e-profile.php` POST proof-valid trả200/LOCALLY_VALID_PROOF_UNTRUSTED_ROOT; proof-mutated trả200/INVALID_PROOF. Root `65a56c805e7cb35437fe71db5f9932f2e774d0ee75fda99d2cb2bba51f8c3f60` thuộc batch TR03 synthetic1200facts đã tạo trước; không linked/issued credential của student95. Fresh check chỉ phép toán proof, không rebuild batch, không issuer verification/blockchain.

Owner E-Profile expected từ source: BUILDING; Merkle liên kết và Sepolia NOT_AVAILABLE. Lifecycle khác chưa có live fixture. Private entity/account mappings không giả định. Trạng thái page UI cần ghi Actual result khi người kiểm thử chạy.

## AI03 lexical actual snapshot

| Topic | Recommendation score | Actual signals | Actual explanations |
|---|---|---|---|
| 2291: SYN-TOP-002291 Academic database workflow | 0.4152 | lexical=0.1304; skills=1; semantic=None; SELF_DECLARED | Phù hợp với 2 kỹ năng do sinh viên khai báo: [PHP, SQL] (kỹ năng chưa qua kiểm định).; Sinh viên đáp ứng điều kiện học vụ hiện hành đối với Đồ án tốt nghiệp; Đề tài còn 1/1 chỉ tiêu đăng ký; Điểm truy vấn từ vựng BM25: 0.1304 (bm25-k1.2-b0.75). |
| 2292: SYN-TOP-002292 Academic database workflow | 0.4152 | lexical=0.1304; skills=1; semantic=None; SELF_DECLARED | Phù hợp với 2 kỹ năng do sinh viên khai báo: [PHP, SQL] (kỹ năng chưa qua kiểm định).; Sinh viên đáp ứng điều kiện học vụ hiện hành đối với Đồ án tốt nghiệp; Đề tài còn 1/1 chỉ tiêu đăng ký; Điểm truy vấn từ vựng BM25: 0.1304 (bm25-k1.2-b0.75). |
| 2293: SYN-TOP-002293 Academic database workflow | 0.4152 | lexical=0.1304; skills=1; semantic=None; SELF_DECLARED | Phù hợp với 2 kỹ năng do sinh viên khai báo: [PHP, SQL] (kỹ năng chưa qua kiểm định).; Sinh viên đáp ứng điều kiện học vụ hiện hành đối với Đồ án tốt nghiệp; Đề tài còn 1/1 chỉ tiêu đăng ký; Điểm truy vấn từ vựng BM25: 0.1304 (bm25-k1.2-b0.75). |
| 2294: SYN-TOP-002294 Academic database workflow | 0.4152 | lexical=0.1304; skills=1; semantic=None; SELF_DECLARED | Phù hợp với 2 kỹ năng do sinh viên khai báo: [PHP, SQL] (kỹ năng chưa qua kiểm định).; Sinh viên đáp ứng điều kiện học vụ hiện hành đối với Đồ án tốt nghiệp; Đề tài còn 1/1 chỉ tiêu đăng ký; Điểm truy vấn từ vựng BM25: 0.1304 (bm25-k1.2-b0.75). |
| 2295: SYN-TOP-002295 Academic database workflow | 0.4152 | lexical=0.1304; skills=1; semantic=None; SELF_DECLARED | Phù hợp với 2 kỹ năng do sinh viên khai báo: [PHP, SQL] (kỹ năng chưa qua kiểm định).; Sinh viên đáp ứng điều kiện học vụ hiện hành đối với Đồ án tốt nghiệp; Đề tài còn 1/1 chỉ tiêu đăng ký; Điểm truy vấn từ vựng BM25: 0.1304 (bm25-k1.2-b0.75). |

Scoring formula từ receipt: 0.50×retrieval +0.35×self_declared_skill +0.15×self_declared_expertise, DESIGN_HEURISTIC. Semantic/hybrid null trong snapshot này, không gọi điểm0.4152 là41.52%confidence. Constraint nói chưa có đăng ký chính thức là scope active registrations; student95 đã có completed record, không xóa/chỉnh record để làm statement khác.

Fresh EP_VIEW fixture test12/12, exit0: renderer labels/escape/null/provenance; không xác nhận live lifecycle khác BUILDING hoặc manual/browser PASS.
