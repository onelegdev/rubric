---
description: Let a docs site fetch docs from a git repository, without changes to the package.
---

# Pull from git

A [docs site](/open-source/rubric/docs/publishing/overview#what-a-docs-site-is) can fetch docs from a git repository by itself. Use this when you can't add a workflow to the package; otherwise we recommend [publishing from its CI](/open-source/rubric/docs/publishing/from-a-package).

Pulled docs never run anywhere before they reach the site, so their examples show as source, or as the snapshots committed with [`rubric:snapshot`](/open-source/rubric/docs/reference/commands#rubricsnapshot).

## Add the project

A `git` project maps each version to a branch or tag:

```php title="config/rubric.php"
'gadgets' => [
    'title' => 'Gadgets',
    'source' => [
        'driver' => 'git',
        'url' => 'https://github.com/acme/gadgets.git',
        'path' => 'docs',
    ],
    'versions' => [
        '2.x' => ['ref' => 'main'],
        '1.x' => ['ref' => '1.x', 'status' => 'maintained'],
    ],
],
```

A ref that is a branch shows what is on that branch, released or not. To show only what is released, name a tag, such as `'ref' => 'v2.1.0'`, and change it with each release.

Add `'trusted' => true` if you control the repository. Without it, components, snapshots and raw HTML [don't show](/open-source/rubric/docs/reference/configuration#trust).

## Fetch the docs

```bash
php artisan rubric:pull
```

It shallow-clones each ref and keeps only its docs folder. A ref whose commit hasn't moved is skipped without cloning, and versions taken out of the config stop being served. `--ref=main` pulls only the versions on one ref, and naming a project pulls only that one.

## Keep them up to date

We recommend GitHub's webhook, which pulls as soon as someone pushes. It needs `RUBRIC_WEBHOOK_SECRET` or the project's own secret, and a running queue worker: add a webhook with the payload URL `https://docs.example.com/rubric/webhook`, content type `application/json`, the same secret and the push event. A push to a configured ref queues a pull on your queue worker.

Without a queue worker, or with another git host, run `rubric:pull` from the scheduler or a deploy script instead. Changes then show up at the next run:

```php title="routes/console.php"
use Illuminate\Support\Facades\Schedule;

Schedule::command('rubric:pull')->everyFifteenMinutes();
```

Queued pulls run on the app's default connection and queue unless `queue.connection` (`RUBRIC_QUEUE_CONNECTION`) or `queue.queue` (`RUBRIC_QUEUE`) names others. Left unset, Rubric picks neither, so on Laravel 13 a route set with `Queue::route()` still applies. A pull may run for up to ten minutes, longer than the 90-second `retry_after` of Laravel's default connections, so give it a connection whose `retry_after` is above 600 seconds, or a slow pull is handed to a second worker, which waits for the first and then pulls again. A pull that fails, for example because the git host is down, is tried twice more, after 30 seconds and after two minutes.

For a private repository, give the server read access with an SSH key or a token in the URL, read from the environment. Rubric hides credentials in URLs when it reports errors.
