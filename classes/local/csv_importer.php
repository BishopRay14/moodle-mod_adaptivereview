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

namespace mod_adaptivereview\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Parse and validate CSV card imports before any repository data changes.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class csv_importer {
    /** Maximum accepted upload size. */
    public const MAX_FILE_SIZE = 2097152;

    /** Maximum number of non-empty data rows in one import. */
    public const MAX_ROWS = 500;

    /**
     * Parse a CSV document.
     *
     * Header names are case-insensitive. Question and Answer are required;
     * Hint, Category, and Quiz mode are optional. Comma, semicolon, and tab delimiters
     * are supported.
     *
     * @param string $content Raw CSV file content.
     * @return array{cards: array, errors: array}
     */
    public static function parse(string $content): array {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (trim($content) === '') {
            return ['cards' => [], 'errors' => [['code' => 'emptyfile']]];
        }

        if (self::is_cerego_csv($content)) {
            return self::parse_cerego($content);
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return ['cards' => [], 'errors' => [['code' => 'unreadable']]];
        }
        fwrite($handle, $content);
        rewind($handle);

        $firstline = fgets($handle);
        if ($firstline === false) {
            fclose($handle);
            return ['cards' => [], 'errors' => [['code' => 'emptyfile']]];
        }
        $delimiter = self::detect_delimiter($firstline);
        rewind($handle);
        $headers = fgetcsv($handle, 0, $delimiter, '"', '');
        if ($headers === false) {
            fclose($handle);
            return ['cards' => [], 'errors' => [['code' => 'invalidheader']]];
        }

        $columns = [];
        foreach ($headers as $index => $header) {
            $name = strtolower(trim((string) $header));
            if (
                in_array($name, ['question', 'answer', 'hint', 'category', 'quiz mode', 'quizmode'], true)
                && !isset($columns[$name])
            ) {
                $columns[$name] = $index;
            }
        }
        $missing = array_values(array_diff(['question', 'answer'], array_keys($columns)));
        if ($missing) {
            fclose($handle);
            return [
                'cards' => [],
                'errors' => [[
                    'code' => 'missingcolumns',
                    'columns' => implode(', ', array_map('ucfirst', $missing)),
                ]],
            ];
        }

        $cards = [];
        $errors = [];
        $rownumber = 1;
        $datarows = 0;
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rownumber++;
            if (self::row_is_empty($row)) {
                continue;
            }
            $datarows++;
            if ($datarows > self::MAX_ROWS) {
                $errors[] = ['code' => 'toomanyrows', 'limit' => self::MAX_ROWS];
                break;
            }

            $question = trim((string) ($row[$columns['question']] ?? ''));
            $answer = trim((string) ($row[$columns['answer']] ?? ''));
            if ($question === '' || $answer === '') {
                $errors[] = ['code' => 'missingvalue', 'row' => $rownumber];
                continue;
            }
            $quizcolumn = $columns['quiz mode'] ?? $columns['quizmode'] ?? null;
            $quizmode = $quizcolumn === null ? 'optional' : strtolower(trim((string) ($row[$quizcolumn] ?? '')));
            if ($quizmode === 'required') {
                $quizmode = 'optional';
            }
            if (!in_array($quizmode, ['optional', 'disabled'], true)) {
                $quizmode = 'optional';
            }
            $cards[] = [
                'row' => $rownumber,
                'question' => $question,
                'answer' => $answer,
                'hint' => isset($columns['hint']) ? trim((string) ($row[$columns['hint']] ?? '')) : '',
                'category' => isset($columns['category']) ? trim((string) ($row[$columns['category']] ?? '')) : '',
                'quizmode' => $quizmode,
            ];
        }
        fclose($handle);

        if (!$cards && !$errors) {
            $errors[] = ['code' => 'nocards'];
        }

        return ['cards' => $cards, 'errors' => $errors];
    }

    /**
     * Select the delimiter that produces the most header fields.
     *
     * @param string $headerline First line of the CSV file.
     * @return string
     */
    private static function detect_delimiter(string $headerline): string {
        $bestdelimiter = ',';
        $bestcount = 0;
        foreach ([',', ';', "\t"] as $delimiter) {
            $fields = str_getcsv($headerline, $delimiter, '"', '');
            if (count($fields) > $bestcount) {
                $bestcount = count($fields);
                $bestdelimiter = $delimiter;
            }
        }
        return $bestdelimiter;
    }

    /**
     * Determine whether a parsed row contains no values.
     *
     * @param array $row Parsed CSV row.
     * @return bool
     */
    private static function row_is_empty(array $row): bool {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Detect a supported Cerego set export.
     *
     * @param string $content Raw CSV content.
     * @return bool
     */
    private static function is_cerego_csv(string $content): bool {
        $firstline = strtok($content, "\r\n");
        if ($firstline === false) {
            return false;
        }
        $headers = array_map('strtolower', array_map('trim', str_getcsv($firstline, ',', '"', '')));
        return in_array('item_type', $headers, true)
            && in_array('anchor_text', $headers, true)
            && in_array('association_text', $headers, true);
    }

    /**
     * Parse a Cerego export into review cards and structured media.
     *
     * The signed Cerego URLs are retained only in the one-hour confirmation
     * preview. The media manager copies each file into Moodle on confirmation.
     *
     * @param string $content Raw CSV content.
     * @return array{cards: array, errors: array}
     */
    private static function parse_cerego(string $content): array {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return ['cards' => [], 'errors' => [['code' => 'unreadable']]];
        }
        fwrite($handle, $content);
        rewind($handle);
        $headers = fgetcsv($handle, 0, ',', '"', '');
        if ($headers === false) {
            fclose($handle);
            return ['cards' => [], 'errors' => [['code' => 'invalidheader']]];
        }
        $columns = [];
        foreach ($headers as $index => $header) {
            $columns[strtolower(trim((string) $header))] = $index;
        }
        $value = static function (array $row, string $name) use ($columns): string {
            return isset($columns[$name]) ? trim((string) ($row[$columns[$name]] ?? '')) : '';
        };

        $singles = [];
        $groups = [];
        $errors = [];
        $rownumber = 1;
        $datarows = 0;
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rownumber++;
            if (self::row_is_empty($row)) {
                continue;
            }
            $datarows++;
            if ($datarows > self::MAX_ROWS) {
                $errors[] = ['code' => 'toomanyrows', 'limit' => self::MAX_ROWS];
                break;
            }
            $type = strtolower($value($row, 'item_type'));
            if (
                !in_array(
                    $type,
                    [
                    'association',
                    'passage',
                    'question_and_answer',
                    'region',
                    'sequence',
                    'vocabulary',
                    ],
                    true
                )
            ) {
                $errors[] = ['code' => 'unsupportedceregoitem', 'row' => $rownumber];
                continue;
            }
            $question = $value($row, 'anchor_text');
            $answer = $value($row, 'association_text');
            if (($question === '' && $type !== 'region') || $answer === '') {
                $errors[] = ['code' => 'missingvalue', 'row' => $rownumber];
                continue;
            }

            $media = self::cerego_primary_media($row, $value);
            $distractors = self::cerego_distractors($row, $value);
            foreach ($distractors as $distractor) {
                if ($distractor['imageurl'] !== '' && !self::valid_cerego_media_url($distractor['imageurl'])) {
                    $errors[] = ['code' => 'invalidceregourl', 'row' => $rownumber];
                }
            }
            for ($number = 1; $number <= 2; $number++) {
                $sentence = $value($row, 'sentence_' . $number . '_text');
                $translation = $value($row, 'sentence_' . $number . '_translation');
                $sound = $value($row, 'sentence_' . $number . '_sound');
                if ($sentence === '' && $translation === '' && $sound === '') {
                    continue;
                }
                // The sentence itself is the only required part. A translation or recording
                // may be missing in Cerego, and the sentence is still worth keeping.
                if ($sentence === '') {
                    $errors[] = ['code' => 'incompleteceregoexample', 'row' => $rownumber];
                    continue;
                }
                $media[] = [
                    'role' => 'example',
                    'sortorder' => $number,
                    'url' => $sound,
                    'textcontent' => $sentence,
                    'translation' => $translation,
                    'transliteration' => $value($row, 'sentence_' . $number . '_transliteration'),
                ];
            }
            foreach ($media as $item) {
                if ($item['url'] !== '' && !self::valid_cerego_media_url($item['url'])) {
                    $errors[] = ['code' => 'invalidceregourl', 'row' => $rownumber];
                }
            }

            if ($type === 'passage') {
                $blanked = preg_replace('/' . preg_quote($answer, '/') . '/iu', '_____', $question, 1);
                $question = $blanked === null ? $question : $blanked;
            }
            $card = [
                'row' => $rownumber,
                'question' => $question,
                'answer' => $answer,
                'hint' => '',
                'category' => self::cerego_category($type),
                'media' => $media,
                'sourceformat' => 'cerego_' . $type,
                'source' => [
                    'format' => 'cerego',
                    'itemtype' => $type,
                    'rows' => [self::cerego_source_row($row, $columns)],
                    'distractors' => $distractors,
                ],
            ];

            if (in_array($type, ['question_and_answer', 'sequence', 'region'], true)) {
                $groupkey = self::cerego_group_key($type, $question, $value($row, 'anchor_image'));
                if (!isset($groups[$groupkey])) {
                    $groups[$groupkey] = $card + ['type' => $type, 'answers' => []];
                    if ($type === 'region') {
                        $groups[$groupkey]['question'] = get_string('ceregoregionquestion', 'mod_adaptivereview');
                    }
                } else {
                    $groups[$groupkey]['media'] = array_merge($groups[$groupkey]['media'], $media);
                    $groups[$groupkey]['source']['rows'][] = self::cerego_source_row($row, $columns);
                    $groups[$groupkey]['source']['distractors'] = array_merge(
                        $groups[$groupkey]['source']['distractors'],
                        $distractors
                    );
                }
                $groups[$groupkey]['answers'][] = $answer;
                continue;
            }
            $singles[] = self::finalize_cerego_card($card, [$answer]);
        }
        fclose($handle);

        $cards = $singles;
        foreach ($groups as $group) {
            $answers = $group['answers'];
            if ($group['type'] === 'question_and_answer' && count($answers) === 1) {
                $group['answer'] = reset($answers);
            } else {
                $tag = $group['type'] === 'question_and_answer' ? 'ul' : 'ol';
                $items = array_map(static function (string $answer): string {
                    return '<li>' . htmlspecialchars($answer, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
                }, $answers);
                $group['answer'] = '<' . $tag . '>' . implode('', $items) . '</' . $tag . '>';
            }
            unset($group['type'], $group['answers']);
            $cards[] = self::finalize_cerego_card($group, $answers);
        }
        usort($cards, static function (array $first, array $second): int {
            return $first['row'] <=> $second['row'];
        });
        if (!$cards && !$errors) {
            $errors[] = ['code' => 'nocards'];
        }
        return ['cards' => $cards, 'errors' => $errors];
    }

    /**
     * Build media descriptors shared by Cerego item types.
     *
     * @param array $row CSV row.
     * @param callable $value Column accessor.
     * @return array
     */
    private static function cerego_primary_media(array $row, callable $value): array {
        $definitions = [
            ['anchor_sound', 'pronunciation'],
            ['association_sound', 'answeraudio'],
            ['anchor_image', 'questionimage'],
            ['association_image', 'answerimage'],
        ];
        $media = [];
        foreach ($definitions as [$column, $role]) {
            $url = $value($row, $column);
            if ($url === '') {
                continue;
            }
            $media[] = [
                'role' => $role,
                'sortorder' => 0,
                'url' => $url,
                'textcontent' => '',
                'translation' => '',
                'transliteration' => $role === 'pronunciation' ? $value($row, 'anchor_transliteration') : '',
            ];
        }
        return $media;
    }

    /**
     * Collect every text or image distractor from either Cerego side.
     *
     * @param array $row CSV row.
     * @param callable $value Column accessor.
     * @return array
     */
    private static function cerego_distractors(array $row, callable $value): array {
        $distractors = [];
        foreach (['anchor', 'association'] as $side) {
            for ($number = 1; $number <= 5; $number++) {
                $text = $value($row, $side . '_distractor_' . $number . '_text');
                $image = $value($row, $side . '_distractor_' . $number . '_image');
                if ($text === '' && $image === '') {
                    continue;
                }
                $distractors[] = [
                    'side' => $side,
                    'sourceindex' => $number,
                    'text' => $text,
                    'imageurl' => $image,
                ];
            }
        }
        return $distractors;
    }

    /**
     * Preserve all non-media source values from one Cerego CSV row.
     *
     * Signed media URLs are intentionally excluded because their files are
     * copied into Moodle and the source credentials expire.
     *
     * @param array $row CSV row.
     * @param array $columns Header map.
     * @return array
     */
    private static function cerego_source_row(array $row, array $columns): array {
        $source = [];
        foreach ($columns as $name => $index) {
            if (str_ends_with($name, '_image') || str_ends_with($name, '_sound')) {
                continue;
            }
            $content = trim((string) ($row[$index] ?? ''));
            if ($content !== '') {
                $source[$name] = $content;
            }
        }
        return $source;
    }

    /**
     * Deduplicate distractors and media after grouped rows are combined.
     *
     * @param array $card Parsed card.
     * @param array $correctanswers Correct source answers.
     * @return array
     */
    private static function finalize_cerego_card(array $card, array $correctanswers): array {
        $card['source']['correctanswers'] = array_values($correctanswers);
        $distractors = [];
        $seen = [];
        foreach ($card['source']['distractors'] as $distractor) {
            $textkey = self::comparison_key((string) $distractor['text']);
            $imagekey = preg_replace('/\?.*$/', '', (string) $distractor['imageurl']);
            $key = $textkey . "\0" . $imagekey;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $distractor['sortorder'] = count($distractors) + 1;
            if ($distractor['imageurl'] !== '') {
                $card['media'][] = [
                    'role' => 'distractorimage',
                    'sortorder' => $distractor['sortorder'],
                    'url' => $distractor['imageurl'],
                    'textcontent' => $distractor['text'],
                    'translation' => '',
                    'transliteration' => '',
                ];
            }
            $distractor['hasimage'] = $distractor['imageurl'] !== '';
            unset($distractor['imageurl']);
            $distractors[] = $distractor;
        }
        $card['source']['distractors'] = $distractors;

        $media = [];
        $seenmedia = [];
        foreach ($card['media'] as $item) {
            $key = $item['role'] . "\0" . $item['sortorder'] . "\0" .
                preg_replace('/\?.*$/', '', (string) $item['url']);
            if (isset($seenmedia[$key])) {
                continue;
            }
            $seenmedia[$key] = true;
            $media[] = $item;
        }
        $card['media'] = $media;
        return $card;
    }

    /**
     * Normalize source text for correct-answer and distractor comparison.
     *
     * @param string $value Source value.
     * @return string
     */
    private static function comparison_key(string $value): string {
        return \core_text::strtolower(trim(strip_tags($value)));
    }

    /**
     * Human-readable repository category for a Cerego item type.
     *
     * @param string $type Cerego item type.
     * @return string
     */
    private static function cerego_category(string $type): string {
        return match ($type) {
            'question_and_answer' => 'Question and answer',
            default => ucfirst($type),
        };
    }

    /**
     * Stable grouping key for multi-row Cerego concepts.
     *
     * @param string $type Cerego item type.
     * @param string $question Anchor text.
     * @param string $image Anchor image URL.
     * @return string
     */
    private static function cerego_group_key(string $type, string $question, string $image): string {
        $identity = $type === 'region' ? preg_replace('/\?.*$/', '', $image) : $question;
        return hash('sha256', $type . "\0" . $identity);
    }

    /**
     * Accept only the HTTPS Cerego asset hosts used by exports.
     *
     * @param string $url URL to validate.
     * @return bool
     */
    public static function valid_cerego_media_url(string $url): bool {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        return in_array($host, [
            'assets-cerego-com.s3.us-west-2.amazonaws.com',
            'assets.cerego.com',
            'prod.assets.cerego.com',
        ], true);
    }
}
