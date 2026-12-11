<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            // the mark a score has to reach to pass, set per exam when it is added
            $table->unsignedTinyInteger('passing_score')->default(60)->after('duration_mins');
        });

        Schema::table('exam_user', function (Blueprint $table) {
            // the graded attempt, kept on the row: the review used to live in the
            // session and was gone on the next visit
            $table->json('review')->nullable()->after('review_id');
        });
    }

    public function down(): void
    {
        Schema::table('exam_user', fn (Blueprint $table) => $table->dropColumn('review'));
        Schema::table('exams', fn (Blueprint $table) => $table->dropColumn('passing_score'));
    }
};
