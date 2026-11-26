<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Presentation;
use SmartThesis\Modules\Academic\Application\AcademicDocumentWorkflow;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicDocumentRepository;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class AcademicDocumentBridge
{
    public static function workflow(): AcademicDocumentWorkflow
    {
        return new AcademicDocumentWorkflow(new SqlAcademicDocumentRepository(DatabaseConnection::getInstance()->getPdo()),
            new Rfc8785Canonicalizer(),self::signer(...),AcademicDocumentRenderer::pdf(...));
    }
    public static function enterpriseScopeOptions(int $actor): array
    {
        $repository = new SqlAcademicDocumentRepository(DatabaseConnection::getInstance()->getPdo());
        return $repository->enterpriseScopeOptions($actor);
    }

    public static function signer(int $actor,string $template,array $scope,string $slot): array
    {
        $configured=getenv('ACADEMIC_DOCUMENT_SIGNING_KEYRING');
        $path=is_string($configured)?realpath($configured):false;
        $web=realpath(__DIR__.'/../../..');
        if($path===false || !is_file($path) || is_link($configured) || !is_readable($path)
            || ($web!==false && str_starts_with($path,$web.DIRECTORY_SEPARATOR)) || (fileperms($path)&0007)!==0)throw new \DomainException('SIGNING_KEY_UNAVAILABLE');
        $ring=json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);
        $key=$ring['keys'][(string)$actor] ?? null;
        if(!is_array($key) || !in_array($template,$key['allowed_templates'] ?? [],true) || !in_array($slot,$key['allowed_slots'] ?? [],true))throw new \DomainException('SIGNING_KEY_UNAVAILABLE');
        $scopeKey=isset($scope['registration_id'])?'registration_id':'round_id';
        if(!in_array((int)$scope[$scopeKey],$key['scopes'][$scopeKey] ?? [],true))throw new \DomainException('SIGNING_KEY_SCOPE_DENIED');
        $classification=$key['classification'] ?? '';
        if($classification==='SYNTHETIC_TEST_ONLY' && getenv('APP_ENV')!=='test')throw new \DomainException('TEST_KEY_FORBIDDEN');
        if(!in_array($classification,['SYNTHETIC_TEST_ONLY','OPERATOR_CONFIGURED_APPLICATION_KEY'],true))throw new \DomainException('SIGNING_KEY_UNAVAILABLE');
        return ['signer'=>new ConfiguredEd25519CredentialSigner($key['private_hex'] ?? '',$key['public_hex'] ?? ''),
            'delegation_ref'=>$key['delegation_reference'] ?? '', 'classification'=>$classification];
    }
}
