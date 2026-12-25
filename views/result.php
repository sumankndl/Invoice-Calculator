<?php
// The invoice, laid out as one A4 page. main.css sets its measurements.
$date = $form['date'] === '' ? '' : date('d/m/Y', strtotime($form['date']));
$filled = fn (string ...$names): array => array_filter(array_intersect_key($form, array_flip($names)), fn (string $value): bool => $value !== '');
$seller = $filled('seller_name', 'seller_street', 'seller_city', 'seller_extra');
$customer = $filled('customer_name', 'customer_street', 'customer_city', 'customer_extra');
$contact = $filled('phone', 'email', 'website');
// The labels on the invoice, in order.
$payment_labels = ['bank_name' => 'Bank Name', 'account_name' => 'A/C Name', 'bsb' => 'BSB', 'account_number' => 'Account #', 'payment_reference' => 'Reference'];
$payment = $filled(...array_keys($payment_labels));
$adjustment_label = $form['adjustment_label'] === '' ? 'Adjustment' : $form['adjustment_label'];
$adjustment = $totals ? ($totals['adjustment'] < 0 ? '-' : '') . money(abs($totals['adjustment'])) : '';

$summary = '';
if ($totals) {
    // Text for the Copy button. The first line is also read out when the result changes.
    $text = [($draft ? 'Draft total: ' : 'Invoice total: ') . money($totals['total'])];
    $details = [
        'Invoice number' => $form['number'],
        'Date' => $date,
        'From' => implode(', ', $seller),
        'To' => implode(', ', $customer),
        'Contact' => implode(', ', $contact),
    ];
    foreach (array_filter($details, fn (string $value): bool => $value !== '') as $label => $value) {
        $text[] = "$label: $value";
    }
    foreach ($lines as $line) {
        $text[] = $line['description'] . ': ' . $line['quantity'] / 100 . ' x ' . money($line['price']) . ' = ' . money($line['amount']);
    }
    $text[] = 'Subtotal: ' . money($totals['subtotal']);
    if ($totals['percent'] > 0) {
        $text[] = 'Discount (' . $totals['percent'] . '%): ' . money($totals['discount']);
    }
    if ($form['gst']) {
        $text[] = 'GST (10%): ' . money($totals['gst']);
    }
    if ($totals['adjustment'] !== 0) {
        $text[] = "$adjustment_label: $adjustment";
    }
    foreach ($payment_labels + ['terms' => 'Terms and conditions'] as $name => $label) {
        if ($form[$name] !== '') {
            $text[] = "$label: {$form[$name]}";
        }
    }
    $summary = implode("\n", $text);
}

$icons = [
    'phone' => '<path fill="currentColor" transform="translate(0 -2.4) scale(1 1.08)" d="M5.2 1.2 8.6.4c.6-.1 1.1.2 1.3.7l1.4 4.3c.1.5 0 1-.5 1.3L8.700 8.100c.8 3 2.300 5.600 4.500 7.800l2.300-1.100c.5-.2 1-.1 1.300.3l3.100 3.400c.4.4.4 1 0 1.400l-2.500 2.500c-.6.6-1.500.8-2.300.5C7.900 20.300 3 11.800 3.500 3.400c.1-1 .7-1.900 1.700-2.200Z"/>',
    'email' => '<path fill="currentColor" d="M0 4h24v16H0z"/><path fill="none" stroke="#fff" stroke-width="1.700" d="m2.500 6.500 9.500 7 9.500-7M2.500 17.800l6.300-6M21.500 17.800l-6.300-6"/>',
    'website' => '<g fill="none" stroke="currentColor" stroke-width="1.500"><circle cx="12" cy="12" r="11"/><ellipse cx="12" cy="12" rx="5.200" ry="11"/><path d="M12 1v22M1 12h22M2.700 6.300h18.600M2.700 17.700h18.600"/></g>',
];
?>
            <section class="result" aria-labelledby="result_heading"<?php if ($totals): ?> data-summary="<?php echo e($summary); ?>"<?php endif; ?>>
<?php if ($totals): ?>
                <p class="draft-note"<?php echo $draft ? '' : ' hidden'; ?>>This is a draft. Unfinished items aren't included.</p>
                <div class="workspace">
                    <div class="paper">
                        <div class="inv-header">
                            <div class="inv-title">
                                <h2 id="result_heading" tabindex="-1" autofocus>INVOICE</h2>
<?php if ($form['number'] !== ''): ?>
                                <p><?php echo e($form['number']); ?></p>
<?php endif; ?>
                            </div>
                            <div class="inv-brand">
                                <div class="logo-slot"></div>
<?php if ($form['seller_name'] !== ''): ?>
<?php $words = explode(' ', $form['seller_name'], 2); ?>
                                <p class="inv-name"><strong><?php echo e($words[0]); ?></strong><?php echo isset($words[1]) ? ' ' . e($words[1]) : ''; ?></p>
<?php endif; ?>
<?php if ($form['seller_tagline'] !== ''): ?>
                                <p class="inv-tagline"><?php echo e($form['seller_tagline']); ?></p>
<?php endif; ?>
                            </div>
                        </div>
                        <p class="inv-date"><?php echo $date === '' ? '' : 'DATE: ' . $date; ?></p>

                        <div class="inv-parties">
<?php foreach (['Bill to:' => $customer, 'Bill from:' => $seller] as $label => $party): ?>
                            <div>
<?php if ($party): ?>
                                <h3><?php echo $label; ?></h3>
<?php foreach ($party as $name => $value): ?>
                                <p<?php echo str_ends_with($name, '_name') ? ' class="party-name"' : ''; ?>><?php echo e($value); ?></p>
<?php endforeach; ?>
<?php endif; ?>
                            </div>
<?php endforeach; ?>
                            <div class="inv-contact">
<?php if ($contact): ?>
                                <h3>Contact</h3>
<?php foreach ($contact as $name => $value): ?>
                                <p><span><?php echo e($value); ?></span><svg viewBox="0 0 24 24" aria-hidden="true"><?php echo $icons[$name]; ?></svg></p>
<?php endforeach; ?>
<?php endif; ?>
                            </div>
                        </div>

                        <div class="inv-items">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">SL.</th>
                                        <th scope="col">Item Description</th>
                                        <th scope="col">Price</th>
                                        <th scope="col">Qty</th>
                                        <th scope="col">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php foreach ($lines as $i => $line): ?>
                                    <tr>
                                        <td><?php echo $i + 1; ?></td>
                                        <td class="item-name"><?php echo e($line['description']); ?></td>
                                        <td><?php echo money($line['price']); ?></td>
                                        <td><?php echo $line['quantity'] / 100; ?></td>
                                        <td><?php echo money($line['amount']); ?></td>
                                    </tr>
<?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="inv-lower">
                            <div>
                                <p class="inv-thanks">Thank You for Your Business</p>
<?php if ($payment): ?>
                                <h3>Payment Method</h3>
                                <dl class="inv-payment">
<?php foreach ($payment_labels as $name => $label): ?>
<?php if (isset($payment[$name])): ?>
                                    <div><dt><?php echo $label; ?></dt><dd><?php echo e($payment[$name]); ?></dd></div>
<?php endif; ?>
<?php endforeach; ?>
                                </dl>
<?php endif; ?>
                            </div>
                            <dl class="inv-sums">
                                <div><dt>Sub Total</dt><dd><?php echo money($totals['subtotal']); ?></dd></div>
<?php if ($totals['percent'] > 0): ?>
                                <div><dt>Discount (<?php echo $totals['percent']; ?>%)</dt><dd>-<?php echo money($totals['discount']); ?></dd></div>
<?php endif; ?>
<?php if ($form['gst']): ?>
                                <div><dt>GST (10%)</dt><dd><?php echo money($totals['gst']); ?></dd></div>
<?php endif; ?>
<?php if ($totals['adjustment'] !== 0): ?>
                                <div><dt><?php echo e($adjustment_label); ?></dt><dd><?php echo $adjustment; ?></dd></div>
<?php endif; ?>
                                <div class="inv-total"><dt>TOTAL</dt><dd class="total"><?php echo money($totals['total']); ?></dd></div>
                            </dl>
                        </div>
<?php if ($form['terms'] !== ''): ?>

                        <div class="inv-terms">
                            <h3>Terms &amp; Conditions</h3>
                            <p><?php echo nl2br(e($form['terms'])); ?></p>
                        </div>
<?php endif; ?>
                    </div>
                </div>
                <div class="actions js-only">
                    <button type="button" class="secondary" data-print>Print or save as PDF</button>
                    <button type="button" class="secondary" data-copy>Copy as text</button>
                </div>
<?php else: ?>
                <h2 id="result_heading" class="sr-only">Invoice</h2>
                <p class="empty">Your invoice will appear here.</p>
<?php endif; ?>
            </section>
