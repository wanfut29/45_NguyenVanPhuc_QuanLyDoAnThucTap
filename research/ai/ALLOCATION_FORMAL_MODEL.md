# Formal Allocation Model & Gale-Shapley Regional Quota Analysis

## 1. Problem Formulation: Many-to-One Academic Allocation

Academic thesis supervision assignment at institutional scale constitutes a **Many-to-One Matching Problem with Coupled Quotas** (Hospitals/Residents variant).

Let:
- $\mathcal{S} = \{s_1, s_2, \dots, s_N\}$ be the finite set of $N$ graduating students.
- $\mathcal{L} = \{l_1, l_2, \dots, l_M\}$ be the finite set of $M$ faculty supervisors.
- $\mathcal{D} = \{d_1, d_2, \dots, d_K\}$ be the finite set of $K$ academic departments/majors.

Each student $s \in \mathcal{S}$ is characterized by:
- Department affiliation: $\text{dept}(s) \in \mathcal{D}$.
- A strict preference ordering over eligible faculty:
  $$\succ_s \;=\; (l_{s, 1} \succ_s l_{s, 2} \succ_s \dots \succ_s l_{s, k_s})$$

Each supervisor $l \in \mathcal{L}$ is characterized by:
- Department affiliation: $\text{dept}(l) \in \mathcal{D}$.
- Maximum supervision quota ceiling: $Q_l \in \mathbb{N}_{\ge 1}$.
- A strict priority/preference ordering over applicant students based on academic merit, research fit, and prerequisite mastery:
  $$\succ_l \;=\; (s_{l, 1} \succ_l s_{l, 2} \succ_l \dots \succ_l s_{l, m_l})$$

---

## 2. Institutional Matching Constraints

An allocation matching is a mapping $\mu: \mathcal{S} \to \mathcal{L} \cup \{\emptyset\}$ satisfying:

1. **Individual Quota Feasibility**:
   $$\forall l \in \mathcal{L}: \quad |\mu^{-1}(l)| \le Q_l$$
   No faculty member may supervise more students than their institutional ceiling $Q_l$.

2. **Departmental / Regional Eligibility Constraint**:
   $$\forall s \in \mathcal{S}: \quad \mu(s) = l \implies \text{Eligible}(\text{dept}(s), \text{dept}(l)) = \text{True}$$
   Unless a formal bilateral inter-departmental research agreement exists, students must be matched to faculty within their academic department: $\text{dept}(s) = \text{dept}(l)$.

3. **Regional Capacity Ceilings (Department Caps)**:
   For any department $d \in \mathcal{D}$, total accepted theses cannot exceed department facilities and defense council scheduling capacity $C_d$:
   $$\sum_{l \in \mathcal{L}, \text{dept}(l) = d} |\mu^{-1}(l)| \le C_d$$

---

## 3. Classical Stability vs. Coupled Regional Quotas

### 3.1 Definition of Blocking Pair (Stability)
A student-lecturer pair $(s, l) \in \mathcal{S} \times \mathcal{L}$ is a **blocking pair** for matching $\mu$ if:
1. $s$ strictly prefers $l$ to their assigned supervisor $\mu(s)$: $l \succ_s \mu(s)$.
2. Either:
   - $l$ has remaining quota headroom: $|\mu^{-1}(l)| < Q_l$, OR
   - $l$ prefers $s$ to at least one student currently assigned to $l$: $\exists s' \in \mu^{-1}(l)$ such that $s \succ_l s'$.

A matching $\mu$ is **stable** if no blocking pair exists.

### 3.2 Theoretical Boundary: Failure of Substitutability under Coupled Quotas

In classical matching theory (Gale & Shapley 1962, Roth 1984), Deferred Acceptance (DA) guarantees a stable and Pareto-optimal matching under standard independent quotas.

However, when **coupled regional/departmental quotas** are imposed (Kamada & Kojima 2015, 2017):
$$\sum_{l \in \mathcal{L}_d} |\mu^{-1}(l)| \le C_d$$

Faculty choice functions $\mathcal{C}_d(S)$ over candidate sets $S$ violate the **Substitutability Condition** (Hatfield & Milgrom 2005):
$$\text{If } s \in \mathcal{C}(S \cup \{s'\}) \implies s \in \mathcal{C}(S)$$

**Theorem (Kamada & Kojima 2015)**: Under arbitrary coupled regional quotas, a matching that is simultaneously non-wasteful, individually rational, and stable in the classical sense does not generally exist.

### 3.3 Engineering Conclusion for Smart-Thesis
Because coupled departmental ceilings and multi-topic supervisor allocations violate strict substitutability:
1. Smart-Thesis formally documents its allocation engine as a **Constraint-Aware Gale-Shapley Heuristic (CAGS)** rather than an unconstrained stable matching theorem.
2. The system executes student-proposing deferred acceptance with local quota enforcement, and provides automated relaxation or manual dean adjudication for regional boundary bottlenecks.
3. This rigorous distinction preserves scientific integrity: we never claim mathematical perfection where economic impossibility theorems apply.

---

## 4. Separation of Recommendation from Allocation

A fundamental architectural principle of Smart-Thesis is the strict boundary between **Recommendation (M8 AI)** and **Allocation (Core Registration Module M5)**:

```text
+-----------------------------------------------------------------------+
|                       M8 INTELLIGENCE LAYER                           |
|  - Advisory, Non-Binding, Per-Student Perspective                     |
|  - Inputs: Single Student Proposal q, Historical Corpus, Lecturer Profiles |
|  - Output: Ranked Candidates with Grounded Evidence Cards             |
|  - AI MUST NOT bind students to faculty or mutate database records    |
+-----------------------------------------------------------------------+
                                  │
                                  ▼
               Student selects preferences based on AI advice
                                  │
                                  ▼
+-----------------------------------------------------------------------+
|                    CORE M5 REGISTRATION ALLOCATION                    |
|  - Institutional, Binding, Cohort-Wide Global Assignment               |
|  - Inputs: Multi-agent Preference Matrices (Students & Faculty)       |
|  - Output: Authoritative Transactional Assignment in MySQL            |
|  - Guarantees: Zero Quota Overload, Deterministic Audit Trail         |
+-----------------------------------------------------------------------+
```

---

## 5. Algorithmic Baseline Comparison Protocol

To quantify the efficiency of the Constraint-Aware Gale-Shapley algorithm, we compare three allocation mechanisms across identical student-faculty cohorts:

1. **EXP-ALLOC-001 (First-Come First-Served — FCFS)**:
   - Simulates uncoordinated manual registration.
   - Students submit sequentially in arrival timestamp order.
   - Assigned greedily to their highest preference that still has remaining quota.

2. **EXP-ALLOC-002 (Greedy Maximum Utility / Rank Sum)**:
   - Evaluates a global greedy heuristic.
   - Sorts all possible $(s, l)$ candidate edges by mutual preference score and assigns edges greedily until quotas saturate.

3. **EXP-ALLOC-003 (Constraint-Aware Gale-Shapley — CAGS)**:
   - Student-proposing deferred acceptance with O(1) rank matrix lookups.
   - Displaced students sequentially propose to subsequent choices.

### Evaluation Metrics
- **Blocking Pairs Count**: Quantifies instability.
- **Average Student Preference Rank**: Mean rank of assigned faculty ($1.00 = \text{all 1st choices}$).
- **Top-1 / Top-2 Placement Rate**: Percentage of students assigned to their top choices.
- **Unassigned Student Rate**: Percentage of eligible students left without a supervisor.
- **Quota Overload Violations**: Number of faculty with $|\mu^{-1}(l)| > Q_l$ (Target: 0).
