# HomeWeb

HomeWeb is a local PHP file cloud for a trusted home network. It provides a dashboard, file explorer, media viewers, resumable large-file uploads, recycle-bin recovery, read-only share links, duplicate detection, themes, and an administrator control center.

## Quick start

1. Install XAMPP on the server laptop and start Apache.
2. Copy this entire folder, keeping its name as `HomeWeb`, into XAMPP's `htdocs` folder. For example: `C:\xampp\htdocs\HomeWeb` or `H:\XAMPP\htdocs\HomeWeb`.
3. Start with no selected storage drives. Sign in as an administrator and choose drives in **Settings → Storage locations**.
4. Ensure Apache has read/write access to the project data folder and the drives you select.
5. Start Apache, then open `http://localhost/HomeWeb/`.
6. Sign in through **Admin Login**, then immediately use **Settings → Administrator password** to set a unique password of at least 12 characters.

The initial local credentials in `config.php` are only a first-run fallback. For an additional layer, set `HOME_SERVER_ADMIN_USERNAME` and `HOME_SERVER_ADMIN_PASSWORD` as Apache environment variables before first sign-in.

## Main controls

- **Files**: search, sort, list/grid views, multi-select, copy, move, rename, favorites, safe deletion, and right-click actions.
- **Upload**: administrator-only chunked uploads with resume after cancel, per-file removal, clear queue, retry behavior, and destination-folder navigation. The centered Browse button is deliberately compact and square-edged.
- **Settings**: storage health, password change, theme and reduced-motion choices, recycle-bin restore/permanent deletion, share-link revocation, duplicate scans, and activity history.
- **Share links**: administrator-created, read-only file links that expire in 1–30 days and can use a password.
- **Media**: image metadata/slideshow, audio player controls, video speed memory, PDF viewer, and a safe read-only text viewer.

## Storage locations

HomeWeb detects connected Windows drives in Settings. Select the drives to enable and save the form. Each selected drive uses a `HomeWebFiles` folder at its root. Unchecking a drive removes it from HomeWeb's menus without deleting its files. No drives are enabled by default.

## Moving to another server laptop

Copy the whole `HomeWeb` folder into that laptop's XAMPP `htdocs` directory, start Apache, and open the local URL above. Copy the `HomeWebFiles` folders separately if needed and select the corresponding drives in Settings. Keep the folder name `HomeWeb` unless you also update `APP_BASE_URL`.

## Security notes

- Changes to files, uploads, settings, recycle-bin actions, and share links require an administrator session and a CSRF token.
- Deleted items move to a hidden `.recycle-bin` folder inside their storage location. It is hidden from normal browsing; permanently deleting it from Settings cannot be undone.
- `data/` stores audit data, password hashes, and share metadata. Its `.htaccess` denies direct web access; make sure Apache allows project `.htaccess` overrides.
- The included `.htaccess` has large-upload PHP limits. Restart Apache after changing upload limits or `php.ini`.
- If you expose HomeWeb beyond your private network, place it behind HTTPS, use a strong unique administrator password, and add network authentication or a VPN. It is designed for trusted home use, not anonymous public hosting.

## Verification

There is no bundled automated PHP test suite. After changing configuration, verify these flows in a browser: admin login, one small upload, cancel/resume an upload, recycle and restore a test file, share/revoke a test file, and switch themes. JavaScript syntax has been checked with Node.js.
