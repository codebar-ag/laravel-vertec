---
name: laravel-vertec
description: Read users, absences and projects from Vertec through its XML interface, using typed DTOs and Response objects via the Vertec facade or connector of the codebar-ag/laravel-vertec package.
---

# Laravel Vertec

## When to use this skill

Use this skill when reading Vertec users, absences or projects via the `codebar-ag/laravel-vertec` package.

## Setup

Requires `VERTEC_URL` (base URL of the Vertec instance) and `VERTEC_API_TOKEN` in `.env`. Set `VERTEC_TIMEZONE` (for example `Europe/Zurich`) when the Vertec instance runs in another time zone than the app. Set `VERTEC_LANGUAGE` to `en` or `de`, the language the Vertec instance names its model in (default `de`). `VERTEC_REQUEST_TIMEOUT` and `VERTEC_CONNECT_TIMEOUT` (default 30 each) set the seconds a request waits for the answer and for the connection. Every request is cached: the same request with the same filter and API token is answered from the cache for `VERTEC_CACHE_LIFETIME` seconds (default 60, `0` turns the cache off) in the cache store `VERTEC_CACHE_STORE` (default: the default store of the app); a failed request is never cached. For fresh data send the request yourself: `ProjectResponse::collectionFromResponse((new VertecConnector)->send((new GetProjectsRequest($filter))->invalidateCache()))` renews the cache, `->disableCaching()` in its place skips it.

## Key concepts

- The package talks to the Vertec XML interface (`POST {VERTEC_URL}/xml`, API token as bearer token), not the REST API.
- All methods are available via the `Vertec` facade or the `VertecConnector` (a Saloon connector) directly.
- **Output** is a typed `*Response` object. Call `->dto()` for the array of DTOs; it is `null` on failure.
- Always check `->successful()` before calling `->dto()`. A Vertec fault counts as failure even with HTTP 200.
- Vertec restricts the result to what the user of the API token may see. The package adds no restriction.

## Users, absences and projects

```php
use CodebarAg\Vertec\Facades\Vertec;

$users = Vertec::getUsers()->dto(); // UserDto[]: id, name, abbreviation, email, customFields, values

$absences = Vertec::getAbsences()->dto();   // AbsenceDto[]: id, userId, userAbbreviation, groupId, typeId, typeCode, typeName, from, to, minutes, active, modifiedAt, customFields, values

$response = Vertec::getProjects();

if ($response->successful()) {
    $projects = $response->dto();          // ProjectDto[]: id, code, regarding, description, projectNumber, documentPath, managerId, managerAbbreviation, typeId, typeName, active, modifiedAt, customFields, values
} else {
    $response->status();                   // int
    $response->error();                    // ?string
}
```

`AbsenceDto::$userId` and `ProjectDto::$managerId` match `UserDto::$id`; `userAbbreviation` and `managerAbbreviation` hold the abbreviation of that user. An absence can belong to a group of users instead: then `userId` and `userAbbreviation` are `null`. `ProjectDto::$regarding` is what the project is about (German "Betreffend"), `description` its description (German "Beschrieb"). The package asks Vertec with the class and member names of the configured language, and the keys of `values` are the English key words in every language (`entryDate`, `endDate`, `docPath`). `modifiedAt` is the last change as `CarbonImmutable`. `id`, `from` and `active` are never `null`; `from` and `to` are `CarbonImmutable`, `to` is `null` for a single day. A member that Vertec may leave empty is `null`, never an empty string. `minutes` is `null` for an absence that covers whole days. `typeCode` (for example `VAC`) is language independent, `typeName` is not.

`values` holds every returned member as the string Vertec returned.

## Filtering

Without an argument the methods return everything the API user may see. Pass a filter DTO to let Vertec restrict the result; all properties are optional and combined with "and".

```php
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;

Vertec::getAbsences(new GetAbsencesDto(userId: '1001', from: $firstDay, to: $lastDay, typeCode: 'VAC', active: true));
Vertec::getProjects(new GetProjectsDto(active: true, code: 'RND-001', typeContains: 'Prod', modifiedSince: now()->subHours(2)));
Vertec::getUsers(new GetUsersDto(active: true, groupId: '1004'));
Vertec::getAbsences(new GetAbsencesDto(userGroupId: '1004', startsFrom: $firstDay, active: true));
```

`from` / `to` are `DateTimeInterface` and select absences that overlap the period. `GetAbsencesDto` also takes `startsFrom` (`DateTimeInterface`): only absences whose first day is that day or later; unlike `from`, an absence that began earlier and is still running is left out. `typeContains` matches a part of the designation of the project type (`ProjectDto::$typeName`), case sensitive; `%` and `_` in it are wildcards of Vertec. `modifiedSince` is any `DateTimeInterface`; it is converted to the time zone of the Vertec instance (`VERTEC_TIMEZONE`, default: the app time zone), and `modifiedAt` is read in that time zone. `GetAbsencesDto` also takes `hasUser` (true: only absences with a `userId`; false: those of a group or of no one) `typeIds` (object ids of absence types, any of them) and `typeCodes` (codes of absence types, any of them; prefer them when the same code has to work on a test and a production instance, where the object ids differ). An absence of a group has `AbsenceDto::$groupId` (object id of the group) and no `userId`. `GetUsersDto` takes `groupId` (object id of a user group): only the users that are members of it. `GetAbsencesDto` takes `userGroupId`: the absences of the members of that group and those of the group itself (for example its public holidays); prefer it to one request per user. Both go from the group to its members, so they work when the API user may not read the groups of a user; a group that does not exist gives an empty result. `Vertec::getAbsenceTypes(new GetAbsenceTypesDto(active: true, customFields: ['Type_Approved']))` reads the absence types (`AbsenceTypeDto`: id, code, name, description, active, kind (int), kindName (text of the kind in the language of the API user), priority (int), remarks, createdAt, modifiedAt, customFields, values); pass the ids of the types you want as `typeIds`. `GetAbsenceTypesDto` also takes `codes` (any of them), `ids` (object ids, any of them), `kind` (the number, not its text) and `modifiedSince`. Every filter DTO filters by its own custom fields with `whereCustomFields: ['Name' => 'text' | true | false | null]` (exact text, yes/no field, field without a value; all must match). A custom field of the absence type is filtered on `GetAbsenceTypesDto`, not on `GetAbsencesDto`. Every filter DTO takes `limit` and `offset` to read page by page in the order of the object id (`new GetProjectsDto(limit: 100, offset: 200)`); prefer that on a large instance, where a request without a limit can take longer than the timeout. An object id that is not a number, an empty filter text or a text with a single quote throws an `InvalidArgumentException`; pass `null` to leave a filter out.

## Custom fields

Every `Get*Dto` takes `customFields`, the names of the Vertec custom fields (Zusatzfelder) to read. Each DTO returns them in `customFields`, keyed by name, as the text Vertec returns (`?string`, `null` when empty). Filter by them with `whereCustomFields`.

```php
$projects = Vertec::getProjects(new GetProjectsDto(customFields: ['Proj_Category']))->dto();
$projects[0]->customFields['Proj_Category'];
```
