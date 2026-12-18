try { Invoke-RestMethod 'http://127.0.0.1:8018/health' | ConvertTo-Json } catch { Write-Warning 'FastAPI not running' }
