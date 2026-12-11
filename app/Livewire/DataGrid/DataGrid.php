<?php

namespace App\Livewire\DataGrid;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Base for every data grid: a filtered, sortable, paginated list of rows, with actions.
 *
 * A grid extends this class and describes itself; the shared view (livewire/data-grid) draws it.
 * - query(): the rows, as an Eloquent or plain query builder. It must contain only rows the
 *   current user may see, because actions run on whatever this query (plus filters) returns.
 * - columns(): what each row shows (see Column).
 * - filters(): optional filters, shown in a search popup (see Filter).
 * - actions(): optional row, bulk and link actions (see Action).
 * - cardFormat(): optional Blade view for one row as a card. It adds a grid view (cards) beside the list view (table).
 * - reorderColumn(): optional number column holding the saved order. It adds a Reorder mode with drag handles.
 * - defaultPerPage(): optional starting page size (25). 0 shows every row with no paging controls.
 * - authorizeAccess(): who may use the grid. It runs on every request, because
 *   Livewire updates do not pass through the page route's middleware.
 *
 * Filters, sorting and the page number are kept in the URL, so a filtered grid can be linked to.
 * Hidden columns last only while the page is open.
 * Rows are loaded fresh on each render and never stored on the component. Checked rows are kept
 * as their keys and are matched against the grid's query again when an action runs.
 */
abstract class DataGrid extends Component
{
    use WithPagination;

    /**
     * Applied filter values, keyed by filter key. Kept in the URL as ?filter[key]=value.
     *
     * @var array<string, mixed>
     */
    #[Url(as: 'filter', except: [])]
    public array $filterValues = [];

    /**
     * What is typed into the search popup, applied by applyFilters().
     *
     * @var array<string, mixed>
     */
    public array $filterInputs = [];

    /**
     * The sort order, most important first, as column keys separated by commas; a leading "-" means
     * descending. E.g. "-status,name". Empty means defaultSort(). Kept in the URL as ?sort=...
     */
    #[Url(except: '')]
    public string $sort = '';

    /**
     * Keys of the checked rows.
     *
     * @var list<string>
     */
    public array $selected = [];

    /**
     * Values typed into the open action popup, keyed by field key.
     *
     * @var array<string, mixed>
     */
    public array $actionInputs = [];

    /**
     * The action whose popup is open, and the row it was opened from (row actions only).
     */
    #[Locked]
    public ?string $openAction = null;

    #[Locked]
    public ?string $openActionRow = null;

    #[Locked]
    public int $openActionRowCount = 0;

    /**
     * The message from the last action that ran. A success message has an id and goes away by itself after
     * SuccessMessageSeconds; an error stays until the next action.
     *
     * @var array{tone: 'success'|'danger', text: string, id?: string}|null
     */
    #[Locked]
    public ?array $actionResult = null;

    public const int SuccessMessageSeconds = 5;

    /**
     * Rows per page, picked in the Show menu: a number (1 to MaxPerPage) or PerPageAll. Starts at defaultPerPage().
     * Kept in the URL as ?per_page=...
     * Ignored when defaultPerPage() is 0 (every row on one page).
     */
    #[Url(as: 'per_page', except: '25')]
    public string $perPage = '25';

    public const int MaxPerPage = 100;

    /** The page sizes the Show menu offers, followed by PerPageAll. */
    public const array PerPageOptions = [5, 10, 25, 50, 100];

    /** The page size that shows every row on one page. */
    public const string PerPageAll = 'all';

    /**
     * Keys of the columns the user hid. They stay hidden only while the page is open; it isn't saved anywhere.
     *
     * @var list<string>
     */
    #[Locked]
    public array $hiddenColumns = [];

    public const string LayoutGrid = 'grid';

    public const string LayoutList = 'list';

    /**
     * The view the user picked: LayoutGrid (cards) or LayoutList (table). Empty means the grid's default.
     * The pick is kept in the session (LayoutSessionKey) for every grid, so someone on a phone who picks Grid,
     * or on a desktop who picks List, gets that view on each grid that offers it until they sign out.
     */
    #[Locked]
    public string $layout = '';

    /** The session key holding the user's last Grid/List pick, shared by all grids. */
    public const string LayoutSessionKey = 'data_grid.layout';

    /**
     * Whether reorder mode is on (see reorderColumn()).
     */
    #[Locked]
    public bool $reordering = false;

    /**
     * While reordering, the row keys in the order the user has dragged them into. Nothing is saved until saveOrder().
     *
     * @var list<string>
     */
    #[Locked]
    public array $pendingOrder = [];

    /** The most rows reorder mode shows at once. */
    public const int MaxReorderRows = 500;

    abstract protected function query(): EloquentBuilder|QueryBuilder;

    /**
     * @return list<Column>
     */
    abstract protected function columns(): array;

    /**
     * Throw (e.g. abort(403)) when the current user may not use this grid.
     */
    abstract protected function authorizeAccess(): void;

    /**
     * @return list<Filter>
     */
    protected function filters(): array
    {
        return [];
    }

    /**
     * @return list<Action>
     */
    protected function actions(): array
    {
        return [];
    }

    /**
     * Messages shown above the grid.
     *
     * @return list<array{tone: 'success'|'warning'|'danger', text: string}>
     */
    protected function notices(): array
    {
        return [];
    }

    protected function emptyText(): string
    {
        return 'Nothing matches your search.';
    }

    /**
     * The order used until someone clicks a column, in the same form as $sort, e.g. "-status,name".
     * Only sortable columns can be used.
     */
    /**
     * The number column that holds the rows' saved order, e.g. "sort_order". When a grid names one, it offers
     * a Reorder button: people drag rows (or cards) into place, and each drop is saved at once.
     */
    protected function reorderColumn(): ?string
    {
        return null;
    }

    /**
     * Whether the current user may reorder rows (only asked when reorderColumn() is set).
     */
    protected function canReorder(): bool
    {
        return true;
    }

    /**
     * Runs inside the save transaction after a drag, e.g. to renumber related rows.
     */
    protected function reorderSaved(): void {}

    /**
     * The Blade view that draws one row as a card in the grid view. Every grid offers the grid view beside
     * the table (list) view, and opens in it. The built-in card shows the first shown column as its title and
     * the other shown columns as label/value pairs; a grid can return its own view instead. The view receives
     * the row as $row, the shown columns as $columns, and $shows, a closure telling whether a column is shown
     * (so cards can leave out hidden columns): `@if ($shows('location')) ... @endif`.
     */
    protected function cardFormat(): string
    {
        return 'livewire.data-grid.default-card';
    }

    protected function defaultSort(): string
    {
        return '';
    }

    /**
     * The page size the grid starts at (1 to MaxPerPage). 0 shows every row on one page, with no page
     * picker or Show menu: use it only for lists that stay short, like a user's own restaurants.
     */
    protected function defaultPerPage(): int
    {
        return 25;
    }

    /**
     * Runs once on the current page's rows, e.g. to load extra data for all of them in one query.
     *
     * @param  Collection<int, mixed>  $rows
     */
    protected function rowsLoaded(Collection $rows): void {}

    /**
     * The database column that identifies a row. Actions find rows by it.
     */
    protected function keyColumn(): string
    {
        return 'id';
    }

    /**
     * Identifies a row for Livewire (wire:key) and for checking it.
     */
    protected function rowKey(mixed $row): string
    {
        return (string) data_get($row, Str::afterLast($this->keyColumn(), '.'));
    }

    /**
     * Names a row for screen readers, e.g. "Select Harbor House" or "Edit Harbor House".
     */
    protected function rowLabel(mixed $row): string
    {
        return 'row '.$this->rowKey($row);
    }

    public function boot(): void
    {
        $this->authorizeAccess();
    }

    public function mount(): void
    {
        $this->filterInputs = $this->filterValues;

        if ($this->offersPageSizes() && ! request()->has('per_page')) {
            $this->perPage = (string) $this->defaultPerPage();
        }

        $savedLayout = session(self::LayoutSessionKey);
        $this->layout = in_array($savedLayout, [self::LayoutGrid, self::LayoutList], true) ? $savedLayout : '';
    }

    /**
     * Hide a column, or show it again. The last visible column can't be hidden.
     */
    public function toggleColumn(string $key): void
    {
        $column = collect($this->columns())->first(fn (Column $column): bool => $column->key === $key);

        abort_if($column === null || ! $column->isHideable(), 404);

        $hidden = $this->allowedHiddenColumns($this->hiddenColumns);

        if (in_array($key, $hidden, true)) {
            $hidden = array_values(array_diff($hidden, [$key]));
        } elseif (count($this->columns()) - count($hidden) > 1) {
            $hidden[] = $key;
        }

        $this->hiddenColumns = $hidden;
    }

    /**
     * Show every column again.
     */
    /**
     * Switch between the grid view (cards) and the list view (table), and remember the pick for this session. Only grids with a cardFormat() have a grid view.
     */
    public function showLayout(string $layout): void
    {
        abort_unless(in_array($layout, $this->availableLayouts(), true), 404);

        $this->layout = $layout;
        session([self::LayoutSessionKey => $layout]);
    }

    public function showAllColumns(): void
    {
        $this->hiddenColumns = [];
    }

    public function applyFilters(): void
    {
        $this->filterValues = $this->activeFilterValues($this->filterInputs);
        $this->filterInputs = $this->filterValues;
        $this->selected = [];
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->filterValues = [];
        $this->filterInputs = [];
        $this->selected = [];
        $this->resetPage();
    }

    /**
     * A new page size is kept between 1 and MaxPerPage (or PerPageAll), and starts again at page 1.
     */
    public function updatedPerPage(): void
    {
        $this->perPage = (string) ($this->rowsPerPage() ?? self::PerPageAll);
        $this->resetPage();
    }

    /**
     * Make a column the first sort, like the Class of X tables: a column already in the order flips
     * its direction and moves to the front; a new one is added at the front, ascending. The other
     * columns keep their order and direction behind it.
     */
    /**
     * Start reorder mode: every row matching the current filters on one page, in saved order, with drag handles.
     */
    public function startReorder(): void
    {
        $this->authorizeReorderRows();

        if ($this->filteredQuery()->count() > self::MaxReorderRows) {
            $this->actionResult = ['tone' => 'danger', 'text' => 'There are too many rows to reorder at once (more than '.self::MaxReorderRows.'). Search to narrow them down first.'];

            return;
        }

        $this->reordering = true;
        $this->pendingOrder = $this->savedOrderKeys();
        $this->selected = [];
        $this->actionResult = null;
    }

    /**
     * Leave reorder mode without saving: the dragged order is thrown away.
     */
    public function cancelReorder(): void
    {
        $this->reordering = false;
        $this->pendingOrder = [];
    }

    /**
     * A drag: move the row with this key to this position (0 = first) in the order on screen.
     * Nothing is saved until saveOrder().
     */
    public function moveRow(string $key, int $position): void
    {
        abort_unless($this->reordering, 404);
        $this->authorizeReorderRows();

        if (! in_array($key, $this->pendingOrder, true)) {
            return;
        }

        $newOrder = array_values(array_diff($this->pendingOrder, [$key]));
        array_splice($newOrder, max(0, min($position, count($newOrder))), 0, [$key]);
        $this->pendingOrder = $newOrder;
    }

    /**
     * Save the dragged order and leave reorder mode.
     *
     * The rows are looked up again in the grid's own query and filters, never trusted from the browser; if they
     * are no longer the rows on screen, nothing is saved and the saved order is shown again. The rows keep the
     * order values they already hold, handed out in the new order, so rows outside the filter keep their places.
     * If those values have blanks or repeats, the rows are numbered 1, 2, 3, ... instead.
     */
    public function saveOrder(): void
    {
        abort_unless($this->reordering, 404);
        $this->authorizeReorderRows();

        $orderColumn = Str::afterLast($this->reorderColumn(), '.');
        $rows = $this->orderedForReorder($this->filteredQuery())->limit(self::MaxReorderRows + 1)->get();
        $current = $rows->mapWithKeys(fn (mixed $row): array => [$this->rowKey($row) => data_get($row, $orderColumn)])->all();
        $keys = array_map('strval', array_keys($current));

        if (count($keys) > self::MaxReorderRows || array_diff($keys, $this->pendingOrder) !== [] || count($keys) !== count($this->pendingOrder)) {
            $this->pendingOrder = $this->savedOrderKeys();
            $this->actionResult = ['tone' => 'danger', 'text' => 'The order could not be saved because the list changed. Please try again.'];

            return;
        }

        $values = array_values($current);

        if (in_array(null, $values, true) || count(array_unique($values)) !== count($values)) {
            $values = range(1, count($values));
        } else {
            sort($values);
        }

        DB::transaction(function () use ($values, $current): void {
            foreach ($this->pendingOrder as $index => $rowKey) {
                if ($current[$rowKey] != $values[$index]) {
                    $this->query()->where($this->keyColumn(), $rowKey)->update([$this->reorderColumn() => $values[$index]]);
                }
            }

            $this->reorderSaved();
        });

        $this->reordering = false;
        $this->pendingOrder = [];
        $this->showSuccess('Order saved.');
    }

    /**
     * Called by the page once a success message has been up for SuccessMessageSeconds. Errors are left alone.
     */
    public function dismissSuccess(): void
    {
        if (($this->actionResult['tone'] ?? null) === 'success') {
            $this->actionResult = null;
        }
    }

    public function sortBy(string $key): void
    {
        if ($this->reordering || $this->sortableColumn($key) === null) {
            return;
        }

        $sorts = $this->currentSorts();
        $direction = ($sorts[$key] ?? null) === 'asc' ? 'desc' : 'asc';
        unset($sorts[$key]);

        $this->sort = $this->sortString([$key => $direction] + $sorts);
        $this->resetPage();
    }

    /**
     * Stop sorting by this column (its red x). Once no clicked sort is left, the grid's starting order returns.
     */
    public function clearSort(string $key): void
    {
        $sorts = $this->parseSorts($this->sort);

        if (! array_key_exists($key, $sorts)) {
            return;
        }

        unset($sorts[$key]);
        $this->sort = $this->sortString($sorts);
        $this->resetPage();
    }

    /**
     * Run a row action (with the row's key) or a bulk action (on the checked rows).
     * An action with a confirmation or fields opens its popup instead; confirmAction() then runs it.
     */
    public function runAction(string $key, ?string $rowKey = null): void
    {
        $action = $this->allowedAction($key);
        $rowKey = $action->scope === Action::ScopeRow ? $rowKey : null;

        abort_if($action->scope === Action::ScopeRow && $rowKey === null, 404);

        $this->actionResult = null;
        $rows = $this->rowsForAction($action, $rowKey);

        if ($rows->isEmpty()) {
            $this->actionResult = ['tone' => 'danger', 'text' => $this->noRowsMessage($action)];

            return;
        }

        if (! $action->needsPopup()) {
            $this->finishAction($action, $rows, []);

            return;
        }

        $this->openAction = $action->key;
        $this->openActionRow = $rowKey;
        $this->openActionRowCount = $rows->count();
        $this->actionInputs = collect($action->popupFields())
            ->mapWithKeys(fn (ActionField $field): array => [$field->key => $field->defaultValue()])
            ->all();
        $this->resetValidation();
        $this->js("document.getElementById('{$this->actionModalId()}')?.showModal()");
    }

    /**
     * Run the action whose popup is open, after validating its fields.
     */
    public function confirmAction(): void
    {
        abort_if($this->openAction === null, 404);

        $action = $this->allowedAction($this->openAction);
        $rules = collect($action->popupFields())
            ->mapWithKeys(fn (ActionField $field): array => ['actionInputs.'.$field->key => $field->validationRules()])
            ->all();
        $input = $rules === [] ? [] : ($this->validate($rules)['actionInputs'] ?? []);

        $rows = $this->rowsForAction($action, $this->openActionRow);

        if ($rows->isEmpty()) {
            $this->actionResult = ['tone' => 'danger', 'text' => $this->noRowsMessage($action)];
            $this->closeAction();

            return;
        }

        $this->finishAction($action, $rows, $input);
        $this->closeAction();
    }

    public function closeAction(): void
    {
        $this->openAction = null;
        $this->openActionRow = null;
        $this->openActionRowCount = 0;
        $this->actionInputs = [];
        $this->resetValidation();
        $this->js("document.getElementById('{$this->actionModalId()}')?.close()");
    }

    public function render(): View
    {
        $query = $this->filteredQuery();
        $sorts = $this->reordering ? [] : $this->currentSorts();

        foreach ($sorts as $key => $direction) {
            $this->sortableColumn($key)?->applySort($query, $direction);
        }

        // A grid with a saved order starts in it, and falls back to it behind the clicked headers.
        if (! $this->reordering && $this->reorderColumn() !== null) {
            $query->orderBy($this->reorderColumn());
        }

        // While reordering, every matching row is on one page, in the order dragged so far.
        $rows = $this->reordering
            ? $this->inPendingOrder($this->orderedForReorder($query)->paginate(self::MaxReorderRows, ['*'], 'reorder', 1))
            : $this->paginateRows($query);
        $this->rowsLoaded($rows->getCollection());

        $actions = collect($this->actions())->filter(fn (Action $action): bool => $action->isAllowed());
        $popupAction = $this->openAction !== null ? $actions->firstWhere('key', $this->openAction) : null;
        $hiddenColumns = $this->allowedHiddenColumns($this->hiddenColumns);

        return view('livewire.data-grid', [
            'rows' => $rows,
            'columns' => collect($this->columns())->reject(fn (Column $column): bool => in_array($column->key, $hiddenColumns, true))->values()->all(),
            'allColumns' => $this->columns(),
            'hiddenColumns' => $hiddenColumns,
            'layouts' => $this->availableLayouts(),
            'currentLayout' => $this->currentLayout(),
            'cardFormat' => $this->cardFormat(),
            'shows' => fn (string $key): bool => ! in_array($key, $hiddenColumns, true),
            'canReorder' => $this->canReorderRows(),
            'reordering' => $this->reordering,
            'filters' => $this->filters(),
            'notices' => $this->notices(),
            'emptyText' => $this->emptyText(),
            'hasActiveFilters' => $this->activeFilterValues($this->filterValues) !== [],
            'sorts' => $sorts,
            'sortPositions' => array_flip(array_keys($sorts)),
            // Only sorts someone clicked can be cleared; the starting order (defaultSort()) has no x.
            'clearableSorts' => $this->reordering ? [] : array_keys($this->parseSorts($this->sort)),
            'offersPageSizes' => $this->offersPageSizes(),
            'rowsPerPage' => $this->rowsPerPage(),
            'rowKey' => fn (mixed $row): string => $this->rowKey($row),
            'rowLabel' => fn (mixed $row): string => $this->rowLabel($row),
            'rowActions' => $actions->filter(fn (Action $action): bool => in_array($action->scope, [Action::ScopeRow, Action::ScopeLink], true))->values(),
            'bulkActions' => $actions->filter(fn (Action $action): bool => $action->scope === Action::ScopeBulk)->values(),
            'toolbarLinks' => $actions->filter(fn (Action $action): bool => $action->scope === Action::ScopeToolbarLink)->values(),
            'popupAction' => $popupAction,
            'actionModalId' => $this->actionModalId(),
        ]);
    }

    /**
     * The picked page size, kept between 1 and MaxPerPage, or null for every row. Anything else in the URL means defaultPerPage().
     */
    private function rowsPerPage(): ?int
    {
        if (! $this->offersPageSizes() || $this->perPage === self::PerPageAll) {
            return null;
        }

        $perPage = is_numeric($this->perPage) ? (int) $this->perPage : $this->defaultPerPage();

        return max(1, min(self::MaxPerPage, $perPage));
    }

    /**
     * The id makes each message its own element on the page, so its 5 seconds start when it appears.
     */
    private function showSuccess(string $text): void
    {
        $this->actionResult = ['tone' => 'success', 'text' => $text, 'id' => (string) Str::uuid()];
    }

    /**
     * Whether the grid has a Show menu. One whose defaultPerPage() is 0 always shows every row.
     */
    private function offersPageSizes(): bool
    {
        return $this->defaultPerPage() !== 0;
    }

    /**
     * One page of rows, or every row on a single page when all rows are shown.
     */
    private function paginateRows(EloquentBuilder|QueryBuilder $query): LengthAwarePaginator
    {
        $rowsPerPage = $this->rowsPerPage();

        if ($rowsPerPage !== null) {
            return $query->paginate($rowsPerPage);
        }

        $rows = $query->get();

        return new LengthAwarePaginator($rows, $rows->count(), max(1, $rows->count()), 1);
    }

    /**
     * The grid's query with the current filters applied, before sorting and paging.
     */
    private function filteredQuery(): EloquentBuilder|QueryBuilder
    {
        $query = $this->query();
        $filterValues = $this->activeFilterValues($this->filterValues);

        foreach ($this->filters() as $filter) {
            if (array_key_exists($filter->key, $filterValues)) {
                $filter->apply($query, $filterValues[$filter->key]);
            }
        }

        return $query;
    }

    /**
     * The rows an action runs on, always looked up through the grid's own query: the one row for a
     * row action (if the action is offered on it), otherwise the checked rows.
     *
     * @return Collection<int, mixed>
     */
    private function canReorderRows(): bool
    {
        return $this->reorderColumn() !== null && $this->canReorder();
    }

    private function authorizeReorderRows(): void
    {
        abort_if($this->reorderColumn() === null, 404);
        abort_unless($this->canReorder(), 403);
    }

    /**
     * The query in saved order: the order column, then the key so ties always come out the same way.
     */
    private function orderedForReorder(EloquentBuilder|QueryBuilder $query): EloquentBuilder|QueryBuilder
    {
        return $query->orderBy($this->reorderColumn())->orderBy($this->keyColumn());
    }

    /**
     * The keys of the rows matching the filters, in their saved order.
     *
     * @return list<string>
     */
    private function savedOrderKeys(): array
    {
        return $this->orderedForReorder($this->filteredQuery())->limit(self::MaxReorderRows)->get()
            ->map(fn (mixed $row): string => $this->rowKey($row))
            ->values()
            ->all();
    }

    /**
     * Puts the rows in the order dragged so far. Rows that appeared since reordering started go last.
     */
    private function inPendingOrder(LengthAwarePaginator $rows): LengthAwarePaginator
    {
        $positions = array_flip($this->pendingOrder);

        return $rows->setCollection($rows->getCollection()
            ->sortBy(fn (mixed $row): int => $positions[$this->rowKey($row)] ?? PHP_INT_MAX)
            ->values());
    }

    private function rowsForAction(Action $action, ?string $rowKey): Collection
    {
        $query = $this->filteredQuery();

        if ($action->scope === Action::ScopeRow) {
            return $query->where($this->keyColumn(), $rowKey)->get()
                ->filter(fn (mixed $row): bool => $action->isVisibleFor($row))
                ->values();
        }

        $keys = collect($this->selected)
            ->filter(fn (mixed $key): bool => is_string($key) || is_int($key))
            ->map(fn (string|int $key): string => (string) $key)
            ->unique()
            ->values()
            ->all();

        return $keys === [] ? collect() : $query->whereIn($this->keyColumn(), $keys)->get();
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @param  array<string, mixed>  $input
     */
    private function finishAction(Action $action, Collection $rows, array $input): void
    {
        $message = $action->run($rows, $input);

        $this->actionResult = null;

        if ($message !== null) {
            $this->showSuccess($message);
        }

        if ($action->scope === Action::ScopeBulk) {
            $this->selected = [];
        }
    }

    private function noRowsMessage(Action $action): string
    {
        return $action->scope === Action::ScopeBulk
            ? 'Select at least one row first.'
            : 'That row is no longer available.';
    }

    /**
     * The action with this key, refused when it doesn't exist, isn't runnable, or isn't allowed.
     */
    private function allowedAction(string $key): Action
    {
        $action = collect($this->actions())->first(
            fn (Action $action): bool => $action->key === $key && in_array($action->scope, [Action::ScopeRow, Action::ScopeBulk], true),
        );

        abort_if($action === null, 404);
        abort_unless($action->isAllowed(), 403);

        return $action;
    }

    /**
     * @return list<string> the grid view (cards) first, then the list view (table)
     */
    private function availableLayouts(): array
    {
        return [self::LayoutGrid, self::LayoutList];
    }

    /**
     * The picked view if this grid offers it, otherwise the first one it offers.
     */
    private function currentLayout(): string
    {
        $layouts = $this->availableLayouts();

        return in_array($this->layout, $layouts, true) ? $this->layout : $layouts[0];
    }

    private function actionModalId(): string
    {
        return $this->getId().'-action';
    }

    /**
     * Only keys of columns that exist and may be hidden, each once.
     *
     * @param  array<mixed>  $keys
     * @return list<string>
     */
    private function allowedHiddenColumns(array $keys): array
    {
        $hideable = collect($this->columns())
            ->filter(fn (Column $column): bool => $column->isHideable())
            ->map(fn (Column $column): string => $column->key)
            ->all();

        return array_values(array_unique(array_filter($keys, fn (mixed $key): bool => is_string($key) && in_array($key, $hideable, true))));
    }

    /**
     * Only the values that a known filter accepts, keyed by filter key.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function activeFilterValues(array $values): array
    {
        $active = [];

        foreach ($this->filters() as $filter) {
            $value = $filter->normalize($values[$filter->key] ?? null);

            if ($value !== null) {
                $active[$filter->key] = $value;
            }
        }

        return $active;
    }

    /**
     * The sort order in effect: $sort, or defaultSort() until someone clicks a column (or when $sort
     * has no usable keys). Unknown or unsortable keys are dropped, and each column counts once.
     *
     * @return array<string, 'asc'|'desc'> column key => direction, most important first
     */
    private function currentSorts(): array
    {
        $sorts = $this->parseSorts($this->sort);

        return $sorts !== [] ? $sorts : $this->parseSorts($this->defaultSort());
    }

    /**
     * @return array<string, 'asc'|'desc'>
     */
    private function parseSorts(string $sort): array
    {
        $sorts = [];

        foreach (explode(',', $sort) as $part) {
            $part = trim($part);
            $key = ltrim($part, '-');

            if ($key !== '' && ! array_key_exists($key, $sorts) && $this->sortableColumn($key) !== null) {
                $sorts[$key] = str_starts_with($part, '-') ? 'desc' : 'asc';
            }
        }

        return $sorts;
    }

    /**
     * @param  array<string, 'asc'|'desc'>  $sorts
     */
    private function sortString(array $sorts): string
    {
        return collect($sorts)
            ->map(fn (string $direction, string $key): string => ($direction === 'desc' ? '-' : '').$key)
            ->implode(',');
    }

    private function sortableColumn(string $key): ?Column
    {
        foreach ($this->columns() as $column) {
            if ($column->key === $key && $column->isSortable()) {
                return $column;
            }
        }

        return null;
    }
}
