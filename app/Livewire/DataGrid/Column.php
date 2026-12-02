<?php

namespace App\Livewire\DataGrid;

use Closure;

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
    private ?string $sortColumn = null;

    private ?string $view = null;

    private ?Closure $text = null;

    private function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    /**
     * Let people sort by this column. Pass the database column to sort on when it differs from the key.
     */
    public function sortable(?string $sortColumn = null): self
    {
        $this->sortColumn = $sortColumn ?? $this->key;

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

    public function isSortable(): bool
    {
        return $this->sortColumn !== null;
    }

    public function sortColumn(): ?string
    {
        return $this->sortColumn;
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
