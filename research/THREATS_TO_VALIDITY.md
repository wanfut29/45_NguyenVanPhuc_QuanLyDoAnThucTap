# Threats to Validity

In adherence to scientific rigor and **Rule 98**, this document identifies, evaluates, and details mitigations for potential threats to the validity of the empirical findings across the Smart-Thesis M8 Intelligence and M9 Trust research programs.

---

## 1. Construct Validity (Are we measuring what we claim to measure?)

- **Semantic Similarity vs. Plagiarism**:
  - *Threat*: Equating vector cosine similarity with academic plagiarism or cheating. High semantic similarity often indicates legitimate literature review overlap or common methodology rather than misconduct.
  - *Mitigation*: The system explicitly rejects "plagiarism percentages". Output schemas exclusively report "semantic similarity score" and "textual overlap evidence". The final determination of integrity remains strictly human.
- **Fairness vs. Stability in Allocation**:
  - *Threat*: Claiming that Gale-Shapley Deferred Acceptance guarantees "fairness". Stable matchings optimize for non-blocking pairs and favor the proposing side (students or supervisors); they do not guarantee equal utility or demographic parity.
  - *Mitigation*: The research separates stability metrics (blocking pair count) from fairness metrics (Gini coefficient of faculty loads, rank distribution variance).
- **Non-Repudiation on Blockchain**:
  - *Threat*: Claiming that an Ethereum transaction hash alone achieves legal non-repudiation.
  - *Mitigation*: We formally decompose non-repudiation into: (1) SHA-256 for data integrity, (2) Merkle proofs for membership, (3) Asymmetric digital signatures for issuer attribution, (4) Sepolia anchoring for immutable public timestamping, and (5) Key governance for organizational accountability.

---

## 2. Internal Validity (Are observed improvements caused by the proposed interventions?)

- **Data Leakage in Evaluation Splits**:
  - *Threat*: If revised drafts of the same thesis or near-duplicate topics appear in both the indexing corpus and the query evaluation set, retrieval metrics (nDCG, Recall) will be artificially inflated.
  - *Mitigation*: Strict temporal splitting (earlier academic semesters form the index; latest semester forms the test queries). A formal leakage audit (`DATA_LEAKAGE_AUDIT.md`) screens for exact title matches and author overlaps.
- **Provider API Non-Determinism & Rate Limiting**:
  - *Threat*: Cloud embedding providers (Gemini) may undergo silent model updates or encounter transient HTTP 429 errors that corrupt batch latency comparisons.
  - *Mitigation*: All calls record the exact model code (`models/gemini-embedding-2`), dimension, and token usage. We benchmark against a frozen local embedding baseline (`intfloat/multilingual-e5-base`) run on local CPU/GPU hardware.

---

## 3. External Validity (Can the results generalize beyond this specific deployment?)

- **Vietnamese Academic Domain Specificity**:
  - *Threat*: Embedding models fine-tuned predominantly on English text may exhibit degraded semantic discrimination on Vietnamese academic phrasing, compound technical loanwords, and university-specific terminology.
  - *Mitigation*: Benchmarking incorporates multilingual representations and evaluates domain-specific keyword extraction alongside dense vectors.
- **Testnet vs. Mainnet Gas & Latency Discrepancy**:
  - *Threat*: Ethereum Sepolia testnet has synthetic congestion profiles, zero-cost gas, and irregular block production times compared to Ethereum Mainnet or Layer-2 rollups.
  - *Mitigation*: We report observed gas units (`gas_used`) as the invariant metric, and project monetary costs using explicit parametric gas price formulas ($Cost = Gas \times Price_{gas} \times Price_{ETH}$), explicitly disclaiming Sepolia's zero financial cost as representative of production operations.

---

## 4. Conclusion & Statistical Validity

- **Expert Annotation Subjectivity**:
  - *Threat*: Relevance judgments for gold-set topic pairs are inherently subjective across faculty reviewers.
  - *Mitigation*: The gold-set protocol enforces a 4-level rubric evaluated by 3 independent faculty annotators, measuring inter-rater reliability via Fleiss' Kappa ($\kappa$). Unresolved ties are resolved by committee consensus rather than majority vote.
- **Underpowered Sample Sizes**:
  - *Threat*: Small evaluation cohorts ($N < 30$) yield wide confidence intervals, risking false claims of statistical significance.
  - *Mitigation*: All comparative retrieval metrics report 95% bootstrap confidence intervals and paired t-tests (or Wilcoxon signed-rank tests for non-normal distributions) before asserting superiority.
