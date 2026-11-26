import copy,json,unittest
from runtime import ROOT,EVID
from operational_generator import generate_operational
from operational_validate import validate_rows
class OperationalTests(unittest.TestCase):
 @classmethod
 def setUpClass(c):
  c.meta=json.loads((EVID/'schema/metadata.json').read_text());c.profile=json.loads((ROOT/'tools/testdata/operational_profile.json').read_text());c.bundle=json.loads((EVID/'private/dataset_secrets.json').read_text());c.rows,c.stories,c.plans,c.docs=generate_operational(c.profile,c.meta,c.bundle)
 def rejects(self,mutation):
  rows=copy.deepcopy(self.rows);mutation(rows);self.assertTrue(any(not v['valid'] for v in validate_rows(rows,self.meta,self.stories,self.plans,self.docs)))
 def test_valid_snapshot(self):self.assertTrue(all(v['valid'] for v in validate_rows(self.rows,self.meta,self.stories,self.plans,self.docs)))
 def test_repeatable(self):self.assertEqual((self.rows,self.stories,self.plans,self.docs),generate_operational(self.profile,self.meta,self.bundle))
 def test_24_heroes(self):self.assertEqual(24,sum(s['hero'] for s in self.stories))
 def test_cross_resource_owner(self):self.rejects(lambda r:r['registrations'][0].update(lecturer_id=1))
 def test_invalid_status(self):self.rejects(lambda r:r['registrations'][0].update(status='in_progress'))
 def test_pii_rejected(self):self.rejects(lambda r:r['users'][0].update(email='person@real.example'))
 def test_vectors_forbidden(self):self.rejects(lambda r:r['topics'][0].update(description_vector='[0.1]'))
 def test_week_range(self):self.rejects(lambda r:r['weekly_reports'][0].update(week_number=20))
 def test_duplicate_week(self):self.rejects(lambda r:r['weekly_reports'].append(copy.deepcopy(r['weekly_reports'][0])))
 def test_report_before_start(self):self.rejects(lambda r:r['weekly_reports'][0].update(created_at='2020-01-01 00:00:00'))
 def test_ineligible_student(self):self.rejects(lambda r:r['users'][r['registrations'][0]['student_id']-1].update(gpa=0))
 def test_real_mapping_gap_preserved(self):self.assertFalse(self.rows['enterprise_internships']);self.assertFalse(self.rows['enterprise_evaluations'])
if __name__=='__main__':unittest.main()
