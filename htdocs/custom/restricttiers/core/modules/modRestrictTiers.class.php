<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    restricttiers/core/modules/modRestrictTiers.class.php
 * \ingroup restricttiers
 * \brief   Descripteur du module RestrictTiers : masque certains tiers aux utilisateurs non autorisés.
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descripteur du module RestrictTiers
 */
class modRestrictTiers extends DolibarrModules
{
	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 500010; // Plage libre pour modules privés (500000 ancien kitreceptioncustom, numerotationlmb 500040)
		$this->rights_class = 'restricttiers';
		$this->family = 'crm';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'RestrictTiersDescription';
		$this->descriptionlong = 'RestrictTiersDescription';
		$this->editor_name = 'Watt & Sea';
		$this->editor_url = '';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'company';

		$this->module_parts = array(
			// 'all' : le module doit voir restrictedArea() quelle que soit la page.
			'hooks' => array('data' => array('all'), 'entity' => '0'),
		);

		$this->dirs = array();
		$this->config_page_url = array('setup.php@restricttiers');
		$this->depends = array('modSociete');
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('restricttiers@restricttiers');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(20, 0);

		$this->const = array(
			1 => array('RESTRICTTIERS_IDS', 'chaine', '', 'Ids des tiers restreints, séparés par des virgules', 0, 'current', 0),
		);

		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();

		$this->rights = array();
		$r = 0;
		$this->rights[$r][0] = $this->numero.'01';
		$this->rights[$r][1] = 'Voir les tiers restreints et leurs documents';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'voir';
		$this->rights[$r][5] = '';

		$this->menu = array();
	}

	/**
	 * Activation du module. Reprend l'ancienne constante du patch cœur (branche devMM) si présente.
	 *
	 * @param string $options Options
	 * @return int 1 si OK, <=0 sinon
	 */
	public function init($options = '')
	{
		$sql = array();
		$result = $this->_init($sql, $options);

		if (!getDolGlobalString('RESTRICTTIERS_IDS')) {
			$ancien = getDolGlobalString('RESTRICTED_THIRDPARTIES_LIST', getDolGlobalString('RESTRICTED_LIST'));
			if ($ancien !== '') {
				dolibarr_set_const($this->db, 'RESTRICTTIERS_IDS', $ancien, 'chaine', 0, '', $GLOBALS['conf']->entity);
			}
		}
		return $result;
	}

	/**
	 * Désactivation du module. La liste des tiers est conservée.
	 *
	 * @param string $options Options
	 * @return int 1 si OK, <=0 sinon
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
