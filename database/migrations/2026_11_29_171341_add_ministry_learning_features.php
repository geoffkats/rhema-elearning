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
        Schema::table('course_modules', function (Blueprint $table): void {
            $table->timestamp('available_at')->nullable()->after('description');
        });

        Schema::create('lesson_resources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
        });

        Schema::create('course_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('meeting_url', 2048);
            $table->string('recording_url', 2048)->nullable();
            $table->timestamp('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->timestamps();
            $table->index(['course_id', 'starts_at']);
        });

        Schema::create('course_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('kind', 40)->default('reflection');
            $table->longText('instructions');
            $table->timestamp('due_at')->nullable();
            $table->decimal('max_points', 8, 2)->default(100);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['course_id', 'is_published', 'due_at']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 24)->default('draft');
            $table->decimal('score', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['course_assignment_id', 'user_id']);
            $table->index(['status', 'submitted_at']);
        });

        Schema::create('course_discussions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('course_discussions')->cascadeOnDelete();
            $table->string('title', 180)->nullable();
            $table->longText('body');
            $table->boolean('is_private')->default(false);
            $table->timestamps();
            $table->index(['course_id', 'parent_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_discussions');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('course_assignments');
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('lesson_resources');
        Schema::table('course_modules', function (Blueprint $table): void {
            $table->dropColumn('available_at');
        });
    }
};
