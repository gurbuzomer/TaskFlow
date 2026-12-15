<?php

use App\Models\Activity;
use App\Models\Person;
use App\Models\Task;
use App\Support\PersonName;
use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name_key');
        });

        $this->pivot('person_task', 'task_id', 'tasks', 'person_id', 'people');
        $this->pivot('activity_person', 'activity_id', 'activities', 'person_id', 'people');

        $people = Person::query()->get(['id', 'name']);

        if ($people->isEmpty()) {
            return;
        }

        foreach (Task::query()->get(['id', 'title', 'details']) as $task) {
            $ids = $this->matchIds($people, $task->title."\n".RichText::plain((string) $task->details));

            foreach ($ids as $personId) {
                DB::table('person_task')->insertOrIgnore([
                    'task_id' => $task->id,
                    'person_id' => $personId,
                ]);
            }
        }

        foreach (Activity::query()->get(['id', 'body', 'meta']) as $activity) {
            $ids = $this->matchIds(
                $people,
                $activity->body."\n".RichText::plain((string) data_get($activity->meta, 'details')),
            );

            foreach ($ids as $personId) {
                DB::table('activity_person')->insertOrIgnore([
                    'activity_id' => $activity->id,
                    'person_id' => $personId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_person');
        Schema::dropIfExists('person_task');

        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }

    private function pivot(string $table, string $ownerColumn, string $ownerTable, string $tagColumn, string $tagTable): void
    {
        Schema::create($table, function (Blueprint $blueprint) use ($ownerColumn, $ownerTable, $tagColumn, $tagTable) {
            $blueprint->foreignId($ownerColumn)->constrained($ownerTable)->cascadeOnDelete();
            $blueprint->foreignId($tagColumn)->constrained($tagTable)->cascadeOnDelete();
            $blueprint->unique([$ownerColumn, $tagColumn]);
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Person>  $people
     * @return list<int>
     */
    private function matchIds($people, string $text): array
    {
        $ids = [];

        foreach ($people as $person) {
            if (PersonName::appearsIn($text, $person->name)) {
                $ids[] = (int) $person->id;
            }
        }

        return $ids;
    }
};
