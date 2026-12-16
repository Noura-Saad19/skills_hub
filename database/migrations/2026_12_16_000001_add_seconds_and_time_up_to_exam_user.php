<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two things the attempt row could not say.
 *
 * `time_mins` is whole minutes, so a forty-second attempt is a zero and reads
 * as if nothing happened; `time_secs` keeps the real length and the pages print
 * it as m:ss. `time_up` marks the attempt that ended because its clock ran out,
 * which is not the same as one the student handed in or an admin closed.
 */
class AddSecondsAndTimeUpToExamUser extends Migration
{
    public function up()
    {
        Schema::table('exam_user', function (Blueprint $table) {
            $table->unsignedInteger('time_secs')->nullable()->after('time_mins');
            $table->boolean('time_up')->default(false)->after('time_secs');
        });
    }

    public function down()
    {
        Schema::table('exam_user', function (Blueprint $table) {
            $table->dropColumn(['time_secs', 'time_up']);
        });
    }
}
