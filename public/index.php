<?php
// The only PHP file a web server needs to reach. Everything else stays outside this folder.
require __DIR__ . '/../src/invoice.php';

header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; "
    . "img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Invoices can name people and prices, so browsers and proxies should not keep a copy.
header('Cache-Control: no-store');

// Without a time zone PHP uses UTC, which shows yesterday's date on Australian mornings.
date_default_timezone_set('Australia/Melbourne');
$today = new DateTimeImmutable();

$form = empty_form($today);
$errors = [];
$item_errors = [];
$draft = false;
$lines = [];
$totals = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$form, $errors] = read_form($_POST, $today);

    // "Add item" and "Remove" send the form too, so they work without JavaScript.
    $change = text_value($_POST['change'] ?? '');
    if ($change === 'add' && count($form['items']) < MAX_ITEMS) {
        $form['items'][] = blank_item();
    } elseif (preg_match('/^remove-(\d+)$/D', $change, $match)) {
        unset($form['items'][(int) $match[1]]);
        $form['items'] = array_values($form['items']) ?: [blank_item()];
    }

    [$lines, $item_errors] = price_items($form['items']);
    // While something is unfinished, show a draft of the finished items.
    // Without a usable discount and adjustment there is no total to show.
    if ($lines && !array_intersect_key($errors, ['discount' => 0, 'percent' => 0, 'adjustment' => 0])) {
        $totals = invoice_totals($lines, $form);
        if ($totals['total'] < 0) {
            $errors['adjustment'] = 'This takes the total below zero. Enter a smaller amount.';
            $totals = null;
        }
    }
    $draft = $errors || $item_errors;
    if ($change !== '') {
        // Still filling in the form: do not mark the fields as wrong yet.
        $errors = $item_errors = [];
    } elseif ($draft) {
        http_response_code(422);
    }
}

require __DIR__ . '/../views/page.php';
