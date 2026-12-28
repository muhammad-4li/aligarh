<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The head's ratings (1 to 5) of a teacher or employee: at most one a day for each person. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_appraisals', function (Blueprint $table) {
            $table->id();
            $table->string('person_type', 20)->comment('teacher or employee');
            $table->unsignedInteger('person_id');
            $table->unsignedInteger('academic_session_id');
            $table->date('date');
            $table->json('ratings')->comment('Point => 1 to 5; the points differ by person_type');
            $table->string('comment', 1000)->nullable();
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['person_type', 'person_id', 'date']);
            $table->index(['academic_session_id', 'person_type', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_appraisals');
    }
};
