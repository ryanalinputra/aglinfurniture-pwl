<?php

declare(strict_types=1);

namespace App\Support;

use DivisionByZeroError;
use InvalidArgumentException;

/**
 * Pembungkus kalkulasi uang berbasis bcmath (tanpa float) dengan pembulatan ROUND_HALF_UP.
 */
final class Money
{
    public const DEFAULT_SCALE = 2;

    private const EXTRA_DIVISION_SCALE = 8;

    private function __construct() {}

    public static function add(int|string $a, int|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $left = self::parseNumericString($a);
        $right = self::parseNumericString($b);

        $computeScale = max($scale, self::decimalPlaces($left), self::decimalPlaces($right)) + 2;

        return self::roundHalfUp(bcadd($left, $right, $computeScale), $scale);
    }

    public static function sub(int|string $a, int|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $left = self::parseNumericString($a);
        $right = self::parseNumericString($b);

        $computeScale = max($scale, self::decimalPlaces($left), self::decimalPlaces($right)) + 2;

        return self::roundHalfUp(bcsub($left, $right, $computeScale), $scale);
    }

    public static function mul(int|string $a, int|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $left = self::parseNumericString($a);
        $right = self::parseNumericString($b);

        $computeScale = max($scale, self::decimalPlaces($left) + self::decimalPlaces($right)) + 2;

        return self::roundHalfUp(bcmul($left, $right, $computeScale), $scale);
    }

    public static function div(int|string $a, int|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $left = self::parseNumericString($a);
        $right = self::parseNumericString($b);

        $divisorScale = max(self::EXTRA_DIVISION_SCALE, self::decimalPlaces($right));
        if (bccomp($right, '0', $divisorScale) === 0) {
            throw new DivisionByZeroError('Pembagi pada operasi Money::div() tidak boleh nol.');
        }

        $quotient = bcdiv($left, $right, $scale + self::EXTRA_DIVISION_SCALE);

        return self::roundHalfUp($quotient, $scale);
    }

    /**
     * Pembulatan ROUND_HALF_UP (half away from zero) menggunakan bcmath murni.
     */
    public static function roundHalfUp(int|string $value, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $normalized = self::parseNumericString($value);
        $compareScale = max($scale, self::decimalPlaces($normalized)) + 2;
        $halfStep = '0.'.str_repeat('0', $scale).'5';

        $rounded = bccomp($normalized, '0', $compareScale) >= 0
            ? bcadd($normalized, $halfStep, $scale)
            : bcsub($normalized, $halfStep, $scale);

        if (bccomp($rounded, '0', $scale) === 0) {
            return bcadd('0', '0', $scale);
        }

        return $rounded;
    }

    public static function normalize(int|string $value, int $scale = self::DEFAULT_SCALE): string
    {
        return self::roundHalfUp($value, $scale);
    }

    public static function compare(int|string $a, int|string $b, int $scale = self::DEFAULT_SCALE): int
    {
        self::assertValidScale($scale);
        $left = self::roundHalfUp($a, $scale);
        $right = self::roundHalfUp($b, $scale);

        return bccomp($left, $right, $scale);
    }

    public static function isZero(int|string $value, int $scale = self::DEFAULT_SCALE): bool
    {
        return self::compare($value, '0', $scale) === 0;
    }

    public static function isPositive(int|string $value, int $scale = self::DEFAULT_SCALE): bool
    {
        return self::compare($value, '0', $scale) > 0;
    }

    public static function isNegative(int|string $value, int $scale = self::DEFAULT_SCALE): bool
    {
        return self::compare($value, '0', $scale) < 0;
    }

    /**
     * @param  iterable<int|string>  $values
     */
    public static function sum(iterable $values, int $scale = self::DEFAULT_SCALE): string
    {
        self::assertValidScale($scale);
        $total = '0';
        $maxPrecision = $scale;

        foreach ($values as $value) {
            $parsed = self::parseNumericString($value);
            $maxPrecision = max($maxPrecision, self::decimalPlaces($parsed));
            $total = bcadd($total, $parsed, $maxPrecision + 2);
        }

        return self::roundHalfUp($total, $scale);
    }

    /**
     * Format nominal menjadi format Rupiah Indonesia tanpa memakai float/number_format.
     */
    public static function formatRupiah(int|string $amount, bool $withDecimals = false, bool $withPrefix = true): string
    {
        $scale = $withDecimals ? self::DEFAULT_SCALE : 0;
        $rounded = self::roundHalfUp($amount, $scale);

        $isNegative = str_starts_with($rounded, '-');
        $unsigned = $isNegative ? substr($rounded, 1) : $rounded;

        $parts = explode('.', $unsigned, 2);
        $integerPart = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]) ?? $parts[0];
        $formatted = $withDecimals && isset($parts[1])
            ? $integerPart.','.$parts[1]
            : $integerPart;

        $prefix = $withPrefix ? 'Rp ' : '';

        return ($isNegative ? '-' : '').$prefix.$formatted;
    }

    private static function parseNumericString(int|string $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $trimmed) !== 1) {
            throw new InvalidArgumentException("Nilai nominal '{$value}' tidak valid.");
        }

        $sign = '';
        if (str_starts_with($trimmed, '-')) {
            $sign = '-';
            $trimmed = substr($trimmed, 1);
        } elseif (str_starts_with($trimmed, '+')) {
            $trimmed = substr($trimmed, 1);
        }

        if (str_starts_with($trimmed, '.')) {
            $trimmed = '0'.$trimmed;
        }

        return $sign.$trimmed;
    }

    private static function decimalPlaces(string $numeric): int
    {
        $dotPos = strpos($numeric, '.');

        return $dotPos === false ? 0 : strlen($numeric) - $dotPos - 1;
    }

    private static function assertValidScale(int $scale): void
    {
        if ($scale < 0) {
            throw new InvalidArgumentException('Scale desimal tidak boleh negatif.');
        }
    }
}
