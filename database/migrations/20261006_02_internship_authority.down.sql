ALTER TABLE enterprise_internships DROP FOREIGN KEY fk_ei_registration, DROP FOREIGN KEY fk_ei_application,
 DROP CHECK chk_ei_period, DROP INDEX uq_ei_registration, DROP INDEX uq_ei_application,
 DROP COLUMN registration_id, DROP COLUMN application_id, DROP COLUMN start_date, DROP COLUMN end_date;
