import json
import random
import hashlib
from datetime import datetime, timedelta
from faker import Faker

fake = Faker('vi_VN')

# --- CONFIGURATION ---
NUM_STUDENTS = 800
NUM_LECTURERS = 50
NUM_ENTERPRISES = 30
NUM_STAFF = 5
NUM_TOPICS = 250

IT_SKILLS = ["Python", "ReactJS", "Node.js", "Laravel", "AI/ML", "AWS", "Docker", "Kubernetes", "Vue.js", "Flutter", 
             "Java Spring Boot", "Blockchain", "Cyber Security", "DevOps", "PHP", "Angular", "SQL Server", "MongoDB"]

IT_TOPIC_TITLES = [
    "Phát triển hệ thống nhận diện khuôn mặt bằng YOLOv8",
    "Xây dựng sàn thương mại điện tử kiến trúc Microservices",
    "Ứng dụng Blockchain trong truy xuất nguồn gốc nông sản",
    "Hệ thống quản lý chuỗi cung ứng bằng Smart Contract",
    "Phân tích cảm xúc mạng xã hội bằng mô hình BERT",
    "Xây dựng ứng dụng di động hỗ trợ học tập bằng Flutter",
    "Hệ thống cảnh báo sớm cháy rừng sử dụng mạng cảm biến",
    "Ứng dụng AI trong chẩn đoán hình ảnh y tế",
    "Phát triển Chatbot hỗ trợ tuyển sinh bằng GPT-4",
    "Hệ thống quản lý bãi đỗ xe thông minh sử dụng IoT",
    "Xây dựng website quản lý bệnh viện bằng Laravel",
    "Phát triển game đa nền tảng bằng Unity và C#",
    "Hệ thống phát hiện xâm nhập mạng (IDS) sử dụng Deep Learning",
    "Xây dựng nền tảng E-Learning với tính năng tương tác thời gian thực",
    "Ứng dụng xử lý ngôn ngữ tự nhiên trong tóm tắt văn bản",
    "Nghiên cứu và triển khai hệ thống phân tán trên AWS",
    "Phát triển hệ thống đề xuất phim bằng thuật toán Collaborative Filtering",
    "Ứng dụng Computer Vision trong giám sát an ninh tòa nhà",
    "Xây dựng ví điện tử bảo mật bằng công nghệ sinh trắc học",
    "Hệ thống quản lý kho hàng thông minh sử dụng mã QR"
]

ENTERPRISE_NAMES = [
    "FPT Software", "TMA Solutions", "VNG Corporation", "Viettel Group", "VNPT", "KMS Technology", 
    "NashTech Vietnam", "FPT IS", "CMC Global", "FPT Telecom", "Base.vn", "MISA", "ZaloPay", "MoMo",
    "Shopee Vietnam", "Lazada Tech", "Tiki.vn", "VNPAY", "SmartDev", "Orient Software"
]

def generate_sql():
    sql_file = "seed_it_faculty.sql"
    
    with open(sql_file, "w", encoding="utf-8") as f:
        f.write("-- Smart-Thesis IT Faculty Seed Data\n")
        f.write("SET FOREIGN_KEY_CHECKS = 0;\n\n")

        # 1. GENERATE USERS
        # Staff
        staff_ids = []
        for i in range(2, 2 + NUM_STAFF):
            role = 'dean' if i == 2 else 'secretary'
            name = fake.name()
            username = f"staff_{i}"
            f.write(f"INSERT IGNORE INTO users (id, username, password, full_name, email, role) VALUES ({i}, '{username}', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '{name}', '{username}@ctuet.edu.vn', '{role}');\n")
            staff_ids.append(i)

        # Lecturers
        lecturer_ids = []
        for i in range(10, 10 + NUM_LECTURERS):
            rank = random.choice(["ThS", "TS", "PGS.TS"])
            name = f"{rank}. {fake.name()}"
            username = f"lecturer_{i}"
            quota = random.randint(10, 15)
            expertise = random.choice(IT_SKILLS)
            f.write(f"INSERT IGNORE INTO users (id, username, password, full_name, email, role, academic_rank, expertise, max_students_quota) VALUES ({i}, '{username}', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '{name}', '{username}@ctuet.edu.vn', 'lecturer', '{rank}', '{expertise}', {quota});\n")
            lecturer_ids.append(i)

        # Enterprises
        enterprise_ids = []
        for i in range(100, 100 + NUM_ENTERPRISES):
            ent_name = random.choice(ENTERPRISE_NAMES) + f" ({i})"
            username = f"ent_{i}"
            mentor = fake.name()
            f.write(f"INSERT IGNORE INTO users (id, username, password, full_name, email, role, expertise) VALUES ({i}, '{username}', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '{ent_name}', '{username}@partner.com', 'enterprise', 'Mentor: {mentor}');\n")
            
            # Seed the 'enterprises' table
            tax_code = f"031{random.randint(100000, 999999)}"
            f.write(f"INSERT IGNORE INTO enterprises (id, name, full_name_vn, tax_code, email, representative_name, address, is_verified, trust_score) VALUES ({i}, '{ent_name}', '{ent_name} Co., Ltd', '{tax_code}', '{username}@partner.com', '{mentor}', '{fake.address()}', 1, {round(random.uniform(4.0, 5.0), 2)});\n")
            enterprise_ids.append(i)

        # Students
        student_ids = []
        for i in range(1000, 1000 + NUM_STUDENTS):
            class_code = random.choice(["KTPM21", "CNTT21", "KHMT21", "HTTT21"])
            student_id_str = f"{class_code}{i}"
            name = fake.name()
            gpa = round(random.uniform(1.5, 4.0), 2)
            skills_list = random.sample(IT_SKILLS, random.randint(3, 6))
            skills_json = json.dumps(skills_list)
            # Create capability_vector: Map of Skill -> Weight (0.5 to 1.0)
            capability_vector = {s: round(random.uniform(0.5, 1.0), 2) for s in skills_list}
            capability_vector_json = json.dumps(capability_vector)
            
            credits = random.randint(100, 150)
            f.write(f"INSERT IGNORE INTO users (id, username, password, full_name, email, role, class_name, gpa, skills, capability_vector, credits_accumulated, total_credits_required) VALUES ({i}, '{student_id_str}', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '{name}', '{student_id_str}@student.ctuet.edu.vn', 'student', '{class_code}', {gpa}, '{skills_json}', '{capability_vector_json}', {credits}, 150);\n")
            student_ids.append((i, gpa))

        f.write("\n-- 2. GENERATE TOPICS (Lecturer & Enterprise)\n")
        topic_ids = []
        # Academic Topics
        for i in range(1, NUM_TOPICS + 1):
            title = random.choice(IT_TOPIC_TITLES) + f" #{i}"
            lecturer = random.choice(lecturer_ids)
            f.write(f"INSERT IGNORE INTO topics (id, title, max_slots, lecturer_id, creator_id, source, type, approval_status, status) VALUES ({i}, '{title}', 2, {lecturer}, {lecturer}, 'lecturer', 'thesis', 'approved', 'open');\n")
            topic_ids.append(i)

        # Enterprise Topics
        ent_topic_ids = []
        for i in range(1, 101):
            ent_id = random.choice(enterprise_ids)
            title = "[B2B] " + random.choice(IT_TOPIC_TITLES) + f" (Ent-{i})"
            skills_list = random.sample(IT_SKILLS, 3)
            # Create skills_vector: Map of Skill -> Weight (fixed 1.0 for requirements)
            skills_vector = {s: 1.0 for s in skills_list}
            skills_vector_json = json.dumps(skills_vector)
            
            f.write(f"INSERT IGNORE INTO enterprise_topics (id, enterprise_id, title, description, skill_requirements, skills_vector, status, audit_status) VALUES ({i}, {ent_id}, '{title}', '{fake.text()}', '{', '.join(skills_list)}', '{skills_vector_json}', 'active', 'approved');\n")
            ent_topic_ids.append(i)

        f.write("\n-- 3. AI SUGGESTIONS & REGISTRATIONS\n")
        for sid, gpa in student_ids:
            num_sug = random.randint(3, 5)
            sug_topics = random.sample(topic_ids, num_sug)
            for tid in sug_topics:
                score = round(random.uniform(0.70, 0.99), 3)
                f.write(f"INSERT IGNORE INTO ai_suggestions (student_id, topic_id, similarity_score) VALUES ({sid}, {tid}, {score});\n")

            if random.random() < 0.8:
                target_topic_id = random.choice(topic_ids)
                t_type = 'thesis' if random.random() > 0.4 else 'internship'
                status = 'approved' if (t_type == 'thesis' and gpa >= 2.8) or (t_type == 'internship' and gpa >= 2.2) else 'rejected'
                reg_id = sid + 5000
                lecturer = random.choice(lecturer_ids)
                reg_date = datetime.now() - timedelta(days=random.randint(1, 40))
                f.write(f"INSERT IGNORE INTO registrations (id, student_id, topic_id, lecturer_id, status, registration_date) VALUES ({reg_id}, {sid}, {target_topic_id}, {lecturer}, '{status}', '{reg_date.strftime('%Y-%m-%d %H:%M:%S')}');\n")

        f.write("\n-- 4. ENTERPRISE APPLICATIONS & INTERNSHIPS\n")
        for i in range(1, 201):
            sid = random.choice([s[0] for s in student_ids])
            tid = random.choice(ent_topic_ids)
            ent_id = random.choice(enterprise_ids)
            f.write(f"INSERT IGNORE INTO topic_applications (student_id, topic_id, status, enterprise_status) VALUES ({sid}, {tid}, 'accepted', 'approved');\n")
            
            if random.random() < 0.5:
                f.write(f"INSERT IGNORE INTO enterprise_internships (student_id, enterprise_id, topic_id, status) VALUES ({sid}, {ent_id}, {tid}, 'ongoing');\n")

        f.write("\n-- 5. ENTERPRISE REVIEWS (Student Feedback)\n")
        review_comments = [
            "Môi trường làm việc chuyên nghiệp, được hỗ trợ nhiệt tình.",
            "Đề tài khá nặng nhưng học được nhiều công nghệ mới.",
            "Mentor rất có tâm, hướng dẫn chi tiết từng công đoạn.",
            "Văn phòng đẹp, đồng nghiệp thân thiện.",
            "Quy trình quản lý còn hơi chồng chéo, nhưng trải nghiệm chung là tốt.",
            "Được tham gia vào dự án thực tế, tích lũy nhiều kinh nghiệm.",
            "Hỗ trợ máy móc và trang thiết bị rất tốt.",
            "Thực tập sinh được đối xử công bằng như nhân viên chính thức."
        ]
        for eid in enterprise_ids:
            num_reviews = random.randint(3, 8)
            for _ in range(num_reviews):
                rating = random.randint(4, 5) if random.random() > 0.1 else random.randint(2, 3)
                reason = 'GOOD_EXPERIENCE' if rating >= 4 else random.choice(['NOT_MATCH_MAJOR', 'PERSONAL'])
                comment = random.choice(review_comments)
                f.write(f"INSERT IGNORE INTO enterprise_reviews (enterprise_id, rating, reason_type, comment) VALUES ({eid}, {rating}, '{reason}', '{comment}');\n")

        f.write("\n-- 6. SUBMISSIONS & PLAGIARISM\n")
        for sid, gpa in student_ids:
            reg_id = sid + 5000
            if gpa >= 2.2:
                for week in range(1, 4):
                    sub_id = reg_id * 10 + week
                    sub_date = datetime.now() - timedelta(weeks=4-week)
                    rand_val = random.random()
                    if rand_val < 0.8: score = round(random.uniform(5, 14.9), 2)
                    elif rand_val < 0.95: score = round(random.uniform(15, 30), 2)
                    else: score = round(random.uniform(40, 60), 2)
                    f.write(f"INSERT IGNORE INTO submissions (id, registration_id, file_name, file_path, plagiarism_score, plagiarism_status, submitted_at, status) VALUES ({sub_id}, {reg_id}, 'report_w{week}.pdf', 'uploads/report_{sub_id}.pdf', {score}, 'completed', '{sub_date.strftime('%Y-%m-%d %H:%M:%S')}', 'approved');\n")
                    f.write(f"INSERT IGNORE INTO plagiarism_scans (registration_id, file_path, similarity_score, scanned_at) VALUES ({reg_id}, 'uploads/report_{sub_id}.pdf', {score}, '{sub_date.strftime('%Y-%m-%d %H:%M:%S')}');\n")

        f.write("\n-- 6. COUNCILS & GRADES\n")
        for c_id in range(1, 21):
            c_date = datetime.now() + timedelta(days=random.randint(5, 15))
            f.write(f"INSERT IGNORE INTO councils (id, name, defense_date, location, status) VALUES ({c_id}, 'Hội đồng CNTT #{c_id}', '{c_date.strftime('%Y-%m-%d')}', 'Phòng A.10{c_id % 5}', 'scheduled');\n")
            members = random.sample(lecturer_ids, 3)
            roles = ['president', 'secretary', 'examiner']
            for m_id, role in zip(members, roles):
                f.write(f"INSERT IGNORE INTO council_members (council_id, lecturer_id, role_in_council) VALUES ({c_id}, {m_id}, '{role}');\n")

            for i in range(5):
                reg_id = 1000 + (c_id * 5 + i) + 5000
                if reg_id < 6000 + NUM_STUDENTS:
                    base = random.uniform(6.0, 9.0)
                    is_deviated = random.random() < 0.05
                    if is_deviated: s1, s2, s3 = base, base + 2.5, base - 1.0
                    else: s1, s2, s3 = base, base + random.uniform(-0.5, 0.5), base + random.uniform(-0.5, 0.5)
                    final = round((s1+s2+s3)/3, 2)
                    f.write(f"INSERT IGNORE INTO grades (registration_id, score_1, score_2, score_3, final_score, council_remark) VALUES ({reg_id}, {round(s1,1)}, {round(s2,1)}, {round(s3,1)}, {final}, 'Bảo vệ tốt.');\n")
                    h = hashlib.sha256(str(reg_id).encode()).hexdigest()
                    ts = datetime.now().strftime('%Y-%m-%dT%H:%M:%SZ')
                    f.write(f"INSERT IGNORE INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature) VALUES ({reg_id}, '{h}', '{ts}', 'SIG_{h[:10]}');\n")

        f.write("\nSET FOREIGN_KEY_CHECKS = 1;\n")

    print(f"--- GENERATION LOG ---")
    print(f"Generated {NUM_STUDENTS} students")
    print(f"Generated {NUM_LECTURERS} lecturers")
    print(f"Generated {NUM_ENTERPRISES} enterprises & profiles")
    print(f"Generated 100 enterprise topics & 200 applications")
    print(f"Output file: seed_it_faculty.sql")

if __name__ == "__main__":
    generate_sql()
