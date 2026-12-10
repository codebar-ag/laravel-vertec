<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Vertec URL
    |--------------------------------------------------------------------------
    |
    | The base URL of your Vertec instance (Vertec Cloud Server), without a
    | trailing path, for example https://your-company.vertec-cloud.example
    |
    */
    'url' => env('VERTEC_URL'),

    /*
    |--------------------------------------------------------------------------
    | Vertec API Token
    |--------------------------------------------------------------------------
    |
    | The API token of the Vertec user the requests run as. It is sent as a
    | bearer token. A user creates the token in Vertec in their own settings.
    |
    */
    'api_token' => env('VERTEC_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Vertec Time Zone
    |--------------------------------------------------------------------------
    |
    | The time zone your Vertec instance runs in, for example Europe/Zurich.
    | Vertec keeps a point in time without a time zone, so the package needs
    | it to read "modifiedAt" and to send "modifiedSince". Without a value
    | the time zone of the application is used.
    |
    */
    'timezone' => env('VERTEC_TIMEZONE'),

    /*
    |--------------------------------------------------------------------------
    | Vertec Timeouts
    |--------------------------------------------------------------------------
    |
    | The seconds to wait for the connection to Vertec and for its answer.
    | Raise the request timeout when a query returns many objects and Vertec
    | needs longer than the default to answer.
    |
    */
    'connect_timeout' => env('VERTEC_CONNECT_TIMEOUT', 30),

    'request_timeout' => env('VERTEC_REQUEST_TIMEOUT', 30),
];
