<?php

use App\Support\PerfumeSearchAliases;
use App\Support\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->text('search_body')->nullable();
            $table->text('search_latin')->nullable();
        });
        Schema::table('oils', fn (Blueprint $table) => $table->text('search_latin')->nullable());

        DB::table('questions')->select('id', 'title', 'body')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('questions')->where('id', $row->id)->update([
                    'search_body' => SearchText::normalize($row->body),
                    'search_latin' => PerfumeSearchAliases::latinIndex($row->title, $row->body),
                ]);
            }
        });
        DB::table('oils')->select('id', 'name', 'name_en', 'inspired_by')->chunkById(250, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('oils')->where('id', $row->id)->update([
                    'search_latin' => SearchText::normalize(implode(' ', [
                        $row->name_en, $row->inspired_by,
                        PerfumeSearchAliases::latinIndex($row->name),
                    ])),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('oils', fn (Blueprint $table) => $table->dropColumn('search_latin'));
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['search_body', 'search_latin']));
    }
};
