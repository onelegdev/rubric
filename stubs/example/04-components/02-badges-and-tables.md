---
description: Badges in text, and tables built from data.
---

# Badges and tables

## Badges

A badge can sit in a sentence, such as <x-rubric::badge>Beta</x-rubric::badge> or <x-rubric::since version="1.2" />:

```markdown
A badge can sit in a sentence, such as <x-rubric::badge>Beta</x-rubric::badge> or <x-rubric::since version="1.2" />.
```

## Tables from data

A Markdown table is enough for most pages. This one is built from arrays, which a Blade view can fill:

```markdown
<x-rubric::table :columns="['Prop', 'Default']" :rows="[['size', 'md'], ['variant', 'primary']]" />
```

<x-rubric::table :columns="['Prop', 'Default']" :rows="[['size', 'md'], ['variant', 'primary']]" />

Learn more about [tables](https://onelegdev.com/open-source/rubric/docs/writing-docs/components#tables).
