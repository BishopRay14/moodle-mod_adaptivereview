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

use mod_adaptivereview\local\restore_set_policy;

/**
 * Tests when a restored activity may share an existing repository set.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\restore_set_policy::class)]
final class restore_set_policy_test extends \advanced_testcase {
    /**
     * An active set from this site is shared.
     */
    public function test_same_site_active_set_is_shared(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);

        $this->assertSame(
            (int) $activity->setid,
            restore_set_policy::find_shareable_set(true, (int) $activity->setid)
        );
    }

    /**
     * Ids from another site are never trusted.
     */
    public function test_other_site_restore_is_isolated(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);

        $this->assertSame(0, restore_set_policy::find_shareable_set(false, (int) $activity->setid));
    }

    /**
     * Backups made before the set id was recorded keep the isolated behaviour.
     */
    public function test_backup_without_set_id_is_isolated(): void {
        $this->resetAfterTest();

        $this->assertSame(0, restore_set_policy::find_shareable_set(true, null));
        $this->assertSame(0, restore_set_policy::find_shareable_set(true, 0));
    }

    /**
     * A set that no longer exists cannot be shared.
     */
    public function test_missing_set_is_isolated(): void {
        $this->resetAfterTest();

        $this->assertSame(0, restore_set_policy::find_shareable_set(true, 987654321));
    }

    /**
     * An archived set is not silently revived by a restore.
     */
    public function test_archived_set_is_isolated(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);
        $DB->set_field('adaptivereview_sets', 'archived', 1, ['id' => $activity->setid]);

        $this->assertSame(0, restore_set_policy::find_shareable_set(true, (int) $activity->setid));
    }
}
