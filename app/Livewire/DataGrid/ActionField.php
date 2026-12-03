<?php

namespace App\Livewire\DataGrid;

use App\Support\Lookups\Lookup;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * A field in an action's popup, e.g. "Which user should be kept?".
 * The value is validated with rules() before the action runs.
 */
class ActionField
{
    public const string TypeText = 'text';

    public const string TypeSelect = 'select';

    public const string TypeSelectSearch = 'select_search';

    /** @var array<string, string> */
    private array $options = [];

    /** @var list<string|ValidationRule> */
    private array $rules = [];

    private ?string $default = null;

    private ?string $lookup = null;

    private bool $multiple = false;

    private int $minSearchLength = 0;

    private function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function text(string $key, string $label): self
    {
        return new self(self::TypeText, $key, $label);
    }

    /**
     * @param  array<string, string>  $options  value => label
     */
    public static function select(string $key, string $label, array $options): self
    {
        $field = new self(self::TypeSelect, $key, $label);
        $field->options = $options;

        return $field;
    }

    /**
     * A value picked from a searchable list: a lookup's name (config/lookups.php), searched on the
     * server, or a fixed list of options. Only values the list offers the user are accepted.
     * Add ->multiple() to pick several; the handler then gets a list.
     *
     * @param  string|array<string, string>  $source  lookup name, or value => label
     */
    public static function selectSearch(string $key, string $label, string|array $source): self
    {
        $field = new self(self::TypeSelectSearch, $key, $label);

        if (is_string($source)) {
            $field->lookup = $source;
        } else {
            $field->options = $source;
        }

        return $field;
    }

    public function multiple(): self
    {
        $this->multiple = true;

        return $this;
    }

    /**
     * Validation rules for the value, e.g. ['required', 'max:255'].
     *
     * @param  list<string|ValidationRule>  $rules
     */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    public function default(?string $value): self
    {
        $this->default = $value;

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
     * @return string|list<string>|null
     */
    public function defaultValue(): string|array|null
    {
        if ($this->multiple) {
            return $this->default === null ? [] : [$this->default];
        }

        return $this->default;
    }

    /**
     * The field's rules. A select only ever accepts one of its options.
     * A select search only accepts values its list offers the user (a list of them when multiple).
     *
     * @return list<mixed>
     */
    public function validationRules(): array
    {
        $rules = $this->rules === [] ? ($this->multiple ? ['nullable', 'array', 'max:100'] : ['nullable', 'string']) : $this->rules;

        if ($this->type === self::TypeSelect) {
            $rules[] = Rule::in(array_map('strval', array_keys($this->options)));
        }

        if ($this->type === self::TypeSelectSearch) {
            $rules[] = $this->lookup !== null ? $this->lookupRule() : $this->optionsRule();
        }

        return $rules;
    }

    /**
     * @return Closure(string, mixed, Closure): void
     */
    private function lookupRule(): Closure
    {
        $lookup = Lookup::named($this->lookup)
            ?? throw new InvalidArgumentException("No lookup is registered as [{$this->lookup}] in config/lookups.php.");

        return $lookup->rule();
    }

    /**
     * Every value (one, or a list when multiple) must be one of the fixed options.
     *
     * @return Closure(string, mixed, Closure): void
     */
    private function optionsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            foreach (is_array($value) ? $value : [$value] as $item) {
                if ((! is_string($item) && ! is_int($item)) || ! array_key_exists((string) $item, $this->options)) {
                    $fail('The selected :attribute is invalid.');

                    return;
                }
            }
        };
    }
}
