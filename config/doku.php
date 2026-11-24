<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public base URL for the DOKU return page
    |--------------------------------------------------------------------------
    |
    | DOKU only accepts a real, public https:// address as the page the customer is
    | sent back to, so "localhost" is refused. Leave this empty on the live site.
    | When testing from a local computer, set DOKU_CALLBACK_BASE_URL in .env to a
    | public address that reaches this site (for example an ngrok https URL).
    | If it is empty and the site is on localhost, a placeholder address is used so
    | the payment can still be tried in the DOKU sandbox.
    |
    */
    'callback_base_url' => env('DOKU_CALLBACK_BASE_URL'),

];
