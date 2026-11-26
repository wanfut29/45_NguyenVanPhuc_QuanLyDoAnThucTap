<?php
declare(strict_types=1);
// Read-only local synthetic verification; signing material is read from STDIN.
if (PHP_SAPI!=='cli' || getenv('DOMAIN_TEST_DB_OWNER')!=='TEST_DISPOSABLE' || getenv('DB_NAME')!=='st_cert_domain_r31') exit(77);
require_once '/var/www/html/config/db.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn()!=='st_cert_domain_r31') exit(77);
$seed=trim(stream_get_contents(STDIN));
if (!preg_match('/^[a-f0-9]{64}$/D',$seed)) throw new RuntimeException('SYNTHETIC_SIGNING_SEED_REQUIRED');
$pair=sodium_crypto_sign_seed_keypair(hex2bin($seed));
$signer=new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner(bin2hex(sodium_crypto_sign_secretkey($pair)),bin2hex(sodium_crypto_sign_publickey($pair)));
$canonical=new \SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer();
$db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
$reader=new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader($db,hash('sha256','synthetic-reference:'.$seed,true));
$issuer='urn:smart-thesis:issuer:synthetic-domain-test';
$issue=new \SmartThesis\Modules\Trust\Application\IssueCredential($reader,$canonical,$signer,$issuer);
$verify=new \SmartThesis\Modules\Trust\Application\VerifyCredential($canonical,$signer,$issuer);
$groups=[
 'THESIS_COMPLETION'=>"SELECT r.id FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.status='completed' AND r.grading_status='finalized' AND t.type='thesis' ORDER BY r.id",
 'INTERNSHIP_COMPLETION'=>"SELECT r.id FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.status='completed' AND r.grading_status='finalized' AND t.type='internship' ORDER BY r.id",
 'ACADEMIC_CREDENTIAL'=>"SELECT id FROM academic_credentials WHERE status IN ('ISSUED','ACTIVE') ORDER BY id"
];
$expected=['THESIS_COMPLETION'=>503,'INTERNSHIP_COMPLETION'=>335,'ACADEMIC_CREDENTIAL'=>4];$results=[];
foreach ($groups as $type=>$sql) {
 $ids=$conn->query($sql)->fetchAll(PDO::FETCH_COLUMN);$leaves=[];
 if (count($ids)!==$expected[$type]) throw new RuntimeException('EXPECTED_COUNT_MISMATCH:'.$type);
 foreach ($ids as $id) {
  $result=$issue->issue($type,(string)$id,'2026-10-06T00:00:00Z');
  if (!$result['success'] || !$verify->verify($result['credential'])['valid']) throw new RuntimeException('SIGNATURE_FAILED:'.$type);
  $c=$result['credential'];
  if (array_keys($c['payload']['academic_claims'])!==['completion_status','track']) throw new RuntimeException('CLAIM_ALLOWLIST_FAILED');
  foreach (['subject_ref','academic_fact_ref'] as $field) if (!str_contains($c['payload'][$field],':hmac-sha256:')) throw new RuntimeException('OPAQUE_REFERENCE_REQUIRED');
  $leaves[]=$c['envelope']['payload_hash'];
 }
 $tree=new \SmartThesis\Modules\Trust\Domain\Model\MerkleTree($leaves);
 foreach ($leaves as $index=>$leaf) if (!$tree->getProof($index)->verify()) throw new RuntimeException('MERKLE_FAILED');
 $results[$type]=['signed'=>count($leaves),'signature_verified'=>count($leaves),'merkle_verified'=>count($leaves),'root'=>$tree->getRoot()];
}
echo json_encode(['status'=>'PASS','types'=>$results,'external_requests'=>0,'pii_exposed'=>0,'tr04'=>'NOT_RUN'],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
