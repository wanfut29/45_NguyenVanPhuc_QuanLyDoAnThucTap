<?php
declare(strict_types=1);
if (PHP_SAPI === 'cli' && getenv('APP_ENV') === 'test' && !defined('DDSS_FIXTURE_ENV_BOOTSTRAPPED')) {
    define('DDSS_FIXTURE_ENV_BOOTSTRAPPED', true);
    $currentDb = (string)(getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? ''));
    if (str_starts_with($currentDb, 'st_cert_faculty_twin_demo_') && !getenv('DDSS_TEST_DB')) {
        $ddssPass = (string)(getenv('DDSS_TEST_PASSWORD') ?: getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));
        $overrides = [
            'DDSS_TEST_HOST' => 'ddss-mysql',
            'DDSS_TEST_DB' => 'ddss_core_test',
            'DDSS_TEST_PASSWORD' => $ddssPass,
            'DB_HOST' => 'ddss-mysql',
            'DB_NAME' => 'ddss_core_test',
            'DB_USER' => 'twin_app',
            'DB_PASS' => $ddssPass,
            'DB_PASSWORD' => $ddssPass,
        ];
        foreach ($overrides as $k => $v) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
        $cliReg = tempnam(sys_get_temp_dir(), 'ddss-cli-reg-');
        if ($cliReg !== false) {
            $grants = [];
            foreach ([[1, 1, 1, [1, 2], [11, 12], [201, 202, 203]], [1, 1, 2, [3], [13], [203]], [2, 2, 1, [4], [14], [204]]] as [$actor, $fac, $round, $regs, $topics, $lects]) {
                $grants[] = [
                    'actor_id' => $actor,
                    'faculty_id' => $fac,
                    'round_id' => $round,
                    'registration_ids' => $regs,
                    'topic_ids' => $topics,
                    'lecturer_ids' => $lects,
                    'source_ref' => 'ddss-cli-synthetic-v1',
                    'data_class' => 'VERIFIED_SYNTHETIC',
                    'policy' => [
                        'status' => 'TEST_ONLY',
                        'source_ref' => 'ddss-cli-synthetic-v1',
                        'warning_days' => 3,
                        'reviewed_gpa' => [101 => 2.8, 102 => 2.4, 103 => 3.0, 104 => 2.7],
                        'skill_map' => [
                            'aliases' => [],
                            'topic_requirements' => ['11' => ['PHP', 'SQL'], '12' => ['PHP']],
                            'enterprise_requirements' => [],
                        ],
                    ],
                ];
            }
            file_put_contents($cliReg, json_encode(['version' => 1, 'grants' => $grants], JSON_THROW_ON_ERROR));
            chmod($cliReg, 0600);
            putenv("DDSS_REGISTRY_PATH={$cliReg}");
            $_ENV['DDSS_REGISTRY_PATH'] = $cliReg;
            putenv('DDSS_REGISTRY_ALLOW_GROUP_READ=');
            $_ENV['DDSS_REGISTRY_ALLOW_GROUP_READ'] = '';
            register_shutdown_function(static function () use ($cliReg): void {
                if (is_file($cliReg)) {
                    @unlink($cliReg);
                }
            });
        }
    }
}
spl_autoload_register(static function(string $class): void {
    $prefix='SmartThesis\\Modules\\';
    if (str_starts_with($class,$prefix)) { $p=__DIR__.'/../../modules/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';if (is_file($p)) { require_once $p; } }
});
use SmartThesis\Modules\Ddss\Domain\{ScopeGrant,Snapshot,DdssException};
function ddssRows(): array
{
    return [
        'registrations'=>[
            ['id'=>1,'student_id'=>101,'topic_id'=>11,'lecturer_id'=>201,'status'=>'approved','type'=>'thesis','outline_status'=>'none','eligible_for_defense'=>0,'grading_status'=>'pending','final_submission_status'=>'none'],
            ['id'=>2,'student_id'=>102,'topic_id'=>12,'lecturer_id'=>202,'status'=>'in_progress','type'=>'internship','outline_status'=>'approved','eligible_for_defense'=>1,'grading_status'=>'pending','final_submission_status'=>'submitted'],
        ],
        'topics'=>[['id'=>11,'lecturer_id'=>201,'type'=>'thesis','approval_status'=>'approved','max_slots'=>2],['id'=>12,'lecturer_id'=>202,'type'=>'internship','approval_status'=>'approved','max_slots'=>2]],
        'lecturers'=>array_map(static fn(int $id):array=>['id'=>$id,'academic_rank'=>'TS','max_students_quota'=>5,'is_active'=>1,'account_status'=>'active'],[201,202,203,204]),
        'milestones'=>[['id'=>1,'reg_id'=>1,'phase_order'=>1,'status'=>'pending','deadline_date'=>'2026-11-01','submitted_at'=>null]],
        'internships'=>[['id'=>1,'registration_id'=>2,'status'=>'ongoing','grading_status'=>'pending']],
        'councils'=>[['id'=>1,'lecturer_id'=>201,'role_in_council'=>'member'],['id'=>1,'lecturer_id'=>201,'role_in_council'=>'member']],
        'skills'=>[['user_id'=>101,'skill_id'=>1,'skill_name'=>' PHP ']],'credentials'=>[['id'=>1,'registration_id'=>1,'version'=>1,'status'=>'ACTIVE','verification_id'=>str_repeat('a',64)]],
    ];
}
function ddssSnapshot(?array $rows=null): Snapshot
{
    return new Snapshot(new ScopeGrant(1,1,1,[1,2],[11,12],[201,202,203,204],'synthetic-fixture-v1','VERIFIED_SYNTHETIC'),new DateTimeImmutable('2026-10-30T12:00:00+07:00'),$rows??ddssRows());
}
$ddssPassed=0;
function ddssCheck(string $name,bool $ok): void
{ global $ddssPassed;if (!$ok) { throw new RuntimeException('FAIL '.$name); }$ddssPassed++;echo 'PASS '.$name."\n"; }
function ddssThrows(string $name,callable $fn,?string $code=null): void
{
    try { $fn(); } catch (Throwable $e) { ddssCheck($name,$code===null || ($e instanceof DdssException && $e->errorCode===$code));return; }
    throw new RuntimeException('FAIL expected exception '.$name);
}
