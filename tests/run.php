<?php
// Run with: php tests/run.php
require __DIR__ . '/../discount.php';

$failed = 0;
$cases = [
    ['R', 99.99, .0], ['R', 100, .1], ['r', 249.99, .1], ['R', 250, .25], ['R', 499.99, .25], ['R', 500, .3],
    ['C', 50, .2], ['c', 1000, .2],
    ['T', 499.99, .4], ['t', 500, .5],
    ['X', 100, .1],
];
foreach ($cases as [$type, $subtotal, $expected]) {
    $actual = discount_percent($type, $subtotal);
    if ($actual !== $expected) {
        $failed++;
        echo "FAIL $type $subtotal: expected $expected, got $actual\n";
    }
}

// The table on the page must match the discounts that are applied.
foreach (DISCOUNT_RULES as [$type, $from, $to, $percent]) {
    foreach ([$from, $to === null ? $from + 1000 : $to - 0.01] as $subtotal) {
        if (abs(discount_percent($type, $subtotal) * 100 - $percent) > 0.001) {
            $failed++;
            echo "FAIL rule $type $subtotal\n";
        }
    }
}

$amounts = [['250', 250.0], ['1,250.50', 1250.5], ['$99', 99.0], ['', null], ['abc', null], ['-50', null], ['1,5', null], ['1e5', null], [null, null]];
foreach ($amounts as [$text, $expected]) {
    if (parse_amount($text) !== $expected) {
        $failed++;
        echo 'FAIL amount ', json_encode($text), "\n";
    }
}

echo $failed ? "$failed failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);
