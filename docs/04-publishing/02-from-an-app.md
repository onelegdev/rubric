---
description: Check the docs in your app, choose who can read them and deploy them with the app.
---

# From an app

Docs in an app's own repository are deployed with the app, so there is nothing to send anywhere. Check them, choose who can read them and deploy.

## Step 1: Check the docs

```bash
php artisan rubric:check
```

This renders every page and fails on broken links, invalid frontmatter and mistakes in the config. Run it in CI too, so broken docs never reach production. It doesn't render your layout, so also open a page once while signed out.

## Step 2: Choose who can read them

::: warning Docs are public
Anyone can read them unless you say otherwise.
:::

To require a signed-in user, add `auth` to the project's `middleware`. To decide per reader, project or version, define a `viewRubric` gate. [Access](/open-source/rubric/docs/reference/configuration#access) shows both, and why we recommend the gate for anything private.

## Step 3: Deploy

Run Laravel's `optimize` command when you deploy, after building your assets:

```bash
php artisan optimize
```

Rubric hooks into it and builds its page list and search index. Run it on every deploy: once it has run, Rubric looks for changed docs only the next time it runs.

::: tip Laravel Cloud
Cloud runs `optimize` in the build, before your migrations. Put `php artisan optimize --except=rubric` in the build commands and `php artisan rubric:cache` in the deploy commands, after `php artisan migrate --force`.
:::

If production shows old content, run `php artisan rubric:cache` there.

## Next steps

- [Use your app's layout](/open-source/rubric/docs/customizing/layout) if the docs still render in Rubric's own.
- [Serve several versions](/open-source/rubric/docs/writing-docs/versions) from folders in the app.
