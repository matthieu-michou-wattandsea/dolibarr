<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Module Statistiques par exercice : widgets de l'accueil calés sur l'exercice (SOCIETE_FISCAL_MONTH_START) :
 * packs vendus par gamme, chiffre d'affaires par pays, par niveau de tarif et par produit.
 */
class modStatsExercice extends DolibarrModules
{
	/**
	 * @param DoliDB $db Base
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->numero = 500050; // Plage libre pour modules privés (500010 restricttiers, 500020 modelespdflmb, 500030 lookwattandsea, 500040 numerotationlmb)
		$this->rights_class = 'statsexercice';
		$this->family = 'financial';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'StatsExDescription';
		$this->descriptionlong = 'StatsExDescription';
		$this->editor_name = 'Watt & Sea';
		$this->editor_url = '';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'chart';
		$this->module_parts = array(
			'css' => array('/statsexercice/css/statsexercice.css'),
		);
		$this->dirs = array();
		$this->config_page_url = array();
		$this->depends = array('modFacture', 'modCategorie');
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('statsexercice@statsexercice');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(20, 0);
		$this->const = array(
			0 => array('STATSEXERCICE_CATS_PACKS', 'chaine', '', 'Catégories de produits comptées par le widget des packs (ids séparés par des virgules)', 0, 'current', 0),
			1 => array('STATSEXERCICE_NB_EXERCICES', 'chaine', '5', 'Nombre d\'exercices du graphique des packs', 0, 'current', 0),
		);
		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array(
			0 => array('file' => 'box_statsex_packs.php@statsexercice', 'note' => '', 'enabledbydefaulton' => 'Home'),
			1 => array('file' => 'box_statsex_ca_pays.php@statsexercice', 'note' => '', 'enabledbydefaulton' => 'Home'),
			2 => array('file' => 'box_statsex_ca_tarif.php@statsexercice', 'note' => '', 'enabledbydefaulton' => 'Home'),
			3 => array('file' => 'box_statsex_produits.php@statsexercice', 'note' => '', 'enabledbydefaulton' => 'Home'),
		);
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Activation : catégories des packs retrouvées par leur libellé si la constante est vide.
	 *
	 * @param string $options Options
	 * @return int
	 */
	public function init($options = '')
	{
		$result = $this->_init(array(), $options);
		if ($result > 0 && !getDolGlobalString('STATSEXERCICE_CATS_PACKS')) {
			$ids = array();
			$resql = $this->db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."categorie WHERE type = 0 AND entity IN (".getEntity('category').")"
				." AND label IN ('Packs Cruising', 'Packs Racing') ORDER BY label");
			while ($resql && ($o = $this->db->fetch_object($resql))) {
				$ids[] = (int) $o->rowid;
			}
			if ($ids) {
				dolibarr_set_const($this->db, 'STATSEXERCICE_CATS_PACKS', implode(',', $ids), 'chaine', 0, '', $GLOBALS['conf']->entity);
			}
		}
		return $result;
	}

	/**
	 * @param string $options Options
	 * @return int
	 */
	public function remove($options = '')
	{
		return $this->_remove(array(), $options);
	}
}
