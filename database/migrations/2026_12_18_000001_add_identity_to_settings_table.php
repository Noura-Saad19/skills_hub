<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site's identity, as the dashboard edits it: the name it writes everywhere,
 * the logo and tab icon it shows, and the colour its buttons and links use.
 *
 * Every column is nullable or defaulted, so the row an installation already has
 * keeps working and the site falls back to what it shipped with until somebody
 * saves something.
 */
class AddIdentityToSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('name', 100)->nullable()->after('id');
            $table->string('logo', 255)->nullable()->after('name');
            $table->string('favicon', 255)->nullable()->after('logo');
            $table->string('primary_color', 7)->nullable()->default('#FF6700')->after('favicon');
        });
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['name', 'logo', 'favicon', 'primary_color']);
        });
    }
}
