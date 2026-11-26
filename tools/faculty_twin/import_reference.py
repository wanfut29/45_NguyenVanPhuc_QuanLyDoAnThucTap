from pathlib import Path
import json,sys,hashlib,shutil
from runtime import *
# One isolated import path for unknown-source reference bytes. Never policy authority.
source=Path(sys.argv[1]).resolve(strict=True);raw=source.read_bytes();digest=hashlib.sha256(raw).hexdigest()
if len(raw)>12*1024*1024:raise RuntimeError('REFERENCE_TOO_LARGE')
root=WORK/'KNOWLEDGE_CORPUS'/'unverified';root.mkdir(exist_ok=True);target=root/(digest+source.suffix.lower());target.write_bytes(raw)
entry={'RECORD_ID':'unverified:'+digest,'CONTENT_HASH':digest,'CREATION_METHOD':'IMPORTED_UNVERIFIED_SOURCE','SOURCE_IDENTIFIER':None,'SOURCE_CONFIDENCE':'UNKNOWN','VERIFICATION_STATUS':'UNVERIFIED_REFERENCE_ONLY','IMPORT_BATCH':'FACULTY_FULL','DATASET_VERSION':'1.0','BUSINESS_ENTITY_LINK':'EXPERIMENTAL_RETRIEVAL_ONLY','GENERATED_AT':'2026-11-02T00:00:00Z','REVIEW_STATUS':'NOT_POLICY_OR_PUBLICATION_EVIDENCE','allow_policy_authority':False,'authors':None,'DOI':None,'venue':None,'issuer':None}
p=WORK/'private'/'unverified_reference_registry.json';p.write_text(json.dumps(entry,indent=2));p.chmod(0o600)
(WORK/'AI_EVALUATION/unverified_import_test.json').write_text(json.dumps({'imported_sha256':digest,'bytes':len(raw),'preserved_without_invented_metadata':all(entry[x]is None for x in ['authors','DOI','venue','issuer']),'authority_use_permitted':False,'scope':'Experimental import adapter only; generative answer grounding NOT_RUN'},indent=2));print({'imported':True,'bytes':len(raw),'policy_authority':False})
