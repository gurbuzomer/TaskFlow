@php
    $actions = $actions ?? false;
    $slots = [
        'project' => $record->project ? [
            'name' => $record->project->name,
            'color' => $record->project->color,
            'url' => $actions ? route('projects.history', $record->project) : null,
        ] : null,
        'category' => $record->category ? [
            'name' => $record->category->name,
            'color' => $record->category->color,
            'url' => $actions ? route('categories.history', $record->category) : null,
        ] : null,
        'topic' => $record->topic ? [
            'name' => $record->topic->name,
            'color' => $record->topic->color,
            'url' => $actions ? route('topics.history', $record->topic) : null,
        ] : null,
    ];
    $hasTags = $record->project || $record->category || $record->topic;
@endphp
<div class="task-row__cell {{ $hasTags ? 'task-row__tags' : 'task-row__cell--blank' }}" role="cell">
    @if ($hasTags)
        @foreach ($slots as $type => $item)
            @continue(! $item)
            @if ($item['url'])
                <a href="{{ $item['url'] }}" data-tag="{{ $type }}" wire:navigate style="color: inherit; text-decoration: none;">@include('partials.color-tag', ['name' => $item['name'], 'color' => $item['color']])</a>
            @else
                <span data-tag="{{ $type }}">@include('partials.color-tag', ['name' => $item['name'], 'color' => $item['color']])</span>
            @endif
        @endforeach
    @else
        —
    @endif
</div>
