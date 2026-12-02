{{-- The checkbox belongs to the Approval form on the page (form="restaurant-approval-form"). --}}
<div class="data-grid-cell-row">
    <x-checkbox name="restaurants[]" :value="$row->id" :label="'Select '.$row->name" hide-label :checked="false" form="restaurant-approval-form" />
    <x-icon-button icon="pencil" :label="'Edit '.$row->name" :href="route('admin.restaurants.edit', $row)" />
</div>
