{{-- One restaurant as a card in the dashboard grid's grid view (Dashboard\RestaurantsGrid::cardFormat()). Hidden columns are left out. --}}
<div class="data-grid-card-header">
    <x-restaurant-logo :restaurant="$row" size="lg" />
    @if ($row->isApproved())
        <x-link :href="route('restaurants.show', $row)" class="data-grid-cell-title">{{ $row->name }}</x-link>
    @else
        <span class="data-grid-cell-title">{{ $row->name }}</span>
    @endif
</div>

<dl class="data-grid-card-fields">
    @if ($shows('location'))
        <dt>Location</dt>
        <dd>{{ $row->city }}, {{ $row->state }}</dd>
    @endif

    @if ($shows('status'))
        <dt>Status</dt>
        <dd><x-restaurant-status :restaurant="$row" /></dd>
    @endif
</dl>
