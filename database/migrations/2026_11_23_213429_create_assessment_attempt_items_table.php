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
        Schema::create('assessment_attempt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('prompt');
            $table->string('type', 24);
            $table->longText('explanation')->nullable();
            $table->string('scripture_reference')->nullable();
            $table->json('options')->nullable();
            $table->json('correct_answers')->nullable();
            $table->decimal('points', 7, 2);
            $table->longText('answer')->nullable();
            $table->json('selected_options')->nullable();
            $table->decimal('awarded_points', 7, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['assessment_attempt_id', 'sort_order']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_attempt_items');
    }
};
