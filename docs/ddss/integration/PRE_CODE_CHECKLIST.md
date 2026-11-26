# DDSS A+B integration preflight

- [x] Root AGENTS and manifest read; seven core skills reused from A; PHP/schema/QA/Academic/Intelligence/Trust loaded; UI skill loaded for integration.
- [x] A exact HEAD 64d876c; B branch HEAD remains baseline 3f545f2 with uncommitted work, captured non-destructively as 2cc2998 using a private index. Both source parents trace to 3f545f2. No invented B final commit.
- [x] Original B files, hashes and status saved outside Git. Original B branch/index/working files not modified. Unrelated checklist dirty changes excluded.
- [x] Separate branch codex/ddss-ab-integration, merged source snapshot into A after source verification. No merge into main or push.
- [x] A contract and actual B bridge/reader/controllers/frontend/tests inspected. No overlapping source files; interfaces incompatible.
- [x] B uses nonexistent GetFacultyFunnelMetrics-style classes rather than DdssService, with unscoped SQL fallback and fixed SLA values; fixture switch may activate in web production. These paths are retired.
- [x] Scope: Ddss Application/Infrastructure/Presentation, Dean DDSS dashboard/API/JS, integration tests and docs. No Academic Core, schema, routing framework, auth/session implementation, AI providers or Trust engine changes.
- [x] Preserve Core authoritative, DDSS advisory, Trust post-fact, self-declared skills and separate E-Profile.
- [x] Plan: private scope/policy configuration -> canonical Bridge -> validated HTTP endpoints -> UI DTO mapping -> synthetic SQL/HTTP/browser/security acceptance -> mandatory regression -> exact-source commits/evidence.
- [x] UI audience: authorized Dean. Read-only snapshots; all missing/partial/error/synthetic states visible. User-edited values are hypothetical only. TextContent for untrusted fields; POST CSRF.
- [x] Tests: both A suites, both original B suites (preserved logs), updated canonical B suites, new HTTP integration and Playwright Chromium; full runner. No assertion changes to conceal defects; changed B contracts documented.
- [x] Runtime: isolated internal network, new test databases, loopback-only HTTP port 18083; SELECT-only account for DDSS SQL suite; no operational DB writes.

CODE_ALLOWED: YES — bounded A+B integration, no institutional rule invention.
