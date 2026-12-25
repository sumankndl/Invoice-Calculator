<?php // The whole page. Needs the variables set in public/index.php. ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090b">
    <meta name="description" content="Work out an invoice total with a discount and GST, then print it.">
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
            <h1>Invoice Total Calculator</h1>
        </div>
    </header>

    <main class="container">
        <p class="intro">Add your items, plus a discount or GST if you need them, to get the total and an invoice you can print.</p>

        <div class="layout">
<?php require __DIR__ . '/form.php'; ?>

            <div>
<?php require __DIR__ . '/result.php'; ?>
            </div>
        </div>
    </main>

<?php
$footer = [
    'name' => 'Invoice Total Calculator',
    'tagline' => 'Discounts, GST and totals',
    'repository' => 'https://github.com/sumankndl/Invoice-Calculator',
    'licence' => 'Apache License 2.0',
    'privacy' => "If you add a logo, it isn't sent to the server. It stays in this browser tab until you remove it or close the tab.",
];
require __DIR__ . '/footer.php';
?>
    <script src="logo.js"></script>
    <script src="pages.js"></script>
</body>
</html>
