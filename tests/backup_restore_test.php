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

use mod_adaptivereview\local\card_media_manager;
use mod_adaptivereview\local\review_manager;

/**
 * Backup and restore coverage for repository-backed activities.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * When the source set is no longer available, restore creates an isolated
     * set, preserves archives, and excludes mastery belonging only to another
     * activity that shares the card.
     */
    public function test_activity_backup_restores_bounded_repository_data(): void {
        global $CFG, $DB, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');

        $sourcecourse = $this->getDataGenerator()->create_course();
        $destinationcourse = $this->getDataGenerator()->create_course();
        $includedstudent = $this->getDataGenerator()->create_user();
        $otherstudent = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($includedstudent->id, $sourcecourse->id, 'student');
        $this->getDataGenerator()->enrol_user($otherstudent->id, $sourcecourse->id, 'student');

        $source = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $sourcecourse->id,
            'name' => 'Backup source',
        ]);
        $otheractivity = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $sourcecourse->id,
            'name' => 'Other shared activity',
            'setid' => $source->setid,
        ]);
        $cardids = array_values($DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$source->setid],
            'sortorder ASC'
        ));
        $reviewcard = $DB->get_record('adaptivereview_cards', ['id' => $cardids[0]], '*', MUST_EXIST);
        $archivedcardid = (int) $cardids[1];
        $DB->set_field('adaptivereview_cards', 'question', 'Backup identity card', ['id' => $reviewcard->id]);
        $reviewcard->question = 'Backup identity card';
        $sourcejson = json_encode([
            'format' => 'cerego',
            'itemtype' => 'vocabulary',
            'distractors' => [['text' => 'Incorrect', 'side' => 'association', 'sortorder' => 1]],
        ], JSON_THROW_ON_ERROR);
        $DB->set_field('adaptivereview_cards', 'sourcejson', $sourcejson, ['id' => $reviewcard->id]);
        $DB->set_field('adaptivereview_cards', 'archived', 1, ['id' => $archivedcardid]);
        card_media_manager::store_audio((int) $reviewcard->id, [
            'role' => 'pronunciation',
            'sortorder' => 0,
            'textcontent' => '',
            'translation' => '',
            'transliteration' => '',
        ], [
            'content' => 'backup audio bytes',
            'mimetype' => 'audio/mpeg',
            'filename' => 'pronunciation.mp3',
        ], 1000000);

        $includedsession = review_manager::start_session(
            (int) $source->id,
            (int) $includedstudent->id,
            review_manager::MODE_NEW,
            1000000
        );
        review_manager::record_attempt($includedsession, $reviewcard, review_manager::RESPONSE_KNOW, 1000010);
        $othersession = review_manager::start_session(
            (int) $otheractivity->id,
            (int) $otherstudent->id,
            review_manager::MODE_NEW,
            1000020
        );
        review_manager::record_attempt($othersession, $reviewcard, review_manager::RESPONSE_KNOW, 1000030);

        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $source->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backup->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting('users')->set_value(true);
        $backup->get_plan()->get_setting('adaptivereview_' . $source->cmid . '_userinfo')
            ->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting('adaptivereview_' . $source->cmid . '_userinfo')->set_value(true);
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();

        // An archived source set is never shared, so this restore must create
        // an isolated imported copy.
        $DB->set_field('adaptivereview_sets', 'archived', 1, ['id' => $source->setid]);

        $restore = new \restore_controller(
            $backupid,
            $destinationcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $restore->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $restore->get_plan()->get_setting('users')->set_value(true);
        $restore->get_plan()->get_setting('adaptivereview_' . $source->cmid . '_userinfo')
            ->set_status(\backup_setting::NOT_LOCKED);
        $restore->get_plan()->get_setting('adaptivereview_' . $source->cmid . '_userinfo')->set_value(true);
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $restored = $DB->get_record('adaptivereview', ['course' => $destinationcourse->id], '*', MUST_EXIST);
        $this->assertNotEquals($source->setid, $restored->setid);
        $this->assertEquals(5, $DB->count_records('adaptivereview_set_cards', ['setid' => $restored->setid]));
        $this->assertEquals(1, $DB->count_records_sql(
            "SELECT COUNT(*)
               FROM {adaptivereview_set_cards} sc
               JOIN {adaptivereview_cards} c ON c.id = sc.cardid
              WHERE sc.setid = :setid AND c.archived = 1",
            ['setid' => $restored->setid]
        ));

        $restoredcardid = (int) $DB->get_field_sql(
            "SELECT c.id
               FROM {adaptivereview_cards} c
               JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
              WHERE sc.setid = :setid AND c.question = :question",
            ['setid' => $restored->setid, 'question' => 'Backup identity card'],
            MUST_EXIST
        );
        $this->assertSame(
            $sourcejson,
            $DB->get_field('adaptivereview_cards', 'sourcejson', ['id' => $restoredcardid])
        );
        $this->assertTrue($DB->record_exists('adaptivereview_mastery', [
            'userid' => $includedstudent->id,
            'cardid' => $restoredcardid,
        ]));
        $restoredmedia = $DB->get_record(
            'adaptivereview_card_media',
            ['cardid' => $restoredcardid, 'role' => 'pronunciation'],
            '*',
            MUST_EXIST
        );
        $this->assertTrue(get_file_storage()->file_exists(
            \context_system::instance()->id,
            'mod_adaptivereview',
            card_media_manager::FILEAREA,
            $restoredmedia->id,
            '/',
            $restoredmedia->filename
        ));
        $this->assertFalse($DB->record_exists('adaptivereview_mastery', [
            'userid' => $otherstudent->id,
            'cardid' => $restoredcardid,
        ]));
        $this->assertTrue($DB->record_exists('adaptivereview_sessions', [
            'adaptivereviewid' => $restored->id,
            'userid' => $includedstudent->id,
        ]));
        $this->assertEquals(1, $DB->count_records_sql(
            "SELECT COUNT(*)
               FROM {adaptivereview_attempts} a
               JOIN {adaptivereview_sessions} s ON s.id = a.sessionid
              WHERE s.adaptivereviewid = :activityid",
            ['activityid' => $restored->id]
        ));
    }

    /**
     * A same-site restore shares the original set, so lifelong mastery follows
     * the cards and is neither duplicated nor reset.
     */
    public function test_same_site_restore_shares_set_and_keeps_lifelong_mastery(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $sourcecourse = $this->getDataGenerator()->create_course();
        $destinationcourse = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $sourcecourse->id, 'student');

        $source = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $sourcecourse->id,
            'name' => 'Shared source',
        ]);
        $cardids = array_values($DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$source->setid],
            'sortorder ASC'
        ));
        $card = $DB->get_record('adaptivereview_cards', ['id' => $cardids[0]], '*', MUST_EXIST);

        $session = review_manager::start_session(
            (int) $source->id,
            (int) $student->id,
            review_manager::MODE_NEW,
            1000000
        );
        review_manager::record_attempt($session, $card, review_manager::RESPONSE_KNOW, 1000010);
        $masterybefore = $DB->get_record(
            'adaptivereview_mastery',
            ['userid' => $student->id, 'cardid' => $card->id],
            '*',
            MUST_EXIST
        );
        $setcount = $DB->count_records('adaptivereview_sets');
        $cardcount = $DB->count_records('adaptivereview_cards');
        $mediacount = $DB->count_records('adaptivereview_card_media');
        $membershipcount = $DB->count_records('adaptivereview_set_cards');

        $this->backup_and_restore($source, (int) $destinationcourse->id, true);

        $restored = $DB->get_record('adaptivereview', ['course' => $destinationcourse->id], '*', MUST_EXIST);
        $this->assertEquals($source->setid, $restored->setid);
        $this->assertNotEquals($source->id, $restored->id);

        // No set, card, media, or membership was created.
        $this->assertEquals($setcount, $DB->count_records('adaptivereview_sets'));
        $this->assertEquals($cardcount, $DB->count_records('adaptivereview_cards'));
        $this->assertEquals($mediacount, $DB->count_records('adaptivereview_card_media'));
        $this->assertEquals($membershipcount, $DB->count_records('adaptivereview_set_cards'));

        // The student's lifelong mastery is the original row, unchanged.
        $masteryrows = $DB->get_records('adaptivereview_mastery', [
            'userid' => $student->id,
            'cardid' => $card->id,
        ]);
        $this->assertCount(1, $masteryrows);
        $masteryafter = reset($masteryrows);
        $this->assertEquals($masterybefore->id, $masteryafter->id);
        $this->assertEquals($masterybefore->masteryscore, $masteryafter->masteryscore);

        // Activity history is restored against the original card.
        $this->assertTrue($DB->record_exists('adaptivereview_sessions', [
            'adaptivereviewid' => $restored->id,
            'userid' => $student->id,
        ]));
        $this->assertEquals(1, $DB->count_records_sql(
            "SELECT COUNT(*)
               FROM {adaptivereview_attempts} a
               JOIN {adaptivereview_sessions} s ON s.id = a.sessionid
              WHERE s.adaptivereviewid = :activityid AND a.cardid = :cardid",
            ['activityid' => $restored->id, 'cardid' => $card->id]
        ));
    }

    /**
     * A same-site restore without user data still shares the set, so a
     * template copied into a new course keeps pointing at the same cards.
     */
    public function test_same_site_restore_without_user_data_shares_set(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $sourcecourse = $this->getDataGenerator()->create_course();
        $destinationcourse = $this->getDataGenerator()->create_course();
        $source = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $sourcecourse->id,
            'name' => 'Template source',
        ]);
        $cardcount = $DB->count_records('adaptivereview_cards');

        $this->backup_and_restore($source, (int) $destinationcourse->id, false);

        $restored = $DB->get_record('adaptivereview', ['course' => $destinationcourse->id], '*', MUST_EXIST);
        $this->assertEquals($source->setid, $restored->setid);
        $this->assertEquals($cardcount, $DB->count_records('adaptivereview_cards'));
    }

    /**
     * Back up one activity and restore it into another course on the same site.
     *
     * @param \stdClass $source Source activity instance, including its cmid.
     * @param int $destinationcourseid Course that receives the restored activity.
     * @param bool $userinfo Whether to include user data.
     */
    private function backup_and_restore(\stdClass $source, int $destinationcourseid, bool $userinfo): void {
        global $CFG, $USER;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $settingname = 'adaptivereview_' . $source->cmid . '_userinfo';

        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $source->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backup->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting('users')->set_value($userinfo);
        $backup->get_plan()->get_setting($settingname)->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting($settingname)->set_value($userinfo);
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();

        $restore = new \restore_controller(
            $backupid,
            $destinationcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $restore->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $restore->get_plan()->get_setting('users')->set_value($userinfo);
        $restore->get_plan()->get_setting($settingname)->set_status(\backup_setting::NOT_LOCKED);
        $restore->get_plan()->get_setting($settingname)->set_value($userinfo);
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();
    }
}
