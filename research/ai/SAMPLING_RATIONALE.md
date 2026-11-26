# Sampling Rationale & Statistical Power Analysis (DATA-R)

## 1. Executive Summary

This document formalizes the statistical and operational rationale for sampling historical theses into the **DATA-R** research benchmark. In compliance with **Forensic Evidence Audit M8/M9-EV1**, this document distinguishes **Target $N$**, **Minimum Useful $N$**, and **Current Actual $N$** as distinct concepts.

---

## 2. Population & Operational Constraints

1. **Available Institutional Population**:
   - The department graduates approximately 150–200 students per year across Computer Science, Software Engineering, and Information Systems.
   - Over a 3-year historical window (2021–2024), the theoretical maximum archive is roughly 450–600 approved thesis projects.
2. **Annotation Workload Economics**:
   - Each query requires evaluating a top-$K$ candidate pool (e.g., $K=10$ or $K=20$) across 3 independent expert raters.
   - 100 queries evaluated at $K=10$ yields $1,000$ distinct pairs.
   - With 3 raters per pair, total human judgments required $= 3,000$ grading operations.
   - At approximately 1.5 minutes per thesis abstract review, 3,000 judgments require **75 hours of faculty rater time**.
3. **Statistical Uncertainty & Power**:
   - For Information Retrieval metrics ($nDCG@K$, $MAP$), Buckley and Voorhees (2000) establish that at least 50 distinct queries are required to reliably detect significant retrieval quality differences ($p < 0.05$) between algorithms.
   - Evaluating 50–100 queries provides adequate statistical power without imposing unfeasible annotation burdens on institutional faculty.

---

## 3. Sample Size Hierarchy

| Metric | Proposed Value | Definition / Operational Status |
| :--- | :---: | :--- |
| **Current Real Records ($N_{\text{actual}}$)** | **0** | Real institutional records ingested with verified faculty labels. Current benchmarks run on synthetic development fixtures. |
| **Minimum Useful Records ($N_{\text{min}}$)** | **150** (Corpus) + **30** (Queries) | Lowest viable threshold to measure non-trivial lexical vs. semantic retrieval differences with statistical significance. |
| **Target Sampling Size ($N_{\text{target}}$)** | **Up to 500** (Corpus) + **100** (Queries) | Planned ceiling subject to data availability, privacy approval, sampling protocol, and labeling capacity. |

---

## 4. Sampling Protocol Steps

1. Stratify sampling proportionally across academic departments (50% Computer Science, 30% Software Engineering, 20% Information Systems).
2. Filter strictly for completed, approved thesis projects containing full Vietnamese abstract text.
3. Separate corpus candidates from query candidates chronologically by academic year (zero cross-temporal leakage).
4. Do not convert the target $N_{\text{target}} \approx 500$ into an observed claim until real ingest is complete.
