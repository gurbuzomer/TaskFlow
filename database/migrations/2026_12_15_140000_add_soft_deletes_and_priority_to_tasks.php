<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('priority', 16)->default('normal')->after('title');
        });

        DB::table('tasks')->where('is_critical', true)->update(['priority' => 'critical']);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('is_critical');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->boolean('is_critical')->default(false)->after('title');
        });

        DB::table('tasks')->where('priority', 'critical')->update(['is_critical' => true]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('priority');
        });
    }
};
