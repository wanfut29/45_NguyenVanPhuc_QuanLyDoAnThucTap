"""OPERATIONAL_FACULTY_V3. Pure deterministic snapshot generation, no network/DB."""
from pathlib import Path
from collections import defaultdict
from datetime import date,timedelta
import json,hashlib,random
from generator import order_tables,write_sql
DOMAINS=[
 ('Kỹ thuật phần mềm','PHP; SQL','Cổng quản lý yêu cầu và kiểm thử hồi quy cho dự án phần mềm','Requirements and Regression Testing Portal','phân tích yêu cầu, mô hình use case và kiểm thử hồi quy'),
 ('Hệ thống thông tin','Java; SQL','Hệ thống quản lý kho và truy vết giao nhận hàng hóa','Inventory and Shipment Traceability System','mô hình hóa nghiệp vụ, giao dịch SQL và nhật ký truy vết'),
 ('Khoa học dữ liệu','Python; SQL','Kho dữ liệu phân tích tiến độ học tập với quy trình ETL','Learning Progress Warehouse with ETL Pipelines','thiết kế ETL, chất lượng dữ liệu và dashboard tổng hợp'),
 ('Mạng và an toàn thông tin','JavaScript; Linux','Nền tảng kiểm tra phân quyền truy cập và nhật ký bảo mật web','Web Authorization and Security Audit Platform','RBAC, kiểm thử IDOR trên fixture và phân tích nhật ký'),
 ('Công nghệ ứng dụng','C#; IoT','Ứng dụng giám sát môi trường nhà kính bằng cảm biến mô phỏng','Greenhouse Monitoring with Simulated Sensors','thu thập dữ liệu cảm biến giả lập và cảnh báo theo ngưỡng'),
 ('Kỹ thuật phần mềm','JavaScript; React','Ứng dụng di động hỗ trợ lịch công việc và bàn giao kỹ thuật','Mobile Field Service and Handover Application','thiết kế API, trạng thái ngoại tuyến và đồng bộ dữ liệu'),
 ('Hệ thống thông tin','Java; SQL','Phân hệ quản trị nhân sự và quy trình nghỉ phép doanh nghiệp','Enterprise Human Resources and Leave Management','quy trình phê duyệt và kiểm soát quyền theo vai trò'),
 ('Khoa học dữ liệu','Python; NLP','Hệ thống truy xuất ngữ nghĩa danh mục đề tài học thuật','Semantic Retrieval for Academic Topic Catalogs','biểu diễn nội dung, truy xuất từ khóa và so sánh ngữ nghĩa'),
 ('Mạng và an toàn thông tin','Linux; Docker','Bộ giám sát cấu hình và phục hồi dịch vụ đám mây thử nghiệm','Test Cloud Configuration and Recovery Monitor','quan sát dịch vụ, kiểm thử lỗi và quy trình phục hồi'),
 ('Công nghệ ứng dụng','Python; Computer Vision','Ứng dụng nhận dạng đối tượng trên bộ ảnh hình học tổng hợp','Object Recognition on Synthetic Geometric Images','chuẩn hóa ảnh tổng hợp, đánh giá nhận dạng và giao diện tra cứu'),
 ('Kỹ thuật phần mềm','PHP; SQL','Cổng đặt lịch và quản lý vận hành nhà hàng có phân quyền','Role Based Restaurant Booking and Operations Portal','đặt lịch, kiểm soát cạnh tranh và lịch sử thay đổi'),
 ('Hệ thống thông tin','C#; SQL','Hệ thống thông tin quản lý lịch tiếp nhận dịch vụ chăm sóc sức khỏe','Healthcare Service Intake Scheduling System','lịch hẹn tổng hợp, phân quyền và tối thiểu hóa dữ liệu')]
STAGES=['ELIGIBLE','PENDING','OUTLINE_SUBMITTED','OUTLINE_REVISION','START','ACTIVE','LATE','FINAL_SUBMITTED','READY_DEFENSE','GRADED','COMPLETE','CANCELLED']
TASKS=['khảo sát quy trình và xác định phạm vi','phân tích yêu cầu và tiêu chí chấp nhận','mô hình hóa use case và dữ liệu','xây dựng schema và kiểm tra ràng buộc','triển khai đăng nhập và phân quyền','xây dựng phân hệ nghiệp vụ chính','tích hợp API và xử lý lỗi','thiết kế giao diện và kiểm thử thao tác','kiểm thử liên kết dữ liệu','kiểm thử quyền và tình huống biên','đo thời gian xử lý trên fixture','hoàn thiện báo cáo và bàn giao','rà soát phản hồi và sửa tài liệu','đối chiếu kết quả với yêu cầu','tổng hợp bài học và chuẩn bị bảo vệ']
FAMILY=['Lâm','Vũ','Đào','Mai','Phan','Trần','Nguyễn'];MIDDLE=['Minh','Ngọc','Quang','Thanh','Bảo'];GIVEN=['An','Bình','Duy','Hà','Linh','Nam','Phúc','Vy']
def name(i):return f'SYN {FAMILY[i%7]} {MIDDLE[(i//7)%5]} {GIVEN[(i//35)%8]} {i+1:04}'
def generate_operational(profile,meta,bundle):
 rng=random.Random(profile['seed']);asof=date.fromisoformat(profile['as_of']);stamp=str(asof)+' 00:00:00';rows={t['TABLE_NAME']:[] for t in meta['tables']};cols=defaultdict(list)
 for c in meta['columns']:cols[c['TABLE_NAME']].append(c)
 def add(table,**kw):
  value={c['COLUMN_NAME']:None for c in cols[table] if c['IS_NULLABLE']=='YES' and c['COLUMN_DEFAULT'] is None}
  for c in cols[table]:
   if c['DATA_TYPE'] in ('datetime','timestamp') and (c['IS_NULLABLE']=='NO' or c['COLUMN_DEFAULT']=='CURRENT_TIMESTAMP'):value[c['COLUMN_NAME']]=stamp
  value.update(kw);assert not (set(value)-{c['COLUMN_NAME'] for c in cols[table]}),(table,value);rows[table].append(value);return value
 for i,role in enumerate(['admin','dean','secretary','it_admin'],1):add('users',id=i,username='SYN-'+role.upper(),password=bundle[role]['hash'],full_name=name(2900+i),email=f'syn.{role}@example.test',role=role,department=DOMAINS[0][0],created_at='2023-08-01 00:00:00')
 lectures=list(range(5,75));students=list(range(75,2875));entusers=list(range(2875,2910))
 for k,i in enumerate(lectures):
  dom=DOMAINS[k%5];add('users',id=i,username=f'SYN-LEC-{k+1:04}',password=bundle['lecturer']['hash'],full_name=name(2800+k),email=f'syn.lecturer.{k+1}@example.test',role='lecturer',department=dom[0],expertise=dom[1],skills=dom[1],academic_rank=['TS','PGS','GS'][k%3],max_students_quota=[8,10,12][k%3],created_at='2023-08-01 00:00:00')
 cumulative=[];n=0
 for c in profile['cohort_counts']:n+=c;cumulative.append(n)
 participants=set(list(range(0,400))+list(range(680,1080))+list(range(1390,1790)))
 for k,i in enumerate(students):
  cohort=next(j for j,v in enumerate(cumulative) if k<v);eligible=k in participants or (cohort==2 and k%3!=0);intern=k in participants and ((k if k<400 else k-680 if k<1080 else k-1390)%400)>=240;dom=DOMAINS[k%12]
  add('users',id=i,username=f'SYN-STU-{k+1:04}',password=bundle['student']['hash'],full_name=name(k),email=f'syn.student.{k+1}@example.test',phone=None,role='student',department=dom[0],class_name=f'SYN-CNTT{21+cohort}-{k%5+1:02}',skills=DOMAINS[(k+2)%12][1] if k%7==0 else dom[1],expertise=dom[4],gpa=2.5 if intern else 3.1 if eligible else 2.0,conduct_points=70 if intern else 85 if eligible else 60,training_points=70 if intern else 85 if eligible else 60,credits_accumulated=150 if eligible else 45+cohort*20,total_credits_required=150,thesis_eligible=int(eligible and not intern),created_at=f'{2021+cohort}-08-01 00:00:00')
 for k,i in enumerate(entusers):add('users',id=i,username=f'SYN-ENT-ACCOUNT-{k+1:04}',password=bundle['enterprise']['hash'],full_name=name(3000+k),email=f'syn.enterprise.account.{k+1}@example.test',role='enterprise',created_at='2023-08-01 00:00:00')
 company=['Phần mềm sản phẩm','Dịch vụ công nghệ','Công nghệ bán lẻ','Vận tải và kho vận','Giáo dục số','Nông nghiệp thông minh','Viễn thông']
 for i in range(1,36):add('enterprises',id=i,name=f'SYN {company[(i-1)%7]} Hướng Việt {i:02}',full_name_vn=f'SYN Công ty {company[(i-1)%7]} Hướng Việt {i:02}',tax_code=f'SYN-TAX-{i:04}',email=f'syn.company.{i}@example.test',representative_name=name(3100+i),rep_position='Điều phối thực tập tổng hợp',address='SYN Khu công nghệ mô phỏng, địa chỉ không thực',status='inactive' if i==35 else 'active',is_verified=0,created_at='2023-08-01 00:00:00')
 for i,s in enumerate(['PHP','SQL','Java','Python','JavaScript','Linux','C#','IoT','React','NLP','Docker','Computer Vision'],1):add('skills',id=i,skill_name=s)
 skillids={s['skill_name']:s['id'] for s in rows['skills']}
 for u in rows['users']:
  if u['role']=='student':
   for skill in u['skills'].split('; '):add('user_skills',user_id=u['id'],skill_id=skillids[skill])
 stories=[];plans=[];documents=[];rid=0;tid=0;reportid=0;submissionid=0;milestoneid=0;councilid=0;topicsets=[]
 for year in range(3):
  y=2024+year;start=date(y,7,1);created=str(start-timedelta(days=60))+' 00:00:00';topicids=[]
  add('registration_rounds',id=year+1,semester='Hè',academic_year=f'{y}-{y+1}',start_date=str(start-timedelta(days=30))+' 00:00:00',end_date=('2026-10-31' if year==2 else str(start+timedelta(days=7)))+' 23:59:59',status='open' if year==2 else 'closed',research_directions='Hệ thống phần mềm; dữ liệu; an toàn thông tin; IoT',created_at=created)
  for j in range(profile['topic_supply_per_year'][year]):
   tid+=1;topicids.append(tid);typ='thesis' if j<240 or j>=400 else 'internship';dom=DOMAINS[j%12];lecturer=lectures[j%70]
   title=f'SYN-TOP-{tid:04} {dom[2]}';description=f'English title: {dom[3]}. Mục tiêu: xây dựng {dom[2].lower()} trong phạm vi dữ liệu tổng hợp. Phương pháp: {dom[4]}. Công nghệ: {dom[1]}. Phạm vi: quản lý một phân hệ với phân quyền và nhật ký. Kết quả: ứng dụng thử nghiệm, mã nguồn và báo cáo kiểm thử. Từ khóa: {dom[1]}; {dom[0]}. Năm học: {y}-{y+1}. Dữ liệu và tổ chức đều giả lập.'
   # Unregistered supply covers proposal moderation states without invalid registration.
   approval='pending' if year==2 and j>=510 and j%2==0 else 'rejected' if year==2 and j>=510 else 'approved'
   add('topics',id=tid,title=title,description=description,max_slots=1,lecturer_id=lecturer,creator_id=lecturer,source='student' if approval!='approved' else 'lecturer',status='closed' if year<2 else 'open',approval_status=approval,rejection_reason='Phạm vi cần thu hẹp và làm rõ tiêu chí kiểm thử.' if approval=='rejected' else None,type=typ,created_at=created)
  topicsets.append(topicids)
  baseidx=[0,680,1390][year]
  for j in range(400):
   student=students[baseidx+j];typ='thesis' if j<240 else 'internship';local=j if typ=='thesis' else j-240;hero=year==2 and local<12;stage=STAGES[local] if hero else 'REJECTED' if year==2 and local==49 else 'FLAGGED' if year==2 and local==35 else 'PARTIAL' if year==2 and local==36 else 'COMPLETE' if year<2 or local%10==0 else ['PENDING','START','ACTIVE','LATE','FINAL_SUBMITTED','ACTIVE','ACTIVE','READY_DEFENSE','ACTIVE','OUTLINE_REVISION'][local%10]
   alias=f'DEMO-STUDENT-{typ.upper()}-{stage}' if hero else f'SYN-{typ.upper()}-{y}-{local+1:03}';topic=rows['topics'][topicids[j]-1];dom=DOMAINS[j%12];lecturer=topic['lecturer_id'];scenario=f'SCN-{typ.upper()}-{local+1:03}' if hero else f'SCN-{typ.upper()}-{y}-{local+1:03}'
   story={'scenario_id':scenario,'alias':alias,'hero':hero,'student_id':student,'username':rows['users'][student-1]['username'],'topic_id':topic['id'],'supervisor_id':lecturer,'type':typ,'year':y,'stage':stage,'registration_id':None,'document_ids':[],'report_ids':[],'current_state':stage,'next_action':'Review current stage through authorized actor','system_gaps':[]}
   if stage=='ELIGIBLE':stories.append(story);continue
   rid+=1;story['registration_id']=rid;late=stage=='LATE';started=start if stage not in ['PENDING','OUTLINE_SUBMITTED','OUTLINE_REVISION','START'] else date(y,9,15) if stage!='START' else date(y,10,1)
   if year==2 and stage in ['ACTIVE','LATE']:started=date(2026,8,10)
   status='pending' if stage=='PENDING' else 'rejected' if stage=='REJECTED' else 'cancelled' if stage=='CANCELLED' else 'approved';outline='none' if stage in ['PENDING','START','REJECTED','CANCELLED'] else 'submitted' if stage=='OUTLINE_SUBMITTED' else 'rejected' if stage=='OUTLINE_REVISION' else 'approved';regdate=str(started-timedelta(days=14))+' 09:00:00';approve=None if status=='pending' else str(started-timedelta(days=7))+' 09:00:00'
   reg=add('registrations',id=rid,student_id=student,topic_id=topic['id'],lecturer_id=lecturer,status=status,registration_date=regdate,start_date=str(started) if outline=='approved' else None,approved_at=approve,outline_status=outline,grading_status='pending',final_submission_status='none',rejection_reason='Bổ sung mô hình dữ liệu, tiêu chí kiểm thử và phạm vi triển khai.' if outline=='rejected' else 'Sinh viên xin hủy để điều chỉnh kế hoạch học tập.' if status=='cancelled' else None)
   if outline!='none':
    versions=[1,2] if stage in ['COMPLETE','ACTIVE'] and local%3==0 else [1]
    for version in versions:
     path=f'/tmp/td01-r3-artifacts/SYN{y}_{rid:04}_DeCuong_v{version}.pdf';documents.append({'path':path,'category':'outline','registration_id':rid,'version':version,'title':dom[3]});reg['outline_file']=path
    reg['outline_content_hash']=None # prepare derives SHA256 from exact emitted PDF bytes
   weeks=0 if stage in ['PENDING','OUTLINE_SUBMITTED','OUTLINE_REVISION','START','CANCELLED','REJECTED'] else 12 if stage in ['COMPLETE','GRADED','FLAGGED','PARTIAL','READY_DEFENSE','FINAL_SUBMITTED'] else 8
   for w in range(1,weeks+1):
    if late and w==5:continue
    reportid+=1;when=started+timedelta(days=7*w+(3 if late and w==4 else 0));assert when<=asof
    path=f'/tmp/td01-r3-artifacts/SYN{y}_{rid:04}_BaoCaoTienDo_Tuan{w:02}.pdf' if w in [1,8,12] else None
    add('weekly_reports',id=reportid,registration_id=rid,week_number=w,report_paper=f'Tuần {w}: {TASKS[w-1]} cho {dom[2].lower()}. Đã đối chiếu yêu cầu và ghi lại kết quả thử nghiệm trên dữ liệu tổng hợp.',report_product=f'Hoàn thành bước {w} của phân hệ {dom[0]}; khó khăn: xác định tình huống biên và liên kết dữ liệu. Tuần kế tiếp: {TASKS[min(w,14)]}.',file_path=path,lecturer_comment='Làm rõ điều kiện đầu vào và bổ sung ca kiểm thử lỗi.' if late and w==4 else 'Tiến độ phù hợp; tiếp tục ghi rõ kết quả kiểm thử và tiêu chí hoàn thành.',status='revision_required' if late and w==4 else 'pending' if stage=='ACTIVE' and w==weeks else 'approved',created_at=str(when)+' 10:00:00');story['report_ids'].append(reportid)
    if path:documents.append({'path':path,'category':'progress_report','registration_id':rid,'version':w,'title':dom[3]})
   if weeks:
    for phase,phname in enumerate(['Bảo vệ Đề cương','Chương 1-2','Source Code','Bản hoàn chỉnh'],1):
     if phase>2 and stage not in ['COMPLETE','GRADED','FLAGGED','PARTIAL','READY_DEFENSE','FINAL_SUBMITTED']:continue
     milestoneid+=1;path=reg['outline_file'] if phase==1 else f'/tmp/td01-r3-artifacts/SYN{y}_{rid:04}_Moc{phase}.pdf';when=started+timedelta(days=[3,30,60,83][phase-1]);add('thesis_milestones',id=milestoneid,student_id=student,reg_id=rid,phase_name=phname,phase_order=phase,deadline_date=str(when+timedelta(days=3)),status='approved' if phase<4 or stage!='FINAL_SUBMITTED' else 'submitted',file_path=path,submitted_at=str(when)+' 09:00:00',reviewed_at=str(when+timedelta(days=1))+' 09:00:00' if phase<4 or stage!='FINAL_SUBMITTED' else None,lecturer_comment='Đã đối chiếu mục tiêu, sản phẩm và kế hoạch kiểm thử.',created_at=regdate)
     documents.append({'path':path,'category':'milestone','registration_id':rid,'version':phase,'title':dom[3]})
   if stage in ['FINAL_SUBMITTED','READY_DEFENSE','GRADED','FLAGGED','PARTIAL','COMPLETE']:
    submissionid+=1;when=started+timedelta(days=85);path=f'/tmp/td01-r3-artifacts/SYN{y}_{rid:04}_Source_Final.zip';fstatus='pending' if stage=='FINAL_SUBMITTED' else 'approved';add('submissions',id=submissionid,registration_id=rid,file_path=path,file_name=Path(path).name,note=f'Hồ sơ tổng hợp {dom[3]}, gồm báo cáo PDF và mã nguồn tự tạo cho fixture.',status=fstatus,submitted_at=str(when)+' 10:00:00',lecturer_comment=None if fstatus=='pending' else 'Sản phẩm và báo cáo đáp ứng phạm vi đã duyệt.');reg['final_submission_status']='submitted' if fstatus=='pending' else 'approved';story['document_ids'].append(submissionid);documents.append({'path':path,'category':'final_dossier','registration_id':rid,'version':1,'title':dom[3]})
   if stage in ['READY_DEFENSE','GRADED','FLAGGED','PARTIAL','COMPLETE'] and typ=='thesis':
    serial=sum(1 for p in plans if p['defense_date'].startswith(str(y)));defense_date=started+timedelta(days=90+serial//12);members=[i for i in lectures if i!=lecturer][:3];group=serial//6;councilkey=(year,group)
    councilid=year*100+group+1
    if not any(c['id']==councilid for c in rows['councils']):
     add('councils',id=councilid,name=f'SYN Hội đồng {y} nhóm {group+1:02}',room=f'SYN-P{group%6+1:02}',location=f'SYN-P{group%6+1:02}',defense_date=str(defense_date),session='morning',status='draft',created_at=regdate)
     add('defense_councils',id=councilid,council_name=f'SYN Hội đồng đánh giá {y} nhóm {group+1:02}',program_type='standard',defense_date=str(defense_date),session='morning',time_slot='08:00-14:00',room=f'SYN-P{group%6+1:02}',status='scheduled',created_at=regdate)
     for k,i in enumerate(members):add('council_members',id=len(rows['council_members'])+1,council_id=councilid,lecturer_id=i,role=['Chủ tịch','Thư ký','Thành viên'][k],role_in_council=['president','secretary','member'][k])
    # Production application creates defense sessions after load with distinct times, real eligibility and clock freeze.
    plans.append({'registration_id':rid,'council_id':councilid,'defense_date':str(defense_date)+f' {8+(serial%12)//2:02}:{30*(serial%2):02}:00','location':f'SYN-P{group%6+1:02}','members':[{'lecturer_id':i,'role':role} for i,role in zip(members,['Chủ tịch','Thư ký','Phản biện'])],'complete':stage in ['GRADED','FLAGGED','PARTIAL','COMPLETE'],'approve':stage in ['GRADED','FLAGGED','PARTIAL','COMPLETE'],'clock':str(defense_date-timedelta(days=1))+' 09:00:00'})
   if stage in ['READY_DEFENSE','GRADED','FLAGGED','PARTIAL','COMPLETE'] and typ=='thesis':
    plan=plans[-1];add('defense_schedules',id=len(rows['defense_schedules'])+1,registration_id=rid,defense_date=plan['defense_date'],location=plan['location'],council_members='; '.join(str(m['lecturer_id']) for m in plan['members']),created_at=plan['clock']);add('council_assignments',id=len(rows['council_assignments'])+1,council_id=councilid,registration_id=rid,time_slot=plan['defense_date'][11:])
   if stage in ['GRADED','FLAGGED','PARTIAL','COMPLETE']:
    # Actual production calculator fills final_score; no synthetic AI-derived grade.
    base=6.5+(local%9)*.25
    add('grades',id=rid,registration_id=rid,type=typ,tp1_score=0,tp2_score=base,tp3_score=base+.2,tp4_score=base+.1,supervisor_score=base+.1,examiner_score=base+.1,score_1=base+.1,score_2=base+.1,score_3=base+.1,final_score=None,council_remark='Đạt yêu cầu về sản phẩm, kiểm thử và trình bày; số liệu hoàn toàn tổng hợp.')
    add('reviews',id=len(rows['reviews'])+1,registration_id=rid,lecturer_id=lecturer,score=base+.1)
   if stage=='FLAGGED':rows['grades'][-1]['score_3']=base-3
   if stage=='PARTIAL':rows['grades'][-1].update(tp2_score=None,tp3_score=None,tp4_score=None,score_1=None,score_2=None,score_3=None)
   if stage=='COMPLETE':story['target_completion']=True
   if typ=='internship':story['system_gaps'].append('Enterprise evaluation/authoritative account binding not representable; academic internal internship only; TP1 not forged')
   if hero:story['next_action']={'PENDING':'Lecturer reviews pending registration','OUTLINE_SUBMITTED':'Supervisor approves or rejects outline','OUTLINE_REVISION':'Student resubmits revised outline','START':'Student submits outline','ACTIVE':'Submit next weekly report','LATE':'Resubmit week4 and supply missing week5','FINAL_SUBMITTED':'Supervisor reviews final dossier','READY_DEFENSE':'Secretary schedules and Dean reviews defense','GRADED':'Dean/secretary finalizes grade','COMPLETE':'Read-only finalized/locked result; local Trust verification','CANCELLED':'Terminal cancelled registration'}.get(stage,'Browse approved topics')
   stories.append(story)
 # Separate enterprise-originated opportunities and limited representable B2B starting/active fixtures.
 for k in range(70):
  dom=DOMAINS[k%12];add('enterprise_topics',id=k+1,enterprise_id=k%34+1,title=f'SYN-ENT-TOP-{k+1:04} {dom[2]}',description=f'English title: {dom[3]}. Công việc: {dom[4]}. Sản phẩm thử nghiệm: phân hệ dùng {dom[1]}; dữ liệu hoàn toàn tổng hợp.',skill_requirements=dom[1],status=['pending','active','closed'][k%3],audit_status=['pending','approved','rejected'][k%3],audit_comment='Kiểm tra phạm vi, điều kiện thực tập và quyền sở hữu nội dung.',created_at='2026-06-01 00:00:00')
 for k,status in enumerate(['pending','accepted','rejected']):
  # Only pending enterprise/mentor decisions, no forged accepted enterprise-authorized case.
  add('topic_applications',id=k+1,topic_id=k+1,student_id=students[1800+k],lecturer_id=lectures[k],status='pending' if status=='accepted' else status,mentor_status='pending',enterprise_status='pending',application_date='2026-09-01 09:00:00',feedback='Chờ xác lập quyền doanh nghiệp; không suy quan hệ từ ID/email.')
 for k in range(1800,1820):
  rows['users'][students[k]-1].update(gpa=2.5,conduct_points=70,training_points=70,credits_accumulated=150,thesis_eligible=0)
 add('enterprise_reviews',id=1,enterprise_id=1,rating=4,reason_type='GOOD_EXPERIENCE',comment='Phản hồi tự khai về môi trường thực tập mô phỏng; chưa phải xác nhận doanh nghiệp.',created_at='2026-09-05 00:00:00')
 add('announcements',id=1,title='SYN Lịch tiếp nhận hồ sơ và hướng dẫn kiểm thử học kỳ',content='Khoa mô phỏng tiếp nhận đề cương, báo cáo tuần và hồ sơ cuối kỳ theo từng trạng thái; không gửi email ngoài.',created_at='2026-06-01 00:00:00')
 add('document_templates',id=1,template_name='SYN Mẫu tổng hợp đề cương học thuật',html_content='<h1>Đề cương mô phỏng</h1><p>Mục tiêu, phạm vi, phương pháp, tiến độ và tiêu chí kiểm thử.</p>',created_at='2026-06-01 00:00:00')
 add('documents',id=1,title='SYN Kế hoạch triển khai học kỳ của khoa',content='Kế hoạch tổ chức đăng ký, hướng dẫn và kiểm thử hồ sơ tổng hợp.',html_content='<h1>Kế hoạch học kỳ</h1><p>Kiểm tra dữ liệu và quy trình nghiệp vụ trên môi trường thử nghiệm.</p>',status='draft',created_at='2026-06-01 00:00:00',updated_at='2026-06-02 00:00:00')
 for i,(key,val) in enumerate([('thesis_min_gpa','2.8')],1):add('system_settings',id=i,setting_key=key,setting_value=val)
 hero=[s for s in stories if s['hero']]
 for i,s in enumerate(hero,1):add('notifications',id=i,user_id=s['student_id'],title='SYN Cập nhật bước xử lý hồ sơ',message=s['next_action'],type='info',created_at='2026-10-06 00:00:00')
 add('preferences',id=1,user_id=hero[0]['student_id'],target_id=hero[0]['topic_id'],preference_type='student_to_topic',priority=1,created_at='2026-10-01 00:00:00')
 add('ai_feedbacks',id=1,student_id=hero[0]['student_id'],topic_id=hero[0]['topic_id'],prompt_text='Quan tâm chủ đề kiểm thử phần mềm; tín hiệu sở thích tự khai, không RLHF.',is_relevant=1,created_at='2026-10-01 00:00:00')
 active=next(s for s in hero if s['stage']=='ACTIVE');cancel=next(s for s in hero if s['stage']=='CANCELLED');complete=next(s for s in hero if s['stage']=='COMPLETE')
 add('cancel_requests',id=1,registration_id=cancel['registration_id'],reason='Thay đổi kế hoạch học tập; đề nghị hủy hồ sơ mô phỏng.',status='approved',created_at='2026-06-26 00:00:00')
 add('topic_change_requests',id=1,registration_id=active['registration_id'],new_title='SYN Điều chỉnh phạm vi ứng dụng quản lý công việc ngoại tuyến',reason='Thu hẹp chức năng đồng bộ để đủ thời gian kiểm thử.',status='pending',created_at='2026-08-12 00:00:00')
 add('topic_transfer_requests',id=1,registration_id=active['registration_id'],old_topic_id=active['topic_id'],new_topic_id=topicsets[2][-11],old_lecturer_id=active['supervisor_id'],new_lecturer_id=rows['topics'][topicsets[2][-11]-1]['lecturer_id'],reason='Đề nghị chuyển phạm vi nghiên cứu sang hướng chuyên môn phù hợp.',final_status='pending',created_at='2026-08-12 00:00:00')
 add('exception_requests',id=1,student_id=students[-1],reason='Đề nghị xem xét điều kiện tham gia; dữ liệu và minh chứng tổng hợp.',proof_file='/tmp/td01-r3-artifacts/SYN_DonDacCach.pdf',status='pending',created_at='2026-09-20 00:00:00');documents.append({'path':'/tmp/td01-r3-artifacts/SYN_DonDacCach.pdf','category':'exception_proof','registration_id':None,'version':1,'title':'Synthetic Academic Exception Request'})
 add('grade_appeals',id=1,registration_id=complete['registration_id'],student_id=complete['student_id'],reason='Đề nghị đối chiếu nhận xét và rubric trong hồ sơ tổng hợp.',status='pending',created_at='2026-10-05 00:00:00')
 # Non-hero edge stories exercise supported rejection/cancellation states without changing heroes.
 regmap={x['id']:x for x in rows['registrations']}
 edge=next(s for s in stories if not s['hero'] and s['year']==2026 and s['stage']=='OUTLINE_REVISION')
 regmap[edge['registration_id']].update(outline_status='pending',rejection_reason=None);edge.update(stage='OUTLINE_PENDING',current_state='OUTLINE_PENDING')
 edge=next(s for s in stories if not s['hero'] and s['year']==2026 and s['stage']=='FINAL_SUBMITTED')
 regmap[edge['registration_id']].update(final_submission_status='rejected',rejection_reason='Thiếu đối chiếu rubric và bảng kiểm thử; yêu cầu nộp lại hồ sơ.')
 for sub in rows['submissions']:
  if sub['registration_id']==edge['registration_id']:sub.update(status='rejected',lecturer_comment='Bổ sung kết quả kiểm thử và bảng đối chiếu yêu cầu.')
 edge.update(stage='FINAL_REJECTED',current_state='FINAL_REJECTED')
 candidates=[s for s in stories if not s['hero'] and s['year']==2026 and s['stage']=='READY_DEFENSE'][:2]
 for edge,decision in zip(candidates,['reject','cancel']):
  plan=next(p for p in plans if p['registration_id']==edge['registration_id']);plan['decision']=decision;edge.update(stage='DEFENSE_'+decision.upper(),current_state='DEFENSE_'+decision.upper())
 for table in profile['tier_c']:assert not rows[table],table
 return rows,stories,plans,documents
