$procs = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'"
foreach ($p in $procs) {
    if ($p.CommandLine -and $p.CommandLine.Contains('8123')) {
        Stop-Process -Id $p.ProcessId -Force
        Write-Output "Stopped $($p.ProcessId)"
    }
}
