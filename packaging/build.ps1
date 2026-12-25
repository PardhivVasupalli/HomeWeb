param(
    [string]$PhpDirectory = 'C:\xampp\php',
    [string]$OutputDirectory = (Join-Path (Split-Path -Parent $PSScriptRoot) 'dist')
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$compiler = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe'
if (!(Test-Path -LiteralPath $compiler)) { throw 'The .NET Framework 4.x compiler is required.' }
if (!(Test-Path -LiteralPath (Join-Path $PhpDirectory 'php.exe'))) { throw 'PHP runtime not found.' }
$stage = Join-Path ([IO.Path]::GetTempPath()) ('HomeWeb-build-' + [Guid]::NewGuid().ToString('N'))
$app = Join-Path $stage 'HomeWeb'
$runtime = Join-Path $stage 'runtime'
New-Item -ItemType Directory -Path $app,$runtime,(Join-Path $runtime 'ext'),$OutputDirectory -Force | Out-Null

foreach ($directory in @('api','css','includes','js','pages')) {
    Copy-Item -LiteralPath (Join-Path $project $directory) -Destination $app -Recurse
}
foreach ($file in @('config.php','index.php','login.php','logout.php','share.php')) {
    Copy-Item -LiteralPath (Join-Path $project $file) -Destination $app
}
Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'router.php') -Destination $stage
Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'php.ini') -Destination $runtime
Copy-Item -LiteralPath (Join-Path $PhpDirectory 'php.exe') -Destination $runtime
Get-ChildItem -LiteralPath $PhpDirectory -File -Filter '*.dll' |
    Where-Object { $_.Name -notin @('php8apache2_4.dll','php8phpdbg.dll') } |
    Copy-Item -Destination $runtime
foreach ($extension in @('fileinfo','openssl','mbstring','exif')) {
    Copy-Item -LiteralPath (Join-Path $PhpDirectory "ext\php_$extension.dll") -Destination (Join-Path $runtime 'ext')
}
Copy-Item -LiteralPath (Join-Path $PhpDirectory 'license.txt') -Destination (Join-Path $runtime 'PHP-LICENSE.txt')

$assets = @(
    @('https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css','vendor/bootstrap/bootstrap.min.css'),
    @('https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js','vendor/bootstrap/bootstrap.bundle.min.js'),
    @('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css','vendor/bootstrap-icons/bootstrap-icons.min.css'),
    @('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/fonts/bootstrap-icons.woff2','vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'),
    @('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/fonts/bootstrap-icons.woff','vendor/bootstrap-icons/fonts/bootstrap-icons.woff')
)
foreach ($asset in $assets) {
    $target = Join-Path $app $asset[1]
    [IO.Directory]::CreateDirectory((Split-Path -Parent $target)) | Out-Null
    Invoke-WebRequest -UseBasicParsing -Uri $asset[0] -OutFile $target
}
$style = Join-Path $app 'css\style.css'
$content = Get-Content -LiteralPath $style -Raw
$content = $content -replace "(?m)^@import url\('https://fonts\.googleapis\.com/[^\r\n]*\);\r?\n", ''
[IO.File]::WriteAllText($style, $content, [Text.UTF8Encoding]::new($false))
Invoke-WebRequest -UseBasicParsing -Uri 'https://aka.ms/vs/17/release/vc_redist.x64.exe' -OutFile (Join-Path $runtime 'vc_redist.x64.exe')

$iconMaker = Join-Path $stage 'MakeIcon.exe'
$icon = Join-Path $stage 'HomeWeb.ico'
& $compiler /nologo "/out:$iconMaker" /reference:System.Drawing.dll (Join-Path $PSScriptRoot 'MakeIcon.cs')
if ($LASTEXITCODE -ne 0) { throw 'Icon generator compilation failed.' }
& $iconMaker $icon
if ($LASTEXITCODE -ne 0) { throw 'Icon generation failed.' }
Remove-Item -LiteralPath $iconMaker
& $compiler /nologo /target:winexe "/win32icon:$icon" "/out:$(Join-Path $stage 'HomeWeb.exe')" /reference:System.Windows.Forms.dll /reference:System.Drawing.dll (Join-Path $PSScriptRoot 'Launcher.cs')
if ($LASTEXITCODE -ne 0) { throw 'Launcher compilation failed.' }
$manifest = Join-Path ([IO.Path]::GetTempPath()) ('HomeWeb-files-' + [Guid]::NewGuid().ToString('N') + '.txt')
$files = @(Get-ChildItem -LiteralPath $stage -Recurse -File | ForEach-Object { $_.FullName.Substring($stage.Length + 1) })
$files += 'HomeWeb-Uninstall.exe'
[IO.File]::WriteAllLines($manifest, $files, [Text.UTF8Encoding]::new($false))
$uninstaller = Join-Path $OutputDirectory 'HomeWeb-Uninstall.exe'
& $compiler /nologo /target:winexe "/win32icon:$icon" "/out:$uninstaller" "/resource:$manifest,HomeWeb.Files" /reference:System.Windows.Forms.dll (Join-Path $PSScriptRoot 'Uninstall.cs')
if ($LASTEXITCODE -ne 0) { throw 'Uninstaller compilation failed.' }
Copy-Item -LiteralPath $uninstaller -Destination $stage
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archive = Join-Path ([IO.Path]::GetTempPath()) ('HomeWeb-payload-' + [Guid]::NewGuid().ToString('N') + '.zip')
[IO.Compression.ZipFile]::CreateFromDirectory($stage, $archive, [IO.Compression.CompressionLevel]::Optimal, $false)
$setup = Join-Path $OutputDirectory 'HomeWeb-Setup.exe'
& $compiler /nologo /target:winexe "/win32icon:$icon" "/out:$setup" "/resource:$archive,HomeWeb.Payload" /reference:System.Windows.Forms.dll /reference:System.IO.Compression.dll /reference:System.IO.Compression.FileSystem.dll /reference:Microsoft.CSharp.dll (Join-Path $PSScriptRoot 'Setup.cs')
if ($LASTEXITCODE -ne 0) { throw 'Setup compilation failed.' }
Write-Output "Installer: $setup"
Write-Output "Build folder: $stage"
