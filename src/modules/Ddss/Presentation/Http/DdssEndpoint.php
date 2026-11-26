<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Presentation\Http;
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;
use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
final class DdssEndpoint
{
    private static function id(mixed $value): int
    {
        if (!is_int($value) && (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D',$value))) { throw new DdssException('INVALID_INPUT'); }
        if ((int)$value<1 || (int)$value>2147483647) { throw new DdssException('INVALID_INPUT'); }return (int)$value;
    }
    private static function keys(array $input,array $required,array $optional=[]): void
    {
        if (array_diff($required,array_keys($input)) || array_diff(array_keys($input),[...$required,...$optional])) { throw new DdssException('INVALID_INPUT'); }
    }
    public static function run(string $kind): void
    {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
        if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) { self::error(401,'AUTHENTICATION_REQUIRED');return; }
        $roles=in_array($kind,['simulate','export'],true)?['dean','admin']:['dean','admin','secretary'];
        if (!in_array(currentRole(),$roles,true)) { self::error(403,'ACCESS_DENIED');return; }
        $method=$kind==='simulate'?'POST':'GET';
        if (($_SERVER['REQUEST_METHOD']??'')!==$method) { header('Allow: '.$method);self::error(405,'METHOD_NOT_ALLOWED');return; }
        try {
            $input=$_GET;$parameters=[];
            if ($kind==='simulate') {
                if ($_GET) { throw new DdssException('INVALID_INPUT'); }
                $token=$_SERVER['HTTP_X_CSRF_TOKEN']??null;
                if (!CsrfManager::validateToken(is_string($token)?$token:null)) { self::error(403,'CSRF_INVALID');return; }
                if (!str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json')) { self::error(415,'JSON_REQUIRED');return; }
                $raw=file_get_contents('php://input',false,null,0,16385);
                if (!is_string($raw) || strlen($raw)>16384) { self::error(413,'BODY_TOO_LARGE');return; }
                $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
                if (!is_array($input) || array_is_list($input)) { throw new DdssException('INVALID_INPUT'); }
                self::keys($input,['faculty_id','round_id','scenario_type','parameters']);
                if (!is_string($input['scenario_type']) || !is_array($input['parameters']) || array_is_list($input['parameters'])) { throw new DdssException('INVALID_INPUT'); }
                $keys=match($input['scenario_type']) {
                    'quota'=>['quotas'],'eligibility'=>['minimum_gpa'],'council_structure'=>['registration_ids'],
                    'redistribution'=>['from_lecturer_id','quotas'], default=>throw new DdssException('INVALID_INPUT'),
                };
                self::keys($input['parameters'],$keys);
                if ($input['scenario_type']==='council_structure') {
                    $ids=$input['parameters']['registration_ids'];
                    if (!is_array($ids) || !$ids || !array_is_list($ids) || count($ids)>50) { throw new DdssException('INVALID_INPUT'); }
                }
                $parameters=['scenario_type'=>$input['scenario_type'],'parameters'=>$input['parameters']];
            } elseif ($kind==='contexts') {
                self::keys($input,[]);self::respond(DdssPresentationBridge::contexts((int)currentUser()));return;
            } else {
                self::keys($input,['faculty_id','round_id'],$kind==='council'?['registration_ids']:($kind==='export'?['format']:[]));
                if ($kind==='council') {
                    if (!isset($input['registration_ids']) || !is_array($input['registration_ids']) || !$input['registration_ids'] || count($input['registration_ids'])>50 || !array_is_list($input['registration_ids'])) { throw new DdssException('INVALID_INPUT'); }
                    $parameters=['registration_ids'=>array_map(self::id(...),$input['registration_ids'])];
                }
                if ($kind==='export' && ($input['format']??'json')!=='json') { throw new DdssException('INVALID_INPUT'); }
            }
            $scope=['faculty_id'=>self::id($input['faculty_id']),'round_id'=>self::id($input['round_id'])];
            $result=DdssPresentationBridge::execute((int)currentUser(),$kind,$scope,$parameters);
            if ($kind==='export') { header('Content-Disposition: attachment; filename="ddss-scoped-report.json"'); }
            self::respond($result);
        } catch (DdssException $e) {
            $status=match($e->errorCode) { 'INVALID_INPUT'=>422,'ACCESS_DENIED'=>403,default=>503 };
            self::error($status,$e->errorCode);
        } catch (\JsonException|\TypeError|\ValueError) { self::error(422,'INVALID_INPUT'); }
        catch (\Throwable) { self::error(503,'DDSS_UNAVAILABLE'); }
    }
    private static function respond(array $result): void { echo json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP); }
    private static function error(int $status,string $code): void
    { http_response_code($status);self::respond(['success'=>false,'status'=>in_array($code,['POLICY_REQUIRED','POLICY_NOT_CONFIGURED'],true)?'POLICY_REQUIRED':'UNAVAILABLE','code'=>$code,'message'=>$code,'advisory_only'=>true]); }
}
