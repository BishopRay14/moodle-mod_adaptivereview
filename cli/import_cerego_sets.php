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

/**
 * Import a folder of Cerego CSV exports into Adaptive Review repository sets.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

// Moodle 5.1 and later serve plugins from public/, which puts config.php one level further up.
// The lookup has to run before config.php exists, so the global state sniff cannot apply here.
// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
if (is_file(__DIR__ . '/../../../config.php')) {
    require(__DIR__ . '/../../../config.php');
} else {
    require(__DIR__ . '/../../../../config.php');
}
// phpcs:enable moodle.Files.MoodleInternal.MoodleInternalGlobalState
require_once($CFG->libdir . '/clilib.php');

use mod_adaptivereview\local\bulk_set_importer;

[$options, $unrecognised] = cli_get_params(
    [
        'help' => false,
        'directory' => '',
        'unit-map' => '',
        'units-only' => false,
        'goal' => '3.0',
        'user-id' => 0,
        'execute' => false,
    ],
    ['h' => 'help']
);

if ($unrecognised) {
    cli_error('Unknown option: ' . implode(', ', $unrecognised));
}

if ($options['help'] || $options['directory'] === '') {
    echo "Import Cerego CSV exports into Adaptive Review repository sets.

Each CSV file becomes one lesson set. If you pass a unit map, each unit also
becomes a set holding its lessons' cards in order. Identical cards are reused,
never duplicated. No activities are created and no course or learner data is
touched. Without --execute nothing is written: the script only reports what it
would do.

Options:
--directory=PATH   Folder with the CSV files (and an optional _manifest.csv
                   with columns position,set_id,set_name,items,file).
--unit-map=FILE    Optional CSV with columns unit_name,set_name, one row per
                   lesson, in the order the lessons should appear in the unit.
                   Without it, no unit sets are made.
--units-only       Make only the unit sets, not the lesson sets. Needs --unit-map.
--goal=NUMBER      Default mastery goal for new sets (default 3.0).
--user-id=ID       Author recorded on new sets and cards (default: site admin).
--execute          Write the sets. Leave out for a dry run.
-h, --help         Show this help.

Example (dry run, then the real run):
php mod/adaptivereview/cli/import_cerego_sets.php --directory=/tmp/ptf111 --unit-map=/tmp/ptf111-units.csv
php mod/adaptivereview/cli/import_cerego_sets.php --directory=/tmp/ptf111 --unit-map=/tmp/ptf111-units.csv --execute
";
    exit($options['help'] ? 0 : 1);
}

$goal = (float) $options['goal'];
$unitmap = $options['unit-map'] !== '' ? (string) $options['unit-map'] : null;
$unitsonly = (bool) $options['units-only'];
$userid = (int) $options['user-id'] > 0 ? (int) $options['user-id'] : (int) get_admin()->id;

$plan = bulk_set_importer::plan((string) $options['directory'], $unitmap, $unitsonly);

$lessoncards = 0;
foreach ($plan['lessons'] as $lesson) {
    $lessoncards += count($lesson['cards']);
}
cli_heading('Plan');
echo 'CSV files read: ' . count($plan['lessons']) . ' (' . $lessoncards . " cards)\n";
echo 'Lesson sets to make: ' . ($unitsonly ? 0 : count($plan['lessons'])) . "\n";
echo 'Unit sets to make: ' . count($plan['units']) . "\n";
foreach ($plan['units'] as $unit => $setnames) {
    $cards = 0;
    foreach ($setnames as $setname) {
        $cards += count($plan['lessons'][$setname]['cards'] ?? []);
    }
    echo '  ' . $unit . ': ' . count($setnames) . ' lessons, ' . $cards . " cards\n";
}
echo 'Default mastery goal: ' . $goal . "\n";

$planned = array_merge($unitsonly ? [] : array_keys($plan['lessons']), array_keys($plan['units']));
foreach ($planned as $setname) {
    if ($DB->record_exists('adaptivereview_sets', ['name' => (string) $setname])) {
        echo 'NOTE: a set named "' . $setname . "\" already exists; it is left alone if it has cards.\n";
    }
}

foreach ($plan['warnings'] as $warning) {
    echo 'WARNING: ' . $warning . "\n";
}
if ($plan['errors']) {
    foreach ($plan['errors'] as $error) {
        echo 'ERROR: ' . $error . "\n";
    }
    cli_error('Fix the errors above. Nothing was written.', 1);
}

if (!$options['execute']) {
    echo "\nDry run only. Nothing was written. Add --execute to create the sets.\n";
    exit(0);
}

cli_heading('Importing');
\core_php_time_limit::raise(0);
$totals = bulk_set_importer::execute(
    $plan,
    $goal,
    $userid,
    null,
    static function (string $line): void {
        echo $line . "\n";
    }
);

cli_heading('Done');
echo 'Sets created: ' . $totals->setscreated . "\n";
echo 'Sets skipped: ' . $totals->setsskipped . "\n";
echo 'Cards created: ' . $totals->created . "\n";
echo 'Cards reused: ' . $totals->reused . "\n";
echo 'Cards skipped (already in the set): ' . $totals->skipped . "\n";
echo 'Media files stored: ' . $totals->mediaimported . "\n";
exit(0);
