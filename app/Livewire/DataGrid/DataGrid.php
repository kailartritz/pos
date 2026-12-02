<?php

namespace App\Livewire\DataGrid;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Base for every data grid: a filtered, sortable, paginated list of rows.
 *
 * A grid extends this class and describes itself; the shared view (livewire/data-grid) draws it.
 * - query(): the rows, as an Eloquent or plain query builder.
 * - columns(): what each row shows (see Column).
 * - filters(): optional filters, shown in a search popup (see Filter).
 * - authorizeAccess(): who may use the grid. It runs on every request, because
 *   Livewire updates do not pass through the page route's middleware.
 *
 * Filters, sorting and the page number are kept in the URL, so a filtered grid can be linked to.
 * Rows are loaded fresh on each render and never stored on the component.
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

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    protected int $perPage = 25;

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
     * The order used until someone sorts by a column.
     */
    protected function applyDefaultSort(EloquentBuilder|QueryBuilder $query): void {}

    /**
     * Runs once on the current page's rows, e.g. to load extra data for all of them in one query.
     *
     * @param  Collection<int, mixed>  $rows
     */
    protected function rowsLoaded(Collection $rows): void {}

    /**
     * Identifies a row for Livewire (wire:key).
     */
    protected function rowKey(mixed $row): string
    {
        return (string) data_get($row, 'id');
    }

    public function boot(): void
    {
        $this->authorizeAccess();
    }

    public function mount(): void
    {
        $this->filterInputs = $this->filterValues;
    }

    public function applyFilters(): void
    {
        $this->filterValues = $this->activeFilterValues($this->filterInputs);
        $this->filterInputs = $this->filterValues;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->filterValues = [];
        $this->filterInputs = [];
        $this->resetPage();
    }

    /**
     * Sort by a column; choosing the same column again flips the direction.
     */
    public function sortBy(string $key): void
    {
        if ($this->sortableColumn($key) === null) {
            return;
        }

        $this->direction = $this->sort === $key && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $key;
        $this->resetPage();
    }

    public function render(): View
    {
        $query = $this->query();
        $filterValues = $this->activeFilterValues($this->filterValues);

        foreach ($this->filters() as $filter) {
            if (array_key_exists($filter->key, $filterValues)) {
                $filter->apply($query, $filterValues[$filter->key]);
            }
        }

        $sortColumn = $this->sortableColumn($this->sort);

        if ($sortColumn !== null) {
            $query->orderBy($sortColumn->sortColumn(), $this->direction === 'desc' ? 'desc' : 'asc');
        } else {
            $this->applyDefaultSort($query);
        }

        $rows = $query->paginate($this->perPage);
        $this->rowsLoaded($rows->getCollection());

        return view('livewire.data-grid', [
            'rows' => $rows,
            'columns' => $this->columns(),
            'filters' => $this->filters(),
            'notices' => $this->notices(),
            'emptyText' => $this->emptyText(),
            'hasActiveFilters' => $filterValues !== [],
            'activeSort' => $sortColumn?->key,
            'rowKey' => fn (mixed $row): string => $this->rowKey($row),
        ]);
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
