@props(['manga'])
<span {{ $attributes->class(['badge', 'badge-' . $manga->status]) }}>{{ $manga->status_label }}</span>
