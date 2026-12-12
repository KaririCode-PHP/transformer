<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Contract;

// ── Contract: DeclaresParameters ─────────────────────────────────────
// Names the parameters a rule reads, so a misspelled one is refused.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lists every parameter name a rule reads. While the engine resolves a
 * rule map, before it reads the data, it refuses a definition that
 * passes any other name with an InvalidRuleException (TRF_3407), so
 * ['repeat', ['time' => 3]] fails at once instead of repeating the
 * default twice. Every built-in rule implements it. A custom rule opts
 * in by implementing it too; a rule that does not receives its
 * parameters unchecked, as before.
 *
 * Preconditions: parameterNames() returns the same list on every call,
 * one entry per name the rule reads; an empty list when it reads none.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     final readonly class InitialsRule implements TransformationRule, DeclaresParameters
 *     {
 *         // transform() reads $context->stringParameter('separator', '')
 *
 *         public function parameterNames(): array
 *         {
 *             return ['separator'];
 *         }
 *     }
 *
 * References: ADR-009; SPEC-001 §3, §5.
 *
 * @api
 */
interface DeclaresParameters
{
    /**
     * @return list<string>
     */
    public function parameterNames(): array;
}
