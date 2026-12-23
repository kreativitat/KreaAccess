<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}

/**
 * Explicit nullable parameter types work from PHP 7.1 onwards. Restrict this
 * compatibility fix to the reviewed RobThree 1.8.2 and BaconQrCode 2.0.8
 * sources. Remove it when the minimum PHP version permits newer releases.
 */
function kreaNullableParameters()
{
	return array(
		'vendor/robthree/twofactorauth/lib/TwoFactorAuth.php' => array(
			'05396220ae31bb2decfda0dd8ac3e9e5bb36216155e8015050b5508083fe81c4',
			'IQRCodeProvider $qrcodeprovider', 'IRNGProvider $rngprovider', 'ITimeProvider $timeprovider', 'array $timeproviders',
		),
		'vendor/robthree/twofactorauth/lib/Providers/Time/HttpTimeProvider.php' => array(
			'3c195d8536a45f210c7a27f764a9419728ca0f062912b0738bc72aac3e4386ee',
			'array $options',
		),
		'vendor/bacon/bacon-qr-code/src/Common/BitMatrix.php' => array(
			'709cf9375510c0e47241571a1f2b77766348804371075b03f9010eea985087af',
			'int $height', 'BitArray $row',
		),
		'vendor/bacon/bacon-qr-code/src/Common/ReedSolomonCodec.php' => array(
			'497283ceb9b0a0fb360d09640a159ee5c6b4bd060c5d00811108bc33fc515d90',
			'SplFixedArray $erasures',
		),
		'vendor/bacon/bacon-qr-code/src/Encoder/Encoder.php' => array(
			'0f17c92396ef23d35636768288c75dfacc670886182b0167f858235875676402',
			'string $encoding',
		),
	);
}

/** Accept original or already prepared dependencies. Reject any other edit. */
function kreaPrepareDependency($relative, $source)
{
	$parameters = kreaNullableParameters()[$relative];
	$upstreamHash = array_shift($parameters);
	foreach ($parameters as $parameter) {
		$old = $parameter.' = null';
		$source = str_replace('?'.$old, $old, $source);
		if (substr_count($source, $old) !== 1) {
			throw new RuntimeException('Unexpected parameter declaration in '.$relative);
		}
	}
	if (hash('sha256', $source) !== $upstreamHash) {
		throw new RuntimeException('Unexpected dependency contents in '.$relative.'. Review the locked release before preparing it.');
	}
	foreach ($parameters as $parameter) {
		$source = str_replace($parameter.' = null', '?'.$parameter.' = null', $source);
	}
	return $source;
}

/** Validate every input before replacing files. No writes during web requests. */
function kreaPrepareVendor($root)
{
	$changes = array();
	foreach (kreaNullableParameters() as $relative => $parameters) {
		$path = $root.'/'.$relative;
		if (realpath($path) !== $path || !is_file($path) || stat($path)['nlink'] !== 1) {
			throw new RuntimeException('Missing or linked dependency: '.$relative);
		}
		$source = file_get_contents($path);
		$prepared = kreaPrepareDependency($relative, $source);
		if ($prepared !== $source) {
			$changes[$path] = $prepared;
		}
	}
	foreach ($changes as $path => $data) {
		$tmp = tempnam(dirname($path), '.krea-');
		if ($tmp === false) {
			throw new RuntimeException('Cannot stage dependency: '.$path);
		}
		try {
			if (file_put_contents($tmp, $data) !== strlen($data)
				|| !chmod($tmp, fileperms($path) & 0777) || !rename($tmp, $path)) {
				throw new RuntimeException('Cannot prepare dependency: '.$path);
			}
		} finally {
			if (is_file($tmp)) {
				unlink($tmp);
			}
		}
	}
	return count($changes);
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
	try {
		echo 'Dependencies prepared for PHP 8.4 and later. Files updated: '.kreaPrepareVendor(dirname(__DIR__))."\n";
	} catch (Throwable $e) {
		fwrite(STDERR, $e->getMessage()."\n");
		exit(1);
	}
}
