<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use DefenseService;
use DomainException;
use SmartThesis\Modules\Defense\Domain\ApprovalTokenGeneratorInterface;
use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApproveDefenseResolution — Trưởng khoa (Dean) thực hiện Phê duyệt / Cấp token hoặc Từ chối Hội đồng bảo vệ.
 *
 * Thực thi bất biến INV-DEF-05:
 * Lịch bảo vệ chỉ có hiệu lực chính thức và hiển thị cho sinh viên/giảng viên sau khi Trưởng khoa (Dean)
 * thực hiện phê duyệt (dean_approval_status = 'approved', kèm mã dean_signature_token phân loại Type D Opaque Approval Token).
 */
class ApproveDefenseResolution
{
    private DefenseRepositoryInterface $defenseRepo;
    private ApprovalTokenGeneratorInterface $tokenGenerator;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        DefenseRepositoryInterface $defenseRepo,
        ApprovalTokenGeneratorInterface $tokenGenerator,
        DefenseTransactionInterface $transaction
    ) {
        $this->defenseRepo = $defenseRepo;
        $this->tokenGenerator = $tokenGenerator;
        $this->transaction = $transaction;
    }

    /**
     * @param int $defenseId ID phiên bảo vệ
     * @param int $actorId ID Trưởng khoa thực hiện
     * @param array $roles Danh sách vai trò của actor
     * @param string $action 'approve' hoặc 'reject'
     */
    public function execute(int $defenseId, int $actorId, array $roles, string $action): Result
    {
        // 1. KIỂM SOÁT THẨM QUYỀN TUYỆT ĐỐI: CHỈ TRƯỞNG KHOA (DEAN) MỚI ĐƯỢC PHÉP PHÊ DUYỆT
        $isDean = false;
        foreach ($roles as $r) {
            if (strtolower((string)$r) === 'dean') {
                $isDean = true;
                break;
            }
        }
        if (!$isDean) {
            return Result::failure("Quyền hạn bị từ chối: Chỉ Trưởng khoa (Dean) mới có thẩm quyền phê duyệt Hội đồng bảo vệ.");
        }

        if ($defenseId <= 0) {
            return Result::failure("ID phiên bảo vệ không hợp lệ: {$defenseId}");
        }

        $action = strtolower(trim($action));
        if ($action !== 'approve' && $action !== 'reject') {
            return Result::failure("Hành động phê duyệt không hợp lệ: '{$action}'. Chỉ chấp nhận 'approve' hoặc 'reject'.");
        }

        $this->transaction->begin();
        try {
            $session = $this->defenseRepo->findSessionById($defenseId);
            if (!$session) {
                $this->transaction->rollBack();
                return Result::failure("Không tìm thấy phiên bảo vệ với ID {$defenseId}.");
            }

            $oldState = [
                'status'               => $session->getStatus()->value,
                'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                'deleted_at'           => $session->getDeletedAt(),
            ];

            if ($action === 'approve') {
                $token = $this->tokenGenerator->generateDeanApprovalToken($defenseId, $actorId);
                $session->approveByDean($token);
                $this->defenseRepo->saveSession($session);
                $this->defenseRepo->recordAudit($actorId, 'DEFENSE_APPROVED', $defenseId, $oldState, [
                    'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                    'approved_at'          => $session->getApprovedAt(),
                ]);
                $this->transaction->commit();

                // Gửi thông báo đa kênh (Email + In-app) cho Sinh viên, GVHD, và Thành viên hội đồng
                if (class_exists('DefenseService')) {
                    try {
                        DefenseService::sendNotifications($defenseId);
                    } catch (\Throwable $e) {
                        // Không để lỗi dịch vụ gửi mail làm gián đoạn quyết định đã commit
                    }
                }

                return Result::success([
                    'defense_id'           => $defenseId,
                    'action'               => 'approved',
                    'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                    'dean_signature_token' => $session->getDeanSignatureToken(),
                    'approved_at'          => $session->getApprovedAt(),
                ]);
            } else {
                $session->rejectByDean();
                $this->defenseRepo->saveSession($session);
                $this->defenseRepo->recordAudit($actorId, 'DEFENSE_REJECTED', $defenseId, $oldState, [
                    'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                ]);
                $this->transaction->commit();

                return Result::success([
                    'defense_id'           => $defenseId,
                    'action'               => 'rejected',
                    'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                ]);
            }
        } catch (DomainException $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure("Lỗi xử lý phê duyệt hội đồng: " . $e->getMessage());
        }
    }
}
