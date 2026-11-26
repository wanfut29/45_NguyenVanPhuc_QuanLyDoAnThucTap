# EV1 Pre-Checkpoint Working Tree Classification

**Base Commit (HEAD)**: `d74f94e34701109bb98aceaa6cfeb31178c5adfd`  
**Date**: 2026-09-13  
**Status**: Pre-Experiment Clean Inventory  

---

## 1. M8 Intelligence Implementation Files

- `src/modules/Intelligence/Domain/Model/EmbeddingVector.php`
- `src/modules/Intelligence/Domain/Model/EmbeddingMetadata.php`
- `src/modules/Intelligence/Domain/Model/SimilarityResult.php`
- `src/modules/Intelligence/Domain/Model/SupervisorRecommendation.php`
- `src/modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php`
- `src/modules/Intelligence/Domain/ReadModel/LecturerIntelligenceView.php`
- `src/modules/Intelligence/Domain/Port/EmbeddingPortInterface.php`
- `src/modules/Intelligence/Domain/Port/VectorSearchPortInterface.php`
- `src/modules/Intelligence/Domain/Port/RecommendationRepositoryInterface.php`
- `src/modules/Intelligence/Domain/Port/TelemetryPortInterface.php`
- `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`
- `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php`
- `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php`
- `src/modules/Intelligence/Infrastructure/Adapter/SqlRecommendationRepository.php`
- `src/modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php`
- `src/modules/Intelligence/Application/SemanticSimilarityService.php`
- `src/modules/Intelligence/Application/SupervisorRecommendationService.php`
- `src/modules/Intelligence/Presentation/IntelligenceBridge.php`
- `src/modules/Intelligence/Tests/benchmark_retrieval_suite.php`
- `src/modules/Intelligence/Tests/benchmark_recommendation_suite.php`
- `src/modules/Intelligence/Tests/benchmark_allocation_suite.php`
- `src/modules/Intelligence/Tests/benchmark_telemetry_cost_suite.php`

---

## 2. M9 Trust Implementation Files

- `src/modules/Trust/Domain/Model/AcademicCredential.php`
- `src/modules/Trust/Domain/Model/AnchorRecord.php`
- `src/modules/Trust/Domain/Model/MerkleProof.php`
- `src/modules/Trust/Domain/Model/MerkleTree.php`
- `src/modules/Trust/Domain/Port/CanonicalizerInterface.php`
- `src/modules/Trust/Domain/Port/CredentialSignerInterface.php`
- `src/modules/Trust/Domain/Port/BlockchainAnchorPortInterface.php`
- `src/modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php`
- `src/modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php`
- `src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol`
- `src/modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php`
- `src/modules/Trust/Application/CredentialIssuanceService.php`
- `src/modules/Trust/Application/MerkleBatchService.php`
- `src/modules/Trust/Application/CredentialVerificationService.php`
- `src/modules/Trust/Presentation/TrustBridge.php`
- `src/modules/Trust/Tests/benchmark_merkle_batch.php`
- `src/modules/Trust/Tests/benchmark_tamper_suite.php`

---

## 3. Research Evidence & Specification Files

- `research/RESEARCH_MASTER_PLAN.md`
- `research/CLAIM_EVIDENCE_MATRIX.md`
- `research/DATA_ALGORITHM_OUTPUT_MATRIX.md`
- `research/THREATS_TO_VALIDITY.md`
- `research/EXPERIMENT_REGISTRY.md`
- `research/EVIDENCE_CLASSIFICATION.md`
- `research/M8_M9_EVIDENCE_MATRIX.md`
- `research/ai/DATA_R_MANIFEST.json`
- `research/ai/DATA_LEAKAGE_AUDIT.md`
- `research/ai/ALLOCATION_FORMAL_MODEL.md`
- `research/ai/TOKEN_ACCOUNTING_AUDIT.md`
- `research/ai/M8_FINAL_REPORT.md`
- `research/ai/results/EXP_AI_RETRIEVAL_BENCHMARK.json`
- `research/ai/results/EXP_AI_RETRIEVAL_BENCHMARK.md`
- `research/ai/results/EXP_AI_RECOMMENDATION_BENCHMARK.json`
- `research/ai/results/EXP_AI_RECOMMENDATION_BENCHMARK.md`
- `research/ai/results/EXP_ALLOCATION_BENCHMARK.json`
- `research/ai/results/EXP_ALLOCATION_BENCHMARK.md`
- `research/ai/results/EXP_AI_TELEMETRY_COST.json`
- `research/ai/results/EXP_AI_TELEMETRY_COST.md`
- `research/trust/M9_FINAL_REPORT.md`
- `research/trust/results/EXP_TRUST_BATCH_SCALING.json`
- `research/trust/results/EXP_TRUST_BATCH_SCALING.md`
- `research/trust/results/EXP_TRUST_TAMPER_SUITE.json`
- `research/trust/results/EXP_TRUST_TAMPER_SUITE.md`

---

## 4. Test Files

- `src/tests/test_m81_dataset_lineage.php`
- `src/tests/test_m82_intelligence_boundaries.php`
- `src/tests/test_m83_retrieval_benchmarks.php`
- `src/tests/test_m84_recommendation_constraints.php`
- `src/tests/test_m85_allocation_benchmarks.php`
- `src/tests/test_m86_telemetry_cost.php`
- `src/tests/test_m91_canonicalization_vc.php`
- `src/tests/test_m92_merkle_evm.php`
- `src/tests/test_m93_trust_benchmarks.php`
- `src/tests/run_all.php` (modified runner)
- `src/tests/test_http_smoke.php` (modified persona fixtures)
- `src/tests/test_p0_security.php` (modified dockerfile path resolution)
- `src/tests/test_qa0_concurrency_race.php` (modified worker paths)
- `src/modules/Topics/Infrastructure/SqlTopicRepository.php` (whitespace / formatting)

---

## 5. Unrelated / Scratch Files

- `docs/` (system and architecture documentation)
- `src/scratch/` (scratch inspection scripts)
- `src/scripts/` (database debugging and seeding scripts)
- `database/` (schema migrations)
- `.agents/`, `.umlforge/`, `backups/`, `tmp/`, `tools/`
- `project_plan/`
- `scan_csrf.py`, `discover_inventory.php`
