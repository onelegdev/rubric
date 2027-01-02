---
description: Several versions of the docs, side by side.
---

# Versions

These docs have four versions. Pick one in the version menu: a page that exists in both versions stays open, and otherwise you land on the other version's home page.

| Version | Role | What you see |
|---|---|---|
| [3.0.0-beta.1](/{prefix}/3.0.0-beta.1/getting-started/versions) | Next | A banner about an upcoming release |
| 2.x | Latest | No banner, and addresses without a version |
| [1.x](/{prefix}/1.x/getting-started/versions) | Maintained | A banner about an older version |
| [0.x](/{prefix}/0.x) | Unmaintained | A banner saying that it no longer gets fixes |

Each version is a folder with its own pages, declared in the `docs.yaml` beside the folders:

```yaml title="docs.yaml"
versions:
  3.0.0-beta.1: { aliases: [beta] }
  2.x:
  1.x: { status: maintained }
  0.x: { status: unmaintained }
```

The alias makes [`/beta`](/{prefix}/beta) lead to 3.0.0-beta.1.

Learn more about [versions](https://onelegdev.com/open-source/rubric/docs/writing-docs/versions).
