<?php
/* Copyright (C) 2026       Kreativität Works            <mail@kreativitat.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    krea2factorauth/admin/about.php
 * \ingroup krea2factorauth
 * \brief   About page of module KreaAccess.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once '../lib/krea2factorauth.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array("errors", "admin", "krea2factorauth@krea2factorauth"));

if (!$user->admin) {
	accessforbidden();
}

$backtopage = GETPOST('backtopage', 'alpha');

/*
 * View
 */

$help_url = '';
$page_name = "Krea2FactorAuthAbout";

llxHeader('', $langs->trans($page_name), $help_url, '', 0, 0, '', array(krea2factorauthStylesheetUrl()), '', 'mod-krea2factorauth page-admin_about');

$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($page_name), $linkback, 'kreaaccess.png@krea2factorauth');

$head = krea2factorauthAdminPrepareHead();
print dol_get_fiche_head($head, 'about', $langs->trans($page_name), 0, 'kreaaccess.png@krea2factorauth');

dol_include_once('/krea2factorauth/core/modules/modKrea2FactorAuth.class.php');
$tmpmodule = new modKrea2FactorAuth($db);
$moduleName = $tmpmodule->getName();
$moduleVersion = $tmpmodule->getVersion();
$editorName = $tmpmodule->editor_name;
$editorUrl = $tmpmodule->editor_url;
$supportEmail = 'mail@kreativitat.com';
$readmeUrl = 'https://github.com/kreativitat/KreaAccess#readme';
$darkMode = getDolGlobalInt('THEME_DARKMODEENABLED');
$imageUrl = static function ($file) {
	return dol_escape_htmltag(dol_buildpath('/krea2factorauth/img/'.$file, 1).'?v='.filemtime(dirname(__DIR__).'/img/'.$file));
};

// Reuse the README artwork with live text and a localized overview, even offline.
print '<div class="krea2factorauth-about">';
print '<div class="krea2factorauth-about-cover">';
print '<div>';
print '<div class="krea2factorauth-about-kicker">Dolibarr ERP &amp; CRM</div>';
print '<h2>'.dol_escape_htmltag($moduleName).'</h2>';
print '<a href="'.$readmeUrl.'" target="_blank" rel="noopener noreferrer">';
print '<span class="fab fa-github" aria-hidden="true"></span>'.$langs->trans("Krea2FactorAuthAboutReadme").'<span aria-hidden="true">↗</span></a>';
print '</div>';
print '<img src="'.$imageUrl('kreaaccess-hand.webp').'" width="1120" height="896" alt="">';
print '</div>';

print '<p class="krea2factorauth-about-summary">'.$langs->trans($tmpmodule->descriptionlong).'</p>';
print '<div class="krea2factorauth-about-features">';
foreach (array('Enrollment', 'Google', 'Recovery') as $feature) {
	$key = 'Krea2FactorAuthAboutFeature'.$feature;
	print '<section><h3>'.$langs->trans($key).'</h3><p>'.$langs->trans($key.'Text').'</p></section>';
}
print '</div>';

print '<div class="krea2factorauth-about-signature">';
print '<picture class="krea2factorauth-publisher">';
if ($darkMode) {
	$media = $darkMode === 2 ? 'screen' : 'screen and (prefers-color-scheme: dark)';
	print '<source media="'.$media.'" srcset="'.$imageUrl('logo-on-ink.png').'">';
}
print '<img src="'.$imageUrl('logo.png').'" alt="'.dol_escape_htmltag($editorName).'" width="290" height="44">';
print '</picture>';
print '<dl>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutModuleLabel").'</dt><dd>'.dol_escape_htmltag($moduleName).'</dd></div>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutVersion").'</dt><dd>'.dol_escape_htmltag($moduleVersion).'</dd></div>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutLicense").'</dt><dd>GPL-3.0-or-later</dd></div>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutPublisher").'</dt><dd>'.dol_escape_htmltag($editorName).'</dd></div>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutSupport").'</dt><dd><a href="mailto:'.dol_escape_htmltag($supportEmail).'">'.dol_escape_htmltag($supportEmail).'</a></dd></div>';
print '<div><dt>'.$langs->trans("Krea2FactorAuthAboutWebsite").'</dt><dd><a href="'.dol_escape_htmltag($editorUrl).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($editorUrl).'</a></dd></div>';
print '</dl>';
print '</div>';
print '</div>';

print dol_get_fiche_end();
llxFooter();
$db->close();
