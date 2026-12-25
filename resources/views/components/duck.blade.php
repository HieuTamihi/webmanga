@props(['name' => 'vui'])
<img src="{{ asset("stickers/{$name}.svg") }}" alt="" width="120" height="124" {{ $attributes->merge(['class' => 'duck']) }}>
