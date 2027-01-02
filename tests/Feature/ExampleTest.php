<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Onelegdev\Rubric\Content\Loader;
use Onelegdev\Rubric\Sources\PathSource;
use Symfony\Component\Process\Process;

/**
 * A project that reads an empty folder.
 *
 * @param  array<string, mixed>  $config
 * @return array<string, array<string, mixed>>
 */
function emptyProject(string $root, array $config = []): array
{
    return ['guide' => [
        'prefix' => 'guide',
        'layout' => 'rubric::layouts.standalone',
        'source' => ['driver' => 'path', 'path' => $root],
        ...$config,
    ]];
}

beforeEach(function () {
    // Other test processes share the skeleton's resources folder.
    $this->base = docsFolder([]);
});

it('writes example docs for a new project and prints its config', function () {
    $handle = 'example-'.bin2hex(random_bytes(6));
    $target = resource_path('docs/'.$handle);

    try {
        $this->artisan('rubric:example', ['project' => $handle])
            ->expectsOutputToContain("'prefix' => '{$handle}'")
            ->expectsOutputToContain("resource_path('docs/{$handle}')")
            ->expectsOutputToContain('/'.$handle)
            ->assertSuccessful();

        expect($target.'/index.md')->toBeFile()
            ->and(File::get($target.'/index.md'))->toContain("href=\"/{$handle}/getting-started/navigation\"");

        // The printed config is valid, and serves the docs.
        Artisan::call('rubric:example', ['project' => $handle.'-2']);
        preg_match("/^ *'example-.*?^ *\],$/ms", Artisan::output(), $match);

        $this->withProjects(eval('return ['.$match[0].'];'));
        $this->get('/'.$handle.'-2')->assertOk()->assertSee('These are example docs');
    } finally {
        File::deleteDirectory($target);
        File::deleteDirectory($target.'-2');
    }
});

it('writes docs that pass rubric:check under any prefix', function (string $prefix) {
    $this->withProjects(emptyProject($this->base, ['prefix' => $prefix]));

    $this->artisan('rubric:example', ['project' => 'guide'])
        ->doesntExpectOutputToContain('config/rubric.php')
        ->assertSuccessful();

    $this->artisan('rubric:check', ['project' => 'guide'])
        ->expectsOutputToContain('Checked 12 pages')
        ->assertSuccessful();

    foreach (File::allFiles($this->base) as $file) {
        expect($file->getContents())->not->toContain('{prefix}');
    }

    $base = $prefix === '' ? '' : '/'.$prefix;

    $this->get($base.'/live-code/examples')->assertOk()->assertSee('Clicked 0 times')->assertSee('Blade rendered this sentence');
    $this->get($base.'/live-code/playgrounds')->assertOk()->assertSee('data-rubric-controls', false);
    $this->get($base.'/start')->assertRedirect($base.'/getting-started/navigation');
})->with(['guide', 'docs/acme', '']);

it('leaves a folder with files alone', function () {
    File::put($this->base.'/index.md', '# Mine');
    $this->withProjects(emptyProject($this->base));

    $this->artisan('rubric:example', ['project' => 'guide'])
        ->expectsOutputToContain('already has files')
        ->assertFailed();

    expect(File::allFiles($this->base))->toHaveCount(1)
        ->and(File::get($this->base.'/index.md'))->toBe('# Mine');
});

it('refuses projects it cannot write for', function (string $handle, array $config, string $message) {
    config(['rubric.projects' => $config]);

    $this->artisan('rubric:example', ['project' => $handle])
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'a handle that is a path' => ['../guide', [], "can't be a project's handle"],
    'delivered docs' => ['guide', ['guide' => ['source' => ['driver' => 'disk']]], 'are delivered to it'],
    'version folders' => ['guide', ['guide' => ['source' => ['driver' => 'path', 'path' => '/nowhere'], 'versions' => ['1.x']]], 'keeps its versions in folders'],
    'invalid config' => ['guide', ['guide' => ['sorce' => []]], 'Unknown key [sorce]'],
]);

it('writes to the docs folder of a package in its workbench', function () {
    $run = function (): Process {
        $process = new Process([PHP_BINARY, dirname(__DIR__).'/Fixtures/package/example.php', $this->base]);
        $process->run();

        return $process;
    };

    $process = $run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput())
        ->and($process->getOutput())->toContain('open /docs in')->not->toContain('config/rubric.php')
        ->and(File::get($this->base.'/docs/index.md'))->toContain('href="/docs/getting-started/navigation"');

    // The folder is now the package's own project, and no longer empty.
    $process = $run();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('already has files');
});

it('links to pages that the package docs have', function () {
    $slugs = array_keys((new Loader)->load(new PathSource(dirname(__DIR__, 2).'/docs'))->pages);
    $links = [];

    foreach (File::allFiles(dirname(__DIR__, 2).'/stubs/example') as $file) {
        preg_match_all('~https://onelegdev\.com/open-source/rubric/docs/?([^)\s#"]*)~', $file->getContents(), $matches);
        $links = [...$links, ...$matches[1]];
    }

    expect($links)->not->toBeEmpty()
        ->and(array_values(array_diff($links, $slugs)))->toBe([]);
});

it('styles its examples with the standalone stylesheet', function () {
    $css = str_replace('\\', '', File::get(dirname(__DIR__, 2).'/public/rubric.css'));

    foreach (File::glob(dirname(__DIR__, 2).'/stubs/example/examples/*.blade.php') as $file) {
        preg_match_all('/class="([^"]+)"/', File::get($file), $matches);

        foreach (explode(' ', implode(' ', $matches[1])) as $class) {
            expect($css)->toContain('.'.$class);
        }
    }
});
