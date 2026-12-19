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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Activity restore structure for Adaptive Review.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores an activity, sharing its original repository set when it is safe.
 *
 * A same-site restore whose source set still exists points the new activity at
 * that set, so students' lifelong card mastery follows the cards into the copy.
 * Every other restore creates an isolated imported set.
 */
class restore_adaptivereview_activity_structure_step extends restore_activity_structure_step {
    /** @var bool Whether this restore shares an existing repository set. */
    private $sharingset = false;

    /** @var int[] Existing card ids that the backed-up card ids resolve to when sharing. */
    private $sharedcardids = [];

    /**
     * Define restore paths for activity and optional user data.
     *
     * @return array Restore path elements.
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('adaptivereview', '/activity/adaptivereview');
        $paths[] = new restore_path_element('adaptivereview_item', '/activity/adaptivereview/items/item');
        $paths[] = new restore_path_element(
            'adaptivereview_card_media',
            '/activity/adaptivereview/items/item/mediaitems/media'
        );

        if ($userinfo) {
            $paths[] = new restore_path_element('adaptivereview_mastery', '/activity/adaptivereview/items/item/masteries/mastery');
            $paths[] = new restore_path_element('adaptivereview_session', '/activity/adaptivereview/sessions/session');
            $paths[] = new restore_path_element(
                'adaptivereview_attempt',
                '/activity/adaptivereview/sessions/session/attempts/attempt'
            );
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the activity record and its isolated set.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();

        // Any changes to the list of dates that needs to be rolled should be happening here.
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        // A same-site restore keeps using the original repository set, so the
        // copy shares its global cards and students keep their lifelong mastery.
        // Backups from another site, older backups without a set id, and
        // removed or archived sets restore an isolated imported set instead.
        // Text matches never connect restored activities to unrelated content.
        $sharedsetid = \mod_adaptivereview\local\restore_set_policy::find_shareable_set(
            $this->task->is_samesite(),
            isset($data->setid) ? (int) $data->setid : null
        );
        if ($sharedsetid) {
            $this->sharingset = true;
            $data->setid = $sharedsetid;
        } else {
            $now = time();
            $data->setid = $DB->insert_record('adaptivereview_sets', (object) [
                'name' => $data->name,
                'description' => $data->intro ?? '',
                'descriptionformat' => $data->introformat ?? FORMAT_HTML,
                'defaultmasterygoal' => $data->masterygoal ?? 4.0,
                'archived' => 0,
                'createdby' => 0,
                'modifiedby' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        // insert the adaptivereview record.
        $newitemid = $DB->insert_record('adaptivereview', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restore a repository card and set membership.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview_item($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        if ($this->sharingset) {
            // The card already exists in the shared set. Keep its identity and
            // only remember it so restored attempts point at the same card.
            if ($DB->record_exists('adaptivereview_cards', ['id' => $oldid])) {
                $this->sharedcardids[(int) $oldid] = (int) $oldid;
            }
            return;
        }

        $activityid = $this->get_new_parentid('adaptivereview');
        $setid = $DB->get_field('adaptivereview', 'setid', ['id' => $activityid], MUST_EXIST);
        $sortorder = $data->sortorder ?? 0;
        unset($data->sortorder);
        // Preserve archival state so hidden repository content does not become
        // student-visible merely because an activity was restored.
        $data->archived = (int) ($data->archived ?? 0);
        $data->createdby = 0;
        $data->modifiedby = 0;
        $data->timecreated = time();
        $data->timemodified = time();

        $newcardid = $DB->insert_record('adaptivereview_cards', $data);
        $DB->insert_record('adaptivereview_set_cards', (object) [
            'setid' => $setid,
            'cardid' => $newcardid,
            'sortorder' => $sortorder,
            'timecreated' => time(),
        ]);
        $this->set_mapping('adaptivereview_item', $oldid, $newcardid);
        $this->set_mapping('adaptivereview_cards', $oldid, $newcardid);
    }

    /**
     * Restore structured card media and map its canonical file.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview_card_media($data) {
        global $DB;

        if ($this->sharingset) {
            // Shared cards keep their existing media.
            return;
        }

        $data = (object) $data;
        $oldid = $data->id;
        $data->cardid = $this->get_new_parentid('adaptivereview_item');
        $newid = $DB->insert_record('adaptivereview_card_media', $data);
        $this->set_mapping(
            'adaptivereview_card_media',
            $oldid,
            $newid,
            true,
            \context_system::instance()->id
        );
    }

    /**
     * Restore a student's lifelong mastery record.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview_mastery($data) {
        global $DB;

        if ($this->sharingset) {
            // Lifelong mastery is global to the student and the shared card. It
            // already exists on this site, so restoring it would duplicate or
            // overwrite the student's current progress.
            return;
        }

        $data = (object)$data;
        $oldid = $data->id;

        // Ensure user ID mapping is found
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return; // Don't restore if the user isn't found
        }

        $data->cardid = $this->get_new_parentid('adaptivereview_item');
        $data->last_reviewed = $this->apply_date_offset($data->last_reviewed);
        $data->nextreviewdate = $this->apply_date_offset($data->nextreviewdate);
        $data->lastreviewdate = $this->apply_date_offset($data->lastreviewdate);

        $newmasteryid = $DB->insert_record('adaptivereview_mastery', $data);
        $this->set_mapping('adaptivereview_mastery', $oldid, $newmasteryid);
    }

    /**
     * Restore a review session.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview_session($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->adaptivereviewid = $this->get_new_parentid('adaptivereview');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }

        $data->sessionkey = bin2hex(random_bytes(32));
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timecompleted = $this->apply_date_offset($data->timecompleted);

        $newsessionid = $DB->insert_record('adaptivereview_sessions', $data);
        $this->set_mapping('adaptivereview_session', $oldid, $newsessionid);
        $this->set_mapping('adaptivereview_sessions', $oldid, $newsessionid);
    }

    /**
     * Restore an append-only attempt record.
     *
     * @param array $data Decoded backup data.
     */
    protected function process_adaptivereview_attempt($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->sessionid = $this->get_new_parentid('adaptivereview_session');
        $data->cardid = $this->sharingset
            ? ($this->sharedcardids[(int) $data->cardid] ?? 0)
            : $this->get_mappingid('adaptivereview_cards', $data->cardid);
        if (!$data->sessionid || !$data->cardid) {
            return;
        }

        $data->previousreviewdate = $this->apply_date_offset($data->previousreviewdate);
        $data->previousduedate = $this->apply_date_offset($data->previousduedate);
        $data->nextreviewdate = $this->apply_date_offset($data->nextreviewdate);
        $data->timecreated = $this->apply_date_offset($data->timecreated);

        $newattemptid = $DB->insert_record('adaptivereview_attempts', $data);
        $this->set_mapping('adaptivereview_attempts', $oldid, $newattemptid);
    }

    /**
     * Restore files after database records exist.
     */
    protected function after_execute() {
        // Add adaptivereview related files, no need to match by itemname (just internally handled context).
        $this->add_related_files('mod_adaptivereview', 'intro', null);
        $this->add_related_files(
            'mod_adaptivereview',
            \mod_adaptivereview\local\card_media_manager::FILEAREA,
            'adaptivereview_card_media',
            \context_system::instance()->id
        );
    }
}
