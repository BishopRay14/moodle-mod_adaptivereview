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

defined('MOODLE_INTERNAL') || die();

/**
 * Synchronises Progress Toward Goal with the Moodle gradebook.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grade_manager {
    /** Gradebook maximum for the percentage-based grade item. */
    public const GRADE_MAX = 100.0;

    /**
     * Create or update the activity grade item.
     *
     * @param \stdClass $activity Activity record.
     * @param array|\stdClass|string|null $grades Optional grade data or reset instruction.
     * @return int Grade update status.
     */
    public static function update_grade_item(\stdClass $activity, $grades = null): int {
        global $CFG;

        require_once($CFG->libdir . '/gradelib.php');

        $params = [
            'itemname' => $activity->name,
            'gradetype' => GRADE_TYPE_VALUE,
            'grademin' => 0,
            'grademax' => self::GRADE_MAX,
            // A passing grade means the set reached the activity's mastery goal.
            'gradepass' => self::GRADE_MAX,
        ];
        if (property_exists($activity, 'cmidnumber')) {
            $params['idnumber'] = $activity->cmidnumber;
        }
        if ($grades === 'reset') {
            $params['reset'] = true;
            $grades = null;
        }

        return grade_update(
            'mod/adaptivereview',
            $activity->course,
            'mod',
            'adaptivereview',
            $activity->id,
            0,
            $grades,
            $params
        );
    }

    /**
     * Delete the activity grade item.
     *
     * @param \stdClass $activity Activity record.
     * @return int Grade update status.
     */
    public static function delete_grade_item(\stdClass $activity): int {
        global $CFG;

        require_once($CFG->libdir . '/gradelib.php');
        return grade_update(
            'mod/adaptivereview',
            $activity->course,
            'mod',
            'adaptivereview',
            $activity->id,
            0,
            null,
            ['deleted' => 1]
        );
    }

    /**
     * Build the authoritative grade for one learner.
     *
     * @param \stdClass $activity Activity record.
     * @param int $userid User ID.
     * @return \stdClass Grade record.
     */
    public static function get_user_grade(\stdClass $activity, int $userid): \stdClass {
        $summary = student_summary::get((int) $activity->id, $userid);
        return (object) [
            'userid' => $userid,
            'rawgrade' => (float) $summary->progresspercent,
            'dategraded' => time(),
        ];
    }

    /**
     * Build grades for learners who have progress or review history.
     *
     * @param \stdClass $activity Activity record.
     * @return array Grades keyed by user ID.
     */
    public static function get_user_grades(\stdClass $activity): array {
        global $DB;

        $userids = $DB->get_fieldset_sql(
            'SELECT DISTINCT m.userid
               FROM {adaptivereview_mastery} m
               JOIN {adaptivereview_set_cards} sc ON sc.cardid = m.cardid
              WHERE sc.setid = :setid',
            ['setid' => $activity->setid]
        );
        $sessionuserids = $DB->get_fieldset_select(
            'adaptivereview_sessions',
            'DISTINCT userid',
            'adaptivereviewid = ?',
            [$activity->id]
        );
        $gradeduserids = $DB->get_fieldset_sql(
            "SELECT gg.userid
               FROM {grade_grades} gg
               JOIN {grade_items} gi ON gi.id = gg.itemid
              WHERE gi.itemtype = 'mod'
                AND gi.itemmodule = 'adaptivereview'
                AND gi.iteminstance = :iteminstance
                AND gi.itemnumber = 0",
            ['iteminstance' => $activity->id]
        );
        $userids = array_unique(array_merge($userids, $sessionuserids, $gradeduserids));

        $grades = [];
        foreach ($userids as $userid) {
            $userid = (int) $userid;
            if (self::is_user_enrolled($activity, $userid)) {
                $grades[$userid] = self::get_user_grade($activity, $userid);
            }
        }
        return $grades;
    }

    /**
     * Push one learner or all known learners to the gradebook.
     *
     * @param \stdClass $activity Activity record.
     * @param int $userid Specific user, or zero for all known learners.
     * @return int Grade update status.
     */
    public static function update_grades(\stdClass $activity, int $userid = 0): int {
        if ($userid > 0) {
            return self::update_grade_item($activity, self::get_user_grade($activity, $userid));
        }

        $grades = self::get_user_grades($activity);
        return self::update_grade_item($activity, $grades ?: null);
    }

    /**
     * Update every activity grade affected by global mastery for one card.
     *
     * @param int $cardid Global card ID.
     * @param int $userid User ID.
     */
    public static function update_user_grades_for_card(int $cardid, int $userid): void {
        self::update_user_grades_for_cards([$cardid], $userid);
    }

    /**
     * Update every activity grade affected by global mastery for several cards.
     *
     * @param array $cardids Global card IDs.
     * @param int $userid User ID.
     */
    public static function update_user_grades_for_cards(array $cardids, int $userid): void {
        global $DB;

        $cardids = array_values(array_unique(array_map('intval', $cardids)));
        if (!$cardids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($cardids, SQL_PARAMS_NAMED, 'gradecard');
        $activities = $DB->get_records_sql(
            "SELECT DISTINCT a.*
               FROM {adaptivereview} a
               JOIN {adaptivereview_set_cards} sc ON sc.setid = a.setid
              WHERE sc.cardid $insql",
            $params
        );
        foreach ($activities as $activity) {
            if (self::is_user_enrolled($activity, $userid)) {
                self::update_grades($activity, $userid);
            }
        }
    }

    /**
     * Recalculate all known grades for activities using a repository set.
     *
     * @param int $setid Repository set ID.
     */
    public static function update_set_grades(int $setid): void {
        global $DB;

        $activities = $DB->get_records('adaptivereview', ['setid' => $setid]);
        foreach ($activities as $activity) {
            self::update_grades($activity);
        }
    }

    /**
     * Check whether a user may receive a grade in an activity.
     *
     * @param \stdClass $activity Activity record.
     * @param int $userid User ID.
     * @return bool
     */
    private static function is_user_enrolled(\stdClass $activity, int $userid): bool {
        $cm = get_coursemodule_from_instance(
            'adaptivereview',
            $activity->id,
            $activity->course,
            false
        );
        if (!$cm) {
            return false;
        }
        $context = \context_module::instance($cm->id);
        return is_enrolled($context, $userid, 'mod/adaptivereview:view');
    }
}
