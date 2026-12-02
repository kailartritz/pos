<?php

namespace App\Livewire\DataGrid;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A field in an action's popup, e.g. "Which user should be kept?".
 * The value is validated with rules() before the action runs.
 */
class ActionField
{
    public const string TypeText = 'text';

    public const string TypeSelect = 'select';

    /** @var array<string, string> */
    private array $options = [];

    /** @var list<string|ValidationRule> */
    private array $rules = [];

    private ?string $default = null;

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

    public function defaultValue(): ?string
    {
        return $this->default;
    }

    /**
     * The field's rules. A select only ever accepts one of its options.
     *
     * @return list<mixed>
     */
    public function validationRules(): array
    {
        $rules = $this->rules === [] ? ['nullable', 'string'] : $this->rules;

        if ($this->type === self::TypeSelect) {
            $rules[] = Rule::in(array_map('strval', array_keys($this->options)));
        }

        return $rules;
    }
}
