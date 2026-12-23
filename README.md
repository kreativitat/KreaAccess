![KreaAccess for Dolibarr by Kreativität Works](img/kreaaccess-banner.webp)

# KreaAccess for Dolibarr

KreaAccess adds authenticator-app verification and centralized access policies to Dolibarr. Users keep their existing password provider and complete a six-digit, time-based one-time password (TOTP) challenge after enrolling an authenticator.

## Features

- TOTP enrollment with a QR code and verification from the user's own session.
- A second-factor challenge during password login.
- Administrator controls for mandatory enrollment and login locks.
- Two-factor status on native Dolibarr user cards.
- Optional Google OAuth login, domain restrictions and shared OAuth configuration.
- Recovery by a Dolibarr super administrator when a user loses access to an authenticator.

Successful Google OAuth login skips the module's local TOTP challenge. Any required Google multi-factor policy must be enforced in Google or Google Workspace.

## Requirements

- Dolibarr 19 or later and PHP 7.1 or later.
- Composer to install the module's locked dependencies.
- A TOTP-compatible authenticator application for password-based two-factor login.
- Dolibarr's native `googleoauth` provider for optional Google login.

## Upgrading from Krea2FactorAuth

The project now lives at [kreativitat/KreaAccess](https://github.com/kreativitat/KreaAccess). Install the new package in the existing `htdocs/custom/krea2factorauth` directory. Keep `krea2factorauth` first in the authentication order and retain the existing Google OAuth callback URL.

The rename preserves module ID `156566`, activation settings, password policies and authenticator enrollments. It requires no database migration or re-enrollment.

The default login uses the KreaAccess shield on a light panel against a dark background. Each company's uploaded logo and configured background color still take precedence. The illustration appears only on wide screens using the default logo and background. The installer includes the artwork and fonts for offline use.

## Installation

1. Place the module at `htdocs/custom/krea2factorauth`. To install from source, run `git clone https://github.com/kreativitat/KreaAccess.git krea2factorauth` inside `htdocs/custom`.
2. Install dependencies from that directory:

   ```bash
   composer install --no-dev
   ```

3. Enable **KreaAccess** in Dolibarr's module administration.
4. Configure Dolibarr's authentication order in `htdocs/conf/conf.php` with this provider first:

   ```php
   $dolibarr_main_authentication = 'krea2factorauth,dolibarr';
   ```

5. Review the module's access policies and complete enrollment with a test account before requiring it for your users.

The provider order is essential. Enabling the module and enrolling a user do not enforce TOTP if `krea2factorauth` is missing or another password provider authenticates first.

If LDAP checks your passwords, select `ldap` as the primary authentication mode in the module setup and keep `krea2factorauth` first in Dolibarr's authentication list.

## User enrollment and recovery

Users open the module's enrollment page, scan the QR code in their authenticator and verify a code to finish enrollment. An administrator viewing another user's card sees that user's status, without receiving their enrollment QR code.

Enrolled users cannot disable their own two-factor authentication. To recover a lost authenticator, a Dolibarr super administrator (an administrator attached to entity 0) verifies the user's identity, opens **Access Management**, finds the account and selects **Reset 2FA**. Confirm **Reset enrollment** to invalidate the previous authenticator and sessions. The user completes fresh setup in their own session. An active Google login can satisfy the mandatory enrollment policy.

When **Enrollment prompt mode** is **Off**, existing authenticators still protect login and the TOTP actions are hidden. An authorized administrator must first enable enrollment in the global module settings. Confirm the user's replacement authenticator works before restoring the previous mode.

## Google login

When Dolibarr provides the native Google OAuth provider, the module adds a **Google login** setup tab.

1. Configure the Google OAuth client from that tab in company/entity 1. These credentials are shared by the login entities.
2. Use the callback and application-policy URLs provided by the setup page in the Google application configuration.
3. Configure allowed domains and any login-email policy you require.
4. Keep `krea2factorauth` first in `htdocs/conf/conf.php`, including before `googleoauth`.

The module callback checks the selected company, the one-time sign-in request and the actual Google address. With custom login emails enabled, at least one configured alias must match an allowed domain. In native mode, check the Dolibarr email and OAuth email. Access Management flags blocked mappings. Correct the login address or the permitted domains before relying on Google as the account's only second factor. A blocked mapping never grants password-only access.

## Development and security

Run the isolated tests with PHP CLI, PDO SQLite, XMLWriter, iconv and ZIP. They use synthetic accounts and an in-memory database.

```bash
composer install --no-dev --no-plugins --no-scripts
php build/prepare-vendor.php
php tests/authentication_provider_test.php
php tests/policy_storage_test.php
php tests/package_test.php
```

Composer runs `build/prepare-vendor.php` after generating the autoloader. With scripts disabled, run it manually before using the module. It adds explicit nullable parameter types to the locked TOTP and QR libraries for PHP 8.4 and later. It checks the original files first and can be run repeatedly. The installer applies the same checks to packaged copies.

Build the installer with `php build/buildzip.php`. Review the explicit file list in that script whenever runtime files or locked dependencies change. The builder checks the archive before replacing the versioned ZIP in PHP's temporary directory and prints its path.

Read [SECURITY.md](SECURITY.md) for secure configuration and vulnerability reporting, and [ChangeLog.md](ChangeLog.md) for release changes.

## License

GPL-3.0-or-later. See [COPYING](COPYING) and [LICENSE](LICENSE).

[Geist](fonts/geist-OFL.txt) and [Newsreader](fonts/newsreader-OFL.txt) are bundled under the SIL Open Font License 1.1.

Maintained by [Kreativität Works](https://kreativitat.com).
