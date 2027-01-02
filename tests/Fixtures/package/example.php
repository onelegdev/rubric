<?php

declare(strict_types=1);

/*
 * Runs rubric:example in the workbench of the package in the folder given as
 * the first argument. Like routes.php, a script of its own because of the
 * constant.
 */

use Illuminate\Contracts\Console\Kernel;
use Livewire\LivewireServiceProvider;
use Onelegdev\Rubric\RubricServiceProvider;
use Orchestra\Testbench\Foundation\Application;

define('TESTBENCH_WORKING_PATH', $argv[1]);

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = Application::create(options: ['extra' => [
    'providers' => [LivewireServiceProvider::class, RubricServiceProvider::class],
    'dont-discover' => ['*'],
]]);

$kernel = $app->make(Kernel::class);
$status = $kernel->call('rubric:example');

echo $kernel->output();

exit($status);
