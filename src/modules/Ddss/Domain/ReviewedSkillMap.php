<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final readonly class ReviewedSkillMap
{
    private array $canonicalLabels;
    public function __construct(public int $facultyId, public int $roundId, public array $aliases,
        public array $topicRequirements, public array $enterpriseRequirements, public string $sourceRef)
    {
        Input::id($facultyId); Input::id($roundId); Input::reference($sourceRef);
        foreach ($aliases as $alias=>$canonical) {
            if (!is_string($alias) || !is_string($canonical) || self::normalize($alias)==='' || self::normalize($canonical)==='') { throw new DdssException('INVALID_INPUT'); }
            if ($alias!==self::normalize($alias) || $canonical!==self::normalize($canonical)) { throw new DdssException('INVALID_INPUT'); }
        }
        $this->canonicalLabels=array_fill_keys(array_values($aliases),true);
        foreach($aliases as $canonical) {
            if (isset($aliases[$canonical]) && $aliases[$canonical]!==$canonical) { throw new DdssException('INVALID_INPUT'); }
        }
        foreach ($topicRequirements as $id=>$skills) { if (!is_int($id) || $id<1) { throw new DdssException('INVALID_INPUT'); } $this->validateSkills($skills); }
        $this->validateSkills($enterpriseRequirements);
    }
    private function validateSkills(array $skills): void
    { foreach ($skills as $skill) { if (!is_string($skill) || self::normalize($skill)==='') { throw new DdssException('INVALID_INPUT'); } } }
    public static function normalize(string $label): string
    {
        if (class_exists(\Normalizer::class)) {
            $nfc = \Normalizer::normalize($label, \Normalizer::FORM_C);
            if (is_string($nfc)) { $label = $nfc; }
        }
        return mb_strtolower(trim((string)preg_replace('/\s+/u',' ',$label)),'UTF-8');
    }
    public function canonical(string $label): ?string { $key=self::normalize($label);return $this->aliases[$key]??(isset($this->canonicalLabels[$key])?$key:null); }
}
