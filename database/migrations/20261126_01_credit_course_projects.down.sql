-- ============================================================================
-- Rollback: 20261126_01_credit_course_projects.down.sql
-- Reverts SCHEMA-CANON-V4 additive extensions back to SCHEMA-CANON-V3
-- ============================================================================

-- 1. Dọn sạch dữ liệu 'course_project' theo đúng thứ tự nghịch đảo FK
--    (BẮT BUỘC thực hiện TRƯỚC khi Bước 2 gỡ cột registrations.section_id)

-- 1a. Xóa các bản ghi con và audit logs của course_project (BUG-REG-026)
DELETE FROM `audit_logs`
  WHERE `entity_type` = 'course_project_grading';

DELETE aar FROM `academic_assessment_records` aar
  LEFT JOIN `registrations` r ON r.id = aar.registration_id
  LEFT JOIN `topics` t ON t.id = r.topic_id
  WHERE aar.policy_version = 'COURSE_PROJECT_V1'
     OR r.section_id IS NOT NULL
     OR t.type = 'course_project';

DELETE ga FROM `grade_appeals` ga
  JOIN `registrations` r ON r.id = ga.registration_id
  JOIN `topics` t ON t.id = r.topic_id
  WHERE r.section_id IS NOT NULL
     OR t.type = 'course_project';

DELETE il FROM `introduction_letters` il
  JOIN `registrations` r ON r.id = il.registration_id
  JOIN `topics` t ON t.id = r.topic_id
  WHERE r.section_id IS NOT NULL
     OR t.type = 'course_project';

DELETE ca FROM `council_assignments` ca
  JOIN `registrations` r ON r.id = ca.registration_id
  JOIN `topics` t ON t.id = r.topic_id
  WHERE r.section_id IS NOT NULL
     OR t.type = 'course_project';

DELETE d FROM `defenses` d
  JOIN `registrations` r ON r.id = d.registration_id
  JOIN `topics` t ON t.id = r.topic_id
  WHERE r.section_id IS NOT NULL
     OR t.type = 'course_project';

-- Làm sạch tham chiếu tự thân fk_reg_parent trước khi xóa registrations
UPDATE `registrations`
  SET `parent_registration_id` = NULL
  WHERE `parent_registration_id` IS NOT NULL;

-- 1b. Xóa registrations của course_project (tự động CASCADE xuống grades,
--     submissions -> [code_fingerprints, copyright_ledger], weekly_reports,
--     thesis_milestones, tsa_records, plagiarism_scans, reviews,
--     cancel_requests, topic_change_requests, topic_transfer_requests, defense_schedules)
DELETE r FROM `registrations` r
  JOIN `topics` t ON t.id = r.topic_id
  WHERE r.section_id IS NOT NULL
     OR t.type = 'course_project';

-- 1c. Xóa topic_offerings, ai_suggestions & topic_transfer_requests của topics.type = 'course_project' (FK ON DELETE RESTRICT tới topics)
DELETE toff FROM `topic_offerings` toff
  JOIN `topics` t ON t.id = toff.topic_id
  WHERE t.type = 'course_project';

DELETE ais FROM `ai_suggestions` ais
  JOIN `topics` t ON t.id = ais.topic_id
  WHERE t.type = 'course_project';

DELETE ttr FROM `topic_transfer_requests` ttr
  JOIN `topics` t ON (t.id = ttr.old_topic_id OR t.id = ttr.new_topic_id)
  WHERE t.type = 'course_project';

-- 1d. Khôi phục thesis_milestones.phase_name về ENUM gốc
DELETE FROM `thesis_milestones`
  WHERE `phase_name` NOT IN ('Bảo vệ Đề cương','Chương 1-2','Source Code','Bản hoàn chỉnh');

ALTER TABLE `thesis_milestones`
  MODIFY COLUMN `phase_name` enum('Bảo vệ Đề cương','Chương 1-2','Source Code','Bản hoàn chỉnh') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

-- 2. Gỡ mở rộng trên registrations (đúng thứ tự FK -> Index -> Generated/Nullable Columns)
ALTER TABLE `registrations`
  DROP FOREIGN KEY `fk_reg_parent`,
  DROP FOREIGN KEY `fk_reg_group`,
  DROP FOREIGN KEY `fk_reg_section`,
  DROP INDEX `idx_reg_parent`,
  DROP INDEX `idx_reg_group`,
  DROP INDEX `idx_reg_section`,
  DROP INDEX `uq_reg_active_student_section`,
  DROP COLUMN `active_section_student_guard`,
  DROP COLUMN `parent_registration_id`,
  DROP COLUMN `group_id`,
  DROP COLUMN `section_id`;

-- 3. Gỡ mở rộng trên grades (xóa phòng vệ nếu còn sót dòng type='course_project')
DELETE FROM `grades` WHERE `type` = 'course_project';

ALTER TABLE `grades`
  DROP COLUMN `grading_mode`,
  DROP COLUMN `individual_adjustment`,
  DROP COLUMN `group_base_score`,
  MODIFY COLUMN `type` enum('thesis','internship','b2b') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thesis';

-- 4. Gỡ mở rộng trên topics (an toàn vì registrations, topic_offerings & ai_suggestions đã được dọn ở Bước 1)
ALTER TABLE `topics`
  DROP FOREIGN KEY `fk_topics_section`,
  DROP FOREIGN KEY `fk_topics_course`,
  DROP INDEX `idx_topics_course`,
  DROP INDEX `idx_topics_type_section`,
  DROP COLUMN `section_id`,
  DROP COLUMN `course_id`;

DELETE FROM `topics` WHERE `type` = 'course_project';

ALTER TABLE `topics`
  MODIFY COLUMN `type` enum('thesis','internship') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thesis';

-- 5. Gỡ 5 bảng mới theo thứ tự nghịch đảo phụ thuộc khóa ngoại
DROP TABLE IF EXISTS `project_group_members`;
DROP TABLE IF EXISTS `project_groups`;
DROP TABLE IF EXISTS `course_section_enrollments`;
DROP TABLE IF EXISTS `course_sections`;
DROP TABLE IF EXISTS `courses`;
