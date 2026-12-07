<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            $table->string('cas', 32)->nullable()->after('name_en');
            $table->boolean('is_reference')->default(false)->after('cas');
            $table->index('cas');
            $table->index('is_reference');
        });
    }

    public function down(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            $table->dropIndex(['cas']);
            $table->dropIndex(['is_reference']);
            $table->dropColumn(['cas', 'is_reference']);
        });
    }
};
