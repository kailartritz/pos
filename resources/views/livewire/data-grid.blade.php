@use('App\Livewire\DataGrid\Filter')

{{--
    Shared view for every data grid (app/Livewire/DataGrid/DataGrid.php).
    Styles are the .data-grid classes in resources/css/app.css.
--}}
@php
    $searchModalId = $this->getId().'-search';
@endphp

<div class="data-grid">
    @foreach ($notices as $notice)
        <x-alert :tone="$notice['tone']" class="data-grid-notice">{{ $notice['text'] }}</x-alert>
    @endforeach

    <div class="data-grid-toolbar">
        <p class="data-grid-summary">
            @if ($rows->total() > 0)
                Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}
            @endif
        </p>

        @if ($filters !== [])
            <div class="data-grid-toolbar-actions">
                @if ($hasActiveFilters)
                    <x-button variant="secondary" size="sm" type="button" wire:click="clearFilters">Clear filters</x-button>
                @endif
                <x-button variant="secondary" size="sm" type="button" :data-modal-open="$searchModalId">Search</x-button>
            </div>
        @endif
    </div>

    @if ($filters !== [])
        <x-modal :id="$searchModalId" title="Search">
            <form wire:submit="applyFilters" class="data-grid-search">
                @foreach ($filters as $filter)
                    @php $fieldName = $this->getId().'-filter-'.$filter->key; @endphp

                    @switch($filter->type)
                        @case(Filter::TypeSelect)
                            <x-field :name="$fieldName" :label="$filter->label" :options="$filter->options()" placeholder-option="All" wire:model="filterInputs.{{ $filter->key }}" />
                            @break
                        @case(Filter::TypeDateRange)
                            <div class="data-grid-search-range">
                                <x-field :name="$fieldName.'-from'" :label="$filter->label.' from'" type="date" wire:model="filterInputs.{{ $filter->key }}.from" />
                                <x-field :name="$fieldName.'-to'" :label="$filter->label.' to'" type="date" wire:model="filterInputs.{{ $filter->key }}.to" />
                            </div>
                            @break
                        @default
                            <x-field :name="$fieldName" :label="$filter->label" wire:model="filterInputs.{{ $filter->key }}" />
                    @endswitch
                @endforeach

                <div class="data-grid-search-actions">
                    <x-button variant="secondary" type="button" wire:click="clearFilters" data-modal-close>Clear filters</x-button>
                    <x-button data-modal-close>Search</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    <x-card :padded="false" class="data-grid-frame">
        <table class="data-grid-table">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" @if ($activeSort === $column->key) aria-sort="{{ $direction === 'desc' ? 'descending' : 'ascending' }}" @endif>
                            @if ($column->isSortable())
                                <button type="button" class="data-grid-sort" wire:click="sortBy('{{ $column->key }}')">
                                    {{ $column->label }}
                                    <span class="data-grid-sort-icon" aria-hidden="true">
                                        @if ($activeSort === $column->key)
                                            {{ $direction === 'desc' ? '▼' : '▲' }}
                                        @else
                                            ↕
                                        @endif
                                    </span>
                                </button>
                            @else
                                {{ $column->label }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="row-{{ $rowKey($row) }}">
                        @foreach ($columns as $column)
                            <td>
                                @if ($column->cellView())
                                    @include($column->cellView(), ['row' => $row])
                                @else
                                    {{ $column->cellText($row) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="data-grid-empty">{{ $emptyText }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    @if ($rows->hasPages())
        <nav class="data-grid-pagination" aria-label="Pagination">
            <x-button variant="secondary" size="sm" type="button" wire:click="previousPage" :disabled="$rows->onFirstPage()">Previous</x-button>
            <span class="data-grid-page">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
            <x-button variant="secondary" size="sm" type="button" wire:click="nextPage" :disabled="! $rows->hasMorePages()">Next</x-button>
        </nav>
    @endif
</div>
