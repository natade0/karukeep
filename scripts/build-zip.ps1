<#
.SYNOPSIS
    Builds the distributable WordPress plugin archive (dist/karukeep.zip).

.DESCRIPTION
    Packages allowlisted plugin files with POSIX forward-slash entry paths so
    the archive extracts cleanly on Linux and FreeBSD servers. Development
    directories such as references/, tests/, docs/, and scripts/ are excluded.
#>

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$distDir  = Join-Path $repoRoot 'dist'
$zipPath  = Join-Path $distDir 'karukeep.zip'

New-Item -ItemType Directory -Path $distDir -Force | Out-Null

if (Test-Path -LiteralPath $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}

$rootFiles = @(
    'karukeep.php',
    'LICENSE',
    'readme.txt'
)

$includeDirs = @(
    'includes',
    'languages'
)

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)

try {
    foreach ($relativeFile in $rootFiles) {
        $fullPath = Join-Path $repoRoot $relativeFile
        if (-not (Test-Path -LiteralPath $fullPath -PathType Leaf)) {
            throw "Required file not found: $relativeFile"
        }

        $entryName = 'karukeep/' + ($relativeFile -replace '\\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zip,
            $fullPath,
            $entryName,
            [System.IO.Compression.CompressionLevel]::Optimal
        ) | Out-Null
    }

    foreach ($dirName in $includeDirs) {
        $dirPath = Join-Path $repoRoot $dirName
        if (-not (Test-Path -LiteralPath $dirPath -PathType Container)) {
            continue
        }

        $files = @(Get-ChildItem -LiteralPath $dirPath -Recurse -File | Where-Object {
            $_.Name -ne '.gitkeep'
        })

        if ($files.Count -eq 0) {
            $zip.CreateEntry("karukeep/$dirName/") | Out-Null
            continue
        }

        foreach ($file in $files) {
            $relPath   = $file.FullName.Substring($repoRoot.Length + 1) -replace '\\', '/'
            $entryName = "karukeep/$relPath"
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $zip,
                $file.FullName,
                $entryName,
                [System.IO.Compression.CompressionLevel]::Optimal
            ) | Out-Null
        }
    }
}
finally {
    $zip.Dispose()
}

Write-Host "Created: $zipPath"
Write-Host 'Entries:'

$check = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
try {
    foreach ($entry in $check.Entries) {
        Write-Host ("  - {0} ({1} bytes)" -f $entry.FullName, $entry.Length)
    }
}
finally {
    $check.Dispose()
}
