# HomeWeb

HomeWeb is a local file management app for Windows. Browse folders, upload files, preview media, and manage storage from your browser.

## Download for Windows

**[Download HomeWeb Setup (.exe)](https://github.com/PardhivVasupalli/HomeWeb/raw/refs/heads/main/dist/HomeWeb-Setup.exe)**

For 64-bit Windows. The installer includes everything needed to run HomeWeb. No XAMPP installation is required.

1. Download and open `HomeWeb-Setup.exe`.
2. Finish installation and double-click the HomeWeb desktop shortcut.
3. Sign in as administrator and select your drives in **Settings → Storage locations**.

HomeWeb opens in your default browser. To stop it, select **Settings → Stop HomeWeb**.

**[Download HomeWeb Uninstaller (.exe)](https://github.com/PardhivVasupalli/HomeWeb/raw/refs/heads/main/dist/HomeWeb-Uninstall.exe)**

To uninstall, stop HomeWeb first, then use Windows Installed Apps or run the uninstaller. Your stored files and app data are kept.

## Source Code

Browse the files on GitHub or [download the project as a ZIP](https://github.com/PardhivVasupalli/HomeWeb/archive/refs/heads/main.zip).

| Folder | Contents |
| --- | --- |
| [pages](pages/) | PHP pages for the dashboard, file browser, and settings |
| [api](api/) | File and upload endpoints |
| [includes](includes/) | Shared PHP components |
| [css](css/) | Stylesheets |
| [js](js/) | Browser scripts |
| [packaging](packaging/) | Windows launcher, installer, and build scripts |

The ZIP contains the source and Windows installers. For a normal installation, use the Setup download above.

## Features

- Browse, search, rename, copy, and move files
- Resume large-file uploads
- Preview images, audio, video, PDFs, and text
- Recover deleted files from the recycle bin
- Create read-only share links
- Select storage drives and manage settings

## Development

HomeWeb uses PHP, HTML, CSS, and JavaScript. To build the Windows installer, see [packaging instructions](packaging/README.md).

For a local PHP development setup, place the project in XAMPP's `htdocs/HomeWeb` directory, start Apache, and open `http://localhost/HomeWeb/`. XAMPP is only needed for this development setup.
