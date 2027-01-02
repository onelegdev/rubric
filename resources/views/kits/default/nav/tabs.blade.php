@props(['tabs'])

{{-- A tab links to its first page but stays current on all of its pages, so Livewire mustn't track it. --}}
<nav aria-label="{{ __('rubric::rubric.tabs') }}" {{ $attributes }}>
    {{-- The list overlaps the border as a whole: a tab that stuck out of it would give it a vertical scrollbar. --}}
    <div class="border-b border-zinc-200 dark:border-zinc-800">
        <ul class="-mb-px flex gap-6 overflow-x-auto text-sm">
            @foreach ($tabs as $tab)
                <li class="shrink-0">
                    <a
                        href="{{ $tab['href'] }}"
                        wire:navigate
                        wire:current.ignore
                        @if ($tab['current']) data-current aria-current="page" @endif
                        class="block border-b-2 border-transparent py-3 font-medium text-zinc-500 hover:border-zinc-300 hover:text-zinc-950 data-current:border-zinc-950 data-current:text-zinc-950 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-white dark:data-current:border-white dark:data-current:text-white"
                    >{{ $tab['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</nav>
