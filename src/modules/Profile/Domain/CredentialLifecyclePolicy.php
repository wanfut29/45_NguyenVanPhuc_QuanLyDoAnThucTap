<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Domain;
use DomainException;
final class CredentialLifecyclePolicy
{
    public static function mayManage(string $role): bool {return in_array($role,['admin','dean','secretary'],true);}
    public static function mayRevoke(string $role): bool {return in_array($role,['admin','dean'],true);}
    public static function mayAnchor(string $role): bool {return in_array($role,['admin','dean'],true);}
    public static function eligible(array $fact): bool
    {
        return ($fact['status']??null)==='completed' && ($fact['grading_status']??null)==='finalized'
            && isset($fact['final_score']) && (float)$fact['final_score']>=5
            && ($fact['final_submission_status']??null)==='approved'
            && in_array($fact['post_defense_status']??'', ['not_required','verified'],true)
            && in_array($fact['type']??'', ['thesis','internship'],true);
    }
    public static function transition(string $state,string $action): string
    {
        return match ([$state,$action]) {
            ['NOT_ELIGIBLE','build']=>'BUILDING',
            ['BUILDING','confirm']=>'GRADUATION_CONFIRMED',
            ['GRADUATION_CONFIRMED','issue']=>'ISSUED',
            ['ISSUED','activate']=>'ACTIVE',
            default=>throw new DomainException('INVALID_CREDENTIAL_TRANSITION')
        };
    }
}
