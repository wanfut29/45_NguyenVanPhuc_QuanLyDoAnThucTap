# RESEARCH_PROTOCOL — AI, allocation and trust

## Evidence boundary

DATA-0 is synthetic engineering data only. DATA-R currently has 0 documents, 0 pairs, 0 queries and 0 judgments against targets 500/500/100/500. No AI effectiveness claim is therefore E4. No new provider request or public-chain transaction was made for this report.

## Primary and secondary tasks

Primary TASK-01 is Top-K dense retrieval on Vietnamese thesis material. A version-grouped or temporal train/validation/test split must prevent the same thesis family crossing partitions. Each query needs corpus, qrels, K, candidate-pooling coverage, self-match/version exclusions, nDCG@K and Recall@K; MRR is reported only when the relevance definition supports a first-relevant interpretation. Pairwise similarity (ordinal 0–3; rank correlation and calibrated MAE/RMSE) is secondary. Recommendation and allocation are separate tasks with separate labels and metrics.

At least three qualified raters perform blind pre-adjudication labels after a pilot. Store every pre-adjudication label, rubric version and hard case. Use ordinal-aware agreement (weighted kappa or Krippendorff alpha with stated assumptions) and confidence intervals; no fixed kappa threshold automatically validates a dataset.

## Models and performance

Lexical baselines: TF-IDF cosine and BM25. Dense local baseline: a pinned `intfloat/multilingual-e5-base` checkpoint with documented query/passage prefixes, tokenizer, max length, pooling and normalization. Provider candidate is the exact source model ID `models/gemini-embedding-2`; successful model execution is not yet evidenced. Pin API/version/date and verify output dimensionality before evaluation. Document chunk size/overlap by the model tokenizer, per-chunk vectors, document aggregation and returned evidence spans.

Measure embedding latency, ANN search latency and end-to-end latency separately (cold/warm, p50/p95, concurrency, hardware, corpus/vector count, HNSW parameters). Compare ANN with exact search. Cosine is a score, not probability; thresholds are tuned only on validation.

## Allocation

The implementation is classified as a constraint-aware deferred-acceptance-style heuristic/variant, not a universal proof of standard DA. Define students S, topics T, lecturers L, topic owner, topic capacity q_t, lecturer quota q_l, eligibility, acceptability, ties/tie-breaks, fixed assignments and manual override. Report feasibility, allocation rate, preference satisfaction, lecturer load, quota violations and observed blocking pairs separately. Compare the same solver with/without AI scoring, plus a transparent heuristic and exact small-instance baseline. The 50 synthetic markets with zero observed blocking pairs are E2 evidence only.

## Trust

TRUST-A is current RSA/TSA integrity; TRUST-B is the locally signed academic credential prototype; TRUST-C is a single root anchor; TRUST-D is Merkle-batched anchoring. Current local EVM evidence is Ganache chain 1337; Sepolia remains NOT_RUN. Keep raw-file hash, canonical metadata schema/version, unambiguous leaf encoding/domain separation, leaf order/duplicate/padding rules, batch ID, network/contract/issuer, event/TSA/anchor times, supersession/revocation/key rotation/finality and proof availability in every verification bundle.

For a padded binary tree with N>=1 and 32-byte hashes, h=ceil(log2 N), sibling bytes=32h, build O(N), inclusion verification O(log N). The bundle is larger than the sibling hashes. Report gasUsed, effectiveGasPrice, fee and currency assumptions separately; amortized gas is TotalBatchGas/N only. Local EVM results do not establish testnet or production cost.
