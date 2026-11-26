-- AI-FLOW-01 DATA-0 TEST-ONLY RUNTIME FIXTURE
--
-- NON-PRODUCTION ONLY. Import after:
--   1. SCHEMA-CANON-V2 structure
--   2. src/database/dumps/seed_it_faculty.sql
--
-- This overlay changes rows only. It must never be used as a migration or as
-- canonical schema tooling.

SET NAMES utf8mb4;
START TRANSACTION;

-- SUITE-08 hardcodes actor ID 1 as an active admin for authorization and
-- finalization checks. The tracked faculty seed intentionally starts at ID 2.
INSERT INTO users (
    id,
    username,
    password,
    full_name,
    email,
    role,
    is_active,
    account_status,
    deleted_at,
    is_deleted
) VALUES
    (
        1,
        'admin_main',
        '$2y$12$FmTGFTAEPLmsZ7d0VrlvNeXoClVak0i4zsTnta1v1K66k5P2NKvUG',
        'AI-FLOW DATA-0 Admin',
        'admin_main@data0.test.invalid',
        'admin',
        1,
        'active',
        NULL,
        0
    ),
    (
        1900001,
        'sv0001',
        '$2y$12$FmTGFTAEPLmsZ7d0VrlvNeXoClVak0i4zsTnta1v1K66k5P2NKvUG',
        'AI-FLOW DATA-0 Student',
        'sv0001@data0.test.invalid',
        'student',
        1,
        'active',
        NULL,
        0
    ),
    (
        1900002,
        'gv0001',
        '$2y$12$FmTGFTAEPLmsZ7d0VrlvNeXoClVak0i4zsTnta1v1K66k5P2NKvUG',
        'AI-FLOW DATA-0 Lecturer',
        'gv0001@data0.test.invalid',
        'lecturer',
        1,
        'active',
        NULL,
        0
    ),
    (
        1900003,
        'dean_khoa',
        '$2y$12$FmTGFTAEPLmsZ7d0VrlvNeXoClVak0i4zsTnta1v1K66k5P2NKvUG',
        'AI-FLOW DATA-0 Dean',
        'dean_khoa@data0.test.invalid',
        'dean',
        1,
        'active',
        NULL,
        0
    )
ON DUPLICATE KEY UPDATE
    username = VALUES(username),
    password = VALUES(password),
    full_name = VALUES(full_name),
    email = VALUES(email),
    role = VALUES(role),
    is_active = VALUES(is_active),
    account_status = VALUES(account_status),
    deleted_at = VALUES(deleted_at),
    is_deleted = VALUES(is_deleted);

-- SUITE-08 requires three distinct active lecturer actors. These identities are
-- present in the tracked faculty seed; this overlay fixes only their test state.
UPDATE users
SET
    role = 'lecturer',
    is_active = 1,
    account_status = 'active',
    deleted_at = NULL,
    is_deleted = 0
WHERE id IN (10, 11, 12);

-- SUITE-04 hydrates arbitrary approved/open seed topics into the strict Topic
-- domain entity. Normalize legacy blank descriptions without changing schema or
-- academic lifecycle state.
UPDATE topics
SET description = CONCAT('[AI-FLOW DATA-0 TEST FIXTURE] ', title)
WHERE description IS NULL OR TRIM(description) = '';

COMMIT;
