# Dataset Card: DATA-0 vs. DATA-R

This document formalizes the provenance, scope, licensing, and usage constraints of datasets utilized within the Smart-Thesis platform, enforcing **Rule 12** and **Rule 13**.

---

## 1. Summary Comparison

| Attribute | DATA-0 (Synthetic Operational) | DATA-R (Research Benchmark) |
| :--- | :--- | :--- |
| **Dataset Purpose** | Integration testing, UAT, load testing, UI responsive checks. | Evaluation of retrieval models, recommendation accuracy, benchmark papers. |
| **Source Nature** | Fully synthetic generation via deterministic Faker/PHP seeds. | Real/anonymized Vietnamese thesis archives and curriculum metadata. |
| **Ground Truth Quality**| No human relevance judgments; synthetic labels. | Triplicate expert faculty relevance ratings ($r \in \{0, 1, 2, 3\}$). |
| **Ground Truth Agreement**| N/A | Fleiss' Kappa ($\kappa$) inter-rater agreement measured. |
| **Scientific Validity** | **INVALID FOR SCIENTIFIC CLAIMS**. | Validated research baseline. |
| **Current Status** | **COMPLETE** (150 topics, 164 users, 100 registrations in DB). | **INCOMPLETE / PENDING PROTOCOL EXECUTION**. |

---

## 2. DATA-0 Specification (Operational Synthetic Baseline)

- **Dataset ID**: `SMARTTHESIS-DATA0-SYNTH-2024`
- **Version**: `1.0.0`
- **Generation Seed**: `20240912`
- **Manifest Location**: `docs/data/DATASET_MANIFEST.json`
- **Playbook & Personas**: `docs/data/GOLDEN_SCENARIOS.md`
- **State Coverage**: `docs/data/STATE_COVERAGE_MATRIX.md`
- **Key Entities**:
  - 164 User accounts (Deans, Administrators, Lecturers, Students, Enterprises).
  - 150 Topics across Thesis and Internship categories.
  - 100 Thesis & Internship Registrations across 6 lifecycle phases.
  - 102 Submissions with plagiarism status.
  - 55 Defense council member assignments.
- **Privacy & PII**: Zero real human PII. All emails belong to `@synthetic.faculty.local`.
- **Usage Policy**: Permitted for automated unit/integration tests (`test_qa0_thesis_e2e.php`, etc.). **Forbidden for paper accuracy claims**.

---

## 3. DATA-R Specification (Research Evaluation Corpus)

- **Dataset ID**: `SMARTTHESIS-DATAR-ACAD-2026-01`
- **Target Size**: 500 historical thesis documents (corpus) + 100 evaluation queries.
- **Language**: Vietnamese (technical academic prose, IT/Software Engineering domain).
- **Temporal Splitting Protocol**:
  - **Index / Corpus**: Historical thesis topics from academic years 2021–2023.
  - **Query Set**: Newly submitted proposals from academic year 2024.
- **Labeling Standard**: Expert Gold-Set (see `GOLD_SET_PROTOCOL.md`).
- **Data Minimization & Anonymization**:
  - Student identity, student IDs, supervisor names, and grade transcripts stripped.
  - Institutional names replaced with generic department tokens (`KHOA_CNTT`, `BO_MON_KTPM`).
