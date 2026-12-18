# Changelog

All notable changes to `laravel-vertec` will be documented in this file.

## v14.6.0 - 2026-12-18

### What's new

- **Users:** New filter `groupId` on `GetUsersDto`: only the users that are members of this user group.
- **Absences:** New filter `userGroupId` on `GetAbsencesDto`: the absences of the members of this user group and those of the group itself, for example its public holidays.

Both filters ask Vertec from the group to its members, so the API user needs no read access to the groups of a user. An id that is not a number throws an `InvalidFilterException`.

**Full Changelog**: https://github.com/codebar-ag/laravel-vertec/compare/v14.5.0...v14.6.0

## v14.4.0 - 2026-12-16

### What's new

- **Caching:** The answer of Vertec to every request is cached for 60 seconds, by the body of the request and the API token. A request that has failed, by its HTTP status or with a fault, is never cached. Set `VERTEC_CACHE_LIFETIME` (seconds, `0` turns the cache off) and `VERTEC_CACHE_STORE`. `invalidateCache()` and `disableCaching()` on a request ask Vertec again.
- **Language:** The requests ask Vertec with the class and member names of `VERTEC_LANGUAGE` (`de`, the default, or `en`).
- **Absences:** New filters `startsFrom` and `typeCodes`. `AbsenceDto::$groupId` holds the group an absence belongs to.
- **Absence types:** More members and more filters (`codes`, `ids`, `kind`, `modifiedSince`).
- **Pages:** Every filter DTO takes `limit` and `offset`.

### Fixed

- A filter value that cannot be sent throws an `InvalidFilterException`: a custom field value of the wrong type, a text that is not valid UTF-8.
- A day or a point in time that does not exist is rejected.

### Upgrading

- Caching is on by default. Set `VERTEC_CACHE_LIFETIME=0` to keep asking Vertec with every request.
- `saloonphp/cache-plugin` and `saloonphp/laravel-plugin` are now required by the package.

**Full Changelog**: https://github.com/codebar-ag/laravel-vertec/compare/v14.3.0...v14.4.0
