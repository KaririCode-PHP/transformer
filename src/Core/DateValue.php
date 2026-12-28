<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use KaririCode\Transformer\Contract\TransformationContext;
use KaririCode\Transformer\Exception\InvalidRuleException;

// ── Core: DateValue ──────────────────────────────────────────────────
// Parses dates strictly, and reads the time zone and the clock of a rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads a date written in a DateTime format, strictly: fields the format
 * does not name are zero instead of the current time, a date PHP would
 * otherwise move (31/02, hour 25), one followed by other characters or
 * text with a NUL byte is not a date, and the date is read in the given time zone unless it
 * names its own. It also reads the 'timezone' parameter (UTC unless set)
 * and the 'now' parameter (the current time unless a DateTimeInterface
 * is given, which keeps rules that depend on today testable).
 *
 * Preconditions: the format uses DateTimeImmutable::createFromFormat()
 * letters.
 *
 * Thread-safety: stateless; parse() reads the last parse errors right
 * after its own call.
 *
 * Side effects: now() reads the system clock when 'now' is absent.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\DateValue;
 *
 * $zone = new DateTimeZone('America/Fortaleza');
 * $due = DateValue::parse('05/03/2026', 'd/m/Y', $zone);
 *
 * assert($due?->format('Y-m-d H:i') === '2026-03-05 00:00');
 * assert(DateValue::parse('31/02/2026', 'd/m/Y', $zone) === null);
 * ```
 *
 * References: PHP manual, DateTimeImmutable::createFromFormat(); ADR-008; SPEC-002 §4.
 *
 * @api
 */
final class DateValue
{
    public static function parse(string $value, string $format, DateTimeZone $zone): ?DateTimeImmutable
    {
        // PHP throws ValueError for a NUL byte instead of reporting a parse error.
        if (str_contains($value, "\0")) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat(format: '!' . $format, datetime: $value, timezone: $zone);

        return $date !== false && DateTimeImmutable::getLastErrors() === false ? $date : null;
    }

    public static function zone(TransformationContext $context): DateTimeZone
    {
        $timezone = $context->stringParameter('timezone', 'UTC');

        try {
            // PHP throws ValueError, not an Exception, for a NUL byte.
            if ($timezone !== '' && !str_contains($timezone, "\0")) {
                return new DateTimeZone($timezone);
            }
        } catch (Exception) {
            // A name DateTimeZone does not know fails like an empty one, below.
        }

        throw InvalidRuleException::timezoneInvalid($context->field);
    }

    public static function now(TransformationContext $context, DateTimeZone $zone): DateTimeImmutable
    {
        /** @var mixed $now Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $now = $context->parameter('now');

        if ($now === null && !$context->hasParameter('now')) {
            return new DateTimeImmutable('now', $zone);
        }

        return $now instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($now)
            : throw InvalidRuleException::nowNotADate(field: $context->field, givenType: get_debug_type($now));
    }
}
