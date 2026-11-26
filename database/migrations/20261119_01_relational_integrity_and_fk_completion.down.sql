-- Rollback for 20261119_01_relational_integrity_and_fk_completion.up.sql

ALTER TABLE `thesis_milestones`
  DROP INDEX `uq_milestone_reg_phase`;

ALTER TABLE `enterprise_weekly_reports`
  DROP INDEX `uq_ent_weekly_report_intern_week`;

ALTER TABLE `weekly_reports`
  DROP INDEX `uq_weekly_report_reg_week`;

ALTER TABLE `topics`
  DROP FOREIGN KEY `fk_topics_creator`,
  DROP INDEX `idx_topics_creator`;

ALTER TABLE `submissions`
  DROP FOREIGN KEY `fk_submissions_internship`,
  DROP INDEX `idx_submissions_internship`;

ALTER TABLE `research_achievements`
  DROP FOREIGN KEY `fk_research_internship`,
  DROP FOREIGN KEY `fk_research_registration`,
  DROP INDEX `idx_research_internship`,
  DROP INDEX `idx_research_registration`;

ALTER TABLE `introduction_letters`
  DROP FOREIGN KEY `fk_intro_letters_topic_app`,
  DROP INDEX `idx_intro_letters_topic_app`;

ALTER TABLE `defenses`
  DROP FOREIGN KEY `fk_defenses_council`,
  DROP INDEX `idx_defenses_council`;

ALTER TABLE `registration_rounds`
  DROP FOREIGN KEY `fk_registration_rounds_creator`,
  DROP INDEX `idx_registration_rounds_creator`,
  DROP COLUMN `created_by`;

ALTER TABLE `jobs`
  DROP FOREIGN KEY `fk_jobs_creator`,
  DROP INDEX `idx_jobs_queue_available`,
  DROP INDEX `idx_jobs_creator`,
  DROP COLUMN `created_by`;

ALTER TABLE `background_jobs`
  DROP FOREIGN KEY `fk_background_jobs_trigger`,
  DROP INDEX `idx_background_jobs_trigger`,
  DROP COLUMN `triggered_by`;

ALTER TABLE `mail_queue`
  DROP FOREIGN KEY `fk_mail_queue_user`,
  DROP INDEX `idx_mail_queue_user`,
  DROP COLUMN `user_id`;

ALTER TABLE `password_resets`
  DROP FOREIGN KEY `fk_password_resets_user`,
  DROP INDEX `idx_password_resets_token`,
  DROP INDEX `idx_password_resets_email`,
  DROP INDEX `idx_password_resets_user`,
  DROP COLUMN `user_id`;

ALTER TABLE `system_settings`
  DROP FOREIGN KEY `fk_system_settings_updater`,
  DROP INDEX `idx_system_settings_updated_by`,
  DROP COLUMN `updated_by`;

ALTER TABLE `documents`
  DROP FOREIGN KEY `fk_documents_creator`,
  DROP FOREIGN KEY `fk_documents_template`,
  DROP INDEX `idx_documents_creator`,
  DROP INDEX `idx_documents_template`,
  DROP COLUMN `created_by`,
  DROP COLUMN `template_id`;

ALTER TABLE `document_templates`
  DROP FOREIGN KEY `fk_doc_templates_creator`,
  DROP INDEX `idx_doc_templates_creator`,
  DROP COLUMN `created_by`;

ALTER TABLE `announcements`
  DROP FOREIGN KEY `fk_announcements_creator`,
  DROP INDEX `idx_announcements_created_by`,
  DROP COLUMN `created_by`;

ALTER TABLE `audit_logs`
  DROP FOREIGN KEY `fk_audit_logs_user`,
  DROP INDEX `idx_audit_entity`,
  DROP INDEX `idx_audit_user_created`,
  MODIFY COLUMN `user_id` int NOT NULL;

ALTER TABLE `ai_feedbacks`
  DROP FOREIGN KEY `fk_ai_feedback_topic`,
  DROP FOREIGN KEY `fk_ai_feedback_student`,
  DROP INDEX `idx_ai_feedback_topic`,
  DROP INDEX `idx_ai_feedback_student_topic`;

ALTER TABLE `topic_transfer_requests`
  DROP FOREIGN KEY `fk_ttr_new_lecturer`,
  DROP FOREIGN KEY `fk_ttr_old_lecturer`,
  DROP FOREIGN KEY `fk_ttr_new_topic`,
  DROP FOREIGN KEY `fk_ttr_old_topic`,
  DROP FOREIGN KEY `fk_ttr_registration`,
  DROP INDEX `idx_ttr_new_lecturer`,
  DROP INDEX `idx_ttr_old_lecturer`,
  DROP INDEX `idx_ttr_new_topic`,
  DROP INDEX `idx_ttr_old_topic`,
  DROP INDEX `idx_ttr_registration`;

ALTER TABLE `tsa_records` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `security_vault_logs` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `research_achievements` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `preferences` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `plagiarism_scans` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `password_resets` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `jobs` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `internship_placements` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `councils` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `council_assignments` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `ai_suggestions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
