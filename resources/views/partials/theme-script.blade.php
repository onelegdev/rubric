{{-- Runs in the head, before the first paint, so a dark page never flashes white. --}}
<script>
    (() => {
        const key = 'rubric.theme'
        const system = window.matchMedia('(prefers-color-scheme: dark)')
        const valid = (theme) => ['light', 'dark'].includes(theme) ? theme : 'system'
        let theme = 'system'

        const read = () => {
            try {
                theme = valid(localStorage.getItem(key))
            } catch {
                // Without storage access, the choice lasts until the next full page load.
            }
        }

        const apply = () => document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && system.matches))

        window.rubricTheme = {
            get: () => theme,
            set(value) {
                theme = valid(value)

                try {
                    theme === 'system' ? localStorage.removeItem(key) : localStorage.setItem(key, theme)
                } catch {}

                apply()
            },
        }

        read()
        apply()

        system.addEventListener('change', apply)
        window.addEventListener('storage', () => { read(); apply() })

        // wire:navigate replaces the html element's attributes, and the class with them.
        document.addEventListener('livewire:navigating', (event) => event.detail.onSwap(apply))
    })()
</script>
