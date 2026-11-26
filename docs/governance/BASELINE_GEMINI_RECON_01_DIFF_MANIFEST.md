# BASELINE-GEMINI-RECON-01 — Resulting diff manifest

Only these five paths belong to this integration. All inherited bytes except landing presentation are unchanged.

| Path | Source | Reason/classification | Protected | Behavioral impact | Verification |
|---|---|---|---|---|---|
| `src/index.php` | ui/index-redesign-01 @ 58dce6c6081ba545cfe74ca3e5b8e4c5d6cb4c16 | A: public presentation port | NO | Static landing layout/theme/menu/copy; identical auth preamble, no new AI transport or mutation | PHP lint, HTTP render, links/claims/redirect identity, full baseline regression |
| `docs/ui/INDEX_REDESIGN_01.md` | ui/index-redesign-01 @ 58dce6c6081ba545cfe74ca3e5b8e4c5d6cb4c16 | J: evidence/documentation | NO | No runtime impact; historical evidence remains historical | Exact source bindings and artifact checks |
| `docs/governance/BASELINE_GEMINI_RECON_01_TOPOLOGY.md` | integration/gemini-baseline-recon-01 | J: evidence/documentation | NO | No runtime impact; historical evidence remains historical | Exact source bindings and artifact checks |
| `docs/governance/BASELINE_GEMINI_RECON_01_DIFF_MANIFEST.md` | integration/gemini-baseline-recon-01 | J: evidence/documentation | NO | No runtime impact; historical evidence remains historical | Exact source bindings and artifact checks |
| `docs/governance/BASELINE_GEMINI_RECON_01_REPORT.md` | integration/gemini-baseline-recon-01 | J: evidence/documentation | NO | No runtime impact; historical evidence remains historical | Exact source bindings and artifact checks |

No security fix imported (0); no product non-AI behavior port (0); no AI legacy port (0); eight UI-side AI/runner/fixture paths deferred/kept from spine. No cherry-pick or merge conflict resolution (0). One presentation source file and one UI documentation file ported. Registry already contains historical TR02/TR02I freeze and is unchanged. Original UI QA claims are historical; this task report alone describes the fresh validation scope.

## Bounded presentation correction after fresh UI test
Initial headless Chrome replay with blocked remote fonts: 26/28 checks; two 390px overflow failures. Material Symbols ligature words grew beyond their icon boxes. Added width/height 1em, overflow hidden and flex-shrink 0 to .icon only; current browser rerun 28/28, all five widths and both themes. This is one manual presentation adjustment, not a Git conflict or security/AI/provider change. External first-failure evidence is retained.
