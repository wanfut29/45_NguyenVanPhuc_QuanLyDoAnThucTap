> BM25-03 successor correction: BM2.5 TEMPLATE/STRUCTURE AVAILABLE. It must not be classified SOURCE_TEMPLATE_REQUIRED. Existing template grading semantics are SOURCE_CONFLICT; faculty rubric/allocation NOT_PROVIDED. Structure is now implemented; current status/evidence in BM25_RECONCILE_03_REPORT.md. Historical COMPLETE-02 test results below remain their original evidence, not current-run certification.

# COUNCIL-DOCUMENT-COMPLETE-02 — execution report

**Result: PARTIAL.** Authorized technical gaps repaired and verified; complete official council forms/operational use cannot be claimed while source rubric, faculty approval mapping and BM2.5 formula conflict remain unresolved.

Starting branch: `integration/smart-thesis-final`.
Starting HEAD: `1b9971b330c3e92411374eb0a255c79f5b524428` (exact, initially clean).
Worktree: `/home/ducph/Projects/Smart-Thesis-final-integration`.
Production implementation commit: `a95a0218bef17bc3436c949a77e04f19edc1ea0b`.
Test commit: `77a79ddda72e0e59b84f74df4070577b18c59de6`.
Final commit identity: final response and outside-repository evidence `git-closure.json` (avoids embedding a self-referential commit SHA).
Evidence: `/home/ducph/Projects/evidence_COUNCIL_DOCUMENT_COMPLETE_02`.

## Authority and source

User-selected regulation: `src/Quy định thực hiện ĐA-KL-TT_lấy ý kiến (1).docx`, SHA256 `48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35`.
Appendix: `src/biểu mẫu đính kèm quy định thực hiện ĐA,KLTN,TTTNKNKN (1).docx`, SHA256 `f33fe38aad93d0be8894e3a03cb71adddd93b5314086ac24b952ff8c9d3d9337`.
DOCX text extracted read-only including mathematical XML; originals unchanged. Draft label preserved; no assertion of enactment. Other-institution minutes never substitute CTUT authority.

Selected Article9 `.3 TP1 + .1 TP2 + .6 professional`; professional is mean of four thesis evaluators, or two internship evaluators. Article14 penalty precedes single final rounding. See GRADING_FORMULA_TRACE.md for active/historical code, tests, SQL, Excel, JavaScript and conflicting appendix. One active application-domain calculation; no export/client independent final-score calculation. Historical ScoreCalculationRule remains isolated; its unit tests do not establish current product authority.

Scale finite0..10; final one decimal; missing differs from real zero; three independent council members plus supervisor; discrepancy spread>2 needs approval. TP1/TP2 approved at least3days earlier. Publication waits for all declared active defenses of mapped period and approved minutes. Existing export pass threshold5 is a PROJECT_RULE, not established by supplied Article9: SOURCE_REGULATION_REQUIRED to certify pass/fail labeling. No invented threshold change.

BM2.5 appendix retains an older incompatible formula. Internal version2 minutes are explicitly internal, never claimed to be official BM2.5. Faculty approval record stores actual Dean documentary attestation; it does not identify Dean as faculty-council chair or forge that person's signature.

## Proven period gap and minimum migration

Original canonical schema had registration_rounds with semester/year, but no FK-backed registration/council/defense relation to round. Existing generic councils table was not that missing authority. Date/current semester/latest order cannot supply it.

Migration `database/migrations/20261007_02_defense_academic_period.up.sql` adds ONLY:

- `topic_offerings(topic_id, round_id)` composite key and FKs, allows repeated topic in multiple rounds;
- nullable `registrations.round_id` and composite offering FK;
- nullable `defense_councils.round_id` FK;
- nullable `defenses.round_id`, composite FKs to registration and council period, indexes/unique supporting keys.

This is an authorized academic-period overlay, not a rewritten canonical schema or a period subsystem. Registration/result identity remains academic Core. Minimum new table: topic_offerings. No second ledger, unlock table or English-title field.

**Existing data strategy:** every old nullable relationship remains NULL/UNMAPPED. No automatic backfill. A live authorized Dean uses bind_period with documentary reason after reviewing enrollment/offering/council schedule. Transaction locks registration/council and refuses cross-period rows, changed period, finalized/completed case. Existing unbound students in the same council must each receive explicit binding; publication remains unavailable until all declared rows agree. Grade/result documents freeze round metadata. Binding adapter resides in Defense infrastructure, so Evaluation does not write Defense scheduling directly.

**UP/DOWN/UP:** exercised only on disposable domain_capability_fixture; migration-up-down.log records outcomes and legacy-row preservation. Do not run DOWN on populated operational period bindings without backup/review: it removes new relationship metadata. No operational DB migration/deployment performed here.

## Document/product changes

Existing product path: assigned lecturer/secretary → grading_form/save_grading → AcademicAssessmentWorkflow → existing academic_assessment_records → approved minutes/faculty reference → finalize/persist/lock → assessment_document HTML/PDF and finalized-only Excel.

Draft uses existing ledger kind MINUTES_DRAFT with content.lifecycle=DRAFT. Authorized secretary only, CSRF, registration lock and expected_draft_id compare-and-swap. Empty draft allowed, bounded text20kbytes. Submitted minutes must reference current draft; finalized/server-locked case rejects autosave. One-second client debounce, serialized pending save, error status, conflict stops autosave, no silent overwrite. New browser checks use intercepted transport; separate real authenticated local HTTP/SQL suite verifies actual application.

Template and instance separate: archived internal template1 unchanged, new internal template2 fixed file hash/identifier/effective date/status/field definition; appendix source-assessor template1 has source DOCX SHA and definition SHA. Institutional created/approved template identity NULL because not supported; PROJECT_INTERNAL/source draft is explicit. Instances pin version/hashes and freeze metadata, VI title, people, assigned roles, schedule, period, component scores and approval names. New finalized document unaffected by later profile edits. Historical documents without snapshot are labeled live fallback; no fabricated retrospective freeze.

Source projections implemented for BM2.2/BM2.3a/BM2.3b/BM2.4: source names/numbered narrative sections/questions/header/signature areas, own authenticated assessor records, mapped period, HTML/PDF; unsupported faculty/major/cohort/rubric cells blank. Faculty allocation/detail is SOURCE_DOCUMENT_REQUIRED. Total private professional score shown without manufacturing criterion distribution. BM2.3b implemented but not a new positive internship HTTP/PDF certification in this task; existing internship workflow tests remain protected.

BM2.1 legacy output remains fail-closed because authoritative source header/approval/field mapping is incomplete; stale "schema has no relation" explanation replaced. BM1.3 faculty-council list remains unimplemented: a defense council cannot be substituted for faculty governance. No fabricated formal output.

## Unlock and audit

Normal lecturer request: actual assigned identity, nonempty reason, current versioned FINAL_RESULT and minutes IDs, previous grade state. Approval: live Dean or existing academic-admin role (baseline grant preserved), exact current request ID, nonempty approval reason, current final link; IT admin/spoofed role rejected. Existing ledger stores request/approval with actor/time/version/hash; audit_logs written in same transaction, never swallowed.

Legacy request_unlock/approve_unlock/admin queue now use that service/ledger; no phantom unlock_requests table. Student appeal approval was a direct bypass of this audit sequence: ResolveGradeAppeal now verifies live role, requires reason, captures actual original student appeal/reason/time, appends same request/approval/audit in its existing transaction before grade unlock. Failed audit rolls back appeal and state change. Grade correction appends evaluator/minutes revisions; re-finalization requires new approved minutes and faculty reference after unlock cutoff, and stores unlock approval link. Initial lock, request, approval, edit ledger and re-finalization are traceable.

No anonymous parameter state-switch. No cryptographic signature, Merkle proof or blockchain anchor for minutes: APPROVAL_RECORD and content hash only. Completed academic records remain locked.

## Form inventory and source decisions (historical COMPLETE-02 results)

Same18 audit groups:14 required (including conditional discrepancy);2 optional,1 unknown,1 legacy. READY4 internal forms, PARTIAL10, NOT_IMPLEMENTED2, SOURCE_TEMPLATE_REQUIRED2 in the historical count; corrected BM25-03 classification is PARTIAL for F15, SOURCE_TEMPLATE_REQUIRED applies only F12. FORM_INVENTORY.md current addendum gives each requirement/status; old audit preserved as historical snapshot, not current evidence. Field mapping CSV updated for new frozen instances.

Whole-session minutes: SOURCE_TEMPLATE_REQUIRED. No supplied CTUT structure/explicit whole-session requirement identified; no invented rollcall/quorum/events/approval instance. DEF08 is NOT_RUN, never counted pass.

Standalone final-result decision: NOT_REQUIRED by supplied Articles9/10; source requires released results and faculty approval, not a distinct decision template. Faculty-approved official result list still partial; this classification does not remove its requirement.

English title NOT_SUPPORTED and not required by supplied forms. No fabricated translation. DOCX output NOT_IMPLEMENTED because not required; HTML/PDF suffice for supported internal workflow.

## Test/data evidence (fresh)

| Check | Result | Evidence / limits |
|---|---|---|
| Existing council suite |68/68 PASS|test_council_document_flow.php.final2.log|
| New SQL/authenticated HTTP suite |88/88 PASS|test_council_document_complete.php.final2.log|
| Hero defense assertions (two suites) |12/12 PASS|7existing+5new assertions, not all nine operator hero cases|
| Cross-actor assertions |45/45 PASS|AUTH+ACTOR, 25existing+20new; login/negative cases not double-counted|
| Export assertions |26/26 PASS|21existing+5new, HTML/PDF/XLSX/fail-closed export expectations|
| XSS oracle |41/41 PASS|test_p1_xss_output.php.final2.log|
| Offline browser autosave |6/6 PASS|exports/autosave-ui.json; mocked transport, no external request|
| Evaluation module |138/138 PASS|fresh run_all.final2.log; live-role appeal and audited reopening|
| Mandatory regression |37/37 PASS;0skip/0blocked|run_all.final2.log, canonical Compose evidence supplied|
| Optional baseline |11PASS,3FAIL,2BLOCKED outof16|not counted as pass; same known AI/Qdrant lanes unchanged|
| PHP lint |30files PASS|php-lint.log; final changed appeal/admin files rechecked in closure log|
| Migration |UP/DOWN/UP PASS|migration-up-down.log; disposable DB only|
| PDF render/visual QA |5PDFs,12pages PASS|final0/1 three pages each; BM22three, BM23Atwo, BM24one; all A4, VI/long text, no active JS, all pages inspected|

Optional failures remain `test_m82_intelligence_boundaries.php`, `test_m84_recommendation_constraints.php`, `test_m84_empirical.php`; blocked Qdrant `test_m8_qdrant_e2.php`, `test_m82_qdrant_integration.php`. No claims they passed or effectiveness changed.

Owned fixtures use synthetic two-student council, explicit two rounds, long VI title/comments, all assigned role actors, partial evaluators, draft/stale edits, approved result, rejected cross-period links, cross-student/private document isolation, profile edit after snapshot, unlock/re-finalize. Academic test schedule/TPapproval dates fixed. Generated DB IDs/session credentials are ephemeral, so this is reproducible engineering scenario logic, **not** certified deterministic operational dataset content.

DEF01/02/03/04/05/06/07/09 covered across existing+new fixtures; DEF08 not representable without source. Operational dataset extension I = NOT_RUN because mandatory source/field capabilities not ready. Existing operational/demo accounts, grades, credentials unchanged. Data PASS below means supported READY internal engineering fixtures, not full official faculty dataset.

## Final structured disposition

COUNCIL_DOCUMENT_COMPLETE_02: PARTIAL
Academic period: PASS (new authorized mapping; historical UNMAPPED remains explicit)
Grading rule: PASS for selected Article9 active application; SOURCE_REGULATION_REQUIRED for conflicting official BM25/unsupported pass-threshold certification.
Single authoritative score calculation: YES for active product academic flow.
Excel independent final-score calculation: NO.
Forms discovered18; mandatory14; READY4; PARTIAL10; NOT_IMPLEMENTED2; SOURCE_TEMPLATE_REQUIRED2 in the historical count; corrected BM25-03 classification is PARTIAL for F15, SOURCE_TEMPLATE_REQUIRED applies only F12.
Whole-session minutes: SOURCE_TEMPLATE_REQUIRED. Final result decision: NOT_REQUIRED.
Draft/Autosave/Document revision/Template versioning/Finalization snapshot/Server-side lock/Unlock audit: PASS within stated internal-template boundaries.
HTML print/PDF/Excel/Vietnamese/Long content: PASS. DOCX: NOT_IMPLEMENTED.
Fixture Student/TopicVI/Supervisor/Academicperiod/Council/Scores/Conclusion/Approvalidentity: PASS; TopicEN: NOT_SUPPORTED.
StoredXSS/CouncilIDOR/StudentIDOR/Unauthorizedscore/Unauthorizedminutes: PASS; Finalizedmutation: DENIED.
Council targeted156/156 (68+88); Hero12/12 assertions; Cross-actor45/45; Export26/26; Mandatory37/37.
Defense council form flow complete: NO. Ready for live defense operation: PARTIAL. Ready for demo: YES for supported internal workflow only.
Schema changed: YES academic-period only. AI changed: NO. Trust changed: NO. Production Ready: NO.
Remaining blocker: SOURCE_TEMPLATE_REQUIRED + SOURCE_REGULATION_REQUIRED; faculty rubric and institutional approval/field mapping; operational dataset remains deferred.

## Preservation and next operator input

Main dirty checkout status byte-identical to saved preflight. AI/provider/scoring, Trust/TR02/blockchain, DATA-R, historical research runner, canonical schema and authority registry unchanged. No external requests, no real student data, no production deployment/push/tag move. Local synthetic fixture cleanup only.

To complete official use, supply faculty-approved rubric criteria/allocations, corrected BM2.5 consistent with selected Article9, explicit pass threshold authority, and institutional roster/result-approval field/identity source. For whole-session document, confirm whether required and supply actual template; do not create a new general security/architecture lane. Operational fixture extension can follow those capability gates.
