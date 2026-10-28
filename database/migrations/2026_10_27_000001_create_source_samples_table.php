<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_samples', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->string('schema_name');
            $table->text('source_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_samples');
    }
};
