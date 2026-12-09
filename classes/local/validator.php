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
 * Validation and normalisation of Spanish identity numbers (DNI/NIE).
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid\local;

/**
 * Static helpers to normalise, validate and look up DNI/NIE values.
 */
class validator {
    /** @var string Control letters, indexed by number modulo 23. */
    public const LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /**
     * Normalise: uppercase and strip whitespace, dots, hyphens and slashes.
     *
     * If $pad is true, a DNI with fewer than 8 digits (e.g. "1234567R") is left-padded with zeros ("01234567R").
     *
     * @param string $value Raw value.
     * @param bool $pad Left-pad short DNIs with zeros.
     * @return string Normalised value (may still be invalid).
     */
    public static function normalise(string $value, bool $pad = true): string {
        $value = \core_text::strtoupper($value);
        $value = preg_replace('/[\s.\-\/_\x{00A0}]+/u', '', $value) ?? '';
        if ($pad && preg_match('/^(\d{1,7})([A-Z])$/', $value, $m)) {
            $value = str_pad($m[1], 8, '0', STR_PAD_LEFT) . $m[2];
        }
        return $value;
    }

    /**
     * Control letter for the given 8 digit number.
     *
     * @param string $digits Exactly 8 digits.
     * @return string
     */
    public static function control_letter(string $digits): string {
        return self::LETTERS[(int)$digits % 23];
    }

    /**
     * Check an already normalised value (DNI or NIE and control letter).
     *
     * @param string $normalised Value returned by {@see self::normalise()}.
     * @return bool
     */
    public static function is_valid_normalised(string $normalised): bool {
        if (preg_match('/^(\d{8})([A-Z])$/', $normalised, $m)) {
            return self::control_letter($m[1]) === $m[2];
        }
        if (preg_match('/^([XYZ])(\d{7})([A-Z])$/', $normalised, $m)) {
            $digits = strtr($m[1], ['X' => '0', 'Y' => '1', 'Z' => '2']) . $m[2];
            return self::control_letter($digits) === $m[3];
        }
        return false;
    }

    /**
     * Normalise and validate a raw value.
     *
     * @param string $value Raw value.
     * @param bool $pad Left-pad short DNIs with zeros.
     * @return bool
     */
    public static function is_valid(string $value, bool $pad = true): bool {
        return self::is_valid_normalised(self::normalise($value, $pad));
    }

    /**
     * Whether short DNIs are padded (plugin setting).
     *
     * @return bool
     */
    public static function padding_enabled(): bool {
        return (bool)get_config('local_slxdid', 'allowpadding');
    }

    /**
     * Configured profile field record, or null if it does not exist.
     *
     * @return \stdClass|null
     */
    public static function get_field(): ?\stdClass {
        global $DB;
        $shortname = get_config('local_slxdid', 'fieldshortname');
        if ($shortname === false || $shortname === '') {
            return null;
        }
        return $DB->get_record('user_info_field', ['shortname' => $shortname]) ?: null;
    }

    /**
     * Id of another user whose stored value equals the given normalised value (compared after normalising SQL side).
     *
     * @param int $fieldid Profile field id.
     * @param string $normalised Normalised value.
     * @param int $excludeuserid User to ignore (0 for none).
     * @return int|null Conflicting user id.
     */
    public static function find_duplicate(int $fieldid, string $normalised, int $excludeuserid = 0): ?int {
        global $DB;
        $expr = 'UPPER(d.data)';
        foreach ([' ', '.', '-', '/', '_'] as $char) {
            $expr = "REPLACE($expr, '$char', '')";
        }
        $sql = "SELECT d.userid
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid AND d.userid <> :userid AND $expr = :value";
        $rows = $DB->get_records_sql($sql, ['fieldid' => $fieldid, 'userid' => $excludeuserid, 'value' => $normalised], 0, 1);
        return $rows ? (int)reset($rows)->userid : null;
    }

    /**
     * Validate a raw submitted value, returning a lang string error or null.
     *
     * @param string $value Raw value.
     * @param int $fieldid Profile field id.
     * @param int $userid User being edited (0 for new).
     * @return string|null Error message.
     */
    public static function validation_error(string $value, int $fieldid, int $userid = 0): ?string {
        if (trim($value) === '') {
            return null;
        }
        $normalised = self::normalise($value, self::padding_enabled());
        if (!self::is_valid_normalised($normalised)) {
            return get_string('invalidid', 'local_slxdid');
        }
        if (self::find_duplicate($fieldid, $normalised, $userid) !== null) {
            return get_string('duplicateid', 'local_slxdid');
        }
        return null;
    }
}
