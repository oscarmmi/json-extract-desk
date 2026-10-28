<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extract_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('extract_job_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('payload')->nullable();
            $table->boolean('valid')->default(false);
            $table->json('errors')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extract_results');
    }
};
