<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
$p=new ElectronicAcademicProfile(1,'OWNER',['identity'=>['full_name'=>'Synthetic view fixture']],[]);
$passed=0;$total=0;
function tp4(string $name,bool $ok):void{global $passed,$total;$total++;if($ok)$passed++;echo ($ok?'PASS ':'FAIL ').$name."\n";}
function tv4(array $trust):string{global $p;return ElectronicProfileView::render($p,false,[['status'=>'ACTIVE','trust'=>$trust]]);}
$e=['status'=>'VERIFIED_ON_CHAIN','chain_id'=>11155111,'receipt_status'=>1,'root_match'=>true,'tx_hash'=>'0x'.str_repeat('1',64)];
$html=tv4(['chain'=>'CHAIN_ANCHOR_VERIFIED','evidence'=>$e]);
tp4('receipt-bound credential view exposes Sepolia explorer',str_contains($html,'data-credential-chain>Anchor chứng nhận: CHAIN_ANCHOR_VERIFIED')&&str_contains($html,'https://sepolia.etherscan.io/tx/'.$e['tx_hash']));
tp4('whole profile not promoted from one credential anchor',str_contains($html,'Merkle tổng thể hồ sơ')&&str_contains($html,'không đồng nghĩa toàn bộ hồ sơ đã được neo'));
tp4('ACTIVE alone is not blockchain evidence',!str_contains(tv4(['chain'=>'NOT_ANCHORED']),'https://sepolia.etherscan.io'));
tp4('missing receipt evidence cannot show verified state',str_contains(tv4(['chain'=>'CHAIN_ANCHOR_VERIFIED']),'Anchor chứng nhận: NOT_VERIFIED'));
tp4('wrong network cannot show verified state',str_contains(tv4(['chain'=>'CHAIN_ANCHOR_VERIFIED','evidence'=>array_replace($e,['chain_id'=>84532])]),'Anchor chứng nhận: NOT_VERIFIED'));
tp4('failed receipt cannot show verified state',str_contains(tv4(['chain'=>'CHAIN_ANCHOR_VERIFIED','evidence'=>array_replace($e,['receipt_status'=>0])]),'Anchor chứng nhận: NOT_VERIFIED'));
tp4('pending and outage truthful',str_contains(tv4(['chain'=>'CHAIN_UNAVAILABLE']),'CHAIN_UNAVAILABLE')&&!str_contains(tv4(['chain'=>'CHAIN_UNAVAILABLE']),'https://sepolia.etherscan.io'));
tp4('untrusted status escaped',!str_contains(tv4(['chain'=>'<script>alert(1)</script>']),'<script>'));
tp4('explorer URL rejects forged transaction',!str_contains(tv4(['chain'=>'CHAIN_ANCHOR_VERIFIED','evidence'=>array_replace($e,['tx_hash'=>'javascript:alert(1)'])]),'href="javascript:'));
echo "TR04_PROFILE_VIEW $passed/$total UNIT_FIXTURES_NOT_REAL_NETWORK\n";exit($passed===$total?0:1);
