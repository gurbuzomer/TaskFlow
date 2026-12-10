<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'projects', 'topics'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('color', 7)->default('#3f3f46');
            });
        }

        Schema::create('task_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('value', 32)->unique();
            $table->string('label', 40);
            $table->string('color', 7);
            $table->string('background_color', 7);
            $table->boolean('completes')->default(false);
            $table->boolean('cancels')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('task_statuses')->insert([
            ['value' => 'todo', 'label' => 'TO DO', 'color' => '#64748B', 'background_color' => '#F1F5F9', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'in_progress', 'label' => 'IN PROGRESS', 'color' => '#2563EB', 'background_color' => '#DBEAFE', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'blocked', 'label' => 'BLOCKED', 'color' => '#DC2626', 'background_color' => '#FEE2E2', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'in_review', 'label' => 'IN REVIEW', 'color' => '#D97706', 'background_color' => '#FEF3C7', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'done', 'label' => 'DONE', 'color' => '#16A34A', 'background_color' => '#DCFCE7', 'completes' => true, 'cancels' => false, 'is_active' => true, 'sort' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'cancelled', 'label' => 'CANCELLED', 'color' => '#94A3B8', 'background_color' => '#E2E8F0', 'completes' => false, 'cancels' => true, 'is_active' => true, 'sort' => 6, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('task_statuses');

        foreach (['categories', 'projects', 'topics'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('color');
            });
        }
    }
};
