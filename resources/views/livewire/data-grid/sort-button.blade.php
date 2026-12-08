@use('Illuminate\Support\Js')

{{--
    The sort button for $column, in a table header or, for the grid view, the Columns popup. A sorted column shows its
    place in the sort order (1 = sorted first) and its direction. A column someone sorted by also gets a small red x
    that stops sorting by it. Uses $sorts, $sortPositions and $clearableSorts;
    pass showLabel => false where the column name is already beside it (the Columns popup).
--}}
@php
    $sortDirection = $sorts[$column->key] ?? null;
    $sortPosition = array_key_exists($column->key, $sortPositions) ? $sortPositions[$column->key] + 1 : null;
@endphp

<span class="data-grid-sort-group">
    <button type="button" @class(['data-grid-sort', 'data-grid-sorted' => $sortPosition !== null]) wire:click="sortBy({{ Js::from($column->key) }})">
        @if ($showLabel ?? true)
            {{ $column->label }}
        @else
            <span class="sr-only">Sort by {{ $column->label }}</span>
        @endif
        @if ($sortPosition !== null)
            <span class="data-grid-sort-icon">
                <span class="sr-only">sorted {{ $sortDirection === 'desc' ? 'descending' : 'ascending' }}, sort</span>
                {{ $sortPosition }}
                <span aria-hidden="true">{{ $sortDirection === 'desc' ? '▼' : '▲' }}</span>
            </span>
        @else
            <span class="data-grid-sort-icon" aria-hidden="true">↕</span>
        @endif
    </button>

    @if (in_array($column->key, $clearableSorts, true))
        <button
            type="button"
            class="data-grid-sort-clear"
            wire:click="clearSort({{ Js::from($column->key) }})"
            aria-label="Stop sorting by {{ $column->label }}"
            title="Stop sorting by {{ $column->label }}"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
    @endif
</span>
