# COUNCIL-BM25-RECONCILE-03 — implementation report

Result: structure implementation complete; official scoring readiness remains PARTIAL because source authority is unresolved.

## Baseline and boundaries

The current integration/smart-thesis-final tip was resolved before editing: `97b7987e877de1abc4d47521cf8ef1be466ffe0f`, initially clean. Ancestry from `smart-thesis-integration-2026-10` was verified. Worktree: `/home/ducph/Projects/Smart-Thesis-final-integration`. Commit identities are recorded in the final response and outside-repository `git-closure.json` to avoid self-referential hashes.

The dirty main checkout was preserved (NUL-delimited status byte comparison). No schema, migrations, AI/provider/scoring, Trust, research runner, DATA-R, source DOCX or operational dataset was changed. Verification used owned disposable SQL fixtures only. External requests: 0. No deployment, tag movement or push.

## Exact source and authority

User-selected draft regulation SHA256: `48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35`.
Appendix SHA256: `f33fe38aad93d0be8894e3a03cb71adddd93b5314086ac24b952ff8c9d3d9337`.
Both original DOCX files remain unchanged. Appendix XML paragraphs 897–1035 define BM2.5. Paragraphs 1017/1019 carry the alternative source formulas. Source labels, ordering, component table, narrative blocks, headers and signature areas were transcribed; the source research table's merged maxima 10 (rows 1–4) and 5 (rows 5–8) remain source text, not invented faculty allocation.

Selected Article 9 remains the single application-domain authority: `0.3 TP1 + 0.1 TP2 + 0.6 Professional`. The appendix retains `0.1 TP2 + 0.1 TP3 + 0.8 TP4` and its enterprise alternative as literal source text. Neither is calculated by BM2.5. TP4 is not aliased to Professional. RegulationAssessmentPolicy.php is byte-identical to the resolved base.

## Product behavior

The existing grading route supports the eight source-backed narrative fields: decision_read, presentation_duration, review_comments, discussion, deliberation, resolution, corrections and closing_time. Unknown keys, score/rubric injection, invalid types, oversized content and unsupported resolution values are rejected. Existing authorization, CSRF, version/CAS, draft autosave, approval and finalized locks remain in effect. No new API is introduced.

MINUTES_DRAFT and MINUTES use the existing JSON assessment ledger. Each new BM2.5 snapshot pins template version/hash and source appendix provenance. Historical records lacking the BM2.5 pin fail closed for this new projection; their existing document views are retained. Live profile edits cannot alter a frozen document. BM2.5 renders through the existing authorized document route for view, print and PDF.

All unresolved component scores, official grade and letter remain blank/read-only with SOURCE_CONFLICT. A separately labeled **SYSTEM FINAL RESULT — ARTICLE 9** shows only the existing finalized and locked result. No JavaScript/export/independent legacy final-score calculation was added.

Faculty rubric/allocation remain NOT_CONFIGURED_BY_FACULTY. Bm25SourceContract.sourceStatus() is a bounded future configuration extension point; no rubric rows or schema were invented. Missing attendance/identities remain blank. Approval semantics remain APPROVAL_RECORD; no digital signature, signature image, faculty-chair identity or faculty approval identity is fabricated.

## Fresh verification

Evidence root: `/home/ducph/Projects/evidence_COUNCIL_BM25_RECONCILE_03`.

| Verification | Actual result | Evidence |
|---|---|---|
| BM2.5 SQL/HTTP suite including inherited council checks | 154/154 PASS (88 inherited + 66 BM2.5) | test_bm25_reconcile.php.final.log |
| Existing council completion suite | 88/88 PASS | test_council_document_complete.php.final.log |
| Existing council flow suite | 68/68 PASS | test_council_document_flow.php.final.log |
| XSS output suite | 41/41 PASS | test_p1_xss_output.php.final.log |
| Mandatory repository runner | 37/37 PASS; 0 failed/blocked/skipped | run_all.final.log |
| Optional repository runner | 11 PASS, 3 FAIL, 2 BLOCKED out of 16; 0 skipped | run_all.final.log |
| Changed/new PHP syntax | 10/10 PASS | php-lint.final.log |
| Offline browser UI/autosave/mobile | 9/9 PASS | exports-final/bm25-ui.json |
| Fresh PDF outputs | 2 PDFs / 14 pages, visually inspected | exports-final/pdf-validation.json |

Optional failures remain test_m82_intelligence_boundaries.php, test_m84_recommendation_constraints.php and test_m84_empirical.php; Qdrant blocks remain test_m8_qdrant_e2.php and test_m82_qdrant_integration.php. These are not counted as passes or repaired in this bounded task.

The browser check used OFFLINE_BROWSER_MOCKED_TRANSPORT_SEPARATE_SQL_HTTP_SUITE; it proves browser behavior with intercepted transport, not live browser-to-server end-to-end execution. Real disposable SQL/HTTP authorization and persistence are covered separately. Tests cover source structure/order, Vietnamese, long text, PDF, escaped XSS, authorization, cross-record isolation, CAS/finalized locks, rejected invented rubric values, blank legacy result, explicit formula conflict and unchanged Article 9 output.

Earlier failed runs are retained: the static XSS oracle required directly traceable encoding for three identity fields; production output encoding was made explicit without weakening the oracle. The mobile fieldset overflow was fixed locally. During verification the two owned test containers stopped; only those existing containers were restarted, and readiness was checked using an explicit success sentinel before final reruns. No volumes or database were recreated.

## Final classification

BM25_TEMPLATE: AVAILABLE
BM25_STRUCTURE_IMPLEMENTED: YES
BM25_VIEW: PASS
BM25_PRINT: PASS
BM25_PDF: PASS
BM25_FORMULA_CONFLICT: YES
ARTICLE9_PRODUCT_AUTHORITY: YES
FACULTY_RUBRIC: NOT_PROVIDED
FACULTY_SCORE_ALLOCATION: NOT_PROVIDED
UNSUPPORTED_RUBRIC_VALUES_INVENTED: NO
LEGACY_10_10_80_USED_AS_OFFICIAL_FINAL_SCORE: NO
BM25_OFFICIAL_READY: NO

Remaining source blockers:

- Authoritative reconciliation of BM2.5 versus Article 9.
- Faculty-defined detailed rubric.
- Faculty-defined score allocation.

STOP.
