@php
    $items = collect($items ?? []);
    $type = $type ?? 'category';
    $actions = $actions ?? false;
    $route = [
        'project' => 'projects.history',
        'category' => 'categories.history',
        'topic' => 'topics.history',
    ][$type];
@endphp
@foreach ($items as $item)
    @if ($actions)
        <a href="{{ route($route, $item) }}" data-tag="{{ $type }}" wire:navigate style="color: inherit; text-decoration: none;">@include('partials.color-tag', ['name' => $item->name, 'color' => $item->color])</a>
    @else
        <span data-tag="{{ $type }}">@include('partials.color-tag', ['name' => $item->name, 'color' => $item->color])</span>
    @endif
@endforeach
