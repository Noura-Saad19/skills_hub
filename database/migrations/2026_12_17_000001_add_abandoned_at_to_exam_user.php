<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When an attempt was abandoned because its questions went away.
 *
 * The status enum only has 'opened' and 'closed', and adding a third value would
 * need a column change, which needs doctrine/dbal. A nullable timestamp says the
 * same thing and more: not only that the attempt was abandoned, but when the
 * content was rebuilt under it.
 *
 * Rows written before this column existed carried the fact as {"abandoned": true}
 * in the review column. They are converted here, so no reader has to know about
 * the old shape, and the review column goes back to holding only reviews.
 */
class AddAbandonedAtToExamUser extends Migration
{
    public function up()
    {
        Schema::table('exam_user', function (Blueprint $table) {
            $table->timestamp('abandoned_at')->nullable()->after('started_at');
        });

        DB::table('exam_user')
            ->where('status', 'closed')
            ->where('review', 'like', '%"abandoned"%')
            ->update([
                'abandoned_at' => DB::raw('COALESCE(updated_at, created_at)'),
                'review' => null,
            ]);
    }

    public function down()
    {
        Schema::table('exam_user', function (Blueprint $table) {
            $table->dropColumn('abandoned_at');
        });
    }
}
