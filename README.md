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

## Design

The logo, colours and Geist font come from [sumankandel.com](https://sumankandel.com). Geist is used under the SIL Open Font License, in `assets/Geist-OFL.txt`.

## Test it

```
php tests/run.php
```
