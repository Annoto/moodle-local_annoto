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
 * Behat steps for local_annoto (used by the tiny_annoto and atto_annoto features too).
 *
 * @package    local_annoto
 * @category   test
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.
require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps for local_annoto.
 */
class behat_local_annoto extends behat_base {
    /**
     * Creates a site-level LTI 1.3 "Annoto Media Embed" tool and selects it for Embed Annoto Media.
     *
     * Only database records are written; nothing contacts Annoto.
     *
     * @Given /^an Annoto embed LTI tool is configured$/
     */
    public function an_annoto_embed_lti_tool_is_configured(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');

        $now = time();
        $type = (object) [
            'name' => 'Annoto Media Embed',
            'baseurl' => 'https://eu.annoto.net/hosts/behat/lti/embed/select',
            'tooldomain' => 'eu.annoto.net',
            'state' => LTI_TOOL_STATE_CONFIGURED,
            'course' => SITEID,
            'coursevisible' => LTI_COURSEVISIBLE_NO,
            'ltiversion' => LTI_VERSION_1P3,
            'clientid' => 'behatclientid',
            'createdby' => get_admin()->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $type->id = $DB->insert_record('lti_types', $type);
        $config = [
            'toolurl' => $type->baseurl,
            'initiatelogin' => 'https://eu.annoto.net/hosts/behat/lti/login/i1',
            'redirectionuris' => 'https://eu.annoto.net/hosts/behat/lti/embed/select',
        ];
        foreach ($config as $name => $value) {
            $DB->insert_record('lti_types_config', ['typeid' => $type->id, 'name' => $name, 'value' => $value]);
        }
        set_config('embedltitype', $type->id, 'local_annoto');
    }
}
