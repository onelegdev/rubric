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

    protected $description = 'Write example docs that show what Rubric can do';

    public function handle(Filesystem $files, Rubric $rubric): int
    {
        $handle = (string) $this->argument('project');
        $package = defined('TESTBENCH_WORKING_PATH') ? constant('TESTBENCH_WORKING_PATH').'/docs' : null;

        if (preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $handle) !== 1) {
            $this->components->error("[{$handle}] can't be a project's handle here: use letters, digits, dashes and underscores.");

            return self::FAILURE;
        }

        try {
            $project = $this->project($rubric, $handle, $package);
            $target = match (true) {
                $project !== null => self::folder($rubric, $project),
                $package !== null => $package,
                default => resource_path('docs/'.$handle),
            };
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        // The example is a whole site, so it never mixes with docs that exist.
        if ($files->isDirectory($target) && $files->allFiles($target, true) !== []) {
            $this->components->error("[{$target}] already has files, and the example needs an empty folder.");

            return self::FAILURE;
        }

        $prefix = $project !== null ? $project->prefix : ($package !== null ? 'docs' : $handle);
        $written = $this->write($files, $target, $prefix);

        $this->components->info("Example docs are in [{$target}]: {$written} files written.");

        if ($project === null && $package === null) {
            $this->line('  Add the project under <comment>projects</comment> in config/rubric.php:');
            $this->newLine();
            $this->line(self::config($handle));
            $this->newLine();
        }

        $this->line('  Then open <comment>/'.$prefix.'</comment> in your browser. Delete the folder when you\'re done.');

        return self::SUCCESS;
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
    private static function folder(Rubric $rubric, Project $project): string
    {
        if (! $project->source instanceof PathSource) {
            throw new InvalidArgumentException("The docs of Rubric project [{$project->handle}] are delivered to it. Name a project that reads a folder of this app, or a new one.");
        }

        if ($rubric->versions($project)->isVersioned()) {
            throw new InvalidArgumentException("Rubric project [{$project->handle}] keeps its versions in folders, and the example has one version. Name another project, or a new one.");
        }

        return $project->source->root;
    }

    /**
     * Copies the example, with its links under the project's prefix.
     */
    private function write(Filesystem $files, string $target, string $prefix): int
    {
        $source = new PathSource(dirname(__DIR__, 3).'/stubs/example');
        $paths = $source->files();

        foreach ($paths as $path) {
            $files->ensureDirectoryExists(dirname($target.'/'.$path));
            $files->put($target.'/'.$path, str_replace('/{prefix}/', Str::start($prefix === '' ? '' : $prefix.'/', '/'), $source->get($path)));
        }

        return count($paths);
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
