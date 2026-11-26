# SMART-THESIS — Post-Merge Smoke Verification Plan

**Document ID:** `SMARTTHESIS_POST_MERGE_SMOKE_PLAN`  
**Date:** 2026-10-30  
**Author:** Software Quality Assurance Lead & Release Verification Specialist  
**Scope:** Automated smoke verification protocol to be executed immediately following canonical mainline integration.  
**Target Environment:** `http://127.0.0.1:18086`  

---

## 1. Purpose & Verification Protocol

This post-merge smoke plan defines the automated, non-destructive test protocol that the operator must run immediately following the merge of `07f3dafc628b329e427c0d344201e2b8dd8096d8` into `codex/final-baseline-docforms-01`.

Execution takes approximately **90 seconds** and confirms that:
1. Git working tree is clean and points to the merged commit.
2. PHP source files compile cleanly without syntax errors.
3. System regression suite executes with 100% pass on all 37 mandatory suites.
4. Key HTTP routes and browser automation pass without regression.

---

## 2. Step-by-Step Execution Sequence

### Step 1: Git Working Tree & Commit Verification (5 Seconds)
```bash
cd /home/wann/Projects/Smart-Thesis
git status --short
git rev-parse HEAD
# Expected Output: 07f3dafc628b329e427c0d344201e2b8dd8096d8
```

---

### Step 2: HTTP Endpoint & Asset Smoke Check (10 Seconds)
```bash
# Check Homepage
curl -s -o /dev/null -w "Homepage: %{http_code}\n" http://127.0.0.1:18086/index.php
# Expected: Homepage: 200

# Check Favicon asset
curl -s -o /dev/null -w "Favicon: %{http_code}\n" http://127.0.0.1:18086/favicon.ico
# Expected: Favicon: 200

# Check Unauthenticated RBAC Redirect
curl -s -o /dev/null -w "Admin Redirect: %{http_code}\n" http://127.0.0.1:18086/admin/dashboard.php
# Expected: Admin Redirect: 302
```

---

### Step 3: PHP Syntax Compilation Check (10 Seconds)
```bash
docker exec ddss-remediation-php php -l /var/www/html/admin/users.php
docker exec ddss-remediation-php php -l /var/www/html/includes/sidebar.php
docker exec ddss-remediation-php php -l /var/www/html/student/topics.php
docker exec ddss-remediation-php php -l /var/www/html/tests/test_academic_round_integrity.php
docker exec ddss-remediation-php php -l /var/www/html/tests/test_ddss_registry_permissions.php
docker exec ddss-remediation-php php -l /var/www/html/tests/test_enterprise_authorization_integrity.php
# Expected: "No syntax errors detected in ..." for all files
```

---

### Step 4: Run Targeted Defect Regressions (15 Seconds)
```bash
docker exec ddss-remediation-php php tests/test_academic_round_integrity.php
docker exec ddss-remediation-php php tests/test_ddss_registry_permissions.php
docker exec ddss-remediation-php php tests/test_enterprise_authorization_integrity.php
# Expected Output:
# ACADEMIC ROUND INTEGRITY: 7/7 PASSED
# DDSS REGISTRY SECURITY: 4/4 PASSED
# ENTERPRISE AUTHORIZATION INTEGRITY: 5/5 PASSED
```

---

### Step 5: Execute Canonical Mandatory Regression Runner (45 Seconds)
```bash
docker exec ddss-remediation-php php tests/run_all.php
# Expected Output:
# RUNNER_SUMMARY={"counts":{"MANDATORY":{"total":37,"passed":37,"failed":0,"blocked":0,"skipped":0},"OPTIONAL":{"total":16,"passed":9,"failed":0,"blocked":2,"skipped":5}},"registered_total":53,"runner_error":false,"exit_code":0}
```

---

### Step 6: Browser End-to-End Smoke Run (30 Seconds)
```bash
PLAYWRIGHT_MODULE_PATH=/home/wann/.npm/_npx/381cec31605a419a/node_modules/playwright \
DDSS_E2E_BASE_URL=http://127.0.0.1:18086 \
DDSS_E2E_ALLOW_SYNTHETIC=1 \
DDSS_E2E_CONTAINER=ddss-remediation-php \
DDSS_E2E_ACCOUNTS_FILE=/home/wann/Projects/evidence_DDSS_MAINLINE_CANDIDATE_20261030/accounts.json \
DDSS_E2E_OUT=/tmp/post_merge_chromium_smoke \
PLAYWRIGHT_CHROMIUM_EXECUTABLE=/home/wann/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome \
PLAYWRIGHT_BROWSER=chromium \
node /home/wann/Projects/Smart-Thesis/tests/ui/ddss-academic.spec.mjs
# Expected Output:
# {"passed":61,"failure":null,"pageErrors":0,"screenshots":17}
```

---

## 3. Post-Smoke Decision Gate

- **If all 6 steps pass with exit code `0`:** Integration is certified complete. The operator may tag the release `v1.0.0-rc1-reviewed`.
- **If any step fails:** Proceed immediately to [`SMARTTHESIS_ROLLBACK_PLAN.md`](file:///home/wann/Projects/Smart-Thesis-final-release-review/docs/release/SMARTTHESIS_ROLLBACK_PLAN.md).
