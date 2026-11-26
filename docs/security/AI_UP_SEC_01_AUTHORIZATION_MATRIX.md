# AI-UP-SEC-01 — Authorization matrix

ALLOW means existing internal authorization only, never cloud consent. PENDING_POLICY denies dispatch now. DENY is enforced; enterprise ownership is FAIL_CLOSED, not a newly approved mapping.

| Capability | Actor | Resource | Authoritative relation | Internal view | Internal match | External processing | Mutation | Result |
|---|---|---|---|---|---|---|---|---|
| Own topic suggestions/cache | student | visible topic | server actor+self; approved/open/not-deleted; current eligibility and lecturer activity | ALLOW | ALLOW | PENDING_POLICY | DENY | ALLOW |
| Feedback | student | visible topic+self feedback | same server self and fresh topic relation; valid CSRF | ALLOW | DENY | DENY | ALLOW | ALLOW |
| Other student resource | student | another student/profile/cache | no self relation | DENY | DENY | DENY | DENY | DENY |
| Revoked/deleted/closed topic | student | topic/cache | current visibility relation absent | DENY | DENY | DENY | DENY | DENY |
| Own topic create/update academic action | lecturer | owned topic | existing Core owner/CSRF controls; cloud permission separate | ALLOW | DENY | PENDING_POLICY | ALLOW | ALLOW |
| Global student candidates/invites | lecturer | student pool | candidate sharing authority absent | DENY | DENY | PENDING_POLICY | DENY | DENY |
| Enterprise topic/dashboard/applicants | enterprise | enterprise tenant records | durable account binding absent; PK equality rejected | DENY | DENY | PENDING_POLICY | DENY | DENY |
| Cross-enterprise/forged topic/application | enterprise | another tenant resource | binding/ownership cannot be proven | DENY | DENY | DENY | DENY | DENY |
| Enterprise talent matching | enterprise | student candidate pool | binding and candidate visibility absent | DENY | DENY | PENDING_POLICY | DENY | DENY |
| Academic topic approval | existing authorized Core actor | topic | unchanged Core authority and CSRF | ALLOW | DENY | PENDING_POLICY | ALLOW | ALLOW |
| Administrative analysis | admin/authorized academic actor | topic/outline | role is not external-processing authority | DENY | DENY | DENY | DENY | DENY |
| Batch/reindex/vectorization | admin/CLI | corpus | no institutional processing authority | DENY | DENY | PENDING_POLICY | DENY | DENY |
| Modular screening/supervision | authorized caller | outline/profile/topic | processing pending before service/port construction | DENY | DENY | PENDING_POLICY | DENY | DENY |
| Generative chat | any caller | messages | not part of approved Gemini-only embedding scope | DENY | DENY | DENY | DENY | DENY |

Fresh DB actor/resource checks apply even after session/cache reuse. New denial events contain only outcome=DENY, not applicant data or resource ownership details. Core academic actions outside the blocked enterprise surface remain governed by unchanged Core controls. “Administrative analysis” DENY describes the AI operation, not generic academic management access.
