<?php

namespace App\Support\Lookups;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A searchable list of records for x-select-search, served by GET /lookups/{name}.
 *
 * Register each lookup by name in config/lookups.php. query() decides which rows the current user
 * may pick: searches, the labels of already chosen values, and validation all go through it.
 */
abstract class Lookup
{
    /** The most options one search returns. */
    public const int MaxResults = 20;

    /**
     * Whether this user may use the lookup at all.
     */
    abstract public function authorize(User $user): bool;

    /**
     * The rows the current user may pick, in the order they are listed.
     *
     * @return Builder<Model>
     */
    abstract protected function query(): Builder;

    /**
     * Narrow the query to rows matching the typed text.
     *
     * @param  Builder<Model>  $query
     */
    abstract protected function search(Builder $query, string $term): void;

    /**
     * The text shown for a row.
     */
    abstract protected function label(Model $row): string;

    /**
     * How many characters must be typed before the server lists options, for every box using this lookup.
     * A single box can ask for more with min-search-length (or ->minSearchLength() in a grid).
     */
    public function minimumSearchLength(): int
    {
        return 0;
    }

    /**
     * The lookup registered under this name in config/lookups.php, if any.
     */
    public static function named(string $name): ?self
    {
        $class = config('lookups.'.$name);

        return is_string($class) && is_subclass_of($class, self::class) ? app($class) : null;
    }

    /**
     * Up to MaxResults options matching the typed text, and whether more rows match.
     *
     * @return array{options: list<array{value: string, label: string}>, more: bool}
     */
    public function find(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < $this->minimumSearchLength()) {
            return ['options' => [], 'more' => false];
        }

        $rows = $this->query()
            ->when($term !== '', fn (Builder $query) => $this->search($query, $term))
            ->limit(self::MaxResults + 1)
            ->get();

        return [
            'options' => $rows->take(self::MaxResults)->map(fn (Model $row): array => $this->option($row))->values()->all(),
            'more' => $rows->count() > self::MaxResults,
        ];
    }

    /**
     * Labels for the given values, keeping only values the signed-in user may pick, in the order given.
     * A user who may not use the lookup gets none.
     *
     * @param  list<string>  $values
     * @return array<string, string> value => label
     */
    public function labelsFor(array $values): array
    {
        $values = array_values(array_unique(array_filter(array_map('strval', $values), fn (string $value): bool => $value !== '')));

        $user = auth()->user();

        if ($values === [] || ! $user instanceof User || ! $this->authorize($user)) {
            return [];
        }

        $query = $this->query();
        $labels = $query->whereIn($query->getModel()->getQualifiedKeyName(), $values)
            ->get()
            ->mapWithKeys(fn (Model $row): array => [(string) $row->getKey() => $this->label($row)]);

        return collect($values)
            ->filter(fn (string $value): bool => $labels->has($value))
            ->mapWithKeys(fn (string $value): array => [$value => $labels[$value]])
            ->all();
    }

    /**
     * A validation rule: the value (one value or a list) may only hold values the user may pick.
     *
     * @return Closure(string, mixed, Closure): void
     */
    public function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $values = is_array($value) ? $value : [$value];

            foreach ($values as $item) {
                if (! is_string($item) && ! is_int($item)) {
                    $fail('The selected :attribute is invalid.');

                    return;
                }
            }

            $values = array_values(array_unique(array_map('strval', $values)));

            if (count($this->labelsFor($values)) !== count($values)) {
                $fail('The selected :attribute is invalid.');
            }
        };
    }

    /**
     * @return array{value: string, label: string}
     */
    private function option(Model $row): array
    {
        return ['value' => (string) $row->getKey(), 'label' => $this->label($row)];
    }
}
