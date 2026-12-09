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
 * Spanish strings for local_slxdid.
 *
 * @package    local_slxdid
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowpadding'] = 'Aceptar DNI con menos de 8 dígitos';
$string['allowpadding_desc'] = 'Si se activa, un DNI como «1234567R» se completa con ceros a la izquierda («01234567R») antes de validarlo.';
$string['cliduplicate'] = 'DUPLICADO  usuario {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clifixed'] = 'CORREGIDO  usuario {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clihelp'] = 'Informa de los valores de DNI/NIE inválidos o sin normalizar del campo de perfil configurado.

Opciones:
--fix        Reescribe normalizados los valores normalizables (los inválidos y duplicados nunca se modifican)
-h, --help   Muestra esta ayuda

Ejemplo:
$ sudo -u www-data /usr/bin/php local/slxdid/cli/check.php --fix';
$string['cliinvalid'] = 'INVÁLIDO   usuario {$a->userid} ({$a->username}): \'{$a->value}\'';
$string['clinofield'] = 'No existe el campo de perfil configurado «{$a}».';
$string['clinormalisable'] = 'NORMALIZAR usuario {$a->userid} ({$a->username}): \'{$a->value}\' -> \'{$a->normalised}\'';
$string['clisummary'] = 'Resumen: {$a->ok} correctos, {$a->normalisable} normalizables, {$a->fixed} corregidos, {$a->duplicate} duplicados, {$a->invalid} inválidos';
$string['duplicateid'] = 'Este DNI/NIE ya está registrado.';
$string['fieldshortname'] = 'Nombre corto del campo de perfil';
$string['fieldshortname_desc'] = 'Nombre corto del campo de perfil personalizado que contiene el DNI/NIE.';
$string['invalidid'] = 'El DNI/NIE no es válido. Comprueba los números y la letra.';
$string['pluginname'] = 'Validación de DNI/NIE';
$string['privacy:metadata'] = 'El plugin de validación de DNI/NIE no almacena datos personales.';
