@use('Illuminate\Support\Js')

{{--
    The Columns menu at the top left of every grid, beside Show. Each checkbox shows or hides a column right away, while the page is open.
    In the grid view, cards have no headers to click, so each sortable column's sort button sits here too ($sortsInColumnsMenu).
    wire:ignore.self keeps the menu open while Livewire updates it.
--}}
<x-dropdown label="Columns" align="left" button class="data-grid-columns" wire:key="columns-menu" wire:ignore.self>
    <div class="data-grid-column-list">
        @foreach ($allColumns as $column)
            @php $isShown = ! in_array($column->key, $hiddenColumns, true); @endphp

            <div class="data-grid-column-row">
                <x-checkbox
                    :name="$gridId.'-column-'.$column->key"
                    :label="$column->label"
                    :checked="$isShown"
                    :disabled="! $column->isHideable()"
                    wire:key="column-{{ $column->key }}-{{ $isShown ? 'shown' : 'hidden' }}"
                    wire:click="toggleColumn({{ Js::from($column->key) }})"
                />

                @if ($sortsInColumnsMenu && $column->isSortable())
                    @include('livewire.data-grid.sort-button', ['showLabel' => false])
                @endif
            </div>
        @endforeach
    </div>

    @if ($hiddenColumns !== [])
        <div class="data-grid-columns-footer">
            <x-dropdown-item type="button" wire:click="showAllColumns">Show all</x-dropdown-item>
        </div>
    @endif
</x-dropdown>
