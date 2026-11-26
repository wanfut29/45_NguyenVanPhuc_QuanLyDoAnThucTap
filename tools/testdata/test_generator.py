"""Focused standard-library tests; mock hashes are strictly test-only."""
import json
import subprocess
import sys
from unittest.mock import patch
import runtime
from pathlib import Path
import tempfile
import unittest
from generator import generate, order_tables, sql_value, write_sql

ROOT=Path(__file__).resolve().parents[2]
class GeneratorTests(unittest.TestCase):
    def setUp(self):
        self.metadata=json.loads(Path('/home/ducph/Projects/evidence_TD01/schema/metadata.json').read_text())
        self.profile=json.loads((ROOT/'tools/testdata/scale_profile.json').read_text())
        self.bundle={r:{'hash':'TEST_ONLY_HASH'} for r in ['admin','dean','secretary','it_admin','lecturer','student','enterprise']}
    def gen(self,scale=1,seed=20261006):return generate(self.profile,self.metadata,self.bundle,seed,'2026-10-06',scale)[0]
    def test_same_inputs_same_rows(self):self.assertEqual(self.gen(),self.gen())
    def test_changed_seed_changes_rows(self):self.assertNotEqual(self.gen(seed=1),self.gen(seed=2))
    def test_full_scale_counts(self):
        r=self.gen();self.assertEqual(len(r['users']),3134);self.assertEqual(len(r['topics']),2340);self.assertEqual(len(r['registrations']),1800)
    def test_smoke_scale_counts(self):
        r=self.gen(.05);self.assertEqual(len(r['registrations']),90);self.assertEqual(len([u for u in r['users'] if u['role']=='student']),150)
    def test_reserved_identity(self):
        for row in self.gen()['users']:self.assertTrue(row['username'].startswith('SYN-'));self.assertTrue(row['email'].endswith('@example.test'))
    def test_tier_c_empty(self):
        r=self.gen()
        for table,reason in self.profile['tier_c'].items():self.assertTrue(reason);self.assertEqual(r[table],[])
    def test_no_mock_product_vectors(self):
        for row in self.gen()['topics']:self.assertIsNone(row['description_vector'])
    def test_topological_fk_order(self):
        order=order_tables(self.metadata)
        for fk in self.metadata['fks']:self.assertLess(order.index(fk['REFERENCED_TABLE_NAME']),order.index(fk['TABLE_NAME']))
    def test_invalid_scale(self):
        for v in [-1,0,2]:
            with self.assertRaises(ValueError):self.gen(v)
    def test_report_range_and_uniqueness(self):
        r=self.gen();keys=[(x['registration_id'],x['week_number']) for x in r['weekly_reports']];self.assertEqual(len(keys),len(set(keys)));self.assertTrue(all(1<=w<=15 for _,w in keys))
    def test_lecturer_quota(self):
        r=self.gen();q={u['id']:u['max_students_quota'] for u in r['users'] if u['role']=='lecturer'}
        counts={i:0 for i in q}
        for reg in r['registrations']:
            if reg['status'] in ['pending','approved']:counts[reg['lecturer_id']]+=1
        self.assertTrue(all(counts[i]<=q[i] for i in q))
    def test_fresh_change_request_window(self):
        r=self.gen();self.assertEqual(r['registrations'][-1]['approved_at'],'2026-09-29 00:00:00')
    def test_sql_quotes(self):self.assertEqual(sql_value("SYN ' draft"),"'SYN '' draft'")
    def test_sql_output_repeatable(self):
        with tempfile.TemporaryDirectory() as t:
            a=write_sql(self.gen(.05),self.metadata,Path(t)/'a');b=write_sql(self.gen(.05),self.metadata,Path(t)/'b')
            self.assertEqual({p.name:p.read_bytes() for p in a.iterdir()},{p.name:p.read_bytes() for p in b.iterdir()})
    def test_bridge_readonly_identity_and_bytecode(self):
        code="import sys,types,runpy; m=types.ModuleType('runtime'); m.DB='smart_thesis';m.HOST='mysql';m.PORT=3306;m.mysql=lambda args:b'SYN_CLIENT';sys.modules['runtime']=m;sys.argv=['bridge','--database=smart_thesis','--host=mysql','--port=3306'];runpy.run_path("+repr(str(ROOT/'tools/testdata/mysql_bridge.py'))+");print('BYTECODE_DISABLED='+str(sys.dont_write_bytecode))"
        result=subprocess.run([sys.executable,'-c',code],capture_output=True,text=True)
        self.assertEqual(result.returncode,0);self.assertIn('BYTECODE_DISABLED=True',result.stdout)
    def test_bridge_other_db_rejected_before_client(self):
        code="import sys,types,runpy; m=types.ModuleType('runtime');m.DB='smart_thesis';m.HOST='mysql';m.PORT=3306;m.mysql=lambda args:(_ for _ in ()).throw(Exception('CLIENT_MUST_NOT_RUN'));sys.modules['runtime']=m;sys.argv=['bridge','--database=other','--host=mysql','--port=3306'];runpy.run_path("+repr(str(ROOT/'tools/testdata/mysql_bridge.py'))+")"
        result=subprocess.run([sys.executable,'-c',code],capture_output=True,text=True)
        self.assertEqual(result.returncode,79);self.assertNotIn('CLIENT_MUST_NOT_RUN',result.stderr)
    def test_mysql_transport_forwards_sql_stdin(self):
        with tempfile.TemporaryDirectory() as t:
            config=Path(t)/'client.cnf';config.write_text('[client]\nuser=SYN\n');config.chmod(0o600)
            with patch.object(runtime,'guard'),patch.object(runtime,'defaults_file',return_value=config),patch.object(runtime,'command',return_value=b'') as command:
                runtime.mysql(['--database=smart_thesis'],data=b'SYN_SQL_INPUT')
                args,kwargs=command.call_args
                self.assertEqual(args[0][:4],['docker','exec','-i','smart_mysql'])
                self.assertEqual(kwargs['data'],b'SYN_SQL_INPUT')
                self.assertIn('--default-character-set=utf8mb4',args[0])
    def test_mysql_dump_transport_is_official_no_data(self):
        with tempfile.TemporaryDirectory() as t:
            config=Path(t)/'client.cnf';config.write_text('[client]\nuser=SYN\n');config.chmod(0o600)
            with patch.object(runtime,'guard'),patch.object(runtime,'defaults_file',return_value=config),patch.object(runtime,'command',return_value=b'SYN_SCHEMA') as command:
                self.assertEqual(runtime.mysql(['--no-data','smart_thesis'],dump=True),b'SYN_SCHEMA')
                self.assertIn('mysqldump',command.call_args.args[0]);self.assertIn('--no-data',command.call_args.args[0])
    def test_authorization_defaults_are_not_overwritten_with_null(self):
        for row in self.gen()['users']:
            self.assertEqual(row.get('account_status','active'),'active')
            self.assertEqual(row.get('is_deleted',0),0)
        for row in self.gen()['topics']:self.assertEqual(row.get('is_deleted',0),0)
if __name__=='__main__':unittest.main(verbosity=2)
