<?php
/**
 * config/migrations.php — Auto Migration Runner
 *
 * Tách toàn bộ DDL ra khỏi db.php để:
 *  - db.php chỉ còn kết nối + helpers → chạy nhanh mỗi request
 *  - file này chỉ chạy khi cần thiết (admin/system hoặc CI/CD pipeline)
 *
 * Cách chạy thủ công:
 *   php config/migrations.php
 *
 * Cách nhúng có điều kiện (admin setup page):
 *   require_once __DIR__ . '/migrations.php'; runMigrations($conn);
 */

require_once __DIR__ . '/db.php';

function runMigrations(PDO $pdo): array
{
    $results = [];

    $migrations = [

        // ── Registrations ──────────────────────────────────────────
        'Modify registrations.status column' => function (PDO $pdo) {
            $pdo->exec("ALTER TABLE registrations MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending'");
        },
        'Modify registrations.outline_status column' => function (PDO $pdo) {
            $pdo->exec("ALTER TABLE registrations MODIFY COLUMN outline_status ENUM('none','pending','submitted','approved','rejected') DEFAULT 'none'");
        },

        // ── New Tables ──────────────────────────────────────────────
        'Create topic_change_requests table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS topic_change_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                registration_id INT NOT NULL,
                new_title VARCHAR(255) NOT NULL,
                reason TEXT NOT NULL,
                status ENUM('pending','approved','rejected') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
            )");
        },
        'Create cancel_requests table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS cancel_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                registration_id INT NOT NULL,
                reason TEXT NOT NULL,
                status ENUM('pending','approved','rejected') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
            )");
        },
        'Create audit_logs table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                action VARCHAR(255) NOT NULL,
                entity_type VARCHAR(100) NOT NULL,
                entity_id INT NOT NULL,
                old_value TEXT DEFAULT NULL,
                new_value TEXT DEFAULT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
        },
        'Create notifications table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                link VARCHAR(255) DEFAULT '',
                type VARCHAR(50) DEFAULT 'info',
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");
        },

        // ── Seed dữ liệu mặc định ───────────────────────────────────
        'Seed deadline settings' => function (PDO $pdo) {
            $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
                ('deadline_thesis', '2026-05-30 23:59:59'),
                ('deadline_internship', '2026-05-30 23:59:59')
            ");
        },

        // ── Soft Delete Columns ─────────────────────────────────────
        'Add deleted_at to users' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Add deleted_at to topics' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE topics ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Add deleted_at to announcements' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE announcements ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Add deleted_at to defenses' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE defenses ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },

        // ── Google SSO Columns ──────────────────────────────────────
        'Add google_id to users' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(64) UNIQUE NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Add avatar_url to users' => function (PDO $pdo) {
            try { $pdo->exec("ALTER TABLE users ADD COLUMN avatar_url VARCHAR(512) NULL DEFAULT NULL"); }
            catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Add final_submission_status to registrations' => function (PDO $pdo) {
            try { 
                $pdo->exec("ALTER TABLE registrations ADD COLUMN final_submission_status ENUM('none', 'submitted', 'approved', 'rejected') DEFAULT 'none'"); 
            } catch (PDOException $e) { /* Cột đã tồn tại */ }
        },
        'Create password_resets table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                token VARCHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
        },

        // ── Smart-Thesis Upgrade Modules ─────────────────────────────
        'Create preferences table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS preferences (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                target_id INT NOT NULL,
                preference_type ENUM('student_to_topic', 'lecturer_to_student') NOT NULL,
                priority INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");
        },
        'Create enterprises table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS enterprises (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                tax_code VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(255) UNIQUE NOT NULL,
                representative_name VARCHAR(255),
                address TEXT,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
        },
        'Create internship_placements table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS internship_placements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                enterprise_id INT NOT NULL,
                registration_id INT NOT NULL,
                digital_signature VARCHAR(255),
                signed_at TIMESTAMP NULL,
                status ENUM('pending', 'accepted', 'completed') DEFAULT 'pending',
                FOREIGN KEY (student_id) REFERENCES users(id),
                FOREIGN KEY (enterprise_id) REFERENCES enterprises(id),
                FOREIGN KEY (registration_id) REFERENCES registrations(id)
            )");
        },
        'Create plagiarism_scans table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS plagiarism_scans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                registration_id INT NOT NULL,
                file_path VARCHAR(512) NOT NULL,
                similarity_score DECIMAL(5,2),
                report_summary JSON,
                scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
            )");
        },
        'Create councils table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS councils (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                defense_date DATE NOT NULL,
                location VARCHAR(100) NOT NULL,
                status ENUM('draft', 'scheduled', 'completed') DEFAULT 'draft',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
        },
        'Create council_members table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS council_members (
                council_id INT NOT NULL,
                lecturer_id INT NOT NULL,
                role ENUM('chairman', 'reviewer', 'secretary') NOT NULL,
                PRIMARY KEY (council_id, lecturer_id),
                FOREIGN KEY (council_id) REFERENCES councils(id),
                FOREIGN KEY (lecturer_id) REFERENCES users(id)
            )");
        },
        'Create council_assignments table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS council_assignments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                council_id INT NOT NULL,
                registration_id INT NOT NULL,
                time_slot TIME NOT NULL,
                FOREIGN KEY (council_id) REFERENCES councils(id),
                FOREIGN KEY (registration_id) REFERENCES registrations(id)
            )");
        },
        'Create tsa_records table' => function (PDO $pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS tsa_records (
                id INT AUTO_INCREMENT PRIMARY KEY,
                registration_id INT NOT NULL,
                file_hash CHAR(64) NOT NULL,
                timestamp_token TEXT NOT NULL,
                proof_signature VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
            )");
        },
    ];

    foreach ($migrations as $name => $fn) {
        try {
            $fn($pdo);
            $results[] = ['name' => $name, 'status' => 'ok'];
        } catch (PDOException $e) {
            $results[] = ['name' => $name, 'status' => 'error', 'message' => $e->getMessage()];
        }
    }

    return $results;
}

// ── CLI Runner ─────────────────────────────────────────────────
if (PHP_SAPI === 'cli') {
    global $conn;
    $results = runMigrations($conn);
    foreach ($results as $r) {
        $icon = $r['status'] === 'ok' ? '✅' : '❌';
        echo "{$icon} [{$r['status']}] {$r['name']}" . (isset($r['message']) ? " — {$r['message']}" : '') . "\n";
    }
}
