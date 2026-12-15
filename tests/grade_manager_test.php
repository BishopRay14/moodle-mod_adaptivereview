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

namespace mod_adaptivereview;

use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

/**
 * Gradebook integration tests.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grade_manager_test extends \core_external\tests\externallib_testcase {
    /**
     * Load the gradebook API.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;

        require_once($CFG->libdir . '/gradelib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Prepare isolated data for every test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Progress Toward Goal is pushed to every activity sharing the card.
     */
    public function test_review_updates_shared_activity_grades_and_reset(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $first = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $course->id,
            'name' => 'First review',
            'masterygoal' => 4.0,
        ]);

        $democardids = $DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$first->setid]
        );
        $DB->delete_records('adaptivereview_set_cards', ['setid' => $first->setid]);
        if ($democardids) {
            [$insql, $params] = $DB->get_in_or_equal($democardids);
            $DB->delete_records_select('adaptivereview_cards', "id $insql", $params);
        }
        $card = (object) [
            'question' => 'λόγος',
            'answer' => 'word',
            'hint' => '',
            'quizmode' => 'optional',
            'archived' => 0,
            'createdby' => 0,
            'modifiedby' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $card->id = $DB->insert_record('adaptivereview_cards', $card);
        $DB->insert_record('adaptivereview_set_cards', (object) [
            'setid' => $first->setid,
            'cardid' => $card->id,
            'sortorder' => 0,
            'timecreated' => time(),
        ]);

        $second = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $course->id,
            'name' => 'Second review',
            'setid' => $first->setid,
            'masterygoal' => 2.0,
        ]);

        $firstitem = grade_get_grades($course->id, 'mod', 'adaptivereview', $first->id, $student->id);
        $seconditem = grade_get_grades($course->id, 'mod', 'adaptivereview', $second->id, $student->id);
        $this->assertCount(1, $firstitem->items);
        $this->assertCount(1, $seconditem->items);

        $this->setUser($student);
        $session = external::start_review_session($first->id, 'new');
        $session = external_api::clean_returnvalue(external::start_review_session_returns(), $session);
        external::submit_answer($card->id, 'know', $session['sessionkey']);

        $firstitem = grade_get_grades($course->id, 'mod', 'adaptivereview', $first->id, $student->id);
        $seconditem = grade_get_grades($course->id, 'mod', 'adaptivereview', $second->id, $student->id);
        $this->assertEquals(12.5, $firstitem->items[0]->grades[$student->id]->grade);
        $this->assertEquals(25.0, $seconditem->items[0]->grades[$student->id]->grade);

        // Changing an activity's goal immediately recalculates its percentage grade.
        adaptivereview_update_instance((object) [
            'instance' => $first->id,
            'masterygoal' => 2.0,
        ]);
        $firstitem = grade_get_grades($course->id, 'mod', 'adaptivereview', $first->id, $student->id);
        $this->assertEquals(25.0, $firstitem->items[0]->grades[$student->id]->grade);

        external::reset_progress($first->id);
        $firstitem = grade_get_grades($course->id, 'mod', 'adaptivereview', $first->id, $student->id);
        $seconditem = grade_get_grades($course->id, 'mod', 'adaptivereview', $second->id, $student->id);
        $this->assertEquals(0.0, $firstitem->items[0]->grades[$student->id]->grade);
        $this->assertEquals(0.0, $seconditem->items[0]->grades[$student->id]->grade);
    }
}
