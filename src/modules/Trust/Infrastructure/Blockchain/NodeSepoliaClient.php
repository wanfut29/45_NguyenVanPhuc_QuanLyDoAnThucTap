<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Blockchain;
/** Shell-free subprocess; keys are inherited environment, never command arguments or response errors. */
final class NodeSepoliaClient
{
    public function call(array $request): array
    {
        $binary=getenv('TRUST_NODE_BINARY')?:'node';
        $script=dirname(__DIR__,5).'/tools/trust/chain-client.cjs';
        $proc=proc_open([$binary,$script],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if (!is_resource($proc)) throw new \RuntimeException('SIGNER_TOOL_UNAVAILABLE');
        fwrite($pipes[0],json_encode($request,JSON_THROW_ON_ERROR));fclose($pipes[0]);
        stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
        $out='';$deadline=microtime(true)+75;$exit=null;
        while (true) {
            $out.=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);
            if (strlen($out)>25000 || microtime(true)>$deadline) {proc_terminate($proc);$exit=1;break;}
            $status=proc_get_status($proc);
            if (!$status['running']) {$out.=stream_get_contents($pipes[1]);$exit=$status['exitcode'];break;}
            usleep(10000);
        }
        fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);
        try{$decoded=json_decode($out,true,32,JSON_THROW_ON_ERROR);}catch (\Throwable){throw new \RuntimeException('CHAIN_UNAVAILABLE');}
        if ($exit!==0 || ($decoded['ok']??false)!==true) {
            $safe=$decoded['error']??'CHAIN_UNAVAILABLE';
            throw new \RuntimeException(is_string($safe)&&preg_match('/^[A-Z_]{1,80}$/D',$safe)?$safe:'CHAIN_UNAVAILABLE');
        }
        if (!is_array($decoded['result']??null)) throw new \RuntimeException('CHAIN_UNAVAILABLE');return $decoded['result'];
    }
}
