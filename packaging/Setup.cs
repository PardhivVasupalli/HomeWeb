using System;
using System.Diagnostics;
using System.IO;
using System.IO.Compression;
using System.Windows.Forms;
using Microsoft.Win32;

internal static class Setup
{
    [STAThread]
    private static void Main()
    {
        Application.EnableVisualStyles();
        if (MessageBox.Show("Install HomeWeb for your Windows account?", "HomeWeb Setup",
            MessageBoxButtons.YesNo, MessageBoxIcon.Question) != DialogResult.Yes) return;
        try
        {
            string install = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "HomeWeb", "Program");
            Directory.CreateDirectory(install);
            using (Stream payload = typeof(Setup).Assembly.GetManifestResourceStream("HomeWeb.Payload"))
            using (var archive = new ZipArchive(payload, ZipArchiveMode.Read))
            {
                foreach (ZipArchiveEntry entry in archive.Entries)
                {
                    string target = Path.Combine(install, entry.FullName.Replace('/', Path.DirectorySeparatorChar));
                    if (String.IsNullOrEmpty(entry.Name)) { Directory.CreateDirectory(target); continue; }
                    Directory.CreateDirectory(Path.GetDirectoryName(target));
                    using (Stream input = entry.Open())
                    using (Stream output = File.Create(target)) input.CopyTo(output);
                }
            }
            if (!HasRuntime())
            {
                var runtime = Process.Start(new ProcessStartInfo(Path.Combine(install, "runtime", "vc_redist.x64.exe"), "/install /quiet /norestart")
                    { UseShellExecute = true, Verb = "runas" });
                runtime.WaitForExit();
                if (runtime.ExitCode != 0 && runtime.ExitCode != 3010 && runtime.ExitCode != 1638)
                    throw new InvalidOperationException("The Microsoft Visual C++ runtime installation did not complete.");
            }
            string launcher = Path.Combine(install, "HomeWeb.exe");
            CreateShortcut(Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory), "HomeWeb.lnk"), launcher, install);
            string menu = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.Programs), "HomeWeb");
            Directory.CreateDirectory(menu);
            CreateShortcut(Path.Combine(menu, "HomeWeb.lnk"), launcher, install);
            string uninstaller = Path.Combine(install, "HomeWeb-Uninstall.exe");
            CreateShortcut(Path.Combine(menu, "Uninstall HomeWeb.lnk"), uninstaller, install);
            using (var key = Registry.CurrentUser.CreateSubKey(@"Software\Microsoft\Windows\CurrentVersion\Uninstall\HomeWeb"))
            {
                key.SetValue("DisplayName", "HomeWeb");
                key.SetValue("DisplayVersion", "1.0");
                key.SetValue("InstallLocation", install);
                key.SetValue("UninstallString", "\"" + uninstaller + "\"");
                key.SetValue("NoModify", 1, RegistryValueKind.DWord);
                key.SetValue("NoRepair", 1, RegistryValueKind.DWord);
            }
            if (MessageBox.Show("HomeWeb is installed. Open it now?", "HomeWeb Setup",
                MessageBoxButtons.YesNo, MessageBoxIcon.Information) == DialogResult.Yes)
                Process.Start(new ProcessStartInfo(launcher) { UseShellExecute = true });
        }
        catch (Exception error)
        {
            MessageBox.Show("Installation could not finish. Close HomeWeb if it is running and try again.\n\n" + error.Message,
                "HomeWeb Setup", MessageBoxButtons.OK, MessageBoxIcon.Error);
        }
    }

    private static bool HasRuntime()
    {
        using (var key = Registry.LocalMachine.OpenSubKey(@"SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64"))
            return key != null && Convert.ToInt32(key.GetValue("Installed", 0)) == 1;
    }

    private static void CreateShortcut(string path, string target, string directory)
    {
        Type shellType = Type.GetTypeFromProgID("WScript.Shell");
        dynamic shell = Activator.CreateInstance(shellType);
        dynamic shortcut = shell.CreateShortcut(path);
        shortcut.TargetPath = target;
        shortcut.WorkingDirectory = directory;
        shortcut.IconLocation = Path.Combine(directory, "HomeWeb.ico") + ",0";
        shortcut.Description = "Open HomeWeb";
        shortcut.Save();
    }
}
