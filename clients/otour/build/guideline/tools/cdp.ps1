param([string]$Url, [int]$Width = 390, [string]$JsFile, [int]$Wait = 6, [string]$Shot, [switch]$Fresh, [switch]$Jpeg)
# Drives the session's own headless Chrome (port 9333): sets the viewport, opens $Url, runs the JS in $JsFile, prints the result.
$ErrorActionPreference = 'Stop'
$list = Invoke-RestMethod http://127.0.0.1:9333/json; $ws = $null; foreach ($p in $list) { foreach ($q in @($p)) { if (-not $ws -and $q.type -eq 'page') { $ws = $q.webSocketDebuggerUrl } } }
$c = New-Object System.Net.WebSockets.ClientWebSocket
$c.Options.KeepAliveInterval = [TimeSpan]::FromSeconds(30)
$c.ConnectAsync([Uri]$ws, [Threading.CancellationToken]::None).Wait()
$script:n = 0
function Send-Cdp($method, $params) {
  $script:n++
  $msg = @{ id = $script:n; method = $method; params = $params } | ConvertTo-Json -Depth 10 -Compress
  $b = [Text.Encoding]::UTF8.GetBytes($msg)
  $c.SendAsync((New-Object ArraySegment[byte] (, $b)), 'Text', $true, [Threading.CancellationToken]::None).Wait()
  $buf = New-Object byte[] 1048576
  while ($true) {
    $ms = New-Object IO.MemoryStream
    do {
      $r = $c.ReceiveAsync((New-Object ArraySegment[byte] (, $buf)), [Threading.CancellationToken]::None).Result
      $ms.Write($buf, 0, $r.Count)
    } while (-not $r.EndOfMessage)
    $txt = [Text.Encoding]::UTF8.GetString($ms.ToArray())
    $o = $txt | ConvertFrom-Json
    if ($o.id -eq $script:n) { return $o }
  }
}
$mobile = $Width -lt 768
Send-Cdp 'Emulation.setDeviceMetricsOverride' @{ width = $Width; height = 900; deviceScaleFactor = 1; mobile = $mobile } | Out-Null
if ($Fresh) { Send-Cdp 'Network.clearBrowserCookies' @{} | Out-Null; Send-Cdp 'Storage.clearDataForOrigin' @{ origin = 'https://glowplylibrary.com'; storageTypes = 'local_storage,session_storage' } | Out-Null }
Send-Cdp 'Page.navigate' @{ url = $Url } | Out-Null
Start-Sleep -Seconds $Wait
$js = [IO.File]::ReadAllText($JsFile)
$res = Send-Cdp 'Runtime.evaluate' @{ expression = $js; returnByValue = $true; awaitPromise = $true }
if ($res.result.exceptionDetails) { Write-Output ("JS error: " + ($res.result.exceptionDetails | ConvertTo-Json -Depth 5 -Compress)) }
else { Write-Output $res.result.result.value }

if ($Shot) {
  $h = (Send-Cdp 'Runtime.evaluate' @{ expression = 'Math.min(12000, document.documentElement.scrollHeight)'; returnByValue = $true }).result.result.value
  Send-Cdp 'Emulation.setDeviceMetricsOverride' @{ width = $Width; height = [int]$h; deviceScaleFactor = 1; mobile = $mobile } | Out-Null
  Start-Sleep -Seconds 3
  $img = Send-Cdp 'Page.captureScreenshot' $(if ($Jpeg) { @{ format = 'jpeg'; quality = 85; captureBeyondViewport = $false } } else { @{ format = 'png'; captureBeyondViewport = $false } })
  [IO.File]::WriteAllBytes($Shot, [Convert]::FromBase64String($img.result.data))
  Write-Output "shot $Shot ${Width}x$h"
}
$c.Dispose()
