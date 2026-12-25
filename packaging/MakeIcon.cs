using System;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.Drawing.Imaging;
using System.IO;

internal static class MakeIcon
{
    private static GraphicsPath Rounded(float x, float y, float width, float height, float radius)
    {
        var path = new GraphicsPath();
        float diameter = radius * 2;
        path.AddArc(x, y, diameter, diameter, 180, 90);
        path.AddArc(x + width - diameter, y, diameter, diameter, 270, 90);
        path.AddArc(x + width - diameter, y + height - diameter, diameter, diameter, 0, 90);
        path.AddArc(x, y + height - diameter, diameter, diameter, 90, 90);
        path.CloseFigure();
        return path;
    }

    private static byte[] Render(int size)
    {
        using (var bitmap = new Bitmap(size, size, PixelFormat.Format32bppArgb))
        using (var graphics = Graphics.FromImage(bitmap))
        {
            graphics.SmoothingMode = SmoothingMode.AntiAlias;
            graphics.ScaleTransform(size / 256f, size / 256f);
            using (var outline = Rounded(8, 8, 240, 240, 52))
            using (var background = new LinearGradientBrush(new Rectangle(8, 8, 240, 240),
                Color.FromArgb(8, 175, 215), Color.FromArgb(47, 62, 184), 55f))
                graphics.FillPath(background, outline);
            using (var pen = new Pen(Color.White, 9))
            {
                pen.StartCap = LineCap.Round;
                pen.EndCap = LineCap.Round;
                pen.LineJoin = LineJoin.Round;
                graphics.DrawLines(pen, new[] { new Point(54, 104), new Point(128, 48), new Point(202, 104) });
            }
            using (var white = new SolidBrush(Color.White))
            using (var accent = new SolidBrush(Color.FromArgb(21, 109, 169)))
            {
                foreach (int top in new[] { 111, 153 })
                {
                    using (var rack = Rounded(65, top, 126, 34, 10)) graphics.FillPath(white, rack);
                    graphics.FillEllipse(accent, 78, top + 11, 12, 12);
                    graphics.FillRectangle(accent, 104, top + 14, 64, 6);
                }
            }
            using (var stream = new MemoryStream())
            {
                bitmap.Save(stream, ImageFormat.Png);
                return stream.ToArray();
            }
        }
    }

    private static void Main(string[] args)
    {
        int[] sizes = { 16, 32, 48, 64, 128, 256 };
        byte[][] images = Array.ConvertAll(sizes, Render);
        using (var writer = new BinaryWriter(File.Create(args[0])))
        {
            writer.Write((ushort)0);
            writer.Write((ushort)1);
            writer.Write((ushort)sizes.Length);
            int offset = 6 + 16 * sizes.Length;
            for (int index = 0; index < sizes.Length; index++)
            {
                writer.Write((byte)(sizes[index] == 256 ? 0 : sizes[index]));
                writer.Write((byte)(sizes[index] == 256 ? 0 : sizes[index]));
                writer.Write((byte)0);
                writer.Write((byte)0);
                writer.Write((ushort)1);
                writer.Write((ushort)32);
                writer.Write(images[index].Length);
                writer.Write(offset);
                offset += images[index].Length;
            }
            foreach (byte[] image in images) writer.Write(image);
        }
    }
}
