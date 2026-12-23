# Invoice-Calculator

Invoice total calculator in PHP, first built in 2021.

## Run it

Needs PHP 8.0 or later.

```
php -S localhost:8000 -t public
```

Then open http://localhost:8000.

On a web host, set the site's document root to the `public` folder. The other folders must not be reachable from the web.

## Features

- Up to 50 items. Each needs a quantity and a price. Until they are all finished, the invoice shows a draft of the finished ones. Any discount uses their combined subtotal.
- Optional 10% Australian GST, added after the discount.
- Optional adjustment, such as delivery or a deposit already paid. It is added after GST and can be negative.
- Totals are worked out in whole cents, and a half cent rounds up.
- Accepts amounts such as `1250`, `1,250`, `1 250` and `1.2k`.
- The invoice is an A4 page with a header, Bill to, Bill from, Contact, items, totals, payment details and terms. The preview, the printout and the PDF share one layout. Parts left blank are left out. Long invoices continue on more A4 pages, split in the same places in all three.
- Optional logo in the header. A plain background is removed, and dark colours are lightened to show on the dark header. The logo stays in the browser tab and is never sent to the server.
- The printout is titled "INVOICE". It is not checked against the rules for a tax invoice.
- No discount, a fixed 10%, 15% or 20%, or your own percentage.
- Help on hover, tap or keyboard focus.
- Results update as you type, and can be copied or printed. The form also works without JavaScript.

## Files

- `public/`: the page, styles, script and images. The only folder a web server should serve.
- `src/`: discount choices, calculation and form checks. To change the fixed percentages, change `src/discounts.php`.
- `views/`: the HTML.
- `tests/`: tests of the calculation and the page.

## Design

The logo, colours, fonts and footer layout come from [sumankandel.com](https://sumankandel.com). The invoice page follows a separate template and uses Poppins. Geist, JetBrains Mono and Poppins are used under the SIL Open Font License, included in `public/assets/`.

## Test it

```
php tests/run.php
```

GitHub runs the same tests on every push.
