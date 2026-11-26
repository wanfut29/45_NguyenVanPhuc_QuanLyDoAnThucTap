# Expert Gold-Set Annotation & Inter-Rater Agreement Protocol

This document defines the formal annotation guidelines, relevance grading rubric, and statistical agreement protocol for establishing the ground-truth benchmark dataset (**DATA-R**), in adherence to **Rule 15** and **Rule 16**.

---

## 1. Relevance Grading Rubric (4-Level Scale)

Each candidate pair $(Q_i, D_j)$ consisting of a query proposal $Q_i$ and a retrieved prior thesis document $D_j$ is evaluated on an ordinal scale $r \in \{0, 1, 2, 3\}$:

| Grade | Label | Operational Definition | Example |
| :---: | :--- | :--- | :--- |
| **0** | **Unrelated** | Disjoint research field, incompatible problem domain, and differing technical methodology. | *Query*: "Phát hiện mã độc Android qua phân tích luồng điều khiển" vs. *Candidate*: "Hệ thống quản lý chuỗi cung ứng nông sản trên web". |
| **1** | **Related Field** | Same broad disciplinary area (e.g. Machine Learning, Distributed Systems), but fundamentally different application domain and problem statement. | *Query*: "Nhận diện khuôn mặt thời gian thực trên thiết bị nhúng" vs. *Candidate*: "Phân loại cảm xúc văn bản tiếng Việt sử dụng BERT". |
| **2** | **Substantially Related** | High overlap in problem formulation, core algorithmic methodology, and evaluation metrics; substantial literature citation expected. | *Query*: "Phân đoạn ảnh CT phổi hỗ trợ chẩn đoán viêm phổi bằng UNet" vs. *Candidate*: "Phát hiện tổn thương phổi trên ảnh X-Quang ngực qua mạng nơ-ron tích chập". |
| **3** | **Near-Duplicate Scope** | Identical or nearly indistinguishable research scope, problem formulation, and target implementation; potential academic duplication risk. | *Query*: "Xây dựng hệ thống khuyến nghị đề tài tốt nghiệp dùng thuật toán Gale-Shapley" vs. *Candidate*: "Hệ thống phân bổ đề tài khóa luận đại học ứng dụng Gale-Shapley". |

---

## 2. Multi-Annotator Protocol & Anonymization

1. **Annotator Panel**: 3 independent domain experts (faculty lecturers or doctoral researchers in Computer Science / Software Engineering).
2. **Double-Blind Procedure**: Annotators receive pairs $(Q_i, D_j)$ in randomized order without author names, university names, or model similarity scores.
3. **Recorded Data**:
   - `pair_id`: Unique string identifier
   - `query_id`: Anonymized query identifier
   - `candidate_id`: Anonymized candidate topic identifier
   - `annotator_id`: Anonymized identifier (`ANN-01`, `ANN-02`, `ANN-03`)
   - `relevance_grade`: Integer in $\{0, 1, 2, 3\}$
   - `timestamp`: ISO 8601 evaluation timestamp
   - `rationale`: Optional textual justification for grades 2 and 3

---

## 3. Inter-Rater Reliability & Statistical Evaluation

Inter-rater agreement must be measured and interpreted objectively using an appropriate statistic based on the pairwise annotation structure:

1. **Statistic Selection**:
   - **Fleiss' Kappa ($\kappa$)**: When fixed panels of $m \ge 3$ raters annotate all candidate pairs.
   - **Krippendorff's Alpha ($\alpha$)**: When annotator assignments are incomplete or contain missing pairwise evaluations.
   - **Cohen's Weighted Kappa ($\kappa_w$)**: For pairwise rater comparisons that account for ordinal penalty distances between grades (e.g., disagreement between 0 and 3 is penalized more heavily than between 1 and 2).
2. **Measurement & Reporting Protocol**:
   - Measure and report the **exact observed agreement value** alongside raw judgment distributions.
   - Provide standard error or 95% bootstrap confidence intervals if sample size permits.
   - **No Threshold Manipulation**: Never relabel or discard discordant judgments merely to reach an arbitrary target coefficient (e.g. $\ge 0.60$). Disagreement reflects genuine subjective relevance ambiguity and must be preserved for error analysis.

---

## 4. Consensus & Tie-Breaking Procedure

- When 2 out of 3 annotators agree, the majority grade is accepted as the consensus grade.
- When all 3 annotators disagree (e.g. grades 0, 1, 2) or there is a split between relevant ($r \ge 2$) and non-relevant ($r < 2$), an adjudication session reviews the query and candidate abstracts to assign a binding consensus grade.
- **Rule on Fabricated Agreement**: Agreement metrics must be computed from raw logged annotation files; inventing or hardcoding $\kappa$ values without raw rater logs is strictly prohibited.
