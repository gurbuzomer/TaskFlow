@props(['label', 'color', 'background'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold']) }} style="color: {{ $color }}; background: {{ $background }};">{{ $label }}</span>
