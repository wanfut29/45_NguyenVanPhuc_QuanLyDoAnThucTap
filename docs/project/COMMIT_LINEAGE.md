# Commit lineage — GIT-CONSOLIDATION-01

Integration base: `aac5db7a1c4c66d42987c2fdcb65045bdf5427f6`. Historical objects and branches are preserved. This is a new forward integration branch, not a rewrite or a seven-commit snapshot.

| SHA | Branch at SHA | Parent | Ancestor of base | Purpose | Historical evidence | Needs integration |
|---|---|---|---|---|---|---|
| 97db309a2c147693374b9f58fff3ace4551b94e7 | security/ai-up-sec-h2 | c4960a2a7c5eed6c6b145993aa039e1ab83545bb | YES | fix(security): close legacy enterprise authorization bypasses | YES | NO — inherited |
| 0909f586554657dd5f995d87e5c7502ecdbb52e2 | feature/ai-code-flow-01 | 498a7d0a460af521f78fd1183f4d5257499992e2 | YES | test(ai): cover product retrieval and recommendation flow | YES | NO — inherited |
| 660159f2e5b9082d6568fa6cc16ff44a98e890f2 | no branch tip; retained object | 0909f586554657dd5f995d87e5c7502ecdbb52e2 | YES | feat(student-ui): add persistent accessible light and dark themes | YES | NO — inherited |
| 663a294f46d47763fd5d29531bc5afca5bafe3b2 | no branch tip; retained object | 660159f2e5b9082d6568fa6cc16ff44a98e890f2 | YES | feat(profile): add scoped read-only electronic academic profile views | YES | NO — inherited |
| 63f59d1e10e7d558495ea15a6fc7dd022f1590c7 | no branch tip; retained object | 663a294f46d47763fd5d29531bc5afca5bafe3b2 | YES | feat(trust): build deterministic local Merkle proofs from finalized facts | YES | NO — inherited |
| c18bdf93e8ddeb20d9c1c91480557c422d22fbcd | no branch tip; retained object | 16115c0e4abe24acea15cfda0f39cbcd02d7dfb8 | YES | feat(trust): add fail-closed read-only Sepolia runtime preflight | YES | NO — inherited |
| 5ddae336fa0eccaa10d7e620447bc27610a21595 | feature/td01-synthetic-dataset | 78a84d0f2f5cda4e417247f68bfcdaa87b847ce6 | NO | docs(testdata): close deterministic TD01 dataset evidence | YES | YES — selected product/tooling paths only |
| a46bdfdf8200942d3b3f6bf687be9f7d82d523b6 | codex/td01-r3 | a6a003e6ea7443c6b5c4f68bbd8c7afb729f9a1d | NO | docs(testdata): close operational faculty evidence and current manual demo handoff | YES | YES — selected product/tooling paths only |
| 0b244b3308fac504c48039d8120035629a875a1e | feature/domain-capability-repair-01 | 197547354395210d03ab81cd05cac1e9a7b9d73f | NO | feat(evaluation): persist regulation-aligned grading records and approvals | YES | YES — selected product/tooling paths only |
| a7ebc13697a44dfe4bbcb03ac38e3690c0813903 | codex/td01-bootstrap-01 | 0909f586554657dd5f995d87e5c7502ecdbb52e2 | NO | TD01: bootstrap canonical test-data QA toolkit | YES | YES — selected product/tooling paths only |
| aa83d1f8f835d9f86927a316b863a86eb4fa615e | no branch tip; retained object | 610013cb4048943af93635ffe14fef85d9dc1da3 | NO | docs(ai): complete final runtime profile | YES | NO — historical research only |
| a91841ba180017f0927abfb49a6333adcdda3d20 | integration/exp-runner-metric-h1 | 22cff3588cd1b6216e5ef28158a30b0683693db4 | YES | fix(research): correct precision at cutoff evaluation | YES | NO — inherited |
| f8d2e31a3f1ab730dcd24367f8eb197b3cb16a2e | no branch tip; retained object | aac5db7a1c4c66d42987c2fdcb65045bdf5427f6 | NO | feat(domain): implement enterprise internship authority and academic credentials | YES | YES — selected product/tooling paths only |
| 6e4490926a2768c856bb168dc8c5013b73be479d | no branch tip; retained object | f8d2e31a3f1ab730dcd24367f8eb197b3cb16a2e | NO | testdata: extend R3 faculty generator with authorized B2B and credential replay | YES | YES — selected product/tooling paths only |
| c7bc415b4ebe0347e26e487ad60f876b028dde9f | no branch tip; retained object | 6e4490926a2768c856bb168dc8c5013b73be479d | NO | fix(domain): reconcile linked profiles and deterministic B2B demo replay | YES | YES — selected product/tooling paths only |
| 197547354395210d03ab81cd05cac1e9a7b9d73f | no branch tip; retained object | c7bc415b4ebe0347e26e487ad60f876b028dde9f | NO | fix(student): show finalized results and completed submissions truthfully | YES | YES — selected product/tooling paths only |

## File-level inheritance

The six requested Security/AI/UI/Profile/Trust candidates are ancestors. Their changed paths exist in base; descendant changes are intentional evolution rather than missing patches. No repeated cherry-pick. Per-path blob comparison is stored outside Git in inheritance-files.json.

## Selected integration

Domain source/tests, current authorized migrations and workflow documentation are selected from `0b244b3308fac504c48039d8120035629a875a1e`, which is descended from base. Dataset source uses latest domain R3.1 tooling where available, otherwise the inspected TD01/R3 lanes. QA tools use the canonical toolkit source; README/self-tests are retained. Historical evidence reports, generated SQL, DB dumps, private files and generated student-story output are excluded from new integration. Existing inherited historical artifacts remain unchanged.

## Integration outcome

Product commit: `9fe7b7dd3a3148ce23e599b78ade13e67b5a2489`. Tooling commit: `16ec69a2f3fcd59cde1188cfad4f24f3ecdfd641`. They trace selected source through the outside-repo exact-path manifests; squash-style selection does not make historical feature tips ancestors. DOMAIN_CAPABILITY = INTEGRATED. Six inherited feature patches were deliberately not repeated.

Three trailing spaces in lecturer/registrations.php were normalized only in this integration branch. Historical source commits remain byte-for-byte intact. No conflicts occurred.

## FINAL-INTEGRATION-VERIFY-01 forward checkpoint

Starting HEAD: `78a0f345857ba840ecffce727d3498b641872888`, the prior consolidation documentation checkpoint. One bounded forward commit, `test(integration): complete final verification fixtures`, changes exactly the pre-code checklist, H2 test harness, CLI synthetic UI fixture, existing browser harness and the two project verification documents. Product source, schema, Trust and historical research runner are unchanged. No semantic product fix was needed.

The final commit is resolved through annotated local tag `smart-thesis-integration-2026-10^{commit}` rather than embedding its own SHA. The tag is created after committing and confirming a clean tree and all required gates. Fresh evidence lives outside Git at `/home/ducph/Projects/evidence_FINAL_INTEGRATION_VERIFY_01`. H2 84/84, AI HTTP test-double 17/17, browser 20/20, mandatory 37/37, fresh four-migration schema 56/69, domain and local Trust verification support the bounded checkpoint. No historical evidence SHA is reassigned or recertified by the tag.
