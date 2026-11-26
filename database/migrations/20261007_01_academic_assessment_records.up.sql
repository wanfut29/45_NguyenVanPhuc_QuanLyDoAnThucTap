-- Authorized by operator 2026-10-07. Append-only application records; no legacy backfill.
CREATE TABLE academic_assessment_records (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 registration_id INT NOT NULL,
 actor_id INT NOT NULL,
 kind VARCHAR(40) NOT NULL,
 assessor_role VARCHAR(30) NULL,
 policy_version VARCHAR(80) NOT NULL,
 version INT NOT NULL,
 state ENUM('SUBMITTED','APPROVED') NOT NULL,
 content JSON NOT NULL,
 content_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 submitted_at DATETIME NOT NULL,
 approved_by INT NULL,
 approved_at DATETIME NULL,
 UNIQUE KEY uq_assessment_version (registration_id,kind,actor_id,version),
 KEY idx_assessment_reg_state (registration_id,kind,state),
 CONSTRAINT fk_assessment_registration FOREIGN KEY (registration_id) REFERENCES registrations(id),
 CONSTRAINT fk_assessment_actor FOREIGN KEY (actor_id) REFERENCES users(id),
 CONSTRAINT fk_assessment_approver FOREIGN KEY (approved_by) REFERENCES users(id),
 CONSTRAINT chk_assessment_version CHECK (version>0),
 CONSTRAINT chk_assessment_approval CHECK (state<>'APPROVED' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
