# M8 Intelligence Evaluation Protocol & Metric Formulations

This document specifies the exact mathematical formulas, statistical testing protocols, and evaluation splits used to measure information retrieval performance, recommendation accuracy, and computational efficiency in M8.

---

## 1. Information Retrieval Evaluation Metrics

Let $Q$ denote the evaluation query set ($|Q| = M$). For each query $q \in Q$, let $\text{Rank}(q) = \langle d_1, d_2, \dots, d_K \rangle$ represent the ordered top-$K$ documents returned by the candidate model, and let $r_i \in \{0, 1, 2, 3\}$ denote the ground-truth relevance grade of document $d_i$.

A document is classified as **Relevant** if $r_i \ge 2$ (Substantially Related or Near-Duplicate). Let $\text{Rel}(q)$ denote the total set of relevant documents for query $q$ in the corpus.

### 1. Precision@K ($P@K$)
Measures the fraction of retrieved top-$K$ items that are relevant:
$$\text{P}@K(q) = \frac{1}{K} \sum_{i=1}^K \mathbb{I}(r_i \ge 2), \quad \text{P}@K = \frac{1}{|Q|} \sum_{q \in Q} \text{P}@K(q)$$

### 2. Recall@K ($R@K$)
Measures the coverage of relevant documents retrieved within the top-$K$:
$$\text{R}@K(q) = \frac{\sum_{i=1}^K \mathbb{I}(r_i \ge 2)}{|\text{Rel}(q)|}, \quad \text{R}@K = \frac{1}{|Q|} \sum_{q \in Q} \text{R}@K(q)$$

### 3. Normalized Discounted Cumulative Gain ($nDCG@K$)
Accounts for graded relevance and rewards models that place highly relevant items at the top of the ranked list:
$$\text{DCG}@K(q) = \sum_{i=1}^K \frac{2^{r_i} - 1}{\log_2(i + 1)}$$
$$\text{IDCG}@K(q) = \sum_{i=1}^{K} \frac{2^{r_i^*} - 1}{\log_2(i + 1)} \quad (\text{where } r^* \text{ is the ideal sorting of } r \text{ in descending order})$$
$$\text{nDCG}@K(q) = \frac{\text{DCG}@K(q)}{\text{IDCG}@K(q)}, \quad \text{nDCG}@K = \frac{1}{|Q|} \sum_{q \in Q} \text{nDCG}@K(q)$$

### 4. Mean Reciprocal Rank ($MRR$)
Measures how high the first relevant document appears in the candidate list:
$$\text{RR}(q) = \frac{1}{\min \{ i : r_i \ge 2 \}}, \quad \text{MRR} = \frac{1}{|Q|} \sum_{q \in Q} \text{RR}(q)$$

---

## 2. Resource & Operational Efficiency Metrics

To prevent biased conclusions based solely on retrieval accuracy, every evaluation pipeline simultaneously captures:

1. **P50, P95, P99 Embedding Latency ($L_{\text{embed}}$)**: Wall-clock time spent generating query and document vector embeddings (milliseconds).
2. **P50, P95, P99 Search Latency ($L_{\text{search}}$)**: Exact vector execution time inside Qdrant (milliseconds).
3. **Index Storage Footprint ($S_{\text{index}}$)**: Vector storage on disk and RAM consumption (Megabytes).
4. **Token Consumption ($T_{\text{in}}$)**: Billable token count per query document.
5. **Effective Cost ($C_{\text{query}}$)**: Monetary cost per 1,000 queries based on published provider API pricing tables.

---

## 3. Statistical Significance Protocol

To confirm that an observed difference between Model A and Baseline B is not an artifact of random sampling:
- **Paired Two-Tailed t-test**: Applied if differences $\Delta_q = \text{nDCG}(q)_A - \text{nDCG}(q)_B$ follow a normal distribution (Shapiro-Wilk $p > 0.05$).
- **Wilcoxon Signed-Rank Test**: Non-parametric test applied if differences deviate from normality.
- **Significance Level**: Rejection of null hypothesis requires $p < 0.01$.
- **95% Confidence Intervals**: Bootstrapped across 1,000 resamples for all reported mean metrics.
