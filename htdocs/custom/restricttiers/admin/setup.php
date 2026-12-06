<?php
/* Copyright (C) 2026 Watt & Sea - GPL v3 or later */

/**
 * \file    restricttiers/admin/setup.php
 * \ingroup restricttiers
 * \brief   Configuration : liste des tiers restreints.
 */

$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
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

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
dol_include_once('/restricttiers/lib/restricttiers.lib.php');

$langs->loadLangs(array('admin', 'companies', 'restricttiers@restricttiers'));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

if ($action == 'update') {
	$ids = array();
	foreach (preg_split('/[\s,;]+/', GETPOST('RESTRICTTIERS_IDS', 'alphanohtml')) as $id) {
		if ((int) $id > 0) {
			$ids[(int) $id] = (int) $id;
		}
	}
	sort($ids);
	$res = dolibarr_set_const($db, 'RESTRICTTIERS_IDS', implode(',', $ids), 'chaine', 0, '', $conf->entity);
	if ($res > 0) {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('Error'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

llxHeader('', $langs->trans('RestrictTiersSetup'));

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('RestrictTiersSetup'), $linkback, 'title_setup');

print '<span class="opacitymedium">'.$langs->trans('RestrictTiersSetupHelp').'</span><br><br>';

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('RestrictTiersIds').'</td>';
print '<td><input type="text" class="minwidth300" name="RESTRICTTIERS_IDS" value="'.dol_escape_htmltag(implode(',', restricttiers_ids())).'"></td></tr>';
print '</table>';
print '<div class="center"><input type="submit" class="button button-save" value="'.$langs->trans('Save').'"></div>';
print '</form>';

// Contrôle visuel : nom de chaque tiers restreint
$ids = restricttiers_ids();
if ($ids) {
	print '<br><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('Id').'</td><td>'.$langs->trans('ThirdParty').'</td></tr>';
	foreach ($ids as $id) {
		$soc = new Societe($db);
		print '<tr class="oddeven"><td>'.$id.'</td><td>';
		print ($soc->fetch($id) > 0) ? $soc->getNomUrl(1) : '<span class="error">'.$langs->trans('RestrictTiersUnknown').'</span>';
		print '</td></tr>';
	}
	print '</table>';
}

llxFooter();
$db->close();
