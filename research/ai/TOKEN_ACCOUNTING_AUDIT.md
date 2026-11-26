# Token & Character Accounting Audit Report (M8)

## 1. Executive Summary

This forensic audit investigates the provenance of the `input_tokens` metric reported across the M8 Intelligence benchmarks (`EXP-AI-001..005`, `EXP-AI-101..105`, and `EXP-AI-TELEMETRY`).

---

## 2. Code Traceability & Provenance

Inspection of the operational application services reveals the exact source of the metric:

1. **`SemanticSimilarityService.php` (Line 92)**:
   ```php
   'input_tokens' => mb_strlen($normalizedPrompt),
   ```
2. **`SupervisorRecommendationService.php` (Line 139)**:
   ```php
   'input_tokens' => mb_strlen($proposalText),
   ```
3. **`benchmark_telemetry_cost_suite.php` (Lines 140 & 177)**:
   ```php
   $screeningTokens[] = mb_strlen($queryProposal->toNormalizedText());
   $recTokens[] = mb_strlen($recProposal->toNormalizedText());
   ```

### Findings:
- **No Provider Tokenizer**: The system did not call `countTokens` on Google Gemini API or an official tokenizer library.
- **Character Count Heuristic**: The variable `input_tokens` represents the multibyte character count (`mb_strlen`) of the normalized input string.
- **Classification**: **`CHARACTER_COUNT_HEURISTIC`** (Local Approximation).

---

## 3. Linguistic & Economic Evaluation

1. **Vietnamese Subword Token Ratio**:
   - In Vietnamese text, multi-syllable compound words and diacritics cause byte-pair encoding (BPE) tokenizers to produce approximately $1.3\times$ to $1.8\times$ more tokens than word counts.
   - Designating character counts as "tokens" introduces terminology ambiguity in NLP documentation.
2. **Google Gemini Billing Alignment**:
   - Google Gemini Embedding pricing is officially billed based on **characters** ($0.00002 per 1,000 input characters), not tokens.
   - Therefore, while the mathematical cost calculation based on `mb_strlen / 1000 * 0.00002` correctly reflects Gemini's character-based pricing formula, the field name `input_tokens` was a misnomer.

---

## 4. Remediation & Action Items

1. **Documentation Correction**: In all research reports and metadata, rename `input_tokens` to `character_count` or `estimated_character_volume`.
2. **Prohibit "Provider Tokens" Claim**: Prohibit any claim that token volume was verified by provider receipts until live Gemini API calls with response headers (`usageMetadata.promptTokenCount`) are captured.
3. **Safe Wording**:
   > "Input text volume is measured via multibyte character length (`mb_strlen`), which aligns directly with the per-character billing metric published for Google Gemini text embeddings."
