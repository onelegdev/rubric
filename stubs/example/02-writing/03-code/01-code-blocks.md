---
description: Titles, highlighted lines and a copy button.
---

# Code blocks

Code is highlighted on the server. Name the file with `title`, and mark lines with numbers in braces:

````markdown
```php title="routes/web.php" {3}
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
```
````

```php title="routes/web.php" {3}
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
```

Blade in a code block, or in text such as `{{ $user->name }}`, is never run.

## Code from a file

This block is read from `examples/counter.blade.php`, so it can't drift from the code that runs:

```markdown
<<< examples/counter.blade.php#usage
```

<<< examples/counter.blade.php#usage

Learn more about [code blocks](https://onelegdev.com/open-source/rubric/docs/writing-docs/markdown#code-blocks) and [snippets](https://onelegdev.com/open-source/rubric/docs/writing-docs/live-code#snippets).
