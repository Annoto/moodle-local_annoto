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

use local_annoto\embed\helper;

/**
 * Routing tests for lti/auth.php: launches started by local_annoto (editor select / embed launch) are
 * answered by the plugin, everything else is passed to core /mod/lti/auth.php.
 *
 * lti/auth.php is a script, so these tests cover its routing decision (helper::is_own_hint) and the
 * launch lookup it performs (helper::consume_launch). Nothing here makes a network request.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_annoto\embed\helper::is_own_hint
 * @covers     \local_annoto\embed\helper::consume_launch
 */
final class lti_auth_routing_test extends \advanced_testcase {
    /**
     * lti_message_hint values that must be passed through to /mod/lti/auth.php.
     *
     * @return array
     */
    public static function passthrough_hint_provider(): array {
        return [
            'empty' => [''],
            'not json' => ['ltilaunch_123'],
            'json string' => ['"localannotoembed_abc"'],
            'json array' => ['["localannotoembed_abc"]'],
            'core mod_lti launch' => ['{"cmid":5,"launchid":"ltilaunch5_123456"}'],
            'core content item' => ['{"launchid":"ltilaunch_contentitem123"}'],
            'no launchid' => ['{"cmid":5}'],
            'empty launchid' => ['{"launchid":""}'],
            'numeric launchid' => ['{"launchid":12345}'],
            'object launchid' => ['{"launchid":{"x":"localannotoembed_abc"}}'],
            'prefix not at start' => ['{"launchid":"x_localannotoembed_abc"}'],
            'prefix case differs' => ['{"launchid":"LocalAnnotoEmbed_abc"}'],
        ];
    }

    /**
     * Requests not started by local_annoto go to core.
     *
     * @dataProvider passthrough_hint_provider
     * @param string $hint
     */
    public function test_passthrough_hints(string $hint): void {
        $this->assertFalse(helper::is_own_hint($hint));
        // auth.php never consumes a hint it passes through; consume_launch agrees it is not ours.
        $this->assertNull(helper::consume_launch($hint));
    }

    /**
     * Hints carrying the plugin's launch id prefix are handled by the plugin, even when the launch
     * is unknown (it then answers with an "Unknown or expired launch" error instead of core's).
     */
    public function test_own_hint_unknown_launch_is_handled_not_passed_through(): void {
        $this->resetAfterTest();
        $hint = json_encode(['launchid' => helper::LAUNCHID_PREFIX . 'doesnotexist']);
        $this->assertTrue(helper::is_own_hint($hint));
        $this->assertSame([], helper::consume_launch($hint));

        // A launch id with characters outside [A-Za-z0-9_] is ours but never read from the session.
        $hint = json_encode(['launchid' => helper::LAUNCHID_PREFIX . 'a-b']);
        $this->assertTrue(helper::is_own_hint($hint));
        $this->assertSame([], helper::consume_launch($hint));
    }

    /**
     * Both select (deep linking) and launch (resource link) kinds are routed to the plugin and
     * return the stored launch once.
     *
     * @testWith ["deeplink"]
     *           ["launch"]
     * @param string $kind
     */
    public function test_own_hint_is_routed_and_single_use(string $kind): void {
        global $SESSION;
        $this->resetAfterTest();
        $launchid = helper::LAUNCHID_PREFIX . 'abcDEF123';
        $SESSION->$launchid = json_encode([
            'kind' => $kind,
            'typeid' => 7,
            'courseid' => SITEID,
            'targetlinkuri' => 'https://eu.annoto.net/hosts/h1/lti/embed/launch',
            'data' => [],
            'time' => time(),
        ]);
        $hint = json_encode(['launchid' => $launchid]);

        $this->assertTrue(helper::is_own_hint($hint));
        $launch = helper::consume_launch($hint);
        $this->assertSame($kind, $launch['kind']);
        $this->assertFalse(isset($SESSION->$launchid));
        $this->assertSame([], helper::consume_launch($hint));
        // Still ours after use: a replay gets the plugin's error, not core's handler.
        $this->assertTrue(helper::is_own_hint($hint));
    }

    /**
     * Stored launches older than an hour are rejected.
     */
    public function test_expired_launch_is_rejected(): void {
        global $SESSION;
        $this->resetAfterTest();
        $launchid = helper::LAUNCHID_PREFIX . 'old';
        $SESSION->$launchid = json_encode(['kind' => helper::KIND_LAUNCH, 'time' => time() - HOURSECS - 10]);
        $this->assertSame([], helper::consume_launch(json_encode(['launchid' => $launchid])));
    }

    /**
     * lti/auth.php hands every request whose hint is not ours to core's endpoint before doing anything else.
     */
    public function test_auth_script_delegates_to_core(): void {
        global $CFG;
        $source = file_get_contents($CFG->dirroot . '/local/annoto/lti/auth.php');
        $this->assertMatchesRegularExpression(
            '~if\s*\(\s*!helper::is_own_hint\(\$ltimessagehintenc\)\s*\)\s*\{\s*(//[^\n]*\n\s*)*' .
                'require\(\$CFG->dirroot\s*\.\s*\'/mod/lti/auth\.php\'\);\s*exit;~',
            $source
        );
        // The pass-through happens before the plugin consumes the hint.
        $this->assertLessThan(strpos($source, 'helper::consume_launch('), strpos($source, "'/mod/lti/auth.php'"));
    }
}
