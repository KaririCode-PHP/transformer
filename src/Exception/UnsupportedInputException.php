<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// The processor received something other than an array (code 3440).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input the TransformationProcessor cannot transform: its rules name
 * fields, so the input must be an array of them. The message names the
 * type received, never the value.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\TransformerEngine;
 * use KaririCode\Transformer\Exception\UnsupportedInputException;
 * use KaririCode\Transformer\Integration\TransformationProcessor;
 *
 * $processor = new TransformationProcessor(new TransformerEngine(), ['cpf' => ['cpf_to_digits']]);
 *
 * try {
 *     $processor->process('123.456.789-09');
 * } catch (UnsupportedInputException $refused) {
 *     assert($refused->givenType === 'string');
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004; kariricode/contract Processor.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements TransformerException
{
    /** The debug type of the input the processor cannot take. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self(TransformerCode::UnsupportedInput, "The transformation processor expects an array of fields, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}
