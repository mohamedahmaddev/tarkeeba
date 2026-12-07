<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('sourceable_type', 32);
            $table->unsignedBigInteger('sourceable_id');
            $table->string('url', 500);
            $table->string('platform', 80)->nullable();
            $table->string('region', 80)->nullable();
            $table->string('author_label', 120)->nullable();
            $table->date('published_at')->nullable();
            $table->date('captured_at')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_seeded')->default(false);
            $table->timestamps();

            $table->index(['sourceable_type', 'sourceable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
