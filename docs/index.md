---
title: Introduction
description: Rubric renders Markdown documentation inside your Laravel app.
---

# Rubric

Rubric is a documentation engine for Laravel. It renders Markdown docs inside a real Laravel app, in that app's own layout, with Livewire wherever a page needs to be interactive.

Write Markdown files in a folder, point Rubric at the folder, and every file becomes a page with a generated sidebar, a table of contents and highlighted code.

## What you get

- **Pages from files.** Folders become sidebar groups. Numeric prefixes such as `01-` set the order and never reach URLs.
- **Your layout.** Pages render inside your app's `layouts::app` when it exists, so the header, footer and signed-in state match the rest of the site. Without one, Rubric uses its own standalone layout.
- **Highlighted code.** Code blocks are highlighted on the server with [Phiki](https://phiki.dev), in a light and a dark theme.
- **Containers.** `::: tip` blocks render as callouts.
- **Versions.** Serve `0.x`, `1.3.x`, `2.x` and `3.0.0-beta.2` side by side, ordered as Composer orders them, with banners and a version menu that keeps the reader on the same page.
- **Live code.** Blade and Livewire examples run beside their source, props playgrounds let readers try a component, and older versions show static snapshots.
- **Kits.** Every component renders through a kit: the default Tailwind kit, Flux, or one of your own.
- **Search.** A ⌘K dialog searches the reader's version, with no service to run.
- **Agents.** Every page has a Markdown twin, every version an `llms.txt`, and an optional MCP server searches and reads them.
- **Many projects.** One docs site can serve many packages, published from their own repositories or pulled from git.
- **Live reload.** In local development a page reloads itself when you save a docs file.

## Where to start

Installing differs between an app and a package, so pick the row that matches what you're documenting:

| You have | Start with | Then publish |
|---|---|---|
| An app, with docs in the same repository. The simplest setup, and the one to start with if you're unsure | [Install in an app](/open-source/rubric/docs/getting-started/install-in-an-app) | [From an app](/open-source/rubric/docs/publishing/from-an-app) |
| A package, with docs next to its code | [Install in a package](/open-source/rubric/docs/getting-started/install-in-a-package) | [From a package](/open-source/rubric/docs/publishing/from-a-package) |
| Packages whose docs belong on one site | [Install in an app](/open-source/rubric/docs/getting-started/install-in-an-app), which becomes the docs site | [Publishing overview](/open-source/rubric/docs/publishing/overview) |

If you're new to Rubric, read in this order:

1. The installation guide from the table, until you have a page in your browser.
2. [Pages and navigation](/open-source/rubric/docs/writing-docs/pages-and-navigation) shows how folders become a sidebar, and how to link pages.
3. [Markdown](/open-source/rubric/docs/writing-docs/markdown) covers callouts and code blocks.
4. [Publishing](/open-source/rubric/docs/publishing/overview) gets the docs to your readers.

Add the rest when you need it: [versions](/open-source/rubric/docs/writing-docs/versions), [live code](/open-source/rubric/docs/writing-docs/live-code), [kits](/open-source/rubric/docs/customizing/kits) and the [command reference](/open-source/rubric/docs/reference/commands).

To work on Rubric itself, start with [How Rubric works](/open-source/rubric/docs/contributing/how-rubric-works).

## Words used in these docs

| Word | What it means |
|---|---|
| Project | One set of docs with its own URL, such as a handbook or a package. An app can have many. |
| Handle | A project's key in `config/rubric.php`, such as `handbook`. Commands and `Rubric::url()` take it. |
| Source | Where a project's docs come from: a folder in the app, a package's CI, or git. |
| Kit | The set of Blade views that decides how sidebars, callouts and other components look. |
| Trusted | Whether a project's docs may run Blade and PHP on your server. |
| Docs site | A Laravel app that serves the docs of several packages. |
