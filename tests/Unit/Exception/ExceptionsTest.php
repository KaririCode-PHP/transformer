<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Transformer\Exception\ConfigurationException;
use KaririCode\Transformer\Exception\InvalidRuleException;
use KaririCode\Transformer\Exception\TransformerCode;
use KaririCode\Transformer\Exception\TransformerException;
use KaririCode\Transformer\Exception\UnsupportedInputException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Each named constructor: its code, its family, its message, its data.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(TransformerCode::class)]
#[CoversClass(InvalidRuleException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(UnsupportedInputException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, TransformerCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate alias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('snake_case'), TransformerCode::DuplicateRuleAlias, Configuration::class, 'A rule is already registered under the alias "snake_case".'];
        yield 'unknown alias' => [static fn(): Throwable => InvalidRuleException::unknownAlias("sna\nke"), TransformerCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "sna\\nke".'];
        yield 'invalid definition' => [static fn(): Throwable => InvalidRuleException::invalidDefinition('name', 'a reason'), TransformerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "name": a reason.'];
        yield 'empty alias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), TransformerCode::InvalidRuleDefinition, Configuration::class, 'A rule alias must not be empty.'];
        yield 'missing parameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('items', 'field'), TransformerCode::MissingRuleParameter, Configuration::class, 'A rule on field "items" needs the parameter "field".'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'price', parameter: 'decimals', expected: 'an integer', given: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "decimals" of a rule on field "price" must be an integer, string given.'];
        yield 'invalid parameter, nothing given' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'card', parameter: 'char', expected: 'one character'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "char" of a rule on field "card" must be one character.'];
        yield 'unknown parameter' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'divider', rule: 'string.repeat', parameter: 'time', known: ['times', 'separator']), TransformerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.repeat" on field "divider" has no parameter "time"; it takes "times", "separator".'];
        yield 'unknown parameter, none taken' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'column', rule: 'string.snake_case', parameter: "lo\ncale", known: []), TransformerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.snake_case" on field "column" has no parameter "lo\\ncale"; it takes no parameters.'];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), TransformerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), TransformerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": a rule is an alias, a TransformationRule, or [alias or rule, parameters].'];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), TransformerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the first item names the rule, by alias or as a TransformationRule.'];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), TransformerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the parameters of a rule are a map of names to values.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'f', parameter: 'times', givenType: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "times" of a rule on field "f" must be an integer, string given.'];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'f', parameter: 'rate', givenType: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "rate" of a rule on field "f" must be a finite number, string given.'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'f', parameter: 'separator', givenType: 'int'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "separator" of a rule on field "f" must be a string, int given.'];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean(field: 'f', parameter: 'header', givenType: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "header" of a rule on field "f" must be a boolean, string given.'];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'f', parameter: 'map', givenType: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "map" of a rule on field "f" must be an array, string given.'];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum(field: 'f', parameter: 'times', minimum: 0), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "times" of a rule on field "f" must be an integer of 0 or more.'];
        yield 'nowNotADate' => [static fn(): Throwable => InvalidRuleException::nowNotADate(field: 'f', givenType: 'string'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "now" of a rule on field "f" must be a DateTimeInterface, string given.'];
        yield 'depthOutOfRange' => [static fn(): Throwable => InvalidRuleException::depthOutOfRange('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "depth" of a rule on field "f" must be an integer from 1 to 2147483647.'];
        yield 'separatorEmpty' => [static fn(): Throwable => InvalidRuleException::separatorEmpty('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "separator" of a rule on field "f" must be a non-empty string.'];
        yield 'renameMapInvalid' => [static fn(): Throwable => InvalidRuleException::renameMapInvalid('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "map" of a rule on field "f" must be a non-empty map of keys to new names.'];
        yield 'enclosureSameAsSeparator' => [static fn(): Throwable => InvalidRuleException::enclosureSameAsSeparator('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "enclosure" of a rule on field "f" must be a character other than the separator.'];
        yield 'csvCharacterInvalid' => [static fn(): Throwable => InvalidRuleException::csvCharacterInvalid(field: 'f', parameter: 'separator'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "separator" of a rule on field "f" must be one single-byte character other than a line break.'];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "timezone" of a rule on field "f" must be a time zone identifier.'];
        yield 'maskCharInvalid' => [static fn(): Throwable => InvalidRuleException::maskCharInvalid('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "char" of a rule on field "f" must be one character.'];
        yield 'jsonFlagsPartialOutput' => [static fn(): Throwable => InvalidRuleException::jsonFlagsPartialOutput('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "flags" of a rule on field "f" must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR, which writes null for what it cannot encode.'];
        yield 'hashAlgorithmUnknown' => [static fn(): Throwable => InvalidRuleException::hashAlgorithmUnknown('f'), TransformerCode::InvalidRuleParameter, Configuration::class, 'The parameter "algo" of a rule on field "f" must be an algorithm hash_algos() lists.'];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.repeat', known: ['times', 'separator']), TransformerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.repeat" on field "f" was given a parameter it does not take; it takes "times", "separator".'];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.lower', known: []), TransformerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.lower" on field "f" was given a parameter it does not take; it takes no parameters.'];
        yield 'named arguments' => [static fn(): Throwable => InvalidRuleException::namedArguments('Transform', ['times']), TransformerCode::NamedAttributeArguments, Configuration::class, "#[Transform] takes no named arguments (times); pass parameters as ['alias', ['parameter' => value]]."];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding('App\\Service', 'string'), TransformerCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to string, which is not an instance of it.'];
        yield 'unsupported input' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), TransformerCode::UnsupportedInput, Validation::class, 'The transformation processor expects an array of fields, string given.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, TransformerCode $code, string $family, string $message): void
    {
        $exception = $build();
        self::assertInstanceOf(TransformerException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[TRF_{$code->value}] {$message}", $exception->getMessage());
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-010).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'duplicateAlias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('trim'), ['alias' => 'trim']];
        yield 'unknownAlias' => [static fn(): Throwable => InvalidRuleException::unknownAlias('trim'), ['alias' => 'trim']];
        yield 'emptyAlias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), []];
        yield 'missingParameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('f', 'times'), ['field' => 'f', 'parameter' => 'times']];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ['field' => 'a.b']];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ['field' => 'a.b']];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ['field' => 'a.b']];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ['field' => 'a.b']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'f', parameter: 'times', givenType: 'string'), ['field' => 'f', 'parameter' => 'times', 'givenType' => 'string']];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'f', parameter: 'rate', givenType: 'string'), ['field' => 'f', 'parameter' => 'rate', 'givenType' => 'string']];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'f', parameter: 'separator', givenType: 'int'), ['field' => 'f', 'parameter' => 'separator', 'givenType' => 'int']];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean(field: 'f', parameter: 'header', givenType: 'string'), ['field' => 'f', 'parameter' => 'header', 'givenType' => 'string']];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'f', parameter: 'map', givenType: 'string'), ['field' => 'f', 'parameter' => 'map', 'givenType' => 'string']];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum(field: 'f', parameter: 'times', minimum: 0), ['field' => 'f', 'parameter' => 'times', 'minimum' => 0]];
        yield 'nowNotADate' => [static fn(): Throwable => InvalidRuleException::nowNotADate(field: 'f', givenType: 'string'), ['field' => 'f', 'parameter' => 'now', 'givenType' => 'string']];
        yield 'depthOutOfRange' => [static fn(): Throwable => InvalidRuleException::depthOutOfRange('f'), ['field' => 'f', 'parameter' => 'depth']];
        yield 'separatorEmpty' => [static fn(): Throwable => InvalidRuleException::separatorEmpty('f'), ['field' => 'f', 'parameter' => 'separator']];
        yield 'renameMapInvalid' => [static fn(): Throwable => InvalidRuleException::renameMapInvalid('f'), ['field' => 'f', 'parameter' => 'map']];
        yield 'enclosureSameAsSeparator' => [static fn(): Throwable => InvalidRuleException::enclosureSameAsSeparator('f'), ['field' => 'f', 'parameter' => 'enclosure']];
        yield 'csvCharacterInvalid' => [static fn(): Throwable => InvalidRuleException::csvCharacterInvalid(field: 'f', parameter: 'separator'), ['field' => 'f', 'parameter' => 'separator']];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('f'), ['field' => 'f', 'parameter' => 'timezone']];
        yield 'maskCharInvalid' => [static fn(): Throwable => InvalidRuleException::maskCharInvalid('f'), ['field' => 'f', 'parameter' => 'char']];
        yield 'jsonFlagsPartialOutput' => [static fn(): Throwable => InvalidRuleException::jsonFlagsPartialOutput('f'), ['field' => 'f', 'parameter' => 'flags']];
        yield 'hashAlgorithmUnknown' => [static fn(): Throwable => InvalidRuleException::hashAlgorithmUnknown('f'), ['field' => 'f', 'parameter' => 'algo']];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.repeat', known: ['times', 'separator']), ['field' => 'f', 'ruleName' => 'string.repeat', 'known' => ['times', 'separator']]];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.lower', known: []), ['field' => 'f', 'ruleName' => 'string.lower']];
        yield 'namedArguments' => [static fn(): Throwable => InvalidRuleException::namedArguments(attribute: 'Transform', names: ['times']), ['attribute' => 'Transform', 'names' => ['times']]];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && '' !== $value && [] !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextOrRepeatAParameterAreDeprecated(): void
    {
        foreach (['invalidDefinition', 'invalidParameter', 'unknownParameter'] as $method) {
            self::assertMatchesRegularExpression('/@deprecated 4\\.1\\.0 Removed in 5\\.0\\.0/', (string) new \ReflectionMethod(InvalidRuleException::class, $method)->getDocComment(), $method);
        }
    }

    #[Test]
    public function theInheritedConstructorsAreDeprecated(): void
    {
        foreach ([ConfigurationException::class, InvalidRuleException::class, UnsupportedInputException::class] as $class) {
            self::assertMatchesRegularExpression('/@deprecated 4\\.1\\.0 Private in 5\\.0\\.0/', (string) new \ReflectionMethod($class, '__construct')->getDocComment(), $class);
        }
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('TRF', TransformerCode::prefix());
        self::assertSame([3400, 3499], [TransformerCode::block()->first, TransformerCode::block()->last]);
    }
}
