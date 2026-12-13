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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('exam_type', 20)->index(); // SKD, SKB
            $table->string('category', 30)->index();  // TWK, TIU, TKP, SKB_PLP
            $table->string('subtopic', 120);
            $table->string('difficulty', 20)->default('medium'); // medium, hots
            $table->text('question_text');
            $table->json('options');
            $table->string('answer_key', 5)->nullable();
            $table->json('option_scores')->nullable();
            $table->text('rationale');
            $table->json('solving_steps')->nullable();
            $table->timestamps();

            $table->index(['exam_type', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
