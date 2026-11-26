-- Nullable links preserve legacy rows without manufacturing ownership.
ALTER TABLE enterprise_internships
 ADD COLUMN registration_id INT NULL,
 ADD COLUMN application_id INT NULL,
 ADD COLUMN start_date DATE NULL,
 ADD COLUMN end_date DATE NULL,
 ADD UNIQUE KEY uq_ei_registration (registration_id),
 ADD UNIQUE KEY uq_ei_application (application_id),
 ADD CONSTRAINT fk_ei_registration FOREIGN KEY (registration_id) REFERENCES registrations(id),
 ADD CONSTRAINT fk_ei_application FOREIGN KEY (application_id) REFERENCES topic_applications(id),
 ADD CONSTRAINT chk_ei_period CHECK (end_date IS NULL OR (start_date IS NOT NULL AND end_date>=start_date));
