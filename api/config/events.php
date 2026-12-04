<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Event registration
    |--------------------------------------------------------------------------
    |
    | per_minute: registration submissions per IP per minute (named limiter "registration").
    |
    */

    'per_minute' => 10,

    /*
    | enquiries_per_minute: enquiry form submissions per IP per minute (named limiter "enquiry").
    | lookups_per_minute: confirmation-page lookups by reference code per IP per minute.
    */

    'enquiries_per_minute' => 5,

    'lookups_per_minute' => 30,

    /*
    | timezone: where the events happen. Month filters and emails use it; datetimes are stored in UTC.
    */

    'timezone' => env('EVENTS_TIMEZONE', 'Asia/Dhaka'),

];
