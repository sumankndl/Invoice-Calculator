# Invoice-Calculator

Invoice total calculator in PHP, built with switch and if-else statements.

| Customer type | Subtotal | Discount |
|---|---|---|
| R | under $100 | 0% |
| R | $100 to under $250 | 10% |
| R | $250 to under $500 | 25% |
| R | $500 and over | 30% |
| C | any | 20% |
| T | under $500 | 40% |
| T | $500 and over | 50% |
| Any other | any | 10% |

## Run it

Needs PHP 8.0 or later.

```
php -S localhost:8000
```

Then open http://localhost:8000.

## Features

- Up to 50 items, each with a quantity and price. The discount uses their combined subtotal.
- Optional 10% GST, added after the discount.
- Results update as you type, and can be copied or printed. The form also works without JavaScript.

## Design

The logo, colours, fonts and footer layout come from [sumankandel.com](https://sumankandel.com). Geist and JetBrains Mono are used under the SIL Open Font License, included in `assets/`.

## Test it

```
php tests/run.php
```
