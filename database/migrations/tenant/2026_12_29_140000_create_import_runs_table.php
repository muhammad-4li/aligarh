<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Files imported from Excel, with what each one added, so an import can be undone while its records are unused. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->comment('students, teachers, books…');
            $table->string('file_name')->nullable();
            $table->unsignedInteger('rows');
            $table->json('created')->comment('Table => ids added');
            $table->unsignedInteger('created_by');
            $table->timestamp('undone_at')->nullable();
            $table->unsignedInteger('undone_by')->nullable();
            $table->timestamps();

            $table->index(['type', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }
};
