<?php

declare(strict_types=1);

use Onelegdev\Rubric\Content\Loader;
use Onelegdev\Rubric\Sources\PathSource;
use Symfony\Component\Process\Process;

/*
 * This repository's docs/ render at /open-source/rubric/docs under `composer serve`, as on the
 * docs site. The workbench runs in its own process, which is slow, but nothing
 * else covers that path.
 */

function docsPath(): string
{
    return dirname(__DIR__, 2).'/docs';
}

it('renders every page of the package docs', function () {
    $this->withProjects(['rubric' => ['prefix' => 'open-source/rubric/docs', 'source' => ['driver' => 'path', 'path' => docsPath()]]]);

    $slugs = array_keys((new Loader)->load(new PathSource(docsPath()))->pages);

    expect($slugs)->toContain('', 'getting-started/install-in-an-app', 'writing-docs/markdown');

    foreach ($slugs as $slug) {
        $this->get('/open-source/rubric/docs/'.$slug)->assertOk();
    }
});

it('serves the package docs in the workbench at the docs site\'s URL', function () {
    $process = new Process([PHP_BINARY, 'vendor/bin/testbench', 'route:list', '--name=rubric.', '--json'], dirname(__DIR__, 2));
    $process->mustRun();

    $routes = collect(json_decode($process->getOutput(), true))->pluck('uri', 'name');

    expect($routes->get('rubric.rubric.page'))->toBe('open-source/rubric/docs/{path?}');
});

it('registers the docs of a package without config at /docs', function () {
    $process = new Process([PHP_BINARY, dirname(__DIR__).'/Fixtures/package/routes.php']);
    $process->mustRun();

    expect(json_decode($process->getOutput(), true))->toMatchArray(['rubric.gizmos.page' => 'docs/{path?}']);
});
