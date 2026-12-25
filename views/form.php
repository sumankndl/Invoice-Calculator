<?php
// A small "i" button that shows help on hover, keyboard focus or tap.
function info(string $id, string $label, string $text): void
{
?>
                            <button type="button" class="info" aria-label="<?php echo $label; ?>" aria-describedby="<?php echo $id; ?>">i</button>
                            <span class="tip" role="tooltip" id="<?php echo $id; ?>"><?php echo $text; ?></span>
<?php
}

// One optional line of text for the invoice.
function detail(array $form, string $name, string $label, string $mode = 'text'): void
{
?>
                    <div class="field">
                        <label for="<?php echo $name; ?>"><?php echo $label; ?></label>
                        <input class="plain" type="text" inputmode="<?php echo $mode; ?>" autocomplete="off" maxlength="120" id="<?php echo $name; ?>" name="<?php echo $name; ?>" value="<?php echo e($form[$name]); ?>">
                    </div>
<?php
}

// Keeps a group open when something in it is filled in.
function group_open(array $form, array $names): string
{
    return implode('', array_intersect_key($form, array_flip($names))) === '' ? '' : ' open';
}
?>
            <form action="." method="post">
                <!-- Pressing Enter uses the first button in a form, so it must be Calculate, not Remove. -->
                <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Calculate total</button>

                <!-- On small screens this stays at the top while the form is in view. -->
                <a class="result-bar" href="#result_heading">
<?php if ($totals): ?>
                    <span><?php echo $draft ? 'Draft total' : 'Invoice total'; ?> <strong><?php echo money($totals['total']); ?></strong></span>
<?php if ($form['discount'] !== 'none'): ?>
                    <span>Discount <strong><?php echo $totals['percent']; ?>%</strong></span>
<?php endif; ?>
<?php else: ?>
                    <span>Your invoice total will show here</span>
<?php endif; ?>
                </a>

                <fieldset class="field">
                    <legend>Discount</legend>
                    <div class="choices discounts has-info">
<?php info('discount_help', 'About the discount', 'This comes off the combined price of all your items, before any GST is added. Choose Custom percentage to type your own.'); ?>
<?php foreach (DISCOUNT_CHOICES as $value => $label): ?>
<?php $value = (string) $value; ?>
                        <label><input type="radio" name="discount" value="<?php echo $value; ?>"<?php echo $form['discount'] === $value ? ' checked' : ''; ?>> <?php echo $label; ?></label>
<?php endforeach; ?>
                    </div>
<?php if (isset($errors['discount'])): ?>
                    <p class="error"><?php echo $errors['discount']; ?></p>
<?php endif; ?>
                </fieldset>

                <!-- main.css shows this only while Custom percentage is chosen. -->
                <div class="field custom-only<?php echo isset($errors['percent']) ? ' invalid' : ''; ?>">
                    <label for="percent">Your discount percentage</label>
                    <div class="money percent">
                        <input type="text" inputmode="decimal" autocomplete="off" maxlength="10" id="percent" name="percent" value="<?php echo e($form['percent']); ?>"<?php if (isset($errors['percent'])): ?> aria-invalid="true" aria-describedby="percent_error" autofocus<?php endif; ?>>
                        <span aria-hidden="true">%</span>
                    </div>
<?php if (isset($errors['percent'])): ?>
                    <p class="error" id="percent_error"><?php echo $errors['percent']; ?></p>
<?php endif; ?>
                </div>

                <div class="items">
                    <p class="hint required-note"><span aria-hidden="true">*</span> Required</p>
<?php $first_error = array_key_first($item_errors); ?>
<?php foreach ($form['items'] as $i => $item): ?>
<?php $error = $item_errors[$i] ?? []; ?>
                    <div class="item" role="group" aria-label="Item <?php echo $i + 1; ?>">
                        <div class="field wide">
                            <label for="description_<?php echo $i; ?>">Item <?php echo $i + 1; ?> (description is optional)</label>
                            <input class="plain" type="text" autocomplete="off" maxlength="200" id="description_<?php echo $i; ?>" name="items[<?php echo $i; ?>][description]" value="<?php echo e($item['description']); ?>">
                        </div>
                        <div class="field<?php echo isset($error['quantity']) ? ' invalid' : ''; ?>">
                            <label for="quantity_<?php echo $i; ?>">Quantity <span aria-hidden="true">*</span></label>
                            <input class="plain" type="text" inputmode="decimal" autocomplete="off" id="quantity_<?php echo $i; ?>" name="items[<?php echo $i; ?>][quantity]" required value="<?php echo e($item['quantity']); ?>"<?php if (isset($error['quantity'])): ?> aria-invalid="true" aria-describedby="quantity_error_<?php echo $i; ?>"<?php endif; ?><?php echo $first_error === $i && isset($error['quantity']) && !$errors ? ' autofocus' : ''; ?>>
                        </div>
                        <div class="field has-info<?php echo isset($error['price']) ? ' invalid' : ''; ?>">
                            <label for="price_<?php echo $i; ?>">Price each <span aria-hidden="true">*</span></label>
<?php if ($i === 0): ?>
<?php info('price_help', 'About prices', 'The price of one, before any discount or GST. You can type 1250, 1,250 or 1.2k.'); ?>
<?php endif; ?>
                            <div class="money">
                                <span aria-hidden="true">$</span>
                                <input type="text" inputmode="decimal" autocomplete="off" id="price_<?php echo $i; ?>" name="items[<?php echo $i; ?>][price]" required value="<?php echo e($item['price']); ?>"<?php if (isset($error['price'])): ?> aria-invalid="true" aria-describedby="price_error_<?php echo $i; ?>"<?php endif; ?><?php echo $first_error === $i && !isset($error['quantity']) && !$errors ? ' autofocus' : ''; ?>>
                            </div>
                        </div>
                        <button type="submit" class="secondary remove" name="change" value="remove-<?php echo $i; ?>" formnovalidate aria-label="Remove item <?php echo $i + 1; ?>" title="Remove item <?php echo $i + 1; ?>">&times;</button>
<?php foreach ($error as $field => $message): ?>
                        <p class="error" id="<?php echo $field; ?>_error_<?php echo $i; ?>"><?php echo $message; ?></p>
<?php endforeach; ?>
                    </div>
<?php endforeach; ?>
<?php if (count($form['items']) < MAX_ITEMS): ?>
                    <button type="submit" class="secondary" name="change" value="add" formnovalidate>Add item</button>
<?php endif; ?>
<?php if (isset($errors['items'])): ?>
                    <p class="error"><?php echo $errors['items']; ?></p>
<?php endif; ?>
                </div>

                <div class="field has-info">
                    <label class="check"><input type="checkbox" name="gst" value="1"<?php echo $form['gst'] ? ' checked' : ''; ?>> Add 10% GST after the discount</label>
<?php info('gst_help', 'About GST', 'GST is worked out after any discount comes off. Leave this off if your prices already include GST.'); ?>
                </div>

                <details class="extra"<?php echo isset($errors['adjustment']) ? ' open' : group_open($form, ['adjustment', 'adjustment_label']); ?>>
                    <summary>Other adjustment</summary>
                    <div class="pair">
                        <div class="field">
                            <label for="adjustment_label">What it is for</label>
                            <input class="plain" type="text" autocomplete="off" maxlength="40" placeholder="Adjustment" id="adjustment_label" name="adjustment_label" value="<?php echo e($form['adjustment_label']); ?>">
                        </div>
                        <div class="field<?php echo isset($errors['adjustment']) ? ' invalid' : ''; ?>">
                            <label for="adjustment">Amount ($)</label>
                            <input class="plain" type="text" autocomplete="off" maxlength="20" id="adjustment" name="adjustment" value="<?php echo e($form['adjustment']); ?>"<?php if (isset($errors['adjustment'])): ?> aria-invalid="true" aria-describedby="adjustment_error"<?php endif; ?>>
<?php if (isset($errors['adjustment'])): ?>
                            <p class="error" id="adjustment_error"><?php echo $errors['adjustment']; ?></p>
<?php endif; ?>
                        </div>
                    </div>
                    <p class="hint">Use this for delivery, or a deposit already paid. Type a minus to take money off, such as -50. It's added after GST, so there's no GST on it.</p>
                </details>

                <div class="pair">
                    <div class="field">
                        <label for="number">Invoice number</label>
                        <input class="plain" type="text" autocomplete="off" maxlength="50" id="number" name="number" value="<?php echo e($form['number']); ?>">
                    </div>
                    <div class="field<?php echo isset($errors['date']) ? ' invalid' : ''; ?>">
                        <label for="date">Date</label>
                        <input class="plain" type="date" id="date" name="date" value="<?php echo e($form['date']); ?>"<?php if (isset($errors['date'])): ?> aria-invalid="true" aria-describedby="date_error"<?php endif; ?>>
<?php if (isset($errors['date'])): ?>
                        <p class="error" id="date_error"><?php echo $errors['date']; ?></p>
<?php endif; ?>
                    </div>
                </div>

                <details class="extra"<?php echo group_open($form, ['seller_name', 'seller_tagline', 'seller_street', 'seller_city', 'seller_extra', 'phone', 'email', 'website']); ?>>
                    <summary>Your logo and business</summary>
                    <!-- No name on these, so the browser never sends them. See logo.js. -->
                    <div class="field js-only">
                        <label for="logo">Your logo</label>
                        <input class="plain" type="file" id="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" aria-describedby="logo_hint">
                        <p class="hint" id="logo_hint">PNG, JPG, WebP or SVG, up to 5 MB. It stays in this browser tab and isn't uploaded to the server.</p>
                        <label class="check"><input type="checkbox" id="logo_clear" checked> Remove a plain background</label>
                        <div class="logo-preview" hidden></div>
                        <button type="button" class="secondary" id="logo_remove" hidden>Remove logo</button>
                        <p class="hint" id="logo_note" role="status"></p>
                    </div>
<?php detail($form, 'seller_name', 'Business name'); ?>
<?php detail($form, 'seller_tagline', 'Tagline'); ?>
<?php detail($form, 'seller_street', 'Street address'); ?>
<?php detail($form, 'seller_city', 'City and country'); ?>
<?php detail($form, 'seller_extra', 'More address or business details'); ?>
<?php detail($form, 'phone', 'Phone', 'tel'); ?>
<?php detail($form, 'email', 'Email', 'email'); ?>
<?php detail($form, 'website', 'Website', 'url'); ?>
                </details>

                <details class="extra"<?php echo group_open($form, ['customer_name', 'customer_street', 'customer_city', 'customer_extra']); ?>>
                    <summary>Customer</summary>
<?php detail($form, 'customer_name', 'Customer name'); ?>
<?php detail($form, 'customer_street', 'Street address'); ?>
<?php detail($form, 'customer_city', 'City and country'); ?>
<?php detail($form, 'customer_extra', 'More address details'); ?>
                </details>

                <details class="extra"<?php echo group_open($form, ['bank_name', 'account_name', 'bsb', 'account_number', 'payment_reference', 'terms']); ?>>
                    <summary>Payment and terms</summary>
<?php detail($form, 'bank_name', 'Bank name'); ?>
<?php detail($form, 'account_name', 'Account name'); ?>
<?php detail($form, 'bsb', 'BSB'); ?>
<?php detail($form, 'account_number', 'Account number'); ?>
<?php detail($form, 'payment_reference', 'Payment reference'); ?>
                    <div class="field">
                        <label for="terms">Terms and conditions</label>
                        <textarea class="plain" rows="4" maxlength="1500" id="terms" name="terms"><?php echo "\n" . e($form['terms']); ?></textarea>
                    </div>
                </details>

                <div class="form-end">
                    <button type="submit" class="primary" id="calculate_button">Calculate total</button>
                    <a class="secondary" href=".">Start again</a>
                </div>
                <p id="status" role="status"></p>
                <p id="announcer" class="sr-only" role="status"></p>
            </form>
