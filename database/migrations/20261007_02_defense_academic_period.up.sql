-- Operator authorization: COUNCIL-DOCUMENT-COMPLETE-02, period capability only.
-- NULL means UNMAPPED historical data. No date/latest-period inference or backfill.
CREATE TABLE topic_offerings (
 topic_id INT NOT NULL,
 round_id INT NOT NULL,
 PRIMARY KEY (topic_id,round_id),
 KEY idx_offering_round (round_id),
 CONSTRAINT fk_offering_topic FOREIGN KEY (topic_id) REFERENCES topics(id),
 CONSTRAINT fk_offering_round FOREIGN KEY (round_id) REFERENCES registration_rounds(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE registrations
 ADD COLUMN round_id INT NULL,
 ADD UNIQUE KEY uq_registration_period (id,round_id),
 ADD KEY idx_registration_offering (topic_id,round_id),
 ADD CONSTRAINT fk_registration_round FOREIGN KEY (round_id) REFERENCES registration_rounds(id),
 ADD CONSTRAINT fk_registration_offering FOREIGN KEY (topic_id,round_id) REFERENCES topic_offerings(topic_id,round_id);
ALTER TABLE defense_councils
 ADD COLUMN round_id INT NULL,
 ADD UNIQUE KEY uq_council_period (id,round_id),
 ADD KEY idx_council_round (round_id),
 ADD CONSTRAINT fk_council_round FOREIGN KEY (round_id) REFERENCES registration_rounds(id);
ALTER TABLE defenses
 ADD COLUMN round_id INT NULL,
 ADD KEY idx_defense_registration_period (registration_id,round_id),
 ADD KEY idx_defense_council_period (council_id,round_id),
 ADD CONSTRAINT fk_defense_registration_period FOREIGN KEY (registration_id,round_id) REFERENCES registrations(id,round_id),
 ADD CONSTRAINT fk_defense_council_period FOREIGN KEY (council_id,round_id) REFERENCES defense_councils(id,round_id);
