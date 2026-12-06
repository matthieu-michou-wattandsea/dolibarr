<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 *	\file       lookwattandsea/core/modules/modLookWattAndSea.class.php
 *	\brief      Descripteur du module « Apparence Watt & Sea » : menu du haut déroulant et palette LMB.
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Module LookWattAndSea
 */
class modLookWattAndSea extends DolibarrModules
{
	/** Gestionnaire de menu fourni par le module */
	const MENU = 'lookwattandsea_menu.php';

	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 500030; // Plage libre pour modules privés (500000 ancien kitreceptioncustom, restricttiers 500010, modelespdflmb 500020, numerotationlmb 500040)
		$this->rights_class = 'lookwattandsea';
		$this->family = 'interface';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'LookWattAndSeaDescription';
		$this->descriptionlong = 'LookWattAndSeaDescription';
		$this->editor_name = 'Watt & Sea';
		$this->editor_url = '';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-palette';

		$this->module_parts = array(
			'css' => array('/lookwattandsea/css/lookwattandsea.css.php'),
			'menus' => 1,	// core/menus/standard/lookwattandsea_menu.php devient sélectionnable
			// LibStatut (class/actions_lookwattandsea.class.php) : factures « À régler » ou « En retard » ; le statut
			// s'affiche sur toutes sortes de pages (fiches, listes, widgets), d'où 'all'
			'hooks' => array('data' => array('all'), 'entity' => '0'),
		);

		$this->dirs = array();
		$this->config_page_url = array('setup.php@lookwattandsea');
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('lookwattandsea@lookwattandsea');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(20, 0);

		// Entrées du haut masquées : aucune par défaut (kitreceptioncustom, qui en ajoutait une, est remplacé par
		// numerotationlmb, sans menu). Les autres options sont facultatives, voir README.
		$this->const = array(
			1 => array('LOOKWATTANDSEA_MENUS_EXCLUS', 'chaine', '', 'Entrées du haut masquées (mainmenu, séparés par des virgules)', 0, 'current', 1),
		);
		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Activation : le menu du module devient le gestionnaire de menu standard.
	 * L'ancienne valeur de MAIN_MENU_STANDARD (de l'entité) est gardée dans LOOKWATTANDSEA_MENU_PRECEDENT.
	 *
	 * @param string $options Options
	 * @return int 1 si OK
	 */
	public function init($options = '')
	{
		global $conf;

		$result = $this->_init(array(), $options);
		if ($result <= 0) {
			return $result;
		}

		$actuel = $this->valeurConstante('MAIN_MENU_STANDARD', $conf->entity);
		if ($actuel !== self::MENU) {
			dolibarr_set_const($this->db, 'LOOKWATTANDSEA_MENU_PRECEDENT', ($actuel === null ? '' : $actuel), 'chaine', 0, 'Valeur de MAIN_MENU_STANDARD avant le module (vide = pas de valeur pour l\'entité)', $conf->entity);
			dolibarr_set_const($this->db, 'MAIN_MENU_STANDARD', self::MENU, 'chaine', 0, '', $conf->entity);
		}
		// Nouvelle révision des CSS : le navigateur recharge la feuille du module (pas d'ancienne version en cache)
		dolibarr_set_const($this->db, 'MAIN_IHM_PARAMS_REV', getDolGlobalInt('MAIN_IHM_PARAMS_REV') + 1, 'chaine', 0, '', $conf->entity);
		return $result;
	}

	/**
	 * Désactivation : MAIN_MENU_STANDARD reprend sa valeur d'avant le module.
	 *
	 * @param string $options Options
	 * @return int 1 si OK
	 */
	public function remove($options = '')
	{
		global $conf;

		if ($this->valeurConstante('MAIN_MENU_STANDARD', $conf->entity) === self::MENU) {
			$precedent = (string) $this->valeurConstante('LOOKWATTANDSEA_MENU_PRECEDENT', $conf->entity);
			if ($precedent === '') {
				dolibarr_del_const($this->db, 'MAIN_MENU_STANDARD', $conf->entity);	// l'entité 0 (eldy_menu.php) reprend la main
			} else {
				dolibarr_set_const($this->db, 'MAIN_MENU_STANDARD', $precedent, 'chaine', 0, '', $conf->entity);
			}
		}
		dolibarr_del_const($this->db, 'LOOKWATTANDSEA_MENU_PRECEDENT', $conf->entity);

		return $this->_remove(array(), $options);
	}

	/**
	 * Valeur d'une constante pour une entité précise (null si absente).
	 *
	 * @param string $nom    Constante
	 * @param int    $entity Entité
	 * @return string|null
	 */
	private function valeurConstante($nom, $entity)
	{
		$sql = "SELECT value FROM ".$this->db->prefix()."const WHERE name = '".$this->db->escape($nom)."' AND entity = ".((int) $entity);
		$resql = $this->db->query($sql);
		if ($resql && ($obj = $this->db->fetch_object($resql))) {
			return $obj->value;
		}
		return null;
	}
}
