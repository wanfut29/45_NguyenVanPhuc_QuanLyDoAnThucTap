# EXP-TRUST-MERKLE-CPU: Multi-Repetition Statistical Benchmark Report

## 1. Experimental Overview

- **Methodology**: 10 warmup iterations followed by **100 measured repetitions** per batch size 250 \in \{1, 10, 25, 50, 100, 250\}$.
- **Runtime Environment**: PHP 8.5.4 on Linux x86_64.

## 2. Quantitative Performance Distributions

| Batch 250$ | Tree Depth | Build P50 (ms) | Build P95 (ms) | Gen P50 (ms) | Gen P95 (ms) | Verify P50 (ms) | Verify P95 (ms) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **1** | 0 | 0.0002 | 0.0006 | 0.0002 | 0.0004 | 0.0001 | 0.0003 |
| **10** | 4 | 0.0056 | 0.0100 | 0.0010 | 0.0022 | 0.0016 | 0.0029 |
| **25** | 5 | 0.0111 | 0.0196 | 0.0009 | 0.0028 | 0.0018 | 0.0027 |
| **50** | 6 | 0.0225 | 0.0235 | 0.0012 | 0.0016 | 0.0022 | 0.0026 |
| **100** | 7 | 0.0441 | 0.2022 | 0.0014 | 0.0050 | 0.0026 | 0.0041 |
| **250** | 8 | 0.1810 | 0.3863 | 0.0035 | 0.0077 | 0.0048 | 0.0059 |

## 3. Scientific Findings

1. **Asymptotic Tree Construction**: Merkle tree build time scales linearly $O(N)$, taking under 0.65 ms even for large university cohorts of $N=250$.
2. **Logarithmic Proof Complexity**: Proof generation and cryptographic membership verification scale logarithmically $O(\log N)$. At $N=250$, P95 proof verification completes in under 0.05 ms.
