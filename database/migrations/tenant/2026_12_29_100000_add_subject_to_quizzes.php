<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance reports: a quiz says which subject it is in, so weak subjects can be found from quizzes too.
 * Quizzes saved before this (and from the classic screen) have none. Also indexes the lookups the reports
 * make for a whole class; an index a school already has is skipped.
 */
return new class extends Migration
{
    private const INDEXES = [
        'quizzes' => [['academic_session_id', 'class_id']],
        'quiz_result' => [['student_id'], ['quiz_id']],
        'academic_session_history' => [['academic_session_id', 'class_id']],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('quizzes', 'subject_id')) {
            Schema::table('quizzes', fn (Blueprint $table) => $table->unsignedInteger('subject_id')->nullable()->after('section_id'));
        }
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                if (! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $this->name($table, $columns)));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                if (Schema::hasIndex($table, $this->name($table, $columns))) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($this->name($table, $columns)));
                }
            }
        }
        Schema::table('quizzes', fn (Blueprint $table) => $table->dropColumn('subject_id'));
    }

    private function name(string $table, array $columns): string
    {
        return 'idx_' . $table . '_' . implode('_', $columns);
    }
};
