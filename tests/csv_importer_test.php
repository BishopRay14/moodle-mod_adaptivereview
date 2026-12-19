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
        $content = "\xEF\xBB\xBFQuestion,Answer,Hint,Category,Quiz mode\n" .
            '"What is grace?","Unmerited favor","Think gift","Theology","disabled"' . "\n" .
            '"Who wrote Romans?","Paul",,"Bible","required"' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(2, $parsed['cards']);
        $this->assertSame(2, $parsed['cards'][0]['row']);
        $this->assertSame('What is grace?', $parsed['cards'][0]['question']);
        $this->assertSame('Unmerited favor', $parsed['cards'][0]['answer']);
        $this->assertSame('Think gift', $parsed['cards'][0]['hint']);
        $this->assertSame('disabled', $parsed['cards'][0]['quizmode']);
        $this->assertSame('Bible', $parsed['cards'][1]['category']);
        // Imports created during rc8 are safely converted to learner-optional quizzes.
        $this->assertSame('optional', $parsed['cards'][1]['quizmode']);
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

    /**
     * Cerego vocabulary exports map terms, definitions, and sentence audio.
     */
    public function test_parse_cerego_vocabulary_csv(): void {
        $content = 'item_type,anchor_text,association_text,anchor_sound,sentence_1_text,' .
            'sentence_1_translation,sentence_1_sound,sentence_2_text,sentence_2_translation,sentence_2_sound' . "\n" .
            'vocabulary,μακάριος,blessed,https://prod.assets.cerego.com/audio/term.mp3,' .
            'μακάριοι οἱ πτωχοί,Blessed are the poor,https://prod.assets.cerego.com/audio/one.mp3,' .
            'μακάριοι οἱ καθαροί,Blessed are the pure,https://prod.assets.cerego.com/audio/two.mp3' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(1, $parsed['cards']);
        $this->assertSame('μακάριος', $parsed['cards'][0]['question']);
        $this->assertSame('blessed', $parsed['cards'][0]['answer']);
        $this->assertSame('cerego_vocabulary', $parsed['cards'][0]['sourceformat']);
        $this->assertCount(3, $parsed['cards'][0]['media']);
        $this->assertSame('pronunciation', $parsed['cards'][0]['media'][0]['role']);
        $this->assertSame('Blessed are the poor', $parsed['cards'][0]['media'][1]['translation']);
    }

    /**
     * An example sentence is kept when its recording or translation is missing.
     */
    public function test_parse_cerego_keeps_example_without_recording(): void {
        $content = 'item_type,anchor_text,association_text,sentence_1_text,sentence_1_translation,' .
            'sentence_1_sound,sentence_2_text,sentence_2_translation,sentence_2_sound' . "\n" .
            'vocabulary,ἐπί,on,Ἤγγικεν ἐφ᾽ ὑμᾶς,The rule of God has come upon you,,' .
            'ὤφθη ἐπὶ ἡμέρας,he appeared over many days,https://prod.assets.cerego.com/audio/two.mp3' . "\n" .
            'vocabulary,ἐκεῖ,there,ἐκεῖ ἦν,,,,,' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(2, $parsed['cards']);
        $media = $parsed['cards'][0]['media'];
        $this->assertCount(2, $media);
        $this->assertSame('', $media[0]['url']);
        $this->assertSame('Ἤγγικεν ἐφ᾽ ὑμᾶς', $media[0]['textcontent']);
        $this->assertSame('The rule of God has come upon you', $media[0]['translation']);
        $this->assertSame('https://prod.assets.cerego.com/audio/two.mp3', $media[1]['url']);
        $this->assertSame('', $parsed['cards'][1]['media'][0]['translation']);
    }

    /**
     * A translation or recording with no sentence text is still an error.
     */
    public function test_parse_cerego_rejects_example_without_sentence(): void {
        $content = 'item_type,anchor_text,association_text,sentence_1_text,sentence_1_translation,sentence_1_sound' .
            "\n" . 'vocabulary,ἐπί,on,,Only a translation,' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertSame('incompleteceregoexample', $parsed['errors'][0]['code']);
    }

    /**
     * Unapproved media hosts are rejected before preview data is stored.
     */
    public function test_parse_cerego_rejects_external_media_host(): void {
        $content = "item_type,anchor_text,association_text,anchor_sound\n" .
            "vocabulary,λόγος,word,https://example.com/audio.mp3\n";

        $parsed = csv_importer::parse($content);

        $this->assertSame('invalidceregourl', $parsed['errors'][0]['code']);
        $this->assertSame(2, $parsed['errors'][0]['row']);
    }

    /**
     * Cerego questions, labels, distractors, and distractor images are preserved.
     */
    public function test_parse_cerego_preserves_all_quiz_fields(): void {
        $content = 'item_type,anchor_text,association_text,association_label,anchor_question,' .
            'association_question,anchor_distractor_1_text,association_distractor_1_text,' .
            'association_distractor_1_image' . "\n" .
            'vocabulary,λόγος,word,Definition,Spell the term,Choose the meaning,reason,speech,' .
            'https://prod.assets.cerego.com/images/speech.jpg' . "\n";

        $parsed = csv_importer::parse($content);
        $card = $parsed['cards'][0];

        $this->assertEmpty($parsed['errors']);
        $this->assertSame('vocabulary', $card['source']['itemtype']);
        $this->assertSame('Definition', $card['source']['rows'][0]['association_label']);
        $this->assertSame('Spell the term', $card['source']['rows'][0]['anchor_question']);
        $this->assertSame('Choose the meaning', $card['source']['rows'][0]['association_question']);
        $this->assertCount(2, $card['source']['distractors']);
        $this->assertSame('reason', $card['source']['distractors'][0]['text']);
        $this->assertTrue($card['source']['distractors'][1]['hasimage']);
        $this->assertSame('distractorimage', $card['media'][0]['role']);
        $this->assertSame('speech', $card['media'][0]['textcontent']);
    }

    /**
     * Cerego concepts spanning several rows are converted into usable cards.
     */
    public function test_parse_cerego_groups_sequences_regions_and_multiple_answers(): void {
        $header = 'item_type,anchor_text,anchor_image,association_text' . "\n";
        $content = $header .
            'passage,"Faith leads unto works",,works' . "\n" .
            'sequence,"Stages of growth",,Beginning' . "\n" .
            'sequence,"Stages of growth",,Completion' . "\n" .
            'question_and_answer,"Why obey?",,"To please God"' . "\n" .
            'question_and_answer,"Why obey?",,"To grow in faith"' . "\n" .
            'region,,https://assets-cerego-com.s3.us-west-2.amazonaws.com/diagram.jpg,Conversion' . "\n" .
            'region,,https://assets-cerego-com.s3.us-west-2.amazonaws.com/diagram.jpg,Death' . "\n" .
            'association,"Romans 6",,"Dead to sin"' . "\n";

        $parsed = csv_importer::parse($content);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(5, $parsed['cards']);
        $this->assertSame('Faith leads unto _____', $parsed['cards'][0]['question']);
        $this->assertSame('<ol><li>Beginning</li><li>Completion</li></ol>', $parsed['cards'][1]['answer']);
        $this->assertSame('<ul><li>To please God</li><li>To grow in faith</li></ul>', $parsed['cards'][2]['answer']);
        $this->assertSame('Identify the numbered regions in order.', $parsed['cards'][3]['question']);
        $this->assertSame('questionimage', $parsed['cards'][3]['media'][0]['role']);
        $this->assertSame('Romans 6', $parsed['cards'][4]['question']);
    }

    /**
     * Grouped Cerego rows still respect the upload row limit.
     */
    public function test_parse_cerego_limits_grouped_rows(): void {
        $content = "item_type,anchor_text,association_text\n";
        for ($index = 0; $index <= csv_importer::MAX_ROWS; $index++) {
            $content .= "sequence,One sequence,Step {$index}\n";
        }

        $parsed = csv_importer::parse($content);

        $this->assertSame('toomanyrows', $parsed['errors'][0]['code']);
        $this->assertSame(csv_importer::MAX_ROWS, $parsed['errors'][0]['limit']);
    }
}
