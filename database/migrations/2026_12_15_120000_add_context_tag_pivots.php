<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->pivot('category_task', 'task_id', 'tasks', 'category_id', 'categories');
        $this->pivot('project_task', 'task_id', 'tasks', 'project_id', 'projects');
        $this->pivot('topic_task', 'task_id', 'tasks', 'topic_id', 'topics');
        $this->pivot('activity_category', 'activity_id', 'activities', 'category_id', 'categories');
        $this->pivot('activity_project', 'activity_id', 'activities', 'project_id', 'projects');
        $this->pivot('activity_topic', 'activity_id', 'activities', 'topic_id', 'topics');

        $this->copy('tasks', 'id', 'category_id', 'category_task', 'task_id', 'category_id');
        $this->copy('tasks', 'id', 'project_id', 'project_task', 'task_id', 'project_id');
        $this->copy('tasks', 'id', 'topic_id', 'topic_task', 'task_id', 'topic_id');
        $this->copy('activities', 'id', 'category_id', 'activity_category', 'activity_id', 'category_id');
        $this->copy('activities', 'id', 'project_id', 'activity_project', 'activity_id', 'project_id');
        $this->copy('activities', 'id', 'topic_id', 'activity_topic', 'activity_id', 'topic_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_topic');
        Schema::dropIfExists('activity_project');
        Schema::dropIfExists('activity_category');
        Schema::dropIfExists('topic_task');
        Schema::dropIfExists('project_task');
        Schema::dropIfExists('category_task');
    }

    private function pivot(string $table, string $ownerColumn, string $ownerTable, string $tagColumn, string $tagTable): void
    {
        Schema::create($table, function (Blueprint $blueprint) use ($ownerColumn, $ownerTable, $tagColumn, $tagTable) {
            $blueprint->foreignId($ownerColumn)->constrained($ownerTable)->cascadeOnDelete();
            $blueprint->foreignId($tagColumn)->constrained($tagTable)->cascadeOnDelete();
            $blueprint->unique([$ownerColumn, $tagColumn]);
        });
    }

    private function copy(string $from, string $ownerKey, string $tagKey, string $into, string $ownerColumn, string $tagColumn): void
    {
        DB::table($into)->insertUsing(
            [$ownerColumn, $tagColumn],
            DB::table($from)->whereNotNull($tagKey)->select($ownerKey, $tagKey),
        );
    }
};
