# local_slxdid — DNI/NIE validation and normalisation

Español: [README.es.md](README.es.md)

Moodle local plugin by Studio LXD (Moodle 4.5 to 5.3, beta release 0.2.0), generic for any site that identifies its users
by DNI/NIE, the Spanish national identity numbers: the DNI (*Documento Nacional de Identidad*, also used as the NIF tax id)
for Spanish citizens and the NIE (*Número de Identidad de Extranjero*) for foreign residents in Spain.
It validates and normalises the DNI/NIE stored in a custom profile field (`nationalid` by default).

## What it does

- **DNI/NIF**: 8 digits + check letter `"TRWAGMYFPDXBNJZSQVHLCKE"[number % 23]`.
- **NIE**: `X`, `Y` or `Z` + 7 digits + letter; X→0, Y→1, Z→2 are replaced and the DNI algorithm is applied.
- **Normalisation**: upper case, without spaces, dots, hyphens or slashes (`12.345.678-z` → `12345678Z`).
- **Zero padding** (optional, enabled by default): `1234567R` → `01234567R`. Only for DNIs (NIEs require 7 digits).
- **Uniqueness on the normalised value**: `12345678z` and `12345678Z` collide.
- Error messages: "The DNI/NIE is not valid. Check the numbers and the letter." (and "This DNI/NIE is already
  registered.").

## Integration with Moodle (APIs checked in core from 4.5 to 5.3)

| Point | Mechanism | Behaviour |
|---|---|---|
| Signup form (`login/signup.php`) | callback `local_slxdid_validate_extend_signup_form()` (lib.php), called by `core_login_validate_extend_signup_form()` | **Rejects** invalid or duplicated values with an error on the field. |
| User creation (signup, admin, web services, CSV upload) | observer `\core\event\user_created` | Rewrites the normalised value in `user_info_data` (core saves the profile data before triggering the event). |
| Profile editing (`user/edit.php`, `user/editadvanced.php`) | observer `\core\event\user_updated` | Normalises after saving. |

**Known limitation:** Moodle (up to 5.3) has no hook or callback to add validation to the profile editing forms
(`profile_validation()` only delegates to the field classes). So in those forms an invalid value **is not blocked**: it is
kept as entered and the user sees a warning notification; duplicated values are not rewritten either. Strict validation
does apply on signup. Existing invalid values can be found with the CLI tool.

## Requirements

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`).
- PHP 8.1 or later (the minimum required by your Moodle version).
- A custom profile field of type text for the DNI/NIE (by default with the short name `nationalid`); to validate on signup,
  the field must have "Display on signup page?" enabled.
- No dependencies on other plugins.

## Installation

1. Copy the folder to `local/slxdid` (in Moodle 5.1 or later, `public/local/slxdid`).
2. Run `admin/cli/upgrade.php` (or go to *Site administration → Notifications*).

## Configuration

*Site administration → Plugins → Local plugins → DNI/NIE validation*:

- **Profile field shortname** (`fieldshortname`, default `nationalid`).
- **Accept DNIs with fewer than 8 digits** (`allowpadding`, default yes).

## CLI tool

```sh
php public/local/slxdid/cli/check.php        # report (changes nothing)
php public/local/slxdid/cli/check.php --fix  # normalises what can be normalised
```

On Moodle 4.5 and 5.0, which have no `public/` folder, the path is `local/slxdid/cli/check.php`.

It reports `INVALID`, `DUPLICATE` and `NORMALISE` values (messages translated into the site language) and a final summary;
with `--fix` it only rewrites values that can be normalised and have no duplicate. The logic is in
`\local_slxdid\local\checker`.

## Tests and continuous integration

- **PHPUnit** (`tests/*_test.php`): validator (normalisation, algorithm, duplicates, messages), observers, signup callback,
  CLI audit (`checker`) and privacy provider. The generator `tests/generator/lib.php` creates the profile field.
- **Behat** (`tests/behat/dni_validation.feature`, tag `@local_slxdid`): signup with an invalid, valid and duplicated
  DNI/NIE, normalisation when editing the profile, and the settings page.
- **GitHub Actions** (`.github/workflows/ci.yml`): `moodle-plugin-ci` (phplint, phpmd, phpcs, phpdoc, validate, savepoints,
  mustache, grunt, PHPUnit and Behat) on Moodle 4.5, 5.1, 5.2 and 5.3 (PHP 8.1 to 8.4, PostgreSQL 17 and MariaDB 11.4).

```sh
vendor/bin/phpunit --testsuite local_slxdid_testsuite
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags @local_slxdid
```

## Privacy

Implements `null_provider`: the plugin stores no data of its own; it only validates and normalises a core profile field.

## Need it covers

Reliably identifying users (citizens, staff of the organisation…) by a valid and unique DNI/NIE, avoiding duplicates caused
by formatting differences.

## Licence

© 2026 Studio LXD. This program is free software: you can redistribute it and/or modify it under the terms of the
[GNU General Public License](https://www.gnu.org/licenses/gpl-3.0.html) as published by the Free Software Foundation, either
version 3 of the License, or (at your option) any later version.
