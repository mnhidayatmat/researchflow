<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 50);
            $table->morphs('subject');
            $table->string('status', 20)->default('pending');
            $table->longText('output')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'feature', 'subject_type', 'subject_id'], 'ai_results_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_results');
    }
};
