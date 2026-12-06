<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    modelespdflmb/core/modules/modModelesPdfLmb.class.php
 * \ingroup modelespdflmb
 * \brief   Descripteur du module ModelesPdfLmb : modèles PDF clients au style LMB.
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descripteur du module ModelesPdfLmb
 */
class modModelesPdfLmb extends DolibarrModules
{
	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 500020; // Plage libre pour modules privés (500000 ancien kitreceptioncustom, restricttiers = 500010, numerotationlmb 500040)
		$this->rights_class = 'modelespdflmb';
		$this->family = 'technic';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'ModelesPdfLmbDescription';
		$this->descriptionlong = 'ModelesPdfLmbDescription';
		$this->editor_name = 'Watt & Sea';
		$this->editor_url = '';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'pdf';

		$this->module_parts = array(
			// Les modèles sont dans core/modules/<type>/doc/pdf_*.modules.php
			'models' => 1,
		);

		$this->dirs = array();
		$this->config_page_url = array();
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('modelespdflmb@modelespdflmb');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(20, 0);

		// Options facultatives (aucune n'est créée à l'activation, les valeurs par défaut sont dans le code) :
		// MODELESPDFLMB_LANGUE_AUTO   1 = français pour les pays francophones, anglais sinon (comme LMB) ; 0 = langue choisie
		// MODELESPDFLMB_PRODUIT_INFO  ref du produit générique des lignes de commentaire (A-00002)
		// MODELESPDFLMB_REF_REGEX     motif retiré des refs produit dans la colonne Réf (préfixe de l'import LMB)
		// MODELESPDFLMB_MENTIONS      1 = mentions légales par défaut si INVOICE_FREE_TEXT est vide ; 0 = aucune
		// MODELESPDFLMB_SERIES_FACTURE 1 = n° de série des expéditions liées sur la facture ; 0 = rien
		$this->const = array();

		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Activation du module : enregistre les modèles (sans les mettre par défaut).
	 *
	 * @param string $options Options
	 * @return int 1 si OK, <=0 sinon
	 */
	public function init($options = '')
	{
		$sql = array();
		$modeles = array(
			'lmbfac' => 'invoice',
			'lmbdev' => 'propal',
			'lmbcdc' => 'order',
			'lmbblc' => 'shipping',
		);
		foreach ($modeles as $nom => $type) {
			$sql[] = "DELETE FROM ".MAIN_DB_PREFIX."document_model WHERE nom = '".$this->db->escape($nom)."' AND type = '".$this->db->escape($type)."' AND entity = ".((int) $GLOBALS['conf']->entity);
			$sql[] = "INSERT INTO ".MAIN_DB_PREFIX."document_model (nom, type, entity) VALUES ('".$this->db->escape($nom)."', '".$this->db->escape($type)."', ".((int) $GLOBALS['conf']->entity).")";
		}
		return $this->_init($sql, $options);
	}

	/**
	 * Désactivation du module : les modèles sont retirés de la liste (les PDF déjà générés ne changent pas).
	 *
	 * @param string $options Options
	 * @return int 1 si OK, <=0 sinon
	 */
	public function remove($options = '')
	{
		$sql = array(
			"DELETE FROM ".MAIN_DB_PREFIX."document_model WHERE nom IN ('lmbfac', 'lmbdev', 'lmbcdc', 'lmbblc') AND entity = ".((int) $GLOBALS['conf']->entity),
		);
		return $this->_remove($sql, $options);
	}
}
