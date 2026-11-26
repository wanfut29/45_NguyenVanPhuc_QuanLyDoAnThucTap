"""Capture structure only. Never select application row data."""
import csv
import hashlib
import json
import re
from runtime import DB, EVID, query, mysql

metadata={"database":query("SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?",[DB])}
for name,table,order in [('tables','TABLES','TABLE_NAME'),('columns','COLUMNS','TABLE_NAME,ORDINAL_POSITION'),
                        ('indexes','STATISTICS','TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX'),
                        ('constraints','TABLE_CONSTRAINTS','TABLE_NAME,CONSTRAINT_NAME'),
                        ('fks','KEY_COLUMN_USAGE','TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION'),
                        ('views','VIEWS','TABLE_NAME')]:
    # TABLE_ROWS and byte counters are deliberately excluded from table capture.
    fields='TABLE_NAME,TABLE_TYPE,ENGINE,TABLE_COLLATION' if name=='tables' else '*'
    schema_field='TABLE_SCHEMA' if name!='constraints' else 'TABLE_SCHEMA'
    metadata[name]=query(f'SELECT {fields} FROM information_schema.{table} WHERE {schema_field}=? ORDER BY {order}',[DB])
metadata['fks']=[v for v in metadata['fks'] if v['REFERENCED_TABLE_NAME'] is not None]
raw=mysql(['--no-data','--skip-comments','--skip-dump-date','--no-tablespaces','--set-gtid-purged=OFF',
           '--column-statistics=0','--skip-add-drop-table',DB],dump=True).decode()
# AUTO_INCREMENT counters derive from old rows, not schema. Remove them.
raw=re.sub(r'\sAUTO_INCREMENT=\d+','',raw)
(EVID/'schema/current_schema.sql').write_text(raw)
digest=hashlib.sha256(raw.encode()).hexdigest()
(EVID/'schema/schema_sha256.txt').write_text(digest+'\n')
(EVID/'schema/metadata.json').write_text(json.dumps(metadata,sort_keys=True,indent=2)+'\n')
base=[v['TABLE_NAME'] for v in metadata['tables'] if v['TABLE_TYPE']=='BASE TABLE']
fks={ (v['TABLE_NAME'],v['CONSTRAINT_NAME']) for v in metadata['fks'] }
with (EVID/'dataset/table_inventory.csv').open('w',newline='') as f:
    w=csv.DictWriter(f,fieldnames=['table','columns','primary_key','outgoing_fk_count','incoming_fk_count']);w.writeheader()
    for t in base:
        cols=[v['COLUMN_NAME'] for v in metadata['columns'] if v['TABLE_NAME']==t]
        pk=[v['COLUMN_NAME'] for v in metadata['indexes'] if v['TABLE_NAME']==t and v['INDEX_NAME']=='PRIMARY']
        out={v['CONSTRAINT_NAME'] for v in metadata['fks'] if v['TABLE_NAME']==t}
        inc={(v['TABLE_NAME'],v['CONSTRAINT_NAME']) for v in metadata['fks'] if v['REFERENCED_TABLE_NAME']==t}
        w.writerow(dict(table=t,columns=json.dumps(cols),primary_key=json.dumps(pk),outgoing_fk_count=len(out),incoming_fk_count=len(inc)))
print('SCHEMA_CAPTURE: PASS')
print('TABLES:',len(base),'FKS:',len(fks),'VIEWS:',len(metadata['views']))
print('SCHEMA_SHA256:',digest)
