# SMART-THESIS — Controlled Rollback & Contingency Plan

**Document ID:** `SMARTTHESIS_ROLLBACK_PLAN`  
**Date:** 2026-10-30  
**Author:** Principal Git Release Engineer & Application Security Architect  
**Scope:** Safe, non-destructive rollback and database recovery protocol for post-merge contingencies.  
**Pre-Merge Canonical Commit:** `7b7a12157558bcd3750e036fa0b859fa52c36665`  
**Target Merge Commit:** `07f3dafc628b329e427c0d344201e2b8dd8096d8`  

---

## 1. Principles of Controlled Rollback

1. **Non-Destructive Execution:** Rollback operations must never destroy uncommitted developer files, discard unrelated worktrees, or rewrite historical git references.
2. **Explicit Operator Authorization:** Rollback is triggered only if post-merge smoke tests fail or an unresolvable operational defect is identified.
3. **No Automatic `git reset --hard`:** Avoid unconditional hard resets that may discard local untracked files or stash states.

---

## 2. Trigger Conditions for Rollback

A rollback should be initiated if any of the following events occur during post-merge smoke testing:
- **Condition A:** Any of the 37 canonical mandatory regression suites in `run_all.php` fails (exit code $\ne 0$).
- **Condition B:** `CORE-001` grading invariants or `CORE-002` user management checks fail.
- **Condition C:** HTTP 500 errors appear on any primary user dashboard (`/student/dashboard.php`, `/lecturer/dashboard.php`, `/dean/dashboard.php`).
- **Condition D:** Enterprise multi-tenant isolation fails (unassigned users gain access to corporate data).
- **Condition E:** Database schema divergence or corruption is detected.

---

## 3. Step-by-Step Rollback Procedure (For Operator)

### Phase 1: Git Working Tree Recovery (Safe Pointer Reset)
Before modifying the branch reference, verify that no uncommitted work is lost:

```bash
# 1. Navigate to canonical repository
cd /home/wann/Projects/Smart-Thesis

# 2. Stash any uncommitted modifications safely
git stash push -m "pre-rollback-uncommitted-changes-$(date +%Y%m%d%H%M%S)"

# 3. Create a post-mortem diagnostic tag pointing to the failed merge commit
git tag post-merge-failure-diagnostic-$(date +%Y%m%d%H%M%S)

# 4. Safely reposition canonical branch back to the pre-merge baseline
# Using update-ref preserves the reflog and avoids touching unrelated worktree files
git update-ref refs/heads/codex/final-baseline-docforms-01 7b7a12157558bcd3750e036fa0b859fa52c36665

# 5. Reset index and working tree to match baseline HEAD
git checkout codex/final-baseline-docforms-01
git checkout -f 7b7a12157558bcd3750e036fa0b859fa52c36665 -- .

# 6. Verify HEAD restored exactly
git rev-parse HEAD
# Output MUST BE: 7b7a12157558bcd3750e036fa0b859fa52c36665
```

---

### Phase 2: Database State Restoration (Measured 6.44s Protocol)
If test runs or experimental actions modified the database during smoke testing, restore the pristine pre-remediation snapshot:

```bash
# Execute fast SQL restore into disposable database
docker exec -i ddss-mainline-cand-mysql mysql \
  -u root -p680ece8be45b86ab06b1739fa831e89fd2cb1c22468748a2 \
  st_cert_grading_20261017_defense01 < /home/wann/Projects/evidence_UIUX_REMEDIATION_20261030/db_snapshot_pre_remediation.sql

# Verification: check database identity and schema status
docker exec ddss-remediation-php php -r '
require "/var/www/html/config/db.php";
$r = $conn->query("SELECT COUNT(*) AS total FROM registration_rounds WHERE semester = \"SYNTHETIC\"")->fetch(PDO::FETCH_ASSOC);
echo "Residual synthetic rounds: " . $r["total"] . "\n";
'
# Output MUST BE: Residual synthetic rounds: 0 (or 1 depending on whether baseline is restored)
```

---

### Phase 3: Runtime Container Verification
Verify that the runtime services are responding correctly to baseline requests:

```bash
# Restart PHP container if session state was corrupted
docker restart ddss-remediation-php

# Verify baseline HTTP response
curl -s -o /dev/null -w "Homepage Status: %{http_code}\n" http://127.0.0.1:18086/index.php
# Expected: Homepage Status: 200
```

---

## 4. Post-Rollback Diagnostics & Reporting

Following rollback execution:
1. Preserve diagnostic logs in `/task-evidence/rollback_diagnostic_$(date +%Y%m%d).log`.
2. Do **NOT** force push or rewrite public branches.
3. Notify the architecture and QA team with the exact failing assertions that triggered the contingency.
4. Keep the review worktree `/home/wann/Projects/Smart-Thesis-final-release-review` intact for root cause analysis.
