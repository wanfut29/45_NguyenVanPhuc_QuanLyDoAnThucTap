<?php
/** Read-only TR04 gate. This command never signs, deploys or sends a transaction. */
declare(strict_types=1);
function tr04Inspect(array $configuration, callable $rpc):array {
 $rpcConfigured=($configuration['rpc']??'')!=='';
 $wallet=$configuration['wallet']??'';$contract=$configuration['contract']??'';
 $signer=($configuration['signer_configured']??false)===true;
 $tools=($configuration['signing_tool_available']??false)===true;
 $tr03=($configuration['tr03_verified']??false)===true;
 $report=['network'=>'sepolia','expected_chain_id'=>11155111,'rpc_configured'=>$rpcConfigured,
 'test_wallet'=>preg_match('/^0x[0-9a-fA-F]{40}$/D',$wallet)?'READY':'MISSING',
 'test_wallet_address'=>preg_match('/^0x[0-9a-fA-F]{40}$/D',$wallet)?$wallet:null,
 'signer_configured'=>$signer,'signing_tool_available'=>$tools,'contract_configured'=>(bool)preg_match('/^0x[0-9a-fA-F]{40}$/D',$contract),
 'tr03_verified'=>$tr03,'external_requests'=>0,'sepolia_eth'=>'NOT_CHECKED','contract_read_back'=>'NOT_RUN',
 'ready'=>false,'transaction'=>'BLOCKED_BY_EXTERNAL_RUNTIME','tx_hash'=>null,'receipt'=>null,'block_number'=>null,'pii_on_chain'=>'NOT_RUN'];
 $report['missing']=[];
 foreach(['SEPOLIA_RPC_URL'=>$rpcConfigured,'TEST_WALLET_ADDRESS'=>$report['test_wallet']==='READY','EVM_RELAYER_PRIVATE_KEY'=>$signer,'EXISTING_EVM_SIGNER_TOOL'=>$tools,'ANCHOR_CONTRACT_ADDRESS'=>$report['contract_configured'],'TR03_VERIFIED_PROOFS'=>$tr03] as $name=>$ok)if(!$ok)$report['missing'][]=$name;
 if(!$rpcConfigured)return $report;
 try {
  $report['external_requests']++;$chain=$rpc('eth_chainId',[]);
  if($chain!=='0xaa36a7'){$report['failure']='WRONG_CHAIN_ID';return $report;}
  $report['rpc_verified']=true;
  if($report['test_wallet']==='READY') {
   $report['external_requests']++;$balance=$rpc('eth_getBalance',[$wallet,'latest']);
   if(!is_string($balance)||!preg_match('/^0x[0-9a-fA-F]+$/D',$balance))throw new RuntimeException('RPC_RESULT_INVALID');
   $report['balance_wei_hex']=$balance;
   $report['sepolia_eth']=ltrim(substr($balance,2),'0')===''?'INSUFFICIENT':'POSITIVE_BALANCE_NOT_GAS_ESTIMATED';
  }
  if($report['contract_configured']) {
   $report['external_requests']++;$code=$rpc('eth_getCode',[$contract,'latest']);
   if(!is_string($code)||!preg_match('/^0x[0-9a-fA-F]*$/D',$code))throw new RuntimeException('RPC_RESULT_INVALID');
   $report['contract_code_present']=!in_array($code,['0x','0x0','0x00'],true);
  }
  // A positive balance/code is not proof of adequate gas, owner authority or signer capability.
  $report['missing'][]='OWNER_AUTHORITY_AND_TRANSACTION_GAS_VERIFICATION';
 }catch(Throwable){$report['failure']='RPC_UNAVAILABLE_OR_INVALID';}
 return $report;
}
/** Inspects actual local EVM signing toolchain readiness without executing any transaction. */
function tr04SigningToolAvailable(string $repoRoot): bool {
 $required=[
  $repoRoot.'/tools/trust/chain-client.cjs',
  $repoRoot.'/tools/trust/build/AcademicAnchor.json',
  $repoRoot.'/tools/trust/node_modules/ethers/package.json',
  $repoRoot.'/src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol',
 ];
 foreach($required as $path)if(!is_file($path))return false;
 $artifact=json_decode((string)file_get_contents($repoRoot.'/tools/trust/build/AcademicAnchor.json'),true);
 if(!is_array($artifact)||!is_string($artifact['source_sha256']??null))return false;
 $solSha=hash_file('sha256',$repoRoot.'/src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol');
 if($solSha===false||!hash_equals($artifact['source_sha256'],$solSha))return false;
 $runVersion=static function(string $bin):bool {
  $proc=@proc_open([$bin,'--version'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($proc))return false;
  fclose($pipes[0]);stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
  return proc_close($proc)===0;
 };
 $nodeBinary=getenv('TRUST_NODE_BINARY')?:'node';
 if($runVersion($nodeBinary))return true;
 return !getenv('TRUST_NODE_BINARY')&&is_file($repoRoot.'/tools/trust/chain-runner.sh')&&$runVersion($repoRoot.'/tools/trust/chain-runner.sh');
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')!==__FILE__)return;
if(PHP_SAPI!=='cli')exit(77);
require dirname(__DIR__,2).'/bootstrap.php';
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
$options=getopt('',['proof-file:']);$verified=false;
if(isset($options['proof-file'])) {
 try{$batch=json_decode(file_get_contents($options['proof-file']),true,512,JSON_THROW_ON_ERROR);
  $verified=($batch['execution']??'')==='LOCAL_MERKLE_ONLY'&&($batch['workload']??'')==='SYNTHETIC_E3'&&count($batch['proofs']??[])===($batch['leaf_count']??0)&&($batch['leaf_count']??0)>0;
  foreach($batch['proofs']??[] as $proof){$p=new MerkleProof($proof['leaf_hash'],$proof['root_hash'],$proof['path'],$proof['leaf_index']);$verified=$verified&&$p->verify()&&$p->toArray()['root_hash']===$batch['root'];}
 }catch(Throwable){$verified=false;}
}
$url=Env::getString('SEPOLIA_RPC_URL','');
if($url!==''&&(!str_starts_with($url,'https://')||parse_url($url,PHP_URL_USER)||parse_url($url,PHP_URL_PASS))){echo "SEPOLIA_RPC_HTTPS_REQUIRED\n";exit(77);}
$configuration=['rpc'=>$url,'wallet'=>Env::getString('TEST_WALLET_ADDRESS',''),'contract'=>Env::getString('ANCHOR_CONTRACT_ADDRESS',''),
 'signer_configured'=>Env::getString('EVM_RELAYER_PRIVATE_KEY','')!=='','signing_tool_available'=>tr04SigningToolAvailable(dirname(__DIR__,3)),'tr03_verified'=>$verified];
// No installed repository signer/deployment tool was found. No framework is installed here.
$rpc=static function(string $method,array $params)use($url):mixed {
 $c=curl_init($url);curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT_MS=>5000,CURLOPT_CONNECTTIMEOUT_MS=>2000,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['jsonrpc'=>'2.0','id'=>1,'method'=>$method,'params'=>$params],JSON_THROW_ON_ERROR)]);
 $raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
 if($raw===false||$status!==200)throw new RuntimeException('RPC_UNAVAILABLE');
 $decoded=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(isset($decoded['error'])||!array_key_exists('result',$decoded))throw new RuntimeException('RPC_INVALID');return $decoded['result'];
};
$report=tr04Inspect($configuration,$rpc);echo json_encode($report,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";exit($report['ready']?0:77);
