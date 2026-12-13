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


namespace local_annoto\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\external_location;

/**
 * Privacy provider tests for local_annoto.
 *
 * @package    local_annoto
 * @copyright  Annoto Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_annoto\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Returns the external locations declared by the provider, keyed by name.
     *
     * @return external_location[]
     */
    protected function get_locations(): array {
        $collection = provider::get_metadata(new collection('local_annoto'));
        $locations = [];
        foreach ($collection->get_collection() as $item) {
            $this->assertInstanceOf(external_location::class, $item);
            $locations[$item->get_name()] = $item;
        }
        return $locations;
    }

    /**
     * The plugin stores no personal data; it only declares data sent to Annoto.
     */
    public function test_declares_only_external_locations(): void {
        $locations = $this->get_locations();
        $this->assertEqualsCanonicalizing(
            ['annoto', 'annoto_lti_embed', 'annoto_telemetry'],
            array_keys($locations)
        );
    }

    /**
     * The Embed Annoto Media LTI launches declare the user fields they send.
     */
    public function test_lti_embed_fields(): void {
        $fields = $this->get_locations()['annoto_lti_embed']->get_privacy_fields();
        $this->assertEqualsCanonicalizing(['userid', 'fullname', 'email', 'roles', 'courseid'], array_keys($fields));
    }

    /**
     * Every summary and field string referenced by the provider exists in the language pack.
     */
    public function test_strings_exist(): void {
        $sm = get_string_manager();
        foreach ($this->get_locations() as $location) {
            $this->assertTrue($sm->string_exists($location->get_summary(), 'local_annoto'), $location->get_summary());
            foreach ($location->get_privacy_fields() as $identifier) {
                $this->assertTrue($sm->string_exists($identifier, 'local_annoto'), $identifier);
            }
        }
    }
}
