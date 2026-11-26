-- Local disposable rollback tested. Before operational rollback, export all
-- explicit period bindings/offerings; rollback removes this new metadata only.
ALTER TABLE defenses DROP FOREIGN KEY fk_defense_registration_period, DROP FOREIGN KEY fk_defense_council_period,
 DROP INDEX idx_defense_registration_period, DROP INDEX idx_defense_council_period, DROP COLUMN round_id;
ALTER TABLE defense_councils DROP FOREIGN KEY fk_council_round, DROP INDEX uq_council_period, DROP INDEX idx_council_round, DROP COLUMN round_id;
ALTER TABLE registrations DROP FOREIGN KEY fk_registration_offering, DROP FOREIGN KEY fk_registration_round,
 DROP INDEX uq_registration_period, DROP INDEX idx_registration_offering, DROP COLUMN round_id;
DROP TABLE topic_offerings;
