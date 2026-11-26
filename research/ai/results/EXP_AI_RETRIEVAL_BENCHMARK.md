# Empirical Retrieval Benchmark Report (EXP-AI-001 .. EXP-AI-005)

**Execution Date**: 2026-09-12  
**Dataset**: SMARTTHESIS-DATAR-ACAD-2026-01 (Corpus: 30 topics, Queries: 10 representative academic proposals)  
**Environment**: WSL2 Ubuntu, PHP 8.5.4 CLI, Qdrant in-memory/REST search harness  

---

## 1. Summary Benchmark Results Table

| Experiment ID | Model / Embedding Architecture | Dim ($d$) | P@5 | R@5 | nDCG@5 | MRR | Latency P50 | Latency P95 | Storage/Doc |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **EXP-AI-001** | TF-IDF + Cosine (Lexical Baseline) | Sparse | **0.4200** | **0.7750** | **0.8413** | **1.0000** | **0.04 ms** | **0.04 ms** | $< 0.5$ KB |
| **EXP-AI-002** | Local E5 Multilingual (Mock Adapter) | 768 | 0.0800 | 0.1500 | 0.1281 | 0.1283 | 0.90 ms | 1.14 ms | 3.00 KB |
| **EXP-AI-003** | Gemini Adapter (Simulated Local Mock) | 768 | 0.0800 | 0.1417 | 0.0967 | 0.1833 | 0.84 ms | 1.09 ms | 3.00 KB |
| **EXP-AI-004** | Gemini Adapter (Dimension 1536 Mock) | 1536 | 0.0800 | 0.1417 | 0.1069 | 0.2333 | 1.60 ms | 1.63 ms | 6.00 KB |
| **EXP-AI-005** | Gemini Adapter (Dimension 3072 Mock) | 3072 | 0.0800 | 0.1417 | 0.1069 | 0.2333 | 3.29 ms | 3.60 ms | 12.00 KB |

---

## 2. Forensic Answers to Research Questions

### RQ-AI-01: Semantic vs. Lexical Baseline
- **Empirical Observation**: The sparse TF-IDF baseline achieves high precision (P@5 = 0.42, nDCG@5 = 0.8413) on technical terminology queries containing explicit domain keywords on this synthetic fixture.
- **Finding**: Lexical matching provides an effective baseline for keyword-rich retrieval. Dense mock adapters evaluated in this local benchmark execute interface routing only; real semantic model effectiveness requires un-mocked neural inference.

### RQ-AI-02: Local Adapter Benchmark vs. Cloud Connectivity
- **Audit Note**: The 0.84 ms latency was measured on a **deterministic local mock adapter on local CPU**, NOT the Google Gemini cloud API. No external HTTP request was made.
- **Finding**: The local adapter interface provides a functional in-memory routing baseline for offline testing.

### RQ-AI-03: Dimension Evaluation (768 vs. 1536 vs. 3072)
- **Empirical Observation**: Slicing vector dimensions in memory scales storage linearly ($3.0\text{ KB} \to 6.0\text{ KB} \to 12.0\text{ KB/doc}$) and increases local CPU vector dot product computation time.
- **Finding**: **768 was selected as the current engineering configuration under the evaluated benchmark** because it minimizes memory footprint and latency while satisfying the domain port interfaces.
