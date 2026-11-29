<?php

use App\Support\Phone;
use App\Support\SmsSender;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sms:test {phone}', function (SmsSender $sms) {
    $phone = Phone::normalize($this->argument('phone'));

    if (! $phone) {
        $this->error('Enter a Sri Lankan mobile number, e.g. 0771234567.');

        return 1;
    }

    try {
        $sms->send($phone, 'This is a test message from '.config('app.name').'.');
    } catch (Throwable $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info(config('sms.driver') === 'esms'
        ? "Sent to {$phone}."
        : 'Written to storage/logs/laravel.log (SMS_DRIVER is not esms).');
})->purpose('Send a test SMS to check the eSMS settings');
