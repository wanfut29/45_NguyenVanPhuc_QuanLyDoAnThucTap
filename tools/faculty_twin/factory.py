"""Fictional faculty personas and technically coherent project catalog (stdlib)."""
from pathlib import Path
import json,random,hashlib,sys
from runtime import WORK,php,state
PROFILES={'PILOT':dict(students=40,lecturers=8,staff=7,enterprises=5,topics=30,attempts=32),'FACULTY_MINI':dict(students=300,lecturers=20,staff=10,enterprises=12,topics=140,attempts=180),'FACULTY_FULL':dict(students=1450,lecturers=60,staff=20,enterprises=40,topics=550,attempts=900)}
PROGRAMS=[('CNTT','Công nghệ thông tin','PHP; SQL; JavaScript'),('KTPM','Kỹ thuật phần mềm','Java; UML; Testing'),('HTTT','Hệ thống thông tin','SQL; ETL; BPMN'),('KHMT','Khoa học máy tính','Python; Machine Learning; Statistics'),('MMT','Mạng máy tính và truyền thông','Linux; Networks; Security')]
DOMAINS=[
('quản lý lịch khám và hàng đợi','trung tâm chăm sóc sức khỏe','xử lý đặt lịch đồng thời, mã hóa dữ liệu liên hệ và nhật ký truy cập','PHP, SQL, phân quyền theo quan hệ','xung đột lịch, hủy hẹn, cập nhật thứ tự phục vụ'),
('quản lý kho theo lô và hạn sử dụng','chuỗi cửa hàng thực phẩm','giao dịch tồn kho nguyên tử, FIFO và cảnh báo hạn dùng','Java, SQL, kiểm thử tích hợp','xuất vượt tồn, đổi lô, hoàn trả hàng'),
('cổng tiếp nhận yêu cầu dịch vụ','trung tâm hỗ trợ sinh viên','máy trạng thái ticket, phân công theo năng lực và SLA','PHP, REST, BPMN','phân công trùng, đóng yêu cầu khi còn công việc, giới hạn truy cập'),
('phân tích dữ liệu tiêu thụ điện','khu học xá','ETL theo cửa sổ thời gian, loại bản ghi lặp và theo dõi độ trễ','Python, SQL, thống kê chuỗi thời gian','thiếu điểm đo, đồng hồ lệch giờ, giá trị ngoại lai'),
('giám sát truy cập mạng','phòng thực hành','thu thập sự kiện, lọc địa chỉ, tổng hợp cửa sổ và cảnh báo có căn cứ','Linux, mạng máy tính, bảo mật','trùng gói tin, tấn công vét cạn, mất kết nối collector'),
('quản lý phiên bản tài liệu','nhóm nghiên cứu','checksum SHA-256, lineage và cấp quyền theo dự án','Python, lưu trữ, kiểm thử hệ thống','ghi đè bản đã khóa, truy cập chéo nhóm, tệp không đúng MIME'),
('hỗ trợ tra cứu học liệu','thư viện khoa','tách metadata khỏi nội dung, BM25 và đánh giá truy vấn không có đáp án','Python, truy hồi thông tin, SQL','trích dẫn thiếu nguồn, tài liệu mâu thuẫn, truy vấn rỗng'),
('lập lịch phòng và thiết bị','khối phòng thí nghiệm','ràng buộc tài nguyên, khoảng thời gian và chính sách ưu tiên','Java, CSP, giao dịch cơ sở dữ liệu','trùng phòng, quá công suất, điều chỉnh lịch sau khi duyệt'),
('quản lý đơn hàng đa kênh','đơn vị phân phối sách','idempotency, đối soát thanh toán và sự kiện nghiệp vụ','PHP, hàng đợi, SQL','gửi lại yêu cầu, thanh toán thất bại, tồn kho thay đổi'),
('phân loại phản hồi dịch vụ','đơn vị khảo sát chất lượng','đánh giá nhãn độc lập, phân tách tập huấn luyện và hiệu chỉnh độ tin cậy','Python, học máy, thống kê','mất cân bằng nhãn, dữ liệu ngoài phân bố, thông tin cá nhân'),
('theo dõi bảo trì tài sản','trung tâm thiết bị','lịch bảo dưỡng, lịch sử linh kiện và phân quyền kỹ thuật viên','Java, SQL, kiểm thử chấp nhận','hai phiếu cùng tài sản, thiếu linh kiện, trạng thái không hợp lệ'),
('quản lý tuyển dụng thực tập','đơn vị phát triển phần mềm','tenant isolation, tiêu chí kỹ năng tự khai và duyệt phân công','PHP, RBAC, SQL','doanh nghiệp truy cập hồ sơ ngoài phạm vi, vượt sức chứa, hủy phân công'),
('phát hiện bất thường dữ liệu cảm biến','nhà kính thực nghiệm','pipeline chuẩn hóa dữ liệu, baseline thống kê và giải thích cảnh báo','Python, IoT, thống kê','mất mẫu, độ trễ truyền, cảm biến kẹt giá trị'),
('quản lý học phần và đề cương','bộ phận đào tạo','quản lý hiệu lực phiên bản, duyệt hai bước và truy vết điều chỉnh','Java, UML, SQL','sửa bản đang áp dụng, thiếu người duyệt, sai học kỳ'),
('đối soát dữ liệu khách hàng','nhóm vận hành bán lẻ','khóa định danh, phát hiện trùng và hàng đợi xét duyệt thủ công','Python, ETL, chất lượng dữ liệu','gộp nhầm hồ sơ, email thiếu định dạng, thao tác không có quyền')]
CONTEXTS=['cơ sở phía đông','cơ sở phía tây','cơ sở trung tâm','chi nhánh ven đô','khối dịch vụ nội bộ','mô hình liên cơ sở','mạng lưới cộng tác','kênh trực tuyến','đơn vị vệ tinh','cụm thực hành','hệ thống phân tán','nền tảng di động','cổng tự phục vụ','dịch vụ đa ngôn ngữ','nhóm vận hành ca đêm','mô hình đồng bộ ngoại tuyến','quy trình hai cấp','đợt cao điểm','hạ tầng dự phòng','dịch vụ tích hợp']
FAMILY=['Trần','Lê','Nguyễn','Phạm','Đỗ','Vũ','Đặng','Bùi','Hồ','Võ','Ngô','Dương','Mai','Tô','Đinh','Cao','Lý','Lâm','Tạ','Đoàn']
MIDDLE=['Minh','Thanh','Ngọc','Gia','Quang','Hoàng','Khánh','Bảo','Phương','Hải','Thành','Hữu','Đức','Thiên','Tường','Nhật','Anh','Trúc','Tuệ','Diệu']
GIVEN=['An','Bình','Châu','Dũng','Hạnh','Khang','Linh','Nam','Nguyên','Phúc','Quỳnh','Sơn','Thảo','Trâm','Trang','Uyên','Vi','Vinh','Yến','Đạt']
def name(i):return FAMILY[(i//400)%20]+' '+MIDDLE[(i//20)%20]+' '+GIVEN[i%20]
def build(profile):
 c=PROFILES[profile];rng=random.Random(20261102);users=[];personas=[]
 def add(i,u,role,program=0,**kw):
  row=dict(id=i,username=u,full_name=name(i),email=u+'@example.test',role=role,is_active=1,is_deleted=0,account_status='active',department='Khoa Công nghệ thông tin',**kw);users.append(row);personas.append({'id':i,'role':role,'program':PROGRAMS[program%5][1],'faculty_id':1,'objectives':{'student':'Đăng ký, nộp hồ sơ và theo dõi phản hồi','lecturer':'Hướng dẫn, phản hồi và đánh giá nháp','enterprise':'Tiếp nhận và theo dõi thực tập'}.get(role,'Quản trị theo phạm vi vai trò'),'source':'GENERATED_TEST_CONTENT'})
 for i,role in enumerate(['it_admin','admin','dean','secretary','admin','secretary','dean']+[('secretary' if j%2 else 'admin')for j in range(max(0,c['staff']-7))],1):add(i,role+str(i),role)
 lecturers=[]
 for i in range(c['lecturers']):
  uid=100+i;rank=['TS','TS','TS','PGS','GS'][i%5];quota={'TS':8,'PGS':10,'GS':12}[rank];add(uid,'gv'+str(i+1).zfill(3),'lecturer',i%5,academic_rank=rank,max_students_quota=quota,expertise=PROGRAMS[i%5][1],skills=PROGRAMS[i%5][2]);lecturers.append(uid)
 students=[]
 for i in range(c['students']):
  uid=1000+i;cohort=2022+(i%4);code=PROGRAMS[i%5][0];eligible=i%17!=0
  add(uid,'sv'+str(cohort)[2:]+str(i+1).zfill(5),'student',i%5,class_name=code+str(cohort)[2:]+['A','B','C'][i%3],skills=PROGRAMS[i%5][2],gpa=round(max(2.0,min(3.98,rng.gauss(3.25,.35))),2) if eligible else 2.4,conduct_points=rng.randint(82,99) if eligible else 72,training_points=90,credits_accumulated={2022:132,2023:118,2024:78,2025:34}[cohort],total_credits_required=150,thesis_eligible=int(eligible and cohort<=2023));students.append(uid)
 enterprises=[];bindings=[]
 sectors=['Hệ thống số','Giải pháp dữ liệu','Phần mềm ứng dụng','Hạ tầng mạng','Nền tảng dịch vụ']
 words=['An Lạc','Minh Hà','Tường Vân','Thiên Phú','Gia Khánh','Trúc Lâm','Hải Bình','Đông Nguyên']
 for i in range(c['enterprises']):
  uid=4000+i;add(uid,'dn'+str(i+1).zfill(3),'enterprise');enterprises.append(dict(id=i+1,name='Công ty '+sectors[i%5]+' '+words[(i//5)%8],tax_code='LOCAL-DN-'+str(i+1).zfill(4),email='lienhe'+str(i+1)+'@example.test',status='active',is_verified=0,max_letters=8));bindings.append({'account_id':uid,'enterprise_id':i+1})
 topics=[]
 for i in range(c['topics']):
  dom=DOMAINS[i%len(DOMAINS)];context=CONTEXTS[(i//len(DOMAINS))%len(CONTEXTS)];generation=i//(len(DOMAINS)*len(CONTEXTS));mode=['kiến trúc hướng dịch vụ','mô hình xử lý theo sự kiện','thiết kế ưu tiên khả năng kiểm chứng'][generation%3];title='Xây dựng hệ thống '+dom[0]+' cho '+dom[1]+' - '+context+' với '+mode
  description=f'''Bài toán tập trung vào {dom[1]} tại {context}. Các tác nhân gồm người sử dụng dịch vụ, cán bộ phụ trách và quản trị viên có phạm vi rõ ràng. Mục tiêu là phân tích quy trình hiện tại, thiết kế mô hình dữ liệu và xây dựng nguyên mẫu có khả năng kiểm tra độc lập.\nPhương pháp: {dom[2]}. Công nghệ dự kiến gồm {dom[3]}. Nhóm thực hiện cần mô tả transaction boundary, khóa định danh, vòng đời dữ liệu và trường hợp lỗi. Kiến trúc lựa chọn là {mode}; lựa chọn này phải được giải thích bằng nhu cầu triển khai và chi phí vận hành.\nKế hoạch kiểm thử gồm {dom[4]}. Sản phẩm bàn giao gồm đặc tả yêu cầu, thiết kế dữ liệu, nguyên mẫu, bộ kiểm thử, báo cáo kết quả đo và hướng dẫn tái lập. Không đặt chỉ tiêu độ chính xác hay hiệu năng như một kết quả đã đo. Chỉ sử dụng dữ liệu được phép và ghi nhận nguồn tài liệu nghiên cứu.\nTiêu chí đánh giá: tính đúng của các chuyển trạng thái, kiểm soát truy cập theo quan hệ, xử lý retry không tạo giao dịch lặp, truy vết lỗi và khả năng phục hồi. Ngữ cảnh mở rộng của hồ sơ là {PROGRAMS[i%5][1]} với nhóm kỹ năng {PROGRAMS[i%5][2]}.'''
  topics.append(dict(title=title,description=description,lecturer_id=lecturers[i%len(lecturers)],max_slots=2 if i%7==0 else 1,type='internship' if i%4==0 else 'thesis',check_duplicate=True))
 rounds=[dict(semester='HK1',academic_year='2026-2027',start='2026-09-01 00:00:00',end='2026-12-15 23:59:59',status='open'),dict(semester='HK2',academic_year='2025-2026',start='2026-01-15 00:00:00',end='2026-06-15 23:59:59',status='closed')]
 skills=[dict(id=i+1,skill_name=s)for i,s in enumerate(['PHP','SQL','JavaScript','Java','UML','Testing','Python','ETL','BPMN','Machine Learning','Statistics','Linux','Networks','Security'])]
 skillids={s['skill_name']:s['id']for s in skills};user_skills=[]
 for u in users:
  for v in u.get('skills','').split('; '):
   if v in skillids:user_skills.append(dict(user_id=u['id'],skill_id=skillids[v]))
 master={'users':users,'enterprises':enterprises,'enterprise_bindings':bindings,'skills':skills,'user_skills':user_skills,'rounds':rounds}
 candidates=[u for u in students if (u-1000)%4 in [0,1]]
 regs=[dict(student_id=candidates[i],topic_id=i%len(topics)+1,lecturer_id=topics[i%len(topics)]['lecturer_id'],outcome='rejected' if i%10 in[7,8]else 'pending' if i%10==9 else 'approved')for i in range(min(c['attempts'],len(candidates)))]
 private=WORK/'private'/profile;private.mkdir(exist_ok=True);private.chmod(0o700)
 for n,o in [('master.json',master),('topics.json',{'topics':topics}),('registration_plan.json',{'registrations':regs}),('personas.json',personas)]:
  p=private/n;p.write_text(json.dumps(o,ensure_ascii=False,indent=2));p.chmod(0o600)
 model={'dataset_version':'FACULTY-DIGITAL-TWIN-1.0','profile':profile,'seed':20261102,'as_of':'2026-11-02','programs':[{'code':x[0],'name':x[1]}for x in PROGRAMS],'faculty':'Khoa Công nghệ thông tin','program_storage':'Restricted sidecar plus existing class_name/department; no new schema columns','targets':c,'identities':'Entirely fictional combinations; reserved example.test addresses','workflow_policy':'Actual use cases; policy-blocked progression stays blocked','natural_local_display':True,'notification_boundary':'Local-only; no mail/SMS provider credentials configured'}
 (WORK/'FACULTY_POPULATION_MODEL.json').write_text(json.dumps(model,indent=2,ensure_ascii=False))
 registry=[]
 for u in users:registry.append(dict(RECORD_ID='users:'+str(u['id']),CONTENT_HASH=hashlib.sha256(json.dumps({k:v for k,v in u.items()if k!='password'},sort_keys=True,ensure_ascii=False).encode()).hexdigest(),CREATION_METHOD='GENERATED_TEST_CONTENT',SOURCE_IDENTIFIER='FACULTY_PERSONA_FACTORY_V1',SOURCE_CONFIDENCE='FICTIONAL',VERIFICATION_STATUS='INTERNAL_SCHEMA_VALIDATION',IMPORT_BATCH=profile,DATASET_VERSION='1.0',BUSINESS_ENTITY_LINK='users:'+str(u['id']),GENERATED_AT='2026-11-02T00:00:00Z',REVIEW_STATUS='ENGINEERING_REVIEW_REQUIRED'))
 (private/'DATA_SOURCE_REGISTRY.json').write_text(json.dumps(registry,indent=2,ensure_ascii=False));return master,topics,regs
if __name__=='__main__':
 p=sys.argv[1];master,topics,regs=build(p);print(json.dumps({'profile':p,'users':len(master['users']),'topics':len(topics),'registration_attempts':len(regs)}))
