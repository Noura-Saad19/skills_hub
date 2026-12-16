<?php

namespace App\Support;

use Illuminate\Database\QueryException;

/**
 * What a refused write means for the person who asked for it.
 *
 * A QueryException message carries the SQLSTATE, the constraint name, the
 * database name and the table, and those used to be printed into the page: an
 * admin deleting an exam that students had attempted read the schema instead of
 * a sentence. Nothing here reads that message for its wording; the SQLSTATE and
 * the driver's own error number decide, and the controller supplies the words.
 */
class DatabaseRefusal
{
    /**
     * The row is still pointed at by another table.
     *
     * 23000 is the SQL standard class for an integrity constraint violation, and
     * 1451 is MySQL's "cannot delete or update a parent row", which is the one
     * this app hits: an exam with attempts, a category with skills, a skill with
     * exams.
     */
    public static function isStillInUse(QueryException $e): bool
    {
        if ((string) $e->getCode() === '23000') {
            return true;
        }

        return (int) ($e->errorInfo[1] ?? 0) === 1451;
    }
}
