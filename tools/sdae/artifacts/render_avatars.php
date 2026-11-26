<?php
declare(strict_types=1);

/**
 * ST-SDAE V1.1 — Component 3C: Executive Bento Avatar, Enterprise Logo & Manifest Aggregator
 * 1. Generates < 480-char data:image/svg+xml;base64,... Executive Bento monogram SVGs for every user.
 * 2. Renders deterministic physical .png avatars & enterprise logos via PHP GD into /twin-storage/<storage_prefix>/avatars/.
 * 3. Aggregates all PDF, ZIP, TAR.GZ, and PNG entries + avatars_svg_data_uri into private/artifacts_manifest.json.
 */

ini_set('memory_limit', '1024M');
date_default_timezone_set('UTC');
umask(0000);

function sdae_av_parse_args(array $argv): array
{
    $args = [
        'blueprint' => null,
        'run_dir' => null,
        'profile' => 'LITE',
        'mode' => 'full_lifecycle',
        'storage_root' => is_dir('/twin-storage')
            ? '/twin-storage'
            : '/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin/private/storage',
    ];
    for ($i = 1; $i < count($argv); $i++) {
        $a = $argv[$i];
        if ($a === '--blueprint' && isset($argv[$i + 1])) {
            $args['blueprint'] = $argv[++$i];
        } elseif (($a === '--run-dir' || $a === '--out-dir') && isset($argv[$i + 1])) {
            $args['run_dir'] = $argv[++$i];
        } elseif ($a === '--profile' && isset($argv[$i + 1])) {
            $args['profile'] = strtoupper($argv[++$i]);
        } elseif ($a === '--mode' && isset($argv[$i + 1])) {
            $args['mode'] = strtolower($argv[++$i]);
        } elseif ($a === '--storage-root' && isset($argv[$i + 1])) {
            $args['storage_root'] = rtrim($argv[++$i], '/');
        }
    }
    if ($args['blueprint'] === null) {
        if ($args['run_dir'] !== null) {
            $cand = rtrim($args['run_dir'], '/') . '/private/blueprint.json';
            $args['blueprint'] = is_file($cand) ? $cand : (rtrim($args['run_dir'], '/') . '/blueprint.json');
        } else {
            $p = strtolower($args['profile']);
            $m = strtolower($args['mode']);
            $args['blueprint'] = "/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence/runs/{$p}_{$m}/private/blueprint.json";
        }
    }
    return $args;
}

function sdae_extract_initials(string $fullName, string $fallback = 'ST'): string
{
    $clean = trim($fullName);
    if (class_exists(\Normalizer::class)) {
        $norm = \Normalizer::normalize($clean, \Normalizer::FORM_C);
        if (is_string($norm)) {
            $clean = $norm;
        }
    }
    // Strip academic titles
    $clean = preg_replace('/^(PGS\.TS\.|TS\.|ThS\.|KS\.|CN\.)\s*/u', '', $clean) ?? $clean;
    $parts = preg_split('/\s+/u', trim($clean)) ?: [];
    if (count($parts) >= 2) {
        $first = mb_substr($parts[0], 0, 1, 'UTF-8');
        $last = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');
        return mb_strtoupper($first . $last, 'UTF-8');
    }
    if (count($parts) === 1 && $parts[0] !== '') {
        return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    }
    return $fallback;
}

/**
 * Generates a compact (< 440 chars) data:image/svg+xml;base64,... Executive Bento
 * gradient monogram SVG for users.avatar_url (VARCHAR(512)).
 */
function sdae_build_svg_data_uri(string $initials, string $role, int $seedNum): string
{
    static $palettes = [
        'dean'       => [['#0f172a', '#1e3a8a'], ['#0f172a', '#312e81']],
        'admin'      => [['#0f172a', '#065f46'], ['#0f172a', '#115e59']],
        'lecturer'   => [['#1e293b', '#1d4ed8'], ['#1e293b', '#0369a1'], ['#1e293b', '#4338ca']],
        'enterprise' => [['#0f172a', '#b45309'], ['#1e293b', '#be123c']],
        'student'    => [['#1e3a8a', '#2563eb'], ['#0f766e', '#0d9488'], ['#3730a3', '#4f46e5'], ['#1e293b', '#3b82f6']],
    ];
    $rKey = strtolower($role);
    $group = $palettes[$rKey] ?? $palettes['student'];
    $pair = $group[abs($seedNum) % count($group)];
    $c1 = $pair[0];
    $c2 = $pair[1];
    $safeInit = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');

    $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'>"
         . "<rect width='64' height='64' rx='18' fill='{$c1}'/>"
         . "<circle cx='52' cy='12' r='22' fill='{$c2}' opacity='.5'/>"
         . "<text x='32' y='40' text-anchor='middle' fill='#fff' font-family='sans-serif' font-weight='700' font-size='22'>{$safeInit}</text></svg>";

    $uri = 'data:image/svg+xml;base64,' . base64_encode($svg);
    if (strlen($uri) >= 480) {
        throw new \RuntimeException("Generated SVG data URI exceeded 480 chars: " . strlen($uri));
    }
    return $uri;
}

/**
 * Renders a deterministic 96x96 PNG avatar/logo via PHP GD with zero timestamp chunk.
 */
function sdae_render_png_bytes(string $asciiLabel, int $seedNum, bool $isEnterprise = false): string
{
    $im = imagecreatetruecolor(96, 96);
    if ($im === false) {
        throw new \RuntimeException("GD imagecreatetruecolor failed.");
    }
    imagesavealpha($im, true);

    static $rgbPairs = [
        [[15, 23, 42], [37, 99, 235]],
        [[15, 118, 110], [20, 184, 166]],
        [[49, 46, 129], [79, 70, 229]],
        [[30, 41, 59], [2, 132, 199]],
        [[15, 23, 42], [180, 83, 9]],
        [[15, 23, 42], [6, 95, 70]],
    ];
    $pair = $rgbPairs[abs($seedNum) % count($rgbPairs)];
    $bg = imagecolorallocate($im, $pair[0][0], $pair[0][1], $pair[0][2]);
    $accent = imagecolorallocate($im, $pair[1][0], $pair[1][1], $pair[1][2]);
    $white = imagecolorallocate($im, 255, 255, 255);

    imagefilledrectangle($im, 0, 0, 95, 95, (int)$bg);
    if ($isEnterprise) {
        imagefilledrectangle($im, 8, 8, 87, 22, (int)$accent);
        imagerectangle($im, 6, 6, 89, 89, (int)$accent);
    } else {
        imagefilledellipse($im, 48, 48, 82, 82, (int)$accent);
    }

    $text = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($asciiLabel)) ?: 'ST', 0, 4);
    $font = 5;
    $fw = imagefontwidth($font) * strlen($text);
    $fh = imagefontheight($font);
    $tx = (int)((96 - $fw) / 2);
    $ty = (int)((96 - $fh) / 2);
    imagestring($im, $font, $tx, $ty, $text, (int)$white);

    ob_start();
    imagepng($im, null, 6, PNG_NO_FILTER);
    $pngBytes = (string)ob_get_clean();
    imagedestroy($im);
    return $pngBytes;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $args = sdae_av_parse_args($argv);
    $bpPath = $args['blueprint'];
    if (!is_string($bpPath) || !is_file($bpPath)) {
        fwrite(STDERR, "[render_avatars] ERROR: Blueprint not found at: " . (string)$bpPath . "\n");
        exit(1);
    }

    $bp = json_decode((string)file_get_contents($bpPath), true, 512, JSON_THROW_ON_ERROR);
    $storagePrefix = (string)($bp['meta']['storage_prefix'] ?? ('sdae_' . strtolower($args['profile']) . '_' . strtolower($args['mode'])));
    $storageRoot = $args['storage_root'];
    $avatarDir = "{$storageRoot}/{$storagePrefix}/avatars";
    if (!is_dir($avatarDir) && !@mkdir($avatarDir, 0777, true) && !is_dir($avatarDir)) {
        fwrite(STDERR, "[render_avatars] ERROR: Cannot create avatar directory {$avatarDir}\n");
        exit(1);
    }
    @chmod("{$storageRoot}/{$storagePrefix}", 0777);
    @chown("{$storageRoot}/{$storagePrefix}", 1000);
    @chgrp("{$storageRoot}/{$storagePrefix}", 1000);
    @chmod($avatarDir, 0777);
    @chown($avatarDir, 1000);
    @chgrp($avatarDir, 1000);

    $users = $bp['users'] ?? [];
    $enterprises = $bp['enterprises'] ?? [];

    $avatarsSvgMap = [];
    $pngEntries = [];

    foreach ($users as $idx => $u) {
        $uid = (string)($u['id'] ?? ($idx + 1));
        $uname = (string)($u['username'] ?? "user_{$uid}");
        $fullName = (string)($u['full_name'] ?? $uname);
        $role = (string)($u['role'] ?? 'student');
        $initials = sdae_extract_initials($fullName, strtoupper(substr($uname, 0, 2)));
        $seedNum = abs(crc32("USER|{$uid}|{$uname}|{$role}"));

        $svgUri = sdae_build_svg_data_uri($initials, $role, $seedNum);
        $avatarsSvgMap[$uid] = $svgUri;
        $avatarsSvgMap[$uname] = $svgUri;

        $safeFile = preg_replace('/[^A-Za-z0-9_.-]/', '_', $uname) ?: "u_{$uid}";
        $relPath = "{$storagePrefix}/avatars/user_{$safeFile}.png";
        $absPath = "{$storageRoot}/{$relPath}";
        $pngBytes = sdae_render_png_bytes($uname, $seedNum, false);
        file_put_contents($absPath, $pngBytes);
        @touch($absPath, 1791244800);

        $pngEntries[$relPath] = [
            'rel_path' => $relPath,
            'abs_container_path' => '/twin-storage/' . $relPath,
            'bytes' => strlen($pngBytes),
            'sha256' => hash('sha256', $pngBytes),
            'kind' => 'png',
            'entity_type' => 'user_avatar',
            'user_id' => $u['id'] ?? ($idx + 1),
        ];
    }

    foreach ($enterprises as $idx => $ent) {
        $eid = (string)($ent['id'] ?? ($idx + 1));
        $eName = (string)($ent['name'] ?? "Enterprise {$eid}");
        $seedNum = abs(crc32("ENT|{$eid}|{$eName}"));
        $relPath = sprintf("%s/avatars/enterprise_%04d.png", $storagePrefix, (int)$eid);
        $absPath = "{$storageRoot}/{$relPath}";
        $pngBytes = sdae_render_png_bytes("DN{$eid}", $seedNum, true);
        file_put_contents($absPath, $pngBytes);
        @touch($absPath, 1791244800);

        $pngEntries[$relPath] = [
            'rel_path' => $relPath,
            'abs_container_path' => '/twin-storage/' . $relPath,
            'bytes' => strlen($pngBytes),
            'sha256' => hash('sha256', $pngBytes),
            'kind' => 'png',
            'entity_type' => 'enterprise_logo',
            'enterprise_id' => $ent['id'] ?? ($idx + 1),
        ];
    }

    // Aggregate pdf_manifest.json, zip_manifest.json, and existing artifacts_manifest.json
    $privDir = dirname($bpPath);
    $allFiles = [];

    $artManifestPath = $privDir . '/artifacts_manifest.json';
    if (is_file($artManifestPath)) {
        $existing = json_decode((string)file_get_contents($artManifestPath), true);
        if (is_array($existing)) {
            if (isset($existing['files']) && is_array($existing['files'])) {
                $allFiles = array_merge($allFiles, $existing['files']);
            }
            foreach ($existing as $k => $v) {
                if (!in_array($k, ['files', 'artifacts', 'avatars_svg_data_uri', 'summary'], true) && is_array($v) && isset($v['sha256'])) {
                    $allFiles[$k] = $v;
                }
            }
        }
    }

    foreach (['pdf_manifest.json', 'zip_manifest.json'] as $subManifest) {
        $smPath = $privDir . '/' . $subManifest;
        if (is_file($smPath)) {
            $sm = json_decode((string)file_get_contents($smPath), true);
            if (is_array($sm) && isset($sm['files']) && is_array($sm['files'])) {
                $allFiles = array_merge($allFiles, $sm['files']);
            }
        }
    }

    // Also pick up any single-shard pdf_shard_*.json if render_pdfs.php was called directly
    foreach (glob($privDir . '/pdf_shard_*.json') ?: [] as $sf) {
        $sm = json_decode((string)file_get_contents($sf), true);
        if (is_array($sm) && isset($sm['files']) && is_array($sm['files'])) {
            $allFiles = array_merge($allFiles, $sm['files']);
        }
    }

    $allFiles = array_merge($allFiles, $pngEntries);

    $finalManifest = [
        'files' => $allFiles,
        'artifacts' => $allFiles,
        'avatars_svg_data_uri' => $avatarsSvgMap,
    ];
    // Expose every rel_path at the top-level too per Shared Contract #66
    foreach ($allFiles as $relKey => $entryVal) {
        $finalManifest[$relKey] = $entryVal;
    }

    file_put_contents(
        $artManifestPath,
        json_encode($finalManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
    @chown($artManifestPath, 1000);
    @chgrp($artManifestPath, 1000);
    @chmod($artManifestPath, 0600);

    fwrite(
        STDOUT,
        sprintf(
            "[render_avatars] Generated %d SVG data URIs (<480 chars), %d PNG avatars/logos, aggregated %d total entries -> %s\n",
            count($users),
            count($pngEntries),
            count($allFiles),
            $artManifestPath
        )
    );
    fwrite(
        STDOUT,
        json_encode([
            'status' => 'PASS',
            'svg_data_uri_count' => count($users),
            'png_count' => count($pngEntries),
            'total_manifest_entries' => count($allFiles),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
    );
}
