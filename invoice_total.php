<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Total Calculator</title>
    <link rel="stylesheet" type="text/css" href="main.css" />
</head>
<body>
    <main> 
        <h1>Invoice Total Calculator</h1>
        <p>Enter the values below and click "Calculate".</p>
        <p>Customer types: R, C or T. Any other type gets a 10% discount.</p>
<?php if ($errors): ?>
        <ul class="errors">
<?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
        <form action="." method="post">
        <div id="data" >
            <label for="type">Customer Type:</label>
            <input type="text" id="type" name="type" required
                   value="<?php echo htmlspecialchars($customer_type); ?>"><br>

            <label for="subtotal">Invoice Subtotal:</label>
            <input type="text" inputmode="decimal" id="subtotal" name="subtotal" required
                   value="<?php echo htmlspecialchars($subtotal_text); ?>"><br>

            <label for="percent">Discount Percent:</label>
            <input type="text" id="percent" disabled
                   value="<?php echo $percent; ?>"><span>%</span><br>

            <label for="discount">Discount Amount:</label>
            <input type="text" id="discount" disabled
                   value="<?php echo $discount; ?>"><br>

            <label for="total">Invoice Total:</label>
            <input type="text" id="total" disabled
                   value="<?php echo $total; ?>"><br>
        </div>
        <div id="buttons" >
            <label>&nbsp;</label>
            <input type="submit" value="Calculate" id="calculate_button"><br>
        </div>
        </form>

    </main>
</body>
</html>
