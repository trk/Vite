---
name: pw-vite
description: "Use when integrating Vite asset bundling, HMR hot-file detection, manifest.json resolution, CSP nonces, SRI integrity hashes, React Fast Refresh, or isolated copy() multi-builds in ProcessWire via vite() or Totoglu\\Vite\\Vite."
---

# ProcessWire Vite (`Totoglu\Vite\Vite`)

Standalone ProcessWire module for rendering Vite HMR dev-server tags and content-hashed production manifest tags (`<link rel="preload">`, `<link rel="modulepreload">`, `<link rel="stylesheet">`, `<script type="module">`).

## Key Entry Points

- **Config Module:** `$this->wire()->vite` (`ProcessWire\Vite`) — holds persisted module settings (`rootPath`, `rootUrl`, `buildDirectory`, `hotFile`, `manifest`, `integrity`, `nonce`).
- **Runtime Service:** `\Totoglu\Vite\Vite::instance()` / `\Totoglu\Vite\Vite::copy()` — resolves assets and renders HTML tags.
- **Global Helper:** `vite(array|string|null $entries = null): \Totoglu\Vite\Vite` (`functions.php`, available in both `ProcessWire` and global namespaces).

## Configuration Precedence (Lowest → Highest)

1. Module config (**Modules → Configure → Vite** / `ProcessWire\Vite`)
2. Global `setting('vite', [...])` (values may be scalars or lazy callables)
3. Fluent per-instance overrides (`useRootPath`, `useRootUrl`, `useBuildDirectory`, `useHotFile`, `useManifest`, `useIntegrity`, `useNonce`)

## Common Patterns

### Render Template Entries with Optional `@` Assets

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

echo vite([
	'assets/css/app.css',
	'assets/js/app.js',
	"@assets/js/templates/{$page->template->name}.js",
]);
```

Prefixing an entry with `@` skips it silently if the source file does not exist under `rootPath` (confined via `realpath()` and symlink rejection).

### Isolated Secondary / Module Build

Always call `\Totoglu\Vite\Vite::copy()` when targeting a second build directory so fluent overrides never mutate the shared singleton:

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

echo \Totoglu\Vite\Vite::copy()
	->useRootPath(__DIR__)
	->useRootUrl($this->wire()->config->urls->siteModules . 'MyModule/')
	->useBuildDirectory('dist')
	->useHotFile('hot')
	->withEntries(['resources/ts/app.ts']);
```

### CSP Nonces, SRI & Custom Tag Attributes

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

$vite = \Totoglu\Vite\Vite::copy()
	->useNonce() // Generates a 40-char cryptographic hex nonce when null
	->useIntegrity('integrity') // Pass false to disable SRI
	->useScriptTagAttributes(['defer' => true]);

echo $vite->withEntries(['assets/js/app.js']);
```

### Static Asset URLs & React Fast Refresh

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

$logoUrl = vite()->asset('assets/images/logo.png');

echo vite()
	->withReactRefresh()
	->withEntries(['assets/js/app.jsx']);
```

## Testing & Verification

Reset singleton and static manifest caches between tests with `\Totoglu\Vite\Vite::flush(true)`:

```bash
./vendor/bin/phpstan analyse -c site/modules/Vite/phpstan.neon --no-progress --memory-limit=1G
php vendor/bin/wire test site/modules/Vite/tests --json
```
