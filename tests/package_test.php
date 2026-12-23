<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Run with php tests/package_test.php after composer install --no-dev.
 * All installer output and modified inputs live under a disposable directory.
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}
require dirname(__DIR__).'/build/buildzip.php';

function checkPackage($ok, $message)
{
	if (!$ok) {
		throw new RuntimeException($message);
	}
}

function expectPackageFailure($label, $operation, $expected)
{
	clearstatcache(true);
	try {
		$operation();
	} catch (RuntimeException $e) {
		checkPackage(strpos($e->getMessage(), $expected) !== false, 'Unexpected failure for '.$label.': '.$e->getMessage());
		echo 'PASS '.$label."\n";
		return;
	}
	throw new RuntimeException('Unexpected success for '.$label);
}

function writeFixture($path, $contents)
{
	if (!is_dir(dirname($path))) {
		checkPackage(mkdir(dirname($path), 0700, true), 'Cannot create fixture directory.');
	}
	checkPackage(file_put_contents($path, $contents) === strlen($contents), 'Cannot stage fixture file.');
}

$root = realpath(sys_get_temp_dir()).'/krea2factorauth-package-test-'.bin2hex(random_bytes(8));
checkPackage(mkdir($root, 0700), 'Cannot create private fixture directory.');
try {
	$source = $root.'/source';
	foreach (installerPaths() as $relative) {
		writeFixture($source.'/'.$relative, readInstallerFile(dirname(__DIR__), $relative));
	}
	$descriptor = $source.'/core/modules/modKrea2FactorAuth.class.php';
	writeFixture($descriptor, "<?php\n\$this->version = '9.10.11';\n");
	$unwanted = [
		'AGENTS.md', 'ChangeLog.md', 'auth.json', 'scratch.php', 'local.json', 'notes.md',
		'admin/.env', 'class/private/config.php', 'core/login/auth.json', 'img/.DS_Store',
		'img/default-logo.png', 'img/panela.png', 'img/shield_black.png',
		'public/backup.sql', 'vendor/robthree/twofactorauth/testsDependency/Example.php',
		'vendor/robthree/twofactorauth/lib/PrivateConfig.php', 'vendor/composer/auth.json',
	];
	foreach ($unwanted as $relative) {
		writeFixture($source.'/'.$relative, 'private fixture');
	}

	$build = function () use ($source, $root) {
		return buildInstaller($source, $root);
	};
	$output = $build();
	checkPackage($output === $root.'/module_krea2factorauth-9.10.11.zip', 'Incorrect installer filename.');
	$original = hash_file('sha256', $output);
	$zip = new ZipArchive();
	checkPackage($zip->open($output, ZipArchive::CHECKCONS) === true, 'Installer is unreadable.');
	foreach ($unwanted as $relative) {
		checkPackage($zip->locateName('krea2factorauth/'.$relative) === false, 'Unexpected installer file: '.$relative);
	}
	foreach (['core/login/functions_krea2factorauth.php', 'core/tpl/login.tpl.php', 'user/enrollment.php',
		'img/kreaaccess.png', 'img/object_kreaaccess.png', 'img/shield.png', 'img/kreaaccess-logo.png', 'img/kreaaccess-banner.webp',
		'vendor/autoload.php', 'vendor/robthree/twofactorauth/LICENSE', 'langs/pt_PT/krea2factorauth.lang'] as $required) {
		checkPackage($zip->getFromName('krea2factorauth/'.$required) === file_get_contents($source.'/'.$required), 'Missing or changed '.$required);
	}
	checkPackage($zip->extractTo($root.'/extracted'), 'Cannot extract installer.');
	checkPackage($zip->close(), 'Unable to close installer.');
	require $root.'/extracted/krea2factorauth/vendor/autoload.php';
	foreach (['RobThree\Auth\TwoFactorAuth', 'RobThree\Auth\Providers\Qr\BaconQrCodeProvider', 'BaconQrCode\Writer', 'DASPRiD\Enum\AbstractEnum'] as $class) {
		checkPackage(class_exists($class), 'Missing packaged class: '.$class);
	}
	echo "PASS installer filename, hygiene, source contents and extracted autoloader\n";

	foreach (['vendor/autoload.php', 'vendor/bacon/bacon-qr-code/src/Writer.php'] as $relative) {
		$path = $source.'/'.$relative;
		checkPackage(rename($path, $path.'.saved'), 'Cannot stage missing file.');
		expectPackageFailure('missing '.$relative, $build, $relative);
		checkPackage(rename($path.'.saved', $path), 'Cannot restore fixture file.');
	}

	$metadata = $source.'/vendor/composer/installed.json';
	$originalMetadata = file_get_contents($metadata);
	$installed = json_decode($originalMetadata, true);
	$installed['packages'][0]['dist']['reference'] = 'mismatched-release';
	writeFixture($metadata, json_encode($installed));
	expectPackageFailure('dependency revision mismatch', $build, 'Dependencies differ');
	writeFixture($metadata, $originalMetadata);

	checkPackage(rename($source.'/admin', $root.'/outside'), 'Cannot stage directory link.');
	checkPackage(symlink($root.'/outside', $source.'/admin'), 'Cannot create directory link.');
	expectPackageFailure('linked source directory', $build, 'admin/about.php');
	unlink($source.'/admin');
	rename($root.'/outside', $source.'/admin');

	writeFixture($descriptor, "<?php\n\$this->version = '9.10';\n");
	expectPackageFailure('incomplete module version', $build, 'semantic version');
	checkPackage(hash_file('sha256', $output) === $original, 'A failed build replaced the previous release.');
	echo "PASS failed builds preserve the previous installer\n";

	$damaged = $root.'/damaged.zip';
	checkPackage($zip->open($damaged, ZipArchive::CREATE) === true, 'Cannot stage verification fixture.');
	checkPackage($zip->addFromString('module.php', 'partial') && $zip->close(), 'Cannot write verification fixture.');
	expectPackageFailure('damaged ZIP contents', function () use ($damaged) {
		verifyInstallerArchive($damaged, ['module.php' => 'complete']);
	}, 'damaged installer entry');
} finally {
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ($files as $file) {
		$file->isLink() || !$file->isDir() ? unlink($file->getPathname()) : rmdir($file->getPathname());
	}
	rmdir($root);
}
