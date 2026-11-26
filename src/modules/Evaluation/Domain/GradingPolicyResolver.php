<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
require_once __DIR__ . '/OfficialGradingPolicyQd369.php';
/** Resolves authoritative QĐ 369/QĐ-ĐHKTCN (BM 2.5) or rejects conflicting/forged candidate sources. */
final class GradingPolicyResolver
{
    public function resolve(array $scope, array $sourceIdentities = []): array
    {
        if ($sourceIdentities === []) {
            return OfficialGradingPolicyQd369::descriptor($scope);
        }

        $identities = [];
        foreach ($sourceIdentities as $source) {
            if (!is_array($source) || !isset($source['policy_id'], $source['version'], $source['source_hash']) ||
                !is_string($source['policy_id']) || $source['policy_id'] === '' || strlen($source['policy_id']) > 80 ||
                !is_string($source['version']) || $source['version'] === '' || strlen($source['version']) > 80 ||
                !is_string($source['source_hash']) || !preg_match('/^[a-f0-9]{64}$/D', $source['source_hash'])) {
                throw new \DomainException('INVALID_POLICY_SOURCE');
            }
            $identity = [
                'policy_id' => (string) $source['policy_id'],
                'version' => (string) $source['version'],
                'source_hash' => $source['source_hash'],
            ];
            $identities[UnifiedGradingContract::fingerprint($identity)] = $identity;
        }
        ksort($identities);

        if (count($identities) === 1) {
            $only = array_values($identities)[0];
            if ($only['policy_id'] === OfficialGradingPolicyQd369::POLICY_ID
                && $only['version'] === OfficialGradingPolicyQd369::VERSION
                && hash_equals(OfficialGradingPolicyQd369::SOURCE_SHA256, $only['source_hash'])) {
                return OfficialGradingPolicyQd369::descriptor($scope);
            }
        }

        return [
            'status' => count($identities) > 1 ? 'POLICY_AMBIGUOUS' : 'POLICY_PENDING',
            'policy_id' => null,
            'version' => null,
            'source_hash' => null,
            'scope' => $scope,
            'candidates' => array_values($identities),
            'rubric' => null,
            'template' => null,
            'total' => null,
            'reason' => 'BLOCKED_AUTHORITY',
        ];
    }
}
