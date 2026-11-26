<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Domain;

final class AcademicDocumentPolicy
{
    public const SCHEMA = 'smart-thesis-academic-document/v1';

    public static function fields(array $template, array $fields): array
    {
        $allowed=array_keys($template['fields']);
        if ($template['code']==='BM26A') for($i=1;$i<=13;$i++) $allowed[]='criterion_'.$i;
        if (array_diff(array_keys($fields),$allowed)) throw new \InvalidArgumentException('UNKNOWN_FIELD');
        $out=[];
        foreach ($fields as $key=>$value) {
            if(!is_string($value) || mb_strlen($value)>10000 || str_contains($value,"\0")) throw new \InvalidArgumentException('INVALID_FIELD');
            if(str_starts_with($key,'criterion_') && !in_array($value,['','GIOI','KHA','TRUNG_BINH','KEM'],true)) throw new \InvalidArgumentException('INVALID_RATING');
            $out[$key]=trim($value);
        }
        ksort($out);
        return $out;
    }

    public static function mayCreate(array $template, array $context): void
    {
        if(!in_array($context['actor']['role'],$template['creator_roles'],true)) throw new \DomainException('ACTOR_DENIED');
        $code=$template['code'];$actor=(int)$context['actor']['id'];
        if($code==='BM22' && $actor!==($context['slots']['supervisor'] ?? 0)) throw new \DomainException('OBJECT_SCOPE_DENIED');
        if(in_array($code,['BM23A','BM23B'],true) && $actor!==($context['slots']['examiner'] ?? 0)) throw new \DomainException('OBJECT_SCOPE_DENIED');
        if($code==='BM24' && !in_array($actor,array_intersect_key($context['slots'],array_flip(['chair','examiner','secretary'])),true)) throw new \DomainException('OBJECT_SCOPE_DENIED');
        if(in_array($code,['BM23A','BM24','BM25'],true) && ($context['metadata']['track'] ?? '')==='internship') throw new \DomainException('TEMPLATE_TRACK_DENIED');
        if(in_array($code,['BM23B','BM26A','BM26B'],true) && ($context['metadata']['track'] ?? '')!=='internship') throw new \DomainException('TEMPLATE_TRACK_DENIED');
    }

    public static function complete(array $template, array $fields): void
    {
        foreach($template['required_fields'] as $key) if(trim($fields[$key] ?? '')==='') throw new \DomainException('DOCUMENT_INCOMPLETE');
        if($template['code']==='BM26A') for($i=1;$i<=13;$i++) if(empty($fields['criterion_'.$i])) throw new \DomainException('DOCUMENT_INCOMPLETE');
        if($template['signature_slots']===[]) throw new \DomainException('SIGNING_NOT_APPLICABLE');
    }

    public static function normalizeDepartment(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        return $trimmed === '' ? null : mb_strtolower($trimmed, 'UTF-8');
    }

    public static function studentMayReadDocument(string $templateCode, string $documentStatus, array $context): bool
    {
        if (($context['actor']['role'] ?? '') !== 'student') {
            return false;
        }
        $actorId = (int)($context['actor']['id'] ?? 0);
        if ($actorId < 1 || ($context['slots']['student'] ?? null) !== $actorId) {
            return false;
        }
        if ($documentStatus !== 'SIGNED_APP_DOCUMENT') {
            return false;
        }
        if ($templateCode === 'BM11') {
            return true;
        }
        if ($templateCode === 'BM25') {
            return strtolower((string)($context['metadata']['grading_status'] ?? '')) === 'finalized';
        }
        return false;
    }

    public static function assertVersion(array $document,int $expected): void
    {
        if(($document['revision'] ?? 0)!==$expected) throw new \DomainException('VERSION_CONFLICT');
    }
}
