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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_annoto;

/**
 * Tests for the module types that offer Annoto completion.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class oublog_completion_test extends \advanced_testcase {
    /**
     * Load the global functions under test.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/annoto/lib.php');
    }

    /**
     * OU Blog is offered Annoto completion, and the existing module types are kept.
     *
     * @covers ::local_annoto_get_completion_modtypes
     */
    public function test_oublog_is_a_completion_modtype(): void {
        $modtypes = local_annoto_get_completion_modtypes();

        $this->assertContains('oublog', $modtypes);
        $this->assertContains('lti', $modtypes);
        $this->assertContains('h5pactivity', $modtypes);
    }
}
