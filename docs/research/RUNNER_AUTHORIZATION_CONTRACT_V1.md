# RUNNER AUTHORIZATION CONTRACT V1 — AUTHZ-1

Status: **normative policy defined by RUNNER-AUTHZ-G0; implementation pending**.
Base audited: `9597814e86d1151084eeb131874409eaa6c7b805`.
Date: 2026-10-05 (Asia/Saigon).
Scope: research retrieval authorization snapshots, not application RBAC changes.

## 1. Purpose, decision and authority

AUTHZ-1 resolves the contract ambiguity that blocked EXP-RUNNER-AUTH-H1. It defines a complete, reproducible snapshot boundary for later remediation and independent certification. It does not assert the current runner implements this contract. The current `{}` acceptance defect remains until source remediation.

Application/security determines grants using authenticated identities, academic rules and authoritative candidate selection. The runner validates a trusted frozen snapshot and filters candidates; it does not authenticate users, derive privileges from roles, or become a second RBAC engine. Academic Core remains authoritative, AI advisory and Trust downstream. This document creates no historical certification authority, changes no governance registry, and authorizes no deployment or real-data experiment.

Every new wire field below is explicitly a **research snapshot representation policy**, not an existing database column, an inferred application feature or a newly invented academic permission. RUNNER-AUTHZ-G0 explicitly authorizes definition of that representation. No unresolved operator policy decision remains for synthetic AUTHZ-1 implementation. DATA-R export and secure admission tooling remain future implementation work, not established capabilities.

## 2. Source evidence and observed application semantics

References below are repository-relative and refer to the audited base, not future line numbers.

| Evidence | Observed source truth |
| --- | --- |
| [UserIdentity](../../src/modules/Identity/Domain/UserIdentity.php) | Application identity has integer user ID, Role and account status; it does not carry an authoritative enterprise tenant mapping. Raw identity fields must not be exported into research snapshots. |
| [Role](../../src/modules/Identity/Domain/Role.php), lines 17–23 | Recognized roles: student, lecturer, dean, secretary, admin, enterprise, it_admin. General wildcard permissions are not evidence of AI02 topic authority. |
| [SqlAuthorizedTopicCandidateSource](../../src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php), lines 42–76 | it_admin and enterprise receive no candidates before SQL. Students get open, approved, non-deleted topics. Lecturers get own topics or open/approved topics, excluding deleted records. dean/secretary/admin get approved non-deleted topics. Unknown roles get no candidates. |
| Same SQL source, filters | Only type thesis/internship and status open/closed are academic filters. No faculty/program/tenant filter is implemented in this source. Ownership uses lecturer_id; enterprise_id must not be inferred from user ID. |
| [RetrieveRelevantTopics](../../src/modules/Intelligence/Application/RetrieveRelevantTopics.php), lines 79, 193–254 | Authoritative candidate resolution precedes ranking. Scope binding includes actor, role, filters and exact candidate IDs. AI02-AUTH-SCOPE-V1 digest is IN_PROCESS_DETERMINISTIC and explicitly NOT_CRYPTOGRAPHIC_AUTHENTICATION. |
| [AuthorizedTopicCandidateSourceInterface](../../src/modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php) and [TopicRetrievalBridge](../../src/modules/Intelligence/Presentation/TopicRetrievalBridge.php) | Typed UserIdentity enters the application retrieval boundary; the candidate source resolves permitted records. Runner input JSON is not that identity boundary. |
| [AI02 adversarial oracle](../../research/ai/ai02f2_authorization_adversarial.php) | Source tests cover student status/deletion, lecturer ownership, enterprise denial, unknown roles and missing actor. Inspection here is not a new test run. |
| [Current runner](../../tools/experiments/retrieval_runner.php), lines 190–198 and 277 | allowed_scopes is caller supplied; missing scope list defaults to []; empty document lecturer scope is implicitly admitted. Context presence alone is checked. These are defects/legacy behavior, not AUTHZ-1 policy. |
| [Synthetic queries](../../tests/fixtures/synthetic_dataset/queries.jsonl) | actor_pseudo_id S1/S2 and scope tokens L1/L2 exist. There is no actor registry or issuer proof. |
| [Synthetic corpus](../../tests/fixtures/synthetic_dataset/corpus.jsonl) | lecturer_pseudo_id plus visibility OPEN/PRIVATE exist. OPEN is not an explicit global-public publication decision. |
| [Runner tests](../../tools/experiments/runner_tests.php) and [contract tests](../../tools/experiments/runner_contract_tests.php) | Some currently valid direct-call contexts omit actor identity. They need migration, not interpretation as a complete AUTHZ-1 contract. |
| [Security baseline](../system/SECURITY_AND_OPERATIONS_BASELINE.md) | Older five-role prose is historical context; current Role and exact AI02 SQL guards override it. Profile-specific AuthorizedProfileScope must not be substituted for topic-retrieval permissions. |

Prior discovery evidence: `/home/ducph/Projects/evidence_EXP_RUNNER_AUTH_H1/EXP_RUNNER_AUTH_H1_CONTRACT_DISCOVERY_REPORT.md`, SHA256 `6326d73d6fcf94adb31f9443b2e6929dcbe87c13891feb87bebe38c7ffa7e78e`.
Prior CLI failure evidence: `/home/ducph/Projects/evidence_EXP_RUNNER_INTEGRATED_F1/EXP_RUNNER_INTEGRATED_F1_CERTIFICATION_REPORT.md`, SHA256 `10ca0c5c9b0b9877684df0e8609d5e30b7201063025919f71a01ec7ed6a091f7`.
These are prior evidence, not fresh runtime passes in this documentation task.

## 3. Context schema

The JSON authorization_context must be an object with exactly the six required keys and optionally actor_role. Missing, null, empty object/list, wrong types, duplicate JSON keys, unknown keys and unsupported schema versions are rejected. Preserve object/list distinction when parsing. Do not repair, trim, coerce, default or silently discard invalid fields.

| Field | Classification | Type and allowed values | Meaning and validation source | Failure behavior |
| --- | --- | --- | --- | --- |
| schema_version | REQUIRED | string, exactly AUTHZ-1 | Explicit research wire contract version | Reject unsupported/missing value |
| snapshot_id | REQUIRED | token using the same ASCII grammar | Identifies the admitted envelope, matched exactly against its ID; not an authentication token | Reject missing/unknown ID |
| actor_pseudo_id | REQUIRED | ASCII token matching `^[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}$` | Opaque stable research actor; must exactly match the trusted per-query snapshot record | Reject empty, malformed or unbound actor |
| allowed_scopes | REQUIRED | JSON list of unique case-sensitive tokens with the same token grammar; empty list allowed | Explicit grants issued in the trusted per-query record; exact canonical equality with that record | Reject malformed list/elements, duplicates, wildcard or untrusted modification |
| public_access | REQUIRED | JSON boolean only | Explicit public grant from issuer; false is a valid denial, never an implicit default | Reject absent/nonboolean or mismatch with trusted record |
| grant_source | REQUIRED | AUTHORIZED_FIXTURE or APPLICATION_AUTHORIZATION_SNAPSHOT | Claimed issuer class must match independently admitted envelope; string alone proves nothing | Reject unknown/missing/mismatched/untrusted provenance |
| actor_role | OPTIONAL | exact lowercase Role names student, lecturer, dean, secretary, admin, enterprise, it_admin | Audit-only issuer-supplied role label; no role-to-grant calculation in runner | Reject unknown enum or mismatch; omission is valid with no default role |
| tenant/faculty/program context | FORBIDDEN as authorization_context fields in AUTHZ-1 | No implicit ID values or caller-supplied filters | Application exporter resolves applicable restrictions before freezing exact candidate IDs; unsupported business mapping denies export | Reject unknown context keys; never invent tenant/faculty/program grants |
| name/email/student ID/profile/raw user ID/credentials | FORBIDDEN | No values accepted | Data minimization | Reject; do not echo payload in error |
| candidate set, scope binding, issuer evidence | DERIVED; trusted envelope fields, not caller privilege fields | See section 6 | Frozen upstream decision | Reject missing/unbound/invalid envelope |

This token grammar is a newly selected serialization rule, not an assertion that application user names or role IDs use that syntax. S1, S2, L1 and L2 remain syntactically valid; syntax never grants access.

## 4. Actor and role policy

actor_pseudo_id is mandatory for reproducibility and per-query grant binding. The issuer controls the stable mapping, held outside the research dataset. IDs do not encode or grant roles/ownership. An actor absent from the admitted query record is rejected even when the string is well formed. An arbitrary new ID cannot self-register through input JSON.

actor_role is NOT_REQUIRED. If present, it must be a known current Role enum and match the issuer's frozen audit record. There is no implicit student/admin/default actor. An unknown type is rejected when supplied; actor_type is an unsupported alias and rejected. This permits future tests of denied roles without recreating RBAC in the runner.

For APPLICATION_AUTHORIZATION_SNAPSHOT issued from this AI02 source, it_admin and enterprise must have empty eligible_doc_ids, allowed_scopes=[], public_access=false. The exporter enforces those current denials. Runner does not override denials because Role::PERMISSIONS_MAP happens to contain '*'. A trusted negative-control fixture may represent those denied outcomes; it may not claim current application retrieval permits these roles.

## 5. Scope semantics

allowed_scopes is a list, never an object/map/string. Empty list is **VALID_EMPTY_GRANT**, not incomplete context. With public_access=false it yields no documents; with true it may admit explicitly public eligible documents. Therefore required-key presence and valid emptiness are distinct.

Duplicate tokens are rejected, comparisons are case-sensitive, no wildcard '*' or implicit ALL scope exists, and whitespace/empty/numeric/null/nested values are invalid. Canonical scope ordering is bytewise lexicographic; the issuer serializes sorted lists and runner validates that canonical order. Actor IDs and snapshot IDs follow the same grammar but are separate namespaces.

Scope tokens are opaque issuer-defined grant labels, not a corpus-derived enumeration and not roles. A token absent from all document scope lists remains a valid nonmatching grant **if it occurs in the trusted actor/query record**. It is not rejected just because the corpus lacks it. Conversely, an input token omitted from that trusted record is an unauthorized modification and rejected, regardless of syntax or apparent match.

Legacy lecturer labels L1/L2 can represent synthetic fixture groups. For DATA-R, never assume a lecturer label alone authorizes every record belonging to that lecturer: student, approval, deletion and filter restrictions can differ per query. Use issuer-frozen exact candidate eligibility and opaque snapshot-specific scope memberships, as below.

## 6. Independent grant provenance and trust admission

A normal CLI caller's grant_source, snapshot_id, actor ID and scope list are not proof. The runner must receive an **independently trusted admission descriptor** from the reviewed execution/certification configuration. It binds (a) source class, (b) snapshot ID, (c) exact SHA256 of the snapshot envelope and corpus/query artifacts and (d) source-policy revision. Expected hashes may not be obtained solely from the same caller-controlled dataset manifest or snapshot file. Caller supplies paths to bytes; execution configuration supplies expected approved identities. Arbitrary command-line scopes or a matching self-written hash must never register trust.

Synthetic certification admission is a checked-in/reviewer-approved descriptor pinned at the implementation candidate, listing exact approved fixture and snapshot digests. Negative fixtures are explicitly described as test inputs and must not be promoted to accepted authorization snapshots. No implicit directory-name, SYNTHETIC flag or AUTHORIZED_FIXTURE string grants trust. Approved descriptor changes are reviewable exact-path changes with new candidate SHA and independent tests.

APPLICATION_AUTHORIZATION_SNAPSHOT admission uses an application/security export reviewed for the stated research purpose and separately pinned in controlled run configuration. A future signature/MAC is allowed only under a separately versioned trust mechanism; AUTHZ-1 currently requires controlled out-of-band digest admission. A hash is integrity relative to the trusted expected value, not authentication by itself. A hostile operator who can replace the trust descriptor is outside this boundary; no claim of protection against them is allowed.

The immutable AUTHZ-1 snapshot envelope contains:

- schema_version AUTHZ-1, snapshot_id and grant_source matching the descriptor;
- corpus/query SHA256, source revision and authorization policy reference;
- unique per-query records binding query_id, hash of exact UTF-8 query text, exact authorization_context, and eligible_doc_ids;
- eligible_doc_ids as a duplicate-free canonical list of pseudonymous corpus document IDs authorized by the issuer, including an explicit empty list when denied/empty;
- document visibility and scope metadata bound by the frozen corpus hash; no separate caller-defined visibility override;
- application exporter evidence outside the released dataset mapping approved Core candidate IDs to research document IDs, plus applied academic filters and scope version.

Context and query text must exactly match the admitted record after deterministic key-order canonicalization; token list order is already canonical. query_id, actor ID, snapshot ID and mode-independent grants cannot be substituted. Eligibility list is a ceiling: the visibility predicate may narrow it, never broaden it. Unknown eligible document IDs are rejected for this corpus binding. An unrelated well-formed scope remains valid even if eligibility is empty.

Qrels are separately hash-validated evaluation inputs. They are excluded from trust/grant derivation, scope token issuance, candidate eligibility, visibility and ranking. Changing qrels with unchanged corpus/query/snapshot does not change authorization; evaluation artifact admission can update its own expected qrels hash without reissuing grants.

No exporter/descriptor is implemented by this documentation commit. H2 must implement and test the bounded synthetic admission mechanism; DATA-R export remains unavailable until independently provisioned and verified. That is implementation sequencing, not an unresolved choice of authorization policy.

## 7. Document-side metadata and explicit public policy

Normative policy: **EXPLICIT_PUBLIC_ONLY**. Empty/missing lecturer ID or empty scope list never implies public. Application topics described as open/approved are discoverable only for roles admitted by Academic Core; OPEN is not proof of anonymous/global publication.

Each research document requires authorization_scope as an object with exactly:

| Field | Type and domain | Rule |
| --- | --- | --- |
| visibility | PUBLIC or SCOPED | Mandatory, case-sensitive enum selected by trusted issuer |
| allowed_scopes | canonical token list | PUBLIC requires []; SCOPED requires at least one valid scope token |

PUBLIC requires an explicit publication decision in the admitted issuer metadata and context.public_access=true, and still requires document membership in the query's eligible_doc_ids. Thus public grant is public within this authorized research snapshot, not an anonymous web-access policy. SCOPED requires an intersection of document and context scopes plus exact eligibility. Unknown visibility or malformed/inconsistent document metadata causes bounded input rejection before any ranking/embedding; never downgrade it to public.

The original corpus's authorization_scope.lecturer_pseudo_id is a legacy representation. Neither PRIVATE nor OPEN is a valid AUTHZ-1 visibility token. Migration must explicitly preserve the reviewed fixture's existing grants by mapping **all three existing fixture documents to SCOPED**, with singleton L1/L1/L2 respectively, and public_access=false for its existing queries. This preserves the old fixture's scoped rankings; it does not reclassify OPEN documents as globally public. New PUBLIC fixtures must be separately approved. Empty lecturer-scope legacy documents are rejected until explicitly reclassified by an issuer; no automatic public migration is permitted.

No dataset content is changed here. H2 must update fixture/schema hashes, grant snapshots, admission descriptors and direct-call tests together, in its explicitly authorized scope, with an old/new behavior ledger. The former actor-free test inputs are intentionally invalid under AUTHZ-1 until supplied complete approved context.

## 8. Exact fail-closed decision matrix

All ACCEPT rows assume every other field, trusted envelope and corpus binding is valid. VALID_EMPTY_RESULT means valid context plus an empty authorized candidate set, not validation failure. REJECT means bounded AUTHORIZATION_CONTEXT_INVALID, no candidate construction/BM25/embedding/hybrid/result manifest and nonzero process exit. Invalid document metadata may use DATASET_AUTHORIZATION_INVALID with the same execution boundary.

| Case | Decision |
| --- | --- |
| Missing context | REJECT |
| Context null | REJECT |
| Context {} | REJECT |
| Context [] | REJECT |
| Wrong context type, including empty string | REJECT |
| Missing/wrong schema_version | REJECT |
| Missing/empty actor_pseudo_id | REJECT |
| Malformed actor ID | REJECT |
| Well-formed actor absent from trusted query record | REJECT |
| actor_role omitted | ACCEPT; no default role |
| Unknown actor_role or unsupported actor_type key | REJECT |
| Missing allowed_scopes | REJECT |
| Wrong scope container/element type | REJECT |
| Invalid scope syntax, empty token or wildcard | REJECT |
| Duplicate or unsorted scopes | REJECT |
| Empty allowed_scopes and public_access=false | VALID_EMPTY_RESULT |
| Empty allowed_scopes and public_access=true, public eligible docs present | ACCEPT; only those PUBLIC docs |
| Valid trusted nonmatching scope and no public eligible docs | VALID_EMPTY_RESULT |
| Well-formed scope added by caller but absent from trusted record | REJECT |
| Explicit trusted public_access=true | ACCEPT; PUBLIC plus exact eligibility only |
| Missing public_access or value not boolean | REJECT |
| public_access=false and otherwise valid scoped grants | ACCEPT; PUBLIC documents excluded |
| Missing/unknown grant_source | REJECT |
| Known grant_source string without independent admission | REJECT |
| Missing/unknown snapshot_id, bad digest or query/actor binding | REJECT |
| Unknown-only or unsupported additional context keys | REJECT |
| Valid grant with no matching eligible document | VALID_EMPTY_RESULT |
| Missing/unknown document visibility | REJECT |
| Empty SCOPED document scope or nonempty PUBLIC document scope | REJECT |
| Legacy empty document lecturer scope without AUTHZ-1 metadata | REJECT |
| PUBLIC document with public_access=false | ACCEPT valid request; document excluded |
| SCOPED document with no scope intersection | ACCEPT valid request; document excluded |

An empty explicit grant still carries all required actor/version/provenance fields; it is not equivalent to {}. Invalid context anywhere in a batch aborts the batch before ranking any query; preflight every query/document/envelope first. No successful partial manifest is allowed for a rejected batch.

## 9. Canonical predicate and execution order (specification, not implementation)

```text
validate_dataset_structure_and_integrity()
admission = load_independently_trusted_descriptor()
envelope = verify_snapshot_bytes_and_artifact_bindings(admission)
validate_all_queries_and_all_document_metadata(envelope)
# Finish batch preflight before constructing any query candidate set.

for query in queries:
    context, eligible_ids = resolve_exact_bound_record(envelope, query)
    candidates = [doc for doc in corpus if isDocumentAuthorized(doc, context, eligible_ids)]
    # Empty candidates is a successful empty ranking; no provider call needed.
    ranked = retrieve_and_rank(query.text, candidates)
    metrics = evaluate(ranked, qrels_for_query)  # separate downstream phase

isDocumentAuthorized(doc, context, eligible_ids):
    # Inputs were validated; malformed input cannot reach this predicate.
    if doc.doc_id not in eligible_ids: return false
    if doc.authorization_scope.visibility == PUBLIC:
        return context.public_access == true
    if doc.authorization_scope.visibility == SCOPED:
        return intersects_exact_case_sensitive(
            doc.authorization_scope.allowed_scopes,
            context.allowed_scopes)
    return false
```

Ranker API/direct calls must use the same admitted context boundary as CLI; no alternate path may bypass validation. Core grant computation stays in the issuer. No qrels, relevance score, BM25 term, embedding similarity, mode, alpha or document ranking controls grants. Reject before touching providers; instrument invalid cases to establish zero embedding calls and zero ranker calls during H2 tests.

## 10. Minimal context examples

These are documentation examples, not trusted fixtures. They become admissible only when exactly bound to an independently approved snapshot/query record.

```json
{
  "schema_version": "AUTHZ-1",
  "snapshot_id": "fixture-authz-1",
  "actor_pseudo_id": "S1",
  "allowed_scopes": ["L1", "L2"],
  "public_access": false,
  "grant_source": "AUTHORIZED_FIXTURE"
}
```

Valid explicit empty grant:

```json
{
  "schema_version": "AUTHZ-1",
  "snapshot_id": "fixture-authz-1",
  "actor_pseudo_id": "S2",
  "allowed_scopes": [],
  "public_access": false,
  "grant_source": "AUTHORIZED_FIXTURE"
}
```

Optional actor_role is audit-only and cannot turn either example into a broader grant.

## 11. Privacy and DATA-R mapping

Use stable project-scoped pseudonyms for actors and documents; keep the reidentification mapping in controlled application/security custody, outside the research dataset. No names, email, student IDs, personal profile, login credential or full transcript is required by AUTHZ-1. Syntax cannot prove that a chosen pseudonym lacks PII; issuer review/deidentification is still required. Avoid echoing invalid payloads in errors.

Future DATA-R export flow:

1. Application authenticates the actor and resolves actual topic candidates through the authoritative source and filters at a frozen source/data revision. Record denials and empty sets explicitly. Do not invent enterprise tenant mapping or faculty/program restrictions absent from source.
2. Map only approved eligible candidate IDs to corpus pseudonyms, freeze complete per-query eligibility, and assign issuer-defined scope memberships that cannot admit any record outside that set. Optional role/filter provenance is audit evidence, not runner RBAC.
3. Freeze query_id, query-text hash, actor pseudonym, full AUTHZ-1 context, candidate visibility and grant envelope. Release only minimized authorized content under research approval; authorization alone is not consent or an external-AI privacy approval.
4. Admit envelope/corpus/query hashes through separate controlled run configuration. Freeze evaluation qrels independently after authorization metadata; annotation labels never change grants.
5. Reject unsupported/missing export mappings rather than substituting actor/user IDs for tenant IDs. Real-data mode remains unavailable until the current synthetic-only runner gate and DATA-R safeguards are separately authorized and implemented.

## 12. Future certification claims and implementation checklist

Allowed after execution evidence: “Retrieval operates only over documents admitted by the independently validated authorization snapshot.” Zero leakage can be claimed against the trusted exact eligibility plus visibility predicate, not merely a corpus already filtered by the same unvalidated function.

Not automatically allowed: runner authenticates users; issuer chose correct institutional permissions; hashes are signatures; topic OPEN means world-public; public access bypasses academic eligibility; synthetic fixtures prove DATA-R authorization; semantic/hybrid effectiveness measured; Gemini enabled; production ready; successor authority granted.

H2 must implement and test required-key/object validation, duplicate-key rejection, trust descriptor admission and query/actor/artifact binding, all scope/public/document rules, preflight-before-any-ranking order, explicit empty grants/results, negative role/scope/provenance tests, batch failure and API/CLI parity. Migrate only authorized runner fixtures/tests. Preserve qrels isolation, BM25/E5/hybrid contracts, certified AI and Trust bytes, schema and governance. Execute exact prior {} negative case and fresh bounded baseline, then request independent runner F2. This document alone cannot label H2 READY or F2 PASS.

## 13. Open implementation work and decision closure

Unresolved operator policy decisions: **NONE for AUTHZ-1**. All six required context fields, optional role, identity binding, issuer trust, opaque scopes, empty grants, public visibility, exact eligibility ceiling, error order, privacy and migration rules are decided here within G0's policy mandate.

Open implementation work: synthetic descriptor/envelope generation and validation, runner/fixture/test remediation, independent F2, later controlled DATA-R exporter and admission tooling. These are explicitly absent at the audited source, not hidden assumptions or completed runtime features. If implementation reveals a genuine business-policy conflict, stop and report; do not change AUTHZ-1 or Academic Core silently.

Decision: **RUNNER_AUTHZ_G0 = PASS (documentation contract only)**. NEXT: EXP-RUNNER-AUTH-H2. STOP; do not remediate source or activate Gemini in G0.
