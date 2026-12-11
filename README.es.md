# local_slxdid — Validación y normalización de DNI/NIE

English: [README.md](README.md)

Plugin local de Moodle (4.5 a 5.3, versión beta 0.2.0) de Studio LXD, genérico para cualquier plataforma que identifique a sus usuarios por DNI/NIE.
Valida y normaliza el DNI/NIE guardado en un campo de perfil personalizado (por defecto `nationalid`).

## Qué hace

- **DNI/NIF**: 8 dígitos + letra de control `"TRWAGMYFPDXBNJZSQVHLCKE"[número % 23]`.
- **NIE**: `X`, `Y` o `Z` + 7 dígitos + letra; se sustituye X→0, Y→1, Z→2 y se aplica el algoritmo del DNI.
- **Normalización**: mayúsculas y sin espacios, puntos, guiones ni barras (`12.345.678-z` → `12345678Z`).
- **Relleno de ceros** (opcional, activo por defecto): `1234567R` → `01234567R`. Solo para DNI (los NIE exigen 7 dígitos).
- **Unicidad sobre el valor normalizado**: `12345678z` y `12345678Z` colisionan.
- Mensaje de error: «El DNI/NIE no es válido. Comprueba los números y la letra.» (y «Este DNI/NIE ya está registrado.»).

## Integración con Moodle (APIs verificadas en el core de 4.5 a 5.3)

| Punto | Mecanismo | Comportamiento |
|---|---|---|
| Formulario de registro (`login/signup.php`) | callback `local_slxdid_validate_extend_signup_form()` (lib.php), invocado por `core_login_validate_extend_signup_form()` | **Rechaza** valores inválidos o duplicados con error en el campo. |
| Alta de usuario (registro, admin, servicios web, carga CSV) | observer `\core\event\user_created` | Reescribe el valor normalizado en `user_info_data` (el core guarda los datos de perfil antes de lanzar el evento). |
| Edición de perfil (`user/edit.php`, `user/editadvanced.php`) | observer `\core\event\user_updated` | Normaliza tras guardar. |

**Limitación conocida:** Moodle (hasta la 5.3) no ofrece ningún hook ni callback para añadir validación a los formularios de edición de
perfil (`profile_validation()` solo delega en las clases de campo). Por eso, en esos formularios un valor inválido **no se
bloquea**: se conserva tal cual y se muestra un aviso (notificación) al usuario; los valores duplicados tampoco se reescriben.
La validación estricta sí se aplica en el registro. Los valores inválidos existentes se localizan con la herramienta CLI.

## Requisitos

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`).
- PHP 8.1 o superior (el mínimo que exija la versión de Moodle).
- Un campo de perfil personalizado de tipo texto para el DNI/NIE (por defecto con nombre corto `nationalid`); para validar en el
  registro, el campo debe estar marcado como «Mostrar en la página de registro».
- Sin dependencias de otros plugins.

## Instalación

1. Copiar la carpeta a `local/slxdid` (en Moodle 5.1 o superior, `public/local/slxdid`).
2. Ejecutar `admin/cli/upgrade.php` (o *Administración del sitio → Notificaciones*).

## Configuración

*Administración del sitio → Plugins → Plugins locales → Validación de DNI/NIE*:

- **Nombre corto del campo de perfil** (`fieldshortname`, por defecto `nationalid`).
- **Aceptar DNI con menos de 8 dígitos** (`allowpadding`, por defecto sí).

## Herramienta CLI

```sh
php public/local/slxdid/cli/check.php        # informe (no modifica nada)
php public/local/slxdid/cli/check.php --fix  # normaliza lo normalizable
```

Informa de valores `INVALID`, `DUPLICATE` y `NORMALISE` (mensajes traducidos al idioma del sitio) y de un resumen final;
con `--fix` solo reescribe los normalizables y sin duplicado. La lógica está en `\local_slxdid\local\checker`.

## Pruebas e integración continua

- **PHPUnit** (`tests/*_test.php`): validador (normalización, algoritmo, duplicados, mensajes), observers, callback del registro,
  auditoría de la CLI (`checker`) y privacy provider. El generador `tests/generator/lib.php` crea el campo de perfil.
- **Behat** (`tests/behat/dni_validation.feature`, etiqueta `@local_slxdid`): registro con DNI/NIE inválido, válido y duplicado,
  normalización al editar el perfil y página de ajustes.
- **GitHub Actions** (`.github/workflows/ci.yml`): `moodle-plugin-ci` (phplint, phpmd, phpcs, phpdoc, validate, savepoints,
  mustache, grunt, PHPUnit y Behat) sobre Moodle 4.5, 5.1, 5.2 y 5.3 (PHP 8.1 a 8.4, PostgreSQL 17 y MariaDB 11.4).

```sh
vendor/bin/phpunit --testsuite local_slxdid_testsuite
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags @local_slxdid
```

## Privacidad

Implementa `null_provider`: el plugin no almacena datos propios; solo valida y normaliza un campo de perfil del core.

## Necesidad que cubre

Identificar con fiabilidad a las personas usuarias (ciudadanía, personal de la organización…) mediante un DNI/NIE válido y
único, evitando duplicados por diferencias de formato.

## Licencia

© 2026 Studio LXD. Este programa es software libre: puede redistribuirlo y/o modificarlo bajo los términos de la
[GNU General Public License](https://www.gnu.org/licenses/gpl-3.0.html) publicada por la Free Software Foundation, versión 3
o (a su elección) cualquier versión posterior.
