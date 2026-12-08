---
name: laravel-vertec
description: Interact with the Vertec API from Laravel via the Vertec facade or the VertecConnector (a Saloon connector) of the codebar-ag/laravel-vertec package.
---

# Laravel Vertec

## When to use this skill

Use this skill when working with Vertec via the `codebar-ag/laravel-vertec` package.

## Setup

Requires `VERTEC_URL` (base URL of the Vertec instance) and `VERTEC_API_TOKEN` in `.env`.

## Key concepts

- `CodebarAg\Vertec\VertecConnector` is a Saloon connector. It uses `config('vertec.url')` as base URL and sends `config('vertec.api_token')` as bearer token.
- The connector is bound in the container and available via the `CodebarAg\Vertec\Facades\Vertec` facade.
- The package does not ship API requests yet: send your own Saloon requests through the connector.

```php
use CodebarAg\Vertec\Facades\Vertec;

$response = Vertec::send($request);
```
