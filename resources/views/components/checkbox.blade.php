@props([
    'name',
    'label' => null,
    'value' => '1',
    'type' => 'checkbox',
    'checked' => null,
    'hideLabel' => false,
])

{{--
    A checkbox (or type="radio"). The label comes from "label" or, for richer text, the slot.
    "hide-label" keeps the label for screen readers only, e.g. in a table row.
--}}
<label class="inline-flex cursor-pointer items-center gap-2 text-sm has-disabled:cursor-not-allowed has-disabled:text-muted">
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @checked($checked ?? old($name)) {{ $attributes->class('size-4 rounded border-line accent-primary') }}>
    <span @class(['sr-only' => $hideLabel])>{{ $slot->isEmpty() ? $label : $slot }}</span>
</label>
