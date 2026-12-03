@use('Illuminate\Support\Js')

{{--
    The sort button for $column, in a table header or, for the grid view, the Columns popup. A sorted column shows its
    place in the sort order (1 = sorted first) and its direction. Uses $sorts and $sortPositions;
    pass showLabel => false where the column name is already beside it (the Columns popup).
--}}
@php
    $sortDirection = $sorts[$column->key] ?? null;
    $sortPosition = array_key_exists($column->key, $sortPositions) ? $sortPositions[$column->key] + 1 : null;
@endphp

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
