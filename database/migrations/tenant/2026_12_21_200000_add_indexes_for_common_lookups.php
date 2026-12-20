<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7.3: the school tables had no indexes besides their ids, so every profile, attendance sheet,
 * invoice list and result card scanned whole tables, which grow every school day. These are plain
 * (non-unique) indexes; an index or column a school already has or lacks is skipped.
 */
return new class extends Migration
{
    private const INDEXES = [
        'students' => [['guardian_id'], ['class_id', 'section_id'], ['session_id'], ['active']],
        'invoice_master' => [['student_id', 'payment_month']],
        'invoice_details' => [['invoice_id']],
        'student_attendances' => [['student_id', 'date'], ['date']],
        'teacher_attendances' => [['teacher_id', 'date'], ['date']],
        'employee_attendances' => [['employee_id', 'date'], ['date']],
        'student_results' => [['exam_id', 'student_id'], ['exam_remark_id']],
        'exam_remarks' => [['exam_id', 'student_id']],
        'additional_fees' => [['student_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $columns) {
                if (! Schema::hasColumns($table, $columns) || Schema::hasIndex($table, $columns)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $this->name($table, $columns)));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                if (Schema::hasTable($table) && Schema::hasIndex($table, $this->name($table, $columns))) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($this->name($table, $columns)));
                }
            }
        }
    }

    private function name(string $table, array $columns): string
    {
        return 'idx_' . $table . '_' . implode('_', $columns);
    }
};
