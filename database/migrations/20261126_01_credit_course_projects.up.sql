-- ============================================================================
-- Migration: 20261126_01_credit_course_projects.up.sql
-- Target Schema Canon: SCHEMA-CANON-V4 (Additive extension over SCHEMA-CANON-V3)
-- MySQL Engine: 8.4+ InnoDB / utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. BẢNG MỚI (5 BẢNG): courses, course_sections, course_section_enrollments,
--    project_groups, project_group_members
-- ----------------------------------------------------------------------------

CREATE TABLE `courses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_code` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Mã học phần tín chỉ (VD: KTPM3101)',
  `course_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tên học phần (VD: Đồ án 1 - Lập trình Web)',
  `department` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `credits` tinyint unsigned NOT NULL DEFAULT '3',
  `sequence_order` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'Thứ tự đồ án trong CTĐT (1, 2, 3...)',
  `prerequisite_course_id` int DEFAULT NULL COMMENT 'Học phần đồ án tiên quyết nếu có',
  `default_grading_mode` enum('SUPERVISOR_ONLY','DUAL_EXAMINER') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SUPERVISOR_ONLY',
  `default_min_team_size` tinyint unsigned NOT NULL DEFAULT '1',
  `default_max_team_size` tinyint unsigned NOT NULL DEFAULT '4',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`course_code`),
  KEY `idx_courses_dept_active` (`department`, `is_active`),
  KEY `idx_courses_prereq` (`prerequisite_course_id`),
  KEY `idx_courses_created_by` (`created_by`),
  CONSTRAINT `fk_courses_prereq` FOREIGN KEY (`prerequisite_course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_courses_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_courses_credits` CHECK ((`credits` >= 1 AND `credits` <= 15)),
  CONSTRAINT `chk_courses_team_bounds` CHECK ((`default_min_team_size` >= 1 AND `default_max_team_size` <= 4 AND `default_min_team_size` <= `default_max_team_size`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục học phần Đồ án theo tín chỉ';

CREATE TABLE `course_sections` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `round_id` int NOT NULL COMMENT 'Gắn học kỳ / đợt học vụ tại registration_rounds',
  `section_code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Mã lớp học phần (VD: KTPM3101-01-HK1-2627)',
  `lecturer_id` int NOT NULL COMMENT 'Giảng viên phụ trách lớp học phần',
  `examiner_id` int DEFAULT NULL COMMENT 'Giảng viên vấn đáp / phản biện học phần (dùng khi DUAL_EXAMINER)',
  `grading_mode` enum('SUPERVISOR_ONLY','DUAL_EXAMINER') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SUPERVISOR_ONLY',
  `supervisor_weight` decimal(4,2) NOT NULL DEFAULT '1.00' COMMENT 'Tỷ trọng điểm GVHD (VD: 1.00 hoặc 0.60)',
  `examiner_weight` decimal(4,2) NOT NULL DEFAULT '0.00' COMMENT 'Tỷ trọng điểm GV vấn đáp (VD: 0.00 hoặc 0.40)',
  `min_team_size` tinyint unsigned NOT NULL DEFAULT '1',
  `max_team_size` tinyint unsigned NOT NULL DEFAULT '4',
  `max_students` smallint unsigned NOT NULL DEFAULT '60',
  `max_groups` smallint unsigned NOT NULL DEFAULT '20',
  `require_outline` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0: không bắt buộc duyệt đề cương trước nộp cuối kỳ; 1: bắt buộc',
  `allow_lineage_inheritance` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'Cho phép kế thừa từ đồ án trước qua parent_registration_id',
  `enroll_open_at` datetime DEFAULT NULL,
  `enroll_close_at` datetime DEFAULT NULL,
  `status` enum('draft','open','in_progress','closed','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_course_sections_code_round` (`section_code`, `round_id`),
  KEY `idx_cs_course_round` (`course_id`, `round_id`),
  KEY `idx_cs_lecturer` (`lecturer_id`),
  KEY `idx_cs_examiner` (`examiner_id`),
  KEY `idx_cs_round_status` (`round_id`, `status`),
  KEY `idx_cs_created_by` (`created_by`),
  CONSTRAINT `fk_cs_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_cs_round` FOREIGN KEY (`round_id`) REFERENCES `registration_rounds` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_cs_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_cs_examiner` FOREIGN KEY (`examiner_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_cs_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_cs_team_size` CHECK ((`min_team_size` >= 1 AND `max_team_size` <= 4 AND `min_team_size` <= `max_team_size`)),
  CONSTRAINT `chk_cs_capacity` CHECK ((`max_students` >= 1 AND `max_groups` >= 1)),
  CONSTRAINT `chk_cs_weights` CHECK ((`supervisor_weight` >= 0.00 AND `examiner_weight` >= 0.00 AND (`supervisor_weight` + `examiner_weight`) = 1.00)),
  CONSTRAINT `chk_cs_examiner_distinct` CHECK ((`examiner_id` IS NULL OR `examiner_id` <> `lecturer_id`)),
  CONSTRAINT `chk_cs_dual_mode` CHECK ((`grading_mode` <> 'DUAL_EXAMINER' OR `examiner_weight` > 0.00))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lớp học phần Đồ án tín chỉ theo học kỳ';

CREATE TABLE `course_section_enrollments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `section_id` int NOT NULL,
  `student_id` int NOT NULL,
  `status` enum('enrolled','dropped','completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enrolled',
  `enrolled_by` int DEFAULT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cse_section_student` (`section_id`, `student_id`),
  KEY `idx_cse_student_status` (`student_id`, `status`),
  KEY `idx_cse_enrolled_by` (`enrolled_by`),
  CONSTRAINT `fk_cse_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cse_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cse_enroller` FOREIGN KEY (`enrolled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh sách sinh viên ghi danh lớp học phần Đồ án';

CREATE TABLE `project_groups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `section_id` int NOT NULL,
  `group_code` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Mã nhóm hiển thị (VD: G01)',
  `group_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `join_code` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Mã mời tham gia nhóm trong lớp học phần',
  `leader_student_id` int NOT NULL,
  `topic_id` int DEFAULT NULL,
  `max_members` tinyint unsigned NOT NULL DEFAULT '4',
  `status` enum('forming','locked','completed','dissolved') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'forming',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pg_section_code` (`section_id`, `group_code`),
  UNIQUE KEY `uq_pg_section_join_code` (`section_id`, `join_code`),
  KEY `idx_pg_leader` (`leader_student_id`),
  KEY `idx_pg_topic` (`topic_id`),
  CONSTRAINT `fk_pg_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pg_leader` FOREIGN KEY (`leader_student_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pg_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_pg_max_members` CHECK ((`max_members` >= 1 AND `max_members` <= 4))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhóm thực hiện đồ án học phần (1-4 sinh viên)';

CREATE TABLE `project_group_members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` int NOT NULL,
  `section_id` int NOT NULL COMMENT 'Phi chuẩn hóa có kiểm soát để khóa 1 SV tối đa 1 nhóm active trong 1 lớp học phần',
  `student_id` int NOT NULL,
  `role` enum('leader','member') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `contribution_weight` decimal(5,2) NOT NULL DEFAULT '100.00' COMMENT 'Hệ số đóng góp cá nhân (0.00 - 150.00%)',
  `status` enum('active','left','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `active_member_guard` varchar(64) GENERATED ALWAYS AS (
    IF(`status` = 'active', CONCAT(`student_id`, ':', `section_id`), NULL)
  ) VIRTUAL,
  `joined_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `left_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pgm_group_student` (`group_id`, `student_id`),
  UNIQUE KEY `uq_pgm_active_student_section` (`active_member_guard`),
  KEY `idx_pgm_student` (`student_id`),
  KEY `idx_pgm_section` (`section_id`),
  CONSTRAINT `fk_pgm_group` FOREIGN KEY (`group_id`) REFERENCES `project_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pgm_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pgm_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_pgm_weight` CHECK ((`contribution_weight` >= 0.00 AND `contribution_weight` <= 150.00))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thành viên nhóm đồ án học phần';

-- ----------------------------------------------------------------------------
-- 2. MỞ RỘNG CỘNG THÊM & TƯƠNG THÍCH NGƯỢC TRÊN CÁC BẢNG HIỆN HỮU
-- ----------------------------------------------------------------------------

-- 2.1 topics: thêm 'course_project' vào ENUM type + nullable course_id, section_id
ALTER TABLE `topics`
  MODIFY COLUMN `type` enum('thesis','internship','course_project') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thesis',
  ADD COLUMN `course_id` int DEFAULT NULL AFTER `type`,
  ADD COLUMN `section_id` int DEFAULT NULL AFTER `course_id`,
  ADD KEY `idx_topics_type_section` (`type`, `section_id`),
  ADD KEY `idx_topics_course` (`course_id`),
  ADD CONSTRAINT `fk_topics_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_topics_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE SET NULL;

-- 2.2 grades: thêm 'course_project' vào ENUM type + cột phân hóa điểm nhóm/cá nhân
ALTER TABLE `grades`
  MODIFY COLUMN `type` enum('thesis','internship','b2b','course_project') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thesis',
  ADD COLUMN `group_base_score` decimal(4,2) DEFAULT NULL COMMENT 'Điểm nền chung của nhóm đồ án' AFTER `final_score`,
  ADD COLUMN `individual_adjustment` decimal(4,2) DEFAULT NULL COMMENT 'Điều chỉnh điểm cá nhân (+/-) so với điểm nền nhóm' AFTER `group_base_score`,
  ADD COLUMN `grading_mode` enum('SUPERVISOR_ONLY','DUAL_EXAMINER','COUNCIL_QD369') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `individual_adjustment`;

-- 2.3 registrations: thêm nullable section_id, group_id, parent_registration_id
--     + cột sinh chống trùng lặp song song theo section_id (NULL cho thesis/internship)
ALTER TABLE `registrations`
  ADD COLUMN `section_id` int DEFAULT NULL AFTER `round_id`,
  ADD COLUMN `group_id` int DEFAULT NULL AFTER `section_id`,
  ADD COLUMN `parent_registration_id` int DEFAULT NULL COMMENT 'Kế thừa liên học kỳ (ĐA1 -> ĐA2 -> ĐA3 -> KLTN)' AFTER `group_id`,
  ADD COLUMN `active_section_student_guard` varchar(64) GENERATED ALWAYS AS (
    IF(`section_id` IS NOT NULL AND `status` IN ('pending', 'approved', 'in_progress'),
       CONCAT(`student_id`, ':', `section_id`),
       NULL)
  ) VIRTUAL AFTER `parent_registration_id`,
  ADD UNIQUE KEY `uq_reg_active_student_section` (`active_section_student_guard`),
  ADD KEY `idx_reg_section` (`section_id`),
  ADD KEY `idx_reg_group` (`group_id`),
  ADD KEY `idx_reg_parent` (`parent_registration_id`),
  ADD CONSTRAINT `fk_reg_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_reg_group` FOREIGN KEY (`group_id`) REFERENCES `project_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reg_parent` FOREIGN KEY (`parent_registration_id`) REFERENCES `registrations` (`id`) ON DELETE SET NULL;

-- 2.4 thesis_milestones: chuyển phase_name từ ENUM cứng sang VARCHAR(100)
--     để giữ nguyên 4 giá trị KLTN cũ và mở linh hoạt milestone đồ án học phần
ALTER TABLE `thesis_milestones`
  MODIFY COLUMN `phase_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
