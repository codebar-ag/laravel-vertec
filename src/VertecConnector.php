<?php

namespace CodebarAg\Vertec;

use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;

class VertecConnector extends Connector
{
    public function resolveBaseUrl(): string
    {
        $url = config('vertec.url');

        return is_string($url) ? rtrim($url, '/') : '';
    }

    protected function defaultAuth(): TokenAuthenticator
    {
        $token = config('vertec.api_token');

        return new TokenAuthenticator(is_string($token) ? $token : '');
    }
}
