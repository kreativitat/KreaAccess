#!/usr/bin/env php
<?php
/**
 * buildzip.php
 *
 * Copyright (c) 2023-2025 Eric Seigne <eric.seigne@cap-rel.fr>
 * Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}

require_once __DIR__.'/prepare-vendor.php';

/**
 * Every listed file must be present. Review the runtime paths when changing
 * dependencies. Never discover distributable content from the local checkout.
 */
function installerPaths()
{
	$groups = [
		'' => [
			'COPYING', 'LICENSE', 'README.md', 'SECURITY.md', 'composer.json', 'composer.lock',
			'krea2factorauthindex.php',
		],
		'admin' => ['about.php', 'google.php', 'setup.php', 'users.php'],
		'build' => ['prepare-vendor.php'],
		'class' => ['actions_krea2factorauth.class.php', 'krea2factorauthmanager.class.php'],
		'core/login' => ['functions_krea2factorauth.php'],
		'core/modules' => ['modKrea2FactorAuth.class.php'],
		'core/tpl' => ['login.tpl.php'],
		'core/triggers' => ['interface_99_modKrea2FactorAuth_PasswordHistory.class.php'],
		'css' => ['krea2factorauth.css'],
		'fonts' => ['geist-latin-wght-normal.woff2', 'geist-OFL.txt', 'newsreader-latin-standard-normal.woff2', 'newsreader-OFL.txt'],
		'img' => ['kreaaccess.png', 'object_kreaaccess.png', 'shield.png', 'kreaaccess-logo.png', 'kreaaccess-banner.webp', 'kreaaccess-hand.webp', 'logo.png', 'logo-on-ink.png'],
		'js' => ['krea2factorauth.js'],
		'langs/de_DE' => ['krea2factorauth.lang'],
		'langs/en_US' => ['krea2factorauth.lang'],
		'langs/es_ES' => ['krea2factorauth.lang'],
		'langs/fr_FR' => ['krea2factorauth.lang'],
		'langs/pt_PT' => ['krea2factorauth.lang'],
		'lib' => ['krea2factorauth.lib.php'],
		'public' => [
			'google_app.php', 'google_login.php', 'google_oauthcallback.php', 'login_company_icon.php',
			'login_logo.php', 'privacy.php', 'terms.php',
		],
		'sql' => [
			'dolibarr_allversions.sql', 'llx_krea2factorauth_password_history.key.sql',
			'llx_krea2factorauth_password_history.sql',
		],
		'user' => ['2fa_setup.php', 'enrollment.php', 'password_change.php'],
		'vendor' => ['autoload.php'],
		'vendor/bacon/bacon-qr-code' => ['LICENSE', 'composer.json'],
		'vendor/bacon/bacon-qr-code/src' => ['Writer.php'],
		'vendor/bacon/bacon-qr-code/src/Common' => [
			'BitArray.php', 'BitMatrix.php', 'BitUtils.php', 'CharacterSetEci.php', 'EcBlock.php',
			'EcBlocks.php', 'ErrorCorrectionLevel.php', 'FormatInformation.php', 'Mode.php',
			'ReedSolomonCodec.php', 'Version.php',
		],
		'vendor/bacon/bacon-qr-code/src/Encoder' => [
			'BlockPair.php', 'ByteMatrix.php', 'Encoder.php', 'MaskUtil.php', 'MatrixUtil.php',
			'QrCode.php',
		],
		'vendor/bacon/bacon-qr-code/src/Exception' => [
			'ExceptionInterface.php', 'InvalidArgumentException.php', 'OutOfBoundsException.php',
			'RuntimeException.php', 'UnexpectedValueException.php', 'WriterException.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer' => ['ImageRenderer.php', 'PlainTextRenderer.php', 'RendererInterface.php'],
		'vendor/bacon/bacon-qr-code/src/Renderer/Color' => [
			'Alpha.php', 'Cmyk.php', 'ColorInterface.php', 'Gray.php', 'Rgb.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer/Eye' => [
			'CompositeEye.php', 'EyeInterface.php', 'ModuleEye.php', 'SimpleCircleEye.php',
			'SquareEye.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer/Image' => [
			'EpsImageBackEnd.php', 'ImageBackEndInterface.php', 'ImagickImageBackEnd.php',
			'SvgImageBackEnd.php', 'TransformationMatrix.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer/Module' => [
			'DotsModule.php', 'ModuleInterface.php', 'RoundnessModule.php', 'SquareModule.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer/Module/EdgeIterator' => ['Edge.php', 'EdgeIterator.php'],
		'vendor/bacon/bacon-qr-code/src/Renderer/Path' => [
			'Close.php', 'Curve.php', 'EllipticArc.php', 'Line.php', 'Move.php', 'OperationInterface.php',
			'Path.php',
		],
		'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle' => [
			'EyeFill.php', 'Fill.php', 'Gradient.php', 'GradientType.php', 'RendererStyle.php',
		],
		'vendor/composer' => [
			'ClassLoader.php', 'InstalledVersions.php', 'LICENSE', 'autoload_classmap.php',
			'autoload_namespaces.php', 'autoload_psr4.php', 'autoload_real.php', 'autoload_static.php',
			'installed.json', 'installed.php', 'platform_check.php',
		],
		'vendor/dasprid/enum' => ['LICENSE', 'composer.json'],
		'vendor/dasprid/enum/src' => ['AbstractEnum.php', 'EnumMap.php', 'NullValue.php'],
		'vendor/dasprid/enum/src/Exception' => [
			'CloneNotSupportedException.php', 'ExceptionInterface.php', 'ExpectationException.php',
			'IllegalArgumentException.php', 'MismatchException.php', 'SerializeNotSupportedException.php',
			'UnserializeNotSupportedException.php',
		],
		'vendor/robthree/twofactorauth' => ['LICENSE', 'composer.json'],
		'vendor/robthree/twofactorauth/lib' => ['TwoFactorAuth.php', 'TwoFactorAuthException.php'],
		'vendor/robthree/twofactorauth/lib/Providers/Qr' => [
			'BaconQrCodeProvider.php', 'BaseHTTPQRCodeProvider.php', 'EndroidQrCodeProvider.php',
			'EndroidQrCodeWithLogoProvider.php', 'GoogleChartsQrCodeProvider.php', 'HandlesDataUri.php',
			'IQRCodeProvider.php', 'ImageChartsQRCodeProvider.php', 'QRException.php',
			'QRServerProvider.php', 'QRicketProvider.php',
		],
		'vendor/robthree/twofactorauth/lib/Providers/Rng' => [
			'CSRNGProvider.php', 'HashRNGProvider.php', 'IRNGProvider.php', 'MCryptRNGProvider.php',
			'OpenSSLRNGProvider.php', 'RNGException.php',
		],
		'vendor/robthree/twofactorauth/lib/Providers/Time' => [
			'HttpTimeProvider.php', 'ITimeProvider.php', 'LocalMachineTimeProvider.php',
			'NTPTimeProvider.php', 'TimeException.php',
		],
	];
	$paths = [];
	foreach ($groups as $dir => $files) {
		foreach ($files as $file) {
			$paths[] = ($dir === '' ? '' : $dir.'/').$file;
		}
	}
	return $paths;
}

/** Reject links in any component and keep the exact bytes used for ZIP validation. */
function readInstallerFile($root, $relative)
{
	$path = $root.'/'.$relative;
	if (realpath($path) !== $path || !is_file($path) || !is_readable($path) || stat($path)['nlink'] !== 1) {
		throw new RuntimeException('Missing, linked or unreadable installer file: '.$relative);
	}
	$data = file_get_contents($path);
	if ($data === false || $data === '') {
		throw new RuntimeException('Empty or unreadable installer file: '.$relative);
	}
	return $data;
}

/** Read Composer 2 metadata without executing code from the build directory. */
function installerPackageVersions($json)
{
	$metadata = json_decode($json, true);
	if (empty($metadata['packages']) || !is_array($metadata['packages'])) {
		throw new RuntimeException('Invalid Composer package metadata.');
	}
	$versions = [];
	foreach ($metadata['packages'] as $package) {
		if (empty($package['name']) || empty($package['version']) || empty($package['dist']['reference'])
			|| empty($package['source']['reference']) || isset($versions[$package['name']])) {
			throw new RuntimeException('Invalid or duplicate Composer package.');
		}
		$versions[$package['name']] = [$package['version'], $package['source']['reference'], $package['dist']['reference']];
	}
	ksort($versions);
	return $versions;
}

function verifyInstallerArchive($path, array $entries)
{
	$zip = new ZipArchive();
	if ($zip->open($path, ZipArchive::CHECKCONS) !== true) {
		throw new RuntimeException('Unable to reopen the installer ZIP.');
	}
	try {
		if ($zip->numFiles !== count($entries)) {
			throw new RuntimeException('Unexpected installer file count.');
		}
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$name = $zip->getNameIndex($i);
			if (!isset($entries[$name]) || $zip->getFromIndex($i) !== $entries[$name]) {
				throw new RuntimeException('Unexpected or damaged installer entry.');
			}
			unset($entries[$name]);
		}
	} finally {
		$zip->close();
	}
}

function buildInstaller($root, $outputDirectory)
{
	if (!class_exists('ZipArchive')) {
		throw new RuntimeException('The PHP ZIP extension is required.');
	}
	$files = [];
	foreach (installerPaths() as $relative) {
		$files[$relative] = readInstallerFile($root, $relative);
	}
	$locked = installerPackageVersions($files['composer.lock']);
	$installed = installerPackageVersions($files['vendor/composer/installed.json']);
	if ($installed !== $locked || array_keys($locked) !== ['bacon/bacon-qr-code', 'dasprid/enum', 'robthree/twofactorauth']) {
		throw new RuntimeException('Dependencies differ from the lock file or installer manifest. Run composer install --no-dev and review the manifest.');
	}

	// Also prepare archives built from a clean --no-scripts installation.
	foreach (array_keys(kreaNullableParameters()) as $relative) {
		$files[$relative] = kreaPrepareDependency($relative, $files[$relative]);
	}

	$descriptor = $files['core/modules/modKrea2FactorAuth.class.php'];
	if (preg_match_all('/^\s*\$this->version\s*=\s*\'([0-9]+\.[0-9]+\.[0-9]+)\'\s*;/m', $descriptor, $matches) !== 1) {
		throw new RuntimeException('Expected one full semantic version in the module descriptor.');
	}
	$output = $outputDirectory.'/module_krea2factorauth-'.$matches[1][0].'.zip';
	if (!is_dir($outputDirectory) || !is_writable($outputDirectory) || is_link($output)) {
		throw new RuntimeException('Invalid installer destination.');
	}

	$entries = ['krea2factorauth/' => ''];
	foreach ($files as $relative => $contents) {
		$parts = explode('/', $relative);
		$filename = array_pop($parts);
		$directory = 'krea2factorauth/';
		foreach ($parts as $part) {
			$directory .= $part.'/';
			$entries[$directory] = '';
		}
		$entries[$directory.$filename] = $contents;
	}

	// A failed build must never overwrite a previous release with a partial ZIP.
	$tmp = tempnam($outputDirectory, 'krea2factorauth-');
	if ($tmp === false) {
		throw new RuntimeException('Unable to stage the installer.');
	}
	try {
		$zip = new ZipArchive();
		if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
			throw new RuntimeException('Unable to create the installer ZIP.');
		}
		foreach ($entries as $name => $data) {
			$added = substr($name, -1) === '/' ? $zip->addEmptyDir($name) : $zip->addFromString($name, $data);
			if (!$added) {
				throw new RuntimeException('Unable to add installer entry: '.$name);
			}
		}
		if (!$zip->close()) {
			throw new RuntimeException('Unable to complete the installer ZIP.');
		}
		verifyInstallerArchive($tmp, $entries);
		if (!rename($tmp, $output)) {
			throw new RuntimeException('Unable to publish the installer ZIP.');
		}
		return $output;
	} finally {
		unset($zip);
		if (is_file($tmp)) {
			unlink($tmp);
		}
	}
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
	try {
		$output = buildInstaller(dirname(__DIR__), sys_get_temp_dir());
		echo '[success] module archive is ready: '.$output."\n";
	} catch (Throwable $e) {
		fwrite(STDERR, '[fail] '.$e->getMessage()."\n");
		exit(1);
	}
}
