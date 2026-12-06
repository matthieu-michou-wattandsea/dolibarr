<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * Hooks du module Look Watt & Sea.
 *
 * LibStatut : le statut « Impayée » des factures (clients et fournisseurs) ne tient pas compte de l'échéance. Comme
 * dans LMB, une facture sans aucun règlement devient « À régler » (orange) tant que son échéance, plus la tolérance
 * réglée dans la configuration des factures, n'est pas dépassée, et « En retard » (rouge) ensuite. Les autres statuts
 * (brouillon, règlement commencé, payée, abandonnée…) et les avoirs ne changent pas ; sans échéance connue non plus.
 */
class ActionsLookwattandsea
{
	/** @var DoliDB */
	public $db;
	/** @var string */
	public $resprints = '';
	/** @var string[] */
	public $errors = array();

	/**
	 * @param DoliDB $db Base
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Statut des factures : « À régler » ou « En retard » au lieu de « Impayée ».
	 *
	 * @param array<string,mixed> $parameters Paramètres du cœur (status, mode, paye, alreadypaid, type, paramsBadge)
	 * @param CommonObject        $object     Facture ou facture fournisseur
	 * @param string              $action     Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int 1 = statut remplacé (resPrint), 0 = statut du cœur
	 */
	public function LibStatut($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (!is_object($object) || !in_array($object->element, array('facture', 'invoice_supplier'))) {
			return 0;
		}
		// Même cas que « Impayée » dans CommonInvoice::LibStatut : validée, non payée, aucun règlement
		if (!empty($parameters['paye']) || (int) $parameters['status'] !== 1 || !is_numeric($parameters['alreadypaid']) || (float) $parameters['alreadypaid'] != 0) {
			return 0;
		}
		if ((int) $parameters['type'] === 2) {	// avoir : « Impayée » veut dire non remboursé, pas d'échéance
			return 0;
		}
		if ($object->element == 'facture') {
			$echeance = $object->date_lim_reglement;
			$tolerance = getWarningDelay('invoice', 'client');
		} else {
			$echeance = $object->date_echeance;
			$tolerance = getWarningDelay('invoice', 'fournisseur');
		}
		if (empty($echeance)) {
			return 0;
		}

		$langs->load('lookwattandsea@lookwattandsea');
		$paramsBadge = is_array($parameters['paramsBadge']) ? $parameters['paramsBadge'] : array();
		if ($echeance < dol_now() - (int) $tolerance) {
			$libelle = $langs->transnoentitiesnoconv('LookWattAndSeaEnRetard');
		} else {
			$libelle = $langs->transnoentitiesnoconv('LookWattAndSeaARegler');
			$paramsBadge['badgeParams']['css'] = 'lwsaregler';
		}
		$this->resprints = dolGetStatus($libelle, $libelle, '', 'status1', (int) $parameters['mode'], '', $paramsBadge);
		$hookmanager->resPrint = $this->resprints;
		return 1;
	}
}
