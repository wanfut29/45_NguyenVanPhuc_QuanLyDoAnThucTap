# M8 Intelligence Research Subsystem

This directory contains the formal research assets, evaluation protocols, and empirical specifications for **M8 Intelligence**: AI-Assisted Academic Decision Support in the Smart-Thesis platform.

---

## 1. Core Focus

The scientific objective of M8 is **Explainable Constraint-Aware Human-in-the-Loop Academic Recommendation**, tackling:
1. **Semantic Topic Similarity**: Identifying overlapping prior works and screening duplication risks.
2. **Supervisor Recommendation**: Matching student research proposals to eligible faculty supervisors under strict operational capacity and department quota constraints.
3. **Evidence-Grounded Explanations**: Providing deterministic, verifiable rationales for recommendations to empower human decision-makers.

---

## 2. Directory Manifest

| File | Purpose |
| :--- | :--- |
| **`M8_0_RESEARCH_CONTRACT.md`** | Research questions (RQ-AI-01..05), hypotheses, authority boundary, cost model, failure policies. |
| **`DATA_LINEAGE.md`** | End-to-end data provenance from Core MySQL tables to vector embeddings, PII removal, and normalization. |
| **`DATASET_CARD.md`** | Clear separation between synthetic DATA-0 (testing only) and empirical DATA-R (research gold-set). |
| **`GOLD_SET_PROTOCOL.md`** | Expert annotation guidelines, 4-level relevance rubric, and Fleiss' Kappa protocol. |
| **`EVALUATION_PROTOCOL.md`** | Formal mathematical definitions of Precision@K, Recall@K, nDCG@K, MRR, and temporal split. |
| **`ALGORITHM_TRACEABILITY.md`**| Mathematical formulations of TF-IDF, Vector Cosine, Dimension Truncation, and Constraint Reranking. |
| **`EXPERIMENTS.md`** | Detailed execution recipes for EXP-AI-001 through EXP-AI-105. |
| **`results/`** | Empirical benchmark output logs, latency distributions, and raw evaluation measurements. |

---

## 3. Strict Boundary Rules
- **AI NEVER Mutates Academic State**: AI produces candidate rankings and evidence cards. Humans approve, assign, and grade.
- **Zero PII Leakage**: Student names, student IDs, phone numbers, and emails are stripped prior to external model API calls.
- **No Claims Without Experiments**: All accuracy and latency statements require recorded experiment runs in `results/`.
