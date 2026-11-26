<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
use SmartThesis\Modules\Identity\Domain\AuthorizedEnterpriseContext;
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;

/** Tenant resources remain unavailable until an authoritative account binding exists. */
final class EnterpriseResourceAuthorization
{
    public static function context(PDO $db): AuthorizedEnterpriseContext
    {
        try {
            if (!function_exists('currentUser') || !isLoggedIn()) throw new DomainException('AUTH_REQUIRED');
            return (new SqlEnterpriseAuthority($db))->resolve((int)currentUser());
        } catch (DomainException $e) { self::deny(); }
    }
    public static function ownedInternship(PDO $db,int $id): array
    {
        try { return (new SqlEnterpriseAuthority($db))->ownInternship(self::context($db)->accountId,$id); }
        catch (DomainException $e) { self::deny(); }
    }
    public static function deny(): never
    {
        http_response_code(403); header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        exit(json_encode(['success'=>false,'error'=>'ENTERPRISE_RESOURCE_DENIED'],JSON_UNESCAPED_UNICODE));
    }
    public static function enforceRequest(PDO $db): void
    {
        try {
            // Only fresh server-side identity is considered. Request enterprise IDs are never grants.
            throw new DomainException('LEGACY_ROUTE_NOT_MIGRATED');
        } catch (DomainException $e) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            exit(json_encode([
                'success' => false,
                'error' => 'LEGACY_RESOURCE_ROUTE_UNAVAILABLE',
                'message' => 'Chức năng legacy này chưa tích hợp quyền truy cập hiện hành.',
            ], JSON_UNESCAPED_UNICODE));
        }
    }
}
