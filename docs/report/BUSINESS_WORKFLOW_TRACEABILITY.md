# BUSINESS_WORKFLOW_TRACEABILITY

| Workflow | Name | Actors | Authoritative tables | UCs | Evidence/limit |
| --- | --- | --- | --- | --- | --- |
| WF01 | Academic Setup | Administrator/Dean | registration_rounds; system_settings; users | UC-ACA-* | Historical Core tests; EV-SRC-HEAD |
| WF02 | Topic Lifecycle | Lecturer/Student/Dean | topics; topic_*_requests | UC-TOP-* | Topics tests; EV-SRC-HEAD |
| WF03 | Registration & Allocation | Student/Lecturer/Admin/Dean | registrations; preferences; cancel_requests | UC-REG-* | Allocation property tests are synthetic E2 |
| WF04 | Progress & Submission | Student/Lecturer/Admin | weekly_reports; submissions; documents | UC-SUB-* | Historical lifecycle tests |
| WF05 | Defense & Scheduling | Admin/Dean/Lecturer/Student | councils; defense_* | UC-DEF-* | Historical defense tests |
| WF06 | Evaluation & Appeal | Lecturer/Dean/Student | grades; grade_appeals; reviews | UC-EVA-* | Historical evaluation tests |
| WF07 | Enterprise/Internship | Enterprise/Student/Admin | enterprise_*; internship_placements; introduction_letters | UC-ENT-* | Historical internship E2E |

WF03 represents preview/draft as non-authoritative computation and only the committed registration rows as authoritative. Source review did not establish a universal stability theorem; manual override and fixed assignments must be treated as explicit constraints/confounders.
