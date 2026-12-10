<?php

declare(strict_types=1);

namespace ProcessWire;

return [
	'title' => 'Vite',
	'summary' => 'Integrates Vite with ProcessWire for modern frontend asset bundling, Hot Module Replacement (HMR), Subresource Integrity (SRI), CSP nonces, and production manifest resolution.',
	'version' => 104,
	'href' => 'https://github.com/trk/processwire-vite',
	'icon' => 'code',
	'singular' => true,
	'autoload' => true,
	'requires' => [
		'ProcessWire>=3.0.165',
		'PHP>=8.3.0',
	],
];
