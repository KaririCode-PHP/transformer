<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core\Result;

// ── Result: TransformedObject ────────────────────────────────────────
// A transformed copy of an object, with the result that produced it.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns what AttributeTransformer produced: the object with its
 * #[Transform] properties transformed (a copy when anything changed, the same
 * instance otherwise) and the TransformationResult of its property values.
 *
 * Preconditions: built by AttributeTransformer.
 *
 * Thread-safety: immutable; the object is whatever the change applier
 * returned.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\Result\TransformedObject;
 * use KaririCode\Transformer\Core\TransformerEngine;
 *
 * $customer = new stdClass();
 * $customer->cpf = '12345678909';
 *
 * $result = new TransformerEngine()->transform(
 *     ['cpf' => $customer->cpf],
 *     ['cpf' => [['mask', ['keep_start' => 0, 'keep_end' => 2]]]],
 * );
 * $masked = clone $customer;
 * $masked->cpf = $result->get('cpf');
 *
 * $transformed = new TransformedObject($masked, $result);
 *
 * assert($transformed->object->cpf === '*********09');
 * assert($transformed->result->transformedFields() === ['cpf']);
 * ```
 *
 * References: ADR-003.
 *
 * @api
 */
final readonly class TransformedObject
{
    public function __construct(
        public object $object,
        public TransformationResult $result,
    ) {}
}
