---
description: Storage, limits, secrets, live examples and events on a site that serves delivered docs.
---

# Running a docs site

This page is for whoever runs a [docs site](/open-source/rubric/docs/publishing/overview#what-a-docs-site-is). To connect the first package, follow [from a package](/open-source/rubric/docs/publishing/from-a-package). Come back here to choose storage, separate secrets or raise a limit.

## A secret per project

One secret for all projects is the quickest start, but we recommend one per project. `RUBRIC_WEBHOOK_SECRET` signs for every project, so a secret that leaks from one package's CI could publish to all of them. Give a project its own secret with `php artisan rubric:secret widgets` to keep it apart:

```php title="config/rubric.php"
'widgets' => [
    'source' => ['driver' => 'disk', 'secret' => env('RUBRIC_WIDGETS_SECRET')],
    'trusted' => true,
],
```

That project then takes only requests signed with its own secret, and its secret reaches no other project. The global secret still signs for projects without one, and can be left out once every project has its own. In the package's CI the variable is still called `RUBRIC_WEBHOOK_SECRET`; set it to the project's own secret.

::: warning
On a `trusted` project the secret is as good as access to your server: anyone holding it can deliver Blade and PHP that the docs site runs. Give every trusted project its own secret, and only to CI you control.
:::

## Storage disk

`RUBRIC_DISK` names any filesystem disk in `config/filesystems.php`:

| Host | `RUBRIC_DISK` |
|---|---|
| Your own server, or one Forge server | `local` |
| Several Forge servers behind a load balancer | A bucket, such as `s3` |
| Laravel Cloud, whose filesystem resets on every deploy | The disk name of an object storage bucket attached to the app |

On a Forge site with zero-downtime deployments, check that `storage` is one of the site's shared paths before you use `local`. Otherwise each release has its own `storage` folder, and a deploy leaves the delivered docs behind.

On Laravel Cloud you choose the disk name when you create the bucket, and Cloud configures the disk. Install `league/flysystem-aws-s3-v3` in the app, and redeploy after you attach the bucket.

Each version is stored as one bundle file next to a `versions.json` that names its current revision. Bundles, manifests and rendered pages are kept in the cache store (`RUBRIC_CACHE_STORE`), so the disk is read once per revision, not on every request. Use a cache store that every server shares, such as Redis or the database, when there is more than one. Any store works, also one that limits the size of an entry, as memcached does: Rubric caches each file of a bundle on its own and splits anything larger than 256 KB into chunks, and a request reads only the files it needs. So does a store that keeps entries as text, as the database store and DynamoDB do: chunks end between characters, and files that aren't text are cached as base64.

## Size limits

A bundle is read into memory whole, so the docs site takes bundles up to 32 MiB once unpacked. The webhook answers larger uploads with `413` before checking their signature, stops unpacking a bundle as soon as it passes the limit, and never reads a larger bundle from the disk. Docs rarely come near it; if yours do, raise `RUBRIC_MAX_BUNDLE_SIZE` (in bytes) together with PHP's `memory_limit`, which needs about three times the bundle's size.

The web server and PHP limit uploads too, often lower than Rubric does. nginx takes 1 MB unless `client_max_body_size` says otherwise, and PHP takes 8 MB unless `post_max_size` does. Either one answers a larger bundle with `413`, and `rubric:publish` then names the settings to raise. PHP's `upload_max_filesize` doesn't limit bundles, but keep `post_max_size` larger than it. On a host whose limit you can't raise, [write into a bucket](#writing-into-a-bucket) instead.

## Writing into a bucket

Use this when the docs site's host refuses large uploads and you can't raise its limit. It does the same as an upload, but the package's CI needs credentials for the bucket. CI writes the bundle straight into the docs site's bucket and then asks the site to clear its cache for that version:

```bash
CACHE_STORE=array vendor/bin/testbench rubric:publish widgets --disk=s3 --url=https://docs.example.com/rubric/webhook
```

Keep `--url`: without it, the docs site serves its cached copy until its cache is cleared. `CACHE_STORE=array` is needed because the workbench's cache table doesn't exist in CI. The `s3` disk must be configured in the workbench with the bucket's credentials, and `rubric.storage.path` must match the docs site's.

## Versions on the docs site

A `disk` project serves the versions it receives, so its config needs no `versions` list. Add one only for options such as `'1.x' => ['status' => 'unmaintained']`.

A bundle published under one label, or a pulled ref, is one version. A bundle from a package that keeps [version folders](/open-source/rubric/docs/writing-docs/versions) holds them all, and replaces every version of the project (see [version folders on one branch](/open-source/rubric/docs/publishing/releases-and-versions#version-folders-on-one-branch)). A project receives its versions in one of these ways only: once it has received them one way, the docs site refuses them the other way. The docs site also refuses a bundle of one version or a pulled ref whose `docs.yaml` declares `versions`, instead of serving its folders as sections of one version. The config of a `disk` or `git` project can't declare version folders, because they come with the delivery.

## Live examples

Delivered docs run PHP only when the project sets `trusted`. A trusted project runs the examples of the version that matches its installed `package`; other versions show their snapshots. Without `package`, no version runs live, because the package's code isn't part of the docs site.

To let readers use the examples of the current version, install the package on the docs site and name it:

```php title="config/rubric.php"
'widgets' => [
    // ...
    'package' => 'acme/widgets',
    'trusted' => true,
],
```

## When docs change

Delivered docs go live without a deploy, so your app hears about it through an event. Rubric fires `Onelegdev\Rubric\Events\CachesCleared` whenever it forgets a project's cached docs:

- after the webhook stores a bundle;
- after a `clear` request, which `rubric:publish --disk` sends once the bundle is in the bucket;
- after `rubric:pull` fetched a new commit or removed a version, but not when every ref was unchanged;
- after `rubric:snapshot` and `rubric:clear`.

The event carries the `project` and the `version` label, or `null` when every version of the project changed. A changed version can also move what unversioned URLs and aliases such as `next` serve. `rubric:cache` doesn't fire it, because docs in your app change only with a deploy, which your app already knows about.

```php title="app/Providers/AppServiceProvider.php"
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Onelegdev\Rubric\Events\CachesCleared;

Event::listen(function (CachesCleared $event) {
    Log::info("Docs of {$event->project->title} changed.", ['version' => $event->version]);
});
```

The webhook fires the event before it answers, so give slow work, such as reindexing an external search service, to a queued listener (`ShouldQueue`). An exception in a listener fails the request with a 5xx, and the sender sends it again.

## How the webhook protects the site

The webhook listens at `POST /rubric/webhook` (`rubric.webhook.path`) once a secret is set. Every request must be signed with the secret, so it needs no session or CSRF token.

`rubric:publish` signs each request with the current time. The webhook refuses a signature that is more than five minutes off, and takes each one only once, so a captured upload can't be sent again to roll a version back. It answers a repeated signature with `409`, unless the first request failed on the server. The record lives in the cache store, so servers behind a load balancer need a shared one, such as Redis or the database. GitHub signs only the body of its push events, so they aren't deduplicated. Sending one again only queues a pull, which skips refs whose commit is already stored. For the same reason a GitHub signature reaches only GitHub's `push` and `ping` events: bundles, `clear` and `pull` need `rubric:publish`'s signature.

A sender whose requests the webhook refuses, unsigned, wrongly signed or too large, is slowed down by the `rubric-webhook` [rate limiter](/open-source/rubric/docs/reference/configuration#rate-limits): after ten in a minute it gets `429`. Requests signed with a secret never count.

Deliveries to one project take turns, because each rewrites the project's list of versions. One that waits more than 30 seconds for its turn gets `503` with `Retry-After`, and can be sent again as it was. `rubric:publish` does that by itself.
