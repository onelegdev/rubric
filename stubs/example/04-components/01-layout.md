---
description: Tabs, steps, cards and file trees.
---

# Layout

These components are Blade tags on lines of their own. Leave a blank line inside each tag, so the Markdown between them renders.

## Tabs

```markdown
<x-rubric::tabs>
<x-rubric::tab label="macOS">

Press <kbd>⌘</kbd> <kbd>K</kbd> to search.

</x-rubric::tab>
<x-rubric::tab label="Windows">

Press <kbd>Ctrl</kbd> <kbd>K</kbd> to search.

</x-rubric::tab>
</x-rubric::tabs>
```

<x-rubric::tabs>
<x-rubric::tab label="macOS">

Press <kbd>⌘</kbd> <kbd>K</kbd> to search.

</x-rubric::tab>
<x-rubric::tab label="Windows">

Press <kbd>Ctrl</kbd> <kbd>K</kbd> to search.

</x-rubric::tab>
</x-rubric::tabs>

## Steps

```markdown
<x-rubric::steps>

1. Write a page.
2. Run `php artisan rubric:check`.
3. Deploy.

</x-rubric::steps>
```

<x-rubric::steps>

1. Write a page.
2. Run `php artisan rubric:check`.
3. Deploy.

</x-rubric::steps>

## Cards

```markdown
<x-rubric::card title="A card">

It frames a short block of **Markdown**.

</x-rubric::card>

<x-rubric::link-card title="A link card" href="/{prefix}/writing/text" description="It leads to another page." />
```

<x-rubric::card title="A card">

It frames a short block of **Markdown**.

</x-rubric::card>

<x-rubric::link-card title="A link card" href="/{prefix}/writing/text" description="It leads to another page." />

## File trees

```markdown
<x-rubric::file-tree>

- resources/
  - docs/
    - **index.md** the home page
- composer.json

</x-rubric::file-tree>
```

<x-rubric::file-tree>

- resources/
  - docs/
    - **index.md** the home page
- composer.json

</x-rubric::file-tree>

Learn more about [components](https://onelegdev.com/open-source/rubric/docs/writing-docs/components).
