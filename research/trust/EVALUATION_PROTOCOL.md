# M9 Trust Evaluation Protocol & Metrics

This document defines the mathematical metrics, cost projection models, and test harnesses used to benchmark the Trust Layer across the four trust baselines.

---

## 1. On-Chain Gas & Cost Formulation

### 1. Total Transaction Gas ($G_{\text{tx}}$)
The exact computational gas units consumed by the Ethereum Virtual Machine (EVM) to execute `anchorRoot`:
$$G_{\text{tx}} = \text{GasUsed}(\text{anchorRoot}(batchId, root, N))$$

### 2. Amortized Gas per Academic Record ($G_{\text{record}}$)
In accordance with **Rule 72**, the amortized gas cost per individual thesis credential in a batch of size $N$ is:
$$G_{\text{record}}(N) = \frac{G_{\text{tx}}(N)}{N}$$

### 3. Projected Monetary Cost Model (USD)
Because Ethereum Sepolia gas has zero financial value, production economic feasibility is modeled using current mainnet/layer-2 parameters:
$$\text{Cost}_{\text{USD}}(N) = G_{\text{tx}}(N) \times P_{\text{gas}} \times 10^{-9} \times P_{\text{ETH}}$$

Where:
- $P_{\text{gas}}$: Effective gas price in Gwei (e.g. 15 Gwei base fee + 1 Gwei priority fee).
- $P_{\text{ETH}}$: Current exchange rate of Ether in USD (e.g. \$3,000 USD / ETH).

---

## 2. Cryptographic Latency & Footprint Metrics

1. **Issuance Latency ($L_{\text{issue}}$)**: Time to canonicalize document, sign with issuer private key, compute SHA-256 hash, and insert into pending batch (milliseconds).
2. **Off-Chain Verification Latency ($L_{\text{verify\_offchain}}$)**: Time required for an external verifier to validate the digital signature and recompute hash without internet access (milliseconds).
3. **Block Inclusion Latency ($L_{\text{inclusion}}$)**: Elapsed time from submitting `anchorRoot` transaction to its inclusion in a mined Sepolia block (seconds).
4. **Finality / Confirmation Latency ($L_{\text{confirm}}$)**: Elapsed time from transaction broadcast until $C = 12$ subsequent block confirmations are achieved (seconds).
5. **Merkle Proof Size ($S_{\text{proof}}$)**: Exact payload size in bytes of the inclusion proof $P$:
   $$S_{\text{proof}}(N) = 32 \times \lceil \log_2 N \rceil \text{ bytes}$$

---

## 3. Adversarial Tamper Detection Metrics

In accordance with **Rule 80**, the system runs seven adversarial tamper tests (`EXP-TRUST-T01` through `EXP-TRUST-T07`):

$$\text{Tamper Detection Rate (TDR)} = \frac{|\{\text{tampered artifacts rejected}\}|}{|\{\text{total tampered attack trials}\}|}$$

- **Target Invariant**: $\text{TDR} = 100.0\%$.
- Any acceptance of a modified canonical byte, forged signature, altered grade, or revoked credential constitutes a **P0 Security Failure**.
