# LogViewer [![Packagist License][badge_license]](LICENSE.md) [![For Laravel][badge_laravel]][link-github-repo]

[![Github Workflow Status][badge_build]][link-github-status]
[![Coverage Status][badge_coverage]][link-scrutinizer]
[![Scrutinizer Code Quality][badge_quality]][link-scrutinizer]
[![SensioLabs Insight][badge_insight]][link-insight]
[![Github Issues][badge_issues]][link-github-issues]

[![Packagist][badge_package]][link-packagist]
[![Packagist Release][badge_release]][link-packagist]
[![Packagist Downloads][badge_downloads]][link-packagist]

*Originally created by [ARCANEDEV&copy;](http://www.arcanedev.net/), maintained fork by [vincenzorc](https://github.com/vincenzorc).*

> **About this fork:** `vincenzorc/log-viewer` is a community-maintained fork of [ARCANEDEV/LogViewer](https://github.com/ARCANEDEV/LogViewer),
> which is no longer updated. It keeps the original `Arcanedev\LogViewer` namespace, configuration, routes and views, so existing
> applications can switch packages without code changes. All credit for the original work goes to ARCANEDEV and its contributors.

This package allows you to manage and keep track of each one of your log files.

## Version compatibility

| vincenzorc/log-viewer | Laravel        | PHP    |
|:----------------------|:---------------|:-------|
| `1.x`                 | `12.x`, `13.x` | `8.3+` |

For Laravel `11.x` and below, use the original [`arcanedev/log-viewer`](https://github.com/ARCANEDEV/LogViewer) releases.

## Installation

Install the package with [Composer](https://getcomposer.org/):

```bash
composer require vincenzorc/log-viewer:^1.0
```

## Authorization

The log viewer routes use the `web` middleware and are protected by a `viewLogViewer` gate:

- In the `local` environment, access is always granted.
- In any other environment, access is denied (`403`) until your application defines the gate, for example in the
  `boot()` method of `App\Providers\AppServiceProvider`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('viewLogViewer', function ($user) {
    return in_array($user->email, [
        'admin@example.com',
    ]);
});
```

The gate is always applied, even when you customize the route middleware (see the [configuration docs](_docs/2.Configuration.md#route)).

## Migrating from arcanedev/log-viewer

1. Remove the original package: `composer remove arcanedev/log-viewer`.
2. Require this fork: `composer require vincenzorc/log-viewer:^1.0`. It declares `replace: arcanedev/log-viewer`, so both packages can never be installed together.
3. Nothing else changes: the `Arcanedev\LogViewer` namespace, the `config/log-viewer.php` keys, the route names, the published views and translations, and the `log-viewer:*` Artisan commands are the same.

Since `1.1.0`, the routes are no longer public by default: outside the `local` environment you must define the
`viewLogViewer` gate (see [Authorization](#authorization)). If you already protected the routes with your own middleware,
keep it and add a gate that grants access to the same users. If you published `config/log-viewer.php` before `1.1.0`,
its `route.attributes.middleware` default is still `null`: change it to `['web']` (or set `ARCANEDEV_LOGVIEWER_MIDDLEWARE`)
so the gate can see the authenticated user.

Also since `1.1.0`, entries of the `single` log file (`laravel.log`) are listed as read-only days next to the daily
files. Set `log-viewer.single.enabled` to `false` to keep the previous behavior.

The only internal change is that `arcanedev/support` is no longer required. If your own code extended `Arcanedev\LogViewer\Http\Routes\LogViewerRoute`,
note that it no longer extends `Arcanedev\Support\Routing\RouteRegistrar`: it receives the `Illuminate\Routing\Router` through its constructor instead.

 > **NOTE: You can also use LogViewer as an API.**

Official documentation for LogViewer can be found at the [_docs folder](_docs/1.Installation-and-Setup.md).

Feel free to check out the [releases](https://github.com/vincenzorc/LogViewer/releases), [changelog](CHANGELOG.md), [license](LICENSE.md), and [contribution guidelines](CONTRIBUTING.md).

## Features

  - A great Log viewer API.
  - Laravel `12.x` and `13.x` are supported (PHP `8.3+`).
  - Ready to use (Views, Routes, controllers &hellip; Out of the box) [Note: No need to publish assets]
  - View, paginate, filter, download and delete logs.
  - Reads the `daily` and `single` log channels (the `single` file is split into read-only days).
  - Load a custom logs storage path.
  - Localized log levels.
  - Logs menu/tree generator.
  - Grouped logs by dates and levels.
  - Customized log levels icons (font awesome by default).
  - Works great with big logs !!
  - Well documented package (IDE Friendly).
  - Well tested (100% code coverage with maximum code quality).

## Table of contents

  1. [Installation and Setup](_docs/1.Installation-and-Setup.md)
  2. [Configuration](_docs/2.Configuration.md)
  3. [Usage](_docs/3.Usage.md)

### Supported localizations

 > Dear artisans, i'm counting on you to help me out to add more translations ( ^_^)b

| Local   | Language              |
|---------|-----------------------|
| `ar`    | Arabic                |
| `bg`    | Bulgarian             |
| `bn`    | Bengali               |
| `de`    | German                |
| `en`    | English               |
| `es`    | Spanish               |
| `et`    | Estonian              |
| `fa`    | Farsi                 |
| `fr`    | French                |
| `he`    | Hebrew                |
| `hu`    | Hungarian             |
| `hy`    | Armenian              |
| `id`    | Indonesian            |
| `it`    | Italian               |
| `ja`    | Japanese              |
| `ko`    | Korean                |
| `ms`    | Malay                 |
| `nl`    | Dutch                 |
| `pl`    | Polish                |
| `pt-BR` | Brazilian Portuguese  |
| `ro`    | Romanian              |
| `ru`    | Russian               |
| `si`    | Sinhalese             |
| `sv`    | Swedish               |
| `th`    | Thai                  |
| `tr`    | Turkish               |
| `uk`    | Ukrainian             |
| `uz`    | Uzbek                 |
| `zh`    | Chinese (Simplified)  |
| `zh-TW` | Chinese (Traditional) |

## Contribution

Any ideas are welcome. Feel free to submit any issues or pull requests, please check the [contribution guidelines](CONTRIBUTING.md).

## Security

If you discover any security related issues, please report them privately through [GitHub security advisories][link-github-security] instead of using the issue tracker.

## Credits

- [ARCANEDEV][link-author] (original author)
- [All original contributors][link-original-contributors]
- [vincenzorc][link-maintainer] (fork maintainer)
- [All Contributors][link-contributors]

## PREVIEW

![Dashboard](https://raw.githubusercontent.com/ARCANEDEV/LogViewer/master/_screenshots/1-dashboard.jpg)
![Logs list](https://raw.githubusercontent.com/ARCANEDEV/LogViewer/master/_screenshots/2-logs-list.jpg)
![Single log](https://raw.githubusercontent.com/ARCANEDEV/LogViewer/master/_screenshots/3-single-log.jpg)

[badge_laravel]:      https://img.shields.io/badge/Laravel-12.x%20%7C%2013.x-orange.svg?style=flat-square
[badge_license]:      https://img.shields.io/github/license/vincenzorc/LogViewer.svg?style=flat-square
[badge_build]:        https://img.shields.io/github/actions/workflow/status/vincenzorc/LogViewer/run-tests.yml?style=flat-square
[badge_coverage]:     https://img.shields.io/scrutinizer/coverage/g/ARCANEDEV/LogViewer.svg?style=flat-square
[badge_quality]:      https://img.shields.io/scrutinizer/g/ARCANEDEV/LogViewer.svg?style=flat-square
[badge_insight]:      https://img.shields.io/sensiolabs/i/d6b4587a-e00d-4dac-98db-f979731fdc4d.svg?style=flat-square
[badge_issues]:       https://img.shields.io/github/issues/vincenzorc/LogViewer.svg?style=flat-square
[badge_package]:      https://img.shields.io/badge/package-vincenzorc/log--viewer-blue.svg?style=flat-square
[badge_release]:      https://img.shields.io/packagist/v/vincenzorc/log-viewer.svg?style=flat-square
[badge_downloads]:    https://img.shields.io/packagist/dt/vincenzorc/log-viewer.svg?style=flat-square

[link-author]:        https://github.com/arcanedev-maroc
[link-maintainer]:    https://github.com/vincenzorc
[link-github-status]: https://github.com/vincenzorc/LogViewer/actions
[link-github-repo]:   https://github.com/vincenzorc/LogViewer
[link-github-issues]: https://github.com/vincenzorc/LogViewer/issues
[link-github-security]: https://github.com/vincenzorc/LogViewer/security/advisories/new
[link-contributors]:  https://github.com/vincenzorc/LogViewer/graphs/contributors
[link-original-contributors]: https://github.com/ARCANEDEV/LogViewer/graphs/contributors
[link-packagist]:     https://packagist.org/packages/vincenzorc/log-viewer
[link-scrutinizer]:   https://scrutinizer-ci.com/g/ARCANEDEV/LogViewer/?branch=master
[link-insight]:       https://insight.sensiolabs.com/projects/d6b4587a-e00d-4dac-98db-f979731fdc4d
