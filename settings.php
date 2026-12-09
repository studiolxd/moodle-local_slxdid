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
 * Admin settings of local_slxdid.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_slxdid', get_string('pluginname', 'local_slxdid'));
    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_configtext(
        'local_slxdid/fieldshortname',
        get_string('fieldshortname', 'local_slxdid'),
        get_string('fieldshortname_desc', 'local_slxdid'),
        'nationalid',
        PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_slxdid/allowpadding',
        get_string('allowpadding', 'local_slxdid'),
        get_string('allowpadding_desc', 'local_slxdid'),
        1
    ));
}
