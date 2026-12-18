<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an admin was reminded that a message is still unanswered.
 *
 * The reminder is a command that runs on a clock, so without a mark of its own it
 * would write the same notice every time it ran. This column is that mark: a
 * message is reminded once, and the column says when.
 */
class AddRemindedAtToMessages extends Migration
{
    public function up()
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('answered_at');
        });
    }

    public function down()
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
    }
}
