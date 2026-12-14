# ============================================
# Reverse Engineering MCP Servers Installation
# Run as Administrator in PowerShell
# ============================================

Write-Host "🔧 Installing Reverse Engineering MCP Servers..." -ForegroundColor Cyan

# ============================================
# 1. Install Prerequisites
# ============================================

Write-Host "`n📦 Installing Node.js packages (npm)..." -ForegroundColor Yellow

# MCP servers via npm
npm install -g @modelcontextprotocol/server-filesystem
npm install -g @modelcontextprotocol/server-sqlite
npm install -g @modelcontextprotocol/server-redis
npm install -g @modelcontextprotocol/server-github
npm install -g @radareorg/radare2-mcp

Write-Host "`n🐍 Installing Python packages (pip)..." -ForegroundColor Yellow

# GhidraMCP
pip install ghidra-mcp

# Optional: Additional RE tools
pip install r2pipe  # radare2 Python bindings
pip install lief    # Binary analysis library
pip install capstone  # Disassembly framework
pip install keystone-engine  # Assembly framework

Write-Host "`n✅ Node.js & Python packages installed!" -ForegroundColor Green

# ============================================
# 2. Install Ghidra (Required for GhidraMCP)
# ============================================

Write-Host "`n📥 Checking Ghidra installation..." -ForegroundColor Yellow

$ghidraPath = "C:\Program Files\Ghidra"
if (Test-Path $ghidraPath) {
    Write-Host "✅ Ghidra found at $ghidraPath" -ForegroundColor Green
} else {
    Write-Host "⚠️ Ghidra not found. Installing via Scoop..." -ForegroundColor Yellow
    
    # Check if Scoop is installed
    if (Get-Command scoop -ErrorAction SilentlyContinue) {
        scoop install ghidra
    } else {
        Write-Host "⚠️ Scoop not installed. Please install Ghidra manually:" -ForegroundColor Red
        Write-Host "   1. Download from: https://ghidra-sre.org/" -ForegroundColor Gray
        Write-Host "   2. Extract to: C:\Program Files\Ghidra" -ForegroundColor Gray
        Write-Host "   3. Requires Java 17+ (scoop install temurin17-jdk)" -ForegroundColor Gray
    }
}

# ============================================
# 3. Install radare2 (Required for radare2 MCP)
# ============================================

Write-Host "`n📥 Checking radare2 installation..." -ForegroundColor Yellow

if (Get-Command r2 -ErrorAction SilentlyContinue) {
    Write-Host "✅ radare2 found" -ForegroundColor Green
} else {
    Write-Host "Installing radare2 via Scoop..." -ForegroundColor Yellow
    if (Get-Command scoop -ErrorAction SilentlyContinue) {
        scoop install radare2
    } else {
        Write-Host "⚠️ Please install radare2 manually:" -ForegroundColor Red
        Write-Host "   - Scoop: scoop install radare2" -ForegroundColor Gray
        Write-Host "   - Chocolatey: choco install radare2" -ForegroundColor Gray
        Write-Host "   - Manual: https://rada.re/n/" -ForegroundColor Gray
    }
}

# ============================================
# 4. Start Redis in WSL (if available)
# ============================================

Write-Host "`n🔄 Starting Redis in WSL..." -ForegroundColor Yellow

wsl -d PCMClawUbuntu -- sudo service redis-server start 2>$null
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Redis started in WSL" -ForegroundColor Green
} else {
    Write-Host "⚠️ Could not start Redis in WSL. Try manually:" -ForegroundColor Yellow
    Write-Host "   wsl -d PCMClawUbuntu" -ForegroundColor Gray
    Write-Host "   sudo service redis-server start" -ForegroundColor Gray
}

# ============================================
# 5. Verify Installation
# ============================================

Write-Host "`n🔍 Verifying MCP servers..." -ForegroundColor Cyan

$servers = @(
    @{Name="filesystem"; Cmd="npx @modelcontextprotocol/server-filesystem --help"},
    @{Name="sqlite"; Cmd="npx @modelcontextprotocol/server-sqlite --help"},
    @{Name="redis"; Cmd="npx @modelcontextprotocol/server-redis --help"},
    @{Name="github"; Cmd="npx @modelcontextprotocol/server-github --help"},
    @{Name="radare2-mcp"; Cmd="npx @radareorg/radare2-mcp --help"},
    @{Name="ghidra-mcp"; Cmd="ghidra-mcp --help"}
)

foreach ($server in $servers) {
    try {
        & $server.Cmd.Split(' ')[0] $server.Cmd.Split(' ')[1..100] 2>$null | Out-Null
        Write-Host "✅ $($server.Name) - OK" -ForegroundColor Green
    } catch {
        Write-Host "❌ $($server.Name) - FAILED" -ForegroundColor Red
    }
}

# ============================================
# 6. Test .mcp.json configuration
# ============================================

Write-Host "`n📋 Checking .mcp.json..." -ForegroundColor Cyan

$mcpFile = "C:\Users\LENOVO\Desktop\AI\servicehub\.mcp.json"
if (Test-Path $mcpFile) {
    $config = Get-Content $mcpFile | ConvertFrom-Json
    Write-Host "✅ .mcp.json found with $($config.mcpServers.Count) servers:" -ForegroundColor Green
    $config.mcpServers.PSObject.Properties | ForEach-Object {
        Write-Host "   - $($_.Name): $($_.Value.command) $($_.Value.args -join ' ')" -ForegroundColor Gray
    }
} else {
    Write-Host "❌ .mcp.json not found!" -ForegroundColor Red
}

Write-Host "`n🎉 Installation Complete!" -ForegroundColor Cyan
Write-Host "`nNext Steps:" -ForegroundColor Yellow
Write-Host "1. Restart your AI client (OpenCode/Claude Code) to load MCP servers" -ForegroundColor Gray
Write-Host "2. Test with: 'List files in project' or 'Analyze binary with Ghidra'" -ForegroundColor Gray
Write-Host "3. For Ghidra: Ensure JAVA_HOME points to Java 17+" -ForegroundColor Gray

# ============================================
# 7. Optional: Install additional RE tools
# ============================================

Write-Host "`n📦 Optional additional tools (run if needed):" -ForegroundColor Cyan
Write-Host "   scoop install binwalk       # Firmware analysis" -ForegroundColor Gray
Write-Host "   scoop install apktool       # Android APK reverse engineering" -ForegroundColor Gray
Write-Host "   scoop install jadx          # Android DEX decompiler" -ForegroundColor Gray
Write-Host "   scoop install frida         # Dynamic instrumentation" -ForegroundColor Gray
Write-Host "   pip install pyinstxtractor  # Python executable extractor" -ForegroundColor Gray
Write-Host "   pip install uncompyle6      # Python bytecode decompiler" -ForegroundColor Gray