<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * Pure-PHP Base58BTC encoder/decoder without gmp or bcmath extensions.
 */
final class Base58Btc
{
    public const ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    public static function encode(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }

        $length = strlen($bytes);
        $zeros = 0;
        while ($zeros < $length && ord($bytes[$zeros]) === 0) {
            $zeros++;
        }

        $digits = [];
        for ($i = $zeros; $i < $length; $i++) {
            $carry = ord($bytes[$i]);
            for ($j = 0, $n = count($digits); $j < $n; $j++) {
                $carry += $digits[$j] * 256;
                $digits[$j] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
            while ($carry > 0) {
                $digits[] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
        }

        $encoded = str_repeat('1', $zeros);
        for ($k = count($digits) - 1; $k >= 0; $k--) {
            $encoded .= self::ALPHABET[$digits[$k]];
        }

        return $encoded;
    }

    public static function decode(string $encoded): string
    {
        if ($encoded === '') {
            throw new InvalidArgumentException('INVALID_BASE58BTC');
        }

        $length = strlen($encoded);
        $zeros = 0;
        while ($zeros < $length && $encoded[$zeros] === '1') {
            $zeros++;
        }

        $bytes = [];
        for ($i = $zeros; $i < $length; $i++) {
            $val = strpos(self::ALPHABET, $encoded[$i]);
            if ($val === false) {
                throw new InvalidArgumentException('INVALID_BASE58BTC');
            }
            $carry = $val;
            for ($j = 0, $n = count($bytes); $j < $n; $j++) {
                $carry += $bytes[$j] * 58;
                $bytes[$j] = $carry % 256;
                $carry = intdiv($carry, 256);
            }
            while ($carry > 0) {
                $bytes[] = $carry % 256;
                $carry = intdiv($carry, 256);
            }
        }

        $decoded = str_repeat("\x00", $zeros);
        for ($k = count($bytes) - 1; $k >= 0; $k--) {
            $decoded .= chr($bytes[$k]);
        }

        return $decoded;
    }
}
