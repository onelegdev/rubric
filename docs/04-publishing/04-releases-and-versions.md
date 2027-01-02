---
description: A recommended way to branch, release and publish a package's docs, so readers see the version they install.
---

# Releases and versions

This page is for package authors who publish their docs to a [docs site](/open-source/rubric/docs/publishing/overview). It describes one way to work with branches, releases and docs that keeps the three in step.

`composer require acme/widgets` installs the latest release, not what is on `main`. The docs should describe that release too. If they were published on every push to `main`, readers would find features they can't install yet.

## The short version

1. `main` holds the next release. Each change goes there in a pull request, with its docs.
2. A release is a tag. **Publishing the release publishes the docs.**
3. Each major version has one version of the docs: `0.x`, `1.x`, `2.x`.
4. A major version gets a branch of its own only when `main` moves on to the next one.

| What happens | On Packagist | On the docs site |
|---|---|---|
| You merge a feature and its docs into `main` | Nothing new to install by default | Nothing changes |
| You release `v1.4.0` | `1.4.0` | `1.x` now describes 1.4.0 |
| You release `v1.4.1` from the same branch | `1.4.1` | `1.x` now describes 1.4.1 |
| You release `v2.0.0` | `2.0.0` | `2.x` appears and becomes latest. `1.x` stays, with an "Older version" banner |

The [workflow that publishes the docs](/open-source/rubric/docs/publishing/from-a-package#step-3-add-the-workflow) does this: it runs when a release is published on GitHub, checks out its tag and publishes the docs as that major version.

## Write docs with the code

Change the docs in the same pull request as the code. They then wait on `main` together and go live together, and `rubric:check` in CI tells you when a change breaks an example.

Mark what is new with the version it will appear in, because `1.x` covers every 1.x release and some readers haven't updated yet:

```markdown title="docs/components/modal.md"
---
since: "1.4"
---
```

Use the [`since` badge](/open-source/rubric/docs/writing-docs/live-code#components-in-markdown) for a single option or section.

## While you are on 0.x

You need only `main`. Under Composer's rules `^0.1` installs 0.1.x but never 0.2.0, so let the minor number carry breaking changes:

| Change | Release |
|---|---|
| Bug fixes and additions that break nothing | `v0.1.1` |
| Breaking changes | `v0.2.0` |

Both update the same `0.x` docs. When you release `v1.0.0`, the docs site gets `1.x` as its latest version and keeps the last `0.x` docs it received. You don't need a `0.x` branch unless you'll go on releasing fixes for it.

## Fix the docs between releases

A corrected typo on `main` goes live with the next release. To publish it sooner, when `main` holds nothing in its docs that isn't released, [run the workflow by hand](/open-source/rubric/docs/publishing/from-a-package#publish-without-a-release) from `main`. You don't need a new release for that.

If `main` already documents features you aren't ready to release, publish the correction as a patch. Start from the latest tag and bring only the correction:

```bash
git switch -c fix-docs v1.4.0
git cherry-pick <commit>
git push -u origin fix-docs
```

Then release `v1.4.1` from that branch. The correction is already on `main`, so you can delete the branch afterwards.

## Start the next major version

When work on 2.0 begins, give 1.x a branch before the first breaking change reaches `main`:

```bash
git switch -c 1.x main
git push -u origin 1.x
```

From then on:

- `main` holds 2.0. If `composer.json` has a branch alias for `dev-main`, change it to `2.x-dev`.
- Fix bugs on `1.x`, release them from there, and merge `1.x` into `main` so that 2.0 gets them too.
- Releases from `1.x` update the `1.x` docs. Nothing about 2.0 is published until you release `v2.0.0`.

When you stop maintaining 1.x, say so on the docs site, and its pages get a "No longer maintained" banner:

```php title="config/rubric.php"
'widgets' => [
    // ...
    'versions' => [
        '1.x' => ['status' => 'unmaintained'],
    ],
],
```

::: warning
Each release replaces the docs of its major version. After 1.4.0, releasing a fix as 1.3.5 would put the 1.3 docs back under `1.x`. If you maintain several minor versions at once, publish each with a label of its own, such as `--label=1.3.x`.
:::

## Show an upcoming version

Readers who try 2.0 early need its docs before the release. You can publish `main` as `2.x` on every push while 1.x remains the version everyone else sees.

First tell the docs site that 1.x is still latest. Otherwise `2.x` takes over the unversioned URLs as soon as it arrives, because it's the highest version:

```php title="config/rubric.php"
'widgets' => [
    // ...
    'default' => '1.x',
],
```

The docs site must already have received `1.x`. Then add a second workflow on `main`, a copy of the first with another trigger and label:

```yaml title=".github/workflows/docs-next.yml"
on:
  push:
    branches: [main]

# ...
      - run: vendor/bin/testbench rubric:publish widgets --label=2.x --url=https://docs.example.com/rubric/webhook
```

`2.x` now has an "Upcoming release" banner, and `/docs/widgets/next` leads to it. When you release `v2.0.0`, remove `default` from the docs site and delete the second workflow, or `main` goes on publishing unreleased changes to `2.x`.

## Which version is published

The [publishing workflow](/open-source/rubric/docs/publishing/from-a-package#step-3-add-the-workflow) passes `--label` for a release. Without it, the label comes from where Composer keeps it:

1. `--label=1.x`, when given;
2. the branch alias in the package's `composer.json`, so `"dev-main": "1.x-dev"` publishes `main` as `1.x`;
3. a branch named like a version, such as `1.x` or `1.3.x`;
4. a tag, such as `v3.0.0-beta.2`, which publishes as `3.0.0-beta.2`.

A tag without `--label` therefore becomes a version of its own: `v1.4.0` publishes as `1.4.0`, not as `1.x`.

On GitHub Actions the branch or tag comes from `GITHUB_REF_TYPE` and `GITHUB_REF_NAME`, so detached checkouts work too.

## Version folders on one branch

We recommend [publishing each release](#the-short-version) under its major version, because publishing then takes snapshots of each version's examples. A package can instead keep every version as a folder on `main`, declared in `docs/docs.yaml`:

```yaml title="docs/docs.yaml"
versions:
  2.x:
  1.x: { status: maintained }
```

`rubric:publish widgets` then sends every folder in one bundle, so it takes no `--label`: the folders name the versions. Leave it out of the [workflow](/open-source/rubric/docs/publishing/from-a-package#step-3-add-the-workflow) too, along with the lines that set it. Their options, `status`, `security_until` and `aliases`, travel with them, and the docs site's config overrides them. The bundle replaces the project's versions on the docs site, so deleting a folder removes its version. A version whose files didn't change keeps its revision.

Only the folder that matches the installed version, or latest when the project sets no `package`, gets fresh snapshots. The others keep the snapshots committed with [`rubric:snapshot`](/open-source/rubric/docs/writing-docs/live-code), or show their examples as source, because their code isn't installed.
