@props(['areas', 'types', 'location' => null])

{{--
    The location form fields, shared by the Add a location page and a location's own page. "areas" is the
    restaurant's areas and "types" the location types to pick from (both id => name). Seats starts empty so nobody saves a guessed number. The hidden 0 sends
    "off" when the box is unchecked, so a failed save keeps the box as the user left it.
--}}
<x-form-section title="Location">
    <x-field name="name" label="Name" :value="$location?->name" required autofocus maxlength="255" placeholder="12" hint="What staff call it, like 12, Bar 3 or P1." />

    <x-field name="area_id" label="Area" :value="$location?->area_id" :options="$areas" placeholder-option="Select an area" required />

    <x-field name="location_type_id" label="Type" :value="$location?->location_type_id" :options="$types" placeholder-option="Select a type" required />

    <x-field name="seats" label="Seats" type="number" :value="$location?->seats" required min="1" :max="\App\Http\Requests\StoreLocationRequest::MaxSeats" inputmode="numeric" />

    <input type="hidden" name="is_active" value="0">
    <x-checkbox
        name="is_active"
        label="Active"
        :checked="(bool) old('is_active', $location?->is_active ?? true)"
    />
    <p class="text-xs text-muted">Turn a location off to hide it for now, like a patio table in winter.</p>
</x-form-section>
