# Rubric

Beautiful documentation for Livewire/Laravel.

[![Packagist](https://img.shields.io/packagist/v/onelegdev/rubric.svg?style=flat)](https://packagist.org/packages/onelegdev/rubric)
[![PHP versions](https://badge.laravel.cloud/php-badge/onelegdev/rubric)](https://packagist.org/packages/onelegdev/rubric)
[![Laravel versions](https://badge.laravel.cloud/badge/onelegdev/rubric)](https://packagist.org/packages/onelegdev/rubric)
[![Livewire versions](https://badge.laravel.cloud/livewire-badge/onelegdev/rubric)](https://packagist.org/packages/onelegdev/rubric)
[![GitHub Workflow Status (main)](https://img.shields.io/github/actions/workflow/status/onelegdev/rubric/tests.yml?branch=main&label=Tests&style=flat)](https://github.com/onelegdev/rubric/actions)
[![Total Downloads](https://img.shields.io/packagist/dt/onelegdev/rubric.svg?style=flat)](https://packagist.org/packages/onelegdev/rubric)
[![License](https://img.shields.io/packagist/l/onelegdev/rubric.svg?style=flat)](LICENSE.md)
[![Laravel Boost skill](https://badge.laravel.cloud/boost-badge.svg)](https://github.com/laravel/boost)

Rubric is a Livewire-native documentation engine. It renders Markdown docs inside your Laravel app, in your app's own layout, with runnable Blade and Livewire examples, several versions per project and several projects per site.

The [documentation](https://onelegdev.com/open-source/rubric/docs) is written with Rubric, so it is also the demo.

## Features

- **Pages from files.** [Folders become a sidebar](https://onelegdev.com/open-source/rubric/docs/writing-docs/pages-and-navigation), numeric prefixes set the order, and frontmatter is validated.
- **Your layout.** Pages render inside your app's own layout, or a standalone layout that needs no Node build.
- **Live code.** [Examples run](https://onelegdev.com/open-source/rubric/docs/writing-docs/live-code) beside their highlighted source, and [playgrounds](https://onelegdev.com/open-source/rubric/docs/writing-docs/playgrounds) let readers try a component's props.
- **Versions.** [Several versions](https://onelegdev.com/open-source/rubric/docs/writing-docs/versions) side by side, with banners, aliases and a version menu that keeps the reader on the same page.
- **Kits.** Every component renders through the default Tailwind kit, Flux, or [a kit of your own](https://onelegdev.com/open-source/rubric/docs/customizing/kits).
- **Search and agents.** A [⌘K search](https://onelegdev.com/open-source/rubric/docs/search-and-agents/search) with no service to run, plus [Markdown pages, `llms.txt`, sitemaps and an optional MCP server](https://onelegdev.com/open-source/rubric/docs/search-and-agents/agents-and-seo).
- **Docs sites.** Packages [publish their docs from CI](https://onelegdev.com/open-source/rubric/docs/publishing/overview) to a site that serves many projects, or the site pulls them from git.

## Installation

Rubric requires PHP 8.3+, Laravel 12 or 13 and Livewire 4.

```bash
composer require onelegdev/rubric
php artisan rubric:install
```

To look around first, run `php artisan rubric:example`, which writes example docs to try out. Then follow the guide that fits:

- **Docs in a Laravel app:** the [installation guide](https://onelegdev.com/open-source/rubric/docs/getting-started/install-in-an-app) takes you to your first page, and [publishing](https://onelegdev.com/open-source/rubric/docs/publishing/from-an-app) to production.
- **Docs for a package:** the [package guide](https://onelegdev.com/open-source/rubric/docs/getting-started/install-in-a-package) sets up a preview in the package's own repository, with its own install command.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for the release notes.

## Contributing

Thank you for considering contributing to Rubric! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Oneleggedswede](https://github.com/onelegdev)
- [All Contributors](../../contributors)

## License

Rubric is open-sourced software licensed under the [MIT license](LICENSE.md).
