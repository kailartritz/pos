@props(['href', 'active' => false])

{{-- One tab in an x-tabs row. "active" marks the page you are on. --}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class('tab') }}>{{ $slot }}</a>
