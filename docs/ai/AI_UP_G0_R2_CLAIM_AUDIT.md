# AI-UP-G0-R2 — Product claim audit

Date: 2026-10-06. Approved base: `0b462efefa0274fb2149c03719cb2cb419b83169`. Source and UI templates inspected; no rendered live session, experiment or external inference was performed.

## Counting rules and verdict

One counted label is one issue cluster, not every repeated UI string or renderer. Actionable classifications MISLEADING / UNVERIFIED / OUTDATED / FALSE_MECHANISM / RESEARCH_NOT_MEASURED count toward misleading labels. TRUE_AND_SUPPORTED does not. Percentage clusters are separately flagged and may overlap the label count. Proposed/RAG research prose is not counted as an active RAG implementation claim.

Misleading labels = **22**. Unsupported percentages = **8**. Provider/UI mismatch YES; cosine-as-plagiarism YES; RLHF mislabel YES. Invalid active RAG claim = **NO identified claim**. Full RAG currently = NO. These are source-level claim findings, not measured effect sizes.

| ID | Exact source anchor | Claim cluster | Classification | Unsupported percentage | Mechanism / evidence | Allowed replacement |
|---|---|---|---|---|---|---|
| CL01 | `src/services/AIMatchMaker.php:146` | Topic 50–99% match | FALSE_MECHANISM | YES | Clamp to 50–99, including missing evidence; not calibrated confidence. | Show bounded heuristic score only when evidence exists; unavailable otherwise. |
| CL02 | `src/services/AIMatchMaker.php:244` | Lecturer 50–99% match | FALSE_MECHANISM | YES | Same floor/ceiling with keyword/dense fallback; not measured probability. | Remove confidence percentage and artificial floor. |
| CL03 | `src/student/recommendations.php:413` | Fallback 95% in details modal | FALSE_MECHANISM | YES | item.score || 95 invents a value when missing or zero. | Render unavailable / actual score with provenance. |
| CL04 | `src/lecturer/recommendations.php:98` | Student match percentage | MISLEADING | YES | Weak similarity replaced by GPA/4*85; display looks like semantic matching. | Name GPA/local eligibility separately; no substituted similarity. |
| CL05 | `src/enterprise/talent-hunter.php:169` | Talent matching percentage | MISLEADING | YES | Cosine is scaled by constant enterprise trust, without compatible vector provenance or candidate sharing proof. | Display local heuristic only after authorized scope and compatible evidence; no confidence %. |
| CL06 | `src/enterprise/dashboard.php:307` | 40% improvement in accuracy | RESEARCH_NOT_MEASURED | YES | No baseline/dataset/run/denominator or measurement supports the static gain. | Remove numerical effectiveness claim until certified experiment. |
| CL07 | `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php:91` | Cosine-derived plagiarism percentage | FALSE_MECHANISM | YES | Embedding similarity*100 with threshold30 is written into plagiarism assessment; this does not measure copied fraction. | Similarity advisory with evidence limits; preserve independent local mandatory checks. |
| CL08 | `src/admin/analytics.php:177` | Engagement percentage | FALSE_MECHANISM | YES | trust_score*20 is presented as engagement; different construct. | Label the actual trust-derived heuristic or remove; no inferred engagement. |
| CL09 | `src/services/AIMatchMaker.php:115` | rlhf / learning from feedback | FALSE_MECHANISM | NO | Single feedback lookup adds20/subtracts30; no reward model or training loop. | Deterministic feedback offset; explicitly not RLHF. |
| CL10 | `src/services/AIMatchMaker.php:126` | Semantic recommendation on empty query | FALSE_MECHANISM | NO | 70+(topic_id%15) invents relevance independent of semantic content. | Deterministic catalog order or unavailable semantic evidence. |
| CL11 | `src/services/AIMatchMaker.php:131` | Current AI trend-based explanation | UNVERIFIED | NO | Generic text, no trend source/time evidence. | Template explanation linked to actual skill/keyword evidence. |
| CL12 | `src/services/AIMatchMaker.php:241` | TS. lecturer title | FALSE_MECHANISM | NO | Hardcoded degree label, not verified academic title. | Use authoritative recorded title or omit. |
| CL13 | `src/api/ai_suggest.php:82` | Always anonymized privacy claim | UNVERIFIED | NO | Regex-only projection does not prove identity removal; no external-processing grant. | Describe actual minimization and pending policy; no anonymity assertion. |
| CL14 | `src/admin/integrity_check.php:73` | Gemini 1.5 PRO / Service Online | OUTDATED | NO | Static engine/online labels differ from actual configurable/hardcoded2.0 generation and unverified service health. | Contract-derived provider label and measured state; never fabricate health. |
| CL15 | `src/lecturer/add_topic.php:59` | Embedding completed after create | MISLEADING | NO | Core create can succeed when subsequent embedding fails. | Report Core saved; vector pending/unavailable separately. |
| CL16 | `src/lecturer/profile.php:56` | Vector refreshed after profile save | MISLEADING | NO | Provider failure can leave stale vector while success message claims refresh. | Report profile saved plus vector-specific state. |
| CL17 | `src/admin/generate_vectors.php:152` | Two-second batching bypasses429 | FALSE_MECHANISM | NO | Fixed sleeps/batches cannot establish model/project quota compliance. | Bounded retry/backoff/rate limits and partial batch state, no bypass claim. |
| CL18 | `src/includes/AiService.php:468` | Static FREE / supported model catalogue | UNVERIFIED | NO | Hardcoded catalogue does not prove live availability, project tier, quota or current pricing. | Avoid cost/availability claim; use verified contract/config status. |
| CL19 | `src/modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php:28` | Semantic provider blocked by historical402/sidecar state | OUTDATED | NO | Provider always unavailable with historical text; not a current live health probe. | Label implementation fallback / unwired state, not current outage cause. |
| CL20 | `src/admin/analytics.php:99` | Mean score7.82 / semester-labelled analytics | FALSE_MECHANISM | NO | Mean/period label hardcoded; current aggregate query is not constrained to that academic period. | Actual scoped descriptive statistics; unavailable period/mean if absent. |
| CL21 | `src/admin/integrity_check.php:515` | Settings applied / cache cleared / settings reset | FALSE_MECHANISM | NO | Client toast/reset behavior does not establish persisted policy or vector invalidation. | State local UI action or implement authorized persistent control later. |
| CL22 | `docs/planning/AI_G0_CURRENT_BASELINE.md` | AI05 implementation listed in baseline | OUTDATED | NO | Registry/doc candidate does not establish implementation at approved0b source. | Audit says absent in this base; retain historical commit context. |
| CL23 | `src/modules/Intelligence/Application/AnalyzeProjectHealth.php:57` | AI04 predictive/model implication | TRUE_AND_SUPPORTED | NO | Actual implemented health mechanism is deterministic local rules; no active product caller. | Keep rule-based advisory description; prediction accuracy NOT_MEASURED. |
| CL24 | `src/modules/Intelligence/Application/RecommendTopicsForStudent.php` | AI03 weights and skill provenance | TRUE_AND_SUPPORTED | NO | Fixed0.5/0.35/0.15 weights labeled DESIGN_HEURISTIC; SELF_DECLARED skill provenance preserved in newer module. | Preserve heuristic / provenance labels; no statistical confidence or product wiring claim. |

## Additional distinctions

- Student topic list/recommendation modals repeat AIMatchMaker percentages (`src/student/topics.php:345`, `:511`, `:641`, `src/student/recommendations.php:296`); repeated renderers do not increment CL01. Recommendations are not verified academic facts.
- Talent Hunter's static “500+” student statistic (`src/enterprise/talent-hunter.php:81`) is not a current measured count; remove or calculate an authorized aggregate in LABEL. No candidate count was queried in this audit. Treat this as an additional renderer in the unverified Talent Hunter evidence cluster CL05, not another effectiveness percentage.
- Cosine is an angular semantic similarity score. It is neither plagiarism probability nor copied fraction; filenames, skill-overlap and degree-title templates do not prove academic facts.
- Generic “AI”, “semantic”, “privacy” and provider names must reflect the actual mechanism/state. A stored array without provenance cannot prove that Gemini produced it. Local deterministic keyword/constraint/template behavior remains valid product support when clearly named.
- AI03 weights are explicit design heuristics. Current legacy offsets/floors must not be presented as their certified successor. GPA should be local authoritative eligibility where a business rule proves it, not an invented semantic substitute.
- “Implemented”, “source wired”, “test present”, “test executed”, “provider inferred”, “certified”, and “effectiveness measured” are different claims. G0 supplies source verification only; all current effectiveness metrics remain NOT_MEASURED.

## LABEL handoff

AI-UP-LABEL-01 is required. Update visible labels/empty states, static counts, provider-health badges, RLHF wording, invented title/trend explanations and unsupported percentages after SEC/FAIL establish truthful response states. Do not merely rename fake scores as confidence. Remove fake score generation in the bounded affected paths and let absent evidence remain absent. Preserve school records and constraint decisions. Deterministic template explanations cite actual authorized matching signals; generative narrative is prohibited by the product target.

Historical research claims retain their exact candidate/run/dataset provenance; no wholesale report/governance rewrite is authorized. Gemini effectiveness, MAP/MRR/precision, latency, cost, plagiarism accuracy and advertised gains are NOT_MEASURED at this gate. No independent AI04/AI05 or Gemini research certification is claimed.
