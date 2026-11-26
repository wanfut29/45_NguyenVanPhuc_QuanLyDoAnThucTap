# DATA_TASK_OUTPUT_MATRIX

| Task | Objective | Required input | Output/metric | Allowed claim | Current state |
| --- | --- | --- | --- | --- | --- |
| TASK-01 | Dense retrieval/originality screening | DATA-R corpus, queries, qrels | nDCG@5, Recall@5, MRR conditionally | Top-K candidates; not plagiarism verdict | NOT_RUN |
| TASK-02 | Recommendation and allocation | profiles, preferences, eligibility, quotas | allocation rate, satisfaction, violations, blocking pairs | Decision support; not fairness proof | E2 synthetic only |
| TASK-03 | Academic provenance | credential/proof bundles | tamper detection, verification coverage | Integrity evidence; not truth/authorship | E2 local |
| TASK-04 | Model benchmark | TF-IDF/BM25/E5/Gemini candidates | quality, latency, memory, cost | Comparative results after DATA-R | NOT_RUN |
| TASK-05 | DATA-R annotation/leakage | documents/pairs/queries/judgments | IAA, coverage, leakage audit | Dataset quality within protocol | NOT_RUN |
| TASK-06 | Merkle/cost/lifecycle | N batches and lifecycle cases | gas, build/verify latency, failure cases | Local/testnet qualified result | PARTIAL E2 local |
| TASK-07 | Gap to claim | RQ, experiment, evidence | allowed-claim audit | No novelty universal claim | PROTOCOL_ONLY |
| TASK-08 | Prior-work matrices | verified literature | Supported/Partial/Not reported/N/A | Scoped comparison | PARTIAL |
| TASK-09 | Metadata/content audit | original/official sources | verified metadata and claim location | Citable claim | PARTIAL |
