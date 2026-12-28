<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core\Rule\Structure;

use KaririCode\Transformer\Contract\DeclaresParameters;
use KaririCode\Transformer\Contract\TransformationContext;
use KaririCode\Transformer\Contract\TransformationRule;
use KaririCode\Transformer\Exception\InvalidRuleException;

// ── Rule: UnflattenRule ──────────────────────────────────────────────
// Turns joined keys back into nested arrays.
// ─────────────────────────────────────────────────────────────────────

/**
 * Splits each key at 'separator' ("." unless set) and nests the value
 * under the parts: ['a.b' => 1, 'a.c' => 2] becomes
 * ['a' => ['b' => 1, 'c' => 2]]. When a key names a value that another
 * key needs as an array (['a' => 1, 'a.b' => 2]), or two keys name the
 * same place, the array is returned unchanged instead of overwriting
 * one with the other. It is unchanged too when a key has more than 512
 * parts, the default depth of JSON, because each part costs an array.
 *
 * Preconditions: 'separator' is a non-empty string.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['form' => ['unflatten']]
 *
 * References: ADR-008; SPEC-002 §6.
 *
 * @internal
 */
final readonly class UnflattenRule implements TransformationRule, DeclaresParameters
{
    private const int MAX_SEGMENTS = 512;

    #[\Override]
    public function transform(mixed $value, TransformationContext $context): mixed
    {
        $separator = $context->stringParameter('separator', '.');

        if ($separator === '') {
            throw InvalidRuleException::separatorEmpty($context->field);
        }

        if (!is_array($value)) {
            return $value;
        }

        $tree = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($value as $key => $item) {
            $segments = explode(separator: $separator, string: (string) $key, limit: self::MAX_SEGMENTS + 1);

            if (count($segments) > self::MAX_SEGMENTS || !self::put(tree: $tree, segments: $segments, item: $item)) {
                return $value;
            }
        }

        return $tree;
    }

    #[\Override]
    public function name(): string
    {
        return 'structure.unflatten';
    }

    /**
     * Writes into the tree in place: a copy for each key would make the
     * work grow with the square of the number of keys.
     *
     * @param array<array-key, mixed> $tree
     * @param non-empty-list<string>  $segments
     *
     * @return bool false when the place is taken
     */
    private static function put(array &$tree, array $segments, mixed $item): bool
    {
        $last = array_pop($segments);
        $branch = &$tree;

        foreach ($segments as $segment) {
            if (!array_key_exists($segment, $branch)) {
                $branch[$segment] = [];
            }

            $branch = self::withoutReference(branch: $branch, segment: $segment);

            if (!is_array($branch[$segment])) {
                return false;
            }

            $branch = &$branch[$segment];
        }

        if (array_key_exists($last, $branch)) {
            return false;
        }

        $branch += [$last => $item];

        return true;
    }

    /**
     * An element that a PHP reference shares with the data of the caller becomes a copy, so that a write
     * into it stays in the tree.
     *
     * @param array<array-key, mixed> $branch
     *
     * @return array<array-key, mixed>
     */
    private static function withoutReference(array $branch, string $segment): array
    {
        // The key as PHP stores it: "1" is the int 1.
        $key = array_key_first([$segment => null]);

        return \ReflectionReference::fromArrayElement($branch, $key) === null ? $branch : array_replace($branch, [$key => $branch[$key]]);
    }

    #[\Override]
    public function parameterNames(): array
    {
        return ['separator'];
    }
}
