<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Canonicalization;

use InvalidArgumentException;
use JsonException;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use stdClass;

/**
 * RFC 8785 JSON Canonicalization Scheme (JCS).
 *
 * Input is restricted to I-JSON values. String code points are preserved without normalization,
 * object names are ordered by UTF-16 code units, and numbers are serialized
 * with ECMAScript-compatible shortest-roundtrip formatting.
 */
final class Rfc8785Canonicalizer implements CanonicalizerInterface
{
    private const MAX_DEPTH = 512;

    public function canonicalize(array $data): string
    {
        return $this->serializeValue($data, 0);
    }

    public function hash(array $data): string
    {
        return hash('sha256', $this->canonicalize($data));
    }

    private function serializeValue(mixed $value, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('RFC 8785 input exceeds the maximum nesting depth.');
        }

        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_string($value)) {
            return $this->serializeString($value);
        }

        if (is_int($value)) {
            return $this->serializeInteger($value);
        }

        if (is_float($value)) {
            return $this->serializeFloat($value);
        }

        if (is_array($value)) {
            return array_is_list($value)
                ? $this->serializeArray($value, $depth)
                : $this->serializeObject($value, $depth);
        }

        if ($value instanceof stdClass) {
            return $this->serializeObject(get_object_vars($value), $depth);
        }

        throw new InvalidArgumentException(
            'Unsupported RFC 8785 value type: ' . get_debug_type($value)
        );
    }

    /** @param array<int,mixed> $items */
    private function serializeArray(array $items, int $depth): string
    {
        $serialized = [];
        foreach ($items as $item) {
            $serialized[] = $this->serializeValue($item, $depth + 1);
        }

        return '[' . implode(',', $serialized) . ']';
    }

    /** @param array<int|string,mixed> $object */
    private function serializeObject(array $object, int $depth): string
    {
        $members = [];
        $seen = [];

        foreach ($object as $name => $value) {
            $name = (string) $name;
            $this->assertValidUtf8($name);

            if (isset($seen[$name])) {
                throw new InvalidArgumentException('RFC 8785 objects must not contain duplicate names.');
            }
            $seen[$name] = true;
            $members[] = [
                'name' => $name,
                'utf16' => mb_convert_encoding($name, 'UTF-16BE', 'UTF-8'),
                'value' => $value,
            ];
        }

        usort(
            $members,
            static fn (array $left, array $right): int => strcmp($left['utf16'], $right['utf16'])
        );

        $serialized = [];
        foreach ($members as $member) {
            $serialized[] = $this->serializeString($member['name'])
                . ':'
                . $this->serializeValue($member['value'], $depth + 1);
        }

        return '{' . implode(',', $serialized) . '}';
    }

    private function serializeString(string $value): string
    {
        $this->assertValidUtf8($value);

        $flags = JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_THROW_ON_ERROR;

        if (defined('JSON_UNESCAPED_LINE_TERMINATORS')) {
            $flags |= JSON_UNESCAPED_LINE_TERMINATORS;
        }

        try {
            return json_encode($value, $flags);
        } catch (JsonException $error) {
            throw new InvalidArgumentException(
                'String is not valid RFC 8785 JSON data.',
                0,
                $error
            );
        }
    }

    private function assertValidUtf8(string $value): void
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException('RFC 8785 strings must contain valid Unicode.');
        }
    }

    private function serializeInteger(int $value): string
    {
        $asFloat = (float) $value;

        if ((int) $asFloat !== $value) {
            throw new InvalidArgumentException(
                'RFC 8785 numbers must be exactly representable as IEEE-754 doubles.'
            );
        }

        return $this->serializeFloat($asFloat);
    }

    private function serializeFloat(float $value): string
    {
        if (is_nan($value) || is_infinite($value)) {
            throw new InvalidArgumentException('NaN and Infinity are not valid RFC 8785 numbers.');
        }

        if ($value == 0.0) {
            return '0';
        }

        $negative = $value < 0.0;
        $token = $this->shortestRoundTripToken($negative ? -$value : $value);
        $exponent = 0;

        $exponentPosition = strpos($token, 'e');
        if ($exponentPosition === false) {
            $exponentPosition = strpos($token, 'E');
        }
        if ($exponentPosition !== false) {
            $exponent = (int) substr($token, $exponentPosition + 1);
            $token = substr($token, 0, $exponentPosition);
        }

        $pointPosition = strpos($token, '.');
        if ($pointPosition === false) {
            $integerPart = $token;
            $fractionPart = '';
        } else {
            $integerPart = substr($token, 0, $pointPosition);
            $fractionPart = substr($token, $pointPosition + 1);
        }

        if ($integerPart === '' || !ctype_digit($integerPart)
            || ($fractionPart !== '' && !ctype_digit($fractionPart))) {
            throw new InvalidArgumentException('PHP produced an invalid shortest-roundtrip token.');
        }

        $digits = $integerPart . $fractionPart;
        $decimalPoint = strlen($integerPart) + $exponent;

        while (strlen($digits) > 1 && $digits[0] === '0') {
            $digits = substr($digits, 1);
            $decimalPoint--;
        }
        while (strlen($digits) > 1 && $digits[strlen($digits) - 1] === '0') {
            $digits = substr($digits, 0, -1);
        }

        if ($decimalPoint > -6 && $decimalPoint <= 21) {
            if ($decimalPoint <= 0) {
                $formatted = '0.' . str_repeat('0', -$decimalPoint) . $digits;
            } elseif ($decimalPoint >= strlen($digits)) {
                $formatted = $digits . str_repeat('0', $decimalPoint - strlen($digits));
            } else {
                $formatted = substr($digits, 0, $decimalPoint)
                    . '.'
                    . substr($digits, $decimalPoint);
            }
        } else {
            $formatted = $digits[0];
            if (strlen($digits) > 1) {
                $formatted .= '.' . substr($digits, 1);
            }

            $scientificExponent = $decimalPoint - 1;
            $formatted .= 'e'
                . ($scientificExponent >= 0 ? '+' : '')
                . (string) $scientificExponent;
        }

        return ($negative ? '-' : '') . $formatted;
    }

    private function shortestRoundTripToken(float $value): string
    {
        $previousPrecision = ini_get('serialize_precision');
        if ($previousPrecision === false) {
            throw new InvalidArgumentException('Unable to read PHP serialize_precision.');
        }

        $changed = $previousPrecision === '-1'
            || ini_set('serialize_precision', '-1') !== false;
        if (!$changed) {
            throw new InvalidArgumentException(
                'RFC 8785 requires PHP shortest-roundtrip float serialization.'
            );
        }

        try {
            return json_encode($value, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new InvalidArgumentException(
                'Unable to serialize an RFC 8785 number.',
                0,
                $error
            );
        } finally {
            if ($previousPrecision !== '-1') {
                ini_set('serialize_precision', $previousPrecision);
            }
        }
    }
}
