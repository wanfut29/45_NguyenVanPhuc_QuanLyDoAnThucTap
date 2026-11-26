# GRADING FORMULA TRACE — COMPLETE-02

Scope: active academic-assessment product routes at base `1b9971b330c3e92411374eb0a255c79f5b524428`. Supplied draft DOCX is the operator-selected project rule, not proof of official enactment.

## Selected authority

Article 9: thesis final = 0.3 TP1 + 0.1 TP2 + 0.6 TP3. TP3 is the arithmetic mean of all four professional evaluations (supervisor, chair, secretary, examiner). Internship final = 0.3 TP1 + 0.1 TP2 + 0.6 TP4; TP4 is mean of supervisor and independent examiner. Missing evaluation is not zero; real zero is valid. Scale 0–10 finite, final rounded once to one decimal. Article 14 applies 25% or 50% reduction before this rounding, or documented failure = 0. No extra member weighting.

Panel consists of three assigned members, independent of supervisor. Spread >2 requires approved discrepancy record. Approved TP1/TP2 at least three days before evaluation. Release gate for mapped period waits for all its declared active defense records and approved minutes. Article 10 requires faculty approval; Dean records documentary reference, not a fabricated faculty-chair signature.

**Pass/fail threshold:** 5 in existing project result exports is CURRENT_PROJECT_RULE, not proven by supplied Article9. SOURCE_REGULATION_REQUIRED for certification of that threshold; not altered here.

## Calculation inventory

| Location | Formula / behavior | Rounding | Weight | Source | Status |
|---|---|---|---|---|---|
| modules/Evaluation/Domain/RegulationAssessmentPolicy.php::calculate/finalScore | all required assessor records → professional mean → .3 TP1+.1 TP2+.6 professional, documented penalty | one decimal once after penalty | Article9 | selected regulation DOCX Articles9/14 | ACTIVE AUTHORITY |
| Application/AcademicAssessmentWorkflow.php | consumes calculate; finalization calls finalScore for confirmed penalty, persists grades + FINAL_RESULT | domain only | domain only | same | ACTIVE, no independent formula |
| Infrastructure/SqlGradeRepository.php::save | persists domain score and finalized state | none | none | application result | ACTIVE, no SQL arithmetic |
| Application/AssessmentDocumentQuery.php | reads frozen result, checks final record and persisted grade consistency | display only | none | FINAL_RESULT + grades | ACTIVE |
| Presentation/views/assessment_document_v2.php and source_assessor_forms_v1.php | display result/components, private evaluator score; no final calculation | display one decimal | none | frozen document instance | ACTIVE; official rubric allocations remain unavailable |
| lecturer/save_grading.php / grading_form.php | delegate to workflow; client saves text and version IDs | none | none | application | ACTIVE; JS never computes final score |
| services/ExcelService.php; admin/export_results.php | consume finalized grade, unfinalized → NOT_FINALIZED; existing pass classification threshold5 | display only | none | persisted final grade | ACTIVE; threshold is project rule |
| Domain/ScoreCalculationRule.php | older TP formulas, averages >0 values, alternate enterprise weighting | legacy one decimal | historical .1/.1/.8 or enterprise .2/.1/.1/.6 | former project formula / conflicting appendix | LEGACY ISOLATED; product RecordGrade bridge disabled |
| Domain/GradeRecord.php::updateScores; Application/RecordGrade.php | call legacy ScoreCalculationRule | legacy | legacy | same | historical unit/domain implementation; not authorized product grading entry |
| services/DocumentGeneratorService.php legacy council output | disabled for incomplete source mapping | not active | not active | supplied appendix | No score authority; replaced only by explicitly selected source projection where supported |
| supplied appendix DOCX BM2.5 | .1TP2+.1TP3+.8TP4 or .2enterprise+.1+.1+.6 | conflicting source | conflicting source | draft appendix | SOURCE_CONFLICT: BM2.5 template available, authoritative grading reconciliation required |
| tests/test_regulation_assessment.php; test_council_document_complete.php; test_evaluation_module.php | Article9 positive/negative tests; old ScoreCalculationRule unit tests explicitly exercise historical class only | assert domain result | no test authority | above | ENGINEERING EVIDENCE |

Paths in table are relative to `src/` except supplied DOCX and this report. Local disposable DB has no trigger/procedure that recalculates final grades. Enterprise evaluation's mean of its own criteria is not the final academic-result formula and is untouched. No Excel/PDF/JS independent final-score formula is activated.

## Source boundary

Original regulation and appendix DOCX are unchanged. Source assessor projections preserve numbered sections, labels and signature areas; blank faculty-provided rubric detail/max points are intentional. No invented per-criterion weights. APPROVAL_RECORD identifies authenticated approval, not cryptographic signature. Internal version2 output does not claim to be the conflicting official BM2.5.


## COUNCIL-BM25-RECONCILE-03

`Domain/Bm25SourceContract.php`: bounded source-supported narrative validation and source-status extension point only, no arithmetic. `Presentation/views/bm25_source_v1.php`: exact legacy formulas/weights as SOURCE_TEXT_ONLY, never calls them as calculation. Static research criteria and merged max10/5 are source transcriptions; missing faculty detailed rubric remains NOT_CONFIGURED_BY_FACULTY. `Application/AcademicAssessmentWorkflow.php`: existing MINUTES_DRAFT/MINUTES carry versioned `bm25_fields`; Article9 policy file unchanged. `AssessmentDocumentQuery`: authorized MINUTES/MINUTES_DRAFT form=BM25; official source result blank; final locked result only displayed separately as SYSTEM FINAL RESULT — ARTICLE9. Existing PDF/Excel/JS never compute legacy final result. TP4 is not aliased to Article9 Professional. BM25_OFFICIAL_READY=NO.
