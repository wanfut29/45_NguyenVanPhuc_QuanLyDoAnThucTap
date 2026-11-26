<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Application;
use SmartThesis\Modules\Evaluation\Domain\AcademicPeriodRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
final class BindDefenseAcademicPeriod
{
 public function __construct(private readonly AcademicPeriodRepositoryInterface $repo) {}
 public function execute(int $registration,int $round,int $actor,array $roles,string $reason): Result
 {
  try {return $this->repo->transaction(function()use($registration,$round,$actor,$roles,$reason){
   if($registration<=0||$round<=0||$this->repo->role($actor)!=='dean'||!in_array('dean',$roles,true))throw new \DomainException('Chỉ Trưởng khoa xác lập quan hệ đợt học vụ từ hồ sơ được đối chiếu.');
   if(trim($reason)===''||strlen($reason)>20000)throw new \DomainException('Cần căn cứ xác lập đợt học vụ.');
   return Result::success($this->repo->bind($registration,$round,$actor,trim($reason)));
  });}catch(\DomainException $e){return Result::failure($e->getMessage());}
  catch(\Throwable $e){error_log('Academic period binding: '.$e->getMessage());return Result::failure('Không thể xác lập kỳ học; giao dịch đã hoàn tác.');}
 }
}
