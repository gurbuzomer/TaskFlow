@php
    $actions = $actions ?? false;
    $groups = [
        'project' => $record->linkedProjects(),
        'category' => $record->linkedCategories(),
        'topic' => $record->linkedTopics(),
    ];
    $hasTags = collect($groups)->contains(fn ($items) => $items->isNotEmpty());
@endphp
<div class="task-row__cell {{ $hasTags ? 'task-row__tags' : 'task-row__cell--blank' }}" role="cell">
    @if ($hasTags)
        @foreach ($groups as $type => $items)
            @continue($items->isEmpty())
            @include('partials.tag-pills', ['items' => $items, 'type' => $type, 'actions' => $actions])
        @endforeach
    @else
        —
    @endif
</div>
