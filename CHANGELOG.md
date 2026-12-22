# Changelog

All notable changes to `vincenzorc/log-viewer` are documented in this file.
This project follows [Semantic Versioning](https://semver.org/). Versions before `1.0.0` belong to the
original [`arcanedev/log-viewer`](https://github.com/ARCANEDEV/LogViewer/releases) package.

## [1.5.0] - 2026-12-22

### Changed

- The "Logs" navigation item is active on every `log-viewer::logs.*` route, and `<title>` is dynamic per page, date
  and level.
- Icon-only actions include `aria-label`/`title`, the Bootstrap 3, 4 and 5 delete modals expose `role="dialog"` and
  `aria-labelledby`, and the log info table uses `<th scope="row">` labels.
- Stack highlighting only targets stack entries (`.stack-content.log-stack`), leaving JSON context blocks intact.
- The delete modal error and "no search results" messages were added to all 30 translation files.
- The README preview screenshots were refreshed from a Laravel 13 application using the Bootstrap 5 theme and now
  point to this fork's repository.

### Fixed

- Delete modals in the Bootstrap 3, 4 and 5 themes show a translated error inside the modal instead of a browser
  `alert()`, reset the submit button on failure, and the Bootstrap 5 modal initializes from the element and handles
  non-JSON error responses without throwing. The Bootstrap 3 delete-log selector is quoted so it matches the link.
- Clearing a search on the log page now keeps the active level, and an empty or whitespace-only `query` is treated
  as no search: the search route redirects to the log page and the clear-search control is hidden.
- Search queries are trimmed before searching.
- A search with no results now shows a distinct message instead of the empty-log-list message.

## [1.4.0] - 2026-12-22

### Changed

- `LogEntryCollection` parses raw log content once per loaded log, so pagination, counts, statistics, level filters
  and the navigation tree reuse the parsed entries instead of re-parsing the raw log on every operation.
- Loading a log for a single date resolves only that date's path and byte ranges instead of building the full single
  log index through `Filesystem::dates(true)`. The full index is still built lazily when listing dates.
- `LogChecker` validates log filenames with the anchored `Filesystem` log pattern and uses the configured
  `single.filename` instead of hardcoding `laravel.log`.

### Fixed

- The search results counter in the Bootstrap 3, 4 and 5 themes now shows the total number of results across all
  pages instead of the number on the current page.
- `log-viewer:check` now returns a failure exit code when `LogChecker` reports a problem.
- `LogEntry` extracts JSON contexts with a string- and escape-aware brace scanner, so braces and escaped quotes inside
  string values no longer break context extraction; invalid JSON stays in the header.
- `LogEntry::context()` defaults to `JSON_UNESCAPED_UNICODE`, so accented context text such as `niño` is displayed and
  searchable instead of matching only its escaped form (`ni\u00f1o`).
- Log entry datetimes are validated strictly instead of being normalized by Carbon: `LogParser` ignores headers with
  invalid dates or times (such as `2024-02-30`), and `LogEntry` rejects invalid datetimes with
  `InvalidArgumentException`.

## [1.3.2] - 2026-12-22

### Fixed

- Bundle the Bootstrap 3 pagination view with the package so the Bootstrap 3 theme works on Laravel 12, which does
  not ship the `pagination::bootstrap-3` view.

## [1.3.1] - 2026-12-22

### Fixed

- `LogChecker::passes()` now fails when the configured log handler is not supported and recomputes its status on
  every check instead of keeping a stale result.
- Pagination in the Bootstrap 3, 4 and 5 themes now uses each theme's Bootstrap pagination view instead of Laravel's
  default Tailwind view.

## [1.3.0] - 2026-12-17

### Added

- Completed the UI translations for every supported locale (including the new `en.json`): all log viewer labels,
  actions, pagination, search and delete prompts are now translated.

### Fixed

- Bootstrap 5 theme now uses Bootstrap 5 markup (`data-bs-*`, `me-*`, `float-*`, `text-start`) and the Chart.js 4
  `plugins.legend` option, fixing the mobile navbar collapse and chart legend placement.
- Bootstrap 3 theme uses the existing empty-log message translation instead of the nonexistent
  `log-viewer::general.empty-logs` key.
- `LogLevels` resolves the `auto` locale correctly, and `StatsTable` headers use the configured table locale instead
  of the application locale.
- Delete confirmations embed translations with `@json` and render the message as text, so translations containing
  quotes no longer break the script.
- The publish command test now verifies the published JSON translation files and locale coverage.

## [1.2.0] - 2026-12-17

### Fixed

- `LogParser` now ignores text before the first log entry, only recognizes entry headers at the start of a line
  (timestamps inside stack traces no longer split entries), and detects a single level from the header prefix (a
  `.LEVEL:` inside the message no longer creates a duplicate entry).
- `LogEntry` extracts the channel name from channels containing underscores, hyphens or digits, removes only the
  leading date/channel/context from the header, treats empty stacks as absent, and encodes contexts with invalid UTF-8
  without throwing.
- Invalid `page` or `query` request values (non-numeric, arrays) no longer cause a `500` error on the log pages and the
  paginators.
- The delete endpoint validates `date` and catches `FilesystemException`: missing, empty or non-string values respond
  `422`, and unknown or single-log-only dates respond `404` with a JSON error.

## [1.1.0] - 2026-12-08

### Security

- **Breaking:** the log viewer routes are no longer public. They use the `web` middleware by default and are always
  protected by the new `Arcanedev\LogViewer\Http\Middleware\Authorize` middleware: access is granted in the `local`
  environment, and elsewhere only when the `viewLogViewer` gate allows it (`403` until the application defines it).
- The Bootstrap 5 theme sends the CSRF token header with delete requests (Bootstrap 3 and 4 already sent `_token`).

### Added

- Single log file support: entries of `laravel.log` are grouped by day and listed as read-only dates next to the
  daily files (view, filter and search; no download or delete). A date that also has a daily file shows the daily
  file only. Configure it with the new `single.enabled` and `single.filename` keys.
- `log-viewer:check` accepts the `single` channel (when single support is enabled) and `stack` channels that contain
  `daily` or `single`, and no longer reports `laravel.log` as invalid when single support is enabled.

### Changed

- Downloading a date without a daily log file responds `404` instead of a `500` error.

### Fixed

- Route tests rendered stale views left by the publish command tests instead of the package views.

### Upgrade notes

- Define the `viewLogViewer` gate (see the README "Authorization" section) for every non-`local` environment that
  should keep access. If you already protected the routes with your own middleware, keep it and add a gate that
  allows the same users.
- A `config/log-viewer.php` published before `1.1.0` still has `route.attributes.middleware` set to `null`: change it
  to `['web']` (or set `ARCANEDEV_LOGVIEWER_MIDDLEWARE`) so the gate receives the authenticated user.
- Single log support is enabled by default, also for previously published configs. Set `single.enabled` to `false`
  in `config/log-viewer.php` to hide `laravel.log` entries.
- Republish the views (`php artisan log-viewer:publish --tag=views --force`) if you published them before, to get the
  CSRF header and the hidden actions for single log dates.

## [1.0.1] - 2026-12-08

### Security

- Reject log dates containing path separators or null bytes before building the log file path. Previously, a crafted
  `date` could reach `.log` files outside the logs directory through the download and delete endpoints
  (reproduced on Windows; on other systems it required an existing directory starting with the log prefix).
  The issue was inherited from `arcanedev/log-viewer`.

## [1.0.0] - 2026-12-08

First release of the maintained fork, based on `arcanedev/log-viewer` `11.0.1`.

### Added

- Support for Laravel `12.x` and `13.x`.
- `replace: arcanedev/log-viewer` in `composer.json`, so the fork is a drop-in replacement.

### Changed

- Package renamed to `vincenzorc/log-viewer`; the `Arcanedev\LogViewer` namespace is unchanged.
- Minimum PHP version raised to `8.3`.
- Service providers, the base command and `LogViewerRoute` now use native Laravel classes instead of `arcanedev/support`.
  Publish tags, publish destinations, config keys, route names and Artisan commands are unchanged.
- `Arcanedev\LogViewer\Http\Routes\LogViewerRoute` receives `Illuminate\Routing\Router` through its constructor.
- Test suite migrated to PHPUnit `11.5`/`12` attributes and Testbench `10`/`11`.
- CI matrix now covers PHP `8.3`/`8.4` with Laravel `12.x`/`13.x`.

### Fixed

- The Artisan commands header printed an invalid UTF-8 byte instead of `©` after "Created by ARCANEDEV".

### Removed

- Dependency on `arcanedev/support`.
- Support for Laravel `11.x` and below and PHP `8.2` (keep using `arcanedev/log-viewer` for those).
