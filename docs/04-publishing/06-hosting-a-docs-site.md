---
description: What to set on Laravel Cloud, Laravel Forge, your own server or several servers.
---

# Hosting a docs site

A [docs site](/open-source/rubric/docs/publishing/overview#what-a-docs-site-is) runs wherever Laravel does. What differs between hosts is where delivered docs are kept and who sets the limits. The package's CI works the same way for all of them.

If your docs live in the app that shows them, you don't need this page: follow [from an app](/open-source/rubric/docs/publishing/from-an-app).

## Choose your host

<x-rubric::tabs>
<x-rubric::tab label="Laravel Cloud">

Cloud's filesystem resets on every deploy and isn't shared between replicas, so delivered docs need a bucket.

| What | Set it to |
|---|---|
| Disk | Attach an [object storage bucket](https://laravel.com/cloud/docs/resources/object-storage) and set `RUBRIC_DISK` to the disk name you gave it. Cloud configures the disk |
| Package | `composer require league/flysystem-aws-s3-v3` in the docs site |
| Secret | Run `php artisan rubric:secret --show` on your computer and add the value to the environment's variables |
| Cache store | A database or Redis, never `file` |
| Build command | `php artisan optimize --except=rubric` |
| Deploy command | `php artisan rubric:cache`, after `php artisan migrate --force` |
| Upload limit | Nothing to change. Cloud accepts more than Rubric's own limit of 32 MiB |
| Pulling from git | Turn on the scheduler, or add a queue for GitHub's webhook |

Redeploy after you attach the bucket or change a variable.

Rubric has a command of its own here because Cloud wants `optimize` in the build, while Rubric writes to the cache store, which may need a table that your migrations create later.

</x-rubric::tab>
<x-rubric::tab label="Laravel Forge">

One Forge server keeps its files, so the docs can stay on its disk. For several servers, see the last tab.

| What | Set it to |
|---|---|
| Disk | `RUBRIC_DISK=local` |
| Shared paths | With zero-downtime deployments, check that `storage` is one of the site's [shared paths](https://laravel.com/forge/docs/sites/deployments). Otherwise a deploy leaves the delivered docs behind |
| Secret | Add it to the site's environment in Forge |
| Cache store | Any |
| Deploy script | `php artisan optimize` |
| Upload limit | Raise nginx's `client_max_body_size`, and PHP's max file upload size in the server's [PHP settings](https://laravel.com/forge/docs/servers/php), if your docs need it |
| Pulling from git | A scheduled job for `php artisan schedule:run`, or a queue worker for GitHub's webhook |

</x-rubric::tab>
<x-rubric::tab label="Your own server">

The docs can stay on the server's disk. You set up the web server, PHP and cron yourself.

| What | Set it to |
|---|---|
| Disk | `RUBRIC_DISK=local` |
| Shared folders | If each release gets a new folder, as with Deployer or Envoy, share `storage` between releases |
| Secret | Run `php artisan rubric:secret widgets` on the server, which adds it to `.env` |
| Cache store | Any |
| Deploy script | `php artisan optimize` |
| Upload limit | Raise nginx's `client_max_body_size` (1 MB by default) and PHP's `post_max_size` (8 MB by default), if your docs need it |
| Pulling from git | Install `git`, and add cron for `php artisan schedule:run` or a queue worker for GitHub's webhook |

</x-rubric::tab>
<x-rubric::tab label="Several servers">

Behind a load balancer, a delivery reaches one server, and the others must see it too. This applies to any host.

| What | Set it to |
|---|---|
| Disk | A bucket that every server reads, such as `RUBRIC_DISK=s3`, with `league/flysystem-aws-s3-v3` installed |
| Secret | The same on every server |
| Cache store | One that every server shares, such as Redis or the database |
| Deploy script | `php artisan optimize` on every server |
| Upload limit | Raise it on every server, and in the load balancer if it has one |
| Pulling from git | Run it on one server, for example with `->onOneServer()` on the scheduled command |

</x-rubric::tab>
</x-rubric::tabs>

## Other hosts

Two questions tell you which tab to follow:

- **Do files survive a deploy, and do all servers share them?** If not, as in most containers, use a bucket and a shared cache store, as in the tab for several servers.
- **Can you raise the upload limit?** If not, and your docs don't fit, let CI [write into the bucket](/open-source/rubric/docs/publishing/running-a-docs-site#writing-into-a-bucket) instead.

## Check that it works

1. Run `php artisan about --only=rubric` on the host. It shows the disk, the cache store and whether the webhook is on.
2. [Publish the docs](/open-source/rubric/docs/publishing/from-a-package) from a package and open them.
3. Deploy the docs site again. If the docs are gone, they are on a disk that doesn't survive a deploy.

[Running a docs site](/open-source/rubric/docs/publishing/running-a-docs-site) explains how storage, limits and secrets work, and [pull from git](/open-source/rubric/docs/publishing/pull-from-git#keep-them-up-to-date) covers the queue.
