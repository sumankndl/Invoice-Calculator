<?php
// Works out the invoice. Money is whole cents and quantities are whole hundredths,
// because decimal numbers cannot hold every cent exactly and put some totals 1 cent out.
require_once __DIR__ . '/input.php';

// Divides by 100 and rounds a half up, using whole numbers only.
function hundredth(int $number): int
{
    return intdiv($number + 50, 100);
}

function money(int $cents): string
{
    return '$' . number_format(intdiv($cents, 100)) . sprintf('.%02d', $cents % 100);
}

// Returns [lines, errors by item]. Rows that have not been filled in are skipped.
function price_items(array $items): array
{
    $lines = $errors = [];
    foreach ($items as $i => $item) {
        if ($item['description'] === '' && $item['price'] === '' && in_array($item['quantity'], ['', '1'], true)) {
            continue;
        }
        $quantity = parse_hundredths($item['quantity']);
        $price = parse_hundredths($item['price']);
        if ($quantity === null || $quantity === 0) {
            $errors[$i]['quantity'] = 'Enter a quantity above zero, with up to 2 decimal places.';
        } elseif ($quantity > MAX_QUANTITY * 100) {
            $errors[$i]['quantity'] = 'Enter a quantity of ' . number_format(MAX_QUANTITY) . ' or less.';
        }
        if ($price === null) {
            $errors[$i]['price'] = 'Enter a price of zero or more, such as 1,250.50.';
        } elseif ($price > MAX_PRICE * 100) {
            $errors[$i]['price'] = 'Enter a price of $' . number_format(MAX_PRICE) . ' or less.';
        }
        if (!isset($errors[$i])) {
            $lines[] = [
                'description' => $item['description'] === '' ? 'Item ' . ($i + 1) : $item['description'],
                'quantity' => $quantity,
                'price' => $price,
                'amount' => hundredth($quantity * $price),
            ];
        }
    }
    if (!$lines && !$errors) {
        $errors[0]['price'] = 'Enter a price.';
    }
    return [$lines, $errors];
}

// A percentage of an amount in cents, with a half cent rounded up. The percentage is
// in whole hundredths, so 12.5% is 1250. Splitting the amount keeps large ones exact.
function percent_of(int $cents, int $percent): int
{
    return intdiv($cents, 10000) * $percent + intdiv($cents % 10000 * $percent + 5000, 10000);
}

// The discount uses the combined subtotal, and GST is added after it.
// $form needs discount, percent and gst, already checked by read_form().
function invoice_totals(array $lines, array $form): array
{
    $subtotal = array_sum(array_column($lines, 'amount'));
    $percent = 0;
    if (is_numeric($form['discount'])) {
        $percent = (int) $form['discount'] * 100;
    } elseif ($form['discount'] === 'custom') {
        $percent = parse_hundredths(rtrim($form['percent'], '% '));
    }
    $discount = percent_of($subtotal, $percent);
    $gst = $form['gst'] ? hundredth(($subtotal - $discount) * 10) : 0;
    return [
        'subtotal' => $subtotal,
        'percent' => $percent / 100,
        'discount' => $discount,
        'gst' => $gst,
        'total' => $subtotal - $discount + $gst,
    ];
}
