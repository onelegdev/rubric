<?php

declare(strict_types=1);

/*
 * Prints Rubric's routes by name in the workbench of this package, which has
 * docs but configures no projects. The constant can be defined only once, and
 * the test suite must run without it, so this is a script of its own.
 */

use Illuminate\Support\Facades\Route;
use Livewire\LivewireServiceProvider;
use Onelegdev\Rubric\RubricServiceProvider;
use Orchestra\Testbench\Foundation\Application;

define('TESTBENCH_WORKING_PATH', __DIR__);

require dirname(__DIR__, 3).'/vendor/autoload.php';

Application::create(options: ['extra' => [
    'providers' => [LivewireServiceProvider::class, RubricServiceProvider::class],
    'dont-discover' => ['*'],
]]);

echo json_encode(collect(Route::getRoutes()->getRoutesByName())->map->uri());
