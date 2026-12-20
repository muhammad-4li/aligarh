<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settings a school changes from the screens (for now: the default fee scenario).
 * They used to be written into config/feeses.php, one file shared by every school.
 * Each school starts with the values that file holds on the server today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
        });

        DB::table('tenant_settings')->insert([
            'key' => 'feeses',
            'value' => json_encode(config('feeses', [])),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
