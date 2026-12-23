<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090b">
    <meta name="description" content="Work out an invoice total from the customer type and subtotal.">
    <title>Invoice Total Calculator</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
    <link rel="stylesheet" type="text/css" href="main.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a class="brand" href="https://sumankandel.com" aria-label="Suman Kandel, main website">
                <img src="assets/sumanos-logo.webp" alt="" width="30" height="36">
            </a>
        </div>
    </header>

    <main class="container">
        <h1>Invoice Total Calculator</h1>
        <p class="intro">Add your items and choose the customer type to get the discount, GST and invoice total.</p>

        <div class="layout">
            <form action="." method="post">
                <!-- Pressing Enter uses the first button in a form, so it must be Calculate, not Remove. -->
                <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Calculate total</button>

                <fieldset class="field">
                    <legend>Customer type</legend>
                    <div class="choices">
<?php foreach (['R', 'C', 'T', 'Other'] as $i => $type): ?>
                        <label><input type="radio" name="type" value="<?php echo $type; ?>" required<?php echo $type_choice === $type ? ' checked' : ''; ?><?php echo $i === 0 && isset($errors['type']) ? ' autofocus' : ''; ?>> <?php echo $type; ?></label>
<?php endforeach; ?>
                    </div>
<?php if (isset($errors['type'])): ?>
                    <p class="error"><?php echo $errors['type']; ?></p>
<?php endif; ?>
                </fieldset>

                <div class="items">
<?php $first_error = array_key_first($item_errors); ?>
<?php foreach ($items as $i => $item): ?>
<?php $error = $item_errors[$i] ?? []; ?>
                    <div class="item" role="group" aria-label="Item <?php echo $i + 1; ?>">
                        <div class="field wide">
                            <label for="description_<?php echo $i; ?>">Item <?php echo $i + 1; ?> (description is optional)</label>
                            <input class="plain" type="text" autocomplete="off" maxlength="200" id="description_<?php echo $i; ?>" name="items[<?php echo $i; ?>][description]" value="<?php echo htmlspecialchars($item['description']); ?>">
                        </div>
                        <div class="field<?php echo isset($error['quantity']) ? ' invalid' : ''; ?>">
                            <label for="quantity_<?php echo $i; ?>">Quantity</label>
                            <input class="plain" type="text" inputmode="decimal" autocomplete="off" id="quantity_<?php echo $i; ?>" name="items[<?php echo $i; ?>][quantity]" value="<?php echo htmlspecialchars($item['quantity']); ?>"<?php if (isset($error['quantity'])): ?> aria-invalid="true" aria-describedby="error_<?php echo $i; ?>"<?php endif; ?><?php echo $first_error === $i && isset($error['quantity']) && !$errors ? ' autofocus' : ''; ?>>
                        </div>
                        <div class="field<?php echo isset($error['price']) ? ' invalid' : ''; ?>">
                            <label for="price_<?php echo $i; ?>">Price each</label>
                            <div class="money">
                                <span aria-hidden="true">$</span>
                                <input type="text" inputmode="decimal" autocomplete="off" id="price_<?php echo $i; ?>" name="items[<?php echo $i; ?>][price]" value="<?php echo htmlspecialchars($item['price']); ?>"<?php if (isset($error['price'])): ?> aria-invalid="true" aria-describedby="error_<?php echo $i; ?>"<?php endif; ?><?php echo $first_error === $i && !isset($error['quantity']) && !$errors ? ' autofocus' : ''; ?>>
                            </div>
                        </div>
                        <button type="submit" class="secondary remove" name="change" value="remove-<?php echo $i; ?>" formnovalidate aria-label="Remove item <?php echo $i + 1; ?>" title="Remove item <?php echo $i + 1; ?>">&times;</button>
<?php if ($error): ?>
                        <p class="error" id="error_<?php echo $i; ?>"><?php echo implode(' ', $error); ?></p>
<?php endif; ?>
                    </div>
<?php endforeach; ?>
<?php if (count($items) < MAX_ITEMS): ?>
                    <button type="submit" class="secondary" name="change" value="add" formnovalidate>Add item</button>
<?php endif; ?>
                </div>

                <div class="field">
                    <label class="check"><input type="checkbox" name="gst" value="1"<?php echo $add_gst ? ' checked' : ''; ?>> Add 10% GST after the discount</label>
                </div>

                <div class="form-end">
                    <button type="submit" class="primary" id="calculate_button">Calculate total</button>
                    <a class="secondary" href=".">Start again</a>
                </div>
                <p id="status" role="status"></p>
                <p id="announcer" class="sr-only" role="status"></p>
            </form>

            <div>
            <section class="result" aria-labelledby="result_heading"<?php if ($has_result): ?> data-summary="<?php echo htmlspecialchars($summary); ?>"<?php endif; ?>>
<?php if ($has_result): ?>
                <h2 id="result_heading" tabindex="-1" autofocus>Invoice total</h2>
                <p class="total">$<?php echo $total; ?></p>
                <dl class="figures">
                    <div><dt>Subtotal</dt><dd>$<?php echo $subtotal; ?></dd></div>
                    <div><dt>Discount percent</dt><dd><?php echo $percent; ?>%</dd></div>
                    <div><dt>Discount amount</dt><dd>$<?php echo $discount; ?></dd></div>
<?php if ($add_gst): ?>
                    <div><dt>GST (10%)</dt><dd>$<?php echo $gst; ?></dd></div>
<?php endif; ?>
                </dl>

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
                            <th scope="row" class="item-name"><?php echo htmlspecialchars($line['description']); ?></th>
                            <td><?php echo (float) $line['quantity']; ?></td>
                            <td class="optional">$<?php echo number_format($line['price'], 2); ?></td>
                            <td>$<?php echo number_format($line['amount'], 2); ?></td>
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
                <p class="empty">Your result will appear here.</p>
<?php endif; ?>
            </section>

            <details class="rules-card" open>
                <summary>Discount rules</summary>
                <table class="rules">
                    <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col">Subtotal</th>
                            <th scope="col">Discount</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach (DISCOUNT_RULES as [$type, $from, $to, $rule_percent]): ?>
<?php $applied = $has_result && $type === $type_choice && $totals['subtotal'] >= $from && ($to === null || $totals['subtotal'] < $to); ?>
                        <tr<?php echo $applied ? ' class="applied" aria-current="true"' : ''; ?>>
                            <th scope="row"><?php echo $type; ?></th>
                            <td><?php echo rule_range($from, $to); ?></td>
                            <td><?php echo $rule_percent; ?>%</td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </details>
            </div>
        </div>
    </main>

<?php
$footer = [
    'name' => 'Invoice Total Calculator',
    'tagline' => 'Discounts, GST and totals',
    'repository' => 'https://github.com/sumankndl/Invoice-Calculator',
    'licence' => 'Apache License 2.0',
];
include __DIR__ . '/footer.php';
?>
</body>
</html>
