<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * Outils communs des widgets du module Statistiques par exercice.
 *
 * Un exercice est désigné par l'année où il se termine (comme les graphiques du cœur) : avec un début en septembre
 * (SOCIETE_FISCAL_MONTH_START = 9), l'exercice 2026 va du 01/09/2025 au 31/08/2026 et s'affiche « 2025-2026 ».
 * Le chiffre d'affaires est celui des factures clients validées (payées ou non, abandonnées exclues), en HT, dans la
 * devise de la société ; les avoirs viennent en déduction.
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';

/**
 * Mois de début de l'exercice (1 = janvier).
 *
 * @return int
 */
function statsex_mois_debut()
{
	return max(1, min(12, getDolGlobalInt('SOCIETE_FISCAL_MONTH_START', 1)));
}

/**
 * Exercice d'une date (année où il se termine).
 *
 * @param int $date Timestamp
 * @return int
 */
function statsex_exercice_de($date)
{
	$t = dol_getdate($date, true);
	$mois = statsex_mois_debut();
	return ($mois > 1 && $t['mon'] >= $mois) ? $t['year'] + 1 : $t['year'];
}

/**
 * Exercice en cours.
 *
 * @return int
 */
function statsex_exercice_courant()
{
	return statsex_exercice_de(dol_now());
}

/**
 * Libellé d'un exercice : « 2025-2026 », ou « 2026 » s'il commence en janvier.
 *
 * @param int $exercice Année de fin
 * @return string
 */
function statsex_libelle($exercice)
{
	return statsex_mois_debut() > 1 ? ($exercice - 1).'-'.$exercice : (string) $exercice;
}

/**
 * Libellé court pour les axes : « 25/26 ».
 *
 * @param int $exercice Année de fin
 * @return string
 */
function statsex_libelle_court($exercice)
{
	return statsex_mois_debut() > 1 ? sprintf('%02d/%02d', ($exercice - 1) % 100, $exercice % 100) : (string) $exercice;
}

/**
 * Premier et dernier jour d'un exercice. Pour l'exercice en cours avec $a_date, la fin est aujourd'hui ; pour un
 * exercice passé avec $a_date, la fin est le même jour, un ou plusieurs ans plus tôt (comparaison à même date).
 *
 * @param int  $exercice Année de fin
 * @param bool $a_date   Arrêter à la date du jour (décalée sur l'exercice demandé)
 * @return array{0:int,1:int} Timestamps de début (00:00) et de fin (23:59:59)
 */
function statsex_bornes($exercice, $a_date = false)
{
	$mois = statsex_mois_debut();
	$an_debut = $mois > 1 ? $exercice - 1 : $exercice;
	$debut = dol_mktime(0, 0, 0, $mois, 1, $an_debut, 'gmt');
	if ($a_date) {
		$t = dol_getdate(dol_now(), true);
		$an = $t['year'] - (statsex_exercice_courant() - $exercice);
		$jour = checkdate($t['mon'], $t['mday'], $an) ? $t['mday'] : 28;	// 29 février d'une année non bissextile
		return array($debut, dol_mktime(23, 59, 59, $t['mon'], $jour, $an, 'gmt'));
	}
	// Dernier jour du mois qui précède le début de l'exercice suivant (23:59:59)
	return array($debut, dol_get_last_day($exercice, $mois > 1 ? $mois - 1 : 12, 'gmt'));
}

/**
 * Condition SQL des factures retenues (alias f) sur une période.
 *
 * @param DoliDB $db    Base
 * @param int    $debut Timestamp
 * @param int    $fin   Timestamp
 * @return string
 */
function statsex_where_factures($db, $debut, $fin)
{
	return "f.entity IN (".getEntity('invoice').") AND f.fk_statut IN (1, 2)"
		." AND f.datef BETWEEN '".$db->idate($debut, 'gmt')."' AND '".$db->idate($fin, 'gmt')."'";
}

/**
 * Exercice choisi dans le filtre d'un widget (cookie DOLUSER_box_<code>), sinon l'exercice en cours.
 *
 * @param string $boxcode Code du widget
 * @return int
 */
function statsex_exercice_filtre($boxcode)
{
	$param = 'DOLUSER_box_'.$boxcode.'_year';
	$auto = preg_split("/[,;:]+/", GETPOST('DOL_AUTOSET_COOKIE'));
	if (in_array('DOLUSER_box_'.$boxcode, $auto)) {
		$exercice = GETPOSTINT($param);
	} else {
		$tmp = (!empty($_COOKIE['DOLUSER_box_'.$boxcode]) ? json_decode($_COOKIE['DOLUSER_box_'.$boxcode], true) : array());
		$exercice = (int) (is_array($tmp) && !empty($tmp['year']) ? $tmp['year'] : 0);
	}
	return ($exercice > 1990 && $exercice < 2200) ? $exercice : statsex_exercice_courant();
}

/**
 * Formulaire caché de choix de l'exercice (ouvert par l'icône de filtre du titre du widget).
 *
 * @param string $boxcode  Code du widget
 * @param int    $exercice Exercice affiché
 * @return string HTML
 */
function statsex_filtre_html($boxcode, $exercice)
{
	global $langs;

	$param = 'DOLUSER_box_'.$boxcode.'_year';
	$courant = statsex_exercice_courant();
	$s = '<script nonce="'.getNonce().'">jQuery(function() { jQuery("#idsubimg'.$boxcode.'").click(function() { jQuery("#idfilter'.$boxcode.'").toggle(); }); });</script>';
	$s .= '<div class="center hideobject" id="idfilter'.$boxcode.'">';
	$s .= '<form class="flat formboxfilter" method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
	$s .= '<input type="hidden" name="token" value="'.newToken().'">';
	$s .= '<input type="hidden" name="action" value="refresh_'.$boxcode.'">';
	$s .= '<input type="hidden" name="page_y" value="">';
	$s .= '<input type="hidden" name="DOL_AUTOSET_COOKIE" value="DOLUSER_box_'.$boxcode.':year">';
	$s .= $langs->trans('StatsExExercice').' <select class="flat" name="'.$param.'">';
	for ($e = $courant; $e >= $courant - 15; $e--) {
		$s .= '<option value="'.$e.'"'.($e == $exercice ? ' selected' : '').'>'.statsex_libelle($e).'</option>';
	}
	$s .= '</select> ';
	$s .= '<input type="image" class="reposition inline-block valigntextbottom" alt="'.$langs->trans("Refresh").'" src="'.img_picto($langs->trans("Refresh"), 'refresh.png', '', 0, 1).'">';
	$s .= '</form></div>';
	return $s;
}

/**
 * En-tête commun des widgets (titre et icône de filtre).
 *
 * @param string $texte Titre
 * @return array<string,mixed>
 */
function statsex_entete($texte)
{
	global $langs;

	return array(
		'text' => $texte,
		'limit' => dol_strlen($texte),
		'graph' => 1,
		'sublink' => '',
		'subtext' => $langs->trans("Filter"),
		'subpicto' => 'filter.png',
		'subclass' => 'linkobject boxfilter',
		'target' => 'none',
	);
}

/**
 * Montant en k€ pour les tableaux : « 142 k€ » à partir de 10 k€, « 1,9 k€ » en dessous (une décimale).
 *
 * @param float $montant Montant en euros
 * @return string
 */
function statsex_montant($montant)
{
	global $langs, $conf;

	$k = $montant / 1000;
	$dec = (abs($k) >= 10 || round($k, 1) == 0) ? 0 : 1;
	return price(round($k, $dec), 0, $langs, 1, $dec, $dec).' k'.$langs->getCurrencySymbol($conf->currency);
}

/**
 * Tableau HTML compact sous un graphique.
 *
 * @param string[]          $entetes Titres des colonnes
 * @param array<int,array<int,string>> $lignes Cellules (HTML déjà échappé)
 * @return string
 */
function statsex_tableau($entetes, $lignes)
{
	$s = '<table class="noborder centpercent statsex-table"><tr class="liste_titre">';
	foreach ($entetes as $i => $e) {
		$s .= '<th class="'.($i ? 'right' : 'left').'">'.$e.'</th>';
	}
	$s .= '</tr>';
	foreach ($lignes as $l) {
		$s .= '<tr class="oddeven">';
		foreach ($l as $i => $c) {
			$s .= '<td class="'.($i ? 'right nowraponall' : 'left tdoverflowmax200').'">'.$c.'</td>';
		}
		$s .= '</tr>';
	}
	return $s.'</table>';
}
