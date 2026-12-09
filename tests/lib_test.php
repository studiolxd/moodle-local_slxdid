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
 * PHPUnit tests for the callbacks in lib.php.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid;

use PHPUnit\Framework\Attributes\CoversFunction;

#[CoversFunction('local_slxdid_validate_extend_signup_form')]
/**
 * Tests for the signup form validation callback.
 *
 * @covers ::local_slxdid_validate_extend_signup_form
 */
final class lib_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/slxdid/lib.php');
        require_once($CFG->dirroot . '/login/lib.php');
    }

    /**
     * Without the configured profile field nothing is validated.
     */
    public function test_no_field(): void {
        $this->resetAfterTest();
        set_config('fieldshortname', 'nationalid', 'local_slxdid');

        $this->assertSame([], local_slxdid_validate_extend_signup_form(['profile_field_nationalid' => '12345678A']));
    }

    /**
     * Signup values are rejected when invalid or already registered.
     */
    public function test_validate_signup(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field(['signup' => 1]);
        $element = 'profile_field_nationalid';

        $this->assertSame([], local_slxdid_validate_extend_signup_form([]));
        $this->assertSame([], local_slxdid_validate_extend_signup_form([$element => ['not', 'a', 'string']]));
        $this->assertSame([], local_slxdid_validate_extend_signup_form([$element => '']));
        $this->assertSame([], local_slxdid_validate_extend_signup_form([$element => '12.345.678-z']));
        $this->assertSame(
            [$element => get_string('invalidid', 'local_slxdid')],
            local_slxdid_validate_extend_signup_form([$element => '12345678A'])
        );

        $this->getDataGenerator()->create_user([$element => '12345678Z']);
        $this->assertSame(
            [$element => get_string('duplicateid', 'local_slxdid')],
            local_slxdid_validate_extend_signup_form([$element => '12345678z'])
        );
    }

    /**
     * The callback is reached through the core signup validation.
     */
    public function test_core_signup_validation_calls_plugin(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field(['signup' => 1]);

        $errors = core_login_validate_extend_signup_form(['profile_field_nationalid' => '12345678A']);
        $this->assertSame(get_string('invalidid', 'local_slxdid'), $errors['profile_field_nationalid'] ?? null);
    }
}
