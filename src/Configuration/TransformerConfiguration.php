<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Configuration;

// ── Configuration: TransformerConfiguration ──────────────────────────
// Whether the engine records the changes the rules make.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns the record of changes on (the default) or off. Without it, the
 * result still holds the input and the transformed copy; only the list of
 * FieldTransformation entries stays empty, which saves memory on large
 * inputs.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Configuration\TransformerConfiguration;
 * use KaririCode\Transformer\Core\TransformerEngine;
 *
 * $engine = new TransformerEngine(
 *     configuration: new TransformerConfiguration(trackTransformations: false),
 * );
 * $result = $engine->transform(['column' => 'firstName'], ['column' => ['snake_case']]);
 *
 * assert($result->get('column') === 'first_name');
 * assert($result->transformationCount() === 0);
 * ```
 *
 * References: ADR-002; SPEC-001 §8.
 *
 * @api
 */
final readonly class TransformerConfiguration
{
    public function __construct(
        public bool $trackTransformations = true,
    ) {}
}
