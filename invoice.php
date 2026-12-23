<?php
// Reads the invoice items from the form and works out the totals.
require_once __DIR__ . '/discount.php';

const MAX_ITEMS = 50;

// Turns the posted items into a clean list of text values. There is always at least one row.
function read_items(mixed $posted): array
{
    $items = [];
    foreach (is_array($posted) ? array_slice(array_values($posted), 0, MAX_ITEMS) : [] as $row) {
        $item = [];
        foreach (['description', 'quantity', 'price'] as $key) {
            $value = is_array($row) ? ($row[$key] ?? '') : '';
            $item[$key] = is_string($value) ? trim($value) : '';
        }
        $items[] = $item;
    }
    return $items ?: [blank_item()];
}

function blank_item(): array
{
    return ['description' => '', 'quantity' => '1', 'price' => ''];
}

// Returns [lines, errors]. Rows with no description and no price are skipped.
function price_items(array $items): array
{
    $lines = $errors = [];
    foreach ($items as $i => $item) {
        if ($item['description'] === '' && $item['price'] === '') {
            continue;
        }
        $quantity = parse_amount($item['quantity']);
        $price = parse_amount($item['price']);
        if ($quantity === null || $quantity <= 0) {
            $errors[$i]['quantity'] = 'Enter a quantity above zero.';
        }
        if ($price === null) {
            $errors[$i]['price'] = 'Enter a price of zero or more, such as 1,250.50.';
        }
        if (!isset($errors[$i])) {
            $lines[] = [
                'description' => $item['description'] === '' ? 'Item ' . ($i + 1) : $item['description'],
                'quantity' => $quantity,
                'price' => $price,
                'amount' => round($quantity * $price, 2),
            ];
        }
    }
    if (!$lines && !$errors) {
        $errors[0]['price'] = 'Enter a price for at least one item.';
    }
    return [$lines, $errors];
}

// Each amount is rounded to the cent, so the figures on the page always add up.
function invoice_totals(array $lines, string $customer_type, bool $add_gst): array
{
    $subtotal = round(array_sum(array_column($lines, 'amount')), 2);
    $percent = discount_percent($customer_type, $subtotal);
    $discount = round($subtotal * $percent, 2);
    $gst = $add_gst ? round(($subtotal - $discount) * 0.10, 2) : 0.0;
    return [
        'subtotal' => $subtotal,
        'percent' => $percent * 100,
        'discount' => $discount,
        'gst' => $gst,
        'total' => round($subtotal - $discount + $gst, 2),
    ];
}
