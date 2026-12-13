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
 * Tests for the themes that start Annoto at the top of the body.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class top_of_body_themes_test extends \advanced_testcase {
    /**
     * Load the global functions under test.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/annoto/lib.php');
    }

    /**
     * The Edumy theme starts Annoto at the top of the body, next to the existing themes.
     *
     * @coversNothing
     */
    public function test_edumy_is_a_top_of_body_theme(): void {
        $themes = explode(',', LOCAL_ANNOTO_TOP_OF_BODY_THEMES);

        $this->assertContains('edumy', $themes);
        foreach (['lambda', 'adaptable', 'academi'] as $theme) {
            $this->assertContains($theme, $themes);
        }
    }
}
