# KaririCode Transformer

[![CI](https://github.com/KaririCode-PHP/transformer/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/transformer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/transformer)](https://packagist.org/packages/kariricode/transformer)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Transforms data with 32 rules, Brazilian documents included, per field or through attributes, recording every change.

Data rarely arrives in the form the next step needs: a CSV upload is one
string, a CNPJ comes with punctuation, a date is written as `d/m/Y`, a
webhook carries JSON inside a field. This library converts such values with
declared rules instead of code scattered over controllers and importers.

Use it to turn CSV and JSON payloads into arrays, bring Brazilian documents
to one form, reshape nested settings, or prepare amounts, dates and masked
card numbers for display. It works on plain arrays, and on DTOs through
attributes. It needs no framework and no running service.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Rule maps](#rule-maps)
- [The rules](#the-rules)
- [Attributes](#attributes)
- [Results](#results)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

You list the rules of each field; the engine applies them in order to a copy
of the data and returns the copy with a record of every change. Nested fields
stay nested. A value that a rule cannot convert without loss comes back as it
went in, while a rule written down wrongly throws a coded exception, because
that is a mistake of the application and not of the input.

| You want to | Use | See |
|---|---|---|
| read a CSV upload or a JSON field into arrays | `csv_to_array`, `json_decode` | [Usage](#usage) |
| store CPF, CNPJ and CEP without punctuation, or show a phone number | the Brazilian rules | [The rules](#the-rules) |
| turn labels into column names or identifiers | the case rules | [The rules](#the-rules) |
| convert the array of an API into the shape your code expects | `rename_keys`, `flatten`, `group_by`, `pluck` | [The rules](#the-rules) |
| show amounts, ages, relative dates and masked values | the numeric and date rules, `mask` | [SPEC-002](docs/spec/SPEC-002-rule-reference.md) |
| convert a readonly DTO after it was filled | `#[Transform]` | [Attributes](#attributes) |
| log or audit what a conversion changed | the record of changes | [Results](#results) |

Transforming is one step of handling input. The neighbouring packages do the
others: kariricode/sanitizer cleans values, kariricode/validator decides
whether they are acceptable, kariricode/normalizer turns dates, enums and
objects into plain data and back, and kariricode/mapper copies fields between
objects. Reading files and requests, limiting their size and escaping output
stay the application's work.

## Features

**Built-in rules**: 32, applied by alias. [SPEC-002](docs/spec/SPEC-002-rule-reference.md) has the parameters and output of each.

| Family | What it does | Worth knowing |
|---|---|---|
| Text | camel, Pascal, snake and kebab case; masking, reversing, repeating | words are split Unicode-aware, so "HTTPServer" and "São Paulo" convert as people read them ([ADR-005](docs/adr/ADR-005-case-conversion-by-words.md)) |
| Data formats | JSON both ways, CSV to records, arrays to key-value maps or joined text | CSV follows RFC 4180, quoted line breaks included; big JSON integers keep their digits as strings |
| Encoding | Base64 both ways; a digest with any algorithm of `hash_algos()` | digests are for checksums, not passwords |
| Dates | to a timestamp or ISO 8601; age; relative date | strict formats, an explicit time zone, a clock you can fix |
| Numbers | currency, percentage, ordinals, numbers in words | separators, prefix and suffix are parameters; ordinals and words are English |
| Structure | flatten, unflatten, pluck, group, rename keys | keys that would collide leave the array unchanged |
| Brazilian documents | CPF, CNPJ and CEP without punctuation; phone format | the alphanumeric CNPJ is accepted; check digits are not verified |

**Applying rules**

- **Rule maps** for arrays: rules chained per field, with parameters, on
  dotted paths into nested data. A field the input lacks is not created
  ([Rule maps](#rule-maps)).
- **Attributes** for objects: `#[Transform]` on the properties of a DTO; the
  changed values go into a copy, so readonly classes work. This part needs
  kariricode/property-inspector or your own implementation of two ports
  ([Attributes](#attributes)).
- **Your own rules**: register a rule under an alias, or put an instance in
  the map. The readers that the built-in rules use for words, CSV, dates,
  numbers, paths and parameters are public, so yours can use them
  ([Rule maps](#rule-maps)).
- **Mistakes in a map are found early**: an unknown alias or a misspelled
  parameter name throws before the field is read, even when the input lacks it
  ([ADR-009](docs/adr/ADR-009-declared-parameter-names.md)).

**Observing**

- **Record of changes**: field, rule, value before and value after, in an
  immutable result; it can be turned off for bulk work ([Results](#results)).
- **Events**: an optional observer receives the start and the end of each
  transformation, with its duration ([Integrations](#integrations)).

**Integrations** ([details](#integrations))

- **Pipelines**: a processor for kariricode/processor-pipeline, or for any
  consumer of the kariricode/contract `Processor` or `Transformer` port.
- **Containers**: a service provider for kariricode/contract containers, which
  kariricode/framework boots without configuration.

## Requirements

PHP 8.4 or later, with the mbstring extension.
Composer installs kariricode/contract and kariricode/exception (3.x).

## Installation

```bash
composer require kariricode/transformer
composer require kariricode/property-inspector   # only for #[Transform] on objects
```

## Usage

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Transformer\Core\TransformerEngine;

$engine = new TransformerEngine();

$result = $engine->transform(
    [
        'column' => 'First Name',
        'cnpj' => '12.ABC.345/01DE-35',
        'phone' => '+55 88 99999 0000',
        'settings' => '{"theme": {"mode": "dark"}, "order": 12345678901234567890}',
        'import' => "name,note\r\nAna,\"a, b\"\r\n",
        'total' => 1234,
    ],
    [
        'column' => ['snake_case'],
        'cnpj' => ['cnpj_to_digits'],
        'phone' => ['phone_format'],
        'settings' => ['json_decode', 'flatten'],
        'import' => ['csv_to_array'],
        'total' => ['number_to_words'],
        'missing' => ['camel_case'],
    ],
);

assert($result->get('column') === 'first_name');
assert($result->get('import') === [['name' => 'Ana', 'note' => 'a, b']]);
assert(count($result->transformedFields()) === 6);

echo json_encode($result->transformed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
```

It prints:

```json
{
    "column": "first_name",
    "cnpj": "12ABC34501DE35",
    "phone": "(88) 99999-0000",
    "settings": {
        "theme.mode": "dark",
        "order": "12345678901234567890"
    },
    "import": [
        {
            "name": "Ana",
            "note": "a, b"
        }
    ],
    "total": "one thousand two hundred and thirty-four"
}
```

The order number keeps all its digits, the quoted comma stays in its
field, and `missing` is not in the input, so it is not created.
`$result->transformedFields()` lists the six fields that changed.

## Rule maps

A rule map lists, per field, the rule definitions to apply in order:

| Definition | Example |
|---|---|
| alias | `'snake_case'` |
| rule instance | `new MaskRule()` |
| alias with parameters | `['csv_to_array', ['separator' => ';']]` |
| rule with parameters | `[new MaskRule(), ['keep_start' => 0, 'keep_end' => 4]]` |

Field names are dotted paths into nested arrays; a key that contains
dots itself is matched first. The definitions of a field are checked before
its value is read, so a misspelled alias or parameter name throws even for a
field this input lacks. The value of a parameter, such as a negative count,
is checked when the rule runs, whatever the type of the field's value:

```php
// illustrative — shows the exception a misspelled parameter throws
$engine->transform(['divider' => '-='], ['divider' => [['repeat', ['time' => 3]]]]);
// InvalidRuleException: [TRF_3407] The rule "string.repeat" on field "divider"
// was given a parameter it does not take; it takes "times", "separator".
```

Register your own rules under an alias:

```php
use KaririCode\Transformer\Contract\DeclaresParameters;
use KaririCode\Transformer\Contract\TransformationContext;
use KaririCode\Transformer\Contract\TransformationRule;

final readonly class UpperRule implements TransformationRule, DeclaresParameters
{
    public function transform(mixed $value, TransformationContext $context): mixed
    {
        return is_string($value) ? mb_strtoupper($value, $context->stringParameter('encoding', 'UTF-8')) : $value;
    }

    public function name(): string
    {
        return 'app.upper';
    }

    public function parameterNames(): array
    {
        return ['encoding'];
    }
}

$engine->registry->register('upper', new UpperRule());
```

`DeclaresParameters` is optional: with it, the engine refuses any
parameter name but `encoding` in this rule's definitions, as it does for
the built-in rules; without it, the rule receives whatever parameters
the map gives.

## The rules

| Group | Aliases |
|---|---|
| String | camel_case, pascal_case, snake_case, kebab_case, mask, reverse, repeat |
| Data | json_encode, json_decode, csv_to_array, array_to_key_value, implode |
| Encoding | base64_encode, base64_decode, hash |
| Date | date_to_timestamp, date_to_iso8601, age, relative_date |
| Numeric | currency_format, percentage, ordinal, number_to_words |
| Structure | flatten, unflatten, pluck, group_by, rename_keys |
| Brazilian | cpf_to_digits, cnpj_to_digits, cep_to_digits, phone_format |

[SPEC-002](docs/spec/SPEC-002-rule-reference.md) lists each rule's
parameters and output. Points worth knowing:

- `csv_to_array` with a header returns the string unchanged when the
  names repeat or a record has another width, instead of padding or
  cutting it; check the type you get back.
- `mask` masks a string too short to keep both ends entirely.
- The date rules read the text in `timezone` (UTC unless set); `age` and
  `relative_date` take `now` for a fixed clock. As in PHP, `Y` also takes fewer
  than four digits: "01/02/26" read with `d/m/Y` is the year 26. Give `y` for
  years of two digits.
- `cnpj_to_digits` keeps letters (IN RFB nº 2.229/2024); the document
  rules convert the shapes kariricode/validator accepts and nothing
  else, and do not check digits.
- `hash` is for checksums and fingerprints, not passwords.

## Attributes

Rules can sit on the DTO itself. `$engine` is the engine of the example
above, `$input` a filled `CustomerInput`:

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports
use KaririCode\PropertyInspector\Core\ReflectionChangeApplier;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Transformer\Attribute\Transform;
use KaririCode\Transformer\Core\AttributeTransformer;

final readonly class CustomerInput
{
    public function __construct(
        #[Transform('cpf_to_digits')]
        public string $cpf,
        #[Transform('phone_format')]
        public string $phone,
        #[Transform(['mask', ['keep_start' => 0, 'keep_end' => 4]])]
        public string $card,
        #[Transform('json_decode')]
        public string|array $preferences = '{}',
    ) {}
}

$transformer = new AttributeTransformer($engine, new ReflectionPropertyInspector(), new ReflectionChangeApplier());

$transformed = $transformer->transform($input);
$converted = $transformed->object;   // a new CustomerInput; $input is unchanged
$transformed->result;                // the TransformationResult, with the record of changes
```

`#[Transform]` takes positional definitions only; named arguments
throw. Only properties whose value changed are written into the copy;
when nothing changed, `$transformed->object` is the original instance.
The copy is built without running the constructor, so validate the
copy. A property that a rule turns into another type must declare it
(`string|array` above).

## Results

`TransformationResult` holds `original`, `transformed` and
`transformations`: `get('settings.theme')`, `wasTransformed()`,
`isFieldTransformed()`, `transformedFields()`, `transformationsFor()`,
`transformationCount()`.
It implements the kariricode/contract `Core\Result\TransformationResult` (contract 2.13), so
a consumer reads `$transformed` without depending on this package.

```php
use KaririCode\Transformer\Configuration\TransformerConfiguration;
use KaririCode\Transformer\Core\TransformerEngine;

$engine = new TransformerEngine(configuration: new TransformerConfiguration(trackTransformations: false));
```

Without tracking, values are transformed the same and no
`FieldTransformation` is kept — useful for bulk imports of large values.

## Integrations

```php
// illustrative — needs kariricode/processor-pipeline and the other processors of the pipeline
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;

// kariricode/processor-pipeline, or anything that takes a contract Processor
$pipeline = new Pipeline([
    new TransformationProcessor($engine, ['payload' => ['json_decode']]),
    new TransformationProcessor($engine, ['payload' => ['flatten']]),
]);
$pipeline->process(['payload' => '{"user": {"id": 7}}']);   // ['payload' => ['user.id' => 7]]

// a kariricode/contract container
(new TransformerServiceProvider())->register($container);

// events, for logs and metrics
$engine = new TransformerEngine(observer: static fn (object $event) => $dispatcher->dispatch($event));
```

The processor returns the transformed array; in a processor-pipeline, a
stage that throws reaches the caller as `PipelineExecutionException`
with the stage's exception as `getPrevious()`. The provider binds the
registry, the engine and the `AttributeTransformer` (bind a
`PropertyInspector` and a `PropertyChangeApplier` for it). The observer
receives a `TransformationStartedEvent` (field paths) and a
`TransformationCompletedEvent` (result, duration in ms); the result
holds the input, so redact it before logging.

kariricode/framework 6.1 boots `TransformerServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- A rule map reads each field of the input as it came. A rule on
  `settings.theme` is not applied when another rule of the same map decodes
  `settings`: decode first, then transform the result in a second call or
  pipeline stage ([SPEC-001](docs/spec/SPEC-001-transformation-engine.md)).
- Do not give rules to a field and to a field inside it in one map: the later
  rule discards the result of the earlier one. With `mask` on `card.number` and
  then `json_encode` on `card`, the text holds the full number. Use two calls
  ([SPEC-001](docs/spec/SPEC-001-transformation-engine.md)).
- `flatten` repeats the whole path in the key of each value, so a long key above
  many values gives a result far larger than the input. The array comes out
  unchanged when its paths, those of the arrays inside it included, take more than
  16 MiB together, or more than 1 MiB and more than 32 times the size of its keys.
  Deeply nested data with long names can reach this at less than 2 MB of JSON:
  flatten it in parts. An array left unchanged is still an array, so look in the
  record of changes whether the rule ran. Bound the size of a request before you
  flatten it ([threat model](SECURITY.md#threat-model)).
- `unflatten` leaves the array unchanged when a key has more than 512 parts
  ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- Paths have no wildcard: to convert a field of every record in a list, call
  the engine per record ([SPEC-001](docs/spec/SPEC-001-transformation-engine.md)).
- What a rule cannot convert without loss comes out as it went in, never as a
  guess. Check the type you get back, or validate; the record of changes shows
  which values changed ([ADR-008](docs/adr/ADR-008-lossless-conversions.md)).
  One exception: `currency_format` and `percentage` read decimal text as a float,
  which holds about 15 digits ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- Masking is for display. The result, its record of changes and the completion
  event still hold the original value: redact them before logging
  ([threat model](SECURITY.md#threat-model)).
- `number_to_words`, `ordinal` and `relative_date` write English only
  ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- Case conversion splits words by letter case: mixed acronyms with lower-case
  letters are not split as a human would ("IPv6Address" becomes I, Pv6,
  Address) ([ADR-005](docs/adr/ADR-005-case-conversion-by-words.md)).
- Rule definitions are resolved on every call; there is no compiled plan
  ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).
- Attributes need an implementation of the Inspection ports, such as
  kariricode/property-inspector
  ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).

## Errors

Input never makes a built-in rule throw. Exceptions are for mistakes in the
rules and for the processor's input type; every exception implements
`TransformerException` and carries a code from TRF 3400–3499:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3401–3407 | InvalidRuleException | Configuration | duplicate or unknown alias, malformed definition, missing or invalid parameter, named attribute arguments, a parameter the rule does not take |
| 3420 | ConfigurationException | Configuration | a container binding of the wrong type |
| 3440 | UnsupportedInputException | Validation | the processor received something other than an array |

Messages name fields, rules, parameters and types, never values. Each
named constructor states one rule and sets typed data that a handler
reads instead of the message: `$field`, `$parameter`, `$minimum`,
`$givenType`, `$ruleName`, `$known`, `$alias`, `$serviceId`… (ADR-010).

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| [OWASP ASVS](SECURITY.md#asvs-50) | 5.0, level 2 |
| Error codes | TRF 3400–3499 |

### Quality gates

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the transformation lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

The gates run through KaririCode Devkit (`kcode`); see
[CONTRIBUTING.md](CONTRIBUTING.md). The records of earlier versions stay in
[docs/quality](docs/quality).

## Compatibility

The 31 public types tagged `@api` are covered: within 4.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). The 30 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

4.3.0 makes two exceptions. In both, the array comes out as it went in, as it does when two keys collide, and the record of changes shows whether the rule changed it ([Results](#results)):

- For security, `flatten` leaves an array unchanged when its paths together take more room than the [limits](#limits) allow, and `unflatten` when a key has more than 512 parts. 4.2.1 converted both. The limits are fixed: flatten a larger array in parts.
- To correct a wrong result, `unflatten` leaves an array unchanged when a key holds null and a later key needs its place, such as `address` and `address.city`. 4.2.1 lost the null and converted the rest. Take the null out first if you want that result.

They did not wait for 5.0, because until then one request could take the memory of a process, and a null could be lost without a trace ([ADR-008](docs/adr/ADR-008-lossless-conversions.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`); nothing is in `require-dev`. Install once the release that
[ci.yml](.github/workflows/ci.yml) pins by version and SHA-256, then run:

```bash
composer install   # the runtime dependencies
kcode init         # the toolchain pinned in devkit.php, into .kcode/
composer check     # every gate: style, static analysis, complexity, tests, mutation
composer test      # the test suites
composer mutation  # mutation testing
composer security  # Composer audit, the secret scan and the fail-closed tests
composer perf-cachegrind  # the instructions of a transformation, where Valgrind is installed (ADR-010)
composer sbom      # CycloneDX SBOM
```

## Documentation

- [SPEC-001: KaririCode\Transformer 4.x — The Engine](docs/spec/SPEC-001-transformation-engine.md)
- [SPEC-002: KaririCode\Transformer 4.x — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (10)
- [QD-V4110-COMPLIANCE: kariricode/transformer 4.3.0](docs/quality/QD-V4110-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/transformer](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/transformer](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/transformer 3.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Transformer — Documentation](docs/README.md)

## Security

Transforming is not validating: decode and convert, then validate the
result before trusting it, and encode at output for the context you
write into. See [SECURITY.md](SECURITY.md) for the threat model and the
ASVS 5.0 mapping.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/transformer/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
