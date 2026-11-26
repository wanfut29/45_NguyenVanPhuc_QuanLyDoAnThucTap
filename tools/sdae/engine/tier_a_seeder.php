<?php
declare(strict_types=1);

/**
 * ST-SDAE V1.1 — Deterministic Tier A Master & Reference Data Seeder (`tools/sdae/engine/tier_a_seeder.php`)
 *
 * Runs inside `st-twin-web-20261102` (CLI only, `DB_NAME` matching `^st_cert_sdae_[a-z0-9_]+$`).
 * Enforces:
 * - Fixed SQL session clock: `SET time_zone='+00:00'; SET timestamp=1791244800;`
 * - Strict Foreign Key checks: `SET FOREIGN_KEY_CHECKS=1;`
 * - Deterministic `AUTO_INCREMENT` initialization and normalization
 * - Recursive Unicode NFC normalization (`Normalizer::FORM_C`)
 * - Compact `< 480`-char `data:image/svg+xml;base64,...` Executive Bento monogram avatars for `users.avatar_url`
 * - Zero vector fabrication (`users.expertise_vector = NULL`, `users.capability_vector = NULL`)
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI execution required.\n");
    exit(1);
}

$options = [
    'db' => getenv('DB_NAME') ?: '',
    'blueprint' => '',
    'artifacts_manifest' => '',
    'secrets' => '/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence/private/secrets.json',
    'run_dir' => '',
    'profile' => getenv('SDAE_PROFILE') ?: 'LITE',
    'mode' => getenv('SDAE_MODE') ?: 'full_lifecycle',
];

for ($i = 1; $i < $argc; $i++) {
    $arg = $argv[$i];
    if ($arg === '--db' && isset($argv[$i + 1])) {
        $options['db'] = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--db=')) {
        $options['db'] = substr($arg, 5);
    } elseif ($arg === '--blueprint' && isset($argv[$i + 1])) {
        $options['blueprint'] = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--blueprint=')) {
        $options['blueprint'] = substr($arg, 12);
    } elseif (($arg === '--artifacts-manifest' || $arg === '--manifest') && isset($argv[$i + 1])) {
        $options['artifacts_manifest'] = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--artifacts-manifest=')) {
        $options['artifacts_manifest'] = substr($arg, 21);
    } elseif (str_starts_with($arg, '--manifest=')) {
        $options['artifacts_manifest'] = substr($arg, 11);
    } elseif ($arg === '--secrets' && isset($argv[$i + 1])) {
        $options['secrets'] = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--secrets=')) {
        $options['secrets'] = substr($arg, 10);
    } elseif (($arg === '--run-dir' || $arg === '--out-dir') && isset($argv[$i + 1])) {
        $options['run_dir'] = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--run-dir=')) {
        $options['run_dir'] = substr($arg, 10);
    } elseif (str_starts_with($arg, '--out-dir=')) {
        $options['run_dir'] = substr($arg, 10);
    } elseif ($arg === '--profile' && isset($argv[$i + 1])) {
        $options['profile'] = strtoupper((string)$argv[++$i]);
    } elseif (str_starts_with($arg, '--profile=')) {
        $options['profile'] = strtoupper(substr($arg, 10));
    } elseif ($arg === '--mode' && isset($argv[$i + 1])) {
        $options['mode'] = strtolower((string)$argv[++$i]);
    } elseif (str_starts_with($arg, '--mode=')) {
        $options['mode'] = strtolower(substr($arg, 7));
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php tools/sdae/engine/tier_a_seeder.php --db <st_cert_sdae_...> [--blueprint <path>] [--artifacts-manifest <path>] [--secrets <path>] [--run-dir <dir>] [--profile LITE|STANDARD|FULL] [--mode full_lifecycle|strict_policy]\n";
        exit(0);
    }
}

function sdaeResolvePath(string $path): string
{
    if ($path === '' || is_file($path) || is_dir($path)) {
        return $path;
    }
    $replacements = [
        '/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin/private/storage/' => '/twin-storage/',
        '/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin/' => '/twin/',
        '/home/wann/Projects/Smart-Thesis/' => '/var/www/',
    ];
    foreach ($replacements as $from => $to) {
        if (str_starts_with($path, $from)) {
            $candidate = $to . substr($path, strlen($from));
            if (is_file($candidate) || is_dir($candidate) || is_dir(dirname($candidate))) {
                return $candidate;
            }
        }
    }
    return $path;
}

$targetDb = trim($options['db']);
if ($targetDb === '' || $targetDb === 'smart_thesis' || !preg_match('/^st_cert_sdae_[a-z0-9_]+$/D', $targetDb)) {
    fwrite(STDERR, "Invalid or forbidden target database '{$targetDb}'. Must match ^st_cert_sdae_[a-z0-9_]+$.\n");
    exit(79);
}

putenv("DB_NAME={$targetDb}");
putenv("DB_DATABASE={$targetDb}");
$_ENV['DB_NAME'] = $targetDb;
$_ENV['DB_DATABASE'] = $targetDb;
$_SERVER['DB_NAME'] = $targetDb;
$_SERVER['DB_DATABASE'] = $targetDb;

$evidenceRoot = sdaeResolvePath('/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence');
$runDir = $options['run_dir'] !== ''
    ? sdaeResolvePath($options['run_dir'])
    : $evidenceRoot . '/runs/' . strtolower($options['profile']) . '_' . strtolower($options['mode']);

$blueprintPath = $options['blueprint'] !== ''
    ? sdaeResolvePath($options['blueprint'])
    : (is_file($runDir . '/private/blueprint.json') ? $runDir . '/private/blueprint.json' : $runDir . '/blueprint.json');

if (!is_file($blueprintPath)) {
    fwrite(STDERR, "Blueprint file not found at: {$blueprintPath}\n");
    exit(1);
}

$artifactsManifestPath = $options['artifacts_manifest'] !== ''
    ? sdaeResolvePath($options['artifacts_manifest'])
    : dirname($blueprintPath) . '/artifacts_manifest.json';

$secretsPath = sdaeResolvePath($options['secrets']);
if (!is_file($secretsPath)) {
    $altSecrets = $evidenceRoot . '/private/secrets.json';
    if (is_file($altSecrets)) {
        $secretsPath = $altSecrets;
    } else {
        fwrite(STDERR, "Secrets file not found at: {$secretsPath}\n");
        exit(1);
    }
}

$blueprint = json_decode((string)file_get_contents($blueprintPath), true, 512, JSON_THROW_ON_ERROR);
$secrets = json_decode((string)file_get_contents($secretsPath), true, 512, JSON_THROW_ON_ERROR);
$artifactsManifest = is_file($artifactsManifestPath)
    ? json_decode((string)file_get_contents($artifactsManifestPath), true, 512, JSON_THROW_ON_ERROR)
    : [];

$mode = strtolower((string)($blueprint['meta']['mode'] ?? $options['mode'] ?? 'full_lifecycle'));
$profile = strtoupper((string)($blueprint['meta']['profile'] ?? $options['profile'] ?? 'LITE'));
$storagePrefix = (string)($blueprint['meta']['storage_prefix'] ?? ('sdae_' . strtolower($profile) . '_' . $mode));

$dbConfigPath = is_file('/var/www/src/config/db.php')
    ? '/var/www/src/config/db.php'
    : __DIR__ . '/../../../src/config/db.php';
require_once $dbConfigPath;

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();
$activeDb = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
if ($activeDb !== $targetDb) {
    $pdo->exec('USE `' . str_replace('`', '``', $targetDb) . '`');
}
if ((string)$pdo->query('SELECT DATABASE()')->fetchColumn() !== $targetDb) {
    fwrite(STDERR, "Failed to switch to target database {$targetDb}.\n");
    exit(79);
}

date_default_timezone_set('UTC');
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
$pdo->exec("SET time_zone = '+00:00'");
$pdo->exec("SET timestamp = 1791244800");

function sdaeNfc(?string $val): ?string
{
    if ($val === null) {
        return null;
    }
    if (class_exists('\Normalizer')) {
        $norm = \Normalizer::normalize($val, \Normalizer::FORM_C);
        if (is_string($norm)) {
            return $norm;
        }
    }
    return $val;
}

/**
 * Generates a deterministic < 480-char Executive Bento gradient monogram SVG data URI.
 */
function sdaeBuildAvatarSvgDataUri(string $fullName, string $role, int $userId): string
{
    $words = preg_split('/\s+/u', trim(sdaeNfc($fullName) ?? 'ST')) ?: ['S', 'T'];
    $first = mb_strtoupper(mb_substr($words[0] ?? 'S', 0, 1, 'UTF-8'), 'UTF-8');
    $last = mb_strtoupper(mb_substr($words[count($words) - 1] ?? 'T', 0, 1, 'UTF-8'), 'UTF-8');
    $initials = htmlspecialchars($first . $last, ENT_QUOTES, 'UTF-8');
    $colors = [
        'dean' => '#1e3a8a',
        'admin' => '#312e81',
        'secretary' => '#065f46',
        'it_admin' => '#334155',
        'lecturer' => '#0369a1',
        'enterprise' => '#047857',
        'student' => ['#2563eb', '#4f46e5', '#0284c7', '#0d9488', '#7c3aed'][$userId % 5],
    ];
    $bg = $colors[$role] ?? '#2563eb';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
         . '<rect width="64" height="64" rx="18" fill="' . $bg . '"/>'
         . '<text x="32" y="41" text-anchor="middle" fill="#fff" font-family="sans-serif" font-weight="700" font-size="22">'
         . $initials . '</text></svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * Insert helper with strict column validation and NFC string normalization.
 *
 * @param array<string, mixed> $row
 */
function sdaeInsert(PDO $pdo, string $table, array $row): int
{
    $maxLens = [
        'username' => 50,
        'full_name' => 100,
        'email' => 100,
        'phone' => 20,
        'department' => 100,
        'academic_rank' => 50,
        'class_name' => 50,
        'skill_name' => 100,
        'name' => 250,
        'full_name_vn' => 250,
        'tax_code' => 50,
        'website_url' => 250,
        'representative_name' => 250,
        'rep_position' => 250,
        'rep_phone' => 20,
        'title' => ($table === 'research_achievements') ? 490 : 250,
        'template_name' => 250,
        'setting_key' => 50,
        'room' => 100,
        'location' => 100,
        'council_name' => 250,
        'time_slot' => 50,
        'proof_file' => 250,
        'evidence_url' => 250,
    ];
    $cols = array_keys($row);
    $vals = [];
    foreach ($row as $k => $v) {
        if (!preg_match('/^[a-z0-9_]+$/iD', (string)$k)) {
            throw new RuntimeException("Invalid column name {$k} for table {$table}");
        }
        if (is_string($v)) {
            $v = sdaeNfc($v);
            if (isset($maxLens[$k]) && mb_strlen((string)$v, 'UTF-8') > $maxLens[$k]) {
                $v = mb_substr((string)$v, 0, $maxLens[$k], 'UTF-8');
            }
        }
        $vals[] = $v;
    }
    $colList = '`' . implode('`, `', $cols) . '`';
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $stmt = $pdo->prepare("INSERT INTO `{$table}` ({$colList}) VALUES ({$placeholders})");
    $stmt->execute($vals);
    return (int)$pdo->lastInsertId();
}

// Ensure clean state if re-running on the same scratch DB: delete in reverse topological order with FK checks ON
$existingUsers = (int)$pdo->query('SELECT COUNT(*) FROM `users`')->fetchColumn();
if ($existingUsers > 0) {
    $deleteOrder = [
        'tsa_records', 'security_vault_logs', 'plagiarism_scans', 'password_resets', 'mail_queue',
        'jobs', 'internship_placements', 'document_signatures', 'copyright_ledger', 'background_jobs',
        'ai_suggestions', 'code_fingerprints', 'academic_credentials', 'academic_assessment_records',
        'grade_appeals', 'reviews', 'grades', 'defense_council_members', 'defense_schedules',
        'council_assignments', 'defenses', 'submissions', 'weekly_reports', 'thesis_milestones',
        'enterprise_evaluations', 'enterprise_weekly_reports', 'exit_interviews', 'introduction_letters',
        'research_achievements', 'enterprise_internships', 'topic_applications', 'enterprise_reviews',
        'enterprise_topics', 'enterprise_memberships', 'topic_transfer_requests', 'topic_change_requests',
        'cancel_requests', 'registrations', 'topic_offerings', 'ai_feedbacks', 'topics',
        'council_members', 'defense_councils', 'councils', 'registration_rounds', 'preferences',
        'exception_requests', 'notifications', 'audit_logs', 'documents', 'document_templates',
        'announcements', 'system_settings', 'user_skills', 'skills', 'enterprises', 'users',
    ];
    foreach ($deleteOrder as $tbl) {
        $pdo->exec("DELETE FROM `{$tbl}`");
    }
}

// Reset AUTO_INCREMENT = 1 deterministically on all empty auto-increment tables
$aiTablesStmt = $pdo->query(
    "SELECT DISTINCT TABLE_NAME FROM information_schema.columns
     WHERE table_schema = DATABASE() AND EXTRA LIKE '%auto_increment%'
     ORDER BY TABLE_NAME"
);
foreach ($aiTablesStmt->fetchAll(PDO::FETCH_COLUMN) as $aiTable) {
    $pdo->exec("ALTER TABLE `{$aiTable}` AUTO_INCREMENT = 1");
}

$passwordBcrypt = (string)($secrets['password_bcrypt'] ?? password_hash((string)($secrets['demo_password'] ?? 'SmartThesis@2026!'), PASSWORD_BCRYPT));
$avatarsMap = (array)($artifactsManifest['avatars_svg_data_uri'] ?? []);
$seededCounts = [];

$pdo->beginTransaction();
try {
    // -------------------------------------------------------------------------
    // 1. LEVEL 0: `skills` (>= 20 in LITE, >= 30 in STANDARD/FULL)
    // -------------------------------------------------------------------------
    $defaultSkills = [
        'PHP 8.2', 'MySQL 8.0', 'Python 3.12', 'JavaScript ES2024', 'TypeScript',
        'Tailwind CSS', 'React.js', 'Vue.js', 'Node.js', 'Docker & Containerization',
        'Clean Architecture', 'Domain-Driven Design', 'RESTful API Design', 'GraphQL',
        'Machine Learning', 'Natural Language Processing', 'Computer Vision', 'Qdrant Vector DB',
        'Data Warehousing & ETL', 'Apache Kafka', 'Redis Caching', 'Linux System Administration',
        'Network Security & RBAC', 'OWASP Web Security', 'Cryptography & PKI Ed25519',
        'IoT & Edge Telemetry', 'MQTT Protocol', 'Automated QA & Playwright', 'Git & CI/CD',
        'Microservices Architecture', 'Database Indexing & Query Tuning', 'Business Intelligence',
    ];
    $bpSkills = (array)($blueprint['skills'] ?? []);
    $skillNameById = [];
    $skillIdByName = [];
    $nextSkillId = 1;

    foreach ($bpSkills as $sk) {
        $sid = isset($sk['id']) ? (int)$sk['id'] : $nextSkillId;
        $sname = trim((string)($sk['skill_name'] ?? $sk['name'] ?? ''));
        if ($sname === '' || isset($skillIdByName[$sname])) {
            continue;
        }
        sdaeInsert($pdo, 'skills', ['id' => $sid, 'skill_name' => $sname]);
        $skillNameById[$sid] = $sname;
        $skillIdByName[$sname] = $sid;
        $nextSkillId = max($nextSkillId, $sid + 1);
    }
    foreach ($defaultSkills as $dname) {
        if (count($skillNameById) >= 32) {
            break;
        }
        if (!isset($skillIdByName[$dname])) {
            $sid = $nextSkillId++;
            sdaeInsert($pdo, 'skills', ['id' => $sid, 'skill_name' => $dname]);
            $skillNameById[$sid] = $dname;
            $skillIdByName[$dname] = $sid;
        }
    }
    $seededCounts['skills'] = count($skillNameById);
    $allSkillIds = array_keys($skillNameById);

    // -------------------------------------------------------------------------
    // 2. LEVEL 0: `users` & LEVEL 1: `user_skills`
    // -------------------------------------------------------------------------
    $bpUsers = (array)($blueprint['users'] ?? []);
    $adminId = 1;
    $deanId = 2;
    $secretaryId = 3;
    $lecturerIds = [];
    $studentIds = [];
    $optinStudentIds = [];
    $userSkillsCount = 0;

    // Identify students assigned to B2B enterprise internships so their GPA >= 2.5 and conduct_points >= 70 (B2B-ELIGIBILITY)
    $b2bStudentIds = [];
    foreach ((array)($blueprint['registrations'] ?? []) as $regPlan) {
        if (($regPlan['type'] ?? '') === 'internship' || !empty($regPlan['enterprise_internship'])) {
            $b2bStudentIds[(int)($regPlan['student_id'] ?? 0)] = true;
        }
    }

    foreach ($bpUsers as $idx => $u) {
        $uid = isset($u['id']) ? (int)$u['id'] : ($idx + 1);
        $role = strtolower((string)($u['role'] ?? 'student'));
        $username = trim((string)($u['username'] ?? ('user_' . $uid)));
        $fullName = trim((string)($u['full_name'] ?? ('Người dùng ' . $uid)));
        $email = trim((string)($u['email'] ?? (strtolower($username) . '@example.test')));
        if (!str_ends_with($email, '@example.test')) {
            $email = preg_replace('/@.*$/', '', $email) . '@example.test';
        }

        if ($role === 'admin' && $adminId === 1) {
            $adminId = $uid;
        } elseif ($role === 'dean') {
            $deanId = $uid;
        } elseif ($role === 'secretary') {
            $secretaryId = $uid;
        } elseif ($role === 'lecturer') {
            $lecturerIds[] = $uid;
        } elseif ($role === 'student') {
            $studentIds[] = $uid;
        }

        $skillsList = (array)($u['skills_list'] ?? []);
        if (!$skillsList && !empty($u['skills']) && is_string($u['skills'])) {
            $skillsList = array_values(array_filter(array_map('trim', explode(';', $u['skills']))));
        }
        if (!$skillsList && in_array($role, ['student', 'lecturer'], true)) {
            $s1 = $skillNameById[$allSkillIds[$uid % count($allSkillIds)]];
            $s2 = $skillNameById[$allSkillIds[($uid + 3) % count($allSkillIds)]];
            $s3 = $skillNameById[$allSkillIds[($uid + 7) % count($allSkillIds)]];
            $skillsList = [$s1, $s2, $s3];
        }
        $skillsText = $skillsList ? implode('; ', $skillsList) : null;

        // Anti-Fake-Zero: preserve NULL GPA for K2025 freshmen unless they are in B2B internship
        $rawGpa = array_key_exists('gpa', $u) ? $u['gpa'] : ($role === 'student' ? 3.10 : null);
        $isFreshmanNullGpa = ($role === 'student' && $rawGpa === null && !isset($b2bStudentIds[$uid]));
        $gpa = null;
        if ($role === 'student' && !$isFreshmanNullGpa) {
            $gpaVal = $rawGpa !== null ? (float)$rawGpa : 3.05;
            if (isset($b2bStudentIds[$uid]) && $gpaVal < 2.50) {
                $gpaVal = 2.65;
            }
            $gpa = round(max(0.0, min(4.0, $gpaVal)), 2);
        }

        $conductPoints = isset($u['conduct_points']) ? (int)$u['conduct_points'] : ($role === 'student' ? 82 : 0);
        $trainingPoints = isset($u['training_points']) ? (int)$u['training_points'] : ($role === 'student' ? 82 : 0);
        if (isset($b2bStudentIds[$uid])) {
            $conductPoints = max(72, $conductPoints);
            $trainingPoints = max(72, $trainingPoints);
        }

        $avatarUri = (string)($avatarsMap[(string)$uid] ?? $avatarsMap[$username] ?? sdaeBuildAvatarSvgDataUri($fullName, $role, $uid));
        if (strlen($avatarUri) > 512) {
            $avatarUri = sdaeBuildAvatarSvgDataUri($fullName, $role, $uid);
        }

        $maxQuota = $role === 'lecturer'
            ? max(30, (int)($u['max_students_quota'] ?? 30))
            : (int)($u['max_students_quota'] ?? 10);

        $isActive = isset($u['is_active']) ? (int)(bool)$u['is_active'] : 1;
        $accountStatus = (string)($u['account_status'] ?? 'active');
        if (!in_array($accountStatus, ['active', 'suspended', 'graduated', 'retired'], true)) {
            $accountStatus = 'active';
        }

        sdaeInsert($pdo, 'users', [
            'id' => $uid,
            'username' => $username,
            'password' => $passwordBcrypt,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => isset($u['phone']) ? (string)$u['phone'] : sprintf('09%08d', $uid),
            'role' => $role,
            'department' => isset($u['department']) ? (string)$u['department'] : 'Công nghệ thông tin',
            'academic_rank' => isset($u['academic_rank']) ? (string)$u['academic_rank'] : ($role === 'lecturer' ? 'ThS.' : null),
            'expertise' => isset($u['expertise']) ? (string)$u['expertise'] : $skillsText,
            'skills' => $skillsText,
            'expertise_vector' => null,
            'class_name' => isset($u['class_name']) ? (string)$u['class_name'] : null,
            'credits_accumulated' => isset($u['credits_accumulated']) ? (int)$u['credits_accumulated'] : ($role === 'student' ? 135 : 0),
            'gpa' => $gpa,
            'thesis_eligible' => isset($u['thesis_eligible']) ? (int)(bool)$u['thesis_eligible'] : ($role === 'student' && !$isFreshmanNullGpa ? 1 : 0),
            'is_active' => $isActive,
            'account_status' => $accountStatus,
            'last_login_at' => '2026-10-05 08:30:00',
            'total_credits_required' => isset($u['total_credits_required']) ? (int)$u['total_credits_required'] : 150,
            'created_at' => (string)($u['created_at'] ?? '2024-08-15 08:00:00'),
            'google_id' => null,
            'avatar_url' => $avatarUri,
            'deleted_at' => null,
            'is_deleted' => 0,
            'max_students_quota' => $maxQuota,
            'conduct_points' => $conductPoints,
            'capability_vector' => null,
            'training_points' => $trainingPoints,
        ]);

        if (!empty($u['optin_candidate']) && $role === 'student') {
            $optinStudentIds[] = $uid;
        }

        // Populate `user_skills`
        $assignedSkillIds = [];
        foreach ($skillsList as $sName) {
            if (isset($skillIdByName[$sName])) {
                $assignedSkillIds[$skillIdByName[$sName]] = true;
            }
        }
        if (in_array($role, ['student', 'lecturer'], true)) {
            while (count($assignedSkillIds) < 2 && count($allSkillIds) >= 2) {
                $fallbackSid = $allSkillIds[(($uid * 3) + count($assignedSkillIds)) % count($allSkillIds)];
                $assignedSkillIds[$fallbackSid] = true;
            }
        }
        foreach (array_keys($assignedSkillIds) as $sid) {
            sdaeInsert($pdo, 'user_skills', [
                'user_id' => $uid,
                'skill_id' => (int)$sid,
            ]);
            $userSkillsCount++;
        }
    }
    $seededCounts['users'] = count($bpUsers);
    $seededCounts['user_skills'] = $userSkillsCount;

    // -------------------------------------------------------------------------
    // 3. LEVEL 0: `enterprises` & LEVEL 1: `enterprise_topics`, `enterprise_reviews`
    // -------------------------------------------------------------------------
    $bpEnterprises = (array)($blueprint['enterprises'] ?? []);
    $enterpriseIds = [];
    foreach ($bpEnterprises as $idx => $ent) {
        $eid = isset($ent['id']) ? (int)$ent['id'] : ($idx + 1);
        $ename = trim((string)($ent['name'] ?? ('Công ty Công nghệ ĐBSCL ' . $eid)));
        $email = trim((string)($ent['email'] ?? ('dn' . sprintf('%04d', $eid) . '@example.test')));
        if (!str_ends_with($email, '@example.test')) {
            $email = preg_replace('/@.*$/', '', $email) . '@example.test';
        }
        sdaeInsert($pdo, 'enterprises', [
            'id' => $eid,
            'name' => $ename,
            'full_name_vn' => (string)($ent['full_name_vn'] ?? $ename),
            'tax_code' => (string)($ent['tax_code'] ?? sprintf('LOCAL-DN-%04d', $eid)),
            'website_url' => (string)($ent['website'] ?? $ent['website_url'] ?? ('https://dn' . sprintf('%04d', $eid) . '.example.test')),
            'email' => $email,
            'representative_name' => (string)($ent['representative_name'] ?? 'Nguyễn Minh Quân'),
            'rep_position' => (string)($ent['representative_position'] ?? $ent['rep_position'] ?? 'Giám đốc Kỹ thuật'),
            'rep_phone' => (string)($ent['phone'] ?? $ent['rep_phone'] ?? sprintf('029238%04d', $eid)),
            'address' => (string)($ent['address'] ?? 'Khu Công nghệ Phần mềm, Quận Ninh Kiều, TP. Cần Thơ'),
            'status' => (string)($ent['status'] ?? 'active'),
            'max_letters' => (int)($ent['max_letters'] ?? 30),
            'created_at' => (string)($ent['created_at'] ?? '2025-06-01 08:00:00'),
            'trust_score' => (float)($ent['trust_score'] ?? 4.80),
            'is_verified' => isset($ent['is_verified']) ? (int)(bool)$ent['is_verified'] : 1,
            'license_path' => null,
            'seal_image_path' => null,
        ]);
        $enterpriseIds[] = $eid;
    }
    $seededCounts['enterprises'] = count($enterpriseIds);

    $bpEntTopics = (array)($blueprint['enterprise_topics'] ?? []);
    $entTopicIds = [];
    foreach ($bpEntTopics as $idx => $et) {
        $etId = isset($et['id']) ? (int)$et['id'] : ($idx + 1);
        $entId = isset($et['enterprise_id']) ? (int)$et['enterprise_id'] : $enterpriseIds[$idx % max(1, count($enterpriseIds))];
        $reqs = is_array($et['requirements'] ?? null)
            ? implode('; ', $et['requirements'])
            : (string)($et['skill_requirements'] ?? $et['requirements'] ?? 'PHP 8.2; MySQL 8.0; Docker');
        sdaeInsert($pdo, 'enterprise_topics', [
            'id' => $etId,
            'enterprise_id' => $entId,
            'title' => (string)($et['title'] ?? ('Đề tài thực tập doanh nghiệp #' . $etId)),
            'description' => (string)($et['description'] ?? 'Chương trình thực tập kỹ sư phần mềm và chuyển đổi số tại doanh nghiệp đối tác.'),
            'skill_requirements' => $reqs,
            'budget_sponsored' => (float)($et['budget_sponsored'] ?? 5000000.00),
            'status' => (string)($et['status'] ?? 'active'),
            'created_at' => (string)($et['created_at'] ?? '2026-06-01 08:00:00'),
            'skills_vector' => null,
            'audit_status' => (string)($et['audit_status'] ?? 'approved'),
            'audit_comment' => (string)($et['audit_comment'] ?? 'Hội đồng Khoa CNTT đã thẩm định nội dung và đề cương thực tập.'),
            'commitment_hash' => hash('sha256', 'ent_topic_commitment_' . $etId),
        ]);
        $entTopicIds[] = $etId;
    }
    $seededCounts['enterprise_topics'] = count($entTopicIds);

    $bpEntReviews = (array)($blueprint['enterprise_reviews'] ?? $blueprint['requests_and_events']['enterprise_reviews'] ?? []);
    $entReviewCount = 0;
    $allowedEntReasons = ['NOT_MATCH_MAJOR', 'TOXIC_ENVIRONMENT', 'PERSONAL', 'GOOD_EXPERIENCE'];
    if ($bpEntReviews) {
        foreach ($bpEntReviews as $idx => $rv) {
            $rType = (string)($rv['reason_type'] ?? 'GOOD_EXPERIENCE');
            if (!in_array($rType, $allowedEntReasons, true)) {
                $rType = 'GOOD_EXPERIENCE';
            }
            sdaeInsert($pdo, 'enterprise_reviews', [
                'id' => isset($rv['id']) ? (int)$rv['id'] : ($idx + 1),
                'enterprise_id' => (int)($rv['enterprise_id'] ?? $enterpriseIds[$idx % count($enterpriseIds)]),
                'rating' => (int)($rv['rating'] ?? 5),
                'reason_type' => $rType,
                'comment' => (string)($rv['comment'] ?? 'Môi trường thực tập chuyên nghiệp, mentor hướng dẫn sát sao theo quy trình Agile/Scrum.'),
                'created_at' => (string)($rv['created_at'] ?? '2026-09-15 09:00:00'),
            ]);
            $entReviewCount++;
        }
    } else {
        $reasons = ['GOOD_EXPERIENCE', 'GOOD_EXPERIENCE', 'PERSONAL', 'NOT_MATCH_MAJOR'];
        foreach (array_slice($enterpriseIds, 0, min(8, count($enterpriseIds))) as $idx => $eid) {
            sdaeInsert($pdo, 'enterprise_reviews', [
                'id' => $idx + 1,
                'enterprise_id' => $eid,
                'rating' => $idx === 3 ? 3 : 5,
                'reason_type' => $reasons[$idx % count($reasons)],
                'comment' => 'Đánh giá môi trường thực tập doanh nghiệp học kỳ 2025-2026 tại đơn vị đối tác Khoa CNTT CTUT.',
                'created_at' => '2026-09-15 09:00:00',
            ]);
            $entReviewCount++;
        }
    }
    $seededCounts['enterprise_reviews'] = $entReviewCount;

    // -------------------------------------------------------------------------
    // 4. LEVEL 1: `system_settings`
    // -------------------------------------------------------------------------
    $baseSettings = [
        'thesis_min_gpa' => '2.20',
        'internship_min_gpa' => '2.20',
        'min_conduct_points' => '65',
        'current_semester' => 'HK1',
        'current_academic_year' => '2026-2027',
        'grading_policy_version' => 'QD-369-CTUT-2026',
        'max_weekly_reports' => '15',
        'faculty_name' => 'Khoa Công nghệ Thông tin - Trường Đại học Kỹ thuật - Công nghệ Cần Thơ',
    ];
    $settingsCount = 0;
    foreach ($baseSettings as $sKey => $sVal) {
        sdaeInsert($pdo, 'system_settings', [
            'setting_key' => $sKey,
            'setting_value' => $sVal,
            'updated_by' => $adminId,
        ]);
        $settingsCount++;
    }
    // Configure generous slot capacity for every enterprise topic so SqlEnterpriseInternshipWorkflow::apply/decide/confirm succeeds
    foreach ($entTopicIds as $etId) {
        sdaeInsert($pdo, 'system_settings', [
            'setting_key' => 'ent_topic_max_slots_' . $etId,
            'setting_value' => '50',
            'updated_by' => $adminId,
        ]);
        $settingsCount++;
    }
    if (!$optinStudentIds && $studentIds) {
        $optinStudentIds = array_slice($studentIds, 0, min(15, count($studentIds)));
    }
    foreach (array_slice($optinStudentIds, 0, 25) as $stuId) {
        sdaeInsert($pdo, 'system_settings', [
            'setting_key' => 'optin_candidate_' . $stuId,
            'setting_value' => '1',
            'updated_by' => $adminId,
        ]);
        $settingsCount++;
    }
    $seededCounts['system_settings'] = $settingsCount;

    // -------------------------------------------------------------------------
    // 5. LEVEL 1 & 2: `document_templates` & `documents`
    // -------------------------------------------------------------------------
    $templates = [
        [
            'id' => 1,
            'template_name' => 'BM 2.1 - Đề cương Khóa luận / Đồ án Tốt nghiệp (QĐ-369/CTUT)',
            'html_content' => '<h1>TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</h1><h2>KHOA CÔNG NGHỆ THÔNG TIN</h2><h3>ĐỀ CƯƠNG KHÓA LUẬN TỐT NGHIỆP (BM 2.1)</h3><p>Mục tiêu, phạm vi, kiến trúc hệ thống và kế hoạch thực hiện 15 tuần.</p>',
        ],
        [
            'id' => 2,
            'template_name' => 'BM 2.2 - Nhật ký & Báo cáo Tiến độ Hướng dẫn Hàng tuần (QĐ-369/CTUT)',
            'html_content' => '<h1>KHOA CÔNG NGHỆ THÔNG TIN - CTUT</h1><h3>SỔ NHẬT KÝ HƯỚNG DẪN ĐỒ ÁN / KHÓA LUẬN (BM 2.2)</h3><p>Ghi nhận nội dung nghiên cứu lý thuyết, kết quả thực nghiệm sản phẩm và nhận xét của GVHD.</p>',
        ],
        [
            'id' => 3,
            'template_name' => 'BM 2.3 - Phiếu Đánh giá của Giảng viên Hướng dẫn (TP1 & TP2)',
            'html_content' => '<h1>KHOA CÔNG NGHỆ THÔNG TIN - CTUT</h1><h3>PHIẾU ĐÁNH GIÁ CỦA GIẢNG VIÊN HƯỚNG DẪN (BM 2.3)</h3><p>Đánh giá thái độ chuyên cần (TP1), năng lực nghiên cứu (TP2) và chất lượng quyển báo cáo.</p>',
        ],
        [
            'id' => 4,
            'template_name' => 'BM 2.4 - Phiếu Chấm điểm của Thành viên Hội đồng & Phản biện (TP4)',
            'html_content' => '<h1>KHOA CÔNG NGHỆ THÔNG TIN - CTUT</h1><h3>PHIẾU CHẤM ĐIỂM HỘI ĐỒNG BẢO VỆ KHÓA LUẬN (BM 2.4)</h3><p>Chấm điểm theo Rubric chuẩn đầu ra ngành CNTT, KTPM, HTTT, KHMT, MMT.</p>',
        ],
        [
            'id' => 5,
            'template_name' => 'BM 2.5 - Biên bản Họp Hội đồng Đánh giá Khóa luận Tốt nghiệp',
            'html_content' => '<h1>KHOA CÔNG NGHỆ THÔNG TIN - CTUT</h1><h3>BIÊN BẢN HỌP HỘI ĐỒNG BẢO VỆ KHÓA LUẬN TỐT NGHIỆP (BM 2.5)</h3><p>Tổng hợp kết quả bỏ phiếu, câu hỏi phản biện và kết luận của Chủ tịch Hội đồng.</p>',
        ],
        [
            'id' => 6,
            'template_name' => 'BM 2.6a - Giấy Giới thiệu & Phiếu Đánh giá Thực tập Doanh nghiệp',
            'html_content' => '<h1>KHOA CÔNG NGHỆ THÔNG TIN - CTUT</h1><h3>PHIẾU TIẾP NHẬN & ĐÁNH GIÁ THỰC TẬP TỐT NGHIỆP (BM 2.6a)</h3><p>Đánh giá 13 tiêu chí thực tập doanh nghiệp và xác nhận hoàn thành đợt thực tập.</p>',
        ],
    ];
    foreach ($templates as $tpl) {
        sdaeInsert($pdo, 'document_templates', [
            'id' => $tpl['id'],
            'template_name' => $tpl['template_name'],
            'html_content' => $tpl['html_content'],
            'created_at' => '2025-08-01 08:00:00',
            'created_by' => $adminId,
        ]);
    }
    $seededCounts['document_templates'] = count($templates);

    $docs = [
        [
            'id' => 1,
            'title' => 'Quyết định 369/QĐ-ĐHKTCN ban hành Quy chế Khóa luận và Thực tập Tốt nghiệp Khoa CNTT',
            'content' => json_encode(['doc_code' => '369/QD-CTUT', 'year' => '2025-2026', 'issuer' => 'Khoa CNTT - CTUT'], JSON_UNESCAPED_UNICODE),
            'html_content' => '<h2>QUYẾT ĐỊNH 369/QĐ-ĐHKTCN</h2><p>Quy định chuẩn đánh giá TP1, TP2, TP3, TP4 và quy trình bảo vệ khóa luận tốt nghiệp.</p>',
            'status' => 'completed',
            'template_id' => 1,
        ],
        [
            'id' => 2,
            'title' => 'Kế hoạch Triển khai Đợt Khóa luận & Thực tập Doanh nghiệp Học kỳ 1 Năm học 2026-2027',
            'content' => json_encode(['doc_code' => 'KH-HK1-2026', 'round' => 'HK1 2026-2027', 'issuer' => 'Ban Chủ nhiệm Khoa CNTT'], JSON_UNESCAPED_UNICODE),
            'html_content' => '<h2>KẾ HOẠCH HỌC VỤ HK1 2026-2027</h2><p>Lịch đăng ký đề tài, nộp đề cương BM 2.1, báo cáo tiến độ 15 tuần và hội đồng bảo vệ.</p>',
            'status' => 'finalized',
            'template_id' => 2,
        ],
        [
            'id' => 3,
            'title' => 'Hướng dẫn Chuẩn Liêm chính Học thuật & Quét Vân tay Mã nguồn Winnowing',
            'content' => json_encode(['doc_code' => 'HD-LIEMCHINH-2026', 'method' => 'AST_WINNOWING_K5_W4'], JSON_UNESCAPED_UNICODE),
            'html_content' => '<h2>HƯỚNG DẪN LIÊM CHÍNH HỌC THUẬT</h2><p>Quy định nộp gói mã nguồn .ZIP và báo cáo toàn văn PDF chuẩn Unicode NFC.</p>',
            'status' => 'draft',
            'template_id' => 5,
        ],
    ];
    foreach ($docs as $doc) {
        sdaeInsert($pdo, 'documents', [
            'id' => $doc['id'],
            'title' => $doc['title'],
            'content' => $doc['content'],
            'html_content' => $doc['html_content'],
            'status' => $doc['status'],
            'created_at' => '2026-08-15 08:00:00',
            'updated_at' => '2026-08-15 08:00:00',
            'template_id' => $doc['template_id'],
            'created_by' => $deanId,
        ]);
    }
    $seededCounts['documents'] = count($docs);

    // -------------------------------------------------------------------------
    // 6. LEVEL 1: `announcements`
    // -------------------------------------------------------------------------
    $bpAnnouncements = (array)($blueprint['requests_and_events']['announcements'] ?? $blueprint['announcements'] ?? []);
    if (!$bpAnnouncements) {
        $bpAnnouncements = [
            [
                'id' => 1,
                'title' => 'Thông báo mở đợt đăng ký Khóa luận & Thực tập Doanh nghiệp HK1 năm học 2026-2027',
                'content' => 'Ban Chủ nhiệm Khoa Công nghệ Thông tin (CTUT) thông báo lịch đăng ký đề tài khóa luận tốt nghiệp và thực tập doanh nghiệp cho sinh viên các khóa K2022, K2023 đủ điều kiện tích lũy tín chỉ.',
                'created_at' => '2026-08-15 08:00:00',
            ],
            [
                'id' => 2,
                'title' => 'Hướng dẫn nộp Đề cương (BM 2.1) và Báo cáo tiến độ tuần cột mốc (Tuần 1, 4, 8, 12, 15)',
                'content' => 'Sinh viên đã được GVHD phê duyệt đề tài thực hiện nộp tệp PDF đề cương nghiên cứu và cập nhật sổ nhật ký tiến độ hàng tuần đúng thời hạn quy định trên hệ thống Smart-Thesis.',
                'created_at' => '2026-09-01 08:00:00',
            ],
            [
                'id' => 3,
                'title' => 'Lịch họp Hội đồng Bảo vệ Khóa luận Tốt nghiệp và Xác thực Chứng chỉ Số Ed25519',
                'content' => 'Giáo vụ Khoa công bố danh sách phân công Hội đồng bảo vệ, lịch nộp quyển báo cáo cuối kỳ kèm gói mã nguồn .ZIP và quy trình cấp chứng chỉ học thuật số trên Hồ sơ điện tử (e-Profile).',
                'created_at' => '2026-09-25 08:00:00',
            ],
        ];
    }
    foreach ($bpAnnouncements as $idx => $ann) {
        sdaeInsert($pdo, 'announcements', [
            'id' => isset($ann['id']) ? (int)$ann['id'] : ($idx + 1),
            'title' => (string)$ann['title'],
            'content' => (string)$ann['content'],
            'created_at' => (string)($ann['created_at'] ?? '2026-09-01 08:00:00'),
            'deleted_at' => null,
            'created_by' => $deanId,
        ]);
    }
    $seededCounts['announcements'] = count($bpAnnouncements);

    // -------------------------------------------------------------------------
    // 7. LEVEL 1: `councils`, `defense_councils`, `council_members`
    // -------------------------------------------------------------------------
    $bpCouncils = (array)($blueprint['councils'] ?? []);
    if (!$bpCouncils && count($lecturerIds) >= 3) {
        for ($cIdx = 1; $cIdx <= 4; $cIdx++) {
            $bpCouncils[] = [
                'id' => $cIdx,
                'name' => sprintf('Hội đồng Bảo vệ Khóa luận CNTT - Tiểu ban %02d', $cIdx),
                'round_id' => ($cIdx <= 2) ? 1 : 2,
                'defense_date' => '2026-09-28',
                'location' => sprintf('Phòng Hội thảo CNTT-P20%d (Khu II CTUT)', $cIdx),
                'members' => [
                    'chair_id' => $lecturerIds[($cIdx - 1) % count($lecturerIds)],
                    'secretary_id' => $lecturerIds[$cIdx % count($lecturerIds)],
                    'reviewer_id' => $lecturerIds[($cIdx + 1) % count($lecturerIds)],
                ],
            ];
        }
    }
    $councilMemberId = 1;
    foreach ($bpCouncils as $idx => $c) {
        $cid = isset($c['id']) ? (int)$c['id'] : ($idx + 1);
        $cname = (string)($c['name'] ?? $c['council_name'] ?? ('Hội đồng Bảo vệ Tiểu ban ' . $cid));
        $defDate = substr((string)($c['defense_date'] ?? '2026-09-28'), 0, 10);
        $room = (string)($c['room'] ?? $c['location'] ?? ('Phòng CNTT-20' . (($cid % 6) + 1)));
        $session = (string)($c['session'] ?? (($cid % 2 === 1) ? 'morning' : 'afternoon'));
        if (!in_array($session, ['morning', 'afternoon'], true)) {
            $session = 'morning';
        }

        sdaeInsert($pdo, 'councils', [
            'id' => $cid,
            'name' => $cname,
            'room' => $room,
            'defense_date' => $defDate,
            'session' => $session,
            'location' => $room,
            'status' => 'scheduled',
            'created_at' => '2026-09-10 08:00:00',
        ]);

        // round_id is set to NULL initially and updated in tier_b_workflows.php once registration_rounds exist
        sdaeInsert($pdo, 'defense_councils', [
            'id' => $cid,
            'council_name' => $cname,
            'program_type' => 'standard',
            'defense_date' => $defDate,
            'session' => $session,
            'time_slot' => $session === 'morning' ? '07:30-11:30' : '13:30-17:30',
            'room' => $room,
            'status' => 'scheduled',
            'created_at' => '2026-09-10 08:00:00',
            'round_id' => null,
        ]);

        $members = (array)($c['members'] ?? []);
        $chairId = (int)($members['chair_id'] ?? $members[0]['lecturer_id'] ?? $lecturerIds[0]);
        $secId = (int)($members['secretary_id'] ?? $members[1]['lecturer_id'] ?? $lecturerIds[min(1, count($lecturerIds) - 1)]);
        $revId = (int)($members['reviewer_id'] ?? $members[2]['lecturer_id'] ?? $lecturerIds[min(2, count($lecturerIds) - 1)]);

        $rolePairs = [
            [$chairId, 'Chủ tịch', 'president'],
            [$secId, 'Thư ký', 'secretary'],
            [$revId, 'Thành viên', 'member'],
        ];
        foreach ($rolePairs as [$lid, $vnRole, $enRole]) {
            sdaeInsert($pdo, 'council_members', [
                'id' => $councilMemberId++,
                'council_id' => $cid,
                'lecturer_id' => $lid,
                'role' => $vnRole,
                'role_in_council' => $enRole,
            ]);
        }
    }
    $seededCounts['councils'] = count($bpCouncils);
    $seededCounts['defense_councils'] = count($bpCouncils);
    $seededCounts['council_members'] = $councilMemberId - 1;

    // -------------------------------------------------------------------------
    // 8. LEVEL 1: `preferences`, `exception_requests`, `research_achievements`
    // -------------------------------------------------------------------------
    // Find available supporting PDFs (`PDF-TYPE-05`) from blueprint['pdf_jobs']
    $supportingPdfs = [];
    $anyPdfs = [];
    foreach ((array)($blueprint['pdf_jobs'] ?? []) as $pjob) {
        if (!empty($pjob['rel_path'])) {
            $anyPdfs[] = ltrim((string)$pjob['rel_path'], '/');
            if (($pjob['pdf_type'] ?? '') === 'PDF-TYPE-05') {
                $supportingPdfs[] = ltrim((string)$pjob['rel_path'], '/');
            }
        }
    }
    if (!$supportingPdfs) {
        $supportingPdfs = $anyPdfs;
    }
    $fallbackProofPdf = $supportingPdfs[0] ?? ($storagePrefix . '/supporting/minh_chung_001.pdf');

    $bpPrefs = (array)($blueprint['requests_and_events']['preferences'] ?? $blueprint['preferences'] ?? []);
    if (!$bpPrefs && $studentIds && $lecturerIds) {
        foreach (array_slice($studentIds, 0, min(12, count($studentIds))) as $idx => $sid) {
            $bpPrefs[] = [
                'id' => $idx + 1,
                'user_id' => $sid,
                'target_id' => $lecturerIds[$idx % count($lecturerIds)],
                'preference_type' => 'student_to_topic',
                'priority' => ($idx % 3) + 1,
                'created_at' => '2026-08-20 09:00:00',
            ];
        }
    }
    foreach ($bpPrefs as $idx => $pr) {
        $prefType = (string)($pr['preference_type'] ?? 'student_to_topic');
        if (!in_array($prefType, ['student_to_topic', 'lecturer_to_student'], true)) {
            $prefType = 'student_to_topic';
        }
        sdaeInsert($pdo, 'preferences', [
            'id' => isset($pr['id']) ? (int)$pr['id'] : ($idx + 1),
            'user_id' => (int)($pr['user_id'] ?? $studentIds[$idx % count($studentIds)]),
            'target_id' => (int)($pr['target_id'] ?? 1),
            'preference_type' => $prefType,
            'priority' => max(1, min(5, (int)($pr['priority'] ?? 1))),
            'created_at' => (string)($pr['created_at'] ?? '2026-08-20 09:00:00'),
        ]);
    }
    $seededCounts['preferences'] = count($bpPrefs);

    $bpExceptions = (array)($blueprint['requests_and_events']['exception_requests'] ?? $blueprint['exception_requests'] ?? []);
    if (!$bpExceptions && $studentIds) {
        $excStatuses = ['pending', 'approved', 'rejected'];
        foreach (array_slice($studentIds, 0, min(6, count($studentIds))) as $idx => $sid) {
            $bpExceptions[] = [
                'id' => $idx + 1,
                'student_id' => $sid,
                'reason' => 'Đơn xin xét đặc cách đăng ký học phần Khóa luận tốt nghiệp song song học phần tự chọn cuối khóa.',
                'proof_file' => $supportingPdfs[$idx % max(1, count($supportingPdfs))] ?? $fallbackProofPdf,
                'status' => $excStatuses[$idx % count($excStatuses)],
                'created_at' => '2026-08-22 10:00:00',
            ];
        }
    }
    foreach ($bpExceptions as $idx => $ex) {
        $exStatus = (string)($ex['status'] ?? 'pending');
        if (!in_array($exStatus, ['pending', 'approved', 'rejected'], true)) {
            $exStatus = 'pending';
        }
        sdaeInsert($pdo, 'exception_requests', [
            'id' => isset($ex['id']) ? (int)$ex['id'] : ($idx + 1),
            'student_id' => (int)($ex['student_id'] ?? $studentIds[$idx % count($studentIds)]),
            'reason' => (string)($ex['reason'] ?? 'Đơn xin xét đặc cách điều kiện tín chỉ thực hiện đồ án/khóa luận.'),
            'proof_file' => (string)($ex['proof_file'] ?? $ex['pdf_rel_path'] ?? ($supportingPdfs[$idx % max(1, count($supportingPdfs))] ?? $fallbackProofPdf)),
            'status' => $exStatus,
            'created_at' => (string)($ex['created_at'] ?? '2026-08-22 10:00:00'),
        ]);
    }
    $seededCounts['exception_requests'] = count($bpExceptions);

    $bpResearch = (array)($blueprint['research_achievements'] ?? []);
    if (!$bpResearch && $studentIds) {
        $resStatuses = ['approved', 'approved', 'pending', 'rejected'];
        foreach (array_slice($studentIds, 0, min(8, count($studentIds))) as $idx => $sid) {
            $bpResearch[] = [
                'id' => $idx + 1,
                'student_id' => $sid,
                'type_id' => ($idx % 3) + 1,
                'title' => sprintf('Công bố nghiên cứu khoa học sinh viên CTUT #%02d về ứng dụng AI và Hệ thống thông tin', $idx + 1),
                'pdf_rel_path' => $supportingPdfs[$idx % max(1, count($supportingPdfs))] ?? $fallbackProofPdf,
                'points' => 8.50,
                'status' => $resStatuses[$idx % count($resStatuses)],
                'created_at' => '2026-05-15 09:00:00',
            ];
        }
    }
    $studentIdSet = array_flip($studentIds);
    foreach ($bpResearch as $idx => $ra) {
        $raStudentId = (int)($ra['student_id'] ?? $ra['user_id'] ?? $studentIds[$idx % count($studentIds)]);
        if (!isset($studentIdSet[$raStudentId])) {
            $raStudentId = $studentIds[$idx % count($studentIds)];
        }
        $raStatus = (string)($ra['status'] ?? 'approved');
        if (!in_array($raStatus, ['pending', 'approved', 'rejected'], true)) {
            $raStatus = 'approved';
        }
        sdaeInsert($pdo, 'research_achievements', [
            'id' => isset($ra['id']) ? (int)$ra['id'] : ($idx + 1),
            'student_id' => $raStudentId,
            'registration_id' => null, // bound to registration_id in tier_b_workflows.php after registrations exist
            'internship_id' => null,
            'type_id' => (int)($ra['type_id'] ?? (($idx % 3) + 1)),
            'title' => (string)($ra['title'] ?? ('Công trình Nghiên cứu Khoa học Sinh viên CTUT #' . ($idx + 1))),
            'evidence_url' => (string)($ra['evidence_url'] ?? $ra['pdf_rel_path'] ?? ($supportingPdfs[$idx % max(1, count($supportingPdfs))] ?? $fallbackProofPdf)),
            'points' => (float)($ra['points'] ?? 8.50),
            'status' => $raStatus,
            'created_at' => (string)($ra['created_at'] ?? $ra['published_date'] ?? '2026-05-15 09:00:00'),
        ]);
    }
    $seededCounts['research_achievements'] = count($bpResearch);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Tier A seeding failed: " . $e->getMessage() . " at line " . $e->getLine() . "\n");
    exit(1);
}

// Normalize AUTO_INCREMENT counters on all seeded tables
foreach (array_keys($seededCounts) as $tbl) {
    if ($tbl === 'user_skills') {
        continue;
    }
    $maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM `{$tbl}`")->fetchColumn();
    $pdo->exec("ALTER TABLE `{$tbl}` AUTO_INCREMENT = " . ($maxId + 1));
}

echo json_encode([
    'status' => 'PASS',
    'phase' => 'tier_a_seeder',
    'database' => $targetDb,
    'profile' => $profile,
    'mode' => $mode,
    'seeded_counts' => $seededCounts,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
exit(0);
