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
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('school_class_id')->nullable()->change();
            $table->index(['user_id', 'due_at'], 'tasks_personal_due_index');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->index(['user_id', 'starts_at'], 'activities_personal_start_index');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('subject_name', 100)->nullable()->after('subject_id');
            $table->unsignedBigInteger('school_class_id')->nullable()->change();
            $table->unsignedBigInteger('subject_id')->nullable()->change();
            $table->unique(['user_id', 'day_of_week', 'start_time'], 'schedules_personal_unique');
            $table->index(['user_id', 'day_of_week'], 'schedules_personal_day_index');
        });
    }

    public function down(): void
    {
        DB::table('tasks')->whereNotNull('user_id')->delete();
        DB::table('activities')->whereNotNull('user_id')->delete();
        DB::table('schedules')->whereNotNull('user_id')->delete();

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropUnique('schedules_personal_unique');
            $table->dropIndex('schedules_personal_day_index');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('subject_name');
            $table->unsignedBigInteger('school_class_id')->nullable(false)->change();
            $table->unsignedBigInteger('subject_id')->nullable(false)->change();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropIndex('activities_personal_start_index');
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_personal_due_index');
            $table->dropConstrainedForeignId('user_id');
            $table->unsignedBigInteger('school_class_id')->nullable(false)->change();
        });
    }
};
