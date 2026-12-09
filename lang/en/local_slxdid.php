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
 * English strings for local_slxdid.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowpadding'] = 'Accept DNIs with fewer than 8 digits';
$string['allowpadding_desc'] = 'If enabled, a DNI such as "1234567R" is left-padded with zeros ("01234567R") before validating it.';
$string['cliduplicate'] = 'DUPLICATE  user {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clifixed'] = 'FIXED      user {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clihelp'] = 'Report invalid and non-normalised DNI/NIE values of the configured profile field.

Options:
--fix        Rewrite normalisable values in their normalised form (invalid and duplicated ones are never touched)
-h, --help   Print this help

Example:
$ sudo -u www-data /usr/bin/php local/slxdid/cli/check.php --fix';
$string['cliinvalid'] = 'INVALID    user {$a->userid} ({$a->username}): \'{$a->value}\'';
$string['clinofield'] = 'The configured profile field "{$a}" does not exist.';
$string['clinormalisable'] = 'NORMALISE  user {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clisummary'] = 'Summary: {$a->ok} ok, {$a->normalisable} normalisable, {$a->fixed} fixed, {$a->duplicate} duplicated, {$a->invalid} invalid';
$string['duplicateid'] = 'This DNI/NIE is already registered.';
$string['fieldshortname'] = 'Profile field shortname';
$string['fieldshortname_desc'] = 'Shortname of the custom profile field that holds the DNI/NIE.';
$string['invalidid'] = 'The DNI/NIE is not valid. Check the numbers and the letter.';
$string['pluginname'] = 'DNI/NIE validation';
$string['privacy:metadata'] = 'The DNI/NIE validation plugin does not store any personal data.';
