using System;
using System.Diagnostics;
using System.IO;
using System.Reflection;
using System.Text;
using System.Windows.Forms;
using Microsoft.Win32;

internal static class Uninstall
{
    private const string RegistryPath = @"Software\Microsoft\Windows\CurrentVersion\Uninstall\HomeWeb";

    [STAThread]
    private static void Main(string[] args)
    {
        Application.EnableVisualStyles();
        try
        {
            if (args.Length == 0 || args[0] != "--remove")
            {
                if (MessageBox.Show("Uninstall HomeWeb? Your stored files and HomeWeb data will be kept.",
                    "Uninstall HomeWeb", MessageBoxButtons.YesNo, MessageBoxIcon.Question) != DialogResult.Yes) return;
                string helper = Path.Combine(Path.GetTempPath(), "HomeWeb-Uninstall-" + Guid.NewGuid().ToString("N") + ".exe");
                File.Copy(Assembly.GetExecutingAssembly().Location, helper);
                Process.Start(new ProcessStartInfo(helper, "--remove") { UseShellExecute = true });
                return;
            }

            string install = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "HomeWeb", "Program");
            while (IsRunning(install))
            {
                if (MessageBox.Show("HomeWeb is still running. Select Settings → Stop HomeWeb, then click Retry.",
                    "Uninstall HomeWeb", MessageBoxButtons.RetryCancel, MessageBoxIcon.Information) != DialogResult.Retry) return;
            }

            string[] files;
            using (Stream manifest = Assembly.GetExecutingAssembly().GetManifestResourceStream("HomeWeb.Files"))
            using (var reader = new StreamReader(manifest, Encoding.UTF8))
                files = reader.ReadToEnd().Split(new[] { '\r', '\n' }, StringSplitOptions.RemoveEmptyEntries);

            string prefix = Path.GetFullPath(install).TrimEnd(Path.DirectorySeparatorChar) + Path.DirectorySeparatorChar;
            foreach (string file in files)
            {
                string target = Path.GetFullPath(Path.Combine(install, file));
                if (!target.StartsWith(prefix, StringComparison.OrdinalIgnoreCase)) continue;
                if (target.StartsWith(Path.Combine(install, "HomeWeb", "data") + Path.DirectorySeparatorChar,
                    StringComparison.OrdinalIgnoreCase)) continue;
                if (File.Exists(target)) File.Delete(target);
            }
            foreach (string file in files)
            {
                string directory = Path.GetDirectoryName(Path.GetFullPath(Path.Combine(install, file)));
                while (!String.IsNullOrEmpty(directory) && directory.StartsWith(prefix, StringComparison.OrdinalIgnoreCase))
                {
                    try { if (Directory.Exists(directory)) Directory.Delete(directory, false); }
                    catch (IOException) { }
                    directory = Path.GetDirectoryName(directory);
                }
            }
            RemoveShortcut(Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory), "HomeWeb.lnk"));
            string menu = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.Programs), "HomeWeb");
            RemoveShortcut(Path.Combine(menu, "HomeWeb.lnk"));
            RemoveShortcut(Path.Combine(menu, "Uninstall HomeWeb.lnk"));
            if (Directory.Exists(menu) && Directory.GetFileSystemEntries(menu).Length == 0) Directory.Delete(menu);
            using (var key = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Uninstall", true))
                if (key != null) key.DeleteSubKeyTree("HomeWeb", false);
            try { if (Directory.Exists(install)) Directory.Delete(install, false); }
            catch (IOException) { }
            MessageBox.Show("HomeWeb was uninstalled. Your stored files and app data were kept.",
                "Uninstall HomeWeb", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }
        catch (Exception error)
        {
            MessageBox.Show("Uninstall could not finish. Close HomeWeb and try again.\n\n" + error.Message,
                "Uninstall HomeWeb", MessageBoxButtons.OK, MessageBoxIcon.Error);
        }
    }

    private static bool IsRunning(string install)
    {
        foreach (Process process in Process.GetProcessesByName("HomeWeb"))
        {
            using (process)
            {
                try
                {
                    if (String.Equals(process.MainModule.FileName, Path.Combine(install, "HomeWeb.exe"),
                        StringComparison.OrdinalIgnoreCase)) return true;
                }
                catch (InvalidOperationException) { }
            }
        }
        return false;
    }

    private static void RemoveShortcut(string path)
    {
        if (File.Exists(path)) File.Delete(path);
    }
}
