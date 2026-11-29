<?php

/*
 * SMS for verification codes, sent through Dialog eSMS (https://e-sms.dialog.lk).
 *
 * With SMS_DRIVER=log no SMS is sent and the message is written to
 * storage/logs/laravel.log instead (for development).
 */

return [

    // "esms" sends through Dialog eSMS; "log" only writes to the log.
    'driver' => env('SMS_DRIVER', 'log'),

    'esms' => [
        // The eSMS account's login. Five wrong passwords lock the account.
        'username' => env('ESMS_USERNAME'),
        'password' => env('ESMS_PASSWORD'),

        // The approved mask shown as the sender (at most 11 characters).
        // Empty uses the account's default mask.
        'source_address' => env('ESMS_SOURCE_ADDRESS'),

        // 0 pays from the eSMS wallet, 4 from an API package.
        'payment_method' => (int) env('ESMS_PAYMENT_METHOD', 0),

        'login_url' => env('ESMS_LOGIN_URL', 'https://esms.dialog.lk/api/v2/user/login'),
        'send_url' => env('ESMS_SEND_URL', 'https://e-sms.dialog.lk/api/v2/sms'),
    ],

];
