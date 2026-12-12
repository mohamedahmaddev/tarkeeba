<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', fn (Blueprint $table) => $table->unsignedInteger('duplicate_round')->default(0));
        Schema::create('duplicate_ballots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('canonical_id')->nullable()->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('round');
            $table->timestamps();
            $table->unique(['question_id', 'member_id', 'round']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duplicate_ballots');
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn('duplicate_round'));
    }
};
