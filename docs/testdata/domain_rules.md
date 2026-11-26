# TD01 domain rules and checks

Queries are executed against generated data by tools/testdata/run.py; this file records rules, not proof of execution. Every output includes file:line references.

| Rule | Source | Affected tables |
|---|---|---|
| Registration student role; topic/lecturer ownership | src/modules/Registration/Domain/Registration.php:15 | users,topics,registrations |
| Approved topic capacity | src/modules/Registration/Application/ApproveRegistration.php:1 | topics,registrations |
| Active supervisor quota | src/student/topics.php:149 | users,registrations |
| Weekly range 1..15 and pair uniqueness | src/modules/Submission/Domain/WeeklyReport.php:52 | weekly_reports |
| Score bounds 0..10 / actual production calculator | src/modules/Evaluation/Domain/ScoreCalculationRule.php:26 | grades |
| Thesis eligibility GPA2.8/conduct80 | src/services/EligibilityChecker.php:36 | users,registrations |
| Finalization by active synthetic Dean | src/modules/Evaluation/Application/FinalizeGrade.php:43 | users,grades,registrations |
| Reserved email, synthetic identifiers, no fake vectors | tools/testdata/generator.py:1 | users,topics,submissions |

Complete executable SQL is stored in INVARIANTS in run.py and in generated invariants.csv. All 57 FK constraints get actual orphan queries. Additional reports validate coverage, four profile edge cases, scaled minimum rows and finalization of historical records. No implied user_id=enterprise.id relationship is generated or relied on.

Tier B: users (production PasswordHasher outputs), grades (production calculator and Core finalization), audit_logs (actual AuditService). Other non-Tier-C tables are direct deterministic fixtures, with no official real-world certification claim.
