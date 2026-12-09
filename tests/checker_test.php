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
 * PHPUnit tests for the audit of stored values (used by cli/check.php).
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slxdid;

use local_slxdid\local\checker;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for {@see \local_slxdid\local\checker}.
 *
 * @covers \local_slxdid\local\checker
 */
#[CoversClass(checker::class)]
final class checker_test extends \advanced_testcase {
    /** @var \stdClass Profile field holding the DNI/NIE. */
    private \stdClass $field;

    /** @var int[] User ids indexed by name. */
    private array $users = [];

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();

        set_config('allowpadding', 1, 'local_slxdid');
        $this->field = $this->getDataGenerator()->get_plugin_generator('local_slxdid')->create_field();

        // Raw values stored directly, as they could be left by imports or by the profile edit forms.
        $values = [
            'ok' => '12345678Z',
            'normalisable' => 'x-1234567 l',
            'short' => '1234567l',
            'duplicate' => '12.345.678-z',
            'invalid' => '12345678A',
            'empty' => '',
            'deleted' => '87654321-x',
        ];
        foreach ($values as $name => $value) {
            $user = $this->getDataGenerator()->create_user(['username' => $name]);
            $this->users[$name] = (int)$user->id;
            $DB->insert_record('user_info_data', ['userid' => $user->id, 'fieldid' => $this->field->id, 'data' => $value]);
        }
        $DB->set_field('user', 'deleted', 1, ['id' => $this->users['deleted']]);
    }

    /**
     * Stored value of the field for a user.
     *
     * @param string $name User name used in setUp().
     * @return string
     */
    private function stored(string $name): string {
        global $DB;
        return $DB->get_field('user_info_data', 'data', ['userid' => $this->users[$name], 'fieldid' => $this->field->id]);
    }

    /**
     * Report mode does not modify anything.
     */
    public function test_report_only(): void {
        $reported = [];
        $counts = checker::run($this->field, false, function (string $status, \stdClass $row, string $normalised) use (&$reported) {
            $reported[$row->username] = [$status, $normalised];
        });

        $this->assertSame([
            checker::OK => 1,
            checker::NORMALISABLE => 2,
            checker::FIXED => 0,
            checker::DUPLICATE => 1,
            checker::INVALID => 1,
        ], $counts);
        $this->assertEqualsCanonicalizing([
            'normalisable' => [checker::NORMALISABLE, 'X1234567L'],
            'short' => [checker::NORMALISABLE, '01234567L'],
            'duplicate' => [checker::DUPLICATE, '12345678Z'],
            'invalid' => [checker::INVALID, '12345678A'],
        ], $reported);
        $this->assertSame('x-1234567 l', $this->stored('normalisable'));
        $this->assertSame('1234567l', $this->stored('short'));
    }

    /**
     * Fix mode rewrites only the normalisable values.
     */
    public function test_fix(): void {
        $counts = checker::run($this->field, true);

        $this->assertSame(2, $counts[checker::FIXED]);
        $this->assertSame(0, $counts[checker::NORMALISABLE]);
        $this->assertSame('X1234567L', $this->stored('normalisable'));
        $this->assertSame('01234567L', $this->stored('short'));
        $this->assertSame('12.345.678-z', $this->stored('duplicate'));
        $this->assertSame('12345678A', $this->stored('invalid'));
        $this->assertSame('87654321-x', $this->stored('deleted'));

        // A second run finds nothing left to fix.
        $counts = checker::run($this->field, true);
        $this->assertSame(0, $counts[checker::FIXED]);
        $this->assertSame(3, $counts[checker::OK]);
    }
}
