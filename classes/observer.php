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
 * Event observers that normalise the DNI/NIE after it has been saved.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid;

use local_slxdid\local\validator;

/**
 * Observers for user_created and user_updated.
 */
class observer {
    /**
     * User created (signup, admin, web services, uploads) or updated (profile edit forms).
     *
     * @param \core\event\base $event A \core\event\user_created or \core\event\user_updated event.
     */
    public static function user_changed(\core\event\base $event): void {
        self::normalise_user((int)$event->objectid);
    }

    /**
     * Rewrite the stored value in its normalised form when it is valid and does not collide with another user.
     *
     * Profile edit forms have no validation hook in Moodle 5.3, so invalid values saved there are kept untouched and, in
     * interactive web requests, a warning notification is queued.
     *
     * @param int $userid
     * @return string Outcome: 'none', 'unchanged', 'normalised', 'invalid' or 'duplicate'.
     */
    public static function normalise_user(int $userid): string {
        global $DB;

        $field = validator::get_field();
        if (!$field) {
            return 'none';
        }
        $record = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]);
        if (!$record || trim((string)$record->data) === '') {
            return 'none';
        }

        $normalised = validator::normalise($record->data, validator::padding_enabled());
        if (!validator::is_valid_normalised($normalised)) {
            self::warn(get_string('invalidid', 'local_slxdid'));
            return 'invalid';
        }
        if ($normalised === $record->data) {
            return 'unchanged';
        }
        if (validator::find_duplicate((int)$field->id, $normalised, $userid) !== null) {
            self::warn(get_string('duplicateid', 'local_slxdid'));
            return 'duplicate';
        }
        $DB->set_field('user_info_data', 'data', $normalised, ['id' => $record->id]);
        return 'normalised';
    }

    /**
     * Queue a warning only for interactive web requests.
     *
     * @param string $message Message to show.
     */
    private static function warn(string $message): void {
        if (CLI_SCRIPT || (defined('WS_SERVER') && WS_SERVER) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
            return;
        }
        \core\notification::warning($message);
    }
}
