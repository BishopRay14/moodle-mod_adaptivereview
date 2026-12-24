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
 * Import a folder of Cerego CSV exports into repository sets in one run.
 *
 * Each CSV file becomes one lesson set. When a unit map is supplied, each
 * unit also gets a set that holds the cards of its lessons in lesson order.
 * Cards are created or reused by the same code as the repository upload
 * page, so identical cards keep one global identity across every set.
 *
 * Nothing here creates activities or touches courses or learners.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_set_importer {
    /** Name of the optional manifest file inside the CSV folder. */
    public const MANIFEST = '_manifest.csv';

    /**
     * Read the lesson files in a folder.
     *
     * With a manifest (columns set_name, file, and optionally items) the
     * manifest decides the set names. Without one, every CSV file is a set
     * named after its file name.
     *
     * Files whose names start with an underscore or a dot, and any file listed in
     * $exclude (such as the unit map), are never read as lesson files.
     *
     * @param string $directory Folder holding the CSV exports.
     * @param array $exclude Paths of files in the folder that are not lessons.
     * @return array{lessons: array, errors: array, warnings: array}
     */
    public static function read_lessons(string $directory, array $exclude = []): array {
        $directory = rtrim($directory, '/\\');
        $result = ['lessons' => [], 'errors' => [], 'warnings' => []];
        if (!is_dir($directory)) {
            $result['errors'][] = 'The folder does not exist: ' . $directory;
            return $result;
        }

        $entries = [];
        $manifest = $directory . '/' . self::MANIFEST;
        if (is_file($manifest)) {
            foreach (self::read_csv_rows($manifest) as $number => $row) {
                $name = trim((string) ($row['set_name'] ?? ''));
                $file = basename(trim((string) ($row['file'] ?? '')));
                if ($name === '' || $file === '') {
                    $result['errors'][] = 'Manifest row ' . $number . ' needs set_name and file.';
                    continue;
                }
                $entries[] = [
                    'name' => $name,
                    'file' => $file,
                    'expected' => isset($row['items']) && $row['items'] !== '' ? (int) $row['items'] : null,
                ];
            }
        } else {
            $skip = array_filter(array_map('realpath', $exclude));
            $files = glob($directory . '/*.csv') ?: [];
            natsort($files);
            foreach ($files as $path) {
                $file = basename($path);
                if (str_starts_with($file, '_') || str_starts_with($file, '.') || in_array(realpath($path), $skip, true)) {
                    continue;
                }
                $entries[] = [
                    'name' => preg_replace('/\.csv$/i', '', $file),
                    'file' => $file,
                    'expected' => null,
                ];
            }
        }

        $seen = [];
        foreach ($entries as $entry) {
            if (isset($seen[$entry['name']])) {
                $result['errors'][] = 'Two files use the set name "' . $entry['name'] . '".';
                continue;
            }
            $seen[$entry['name']] = true;
            $path = $directory . '/' . $entry['file'];
            if (!is_file($path)) {
                $result['errors'][] = 'Missing file for "' . $entry['name'] . '": ' . $entry['file'];
                continue;
            }
            if (filesize($path) > csv_importer::MAX_FILE_SIZE) {
                $result['errors'][] = $entry['file'] . ' is larger than the importer accepts.';
                continue;
            }
            $parsed = csv_importer::parse((string) file_get_contents($path));
            if ($parsed['errors']) {
                $codes = array_map(static function (array $error): string {
                    return $error['code'] . (isset($error['row']) ? ' (row ' . $error['row'] . ')' : '');
                }, $parsed['errors']);
                $result['errors'][] = $entry['file'] . ': ' . implode(', ', $codes);
                continue;
            }
            $cards = self::clean_cards($parsed['cards']);
            if ($cards['errors']) {
                $result['errors'][] = $entry['file'] . ': ' . implode(', ', $cards['errors']);
                continue;
            }
            if ($entry['expected'] !== null && $entry['expected'] !== count($cards['cards'])) {
                $result['warnings'][] = $entry['file'] . ' has ' . count($cards['cards']) .
                    ' cards but the manifest says ' . $entry['expected'] . '.';
            }
            $result['lessons'][$entry['name']] = [
                'name' => $entry['name'],
                'file' => $entry['file'],
                'cards' => $cards['cards'],
            ];
        }
        return $result;
    }

    /**
     * Read a unit map: one row per lesson with unit_name and set_name columns.
     *
     * Units keep the order in which they first appear, and so do their lessons.
     *
     * @param string $file Path to the unit map CSV.
     * @return array{units: array, errors: array}
     */
    public static function read_unit_map(string $file): array {
        $result = ['units' => [], 'errors' => []];
        if (!is_file($file)) {
            $result['errors'][] = 'The unit map does not exist: ' . $file;
            return $result;
        }
        foreach (self::read_csv_rows($file) as $number => $row) {
            $unit = trim((string) ($row['unit_name'] ?? ''));
            $set = trim((string) ($row['set_name'] ?? ''));
            if ($unit === '' || $set === '') {
                $result['errors'][] = 'Unit map row ' . $number . ' needs unit_name and set_name.';
                continue;
            }
            $result['units'][$unit][] = $set;
        }
        if (!$result['units'] && !$result['errors']) {
            $result['errors'][] = 'The unit map has no rows.';
        }
        return $result;
    }

    /**
     * Read and validate everything without changing the site.
     *
     * @param string $directory Folder holding the CSV exports.
     * @param string|null $unitmap Optional unit map file.
     * @param bool $unitsonly Skip the lesson sets and build only the unit sets.
     * @return array Plan with lessons, units, errors and warnings.
     */
    public static function plan(string $directory, ?string $unitmap = null, bool $unitsonly = false): array {
        $read = self::read_lessons($directory, $unitmap === null ? [] : [$unitmap]);
        $plan = [
            'lessons' => $read['lessons'],
            'units' => [],
            'unitsonly' => $unitsonly,
            'errors' => $read['errors'],
            'warnings' => $read['warnings'],
        ];
        if ($unitsonly && $unitmap === null) {
            $plan['errors'][] = 'Unit-only mode needs a unit map.';
        }
        if ($unitmap !== null) {
            $units = self::read_unit_map($unitmap);
            $plan['errors'] = array_merge($plan['errors'], $units['errors']);
            $used = [];
            foreach ($units['units'] as $unit => $setnames) {
                foreach ($setnames as $setname) {
                    if (!isset($read['lessons'][$setname])) {
                        $plan['errors'][] = 'Unit "' . $unit . '" lists "' . $setname . '", which has no usable CSV.';
                        continue;
                    }
                    if (isset($used[$setname]) && $used[$setname] !== $unit) {
                        $plan['warnings'][] = '"' . $setname . '" is in both "' . $used[$setname] .
                            '" and "' . $unit . '".';
                    }
                    $used[$setname] = $unit;
                }
                $plan['units'][$unit] = $setnames;
            }
            foreach (array_keys($read['lessons']) as $setname) {
                if (!isset($used[$setname])) {
                    $plan['warnings'][] = '"' . $setname . '" is not in any unit.';
                }
            }
        }
        return $plan;
    }

    /**
     * Create the sets described by a plan.
     *
     * A set that already exists with cards is left alone, so a run can be
     * repeated. A set that exists but is empty, for example after an
     * interrupted run, is filled.
     *
     * @param array $plan Result of plan() with no errors.
     * @param float $goal Default mastery goal for new sets.
     * @param int $userid Author ID.
     * @param callable|null $mediafetcher Optional media downloader, for tests.
     * @param callable|null $progress Optional callback receiving one line of text.
     * @return \stdClass Totals.
     */
    public static function execute(
        array $plan,
        float $goal,
        int $userid,
        ?callable $mediafetcher = null,
        ?callable $progress = null
    ): \stdClass {
        if ($plan['errors']) {
            throw new \invalid_parameter_exception('The plan has errors and cannot be run.');
        }
        $say = $progress ?? static function (string $line): void {
        };
        $totals = (object) [
            'setscreated' => 0,
            'setsskipped' => 0,
            'created' => 0,
            'reused' => 0,
            'skipped' => 0,
            'mediaimported' => 0,
        ];

        if (!$plan['unitsonly']) {
            foreach ($plan['lessons'] as $lesson) {
                self::fill_set($lesson['name'], [$lesson['cards']], $goal, $userid, $totals, $mediafetcher, $say);
            }
        }
        foreach ($plan['units'] as $unit => $setnames) {
            $groups = [];
            foreach ($setnames as $setname) {
                $groups[] = $plan['lessons'][$setname]['cards'];
            }
            self::fill_set($unit, $groups, $goal, $userid, $totals, $mediafetcher, $say);
        }
        return $totals;
    }

    /**
     * Find the unit map among extracted files.
     *
     * @param string $directory Folder holding the extracted CSV files.
     * @return string|null Path, or null when there is none.
     */
    public static function find_unit_map(string $directory): ?string {
        $path = $directory . '/_unit_map.csv';
        return is_file($path) ? $path : null;
    }

    /**
     * Copy the CSV files out of an uploaded zip into one flat folder.
     *
     * A zip made on a Mac usually holds one top-level folder and a __MACOSX
     * folder of dot files. Folders are flattened, those extras are ignored,
     * and two files with the same name are an error.
     *
     * @param \stored_file $zip The uploaded zip.
     * @return array{directory: string, errors: array}
     */
    public static function prepare_directory(\stored_file $zip): array {
        $result = ['directory' => '', 'errors' => []];
        $extracted = make_request_directory();
        $target = make_request_directory();
        $files = $zip->extract_to_pathname(get_file_packer('application/zip'), $extracted);
        if (!$files) {
            $result['errors'][] = 'The zip file could not be opened.';
            return $result;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($extracted, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $path => $info) {
            $relative = substr($path, strlen($extracted) + 1);
            $name = $info->getFilename();
            if (
                !$info->isFile() || str_contains(str_replace('\\', '/', $relative), '__MACOSX/')
                || str_starts_with($name, '.') || !preg_match('/\.csv$/i', $name)
            ) {
                continue;
            }
            if (file_exists($target . '/' . $name)) {
                $result['errors'][] = 'The zip holds two files named ' . $name . '.';
                continue;
            }
            copy($path, $target . '/' . $name);
        }
        $result['directory'] = $target;
        return $result;
    }

    /**
     * Check a unit map against the lesson sets that already exist.
     *
     * Nothing is changed. Every lesson named in the map must be an active
     * set with cards.
     *
     * @param string $unitmap Path to the unit map CSV.
     * @return array{units: array, errors: array, warnings: array}
     */
    public static function plan_units_from_sets(string $unitmap): array {
        global $DB;

        $read = self::read_unit_map($unitmap);
        $plan = ['units' => [], 'errors' => $read['errors'], 'warnings' => []];
        $used = [];
        foreach ($read['units'] as $unit => $setnames) {
            $lessons = [];
            foreach ($setnames as $setname) {
                $records = $DB->get_records_select(
                    'adaptivereview_sets',
                    'name = :name AND archived = 0',
                    ['name' => $setname],
                    'id ASC',
                    '*',
                    0,
                    1
                );
                if (!$records) {
                    $plan['errors'][] = 'Unit "' . $unit . '" lists "' . $setname . '", which is not an active set.';
                    continue;
                }
                $set = reset($records);
                $count = $DB->count_records('adaptivereview_set_cards', ['setid' => $set->id]);
                if ($count === 0) {
                    $plan['errors'][] = 'The set "' . $setname . '" has no cards.';
                    continue;
                }
                if (isset($used[$setname]) && $used[$setname] !== $unit) {
                    $plan['warnings'][] = '"' . $setname . '" is in both "' . $used[$setname] . '" and "' . $unit . '".';
                }
                $used[$setname] = $unit;
                $lessons[] = ['name' => $setname, 'setid' => (int) $set->id, 'cards' => $count];
            }
            $existing = $DB->get_records('adaptivereview_sets', ['name' => $unit], 'id ASC', '*', 0, 1);
            $plan['units'][$unit] = [
                'lessons' => $lessons,
                'exists' => (bool) $existing,
            ];
        }
        return $plan;
    }

    /**
     * Create unit sets from lesson sets that already exist.
     *
     * A unit set that already exists with cards, or is archived, is left
     * alone, so a run can be repeated.
     *
     * @param array $plan Result of plan_units_from_sets() with no errors.
     * @param float $goal Default mastery goal for new unit sets.
     * @param int $userid Author ID.
     * @param callable|null $progress Optional callback receiving one line of text.
     * @return \stdClass Totals.
     */
    public static function execute_units_from_sets(
        array $plan,
        float $goal,
        int $userid,
        ?callable $progress = null
    ): \stdClass {
        global $DB;

        if ($plan['errors']) {
            throw new \invalid_parameter_exception('The plan has errors and cannot be run.');
        }
        $say = $progress ?? static function (string $line): void {
        };
        $totals = (object) ['setscreated' => 0, 'setsskipped' => 0, 'cardsadded' => 0];
        foreach ($plan['units'] as $unit => $details) {
            $existing = $DB->get_records('adaptivereview_sets', ['name' => $unit], 'id ASC', '*', 0, 1);
            $set = $existing ? reset($existing) : null;
            if ($set) {
                if ((int) $set->archived === 1) {
                    $totals->setsskipped++;
                    $say('Skipped "' . $unit . '": a set with this name is archived.');
                    continue;
                }
                if ($DB->record_exists('adaptivereview_set_cards', ['setid' => $set->id])) {
                    $totals->setsskipped++;
                    $say('Skipped "' . $unit . '": it already has cards.');
                    continue;
                }
            } else {
                $set = repository_manager::create_set($unit, '', $goal, $userid);
                $totals->setscreated++;
            }
            $before = $DB->count_records('adaptivereview_set_cards', ['setid' => $set->id]);
            foreach ($details['lessons'] as $lesson) {
                $cardids = $DB->get_fieldset_sql(
                    'SELECT sc.cardid
                       FROM {adaptivereview_set_cards} sc
                       JOIN {adaptivereview_cards} c ON c.id = sc.cardid
                      WHERE sc.setid = :setid AND c.archived = 0
                   ORDER BY sc.sortorder, sc.id',
                    ['setid' => $lesson['setid']]
                );
                foreach ($cardids as $cardid) {
                    repository_manager::add_card_to_set((int) $set->id, (int) $cardid);
                }
            }
            $added = $DB->count_records('adaptivereview_set_cards', ['setid' => $set->id]) - $before;
            $totals->cardsadded += $added;
            grade_manager::update_set_grades((int) $set->id);
            $say('Built "' . $unit . '" from ' . count($details['lessons']) . ' lessons: ' . $added . ' cards.');
        }
        return $totals;
    }

    /**
     * Create a set if needed and import card groups into it in order.
     *
     * @param string $name Set name.
     * @param array $groups Lists of cleaned cards, imported one after another.
     * @param float $goal Default mastery goal for a new set.
     * @param int $userid Author ID.
     * @param \stdClass $totals Running totals.
     * @param callable|null $mediafetcher Optional media downloader.
     * @param callable $say Progress callback.
     */
    private static function fill_set(
        string $name,
        array $groups,
        float $goal,
        int $userid,
        \stdClass $totals,
        ?callable $mediafetcher,
        callable $say
    ): void {
        global $DB;

        $existing = $DB->get_records('adaptivereview_sets', ['name' => $name], 'id ASC', '*', 0, 1);
        $set = $existing ? reset($existing) : null;
        if ($set) {
            if ((int) $set->archived === 1) {
                $totals->setsskipped++;
                $say('Skipped "' . $name . '": a set with this name is archived.');
                return;
            }
            if ($DB->record_exists('adaptivereview_set_cards', ['setid' => $set->id])) {
                $totals->setsskipped++;
                $say('Skipped "' . $name . '": it already has cards.');
                return;
            }
        } else {
            $set = repository_manager::create_set($name, '', $goal, $userid);
            $totals->setscreated++;
        }

        $created = 0;
        $reused = 0;
        foreach ($groups as $cards) {
            $result = repository_manager::import_cards((int) $set->id, $cards, $userid, null, $mediafetcher);
            $created += $result->created;
            $reused += $result->reused;
            $totals->created += $result->created;
            $totals->reused += $result->reused;
            $totals->skipped += $result->skipped;
            $totals->mediaimported += $result->mediaimported;
        }
        grade_manager::update_set_grades((int) $set->id);
        $say('Imported "' . $name . '": ' . $created . ' new cards, ' . $reused . ' reused.');
    }

    /**
     * Apply the same cleaning the repository upload page applies to a preview.
     *
     * @param array $cards Cards from csv_importer::parse().
     * @return array{cards: array, errors: array}
     */
    public static function clean_cards(array $cards): array {
        $cleaned = [];
        $errors = [];
        foreach ($cards as $card) {
            $question = trim(clean_param($card['question'], PARAM_CLEANHTML));
            $answer = trim(clean_param($card['answer'], PARAM_CLEANHTML));
            if ($question === '' || $answer === '') {
                $errors[] = 'missingvalue (row ' . $card['row'] . ')';
                continue;
            }
            $source = $card['source'] ?? [];
            array_walk_recursive($source, static function (&$value): void {
                if (is_string($value)) {
                    $value = clean_param($value, PARAM_CLEANHTML);
                }
            });
            $cleaned[] = [
                'row' => $card['row'],
                'question' => $question,
                'answer' => $answer,
                'hint' => clean_param($card['hint'], PARAM_CLEANHTML),
                'category' => clean_param($card['category'], PARAM_TEXT),
                'quizmode' => in_array((string) ($card['quizmode'] ?? ''), ['optional', 'disabled'], true)
                    ? (string) $card['quizmode']
                    : 'optional',
                'media' => array_map(static function (array $media): array {
                    return [
                        'role' => clean_param((string) ($media['role'] ?? ''), PARAM_ALPHA),
                        'sortorder' => (int) ($media['sortorder'] ?? 0),
                        'url' => (string) ($media['url'] ?? ''),
                        'textcontent' => clean_param((string) ($media['textcontent'] ?? ''), PARAM_CLEANHTML),
                        'translation' => clean_param((string) ($media['translation'] ?? ''), PARAM_CLEANHTML),
                        'transliteration' => clean_param((string) ($media['transliteration'] ?? ''), PARAM_TEXT),
                    ];
                }, $card['media'] ?? []),
                'sourceformat' => clean_param((string) ($card['sourceformat'] ?? 'standard'), PARAM_ALPHANUMEXT),
                'sourcejson' => $source ? json_encode(
                    $source,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ) : null,
            ];
        }
        return ['cards' => $cleaned, 'errors' => $errors];
    }

    /**
     * Read a CSV file into rows keyed by lower-case header name.
     *
     * @param string $path File path.
     * @return array Rows keyed by their line number in the file.
     */
    private static function read_csv_rows(string $path): array {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $headers = fgetcsv($handle, 0, ',', '"', '');
        if ($headers === false) {
            fclose($handle);
            return [];
        }
        $headers = array_map(static function ($header): string {
            return strtolower(trim((string) $header));
        }, $headers);
        $rows = [];
        $number = 1;
        while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $number++;
            if (count($values) === 1 && trim((string) $values[0]) === '') {
                continue;
            }
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = trim((string) ($values[$index] ?? ''));
            }
            $rows[$number] = $row;
        }
        fclose($handle);
        return $rows;
    }
}
