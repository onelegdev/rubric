<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Onelegdev\Rubric\Content\Navigation;
use Onelegdev\Rubric\Content\NavigationGroup;
use Onelegdev\Rubric\Content\NavigationItem;
use Onelegdev\Rubric\Content\NavigationTab;
use Onelegdev\Rubric\Kits\FileTree;
use Onelegdev\Rubric\Markdown\Renderer;
use Onelegdev\Rubric\Tests\TestCase;

it('starts the breadcrumbs with the project', function () {
    $this->withProjects(['widgets' => [
        'title' => 'Widgets',
        'source' => ['driver' => 'path', 'path' => TestCase::fixture('widgets')],
        'versions' => 'folders',
    ]]);

    $breadcrumbs = function (string $url): string {
        preg_match('#<nav[^>]*data-rubric-breadcrumbs.*?</nav>#s', $this->get($url)->assertOk()->getContent(), $match);

        return $match[0] ?? '';
    };

    expect($breadcrumbs('/docs/widgets/getting-started/installation'))
        ->toMatch('#<a href="[^"]*/docs/widgets"[^>]*>Widgets</a>.*<span>Getting started</span>.*<span aria-current="page"[^>]*>Installation</span>#s')
        ->and($breadcrumbs('/docs/widgets/1.3.x/getting-started/installation'))
        ->toMatch('#<a href="[^"]*/docs/widgets/1\.3\.x"[^>]*>Widgets</a>#')
        ->and($breadcrumbs('/docs/widgets'))
        ->toMatch('#<span aria-current="page"[^>]*>Widgets</span>#')
        ->not->toContain('<a ');
});

it('shows the project above a page outside any group', function () {
    $path = sys_get_temp_dir().'/rubric-breadcrumbs-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($path);
    File::put($path.'/index.md', '# Welcome');
    File::put($path.'/changelog.md', '# Changelog');

    try {
        $this->withProjects(['widgets' => ['title' => 'Widgets', 'source' => ['driver' => 'path', 'path' => $path]]]);

        expect($this->get('/docs/widgets/changelog')->assertOk()->getContent())
            ->toMatch('#data-rubric-breadcrumbs.*<a href="[^"]*/docs/widgets"[^>]*>Widgets</a>.*<span aria-current="page"[^>]*>Changelog</span>#s');
    } finally {
        File::deleteDirectory($path);
    }
});

it('traces a page through its tab and groups', function () {
    $navigation = new Navigation([], [
        new NavigationTab('Guide', [
            new NavigationItem('Home', ''),
            new NavigationGroup('Forms', [
                new NavigationGroup('Inputs', [new NavigationItem('Text', 'forms/inputs/text')], index: new NavigationItem('Inputs', 'forms/inputs')),
            ]),
        ]),
    ]);

    expect($navigation->trail('forms/inputs/text'))->toBe([
        ['label' => 'Guide', 'slug' => ''],
        ['label' => 'Forms', 'slug' => null],
        ['label' => 'Inputs', 'slug' => 'forms/inputs'],
    ])
        // A group's index page is the group itself.
        ->and($navigation->trail('forms/inputs'))->toBe([['label' => 'Guide', 'slug' => ''], ['label' => 'Forms', 'slug' => null]])
        ->and((new Navigation([], [new NavigationItem('Home', '')]))->trail(''))->toBe([]);
});

it('renders tabs with Markdown in their panels', function () {
    $html = app(Renderer::class)->render(<<<'MD'
    <x-rubric::tabs>
    <x-rubric::tab label="Composer">

    Run **composer**.

    </x-rubric::tab>
    <x-rubric::tab label="Manual">

    Copy the files.

    </x-rubric::tab>
    </x-rubric::tabs>
    MD)->html;

    expect($html)
        ->toMatch('#role="tab"[^>]*aria-selected="true"[^>]*>Composer</button>#s')
        ->toMatch('#role="tab"[^>]*aria-selected="false"[^>]*>Manual</button>#s')
        ->toContain('data-rubric-tab="Composer"', 'x-show="active === 0"', 'data-rubric-tab="Manual"', 'x-show="active === 1"', '<strong>composer</strong>')
        ->and(substr_count($html, 'x-cloak'))->toBe(1);
});

it('keeps the panels of nested tabs apart', function () {
    $html = Blade::render(<<<'BLADE'
    <x-rubric::tabs>
        <x-rubric::tab label="Outer A">
            <x-rubric::tabs>
                <x-rubric::tab label="Inner 1">one</x-rubric::tab>
                <x-rubric::tab label="Inner 2">two</x-rubric::tab>
            </x-rubric::tabs>
        </x-rubric::tab>
        <x-rubric::tab label="Outer B">b</x-rubric::tab>
    </x-rubric::tabs>
    BLADE);

    preg_match_all('#role="tablist".*?</div>#s', $html, $lists);

    expect($lists[0])->toHaveCount(2)
        ->and($lists[0][0])->toContain('Outer A', 'Outer B')->not->toContain('Inner')
        ->and($lists[0][1])->toContain('Inner 1', 'Inner 2')->not->toContain('Outer');
});

it('syncs the reader’s choice across code groups', function () {
    $html = app(Renderer::class)->render(<<<'MD'
    <x-rubric::code-group>
    <x-rubric::tab label="npm">

    ```bash
    npm install
    ```

    </x-rubric::tab>
    <x-rubric::tab label="pnpm">

    ```bash
    pnpm install
    ```

    </x-rubric::tab>
    </x-rubric::code-group>
    MD)->html;

    expect($html)->toContain('data-rubric-code-group', 'data-sync="code-group"', 'x-on:rubric-tabs.window', '>npm</button>', '>pnpm</button>', 'data-language="bash"');
});

it('reads a file tree from a nested list', function () {
    $html = app(Renderer::class)->render(<<<'MD'
    <x-rubric::file-tree>

    - docs/
      - **index.md** the home page
      - 01-guides
        - install.md
    - README.md

    </x-rubric::file-tree>
    MD)->html;

    expect(FileTree::parse("<ul>\n<li>docs/\n<ul>\n<li><strong>index.md</strong> the home page</li>\n<li>01-guides\n<ul><li>install.md</li></ul></li>\n</ul>\n</li>\n<li>README.md</li>\n</ul>"))->toBe([
        ['name' => 'docs', 'directory' => true, 'comment' => '', 'highlighted' => false, 'children' => [
            ['name' => 'index.md', 'directory' => false, 'comment' => 'the home page', 'highlighted' => true, 'children' => []],
            ['name' => '01-guides', 'directory' => true, 'comment' => '', 'highlighted' => false, 'children' => [
                ['name' => 'install.md', 'directory' => false, 'comment' => '', 'highlighted' => false, 'children' => []],
            ]],
        ]],
        ['name' => 'README.md', 'directory' => false, 'comment' => '', 'highlighted' => false, 'children' => []],
    ])
        ->and(FileTree::parse('<p>No list</p>'))->toBe([])
        ->and($html)->toContain('data-rubric-file-tree', '<li data-directory>', '<li data-highlighted>', 'the home page')
        ->not->toContain('<strong>index.md</strong>');
});

it('numbers the steps of an ordered list', function () {
    $html = app(Renderer::class)->render("<x-rubric::steps>\n\n1. Install\n2. Configure\n\n</x-rubric::steps>")->html;

    expect($html)->toContain('data-rubric-steps')->toMatch('#<ol>\s*<li>Install</li>#');
});
