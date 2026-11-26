-- Explicit binding only. No ID/email/username backfill. Existing rows remain unmapped.
CREATE TABLE enterprise_memberships (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 account_id INT NOT NULL,
 enterprise_id INT NOT NULL,
 membership_role ENUM('REPRESENTATIVE') NOT NULL DEFAULT 'REPRESENTATIVE',
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 created_by INT NOT NULL,
 UNIQUE KEY uq_membership_account_enterprise (account_id, enterprise_id),
 KEY idx_membership_resolve (account_id,status),
 CONSTRAINT fk_membership_account FOREIGN KEY (account_id) REFERENCES users(id),
 CONSTRAINT fk_membership_enterprise FOREIGN KEY (enterprise_id) REFERENCES enterprises(id),
 CONSTRAINT fk_membership_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
