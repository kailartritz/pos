@use('App\Livewire\DataGrid\DataGrid')
@use('Illuminate\Support\Js')

{{--
    The Show menu, left of Columns: how many rows a page shows. Its button names the current pick.
    Picking a size closes it: Livewire redraws the menu closed.
--}}
<x-dropdown :label="$rowsPerPage === null ? 'Show all rows' : 'Show '.$rowsPerPage" align="left" button class="data-grid-show" wire:key="show-menu">
    @foreach ([...DataGrid::PerPageOptions, DataGrid::PerPageAll] as $option)
        @php $isPicked = $option === ($rowsPerPage ?? DataGrid::PerPageAll); @endphp

        <x-dropdown-item type="button" :active="$isPicked" wire:click="$set('perPage', {{ Js::from((string) $option) }})">{{ $option === DataGrid::PerPageAll ? 'All rows' : $option }}</x-dropdown-item>
    @endforeach
</x-dropdown>
