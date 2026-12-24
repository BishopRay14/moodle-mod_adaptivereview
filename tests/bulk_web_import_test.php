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

use mod_adaptivereview\local\bulk_set_importer;
use mod_adaptivereview\task\bulk_import_task;

/**
 * Tests for the web side of the bulk import: unit sets from existing sets, zip handling and the task.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\bulk_set_importer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(task\bulk_import_task::class)]
final class bulk_web_import_test extends \advanced_testcase {
    /**
     * Build a zip file in file storage.
     *
     * @param array $files Map of path in the zip to content.
     * @return \stored_file
     */
    private function make_zip(array $files): \stored_file {
        $context = \context_system::instance();
        $packer = get_file_packer('application/zip');
        $tmp = make_request_directory() . '/test.zip';
        $packer->archive_to_pathname($files, $tmp);
        return get_file_storage()->create_file_from_pathname([
            'contextid' => $context->id,
            'component' => 'mod_adaptivereview',
            'filearea' => bulk_import_task::FILEAREA,
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'import.zip',
        ], $tmp);
    }

    /**
     * Make CSV content for a lesson.
     *
     * @param array $terms Map of term to meaning.
     * @return string
     */
    private function csv(array $terms): string {
        $lines = ['item_type,anchor_text,association_text,anchor_sound'];
        foreach ($terms as $term => $meaning) {
            $lines[] = 'vocabulary,' . $term . ',' . $meaning . ',';
        }
        return implode("\n", $lines) . "\n";
    }

    /**
     * Write files into a zip-ready map for the packer.
     *
     * @param array $contents Map of path to content.
     * @return array Map of path to a temp file path.
     */
    private function pack_map(array $contents): array {
        $dir = make_request_directory();
        $map = [];
        foreach ($contents as $path => $content) {
            $real = $dir . '/' . md5($path);
            file_put_contents($real, $content);
            $map[$path] = $real;
        }
        return $map;
    }

    /**
     * A zip with a top folder, macOS leftovers and a unit map is flattened and planned.
     */
    public function test_prepare_directory_flattens_and_ignores_macos_files(): void {
        $this->resetAfterTest();
        $zip = $this->make_zip($this->pack_map([
            'Pack/John 1.1.csv' => $this->csv(['λόγος' => 'word']),
            'Pack/John 1.2.csv' => $this->csv(['θεός' => 'God']),
            'Pack/_manifest.csv' => "position,set_id,set_name,items,file\n1,1,\"John 1:1\",1,\"John 1.1.csv\"\n" .
                "2,2,\"John 1:2\",1,\"John 1.2.csv\"\n",
            'Pack/_unit_map.csv' => "unit_name,set_name\nUnit 1,John 1:1\nUnit 1,John 1:2\n",
            '__MACOSX/Pack/._John 1.1.csv' => 'junk',
            'Pack/.DS_Store' => 'junk',
        ]));

        $prepared = bulk_set_importer::prepare_directory($zip);
        $this->assertSame([], $prepared['errors']);
        $names = array_map('basename', glob($prepared['directory'] . '/*'));
        sort($names);
        $this->assertSame(['John 1.1.csv', 'John 1.2.csv', '_manifest.csv', '_unit_map.csv'], $names);

        $unitmap = bulk_set_importer::find_unit_map($prepared['directory']);
        $this->assertNotNull($unitmap);
        $plan = bulk_set_importer::plan($prepared['directory'], $unitmap);
        $this->assertSame([], $plan['errors']);
        $this->assertSame(['John 1:1', 'John 1:2'], array_keys($plan['lessons']));
        $this->assertSame(['Unit 1'], array_keys($plan['units']));
    }

    /**
     * Unit sets are built from lesson sets that already exist, in lesson order, once.
     */
    public function test_unit_sets_from_existing_sets(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $userid = (int) get_admin()->id;
        $dir = make_request_directory();
        file_put_contents($dir . '/a.csv', $this->csv(['λόγος' => 'word', 'ἀρχή' => 'beginning']));
        file_put_contents($dir . '/b.csv', $this->csv(['λόγος' => 'word', 'θεός' => 'God']));
        file_put_contents($dir . '/_manifest.csv', "position,set_id,set_name,items,file\n" .
            "1,1,\"L1\",2,\"a.csv\"\n2,2,\"L2\",2,\"b.csv\"\n");
        $lessons = bulk_set_importer::plan($dir);
        bulk_set_importer::execute($lessons, 3.0, $userid);
        $cardsbefore = $DB->count_records('adaptivereview_cards');

        $map = make_request_directory() . '/map.csv';
        file_put_contents($map, "unit_name,set_name\nUnit A,L1\nUnit A,L2\n");
        $plan = bulk_set_importer::plan_units_from_sets($map);
        $this->assertSame([], $plan['errors']);
        $this->assertFalse($plan['units']['Unit A']['exists']);

        $totals = bulk_set_importer::execute_units_from_sets($plan, 3.0, $userid);
        $this->assertSame(1, $totals->setscreated);
        $this->assertSame(3, $totals->cardsadded);
        $this->assertSame($cardsbefore, $DB->count_records('adaptivereview_cards'));

        // Running it again changes nothing.
        $again = bulk_set_importer::execute_units_from_sets(
            bulk_set_importer::plan_units_from_sets($map),
            3.0,
            $userid
        );
        $this->assertSame(0, $again->setscreated);
        $this->assertSame(1, $again->setsskipped);
    }

    /**
     * A unit map naming a missing set is an error and cannot run.
     */
    public function test_unit_sets_from_existing_sets_rejects_missing_lesson(): void {
        $this->resetAfterTest();
        $map = make_request_directory() . '/map.csv';
        file_put_contents($map, "unit_name,set_name\nUnit A,Nope\n");
        $plan = bulk_set_importer::plan_units_from_sets($map);

        $this->assertNotEmpty($plan['errors']);
        $this->expectException(\invalid_parameter_exception::class);
        bulk_set_importer::execute_units_from_sets($plan, 3.0, 2);
    }

    /**
     * The task imports a stored zip and records a finished status with a log.
     */
    public function test_task_imports_zip_and_records_status(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_zip($this->pack_map([
            'Pack/John 1.1.csv' => $this->csv(['λόγος' => 'word']),
            'Pack/_manifest.csv' => "position,set_id,set_name,items,file\n1,1,\"John 1:1\",1,\"John 1.1.csv\"\n",
        ]));
        bulk_import_task::queue(1, 3.0, (int) get_admin()->id, false);
        $this->assertSame('queued', bulk_import_task::get_status(1)['state']);

        $tasks = \core\task\manager::get_adhoc_tasks(bulk_import_task::class);
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $task->execute();

        $status = bulk_import_task::get_status(1);
        $this->assertSame('done', $status['state']);
        $this->assertNotEmpty($status['log']);
        $this->assertTrue($DB->record_exists('adaptivereview_sets', ['name' => 'John 1:1']));
    }

    /**
     * A bad zip makes the task fail with a message, not crash.
     */
    public function test_task_records_failure_for_missing_zip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        bulk_import_task::queue(99, 3.0, (int) get_admin()->id, false);
        $tasks = \core\task\manager::get_adhoc_tasks(bulk_import_task::class);
        reset($tasks)->execute();

        $this->assertSame('failed', bulk_import_task::get_status(99)['state']);
    }
}
