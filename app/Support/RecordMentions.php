<?php

namespace App\Support;

use App\Enums\ActivityKind;
use App\Models\Activity;
use App\Models\Task;
use Illuminate\Support\Collection;

class RecordMentions
{
    /**
     * @return array{tasks: Collection<int, Task>, reports: Collection<int, Activity>}
     */
    public static function forLink(string $column, int $id, string $name): array
    {
        if (! in_array($column, ['category_id', 'project_id', 'topic_id'], true)) {
            throw new \InvalidArgumentException('The link column is not valid.');
        }

        $notedTaskIds = Activity::query()
            ->where('kind', ActivityKind::TaskUpdated)
            ->whereNotNull('task_id')
            ->get(['task_id', 'body'])
            ->filter(fn (Activity $activity) => MentionText::appearsIn(self::readable($activity), $name))
            ->pluck('task_id');

        $tasks = Task::query()
            ->with(['category', 'project', 'topic'])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(function (Task $task) use ($column, $id, $name, $notedTaskIds) {
                return (int) $task->{$column} === $id
                    || MentionText::appearsIn(self::readable($task), $name)
                    || $notedTaskIds->contains($task->id);
            })
            ->values();

        $reports = Activity::query()
            ->with(['category', 'project', 'topic'])
            ->where('kind', ActivityKind::Movement)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->filter(function (Activity $activity) use ($column, $id, $name) {
                return (int) $activity->{$column} === $id
                    || MentionText::appearsIn(self::readable($activity), $name);
            })
            ->values();

        return [
            'tasks' => $tasks,
            'reports' => $reports,
        ];
    }

    private static function readable(Activity|Task $record): string
    {
        if ($record instanceof Task) {
            return $record->title."\n".RichText::plain((string) $record->details);
        }

        return $record->body."\n".RichText::plain((string) data_get($record->meta, 'details'));
    }
}
