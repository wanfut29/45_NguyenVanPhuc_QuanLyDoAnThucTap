<?php
declare(strict_types=1);

/** Guard for the two mutating remediation suites, not a production DB credential loader. */
final class OwnedTestDatabase
{
    private $lock;
    private function __construct(private string $database, private string $user, $lock) { $this->lock=$lock; }
    public static function preflight(): self {
        if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'test') { throw new RuntimeException('TEST_ENV_REQUIRED'); }
        $database=getenv('DB_NAME') ?: ''; $user=getenv('DB_USER') ?: '';
        if (!preg_match('/^st_cert_r2_([a-f0-9]{12})$/D',$database,$m)
            || $user !== 'st_r2_'.$m[1]
            || !in_array(getenv('DB_HOST'),['127.0.0.1','localhost'],true)) { throw new RuntimeException('OWNED_TEST_DATABASE_REQUIRED'); }
        $path=getenv('TEST_DB_OWNERSHIP_FILE') ?: ''; $token=getenv('TEST_DB_OWNERSHIP_TOKEN') ?: '';
        if (strlen($token)<32 || !is_file($path) || is_link($path) || (fileperms($path)&0077)!==0
            || (function_exists('posix_geteuid') && fileowner($path)!==posix_geteuid())) { throw new RuntimeException('OWNERSHIP_FILE_REQUIRED'); }
        $lock=fopen($path,'r');
        if ($lock===false || !flock($lock,LOCK_EX|LOCK_NB)) { throw new RuntimeException('FIXTURE_ALREADY_IN_USE'); }
        try {
            $owner=json_decode((string)stream_get_contents($lock),true,512,JSON_THROW_ON_ERROR);
            if (($owner['database']??null)!==$database || ($owner['user']??null)!==$user
                || !hash_equals((string)($owner['token_sha256']??''),hash('sha256',$token))
                || ($owner['expires_at']??0)<time() || ($owner['expires_at']??0)>time()+86400) {
                throw new RuntimeException('OWNERSHIP_TOKEN_MISMATCH');
            }
            return new self($database,$user,$lock);
        } catch (Throwable $e) { flock($lock,LOCK_UN);fclose($lock);throw $e; }
    }
    /** Read-only checks precede every mutation. A fresh DB namespace is mandatory for each run. */
    public function verifyConnection(PDO $pdo): void {
        $row=$pdo->query('SELECT DATABASE() AS db, CURRENT_USER() AS actor')->fetch(PDO::FETCH_ASSOC);
        if (($row['db']??null)!==$this->database || explode('@',(string)($row['actor']??''))[0]!==$this->user) {
            throw new RuntimeException('CONNECTED_DATABASE_NOT_OWNED');
        }
        foreach ($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            if (!str_starts_with($grant,'GRANT USAGE ON *.* ')
                && !str_contains($grant,' ON `'.$this->database.'`.* TO ')) {
                throw new RuntimeException('OVERPRIVILEGED_TEST_USER');
            }
        }
        foreach (['copyright_ledger','submissions','registrations','topics','users'] as $table) {
            if ((int)$pdo->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn()!==0) {
                throw new RuntimeException('TEST_FIXTURE_DATABASE_NOT_EMPTY');
            }
        }
        if ((int)$pdo->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn()!==1) { throw new RuntimeException('FOREIGN_KEYS_REQUIRED'); }
    }
    public function __destruct() { if (is_resource($this->lock)) { flock($this->lock,LOCK_UN);fclose($this->lock); } }
}
function requireOwnedTestDatabase(): OwnedTestDatabase {
    try { return OwnedTestDatabase::preflight(); }
    catch (Throwable $e) { fwrite(STDERR,'TEST_PROTOCOL_REASON='.$e->getMessage().PHP_EOL);exit(78); }
}

function verifyOwnedTestConnection(OwnedTestDatabase $guard,PDO $pdo): void {
    try { $guard->verifyConnection($pdo); }
    catch (Throwable $e) { fwrite(STDERR,'TEST_PROTOCOL_REASON='.$e->getMessage().PHP_EOL);exit(78); }
}
