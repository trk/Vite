<?php // __(file-not-translatable)

declare(strict_types=1);

namespace Totoglu\Vite\Tests\Unit;

/**
 * Self-contained module boundary & dependency scanner for Vite.
 *
 * Verifies that Vite remains a standalone Layer-0 module with zero first-party
 * module dependencies, zero raw PHP security bypasses, zero legacy shims, and
 * synchronized composer.json / Vite.info.php metadata.
 */
final class LayeringScanner
{
	public const string MODULE = 'Vite';

	public const string MAIN_MODULE = 'Vite';

	/** @var list<string> Only this module (Layer-0 standalone). */
	public const array ALLOWED_MODULES = ['Vite'];

	/** @var list<string> Direct module dependencies that MAIN_MODULE must declare in Vite.info.php 'requires'. */
	public const array REQUIRED_DIRECT = [];

	private const array EXCLUDED_DIRECTORIES = ['tests', 'vendor', 'node_modules', '.git', 'languages', 'stubs', 'examples'];

	private const array SCANNED_EXTENSIONS = ['php', 'js', 'ts', 'tsx', 'css'];

	/** @var list<string> Third-party modules excluded from sibling checks. */
	private const array IGNORED_SIBLING_MODULES = ['TracyDebugger'];

	private const array CORE_WIRE_CLASSES = [
		'Wire',
		'WireData',
		'WireArray',
		'WireAction',
		'WireCache',
		'WireClassLoader',
		'WireDatabaseBackup',
		'WireDatabasePDO',
		'WireDatabasePDOStatement',
		'WireDateTime',
		'WireException',
		'WireCSRFException',
		'Wire404Exception',
		'WirePermissionException',
		'WireFileTools',
		'WireHooks',
		'WireHttp',
		'WireInput',
		'WireInputData',
		'WireInputDataCookie',
		'WireLog',
		'WireMail',
		'WireMailInterface',
		'WireMailTools',
		'WireNumberTools',
		'WirePaginatable',
		'WireQueue',
		'WireRandom',
		'WireSaveableItems',
		'WireSaveableItemsLookup',
		'WireSessionHandler',
		'WireShutdown',
		'WireSortable',
		'WireTab',
		'WireTabs',
		'WireTempDir',
		'WireTextTools',
		'WireTrackable',
		'WireTranslatable',
		'WireUpload',
	];

	public static function moduleRoot(): string
	{
		return dirname(__DIR__, 2);
	}

	/**
	 * Scanned files keyed by path relative to the module root.
	 *
	 * @return array<string, string>
	 */
	public static function files(): array
	{
		$root = self::moduleRoot();
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveCallbackFilterIterator(
				new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
				static function (\SplFileInfo $file): bool {
					return !$file->isDir() || !in_array($file->getFilename(), self::EXCLUDED_DIRECTORIES, true);
				}
			)
		);

		$files = [];
		foreach ($iterator as $file) {
			/** @var \SplFileInfo $file */
			if (!in_array(strtolower($file->getExtension()), self::SCANNED_EXTENSIONS, true)) {
				continue;
			}
			$relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
			$files[$relative] = (string) file_get_contents($file->getPathname());
		}
		ksort($files);

		return $files;
	}

	/**
	 * Module class names owned by a module directory.
	 *
	 * @return list<string>
	 */
	public static function ownedNames(string $module): array
	{
		$names = $module === 'React' ? [] : [$module];
		$directory = dirname(self::moduleRoot()) . '/' . $module;
		foreach (glob($directory . '/*.module.php') ?: [] as $moduleFile) {
			$base = basename($moduleFile, '.module.php');
			if ($base !== 'React') {
				$names[] = $base;
			}
		}

		return array_values(array_unique($names));
	}

	/**
	 * Scan all module files for references outside ALLOWED_MODULES.
	 *
	 * @return array<string, string>
	 */
	public static function violations(): array
	{
		$violations = [];
		$files = self::files();
		$allowedTotogluRoots = self::ALLOWED_MODULES;
		$allowedModuleClasses = array_merge(self::CORE_WIRE_CLASSES, self::ownedNames(self::MODULE));

		$disallowedModules = [
			'Inertia',
			'React',
			'Htmx',
			'InterventionImage',
			'WireConsole',
			'Entries',
			'Blocks',
			'Forms',
			'Headless',
			'Navigation',
			'Seo',
			'Account',
			'Ai',
		];
		foreach (glob(dirname(self::moduleRoot()) . '/*', GLOB_ONLYDIR) ?: [] as $siblingDir) {
			$otherMod = basename($siblingDir);
			if (in_array($otherMod, self::ALLOWED_MODULES, true) || in_array($otherMod, self::IGNORED_SIBLING_MODULES, true)) {
				continue;
			}
			if (!in_array($otherMod, $disallowedModules, true)) {
				$disallowedModules[] = $otherMod;
			}
		}

		foreach ($files as $path => $contents) {
			if (preg_match_all('/\bTotoglu\\\\{1,2}([A-Za-z0-9_]+)\b/', $contents, $nsMatches, PREG_OFFSET_CAPTURE) > 0) {
				foreach ($nsMatches[1] as $idx => $nsMatch) {
					$pkg = $nsMatch[0];
					if (in_array($pkg, $allowedTotogluRoots, true)) {
						continue;
					}
					self::recordOffset($violations, $path, 'ref:' . $pkg, $nsMatches[0][$idx][0], $nsMatches[0][$idx][1], $contents);
				}
			}

			foreach ($disallowedModules as $otherMod) {
				if (preg_match('#/' . preg_quote($otherMod, '#') . '/#', $contents, $pMatch, PREG_OFFSET_CAPTURE) === 1) {
					self::recordOffset($violations, $path, 'path:' . $otherMod, $pMatch[0][0], $pMatch[0][1], $contents);
				}

				foreach (self::ownedNames($otherMod) as $otherClass) {
					if (in_array($otherClass, $allowedModuleClasses, true)) {
						continue;
					}
					if (preg_match('/\b' . preg_quote($otherClass, '/') . '\b/', $contents, $m, PREG_OFFSET_CAPTURE) === 1) {
						self::recordOffset($violations, $path, 'class:' . $otherClass, $m[0][0], $m[0][1], $contents);
					}
				}
			}
		}

		foreach (self::requiresViolations($files) as $key => $location) {
			$violations[$key] = $location;
		}
		ksort($violations);

		return $violations;
	}

	/**
	 * @param array<string, string> $files
	 * @return array<string, string>
	 */
	public static function requiresViolations(array $files): array
	{
		$allowed = array_merge(['PHP', 'ProcessWire'], self::REQUIRED_DIRECT);
		$violations = [];

		foreach ($files as $path => $contents) {
			if ((!str_ends_with($path, '.module.php') && !str_ends_with($path, '.info.php')) || str_contains($path, '/')) {
				continue;
			}
			foreach (self::parseRequires($contents) as $requirement) {
				if (!in_array($requirement, $allowed, true)) {
					$violations[$path . '|requires:' . $requirement] = $path . ": 'requires' lists " . $requirement;
				}
			}
		}

		return $violations;
	}

	/**
	 * @return list<string>
	 */
	public static function parseRequires(string $contents): array
	{
		if (preg_match('/[\'"]requires[\'"]\s*=>\s*(\[[^\]]*\]|[\'"][^\'"]*[\'"])/', $contents, $match) !== 1) {
			return [];
		}
		preg_match_all('/[\'"]([^\'"]+)[\'"]/', $match[1], $entries);
		$names = [];
		foreach ($entries[1] as $entry) {
			foreach (explode(',', $entry) as $part) {
				$name = trim((string) preg_replace('/[<>=!].*$/', '', $part));
				if ($name !== '') {
					$names[] = $name;
				}
			}
		}

		return $names;
	}

	/**
	 * @param array<string, string> $violations
	 */
	private static function recordOffset(array &$violations, string $path, string $reference, string $matchedText, int $offset, string $contents): void
	{
		$key = $path . '|' . $reference;
		if (!array_key_exists($key, $violations)) {
			$line = substr_count($contents, "\n", 0, $offset) + 1;
			$violations[$key] = $path . ':' . $line . " matches '" . $matchedText . "'";
		}
	}
}

test('scans Vite source files and finds zero layering violations', function (): void {
	expect(LayeringScanner::files())->not->toBeEmpty();

	$violations = LayeringScanner::violations();
	$lines = array_map(
		static fn(string $key, string $location): string => "'" . $key . "' (" . $location . ')',
		array_keys($violations),
		$violations
	);

	expect($violations)->toBe([], "Forbidden references in Vite:\n" . implode("\n", $lines));
});

test('enforces core-native idioms, zero shims, brand neutrality, and composer.json / Vite.info.php parity', function (): void {
	$root = LayeringScanner::moduleRoot();
	$files = LayeringScanner::files();

	foreach ($files as $path => $contents) {
		if (!str_ends_with($path, '.php')) {
			continue;
		}
		expect($contents)->not->toMatch('/->wire\(\)\?->/', "Core API nullsafe chain found in {$path}")
			->and($contents)->not->toMatch('/\b(class_alias|trait_exists|interface_exists)\s*\(/', "Legacy shim found in {$path}")
			->and($contents)->not->toMatch('/\bhtmlspecialchars\s*\(/', "Raw htmlspecialchars() found in {$path}")
			->and($contents)->not->toMatch('/\$_(GET|POST|REQUEST|COOKIE|FILES|SESSION)\b/', "Raw superglobal found in {$path}")
			->and($contents)->not->toContain('@deprecated', "Deprecated tag found in {$path}");

		if ($path !== 'Vite.module.php') {
			expect($contents)->not->toMatch('/\brequire_once\b/', "Unexpected require_once in {$path}");
		}
	}

	$composerRaw = (string) file_get_contents($root . '/composer.json');
	/** @var array<string, mixed> $composer */
	$composer = json_decode($composerRaw, true, 16, JSON_THROW_ON_ERROR);
	/** @var array<string, mixed> $info */
	$info = require $root . '/Vite.info.php';

	expect($composer['description'] ?? null)->toBe($info['summary'] ?? null)
		->and($composer['homepage'] ?? null)->toBe($info['href'] ?? null)
		->and($composer['autoload']['files'] ?? [])->toContain('functions.php')
		->and($composer['autoload']['psr-4']['Totoglu\\Vite\\'] ?? null)->toBe('src/')
		->and($composer['require']['php'] ?? null)->toBe('>=8.3')
		->and($info['requires'] ?? [])->toContain('PHP>=8.3.0');

	$gitattributes = (string) file_get_contents($root . '/.gitattributes');
	expect($gitattributes)->not->toContain('/.agents export-ignore')
		->and($gitattributes)->toContain('/phpstan.neon export-ignore');

	$docCandidates = [
		'README.md',
		'API.md',
		'AGENTS.md',
		'.agents/skills/pw-vite/SKILL.md',
		'ViteConfig.php',
	];
	foreach ($docCandidates as $docFile) {
		$fullDocPath = $root . '/' . $docFile;
		if (!is_file($fullDocPath)) {
			continue;
		}
		$docText = (string) file_get_contents($fullDocPath);
		expect($docText)->not->toMatch('/\b(legacy|deprecated|formerly)\b/i', "Banned legacy wording in {$docFile}")
			->and($docText)->not->toMatch(
				'/\b(YOOtheme|SEOmatic|Retour|Verbb|Formie|Directus|Sulu|Statamic|Filament|Sanity|Strapi|WordPress|ACF|Laravel|Eloquent|Artisan|Blade|Lucide|Tabler|shadcn|Figma|Iconify)\b/i',
				"Banned external brand reference in {$docFile}"
			);
	}
});
