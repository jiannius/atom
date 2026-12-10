# Atom

A Laravel UI component library built on **Tailwind + Alpine + Livewire 4**. Atom ships ~50 anonymous Blade components, opt-in Livewire traits, an `atom()` runtime singleton for dispatching modals/toasts/alerts/confirms from PHP, a set of Laravel macros, and a pre-built JS/CSS bundle that the package serves itself — there is nothing to `npm install` in your host app.

- Composer: `jiannius/atom`
- Namespace: `Jiannius\Atom\`
- Custom Blade syntax: `<atom:button>`, `<atom:input.text>`, `<atom:button.group>` …

## What it looks like

Five whole screens built only from Atom's components, following the design rules (one primary action per screen, a list as one panel, money in `numeric` columns with the currency in the header, the missing-value mark, the save bar). Each image links to its source in `resources/views/docs/patterns/`, also served at `/atom/docs/patterns` in a local app. Copy the structure, not the data.

| | |
|---|---|
| **List page**: saved views, filter chips, a frameless table in one panel<br>[![List page](docs/screenshots/list.png)](resources/views/docs/patterns/list-page.blade.php) | **Record page**: status, stage path, stats, tabs, a rail of cards<br>[![Record page](docs/screenshots/record.png)](resources/views/docs/patterns/record-page.blade.php) |
| **Document page**: an invoice as paper, balance and activity beside it<br>[![Document page](docs/screenshots/document.png)](resources/views/docs/patterns/document-page.blade.php) | **Form page**: sections, optional markers, the save bar<br>[![Form page](docs/screenshots/form.png)](resources/views/docs/patterns/form-page.blade.php) |
| **Slide-over form**: a short create form over its list<br>[![Slide-over form](docs/screenshots/slide-over.png)](resources/views/docs/patterns/slide-over-form.blade.php) | |

---

## Requirements

| Dependency        | Version  |
| ----------------- | -------- |
| PHP               | `^8.3`   |
| Laravel (illuminate/support) | `^13.0`  |
| Livewire          | `^4.0`   |
| Intervention Image | `^3.0`  |

---

## Installation

```bash
composer require jiannius/atom
```

The service provider (`Jiannius\Atom\AtomServiceProvider`) auto-registers via Laravel's package discovery. It will:

- Mount its routes under `/atom/*` (asset serving + action endpoint), plus the local-only docs and `POST /atom/dev/login` (registered only when `APP_ENV=local` and `ATOM_DEV_LOGIN=true`).
- Register all components under the `atom` view namespace.
- Install the `<atom:...>` Blade tag compiler.
- Mix macros onto `Eloquent\Builder`, `Query\Builder`, `Request`, `Str`, `Stringable`, `Arr` and `Livewire\Component`.
- Register the artisan commands `atom:purge-editor-images`, `atom:tiptap-migrate`, `atom:upgrade-check` and `atom:design-check`.

No publishing step is required to get started.

### Tailwind integration

Import atom's tokens once, after Tailwind itself, and set your brand colour as the accent:

```css
@import 'tailwindcss';
@import '../../vendor/jiannius/atom/resources/css/atom.tailwind.css';

@theme {
    --color-accent: #4c55c9;
}
```

The file scans atom's own markup for utilities (no `@source` lines of your own), maps the type scale, weights, warm neutral ramp (`zinc` and `gray`), role and tone colours (light and dark), radius, density and the focus ring, and derives `accent-foreground`, `accent-hover`, `accent-soft` and `accent-ink` from the accent. Set one of those yourself only if you must. Overriding `--color-accent-ink` in `@theme` changes the `accent-ink` utilities only: `accent-content` and the focus ring read atom's own accent-ink role directly, so they keep following the accent. That is deliberate, so a nested `.dark` island still gets its own values; to recolour them too, set `--atom-accent-ink` and `--atom-focus` on the element that should carry them. Dark follows the `.dark` class that `<atom:html dark>` adds. With no `--color-accent` set the accent is near-black in light and flips to near-white (with a near-black label) in dark, so a primary button stays visible; a colour you set is the same in both themes. (atom owns the root's `color-scheme`: `light !important` on `<html>` while it is light and `dark !important` while `<html>` has the `dark` class, so keep `.dark` on `<html>` and know that a `html { color-scheme: ... }` of your own no longer applies; it would otherwise flip that default.)

#### Tints

A tint changes the neutral feel of a product while every component stays the same: it swaps the hue of the canvas, the sunken fill, the borders, the text greys, the neutral badge and the `zinc` and `gray` ramps, in light and dark. Each step keeps the lightness of the warm default, so every contrast ratio holds in every tint; the accent, the tones (success, warning and the rest), radius, type and density do not change.

| Tint | Feel |
|---|---|
| `paper` | Warm stone, the default. |
| `slate` | Cool blue-grey. |
| `graphite` | Neutral grey, no tint. |
| `sage` | A faint green. |
| `mist` | A faint violet. |
| `blush` | A faint rose. |

Set one for the whole app in `config/atom.php` (`'tint' => 'slate'`), or per page with `<atom:html tint="slate">` or a layout's `tint`. It is a `data-atom-tint` attribute, so any element can carry one for its subtree; the nearest tint wins, and a dark island inside a tinted element takes that tint's dark side. A name atom does not know changes nothing: on `<html>` the page stays paper, inside a tinted element it keeps that tint. Pair a tint with an accent of your own; the tint never sets one. A tint set per page or per layout carries across `wire:navigate`, which copies the new page's `<html>` attributes. The modal and palette scrims stay atom's warm near-black and the lightbox's black; at their opacity the tint does not show.

### Page boilerplate

Use `<atom:html>` once at the top of any full-page Blade view. It writes the `<html>`, `<head>`, meta tags, Tailwind base, atom's bundled CSS/JS, and your host app's Vite entry.

```blade
<atom:html
    title="My Awesome App"
    description="Hello world"
    :vite="['resources/css/app.css', 'resources/js/app.js']"
    :gtm="config('services.gtm.id')"
    dark>
    <livewire:layout.sidebar>
        {{ $slot }}
    </livewire:layout.sidebar>
</atom:html>
```

Useful `<atom:html>` props (all optional):

| Prop          | Purpose                                                             |
| ------------- | ------------------------------------------------------------------- |
| `title`       | `<title>` and OG tag (falls back to `config('page.title')`).        |
| `description` | Meta description / OG description.                                  |
| `image`       | OG image (defaults to `storage/img/logo.png`).                      |
| `canonical`   | Canonical URL.                                                      |
| `hreflang`    | Array of locale alternates.                                         |
| `jsonld`      | Raw JSON-LD payload.                                                |
| `gtm` / `ga` / `fbp` | Tracking IDs for GTM, GA, Facebook Pixel.                   |
| `fonts`       | `geist` (default, also what `true` or `null` mean): Geist and Geist Mono, served by atom and both preloaded. Any other value is a Bunny Fonts family (`inter`, `open-sans`: letters, digits and hyphens only; anything else loads nothing) loaded from the CDN and put first in `--font-sans`. `false` loads no font, and `--font-sans` and `--font-mono` become the system stacks. |
| `density`     | `comfortable` (default) or `compact`, in any case; anything else is `comfortable`. Printed as `data-atom-density` on `<body>`; `layouts.sidebar` and `layouts.header` default to `compact`, `layouts.auth` to `comfortable`. |
| `tint`        | The neutral feel of the page: `paper` (the warm default), `slate`, `graphite`, `sage`, `mist` or `blush` (see [Tints](#tints)). Defaults to `config('atom.tint')`; printed lowercased as `data-atom-tint` on `<html>`, and a value that is not letters, digits and hyphens prints nothing. Every layout forwards it. |
| `dark`        | Opts the page into dark mode (off by default, on every layout too). Adds `class="dark"` to `<html>` and emits the `window.darkmode()` bootstrap, which then follows the stored preference or, with none, the visitor's `prefers-color-scheme`. Required for `<atom:darkmode-toggle>` to work. |
| `styles`      | Additional stylesheet URLs.                                         |
| `scripts`     | Additional script URLs, each checked with `safe_url()` (an unsafe one is skipped), loaded `defer` and once across `wire:navigate`. |
| `vite`        | Vite entries from your host app.                                    |
| `noindex`     | Sets `robots` to `noindex,nofollow`.                                |

The package's own JS/CSS bundle is served from `/atom/{file}` (immutable, hashed via `dist/manifest.json`); you do **not** need to add it to your Vite config.

### Component directory

With the package installed and `APP_ENV=local`, visit **`/atom/docs`** in your app for a browsable directory of every component: live previews, copyable code snippets, auto-generated prop tables, and searchable icon/logo galleries. The routes are not registered outside the local environment.

**Styled inside your app.** The docs and the pattern pages are plain Tailwind markup, so they need your Tailwind build to contain the utilities they use. They load your Vite stylesheet when you have one: `config("atom.docs.vite")` (default `["resources/css/app.css"]`) names the entries, and an entry is loaded only when Laravel's Vite can serve it (a dev server is running, wherever your hot file is, or the entry is in your build directory's manifest); otherwise nothing is loaded, as before. Set it to `[]` to load none. `atom.tailwind.css` already scans `resources/views/docs/` for utilities (its `@source` line), so your build includes them with no line of your own. Add the key to your own `config/atom.php`:

```php
return [
    'docs' => ['vite' => ['resources/css/app.css']],
];
```

### Service provider entry points (reference)

If something feels magic, the answer is almost always in `src/AtomServiceProvider.php` (boot order: routes → migrations → translations → views → components → tag compiler → date facade swap → macros → asset routes → `/atom/action/{name}` POST endpoint).

---

## The `<atom:...>` tag syntax

`src/Services/TagCompiler.php` rewrites tags before Blade compiles:

| You write                       | Resolves to                          | File                                              |
| ------------------------------- | ------------------------------------ | ------------------------------------------------- |
| `<atom:button>...</atom:button>` | `<x-atom::button>...</x-atom::button>` | `components/button/index.blade.php`              |
| `<atom:icon.check/>`            | `<x-atom::icon.check/>`              | `components/icon/check.blade.php`                |
| `<atom:button.group>...`        | `<x-atom::button.group>...`          | `components/button/group.blade.php`              |
| `<atom:input.text/>`            | `<x-atom::input.text/>`              | `components/input/text.blade.php`                |

Dot paths map to subdirectories. The classic `<x-atom::...>` form still works — `<atom:...>` is preferred for terseness.

---

## Quickstart example

A typical Livewire 4 form using Atom:

```php
// app/Livewire/Customers/Create.php
namespace App\Livewire\Customers;

use Jiannius\Atom\Traits\WithBreadcrumbs;
use Livewire\Component;

class Create extends Component
{
    use WithBreadcrumbs;

    public $name;
    public $email;
    public $bio;

    public function breadcrumbs($crumbs)
    {
        return $crumbs
            ->home('Dashboard', route('home'))
            ->push('Customers', route('customers.index'))
            ->push('Create customer');
    }

    public function save()
    {
        $this->validate([
            'name' => 'required',
            'email' => 'required|email',
        ]);

        // ... persist

        $this->toast('Customer created', variant: 'success');
        return redirect()->route('customers.index');
    }

    public function render()
    {
        return view('livewire.customers.create');
    }
}
```

```blade
{{-- resources/views/livewire/customers/create.blade.php --}}
<div>
    @persist('breadcrumbs')
        <atom:breadcrumbs/>
    @endpersist

    <atom:form wire:submit="save">
        <atom:input label="Name" wire:model="name" required/>
        <atom:input type="email" label="Email" wire:model="email" required/>
        <atom:tiptap label="Bio" wire:model="bio"/>

        <atom:button.group>
            <atom:button href="{{ route('customers.index') }}">Cancel</atom:button>
            <atom:button type="submit">Save</atom:button>
        </atom:button.group>
    </atom:form>
</div>
```

---

## Helpers

### The `atom()` singleton

`app('atom')` (aliased) is a single entry point for runtime UI dispatch. Inside a Livewire component, prefer the trait methods (`$this->toast(...)`) — they delegate here but are shorter. Use `app('atom')->...` from controllers, jobs, or anywhere outside the component class.

```php
app('atom')->modal('confirm-delete')->show();
app('atom')->modal('details')->slide('right');   // slide-over
app('atom')->modal('details')->close();

app('atom')->toast('Saved.', variant: 'success', delay: 4000);

app('atom')->alert(
    heading: 'Heads up',
    message: 'Your subscription expires tomorrow.',
    variant: 'warning',
    button: 'Got it',
);

app('atom')->confirm(
    heading: 'Delete customer?',
    message: 'This cannot be undone.',
    buttonConfirm: 'Delete',
    password: true,                       // require password re-entry
    onAccepted: 'reallyDelete',           // calls $wire.reallyDelete()
    onRejected: 'cancelDelete',
);

app('atom')->action('Foo.Bar', ['method' => 'doThing', ...$params]);

app('atom')->mail(
    to: $user->email,
    subject: 'Welcome',
    content: '<p>Hello!</p>',
    cta: ['label' => 'Open dashboard', 'url' => route('home')],
    queue: true,
);

$breadcrumbs = app('atom')->breadcrumbs()
    ->home('Home', '/')
    ->push('Customers', route('customers.index'))
    ->push('Edit')
    ->build();

app('atom')->asset()->version('atom.js');     // → /atom/atom-{hash}.js
app('atom')->sitemap();
app('atom')->broadcast();
```

All `heading`, `subheading`, and `message` strings are auto-passed through `t()` for translation.

### Global functions (`src/Helpers.php`)

| Function | Purpose |
| -------- | ------- |
| `t($key, $count = 1, $params = [])` | Translation shim. Number → `trans_choice`, array → `__($key, $array)`, scalar → `__($key, $params)`. Used internally by every component. |
| `num($value)` | Wraps Laravel's `Number` helper. Adds `->currency($iso, $rounding, $bracket, $abbreviate, $maxPrecision, $roundingMode)` (2dp, rounded half-up; `$roundingMode` is `half-up`, `half-even` or `half-down`) and `->filesize($precision)`. All other `Number::*` methods proxy through. |
| `carbon(...$args)` | Returns a `Jiannius\Atom\Services\Carbon` instance (immutable, with `pretty()` and `local()`). `now()` is Laravel's own date unless you opt in with `Date::use()`. |
| `js($value)` | Alias for `Js::from()`. |
| `is_enum($value)` | True for `UnitEnum` / `BackedEnum`. |
| `is_using_trait($class, $trait)` | True if `$class` (recursively) uses `$trait`. |
| `safe_url($url)` | The URL unchanged if it is `http`, `https`, `mailto`, `tel`, `sms` or scheme-less, otherwise `null`. Reads the URL the way a browser does (entities decoded, tabs and newlines dropped, leading control characters stripped, scheme lowercased). Makes a URL scheme-safe and nothing more: `//evil.com` is allowed, so a redirect built from user input must also check the host. Every atom component that takes an `href` uses it. |

Examples:

```php
t('Welcome :name', ['name' => $user->name]);
t('item.count', 5);                       // → trans_choice
num(1234.5)->currency('USD');             // → "USD 1,234.50"
num(2048)->filesize();                    // → "2 MB"
num(1500000)->currency('USD', abbreviate: true);  // → "USD 2M"
num(0.065)->currency(maxPrecision: 6);    // → "0.065" (at least 2 decimals, at most 6, half-up; default stays 2dp)
```

`currency()` rounds half-up (away from zero) by default, so `10.185` is `10.19`; before this change it rounded half-even (`10.18`). Pass `roundingMode: 'half-even'` (or `'half-down'`) for another mode, in any case. `roundingMode` does not affect the `$rounding` 0.05 step or `$abbreviate`. The input is a float: `175 * 9.825` is `1719.3749999999998` and prints `1,719.37`, so pass an exact value when a sum lands on a tie. In JavaScript, `atom.currency(0.065, symbol, round, maxPrecision)` takes the same `maxPrecision` (a number or numeric string, clamped 2 to 100; `null`, `NaN` or blank mean unset); without it the JS default allows up to 3 decimals, so it is not the same as the PHP default.

### Livewire helpers and traits

Every Livewire component has these short helpers, with nothing to add. They are macros
registered on `Livewire\Component` and delegate to `app('atom')`:

```php
$this->modal('name-of-modal')->show();
$this->toast('Saved!');
$this->alert(message: 'Done.');
$this->confirm(message: 'Sure?', onAccepted: 'doIt');
$this->command('palette')->show();
$this->action('Foo.Bar', $params);
$this->wirekey('row', $id);     // stable md5 key for wire:key
```

They work in PHP and in Blade (`$this->wirekey(...)`), and **cannot be called from the browser**:
Livewire exposes every public method a component declares (a trait method included) and never a
macro, so `$wire.toast(...)` and a crafted `calls` payload are refused with a "method not found"
error. From JavaScript use `atom.toast(...)`, `atom.alert(...)` or dispatch `atom-toast-show`;
reach an action through `atom.action(...)` with the action opted into `WebAction`.

**Toast, alert and confirm translate `heading`, `subheading` and each `message` once**: a plain string is a lang key or the text itself, looked up with `__()` (never pluralised, so a `|` stays). Text you have already interpolated, `t('Block :name?', ['name' => $user->name])`, would be looked up a second time, and a string that equals a lang key is swapped for its translation. Hand atom the key and its replacements instead, and the values are never translated, searched for `:word` or swapped:

```php
$this->confirm(heading: ['Block :name?', ['name' => $user->name]], onAccepted: 'block');
```

The pair works for `subheading`, for an entry of `message`, and in the props of `<atom:toast.trigger>`, `<atom:alert.trigger>` and `<atom:confirm.trigger>` (`:heading="['Block :name?', ['name' => $name]]"`). An `Htmlable` is passed through untranslated, for compatibility, and is displayed as plain text like any other value (these three show `heading`, `subheading` and `message` as text, never as HTML, so its tags show). For markup use the `html` option, and note what it is: **`html` is a trusted pass-through.** `toast`, `alert` and `confirm` print it with `x-html`, untouched, so you own escaping it. Wrap every user or database value you put in it with `e()` (`html: '<b>'.e($user->name).'</b> was blocked'`); an unescaped name, title or message is script in your page. Prefer `heading`, `subheading` and `message`, which are always shown as text.

A component takes only the state it uses, each from its own trait in `Jiannius\Atom\Traits\`:

| Trait | Brings | Use it for |
| --- | --- | --- |
| `WithTable` | `$_table` (sort, checkboxes, select-all, max rows, show-trashed), the table methods, the update gate (a signed `raw:` sort; `max_rows` from 1 to 500; `show_trashed` only once the table rendered its trashed toggle, or your own toggle set the locked `$_tableTrashed` in `mount()`), and Livewire's `WithPagination` (`toTable()` always paginates, so a table list needs both) | `<atom:table>` and `toTable()` sorting, see [Table selection](#table-selection) |
| `WithBreadcrumbs` | `$_breadcrumbs`, built on mount from your optional `breadcrumbs($crumbs)` method | `<atom:breadcrumbs>` |
| `WithEditor` | `$_editor.images` and Livewire's `WithFileUploads` | `<atom:tiptap>` with image upload |
| `WithRecaptcha` | `$_recaptcha` and `verifyRecaptcha()` | `<atom:form recaptcha>` |
| `WithJobProgress` | two **protected** helpers, `jobProgress()` and `forgetJobProgress()`; no public method, no property | `<atom:progress :job>`, see [Job progress](#job-progress) |

`WithTable` uses Livewire's `WithPagination` itself, so a component that also lists it keeps working.
Add `WithPagination` yourself to a paginated component that has no table, and `WithFileUploads` to one
with an uploader. A plain `<atom:table>` (columns, rows, a header) needs no trait; rendering one with a
`checked` bar, a sortable `<atom:table.column>`,
a checkbox cell, the trashed toggle, the tiptap image toolbar or `<atom:form recaptcha>` in a
component without its trait throws an error naming the trait and the component class, and so does
a component that defines `breadcrumbs()` without `WithBreadcrumbs` (nothing would call it; a method that takes no parameter, a method with a Livewire attribute such as `#[Computed]`, and a component or inherited method from a Composer package are left alone). The check is made while the component's view renders, so table markup rendered to a string in `mount()` or an action (an export, a PDF) is not an error.
`<atom:table.pagination>` and the standalone `<atom:pagination>` ask for `WithPagination` the same way, at the first render, even when there is a single page. `toTable()` reads the table state only from a component
that uses `WithTable`; on any other it applies no sort.

#### Names the traits occupy

A trait method, or a macro, loses to a method of the same name on the class itself — with no
error. So a component that defines one of these shadows atom's version. Whether that matters
depends entirely on **who calls the name**, and the two halves are not equally risky.

**Safe to shadow** — nothing in atom ever calls these on your component. They're sugar that
delegates to `app('atom')`, there for you to call and no one else. Define your own `toast()`
and you get yours; you'll know, because you wrote it.

> `modal`, `command`, `toast`, `alert`, `confirm`, `action`, `wirekey`, `verifyRecaptcha`, `jobProgress`, `forgetJobProgress`

A class method named `action` is a real method, so declare yours `protected`: a
`public function action()` on your component is callable from the browser as `$wire.action(...)`,
which is the exposure [3.25](#upgrading-to-325) removed.

**Silent if shadowed** — atom or Livewire invokes these by name, so redefining one kills the
feature behind it with nothing to show for it. All of them are prefixed for exactly this
reason; the prefix *is* the protection.

| | Invoked by | Breaks |
| --- | --- | --- |
| `$_breadcrumbs`, `$_table`, `$_tableTrashed`, `$_editor`, `$_recaptcha` | the `toTable()` macro and the blades | sort, pagination, checkboxes |
| `mountWithBreadcrumbs`, `updatedWithEditor`, `updatedWithTable` | Livewire, by convention | breadcrumbs, editor uploads, trashed-toggle clear |
| `resetTableCheckboxes`, `selectAllTableMatching`, `toggleTableShowSelected`, `clearTableSelectAll` | atom's markup, by name | the checked-bar buttons no-op |
| `tableSelection`, `tableSelectionQuery`, `tableRowsQuery`, `getTableCheckboxes`, `isTableSelectAll`, `isTableShowSelected`, `isTableShowTrashed` | each other, and your own `items()` | bulk actions target the wrong rows |
| `$paginators`, `getPage`, `gotoPage`, `nextPage`, `previousPage`, `resetPage`, `setPage`, `queryStringHandlesPagination` | Livewire's `WithPagination` | pagination |
| `_startUpload`, `_finishUpload`, `_removeUpload`, `_uploadErrored` | Livewire's `WithFileUploads` | file uploads |

**Property names the hooks answer to.** Livewire calls a trait's hook for a property named
like the trait too, so a property called `withTable`, `withEditor`, `withBreadcrumbs`,
`withRecaptcha` or `withUrlFilters` also runs the trait's hook, with the value where the path
would be, and a method of yours named like a hook (`updatingWithTable`) is called for it. Do not
name a property or a method after a trait hook. The `raw:` table-sort gate does not depend on
any of this: it is a listener on Livewire's `update` event for every component that uses
`WithTable`, registered to run before any `updating*` hook of yours (so a hook that saves a sort
preference never sees an unsigned `raw:` value), and no host method can shadow it. A URL is read
into a property through no update event, so a `WithTable` component that puts `_table` in its
`queryString` or a `#[Url]` throws at mount. **A sort on a hidden column does nothing.** `toTable()` sorts by a client-chosen
column only when it is a plain column name (`name`, `items.name`, `data->key`), is not in the model's `$hidden`, and is in `$visible` when
that is set (the model's own table prefix does not count against it); otherwise the default order shows and one `Log::debug` line per
process names the column. Many models hide `created_at` and `updated_at`: to keep them sortable, declare the column as
`<atom:table.column sort="raw:created_at">` (signed, so the gate does not touch it) or take it out of `$hidden`. **A signed `raw:` sort belongs to the component that printed it**: a token from another component is refused, and **never render `:sort` from a public, unlocked property**, because atom signs whatever the view prints (see UPGRADE.md). Your own modules installed as Composer path packages
are skipped by the `breadcrumbs()` guard, like any package: give them the trait yourself.

**Yours to define:** `breadcrumbs` (optional), `tableQuery` (required for `tableSelection()`),
`tableSelectionQuery` (override for sticky selection).

Nothing else is reserved. The computed property feeding `<atom:table :paginate="...">` is
yours to name: atom neither defines nor looks for `items`, `rows`, `records`, `data`, or
anything like them. `tests/Feature/ComponentTraitsSurfaceTest.php` pins these lists, so they can't
drift from the traits without a failing test.

### Job progress

A queued job says how far it has got, and a page shows it, with no table and no package: one cache entry per
signed-in user, tenant and job, with a status (`queued`, `running`, `finished`, `failed`), a percent, the messages the
job reported and, optionally, a result file. Register the tenant once, in a service provider:

```php
use Jiannius\Atom\Services\JobProgress;

JobProgress::scopeUsing(fn () => org()?->id);   // the tenant the signed-in user acts in
JobProgress::scopeUsing(fn () => null);         // an app with no tenants
```

It is **required**: reading an entry, or pushing a tracked job, throws until it is registered, so one user's export cannot
turn up in their other organisation. It must return an `int`, a `string` or `null`. It is compared as a
string, so `1` and `"1"` are one tenant, and ids from two tables that can collide (an org `1` and a team `1`) are told apart
by a prefix of yours: `fn () => 'org:'.$org->id`.

**The job** uses `ReportsProgress` (which brings `InteractsWithQueue`, so listing that too is fine):

```php
class ExportJournal implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels, ReportsProgress;

    public function handle(): void
    {
        $this->progress(0, $total);                      // running; no total is an indeterminate bar
        foreach ($rows as $i => $row) {
            $this->progress($i + 1, $total);             // written at most once a second, or when the whole percent changes
        }

        $this->error('Invoice #12: no line items');      // shown on the page, as text; does not fail the job
        $this->finish($path, 'journal.xlsx');            // your file and what to call it; atom never serves it
    }
}
```

`queued`, `running` and `failed` are written for you, by hooks on the queue (the way Laravel's own log context rides along
with a job): `queued` when the job is really pushed (not when it is built, so a `ShouldBeUnique` job refused by its lock
leaves the running entry alone), `running` when a worker picks it up, `failed` on every way a job can fail. A job that
never calls `finish()` ends as finished, without a file. A retried job starts again at 0. The entry is keyed by the
signed-in user, the tenant and `progressName()` (the class by default; override it to keep one entry per document
type), built on the server in the request and carried to the worker in the queue payload, so nothing key-related
ever comes from the browser. A job pushed with nobody signed in (the scheduler, a webhook) is not tracked, and
every call is a silent no-op; so is a job pushed from **inside a queue worker**, whoever the auth guard says is signed in
(a worker never resets the guard, so a job that signed a user in would otherwise leave them there for the next job). A job that declares its own `progress()`, `error()` or `finish()` is refused at dispatch
naming the method (a class method silently beats a trait method). Do not put an exception's message in `error()`
(SQL and paths); a failed job shows a fixed line, "The job stopped before it finished.", plus the messages you reported.

**The page** uses `WithJobProgress`, reads the entry where it shows it, and offers the file through its own action:

```php
use Jiannius\Atom\Traits\WithJobProgress;

class Export extends Component
{
    use WithJobProgress;

    public function download()                      // yours: atom never serves a file
    {
        $export = $this->jobProgress(ExportJournal::class);

        abort_unless($export->isFinished() && $export->file && is_file($export->file), 404);
        // ...and check the user may still have this file: the entry proves their job made it, not that they may still read it

        return response()->download($export->file, $export->fileName);
    }

    public function again()
    {
        $this->forgetJobProgress(ExportJournal::class);   // after a download, on dismiss, before a new run (the file is yours to delete)
    }
}
```

```blade
@php $export = $this->jobProgress(\App\Jobs\ExportJournal::class) @endphp

@if ($export->exists())
    <atom:progress :job="$export" download="download">
        <x-slot:end><atom:button size="sm" wire:click="again">New export</atom:button></x-slot:end>
    </atom:progress>
@else
    ...the form and the Export button...
@endif
```

`<atom:progress :job>` draws a status row, the bar, the reported messages (the first 100, then "and N more"), and when finished
the file's name and a Download button that calls the action you name in `download`. It **polls on its own** (`poll`, 2500 ms; `false` or `0`
turns it off; less than a second is raised to one) while the job is queued or running, only while it is on screen, and stops
when the job is done; with no entry it renders nothing and polls nothing, so the `@else` above is your form again. The path in
`file` is never printed or sent to the browser; only `fileName` is. `download` is **a method name** (`download="download"`, letters, digits and underscore): it becomes the `wire:click`,
so a call, a property path or anything with a quote throws when the component renders. Do not serialise the `JobProgress` into
the page yourself (`@json($export)`, `Js::from($export)`, an `x-data`): its `file` is your server path, and the browser should
only ever get `fileName`. Each poll re-renders the component, so keep an editable
form out of it while it polls (the screens hide the form while the job is active). Several jobs on a page share one poll clock.

Both helpers are `protected`, on purpose: a public method of a Livewire component is callable from the browser, and its return
value, the file's path, would go back with it. Read the entry in the view or `render()`, **never keep it in a public property**
(Livewire refuses the object, and an array copy would be client-writable). Outside Livewire use `JobProgress::for($name)` and
`JobProgress::forget($name)`. The name you pass may be built from a client-writable property (`'export:'.$this->type`): the user
and tenant parts of the key never come from it, so a client can only switch between its own entries.

**Requirements and limits.**

- The cache store must be one that web requests and workers **share** (`database`, `redis`, or `file` on a single server). `array`
  lives in one process: it works in tests, and under the `sync` queue, and anywhere else reading throws a `LogicException`; the `null`
  store always does. Set `atom.job_progress.store` (a store name; `null` is the default store) and `atom.job_progress.ttl` (seconds,
  default 86400, refreshed on every write) in a `config/atom.php` if you need to.
- With the `database` store, a progress call made inside the job's own `DB::transaction()` on the cache's connection is not visible
  until the commit and is lost on a rollback: give the cache its own connection (`DB_CACHE_CONNECTION`), or keep progress calls
  outside transactions.
- A cache that fails never fails the job: it is logged once per process (the job class and where, never a value).
- One run per user, tenant and name is assumed; a second dispatch while one runs shares the entry, so hide the start button
  while `$export->isActive()`. Keep `retry_after` longer than the job can run.
- Not tracked: jobs pushed with nobody signed in or from inside a queue worker (a job dispatching a job), `Queue::fake()`, `dispatchAfterResponse()` (the page has rendered before the
  push, so it never sees `queued`), batched jobs of one class, which share a name (use Laravel's batch progress, or a
  distinct `progressName()`), and the later jobs of a chain (`Bus::chain([new A, new B])`): the worker pushes `B`, and the key is not carried
  along a chain. Track the job that matters, or have `A` dispatch `B` itself from a
  request-side action.
- `forgetJobProgress()` is not a cancel: a running job's next write re-creates the entry. A job that releases itself shows
  Running at its last numbers until its next attempt starts. A job dropped by middleware (`Skip`, `WithoutOverlapping` with
  `dontRelease()`) never runs `handle()` and ends as Done, without a file. And if the push itself throws after `queued` was
  written, the page shows Queued until the entry expires.
- The entry holds numbers and short text only (at most 100 messages of 500 bytes), and expires a day after its last write; nothing
  here deletes the result file.

**Coming from a tracker table.** `setProgress($i, $total)` is `$this->progress($i, $total)`, per-row errors are `$this->error()`, a
result path and name are `$this->finish($path, $name)`, and the page's "get the tracker" call is `$this->jobProgress(Job::class)`. There is
no table, no model, no route and no migration, and no `stopped` or `expired` state (an entry that expired is simply gone).

### The `Enum` trait

`use Jiannius\Atom\Traits\Enum;` on backed enums to get the convention used by Atom's status badges and selects:

```php
enum OrderStatus: string {
    use \Jiannius\Atom\Traits\Enum;

    case NEW = 'new';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';
}

OrderStatus::all();              // collection of cases (filters out TRASHED)
OrderStatus::get('paid');        // → OrderStatus::PAID
OrderStatus::PAID->label();      // → "Paid" (headline of value)
OrderStatus::PAID->color();      // → "green" (sensible mapping by value)
OrderStatus::PAID->toArray();    // → ['value' => ..., 'label' => ..., 'color' => ...]
OrderStatus::PAID->is('paid', OrderStatus::NEW);
```

---

## Macros

### Eloquent / Query `Builder` (`src/Macros/Builder.php`)

```php
User::query()->whereDateBetween('created_at', '2025-01-01 to 2025-12-31'); // a Y-m-d end is a whole day in the viewer's timezone, last day included
$q->toPage(2, 50);                       // paginate to page 2, 50 per page
$q->toTable();                           // paginate using $_table state from <atom:table>
$q->filter(['search' => 'tj', 'status:!=' => 'archived']);
$q->timeSeries('created_at', '2026-10-01', '2026-10-31');                   // one bucket per day in the viewer's timezone, gaps 0: [['period' => '2026-10-01', 'label' => '1 Oct', 'value' => 12], ...]
$q->timeSeries('paid_at', $from, $to, 'month', ['sum', 'total']);          // interval day|week|month|year (null picks one), aggregate count|sum|avg|min|max
$q->breakdown($diff, $start);            // deprecated: use timeSeries()
$q->randomCode(8, 'code');               // unique random code
User::query()->tableColumns();           // cached SHOW COLUMNS
User::query()->tableColumnType('created_at');
```

**`timeSeries($column, $from, $to, $interval = null, $aggregate = 'count', $tz = null)`** returns a collection of `['period', 'label', 'value']`, one per bucket from the first to the last, in order, with `0` where nothing fell. `period` is the key (`2026-10-26` for a day or, for a week, its Monday; `2026-10` a month; `2026` a year) and `label` is what to print (`26 Oct`, `Oct 2026`, `2026`); keep them apart, as labels repeat across years. `$from` and `$to` are instants, or a bare `Y-m-d` that is a whole day in `$tz`, last day included; a string with no zone is read in `$tz`. `$interval` null picks `day` up to 31 days, `week` up to 13 weeks, `month` up to two years, else `year`. `$aggregate` is `'count'` or `['sum', 'column']` (also `avg`, `min`, `max`); an empty bucket is `0` for all of them. `$tz` defaults to `Carbon::getLocalTimezone()`, the zone the date pickers and `whereDateBetween()` use. The bucket key is worked out in SQL in that zone (the column is read as a date-time stored in `config('app.timezone')`, as Laravel writes it), so a row at 23:30 UTC lands on the next Malaysian day: `CONVERT_TZ()` with numeric offsets on MySQL and MariaDB (no timezone tables needed), `strftime()` on SQLite, an interval on PostgreSQL; another driver throws. **Daylight saving:** the offset is fixed at its value on the first day of the range, in the query and in the buckets alike, so a range that crosses a clock change is an hour out after it (Malaysia has none). This holds for the storage zone too: an app whose `config('app.timezone')` has daylight saving stores wall-clock text that is an hour out of step with a fixed offset across a clock change, so keep `app.timezone` on UTC (recommended). A DATE column has no time of day to shift, so give it a `$tz` equal to the app's. The query's own selects and ordering are replaced; its wheres are kept as one group (an `orWhere` stays inside the date range), and its joins and scopes are kept. A query that already has a `groupBy`, `having`, `limit`, `offset`, `distinct` or `union` throws, since each would give wrong totals. An instant `$to` keeps its fraction (`now()->endOfDay()` includes a `datetime(6)` row at 23:59:59.5). At most 5000 buckets; a longer series throws, and so do an unknown interval or function, a column that is not a plain `col` or `table.col`, and a range that ends before it starts (by one day too). It replaces `breakdown()` (deprecated, behaviour unchanged), which grouped by the stored UTC day but labelled by the viewer's day, keyed the days by day of the month (the last day of a range of 28 days or more replaced the first) and wrote MySQL only.

`filter()` knows about: named scopes (`search`, `byFoo`), enum casts, JSON columns, date columns, and the `key:operator` syntax (`'price:>=' => 100`).

**A date range is read as a date-only picker writes it.** `filter(['created_at' => '2026-09-01 to 2026-09-30'])`, `whereDateBetween('created_at', ...)` and `Carbon::getRange()` read a bare `Y-m-d` end as that whole calendar day in the viewer's timezone (`Carbon::getLocalTimezone()`), last day included. A DATE column is compared as a date. A DATETIME or TIMESTAMP column, stored in `config('app.timezone')`, is compared from the viewer's midnight of the first day up to (not including) the viewer's midnight after the last, so a day with a daylight saving change is its real length; `whereDateBetween()` does that on an Eloquent builder for a column of the model's own table that `show columns` can describe (MySQL), and compares dates anywhere else (a query builder, another table's column, a database it cannot ask). An ISO instant (`2026-08-31T16:00:00.000Z`, from a bookmarked link or a saved filter) is still an instant and is compared as it always was. If you split the value yourself (`explode(' to ', ...)`), turn each day into an instant with `Calendar::fromLocal($day)` for the start and `Calendar::fromLocal($nextDay)` as an exclusive end; `atom:upgrade-check` lists such places (`date-range-value`). **A single date on a DATETIME or TIMESTAMP column is not a whole day.** `filter(['created_at' => '2026-09-01'])` compares an instant (midnight in `config('app.timezone')`), and `whereDate()` compares the stored date in `config('app.timezone')`, not the viewer's day. To filter one day from a single `<atom:date-picker>`, keep that key out of `filter()` and call `whereDateBetween('created_at', "{$day} to {$day}")`.

`filter()` reads keys and values as untrusted input, but it is not an allow-list. What it refuses: a key that is not a plain column name (optionally `:operator`, or `column.path` on a JSON column), a column listed in the model's `$hidden` or, when the model sets `$visible`, any column not listed there (`$visible` is a serialisation list, so one that omits `created_at`, `status` or a foreign key silently drops filters on them), an operator other than `=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `like` and `not like`, and a value shape that makes no sense for the column (it is skipped, never an error). Date columns are filtered through quoted `whereDate()`. On a plain column a list value means "one of" (`=` or no operator) or "none of" (`!=`, `<>`); a list with `<`, `<=`, `>`, `>=`, `like` is skipped, and so is a date object with `like`. On a JSON column a list means "contains all of" (`=` or no operator) or "does not contain all of" (`!=`, `<>`). It reads the model's `$hidden` and `$visible` properties only: not `makeHidden()` / `makeVisible()` on an instance, and not sensitive columns you did not list. What it does not refuse: any other column of the table, and any named scope, which receives the value as sent (strings, arrays, dates). A client that can replace a public `$filters` (Livewire allows it) can therefore filter on every column the model does not hide, and call every scope. When that matters, either use [`WithUrlFilters`](#filters-in-the-url--withurlfilters), whose declared keys are such an allow-list enforced on every update, or pass `filter()` only the keys you allow, e.g. `filter(Arr::only($this->filters, ['search', 'status', 'dates']))`, and keep scopes safe to call with arbitrary input. Don't mark a `$filters` that atom's table controls bind to (`wire:model="filters.search"`) as `#[Locked]`: Livewire then refuses every update from them, so search, filter selects and chips stop working. `#[Locked]` only fits a `$filters` the server sets and no `wire:model` touches.

### `Request` (`src/Macros/Request.php`)

```php
request()->portal();                     // → 'auth' | 'admin' | 'app' | etc., derived from route name
request()->portal('admin');              // → boolean
```

### `Str` / `Stringable` (`src/Macros/Str.php`)

```php
str('foo.bar')->namespace();             // → "Foo\Bar"
str('3 months')->interval();             // → "Quarterly"
str()->initials('Tan Joon Long');        // → "TJ"
```

### `Arr` (`src/Macros/Arr.php`)

```php
Arr::pick(['xs' => false, 'sm' => true, 'lg' => false]);  // → "sm"
```

---

## Component catalog

All components live in `components/`. Open `components/<name>/index.blade.php` (or `components/<name>.blade.php`) to see the canonical `@props([...])` list. The tables below list the most-used props per component.

### Form inputs

| Tag | Notable props / subcomponents |
| --- | ------------------------------ |
| `<atom:input>` | `name`, `type` (`text`, `email`, `password`, `number`, `tel`, `color`), `label`, `caption`, `prefix`, `suffix`, `required`, `error`, `disabled` (see "Disabled controls"). A `loading` slot (text, password and number inputs) draws a spinner at the input's right edge, centred at the standard control height: `<x-slot:loading wire:loading.flex wire:target="search"><atom:icon.loading/></x-slot:loading>`. Use `wire:loading.flex`, not a bare `wire:loading` (it shows the spinner as `inline-block`, off-centre); while it shows, it takes the clear button's place. Subs: `<atom:input.text>`, `<atom:input.email>`, `<atom:input.tel>`, `<atom:input.color>`, `<atom:input.field>`, `<atom:input.prefix>`. |
| `<atom:textarea>` | `name`, `label`, `caption`, `rows` (default 3), `autoresize`, `variant="transparent"`, `disabled` (see "Disabled controls"; the transparent variant, which has no box, shows it by its subtle text). |
| `<atom:select>` | `options` — an **array** for a static list, or a **string** naming a `GetOptions` set to fetch remotely. Plus `name` (field name, not the option set), `label`, `caption`, `variant` (`native` (default), `listbox`, `filter`), `required`, `error`, `prefix`, `suffix`, `inline`; `filters`, `multiple`, `searchable`, `clearable` on `listbox`; a `multiple` select (`listbox` or `filter`) stays open while values are ticked and closes on Escape, a click outside or its trigger, and keeps its search text until it closes; `table-filter` on `native`/`listbox` registers the field as a chip in `<atom:table.filters>` (key = `wire:model`, chip name = `label`); `add` on `filter` draws the trigger as a dashed "+ Label" pill. In `<atom:table.filters chips="inline">` it is also the filter's chip once a value is set: one button ("Label is Value", a chevron, an x beside it) that opens the same menu with the value ticked; a single select closes on a pick, a multiple one stays open (as every multiple select does), reads "is any of" and names two values before it counts ("3 selected"). In a `chips="below"` bar, or in the `more` slot, the bar draws the chip and a single select's pill steps aside while it has a value. Children: `<atom:select.option>`, `<atom:select.group>`. |
| `<atom:checkbox>` | `name`, `label`, `caption`, `align` (`start`, `center`, `end`). Group with `<atom:checkbox.group>`; `variant="card"` puts the options in one bordered panel, `variant="tile"` draws a grid of selectable tiles (see below). |
| `<atom:radio>` | Same as checkbox. Group with `<atom:radio.group>`; `variant="card"` on the group puts the options in one bordered panel, and a radio's `caption` is then the muted second line under its label (`label="Yearly" caption="RM 500 a year, two months free" align="start"`: a title and a description, clickable as one). `variant="tile"` draws the group as a grid of selectable tiles instead (see below). |
| `<atom:toggle>` | `name`, `label`, `caption`, `disabled`. Group with `<atom:toggle.group>`. |
| `<atom:slider>` | Range slider on a native `<input type=range>`. `name`, `label`, `caption`, `min` (0), `max` (100), `step` (1), `value`, `bubble` (value shown on interaction), `labels` (min/max at track ends), `required`, `disabled`. `wire:model` binds via `x-modelable`. |
| `<atom:rating>` | Star rating input + display. `name`, `label`, `caption`, `count` (5), `value`, `half` (half-step selection), `readonly` (display a fixed/average value), `disabled` (dimmed, no pointer or keyboard, no tab stop; also from a disabled `<atom:form>`; wins over `readonly`), `clearable` (re-click resets to 0), `icon` (swap the star for any atom icon). `wire:model` binds via `x-modelable`. |
| `<atom:date-picker>` | `name`, `variant` (`date`, `range`, `calendar`), `label`, `caption`, `inline`, `prefix`, `suffix`, `timezone`; `timezone="Asia/Kuala_Lumpur"` (an IANA name) makes the picker work in that zone instead of the browser's: the label, the highlighted day, a picked day, the range presets ("Today", "Last 7 Days", "This Month"...), a typed date and, with `time`, the time of day are all the zone's. Pass the zone the server reads the days in, `Carbon::getLocalTimezone()` (the user's `timezone`, else `config('atom.timezone')`), so a viewer on a laptop set to another zone still picks the days the server filters on: with `time` off the server reads a picked day as that day in `getLocalTimezone()`, so a `timezone` prop that differs from it (`config('app.timezone')` when the app sets no `TIMEZONE`, say) picks days that a DATETIME column then reads as other ones. Do not pass `config('app.timezone')` on its own. Unset, or a name the browser does not know, it stays the browser's zone (no error). **What the value is:** with `time` off, a picker never invents a time of day and never drops one it was given. A range writes the days picked, `2026-09-01 to 2026-09-30` (not two instants of the viewer's midnight, which lose the zone), and a single picker writes `2026-10-31` when a day is picked or typed into an empty field or one holding a `Y-m-d`; a single picker that already holds an instant keeps its time of day and stays an instant. With `time` on the value is an ISO instant, as it was. A single picker bound to a `date`-cast Carbon property is handed an ISO instant, and a picker holding an instant keeps its time of day when re-picked, so the day-before bug east of UTC remains for edits of existing records: serialise the property as `Y-m-d` (`->toDateString()`). Seed a date-only picker with `->toDateString()` (a range with `"{$from->toDateString()} to {$to->toDateString()}"`), never `toIso8601ZuluString()` of a date: that is an instant, and a `Y-m-d` end on the server is a whole day in the viewer's zone. An old instant (a bookmarked link, a saved filter) is still read, and shows the same days. A value with no offset (`2026-09-01`, `2026-09-01T09:30:00`) is a time on the clock in the zone, not the browser's. Two edges: Pikaday's "today" ring is the browser's day, and the time of day (only that, not the day) of a value that falls in the hour the BROWSER's own clock skips when its daylight saving starts shows an hour later and an edit there moves it by that hour, because the picker lays the zone's clock out on the browser's. A name the browser does not know is reported once with `console.warn` and the picker uses the browser's zone. `add` on `range` draws the field as a dashed "+ Placeholder" pill; with `chips="inline"` it is the chip once a range is set ("Placeholder is 01 Apr 2026 to 30 Apr 2026", an x beside it), and opens the same calendar panel to change it. Subs: `<atom:date-picker.date>`, `<atom:date-picker.range>`, `<atom:date-picker.calendar>`. The input also takes a typed date, committed on blur or Enter: the display format (`01 Oct 2024`), day-first numerics (`01/10/2024`) or ISO; a range as `from - to` or `from to to`. An entry that does not parse is put back, never sent. |
| `<atom:time-picker>` | `name`, `label`, `caption`, `invalid`, `inline`, `timezone`; `timezone` (an IANA name, as on the date picker) makes a full date-time value (an ISO instant, as the date picker's `time` model holds) read and write the hour and minute as the clock in that zone, which `<atom:date-picker time timezone="...">` passes on by itself. A bare time (`09:30:00`) is never converted. |
| `<atom:uploader>` | `label` (default `Upload`), `variant`, `size`, `disabled` (also from a disabled `<atom:form>`: the file input is really disabled, so no chooser opens from the button or a slotted trigger; the dropzone ignores a drop). A default slot **replaces** the upload button (your own trigger); the `end` slot (`<x-slot:end>`) adds content beside the button and the cancel control and keeps the button: a size or type hint. `<atom:input type="file">` forwards both slots. Drop variant: `<atom:uploader.dropzone>`, with the same two slots (`end` is drawn under the zone). |
| `<atom:tiptap>` | Tiptap rich text. `name`, `label`, `caption`, `readonly`, `autofocus`, `variant="transparent"`, `placeholder`, `toolbar`, `mention`. Many sub-buttons under `<atom:tiptap.toolbar.*>` and contextual menus under `<atom:tiptap.menu.*>`. `<atom:editor>`, `<atom:editor.chat>` and `<atom:editor.content>` are gone: they were aliases of `<atom:tiptap>`, `<atom:tiptap.chat>` and `<atom:tiptap.content>`. |
| `<atom:prose>` | Typography for text that is read inside something else (a message bubble, a card): the same wrapper as `<atom:tiptap.content>`, with the first and last block flush against the box. `size="sm"` is the chat-bubble step. One of three sources: `markdown` (a string, converted and sanitised: see "Markdown in a message"), `content` (stored Tiptap JSON or HTML, through `Content::render()`) or the slot (your own markup, printed as written). Put it in `<atom:timeline.item kind="message">`'s slot for an assistant's reply. |

### Selectable tiles

`variant="tile"` on `<atom:radio.group>` or `<atom:checkbox.group>` draws the group as a grid of boxes, one per `<atom:radio>` or `<atom:checkbox>`: pick one (a plan) or pick many (extras). A tile is the option's `<label>` with its dot or tick over the top end and its `label` and `caption` as the body, or any slot instead (an image, a price).

```blade
<atom:radio.group label="Plan" variant="tile">
    <atom:radio wire:model="plan" name="plan" value="starter" label="Starter" caption="RM 50 a month"/>
    <atom:radio wire:model="plan" name="plan" value="custom">
        <div class="font-medium">Custom</div>
        <div class="text-2xl font-semibold">RM 999</div>
    </atom:radio>
</atom:radio.group>

<atom:checkbox.group variant="tile" role="group" aria-label="Extras">
    <atom:checkbox wire:model="extras" value="gift" label="Gift wrap" caption="RM 5"/>
</atom:checkbox.group>
```

- **The inputs are native.** Each tile keeps a real, visually hidden `<input>`, so Tab enters a radio group once and its arrow keys move the choice (give the radios one `name`), Space toggles a checkbox, and `wire:model`, `x-model`, `name` and a form post work as on a plain radio or checkbox. A screen reader reads the tile's label and caption as the control's name; a radio group with a `label` is named by it, and a checkbox group (it has no label of its own) by `role="group"` and an `aria-label`.
- **The grid.** Columns are at least 12rem wide and wrap by the room (one on a phone). `grid-cols-*` and `gap-*` on the group win over the default.
- **States.** The checked tile is ringed in the accent; keyboard focus rings the tile (a click does not); a group error or a checkbox's own `error` draws the danger border; a disabled tile (its own `disabled`, its group's or a disabled `<atom:form>`'s) is sunken and takes no click. `align` has no effect on a tile, and a tile's `caption` and slot keep clear of the indicator.
- **Tag syntax only.** The tile is drawn for `<atom:radio.group variant="tile">` and `<atom:checkbox.group variant="tile">`; the group tells its options through the tag compiler, so `<x-atom::radio.group variant="tile">` draws a plain group. A `variant` on some other component around an option is not read, and a Livewire child inside a tile group draws plain options.
- **Not for actions.** A grid where a tap adds to a cart or runs a handler is not a selection: draw it with `<atom:button>`s.

### Disabled controls

Every form control takes `disabled`, and a `<atom:form disabled>` passes it down to the fields inside, so a locked record is one attribute.

- **Own `disabled`.** A control that has `disabled` is really disabled: not focusable, no tab stop, it writes nothing to its model on any gesture (mouse, keyboard, paste, drop, a preset, a clear), and it is left out of a native post. A text field is drawn sunken with the faint border and subtle text; a choice control (checkbox, radio, toggle, slider, rating) is dimmed.
- **In a disabled form.** The fields are drawn exactly as a field with its own `disabled`, but a text field is `readonly` rather than `disabled`, so its value stays selectable and copyable and its links stay clickable; the choice controls and pickers are `disabled`. The form dims nothing itself (labels, headings and the rest of the content stay at full strength), drops `wire:submit` and cannot be submitted, and a bare `type="submit"` button inside is `disabled` (a submit with its own `wire:click` or `x-on:click` is an action and stays live, as does every other button: a download or refresh button works in a read-only record).
- **A control's own `disabled` wins, in both directions.** `:disabled="false"` makes one control editable inside a disabled form, and `disabled` on a control in an enabled form still disables it. A control that changes the view rather than the record (a toggle that switches a layout, a filter in a table bar) needs `:disabled="false"` in a disabled form. A wrapper with `:disabled="false"` ends the inheritance for everything inside it.
- **A Livewire child component does not inherit.** A form's `disabled` reaches the components its own template renders, not a child component with its own render cycle: give the child `:disabled="$locked"`.
- **A host's `readonly` is not a disabled state.** `<atom:input readonly>` keeps the enabled look and its native meaning.
- **Tiptap and the chat composer** honour `disabled` and a disabled form: the editor cannot be typed in, and its toolbar, bubble menus and the chat's format, attach and send buttons are hidden (its text stays selectable and its links open). A server or `x-model` push still displays. A morph that makes an editor `readonly` or `disabled` takes effect, and the toolbar is there even when the first render was read-only. A host `readonly` alone locks the editor the same way (no bubble menus, no commands, a drop is cancelled; `<atom:tiptap.chat readonly>` locks the composer) but is not drawn disabled. A host `toolbar` slot that calls `editor().chain()...run()` directly bypasses the lock and must check it itself.
- **The date range, the select filter, the uploader and the colour input** honour them too: a range and a select filter do not open, and the uploader opens no file chooser.
- **What a stylesheet or script can read.** A disabled control prints `data-atom-disabled="self"` or `data-atom-disabled="inherited"` (the form's), and its client code reads that at event time. Use it in a test or a selector instead of a class or an `aria-disabled` on a wrapper.
- **A table bar's controls inherit too.** A disabled control's chip in `<atom:table.filters>` has no remove x, and "Clear all" leaves a disabled control as it is.

### Buttons & links

| Tag | Notable props |
| --- | ------------- |
| `<atom:button>` | `type` (`submit`, `delete`), `variant` (`primary` the solid accent, one per view; the default, bordered; `ghost`; `link`; the tones `danger`, `warning`, `success`, `info`; `accent` is the old name of `primary`; `facebook`, `google`, `linkedin`, `whatsapp`, `telegram` are the default tier with the brand's icon), `color` (for `ghost`), `size` (`xs`, `sm`, `md`, `lg`, from the control height), `block` (full width; a long plain-text label truncates with an ellipsis and keeps its icons, and `class="justify-between!"` (the `!`: a plain `justify-between` loses to the button's own `justify-center`) puts the label left and the suffix icon at the right edge), `href`, `icon`, `iconSuffix`, `inverted` (the tone's tint), `newtab`, `tooltip` (wraps the button in `<atom:tooltip>`; on a slotless icon button it is also the `aria-label` unless you pass one, so the name is announced once, and on a labelled button it is a description; no position or `kbd`, use `<atom:tooltip>` for those; the button sits inside a wrapper box, so on a tooltipped button its `class` (margin such as `ml-auto`, `flex-1`, `shrink-0`, `order-*`, `self-*`, `col-span-*`, `hidden` and `max-sm:hidden`) and `x-ref` act on the inner button, not the wrapper: put layout classes on an element around it; hide one with `@if`, not `x-show` or a hiding class, which leave the empty wrapper (and its flex gap); a tooltipped button inside `<atom:button.group>` loses the joined corners, so use `gap`; the wrapper takes the button's `wire:key`; `<atom:form.actions bar>` grows a tooltipped submit on a phone as it does a plain one). Wraps `wire:click`. `confirm` asks first, in the tone of `variant` (`warning`, `danger`, `success`): bare `confirm` asks "<label>?" and repeats a plain label of 40 characters or fewer on its button, a string is the heading, an array takes `heading`, `subheading`, `message`, `buttonConfirm`, `buttonCancel`, `passphrase` (`phrase`), `password`, `reason`, `reasonLabel`, `reasonPlaceholder` and `variant` (`html` is not taken). The click is stopped before every handler and runs again once the dialog is accepted, so `wire:click` (with its loading state), `x-on:click`, `href` (`wire:navigate`, `newtab`) and `type="submit"` run only then; Cancel runs nothing, and a disabled button never asks. After Cancel or Escape on an item of a menu, the focus goes back to that menu's trigger (found again when the dialog closes, so a re-render that replaced the trigger still gets it; nothing moves it when something else already has the focus). A `wire:navigate` link is gated too (its mousedown and Enter are stopped, as Livewire navigates on them); a middle click or a Ctrl, Meta or Shift click on a link asks, then opens a new tab; the browser's context menu "Open link in new tab" cannot be gated. Until Accept the click reaches no other window or document listener, and Livewire's own `wire:confirm` on the same element would show a second, native dialog: use one. The button hears `confirmed` (`detail`: `password`, `passphrase`, `reason`, not bubbling, unlike the delete handler's) first. `type="delete"` always confirms, in danger with the delete wording and the bulk count: with no action of its own it calls `$wire.delete()`, with a `wire:click`, `x-on:click` or `href` that runs after Accept; `:confirm="false"` opts out. Use `<atom:confirm.trigger>` for any other element, not both on one. `type="submit"` and `"delete"` add no icon: pass `icon=`. |
| `<atom:button.group>` | Layout helper for adjacent buttons. |
| `<atom:link>` | `href`, `icon`, `iconSuffix`, `variant="accent"`, `newtab`, `rel`. The accent ink (4.5:1 on the canvas, a card and a callout of each tone) with a solid underline. |
| `<atom:action>` | A button or a menu item that the surface it sits in places for you (design rules, phase 5). Written where a button or a `<atom:menu.item>` was, in a slot a surface reads: `<atom:page.header>` (`primary`, `actions`, `menu` and the default slot), `<atom:table.toolbar>` (the default slot, `actions`, `end` and `menu`), `<atom:table>`'s bulk bar (`checked` and `checked-menu`), `<atom:card>` and `<atom:panel>` (`actions` and `menu`) and `<atom:table.actions>` (its slot) place them. Props: `label` (plain text, a lang key or a `[key, replacements]` pair, translated once, so record data is safe; markup goes in the slot instead; one of the two is required, not both), `icon`, `priority` (`primary` the screen's next step, `normal` frequent, `low` a utility; left out, the slot gives it: `primary` slot primary, `menu` low, any other normal), `tone` (`warning`, `danger`, `delete`), `confirm`, `href`, `newtab`, `passphrase`. A toned action asks before it acts, in its tone (`:confirm="false"` opts out), and is never a visible button (but for the bulk bar's pinned one), nor the header's primary even with `priority="primary"`: it goes to the menu, after a separator, warning then danger last. Every other attribute (`wire:*`, `x-on:*`, `disabled`, `data-*`, `class`, `wire:key`) lands on the one element the action becomes. `variant`, `color`, `size`, `type`, `inverted`, `block`, `social` and `tooltip` throw: the surface sets the look; so do an `Htmlable` label (markup goes in the slot), an action inside an action, an icon-only slot with neither `label` nor `aria-label` (an `<img alt>` or an element with an `aria-label` in the slot is a name), and an empty label: a blank record field throws, so guard an optional name with `@if`. A header takes two buttons (one with `size="sm"`) and one primary (none with `size="sm"`, nor beside a `primary` slot of your own), a toolbar two ghost buttons, a bulk bar three buttons and the first `tone="delete"` or `"danger"` one that is not `low` pinned after them, a card or panel one (a link for an `href`), and a row none (every action is a row of its ⋯); your own `<atom:button>`s and items in the same slots keep working and print first. Use `@if`, never `x-show`, around an action; a wrapper (`<atom:tooltip>`, `<atom:confirm.trigger>`) around one is left behind. An action no surface takes draws nothing and is logged once; markers are per request, so a cached or minified slot that drops or reuses an HTML comment loses its actions. It is not an `App\Actions` class and runs none. |

An `href` is only followed if it is `http`, `https`, `mailto`, `tel`, `sms` or scheme-less; see [Upgrading to 3.29.13](#upgrading-to-32913).

### Display & typography

| Tag | Notable props |
| --- | ------------- |
| `<atom:heading>` | `size` (`xs`, `sm`, `default`, `lg`, `xl`, or `<n>px`) — each size sets both a font size and a weight. `level` (`1`..`6`) renders a real `<hN>` instead of the default `<div>`; see **Heading levels** below. |
| `<atom:subheading>` | Same as heading, smaller / muted. |
| `<atom:caption>` | Small muted text. |
| `<atom:label>` | `icon`, `align`. |
| `<atom:kbd>` | Keyboard-key caps, 20px high on the sunken fill with a strong hairline. `keys` (space/`+`-separated, maps `cmd`→⌘, `shift`→⇧, `alt`→⌥, `ctrl`→⌃, `enter`, `esc`, arrows, …); or a single cap from the slot: `<atom:kbd>Esc</atom:kbd>`. |
| `<atom:avatar>` | `src`, `name`, `initial`, `square` (default `true`), `size` (`xs` 24px, `sm` 28, default 34, `lg` 48, `xl` 64). Initials sit on the neutral tone with a hairline; a stack (`<atom:avatar.group max="3">`) rings each avatar in the surface colour. |
| `<atom:badge>` | A borderless pill on the tone tokens (4.5:1 or more in both themes). `status` (enum-aware), `size` (`xs` 18px, `default` 22, `lg` 26), `icon`, `color`, `label`. `color` is a tone (`neutral` (default), `info`, `success`, `warning`, `danger`, `accent`), `black` (a solid pill), a colour name that maps to a tone (`blue`/`sky`/`cyan`/`indigo` info; `green`/`emerald`/`teal`/`lime` success; `yellow`/`amber`/`orange` warning; `red`/`rose` danger; `purple`/`violet`/`fuchsia`/`pink` accent; `gray`/`zinc`/`slate`/`stone`/`white` and any unknown name neutral) or a strict hex (`#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa`: the tint and ink are read from it). A state written as a word with a dot is `<atom:status :value>`; `status` here is for a type or tag enum. Group: `<atom:badge.group>`. |
| `<atom:card>` | A box: a fill and a hairline at the panel radius, 16px of padding, no shadow. `inset` (no padding), `subtle` (the sunken fill), `divided` (hairlines between child divs), a `cover` slot, `variant` (`stats`, `chart`), `data`, `indicator`, `trend`, `color`. On the default variant `heading` (a string through `t()`, or a `heading` slot for markup) draws the box's title, small and muted, at `level` 2, 3 or 4 (default 2), with an `actions` slot (one link or ghost button) and a `menu` slot (`<atom:menu.item>`s behind a ghost ⋯) at the end of the row; write them as `<atom:action>`s and atom places them: the first untoned `normal` one is the visible action (an `<atom:link>` for an `href`, else a ghost `xs` button), the rest and every toned one are rows of the ⋯, and an action in the body, `heading` or `footer` draws nothing; the row is drawn only with one of the three, keeps the card's 16px on an `inset` card and is the first row of a `divided` one. The ⋯ is named "More actions for" and the title. The row's 12px to the body yields to a `grid` or `flex` card's own `gap-*` and to a `space-y-*` on the card, so a card that already spaces its children keeps its own spacing. In a modal or a slide-over whose `page.header` is level 2, pass `level="3"`. The `stats` and `chart` variants print `heading` as their own label. |
| `<atom:panel>` | The box a list lives in: no padding of its own, edge to edge, and it clips (`overflow-clip`, never `overflow-hidden`: that would make it a scroll container, and the table's pager, pinned to the bottom of the screen while the table runs past it, would stick to a box that never scrolls). `heading` (a string through `t()`, or a `heading` slot), `level` (2, 3 or 4, default 2), `count` (printed as given, beside the title), and the `actions` and `menu` slots draw one heading row over a hairline, only with one of them (write their buttons and rows as `<atom:action>`s: the first untoned `normal` one is the visible action, a link for an `href` else a ghost `sm` button, the rest and every toned one are rows of the ⋯); a `count` with no heading, actions or menu draws nothing (the row needs one of the three); in a modal or a slide-over whose `page.header` is level 2, pass `level="3"`; `padded` pads the default slot (the body, unpadded otherwise: `<atom:table frameless>`, `<atom:table.views>`, `<atom:table.toolbar strip>`); a `footer` slot is a muted, wrapping row under a hairline in tabular figures. The title lines up with the first table column. |
| `<atom:chart>` | Standalone ApexCharts chart. `type` (`bar`, `area`, `trend`), `data` (bar/area: `label`/`value`/`tooltip` rows; trend: plain number array), `color` (a tone: `success`, `danger`, `warning`, `info`, `accent`, `neutral`; the names `red`/`green`/`orange`/`gray` and the like still read as theirs; or `#hex`; the accent when none), `max` (`['value'=>, 'label'=>]` goal line), `min`. The chart is as tall as its own box, whatever holds it: default height `h-64` (`h-16` for trend); an `h-*` class on the tag sets it, and `class="h-full"` makes it fill a box of yours (`<div class="h-48"><atom:chart class="h-full" .../></div>`). Before beta.18 the chart took the height of its parent instead, so a wrapper was needed; a wrapper that supplied the height (`<div class="h-8"><atom:chart type="trend" /></div>`) now overflows until the chart gets `class="h-full"`. A Livewire re-render keeps a drawn chart but does not update its data: give the chart a `wire:key` that changes with the data so the element is replaced. |
| `<atom:callout>` | A tone's tint with a hairline of its ink, a 16px icon and the heading in the ink; the text stays the foreground. The ink is on the callout's own icon only: an icon in a button of `actions`, or in the body, keeps the colour of what it sits in. `icon`, `heading`, `content`, `variant` (`info`, `success`, `warning`, `danger`, `error`, `accent` (the brand tint, for a decision the reader has to take, with a flag as its default icon); none is neutral), `closeable`. Slot `actions` is a row of buttons under the text (a decision box: "Send back", then the primary last); it takes the same contrast in every tone. |
| `<atom:skeleton>` | Loading block on the strong hairline token; it pulses only for a viewer who has not asked for reduced motion. |
| `<atom:placeholder-bar>` | `size="100%x20px"`. |
| `<atom:progress>` | A 6px pill track (4px at `size="sm"`) filled with the accent ink, or a tone's ink. `value` (default 0, read as a percent of `max`) and `max` (default 100), `variant` (`success`, `warning`, `danger`, `info`), `size`, `label` (`true` for the percent, or a string), `indeterminate` (stands still under reduced motion). `job` (a `JobProgress` from `$this->jobProgress()`) turns it into a queued job's progress, with `poll` and `download` and an `end` slot, see [Job progress](#job-progress). |
| `<atom:pagination>` | A standalone pager for a Livewire paginator. `paginator`, `simple` (prev and next only), `summary` (default `true`), `sticky` (default `false`: pins the bar to the bottom of the screen, as the table's pager does), and a `rows` slot (drawn between the summary and the page links when there is more than one page; the table's rows-per-page menu). Every cell is control-high (28px, 40 on touch) with tabular figures; the current page sits on the neutral fill and carries `aria-current="page"`. The table's own pager is this component, pinned, with the rows menu in `rows`. |
| `<atom:empty>` | `kind` (`first-use`, `no-results` (default), `error`, `done` (a cleared work queue: a success-toned check and "All caught up"; no next step needed)), `icon`, `size` (`sm`), `subtle`, `heading`, `subheading`. Slot `action` holds the next step; a default slot replaces the heading and subheading. The large state draws its icon in once (CSS only; not at `sm` or `subtle`, not under `prefers-reduced-motion`). |
| `<atom:status>` | `value` (a backed enum, or an array or object with `label` and `color` or `tone`: the tone is the enum's `tone()`, else its `color()` mapped to a tone, green success, yellow warning, red danger, blue info, gray neutral, anything else neutral; the word is its `label()`, printed as text), `tone` (`neutral` (default), `info`, `success`, `warning`, `danger`, `accent`), `label` (or the slot), `running` (pulses the dot; still under `prefers-reduced-motion`). A dot plus a word: the word is always printed. |
| `<atom:stat>` | One figure of a totals strip. `label`, `value` (or the slot), `prefix` (a small currency), `delta` (`+12%`, `-3`: up or down from the sign, with an arrow and a hidden word; a zero, signed or not, is flat. A digit must follow the optional sign straight away, so `-.5%`, `−RM 200`, `n/a` and `new` print as plain text with no direction), `inverse` (a fall is the good news), `breakdown`, `tone` (`danger`, `warning`, `success`: tints the value), `href` (a clickable filter, through `safe_url()`), `trend` (a list of numbers: a 32px sparkline under the sub line, success when the delta is good, danger when bad, `inverse` flips it, neutral with no direction; hidden from assistive tech, so keep the figure and the delta; fewer than two numbers draw nothing). Sized by its content. Group: `<atom:stat.group>`, the outlined strip that wraps two to a row on a phone. |
| `<atom:timeline>` | A timeline of one `kind`: `event` (a record's activity: a dot in a `tone` on a spine, what happened, who and when, an optional `status` and a folded `detail`), `step` (a numbered spine of `done`, `current`, `pending` and `failed` steps; each step's body folds away unless `:collapsible="false"`) `path` (a horizontal path of stages for a record that moves through them: one segment per item, each `done`, `current`, `pending` or `failed`, with a title and a muted line of its `time` and its `actor`; the current one is tinted, and the strip stacks as a column when its own box is narrower than 42rem) or `message` (two speakers, yours at `side="end"`, with an optional `composer` slot as the last row). Items are `<atom:timeline.item>`: `title`, `body` (or the slot), `actor`, `time` (a string, or a `DateTimeInterface` shown in the viewer's timezone; pass a date with no time as a `Y-m-d` string), `tone`, `status`, `state`, `open`, `speaker`, `side`. Every string prints as text; `label` names the list. |
| `<atom:profile>` | `name`, `avatar`, `email`, `size`. An avatar, the name in the foreground and the email in the muted token. |
| `<atom:icon.*>` | 200+ icons. Examples: `<atom:icon.check/>`, `<atom:icon.arrow-left/>`, `<atom:icon.delete/>`. Browse `components/icon/`. |
| `<atom:logo.*>` | Payment / brand marks: `apple-pay`, `fpx`, `google-pay`, `ipay88`, `master`, `senangpay`, `stripe`, `tng`, `visa`. |

#### Heading levels

`<atom:heading>` renders a `<div>` unless you pass `level`, because most headings in an app UI are card titles, stat labels and table captions — visual, not structural. `size` and `level` are deliberately independent: size is how big it looks, level is where it sits in the document outline.

`<atom:layouts.sidebar>` (and `<atom:layouts.header>`) supplies the page's `<h1>` itself, from its `title` prop — visually hidden, since the visible title comes from `<atom:breadcrumbs>`, which is a `nav` landmark and emits no heading element. So you do **not** need an `<h1>` in the page body; start at `level="2"`.

Pass `level` where a section genuinely nests, and leave it off elsewhere:

```blade
<atom:layouts.sidebar title="Checklists">   {{-- gives the page its <h1> --}}
    <atom:heading size="lg" level="2">Vehicle details</atom:heading>
    <atom:heading size="default" level="3">Tyres</atom:heading>

    <atom:card>
        <atom:heading size="lg">Revenue</atom:heading>   {{-- a card title: no level --}}
    </atom:card>
</atom:layouts.sidebar>
```

A suggested mapping when a heading *is* structural: `xl` → `level="1"` (only outside the sidebar layout), `lg` → `2`, `default` → `3`, `sm`/`xs` → `4`.


### Feedback & overlays

| Tag | Notable props |
| --- | ------------- |
| `<atom:modal>` | `name` (required for `atom()->modal($name)` to find it), `inset`, `dismissible`, `escapable`, `closeable`. Trigger via `<atom:modal.trigger name="...">` or `$this->modal('name')->show()` from PHP. `:escapable="false"` holds wherever the focus is (on `<body>` after a morph removed the focused button, in a select); a dialog the browser closes by itself (Escape, `<form method="dialog">`, `close()`) is reset like any other close and fires `closed`. Escape closes an open dropdown or other popover inside the modal first, and the modal on the next press. An open modal is closed before a `wire:navigate` page swap, without firing `closed`. |
| `<atom:alert>` | Window-bound. Triggered by `atom()->alert(...)`. Config keys: `heading`, `subheading`, `message`, `variant`, `button`, `onDismissed`. |
| `<atom:toast>` | Window-bound. Triggered by `atom()->toast(...)`. Config keys: `message`, `variant` (`success`, `warning`, `danger`), `delay` (default 3000), `position` (`top`, `bottom`, `center`), `align`. A bottom toast sits above a pinned save bar that is on screen (`form.actions bar`), so it never covers Save. |
| `<atom:confirm>` | Window-bound. Triggered by `atom()->confirm(...)`. Supports `password`, `passphrase` (Confirm accepts only that exact text, surrounding whitespace ignored, and shows an error otherwise; `onAccepted` gets the trimmed text), optional reason field. Wires `onAccepted` / `onRejected` to Livewire methods. The passphrase check runs in the browser only, so a Livewire `onAccepted` that does anything destructive must compare the `passphrase` it receives itself. |
| `<atom:tooltip>` | `interactive`, `position` (`top`, `bottom`, `left`, `right`), `align` (`start`, `center`, `end`), `content`, `kbd`, `toggleable`. Shows on hover and keyboard focus and describes its trigger through `aria-describedby` (added to the trigger's own, left out when the trigger's `aria-label` already says the same words, and not shown while the trigger's menu or dropdown is open). `<atom:button tooltip="...">` wraps itself in one. |
| `<atom:dropdown>` | `position` (`bottom`, `top`), `align` (`start`, `end`), `locked`, `remote` (a menu printed once for triggers elsewhere in the page, as `layouts.sidebar`'s account menu: its slot is the menu alone, and each trigger is a `<button data-atom-dropdown-remote aria-controls="<the menu's id>">`; the one pressed last is the menu's trigger, and `data-atom-dropdown-placement="bottom-end"` on it sets its placement). |
| `<atom:context-menu>` | Right-click menu opened at the cursor. `locked`. Default slot = the right-clickable target; `<x-slot:menu>` holds `<atom:menu.item>`s. Reuses `<atom:menu>`. |
| `<atom:lightbox>` | Image lightbox; click any `<img>` inside to zoom. |

The four window-level overlays (`alert`, `toast`, `confirm`) are usually dropped **once** in your root layout — drop them in `<atom:layouts.sidebar>` or near `<atom:html>` and dispatch from anywhere.

### Layout & navigation

| Tag | Notable props |
| --- | ------------- |
| `<atom:form>` | `inset`, `disabled` (a read-only form: see "Disabled controls"), `novalidate` (default `true`: the form is `novalidate`, so a `required`, `type="email"`, `min` or `pattern` on a field never stops the submit with the browser's own bubble and atom's inline errors and error toast always show; the server rules are the validation, and the `required` asterisk still comes from the `required` prop; `:novalidate="false"` gives the browser's validation back), `marker` (which fields a form marks: `required` (default) draws the asterisk on a field with `required`; `optional` draws no asterisk and a muted "(optional)" at the end of the label of every field that is not `required`, so the accessible name carries it. The note is one translation key, `"(optional)"`, and is not added again when the label already ends with it (surrounding space ignored); a label that is `HtmlString` markup always gets it. It reads the same `required` prop the asterisk reads, so a form that never sets `required` gets "(optional)" on every field: use it where most fields are required and say so. A field that is required only through `aria-required`, `x-bind:required` or a native `required` set by hand reads as optional too. It marks every labelled field (input of every type, textarea, the selects, date and time pickers, radio group, editor) and not a lone checkbox or toggle, a `label` slot, a table filter (a `table-filter` select, anything in `<atom:table.filters>`) or the chat composer. `config('atom.form.marker')` sets the default for every form and for a field outside one; the tag's own `marker` wins, a value is read in any case, and one that is not `required` or `optional` falls back to the config default. The mode reaches the fields written inside the `<atom:form>` or `<atom:form.modal>` tag: not a field a Livewire child component or an `@island` draws when the form is outside it (it reads the config on its first render and after each update, so a child or island that needs the other mode draws its own `<atom:form marker>`), and not a form written as `<x-atom::form>`. Atom publishes it under a key of its own, so a component of yours with a `marker` attribute does not change it), Wraps form, handles auto loading state on submit. |
| `<atom:form.section>` | One section of a form or settings page: `heading`, `subheading`, `layout` (`aside` (default): a 220px label column beside the fields from 768px, above them below that; `stacked`: always above, for a slide-over or modal), `level` (heading level, `2`; use `3` in a modal), `variant` (`danger`: the danger zone at the end of a settings or edit page, with the heading in the danger ink and the fields in a danger hairline box; at most one, and last). The fields sit in a grid of two columns once their own box is 448px wide (`class="@md:col-span-2"` on a field spans the row). A hairline and the form's gap separate sections. Slot `footer`: a right-aligned row for a section that saves on its own. |
| `<atom:form.actions>` | The form's footer. `sticky` pins it to a modal or slide-over (what `form.modal` draws); `bar` makes it the **save bar** of a page form: a card (solid surface, border, the panel radius, the pop shadow) sticky 0.75rem above the bottom of the screen, as wide as the form's sections, that ends the page 0.75rem above the bottom (it takes the page's bottom room as a negative margin). Slot `start` holds live totals (a `<b>` or `<strong>` in it is the figure); `dirty` adds a muted "Unsaved changes" after it, shown only while the form has changes that were not saved (on a Livewire form its `wire:model` values against the last save, so typing and deleting is clean again; the `input`/`change` events of a control with no `wire:model` and of a plain form; cleared only by the form's own submit action, or an action started from a button in the actions bar, when it succeeds; any other request, a plain non-atom `<form wire:submit>` and a save that an Alpine `fetch`es do not clear it). The buttons are at the end (full width on a phone), and the submit is the screen's one primary action. A lone child of a plain or `sticky` footer sits at the end (CSS `:only-child`, which counts hidden `x-show` siblings too). |
| `<atom:form.modal>` | `name`, `cols` (`auto`, `1`, `2`, `3`), `submit` (Save label), `method` (the component method the form calls, `submit` by default: `method="saveDomain"`; a name that is not a plain method name falls back to `submit`), `dismissible`, `escapable`, `closeable`, `novalidate` (default `true`, as on `<atom:form>`; `:novalidate="false"` gives the browser's validation back), `marker` (as on `<atom:form>`). The width derives from `cols` (`1` is `max-w-xl`, `auto` and `2` are `max-w-2xl`, `3` is `max-w-4xl`); a `w-*` or `max-w-*` class on the tag (`class="w-[28rem]"`, `class="sm:max-w-lg"`, not `min-w-*`) replaces it at every size, so a width that only applies under a variant needs its base too (`w-full md:w-96`, `max-w-md md:max-w-lg`). Modal + form + sticky bar: Save on the left, and on the right the optional named slots `actions` (anything that should stay visible while the form scrolls, e.g. a running total) and `delete`, in that order, and `start` (a Delete button or a status line at the footer's start: Save then moves to the end of the bar, last, after `actions` and `delete`; put Delete in `start` to keep it away from Save). With only `delete`, or neither, or a `start` slot of nothing, the markup is unchanged. |
| `<atom:table>` | `empty`, `paginate`, `maxRows` (array of row options), `skeleton`, `trashed`, `selectAll`, `stickySelection`, `rowsToggleWhenSelected` (default `false`; see [Rows that tick while rows are selected](#rows-that-tick-while-rows-are-selected)), `frameless` (no outer box: for a table inside an `<atom:panel>`, which clips, with the saved views and toolbar above it), `persistKey` and `columnsState` (see [Hiding table columns](#hiding-table-columns)), `stickyPager` (default `true`: the bottom pager is pinned to the bottom of the screen, or of a dialog, while the table runs past it, and sits in place at the end; a page with a save bar keeps it in flow), `stickyCheckedBar` (default `false`: the checked bar, "N selected" and the bulk actions, stays under the shell's bar while the page scrolls past the table). Slots: `columns`, `rows`, `header`, `checked` (bulk-action bar; `<x-slot:checked tone="accent">` tints it with the accent-soft token and sets its text in the accent ink, framed or `frameless`; any other tone is the plain bar), `checked-menu` (`<atom:menu.item>`s: atom draws a ⋯ ghost button with the tooltip "More actions" last in the bar's group, after your `checked` buttons; a `variant="delete"` item confirms with the count; no content, no button), `footer`. Children: `<atom:table.column>`, `<atom:table.row>`, `<atom:table.cell>`, `<atom:table.checkbox>`, `<atom:table.search>`, `<atom:table.filters>`, `<atom:table.trashed>`, `<atom:table.actions>`, `<atom:table.pagination>`, `<atom:table.toolbar>`, `<atom:table.columns>` (the picker: `for`), `<atom:table.views>`. `<atom:table.filters>` takes `chips` (`below`, the default: the active filters on a row of their own under the controls; `inline`: each active filter is a sentence pill, a name, a muted operator and the value, in the same wrapping row, ahead of the controls that are not set; a control with `add` draws its own chip, which opens its menu), `overflow` and the `more` slot; its "More filters" button is a 26px pill with a sliders icon and a count of the active filters whose control sits in the slot. `<atom:table.toolbar>` takes `strip`, `trashed` and `count` (default `true`: the row count of a paginated table, "1–50 of 128", opens its end group and follows every filter, search and page change; `:count="false"` leaves it out) and `columns` (the column picker, see [Choosing columns](#choosing-columns)), and from `sm` up keeps its end group at the top end however many rows the filters take. Slots: `actions` (your own buttons, in the end group after the count; `end` is the same place under its older name and keeps working through 4.x) and `menu` (`<atom:menu.item>`s: atom draws a ⋯ ghost button with the tooltip "More actions" and the dropdown, last in the end group after `trashed`, as `<atom:page.header>` does for its own `menu` slot; no content, no button). `<atom:table.pagination>` takes `paginate`, `maxRows` and `sticky` (default `true`; the table's `stickyPager` forwards to it). `<atom:table.column>` and `<atom:table.cell>` take `numeric` (right-aligned, tabular figures: money and quantities). `<atom:table.row>` takes `href` (checked with `safe_url()`: a blocked one makes the row inert): the row is a focusable `<tr>` (`tabindex="0"`, a focus ring, still no `role`), Enter on it opens the `href` (through `Livewire.navigate()` with `wire:navigate`), Ctrl or Cmd with a click or Enter and a middle click open it in a new tab, and a click on a link, button, field (`input`, `select`, `textarea`), `<label>`, `<summary>`, a `[contenteditable]`, an element with `role="button"`, `link`, `menuitem`, `checkbox` or `switch`, any element with a `wire:click*`, `x-on:click*` or `@click*` attribute (`wire:click.prevent`, `x-on:click.outside`, `@click.stop`), or a `tabindex` inside the row stays that control's; `data-atom-row-ignore` on any other element opts it out the same way. `<atom:table.search>` is 240px from `sm` and the full row below inside `<atom:table.toolbar>`; width and margin classes on the tag (`w-*`, `min-w-*`, `max-w-*`, `basis-*`, `grow`, `shrink`, `flex-1`, `order-*`, `self-*`, `justify-self-*`, `m*-*`) size the search box and sit on its root, so `class="sm:w-96"` is its width (the default has no specificity to beat); every other class still styles the input. Driven by `$_table` state on the Livewire component. `<atom:action>` is read in `actions`, `end`, `menu`, the toolbar's default slot, `checked`, `checked-menu` and `<atom:table.actions>`'s slot (a row holds no visible button; a `tone="warning"` row action asks first, which a hand-written `<atom:menu.item variant="warning">` never did). See [Table selection](#table-selection). |
| `<atom:tabs>` | `tabs` (array), `size` (`sm`), `variant` (`button` for a segmented control; the default is a line). Child: `<atom:tabs.item>`. |
| `<atom:page>` | The padded body of a screen (a shell's `<main>` is unpadded): it fills the space its shell gives it (the top-nav shell's is the bar's 1248px), 26px above, 120px below, a 22px gap between its blocks. `width` (`narrow` is a centred 980px form column, `contained` a centred 1240px column (`--atom-page-max`), `full` the default). |
| `<atom:page.header>` | Crumbs, the title (`<h1>`, 22px) with its status beside it, key facts, actions. Props: `title`, `level` (`1`; use `2` in a modal or slide-over), `size` (`sm` for a modal or slide-over), `crumbs` (`[['label' => ..., 'href' => ...], ...]`; the last is the current page and prints as given, every other label goes through `t()`, so a parent crumb that holds record data should not contain a `|`), `facts` (strings or `['label' => ..., 'value' => ..., 'mono' => true]`; a labelled fact with a blank value stays as `Label —`, so leave it out of the array to hide it; a blank string is dropped, and `'0'` and `0` are values). Slots: `status`, `meta` (more facts), `actions`, `menu` (the overflow menu's items), `primary` (the one action for the record's current status). Where the actions go depends on what fits, not on how long the title or meta line is: the title block has a fixed flex basis of 22rem (about the 370px a title needs beside three buttons) and the actions do not shrink, so the actions sit beside the title block (bottom-aligned, the title wraps in its column) while both fit the header's width, and on a row of their own below it, at the start, when they do not. One small action stays beside the title at 480px; five do not fit at 800px. `size="sm"` has no basis: the actions share the row when they fit. The header is no longer a size container (beta.18), so it sizes like any block or flex row: a container-query class (`@sm:`...) in the `actions` slot resolves against an outer container, not the header, and inside a `flex-col items-start` parent it shrink-wraps (add `w-full`); in a flex row give it `flex-1 min-w-0`, and in a modal or slide-over use `size="sm"`, as before. A slot made only of `@if` blocks that all come out false counts as empty (no ⋯ button, no actions wrapper), also in a Livewire view. `<atom:action>` in `primary`, `actions`, `menu` or the default slot is placed by the header: two buttons (one with `size="sm"`), the rest in the ⋯ menu, one primary last. |
| `<atom:page.tabs>` | A record's sections as link tabs with counts. `tabs` (`['label' => ..., 'href' => ..., 'count' => ..., 'current' => true]`), `label` (the landmark's name). The current tab carries `aria-current="page"`. |
| `<atom:page.columns>` | A main column, an optional nav column before it and an optional rail beside it, with no breakpoint. **The `nav` slot** (`<x-slot:nav><atom:navlist>...</atom:navlist></x-slot:nav>`) is a 200px column of navigation before the main column, for a settings screen: a plain `<div data-atom-page-columns-nav>` (the navlist in it is the landmark: give it an `aria-label`, since the shell's own nav is one too), sticky under the shell's bar like a sticky rail and scrolling inside itself when it is taller than the window leaves, beside the main column from a row 768px wide (200px, the page's 22px gap) and, narrower, a row of its own above it in which the navlist is a strip that scrolls sideways (group labels and disclosures hidden, a collapsed `expandable` group still showing its items, the current item scrolled into view by the strip, never the page, on load, after `wire:navigate` and after a morph that changes it). An empty slot draws nothing; the row carries `data-has-nav` when there is one. With a rail too, the rail is beside the main column from a row of 1410px (200 + 22 + 320 + 22, over 0.4) instead of 855px. A `form.actions bar` in the main column spans nav and content while its start slot, label and buttons stay where they are in a bar with no nav (the main column sets `--atom-page-nav-offset` to the nav's width and the gap, 222px by default, while the nav is beside it, and 0 otherwise: a stacked nav, no nav, a `dialog` or `[popover]` in the main column and a rail or nav nested in it get 0; the bar's pull and its label's margin are two rules in `@layer base`, so a `px-*` of yours on the bar wins; a margin utility of yours (`ms-*`, `mx-*`) on a bar in a nav row beats the pull but not the label's margin, so add `[--atom-page-nav-offset:0px]` to the same bar and both go, and a margin utility on the `start` slot replaces the label's margin, so write `ms-[calc(var(--atom-page-nav-offset,0px)+1rem)]` or put the space inside the slot). A pinned bar would cover the foot of a tall sticky nav, so a row that holds a bar shortens the nav by `--atom-save-bar-room` (4.5rem, clearing a bar up to 4.75rem tall: set it on the row for a taller one). **The nav's numbers:** `[--atom-page-nav-width:240px]` and `[--atom-page-columns-gap:2rem]` on the tag move the nav column, the row's gap and the offset together; a `gap-8` utility moves the gap alone (the offset stays at 222px and the bar's label is then off by the difference), and the 768px / 1410px switches are fixed numbers a container query cannot take from a variable, so they follow neither. The row is a named container (`atom-page-columns`) and these queries name it, so a container of your own around the navlist does not decide the switch. **The strip rules are not overridable by a utility on the navlist** (`flex-col`, `overflow-visible`, `w-full` on it do nothing in a row narrower than 768px): they are unlayered, like the header shell's restyle, because they have to beat the utilities the navlist carries; write the strip you want as your own markup instead of a utility on the navlist. Hosts write no selector into `[data-atom-navlist-*]` and no `--atom-gutter-s` override for it (`atom:design-check` flags both: `hand-settings-nav`). **The main column and the rail.** The default slot is the main column (its blocks keep the page's 22px gap); the `rail` slot is a 320px `<aside>` with 14px between its cards: `<x-slot:rail label="Work order details" sticky>`. `label` is the aside's accessible name (printed as text; "Details" when you give none, and an `aria-label` of your own on the slot wins). `sticky` (a bare attribute, `true`, `'true'` or `'1'`; `false`, `0`, `null`, an empty string and `'false'` are off) keeps the rail 1rem under the shell's bar (`--atom-shell-bar-h`) while it sits beside the main column, and a rail taller than the window leaves scrolls inside itself (so its lower cards and their controls can be reached, by scroll or by Tab; it clips sideways, so a wide card gets no scroll bar of its own, and it keeps 6px of padding that a negative margin takes back, so a focus ring at its edge is not clipped); wrapped under the main column it is plain content of the page. **The inner-scroll switch assumes the default 22px gap and the 320px rail:** it is a container query at 855px, so with a host gap (`gap-8`, which moves the real switch to 880px) there is a band of a few tens of pixels where the rail is beside the main column without the inner scroll (a smaller gap) or wrapped under it with it (a larger one, held to the row's width), and `position: sticky` itself is the same everywhere. Where the rail sits follows the room the columns have, not the window: it is beside the main column while that keeps at least 60% of the row and the rail's 320px fits (a row of about 855px or more, so the top-nav shell and a collapsed sidebar bring it beside sooner than the sidebar shell does), and under it, full width, below that. A wide `frameless` table in the main column scrolls inside its own box and never widens the page. The layout and the sticky rules are in `@layer base`: a utility on the tag (`gap-8`) or on the slot (`class="static"`, `class="gap-6"`) wins. The tag is a size container (`container-type: inline-size`, `width: 100%`), which the sticky rules read, so inside a flex row of your own give it `flex-1 min-w-0` or `w-full`. **Two things about the tag being a size container:** a grid track of `auto` needs a width of its own (`grid-cols-[auto_1fr]` with the tag in the `auto` track makes it claim the whole row: give the track a size, or put the tag in a `1fr` one), and a container-query utility of yours (`@md:`, `@lg:`) inside the rail or the main column now measures the columns row, not the rail or the column: wrap such content in a container of its own (`<div class="@container">`). A rail slot of only false `@if` blocks draws no aside. |
| `<atom:list>` | `heading` (a 12px muted label), `scrollable` (default `true`). Child: `<atom:list.item>`. |
| `<atom:menu>` | `popover`. Child: `<atom:menu.item>`: `icon`, `iconSuffix`, `badge`/`badgeColor`, `href`, `variant`, `confirm` (as on the button: it asks first, in the `variant` tone, and closes the open menu; `variant="delete"` always confirms, with a `wire:click` of its own too, and `:confirm="false"` opts out), and an `end` slot (`<x-slot:end>Coming soon</x-slot:end>`) for plain muted text at the row's end, before the badge and the suffix icon. `disabled` makes a real disabled button, with or without an `href` (a disabled link item no longer navigates). `<atom:menu.separator>` is the hairline between groups of items. |
| `<atom:navlist>` | Nav container, drawn as a column in `layouts.sidebar` and as bar items in `layouts.header` (a group becomes a dropdown there). Children: `<atom:navlist.item>`, `<atom:navlist.group>`, `<atom:navlist.badge>`. Items carry `aria-current="page"` when current. |
| `<atom:navlist.group>` | `heading`, `expandable`, `expanded` (default `true`), `hiddenIfEmpty` (default `true`), `persistKey`. See [Remembering collapsed groups](#remembering-collapsed-groups). |
| `<atom:navlist.item>` | `href`, `icon`, `count`, `badge` (a string, or a `badge` slot that takes its own `color`), `badgeColor` (the tone of a string badge), `current`. An item is current when the **path** of its `href` is the request's path: a query string, a fragment and a trailing slash are ignored, and a `*` in the path is a pattern (`/invoices/*`). An absolute `href` counts only when its host is the request's or `APP_URL`'s (the port is ignored), so a nav served from another domain than `APP_URL` still marks its item and an external link (`https://github.com/orders`) never does; `APP_URL`'s own path prefix is stripped. An `href` with no path (`?tab=x`, `#top`, none) is never current. `:current="true|false"` overrides it. |
| `<atom:breadcrumbs>` | `heading` (default `true`), `items` (default `null`). Reads `$_breadcrumbs` populated by your `breadcrumbs()` method, unless `items` is set. **`items`** is a fixed trail for a page with no Livewire component or a fixed hierarchy (Settings, Billing): `<atom:breadcrumbs :items="[['label' => 'Jobs', 'href' => route('jobs')], ['label' => $job->number]]" />` in the shell's `crumbs` slot. It is the header's `crumbs` shape: a string is a label with no link, the first item is the root, and the last is the current page, printed as data and never translated, with its `href` ignored; every other label goes through `t()` (which splits on a pipe), and each `href` through `safe_url()` (a `javascript:` URL leaves a crumb with no link: it is drawn as plain text, like the header's, and the phone's back link goes to the nearest crumb above it that has an address, or is left out if none does). Blank labels are dropped. It is drawn by the same engine as the component's trail, so the "..." collapse, the phone's back link, the one-crumb heading and the empty bar for one crumb above a `page.header` all work (the tag also tells the layout how many crumbs it has, so the bar is left out from the first frame, as `WithBreadcrumbs` does), and it is read again after every Livewire morph, so a component that prints it can change its items. It is drawn by Alpine, so a page with no Livewire component still needs Livewire's scripts (`@livewireScripts`, or the layout that already prints them) and atom's own, or the trail stays blank. It ignores `$_breadcrumbs`, remembers nothing (a crumb returns to the `href` you wrote, not to the filters the user left with), and **must not be wrapped in `@persist`**: the persisted element would keep the first page's crumbs. Wrap it in `@persist('breadcrumbs')` so the trail survives `wire:navigate`: without it each page starts a fresh trail from its own declared crumbs, so pushed crumbs don't accumulate and a crumb (or Back) returns to the bare URL, without the query string (filters, page) you left it with. A page drills down only inside its own section: it joins the trail when its `home()` is the trail's root, and a page with another home (or the home page itself) starts the trail over from its own declared crumbs. Pages at the same level that should replace each other instead of stacking (a settings area's tabs, sibling lists) declare `->replace()`. With exactly one crumb it prints that crumb as a heading (`heading` turns this off), except on a page that has its own level-1 `<atom:page.header>`: the title is already there, so it is not printed twice (checked on every navigation and after every Livewire update). A trail of two or more crumbs is one line and never wraps: from `sm` up, when it does not fit, the middle crumbs collapse (oldest first, measured, never a fixed count) behind a "..." button after the first crumb, keeping the first crumb, the parent and the current page, and the button opens a menu of the hidden ones; only then does the current page truncate. Every crumb carries its full text as a `title`. Below `sm` it is a back link to the parent. The trail takes the room its container has, so a container of your own needs `min-w-0` (the shells' `crumbs` slot already does). |
| `<atom:calendar>` | Month, week and day calendar with a toolbar. `wire:model` binds the anchor date (`Y-m-d`); with none it is static. Props: `items` (an array, or `fn ($from, $to) => ...` for the visible window), `views`, `view`, `week-start`, `weekend`, `max`, `time-format`, `date-format`, `selectable`, `draggable`, `resizable`, `slot-duration`, `scroll-time`, `now-indicator`, `month`, `name`. Events: `calendar-select`, `calendar-item-move`, `calendar-item-resize`, `calendar-item-click`. See [Calendar](#calendar). |
| `<atom:separator>` | `align` (`left`, `center`, `right`). Slot becomes the label. |
| `<atom:layouts.auth>` | Centered auth layout (login, register, forgot password). Props: `title`, `noindex`, `dark`, `vite`. |
| `<atom:layouts.sidebar>` | App layout: a 228px sidebar, a 48px sticky top bar and an unpadded `<main>`. Props: `title`, `noindex`, `dark`, `density`, `editor`, `scripts`, `styles`, `vite`, `account` (`brand`, the default: the account menu opens from the brand row; `end`: from the foot of the sidebar), `theme-switcher` (default `true`; `false` leaves atom's own switcher out, see [Your own theme switcher](#your-own-theme-switcher)). Slots: `brand`, `logo`, `caption`, `context`, `search`, `nav`, `navfoot`, `crumbs`, `actions`, `dropdown`, `profile`, `footer`. Pass `dark` to get the darkmode bootstrap and the theme switcher: a Light / Dark / System row in the account menu, or, with no `dropdown` slot, a toggle in the top bar. |
| `<atom:layouts.header>` | The top-nav twin, for an app with about six or fewer sections: a 52px sticky bar over a centred 1248px, unpadded `<main>`. **The same props and slots as `layouts.sidebar`, and the same `nav` markup**, so a host can choose the shell per user. Below `lg` (1024px) the nav becomes a menu button and a panel under the bar, with the `context` and `search` slots as its first two rows. From `lg` up the nav is priority-plus: items that do not fit move, in order, into a trailing "More" dropdown (a group becomes a labelled section in it). **Priority-plus applies to the first `<atom:navlist>` in the `nav` slot only**, so put the whole nav in one navlist (use `navfoot` for a second block that stays in the bar). |

#### Pages

`<atom:page>` pads the page; start it with `<atom:page.header>`, then stats, `<atom:page.tabs>` and the content, as siblings. A record page (header, status, stage path, stats, record tabs, a main column and a rail in `<atom:page.columns>`, the three empty states) is built in `resources/views/docs/patterns/record-page.blade.php`, also at `/atom/docs/patterns/record-page` in a local app.

```blade
<atom:page>
    <atom:page.header title="Work order WO-1042" :crumbs="[['label' => 'Jobs', 'href' => route('jobs')], ['label' => 'WO-1042']]">
        <x-slot:status><atom:status tone="info" running label="In progress" /></x-slot:status>
        <x-slot:primary><atom:action>Mark as done</atom:action></x-slot:primary>
    </atom:page.header>

    <atom:stat.group>
        <atom:stat label="Parts cost" prefix="RM" value="1,280.00" delta="+6%" inverse />
        <atom:stat label="Open tasks" value="2" href="?tab=tasks" />
    </atom:stat.group>
</atom:page>
```

The header's crumbs and the shell's `crumbs` slot are two places for the same thing: use one. The header's `crumbs` are a static list (so is `<atom:breadcrumbs :items>` in the shell's slot, which draws the same list with the collapse and the phone's back link); only `<atom:breadcrumbs />` inside `@persist('breadcrumbs')` remembers where the user came from (and the filters they left a listing with) and draws the component's `breadcrumbs()` method, so a page that uses the header's `crumbs` instead loses that trail. A level-1 `page.header` replaces the layout's hidden fallback `<h1>`; in a modal or a slide-over (for a form, never a whole record) pass `level="2" size="sm"`.

**A settings page** is `<atom:page.columns>` with a `nav` slot: the navigation beside the forms it opens, a strip above them on a phone, and one save bar across both. Write it like this and nothing else (no grid, no selector into `[data-atom-navlist-*]`, no `--atom-gutter-s` override: `atom:design-check` flags those as `hand-settings-nav`):

```blade
<atom:page>
    <atom:page.header title="Settings" />

    <atom:page.columns>
        <x-slot:nav>
            <atom:navlist aria-label="Settings sections">
                <atom:navlist.group heading="Account">
                    <atom:navlist.item href="{{ route('settings.profile') }}">Profile</atom:navlist.item>
                    <atom:navlist.item href="{{ route('settings.security') }}">Security</atom:navlist.item>
                </atom:navlist.group>

                <atom:navlist.group heading="Workspace">
                    <atom:navlist.item href="{{ route('settings.members') }}">Members</atom:navlist.item>
                    <atom:navlist.item href="{{ route('settings.billing') }}">Billing</atom:navlist.item>
                </atom:navlist.group>
            </atom:navlist>
        </x-slot:nav>

        <atom:form wire:submit="save">
            <atom:card heading="Profile"> ... </atom:card>

            <atom:form.actions bar dirty />
        </atom:form>
    </atom:page.columns>
</atom:page>
```

The nav is beside the forms from a row 768px wide (a 200px column, sticky under the shell's bar), and above them below that, where the navlist scrolls sideways and keeps the current item in view; the save bar spans nav and forms while its buttons line up with the forms. The whole page is `resources/views/docs/patterns/settings-page.blade.php`.

#### Lists, forms and the timeline

Five pattern pages in `resources/views/docs/patterns/` (also at `/atom/docs/patterns/...` in a local app; `/atom/docs/patterns` is the index, with when to use each page) show whole screens built from these parts: `list-page` (saved views, a toolbar and a frameless table in one `<atom:panel>`), `document-page` (an invoice as paper with a rail of headed cards in `<atom:page.columns>`), `form-page` (sections, `marker="optional"` and the save bar), `settings-page` (a nav column beside the forms, a strip on a phone, one save bar across both) and `slide-over-form`. Copy the structure, not the data.

**A list is one panel.** `<atom:panel>` is the box (a fill, a hairline, the panel radius, `overflow-clip`); inside it go the saved views, the toolbar and a `frameless` table, separated by hairlines. A table with no panel around it keeps its own frame. A wide table scrolls sideways inside its panel, never the page. The panel clips rather than hides its overflow (never put `overflow-hidden` on it): `overflow-hidden` makes it a scroll container, and the table's pager, which is pinned to the bottom of the screen while the table runs past it, would stick to a panel that never scrolls.

```blade
<atom:panel heading="Invoices" :count="$this->invoices->total()">
    <atom:table.views wire:model.live="filters.view" :current="$filters['view']" :counts="fn ($view) => $this->count($view)">
        <atom:table.views.item value="all" label="All" />
        <atom:table.views.item value="unpaid" label="Unpaid" />
    </atom:table.views>

    <atom:table frameless :paginate="$this->invoices">
        <x-slot:header>
            <atom:table.toolbar>
                <atom:table.search wire:model.live.debounce.250ms="filters.search" placeholder="Search number or customer" />
                <x-slot:actions><atom:button variant="ghost" icon="download">Export</atom:button></x-slot:actions>
                <x-slot:menu><atom:menu.item icon="archive" wire:click="archiveAll">Archive all</atom:menu.item></x-slot:menu>
            </atom:table.toolbar>
        </x-slot:header>

        <x-slot:columns>
            <atom:table.column>Number</atom:table.column>
            <atom:table.column numeric>Amount (RM)</atom:table.column>
        </x-slot:columns>

        <x-slot:rows>
            @foreach ($this->invoices as $invoice)
                <atom:table.row wire:key="invoice-{{ $invoice->id }}">
                    <atom:table.cell><span class="font-id">{{ $invoice->number }}</span></atom:table.cell>
                    <atom:table.cell numeric>{{ number_format($invoice->total, 2) }}</atom:table.cell>
                </atom:table.row>
            @endforeach
        </x-slot:rows>
    </atom:table>
</atom:panel>
```

- **Saved views** are tabs with counts. Bind them with `wire:model` (`.live` to refetch at once): the property holds the chosen view's `value`, so a component that uses [`WithUrlFilters`](#filters-in-the-url--withurlfilters) can carry the view in the URL (declare `'view' => 'all'` and a `isUrlFilterValid()` that knows the values; never `#[Locked]` the property). `:current` draws the first paint right, since the browser reads the property only once Alpine starts. **The host supplies the counts**: an array keyed by `value`, or a closure that gets the `value`; atom never runs a count query, and a closure runs once per item on every render, so keep it to one cached or grouped query. An item with an `href` is a link, for a list that is a page per view.
- **The toolbar** goes in the table's `header` slot: the table draws the hairline strip around it and swaps it for the `checked` bulk bar while rows are ticked. The slot is a real element shown with `x-show`, so what the server renders into it follows every re-render (an `@if`, a select that depends on another filter). The toolbar's end group holds, in order, the row count, your `actions` slot (`end` still works and prints after it), the `trashed` toggle and the ⋯ `menu` slot (a ghost icon button with the tooltip "More actions" opening a menu of your `<atom:menu.item>`s; a slot of only false `@if` blocks draws no button). The toolbar's own row count: a paginated table's end group opens with "1–50 of 128", read from a hidden element the table prints outside the slot, so it follows every filter, search, page and rows-per-page change (`:count="false"` leaves it out; with no paginator there is nothing to show; it is hidden below `sm`, where the pager shows the range and an icon-only end group keeps the search's row). The end group stays at the top end of the toolbar from `sm` up, however many rows the filter chips take, and the start group keeps a 12rem floor measured in the toolbar's own box: in a narrow container (a sidebar column, a slide-over, a modal) a wide end group wraps under it instead of squeezing the search.
- **Filters as chips.** In `<atom:table.filters chips="inline">` a select filter or a date range with `add` is the chip once it has a value, and the chip is the editor: click it to open the same menu, with the value selected; its x clears the filter and puts the focus back on the pill (the x is there whether or not the select is `clearable`; that prop is the field-style x of a plain select). A chip the bar draws (the search, a filter without `add`, one in the `more` slot) hands the focus to the control's own button if it is showing, else the next chip, else the search; Clear all hands it to the first control, else the search. The "More filters" button is a 26px pill with a sliders icon and the number of active filters whose control is in the slot.
- **The pager** (`<atom:table.pagination>`, drawn by `<atom:table :paginate>`) is pinned to the bottom of the screen, or of a dialog, while the table runs past it, a raised surface with a hairline above it, and sits in place at the end of the table. `<atom:table :sticky-pager="false">` turns it off. It is pinned from `sm` up: on a phone it stays in flow (it would take 135px of an 800px screen), and pinned it clears the home indicator (the safe-area inset). A page that has a save bar (`<atom:form.actions bar>`) keeps it in flow, so two pinned bars never cover each other, and a bottom toast lifts above a pinned pager as it does above a save bar; in a dialog it rests at the dialog's content edge, a padding's height above the panel's, as a sticky box does. Placed anywhere else (above a table, on a page with no Livewire component), give the toolbar `strip` to draw its own strip.
- **The checked bar** scrolls away with the page unless you add `<atom:table sticky-checked-bar>` (off by default). Then it stays under the shell's bar (`--atom-shell-bar-h`, 0 outside a shell) while the table runs past it, above the column headers and rows, and leaves with the table at its end, passing under the shell's bar. It gets an opaque surface so nothing shows through: a framed untinted bar becomes a bordered, rounded strip, a `frameless` one keeps its strip on the surface colour, and `tone="accent"` keeps its tint. An ancestor that is a scroll container (`overflow-hidden`, `overflow-auto`) stops `sticky` from reaching the page: `<atom:card>` is one (`overflow-auto`), so a pinned bar inside a card scrolls away. A panel around a frameless table uses `overflow-clip`, as `<atom:panel>` does.
- **An empty cell draws the missing-value mark**, a muted "—" that screen readers say as "Not set" (right-aligned in a `numeric` cell), so never type one. `filler="n/a"` prints your own text and `:filler="false"` prints nothing; a checkbox cell and an empty cell with `colspan` (a spacer) never get the default mark, and a `filler` of your own prints in either. A cell that is empty on purpose and is not data (an icon or action cell, one guarded by `@can` or `@if`, a footer spacer without `colspan`: a cell cannot tell it sits in the `footer` slot) takes `:filler="false"`. Markup with no text, and an `&nbsp;`, is content, so wrap an optional element in `@if`.
- **Money** is a `numeric` column and `numeric` cells (right-aligned, tabular figures), with the currency named once in the header (`Amount (RM)`), never in each cell. **Identifiers** (an invoice number, a reference) are `font-id`.
- **Totals under a table** are `<atom:table.totals>` lines in the table's `footer` slot: `<atom:table.totals label="Subtotal" value="1,000.00" column="amount" />`, one per line (subtotal, discount, tax), and `total` on the grand total (semibold, a hairline above). Props: `label` (muted, goes through `t()`), `value` (escaped text; a slot replaces it, for markup; blank draws the "—" mark, `0` is a figure), `total`, `column`. Each line is one `<td colspan="100">`, more columns than any table has, so it covers whatever is drawn and the spare columns take no room; its figure ends on the table's right edge, which is where the text of a `numeric` **last** column ends (both cells pad their end with `px-row`). Hide a column before the amount and nothing moves; on a phone the lines scroll with the table. `column="amount"` names that last column, so the lines follow it when the user hides it (the same `column` a cell takes). The usual breaker of that rule is a trailing row-actions column (`<atom:table.actions>`): the figures end at the table's edge, past the amount, by that column's width (about 40 to 48px, and the width differs by browser, so it cannot be offset by a constant); write those lines as `<atom:table.row>` with `<atom:table.cell numeric>` cells in the `footer` slot instead. **Auto layout only:** the table must not be `table-layout: fixed` with a width (`table-fixed w-full`): the line's spare columns then take their share of the width and every real column collapses to its padding. A long label wraps, so it never widens the table. The footer is drawn only when the table is: a table with no rows draws `<atom:empty>` instead (`:empty="false"` on `<atom:table>` keeps the table and its footer drawn with no rows). In print the footer is an ordinary row group, so the lines print once, after the last row, not at the foot of every page. When the amount column is hidden and the footer holds only its lines, the divider above the footer goes too.
- A row is at least 40px (44 comfortable, 48 on a touch device) with 9px of padding above and below: a cell with two lines (a name and a 12px line under it) grows, and never touches its borders. Header cells are 12px labels, not uppercase.

**A form is sections.** `<atom:form.section>` is a heading, a line of help and the fields; the form's own gap and a hairline separate sections, so put sections straight in `<atom:form>` (or `form.grid cols="1"`, or `form.modal cols="1"`).

```blade
<atom:page width="narrow">
    <atom:page.header title="Create invoice" />

    <atom:form wire:submit="save">
        <atom:form.section heading="Details" subheading="Dates and terms printed on the invoice.">
            <atom:input wire:model="issued" label="Issue date" />
            <atom:input wire:model="terms" label="Payment terms" />
            <div class="@md:col-span-2"><atom:textarea wire:model="note" label="Note" /></div>
        </atom:form.section>

        <atom:form.actions bar>
            <x-slot:start>
                <span class="text-[17px] font-semibold">RM {{ number_format($this->total, 2) }}</span>
            </x-slot:start>

            <atom:button type="submit">Save</atom:button>
            <atom:button type="button" variant="ghost">Cancel</atom:button>
        </atom:form.actions>
    </atom:form>
</atom:page>
```

- `layout="aside"` (the default) puts the heading in a 220px column beside the fields once the section is 768px wide, and above them below that; `layout="stacked"` always puts it above (for a slide-over or a modal; use `level="3"` there). The fields are two across once their own box is 448px wide, one below that, whatever the screen: a 448px slide-over has one column, a 576px one two.
- **The save bar** (`form.actions bar`) is the last thing in the page's form. It is a floating card (a solid `bg-surface`, a 1px border, the panel radius and the pop shadow), sticky 0.75rem above the bottom of the screen and as wide as the sections above it, inside the page's own padding (on a phone too). It takes the page's 120px of bottom room as a negative bottom margin less the 0.75rem it floats by, so at the end of the page it sits right under the last section and does not jump as it unsticks; outside an `<atom:page>` it is just its own box. Its `start` slot is live totals (a `<b>` in it is the figure: semibold, foreground, tabular); add `dirty` for a muted "Unsaved changes" after it while the form has unsaved changes. The submit is the screen's one primary action and comes first in the bar, then a secondary save, then a ghost Cancel (as `form.modal` does). In a modal or a slide-over use `sticky` (what `form.modal` draws, with its `actions` slot beside the submit); a lone Save in it sits at the end (a hidden `x-show` sibling still counts as a child).
- A section that saves on its own (a settings panel) is its own `<atom:form>` with a `footer` slot; do not mix that with a page save bar.

**The timeline** is one component in four kinds: `<atom:timeline>` (events, the default), `<atom:timeline kind="step">`, `<atom:timeline kind="path">` (the horizontal stage path, for the stages a record moves through: `<atom:timeline.item title="In progress" state="current" time="1h 12m" actor="Ben"/>`; put it under the record's header, with the status matching the current segment) and `<atom:timeline kind="message">`, each with `<atom:timeline.item>` rows. Order is yours; atom never sorts or fetches. A timeline nested in another one (an event list inside a step's body) draws its own `kind`, the event one by default: that is done by the `<atom:timeline>` tag syntax, so with `<x-atom::timeline>` set `kind` on the nested timeline explicitly. A folded detail or step body is Alpine's state, which a Livewire re-render leaves alone.

```blade
<atom:timeline label="Invoice history">
    @foreach ($this->events as $event)
        <atom:timeline.item wire:key="event-{{ $event->id }}" :title="$event->title" :body="$event->body" :actor="$event->actor" :time="$event->created_at" :tone="$event->tone" />
    @endforeach
</atom:timeline>
```

A direct `<atom:input>` child of the composer's `<form>` (bare or with a `label`) fills the row beside the button; wrap it in anything else and the width is yours to set. **An item rendered in a `@foreach` needs a `wire:key`** (as any looped element does): a step's open state and an event's folded detail are Alpine's, and without a key a re-render that adds or reorders items hands one item's state to another. A `DateTimeInterface` passed as `time` is shown in the viewer's timezone (`Carbon::getLocalTimezone()`), and its `<time datetime>` keeps the instant's own offset. A calendar date with no time is passed as a `Y-m-d` string: as a `DateTimeInterface` a midnight-UTC date would show as, say, 8:00 am.

#### Choosing a shell

`layouts.sidebar` suits an app with many modules; `layouts.header` an app with about six or fewer sections, or a role that can open only one or two. Both take the same props and slots, and your `nav` slot is the same `<atom:navlist>` markup in each: the sidebar draws it as a column, the top nav as bar items, and a `navlist.group` as a dropdown. Atom does not pick for you (it renders the nav before it knows where it goes), so choose in your own app layout, per user:

```blade
<x-dynamic-component :component="$user->modules()->count() <= 2 ? 'atom::layouts.header' : 'atom::layouts.sidebar'" :title="$title">
    <x-slot:nav>
        @include('partials.nav')
    </x-slot>

    {{ $slot }}
</x-dynamic-component>
```

The slots are the same, but a few land differently, because the two shells are laid out differently:

| Slot | `layouts.sidebar` | `layouts.header` |
| --- | --- | --- |
| `brand`, `nav`, `navfoot` | Top and middle of the side surface; `navfoot` under the nav. | The bar's left, and the bar's items (the ones that do not fit go into "More"); `navfoot` at the bar's right end, or at the foot of the menu panel. |
| `context` | Under the brand. | Beside the logo from `lg` up; the top of the menu panel below it. |
| `search` | Under the context slot, always shown. | Printed once, shown three ways: a full-width row in the menu panel (below `lg`); from `lg` to `xl` (1280px) a search icon button in the bar opens it in a popover (Enter or Space opens, focus goes to the first input, Escape closes and returns focus to the button); inline in the bar from `xl` up. |
| `crumbs` | In the 48px top bar. | **Under** the bar, in the centred column (the bar itself has no room). |
| `actions`, the dark toggle | In the top bar, on the right. The toggle is drawn only when there is no `dropdown` (with one, the theme is a row in the account menu). | In the bar, on the right. The same rule for the toggle. |
| `dropdown` | The account menu. By default (`account="brand"`) it opens from the brand row at the top of the sidebar: the logo tile still links to `/app`, and the app name (the user's name under it) and the caret open the menu; below `lg`, where the sidebar is stashed, an avatar button in the top bar opens the same menu (the slot is printed once, so a Livewire component in it is live from either trigger, and the menu hangs under whichever one was pressed). With `account="end"` it opens from a row at the foot of the sidebar from `lg` up instead. **Pass menu items only**: atom wraps them in `<atom:menu>`, so a menu of your own around them double-wraps. The menu opens with the default profile card (avatar or initials, name, email), a divider, then your items; with `account="end"` the foot row is the card, and the menu still starts with it. | By default the logo on the left opens it the same way (the tile goes home, the app name and caret open the menu; on a phone the name is visually hidden and the caret is the trigger), and there is no avatar at the bar's end. With `account="end"` it is the menu behind the avatar at the bar's end. Items only, as in the sidebar. |
| `profile` | The menu's **header**, in place of the default profile card. With `account="end"` it is the foot row's content from `lg` up instead. Optional. | The menu's **header**, inside the dropdown. Optional, as in the sidebar. |
| `profile` without `dropdown` | Plain content at the foot of the sidebar. | Plain content in the bar. |
| `brand` with `dropdown` (`account="brand"`) | Your brand is printed as it is (it may be a link), with a caret button beside it that opens the account menu: only the caret opens it. For a brand row whose whole name block opens the menu, pass `logo` and `caption` instead of `brand`. | The same, on the bar's left. |
| `logo` | What goes inside atom's home tile, in place of atom's logo (a letter, an `<img>`; an empty slot keeps atom's logo): `<x-slot:logo><span class="text-sm font-semibold">T</span></x-slot>`. The tile keeps its size, colour and link to `/app`. Ignored when you pass `brand`. | The same, in the bar's tile. |
| `caption` | The line under the app name in the brand row (with `dropdown` and `account="brand"`), in place of the user's name (an empty slot, such as an `@if` that comes out false, keeps the name): for example the user and their branch, `Ada · HQ`. It is inside the trigger, so a click on it opens the menu; keep it plain text (no links or buttons). Ignored when you pass `brand`, and by the plain link. | Not shown: the bar's brand has no second line. |

The sidebar's top bar is not drawn from `lg` up when `crumbs`, `actions` and the dark toggle (drawn only with `dark`, without `theme-switcher="false"` and with no `dropdown`) are all empty (below `lg` it still holds the menu button and the account), and the sidebar is not collapsed (see [Collapsing the sidebar](#collapsing-the-sidebar)). The same when the slot holds only a persisted `<atom:breadcrumbs>` and it prints nothing, which is one crumb on a page that has its own `<atom:page.header>` (or `:heading="false"`): the layout leaves it out from the first frame when the page's trail is one crumb and its `page.header` is in the slot, and `breadcrumbs.js` keeps it right afterwards; `layouts.header` leaves out its crumbs row the same way.

Below `lg` the header's menu panel opens over the top of the page (no backdrop), and it is a modal layer like the sidebar's stashed sidebar: opening it moves the focus to the link of the page you are on (else the first focusable thing in it), and while it is open `<main>`, the crumbs and the footer are `inert` (the bar, with its menu button, the account menu and your `actions`, is not). A modal dialog opened over it lifts the `inert` until it closes (a non-modal one does not), and the panel only removes an `inert` it set itself. The menu button and Escape close it and put the focus back on the menu button (Escape works wherever the focus is, also after a click on something that takes none, and closes one layer at a time: a dropdown inside the panel, then the panel; a popover of your own that is open anywhere on the page, such as a `popover="manual"`, or a modal dialog, takes the first Escape); a click elsewhere or a link that `wire:navigate`s closes it and leaves the focus where it went (the first click on the page only closes the panel, since the page under it is inert), and Back restores the page closed. The page behind can still be scrolled while the panel is open (`inert` does not block scrolling). The sidebar's stashed sidebar returns the focus to its menu button on every close; here only the menu button and Escape do, so a click elsewhere or a navigation leaves the focus where the click put it. From `lg` up nothing is ever `inert`.

The default profile card reads `auth()->user()`: `avatar` (a URL; none, or a model that has no such attribute, gives initials), `name` and `email`. The initials come from the model's public `initials()` method if it returns a string; otherwise (no method, a protected `Attribute` accessor, another return type, a blank string) they are the first letters of the first two words of `name`, uppercase.

`<main>` is unpadded in both: padding belongs to the page. See both shells as live pages, with one shared nav partial, under **Patterns** in `/atom/docs` (source: `resources/views/docs/patterns/`; the index at `/atom/docs/patterns` says when to use each page).

#### Collapsing the sidebar

From `lg` up, `layouts.sidebar` has a button at the start of its top bar that hides the sidebar completely (no icon rail) and brings it back: `aria-expanded` and `aria-controls` on the button, a fixed name ("Sidebar", the state is `aria-expanded`) and a "Toggle sidebar (Ctrl/⌘ B)" tooltip. Ctrl or Cmd + B does the same unless the focus is in a field or an editor (the editor's bold keeps it) or a dialog is open, and a held key toggles once. When the sidebar goes away with the focus in it, the focus moves to the button. The page takes the freed width. The choice is kept in `localStorage` (`atom-sidebar-collapsed`) and written on `<html>` (`data-atom-sidebar-collapsed`) by a script in the body before the sidebar is parsed, so a reload and a `wire:navigate` start collapsed, with no frame of the sidebar. Below `lg` nothing changes: the menu button opens the stashed sidebar. Escape closes it and returns the focus to the menu button; an open dialog or popover (a modal, a dropdown, a select's list, a tooltip) takes the first Escape and the sidebar stays, a held key does not close it, and from `lg` up Escape does nothing to it. The stashed sidebar is a modal drawer: opening it moves the focus to the link of the page you are on (else the first focusable thing in it), and while it is open the page behind is `inert` (`<main>`, the footer, the crumbs and your `actions` slot), so Tab and a screen reader stay in the drawer, the menu button, the account menu and the dark toggle, which are not inert. A modal dialog opened over the drawer lifts the `inert` until it closes (a non-modal one does not), and the drawer only removes an `inert` it set itself. Leaving through a `wire:navigate` link closes the drawer first, so Back restores the page closed. Every close (Escape, the backdrop, the menu button) puts the focus back on the menu button; a link that `wire:navigate`s swaps the page, which starts closed. Closed below `lg`, the drawer is `visibility: hidden`, so its links are out of the tab order and the accessibility tree. From `lg` up none of this applies.

The button is a plain icon button at the start of the top bar whenever the bar is drawn, in both states. While the sidebar is shown, a bar with nothing else in it is left out (see above), and the button is then a round one (28px, hairline border, a little shadow) on the sidebar's right edge, half in and half out, on the brand row's middle, where the account caret is (the logo tile's line with `account="end"`); it is inside the brand row, so it follows the caret and a sidebar a host widened. While the sidebar is collapsed the bar is always drawn, since it holds the button that brings the sidebar back, and the circle is gone. Only one of the two is ever shown or focusable. The circle overhangs the page's left edge by about 14px at the top, so full-bleed content in that corner should keep a gutter (`<atom:page>` already pads). There is no prop to turn the button off. The brand row stays put while the rest of the sidebar scrolls.

#### Your own theme switcher

With `dark`, both shells put a Light / Dark / System row in the account menu (the `dropdown` slot), or a toggle in the bar when there is no account menu. To use your own control instead, pass `:theme-switcher="false"`: atom draws neither, and `dark` still emits the `window.darkmode()` bootstrap. `window.darkmode('light' | 'dark' | 'system')` applies and stores a choice and returns it; with no argument it only reads the stored choice (`'system'` when none or anything unknown; nothing is applied, written or dispatched). `darkmode-changed` fires on `document` with the choice as `detail` (`'system'` stays `'system'`, it is not the scheme it resolved to).

```blade
<div x-data="{ mode: window.darkmode() }" x-on:darkmode-changed.document="mode = $event.detail">
    <button type="button" x-on:click="window.darkmode('dark')" x-bind:aria-pressed="mode === 'dark'">Dark</button>
</div>
```

#### Remembering collapsed groups

An expandable group's open state lives in Alpine, so it resets on every page load. Give it a
`persist-key` and it's remembered in `localStorage` instead:

```blade
<atom:navlist.group heading="Purchase" expandable persist-key="nav.purchase">
```

| prop | default | behaviour |
| --- | --- | --- |
| `persistKey` | `null` | When `null`, behaves exactly as before — no storage read, no write. |

**`expanded` is only the starting state.** A stored value always wins, so a group rendered
`:expanded="false"` that the user has expanded stays open across reloads. That precedence is
the point of the feature, and the answer to "why is my `:expanded="false"` ignored?"

Three things worth knowing:

- **The key is namespaced** under `atom:navlist-group:`, so passing `"sidebar"` can't collide
  with your app's own `localStorage` entries.
- **Pass a key that's stable across pages** — never one derived from the current route, or the
  group forgets itself the moment the user navigates.
- **Two groups sharing a key sync.** Not guarded, because that's usually what you want when the
  same nav renders in more than one layout.
- **Groups that share a heading across a layout and a Livewire component need distinct
  `persist-key`s.** In `layouts.header` a group's dropdown trigger points at its panel with an
  `aria-controls` id derived from the heading and the key, and a group with the same heading and
  key as an earlier one in the same render gets a numbered id. The numbering is per top-level
  render: a layout and a Livewire component are rendered separately, so two such groups can each
  be "first" (the same id twice) or be numbered differently from one render to the next. Give
  each its own `persist-key` and the ids never depend on order.

Storage access is wrapped both ways: hardened browsers and Safari private mode throw on
`localStorage`, and an uncaught throw would take the Alpine component down and stop the group
toggling at all. It degrades to today's behaviour instead. Persistence is per-browser only —
there's no server-side or cross-device state.

### Miscellaneous

| Tag | Notable props |
| --- | ------------- |
| `<atom:copy>` | `value` — copy-to-clipboard button. Flips to a check when the copy succeeds and to a cross when the browser refuses it. |
| `<atom:darkmode-toggle>` | Dark-mode switcher. Needs the page to pass `dark` to `<atom:html>` or its layout — without it `window.darkmode()` is never defined. Both shells put a Light / Dark / System row in the account menu when `dark` is set, and draw this toggle in the bar only when they have no `dropdown` slot (or never, with `:theme-switcher="false"`). |
| `<atom:dd>` | A label (muted) and its value (an empty one draws the "—" mark; `filler="n/a"` prints your own text, `:filler="false"` nothing). `label`, `block` (stack them), `filler`. Wrap several in `<atom:dd.group cols="1\|2\|3\|4">` (anything else is one column). |
| `<atom:dev-login>` | `limit` (5), `label` (`name`) — buttons that sign in as one of your first accounts, local environment with `ATOM_DEV_LOGIN=true` only. See [Signing in during local development](#signing-in-during-local-development). |
| `<atom:embed>` | `src`, `icon`, `file` — embeds image / video / YouTube / file preview. A YouTube URL (`youtube.com`, `www.`/`m.youtube.com`, `youtu.be`, `www.youtube-nocookie.com`; `/watch?v=`, `/embed/`, `/shorts/` or `/live/` with an 11-character id) is rebuilt as a sandboxed `youtube-nocookie.com/embed/<id>` iframe; any other host shows the file icon, not a frame. |
| `<atom:error>` | Plain error message slot. |
| `<atom:html>` | Page boilerplate (see [Page boilerplate](#page-boilerplate)). |
| `<atom:sharer>` | `sites` (array), `url`, `title` — social share buttons. atom does not bundle [sharer.js](https://ellisonleao.github.io/sharer.js): load it on the page (`<script src="https://cdn.jsdelivr.net/npm/sharer.js@0.5.4/sharer.js"></script>`) or the share buttons do nothing (the copy-link button works without it). The default sites (`facebook`, `twitter-x`, `linkedin`, `whatsapp`, `telegram`, `email`) were checked against sharer.js 0.5.4; a site needs an atom icon of the same name. |
| `<atom:whatsapp>` | `number`, `text` — floating WhatsApp button: a pill in the success ink with `shadow-pop`, fixed bottom right (a caller's `fixed bottom-32 right-14` wins). |

---

## Hiding table columns

Name a column, say it is `hideable`, and the user can hide it. The choice is presentation only (see the last point), costs no round trip and survives pagination, filters, searches and a reload.

```blade
<atom:table persist-key="contacts" :paginate="$this->contacts">
    <x-slot:columns>
        <atom:table.column checkbox />
        <atom:table.column name="name">Name</atom:table.column>                       {{-- named, not hideable: locked, always shown --}}
        <atom:table.column name="email" hideable>Email</atom:table.column>
        <atom:table.column name="phone" hideable hidden>Phone</atom:table.column>      {{-- hidden until the user shows it --}}
    </x-slot:columns>

    <x-slot:rows>
        @foreach ($this->contacts as $contact)
            <atom:table.row wire:key="contact-{{ $contact->id }}">
                <atom:table.cell :checkbox="$contact->id" />
                <atom:table.cell column="name">{{ $contact->name }}</atom:table.cell>
                <atom:table.cell column="email">{{ $contact->email }}</atom:table.cell>
                <atom:table.cell column="phone">{{ $contact->phone }}</atom:table.cell>
            </atom:table.row>
        @endforeach
    </x-slot:rows>
</atom:table>
```

- **`name` on a column, `column` on its cells.** `name` joins the column to the system; a cell (in the rows and in the footer) follows it with `column="<name>"`. A name is 1 to 64 letters, digits, `_` or `-`: it becomes a CSS token, and anything else throws when the table renders. `hideable` lets the user hide it; a named column without it is **locked** (the picker lists it, greyed). `hidden` means "hidden until the user shows it" only on a `hideable` column; on any other column it is still the plain HTML `hidden` attribute. A `checkbox` column is never listed and never hidden. A table that names no column is unchanged.
- **Where the choices live.** With `persist-key` (a string, like the one on `<atom:navlist.group>`) in the browser's `localStorage`, under `atom:table-columns:<key>`: per browser, not per user (`persist-key="contacts.{{ auth()->id() }}"` where a computer is shared). Only what differs from the defaults is stored, so a column you add later starts at its own default; a renamed or removed column's choice does nothing and is dropped at the next write. A storage that throws (private mode) leaves the defaults and keeps the choices in memory for the page. Without `persist-key` the choices live in memory: they survive pagination, filters and morphs, not a reload. Two tables with the same key share their choices, so use **one key per column set**: a write keeps only the names of the table that made it, so two different tables on one key overwrite each other. Choices are per browser and a second tab does not follow the first: the last tab to write wins.
- **No flash.** The hiding is a stylesheet the table prints, keyed on a list of hidden names on the table's scroll box, so the defaults hold before any script runs. A choice kept in `localStorage` is written by a small inline script before the browser parses the rows. Under a strict Content-Security-Policy the script is allowed by its hash (it is the same text for every table) or by the nonce it carries when you set one (`Vite::useCspNonce()`); the stylesheet is inline too and can only be allowed by that nonce (`style-src 'nonce-...'`), which it carries the same way: without one, a policy that blocks inline styles leaves every column showing. A morph puts the list back to the defaults and the table writes the choices again before the browser paints.
- **Next to your own responsive classes.** Hidden means hidden at every width. A column the user shows is still hidden by your `max-sm:hidden` below that breakpoint, and one your `hidden lg:table-cell` hides is still hidden below `lg`: the picker cannot tell a column your classes hide. The rule is unlayered and `!important`, so a Tailwind utility cannot show a hidden cell again; a `!` utility of your own can.
- **Things to know.** A table nested in a cell has columns of its own: the outer table's hidden list does not reach a column of the same name inside it. A hidden sorted column keeps sorting the rows. A footer cell that spans a hideable column (`colspan`) keeps its span: give footer cells `column` and do not span hideable columns. **Hiding a column is presentation only:** every cell is still in the HTML and the query still runs; leave the column out on the server to keep data from a user.

### Choosing columns

`columns` on the toolbar adds a picker, last in the end group after a thin divider (the divider is drawn only when something visible comes before it: your `actions`, the archived toggle, the ⋯ menu, or a row count that has text):

```blade
<atom:table persist-key="contacts" :paginate="$this->contacts">
    <x-slot:header>
        <atom:table.toolbar columns>
            <atom:table.search wire:model.live.debounce.250ms="filters.search" />
        </atom:table.toolbar>
    </x-slot:header>

    <x-slot:columns>
        <atom:table.column name="name">Name</atom:table.column>
        <atom:table.column name="email" hideable>Email</atom:table.column>
        <atom:table.column name="phone" hideable hidden>Phone</atom:table.column>
    </x-slot:columns>
    ...
</atom:table>
```

- **What it draws.** An icon-only ghost button with the tooltip "Columns" (the tooltip is not shown while the menu is open) and, at its corner, a badge in the accent colour with the number of hidden columns. The badge is `aria-hidden` and announced as the button's *description* ("2 hidden"), so the button's name stays "Columns". The menu, "Show columns", lists every named column in column order: a `hideable` one is a checkbox item (`menuitemcheckbox`, `aria-checked`), a locked one is greyed with a padlock ("Always shown") and `aria-disabled` but stays focusable, and "Reset to default" comes last (disabled while nothing differs). The menu stays open while you pick. The keyboard works as in the breadcrumbs "..." menu: focus lands on the first item, Arrow Up and Down, Home and End walk the items, Enter or Space toggles, Escape closes and returns focus to the button.
- **The last shown column cannot be hidden**: when only one named column is shown, its item is `aria-disabled`, so a table never ends with nothing to read. A locked column that is shown counts, so with one (keep the identifying column locked: named, not `hideable`) every hideable column can be hidden; only a table of nothing but hideable columns keeps its last one. The guard counts what the table shows, not what your CSS hides: a locked column you hide at phone width (`max-sm:hidden`) still counts as shown.
- **Opt-in.** The toolbar is drawn before the table's columns, so it cannot know whether any is `hideable`: without `columns` nothing is drawn. `columns` is `true` (a toolbar in the table's header slot finds its table) or a string, the `id` of the table to steer.
- **A toolbar outside the table** (the list-page pattern puts it above the table, inside the panel) names the table: `<atom:table.toolbar strip columns="contacts">` with `id="contacts"` on `<atom:table>`. The same is `<atom:table.columns for="contacts" />` anywhere on the page.
- **Labels are plain text.** A column's label is its header's text, tags stripped; the picker prints it as text, so a header such as `A < B` stays that. The picker needs no Livewire: it reads the table's column list and calls `window.atom.tableColumns`, and it is `wire:ignore`, so a morph never patches it (it reads the table again afterwards: a column the server adds appears in the menu).
- **The picker is part of the toolbar**, so it leaves with the header while rows are ticked (with `sticky-selection` it stays). A `for` that names no table on the page logs one `console.warn` naming the id; the menu is then empty.
- **Strings**, through `t()` (English text is the key): `Columns`, `Show columns`, `Reset to default`, `Always shown` and `:count hidden` (keep `:count`, lowercase, in a translation: the picker replaces that exact placeholder, and `:COUNT` would print as it is).

### Keeping the choices in the user's settings

A host that wants the choices to follow the user (across browsers and devices) keeps them in the user's own settings. Pass them in with `columns-state`, and save them when the table says they changed.

- **`:columns-state`** on `<atom:table>`: the user's choices, `name => visible`, the same object the table keeps in `localStorage` (only the choices that differ from the defaults). When it is given, even as `[]`, it is used instead of `localStorage`, which is then neither read nor written, and it is the starting point: after that the page holds the user's choices, and re-rendering with an older value does not undo them. A name that is not a plain column name, a value that is not a boolean, and a locked or unknown column are ignored.
- **`atom-table-columns-changed`**: dispatched on the table (it bubbles to the `window`) whenever the user changes a column through the table's controls or the JS API. `event.detail` is `{ key, columns }`: the table's `persist-key` (`null` without one) and the whole map of choices, ready to store and to hand back as `columns-state`. It does not fire for a morph, a reload, a restored choice or a change that changes nothing.

**`columns-state` is where the table starts, not a binding.** The table reads it when it first appears on the page and then holds what the user chose, so a re-render that carries an older value (a save that has not come back yet) cannot undo a choice. To push new state from the server, for a "Reset layout" button or a switch of saved view, change the table's `persist-key` or its `wire:key` (`wire:key="contacts-{{ $layout }}"`): Livewire draws a new table and it takes the state you give it. Only an array or a collection is a state; any other value (a JSON string, say) counts as not given, so decode it first. `persist-key` is a string (an empty one means none), an int or a `Str::of()`; anything else throws.

It is not a Livewire public property, so there is nothing for a client to set: you decide what to store. The handler is a public method, though, so check what it is given:

```php
class Contacts extends Component
{
    use WithPagination, WithTable;

    private const COLUMNS = ['email', 'phone', 'city'];

    #[Computed]
    public function columnsState(): array
    {
        return auth()->user()->settings['contacts_columns'] ?? [];   // [] for a user who never chose, not null
    }

    public function saveColumns(array $columns): void
    {
        $columns = collect($columns)->only(self::COLUMNS)->map(fn ($visible) => (bool) $visible)->all();

        auth()->user()->update(['settings->contacts_columns' => $columns]);
    }
}
```

```blade
<div x-on:atom-table-columns-changed.window="$event.detail.key === 'contacts' && $wire.saveColumns($event.detail.columns)">
    <atom:table persist-key="contacts" :columns-state="$this->columnsState" :paginate="$this->contacts">
```

### The JS API

`window.atom.tableColumns` is what the column picker calls; use it for your own. `target` is a table, or any element inside one.

| Call | Does |
|---|---|
| `list(target)` | The named columns: `{ name, label, hideable, hidden (the default), visible (now) }`. |
| `state(target)` | `{ key, columns }`: the user's choices, the shape of `columns-state`. |
| `show(target, name)`, `hide(target, name)`, `toggle(target, name)` | Change one hideable column; `true` if something changed. A locked or unknown name does nothing. |
| `reset(target)` | Back to the defaults. |

---

## Table selection

Add `checkbox` to a header column and `:checkbox="$item->id"` to the matching cell:

```blade
<atom:table.column checkbox />
...
<atom:table.cell :checkbox="$item->id" />
```

Each checkbox is a `role="checkbox"` box in the tab order: Tab reaches it, Space toggles it, and its `aria-checked` follows `$_table.checkboxes` (and `select_all`). A row's is named "Select row" and the header's "Select all"; name a row's after the record with `checkbox-label` on the cell, which lands on the checkbox, not the `<td>`:

```blade
<atom:table.cell :checkbox="$order->id" :checkbox-label="'Select '.$order->number" />
```

Ticked ids collect in `$_table.checkboxes` and **survive pagination and sorting**, so a
selection can span pages. The header checkbox selects or deselects the current page only.
Bulk-action buttons go in the `checked` slot — that bar replaces the table header while
anything is selected and shows the running count. The overflow goes in a `checked-menu` slot
(`<atom:menu.item>`s): atom draws the ⋯ button last in the bar, after your buttons, and a
`variant="delete"` item in it confirms with the count ("Delete 3 records?").

### Cross-page "Select all N" — `:select-all`

```blade
<atom:table :paginate="$this->items" :select-all>
```

Once a subset is ticked, a **Select all N** button appears. It sets a `$_table.select_all`
flag rather than materialising an id list, so it costs the same for 20 rows or 200,000.
Ticking an individual row or the header exits the mode.

Requires a `tableQuery()` on the component — the full scoped **and** filtered query (`$this->filters` is client-controlled; see what [`filter()`](#eloquent--query-builder-srcmacrosbuilderphp) does and does not refuse):

```php
public function tableQuery()
{
    return Invoice::query()->filter($this->filters);
}

#[Computed]
public function items()
{
    return $this->tableQuery()->toTable();
}
```

Bulk actions then run off `tableSelection()`, which covers both modes:

```php
public function deleteSelected(): void
{
    $this->tableSelection()->delete();
    $this->resetTableCheckboxes();
}
```

### Selection that survives a filter — `:sticky-selection`

By default a filter change, a search, or the trashed toggle **clears the selection** — the
ticked rows may no longer be on screen, and a bulk action over invisible rows is a nasty
surprise. Pass `:sticky-selection` for the opposite trade: keep the ids so a user can build
one batch across several searches (tick 2, search, tick 1 more, act on all 3).

```blade
<atom:table :paginate="$this->items" :sticky-selection>
```

`select_all` still drops on a filter change — it means "everything matching *this* query",
which stops being true the moment the query changes. The trashed toggle still clears
everything, since live and soft-deleted rows aren't one result set. A persistent **Clear
selection** appears in the checked bar, because part of the selection is off-screen and the
user can't untick what they can't see.

The `header` slot also stays on screen instead of being swapped out for the checked bar —
the two stack. Searching *while holding a selection* is the whole flow, and a table that
hides its own search box the moment you tick a row can't support it.

#### Reviewing the batch — "Show selected"

A search hides part of the selection, so the checked bar carries a **Show selected** toggle
that lists the selection instead of the filtered rows, search ignored. Flipping back
restores the search results. Render the rows from `tableRowsQuery()` to wire it up:

```php
#[Computed]
public function items()          // your name — atom never defines or looks for it
{
    return $this->tableRowsQuery()->toTable();   // the selection when the toggle is on
}
```

The computed property is yours to name; `<atom:table :paginate="$this->items">` is the only
thing that has to agree with it. What atom owns is listed under
[Names the trait occupies](#names-the-trait-occupies).

Ticked rows stay unticked-able while the toggle is on, which is how a user prunes a batch
they can no longer find by searching. The flag clears with the selection, and falls back to
the filtered rows if the last row is unticked while it's on — otherwise the table would
empty out and take its own toggle with it.

Note this is a *filter to* the selection, not a union with it: the search keeps returning
what actually matches, so a 500-row batch never floods a result set and the paginator total
stays honest.

**This prop requires `tableSelectionQuery()`** — the scoped but *unfiltered* base the checked
ids resolve against:

```php
public function tableSelectionQuery()
{
    return Invoice::query();                                      // scoped, no filters
}

public function tableQuery()
{
    return $this->tableSelectionQuery()->filter($this->filters);  // + the live filters
}
```

Without it, ids ticked under an earlier filter get silently intersected away by the current
one: the bar reads *3 selected* and the delete hits 1. It defaults to `tableQuery()`, so a
table that doesn't opt in is unaffected. It deliberately does **not** default to a bare
`newQuery()` on the model — that would make the prop work with no override, but stays
tenant-safe only where scoping is a global scope, and the consuming app is the only party
that can say what "unfiltered but still scoped" means.

### Rows that tick while rows are selected

A row with an `href` (or a `wire:click`) opens on any click. On a table used to build a batch, one stray click on a row
opens the record and the ticks are lost. Add `rows-toggle-when-selected` and, **while anything is ticked** (a checked
row, or select-all), a click on a row that has a checkbox cell ticks or unticks that row instead; with nothing ticked the
rows open as before. Opt-in: a table without the prop prints exactly what it did.

```blade
<atom:table :paginate="$this->items" rows-toggle-when-selected>
```

- A click on a link, button, field, `<label>`, `<summary>`, a `role="button"` or `menuitem` element, anything with a
  `wire:click*`, `x-on:click*` or `@click*` attribute, a `tabindex` or `data-atom-row-ignore` inside the row, and on the
  row's own ⋯ (`<atom:table.actions>`) stays that control's: it is the same guard `<atom:table.row href>` uses.
- Enter on a focused `href` row ticks it too, while rows are ticked.
- Ctrl or Cmd with a click or Enter, and a middle click, still open the `href` in a new tab and do not tick: the page
  keeps its selection when a tab opens beside it.
- A row with no checkbox cell keeps its own behaviour. The tick is the checkbox's own click, so select-all mode (which
  leaves it) and `:sticky-selection` work as they do for a click on the box.
- The checked bar prints a short hint, "Untick all to open a record" (translatable through `atom::messages.untick-to-open-record`).
  The prop pairs with a `checked` bulk bar: without a `checked` or `checked-menu` slot rows still toggle, but no bar or hint shows.
- What would open the row right after the last tick went is swallowed, not followed: the second click of a double-click,
  an Enter held down (auto-repeat), and the click that ends a drag-select of the row's text while rows are ticked.
  On a toggle row, a double-click with nothing ticked therefore opens it once.

The prop works from one capture-phase listener on the table (it also catches a row's `wire:click` and `x-on:click`);
nothing is printed on the rows. A click it toggles is stopped there (`stopPropagation()`), so a `document` or `window`
click listener (an `x-on:click.window`, or `@click.outside` on another component) does not see it.

### Clearing from a custom filter control

`<atom:table.search>`, `<atom:select.filter>` and `<atom:date-picker.range>` already dispatch
the event. A hand-rolled control opts in the same way:

```blade
<input x-on:input="$dispatch('table-filter:changed')" />
```

---

## Filters in the URL — `WithUrlFilters`

A user filters a listing, opens a record, comes back through the breadcrumb and finds every
filter gone: the filters only ever lived in Livewire state. `?page=` and `?tab=` already
survive the trip because they are in the URL, and the breadcrumb already saves the listing's
full URL. `WithUrlFilters` puts the filters there too (`?search=ap&status[0]=fresh&region=SG`).

It is **opt-in**: a component that does not `use` it declares no query string and is
unchanged. It is not automatic because nested components (pickers, footprints, report
panels) often carry a `$filters` of their own and would fight over `?status=`.

```php
use Jiannius\Atom\Traits\WithTable;
use Jiannius\Atom\Traits\WithUrlFilters;
use Livewire\WithPagination;

class Claims extends Component
{
    use WithPagination, WithTable, WithUrlFilters;

    public array $filters = ['search' => '', 'status' => [], 'region' => 'MY', 'tenant_id' => null];

    // what may be filtered, and its default. Static: it is read before mount()
    protected function urlFilters(): array
    {
        return ['search' => '', 'status' => [], 'region' => 'MY'];
    }

    // internal state that stays in $filters: not in the URL, and the browser may not set it
    protected function urlFiltersExcept(): array
    {
        return ['tenant_id'];
    }

    // optional: app-specific checks (a date that parses, a status that exists).
    // "All" is both '' and null: clearing a select filter pill or a date-range pill sets null, not ''
    protected function isUrlFilterValid(string $key, mixed $value): bool
    {
        return $key !== 'region' || in_array($value, ['MY', 'SG', '', null], true);
    }

    public function mount(): void
    {
        $this->filters['tenant_id'] = auth()->user()->tenant_id;
    }

    public function tableQuery()
    {
        return Claim::query()->filter($this->filters);
    }
}
```

Each declared key becomes one flat query key through Livewire's dotted `queryString` entries
(`filters.status` as `status`), with `history: false` (replace, so typing does not stack
history entries) and the default as `except` (a filter that returns to its default leaves the
URL). Two optional methods: `urlFiltersProperty()` (default `'filters'`) and
`urlFiltersPrefix()` (default `''`, for a page with two listings: `'claims_'` gives
`?claims_status=`). A key must be a plain identifier (letters, digits, underscore: it becomes
a query key, so no `.`, no `col:operator`) or the component throws at mount. Filter on an
operator through a named scope instead. A key (with its prefix) that another query-string entry already
uses also throws at mount: `page` on a component that uses `WithPagination` (every `WithTable` component does), your own `queryString`, a `#[Url]` property (a host `tab` is
one of these; a filter named `tab` or `page` is fine on a component with neither). A **custom
paginator page name** (`->paginate(10, pageName: 'p')`) cannot be seen at mount, because Livewire
registers it only when the paginator is built; the trait checks at the end of the **initial render**
and throws the same `LogicException` if a filter key (with its prefix) equals a page name. Without
it the two fight over one query key: `?search=ap` is read as page "ap" while it also filters, and
`nextPage()` is a `TypeError`. Give the filter another key or a `urlFiltersPrefix()`, or the
paginator another `pageName`. The check does **not** run on a Livewire update request (`$paginators`
is a public property, so a client can write any name into it and it would be a 500), so a page name
your component registers only on a later request is not caught. `WithoutUrlPagination` does not
change either rule: it only stops Livewire writing the page to the URL, it still reads it from the
query (`?search=ap` makes the page "ap"), so such a component reserves `page` and is checked too.

### The declaration is an allow-list

The browser controls the URL and, with Livewire, a public `$filters`; atom's own `filter()`
macro refuses unsafe *shapes* but still filters any visible column and calls any named scope
(see [`filter()`](#eloquent--query-builder-srcmacrosbuilderphp)). A link planted in front of
another user would otherwise reach all of it. So the declaration is enforced where a value
arrives, and the two paths fail differently on purpose:

- **From the URL: dropped silently**, at mount (after your own `mount()`). A key that is not
  declared or excepted is removed, a value of the wrong shape (a scalar where a list is
  expected, a keyed array, a nested array) or one `isUrlFilterValid()` refuses falls back to
  its default, and the listing opens unfiltered. Livewire writes URL values with `data_set()`,
  which fires no `updating*` hook, so this is the only gate they pass. A stale bookmark or a
  crafted link should open the listing, not break it.
  **Your own `mount()` runs before this clean-up**, so it sees the raw URL values: do not
  read `$this->filters` there to decide anything. Validate in `isUrlFilterValid()` instead (a
  throw from it is refused, so `Carbon::parse($value)` is fine in it). **Treat `null` and `''` alike as "All" there:** clearing a `<atom:select variant="filter">` pill or a date-range pill sets the value to `null` (a multi-select to `[]`), never `''`, and atom hands that `null` to your check. A check that only accepts `''` refuses the clear with a 403 and the filter sticks. A throw is refused and
  also logged as a warning (component, key, exception class and file:line, never the message or the
  value, both of which a visitor chose), at most once an hour per component, key and exception
  class (deduped through the cache), so a bug in your check (a `TypeError`) shows up in the logs.
- **From the browser: refused with a 403**, on every update (`updatingWithUrlFilters`), like
  the signed `raw:` sort. A `$wire.set()` of a key nobody declared is a deliberate request for
  something you never offered. Livewire fires the hook once per dotted path, so `filters` (the
  whole array: every key and value is checked), `filters.status` (one key) and
  `filters.status.1` (one item of a list filter, which is how Livewire sends a multi-select
  that keeps its length) are all covered. An item is accepted only for a filter declared as
  a list, at an index that is a plain non-negative integer (`0`, `12`; not `01`, `-1`, ` 1`),
  below `urlFilterMaxItems()` and no further than the end of the list (an index past it
  would leave a gap), and it must be a scalar. After Livewire has applied it, the whole
  list is checked again, and your `isUrlFilterValid()` gets the whole list, not the item;
  a list it refuses is a 403, which discards the whole request. Anything deeper
  (`filters.status.0.x`) is never allowed: a deeper path is how a string turns into an array.
  An excepted key is refused from the browser too, and survives a wholesale
  `$wire.set('filters', {...})` even when other paths ride in the same request. In that
  case Livewire runs every update before any `updated` hook, so your own `updated($name)` or
  `updatedFilters*` hook for one of the other paths runs before the internal keys are put back
  and sees `$filters` without them: do not query from `$filters` inside an `updated*` hook,
  query in `render()` or a computed property. A declared key an update removed, or a
  replacement left out, gets that key's default. A number that is not
  finite (`1e999` decodes to `INF`, which the snapshot cannot carry) is refused like any value
  of the wrong shape. If you also define a generic `updated($name, $value)`, Livewire calls it
  before this recheck for the same path, so it can briefly see a list the host has not yet
  approved (the 403 follows); put the host's rule in `isUrlFilterValid()`, not there.
- **On both paths** a string must be valid UTF-8 (Livewire cannot serialise the snapshot with
  an invalid one) and at most `urlFilterMaxLength()` bytes (default 1000), and a list at most
  `urlFilterMaxItems()` items (default 200: a `whereIn()` with thousands of placeholders fails
  on some databases). Override either method to change the cap.

This is why the property must **not** be `#[Locked]` (the table controls bind
`wire:model="filters.*"`, and Livewire refuses every client update to a locked property): the
trait is the gate instead. It covers named-scope keys and plain column keys alike, because
neither can reach `filter()` unless declared. It does **not** replace
`filter(Arr::only($this->filters, [...]))` for a component that does not use the trait, nor
the values you declare: a declared `status` scope still receives whatever shape-valid value
arrives, so keep scopes safe for arbitrary input.

### Defaults and "All"

- **A multi-select default must be `[]`.** Livewire merges a list from the URL into the
  default by index, so a non-empty default could not be cleared (`urlFilters()` throws on one).
- **"All" is `''`, not `null`, when the default is not null.** `null` is not written to the
  URL, so a reload would bring the default back; `''` is written (`?region=`) and a reload
  keeps it. A filter whose default is `null` or `''` needs no such care.
  A native `<atom:select>`'s placeholder writes `null` (as its × does), so give such a filter
  its own `<atom:select.option value="">All</atom:select.option>` with `:placeholder="false"`,
  which writes `''`.
- **Declare a static default once, in `urlFilters()`**; the trait fills it into `$filters`. If
  a default is computed in `mount()` (this month's range), declare `null` and fill it with
  `??=`, not `blank()` / `empty()`: the URL is read *before* your `mount()`, and `blank()`
  would take a user's explicit "All" (`''`) for "no choice" and bring the default back. A
  computed default differs from the declared one, so it is written to the URL on load.
  Keep a `public array $filters` default in step with `urlFilters()`: a key present in the
  property is never overwritten by the fill.

### Breadcrumbs, and what comes back

The crumb and Back return to the URL the breadcrumb saved when the user left, which carries
the filters (and `?page=`). That only works when the trail outlives `wire:navigate`: wrap
`<atom:breadcrumbs />` in `@persist('breadcrumbs')`, or each page starts a fresh trail from
its own declared crumbs and the saved URL is lost (without it a crumb returns to the bare URL).
The browser's Back button needs nothing: Livewire's `history: false` replaces the entry, so
the filtered URL is the one in history.

Livewire's JS writes a list as `status[0]=a&status[1]=b`; a hand-written `status[]=a` link is
read correctly by PHP but rewritten by the browser on load. Generate links with the indexed form.

Sort is not persisted. If it ever is, the URL value must be re-checked on mount with
`TableSort::isUnsafeFromClient($column, TableSort::componentOf($this))`: the `raw:` sort gate only guards a browser update, and
a URL value is not one. The seam is documented on `mountWithUrlFilters()`.

`tests/Feature/UrlFiltersTest.php` and `tests/e2e/url-filters.spec.js` (fixture
`tests/Fixtures/UrlFiltersFixture.php`) pin all of the above.

---

## Calendar

`<atom:calendar>` is a month, week and day calendar with a toolbar (today, previous and next, a date jump, a view switcher). It lays out the items you give it, lets people click, drag-select to create, and move or resize an item with the pointer, and tells your code what they did through events. It saves nothing itself. Live previews: `/atom/docs/calendar` (local environment).

### Quick start (Livewire)

Bind the anchor date with `wire:model` and pass the items as a closure of the visible window. The method behind the closure must be `protected`: the view is bound to the component, and a public method would be callable from the browser.

```php
use App\Models\Event;
use Jiannius\Atom\Services\Calendar;
use Jiannius\Atom\Services\Carbon;
use Livewire\Component;

class Index extends Component
{
    /** The anchor: `Y-m-d` or `Y-m`. Empty, or anything unreadable, is the viewer's today. */
    public string $date = '';

    /** Every event that overlaps the window. */
    protected function calendarItems(Carbon $from, Carbon $to): iterable
    {
        return Event::query()
            ->where('starts_at', '<=', $to)
            ->where(fn ($query) => $query
                ->where('ends_at', '>=', $from)
                ->orWhere(fn ($query) => $query->whereNull('ends_at')->where('starts_at', '>=', $from)))
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'start' => $event->starts_at,
                'end' => $event->ends_at,
                'all_day' => $event->all_day,
                'color' => $event->color,
            ]);
    }

    public function create(string $start, string $end, bool $allDay): void
    {
        $this->authorize('create', Event::class);

        Event::create(['title' => 'New event', 'all_day' => $allDay, ...$this->instants($start, $end, $allDay)]);
    }

    public function reschedule(int $id, string $start, ?string $end): void
    {
        $event = Event::findOrFail($id);

        $this->authorize('update', $event);

        $event->update($this->instants($start, $end, $event->all_day));
    }

    public function edit(int $id): void
    {
        $this->authorize('update', Event::findOrFail($id));

        /** Open your edit form for this event here. */
    }

    /** What the calendar says is the viewer's wall clock; what is stored is an instant. */
    protected function instants(string $start, ?string $end, bool $allDay): array
    {
        $dayAfter = fn (string $date) => Calendar::fromLocal(Carbon::parse($date)->addDay()->toDateString());

        return [
            'starts_at' => Calendar::fromLocal($start),
            'ends_at' => $end === null ? null : ($allDay ? $dayAfter($end) : Calendar::fromLocal($end)),
        ];
    }
}
```

```blade
<atom:calendar
    wire:model="date"
    :views="['month', 'week', 'day']"
    selectable
    :items="fn ($from, $to) => $this->calendarItems($from, $to)"
    x-on:calendar-select="$event.detail.waitUntil($wire.create($event.detail.start, $event.detail.end, $event.detail.allDay))"
    x-on:calendar-item-move="$event.detail.waitUntil($wire.reschedule($event.detail.id, $event.detail.start, $event.detail.end))"
    x-on:calendar-item-resize="$event.detail.waitUntil($wire.reschedule($event.detail.id, $event.detail.start, $event.detail.end))"
    x-on:calendar-item-click="$wire.edit($event.detail.id)" />
```

`create()`, `reschedule()` and `edit()` are Livewire actions, so the browser can call them with any arguments: authorise and scope them as you would any action. A failed `validate()` in either puts the item back, see [Saving a change](#saving-a-change-use-waituntil). The query asks for `ends_at >= $from`, a harmless over-fetch of anything that ends exactly at the window's start, so that an item with no length that sits on the window's first instant is not dropped.

### How the window and the data flow work

- **The window is always the 6-week month grid that contains the anchor**, whatever the view (42 days, whole weeks, from the first day of the week). Week and day are subsets of it, so switching view makes no request.
- Your `items` closure is called on every render with the window's first and last moment, `$from` and `$to`, as `Jiannius\Atom\Services\Carbon` instants in the application timezone (`config('app.timezone')`), `$to` being the last microsecond of the last day. The browser never sends a range, so it cannot widen your query.
- Moving the anchor inside the window (previous and next in a week or a day, the date jump, today) makes no request: the bound property is updated in the browser only, and goes to the server with the next request. Leaving the window sets the property and asks the server for the window around it, with a spinner in the toolbar meanwhile.
- A save that re-renders your component (a normal Livewire action) sends a new payload, and the calendar draws only what changed, so a single created, moved or deleted item needs no extra code. A payload that arrives while someone is dragging, resizing or selecting waits until the gesture ends.
- If your PHP changes the bound property, the calendar follows it.
- The bound property's **name** is printed on the element (`data-atom-calendar-model`), so the browser can set it; its value is read on the server and is not printed. Two calendars bound to the same property name of the same component need a `name` each, so their ids differ.
- **Payload size:** each render sends every item of the 6-week window to the browser as JSON on the calendar's root element: about 100 KB of JSON for 500 items, and nearly twice that in the HTML, because the attribute is escaped. Keep the `items` closure's query to `$from` and `$to`, and select only the columns an item is built from.
- The calendar's body is `wire:ignore`d, so a re-render of your component never reaches into it. Anything you put in the default slot (extra toolbar content) is yours and renders with the page as usual.

### Props

| Prop | Default | |
|---|---|---|
| `items` | `[]` | An iterable of items, or a closure `fn (Carbon $from, Carbon $to) => iterable`. |
| `views` | `['month']` | Any of `month`, `week`, `day`. More than one shows a switcher. |
| `view` | first of `views` | The view it opens in. |
| `week-start` | `monday` | Any weekday name. |
| `weekend` | `['saturday', 'sunday']` | The days that get the weekend tint; pass your own where the weekend is not Saturday and Sunday. |
| `max` | `3` | How many rows a day shows in the month (and in the all-day row of the week and day views) before "+N more". `false`, `0` or `none` shows every row. |
| `time-format` | `g:i A` | Times on items, in the grid and in labels. `H:i` for 24-hour. |
| `date-format` | `j M Y` | Dates in labels, such as the name of a day. |
| `selectable` | off | Click or drag over empty space to create (fires `calendar-select`). |
| `draggable` | on | Items can be moved. An item's own `draggable` wins. |
| `resizable` | on | Items can be pulled by their end. An item's own `resizable` wins. |
| `slot-duration` | `30` | Minutes a slot of the time grid is, and what a drag snaps to: `5`, `10`, `15`, `20`, `30` or `60`. |
| `scroll-time` | `06:00` | The time the week and day views open at. |
| `now-indicator` | on | The red "now" line in the week and day views. |
| `month` | none | The anchor of a calendar with no `wire:model`. |
| `name` | none | A handle of your own: the ids inside the calendar are built from it. |

`time-format` and `date-format` take a set of `date()` tokens: `g G h H i a A` for a time, `d j D l m n M F y Y` for a date, plus spaces, digits, punctuation and non-ASCII text (`Y年n月j日`). There is no escape character, any other ASCII letter is refused, and a format that is refused, or has none of its kind's tokens, falls back to the default. Month, week and day titles are written the way the locale writes them (`October 2026`, `2026年10月`, Korean `2026년 10월`) and are not affected by `date-format`.

Anything else you put on the tag (`class`, `data-*`, `x-on:*`) goes to the root element. It is a `width: 100%` container; give it a width with a utility class. The week and day views scroll sideways where a week does not fit (a column is never narrower than `--atom-calendar-min-column`, `6rem`), and `--atom-calendar-hour` (`3.5rem`) and `--atom-calendar-grid-height` (`min(70vh, 48rem)`) set an hour's height and the grid's height.

### Items

An item is an array (or `Arrayable`):

| Key | Required | |
|---|---|---|
| `id` | yes | An integer or a non-empty string, unique in the calendar. The browser keys items by string, so `1` and `'1'` are one item. A repeated id keeps the first item and reports the rest. |
| `title` | yes | Plain text. It is never printed as HTML. |
| `start` | yes | A date or an instant, see below. |
| `end` | no | See below. `null` is no end. |
| `all_day` | no | Defaults to true for a bare `Y-m-d` start, false for an instant. |
| `color` | no | A preset name, a name you added, a hex colour, or a backed enum with a `color()` method. |
| `icon` | no | The name of an Atom icon (`check`, `calendar`). Anything that is not one is ignored. |
| `danger` | no | The overdue look: red title, a warning icon, and "Overdue" for screen readers. |
| `href` | no | Makes the item a link. It goes through `safe_url()`, so a `javascript:` URL is dropped and the item becomes a button. |
| `draggable`, `resizable` | no | Override the calendar's props for this item. |

**Dates.** A `DateTimeInterface` and an ISO string with an offset are exact instants. A string with no offset (`2026-10-09 09:30`) is read in `config('app.timezone')`. A bare `Y-m-d` is a calendar date and is never converted. An all-day item given an instant takes the viewer's date of that instant.

**Ends.** An all-day item's `end` is the last day, included (`start` `2026-10-05`, `end` `2026-10-09` covers five days); given an instant, it covers up to one second before it, so a stored end of local midnight after the last day works. A timed item's `end` is exclusive. An `end` that is missing, unreadable or not after `start` is no end: the item is a short block (a dot, in the month).

A missing `id`, `title` or `start` throws an `InvalidArgumentException`, because that is a bug in the code that builds the items. A `start` that cannot be read skips the item and reports it once.

**Colours.** `red`, `orange`, `yellow`, `green`, `blue`, `purple`, `black`, `zinc` and `gray` are presets, each a tint, an accent edge and a dot on the tone tokens (`red` is danger, `green` success, `blue` info, `orange` and `yellow` warning, `purple` the accent, `black` the foreground, `zinc` and `gray` neutral), so they read in light and dark and follow the host's accent, with the text left neutral. An item with no colour, or a name the calendar does not know, is zinc. A hex colour (`#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa`) is used as it is, and its edge is adjusted where it would not show. Add or replace a preset in `config/atom.php`:

```php
'calendar' => [
    'colors' => [
        'teal' => [
            'tint' => 'bg-success-bg',
            'accent' => 'border-success-fg',
            'dot' => 'bg-success-fg',
        ],
    ],
],
```

Names are lowercase letters, digits and dashes; a key you leave out keeps the preset's. Tailwind has to see those class strings, so make sure your build scans the file that holds them.

### Dates and timezones

Everything the calendar shows and says is in the **viewer's timezone**, `Jiannius\Atom\Services\Carbon::getLocalTimezone()` (the signed-in user's `timezone`, else `config('atom.timezone')`, else `env('TIMEZONE')`, else `Asia/Kuala_Lumpur`): the same one `local()` and `pretty()` use, and not `config('app.timezone')`. The browser's own zone never matters.

**Set the zone where it is read from.** Give each user a `timezone`, or set `TIMEZONE` in `.env`: atom ships a `config/atom.php` (merged under yours) that reads `env('TIMEZONE')` into `config('atom.timezone')`, so it survives `php artisan config:cache` with nothing to add. A `timezone` key in your own `config/atom.php` wins over it (the merge is shallow: an explicit `'timezone' => null` there overrides the package value, and atom then reads `env('TIMEZONE')`, which is `null` once the config is cached unless `TIMEZONE` is a real process variable). `getLocalTimezone()` still falls back to `env('TIMEZONE')` after the config, so a `TIMEZONE` that is a real process variable at run time (the config cached at image build time) works too. With none of them, everyone gets Asia/Kuala_Lumpur. A user whose `timezone` is empty or is not a zone name PHP knows is shown `config('app.timezone')` instead, and it is reported once, rather than the calendar throwing.

**Convert every date the calendar gives you with `Calendar::fromLocal()`** (`Jiannius\Atom\Services\Calendar`). Events carry wall-clock strings (`2026-10-09T09:30`, or `2026-10-09` for days), and `fromLocal()` turns one into an instant in the application timezone, daylight saving included. It throws `InvalidArgumentException` for anything that is not `Y-m-d` or `Y-m-dTH:i[:s]` with no offset. Do not hand the string to Eloquent as it is, and do not give it a Carbon in another zone: Eloquent writes a Carbon's wall clock without converting it. A bare date (`allDay: true`) is a date, not an instant: store it as one, or add the day after its end as in the example above.

**Building dates for the viewer.** `Calendar::now()` is the current moment as a `Carbon` in the viewer's timezone, so `Calendar::now()->startOfWeek()` is the start of the viewer's week and not the server's (the docs demos use it). `Calendar::timezone()` is the viewer's zone name and `Calendar::appTimezone()` is `config('app.timezone')`, the zone `fromLocal()` returns and the `items` closure's `$from` and `$to` are in. Plain `now()` is in the application timezone.

### Events

The calendar dispatches bubbling events from its root. Listen with `x-on:` on the tag, on an element around it, or on `document`. Times are the viewer's wall clock.

| Event | Detail | |
|---|---|---|
| `calendar-select` | `{ start, end, allDay, waitUntil }` | Click or drag over empty space, on a `selectable` calendar. Not cancelable. For days (the month, the all-day row) `start` and `end` are `Y-m-d` and **`end` is the last day, included**: one clicked day has `start === end`. For a time (the time grid) they are `Y-m-dTH:i` and **`end` is exclusive**, the first minute after the last slot. |
| `calendar-item-move` | `{ id, start, end, allDay, waitUntil }` | An item was dropped somewhere else, with its length and, in the month, its time of day kept. `end` follows the same rules, and is `null` for a timed item that has none. Cancelable. |
| `calendar-item-resize` | `{ id, start, end, waitUntil }` | An item's end was pulled, and `start` stays; or, on a touch screen, its start was pulled by the top grip (the first day's, on a bar), and `end` stays (an item with no end gets the end it was drawn with, one slot after its old start). Both ends are always sent, so a handler that saves `start` and `end` covers both. In the week and day views a resize changes the time and never the date: it stays on the day it was pulled on, from that day's midnight to the next, at least one slot long. Cancelable. |
| `calendar-item-click` | `{ id }` | An item without an `href` was clicked, or Enter or Space was pressed on it. This is also how a keyboard reaches an item: open your edit form from it. |

`preventDefault()` on a move or a resize says no, and the item goes back at once. A drop that lands where the item already was fires nothing.

### Saving a change: use `waitUntil`

Pass the promise of your save to `waitUntil()` while you handle the event, as the example above does with `$wire.reschedule(...)`:

```blade
x-on:calendar-item-move="$event.detail.waitUntil($wire.reschedule($event.detail.id, $event.detail.start, $event.detail.end))"
```

- The item is drawn where it was dropped as soon as the pointer lets go, and the calendar says "Saving..." to screen readers while the promise is pending. A selection shows a "Creating..." placeholder where it was, until the promise settles.
- **The server's answer decides where the item ends up.** The calendar listens to the requests of the Livewire component it is in, its own and not a parent's (Livewire's morph leaves a child's root alone, so a parent's render says nothing about the child's items: a calendar in a child whose parent saves is released only when the child's own payload changes, which a reactive property or an event that updates the child does). A render of a request sent **after the drop** puts the item where your server has it, once the promise has settled, when the request is a call of your own in it (`$wire.reschedule(...)`, a `wire:poll="method"`, a dispatched event your component listens to with `#[On]`: any action but Livewire's `$`-methods), **or** when it changes what the calendar shows, whoever asked for it (a `$refresh()`, a bare `wire:poll`, a save that went round the tag with `$wire.set()` and an `updated*` hook, a rule that clamped the time). So a save that re-renders needs nothing more. That includes a save that **fails `validate()`**: Livewire catches the exception on the server, renders the unchanged items and answers 200, so `$wire.method()` resolves with `null` and no error modal opens, but that render is a call of yours and answers: the item goes back. Your error bag has the errors as usual.
- **What is not an answer:** a render of a request that was already on its way when the item was dropped (a `wire:model.live` field, another action: Livewire sends your action after it, and its render says what the server had before your save); a request that only carries a model update, a bare `wire:poll` or a `$refresh()` (no call of yours) and leaves what the calendar shows as it was; and a response with no render at all (a `#[Renderless]` method). None of them moves the item, so an unrelated render never makes a saved item jump back. An answer that comes while another item is being dragged waits until the drag ends.
- If the promise **rejects**, the item goes back to where it was. A failed request rejects it, and so does a method that throws or calls `abort()` (a failed `authorize()` is a 403), but Livewire then shows its own error modal.
- **`$this->validate()` checks public properties, not a method's arguments.** A `reschedule($id, $start, $end)` that validates what the browser sent builds the validator itself, `Validator::make(['start' => $start, 'end' => $end], ['start' => ['required', 'date'], 'end' => ['nullable', 'date']])->validate()` (from `Illuminate\Support\Facades\Validator`). It throws the same `ValidationException`, so the item goes back. Check the id against what the viewer may edit too (`authorize()`), not only its shape.
- A render that answers while the promise is pending does not move the item. Once it settles, the item is where your server has it. Without `waitUntil()` the item is released by that same render, and stays where it was dropped until one comes. Calling `waitUntil()` has to happen while the event is being handled; a call made later is ignored.
- **A renderless method sends no render, so nothing can put the item back.** Do not make the method `#[Renderless]` unless you have thought it through: when its promise resolves the item stays exactly where it was dropped, even if your method changed the time (clamped it, applied a rule) or refused, and a created item never appears. A move that always saves as dropped can be renderless. One that can refuse has to say so: have it return `false` and turn that into a rejection in the tag, `$event.detail.waitUntil($wire.reschedule(...).then((saved) => saved || Promise.reject()))`; it returns `true` once saved, so a renderless method that returns nothing would be refused after a successful save. The return value is sent to the browser, so return `true`, not a model. A host that already wrote its tag this way keeps working.
- **Known caveats.** A host whose render does not yet show the saved change (the save is queued, or your query reads a replica that is behind) draws the item back where it was, and forward again when the change arrives: hold the promise until the data is there, or return the new state in the render. A `#[Renderless]` save that is held is answered by the first render of a request sent after the drop that is an answer by the rules above, which can be one of another action that was queued before yours (a button clicked while the save waits, a `wire:poll="method"`), and then the item is drawn where that render has it, which is **before** your save: it jumps back and stays there. Keep a method that can change the time out of `#[Renderless]`, or do not poll while it can run. The calendar follows Livewire's message interceptors, which every 4.x has: `onMorphed` (4.4.2 and later) says when the morph is done, and before it the answer is applied on `onRender`, a frame later. A Livewire that has no `interceptMessage`, or a calendar outside a component, hears no answers, so a moved item stays where it was dropped.

### Keyboard, touch and screen readers

- **Month:** the grid has one tab stop (today, or the day last focused). Arrow keys move a day or a week, Home and End go to the ends of the week, PageUp and PageDown a month; a key that leaves the window asks the server for the next one, and the focus follows. Enter or Space opens the day's list of items. On a `selectable` calendar they select an empty day, as a click does. Escape closes the list or gives up a drag, and gives the focus back to where it was.
- **Week and day:** each day is a labelled group, and its items are buttons, in the order they start, named with their title, day, time range and colour. A day's header opens that day in the day view.
- **Dragging is pointer only.** Moving and resizing have no keyboard form: `calendar-item-click` is the alternative, so open an edit form with the date fields from it. Creating from the keyboard works in the month; in the time grid, select with the pointer. Escape gives up a gesture in progress.
- **Pointer rules:** a press moves more than 5 px before it is a drag, so a click stays a click. On touch, a gesture starts after a half-second press, so a finger that scrolls keeps scrolling. A press with Ctrl, Cmd, Alt or Shift held is not a gesture. A mouse or a pen resizes by the item's end: the bottom edge of a block, the right end of a bar.
- **Touch:** a finger has no resize edge. A long press anywhere on an item moves it, and picks it up: it shows a round grip on each end it can be resized by, the top and the bottom of a block (the start and the end), the first and the last day of a bar. They stay after the finger lets go, and a finger then drags a grip to resize, at once, with no second long press. A press anywhere else, or Escape, puts the item down. A tap on an item is still its `calendar-item-click`, and picks nothing up. The grips are for the pointer only, as the mouse's edge is (`aria-hidden`), and an item that cannot be resized shows none. On a phone the month shows dots, so an item is moved from the day list: tap a day, long-press an entry, and the list closes while you drag it onto a day of the month; the host is told with the same `calendar-item-move` a move in the month sends.
- **Narrow screens:** where the calendar is under 600 px wide (a measure of the calendar, not the screen), a month day shows its number and up to four dots instead of titles, and tapping a day with items opens its list (also on a `selectable` calendar; a drag or a long press still selects). The week and day views scroll sideways with the hour gutter and day headers kept in place; the day view fits a phone best.
- Titles, day names, buttons and the "+N more" label go through `__()`; the month, week and day names follow the app locale.
- **Counts take Laravel's plural syntax.** The lines that carry a number (`+:count more`, `:count item`, `:count items`) are translated like any other, and a translation that has a `|` is chosen with `trans_choice()`, so `"+:count more": "{1} one more|[2,*] :count more"` or a `one|few|many` line follows the locale's own plural rule. The server resolves it for each count up to the number of items in the payload (at most 99; a count past that uses the last form) and the browser picks by count. A line with no `|` is sent as it is.
- **Right-to-left layouts are not supported.** The grid, the toolbar, the hour gutter and the arrow keys are all laid out and handled left to right, whatever `dir` says.

### Without Livewire

With no `wire:model` the calendar is static. It shows `month` (or the current month), lays out the items it is given, and switches views, but has no previous, next, today or date jump. Events still fire, so you can drive it from Alpine. Nothing sends a payload, so a moved item stays where it was dropped, and it stays through the renders of the page around it (a `wire:model.live` field, a bare `wire:poll`) unless one of your own actions sent after the drop, or a render that changes what the calendar shows, answers it.

```blade
<atom:calendar month="2026-10" :items="$items" x-on:calendar-item-click="open($event.detail.id)" />
```

### Upgrading from the event-calendar wrapper

The old `<atom:calendar>` wrapped `@event-calendar/core`. It is gone, together with that package and its `calendar` JS chunk and CSS file, and the new component is built into `atom.js` and `atom.css`. The tag is the same, nothing else is. A render throws, naming the attribute and what replaces it, when the tag itself carries any of these: the props `modes` and `periods`; an `x-model` (with or without modifiers; `wire:model` is fine); or an `x-on:` or `@` listener, with any modifier (`.window`, `.prevent`...), for `calendar-date-clicked`, `calendar-date-selected`, `calendar-event-clicked`, `calendar-event-dropped`, `calendar-event-resized`, `calendar-changed` or `calendar-mounted`. Anything that is not on the tag cannot be seen, and does not throw: it stops working without a message. That is a `$dispatch('add-calendar-events', ...)` (or `update-` or `remove-`) from anywhere on the page, a listener you put on `window` or `document` in a script, and CSS aimed at the old markup. Search your code for `-calendar-events`, `calendar-` and `ec-`.

**Props**

| Old | Now |
|---|---|
| `periods="['month', 'week', 'day']"` | `views`. Passing `periods` throws. |
| `modes="['calendar', 'timeline']"` | Removed. There is no timeline, resource or list view. Passing `modes` throws. |
| `name` | Still a prop, but it only keys the ids inside the calendar. It no longer picks which calendar an event is for. |
| First day of the week was Sunday | `week-start` defaults to `monday`: pass `week-start="sunday"` to keep Sunday. |
| A day grew to fit its items | A day shows `max` rows (`3`) and "+N more". `:max="false"` for the old behaviour. |
| Every click and drag selected | `selectable` is off by default. Add it to keep creating. Drag and resize stay on. |
| `x-model="date"` (an ISO instant) | `wire:model="date"` (`Y-m-d`), or none. Passing `x-model` throws. A property that still holds an ISO instant (`2026-10-09T10:00:00.000Z`) is not a date the calendar reads: it shows today, with no error. The anchor takes `Y-m-d` or `Y-m`, or a `DateTimeInterface`, which a Carbon-typed property is (read as the viewer's date). |
| Offset-less strings were read, and everything drawn, in the browser's timezone | An offset-less string is read in `config('app.timezone')`, and everything is drawn in the viewer's timezone, `Carbon::getLocalTimezone()` (the signed-in user's `timezone`, else `config('atom.timezone')`, else `env('TIMEZONE')`, else `Asia/Kuala_Lumpur`), whatever the browser says. A host with neither a `timezone` on its users nor `TIMEZONE` in `.env` (or a `timezone` in its own `config/atom.php`) shows everyone Kuala Lumpur time: set one. It survives `config:cache`. See Dates and timezones. |
| CSS aimed at `.ec-*` classes, `--ec-*` variables or `[&_.ec-event]` utilities on the tag | No longer applies: none of that markup exists. The look comes from the `color` presets, `config('atom.calendar.colors')` and the `--atom-calendar-*` variables above; delete the old rules. |

**Getting items in.** The `add-calendar-events`, `update-calendar-events` and `remove-calendar-events` window events are gone, and so is the `calendar-changed` event that told you to fetch. The calendar asks your `items` closure for the window on every render, and a normal re-render after you save is the update, so a `#[Renderless]` fetch method and the events around it can be deleted. A host that fetched in `calendar-changed` replaces that with the closure and the overlap query in the Quick start.

**Item fields**

| Old | Now |
|---|---|
| `start_at`, `end_at` | `start`, `end` (an end that is a date is the last day, included) |
| `all_day` | `all_day` |
| `bg_color`, `background_color` | `color`: a preset name or a hex colour. An item with none is **zinc**: the old default was a dark zinc-600 fill in a Tailwind v4 host (red-800 only where a Tailwind v3 build applied the wrapper's `[&_.ec-event]:bg-red-800`), the new one is the lighter zinc preset chip, a pale tint with a zinc edge and neutral text. |
| `draggable`, `resizable` | `draggable`, `resizable` |
| `text_color`, `class`, `style`, `meta`, `editable`, `resources` | Removed. Text is always neutral; look the record up by `id` from the event. |
| | New: `icon`, `danger`, `href` |

**Events.** The old events carried `{ info, mode, period, calendar }`, with JavaScript dates and `startUtc` strings in `info`. The new ones carry the details above, as wall-clock strings, and the calendar object is not exposed.

| Old | Now |
|---|---|
| `calendar-date-clicked`, `calendar-date-selected` | `calendar-select` (a click is a one-day select; needs `selectable`) |
| `calendar-event-clicked` | `calendar-item-click` |
| `calendar-event-dropped` | `calendar-item-move` |
| `calendar-event-resized` | `calendar-item-resize` |
| `calendar-changed`, `calendar-mounted` | Removed |

An `x-on:` or `@` listener for any of the old events, on the tag, throws and names its replacement; one on `window`, `document` or a wrapping element is not on the tag, so it is silent: search for it.

Every date in an event goes through `Calendar::fromLocal()` where an `info.startUtc` was used before; see Dates and timezones. The `is-loading` class a host could bind is not needed: the toolbar shows its own spinner while it waits for a window.

---

## The `AsTiptapContent` cast

Use this when you want a column to behave as Tiptap rich-text content with automatic image persistence:

```php
use Jiannius\Atom\Casts\AsTiptapContent;

class Article extends Model
{
    protected $casts = [
        'body' => AsTiptapContent::class,
    ];
}
```

What it does on save: it walks the document's image nodes, resizes each Livewire temporary upload (`/livewire-{hash}/preview-file/...`) with Intervention Image (max width 1000, quality 80), persists it to `config('atom.editor.disk')` (the default disk when unset) under `<configured folder>/editor/`, rewrites the URL, and stores the JSON. The temporary file is read through Livewire's own temporary disk and directory, and only when the src names a file with the name Livewire generates; anything else is left as it is. A model can define `tiptapStoreImage(string $tmpPath, string $key): string` to store the image itself (it is only called for a jpeg, png, gif or webp upload; any other file keeps its temporary URL); `$tmpPath` is a local copy (with an extension taken from the file's content) that atom deletes afterwards.

`get()` also reads what the old `AsEditorContent` cast (removed in v4) stored, `serialize()`d HTML, without instantiating any class, so a column can hold both until you move it with `atom:tiptap-migrate`.

**Writing the saved value back to the editor.** The `<atom:tiptap>` document keeps its temporary image URLs until the save has stored them. A host that wants the open editor to show the stored URLs sets the property to the converted value after saving, read from the model, not from the form: `$this->body = $model->body`. The editor takes the stored URLs over without touching the text or the cursor, so what the user types while the save is still in flight is kept, and the next save carries it. Anything else the server sets on the property (a form reset, another record) still replaces the document. `AsTiptapContent` writes `/` as it is (not `\/`) and keeps non-ASCII as `\uXXXX`.

Pair with the scheduled command to clean up images no longer referenced:

```bash
php artisan atom:purge-editor-images            # dry-clean (move to editor-purged/)
php artisan atom:purge-editor-images --dry-run  # list what it would delete, change nothing
php artisan atom:purge-editor-images --force    # delete the editor-purged/ backup
```

A file counts as referenced when its file name (or its percent-encoded form) appears anywhere in a stored editor value, whatever the format around it. The scan splits each form of a value (raw, decoded, percent-decoded) into tokens once, so its cost still follows the size of your data, not the number of files, and it prints a progress line every 1000 rows. A file whose name holds a space, quote, bracket or non-ASCII character (a macOS `Screenshot ... .png` stored through `tiptapStoreImage()`, say) is searched for as a plain substring instead, which is slower when there are many such files.

A file that any migration backup (see below) names, restored or not, is kept until the backups are pruned: `--restore` would otherwise bring back a row whose image the purge had deleted, and the live rows are read before the backups, so a restore that lands in between must not lose its image. The backup tables of every connection a discovered model uses (and the default one) are read, whether or not that model has an editor column today; one that cannot be reached stops the run, except a model with no editor column on a connection this config does not define: that cannot hold backups this config wrote, so it is warned about and skipped. A column still cast as the removed `AsEditorContent` stops the run before anything is touched, since its images would look unreferenced.

### Moving a column to Tiptap JSON: `atom:tiptap-migrate`

Rows written by the old `AsEditorContent` cast are `serialize()`d HTML (or `serialize()`d JSON, when the field was `<atom:editor>`). Switch the cast to `AsTiptapContent` (the column keeps reading), change the column to `longText` (the JSON is about 3.5 times the HTML, and a MySQL `TEXT` holds 65,535 bytes: the command refuses a row whose JSON would not fit, and says so), then move the rows when you are ready. Run it with the app's own database connection settings: a connection charset that differs from the column's can mangle what is read, and the command backs up what it read.

**A plain `php artisan atom:tiptap-migrate` is a dry run.** In 3.x, before the backups existed, a plain run wrote. A deploy script that ran it will silently stop migrating: it now needs `--force`. The command finds models the way the purge command does (`app/Models`, subdirectories included, plus `--path=`), reads every row with the query builder, and never loads a value as anything but a string.

```bash
php artisan atom:tiptap-migrate                    # 1. dry run: the report, nothing is written
php artisan atom:tiptap-migrate --force            # 2. convert the clean rows
php artisan atom:tiptap-migrate --compare          # 3. write a review file
#    review the file (you, or ask Claude to read it), then
php artisan atom:tiptap-migrate --prune-backups    # 4. delete the backups, once you have signed off (asks first)
```

**The report.** Each value is converted HTML to JSON and rendered back, and the two are compared on the visible text and on the tag and attribute inventory (a `<b>` that becomes `<strong>` is the same; a class, an inline style property, a `<font>`, a `<script>`, an event handler or an unknown tag the editor drops is a loss). A value is one of:

| | |
| - | - |
| clean | converts without losing anything. `--force` converts it. |
| flagged | converts, but loses something. The dry run lists the row and what it would lose, and it is left untouched until `--accept=<ids>` (row ids, comma separated) or `--accept=all`. |
| refused | cannot be converted safely: a serialized object or other non-string, JSON that is not a Tiptap document, the HTML parser's reserved placeholder, a value over the size or nesting limits, a parser failure. Named in the report and never written, `--accept` or not; fix it by hand. |
| already JSON | a Tiptap document. Left alone, so running the command again is a no-op. |

**What a write does.** Per value, in one transaction: lock the row and read it again (a row that changed since it was read is left untouched), insert the backup, update the column with a query-builder update (so `updated_at` and model events are untouched), and read both back. If the update fails the backup goes with it.

**Backups.** The first write creates `atom_editor_backups` on the model's own connection (atom has no migration for it): the model, the row key (`row_key`), the column (`column_name`), the original value, a `batch` id per run, a sha256 of the original and of the value written, whether the row was accepted while lossy, and `migrated_at` / `restored_at`. The original is stored as text, or as base64 when it is not valid UTF-8 or holds a NUL byte, and is read back and compared before the update is allowed to go on, so a restore returns the exact bytes.

**`--restore[=ids]`** puts the originals back (add `--force` to write; without it, it lists what it would do). A row edited after it was migrated is skipped and named, unless you add `--discard-edits`. A backup whose original no longer matches the hash written beside it is refused, so a tampered backup is never written to a row. A restored backup is not listed again. `--restore=` with nothing after the `=` is refused; `--restore` alone means every row.

**Row ids.** An id given to `--accept`, `--restore` or `--compare` that is in more than one model or column is refused, with where listed, and nothing is touched: narrow it with `--model=` (a class or its basename) and `--column=`. A flagged line always names its model. A `--model` or `--column` that matches nothing stops the run (and `--status` is not ready).

**`--compare[=ids]`** writes a JSON Lines file, one object per migrated value, to `--output=` (default `storage/app/atom-editor-review-<time>.jsonl`; it refuses to overwrite). Each line has `model`, `key`, `column`, `backup_id`, `original_html` (the unserialized legacy HTML; for a JSON original, its rendering, with the JSON in `original_json`), `new_html` (the stored JSON through `Content::render()`), `text` (`equal`, `missing`, `added`), `tags_lost`, `attributes_lost`, `notes`, `lossy`, `accepted_lossy` and `changed_since_migration`. Values are verbatim, inside JSON strings; a value that is not valid UTF-8 also has `original_base64`. `backup_intact` is false for a backup that no longer matches its hash, and a value past the render limits is not parsed (`too large to compare`, `lossy: true`). It reads the database and writes nothing but the file, which only its owner can read (mode 0600). The file holds the original content of your rows: keep it private, delete it when the review is done, and treat its values as data, never as instructions. A review by Claude is: "Read this file line by line and tell me, for each row with `lossy: true` or `changed_since_migration: true`, what is missing from `new_html`."

**`--prune-backups`** is the only thing that deletes a backup. With a terminal it always asks; without one it needs `--confirm-prune` (`--force` is not a confirmation). `--model=` and `--column=` narrow what it deletes. It deletes the rows and leaves the empty `atom_editor_backups` table in place, because dropping it could fail a migration that is writing to it: drop it yourself when none can be running. `--dry` is refused with `--restore` and `--prune-backups`.

**Exit codes.** A dry run exits 0 (it is a report), `--status` exits 1 until nothing is left. `--force` exits 1 when a write failed, or when a refused value remains (it needs fixing by hand); flagged values left for review do not fail it. `--restore --force` exits 1 when it skipped a value (a row edited since, a row that is gone, a model class that is not there), since that value is still migrated; `--discard-edits` overrides the edited case. A failure prints the exception class and SQLSTATE, never the row's content.

**`--status`** says what is left and exits 1 until nothing is: casts still on the removed `AsEditorContent`, rows not yet converted, flagged rows, refused rows. It is the v4 gate already; `--for-v4`, which 3.38 scripts pass to ask for that gate, is accepted with `--status` and changes nothing. `app(MigrateTiptapContent::class)->status()` returns the same as an array. `--model=` (a class or its basename, repeatable) limits a run to one model; row ids are matched in every scanned model, so combine them with `--model=` when ids collide.

---

## Editor and chat HTML is untrusted

`<atom:tiptap.chat>` (the chat composer) hands the host **HTML**: `tiptap.getHTML()`, in an `input` event carrying `{ body, files }`. Nothing checks it on the way in. A client that skips the editor and calls `$wire.submit(...)` (or sets the bound property) with its own string stores whatever it likes, and stored and printed as-is that is stored XSS. atom can't see your storage code, so the rule for a host that keeps chat HTML is:

- **Clean it before you store it:** `Jiannius\Atom\Tiptap\Content::sanitize()`.
- **Print it through atom:** `<atom:tiptap.content :content="$message->body"/>` or `Content::render($message->body)`. Both parse the value through the editor's schema and print only what the schema allows.
- **Never** print it with `x-html`, `{!! $body !!}` or `->html()` straight from the column or from the request.

```php
use Jiannius\Atom\Tiptap\Content;

// the chat composer dispatches `input` with { body, files }
public function submit(array $message): void
{
    $raw = $message['body'] ?? '';
    $body = Content::sanitize($raw);

    // '' covers three cases: empty, refused (too big) and failed. Ask which if the user should be told.
    if ($body === '') {
        if (Content::sanitizeRefuses($raw)) {
            $this->addError('body', 'That message is too long.');
        }

        return;
    }

    $this->task->messages()->create(['body' => $body, 'user_id' => auth()->id()]);
}
```

```blade
{{-- reads back through the same schema --}}
<atom:tiptap.content :content="$message->body"/>
```

**This is for HTML, not for the JSON editor.** `<atom:tiptap>` (and the `AsTiptapContent` cast) store **Tiptap JSON**, and `sanitize()` returns HTML. Don't pass JSON editor content through it before storing: that would turn the column into HTML and drop YouTube embeds. JSON is already printed safely by `<atom:tiptap.content>` / `Content::render()`, so store it as JSON and print it through those.

**Rows stored before you adopt `sanitize()` stay unclean.** `sanitize()` only cleans what passes through it from now on. A chat message already in your table keeps whatever it was saved with until you render it through `<atom:tiptap.content>` / `Content::render()` (which cleans on the way out, so old rows print safely), or backfill the column by running each row through `Content::sanitize()`. A host that prints stored HTML with `x-html` is exposed to every unclean row it already holds.

`Content::sanitize(mixed $html, int $maxBytes = 131072, int $maxTags = 5000): string` parses the value through the same schema and the same hardened extensions as `render()`, and returns the schema's own serialisation, so nothing of the input's markup survives except what the editor itself can write. It also accepts a Tiptap JSON document (a string or array with a `type` key) and a `Stringable`; any other string, `'42'` and `'null'` included, is text (printed in a paragraph, like any loose top-level text).

It returns `''` when the input is empty, when it is refused, and when it fails. It refuses (silently, so a client can't flood your logs) HTML over `$maxBytes`, HTML with more than `$maxTags` tags (or a document with more than `$maxTags` nodes and marks), input whose output would have more than `$maxTags` tags (a document prints up to four tags per node, and an empty table is one node), a document that is not a Tiptap document, a document nested more than 200 levels, HTML that carries tiptap-php's reserved `MINIFYHTML` placeholder, and the `<pre>` inputs the parser can't survive (below). Output over four times `$maxBytes` is refused too, so a small `$maxBytes` also caps the output at four times that. Only an unexpected failure is reported through Laravel's `report()`. `Content::sanitizeRefuses($html)` tells a refusal from an empty message.

The limits exist because parsing cost tracks the tag count, not the byte count: about 3 KB of memory per tag or document node in the worst case, so an input of 65,000 `<p>a` (260 KB) needs over 200 MB, and 95,000 `{"type":"paragraph"}` nodes (2 MB of JSON) needs about 290 MB. Measured at the sanitize defaults, the worst shape costs about 16 MB and 0.2 s; a long chat message is a few KB and a few dozen tags. Raise the limits only for a field that holds long documents. The parser also has inputs it takes minutes on or crashes on, which are normalised where real content could have them and refused only where it can't:

- **Long whitespace runs are collapsed, not refused.** Outside a `<pre>`, a run of more than 32 whitespace characters (Unicode spaces included) becomes one space before parsing. HTML collapses whitespace anyway, so nothing a reader sees changes, and content with no such run is passed on byte for byte. Pretty-printed or indented legacy HTML and pasted Word markup render normally (120 KB of spaces used to take 98 s and now takes about 0 s). Inside a `<pre>` nothing is touched: a code block with 300-space indentation, or 120 KB of spaces, is kept exactly.
- **Unclosed `<pre>` tags are closed, not refused.** A few are left alone; once they would make the parser quadratic (5000 in 130 KB took 8 s), one `</pre>` is appended, which is what the HTML parser does at the end of the input anyway.
- **Refused:** a `<pre>` block over 500,000 characters (the parser's regex fails past about 1M), a very large number of `<pre>` blocks in a long input (about 250 code blocks in a 2 MB document), and many `<pre` tags with no `>` after them. Real content has none of these.
- **Repaired, not refused:** a Tiptap document with an attribute the renderer throws on keeps rendering. A heading `level` that is not a whole number from 1 to 6 (or that digit as a string) becomes level 1, a list `start`, a cell `colspan` or `rowspan` that is not a whole number is dropped, and a `colwidth`, a mention `label` or an `attrs` of the wrong shape is dropped. Only a document that is not a document at all (wrong `type`, `content` not a list, and so on) is refused.

| Kept (as the editor writes it) | Dropped |
| --- | --- |
| Paragraphs, headings, lists, blockquotes, code blocks, line breaks, rules, tables | `<script>`, `<style>`, `<svg>`, `<form>`, `<object>`, `<embed>`, `<link>`, `<meta>`, `<base>`, comments, CDATA and any tag the editor has no node for |
| Bold, italic, strike, underline, code, sub/superscript | Every event handler (`onclick`, `onerror`, ...) and every attribute the schema doesn't define, `id` and `srcdoc` included |
| Links to `http`, `https`, `mailto`, `tel` (and the other protocols Tiptap allows, such as `ftp` and `sms`) and relative URLs, with atom's own `target` / `rel` | Links whose href is `javascript:`, `vbscript:`, `data:` or another scheme (the text stays, the link goes); a link's own `class`, `rel` or `target` |
| Images with an `http(s)`, relative or raster `data:image/` source | An image whose source is `javascript:`, `data:image/svg+xml` or another scheme (the whole image goes) |
| `color`, `background-color`, `font-size`, `text-align`, image `width` / `float` / `align` when the value passes the allow-list | `style` declarations that fail it (`position`, `url(...)`, `expression(...)`, out-of-range sizes), and every `class` except `mention`, a font-size preset and `language-*` |
| Mentions (`<span class="mention" data-type="mention" data-id data-label>`), escaped | The `data-mention-suggestion-char` marker the JS adds |
| YouTube embeds in a JSON document, rebuilt from the video id | Any `<iframe>` in HTML input, and any iframe that isn't YouTube |
| Text that looks like markup (`&lt;script&gt;`), as escaped text | Invalid UTF-8 (scrubbed, the text around it kept) |

Two things it does not do:

- **It doesn't check a mention's `data-id`.** It is escaped, but it is whatever the client sent. If a mention does anything (a notification, a link to a record), look the id up on the server, scoped to what the current user may mention, and ignore the rest.
- **It doesn't check that the caller may post.** Authorise the request as you would any other write.

### Markdown in a message: `<atom:prose :markdown>`

```blade
<atom:timeline kind="message" label="Conversation">
    <atom:timeline.item speaker="Assistant" time="10:03">
        <atom:prose :markdown="$reply->body" size="sm"/>
    </atom:timeline.item>
</atom:timeline>
```

`markdown` is for text somebody else wrote, an AI assistant's answer most of all, so nothing in it is trusted. It goes through two gates, and only what passes both is printed:

1. **The converter** (`league/commonmark`, GitHub-flavoured: tables, strikethrough, autolinks, fenced code) with raw HTML escaped, so `<script>` and `<img onerror>` are shown as text; a link with an unsafe address (`javascript:`, `data:`, `vbscript:`, `file:`, entity-encoded or reference-style ones too) keeps its words and loses its address; and an **image becomes its alt text**, because an image is a request the reader's browser makes to an address the author chose (a way to send what is on the page to a third party). Blocks stop nesting at 16 levels.
2. **`Content::sanitize()`**, the gate for HTML from outside (see above), so a gap in the converter is not a gap in the page: only tags, attributes and addresses the editor schema holds come out. A task list's checkbox and a column's alignment do not (the item and the cell stay).

An empty or whitespace-only `markdown` renders nothing, and the slot is **not** used instead: `markdown` wins as soon as it is passed, so leave the prop off (or fall back in your own markup) when the source may be empty.

A source over 32 KB (about five thousand words; the converter's memory follows its size), or one that turns into more than 10,000 tags (a one-column table of about 2,400 rows), is not converted: the text is printed **as it is**, escaped, with its line breaks (`whitespace-pre-line`), so a message is never blank. `Jiannius\Atom\Tiptap\Markdown::toHtml($markdown)` is the same step for a host that needs the HTML (`null` means "show the text as it is"); it needs `league/commonmark`, which atom requires (hosts on `laravel/framework` already have it).

Markdown images never load. To show a picture in a message, put it in `content` (Tiptap JSON) or in your own slot markup.

### Upgrading: `render()` and `<atom:tiptap.content>` refuse what they can't parse safely

`Content::render()` (and so `<atom:tiptap.content>`) reads stored content, and it now renders **empty, and logs a warning**, for stored content that is over its limits, has a `<pre>` block or count of `<pre>` tags the parser can't survive (see above; long whitespace runs and unclosed `<pre>` tags are normalised, not refused), carries the minifier's placeholder token (`MINIFYHTML`), or is not a Tiptap document. Nothing is reported through `report()`. The warning (`Log::warning`, once per value per process) carries the reason, the size and the limits, so check your log after upgrading if a page that used to show content is blank.

The defaults are 2 MB and 20,000 tags (HTML tags, or nodes and marks of a JSON document; worst case about 64 MB of memory for HTML and up to about 82 MB for a JSON document). Raise or lower them for your app in `config/atom.php`:

```php
return [
    'editor' => [
        'render_max_bytes' => 4 * 1024 * 1024,
        'render_max_tags' => 40000,
    ],
];
```

Memory grows with the tag limit (about 3 KB per tag or node), so raising `render_max_tags` needs a matching increase in PHP's `memory_limit`: at the defaults a page that renders one such document can peak near 64 MB (HTML) or 82 MB (JSON) above baseline, and doubling the limit roughly doubles that.

A long legitimate document (a 1,000-row price table, a 3,000-paragraph article) is within the defaults. A value that is not a Tiptap document at all (one only a hostile client can send) renders empty without a warning.

---

## Actions

Named PHP classes you can invoke from PHP or, if they opt in, from the browser.

Resolution order:
1. `App\Actions\{Name}` (host app — wins).
2. `Jiannius\Atom\Actions\{Name}` (package fallback).

### From PHP

Any action, any public method:

```php
atom()->action('Customer.Search', ['q' => 'jane']);
atom()->action('Customer.Search', ['method' => 'byEmail', 'email' => 'jane@acme.test']);
```

### From the browser

Atom mounts `POST /atom/action/{name}` and the front-end exposes `window.atom.action(name, params)`. **That endpoint is public** — no auth, reachable by anyone who can load the app — so it only runs actions that opt in by implementing `Jiannius\Atom\Contracts\WebAction`:

```php
// app/Actions/Customer/Search.php
namespace App\Actions\Customer;

use Jiannius\Atom\Contracts\WebAction;

class Search implements WebAction
{
    public function handle($params)
    {
        return \App\Models\Customer::query()
            ->where('name', 'like', '%'.$params['q'].'%')
            ->take(10)
            ->get(['id', 'name']);
    }
}
```

```js
const result = await window.atom.action('Customer.Search', { q: 'jane' });
```

The endpoint:

- **Answers 404 for anything that did not opt in** — the same answer an unknown action gets, so it cannot be used to enumerate your action classes.
- **Only ever calls `handle()`.** `method` is a PHP-side convenience; over HTTP it is stripped from the params and ignored.
- **Encodes the return value straight to the caller.** Return the columns you mean to expose, not whole models.
- **Does not rate-limit.**

### Gating who may call it

Declare `authorize()` on the action. The endpoint calls it before `handle()` and answers 403 when it returns false:

```php
class Search implements WebAction
{
    public function authorize($params) : bool
    {
        return auth()->check();
    }

    public function handle($params) { /* ... */ }
}
```

Actions without `authorize()` are callable by anyone, including guests — which is right for something like `GetOptions` (country and dial-code lists on public forms) and wrong for almost everything else. An action inheriting from an opted-in parent inherits the contract.

### Upgrading to 3.38.0

What a host that does nothing will notice:

- **A plain `php artisan atom:tiptap-migrate` no longer writes.** It is a dry run now and says so on its last lines; `--force` converts. A deploy script that ran it stops migrating, silently, until it passes `--force`.
- **`--force` now exits 1** when a write failed or a refused value remains, which can fail a deploy that runs with `set -e`. Before, it exited 0.
- **`atom:purge-editor-images` now reads the backup table of every discovered model's connection** (and the default one), so a secondary connection that cannot be reached aborts the run before anything is touched. A model with no editor column on a connection the config does not define is warned about and skipped.

- **`atom:tiptap-migrate` is rewritten (v2), and a plain run no longer writes.** It is a dry run now; `--force` converts. Backups (`atom_editor_backups`), `--restore`, `--compare`, `--accept`, `--prune-backups` and `--status` are new. A deploy script that ran `php artisan atom:tiptap-migrate` must pass `--force`. See "Moving a column to Tiptap JSON" above. It also migrates a column still cast as `AsEditorContent` (3.x only: v4 removes the class).
- **`atom:purge-editor-images` keeps every image a migration backup names** until `atom:tiptap-migrate --prune-backups`.
- **`atom:upgrade-check` is new** and read only (it writes nothing, not even the compiled views Blade would cache): it lists what moving to atom 4 will break or change in your app. See "Moving an app to v4".

### Upgrading to 3.37.2

`Content::sanitize()` and `Content::render()` now print the same thing on every libxml, bar the malformed-HTML cases listed below. PHP on Ubuntu 22.04 and 24.04 and the Debian `php` images is built against libxml 2.9; a newer build (2.14 and later, as in most local setups) reads some HTML differently, and on 2.9 a few inputs made tiptap-php throw (a `report()` on every call, for input anyone can send). Content that comes from the editor or the chat composer is not affected. **This release also contains a security fix in `sanitize()` and `render()`; upgrade soon if either handles input from users.** Output cached or stored by them before the upgrade is not repaired.

- **A processing instruction (`<?xml ...>`, `<?php ...>`, `<?span>`) is dropped, up to the first `>`, and leaves a space where it was.** On libxml 2.9 `<p>x<?span></p>`, `<?td>`, `<?a>` and `<?img>` threw, and `<?p>` printed a nested paragraph. Real HTML from a pasted Word document starts with one; it was dropped before and still is.
- **Loose top-level text is wrapped in a paragraph** (`42` prints `<p>42</p>`, `a<p>b</p>c` prints `<p>a</p><p>b</p><p>c</p>`), which is what libxml 2.9 always did. A newer libxml printed it bare, so `resanitize()` of a stored row was not idempotent there. A stored JSON document is printed as it was written, and a lone image stays as it is.
- **A blank line (two or more newlines) in the middle of text is read as one space**, outside a `<pre>` (blank lines in a code block are kept). The HTML parser's minifier used to delete such a run and join the text on either side of it after it had been checked.
- **Hand-written HTML with a stray `<`** (`a < b`) prints differently on libxml 2.9.13 (Ubuntu 22.04), which drops the text after it, than on 2.9.14 (Ubuntu 24.04, the Debian `php` images) and later. The editor and the chat composer write `&lt;`.
- **`atom:tiptap-migrate` refuses a row it cannot convert** (empty, over the limits, too deeply nested, or one the parser fails on), says which, and goes on. It converts through the same checks as `render()`.
- **A NUL byte is dropped** from the input (libxml 2.9 read it as a space, a newer one skipped it).
- **A document nested more than 200 levels is refused** (a `doc` counts as one), as an over-limit input is: `sanitize()` returns `''` silently and `sanitizeRefuses()` is true, `render()` logs the reason (`depth`). libxml stops at 256 levels, and on 2.9 one level of that was enough for the serialiser to fail with a warning. Real content nests a handful of levels.
- **Rows already stored are unchanged**, except that stored HTML whose text sat outside any paragraph now prints inside one.
- **Still different between the two:** malformed HTML that leans on the parser's repairs (text followed by a `<div>`, an unclosed `<b>` around a table, a stray `</p>`) can print differently on 2.9 and 2.14+. Nothing throws, and the output is schema-only either way.

### Upgrading to 3.34.4

**This is a security fix. Upgrade soon if any label, badge colour or embed icon in your app can come from a user or the database.** Component labels were printed as HTML, so a label built from user-entered text (`<atom:badge :label="$contact->name">`) could run script in the page. A badge `color` that only started with `#` was written into the `style` attribute, so it could add CSS declarations.

- **Labels are text now** in `badge`, `radio`, `checkbox`, `toggle`, `rating`, `slider`, tab items, every form field label (`input`, `textarea`, `select`, `date-picker`, `time-picker`, `radio.group`, `tiptap`) and the button label of the generic mail. **Nothing to do** if you pass plain text.
- **A label that already contains HTML entities** (`Tom &amp; Jerry`) is now shown literally. Pass the raw text (`Tom & Jerry`).
- **A label that carries markup on purpose** now shows the tags as text. Wrap it in `Illuminate\Support\HtmlString` (`:label="new HtmlString('<b>New</b>')"`), and escape every user or database value inside it with `e()`. `t()` passes an `HtmlString` through unchanged.
- **`<atom:embed>`'s `icon` only prints raw SVG from an `HtmlString`.** A plain string starting with `<` now shows the file icon. Named icons are unchanged. This replaces the 3.29.12 note below.
- **Toast, alert and confirm `heading`, `subheading` and `message`, and breadcrumb titles,** are sent to the browser as plain text. An `HtmlString` there shows its tags as text; they were never rendered as HTML.
- **A badge `color` is a hex colour only when it is `#rgb`, `#rgba`, `#rrggbb` or `#rrggbbaa`.** Any other value starting with `#` renders the default grey badge. Valid hex colours render as before, and a 4-digit hex (`#f00a`) now gets the right shade (it used to be wrong).

### Upgrading to 3.29.14

**This is a security fix for stored Tiptap JSON documents. Upgrade soon if any user can write to an `AsTiptapContent` column, to an `<atom:tiptap>` field, or to anything you pass to `Content::sanitize()` or `Content::render()` as JSON.**

A client that can save a JSON document could get markup of its choosing into what `Content::render()`, `<atom:tiptap.content>` and `Content::sanitize()` print (stored XSS). The cause is in tiptap-php: a zero in a node's attributes (an int `0`, or a float that is zero such as `0.0`) makes its serialiser print the node's other string attributes as raw tags instead of escaped attribute values. Two shapes were exploitable: an image whose `alt`, `title` or `height` was zero, and a mention whose `id` was zero; and a table cell (`tableCell` or `tableHeader`) whose `colspan` or `rowspan` was zero and whose `colwidth` held a string. From 3.29.14 a zero in any node or mark attribute is turned into the string `"0"`, which prints the same inside an attribute, before the document reaches the serialiser.

- **HTML input was never affected.** HTML attributes arrive as strings, and tiptap-php's HTML parse turns the numeric ones (`start`, `colspan`, `rowspan`) into `null` when they are zero, so a zero never reaches the serialiser that way. Chat HTML from `<atom:tiptap.chat>` was not exposed, unless your code passed it a JSON document.
- **Stored JSON needs no backfill, but it is not rewritten either.** The stored document still holds the zero; `render()` and `<atom:tiptap.content>` repair it on the way out, so every print through atom is safe after the upgrade. Anything that prints the column some other way was never covered and still is not: `{!! !!}` or `x-html` straight from the column, your own tiptap-php `Editor`, or JavaScript that loads the stored document.
- **HTML that was rendered before the upgrade is not repaired.** Anything that stored or cached the output of `render()` or `sanitize()` while the hole was open (a rendered email, a page or fragment cache, a PDF, a search index) still holds whatever it printed. Clear those caches; atom cannot reach them.
- **Backfill only if you ever passed JSON to `sanitize()` and stored the result.** `sanitize()` accepts a JSON document and returns HTML, so a row stored from a hostile document before 3.29.14 may hold stray markup as HTML, and that markup can include an `<iframe>`. Run those rows through `Content::resanitize()`, which is `sanitize()` for a row that `sanitize()` wrote: `sanitize()` itself would drop the YouTube embeds a row legitimately holds (HTML parsing drops every `<iframe>`; an embed survives only in a JSON document). `resanitize()` sets aside only an embed that is exactly what atom prints (a `div` and an `iframe` with the attributes it sets, a `src` rebuilt from the 11-character id on `youtube.com` or `youtube-nocookie.com`, an optional `?start=`), sanitizes everything else, and puts the embeds back. Any other `<iframe>`, a `srcdoc` or an extra attribute included, is cleaned away with the rest of the hostile markup. The placeholder it uses is 128 random bits, new for every call, so nothing in a row can forge or predict it: a row that contains the word `ATOMEMBED`, or a guess at the token, is cleaned like any other. A clean row comes back unchanged and is not written. A row that comes back `''` is not rewritten; it is either over the size limits or has nothing printable in it, so the snippet lists those ids and you look at each by hand (blank or delete it: `render()` never prints it, but anything that prints the column raw would):

```php
use Jiannius\Atom\Tiptap\Content;

// once, after upgrading; Message is your model, body the column that sanitize() wrote
$review = [];

Message::query()->chunkById(200, function ($messages) use (&$review) {
    foreach ($messages as $message) {
        if (! is_string($message->body)) {
            continue;
        }

        $clean = Content::resanitize($message->body);

        if ($clean === '') {
            if (trim($message->body) !== '') {
                $review[] = $message->getKey();
            }

            continue;
        }

        if ($clean !== $message->body) {
            $message->forceFill(['body' => $clean])->saveQuietly();
        }
    }
});

// the rows nothing was written for: look at them by hand
logger()->info('resanitize() backfill: rows to review', ['ids' => $review]);
```

If you only ever stored chat HTML, or JSON through `AsTiptapContent`, skip it. Do not pass JSON through `sanitize()` from now on either (see the section above); it is for HTML.

- **A heading `level` no longer reaches the tag name as sent.** tiptap-php checks it with a loose `in_array()`, so `" 1"`, `"\n1"`, `"+1"` and `"6 "` made `createElement('h 1')` throw (a `report()` on every call, and `sanitize()` returned `''` with `sanitizeRefuses()` false), and `"1e0"`, `"01"` and `"1.0"` were stored as `<h1e0>`, `<h01>` and `<h1.0>`. A level that is an int from 1 to 6, or a string that is exactly one of those digits once trimmed, is kept; anything else (`7`, `0`, `-1`, `1.5`, `true`, `"01"`, `"1e0"`) becomes level 1, as a missing level already did. The editor only ever sends `1` to `6`.
- **Other whole-number attributes are checked the same way.** An ordered list `start`, a cell `colspan` and `rowspan` (at least 1) must be an int or a string of digits, and anything else is dropped, as it is when the same value comes in as HTML. A `colwidth` entry may also be a finite float, which is rounded to a whole number; an entry that is not a number drops the whole `colwidth`. A code block's `language` was already limited to one token of name characters.
- **`sanitize()` refuses output over `$maxTags`, not only input.** A document of 5000 nodes could print 20000 tags (about 5,000 empty tables were 85 KB in and about 20,000 tags out, just under `render()`'s limit), stored and printed on every view. Now the output is counted (`<` characters) against `$maxTags` too, and a document that prints more comes back `''` with `sanitizeRefuses()` true. Real content is nowhere near it: what the chat composer sends prints exactly as many tags as it had, and a long article (2,900 nodes, 105 KB of JSON) prints about 2,600, so the byte limit binds first. What can now be refused is hand-written HTML that leans on the parser's repairs: `<p><b>a</b>x` prints four tags for three, so about 1,250 of them in one message reach the limit. Measured with the default limits, a list of `<li><p>` items is refused from 1,250 items (1,249 is kept, 118 KB of JSON), and a table of 5 columns from 228 rows (227 is kept; 3 columns, 356 rows; 8 columns, 146 rows). **Raise `$maxTags` (and `$maxBytes`, which sits close behind at about 120 KB for those shapes) for a checklist or table-heavy field.** `Content::render()` is not capped this way; it reads stored content under its own limits.
- **`sanitizeRefuses()` now converts the input** (once the cheap checks on the input pass) to measure the output, so it agrees with `sanitize()`. It also answers `true` for output over four times `$maxBytes`, which it used to miss. Call it after `sanitize()` has returned `''`, as the example above does, and it costs one more parse only for a message that is being rejected anyway.
- **A document that cannot be written back as JSON is now refused silently.** A number that overflows (`1e999`) made tiptap-php's `json_encode()` return false, and an object key that starts with a NUL byte (`\u0000`) made it read `content` on null. Either one was a `report()` on every call, and from `render()` one per view of a stored row. Such a document now renders `''` with no report and no log line, and `sanitizeRefuses()` is true. Only a hostile client sends one.
- **Nothing to do** for documents written by the editor: their output is unchanged.

### Upgrading to 3.29.13

A URL handed to an atom component used to be printed into an `href` (or navigated to) as it came. `{{ }}` escapes the HTML, but a `javascript:` URL still runs when clicked, so a host that passed a user-supplied URL (a profile "website", a link from a CMS) let that user run script in a visitor's browser. Atom now checks the URL first, with `safe_url()` in PHP and `atom.safeUrl()` in JS.

Allowed: `http`, `https`, `mailto`, `tel`, `sms`, and any URL with no scheme (`/path`, `path`, `//host/path`, `#anchor`, `?query`). Anything else (`javascript:`, `vbscript:`, `data:`, `blob:`, `file:`, and versions hidden with upper case, HTML entities, tabs, newlines or leading control characters) is dropped: the link renders without an `href`, a button or row does not navigate, and a toast or lightbox does not open it. It covers `<atom:link>`, `<atom:button>`, `<atom:tabs>` / `<atom:tabs.item>`, `<atom:menu.item>`, `<atom:list.item>`, `<atom:command.item>` (and Enter in the palette), `<atom:navlist.item>`, `<atom:table.row>`, the `<atom:logo>` link, the breadcrumbs trail and its back action, toast `url` / `navigate`, the lightbox download, and the call-to-action button in the generic mail template (`atom()->mail(cta: ...)`), which is left out when its URL is blocked.

- **Nothing to do** for `route()`, `url()` and `asset()` output, ports, query strings, fragments, IDN hosts, `mailto:` and `tel:`, or `wire:navigate` links. They are unchanged.
- **A relative path whose first segment contains a colon is now read as a scheme and dropped.** `href="foo:bar"` and `href="10:30/agenda"` no longer render; write `./foo:bar` (or `/foo:bar`). A colon later in the path (`/time/10:30`), in the query or in the fragment is fine.
- **Other schemes** (`ftp:`, `whatsapp:`, `viber:`, an app deep link) are dropped too. If you need one, render your own `<a>` for it.
- **Your own markup is not covered.** An `href`, `formaction`, `window.open()` or `location` you write around a user-supplied URL needs `safe_url($url)` (PHP) or `atom.safeUrl(url)` (JS) first. That check is about the scheme only: `//evil.com` is allowed, so a redirect to a user-supplied URL must also check the host. `<atom:embed>` keeps its own check for now.

### Upgrading to 3.29.12

`<atom:sharer>` printed `title` and `url`, and `<atom:embed>` printed an image `src`, into HTML attributes without escaping, so a value containing a quote could add attributes to the element; `<atom:error :errors="...">` printed each message as HTML. They are escaped now. `<atom:embed>` also refuses a `src` whose scheme is not `http` or `https` (relative and protocol-relative URLs still work) and shows the file icon instead.

- **Nothing to do** if you pass plain text and normal URLs. `&`, quotes and CJK text reach `sharer.js` as typed; it reads the attributes with `getAttribute()` and URL-encodes them itself.
- **A `title`, `url` or error message that is already HTML-encoded** (`Tom &amp; Jerry`) is now shown literally. Pass the raw text (`Tom & Jerry`).
- **An error message that carries markup on purpose** (`atom:error :errors="[...]"` with `<b>`) now shows the tags as text. Laravel's own validation messages never do.
- **An embed `src` on another scheme** (`javascript:`, `data:`, `blob:`) no longer renders. Nothing in atom's own `file->url` produces one.
- **`embed`'s `icon` prop was trusted markup when it started with `<svg`.** Since 3.34.4 only an `HtmlString` prints as SVG; see [Upgrading to 3.34.4](#upgrading-to-3344).
- **`<atom:sharer>` needs [sharer.js](https://ellisonleao.github.io/sharer.js) on the page.** atom has never bundled it. Without it the component used to throw `Sharer is not defined` in the console; it now stays quiet, but the share buttons do nothing until you load it, for example `<script src="https://cdn.jsdelivr.net/npm/sharer.js@0.5.4/sharer.js"></script>`. The copy-link button does not need it.
- **Two share buttons that never worked are fixed** (checked against sharer.js 0.5.4). The X button sent `data-sharer="twitter-x"`, a key sharer.js does not have, so it did nothing; it now sends `x` and keeps its icon and label. The email button opened a blank popup for its `mailto:` link; it now carries `data-link="true"`, so the mail client opens. sharer.js opens its popups without `noopener` and has no option for it, and atom does not patch it: the popups only ever go to the social sites' own addresses.
- **`Content::sanitize()` and `Content::render()` no longer report an error for input with nothing to render.** A script-only, style-only, comment-only, `<html></html>` or head-only value used to hit `report()` on every call (a `TypeError` from tiptap-php). They now return `''` without a report or a log line. **Content that is only whitespace, Unicode spaces such as U+3000 or a no-break space included, renders `''`** the same way. Two nested-mark shapes (`<code>><code>c` and `<p><strong>a<em><strong>c</strong></em></strong></p>`) threw an `ErrorException` from tiptap-php, reported on every call; atom now folds the marks of one type on a node into one (the attributes are merged, a later value winning only for the same key, and a `link` keeps its first valid href), which also repairs the malformed output simple repeats such as `<code><code>c</code></code>` used to produce (nested duplicate tags). If you filtered these out of your error tracker, you can drop the filter.

### Upgrading to 3.29.9

Remote and static select options used to be turned into HTML without escaping `label`, `caption` or `color`, so a value a user typed (a contact name, say) rendered as markup. They are escaped now, including the native select's `<option>` text.

- **Nothing to do** if your option sets return plain `label`/`caption` text.
- **A label that already contains HTML entities** (`Tom &amp; Jerry`) is now shown literally. Return the raw text (`Tom & Jerry`).
- **The `html` key stays trusted.** If a set builds its own `html`, atom still passes it through untouched, and you must wrap every interpolated user or database field in `e()`. Grep your `App\Actions\GetOptions` (and any code that sets `html` or `selected_html` on an option) for interpolated model fields. See [Option text is escaped](#option-text-is-escaped-the-html-key-is-trusted).

### Upgrading to 3.25

3.25 makes the trait's `action()` helper `protected`. It was public, and Livewire exposes
every public method a component declares — a trait method included, because reflection
reports the *using class* as the declaring class. So on every component using
the old `AtomComponent` trait (since split into `WithTable` and friends), in every app:

```js
$wire.action('SomeAction', { method: 'whicheverMethod', ...params })
```

reached any `App\Actions\*` class and any method on it, with no `WebAction` contract, no
`authorize()`, and no allowlist. That is the hole 3.19 closed on `POST /atom/action`,
standing open through Livewire the whole time. On a guest-facing page it was reachable
without signing in.

**What breaks:** JS that calls the helper on the wire proxy. Find it with **both** spellings
— Livewire proxies an exposed method under its own name, so the obvious grep misses most of
it:

```bash
grep -rn "\$wire\.action(\|@this\.action(\|call('action'\|call(\"action\"" resources/
```

**Migration**, per hit: move the call to the public route, which has been the gated path
since 3.19 — `window.atom.action(name, params)` — and opt the action in with
`implements \Jiannius\Atom\Contracts\WebAction` plus an `authorize()`. See
[From the browser](#from-the-browser). If the call passed `method`, split that method into
its own action; the route ignores `method`.

**What does not change:** server-side `$this->action(...)` inside a component, and
`atom()->action(...)` from anywhere. Both still reach any action and any method — being
protected only closes the browser door.

### Upgrading to 3.20

3.20 closes three holes in `GetOptions`, the one action the package ships web-callable without authentication. All three were reachable by an anonymous caller:

- **The option name picked a method.** `{"name":"purge-cache"}` invoked `purgeCache()` on your subclass. `method_exists()` matches private, protected and inherited methods, and the call was made from inside the class, so all of them were reachable.
- **The option name built a file path.** `{"name":"../../composer"}` escaped `resources/json/` and read the file.
- **An unknown name threw**, returning 500 with the absolute path in the log — an unauthenticated log flooder that also fired on an honest typo (`country` instead of `countries`).

**What you must do**, in every app with its own `App\Actions\GetOptions`: declare each option set in `$auth` (needs a signed-in caller) or `$guest` (readable by anyone). Undeclared sets return `[]` — the select goes empty — and log a warning naming the set. See [`GetOptions`](#getoptions-shared-option-lists) above.

Assume `$auth` unless you can say why a stranger may read every row. Sets like `contacts`, `users`, `documents` or `taxes` were guest-readable before this release; declaring them `$guest` keeps them that way.

`$auth` gates *who is signed in*, not *which rows they get*. Scope the queries too.

### Upgrading to 3.19

Before 3.19 the endpoint ran **any** class in `App\Actions\` — unauthenticated, and with the caller choosing which public method to invoke. It is now closed by default, so any action your JS calls goes dark until you opt it in.

1. Find them: `grep -rn "atom.action(" resources/` (and any `.js` outside `resources/`). Each name maps to a class — `Foo.Bar` → `App\Actions\Foo\Bar`.
2. For each, add `implements \Jiannius\Atom\Contracts\WebAction`. Nothing else changes.
3. While you are in each file, decide whether it should have been public at all. Add `authorize()` to anything that reads or writes user data — before 3.19 it had no gate, so assume none of them do.
4. If you have your own `App\Actions\GetOptions`, make it `extends \Jiannius\Atom\Actions\GetOptions` — otherwise it shadows the package class without the contract and every remote-option select (`<atom:select options="users">`) in the app 404s.
5. If any JS passed `method` in the params, split that method into its own action — the endpoint ignores `method` now.
6. Check the app's `CLAUDE.md`/`AGENTS.md`. Atom's guidelines are **copied** into it rather than read from `vendor/`, and Boost rewrites that file on `composer update` — so the new rules arrive on their own, but any hand-edits you made to the atom section are overwritten at the same time. Re-apply them, or keep them outside that section.

Anything you do *not* opt in stays fully callable from PHP; only the browser path is affected.

**If you miss one, the log says so.** A refused action that exists writes a warning naming the class and the endpoint:

```
[atom] Refused POST /atom/action/customer.search: App\Actions\Customer\Search does not
implement Jiannius\Atom\Contracts\WebAction. ...
```

Requests for actions that don't exist stay silent, so this doesn't turn into noise from probing.

### `GetOptions`: shared option lists

`Jiannius\Atom\Actions\GetOptions` loads option arrays from JSON files. It merges:

- Package JSON at `<package>/json/{name}.json`
- App JSON at `resource_path('json/{name}.json')`

with the app-side values taking precedence. Results are cached under `_options`.

Built-in JSON sets: `countries`, `postcodes`, `colors`. Override any of them by creating `resources/json/colors.json` in your host app.

To serve options from your database instead, create `App\Actions\GetOptions` **extending** the package class (it shadows it, and extending is what carries the `WebAction` contract that remote-option selects need). Each option set needs two things: a camelCase method, and its name **declared** in `$auth` or `$guest`.

Reach it by passing the set name as a **string** on `options` — that is what makes the select fetch rather than render a static list:

```blade
<atom:select variant="listbox" options="users" wire:model="user_id" searchable />
```

`:options="[...]"` (an array) is a static list; `name` is the field name and never selects an option set.

```php
namespace App\Actions;

class GetOptions extends \Jiannius\Atom\Actions\GetOptions
{
    /** Readable only by a signed-in caller. */
    protected array $auth = ['users'];

    /** Readable by anyone, guests included. */
    protected array $guest = ['brands'];

    public function users() : array
    {
        return \App\Models\User::query()
            ->where('team_id', auth()->user()?->team_id)
            ->get()
            ->map(fn ($user) => ['value' => $user->id, 'label' => $user->name])
            ->all();
    }
}
```

Why the declaration: the option name arrives in the request body, and it used to be turned straight into a method call. Anything zero-arg on your subclass was reachable from a browser, authenticated or not. Now the name only selects among the sets you listed, and a name in neither list returns an empty array.

- **`$auth`** — needs a signed-in caller. Everything backed by app data belongs here. A guest gets 403.
- **`$guest`** — readable by anyone. Only for sets where every row a stranger could pull back is safe to hand over.
- **Undeclared** — returns `[]`. If a method of that name exists, a warning is logged naming the class and the set, so a select that has gone empty is diagnosable.

The package's own sets (`countries`, `states`, `dialcodes`, `currencies`, `colors`, `postcodes`) are always readable — guest address and phone forms need them — and you don't re-declare them.

`$auth` is a coarse gate: signed in or not. It does **not** scope rows. A signed-in user of tenant A calling a set that returns every tenant's rows still gets every tenant's rows, so scope the query itself as well.

#### Option text is escaped; the `html` key is trusted

The listbox renders each option's markup with `x-html`. An option is a `value` plus a `label`, and optionally `caption`, `avatar` and `color`. Atom builds the markup from those fields and **escapes every one of them**, both on the server (`GetOptions::getOptionHtml()`) and in the client-side fallback (`select.js`). A contact name a user typed renders as text, whatever it contains. Return the raw text in `label` and `caption`; don't pre-escape it, or it is escaped twice. `color` is checked as well as escaped: only `#hex`, `rgb()`/`rgba()`, `hsl()`/`hsla()` or a plain colour name draws a swatch, and anything else (`red; position: fixed`) draws none.

An option may instead carry its own `html` (and `selected_html`, the version shown in the closed trigger). That key is the escape hatch for a custom layout, and it is **trusted**: atom passes it to the browser untouched, so you own escaping it. Wrap every user or database value you put in it with `e()`:

```php
['value' => $doc->id, 'label' => $doc->name, 'html' => '<div>'.e($doc->name).' <small>'.e($doc->number).'</small></div>']
```

An unescaped field in `html` is a stored XSS for everyone who opens that select. Keep `label` plain even when `html` is set: the label is what search filters on and what the chips show.

The native variant prints `label` into `<option>`, and escapes it.

---

## Signing in during local development

`<atom:dev-login />` prints a "Local development" separator and one "Log in as ..." button per account, so you can sign in on a login page without typing a password. It exists only when `APP_ENV=local` **and** `config('atom.dev_login')` is on (`ATOM_DEV_LOGIN=true` in the `.env` of the machine that uses it; the default is off): the route (`POST /atom/dev/login/{atomUser?}`, named `atom.dev.login`) is registered when the routes file loads, and the component prints nothing and runs no query otherwise. An environment that is `local` by accident (a staging box, a shared dev server) therefore does not hand out sessions. The docs routes (`/atom/docs`) need only `APP_ENV=local`.

```blade
<atom:form wire:submit="submit">...</atom:form>

<atom:dev-login />
```

- **Put it after the login form, never inside it.** HTML drops a nested `<form>`, so the buttons would submit your login form instead.
- **Props.** `limit` (default `5`) is the number of buttons; `label` (default `name`) is the attribute printed in "Log in as {label}", falling back to the account's identifier when it is empty (use a model accessor for a computed label: `label="dev_login_label"`). It reads any attribute of the model, `$hidden` ones included, so pick a display column (`name`, `email`), never a token or a password. The label is printed as text.
- **Accounts.** The default guard's own Eloquent user provider (its model, and its `withQuery()` callback when one is set), in identifier order (the query orders by the identifier first, so a scope that wants another order calls `reorder()`). A model that has a `scopeDevLogin` decides which accounts are offered, and the same scope is the gate: an account it leaves out gets a 404 even when its id is posted by hand.

  ```php
  /** Accounts the local dev login offers and accepts */
  public function scopeDevLogin(Builder $query): void
  {
      $query->whereNull('blocked_at')->where('role', 'owner')->reorder('name');
  }
  ```

  The default guard must be a session guard with an Eloquent provider (the `database` driver and custom providers are not supported): anything else throws a `LogicException` that names it. It uses the configured default guard, so it is not for a login page that switches guard with `Auth::shouldUse()` or an `auth:<guard>` middleware.
- **POST, not GET.** A link that signs in could be fired from another site, or by a prefetcher; a POST carries the CSRF token your `web` group already checks. Opening `/atom/dev/login` in the address bar returns 405. A browser test clicks the "Log in as ..." button.
- **After the click.** The session is wiped and started again and the remember-me cookies are forgotten (as after a logout, without the `Logout` event), the account is signed in through the guard (no "remember me"; the `Login` event fires, so your listeners run), and the visitor goes to the intended URL, else where your guest middleware sends a signed-in user (`redirectUsersTo()`, else the `dashboard` route, else `home`, else `/`). The password and any second factor are skipped.
- **Route cache.** `loadRoutesFrom` skips atom's routes file when routes are cached, so a route cache built under `APP_ENV=local` keeps `POST /atom/dev/login` live wherever it is deployed. Never run `route:cache` or `optimize` with a local `.env` for a build that gets deployed.

---

## Translation

`t('Some string', $countOrParams, $params)` is the translation shim. Almost every UI string in components passes through it, so to translate your app you just drop standard Laravel translation files under `lang/{locale}/`.

```php
t('Save changes');                      // → __('Save changes')
t('item.count', 5);                     // → trans_choice('item.count', 5)
t('Hello :name', ['name' => $user]);    // → __('Hello :name', ['name' => $user])
```

---

## Front-end JS API

`resources/js/atom.js` is built to `dist/` and served by the package; it boots automatically when `<atom:html>` renders. It exposes:

- `window.atom.safeUrl(url)` — the URL unchanged if it is safe to bind to an `href` or navigate to, else `null`. The JS twin of `safe_url()` (scheme only: a host check is still yours for a redirect); use it before `Livewire.navigate()`, `window.open()` or `x-bind:href` on a URL you did not write.
- `window.atom.action(name, params)` — POST to `/atom/action/{name}` (actions implementing `WebAction` only; see [Actions](#actions)).
- `atom.empty(value)` — true for `null`, `undefined`, `''`, a blank string, `[]` and `{}`.
- `atom.currency(value, symbol, round, maxPrecision)` — `1,234.50`; half-up, `maxPrecision` as above.
- `atom.arr.{pluck, unique, sum, where, firstWhere, toggle}(array, ...)` and `atom.str.{headline, limit, slug, camel, nl2br, striptags, toDateString, toDatetimeString, toTimeString, toDateFormat}(string, ...)` — value first; atom adds nothing to `Array`, `Number` or `String`, and sets no `window.dd` or `window.empty`.
- Alpine factories: `modal`, `tiptap`, `select`, `tooltip`, `dropdown`, `lightbox`, `telInput`, `emailInput`, `breadcrumbs`, `datePicker`, `timePicker`, `dateRange`, `calendar`, `tableColumns` (the column picker), plus chart variants.
- `$clipboard(text)` Alpine magic — returns the browser's `navigator.clipboard.writeText()` promise, so it rejects when the write is refused (an insecure context, no permission, the page not focused); chain `.catch()`.
- Alpine plugins loaded: `@alpinejs/intersect`, `@marcreichel/alpine-autosize`.

---

## Conventions worth knowing

- Window-level Livewire events are prefixed `atom-` (`atom-modal-show`, `atom-modal-close`, `atom-toast-show`, `atom-alert-show`, `atom-confirm-show`). Grep by this prefix when tracing overlay state.
- `<atom:button type="delete">` (and `<atom:menu.item variant="delete">`) confirms in danger, also when it has a `wire:click`, `x-on:click` or `href` of its own (the click gate, see `confirm` on the button; `:confirm="false"` opts out); with none of those it dispatches `confirmed` on accept, which calls `$wire.delete()`. Its dialog asks "Delete this record?" / "This can't be undone." (the `atom::messages.permanently-delete-record` and `are-you-sure-to-delete-this-record` keys); inside a table's checked bar the heading counts the selection ("Delete 3 records?", "Delete 1,200 records?"; the total under select-all). `delete-selected-records` is ONE string with a `:count` placeholder, not a plural `a|b` string, and the count is formatted with thousands separators like the select-all button's. The confirm button says the trigger's label when that is plain text up to 40 characters ("Delete invoice"), else the dialog's "Confirm". `passphrase="..."` (or its alias `phrase`) on the button or on a delete menu item asks the user to type that text before it deletes.
- Where atom builds a date itself (the calendar, the timeline, `carbon()`) it uses `Jiannius\Atom\Services\Carbon`. It does not swap the `Date` facade: add `Date::use(\Jiannius\Atom\Services\Carbon::class);` to `AppServiceProvider::boot()` if you want `now()` and model dates to be that immutable class, with `->pretty()` and `->local()`.
- Components prefer `Arr::toCssClasses([...])` and `match` over conditional class strings. See `components/button/index.blade.php` for the canonical pattern.
- The bundled `dist/` directory is **committed**; the package serves it itself. If you fork and edit JS/CSS sources, run `npm run build` and commit `dist/`.
- `atom.css` defines `[x-cloak] { display: none !important }`, so `x-cloak` works out of the box in any app loading atom's stylesheet — Tailwind ships no such rule, and without one the attribute is inert. The `!important` matters: `[x-cloak]` and a utility like `.flex` have equal specificity, so otherwise the winner is whichever stylesheet loads last. Alpine strips the attribute on init, so the rule only ever hides pre-boot markup — which also means **`x-cloak` must sit on an element Alpine will initialise** (one carrying `x-data`, or inside one), or it stays hidden forever. `tests/Feature/XCloakTest.php` enforces both halves.

---

## Moving an app to v4: `atom:upgrade-check` and `atom:upgrade`

v4 is a breaking release (a restyle onto design tokens, `AtomComponent` split into traits, the `Date` facade swap and the prototype helpers removed, `AsEditorContent` and `<atom:editor*>` deleted). `atom:upgrade-check` ships in 3.38 and later and in v4: run it on 3.x to size the move. `atom:upgrade`, the codemod, ships in v4: run it once you have required v4 and moved the editor columns. The ordered checklist is at the top of `UPGRADE.md` (`vendor/jiannius/atom/UPGRADE.md` in an app); this section is the commands.

0. **See the size of it.** `php artisan atom:upgrade-check` reads the app (`app/`, `resources/`, `routes/`, `modules/`, `config/`, `database/` and `tests/`, which it reports apart) and writes nothing. It lists every break the v4 upgrade guide describes (`UPGRADE.md` in this repository, `vendor/jiannius/atom/UPGRADE.md` in an app), by check, with `file:line` and counts, how bad each is (**breaks at runtime**, **visual change** or **review**) and whether the `atom:upgrade` codemod will fix it (`auto`) or only report it. It also prints:
   - for each component that uses `AtomComponent`, the traits it needs (`WithTable`, `WithBreadcrumbs`, `WithEditor`, `WithRecaptcha`, plus `WithPagination` and `WithFileUploads`), read from its view, the partials the view includes and its methods;
   - the `<atom:...>` tags in use, counted per name, with the section of UPGRADE.md that restyled each (the list to pilot v4 against);
   - the JS sites (prototype helpers, bare `empty(` and `dd(`), the casts still on the removed `AsEditorContent` and `<atom:editor*>` tags;
   - whether the atom section of your `CLAUDE.md` / `AGENTS.md` still matches what the installed version renders (`in sync`, `diverged` with a short summary of what differs, or `not found`); refresh it with `php artisan boost:install`.

   `--json` prints the same result as JSON (what the codemod and other tooling read), `--all` lists every finding (the report shows the first 10 of each check), `--output=path` also writes what is printed to a file (the only thing the command ever writes), `--fail-on=breaks` makes it exit 1 while a break at runtime remains in app code (a finding under `tests/` and the review and visual ones do not count; the exit code is 0 without the flag), so a host's CI can hold the line on the JS and PHP breaks the codemod only reports, and `--path=` scans another directory. The report and `--output` quote up to 160 characters of each matching line, so treat the file like source code. It does not follow symlinks, says which directories it could not read and which files it skipped (over 2 MB, or minified), and lists published atom views (`resources/views/vendor/atom/`) as a section of their own: re-diff those against v4. With `Date::use(...)` already in a service provider, the date findings drop to **review**. A finding is a candidate from a text scan, not a proof: `->local(` on something that is not a date counts, and a `recent()` query scope matches `->recent(`.

1. **Move the editor columns to JSON, on 3.x.** Switch each `AsEditorContent` cast to `AsTiptapContent`, change the column to `longText`, then `php artisan atom:tiptap-migrate` (dry run), `--force`, `--compare`, `--prune-backups`; `--status` exits 0 when no row is left and no cast is on `AsEditorContent` (3.38's `--status --for-v4` asks for the same gate; on v4 it changes nothing). See "Moving a column to Tiptap JSON" above. Do this before you require v4: the class is gone there, Laravel ignores a cast it cannot resolve, and the attribute silently reads as the raw `serialize()`d string. `atom:upgrade` enforces it: see step 3.

2. **Require v4** (an exact pre-release version while v4 is one: `UPGRADE.md`, "Installing a pre-release").

3. **Preview the codemod.** `php artisan atom:upgrade --dry-run` prints a unified diff (`a/` and `b/` paths from the app root, so `patch -p1` applies it) of every file it would change, then the `ATOM-UPGRADE-TODO.md` it would write, then the gate. It writes nothing. Without `--dry-run`, `atom:upgrade` **refuses to write**, and exits 1, while `atom:tiptap-migrate --status` is not ready: a cast left on `AsEditorContent`, a value not migrated or flagged, or a status it cannot read (no database, a model that will not load). `--path=dir` upgrades another directory; the gate always reads the running app.

4. **Apply it.** Commit first, then `php artisan atom:upgrade`. It rewrites only what text can fix safely, and it is idempotent: a second run changes nothing and prints no diff.
   - **The Tailwind entry file** (the skeleton-project shape): atom's `@source` lines, the copied theme block (a declaration you changed stays) and the copied `border-color` base rule go; `@import '<path>/vendor/jiannius/atom/resources/css/atom.tailwind.css'` goes in after `@import 'tailwindcss'`. A customised `--color-primary` is also set as `--color-accent`. Anything else in the file stays byte for byte; a file that is not that shape is left and listed.
   - **`use AtomComponent;`** becomes the traits the component needs (`WithTable`, `WithBreadcrumbs`, `WithEditor`, `WithRecaptcha`, plus Livewire's `WithPagination` and `WithFileUploads` where the scan found a use), with the imports; the traits and their evidence go in the TODO to be checked. It declines, and lists why, whenever it cannot be sure (an abstract class, a trait, a class another class extends, several classes in one file, a view it cannot find, a `use` with conflict rules or a comment, a braced namespace): add the traits to those by hand.
   - **`Date::use(Carbon::class);`** goes first in `AppServiceProvider::boot()` when no provider calls it, with `use Jiannius\Atom\Services\Carbon;` beside the `Date` import (the fully qualified name where `Carbon` is already taken in that file).
   - **`x.currency(...)`** becomes `atom.currency(x, ...)` in `.js` files and in the Alpine attributes and `<script>` blocks of Blade, when `x` is a plain property chain (`fee.amount`, `$wire.total`, `item['price']`) and the arguments close on the same line. A receiver that is a call, a parenthesised expression or a literal, `x?.currency()`, `this.currency()` and `$wire.currency()` (methods, not numbers) and arguments over a line stay as they are and are listed in the TODO. The other JS helpers are reported only. Read `--dry-run` first.
   - **`<atom:editor*>`** becomes `<atom:tiptap*>`, and the dead `editor` prop of `<atom:html>` and the shells is deleted.

5. **Work through `ATOM-UPGRADE-TODO.md`**, written at the app root and rewritten by every run (a run that changes nothing keeps the list of what an earlier run changed). It holds, by section of `UPGRADE.md` and with `file:line`: everything the codemod only reports (the JS globals, `$wire.toast()` and the other browser calls, the date and macro calls, classes you put on restyled components, tests), what it declined to rewrite and why, the accent colour, the restyled components in use and your published atom views. Then run your tests and look at the pages.

---

## Checking screens against the design rules: `atom:design-check`

`php artisan atom:design-check` reads your views and lists where a screen drifts from atom's design rules (the "Design rules" and "Patterns" of the `atom-components` skill, which `php artisan boost:install` writes into your agent's skills), with `file:line`, the rule and the atom component to use instead. It is read only: it writes nothing, not even the compiled views Blade would cache. It ships in v4.

- **What it reads.** The Blade views and PHP of `app/`, `resources/` and `modules/` (or `Modules/`). It does not read `tests/`, `config/`, `routes/` or `database/`; atom's published views (`resources/views/vendor/`), which are atom's markup and not yours; the views of a mail, a PDF, a print page or an error page (a directory called `mail`, `mails`, `email`, `emails`, `pdf`, `pdfs`, `print` or `errors` under a views folder, and any view that uses `<x-mail::`); `node_modules/`, Composer's `vendor/`, a symlink or a file over 2 MB. Each of these is listed under NOT READ in the report. The checks on copy (a typed dash, a Title Case label, an enum title-cased by hand) also leave alone the PHP of an export or CSV directory, and of `app/Ai`, `app/Mcp` or a module's `Ai` or `Mcp` directory, which print a file or text for a model and not a screen (a Livewire component in `app/Livewire/Ai` is still read). Comments and `@verbatim` blocks are blanked first, so commented-out markup is never a finding.
- **Text, not a browser.** A finding is a candidate from a text scan, not a proof, and a check declines when it is unsure: a label built from a variable, a class built at runtime and a slot split across partials are not seen. A view whose atom tags or slots do not balance is read as text only (listed under READ AS TEXT ONLY): the checks that need nesting skip it.
- **Three severities.** `break`: something works wrong, not just looks off (a pager that stops pinning). `review`: drift from a rule that a person decides. `info`: a nit or a style mark. The report groups by severity, then check, prints each rule and its fix once, then the sites (the first 10 of each check), then the files with the most findings.
- **Flags.** `--json` prints the result as JSON: every check, even at zero, with its title, group, severity, fix, rule and how it is found, so the JSON is the catalogue of checks (there is no table of them here to drift). `--all` lists every finding. `--only=palette-colour,shadow` runs just those checks (an unknown id, or no id, exits 1), to fix one kind of drift across the app, or to give an agent a bounded list. `--path=dir` scans another app root, the directory that holds `app/` and `resources/` (not `resources/views`: that exits 1, and a root with no Blade or PHP file in it is a warning). The exit code is 0 whatever it finds: there is no `--fail-on`.
- **A deliberate exception is a marker in your own file,** beside the code it excuses, with the reason:

  ```blade
  {{-- atom:design-check ignore own-overflow: the export menu predates the toolbar --}}
  <atom:dropdown> ... </atom:dropdown>

  <atom:button variant="success">Mark as inspected</atom:button> {{-- atom:design-check ignore success-button: a kiosk screen --}}

  {{-- atom:design-check off arbitrary-value, shadow: the paper keeps its own scale --}}
  ...
  {{-- atom:design-check on --}}
  ```

  `ignore <ids>: <reason>` covers the line it trails, else the next line that has code; several ids are separated by commas. `off <ids|all>: <reason>` covers everything up to an `on` that names the id (`{{-- atom:design-check on shadow --}}`; a bare `on`, or `on all`, ends every open region), and to the end of the file with none; `all` is for `off` only. In a PHP file the same marker is a `//`, `#` or block comment. A marker is read from a Blade comment or a PHP comment, never from an HTML comment, a `@verbatim` block or a string. The report lists what was suppressed, with each reason, and reports a marker that names an unknown id, one with no reason (it still applies), an `on` with no `off` and an `ignore` or `off <ids>` that suppressed nothing, so a marker does not outlive the code it excused.
- **The JSON shape.** Top-level keys: `root`, `atom_version`, `only` (the ids asked for, or null), `scanned` (`blade` and `php` counts), `checks` (keyed by id), `suppressed` (`id`, `file`, `line`, `text`, `reason`), `markers` (the problems with markers: `file`, `line`, `id` or null, `problem`), `skipped` (`path`, `reason`), `text_only` (the paths read as text only), `errors` (a check that threw: `check`, `file`, `error`), `warnings` (strings), `not_checked` and `summary` (`checks`, `findings`, `checks_with_findings`, `by_severity`, `suppressed`, `marker_problems`). Each check holds `id`, `title`, `group`, `severity`, `fix`, `rule`, `detect`, `count`, `suppressed` and `findings`, and each finding is `file`, `line`, `text` and `note`, which is always there and null when the check gave none.
- **What no scan can judge** is printed under NOT CHECKED: whether the primary is the next step for the status; whether an "archive" really deletes (the consequence decides the tone, a verb list only suggests it); the same action in the same place on every record page; page or modal for a form; toast, callout or alert by meaning; status tones, which come from the enum at runtime; and labels or classes built in PHP.
- **The report quotes up to 160 characters of each matching line**, in the console and in `--json`: treat the output like source code.

---

## Artisan commands

| Command | Purpose |
| ------- | ------- |
| `atom:purge-editor-images` | Walks `App\Models\*`, finds columns cast as `AsTiptapContent`, and moves any unreferenced editor image to `editor-purged/` on the local disk before removing from the configured disk. A file is referenced if its name appears anywhere in a stored value or in a migration backup. |
| `atom:purge-editor-images --dry-run` | Lists what it would delete and changes nothing. |
| `atom:purge-editor-images --force` | Empties the `editor-purged/` backup folder. |
| `atom:upgrade-check [--json] [--all] [--output=path] [--fail-on=breaks] [--path=dir]` | Read only: lists what moving to atom 4 will break or change (file:line, counts, severity, codemod verdict), the traits each `AtomComponent` user needs, the atom tags in use, and whether the atom section of `CLAUDE.md` / `AGENTS.md` is in sync. See "Moving an app to v4". |
| `atom:design-check [--json] [--all] [--only=ids] [--path=dir]` | v4, read only: lists where the app's views drift from atom's design rules (file:line, severity, the rule and the component to use), and what was suppressed by `{{-- atom:design-check ignore <id>: <reason> --}}`. See "Checking screens against the design rules". |
| `atom:upgrade [--dry-run] [--path=dir]` | v4: rewrites the Tailwind entry file, `use AtomComponent`, the `Date::use` line, the `<atom:editor*>` tags and `x.currency()` calls, and writes `ATOM-UPGRADE-TODO.md` with the rest. `--dry-run` prints the diff and the TODO and writes nothing. Refuses to write while `atom:tiptap-migrate --status` is not ready. See "Moving an app to v4". |
| `atom:tiptap-migrate` | Dry run: classifies every editor value as clean, flagged, refused or already JSON, and writes nothing. |
| `atom:tiptap-migrate --force [--accept=ids\|all]` | Backs up and converts the clean rows (and the flagged ones named in `--accept`). |
| `atom:tiptap-migrate --restore[=ids] [--force] [--discard-edits]` | Puts originals back byte for byte. |
| `atom:tiptap-migrate --compare[=ids] [--output=path]` | Writes a JSON Lines review file of the migrated rows. |
| `atom:tiptap-migrate --prune-backups` | Deletes the backups (asks first; `--confirm-prune` without a terminal). |
| `atom:tiptap-migrate --status [--for-v4]` | Says what is left to migrate; exit 1 until nothing is (the v4 gate; `--for-v4` is accepted and changes nothing). |

---

## License

MIT. See `LICENSE.md`.
