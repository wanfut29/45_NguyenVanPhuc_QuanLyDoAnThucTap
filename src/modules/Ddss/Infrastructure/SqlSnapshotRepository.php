<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Infrastructure;
use PDO;
use SmartThesis\Modules\Ddss\Domain\{SnapshotRepository,Snapshot,ScopeProvider,Input,DdssException};
/** SELECT-only repository; production credentials should also have SELECT-only privileges. */
final class SqlSnapshotRepository implements SnapshotRepository
{
    public function __construct(private readonly PDO $db, private readonly ScopeProvider $scopes) {}
    private function query(string $sql, array $params): array
    {
        $statement=$this->db->prepare($sql); $statement->execute($params);
        $rows=[];
        while ($row=$statement->fetch(PDO::FETCH_ASSOC)) {
            if (count($rows)>=5000) { throw new DdssException('SNAPSHOT_TOO_LARGE'); }
            $rows[]=$row;
        }
        return $rows;
    }
    private function placeholders(array $ids): string { return implode(',',array_fill(0,count($ids),'?')); }
    public function read(int $actorId, int $facultyId, int $roundId, \DateTimeImmutable $asOf): Snapshot
    {
        Input::id($actorId); Input::id($facultyId); Input::id($roundId);
        $scope=$this->scopes->resolve($actorId,$facultyId,$roundId);
        if ($scope->actorId!==$actorId || $scope->facultyId!==$facultyId || $scope->roundId!==$roundId) { throw new DdssException('ACCESS_DENIED'); }
        if ($this->db->inTransaction()) { throw new DdssException('DATABASE_UNAVAILABLE'); }
        try {
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') { $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'); }
            $this->db->beginTransaction();
            $actors=$this->query('SELECT role,is_active,account_status,deleted_at,is_deleted FROM users WHERE id=?',[$actorId]);
            $a=$actors[0]??null;
            if (!$a || !in_array($a['role'],['dean','secretary','admin'],true) || (int)$a['is_active']!==1
                || $a['account_status']!=='active' || $a['deleted_at']!==null || (int)$a['is_deleted']!==0) { throw new DdssException('ACCESS_DENIED'); }
            if (!$this->query('SELECT id FROM registration_rounds WHERE id=?',[$roundId])) { throw new DdssException('DATA_UNAVAILABLE'); }
            $rows=array_fill_keys(['registrations','topics','lecturers','milestones','internships','councils','skills','credentials'],[]);
            $rids=$scope->registrationIds;
            if ($rids) {
                $in=$this->placeholders($rids);
                $rows['registrations']=$this->query('SELECT r.id,r.student_id,r.topic_id,r.lecturer_id,r.status,r.outline_status,r.eligible_for_defense,r.grading_status,r.final_submission_status,t.type FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users s ON s.id=r.student_id WHERE r.id IN ('.$in.') AND r.round_id=? AND t.deleted_at IS NULL AND t.is_deleted=0 AND s.deleted_at IS NULL AND s.is_deleted=0 ORDER BY r.id',[...$rids,$roundId]);
                // All child projections use only the already-authorized and period-filtered registrations.
                $rids=array_map(static fn(array $r): int => (int)$r['id'],$rows['registrations']);
                if ($rids) {
                    $in=$this->placeholders($rids);
                    $rows['milestones']=$this->query('SELECT id,reg_id,phase_order,phase_name,status,deadline_date,submitted_at,reviewed_at FROM thesis_milestones WHERE reg_id IN ('.$in.') ORDER BY reg_id,phase_order,id',$rids);
                    $rows['internships']=$this->query('SELECT id,registration_id,status,grading_status FROM enterprise_internships WHERE registration_id IN ('.$in.') ORDER BY registration_id,id',$rids);
                    $rows['councils']=$this->query("SELECT DISTINCT c.id,cm.lecturer_id,cm.role_in_council FROM defense_councils c JOIN defenses d ON d.council_id=c.id AND d.round_id=c.round_id JOIN council_members cm ON cm.council_id=c.id WHERE d.registration_id IN (".$in.") AND c.round_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY c.id,cm.lecturer_id",[...$rids,$roundId]);
                    $rows['skills']=$this->query('SELECT DISTINCT us.user_id,us.skill_id,s.skill_name FROM user_skills us JOIN skills s ON s.id=us.skill_id JOIN registrations r ON r.student_id=us.user_id WHERE r.id IN ('.$in.') ORDER BY us.user_id,us.skill_id',$rids);
                    $rows['credentials']=$this->query('SELECT id,registration_id,version,status,verification_id FROM academic_credentials WHERE registration_id IN ('.$in.') ORDER BY registration_id,version,id',$rids);
                }
            }
            if ($scope->topicIds) {
                $rows['topics']=$this->query('SELECT t.id,t.lecturer_id,t.type,t.approval_status,t.max_slots FROM topics t JOIN topic_offerings o ON o.topic_id=t.id WHERE t.id IN ('.$this->placeholders($scope->topicIds).') AND o.round_id=? AND t.deleted_at IS NULL AND t.is_deleted=0 ORDER BY t.id',[...$scope->topicIds,$roundId]);
            }
            if ($scope->lecturerIds) {
                $rows['lecturers']=$this->query("SELECT id,academic_rank,max_students_quota,is_active,account_status FROM users WHERE id IN (".$this->placeholders($scope->lecturerIds).") AND role='lecturer' AND deleted_at IS NULL AND is_deleted=0 ORDER BY id",$scope->lecturerIds);
            }
            $this->db->commit();
            return new Snapshot($scope,$asOf,$rows);
        } catch (DdssException $e) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw $e; }
        catch (\Throwable) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw new DdssException('DATABASE_UNAVAILABLE'); }
    }
}
