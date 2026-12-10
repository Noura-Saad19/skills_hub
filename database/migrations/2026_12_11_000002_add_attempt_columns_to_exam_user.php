<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exam_user', function (Blueprint $table) {
            // a row exists because an attempt was made, so an existing row
            // already counts as one
            $table->unsignedTinyInteger('attempts_used')->default(1)->after('status');
            // an attempt the admin closed is a hold, not a used-up attempt: it
            // stays closed until the admin reopens it
            $table->boolean('admin_closed')->default(false)->after('attempts_used');
        });
    }

    public function down(): void
    {
        Schema::table('exam_user', fn (Blueprint $table) => $table->dropColumn(['attempts_used', 'admin_closed']));
    }
};
