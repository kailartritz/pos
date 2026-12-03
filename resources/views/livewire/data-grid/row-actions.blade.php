@use('App\Livewire\DataGrid\Action')
@use('Illuminate\Support\Js')

{{-- A row's checkbox and actions, in a table row or on a card. Uses $row, $key, $label, $gridId, $hasBulkActions and $rowActions. --}}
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
