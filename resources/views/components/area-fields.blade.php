@props(['area' => null])

{{--
    The area form fields, shared by the Add an area page and an area's own page. The hidden 0 sends
    "off" when the box is unchecked, so a failed save keeps the box as the user left it.
--}}
<x-form-section title="Area">
    <x-field name="name" label="Name" :value="$area?->name" required autofocus maxlength="255" placeholder="Patio" />

    <input type="hidden" name="is_active" value="0">
    <x-checkbox
        name="is_active"
        label="Active"
        :checked="(bool) old('is_active', $area?->is_active ?? true)"
    />
    <p class="text-xs text-muted">Turn an area off to hide it for now, like a patio closed for winter.</p>
</x-form-section>
