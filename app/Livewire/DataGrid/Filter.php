<?php

namespace App\Livewire\DataGrid;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * One filter of a data grid: a text search, a select list, a searchable select, or a date range.
 *
 * Values arrive from the browser (and the URL), so every value is cleaned up by normalize()
 * before it reaches a query. Anything that isn't a valid value for the filter is ignored.
 */
class Filter
{
    public const string TypeText = 'text';

    public const string TypeSelect = 'select';

    public const string TypeDateRange = 'date_range';

    public const string TypeSelectSearch = 'select_search';

    private string $column;

    /** @var array<string, string> */
    private array $options = [];

    private ?Closure $apply = null;

    private ?string $lookup = null;

    private bool $multiple = false;

    private int $minSearchLength = 0;

    private function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly string $label,
    ) {
        $this->column = $key;
    }

    /**
     * Rows whose column contains the typed text.
     */
    public static function text(string $key, string $label): self
    {
        return new self(self::TypeText, $key, $label);
    }

    /**
     * Rows whose column equals the chosen option.
     *
     * @param  array<string, string>  $options  value => label
     */
    public static function select(string $key, string $label, array $options): self
    {
        $filter = new self(self::TypeSelect, $key, $label);
        $filter->options = $options;

        return $filter;
    }

    /**
     * Rows whose column equals a value picked from a searchable list: a lookup's name
     * (config/lookups.php), searched on the server, or a fixed list of options. Add ->multiple() to pick several.
     *
     * @param  string|array<string, string>  $source  lookup name, or value => label
     */
    public static function selectSearch(string $key, string $label, string|array $source): self
    {
        $filter = new self(self::TypeSelectSearch, $key, $label);

        if (is_string($source)) {
            $filter->lookup = $source;
        } else {
            $filter->options = $source;
        }

        return $filter;
    }

    /**
     * Rows whose date column falls between "from" and "to" (either may be left empty).
     */
    public static function dateRange(string $key, string $label): self
    {
        return new self(self::TypeDateRange, $key, $label);
    }

    /**
     * Filter on this database column instead of the key.
     */
    public function column(string $column): self
    {
        $this->column = $column;

        return $this;
    }

    /**
     * Let a select search pick several values (rows matching any of them are kept).
     */
    public function multiple(): self
    {
        $this->multiple = true;

        return $this;
    }

    /**
     * Apply the filter with this closure instead of the default where clause.
     * It receives the query and the normalized value.
     *
     * @param  Closure(EloquentBuilder|QueryBuilder, mixed): void  $apply
     */
    public function using(Closure $apply): self
    {
        $this->apply = $apply;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        return $this->options;
    }

    /**
     * List no options in this box until this many characters are typed.
     */
    public function minSearchLength(int $characters): self
    {
        $this->minSearchLength = max(0, $characters);

        return $this;
    }

    public function minimumSearchLength(): int
    {
        return $this->minSearchLength;
    }

    public function lookup(): ?string
    {
        return $this->lookup;
    }

    public function isMultiple(): bool
    {
        return $this->multiple;
    }

    /**
     * The usable value for this filter, or null when the filter should not apply.
     * A date range becomes ['from' => ?string, 'to' => ?string] with at least one date set.
     * A multiple select search becomes a list of values.
     *
     * @return string|array{from: ?string, to: ?string}|list<string>|null
     */
    public function normalize(mixed $value): string|array|null
    {
        return match ($this->type) {
            self::TypeText => is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null,
            self::TypeSelect => is_scalar($value) && array_key_exists((string) $value, $this->options) ? (string) $value : null,
            self::TypeDateRange => $this->normalizeDateRange($value),
            self::TypeSelectSearch => $this->normalizeSelectSearch($value),
        };
    }

    public function apply(EloquentBuilder|QueryBuilder $query, mixed $value): void
    {
        $value = $this->normalize($value);

        if ($value === null) {
            return;
        }

        if ($this->apply !== null) {
            ($this->apply)($query, $value);

            return;
        }

        match ($this->type) {
            self::TypeText => $query->where($this->column, 'like', '%'.$value.'%'),
            self::TypeSelect => $query->where($this->column, $value),
            self::TypeDateRange => $query
                ->when($value['from'], fn ($query, string $from) => $query->whereDate($this->column, '>=', $from))
                ->when($value['to'], fn ($query, string $to) => $query->whereDate($this->column, '<=', $to)),
            self::TypeSelectSearch => is_array($value) ? $query->whereIn($this->column, $value) : $query->where($this->column, $value),
        };
    }

    /**
     * A value (or, for multiple, a list of up to 100 values) that is a plain string. With fixed options,
     * only option keys count. Lookup values are not checked against the lookup here: the grid's own
     * query() already limits the rows, so an unknown value just matches nothing.
     *
     * @return string|list<string>|null
     */
    private function normalizeSelectSearch(mixed $value): string|array|null
    {
        if (! $this->multiple && is_array($value)) {
            return null;
        }

        $values = collect(is_array($value) ? $value : [$value])
            ->filter(fn (mixed $item): bool => (is_string($item) || is_int($item)) && trim((string) $item) !== '')
            ->map(fn (string|int $item): string => (string) $item)
            ->when($this->lookup === null, fn ($values) => $values->filter(fn (string $item): bool => array_key_exists($item, $this->options)))
            ->unique()
            ->take(100)
            ->values();

        if ($values->isEmpty()) {
            return null;
        }

        return $this->multiple ? $values->all() : $values->first();
    }

    /**
     * @return array{from: ?string, to: ?string}|null
     */
    private function normalizeDateRange(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $range = [
            'from' => $this->normalizeDate($value['from'] ?? null),
            'to' => $this->normalizeDate($value['to'] ?? null),
        ];

        return $range['from'] === null && $range['to'] === null ? null : $range;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->format('Y-m-d') === $value ? $value : null;
    }
}
