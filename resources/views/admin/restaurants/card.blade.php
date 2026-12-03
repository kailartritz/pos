{{-- One restaurant as a card in the admin grid's grid view (RestaurantsGrid::cardFormat()). Hidden columns are left out. --}}
<div class="data-grid-card-header">
    <x-restaurant-logo :restaurant="$row" size="lg" />
    <span class="data-grid-cell-title">{{ $row->name }}</span>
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

    @if ($shows('created_by'))
        <dt>Created by</dt>
        <dd>{{ $row->createdBy->full_name }}</dd>
    @endif
</dl>
