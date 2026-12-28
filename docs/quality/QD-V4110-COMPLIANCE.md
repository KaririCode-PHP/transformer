# QD-V4110-COMPLIANCE: kariricode/transformer

Quality record of version 4.3.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`e1bb01607`](https://github.com/KaririCode-PHP/transformer/commit/e1bb0160755b8e5756a10d3fbe15f5eace210c66),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 87 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 238 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 61 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | transformer-transform: 195,398,918 opcache (-2.79%), 154,206,666 jit (-1.97%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 603 tests, 4,896 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (752 of 752), domain 100.00% (589 of 589); branches: 96.75% (804 of 831), domain 96.81% (729 of 753) (a lower bound: 1 test that Xdebug cannot follow in a useful time left out of the branch count) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 1,201 mutants, 7 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 3,730 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 88 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 34 run, 3 illustrative | pass |

## Reproduction

[CI run 52399525821](https://github.com/KaririCode-PHP/transformer/actions/runs/52399525821) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`e1bb0160755b8e5756a10d3fbe15f5eace210c66`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review read the 4.3.0 section of the changelog and every changed part of README, SECURITY.md, SPEC-001 and SPEC-002 against the code: the limits of flatten and unflatten act to the byte as SPEC-002 says, and the first example of the README prints what the README shows. It had four things written down that the documents left out: that the paths of inner arrays count for the limit of flatten, how the date rules read a year of two digits, the memory csv_to_array can need, and keys chosen to share one hash value. |
| G3: a manual review for P0 issues | Accepted, no P0 | The reason of the earlier refusal is gone: with a memory limit of 128 MB, the inputs of about 20 to 25 KB that ended the process now come back unchanged in a few milliseconds, and none of the shapes tried with less than 1.4 MB of JSON ends it in flatten. Inside the limits, 120,000 random arrays gave the results of 4.2.1, apart from the nulls that 4.2.1 lost in unflatten; in 438,000 calls of the other rules every difference is one that the changelog names, and no input made a rule throw. |
| G4: the declared levels have evidence | Accepted | The declared levels were checked against the code: the tests that the security map names exist, the 88 tests of the fail-closed group pass, and separate probes confirmed the rows on bounded work, masking, dates, wrong configuration, messages without values and the absence of static state. The package declares and requires what it uses. |

The decision covers the commits after that revision as well: they add 6 corrections of documents in the reviewer's own words and this record,
and change nothing else.

This review ran on Linux with PHP 8.4.21 and did not repeat the complete test suite, static analysis or mutation testing. The limit of flatten is a trade-off: large, deeply nested documents with long names, which 4.2.1 converted slowly, now come back unchanged from about 1.6 MB of JSON, and the documents say so. Limiting the size of requests and uploads stays the task of the application. A setting for the limit of flatten and four smaller points are kept in a public issue.
