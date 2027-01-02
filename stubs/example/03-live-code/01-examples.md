---
description: Blade and Livewire that run on the page.
---

# Live examples

An example is a file in the `examples/` folder. The page shows the result above its source.

## Livewire

```markdown
<x-rubric::example file="counter" region="usage" />
```

<x-rubric::example file="counter" region="usage" />

Without `region`, the whole file is shown.

## Blade

<x-rubric::example file="greeting" />

## In the page

Short examples can be written in the page itself, in a `blade` block marked `+live`:

````markdown
```blade +live
<x-rubric::badge>Beta</x-rubric::badge>
```
````

```blade +live
<x-rubric::badge>Beta</x-rubric::badge>
```

Learn more about [live code](https://onelegdev.com/open-source/rubric/docs/writing-docs/live-code).
