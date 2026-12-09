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
 * Audit of the DNI/NIE values already stored in the profile field.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid\local;

/**
 * Reports (and optionally normalises) the stored values of the configured profile field.
 */
class checker {
    /** @var string Value already valid and normalised. */
    public const OK = 'ok';

    /** @var string Valid value that can be rewritten in its normalised form. */
    public const NORMALISABLE = 'normalisable';

    /** @var string Valid value rewritten in its normalised form. */
    public const FIXED = 'fixed';

    /** @var string Valid value whose normalised form belongs to another user. */
    public const DUPLICATE = 'duplicate';

    /** @var string Value that is not a valid DNI/NIE. */
    public const INVALID = 'invalid';

    /**
     * Check every non empty value of the field of active users.
     *
     * Invalid and duplicated values are never modified.
     *
     * @param \stdClass $field Profile field record (see {@see validator::get_field()}).
     * @param bool $fix Rewrite normalisable values in their normalised form.
     * @param callable|null $report Called as $report(string $status, \stdClass $row, string $normalised) for every
     *     value that is not {@see self::OK}; $row has the properties id, userid, data and username.
     * @return int[] Number of values per status, indexed by the status constants.
     */
    public static function run(\stdClass $field, bool $fix = false, ?callable $report = null): array {
        global $DB;

        $pad = validator::padding_enabled();
        $counts = array_fill_keys([self::OK, self::NORMALISABLE, self::FIXED, self::DUPLICATE, self::INVALID], 0);
        $rows = $DB->get_recordset_sql(
            "SELECT d.id, d.userid, d.data, u.username
               FROM {user_info_data} d
               JOIN {user} u ON u.id = d.userid AND u.deleted = 0
              WHERE d.fieldid = :fieldid AND " . $DB->sql_isnotempty('user_info_data', 'd.data', false, true) . "
           ORDER BY d.userid",
            ['fieldid' => $field->id]
        );
        foreach ($rows as $row) {
            $normalised = validator::normalise($row->data, $pad);
            if (!validator::is_valid_normalised($normalised)) {
                $status = self::INVALID;
            } else if ($normalised === $row->data) {
                $status = self::OK;
            } else if (validator::find_duplicate((int)$field->id, $normalised, (int)$row->userid) !== null) {
                $status = self::DUPLICATE;
            } else if ($fix) {
                $DB->set_field('user_info_data', 'data', $normalised, ['id' => $row->id]);
                $status = self::FIXED;
            } else {
                $status = self::NORMALISABLE;
            }
            $counts[$status]++;
            if ($status !== self::OK && $report !== null) {
                $report($status, $row, $normalised);
            }
        }
        $rows->close();

        return $counts;
    }
}
