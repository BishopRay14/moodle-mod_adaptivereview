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

namespace mod_adaptivereview;

use mod_adaptivereview\local\bulk_set_importer;

/**
 * Tests for the bulk Cerego set importer.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\bulk_set_importer::class)]
final class bulk_set_importer_test extends \advanced_testcase {
    /**
     * Write a small Cerego export.
     *
     * @param string $path File path.
     * @param array $terms Map of term to meaning.
     */
    private function write_cerego(string $path, array $terms): void {
        $lines = ['item_type,anchor_text,association_text,anchor_sound'];
        foreach ($terms as $term => $meaning) {
            $lines[] = 'vocabulary,' . $term . ',' . $meaning . ',https://prod.assets.cerego.com/audio/' .
                md5($term) . '.mp3';
        }
        file_put_contents($path, implode("\n", $lines) . "\n");
    }

    /**
     * Build a folder with a manifest and two lesson files that share a word.
     *
     * @return string Folder path.
     */
    private function make_folder(): string {
        $dir = make_request_directory();
        $this->write_cerego($dir . '/John 1.1.csv', ['λόγος' => 'word', 'ἀρχή' => 'beginning']);
        $this->write_cerego($dir . '/John 1.2.csv', ['λόγος' => 'word', 'θεός' => 'God']);
        file_put_contents(
            $dir . '/_manifest.csv',
            "position,set_id,set_name,items,file\n" .
            "1,11,\"John 1:1\",2,\"John 1.1.csv\"\n" .
            "2,12,\"John 1:2\",2,\"John 1.2.csv\"\n"
        );
        return $dir;
    }

    /**
     * Write a unit map that puts both lessons in one unit.
     *
     * @return string File path.
     */
    private function make_unit_map(): string {
        $file = make_request_directory() . '/units.csv';
        file_put_contents(
            $file,
            "unit_name,set_name\nUnit 1 (John 1:1-2),John 1:1\nUnit 1 (John 1:1-2),John 1:2\n"
        );
        return $file;
    }

    /**
     * Media downloader that never touches the network.
     *
     * @return callable
     */
    private function fetcher(): callable {
        return static function (string $url): array {
            return ['content' => 'audio', 'mimetype' => 'audio/mpeg', 'filename' => 'a.mp3'];
        };
    }

    /**
     * Without a unit map only lesson sets are planned.
     */
    public function test_plan_without_unit_map_has_no_units(): void {
        $this->resetAfterTest();
        $plan = bulk_set_importer::plan($this->make_folder());

        $this->assertSame([], $plan['errors']);
        $this->assertSame([], $plan['units']);
        $this->assertSame(['John 1:1', 'John 1:2'], array_keys($plan['lessons']));
        $this->assertCount(2, $plan['lessons']['John 1:1']['cards']);
    }

    /**
     * A unit that names an unknown lesson is an error and blocks execution.
     */
    public function test_plan_rejects_unknown_lesson_in_unit_map(): void {
        $this->resetAfterTest();
        $file = make_request_directory() . '/units.csv';
        file_put_contents($file, "unit_name,set_name\nUnit 1,John 9:9\n");

        $plan = bulk_set_importer::plan($this->make_folder(), $file);

        $this->assertNotEmpty($plan['errors']);
        $this->expectException(\invalid_parameter_exception::class);
        bulk_set_importer::execute($plan, 3.0, (int) get_admin()->id);
    }

    /**
     * Unit-only mode needs a unit map.
     */
    public function test_plan_units_only_requires_unit_map(): void {
        $this->resetAfterTest();
        $plan = bulk_set_importer::plan($this->make_folder(), null, true);

        $this->assertNotEmpty($plan['errors']);
    }

    /**
     * Lesson and unit sets are created, and a shared word stays one global card.
     */
    public function test_execute_creates_lesson_and_unit_sets_sharing_cards(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $plan = bulk_set_importer::plan($this->make_folder(), $this->make_unit_map());
        $this->assertSame([], $plan['errors']);

        $totals = bulk_set_importer::execute($plan, 3.0, (int) get_admin()->id, $this->fetcher());

        $this->assertSame(3, $totals->setscreated);
        $this->assertSame(3, $DB->count_records('adaptivereview_cards'));
        $lesson = $DB->get_record('adaptivereview_sets', ['name' => 'John 1:1'], '*', MUST_EXIST);
        $unit = $DB->get_record('adaptivereview_sets', ['name' => 'Unit 1 (John 1:1-2)'], '*', MUST_EXIST);
        $this->assertEquals(3.0, (float) $unit->defaultmasterygoal);
        $this->assertSame(2, $DB->count_records('adaptivereview_set_cards', ['setid' => $lesson->id]));
        $this->assertSame(3, $DB->count_records('adaptivereview_set_cards', ['setid' => $unit->id]));
        $this->assertGreaterThan(0, $totals->mediaimported);

        // Unit cards follow lesson order: the first lesson's cards come first.
        $questions = $DB->get_fieldset_sql(
            'SELECT c.question
               FROM {adaptivereview_set_cards} sc
               JOIN {adaptivereview_cards} c ON c.id = sc.cardid
              WHERE sc.setid = ?
           ORDER BY sc.sortorder',
            [$unit->id]
        );
        $this->assertSame(['λόγος', 'ἀρχή', 'θεός'], $questions);
    }

    /**
     * Running the same import twice changes nothing the second time.
     */
    public function test_execute_is_repeatable(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $plan = bulk_set_importer::plan($this->make_folder(), $this->make_unit_map());
        bulk_set_importer::execute($plan, 3.0, (int) get_admin()->id, $this->fetcher());

        $again = bulk_set_importer::execute($plan, 3.0, (int) get_admin()->id, $this->fetcher());

        $this->assertSame(0, $again->setscreated);
        $this->assertSame(3, $again->setsskipped);
        $this->assertSame(3, $DB->count_records('adaptivereview_sets'));
        $this->assertSame(3, $DB->count_records('adaptivereview_cards'));
    }

    /**
     * Unit-only mode makes no lesson sets.
     */
    public function test_execute_units_only_skips_lesson_sets(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $plan = bulk_set_importer::plan($this->make_folder(), $this->make_unit_map(), true);

        $totals = bulk_set_importer::execute($plan, 3.0, (int) get_admin()->id, $this->fetcher());

        $this->assertSame(1, $totals->setscreated);
        $this->assertSame(1, $DB->count_records('adaptivereview_sets'));
        $this->assertFalse($DB->record_exists('adaptivereview_sets', ['name' => 'John 1:1']));
        $this->assertSame(3, $DB->count_records('adaptivereview_cards'));
    }

    /**
     * A set left empty by an interrupted run is filled on the next run.
     */
    public function test_execute_fills_an_existing_empty_set(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        local\repository_manager::create_set('John 1:1', '', 3.0, $adminid);
        $plan = bulk_set_importer::plan($this->make_folder());

        $totals = bulk_set_importer::execute($plan, 3.0, $adminid, $this->fetcher());

        $this->assertSame(1, $totals->setscreated);
        $set = $DB->get_record('adaptivereview_sets', ['name' => 'John 1:1'], '*', MUST_EXIST);
        $this->assertSame(2, $DB->count_records('adaptivereview_set_cards', ['setid' => $set->id]));
    }

    /**
     * A unit map kept in the CSV folder is not read as a lesson file.
     */
    public function test_plan_ignores_unit_map_inside_the_folder(): void {
        $this->resetAfterTest();
        $dir = make_request_directory();
        $this->write_cerego($dir . '/Lesson 1.csv', ['a' => 'b']);
        $this->write_cerego($dir . '/Lesson 2.csv', ['c' => 'd']);
        file_put_contents($dir . '/units.csv', "unit_name,set_name\nUnit 1,Lesson 1\nUnit 1,Lesson 2\n");
        file_put_contents($dir . '/_notes.csv', "not,a,lesson\n");

        $plan = bulk_set_importer::plan($dir, $dir . '/units.csv');

        $this->assertSame([], $plan['errors']);
        $this->assertSame(['Lesson 1', 'Lesson 2'], array_keys($plan['lessons']));
        $this->assertSame(['Unit 1' => ['Lesson 1', 'Lesson 2']], $plan['units']);
    }

    /**
     * Without a manifest the file names become the set names.
     */
    public function test_plan_without_manifest_uses_file_names(): void {
        $this->resetAfterTest();
        $dir = make_request_directory();
        $this->write_cerego($dir . '/Lesson 2.csv', ['a' => 'b']);
        $this->write_cerego($dir . '/Lesson 10.csv', ['c' => 'd']);

        $plan = bulk_set_importer::plan($dir);

        $this->assertSame([], $plan['errors']);
        $this->assertSame(['Lesson 2', 'Lesson 10'], array_keys($plan['lessons']));
    }
}
