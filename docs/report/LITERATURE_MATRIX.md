# LITERATURE_MATRIX — REPORT-R2.3

Quy ước: **Full** = nguồn có evidence trực tiếp; **Partial** = chỉ bao phủ một phần; **None** = nguồn cho thấy không thuộc phạm vi; **NR** = nguồn không báo cáo; **Proposed/Targeted** = trạng thái Smart-Thesis, không phải kết quả. Ma trận đối chiếu phạm vi, không xếp hạng hơn-kém.

| Nguồn/phương pháp | Semantic similarity / screening | Human annotation | Academic provenance | Hash/timestamp/IPFS/blockchain | Merkle / on-chain reduction | Cost / verification time | Version/lifecycle | Giới hạn được nguồn hỗ trợ |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Reimers & Gurevych, Sentence-BERT (2019), arXiv:1908.10084 | Full: sentence embedding/similarity | NR | None | None | None | Partial: inference-speed motivation | NR | Mô hình cho câu; Smart-Thesis phải tự đặc tả chunking/tài liệu dài |
| Gale & Shapley (1962), *American Mathematical Monthly* 69(1) | None | None | None | None | None | NR | NR | Stability chỉ trong mô hình/giả định đã phát biểu; không suy ra fairness cho coupled constraints |
| Turkanović et al., EduCTX (2018), DOI 10.1109/ACCESS.2018.2789929 | None | NR | Partial: higher-education credit/grade record | Full: Ark blockchain proof-of-concept | NR | NR | Partial: ECTS credit context | Không bao phủ toàn bộ vòng đời đồ án; không được rút gọn thành chỉ cấp bằng cuối khóa |
| Fartitchou et al., BlockMEDC (2024), arXiv:2410.07258 | None | NR | Full: digital certificate scenario | Full: Ethereum smart contracts và IPFS theo preprint | NR | NR | Partial: certificate lifecycle | Không dùng nguồn này để claim zk-Rollups hoặc giảm phí 100 lần |
| RFC 8785 (2020) | None | None | Partial: canonical payload building block | Full: canonical JSON specification | None | None | Full: deterministic representation rules | Không phải credential hoặc blockchain standard |
| W3C VC Data Model v2.0 (2025 Recommendation) | None | Partial: issuer/holder/verifier roles | Full: credential data model | Partial: securing mechanisms are ecosystem-dependent | NR | NR | Full: status/lifecycle concepts | Data model không tự chứng minh một prototype interoperable |
| Smart-Thesis hiện tại | Local/limited Qdrant; Gemini 429; DATA-R 0 | Proposed/Targeted | Local signed-credential prototype | RSA/TSA current; Ganache local E2 | Local prototype | Local gasUsed only | Partial | Chưa có research evaluation hoặc Sepolia deployment |

Khoảng trống được Smart-Thesis nhắm tới là tích hợp quản lý vòng đời học thuật với hỗ trợ semantic và provenance có ranh giới quyền quyết định. Claim chất lượng semantic cần DATA-R/baseline; claim allocation cần đánh giá riêng; claim public anchoring cần Sepolia experiment. Không nguồn nào ở trên chứng minh hệ thống hiện tại giải quyết hoàn toàn các khoảng trống này.
