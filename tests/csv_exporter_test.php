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

use mod_adaptivereview\local\csv_exporter;
use mod_adaptivereview\local\csv_importer;

/**
 * CSV export tests.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class csv_exporter_test extends \basic_testcase {
    /**
     * Exported cards retain their content and can be imported again.
     */
    public function test_export_round_trip(): void {
        $content = csv_exporter::export([
            (object) [
                'question' => 'Who said "Grace, grace"?',
                'answer' => "A teacher,\non two lines",
                'hint' => 'Notice the comma',
                'category' => 'Théology',
                'quizmode' => 'required',
            ],
            (object) [
                'question' => '<strong>HTML question</strong>',
                'answer' => 'Second answer',
                'hint' => '',
                'category' => '',
            ],
        ]);

        $this->assertStringStartsWith("\xEF\xBB\xBFQuestion,Answer,Hint,Category,\"Quiz mode\"", $content);
        $parsed = csv_importer::parse($content);
        $this->assertEmpty($parsed['errors']);
        $this->assertCount(2, $parsed['cards']);
        $this->assertSame('Who said "Grace, grace"?', $parsed['cards'][0]['question']);
        $this->assertSame("A teacher,\non two lines", $parsed['cards'][0]['answer']);
        $this->assertSame('Théology', $parsed['cards'][0]['category']);
        $this->assertSame('required', $parsed['cards'][0]['quizmode']);
        $this->assertSame('<strong>HTML question</strong>', $parsed['cards'][1]['question']);
        $this->assertSame('optional', $parsed['cards'][1]['quizmode']);
    }
}
