# Security Policy — kariricode/transformer

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification V4.11.0 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported Versions

| Version | Status |
|---|---|
| 4.x | Supported |
| < 4.0 | Not supported |
| 2.0.0 and earlier | Not supported; `mask` in 2.x shows short values unmasked and `csv_to_array` can throw for input (see CHANGELOG, Fixed) |

## Threat Model

The package converts data an application received or is about to send:
CSV uploads, JSON payloads, identifiers, documents. The rules, the rule
maps, the attributes and the configuration are trusted; the data is
not: its values, types, sizes and the presence of each field come from
whoever sent it. The threats are a conversion that silently changes or
drops data (a record lost, a number rounded, a date moved), a rule that
reveals what it should hide, a conversion that throws or works without
bound on hostile input, a rule that silently stops working because it
was written down wrongly, and an application that trusts converted data
as validated.

```
client ─► data ─► TransformerEngine ─► rules (pure functions of value and parameters)
                      │                   └── misconfiguration ─► InvalidRuleException (the application's)
                      └── TransformationResult: original, transformed, transformations ─► validator ─► storage or output
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| Data changed or lost in conversion | Conversions are whole or not at all: ragged or malformed CSV, lists with a record that does not fit, colliding keys and big JSON integers come back unchanged or lossless; the record of changes shows what was converted | A value left unchanged is not validated: check the type or validate after the transformer | V2.2.1 |
| Input decoded more than once or in the wrong place | Each decoding rule decodes once (`json_decode`, `base64_decode` canonical only, `csv_to_array`); nothing decodes implicitly | Rule order is the application's: decode before you validate, encode at output | V1.1.1, V1.1.2 |
| Values shown that should be hidden | `mask` replaces every character between the kept ends and masks a value too short to keep both ends entirely | Masking is display-only: it is not encryption or tokenization, and the original stays in the result | V14 (data protection) |
| A rule that stops working because of a typo | Unknown aliases, malformed definitions and parameter names a built-in rule does not take throw with a TRF code even when the input lacks the field; a missing or invalid parameter value, such as an unknown algorithm or time zone, throws when the rule runs, whatever the value of the field | A rule left out of the map is not detected | V2.2.1 |
| Input that throws or works without bound | Rules never throw for input; CSV is read in one pass; `flatten`, `unflatten` and `reverse` take time in proportion to the input; JSON depth is bounded (512 unless set), and so are the parts of a key in `unflatten` (512) and the paths that `flatten` writes (16 MiB together, and 32 times the size of the keys once they pass 1 MiB) | The size of the input is bounded by the transport: bound request bodies before transforming. `flatten` repeats the path in each key, so its result can be far larger than the input: up to 16 MiB of keys for each field of each call, about 110 MB of memory for 1 MiB of JSON, and more when you encode it as JSON. `unflatten` can need about 400 times the size of its input, and `csv_to_array` about 330 times (an ordinary file 20 to 25 times). PHP arrays are slow for keys chosen to share one hash value, in `json_decode()` as well as in these rules. Keep the bound tight where you read or restructure data from outside | V1.3.12 |
| Weak hashes taken for security | `hash` documents that it is for checksums and fingerprints, defaults to sha256 and is not for passwords | md5 and sha1 stay available for compatibility checksums | V11 (cryptography) |
| Values leaking through logs | Exception messages name fields, aliases and types, never values, quoted through kariricode/exception (control characters neutralized); `TransformationStartedEvent` carries field paths only | `TransformationCompletedEvent` and `FieldTransformation` hold values by design: redact before logging | V16.2.5 |
| Shared state between requests | Rules, contexts, results and the engine are immutable; objects are transformed into copies; `CsvReader` keeps state in one instance per call; no static state | A registry is mutable until shared: register at boot | V15.4 |

## ASVS 5.0

Level 2 is the target. The controls above map to these tests:

| Control | Test |
|---|---|
| Whole or unchanged conversions | `DataRulesTest` (`csv_to_array:`, `array_to_key_value:`, `group_by:`, `flatten:`, `unflatten:`, `rename_keys:` cases), `WordsAndCsvTest::textThatIsNotCsvGivesNull` |
| Input that does not decode whole is left as it is | `DataRulesTest::textThatDoesNotDecodeWholeIsLeftAsItIs` |
| Lossless JSON and canonical Base64 | `DataRulesTest` (`json_decode: big integers keep their digits`, `base64_decode:` cases) |
| Bounded work and values at the limits | `DataRulesTest::flattenRefusesAnArrayWhosePathsWouldFillTheMemory`, `aKeyOfTooManySegmentsIsLeftAsItIs`, `manyKeysTakeTimeInProportion`, `TextRulesTest::aLongRunOfFlagsTakesTimeInProportion`, `ValueRulesTest::numbersAtTheLimitsAreLeftAsTheyAre` |
| Masking fails closed | `TextRulesTest` (`mask:` cases), `aValueTooShortToKeepBothEndsIsMaskedWhole` |
| Strict dates in an explicit zone | `ValueRulesTest` (date cases, `aDateWithANulByteIsLeftAsItIs`), `RuleContextTest::datesAreReadStrictlyInTheirZone` |
| Misconfiguration throws | `misconfiguredRulesThrow` in the three rule suites (with a value of another type too), `TransformerEngineTest::malformedDefinitionsAreRefused`, `definitionsAreCheckedEvenForFieldsTheDataLacks`, `RuleContextTest` |
| Messages without values | `ExceptionsTest` |
| Originals never modified | `DataRulesTest::unflattenLeavesTheArrayOfTheCallerAloneWhenItHoldsReferences`, `AttributeTransformerTest`, `CustomerImportFlowTest::aDtoIsConvertedIntoACopyThatNeedsNoMoreConversion` |
| No static state | the conformance rule on static properties and variables |
| No secrets committed | `kcode secret:scan` and its self-test |

The tests that inject a fault or hostile input and expect a refusal form the
group `fail-closed`: run them with `kcode test --group=fail-closed`.

## Supply Chain

- Runtime dependencies are `kariricode/contract` (the ports for attributes,
  pipelines and containers), `kariricode/exception` (the bases of the
  exceptions) and the PHP extension mbstring (text as characters, not
  bytes); `kariricode/property-inspector` is suggested.
  No network, file or process access.
- `composer.lock` and `devkit.lock` are committed. `composer.lock` is
  resolved from Packagist with a clean Composer home, with no path
  repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets and runs the
  fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- The toolchain is pinned in `devkit.php`; CI installs kcode with a
  verified checksum, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Each release is a signed tag (Specification 4.11.0 §32.2).

## Hardening checklist for applications

- Transform, then validate the result, then encode at output for the
  context; none replaces the others.
- Check the type a conversion returns where it must have happened (a
  CSV that came back as a string was not converted).
- Bound the size of request bodies and uploads before transforming them,
  above all before `csv_to_array`, `flatten` and `unflatten`.
- Register custom rules at boot, then share the engine.
- Redact `TransformationCompletedEvent::$result` before writing it to
  logs, above all for fields you mask.
- Treat `TransformerException` from the Configuration family as a bug in
  the rule map, not as bad input.
