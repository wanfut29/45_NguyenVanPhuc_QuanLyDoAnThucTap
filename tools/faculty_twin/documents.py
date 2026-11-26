"""Create original project reports. Run with bundled Python containing reportlab."""
from pathlib import Path
import json,hashlib,sys,zipfile,io,html
from reportlab.platypus import SimpleDocTemplate,Paragraph,Spacer,Table,TableStyle,PageBreak,KeepTogether
from reportlab.lib.styles import getSampleStyleSheet,ParagraphStyle
from reportlab.lib import colors
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen.canvas import Canvas
from reportlab.graphics.shapes import Drawing,Rect,String,Line
W=Path(sys.argv[1]);profile=sys.argv[2];state=json.loads((W/'private/state.json').read_text());db=state['database'];approved=json.loads((W/'private'/('approved_'+db+'.json')).read_text());topics=json.loads((W/'private'/profile/'topics.json').read_text())['topics'];start=int(sys.argv[3]) if len(sys.argv)>3 else 0;limit=int(sys.argv[4]) if len(sys.argv)>4 else len(approved);approved=approved[start:start+limit]
font=Path('C:/Windows/Fonts/arial.ttf');bold=Path('C:/Windows/Fonts/arialbd.ttf');pdfmetrics.registerFont(TTFont('FacultyText',str(font)));pdfmetrics.registerFont(TTFont('FacultyBold',str(bold)))
styles=getSampleStyleSheet()
for key in styles.byName:styles[key].fontName='FacultyText'
styles.add(ParagraphStyle(name='TitleVI',fontName='FacultyBold',fontSize=19,leading=25,spaceAfter=18,textColor=colors.HexColor('#173c5e')))
styles.add(ParagraphStyle(name='HeadVI',fontName='FacultyBold',fontSize=12,leading=17,spaceBefore=14,spaceAfter=7,textColor=colors.HexColor('#173c5e')))
styles['BodyText'].fontSize=10;styles['BodyText'].leading=15;styles['BodyText'].spaceAfter=7
styles.add(ParagraphStyle(name='SmallVI',fontName='FacultyText',fontSize=8,leading=11,textColor=colors.HexColor('#536579')))
def para(t,kind='BodyText'):return Paragraph(html.escape(t).replace('\n','<br/>'),styles[kind])
def footer(c,d):
 c.saveState();c.setStrokeColor(colors.HexColor('#cedae5'));c.line(42,40,552,40);c.setFont('FacultyText',8);c.drawString(42,27,'Khoa Công nghệ thông tin | Hồ sơ thực hiện dự án');c.drawRightString(552,27,str(d.page));c.restoreState()
def diagram():
 d=Drawing(480,64)
 for x,title,sub in [(0,'Tiếp nhận','Dữ liệu và quyền'),(165,'Xử lý nghiệp vụ','Ràng buộc và giao dịch'),(330,'Kết quả','Truy vết và phản hồi')]:
  d.add(Rect(x,10,145,45,fillColor=colors.HexColor('#edf4fc'),strokeColor=colors.HexColor('#9bb4cc'),rx=5));d.add(String(x+72,37,title,fontName='FacultyBold',fontSize=9,textAnchor='middle'));d.add(String(x+72,22,sub,fontName='FacultyText',fontSize=8,textAnchor='middle'))
 for x in [145,310]:d.add(Line(x,32,x+20,32,strokeColor=colors.HexColor('#375d80')))
 return d
outputs=[];cases=[];registry=[]
if start:
 outputs=json.loads((W/'DOCUMENT_COLLECTION'/profile/'manifest.json').read_text())['files'];cases=json.loads((W/'private'/profile/'document_plan.json').read_text())['cases'];registry=json.loads((W/'private'/profile/'DOCUMENT_SOURCE_REGISTRY.json').read_text())
for a in approved:
 tid=a['topic_id'];t=topics[tid-1];target=W/'DOCUMENT_COLLECTION'/profile/('Ho_so_'+str(a['id']));target.mkdir(parents=True,exist_ok=True)
 def pdf(kind,version):
  p=target/(kind+'_v'+str(version)+'.pdf');title='Đề cương dự án' if kind=='de_cuong' else 'Báo cáo tiến độ tuần 1';story=[para(title,'TitleVI'),para(t['title'],'HeadVI'),para('Mã hồ sơ: '+str(a['id'])+' | Phiên bản: '+str(version)+' | Học kỳ I, năm học 2026-2027','SmallVI'),Spacer(1,13)]
  if kind=='de_cuong':
   sections=[('1. Bối cảnh và vấn đề',t['description'].split('\n')[0]),('2. Mục tiêu và giới hạn','Phạm vi triển khai tập trung vào một quy trình có ranh giới rõ ràng. Hệ thống lưu trữ dữ liệu nghiệp vụ có kiểm soát phiên bản, thực hiện phân quyền theo quan hệ và trả thông báo lỗi có thể truy vết. Mục tiêu đầu tiên là kiểm chứng tính đúng của chuyển trạng thái trước khi tối ưu hiệu năng. Các chỉ số sẽ được đo trong giai đoạn thực nghiệm; báo cáo này không đưa ra số liệu hiệu quả chưa được kiểm chứng.'),('3. Phương pháp và thiết kế',t['description'].split('\n')[1]),('4. Kiến trúc và luồng xử lý','Yêu cầu đi qua lớp tiếp nhận, bộ kiểm tra quyền, use case nghiệp vụ và repository. Giao dịch chỉ commit khi dữ liệu hợp lệ; lỗi downstream được ghi nhận theo khả năng phục hồi của từng thao tác. Các định danh tài nguyên không được dùng làm bằng chứng quyền truy cập.'),('5. Kế hoạch kiểm thử',t['description'].split('\n')[2]),('6. Quản trị dữ liệu và rủi ro',t['description'].split('\n')[3])]
  else:
   activities=['Đã khảo sát các tác nhân, lập danh mục yêu cầu và phân tích ranh giới nghiệp vụ. Đang chuẩn bị sơ đồ dữ liệu ban đầu và xác định tình huống cần kiểm thử.','Đã bổ sung bảng ràng buộc dữ liệu, luồng xử lý thất bại và phương án chống yêu cầu lặp. Tài liệu đã làm rõ quyền truy cập theo quan hệ giữa tác nhân và hồ sơ.','Đã cập nhật đặc tả theo phản hồi hướng dẫn, thống nhất mô hình giao dịch và bổ sung ca kiểm thử âm. Bản này tập trung vào khả năng tái lập thay vì đưa ra chỉ số hiệu năng chưa đo.'][version-1]
   sections=[('1. Mục tiêu trong tuần','Hoàn thiện bước phân tích cho đề tài '+t['title']+'. Kết quả tuần này là tài liệu đặc tả và kế hoạch kiểm chứng, chưa phải xác nhận dự án đã hoàn thành.'),('2. Công việc đã thực hiện',activities),('3. Phân tích kỹ thuật',t['description'].split('\n')[1]),('4. Vấn đề còn mở','Cần đối chiếu chính sách truy cập ở từng use case, kiểm tra hành vi khi retry và đánh giá khả năng phục hồi. Các kết luận về chất lượng mô hình hoặc thông lượng được hoãn đến khi có bộ dữ liệu đánh giá và logs thực nghiệm.'),('5. Kế hoạch tuần tiếp theo','Xây dựng nguyên mẫu tối thiểu, kiểm thử schema và chuẩn bị bộ dữ liệu có quyền sử dụng. Các ca kiểm thử phải có dữ liệu đầu vào, kết quả mong đợi và oracle kiểm tra trạng thái được lưu.'),('6. Ghi nhận điều chỉnh',activities+' Các nội dung của phiên bản trước được giữ trong lịch sử hồ sơ để đối chiếu.')]
  if kind=='bao_cao_tuan' and version==1:sections=sections[:3]
  if kind=='de_cuong' and version==2 and a['id']%3==0:sections.append(('7. Phụ lục thiết kế chi tiết',t['description']+' Bổ sung biên giao dịch, điều kiện trước/sau và khóa phiên bản cho từng tài nguyên.'))
  for i,(head,body)in enumerate(sections):
   story.extend([para(head,'HeadVI'),para(body)])
   if i==2:story.extend([diagram(),Spacer(1,8)])
  story.append(para('Bảng kiểm chứng ràng buộc','HeadVI'))
  data=[[para('Tình huống','SmallVI'),para('Kết quả mong đợi','SmallVI'),para('Bằng chứng cần lưu','SmallVI')]]
  for x,y,z in [('Yêu cầu hợp lệ','Ghi nhận đúng một giao dịch','Record ID và audit tương ứng'),('Tác nhân ngoài phạm vi','Từ chối trước khi sửa dữ liệu','Mã lỗi và snapshot trước/sau'),('Gửi lại yêu cầu','Không nhân đôi kết quả','Idempotency key và số lượng bản ghi'),('Tệp sai định dạng','Không đưa vào kho được phục vụ','MIME thực và checksum')]:data.append([para(x),para(y),para(z)])
  table=Table(data,colWidths=[135,175,180],repeatRows=1);table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),colors.HexColor('#e9f0f8')),('VALIGN',(0,0),(-1,-1),'TOP'),('GRID',(0,0),(-1,-1),.4,colors.HexColor('#d2dce7')),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8)]));story.append(table)
  story.extend([para('Phụ lục: kế hoạch lưu vết','HeadVI'),para('Lưu cấu hình chạy, phiên bản mã nguồn, dữ liệu đầu vào được phép và hash của từng tệp. Tách nhận xét hướng dẫn khỏi quyết định phê duyệt chính thức. Các trích dẫn bên ngoài chỉ sử dụng khi đã có định danh nguồn; không tự tạo tác giả, DOI hoặc thông tin xuất bản.'),para('Lịch sử bản: '+('Bản đầu xác lập phạm vi và ràng buộc.' if version==1 else 'Bổ sung ràng buộc thất bại, ma trận quyền và ca kiểm thử theo phản hồi.'))])
  doc=SimpleDocTemplate(str(p),pagesize=(595,842),rightMargin=42,leftMargin=42,topMargin=42,bottomMargin=55,title=title+' - '+t['title'],author='Nhóm thực hiện dự án')
  def cm(*args,**kw):kw['invariant']=1;return Canvas(*args,**kw)
  doc.build(story,onFirstPage=footer,onLaterPages=footer,canvasmaker=cm)
  entry={'relative':str(p.relative_to(W)).replace('\\','/'),'name':p.name,'bytes':p.stat().st_size,'sha256':hashlib.sha256(p.read_bytes()).hexdigest(),'kind':kind,'version':version}
  outputs.append(entry);registry.append({'RECORD_ID':entry['relative'],'CONTENT_HASH':entry['sha256'],'CREATION_METHOD':'LOCALLY_AUTHORED_TEST_DOCUMENT','SOURCE_IDENTIFIER':'FACULTY_DOCUMENT_FACTORY_V1','SOURCE_CONFIDENCE':'ORIGINAL_LOCAL_CONTENT','VERIFICATION_STATUS':'PDF_GENERATED_PENDING_RENDER_QA','IMPORT_BATCH':profile,'DATASET_VERSION':'1.0','BUSINESS_ENTITY_LINK':'registrations:'+str(a['id']),'GENERATED_AT':'2026-11-02T00:00:00Z','REVIEW_STATUS':'INTERNAL_ENGINEERING_REVIEW'});return entry

 outlines=[pdf('de_cuong',v)for v in [1,2]];weekly=[pdf('bao_cao_tuan',v)for v in [1,2,3]]
 cases.append({'registration_id':a['id'],'student_id':a['student_id'],'lecturer_id':a['lecturer_id'],'outlines':outlines,'weekly':weekly,'revision_requested':a['id']%5==0,'evaluation_drafts':3,'paper':['Phân tích yêu cầu cho '+t['title'],'Bổ sung mô hình dữ liệu và giao dịch','Hoàn thiện các ca kiểm thử theo phản hồi'],'product':['Danh mục tác nhân và luồng sử dụng','Thiết kế schema, ma trận quyền và retry','Bản đặc tả đã điều chỉnh và kế hoạch nguyên mẫu'],'feedback':['Cần làm rõ tiêu chí chấp nhận của từng chức năng.','Bổ sung lỗi cạnh tranh và hành vi khi mất kết nối.','Đã ghi nhận các nội dung điều chỉnh của tuần này.']})
 z=target/'san_pham_du_thao.zip'
 with zipfile.ZipFile(z,'w',compression=zipfile.ZIP_DEFLATED)as arc:
  for f in [('bao_cao.pdf',(W/weekly[-1]['relative']).read_bytes()),('src/main.py',('def validate_request(record_id, actor_id):\n    return record_id > 0 and actor_id > 0\n\nPROJECT_TITLE = '+repr(t['title'])+'\n').encode()),('README.md',('## '+t['title']+'\nPhạm vi, ràng buộc và kế hoạch kiểm thử được mô tả trong báo cáo.\n').encode())]:
   info=zipfile.ZipInfo(f[0],date_time=(2026,11,2,0,0,0));info.compress_type=zipfile.ZIP_DEFLATED;arc.writestr(info,f[1])
 outputs.append({'relative':str(z.relative_to(W)).replace('\\','/'),'name':z.name,'bytes':z.stat().st_size,'sha256':hashlib.sha256(z.read_bytes()).hexdigest(),'kind':'source_archive_draft','version':1})
(W/'private'/profile/'document_plan.json').write_text(json.dumps({'cases':cases},ensure_ascii=False,indent=2))
(W/'private'/profile/'DOCUMENT_SOURCE_REGISTRY.json').write_text(json.dumps(registry,ensure_ascii=False,indent=2))
(W/'DOCUMENT_COLLECTION'/profile/'manifest.json').write_text(json.dumps({'profile':profile,'files':outputs,'file_count':len(outputs),'pdf_count':sum(x['name'].endswith('.pdf')for x in outputs)},indent=2,ensure_ascii=False))
print(json.dumps({'profile':profile,'cases':len(cases),'pdfs':len(cases)*5,'files':len(outputs)}))
