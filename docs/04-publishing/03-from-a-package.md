---
description: Publish a package's docs to a docs site from its CI, on each release.
---

# From a package

This guide sends a package's docs to a [docs site](/open-source/rubric/docs/publishing/overview#what-a-docs-site-is) each time you release the package. It is the way we recommend; the [overview](/open-source/rubric/docs/publishing/overview#ways-to-reach-a-docs-site) compares it with the others.

You need two repositories: the docs site, a Laravel app with [Rubric installed](/open-source/rubric/docs/getting-started/install-in-an-app), and the package, with its docs in `docs/` and [Rubric installed in its workbench](/open-source/rubric/docs/getting-started/install-in-a-package).

## Step 1: Prepare the docs site

On the server that runs the docs site, generate a secret for the package:

```bash
php artisan rubric:secret widgets
```

This adds `RUBRIC_WIDGETS_SECRET` to the site's `.env` and prints it. Copy it, because the package's CI needs the same one in step 3. If your host keeps environment variables in its dashboard, as Laravel Cloud does, run `php artisan rubric:secret --show` anywhere and add the secret there yourself.

Set the disk that keeps the docs too:

```dotenv title=".env"
RUBRIC_DISK=local
```

Add a project for the package:

```php title="config/rubric.php"
'projects' => [
    'widgets' => [
        'title' => 'Widgets',
        'prefix' => 'docs/widgets',
        'source' => ['driver' => 'disk', 'secret' => env('RUBRIC_WIDGETS_SECRET')],
        'trusted' => true,
    ],
],
```

- `trusted` lets the docs show their components and example previews. Leave it out for packages you don't control, and see [what that takes away](/open-source/rubric/docs/reference/configuration#trust).
- `local` suits a single server that keeps its files between deploys. For Laravel Cloud, Forge or several servers, see [hosting a docs site](/open-source/rubric/docs/publishing/hosting-a-docs-site).

Deploy the site. It now accepts docs at `https://docs.example.com/rubric/webhook`, and `/docs/widgets` has no pages until the first ones arrive.

## Step 2: Choose when to publish

Publish when you release the package, not when you push to `main`. `composer require` installs the latest release, so docs published from `main` would describe features that readers can't install yet.

| Publish | Readers see | Choose it when |
|---|---|---|
| On each release | What they install. **Recommended** | The package has releases |
| On each push | What is on the branch, released or not | You want to [show an upcoming version](/open-source/rubric/docs/publishing/releases-and-versions#show-an-upcoming-version), or the package has no releases |

The next step sets up publishing on each release. [Releases and versions](/open-source/rubric/docs/publishing/releases-and-versions) shows how branches, releases and docs fit together over time.

## Step 3: Add the workflow

Save the same secret in the package's repository on GitHub, as an Actions secret named `RUBRIC_WEBHOOK_SECRET`. With the GitHub CLI, run `gh secret set RUBRIC_WEBHOOK_SECRET` in the package and paste the secret. Then add this workflow:

```yaml title=".github/workflows/docs.yml"
name: docs

on:
  release:
    types: [released]
  workflow_dispatch:

jobs:
  publish:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: 8.4
      - run: composer install --no-interaction
      - run: vendor/bin/testbench rubric:check
        env:
          CACHE_STORE: array
      - name: Publish the docs as their major version
        run: |
          label=()

          if [ "$GITHUB_REF_TYPE" = tag ]; then
            version="${GITHUB_REF_NAME#v}"
            label=(--label="${version%%.*}.x")
          fi

          vendor/bin/testbench rubric:publish widgets "${label[@]}" --url=https://docs.example.com/rubric/webhook
        env:
          RUBRIC_WEBHOOK_SECRET: ${{ secrets.RUBRIC_WEBHOOK_SECRET }}
```

For a release, the label is made from the tag: `v1.4.0` and `v1.4.1` both publish as `1.x`, and `v2.0.0` as `2.x`. GitHub leaves pre-releases out of `released`, so a beta doesn't replace the docs of a stable version.

`workflow_dispatch` lets you [run the workflow by hand](#publish-without-a-release) from a branch. The label then comes from the [branch alias](/open-source/rubric/docs/publishing/releases-and-versions#which-version-is-published) in the package's `composer.json`, so add one for `main`:

```json title="composer.json"
"extra": {
    "branch-alias": {
        "dev-main": "1.x-dev"
    }
}
```

GitHub runs the workflow as it is in the tagged commit, so add it, and the dev dependency on Rubric, to every branch you release from. [Check the docs](#check-the-docs-in-ci) in the workflow that tests your pull requests too, so broken docs are found before the release.

`widgets` is the project's handle, which must be the same in the workbench and on the docs site. In the workbench it's the package's name without its vendor, unless you [configure the project yourself](/open-source/rubric/docs/getting-started/install-in-a-package#step-4-use-the-docs-sites-url).

## Step 4: Release

Merge the workflow, then publish a release on GitHub. A tag alone doesn't start the workflow, and neither does a release that another workflow creates with the default `GITHUB_TOKEN`. When the workflow is done, the docs are live at `/docs/widgets`.

`rubric:publish` renders every example and `+live` block against the code that is installed, so readers of this version see static previews of them on the docs site, even after newer versions are released.

## Publish without a release

If the latest release is older than the workflow, its tag doesn't contain the workflow, so you can't publish from it. Run the workflow from `main` instead, under **Actions** on GitHub or with the GitHub CLI:

```bash
gh workflow run docs.yml --ref main
```

This replaces the docs of that major version with what is on the branch. Do it only when the branch's docs match the latest release, or readers will see features they can't install yet.

## Check the docs in CI

```bash
CACHE_STORE=array vendor/bin/testbench rubric:check
```

`CACHE_STORE=array` is needed because the workbench caches in a database that a fresh checkout doesn't have. Without it, the command fails with `no such table: cache`.

## If publishing fails

| Message | What to do |
|---|---|
| `Can't tell which version branch [main] publishes` | Pass `--label`, or add a [branch alias](/open-source/rubric/docs/publishing/releases-and-versions#which-version-is-published) |
| `Rubric project [widgets] is not configured` | Use the handle the workbench has: the package's name without its vendor |
| `The docs site answered 401` or `403` | Check that both sides have the same secret |
| `The docs site answered 404` | Check the URL, and that the secret is set on the docs site. The webhook doesn't exist without one |
| `The docs site answered 413` | Raise the [upload limits](/open-source/rubric/docs/publishing/running-a-docs-site#size-limits), or [write into a bucket](/open-source/rubric/docs/publishing/running-a-docs-site#writing-into-a-bucket) |

## Next steps

- [Plan releases and versions](/open-source/rubric/docs/publishing/releases-and-versions) so the docs match what readers install.
- [Host the docs site](/open-source/rubric/docs/publishing/hosting-a-docs-site) on Laravel Cloud, Forge or your own server.
- [Run the docs site](/open-source/rubric/docs/publishing/running-a-docs-site): storage, limits, secrets and live examples.
