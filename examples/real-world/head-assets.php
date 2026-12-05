<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Aegean Voyages — Template Head Asset Integration (site/templates/_head.php).
 *
 * Emits CSP nonces, SRI integrity hashes, React Fast Refresh in HMR dev mode,
 * optional '@' entry points, and versioned image URLs via vite()->asset().
 */
$vite = vite()
	->useBuildDirectory('build')
	->useNonce()
	->useIntegrity('integrity')
	->withReactRefresh(true)
	->useScriptTagAttributes(['defer' => true]);

$cspNonce = (string) $vite->nonce();
header("Content-Security-Policy: script-src 'self' 'nonce-{$cspNonce}';");

echo $vite->withEntries([
	'assets/css/app.css',
	'assets/js/app.ts',
	'@assets/js/charter-map.ts', // Silently skipped if file does not exist
]);

$heroLogoUrl = $vite->asset('assets/images/aegean-crest.svg');
