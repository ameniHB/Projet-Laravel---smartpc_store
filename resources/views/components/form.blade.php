@props(['action', 'method' => 'POST'])
@php
    $verb = strtoupper($method);
@endphp
<form action="{{ $action }}" method="{{ $verb === 'GET' ? 'GET' : 'POST' }}" {{ $attributes }}>
    @if ($verb !== 'GET')
        @csrf
    @endif
    @unless (in_array($verb, ['GET', 'POST'], true))
        @method($verb)
    @endunless
    {{ $slot }}
</form>
