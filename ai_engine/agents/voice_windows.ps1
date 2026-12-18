param(
    [Parameter(Mandatory=$true)][string]$InputPath,
    [Parameter(Mandatory=$true)][string]$OutputPath,
    [ValidateSet('hi','en')][string]$Language = 'hi'
)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Speech
$speech = New-Object System.Speech.Synthesis.SpeechSynthesizer
try {
    $voice = $speech.GetInstalledVoices() | Where-Object {
        $_.Enabled -and $_.VoiceInfo.Culture.TwoLetterISOLanguageName -eq $Language
    } | Select-Object -First 1
    if (-not $voice) { exit 3 }
    $speech.SelectVoice($voice.VoiceInfo.Name)
    $speech.SetOutputToWaveFile($OutputPath)
    $speech.Speak([System.IO.File]::ReadAllText($InputPath, [System.Text.Encoding]::UTF8))
    $speech.SetOutputToNull()
} finally { $speech.Dispose() }
