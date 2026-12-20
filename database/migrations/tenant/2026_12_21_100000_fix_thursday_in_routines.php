<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The classic timetable saved Thursday as "Thrusday" (B32). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('routines')->where('day', 'Thrusday')->update(['day' => 'Thursday']);
    }

    public function down(): void
    {
        // Nothing to undo: "Thursday" is the right spelling for both screens.
    }
};
