<?php
$details = array_filter([
    'Invoice number' => $form['number'],
    'Date' => $form['date'] === '' ? '' : date('d/m/Y', strtotime($form['date'])),
    'From' => $form['seller'],
    'To' => $form['customer'],
], fn (string $value): bool => $value !== '');

$summary = '';
if ($totals) {
    // Text for the Copy button. The first line is also read out when the result changes.
    $text = ['Invoice total: ' . money($totals['total'])];
    foreach ($details as $label => $value) {
        $text[] = "$label: $value";
    }
    foreach ($lines as $line) {
        $text[] = $line['description'] . ': ' . $line['quantity'] / 100 . ' x ' . money($line['price']) . ' = ' . money($line['amount']);
    }
    $text[] = 'Subtotal: ' . money($totals['subtotal']);
    if ($form['discount'] !== 'none') {
        $text[] = 'Discount (' . $totals['percent'] . '%): ' . money($totals['discount']);
    }
    if ($form['gst']) {
        $text[] = 'GST (10%): ' . money($totals['gst']);
    }
    $summary = implode("\n", $text);
}
?>
            <section class="result" aria-labelledby="result_heading"<?php if ($totals): ?> data-summary="<?php echo e($summary); ?>"<?php endif; ?>>
<?php if ($totals): ?>
                <div class="logo-slot"></div>
                <p class="print-title">Invoice</p>
                <h2 id="result_heading" tabindex="-1" autofocus>Invoice total</h2>
                <p class="total"><?php echo money($totals['total']); ?></p>
                <dl class="figures">
                    <div><dt>Subtotal</dt><dd><?php echo money($totals['subtotal']); ?></dd></div>
<?php if ($form['discount'] !== 'none'): ?>
                    <div><dt>Discount percent</dt><dd><?php echo $totals['percent']; ?>%</dd></div>
                    <div><dt>Discount amount</dt><dd><?php echo money($totals['discount']); ?></dd></div>
<?php endif; ?>
<?php if ($form['gst']): ?>
                    <div><dt>GST (10%)</dt><dd><?php echo money($totals['gst']); ?></dd></div>
<?php endif; ?>
                </dl>

<?php if ($details): ?>
                <dl class="figures details">
<?php foreach ($details as $label => $value): ?>
                    <div><dt><?php echo $label; ?></dt><dd><?php echo nl2br(e($value)); ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php endif; ?>

                <table>
                    <caption>Items</caption>
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Quantity</th>
                            <th scope="col" class="optional">Price each</th>
                            <th scope="col">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($lines as $line): ?>
                        <tr class="active">
                            <th scope="row" class="item-name"><?php echo e($line['description']); ?></th>
                            <td><?php echo $line['quantity'] / 100; ?></td>
                            <td class="optional"><?php echo money($line['price']); ?></td>
                            <td><?php echo money($line['amount']); ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>

                <div class="actions js-only">
                    <button type="button" class="secondary" data-copy>Copy result</button>
                    <button type="button" class="secondary" data-print>Print</button>
                </div>
<?php else: ?>
                <h2 id="result_heading">Invoice total</h2>
<?php if ($missing): ?>
                <p class="empty">To see the total:</p>
                <ul class="missing">
<?php foreach ($missing as $message): ?>
                    <li><?php echo $message; ?></li>
<?php endforeach; ?>
                </ul>
<?php else: ?>
                <p class="empty">Your result will appear here.</p>
<?php endif; ?>
<?php endif; ?>
            </section>
