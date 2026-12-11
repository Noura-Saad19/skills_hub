<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // How many times one student may take the exam. One is the default,
        // which is the rule the app had before it was a setting.
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempts_allowed')->default(1)->after('duration_mins');
        });
    }

    public function down(): void
    {
        Schema::table('exams', fn (Blueprint $table) => $table->dropColumn('attempts_allowed'));
    }
};
