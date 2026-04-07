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
        Schema::create('agricultures', function (Blueprint $table) {
            $table->id();
            $table->string('image_one')->nullable();
			$table->longText('description_one')->nullable();
			$table->string('image_two')->nullable();
			$table->longText('description_two')->nullable();
			$table->date('last_updated_at')->nullable()->default('2025-08-29');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agricultures');
    }
};
