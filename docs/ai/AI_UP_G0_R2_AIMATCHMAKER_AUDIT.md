# AI-UP-G0-R2 — AI03, AIMatchMaker and enterprise matching truth

Audit date: 2026-10-06. Source base: `0b462efefa0274fb2149c03719cb2cb419b83169`. Source inspection only; no real inference or new certification.


## New AI03 is not the active recommendation route

`src/modules/Intelligence/Application/RecommendTopicsForStudent.php:55` and TopicRecommendationBridge are implemented, tested historically in dedicated source suites, but have no current product caller. The inspected guard at67 denies IT/enterprise, binds student self, permits academic staff/lecturer roles; the lecturer target-profile relationship is only role-gated here, not supervision-scoped. Candidate topic scope is sourced by AI02 before lexical ranking. The SHA scope ID is in-process consistency metadata, NOT a signed authorization grant; accepting arbitrary replacement DTOs would invalidate this boundary (RetrieveRelevantTopics:182-188). No HTTP role/grant self-assertion is currently accepted by this unwired bridge.

AI03 weighting at28-33/244-278: 0.50 retrieval +0.35 declared skills +0.15 declared expertise. DESIGN_HEURISTIC and formula version/digest are exposed. Skills remain SELF_DECLARED; eligibility, slots and active-registration constraints affect actionability and ordering, not official academic state. GPA is not a semantic rank factor in this new formula. Structured lexical explanations are deterministic; no RLHF/reward training or generative RAG.

## Active AIMatchMaker mechanisms

Source: `src/services/AIMatchMaker.php:23-158` (topics),164-255 (lecturers),258-274 (cosine). Callers: student/topics.php:72, recommendations.php:263, api/ai_suggest.php:74/76, ajax/get_ai_suggestions.php:42; CLI benchmarks are separately guarded fixtures.

| Mechanism | Exact behavior | Classification and remediation |
|---|---|---|
| Student profile | reads skills/gpa/expertise_vector/thesis_eligible, combines declared skills with query | Skills SELF_DECLARED data source, but provenance label omitted from legacy DTO/UI; do not label verified |
| Query embedding | redacts free text then invokes AiService BEFORE candidate SQL | Query-only disclosure for request; authorized field corpus not sent then. Cloud purpose/permission absent |
| Topic corpus | approved/open; excludes all topics with pending/approved registrations; restricts internship if not thesis eligible | SQL scope partially meaningful; no deleted_at/is_active visibility check; single registration excludes topic despite possible multiple max_slots |
| Keyword contribution | topic40% ratio, lecturer50% ratio | Design heuristics, not learned confidence |
| Stored vector contribution | topic60*cosine, lecturer50*cosine | No model/provider/task/version validation; cosine truncates to min length and can compare incompatible vectors |
| Missing vector fallback | topic30+30*keywordRatio; lecturer35+25*ratio | ARBITRARY_FALLBACK_SCORE=YES; not semantic model result |
| GPA | +15/+10/+5 at3.6/3.2/2.8 topic thresholds | UNSUPPORTED_HEURISTIC + RANK_FACTOR; no measured weighting rationale. Eligibility comes from separate authoritative flag, not this bonus |
| Feedback | exact student-topic record gives +20 liked /-30 disliked; tag rlhf | FEEDBACK_OFFSET_HEURISTIC; no reward model, policy optimization, fine-tuning or online learning |
| Empty profile/query |70+(topic_id%15) | TOPIC_ID_PSEUDO_SCORE=YES; stable fabricated quality signal, not evidence |
| Output | min99,max50,round(score) | FAKE_PERCENTAGE_50_99=YES; floors/ceilings distort raw ranking and imply unsupported similarity/confidence |
| Reasons | generic trend claim; forced TS. prefix for every lecturer | Unverified trend and false academic-title assumption, not derived evidence |
| API privacy audit | unconditional anonymous-data message after regex | Regex masking is incomplete, not anonymization certification |

AIMatchMaker active legacy YES; fake50–99 YES; topic-ID pseudo-score YES; arbitrary fallback YES; RLHF actual NO. Skill provenance is preserved in new AI03, LOST in active legacy output. Product-wide skill provenance = LOST/needs LABEL. No student skills are promoted to finalized facts by this audit.

Feedback persistence is additionally mismatched: `src/api/submit_ai_feedback.php:32` writes feedback_text, but canonical ai_feedbacks has prompt_text (`current_schema.sql:15`). There is no authoritative FK/uniqueness or visible topic-ID check for the write, and AIMatchMaker fetchOne has no newest/order/aggregate policy. Fix using existing field and a server-scoped deterministic feedback policy; do not invent RLHF tables or retrain a model. Keep historical fixture feedback separate.

## Student recommendations to lecturer

`src/lecturer/recommendations.php:38-48` lists up to200 active thesis-eligible students without approved registration. It compares stored vectors, not a remote Gemini request. `:98` replaces low/missing cosine with GPA/4*85 yet renders the same match percentage. This is FALLBACK_SCORE/UNSUPPORTED_HEURISTIC, distinct from academic eligibility. `:125-130` invitation recipient is client-controlled and only checked for existence, not role/scope eligibility. G1 must validate recipient against the same server-issued visible candidate set before notification. Candidate selection itself lacks a business-supported cross-student sharing predicate; fail closed where absent rather than invent sharing consent.

## B2B identity, scope, score and privacy

| Check | Evidence | Conclusion |
|---|---|---|
| Account→enterprise | enterprise/dashboard.php:12, talent-hunter.php:14, applications.php:11 assume session user ID=enterprises.id; SqlUserRepository:103 verifies same-ID enterprise; schema enterprises:413 has no user_id FK | PARTIAL: convention exists, authoritative relational mapping NOT_PROVEN. Never describe coincident PKs as a proven mapping |
| Alternative AI04 map | SqlProjectHealthSource:232 joins enterprise ID OR matching email, prioritizes ID | PARTIAL; source fallback exists, not proof of account ownership. Different lanes disagree; no authorized normalization in G0 |
| Enterprise topic CRUD | api/enterprise/topics.php:65 owner predicate; controller delete:98; controller update:86 lacks owner arg | PARTIAL: route protection exists with assumed tenant identity, service not independently bound |
| Talent topic ID | talent-hunter.php:43 and service:32 use supplied topic ID without tenant predicate | IDOR_RISK=YES; role/verified account is not resource ownership |
| Candidate visibility | AITalentHunterService:47-50 loads every active student with expertise_vector; no application, assignment, share or consent predicate | NOT_FOUND for talent discovery sharing authority; PII visible locally (name, student_code, GPA, skills, expertise, vector). No remote disclosure by this service today |
| Existing scoped relationship | enterprise/applications.php:54-64 application→owned topic join; enterprise_internships links student to enterprise | Existing relationship evidence; does not authorize scanning all students or cloud processing. processApplication(id) must also be owner bound before mutation |
| Invites | talent-hunter.php:23-32 client student/topic IDs; lecturer invitations similarly unscoped | Caller self-grant through resource selection YES; server roles remain session-derived, but candidate IDs effectively grant access/invite ability |
| Trust weighting | service:63-88 finalScore=cosine*(trust_score/5), threshold0.1 then descending | For one positive constant enterprise weight, within-topic candidate order unchanged. Zero collapses ties; threshold and numeric scale change, negative invalid weight could reverse. Claim that reputation improves ranking order FALSE_MECHANISM |
| B2B mock writer | EnterpriseTopicController:295 skill-key map; service:59 requires numeric index0 | New associative mock vectors are not Gemini and may be skipped/type-error path, not valid dense semantic ranking. Mixed old random arrays remain risky |

B2B mapping PARTIAL, ownership PARTIAL, candidate visibility NOT_FOUND, IDOR risk YES, trust ranking issue YES. No live unauthorized read/write was attempted. Use deny-by-default talent discovery/invites until an authoritative mapping and permitted candidate relationship are supplied; retain Core B2B approval semantics and existing legitimate scoped reads.

## AI04, AI05 and profile boundary

AI04 = RULE_BASED, implemented YES, product wired NO, independently certified NO under current registry UNVERIFIED. AnalyzeProjectHealth computes late/missing reports, submission/milestone status, lecturer-feedback resolution and completeness from SQL facts with INITIAL_ENGINEERING_HEURISTIC thresholds. Sparse records are insufficient-data states, not psychological diagnoses; no Gemini requirement.

AI05 implementation NO in this approved source; wired NO; certified NO. Registry references c1cb401... as a historical candidate but its code is absent here. Current admin analytics is all-time SQL statistics with a static semester label, NOT period-aware AI05. Period dependency YES for the intended AI05 lane; current dashboard has no period filter. Preserve ADR-PERIOD lane, do not create period schema or reopen baseline integration.

`src/student/profile.php:17,45` currently calls getElectronicAcademicProfile and labels itself electronic profile, contrary to the supplied personal-profile operating contract. No AI skill-vector mutation exists in that page. This inherited mismatch is documented only; future G1 must not conflate the two profiles or edit this page to retrofit AI. Separate profile correction would require a bounded task respecting SELF_DECLARED vs finalized-fact authority.
