<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->string('community_action', 16)->nullable();
            $table->foreignId('community_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('community_reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('community_reviewer_id');
            $table->dropColumn(['community_action', 'community_reviewed_at']);
        });
    }
};
