import asyncio
import aiohttp
import json
import random
from faker import Faker
from tqdm import tqdm
from colorama import init, Fore, Style

# Initialize colorama and Faker
init(autoreset=True)
fake = Faker('vi_VN')

# --- CONFIGURATION ---
API_URL = "http://localhost/ThesisWeb/api/v1/sync_erp.php" # Update this to your local server URL
BATCH_SIZE = 500
LECTURER_COUNT = 50
STUDENT_COUNT = 1500
TOPIC_COUNT = 300

DEPARTMENTS = ["Kỹ thuật phần mềm", "Hệ thống thông tin", "Khoa học máy tính"]
TITLES = ["TS.", "ThS.", "PGS.TS.", "GS.TS.", "ThS. GVC."]
IT_TOPICS = [
    "Xây dựng hệ thống {action} {item} sử dụng {tech}",
    "Ứng dụng {ai_tech} trong việc {solve_problem}",
    "Phát triển ứng dụng {mobile_tech} hỗ trợ {user_type}",
    "Nghiên cứu và triển khai giải pháp {security_tech} cho {industry}",
    "Tối ưu hóa {process} bằng thuật toán {algorithm}"
]

ACTIONS = ["quản lý", "theo dõi", "điều hành", "phân tích", "dự báo"]
ITEMS = ["bán hàng", "kho bãi", "nhân sự", "tài chính", "đào tạo"]
TECHS = ["ReactJS & Node.js", "VueJS & Laravel", "Django & PostgreSQL", "Flutter & Firebase"]
AI_TECHS = ["mạng Neural", "Deep Learning", "Computer Vision", "NLP"]
SOLVE_PROBLEMS = ["nhận diện khuôn mặt", "phân loại rác thải", "chẩn đoán bệnh", "dịch ngôn ngữ"]
MOBILE_TECHS = ["React Native", "Flutter", "Swift", "Kotlin"]
USER_TYPES = ["người khiếm thính", "sinh viên", "bác sĩ", "nông dân"]
SECURITY_TECHS = ["Blockchain", "Zero Trust", "End-to-end Encryption"]
INDUSTRIES = ["ngân hàng", "y tế", "e-commerce", "Smart City"]
PROCESSES = ["hiệu suất mạng", "truy vấn dữ liệu", "xử lý ảnh"]
ALGORITHMS = ["Genetic Algorithm", "Ant Colony", "Particle Swarm"]

SKILLS = ["PHP", "Python", "Java", "Node.js", "React", "Vue", "Angular", "MySQL", "PostgreSQL", "MongoDB", "Docker", "AWS", "TensorFlow", "PyTorch"]

# --- DATA GENERATION ---

def generate_lecturers():
    lecturers = []
    for _ in range(LECTURER_COUNT):
        lecturers.append({
            "lecturer_id": f"GV{random.randint(1000, 9999)}",
            "full_name": f"{random.choice(TITLES)} {fake.name()}",
            "department": random.choice(DEPARTMENTS),
            "quota": random.randint(5, 15),
            "academic_rank": random.choice(["Giảng viên", "Giảng viên chính"])
        })
    return lecturers

def generate_students():
    students = []
    for i in range(STUDENT_COUNT):
        # 20% lower performance for demoing "Academic Gatekeeper"
        is_low_performer = random.random() < 0.2
        
        if is_low_performer:
            gpa = round(random.uniform(1.5, 2.7), 2)
            conduct_points = random.randint(40, 64) # Low conduct
        else:
            gpa = round(random.uniform(2.8, 4.0), 2)
            conduct_points = random.randint(65, 100)

        students.append({
            "student_id": f"{random.choice([21, 22, 23])}{random.randint(10000, 99999)}",
            "full_name": fake.name(),
            "major": random.choice(DEPARTMENTS),
            "gpa": gpa,
            "conduct_points": conduct_points,
            "completed_credits": random.randint(90, 145)
        })
    return students

def generate_topics(lecturer_ids):
    topics = []
    for _ in range(TOPIC_COUNT):
        template = random.choice(IT_TOPICS)
        title = template.format(
            action=random.choice(ACTIONS),
            item=random.choice(ITEMS),
            tech=random.choice(TECHS),
            ai_tech=random.choice(AI_TECHS),
            solve_problem=random.choice(SOLVE_PROBLEMS),
            mobile_tech=random.choice(MOBILE_TECHS),
            user_type=random.choice(USER_TYPES),
            security_tech=random.choice(SECURITY_TECHS),
            industry=random.choice(INDUSTRIES),
            process=random.choice(PROCESSES),
            algorithm=random.choice(ALGORITHMS)
        )
        
        topics.append({
            "topic_id": f"TOPIC_{fake.uuid4()[:8].upper()}",
            "title": title,
            "lecturer_username": random.choice(lecturer_ids),
            "skills_required": random.sample(SKILLS, random.randint(2, 5))
        })
    return topics

# --- API COMMUNICATION ---

async def send_batch(session, type_name, data):
    payload = {
        "type": type_name,
        "data": data
    }
    try:
        async with session.post(API_URL, json=payload) as response:
            if response.status == 200:
                result = await response.json()
                return result.get('processed', 0), None
            else:
                error_text = await response.text()
                return 0, f"HTTP {response.status}: {error_text[:100]}"
    except Exception as e:
        return 0, str(e)

async def main():
    print(Fore.CYAN + Style.BRIGHT + "\n=== SMART-THESIS ERP SIMULATOR (MOCK DATA GENERATION) ===")
    print(Fore.WHITE + "Target API: " + Fore.YELLOW + API_URL + "\n")

    # 1. Generate Data
    print(f"{Fore.BLUE}[1/3] Generating mock data in memory...")
    lecturers = generate_lecturers()
    students = generate_students()
    topics = generate_topics([l['lecturer_id'] for l in lecturers])
    print(f"{Fore.GREEN}Done! Total: {len(lecturers)} Lecturers, {len(students)} Students, {len(topics)} Topics.\n")

    async with aiohttp.ClientSession() as session:
        tasks = []
        
        # Helper to push batches
        async def push_data(data_list, type_name, label):
            success_count = 0
            with tqdm(total=len(data_list), desc=f"{Fore.MAGENTA}{label}", unit="rec", bar_format='{l_bar}{bar:30}{r_bar}') as pbar:
                for i in range(0, len(data_list), BATCH_SIZE):
                    batch = data_list[i : i + BATCH_SIZE]
                    processed, error = await send_batch(session, type_name, batch)
                    if error:
                        print(f"\n{Fore.RED}Error in batch {i//BATCH_SIZE + 1}: {error}")
                    success_count += processed
                    pbar.update(len(batch))
            return success_count

        # Execute pushes sequentially (to ensure lecturers exist before topics)
        print(f"{Fore.BLUE}[2/3] Starting high-speed API synchronization...")
        
        s_lecturers = await push_data(lecturers, "lecturers", "Lecturers")
        s_students = await push_data(students, "students", "Students ")
        s_topics = await push_data(topics, "topics", "Topics    ")

        print(f"\n{Fore.CYAN}{Style.BRIGHT}=== SYNCHRONIZATION SUMMARY ===")
        print(f"{Fore.GREEN}✔ Successfully synced {s_lecturers} lecturers.")
        print(f"{Fore.GREEN}✔ Successfully synced {s_students} students.")
        print(f"{Fore.GREEN}✔ Successfully synced {s_topics} topics.")
        print(f"{Fore.WHITE}Total records processed: {s_lecturers + s_students + s_topics}")
        print(Fore.YELLOW + "\nAll data is now ready for Gale-Shapley Algorithm testing and Demo.")

if __name__ == "__main__":
    asyncio.run(main())
