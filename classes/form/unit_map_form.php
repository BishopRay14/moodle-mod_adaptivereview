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
 * Form for building unit sets from lesson sets that already exist.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_adaptivereview\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Upload a unit map CSV.
 */
class unit_map_form extends \moodleform {
    /**
     * Form fields.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'unitmap', get_string('bulkunitmapfile', 'mod_adaptivereview'), null, [
            'accepted_types' => ['.csv'],
            'maxbytes' => 5 * 1024 * 1024,
        ]);
        $mform->addRule('unitmap', null, 'required', null, 'client');
        $mform->addElement('text', 'goal', get_string('bulkgoal', 'mod_adaptivereview'), ['size' => 4]);
        $mform->setType('goal', PARAM_FLOAT);
        $mform->setDefault('goal', 3.0);
        $this->add_action_buttons(false, get_string('bulkpreview', 'mod_adaptivereview'));
    }
}
