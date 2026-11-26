
INSERT INTO users(id,username,password,full_name,role,is_active,account_status,academic_rank) VALUES
(1,'ddss_dean1','unused','SYNTHETIC Dean 1','dean',1,'active',NULL),
(2,'ddss_dean2','unused','SYNTHETIC Dean 2','dean',1,'active',NULL),
(4,'ddss_suspended','unused','SYNTHETIC Suspended','dean',1,'suspended',NULL),
(101,'ddss_student1','unused','SYNTHETIC Student 1','student',1,'active',NULL),
(102,'ddss_student2','unused','SYNTHETIC Student 2','student',1,'active',NULL),
(103,'ddss_student3','unused','SYNTHETIC Student 3','student',1,'active',NULL),
(104,'ddss_student4','unused','SYNTHETIC Student 4','student',1,'active',NULL),
(201,'ddss_lecturer1','unused','SYNTHETIC Lecturer 1','lecturer',1,'active','TS'),
(202,'ddss_lecturer2','unused','SYNTHETIC Lecturer 2','lecturer',1,'active','TS'),
(203,'ddss_lecturer3','unused','SYNTHETIC Lecturer 3','lecturer',1,'active','TS'),
(204,'ddss_lecturer4','unused','SYNTHETIC Lecturer 4','lecturer',1,'active','TS');
INSERT INTO registration_rounds(id,semester,academic_year,start_date,end_date) VALUES
(1,'HK1','2026-2027','2026-09-01','2026-12-31'),(2,'HK2','2026-2027','2027-01-01','2027-06-01');
INSERT INTO topics(id,title,description,lecturer_id,type) VALUES
(11,'SYNTHETIC T1','Fixture',201,'thesis'),(12,'SYNTHETIC T2','Fixture',202,'internship'),
(13,'SYNTHETIC T3','Fixture',203,'thesis'),(14,'SYNTHETIC T4','Fixture',204,'thesis');
INSERT INTO topic_offerings(topic_id,round_id) VALUES(11,1),(12,1),(13,2),(14,1);
INSERT INTO registrations(id,student_id,topic_id,lecturer_id,round_id,status) VALUES
(1,101,11,201,1,'approved'),(2,102,12,202,1,'approved'),(3,103,13,203,2,'approved'),(4,104,14,204,1,'approved');
INSERT INTO thesis_milestones(id,student_id,reg_id,phase_name,phase_order,deadline_date) VALUES(1,101,1,'Bảo vệ Đề cương',1,'2026-11-01');
INSERT INTO defense_councils(id,council_name,program_type,defense_date,time_slot,room,round_id) VALUES(1,'SYNTHETIC Council','standard','2026-11-20','09:00','SYNTHETIC',1);
INSERT INTO defenses(id,council_id,registration_id,defense_date,location,round_id) VALUES(1,1,1,'2026-11-20 09:00:00','SYNTHETIC',1);
INSERT INTO council_members(council_id,lecturer_id,role,role_in_council) VALUES(1,201,'Thành viên','member');
INSERT INTO skills(id,skill_name) VALUES(1,'PHP');
INSERT INTO user_skills(user_id,skill_id) VALUES(101,1);
