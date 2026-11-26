<?php

declare(strict_types=1);

/**
 * test_m9_rfc8785_conformance.php — Standards Conformance Test for RFC 8785 (JCS)
 * 
 * Evaluates Rfc8785Canonicalizer against recognized IETF RFC 8785 / JCS requirements:
 * - Deterministic UTF-16 code unit property key sorting
 * - Preservation of raw Unicode strings (NO automatic NFC mutation)
 * - IEEE-754 number serialization (integer doubles, negative-zero -0 -> 0)
 * - Unescaped forward slashes and valid UTF-8
 * - Whitespace elimination and hash determinism
 */

require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';

use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;

$canonicalizer = new Rfc8785Canonicalizer();

$passed = 0;
$failed = 0;
$results = [];

function runCase(string $name, callable $fn): void {
    global $passed, $failed, $results;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $results[] = ['case' => $name, 'status' => 'PASS'];
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $results[] = ['case' => $name, 'status' => 'FAIL', 'error' => $e->getMessage()];
        $failed++;
    }
}

function assertCanonical(string $expected, string $actual, string $msg): void {
    if ($expected !== $actual) {
        throw new \RuntimeException("{$msg}. Expected [{$expected}], got [{$actual}]");
    }
}

echo "============================================================\n";
echo " SMART-THESIS: RFC 8785 (JCS) STANDARDS CONFORMANCE SUITE\n";
echo "============================================================\n\n";

runCase("JCS-01: Simple object member sorting (lexicographical ASCII)", function () use ($canonicalizer): void {
    $input = ['z' => 1, 'a' => 2, 'm' => 3];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"a":2,"m":3,"z":1}', $res, "Member keys must sort lexicographically");
});

runCase("JCS-02: Nested objects recursive key ordering", function () use ($canonicalizer): void {
    $input = [
        'user' => ['name' => 'Alice', 'age' => 30],
        'auth' => ['role' => 'admin', 'active' => true]
    ];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"auth":{"active":true,"role":"admin"},"user":{"age":30,"name":"Alice"}}', $res, "Nested objects must be recursively ordered");
});

runCase("JCS-03: Array order preservation with inner object sorting", function () use ($canonicalizer): void {
    $input = [
        'items' => [
            ['b' => 2, 'a' => 1],
            ['d' => 4, 'c' => 3]
        ]
    ];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"items":[{"a":1,"b":2},{"c":3,"d":4}]}', $res, "Array element order must be preserved");
});

runCase("JCS-04: Unicode preservation — JCS does NOT alter normalization form", function () use ($canonicalizer): void {
    // RFC 8785 Section 3.2.2.2: Parsed string data MUST NOT be converted or mutated between NFC and NFD
    $decomposed = "e\xCC\x81"; // 'e' + combining acute accent U+0301 (2 code points, NFD)
    $precomposed = "\xC3\xA9"; // precomposed 'é' U+00E9 (1 code point, NFC)

    $resDec = $canonicalizer->canonicalize(['text' => $decomposed]);
    $resPre = $canonicalizer->canonicalize(['text' => $precomposed]);

    // They must NOT be altered into identical strings by JCS canonicalization
    assertCanonical('{"text":"' . $decomposed . '"}', $resDec, "Decomposed Unicode must remain decomposed");
    assertCanonical('{"text":"' . $precomposed . '"}', $resPre, "Precomposed Unicode must remain precomposed");
    if ($resDec === $resPre) {
        throw new \RuntimeException("JCS must not alter Unicode normalization forms into the same string");
    }
});

runCase("JCS-05: Unescaped forward slashes and UTF-8 characters", function () use ($canonicalizer): void {
    $input = ['url' => 'https://smart-thesis.edu.vn/api/v1/verify', 'lang' => 'tiếng Việt'];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"lang":"tiếng Việt","url":"https://smart-thesis.edu.vn/api/v1/verify"}', $res, "Forward slashes and UTF-8 characters must remain unescaped");
});

runCase("JCS-06: Zero structural whitespace", function () use ($canonicalizer): void {
    $input = ['a' => [1, 2, 3], 'b' => 'test'];
    $res = $canonicalizer->canonicalize($input);
    if (str_contains($res, ' ') || str_contains($res, "\n") || str_contains($res, "\t")) {
        throw new \RuntimeException("Canonical JSON must contain zero whitespace between tokens");
    }
});

runCase("JCS-07: Non-finite float rejection (NaN & Infinity)", function () use ($canonicalizer): void {
    $hasRejected = false;
    try {
        $canonicalizer->canonicalize(['val' => NAN]);
    } catch (\InvalidArgumentException $e) {
        $hasRejected = true;
    }
    if (!$hasRejected) {
        throw new \RuntimeException("Must throw InvalidArgumentException on NaN");
    }
});

runCase("JCS-08: Booleans, integers, and null primitive representation", function () use ($canonicalizer): void {
    $input = ['c_bool' => true, 'a_null' => null, 'b_false' => false, 'd_num' => 100];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"a_null":null,"b_false":false,"c_bool":true,"d_num":100}', $res, "Primitives must be standard lowercase JSON");
});

runCase("JCS-09: Number serialization — integer doubles and negative-zero normalization", function () use ($canonicalizer): void {
    // RFC 8785 Section 3.2.2.3:
    // - Negative zero (-0) MUST serialize as 0
    // - Integer doubles (10.0) format as integers (10)
    // - Fractional floats (8.75) preserve standard representation
    $input = [
        'int_double' => 10.0,
        'neg_zero'   => -0.0,
        'pos_zero'   => 0.0,
        'score'      => 8.75
    ];
    $res = $canonicalizer->canonicalize($input);
    assertCanonical('{"int_double":10,"neg_zero":0,"pos_zero":0,"score":8.75}', $res, "Numbers must follow RFC 8785 rules");
});

runCase("JCS-10: UTF-16 code unit property key sorting (astral plane vs BMP)", function () use ($canonicalizer): void {
    // RFC 8785 Section 3.2.3: Keys are sorted by UTF-16 code units.
    // U+FFFF (BMP) has UTF-16 code unit 0xFFFF.
    // U+10000 (astral) has UTF-16 surrogate pair 0xD800 0xDC00.
    // In UTF-16 code unit sorting: 0xD800 < 0xFFFF, so U+10000 MUST sort BEFORE U+FFFF.
    // (In raw UTF-8 byte sorting: \xEF\xBF\xBF < \xF0\x90\x80\x80, so U+FFFF would sort before U+10000).
    $bmpKey = "\xEF\xBF\xBF";      // U+FFFF
    $astralKey = "\xF0\x90\x80\x80"; // U+10000
    
    $input = [
        $bmpKey => 'bmp_val',
        $astralKey => 'astral_val'
    ];
    $res = $canonicalizer->canonicalize($input);
    $expected = '{"' . $astralKey . '":"astral_val","' . $bmpKey . '":"bmp_val"}';
    assertCanonical($expected, $res, "Astral key (surrogate pair 0xD800) must sort before BMP key 0xFFFF");
});

runCase("JCS-11: Deterministic SHA-256 hash idempotency", function () use ($canonicalizer): void {
    $data1 = ['title' => 'Khóa luận', 'grade' => 9.5, 'status' => 'APPROVED'];
    $data2 = ['status' => 'APPROVED', 'title' => 'Khóa luận', 'grade' => 9.5];

    $h1 = $canonicalizer->hash($data1);
    $h2 = $canonicalizer->hash($data2);

    assertCanonical($h1, $h2, "Hashes of differently ordered objects must be bit-identical");
});

function rfc8785DoubleFromHex(string $hex): float {
    $bytes = hex2bin($hex);
    if ($bytes === false) {
        throw new RuntimeException('Invalid IEEE-754 fixture.');
    }

    $unpacked = unpack('Evalue', $bytes);
    if (!is_array($unpacked) || !isset($unpacked['value'])) {
        throw new RuntimeException('Unable to decode IEEE-754 fixture.');
    }

    return $unpacked['value'];
}

$officialVectors = require __DIR__ . '/fixtures/rfc8785_official_vectors.php';

runCase("JCS-12: Official RFC 8785 Section 3.2.2 canonical example", function () use ($canonicalizer, $officialVectors): void {
    $fixture = $officialVectors['section_3_2_2'];
    $input = json_decode($fixture['input_json'], true, 512, JSON_THROW_ON_ERROR);
    assertCanonical(
        $fixture['canonical_json'],
        $canonicalizer->canonicalize($input),
        "Official Section 3.2.2 bytes must match"
    );
});

runCase("JCS-13: Official RFC 8785 Section 3.2.3 Unicode key order", function () use ($canonicalizer, $officialVectors): void {
    $fixture = $officialVectors['section_3_2_3_sorting'];
    $input = json_decode($fixture['input_json'], true, 512, JSON_THROW_ON_ERROR);
    $canonical = $canonicalizer->canonicalize($input);
    $ordered = json_decode($canonical, true, 512, JSON_THROW_ON_ERROR);
    if (array_values($ordered) !== $fixture['value_order']) {
        throw new RuntimeException('Official UTF-16 property ordering differs.');
    }
});

runCase("JCS-14: Official RFC 8785 Appendix B finite number vectors", function () use ($canonicalizer, $officialVectors): void {
    foreach ($officialVectors['appendix_b'] as [$hex, $expected, $comment]) {
        $number = rfc8785DoubleFromHex($hex);
        assertCanonical(
            '[' . $expected . ']',
            $canonicalizer->canonicalize([$number]),
            "Appendix B mismatch for {$hex} ({$comment})"
        );
    }
});

runCase("JCS-15: Official RFC 8785 Appendix B rejects non-finite numbers", function () use ($canonicalizer, $officialVectors): void {
    foreach ($officialVectors['appendix_b_non_finite'] as [$hex, $comment]) {
        $number = rfc8785DoubleFromHex($hex);
        try {
            $canonicalizer->canonicalize([$number]);
        } catch (InvalidArgumentException) {
            continue;
        }

        throw new RuntimeException("Appendix B {$comment} fixture was not rejected.");
    }
});

runCase("JCS-16: ECMAScript exponent and threshold formatting", function () use ($canonicalizer): void {
    assertCanonical(
        '[1e+30,100000000000000000000,1e+21,0.000001,1e-7]',
        $canonicalizer->canonicalize([1.0e+30, 1.0e+20, 1.0e+21, 1.0e-6, 1.0e-7]),
        'ECMAScript threshold formatting differs'
    );
});

runCase("JCS-17: String escaping preserves non-control Unicode and rejects invalid UTF-8", function () use ($canonicalizer): void {
    $lineSeparator = "\xE2\x80\xA8";
    assertCanonical(
        '{"line":"before' . $lineSeparator . 'after"}',
        $canonicalizer->canonicalize(['line' => 'before' . $lineSeparator . 'after']),
        'U+2028 must be emitted as-is'
    );

    try {
        $canonicalizer->canonicalize(['invalid' => "\xC3\x28"]);
    } catch (InvalidArgumentException) {
        return;
    }

    throw new RuntimeException('Invalid UTF-8 was not rejected.');
});

runCase("JCS-18: Non-I-JSON PHP integers fail closed", function () use ($canonicalizer): void {
    try {
        $canonicalizer->canonicalize(['unsafe' => 9007199254740993]);
    } catch (InvalidArgumentException) {
        return;
    }

    throw new RuntimeException('An integer not exactly representable as binary64 was accepted.');
});

echo "\n============================================================\n";
echo "RFC 8785 CONFORMANCE RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
