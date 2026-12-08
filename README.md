<img src="https://banners.beyondco.de/Laravel%20Vertec.png?theme=light&packageManager=composer+require&packageName=codebar-ag%2Flaravel-vertec&pattern=circuitBoard&style=style_2&description=A+Laravel+Vertec+integration.&md=1&showWatermark=0&fontSize=150px&images=template&widths=500&heights=500">

[![Latest Version on Packagist](https://img.shields.io/packagist/v/codebar-ag/laravel-vertec.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-vertec)
[![Total Downloads](https://img.shields.io/packagist/dt/codebar-ag/laravel-vertec.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-vertec)
[![GitHub Tests](https://github.com/codebar-ag/laravel-vertec/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-vertec/actions/workflows/run-tests.yml)
[![GitHub Code Style](https://github.com/codebar-ag/laravel-vertec/actions/workflows/fix-php-code-style-issues.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-vertec/actions/workflows/fix-php-code-style-issues.yml)

This package was developed to give you a quick start to the Vertec API.

> **Work in progress:** the package currently ships the connector, facade and configuration only. API requests are not implemented yet.

## 📑 Table of Contents

- [What is Vertec?](#-what-is-vertec)
- [Requirements](#-requirements)
- [Installation](#️-installation)
- [Laravel Boost Skill](#-laravel-boost-skill)
- [Usage](#-usage)
- [Testing](#-testing)
- [Changelog](#-changelog)
- [Contributing](#️-contributing)
- [Security Vulnerabilities](#️-security-vulnerabilities)
- [Credits](#-credits)
- [License](#-license)

## 💡 What is Vertec?

Vertec is a CRM and ERP software for service providers such as consultants, engineers and agencies. It covers customer management, project management, time tracking and invoicing.

## 🛠 Requirements

| PHP  | Laravel |
|------|---------|
| ^8.5 | ^13.0   |

## ⚙️ Installation

You can install the package via composer:

```bash
composer require codebar-ag/laravel-vertec
```

Optionally, you can publish the config file with:

```bash
php artisan vendor:publish --tag="laravel-vertec-config"
```

Add the URL of your Vertec instance and your API token to your `.env` file:

```dotenv
VERTEC_URL=https://your-vertec-instance
VERTEC_API_TOKEN=your_api_token_here
```

## 🤖 Laravel Boost Skill

This package includes a [Laravel Boost](https://laravel.com/docs/boost) skill. If you use Laravel Boost in your project, the skill is automatically installed when you run:

```bash
php artisan boost:install
```

## 🚀 Usage

The connector is available via the `Vertec` facade or from the container. It is a [Saloon](https://docs.saloon.dev) connector that uses the configured URL as base URL and sends the API token as bearer token.

```php
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\VertecConnector;

$connector = app(VertecConnector::class);

$response = Vertec::send($request); // any Saloon request
```

## 🧪 Testing

```bash
composer test
```

To run the live API tests against a real Vertec instance, set the URL and your token as environment variables:

```env
VERTEC_URL=https://your-vertec-instance
VERTEC_API_TOKEN=your_api_token_here
```

```bash
vendor/bin/pest --group=live
```

Alternatively, add them to `.env.testing` in the project root.

## 📝 Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## ⚒️ Contributing

Please see [CONTRIBUTING](https://github.com/codebar-ag/.github/blob/main/CONTRIBUTING.md) for details.

## 🔒️ Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## 🙏 Credits

- [codebar AG](https://github.com/codebar-ag)
- [All Contributors](../../contributors)

## 📄 License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
