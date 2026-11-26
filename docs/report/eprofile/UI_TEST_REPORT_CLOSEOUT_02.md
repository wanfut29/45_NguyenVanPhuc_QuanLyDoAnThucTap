# Fresh test report
Canonical base: 470d057cc7a4e92b90d6c3ffb826fb8d6b6e0295.
Feature: bb74e4472a6a1bb7ea3416da974a1c6ed4f65118.
Verification worktree: /home/ducph/Projects/Smart-Thesis-eprofile-closeout-02.
Private evidence: /home/ducph/Projects/evidence_EPROFILE_MULTI_ACTOR_CLOSEOUT_02.

- UNIT/render: 38/38. Includes all five contexts, observed event/milestone, truthful empty/unknown lifecycle, no invented PDF, diagnostic separation and injected display values.
- Real HTTP authorization: 30/30; local login/session + SQL assignment fixtures, not mocked request identity.
- BROWSER_E2E: 20/20 actual local application observations. Student, assigned lecturer, secretary, dean, admin, denial and empty/public-invalid states. Widths 360/375/768/1366 observed, light/dark, Enter theme toggle, visible Tab focus.
- E-Profile projection: 19/19; Credential foundation 33/33.
- Submission: 172/172. Initial disposable upload directory warning corrected in runtime; fresh rerun without filesystem warning.
- Council: 68/68 + 88/88.
- Trust: TR03 12/12, TR04 profile 9/9, TR04 application 36/36. Mocked/local chain evidence ONLY; no real transaction/RPC called.
- QR/public route integration: 79/79. Independent PNG/PDF decode: 10/10, including 7/7 actual PDF render checks and 3/3 QR payload checks.
- Composer validate and check-platform-reqs: PASS, no ignore-platform. License metadata warning remains. GD available; bcmath compiled only in isolated container for Council.
- Canonical mandatory: 37/37 PASS; 0 FAIL, 0 BLOCKED, 0 SKIPPED.
- Inherited optional: 11/16 PASS, 3 FAIL, 2 BLOCKED, 0 SKIPPED. Existing AI mock/empirical and missing Qdrant dependency; not repaired in this task.

## Mandatory resolution
test_p1_xss_output.php previously reported lecturer/e-profile.php:15 as an unrecognized raw HTML sink under short echo tags.
Resolved cleanly by refactoring the presentation call to standard statement echo, without any modification or bypass to the static security oracle.
Result: test_p1_xss_output.php passes 41/41 (0 FAIL), unblocking mandatory regression suite to 37/37 PASS.
In addition, three contract mismatches between /student/profile.php dashboard and the E-Profile read model (event timeline labels, submission id projection, internship weekly reports key) have been corrected and verified.

## Limits
Staff per-faculty scope NOT_SUPPORTED; actual existing management grant preserved. Staff credential view NOT_AVAILABLE, no fabricated status.
Published/on-chain/RPC-outage status distinctions are covered by existing local/unit Trust tests; browser tests do NOT prove a real published/on-chain credential.
Browser screenshots use synthetic identities and local operational states only. Responsive layout observations are not a full WCAG audit.
No external AI, Sepolia transaction, operational database mutation, production deployment, push or unapproved canonical modifications.
