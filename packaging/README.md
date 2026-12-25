# Windows installation

Build on 64-bit Windows with PHP 8.3, the .NET Framework 4.x compiler, and internet access. Run `packaging/build.ps1` from PowerShell. The optional `-PhpDirectory` parameter points to a Windows x64 PHP installation.

Copy `dist/HomeWeb-Setup.exe` to the other laptop and double-click it. Setup installs HomeWeb for the current Windows account and creates Desktop and Start menu shortcuts. It may request administrator approval to install the Microsoft Visual C++ runtime if it is missing.

Double-click HomeWeb to open it in the default browser. HomeWeb runs in the background until an administrator selects Stop HomeWeb in Settings. Closing the browser tab leaves the server running.

To uninstall, stop HomeWeb in Settings and use Windows Installed Apps or the Start menu uninstall shortcut. Older versions can be exited from the control window or system tray. The uninstaller keeps your stored files and app data. For installations made with the original setup, run `dist/HomeWeb-Uninstall.exe` directly.

The installer starts with no selected drives or user files. Sign in as administrator and select drives in Settings. Existing installations keep their app data when setup is run again. Close HomeWeb before reinstalling.
