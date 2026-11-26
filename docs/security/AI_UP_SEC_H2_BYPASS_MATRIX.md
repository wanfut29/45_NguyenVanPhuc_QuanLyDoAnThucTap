# AI-UP-SEC-H2 — Enterprise entrypoints

| Entrypoint | Result |
|---|---|
| `src/enterprise/api_process_checkin.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/applications.php` | FAIL_CLOSED: existing SEC-01 guard |
| `src/enterprise/dashboard.php` | FAIL_CLOSED: existing SEC-01 guard |
| `src/enterprise/evaluate.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/evaluations.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/intern-logbooks.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/notifications.php` | GUARDED: account-owned SQL user_id |
| `src/enterprise/print-evaluation.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/print-letter.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/profile.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/reviews.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/scan_qr.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/enterprise/talent-hunter.php` | FAIL_CLOSED: existing SEC-01 guard |
| `src/enterprise/topics.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/api/enterprise/evaluate.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/api/enterprise/profile.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/api/enterprise/topics.php` | FAIL_CLOSED: existing SEC-01 guard |
| `src/download.php` | FAIL_CLOSED: shared fresh server-session guard |
| `src/api/notifications.php` | GUARDED: account-owned SQL user_id |

19 entrypoints: 16 tenant routes, enterprise branch of shared download, notification page and shared notification API. No approved account/company binding exists; tenant routes stop before business SQL/output/uploads/PKI/provider calls. Existing POST-only methods may return 405 for GET. Notifications bind user_id to the server session; client enterprise_id/user_id are ignored.

Legacy assumptions remain unreachable behind guards. Reopening requires an approved authoritative binding and new ownership/visibility verification. Matching IDs/email must never activate B2B. Non-enterprise download handling is unchanged, including pre-existing canonical SQL debt outside this task.
