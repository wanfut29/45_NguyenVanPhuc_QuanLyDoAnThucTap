<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Application;

use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\StoredArtifactReaderInterface;
use SmartThesis\Shared\Domain\Result;

final class RescanOutline
{
    public function __construct(
        private SubmissionRepositoryInterface $repo,
        private SubmissionTransactionInterface $tx,
        private IntegrityScannerInterface $scanner,
        private StoredArtifactReaderInterface $reader,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {}

    public function execute(int $id, int $actorId, array $roles): Result
    {
        $started=false;
        try {
            $reg=$this->registrationGateway->getRegistrationById($id);
            $staff=(bool)array_intersect($roles,['admin','dean','secretary','it_admin']);
            if ($actorId<=0 || !$reg || (!$staff && (!in_array('student',$roles,true) || $reg->getStudentId()!==$actorId))) return Result::failure('Không có quyền quét hồ sơ.');
            $outline=$this->repo->findOutlineByRegistrationId($id);
            if (!$outline) return Result::failure('Chưa có đề cương.');
            $scan=$this->reader->withLocalCopy($outline->getFilePath(),fn($path)=>$this->scanner->scanOutline($id,$path));
            if ($scan->isFailure()) return $scan;
            $this->tx->beginTransaction(); $started=true;
            $this->tx->lockRegistration($id);
            $current=$this->repo->findOutlineByRegistrationId($id);
            if (!$current || $current->getFilePath()!==$outline->getFilePath()) throw new \RuntimeException('Outline changed during scan.');
            $data=$scan->getData();
            if (($data['status'] ?? '') === 'pending') {
                if (!$this->repo instanceof \SmartThesis\Modules\Submission\Domain\OutlineCheckStateRepositoryInterface) throw new \RuntimeException('Pending storage unavailable.');
                if ($current->isApproved()) throw new \RuntimeException('Approved outline cannot be downgraded by pending scan.');
                $this->repo->saveOutlineScan($id,$data['hash'],null);
                $this->repo->recordPendingOutlineCheck($id,$data['report']);
                $this->tx->commit(); $started=false;
                return Result::success(['id'=>$id,'score'=>null,'status'=>'pending','report'=>$data['report'],'check_state'=>'INTEGRITY_PENDING']);
            }
            $assessment=$data['assessment'];
            $this->repo->saveOutlineScan($id,$data['hash'],$data['vector']);
            $this->repo->updateRegistrationPlagiarismResult($id,$assessment->getScore(),$assessment->getStatus()->getValue(),$assessment->getReport());
            $this->tx->commit(); $started=false;
            return Result::success(['id'=>$id,'score'=>$assessment->getScore(),'status'=>$assessment->getStatus()->getValue(),'report'=>$assessment->getReport(),'match_with'=>$assessment->getMatchedRegistrationId()]);
        } catch (\Throwable $e) {
            if ($started) $this->tx->rollBack();
            error_log('[Submission rescan] '.$e->getMessage());
            return Result::failure('Không thể hoàn tất quét. Kết quả cũ được giữ nguyên.','INTEGRITY_FAILED');
        }
    }
}
