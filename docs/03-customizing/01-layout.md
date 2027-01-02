---
description: Render the docs in your app's own layout, with your header, footer and theme.
---

# Layout

Docs look best inside a layout of your app, with your header, footer and theme. We recommend a layout made for docs, because an app's main layout is often a dashboard that only works for signed-in users.

## Create the layout

```blade title="resources/views/layouts/docs.blade.php"
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name') }}</title>
        @isset($description) <meta name="description" content="{{ $description }}"> @endisset
        @isset($canonical) <link rel="canonical" href="{{ $canonical }}"> @endisset
        @if ($noindex ?? false) <meta name="robots" content="noindex"> @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white text-zinc-700 antialiased dark:bg-zinc-950 dark:text-zinc-300">
        {{-- Your site's header --}}

        <main>
            {{ $slot }}
        </main>

        {{-- Your site's footer --}}
    </body>
</html>
```

Rubric fills in `$slot`, `$title`, `$description`, `$canonical` and `$noindex`.

## Let Tailwind style Rubric's views

Inside your layout, your own Tailwind build styles the docs. Add the line that `rubric:install` printed below the `tailwindcss` import, then build:

```css title="resources/css/app.css"
@import "tailwindcss";
@source "../../vendor/onelegdev/rubric/resources/views";
```

```bash
npm run build
```

Without the `@source` line the pages work but look unstyled.

## Choose the layout

```php title="config/rubric.php"
'layout' => 'layouts::docs',
```

Run `php artisan rubric:install` again. It now checks this layout and the stylesheet, and says what is missing. It also warns when a layout that guests can see needs a signed-in user. It keeps your config file.

## Other layouts

| `layout` | Choose it when | What you give up |
|---|---|---|
| `'layouts::docs'`, a layout of your own | You want docs that match your site. **Recommended.** | Nothing, but you maintain the layout |
| `null`, your app's main layout | That layout works for everyone who may read the docs, signed in or not | Pages fail with a server error for guests if the layout reads `auth()->user()`, as the sidebar of Laravel's Livewire starter kit does |
| `'rubric::layouts.standalone'` | You want docs without a Node build, or your Tailwind classes have a prefix | Your header, footer and theme, and the [Flux kit](/open-source/rubric/docs/customizing/kits#the-flux-kit) |

With `layout` left as `null`, Rubric uses the first of these that exists:

1. `layouts::app`, in `resources/views/layouts/app.blade.php`
2. `components.layouts.app`, in `resources/views/components/layouts/app.blade.php`
3. `rubric::layouts.standalone`, Rubric's own layout with a prebuilt stylesheet

Name the standalone layout yourself to use it in an app that has one of the others.

## What the layout receives

| Variable | What it holds | If the layout leaves it out |
|---|---|---|
| `$slot` | The page | Pages are empty |
| `$title` | The browser title | Every page has the same title |
| `$description` | The page's description | Search engines don't get it |
| `$canonical` | The page's canonical URL | It's still sent as a response header |
| `$noindex` | Whether search engines should skip the page | It's still sent as a response header |

A layout that wraps another one must pass them on, as in `<x-layouts::base :title="$title ?? null">`.

## Width and margins

The docs are at most 96rem (1536px) wide, Tailwind's `2xl` breakpoint, with a margin of 1 to 2rem on each side. If your header has other measures, set two variables in your layout, for example on `<body>`, and the docs line up with it at any width:

```blade title="resources/views/layouts/docs.blade.php"
<body class="[--rubric-width:80rem] [--rubric-gutter:5%]">
```

| Variable | What it sets | Default |
|---|---|---|
| `--rubric-width` | The maximum width, with the margins included | `96rem` |
| `--rubric-gutter` | The margin on each side, inside that width | `1rem`, `1.5rem` from the `sm` breakpoint, `2rem` from `lg` |

Use the values that your header uses:

| Your site | Set |
|---|---|
| Another maximum width | `[--rubric-width:80rem]` |
| Its own margins | `[--rubric-gutter:5%]` |
| Full width | `[--rubric-width:100%]` |
| The layout already puts `$slot` in a container with a width and margins | `[--rubric-width:100%] [--rubric-gutter:0px]` |

A gutter you set applies on every screen size. To change it with the screen, add breakpoints: `[--rubric-gutter:1rem] lg:[--rubric-gutter:5%]`. Write zero with a unit, as in `0px`.

## Dark mode and sticky headers

The standalone layout's header lets readers choose a light or dark theme, or follow their system, which is the default. The browser remembers the choice. In your own layout, dark mode follows your app's Tailwind setup.

The sidebar and the table of contents stick to the window 3.5rem from the top. If your layout has a sticky header of another height, set `--rubric-offset` to it, for example with the class `[--rubric-offset:5rem]` on `<body>`.

## When something looks wrong

| You see | Do this |
|---|---|
| A server error only when signed out | The layout expects a signed-in user. Use a [layout of your own](#create-the-layout) |
| "Vite manifest not found" | Run `npm run build`, or keep `npm run dev` running |
| Docs that don't line up with your header, or have double margins | Set [`--rubric-width` and `--rubric-gutter`](#width-and-margins) |
| Pages without styling | Add the [`@source` line](#let-tailwind-style-rubrics-views) and build again |
| The same browser title on every page | Echo `$title` in the layout's `<head>` |
