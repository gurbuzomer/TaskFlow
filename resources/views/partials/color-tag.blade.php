@php
    [$ink, $wash] = \App\Support\TagColor::pair($color ?? null, $name);
@endphp
<span class="color-tag" title="{{ $name }}" style="color: {{ $ink }}; background: {{ $wash }}; border-color: color-mix(in srgb, {{ $ink }} 30%, transparent);">{{ $name }}</span>
