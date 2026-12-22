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

use mod_adaptivereview\local\review_manager;
use mod_adaptivereview\local\repository_manager;
use mod_adaptivereview\local\student_summary;
use mod_adaptivereview\local\card_media_manager;

/**
 * Repository identity and sharing tests.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class repository_test extends \advanced_testcase {
    /**
     * CSV imports create, reuse, and skip global cards as appropriate.
     */
    public function test_import_cards_preserves_global_identity(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        $target = repository_manager::create_set('Target', '', 3.0, $adminid, 1000);
        $source = repository_manager::create_set('Source', '', 3.0, $adminid, 1000);
        $alreadyintarget = repository_manager::create_card(
            $target->id,
            'Already here',
            'Existing answer',
            '',
            '',
            $adminid,
            1001
        );
        $reusable = repository_manager::create_card(
            $source->id,
            'Shared question',
            'Shared answer',
            '',
            'Shared',
            $adminid,
            1002
        );

        $result = repository_manager::import_cards($target->id, [
            [
                'question' => 'New question',
                'answer' => 'New answer',
                'hint' => 'New hint',
                'category' => 'New category',
            ],
            ['question' => 'Shared question', 'answer' => 'Shared answer'],
            ['question' => 'Already here', 'answer' => 'Existing answer'],
            ['question' => 'New question', 'answer' => 'New answer'],
        ], $adminid, 1100);

        $this->assertSame(1, $result->created);
        $this->assertSame(1, $result->reused);
        $this->assertSame(2, $result->skipped);
        $this->assertEquals(3, $DB->count_records('adaptivereview_set_cards', ['setid' => $target->id]));
        $this->assertTrue($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $target->id,
            'cardid' => $reusable->id,
        ]));
        $this->assertTrue($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $target->id,
            'cardid' => $alreadyintarget->id,
        ]));
        $created = $DB->get_record_sql(
            'SELECT *
               FROM {adaptivereview_cards}
              WHERE ' . $DB->sql_compare_text('question', 255) . ' = ' .
                    $DB->sql_compare_text(':question', 255) . '
                AND ' . $DB->sql_compare_text('answer', 255) . ' = ' .
                    $DB->sql_compare_text(':answer', 255),
            ['question' => 'New question', 'answer' => 'New answer'],
            MUST_EXIST
        );
        $this->assertSame('New hint', $created->hint);
        $this->assertSame('New category', $created->category);
        $this->assertSame('optional', $created->quizmode);
    }

    /**
     * Imported Cerego media and source metadata survive set duplication.
     */
    public function test_import_and_duplicate_card_media(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        $set = repository_manager::create_set('Greek vocabulary', '', 3.0, $adminid, 1000);
        $fetcher = static function (string $url): array {
            $isimage = str_ends_with((string) parse_url($url, PHP_URL_PATH), '.jpg');
            return [
                'content' => 'test media bytes for ' . $url,
                'mimetype' => $isimage ? 'image/jpeg' : 'audio/mpeg',
                'filename' => basename(parse_url($url, PHP_URL_PATH)),
            ];
        };
        $media = [
            [
                'role' => 'pronunciation',
                'sortorder' => 0,
                'url' => 'https://prod.assets.cerego.com/audio/term.mp3',
                'textcontent' => '',
                'translation' => '',
                'transliteration' => '',
            ],
            [
                'role' => 'example',
                'sortorder' => 1,
                'url' => 'https://prod.assets.cerego.com/audio/example.mp3',
                'textcontent' => 'μακάριοι οἱ πτωχοί',
                'translation' => 'Blessed are the poor',
                'transliteration' => '',
            ],
            [
                'role' => 'questionimage',
                'sortorder' => 0,
                'url' => 'https://assets-cerego-com.s3.us-west-2.amazonaws.com/diagram.jpg',
                'textcontent' => '',
                'translation' => '',
                'transliteration' => '',
            ],
            [
                'role' => 'distractorimage',
                'sortorder' => 1,
                'url' => 'https://prod.assets.cerego.com/images/wrong.jpg',
                'textcontent' => 'unhappy',
                'translation' => '',
                'transliteration' => '',
            ],
        ];
        $sourcejson = json_encode([
            'format' => 'cerego',
            'itemtype' => 'vocabulary',
            'rows' => [['anchor_text' => 'μακάριος', 'association_text' => 'blessed']],
            'distractors' => [['text' => 'unhappy', 'side' => 'association', 'sortorder' => 1]],
            'correctanswers' => ['blessed'],
        ], JSON_THROW_ON_ERROR);

        $result = repository_manager::import_cards($set->id, [[
            'question' => 'μακάριος',
            'answer' => 'blessed',
            'category' => 'Vocabulary',
            'media' => $media,
            'sourcejson' => $sourcejson,
        ]], $adminid, 1100, $fetcher);

        $this->assertSame(1, $result->created);
        $this->assertSame(4, $result->mediaimported);
        $cardid = (int) $DB->get_field('adaptivereview_set_cards', 'cardid', ['setid' => $set->id]);
        $this->assertEquals(4, $DB->count_records('adaptivereview_card_media', ['cardid' => $cardid]));
        $this->assertSame($sourcejson, $DB->get_field('adaptivereview_cards', 'sourcejson', ['id' => $cardid]));
        $stored = $DB->get_record('adaptivereview_card_media', [
            'cardid' => $cardid,
            'role' => 'pronunciation',
        ], '*', MUST_EXIST);
        $this->assertTrue(get_file_storage()->file_exists(
            \context_system::instance()->id,
            'mod_adaptivereview',
            card_media_manager::FILEAREA,
            $stored->id,
            '/',
            $stored->filename
        ));

        $copy = repository_manager::duplicate_set($set->id, 'Greek copy', $adminid, 1200);
        $copycardid = (int) $DB->get_field('adaptivereview_set_cards', 'cardid', ['setid' => $copy->id]);
        $this->assertNotEquals($cardid, $copycardid);
        $this->assertEquals(4, $DB->count_records('adaptivereview_card_media', ['cardid' => $copycardid]));
        $this->assertSame($sourcejson, $DB->get_field('adaptivereview_cards', 'sourcejson', ['id' => $copycardid]));

        $repeat = repository_manager::import_cards($set->id, [[
            'question' => 'μακάριος',
            'answer' => 'blessed',
            'media' => $media,
        ]], $adminid, 1300, $fetcher);
        $this->assertSame(0, $repeat->mediaimported);
        $this->assertEquals(4, $DB->count_records('adaptivereview_card_media', ['cardid' => $cardid]));
    }

    /**
     * Example sentences without a recording are stored, served without a URL, and duplicated.
     */
    public function test_example_without_recording_is_kept(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        $set = repository_manager::create_set('Greek vocabulary', '', 3.0, $adminid, 1000);
        $fetcher = static function (string $url): array {
            return [
                'content' => 'audio bytes',
                'mimetype' => 'audio/mpeg',
                'filename' => basename(parse_url($url, PHP_URL_PATH)),
            ];
        };
        $result = repository_manager::import_cards($set->id, [[
            'question' => 'ἐπί',
            'answer' => 'on',
            'media' => [
                [
                    'role' => 'example',
                    'sortorder' => 1,
                    'url' => '',
                    'textcontent' => 'Ἤγγικεν ἐφ᾽ ὑμᾶς',
                    'translation' => 'The rule of God has come upon you',
                    'transliteration' => '',
                ],
                [
                    'role' => 'example',
                    'sortorder' => 2,
                    'url' => 'https://prod.assets.cerego.com/audio/two.mp3',
                    'textcontent' => 'ὤφθη ἐπὶ ἡμέρας',
                    'translation' => 'he appeared over many days',
                    'transliteration' => '',
                ],
                [
                    'role' => 'pronunciation',
                    'sortorder' => 0,
                    'url' => '',
                    'textcontent' => '',
                    'translation' => '',
                    'transliteration' => '',
                ],
            ],
        ]], $adminid, 1100, $fetcher);

        $this->assertSame(2, $result->mediaimported);
        $card = $DB->get_record_sql(
            'SELECT c.*
               FROM {adaptivereview_cards} c
               JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
              WHERE sc.setid = ?',
            [$set->id],
            MUST_EXIST
        );
        $records = array_values($DB->get_records('adaptivereview_card_media', ['cardid' => $card->id], 'sortorder'));
        $this->assertCount(2, $records);
        $this->assertSame('', $records[0]->filename);
        $this->assertSame('', $records[0]->mimetype);
        $this->assertSame('Ἤγγικεν ἐφ᾽ ὑμᾶς', $records[0]->textcontent);
        $this->assertSame('two.mp3', $records[1]->filename);

        $served = card_media_manager::get_for_client((int) $card->id, 1);
        $this->assertSame('', $served[0]['mediaurl']);
        $this->assertSame('The rule of God has come upon you', $served[0]['translation']);
        $this->assertStringContainsString('media.php', $served[1]['mediaurl']);

        $copy = repository_manager::duplicate_set($set->id, 'Greek copy', $adminid, 1200);
        $copycard = $DB->get_record_sql(
            'SELECT c.*
               FROM {adaptivereview_cards} c
               JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
              WHERE sc.setid = ?',
            [$copy->id]
        );
        $this->assertNotEquals($card->id, $copycard->id);
        $copied = array_values($DB->get_records('adaptivereview_card_media', ['cardid' => $copycard->id], 'sortorder'));
        $this->assertCount(2, $copied);
        $this->assertSame('', $copied[0]->filename);
        $this->assertSame('Ἤγγικεν ἐφ᾽ ὑμᾶς', $copied[0]->textcontent);
        $this->assertSame('two.mp3', $copied[1]->filename);
    }

    /**
     * Repository operations preserve sharing, ordering, and archival rules.
     */
    public function test_repository_authoring_operations(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;

        $set = repository_manager::create_set('Church History', 'Reusable material', 4.0, $adminid, 1000);
        $first = repository_manager::create_card(
            $set->id,
            'Who convened Nicaea?',
            'Constantine',
            '',
            'History',
            $adminid,
            1001
        );
        $second = repository_manager::create_card(
            $set->id,
            'When was Nicaea?',
            'AD 325',
            '',
            'History',
            $adminid,
            1002,
            null,
            'required'
        );

        repository_manager::update_card(
            (int) $first->id,
            (string) $first->question,
            (string) $first->answer,
            '',
            'History',
            $adminid,
            1003,
            'disabled'
        );
        $this->assertSame('disabled', $DB->get_field('adaptivereview_cards', 'quizmode', ['id' => $first->id]));

        repository_manager::move_card($set->id, $second->id, -1);
        $orderedids = $DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$set->id],
            'sortorder ASC, id ASC'
        );
        $this->assertSame([(string) $second->id, (string) $first->id], array_map('strval', $orderedids));

        $copy = repository_manager::duplicate_set($set->id, 'Church History Copy', $adminid, 1100);
        $sourceids = $DB->get_fieldset_select('adaptivereview_set_cards', 'cardid', 'setid = ?', [$set->id]);
        $copyids = $DB->get_fieldset_select('adaptivereview_set_cards', 'cardid', 'setid = ?', [$copy->id]);
        $this->assertCount(2, $copyids);
        $this->assertEmpty(array_intersect($sourceids, $copyids));
        $copiedoptional = $DB->get_record_sql(
            'SELECT c.*
               FROM {adaptivereview_cards} c
               JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
              WHERE sc.setid = :setid AND c.question = :question',
            ['setid' => $copy->id, 'question' => 'When was Nicaea?'],
            MUST_EXIST
        );
        $this->assertSame('optional', $copiedoptional->quizmode);

        repository_manager::remove_card_from_set($set->id, $first->id);
        $this->assertFalse($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $set->id,
            'cardid' => $first->id,
        ]));
        $this->assertEquals(0, $DB->get_field('adaptivereview_cards', 'archived', ['id' => $first->id]));

        repository_manager::archive_card($first->id, $adminid, 1200);
        $this->assertEquals(1, $DB->get_field('adaptivereview_cards', 'archived', ['id' => $first->id]));
        repository_manager::archive_set($copy->id, $adminid, 1201);
        $this->assertEquals(1, $DB->get_field('adaptivereview_sets', 'archived', ['id' => $copy->id]));
    }

    /**
     * A set attached to an activity cannot be archived.
     */
    public function test_cannot_archive_set_in_use(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);

        $this->expectException(\moodle_exception::class);
        repository_manager::archive_set((int) $activity->setid, (int) get_admin()->id);
    }

    /**
     * A shared card keeps one mastery row when used by multiple activities.
     */
    public function test_mastery_follows_shared_card_across_activities(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $firstactivity = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $course->id,
            'name' => 'Shared card source',
            'masterygoal' => 3.0,
        ]);
        $secondactivity = $this->getDataGenerator()->create_module('adaptivereview', [
            'course' => $course->id,
            'name' => 'Shared card consumer',
            'masterygoal' => 4.5,
        ]);

        $cardids = $DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$firstactivity->setid]
        );
        $cardid = reset($cardids);
        $this->assertNotFalse($cardid);
        $card = $DB->get_record('adaptivereview_cards', ['id' => $cardid], '*', MUST_EXIST);
        $DB->insert_record('adaptivereview_set_cards', (object) [
            'setid' => $secondactivity->setid,
            'cardid' => $cardid,
            'sortorder' => 99,
            'timecreated' => time(),
        ]);

        $session = review_manager::start_session(
            (int) $firstactivity->id,
            (int) $student->id,
            review_manager::MODE_NEW,
            1000000
        );
        review_manager::record_attempt($session, $card, review_manager::RESPONSE_KNOW, 1000010);

        $this->assertEquals(1, $DB->count_records('adaptivereview_mastery', [
            'userid' => $student->id,
            'cardid' => $cardid,
        ]));
        $this->assertTrue($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $firstactivity->setid,
            'cardid' => $cardid,
        ]));
        $this->assertTrue($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $secondactivity->setid,
            'cardid' => $cardid,
        ]));

        $this->assertEquals(3.0, (float) $firstactivity->masterygoal);
        $this->assertEquals(4.5, (float) $secondactivity->masterygoal);
    }

    /**
     * Archiving hides a card without destroying mastery or retrieval history.
     */
    public function test_archiving_card_preserves_history(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);
        $cardids = $DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$activity->setid],
            'sortorder ASC'
        );
        $card = $DB->get_record('adaptivereview_cards', ['id' => reset($cardids)], '*', MUST_EXIST);

        $session = review_manager::start_session(
            (int) $activity->id,
            (int) $student->id,
            review_manager::MODE_NEW,
            1000000
        );
        review_manager::record_attempt($session, $card, review_manager::RESPONSE_KNOW, 1000010);
        repository_manager::archive_card((int) $card->id, (int) get_admin()->id, 1000020);

        $this->assertTrue($DB->record_exists('adaptivereview_set_cards', [
            'setid' => $activity->setid,
            'cardid' => $card->id,
        ]));
        $this->assertTrue($DB->record_exists('adaptivereview_mastery', [
            'userid' => $student->id,
            'cardid' => $card->id,
        ]));
        $this->assertEquals(1, $DB->count_records('adaptivereview_sessions'));
        $this->assertEquals(1, $DB->count_records('adaptivereview_attempts'));
        $summary = student_summary::get((int) $activity->id, (int) $student->id, 1000030);
        $this->assertEquals(4, $summary->totalcards);
    }

    /**
     * Students can study but only system repository authors can edit globally.
     */
    public function test_repository_capability_and_student_visibility(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $activity = $this->getDataGenerator()->create_module('adaptivereview', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('adaptivereview', $activity->id, $course->id, false, MUST_EXIST);
        $modulecontext = \context_module::instance($cm->id);
        $systemcontext = \context_system::instance();

        $this->assertTrue(has_capability('mod/adaptivereview:view', $modulecontext, $student));
        $this->assertFalse(has_capability('moodle/course:manageactivities', $modulecontext, $student));
        $this->assertFalse(has_capability('mod/adaptivereview:manageglobalrepository', $systemcontext, $student));
        $this->assertTrue(has_capability('moodle/course:manageactivities', $modulecontext, $teacher));
        $this->assertFalse(has_capability('mod/adaptivereview:manageglobalrepository', $systemcontext, $teacher));

        $manager = $this->getDataGenerator()->create_user();
        $managerrole = $DB->get_record('role', ['shortname' => 'manager'], '*', MUST_EXIST);
        role_assign($managerrole->id, $manager->id, $systemcontext->id);
        $this->assertTrue(has_capability('mod/adaptivereview:manageglobalrepository', $systemcontext, $manager));
    }
}
