import random
from faker import Faker
import datetime

fake = Faker('vi_VN')

# --- CONFIGURATION ---
TOTAL_USERS = 1000
TOTAL_TOPICS = 200
TOTAL_REGISTRATIONS = 800
BASE_DATE = datetime.datetime(2026, 1, 1)

DEPARTMENTS = ["Kỹ thuật phần mềm", "Hệ thống thông tin", "Khoa học máy tính", "Mạng máy tính và Truyền thông"]
IT_SKILLS = ["PHP", "Python", "Java", "Node.js", "React", "Vue", "Angular", "MySQL", "PostgreSQL", "MongoDB", "Docker", "AWS", "TensorFlow", "PyTorch", "Kubernetes", "C#", "Unity", "Blockchain"]

# Roles Distribution
ROLES = {
    'student': 0.80,
    'lecturer': 0.10,
    'enterprise': 0.05,
    'admin': 0.01,
    'academic_staff': 0.02,
    'dean': 0.02
}

# --- HELPERS ---
def get_random_skills(min_s=2, max_s=5):
    return ",".join(random.sample(IT_SKILLS, random.randint(min_s, max_s)))

# --- DATA GENERATION ---
sql_output = []
sql_output.append("SET FOREIGN_KEY_CHECKS = 0;")

# 1. Users
users = []
students = []
lecturers = []
enterprises = []

for i in range(1, TOTAL_USERS + 1):
    role_rand = random.random()
    cumulative = 0
    role = 'student'
    for r, p in ROLES.items():
        cumulative += p
        if role_rand <= cumulative:
            role = r
            break
    
    username = f"user_{i}"
    full_name = fake.name()
    email = f"user_{i}@ctut.edu.vn"
    
    # Metadata per role
    gpa = 0
    training_point = 0
    quota = 0
    
    if role == 'student':
        gpa = round(random.uniform(1.5, 4.0), 2)
        training_point = random.randint(50, 100)
        username = f"KTPM{2300000 + i}"
        students.append({'id': i, 'gpa': gpa, 'training_point': training_point})
    elif role == 'lecturer':
        quota = random.randint(5, 15)
        lecturers.append(i)
    elif role == 'enterprise':
        enterprises.append(i)
        full_name = f"Công ty {fake.company()}"

    sql_output.append(f"INSERT INTO users (id, username, password, full_name, email, role, department, gpa, conduct_points, max_students_quota, skills, is_active) VALUES ({i}, '{username}', '{fake.password()}', '{full_name}', '{email}', '{role}', '{random.choice(DEPARTMENTS)}', {gpa}, {training_point}, {quota}, '{get_random_skills()}', 1);")

# 2. Topics
topics = []
for i in range(1, TOTAL_TOPICS + 1):
    source = random.choice(['lecturer', 'enterprise'])
    creator_id = random.choice(lecturers if source == 'lecturer' else enterprises)
    t_type = random.choice(['DATN', 'TTTN'])
    title = f"Đề tài {t_type}: {fake.sentence(nb_words=6)}"
    
    sql_output.append(f"INSERT INTO topics (id, title, description, max_slots, lecturer_id, creator_id, source, status, approval_status, type) VALUES ({i}, '{title}', '{fake.text()}', {random.randint(1, 3)}, {creator_id}, {creator_id}, '{source}', 'open', 'approved', '{t_type}');")
    topics.append({'id': i, 'type': t_type, 'creator_id': creator_id})

# 3. Registrations & Rule 3 (GPA Gate)
registrations = []
reg_count = 0
random.shuffle(students)

for student in students:
    if reg_count >= TOTAL_REGISTRATIONS:
        break
        
    # Try multiple times to find an eligible topic for this student
    for _ in range(10):
        topic = random.choice(topics)
        
        # --- RULE 3 LOGIC ---
        eligible = True
        if topic['type'] == 'DATN' and student['gpa'] < 2.8:
            eligible = False
        if topic['type'] == 'TTTN' and student['gpa'] < 2.2:
            eligible = False
            
        if eligible:
            reg_count += 1
            reg_date = BASE_DATE + datetime.timedelta(days=random.randint(0, 30))
            sql_output.append(f"INSERT INTO registrations (id, student_id, topic_id, lecturer_id, status, registration_date) VALUES ({reg_count}, {student['id']}, {topic['id']}, {topic['creator_id']}, 'approved', '{reg_date}');")
            registrations.append({'id': reg_count, 'date': reg_date})
            break

# 4. Change Requests & Rule 6 (21 Days)
for i in range(1, 101): # 100 change requests
    reg = random.choice(registrations)
    # Rule 6 simulation
    is_valid = random.random() > 0.2
    days_diff = random.randint(1, 20) if is_valid else random.randint(22, 60)
    request_date = reg['date'] + datetime.timedelta(days=days_diff)
    
    sql_output.append(f"INSERT INTO topic_change_requests (registration_id, new_title, reason, status, created_at) VALUES ({reg['id']}, 'New Title {i}', 'Reason {i}', 'pending', '{request_date}');")

# 5. AI Suggestions
for student in students:
    for _ in range(3): # 3 suggestions per student
        topic = random.choice(topics)
        score = round(random.uniform(0.70, 0.99), 3)
        sql_output.append(f"INSERT INTO ai_suggestions (student_id, topic_id, similarity_score) VALUES ({student['id']}, {topic['id']}, {score});")

# 6. Councils & Scores (Rule 9)
for i in range(1, 31): # 30 councils
    d_date = BASE_DATE + datetime.timedelta(days=120)
    sql_output.append(f"INSERT INTO councils (id, name, defense_date, location, status) VALUES ({i}, 'Hội đồng {i}', '{d_date}', 'Phòng A{random.randint(100, 500)}', 'scheduled');")
    
    # Assign 3 lecturers to council
    c_lecturers = random.sample(lecturers, 3)
    roles = ['president', 'secretary', 'examiner']
    for idx, l_id in enumerate(c_lecturers):
        sql_output.append(f"INSERT INTO council_members (council_id, lecturer_id, role_in_council) VALUES ({i}, {l_id}, '{roles[idx]}');")

# Assign registrations to councils & Generate Grades (Rule 9)
for reg in registrations[:300]: # First 300 registrations get a defense
    council_id = random.randint(1, 30)
    sql_output.append(f"INSERT INTO council_assignments (council_id, registration_id, time_slot) VALUES ({council_id}, {reg['id']}, '08:00:00');")
    
    # --- RULE 9 LOGIC ---
    is_gap_valid = random.random() > 0.1
    if is_gap_valid:
        # Gap <= 2.0
        base_s = random.uniform(6.0, 9.0)
        s1 = round(base_s + random.uniform(-0.5, 0.5), 1)
        s2 = round(base_s + random.uniform(-0.5, 0.5), 1)
        s3 = round(base_s + random.uniform(-0.5, 0.5), 1)
    else:
        # Gap > 2.0 (Intentionally invalid)
        s1 = round(random.uniform(4.0, 5.0), 1)
        s2 = round(random.uniform(8.0, 9.5), 1)
        s3 = round(random.uniform(6.0, 7.0), 1)
        
    final_score = round((s1 + s2 + s3) / 3, 2)
    sql_output.append(f"INSERT INTO grades (registration_id, score_1, score_2, score_3, council_score, final_score) VALUES ({reg['id']}, {s1}, {s2}, {s3}, {final_score}, {final_score});")

sql_output.append("SET FOREIGN_KEY_CHECKS = 1;")

with open('c:/xampp/htdocs/ThesisWeb/sql/massive_mock_data.sql', 'w', encoding='utf-8') as f:
    f.write("\n".join(sql_output))

print("Massive Mock Data SQL file generated successfully at sql/massive_mock_data.sql")
