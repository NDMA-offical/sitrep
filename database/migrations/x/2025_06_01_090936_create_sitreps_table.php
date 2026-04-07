<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sitreps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->cascadeOnUpdate()->restrictOnDelete();
			$table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
			$table->integer('death_male');
			$table->integer('death_fmale');
			$table->integer('death_child');
			$table->integer('injure_male');
			$table->integer('injure_fmale');
			$table->integer('injure_child');
			$table->integer('houses_damage_partial');
			$table->integer('houses_damage_full');
			$table->integer('livestock_perished_damage');
			$table->string('road_damage');
			$table->string('bridge_damage');
			$table->string('flood_relief_activity');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sitreps');
    }
};
