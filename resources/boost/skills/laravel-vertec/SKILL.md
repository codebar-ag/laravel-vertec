---
name: laravel-vertec
description: Read employees, absences and projects from Vertec through its XML interface, using typed DTOs and Response objects via the Vertec facade or connector of the codebar-ag/laravel-vertec package.
---

# Laravel Vertec

## When to use this skill

Use this skill when reading Vertec employees, absences or projects via the `codebar-ag/laravel-vertec` package.

## Setup

Requires `VERTEC_URL` (base URL of the Vertec instance) and `VERTEC_API_TOKEN` in `.env`.

## Key concepts

- The package talks to the Vertec XML interface (`POST {VERTEC_URL}/xml`, API token as bearer token), not the REST API.
- All methods are available via the `Vertec` facade or the `VertecConnector` (a Saloon connector) directly.
- **Output** is a typed `*Response` object. Call `->dto()` for the array of DTOs; it is `null` on failure.
- Always check `->successful()` before calling `->dto()`. A Vertec fault counts as failure even with HTTP 200.
- Vertec restricts the result to what the user of the API token may see. The package adds no restriction.

## Employees, absences and projects

```php
use CodebarAg\Vertec\Facades\Vertec;

$employees = Vertec::getEmployees()->dto(); // EmployeeDto[]: id, name, abbreviation, values

$absences = Vertec::getAbsences()->dto();   // AbsenceDto[]: id, employeeId, typeId, typeCode, typeName, from, to, minutes, active, values

$response = Vertec::getProjects();

if ($response->successful()) {
    $projects = $response->dto();          // ProjectDto[]: id, code, description, active, values
} else {
    $response->status();                   // int
    $response->error();                    // ?string
}
```

`AbsenceDto::$employeeId` matches `EmployeeDto::$id`. `id`, `employeeId`, `from` and `active` are never `null`; `from` and `to` are `CarbonImmutable`, `to` is `null` for a single day. A member that Vertec may leave empty is `null`, never an empty string. `minutes` is `null` for an absence that covers whole days. `typeCode` (for example `VAC`) is language independent, `typeName` is not.

`values` holds every returned member as the string Vertec returned.

## Filtering

Without an argument the methods return everything the API user may see. Pass a filter DTO to let Vertec restrict the result; all properties are optional and combined with "and".

```php
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\Employees\GetEmployeesDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;

Vertec::getAbsences(new GetAbsencesDto(employeeId: '1958', from: $firstDay, to: $lastDay, typeCode: 'VAC', active: true));
Vertec::getProjects(new GetProjectsDto(active: true, code: 'RND-001'));
Vertec::getEmployees(new GetEmployeesDto(active: true));
```

`from` / `to` are `DateTimeInterface` and select absences that overlap the period. An object id that is not a number or a text with a single quote throws an `InvalidArgumentException`.
