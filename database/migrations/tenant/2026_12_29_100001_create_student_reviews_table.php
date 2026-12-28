<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A teacher's monthly ratings (1 to 5) of a student: one row per student per month. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('academic_session_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id')->nullable();
            $table->date('month')->comment('First day of the month');
            $table->unsignedTinyInteger('participation');
            $table->unsignedTinyInteger('homework');
            $table->unsignedTinyInteger('behaviour');
            $table->unsignedTinyInteger('effort');
            $table->unsignedTinyInteger('punctuality');
            $table->string('comment', 500)->nullable();
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'month']);
            $table->index(['academic_session_id', 'class_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_reviews');
    }
};
