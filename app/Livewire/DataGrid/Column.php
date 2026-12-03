<?php

namespace App\Livewire\DataGrid;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * One column of a data grid.
 *
 * A cell shows, in order of preference:
 * - a Blade view given the row as $row (for anything with markup: links, badges, buttons),
 * - the text a closure returns for the row (escaped),
 * - the row's value for the column's key (escaped).
 */
class Column
{
    private bool $sortable = false;

    /** @var string|list<string>|Closure|null */
    private string|array|Closure|null $sortBy = null;

    private ?string $view = null;

    private ?Closure $text = null;

    private bool $hideable = true;

    private function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    /**
     * Let people sort by this column. By default it sorts on the database column named like the key. Pass:
     * - a column name: sortable('city')
     * - several columns, sorted in that order and the same direction: sortable(['last_name', 'first_name'])
     * - a closure for anything else (joins, subqueries): sortable(fn ($query, string $direction) => ...)
     *
     * @param  string|list<string>|Closure(mixed, 'asc'|'desc'): void|null  $by
     */
    public function sortable(string|array|Closure|null $by = null): self
    {
        $this->sortable = true;
        $this->sortBy = $by;

        return $this;
    }

    /**
     * Render the cell with a Blade view that receives the row as $row.
     */
    public function view(string $view): self
    {
        $this->view = $view;

        return $this;
    }

    /**
     * Show the text this closure returns for the row. It is escaped, so it can never add markup.
     *
     * @param  Closure(mixed): (string|int|float|null)  $text
     */
    public function text(Closure $text): self
    {
        $this->text = $text;

        return $this;
    }

    /**
     * Whether people may hide this column from the grid's Columns popup. Every column may, unless this is false
     * (e.g. the column that names the row).
     */
    public function hideable(bool $hideable = true): self
    {
        $this->hideable = $hideable;

        return $this;
    }

    public function isHideable(): bool
    {
        return $this->hideable;
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    /**
     * Add this column's order to the query.
     *
     * @param  'asc'|'desc'  $direction
     */
    public function applySort(EloquentBuilder|QueryBuilder $query, string $direction): void
    {
        if ($this->sortBy instanceof Closure) {
            ($this->sortBy)($query, $direction);

            return;
        }

        foreach ((array) ($this->sortBy ?? $this->key) as $sortColumn) {
            $query->orderBy($sortColumn, $direction);
        }
    }

    public function cellView(): ?string
    {
        return $this->view;
    }

    public function cellText(mixed $row): string
    {
        $value = $this->text !== null ? ($this->text)($row) : data_get($row, $this->key);

        return (string) $value;
    }
}
