@use('App\Livewire\DataGrid\Action')
@use('App\Livewire\DataGrid\ActionField')
@use('App\Livewire\DataGrid\Filter')
@use('Illuminate\Support\Js')

{{--
    Shared view for every data grid (app/Livewire/DataGrid/DataGrid.php).
    Styles are the .data-grid classes in resources/css/app.css.
--}}
@php
    $gridId = $this->getId();
    $searchModalId = $gridId.'-search';
    $hasBulkActions = $bulkActions->isNotEmpty();
    $hasActionColumn = $hasBulkActions || $rowActions->isNotEmpty();
    $hasHideableColumns = collect($allColumns)->contains(fn ($column) => $column->isHideable());
    $pageKeys = $rows->getCollection()->map(fn ($row) => $rowKey($row))->values()->all();
@endphp

<div class="data-grid">
    @foreach ($notices as $notice)
        <x-alert :tone="$notice['tone']">{{ $notice['text'] }}</x-alert>
    @endforeach

    @if ($actionResult)
        <x-alert :tone="$actionResult['tone']">{{ $actionResult['text'] }}</x-alert>
    @endif

    <div class="data-grid-toolbar">
        {{-- Search, Columns and the grid's bulk actions share one row of identical buttons. Bulk actions run on the checked rows. Both rows sit on the right. --}}
        @if ($filters !== [] || $hasHideableColumns || $hasBulkActions)
            <div class="data-grid-toolbar-actions">
                @if ($filters !== [])
                    @if ($hasActiveFilters)
                        <x-button size="sm" type="button" wire:click="clearFilters">Clear filter</x-button>
                    @endif
                    <x-button size="sm" type="button" :data-modal-open="$searchModalId">Search</x-button>
                @endif

                @if ($hasHideableColumns)
                    <x-button size="sm" type="button" :data-modal-open="$columnsModalId">Columns</x-button>
                @endif

                @foreach ($bulkActions as $action)
                    <x-button size="sm" type="button" wire:click="runAction({{ Js::from($action->key) }})">{{ $action->label }}</x-button>
                @endforeach
            </div>
        @endif

        {{-- Like the Class of X tables: the row count, a drop-down to jump to any page, and a box to type how many rows a page shows. --}}
        @if ($rows->total() > 0)
            <div class="data-grid-paging">
                <span class="data-grid-summary">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}</span>

                @if ($rows->hasPages())
                    <x-field
                        :name="$gridId.'-page-select'"
                        label="Page"
                        hide-label
                        size="sm"
                        :options="collect(range(1, $rows->lastPage()))->mapWithKeys(fn (int $page) => [$page => 'Page '.$page])->all()"
                        :placeholder-option="null"
                        :value="$rows->currentPage()"
                        wire:key="page-select-{{ $rows->currentPage() }}-{{ $rows->lastPage() }}"
                        wire:change="gotoPage($event.target.value)"
                    />
                @endif

                {{-- Applies when the box loses focus or Enter is pressed. --}}
                <x-field
                    :name="$gridId.'-per-page'"
                    label="Rows per page"
                    hide-label
                    size="sm"
                    type="number"
                    min="1"
                    :max="$maxPerPage"
                    class="data-grid-per-page"
                    wire:model.change.live="perPage"
                />
                <span class="data-grid-summary">per page</span>
            </div>
        @endif
    </div>

    @if ($filters !== [])
        <x-modal :id="$searchModalId" title="Search">
            <form wire:submit="applyFilters" class="data-grid-form">
                @foreach ($filters as $filter)
                    @php $fieldName = $gridId.'-filter-'.$filter->key; @endphp

                    @switch($filter->type)
                        @case(Filter::TypeSelect)
                            <x-field :name="$fieldName" :label="$filter->label" :options="$filter->options()" placeholder-option="All" wire:model="filterInputs.{{ $filter->key }}" />
                            @break
                        @case(Filter::TypeSelectSearch)
                            <x-select-search
                                :name="$fieldName"
                                :label="$filter->label"
                                :lookup="$filter->lookup()"
                                :options="$filter->lookup() === null ? $filter->options() : null"
                                :multiple="$filter->isMultiple()"
                                :min-search-length="$filter->minimumSearchLength()"
                                :value="$filterInputs[$filter->key] ?? null"
                                wire:model="filterInputs.{{ $filter->key }}"
                            />
                            @break
                        @case(Filter::TypeDateRange)
                            <div class="data-grid-form-range">
                                <x-field :name="$fieldName.'-from'" :label="$filter->label.' from'" type="date" wire:model="filterInputs.{{ $filter->key }}.from" />
                                <x-field :name="$fieldName.'-to'" :label="$filter->label.' to'" type="date" wire:model="filterInputs.{{ $filter->key }}.to" />
                            </div>
                            @break
                        @default
                            <x-field :name="$fieldName" :label="$filter->label" wire:model="filterInputs.{{ $filter->key }}" />
                    @endswitch
                @endforeach

                <div class="data-grid-form-actions">
                    <x-button variant="secondary" type="button" wire:click="clearFilters" data-modal-close>Clear filter</x-button>
                    <x-button data-modal-close>Search</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Each checkbox shows or hides a column and saves that for the user. wire:ignore.self keeps the popup open while Livewire updates it. --}}
    @if ($hasHideableColumns)
        <x-modal :id="$columnsModalId" title="Columns" wire:ignore.self>
            <div class="data-grid-form">
                <div class="data-grid-column-list">
                    @foreach ($allColumns as $column)
                        @php $isShown = ! in_array($column->key, $hiddenColumns, true); @endphp

                        <x-checkbox
                            :name="$gridId.'-column-'.$column->key"
                            :label="$column->label"
                            :checked="$isShown"
                            :disabled="! $column->isHideable()"
                            wire:key="column-{{ $column->key }}-{{ $isShown ? 'shown' : 'hidden' }}"
                            wire:click="toggleColumn({{ Js::from($column->key) }})"
                        />
                    @endforeach
                </div>

                <div class="data-grid-form-actions">
                    <x-button type="button" wire:click="showAllColumns">Show all</x-button>
                    <x-button type="button" data-modal-close>Done</x-button>
                </div>
            </div>
        </x-modal>
    @endif

    {{-- One popup for every action that asks for confirmation or values. wire:ignore.self keeps it open while Livewire updates its contents. --}}
    @if ($bulkActions->merge($rowActions)->contains(fn (Action $action) => $action->needsPopup()))
        <x-modal :id="$actionModalId" :title="$popupAction?->label ?? 'Action'" wire:ignore.self>
            @if ($popupAction)
                <form wire:submit="confirmAction" class="data-grid-form">
                    @if ($popupAction->confirmMessage($openActionRowCount))
                        <p class="data-grid-confirm">{{ $popupAction->confirmMessage($openActionRowCount) }}</p>
                    @endif

                    @foreach ($popupAction->popupFields() as $field)
                        @if ($field->type === ActionField::TypeSelect)
                            <x-field :name="'actionInputs.'.$field->key" :label="$field->label" :options="$field->options()" wire:model="actionInputs.{{ $field->key }}" />
                        @elseif ($field->type === ActionField::TypeSelectSearch)
                            {{-- Keyed by the open action, so each opening starts from that action's values. --}}
                            <x-select-search
                                :name="'actionInputs.'.$field->key"
                                :label="$field->label"
                                :lookup="$field->lookup()"
                                :options="$field->lookup() === null ? $field->options() : null"
                                :multiple="$field->isMultiple()"
                                :min-search-length="$field->minimumSearchLength()"
                                :value="$actionInputs[$field->key] ?? null"
                                wire:model="actionInputs.{{ $field->key }}"
                                wire:key="action-{{ $popupAction->key }}-{{ $openActionRow }}-{{ $field->key }}"
                            />
                        @else
                            <x-field :name="'actionInputs.'.$field->key" :label="$field->label" wire:model="actionInputs.{{ $field->key }}" />
                        @endif
                    @endforeach

                    <div class="data-grid-form-actions">
                        <x-button type="button" wire:click="closeAction">Cancel</x-button>
                        <x-button>{{ $popupAction->label }}</x-button>
                    </div>
                </form>
            @endif
        </x-modal>
    @endif

    <x-card :padded="false" class="data-grid-frame">
        <table class="data-grid-table">
            <thead>
                <tr>
                    @if ($hasActionColumn)
                        @if ($hasBulkActions)
                            {{-- Checks or unchecks every row on this page, keeping rows checked on other pages. --}}
                            <th scope="col" class="data-grid-action-column" wire:key="page-{{ md5(implode(',', $pageKeys)) }}" x-data="{ pageKeys: {{ Js::from($pageKeys) }} }">
                                <x-checkbox
                                    :name="$gridId.'-page'"
                                    label="Select this page"
                                    hide-label
                                    :checked="false"
                                    :disabled="$pageKeys === []"
                                    x-bind:checked="pageKeys.length > 0 && pageKeys.every(key => $wire.selected.includes(key))"
                                    x-on:change="$wire.selected = $event.target.checked ? [...new Set([...$wire.selected, ...pageKeys])] : $wire.selected.filter(key => ! pageKeys.includes(key))"
                                />
                            </th>
                        @else
                            <th scope="col" class="data-grid-action-column"><span class="sr-only">Actions</span></th>
                        @endif
                    @endif

                    @foreach ($columns as $column)
                        @php
                            $sortDirection = $sorts[$column->key] ?? null;
                            $sortPosition = array_key_exists($column->key, $sortPositions) ? $sortPositions[$column->key] + 1 : null;
                        @endphp

                        {{-- A sorted column shows its place in the sort order (1 = sorted first) and its direction. --}}
                        <th scope="col" @if ($sortPosition === 1) aria-sort="{{ $sortDirection === 'desc' ? 'descending' : 'ascending' }}" @endif @class(['data-grid-sorted' => $sortPosition !== null])>
                            @if ($column->isSortable())
                                <button type="button" class="data-grid-sort" wire:click="sortBy({{ Js::from($column->key) }})">
                                    {{ $column->label }}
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
                            @else
                                {{ $column->label }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php
                        $key = $rowKey($row);
                        $label = $rowLabel($row);
                    @endphp

                    <tr wire:key="row-{{ $key }}">
                        @if ($hasActionColumn)
                            <td class="data-grid-action-column">
                                <div class="data-grid-row-actions">
                                    @if ($hasBulkActions)
                                        <x-checkbox :name="$gridId.'-selected[]'" :value="$key" :label="'Select '.$label" hide-label :checked="false" wire:model="selected" />
                                    @endif

                                    @foreach ($rowActions as $action)
                                        @continue(! $action->isVisibleFor($row))

                                        @if ($action->scope === Action::ScopeLink)
                                            @if ($action->iconName())
                                                <x-icon-button :icon="$action->iconName()" :label="$action->label.' '.$label" :href="$action->urlFor($row)" />
                                            @else
                                                <x-link :href="$action->urlFor($row)">{{ $action->label }}</x-link>
                                            @endif
                                        @elseif ($action->iconName())
                                            <x-icon-button :icon="$action->iconName()" :label="$action->label.' '.$label" wire:click="runAction({{ Js::from($action->key) }}, {{ Js::from($key) }})" />
                                        @else
                                            <x-button size="sm" type="button" wire:click="runAction({{ Js::from($action->key) }}, {{ Js::from($key) }})">{{ $action->label }}</x-button>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                        @endif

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
                        <td colspan="{{ count($columns) + ($hasActionColumn ? 1 : 0) }}" class="data-grid-empty">{{ $emptyText }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
</div>
