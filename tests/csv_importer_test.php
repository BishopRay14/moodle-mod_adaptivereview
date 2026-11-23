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

use mod_adaptivereview\local\csv_importer;

/**
 * CSV parser tests.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class csv_importer_test extends \basic_testcase {
    /**
     * Standard UTF-8 CSV rows and optional fields are parsed for preview.
     */
    public function test_parse_standard_csv(): void {
        $content = "\xEF\xBB\xBFQuestion,Answer,Hint,Category\n" .
            '"What is grace?","Unmerited favor","Think gift","Theology"' . "\n" .
            '"Who wrote Romans?","Paul",,"Bible"' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(2, $parsed['cards']);
        $this->assertSame(2, $parsed['cards'][0]['row']);
        $this->assertSame('What is grace?', $parsed['cards'][0]['question']);
        $this->assertSame('Unmerited favor', $parsed['cards'][0]['answer']);
        $this->assertSame('Think gift', $parsed['cards'][0]['hint']);
        $this->assertSame('Bible', $parsed['cards'][1]['category']);
    }

    /**
     * Common spreadsheet delimiters and case-insensitive headers work.
     */
    public function test_parse_semicolon_csv(): void {
        $parsed = csv_importer::parse("question;ANSWER;category\nTerm;Definition;Vocabulary\n");

        $this->assertEmpty($parsed['errors']);
        $this->assertSame('Term', $parsed['cards'][0]['question']);
        $this->assertSame('Definition', $parsed['cards'][0]['answer']);
        $this->assertSame('', $parsed['cards'][0]['hint']);
    }

    /**
     * The complete file is rejected when required data is missing.
     */
    public function test_parse_reports_header_and_row_errors(): void {
        $missingheader = csv_importer::parse("Question,Hint\nPrompt,Clue\n");
        $this->assertSame('missingcolumns', $missingheader['errors'][0]['code']);
        $this->assertSame('Answer', $missingheader['errors'][0]['columns']);

        $missingvalue = csv_importer::parse("Question,Answer\nPrompt,\n,Response\n");
        $this->assertCount(2, $missingvalue['errors']);
        $this->assertSame(2, $missingvalue['errors'][0]['row']);
        $this->assertSame(3, $missingvalue['errors'][1]['row']);
    }
}
