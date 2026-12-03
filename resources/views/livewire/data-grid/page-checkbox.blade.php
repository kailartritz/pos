@use('Illuminate\Support\Js')

{{-- Checks or unchecks every row on this page, keeping rows checked on other pages. Uses $gridId and $pageKeys; pass $hideLabel. --}}
<span wire:key="page-{{ md5(implode(',', $pageKeys)) }}" x-data="{ pageKeys: {{ Js::from($pageKeys) }} }">
    <x-checkbox
        :name="$gridId.'-page'"
        label="Select All"
        :hide-label="$hideLabel"
        :checked="false"
        :disabled="$pageKeys === []"
        x-bind:checked="pageKeys.length > 0 && pageKeys.every(key => $wire.selected.includes(key))"
        x-on:change="$wire.selected = $event.target.checked ? [...new Set([...$wire.selected, ...pageKeys])] : $wire.selected.filter(key => ! pageKeys.includes(key))"
    />
</span>
