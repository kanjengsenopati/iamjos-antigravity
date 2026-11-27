<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Aligns submission_authors uniqueness with OJS 3.x multi-version publications:
     * An author email must be unique within a single publication version (publication_id, email),
     * NOT globally across all versions of a submission (submission_id, email), so that
     * Publication::createNewVersion() can replicate v1 contributors into v2+.
     */
    public function up(): void
    {
        if (!Schema::hasTable('submission_authors')) {
            return;
        }

        foreach (['sa_sub_email_unique', 'submission_authors_submission_id_email_unique'] as $legacyIndex) {
            if (Schema::hasIndex('submission_authors', $legacyIndex)) {
                Schema::table('submission_authors', function (Blueprint $table) use ($legacyIndex) {
                    $table->dropUnique($legacyIndex);
                });
            }
        }

        $hasPubUnique = Schema::hasIndex('submission_authors', 'sa_pub_email_unique')
            || Schema::hasIndex('submission_authors', 'submission_authors_publication_id_email_unique');

        if (!$hasPubUnique) {
            Schema::table('submission_authors', function (Blueprint $table) {
                $table->unique(['publication_id', 'email'], 'sa_pub_email_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('submission_authors')) {
            return;
        }

        // Only restore submission-level unique index if no multi-version duplicate emails exist
        $hasMultiVersionDuplicates = DB::table('submission_authors')
            ->select('submission_id', 'email')
            ->whereNotNull('submission_id')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->groupBy('submission_id', 'email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (
            !$hasMultiVersionDuplicates
            && !Schema::hasIndex('submission_authors', 'sa_sub_email_unique')
            && !Schema::hasIndex('submission_authors', 'submission_authors_submission_id_email_unique')
        ) {
            Schema::table('submission_authors', function (Blueprint $table) {
                $table->unique(['submission_id', 'email'], 'sa_sub_email_unique');
            });
        }
    }
};
