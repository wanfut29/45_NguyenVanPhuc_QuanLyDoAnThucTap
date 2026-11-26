<?php
declare(strict_types=1);
require dirname(__DIR__).'/scripts/trust/sepolia_preflight.php';
$pass=0;$total=0;
function t04(string $name,callable $fn):void{global $pass,$total;$total++;try{$fn();$pass++;echo "PASS $name\n";}catch(Throwable $e){echo "FAIL $name\n";}}
function a04(bool $ok):void{if(!$ok)throw new RuntimeException('Assertion');}
t04('missing RPC no requests',function(){$r=tr04Inspect([],fn()=>throw new RuntimeException('Must not call'));a04(!$r['ready']&&$r['external_requests']===0&&$r['tx_hash']===null);});
t04('wrong chain rejected',function(){$r=tr04Inspect(['rpc'=>'fixture'],fn()=>'0x1');a04(!$r['ready']&&$r['failure']==='WRONG_CHAIN_ID');});
t04('unavailable RPC fail closed',function(){$r=tr04Inspect(['rpc'=>'fixture'],fn()=>throw new RuntimeException('offline'));a04(!$r['ready']&&$r['failure']==='RPC_UNAVAILABLE_OR_INVALID');});
t04('zero test balance insufficient',function(){$r=tr04Inspect(['rpc'=>'fixture','wallet'=>'0x'.str_repeat('1',40)],fn($method)=>$method==='eth_chainId'?'0xaa36a7':'0x0');a04($r['sepolia_eth']==='INSUFFICIENT'&&!$r['ready']);});
t04('positive balance is not gas certification',function(){$r=tr04Inspect(['rpc'=>'fixture','wallet'=>'0x'.str_repeat('1',40),'contract'=>'0x'.str_repeat('2',40),'signer_configured'=>true,'signing_tool_available'=>true,'tr03_verified'=>true],fn($m)=>match($m){'eth_chainId'=>'0xaa36a7','eth_getBalance'=>'0x100','eth_getCode'=>'0x6000'});a04(!$r['ready']&&$r['tx_hash']===null&&$r['contract_code_present']&&$r['sepolia_eth']==='POSITIVE_BALANCE_NOT_GAS_ESTIMATED');});
t04('malformed balance rejected',function(){$r=tr04Inspect(['rpc'=>'fixture','wallet'=>'0x'.str_repeat('1',40)],fn($m)=>$m==='eth_chainId'?'0xaa36a7':'invalid');a04($r['failure']==='RPC_UNAVAILABLE_OR_INVALID');});
echo "TR04_PREFLIGHT $pass/$total UNIT_ONLY_EXTERNAL_REQUESTS_0\n";exit($pass===$total?0:1);
