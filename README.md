# Vite for ProcessWire

> **Documentation:** [docs.totoglu.com/vite/](https://docs.totoglu.com/vite/)

Integrates Vite with ProcessWire CMS/CMF for modern frontend asset bundling, Hot Module Replacement (HMR), Subresource Integrity (SRI), Content Security Policy (CSP) nonces, and production manifest resolution.

Call the global `vite()` helper (or `\Totoglu\Vite\Vite`) from any ProcessWire template or module to emit dev-server HMR tags during development and content-hashed, preloaded production tags from `manifest.json` in production.

## Requirements

| Requirement | Minimum Version |
| --- | --- |
| PHP | `>= 8.3` |
| ProcessWire | `>= 3.0.165` |
| Node.js / Vite | Vite 7.x or 8.x (Node.js LTS) |

## Installation

### Composer (Recommended)

```bash
composer require trk/processwire-vite
```

### Manual / Modules Directory

Place this repository at `site/modules/Vite/`, then open **Modules → Site → Refresh** and click **Install** next to **Vite**.

On install (`___install()`), the module copies starter stub files (`package.json`, `vite.config.js`, `.env`, and sample `assets/` entries) from `stubs/templates/` into `site/templates/` without overwriting existing files.

## Quick Start

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $sanitizer->entities($page->title) ?></title>
	<?= vite([
		'assets/css/app.css',
		'assets/js/app.js',
		"@assets/js/templates/{$page->template->name}.js",
	]) ?>
</head>
<body>
	<h1><?= $sanitizer->entities($page->title) ?></h1>
</body>
</html>
```

### Static Asset URLs

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

$logoUrl = vite()->asset('assets/images/logo.png');
```

### React Fast Refresh (HMR)

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

echo vite()
	->withReactRefresh()
	->withEntries(['assets/js/app.jsx']);
```

### Isolated Multi-Build Instances

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

echo \Totoglu\Vite\Vite::copy()
	->useRootPath(__DIR__)
	->useRootUrl($this->wire()->config->urls->siteModules . 'MyModule/')
	->useBuildDirectory('dist')
	->useHotFile('hot')
	->withEntries(['resources/ts/widget.ts']);
```

### Custom HTML Tag Attributes

```php
<?php

declare(strict_types=1);

namespace ProcessWire;

setting('vite.scriptTagAttributes', [
	'data-turbo-track' => 'reload',
	'defer' => true,
]);

setting('vite.styleTagAttributes', static function (
	string $src,
	string $url,
	array $chunk,
	array $manifest
): array {
	return [
		'data-entry' => !empty($chunk['isEntry']) ? '1' : false,
	];
});
```

## Configuration

Configure defaults in **Modules → Configure → Vite**, override them per environment with `setting('vite', [...])`, or override them per call with fluent `use*()` methods. Precedence from lowest to highest: module config → `setting('vite', [...])` → fluent `use*()` overrides.

| Option | Type | Default | Description |
| --- | --- | --- | --- |
| `rootPath` | `string` | `$config->paths->templates` | Filesystem base path used to resolve Vite assets, `manifest.json`, and relative `hot` files. |
| `rootUrl` | `string` | `$config->urls->templates` | Public URL prefix used to build asset URLs. |
| `buildDirectory` | `string` | `'build'` | Build output directory relative to `rootPath` / `rootUrl`. |
| `hotFile` | `string\|null` | `'hot'` | Path to the HMR `hot` file (relative to `rootPath` or absolute). Empty string / `null` disables HMR detection. |
| `manifest` | `string` | `'manifest.json'` | Manifest filename checked at `{buildDirectory}/{manifest}` and `{buildDirectory}/.vite/{manifest}`. |
| `integrity` | `string\|false` | `'integrity'` | Manifest chunk key used for Subresource Integrity (SRI), or `false` to disable SRI. |
| `nonce` | `string\|null` | `null` | Content Security Policy nonce applied to emitted tags (`useNonce()` generates a 40-char hex nonce when called with `null`). |

## Hooks

`ProcessWire\Vite` registers a single `Modules::saveConfig` before-hook to block configuration mutations when `$config->demo` is enabled. `___install()` is hookable for customizing starter stub scaffolding.

## Security & Permissions

- **Demo Mode Protection:** Blocks `Modules::saveConfig` for `Vite` with `WirePermissionException` when `$config->demo` is `true`, and suppresses error log writes in `__toString()` during demo mode.
- **XSS & Attribute Injection Defense:** All emitted attribute names and values are escaped via `$this->wire()->sanitizer->entities()`, and malformed attribute keys containing whitespace, quotes, `=`, `/`, `<`, `>`, backticks, or control characters are dropped.
- **Path Traversal & Symlink Defense:** Relative `buildDirectory`, `manifest`, and `@optional` entry paths reject NUL bytes and `..` traversal segments; `@optional` existence checks reject symlinks and verify `realpath()` confinement under `rootPath`.
- **Bounded Manifest & Hot File Reads:** Manifest files are bounded to 16 MiB with strict JSON depth (`64`) and `JSON_THROW_ON_ERROR`. HMR `hot` files are bounded to 4 KiB and validated as `http://` or `https://` URLs with zero quotes, whitespace, angle brackets, or backslashes.
- **Zero Persistent Artifacts:** Creates no custom database tables, permissions, or caches. Uninstalling `Vite` leaves user-edited files in `site/templates/` intact.

## License

MIT License — see `composer.json`.
