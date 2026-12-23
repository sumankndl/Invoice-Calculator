<?php

require __DIR__ . '/discount.php';

// filter_input gives null for a missing field and false for an array.
$customer_type = trim((string) filter_input(INPUT_POST, 'type'));
$subtotal_text = trim((string) filter_input(INPUT_POST, 'subtotal'));

$percent = $discount = $total = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_subtotal = parse_amount($subtotal_text);

    if ($customer_type === '') {
        $errors[] = 'Enter a customer type.';
    }
    if ($invoice_subtotal === null) {
        $errors[] = 'Invoice subtotal must be an amount of zero or more, such as 250 or 1,250.50.';
    }

    if ($errors) {
        http_response_code(422);
    } else {
        $discount_percent = discount_percent($customer_type, $invoice_subtotal);

        // Round the discount first, so that subtotal - discount = total on the page.
        $discount_amount = round($invoice_subtotal * $discount_percent, 2);
        $invoice_total = $invoice_subtotal - $discount_amount;

        $percent = number_format(($discount_percent * 100));
        $discount = number_format($discount_amount, 2);
        $total = number_format($invoice_total, 2);
    }
}

include 'invoice_total.php';
