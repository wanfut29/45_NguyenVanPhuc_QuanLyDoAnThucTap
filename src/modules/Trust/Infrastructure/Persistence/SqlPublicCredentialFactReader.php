<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Persistence;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
/** Token resolves an ACTIVE credential only. IDs remain server internal, never exposed publicly. */
final class SqlPublicCredentialFactReader
{
    public function __construct(private readonly DatabaseConnection $db) {}
    public function resolve(string $token): ?string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
        $row=$this->db->fetchOne("SELECT id FROM academic_credentials WHERE verification_id=? AND status='ACTIVE'",[$token]);
        return $row?(string)$row['id']:null;
    }
}
