<img src="https://banners.beyondco.de/Laravel%20Vertec.png?theme=light&packageManager=composer+require&packageName=codebar-ag%2Flaravel-vertec&pattern=circuitBoard&style=style_2&description=A+Laravel+Vertec+integration.&md=1&showWatermark=0&fontSize=150px&images=template&widths=500&heights=500">

[![Latest Version on Packagist](https://img.shields.io/packagist/v/codebar-ag/laravel-vertec.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-vertec)
[![Total Downloads](https://img.shields.io/packagist/dt/codebar-ag/laravel-vertec.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-vertec)
[![GitHub Tests](https://github.com/codebar-ag/laravel-vertec/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-vertec/actions/workflows/run-tests.yml)
[![GitHub Code Style](https://github.com/codebar-ag/laravel-vertec/actions/workflows/fix-php-code-style-issues.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-vertec/actions/workflows/fix-php-code-style-issues.yml)

This package reads users, projects and absences from Vertec in your Laravel application, through the Vertec XML interface (`/xml`).

> **Read only:** the package only reads. It does not create, change or delete anything in Vertec.

The scope is deliberately small: it covers what we need today, and no further endpoints are planned for the XML interface.

> **XML is not permanent:** the package will not stay on the XML interface forever. In the long run it will be moved to the Vertec REST API.

## 📑 Table of Contents

- [What is Vertec?](#-what-is-vertec)
- [Requirements](#-requirements)
- [Installation](#️-installation)
- [Laravel Boost Skill](#-laravel-boost-skill)
- [Usage](#-usage)
  - [Response Handling](#response-handling)
  - [Users](#users)
  - [Absences](#absences)
  - [Projects](#projects)
  - [Filtering](#filtering)
  - [Custom Fields](#custom-fields)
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
| ^8.6 | ^13.0   |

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

If your Vertec instance runs in another time zone than your application, add it as well, so that points in time are read and sent correctly:

```dotenv
VERTEC_TIMEZONE=Europe/Zurich
```

A request waits 30 seconds for the connection and 30 seconds for the answer of Vertec. Raise the limits, in seconds, when a query needs longer:

```dotenv
VERTEC_CONNECT_TIMEOUT=30
VERTEC_REQUEST_TIMEOUT=120
```

## 🤖 Laravel Boost Skill

This package includes a [Laravel Boost](https://laravel.com/docs/boost) skill. If you use Laravel Boost in your project, the skill is automatically installed when you run:

```bash
php artisan boost:install
```

## 🚀 Usage

The package uses the [Vertec XML interface](https://www.vertec.com/kb/vertec-xml-schnittstelle/). All methods are available via the `Vertec` facade and return a typed Response object.

Vertec decides what is returned: every request runs with the rights of the user the API token belongs to, so you get the users, absences and projects that user may see. The package adds no restriction of its own.

### Response Handling

```php
use CodebarAg\Vertec\Facades\Vertec;

$response = Vertec::getProjects();

if ($response->successful()) {
    $projects = $response->dto(); // ProjectDto[]
} else {
    $response->status(); // int
    $response->error();  // ?string
}
```

A request has failed when the HTTP status is not successful or when Vertec answers with a fault, which it does with HTTP status 200. `dto()` is then `null` and `error()` holds the message of Vertec. A member that Vertec may leave empty is `null` in the DTO.

The DTOs are typed after the Vertec class model: what every object has (the object id, and for an absence its user, first day and active flag) is never `null`. Should Vertec return an object without such a value, mapping it throws an `InvalidResponseException`.

### Users

```php
$response = Vertec::getUsers();
$users = $response->dto(); // UserDto[]

$users[0]->id;           // Vertec object id
$users[0]->name;
$users[0]->abbreviation;
$users[0]->customFields; // the custom fields that were asked for, see "Custom Fields"
$users[0]->values;       // every returned member, as returned by Vertec
```

### Absences

```php
$response = Vertec::getAbsences();
$absences = $response->dto(); // AbsenceDto[]

$absences[0]->id;               // Vertec object id
$absences[0]->userId;           // object id of the user the absence belongs to, matches UserDto::$id; null when the absence belongs to a group
$absences[0]->userAbbreviation; // abbreviation of that user; null when the absence belongs to a group
$absences[0]->typeId;           // object id of the absence type; null when the absence has none
$absences[0]->typeCode;         // code of the absence type, for example "VAC"
$absences[0]->typeName;         // name of the absence type in the language of the API user, for example "Ferien"
$absences[0]->from;             // first day, CarbonImmutable
$absences[0]->to;               // last day, CarbonImmutable; null when the absence is a single day
$absences[0]->minutes;          // minutes of an hourly absence; null when the absence covers whole days
$absences[0]->active;           // bool; inactive absences do not count in Vertec
$absences[0]->modifiedAt;       // last change, CarbonImmutable
$absences[0]->customFields;     // the custom fields that were asked for, see "Custom Fields"
$absences[0]->values;           // every returned member, as returned by Vertec
```

### Projects

```php
$response = Vertec::getProjects();
$projects = $response->dto(); // ProjectDto[]

$projects[0]->id;                  // Vertec object id
$projects[0]->code;
$projects[0]->regarding;           // what the project is about (German: "Betreffend")
$projects[0]->description;         // description of the project (German: "Beschrieb")
$projects[0]->projectNumber;       // a number of its own next to the code
$projects[0]->documentPath;        // the folder of the project's documents
$projects[0]->managerId;           // object id of the project manager, matches UserDto::$id
$projects[0]->managerAbbreviation; // abbreviation of the project manager
$projects[0]->typeId;              // object id of the project type
$projects[0]->typeName;            // designation of the project type, for example "Produktiv"
$projects[0]->active;              // null when it is not set
$projects[0]->modifiedAt;          // last change, CarbonImmutable
$projects[0]->customFields;        // the custom fields that were asked for, see "Custom Fields"
$projects[0]->values;              // every returned member, as returned by Vertec
```

### Filtering

Without an argument a method returns everything the API user may see. Pass a filter DTO to restrict the result; Vertec applies the filter, so only the matching objects are transferred. Every property is optional, and several properties are combined with "and".

```php
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;

// Vacation of one user that touches the current month
$response = Vertec::getAbsences(new GetAbsencesDto(
    userId: '1001',                      // Vertec object id of the user
    from: now()->startOfMonth(),         // absences that end on or after this day
    to: now()->endOfMonth(),             // absences that start on or before this day
    typeCode: 'VAC',                     // code of the absence type
    active: true,                        // true: only active, false: only inactive
    hasUser: true,                       // true: only absences of a user, false: only those of a group or of no one
    typeIds: ['1002', '1003'],           // absences of one of these absence types (Vertec object ids)
));

$response = Vertec::getProjects(new GetProjectsDto(
    active: true,                        // true: only active, false: only inactive
    code: 'RND-001',                     // the project with exactly this code
    typeContains: 'Prod',                 // projects whose project type has this text in its designation
    modifiedSince: now()->subHours(2),   // projects that were changed at or after this point in time
));

$response = Vertec::getUsers(new GetUsersDto(
    active: true,                        // true: only active, false: only inactive
));
```

`from` and `to` take any `DateTimeInterface` (Carbon included); only the day is used. An absence matches when it overlaps the period, so an absence from 28 November to 3 December is found with `from` 1 December.

An absence belongs to a user, to a group of users or to no one. With `hasUser: true` you only get the ones with a `userId`. `typeIds` takes the object ids of absence types. A custom field of the type is no custom field of the absence, so read the types first when you need to pick them by one, for example one that marks the approved types:

```php
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\AbsenceTypeDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Facades\Vertec;

$types = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(active: true, whereCustomFields: ['Type_Approved' => true]))->dto() ?? [];

$approved = array_map(fn (AbsenceTypeDto $type): string => $type->id, $types);

$absences = Vertec::getAbsences(new GetAbsencesDto(active: true, hasUser: true, typeIds: $approved, limit: 100))->dto();
```

An `AbsenceTypeDto` has `id`, `code`, `name`, `description`, `active`, `customFields` and `values`.

`typeContains` tells upper and lower case apart; `%` and `_` in it are wildcards of Vertec.

Vertec keeps a point in time without a time zone, as the wall clock of the instance. `modifiedSince` is converted to the time zone of your Vertec instance before it is sent, and `modifiedAt` is read in that time zone. Set it with `VERTEC_TIMEZONE` (for example `Europe/Zurich`) when it differs from the time zone of your application, which is used otherwise.

### Pages

Without a limit a request reads every object that matches, which takes long on a large Vertec instance. With `limit` and `offset` you read the objects page by page, in the order of their object id:

```php
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Facades\Vertec;

$offset = 0;

do {
    $projects = Vertec::getProjects(new GetProjectsDto(active: true, limit: 100, offset: $offset))->dto() ?? [];

    // ...

    $offset += 100;
} while (count($projects) === 100);
```

`GetUsersDto` and `GetAbsencesDto` take `limit` and `offset` in the same way. A page after the last object is empty. An `offset` needs a `limit`, and a `limit` below 1 or an `offset` below 0 throws an `InvalidArgumentException`.

### German Vertec instances

A Vertec instance that still names its model in German answers with the German member names (`bearbeiter`, `projektleiter`), also when it is asked with the English ones. The package reads both, so the DTOs and the keys of `values` are the same on every instance.

The filter values are checked before they are sent: an object id must consist of digits, and a text must not be empty or contain a single quote. Otherwise an `InvalidArgumentException` is thrown.

### Custom Fields

Users, absences and projects can all carry custom fields (Zusatzfelder) in Vertec. Name the ones you need in the DTO you pass to the method; they are read for every returned object and come back in `customFields`, keyed by the name you asked for.

```php
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;

$response = Vertec::getProjects(new GetProjectsDto(
    active: true,
    customFields: ['Proj_Category'],     // names of the custom fields in Vertec
));

$response->dto()[0]->customFields['Proj_Category']; // ?string
```

`GetUsersDto` and `GetAbsencesDto` take `customFields` the same way.

Every value is the text Vertec returns for the field, whatever type the field has (`customFieldAsString`); a field without a value is `null`. Converting a number, a date or a flag is up to you. A name must not contain a single quote.

Every filter DTO filters by custom fields in the same way, with `whereCustomFields`: the value of each field by its name, and all of them must match.

```php
Vertec::getProjects(new GetProjectsDto(whereCustomFields: [
    'Proj_Category' => 'Text',   // a text: the field is exactly this text
    'Proj_Done' => false,        // true or false: a yes/no field
    'Proj_Note' => null,         // null: the field has no value
]));
```

A field is compared as the text Vertec returns for it, so a number or a date is given as that text. A field Vertec does not know matches nothing.

## 🧪 Testing

```bash
composer test
```

To run the live API tests against a real Vertec instance, copy `phpunit.xml.dist` to `phpunit.xml` (it is ignored by git) and add the URL and your token to it:

```xml
<php>
    <env name="VERTEC_URL" value="https://your-vertec-instance"/>
    <env name="VERTEC_API_TOKEN" value="your_api_token_here"/>
</php>
```

Environment variables of the same names take precedence over these entries.

```bash
vendor/bin/pest --group=live
```

The fixtures in `tests/Fixtures/Saloon` are recorded from a real Vertec instance. To record them again, set the same two variables and run:

```bash
composer fixtures:record
```

The answers in `tests/Fixtures/Saloon/Errors` (a Vertec fault and a rejected API token) are real answers too, but they are kept as they are and not recorded again. Only the first three objects of every answer are stored, and names of users and projects are replaced by placeholders (see `tests/Support/VertecFixture.php`). The run that records reports failing tests, because it asserts against the answer of the instance; run `composer test` afterwards and adapt the expected values.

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
