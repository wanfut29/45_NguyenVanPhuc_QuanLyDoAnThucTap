# AI-UP-G0-R2 — Payload inventory and proposed external-processing allowlist

Date: 2026-10-06. Approved source base: `0b462efefa0274fb2149c03719cb2cb419b83169`.
Status: **PROPOSED_NOT_APPROVED**. Static inspection; no payload, credential, document, student record or API response was sampled. No external request was made. Categories below describe source-level potential disclosure, not proof of a live disclosure.

## Current payload construction

FULL_OBJECT_THEN_REDACT = 0 identified provider-dispatch paths. `DataRedactionService::securePayload` can serialize/redact objects, but the audit found no real provider dispatcher calling it. Local `SELECT *` alone is not an external transmission. Current partial projections still lack an approved positive allowlist; regex replacement does not establish anonymity or external-processing permission.

The nine PARTIAL_PROJECTION paths select text and use regex redaction before transport:

| ID | Caller / source anchor | Categories sent | Bound / unresolved issue |
|---|---|---|---|
| P01 | `src/services/AIMatchMaker.php:44` topic suggestions | Student-entered search query | May contain names or private circumstances; legacy embedding truncates to 2,000 characters |
| P02 | `src/services/AIMatchMaker.php:179` lecturer suggestions | Search query / student-supplied context | Same free-text exposure; no candidate-specific cloud grant |
| P03 | `src/lecturer/add_topic.php:41` | Topic title and description | New topic stored before embedding; title can contain identity or unpublished work |
| P04 | `src/lecturer/topics.php:23` | Proposed title and description | Embedding precedes Core create validation |
| P05 | `src/admin/approve_topics.php:34` | Approved topic title and description | Academic approval is not permission for external processing |
| P06 | `src/lecturer/profile.php:39` | Department and expertise | User-managed free text, affiliation may identify a person |
| P07 | `src/api/admin/analyze_topic.php:57` | Topic-analysis input | Generative path; submitted text limit 12,000 but provider analyze truncates to 3,000 |
| P08 | `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php:46` | Extracted outline excerpt | Redacted excerpt up to 3,000 then embedding truncates to 2,000; sensitive academic text |
| P09 | `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php:101` | Outline excerpt used for analysis | Generative path; unpublished academic text, not a full authorized record |

Fourteen UNMINIMIZED dispatch-capable paths use unrestricted/unredacted semantic free text or arbitrary caller messages. Count unit is named source flow, not requests, records or unique methods; some share a transport. Unwired helpers count as potential paths, not active product disclosure.

| ID | Source | Input categories | Reachability |
|---|---|---|---|
| U01 | `src/admin/generate_vectors.php:35` | Topic titles and descriptions in batch | Staff route; no positive text allowlist |
| U02 | `src/admin/generate_vectors.php:70` | Lecturer department and expertise in batch | Staff route; selected full_name is NOT in request text |
| U03 | `src/scratch/batch_vectorize.php:33` | Student self-declared skills | CLI maintenance; HTTP denied |
| U04 | `src/scratch/batch_vectorize.php:52` | Topic title / description | CLI maintenance |
| U05 | `src/scratch/batch_vectorize.php:70` | Enterprise title / description / requirements | CLI maintenance |
| U06 | `src/scripts/reindex_vectors.php:41` | Student class_name and skills | CLI maintenance |
| U07 | `src/scripts/reindex_vectors.php:39` | Lecturer department and expertise | CLI maintenance |
| U08 | `src/scripts/reindex_vectors.php:37` | Topic title / description | CLI maintenance |
| U09 | `src/modules/Intelligence/Application/SemanticSimilarityService.php:34` | Normalized topic title / description | Implemented, no product caller / actor authorization |
| U10 | `src/modules/Intelligence/Application/SemanticSimilarityService.php:109` | Normalized topic title / description for index | Implemented, no product caller |
| U11 | `src/modules/Intelligence/Application/SupervisorRecommendationService.php:45` | Proposal semantic text | Implemented, no product caller |
| U12 | `src/modules/Intelligence/Application/SupervisorRecommendationService.php:177` | Lecturer skills / profile semantic text | Department filter is not external-processing permission |
| U13 | `src/includes/AiService.php:158` | Arbitrary chat messages supplied by caller | Generic generative helper; product dependencies listed separately |
| U14 | `src/includes/AiService.php:208` | Arbitrary streaming chat messages | Generic generative helper; Google branch calls non-streaming generation |

Diagnostic and benchmark literal sample strings are STATIC_CONSTANT: `src/scripts/defense_healthcheck.php:34`, `src/modules/Intelligence/Tests/benchmark_gemini_live.php`. Their checked-in sample text does not establish real-user PII exposure and needs no user-record grant; credential/network controls still apply. The nested live benchmark has no CLI/auth guard and is not covered by the root-only directory deny rules: fix reachability in SEC. Mock/pseudo creators do not disclose remotely; they remain a semantic/provenance issue. E5 sidecar is local historical research; its transport is not a Google payload.

## Field classification and proposed disposition

Classification is multi-valued: semantic necessity never overrides PII/sensitivity. UNKNOWN content must be rejected or explicitly projected/redacted; never serialize a whole domain object to a provider.

| Field category | Classification | Proposed disposition / reason |
|---|---|---|
| Search intent, semantic query | REQUIRED_FOR_EMBEDDING; UNKNOWN until screened | Allow bounded sanitized intent only; retrieve meaning, not identity |
| Topic title | REQUIRED_FOR_EMBEDDING; potentially PII | Allow approved sanitized title only; omit if identifying |
| Topic abstract / description excerpt | REQUIRED_FOR_EMBEDDING; potentially SENSITIVE_ACADEMIC | Allow minimum approved excerpt; full text is not automatically necessary |
| Topic type, broad discipline | OPTIONAL_FOR_EMBEDDING | Prefer local filter; include only when needed to distinguish meaning |
| Student skill tokens / expertise | SELF_DECLARED; OPTIONAL_FOR_EMBEDDING | Allow standardized non-identifying tokens with explicit provenance and processing grant; not verified school competencies |
| Lecturer skill / expertise tokens | SELF_DECLARED; OPTIONAL_FOR_EMBEDDING | Same; local affiliation filter preferred |
| Class name, department, enterprise affiliation | OPTIONAL_FOR_EMBEDDING; potentially PII | Local-only default; coarse discipline only if approved |
| Outline excerpt | SENSITIVE_ACADEMIC; REQUIRED_FOR_EMBEDDING for an approved similarity use case | Approved bounded redacted excerpt only; preserve authorship/privacy rules |
| Names, student codes, CCCD, email, phone, address | PII; NOT_REQUIRED | Forbidden externally |
| GPA, grades, transcripts, defense / final academic facts | SCHOOL_AUTHORITATIVE; SENSITIVE_ACADEMIC; NOT_REQUIRED | Local authoritative eligibility/explanation only; no external embedding |
| Application status, registration status, capacity / quota | SCHOOL_AUTHORITATIVE; NOT_REQUIRED | Local eligibility and authorization; do not embed |
| Internal user/topic/enterprise IDs, row scopes, share receipts | INTERNAL_SECURITY_METADATA; NOT_REQUIRED | Server-side only; opaque local correlation retained outside provider content |
| Credentials, session/CSRF tokens, permissions, audit / Trust material | INTERNAL_SECURITY_METADATA; NOT_REQUIRED | Forbidden externally and never logged in payload evidence |
| Full records, arbitrary JSON, entire outline / thesis | UNKNOWN; potentially PII and SENSITIVE_ACADEMIC | Forbidden; derive an approved minimal projection first |

Regex paths remove selected phone/email/ID patterns but do not remove names, context, spaced identifiers or all institution-specific student codes. Redaction therefore remains PARTIAL, not anonymous by definition (`src/includes/helpers/PrivacyHelper.php`, `src/services/DataRedactionService.php`). Hashing an identity is not semantic minimization and is not permission.

## View right versus cloud-processing right

Statuses here follow the required vocabulary. A VERIFIED session/role is narrower than proof of each candidate row; unresolved row grants are NOT_FOUND, not inherited from the role. Future policy approval is PENDING; source evidence of an existing cloud grant is NOT_FOUND.

| Proposed use case | Minimum permitted categories | Forbidden categories | VIEW_AUTHORIZATION in base | EXTERNAL_PROCESSING_AUTHORIZATION in base | Required future gate |
|---|---|---|---|---|---|
| Student topic semantic search | Sanitized intent; approved topic title / excerpt | Identity, GPA, full academic record | VERIFIED for AI02 scoped rows; NOT_FOUND for some legacy cache/retrieval guards | NOT_FOUND | Server-issued scoped candidates plus approved query/document processing policy |
| Student topic recommendation | Approved skill tokens + intent; eligible topic excerpts | GPA in payload, identity, school-certified skill claims | VERIFIED student-self route; candidate revalidation incomplete in legacy | NOT_FOUND | SELF_DECLARED provenance; approval/open/deleted checks before disclosure and cache reuse |
| Student lecturer recommendation | Sanitized intent; approved expertise tokens | Names, account IDs, transcript | VERIFIED student role; candidate-purpose policy must be established | NOT_FOUND | Lecturer cloud grant plus eligibility / capacity scope before embedding |
| Lecturer student recommendation | Approved non-identifying student skill tokens | Name, MSSV, GPA, class affiliation by default | NOT_FOUND for global talent pool sharing | NOT_FOUND | Explicit candidate-purpose visibility before any new remote processing |
| Topic vector generation / updates | Approved title and bounded excerpt | Author identity, private attached record | VERIFIED own topic paths / staff role; batch row-purpose gaps | NOT_FOUND | Row authorization and approved policy before enqueue; revalidate at dispatch |
| Skill/expertise vector refresh | Approved normalized self-declared tokens | Full profile, affiliation by default | VERIFIED lecturer-self path; student writer is maintenance only | NOT_FOUND | Own-record projection plus subject / institution processing approval |
| Topic advisory analysis | Deterministic lexical/embedding evidence and templates | Arbitrary generative messages / full record | VERIFIED staff role; topic resource-purpose guard incomplete | NOT_FOUND | SEC plus removal of generation; no generative replacement |
| Outline similarity advisory | Approved bounded excerpt | Full outline, identity, official grade facts | VERIFIED submitter-owned registration; broad rescan grants require explicit row rules | NOT_FOUND | External-processing approval, preserve mandatory local checks, advisory unavailable state |
| Enterprise talent matching | Approved minimal skill tokens if sharing explicitly allowed | Names, student code, GPA, full academic record | NOT_FOUND for unshared global candidate pool; enterprise mapping only PARTIAL | NOT_FOUND | Proven account→enterprise binding, owned resource, candidate-sharing scope before processing |
| AI04 project health | Local finalized facts / deterministic rules | All external academic records | Module actor policy exists but no product caller | NOT_REQUIRED for local-only rules | Authorized local evidence, advisory labels; no cloud operation |
| AI05 cohort / period insights | Local authorized aggregates with sufficient grouping | Individual academic records or identity | NOT_FOUND: implementation / period scope absent | NOT_REQUIRED for proposed local-only aggregation | Resolve academic period and aggregate access before implementing; no cloud operation |
| Diagnostic literal sample | Fixed non-identifying string | Credentials inside content / real-user data | NOT_REQUIRED for a record; privileged network entry required | NOT_REQUIRED | CLI/auth isolation and no accidental real record substitution |

No canonical consent/binding record or source policy proves external-processing authority. There is no authorization to activate these proposed flows in G0. Google service terms distinguish paid and unpaid handling; the deployment billing tier and policy are NOT_VERIFIED. See [Google API terms](https://ai.google.dev/gemini-api/terms). A provider key or a school view permission is insufficient proof.

## Enforcement proposal for SEC / EMB

1. Obtain a server-issued actor/resource-purpose scope; never accept caller-created grants or IDs as proof. Resolve B2B mapping; deny unsupported sharing/mapping paths.
2. Check the independently approved external-processing policy for this use case and subject/data class. Missing proof => no provider dispatch.
3. Select only allowed fields, normalize semantic tokens and remove identity before constructing the request. Audit categories, sizes, policy version and dispatch count, not contents.
4. Revalidate rows at dispatch and cache use; hash sanitized content for invalidation. Separate query/document instructions without adding academic metadata.
5. Enforce model/provider and fixture isolation; disable unsafe maintenance / generation routes pending an approved contract.

SEC can be READY with policy NOT_FOUND because its bounded outcome is safe refusal plus concrete approval requirements. EMB remains NOT_READY until external-processing authority is VERIFIED or formally resolved, G1 is independently certified, and the typed contract / provenance controls are agreed. No source, schema, registry or privacy policy was changed by this document.
