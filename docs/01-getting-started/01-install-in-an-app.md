---
description: Install Rubric in a Laravel app and write your first page.
---

# Install in an app

This guide adds docs to a Laravel app: you install Rubric, add a project and write a page that you can open in your browser.

::: tip Documenting a package?
Follow [install in a package](/open-source/rubric/docs/getting-started/install-in-a-package) instead. A package has no app of its own, so the steps are different.
:::

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13
- Livewire 4, which Composer installs with Rubric if your app doesn't have it

## Step 1: Install Rubric

```bash
composer require onelegdev/rubric
php artisan rubric:install
```

The installer publishes `config/rubric.php`, tells you which layout your pages will render in and prints a line for your Tailwind stylesheet. You need the last two when you [use your app's layout](/open-source/rubric/docs/customizing/layout), so ignore any warnings for now.

::: tip Want to look around first?
Run `php artisan rubric:example`. It writes a dozen short example pages to `resources/docs/example` and prints a project to add to `config/rubric.php`. Open `/example` to see them, then continue with step 2 when you're ready to write your own. [More about the command](/open-source/rubric/docs/reference/commands#rubricexample).
:::

## Step 2: Add a project

A project is one set of docs with its own URL. Add one under `projects` in `config/rubric.php`:

```php title="config/rubric.php" {2-7}
'projects' => [
    'handbook' => [
        'title' => 'Handbook',
        'prefix' => 'handbook',
        'layout' => 'rubric::layouts.standalone',
        'source' => ['driver' => 'path', 'path' => resource_path('docs/handbook')],
    ],
],
```

- `handbook` is the project's handle, which commands and links use.
- `prefix` is its URL, here `/handbook`.
- `layout` starts you off in Rubric's own layout, which needs no Node build. Replace it with [a layout of your app](/open-source/rubric/docs/customizing/layout) when you like.
- `source` is the folder that holds the Markdown files.

## Step 3: Write your first pages

Create two files:

```markdown title="resources/docs/handbook/index.md"
# Handbook

Welcome. Start with your [first day](/handbook/getting-started/first-day).
```

```markdown title="resources/docs/handbook/01-getting-started/01-first-day.md"
# First day

::: tip
Ask for your laptop at the front desk.
:::
```

Open `/handbook` in your browser. You see the page with a sidebar, a search button and a link to the second page. Folder names became the sidebar and the URL, and the `01-` prefixes only set the order.

While your app runs in the `local` environment, an open page reloads itself when you save its file.

If a page that exists answers with a `404`, check that no folder or file in its path starts with `_` or `.`, and run `php artisan route:clear` if you changed `prefix` with cached routes.

## Next steps

Keep writing:

- [Organize your pages](/open-source/rubric/docs/writing-docs/pages-and-navigation) into groups and tabs.
- [Write callouts and code blocks](/open-source/rubric/docs/writing-docs/markdown).
- [Show running examples](/open-source/rubric/docs/writing-docs/live-code) of your components.

Or get the docs ready for readers:

- [Use your app's layout](/open-source/rubric/docs/customizing/layout), with your header, footer and theme.
- [Publish the docs](/open-source/rubric/docs/publishing/from-an-app) with your app. They are public unless you limit who can read them.
