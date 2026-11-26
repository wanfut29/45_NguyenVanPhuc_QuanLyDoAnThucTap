<?php
// Dean's proxy to the unified enterprise management module
require_once '../includes/auth.php';
checkRole('dean');
header('Location: ../admin/enterprises.php');
exit;
