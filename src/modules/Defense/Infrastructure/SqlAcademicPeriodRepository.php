<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Defense\Infrastructure;
use SmartThesis\Modules\Evaluation\Domain\AcademicPeriodRepositoryInterface;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlAcademicPeriodRepository implements AcademicPeriodRepositoryInterface
{
 public function __construct(private readonly DatabaseConnection $db) {}
 public function transaction(callable $operation): mixed{return $this->db->transactional($operation);}
 public function role(int $actor): ?string{return (new SqlAcademicAssessmentRepository($this->db))->activeRole($actor);}
 public function bind(int $registration,int $round,int $actor,string $reason): array
 {
  $reg=$this->db->fetchOne('SELECT * FROM registrations WHERE id=? FOR UPDATE',[$registration]);
  $period=$this->db->fetchOne('SELECT id,semester,academic_year FROM registration_rounds WHERE id=? FOR SHARE',[$round]);
  if(!$reg||!$period||$reg['grading_status']==='finalized'||$reg['status']==='completed')throw new \DomainException('Hồ sơ/đợt không hợp lệ hoặc hồ sơ đã khóa.');
  if($reg['round_id']!==null&&(int)$reg['round_id']!==$round)throw new \DomainException('Không được gán lại registration sang đợt khác.');
  $defenses=$this->db->fetchAll("SELECT id,council_id,round_id FROM defenses WHERE registration_id=? AND deleted_at IS NULL AND status<>'cancelled' ORDER BY id FOR UPDATE",[$registration]);
  foreach($defenses as$d){
   if(!$d['council_id'])throw new \DomainException('Lịch bảo vệ chưa có hội đồng.');
   $c=$this->db->fetchOne('SELECT id,round_id FROM defense_councils WHERE id=? FOR UPDATE',[(int)$d['council_id']]);
   if(!$c||($c['round_id']!==null&&(int)$c['round_id']!==$round)||($d['round_id']!==null&&(int)$d['round_id']!==$round))throw new \DomainException('Hội đồng/lịch thuộc đợt khác.');
   $conflict=$this->db->fetchOne("SELECT r.id FROM defenses d JOIN registrations r ON r.id=d.registration_id WHERE d.council_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' AND r.round_id IS NOT NULL AND r.round_id<>? LIMIT 1 FOR SHARE",[(int)$d['council_id'],$round]);
   if($conflict)throw new \DomainException('Hội đồng có sinh viên thuộc đợt khác.');
  }
  $this->db->execute('INSERT INTO topic_offerings(topic_id,round_id) VALUES(?,?) ON DUPLICATE KEY UPDATE topic_id=VALUES(topic_id)',[(int)$reg['topic_id'],$round]);
  $this->db->execute('UPDATE registrations SET round_id=? WHERE id=?',[$round,$registration]);
  foreach($defenses as$d){$this->db->execute('UPDATE defense_councils SET round_id=? WHERE id=?',[$round,(int)$d['council_id']]);$this->db->execute('UPDATE defenses SET round_id=? WHERE id=?',[$round,(int)$d['id']]);}
  $body=['round_id'=>$round,'semester'=>$period['semester'],'academic_year'=>$period['academic_year'],'topic_id'=>(int)$reg['topic_id'],'defense_ids'=>array_map('intval',array_column($defenses,'id')),'previous_round_id'=>$reg['round_id'],'reason'=>$reason];
  $record=(new SqlAcademicAssessmentRepository($this->db))->append($registration,$actor,'PERIOD_BINDING',null,$body,$actor);
  $this->db->execute("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,old_value,new_value,ip_address) VALUES(?,'BIND_DEFENSE_PERIOD','registration',?,?,?,'127.0.0.1')",[$actor,$registration,json_encode(['round_id'=>$reg['round_id']],JSON_THROW_ON_ERROR),json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
  return ['registration_id'=>$registration,'record'=>$record,'period'=>$period];
 }
}
