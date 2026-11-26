param(
    [Parameter(Mandatory=$true)][string]$SourceRoot,
    [Parameter(Mandatory=$true)][string]$DestinationRoot
)

$ErrorActionPreference = 'Stop'
$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
if (-not (Test-Path -LiteralPath $chrome)) { throw "Chrome not found: $chrome" }
$srcRoot = (Get-Item -LiteralPath $SourceRoot).FullName
New-Item -ItemType Directory -Force -Path $DestinationRoot | Out-Null
$dstRoot = (Get-Item -LiteralPath $DestinationRoot).FullName
$tempRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('smart-thesis-r21-svg-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $tempRoot | Out-Null

try {
    $files = Get-ChildItem -LiteralPath $srcRoot -Recurse -File -Filter '*.svg' |
        Where-Object { $_.FullName -notmatch '[\\/]rendered[\\/]' }
    foreach ($file in $files) {
        $svg = Get-Content -Raw -LiteralPath $file.FullName
        $m = [regex]::Match($svg, '<svg[^>]*\bwidth="([0-9.]+)(?:px)?"[^>]*\bheight="([0-9.]+)(?:px)?"', 'IgnoreCase')
        if (-not $m.Success) { throw "Missing SVG width/height: $($file.FullName)" }
        $width = [math]::Ceiling([double]$m.Groups[1].Value)
        $height = [math]::Ceiling([double]$m.Groups[2].Value)
        $html = @"
<!doctype html><meta charset="utf-8">
<style>
@page { size: ${width}px ${height}px; margin: 0; }
html, body { margin: 0; padding: 0; width: ${width}px; height: ${height}px; overflow: hidden; }
svg { display: block; width: ${width}px; height: ${height}px; }
</style>
$svg
"@
        $tempHtml = Join-Path $tempRoot ($file.BaseName + '-' + [guid]::NewGuid().ToString('N') + '.html')
        [System.IO.File]::WriteAllText($tempHtml, $html, [System.Text.UTF8Encoding]::new($false))
        $relativeDir = $file.DirectoryName.Substring($srcRoot.Length).TrimStart([char[]]'\/')
        $outDir = if ([string]::IsNullOrWhiteSpace($relativeDir)) { $dstRoot } else { Join-Path $dstRoot $relativeDir }
        New-Item -ItemType Directory -Force -Path $outDir | Out-Null
        $outPdf = Join-Path $outDir ($file.BaseName + '.pdf')
        $savedPreference = $ErrorActionPreference
        $ErrorActionPreference = 'Continue'
        & $chrome --headless --disable-gpu --no-pdf-header-footer --print-to-pdf="$outPdf" $tempHtml 2>$null | Out-Null
        $ErrorActionPreference = $savedPreference
        if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath $outPdf)) { throw "Chrome PDF export failed: $($file.FullName)" }
    }
    Write-Output "Vector PDFs exported: $($files.Count)"
}
finally {
    if (Test-Path -LiteralPath $tempRoot) { Remove-Item -LiteralPath $tempRoot -Recurse -Force }
}
