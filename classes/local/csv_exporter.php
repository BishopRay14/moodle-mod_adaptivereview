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
 * Create portable CSV exports of repository cards.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class csv_exporter {
    /**
     * Serialize cards in the same format accepted by the CSV importer.
     *
     * A UTF-8 byte-order mark helps spreadsheet applications recognize
     * non-ASCII card content without changing any stored values.
     *
     * @param iterable $cards Card records in their desired export order.
     * @return string
     */
    public static function export(iterable $cards): string {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \runtime_exception('Unable to create CSV export.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Question', 'Answer', 'Hint', 'Category', 'Quiz mode'], ',', '"', '');
        foreach ($cards as $card) {
            $card = (object) $card;
            fputcsv($handle, [
                (string) ($card->question ?? ''),
                (string) ($card->answer ?? ''),
                (string) ($card->hint ?? ''),
                (string) ($card->category ?? ''),
                (string) ($card->quizmode ?? 'optional'),
            ], ',', '"', '');
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        if ($content === false) {
            throw new \runtime_exception('Unable to read CSV export.');
        }
        return $content;
    }
}
