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
 * Authenticated delivery endpoint for global card audio.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

$instanceid = required_param('instanceid', PARAM_INT);
$mediaid = required_param('mediaid', PARAM_INT);
$cm = get_coursemodule_from_instance('adaptivereview', $instanceid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/adaptivereview:view', $context);

$media = $DB->get_record('adaptivereview_card_media', ['id' => $mediaid], '*', MUST_EXIST);
$activity = $DB->get_record('adaptivereview', ['id' => $instanceid], 'setid', MUST_EXIST);
if (!$DB->record_exists('adaptivereview_set_cards', ['setid' => $activity->setid, 'cardid' => $media->cardid])) {
    throw new moodle_exception('nopermissions', 'error');
}
$file = get_file_storage()->get_file(
    context_system::instance()->id,
    'mod_adaptivereview',
    \mod_adaptivereview\local\card_media_manager::FILEAREA,
    $media->id,
    '/',
    $media->filename
);
if (!$file) {
    send_file_not_found();
}
send_stored_file($file, 0, 0, false, ['cacheability' => 'private']);
