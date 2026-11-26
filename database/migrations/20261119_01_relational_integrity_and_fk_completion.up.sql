-- Operator authorization: 2026-11-19 ("Phê duyệt nâng cấp Schema CSDL thật")
-- Purpose:
--   1. Connect all isolated tables via physical FOREIGN KEY constraints (0 isolated tables in 57-table schema).
--   2. Complete missing FOREIGN KEY constraints on secondary *_id columns (defenses, introduction_letters, research_achievements, submissions, topics).
--   3. Add mandatory business UNIQUE constraints (weekly_reports, enterprise_weekly_reports, thesis_milestones) and secondary indexes.
--   4. Unify all remaining utf8mb4_general_ci tables to utf8mb4_unicode_ci.

-- 1. Unify collation on legacy utf8mb4_general_ci tables to utf8mb4_unicode_ci
ALTER TABLE `ai_suggestions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `council_assignments` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `councils` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `internship_placements` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `jobs` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `password_resets` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `plagiarism_scans` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `preferences` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `research_achievements` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `security_vault_logs` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `tsa_records` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Connect previously isolated tables with existing foreign-key columns
ALTER TABLE `topic_transfer_requests`
  ADD KEY `idx_ttr_registration` (`registration_id`),
  ADD KEY `idx_ttr_old_topic` (`old_topic_id`),
  ADD KEY `idx_ttr_new_topic` (`new_topic_id`),
  ADD KEY `idx_ttr_old_lecturer` (`old_lecturer_id`),
  ADD KEY `idx_ttr_new_lecturer` (`new_lecturer_id`),
  ADD CONSTRAINT `fk_ttr_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ttr_old_topic` FOREIGN KEY (`old_topic_id`) REFERENCES `topics` (`id`),
  ADD CONSTRAINT `fk_ttr_new_topic` FOREIGN KEY (`new_topic_id`) REFERENCES `topics` (`id`),
  ADD CONSTRAINT `fk_ttr_old_lecturer` FOREIGN KEY (`old_lecturer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_ttr_new_lecturer` FOREIGN KEY (`new_lecturer_id`) REFERENCES `users` (`id`);

ALTER TABLE `ai_feedbacks`
  ADD KEY `idx_ai_feedback_student_topic` (`student_id`, `topic_id`),
  ADD KEY `idx_ai_feedback_topic` (`topic_id`),
  ADD CONSTRAINT `fk_ai_feedback_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ai_feedback_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE;

ALTER TABLE `audit_logs`
  MODIFY COLUMN `user_id` int NULL DEFAULT NULL,
  ADD KEY `idx_audit_user_created` (`user_id`, `created_at`),
  ADD KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  ADD CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 3. Connect remaining standalone tables with nullable actor / template foreign keys
ALTER TABLE `announcements`
  ADD COLUMN `created_by` int NULL DEFAULT NULL,
  ADD KEY `idx_announcements_created_by` (`created_by`),
  ADD CONSTRAINT `fk_announcements_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `document_templates`
  ADD COLUMN `created_by` int NULL DEFAULT NULL,
  ADD KEY `idx_doc_templates_creator` (`created_by`),
  ADD CONSTRAINT `fk_doc_templates_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `documents`
  ADD COLUMN `template_id` int NULL DEFAULT NULL,
  ADD COLUMN `created_by` int NULL DEFAULT NULL,
  ADD KEY `idx_documents_template` (`template_id`),
  ADD KEY `idx_documents_creator` (`created_by`),
  ADD CONSTRAINT `fk_documents_template` FOREIGN KEY (`template_id`) REFERENCES `document_templates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_documents_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `system_settings`
  ADD COLUMN `updated_by` int NULL DEFAULT NULL,
  ADD KEY `idx_system_settings_updated_by` (`updated_by`),
  ADD CONSTRAINT `fk_system_settings_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `password_resets`
  ADD COLUMN `user_id` int NULL DEFAULT NULL,
  ADD KEY `idx_password_resets_user` (`user_id`),
  ADD KEY `idx_password_resets_email` (`email`),
  ADD KEY `idx_password_resets_token` (`token`),
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `mail_queue`
  ADD COLUMN `user_id` int NULL DEFAULT NULL,
  ADD KEY `idx_mail_queue_user` (`user_id`),
  ADD CONSTRAINT `fk_mail_queue_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `background_jobs`
  ADD COLUMN `triggered_by` int NULL DEFAULT NULL,
  ADD KEY `idx_background_jobs_trigger` (`triggered_by`),
  ADD CONSTRAINT `fk_background_jobs_trigger` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `jobs`
  ADD COLUMN `created_by` int NULL DEFAULT NULL,
  ADD KEY `idx_jobs_creator` (`created_by`),
  ADD KEY `idx_jobs_queue_available` (`queue`, `available_at`),
  ADD CONSTRAINT `fk_jobs_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `registration_rounds`
  ADD COLUMN `created_by` int NULL DEFAULT NULL,
  ADD KEY `idx_registration_rounds_creator` (`created_by`),
  ADD CONSTRAINT `fk_registration_rounds_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 4. Complete missing foreign keys on secondary *_id columns of existing tables
ALTER TABLE `defenses`
  ADD KEY `idx_defenses_council` (`council_id`),
  ADD CONSTRAINT `fk_defenses_council` FOREIGN KEY (`council_id`) REFERENCES `defense_councils` (`id`) ON DELETE SET NULL;

ALTER TABLE `introduction_letters`
  ADD KEY `idx_intro_letters_topic_app` (`topic_application_id`),
  ADD CONSTRAINT `fk_intro_letters_topic_app` FOREIGN KEY (`topic_application_id`) REFERENCES `topic_applications` (`id`) ON DELETE SET NULL;

ALTER TABLE `research_achievements`
  ADD KEY `idx_research_registration` (`registration_id`),
  ADD KEY `idx_research_internship` (`internship_id`),
  ADD CONSTRAINT `fk_research_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_research_internship` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE SET NULL;

ALTER TABLE `submissions`
  ADD KEY `idx_submissions_internship` (`internship_id`),
  ADD CONSTRAINT `fk_submissions_internship` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE SET NULL;

ALTER TABLE `topics`
  ADD KEY `idx_topics_creator` (`creator_id`),
  ADD CONSTRAINT `fk_topics_creator` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 5. Add mandatory domain uniqueness constraints
ALTER TABLE `weekly_reports`
  ADD UNIQUE KEY `uq_weekly_report_reg_week` (`registration_id`, `week_number`);

ALTER TABLE `enterprise_weekly_reports`
  ADD UNIQUE KEY `uq_ent_weekly_report_intern_week` (`internship_id`, `week_number`);

ALTER TABLE `thesis_milestones`
  ADD UNIQUE KEY `uq_milestone_reg_phase` (`reg_id`, `phase_order`);
