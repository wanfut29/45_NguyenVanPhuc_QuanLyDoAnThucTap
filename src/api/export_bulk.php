<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DocumentGeneratorService.php';
require_once '../services/ExcelService.php';

use App\Services\DocumentGeneratorService;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'UNAUTHORIZED', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'METHOD_NOT_ALLOWED', 'message' => 'Method Not Allowed.']);
    exit;
}

if (!hasRole(['secretary', 'admin', 'dean'])) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'FORBIDDEN', 'message' => 'Forbidden']);
    exit;
}

checkRoles(['secretary', 'admin', 'dean']);

// Tối ưu tài nguyên cho xuất dữ liệu lớn
set_time_limit(300);
ini_set('memory_limit', '512M');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật CSRF: Token bảo vệ không hợp lệ hoặc đã hết hạn.');
    }

    $type = trim((string)($_POST['type'] ?? ''));
    $round_id = (int)($_POST['round_id'] ?? 0);
    $format = $_POST['format'] ?? 'pdf';

    if (!in_array($type, ['councils', 'topics', 'letters', 'evaluations'], true)) {
        http_response_code(422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'INVALID_EXPORT_TYPE', 'message' => 'Loại xuất dữ liệu không hợp lệ.']);
        exit;
    }

    $docService = new DocumentGeneratorService($conn);

    try {
        if ($type === 'councils') {
            if ($round_id <= 0) {
                http_response_code(422);
                exit('Vui lòng chọn đợt học vụ hợp lệ để xuất BM 2.1.');
            }
            $options = [
                'decision_number' => mb_substr(trim((string) ($_POST['decision_number'] ?? '')), 0, 120),
                'decision_date' => mb_substr(trim((string) ($_POST['decision_date'] ?? '')), 0, 120),
                'major_name' => mb_substr(trim((string) ($_POST['major_name'] ?? '')), 0, 120),
                'faculty_name' => mb_substr(trim((string) ($_POST['faculty_name'] ?? '')), 0, 120),
                'cohort' => mb_substr(trim((string) ($_POST['cohort'] ?? '')), 0, 120),
            ];
            $options = array_filter($options, static fn (string $v): bool => $v !== '');
            $pdfContent = $docService->generateCouncilListBM21($round_id, $options);
            header('Content-Type: application/pdf');
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: attachment; filename="BM21_DanhSachBanCham_Dot' . $round_id . '.pdf"');
            echo $pdfContent;
            exit;
        } elseif ($type === 'topics') {
            if ($format === 'pdf') {
                $pdfContent = $docService->generateTopicList($round_id);
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="DanhSachDeTai_Dot' . $round_id . '.pdf"');
                echo $pdfContent;
                exit;
            } else {
                // Excel export logic (scoped by round_id when selected)
                if ($round_id > 0) {
                    $topics = fetchAll("
                        SELECT t.title, u.full_name as lecturer_name, t.description, t.type
                        FROM topics t
                        JOIN users u ON t.lecturer_id = u.id
                        WHERE t.approval_status = 'approved'
                          AND t.deleted_at IS NULL
                          AND (
                              EXISTS (SELECT 1 FROM topic_offerings toff WHERE toff.topic_id = t.id AND toff.round_id = ?)
                              OR EXISTS (SELECT 1 FROM registrations r WHERE r.topic_id = t.id AND r.round_id = ?)
                          )
                    ", [$round_id, $round_id]);
                } else {
                    $topics = fetchAll("
                        SELECT t.title, u.full_name as lecturer_name, t.description, t.type
                        FROM topics t
                        JOIN users u ON t.lecturer_id = u.id
                        WHERE t.approval_status = 'approved' AND t.deleted_at IS NULL
                    ");
                }
                
                $headers = ['STT', 'Tên đề tài', 'Giảng viên hướng dẫn', 'Mô tả/Mục tiêu', 'Loại'];
                $rows = [];
                foreach ($topics as $idx => $t) {
                    $rows[] = [$idx + 1, $t['title'], $t['lecturer_name'], $t['description'], $t['type']];
                }
                
                $excel = new ExcelService('Danh mục Đề tài');
                $excel->addSheet('Đề tài', $headers, $rows);
                $excel->download('DanhSachDeTai_Dot' . $round_id);
                exit;
            }
        } elseif ($type === 'letters') {
            if ($round_id > 0) {
                $letters = fetchAll("
                    SELECT il.id
                    FROM introduction_letters il
                    LEFT JOIN registrations r ON il.registration_id = r.id
                    WHERE il.status = 'issued' AND r.round_id = ?
                ", [$round_id]);
            } else {
                $letters = fetchAll("SELECT id FROM introduction_letters WHERE status = 'issued'");
            }

            if (empty($letters)) {
                http_response_code(422);
                exit("Không có giấy giới thiệu nào đã cấp để xuất.");
            }

            $zip = new ZipArchive();
            $zipName = 'GiayGioiThieu_Bulk_' . time() . '.zip';
            $zipPath = sys_get_temp_dir() . '/' . $zipName;

            if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
                die("Không thể tạo file ZIP.");
            }

            foreach ($letters as $l) {
                $pdfContent = $docService->generateIntroductionLetter($l['id']);
                $zip->addFromString('GiayGioiThieu_#' . $l['id'] . '.pdf', $pdfContent);
            }

            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipName . '"');
            header('Content-Length: ' . filesize($zipPath));
            readfile($zipPath);
            unlink($zipPath); // Xóa file tạm
            exit;
        } elseif ($type === 'evaluations') {
            if ($round_id > 0) {
                $internships = fetchAll("
                    SELECT ei.id
                    FROM enterprise_internships ei
                    LEFT JOIN registrations r ON ei.registration_id = r.id
                    WHERE (ei.status = 'completed' OR ei.grading_status = 'finalized')
                      AND r.round_id = ?
                ", [$round_id]);
            } else {
                $internships = fetchAll("
                    SELECT id FROM enterprise_internships 
                    WHERE status = 'completed' OR grading_status = 'finalized'
                ");
            }

            if (empty($internships)) {
                http_response_code(422);
                exit("Không có phiếu đánh giá nào đủ điều kiện để xuất.");
            }

            if ($format === 'pdf_summary') {
                $pdfContent = $docService->generateInternshipSummary($round_id);
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="BangDiemTongHop_ThucTap_' . date('Ymd') . '.pdf"');
                echo $pdfContent;
                exit;
            } else {
                $zip = new ZipArchive();
                $zipName = 'PhieuDanhGia_Bulk_' . time() . '.zip';
                $zipPath = sys_get_temp_dir() . '/' . $zipName;

                if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
                    die("Không thể tạo file ZIP.");
                }

                foreach ($internships as $i) {
                    $pdfContent = $docService->generateInternshipEvaluation($i['id']);
                    if (!empty($pdfContent)) {
                        $zip->addFromString('PhieuDanhGia_#' . $i['id'] . '.pdf', $pdfContent);
                    }
                }

                $zip->close();

                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $zipName . '"');
                header('Content-Length: ' . filesize($zipPath));
                readfile($zipPath);
                unlink($zipPath);
                exit;
            }
        }
    } catch (DomainException $e) {
        http_response_code(422);
        die($e->getMessage());
    } catch (Throwable $e) {
        error_log("[Export Bulk Error] " . $e->getMessage());
        http_response_code(500);
        die("Lỗi xuất dữ liệu: Không thể tạo tệp nén tài liệu. Vui lòng thử lại sau.");
    }
}
