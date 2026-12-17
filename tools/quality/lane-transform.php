<?php

declare(strict_types=1);

/*
 * The workload of the lane transformer-transform, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application transforms the data of
 * the requests it serves. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass transforms the README's
 * input 1,000 times with its rule map: a column name, a CNPJ, a phone, JSON
 * flattened, a CSV with a header and a number in words. It reads every
 * result (E-094), and a run whose count of transformed fields differs from
 * the expected one fails (ADR-010).
 */

use KaririCode\Transformer\Core\TransformerEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// transformer, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_TRANSFORMATIONS = 1_000;

$engine = new TransformerEngine();
$map = [
    'column' => ['snake_case'],
    'cnpj' => ['cnpj_to_digits'],
    'phone' => ['phone_format'],
    'settings' => ['json_decode', 'flatten'],
    'import' => ['csv_to_array'],
    'total' => ['number_to_words'],
    'missing' => ['camel_case'],
];
$input = [
    'column' => 'First Name',
    'cnpj' => '12.ABC.345/01DE-35',
    'phone' => '+55 88 99999 0000',
    'settings' => '{"theme": {"mode": "dark"}, "order": 12345678901234567890}',
    'import' => "name,note\r\nAna,\"a, b\"\r\n",
    'total' => 1234,
];

$passes = (int) ($argv[1] ?? 1);
$transformed = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_TRANSFORMATIONS; ++$i) {
        $data = $engine->transform($input, $map)->transformed;
        $transformed += $data['column'] === 'first_name' && $data['cnpj'] === '12ABC34501DE35' ? count($data) : 0;
    }
}

if ($transformed !== $passes * LANE_TRANSFORMATIONS * 6) {
    fwrite(STDERR, sprintf("The lane transformed %d of %d fields.\n", $transformed, $passes * LANE_TRANSFORMATIONS * 6));
    exit(1);
}
