<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_adaptivereview\local;

/**
 * Decides whether a restored activity may share an existing repository set.
 *
 * Lifelong mastery belongs to a student and a global card. A copied activity
 * that keeps pointing at the original set (and so at the original cards) lets
 * a student's progress follow the cards into the copy. A copy is only linked
 * to an existing set when the backup was made on this same site, because set
 * ids from another site identify unrelated content. Text is never matched.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_set_policy {
    /**
     * Find the existing repository set that a restored activity should use.
     *
     * @param bool $samesite Whether the backup was made on this same site.
     * @param int|null $backupsetid Set id recorded in the backup, if any.
     * @return int The existing set id to share, or 0 to restore an isolated copy.
     */
    public static function find_shareable_set(bool $samesite, ?int $backupsetid): int {
        global $DB;

        if (!$samesite || empty($backupsetid)) {
            // Cross-site restores and backups made before the set id was
            // recorded keep the isolated-copy behaviour.
            return 0;
        }

        $set = $DB->get_record('adaptivereview_sets', ['id' => $backupsetid], 'id, archived');
        if (!$set || !empty($set->archived)) {
            // A removed or archived set must not be silently revived.
            return 0;
        }

        return (int) $set->id;
    }
}
