---
description: How the package is built, and how a Markdown file becomes a page.
---

# How Rubric works

This page is for people who want to change Rubric itself. It explains the main parts of the code and how they work together. You don't need it to write docs.

Rubric has three jobs:

1. **Read** a folder of Markdown files and work out its pages, sidebar and versions.
2. **Render** a page as HTML, with live Blade and Livewire where the docs ask for it.
3. **Deliver** docs from a package's repository to a docs site, when they don't live in the app that shows them.

It stores nothing in a database. Docs are files, and everything built from them sits in Laravel's cache store, where it can be built again at any time.

## The main parts

All code is in `src/`, with one folder per area:

| Folder or file | What it does |
|---|---|
| `RubricServiceProvider.php` | Connects everything to Laravel: bindings, routes, views, Livewire components, commands and publish tags |
| `Rubric.php` | The registry, which is also what the `Rubric` facade calls. Knows the projects, their versions, manifests and URLs |
| `Projects/` | One project, built from its config and validated |
| `Versions/` | Version labels, their order, and which one is latest, next or unmaintained |
| `Sources/` | Where files are read from: a local folder or a delivered bundle |
| `Content/` | Turns a docs folder into pages and navigation, and renders and caches one page |
| `Markdown/` | Turns Markdown into HTML, including callouts, examples and highlighted code |
| `Examples/` | Live examples, playgrounds and snapshots |
| `Kits/` | Picks the Blade view that draws each component |
| `Search/` | Builds the search index and searches it |
| `Delivery/` | Pulls docs from git, signs webhook requests and works out version labels |
| `Cache/` | Chooses the cache store and splits large values into chunks |
| `Http/`, `Livewire/`, `Console/`, `Mcp/` | The ways in: controllers, interactive parts of a page, commands and the MCP server |

Outside `src/`, `resources/views/` holds the page, the standalone layout and the kits, `routes/rubric.php` registers the routes, and `stubs/` holds the docs that `rubric:example` writes.

## Four classes to know

Most of the code passes these around:

- **`Project`** is one entry of `rubric.projects`. It holds a `Source`.
- **`Source`** reads files by their path in the docs folder. Code that uses one doesn't know whether the files come from a local folder or a bundle.
- **`VersionSet`** holds a project's versions, newest first. It is empty for a project without versions, and the version is then `null` everywhere.
- **`Manifest`** is everything known about one version's docs: its pages, navigation and redirects. `Loader` builds it from a `Source`.

`Rubric` ties them together. Given a project and a version, it returns the right source and manifest.

## From URL to page

This happens when a reader opens `/docs/widgets/1.3.x/installation`:

```text
routes/rubric.php       the project's catch-all route
        ↓
PageController          handles the request
        ↓
Rubric::locate()        "1.3.x" is a version, "installation" is the page
        ↓
Rubric::allows()        may the reader see it? (the viewRubric gate)
        ↓
Rubric::manifest()      the version's pages and sidebar
        ↓
PageRenderer            the page's HTML, from the cache or from Renderer
        ↓
rubric::page            adds the sidebar, table of contents and pager
        ↓
the layout              the app's own, or the standalone one
```

Each project has one catch-all route for its pages. Versions aren't part of the routes, so a new version can arrive without a deploy, and `route:cache` works. A first segment that is neither a version nor an alias belongs to a page of the latest version.

A project without a domain registers its routes as fallbacks, so the app's own routes win.

## From Markdown to HTML

`Markdown/Renderer.php` uses [CommonMark](https://commonmark.thephpleague.com) with Rubric's own extensions, in `Markdown/Extensions/`:

| Extension | Handles |
|---|---|
| `CodeBlocks` | Code fences: titles, highlighted lines and `+live` |
| `Containers` | `::: tip`, `::: details` and `::: code-group` |
| `Components` | Blade and Livewire tags in the text |
| `Examples` | Examples, playgrounds and imported snippets |

The difficult part is running some Blade without running all of it. A page about Blade is full of `{{ $name }}` that must stay text. Rubric does it in three steps:

1. While CommonMark renders, each piece that should run is set aside, and a placeholder takes its place in the HTML. `RenderContext` keeps track of them. Each placeholder contains a random value that changes on every render, so text in the docs can't imitate one.
2. `BladeEscaper` builds a small Blade template. The set-aside pieces go in as Blade, and all other HTML goes in as data that is printed and never compiled.
3. Blade renders the template. A page with nothing to run skips steps 2 and 3.

::: warning
This is a security boundary. Docs from an untrusted project must never reach Blade, and in trusted docs only component tags, examples and `+live` blocks may. Keep it in mind for every change in `Markdown/`.
:::

## Live examples

`ExampleResolver` decides how the examples of a version show:

| Mode | When | The reader sees |
|---|---|---|
| Live | The project is trusted, and this version's code is the one that runs on the server | The running example and its source |
| Snapshot | The project is trusted, but the version's code isn't installed | HTML saved earlier, or only the source when none was saved |
| Source | The project isn't trusted | Only the source |

An app can have only one version of a package installed, which is why older versions need snapshots. `Snapshotter` takes them, for both `rubric:publish` and `rubric:snapshot`.

For a live version, the resolver registers the `examples/` folder as a view and Livewire namespace, such as `rubric-widgets-2-x`. When a reader clicks in an example, Livewire sends a request that never passes through `PageController`. The service provider therefore listens for Livewire's requests and registers the namespace again. It also asks the `viewRubric` gate again.

## Kits

Code and Markdown use components by name, such as `<x-rubric::callout>`, and never a UI library directly. The view for each name, in `resources/views/components/`, only asks `KitResolver` which view to include. It takes the first that exists:

1. the app's override
2. the project's kit
3. the default kit

A project's kit applies only inside `KitResolver::using()`. Anything that renders components for a project has to run inside it, as page, search and playground rendering do. [Kits](/open-source/rubric/docs/customizing/kits) describes the same thing from the user's side.

## Caching

Cached values follow the docs through a **fingerprint**, a value that changes when the docs do. For a folder it is a hash of every file's path, modification time and size. For delivered docs it is the bundle's revision.

| Cached | Built by | Built again when |
|---|---|---|
| Manifest | `Rubric::manifest()` | The fingerprint changes |
| Search index | `Search/Indexer` | The fingerprint changes |
| Rendered page, as HTML and as Markdown | `PageRenderer` | The fingerprint changes, or `Rubric::flushPages()` runs |
| Files of a delivered bundle | `BundleStore` | A new revision is delivered |

Some things to know:

- Pages where Blade ran are never cached, because their output can differ for each reader.
- Rendered pages also depend on views and kits, which the fingerprint doesn't cover. `rubric:cache` and `rubric:clear` therefore drop all of them.
- `rubric:cache` saves the fingerprint of each folder, and production trusts it until the next `rubric:cache` or `rubric:clear`. Without it, Rubric checks every file once per request.
- In the `local` environment, manifests are read and pages of docs in a folder are rendered on every request.
- Many cache stores refuse large entries without an error. `Cache/Chunked` splits them, so use it for anything that can grow with the docs.

`Rubric::forget()` clears a project or one of its versions, and fires the `CachesCleared` event. Call it after changing a project's stored docs.

## Delivery

Docs written in a package's repository reach a docs site in one of two ways, and both end in the same place:

```text
Push, from the package's CI          Pull, on the docs site

rubric:publish                       rubric:pull, or a queued PullDocs job
        ↓                                    ↓
takes snapshots, packs a Bundle      Puller clones the git ref, packs a Bundle
        ↓                                    ↓
WebhookController                            │
checks the signature                         │
        └────────────────┬───────────────────┘
                         ↓
        BundleStore::put()   saves it on the storage disk
                         ↓
        Rubric::forget()     clears the old version's caches
```

`rubric:publish --disk` is a variant of push. It writes the bundle into the site's bucket itself and then asks the webhook to clear the caches.

A bundle is one file with all of a version's docs. `BundleStore` writes the new bundle first and then points `versions.json` at it, so a reader never sees half a version. From then on, a page request works as it does for a local folder, because `BundleSource` is a `Source` like any other.

To run examples, PHP needs real files. `BundleSource::materialize()` writes the examples of a live version to `storage/framework/rubric/`, in a folder named after the revision.

## Search

`Indexer` splits each page at its headings into sections, using `Renderer::sections()`. That reads the Markdown without rendering it, so building the index never runs an example. `LocalDriver` compares the words of a query with the sections. The `Livewire/Search` dialog and the MCP server both search through the `SearchDriver` interface, so a driver of your own replaces both.

## Lifetimes

Under Octane and in queue workers, one PHP process handles many requests, so an object that remembers something can leak it into the next one. The service provider therefore binds classes differently:

| Binding | Classes | Why |
|---|---|---|
| `scoped`, one per request | `Rubric`, `BundleStore`, `Tabs` | They remember things during a request, such as versions already read |
| `singleton`, one per process | `Renderer`, `KitResolver` | They are slow to build, and put back any state a render changed |

Everything else is created when it is needed. Don't keep `Rubric` in a property of something that lives longer than a request: controllers call `app(Rubric::class)` each time for that reason.

## Why it is built this way

This page describes what the code does. The reasons, and the alternatives that were turned down, are in the [design notes](https://github.com/onelegdev/rubric/tree/main/design). To start changing something, continue with [Making changes](/open-source/rubric/docs/contributing/making-changes).
