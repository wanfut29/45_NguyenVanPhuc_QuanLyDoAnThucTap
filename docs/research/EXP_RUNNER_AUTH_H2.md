# EXP-RUNNER-AUTH-H2 — AUTHZ-1 authorization snapshot enforcement

Status: **READY_FOR_EXP_RUNNER_INTEGRATED_F2** (implementation and regression evidence; not independent certification).

## Inputs and root cause

Base: `9597814e86d1151084eeb131874409eaa6c7b805`.
Approved contract: AUTHZ-1, documentation commit `8ac5f0988f6565decca52de26b0faf3e0e022049`.
[Exact imported contract](RUNNER_AUTHORIZATION_CONTRACT_V1.md) Git blob preserved: `09f2e87f8a28ef92a1119035ad703259fa86cb25`; SHA256 `03aba6443e761cec4ba684467ac2294d5bafade6c01e136c07d76da24a859c3c`.

F1 proved authorization_context={} accepted with ranking and exit0. H1 stopped because validity/issuer/public policies were undefined. G0 supplied the normative contract. H2 implements that contract without extending application RBAC or academic authority.

## Architecture and trust boundary

[RunnerAuthorization](../../tools/experiments/RunnerAuthorization.php) parses and validates AUTHZ-1, verifies fixed candidate-controlled [admission descriptors](../../tools/experiments/authorization_admissions.json), preflights all queries/documents/snapshot records, then creates a verified read-only dataset capability. Caller paths select bytes, not trust. Expected SHA256 identities come from the checked-in descriptor, never solely from dataset manifests, grant_source labels, caller arguments or environment variables. There is no descriptor override option.

Each admission binds snapshot ID, source class/revision, policy reference, snapshot bytes and corpus/query hashes. Each snapshot record binds exact query ID/text hash, context and canonical eligible document IDs. Full dataset preflight precedes any candidate construction or provider creation. Direct rank_candidates and authorized_runner_corpus calls use the same verified boundary; data tampering, swapped actor/query/context and untrusted document subsets reject. Computational score helpers remain pure numerical kernels, not request-admission APIs.

Verified getters deep-copy mutable JSON objects; changing returned corpus/context objects cannot alter stored verified metadata. The eligibility ceiling and explicit visibility predicate jointly determine membership. No qrels, relevance or retrieval score participates in admission.

Synthetic descriptors/fixtures are implementation-controlled artifacts subject to the required independent F2 review. This implementation does not claim an external reviewer already certified them. Arbitrary new dataset content requires a reviewed candidate-pinned descriptor change; merely rehashing its own manifest cannot self-admit it.

APPLICATION_AUTHORIZATION_SNAPSHOT schema/provenance can be represented, but no real-data admission descriptor or full DATA-R exporter is provisioned. Real-data execution remains blocked by the unchanged synthetic-only runner gate. Runtime authenticates no user and cannot assert correctness of upstream institutional grant issuance.

## Context, document and grant rules

Required: schema_version=AUTHZ-1, snapshot_id, actor_pseudo_id, allowed_scopes, public_access, grant_source. Optional actor_role stays optional, has no implicit default and is audit-only; supplied values must be recognized exact Role labels and match the admitted record.

Object/list distinction is preserved. Missing/null/empty object/list/wrong types, duplicate JSON keys including escaped aliases, unsupported keys, invalid versions/IDs/roles, malformed/duplicate/unsorted scopes and wrong boolean/provenance reject. Errors are bounded AUTHORIZATION_CONTEXT_INVALID or DATASET_AUTHORIZATION_INVALID without raw identity/scope payloads. CLI catches Throwable and exits nonzero with no successful research manifest.

allowed_scopes=[] is valid explicit empty grant. A well-formed grant absent from corpus is valid when issued in the trusted snapshot and can yield []. Corpus is not a scope registry. Unissued caller scopes reject even when syntactically valid. Equality is case-sensitive and tokens are canonical ASCII; wildcard grants are not supported.

EXPLICIT_PUBLIC_ONLY: document authorization_scope contains exactly visibility PUBLIC/SCOPED and canonical allowed_scopes. PUBLIC requires empty scopes, explicit trusted public_access=true and exact eligible membership. SCOPED requires a nonempty scope intersection plus exact eligible membership. Legacy empty lecturer scope does not imply public. Original three synthetic topic records migrate to SCOPED L1/L1/L2; existing query grants and public_access=false preserve their scoped behavior. OPEN/PRIVATE are no longer authorization visibility tokens. Only reviewed new synthetic fixtures exercise explicit PUBLIC.

## Executable matrix and adversarial cases

[AUTHZ tests](../../tools/experiments/runner_authorization_tests.php): **73/73 PASS**, failed0, skipped0. The existing runner metrics test invokes this suite as an additional child; no historical assertion or aggregate gate is removed.

| Contract cases | Coverage |
| --- | --- |
| A01–A04 missing/null/{}/wrong context/list | Reject in lexical, semantic and hybrid; provider spy zero requests |
| A05–A10 version/snapshot/actor missing or invalid | Required-key and type/domain negatives; bound-field substitution rejects |
| A11–A13 scope missing/wrong/malformed | Lists, elements, duplicates, sort order, wildcard and nested values reject |
| A14–A18 public/provenance/role | Missing/wrong boolean, unsupported grant sources and optional-role negatives reject |
| Additional AUTHZ-1 matrix | Unknown keys/actor_type/tenant/PII, escaped duplicate keys, object/list distinction and snapshot absence reject |
| V01 empty grant | Valid; [] with public_access=false |
| V02/V07 verified nonmatching scope | Valid; []; zero provider requests for semantic/hybrid |
| V03/V04 scoped match/nonmatch | A admitted; unrelated U excluded |
| V05/V06 public false/true | P excluded when false, included when true and eligible |
| V08 optional valid role | Accepted only as issuer-bound audit metadata |
| Eligibility ceiling | Explicit public grant cannot admit P absent from eligible IDs |
| Self-grant / tampering | Unissued high-privilege scope, query substitution, self-rehashed artifacts and metadata mutation reject |
| Batch ordering | Invalid final query aborts entire batch before provider work |
| Qrels independence | All three modes keep rankings, numeric scoring inputs and AUTHZ provenance unchanged |

Controlled provider-spy inputs make U strongest lexical and semantic match; only authorized A reaches its passage boundary. The spy is SIMULATED_ADVERSARIAL test evidence, not real neural inference. Separate real-provider cases exercise certified E5 through the actual runner dependency.

## Exact old fail/new pass and exit behavior

Fresh replay of the exact F1 external invalid fixture with authorization_context={}:

- Historical base CLI: exit0, ranking produced.
- H2 CLI: exit1, AUTHORIZATION_CONTEXT_INVALID, no rankings/result manifest.
- Valid matrix CLI: exit0; empty and nonmatching query results [].
- Null context, wrong role, caller self-grant and dataset-hash tamper CLI cases: each exit1, no successful manifest.

Exact commands, stdout/stderr and hashes are external in `targeted_command_ledger.json`, `cli_exit_integrity.json` and corresponding logs. Historical execution mounted fresh H2 dependencies, not old vendor.

External independent-order probe evaluates the exact current candidate function bodies with counters inserted only in an external harness. Positive control calls ranking/BM25 six times. Invalid batch in LEXICAL/SEMANTIC_REAL/HYBRID invokes rank_candidates=0, rank_bm25=0, rank_semantic=0. Maintained provider spy independently observes embedding requests0. Intentional external failed assertion exits255; that negative control is retained and not committed as an altered test.

## Regression and unchanged kernels

Legacy runner assertions **14/14 PASS**; runner binding/contract **28/28 PASS**, including two actual REAL_LOCAL_PROVIDER cases. Combined runner suites excluding separately reported AUTHZ: **42/42**. Synthetic inputs only.

Nine metric/token/BM25/cosine/semantic/min-max kernels are byte-identical to base, as are hybrid combination/sorting and CertifiedEmbeddingClient. Model remains intfloat/multilingual-e5-small, revision fd1525a9fd15316a2d503bf26ab031a61d056e98, dimension384, mean attention-mask pooling, L2, query/passages, offline CPU float32 and REAL_LOCAL_MODEL. Hybrid remains per-query min-max, alpha0.5, DESIGN_HEURISTIC.

Fresh final baseline: canonical **53/53** (mandatory37/37, optional16/16, failed/blocked/skipped0); aggregate **10/10**, exit0. Frozen canonical and aggregate harness source is unchanged. No gate is suppressed.

First aggregate execution is retained: canonical52/53, aggregate9/10 because the new disposable PHP runtime omitted SECRET_SALT. Unchanged security code failed closed. Only a synthetic process-local test salt was supplied to docker exec; no source/test/config file was patched. Crypto then passed and the complete fresh aggregate passed. This setup failure is not erased or silently converted into PASS.

The expected convenience embedding image tag was missing on the current Docker daemon. An available cached ai-emb-01f2-cert image was independently checked against all six pinned model file hashes; exact candidate app.py was mounted read-only. Real runner binding then passed. The failed launch/recovery logs and actual image identity remain external; tag identity is not substituted for model evidence.

## Source scope, schema and privacy

Protected production bytes unchanged: 56 Intelligence/embedding paths equal certified AI source aa83d1f8f835d9f86927a316b863a86eb4fa615e; 139 base Intelligence/Trust/Evaluation/embedding paths retain before/after SHA256. AI01/AI-EMB/AI02/AI03, Trust, Evaluation, schema, governance registry and production config are not edited.

New runtime uses authh2_mysql/qdrant/embedding/php on unique internal authh2_net, no published ports and disposable database baseline_integrate_auth_h2_20261005. Compatibility alias baseline01_mysql points only to the new H2 MySQL. No old H1/F1/shared/production DB is reused. Dependencies are freshly installed from candidate composer.lock without vendor copy/platform bypass.

Schema fingerprint before/after: e1528a48fdd480abe86dc8e23b43dd6fc5ba817f7d33801fde1cfd835f0ca697, equal. Normalizing only database identity to the canonical name yields approved SCHEMA-CANON-V2 eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586. No migration. Tests use only synthetic rows/strings and protocol-required isolated test databases.

Gemini activationNO, remote AI calls0, real datasetNO, final experimentNO, effectivenessNOT_MEASURED. Authorization provenance records snapshot ID, source, hashes and revision, without credentials or unnecessary PII. Local E5 smoke/metrics checks are engineering evidence, not scientific superiority claims.

## Evidence, consequence and next

External evidence directory: `/home/ducph/Projects/evidence_EXP_RUNNER_AUTH_H2/`. It retains exact command/exit ledgers, old/new output hashes, initial and final baseline logs, algorithm/frozen-source checks, AUTHZ blob equality, model/dependency provenance, schema fingerprints, runtime identity and cleanup evidence. Main checkout unrelated dirty work remains intact.

READY_FOR_EXP_RUNNER_INTEGRATED_F2 means implementation and required bounded regressions completed. Integrated runner independently certified: **NO**. AuthorityNONE; Production ReadyNO; deploymentDEFERRED. NEXT: EXP-RUNNER-INTEGRATED-F2 on the exact resulting implementation commit with fresh independent evidence. STOP.
