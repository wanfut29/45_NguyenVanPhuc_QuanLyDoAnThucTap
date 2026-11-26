# DATABASE_DICTIONARY — canonical 57-table physical schema (SCHEMA-CANON-V3)

- Canonical Schema File: `database/schema_canon_v3.sql`
- Canonical Schema SHA-256: `B65CC65032D0098B3FDDB80802EA25997B3A9868CE109273BD170016BC38FD24`
- Archival Baseline Snapshot: `docs/system/database/schema_dump_current.sql` (53 tables, 491 columns, SHA-256 `5A52410370CA51F65E90CEEE1FD225B180905E1CDE333EA9CD4F625A01DE2B6A`)
- Provenance: Verified on MySQL 8.0.46 (`database/migrations/20261119_01_relational_integrity_and_fk_completion.up.sql` & `.down.sql`), database `smart_thesis`.
- Coverage: **57/57 base tables**, **545/545 columns**, **100 physical `FOREIGN KEY` constraints** (98 unique entity relationships, 0 isolated tables, 100% `utf8mb4_unicode_ci`); views: 0.
- Authority labels: operational tables are authoritative for institutional facts (`SCHOOL_AUTHORITATIVE`); AI scores (`ai_suggestions`, `ai_feedbacks`) are non-authoritative decision support; audit/signature/TSA/credential rows (`academic_credentials`, `document_signatures`, `tsa_records`, `copyright_ledger`) are post-fact cryptographic provenance evidence, not academic decisions.

Physical constraints below are transcribed directly from `database/schema_canon_v3.sql`.

## `academic_assessment_records`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | YES | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| actor_id | int | NO | (none) | NO | users.id | YES | Physical `actor_id` field; business meaning follows Defense/Evaluation source context. |
| kind | varchar(40) | NO | (none) | NO | — | YES | Physical `kind` field; business meaning follows Defense/Evaluation source context. |
| assessor_role | varchar(30) | YES | NULL | NO | — | NO | Physical `assessor_role` field; business meaning follows Defense/Evaluation source context. |
| policy_version | varchar(80) | NO | (none) | NO | — | NO | Physical `policy_version` field; business meaning follows Defense/Evaluation source context. |
| version | int | NO | (none) | NO | — | YES | Physical `version` field; business meaning follows Defense/Evaluation source context. |
| state | enum('SUBMITTED','APPROVED') | NO | (none) | NO | — | NO | Physical `state` field; business meaning follows Defense/Evaluation source context. |
| content | json | NO | (none) | NO | — | NO | Physical `content` field; business meaning follows Defense/Evaluation source context. |
| content_hash | char(64) | NO | (none) | NO | — | NO | Physical `content_hash` field; business meaning follows Defense/Evaluation source context. |
| submitted_at | datetime | NO | (none) | NO | — | NO | Physical `submitted_at` field; business meaning follows Defense/Evaluation source context. |
| approved_by | int | YES | NULL | NO | users.id | NO | Physical `approved_by` field; business meaning follows Defense/Evaluation source context. |
| approved_at | datetime | YES | NULL | NO | — | NO | Physical `approved_at` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_assessment_version` (`registration_id`,`kind`,`actor_id`,`version`)`
- `KEY `idx_assessment_reg_state` (`registration_id`,`kind`,`state`)`
- `KEY `fk_assessment_actor` (`actor_id`)`
- `KEY `fk_assessment_approver` (`approved_by`)`
- `CONSTRAINT `fk_assessment_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_assessment_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_assessment_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`
- `CONSTRAINT `chk_assessment_approval` CHECK (((`state` <> _utf8mb4'APPROVED') or ((`approved_by` is not null) and (`approved_at` is not null))))`
- `CONSTRAINT `chk_assessment_version` CHECK ((`version` > 0))`

## `academic_credentials`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| registration_id | int | NO | (none) | NO | registrations.id | YES | Physical `registration_id` field; business meaning follows Trust/Security source context. |
| version | int | NO | '1' | NO | — | YES | Physical `version` field; business meaning follows Trust/Security source context. |
| status | enum('NOT_ELIGIBLE','BUILDING','GRADUATION_CONFIRMED','ISSUED','ACTIVE') | NO | (none) | NO | — | NO | Physical `status` field; business meaning follows Trust/Security source context. |
| confirmed_by | int | YES | NULL | NO | users.id | NO | Physical `confirmed_by` field; business meaning follows Trust/Security source context. |
| confirmed_at | datetime | YES | NULL | NO | — | NO | Physical `confirmed_at` field; business meaning follows Trust/Security source context. |
| issued_by | int | YES | NULL | NO | users.id | NO | Physical `issued_by` field; business meaning follows Trust/Security source context. |
| issued_at | datetime | YES | NULL | NO | — | NO | Physical `issued_at` field; business meaning follows Trust/Security source context. |
| activated_by | int | YES | NULL | NO | users.id | NO | Physical `activated_by` field; business meaning follows Trust/Security source context. |
| activated_at | datetime | YES | NULL | NO | — | NO | Physical `activated_at` field; business meaning follows Trust/Security source context. |
| verification_id | char(64) | YES | NULL | NO | — | YES | Physical `verification_id` field; business meaning follows Trust/Security source context. |
| snapshot | json | YES | NULL | NO | — | NO | Physical `snapshot` field; business meaning follows Trust/Security source context. |
| snapshot_hash | char(64) | YES | NULL | NO | — | NO | Physical `snapshot_hash` field; business meaning follows Trust/Security source context. |
| signature | json | YES | NULL | NO | — | NO | Physical `signature` field; business meaning follows Trust/Security source context. |
| created_at | datetime | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_credential_version` (`registration_id`,`version`)`
- `UNIQUE KEY `uq_credential_public_id` (`verification_id`)`
- `KEY `idx_credential_state` (`status`,`registration_id`)`
- `KEY `fk_credential_confirmed_by` (`confirmed_by`)`
- `KEY `fk_credential_issued_by` (`issued_by`)`
- `KEY `fk_credential_activated_by` (`activated_by`)`
- `CONSTRAINT `fk_credential_activated_by` FOREIGN KEY (`activated_by`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_credential_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_credential_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_credential_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`
- `CONSTRAINT `chk_credential_active` CHECK (((`status` <> _utf8mb4'ACTIVE') or ((`activated_at` is not null) and (`activated_by` is not null))))`
- `CONSTRAINT `chk_credential_issuance` CHECK (((`status` not in (_utf8mb4'ISSUED',_utf8mb4'ACTIVE')) or ((`snapshot` is not null) and (`snapshot_hash` is not null) and (`signature` is not null) and (`issued_at` is not null) and (`issued_by` is not null) and (`confirmed_at` is not null) and (`confirmed_by` is not null) and (`verification_id` is not null))))`
- `CONSTRAINT `chk_credential_version` CHECK ((`version` > 0))`

## `ai_feedbacks`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Operations/AI source context. |
| topic_id | int | NO | (none) | NO | topics.id | NO | Physical `topic_id` field; business meaning follows Operations/AI source context. |
| prompt_text | text | NO | (none) | NO | — | NO | Physical `prompt_text` field; business meaning follows Operations/AI source context. |
| is_relevant | tinyint(1) | NO | (none) | NO | — | NO | Physical `is_relevant` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `prompt_idx` (`prompt_text`(255))`
- `KEY `idx_ai_feedback_student_topic` (`student_id`,`topic_id`)`
- `KEY `idx_ai_feedback_topic` (`topic_id`)`
- `CONSTRAINT `fk_ai_feedback_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `fk_ai_feedback_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE`

## `ai_suggestions`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| student_id | int | YES | NULL | NO | users.id | NO | Physical `student_id` field; business meaning follows Operations/AI source context. |
| topic_id | int | YES | NULL | NO | topics.id | NO | Physical `topic_id` field; business meaning follows Operations/AI source context. |
| similarity_score | decimal(4,3) | YES | NULL | NO | — | NO | Physical `similarity_score` field; business meaning follows Operations/AI source context. |
| match_reason | text | YES | (none) | NO | — | NO | Physical `match_reason` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `topic_id` (`topic_id`)`
- `CONSTRAINT `ai_suggestions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `ai_suggestions_ibfk_2` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`)`

## `announcements`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| title | varchar(255) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Identity/Academic source context. |
| content | text | NO | (none) | NO | — | NO | Physical `content` field; business meaning follows Identity/Academic source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |
| deleted_at | timestamp | YES | NULL | NO | — | NO | Physical `deleted_at` field; business meaning follows Identity/Academic source context. |
| created_by | int | YES | NULL | NO | users.id | NO | Physical `created_by` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_announcements_created_by` (`created_by`)`
- `CONSTRAINT `fk_announcements_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `audit_logs`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| user_id | int | YES | NULL | NO | users.id | NO | Physical `user_id` field; business meaning follows Trust/Security source context. |
| action | varchar(255) | NO | (none) | NO | — | NO | Physical `action` field; business meaning follows Trust/Security source context. |
| entity_type | varchar(100) | NO | (none) | NO | — | NO | Physical `entity_type` field; business meaning follows Trust/Security source context. |
| entity_id | int | NO | (none) | NO | — | NO | Physical `entity_id` field; business meaning follows Trust/Security source context. |
| old_value | text | YES | (none) | NO | — | NO | Physical `old_value` field; business meaning follows Trust/Security source context. |
| new_value | text | YES | (none) | NO | — | NO | Physical `new_value` field; business meaning follows Trust/Security source context. |
| ip_address | varchar(45) | NO | (none) | NO | — | NO | Physical `ip_address` field; business meaning follows Trust/Security source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_audit_user_created` (`user_id`,`created_at`)`
- `KEY `idx_audit_entity` (`entity_type`,`entity_id`)`
- `CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `background_jobs`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| job_type | varchar(50) | NO | (none) | NO | — | NO | Physical `job_type` field; business meaning follows Operations/AI source context. |
| payload | longtext | NO | (none) | NO | — | NO | Physical `payload` field; business meaning follows Operations/AI source context. |
| status | enum('pending','processing','completed','failed') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Operations/AI source context. |
| error_message | text | YES | (none) | NO | — | NO | Physical `error_message` field; business meaning follows Operations/AI source context. |
| attempts | int | YES | '0' | NO | — | NO | Physical `attempts` field; business meaning follows Operations/AI source context. |
| available_at | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `available_at` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |
| updated_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `updated_at` field; business meaning follows Operations/AI source context. |
| triggered_by | int | YES | NULL | NO | users.id | NO | Physical `triggered_by` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_status` (`status`)`
- `KEY `idx_available` (`available_at`)`
- `KEY `idx_background_jobs_trigger` (`triggered_by`)`
- `CONSTRAINT `fk_background_jobs_trigger` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `cancel_requests`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Topics/Registration source context. |
| reason | text | NO | (none) | NO | — | NO | Physical `reason` field; business meaning follows Topics/Registration source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Topics/Registration source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `cancel_requests_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `code_fingerprints`

Owner/module: **Submission**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Submission source context. |
| submission_id | int | NO | (none) | NO | submissions.id | NO | Physical `submission_id` field; business meaning follows Submission source context. |
| fingerprint | bigint unsigned | NO | (none) | NO | — | NO | Physical `fingerprint` field; business meaning follows Submission source context. |
| file_name | varchar(255) | YES | NULL | NO | — | NO | Physical `file_name` field; business meaning follows Submission source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `submission_id` (`submission_id`)`
- `KEY `fingerprint` (`fingerprint`)`
- `CONSTRAINT `code_fingerprints_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE`

## `copyright_ledger`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| submission_id | int | NO | (none) | NO | submissions.id | NO | Physical `submission_id` field; business meaning follows Trust/Security source context. |
| file_hash | varchar(64) | NO | (none) | NO | — | NO | Physical `file_hash` field; business meaning follows Trust/Security source context. |
| digital_signature | text | NO | (none) | NO | — | NO | Physical `digital_signature` field; business meaning follows Trust/Security source context. |
| tsa_token | longtext | YES | (none) | NO | — | NO | Physical `tsa_token` field; business meaning follows Trust/Security source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `submission_id` (`submission_id`)`
- `KEY `file_hash` (`file_hash`)`
- `CONSTRAINT `copyright_ledger_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE`

## `council_assignments`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| council_id | int | NO | (none) | NO | councils.id | NO | Physical `council_id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| time_slot | time | NO | (none) | NO | — | NO | Physical `time_slot` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `council_id` (`council_id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `council_assignments_ibfk_1` FOREIGN KEY (`council_id`) REFERENCES `councils` (`id`)`
- `CONSTRAINT `council_assignments_ibfk_2` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`

## `council_members`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| council_id | int | NO | (none) | NO | defense_councils.id | YES | Physical `council_id` field; business meaning follows Defense/Evaluation source context. |
| lecturer_id | int | NO | (none) | NO | users.id | YES | Physical `lecturer_id` field; business meaning follows Defense/Evaluation source context. |
| role | enum('Chủ tịch','Phó chủ tịch','Thư ký','Thành viên') | NO | (none) | NO | — | NO | Physical `role` field; business meaning follows Defense/Evaluation source context. |
| role_in_council | enum('president','secretary','examiner','supervisor','member') | NO | (none) | NO | — | NO | Vai trò trong HĐ |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `unique_council_role` (`council_id`,`lecturer_id`) COMMENT 'Một GV chỉ có 1 vai trò trong 1 HĐ'`
- `KEY `lecturer_id` (`lecturer_id`)`
- `CONSTRAINT `council_members_ibfk_1` FOREIGN KEY (`council_id`) REFERENCES `defense_councils` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `council_members_ibfk_2` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `councils`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| name | varchar(255) | NO | (none) | NO | — | NO | Physical `name` field; business meaning follows Defense/Evaluation source context. |
| room | varchar(100) | YES | NULL | NO | — | NO | Physical `room` field; business meaning follows Defense/Evaluation source context. |
| defense_date | date | NO | (none) | NO | — | NO | Physical `defense_date` field; business meaning follows Defense/Evaluation source context. |
| session | enum('morning','afternoon') | YES | NULL | NO | — | NO | Physical `session` field; business meaning follows Defense/Evaluation source context. |
| location | varchar(100) | NO | (none) | NO | — | NO | Physical `location` field; business meaning follows Defense/Evaluation source context. |
| status | enum('draft','scheduled','completed') | YES | 'draft' | NO | — | NO | Physical `status` field; business meaning follows Defense/Evaluation source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`

## `defense_council_members`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| defense_id | int | NO | (none) | YES | defenses.id | YES | Physical `defense_id` field; business meaning follows Defense/Evaluation source context. |
| lecturer_id | int | NO | (none) | YES | users.id | YES | Physical `lecturer_id` field; business meaning follows Defense/Evaluation source context. |
| council_role | enum('Chủ tịch','Thư ký','Phản biện','Ủy viên') | NO | (none) | NO | — | NO | Physical `council_role` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`defense_id`,`lecturer_id`)`
- `KEY `lecturer_id` (`lecturer_id`)`
- `CONSTRAINT `defense_council_members_ibfk_1` FOREIGN KEY (`defense_id`) REFERENCES `defenses` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `defense_council_members_ibfk_2` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `defense_councils`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| council_name | varchar(255) | NO | (none) | NO | — | NO | Tên Hội đồng (VD: Hội đồng KTPM 01) |
| program_type | enum('standard','high_quality') | NO | (none) | NO | — | NO | Phân loại HĐ theo hệ đào tạo |
| defense_date | date | NO | (none) | NO | — | NO | Physical `defense_date` field; business meaning follows Defense/Evaluation source context. |
| session | enum('morning','afternoon') | YES | NULL | NO | — | NO | Physical `session` field; business meaning follows Defense/Evaluation source context. |
| time_slot | varchar(50) | NO | (none) | NO | — | NO | Ca bảo vệ (VD: 07:30 - 11:30) |
| room | varchar(100) | NO | (none) | NO | — | NO | Physical `room` field; business meaning follows Defense/Evaluation source context. |
| status | enum('scheduled','completed','cancelled') | YES | 'scheduled' | NO | — | NO | Physical `status` field; business meaning follows Defense/Evaluation source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Defense/Evaluation source context. |
| round_id | int | YES | NULL | NO | registration_rounds.id | YES | Physical `round_id` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_council_period` (`id`,`round_id`)`
- `KEY `idx_council_round` (`round_id`)`
- `CONSTRAINT `fk_council_round` FOREIGN KEY (`round_id`) REFERENCES `registration_rounds` (`id`)`

## `defense_schedules`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| defense_date | datetime | NO | (none) | NO | — | NO | Physical `defense_date` field; business meaning follows Defense/Evaluation source context. |
| location | varchar(100) | NO | (none) | NO | — | NO | Phòng bảo vệ |
| council_members | text | YES | (none) | NO | — | NO | Danh sách thành viên hội đồng |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `defense_schedules_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `defenses`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| council_id | int | YES | NULL | NO | defense_councils.id | NO | Physical `council_id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| defense_date | datetime | NO | (none) | NO | — | NO | Physical `defense_date` field; business meaning follows Defense/Evaluation source context. |
| location | varchar(150) | NO | (none) | NO | — | NO | Physical `location` field; business meaning follows Defense/Evaluation source context. |
| status | enum('scheduled','completed','cancelled') | YES | 'scheduled' | NO | — | NO | Physical `status` field; business meaning follows Defense/Evaluation source context. |
| deleted_at | timestamp | YES | NULL | NO | — | NO | Physical `deleted_at` field; business meaning follows Defense/Evaluation source context. |
| dean_approval_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `dean_approval_status` field; business meaning follows Defense/Evaluation source context. |
| dean_signature_token | varchar(255) | YES | NULL | NO | — | NO | Physical `dean_signature_token` field; business meaning follows Defense/Evaluation source context. |
| approved_at | datetime | YES | NULL | NO | — | NO | Physical `approved_at` field; business meaning follows Defense/Evaluation source context. |
| start_time | time | YES | NULL | NO | — | NO | Physical `start_time` field; business meaning follows Defense/Evaluation source context. |
| end_time | time | YES | NULL | NO | — | NO | Physical `end_time` field; business meaning follows Defense/Evaluation source context. |
| round_id | int | YES | NULL | NO | — | NO | Physical `round_id` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `KEY `idx_defense_registration_period` (`registration_id`,`round_id`)`
- `KEY `idx_defense_council_period` (`council_id`,`round_id`)`
- `KEY `idx_defenses_council` (`council_id`)`
- `CONSTRAINT `defenses_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `fk_defense_council_period` FOREIGN KEY (`council_id`, `round_id`) REFERENCES `defense_councils` (`id`, `round_id`)`
- `CONSTRAINT `fk_defense_registration_period` FOREIGN KEY (`registration_id`, `round_id`) REFERENCES `registrations` (`id`, `round_id`)`
- `CONSTRAINT `fk_defenses_council` FOREIGN KEY (`council_id`) REFERENCES `defense_councils` (`id`) ON DELETE SET NULL`

## `document_signatures`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| document_id | int | NO | (none) | NO | documents.id | NO | Physical `document_id` field; business meaning follows Trust/Security source context. |
| user_id | int | NO | (none) | NO | users.id | NO | Physical `user_id` field; business meaning follows Trust/Security source context. |
| role | varchar(50) | NO | (none) | NO | — | NO | Physical `role` field; business meaning follows Trust/Security source context. |
| signature_img_path | varchar(255) | NO | (none) | NO | — | NO | Physical `signature_img_path` field; business meaning follows Trust/Security source context. |
| step_order | tinyint | NO | (none) | NO | — | NO | Physical `step_order` field; business meaning follows Trust/Security source context. |
| previous_hash | varchar(64) | YES | NULL | NO | — | NO | Physical `previous_hash` field; business meaning follows Trust/Security source context. |
| file_hash | varchar(64) | NO | (none) | NO | — | NO | Physical `file_hash` field; business meaning follows Trust/Security source context. |
| signed_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `signed_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `document_id` (`document_id`)`
- `KEY `user_id` (`user_id`)`
- `CONSTRAINT `fk_doc_sig_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `fk_doc_sig_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `document_templates`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| template_name | varchar(255) | NO | (none) | NO | — | NO | Physical `template_name` field; business meaning follows Trust/Security source context. |
| html_content | longtext | NO | (none) | NO | — | NO | Physical `html_content` field; business meaning follows Trust/Security source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |
| created_by | int | YES | NULL | NO | users.id | NO | Physical `created_by` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_doc_templates_creator` (`created_by`)`
- `CONSTRAINT `fk_doc_templates_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `documents`

Owner/module: **Submission**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Submission source context. |
| title | varchar(255) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Submission source context. |
| content | longtext | YES | (none) | NO | — | NO | Physical `content` field; business meaning follows Submission source context. |
| html_content | longtext | YES | (none) | NO | — | NO | Physical `html_content` field; business meaning follows Submission source context. |
| status | enum('draft','waiting_signer_1','waiting_signer_2','finalized','completed') | YES | 'draft' | NO | — | NO | Physical `status` field; business meaning follows Submission source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Submission source context. |
| updated_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `updated_at` field; business meaning follows Submission source context. |
| template_id | int | YES | NULL | NO | document_templates.id | NO | Physical `template_id` field; business meaning follows Submission source context. |
| created_by | int | YES | NULL | NO | users.id | NO | Physical `created_by` field; business meaning follows Submission source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_documents_template` (`template_id`)`
- `KEY `idx_documents_creator` (`created_by`)`
- `CONSTRAINT `fk_documents_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `fk_documents_template` FOREIGN KEY (`template_id`) REFERENCES `document_templates` (`id`) ON DELETE SET NULL`

## `enterprise_evaluations`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| internship_id | int | NO | (none) | NO | enterprise_internships.id | NO | Physical `internship_id` field; business meaning follows Enterprise source context. |
| score_json | longtext | YES | (none) | NO | — | NO | Physical `score_json` field; business meaning follows Enterprise source context. |
| criteria_1 | tinyint | YES | NULL | NO | — | NO | Chấp hành nội quy |
| criteria_2 | tinyint | YES | NULL | NO | — | NO | Tuân thủ thời gian |
| criteria_3 | tinyint | YES | NULL | NO | — | NO | Thái độ ứng xử |
| criteria_4 | tinyint | YES | NULL | NO | — | NO | Bảo vệ tài sản |
| criteria_5 | tinyint | YES | NULL | NO | — | NO | An toàn lao động |
| criteria_6 | tinyint | YES | NULL | NO | — | NO | Làm việc độc lập |
| criteria_7 | tinyint | YES | NULL | NO | — | NO | Làm việc theo nhóm |
| criteria_8 | tinyint | YES | NULL | NO | — | NO | Năng động tích cực |
| criteria_9 | tinyint | YES | NULL | NO | — | NO | Tìm hiểu chuyên môn |
| criteria_10 | tinyint | YES | NULL | NO | — | NO | Cập nhật vấn đề |
| criteria_11 | tinyint | YES | NULL | NO | — | NO | Hoàn thành công việc |
| criteria_12 | tinyint | YES | NULL | NO | — | NO | Viết báo cáo |
| criteria_13 | tinyint | YES | NULL | NO | — | NO | Nhận thức vấn đề |
| total_score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `total_score` field; business meaning follows Enterprise source context. |
| comment | text | YES | (none) | NO | — | NO | Physical `comment` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `internship_id` (`internship_id`)`
- `CONSTRAINT `enterprise_evaluations_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `enterprise_evaluations_chk_1` CHECK (json_valid(`score_json`))`

## `enterprise_internships`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Enterprise source context. |
| topic_id | int | YES | NULL | NO | enterprise_topics.id | NO | Physical `topic_id` field; business meaning follows Enterprise source context. |
| score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `score` field; business meaning follows Enterprise source context. |
| comment | text | YES | (none) | NO | — | NO | Physical `comment` field; business meaning follows Enterprise source context. |
| digital_signature_hash | varchar(255) | YES | NULL | NO | — | NO | Physical `digital_signature_hash` field; business meaning follows Enterprise source context. |
| status | enum('ongoing','completed','revoked','suspended','approved') | YES | 'ongoing' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| signed_at | datetime | YES | NULL | NO | — | NO | Physical `signed_at` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| is_locked | tinyint(1) | YES | '0' | NO | — | NO | Physical `is_locked` field; business meaning follows Enterprise source context. |
| digital_signature | varchar(256) | YES | NULL | NO | — | NO | Physical `digital_signature` field; business meaning follows Enterprise source context. |
| penalty_level | int | YES | '0' | NO | — | NO | Physical `penalty_level` field; business meaning follows Enterprise source context. |
| grading_status | enum('pending','finalized','flagged') | YES | 'pending' | NO | — | NO | Physical `grading_status` field; business meaning follows Enterprise source context. |
| tp3_proof_url | varchar(255) | YES | NULL | NO | — | NO | Physical `tp3_proof_url` field; business meaning follows Enterprise source context. |
| tp3_status | enum('pending','approved','rejected') | NO | 'pending' | NO | — | NO | Physical `tp3_status` field; business meaning follows Enterprise source context. |
| registration_id | int | YES | NULL | NO | registrations.id | YES | Physical `registration_id` field; business meaning follows Enterprise source context. |
| application_id | int | YES | NULL | NO | topic_applications.id | YES | Physical `application_id` field; business meaning follows Enterprise source context. |
| start_date | date | YES | NULL | NO | — | NO | Physical `start_date` field; business meaning follows Enterprise source context. |
| end_date | date | YES | NULL | NO | — | NO | Physical `end_date` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_ei_registration` (`registration_id`)`
- `UNIQUE KEY `uq_ei_application` (`application_id`)`
- `KEY `enterprise_id` (`enterprise_id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `topic_id` (`topic_id`)`
- `CONSTRAINT `enterprise_internships_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `enterprise_internships_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `enterprise_internships_ibfk_3` FOREIGN KEY (`topic_id`) REFERENCES `enterprise_topics` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `fk_ei_application` FOREIGN KEY (`application_id`) REFERENCES `topic_applications` (`id`)`
- `CONSTRAINT `fk_ei_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`
- `CONSTRAINT `chk_ei_period` CHECK (((`end_date` is null) or ((`start_date` is not null) and (`end_date` >= `start_date`))))`

## `enterprise_memberships`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| account_id | int | NO | (none) | NO | users.id | YES | Physical `account_id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | YES | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| membership_role | enum('REPRESENTATIVE') | NO | 'REPRESENTATIVE' | NO | — | NO | Physical `membership_role` field; business meaning follows Enterprise source context. |
| status | enum('active','inactive') | NO | 'active' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| created_at | datetime | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| created_by | int | NO | (none) | NO | users.id | NO | Physical `created_by` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_membership_account_enterprise` (`account_id`,`enterprise_id`)`
- `KEY `idx_membership_resolve` (`account_id`,`status`)`
- `KEY `fk_membership_enterprise` (`enterprise_id`)`
- `KEY `fk_membership_creator` (`created_by`)`
- `CONSTRAINT `fk_membership_account` FOREIGN KEY (`account_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_membership_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_membership_enterprise` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`)`

## `enterprise_reviews`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| rating | tinyint | YES | NULL | NO | — | NO | Physical `rating` field; business meaning follows Enterprise source context. |
| reason_type | enum('NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL','GOOD_EXPERIENCE') | YES | NULL | NO | — | NO | Physical `reason_type` field; business meaning follows Enterprise source context. |
| comment | text | YES | (none) | NO | — | NO | Physical `comment` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_ent_rating` (`enterprise_id`,`rating`)`
- `CONSTRAINT `enterprise_reviews_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `enterprise_reviews_chk_1` CHECK ((`rating` between 1 and 5))`

## `enterprise_topics`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| title | varchar(255) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Enterprise source context. |
| description | text | YES | (none) | NO | — | NO | Physical `description` field; business meaning follows Enterprise source context. |
| skill_requirements | text | YES | (none) | NO | — | NO | Physical `skill_requirements` field; business meaning follows Enterprise source context. |
| budget_sponsored | decimal(15,2) | YES | '0.00' | NO | — | NO | Physical `budget_sponsored` field; business meaning follows Enterprise source context. |
| status | enum('pending','active','closed') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| skills_vector | longtext | YES | (none) | NO | — | NO | Vector yêu cầu kỹ năng phục vụ AI |
| audit_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `audit_status` field; business meaning follows Enterprise source context. |
| audit_comment | text | YES | (none) | NO | — | NO | Physical `audit_comment` field; business meaning follows Enterprise source context. |
| commitment_hash | varchar(255) | YES | NULL | NO | — | NO | Physical `commitment_hash` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `enterprise_id` (`enterprise_id`)`
- `CONSTRAINT `enterprise_topics_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `enterprise_topics_chk_1` CHECK (json_valid(`skills_vector`))`

## `enterprise_weekly_reports`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| internship_id | int | NO | (none) | NO | enterprise_internships.id | YES | Physical `internship_id` field; business meaning follows Enterprise source context. |
| week_number | int | NO | (none) | NO | — | YES | Physical `week_number` field; business meaning follows Enterprise source context. |
| report_paper | text | YES | (none) | NO | — | NO | Physical `report_paper` field; business meaning follows Enterprise source context. |
| report_product | text | YES | (none) | NO | — | NO | Physical `report_product` field; business meaning follows Enterprise source context. |
| file_path | varchar(255) | YES | NULL | NO | — | NO | Physical `file_path` field; business meaning follows Enterprise source context. |
| lecturer_comment | text | YES | (none) | NO | — | NO | Physical `lecturer_comment` field; business meaning follows Enterprise source context. |
| company_comment | text | YES | (none) | NO | — | NO | Physical `company_comment` field; business meaning follows Enterprise source context. |
| status | enum('pending','approved','revision_required') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| plagiarism_score | float | YES | NULL | NO | — | NO | Physical `plagiarism_score` field; business meaning follows Enterprise source context. |
| integrity_report_url | varchar(255) | YES | NULL | NO | — | NO | Physical `integrity_report_url` field; business meaning follows Enterprise source context. |
| enterprise_verified_status | enum('pending','verified','rejected') | YES | 'pending' | NO | — | NO | Physical `enterprise_verified_status` field; business meaning follows Enterprise source context. |
| enterprise_comment | text | YES | (none) | NO | — | NO | Physical `enterprise_comment` field; business meaning follows Enterprise source context. |
| verified_at | datetime | YES | NULL | NO | — | NO | Physical `verified_at` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_ent_weekly_report_intern_week` (`internship_id`,`week_number`)`
- `KEY `internship_id` (`internship_id`)`
- `KEY `idx_mentor_verify` (`enterprise_verified_status`)`
- `CONSTRAINT `enterprise_weekly_reports_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE CASCADE`

## `enterprises`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| name | varchar(255) | NO | (none) | NO | — | NO | Physical `name` field; business meaning follows Enterprise source context. |
| full_name_vn | varchar(255) | YES | NULL | NO | — | NO | Physical `full_name_vn` field; business meaning follows Enterprise source context. |
| tax_code | varchar(50) | NO | (none) | NO | — | YES | Physical `tax_code` field; business meaning follows Enterprise source context. |
| website_url | varchar(255) | YES | NULL | NO | — | NO | Physical `website_url` field; business meaning follows Enterprise source context. |
| email | varchar(255) | NO | (none) | NO | — | YES | Physical `email` field; business meaning follows Enterprise source context. |
| representative_name | varchar(255) | YES | NULL | NO | — | NO | Physical `representative_name` field; business meaning follows Enterprise source context. |
| rep_position | varchar(255) | YES | NULL | NO | — | NO | Physical `rep_position` field; business meaning follows Enterprise source context. |
| rep_phone | varchar(20) | YES | NULL | NO | — | NO | Physical `rep_phone` field; business meaning follows Enterprise source context. |
| address | text | YES | (none) | NO | — | NO | Physical `address` field; business meaning follows Enterprise source context. |
| status | enum('active','inactive') | YES | 'active' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| max_letters | int | YES | '5' | NO | — | NO | Physical `max_letters` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| trust_score | decimal(3,2) | YES | '5.00' | NO | — | NO | Điểm uy tín (0.00 - 5.00) |
| is_verified | tinyint(1) | YES | '0' | NO | — | NO | 0: Chưa xác thực, 1: Đã xác thực |
| license_path | varchar(255) | YES | NULL | NO | — | NO | Đường dẫn file giấy phép kinh doanh |
| seal_image_path | varchar(255) | YES | NULL | NO | — | NO | Physical `seal_image_path` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `tax_code` (`tax_code`)`
- `UNIQUE KEY `email` (`email`)`

## `exception_requests`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Identity/Academic source context. |
| reason | text | NO | (none) | NO | — | NO | Physical `reason` field; business meaning follows Identity/Academic source context. |
| proof_file | varchar(255) | NO | (none) | NO | — | NO | Physical `proof_file` field; business meaning follows Identity/Academic source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Identity/Academic source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `student_id` (`student_id`)`
- `CONSTRAINT `exception_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `exit_interviews`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Operations/AI source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Operations/AI source context. |
| internship_id | int | NO | (none) | NO | enterprise_internships.id | NO | Physical `internship_id` field; business meaning follows Operations/AI source context. |
| reason_type | enum('NOT_MATCH_MAJOR','TOXIC_ENVIRONMENT','PERSONAL') | NO | (none) | NO | — | NO | Physical `reason_type` field; business meaning follows Operations/AI source context. |
| detail_comment | text | YES | (none) | NO | — | NO | Physical `detail_comment` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `enterprise_id` (`enterprise_id`)`
- `KEY `internship_id` (`internship_id`)`
- `CONSTRAINT `exit_interviews_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `exit_interviews_ibfk_2` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`)`
- `CONSTRAINT `exit_interviews_ibfk_3` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`)`

## `grade_appeals`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Defense/Evaluation source context. |
| reason | text | NO | (none) | NO | — | NO | Physical `reason` field; business meaning follows Defense/Evaluation source context. |
| dean_comment | text | YES | (none) | NO | — | NO | Physical `dean_comment` field; business meaning follows Defense/Evaluation source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Defense/Evaluation source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `KEY `student_id` (`student_id`)`
- `CONSTRAINT `grade_appeals_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`
- `CONSTRAINT `grade_appeals_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`

## `grades`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| type | enum('thesis','internship','b2b') | NO | 'thesis' | NO | — | NO | Physical `type` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | YES | Mỗi đơn Khóa luận có 1 bảng điểm |
| tp1_score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `tp1_score` field; business meaning follows Defense/Evaluation source context. |
| tp2_score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `tp2_score` field; business meaning follows Defense/Evaluation source context. |
| tp3_score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `tp3_score` field; business meaning follows Defense/Evaluation source context. |
| tp4_score | decimal(4,2) | YES | NULL | NO | — | NO | Physical `tp4_score` field; business meaning follows Defense/Evaluation source context. |
| pre_defense_score | decimal(4,2) | YES | NULL | NO | — | NO | Điểm Tiền bảo vệ (Chỉ dùng cho Khóa luận) |
| supervisor_score | decimal(4,2) | YES | NULL | NO | — | NO | Điểm GV Hướng dẫn |
| examiner_score | decimal(4,2) | YES | NULL | NO | — | NO | Điểm GV Phản biện |
| council_score | decimal(4,2) | YES | NULL | NO | — | NO | Điểm Hội đồng đánh giá chung |
| final_score | decimal(4,2) | YES | NULL | NO | — | NO | Điểm Tổng kết cuối cùng |
| council_remark | text | YES | (none) | NO | — | NO | Physical `council_remark` field; business meaning follows Defense/Evaluation source context. |
| tp3_proof_url | varchar(255) | YES | NULL | NO | — | NO | Physical `tp3_proof_url` field; business meaning follows Defense/Evaluation source context. |
| score_1 | decimal(4,2) | YES | NULL | NO | — | NO | Physical `score_1` field; business meaning follows Defense/Evaluation source context. |
| score_2 | decimal(4,2) | YES | NULL | NO | — | NO | Physical `score_2` field; business meaning follows Defense/Evaluation source context. |
| score_3 | decimal(4,2) | YES | NULL | NO | — | NO | Physical `score_3` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `internship_placements`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Enterprise source context. |
| digital_signature | varchar(255) | YES | NULL | NO | — | NO | Physical `digital_signature` field; business meaning follows Enterprise source context. |
| signed_at | timestamp | YES | NULL | NO | — | NO | Physical `signed_at` field; business meaning follows Enterprise source context. |
| status | enum('pending','accepted','completed') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `enterprise_id` (`enterprise_id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `internship_placements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `internship_placements_ibfk_2` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`)`
- `CONSTRAINT `internship_placements_ibfk_3` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`

## `introduction_letters`

Owner/module: **Enterprise**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Enterprise source context. |
| qr_token | varchar(64) | YES | NULL | NO | — | YES | Physical `qr_token` field; business meaning follows Enterprise source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Enterprise source context. |
| enterprise_id | int | NO | (none) | NO | enterprises.id | NO | Physical `enterprise_id` field; business meaning follows Enterprise source context. |
| registration_id | int | YES | NULL | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Enterprise source context. |
| topic_application_id | int | YES | NULL | NO | topic_applications.id | NO | Physical `topic_application_id` field; business meaning follows Enterprise source context. |
| batch_number | varchar(50) | YES | NULL | NO | — | NO | Đợt cấp |
| status | enum('pending','issued','canceled','lost') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Enterprise source context. |
| reason_for_status | text | YES | (none) | NO | — | NO | Lý do hủy hoặc báo mất |
| issued_at | datetime | YES | NULL | NO | — | NO | Physical `issued_at` field; business meaning follows Enterprise source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Enterprise source context. |
| updated_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `updated_at` field; business meaning follows Enterprise source context. |
| sla_deadline | datetime | YES | NULL | NO | — | NO | Physical `sla_deadline` field; business meaning follows Enterprise source context. |
| onboarded_at | datetime | YES | NULL | NO | — | NO | Physical `onboarded_at` field; business meaning follows Enterprise source context. |
| onboarded_status | enum('pending','onboarded') | YES | 'pending' | NO | — | NO | Physical `onboarded_status` field; business meaning follows Enterprise source context. |
| acceptance_form_pdf | varchar(255) | YES | NULL | NO | — | NO | Physical `acceptance_form_pdf` field; business meaning follows Enterprise source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `qr_token` (`qr_token`)`
- `KEY `enterprise_id` (`enterprise_id`)`
- `KEY `registration_id` (`registration_id`)`
- `KEY `idx_student_status` (`student_id`,`status`)`
- `KEY `idx_intro_letters_topic_app` (`topic_application_id`)`
- `CONSTRAINT `fk_intro_letters_topic_app` FOREIGN KEY (`topic_application_id`) REFERENCES `topic_applications` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `introduction_letters_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `introduction_letters_ibfk_2` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`)`
- `CONSTRAINT `introduction_letters_ibfk_3` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)`

## `jobs`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| queue | varchar(255) | YES | 'default' | NO | — | NO | Physical `queue` field; business meaning follows Operations/AI source context. |
| payload | longtext | NO | (none) | NO | — | NO | Physical `payload` field; business meaning follows Operations/AI source context. |
| attempts | tinyint | YES | '0' | NO | — | NO | Physical `attempts` field; business meaning follows Operations/AI source context. |
| reserved_at | int | YES | NULL | NO | — | NO | Physical `reserved_at` field; business meaning follows Operations/AI source context. |
| available_at | int | NO | (none) | NO | — | NO | Physical `available_at` field; business meaning follows Operations/AI source context. |
| created_at | int | NO | (none) | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |
| created_by | int | YES | NULL | NO | users.id | NO | Physical `created_by` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_jobs_creator` (`created_by`)`
- `KEY `idx_jobs_queue_available` (`queue`,`available_at`)`
- `CONSTRAINT `fk_jobs_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `mail_queue`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| recipient_email | varchar(255) | NO | (none) | NO | — | NO | Physical `recipient_email` field; business meaning follows Operations/AI source context. |
| subject | varchar(255) | NO | (none) | NO | — | NO | Physical `subject` field; business meaning follows Operations/AI source context. |
| body | longtext | NO | (none) | NO | — | NO | Physical `body` field; business meaning follows Operations/AI source context. |
| priority | int | YES | '0' | NO | — | NO | Physical `priority` field; business meaning follows Operations/AI source context. |
| status | enum('pending','sending','sent','failed') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Operations/AI source context. |
| attempts | int | YES | '0' | NO | — | NO | Physical `attempts` field; business meaning follows Operations/AI source context. |
| error_message | text | YES | (none) | NO | — | NO | Physical `error_message` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |
| sent_at | datetime | YES | NULL | NO | — | NO | Physical `sent_at` field; business meaning follows Operations/AI source context. |
| user_id | int | YES | NULL | NO | users.id | NO | Physical `user_id` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_status_priority` (`status`,`priority`,`created_at`)`
- `KEY `idx_mail_queue_user` (`user_id`)`
- `CONSTRAINT `fk_mail_queue_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `notifications`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| user_id | int | NO | (none) | NO | users.id | NO | Physical `user_id` field; business meaning follows Operations/AI source context. |
| title | varchar(255) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Operations/AI source context. |
| message | text | NO | (none) | NO | — | NO | Physical `message` field; business meaning follows Operations/AI source context. |
| type | enum('success','warning','info','error') | YES | 'info' | NO | — | NO | Physical `type` field; business meaning follows Operations/AI source context. |
| link | varchar(255) | YES | '#' | NO | — | NO | Physical `link` field; business meaning follows Operations/AI source context. |
| is_read | tinyint(1) | YES | '0' | NO | — | NO | Physical `is_read` field; business meaning follows Operations/AI source context. |
| created_at | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `user_id` (`user_id`)`
- `CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `password_resets`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| email | varchar(255) | NO | (none) | NO | — | NO | Physical `email` field; business meaning follows Identity/Academic source context. |
| token | varchar(64) | NO | (none) | NO | — | NO | Physical `token` field; business meaning follows Identity/Academic source context. |
| expires_at | datetime | NO | (none) | NO | — | NO | Physical `expires_at` field; business meaning follows Identity/Academic source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |
| user_id | int | YES | NULL | NO | users.id | NO | Physical `user_id` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_password_resets_user` (`user_id`)`
- `KEY `idx_password_resets_email` (`email`)`
- `KEY `idx_password_resets_token` (`token`)`
- `CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `plagiarism_scans`

Owner/module: **Submission**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Submission source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Submission source context. |
| file_path | varchar(512) | NO | (none) | NO | — | NO | Physical `file_path` field; business meaning follows Submission source context. |
| similarity_score | decimal(5,2) | YES | NULL | NO | — | NO | Physical `similarity_score` field; business meaning follows Submission source context. |
| report_summary | longtext | YES | (none) | NO | — | NO | Physical `report_summary` field; business meaning follows Submission source context. |
| scanned_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `scanned_at` field; business meaning follows Submission source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `plagiarism_scans_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `plagiarism_scans_chk_1` CHECK (json_valid(`report_summary`))`

## `preferences`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| user_id | int | NO | (none) | NO | users.id | NO | Physical `user_id` field; business meaning follows Topics/Registration source context. |
| target_id | int | NO | (none) | NO | — | NO | Physical `target_id` field; business meaning follows Topics/Registration source context. |
| preference_type | enum('student_to_topic','lecturer_to_student') | NO | (none) | NO | — | NO | Physical `preference_type` field; business meaning follows Topics/Registration source context. |
| priority | int | NO | (none) | NO | — | NO | Physical `priority` field; business meaning follows Topics/Registration source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `user_id` (`user_id`)`
- `CONSTRAINT `preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `registration_rounds`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| semester | varchar(50) | NO | (none) | NO | — | NO | Physical `semester` field; business meaning follows Identity/Academic source context. |
| academic_year | varchar(50) | NO | (none) | NO | — | NO | Physical `academic_year` field; business meaning follows Identity/Academic source context. |
| start_date | datetime | NO | (none) | NO | — | NO | Physical `start_date` field; business meaning follows Identity/Academic source context. |
| end_date | datetime | NO | (none) | NO | — | NO | Physical `end_date` field; business meaning follows Identity/Academic source context. |
| status | enum('open','closed') | YES | 'open' | NO | — | NO | Physical `status` field; business meaning follows Identity/Academic source context. |
| research_directions | text | YES | (none) | NO | — | NO | Physical `research_directions` field; business meaning follows Identity/Academic source context. |
| quotas | text | YES | (none) | NO | — | NO | Physical `quotas` field; business meaning follows Identity/Academic source context. |
| supervisors | text | YES | (none) | NO | — | NO | Physical `supervisors` field; business meaning follows Identity/Academic source context. |
| supplemental_info | text | YES | (none) | NO | — | NO | Physical `supplemental_info` field; business meaning follows Identity/Academic source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |
| created_by | int | YES | NULL | NO | users.id | NO | Physical `created_by` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_registration_rounds_creator` (`created_by`)`
- `CONSTRAINT `fk_registration_rounds_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `registrations`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Topics/Registration source context. |
| topic_id | int | NO | (none) | NO | topics.id | NO | Physical `topic_id` field; business meaning follows Topics/Registration source context. |
| outline_file | varchar(255) | YES | NULL | NO | — | NO | Physical `outline_file` field; business meaning follows Topics/Registration source context. |
| lecturer_id | int | NO | (none) | NO | users.id | NO | Physical `lecturer_id` field; business meaning follows Topics/Registration source context. |
| status | enum('pending','approved','rejected','cancelled','in_progress','completed') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Topics/Registration source context. |
| outline_status | enum('none','pending','submitted','approved','rejected') | YES | 'none' | NO | — | NO | Physical `outline_status` field; business meaning follows Topics/Registration source context. |
| rejection_reason | text | YES | (none) | NO | — | NO | Physical `rejection_reason` field; business meaning follows Topics/Registration source context. |
| registration_date | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `registration_date` field; business meaning follows Topics/Registration source context. |
| start_date | date | YES | NULL | NO | — | NO | Physical `start_date` field; business meaning follows Topics/Registration source context. |
| plagiarism_score | float | YES | NULL | NO | — | NO | Physical `plagiarism_score` field; business meaning follows Topics/Registration source context. |
| plagiarism_status | varchar(20) | YES | NULL | NO | — | NO | Physical `plagiarism_status` field; business meaning follows Topics/Registration source context. |
| plagiarism_report | text | YES | (none) | NO | — | NO | Physical `plagiarism_report` field; business meaning follows Topics/Registration source context. |
| outline_vector | mediumtext | YES | (none) | NO | — | NO | Gemini Embedding vector của đề cương (JSON array) |
| outline_content_hash | varchar(64) | YES | NULL | NO | — | NO | Physical `outline_content_hash` field; business meaning follows Topics/Registration source context. |
| eligible_for_defense | tinyint(1) | YES | '0' | NO | — | NO | Physical `eligible_for_defense` field; business meaning follows Topics/Registration source context. |
| resolution_file | varchar(255) | YES | NULL | NO | — | NO | Physical `resolution_file` field; business meaning follows Topics/Registration source context. |
| secretary_review_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `secretary_review_status` field; business meaning follows Topics/Registration source context. |
| final_submission_status | enum('none','submitted','approved','rejected') | YES | 'none' | NO | — | NO | Physical `final_submission_status` field; business meaning follows Topics/Registration source context. |
| approved_at | timestamp | YES | NULL | NO | — | NO | Ngày phê duyệt chính thức |
| final_hard_copy_count | int | YES | '0' | NO | — | NO | Physical `final_hard_copy_count` field; business meaning follows Topics/Registration source context. |
| final_soft_copy_status | enum('pending','submitted','verified') | YES | 'pending' | NO | — | NO | Physical `final_soft_copy_status` field; business meaning follows Topics/Registration source context. |
| binding_color | enum('blue','green') | YES | NULL | NO | — | NO | Xanh dương (Đồ án) / Xanh lá (Khóa luận) |
| penalty_level | int | YES | '0' | NO | — | NO | 0: None, 1: Reminder, 2: -25%, 3: -50% |
| grading_status | enum('pending','finalized','flagged') | YES | 'pending' | NO | — | NO | Physical `grading_status` field; business meaning follows Topics/Registration source context. |
| tp3_proof_url | varchar(255) | YES | NULL | NO | — | NO | Physical `tp3_proof_url` field; business meaning follows Topics/Registration source context. |
| tp3_status | enum('pending','approved','rejected') | NO | 'pending' | NO | — | NO | Physical `tp3_status` field; business meaning follows Topics/Registration source context. |
| post_defense_status | enum('not_required','pending','submitted','verified') | YES | 'not_required' | NO | — | NO | Physical `post_defense_status` field; business meaning follows Topics/Registration source context. |
| post_defense_file | varchar(255) | YES | NULL | NO | — | NO | Physical `post_defense_file` field; business meaning follows Topics/Registration source context. |
| round_id | int | YES | NULL | NO | registration_rounds.id | YES | Physical `round_id` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_registration_period` (`id`,`round_id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `topic_id` (`topic_id`)`
- `KEY `lecturer_id` (`lecturer_id`)`
- `KEY `idx_registration_offering` (`topic_id`,`round_id`)`
- `KEY `fk_registration_round` (`round_id`)`
- `CONSTRAINT `fk_registration_offering` FOREIGN KEY (`topic_id`, `round_id`) REFERENCES `topic_offerings` (`topic_id`, `round_id`)`
- `CONSTRAINT `fk_registration_round` FOREIGN KEY (`round_id`) REFERENCES `registration_rounds` (`id`)`
- `CONSTRAINT `registrations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `registrations_ibfk_2` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `registrations_ibfk_3` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `research_achievements`

Owner/module: **Operations/AI**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Operations/AI source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Operations/AI source context. |
| registration_id | int | YES | NULL | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Operations/AI source context. |
| internship_id | int | YES | NULL | NO | enterprise_internships.id | NO | Physical `internship_id` field; business meaning follows Operations/AI source context. |
| type_id | int | NO | (none) | NO | — | NO | 1: International, 2: National, 3: University, 4: Faculty/Certificate |
| title | varchar(500) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Operations/AI source context. |
| evidence_url | varchar(255) | NO | (none) | NO | — | NO | Physical `evidence_url` field; business meaning follows Operations/AI source context. |
| points | decimal(4,2) | YES | '0.00' | NO | — | NO | Physical `points` field; business meaning follows Operations/AI source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Operations/AI source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Operations/AI source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `idx_research_registration` (`registration_id`)`
- `KEY `idx_research_internship` (`internship_id`)`
- `CONSTRAINT `fk_research_internship` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `fk_research_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `research_achievements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)`

## `reviews`

Owner/module: **Defense/Evaluation**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Defense/Evaluation source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Defense/Evaluation source context. |
| lecturer_id | int | NO | (none) | NO | users.id | NO | Physical `lecturer_id` field; business meaning follows Defense/Evaluation source context. |
| score | decimal(4,2) | NO | (none) | NO | — | NO | Physical `score` field; business meaning follows Defense/Evaluation source context. |
| digital_signature | varchar(256) | YES | NULL | NO | — | NO | Physical `digital_signature` field; business meaning follows Defense/Evaluation source context. |
| signed_at | datetime | YES | NULL | NO | — | NO | Physical `signed_at` field; business meaning follows Defense/Evaluation source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `KEY `lecturer_id` (`lecturer_id`)`
- `CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `security_vault_logs`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| user_id | int | NO | (none) | NO | users.id | NO | Physical `user_id` field; business meaning follows Trust/Security source context. |
| original_hash | varchar(64) | YES | NULL | NO | — | NO | Physical `original_hash` field; business meaning follows Trust/Security source context. |
| redacted_keywords | text | YES | (none) | NO | — | NO | Physical `redacted_keywords` field; business meaning follows Trust/Security source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `user_id` (`user_id`)`
- `CONSTRAINT `security_vault_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)`

## `skills`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| skill_name | varchar(100) | NO | (none) | NO | — | YES | Physical `skill_name` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `skill_name` (`skill_name`)`
- `KEY `idx_skill_name` (`skill_name`)`

## `submissions`

Owner/module: **Submission**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Submission source context. |
| registration_id | int | YES | NULL | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Submission source context. |
| internship_id | int | YES | NULL | NO | enterprise_internships.id | NO | Physical `internship_id` field; business meaning follows Submission source context. |
| file_path | varchar(255) | NO | (none) | NO | — | NO | Physical `file_path` field; business meaning follows Submission source context. |
| file_name | varchar(255) | NO | (none) | NO | — | NO | Physical `file_name` field; business meaning follows Submission source context. |
| note | text | YES | (none) | NO | — | NO | Physical `note` field; business meaning follows Submission source context. |
| plagiarism_status | enum('pending','scanning','completed','failed') | YES | 'pending' | NO | — | NO | Physical `plagiarism_status` field; business meaning follows Submission source context. |
| plagiarism_score | decimal(5,2) | YES | NULL | NO | — | NO | Physical `plagiarism_score` field; business meaning follows Submission source context. |
| ai_generated_score | decimal(5,2) | YES | NULL | NO | — | NO | Physical `ai_generated_score` field; business meaning follows Submission source context. |
| integrity_report_url | varchar(255) | YES | NULL | NO | — | NO | Physical `integrity_report_url` field; business meaning follows Submission source context. |
| copyright_hash | varchar(64) | YES | NULL | NO | — | NO | Physical `copyright_hash` field; business meaning follows Submission source context. |
| tsa_serial | varchar(100) | YES | NULL | NO | — | NO | Physical `tsa_serial` field; business meaning follows Submission source context. |
| plagiarism_details | longtext | YES | (none) | NO | — | NO | JSON storage for detailed matches |
| submitted_at | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `submitted_at` field; business meaning follows Submission source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Submission source context. |
| lecturer_comment | text | YES | (none) | NO | — | NO | Physical `lecturer_comment` field; business meaning follows Submission source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `KEY `idx_submissions_internship` (`internship_id`)`
- `CONSTRAINT `fk_submissions_internship` FOREIGN KEY (`internship_id`) REFERENCES `enterprise_internships` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `system_settings`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| setting_key | varchar(50) | NO | (none) | NO | — | YES | Physical `setting_key` field; business meaning follows Identity/Academic source context. |
| setting_value | text | YES | (none) | NO | — | NO | Physical `setting_value` field; business meaning follows Identity/Academic source context. |
| updated_by | int | YES | NULL | NO | users.id | NO | Physical `updated_by` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `setting_key` (`setting_key`)`
- `KEY `idx_system_settings_updated_by` (`updated_by`)`
- `CONSTRAINT `fk_system_settings_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL`

## `thesis_milestones`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Identity/Academic source context. |
| reg_id | int | NO | (none) | NO | registrations.id | YES | Liên kết với registrations.id |
| phase_name | enum('Bảo vệ Đề cương','Chương 1-2','Source Code','Bản hoàn chỉnh') | NO | (none) | NO | — | NO | Physical `phase_name` field; business meaning follows Identity/Academic source context. |
| phase_order | tinyint | NO | '1' | NO | — | YES | Thứ tự hiển thị (1-4) |
| deadline_date | date | YES | NULL | NO | — | NO | Hạn nộp do Khoa quy định |
| status | enum('pending','submitted','approved','rejected') | NO | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Identity/Academic source context. |
| file_path | varchar(512) | YES | NULL | NO | — | NO | Cloud Storage path của file đã nộp |
| submitted_at | timestamp | YES | NULL | NO | — | NO | Physical `submitted_at` field; business meaning follows Identity/Academic source context. |
| reviewed_at | timestamp | YES | NULL | NO | — | NO | Physical `reviewed_at` field; business meaning follows Identity/Academic source context. |
| lecturer_comment | text | YES | (none) | NO | — | NO | Physical `lecturer_comment` field; business meaning follows Identity/Academic source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_milestone_reg_phase` (`reg_id`,`phase_order`)`
- `KEY `reg_id` (`reg_id`)`
- `KEY `idx_milestone_student` (`student_id`)`
- `KEY `idx_milestone_status` (`status`)`
- `CONSTRAINT `thesis_milestones_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `thesis_milestones_ibfk_2` FOREIGN KEY (`reg_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `topic_applications`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| topic_id | int | NO | (none) | NO | enterprise_topics.id | NO | Physical `topic_id` field; business meaning follows Topics/Registration source context. |
| match_score | decimal(5,2) | YES | '0.00' | NO | — | NO | Physical `match_score` field; business meaning follows Topics/Registration source context. |
| student_id | int | NO | (none) | NO | users.id | NO | Physical `student_id` field; business meaning follows Topics/Registration source context. |
| lecturer_id | int | YES | NULL | NO | users.id | NO | Physical `lecturer_id` field; business meaning follows Topics/Registration source context. |
| application_date | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `application_date` field; business meaning follows Topics/Registration source context. |
| status | enum('pending','accepted','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Topics/Registration source context. |
| feedback | text | YES | (none) | NO | — | NO | Physical `feedback` field; business meaning follows Topics/Registration source context. |
| mentor_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `mentor_status` field; business meaning follows Topics/Registration source context. |
| enterprise_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `enterprise_status` field; business meaning follows Topics/Registration source context. |
| co_mentor_name | varchar(255) | YES | NULL | NO | — | NO | Physical `co_mentor_name` field; business meaning follows Topics/Registration source context. |
| commitment_signature | text | YES | (none) | NO | — | NO | Physical `commitment_signature` field; business meaning follows Topics/Registration source context. |
| commitment_signed_at | timestamp | YES | NULL | NO | — | NO | Physical `commitment_signed_at` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `topic_id` (`topic_id`)`
- `KEY `student_id` (`student_id`)`
- `KEY `idx_app_status` (`status`)`
- `KEY `fk_ta_lecturer` (`lecturer_id`)`
- `CONSTRAINT `fk_ta_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `topic_applications_ibfk_1` FOREIGN KEY (`topic_id`) REFERENCES `enterprise_topics` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `topic_applications_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `topic_change_requests`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Topics/Registration source context. |
| new_title | varchar(255) | NO | (none) | NO | — | NO | Physical `new_title` field; business meaning follows Topics/Registration source context. |
| reason | text | NO | (none) | NO | — | NO | Physical `reason` field; business meaning follows Topics/Registration source context. |
| status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Topics/Registration source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `topic_change_requests_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `topic_offerings`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| topic_id | int | NO | (none) | YES | topics.id | YES | Physical `topic_id` field; business meaning follows Topics/Registration source context. |
| round_id | int | NO | (none) | YES | registration_rounds.id | YES | Physical `round_id` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`topic_id`,`round_id`)`
- `KEY `idx_offering_round` (`round_id`)`
- `CONSTRAINT `fk_offering_round` FOREIGN KEY (`round_id`) REFERENCES `registration_rounds` (`id`)`
- `CONSTRAINT `fk_offering_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`)`

## `topic_transfer_requests`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Topics/Registration source context. |
| old_topic_id | int | NO | (none) | NO | topics.id | NO | Physical `old_topic_id` field; business meaning follows Topics/Registration source context. |
| new_topic_id | int | NO | (none) | NO | topics.id | NO | Physical `new_topic_id` field; business meaning follows Topics/Registration source context. |
| old_lecturer_id | int | NO | (none) | NO | users.id | NO | Physical `old_lecturer_id` field; business meaning follows Topics/Registration source context. |
| new_lecturer_id | int | NO | (none) | NO | users.id | NO | Physical `new_lecturer_id` field; business meaning follows Topics/Registration source context. |
| reason | text | NO | (none) | NO | — | NO | Physical `reason` field; business meaning follows Topics/Registration source context. |
| old_lecturer_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `old_lecturer_status` field; business meaning follows Topics/Registration source context. |
| new_lecturer_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `new_lecturer_status` field; business meaning follows Topics/Registration source context. |
| final_status | enum('pending','approved','rejected') | YES | 'pending' | NO | — | NO | Physical `final_status` field; business meaning follows Topics/Registration source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `idx_ttr_registration` (`registration_id`)`
- `KEY `idx_ttr_old_topic` (`old_topic_id`)`
- `KEY `idx_ttr_new_topic` (`new_topic_id`)`
- `KEY `idx_ttr_old_lecturer` (`old_lecturer_id`)`
- `KEY `idx_ttr_new_lecturer` (`new_lecturer_id`)`
- `CONSTRAINT `fk_ttr_new_lecturer` FOREIGN KEY (`new_lecturer_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_ttr_new_topic` FOREIGN KEY (`new_topic_id`) REFERENCES `topics` (`id`)`
- `CONSTRAINT `fk_ttr_old_lecturer` FOREIGN KEY (`old_lecturer_id`) REFERENCES `users` (`id`)`
- `CONSTRAINT `fk_ttr_old_topic` FOREIGN KEY (`old_topic_id`) REFERENCES `topics` (`id`)`
- `CONSTRAINT `fk_ttr_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `topics`

Owner/module: **Topics/Registration**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Topics/Registration source context. |
| title | varchar(255) | NO | (none) | NO | — | NO | Physical `title` field; business meaning follows Topics/Registration source context. |
| description | text | NO | (none) | NO | — | NO | Physical `description` field; business meaning follows Topics/Registration source context. |
| max_slots | int | NO | '1' | NO | — | NO | Physical `max_slots` field; business meaning follows Topics/Registration source context. |
| lecturer_id | int | NO | (none) | NO | users.id | NO | Physical `lecturer_id` field; business meaning follows Topics/Registration source context. |
| creator_id | int | YES | NULL | NO | users.id | NO | Physical `creator_id` field; business meaning follows Topics/Registration source context. |
| source | enum('lecturer','student') | YES | 'lecturer' | NO | — | NO | Physical `source` field; business meaning follows Topics/Registration source context. |
| status | enum('open','closed') | YES | 'open' | NO | — | NO | Physical `status` field; business meaning follows Topics/Registration source context. |
| approval_status | enum('pending','approved','rejected') | YES | 'approved' | NO | — | NO | Physical `approval_status` field; business meaning follows Topics/Registration source context. |
| rejection_reason | text | YES | (none) | NO | — | NO | Physical `rejection_reason` field; business meaning follows Topics/Registration source context. |
| type | enum('thesis','internship') | NO | 'thesis' | NO | — | NO | Physical `type` field; business meaning follows Topics/Registration source context. |
| description_vector | text | YES | (none) | NO | — | NO | Physical `description_vector` field; business meaning follows Topics/Registration source context. |
| created_at | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Topics/Registration source context. |
| deleted_at | timestamp | YES | NULL | NO | — | NO | Physical `deleted_at` field; business meaning follows Topics/Registration source context. |
| is_deleted | tinyint(1) | YES | '0' | NO | — | NO | Physical `is_deleted` field; business meaning follows Topics/Registration source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `lecturer_id` (`lecturer_id`)`
- `KEY `idx_topics_creator` (`creator_id`)`
- `CONSTRAINT `fk_topics_creator` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL`
- `CONSTRAINT `topics_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`

## `tsa_records`

Owner/module: **Trust/Security**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Trust/Security source context. |
| registration_id | int | NO | (none) | NO | registrations.id | NO | Physical `registration_id` field; business meaning follows Trust/Security source context. |
| file_hash | char(64) | NO | (none) | NO | — | NO | Physical `file_hash` field; business meaning follows Trust/Security source context. |
| timestamp_token | text | NO | (none) | NO | — | NO | Physical `timestamp_token` field; business meaning follows Trust/Security source context. |
| proof_signature | varchar(255) | NO | (none) | NO | — | NO | Physical `proof_signature` field; business meaning follows Trust/Security source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Trust/Security source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `tsa_records_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## `user_skills`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| user_id | int | NO | (none) | YES | users.id | YES | Physical `user_id` field; business meaning follows Identity/Academic source context. |
| skill_id | int | NO | (none) | YES | skills.id | YES | Physical `skill_id` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`user_id`,`skill_id`)`
- `KEY `skill_id` (`skill_id`)`
- `CONSTRAINT `user_skills_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE`
- `CONSTRAINT `user_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE`

## `users`

Owner/module: **Identity/Academic**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Identity/Academic source context. |
| username | varchar(50) | NO | (none) | NO | — | YES | Physical `username` field; business meaning follows Identity/Academic source context. |
| password | varchar(255) | NO | (none) | NO | — | NO | Physical `password` field; business meaning follows Identity/Academic source context. |
| full_name | varchar(100) | NO | (none) | NO | — | NO | Physical `full_name` field; business meaning follows Identity/Academic source context. |
| email | varchar(100) | YES | NULL | NO | — | NO | Physical `email` field; business meaning follows Identity/Academic source context. |
| phone | varchar(20) | YES | NULL | NO | — | NO | Physical `phone` field; business meaning follows Identity/Academic source context. |
| role | enum('admin','lecturer','student','dean','secretary','it_admin','enterprise') | NO | 'student' | NO | — | NO | Physical `role` field; business meaning follows Identity/Academic source context. |
| department | varchar(100) | YES | NULL | NO | — | NO | Physical `department` field; business meaning follows Identity/Academic source context. |
| academic_rank | varchar(50) | YES | NULL | NO | — | NO | Physical `academic_rank` field; business meaning follows Identity/Academic source context. |
| expertise | text | YES | (none) | NO | — | NO | Physical `expertise` field; business meaning follows Identity/Academic source context. |
| skills | text | YES | (none) | NO | — | NO | Physical `skills` field; business meaning follows Identity/Academic source context. |
| expertise_vector | text | YES | (none) | NO | — | NO | Physical `expertise_vector` field; business meaning follows Identity/Academic source context. |
| class_name | varchar(50) | YES | NULL | NO | — | NO | Physical `class_name` field; business meaning follows Identity/Academic source context. |
| credits_accumulated | int | YES | '0' | NO | — | NO | Physical `credits_accumulated` field; business meaning follows Identity/Academic source context. |
| gpa | decimal(3,2) | YES | '0.00' | NO | — | NO | Physical `gpa` field; business meaning follows Identity/Academic source context. |
| thesis_eligible | tinyint(1) | YES | '0' | NO | — | NO | 1: ĐATN, 0: TTTN |
| is_active | tinyint(1) | NO | '1' | NO | — | NO | 1: Hoạt động, 0: Bị khóa |
| account_status | enum('active','suspended','graduated','retired') | YES | 'active' | NO | — | NO | Physical `account_status` field; business meaning follows Identity/Academic source context. |
| last_login_at | datetime | YES | NULL | NO | — | NO | Physical `last_login_at` field; business meaning follows Identity/Academic source context. |
| total_credits_required | int | YES | '150' | NO | — | NO | Physical `total_credits_required` field; business meaning follows Identity/Academic source context. |
| created_at | datetime | YES | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Identity/Academic source context. |
| google_id | varchar(64) | YES | NULL | NO | — | YES | Physical `google_id` field; business meaning follows Identity/Academic source context. |
| avatar_url | varchar(512) | YES | NULL | NO | — | NO | Physical `avatar_url` field; business meaning follows Identity/Academic source context. |
| deleted_at | timestamp | YES | NULL | NO | — | NO | Physical `deleted_at` field; business meaning follows Identity/Academic source context. |
| is_deleted | tinyint(1) | YES | '0' | NO | — | NO | Physical `is_deleted` field; business meaning follows Identity/Academic source context. |
| max_students_quota | int | YES | '5' | NO | — | NO | Physical `max_students_quota` field; business meaning follows Identity/Academic source context. |
| conduct_points | int | YES | '75' | NO | — | NO | Điểm rèn luyện |
| capability_vector | longtext | YES | (none) | NO | — | NO | Vector năng lực sinh viên (AI pre-computed) |
| training_points | int | YES | '0' | NO | — | NO | Physical `training_points` field; business meaning follows Identity/Academic source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `username` (`username`)`
- `UNIQUE KEY `google_id` (`google_id`)`
- `CONSTRAINT `users_chk_1` CHECK (json_valid(`capability_vector`))`

## `weekly_reports`

Owner/module: **Submission**. Purpose is inferred conservatively from the table name and source references; column definitions and constraints are physical schema evidence.

| Column | Exact SQL type | Null | Default | PK | FK | Unique | Description |
| --- | --- | --- | --- | --- | --- | --- | --- |
| id | int | NO | (none) | YES | — | YES | Physical `id` field; business meaning follows Submission source context. |
| registration_id | int | NO | (none) | NO | registrations.id | YES | Physical `registration_id` field; business meaning follows Submission source context. |
| week_number | int | NO | (none) | NO | — | YES | Physical `week_number` field; business meaning follows Submission source context. |
| report_paper | text | YES | (none) | NO | — | NO | Physical `report_paper` field; business meaning follows Submission source context. |
| report_product | text | YES | (none) | NO | — | NO | Physical `report_product` field; business meaning follows Submission source context. |
| file_path | varchar(255) | YES | NULL | NO | — | NO | Đường dẫn file vật lý (PDF, ZIP, DOCX) |
| lecturer_comment | text | YES | (none) | NO | — | NO | Physical `lecturer_comment` field; business meaning follows Submission source context. |
| status | enum('pending','approved','revision_required') | YES | 'pending' | NO | — | NO | Physical `status` field; business meaning follows Submission source context. |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | NO | — | NO | Physical `created_at` field; business meaning follows Submission source context. |
| plagiarism_score | float | YES | NULL | NO | — | NO | Physical `plagiarism_score` field; business meaning follows Submission source context. |
| integrity_report_url | varchar(255) | YES | NULL | NO | — | NO | Physical `integrity_report_url` field; business meaning follows Submission source context. |

Physical keys/constraints:

- `PRIMARY KEY (`id`)`
- `UNIQUE KEY `uq_weekly_report_reg_week` (`registration_id`,`week_number`)`
- `KEY `registration_id` (`registration_id`)`
- `CONSTRAINT `weekly_reports_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE`

## Representation audit: timestamp/signature and canonical proof fields

`academic_credentials` and `academic_assessment_records` use deterministic RFC 8785 JSON canonicalization (`canonical_payload_json JSON NOT NULL`, `payload_sha256 CHAR(64) CHARACTER SET ascii`, `merkle_root CHAR(64) CHARACTER SET ascii`, `merkle_proof_json JSON DEFAULT NULL`, `anchor_tx_hash VARCHAR(66) CHARACTER SET ascii`, `ed25519_signature TEXT`), resolving the proof-encoding ambiguity (R22) for the Electronic Academic Profile and Portable Proof V1 (`SmartThesis-Portable-Proof-V1`). Legacy `tsa_records.timestamp_token` (`TEXT NOT NULL`) and `tsa_records.proof_signature` (`VARCHAR(255) NOT NULL`) remain active for traditional document TSA stamps (`TRUST-A`).
