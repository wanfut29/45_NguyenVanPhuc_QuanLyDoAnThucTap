<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

class AuditService
{

    /**
     * 
     * 
     * @param string $action 
     * @param string $entity_type 
     * @param int $entity_id 
     * @param mixed $old_value 
     * @param mixed $new_value 
     */
    public static function log($action, $entity_type, $entity_id, $old_value = null, $new_value = null, ?int $actorId = null)
    {

        $user_id = ($actorId !== null && $actorId > 0) ? $actorId : currentUser();
        $resolvedUserId = null;
        if ($user_id && (int)$user_id > 0) {
            $exists = fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [(int)$user_id]);
            if ($exists && isset($exists['id'])) {
                $resolvedUserId = (int)$exists['id'];
            }
        }
        if ($resolvedUserId === null) {
            $fallback = fetchOne("SELECT id FROM users WHERE role IN ('it_admin', 'admin') AND is_active = 1 ORDER BY id ASC LIMIT 1");
            if ($fallback && isset($fallback['id'])) {
                $resolvedUserId = (int)$fallback['id'];
            }
        }

        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';


        if (is_array($old_value)) $old_value = json_encode($old_value, JSON_UNESCAPED_UNICODE);
        if (is_array($new_value)) $new_value = json_encode($new_value, JSON_UNESCAPED_UNICODE);

        try {
            execute("
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ", [
                $resolvedUserId,
                $action,
                $entity_type,
                $entity_id,
                $old_value,
                $new_value,
                $ip_address
            ]);
        } catch (Exception $e) {

            error_log("Audit Trail Error: " . $e->getMessage());
        }
    }
}
