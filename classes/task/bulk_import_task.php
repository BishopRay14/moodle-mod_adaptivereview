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

/**
 * Background task that imports an uploaded zip of Cerego CSV exports.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_adaptivereview\task;

use mod_adaptivereview\local\bulk_set_importer;

/**
 * Runs bulk_set_importer on a stored zip and keeps a short log.
 */
class bulk_import_task extends \core\task\adhoc_task {
    /** @var string File area holding uploaded zips. */
    public const FILEAREA = 'bulkimport';

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('bulkimporttask', 'mod_adaptivereview');
    }

    /**
     * Queue a job for a stored zip.
     *
     * @param int $itemid File item ID, also the job ID.
     * @param float $goal Default mastery goal.
     * @param int $userid User who started the job.
     * @param bool $unitsonly Build only the unit sets.
     */
    public static function queue(int $itemid, float $goal, int $userid, bool $unitsonly): void {
        self::save_status($itemid, ['state' => 'queued', 'time' => time(), 'userid' => $userid, 'log' => []]);
        $task = new self();
        $task->set_custom_data((object) [
            'itemid' => $itemid,
            'goal' => $goal,
            'userid' => $userid,
            'unitsonly' => $unitsonly,
        ]);
        $task->set_component('mod_adaptivereview');
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Save the status of a job.
     *
     * @param int $itemid Job ID.
     * @param array $status Status data.
     */
    public static function save_status(int $itemid, array $status): void {
        set_config('job_' . $itemid, json_encode($status), 'mod_adaptivereview');
    }

    /**
     * Read the status of a job.
     *
     * @param int $itemid Job ID.
     * @return array|null
     */
    public static function get_status(int $itemid): ?array {
        $raw = get_config('mod_adaptivereview', 'job_' . $itemid);
        return $raw ? json_decode($raw, true) : null;
    }

    /**
     * Run the job.
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        $itemid = (int) $data->itemid;
        $status = self::get_status($itemid) ?? ['time' => time(), 'userid' => $data->userid];
        $status['state'] = 'running';
        $status['log'] = [];
        self::save_status($itemid, $status);

        $log = [];
        $say = function (string $line) use (&$log, &$status, $itemid): void {
            $log[] = $line;
            $log = array_slice($log, -200);
            $status['log'] = $log;
            self::save_status($itemid, $status);
        };

        try {
            $fs = get_file_storage();
            $files = $fs->get_area_files(
                \context_system::instance()->id,
                'mod_adaptivereview',
                self::FILEAREA,
                $itemid,
                'id',
                false
            );
            $zip = reset($files);
            if (!$zip) {
                throw new \moodle_exception('bulkzipmissing', 'mod_adaptivereview');
            }
            $prepared = bulk_set_importer::prepare_directory($zip);
            if ($prepared['errors']) {
                throw new \moodle_exception('bulkplanerrors', 'mod_adaptivereview', '', implode(' ', $prepared['errors']));
            }
            $unitmap = bulk_set_importer::find_unit_map($prepared['directory']);
            $plan = bulk_set_importer::plan($prepared['directory'], $unitmap, !empty($data->unitsonly));
            if ($plan['errors']) {
                throw new \moodle_exception('bulkplanerrors', 'mod_adaptivereview', '', implode(' ', $plan['errors']));
            }
            $totals = bulk_set_importer::execute($plan, (float) $data->goal, (int) $data->userid, null, $say);
            $status['state'] = 'done';
            $status['totals'] = (array) $totals;
            $say('Finished.');
        } catch (\Throwable $e) {
            $status['state'] = 'failed';
            $say('Failed: ' . $e->getMessage());
        }
        $status['finished'] = time();
        self::save_status($itemid, $status);
    }
}
