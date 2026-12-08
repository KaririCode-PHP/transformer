# QD-V433-COMPLIANCE: kariricode/transformer 3.1.0

- **Status: PASS** (automated gates)
- **Date:** 2026-12-08
- **Component:** kariricode/transformer 3.1.0; kariricode/contract ^2.12 (2.12.2 locked), kariricode/exception ^2.0.3 (2.0.3 locked); kariricode/property-inspector ^3.0 suggested
- **Standards:** KaririCode Spec V4.3.3 §29 (gates) and §32 (supply chain); ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every automated gate of §29.1 passes, locally (§1) and in CI: run
[47918295682](https://github.com/KaririCode-PHP/transformer/actions/runs/47918295682)
passed the gates on PHP 8.4.28 and the suites on PHP 8.5.13 with the
lowest dependencies (kariricode/contract 2.12.0, kariricode/exception
2.0.3), at `756e24e`, with KaririCode Devkit 1.3.1. The status turns
FAIL if a gate fails. PASS covers the automated gates (G1, G4, G5, G6);
G3 needs a second reviewer (§8). No score is assigned (E-006).

3.1.0 changes one behaviour of 3.0.0: parameter names a rule does not
read are refused with TRF_3407 (ADR-009). SPEC-001 now gives the TRF
codes where it gave the sanitizer's. The 3.0.0 record cited run
46986003710 at `2311abf`. That record, the first of the 3.x line,
measured the September 2026 tarball with the 3.0.0 configurations: 56
PHPStan errors at level max and 136 Psalm errors at level 1, with no
mutation testing.

## 1. Gates (Spec V4.3.3 §29.1)

Measured locally on 2026-12-07 at `756e24e` (§2); the security gate,
the SBOM and line coverage again on 2026-12-08. CI reported the same
tests (497, 4,441 assertions) and the same mutants (950: 946 detected —
930 killed, 14 errored and 2 timed out — and 4 escaped).

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass, no warning, notice, deprecation or risky test | 497 tests: unit 464, integration 3 (an import payload with a custom rule, a pipeline that converts between steps, a DTO converted into a copy), conformance 30 | pass |
| Conformance | `composer test-conformance` | all pass | 30 tests: `ArfaConformanceTest` 27 (25 rules and 2 documentation checks, §3), `CodeBlockRegistryTest` 3 | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, strict and PHPUnit rules, cognitive complexity ≤ 15 | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline | 0 errors; `#[\Override]` required; `NoInterfaceProperties` suppressed in `psalm.xml` (tool limitation, ADR-007) | pass |
| Coding standard | `composer cs-check` | PER-CS (E-045, E-046) | 0 of 81 files to fix | pass |
| Complexity | `composer complexity`, `composer phpstan` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 per method of `src`; cognitive ≤ 15 (§13) | 210 methods; no accepted breach (empty baseline); two soft warnings: `RuleContext` has 12 public methods and `TransformationContext` 11 (soft budget 10), the typed parameter readers | pass |
| Mutation | `composer mutation` | MSI ≥ 80 and covered-code MSI ≥ 80 (§19.4) | 950 mutants: 930 killed, 2 timed out, 14 errored, 4 escaped; MSI 99.58 %, covered-code MSI 99.58 %; mutation code coverage 100 % (§7) | pass |
| Security | `composer security` | valid manifest and lock, no advisory, no secret | manifest and lock valid; no advisories in the runtime lock or in `.kcode/composer.lock`; secret scan 0 findings (self-test ok) | pass |

Line coverage of `src` by the unit and integration suites is 100 % (600
of 600 statements; PCOV, `phpunit --coverage-clover`); §29.1 sets no
coverage budget, mutation testing is the gate (§7).

`composer sbom` writes a CycloneDX 1.5 document with 2 runtime components
(kariricode/contract 2.12.2, kariricode/exception 2.0.3) and the 114
components of the toolchain, with scope `excluded`.

The README examples were run outside the repository for 3.0.0: the
quick start as printed; attribute transformation against
kariricode/property-inspector 3.0.0 (`ReflectionPropertyInspector`,
`ReflectionChangeApplier`, a readonly DTO); the pipeline against
kariricode/processor-pipeline 2.0.0. The examples 3.1.0 changes ran
again on 2026-12-08: the TRF_3407 refusal under "Rule maps" and the
custom rule that declares its parameters.

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.21 CLI, PCOV, locally; in CI PHP 8.4.28 for the gates and 8.5.13 for the suites |
| Toolchain | KaririCode Devkit 1.3.1 with the root configs (ADR-007): PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2 and phpstan-phpunit 2.1.4, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.10, tomasvotruba/cognitive-complexity 1.2.0; `kcode complexity`, `kcode secret:scan` and `kcode sbom` from the devkit, no copies in `tools/` |
| Lock | `composer.lock` resolved from Packagist: kariricode/contract 2.12.2, kariricode/exception 2.0.3; no path repository |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` TRF 3400–3499 |
| Error codes | `TransformerCode`, 9 codes in 3401–3440, prefix TRF; the installed kariricode/exception 2.0.3, the lowest version allowed, lists the block as claimed, with its sub-ranges: 3407 falls in rule definitions and the registry, 3400–3419 (§8) |

## 3. Conformance Rules (§29.2)

`tests/Conformance/ArfaConformanceTest.php`; all 27 pass.

| Rule | Reference |
|---|---|
| Every source file is strict and declares exactly one named type | §25, PSR-4 |
| Docblocks meet the five comment criteria (C1 summary; Preconditions, Thread-safety, Side effects, Example, References) | §17 |
| Section markers are 72 columns wide (sources and tests) | §25 |
| Concrete classes are final | §5 |
| Values (8 listed: the attribute, the settings, the rule context, events and results) are final readonly | §5.2 |
| Readonly classes declare no property hooks, nor `readonly` again inside | E-040 |
| Class constants are typed | §25 |
| Inheritance inside the package is at most two levels deep | §18 |
| No type keeps mutable static state | §5 |
| Names and methods avoid the forbidden patterns (Interface suffix, Manager/Helper/Util, toArray/fromArray/jsonSerialize, magic accessors) | §18, E-001 |
| Public methods are not bare getters (no parameter) or setters (one parameter) | §18 |
| Regular expressions anchor the end with `\z`, never `$` | §24 |
| Call sites with three or more arguments name them (the printf family and calls of a callable the application supplies are exempt) | §30 |
| Contracts are interfaces (4) | §5, §31 |
| Enums are pure unless an external contract reads the value (`TransformerCode`), with the justification written down | E-003 |
| Every directory is a namespace segment | PSR-4 |
| Error codes are unique and inside the reserved block | §8 |
| Exceptions are built only by their named constructors; nothing throws an uncoded exception | §8 |
| Every concrete exception belongs to exactly one contract family, implements the package marker and extends a kariricode/exception base | §8.4 |
| `composer.json` declares the ARFA, ASVS and Spec versions and the code range; the runtime is PHP, kariricode/contract and kariricode/exception; property-inspector is suggested; no `require-dev` | §29.3 G4, E-044, §31 |
| kariricode/contract and kariricode/exception namespaces are imported only where they belong (Inspection by the attribute classes and the provider, DI by the provider, Processor and Transformer by the integration, the exception bases by `Exception\`) | §31 |
| The 32 rules are final readonly and implement `TransformationRule` | §5.2, ADR-001 |
| `object` parameters only where the kariricode/contract Inspection ports have them, and for the copy they return | §30, ADR-003 |
| `composer.json` exposes the eight quality gates | §29.1 |
| Supply chain is pinned: lock committed, CI actions by commit SHA | §32 |

Two further tests check the documentation: 9 ADRs with the seven
canonical sections, this record's status line, the SECURITY.md sections
and the CHANGELOG headings; and that the README, SECURITY.md,
CONTRIBUTING.md, the ADRs, the SPECs, this record and the sources cite
Spec V4.3.3.

`CodeBlockRegistryTest` checks that `TransformerCode` is a valid code
table, that the installed CODE-BLOCKS.md lists 3400–3499 under TRF for
this package, as claimed or released, with no other row overlapping it,
and the documented sub-ranges.

## 4. Error Model (§8)

Every exception implements the marker `TransformerException`, which
declares `$errorCode` (ADR-004): `InvalidRuleException` (Configuration;
3401–3407), `ConfigurationException` (Configuration; 3420) and
`UnsupportedInputException` (Validation; 3440). `getCode()` is the
`TransformerCode` number; messages start with `[TRF_<code>]` and quote
identifiers. Rules never throw because of the input; `transform()`
throws only for mistakes in rules, rule maps and bindings, and the
processor for input that is not an array.

## 5. Security Controls (ASVS 5.0, level 2 declared)

| Control | Test |
|---|---|
| Conversions whole or not at all (V2.2.1) | `DataRulesTest`, `WordsAndCsvTest` |
| Decoding once, canonical Base64, lossless JSON (V1.1.1) | `DataRulesTest` (`json_decode:`, `base64_decode:` cases) |
| Masking fails closed (V14) | `TextRulesTest` (`mask:` cases) |
| Strict dates in an explicit zone (V2.2.1) | `ValueRulesTest`, `RuleContextTest` |
| Misconfiguration throws instead of disabling a rule (V2.2.1) | the `misconfiguredRulesThrow` tests, `TransformerEngineTest::malformedDefinitionsAreRefused`, `definitionsAreCheckedEvenForFieldsTheDataLacks`, `aParameterTheRuleDoesNotReadIsRefusedBeforeTheDataIsRead`, `RuleContextTest`, `DeclaredParametersTest` |
| Messages without values (V16.5.1) | `ExceptionsTest` |
| Originals never modified; no static state (V15.4) | `AttributeTransformerTest`, the conformance rule on static state |
| No secrets committed | `kcode secret:scan` and its self-test |

SECURITY.md keeps the threat model, the residual risks and the
supply-chain controls.

## 6. Judgment Calls

| Topic | Decision | Reason |
|---|---|---|
| Base | the September 2026 tarball as 3.0.0 | the tarball is the reviewed design with events and the observer; 2.0.0 is published, so the new line is a major |
| Case conversion | one Unicode-aware word splitter for the four case rules | the old rules lost camel-case boundaries and split acronyms (ADR-005) |
| Unconvertible values | returned unchanged, never converted in part | a transformer must not lose data nobody asked to lose (ADR-004, ADR-008) |
| CSV | RFC 4180 reader of its own; with a header, unique names and equal widths or the string comes back | the earlier line-based parsing broke quoted line breaks; padding and cutting invent and lose fields (ADR-008) |
| `mask` | short values masked entirely | a masking rule that shows short secrets defeats its purpose (ADR-008) |
| `cnpj_to_digits` | letters kept, the alias kept | IN RFB nº 2.229/2024; renaming the alias would break every rule map for a name (ADR-008) |
| Document rules | the shapes kariricode/validator accepts, no extraction from text | one definition of a CPF across the family; extraction is the sanitizer's `digits_only` |
| Parameter names | refused when the rule declares the names it reads (`DeclaresParameters`, all 32 built-in rules); a custom rule that declares none is not checked | a misspelled name fell back to the default without a word (ADR-009) |
| Version | 3.1.0, a minor release | only rule maps that never did what they said change: they throw TRF_3407 (ADR-009) |
| Code block | 3400–3499 under TRF, the lowest free block after SAN | registry rule 3 |
| Psalm | `NoInterfaceProperties` suppressed | Psalm 6.19 does not model PHP 8.4 interface properties; PHPStan and PHP check them (ADR-007) |
| PER-CS 3.1 | checked with `@PER-CS3.0` | PHP-CS-Fixer 3.95 implements 3.0 (E-046) |

## 7. Mutation Testing

Infection 0.35.10 with `infection.json5`: every default mutator on `src`,
the unit and integration suites, only the test cases that cover each
mutant, a 5 s time-out. Timed-out and errored mutants count as detected.

| Run | Since the previous run | Mutants | Escaped | MSI | Covered-code MSI |
|---|---|---|---|---|---|
| 1 | first measurement, after the rework | not kept | 30 | 96.79 % | 96.79 % |
| 2 | tests for accented capitals in the case rules, area codes starting with 0, a birth at the very second of `now`, zero and no-decimal amounts, 101st, negative `keep_end` and `decimals`, siblings and integer keys in `unflatten`; the CSV reader skips line breaks at the start of a record instead of measuring CRLF; `relative_date` reads the direction from `DateInterval::$invert`; `currency_format` and `percentage` take the sign from the rounded amount; `repeat` through `str_repeat()`; `number_to_words` decides "and" from the groups left; `implode` without a redundant cast; `unflatten` adds leaves with `+` (the spread renumbered integer keys) | 907 | 4 | 99.56 % | 99.56 % |
| 3 | toolchain: KaririCode Devkit 1.3.1, Infection 0.35.10 (more mutants end as errors, fewer as time-outs; the same 4 escape); no change to `src` | 907 | 4 | 99.56 % | 99.56 % |
| 4 | ADR-009: the 32 rules declare their parameter names and the engine refuses the others (TRF_3407), with tests for both | 950 | 4 | 99.58 % | 99.58 % |

Run 4 is this record's. The escaped mutants are equivalent:

| File | Escaped | Why equivalent |
|---|---|---|
| `Core/TransformerEngine.php` | 2 | the divisor that turns nanoseconds into milliseconds, 1,000,000, changed by one: the duration moves by one part per million |
| `Core/CsvReader.php` | 1 | the stop characters of `strcspn()` concatenated in the other order: a set of characters has no order |
| `Rule/Numeric/PercentageRule.php` | 1 | the `(float)` cast before multiplying by 100.0, which Psalm's strict operands need: an int times a float is the same float |

## 8. Open Items

| # | Item | Closes when |
|---|---|---|
| 1 | G3: independent review for P0 findings | a second reviewer signs off |
| 2 | Closed 2026-12-06: kariricode/exception 2.0.3 lists TRF 3400–3499 as claimed, with its codes; `composer.json` requires ^2.0.3, the lock holds 2.0.3, and `CodeBlockRegistryTest` requires the claim (the runs cited above used 2.0.2) | closed |
| 3 | Closed 2026-12-07: v3.0.0 released; Packagist serves it | closed |
| 4 | Escaped mutants (§7) | each is killed by a test or stays documented as equivalent |
