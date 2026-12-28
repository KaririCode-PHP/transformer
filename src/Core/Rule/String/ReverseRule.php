<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core\Rule\String;

use KaririCode\Transformer\Contract\DeclaresParameters;
use KaririCode\Transformer\Contract\TransformationContext;
use KaririCode\Transformer\Contract\TransformationRule;

// ── Rule: ReverseRule ────────────────────────────────────────────────
// Reverses a string, character cluster by cluster.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reverses the order of the user-perceived characters (Unicode extended
 * grapheme clusters), so accented letters, flags and emoji sequences
 * stay whole: "ação" becomes "oãça". Invalid UTF-8 bytes become "?"
 * first.
 *
 * Preconditions: none; other types are returned unchanged.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['palindrome_check' => ['reverse']]
 *
 * References: Unicode UAX #29 (grapheme clusters); SPEC-002 §1.
 *
 * @internal
 */
final readonly class ReverseRule implements TransformationRule, DeclaresParameters
{
    /**
     * One character cluster. A flag followed by another regional indicator
     * is matched by itself: \X counts back over the whole run of
     * indicators at each match, so a long run took quadratic time.
     */
    private const string CLUSTER = '/[\x{1F1E6}-\x{1F1FF}]{2}(?=[\x{1F1E6}-\x{1F1FF}])|\X/u';

    #[\Override]
    public function transform(mixed $value, TransformationContext $context): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        preg_match_all(pattern: self::CLUSTER, subject: mb_scrub($value, 'UTF-8'), matches: $clusters);

        return implode('', array_reverse($clusters[0]));
    }

    #[\Override]
    public function name(): string
    {
        return 'string.reverse';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
