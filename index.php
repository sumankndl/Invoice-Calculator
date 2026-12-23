<?php

require __DIR__ . '/discount.php';

// filter_input gives null for a missing field and false for an array.
$customer_type = trim((string) filter_input(INPUT_POST, 'type'));
$subtotal_text = trim((string) filter_input(INPUT_POST, 'subtotal'));

$errors = [];
$has_result = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_subtotal = parse_amount($subtotal_text);

    if ($customer_type === '') {
        $errors['type'] = 'Choose a customer type.';
    }
    if ($invoice_subtotal === null) {
        $errors['subtotal'] = 'Enter an amount of zero or more, such as 1,250.50.';
    }

    if ($errors) {
        http_response_code(422);
    } else {
        $has_result = true;
        $discount_percent = discount_percent($customer_type, $invoice_subtotal);

        // Round the discount first, so that subtotal - discount = total on the page.
        $discount_amount = round($invoice_subtotal * $discount_percent, 2);
        $invoice_total = $invoice_subtotal - $discount_amount;

        $percent = number_format(($discount_percent * 100));
        $discount = number_format($discount_amount, 2);
        $total = number_format($invoice_total, 2);
        $subtotal = number_format($invoice_subtotal, 2);
    }
}

// R, C and T have their own discounts. Any other type counts as "Other".
$type_choice = strtoupper($customer_type);
if ($type_choice !== '' && !in_array($type_choice, ['R', 'C', 'T'], true)) {
    $type_choice = 'Other';
}

include 'invoice_total.php';
