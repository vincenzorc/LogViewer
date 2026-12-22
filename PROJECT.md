# PROJECT.md

## Purpose

`vincenzorc/log-viewer` is a maintained fork of [ARCANEDEV/LogViewer](https://github.com/ARCANEDEV/LogViewer)
(MIT, last upstream release `11.0.1`). It is a Laravel package that lists, reads, filters, searches, downloads and
deletes Laravel `daily` log files, and reads the `single` log file split by day, through a web UI, a PHP API and
Artisan commands.

## Compatibility and contracts

- PHP `^8.3`, Laravel `^12.0|^13.0`. Package version `1.5.0` (`Arcanedev\LogViewer\LogViewer::VERSION`).
- `composer.json` declares `replace: arcanedev/log-viewer`; the PHP namespace stays `Arcanedev\LogViewer` on purpose
  so existing applications migrate by changing only the Composer package name.
- Public contracts preserved from upstream: config keys in `config/log-viewer.php`, route names `log-viewer::*`,
  view namespace `log-viewer::`, helpers in `helpers.php`, Artisan commands `log-viewer:publish|check|stats|clear`.
- Publish tags (kept identical to upstream): `arcanedev`, `log-viewer`, `<type>`, `log-viewer-<type>` for
  `config`, `translations` and `views`. Destinations: `config/log-viewer.php`, `lang/vendor/log-viewer`,
  `<view.paths[0]>/vendor/log-viewer`.
- No dependency on `arcanedev/support` (removed in `1.0.0`).
- Authorization (since `1.1.0`): route middleware defaults to `['web']`; `Http/Middleware/Authorize` is always appended
  by `LogViewerRoute` and allows the `local` environment, otherwise the `viewLogViewer` gate (`Authorize::ABILITY`).
- Dates passed to `Filesystem::path()/read()/delete()` must not contain `/`, `\` or null bytes (since `1.0.1`).
- Single log file (since `1.1.0`): config `single.enabled|filename` (default `true`, `laravel.log`).
  `Utilities\Filesystem` indexes it by day (byte ranges, cached per path/size/mtime for the instance) and merges those
  dates into `dates()`/`read()`; a date with a daily file reads the daily file only. Reading a single date indexes only
  that date's ranges on demand, and the full day index is built lazily when listing dates. `path()`, `delete()`,
  `clear()` and `logs()` stay daily-only. The controller passes `$dailyDates` so views hide download/delete for
  single-only dates. `LogChecker` accepts `daily`, `single` (when enabled) or a `stack` channel that contains one of
  them. `log-viewer:check` exits with a failure status when the checker fails.
- Log entry datetimes are validated strictly (calendar date and clock bounds): invalid header timestamps are not
  normalized, are ignored as entry headers by `LogParser`, and are rejected by `LogEntry` with
  `InvalidArgumentException`. JSON contexts are extracted with a string- and escape-aware scanner, and
  `LogEntry::context()` defaults to `JSON_UNESCAPED_UNICODE`.
- `src/Contracts` are unchanged in `1.x` minor releases; new behavior lives in concrete classes and config.

## Architecture

- `src/LogViewerServiceProvider.php`: merges config, registers commands, loads views/translations (JSON translations
  are read from `lang/vendor/log-viewer` when published), registers publishables, and registers
  `Providers/RouteServiceProvider` after boot.
- `src/Providers/DeferredServicesProvider.php`: deferred singletons for `Contracts\LogViewer` and the utilities
  (`LogLevels`, `LogStyler`, `LogMenu`, `Filesystem`, `Factory`, `LogChecker`).
- `src/Providers/RouteServiceProvider.php`: extends Laravel's foundation `RouteServiceProvider`; when
  `log-viewer.route.enabled` is true it calls `Http/Routes/LogViewerRoute::map()`, which uses the injected `Router`.
- `src/Http/Controllers/LogViewerController.php`: dashboard, list, show, filter, search, download, delete.
- `src/Entities`, `src/Helpers/LogParser.php`, `src/Utilities`, `src/Tables`: parsing and presentation logic.
- `views/bootstrap-3|4|5`: themes selected by `log-viewer.theme`. All themes share the UI behavior: active "Logs"
  navigation on `log-viewer::logs.*`, dynamic `<title>`, trimmed search queries where blank means no search,
  search clear preserving the level, translated inline delete errors with submit reset, accessible icon-only actions
  and modals, and stack-only highlighting. `translations/*.json` holds every UI string.

## Commands

```bash
composer update                                          # install dev dependencies (Laravel 13 by default)
composer update -W --with "laravel/framework:^12.75"     # switch to Laravel 12 locally
vendor/bin/phpunit                                       # run the test suite (Testbench)
composer validate --strict
```

## Limitations

- Only the `daily` file naming (`laravel-YYYY-MM-DD.log`) and one `single` file are supported. Single log dates use
  the file's size and timestamps in the log info. Downloading a date without a daily file (unknown or single-only)
  responds `404` (since `1.1.0`). Deleting a log requires an AJAX request with a non-empty string `date` (since
  `1.2.0`): missing or invalid values respond `422` and unknown or single-only dates respond `404` with a JSON error.
  `Filesystem::delete()` still throws `FilesystemException`.
- Every request re-reads the log files it shows (the dashboard and list read all of them), as upstream.
- `phpunit.xml.dist` defines no coverage report; pass `--coverage-*` flags explicitly (CI uses pcov).
- Tests render the package views; `PublishCommandTest` deletes the views it publishes into the Testbench skeleton,
  which would otherwise override them.
- Composer blocks Laravel framework releases with open security advisories, so `prefer-lowest` resolution is not used in CI.
