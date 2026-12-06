<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    numerotationlmb/core/modules/modNumerotationLmb.class.php
 * \ingroup numerotationlmb
 * \brief   Descripteur du module NumerotationLmb : numérotation des documents au format LMB (FAC-00a15, CDC-02876…).
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descripteur du module NumerotationLmb.
 * Remplace kitreceptioncustom (squelette modulebuilder qui ne portait, en pratique, que ces modèles de numérotation).
 */
class modNumerotationLmb extends DolibarrModules
{
	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->numero = 500040; // Plage libre pour modules privés (500000 ancien kitreceptioncustom, 500010 restricttiers, 500020 modelespdflmb, 500030 lookwattandsea)
		$this->rights_class = 'numerotationlmb';
		$this->family = 'technic';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'NumerotationLmbDescription';
		$this->descriptionlong = 'NumerotationLmbDescription';
		$this->editor_name = 'Watt & Sea';
		$this->editor_url = '';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-list-ol';
		// Les modèles de numérotation sont cherchés dans core/modules/<type>/ des modules qui déclarent 'models'
		$this->module_parts = array('models' => 1);
		$this->dirs = array();
		$this->config_page_url = array();
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('numerotationlmb@numerotationlmb');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(20, 0);
		$this->const = array();
		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Activation du module. Les modèles se choisissent ensuite dans la configuration de chaque module
	 * (constantes FACTURE_ADDON = mod_facture_lmb, COMMANDE_ADDON = mod_commande_lmb, etc.), inchangées par le renommage.
	 *
	 * @param string $options Options
	 * @return int 1 si OK, <=0 sinon
	 */
	public function init($options = '')
	{
		return $this->_init(array(), $options);
	}
}
