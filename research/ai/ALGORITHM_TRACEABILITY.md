# M8 Algorithm Traceability & Mathematical Formulations

This document provides the exact algorithmic equations and pseudo-code implementations for the retrieval, similarity, and constraint reranking pipelines in M8.

---

## 1. Baseline Lexical Retrieval: TF-IDF + Cosine Similarity

Let $\mathcal{D} = \{d_1, d_2, \dots, d_N\}$ denote the indexed document collection, and let $V$ represent the vocabulary of unigrams and bigrams.

1. **Term Frequency (Sublinear Scaling)**:
   $$\text{TF}(t, d) = 1 + \ln(f_{t, d}) \quad \text{if } f_{t, d} > 0 \text{ else } 0$$
2. **Inverse Document Frequency (Smooth IDF)**:
   $$\text{IDF}(t, \mathcal{D}) = \ln\left(1 + \frac{N}{1 + |\{d \in \mathcal{D} : t \in d\}|}\right)$$
3. **Document Representation**:
   $$\mathbf{v}(d) = \left[ \text{TF}(t_1, d) \cdot \text{IDF}(t_1), \dots, \text{TF}(t_{|V|}, d) \cdot \text{IDF}(t_{|V|}) \right]^T$$
4. **Lexical Cosine Similarity**:
   $$\text{Sim}_{\text{TFIDF}}(q, d) = \frac{\mathbf{v}(q) \cdot \mathbf{v}(d)}{\|\mathbf{v}(q)\|_2 \|\mathbf{v}(d)\|_2}$$

---

## 2. Dense Semantic Vector Retrieval: Gemini & Multilingual E5

Let $\phi: \mathcal{T} \to \mathbb{R}^d$ denote the dense neural text embedding function.

1. **Embedding Generation**:
   Given a normalized query string $q$ and candidate thesis abstract $d$:
   $$\mathbf{e}_q = \phi(q), \quad \mathbf{e}_d = \phi(d), \quad \mathbf{e} \in \mathbb{R}^d, \quad d \in \{768, 1536, 3072\}$$
2. **L2 Unit Normalization**:
   $$\hat{\mathbf{e}}_q = \frac{\mathbf{e}_q}{\|\mathbf{e}_q\|_2}, \quad \hat{\mathbf{e}}_d = \frac{\mathbf{e}_d}{\|\mathbf{e}_d\|_2}$$
3. **Dense Semantic Similarity Score**:
   $$\text{Sim}_{\text{dense}}(q, d) = \hat{\mathbf{e}}_q^T \hat{\mathbf{e}}_d = \cos(\mathbf{e}_q, \mathbf{e}_d) \in [-1, 1]$$
4. **Dimension Truncation (Matryoshka Embeddings)**:
   When evaluating dimension trade-offs (768 vs 1536 vs 3072) with models supporting Matryoshka Representation Learning (MRL), lower-dimensional representations are obtained by prefix slicing followed by re-normalization:
   $$\mathbf{e}^{(k)} = \mathbf{e}_{1:k}, \quad \hat{\mathbf{e}}^{(k)} = \frac{\mathbf{e}^{(k)}}{\|\mathbf{e}^{(k)}\|_2}, \quad k \in \{768, 1536, 3072\}$$

---

## 3. Constraint-Aware Supervisor Reranking Pipeline

To recommend eligible faculty advisors for a student thesis proposal $q$, the system executes a two-stage retrieval and constraint-satisfaction process:

```text
Student Proposal q
       │
       ▼ Stage 1: Semantic Candidate Retrieval
Top-M Lecturer Profiles retrieved by expertise vector similarity:
Sim_dense(q, Profile_l)
       │
       ▼ Stage 2: Operational Constraint Evaluation
Check authoritative faculty limits from Core MySQL:
- Max quota Q_l
- Current active load C_l = Count(active registrations)
- Headroom H_l = Q_l - C_l
- Department eligibility E_l in {0, 1}
       │
       ▼ Stage 3: Feasibility Categorization & Score Reranking
Compute Final Score:
S_final(q, l) = Sim_dense(q, Profile_l) - Penalty(H_l, E_l)
       │
       ▼ Stage 4: Grounded Evidence Generation
Format explanation card:
[Rank, Score, Matched Keywords, Historical Supervisions, Load Status, Constraint Badge]
       │
       ▼
Human Advisor / Student Decision
```

### Mathematical Penalty Formulation
$$\text{Penalty}(H_l, E_l) = \begin{cases}
0 & \text{if } H_l > 0 \text{ and } E_l = 1 \quad (\text{FEASIBLE}) \\
\infty & \text{if } E_l = 0 \quad (\text{INELIGIBLE - Department Mismatch}) \\
\beta + \gamma (C_l - Q_l) & \text{if } H_l \le 0 \quad (\text{OVERLOADED})
\end{cases}$$

Where $\beta = 1.0$ (displaces overloaded candidates below any feasible candidate) and $\gamma = 0.2$ (ranks least-overloaded candidates higher among secondary choices).

---

## 4. Gale-Shapley Allocation Heuristic (Matching Subsystem)

In accordance with Section 41-45 of the Master Program, supervisor recommendation (ranking) is formally separated from participant allocation (binding assignment):

- **Many-to-One Matching with Regional/Coupled Quotas**:
  - Students $S = \{s_1, \dots, s_n\}$ propose to preferred topics/supervisors $T = \{t_1, \dots, t_m\}$.
  - Each topic has capacity $q_t \ge 1$.
  - Each lecturer $l \in L$ supervises a set of topics $T_l \subset T$ subject to coupled faculty quota $\sum_{t \in T_l} |S_t| \le Q_l$.
- **Theoretical Boundary Statement**: Because faculty quotas couple capacities across multiple topics, standard Deferred Acceptance (DA) does not strictly guarantee stability unless preference structures satisfy substitutability. Therefore, Smart-Thesis documents this procedure as a **Constraint-Aware Matching Heuristic** rather than a classical stable matching theorem.
