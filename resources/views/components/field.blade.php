@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'options' => null,
    'placeholderOption' => 'Select',
    'optional' => false,
    'hint' => null,
    'hideLabel' => false,
    'size' => 'md',
])

{{--
    "placeholder-option" is the empty first option of a select; pass :placeholder-option="null" for none.
    "hide-label" keeps the label for screen readers only. size="sm" matches x-button size="sm".
--}}
@php
    $controlClasses = 'w-full rounded-md border border-line bg-field px-3 text-sm text-ink outline-none transition placeholder:text-muted/70 focus:border-ink focus:ring-2 focus:ring-ink/10 disabled:cursor-not-allowed disabled:bg-canvas disabled:text-muted';
    $controlClasses .= $size === 'sm' ? ' py-1.5' : ' py-2.5';

    if ($type === 'file') {
        $controlClasses .= ' cursor-pointer py-2 file:mr-3 file:cursor-pointer file:rounded file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-on-primary hover:file:bg-primary-hover';
    }

    // Browsers never prefill password or file inputs, so neither gets a value.
    $keepsValue = ! in_array($type, ['password', 'file'], true);
    $currentValue = old($name, $value);
    $controlAttributes = $attributes->except('class')->class($controlClasses);
@endphp

{{-- "class" sizes the field in its layout (e.g. a grid column); every other attribute goes on the input. --}}
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" @class(['mb-1.5 block text-sm font-medium', 'sr-only' => $hideLabel])>
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-muted">(optional)</span>
        @endif
    </label>

    @if ($options !== null)
        <select id="{{ $name }}" name="{{ $name }}" {{ $controlAttributes }}>
            @if ($placeholderOption !== null)
                <option value="">{{ $placeholderOption }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $currentValue === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($keepsValue) value="{{ $currentValue }}" @endif {{ $controlAttributes }}>
    @endif

    @if ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
