@use('App\Livewire\DataGrid\Action')
@use('App\Livewire\DataGrid\ActionField')
@use('App\Livewire\DataGrid\DataGrid')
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
    // While reordering, the action column holds the drag handles instead.
    $showsActionColumn = $hasActionColumn || $reordering;
    $hasHideableColumns = collect($allColumns)->contains(fn ($column) => $column->isHideable());
    // In the grid view the sort buttons live in the Columns popup, so it is offered whenever there is something to hide or sort.
    $sortsInColumnsPopup = $currentLayout === DataGrid::LayoutGrid && ! $reordering && collect($allColumns)->contains(fn ($column) => $column->isSortable());
    $hasColumnsPopup = $hasHideableColumns || $sortsInColumnsPopup;
    // Toolbar links, Search, Columns, Reorder and the bulk actions, in toolbar order: each opens a page ("href"), runs a method ("click") or opens a popup ("modal").
    $toolbarButtons = [];
    foreach ($toolbarLinks as $action) {
        $toolbarButtons[] = ['label' => $action->label, 'href' => $action->urlFor(), 'click' => null, 'modal' => null];
    }
    if ($filters !== []) {
        if ($hasActiveFilters) {
            $toolbarButtons[] = ['label' => 'Clear filter', 'click' => 'clearFilters', 'modal' => null];
        }
        $toolbarButtons[] = ['label' => 'Search', 'click' => null, 'modal' => $searchModalId];
    }
    if ($hasColumnsPopup) {
        $toolbarButtons[] = ['label' => 'Columns', 'click' => null, 'modal' => $columnsModalId];
    }
    if ($canReorder) {
        $toolbarButtons[] = ['label' => 'Reorder', 'click' => 'startReorder', 'modal' => null];
    }
    foreach ($bulkActions as $action) {
        $toolbarButtons[] = ['label' => $action->label, 'click' => 'runAction('.Js::from($action->key).')', 'modal' => null];
    }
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
        {{--
            Toolbar links, Search, Columns, Reorder and the grid's bulk actions share one row of identical buttons. Bulk actions run on the checked rows.
            While reordering, Save order and Cancel are the only buttons. Both rows sit on the right.
        --}}
        @if ($reordering)
            <div class="data-grid-toolbar-actions">
                <x-button size="sm" type="button" wire:click="saveOrder">Save order</x-button>
                <x-button size="sm" type="button" variant="secondary" wire:click="cancelReorder">Cancel</x-button>
            </div>
        @elseif ($toolbarButtons !== [])
            {{-- One row only: buttons that don't fit move, in order, into "More" (resources/js/app.js). The menu holds a hidden copy of each button. --}}
            <div class="data-grid-toolbar-actions" data-overflow>
                <div class="data-grid-toolbar-list" data-overflow-list>
                    @foreach ($toolbarButtons as $button)
                        <x-button size="sm" type="button" :href="$button['href'] ?? null" :wire:click="$button['click']" :data-modal-open="$button['modal']">{{ $button['label'] }}</x-button>
                    @endforeach
                </div>

                <details class="data-grid-more" data-overflow-more data-dropdown hidden>
                    <x-button size="sm" as="summary">More <span aria-hidden="true">▾</span></x-button>
                    <div class="more-menu" data-overflow-menu>
                        @foreach ($toolbarButtons as $button)
                            @if ($button['href'] ?? null)
                                <a href="{{ $button['href'] }}" class="more-menu-item" hidden>{{ $button['label'] }}</a>
                            @else
                                <button type="button" class="more-menu-item" @if ($button['click']) wire:click="{{ $button['click'] }}" @endif @if ($button['modal']) data-modal-open="{{ $button['modal'] }}" @endif hidden>{{ $button['label'] }}</button>
                            @endif
                        @endforeach
                    </div>
                </details>
            </div>
        @endif

        {{-- The grid/list switch (when the grid has cards), then, like the Class of X tables: the row count, a drop-down to jump to any page, and a box to type how many rows a page shows. --}}
        @if ($rows->total() > 0 || count($layouts) > 1 || $reordering)
            <div class="data-grid-paging">
                @if (count($layouts) > 1)
                    <div class="data-grid-layout-toggle" role="group" aria-label="View">
                        @foreach ($layouts as $layoutOption)
                            <button
                                type="button"
                                @class(['data-grid-layout-option', 'data-grid-layout-option-active' => $layoutOption === $currentLayout])
                                aria-pressed="{{ $layoutOption === $currentLayout ? 'true' : 'false' }}"
                                wire:click="showLayout({{ Js::from($layoutOption) }})"
                            >{{ ucfirst($layoutOption) }}</button>
                        @endforeach
                    </div>
                @endif

                @if ($reordering)
                    <span class="data-grid-summary">Drag the rows into place, then click Save order.</span>
                @elseif ($rows->total() > 0 && $showsAllRows)
                    {{-- Every row is on this one page: no page picker or rows-per-page box. --}}
                    <span class="data-grid-summary">{{ $rows->total() }} {{ Str::plural('row', $rows->total()) }}</span>
                @elseif ($rows->total() > 0)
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
                @endif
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

    {{--
        Each checkbox shows or hides a column while the page is open. In the grid view, cards have no headers to click,
        so each sortable column's sort button sits here too. wire:ignore.self keeps the popup open while Livewire updates it.
    --}}
    @if ($hasColumnsPopup)
        <x-modal :id="$columnsModalId" title="Columns" wire:ignore.self>
            <div class="data-grid-form">
                @if ($sortsInColumnsPopup)
                    <p class="data-grid-hint">Check the columns to show. Click a column's arrows to sort the cards by it; the number is its place in the sort order.</p>
                @endif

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

                            @if ($sortsInColumnsPopup && $column->isSortable())
                                @include('livewire.data-grid.sort-button', ['showLabel' => false])
                            @endif
                        </div>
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

    @if ($currentLayout === DataGrid::LayoutGrid)
        {{-- Grid view: each row is a card drawn by the grid's cardFormat() view. Cards have no header row, so Select All sits above them (sorting is in the Columns popup). --}}
        @if (! $reordering && $hasBulkActions)
            <div class="data-grid-card-bar">
                @include('livewire.data-grid.page-checkbox', ['hideLabel' => false])
            </div>
        @endif

        @if ($rows->isEmpty())
            <x-card>
                <p class="data-grid-empty">{{ $emptyText }}</p>
            </x-card>
        @else
            <div class="data-grid-cards" wire:key="cards-{{ $reordering ? 'reorder' : 'view' }}" @if ($reordering) wire:sort="moveRow" @endif>
                @foreach ($rows as $row)
                    @php
                        $key = $rowKey($row);
                        $label = $rowLabel($row);
                    @endphp

                    <div class="data-grid-card" wire:key="card-{{ $key }}" @if ($reordering) wire:sort:item="{{ $key }}" @endif>
                        @if ($reordering)
                            @include('livewire.data-grid.drag-handle')
                        @elseif ($hasActionColumn)
                            @include('livewire.data-grid.row-actions')
                        @endif

                        @include($cardFormat, ['row' => $row, 'columns' => $columns, 'shows' => $shows])
                    </div>
                @endforeach
            </div>
        @endif
    @else
        <x-card :padded="false" class="data-grid-frame">
            <table class="data-grid-table">
                <thead>
                    <tr>
                        @if ($showsActionColumn)
                            <th scope="col" class="data-grid-action-column">
                                @if ($reordering)
                                    <span class="sr-only">Reorder</span>
                                @elseif ($hasBulkActions)
                                    @include('livewire.data-grid.page-checkbox', ['hideLabel' => true])
                                @else
                                    <span class="sr-only">Actions</span>
                                @endif
                            </th>
                        @endif

                        @foreach ($columns as $column)
                            @php $sortPosition = array_key_exists($column->key, $sortPositions) ? $sortPositions[$column->key] + 1 : null; @endphp

                            <th scope="col" @if ($sortPosition === 1) aria-sort="{{ ($sorts[$column->key] ?? null) === 'desc' ? 'descending' : 'ascending' }}" @endif @class(['data-grid-sorted' => $sortPosition !== null])>
                                @if ($column->isSortable() && ! $reordering)
                                    @include('livewire.data-grid.sort-button')
                                @else
                                    {{ $column->label }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody wire:key="rows-{{ $reordering ? 'reorder' : 'view' }}" @if ($reordering) wire:sort="moveRow" @endif>
                    @forelse ($rows as $row)
                        @php
                            $key = $rowKey($row);
                            $label = $rowLabel($row);
                        @endphp

                        <tr wire:key="row-{{ $key }}" @if ($reordering) wire:sort:item="{{ $key }}" @endif>
                            @if ($showsActionColumn)
                                <td class="data-grid-action-column">
                                    @include($reordering ? 'livewire.data-grid.drag-handle' : 'livewire.data-grid.row-actions')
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
                            <td colspan="{{ count($columns) + ($showsActionColumn ? 1 : 0) }}" class="data-grid-empty">{{ $emptyText }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    @endif
</div>
