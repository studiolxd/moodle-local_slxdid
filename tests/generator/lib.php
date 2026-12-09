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
 * Test data generator for local_slxdid.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates the DNI/NIE profile field used by the plugin.
 */
class local_slxdid_generator extends component_generator_base {
    /**
     * Create a text profile field and configure the plugin to use it.
     *
     * @param array $data Field properties overriding the defaults (shortname 'nationalid', datatype 'text').
     * @return \stdClass Record of the user_info_field table.
     */
    public function create_field(array $data = []): \stdClass {
        global $DB;

        $data += [
            'datatype' => 'text',
            'shortname' => 'nationalid',
            'name' => 'DNI/NIE',
            'sortorder' => 1,
        ];
        if (!array_key_exists('categoryid', $data)) {
            $data['categoryid'] = $DB->get_field('user_info_category', 'id', ['name' => 'Identification']) ?:
                $this->datagenerator->create_custom_profile_field_category(['name' => 'Identification', 'sortorder' => 1])->id;
        }
        set_config('fieldshortname', $data['shortname'], 'local_slxdid');

        return $this->datagenerator->create_custom_profile_field($data);
    }
}
