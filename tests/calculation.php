<?php
// Tests of the maths and of reading the form. Loaded by run.php.
require_once __DIR__ . '/../src/invoice.php';

$numbers = [['250', 25000], ['1,250.50', 125050], ['$99', 9900], ['0', 0], ['0.07', 7], ['1.5', 150], ['1 250', 125000],
    ["1\u{A0}250.5", 125050], ['$ 1 250', 125000], ['1.2k', 120000], ['1.234K', 123400], ['2 k', 200000],
    ['', null], ['abc', null], ['-50', null], ['1,5', null], ['12 50', null], ['1 234,567', null], ['1e5', null], ['0.125', null], ['k', null]];
foreach ($numbers as [$text, $expected]) {
    check('number ' . json_encode($text), $expected, parse_hundredths($text));
}
check('money', '$1,234,567.05', money(123456705));
check('money below a dollar', '$0.07', money(7));

$row = fn (string $description, string $quantity, string $price): array => compact('description', 'quantity', 'price');

// Form values for one discount: nothing, a fixed percentage, or a typed one.
function discount_form(string $percent, bool $gst = false): array
{
    $fixed = isset(DISCOUNT_CHOICES[$percent]);
    return [
        'discount' => $percent === '' ? 'none' : ($fixed ? $percent : 'custom'),
        'percent' => $fixed ? '' : $percent,
        'gst' => $gst,
    ];
}

// [percentage, items, GST, total in cents]. The first three were 1 cent out with decimal numbers.
$totals = [
    ['30', [$row('', '5', '1033.69')], false, 361791],
    ['30', [$row('', '15', '610.21')], true, 704792],
    ['25', [$row('', '2.14', '154.74')], true, 27319],
    ['25', [$row('', '1', '499.99')], false, 37499],
    ['30', [$row('', '1', '500')], false, 35000],
    ['30', [$row('', '1', '250'), $row('', '1', '250')], false, 35000],
    ['10', [$row('', '1', '100.05')], false, 9004],
    ['20', [$row('', '3', '19.99')], false, 4798],
    ['50', [$row('', '1', '500')], true, 27500],
    ['15', [$row('', '1', '0')], true, 0],
    ['', [$row('', '2', '500')], false, 100000],
    ['', [$row('', '2', '500')], true, 110000],
    ['15', [$row('', '1', '99.99')], false, 8499],
    ['12.5%', [$row('', '1', '200')], true, 19250],
    ['0', [$row('', '1', '10')], false, 1000],
    ['100', [$row('', '1', '10')], true, 0],
];
foreach ($totals as $n => [$percent, $items, $gst, $total]) {
    [$lines, $errors] = price_items($items);
    check("total $n has no errors", [], $errors);
    check("total $n", $total, invoice_totals($lines, discount_form($percent, $gst))['total']);
}
$largest = array_fill(0, MAX_ITEMS, $row('', (string) MAX_QUANTITY, (string) MAX_PRICE));
check('largest invoice stays exact', intdiv(MAX_QUANTITY * MAX_PRICE * 100 * MAX_ITEMS, 2), invoice_totals(price_items($largest)[0], discount_form('50'))['total']);

// Items: every one needs a quantity and a price. Unfinished ones are reported by position.
[$lines, $errors] = price_items([$row('Cable', '3', '19.99'), $row('', '1', ''), $row('', '2', '1,000')]);
check('unfinished item', [1 => ['price' => 'Enter a price.']], $errors);
check('amounts', [5997, 200000], array_column($lines, 'amount'));
check('unnamed item', 'Item 3', $lines[1]['description']);
$problems = fn (array $items): array => array_map('array_keys', price_items($items)[1]);
check('bad rows', [['quantity'], ['price']], $problems([$row('A', '0', '5'), $row('B', '1', 'x')]));
check('quantity without a price', [1 => ['price']], $problems([$row('A', '1', '5'), $row('', '5', '')]));
check('missing quantity', [['quantity']], $problems([$row('A', '', '5')]));
check('nothing entered', [['price']], $problems([$row('', '1', '')]));
check('too large', [['quantity', 'price']], $problems([$row('A', '100000', '100000000')]));
check('junk input', [blank_item()], read_items('x'));
check('nested junk', [$row('', '', '')], read_items([['price' => ['1']]]));
check('item limit', MAX_ITEMS, count(read_items(array_fill(0, 80, $row('', '1', '1')))));

$today = new DateTimeImmutable('2026-12-23');
check('date starts as today', '2026-12-23', empty_form($today)['date']);
check('blank date is allowed', [], read_form(['date' => ''], $today)[1]);
check('impossible date', ['date'], array_keys(read_form(['date' => '2026-02-30'], $today)[1]));
foreach ([10 => 9000, 15 => 8500, 20 => 8000] as $percent => $total) {
    $form = read_form(['discount' => (string) $percent], $today)[0];
    check("fixed $percent%", $total, invoice_totals([['amount' => 10000]], $form)['total']);
}
check('a percentage that is not offered', ['discount'], array_keys(read_form(['discount' => '25'], $today)[1]));
check('no discount by default', 'none', read_form([], $today)[0]['discount']);
check('nothing sent is allowed', [], read_form([], $today)[1]);
check('unknown discount', ['discount'], array_keys(read_form(['discount' => 'x'], $today)[1]));
foreach (['', 'abc', '-5', '100.01', '101'] as $percent) {
    check("percentage '$percent' is refused", ['percent'], array_keys(read_form(['discount' => 'custom', 'percent' => $percent], $today)[1]));
}
check('percentage is ignored when not chosen', [], read_form(['percent' => 'abc'], $today)[1]);

// Splitting the amount must give the same answer as working it out in one go.
$different = [];
for ($cents = 0; $cents < 300000; $cents += 37) {
    foreach ([1, 1250, 3333, 9999, 10000] as $percent) {
        if (percent_of($cents, $percent) !== intdiv($cents * $percent + 5000, 10000)) {
            $different[] = [$cents, $percent];
        }
    }
}
check('percentages of amounts', [], $different);

// Adjustments come after GST and can be negative.
foreach (['25' => 2500, '-50' => -5000, '-$1,250.50' => -125050, '$-5' => -500, "\u{2212}5" => -500, '+5' => 500, '--5' => null, 'abc' => null, '' => null] as $text => $expected) {
    check("adjustment $text", $expected, parse_signed_hundredths((string) $text));
}
$form = ['discount' => '10', 'percent' => '', 'gst' => true];
foreach (['' => 9900, '20' => 11900, '-99' => 0] as $adjustment => $expected) {
    check("total with adjustment $adjustment", $expected, invoice_totals([['amount' => 10000]], $form + ['adjustment' => (string) $adjustment])['total']);
}
