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
 * Tests for the style that hides Moodle's manual "Mark as done" button on Annoto completion activities.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class manual_completion_css_test extends \advanced_testcase {
    /**
     * Load the global functions under test.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/annoto/lib.php');
    }

    /**
     * The style hides the manual completion button of exactly the given course modules.
     *
     * @covers ::local_annoto_manual_completion_css
     */
    public function test_manual_completion_css(): void {
        $this->assertSame('', local_annoto_manual_completion_css([]));

        $html = local_annoto_manual_completion_css([12, '34']);

        $this->assertStringStartsWith('<style', $html);
        $this->assertStringContainsString('[data-action="toggle-manual-completion"][data-cmid="12"]', $html);
        $this->assertStringContainsString('[data-action="toggle-manual-completion"][data-cmid="34"]', $html);
        $this->assertStringContainsString('display: none', $html);
    }

    /**
     * Only course modules with Annoto completion get their manual completion button hidden.
     *
     * @covers ::local_annoto_manual_completion_css_html
     */
    public function test_manual_completion_css_html_lists_annoto_completion_cms(): void {
        global $COURSE, $DB, $PAGE;
        $this->resetAfterTest();
        set_config('clientid', 'client-123', 'local_annoto');
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $annoto = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $manual = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $DB->set_field('course_modules', 'completion', annoto_completion::COMPLETION_TRACKING_AUTOMATIC, ['id' => $annoto->cmid]);
        $PAGE->set_pagetype('course-view-topics');
        $COURSE = get_course($course->id);

        $html = local_annoto_manual_completion_css_html();

        $this->assertStringContainsString('[data-cmid="' . $annoto->cmid . '"]', $html);
        $this->assertStringNotContainsString('[data-cmid="' . $manual->cmid . '"]', $html);
    }
}
