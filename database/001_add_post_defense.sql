ALTER TABLE registrations 
ADD COLUMN post_defense_status ENUM('not_required', 'pending', 'submitted', 'verified') DEFAULT 'not_required',
ADD COLUMN post_defense_file VARCHAR(255) NULL;
