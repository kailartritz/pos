{{-- The grip people drag a row or card by in reorder mode (wire:sort). Uses $label. --}}
<button type="button" class="data-grid-drag-handle" wire:sort:handle title="Drag to reorder" aria-label="Drag to reorder {{ $label }}">
    <span aria-hidden="true">⠿</span>
</button>
