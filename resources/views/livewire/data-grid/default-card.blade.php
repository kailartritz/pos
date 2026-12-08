{{--
    The built-in card for grids without their own cardFormat(): the first shown column as the title,
    then each other shown column as a label and its cell. Hidden columns are already left out of $columns.
--}}
@php
    $titleColumn = $columns[0] ?? null;
    $fieldColumns = array_slice($columns, 1);
@endphp

@if ($titleColumn)
    <div class="data-grid-card-header">
        <span class="data-grid-cell-title">
            @if ($titleColumn->cellView())
                @include($titleColumn->cellView(), ['row' => $row])
            @else
                {{ $titleColumn->cellText($row) }}
            @endif
        </span>
    </div>
@endif

@if ($fieldColumns !== [])
    <dl class="data-grid-card-fields">
        @foreach ($fieldColumns as $column)
            <dt>{{ $column->label }}</dt>
            <dd>
                @if ($column->cellView())
                    @include($column->cellView(), ['row' => $row])
                @else
                    {{ $column->cellText($row) }}
                @endif
            </dd>
        @endforeach
    </dl>
@endif
