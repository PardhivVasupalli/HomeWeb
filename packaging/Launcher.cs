using System;
using System.Diagnostics;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Threading;
using System.Windows.Forms;
using System.Drawing;

internal static class Launcher
{
    [STAThread]
    private static void Main()
    {
        Application.EnableVisualStyles();
        string root = AppDomain.CurrentDomain.BaseDirectory;
        string data = Path.Combine(root, "HomeWeb", "data");
        Directory.CreateDirectory(data);
        using (var mutex = new Mutex(true, "Local\\HomeWebStandalone", out boolCreated))
        {
            if (!boolCreated)
            {
                int existingPort;
                if (File.Exists(Path.Combine(data, "launcher.port")) &&
                    Int32.TryParse(File.ReadAllText(Path.Combine(data, "launcher.port")), out existingPort) &&
                    existingPort > 0 && existingPort <= 65535)
                    OpenBrowser(existingPort);
                else
                    MessageBox.Show("HomeWeb is already starting. Try again in a moment.", "HomeWeb");
                return;
            }
            try
            {
                using (var context = new HomeWebContext(root, data))
                    Application.Run(context);
            }
            catch (Exception error)
            {
                MessageBox.Show("HomeWeb could not start.\n" + error.Message, "HomeWeb");
            }
        }
    }

    private static bool boolCreated;

    internal static void OpenBrowser(int port)
    {
        Process.Start(new ProcessStartInfo("http://127.0.0.1:" + port + "/HomeWeb/") { UseShellExecute = true });
    }

    private sealed class HomeWebContext : ApplicationContext, IDisposable
    {
        private Process server;
        private System.Windows.Forms.Timer monitor;
        private string stopRequest;
        private readonly int port;

        internal HomeWebContext(string root, string data)
        {
            Directory.CreateDirectory(Path.Combine(data, "sessions"));
            stopRequest = Path.Combine(data, "stop-request");
            if (File.Exists(stopRequest)) File.Delete(stopRequest);
            var listener = new TcpListener(IPAddress.Loopback, 0);
            listener.Start();
            port = ((IPEndPoint)listener.LocalEndpoint).Port;
            listener.Stop();
            string runtime = Path.Combine(root, "runtime");
            var info = new ProcessStartInfo
            {
                FileName = Path.Combine(runtime, "php.exe"),
                WorkingDirectory = root,
                Arguments = "-c \"" + Path.Combine(runtime, "php.ini") + "\" -d \"extension_dir=" +
                    Path.Combine(runtime, "ext") + "\" -d \"session.save_path=" +
                    Path.Combine(data, "sessions") + "\" -S 127.0.0.1:" + port + " router.php",
                UseShellExecute = false,
                CreateNoWindow = true,
                RedirectStandardError = true,
                RedirectStandardOutput = true
            };
            server = Process.Start(info);
            server.BeginErrorReadLine();
            server.BeginOutputReadLine();
            bool ready = false;
            for (int attempt = 0; attempt < 100 && !server.HasExited; attempt++)
            {
                try
                {
                    using (var client = new TcpClient()) client.Connect(IPAddress.Loopback, port);
                    ready = true;
                    break;
                }
                catch (SocketException) { Thread.Sleep(100); }
            }
            if (!ready)
            {
                StopServer();
                throw new InvalidOperationException("The bundled PHP server did not start.");
            }
            File.WriteAllText(Path.Combine(data, "launcher.port"), port.ToString());
            monitor = new System.Windows.Forms.Timer { Interval = 1500 };
            monitor.Tick += delegate
            {
                if (File.Exists(stopRequest)) ExitThread();
                else if (server != null && server.HasExited)
                {
                    MessageBox.Show("The HomeWeb server has stopped.", "HomeWeb");
                    ExitThread();
                }
            };
            monitor.Start();
            OpenBrowser(port);
        }

        private void StopServer()
        {
            if (server == null) return;
            try { if (!server.HasExited) server.Kill(); }
            catch (InvalidOperationException) { }
            server.Dispose();
            server = null;
        }

        protected override void ExitThreadCore()
        {
            if (monitor != null) { monitor.Stop(); monitor.Dispose(); monitor = null; }
            StopServer();
            if (File.Exists(stopRequest)) File.Delete(stopRequest);
            base.ExitThreadCore();
        }

        void IDisposable.Dispose()
        {
            if (monitor != null) monitor.Dispose();
            StopServer();
        }
    }
}
