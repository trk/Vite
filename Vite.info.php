<?php

declare(strict_types=1);

namespace ProcessWire;

return [
	'title' => 'Vite',
	'summary' => __('Integrates Vite.js with ProcessWire for a modern frontend development workflow. This module simplifies asset bundling by automatically generating the correct script and style tags for your Vite-powered assets. It supports Hot Module Replacement (HMR) for instant feedback during development and reads Vite\'s manifest file in production for versioned/hashed assets, enabling efficient cache-busting.', __FILE__),
	'version' => 103,
	'icon' => 'code',
	'singular' => true,
	'autoload' => true,
	'requires' => [
		'ProcessWire>=3.0.165',
		'PHP>=8.3.0',
	],
];
