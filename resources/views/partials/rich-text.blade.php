@php
    $clean = \App\Support\RichText::clean($html ?? '');
@endphp
@if ($clean !== '')
    <div class="rich-text">{!! $clean !!}</div>
@endif
