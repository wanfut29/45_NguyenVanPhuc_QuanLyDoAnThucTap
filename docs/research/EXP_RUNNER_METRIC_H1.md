# EXP-RUNNER-METRIC-H1 — Precision at cutoff remediation

Base: `22cff3588cd1b6216e5ef28158a30b0683693db4`.
Branch: `integration/exp-runner-metric-h1`.
Evidence: `/home/ducph/Projects/evidence_EXP_RUNNER_METRIC_H1/`.
Classification: SYNTHETIC engineering evidence; no research effectiveness measured.

## F2 blocker and exact source truth

EXP-RUNNER-INTEGRATED-F2 stopped at its independent metric oracle. Report: `/home/ducph/Projects/evidence_EXP_RUNNER_INTEGRATED_F2/EXP_RUNNER_INTEGRATED_F2_CERTIFICATION_REPORT.md`, SHA256 `f7122a195f58d815e9c9c3769a49ebe20deadaf3362c70cc1814f4e42f2034d4`. Its observed ranking `[d1]`, qrels `{d1:1}` yielded P@5=1 and P@10=1 instead of 0.2 and 0.1. The base defect was freshly reproduced before modification; `old_reproducer.json` records command, stdout and exit 0.

The actual output evaluator is `compute_precision_at_k` in `tools/experiments/retrieval_runner.php`. `run_experiment` invokes it with fixed integer cutoffs 5 and 10 and emits existing keys `p@5` and `p@10`. It examines the first K ranked positions and counts a document as relevant iff its qrels value is greater than zero; missing labels are zero. Old denominator: `min(K,max(1,count(ranking)))`. Correct denominator: K. All numerator, relevance, cutoff and output-key behavior is preserved.

This corrects standard precision at cutoff, consistent with [NIST trec_eval](https://raw.githubusercontent.com/usnistgov/trec_eval/master/m_P.c). Missing returned positions count as nonrelevant. It does not optimize retrieval or change any retrieved document/order.

## Bounded implementation

Only the precision function changes in the runner: positive-cutoff validation and division by K, with an explanatory comment. For valid positive K, an empty ranking returns 0.0 without division by zero. K=0 formerly returned zero and negative K could produce an invalid negative-zero result; both now throw InvalidArgumentException. The int parameter declaration is unchanged. Canonical callers use fixed positive integer cutoffs; strict PHP callers reject noninteger values through TypeError. Ordinary PHP coercion in non-strict external callers has not been redesigned. The maintained test file now declares strict_types to test the integer contract explicitly.

Unique IDs are guaranteed by the runner's associative document-ID corpus/ranking keys and AUTHZ duplicate-corpus rejection. The metric helper still counts ranked positions if called externally with duplicate IDs; no new deduplication/evaluation policy is introduced. Such calls are outside the normal unique ranking invariant and require a separate policy task if supported later.

## Literal precision oracles

Expected values are independent literals, not derived from the function under test.

| Case | Input | K | Expected |
| --- | --- | --- | --- |
| M01 | Empty ranking | 5 | 0.0 |
| M02 | One relevant result | 5 | 0.2 |
| M03 | One relevant result | 10 | 0.1 |
| M04 | Two relevant results; length two | 5 | 0.4 |
| M05 | Five results; three relevant | 5 | 0.6 |
| M06 | Ten results; first five have two relevant | 5 | 0.4 |
| M07 | Only relevant result at rank six | 5 | 0.0 |
| M08 | No relevant results | 5 | 0.0 |

The maintained tests also cover unchanged graded relevance >0, absent qrels and zero/negative/noninteger K. Thirteen new checks are added without replacing legacy tests. External `independent_metric_oracle.php` separately checks M01–M08 and four nDCG/MRR/Recall controls at tolerance 1e-12; all 12 passed. An uncommitted external negative control asserts old P@5=1 for `[d1]` and fails with exit 1. Exact commands/exits are recorded in `metric_commands.json`; corrected values are 0.2/0.1.

## Preserved contracts and regression

nDCG, MRR, Recall, tokenization, BM25 scoring, cosine similarity, semantic model binding, hybrid formula/alpha/normalization, AUTHZ-1 admission/filtering and qrels isolation are unchanged. Production AI/Trust, embedding sidecar, fixtures, policy document, governance registry and schema are outside the change allowlist. Remaining result contract/evidence labels stay unchanged. Existing full runner, full AUTHZ and contract tests are retained and executed fresh; final fresh counts are recorded below.

Canonical regression runs the unchanged `src/tests/run_all.php` through the unchanged `src/tests/run_integration_baseline.php`, whose ten unique gate IDs are inspected individually. Any setup failure is retained rather than hidden. The initial runtime had no Apache process; HTTP tests returned HTTP 0. Starting Apache only in the owned container is an environment correction, not a source patch or baseline waiver. Final results are recorded separately from that first failure.

## Isolation and allowed claims

Metric-only probes require no network. Lockfile dependency installation uses a temporary owned container; actual regression services use a fresh internal network, no published ports, a verified empty MySQL database and synthetic seeds. No shared/production database is read or modified. Offline E5 uses the existing pinned cache with unchanged candidate app bytes; real local neural checks have synthetic input only. No remote Gemini is enabled or called, no real dataset/final EXP-AI-01 is run, no schema migration is executed. Live disposable schema fingerprints verify SCHEMA-CANON-V2 before and after.

Docker's default socket and WSL bind integration were unavailable, so container-local exact source archives and the accessible local Desktop API were used; shared services were not restarted. Archive exports exclude `.env` and `.env.swp` and use fresh lockfile dependencies.

Allowed claim after gates pass: precision-at-cutoff evaluator correctness repaired with synthetic regression evidence, ready for fresh independent F2R. Not allowed: independent certification completed, research effectiveness improved, production readiness, new AI/Trust authority or final real-data evaluation. Academic Core remains authoritative; AI advisory; Trust post-fact. Student self-declared profile and finalized academic profile remain separate.

## Final fresh validation results

- Maintained runner checks: 27/27 (14 existing plus 13 added), exit 0; nested full AUTHZ 73/73, failed/skipped 0.
- Maintained runner contract: 28/28, exit 0, including two real local E5 synthetic checks. Combined runner total: 55/55, excluding the separately counted AUTHZ suite.
- Explicit standalone AUTHZ suite: 73/73, failed/skipped 0, exit 0. Empty object/self-grants rejected; verified empty grants and zero-visible sets accepted; strongest unauthorized candidates excluded; changed qrels preserve all retrieval mode rankings/numeric inputs.
- External independent metric oracle: 12/12, exit 0; wrong-expectation negative control: exit 1 as required. Actual integrated runtime reproducer: P@5=0.2 and P@10=0.1, exit 0; tested runner/test file hashes equal worktree bytes.
- Canonical final: 53/53, mandatory 37/37 and optional 16/16; no failed/blocked/skipped suites; exit 0. Initial attempt: 51/53 with two HTTP setup failures; preserved in aggregate.log.
- Aggregate final: 10/10 unique gates, no nonpassing gates, exit 0. Exact final JSON summaries/logs are in aggregate_final.log and final_test_ledger.json.
- Disposable schema before/after: `6bed6dbaa70422778106ebb8ed9f40d9cf8a722a7225a09d0561905816535ac9`, identical. Normalize only database identity to smart_thesis: approved SCHEMA-CANON-V2 `eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586`. No migration or shared DB access.

Source audit and exact-path staging limit this commit to retrieval_runner.php, runner_tests.php and this document. Certified production source, Trust, AUTHZ policy/implementation/admission descriptors and fixtures are identical to base. Status after successful implementation commit: READY_FOR_EXP_RUNNER_INTEGRATED_F2R. This is remediation evidence, not an independent certification grant. NEXT: EXP-RUNNER-INTEGRATED-F2R.
