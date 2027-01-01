@props(['title' => null, 'language' => null])

<figure
    x-data="{
        copied: false,
        async copy() {
            const code = this.$refs.code.querySelector('pre') ?? this.$refs.code

            try {
                await navigator.clipboard.writeText(code.textContent.trimEnd())

                this.copied = true
                setTimeout(() => this.copied = false, 2000)
            } catch {
                // Without clipboard access, such as over plain HTTP, select the code instead.
                window.getSelection().selectAllChildren(code)
            }
        },
    }"
    @if ($language) data-language="{{ $language }}" @endif
    {{ $attributes->class('relative my-6 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800') }}
>
    @if ($title)
        <figcaption class="border-b border-zinc-200 bg-zinc-50 py-2 pr-12 pl-4 font-mono text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">{{ $title }}</figcaption>
    @endif

    <div x-ref="code" class="text-[0.8125rem] leading-6 [&_code]:grid [&_code]:w-max [&_code]:min-w-full [&_pre]:m-0 [&_pre]:overflow-x-auto [&_pre]:py-4 [&_.line]:px-4 [&_.line.highlight]:bg-amber-300/15 [&_.line.highlight]:shadow-[inset_3px_0_0_var(--color-amber-400)] dark:[&_.phiki]:bg-(--phiki-dark-background-color)! dark:[&_.phiki]:text-(--phiki-dark-color)! dark:[&_.phiki_.token]:text-(--phiki-dark-color)!">
        {{ $slot }}
    </div>

    <button
        type="button"
        data-rubric-copy-code
        x-on:click="copy()"
        aria-label="{{ __('rubric::rubric.code.copy') }}"
        x-bind:aria-label="copied ? @js(__('rubric::rubric.code.copied')) : @js(__('rubric::rubric.code.copy'))"
        @class([
            'absolute right-2 flex size-7 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white',
            'top-0.5' => $title,
            'top-3.5 bg-white dark:bg-zinc-900' => ! $title,
        ])
    >
        <svg x-show="! copied" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="5" y="5" width="8.5" height="8.5" rx="1.5" /><path d="M11 5V3.5A1.5 1.5 0 0 0 9.5 2h-6A1.5 1.5 0 0 0 2 3.5v6A1.5 1.5 0 0 0 3.5 11H5" /></svg>
        <svg x-show="copied" x-cloak class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m3 8.5 3.5 3.5L13 4.5" /></svg>
    </button>
</figure>
