# AI-UP-SEC-H2 — Local evidence

| Suite | Pass/total |
|---|---|
| H2 HTTP/SQL | 77/77 |
| Unchanged SEC-01 | 78/78 |
| Authorized retrieval | 20/20 |
| Privacy | 7/7 |
| P0 | 20/20 |
| P1 | 24/24 |
| Canonicalization/VC subset | 5/5 |

PHP lint for every changed/new PHP file: PASS. H2 tests use authenticated sessions and existing cross-company internship/evaluation rows. GET and POST cover 17 tenant-dependent entrypoints; POST includes missing/invalid/valid CSRF and forged enterprise_id/user_id/role. Denial precedes tenant reads or writes. Matching PK/email does not unlock company profile. Company rows remain unchanged. Own notification page/list/mark-read succeeds, cross-account list/read/delete cannot expose or change records. Notification positive control proves account ownership only; legacy notification mutation transport is outside this repair.

AUTHORIZED_ENTERPRISE_PROFILE_CASE = NOT_REPRESENTABLE_WITH_CURRENT_SCHEMA

Before repair: independent F1 oracle 10/12, two disclosures reproduced. Its nominal own-company reachability control used coincident IDs; this cannot prove authorization after the operator rejected that mapping. New H2 requires denial even for coincident IDs.

Harness corrections: initial synthetic companies lacked legacy login verification; fixture corrected without changing Identity source. First SEC-01 rerun omitted required parent fixture environment variable; corrected rerun passed 78/78. No failing result was treated as evidence of success.

Runtime: owned MySQL/Apache, network=none, no published ports, synthetic ai_up_sec01_fixture, DB_OWNER=TEST_DISPOSABLE. SEC recording port calls 0, external requests 0. No shared DB, DATA-R or real records touched. Raw evidence: /tmp/ai-up-sec-h2-evidence.
