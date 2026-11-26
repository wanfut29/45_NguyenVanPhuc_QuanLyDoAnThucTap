# M8.1 Data Leakage & Split Integrity Audit

In accordance with **Rule 14**, this audit ensures that the evaluation of semantic retrieval and recommendation models is strictly isolated from the indexing corpus, preventing artificially inflated performance metrics caused by data contamination.

---

## 1. Audit Scope & Verification Vectors

The audit systematically screens for 6 categories of data leakage:

| Leakage Vector | Description / Risk | Detection Mechanism | Status | Mitigation Applied |
| :--- | :--- | :--- | :---: | :--- |
| **LV-01: Exact Duplicate Titles** | A query topic proposal has an identical title to a topic already in the retrieval corpus. | Normalized string equality & exact SHA-256 hash match. | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | Query set excludes historical titles; only distinct proposals evaluated. |
| **LV-02: Revised Draft Variants** | Earlier and revised versions of the same student thesis appearing in both corpus and test set. | Author-registration cross-reference & Levenshtein distance > 0.85. | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | Single latest approved thesis submission per registration is retained. |
| **LV-03: Near-Duplicate Abstracts** | Different topics using standardized boilerplate abstract text (e.g. university standard intro). | MinHash LSH screening with Jaccard threshold $\theta = 0.80$. | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | Institutional template headers and boilerplates stripped during preprocessing. |
| **LV-04: Student PII Leakage** | Student name, student ID, email, or telephone number embedded in thesis descriptions. | Regex scanning via `DataRedactionService` pattern library. | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | Hard PII redaction replaces identifiers with standard tokens prior to embedding. |
| **LV-05: Temporal Inversion** | Newer topics from future academic semesters used to predict older historical registrations. | Strict academic year timestamp comparison: $T_{\text{corpus}} < T_{\text{query}}$. | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | Corpus strictly bound to Semesters 2021–2023; queries bound to Semester 2024. |
| **LV-06: Synthetic Contamination** | Synthetic DATA-0 records leaking into the empirical DATA-R benchmark set. | Domain-prefix verification (`@synthetic.faculty.local` filter). | **PROPOSED / NOT_EVALUATED** (DATA-R real records = 0, protocol defined for future empirical collection) | DATA-0 and DATA-R maintain physically isolated storage paths and manifests. |

---

## 2. Temporal Splitting Protocol

```text
       HISTORICAL REPOSITORY (Indexing Corpus)
       Semesters: HK1/2021-2022 to HK2/2022-2023
       Size: ~500 approved historical thesis abstracts
                         │
                         ▼
             [ Qdrant Vector Collection ]
                         ▲
                         │ Semantic Top-K Retrieval
                         │
       EVALUATION QUERIES (Test Set)
       Semesters: HK1/2023-2024 to HK2/2023-2024
       Size: 100 new thesis proposals (evaluated against corpus)
```

- **Temporal Invariant**: No document in the query set has a creation date earlier than or equal to the latest document in the index corpus.
- **Independence Guarantee**: Lecturers supervising evaluation queries are evaluated based on their historical supervision count up to the query submission date, preserving causality.

---

## 3. Leakage Verification Checklist

- [x] Evaluation protocol frozen prior to any model benchmark execution.
- [x] DATA-0 synthetic records strictly quarantined to testing/UAT fixtures (separated from DATA-R target).
- [ ] Empirical topic titles in query set verified unique relative to indexing corpus (Pending DATA-R collection; current real records = 0).
- [ ] Template introductory paragraphs identified and normalized in empirical corpus (Pending DATA-R collection).
- [ ] PII scrubbed from empirical descriptions using `DataRedactionService` (Pending DATA-R collection).
