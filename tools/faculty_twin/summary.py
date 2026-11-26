from runtime import *
import json
x=json.loads((WORK/'QA_EVIDENCE'/state()['database']/'inventory.json').read_text());print(json.dumps({'tables':len(x['tables']),'fk_constraints':len({(f['TABLE_NAME'],f['CONSTRAINT_NAME'])for f in x['fks']}),'fk_columns':len(x['fks']),'checks_enabled':x['fk_checks'],'mysql':x['mysql']}))
