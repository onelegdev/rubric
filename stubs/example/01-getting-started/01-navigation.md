---
description: How files and folders become the sidebar.
---

# Navigation

Every Markdown file is a page, and every folder a group in the sidebar. These are the main files behind the sidebar you see:

<x-rubric::file-tree>

- docs.yaml labels, tabs, pinned links and redirects
- index.md the home page
- 01-getting-started/
  - **01-navigation.md** this page
  - 02-frontmatter.md
  - 03-hidden-page.md
- 02-writing/
  - 01-text.md
  - 02-callouts.md
  - 03-code/ a group that opens and closes
- 03-live-code/
- 04-components/
- examples/ the code that the live examples run

</x-rubric::file-tree>

- The `01-` prefixes set the order and never reach the URL.
- `docs.yaml` names the first group "Start here" and splits the folders into the tabs above this page.
- A redirect in `docs.yaml` sends [an old address](/{prefix}/start) back to this page.

Learn more about [pages and navigation](https://onelegdev.com/open-source/rubric/docs/writing-docs/pages-and-navigation).
