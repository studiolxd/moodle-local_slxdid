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
 * Callbacks of local_slxdid.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Validate the DNI/NIE on the signup form (called by core_login_validate_extend_signup_form()).
 *
 * @param array $data Submitted form values.
 * @return array Errors indexed by form element name.
 */
function local_slxdid_validate_extend_signup_form($data) {
    $field = \local_slxdid\local\validator::get_field();
    if (!$field) {
        return [];
    }
    $element = 'profile_field_' . $field->shortname;
    if (!isset($data[$element]) || !is_string($data[$element])) {
        return [];
    }
    $error = \local_slxdid\local\validator::validation_error($data[$element], (int)$field->id, 0);
    return $error === null ? [] : [$element => $error];
}
