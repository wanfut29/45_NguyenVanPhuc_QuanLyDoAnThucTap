"""TD01 deterministic schema-backed synthetic rows; no DB/network access here."""
import argparse
from collections import defaultdict
from datetime import date, datetime, timedelta
import hashlib
import json
from pathlib import Path
import random
import re

STAMP='2026-10-06 00:00:00'

def order_tables(metadata):
    names={v['TABLE_NAME'] for v in metadata['tables'] if v['TABLE_TYPE']=='BASE TABLE'}
    deps={n:set() for n in names}
    for fk in metadata['fks']:
        if fk['REFERENCED_TABLE_NAME']!=fk['TABLE_NAME']:deps[fk['TABLE_NAME']].add(fk['REFERENCED_TABLE_NAME'])
    order=[]
    while deps:
        ready=sorted(n for n,parents in deps.items() if not parents)
        if not ready:raise ValueError('NON_NULL_FK_CYCLE_UNLOADABLE')
        order+=ready
        for n in ready:deps.pop(n)
        for parents in deps.values():parents.difference_update(ready)
    return order

def sql_value(v):
    if v is None:return 'NULL'
    if isinstance(v,(int,float)):return str(v)
    return "'"+str(v).replace('\\','\\\\').replace("'","''").replace('\n','\\n').replace('\r','\\r')+"'"

def generate(profile, metadata, bundle, seed, as_of, scale):
    if not 0<scale<=1:raise ValueError('SCALE_INVALID')
    rng=random.Random(seed);asof=date.fromisoformat(as_of);stamp=asof.isoformat()+' 00:00:00'
    rows={v['TABLE_NAME']:[] for v in metadata['tables'] if v['TABLE_TYPE']=='BASE TABLE'}
    def add(t,**kw):
        cols=[c for c in metadata['columns'] if c['TABLE_NAME']==t]
        values={c['COLUMN_NAME']:None for c in cols if c['IS_NULLABLE']=='YES' and c['COLUMN_DEFAULT'] is None}
        for c in cols:
            name=c['COLUMN_NAME']
            if c['DATA_TYPE'] in ('datetime','timestamp') and (c['IS_NULLABLE']=='NO' or c['COLUMN_DEFAULT']=='CURRENT_TIMESTAMP'):values[name]=stamp
        values.update(kw)
        unknown=set(values)-{c['COLUMN_NAME'] for c in cols}
        if unknown:raise ValueError('UNKNOWN_SCHEMA_COLUMN:'+t)
        rows[t].append(values)
    ns=max(10,round(profile['students']*scale));nl=max(3,round(profile['lecturers']*scale));ne=max(2,round(profile['enterprises']*scale))
    roles=['admin','dean','secretary','it_admin']
    for i,role in enumerate(roles,1):add('users',id=i,username='SYN-'+role.upper(),password=bundle[role]['hash'],full_name='SYN Quan Tri '+str(i),email=role+'@example.test',role=role,department='SYN-DEP-01')
    lecturers=list(range(5,5+nl));students=list(range(5+nl,5+nl+ns));enterprise_users=list(range(5+nl+ns,5+nl+ns+ne))
    for k,i in enumerate(lecturers):add('users',id=i,username=f'SYN-LEC-{k+1:06}',password=bundle['lecturer']['hash'],full_name=f'SYN Giang Vien {k+1:06}',email=f'syn.lecturer.{k+1:06}@example.test',role='lecturer',department=f'SYN-DEP-{k%5+1:02}',academic_rank=['TS','PGS','GS'][k%3],expertise='PHP; Database; Synthetic academic testing',skills='PHP',max_students_quota=[8,10,12][k%3])
    for k,i in enumerate(students):add('users',id=i,username=f'SYN-STU-{k+1:06}',password=bundle['student']['hash'],full_name=f'SYN Sinh Vien {k+1:06}',email=f'syn.student.{k+1:06}@example.test',role='student',department=f'SYN-DEP-{k%5+1:02}',class_name=f'SYN-COHORT-{k%4+1}',skills='PHP; SQL',gpa=2.8 if k==0 else 3.2,conduct_points=80,training_points=80,credits_accumulated=150,total_credits_required=150,thesis_eligible=1)
    for k,i in enumerate(enterprise_users):add('users',id=i,username=f'SYN-ENT-ACCOUNT-{k+1:06}',password=bundle['enterprise']['hash'],full_name=f'SYN Dai Dien {k+1:06}',email=f'syn.enterprise.account.{k+1:06}@example.test',role='enterprise')
    for i in range(1,ne+1):add('enterprises',id=i,name=f'SYN-ENT-{i:06}',tax_code=f'SYN-TAX-{i:06}',email=f'syn.enterprise.{i:06}@example.test',status='active',is_verified=0)
    # Enterprise accounts and enterprise rows deliberately have NO inferred mapping.
    nreg=max(6,round(profile['registrations_per_year']*scale));ntopic=max(nreg,round(nreg*profile['topic_to_registration_ratio']))
    topic_id=0;reg_id=0;report_id=0;active_usage=defaultdict(int)
    for year in range(3):
        y=asof.year-2+year
        for semester in [1,2]:add('registration_rounds',id=year*2+semester,semester=str(semester),academic_year=f'{y}-{y+1}',start_date=f'{y}-'+('01-01' if semester==1 else '07-01')+' 00:00:00',end_date=f'{y}-'+('06-30' if semester==1 else '12-31')+' 23:59:59',status='open' if year==2 and semester==2 else 'closed')
        weights=[1/(i+1)**0.75 for i in range(nl)]
        for j in range(ntopic):
            topic_id+=1
            eligible=[k for k in range(nl) if year<2 or active_usage[lecturers[k]]<[8,10,12][k%3]]
            if not eligible:raise ValueError('SOURCE_QUOTA_PROFILE_UNREPRESENTABLE')
            k=rng.choices(eligible,weights=[weights[v] for v in eligible])[0];lecturer=lecturers[k]
            add('topics',id=topic_id,title=f'SYN-TOP-{topic_id:06} Academic database workflow',description=f'Synthetic topic {topic_id}; PHP SQL methodology; no real thesis content.',lecturer_id=lecturer,creator_id=lecturer,max_slots=1,source='lecturer',status='open',approval_status='approved',type='thesis')
            if j>=nreg:continue
            reg_id+=1;student=students[(year*nreg+j)%ns]
            pending=year==2 and j%5==0
            status='completed' if year<2 else ('pending' if pending else 'approved')
            if year==2:active_usage[lecturer]+=1
            started=asof.replace(year=y)-timedelta(days=105)
            add('registrations',id=reg_id,student_id=student,topic_id=topic_id,lecturer_id=lecturer,status=status,registration_date=str(started)+' 00:00:00',start_date=str(started),approved_at=None if pending else str(started)+' 00:00:00',outline_status='none',grading_status='pending',final_submission_status='none')
            if not pending:
                weeks=15 if reg_id==1 else rng.randint(profile['weekly_reports_min'],profile['weekly_reports_max'])
                for week in range(1,weeks+1):
                    report_id+=1
                    add('weekly_reports',id=report_id,registration_id=reg_id,week_number=week,report_paper=f'SYN literature review week {week}',report_product=f'SYN implementation week {week}',status='pending',created_at=str(started+timedelta(days=7*week))+' 00:00:00')
    for i,s in enumerate(['PHP','SQL','Python','JavaScript'],1):add('skills',id=i,skill_name=s)
    for i in students:add('user_skills',user_id=i,skill_id=(i%4)+1)
    for i in range(1,ne+1):add('enterprise_topics',id=i,enterprise_id=i,title=f'SYN Enterprise topic {i}',description='Synthetic internship requirements',skill_requirements='PHP; SQL',status='pending',audit_status='pending')
    add('enterprise_internships',id=1,enterprise_id=1,student_id=students[-1],topic_id=None,status='ongoing',grading_status='pending')
    add('enterprise_weekly_reports',id=1,internship_id=1,week_number=1,report_paper='SYN week 1 draft',report_product='SYN draft',status='pending')
    add('enterprise_reviews',id=1,enterprise_id=1,reason_type='GOOD_EXPERIENCE',comment='SYN self-declared feedback; no verified enterprise claim')
    add('exit_interviews',id=1,student_id=students[-1],enterprise_id=1,internship_id=1,reason_type='PERSONAL',detail_comment='SYN planned exit interview')
    add('announcements',id=1,title='SYN Test faculty notice',content='Synthetic testing only')
    add('document_templates',id=1,template_name='SYN draft template',html_content='<p>SYN synthetic draft</p>')
    add('documents',id=1,title='SYN unsigned draft',content='Synthetic draft',html_content='<p>SYN</p>',status='draft')
    add('system_settings',id=1,setting_key='thesis_min_gpa',setting_value='2.8')
    add('notifications',id=1,user_id=students[0],title='SYN test notification',message='Synthetic test dataset, no external mail',type='info')
    add('preferences',id=1,user_id=students[0],target_id=1,preference_type='student_to_topic',priority=1)
    add('ai_feedbacks',id=1,student_id=students[0],topic_id=1,prompt_text='SYN explicit student preference (not inferred)',is_relevant=1)
    add('topic_applications',id=1,topic_id=1,student_id=students[-1],lecturer_id=lecturers[0],status='pending',mentor_status='pending',enterprise_status='pending',match_score=0)
    # Non-finalized administrative drafts, no forged approval token/signature.
    add('councils',id=1,name='SYN Draft council',room='SYN-R01',location='SYN-R01',defense_date=as_of,session='morning',status='draft')
    add('defense_councils',id=1,council_name='SYN Pending council',program_type='standard',defense_date=as_of,session='morning',time_slot='08:00-09:00',room='SYN-R01',status='scheduled')
    for j,i in enumerate(lecturers[:3]):add('council_members',id=j+1,council_id=1,lecturer_id=i,role=['Chủ tịch','Thư ký','Thành viên'][j],role_in_council=['president','secretary','member'][j])
    add('defenses',id=1,registration_id=reg_id-1,defense_date=stamp,location='SYN-R01',status='scheduled',dean_approval_status='pending')
    for j,i in enumerate(lecturers[:3]):add('defense_council_members',defense_id=1,lecturer_id=i,council_role=['Chủ tịch','Thư ký','Ủy viên'][j])
    add('defense_schedules',id=1,registration_id=reg_id-1,defense_date=stamp,location='SYN-R01')
    add('council_assignments',id=1,council_id=1,registration_id=reg_id-1,time_slot='08:00:00')
    add('cancel_requests',id=1,registration_id=reg_id,reason='SYN pending cancellation',status='pending')
    add('topic_change_requests',id=1,registration_id=reg_id,new_title='SYN requested title change',reason='SYN pending draft request',status='pending')
    add('topic_transfer_requests',id=1,registration_id=reg_id,old_topic_id=rows['registrations'][-1]['topic_id'],new_topic_id=topic_id,old_lecturer_id=rows['registrations'][-1]['lecturer_id'],new_lecturer_id=rows['topics'][-1]['lecturer_id'],reason='SYN draft transfer',final_status='pending')
    add('thesis_milestones',id=1,student_id=rows['registrations'][-1]['student_id'],reg_id=reg_id,phase_name='Bảo vệ Đề cương',phase_order=1,status='pending')
    add('submissions',id=1,registration_id=1,file_path='/tmp/td01-artifacts/SYN-proof.pdf',file_name='SYN-proof.pdf',note='Synthetic artifact',plagiarism_status='pending',status='pending')
    add('exception_requests',id=1,student_id=students[0],reason='SYN draft exception',proof_file='/tmp/td01-artifacts/SYN-proof.pdf',status='pending')
    add('grade_appeals',id=1,registration_id=1,student_id=students[0],reason='SYN draft appeal',status='pending')
    add('reviews',id=1,registration_id=1,lecturer_id=rows['registrations'][0]['lecturer_id'],score=7.0)
    fresh=rows['registrations'][-1]
    fresh['approved_at']=str(asof-timedelta(days=7))+' 00:00:00'
    fresh['registration_date']=fresh['approved_at'];fresh['start_date']=str(asof-timedelta(days=7))
    rows['weekly_reports']=[v for v in rows['weekly_reports'] if v['registration_id']!=fresh['id']]
    rows['enterprise_internships'][0].update(status='revoked',created_at=str(asof-timedelta(days=14))+' 00:00:00')
    rows['enterprise_weekly_reports'][0]['created_at']=str(asof-timedelta(days=7))+' 00:00:00'
    for table in profile['tier_c']:rows[table]=[]
    # Grades and audit_logs are populated by actual offline production paths.
    return rows,rng

def write_sql(rows, metadata, output):
    output=Path(output);output.mkdir(parents=True,exist_ok=False)
    for table in order_tables(metadata):
        if not rows[table]:continue
        lines=[]
        for row in rows[table]:
            cols=sorted(row)
            lines.append('INSERT INTO `'+table+'` ('+','.join('`'+c+'`' for c in cols)+') VALUES ('+','.join(sql_value(row[c]) for c in cols)+');')
        (output/(table+'.sql')).write_text('\n'.join(lines)+'\n')
    return output

def main():
    p=argparse.ArgumentParser()
    for n in ['profile','seed','as-of','scale','output-dir','secret-bundle','schema-metadata']:p.add_argument('--'+n,required=True)
    p.add_argument('--test-key-bundle');a=p.parse_args()
    rows,_=generate(json.loads(Path(a.profile).read_text()),json.loads(Path(a.schema_metadata).read_text()),json.loads(Path(a.secret_bundle).read_text()),int(a.seed),a.as_of,float(a.scale))
    write_sql(rows,json.loads(Path(a.schema_metadata).read_text()),a.output_dir)
if __name__=='__main__':main()
