---
description: "Use when working with ProcessWire Vite (ProcessWire\\Vite / Totoglu\\Vite\\Vite), configuring HMR hot files, manifest resolution, CSP nonces, SRI integrity hashes, custom tag attribute resolvers, isolated copy() builds, or the global vite() helper."
---

# AI Agent Guidelines for `ProcessWire\Vite` (`Totoglu\Vite`)

## Context Pointers

- **Public signatures, fluent configuration, and tag output behavior:** read [`API.md`](API.md).
- **Task playbook and code templates:** read [`.agents/skills/pw-vite/SKILL.md`](.agents/skills/pw-vite/SKILL.md).
- **Module configuration schema and starter stubs:** `ViteConfig.php` and `stubs/templates/`.

## Core Architectural Rules

1. **Standalone Layer-0 Module Boundary:**
   - `site/modules/Vite/` has **zero** first-party module dependencies (depends only on ProcessWire core and PHP `>= 8.3`).
   - Never reference upper-layer or sibling ProcessWire modules anywhere in `site/modules/Vite/`.

2. **Two-Class Separation (`ProcessWire\Vite` vs `Totoglu\Vite\Vite`):**
   - `ProcessWire\Vite` (`Vite.module.php`) is the `ConfigurableModule` registered at `$this->wire()->vite` that stores normalized module settings, enforces `$config->demo` protection on `Modules::saveConfig`, registers the `Totoglu\Vite` namespace, loads `functions.php`, and copies starter stubs on `___install()`.
   - `Totoglu\Vite\Vite` (`src/Vite.php`) is the `Wire`-derived runtime service (accessed via `vite()`, `\Totoglu\Vite\Vite::instance()`, or `\Totoglu\Vite\Vite::copy()`) that resolves HMR hot files, reads and caches `manifest.json`, traverses transitive `imports` and `css` chunks, and renders escaped HTML tags.

3. **Security & Core-Native Invariants:**
   - Escape all HTML attributes with `$this->wire()->sanitizer->entities(..., ENT_QUOTES | ENT_SUBSTITUTE)` and reject malformed attribute keys.
   - Read manifest and `hot` files via `$this->wire()->files->fileGetContents()` with explicit byte-size bounds, `json_decode(..., true, 64, JSON_THROW_ON_ERROR)`, and strict `http://` / `https://` URL validation for HMR `hot` files.
   - Reject `..` traversal and NUL bytes in `buildDirectory`, `manifest`, and `@optional` entries, and confine `@optional` file existence checks via `realpath()` + `!is_link()`.

4. **Verification:**
   - `./vendor/bin/phpstan analyse -c site/modules/Vite/phpstan.neon --no-progress --memory-limit=1G`
   - `php vendor/bin/wire test site/modules/Vite/tests --json`
   - `php vendor/bin/wire boost:validate --module=Vite --strict --json`
