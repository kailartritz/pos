# Project Overview

This is a point-of-sale (POS) system.

## Environment (required)

- This project requires PHP 8.4 or newer. The `pos.test` Herd site is isolated to 8.4, but the CLI uses Herd's global PHP version.
- At the start of a session, run `php -v`. If it reports anything older than 8.4, plain `php artisan` and the Laravel Boost MCP server will fail with a Composer platform error. Tell the user and suggest `herd use 8.4` (then restarting the session so Boost reconnects). Until then, run commands with `herd php artisan ...`.

## UI consistency (required)

Every page must look the same. To keep it that way:

- Build pages from the shared Blade components in `resources/views/components/` (`x-button` (primary / secondary / danger), `x-icon-button` (icon-only, e.g. pencil/x), `x-field`, `x-checkbox`, `x-card`, `x-page-header`, `x-form-section`, `x-badge`, `x-alert`, `x-link`, `x-back-link`, `x-nav-link`, `x-dropdown` + `x-dropdown-item` (small menus; `button` draws the label as a button, `align="left"` lines the menu up with its left edge), `x-modal` (popups; open with `data-modal-open="id"`), `x-select-search` (searchable single or multiple select; see below), `x-tabs` + `x-tab` (a row of page tabs; see below), plus the layouts `x-app-layout` and `x-guest-layout`). Never hand-style a button, form field, or card inside a page.
- Use the color tokens defined in `resources/css/app.css` (`bg-canvas`, `bg-surface`, `text-ink`, `text-muted`, `border-line`, `bg-primary`, `text-danger`, `text-success`, `text-warning`, ...). Never write hex colors or `dark:` color overrides in a view; dark mode is handled by the tokens.
- When a new visual pattern appears on a second page, turn it into a component instead of copying the markup.

## Tabs

- A page that splits into sections uses `x-tabs` holding one `x-tab href="..." :active="..."` per section (`active` marks the page you are on). Each tab is a real link, so tabs work without JavaScript.
- Tabs fit the row like the Class of X tabs: the ones that don't fit move, in order, into a "More" menu, the current tab always stays in the row, and the row is laid out again whenever its width changes. The same overflow code (`data-overflow` in `resources/js/app.js`) runs the data grid toolbar; any other one-row strip of buttons reuses it rather than adding its own. Don't build tab rows or overflow menus by hand; style them in the `.tabs` classes in `resources/css/app.css`.

## Data grids (required)

Every list of records (filter, sort, paginate) is a data grid, never a hand-built `<table>`.

- A grid is a Livewire class that extends `App\Livewire\DataGrid\DataGrid` (example: `app/Livewire/Admin/RestaurantsGrid.php`). It declares `query()`, `columns()` (`Column`), optional `filters()` (`Filter::text`, `Filter::select`, `Filter::selectSearch`, `Filter::dateRange`), optional `actions()` and `authorizeAccess()`. Every grid must check access in `authorizeAccess()`: Livewire updates skip the page route's middleware.
- `query()` must return only rows the current user may see and act on: actions look rows up through it (plus the active filters), never trusting keys from the browser.
- Actions are declared, not hand-wired: `Action::row()` (a button per row), `Action::bulk()` (a toolbar button beside Search that runs on the checked rows), `Action::link()` (e.g. an edit page), `Action::toolbarLink()` (a toolbar button that opens a page and uses no rows, e.g. a create page; it comes first in the toolbar). Use `->confirm()` for anything destructive, `->fields([ActionField::...])` to ask for values, `->authorize()` when not every grid user may run it, and `->handle()` for the work. Don't add page-level forms or JavaScript for grid actions.
- Grid buttons all look the same: Search, Clear filter and bulk actions share one toolbar row of identical buttons, like the Class of X tables. The toolbar never wraps: buttons that don't fit move into a "More" menu, the same way tabs do. The header checkbox selects the page; don't add "select all" or "clear selection" buttons or colored (danger) action buttons.
- Sorting works like the Class of X tables: clicking a header moves that column to the front of the sort order (flipping it if it was already sorted), and headers show their position and direction. Set the starting order with `defaultSort()` (e.g. `'status,name'`, `-` for descending). A grid with `reorderColumn()` starts in that saved order and falls back to it behind clicked headers, so leave its order out of `query()`. A column sorts by its key, another column (`->sortable('city')`), several columns (`->sortable(['last_name', 'first_name'])`) or a closure for joins/subqueries.
- Grids page at 25 rows; people pick another page size in the Show drop-down menu (5, 10, 25, 50, 100 or All rows), to the left of Columns. Its button names the current pick ("Show 25"). Set a different starting size with `defaultPerPage()`. Return `0` to show every row on one page with no page picker or Show menu; use that only for lists that stay short (e.g. a user's own restaurants). A grid with no `filters()` has no Search button.
- Every grid gets a Columns drop-down menu at its top left (beside Show), right above the rows and apart from the toolbar buttons: checking a box shows or hides that column right away while the page is open (not saved), and the menu stays open until you click outside it. It is hidden while reordering. Mark the column that names the row `->hideable(false)` so it always shows. A short fixed list can drop the button by making every column `->hideable(false)` and unsortable (order it in `query()` instead of `defaultSort()`), as the dashboard's My restaurants does.
- Every grid has a list view (the table) and a grid view of cards, opens in the grid view, and shows a Grid/List switch. The built-in card shows the first shown column as the title and the other shown columns as label/value pairs. A grid that wants a richer card defines `cardFormat()` (a Blade view drawing one row as a card, given `$row`, `$columns` and `$shows`); such cards should skip hidden columns with `@if ($shows('key'))`. In the grid view, the sort buttons are in the Columns menu. The Grid/List pick is kept in the session and used on every grid.
- Success messages from a grid ("Order saved.", an action's message) go away by themselves after 5 seconds; errors stay until the next action.
- To let people drag rows into order, return the order column from `reorderColumn()` (limit who may with `canReorder()`). The grid then has a Reorder button: every matching row on one page with drag handles (`wire:sort`). Drops only change the order on screen (`moveRow()`); Save order writes it all at once (`saveOrder()`) and Cancel throws it away. Don't hand-wire drag and drop in a page.
- All grids share one view, `resources/views/livewire/data-grid.blade.php`. Don't give a grid its own table markup; its own markup is limited to cell views and its card view.
- Cells are escaped text (`->text(fn ($row) => ...)`) or a Blade cell view (`->view('...')`, receives `$row`). Never build HTML strings in PHP.
- Grid styles are the plain-CSS `.data-grid-*` classes in `resources/css/app.css`, written on the color variables (`var(--surface)`, `var(--line)`, ...). Style the grid there, not with Tailwind classes in the grid view.

## Searchable selects (required)

- Any select that searches (a long list, or picking several values) is `x-select-search`, never a hand-built one. In a grid use `Filter::selectSearch()` or `ActionField::selectSearch()` (add `->multiple()` to pick several).
- Server-searched options come from a lookup: a class extending `App\Support\Lookups\Lookup`, registered by name in `config/lookups.php` and served by `GET /lookups/{name}`. Its `authorize()` says who may use it and its `query()` returns only rows that user may pick; labels and validation go through the same query. Never add an options endpoint that skips these checks.

## Running tests (required)

- Run only the tests that cover the change (a file path or `--filter`). Never run the full suite (`php artisan test` with no path or filter), not even before a commit, and don't ask the user to run it. It takes too long.
- This overrides the "ask the user to run the complete suite" line in the Laravel Boost guidelines below.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

</laravel-boost-guidelines>
