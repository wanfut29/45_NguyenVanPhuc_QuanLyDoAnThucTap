<?php
declare(strict_types=1);
// Preserve existing URL while using the canonical authorized document path.
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/db.php';
checkRoles(['lecturer', 'secretary', 'admin', 'dean']);
$_GET['kind']='ASSESSOR';$_GET['format']='pdf';unset($_GET['record_id']);
require __DIR__.'/../lecturer/assessment_document.php';
