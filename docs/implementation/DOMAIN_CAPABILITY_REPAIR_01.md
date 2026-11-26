# DOMAIN-CAPABILITY-REPAIR-01 implementation boundary

Base: aac5db7a1c4c66d42987c2fdcb65045bdf5427f6.

Current tables: users, enterprises, enterprise_topics, topic_applications, enterprise_internships, enterprise_weekly_reports, enterprise_evaluations, internship_placements, registrations, grades, submissions, tsa_records. No authoritative enterprise membership or persisted E-Profile issuance version exists.

Current routes: enterprise/profile.php, applications.php, evaluate.php, print-evaluation.php, intern-logbooks.php; student/logbook.php, internship-final-submission.php, e-profile.php; academic grading via EvaluationBridge. EnterpriseResourceAuthorization and AiProductDisclosureScope currently deny all enterprise contexts. AiProductDisclosureScope remains unchanged: AI discovery must not be accidentally enabled by domain binding.

Services: EnterpriseTopicController, SubmissionBridge, EvaluationBridge, ProfileBridge, Trust IssueCredential and SqlFinalizedAcademicFactReader. Existing internship_placements links academic registration; enterprise_internships lacks that exact link and application/period.

Plan minimal FK-backed membership, assignment link/period, separate immutable credential version and lifecycle persistence. Reuse existing applications, logbook, submission and grades; no parallel internship engine. Existing unbound rows remain unbound. Academic confirmation denotes supported finalized academic completion, not an external registrar degree award. Public verification contains no student names, IDs, scores, files or self-declared skills.

No edits to Gemini/BM25/AI02/AI03, research, DATA-R, personal profile or dirty main. Local disposable testing and R3.1 only; no external provider/chain requests.

## Verification discovered inherited gate limits
Targeted SQL 57/57 and local HTTP 23/23 passed. First full runner: mandatory 25/37, failed 12, optional passed 11/16, failed 3, blocked 2, exit 1. Missing regression fixture credentials/storage/Compose evidence and legacy test expectations are distinct from product code failures. Student topics XSS scanner and old Gemini mock-contract failures are in protected unchanged AI source/tests. No pass is claimed for these suites. Retired api/b2b/approve_internship.php remains byte-identical to base; existing lecturer registrations POST is the canonical academic assignment operation. Public credential entry now reaches bootstrap directly.

Current targeted SQL tests: 65/65. New routes use authoritative membership and fail closed without it. R3.1 uses real deterministic synthetic ZIPs and production authorization/repository/review paths; external TSA-backed HTTP file-upload certification is not established by these snapshots. All keys and verification tokens stay in private evidence. Production Ready remains NO.
