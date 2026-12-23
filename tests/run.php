<?php
// Run with: php tests/run.php
require __DIR__ . '/../invoice.php';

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

function check(string $name, mixed $expected, mixed $actual): void
{
    global $failed;
    if ($expected != $actual) {
        $failed++;
        echo "FAIL $name: expected ", json_encode($expected), ', got ', json_encode($actual), "\n";
    }
}

// Items: blank rows are skipped, bad rows are reported by position.
$row = fn($description, $quantity, $price) => compact('description', 'quantity', 'price');
[$lines, $errors] = price_items([$row('Cable', '3', '19.99'), $row('', '1', ''), $row('', '2', '1,000')]);
check('valid items', [], $errors);
check('amounts', [59.97, 2000.0], array_column($lines, 'amount'));
check('unnamed item', 'Item 3', $lines[1]['description']);
check('bad rows', [0 => ['quantity'], 1 => ['price']], array_map('array_keys', price_items([$row('A', '0', '5'), $row('B', '1', 'x')])[1]));
check('nothing entered', [0], array_keys(price_items([$row('', '1', '')])[1]));
check('junk input', [blank_item()], read_items('x'));
check('nested junk', [$row('', '', '')], read_items([['price' => ['1']]]));
check('item limit', MAX_ITEMS, count(read_items(array_fill(0, 80, $row('', '1', '1')))));

// Totals: the discount uses the combined subtotal, and GST is added after it.
$one = fn($amount) => [['amount' => $amount]];
check('no GST', ['subtotal' => 500, 'percent' => 50, 'discount' => 250, 'gst' => 0, 'total' => 250], invoice_totals($one(500), 'T', false));
check('GST', ['subtotal' => 500, 'percent' => 50, 'discount' => 250, 'gst' => 25, 'total' => 275], invoice_totals($one(500), 'T', true));
check('combined subtotal', 30, invoice_totals([['amount' => 250], ['amount' => 250]], 'R', false)['percent']);
check('cents', 90.04, invoice_totals($one(100.05), 'R', false)['total']);

echo $failed ? "$failed failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);
