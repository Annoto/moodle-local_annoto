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
 * Tests for limiting the automatic Annoto dashboard to listed courses and categories.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dashboard_autoadd_test extends \advanced_testcase {
    /**
     * Load the global functions under test.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/annoto/lib.php');
    }

    /**
     * List settings accept one item per line or comma separated, ignoring blanks.
     *
     * @covers ::local_annoto_split_list_setting
     */
    public function test_split_list_setting(): void {
        $this->assertSame([], local_annoto_split_list_setting(''));
        $this->assertSame([], local_annoto_split_list_setting(null));
        $this->assertSame([], local_annoto_split_list_setting(" ,\n , \r\n"));
        $this->assertSame(['A1', 'B 2', 'C3'], local_annoto_split_list_setting(" A1 ,B 2\r\n\nC3,"));
    }

    /**
     * With no course or category listed the dashboard is added everywhere; otherwise only to the
     * listed courses and to the courses of the listed categories and their subcategories.
     *
     * @covers ::local_annoto_is_dashboard_autoadd_course
     */
    public function test_is_dashboard_autoadd_course(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_category();
        $child = $generator->create_category(['parent' => $parent->id]);
        $other = $generator->create_category();
        $byshortname = $generator->create_course(['shortname' => 'BIU-101', 'category' => $other->id]);
        $byidnumber = $generator->create_course(['idnumber' => '88-202', 'category' => $other->id]);
        $incategory = $generator->create_course(['category' => $child->id]);
        $unlisted = $generator->create_course(['category' => $other->id]);

        $settings = (object)['dashboardcourses' => '', 'dashboardcategories' => ''];
        $this->assertTrue(local_annoto_is_dashboard_autoadd_course($unlisted, $settings));

        $settings = (object)['dashboardcourses' => "biu-101\n 88-202 ,", 'dashboardcategories' => (string)$parent->id];
        $this->assertTrue(local_annoto_is_dashboard_autoadd_course($byshortname, $settings));
        $this->assertTrue(local_annoto_is_dashboard_autoadd_course($byidnumber, $settings));
        $this->assertTrue(local_annoto_is_dashboard_autoadd_course($incategory, $settings));
        $this->assertFalse(local_annoto_is_dashboard_autoadd_course($unlisted, $settings));
    }
}
