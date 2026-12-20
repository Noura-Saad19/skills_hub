<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the demo shipped with, so a visitor's additions can be removed without
 * removing the demo itself.
 *
 * The reset command empties the database and seeds it again, which is right for a
 * hard reset and wrong for a demo that should look the same all week: it changes
 * every id, drops every session and rewrites the timestamps visitors read ("3
 * days ago" becomes "0 seconds ago"). This keeps a copy of the rows the demo
 * shipped with - their ids and their contents - and then removes only what came
 * after.
 *
 * Two kinds of damage are undone, because visitors do two kinds of thing. They
 * add rows (an attempt, a contact message, a category of their own) and those are
 * deleted. And they change rows that were already there (they answer a message,
 * they rename the site, they change the demo password) and those are written back
 * to the values in the copy. A table that is not in the list is left alone
 * entirely: the site's own migrations and code are not this command's business.
 */
class DemoBaseline
{
    /**
     * The tables a visitor can write to, children before parents.
     *
     * The same list the hard reset empties, because a row a visitor can add is a
     * row the demo has to be able to take back. Order matters here, unlike there:
     * the deletes run with the foreign key checks off on the demo's host, but
     * SQLite cannot switch them off inside a transaction, so a child has to come
     * before the parent it points at or the tests would be testing a different
     * rule from the one production runs.
     */
    public const TABLES = [
        'exam_answers',
        'exam_user',
        'questions',
        'exams',
        'skills',
        'cats',
        // the answers belong to the messages, and they are deleted first: the
        // foreign key would cascade, but the checks are off while this runs, so a
        // list that named only the messages left every answer behind
        'message_replies',
        'messages',
        // a notice points at a message or an exam, so it goes with them: a bell
        // that opens a page which no longer exists is worse than an empty bell
        'notifications',
        'settings',
        'personal_access_tokens',
        'password_resets',
        'users',
    ];

    /**
     * Record the rows that are here now as the demo's own.
     *
     * @return int the number of rows recorded
     */
    public static function capture(): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            DB::table('demo_baseline')->delete();

            $recorded = 0;

            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                // a table with no id column cannot be recorded row by row, and
                // nothing in one is worth keeping: password_resets holds a token
                // for a visitor who is gone by the next hour. clean() empties it
                // instead.
                if (! Schema::hasColumn($table, 'id')) {
                    continue;
                }

                DB::table($table)->orderBy('id')->chunk(200, function ($rows) use ($table, &$recorded) {
                    $insert = [];

                    foreach ($rows as $row) {
                        $insert[] = [
                            'table_name' => $table,
                            'row_id' => (string) $row->id,
                            'payload' => json_encode($row),
                        ];
                    }

                    if ($insert !== []) {
                        DB::table('demo_baseline')->insert($insert);
                        $recorded += count($insert);
                    }
                });
            }

            return $recorded;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Whether a copy has been recorded. Without one nothing may be deleted: an
     * empty copy would mean every row is a visitor's.
     */
    public static function exists(): bool
    {
        return Schema::hasTable('demo_baseline') && DB::table('demo_baseline')->exists();
    }

    /**
     * The copy of one table's first row, or null when the table was not recorded.
     *
     * The cleanup uses it for the settings row: the logo and the tab icon it names
     * are part of the demo even though the uploader gave them a uuid name, so the
     * files behind them must not be deleted with the visitor's uploads.
     *
     * @return array<string, mixed>|null
     */
    public static function recorded(string $table): ?array
    {
        if (! Schema::hasTable('demo_baseline')) {
            return null;
        }

        $payload = DB::table('demo_baseline')
            ->where('table_name', $table)
            ->orderBy('row_id')
            ->value('payload');

        if ($payload === null) {
            return null;
        }

        $row = json_decode((string) $payload, true);

        return is_array($row) ? $row : null;
    }

    /**
     * Remove what came after the copy and put back what was changed.
     *
     * One transaction, so a failure halfway through leaves the demo as it was
     * rather than half cleaned: the rows deleted before the failure come back
     * with the rollback, and no visitor opens a category whose skills are gone.
     *
     * @return array{deleted: int, restored: int, kept: int}
     */
    public static function clean(): array
    {
        return DB::transaction(function () {
            $deleted = 0;
            $restored = 0;
            $kept = 0;

            Schema::disableForeignKeyConstraints();

            try {
                foreach (self::TABLES as $table) {
                    if (! Schema::hasTable($table)) {
                        continue;
                    }

                    // no id column: nothing in it is content, so it is emptied
                    // rather than compared
                    if (! Schema::hasColumn($table, 'id')) {
                        $deleted += DB::table($table)->delete();

                        continue;
                    }

                    $known = DB::table('demo_baseline')
                        ->where('table_name', $table)
                        ->pluck('payload', 'row_id');

                    // rows the demo did not ship with. An empty copy means the
                    // demo shipped none of this table, so everything in it is a
                    // visitor's.
                    $ids = $known->keys()->all();

                    $extra = $ids === []
                        ? DB::table($table)->pluck('id')
                        : DB::table($table)->whereNotIn('id', $ids)->pluck('id');

                    foreach ($extra as $id) {
                        DB::table($table)->where('id', $id)->delete();
                        $deleted++;
                    }

                    // rows it shipped with, put back the way they were
                    foreach ($known as $id => $payload) {
                        $original = json_decode((string) $payload, true);

                        if (! is_array($original)) {
                            continue;
                        }

                        $current = DB::table($table)->where('id', $id)->first();

                        if ($current === null) {
                            DB::table($table)->insert($original);
                            $restored++;

                            continue;
                        }

                        // written whole rather than column by column: the copy is
                        // the authority on what the row was, so it is stored again
                        // whether or not it looks changed
                        $drifted = false;

                        foreach ($original as $column => $value) {
                            if ((string) ($current->{$column} ?? '') !== (string) ($value ?? '')) {
                                $drifted = true;
                                break;
                            }
                        }

                        DB::table($table)->where('id', $id)->update($original);

                        if ($drifted) {
                            $restored++;
                        } else {
                            $kept++;
                        }
                    }
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            return ['deleted' => $deleted, 'restored' => $restored, 'kept' => $kept];
        });
    }
}
