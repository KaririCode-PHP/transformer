<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Event;

// ── Event: TransformationStartedEvent ────────────────────────────────
// Announces a transformation before its first rule runs.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells the observer which fields are about to be transformed and when
 * (Unix time in seconds, with microseconds). It carries field names only,
 * never values.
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
 * use KaririCode\Transformer\Core\TransformerEngine;
 * use KaririCode\Transformer\Event\TransformationStartedEvent;
 *
 * $fields = [];
 * $observer = static function (object $event) use (&$fields): void {
 *     if ($event instanceof TransformationStartedEvent) {
 *         $fields = $event->fields;
 *     }
 * };
 *
 * new TransformerEngine(observer: $observer)->transform(
 *     ['cpf' => '123.456.789-09'],
 *     ['cpf' => ['cpf_to_digits']],
 * );
 *
 * assert($fields === ['cpf']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class TransformationStartedEvent
{
    /**
     * @param list<string> $fields
     */
    public function __construct(
        public array $fields,
        public float $timestamp,
    ) {}
}
