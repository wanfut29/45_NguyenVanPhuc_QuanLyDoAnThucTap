# Demo scenario routes — OPERATIONAL_FACULTY_V3

Open http://localhost:8091/login.php and use the private external demo_accounts.json. Log out old synthetic sessions first; previous dataset accounts/IDs are historical.

24 story cards give exact student IDs, topics, registrations, supervisors, dates and artifacts.

|Purpose|Actual source route|Verification|
|---|---|---|
|Personal profile|/student/profile.php|24 authenticated GET checks passed|
|Project status|/student/my-registration.php|24 passed, including defense-phase redirects|
|Academic profile|/student/e-profile.php|24 authenticated GET checks passed; live BUILDING only|
|Periodic academic reports|/student/submissions.php|Source verified; manual write NOT_RUN|
|Final dossier|/student/final-submission.php|Source verified; synthetic ZIP validator passed|
|Defense schedule|/student/defense-schedule.php|Expected redirect followed for eligible dossiers|
|Topic selection|/student/topics.php|Source verified; AI/provider requests NOT_RUN|
|Introduction letters|/student/internship-letter.php; /admin/manage-letters.php|4 production lifecycle states created|
|B2B diary|/student/logbook.php|No authorized enterprise internship fixture; NOT_REPRESENTABLE|

Lecturer pages use assigned supervision. Secretary uses dossier/scheduling; dean approves defense and locks grades. Enterprise resource pages remain fail-closed.

Local PDFs/ZIPs exist in external evidence and the container. Some legacy cloud preview links require gdrive://; offline bytes are not cloud-preview evidence. Internal internship readiness may reach the generic defense redirect without an internship defense session; recorded as a UI capability gap, not repaired by inventing data.
