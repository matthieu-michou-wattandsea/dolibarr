<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

dol_include_once('/statsexercice/class/statsexbox.class.php');

/**
 * Chiffre d'affaires HT de l'exercice par niveau de tarif du client (prix multiples : T6, T3, T2, T1…), comparé à
 * l'exercice précédent. C'est le niveau actuel de la fiche client, pas celui du jour de la facture.
 */
class box_statsex_ca_tarif extends StatsExBox
{
	public $boxcode = "statsexcatarif";
	public $boximg = "object_price";
	public $boxlabel = "StatsExBoxCATarif";

	/**
	 * @param int $exercice Exercice
	 * @return string
	 */
	protected function titre($exercice)
	{
		global $langs;
		return $langs->trans('StatsExBoxCATarif').' - '.$langs->trans('StatsExExercice').' '.statsex_libelle($exercice).($exercice == statsex_exercice_courant() ? ' '.$langs->trans('StatsExADate') : '');
	}

	/**
	 * @param int $exercice Exercice
	 * @param int $max      Nombre de niveaux détaillés
	 * @return string
	 */
	protected function contenu($exercice, $max)
	{
		global $langs;

		$libelle = function ($niveau) use ($langs) {
			if ($niveau === '' || $niveau === '0') {
				return $langs->trans('StatsExSansTarif');
			}
			return getDolGlobalString('PRODUIT_MULTIPRICES_LABEL'.$niveau, $langs->trans('StatsExNiveau', $niveau));
		};
		// Tous les niveaux sont détaillés (7 au plus), sans regroupement « Autres »
		return $this->comparaisonCA($exercice, max($max, getDolGlobalInt('PRODUIT_MULTIPRICES_LIMIT', 5) + 1), "COALESCE(s.price_level, '')", $libelle, $langs->trans('StatsExTarif'));
	}
}
