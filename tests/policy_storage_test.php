<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Run with php tests/policy_storage_test.php (PHP CLI with pdo_sqlite).
 * Exercise the manager's actual SQL in memory, without a Dolibarr installation.
 */

use Krea2FactorAuthManager as Manager;

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}
if (!extension_loaded('pdo_sqlite')) {
	fwrite(STDERR, "Policy storage tests require pdo_sqlite.\n");
	exit(1);
}
error_reporting(E_ALL);

// Satisfy the manager's require_once statements with empty, isolated includes.
$root = sys_get_temp_dir().'/krea2factorauth-storage-'.bin2hex(random_bytes(8));
if (!mkdir($root, 0700)) {
	throw new RuntimeException('Cannot create include fixture.');
}
register_shutdown_function(function () use ($root) {
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ($files as $file) {
		$file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
	}
	rmdir($root);
});
mkdir($root.'/core/lib', 0700, true);
mkdir($root.'/user/class', 0700, true);
foreach (array('functions2', 'date', 'security', 'security2', 'admin', 'files') as $lib) {
	touch($root.'/core/lib/'.$lib.'.lib.php');
}
foreach (array('core/login/functions_googleoauth.php', 'core/modules/oauth/google_oauthcallback.php', 'includes/OAuth/bootstrap.php') as $path) {
	mkdir(dirname($root.'/'.$path), 0700, true);
	touch($root.'/'.$path);
}
touch($root.'/user/class/user.class.php');
define('DOL_DOCUMENT_ROOT', $root);
define('DOL_DATA_ROOT', $root.'/data');
define('MAIN_DB_PREFIX', 'fixture_');
require dirname(__DIR__).'/class/krea2factorauthmanager.class.php';

class User
{
	public $id;
	public $entity;
	public $admin;
	public $conf;
	public $email = 'test@example.invalid';

	public function __construct($id, $entity, $admin = false)
	{
		$this->id = $id;
		$this->entity = $entity;
		$this->admin = $admin;
		$this->conf = new stdClass();
	}
}

function getEntity($type) { return '0,2'; }
function isModEnabled($module) { return !empty($GLOBALS['conf']->modules[$module]); }
function getDolGlobalString($name, $default = '') { return $default; }
function dol_syslog($message, $level = 0) {}
function dol_strlen($s) { return strlen($s); }
function dol_now() { return 1700000000; }
function dol_time_plus_duree($start, $days, $unit) { return $start + $days * 86400; }

function dolibarr_get_const($db, $name, $entity)
{
	if ($name === Manager::PASSWORD_EXPIRATION_MAX_DAYS_CONST) {
		$db->maxDaysReads++;
	}
	$stmt = $db->pdo->prepare('SELECT value FROM fixture_const WHERE name = ? AND entity = ?');
	$stmt->execute(array($name, $entity));
	return (string) $stmt->fetchColumn();
}

function dolibarr_set_const($db, $name, $value, $type, $visible, $note, $entity)
{
	if (($name === Manager::GLOBAL_MIGRATION_DONE && $db->failMarker) || $db->failSetting === $name) {
		return -1;
	}
	$GLOBALS['conf']->global->$name = $value;
	$stmt = $db->pdo->prepare('INSERT OR REPLACE INTO fixture_const(name, entity, value) VALUES (?, ?, ?)');
	return $stmt->execute(array($name, $entity, $value)) ? 1 : -1;
}

class PolicyStorageDatabase
{
	public $pdo;
	public $maxDaysReads = 0;
	public $failMarker = false;
	public $failSessionUpdate = false;
	public $failSetting = '';
	public $failCommit = false;
	public $failMappingRead = false;

	public function __construct()
	{
		$this->pdo = new PDO('sqlite::memory:');
		$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$this->pdo->exec("CREATE TABLE fixture_const(name TEXT, entity INTEGER, value TEXT, PRIMARY KEY(name, entity));
			CREATE TABLE fixture_user(rowid INTEGER PRIMARY KEY, entity INTEGER, login TEXT, firstname TEXT,
				lastname TEXT, email TEXT, email_oauth2 TEXT, statut INTEGER DEFAULT 1, datelastpassvalidation INTEGER, flagdelsessionsbefore TEXT);
			CREATE TABLE fixture_user_param(fk_user INTEGER, entity INTEGER, param TEXT, value TEXT,
				PRIMARY KEY(fk_user, entity, param));
			CREATE TABLE fixture_user_extrafields(fk_object INTEGER PRIMARY KEY, krea2factorauth_email TEXT);
			INSERT INTO fixture_user(rowid, entity, login) VALUES (17, 2, 'visible'), (18, 3, 'other');");
	}

	public function seed($user, $entity, $key, $value = '1')
	{
		$stmt = $this->pdo->prepare('INSERT INTO fixture_user_param VALUES (?, ?, ?, ?)');
		$stmt->execute(array($user, $entity, $key, $value));
	}

	public function query($sql)
	{
		if ($this->failMappingRead && strpos($sql, 'as google_login_emails') !== false) {
			return false;
		}
		if ($this->failSessionUpdate && strpos($sql, 'UPDATE fixture_user SET flagdelsessionsbefore') === 0) {
			return false;
		}
		$result = $this->pdo->query($sql);
		return (object) array('rows' => $result->fetchAll(PDO::FETCH_OBJ));
	}

	public function begin() { return (int) $this->pdo->beginTransaction(); }
	public function commit() { return $this->failCommit ? 0 : (int) $this->pdo->commit(); }
	public function rollback() { return (int) $this->pdo->rollBack(); }
	public function lasterror() { return 'Simulated storage error'; }
	public function escape($value) { return substr($this->pdo->quote($value), 1, -1); }
	public function order($field, $order) { return ' ORDER BY '.$field.' '.$order; }
	public function DDLInfoTable($table) { return array(array(Manager::GOOGLE_LOGIN_EMAIL_EXTRAFIELD)); }
	public function sanitize($value) { return $value; }
	public function decrypt($value) { return $value; }
	public function idate($timestamp, $timezone) { return gmdate('Y-m-d H:i:s', $timestamp); }
	public function jdate($timestamp) { return (int) $timestamp; }
	public function num_rows($result) { return count($result->rows); }
	public function fetch_object($result) { return array_shift($result->rows); }
	public function free($result) {}
}

function checkPolicy($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

function policyCase($name, $test)
{
	global $failures, $conf, $db;
	$conf = (object) array('entity' => 2, 'global' => new stdClass());
	$GLOBALS['langs'] = new class {
		public function trans($key) { return $key; }
	};
	$db = new PolicyStorageDatabase();
	try {
		$test(new Manager($db), $db, new User(17, 2), new User(99, 0, true));
		echo 'PASS '.$name."\n";
	} catch (Throwable $e) {
		$failures++;
		fwrite(STDERR, 'FAIL '.$name.' — '.$e->getMessage()."\n");
	}
}

$failures = 0;
policyCase('login branding without MultiCompany uses only the current active company', function ($manager, $db) {
	$db->pdo->exec("INSERT INTO fixture_const VALUES ('MAIN_MODULE_KREA2FACTORAUTH', 3, '1')");
	checkPolicy(!$manager->isModuleActiveInAnyEntity(), 'Another company activated the native module');
	checkPolicy($manager->getLoginPageEntityIds() === array(), 'Another company activated the login form');
	$db->pdo->exec("INSERT INTO fixture_const VALUES ('MAIN_MODULE_KREA2FACTORAUTH', 2, '1')");
	checkPolicy($manager->isModuleActiveInAnyEntity(), 'Native activation missing');
	checkPolicy($manager->getLoginPageEntityIds() === array(2), 'Single-company login form unavailable');
	checkPolicy($manager->syncGlobalLoginBootstrap() > 0, 'Native provider registration failed');
	checkPolicy($db->pdo->query('SELECT COUNT(*) FROM fixture_const WHERE entity = 0')->fetchColumn() == 0, 'Native setup wrote global activation');
});

policyCase('MultiCompany branding requires activation in at least one active company', function ($manager, $db) {
	$GLOBALS['conf']->modules = array('multicompany' => 1);
	$db->pdo->exec("CREATE TABLE fixture_entity(rowid INTEGER, label TEXT, active INTEGER);
		INSERT INTO fixture_entity VALUES (2, 'Primary', 1), (3, 'Other', 1), (4, 'Retired', 0);
		INSERT INTO fixture_const VALUES ('MAIN_MODULE_KREA2FACTORAUTH', 4, '1')");
	checkPolicy($manager->getLoginPageEntityIds() === array(), 'Retired entity activated the login form');
	$db->pdo->exec("INSERT INTO fixture_const VALUES ('MAIN_MODULE_KREA2FACTORAUTH', 3, '1')");
	checkPolicy($manager->getLoginPageEntityIds() === array(2, 3), 'Login selector branding mismatch');
	checkPolicy(!$manager->isModuleActiveForEntity(2), 'Branding changed entity activation');
});

policyCase('legacy lock stays cleared after unlock and reactivation', function ($manager, $db, $target, $admin) {
	$db->seed(17, 2, Manager::PARAM_LOGIN_LOCKED);
	checkPolicy($manager->isLoginLockedForUser(17), 'Legacy lock missing before migration');
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0, 'Initial migration failed');
	checkPolicy($manager->fetchPolicyUsersInCurrentEntity()[0]['locked'], 'Global lock missing after migration');
	checkPolicy($manager->setLoginLockForUser($target, $admin, false) > 0, 'Unlock failed');
	checkPolicy(!$manager->isLoginLockedForUser(17), 'Legacy lock returned after unlock');
	$manager = new Manager($db);
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0, 'Repeat migration failed');
	checkPolicy(!$manager->fetchPolicyUsersInCurrentEntity()[0]['locked'], 'Repeat migration restored the lock');
	checkPolicy($db->pdo->query('SELECT value FROM fixture_user_param WHERE entity = 2')->fetchColumn() === '1', 'Rollback row lost');
});

policyCase('a previously migrated installation ignores retired rows', function ($manager, $db) {
	dolibarr_set_const($db, Manager::GLOBAL_MIGRATION_DONE, '1', 'yesno', 0, '', 0);
	$db->seed(17, 2, Manager::PARAM_SECRET, 'retired');
	checkPolicy(!$manager->isEnabledForUser(17, 2), 'A retired enrollment still appears active');
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0, 'Reactivation failed');
	checkPolicy(!$manager->fetchPolicyUsersInCurrentEntity()[0]['enabled'], 'Reactivation imported a retired enrollment');
});

policyCase('failed migration marker rolls back copied state and permits retry', function ($manager, $db) {
	$db->seed(17, 2, Manager::PARAM_LOGIN_LOCKED);
	$db->failMarker = true;
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() < 0, 'Marker failure reported as success');
	checkPolicy(!$db->pdo->inTransaction(), 'Migration left an open transaction');
	checkPolicy(!$manager->fetchPolicyUsersInCurrentEntity()[0]['locked'], 'Failed migration persisted a global lock');
	checkPolicy($manager->isLoginLockedForUser(17), 'Legacy state lost on rollback');
	$db->failMarker = false;
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0, 'Migration retry failed');
	checkPolicy(dolibarr_get_const($db, Manager::GLOBAL_MIGRATION_DONE, 0) === '1', 'Completion marker missing');
	checkPolicy($manager->fetchPolicyUsersInCurrentEntity()[0]['locked'], 'Retry did not migrate the lock');
});

policyCase('only a super administrator can recover an enrollment', function ($manager, $db, $target, $admin) {
	$db->seed(17, 2, Manager::PARAM_SECRET, 'retired');
	$db->seed(17, 0, Manager::PARAM_SECRET, 'enrolled');
	foreach (array($target, new User(19, 2, true)) as $actor) {
		checkPolicy($manager->disableForUser($target, $actor) < 0, 'Unexpected disable permission');
		checkPolicy($manager->resetEnrollmentForUser($target, $actor) < 0, 'Unexpected reset permission');
		checkPolicy($manager->isEnabledForUser(17), 'Denied recovery changed enrollment');
	}
	checkPolicy($manager->disableForUser($target, $admin) > 0, 'Super administrator disable failed');
	checkPolicy(!$manager->isEnabledForUser(17), 'Disabled enrollment still active');
	checkPolicy(!(new Manager($db))->isEnabledForUser(17), 'Standalone recovery restored an old enrollment');
});

policyCase('recovery checks company visibility and commit success before changing the loaded account', function ($manager, $db, $target, $admin) {
	$db->seed(18, 0, Manager::PARAM_SECRET, 'other');
	$db->seed(17, 0, Manager::PARAM_SECRET, 'current');
	checkPolicy($manager->resetEnrollmentForUser(new User(18, 3), $admin) < 0, 'Other company reset accepted');
	checkPolicy($db->pdo->query('SELECT value FROM fixture_user_param WHERE fk_user = 18')->fetchColumn() === 'other', 'Other company state changed');
	checkPolicy($manager->ensureGlobalStorageMigrated() > 0, 'Migration failed');
	$db->failCommit = true;
	checkPolicy($manager->resetEnrollmentForUser($target, $admin) < 0, 'Failed commit reported as success');
	checkPolicy(!$db->pdo->inTransaction() && $manager->isEnabledForUser(17), 'Failed commit changed enrollment');
	checkPolicy(!get_object_vars($target->conf), 'Uncommitted policy applied to user');
});

policyCase('reset rolls back on session update failure and then requires fresh setup', function ($manager, $db, $target, $admin) {
	$db->seed(17, 2, Manager::PARAM_SECRET, 'retired');
	$db->seed(17, 0, Manager::PARAM_SECRET, 'current');
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0, 'Migration failed');
	$db->failSessionUpdate = true;
	checkPolicy($manager->resetEnrollmentForUser($target, $admin) < 0, 'Session update failure reported as success');
	checkPolicy(!$db->pdo->inTransaction(), 'Reset left an open transaction');
	$enrollment = $db->pdo->prepare('SELECT value FROM fixture_user_param WHERE entity = 0 AND fk_user = 17 AND param = ?');
	$enrollment->execute(array(Manager::PARAM_SECRET));
	checkPolicy($enrollment->fetchColumn() === 'current', 'Enrollment not preserved');
	checkPolicy(!$manager->hasMandatoryFlagForUser(17), 'Partial setup flag remained');
	$db->failSessionUpdate = false;
	checkPolicy($manager->resetEnrollmentForUser($target, $admin) > 0, 'Super administrator reset failed');
	checkPolicy(!$manager->isEnabledForUser(17) && $manager->isMandatoryForUser(17), 'Fresh setup not required');
	$cutoff = $db->pdo->query('SELECT flagdelsessionsbefore FROM fixture_user WHERE rowid = 17')->fetchColumn();
	checkPolicy($cutoff > gmdate('Y-m-d H:i:s', dol_now()), 'Old sessions not invalidated');
	$manager = new Manager($db);
	checkPolicy($manager->migrateEntityScopedUserParamsToGlobal() > 0 && !$manager->isEnabledForUser(17), 'Reset lost on reactivation');
});

policyCase('user visibility matches the guard, individual reads, count and list', function ($manager, $db) {
	$db->seed(18, 0, Manager::PARAM_LOGIN_LOCKED);
	$db->seed(18, 0, Manager::PARAM_SECRET, 'other');
	checkPolicy($manager->isUserVisibleInCurrentEntity(17) && !$manager->isUserVisibleInCurrentEntity(18), 'Wrong visible user set');
	checkPolicy(!$manager->isLoginLockedForUser(18) && !$manager->isEnabledForUser(18), 'Other company policy visible');
	$rows = $manager->fetchPolicyUsersInCurrentEntity();
	checkPolicy($manager->countPolicyUsersInCurrentEntity() === 1 && array_column($rows, 'rowid') === array(17), 'Other company in list');
});

policyCase('password age is read once per list and applied to every expiring user', function ($manager, $db) {
	dolibarr_set_const($db, Manager::PASSWORD_EXPIRATION_MAX_DAYS_CONST, '10', 'chaine', 0, '', 0);
	$insert = $db->pdo->prepare('INSERT INTO fixture_user(rowid, entity, login, datelastpassvalidation) VALUES (?, 2, ?, ?)');
	for ($id = 20; $id < 40; $id++) {
		$insert->execute(array($id, 'expiry-'.$id, dol_now() - 11 * 86400));
		$db->seed($id, 0, Manager::PARAM_PASSWORD_EXPIRATION_ENABLED);
	}
	$rows = $manager->fetchPolicyUsersInCurrentEntity();
	checkPolicy(count(array_filter(array_column($rows, 'password_expired'))) === 20, 'Incorrect expiration results');
	checkPolicy($db->maxDaysReads === 1, 'Expected one maximum age read, got '.$db->maxDaysReads);
});

function enableTestGoogle($db, $useExtra)
{
	dolibarr_set_const($db, Manager::GOOGLE_LOGIN_ENABLED_CONST, '1', 'yesno', 0, '', 0);
	dolibarr_set_const($db, Manager::GOOGLE_LOGIN_USE_EXTRAFIELD_EMAIL_CONST, $useExtra ? '1' : '0', 'yesno', 0, '', 0);
	dolibarr_set_const($db, Manager::GOOGLE_LOGIN_ALLOWED_DOMAINS_CONST, 'example.invalid', 'chaine', 0, '', 0);
	foreach (array('_ID', '_SECRET') as $suffix) {
		dolibarr_set_const($db, Manager::GOOGLE_OAUTH_CONST_PREFIX.$suffix, 'fixture', 'chaine', 0, '', Manager::GOOGLE_OAUTH_CREDENTIAL_ENTITY);
	}
}

policyCase('shared login email follows module activation and global Google settings', function ($manager, $db) {
	$db->pdo->exec("CREATE TABLE fixture_extrafields (entity INTEGER, elementtype TEXT, name TEXT, enabled TEXT,
		label TEXT, type TEXT, size TEXT, help TEXT, langs TEXT, list TEXT);
		INSERT INTO fixture_extrafields(entity,elementtype,name) VALUES (0,'user','krea2factorauth_email')");
	foreach (array(true, false) as $useExtra) {
		enableTestGoogle($db, $useExtra);
		checkPolicy($manager->syncGoogleLoginEmailExtrafieldMetadata() > 0, 'Metadata sync failed');
		$expr = $db->pdo->query('SELECT enabled FROM fixture_extrafields')->fetchColumn();
		checkPolicy($expr === ($useExtra ? 'isModEnabled("krea2factorauth")' : '1 == 0'), 'Incorrect field visibility');
	}
});

policyCase('domain conflict is visible and cannot authorize removing expiration', function ($manager, $db, $target, $admin) {
	enableTestGoogle($db, true);
	$db->pdo->exec("INSERT INTO fixture_user_extrafields VALUES (17, 'a@sub.example.invalid'), (18, 'b@other.invalid')");
	checkPolicy(!$manager->canApplyGoogleLoginPolicy('example.invalid', true), 'Conflicting domain accepted');
	checkPolicy(!$manager->isGoogleTwoFactorMandatoryForUser(17), 'Unusable Google mapping marked mandatory');
	checkPolicy($manager->getGooglePasswordDenialReason(17) === 'Krea2FactorAuthGoogleLoginDomainDenied', 'Unintended password fallback');
	checkPolicy(!$manager->canDisablePasswordExpirationForUser(17), 'Disallowed address counted as a factor');
	checkPolicy($manager->setGoogleLoginEmailsForUser($target, $admin, 'a@blocked.invalid') < 0, 'Disallowed address saved');
	checkPolicy($manager->countPolicyUsersInCurrentEntity(array('google' => 'configured')) === 0, 'Wrong Google filter');
	checkPolicy(!$manager->fetchPolicyUsersInCurrentEntity()[0]['google'], 'Wrong Google row status');
	$db->pdo->exec("UPDATE fixture_user_extrafields SET krea2factorauth_email='a@EXAMPLE.invalid, b@other.invalid' WHERE fk_object=17");
	checkPolicy($manager->canApplyGoogleLoginPolicy('example.invalid', true), 'Allowed alias or scope ignored');
	checkPolicy($manager->isGoogleTwoFactorMandatoryForUser(17), 'Allowed alias not recognized');
	checkPolicy($manager->canDisablePasswordExpirationForUser(17), 'Allowed alias not counted as a factor');
	checkPolicy($manager->countPolicyUsersInCurrentEntity(array('google' => 'configured')) === 1, 'Alias absent from filter');
	checkPolicy($manager->fetchPolicyUsersInCurrentEntity()[0]['google'], 'Alias absent from list');
});

policyCase('unreadable Google policy cannot turn into a password-only login', function ($manager, $db) {
	enableTestGoogle($db, true);
	checkPolicy($manager->getGooglePasswordDenialReason(17) === '', 'Unassigned account blocked');
	$db->failMappingRead = true;
	checkPolicy($manager->getGooglePasswordDenialReason(17) === 'Krea2FactorAuthGoogleLoginUnavailable', 'Read failure ignored');
	$db->failMappingRead = false;
	$db->pdo->exec("INSERT INTO fixture_user_extrafields VALUES (17, 'invalid')");
	checkPolicy($manager->getGooglePasswordDenialReason(17) === 'Krea2FactorAuthGoogleLoginUnavailable', 'Malformed assignment ignored');
});

policyCase('switching enrollment off cannot strand a user with a blocked Google mapping', function ($manager, $db, $target, $admin) {
	enableTestGoogle($db, true);
	$db->seed(17, 0, Manager::PARAM_SECRET, 'enabled');
	$db->pdo->exec("INSERT INTO fixture_user_extrafields VALUES (17, 'a@blocked.invalid')");
	checkPolicy($manager->canApplyGoogleLoginPolicy('example.invalid', true), 'Active TOTP ignored');
	$settings = array('KREA2FACTORAUTH_ENROLLMENT_PROMPT_MODE' => array('type' => 'chaine', 'value' => 'off'));
	checkPolicy($manager->saveSettingsWithLogo($settings, 2) < 0 && $manager->isTotpEnrollmentAvailable(), 'Blocked mapping became the only path');
	checkPolicy($manager->setGoogleLoginEmailsForUser(new User(18, 3), $admin, 'a@example.invalid') < 0, 'Out-of-scope mapping accepted');
	$db->pdo->exec("UPDATE fixture_user_extrafields SET krea2factorauth_email='a@example.invalid' WHERE fk_object=17");
	checkPolicy($manager->saveSettingsWithLogo($settings, 2) > 0 && $manager->isGoogleTwoFactorMandatoryForUser(17), 'Corrected mapping rejected');
});

policyCase('native mapping checks the domain of the actual login email', function ($manager, $db) {
	enableTestGoogle($db, false);
	$db->pdo->exec("INSERT INTO fixture_user_extrafields VALUES (17, 'a@example.invalid')");
	$db->pdo->exec("UPDATE fixture_user SET email='a@blocked.invalid' WHERE rowid=17");
	checkPolicy(!$manager->isGoogleTwoFactorConfiguredForUser(17), 'Marker alone satisfied native policy');
	checkPolicy(!$manager->canApplyGoogleLoginPolicy('example.invalid', false), 'Blocked native account accepted');
	$db->pdo->exec("UPDATE fixture_user SET email_oauth2='a@example.invalid' WHERE rowid=17");
	checkPolicy($manager->isGoogleTwoFactorConfiguredForUser(17), 'Native OAuth email ignored');
	checkPolicy($manager->fetchPolicyUsersInCurrentEntity()[0]['google'], 'Native alias not shown');
});

policyCase('settings and logo removal roll back together on upload, setting and commit errors', function ($manager, $db) {
	global $conf;
	$dir = $manager->getLoginLogoDirectory();
	mkdir($dir, 0700, true);
	$logo = $dir.'/login-logo-entity-2.png';
	$other = $dir.'/login-logo-entity-3.png';
	file_put_contents($logo, 'original');
	file_put_contents($other, 'other');
	$key = 'KREA2FACTORAUTH_ISSUER';
	dolibarr_set_const($db, $key, 'before', 'chaine', 0, '', 0);
	$settings = array($key => array('type' => 'chaine', 'value' => 'after'),
		'KREA2FACTORAUTH_CODE_WINDOW' => array('type' => 'chaine', 'value' => '2'));
	foreach (array('upload', 'setting', 'commit') as $failure) {
		$file = $failure === 'upload' ? array('error' => UPLOAD_ERR_INI_SIZE, 'name' => 'large.png') : array();
		$db->failSetting = $failure === 'setting' ? 'KREA2FACTORAUTH_CODE_WINDOW' : '';
		$db->failCommit = $failure === 'commit';
		checkPolicy($manager->saveSettingsWithLogo($settings, 2, $file, true) < 0, $failure.' unexpectedly succeeded');
		checkPolicy(!$db->pdo->inTransaction(), 'Transaction left open');
		checkPolicy(dolibarr_get_const($db, $key, 0) === 'before' && $conf->global->$key === 'before', 'Settings not restored');
		checkPolicy(file_get_contents($logo) === 'original', 'Old logo lost');
	}
	$db->failCommit = false;
	checkPolicy($manager->saveSettingsWithLogo($settings, 2, array(), true) > 0, 'Settings retry failed');
	checkPolicy(dolibarr_get_const($db, $key, 0) === 'after' && !file_exists($logo), 'Settings not committed');
	checkPolicy(file_get_contents($other) === 'other', 'Other entity logo changed');
});

exit($failures ? 1 : 0);
