{{-- Approved restaurants link to their page; pending ones can't be opened yet. --}}
<div class="data-grid-cell-row">
    <x-restaurant-logo :restaurant="$row" />
    @if ($row->isApproved())
        <x-link :href="route('restaurants.show', $row)" class="data-grid-cell-title">{{ $row->name }}</x-link>
    @else
        <span class="data-grid-cell-title">{{ $row->name }}</span>
    @endif
</div>
