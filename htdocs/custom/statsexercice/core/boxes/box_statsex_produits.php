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
 * Chiffre d'affaires HT de l'exercice par tag (catégorie) de produits, comparé à l'exercice précédent : « Packs
 * Cruising », « Accessoires Cruising », « Packs Racing »… Un produit rangé dans plusieurs tags compte une seule fois,
 * dans le plus fin (le plus profond dans l'arborescence ; à profondeur égale, le premier créé) : un pack de « Packs
 * Cruising » et de « Gamme Cruising » compte dans « Packs Cruising ». Les tags de même libellé (« Accessoires
 * Cruising » et son sous-tag homonyme) ne font qu'une ligne. Remplace le widget du cœur « Répartition des
 * produits/services », qui compte par année civile et par produit.
 */
class box_statsex_produits extends StatsExBox
{
	public $boxcode = "statsexproduits";
	public $boximg = "object_category";
	public $boxlabel = "StatsExBoxProduits";

	/**
	 * @param int $exercice Exercice
	 * @return string
	 */
	protected function titre($exercice)
	{
		global $langs;
		return $langs->trans('StatsExBoxProduits').' - '.$langs->trans('StatsExExercice').' '.statsex_libelle($exercice).($exercice == statsex_exercice_courant() ? ' '.$langs->trans('StatsExADate') : '');
	}

	/**
	 * Tag retenu pour chaque produit : le plus profond de ses tags, à profondeur égale le premier créé.
	 *
	 * @return array<string,string> Libellé du tag par id de produit
	 */
	private function tagParProduit()
	{
		$cats = array();
		$resql = $this->db->query("SELECT rowid, label, fk_parent FROM ".MAIN_DB_PREFIX."categorie WHERE type = 0 AND entity IN (".getEntity('category').")");
		while ($resql && ($o = $this->db->fetch_object($resql))) {
			$cats[(int) $o->rowid] = array('label' => $o->label, 'parent' => (int) $o->fk_parent);
		}
		$profondeur = function ($id) use ($cats) {
			$p = 0;
			while (!empty($cats[$id]['parent']) && isset($cats[$cats[$id]['parent']]) && $p < 20) {
				$id = $cats[$id]['parent'];
				$p++;
			}
			return $p;
		};
		$choix = array();
		$resql = $this->db->query("SELECT fk_product, fk_categorie FROM ".MAIN_DB_PREFIX."categorie_product ORDER BY fk_categorie");
		while ($resql && ($o = $this->db->fetch_object($resql))) {
			$c = (int) $o->fk_categorie;
			if (!isset($cats[$c])) {
				continue;
			}
			$prof = $profondeur($c);
			$p = (string) $o->fk_product;
			if (!isset($choix[$p]) || $prof > $choix[$p][0]) {
				$choix[$p] = array($prof, $cats[$c]['label']);
			}
		}
		return array_map(function ($c) {
			return $c[1];
		}, $choix);
	}

	/**
	 * @param int $exercice Exercice
	 * @param int $max      Nombre minimal de tags détaillés
	 * @return string
	 */
	protected function contenu($exercice, $max)
	{
		global $langs;

		$tags = $this->tagParProduit();
		$sans = "\x01";	// clé des lignes sans produit ou sans tag
		$regroupe = function ($produit) use ($tags, $sans) {
			return isset($tags[$produit]) ? $tags[$produit] : $sans;
		};
		$libelle = function ($tag) use ($langs, $sans) {
			return $tag === $sans ? $langs->trans('StatsExSansTag') : $tag;
		};
		$court = function ($tag) use ($langs, $sans) {
			return dol_trunc($tag === $sans ? $langs->transnoentitiesnoconv('StatsExSansTag') : $tag, 20);
		};
		return $this->comparaisonCA($exercice, $max, "COALESCE(d.fk_product, '')", $libelle, $langs->trans('StatsExTag'), true, $court, $regroupe);
	}
}
