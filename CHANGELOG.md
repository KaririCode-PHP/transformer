# Changelog

All notable changes to `kariricode/transformer` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- `kariricode/contract` ^3.0 is required, and 2.x is no longer accepted. This package used none of the types
  that 3.0 removes, so nothing else changes with it. While another package of a project asks for 2.x,
  Composer keeps the release before this one.

### Documentation

- The README, under *Compatibility*, and ADR-008 name the arrays that 4.2.1 converted and 4.3.0
  leaves unchanged, as exceptions to the compatibility promise: those beyond the new limits of
  `flatten` and `unflatten`, and a null in the way of another key of `unflatten`.
- SPEC-001 calls ARFA level 1 by its name in the standard, Core.
- SECURITY.md says why each runtime dependency is needed, that both locks are committed and that
  each release is a signed tag.

## [4.3.0] - 2026-12-28

### Security

- `flatten` leaves the array unchanged when its paths, those of the arrays inside it included,
  take more than 16 MiB together, or more than 1 MiB and more than 32 times the size of its keys.
  Deeply nested data with long names, which 4.2 converted slowly, can reach this at less than
  2 MB of JSON: flatten it in parts. `unflatten` leaves the array unchanged when a key has more
  than 512 parts. Before, a small input could exhaust the memory and end the
  process.
- `flatten`, `unflatten` and `reverse` take time in proportion to the input. Before, some
  inputs took many seconds.
- `relative_date` leaves a timestamp unchanged when its distance from `now` does not fit
  an int. PHP's `TypeError` used to reach the caller.
- `date_to_timestamp`, `date_to_iso8601`, `age` and `relative_date` leave text that PHP's
  date parser refuses with a `ValueError` unchanged. The error used to reach the caller
  and end the request.
- A NUL byte in a `timezone` parameter throws `InvalidRuleException` (TRF_3405), as any
  other unknown time zone does.

### Fixed

- Composer requires `ext-mbstring`: the string rules call it, so an installation without
  it failed at run time.
- `unflatten` leaves the array unchanged when one key holds null and another needs its
  place. The null used to be lost.
- `currency_format` keeps every digit of an int above 2^53, and `percentage` every digit
  while the product fits an int.
- `percentage` leaves a number unchanged when its percentage is past the largest float,
  instead of writing "inf%".
- `ordinal` and `number_to_words` leave text unchanged when a float would drop some of its
  digits, such as "9007199254740993.0".

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
- The tests that check a refusal form the group `fail-closed`, which
  `composer security` now runs.
- The development tools measure cognitive complexity with DevKit's own rule, in place of
  an abandoned extension. Applications are not affected.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README now opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101). *Limits* also covers
  rule maps over decoded fields, rules on a field and on a field inside it, the
  size of flattened data, lists of records, masked values in the result and the
  English-only rules.

## [4.2.1] - 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [4.2.0] - 2026-12-18

### Added

- `TransformerServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [4.1.0] — 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-010). Nothing a 4.0
caller uses is removed; codes stay, and no message repeats a rejected value.

### Added

- One named constructor per rule (§8.4, E-073):
  `InvalidRuleException::rulesNotAList()`, `ruleMalformed()`,
  `ruleNameMissing()`, `ruleParametersNotAMap()`,
  `parameterNotAnInteger()`, `parameterNotANumber()`,
  `parameterNotAString()`, `parameterNotABoolean()`,
  `parameterNotAnArray()`, `parameterBelowMinimum()`, `nowNotADate()`,
  `depthOutOfRange()`, `separatorEmpty()`, `renameMapInvalid()`,
  `enclosureSameAsSeparator()`, `csvCharacterInvalid()`,
  `timezoneInvalid()`, `maskCharInvalid()`, `jsonFlagsPartialOutput()`,
  `hashAlgorithmUnknown()` and `parameterNotTaken()`.
- Typed failure data, `public private(set)`, on every exception:
  `$field`, `$parameter`, `$minimum`, `$givenType`, `$alias`, `$ruleName`,
  `$known`, `$attribute`, `$names`, `$serviceId`, `$resolvedType`.
- Instruction lane `transformer-transform`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4); 4.1.0 counts within 0.01% of 4.0.0 on it.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `RuleContext::invalid()`, which built the exception its callers threw,
  goes, so each exception reports the line that found the fault (E-074).
- A rule's message no longer repeats the rejected integer, depth, CSV
  character, time zone, mask character or hash algorithm, and TRF_3407 no
  longer repeats the parameter name it was given; it still lists the names
  the rule takes (E-047). Messages are not part of the compatibility
  promise (§32.3).
- Twenty-one inline overrides name the analyser limitation beside them;
  five that changed nothing go (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidRuleException::invalidDefinition()` and `invalidParameter()`,
  which take a text, and `unknownParameter()`, which repeats the name
  given: use the named constructor of the rule. All three go in 5.0.0.
- The public constructors of `ConfigurationException`,
  `InvalidRuleException` and `UnsupportedInputException`, inherited from
  their `kariricode/exception` base: each class now declares it with
  `@deprecated 4.1.0 Private in 5.0.0`.

## [4.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 3.x | 4.0 |
  |---|---|
  | `KaririCode\Transformer\Result\` | `KaririCode\Transformer\Core\Result\` |
  | `KaririCode\Transformer\Rule\` | `KaririCode\Transformer\Core\Rule\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [3.2.0] — 2026-12-12

Implements the result contract of kariricode/contract 2.13.0 (its
ADR-010). Nothing is removed or renamed.

### Added

- `TransformationResult` implements `KaririCode\Contract\Result\TransformationResult`, whose
  `$transformed` it already holds.

### Changed

- Requires kariricode/contract ^2.13.

## [3.1.0] — 2026-12-08

Upgrading changes only rule maps and `#[Transform]` attributes that
name a parameter their rule does not read: they now throw TRF_3407,
where 3.0.0 ignored the name.

### Added

- `Contract\DeclaresParameters`: a rule lists the parameter names it
  reads in `parameterNames()`. All 32 built-in rules implement it. A
  custom rule that implements it is checked like a built-in one; one
  that does not receives its parameters unchecked, as before (ADR-009).
- `TransformerCode::UnknownRuleParameter` (3407) and
  `InvalidRuleException::unknownParameter()`.

### Fixed

- A parameter name a rule does not read is refused with
  `InvalidRuleException` (TRF_3407) while the rule map is resolved,
  before the data is read, for rule maps and `#[Transform]` alike. 3.0.0
  ignored it and the rule fell back to its default:
  `['repeat', ['time' => 3]]` repeated the value twice. A rule map that
  relied on that silence now throws
  ([#8](https://github.com/KaririCode-PHP/transformer/issues/8)).
- SPEC-001's error table gave the sanitizer's codes (3301–3306, 3320
  and 3340) and listed `missingBounds`, a constructor the transformer
  does not have; four other passages cited TRF_3304 to TRF_3340. They
  now give TRF 3401–3406, 3420 and 3440, as ADR-004 and
  `TransformerCode` do
  ([#9](https://github.com/KaririCode-PHP/transformer/issues/9)).

## [3.0.0] — 2026-12-07

A new line, built from the September 2026 component tarball (32 rules,
ARFA 1.3; never published) and brought to KaririCode Specification
V4.3.3. It replaces the 2.x line (2.0.0, March 2026, on
kariricode/property-inspector 2). Read the upgrade notes below before
updating from either.

### Spec V4.3.3 conformance (2026-11-28)

**Breaking**

- PHP 8.4. Requires `kariricode/contract` ^2.12 and `kariricode/exception`
  ^2.0.3; `kariricode/property-inspector` ^3.0 is a suggestion for
  attribute transformation, no longer a requirement (ADR-003).
- `TransformationRule::getName()` is `name()` (ADR-001).
- `TransformationContext`: the properties `$field`, `$data` and
  `$parameters` replace `getFieldName()`, `getRootData()` and
  `getParameters()` (the tarball's `$fieldName` and `$rootData`);
  `parameter()` replaces `getParameter()`; typed readers
  `intParameter()`, `numberParameter()`, `stringParameter()`,
  `boolParameter()`, `arrayParameter()`, and `hasField()`/`fieldValue()`
  by dotted path. `TransformationContextImpl` is `Core\RuleContext`.
- `TransformerEngine`: all constructor arguments are optional
  (`new TransformerEngine()` uses the 32 built-in aliases); `registry`
  and `configuration` are public properties (`getConfiguration()` is
  gone); an `observer` closure receives events.
- `TransformationResult` is immutable: `original`, `transformed` and
  `transformations` are properties (`getOriginalData()`,
  `getTransformedData()`, `addTransformation()`, `setTransformedValue()`
  and `merge()` are gone) (ADR-002).
- `TransformerConfiguration::$preserveOriginal` is removed; the original
  is always in the result.
- `AttributeTransformer` takes a contract `PropertyInspector` and
  `PropertyChangeApplier` and returns a `TransformedObject` (the object,
  or a transformed copy, and the result) instead of modifying the
  object and returning the result (ADR-003).
- `ProcessorBridge`, which returned `['data' => …, 'result' => …]`, is
  replaced by `Integration\TransformationProcessor` (contract `Processor`
  and `Transformer`, the transformed array); `TransformerServiceProvider`
  implements the contract `ServiceProvider` instead of offering factory
  methods (ADR-006). `TransformationCompletedEvent` has no `$timestamp`.
- Exceptions carry TRF codes 3400–3499 on the kariricode/exception
  families (ADR-004): `InvalidRuleException` (Configuration),
  `ConfigurationException` and `UnsupportedInputException` (new);
  `TransformationException`, never thrown, is removed.
- Misconfiguration throws instead of passing silently: malformed rule
  definitions; a negative `keep_start`, `keep_end`, `times` or
  `decimals`; a `mask` character that is not exactly one character; an
  algorithm `hash_algos()` does not list; a JSON depth outside
  1–2147483647 or JSON_PARTIAL_OUTPUT_ON_ERROR; CSV separators and
  enclosures that are not single bytes, line breaks or are equal; an
  empty `separator` for `flatten` and `unflatten`; `pluck` and
  `group_by` without `field`; an empty or malformed `rename_keys` map;
  an unknown time zone; any parameter of the wrong type (ADR-001,
  ADR-004).
- Case conversion splits words at case changes and treats Unicode
  letters as letters: outputs change for camel-case input, acronyms and
  accented capitals (ADR-005).
- Inputs a rule cannot convert whole come back unchanged instead of
  partly converted: ragged or malformed CSV, lists with a record that
  does not fit, colliding keys in `flatten`, `unflatten` and
  `rename_keys` (ADR-008).
- `cpf_to_digits`, `cnpj_to_digits` and `cep_to_digits` convert the
  shapes kariricode/validator accepts and no longer strip text around a
  number; `json_decode` returns integers beyond PHP's range as strings;
  `age` returns dates after now unchanged.
- Fields the input lacks are no longer created (ADR-002).

**Added**

- Alphanumeric CNPJ in `cnpj_to_digits` (IN RFB nº 2.229/2024) (ADR-008).
- `TransformedObject`; transformation of readonly DTOs into copies.
- `timezone` for every date rule and `now` for `age` and
  `relative_date`; `suffix` for `currency_format`; `dec_point` and
  `thousands` for `percentage`; `depth` and `flags` for the JSON rules;
  dotted paths for `pluck` and `group_by`.
- `number_to_words` covers every int but PHP_INT_MIN (it stopped at
  999), with negatives.
- Events emitted to an optional observer (the 2.x line declared them
  and never emitted them).
- The quality gates through KaririCode Devkit, CI, SBOM, security
  checks (ADR-007); a conformance suite of 30 checks.

**Changed**

- Every definition of a rule map is resolved before the data is read,
  so a misspelled alias shows even when the input lacks the field.
- Rules see the data as given, whatever the order of fields in the map.
- `reverse` reverses grapheme clusters, so accents and emoji sequences
  stay whole.
- `currency_format` and `percentage` put the minus sign before the
  prefix and drop it for amounts that round to zero.
- `base64_decode` accepts only canonical encodings.
- `json_encode` keeps 1.0 as 1.0 by default (JSON_PRESERVE_ZERO_FRACTION).

**Fixed**

- `csv_to_array` split the text at line breaks before parsing, so
  quoted line breaks broke records, and read backslash escapes RFC 4180
  does not have; rows wider than the header made PHP's `array_combine()`
  throw a `ValueError` (2.0.0) or were cut (the tarball); a CSV with only
  a header returned the header as data.
- `camel_case` and `pascal_case` lower-cased the input first, so
  "helloWorld" became "helloworld", and skipped accented first letters;
  `snake_case` and `kebab_case` split every capital ("HTTPServer" became
  "h_t_t_p_server").
- `mask` with `keep_end` 0 appended the whole string after the mask,
  returned strings too short to keep both ends unmasked, and removed the
  middle when `char` was empty.
- Nested fields were read by dotted path but written back as a flat
  key, leaving the nested value untransformed.
- `array_to_key_value` and `group_by` dropped records without the
  field; `implode` wrote nested arrays as empty strings.
- `flatten` lost empty arrays and let colliding paths overwrite each
  other; `unflatten` replaced values with arrays and arrays with values.
- `json_decode` lost the digits of integers beyond PHP's range.
- The date rules took the current time for fields the format did not
  name and accepted dates PHP rolls over (2026-02-30 became
  2026-03-02); `date_to_iso8601` read the text in the server's default
  time zone; `age` gave a positive age for dates in the future.
- `hash` with an unknown algorithm raised PHP's `ValueError` on the
  first string.
- `cnpj_to_digits` left alphanumeric CNPJs unconverted; `phone_format`
  formatted numbers with a carrier prefix and text around them.
- `#[Transform]` on readonly properties threw `Error: Cannot modify
  readonly property`.

## [2.0.0] — 2026-03-05

The March 2026 rewrite on PHP 8.4 and kariricode/property-inspector 2.
1.0.0 to 1.1.0 (October 2024) ran on PHP 8.3 with
kariricode/processor-pipeline 1 and kariricode/property-inspector 1.
See the git history.

## Upgrading from 2.x or the tarball

1. Rename `getName()` to `name()` in custom rules; read parameters with
   the typed readers and the context's properties.
2. Build the engine with `new TransformerEngine()` (or pass your
   registry); bind the provider to a container instead of calling its
   factory methods.
3. Build an `AttributeTransformer` with a `PropertyInspector` and a
   `PropertyChangeApplier`
   (`composer require kariricode/property-inspector`), and use
   `$transformed->object`: the original object is no longer modified.
   Properties that a rule turns into another type must declare it.
4. Read `$result->transformed` instead of `getTransformedData()`; drop
   `preserveOriginal`.
5. Check rule maps that relied on silent defaults, partial conversions
   or extraction from surrounding text; pass `timezone` where dates are
   not in UTC.
6. Catch `TransformerException` or a family instead of SPL exceptions.
7. Expect missing fields to stay missing.
