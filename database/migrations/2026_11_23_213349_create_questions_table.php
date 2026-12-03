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
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24)->default('single_choice');
            $table->longText('prompt');
            $table->json('options')->nullable();
            $table->json('correct_answers')->nullable();
            $table->longText('explanation')->nullable();
            $table->string('scripture_reference')->nullable();
            $table->decimal('points', 7, 2)->default(1);
            $table->boolean('is_published')->default(true);
            $table->index(['course_id', 'is_published']);
            $table->timestamps();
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
