<?php
/* Copyright (C) 2026 Watt & Sea - GPL v3 or later */

/**
 * \file    lookwattandsea/admin/setup.php
 * \ingroup lookwattandsea
 * \brief   Configuration : couleurs, police, menu.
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
dol_include_once('/lookwattandsea/lib/lookwattandsea.lib.php');

$langs->loadLangs(array('admin', 'lookwattandsea@lookwattandsea'));

if (!$user->admin) {
	accessforbidden();
}

$couleurs = array(
	'LOOKWATTANDSEA_PRIMAIRE' => array('LookWattAndSeaPrimaire', '#4c79bc'),
	'LOOKWATTANDSEA_BANDEAU' => array('LookWattAndSeaBandeau', '#263d5e'),
	'LOOKWATTANDSEA_ACCENT' => array('LookWattAndSeaAccent', '#85b655'),
	'LOOKWATTANDSEA_LIEN' => array('LookWattAndSeaLien', '#2f64a8'),
	'LOOKWATTANDSEA_TITRE' => array('LookWattAndSeaTitre', '#f0f2f5'),
	'LOOKWATTANDSEA_FOND' => array('LookWattAndSeaFond', '#f5f5f5'),
);
$polices = array('opensans' => 'LookWattAndSeaPoliceOpenSans', 'systeme' => 'LookWattAndSeaPoliceSysteme', 'eldy' => 'LookWattAndSeaPoliceEldy');

$action = GETPOST('action', 'aZ09');

if ($action == 'update') {
	$erreur = 0;
	foreach ($couleurs as $nom => $c) {
		$v = trim(GETPOST($nom, 'alphanohtml'));
		if ($v === '' || strtolower($v) === $c[1]) {
			dolibarr_del_const($db, $nom, $conf->entity);
		} elseif (preg_match('/^#?[0-9a-f]{6}$/i', $v)) {
			$erreur += (dolibarr_set_const($db, $nom, '#'.ltrim(strtolower($v), '#'), 'chaine', 0, '', $conf->entity) < 0);
		} else {
			setEventMessages($langs->trans('ErrorBadFormat').' : '.$v, null, 'errors');
			$erreur++;
		}
	}
	$arrondi = GETPOST('LOOKWATTANDSEA_ARRONDI', 'alphanohtml');
	if ($arrondi === '' || (int) $arrondi == 6) {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_ARRONDI', $conf->entity);
	} else {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_ARRONDI', (string) max(0, min(20, (int) $arrondi)), 'chaine', 0, '', $conf->entity) < 0);
	}
	$police = GETPOST('LOOKWATTANDSEA_POLICE', 'aZ09');
	if ($police === 'opensans' || !isset($polices[$police])) {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_POLICE', $conf->entity);
	} else {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_POLICE', $police, 'chaine', 0, '', $conf->entity) < 0);
	}
	$exclus = array();
	foreach (preg_split('/[\s,;]+/', GETPOST('LOOKWATTANDSEA_MENUS_EXCLUS', 'alphanohtml')) as $m) {
		if (preg_match('/^[a-z0-9_]+$/i', $m)) {
			$exclus[] = $m;
		}
	}
	// Toujours enregistrée (même vide) : la valeur par défaut n'est posée qu'à l'activation
	$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_MENUS_EXCLUS', (count($exclus) ? implode(',', $exclus) : ','), 'chaine', 0, '', $conf->entity) < 0);
	if (GETPOSTINT('LOOKWATTANDSEA_SANS_VENTES_ACHATS')) {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_SANS_VENTES_ACHATS', '1', 'chaine', 0, '', $conf->entity) < 0);
	} else {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_SANS_VENTES_ACHATS', $conf->entity);
	}
	$densite = GETPOST('LOOKWATTANDSEA_DENSITE', 'aZ09');
	if ($densite === 'normal') {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_DENSITE', 'normal', 'chaine', 0, '', $conf->entity) < 0);
	} else {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_DENSITE', $conf->entity);
	}
	$bandeautitre = GETPOST('LOOKWATTANDSEA_BANDEAU_TITRE', 'aZ09');
	if (in_array($bandeautitre, array('piscine', 'sable', 'uni', 'non'))) {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_BANDEAU_TITRE', $bandeautitre, 'chaine', 0, '', $conf->entity) < 0);
	} else {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_BANDEAU_TITRE', $conf->entity);
	}
	// Icônes des entrées du haut : code Font Awesome 5 (ex. fa-handshake, far fa-file) ; vide ou défaut = défaut du module
	foreach (lookwattandsea_icones_defaut() as $mainmenu => $defaut) {
		$nom = 'LOOKWATTANDSEA_ICONE_'.strtoupper($mainmenu);
		$v = strtolower(trim(GETPOST($nom, 'alphanohtml')));
		if ($v === '' || $v === $defaut || $v === 'fas '.$defaut) {
			dolibarr_del_const($db, $nom, $conf->entity);
		} elseif (preg_match('/^(fa[srb] )?fa-[a-z0-9-]+$/', $v)) {
			$erreur += (dolibarr_set_const($db, $nom, $v, 'chaine', 0, '', $conf->entity) < 0);
		} else {
			setEventMessages($langs->trans('ErrorBadFormat').' : '.$v, null, 'errors');
			$erreur++;
		}
	}
	if (GETPOSTINT('LOOKWATTANDSEA_MENU_GAUCHE')) {
		$erreur += (dolibarr_set_const($db, 'LOOKWATTANDSEA_MENU_GAUCHE', '1', 'chaine', 0, '', $conf->entity) < 0);
	} else {
		dolibarr_del_const($db, 'LOOKWATTANDSEA_MENU_GAUCHE', $conf->entity);
	}
	// Nouvelle révision des CSS (paramètre revision= de leur url) : le navigateur recharge la feuille du module
	dolibarr_set_const($db, 'MAIN_IHM_PARAMS_REV', getDolGlobalInt('MAIN_IHM_PARAMS_REV') + 1, 'chaine', 0, '', $conf->entity);
	if (!$erreur) {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

llxHeader('', $langs->trans('LookWattAndSeaSetup'));

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('LookWattAndSeaSetup'), $linkback, 'title_setup');

print '<span class="opacitymedium">'.$langs->trans('LookWattAndSeaSetupHelp').'</span><br><br>';

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
foreach ($couleurs as $nom => $c) {
	$v = getDolGlobalString($nom);
	print '<tr class="oddeven"><td>'.$langs->trans($c[0]).'</td><td>';
	print '<input type="color" value="'.dol_escape_htmltag($v ? $v : $c[1]).'" onchange="this.nextElementSibling.value = this.value"> ';
	print '<input type="text" class="width100" name="'.$nom.'" value="'.dol_escape_htmltag($v).'" placeholder="'.$c[1].'">';
	print ' <span class="opacitymedium">('.$langs->trans('LookWattAndSeaDefaut').' '.$c[1].')</span>';
	print '</td></tr>';
}
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaArrondi').'</td>';
print '<td><input type="number" min="0" max="20" class="width50" name="LOOKWATTANDSEA_ARRONDI" value="'.getDolGlobalInt('LOOKWATTANDSEA_ARRONDI', 6).'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaPolice').'</td><td><select name="LOOKWATTANDSEA_POLICE" class="flat">';
foreach ($polices as $code => $libelle) {
	print '<option value="'.$code.'"'.(getDolGlobalString('LOOKWATTANDSEA_POLICE', 'opensans') == $code ? ' selected' : '').'>'.$langs->trans($libelle).'</option>';
}
print '</select></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaDensite').'</td><td><select name="LOOKWATTANDSEA_DENSITE" class="flat">';
foreach (array('compact' => 'LookWattAndSeaDensiteCompact', 'normal' => 'LookWattAndSeaDensiteNormal') as $code => $libelle) {
	print '<option value="'.$code.'"'.(getDolGlobalString('LOOKWATTANDSEA_DENSITE', 'compact') == $code ? ' selected' : '').'>'.$langs->trans($libelle).'</option>';
}
print '</select></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaBandeauTitre').'</td><td><select name="LOOKWATTANDSEA_BANDEAU_TITRE" class="flat">';
foreach (array('mer' => 'LookWattAndSeaBandeauTitreMer', 'piscine' => 'LookWattAndSeaBandeauTitrePiscine', 'sable' => 'LookWattAndSeaBandeauTitreSable', 'uni' => 'LookWattAndSeaBandeauTitreUni', 'non' => 'LookWattAndSeaBandeauTitreNon') as $code => $libelle) {
	print '<option value="'.$code.'"'.(getDolGlobalString('LOOKWATTANDSEA_BANDEAU_TITRE', 'mer') == $code ? ' selected' : '').'>'.$langs->trans($libelle).'</option>';
}
print '</select></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaMenusExclus').'</td>';
print '<td><input type="text" class="minwidth300" name="LOOKWATTANDSEA_MENUS_EXCLUS" value="'.dol_escape_htmltag(trim(getDolGlobalString('LOOKWATTANDSEA_MENUS_EXCLUS'), ',')).'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaSansVentesAchats').'</td>';
print '<td><input type="checkbox" name="LOOKWATTANDSEA_SANS_VENTES_ACHATS" value="1"'.(getDolGlobalString('LOOKWATTANDSEA_SANS_VENTES_ACHATS') ? ' checked' : '').'></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaMenuGauche').'</td>';
print '<td><input type="checkbox" name="LOOKWATTANDSEA_MENU_GAUCHE" value="1"'.(getDolGlobalString('LOOKWATTANDSEA_MENU_GAUCHE') ? ' checked' : '').'></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaMenuActif').'</td>';
print '<td>'.dol_escape_htmltag(getDolGlobalString('MAIN_MENU_STANDARD')).'</td></tr>';
print '</table>';

// Icônes des entrées du haut
print '<br><table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('LookWattAndSeaIcones').'</td><td>'.$langs->trans('Value').'</td><td class="center">'.$langs->trans('Preview').'</td></tr>';
foreach (lookwattandsea_icones_defaut() as $mainmenu => $defaut) {
	$nom = 'LOOKWATTANDSEA_ICONE_'.strtoupper($mainmenu);
	$v = getDolGlobalString($nom);
	$classe = lookwattandsea_icone_entree($mainmenu, '');
	print '<tr class="oddeven"><td>'.$langs->trans('LookWattAndSeaIcone_'.$mainmenu).' <span class="opacitymedium">('.$mainmenu.')</span></td>';
	print '<td><input type="text" class="minwidth200" name="'.$nom.'" value="'.dol_escape_htmltag($v).'" placeholder="'.$defaut.'"></td>';
	print '<td class="center"><span class="'.dol_escape_htmltag($classe).' fa-fw" style="font-size: 1.4em; color: '.(getDolGlobalString('LOOKWATTANDSEA_PRIMAIRE') ? dol_escape_htmltag(getDolGlobalString('LOOKWATTANDSEA_PRIMAIRE')) : '#4c79bc').'"></span></td></tr>';
}
print '</table>';
print '<span class="opacitymedium">'.$langs->trans('LookWattAndSeaIconesAide').'</span>';
print '<div class="center"><input type="submit" class="button button-save" value="'.$langs->trans('Save').'"></div>';
print '</form>';

llxFooter();
$db->close();
