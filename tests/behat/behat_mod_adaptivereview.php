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

// NOTE: no MOODLE_INTERNAL test here. Behat may load this file before config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Adaptive Review browser-test steps.
 *
 * @package   mod_adaptivereview
 * @category  test
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_adaptivereview extends behat_base {
    /**
     * Attach the portable repository-card CSV fixture to the upload field.
     *
     * @When /^I attach the Adaptive Review repository CSV fixture$/
     */
    public function i_attach_the_adaptive_review_repository_csv_fixture(): void {
        global $CFG;

        $filepath = $CFG->dirroot . DIRECTORY_SEPARATOR .
            'mod/adaptivereview/tests/fixtures/repository_cards.csv';
        if (!is_readable($filepath)) {
            throw new ExpectationException('The CSV fixture does not exist.', $this->getSession());
        }
        $fileinput = $this->find('field', get_string('csvimportfile', 'mod_adaptivereview'));
        $fileinput->attachFile($filepath);
    }
}
