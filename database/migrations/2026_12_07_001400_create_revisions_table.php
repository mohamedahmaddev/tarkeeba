<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->string('revisionable_type', 32);
            $table->unsignedBigInteger('revisionable_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot');
            $table->string('reason', 200)->nullable();
            $table->timestamps();

            $table->index(['revisionable_type', 'revisionable_id']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('is_seeded')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('is_seeded');
        });
        Schema::dropIfExists('revisions');
    }
};
