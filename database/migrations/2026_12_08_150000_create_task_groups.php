<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $this->upMysql();

            return;
        }

        $this->upFresh();
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_group_id');
            $table->dropColumn('position');
        });

        Schema::dropIfExists('task_groups');
    }

    private function upFresh(): void
    {
        Schema::create('task_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 7)->default('#579bfc');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        $groupId = $this->defaultGroupId();

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('task_group_id')->nullable()->constrained('task_groups')->nullOnDelete();
            $table->unsignedInteger('position')->default(0);
        });

        $this->placeRootTasks($groupId);
    }

    private function upMysql(): void
    {
        if (! Schema::hasTable('task_groups')) {
            Schema::create('task_groups', function (Blueprint $table) {
                $table->engine('InnoDB');
                $table->id();
                $table->string('name')->unique();
                $table->string('color', 7)->default('#579bfc');
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();
            });
        } else {
            DB::statement('ALTER TABLE task_groups ENGINE=InnoDB');
        }

        $groupId = $this->defaultGroupId();

        if (! Schema::hasColumn('tasks', 'task_group_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->unsignedBigInteger('task_group_id')->nullable();
            });
        }

        if (! Schema::hasColumn('tasks', 'position')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->unsignedInteger('position')->default(0);
            });
        }

        DB::statement('ALTER TABLE tasks MODIFY task_group_id BIGINT UNSIGNED NULL');

        $foreignKey = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND CONSTRAINT_NAME = 'tasks_task_group_id_foreign' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );

        if ($foreignKey === null) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->foreign('task_group_id')->references('id')->on('task_groups')->nullOnDelete();
            });
        }

        $this->placeRootTasks($groupId);
    }

    private function defaultGroupId(): int
    {
        $id = DB::table('task_groups')->where('name', 'Tasks')->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $now = now();

        return (int) DB::table('task_groups')->insertGetId([
            'name' => 'Tasks',
            'color' => '#579bfc',
            'position' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function placeRootTasks(int $groupId): void
    {
        $ids = DB::table('tasks')
            ->whereNull('parent_id')
            ->whereNull('task_group_id')
            ->orderByRaw("case when status in ('done', 'cancelled') then 1 else 0 end")
            ->orderByRaw('case when deadline_at is null then 1 else 0 end')
            ->orderBy('deadline_at')
            ->orderByDesc('updated_at')
            ->pluck('id');

        $position = (int) DB::table('tasks')->whereNull('parent_id')->max('position');

        foreach ($ids as $id) {
            $position++;
            DB::table('tasks')->where('id', $id)->update([
                'task_group_id' => $groupId,
                'position' => $position,
            ]);
        }
    }
};
