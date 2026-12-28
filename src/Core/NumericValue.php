<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core;

// ── Core: NumericValue ───────────────────────────────────────────────
// Reads numbers out of values, integers kept as integers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads ints, finite floats and numeric strings as numbers, keeping
 * integers as ints (" 12 " is 12; "1.5", "1e3" and "012" are floats);
 * booleans, INF, NAN and other strings are not numbers. integer() reads
 * the integral ones as int, when they fit: 42.0 and "1e3" do, 1.5 and
 * 1e30 do not, nor does text with digits that a float drops, such as
 * "9007199254740993.0".
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\NumericValue;
 *
 * assert(NumericValue::of(' 12 ') === 12);
 * assert(NumericValue::of('1.5') === 1.5);
 * assert(NumericValue::integer('1e3') === 1000);
 * assert(NumericValue::of('12 units') === null);
 * ```
 *
 * References: PHP manual, numeric strings; ADR-008; SPEC-002 §5.
 *
 * @api
 */
final class NumericValue
{
    public static function of(mixed $value): int|float|null
    {
        if (is_string($value) && is_numeric($value)) {
            $value = filter_var(value: $value, filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE) ?? (float) $value;
        }

        if (is_int($value) || (is_float($value) && is_finite($value))) {
            return $value;
        }

        return null;
    }

    public static function integer(mixed $value): ?int
    {
        $number = self::of($value);

        if (is_float($number) && fmod($number, 1.0) === 0.0 && $number >= -9.2233720368547758E18 && $number < 9.2233720368547758E18) {
            return is_string($value) && !self::holdsEveryDigit((int) $number, $value) ? null : (int) $number;
        }

        return is_int($number) ? $number : null;
    }

    /** Compares the digits without the zeros around them, which only place the decimal point. */
    private static function holdsEveryDigit(int $integer, string $text): bool
    {
        $mantissa = explode('e', strtolower($text))[0];

        return trim((string) $integer, '-0') === trim(str_replace(search: '.', replace: '', subject: $mantissa), " \t\n\r\v\f+-0");
    }
}
