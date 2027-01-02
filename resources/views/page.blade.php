@if ($tabs !== [])
    <x-rubric::nav.tabs :tabs="$tabs" class="mx-auto w-full max-w-(--rubric-width,var(--breakpoint-2xl)) px-(--rubric-gutter,1rem) sm:px-(--rubric-gutter,1.5rem) lg:px-(--rubric-gutter,2rem)" />
@endif

<div
    data-rubric-project="{{ $project->handle }}"
    @if ($version) data-rubric-version="{{ $version->label }}" @endif
    class="mx-auto flex w-full max-w-(--rubric-width,var(--breakpoint-2xl)) items-start gap-10 px-(--rubric-gutter,1rem) sm:px-(--rubric-gutter,1.5rem) lg:px-(--rubric-gutter,2rem)"
>
    {{-- The navigation gets the height that search and versions leave; @persist wraps it in an element of its own. --}}
    <aside class="sticky top-(--rubric-offset,3.5rem) hidden max-h-[calc(100vh-var(--rubric-offset,3.5rem))] w-64 shrink-0 flex-col py-8 lg:flex [&>[x-persist]]:flex [&>[x-persist]]:min-h-0">
        <x-rubric::search-trigger class="mb-3 w-full shrink-0" />

        <x-rubric::version-switcher :versions="$versions" :current="$version" class="mb-6 shrink-0 pr-2" />

        @persist($persist)
            <x-rubric::sidebar :project="$project" :navigation="$sidebar" :url="$url" :current="$page->slug" class="min-w-0 flex-1 overflow-y-auto pr-2" />
        @endpersist
    </aside>

    <div class="min-w-0 flex-1 py-8 lg:py-10">
        <details class="mb-8 rounded-lg border border-zinc-200 px-4 py-3 lg:hidden dark:border-zinc-800">
            <summary class="cursor-pointer text-sm font-semibold text-zinc-950 dark:text-white">{{ __('rubric::rubric.menu') }}</summary>
            <x-rubric::version-switcher :versions="$versions" :current="$version" class="mt-4" />
            <x-rubric::sidebar :project="$project" :navigation="$sidebar" :url="$url" :current="$page->slug" class="mt-4" />
        </details>

        <div class="mb-6 flex items-center gap-3 lg:hidden">
            <x-rubric::search-trigger class="min-w-0 flex-1" />
            <x-rubric::page-actions :markdown="$markdown" class="ml-auto" />
        </div>

        <x-rubric::breadcrumbs :items="$breadcrumbs" class="mb-4" />

        @if ($status?->hasBanner())
            <x-rubric::banner :status="$status" :href="$banner" />
        @endif

        @if ($page->frontMatter->since)
            <x-rubric::since :version="$page->frontMatter->since" class="mb-4" />
        @endif

        {{-- Floated, so a heading from the Markdown sits beside it on wide screens. --}}
        <div class="float-right ml-6 hidden lg:block">
            <x-rubric::page-actions :markdown="$markdown" />
        </div>

        <article>
            <x-rubric::prose>
                @unless ($rendered->hasTitle)
                    <h1>{{ $page->title }}</h1>
                @endunless

                {!! $rendered->html !!}
            </x-rubric::prose>
        </article>

        <x-rubric::pager :previous="$previous" :next="$next" />
    </div>

    <aside class="sticky top-(--rubric-offset,3.5rem) hidden w-56 shrink-0 py-10 xl:block">
        <x-rubric::toc :headings="$rendered->headings" />
    </aside>
</div>

<livewire:rubric-search :project="$project->handle" :version="$version?->label" />

@if ($liveReload)
    <livewire:rubric-live-reload :project="$project->handle" :version="$version?->label" :url="request()->fullUrl()" />
@endif
