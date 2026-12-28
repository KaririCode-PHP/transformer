<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: TransformerException ──────────────────────────────────
// Marks every exception kariricode/transformer throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration or Validation) through its kariricode/exception base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\TransformerEngine;
 * use KaririCode\Transformer\Exception\TransformerCode;
 * use KaririCode\Transformer\Exception\TransformerException;
 *
 * try {
 *     new TransformerEngine()->transform(['cpf' => '1'], ['cpf' => 'cpf_to_digits']);
 * } catch (TransformerException $refused) {
 *     // the rules of a field are a list, even when there is only one
 *     assert($refused->errorCode === TransformerCode::InvalidRuleDefinition);
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004.
 *
 * @api
 */
interface TransformerException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
