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
 * External service definitions for Adaptive Review.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_adaptivereview;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_adaptivereview\local\card_media_manager;
use mod_adaptivereview\local\grade_manager;
use mod_adaptivereview\local\review_manager;
use mod_adaptivereview\local\review_queue_policy;
use mod_adaptivereview\local\student_summary;

/**
 * Exposes the student review service endpoints.
 */
class external extends external_api {
    /**
     * Describe parameters for retrieving dashboard counts.
     *
     * @return external_function_parameters
     */
    public static function get_box_counts_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The adaptivereview instance id'),
        ]);
    }

    /**
     * Retrieve dashboard card counts for a student.
     *
     * @param int $instanceid Activity instance ID.
     * @return array Dashboard counts.
     */
    public static function get_box_counts($instanceid) {
        global $USER;

        $params = self::validate_parameters(self::get_box_counts_parameters(), [
            'instanceid' => $instanceid,
        ]);

        $cm = get_coursemodule_from_instance('adaptivereview', $params['instanceid']);
        if (!$cm) {
            throw new \moodle_exception('invalidcoursemodule');
        }
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $summary = student_summary::get((int) $params['instanceid'], (int) $USER->id);

        return [
            ['box_number' => 0, 'count' => $summary->duecount],
            ['box_number' => 1, 'count' => $summary->newcount],
            ['box_number' => 2, 'count' => $summary->recentcount],
            ['box_number' => 3, 'count' => $summary->totalcards],
        ];
    }

    /**
     * Describe the dashboard-count response.
     *
     * @return external_multiple_structure
     */
    public static function get_box_counts_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'box_number' => new external_value(PARAM_INT, 'The review category number'),
                'count' => new external_value(PARAM_INT, 'The number of cards in this category'),
            ])
        );
    }

    /**
     * Describe parameters for retrieving the student summary.
     *
     * @return external_function_parameters
     */
    public static function get_student_summary_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The Adaptive Review instance ID'),
        ]);
    }

    /**
     * Retrieve the authoritative student summary.
     *
     * @param int $instanceid Activity instance ID.
     * @return array Student summary values.
     */
    public static function get_student_summary($instanceid) {
        global $USER;

        $params = self::validate_parameters(self::get_student_summary_parameters(), [
            'instanceid' => $instanceid,
        ]);
        $cm = get_coursemodule_from_instance('adaptivereview', $params['instanceid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $summary = student_summary::get((int) $params['instanceid'], (int) $USER->id);

        return (array) $summary;
    }

    /**
     * Describe the student-summary response.
     *
     * @return external_single_structure
     */
    public static function get_student_summary_returns() {
        return new external_single_structure([
            'duecount' => new external_value(PARAM_INT, 'Cards currently due'),
            'newcount' => new external_value(PARAM_INT, 'Unstarted cards in the selected set'),
            'recentcount' => new external_value(PARAM_INT, 'Learned cards not currently due'),
            'totalcards' => new external_value(PARAM_INT, 'Active cards in the selected set'),
            'setmastery' => new external_value(PARAM_FLOAT, 'Average lifelong mastery across the set'),
            'masterygoal' => new external_value(PARAM_FLOAT, 'Activity-specific mastery goal'),
            'progresspercent' => new external_value(PARAM_FLOAT, 'Set mastery as a percentage of the goal, capped at 100'),
            'cardsatgoal' => new external_value(PARAM_INT, 'Cards at or above the activity goal'),
            'newavailable' => new external_value(PARAM_BOOL, 'Whether new-card review may begin'),
        ]);
    }

    /**
     * Describe parameters for retrieving cards by dashboard category.
     *
     * @return external_function_parameters
     */
    public static function get_cards_by_box_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The adaptivereview instance id'),
            'boxnumber' => new external_value(PARAM_INT, 'The review category number'),
        ]);
    }

    /**
     * Retrieve cards for a dashboard category.
     *
     * @param int $instanceid Activity instance ID.
     * @param int $boxnumber Dashboard category number.
     * @return array Card records prepared for the client.
     */
    public static function get_cards_by_box($instanceid, $boxnumber) {
        global $DB, $USER;

        $params = self::validate_parameters(self::get_cards_by_box_parameters(), [
            'instanceid' => $instanceid,
            'boxnumber' => $boxnumber,
        ]);

        $cm = get_coursemodule_from_instance('adaptivereview', $params['instanceid']);
        if (!$cm) {
            throw new \moodle_exception('invalidcoursemodule');
        }
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $box = $params['boxnumber'];
        if ($box < 0 || $box > 3) {
            throw new \moodle_exception('invalidparameter');
        }

        $userid = $USER->id;
        $instanceid = $params['instanceid'];
        $now = time();

        $adaptivereview = $DB->get_record(
            'adaptivereview',
            ['id' => $instanceid],
            'itemorder, setid, masterygoal',
            MUST_EXIST
        );
        $orderby = ($adaptivereview->itemorder == 1) ? "ORDER BY sc.sortorder ASC, c.id ASC" : "";

        $select = "SELECT c.*,
                        COALESCE(p.masteryscore, 0) AS masteryscore,
                        COALESCE(p.requiredintervaldays, 0) AS requiredintervaldays,
                        COALESCE(p.nextreviewdate, 0) AS nextreviewdate,
                        COALESCE(p.lastreviewdate, 0) AS lastreviewdate";

        if ($box == 0) {
            $sql = "$select
                    FROM {adaptivereview_cards} c
                    JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
                    JOIN {adaptivereview_mastery} p
                        ON c.id = p.cardid
                    WHERE sc.setid = :setid
                    AND c.archived = 0
                    AND p.userid = :userid
                    AND p.nextreviewdate > 0
                    AND p.nextreviewdate <= :now
                    $orderby";

            $cards = $DB->get_records_sql($sql, [
                'userid' => $userid,
                'setid' => $adaptivereview->setid,
                'now' => $now,
            ]);
        } else if ($box == 1) {
            $sql = "$select
                    FROM {adaptivereview_cards} c
                    JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
                LEFT JOIN {adaptivereview_mastery} p
                        ON c.id = p.cardid AND p.userid = :userid
                    WHERE sc.setid = :setid
                    AND c.archived = 0
                    AND p.id IS NULL
                    $orderby";

            $cards = $DB->get_records_sql($sql, [
                'userid' => $userid,
                'setid' => $adaptivereview->setid,
            ]);

            if (review_queue_policy::due_count($instanceid, $userid, $now) > 0) {
                $cards = [];
            }
        } else if ($box == 2) {
            $sql = "$select
                    FROM {adaptivereview_cards} c
                    JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
                    JOIN {adaptivereview_mastery} p
                        ON c.id = p.cardid
                    WHERE sc.setid = :setid
                    AND c.archived = 0
                    AND p.userid = :userid
                    AND p.lastreviewdate > 0
                    AND p.nextreviewdate > :now
                    $orderby";

            $cards = $DB->get_records_sql($sql, [
                'userid' => $userid,
                'setid' => $adaptivereview->setid,
                'now' => $now,
            ]);
        } else {
            $sql = "$select
                    FROM {adaptivereview_cards} c
                    JOIN {adaptivereview_set_cards} sc ON sc.cardid = c.id
                LEFT JOIN {adaptivereview_mastery} p
                        ON c.id = p.cardid AND p.userid = :userid
                    WHERE sc.setid = :setid
                    AND c.archived = 0
                    $orderby";

            $cards = $DB->get_records_sql($sql, [
                'userid' => $userid,
                'setid' => $adaptivereview->setid,
            ]);
        }

        $result = [];
        foreach ($cards as $card) {
            $masteryscore = min(
                review_manager::MAX_MASTERY,
                max(0.0, (float) $card->masteryscore)
            );
            $resolve = function ($text) {
                if (preg_match('/^##(demo_[a-z0-9]+)##$/', $text, $m)) {
                    return get_string($m[1], 'mod_adaptivereview');
                }
                return $text;
            };
            $media = card_media_manager::get_for_client((int) $card->id, (int) $instanceid);
            $source = json_decode((string) ($card->sourcejson ?? ''), true);
            $source = is_array($source) ? $source : [];
            $sourcerow = $source['rows'][0] ?? [];
            $correctanswers = [];
            foreach ($source['correctanswers'] ?? [] as $correctanswer) {
                $correctanswers[\core_text::strtolower(trim(strip_tags((string) $correctanswer)))] = true;
            }
            $distractors = [];
            foreach ($source['distractors'] ?? [] as $distractor) {
                $distractorkey = \core_text::strtolower(trim(strip_tags((string) ($distractor['text'] ?? ''))));
                if ($distractorkey !== '' && isset($correctanswers[$distractorkey])) {
                    continue;
                }
                $imageurl = '';
                foreach ($media as $mediaitem) {
                    if (
                        $mediaitem['role'] === 'distractorimage' &&
                        $mediaitem['sortorder'] === (int) ($distractor['sortorder'] ?? 0)
                    ) {
                        $imageurl = $mediaitem['mediaurl'];
                        break;
                    }
                }
                $distractors[] = [
                    'text' => (string) ($distractor['text'] ?? ''),
                    'imageurl' => $imageurl,
                    'side' => (string) ($distractor['side'] ?? ''),
                    'sortorder' => (int) ($distractor['sortorder'] ?? 0),
                ];
            }
            $itemtype = (string) ($source['itemtype'] ?? '');
            $quiztype = strtolower((string) (
                $sourcerow['quiz_type'] ??
                $sourcerow['interaction_type'] ??
                $sourcerow['assessment_type'] ??
                ''
            ));
            $hasspellingquiz = in_array($quiztype, ['spell', 'spelling', 'typed', 'typing'], true);
            $interaction = $distractors ? 'multiplechoice' : ($hasspellingquiz ? 'typed' : 'recall');
            $result[] = [
                'id' => $card->id,
                'question' => $resolve($card->question),
                'answer' => $resolve($card->answer),
                'hint' => $resolve($card->hint ? $card->hint : ''),
                'category' => $card->category ? $card->category : '',
                'media' => $media,
                'sourceitemtype' => $itemtype,
                'interaction' => $interaction,
                'quizmode' => (string) ($card->quizmode ?? 'optional'),
                'anchorquestion' => (string) ($sourcerow['anchor_question'] ?? ''),
                'associationquestion' => (string) ($sourcerow['association_question'] ?? ''),
                'associationlabel' => (string) ($sourcerow['association_label'] ?? ''),
                'typedquestion' => $hasspellingquiz ? (string) ($sourcerow['association_text'] ?? '') : '',
                'typedanswer' => $hasspellingquiz ? (string) ($sourcerow['anchor_text'] ?? '') : '',
                'distractors' => $distractors,
                'masteryscore' => round($masteryscore, 1),
                'progresspercent' => round(min(
                    100.0,
                    ($masteryscore / max(0.1, (float) $adaptivereview->masterygoal)) * 100
                ), 1),
                'atgoal' => $masteryscore >= (float) $adaptivereview->masterygoal,
                'requiredintervaldays' => (int)$card->requiredintervaldays,
                'nextreviewdate' => (int)$card->nextreviewdate,
                'lastreviewdate' => (int)$card->lastreviewdate,
            ];
        }

        if ($adaptivereview->itemorder == 0 && $box != 3) {
            shuffle($result);
        }

        return array_values($result);
    }

    /**
     * Describe the card-list response.
     *
     * @return external_multiple_structure
     */
    public static function get_cards_by_box_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Card ID'),
                'question' => new external_value(PARAM_RAW, 'Question HTML'),
                'answer' => new external_value(PARAM_RAW, 'Answer HTML'),
                'hint' => new external_value(PARAM_RAW, 'Optional hint HTML', VALUE_OPTIONAL),
                'category' => new external_value(PARAM_TEXT, 'Optional category', VALUE_OPTIONAL),
                'sourceitemtype' => new external_value(PARAM_ALPHANUMEXT, 'Imported source item type'),
                'interaction' => new external_value(PARAM_ALPHA, 'Learner interaction type'),
                'quizmode' => new external_value(PARAM_ALPHA, 'Available or disabled quiz policy'),
                'anchorquestion' => new external_value(PARAM_RAW, 'Optional source anchor question'),
                'associationquestion' => new external_value(PARAM_RAW, 'Optional source association question'),
                'associationlabel' => new external_value(PARAM_TEXT, 'Optional source association label'),
                'typedquestion' => new external_value(PARAM_RAW, 'Typed-answer prompt'),
                'typedanswer' => new external_value(PARAM_RAW, 'Typed-answer correct response'),
                'distractors' => new external_multiple_structure(
                    new external_single_structure([
                        'text' => new external_value(PARAM_RAW, 'Distractor text'),
                        'imageurl' => new external_value(PARAM_URL, 'Optional distractor image URL'),
                        'side' => new external_value(PARAM_ALPHA, 'Original Cerego side'),
                        'sortorder' => new external_value(PARAM_INT, 'Distractor display order'),
                    ])
                ),
                'media' => new external_multiple_structure(
                    new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Media ID'),
                        'role' => new external_value(PARAM_ALPHA, 'Media role'),
                        'sortorder' => new external_value(PARAM_INT, 'Display order'),
                        'textcontent' => new external_value(PARAM_RAW, 'Example sentence HTML'),
                        'translation' => new external_value(PARAM_RAW, 'Example translation HTML'),
                        'transliteration' => new external_value(PARAM_TEXT, 'Optional transliteration'),
                        'mimetype' => new external_value(PARAM_TEXT, 'Stored media MIME type'),
                        'mediaurl' => new external_value(PARAM_URL, 'Authenticated Moodle media URL, empty when there is no recording'),
                    ])
                ),
                'masteryscore' => new external_value(PARAM_FLOAT, 'Current mastery score'),
                'progresspercent' => new external_value(PARAM_FLOAT, 'Progress toward this activity goal'),
                'atgoal' => new external_value(PARAM_BOOL, 'Whether this card has reached the activity goal'),
                'requiredintervaldays' => new external_value(PARAM_INT, 'Required interval days'),
                'nextreviewdate' => new external_value(PARAM_INT, 'Next review timestamp'),
                'lastreviewdate' => new external_value(PARAM_INT, 'Last review timestamp'),
            ])
        );
    }

    /**
     * Describe parameters for starting a review session.
     *
     * @return external_function_parameters
     */
    public static function start_review_session_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The Adaptive Review instance ID'),
            'mode' => new external_value(PARAM_ALPHA, 'Review mode: due, new, or early'),
        ]);
    }

    /**
     * Start a server-owned review session.
     *
     * @param int $instanceid Activity instance ID.
     * @param string $mode Review mode.
     * @return array Opaque session key.
     */
    public static function start_review_session($instanceid, $mode) {
        global $USER;

        $params = self::validate_parameters(self::start_review_session_parameters(), [
            'instanceid' => $instanceid,
            'mode' => $mode,
        ]);

        $cm = get_coursemodule_from_instance('adaptivereview', $params['instanceid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $session = review_manager::start_session($params['instanceid'], $USER->id, $params['mode']);

        return ['sessionkey' => $session->sessionkey];
    }

    /**
     * Describe the start-session response.
     *
     * @return external_single_structure
     */
    public static function start_review_session_returns() {
        return new external_single_structure([
            'sessionkey' => new external_value(PARAM_ALPHANUM, 'Opaque review session key'),
        ]);
    }

    /**
     * Describe parameters for completing a review session.
     *
     * @return external_function_parameters
     */
    public static function complete_review_session_parameters() {
        return new external_function_parameters([
            'sessionkey' => new external_value(PARAM_ALPHANUM, 'Opaque review session key'),
        ]);
    }

    /**
     * Complete a review session owned by the current user.
     *
     * @param string $sessionkey Opaque review session key.
     * @return array Success response.
     */
    public static function complete_review_session($sessionkey) {
        global $USER;

        $params = self::validate_parameters(self::complete_review_session_parameters(), [
            'sessionkey' => $sessionkey,
        ]);
        review_manager::complete_session($params['sessionkey'], $USER->id);

        return ['success' => true];
    }

    /**
     * Describe the complete-session response.
     *
     * @return external_single_structure
     */
    public static function complete_review_session_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success indicator'),
        ]);
    }

    /**
     * Describe parameters for submitting an answer.
     *
     * @return external_function_parameters
     */
    public static function submit_answer_parameters() {
        return new external_function_parameters([
            'cardid' => new external_value(PARAM_INT, 'The card ID'),
            'response' => new external_value(PARAM_ALPHA, 'Learner response: know or notyet'),
            'sessionkey' => new external_value(PARAM_ALPHANUM, 'Opaque review session key'),
        ]);
    }

    /**
     * Record a student's answer in the active review session.
     *
     * @param int $cardid Global card ID.
     * @param string $response Learner response.
     * @param string $sessionkey Opaque review session key.
     * @return array Attempt and mastery result.
     */
    public static function submit_answer($cardid, $response, $sessionkey) {
        global $DB, $USER;

        $params = self::validate_parameters(self::submit_answer_parameters(), [
            'cardid' => $cardid,
            'response' => $response,
            'sessionkey' => $sessionkey,
        ]);

        $session = review_manager::get_active_session($params['sessionkey'], $USER->id);
        $adaptivereview = $DB->get_record('adaptivereview', ['id' => $session->adaptivereviewid], '*', MUST_EXIST);
        $card = $DB->get_record('adaptivereview_cards', ['id' => $params['cardid'], 'archived' => 0], '*', MUST_EXIST);
        if (
            !$DB->record_exists('adaptivereview_set_cards', [
                'setid' => $adaptivereview->setid,
                'cardid' => $card->id,
            ])
        ) {
            throw new \moodle_exception('invalidrecord');
        }
        $course = $DB->get_record('course', ['id' => $adaptivereview->course], '*', MUST_EXIST);

        $cmraw = get_coursemodule_from_instance('adaptivereview', $adaptivereview->id, $course->id, false, MUST_EXIST);
        $modinfo = get_fast_modinfo($course);
        $cm = $modinfo->get_cm($cmraw->id);
        $context = \context_module::instance($cm->id);

        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $attempt = review_manager::record_attempt($session, $card, $params['response']);
        grade_manager::update_user_grades_for_card((int) $card->id, (int) $USER->id);

        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) && $cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $USER->id);
        }

        return [
            'success' => true,
            'attemptnumber' => $attempt->attemptnumber,
            'masteryeligible' => (bool) $attempt->masteryeligible,
            'masterybefore' => (float) $attempt->masterybefore,
            'masterygain' => (float) $attempt->masterygain,
            'masteryafter' => (float) $attempt->masteryafter,
            'nextreviewdate' => (int) $attempt->nextreviewdate,
        ];
    }

    /**
     * Describe the answer-submission response.
     *
     * @return external_single_structure
     */
    public static function submit_answer_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success indicator'),
            'attemptnumber' => new external_value(PARAM_INT, 'Attempt number for this card in the session'),
            'masteryeligible' => new external_value(PARAM_BOOL, 'Whether the attempt may affect mastery'),
            'masterybefore' => new external_value(PARAM_FLOAT, 'Mastery before the attempt'),
            'masterygain' => new external_value(PARAM_FLOAT, 'Mastery gain applied'),
            'masteryafter' => new external_value(PARAM_FLOAT, 'Mastery after the attempt'),
            'nextreviewdate' => new external_value(PARAM_INT, 'Resulting next review timestamp'),
        ]);
    }

    /**
     * Describe parameters for resetting progress.
     *
     * @return external_function_parameters
     */
    public static function reset_progress_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The adaptivereview instance id'),
        ]);
    }

    /**
     * Reset the current user's mastery for cards in an activity set.
     *
     * @param int $instanceid Activity instance ID.
     * @return array Success response and reset count.
     */
    public static function reset_progress($instanceid) {
        global $DB, $USER;

        $params = self::validate_parameters(self::reset_progress_parameters(), [
            'instanceid' => $instanceid,
        ]);

        $adaptivereview = $DB->get_record('adaptivereview', ['id' => $params['instanceid']], '*', MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $adaptivereview->course], '*', MUST_EXIST);

        $cmraw = get_coursemodule_from_instance('adaptivereview', $params['instanceid'], $course->id, false, MUST_EXIST);
        $modinfo = get_fast_modinfo($course);
        $cm = $modinfo->get_cm($cmraw->id);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        $cardids = $DB->get_fieldset_select(
            'adaptivereview_set_cards',
            'cardid',
            'setid = ?',
            [$adaptivereview->setid]
        );

        $resetcount = 0;

        if (!empty($cardids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($cardids, SQL_PARAMS_QM);

            $select = "userid = ? AND cardid $insql";
            $deleteparams = array_merge([$USER->id], $inparams);

            $resetcount = $DB->count_records_select('adaptivereview_mastery', $select, $deleteparams);
            $DB->delete_records_select('adaptivereview_mastery', $select, $deleteparams);
        }

        if ($cardids) {
            grade_manager::update_user_grades_for_cards($cardids, (int) $USER->id);
        } else {
            grade_manager::update_grades($adaptivereview, (int) $USER->id);
        }

        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) && $cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $USER->id);
        }

        return [
            'success' => true,
            'reset_count' => $resetcount,
        ];
    }

    /**
     * Describe the reset-progress response.
     *
     * @return external_single_structure
     */
    public static function reset_progress_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success indicator'),
            'reset_count' => new external_value(PARAM_INT, 'Number of cards reset'),
        ]);
    }

    /**
     * Describe parameters for saving the learner's optional-quiz preference.
     *
     * @return external_function_parameters
     */
    public static function set_optional_quizzes_parameters() {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The Adaptive Review instance ID'),
            'enabled' => new external_value(PARAM_BOOL, 'Whether optional quizzes are enabled'),
        ]);
    }

    /**
     * Save the current learner's optional-quiz preference.
     *
     * @param int $instanceid Activity instance ID used for access validation.
     * @param bool $enabled Whether optional quizzes are enabled.
     * @return array Saved preference.
     */
    public static function set_optional_quizzes($instanceid, $enabled) {
        global $DB, $USER;

        $params = self::validate_parameters(self::set_optional_quizzes_parameters(), [
            'instanceid' => $instanceid,
            'enabled' => $enabled,
        ]);
        $adaptivereview = $DB->get_record('adaptivereview', ['id' => $params['instanceid']], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('adaptivereview', $adaptivereview->id, $adaptivereview->course, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/adaptivereview:view', $context);

        set_user_preference(
            'mod_adaptivereview_optional_quizzes',
            $params['enabled'] ? 1 : 0,
            $USER->id
        );

        return [
            'success' => true,
            'enabled' => (bool) $params['enabled'],
        ];
    }

    /**
     * Describe the saved optional-quiz preference.
     *
     * @return external_single_structure
     */
    public static function set_optional_quizzes_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success indicator'),
            'enabled' => new external_value(PARAM_BOOL, 'Saved optional-quiz preference'),
        ]);
    }
}
