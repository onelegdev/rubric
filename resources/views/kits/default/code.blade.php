@props(['title' => null, 'language' => null])

{{-- Phiki marks the lines a fence highlights, such as {2-4}. --}}
@php $highlighted = str_contains((string) $slot, 'class="line highlight"'); @endphp

<figure
    x-data="{
        copied: null,
        timer: null,
        async copy(what) {
            const code = this.$refs.code.querySelector('pre') ?? this.$refs.code
            const parts = what === 'lines' ? [...code.querySelectorAll('.line.highlight')] : [code]

            try {
                await navigator.clipboard.writeText(parts.map((part) => part.textContent).join('').trimEnd())

                this.copied = what
                clearTimeout(this.timer)
                this.timer = setTimeout(() => this.copied = null, 2000)
            } catch {
                // Without clipboard access, such as over plain HTTP, select the code instead.
                window.getSelection().setBaseAndExtent(parts[0], 0, parts.at(-1), parts.at(-1).childNodes.length)
            }
        },
    }"
    @if ($language) data-language="{{ $language }}" @endif
    {{ $attributes->class('relative my-6 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800') }}
>
    @if ($title)
        <figcaption class="border-b border-zinc-200 bg-zinc-50 py-2 pr-20 pl-4 font-mono text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">{{ $title }}</figcaption>
    @endif

    <div x-ref="code" class="text-[0.8125rem] leading-6 [&_code]:grid [&_code]:w-max [&_code]:min-w-full [&_pre]:m-0 [&_pre]:overflow-x-auto [&_pre]:py-4 [&_.line]:px-4 [&_.line.highlight]:bg-zinc-500/10 [&_.line.highlight]:shadow-[inset_3px_0_0_var(--color-zinc-400)] dark:[&_.line.highlight]:bg-zinc-400/20 dark:[&_.phiki]:bg-(--phiki-dark-background-color)! dark:[&_.phiki]:text-(--phiki-dark-color)! dark:[&_.phiki_.token]:text-(--phiki-dark-color)!">
        {{ $slot }}
    </div>

    <div @class([
        'absolute right-2 flex rounded-md',
        'top-0.5' => $title,
        'top-3.5 bg-white dark:bg-zinc-900' => ! $title,
    ])>
        @foreach ($highlighted ? ['lines', 'all'] : ['all'] as $what)
            @php $label = __($what === 'lines' ? 'rubric::rubric.code.copy_lines' : 'rubric::rubric.code.copy'); @endphp

            <button
                type="button"
                data-rubric-copy-code="{{ $what }}"
                x-on:click="copy('{{ $what }}')"
                title="{{ $label }}"
                aria-label="{{ $label }}"
                x-bind:aria-label="copied === '{{ $what }}' ? @js(__('rubric::rubric.code.copied')) : @js($label)"
                class="flex size-7 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white"
            >
                <svg x-show="copied !== '{{ $what }}'" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    @if ($what === 'lines')
                        <path d="M2 2.5h12M2 13.5h12" /><rect x="2" y="5.5" width="12" height="5" rx="1" fill="currentColor" />
                    @else
                        <rect x="5" y="5" width="8.5" height="8.5" rx="1.5" /><path d="M11 5V3.5A1.5 1.5 0 0 0 9.5 2h-6A1.5 1.5 0 0 0 2 3.5v6A1.5 1.5 0 0 0 3.5 11H5" />
                    @endif
                </svg>
                <svg x-show="copied === '{{ $what }}'" x-cloak class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m3 8.5 3.5 3.5L13 4.5" /></svg>
            </button>
        @endforeach
    </div>
</figure>
