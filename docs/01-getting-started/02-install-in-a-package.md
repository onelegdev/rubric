---
description: Install Rubric in a package and preview its docs in the package's own repository.
---

# Install in a package

A package has no app of its own to show docs in. [Orchestra Testbench](https://packages.tools/testbench) gives it one, called the workbench, and Rubric renders the package's `docs/` folder there while you write. Readers get the docs later, when you [publish them](/open-source/rubric/docs/publishing/from-a-package) to a docs site.

::: tip Documenting an app?
Follow [install in an app](/open-source/rubric/docs/getting-started/install-in-an-app) instead. Do the same when you build the docs site itself, which is a Laravel app.
:::

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13, which the package's own constraints must allow
- Livewire 4, which Composer installs with Rubric if the package doesn't have it

Rubric is a dev dependency here, so these apply only while you work on the package, not to the apps that install it.

## Step 1: Install Rubric and Testbench

Run this in the package's repository:

```bash
composer require --dev onelegdev/rubric orchestra/testbench
```

If the package has no `testbench.yaml` yet, create the workbench. This also adds the `composer serve` script:

```bash
vendor/bin/testbench workbench:install
```

## Step 2: Write your first pages

::: tip Want to look around first?
If the package has no `docs/` folder yet, run `vendor/bin/testbench rubric:example` instead of creating the files. It fills `docs/` with example pages in four versions. Delete them before you write your own.
:::

Create two files:

```markdown title="docs/index.md"
# Widgets

Buttons and modals for Livewire.
```

```markdown title="docs/01-getting-started/01-installation.md"
# Installation

::: tip
Install the package with `composer require acme/widgets`.
:::
```

## Step 3: Open the docs

Make the workbench start at the docs:

```yaml title="testbench.yaml"
workbench:
  start: '/docs'
```

```bash
composer serve
```

Open the address it prints. You see the first page, with the second one in the sidebar. Folder names became the sidebar and the URL, and the `01-` prefixes only set the order.

You need no `config/rubric.php`: when no projects are configured, Rubric registers `docs/` at `/docs`. The project's handle is the package's name without its vendor, so `acme/widgets` becomes `widgets`. It uses the standalone layout.

When you save a file, the open page reloads. There's no Node process or file watcher to run.

## Step 4: Use the docs site's URL

Skip this step if the docs site will serve the package at `/docs` too. Otherwise do it before you write more pages, because changing the prefix later breaks the links you have written.

Links between pages start with the project's prefix. If the preview lives at `/docs` and the docs site at `/docs/widgets`, a link that works in one is broken in the other. Give the workbench the same prefix as the docs site by configuring the project in the workbench's service provider:

```php title="workbench/app/Providers/WorkbenchServiceProvider.php"
public function register(): void
{
    config(['rubric.projects' => [
        'widgets' => [
            'title' => 'Widgets',
            'prefix' => 'docs/widgets',
            'layout' => 'rubric::layouts.standalone',
            'source' => ['driver' => 'path', 'path' => dirname(__DIR__, 3).'/docs'],
        ],
    ]]);
}
```

Register the provider, and start at the new address:

```yaml title="testbench.yaml"
providers:
  - Workbench\App\Providers\WorkbenchServiceProvider

workbench:
  start: '/docs/widgets'
```

Use the same handle, here `widgets`, on the docs site.

## Next steps

Keep writing:

- [Organize your pages](/open-source/rubric/docs/writing-docs/pages-and-navigation) into groups and tabs.
- [Show running examples](/open-source/rubric/docs/writing-docs/live-code) of the package's components.

Or get the docs to readers:

- [Publish the docs](/open-source/rubric/docs/publishing/from-a-package) to a docs site from CI.
- [Plan releases and versions](/open-source/rubric/docs/publishing/releases-and-versions) so the docs match what readers install.
