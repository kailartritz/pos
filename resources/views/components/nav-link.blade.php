{{-- A link in the main navigation bar: it darkens and underlines on hover. It doesn't mark the page you are on. --}}
<a {{ $attributes->class('py-1 text-sm font-medium text-muted underline-offset-4 transition hover:text-ink hover:underline') }}>{{ $slot }}</a>
