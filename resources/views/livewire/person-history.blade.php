<div class="flex w-full flex-col gap-6">
    <div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 16px;">
            <a href="{{ route('flow') }}" wire:navigate class="task-row__link">Back to tasks</a>
            <a href="{{ route('taxonomy', ['tab' => 'people']) }}" wire:navigate class="task-row__link">Manage people</a>
        </div>
        <h2 class="task-group__title" style="--group-color: #a25ddc; margin-top: 12px;">{{ $person->readable() }}</h2>
        <p style="margin: 4px 0 0; color: #676879; font-size: 0.9rem;">{{ '@'.$person->name }} · tasks and reports that mention this person</p>
    </div>

    @include('partials.task-table', [
        'tasks' => $tasks,
        'reports' => $reports,
        'empty' => 'No tasks mention this person.',
        'reportsEmpty' => 'No reports mention this person.',
    ])
</div>
