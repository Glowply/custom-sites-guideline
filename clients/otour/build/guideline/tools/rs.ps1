param([string]$Url, [int]$Width = 1440, [string]$Shot, [string]$Dir)
# One logged-out capture for the real-store check's `shoot` mode, ported from ship-now/tools/real-store-check.js:
# a fresh tab, the device size, the page settled (scrolled through, images and fonts loaded), the check's own page
# findings, then a full-page JPEG. Uses the session's headless Chrome on port 9333.
$ErrorActionPreference = 'Stop'
$tab = Invoke-RestMethod -Method Put "http://127.0.0.1:9333/json/new?about:blank"
$c = New-Object System.Net.WebSockets.ClientWebSocket
$c.Options.KeepAliveInterval = [TimeSpan]::FromSeconds(30)
$c.ConnectAsync([Uri]$tab.webSocketDebuggerUrl, [Threading.CancellationToken]::None).Wait()
$script:n = 0
function Send-Cdp($method, $params) {
  $script:n++
  $msg = @{ id = $script:n; method = $method; params = $params } | ConvertTo-Json -Depth 10 -Compress
  $b = [Text.Encoding]::UTF8.GetBytes($msg)
  $c.SendAsync((New-Object ArraySegment[byte] (, $b)), 'Text', $true, [Threading.CancellationToken]::None).Wait()
  $buf = New-Object byte[] 1048576
  while ($true) {
    $ms = New-Object IO.MemoryStream
    do { $r = $c.ReceiveAsync((New-Object ArraySegment[byte] (, $buf)), [Threading.CancellationToken]::None).Result; $ms.Write($buf, 0, $r.Count) } while (-not $r.EndOfMessage)
    $o = [Text.Encoding]::UTF8.GetString($ms.ToArray()) | ConvertFrom-Json
    if ($o.id -eq $script:n) { return $o }
  }
}
try {
  $mobile = $Width -lt 768
  Send-Cdp 'Emulation.setDeviceMetricsOverride' @{ width = $Width; height = $(if ($mobile) { 844 } else { 900 }); deviceScaleFactor = 1; mobile = $mobile } | Out-Null
  Send-Cdp 'Emulation.setTouchEmulationEnabled' @{ enabled = $mobile } | Out-Null
  Send-Cdp 'Page.navigate' @{ url = $Url } | Out-Null
  Start-Sleep -Seconds 4
  Send-Cdp 'Runtime.evaluate' @{ expression = [IO.File]::ReadAllText("$Dir\settle.js"); awaitPromise = $true; returnByValue = $true } | Out-Null
  $res = Send-Cdp 'Runtime.evaluate' @{ expression = [IO.File]::ReadAllText("$Dir\check.js"); returnByValue = $true }
  if ($res.result.exceptionDetails) { $found = '{"error":"check failed"}' } else { $found = $res.result.result.value }
  $m = Send-Cdp 'Page.getLayoutMetrics' @{}
  $h = [Math]::Min([Math]::Ceiling($m.result.cssContentSize.height), 16000)
  $img = Send-Cdp 'Page.captureScreenshot' @{ format = 'jpeg'; quality = 78; captureBeyondViewport = $true; clip = @{ x = 0; y = 0; width = $Width; height = $h; scale = 1 } }
  [IO.File]::WriteAllBytes($Shot, [Convert]::FromBase64String($img.result.data))
  Write-Output $found
} finally {
  $c.Dispose()
  Invoke-RestMethod "http://127.0.0.1:9333/json/close/$($tab.id)" | Out-Null
}
