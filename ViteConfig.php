<?php

declare(strict_types=1);

namespace ProcessWire;

/**
 * Module configuration for `Vite` (`Modules > Configure > Vite`).
 */
class ViteConfig extends ModuleConfig
{
	/**
	 * @return array<string, mixed>
	 */
	public function getDefaults(): array
	{
		$config = $this->wire()->config;

		return [
			'rootPath' => (string) $config->paths->templates,
			'rootUrl' => (string) $config->urls->templates,
			'buildDirectory' => 'build',
			'hotFile' => 'hot',
			'integrity' => 'integrity',
			'manifest' => 'manifest.json',
			'nonce' => null,
		];
	}

	public function getInputfields(): InputfieldWrapper
	{
		$modules = $this->wire()->modules;
		$data = array_merge($this->getDefaults(), $this->getArray());
		$vite = $modules->get('Vite');
		$normalized = $vite instanceof Vite ? $vite->normalizeConfig($data) : $data;

		/** @var InputfieldWrapper $wrapper */
		$wrapper = $this->wire(new InputfieldWrapper());

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'rootPath');
		$field->label = $this->_('Root Path');
		$field->description = $this->_('Filesystem base path used to resolve Vite assets and manifest/hot files. Defaults to the ProcessWire templates directory.');
		$field->attr('value', (string) ($normalized['rootPath'] ?? ''));
		$field->notes = $this->_('Example: /var/www/html/site/templates/');
		$field->required = true;
		$wrapper->add($field);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'rootUrl');
		$field->label = $this->_('Root URL');
		$field->description = $this->_('URL base path used to generate asset links. Defaults to the ProcessWire templates URL.');
		$field->attr('value', (string) ($normalized['rootUrl'] ?? ''));
		$field->notes = $this->_('Example: /site/templates/');
		$field->required = true;
		$wrapper->add($field);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'buildDirectory');
		$field->label = $this->_('Build Directory');
		$field->description = $this->_('Name of the build directory (relative to Root Path/URL) where Vite outputs production assets and the manifest.json file.');
		$field->attr('value', (string) ($normalized['buildDirectory'] ?? 'build'));
		$field->required = true;
		$wrapper->add($field);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'hotFile');
		$field->label = $this->_('Hot File');
		$field->description = $this->_('Path to the Vite HMR "hot" file (relative to Root Path, or an absolute path). Leave this field blank to completely disable Hot Module Replacement detection.');
		$field->attr('value', (string) ($normalized['hotFile'] ?? ''));
		$field->notes = $this->_('For example: hot or /var/www/html/public/hot. Leave empty to disable HMR.');
		$wrapper->add($field);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'manifest');
		$field->label = $this->_('Manifest Filename');
		$field->description = $this->_('Name of the Vite manifest file inside the Build Directory. Also checked under .vite/ subdirectory as a fallback.');
		$field->attr('value', (string) ($normalized['manifest'] ?? 'manifest.json'));
		$field->required = true;
		$wrapper->add($field);

		/** @var InputfieldRadios $integrity */
		$integrity = $modules->get('InputfieldRadios');
		$integrity->attr('name', 'integrityToggle');
		$integrity->label = $this->_('Subresource Integrity (SRI)');
		$integrity->description = $this->_('Read integrity hashes from the manifest and add them to generated script/style tags, or disable SRI entirely.');
		$integrity->setOptions([
			'enabled' => $this->_('Enabled — use custom manifest key below'),
			'disabled' => $this->_('Disabled'),
		]);
		$currentIntegrity = $normalized['integrity'] ?? 'integrity';
		$integrity->attr('value', $currentIntegrity === false ? 'disabled' : 'enabled');
		$wrapper->add($integrity);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'integrity');
		$field->label = $this->_('Integrity Manifest Key');
		$field->description = $this->_('Manifest key that holds the SRI hash. Standard Vite/Laravel builds use "integrity".');
		$field->attr('value', is_string($currentIntegrity) ? $currentIntegrity : 'integrity');
		$field->showIf('integrityToggle=enabled');
		$wrapper->add($field);

		/** @var InputfieldText $field */
		$field = $modules->get('InputfieldText');
		$field->attr('name', 'nonce');
		$field->label = $this->_('CSP Nonce (optional)');
		$field->description = $this->_('Fixed Content-Security-Policy nonce value to attach to every generated tag. Leave blank to disable or use vite()->useNonce() in templates.');
		$field->attr('value', (string) ($normalized['nonce'] ?? ''));
		$wrapper->add($field);

		return $wrapper;
	}
}
