<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Tests\Unit\Core\Rule;

use ArrayObject;
use DateTimeImmutable;
use KaririCode\Transformer\Contract\DeclaresParameters;
use KaririCode\Transformer\Core\InMemoryRuleRegistry;
use KaririCode\Transformer\Exception\TransformerException;
use KaririCode\Transformer\Tests\Support\RecordingContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: DeclaredParametersTest ─────────────────────────────────────
// Each built-in rule declares exactly the parameter names it reads.
// ─────────────────────────────────────────────────────────────────────

final class DeclaredParametersTest extends TestCase
{
    /** Values that reach every branch where a rule reads a parameter. */
    private const array SAMPLES = [
        ' Hello World ', '2024-03-12', '12/03/2024', '2024-03-12 10:00:00', '{"a":1}', "id,name\n1,Ana",
        1_700_000_000, 2.5, -3, true, null, [['id' => 1, 'name' => 'Ana']], ['a' => ['b' => 1], 'a.c' => 2],
    ];

    /**
     * @return iterable<string, array{string}>
     */
    public static function aliases(): iterable
    {
        foreach (InMemoryRuleRegistry::withDefaults()->aliases() as $alias) {
            yield $alias => [$alias];
        }
    }

    #[Test]
    #[DataProvider('aliases')]
    public function aRuleDeclaresTheParametersItReads(string $alias): void
    {
        $rule = InMemoryRuleRegistry::withDefaults()->resolve($alias);
        self::assertInstanceOf(DeclaresParameters::class, $rule);

        /** @var ArrayObject<string, true> $read */
        $read = new ArrayObject();
        // Answers the rules check, so none stops before reading the rest.
        $values = ['field' => 'id', 'map' => ['a' => 'b'], 'now' => new DateTimeImmutable('2026-01-01 00:00:00')];

        foreach (self::SAMPLES as $value) {
            try {
                $rule->transform($value, new RecordingContext(names: $read, values: $values));
            } catch (TransformerException) {
                // A refused answer still shows which names the rule asked for.
            }
        }

        $declared = $rule->parameterNames();
        $asked = array_keys($read->getArrayCopy());
        sort($declared);
        sort($asked);

        self::assertSame($asked, $declared);
        self::assertSame($rule->parameterNames(), array_values(array_unique($rule->parameterNames())));
    }
}
