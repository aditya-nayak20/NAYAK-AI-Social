$ErrorActionPreference = 'Stop'
$ffmpeg = Get-Command ffmpeg -ErrorAction SilentlyContinue
if (-not $ffmpeg) {
  Write-Warning 'FFmpeg is missing. Install FFmpeg and add its bin directory to PATH.'
  exit 1
}
& ffmpeg -version | Select-Object -First 1
Write-Host 'FFmpeg detected.'
