# DATA-R Dataset Acquisition & Governance Protocol

**Protocol Identifier**: `PROTO-DATAR-ACQ-2026-V1`  
**Target Resource**: Historical Academic Thesis Archive  
**Current Real Records**: `N = 0` (Protocol Frozen; Ingestion Pending Formal Institutional Clearance)  

---

## 1. Target Population & Academic Scope

- **Target Population**: Approved undergraduate engineering and computer science capstone projects and theses.
- **Academic Programs**: Computer Science, Software Engineering, Information Systems, Network & Cybersecurity.
- **Academic Years**: Historical archives from 2021–2022, 2022–2023, and 2023–2024.
- **Source Systems**: Departmental thesis repository, institutional LMS submission archives, and faculty evaluation records.

---

## 2. Eligibility & Selection Criteria

### 2.1 Inclusion Criteria
1. Formally approved thesis proposals and completed final reports.
2. Contains title and full abstract in Vietnamese ($\ge 100$ words).
3. Verified metadata: Department classification, academic year, and supervisor department affiliation.

### 2.2 Exclusion Criteria
1. Rejected, withdrawn, or administratively cancelled proposals.
2. Incomplete submissions lacking an abstract or methodology description (< 50 words).
3. Exact duplicate draft submissions from the same student or registration period.

---

## 3. Privacy, Anonymization & PII Handling

In accordance with institutional privacy policies and `DATA_LEAKAGE_AUDIT.md`:
- **Student PII Redaction**: Student names, student ID numbers, emails, phone numbers, and citizen identity numbers are completely purged prior to research ingestion.
- **Grades & Scores**: Numerical scores, letter grades, and committee evaluations are excluded from retrieval research corpora.
- **Faculty Anonymization**: Supervisor records are referenced solely by pseudonymized research identifiers (`LEC-001` .. `LEC-N`) with department and quota metadata.
- **Pseudonymization Scheme**: Any student identifier references are mapped via one-way cryptographic blinding `HMAC-SHA256(student_id, pepper)` where the pepper is managed securely by institutional administrators and never exposed to model pipelines.

---

## 4. Sampling Protocol & Rationale

- **Target Sample Size**: Up to approximately 500 candidate theses across 3 academic cohorts, subject to availability and rater capacity.
- **Temporal Splitting**:
  - Corpus / Historical Indexing Split: Cohorts from 2021-09-01 to 2023-06-30.
  - Query / Test Proposal Split: Cohorts from 2023-09-01 to 2024-06-30.
  - Zero cross-temporal contamination between queries and indexed documents.

---

## 5. Access Control & Data Retention

- **Storage Location**: Encrypted local volume under `research/data/raw/` (excluded from git tracking).
- **Access Authorization**: Restricted to authenticated academic thesis committee members and approved research assistants.
- **Retention Period**: Datasets are retained for the duration of academic validation and research publication, with raw text destroyed upon completion of verified benchmark derivation.
