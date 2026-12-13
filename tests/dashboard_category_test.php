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
 * Tests for the course category sent to Annoto (JS params and dashboard LTI custom parameters).
 *
 *  * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dashboard_category_test extends \advanced_testcase {
    /**
     * Load the global functions under test.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/annoto/lib.php');
    }

    /**
     * The dashboard parameters carry the course category id, name, idnumber and full path.
     *
     * @covers ::local_annoto_get_dashboard_category_params
     */
    public function test_get_dashboard_category_params(): void {
        $this->resetAfterTest();
        $parent = $this->getDataGenerator()->create_category(['name' => 'Faculty of Law']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Contracts', 'parent' => $parent->id,
            'idnumber' => 'LAW-C']);
        $course = $this->getDataGenerator()->create_course(['category' => $child->id]);

        $this->assertSame([
            'annoto_course_category_id' => (string) $child->id,
            'annoto_course_category' => 'Contracts',
            'annoto_course_category_idnumber' => 'LAW-C',
            'annoto_course_category_path' => 'Faculty of Law / Contracts',
        ], local_annoto_get_dashboard_category_params($course));

        // Site course (no category): empty values, never an error.
        $this->assertSame([
            'annoto_course_category_id' => '0',
            'annoto_course_category' => '',
            'annoto_course_category_idnumber' => '',
            'annoto_course_category_path' => '',
        ], local_annoto_get_dashboard_category_params(get_site()));
    }

    /**
     * Syncing an Annoto dashboard keeps other custom parameters and follows course moves.
     *
     * @covers ::local_annoto_sync_dashboard_category_params
     */
    public function test_sync_dashboard_category_params(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_category(['name' => 'Science']);
        $second = $this->getDataGenerator()->create_category(['name' => 'Arts']);
        $course = $this->getDataGenerator()->create_course(['category' => $first->id]);
        $lti = $this->getDataGenerator()->create_module('lti', [
            'course' => $course->id,
            'instructorcustomparameters' => 'foo=bar',
        ]);

        local_annoto_sync_dashboard_category_params(get_fast_modinfo($course->id)->get_cm($lti->cmid));
        $params = $DB->get_field('lti', 'instructorcustomparameters', ['id' => $lti->id]);
        $this->assertStringStartsWith("foo=bar\n", $params);
        $this->assertStringContainsString("annoto_course_category=Science\n", $params);
        $this->assertStringContainsString('annoto_course_category_id=' . $first->id . "\n", $params);

        move_courses([$course->id], $second->id);
        local_annoto_sync_dashboard_category_params(get_fast_modinfo($course->id)->get_cm($lti->cmid));
        $params = $DB->get_field('lti', 'instructorcustomparameters', ['id' => $lti->id]);
        $this->assertStringStartsWith("foo=bar\n", $params);
        $this->assertStringContainsString("annoto_course_category=Arts\n", $params);
        $this->assertStringNotContainsString('Science', $params);
        $this->assertSame(1, substr_count($params, 'annoto_course_category='));
    }

    /**
     * The category parameters replace their old values and keep the instructor's other parameters.
     *
     * @covers ::local_annoto_merge_lti_custom_params
     */
    public function test_merge_lti_custom_params(): void {
        $merged = local_annoto_merge_lti_custom_params(
            "foo=bar\nannoto_course_category=Old\n",
            ['annoto_course_category' => 'Law', 'annoto_course_category_path' => '$Faculties / Law']
        );

        $this->assertSame("foo=bar\nannoto_course_category=Law\nannoto_course_category_path=Faculties / Law", $merged);
    }

    /**
     * The course category is sent with the course, and prefixes the course name only when enabled.
     *
     * @covers ::local_annoto_get_jsparam
     * @covers ::local_annoto_get_course_category_details
     */
    public function test_get_jsparam_sends_course_category(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        set_config('clientid', 'client-123', 'local_annoto');
        set_config('ssosecret', 'super-secret-value', 'local_annoto');
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $parent = $this->getDataGenerator()->create_category(['name' => 'Faculty of Law']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Contracts', 'parent' => $parent->id,
            'idnumber' => 'LAW-C']);
        move_courses([$course->id], $child->id);

        $params = local_annoto_get_jsparam($course->id, 0);

        $this->assertEquals($child->id, $params['mediaGroupCategoryId']);
        $this->assertSame('Contracts', $params['mediaGroupCategory']);
        $this->assertSame('LAW-C', $params['mediaGroupCategoryIdNumber']);
        $this->assertSame('Faculty of Law / Contracts', $params['mediaGroupCategoryPath']);
        $this->assertSame(get_course($course->id)->fullname, $params['mediaGroupTitle']);

        set_config('groupcategoryprefix', 1, 'local_annoto');
        $params = local_annoto_get_jsparam($course->id, 0);

        $this->assertSame('Contracts / ' . get_course($course->id)->fullname, $params['mediaGroupTitle']);
    }
}
