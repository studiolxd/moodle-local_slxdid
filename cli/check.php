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
 * CLI: report (and optionally normalise) existing DNI/NIE values.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Go up from the script path as it was invoked
// (a relative one from the logical working directory, $PWD, which keeps
// the symlinks); fall back to the relative path for non-symlinked installs.
require((static function (): string {
    $path = $_SERVER['SCRIPT_FILENAME'];
    if ($path[0] !== '/' && getenv('PWD') && realpath(getenv('PWD')) === getcwd()) {
        $path = getenv('PWD') . '/' . $path;
    }
    $dirs = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '..') {
            array_pop($dirs);
        } else if ($part !== '.' && $part !== '') {
            $dirs[] = $part;
        }
    }
    $config = ($path[0] === '/' ? '/' : '') . implode('/', array_slice($dirs, 0, -4)) . '/config.php';
    return is_file($config) ? $config : __DIR__ . '/../../../config.php';
})());
require_once($CFG->libdir . '/clilib.php');

use local_slxdid\local\checker;
use local_slxdid\local\validator;

[$options, $unrecognised] = cli_get_params(['fix' => false, 'help' => false], ['h' => 'help']);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL, $unrecognised)));
}
if ($options['help']) {
    cli_writeln(get_string('clihelp', 'local_slxdid'));
    exit(0);
}

$field = validator::get_field();
if (!$field) {
    cli_error(get_string('clinofield', 'local_slxdid', get_config('local_slxdid', 'fieldshortname')));
}

$counts = checker::run($field, (bool)$options['fix'], function (string $status, \stdClass $row, string $normalised): void {
    cli_writeln(get_string('cli' . $status, 'local_slxdid', (object)[
        'userid' => $row->userid,
        'username' => $row->username,
        'value' => $row->data,
        'normalised' => $normalised,
    ]));
});
cli_writeln(get_string('clisummary', 'local_slxdid', (object)$counts));
