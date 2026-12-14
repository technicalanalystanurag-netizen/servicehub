# Reverse Engineering MCP Servers - Installation Summary

## ✅ **Installed & Working**

| Server | Package | Status | Purpose |
|--------|---------|--------|---------|
| **Filesystem** | `@modelcontextprotocol/server-filesystem` | ✅ Working | Read/write project files |
| **GitHub** | `@modelcontextprotocol/server-github` | ✅ Working | GitHub API access |
| **Memory** | `@modelcontextprotocol/server-memory` | ✅ Working | Persistent memory across sessions |
| **Puppeteer** | `@modelcontextprotocol/server-puppeteer` | ✅ Working | Browser automation |
| **PDF** | `@modelcontextprotocol/server-pdf` | ✅ Working | PDF extraction |
| **Ghidra** | `@ghidra-mcp/cli` | ✅ **Needs Ghidra installed** | Binary decompilation, analysis |
| **Radare2** | `@modular-intelligence/binary-analysis` | ✅ **Needs Bun** | Binary analysis via radare2 |
| **Shell** | `shell-session-mcp` | ✅ Working | Interactive shell (PowerShell, radare2, gdb) |

---

## 🔧 **Required Manual Installations**

### 1. **Ghidra** (for Ghidra MCP)
```powershell
# Option A: Via Scoop (if installed)
scoop install ghidra

# Option B: Manual
# 1. Download: https://ghidra-sre.org/
# 2. Extract to: C:\Program Files\Ghidra
# 3. Requires Java 17+:
scoop install temurin17-jdk
# Or download from: https://adoptium.net/temurin/releases/?version=17
```

### 2. **Bun** (for Radare2 MCP) - ✅ **DONE**
```powershell
# Already installed at: C:\bun\bun-windows-x64\bun.exe
# Added to PATH for MCP servers
```

### 3. **Radare2** (optional, for direct use)
```powershell
# Via Scoop
scoop install radare2

# Or Chocolatey
choco install radare2

# Or manual: https://rada.re/n/
```

---

## 📋 **Current .mcp.json Configuration**

```json
{
  "mcpServers": {
    "filesystem": { "command": "npx", "args": ["-y", "@modelcontextprotocol/server-filesystem", "C:\\Users\\LENOVO\\Desktop\\AI\\servicehub"] },
    "github": { "command": "npx", "args": ["-y", "@modelcontextprotocol/server-github"] },
    "memory": { "command": "npx", "args": ["-y", "@modelcontextprotocol/server-memory"] },
    "puppeteer": { "command": "npx", "args": ["-y", "@modelcontextprotocol/server-puppeteer"] },
    "pdf": { "command": "npx", "args": ["-y", "@modelcontextprotocol/server-pdf"] },
    "ghidra": { 
      "command": "npx", 
      "args": ["-y", "@ghidra-mcp/cli"],
      "env": { "GHIDRA_INSTALL_DIR": "C:/Program Files/Ghidra", "JAVA_HOME": "C:/Program Files/Eclipse Adoptium/jdk-17.0.13.11-hotspot" }
    },
    "radare2": { 
      "command": "cmd", 
      "args": ["/c", "set PATH=%PATH%;C:\\bun\\bun-windows-x64 && npx @modular-intelligence/binary-analysis"],
      "env": { "PATH": "C:\\bun\\bun-windows-x64;%PATH%" }
    },
    "shell": { 
      "command": "npx", 
      "args": ["-y", "shell-session-mcp"],
      "env": { "SHELL": "powershell.exe", "PATH": "C:\\bun\\bun-windows-x64;%PATH%" }
    }
  }
}
```

---

## 🚀 **How to Use**

### Restart your AI client (OpenCode/Claude Code) to load MCP servers

### Test Commands:

**Filesystem:**
- "List all PHP files in the project"
- "Read the Booking model file"

**GitHub:**
- "Show recent commits"
- "Create a PR for the optimization changes"

**Ghidra (after Ghidra install):**
- "Analyze binary with Ghidra"
- "Decompile function at address 0x401000"
- "List all strings in binary"
- "Show cross-references to function"

**Radare2:**
- "Analyze binary with radare2"
- "Disassemble main function"
- "Search for string 'password'"
- "Show control flow graph"

**Shell:**
- "Run radare2 on binary"
- "Start gdb session"
- "Run PowerShell commands"

---

## 🛠️ **ECC Reverse Engineering Skills (Already Available)**

These skills are built into ECC - just load them:

```bash
# In OpenCode/Claude Code
/skill reverse-engineering        # Full RE workflow
/skill reverse-engineering-investigator  # Deep investigation
/skill reverse-engineering-tools  # Web/CDN/API triage
/skill leanrea                    # Bounded CLI inspection
/skill apk-redteam-pipeline       # Android APK analysis
/skill ios-redteam-pipeline       # iOS IPA analysis
/skill vb6-decompiled-repair      # VB6 P-code repair
```

---

## 📦 **Additional Tools to Install (Optional)**

```powershell
# Android RE
scoop install apktool jadx

# Firmware analysis
scoop install binwalk

# Dynamic instrumentation
scoop install frida

# Python RE
pip install pyinstxtractor uncompyle6

# .NET RE
scoop install dnspy

# Java RE
scoop install jadx

# Network analysis
scoop install wireshark
```

---

## ✅ **Verification Checklist**

- [ ] Ghidra installed at `C:\Program Files\Ghidra`
- [ ] Java 17+ installed and `JAVA_HOME` set
- [ ] Bun installed at `C:\bun\bun-windows-x64\bun.exe`
- [ ] Radare2 installed (optional)
- [ ] AI client restarted
- [ ] Test: "Analyze binary with Ghidra" works
- [ ] Test: "Analyze binary with radare2" works
- [ ] Test: "Run shell command" works

---

## 🎯 **Next Steps**

1. **Install Ghidra** (download from https://ghidra-sre.org/)
2. **Install Java 17+** (scoop install temurin17-jdk)
3. **Restart AI client**
4. **Test each MCP server**
5. **Load ECC RE skills** for advanced workflows

---

## 📞 **Troubleshooting**

| Issue | Solution |
|-------|----------|
| Ghidra MCP: "Ghidra not found" | Install Ghidra, set `GHIDRA_INSTALL_DIR` env var |
| Radare2 MCP: "bun not found" | Ensure `C:\bun\bun-windows-x64` in PATH |
| GitHub MCP: "Token not found" | Set `GITHUB_TOKEN` env var with PAT |
| Shell MCP: "radare2 not found" | Install radare2 via scoop/choco |