from runtime import *
import json,hashlib,datetime
# Executable storage/relational snapshot, kept PRIVATE because it contains password hashes.
def snapshot(label):
 s=guard();out=WORK/'private'/('snapshot_'+label);out.mkdir(exist_ok=True);out.chmod(0o700)
 inv=php('inventory');tables=[x['TABLE_NAME']for x in inv['tables']];digests={};rows={}
 for t in tables:
  data=php('query',{'sql':'SELECT * FROM `'+t+'`'});data.sort(key=lambda r:json.dumps(r,sort_keys=True,ensure_ascii=False,separators=(',',':')))
  b=json.dumps(data,sort_keys=True,ensure_ascii=False,separators=(',',':')).encode();(out/(t+'.json')).write_bytes(b);digests[t]=hashlib.sha256(b).hexdigest();rows[t]=len(data)
 # Remove last query public output: full synthetic users includes password hashes and is not a report.
 for n in ['query.json','query.stdout.log']:
  p=WORK/'QA_EVIDENCE'/s['database']/n
  if p.exists():p.unlink()
 rec={'database':s['database'],'label':label,'table_sha256':digests,'rows':rows,'includes_all_columns':True,'sort':'canonical JSON rows sorted lexically, preserving every value','private_snapshot':True}
 (WORK/'DATA_VALIDATION'/('snapshot_'+label+'.json')).write_text(json.dumps(rec,indent=2));return rec
if __name__=='__main__':
 import sys;print(json.dumps(snapshot(sys.argv[1])['rows']))
