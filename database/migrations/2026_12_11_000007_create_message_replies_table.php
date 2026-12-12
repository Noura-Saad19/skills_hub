<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin's answers to a contact message, kept inside the site so the student
 * can read the conversation again without going back to their mailbox.
 *
 * user_id is the admin who wrote the reply, and it is nullable so a reply
 * survives the admin account being deleted.
 */
class CreateMessageRepliesTable extends Migration
{
    public function up()
    {
        Schema::create('message_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('message_replies');
    }
}
