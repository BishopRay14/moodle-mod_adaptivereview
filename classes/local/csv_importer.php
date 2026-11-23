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
     * Hint and Category are optional. Comma, semicolon, and tab delimiters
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
            if (in_array($name, ['question', 'answer', 'hint', 'category'], true) && !isset($columns[$name])) {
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
            $cards[] = [
                'row' => $rownumber,
                'question' => $question,
                'answer' => $answer,
                'hint' => isset($columns['hint']) ? trim((string) ($row[$columns['hint']] ?? '')) : '',
                'category' => isset($columns['category']) ? trim((string) ($row[$columns['category']] ?? '')) : '',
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
}
