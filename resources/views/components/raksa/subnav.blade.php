{{-- Dua halaman dalam satu menu utama. --}}
@props(['label', 'items'])
<nav class="subnav" aria-label="{{ $label }}">
    @foreach ($items as $name => $title)<a href="{{ route($name) }}" @if (request()->routeIs($name, "$name.*")) aria-current="page" @endif>{{ $title }}</a>@endforeach
</nav>
