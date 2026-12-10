<div class="flex w-full flex-col gap-6">
    <div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 16px;">
            <a href="{{ route('flow') }}" wire:navigate class="task-row__link">Back to tasks</a>
            <a href="{{ $manageUrl }}" wire:navigate class="task-row__link">{{ $manageLabel }}</a>
        </div>
        <h2 class="task-group__title" style="--group-color: {{ $accent }}; margin-top: 12px;">{{ $heading }}</h2>
        <p style="margin: 4px 0 0; color: #676879; font-size: 0.9rem;">
            {{ $kicker }}{{ $context ? ' · '.$context : '' }} · linked records, plus tasks and reports that mention this name
        </p>
    </div>

    @include('partials.task-table', [
        'tasks' => $tasks,
        'reports' => $reports,
        'empty' => 'No tasks for this record.',
        'reportsEmpty' => 'No reports for this record.',
    ])
</div>
