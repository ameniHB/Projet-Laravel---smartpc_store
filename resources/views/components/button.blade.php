@props(['type' => 'submit', 'variant' => 'primary', 'block' => false])
<button type="{{ $type }}"
    {{ $attributes->class(['btn', "btn-$variant", 'rounded-pill', 'w-100' => $block]) }}>
    {{ $slot }}
</button>
