from runtime import *
import json
p=WORK/'AI_EVALUATION';p.mkdir(exist_ok=True)
queries=[('kho theo lô hạn sử dụng FIFO',1),('lịch khám hàng đợi đặt lịch',0),('truy cập mạng collector',4),('tra cứu học liệu BM25',6),('lập lịch phòng thiết bị CSP',7),('đơn hàng đối soát thanh toán',8),('cảm biến nhà kính IoT',12),('bảo trì tài sản linh kiện',10),('phiên bản tài liệu checksum lineage',5),('học phần đề cương hiệu lực',13)]
gold=[{'id':'R'+str(i+1).zfill(2),'query':q,'domain_index':d,'review_status':'ENGINEERING_RUBRIC_EXTERNAL_REVIEW_PENDING'}for i,(q,d)in enumerate(queries)]
(p/'gold_engineering_rubric.json').write_text(json.dumps(gold,indent=2,ensure_ascii=False))
for action,payload in [('ai_acceptance',{'gold':gold}),('ddss_acceptance',{}),('workflow_boundaries',{'approved':json.loads((WORK/'private'/('approved_'+state()['database']+'.json')).read_text())})]:
 try:
  r=php(action,payload);print(json.dumps({'action':action,'database':state()['database'],'result_saved':True,'counts':len(r.get('events',[]))},ensure_ascii=False),flush=True)
 except Exception as e:print(str(e));raise
