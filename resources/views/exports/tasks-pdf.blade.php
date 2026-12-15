@php
    $links = \App\Support\MentionLinks::index();
    $hex = function (?string $color): ?string {
        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : null;
    };
    $linked = function (string $text, int|array|null $projectId, int|array|null $topicId) use ($links): string {
        return str_replace(
            ' wire:navigate',
            '',
            (string) \App\Support\MentionLinks::format($text, $links, $projectId, $topicId),
        );
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tasks export</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181b; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        h2 { margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 2px solid #2563eb; font-size: 14px; }
        .meta, .count, .empty { color: #52525b; }
        .meta { margin: 0 0 8px; line-height: 1.45; }
        .count { margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; margin: 0 0 8px; }
        th, td { padding: 4px 6px; border-bottom: 1px solid #e4e4e7; vertical-align: top; text-align: left; }
        th { background: #f4f4f5; color: #52525b; font-size: 9px; letter-spacing: 0.03em; text-transform: uppercase; }
        .title { width: 34%; }
        .sub .title { padding-left: 18px; }
        .details { background: #fafafa; color: #3f3f46; }
        .details p { margin: 0 0 4px; }
        .details ul, .details ol { margin: 4px 0 4px 16px; padding: 0; }
        .details table { margin-top: 4px; }
        .details th, .details td { border: 1px solid #d4d4d8; }
        .late { color: #b91c1c; font-weight: 700; }
        .status { display: inline-block; padding: 1px 5px; }
        a { color: #0073ea; text-decoration: none; }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }} tasks</h1>
    <p class="meta">
        Timeframe: {{ $timeframe }}<br>
        @if ($search !== '')
            Search: {{ $search }}<br>
        @endif
        {{ $showFinished ? 'Finished tasks are included.' : 'Finished tasks stay hidden when their deadline has passed.' }}<br>
        {{ $expandSubtasks ? 'Sub-tasks are expanded.' : 'Sub-tasks are left out.' }}
        {{ $expandDetails ? 'Details are expanded.' : 'Details are left out.' }}<br>
        Generated {{ $generatedAt }}.
    </p>

    @foreach ($groups as $group)
        @php
            $roots = $group->roots;
            $subCount = $expandSubtasks ? $roots->sum(fn ($task) => $task->children->count()) : 0;
            $empty = ($group->finished_hidden ?? 0) > 0
                ? 'Finished tasks are hidden.'
                : (($group->period_empty ?? false) ? 'No tasks in this period.' : 'No tasks yet.');
        @endphp
        <h2 style="border-color: {{ $hex($group->color) ?? '#2563eb' }};">{{ $group->name }}</h2>
        <p class="count">{{ $roots->count() }} {{ $roots->count() === 1 ? 'task' : 'tasks' }}@if ($subCount > 0), {{ $subCount }} {{ $subCount === 1 ? 'sub-task' : 'sub-tasks' }}@endif</p>
        @if ($roots->isEmpty())
            <p class="empty">{{ $empty }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="title">Title</th>
                        <th>Status</th>
                        <th>Deadline</th>
                        <th>Project</th>
                        <th>Category</th>
                        <th>Topic</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roots as $task)
                        @foreach (($expandSubtasks ? collect([$task])->merge($task->children) : collect([$task])) as $row)
                            @php
                                $ink = $hex($row->status->textColor());
                                $background = $hex($row->status->backgroundColor());
                                $details = $expandDetails ? \App\Support\RichText::clean($row->details) : '';
                            @endphp
                            <tr @class(['sub' => $row->id !== $task->id])>
                                <td class="title">{!! $linked($row->title, $row->contextIds('projects', 'project_id'), $row->contextIds('topics', 'topic_id')) !!}</td>
                                <td>
                                    <span class="status" @if($ink && $background) style="color: {{ $ink }}; background: {{ $background }};" @endif>{{ $row->status->label() }}</span>
                                </td>
                                <td @class(['late' => $row->isOverdue()])>{{ $row->deadline_at?->format('Y-m-d') ?? '—' }}</td>
                                @foreach (['linkedProjects', 'linkedCategories', 'linkedTopics'] as $kind)
                                    <td>
                                        @forelse ($row->{$kind}() as $item)
                                            <span @if($hex($item->color)) style="color: {{ $hex($item->color) }}; font-weight: 700;" @endif>{{ $item->name }}</span>@if (! $loop->last), @endif
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>
                            @if ($details !== '')
                                <tr>
                                    <td class="details" colspan="6">{!! $details !!}</td>
                                </tr>
                            @endif
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    @if ($reports !== null)
        <h2 style="border-color: #a25ddc;">Reports</h2>
        <p class="count">{{ $reports->count() }} {{ $reports->count() === 1 ? 'report' : 'reports' }}</p>
        @if ($reports->isEmpty())
            <p class="empty">{{ $reportsEmpty }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="title">Title</th>
                        <th>When</th>
                        <th>Project</th>
                        <th>Category</th>
                        <th>Topic</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        @php
                            $details = $expandDetails ? \App\Support\RichText::clean(data_get($report->meta, 'details')) : '';
                        @endphp
                        <tr>
                            <td class="title">{!! $linked($report->body, $report->contextIds('projects', 'project_id'), $report->contextIds('topics', 'topic_id')) !!}</td>
                            <td>{{ $report->occurred_at->format('Y-m-d H:i') }}</td>
                            @foreach (['linkedProjects', 'linkedCategories', 'linkedTopics'] as $kind)
                                <td>
                                    @forelse ($report->{$kind}() as $item)
                                        <span @if($hex($item->color)) style="color: {{ $hex($item->color) }}; font-weight: 700;" @endif>{{ $item->name }}</span>@if (! $loop->last), @endif
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                        @if ($details !== '')
                            <tr>
                                <td class="details" colspan="5">{!! $details !!}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</body>
</html>
