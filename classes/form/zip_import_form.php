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
 * Form for importing a zip of Cerego CSV exports.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_adaptivereview\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Upload a zip of CSV files.
 */
class zip_import_form extends \moodleform {
    /**
     * Form fields.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'zipfile', get_string('bulkzipfile', 'mod_adaptivereview'), null, [
            'accepted_types' => ['.zip'],
            'maxbytes' => 0,
        ]);
        $mform->addRule('zipfile', null, 'required', null, 'client');
        $mform->addElement('text', 'goal', get_string('bulkgoal', 'mod_adaptivereview'), ['size' => 4]);
        $mform->setType('goal', PARAM_FLOAT);
        $mform->setDefault('goal', 3.0);
        $mform->addElement('advcheckbox', 'unitsonly', get_string('bulkunitsonly', 'mod_adaptivereview'));
        $mform->addHelpButton('unitsonly', 'bulkunitsonly', 'mod_adaptivereview');
        $this->add_action_buttons(false, get_string('bulkpreview', 'mod_adaptivereview'));
    }
}
