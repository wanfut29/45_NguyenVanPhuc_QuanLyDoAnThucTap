# REFERENCE_AUDIT — REPORT-R2.4

Tra cứu ngày 2026-09-14. 17 khóa thực sự được trích dẫn trong tài liệu; không đếm khóa ở comment mẫu trong main.tex. Các mục .bib chưa dùng được bảo toàn nhưng không xuất hiện trong bibliography. Style numeric/IEEE và backend Biber được giữ nguyên.

| Khóa | Nguồn đã tiếp cận | Metadata và phạm vi hỗ trợ |
|---|---|---|
| manning2008ir | https://nlp.stanford.edu/IR-book/ | Manning, Raghavan, Schütze; CUP2008; trọng số từ vựng và truy hồi. Không kết quả riêng Smart-Thesis |
| reimers2019sentence | https://aclanthology.org/D19-1410/ và PDF toàn văn | Reimers/Gurevych, EMNLP-IJCNLP2019,3982–3992, DOI10.18653/v1/D19-1410; embeddings/cosine/STS, không suy chất lượng tiếng Việt |
| nguyen2020phobert | https://aclanthology.org/2020.findings-emnlp.92/ và PDF toàn văn | Dat Quoc Nguyen/Anh Tuan Nguyen, FindingsEMNLP2020,1037–1042, DOI10.18653/v1/2020.findings-emnlp.92; tác vụ NLP, chưa là benchmark khóa luận |
| turkanovic2018eductx | https://arxiv.org/pdf/1710.09918 | Toàn văn tác giả; IEEE Access6,5112–5127,2018, DOI10.1109/ACCESS.2018.2789929; tín chỉ học phần/ECTX/đa chữ ký; không claim chỉ cấp bằng |
| fartitchou2024blockmedc | https://arxiv.org/html/2410.07258v1 | Phiên bản v1/2024, 5 tác giả trong .bib; chứng chỉ/e-portfolio/Ethereum/IPFS; không claim zk-rollups/giảm phí100lần; không so đơn vị chi phí với gasUsed |
| fowler2015monolith | https://martinfowler.com/bliki/MonolithFirst.html | Fowler2015; trade-off ranh giới dịch vụ, không benchmark |
| evans2015ddd | https://www.domainlanguage.com/wp-content/uploads/2016/05/DDD_Reference_2015-03.pdf | Eric Evans, reference March2015; bounded context/entity/value object/repository; không đồng nhất DDD với Clean Architecture |
| mysql84transactions | https://dev.mysql.com/doc/refman/8.4/en/innodb-transaction-model.html | Oracle MySQL8.4 docs; transaction/isolation/locking; không chứng nhận chống race toàn app |
| owaspsession | https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html | Tài liệu OWASP; quản lý phiên; đối chiếu riêng với source |
| owaspcsrf | https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html | Tài liệu OWASP; token không thay quyền/ownership |
| omg2017uml | https://www.omg.org/spec/UML/2.5.1 | OMG UML2.5.1,2017; ký pháp usecase/class/activity; ERD không gán thành UML |
| gale1962college | https://www.math.utoronto.ca/mccann/assignments/477/GaleShapley62.pdf | Toàn văn gốc Gale/Shapley,Monthly69(1),9–15,1962; metadata DOI10.1080/00029890.1962.11989827 từ trang nhà xuất bản được chỉ mục; tải trang publisher lỗi; không áp định lý ngoài giả thiết |
| nist2015sha | https://www.nist.gov/publications/secure-hash-standard-shs | FIPS180-4,2015, DOI10.6028/NIST.FIPS.180-4; SHA256, không khẳng định va chạm bất khả về toán học |
| adams2001internet | https://www.rfc-editor.org/rfc/rfc3161.html | Adams/Cain/Pinkas/Zuccherato,2001; timestamp message imprint/TSA, không blockchain |
| w3c2025vc | https://www.w3.org/TR/vc-data-model-2.0/ | W3C Recommendation2025; mô hình credential, không tự chứng nhận prototype liên thông |
| rundgren2020jcs | https://www.rfc-editor.org/rfc/rfc8785.html | Rundgren/Jordan/Erdtman,2020, DOI10.17487/RFC8785; giữ chuỗi, số và thứ tự khóa; 11 ca chưa đủ chứng nhận |
| rfc9162 | https://www.rfc-editor.org/rfc/rfc9162.html | Laurie/Messeri/Stradling,2021, DOI10.17487/RFC9162; CTv2/Merkle; chỉ đối chiếu nguyên lý, nguyên mẫu có quy ước cây khác |

Các bảng phân biệt “không báo cáo trong phạm vi đối chiếu” và “không áp dụng”, không dùng absence trong abstract làm bằng chứng không hỗ trợ. Không ép số lượng tài liệu, không chèn DOI hoặc nguồn giả.
