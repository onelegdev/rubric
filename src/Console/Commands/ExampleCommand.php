<?php

declare(strict_types=1);

namespace Onelegdev\Rubric\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Onelegdev\Rubric\Projects\Project;
use Onelegdev\Rubric\Rubric;
use Onelegdev\Rubric\Sources\PathSource;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'rubric:example')]
final class ExampleCommand extends Command
{
    protected $signature = 'rubric:example
        {project=example : The project to write the example docs for, configured or not}';

    protected $description = 'Write example docs that show what Rubric can do, with and without versions';

    public function handle(Filesystem $files, Rubric $rubric): int
    {
        $handle = (string) $this->argument('project');

        if (preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $handle) !== 1) {
            $this->components->error("[{$handle}] can't be a project's handle here: use letters, digits, dashes and underscores.");

            return self::FAILURE;
        }

        // A package previews one docs folder, so it gets the versions alone:
        // the latest one holds every page of the other example.
        $package = defined('TESTBENCH_WORKING_PATH') ? constant('TESTBENCH_WORKING_PATH').'/docs' : null;

        try {
            $single = $package === null ? $this->destination($rubric, $handle, null) : null;
            $versions = $this->destination($rubric, $package === null ? $handle.'-versions' : $handle, $package);
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $destinations = array_values(array_filter([$single, $versions]));

        // The example is a whole site, so it never mixes with docs that exist.
        foreach ($destinations as $destination) {
            if ($files->isDirectory($destination['folder']) && $files->allFiles($destination['folder'], true) !== []) {
                $this->components->error("[{$destination['folder']}] already has files, and the example needs an empty folder.");

                return self::FAILURE;
            }
        }

        $stubs = dirname(__DIR__, 3).'/stubs';

        if ($single !== null) {
            $this->write($files, $stubs.'/example', $single['folder'], $single['prefix'], self::card('With versions', '/'.$versions['prefix'], 'The same docs in four versions, with a version menu.'));
        }

        $this->write($files, $stubs.'/versions', $versions['folder'], $versions['prefix']);
        $this->write($files, $stubs.'/example', $versions['folder'].'/2.x', $versions['prefix'], $single === null
            ? self::card('Versions', '/{prefix}/getting-started/versions', 'Four versions of these docs, with a version menu.')
            : self::card('Without versions', '/'.$single['prefix'], 'The same docs in one version, as most projects start.'));

        foreach ($destinations as $destination) {
            $this->components->info("Example docs are in [{$destination['folder']}].");
        }

        $configs = array_filter(array_column($destinations, 'config'));

        if ($configs !== []) {
            $this->line('  Add to <comment>projects</comment> in config/rubric.php:');
            $this->newLine();
            $this->line(implode(PHP_EOL, $configs));
            $this->newLine();
        }

        $this->line('  Then open <comment>/'.($single ?? $versions)['prefix'].'</comment> in your browser. Delete the example when you\'re done.');

        return self::SUCCESS;
    }

    /**
     * Where one of the examples goes, and the config its project still needs.
     *
     * @return array{folder: string, prefix: string, config: string|null}
     */
    private function destination(Rubric $rubric, string $handle, ?string $package): array
    {
        $project = $this->project($rubric, $handle, $package);

        return match (true) {
            $project !== null => ['folder' => self::folder($project), 'prefix' => $project->prefix, 'config' => null],
            $package !== null => ['folder' => $package, 'prefix' => 'docs', 'config' => null],
            default => ['folder' => resource_path('docs/'.$handle), 'prefix' => $handle, 'config' => self::config($handle)],
        };
    }

    /**
     * The configured project to write for. In a package's workbench that is
     * also the one that reads the package's docs/ folder, whatever its handle.
     */
    private function project(Rubric $rubric, string $handle, ?string $package): ?Project
    {
        $invalid = $rubric->invalidProjects()[$handle] ?? null;

        if ($invalid !== null) {
            throw $invalid;
        }

        $projects = $rubric->projects();

        return $projects[$handle] ?? ($package === null ? null : Arr::first(
            $projects,
            fn (Project $project): bool => $project->source instanceof PathSource && $project->source->root === (new PathSource($package))->root,
        ));
    }

    /**
     * The folder a configured project reads its pages from.
     */
    private static function folder(Project $project): string
    {
        if (! $project->source instanceof PathSource) {
            throw new InvalidArgumentException("The docs of Rubric project [{$project->handle}] are delivered to it. Name a project that reads a folder of this app, or a new one.");
        }

        if ($project->versions !== null) {
            throw new InvalidArgumentException("Rubric project [{$project->handle}] sets its versions in config/rubric.php, and the example brings its own. Name another project, or a new one.");
        }

        return $project->source->root;
    }

    /**
     * Copies a folder of stubs, with its links under the project's prefix.
     * The card on the home page leads to the other example.
     */
    private function write(Filesystem $files, string $stub, string $folder, string $prefix, string $card = ''): void
    {
        $source = new PathSource($stub);

        foreach ($source->files() as $path) {
            $files->ensureDirectoryExists(dirname($folder.'/'.$path));
            $files->put($folder.'/'.$path, str_replace(['{card}', '/{prefix}/'], [$card, $prefix === '' ? '/' : '/'.$prefix.'/'], $source->get($path)));
        }
    }

    private static function card(string $title, string $href, string $description): string
    {
        return "<x-rubric::link-card title=\"{$title}\" href=\"{$href}\" description=\"{$description}\" />";
    }

    private static function config(string $handle): string
    {
        $title = Str::headline($handle);

        return <<<PHP
                '{$handle}' => [
                    'title' => '{$title}',
                    'prefix' => '{$handle}',
                    'layout' => 'rubric::layouts.standalone',
                    'source' => ['driver' => 'path', 'path' => resource_path('docs/{$handle}')],
                ],
            PHP;
    }
}
