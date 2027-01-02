---
description: Choose how your docs reach their readers, from an app, a package or git.
---

# Overview

How you publish depends on where the docs live:

| The docs live in | How they reach readers | Guide |
|---|---|---|
| The app that shows them | They are deployed with the app | [From an app](/open-source/rubric/docs/publishing/from-an-app) |
| A package's repository | The package's CI sends them to a docs site on each release | [From a package](/open-source/rubric/docs/publishing/from-a-package) |
| A repository whose CI you can't change | The docs site pulls them | [Pull from git](/open-source/rubric/docs/publishing/pull-from-git) |

## What a docs site is

A package keeps its docs next to its code. A **docs site** is a separate Laravel app that serves the docs of many such packages. It has no installation of its own: [install Rubric in an app](/open-source/rubric/docs/getting-started/install-in-an-app), then add a project for each package. New docs go live without a deploy of the site.

## Ways to reach a docs site

| | Publish from CI | Publish into a bucket | Pull from git |
|---|---|---|---|
| | **Recommended** | When the host refuses large uploads | When you can't change the package's CI |
| How it works | The package's CI uploads its docs to the docs site | The package's CI writes them into the site's bucket | The docs site clones the repository |
| Examples show as | Static previews, taken for you | Static previews, taken for you | Source, unless the package commits snapshots |
| Versions | One per major version, or [folders on one branch](/open-source/rubric/docs/publishing/releases-and-versions#version-folders-on-one-branch) | The same | One per branch or tag, no version folders |
| Set up in the package | A workflow and a secret | A workflow, a secret and bucket credentials | Nothing |
| Set up on the docs site | A secret | A secret and a bucket | A queue worker or the scheduler |

[From a package](/open-source/rubric/docs/publishing/from-a-package) sets up the recommended way. [Hosting a docs site](/open-source/rubric/docs/publishing/hosting-a-docs-site) lists what to set on Laravel Cloud, Forge and your own server. [Running a docs site](/open-source/rubric/docs/publishing/running-a-docs-site) covers storage, limits, secrets and buckets.
