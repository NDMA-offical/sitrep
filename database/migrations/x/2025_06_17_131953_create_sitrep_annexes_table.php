<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
    {
        Schema::create('sitrep_annexes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sitrep_id');
            $table->string('label');
            $table->string('file_path');
            $table->timestamps();

            $table->foreign('sitrep_id')->references('id')->on('sitreps')->onDelete('cascade');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sitrep_annexes');
    }
};
