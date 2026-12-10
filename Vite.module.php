<?php

declare(strict_types=1);

namespace ProcessWire;

/**
 * A Vite adapter for ProcessWire
 *
 * @package   Totoglu Vite
 * @author    Iskender TOTOGLU <iskender@totoglu.com>
 * @link      https://totoglu.com
 * @copyright 2026 Iskender TOTOGLU
 * @license   https://opensource.org/licenses/MIT
 *
 * @property string $rootPath Filesystem base path used to resolve Vite assets (defaults to templates path).
 * @property string $rootUrl URL base path used to generate asset URLs (defaults to templates URL).
 * @property string $buildDirectory The path to the build directory, relative to rootPath/rootUrl.
 * @property string|null $hotFile The path to the "hot" file (relative to rootPath, or absolute).
 * @property string|false $integrity The manifest key used for SRI integrity hashes, or false to disable.
 * @property string $manifest The name of the manifest file inside the build directory.
 * @property string|null $nonce Content Security Policy nonce value applied to generated tags.
 *
 * @method void install()
 */
class Vite extends WireData implements Module, ConfigurableModule
{
	public function __construct()
	{
		parent::__construct();

		$this->wire()->classLoader->addNamespace('Totoglu\Vite', __DIR__ . '/src');

		require_once __DIR__ . '/functions.php';

		$this->setConfigData([]);
	}

	public function wired(): void
	{
		parent::wired();
		$this->wire('vite', $this);
	}

	public function init(): void
	{
		$this->wire()->addHookBefore('Modules::saveConfig', function (HookEvent $event): void {
			$target = $event->arguments(0);
			$targetName = $target instanceof Wire
				? $target->className()
				: (is_object($target) ? wireClassName($target::class, false) : wireClassName((string) $target, false));
			if ($targetName === 'Vite' && (bool) $event->wire()->config->demo) {
				throw new WirePermissionException($this->_('Changes cannot be saved in demo mode.'));
			}
		});
	}

	/**
	 * Default module configuration values.
	 *
	 * @return array{rootPath: string, rootUrl: string, buildDirectory: string, hotFile: string|null, integrity: string|false, manifest: string, nonce: string|null}
	 */
	public function getDefaultConfig(): array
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

	/**
	 * Normalize raw configuration array against module defaults.
	 *
	 * @param array<string, mixed> $data
	 * @return array{rootPath: string, rootUrl: string, buildDirectory: string, hotFile: string|null, integrity: string|false, manifest: string, nonce: string|null}
	 */
	public function normalizeConfig(array $data): array
	{
		$normalized = $this->getDefaultConfig();

		if (($data['integrityToggle'] ?? null) === 'disabled') {
			$data['integrity'] = false;
		}

		foreach ($normalized as $key => $default) {
			if (array_key_exists($key, $data)) {
				$normalized[$key] = \Totoglu\Vite\Vite::normalizeConfigValue($key, $data[$key], $default);
			}
		}

		return $normalized;
	}

	/**
	 * Receive and normalize configuration data from ProcessWire.
	 *
	 * @param array<string, mixed> $data
	 */
	public function setConfigData(array $data): void
	{
		foreach ($this->normalizeConfig($data) as $key => $value) {
			$this->set($key, $value);
		}
	}

	/**
	 * Copy starter stub files into the active templates directory without overwriting existing files.
	 */
	protected function copyStubFiles(): void
	{
		$config = $this->wire()->config;
		$files = $this->wire()->files;
		$stubsDir = __DIR__ . '/stubs/templates';
		$templatesDir = rtrim((string) $config->paths->templates, '/\\');

		if (!is_dir($stubsDir) || !is_readable($stubsDir)) {
			$this->error(sprintf($this->_('Stubs directory not found or unreadable: %s'), $stubsDir));
			return;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator($stubsDir, \FilesystemIterator::SKIP_DOTS),
			\RecursiveIteratorIterator::SELF_FIRST
		);

		$prefixLength = strlen(rtrim($stubsDir, '/\\')) + 1;

		/** @var \SplFileInfo $fileInfo */
		foreach ($iterator as $fileInfo) {
			if ($fileInfo->isLink()) {
				continue;
			}

			$sourcePath = $fileInfo->getPathname();
			$relPath = str_replace('\\', '/', substr($sourcePath, $prefixLength));
			$destPath = $templatesDir . '/' . ltrim($relPath, '/');

			if ($fileInfo->isDir()) {
				if (!is_dir($destPath)) {
					$this->message(sprintf($this->_('Creating directory: %s'), $relPath));
					if (!$files->mkdir($destPath, true)) {
						$this->error(sprintf($this->_('Failed to create directory: %s — check filesystem permissions.'), $destPath));
					}
				}
				continue;
			}

			if (file_exists($destPath)) {
				$this->message(sprintf($this->_('File already exists (skipping): %s'), $relPath));
				continue;
			}

			$parentDir = dirname($destPath);
			if (!is_dir($parentDir) && !$files->mkdir($parentDir, true)) {
				$this->error(sprintf($this->_('Failed to create parent directory: %s'), $parentDir));
				continue;
			}

			$this->message(sprintf($this->_('Copying file: %s'), $relPath));

			if (!is_readable($sourcePath)) {
				$this->error(sprintf($this->_('Source file is not readable: %s'), $sourcePath));
				continue;
			}

			if (!$files->copy($sourcePath, $destPath)) {
				$this->error(sprintf($this->_('Failed to copy file from %1$s to %2$s — check filesystem permissions.'), $sourcePath, $destPath));
			}
		}

		$this->message($this->_('Vite stub files have been copied to site templates directory.'));
	}

	public function ___install(): void
	{
		$this->copyStubFiles();
	}

}
