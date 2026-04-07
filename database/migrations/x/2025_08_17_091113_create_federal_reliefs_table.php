<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('federal_reliefs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sitrep_id')->index();    // Link to sitreps table
            $table->unsignedBigInteger('province_id')->index();  // Link to provinces table
            $table->json('flood_reliefs')->nullable();           // JSON data for activities
            $table->text('flood_relief_remarks')->nullable();
            $table->date('date');
            $table->timestamps();

            $table->foreign('sitrep_id')->references('id')->on('sitreps')->onDelete('cascade');
            $table->foreign('province_id')->references('id')->on('provinces')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('federal_reliefs');
    }
};
