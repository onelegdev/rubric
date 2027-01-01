<div
    x-data="{ theme: window.rubricTheme.get() }"
    x-on:storage.window="theme = window.rubricTheme.get()"
    role="group"
    aria-label="{{ __('rubric::rubric.theme.label') }}"
    data-rubric-theme
    class="ml-auto flex shrink-0 gap-0.5 rounded-lg border border-zinc-200 p-0.5 dark:border-zinc-800"
>
    @foreach (['light', 'dark', 'system'] as $theme)
        <button
            type="button"
            value="{{ $theme }}"
            x-on:click="window.rubricTheme.set('{{ $theme }}'); theme = '{{ $theme }}'"
            x-bind:aria-pressed="theme === '{{ $theme }}'"
            title="{{ __('rubric::rubric.theme.'.$theme) }}"
            aria-label="{{ __('rubric::rubric.theme.'.$theme) }}"
            class="flex size-7 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-950 aria-pressed:bg-zinc-100 aria-pressed:text-zinc-950 dark:text-zinc-400 dark:hover:text-white dark:aria-pressed:bg-zinc-800 dark:aria-pressed:text-white"
        >
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                @if ($theme === 'light')
                    <circle cx="8" cy="8" r="2.75" /><path d="M8 1.5v1M8 13.5v1M1.5 8h1M13.5 8h1M3.4 3.4l.7.7M11.9 11.9l.7.7M12.6 3.4l-.7.7M4.1 11.9l-.7.7" />
                @elseif ($theme === 'dark')
                    <path d="M13.5 9.5A6 6 0 0 1 6.5 2.5a6 6 0 1 0 7 7Z" />
                @else
                    <rect x="1.75" y="2.5" width="12.5" height="8.5" rx="1.25" /><path d="M5.5 13.75h5M8 11v2.75" />
                @endif
            </svg>
        </button>
    @endforeach
</div>
