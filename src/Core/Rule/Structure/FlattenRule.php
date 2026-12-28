<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core\Rule\Structure;

use KaririCode\Transformer\Contract\DeclaresParameters;
use KaririCode\Transformer\Contract\TransformationContext;
use KaririCode\Transformer\Contract\TransformationRule;
use KaririCode\Transformer\Exception\InvalidRuleException;

// ── Rule: FlattenRule ────────────────────────────────────────────────
// Turns nested arrays into one level with joined keys.
// ─────────────────────────────────────────────────────────────────────

/**
 * Replaces nested arrays by their leaves, keyed by the path joined with
 * 'separator' ("." unless set): ['a' => ['b' => 1]] becomes
 * ['a.b' => 1]. Empty arrays are leaves and stay. When two paths
 * would end in the same key (a key "a.b" next to ['a' => ['b' => …]]),
 * the array is returned unchanged instead of losing one of them. Each
 * leaf repeats the whole path, so a long key above many leaves makes the
 * result far larger than the input. When the paths of the branches and
 * leaves take more than 32 MiB together, the array is returned unchanged.
 *
 * Preconditions: 'separator' is a non-empty string.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['settings' => ['flatten']]
 *
 * References: ADR-008; SPEC-002 §6.
 *
 * @internal
 */
final readonly class FlattenRule implements TransformationRule, DeclaresParameters
{
    private const int MAX_PATH_BYTES = 33_554_432;

    #[\Override]
    public function transform(mixed $value, TransformationContext $context): mixed
    {
        $separator = $context->stringParameter('separator', '.');

        if ($separator === '') {
            throw InvalidRuleException::separatorEmpty($context->field);
        }

        if (!is_array($value) || self::room(array: $value, prefix: 0, separator: strlen($separator), room: self::MAX_PATH_BYTES) < 0) {
            return $value;
        }

        $leaves = [];

        return self::collect(array: $value, prefix: '', separator: $separator, leaves: $leaves) ? $leaves : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'structure.flatten';
    }

    /**
     * Counts before any path is built, so an array that does not fit takes no memory.
     *
     * @param array<array-key, mixed> $array
     * @param int                     $prefix    the bytes of the path above the array, with its separator
     * @param int                     $separator the bytes of the separator
     * @param int                     $room      the bytes that the paths may still take
     *
     * @return int the bytes left after every branch and leaf, or a negative number when the paths do not fit
     */
    private static function room(array $array, int $prefix, int $separator, int $room): int
    {
        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($array as $key => $item) {
            $path = $prefix + strlen((string) $key);
            $room -= $path;

            if ($room >= 0 && is_array($item) && $item !== []) {
                $room = self::room(array: $item, prefix: $path + $separator, separator: $separator, room: $room);
            }

            if ($room < 0) {
                break;
            }
        }

        return $room;
    }

    /**
     * Adds the leaves to one array in place: joining an array per level
     * would make the work grow with the square of the number of keys.
     *
     * @param array<array-key, mixed> $array
     * @param array<array-key, mixed> $leaves
     *
     * @return bool false when two paths collide
     */
    private static function collect(array $array, string $prefix, string $separator, array &$leaves): bool
    {
        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($array as $key => $item) {
            $path = $prefix . $key;

            if (is_array($item) && $item !== []) {
                if (!self::collect(array: $item, prefix: $path . $separator, separator: $separator, leaves: $leaves)) {
                    return false;
                }
            } elseif (array_key_exists($path, $leaves)) {
                return false;
            } else {
                $leaves += [$path => $item];
            }
        }

        return true;
    }

    #[\Override]
    public function parameterNames(): array
    {
        return ['separator'];
    }
}
