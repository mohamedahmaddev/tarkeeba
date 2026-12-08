<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        foreach (['oils', 'houses', 'makers'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('views_count')->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['oils', 'houses', 'makers'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('views_count');
            });
        }

        Schema::dropIfExists('settings');
    }
};
