<?php

/*
|--------------------------------------------------------------------------
| Plan pricing & payments
|--------------------------------------------------------------------------
| Plans are sold outside the app, so the coach records payments manually in
| the admin panel. A payment counts towards "paid" only when its status is Paid.
*/

return [

    // Currency preselected when the coach assigns a plan.
    'default_currency' => env('PLAN_DEFAULT_CURRENCY', 'INR'),

    // Currencies the coach can price a plan in => symbol shown in the admin and app.
    'currencies' => [
        'INR' => '₹',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'AED' => 'AED ',
    ],

    // Stored key => label (the API returns both).
    'methods' => [
        'upi' => 'UPI',
        'bank_transfer' => 'Bank transfer',
        'card' => 'Card',
        'cash' => 'Cash',
        'cheque' => 'Cheque',
        'payment_link' => 'Payment link',
        'other' => 'Other',
    ],

    'statuses' => ['Paid', 'Pending', 'Failed', 'Refunded'],
];
