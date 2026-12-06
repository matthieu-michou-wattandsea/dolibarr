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
 * Chiffre d'affaires HT de l'exercice par pays du client, comparé à l'exercice précédent.
 */
class box_statsex_ca_pays extends StatsExBox
{
	public $boxcode = "statsexcapays";
	public $boximg = "object_country";
	public $boxlabel = "StatsExBoxCAPays";

	/**
	 * @param int $exercice Exercice
	 * @return string
	 */
	protected function titre($exercice)
	{
		global $langs;
		return $langs->trans('StatsExBoxCAPays').' - '.$langs->trans('StatsExExercice').' '.statsex_libelle($exercice).($exercice == statsex_exercice_courant() ? ' '.$langs->trans('StatsExADate') : '');
	}

	/**
	 * @param int $exercice Exercice
	 * @param int $max      Nombre de pays détaillés
	 * @return string
	 */
	protected function contenu($exercice, $max)
	{
		global $langs;

		$langs->load('dict');
		$db = $this->db;
		$libelle = function ($id) use ($db, $langs) {
			return $id === '' ? $langs->trans('StatsExSansPays') : getCountry((int) $id, '', $db, $langs, 0);
		};
		return $this->comparaisonCA($exercice, $max, "COALESCE(s.fk_pays, '')", $libelle, $langs->trans('Country'));
	}
}
