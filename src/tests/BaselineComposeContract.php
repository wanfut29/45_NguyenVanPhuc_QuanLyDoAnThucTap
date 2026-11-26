<?php
declare(strict_types=1);

/** Consume actual Docker Compose output, bound to the current input files. Fail closed. */
final class BaselineComposeContract
{
    public static function model(string $root): array
    {
        $path = getenv('BASELINE_COMPOSE_EVIDENCE');
        if ((!$path || !is_file($path)) && is_file($root . '/storage/baseline_compose_evidence.json')) {
            $path = $root . '/storage/baseline_compose_evidence.json';
        }
        if (!$path || !is_file($path)) throw new RuntimeException('Effective Compose evidence required; render_baseline_compose.py');
        $e = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $inputs = $e['inputs'] ?? [];
        if (array_column(array_slice($inputs, 0, 2), 'path') !== ['docker-compose.yml', 'docker-compose.baseline.yml']) {
            throw new RuntimeException('Canonical Compose inputs missing or out of order');
        }
        foreach ($inputs as $input) {
            $file = $input['path'] ?? '';
            if ($file === '' || str_contains($file, '..') || str_starts_with($file, '/')
                || !is_file($root.'/'.$file) || !hash_equals($input['sha256'] ?? '', hash_file('sha256', $root.'/'.$file))) {
                throw new RuntimeException('Stale or invalid effective Compose input: '.$file);
            }
        }
        $raw = $e['model_json'] ?? '';
        if (!hash_equals($e['model_sha256'] ?? '', hash('sha256', $raw))) throw new RuntimeException('Effective Compose output hash mismatch');
        $model = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (($model['name'] ?? '') !== 'baseline-inherited-h1') throw new RuntimeException('Wrong isolated Compose project');
        return $model;
    }

    public static function assertSafe(array $model): void
    {
        $services = $model['services'] ?? [];
        $mysql = $services['mysql'] ?? null;
        if (!is_array($mysql)) throw new RuntimeException('mysql service missing');
        if (($mysql['ports'] ?? []) !== []) throw new RuntimeException('mysql publishes a host port in effective configuration');
        if (!array_key_exists('smart_network', $mysql['networks'] ?? [])) throw new RuntimeException('mysql not attached to application network');
        foreach ($services as $name => $service) {
            if (!str_starts_with($service['container_name'] ?? '', 'baseline01_')) throw new RuntimeException('Shared container name: '.$name);
            if (($service['ports'] ?? []) !== []) throw new RuntimeException('Baseline service exposes a host port: '.$name);
        }
        foreach ($model['networks'] ?? [] as $network) {
            if (($network['external'] ?? false) || !($network['internal'] ?? false)
                || !str_starts_with($network['name'] ?? '', 'baseline-inherited-h1_')) throw new RuntimeException('Shared or non-internal network');
        }
        foreach ($model['volumes'] ?? [] as $volume) {
            if (($volume['external'] ?? false) || !str_starts_with($volume['name'] ?? '', 'baseline-inherited-h1_')) throw new RuntimeException('Shared volume');
        }
        $env = $services['embedding']['environment'] ?? [];
        foreach (['MODEL_ID'=>'intfloat/multilingual-e5-small', 'MODEL_REVISION'=>'fd1525a9fd15316a2d503bf26ab031a61d056e98',
                  'MODEL_DIMENSION'=>'384', 'HF_HUB_OFFLINE'=>'1', 'TRANSFORMERS_OFFLINE'=>'1'] as $key => $value) {
            if (($env[$key] ?? null) !== $value) throw new RuntimeException('Certified E5 contract mismatch: '.$key);
        }
        if (($services['php']['environment']['LOCAL_EMBEDDING_ENDPOINT'] ?? '') !== 'http://embedding:8000/embed') throw new RuntimeException('Nonlocal embedding endpoint');
        if (isset($services['redis']) || isset($services['phpmyadmin'])) throw new RuntimeException('Optional service active');
    }
}
