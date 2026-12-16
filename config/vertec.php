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
    | Vertec Language
    |--------------------------------------------------------------------------
    |
    | The language your Vertec instance names its classes and members in:
    | "en" for English, "de" for German. The requests ask Vertec with the
    | names of this language. The DTOs are the same in every language.
    | German is used when nothing is set.
    |
    */
    'language' => env('VERTEC_LANGUAGE', 'de'),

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

    /*
    |--------------------------------------------------------------------------
    | Vertec Cache
    |--------------------------------------------------------------------------
    |
    | The answer of Vertec to a request is kept in the cache, and the same
    | request with the same API token is answered from there until the
    | lifetime, in seconds, is over. A lifetime of 0 turns the cache off.
    | Without a store the default cache store of the application is used.
    |
    */
    'cache_store' => env('VERTEC_CACHE_STORE'),

    'cache_lifetime' => env('VERTEC_CACHE_LIFETIME', 60),
];
