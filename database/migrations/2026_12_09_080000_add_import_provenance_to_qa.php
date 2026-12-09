<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Provenance for questions and answers that come from outside sources: where
 * each row came from, under which licence, whether the text is quoted or
 * written in our own words, and a key that makes a re-run idempotent.
 *
 * The licence is stored per row on purpose: a batch can then be audited, and a
 * row can be removed if its source turns out not to allow reuse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('asked_by', 120)->nullable()->after('body');
            $table->string('source_url', 500)->nullable()->after('asked_by');
            $table->string('source_label', 160)->nullable()->after('source_url');
            $table->string('source_platform', 80)->nullable()->after('source_label');
            $table->date('published_at')->nullable()->after('source_platform');
            $table->string('licence', 40)->nullable()->after('published_at');
            $table->string('wording', 16)->default('paraphrase')->after('licence');
            $table->string('import_key', 64)->nullable()->unique()->after('wording');
            $table->string('import_batch', 60)->nullable()->index()->after('import_key');
        });

        Schema::table('answers', function (Blueprint $table) {
            $table->string('author_name', 120)->nullable()->after('body');
            $table->string('author_role', 40)->nullable()->after('author_name');
            $table->string('source_url', 500)->nullable()->after('author_role');
            $table->string('licence', 40)->nullable()->after('source_url');
            $table->string('wording', 16)->default('paraphrase')->after('licence');
            $table->string('import_key', 64)->nullable()->unique()->after('wording');
        });
    }

    public function down(): void
    {
        Schema::table('answers', function (Blueprint $table) {
            $table->dropUnique(['import_key']);
            $table->dropColumn(['author_name', 'author_role', 'source_url', 'licence', 'wording', 'import_key']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropUnique(['import_key']);
            $table->dropIndex(['import_batch']);
            $table->dropColumn([
                'asked_by', 'source_url', 'source_label', 'source_platform',
                'published_at', 'licence', 'wording', 'import_key', 'import_batch',
            ]);
        });
    }
};
