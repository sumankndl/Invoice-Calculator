<?php
// Discount rules, kept apart from the page so they can be tested.

function discount_percent(string $customer_type, float $invoice_subtotal): float
{
    //Switch_statements
    switch (strtoupper($customer_type)) {
        case 'R':
            if ($invoice_subtotal < 100) {
                $discount_percent = .0;
            } else if ($invoice_subtotal < 250) {
                $discount_percent = .1;
            } else if ($invoice_subtotal < 500) {
                $discount_percent = .25;
            } else {
                $discount_percent = .30;
            }
            break;

        case 'C':
            $discount_percent = .2;
            break;

        case 'T':
            if ($invoice_subtotal < 500) {
                $discount_percent = .40;
            } else {
                $discount_percent = .50;
            }
            break;

        default:
            $discount_percent = .10;
            break;
    }

    // Alternative way: If-else statement:
    // Customer Type: R
    // if ($customer_type == 'R' || $customer_type == 'r' ) {
    //     if ($invoice_subtotal < 100) {
    //         $discount_percent = .0;
    //     }else if ($invoice_subtotal >= 100 && $invoice_subtotal < 250) {
    //         $discount_percent = .1;
    //     }else if ($invoice_subtotal >= 250 && $invoice_subtotal < 500) { $discount_percent = .25;
    //     }else if ($invoice_subtotal >= 500) {
    //         $discount_percent = .30;
    //     }
    // // Customer Type: C
    // }else if ($customer_type == 'C' || $customer_type == 'c' ) {
    //     $discount_percent = .2;
    // // Customer Type: T
    // }else if ($customer_type == 'T' || $customer_type == 't') {
    //     if($invoice_subtotal < 500){
    //         $discount_percent = .40;
    //     }else if($invoice_subtotal >= 500){
    //         $discount_percent = .50;
    //     }
    // // Other Customers. 
    // }else {
    //     $discount_percent = .10;
    // }

    return $discount_percent;
}

// Turns form text such as "1,250" or "$1,250.50" into a number.
// Returns null when the text is not a valid, non-negative amount.
function parse_amount(mixed $text): ?float
{
    if (!is_string($text)) {
        return null;
    }
    $text = ltrim(trim($text), '$');
    if (!preg_match('/^(\d{1,12}|\d{1,3}(,\d{3}){1,3})(\.\d{1,2})?$/D', $text)) {
        return null;
    }
    return (float) str_replace(',', '', $text);
}
