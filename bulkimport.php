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
 * Bulk import: build unit sets from existing lesson sets, or import a zip of Cerego CSV exports.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use mod_adaptivereview\form\unit_map_form;
use mod_adaptivereview\form\zip_import_form;
use mod_adaptivereview\local\bulk_set_importer;
use mod_adaptivereview\task\bulk_import_task;

require_login();
$context = context_system::instance();
require_capability('mod/adaptivereview:manageglobalrepository', $context);

$PAGE->set_context($context);
$PAGE->set_url('/mod/adaptivereview/bulkimport.php');
$PAGE->set_title(get_string('bulkimporttitle', 'mod_adaptivereview'));
$PAGE->set_heading(get_string('bulkimporttitle', 'mod_adaptivereview'));

$action = optional_param('action', '', PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);
$goal = optional_param('goal', 3.0, PARAM_FLOAT);
$unitsonly = optional_param('unitsonly', 0, PARAM_BOOL);
$self = new moodle_url('/mod/adaptivereview/bulkimport.php');
$fs = get_file_storage();

/**
 * Get the stored upload for a job.
 *
 * @param int $itemid Job ID.
 * @return stored_file|null
 */
function mod_adaptivereview_bulk_stored_file(int $itemid): ?stored_file {
    $files = get_file_storage()->get_area_files(
        context_system::instance()->id,
        'mod_adaptivereview',
        bulk_import_task::FILEAREA,
        $itemid,
        'id',
        false
    );
    return $files ? reset($files) : null;
}

/**
 * Print problems and warnings from a plan.
 *
 * @param array $plan Plan.
 * @param renderer_base $output Output.
 */
function mod_adaptivereview_bulk_print_messages(array $plan, renderer_base $output): void {
    foreach ($plan['errors'] as $error) {
        echo $output->notification(s($error), \core\output\notification::NOTIFY_ERROR);
    }
    foreach ($plan['warnings'] as $warning) {
        echo $output->notification(s($warning), \core\output\notification::NOTIFY_WARNING);
    }
}

/**
 * Print a small confirmation form.
 *
 * @param array $hidden Hidden fields.
 * @param string $label Button label.
 */
function mod_adaptivereview_bulk_print_confirm(array $hidden, string $label): void {
    $action = (new moodle_url('/mod/adaptivereview/bulkimport.php'))->out(false);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $action]);
    $hidden['sesskey'] = sesskey();
    foreach ($hidden as $name => $value) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    echo html_writer::tag('button', $label, ['type' => 'submit', 'class' => 'btn btn-primary mr-2']);
    echo html_writer::link(
        new moodle_url('/mod/adaptivereview/bulkimport.php'),
        get_string('cancel'),
        ['class' => 'btn btn-secondary']
    );
    echo html_writer::end_tag('form');
}

$unitform = new unit_map_form($self);
$zipform = new zip_import_form($self);
$preview = null;

// Store an uploaded unit map and show what it would build.
if ($data = $unitform->get_data()) {
    $itemid = time() * 1000 + random_int(0, 999);
    $unitform->save_stored_file(
        'unitmap',
        $context->id,
        'mod_adaptivereview',
        bulk_import_task::FILEAREA,
        $itemid,
        '/',
        'unitmap.csv'
    );
    $goal = (float) $data->goal;
    $file = mod_adaptivereview_bulk_stored_file($itemid);
    $tmp = make_request_directory() . '/unitmap.csv';
    $file->copy_content_to($tmp);
    $preview = ['type' => 'units', 'plan' => bulk_set_importer::plan_units_from_sets($tmp), 'itemid' => $itemid, 'goal' => $goal];
}

// Store an uploaded zip and show what it would import.
if ($data = $zipform->get_data()) {
    $itemid = time() * 1000 + random_int(0, 999);
    $zipform->save_stored_file(
        'zipfile',
        $context->id,
        'mod_adaptivereview',
        bulk_import_task::FILEAREA,
        $itemid,
        '/',
        'import.zip'
    );
    $unitsonly = !empty($data->unitsonly);
    $prepared = bulk_set_importer::prepare_directory(mod_adaptivereview_bulk_stored_file($itemid));
    $plan = ['lessons' => [], 'units' => [], 'errors' => $prepared['errors'], 'warnings' => []];
    if (!$prepared['errors']) {
        $unitmapfile = bulk_set_importer::find_unit_map($prepared['directory']);
        $plan = bulk_set_importer::plan($prepared['directory'], $unitmapfile, $unitsonly);
    }
    $preview = ['type' => 'zip', 'plan' => $plan, 'itemid' => $itemid, 'goal' => (float) $data->goal, 'unitsonly' => $unitsonly];
}

$done = '';
if ($action === 'confirmunits' && confirm_sesskey()) {
    $file = mod_adaptivereview_bulk_stored_file($itemid);
    if ($file) {
        $tmp = make_request_directory() . '/unitmap.csv';
        $file->copy_content_to($tmp);
        $plan = bulk_set_importer::plan_units_from_sets($tmp);
        if (!$plan['errors']) {
            $lines = [];
            $collect = function (string $line) use (&$lines) {
                $lines[] = $line;
            };
            $totals = bulk_set_importer::execute_units_from_sets($plan, $goal, (int) $USER->id, $collect);
            $done = get_string('bulkunitsdone', 'mod_adaptivereview', $totals) . html_writer::alist(array_map('s', $lines));
        }
        $file->delete();
    }
}
if ($action === 'confirmzip' && confirm_sesskey() && mod_adaptivereview_bulk_stored_file($itemid)) {
    bulk_import_task::queue($itemid, $goal, (int) $USER->id, (bool) $unitsonly);
    redirect($self, get_string('bulkqueued', 'mod_adaptivereview'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::link(
    new moodle_url('/mod/adaptivereview/repository.php'),
    get_string('bulkbacktorepository', 'mod_adaptivereview')
);

if ($done) {
    echo $OUTPUT->notification($done, \core\output\notification::NOTIFY_SUCCESS);
}

if ($preview) {
    $plan = $preview['plan'];
    echo $OUTPUT->heading(get_string('bulkpreviewheading', 'mod_adaptivereview'), 3);
    mod_adaptivereview_bulk_print_messages($plan, $OUTPUT);
    if ($preview['type'] === 'units') {
        $rows = [];
        foreach ($plan['units'] as $unit => $details) {
            $cards = array_sum(array_column($details['lessons'], 'cards'));
            $state = get_string($details['exists'] ? 'bulkexists' : 'bulknew', 'mod_adaptivereview');
            $rows[] = [s($unit), count($details['lessons']), $cards, $state];
        }
    } else {
        $rows = [];
        foreach ($plan['lessons'] as $name => $lesson) {
            $rows[] = [s($name), '', count($lesson['cards']), ''];
        }
        foreach ($plan['units'] as $unit => $setnames) {
            $rows[] = [s($unit), count($setnames), '', get_string('bulkunit', 'mod_adaptivereview')];
        }
    }
    $table = new html_table();
    $table->head = [
        get_string('bulkcolname', 'mod_adaptivereview'),
        get_string('bulkcollessons', 'mod_adaptivereview'),
        get_string('bulkcolcards', 'mod_adaptivereview'),
        '',
    ];
    $table->data = $rows;
    echo html_writer::table($table);
    if (!$plan['errors']) {
        mod_adaptivereview_bulk_print_confirm([
            'action' => $preview['type'] === 'units' ? 'confirmunits' : 'confirmzip',
            'itemid' => $preview['itemid'],
            'goal' => $preview['goal'],
            'unitsonly' => empty($preview['unitsonly']) ? 0 : 1,
        ], get_string($preview['type'] === 'units' ? 'bulkconfirmunits' : 'bulkconfirmzip', 'mod_adaptivereview'));
    } else {
        echo html_writer::link($self, get_string('bulkstartover', 'mod_adaptivereview'), ['class' => 'btn btn-secondary']);
    }
} else {
    echo $OUTPUT->heading(get_string('bulkunitsheading', 'mod_adaptivereview'), 3);
    echo html_writer::tag('p', get_string('bulkunitsintro', 'mod_adaptivereview'));
    $unitform->display();
    echo $OUTPUT->heading(get_string('bulkzipheading', 'mod_adaptivereview'), 3);
    echo html_writer::tag('p', get_string('bulkzipintro', 'mod_adaptivereview'));
    $zipform->display();

    echo $OUTPUT->heading(get_string('bulkjobsheading', 'mod_adaptivereview'), 3);
    $jobs = [];
    foreach ((array) get_config('mod_adaptivereview') as $key => $value) {
        if (str_starts_with($key, 'job_')) {
            $status = json_decode($value, true);
            if ($status) {
                $jobs[(int) substr($key, 4)] = $status;
            }
        }
    }
    krsort($jobs);
    if (!$jobs) {
        echo html_writer::tag('p', get_string('bulknojobs', 'mod_adaptivereview'));
    }
    foreach (array_slice($jobs, 0, 5, true) as $jobid => $status) {
        $when = userdate($status['time'] ?? 0);
        echo html_writer::tag('h5', s($when . ' - ' . $status['state']));
        if (!empty($status['log'])) {
            $logtext = s(implode("\n", array_slice($status['log'], -15)));
            echo html_writer::tag('pre', $logtext, ['style' => 'max-height:12em;overflow:auto']);
        }
    }
}
echo $OUTPUT->footer();
