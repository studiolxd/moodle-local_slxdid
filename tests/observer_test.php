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
 * PHPUnit tests for the user_created and user_updated observers.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(observer::class)]
/**
 * Tests for {@see \local_slxdid\observer}.
 *
 * @covers \local_slxdid\observer
 */
final class observer_test extends \advanced_testcase {
    /** @var \stdClass Profile field holding the DNI/NIE. */
    private \stdClass $field;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/user/profile/lib.php');

        set_config('allowpadding', 1, 'local_slxdid');
        $this->field = $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field();
    }

    /**
     * Stored value of the field for a user.
     *
     * @param int $userid User id.
     * @return string|false
     */
    private function stored(int $userid) {
        global $DB;
        return $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $this->field->id]);
    }

    /**
     * Save a value as the profile edit forms do and trigger user_updated.
     *
     * @param int $userid User id.
     * @param string $value Raw value.
     */
    private function update_profile(int $userid, string $value): void {
        profile_save_data((object)['id' => $userid, 'profile_field_nationalid' => $value]);
        \core\event\user_updated::create_from_userid($userid)->trigger();
    }

    /**
     * The value is normalised when the user is created.
     */
    public function test_user_created_normalises(): void {
        $user = $this->getDataGenerator()->create_user(['profile_field_nationalid' => '12.345.678-z']);
        $this->assertSame('12345678Z', $this->stored((int)$user->id));
    }

    /**
     * The value is normalised (and padded) when the profile is updated.
     */
    public function test_user_updated_normalises(): void {
        $user = $this->getDataGenerator()->create_user(['profile_field_nationalid' => 'x-1234567 l']);
        $this->assertSame('X1234567L', $this->stored((int)$user->id));

        $this->update_profile((int)$user->id, '1234567l');
        $this->assertSame('01234567L', $this->stored((int)$user->id));
    }

    /**
     * Invalid and colliding values are left untouched.
     */
    public function test_user_updated_keeps_invalid_and_duplicates(): void {
        $this->getDataGenerator()->create_user(['profile_field_nationalid' => '12345678Z']);
        $user = $this->getDataGenerator()->create_user();

        $this->update_profile((int)$user->id, '12345678-z');
        $this->assertSame('12345678-z', $this->stored((int)$user->id));

        $this->update_profile((int)$user->id, '12345678A');
        $this->assertSame('12345678A', $this->stored((int)$user->id));
    }

    /**
     * Outcomes of normalise_user().
     */
    public function test_normalise_user_outcomes(): void {
        global $DB;

        $other = $this->getDataGenerator()->create_user(['profile_field_nationalid' => '12345678Z']);
        $user = $this->getDataGenerator()->create_user();
        $userid = (int)$user->id;

        $this->assertSame('none', observer::normalise_user($userid));

        $DB->insert_record('user_info_data', ['userid' => $userid, 'fieldid' => $this->field->id, 'data' => '  ']);
        $this->assertSame('none', observer::normalise_user($userid));

        $DB->set_field('user_info_data', 'data', 'X1234567L', ['userid' => $userid, 'fieldid' => $this->field->id]);
        $this->assertSame('unchanged', observer::normalise_user($userid));

        $DB->set_field('user_info_data', 'data', 'x1234567l', ['userid' => $userid, 'fieldid' => $this->field->id]);
        $this->assertSame('normalised', observer::normalise_user($userid));
        $this->assertSame('X1234567L', $this->stored($userid));

        $DB->set_field('user_info_data', 'data', 'X1234567A', ['userid' => $userid, 'fieldid' => $this->field->id]);
        $this->assertSame('invalid', observer::normalise_user($userid));

        $DB->set_field('user_info_data', 'data', '12.345.678-Z', ['userid' => $userid, 'fieldid' => $this->field->id]);
        $this->assertSame('duplicate', observer::normalise_user($userid));
        $this->assertSame('12345678Z', $this->stored((int)$other->id));

        set_config('fieldshortname', 'missingfield', 'local_slxdid');
        $this->assertSame('none', observer::normalise_user($userid));
    }

    /**
     * Padding follows the plugin setting.
     */
    public function test_normalise_user_without_padding(): void {
        set_config('allowpadding', 0, 'local_slxdid');
        $user = $this->getDataGenerator()->create_user(['profile_field_nationalid' => '1234567L']);
        $this->assertSame('1234567L', $this->stored((int)$user->id));
        $this->assertSame('invalid', observer::normalise_user((int)$user->id));
    }
}
