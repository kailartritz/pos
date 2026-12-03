@props([
    'name',
    'label',
    'lookup' => null,
    'options' => null,
    'multiple' => false,
    'minSearchLength' => null,
    'value' => null,
    'placeholder' => 'Search',
    'optional' => false,
    'hint' => null,
    'hideLabel' => false,
])

@use('App\Support\Lookups\Lookup')
@use('Illuminate\Support\Js')

{{--
    A searchable select. Options come from a lookup (lookup="users", see config/lookups.php),
    searched on the server as the user types, or from a fixed list (:options="[value => label]").
    "multiple" lets the user pick several values; they are posted as name[].
    "min-search-length" lists no options until that many characters are typed (a lookup can require more).

    Works in a plain form (hidden inputs carry the values) and in Livewire with wire:model,
    which gets a string, or a list of strings when "multiple". Styles are the .select-search classes in app.css.
--}}
@php
    // The searching runs on Alpine, which ships with Livewire, so load Livewire's script on this page too.
    app('livewire')->forceAssetInjection();

    $lookupInstance = $lookup !== null ? Lookup::named($lookup) : null;

    if ($lookup !== null && $lookupInstance === null) {
        throw new InvalidArgumentException("No lookup is registered as [{$lookup}] in config/lookups.php.");
    }

    $currentValue = old($name, $value);
    $chosenValues = collect(is_array($currentValue) ? $currentValue : [$currentValue])
        ->filter(fn ($item) => is_scalar($item) && (string) $item !== '')
        ->map(fn ($item) => (string) $item)
        ->unique()
        ->values()
        ->all();

    if (! $multiple) {
        $chosenValues = array_slice($chosenValues, 0, 1);
    }

    $labels = $lookupInstance !== null
        ? $lookupInstance->labelsFor($chosenValues)
        : collect($chosenValues)->filter(fn (string $item) => array_key_exists($item, $options ?? []))->mapWithKeys(fn (string $item) => [$item => (string) $options[$item]])->all();

    $config = [
        'url' => $lookup !== null ? route('lookups.show', $lookup) : null,
        'options' => $lookup === null ? collect($options ?? [])->map(fn ($optionLabel, $optionValue) => ['value' => (string) $optionValue, 'label' => (string) $optionLabel])->values()->all() : null,
        'multiple' => (bool) $multiple,
        'minLength' => max($lookupInstance?->minimumSearchLength() ?? 0, (int) $minSearchLength),
        'chosen' => collect($labels)->map(fn (string $optionLabel, string $optionValue) => ['value' => $optionValue, 'label' => $optionLabel])->values()->all(),
    ];

    $inputId = $name.'-search';
    $listId = $name.'-options';
@endphp

{{-- "class" sizes the field in its layout and wire:key goes on it too; wire:model goes on the control. --}}
<div {{ $attributes->only(['class', 'wire:key']) }}>
    <label for="{{ $inputId }}" @class(['mb-1.5 block text-sm font-medium', 'sr-only' => $hideLabel])>
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-muted">(optional)</span>
        @endif
    </label>

    <div class="select-search" x-data="selectSearch({{ Js::from($config) }})" x-modelable="value" {{ $attributes->whereStartsWith('wire:model') }} x-on:click.outside="close()">
        {{-- Alpine draws everything inside; Livewire leaves it alone. --}}
        <div wire:ignore>
            <div class="select-search-control" x-on:click="$refs.search.focus()">
                <template x-for="option in chosen" :key="option.value">
                    <span class="select-search-chip">
                        <span x-text="option.label"></span>
                        <button type="button" class="select-search-remove" x-on:click.stop="remove(option.value)" x-bind:aria-label="'Remove ' + option.label">&times;</button>
                    </span>
                </template>

                <input
                    x-ref="search"
                    id="{{ $inputId }}"
                    type="text"
                    class="select-search-input"
                    role="combobox"
                    autocomplete="off"
                    aria-autocomplete="list"
                    aria-controls="{{ $listId }}"
                    placeholder="{{ $placeholder }}"
                    x-bind:aria-expanded="isOpen"
                    x-bind:aria-activedescendant="active === null ? null : '{{ $listId }}-' + active"
                    x-model="term"
                    x-on:input.debounce.250ms="search()"
                    x-on:focus="openList()"
                    x-on:keydown.arrow-down.prevent="move(1)"
                    x-on:keydown.arrow-up.prevent="move(-1)"
                    x-on:keydown.enter="chooseActive($event)"
                    x-on:keydown.escape="close()"
                    x-on:keydown.backspace="removeLast()"
                    x-on:keydown.tab="close()"
                >
            </div>

            <ul id="{{ $listId }}" role="listbox" class="select-search-list" x-show="isOpen" x-cloak @if ($multiple) aria-multiselectable="true" @endif>
                <template x-for="(option, index) in results" :key="option.value">
                    <li
                        x-bind:id="'{{ $listId }}-' + index"
                        role="option"
                        class="select-search-option"
                        x-bind:class="{ 'select-search-option-active': index === active }"
                        x-bind:aria-selected="isChosen(option.value)"
                        x-on:mousedown.prevent="choose(option)"
                        x-on:mouseenter="active = index"
                    >
                        <span class="select-search-check" aria-hidden="true" x-text="isChosen(option.value) ? '✓' : ''"></span>
                        <span x-text="option.label"></span>
                    </li>
                </template>
                <li class="select-search-note" x-show="note" x-text="note"></li>
            </ul>

            <template x-for="chosenValue in values()" :key="chosenValue">
                <input type="hidden" name="{{ $multiple ? $name.'[]' : $name }}" x-bind:value="chosenValue">
            </template>
        </div>
    </div>

    @if ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
