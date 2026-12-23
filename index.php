<?php

require __DIR__ . '/invoice.php';

// filter_input gives null for a missing field and false for an array.
$customer_type = trim((string) filter_input(INPUT_POST, 'type'));
$items = read_items($_POST['items'] ?? null);
$add_gst = isset($_POST['gst']);

$errors = [];
$item_errors = [];
$has_result = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // "Add item" and "Remove" send the form too, so they work without JavaScript.
    $change = is_string($_POST['change'] ?? null) ? $_POST['change'] : '';
    if ($change === 'add' && count($items) < MAX_ITEMS) {
        $items[] = blank_item();
    } elseif (preg_match('/^remove-(\d+)$/D', $change, $match)) {
        unset($items[(int) $match[1]]);
        $items = array_values($items) ?: [blank_item()];
    }

    if ($customer_type === '') {
        $errors['type'] = 'Choose a customer type.';
    }
    [$lines, $item_errors] = price_items($items);

    if (!$errors && !$item_errors) {
        $has_result = true;
        $totals = invoice_totals($lines, $customer_type, $add_gst);

        $percent = number_format($totals['percent']);
        $subtotal = number_format($totals['subtotal'], 2);
        $discount = number_format($totals['discount'], 2);
        $gst = number_format($totals['gst'], 2);
        $total = number_format($totals['total'], 2);

        // Text for the Copy button. The first line is also read out when the result changes.
        $summary = ["Invoice total: \$$total"];
        foreach ($lines as $line) {
            $summary[] = $line['description'] . ': ' . (float) $line['quantity'] . ' x $' . number_format($line['price'], 2) . ' = $' . number_format($line['amount'], 2);
        }
        $summary[] = "Subtotal: \$$subtotal";
        $summary[] = "Discount ($percent%): \$$discount";
        if ($add_gst) {
            $summary[] = "GST (10%): \$$gst";
        }
        $summary = implode("\n", $summary);
    } elseif ($change !== '') {
        // Still filling in the form: do not show errors yet.
        $errors = $item_errors = [];
    } else {
        http_response_code(422);
    }
}

// R, C and T have their own discounts. Any other type counts as "Other".
$type_choice = strtoupper($customer_type);
if ($type_choice !== '' && !in_array($type_choice, ['R', 'C', 'T'], true)) {
    $type_choice = 'Other';
}

include 'invoice_total.php';
