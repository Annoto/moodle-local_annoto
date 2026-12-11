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

/**
 * Unit tests for the Annoto completion scheduled task.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_annoto;

/**
 * Tests for \local_annoto\task\completion.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_annoto\task\completion
 */
final class completion_task_test extends \advanced_testcase {

    /** @var int Required percentage of the video watched. */
    const REQUIRED_TOTALVIEW = 80;

    /** @var int Percentage watched by the learners, below REQUIRED_TOTALVIEW. */
    const WATCHED_TOTALVIEW = 30;

    /**
     * Load the completion API and the persistent, whose file name does not match its class name.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/local/annoto/classes/completion.php');
    }

    /**
     * Record the learner's Annoto progress for the activity.
     *
     * @param int $completionid local_annoto_completion id
     * @param int $userid
     * @param int $watched percentage of the video watched
     */
    protected function add_progress(int $completionid, int $userid, int $watched): void {
        global $DB;
        $DB->insert_record('local_annoto_completiondata', (object)[
            'completionid' => $completionid,
            'userid' => $userid,
            'data' => json_encode(['completion' => $watched]),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Read the stored completion state, bypassing the completion cache.
     *
     * @param int $cmid
     * @param int $userid
     * @return int
     */
    protected function stored_state(int $cmid, int $userid): int {
        global $DB;
        return (int)$DB->get_field('course_modules_completion', 'completionstate',
            ['coursemoduleid' => $cmid, 'userid' => $userid], MUST_EXIST);
    }

    /**
     * A teacher's manual override to complete survives progress below the threshold, while
     * a learner who was not overridden is still set back to incomplete.
     */
    public function test_keeps_teacher_override_below_threshold(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
        set_config('activitycompletion', 1, 'local_annoto');

        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $page = $gen->create_module('page', ['course' => $course->id]);
        // Annoto completion owns the activity's tracking, as lib.php sets it on save.
        $DB->set_field('course_modules', 'completion', annoto_completion::COMPLETION_TRACKING_AUTOMATIC,
            ['id' => $page->cmid]);
        rebuild_course_cache($course->id, true);

        $completionid = $DB->insert_record('local_annoto_completion', (object)[
            'courseid' => $course->id,
            'cmid' => $page->cmid,
            'enabled' => annoto_completion::COMPLETION_TRACKING_AUTOMATIC,
            'totalview' => self::REQUIRED_TOTALVIEW,
            'comments' => 0,
            'replies' => 0,
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $overridden = $gen->create_and_enrol($course, 'student');
        $plain = $gen->create_and_enrol($course, 'student');

        [, $cm] = get_course_and_cm_from_cmid($page->cmid);
        $completion = new \completion_info($course);

        // The teacher marks the learner complete from the Activity completion report.
        $this->setUser($teacher);
        $completion->update_state($cm, COMPLETION_COMPLETE, $overridden->id, true);
        $this->assertEquals($teacher->id,
            $DB->get_field('course_modules_completion', 'overrideby',
                ['coursemoduleid' => $page->cmid, 'userid' => $overridden->id]));

        // A learner completed earlier with no teacher override.
        $DB->insert_record('course_modules_completion', (object)[
            'coursemoduleid' => $page->cmid,
            'userid' => $plain->id,
            'completionstate' => COMPLETION_COMPLETE,
            'overrideby' => null,
            'timemodified' => time(),
        ]);

        $this->add_progress($completionid, $overridden->id, self::WATCHED_TOTALVIEW);
        $this->add_progress($completionid, $plain->id, self::WATCHED_TOTALVIEW);

        // The scheduled task runs as cron does, with admin rights.
        $this->setAdminUser();
        ob_start();
        (new task\completion())->execute();
        ob_end_clean();

        $this->assertSame(COMPLETION_COMPLETE, $this->stored_state($page->cmid, $overridden->id));
        $this->assertSame(COMPLETION_INCOMPLETE, $this->stored_state($page->cmid, $plain->id));
    }
}
