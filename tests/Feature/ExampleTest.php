<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Onelegdev\Rubric\Content\Loader;
use Onelegdev\Rubric\Rubric;
use Onelegdev\Rubric\Sources\PathSource;
use Onelegdev\Rubric\Versions\Version;
use Symfony\Component\Process\Process;

/**
 * The two projects the example is written for, each reading an empty folder.
 *
 * @return array<string, array<string, mixed>>
 */
function emptyProjects(string $root, string $prefix = 'guide'): array
{
    $project = fn (string $folder, string $prefix): array => [
        'prefix' => $prefix,
        'layout' => 'rubric::layouts.standalone',
        'source' => ['driver' => 'path', 'path' => $root.'/'.$folder],
    ];

    return [
        'guide' => $project('single', $prefix),
        'guide-versions' => $project('versions', trim($prefix.'/versions', '/')),
    ];
}

beforeEach(function () {
    // Other test processes share the skeleton's resources folder.
    $this->base = docsFolder([]);
});

it('writes both examples for a new project and prints config that serves them', function () {
    $handle = 'example-'.bin2hex(random_bytes(6));

    try {
        expect(Artisan::call('rubric:example', ['project' => $handle]))->toBe(0);

        // The console ends its lines with \r\n on Windows.
        $output = str_replace("\r\n", "\n", Artisan::output());
        preg_match_all("/^ *'example-.*?^ *\],$/ms", $output, $matches);

        expect($matches[0])->toHaveCount(2)
            ->and($output)->toContain("open /{$handle} in");

        $this->withProjects(eval('return ['.implode($matches[0]).'];'));

        // The home pages lead to each other.
        $this->get('/'.$handle)->assertOk()->assertSee("href=\"/{$handle}-versions\"", false);
        $this->get("/{$handle}-versions")->assertOk()->assertSee("href=\"/{$handle}\"", false);
    } finally {
        File::deleteDirectory(resource_path('docs/'.$handle));
        File::deleteDirectory(resource_path("docs/{$handle}-versions"));
    }
});

it('writes docs that pass rubric:check under any prefix', function (string $prefix) {
    $this->withProjects(emptyProjects($this->base, $prefix));

    $this->artisan('rubric:example', ['project' => 'guide'])
        ->doesntExpectOutputToContain('config/rubric.php')
        ->assertSuccessful();

    // The next command runs in a process of its own, and reads the versions again.
    $this->app->forgetScopedInstances();

    // No warning either: the older version brings its snapshots.
    $this->artisan('rubric:check')
        ->doesntExpectOutputToContain('no snapshots')
        ->expectsOutputToContain('Checked 31 pages in 2 projects')
        ->assertSuccessful();

    foreach (File::allFiles($this->base, true) as $file) {
        expect($file->getContents())->not->toContain('{prefix}')->not->toContain('{card}');
    }

    $base = $prefix === '' ? '' : '/'.$prefix;

    $this->get($base.'/live-code/examples')->assertOk()->assertSee('Clicked 0 times')->assertSee('Blade rendered this sentence');
    $this->get($base.'/live-code/playgrounds')->assertOk()->assertSee('data-rubric-controls', false);
    $this->get($base.'/start')->assertRedirect($base.'/getting-started/navigation');
})->with(['guide', 'docs/acme', '']);

it('shows a version in each role', function () {
    $this->withProjects(emptyProjects($this->base));
    $this->artisan('rubric:example', ['project' => 'guide'])->assertSuccessful();
    $this->app->forgetScopedInstances();

    $versions = app(Rubric::class)->versions('guide-versions');

    expect(array_map(fn (Version $version): string => $versions->status($version)->value, $versions->all()))
        ->toBe(['next', 'latest', 'maintained', 'unmaintained']);

    $this->get('/guide/versions/live-code/examples')->assertOk()->assertSee('Clicked 0 times');
    $this->get('/guide/versions/1.x/live-code/examples')->assertOk()->assertSee('Static preview')->assertSee('in 1.x.');
    $this->get('/guide/versions/1.x')->assertOk()->assertSee('href="/guide/versions/1.x/getting-started/versions"', false);
    $this->get('/guide/versions/beta')->assertRedirect();

    // The snapshot is what rubric:snapshot writes for its example.
    $snapshot = $this->base.'/versions/1.x/.snapshots/greeting.html';
    $shipped = File::get($snapshot);
    $this->artisan('rubric:snapshot', ['project' => 'guide-versions', 'version' => '1.x'])->assertSuccessful();

    expect(File::get($snapshot))->toBe($shipped);
});

it('leaves folders with files alone', function (string $folder) {
    File::ensureDirectoryExists($this->base.'/'.$folder);
    File::put($this->base.'/'.$folder.'/index.md', '# Mine');
    $this->withProjects(emptyProjects($this->base));

    $this->artisan('rubric:example', ['project' => 'guide'])
        ->expectsOutputToContain('already has files')
        ->assertFailed();

    expect(File::allFiles($this->base))->toHaveCount(1)
        ->and(File::get($this->base.'/'.$folder.'/index.md'))->toBe('# Mine');
})->with(['single', 'versions']);

it('refuses projects it cannot write for', function (string $handle, array $config, string $message) {
    config(['rubric.projects' => $config]);

    $this->artisan('rubric:example', ['project' => $handle])
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'a handle that is a path' => ['../guide', [], "can't be a project's handle"],
    'delivered docs' => ['guide', ['guide' => ['source' => ['driver' => 'disk']]], 'are delivered to it'],
    'version folders' => ['guide', ['guide' => ['source' => ['driver' => 'path', 'path' => '/nowhere'], 'versions' => ['1.x']]], 'sets its versions in config'],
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
        ->and(File::get($this->base.'/docs/2.x/index.md'))->toContain('href="/docs/getting-started/navigation"')->toContain('href="/docs/getting-started/versions"')
        ->and($this->base.'/docs/docs.yaml')->toBeFile();

    // The folder is now the package's own project, and no longer empty.
    $process = $run();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('already has files');
});

it('links to pages that the package docs have', function () {
    $slugs = array_keys((new Loader)->load(new PathSource(dirname(__DIR__, 2).'/docs'))->pages);
    $links = [];

    foreach (File::allFiles(dirname(__DIR__, 2).'/stubs') as $file) {
        preg_match_all('~https://onelegdev\.com/open-source/rubric/docs/?([^)\s#"]*)~', $file->getContents(), $matches);
        $links = [...$links, ...$matches[1]];
    }

    expect($links)->not->toBeEmpty()
        ->and(array_values(array_diff($links, $slugs)))->toBe([]);
});

it('styles its examples with the standalone stylesheet', function () {
    $css = str_replace('\\', '', File::get(dirname(__DIR__, 2).'/public/rubric.css'));

    foreach (File::glob(dirname(__DIR__, 2).'/stubs/{example,versions/*}/examples/*.blade.php', GLOB_BRACE) as $file) {
        preg_match_all('/class="([^"]+)"/', File::get($file), $matches);

        foreach (explode(' ', implode(' ', $matches[1])) as $class) {
            expect($css)->toContain('.'.$class);
        }
    }
});
