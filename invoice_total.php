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
        <a class="brand" href="https://sumankandel.com">
            <img src="assets/sumanos-logo.webp" alt="" width="30" height="36">
            Suman Kandel
        </a>
    </header>

    <main>
        <h1>Invoice Total Calculator</h1>
        <p class="intro">Choose the customer type and enter the subtotal to get the discount and invoice total.</p>

        <div class="layout">
            <form action="." method="post">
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

                <div class="field<?php echo isset($errors['subtotal']) ? ' invalid' : ''; ?>">
                    <label for="subtotal">Invoice subtotal</label>
                    <div class="money">
                        <span aria-hidden="true">$</span>
                        <input type="text" inputmode="decimal" autocomplete="off" id="subtotal" name="subtotal" required
                               value="<?php echo htmlspecialchars($subtotal_text); ?>"<?php if (isset($errors['subtotal'])): ?> aria-invalid="true" aria-describedby="subtotal_error"<?php endif; ?><?php echo isset($errors['subtotal']) && !isset($errors['type']) ? ' autofocus' : ''; ?>>
                    </div>
<?php if (isset($errors['subtotal'])): ?>
                    <p class="error" id="subtotal_error"><?php echo $errors['subtotal']; ?></p>
<?php endif; ?>
                </div>

                <button type="submit" id="calculate_button">Calculate total</button>
            </form>

            <section class="result" aria-labelledby="result_heading">
<?php if ($has_result): ?>
                <h2 id="result_heading" tabindex="-1" autofocus>Invoice total</h2>
                <p class="total">$<?php echo $total; ?></p>
                <dl class="figures">
                    <div><dt>Subtotal</dt><dd>$<?php echo $subtotal; ?></dd></div>
                    <div><dt>Discount percent</dt><dd><?php echo $percent; ?>%</dd></div>
                    <div><dt>Discount amount</dt><dd>$<?php echo $discount; ?></dd></div>
                </dl>
<?php else: ?>
                <h2 id="result_heading">Invoice total</h2>
                <p class="empty">Your result will appear here.</p>
<?php endif; ?>

                <table class="rules">
                    <caption>Discounts</caption>
                    <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col">Subtotal</th>
                            <th scope="col">Discount</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach (DISCOUNT_RULES as [$type, $from, $to, $rule_percent]): ?>
<?php $applied = $has_result && $type === $type_choice && $invoice_subtotal >= $from && ($to === null || $invoice_subtotal < $to); ?>
                        <tr<?php echo $applied ? ' class="applied" aria-current="true"' : ''; ?>>
                            <th scope="row"><?php echo $type; ?></th>
                            <td><?php echo rule_range($from, $to); ?></td>
                            <td><?php echo $rule_percent; ?>%</td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <span>Built by Suman Kandel</span>
        <a href="https://github.com/sumankndl/Invoice-Calculator">Source on GitHub</a>
    </footer>
</body>
</html>
