"""Disposable Git fixtures only; no application or DB access."""
from pathlib import Path
import subprocess
import tempfile
import unittest
ROOT=Path(__file__).resolve().parents[2]
class ScopeTests(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory();self.addCleanup(self.tmp.cleanup);self.r=Path(self.tmp.name)
        for args in [['init','-q'],['-c','user.name=SYN','-c','user.email=syn@example.test','commit','--allow-empty','-qm','base']]:subprocess.run(['git','-C',str(self.r)]+args,check=True,capture_output=True)
        self.base=subprocess.check_output(['git','-C',str(self.r),'rev-parse','HEAD'],text=True).strip()
        self.allow=self.r.parent/(self.r.name+'-allow.txt');self.addCleanup(lambda:self.allow.unlink(missing_ok=True));self.allow.write_text('allowed.txt\n')
    def run_scope(self,extra=[]):return subprocess.run(['bash',str(ROOT/'qaqc/tools/commit_scope_check.sh'),str(self.allow)]+extra,cwd=self.r,capture_output=True)
    def test_expected_untracked(self):
        (self.r/'allowed.txt').write_text('SYN');self.assertEqual(self.run_scope().returncode,0)
    def test_unknown_untracked(self):
        (self.r/'other.txt').write_text('SYN');self.assertNotEqual(self.run_scope().returncode,0)
    def test_path_escape(self):
        self.allow.write_text('../outside\n');self.assertNotEqual(self.run_scope().returncode,0)
    def test_commit_exact_match(self):
        (self.r/'allowed.txt').write_text('SYN');subprocess.run(['git','-C',str(self.r),'add','--','allowed.txt'],check=True)
        subprocess.run(['git','-C',str(self.r),'-c','user.name=SYN','-c','user.email=syn@example.test','commit','-qm','SYN'],check=True,capture_output=True)
        self.assertEqual(self.run_scope(['--base',self.base,'--rev','HEAD']).returncode,0)
if __name__=='__main__':unittest.main(verbosity=2)
