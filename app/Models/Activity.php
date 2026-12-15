<?php

namespace App\Models;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Models\Concerns\HasAssignedPeople;
use App\Models\Concerns\HasContextTags;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasAssignedPeople;
    use HasContextTags;

    /**
     * @return list<string>
     */
    public static function contextRelations(): array
    {
        return ['category', 'project', 'topic', 'categories', 'projects', 'topics', 'people'];
    }

    protected $fillable = [
        'body',
        'kind',
        'occurred_at',
        'category_id',
        'project_id',
        'topic_id',
        'task_id',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'kind' => ActivityKind::class,
            'occurred_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function logTitle(): string
    {
        if ($this->kind !== ActivityKind::Movement && $this->task) {
            return $this->task->title;
        }

        return $this->body;
    }

    public function logDetail(bool $withNote = true): string
    {
        $parts = [];

        if ($this->kind === ActivityKind::Movement && $this->task) {
            $parts[] = $this->task->title;
        }

        $changes = $this->describedChanges();

        foreach ($changes as $part) {
            $parts[] = $part;
        }

        if ($withNote && ($note = $this->noteHtml()) !== null) {
            $plain = RichText::plain($note);

            if ($plain !== '') {
                $parts[] = $plain;
            }
        }

        $context = $this->contextLabel();

        if ($context !== '') {
            $parts[] = $context;
        }

        return implode(' · ', $parts);
    }

    public function noteHtml(): ?string
    {
        $meta = data_get($this->meta, 'details');

        if (is_string($meta)) {
            $clean = RichText::clean($meta);

            if ($clean !== '') {
                return $clean;
            }
        }

        $body = (string) $this->body;
        $generated = implode(' · ', $this->describedChanges());

        if (! $this->showsNote($body, $generated)) {
            return null;
        }

        $clean = RichText::clean($body);

        return $clean === '' ? null : $clean;
    }

    /**
     * @return list<string>
     */
    private function describedChanges(): array
    {
        $changes = $this->meta['changes'] ?? [];

        if (! is_array($changes)) {
            return [];
        }

        $parts = [];

        if (isset($changes['status']['from'], $changes['status']['to'])) {
            $from = TaskStatus::tryFrom((string) $changes['status']['from']);
            $to = TaskStatus::tryFrom((string) $changes['status']['to']);

            if ($from && $to) {
                $parts[] = $from->label().' → '.$to->label();
            }
        }

        if (isset($changes['title']['to'])) {
            $parts[] = 'Title: '.$changes['title']['to'];
        }

        foreach (['category' => 'Category', 'project' => 'Project', 'topic' => 'Topic'] as $key => $label) {
            if (! isset($changes[$key])) {
                continue;
            }

            $from = $changes[$key]['from'] ?: '—';
            $to = $changes[$key]['to'] ?: '—';
            $parts[] = "{$label}: {$from} → {$to}";
        }

        if (isset($changes['deadline_at'])) {
            $parts[] = $changes['deadline_at']['to']
                ? 'Deadline: '.$changes['deadline_at']['to']
                : 'Deadline removed';
        }

        if (isset($changes['details'])) {
            $parts[] = ! empty($changes['details']['to']) ? 'Details updated' : 'Details removed';
        }

        return $parts;
    }

    private function showsNote(string $note, string $generated): bool
    {
        $plain = RichText::plain($note);

        if ($this->kind !== ActivityKind::TaskUpdated || $plain === '' || $plain === $generated) {
            return false;
        }

        if ($this->task && $plain === $this->task->title) {
            return false;
        }

        return ! str_starts_with($plain, 'Status:')
            && ! str_starts_with($plain, 'Title updated:')
            && ! str_starts_with($plain, 'Deadline');
    }
}
