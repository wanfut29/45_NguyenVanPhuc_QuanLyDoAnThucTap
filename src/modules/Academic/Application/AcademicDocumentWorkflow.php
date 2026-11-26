<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Application;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog as Catalog;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentPolicy as Policy;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;

final class AcademicDocumentWorkflow
{
    public function __construct(private readonly AcademicDocumentRepositoryInterface $repository,
        private readonly CanonicalizerInterface $canonicalizer,private readonly \Closure $signer,
        private readonly \Closure $pdf) {}

    public function context(int $actor,array $scope): array {return $this->repository->context($actor,$scope);}
    public function listing(int $actor,array $scope): array {return $this->repository->listing($actor,$scope);}
    public function view(int $actor,int $id): array {return $this->repository->find($id,$actor);}
    private function hash(array $value): string {return hash('sha256',$this->canonicalizer->canonicalize($value));}
    private function token(string $request): void {if(!preg_match('/^[a-f0-9]{32,64}$/D',$request))throw new \InvalidArgumentException('INVALID_REQUEST_ID');}
    private function snapshot(array $context,?string $code=null): array
    {
        // BM1.3 is a faculty council, not registrations or a per-defense panel.
        // No authoritative faculty-council source is currently bound.
        if (in_array($context['actor']['role'], ['dean', 'secretary'], true)) {
            $department = $context['actor']['department'];
        } else {
            $normalized = [];
            $firstDepartment = null;
            $hasInvalid = false;
            foreach ($context['rows'] as $row) {
                $norm = Policy::normalizeDepartment($row['department'] ?? null);
                if ($norm === null) {
                    $hasInvalid = true;
                    break;
                }
                if ($firstDepartment === null) {
                    $firstDepartment = trim((string)($row['department'] ?? ''));
                }
                $normalized[$norm] = true;
            }
            $department = (!$hasInvalid && count($normalized) === 1 && $firstDepartment !== '') ? $firstDepartment : null;
        }
        // Bind visibility to the saved snapshot; this is not council/academic authority.
        if($code==='BM13')return ['metadata'=>$context['metadata'],'rows'=>[], 'slots'=>[], 'faculty_council_source'=>'UNAVAILABLE','department_scope'=>$department];
        return ['metadata'=>$context['metadata'],'rows'=>$context['rows'],'slots'=>$context['slots'],'department_scope'=>$department];
    }

    public function create(int $actor,string $code,array $scope,array $fields,string $request): array
    {
        $this->token($request);$template=Catalog::get($code);$fields=Policy::fields($template,$fields);
        return $this->repository->transaction(function()use($actor,$template,$scope,$fields,$request):array{
            $context=$this->repository->context($actor,$scope);Policy::mayCreate($template,$context);
            if($template['code']==='BM13')throw new \DomainException('COUNCIL_SOURCE_UNAVAILABLE');
            if(($template['scope']==='registration')!==isset($context['scope']['registration_id']))throw new \InvalidArgumentException('TEMPLATE_SCOPE_MISMATCH');
            $fingerprint=$this->hash(['code'=>$template['code'],'scope'=>$context['scope'],'fields'=>$fields]);
            if($old=$this->repository->findRequest($actor,$request)){
                $detail=json_decode($old['new_value'],true,32,JSON_THROW_ON_ERROR);
                if(!hash_equals($detail['request_hash'],$fingerprint))throw new \DomainException('REQUEST_REPLAY_MISMATCH');
                return $this->view($actor,(int)$old['entity_id']);
            }
            $document=['schema'=>Policy::SCHEMA,'revision'=>1,'status'=>'DRAFT','signatures'=>[],
                'payload'=>['template'=>$template,'scope'=>$context['scope'],'source'=>$this->snapshot($context,$template['code']),
                    'fields'=>$fields,'created_by'=>$actor,'created_at'=>gmdate('Y-m-d\TH:i:s\Z'),
                    'policy_reference'=>'PROJECT_APPROVED_339_2025','authority'=>'DRAFT_NOT_AN_ACADEMIC_DECISION'],
                'requests'=>[]];
            $id=$this->repository->create($document);$document['id']=$id;
            $this->repository->audit($actor,$id,'DOC_CREATE',['request_id'=>$request,'request_hash'=>$fingerprint,'revision'=>1,'template'=>$template['code']]);
            return $document;
        });
    }

    public function edit(int $actor,int $id,int $expected,array $fields,string $request): array
    {
        return $this->mutate($actor,$id,$expected,$request,'edit',['fields'=>$fields],function(array $doc,array $context)use($fields,$actor):array{
            if($doc['status']!=='DRAFT')throw new \DomainException('SIGNED_DOCUMENT_IMMUTABLE');
            if($doc['payload']['created_by']!==$actor)throw new \DomainException('DOCUMENT_OWNER_REQUIRED');
            Policy::mayCreate($doc['payload']['template'],$context);
            $doc['payload']['fields']=Policy::fields($doc['payload']['template'],$fields);
            $doc['payload']['source']=$this->snapshot($context,$doc['payload']['template']['code']);return $doc;
        });
    }

    public function revise(int $actor,int $id,string $request): array
    {
        $old=$this->view($actor,$id);
        // A new record preserves every byte of a signed record and its proof bundle.
        $fields=$old['payload']['fields'];
        return $this->create($actor,$old['payload']['template']['code'],$old['payload']['scope'],$fields,$request);
    }

    public function sign(int $actor,int $id,int $expected,string $slot,string $request): array
    {
        return $this->mutate($actor,$id,$expected,$request,'sign',['slot'=>$slot],function(array $doc,array $context)use($actor,$slot):array{
            $template=$doc['payload']['template'];
            if($template['code']==='BM13')throw new \DomainException('COUNCIL_SOURCE_UNAVAILABLE');
            Policy::complete($template,$doc['payload']['fields']);
            if(!in_array($slot,$template['signature_slots'],true))throw new \DomainException('SIGNER_SLOT_DENIED');
            $assigned=$slot==='assessor'?(int)$doc['payload']['created_by']:($context['slots'][$slot] ?? null);
            $key=($this->signer)($actor,$template['code'],$context['scope'],$slot);
            if($slot==='delegated'){
                if(!in_array($context['actor']['role'],['admin','dean','secretary'],true) || empty($key['delegation_ref']))throw new \DomainException('SOURCE_AUTHORITY_REQUIRED');
                $assigned=$actor;
            }
            if($assigned!==$actor)throw new \DomainException('SIGNER_ASSIGNMENT_DENIED');
            if($slot==='assessor' && !in_array($actor,array_intersect_key($context['slots'],array_flip(['chair','examiner','secretary'])),true))throw new \DomainException('SIGNER_ASSIGNMENT_DENIED');
            if($this->hash($doc['payload']['source'])!==$this->hash($this->snapshot($context,$template['code'])))throw new \DomainException('SOURCE_CHANGED_REQUIRE_REVISION');
            foreach($doc['signatures'] as $entry)if($entry['slot']===$slot)throw new \DomainException('SLOT_ALREADY_SIGNED');
            if(isset($doc['frozen']) && $this->verify($actor,$doc['id'])['status']!=='LOCAL_APPLICATION_SIGNATURE_VALID')throw new \DomainException('SIGNATURE_INVALID');
            if(!isset($doc['frozen'])){
                $renderDoc = $doc;
                $renderDoc['status'] = count($template['signature_slots']) <= 1 ? 'SIGNED_APP_DOCUMENT' : 'PARTIALLY_SIGNED';
                $bytes=($this->pdf)($renderDoc);if(!str_starts_with($bytes,'%PDF-'))throw new \RuntimeException('PDF_RENDER_FAILED');
                $doc['frozen']=['payload_hash'=>$this->hash($doc['payload']),'pdf_hash'=>hash('sha256',$bytes),'pdf_base64'=>base64_encode($bytes)];
            }
            $assertion=['domain'=>'smart-thesis-academic-document-signature/v1','document_id'=>$doc['id'],
                'payload_hash'=>$doc['frozen']['payload_hash'],'pdf_hash'=>$doc['frozen']['pdf_hash'],
                'actor_id'=>$actor,'slot'=>$slot,'key_id'=>$key['signer']->getVerificationKeyId(),
                'signed_at'=>gmdate('Y-m-d\TH:i:s\Z'),'delegation_reference'=>$key['delegation_ref'] ?? '',
                'classification'=>$key['classification']];
            $canonical=$this->canonicalizer->canonicalize($assertion);$signature=$key['signer']->sign($canonical);
            if(!$key['signer']->verifySignature($canonical,$signature,'Ed25519',$assertion['key_id']))throw new \RuntimeException('SIGNATURE_SELF_CHECK_FAILED');
            $doc['signatures'][]=['assertion'=>$assertion,'slot'=>$slot,'public_key'=>$key['signer']->getPublicKey(),'signature'=>$signature,'algorithm'=>'Ed25519'];
            $signed=array_column($doc['signatures'],'slot');
            $doc['status']=array_diff($template['signature_slots'],$signed)===[]?'SIGNED_APP_DOCUMENT':'PARTIALLY_SIGNED';return $doc;
        });
    }

    private function mutate(int $actor,int $id,int $expected,string $request,string $action,array $args,\Closure $operation): array
    {
        $this->token($request);
        return $this->repository->transaction(function()use($actor,$id,$expected,$request,$action,$args,$operation):array{
            $doc=$this->repository->find($id,$actor,true);$context=$this->repository->context($actor,$doc['payload']['scope']);
            $fingerprint=$this->hash(['actor'=>$actor,'action'=>$action,'expected'=>$expected,'args'=>$args]);
            if(isset($doc['requests'][$request])){
                if(!hash_equals($doc['requests'][$request],$fingerprint))throw new \DomainException('REQUEST_REPLAY_MISMATCH');
                return $doc;
            }
            Policy::assertVersion($doc,$expected);$doc=$operation($doc,$context);$doc['revision']++;
            $doc['requests'][$request]=$fingerprint;
            if(count($doc['requests'])>64)array_shift($doc['requests']);
            $this->repository->save($id,$doc);
            $this->repository->audit($actor,$id,'DOC_'.strtoupper($action),['revision'=>$doc['revision'],'request_id'=>$request,'payload_hash'=>$this->hash($doc['payload'])]);
            return $doc;
        });
    }

    public function verify(int $actor,int $id): array
    {
        $doc=$this->view($actor,$id);$valid=isset($doc['frozen']) && $doc['signatures']!==[];
        if($valid){
            $pdf=base64_decode($doc['frozen']['pdf_base64'],true);
            $valid=$pdf!==false && hash_equals($doc['frozen']['pdf_hash'],hash('sha256',$pdf)) && hash_equals($doc['frozen']['payload_hash'],$this->hash($doc['payload']));
        }
        $seen=[];$required=$doc['payload']['template']['signature_slots'];
        foreach($doc['signatures'] as $entry){
            try{
                $a=$entry['assertion'];
                if(isset($seen[$entry['slot']]) || !in_array($entry['slot'],$required,true))throw new \DomainException('SIGNATURE_INVALID');
                $seen[$entry['slot']]=true;
                $assigned=$entry['slot']==='assessor'?(int)$doc['payload']['created_by']:($doc['payload']['source']['slots'][$entry['slot']] ?? null);
                if($entry['slot']!=='delegated' && $assigned!==(int)$a['actor_id'])throw new \DomainException('SIGNATURE_INVALID');
                if($entry['slot']==='delegated' && empty($a['delegation_reference']))throw new \DomainException('SIGNATURE_INVALID');
                $key=($this->signer)((int)$a['actor_id'],$doc['payload']['template']['code'],$doc['payload']['scope'],$entry['slot']);
                $valid=$valid && $a['document_id']===$id && $a['slot']===$entry['slot']
                    && hash_equals($doc['frozen']['payload_hash'],$a['payload_hash']) && hash_equals($doc['frozen']['pdf_hash'],$a['pdf_hash'])
                    && ($a['domain'] ?? '')==='smart-thesis-academic-document-signature/v1'
                    && ($a['classification'] ?? '')===$key['classification']
                    && hash_equals($key['signer']->getPublicKey(),$entry['public_key'])
                    && $key['signer']->verifySignature($this->canonicalizer->canonicalize($a),$entry['signature'],$entry['algorithm'],$a['key_id']);
            }catch(\Throwable){$valid=false;}
        }
        $complete=array_diff($required,array_keys($seen))===[] && $required!==[];
        if(($doc['status']==='SIGNED_APP_DOCUMENT')!==$complete)$valid=false;
        return ['status'=>$valid?'LOCAL_APPLICATION_SIGNATURE_VALID':'NOT_VERIFIED','signature_count'=>count($doc['signatures']),
            'all_slots_signed'=>$valid && $doc['status']==='SIGNED_APP_DOCUMENT','blockchain'=>'NOT_ASSERTED','institutional_decision'=>'NOT_ASSERTED','pdf_hash'=>$doc['frozen']['pdf_hash'] ?? null];
    }

    public function download(int $actor,int $id): string
    {
        $doc=$this->view($actor,$id);
        if(isset($doc['frozen'])){
            if($this->verify($actor,$id)['status']!=='LOCAL_APPLICATION_SIGNATURE_VALID')throw new \DomainException('SIGNATURE_INVALID');
            return base64_decode($doc['frozen']['pdf_base64'],true);
        }
        return ($this->pdf)($doc);
    }

    public function proof(int $actor,int $id): array
    {
        $doc=$this->view($actor,$id);$verification=$this->verify($actor,$id);
        // Proof is private and scoped just like the document, never a public academic credential.
        unset($doc['requests'],$doc['frozen']['pdf_base64']);
        return ['document'=>$doc,'verification'=>$verification];
    }
}
