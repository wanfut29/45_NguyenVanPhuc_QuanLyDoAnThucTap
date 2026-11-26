# AI-UP-SEC-01 — Test matrix

DB_OWNER = TEST_DISPOSABLE. Mandatory SEC test is CLI-only and verifies DB identity before fixture mutations. Source snapshot matches candidate source; MySQL and Apache network none/no published ports. HTTP is actual Apache localhost, SQL is actual PDO/MySQL, ports are throwing recording test doubles. No shared runtime/data or real AI.

| Group | Cases | Pass | Fail | Evidence |
|---|---:|---:|---:|---|
| IDOR | 10 | 10 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| B2B | 10 | 10 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| EXT | 14 | 14 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| PAYLOAD | 6 | 6 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| SQL | 10 | 10 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| HTTP | 26 | 26 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |
| PORT | 2 | 2 | 0 | final_sec_results.json; src/tests/test_ai_up_sec01.php |

## Individual mandatory outcomes

All cases below executed and passed. B2B positive activation was NOT_AUTHORIZED_FAIL_CLOSED; own-tenant requests are expected denial until a domain binding exists. Projection cases exercise draft selection, not fabricated cloud consent.

| Group | Case | Outcome |
|---|---|---|
| IDOR | IDOR-01 | PASS |
| IDOR | IDOR-02 | PASS |
| IDOR | IDOR-03 | PASS |
| IDOR | IDOR-04 | PASS |
| IDOR | IDOR-05 | PASS |
| IDOR | IDOR-06 | PASS |
| IDOR | IDOR-07 | PASS |
| IDOR | IDOR-08 | PASS |
| IDOR | IDOR-09 | PASS |
| IDOR | IDOR-10 | PASS |
| B2B | B2B-01 | PASS |
| B2B | B2B-02 | PASS |
| B2B | B2B-03 | PASS |
| B2B | B2B-04 | PASS |
| B2B | B2B-05 | PASS |
| B2B | B2B-06 | PASS |
| B2B | B2B-07 | PASS |
| B2B | B2B-08 | PASS |
| B2B | B2B-09 | PASS |
| B2B | B2B-10 | PASS |
| EXT | EXT-01 | PASS |
| EXT | EXT-02 | PASS |
| EXT | EXT-03 | PASS |
| EXT | EXT-04 | PASS |
| EXT | EXT-05 | PASS |
| EXT | EXT-06 | PASS |
| EXT | EXT-07 | PASS |
| EXT | EXT-08 | PASS |
| EXT | EXT-09 | PASS |
| EXT | EXT-10 | PASS |
| EXT | EXT-11 | PASS |
| EXT | EXT-12 | PASS |
| EXT | EXT-13 | PASS |
| EXT | EXT-14 | PASS |
| PAYLOAD | P01 | PASS |
| PAYLOAD | P02 | PASS |
| PAYLOAD | P03 | PASS |
| PAYLOAD | P04 | PASS |
| PAYLOAD | P05 | PASS |
| PAYLOAD | P06 | PASS |
| SQL | SQL-01 | PASS |
| SQL | SQL-02 | PASS |
| SQL | SQL-03 | PASS |
| SQL | SQL-04 | PASS |
| SQL | SQL-05 | PASS |
| SQL | SQL-06 | PASS |
| SQL | SQL-07 | PASS |
| SQL | SQL-08 | PASS |
| SQL | SQL-09 | PASS |
| SQL | SQL-10 | PASS |
| HTTP | H01 | PASS |
| HTTP | H02 | PASS |
| HTTP | H03 | PASS |
| HTTP | H04 | PASS |
| HTTP | H05 | PASS |
| HTTP | H06 | PASS |
| HTTP | H07 | PASS |
| HTTP | H08 | PASS |
| HTTP | H09 | PASS |
| HTTP | H10 | PASS |
| HTTP | H11 | PASS |
| HTTP | H12 | PASS |
| HTTP | H13 | PASS |
| HTTP | H14 | PASS |
| HTTP | H15 | PASS |
| HTTP | H16 | PASS |
| HTTP | H17 | PASS |
| HTTP | H18 | PASS |
| HTTP | H19 | PASS |
| HTTP | H20 | PASS |
| HTTP | H21 | PASS |
| HTTP | H22 | PASS |
| HTTP | H23 | PASS |
| HTTP | H24 | PASS |
| HTTP | H25 | PASS |
| HTTP | H26 | PASS |
| PORT | PORT-01 | PASS |
| PORT | PORT-02 | PASS |

## Behavioral coverage and non-vacuity

IDOR covers self/cross-student, forged roles/IDs, invalid IDs, hidden/deleted/closed topics and revocations. B2B tests direct service/controller calls plus owned HTTP endpoints; equality of synthetic account and enterprise IDs must still deny. External cases measure port=0 for unapproved data, verify minimum draft fields and hidden-record invariance in actual SQL-backed AI02 lexical retrieval. Payload cases retain SELF_DECLARED/residual privacy, bound text and reject environment/request grants.

SQL-01 parent negative control is exact parent source with class-name-only rename: parent crosses a real synthetic tenant boundary; current guard denies. SQL also verifies owned-topic positive access, missing enterprise user FK, canonical 53 tables and safe denial audit rows. HTTP covers populated positive cache then revocation, other-student marker exclusion, roles/session, valid/invalid CSRF, allowed feedback insert, rejected mutations, response projection, nested/mixed-case tests isolation. No current source or assertion was weakened to make negative controls succeed.

## Safe existing aggregate

| Suite | Pass/total | Exit | Method/limit |
|---|---|---:|---|
| test_ai02_authorized_retrieval.php | 20/20 | 0 | existing unchanged safe suite |
| test_privacy.php | 7/7 | 0 | existing unchanged safe suite |
| test_p0_security.php | 20/20 | 0 | existing unchanged safe suite |
| test_p1_security.php | 24/24 | 0 | existing unchanged safe suite |
| test_m91_canonicalization_vc.php | 5/5 | 0 | existing unchanged safe suite |

Aggregate safe subset 76/76; AUTHZ regression 20/20; canonical 5/5. Existing P0/P1 simulated/source checks do not expand actual HTTP claims. All 27 PHP changed/new files lint; diff --check clean.

## First failure and excluded runs

Six first-attempt SEC failures were a session fixture mismatch with existing `_csrf` storage; only fixture corrected. Missing fake local crypto keys initially gave P1 18/24 and canonical 3/5; correctly configured synthetic local keys produce final 24/24 and 5/5. Original failures retained. Initial continuation regression attempts found no owned container and did not execute; runtime recreated and mandatory SEC repeated. No NOT_RUN is PASS.

Broad run_all/provider provenance outage/live Gemini/E5/runner/Qdrant/TSA-network suites excluded because zero-provider-call guarantee was not established; MC1 HTTP not selected. No tests, schema, registry or source outside the exact SEC allowlist were changed. See report for runtime ownership, reproduction and retained /tmp evidence paths. Independent SEC-F1 remains required.
