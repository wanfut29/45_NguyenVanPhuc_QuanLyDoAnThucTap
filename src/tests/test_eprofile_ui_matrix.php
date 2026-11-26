<?php
declare(strict_types=1);

// Bỏ qua kiểm tra role và mock currentUser, currentRole để test UI render
require dirname(__DIR__).'/vendor/autoload.php';
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;

$profile = new ElectronicAcademicProfile(1, 'STUDENT', [
    'identity' => ['full_name' => 'Nguyễn Văn A', 'student_code' => 'STU001', 'class_name' => 'CS101', 'department' => 'Khoa học Máy tính'],
    'academic_summary' => ['gpa' => 3.8, 'credits_accumulated' => 120, 'total_credits_required' => 140],
    'learning_journey'=>['events'=>[['type'=>'TOPIC_APPROVED','occurred_at'=>'2026-09-01 09:00:00','data'=>[]]]],
    'thesis' => ['milestones'=>[['phase_name'=>'SYN milestone','status'=>'submitted','submitted_at'=>'2026-09-02']], 'availability' => 'AVAILABLE', 'topic_title' => 'Nghiên cứu E-Profile', 'supervisor_name' => 'PGS.TS Trần B', 'final_result' => ['final_score' => 9.5]],
    'internship' => ['availability' => 'NOT_APPLICABLE']
], ['schema_version' => 'EP02-V1', 'authority' => 'MOCK_AUTHORITY']);

$credentials = [
    ['status' => 'ACTIVE', 'trust' => ['chain' => 'CHAIN_ANCHOR_VERIFIED', 'evidence' => ['status' => 'VERIFIED_ON_CHAIN', 'chain_id' => 11155111, 'receipt_status' => 1, 'root_match' => true, 'tx_hash' => '0x'.str_repeat('a', 64)]]]
];

echo "Testing Student Context...\n";
$htmlStudent = ElectronicProfileView::render($profile, false, $credentials, 'student');
if (!str_contains($htmlStudent, 'ep-context-student') || !str_contains($htmlStudent, 'Bản in hồ sơ của tôi')) {
    echo "FAILED: Student context rendered incorrectly\n";
    exit(1);
}

echo "Testing Lecturer Context...\n";
$htmlLecturer = ElectronicProfileView::render($profile, false, null, 'lecturer');
if (!str_contains($htmlLecturer, 'ep-context-lecturer') || !str_contains($htmlLecturer, 'Quay lại danh sách hướng dẫn')) {
    echo "FAILED: Lecturer context rendered incorrectly\n";
    exit(1);
}

echo "Testing Secretary Context...\n";
$htmlSecretary = ElectronicProfileView::render($profile, false, null, 'secretary');
if (!str_contains($htmlSecretary, 'ep-context-secretary') || !str_contains($htmlSecretary, 'In trang bằng trình duyệt')) {
    echo "FAILED: Secretary context rendered incorrectly\n";
    exit(1);
}

echo "Testing Dean Context...\n";
$htmlDean = ElectronicProfileView::render($profile, false, null, 'dean');
if (!str_contains($htmlDean, 'ep-context-dean') || !str_contains($htmlDean, 'Quay lại quản lý')) {
    echo "FAILED: Dean context rendered incorrectly\n";
    exit(1);
}

echo "Testing Admin Context...\n";
$htmlAdmin = ElectronicProfileView::render($profile, false, null, 'admin');
if (!str_contains($htmlAdmin, 'ep-context-admin') || !str_contains($htmlAdmin, 'Chẩn đoán hệ thống') || !str_contains($htmlAdmin, 'EP02-V1')) {
    echo "FAILED: Admin context rendered incorrectly or missing diagnostics\n";
    exit(1);
}


$checks=5;
$assert=static function(bool $ok,string $label)use(&$checks):void {
 if(!$ok){fwrite(STDERR,"FAIL ".$label."\n");exit(1);}++$checks;echo "PASS ".$label."\n";
};
foreach(['student'=>$htmlStudent,'lecturer'=>$htmlLecturer,'secretary'=>$htmlSecretary,'dean'=>$htmlDean,'admin'=>$htmlAdmin]as$actor=>$html){
 $assert(str_contains($html,'2026-09-01 09:00:00')&&str_contains($html,'Đề tài được duyệt'),$actor.' observed timeline');
 $assert(str_contains($html,'SYN milestone'),$actor.' actual milestone');
 $assert(!str_contains($html,'In hồ sơ (PDF)'),$actor.' no nonexistent PDF export');
 $assert(str_contains($html,'Chẩn đoán hệ thống')===($actor==='admin'),$actor.' diagnostic presentation');
}
$assert(str_contains($htmlSecretary,'/admin/dashboard.php'),'secretary navigation exists');
$assert(str_contains($htmlAdmin,'/admin/dashboard.php'),'admin navigation preserves required target');
$assert(str_contains($htmlLecturer,'data-credential-availability="NOT_AVAILABLE"')&&!str_contains($htmlLecturer,'data-lifecycle="BUILDING"'),'missing credential source is unknown');
$empty=new ElectronicAcademicProfile(2,'STUDENT',['identity'=>['full_name'=>'<script>alert(1)</script>'],'learning_journey'=>['events'=>[]]],['status'=>'PARTIAL_DATA']);
$emptyHtml=ElectronicProfileView::render($empty);
$assert(str_contains($emptyHtml,'&lt;script&gt;')&&!str_contains($emptyHtml,'<script>alert'),'identity XSS escaped');
$assert(str_contains($emptyHtml,'Chưa có sự kiện được ghi nhận.'),'empty journey truthful');
$assert(str_contains($emptyHtml,'PARTIAL_DATA'),'profile availability distinct');
$assert(!str_contains($emptyHtml,'data-lifecycle="ACTIVE"'),'missing source cannot issue');
$printed=ElectronicProfileView::render($profile,true,$credentials);
$assert(!str_contains($printed,'ep-actions'),'print view has no action navigation');

$payload='<img src=x onerror=alert(1)>';
$hostile=new ElectronicAcademicProfile(3,'STUDENT',[
 'identity'=>['full_name'=>$payload,'student_code'=>$payload,'class_name'=>$payload,'department'=>$payload],
 'academic_summary'=>['gpa'=>$payload],
 'learning_journey'=>['events'=>[['type'=>'MILESTONE_SUBMITTED','occurred_at'=>$payload,'data'=>['phase_name'=>$payload]]]],
 'thesis'=>['availability'=>'AVAILABLE','topic_title'=>$payload,'supervisor_name'=>$payload,
 'milestones'=>[['phase_name'=>$payload,'status'=>$payload,'submitted_at'=>$payload]],
 'submissions'=>[['status'=>$payload,'submitted_at'=>$payload]],'final_result'=>['final_score'=>$payload],'defense'=>['defense_date'=>$payload]],
],['schema_version'=>$payload,'authority'=>$payload,'status'=>$payload]);
foreach(['student','lecturer','secretary','dean','admin']as$context){
 $hostileHtml=ElectronicProfileView::render($hostile,false,null,$context);
 $assert(!str_contains($hostileHtml,$payload)&&str_contains($hostileHtml,'&lt;img'),$context.' all projected display fields escaped');
}

echo "EPROFILE_UI_RENDER $checks/$checks PASS\n";
