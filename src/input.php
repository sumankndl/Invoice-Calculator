<?php
// Reading and checking what was typed into the form.
require_once __DIR__ . '/discounts.php';

const MAX_ITEMS = 50;
// These limits keep every calculation inside PHP's whole number range.
const MAX_QUANTITY = 99999;
const MAX_PRICE = 99999999;

// Makes text safe to show inside HTML.
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE);
}

// Turns text such as "1,250", "$1 250.50" or "1.2k" into whole hundredths, so $1.50 is 150.
// Returns null when the text is not a valid, non-negative number.
function parse_hundredths(string $text): ?int
{
    // Copied amounts can contain non-breaking spaces.
    $text = trim(str_replace("\u{A0}", ' ', $text));
    $text = ltrim(ltrim($text, '$'));

    // "1.2k" means 1,200.
    if (preg_match('/^(\d{1,9})(?:\.(\d{1,3}))? ?k$/Di', $text, $match)) {
        return ((int) $match[1] * 1000 + (int) str_pad($match[2] ?? '', 3, '0')) * 100;
    }
    if (!preg_match('/^(\d{1,12}|\d{1,3}(?:,\d{3}){1,3}|\d{1,3}(?: \d{3}){1,3})(?:\.(\d{1,2}))?$/D', $text, $match)) {
        return null;
    }
    return (int) str_replace([',', ' '], '', $match[1]) * 100 + (int) str_pad($match[2] ?? '', 2, '0');
}

// Optional text shown on the invoice. Anything left blank is left off.
const DETAILS = [
    'number', 'seller_name', 'seller_tagline', 'seller_street', 'seller_city', 'seller_extra',
    'phone', 'email', 'website', 'customer_name', 'customer_street', 'customer_city', 'customer_extra',
    'bank_name', 'account_name', 'bsb', 'account_number', 'payment_reference', 'terms', 'adjustment_label',
];

// The same as parse_hundredths(), but a minus in front is allowed.
function parse_signed_hundredths(string $text): ?int
{
    preg_match('/^\s*\$?\s*([-+]?)(.*)$/Ds', str_replace("\u{2212}", '-', $text), $match);
    $number = parse_hundredths($match[2] ?? '');
    return $number === null ? null : ($match[1] === '-' ? -$number : $number);
}

function blank_item(): array
{
    return ['description' => '', 'quantity' => '1', 'price' => ''];
}

function text_value(mixed $value): string
{
    return is_string($value) ? trim($value) : '';
}

// Turns the posted items into a clean list of text values. There is always at least one row.
function read_items(mixed $posted): array
{
    $items = [];
    foreach (is_array($posted) ? array_slice(array_values($posted), 0, MAX_ITEMS) : [] as $row) {
        $item = [];
        foreach (['description', 'quantity', 'price'] as $key) {
            $item[$key] = is_array($row) ? text_value($row[$key] ?? '') : '';
        }
        $items[] = $item;
    }
    return $items ?: [blank_item()];
}

// The form as it looks before anything is typed.
function empty_form(DateTimeInterface $today): array
{
    return [
        'discount' => 'none',
        'percent' => '',
        'items' => [blank_item()],
        'gst' => false,
        'adjustment' => '',
        'date' => $today->format('Y-m-d'),
    ] + array_fill_keys(DETAILS, '');
}

// Reads a submitted form. Returns [form values to show again, errors by field].
function read_form(array $post, DateTimeInterface $today): array
{
    $form = empty_form($today);
    $errors = [];

    $discount = text_value($post['discount'] ?? 'none');
    if (isset(DISCOUNT_CHOICES[$discount])) {
        $form['discount'] = $discount;
    } else {
        $errors['discount'] = 'Choose one of the listed discounts.';
    }

    $form['percent'] = text_value($post['percent'] ?? '');
    $percent = parse_hundredths(rtrim($form['percent'], '% '));
    if ($form['discount'] === 'custom' && ($percent === null || $percent > 10000)) {
        $errors['percent'] = 'Enter a discount from 0 to 100, such as 15 or 12.5.';
    }

    $form['items'] = read_items($post['items'] ?? null);
    if (is_array($post['items'] ?? null) && count($post['items']) > MAX_ITEMS) {
        $errors['items'] = 'Only the first ' . MAX_ITEMS . ' items were kept. Put the rest on another invoice.';
    }
    $form['gst'] = isset($post['gst']);

    $form['adjustment'] = text_value($post['adjustment'] ?? '');
    $adjustment = parse_signed_hundredths($form['adjustment']);
    if ($form['adjustment'] !== '' && ($adjustment === null || abs($adjustment) > MAX_PRICE * 100)) {
        $errors['adjustment'] = 'Enter an amount such as 25 or -50.';
    }

    foreach (['date', ...DETAILS] as $field) {
        $form[$field] = text_value($post[$field] ?? $form[$field]);
    }
    $date_ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $form['date'], $match) && checkdate((int) $match[2], (int) $match[3], (int) $match[1]);
    if ($form['date'] !== '' && !$date_ok) {
        $form['date'] = '';
        $errors['date'] = 'Enter a real date, or leave it blank.';
    }
    return [$form, $errors];
}
