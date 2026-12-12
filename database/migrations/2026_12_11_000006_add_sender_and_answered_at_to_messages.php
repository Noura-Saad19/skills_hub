<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A contact message can belong to the account that sent it, and it is answered
 * once an admin has replied inside the site.
 *
 * Both columns are nullable: the contact form is open to visitors who are not
 * signed in, and a message nobody has replied to has no answered time.
 */
class AddSenderAndAnsweredAtToMessages extends Migration
{
    public function up()
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable()->after('read_at');
        });
    }

    public function down()
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'answered_at']);
        });
    }
}
