<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Event;

use KaririCode\Transformer\Core\Result\TransformationResult;

// ── Event: TransformationCompletedEvent ──────────────────────────────
// Reports a finished transformation and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a transformation and its duration in
 * milliseconds, measured with the monotonic clock. The result holds the
 * input and its transformed copy: log names and counts, not the result
 * itself, where the input may not go.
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
 * use KaririCode\Transformer\Event\TransformationCompletedEvent;
 *
 * $changed = [];
 * $observer = static function (object $event) use (&$changed): void {
 *     if ($event instanceof TransformationCompletedEvent) {
 *         // names only: the result also holds the values
 *         $changed = $event->result->transformedFields();
 *     }
 * };
 *
 * new TransformerEngine(observer: $observer)->transform(
 *     ['column' => 'firstName'],
 *     ['column' => ['snake_case']],
 * );
 *
 * assert($changed === ['column']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class TransformationCompletedEvent
{
    public function __construct(
        public TransformationResult $result,
        public float $durationMs,
    ) {}
}
