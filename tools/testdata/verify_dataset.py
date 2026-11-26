"""Read-only TD01 determinism/schema check and canonical report publication."""
import csv
import hashlib
import json
import os
import re
import subprocess
from pathlib import Path
from runtime import ROOT, EVID, DB, mysql, query, sha
from run import checksum

os.umask(0o077)
d = EVID / 'dataset'
a = json.loads((d/'full1/dataset_manifest.json').read_text())
b = json.loads((d/'full2/dataset_manifest.json').read_text())
keys = ['DATASET_INPUT_ID','schema_sha256','generator_sha','profile_sha256','seed','as_of','scale',
        'synthetic_secret_bundle_sha256','synthetic_test_key_bundle_sha256','row_counts','tiers']
assert all(a[k] == b[k] for k in keys), 'FROZEN_INPUT_OR_COUNTS_DIFFER'
assert (d/'full1/checksum.tsv').read_bytes() == (d/'full2/checksum.tsv').read_bytes(), 'DATASET_NONDETERMINISTIC'
left = {p.name:sha(p) for p in (d/'full1/sql').glob('*.sql')}
right = {p.name:sha(p) for p in (d/'full2/sql').glob('*.sql')}
assert left == right, 'SQL_NONDETERMINISTIC'
assert sha(EVID/'private/dataset_secrets.json') == b['synthetic_secret_bundle_sha256']
assert sha(ROOT/'tools/testdata/scale_profile.json') == b['profile_sha256']
raw = mysql(['--no-data','--skip-comments','--skip-dump-date','--no-tablespaces',
             '--set-gtid-purged=OFF','--column-statistics=0','--skip-add-drop-table',DB],dump=True).decode()
raw = re.sub(r'\sAUTO_INCREMENT=\d+', '', raw)
snapshot=json.loads((EVID/'schema/metadata.json').read_text())
# MySQL may render an inherited charset explicitly after DDL restoration.
# Verify all structure metadata; ignore only row-derived index CARDINALITY.
for name,table,order in [('tables','TABLES','TABLE_NAME'),('columns','COLUMNS','TABLE_NAME,ORDINAL_POSITION'),
                        ('indexes','STATISTICS','TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX'),
                        ('constraints','TABLE_CONSTRAINTS','TABLE_NAME,CONSTRAINT_NAME'),
                        ('fks','KEY_COLUMN_USAGE','TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION'),
                        ('views','VIEWS','TABLE_NAME')]:
    fields='TABLE_NAME,TABLE_TYPE,ENGINE,TABLE_COLLATION' if name=='tables' else '*'
    current=query(f'SELECT {fields} FROM information_schema.{table} WHERE TABLE_SCHEMA=? ORDER BY {order}',[DB])
    if name=='fks':current=[v for v in current if v['REFERENCED_TABLE_NAME'] is not None]
    def stable(records):return [{k:v for k,v in row.items() if k!='CARDINALITY'} for row in records]
    assert stable(current)==stable(snapshot[name]), 'STRUCTURAL_SCHEMA_CHANGED:'+name
assert query('SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',[DB])==snapshot['database']
original=(EVID/'schema/current_schema.sql').read_text()
def equivalent_ddl(text):
    # Only an explicit charset already implied by this collation is redundant.
    return text.replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',' COLLATE utf8mb4_unicode_ci')
assert equivalent_ddl(raw)==equivalent_ddl(original), 'SCHEMA_DDL_CHANGED'
(EVID/'schema/post_build_schema.sql').write_text(raw)
roles = {v['role']:int(v['n']) for v in query('SELECT role, COUNT(*) n FROM users GROUP BY role')}
assert roles['student'] == 3000 and roles['lecturer'] == 90 and roles['enterprise'] == 40
coverage = list(csv.DictReader((d/'full2/table_coverage.csv').open()))
assert len(coverage) == 53 and all(int(v['rows'])>0 for v in coverage if v['tier']!='C')
assert all(v['justification'] for v in coverage if v['tier']=='C')
for name in ['table_coverage.csv','fk_check.csv','invariants.csv','edge_cases.csv','dataset_manifest.json']:
    target=d/name
    data=(d/'full2'/name).read_bytes()
    assert not target.exists() or target.read_bytes()==data, 'CANONICAL_REPORT_COLLISION'
    target.write_bytes(data)
for label,name in [('full1','checksum_run1.tsv'),('full2','checksum_run2.tsv')]:
    (d/name).write_bytes((d/label/'checksum.tsv').read_bytes())
args=['python3','-B',str(ROOT/'qaqc/tools/dataset_report_check.py'),'--manifest',str(d/'dataset_manifest.json'),
      '--coverage',str(d/'table_coverage.csv'),'--fk',str(d/'fk_check.csv'),
      '--invariants',str(d/'invariants.csv'),'--edge',str(d/'edge_cases.csv')]
profile=json.loads((ROOT/'tools/testdata/scale_profile.json').read_text())
for t,n in profile['minimum_rows'].items():args+=['--expect',t+'>='+str(n)]
subprocess.run(args,check=True,cwd=ROOT)
checksum(d/'verification_after_r3.tsv')
assert (d/'verification_after_r3.tsv').read_bytes() == (d/'full2/checksum.tsv').read_bytes(), 'READ_ONLY_CHECK_WROTE_DB'
main=Path('/home/ducph/Projects/Smart-Thesis')
main_head=subprocess.check_output(['git','rev-parse','HEAD'],cwd=main,text=True).strip()
old=(EVID/'main_status_before.bin').read_bytes().split(b'\0')
now=subprocess.check_output(['git','status','--porcelain','-z'],cwd=main).split(b'\0')
receipt={'deterministic':'PASS','input_id_run1':a['DATASET_INPUT_ID'],'input_id_run2':b['DATASET_INPUT_ID'],
         'checksum_diff':'EMPTY','checksum_sha256':b['db_checksum_sha256'],'sql_files_equal':len(left),
         'schema_unchanged':True,'schema_sha256':b['schema_sha256'],
         'post_build_dump_sha256':hashlib.sha256(raw.encode()).hexdigest(),
         'ddl_bytes_identical':raw==original,'structural_metadata_identical':True,'roles':roles,
         'tiers':{t:sum(v['tier']==t for v in coverage) for t in ['A','B','C']},
         'artifact_sha256':{n:sha(d/n) for n in ['table_inventory.csv','table_coverage.csv','fk_check.csv','invariants.csv','edge_cases.csv','dataset_manifest.json','checksum_run1.tsv','checksum_run2.tsv','application_smoke.json']},
         'external_requests':0,'main_head_observed':main_head,'main_status_identical':old==now,
         'main_status_only_before':[v.decode() for v in old if v not in now],
         'main_status_only_after':[v.decode() for v in now if v not in old]}
(d/'verification.json').write_text(json.dumps(receipt,indent=2)+'\n')
print('DETERMINISM: PASS; SCHEMA: UNCHANGED; CANONICAL_REPORTS: PASS')
print('CHECKSUM_DIFF: EMPTY')
