<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Previews the package's docs at the URL the docs site serves them at, so
     * links between pages work in both.
     */
    public function register(): void
    {
        config(['rubric.projects' => [
            'rubric' => [
                'title' => 'Rubric',
                'prefix' => 'open-source/rubric/docs',
                'layout' => 'rubric::layouts.standalone',
                'source' => ['driver' => 'path', 'path' => dirname(__DIR__, 3).'/docs'],
            ],
        ]]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
