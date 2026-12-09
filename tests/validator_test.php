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
 * PHPUnit tests for the DNI/NIE validator.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid;

use local_slxdid\local\validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(validator::class)]
/**
 * Tests for {@see \local_slxdid\local\validator}.
 *
 * @covers \local_slxdid\local\validator
 */
final class validator_test extends \advanced_testcase {
    /**
     * Normalisation cases.
     *
     * @return array[] Raw value, padding flag and expected result.
     */
    public static function normalise_provider(): array {
        return [
            'dots and hyphen' => ['12.345.678-z', true, '12345678Z'],
            'spaces and hyphen in NIE' => [' x-1234567 l ', true, 'X1234567L'],
            'slash and underscore' => ['12345678/z_', true, '12345678Z'],
            'non-breaking space' => ["12345678\u{00A0}Z", true, '12345678Z'],
            'short DNI padded' => ['1234567l', true, '01234567L'],
            'short DNI not padded' => ['1234567l', false, '1234567L'],
            'short NIE never padded' => ['X123456L', true, 'X123456L'],
            'empty' => ['', true, ''],
        ];
    }

    /**
     * Normalisation.
     *
     * @dataProvider normalise_provider
     * @param string $value Raw value.
     * @param bool $pad Padding flag.
     * @param string $expected Expected normalised value.
     */
    #[DataProvider('normalise_provider')]
    public function test_normalise(string $value, bool $pad, string $expected): void {
        $this->assertSame($expected, validator::normalise($value, $pad));
    }

    /**
     * Control letter algorithm (number modulo 23).
     */
    public function test_control_letter(): void {
        $this->assertSame('Z', validator::control_letter('12345678'));
        $this->assertSame('T', validator::control_letter('00000000'));
        $this->assertSame('E', validator::control_letter('00000022'));
        $this->assertSame('T', validator::control_letter('00000023'));
    }

    /**
     * Validity cases.
     *
     * @return array[] Raw value, padding flag and expected validity.
     */
    public static function is_valid_provider(): array {
        return [
            'valid DNI' => ['12345678Z', true, true],
            'valid DNI with format' => ['12.345.678-z', true, true],
            'wrong DNI letter' => ['12345678A', true, false],
            'valid NIE X' => ['X1234567L', true, true],
            'valid NIE Y' => ['Y1234567X', true, true],
            'valid NIE Z' => ['Z1234567R', true, true],
            'wrong NIE letter' => ['X1234567A', true, false],
            'invalid NIE prefix' => ['T1234567L', true, false],
            'short DNI padded' => ['1234567L', true, true],
            'short DNI without padding' => ['1234567L', false, false],
            'too many digits' => ['123456789Z', true, false],
            'no letter' => ['12345678', true, false],
            'garbage' => ['ABC', true, false],
            'empty' => ['', true, false],
        ];
    }

    /**
     * Validation of raw and normalised values.
     *
     * @dataProvider is_valid_provider
     * @param string $value Raw value.
     * @param bool $pad Padding flag.
     * @param bool $expected Expected validity.
     */
    #[DataProvider('is_valid_provider')]
    public function test_is_valid(string $value, bool $pad, bool $expected): void {
        $this->assertSame($expected, validator::is_valid($value, $pad));
        $this->assertSame($expected, validator::is_valid_normalised(validator::normalise($value, $pad)));
    }

    /**
     * Values must be normalised before calling is_valid_normalised().
     */
    public function test_is_valid_normalised_requires_normalised_value(): void {
        $this->assertFalse(validator::is_valid_normalised('12345678z'));
        $this->assertFalse(validator::is_valid_normalised('12.345.678-Z'));
    }

    /**
     * Padding setting.
     */
    public function test_padding_enabled(): void {
        $this->resetAfterTest();

        set_config('allowpadding', 1, 'local_slxdid');
        $this->assertTrue(validator::padding_enabled());
        set_config('allowpadding', 0, 'local_slxdid');
        $this->assertFalse(validator::padding_enabled());
    }

    /**
     * Lookup of the configured profile field.
     */
    public function test_get_field(): void {
        $this->resetAfterTest();

        set_config('fieldshortname', 'nationalid', 'local_slxdid');
        $this->assertNull(validator::get_field());

        $field = $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field();
        $this->assertEquals($field->id, validator::get_field()->id);

        set_config('fieldshortname', '', 'local_slxdid');
        $this->assertNull(validator::get_field());
    }

    /**
     * Duplicate lookup compares normalised values and ignores the excluded and the deleted users.
     */
    public function test_find_duplicate(): void {
        global $DB;
        $this->resetAfterTest();

        $field = $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        // Stored without normalising, as the profile edit forms may leave it.
        $DB->insert_record('user_info_data', ['userid' => $user1->id, 'fieldid' => $field->id, 'data' => '12.345.678-z']);
        $DB->insert_record('user_info_data', ['userid' => $user2->id, 'fieldid' => $field->id, 'data' => 'X1234567L']);

        $this->assertEquals($user1->id, validator::find_duplicate((int)$field->id, '12345678Z'));
        $this->assertEquals($user1->id, validator::find_duplicate((int)$field->id, '12345678Z', (int)$user2->id));
        $this->assertNull(validator::find_duplicate((int)$field->id, '12345678Z', (int)$user1->id));
        $this->assertEquals($user2->id, validator::find_duplicate((int)$field->id, 'X1234567L', (int)$user1->id));
        $this->assertNull(validator::find_duplicate((int)$field->id, '87654321X'));

        delete_user($user1);
        $this->assertNull(validator::find_duplicate((int)$field->id, '12345678Z'));
    }

    /**
     * Validation error messages.
     */
    public function test_validation_error(): void {
        $this->resetAfterTest();

        $field = $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field();
        $fieldid = (int)$field->id;
        $user = $this->getDataGenerator()->create_user(['profile_field_nationalid' => '12345678Z']);

        $this->assertNull(validator::validation_error('', $fieldid));
        $this->assertNull(validator::validation_error('   ', $fieldid));
        $this->assertNull(validator::validation_error('X1234567L', $fieldid));
        $this->assertSame(get_string('invalidid', 'local_slxdid'), validator::validation_error('12345678A', $fieldid));
        $this->assertSame(get_string('duplicateid', 'local_slxdid'), validator::validation_error('12.345.678-z', $fieldid));
        $this->assertNull(validator::validation_error('12.345.678-z', $fieldid, (int)$user->id));

        set_config('allowpadding', 1, 'local_slxdid');
        $this->assertNull(validator::validation_error('1234567L', $fieldid));
        set_config('allowpadding', 0, 'local_slxdid');
        $this->assertSame(get_string('invalidid', 'local_slxdid'), validator::validation_error('1234567L', $fieldid));
    }
}
