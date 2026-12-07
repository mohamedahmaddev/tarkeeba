<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('questions_count')->default(0);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('body');
            $table->foreignId('formula_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('views')->default(0);
            $table->integer('votes_count')->default(0);
            $table->unsignedInteger('answers_count')->default(0);
            $table->unsignedBigInteger('accepted_answer_id')->nullable();
            $table->boolean('is_seeded')->default(false);
            $table->string('status')->default('published');
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_activity_at']);
        });

        Schema::create('question_tag', function (Blueprint $table) {
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['question_id', 'tag_id']);
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('body');
            $table->foreignId('formula_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_accepted')->default(false);
            $table->integer('votes_count')->default(0);
            $table->boolean('is_seeded')->default(false);
            $table->timestamps();
            $table->index(['question_id', 'votes_count']);
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('votable_type');
            $table->unsignedBigInteger('votable_id');
            $table->smallInteger('value');
            $table->timestamps();
            $table->unique(['user_id', 'votable_type', 'votable_id']);
            $table->index(['votable_type', 'votable_id']);
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('description_ar');
            $table->string('description_en');
            $table->string('icon')->default('spark');
            $table->string('tier')->default('bronze');
            $table->unsignedInteger('threshold')->default(1);
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at')->nullable();
            $table->unique(['user_id', 'badge_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('questions_count')->default(0);
            $table->unsignedInteger('answers_count')->default(0);
            $table->unsignedInteger('accepted_answers_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['questions_count', 'answers_count', 'accepted_answers_count']);
        });
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('question_tag');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('tags');
    }
};
