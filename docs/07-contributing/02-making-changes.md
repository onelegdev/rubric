---
description: Set up the repository, find the files to change and test the result.
---

# Making changes

[How Rubric works](/open-source/rubric/docs/contributing/how-rubric-works) explains the parts of the package. This page helps you find the ones a change touches. Branches, pull requests and releases are covered in the [contribution guide](https://github.com/onelegdev/rubric/blob/main/.github/CONTRIBUTING.md).

## Set up

Fork and clone the repository, then install its dependencies and start the workbench:

```bash
composer install
composer serve
```

The workbench is a small Laravel app that Testbench runs from the repository. It shows these docs at `/open-source/rubric/docs`, and a page reloads when you save its Markdown file. That makes it the quickest way to see a change.

You need Node only to change the look of the default kit or the standalone layout:

```bash
npm install
npm run build
```

This builds `public/rubric.css`, the stylesheet of the standalone layout. Run it after changing classes in any view, and commit the result.

## Where to make a change

| To add or change | Start in | Also update |
|---|---|---|
| A frontmatter key | `Content/FrontMatter.php` | `Manifest::toArray()`, or the key is lost when the manifest is cached |
| A key in `docs.yaml` | `Content/Loader.php` | `Manifest`, when the value has to survive caching |
| A project option | `Projects/Project.php`: `KEYS` and `fromConfig()` | The comments in `config/rubric.php` |
| A global setting | `config/rubric.php` | The known settings in `CheckCommand::checkSettings()` |
| A `:::` container | `Markdown/Extensions/Containers/` | `resources/views/markdown/container.blade.php` |
| Other Markdown syntax | A new folder in `Markdown/Extensions/`, added in `Renderer::environment()` | `Renderer::export()` and `sections()`, for the Markdown version of a page and search |
| A command | `Console/Commands/` | The list in `RubricServiceProvider` |
| What a page shows | `PageController` and `resources/views/page.blade.php` | |

Paths without a folder in front are in `src/`. Change the page in `docs/` that describes the feature in the same pull request. When it affects how people use Rubric, also update the Boost skill in `resources/boost/skills/`, which AI agents read.

### Add a component

A new `<x-rubric::…>` component that kits can replace needs all of these:

1. Its name in `KitResolver::COMPONENTS`.
2. A view in `resources/views/components/` that includes the kit's view. Copy an existing one and change the name.
3. The markup in `resources/views/kits/default/`.
4. Markup in `resources/views/kits/flux/`, only if Flux has a matching component. Otherwise the default is used.
5. A sample in `componentSamples()` in `tests/Feature/KitsTest.php`. The tests fail without it, and use it to render the component in every kit.
6. A row in the table of [components and their props](/open-source/rubric/docs/customizing/kits#components-and-their-props).

Then run `npm run build`.

## Test a change

```bash
composer test
```

This runs static analysis, the code style check, type coverage and the tests. While you work, run one test file with `vendor/bin/pest tests/Feature/SearchTest.php`, and fix the code style with `composer lint`.

Two more checks run in CI:

```bash
CACHE_STORE=array vendor/bin/testbench rubric:check
npm test
```

The first renders these docs and follows their links. The second builds the kit's views with Tailwind, as an app that installs Rubric does.

Tests are in two folders:

- `tests/Unit/` tests one class at a time, such as the loader or version order.
- `tests/Feature/` tests what a user of the package sees: pages, commands and the webhook.

Three helpers cover most setups. `docsFolder([...])` writes a temporary docs folder, `$this->withProjects([...])` configures projects and registers their routes, and `TestCase::fixture('widgets')` points at a sample project with several versions.

## Rules the tests enforce

`tests/ArchTest.php` checks how the parts may depend on each other:

- `Content`, `Markdown`, `Versions` and `Sources` don't use the HTTP or Livewire code, so commands and the MCP server can use them too.
- `Rubric` doesn't use what is built on top of it, such as page rendering, kits and search. They read from the registry, never the other way round.
- `Versions` uses no facades. Pass in what it needs, such as today's date.
- Nothing uses the database.

## Easy to get wrong

No single test catches all of these:

- **Ask the gate.** Anything that shows docs has to call `Rubric::allows()`. Livewire requests don't run the project's middleware, so each Livewire component asks again on every request.
- **Respect trust.** An untrusted project must not run Blade or redirect to another site.
- **Fail on mistakes.** An unknown key in config, frontmatter or `docs.yaml` is an error, never ignored. The message names the keys that exist.
- **Cache plain arrays.** Laravel can refuse to restore objects from the cache. Treat a cached value with an unexpected shape as missing, because an older release may have written it.
- **Think of Windows.** CI runs there too. Paths inside a docs folder always use `/`.
- **Mind numeric names.** PHP turns an array key such as `'2'` into an integer. Cast version labels and folder names back to strings when you loop over keys.
