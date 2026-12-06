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
 * Nombre de packs vendus par exercice, une série par catégorie de produits suivie (STATSEXERCICE_CATS_PACKS :
 * « Packs Cruising », « Packs Racing »). Quantités des lignes de produits (pas les services) des factures clients ;
 * les avoirs viennent en déduction. Graphique sur plusieurs exercices, tableau de l'exercice choisi comparé au
 * précédent (à même date pour l'exercice en cours).
 */
class box_statsex_packs extends StatsExBox
{
	public $boxcode = "statsexpacks";
	public $boximg = "object_product";
	public $boxlabel = "StatsExBoxPacks";

	/**
	 * @param int $exercice Exercice
	 * @return string
	 */
	protected function titre($exercice)
	{
		global $langs;
		return $langs->trans('StatsExBoxPacks').' - '.$langs->trans('StatsExExercice').' '.statsex_libelle($exercice).($exercice == statsex_exercice_courant() ? ' '.$langs->trans('StatsExADate') : '');
	}

	/**
	 * Quantités vendues par catégorie sur une période.
	 *
	 * @param int[] $cats  Catégories
	 * @param int   $debut Timestamp
	 * @param int   $fin   Timestamp
	 * @return array<int,float>
	 */
	private function quantites($cats, $debut, $fin)
	{
		$sql = "SELECT cp.fk_categorie as cat, SUM(CASE WHEN f.type = 2 THEN -d.qty ELSE d.qty END) as qte";
		$sql .= " FROM ".MAIN_DB_PREFIX."facture as f";
		$sql .= " JOIN ".MAIN_DB_PREFIX."facturedet as d ON d.fk_facture = f.rowid";
		$sql .= " JOIN ".MAIN_DB_PREFIX."categorie_product as cp ON cp.fk_product = d.fk_product";
		$sql .= " WHERE ".statsex_where_factures($this->db, $debut, $fin);
		$sql .= " AND d.product_type = 0 AND cp.fk_categorie IN (".$this->db->sanitize(implode(',', $cats)).")";
		$sql .= " GROUP BY cp.fk_categorie";
		$res = array_fill_keys($cats, 0.0);
		$resql = $this->db->query($sql);
		while ($resql && ($o = $this->db->fetch_object($resql))) {
			$res[(int) $o->cat] = (float) $o->qte;
		}
		return $res;
	}

	/**
	 * @param int $exercice Exercice
	 * @param int $max      Inutilisé
	 * @return string
	 */
	protected function contenu($exercice, $max)
	{
		global $langs;

		$cats = array_filter(array_map('intval', explode(',', getDolGlobalString('STATSEXERCICE_CATS_PACKS'))));
		if (empty($cats)) {
			return '<span class="opacitymedium">'.$langs->trans('StatsExPasDeCategorie').'</span>';
		}
		$noms = array();
		$resql = $this->db->query("SELECT rowid, label FROM ".MAIN_DB_PREFIX."categorie WHERE rowid IN (".$this->db->sanitize(implode(',', $cats)).")");
		while ($resql && ($o = $this->db->fetch_object($resql))) {
			$noms[(int) $o->rowid] = $o->label;
		}
		$cats = array_values(array_intersect($cats, array_keys($noms)));

		// Graphique : exercices entiers (l'exercice en cours jusqu'à aujourd'hui)
		$nb = getDolGlobalInt('STATSEXERCICE_NB_EXERCICES', 5);
		$data = array();
		for ($e = $exercice - $nb + 1; $e <= $exercice; $e++) {
			$b = statsex_bornes($e);
			$q = $this->quantites($cats, $b[0], $b[1]);
			$ligne = array(statsex_libelle_court($e));
			foreach ($cats as $c) {
				$ligne[] = $q[$c];
			}
			$data[] = $ligne;
		}
		$legende = array();
		foreach ($cats as $c) {
			$legende[] = $noms[$c];
		}
		$graphe = $this->graphe($data, $legende, 'bars', $langs->transnoentitiesnoconv('Qty'), 180, self::COULEURS_GAMMES);

		// Tableau : exercice précédent puis exercice choisi (ordre chronologique), à même date si l'exercice est en cours
		list($pn, $pn1, $a_date) = $this->periodes($exercice);
		$qn = $this->quantites($cats, $pn[0], $pn[1]);
		$qn1 = $this->quantites($cats, $pn1[0], $pn1[1]);
		$lignes = array();
		foreach ($cats as $c) {
			$lignes[] = array(dol_escape_htmltag($noms[$c]), price($qn1[$c], 0, $langs, 1, 0, 0), price($qn[$c], 0, $langs, 1, 0, 0), $this->evolution($qn[$c], $qn1[$c]));
		}
		$leg = $this->legendes($exercice, $a_date);
		return $graphe.$this->lignePeriode($pn, $pn1, $a_date).statsex_tableau(array($langs->trans('Category'), dol_escape_htmltag($leg[0]), dol_escape_htmltag($leg[1]), '%'), $lignes);
	}
}
