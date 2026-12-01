@props(['restaurant'])

<x-badge :tone="$restaurant->isApproved() ? 'success' : 'warning'" {{ $attributes }}>{{ $restaurant->statusLabel() }}</x-badge>
