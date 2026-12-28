<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: InvalidRuleException ──────────────────────────────────
// A rule is defined, registered or configured wrongly (codes 3401–3407).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how rules are written down: an alias registered
 * twice or never registered, a rule definition that is neither an alias,
 * a TransformationRule nor [rule, parameters], a parameter a rule needs and
 * did not get or got with the wrong type, a parameter name the rule does
 * not read, named arguments on #[Transform]. Transformation never fails
 * because of the input, so every exception here is the application's
 * mistake.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Transformer\Core\TransformerEngine;
 * use KaririCode\Transformer\Exception\InvalidRuleException;
 * use KaririCode\Transformer\Exception\TransformerCode;
 *
 * try {
 *     new TransformerEngine()->transform(['column' => 'firstName'], ['column' => ['snake_cse']]);
 * } catch (InvalidRuleException $refused) {
 *     assert($refused->errorCode === TransformerCode::UnknownRuleAlias);
 *     assert($refused->alias === 'snake_cse');
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements TransformerException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The least value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The name of a rule given a parameter it does not take. */
    public private(set) ?string $ruleName = null;

    /** @var list<string> The parameters that rule takes. */
    public private(set) array $known = [];

    /** The attribute that was given named arguments. */
    public private(set) ?string $attribute = null;

    /** @var list<string> The named arguments the attribute does not take. */
    public private(set) array $names = [];

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self(TransformerCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self(TransformerCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }

    public static function emptyAlias(): self
    {
        return new self(TransformerCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a TransformationRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a TransformationRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self(TransformerCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotANumber(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a finite number, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a boolean, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterBelowMinimum(string $field, string $parameter, int $minimum): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer of {$minimum} or more.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;

        return $invalid;
    }

    public static function nowNotADate(string $field, string $givenType): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "now" of a rule on field ' . self::quote($field) . " must be a DateTimeInterface, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'now';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function depthOutOfRange(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "depth" of a rule on field ' . self::quote($field) . ' must be an integer from 1 to 2147483647.');
        $invalid->field = $field;
        $invalid->parameter = 'depth';

        return $invalid;
    }

    public static function separatorEmpty(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "separator" of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = 'separator';

        return $invalid;
    }

    public static function renameMapInvalid(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "map" of a rule on field ' . self::quote($field) . ' must be a non-empty map of keys to new names.');
        $invalid->field = $field;
        $invalid->parameter = 'map';

        return $invalid;
    }

    public static function enclosureSameAsSeparator(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "enclosure" of a rule on field ' . self::quote($field) . ' must be a character other than the separator.');
        $invalid->field = $field;
        $invalid->parameter = 'enclosure';

        return $invalid;
    }

    public static function csvCharacterInvalid(string $field, string $parameter): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be one single-byte character other than a line break.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function timezoneInvalid(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "timezone" of a rule on field ' . self::quote($field) . ' must be a time zone identifier.');
        $invalid->field = $field;
        $invalid->parameter = 'timezone';

        return $invalid;
    }

    public static function maskCharInvalid(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "char" of a rule on field ' . self::quote($field) . ' must be one character.');
        $invalid->field = $field;
        $invalid->parameter = 'char';

        return $invalid;
    }

    public static function jsonFlagsPartialOutput(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "flags" of a rule on field ' . self::quote($field) . ' must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR, which writes null for what it cannot encode.');
        $invalid->field = $field;
        $invalid->parameter = 'flags';

        return $invalid;
    }

    public static function hashAlgorithmUnknown(string $field): self
    {
        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter "algo" of a rule on field ' . self::quote($field) . ' must be an algorithm hash_algos() lists.');
        $invalid->field = $field;
        $invalid->parameter = 'algo';

        return $invalid;
    }

    /**
     * @param list<string> $known the parameter names the rule reads
     */
    public static function parameterNotTaken(string $field, string $ruleName, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(TransformerCode::UnknownRuleParameter, 'The rule ' . self::quote($ruleName) . ' on field ' . self::quote($field) . " was given a parameter it does not take; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $ruleName;
        $unknown->known = $known;

        return $unknown;
    }

    /**
     * @param list<string> $names
     */
    public static function namedArguments(string $attribute, array $names): self
    {
        $invalid = new self(TransformerCode::NamedAttributeArguments, "#[{$attribute}] takes no named arguments (" . implode(', ', $names) . "); pass parameters as ['alias', ['parameter' => value]].");
        $invalid->attribute = $attribute;
        $invalid->names = $names;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as rulesNotAList() (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidDefinition(string $field, string $reason): self
    {
        $invalid = new self(TransformerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
        $invalid->field = $field;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as parameterNotAnInteger(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        $invalid = new self(TransformerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use parameterNotTaken(), which does not repeat the rejected parameter (Specification 4.8.1 §8.4, E-047; ADR-010).
     *
     * @param list<string> $known the parameter names the rule reads
     */
    public static function unknownParameter(string $field, string $rule, string $parameter, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(TransformerCode::UnknownRuleParameter, 'The rule ' . self::quote($rule) . ' on field ' . self::quote($field) . ' has no parameter ' . self::quote($parameter) . "; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $rule;
        $unknown->parameter = $parameter;
        $unknown->known = $known;

        return $unknown;
    }
}
