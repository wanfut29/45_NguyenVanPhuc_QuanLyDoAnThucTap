-- Export membership rows before rollback; rolling back restores fail-closed behavior.
DROP TABLE enterprise_memberships;
