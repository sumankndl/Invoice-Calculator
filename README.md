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

- Up to 50 items, each with a quantity and price. Any discount uses their combined subtotal.
- Optional 10% Australian GST, added after the discount.
- Totals are worked out in whole cents, and a half cent rounds up.
- Accepts amounts such as `1250`, `1,250`, `1 250` and `1.2k`.
- Optional logo at the top left of the invoice. A plain background is removed. The logo stays in the browser tab and is never sent to the server.
- Optional invoice number, date, seller and customer for printing. The printout is titled "Invoice". It is not checked against the rules for a tax invoice.
- No discount, a fixed 10%, 15% or 20%, or your own percentage.
- Help on hover, tap or keyboard focus.
- Results update as you type, and can be copied or printed. The form also works without JavaScript.

## Files

- `public/`: the page, styles, script and images. The only folder a web server should serve.
- `src/`: discount choices, calculation and form checks. To change the fixed percentages, change `src/discounts.php`.
- `views/`: the HTML.
- `tests/`: tests of the calculation and the page.

## Design

The logo, colours, fonts and footer layout come from [sumankandel.com](https://sumankandel.com). Geist and JetBrains Mono are used under the SIL Open Font License, included in `public/assets/`.

## Test it

```
php tests/run.php
```

GitHub runs the same tests on every push.
