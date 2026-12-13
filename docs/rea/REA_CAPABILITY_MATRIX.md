# REA Capability Matrix

**Investigation date:** 2026-12-12  
**Reference target:** `https://easyformapply.com/` (public pages only)  
**REA package:** `rea-agents` 6.10.1  
**MCP client:** OpenCode 2.4.5  
**Negotiated MCP protocol:** 2025-11-25  
**Live catalog:** 263 MCP tools and 6 guided prompts  
**Catalog digest:** `62c90a6f14e5bca55fd374cf47de20008f65d740f3d3c631fb0821905fc46744`

## 1. Connection and readiness evidence

| Check | Observed result | Confidence / limitation |
|---|---|---|
| Initial OpenCode MCP inventory | REA was absent. Only `chrome-devtools`, `context7`, `fast-anything`, `firecrawl`, and `playwright` were connected. | Direct `opencode mcp list` output. |
| Installed REA | Global package `C:\Users\LENOVO\AppData\Roaming\npm\node_modules\rea-agents`, version 6.10.1. | Direct package metadata and `rea.mjs --version`. |
| Runtime prerequisite | Host Node 24.15.0 is too old for REA 6.10.1, which requires Node 22.23.4+, 24.22.1+, or 26.12.1+. A package-local Node 24.22.1 runtime was used without changing project dependencies. | Direct runtime failure followed by successful `node@24.22.1` launch. |
| Project-local registration | Added `rea` to the existing project `opencode.json`, preserving all existing MCP entries. The pre-edit file was backed up to `C:\Users\LENOVO\AppData\Local\Temp\opencode-servicehub-pre-rea-20261212-061402.json`. | Direct file edit; final `opencode mcp list` reports `✓ rea connected`. |
| Live server alignment | `binary_session` reported package/server version 6.10.1, catalog alignment `aligned`, no open native target, and browser/static/evidence tools available. | Direct MCP result from the running REA server. |
| CLI doctor | `rea doctor --client opencode --json` ran under supported Node and returned `healthy: false`. The selected global registration at `C:\Users\LENOVO\.config\opencode\opencode.jsonc` could not be parsed by REA (`InvalidSymbol` at offset 7197). | Read-only doctor result. This global file was not edited. The working project-local MCP connection is independent evidence, not a claim that global doctor is healthy. |
| Setup dry run | `setup --client opencode --skill=false --dry-run --json` returned `needs_human` with no planned actions because of the same global JSONC parse failure. | Read-only result; no setup changes applied. |
| Native analysis providers | Ghidra, IDA, Kuna, and JADX are not configured; Hopper is unsupported on this Windows host. | Live `binary_session` and doctor. These limitations do not block the documented CDP/web tools. |
| General RE toolbox | Only Node/npx and curl were present in the independent reverse-engineering toolbox check; most native, debugger, mobile, and firmware tools were absent. | Environment inventory only; not a statement about REA's embedded static analyzers. |

### Guided prompts discovered through the live MCP server

`guided_workflows(action: "list")` returned:

1. `investigate_feature` — trace a feature through artifact, symbol, and function evidence.
2. `compare_application_versions` — compare shipped artifacts without treating missing evidence as equality.
3. `verify_reconstruction` — evaluate a finite reconstruction specification against retained evidence.
4. `trace_crash` — correlate a crash with static and optional runtime evidence.
5. `audit_residual_unknowns` — audit unresolved questions and evidence-qualified resolution.
6. `prepare_bounded_process_capture` — design a bounded process experiment.

Rendering a prompt returns guidance only; it does not inspect a target or change session state.

## 2. Supported website and browser capabilities

The following tools were present in the live catalog and listed as available by `binary_session`.

| Capability | Actual REA MCP tool and required target contract | Output / evidence | Important boundaries |
|---|---|---|---|
| Discover browser pages | `list_browser_targets({ cdp_endpoint, allowed_origins?, discovery_timeout_ms? })` | Target IDs and exact URLs, with URL userinfo removed. | Requires a **loopback CDP endpoint**, not a website URL. Use the returned target ID for page tools. |
| Passive page inspection | `inspect_web_page({ cdp_endpoint, target_id, allowed_origins?, observation_ms?, include_* })` | Canonical Evidence containing DOM structure, accessibility, scripts, resources, attach-window network/console metadata, workers, and redacted storage inventory. | Passive only: no navigation, clicks, JavaScript evaluation, or page mutation. Defaults to the target's current origin. Optional flags cover accessibility text, console text, JSON/WebSocket shapes, storage keys/fingerprints, and script sources. |
| Current viewport screenshot | `capture_web_screenshot({ cdp_endpoint, target_id, allowed_origins? })` | Inline content-addressed PNG artifact and self-verifying Evidence. | Current visible viewport only. Does not scroll, navigate, or evaluate JavaScript. |
| Driven browser workflow | `capture_browser_scenario({ browser, start_url, actions, environment?, storage?, secrets?, capture?, command_timeout_ms?, detail? })` | Browser-scenario Evidence with step outcomes and explicitly selected screenshots, DOM/accessibility, history, storage, and network artifacts. | Supports launch or loopback-CDP connection. Actions can change state and make requests. Defaults are deliberately minimal: empty storage and URL-only final capture. Network bodies/headers and artifacts must be explicitly requested. Nested schemas must be read before constructing calls. |
| Passive navigation observation | `observe_web_session({ cdp_endpoint, target_id, observation_ms, allowed_origins? })` | Navigation, redirect, lifecycle, and failure events as Evidence. | Arms a finite window while an external user/tool operates the page; it does not perform those interactions itself. |
| Runtime execution coverage | `observe_web_execution({ cdp_endpoint, target_id, observation_ms?, allowed_origins? })` | Nested execution ranges/counts, script hashes, and request-initiator associations. | Resets counters and temporarily disables optimization. Does not navigate, click, or evaluate selected code. Navigation ends document-scoped collection. |
| Event listener inspection | `inspect_web_event_listeners({ cdp_endpoint, target_id, selector, allowed_origins? })` | Listener flags, native callback locations, source ownership, and exact script text/digests. | First main-document CSS match only. Delegated/framework listeners and execution history remain unknown. Does not dispatch events or invoke handlers. |
| Page-declared WebMCP discovery | `discover_webmcp_tools({ cdp_endpoint, target_id, allowed_origins?, observation_ms? })` | Page-declared tool metadata and structural input-schema summaries. | Passive discovery only; REA never invokes or registers the discovered tools. Metadata is untrusted page data. |
| Static web bundle analysis | `analyze_web_bundle({ cdp_endpoint, target_id, allowed_origins?, include_script_sources?, fetch_source_maps?, detail?, view?, ...budgets })` | Static chunk graph, route/endpoint candidates, vendor fingerprints, WebMCP metadata, coverage, and unknowns. | JavaScript is not executed. Source maps are fetched only from allowed origins. Static candidates do not prove runtime reachability or a complete route set. |
| Export retained scripts | `export_web_scripts({ capture_path, output_directory })` | Digest-verified script files, manifest, source URLs, limitations, and an `analysis_input` for static application analysis. | Input is a **local** prior `inspect_web_page` or `capture_browser_scenario` JSON capture containing script sources. No refetch or execution. Output directory must be absent. |
| Static local JS application analysis | `analyze_javascript_application({ input_path, source_paths?, detail?, view?, ...budgets })` | JavaScript Application Graph, semantic relations, route candidates, integrity findings, coverage, and unknowns. | Requires a **local ASAR or extracted JS application directory**, not a URL. Does not execute application source. Summary retains complete Evidence for views. |
| Saved network capture analysis | `inspect_web_network_capture({ capture_path, format, record_ordinals?, sensitive_values?, detail?, ... })` | Source-linked network records, precise values, exposed bytes, coverage, and limitations. | Reads a local HAR 1.2, mitmproxy, SAZ, or supported qlog file. Never fetches recorded URLs. Sensitive values must be declared for redaction. Live browser work requires CDP tools instead. |
| Compare static and observed endpoints | `compare_static_and_observed_endpoints({ application, capture, origin?, detail?, view? })` | Exact/inferred endpoint matches, observed groups, source coverage, and unknowns. | Offline comparison only. “Not observed” is bounded by exercised origins and retained parent coverage; it never proves an endpoint is hidden or absent. |
| Evidence views | `inspect_analysis_view({ source, view })` | Summaries, selected rows, facets, and pages from completed Evidence without rerunning analysis. | Use the producing tool's named view handoff. Compact schemas do not authorize inventing selectors. Page exhaustion does not prove complete discovery or absence. |
| Evidence discovery | `get_evidence_bundle({ detail?, filters?, offset?, limit?, ... })` | Importable bundle, summary metadata, selected complete records, or link inspection. | Reads retained session Evidence only; does not rerun providers. Summary rows are not complete records. |
| Evidence export | `export_evidence_bundle({ path, overwrite? })` | Atomically written deterministic canonical Evidence bundle. | Path is on the REA host. Existing files require `overwrite: true`; preserve Evidence before restarting REA. |

## 3. Explicitly unsupported or unsuitable routes

| Route | Status for this investigation |
|---|---|
| `open_binary("https://easyformapply.com/")` | **Unsupported contract.** `open_binary` requires a validated local artifact/database path. It was not called on a URL. |
| `analyze_javascript_application("https://easyformapply.com/")` | **Unsupported contract.** It requires a local ASAR or extracted application directory. Website scripts must first be captured/exported using supported browser tools. |
| `inspect_web_network_capture("https://easyformapply.com/")` | **Unsupported contract.** It reads a saved local capture and explicitly does not contact recorded URLs. |
| Native disassembly/decompilation of the website | **Not applicable and unavailable.** Native providers are unconfigured/unavailable and are unnecessary for public browser behavior. |
| `validate_browser_scenario` as MCP | **Not advertised in the live 263-tool MCP catalog.** A same-named CLI command exists; it must not be treated as an MCP method. |
| Arbitrary browser execution through passive tools | **Unsupported.** `inspect_web_page`, `capture_web_screenshot`, and `observe_web_session` do not click, navigate, or evaluate page JavaScript. Use `capture_browser_scenario` or a separate browser automation tool for interactions. |
| Authenticated/admin/private inspection | **Out of scope.** No authentication, CAPTCHA, access-control bypass, private customer data, or operator/admin area will be accessed. |

## 4. Result and confidence model

REA evidence-producing tools return canonical Evidence with structured and text representations. Depending on the tool and `detail` setting, the complete record is inline or retained in the session with a summary whose `normalized_result.parent_evidence_id` supports `inspect_analysis_view`. Observations, inferences, and residual unknowns must remain separate throughout this investigation.

For this project:

- **Observed:** directly returned by public HTML/DOM/accessibility, public browser interaction, public network metadata, or REA static analysis.
- **Inferred:** a reconstruction decision derived from observations; never represented as EasyFormApply's private implementation.
- **Unknown:** behavior not exercised, inaccessible without authorization, outside public evidence, or explicitly reported as incomplete by a tool.

## 5. Sources

- Live REA MCP `binary_session`, `guided_workflows`, and tool descriptions/input schemas, 2026-12-12.
- Read-only REA 6.10.1 CLI doctor, setup dry run, guided workflow list, and command inventory.
- REA repository documentation: `docs/reference/mcp-contracts.md`, `docs/getting-started/mcp-prompts.md`, and `docs/getting-started/installation.md` from `https://github.com/morluto/rea`.
- OpenCode MCP documentation: `https://opencode.ai/docs/mcp-servers`.
